<?php

declare(strict_types=1);

namespace Yepr\Plugin\Fields\DataTable\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * The output layout tmpl/datatable.php, rendered the way FieldsPlugin renders it: included with
 * $field, $item, $context and $fieldParams in scope.
 *
 * $fieldParams is a Joomla Registry at runtime; the layout only calls get(), so a stand-in will do.
 */
final class OutputLayoutTest extends TestCase
{
    private const LAYOUT = __DIR__ . '/../../src/plugins/fields/datatable/tmpl/datatable.php';

    /**
     * @param  array<string, mixed>|string  $value
     * @param  array<string, mixed>         $params
     */
    private function render(array|string $value, array $params = []): string
    {
        $field = (object) [
            'id'    => 7,
            'label' => 'Prices & more',
            'value' => \is_array($value) ? json_encode($value) : $value,
        ];
        $item = (object) ['id' => 12];

        $context     = 'com_content.article';
        $fieldParams = new class ($params) {
            /** @param array<string, mixed> $params */
            public function __construct(private array $params)
            {
            }

            public function get(string $key, mixed $default = null): mixed
            {
                return $this->params[$key] ?? $default;
            }
        };

        ob_start();
        include self::LAYOUT;

        return (string) ob_get_clean();
    }

    private function dom(string $html): \DOMXPath
    {
        $document = new \DOMDocument();
        $document->loadHTML('<?xml encoding="UTF-8"><body>' . $html . '</body>', LIBXML_NOERROR);

        return new \DOMXPath($document);
    }

    /**
     * @return list<\DOMElement>
     */
    private static function elements(\DOMXPath $xpath, string $query): array
    {
        $elements = [];

        foreach ($xpath->query($query) ?: [] as $node) {
            if ($node instanceof \DOMElement) {
                $elements[] = $node;
            }
        }

        return $elements;
    }

    public function testAnEmptyValueRendersNothing(): void
    {
        self::assertSame('', trim($this->render('')));
        self::assertSame('', trim($this->render(['caption' => 'Only a caption'])));
    }

    public function testHeaderRowGivesColumnHeaders(): void
    {
        $xpath = $this->dom($this->render([
            'caption'    => 'Prices',
            'header_row' => true,
            'rows'       => [['Item', 'Price'], ['Tea', '2.50']],
        ]));

        self::assertSame('Prices', $xpath->evaluate('string(//table/caption)'));
        self::assertCount(2, self::elements($xpath, '//thead/tr/th[@scope="col"]'));
        self::assertCount(2, self::elements($xpath, '//tbody/tr/td'));
        self::assertCount(0, self::elements($xpath, '//tbody//th'));
    }

    public function testHeaderColumnGivesRowHeadersAndAnEmptyCornerIsNoHeader(): void
    {
        $xpath = $this->dom($this->render([
            'header_row'    => true,
            'header_column' => true,
            'rows'          => [['', 'Mon', 'Tue'], ['Open', '9', '10'], ['Closed', '17', '18']],
        ]));

        self::assertCount(1, self::elements($xpath, '//thead/tr/td'), 'The empty corner is a td.');
        self::assertCount(2, self::elements($xpath, '//thead/tr/th[@scope="col"]'));
        self::assertSame(['Open', 'Closed'], array_map(
            static fn (\DOMElement $element): string => $element->textContent,
            self::elements($xpath, '//tbody/tr/th[@scope="row"]')
        ));
    }

    public function testWithoutHeadersThereIsNoTheadAndNoTh(): void
    {
        $xpath = $this->dom($this->render(['rows' => [['a', 'b'], ['c', 'd']]]));

        self::assertCount(0, self::elements($xpath, '//thead'));
        self::assertCount(0, self::elements($xpath, '//th'));
        self::assertCount(4, self::elements($xpath, '//td'));
    }

    public function testEverythingIsEscaped(): void
    {
        $html = $this->render(
            [
                'caption'    => '<img src=x onerror=alert(1)>',
                'header_row' => true,
                'rows'       => [['<b>h</b>'], ['" onmouseover="x']],
            ],
            ['table_class' => '" onclick="alert(1)']
        );

        self::assertStringNotContainsString('<img', $html);
        self::assertStringNotContainsString('<b>', $html);
        self::assertStringNotContainsString('" onclick', $html);
        self::assertStringNotContainsString('" onmouseover', $html);
        self::assertStringContainsString('&lt;b&gt;h&lt;/b&gt;', $html);
    }

    public function testTheScrollRegionIsNamedByTheCaption(): void
    {
        $xpath   = $this->dom($this->render(['caption' => 'Prices', 'rows' => [['a']]]));
        $regions = self::elements($xpath, '//div[@role="region"]');

        self::assertCount(1, $regions);
        self::assertSame('0', $regions[0]->getAttribute('tabindex'));

        $captionId = $regions[0]->getAttribute('aria-labelledby');
        self::assertSame('datatable-caption-7-12', $captionId);
        self::assertSame('Prices', $xpath->evaluate('string(//caption[@id="' . $captionId . '"])'));
    }

    public function testWithoutACaptionTheRegionIsNamedByTheFieldLabel(): void
    {
        $xpath = $this->dom($this->render(['rows' => [['a']]]));

        self::assertSame('Prices & more', $xpath->evaluate('string(//div[@role="region"]/@aria-label)'));
    }

    public function testTheScrollRegionAndTheClassFollowTheOptions(): void
    {
        $xpath = $this->dom($this->render(['rows' => [['a']]], ['responsive' => 0, 'table_class' => 'table table-striped']));

        self::assertCount(0, self::elements($xpath, '//div[@role="region"]'));
        self::assertSame('table table-striped', $xpath->evaluate('string(//table/@class)'));
    }
}
