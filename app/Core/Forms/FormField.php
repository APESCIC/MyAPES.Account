<?php

namespace App\Core\Forms;

/**
 * A single field on a public form, for read-only display in Admin → Forms (#991).
 */
final readonly class FormField
{
    public function __construct(
        public string $name,
        public string $label,
        public bool $required = false,
        public ?string $note = null,
    ) {}
}