<?php

namespace Plugins\Recruitment\Embed;

use App\Core\Embed\Contracts\EmbeddableForm;
use App\Core\Embed\Contracts\EmbedFormRepository;
use Plugins\Recruitment\Models\RecruitmentForm;

/**
 * Hub keys recruitment.form.{id} and public keys ref_*.
 */
final class RecruitmentFormRepository implements EmbedFormRepository
{
    public function findByFormKey(string $formKey): ?EmbeddableForm
    {
        if (! str_starts_with($formKey, 'recruitment.form.')) {
            return null;
        }

        $id = (int) substr($formKey, strlen('recruitment.form.'));

        return $id > 0 ? RecruitmentForm::query()->find($id) : null;
    }

    public function findByPublicKey(string $publicKey): ?EmbeddableForm
    {
        if (! str_starts_with($publicKey, 'ref_')) {
            return null;
        }

        return RecruitmentForm::query()->where('public_key', $publicKey)->first();
    }
}
