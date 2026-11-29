<?php

namespace App\Services;

use App\Core\Accounts\ClientRecords\ClientRecordRegistry;
use App\Core\Accounts\ProfileLink;
use App\Core\Accounts\ProfileMatchSuggestion;
use App\Core\Accounts\User;
use App\Core\Accounts\UserProfile;
use App\Notifications\ProfileLinkedNotification;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * Links a profile-only record into an authenticating account (#960).
 */
final class ProfileLinkService
{
    /** @var list<string> */
    private const PROFILE_FIELD_KEYS = [
        'preferred_name',
        'first_name',
        'last_name',
        'date_of_birth',
        'phone',
        'organization',
        'support_needs',
        'avatar_path',
        'address_line_1',
        'address_line_2',
        'town_city',
        'county',
        'postcode',
        'country',
        'mobile_number',
        'landline_number',
        'whatsapp_number',
        'telegram_username',
    ];

    public function __construct(
        private readonly ClientRecordRegistry $records,
        private readonly AuditLogger $audit,
    ) {}

    public function link(User $account, User $profile, ?User $actor, string $source): ProfileLink
    {
        if ($account->is($profile)) {
            throw new DomainException('An account cannot be linked to itself.');
        }

        if ($account->canAuthenticateLocally() && $profile->canAuthenticateLocally()) {
            throw new DomainException('Cannot link two accounts; that would be a merge.');
        }

        if (! $account->canAuthenticateLocally()) {
            throw new DomainException('Only an active or invited account can receive a linked profile.');
        }

        if (! $profile->isProfileOnly()) {
            throw new DomainException('Only a profile-only record can be linked into an account.');
        }

        if ($this->hasOpenLink($account) || $this->hasOpenLink($profile)) {
            throw new DomainException('One of these records already has an open profile link.');
        }

        return DB::transaction(function () use ($account, $profile, $actor, $source): ProfileLink {
            $account->refresh();
            $profile->refresh();
            $account->loadMissing('profile');
            $profile->loadMissing('profile');

            $snapshot = $this->buildSnapshot($profile);
            $this->reassignRecords($profile, $account, $snapshot);
            $this->mergeProfileFields($account, $profile);

            $profile->forceFill([
                'linked_into_user_id' => $account->id,
                'suspended_at' => now(),
            ])->save();

            $link = ProfileLink::query()->create([
                'account_user_id' => $account->id,
                'profile_user_id' => $profile->id,
                'linked_by' => $actor?->id,
                'linked_at' => now(),
                'snapshot' => $snapshot,
            ]);

            ProfileMatchSuggestion::query()
                ->where('account_user_id', $account->id)
                ->where('profile_user_id', $profile->id)
                ->where('status', ProfileMatchSuggestion::STATUS_SUGGESTED)
                ->update([
                    'status' => ProfileMatchSuggestion::STATUS_APPROVED,
                    'reviewed_by' => $actor?->id,
                    'reviewed_at' => now(),
                    'reason' => $source,
                ]);

            $this->audit->record('profile.linked', $actor, $account, [
                'profile_user_id' => $profile->id,
                'profile_link_id' => $link->id,
                'source' => $source,
                'records' => $snapshot['records'] ?? [],
            ]);

            $fresh = $link->fresh();
            if ($fresh !== null && is_string($account->email) && trim($account->email) !== '') {
                Notification::send($account, new ProfileLinkedNotification($profile, $actor, $fresh));
            }

            return $fresh ?? $link;
        });
    }

    private function hasOpenLink(User $user): bool
    {
        return ProfileLink::query()
            ->whereNull('unlinked_at')
            ->where(static function ($query) use ($user): void {
                $query->where('account_user_id', $user->id)
                    ->orWhere('profile_user_id', $user->id);
            })
            ->exists();
    }

    /**
     * @return array{
     *     email: ?string,
     *     profile: array<string, mixed>,
     *     records: array<string, list<int>>
     * }
     */
    private function buildSnapshot(User $profile): array
    {
        $profileModel = $profile->profile;
        $fields = [];

        foreach (self::PROFILE_FIELD_KEYS as $key) {
            $value = $profileModel?->{$key};
            if ($value instanceof \DateTimeInterface) {
                $fields[$key] = $value->format('Y-m-d');
            } else {
                $fields[$key] = $value;
            }
        }

        $records = [];
        foreach ($this->records->all() as $type) {
            $ids = $type->model::query()
                ->where($type->ownerColumn, $profile->id)
                ->orderBy('id')
                ->pluck('id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->values()
                ->all();

            if ($ids !== []) {
                $records[$type->key] = $ids;
            }
        }

        return [
            'email' => $profile->email,
            'profile' => $fields,
            'records' => $records,
        ];
    }

    /**
     * @param  array{records: array<string, list<int>>}  $snapshot
     */
    private function reassignRecords(User $from, User $to, array &$snapshot): void
    {
        $moved = [];

        foreach ($this->records->all() as $type) {
            $ids = $type->model::query()
                ->where($type->ownerColumn, $from->id)
                ->orderBy('id')
                ->pluck('id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->values()
                ->all();

            if ($ids === []) {
                continue;
            }

            $type->model::query()
                ->whereKey($ids)
                ->update([$type->ownerColumn => $to->id]);

            $moved[$type->key] = $ids;
        }

        $snapshot['records'] = $moved;
    }

    private function mergeProfileFields(User $account, User $profile): void
    {
        $source = $profile->profile;
        if ($source === null) {
            return;
        }

        $target = $account->profile;
        if ($target === null) {
            $target = new UserProfile(['user_id' => $account->id]);
            $account->setRelation('profile', $target);
        }

        $fill = [];
        foreach (self::PROFILE_FIELD_KEYS as $key) {
            if (! $this->isBlank($target->{$key}) || $this->isBlank($source->{$key})) {
                continue;
            }

            $fill[$key] = $source->{$key};
        }

        if ($fill === [] && $target->exists) {
            return;
        }

        $target->fill($fill);
        $target->user_id = $account->id;
        $target->save();
    }

    private function isBlank(mixed $value): bool
    {
        if ($value === null) {
            return true;
        }

        if (is_string($value)) {
            return trim($value) === '';
        }

        return false;
    }
}
