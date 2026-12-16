<?php

namespace App\Services;

use App\Core\Accounts\AuditLog;
use App\Core\Accounts\User;
use Carbon\CarbonInterface;
use Plugins\Cases\Models\ShelterCase;

/**
 * Open erasure request and last download for the signed-in person (#1118).
 */
final class AccountDownloadStatus
{
    /**
     * @return array{last_download: string|null, open_request: array{status: string, opened_at: string}|null}
     */
    public function forUser(User $user): array
    {
        $open = ShelterCase::query()
            ->where('user_id', $user->id)
            ->where('sub_core_key', 'apes-cic')
            ->where('category', 'data_access_request')
            ->where('sub_category', 'deletion')
            ->whereNotIn('status', ['resolved', 'closed'])
            ->latest('id')
            ->first();

        $last = AuditLog::query()
            ->where('user_id', $user->id)
            ->where('event', 'account.privacy.data_exported')
            ->latest('id')
            ->first();

        return [
            'last_download' => $last?->created_at instanceof CarbonInterface
                ? $this->format($last->created_at)
                : null,
            'open_request' => $open instanceof ShelterCase ? [
                'status' => $this->statusLabel((string) $open->status),
                'opened_at' => $open->opened_at instanceof CarbonInterface
                    ? $this->format($open->opened_at)
                    : $this->format($open->created_at),
            ] : null,
        ];
    }

    private function format(CarbonInterface $at): string
    {
        return $at->timezone((string) config('app.timezone'))->format('j F Y, H:i');
    }

    private function statusLabel(string $status): string
    {
        return match ($status) {
            'open' => __('account.settings.download_status.statuses.open'),
            'in_progress' => __('account.settings.download_status.statuses.in_progress'),
            'waiting' => __('account.settings.download_status.statuses.waiting'),
            default => $status,
        };
    }
}
