# Developing the Data Table field

## Layout

`src/` is the installable package, laid out as on a site:

```
src/
  datatable.xml                                 manifest (options = plugin defaults)
  script.php                                    install script: version checks, enable on install
  plugins/fields/datatable/
    services/provider.php                       the only place the plugin is put together
    src/Extension/DataTable.php                 the plugin: addfieldprefix, apivalue
    src/Field/DatatableField.php                the form field: editor, filter of the posted value
    src/Table/TableValue.php                    the value: read, cut to limits, write
    params/datatable.xml                        the options of one field
    tmpl/datatable.php                          output on the site
    layouts/plg_fields_datatable/editor.php     the editor's HTML
    language/en-GB/
  media/plg_fields_datatable/                   joomla.asset.json, js/, css/
tests/Unit                                      PHPUnit, no Joomla
tests/cypress                                   end-to-end, against /joomla
build/build.php                                 zips src/
tools/install-local.php                         installs the build through Joomla's CLI
```

## How the value travels

1. **Edit form.** `FieldsPlugin::onCustomFieldsPrepareDom()` writes
   `<field type="datatable" max_rows="…" …>`; `DataTable` adds `addfieldprefix`. The form
   creates `DatatableField`, whose layout shows the stored value, or an empty grid.
2. **Posted.** `jform[com_fields][<name>][caption|header_row|header_column|rows][r][c]`.
3. **Filtered.** `Form::filter()` calls `DatatableField::filter()`. It gets the value **from a
   Registry, so the posted array arrives as a stdClass** (its rows as arrays).
   `TableValue::fromStored()` accepts that. An empty table becomes `''`, so Joomla deletes the
   value.
4. **Stored.** The system plugin "Fields" (`onContentAfterSave`) stores an associative array as
   JSON in `#__fields_values.value`.
5. **Shown.** `FieldsPlugin::onCustomFieldsPrepareField()` includes `tmpl/datatable.php`, which
   reads the JSON through `TableValue`. Joomla wraps the result in
   `<span class="field-value">` (core layout `fields/render`), so the table's `<div>` ends up in
   a `<span>`; browsers cope, validators complain. An override of
   `layouts/com_fields/field/render.php` can use a `<div>` instead.
6. **API.** `beforePrepareField()` sets `apivalue`; the API shows it instead of the JSON string.

## The development site

`/joomla` holds Joomla 6.2.2, installed and git-ignored:

- URL: http://localhost/plg_fields_datatable/joomla (WAMP's Apache)
- database `jlatest-fields-datatable` (user `root`, no password), table prefix `jfd_`
- the Super User of the local test site (see `cypress.env.json`, git-ignored)

To set it up again (check the latest stable release first with
`gh release view --repo joomla/joomla-cms --json tagName --jq .tagName`):

```bash
curl -sSL -o joomla.tar.gz https://github.com/joomla/joomla-cms/releases/download/6.2.2/Joomla_6.2.2-Stable-Full_Package.tar.gz
mkdir -p joomla && tar -xzf joomla.tar.gz -C joomla && rm joomla.tar.gz
php joomla/installation/joomla.php install -n --site-name="Data table field dev" --admin-user=Admin --admin-username=yourusername --admin-password=yourpassword --admin-email=admin@example.invalid --db-type=mysqli --db-host=localhost --db-user=root --db-pass= --db-name=jlatest-fields-datatable --db-prefix=jfd_
rm -rf joomla/installation
composer install-local
mysql -uroot jlatest-fields-datatable -e "UPDATE jfd_guidedtours SET autostart = 0; UPDATE jfd_extensions SET enabled = 0 WHERE folder = 'system' AND element = 'stats'"
```

The last line switches off the auto-start of the guided tours and the statistics message, which
both cover the page in the Cypress screenshots.

To try the API locally, enable *API Authentication - Basic Auth* and:

```bash
curl -u <user>:<password> http://localhost/plg_fields_datatable/joomla/api/index.php/v1/content/articles/<id>
```

## Commands

| Command | What it does |
|---|---|
| `composer test` | PHPUnit, including `SecurityTest` and `PackageTest` |
| `composer analyse` | PHPStan, level 8 with deprecation rules, against the Joomla in `/joomla` |
| `composer cs` | phpcs: PSR-12, with Joomla's tabs and `_JEXEC` guard in `src/` |
| `composer cs-fix` | php-cs-fixer on tests, build and tools |
| `composer audit` | known vulnerabilities in the dependencies |
| `composer build` | the package zip in `build/` |
| `composer install-local` | build, then install into `/joomla` through Joomla's CLI |
| `npx cypress run` | the Cypress specs; copy `cypress.env.json.dist` to `cypress.env.json` first |

CI runs test, analyse, cs and audit on every push. Cypress needs the development site, so it is
run by hand. It creates the field "Drink prices" once and a new article on every run, and
leaves screenshots of the field options, the editor and the site in `tests/cypress/screenshots`.
The screenshots are in light mode, and the editor screenshot shows only that field: other
custom fields on the form are hidden in the page while it is taken.

## Known limits

- **Rows and columns are added and removed at the end only.** Inserting in the middle: paste, or
  move the text.
- **Plain text cells.** No links, no formatting, no merged cells: a data table, not a layout.
- **In a repeatable subform** the editor of a newly added row is started on Joomla's
  `subform-row-add` event; not tested yet.
- **A caption alone is no table**: a field with only a caption is saved as empty.
- **Smart Search** indexes the stored JSON, if the field is set to be indexed.

## Releasing

1. Bump `<version>` in `src/datatable.xml` (and in `joomla.asset.json`).
2. Go through the checklist in [security-review.md](security-review.md) and set its "Last full
   review" line to the new version.
3. Commit, and push a tag `v<version>`. The release workflow checks the tag against the manifest
   and the review, runs the checks, builds the package, checks its contents and attaches it to a
   GitHub release.
