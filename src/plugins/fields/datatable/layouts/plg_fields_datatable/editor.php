<?php

/**
 * @package     DataTable
 *
 * @copyright   Copyright (C) 2026 Yepr, Herman Peeren. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/**
 * The input of the form field "datatable": the table editor.
 *
 * Override it in templates/<your template>/html/layouts/plg_fields_datatable/editor.php.
 * Keep the names of the inputs: the form field's filter() reads caption, header_row, header_column
 * and rows[r][c].
 *
 * Without JavaScript the existing cells can be edited; the script adds the buttons' behaviour and
 * pasting from a spreadsheet.
 *
 * @var  array<string, mixed>  $displayData
 */

/** @var \Yepr\Plugin\Fields\DataTable\Table\TableValue $table */
$table    = $displayData['table'];
$disabled = (bool) $displayData['disabled'];
$escape   = static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
$id       = $escape((string) $displayData['id']);
$name     = $escape((string) $displayData['name']);
$off      = $disabled ? ' disabled' : '';
$headers  = ['header_row' => $table->headerRow, 'header_column' => $table->headerColumn];
?>
<div class="datatable-editor" id="<?php echo $id; ?>"
	data-max-rows="<?php echo (int) $displayData['maxRows']; ?>"
	data-max-columns="<?php echo (int) $displayData['maxColumns']; ?>">

	<div class="mb-2">
		<label class="form-label" for="<?php echo $id; ?>_caption">
			<?php echo Text::_('PLG_FIELDS_DATATABLE_EDITOR_CAPTION'); ?>
		</label>
		<input type="text" class="form-control" id="<?php echo $id; ?>_caption" data-role="caption"
			name="<?php echo $name; ?>[caption]"
			value="<?php echo $escape($table->caption); ?>"<?php echo $off; ?>>
	</div>

	<div class="mb-2">
		<?php foreach ($headers as $key => $checked) : ?>
			<div class="form-check form-check-inline">
				<input type="hidden" name="<?php echo $name; ?>[<?php echo $key; ?>]" value="0"<?php echo $off; ?>>
				<input type="checkbox" class="form-check-input" id="<?php echo $id . '_' . $key; ?>"
					name="<?php echo $name; ?>[<?php echo $key; ?>]" value="1"
					<?php echo $checked ? 'checked' : ''; ?><?php echo $off; ?>>
				<label class="form-check-label" for="<?php echo $id . '_' . $key; ?>">
					<?php echo Text::_('PLG_FIELDS_DATATABLE_EDITOR_' . strtoupper($key)); ?>
				</label>
			</div>
		<?php endforeach; ?>
	</div>

	<div class="table-responsive">
		<table class="table table-sm table-bordered datatable-editor__grid">
			<tbody>
				<?php foreach ($table->rows as $r => $cells) : ?>
					<tr>
						<?php foreach ($cells as $c => $text) : ?>
							<?php $label = Text::sprintf('PLG_FIELDS_DATATABLE_EDITOR_CELL_LABEL', $r + 1, $c + 1); ?>
							<td>
								<input type="text" class="form-control form-control-sm"
									name="<?php echo $name; ?>[rows][<?php echo (int) $r; ?>][<?php echo (int) $c; ?>]"
									value="<?php echo $escape($text); ?>"
									aria-label="<?php echo $escape($label); ?>"<?php echo $off; ?>>
							</td>
						<?php endforeach; ?>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>

	<?php if (!$disabled) : ?>
		<div class="btn-toolbar gap-2" role="toolbar" hidden
			aria-label="<?php echo $escape(Text::_('PLG_FIELDS_DATATABLE_EDITOR_TOOLBAR')); ?>">
			<?php foreach (['add-row', 'remove-row', 'add-column', 'remove-column'] as $action) : ?>
				<button type="button" class="btn btn-sm btn-secondary" data-action="<?php echo $action; ?>">
					<?php echo Text::_('PLG_FIELDS_DATATABLE_EDITOR_' . strtoupper(str_replace('-', '_', $action))); ?>
				</button>
			<?php endforeach; ?>
		</div>
		<div class="form-text"><?php echo Text::_('PLG_FIELDS_DATATABLE_EDITOR_PASTE_TIP'); ?></div>
		<div class="visually-hidden" aria-live="polite" data-role="status"></div>
	<?php endif; ?>
</div>
