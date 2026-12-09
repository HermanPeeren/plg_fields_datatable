# Data Table custom field for Joomla

A Joomla fields plugin that adds the custom field type **Data table**: a small table with a
caption and real header cells.

Editors often paste a table into the article editor and lose what makes a table readable for
everybody: which cells are headers. A screen reader announces a data cell together with its
column header and row header, but only if those are marked up as `<th scope="col">` and
`<th scope="row">`. This field asks the editor two plain questions ("First row contains column
headers", "First column contains row headers") and writes the markup.

- **Editing**: a caption, the two header choices, a grid of cells. Add or remove the last row or
  column, or paste cells copied from a spreadsheet into a cell: they fill the cells to the right
  and below.
- **On the site**: a `<table>` with `<caption>`, `<thead>` with column headers, row headers
  where chosen, everything escaped. Wide tables scroll sideways in a region that can get keyboard
  focus.
- **Options**, per field and as plugin defaults: the size of a new table, the maximum size, the
  CSS classes of the table, and whether wide tables scroll.
- **Web services**: the API returns the table as an object (caption, header flags, rows), not as
  a JSON string.

It is the example of [Custom Plugins, part 5: fields plugins](#) in the Joomla Community
Magazine (link to follow on publication).

Requires Joomla 6.1 or later and PHP 8.3 or later.

## How it is made

A fields plugin turns a field definition, made by a site builder while the site is running, into
a form field in the item's edit form, and renders the value on the site. Joomla's `FieldsPlugin`
does most of that by convention:

| File | What Joomla does with it |
|---|---|
| `tmpl/datatable.php` | Its name makes `datatable` a field type. It renders the value on the site. |
| `params/datatable.xml` | The options of one field. Each option becomes an attribute of the form field. |
| the manifest's `<config>` | The plugin's options: the defaults for every field. |

What this plugin adds in code:

- **Its own form field**, `src/Field/DatatableField.php`, a normal namespaced form field. The
  plugin class adds `addfieldprefix` to the field element, so Joomla's form can find it.
- **The shape of the value** in one place, `src/Table/TableValue.php`: the form field filters
  what is posted through it, and the layouts read the stored JSON through it.
- **The API value** (`apivalue`) in `onCustomFieldsBeforePrepareField`.

## Overrides

- The table on the site: `templates/<template>/html/plg_fields_datatable/datatable.php`
- The editor: `templates/<template>/html/layouts/plg_fields_datatable/editor.php` (administrator
  template for the backend)

Development: [docs/development.md](docs/development.md). Security review:
[docs/security-review.md](docs/security-review.md).

## License

GNU General Public License version 3 or later.
