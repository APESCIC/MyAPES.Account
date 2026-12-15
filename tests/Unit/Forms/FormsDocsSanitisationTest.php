<?php

namespace Tests\Unit\Forms;

use PHPUnit\Framework\TestCase;

/**
 * Help and forms docs stay accurate and free of embed secrets (#1107).
 */
class FormsDocsSanitisationTest extends TestCase
{
    /**
     * @return list<string>
     */
    private function formsDocPaths(): array
    {
        return [
            'lang/en_GB/help.php',
            'lang/en/help.php',
            'lang/en_GB/public.php',
            'docs/wiki/Forms.md',
            'docs/wiki/Embedding-forms.md',
            'docs/wiki/Guide-Admins.md',
            'docs/wiki/Guide-Staff-volunteers-and-students.md',
            'docs/wiki/Glossary.md',
            'docs/wiki/Plugin-Tickets.md',
            'docs/wiki/Plugin-Recruitment.md',
            'docs/releases/v0.90.0-forms-extensions-notes.md',
        ];
    }

    public function test_help_and_forms_docs_do_not_contain_embed_secrets(): void
    {
        $forbidden = ['tef_', 'ref_', 'signing_secret'];

        foreach ($this->formsDocPaths() as $path) {
            $text = $this->read($path);
            foreach ($forbidden as $needle) {
                $this->assertStringNotContainsString($needle, $text, $path.' contains '.$needle);
            }
        }
    }

    public function test_help_explains_plugin_forms_pause_and_a_disabled_host(): void
    {
        $help = $this->read('lang/en_GB/help.php');

        $this->assertStringContainsString('form-set Extension', $help);
        $this->assertStringContainsString('not a second copy', $help);
        $this->assertStringContainsString('Admin → Forms', $help);
        $this->assertStringContainsString('Pause is per form', $help);
        $this->assertStringContainsString('not found (404)', $help);
        $this->assertStringContainsString('Open all Forms returns to the hub', $help);
    }

    public function test_public_forms_pages_do_not_mention_cloudron(): void
    {
        // public.php still has a historical translation key that names the
        // directory. The rendered public help page is checked in EmbedHelpPagesTest.
        $paths = [
            'docs/wiki/Forms.md',
            'docs/wiki/Embedding-forms.md',
            'docs/wiki/Guide-Staff-volunteers-and-students.md',
            'docs/wiki/Glossary.md',
            'docs/wiki/Plugin-Tickets.md',
            'docs/wiki/Plugin-Recruitment.md',
            'docs/releases/v0.90.0-forms-extensions-notes.md',
        ];

        foreach ($paths as $path) {
            $this->assertDoesNotMatchRegularExpression('/cloudron/i', $this->read($path), $path);
        }
    }

    public function test_english_help_files_stay_in_step(): void
    {
        $this->assertSame(
            $this->read('lang/en_GB/help.php'),
            $this->read('lang/en/help.php'),
        );
    }

    private function read(string $path): string
    {
        $absolute = dirname(__DIR__, 3).DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $path);
        $text = file_get_contents($absolute);
        $this->assertIsString($text, $path);

        return $text;
    }
}
