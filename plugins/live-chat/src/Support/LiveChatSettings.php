<?php

namespace Plugins\LiveChat\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Plugins\LiveChat\Models\LiveChatSetting;

final class LiveChatSettings
{
    /**
     * @return array<string, array{open: string, close: string}|null>
     */
    public static function defaultOpeningHours(): array
    {
        $weekday = ['open' => '09:00', 'close' => '17:00'];

        return [
            'mon' => $weekday,
            'tue' => $weekday,
            'wed' => $weekday,
            'thu' => $weekday,
            'fri' => $weekday,
            'sat' => null,
            'sun' => null,
        ];
    }

    public function current(): LiveChatSetting
    {
        $settings = LiveChatSetting::query()->first();
        if ($settings !== null) {
            return $settings;
        }

        return LiveChatSetting::query()->create([
            'widget_enabled' => true,
            'welcome_message' => 'Hello. How can we help you today?',
            'offline_message' => 'We are away just now. Please try again during opening hours, or open a ticket on MyAPES Account.',
            'opening_hours' => self::defaultOpeningHours(),
            'ask_name' => true,
            'ask_email' => true,
            'allowed_origins' => [],
            'retention_months' => 12,
            'public_key' => 'lc_'.Str::lower(Str::random(24)),
        ]);
    }

    public function widgetAvailable(): bool
    {
        $settings = $this->current();

        return app(LiveChatState::class)->enabled() && $settings->widget_enabled;
    }

    public function isOpenNow(?CarbonImmutable $now = null): bool
    {
        $now ??= CarbonImmutable::now('Europe/London');
        $hours = $this->current()->opening_hours ?? self::defaultOpeningHours();
        $key = strtolower($now->format('D'));
        $map = ['mon' => 'mon', 'tue' => 'tue', 'wed' => 'wed', 'thu' => 'thu', 'fri' => 'fri', 'sat' => 'sat', 'sun' => 'sun'];
        $day = $hours[$map[$key] ?? ''] ?? null;
        if (! is_array($day) || empty($day['open']) || empty($day['close'])) {
            return false;
        }

        $open = $now->setTimeFromTimeString((string) $day['open']);
        $close = $now->setTimeFromTimeString((string) $day['close']);

        return $now->greaterThanOrEqualTo($open) && $now->lessThan($close);
    }

    /**
     * @return list<string>
     */
    public function frameAncestors(): array
    {
        $origins = array_values(array_filter(
            array_map('strval', $this->current()->allowed_origins ?? []),
            static fn (string $origin): bool => $origin !== '',
        ));

        $appOrigin = rtrim((string) config('app.url'), '/');
        if ($appOrigin !== '') {
            $origins[] = $appOrigin;
        }

        return array_values(array_unique($origins));
    }

    public function originAllowed(?string $origin): bool
    {
        if ($origin === null || $origin === '') {
            return false;
        }

        $normalised = rtrim($origin, '/');

        return in_array($normalised, $this->frameAncestors(), true);
    }
}
