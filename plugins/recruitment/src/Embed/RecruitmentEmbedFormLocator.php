<?php

namespace Plugins\Recruitment\Embed;

use App\Core\Embed\Contracts\EmbeddableForm;
use App\Core\Embed\Contracts\EmbedFormLocator;
use Plugins\Recruitment\Models\RecruitmentForm;

/**
 * Resolves a volunteer embed form from its public key.
 */
final class RecruitmentEmbedFormLocator implements EmbedFormLocator
{
    public function findByPublicKey(string $publicKey): ?EmbeddableForm
    {
        if (! str_starts_with($publicKey, 'ref_')) {
            return null;
        }

        return RecruitmentForm::query()->where('public_key', $publicKey)->first();
    }
}
