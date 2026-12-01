<?php

namespace App\Core\Auth;

final readonly class OidcIdentity
{
    /**
     * @param  list<string>  $groups
     */
    public function __construct(
        public ?string $subject,
        public ?string $email,
        public ?string $name,
        public array $groups = [],
        public ?string $preferredUsername = null,
    ) {}
}
