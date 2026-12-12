/**
 * The Data Table field in a real Joomla: the field type is offered, its options load, the
 * editor works (buttons and pasting from a spreadsheet), the value is saved, and the site shows
 * an accessible table.
 *
 * The specs create a custom field "Drink prices" once (it is reused on later runs) and a new
 * article per run. Screenshots for the documentation go to tests/cypress/screenshots.
 */

// A neutral title: it is the field's label in the documentation screenshots.
const FIELD_TITLE = 'Drink prices';
const FIELD_NAME = 'drink-prices';
const EDITOR = `#jform_com_fields_${FIELD_NAME.replace(/-/g, '_')}`;

const SPREADSHEET = [
  ['Drink', 'Small', 'Large', 'To go'],
  ['Tea', '2.50', '3.50', '3.00'],
  ['Coffee', '2.80', '3.80', '3.30'],
  ['Hot <b>chocolate</b>', '3.00', '4.00', '3.50'],
].map((row) => row.join('\t')).join('\n') + '\n';

/** Paste text into an input the way a browser does when a spreadsheet's cells are on the clipboard. */
const paste = (subject, text) => cy.window().then((win) => {
  const data = new win.DataTransfer();
  data.setData('text/plain', text);
  subject[0].dispatchEvent(new win.ClipboardEvent('paste', { clipboardData: data, bubbles: true, cancelable: true }));
});

describe('Data Table custom field', () => {
  beforeEach(() => {
    cy.viewport(1280, 900);
    cy.loginToAdmin();
  });

  it('is offered as a field type, with its own options', () => {
    cy.visit(`/administrator/index.php?option=com_fields&view=fields&context=com_content.article&filter[search]=${encodeURIComponent(FIELD_TITLE)}`);

    cy.get('body').then(($body) => {
      if ($body.find(`a:contains("${FIELD_TITLE}")`).length) {
        return;
      }

      cy.contains('button', 'New').click();
      cy.get('#jform_title').type(FIELD_TITLE);
      cy.get('#jform_name').type(FIELD_NAME);
      cy.get('#jform_type option[value="datatable"]').should('contain', 'Data table (datatable)');

      // Changing the type reloads the form with the type's options (params/datatable.xml).
      cy.get('#jform_type').select('datatable', { force: true });
      cy.get('[name="jform[fieldparams][max_rows]"]', { timeout: 20000 }).should('exist');
      cy.get('[name="jform[fieldparams][table_class]"]').type('table table-striped', { force: true });

      cy.get('[name="jform[fieldparams][default_rows]"]').scrollIntoView({ offset: { top: -120, left: 0 } });
      cy.screenshot('field-options', { capture: 'viewport' });

      cy.contains('button', 'Save & Close').click();
      cy.contains('Field saved');
    });
  });

  it('edits, saves and shows a table', () => {
    cy.visit('/administrator/index.php?option=com_content&task=article.add');
    cy.get('#jform_title').type('Tea room prices'); // Fixed, for the screenshots: Joomla numbers the alias of a repeated title.
    cy.contains('button[role="tab"]', 'Fields').click();

    cy.get(EDITOR).within(() => {
      cy.get('[role="toolbar"]').should('be.visible');
      cy.get('[data-role="caption"]').type('Prices <2027>');
      cy.get(`input[type="checkbox"][name$="[header_column]"]`).check();

      cy.get('tbody input').first().then(($input) => paste($input, SPREADSHEET));
      cy.get('tbody tr').should('have.length', 4);
      cy.get('tbody tr').first().find('input').should('have.length', 4);
      cy.get('tbody tr').eq(3).find('input').first().should('have.value', 'Hot <b>chocolate</b>');
      cy.get('tbody input').eq(5).should('have.attr', 'aria-label', 'Row 2, column 2');

      // An extra empty row: dropped when the table is saved.
      cy.contains('button', 'Add row').click();
      cy.get('tbody tr').should('have.length', 5);
      cy.get('[data-role="status"]').should('contain', 'Row added');
    });

    // The site may have other custom fields; the screenshot shows only this one. They are hidden in
    // the page only, for the screenshot, and shown again before saving.
    cy.get(EDITOR).then(($editor) => {
      const others = $editor.closest('fieldset').find('.control-group')
        .filter((_, group) => !group.contains($editor[0]) && !$editor[0].contains(group));

      cy.wrap(others).invoke('hide');
      cy.get(EDITOR).scrollIntoView();
      cy.screenshot('editor', { capture: 'viewport' });
      cy.wrap(others).invoke('show');
    });

    cy.contains('button', /^\s*Save\s*$/).click();
    cy.contains('Article saved');
    cy.get(EDITOR).find('tbody tr').should('have.length', 4);

    // The site, through the article's id.
    cy.location('search').then((search) => {
      const id = new URLSearchParams(search).get('id');

      cy.visit(`/index.php?option=com_content&view=article&id=${id}`);
    });

    cy.get('div.datatable-scroll[role="region"][tabindex="0"]').within(() => {
      cy.get('table.table.table-striped caption').should('have.text', 'Prices <2027>');
      cy.get('thead th[scope="col"]').should('have.length', 4);
      cy.get('tbody th[scope="row"]').should('have.length', 3).last().should('have.text', 'Hot <b>chocolate</b>');
      cy.get('tbody td').should('have.length', 9);
      cy.get('b').should('not.exist');
    });

    cy.get('div.datatable-scroll').scrollIntoView();
    cy.screenshot('site', { capture: 'viewport' });
  });
});
