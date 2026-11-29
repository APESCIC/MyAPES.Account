<?php

namespace App\Services;

use App\Core\Accounts\ClientRecords\ClientRecordRegistry;
use App\Core\Accounts\ProfileLink;
use App\Core\Accounts\User;
use App\Core\Accounts\UserProfile;
use App\Notifications\ProfileUnlinkedNotification;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * Reverses a profile link within 30 days (#961 / #960 foundation).
 */
final class ProfileUnlinkService
{
    public function __construct(
        private readonly ClientRecordRegistry $records,
        private readonly AuditLogger $audit,
    ) {}

    public function unlink(ProfileLink $link, User $actor, string $reason): ProfileLink
    {
        if (! $link->isOpen()) {
            throw new DomainException('This profile link has already been unlinked.');
        }

        if (! $link->canUnlink()) {
            throw new DomainException('A profile link can only be unlinked within 30 days of linking.');
        }

        $reason = trim($reason);
        if ($reason === '') {
            throw new DomainException('An unlink reason is required.');
        }

        return DB::transaction(function () use ($link, $actor, $reason): ProfileLink {
            $link->refresh();

            if (! $link->isOpen() || ! $link->canUnlink()) {
                throw new DomainException('This profile link can no longer be unlinked.');
            }

            /** @var array{email?: ?string, profile?: array<string, mixed>, records?: array<string, list<int>>} $snapshot */
            $snapshot = is_array($link->snapshot) ? $link->snapshot : [];

            $profile = User::query()->findOrFail($link->profile_user_id);
            $this->restoreProfileFields($profile, $snapshot['profile'] ?? []);
            $this->restoreRecords($profile, $snapshot['records'] ?? []);

            $profile->forceFill([
                'linked_into_user_id' => null,
                'suspended_at' => null,
            ])->save();

            $link->forceFill([
                'unlinked_at' => now(),
                'unlink_reason' => $reason,
                'unlinked_by' => $actor->id,
            ])->save();

            $account = $link->accountUser;
            $this->audit->record('profile.unlinked', $actor, $account, [
                'profile_user_id' => $profile->id,
                'profile_link_id' => $link->id,
                'reason' => $reason,
                'records' => $snapshot['records'] ?? [],
            ]);

            $fresh = $link->fresh();
            if ($fresh !== null
                && $account instanceof User
                && is_string($account->email)
                && trim($account->email) !== '') {
                Notification::send($account, new ProfileUnlinkedNotification($profile, $fresh));
            }

            return $fresh ?? $link;
        });
    }

    /**
     * @param  array<string, mixed>  $fields
     */
    private function restoreProfileFields(User $profile, array $fields): void
    {
        if ($fields === []) {
            return;
        }

        $target = $profile->profile;
        if ($target === null) {
            $target = new UserProfile(['user_id' => $profile->id]);
        }

        $target->fill($fields);
        $target->user_id = $profile->id;
        $target->save();
    }

    /**
     * @param  array<string, list<int>>  $records
     */
    private function restoreRecords(User $profile, array $records): void
    {
        if ($records === []) {
            return;
        }

        $types = $this->records->all();

        foreach ($records as $key => $ids) {
            if (! is_string($key) || ! isset($types[$key]) || ! is_array($ids) || $ids === []) {
                continue;
            }

            $type = $types[$key];
            $type->model::query()
                ->whereKey($ids)
                ->update([$type->ownerColumn => $profile->id]);
        }
    }
}
