<?php

/**
 * @package     DataTable
 *
 * @copyright   Copyright (C) 2026 Yepr, Herman Peeren. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Yepr\Plugin\Fields\DataTable\Table\TableValue;

/**
 * Output of a data table field on the site.
 *
 * Override it in templates/<your template>/html/plg_fields_datatable/datatable.php.
 *
 * In scope (from FieldsPlugin::onCustomFieldsPrepareField()):
 *
 * @var  \stdClass                  $field        The field; $field->value is the stored value (JSON)
 * @var  \stdClass                  $item         The article, contact, user… the field belongs to
 * @var  string                     $context      For example com_content.article
 * @var  \Joomla\Registry\Registry  $fieldParams  The plugin's options, overridden by the field's
 */

$table = TableValue::fromStored($field->value);

if ($table->isEmpty()) {
	return;
}

$escape     = static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
$tableClass = trim((string) $fieldParams->get('table_class', 'table'));
$responsive = (int) $fieldParams->get('responsive', 1) === 1;
$captionId  = 'datatable-caption-' . (int) $field->id . '-' . (int) ($item->id ?? 0);
$rows       = $table->rows;
$headRow    = $table->headerRow ? array_shift($rows) : null;

/**
 * A header cell, or an empty data cell when there is no header text (the corner above the row
 * headers): an empty `<th>` is a header for nothing.
 */
$headerCell = static fn (string $text, string $scope): string => $text === ''
	? '<td></td>'
	: '<th scope="' . $scope . '">' . $escape($text) . '</th>';
?>
<?php if ($responsive) : ?>
<div class="table-responsive datatable-scroll" role="region" tabindex="0"
	<?php echo $table->caption !== '' ? 'aria-labelledby="' . $captionId . '"' : 'aria-label="' . $escape((string) $field->label) . '"'; ?>>
<?php endif; ?>
<table<?php echo $tableClass !== '' ? ' class="' . $escape($tableClass) . '"' : ''; ?>>
	<?php if ($table->caption !== '') : ?>
		<caption id="<?php echo $captionId; ?>"><?php echo $escape($table->caption); ?></caption>
	<?php endif; ?>
	<?php if ($headRow !== null) : ?>
		<thead>
			<tr>
				<?php foreach ($headRow as $text) : ?>
					<?php echo $headerCell($text, 'col'); ?>
				<?php endforeach; ?>
			</tr>
		</thead>
	<?php endif; ?>
	<?php if ($rows !== []) : ?>
		<tbody>
			<?php foreach ($rows as $cells) : ?>
				<tr>
					<?php foreach ($cells as $column => $text) : ?>
						<?php if ($column === 0 && $table->headerColumn) : ?>
							<?php echo $headerCell($text, 'row'); ?>
						<?php else : ?>
							<td><?php echo $escape($text); ?></td>
						<?php endif; ?>
					<?php endforeach; ?>
				</tr>
			<?php endforeach; ?>
		</tbody>
	<?php endif; ?>
</table>
<?php if ($responsive) : ?>
</div>
<?php endif; ?>
