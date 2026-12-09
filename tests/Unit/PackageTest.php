<?php

declare(strict_types=1);

namespace Yepr\Plugin\Fields\DataTable\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * What Joomla finds by convention, checked without Joomla: a mistake here shows up on a site as a
 * field type that is silently missing, or a language key on screen.
 */
final class PackageTest extends TestCase
{
    private const SRC    = __DIR__ . '/../../src';
    private const PLUGIN = self::SRC . '/plugins/fields/datatable';

    private function manifest(): \SimpleXMLElement
    {
        $xml = simplexml_load_file(self::SRC . '/datatable.xml');
        self::assertInstanceOf(\SimpleXMLElement::class, $xml);

        return $xml;
    }

    public function testTheManifestListsFoldersThatExist(): void
    {
        $manifest = $this->manifest();

        foreach ($manifest->files->folder as $folder) {
            self::assertDirectoryExists(self::PLUGIN . '/' . $folder);
        }

        foreach ($manifest->media->folder as $folder) {
            self::assertDirectoryExists(self::SRC . '/media/plg_fields_datatable/' . $folder);
        }

        self::assertFileExists(self::SRC . '/' . $manifest->scriptfile);
    }

    public function testTheFieldTypeHasALayoutAndOptionsOfTheSameName(): void
    {
        // FieldsPlugin::onCustomFieldsGetTypes(): each tmpl/<type>.php is a field type;
        // getFormPath(): its options are params/<type>.xml.
        self::assertSame(['datatable.php'], array_values(array_diff(scandir(self::PLUGIN . '/tmpl') ?: [], ['.', '..'])));
        self::assertFileExists(self::PLUGIN . '/params/datatable.xml');
    }

    public function testFieldOptionsAndPluginOptionsHaveTheSameNames(): void
    {
        // A field option left empty falls back to the plugin option with the same name.
        $params = simplexml_load_file(self::PLUGIN . '/params/datatable.xml');
        self::assertInstanceOf(\SimpleXMLElement::class, $params);

        $fieldOptions  = array_map('strval', $params->xpath('//fields[@name="fieldparams"]//field/@name') ?: []);
        $pluginOptions = array_map('strval', $this->manifest()->xpath('//config//field/@name') ?: []);

        sort($fieldOptions);
        sort($pluginOptions);

        self::assertSame($pluginOptions, $fieldOptions);
    }

    public function testEveryLanguageKeyUsedIsDefined(): void
    {
        $ini     = (string) file_get_contents(self::PLUGIN . '/language/en-GB/plg_fields_datatable.ini');
        $sysIni  = (string) file_get_contents(self::PLUGIN . '/language/en-GB/plg_fields_datatable.sys.ini');
        $defined = [];

        foreach ([$ini, $sysIni] as $file) {
            preg_match_all('/^([A-Z0-9_]+)=/m', $file, $matches);
            $defined = array_merge($defined, $matches[1]);
        }

        $sources = [self::SRC . '/datatable.xml', self::PLUGIN . '/params/datatable.xml'];
        $files   = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(self::PLUGIN, \FilesystemIterator::SKIP_DOTS));

        foreach ($files as $file) {
            if ($file instanceof \SplFileInfo && $file->getExtension() === 'php') {
                $sources[] = $file->getPathname();
            }
        }

        $used = [];

        foreach ($sources as $source) {
            preg_match_all('/PLG_FIELDS_DATATABLE_[A-Z0-9_]*[A-Z0-9]/', (string) file_get_contents($source), $matches);
            $used = array_merge($used, $matches[0]);
        }

        // Built from a prefix plus a key in the code, so check the keys those make.
        $used  = array_diff($used, ['PLG_FIELDS_DATATABLE_EDITOR']);
        $built = [
            'CELL_LABEL', 'ROW_ADDED', 'ROW_REMOVED', 'COLUMN_ADDED', 'COLUMN_REMOVED', 'PASTED', 'LIMIT_REACHED',
            'HEADER_ROW', 'HEADER_COLUMN', 'ADD_ROW', 'REMOVE_ROW', 'ADD_COLUMN', 'REMOVE_COLUMN',
        ];

        foreach ($built as $key) {
            $used[] = 'PLG_FIELDS_DATATABLE_EDITOR_' . $key;
        }

        self::assertSame([], array_values(array_diff(array_unique($used), $defined)));
    }

    public function testLanguageFilesDoNotUseQq(): void
    {
        foreach (glob(self::PLUGIN . '/language/en-GB/*.ini') ?: [] as $file) {
            self::assertStringNotContainsString('"_QQ_"', (string) file_get_contents($file), basename($file));
        }
    }

    public function testTheWebAssetsPointAtFilesThatExist(): void
    {
        $assets = json_decode((string) file_get_contents(self::SRC . '/media/plg_fields_datatable/joomla.asset.json'), true);
        self::assertIsArray($assets);

        foreach ($assets['assets'] as $asset) {
            $folder = $asset['type'] === 'script' ? 'js' : 'css';
            self::assertFileExists(self::SRC . '/media/plg_fields_datatable/' . $folder . '/' . basename($asset['uri']));
        }
    }
}
