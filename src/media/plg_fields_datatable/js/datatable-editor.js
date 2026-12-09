/**
 * @package     DataTable
 *
 * @copyright   Copyright (C) 2026 Yepr, Herman Peeren. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

/**
 * The table editor of the form field "datatable".
 *
 * The layout renders the caption, the two checkboxes and a grid of text inputs named
 * <name>[rows][r][c]. This script makes the toolbar work (add and remove the last row or
 * column) and lets an editor paste cells copied from a spreadsheet: tab-separated text pasted
 * into a cell fills the cells to the right and below, adding rows and columns up to the limits.
 *
 * Each change renumbers the inputs, so the form always posts a complete grid, and is announced in
 * a polite live region.
 */

const text = (key, ...values) => {
  let index = 0;
  const string = window.Joomla?.Text?._(`PLG_FIELDS_DATATABLE_EDITOR_${key}`) ?? key;

  return string.replace(/%(\d\$)?[sd]/g, () => String(values[index++] ?? ''));
};

const initEditor = (editor) => {
  if (editor.dataset.ready) {
    return;
  }

  editor.dataset.ready = '1';

  const tbody = editor.querySelector('tbody');
  const status = editor.querySelector('[data-role="status"]');
  const toolbar = editor.querySelector('[role="toolbar"]');
  const maxRows = Number(editor.dataset.maxRows) || 50;
  const maxColumns = Number(editor.dataset.maxColumns) || 10;

  // Derived from the caption input, not stored: a subform renames the inputs of a new row.
  const baseName = () => editor.querySelector('[data-role="caption"]').name.replace(/\[caption\]$/, '');
  const rows = () => [...tbody.rows];
  const columnCount = () => rows()[0]?.cells.length ?? 0;

  const announce = (message) => {
    status.textContent = '';
    window.setTimeout(() => { status.textContent = message; }, 50);
  };

  const newCell = () => {
    const cell = document.createElement('td');
    const input = document.createElement('input');
    input.type = 'text';
    input.className = 'form-control form-control-sm';
    cell.append(input);

    return cell;
  };

  const renumber = () => {
    const base = baseName();

    rows().forEach((row, r) => {
      [...row.cells].forEach((cell, c) => {
        const input = cell.querySelector('input');
        input.name = `${base}[rows][${r}][${c}]`;
        input.setAttribute('aria-label', text('CELL_LABEL', r + 1, c + 1));
      });
    });

    const button = (action) => toolbar.querySelector(`[data-action="${action}"]`);
    button('add-row').disabled = rows().length >= maxRows;
    button('remove-row').disabled = rows().length <= 1;
    button('add-column').disabled = columnCount() >= maxColumns;
    button('remove-column').disabled = columnCount() <= 1;
  };

  const addRow = () => {
    if (rows().length >= maxRows) {
      return false;
    }

    const row = document.createElement('tr');

    for (let c = 0; c < Math.max(1, columnCount()); c++) {
      row.append(newCell());
    }

    tbody.append(row);

    return true;
  };

  const addColumn = () => {
    if (columnCount() >= maxColumns) {
      return false;
    }

    rows().forEach((row) => row.append(newCell()));

    return true;
  };

  const actions = {
    'add-row': () => {
      if (addRow()) {
        renumber();
        rows().at(-1).querySelector('input').focus();
        announce(text('ROW_ADDED', rows().length));
      }
    },
    'remove-row': () => {
      if (rows().length > 1) {
        rows().at(-1).remove();
        renumber();
        announce(text('ROW_REMOVED', rows().length));
      }
    },
    'add-column': () => {
      if (addColumn()) {
        renumber();
        rows()[0].cells[columnCount() - 1].querySelector('input').focus();
        announce(text('COLUMN_ADDED', columnCount()));
      }
    },
    'remove-column': () => {
      if (columnCount() > 1) {
        rows().forEach((row) => row.lastElementChild.remove());
        renumber();
        announce(text('COLUMN_REMOVED', columnCount()));
      }
    },
  };

  toolbar.addEventListener('click', (event) => {
    const action = event.target.closest('[data-action]')?.dataset.action;

    if (action && actions[action]) {
      actions[action]();
    }
  });

  // Spreadsheets put cells on the clipboard as lines of tab-separated values.
  tbody.addEventListener('paste', (event) => {
    const input = event.target.closest('input');
    const pasted = event.clipboardData?.getData('text/plain') ?? '';

    if (!input || !/[\t\n]/.test(pasted)) {
      return;
    }

    event.preventDefault();

    const lines = pasted.replace(/\r\n?/g, '\n').replace(/\n$/, '').split('\n').map((line) => line.split('\t'));
    const startRow = input.closest('tr').rowIndex;
    const startColumn = input.closest('td').cellIndex;
    let limited = false;

    lines.forEach((values, r) => {
      while (rows().length <= startRow + r) {
        if (!addRow()) {
          limited = true;
          return;
        }
      }

      values.forEach((value, c) => {
        while (columnCount() <= startColumn + c) {
          if (!addColumn()) {
            limited = true;
            return;
          }
        }

        const cell = rows()[startRow + r]?.cells[startColumn + c];

        if (cell) {
          cell.querySelector('input').value = value.trim();
        }
      });
    });

    renumber();
    announce(text('PASTED', lines.length) + (limited ? ` ${text('LIMIT_REACHED')}` : ''));
  });

  toolbar.hidden = false;
  renumber();
};

const initAll = (root = document) => root.querySelectorAll('.datatable-editor').forEach(initEditor);

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', () => initAll());
} else {
  initAll();
}

// A data table field in a repeatable subform: a new row brings a new editor.
document.addEventListener('subform-row-add', (event) => initAll(event.detail?.row ?? document));
