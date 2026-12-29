<?php

namespace App\Support\Navigation;

/**
 * An Admin menu entry contributed by a plugin (#1160).
 */
final readonly class AdminPluginNavigationItem
{
    /**
     * @param  list<string>  $abilities
     * @param  list<string>  $patterns
     * @param  list<string>  $keywords
     */
    public function __construct(
        public string $key,
        public string $label,
        public string $routeName,
        public string $icon,
        public array $abilities,
        public array $patterns,
        public array $keywords = [],
    ) {}
}
