<?php

/**
 * @package     DataTable
 *
 * @copyright   Copyright (C) 2026 Yepr, Herman Peeren. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Yepr\Plugin\Fields\DataTable\Field;

use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Document\HtmlDocument;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\FormField;
use Joomla\CMS\Language\Text;
use Joomla\Registry\Registry;
use Yepr\Plugin\Fields\DataTable\Table\TableValue;

\defined('_JEXEC') or die;

/**
 * A form field to edit a small data table: a caption, a header row and/or column, and the cells.
 *
 * This is an ordinary form field: it can be used in any form, with
 * `<field name="prices" type="datatable" addfieldprefix="Yepr\Plugin\Fields\DataTable\Field" />`.
 * The fields plugin "Data Table" makes it available as a custom field, and passes the options a
 * site builder chose for that field as attributes (max_rows, max_columns, default_rows,
 * default_columns).
 *
 * The input is rendered by the layout `plg_fields_datatable.editor`, which a template can override
 * in `html/layouts/plg_fields_datatable/editor.php`.
 *
 * @since  0.1.0
 */
final class DatatableField extends FormField
{
	/**
	 * The form field type.
	 *
	 * @var    string
	 * @since  0.1.0
	 */
	protected $type = 'Datatable';

	/**
	 * The layout that renders the input.
	 *
	 * @var    string
	 * @since  0.1.0
	 */
	protected $layout = 'plg_fields_datatable.editor';

	/**
	 * Method to attach a Form object to the field.
	 *
	 * @param   \SimpleXMLElement  $element  The SimpleXMLElement object representing the `<field>` tag for the form field object.
	 * @param   mixed              $value    The form field value to validate.
	 * @param   string             $group    The field name group control value.
	 *
	 * @return  boolean  True on success.
	 *
	 * @since   0.1.0
	 */
	public function setup(\SimpleXMLElement $element, $value, $group = null)
	{
		if (!parent::setup($element, $value, $group)) {
			return false;
		}

		// An empty layout attribute (no "Form Layout" chosen for the custom field) keeps ours.
		if ($this->layout === '') {
			$this->layout = 'plg_fields_datatable.editor';
		}

		return true;
	}

	/**
	 * Filter the posted value into the shape it is stored in.
	 *
	 * The form posts `caption`, `header_row`, `header_column` and `rows[r][c]`. Whatever else is
	 * posted is dropped, the table is cut down to the field's limits, and an empty table becomes an
	 * empty string, so that Joomla deletes the value instead of storing an empty table (and a
	 * required field is reported as empty).
	 *
	 * @param   mixed      $value  The posted value.
	 * @param   ?string    $group  The field name group control value.
	 * @param   ?Registry  $input  The whole posted data.
	 *
	 * @return  mixed  The filtered value: an array, or '' for an empty table.
	 *
	 * @since   0.1.0
	 */
	public function filter($value, $group = null, ?Registry $input = null)
	{
		$table = TableValue::fromStored($value, $this->limit('max_rows', 50), $this->limit('max_columns', 10));

		return $table->isEmpty() ? '' : $table->toArray();
	}

	/**
	 * The data for the editor layout.
	 *
	 * @return  array<string, mixed>
	 *
	 * @since   0.1.0
	 */
	protected function getLayoutData()
	{
		$maxRows    = $this->limit('max_rows', 50);
		$maxColumns = $this->limit('max_columns', 10);
		$table      = TableValue::fromStored($this->value, $maxRows, $maxColumns);

		if ($table->isEmpty()) {
			$table = TableValue::blank($this->limit('default_rows', 3), $this->limit('default_columns', 3));
		}

		return array_merge(parent::getLayoutData(), [
			'table'      => $table,
			'maxRows'    => $maxRows,
			'maxColumns' => $maxColumns,
		]);
	}

	/**
	 * Render the input, after loading the editor's script and style and the texts the script needs.
	 *
	 * @return  string
	 *
	 * @since   0.1.0
	 */
	protected function getInput()
	{
		$app      = Factory::getApplication();
		$document = $app instanceof CMSWebApplicationInterface ? $app->getDocument() : null;

		if ($document instanceof HtmlDocument && !$this->disabled) {
			$assets = $document->getWebAssetManager();
			$assets->getRegistry()->addExtensionRegistryFile('plg_fields_datatable');
			$assets->useScript('plg_fields_datatable.editor')->useStyle('plg_fields_datatable.editor');

			foreach (['CELL_LABEL', 'ROW_ADDED', 'ROW_REMOVED', 'COLUMN_ADDED', 'COLUMN_REMOVED', 'PASTED', 'LIMIT_REACHED'] as $key) {
				Text::script('PLG_FIELDS_DATATABLE_EDITOR_' . $key);
			}
		}

		return parent::getInput();
	}

	/**
	 * The layout paths: the usual ones (template overrides first), then the plugin's own layouts.
	 *
	 * @return  string[]
	 *
	 * @since   0.1.0
	 */
	protected function getLayoutPaths()
	{
		return array_merge(parent::getLayoutPaths(), [JPATH_PLUGINS . '/fields/datatable/layouts']);
	}

	/**
	 * A positive number from an attribute, or the default.
	 *
	 * @param   string  $attribute  The attribute of the `<field>` element.
	 * @param   int     $default    The value when the attribute is missing or not a positive number.
	 *
	 * @return  int
	 *
	 * @since   0.1.0
	 */
	private function limit(string $attribute, int $default): int
	{
		$value = (int) ($this->element[$attribute] ?? 0);

		return $value > 0 ? $value : $default;
	}
}
