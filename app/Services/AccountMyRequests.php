<?php

namespace App\Services;

use App\Core\Accounts\User;
use Illuminate\Support\Facades\Route;
use Plugins\Recruitment\Models\RecruitmentApplication;
use Plugins\Tickets\Models\SupportTicket;

/**
 * The signed-in person's own tickets and recruitment applications (#1116).
 * Staff view-all permissions do not widen this list.
 */
final class AccountMyRequests
{
    /**
     * @return list<array{kind: string, title: string, status: string, url: string|null}>
     */
    public function forUser(User $user): array
    {
        $tickets = SupportTicket::query()
            ->where('user_id', $user->id)
            ->latest('id')
            ->get()
            ->map(fn (SupportTicket $ticket): array => [
                'kind' => __('account.settings.requests_list.ticket'),
                'title' => (string) $ticket->subject,
                'status' => $this->statusLabel((string) $ticket->status),
                'url' => $this->ticketUrl($ticket),
            ]);

        $applications = RecruitmentApplication::query()
            ->ownedBy($user)
            ->with('recruitmentRole')
            ->latest('id')
            ->get()
            ->map(fn (RecruitmentApplication $application): array => [
                'kind' => __('account.settings.requests_list.application'),
                'title' => (string) ($application->recruitmentRole?->title ?: __('account.settings.requests_list.application')),
                'status' => $this->statusLabel((string) $application->status),
                'url' => Route::has('recruitment.applications.show')
                    ? route('recruitment.applications.show', $application)
                    : null,
            ]);

        return $tickets->concat($applications)->values()->all();
    }

    private function statusLabel(string $status): string
    {
        return match ($status) {
            'open' => __('account.settings.requests_list.statuses.open'),
            'closed' => __('account.settings.requests_list.statuses.closed'),
            'submitted' => __('account.settings.requests_list.statuses.submitted'),
            'under_review' => __('account.settings.requests_list.statuses.under_review'),
            'shortlisted' => __('account.settings.requests_list.statuses.shortlisted'),
            'rejected' => __('account.settings.requests_list.statuses.rejected'),
            'accepted' => __('account.settings.requests_list.statuses.accepted'),
            'withdrawn' => __('account.settings.requests_list.statuses.withdrawn'),
            default => $status,
        };
    }

    private function ticketUrl(SupportTicket $ticket): ?string
    {
        $name = match ($ticket->sub_core_key) {
            'apes-cic' => 'apes-cic.tickets.show',
            'shelter-rescue' => 'shelter.tickets.show',
            'pet-care-clinic' => 'petcare.tickets.show',
            default => null,
        };

        if ($name === null || ! Route::has($name)) {
            return null;
        }

        return route($name, $ticket);
    }
}
