<?php

declare(strict_types=1);

namespace Yepr\Plugin\Fields\DataTable\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The automated part of docs/security-review.md.
 */
final class SecurityTest extends TestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function phpFiles(): iterable
    {
        $root  = (string) realpath(__DIR__ . '/../../src');
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));

        foreach ($files as $file) {
            if ($file instanceof \SplFileInfo && $file->getExtension() === 'php') {
                yield substr($file->getPathname(), \strlen($root) + 1) => [$file->getPathname()];
            }
        }
    }

    #[DataProvider('phpFiles')]
    public function testEveryFileRefusesDirectAccess(string $file): void
    {
        self::assertMatchesRegularExpression('/^\\\\?defined\(\'_JEXEC\'\) or die;$/m', (string) file_get_contents($file));
    }

    #[DataProvider('phpFiles')]
    public function testNoDangerousFunctions(string $file): void
    {
        $code = (string) file_get_contents($file);

        self::assertDoesNotMatchRegularExpression('/\b(eval|exec|shell_exec|system|passthru|proc_open|popen|unserialize|extract)\s*\(/', $code);
    }

    /**
     * In the layouts every echo writes either an escaped value, a value cast to int, a language
     * string, or HTML built by a closure that escapes. A bare `echo $something` is a mistake.
     */
    public function testLayoutsDoNotEchoRawVariables(): void
    {
        $layouts = array_merge(
            glob(__DIR__ . '/../../src/plugins/fields/datatable/tmpl/*.php') ?: [],
            glob(__DIR__ . '/../../src/plugins/fields/datatable/layouts/*/*.php') ?: []
        );

        self::assertNotEmpty($layouts);

        foreach ($layouts as $layout) {
            preg_match_all('/echo\s+\$(\w+)\s*;/', (string) file_get_contents($layout), $matches);

            // Built safely in the layout itself: $captionId from two ints, $off is ' disabled' or '',
            // $id and $name are escaped once at the top, $key and $action come from literal lists.
            $safe = ['captionId', 'off', 'id', 'name', 'key', 'action'];

            self::assertSame([], array_values(array_diff($matches[1], $safe)), basename($layout));
        }
    }
}
