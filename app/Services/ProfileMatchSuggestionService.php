<?php

namespace App\Services;

use App\Core\Accounts\ProfileLink;
use App\Core\Accounts\ProfileMatchSuggestion;
use App\Core\Accounts\User;
use App\Services\ProfileMatching\MatchCandidate;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Stores and reviews partial profile-match suggestions (#958 / #960).
 */
final class ProfileMatchSuggestionService
{
    public function __construct(
        private readonly ProfileLinkService $links,
    ) {}

    /**
     * @param  iterable<int, MatchCandidate>  $candidates
     */
    public function suggestPartials(User $account, iterable $candidates): void
    {
        foreach ($candidates as $candidate) {
            if (! $candidate instanceof MatchCandidate || ! $candidate->isPartial()) {
                continue;
            }

            $profile = $candidate->user;

            $existing = ProfileMatchSuggestion::query()
                ->where('account_user_id', $account->id)
                ->where('profile_user_id', $profile->id)
                ->first();

            if ($existing !== null
                && in_array($existing->status, [
                    ProfileMatchSuggestion::STATUS_REJECTED,
                    ProfileMatchSuggestion::STATUS_APPROVED,
                ], true)) {
                continue;
            }

            if ($existing !== null) {
                $existing->forceFill([
                    'score' => $candidate->score,
                    'strength' => $candidate->strength,
                    'matched_fields' => $candidate->matchedFields,
                    'status' => ProfileMatchSuggestion::STATUS_SUGGESTED,
                ])->save();

                continue;
            }

            ProfileMatchSuggestion::query()->create([
                'account_user_id' => $account->id,
                'profile_user_id' => $profile->id,
                'score' => $candidate->score,
                'strength' => $candidate->strength,
                'matched_fields' => $candidate->matchedFields,
                'status' => ProfileMatchSuggestion::STATUS_SUGGESTED,
            ]);
        }
    }

    public function reject(ProfileMatchSuggestion $suggestion, User $actor, string $reason): ProfileMatchSuggestion
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw new DomainException('A rejection reason is required.');
        }

        if ($suggestion->status === ProfileMatchSuggestion::STATUS_APPROVED) {
            throw new DomainException('An approved suggestion cannot be rejected.');
        }

        $suggestion->forceFill([
            'status' => ProfileMatchSuggestion::STATUS_REJECTED,
            'reason' => $reason,
            'reviewed_by' => $actor->id,
            'reviewed_at' => now(),
        ])->save();

        return $suggestion->fresh();
    }

    public function approve(ProfileMatchSuggestion $suggestion, User $actor, string $reason): ProfileLink
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw new DomainException('An approval reason is required.');
        }

        if ($suggestion->status === ProfileMatchSuggestion::STATUS_REJECTED) {
            throw new DomainException('A rejected suggestion cannot be approved.');
        }

        if ($suggestion->status === ProfileMatchSuggestion::STATUS_APPROVED) {
            throw new DomainException('This suggestion has already been approved.');
        }

        return DB::transaction(function () use ($suggestion, $actor, $reason): ProfileLink {
            $account = User::query()->findOrFail($suggestion->account_user_id);
            $profile = User::query()->findOrFail($suggestion->profile_user_id);

            $link = $this->links->link($account, $profile, $actor, $reason);

            $suggestion->refresh();
            if ($suggestion->status !== ProfileMatchSuggestion::STATUS_APPROVED) {
                $suggestion->forceFill([
                    'status' => ProfileMatchSuggestion::STATUS_APPROVED,
                    'reason' => $reason,
                    'reviewed_by' => $actor->id,
                    'reviewed_at' => now(),
                ])->save();
            } elseif ($suggestion->reason === null || $suggestion->reason === '') {
                $suggestion->forceFill([
                    'reason' => $reason,
                    'reviewed_by' => $actor->id,
                    'reviewed_at' => now(),
                ])->save();
            }

            return $link;
        });
    }
}
