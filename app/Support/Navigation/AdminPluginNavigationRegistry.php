<?php

namespace App\Support\Navigation;

use Closure;

final class AdminPluginNavigationRegistry
{
    /** @var list<Closure(): list<AdminPluginNavigationItem>> */
    private array $contributors = [];

    public function contribute(Closure $contributor): void
    {
        $this->contributors[] = $contributor;
    }

    /**
     * @return list<AdminPluginNavigationItem>
     */
    public function items(): array
    {
        $items = [];

        foreach ($this->contributors as $contributor) {
            array_push($items, ...$contributor());
        }

        return $items;
    }
}
