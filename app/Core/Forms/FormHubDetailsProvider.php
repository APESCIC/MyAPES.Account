<?php

namespace App\Core\Forms;

/**
 * Supplies read-only form metadata for the Forms hub detail page (#991).
 */
interface FormHubDetailsProvider
{
    public function supports(string $formKey): bool;

    /**
     * @return list<FormField>
     */
    public function fields(string $formKey): array;
}