<?php

namespace App\Core\Embed\Contracts;

/**
 * A public form that can be embedded on an allowlisted parent site.
 *
 * Plugins implement this. Core never names a plugin class.
 */
interface EmbeddableForm
{
    public function getEmbedFormId(): int;

    public function getPublicKey(): string;

    public function acceptsSubmissions(): bool;

    public function allowsOrigin(?string $origin): bool;

    /**
     * CSP frame-ancestors sources for this form. An empty list means no parent may frame it.
     *
     * @return list<string>
     */
    public function frameAncestorsSources(): array;
}
