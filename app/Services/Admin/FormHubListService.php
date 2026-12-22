<?php

namespace App\Services\Admin;

use App\Core\Accounts\User;
use App\Core\Forms\FormDefinition;
use App\Core\Forms\FormRegistry;
use Illuminate\Support\Collection;

/**
 * Shared FormRegistry listing for Admin → Forms and plugin-scoped lists (#1101).
 */
final class FormHubListService
{
    /**
     * System registration stays in the registry and on /register, but is not
     * listed in Admin → Forms (#1150).
     *
     * @var list<string>
     */
    public const HIDDEN_HUB_KEYS = [
        'core.register',
    ];

    public function __construct(
        private readonly FormHubAuthorization $formsAccess,
    ) {}

    public static function isHiddenFromHub(string $key): bool
    {
        return in_array($key, self::HIDDEN_HUB_KEYS, true);
    }

    /**
     * @param  array{
     *     q?: string|null,
     *     type?: string|null,
     *     module?: string|null,
     *     status?: string|null,
     *     embedding?: string|null,
     * }  $filters
     * @return Collection<int, FormDefinition>
     */
    public function filtered(
        FormRegistry $registry,
        ?User $user,
        array $filters = [],
        ?string $ownerPlugin = null,
    ): Collection {
        $canSeeDrafts = $this->formsAccess->canUseFullFormsAdmin($user);

        return collect($registry->all())
            ->filter(static function (FormDefinition $form) use ($filters, $canSeeDrafts, $ownerPlugin): bool {
                if (self::isHiddenFromHub($form->key)) {
                    return false;
                }

                if ($ownerPlugin !== null && ($form->ownerPlugin ?? null) !== $ownerPlugin) {
                    return false;
                }

                if ($form->status === FormDefinition::STATUS_DRAFT && ! $canSeeDrafts) {
                    return false;
                }

                $q = trim((string) ($filters['q'] ?? ''));
                if ($q !== '' && ! str_contains(mb_strtolower($form->name), mb_strtolower($q))
                    && ! str_contains(mb_strtolower($form->key), mb_strtolower($q))) {
                    return false;
                }

                if (($filters['type'] ?? '') !== '' && $form->type !== $filters['type']) {
                    return false;
                }

                if (($filters['module'] ?? '') !== '') {
                    $owner = $form->ownerModule ?? $form->ownerPlugin ?? 'core';
                    if ($owner !== $filters['module']) {
                        return false;
                    }
                }

                if (($filters['status'] ?? '') !== '' && $form->status !== $filters['status']) {
                    return false;
                }

                $embedding = $filters['embedding'] ?? '';
                if ($embedding === 'yes' && ! $form->embeddable) {
                    return false;
                }
                if ($embedding === 'no' && ($form->embeddable || $form->external)) {
                    return false;
                }
                if ($embedding === 'external' && ! $form->external) {
                    return false;
                }

                return true;
            })
            ->values();
    }

    /**
     * @return list<string>
     */
    public function ownerLabels(FormRegistry $registry): array
    {
        return collect($registry->all())
            ->reject(static fn (FormDefinition $form): bool => self::isHiddenFromHub($form->key))
            ->map(static fn (FormDefinition $form): string => $form->ownerModule ?? $form->ownerPlugin ?? 'core')
            ->unique()
            ->sort()
            ->values()
            ->all();
    }
}
