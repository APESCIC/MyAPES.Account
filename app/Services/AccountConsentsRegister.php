<?php

namespace App\Services;

use App\Core\Accounts\AuditLog;
use App\Core\Accounts\User;
use Carbon\CarbonInterface;
use Plugins\Recruitment\Models\RecruitmentApplication;
use Plugins\Tickets\Models\SupportTicket;

/**
 * Read-only form and registration consents for the signed-in person (#1117).
 */
final class AccountConsentsRegister
{
    /**
     * @return list<array{label: string, recorded_at: string}>
     */
    public function forUser(User $user): array
    {
        $rows = [];

        if ($user->registration_consented_at instanceof CarbonInterface) {
            $rows[] = $this->row(
                __('account.settings.consents.registration'),
                $user->registration_consented_at,
            );
        }

        $tickets = SupportTicket::query()
            ->where('user_id', $user->id)
            ->whereNotNull('guest_consented_at')
            ->latest('guest_consented_at')
            ->get();

        foreach ($tickets as $ticket) {
            if (! $ticket->guest_consented_at instanceof CarbonInterface) {
                continue;
            }
            $rows[] = $this->row(
                __('account.settings.consents.ticket', ['subject' => (string) $ticket->subject]),
                $ticket->guest_consented_at,
            );
        }

        $logs = AuditLog::query()
            ->where('user_id', $user->id)
            ->where('event', 'recruitment.application.consent_recorded')
            ->latest('id')
            ->get();

        foreach ($logs as $log) {
            $application = RecruitmentApplication::query()
                ->ownedBy($user)
                ->with('recruitmentRole')
                ->find($log->auditable_id);
            if (! $application instanceof RecruitmentApplication) {
                continue;
            }
            $title = (string) ($application->recruitmentRole?->title ?: __('account.settings.requests_list.application'));
            $rows[] = $this->row(
                __('account.settings.consents.application', ['title' => $title]),
                $log->created_at,
            );
        }

        return $rows;
    }

    /**
     * @return array{label: string, recorded_at: string}
     */
    private function row(string $label, CarbonInterface $at): array
    {
        return [
            'label' => $label,
            'recorded_at' => $at->timezone((string) config('app.timezone'))->format('j F Y, H:i'),
        ];
    }
}
