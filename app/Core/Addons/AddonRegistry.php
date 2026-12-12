<?php

namespace App\Core\Addons;

use App\Core\Integrations\Integration;
use App\Core\Integrations\IntegrationRegistry;
use App\Core\Settings\AppSettings;
use App\Core\Settings\SettingDefinition;
use Illuminate\Support\Carbon;
use InvalidArgumentException;

/**
 * Catalogue façade over Integrations as Add-ons (ADR 0002 / #1092).
 *
 * Settings groups stay `integration_{key}`. Enablement is a separate
 * `addons` settings group so keys and Integrations URLs do not change.
 */
final class AddonRegistry
{
    public const HEALTH_UNKNOWN = 'unknown';

    public const HEALTH_HEALTHY = 'healthy';

    public const HEALTH_UNHEALTHY = 'unhealthy';

    public const ENABLEMENT_GROUP = 'addons';

    public function __construct(
        private readonly IntegrationRegistry $integrations,
        private readonly AppSettings $settings,
    ) {}

    /**
     * @return array<string, Integration>
     */
    public function all(): array
    {
        return $this->integrations->all();
    }

    public function has(string $key): bool
    {
        return $this->integrations->has($key);
    }

    public function get(string $key): Integration
    {
        return $this->integrations->get($key);
    }

    public function defineEnablementSettings(): void
    {
        foreach (array_keys($this->integrations->all()) as $key) {
            $this->settings->define(new SettingDefinition(
                self::ENABLEMENT_GROUP,
                $this->enabledKey($key),
                SettingDefinition::BOOLEAN,
                default: true,
                rules: ['boolean'],
            ));
        }
    }

    public function isEnabled(string $key): bool
    {
        $this->get($key);

        try {
            return (bool) $this->settings->get(self::ENABLEMENT_GROUP, $this->enabledKey($key));
        } catch (InvalidArgumentException) {
            return true;
        }
    }

    public function enable(string $key, ?int $userId = null): void
    {
        $this->setEnabled($key, true, $userId);
    }

    public function disable(string $key, ?int $userId = null): void
    {
        $this->setEnabled($key, false, $userId);
    }

    /**
     * @return self::HEALTH_*
     */
    public function health(string $key): string
    {
        $this->get($key);

        if (! $this->integrations->testable($key)) {
            return self::HEALTH_UNKNOWN;
        }

        $last = $this->integrations->lastTest($key);
        if ($last === null) {
            return self::HEALTH_UNKNOWN;
        }

        return $last['ok'] ? self::HEALTH_HEALTHY : self::HEALTH_UNHEALTHY;
    }

    /**
     * Runs the add-on's tester. The tester must never return or log secrets.
     */
    public function test(string $key): ?string
    {
        return $this->integrations->test($key);
    }

    /**
     * @return array{ok: bool, error: ?string, at: Carbon}|null
     */
    public function lastTest(string $key): ?array
    {
        return $this->integrations->lastTest($key);
    }

    public function configured(string $key): bool
    {
        return $this->integrations->configured($key);
    }

    public function status(string $key): string
    {
        return $this->integrations->status($key);
    }

    private function setEnabled(string $key, bool $enabled, ?int $userId): void
    {
        $this->get($key);
        $this->defineEnablementSettings();
        $this->settings->set(self::ENABLEMENT_GROUP, [
            $this->enabledKey($key) => $enabled,
        ], $userId);
    }

    private function enabledKey(string $key): string
    {
        return 'enabled_'.$key;
    }
}
