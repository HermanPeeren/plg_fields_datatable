<?php

/**
 * @package     DataTable
 *
 * @copyright   Copyright (C) 2026 Yepr, Herman Peeren. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Yepr\Plugin\Fields\DataTable\Table;

\defined('_JEXEC') or die;

/**
 * The value of a data table field: a caption, which row and column hold headers, and the cells.
 *
 * Everything that reads or writes the value goes through this class: the form field when it shows
 * the editor and when it filters what was posted, the output layout, and the API. So the shape of
 * the value is decided in one place, and none of those has to trust what is stored.
 *
 * Cells are plain text. They are stored as typed and escaped where they are output.
 *
 * Joomla stores the value of a custom field in one text column. A posted associative array is
 * stored as JSON by the system plugin "Fields", so the stored value is a JSON string, or, inside a
 * subform, an array that is part of the subform's JSON.
 *
 * @since  0.1.0
 */
final class TableValue
{
	/**
	 * Upper limits that hold whatever a field's options say, so that a stored value can never make
	 * the editor or the page unreasonably large.
	 *
	 * @since  0.1.0
	 */
	public const MAX_ROWS = 500;

	public const MAX_COLUMNS = 50;

	public const MAX_CELL_LENGTH = 2000;

	/**
	 * @param   string              $caption       The table's caption, its accessible name.
	 * @param   bool                $headerRow     Whether the first row holds the column headers.
	 * @param   bool                $headerColumn  Whether the first column holds the row headers.
	 * @param   list<list<string>>  $rows          The cells; every row has the same number of cells.
	 *
	 * @since   0.1.0
	 */
	private function __construct(
		public readonly string $caption,
		public readonly bool $headerRow,
		public readonly bool $headerColumn,
		public readonly array $rows
	) {
	}

	/**
	 * A table with empty cells, for the editor of a field that has no value yet.
	 *
	 * @param   int  $rows     Number of rows.
	 * @param   int  $columns  Number of columns.
	 *
	 * @return  self
	 *
	 * @since   0.1.0
	 */
	public static function blank(int $rows, int $columns): self
	{
		$rows    = max(1, min($rows, self::MAX_ROWS));
		$columns = max(1, min($columns, self::MAX_COLUMNS));

		return new self('', true, false, array_fill(0, $rows, array_fill(0, $columns, '')));
	}

	/**
	 * Read a value as it is stored or posted.
	 *
	 * Accepts a JSON string (as stored), an array (as part of a subform's value), an object (as
	 * posted, after the form's Registry) or anything else, which gives an empty table. Cuts the table down to the limits, makes all rows
	 * equally long and drops empty rows and columns at the end.
	 *
	 * @param   mixed  $stored      The stored or posted value.
	 * @param   int    $maxRows     The most rows to keep.
	 * @param   int    $maxColumns  The most columns to keep.
	 *
	 * @return  self
	 *
	 * @since   0.1.0
	 */
	public static function fromStored(mixed $stored, int $maxRows = self::MAX_ROWS, int $maxColumns = self::MAX_COLUMNS): self
	{
		if (\is_string($stored)) {
			$stored = trim($stored) === '' ? [] : json_decode($stored, true);
		}

		// Form::filter() takes the posted value from a Registry, which turns every associative
		// array into a stdClass: the posted table arrives as an object, its rows as arrays.
		if (\is_object($stored)) {
			$stored = json_decode((string) json_encode($stored), true);
		}

		if (!\is_array($stored)) {
			$stored = [];
		}

		$maxRows    = max(1, min($maxRows, self::MAX_ROWS));
		$maxColumns = max(1, min($maxColumns, self::MAX_COLUMNS));

		$rows = [];

		foreach (\is_array($stored['rows'] ?? null) ? $stored['rows'] : [] as $row) {
			if (\count($rows) === $maxRows) {
				break;
			}

			if (!\is_array($row)) {
				continue;
			}

			$cells = [];

			foreach ($row as $cell) {
				if (\count($cells) === $maxColumns) {
					break;
				}

				$cells[] = self::text($cell);
			}

			$rows[] = $cells;
		}

		return new self(
			self::text($stored['caption'] ?? ''),
			self::flag($stored['header_row'] ?? false),
			self::flag($stored['header_column'] ?? false),
			self::trim($rows)
		);
	}

	/**
	 * Whether there is nothing to show: no text in any cell. A caption alone is no table.
	 *
	 * @return  bool
	 *
	 * @since   0.1.0
	 */
	public function isEmpty(): bool
	{
		return $this->rows === [];
	}

	/**
	 * The number of columns.
	 *
	 * @return  int
	 *
	 * @since   0.1.0
	 */
	public function columnCount(): int
	{
		return $this->rows === [] ? 0 : \count($this->rows[0]);
	}

	/**
	 * The value in the form it is stored in, and given to the API.
	 *
	 * @return  array{caption: string, header_row: bool, header_column: bool, rows: list<list<string>>}
	 *
	 * @since   0.1.0
	 */
	public function toArray(): array
	{
		return [
			'caption'       => $this->caption,
			'header_row'    => $this->headerRow,
			'header_column' => $this->headerColumn,
			'rows'          => $this->rows,
		];
	}

	/**
	 * A cell or caption as plain text: one string, no control characters except tab and newline,
	 * no surrounding white space, not longer than MAX_CELL_LENGTH characters.
	 *
	 * @param   mixed  $value  A posted or stored value.
	 *
	 * @return  string
	 *
	 * @since   0.1.0
	 */
	private static function text(mixed $value): string
	{
		if (!\is_scalar($value)) {
			return '';
		}

		$text = (string) $value;

		// Invalid UTF-8 would make json_encode() fail and the value disappear on save.
		if (!mb_check_encoding($text, 'UTF-8')) {
			$text = mb_convert_encoding($text, 'UTF-8', 'UTF-8');
		}

		$text = (string) preg_replace('/[\x00-\x08\x0B-\x1F\x7F]/u', '', $text);

		return mb_substr(trim($text), 0, self::MAX_CELL_LENGTH);
	}

	/**
	 * A checkbox value as a boolean: a posted "1" or a stored true.
	 *
	 * @param   mixed  $value  A posted or stored value.
	 *
	 * @return  bool
	 *
	 * @since   0.1.0
	 */
	private static function flag(mixed $value): bool
	{
		return \in_array($value, [true, 1, '1', 'true', 'on'], true);
	}

	/**
	 * Make all rows as long as the longest one, then drop empty rows and columns at the end.
	 *
	 * Empty rows and columns in between stay: an editor may want an empty row as a separator.
	 *
	 * @param   list<list<string>>  $rows  The cells.
	 *
	 * @return  list<list<string>>
	 *
	 * @since   0.1.0
	 */
	private static function trim(array $rows): array
	{
		$isEmpty = static fn (array $cells): bool => implode('', $cells) === '';

		while ($rows !== [] && $isEmpty($rows[\count($rows) - 1])) {
			array_pop($rows);
		}

		if ($rows === []) {
			return [];
		}

		$width = max(array_map('count', $rows));

		while ($width > 0 && $isEmpty(array_map(static fn (array $row): string => $row[$width - 1] ?? '', $rows))) {
			$width--;
		}

		return array_map(
			static fn (array $row): array => array_pad(\array_slice($row, 0, $width), $width, ''),
			$rows
		);
	}
}
