<?php

declare(strict_types=1);

namespace Yepr\Plugin\Fields\DataTable\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yepr\Plugin\Fields\DataTable\Table\TableValue;

/**
 * The shape of the value: what is posted and stored comes out as one predictable table.
 */
final class TableValueTest extends TestCase
{
    public function testReadsAStoredJsonValue(): void
    {
        $table = TableValue::fromStored(json_encode([
            'caption'       => 'Opening hours',
            'header_row'    => true,
            'header_column' => true,
            'rows'          => [['Day', 'From', 'To'], ['Monday', '9:00', '17:00']],
        ]));

        self::assertSame('Opening hours', $table->caption);
        self::assertTrue($table->headerRow);
        self::assertTrue($table->headerColumn);
        self::assertSame([['Day', 'From', 'To'], ['Monday', '9:00', '17:00']], $table->rows);
        self::assertSame(3, $table->columnCount());
    }

    public function testReadsAPostedValueWithCheckboxStrings(): void
    {
        $table = TableValue::fromStored([
            'caption'       => ' Prices ',
            'header_row'    => '1',
            'header_column' => '0',
            'rows'          => ['0' => ['0' => 'Item', '1' => 'Price'], '1' => ['0' => 'Tea', '1' => '2.50']],
        ]);

        self::assertSame('Prices', $table->caption);
        self::assertTrue($table->headerRow);
        self::assertFalse($table->headerColumn);
        self::assertSame([['Item', 'Price'], ['Tea', '2.50']], $table->rows);
    }

    public function testReadsAPostedValueAsTheFormsRegistryGivesIt(): void
    {
        // Form::filter() gets the value from a Registry: associative arrays become objects.
        $posted = json_decode(json_encode([
            'caption'       => 'Prices',
            'header_row'    => '1',
            'header_column' => '0',
            'rows'          => [['Tea', '2.50'], ['', '']],
        ], JSON_THROW_ON_ERROR));

        self::assertInstanceOf(\stdClass::class, $posted);

        $table = TableValue::fromStored($posted);

        self::assertSame('Prices', $table->caption);
        self::assertTrue($table->headerRow);
        self::assertSame([['Tea', '2.50']], $table->rows);
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function nothing(): iterable
    {
        yield 'empty string' => [''];
        yield 'null' => [null];
        yield 'not JSON' => ['<b>hello</b>'];
        yield 'JSON scalar' => ['42'];
        yield 'no rows' => [['caption' => 'Only a caption']];
        yield 'only empty cells' => [['rows' => [['', ' '], ['', '']]]];
        yield 'rows not an array' => [['rows' => 'a,b']];
        yield 'an object' => [new \stdClass()];
    }

    #[DataProvider('nothing')]
    public function testAnythingElseIsAnEmptyTable(mixed $stored): void
    {
        self::assertTrue(TableValue::fromStored($stored)->isEmpty());
    }

    public function testRowsAreMadeEquallyLong(): void
    {
        $table = TableValue::fromStored(['rows' => [['a'], ['b', 'c', 'd'], ['e', 'f']]]);

        self::assertSame([['a', '', ''], ['b', 'c', 'd'], ['e', 'f', '']], $table->rows);
    }

    public function testEmptyRowsAndColumnsAtTheEndAreDropped(): void
    {
        $table = TableValue::fromStored(['rows' => [['a', '', ''], ['', '', ''], ['b', '', ''], ['', '', '']]]);

        self::assertSame([['a'], [''], ['b']], $table->rows, 'An empty row in between stays.');
    }

    public function testTheTableIsCutToTheLimits(): void
    {
        $rows  = array_fill(0, 10, array_fill(0, 10, 'x'));
        $table = TableValue::fromStored(['rows' => $rows], 3, 2);

        self::assertCount(3, $table->rows);
        self::assertSame(2, $table->columnCount());
    }

    public function testTheLimitsCannotBeRaisedAboveTheHardLimits(): void
    {
        $rows  = array_fill(0, TableValue::MAX_ROWS + 5, ['x']);
        $table = TableValue::fromStored(['rows' => $rows], PHP_INT_MAX, PHP_INT_MAX);

        self::assertCount(TableValue::MAX_ROWS, $table->rows);
    }

    public function testCellsArePlainTextKeptAsTyped(): void
    {
        $table = TableValue::fromStored(['rows' => [['<script>alert(1)</script>', "a\x00b\x07c", "x\ty"]]]);

        self::assertSame(['<script>alert(1)</script>', 'abc', "x\ty"], $table->rows[0], 'Escaping is the output\'s job.');
    }

    public function testNonScalarCellsBecomeEmpty(): void
    {
        $table = TableValue::fromStored(['rows' => [[['nested'], 'b']]]);

        self::assertSame([['', 'b']], $table->rows);
    }

    public function testLongCellsAreCut(): void
    {
        $table = TableValue::fromStored(['rows' => [[str_repeat('é', TableValue::MAX_CELL_LENGTH + 10)]]]);

        self::assertSame(TableValue::MAX_CELL_LENGTH, mb_strlen($table->rows[0][0]));
    }

    public function testInvalidUtf8DoesNotBreakJsonEncoding(): void
    {
        $table = TableValue::fromStored(['rows' => [["caf\xE9"]]]);

        self::assertNotFalse(json_encode($table->toArray()));
    }

    public function testToArrayRoundTrips(): void
    {
        $value = [
            'caption'       => 'C',
            'header_row'    => true,
            'header_column' => false,
            'rows'          => [['a', 'b'], ['c', 'd']],
        ];

        self::assertSame($value, TableValue::fromStored(json_encode($value))->toArray());
    }

    public function testBlankGivesAnEditableGridWithAHeaderRow(): void
    {
        $table = TableValue::blank(2, 4);

        self::assertSame([['', '', '', ''], ['', '', '', '']], $table->rows);
        self::assertTrue($table->headerRow);
        self::assertTrue($table->isEmpty() === false);
    }

    public function testBlankStaysWithinTheLimits(): void
    {
        self::assertCount(1, TableValue::blank(0, 0)->rows);
        self::assertCount(TableValue::MAX_COLUMNS, TableValue::blank(1, 1000)->rows[0]);
    }
}
