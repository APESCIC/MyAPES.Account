<?php

namespace App\Services\Forms;

use App\Core\Forms\CustomForm;
use App\Core\Forms\FormDefinition;
use App\Core\Forms\FormHubSettings;
use Illuminate\Support\Facades\Schema;
use Plugins\Recruitment\Models\RecruitmentForm;
use Plugins\Tickets\Models\TicketEmbedForm;

/**
 * Idempotent starter forms for Admin → Forms (#1152).
 */
final class DefaultFormInstaller
{
    public const TICKET_KEY = 'tickets.open-a-ticket';

    public const BOOKINGS_KEY = 'core.bookings';

    public const CONTACT_KEY = 'custom.contact-us';

    public const VOLUNTEER_NAME = 'Volunteer application';

    public const CONTACT_NAME = 'Contact us';

    public function install(): void
    {
        if (! Schema::hasTable('form_hub_settings') || ! Schema::hasColumn('form_hub_settings', 'is_default')) {
            return;
        }

        $this->markDefault(self::TICKET_KEY);
        $this->installOpenTicketEmbed();
        $this->markDefault(self::BOOKINGS_KEY);
        $this->installVolunteer();
        $this->installContact();
    }

    public function isDefaultKey(string $key): bool
    {
        if (in_array($key, [self::TICKET_KEY, self::BOOKINGS_KEY, self::CONTACT_KEY], true)) {
            return true;
        }

        if (! Schema::hasTable('form_hub_settings') || ! Schema::hasColumn('form_hub_settings', 'is_default')) {
            return false;
        }

        $row = FormHubSettings::query()->find($key);

        return (bool) ($row?->is_default);
    }

    public function statusFor(string $key, string $fallback): string
    {
        if (! Schema::hasTable('form_hub_settings')) {
            return $fallback;
        }

        $row = FormHubSettings::query()->find($key);
        $status = is_string($row?->status) ? $row->status : '';

        return in_array($status, [
            FormDefinition::STATUS_LIVE,
            FormDefinition::STATUS_PAUSED,
            FormDefinition::STATUS_DRAFT,
        ], true) ? $status : $fallback;
    }

    private function installOpenTicketEmbed(): void
    {
        if (! Schema::hasTable('ticket_embed_forms')
            || ! Schema::hasColumn('ticket_embed_forms', 'hub_form_key')
            || ! class_exists(TicketEmbedForm::class)) {
            return;
        }

        $form = TicketEmbedForm::query()->where('hub_form_key', self::TICKET_KEY)->first();
        if ($form !== null) {
            return;
        }

        TicketEmbedForm::query()->create([
            'name' => 'Open a ticket',
            'hub_form_key' => self::TICKET_KEY,
            'public_key' => TicketEmbedForm::newPublicKey(),
            'signing_secret' => TicketEmbedForm::newSigningSecret(),
            'is_active' => true,
            'status' => $this->statusFor(self::TICKET_KEY, FormDefinition::STATUS_LIVE),
            'embedding_enabled' => true,
            'enabled_services' => TicketEmbedForm::DEFAULT_SERVICES,
            'allowed_origins' => [],
            'honeypot_enabled' => true,
            'min_fill_enabled' => true,
        ]);
    }

    private function markDefault(string $key): void
    {
        FormHubSettings::query()->updateOrCreate(
            ['form_key' => $key],
            ['is_default' => true, 'status' => $this->statusFor($key, FormDefinition::STATUS_LIVE)],
        );
    }

    private function installVolunteer(): void
    {
        if (! Schema::hasTable('recruitment_forms') || ! class_exists(RecruitmentForm::class)) {
            return;
        }

        $form = $this->volunteerForm();
        if ($form === null) {
            $form = RecruitmentForm::query()->create([
                'name' => self::VOLUNTEER_NAME,
                'kind' => RecruitmentForm::KIND_VOLUNTEER,
                'public_key' => RecruitmentForm::newPublicKey(),
                'signing_secret' => RecruitmentForm::newSigningSecret(),
                'status' => RecruitmentForm::STATUS_LIVE,
                'embedding_enabled' => true,
                'allowed_origins' => [],
                'honeypot_enabled' => true,
                'min_fill_enabled' => true,
            ]);
        }

        $this->markDefault($form->registryKey());
    }

    private function volunteerForm(): ?RecruitmentForm
    {
        if (! Schema::hasTable('recruitment_forms') || ! class_exists(RecruitmentForm::class)) {
            return null;
        }

        $marked = FormHubSettings::query()
            ->where('is_default', true)
            ->where('form_key', 'like', 'recruitment.form.%')
            ->orderBy('form_key')
            ->first();

        if ($marked !== null) {
            $id = (int) substr($marked->form_key, strlen('recruitment.form.'));
            $found = RecruitmentForm::query()->find($id);
            if ($found !== null) {
                return $found;
            }
        }

        return RecruitmentForm::query()->where('name', self::VOLUNTEER_NAME)->orderBy('id')->first();
    }

    private function installContact(): void
    {
        if (! Schema::hasTable('custom_forms')) {
            return;
        }

        $form = CustomForm::query()->where('is_default', true)->orderBy('id')->first()
            ?? CustomForm::query()->where('name', self::CONTACT_NAME)->orderBy('id')->first();

        if ($form === null) {
            $form = CustomForm::query()->create([
                'name' => self::CONTACT_NAME,
                'status' => CustomForm::STATUS_LIVE,
                'is_default' => true,
                'public_key' => CustomForm::newPublicKey(),
            ]);
        } elseif (! $form->is_default) {
            $form->forceFill(['is_default' => true])->save();
        }

        $this->markDefault(self::CONTACT_KEY);
        $this->markDefault('custom.form.'.$form->id);
        $this->seedContactFields($form);
    }

    private function seedContactFields(CustomForm $form): void
    {
        if (! Schema::hasTable('custom_form_fields') || $form->fields()->exists()) {
            return;
        }

        $defaults = [
            ['type' => 'short_text', 'label' => 'Your name', 'name' => 'your_name', 'required' => true],
            ['type' => 'email', 'label' => 'Email', 'name' => 'email', 'required' => true],
            ['type' => 'long_message', 'label' => 'Message', 'name' => 'message', 'required' => true],
        ];
        foreach ($defaults as $index => $field) {
            $form->fields()->create($field + ['sort_order' => $index + 1, 'help_text' => null, 'options' => null]);
        }
    }
}
