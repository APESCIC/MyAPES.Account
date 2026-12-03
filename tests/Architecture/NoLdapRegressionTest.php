<?php

namespace Tests\Architecture;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * Stops directory-protocol code and packages from returning after v0.86.0 (#1040).
 */
#[Group('architecture')]
class NoLdapRegressionTest extends TestCase
{
    public function test_application_tree_has_no_ldap_calls_keys_packages_or_resolvers(): void
    {
        $root = dirname(__DIR__, 2);
        $violations = array_merge(
            $this->functionCallsUnder($root.'/app'),
            $this->configKeysUnder($root.'/config'),
            $this->composerPackages($root.'/composer.json'),
            $this->resolverClassesUnder($root.'/app'),
        );

        $this->assertSame(
            [],
            $violations,
            "LDAP regression:\n- ".implode("\n- ", $violations),
        );
    }

    public function test_detector_flags_a_synthetic_ldap_connect_call(): void
    {
        $snippet = "<?php\n\$link = ldap_connect('ldap.example');\n";

        $this->assertSame(
            ['snippet.php:2: ldap_connect'],
            $this->functionCallsInSource('snippet.php', $snippet),
        );
    }

    public function test_detector_flags_a_synthetic_config_key_package_and_resolver(): void
    {
        $this->assertSame(
            ['config.php: LDAP_HOST'],
            $this->configKeysInSource('config.php', "<?php\nreturn ['host' => env('LDAP_HOST')];\n"),
        );
        $this->assertSame(
            ['require: directorytree/ldaprecord'],
            $this->packagesInManifest([
                'require' => ['directorytree/ldaprecord' => '^1.0'],
                'require-dev' => [],
            ]),
        );
        $this->assertSame(
            ['Resolver.php: class LdapUserResolver'],
            $this->resolverClassesInSource('Resolver.php', "<?php\nclass LdapUserResolver {}\n"),
        );
    }

    /**
     * @return list<string>
     */
    private function functionCallsUnder(string $directory): array
    {
        $hits = [];

        foreach ($this->phpFiles($directory) as $file) {
            $hits = array_merge(
                $hits,
                $this->functionCallsInSource($file, (string) file_get_contents($file)),
            );
        }

        return $hits;
    }

    /**
     * @return list<string>
     */
    private function functionCallsInSource(string $path, string $source): array
    {
        $hits = [];

        foreach (preg_split("/\R/", $source) ?: [] as $index => $line) {
            if (preg_match('/\b(ldap_[a-zA-Z0-9_]+)\s*\(/', $line, $matches) === 1) {
                $hits[] = $path.':'.($index + 1).': '.$matches[1];
            }
        }

        return $hits;
    }

    /**
     * @return list<string>
     */
    private function configKeysUnder(string $directory): array
    {
        $hits = [];

        foreach ($this->phpFiles($directory) as $file) {
            $hits = array_merge(
                $hits,
                $this->configKeysInSource($file, (string) file_get_contents($file)),
            );
        }

        return $hits;
    }

    /**
     * @return list<string>
     */
    private function configKeysInSource(string $path, string $source): array
    {
        $hits = [];

        if (preg_match_all('/\b(LDAP_[A-Z0-9_]+)\b/', $source, $matches) > 0) {
            foreach (array_unique($matches[1]) as $key) {
                $hits[] = $path.': '.$key;
            }
        }

        return $hits;
    }

    /**
     * @return list<string>
     */
    private function composerPackages(string $path): array
    {
        $decoded = json_decode((string) file_get_contents($path), true);
        $this->assertIsArray($decoded);

        return $this->packagesInManifest($decoded);
    }

    /**
     * @param  array<string, mixed>  $manifest
     * @return list<string>
     */
    private function packagesInManifest(array $manifest): array
    {
        $hits = [];

        foreach (['require', 'require-dev'] as $section) {
            $packages = $manifest[$section] ?? [];
            if (! is_array($packages)) {
                continue;
            }

            foreach (array_keys($packages) as $package) {
                if (is_string($package) && stripos($package, 'ldap') !== false) {
                    $hits[] = $section.': '.$package;
                }
            }
        }

        return $hits;
    }

    /**
     * @return list<string>
     */
    private function resolverClassesUnder(string $directory): array
    {
        $hits = [];

        foreach ($this->phpFiles($directory) as $file) {
            $hits = array_merge(
                $hits,
                $this->resolverClassesInSource($file, (string) file_get_contents($file)),
            );
        }

        return $hits;
    }

    /**
     * @return list<string>
     */
    private function resolverClassesInSource(string $path, string $source): array
    {
        $hits = [];

        if (preg_match('/\bclass\s+(Ldap[A-Za-z0-9_]*)\b/', $source, $matches) === 1) {
            $hits[] = $path.': class '.$matches[1];
        }

        foreach (['LdapUserResolver', 'LdapGroupResolver'] as $className) {
            if (preg_match('/\bclass\s+'.$className.'\b/', $source) !== 1
                && preg_match('/\b'.$className.'\b/', $source) === 1) {
                $hits[] = $path.': '.$className;
            }
        }

        return $hits;
    }

    /**
     * @return list<string>
     */
    private function phpFiles(string $directory): array
    {
        if (! is_dir($directory)) {
            return [];
        }

        $files = [];
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directory, RecursiveDirectoryIterator::SKIP_DOTS),
        );

        /** @var SplFileInfo $file */
        foreach ($iterator as $file) {
            if ($file->isFile() && $file->getExtension() === 'php') {
                $files[] = $file->getPathname();
            }
        }

        sort($files);

        return $files;
    }
}
