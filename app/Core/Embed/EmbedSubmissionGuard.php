<?php

namespace App\Core\Embed;

use App\Core\Accounts\User;
use App\Core\Embed\Contracts\EmbeddableForm;
use App\Notifications\EmbedSubmissionBurstNotification;
use App\Services\AuthorizationProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Per-IP, per-form and daily limits for embedded submissions (#1011).
 * A burst of refusals alerts administrators once, without form keys.
 */
final class EmbedSubmissionGuard
{
    public function consumeAttempt(Request $request, EmbeddableForm $form, ?string $adminUrl = null): void
    {
        $publicKey = $form->getPublicKey();
        $ipKey = 'embed-submit-ip|'.$publicKey.'|'.$request->ip();
        $formKey = 'embed-submit-form|'.$publicKey;
        $dayKey = 'embed-submit-day|'.$publicKey.'|'.now()->toDateString();

        $ipMax = max(1, (int) config('myapes.embed.ip_attempts', 30));
        $formMax = max(1, (int) config('myapes.embed.form_attempts', 60));
        $dailyMax = max(1, (int) config('myapes.embed.daily_cap', 500));

        if (RateLimiter::tooManyAttempts($ipKey, $ipMax)) {
            $this->noteRefusal($form, 'ip_throttle', $adminUrl);
            $this->deny('tickets::embed.validation.throttled');
        }

        if (RateLimiter::tooManyAttempts($formKey, $formMax)) {
            $this->noteRefusal($form, 'form_throttle', $adminUrl);
            $this->deny('tickets::embed.validation.throttled');
        }

        if (RateLimiter::tooManyAttempts($dayKey, $dailyMax)) {
            $this->noteRefusal($form, 'daily_cap', $adminUrl);
            $this->deny('tickets::embed.validation.daily_cap');
        }

        RateLimiter::hit($ipKey, max(1, (int) config('myapes.embed.ip_decay_seconds', 60)));
        RateLimiter::hit($formKey, max(1, (int) config('myapes.embed.form_decay_seconds', 60)));
        RateLimiter::hit($dayKey, 86400);
    }

    public function noteRefusal(EmbeddableForm $form, string $reason, ?string $adminUrl = null): void
    {
        Log::info('Embedded form refused a submission.', [
            'form_id' => $form->getEmbedFormId(),
            'reason' => $reason,
        ]);

        $window = max(60, (int) config('myapes.embed.burst_window_seconds', 600));
        $threshold = max(1, (int) config('myapes.embed.burst_refusals', 8));
        $key = 'embed-refusals|'.$form->getEmbedFormId();
        RateLimiter::hit($key, $window);

        $count = RateLimiter::attempts($key);
        if ($count < $threshold) {
            return;
        }

        $alertKey = 'embed-burst-alert|'.$form->getEmbedFormId();
        if (! Cache::add($alertKey, $count, $window)) {
            return;
        }

        $admins = User::query()
            ->whereNull('suspended_at')
            ->whereHas('roles', static fn ($roles) => $roles->where('name', AuthorizationProfile::ROLE_ADMINISTRATOR))
            ->get();

        if ($admins->isEmpty()) {
            return;
        }

        Notification::send($admins, new EmbedSubmissionBurstNotification(
            $form->getEmbedFormId(),
            $count,
            $adminUrl ?? route('admin.forms.index'),
        ));
    }

    private function deny(string $messageKey): never
    {
        throw ValidationException::withMessages([
            'email' => __($messageKey),
        ]);
    }
}
