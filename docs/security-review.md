# Security review

The plugin is checked against the Security section of the Joomla Programmers Manual
(<https://manual.joomla.org/docs/next/security/>).

This review is a **release step**: before a version is tagged, go through the checklist at the
end. The rules that can be checked automatically are tested on every run in
`tests/Unit/SecurityTest.php` (part of `composer test`, so of CI).

Last full review: 0.1.0, 2026-12-09.

## What is input here

1. **The field definition** (title, name, options such as maximum size and table class). Made by
   a backend user who may manage custom fields: trusted, but the options are still filtered
   (`filter="integer"`, `validate="CssIdentifier"`, `validate="options"`).
2. **The value**: caption, two flags and the cells. Entered by anybody who may edit an item
   with this field, which can be a frontend user (article submission, user profile). Not
   trusted.
3. **The stored value**, read back from the database. It passed through the filter when it was
   saved, but it is read as if it were input: the format can have been written by an older
   version, by an import, or by hand.

No own entry points: no controller, no AJAX endpoint, no file access. The plugin only answers
Joomla's form and custom field events.

## XSS

- **Every text is escaped where it is output**: `htmlspecialchars($text, ENT_QUOTES, 'UTF-8')` in
  both layouts (`tmpl/datatable.php`, `layouts/plg_fields_datatable/editor.php`), for cells,
  caption, field label, table class, ids and input names. Numbers are cast to int.
- **Cells are stored as typed** (`<b>` stays `<b>`), so the API returns what the editor wrote.
  API clients must escape too; that is the API's contract for any text field.
- The editor script sets `value`, `name` and `aria-label` through DOM properties, and messages
  through `textContent`: no `innerHTML`.
- `SecurityTest::testLayoutsDoNotEchoRawVariables` fails on a bare `echo $variable` in a layout,
  except the few built safely in the layout itself.
- Tested in `OutputLayoutTest::testEverythingIsEscaped` and in Cypress (a `<b>` in a cell stays
  text).

## Input filtering and validation

- `DatatableField::filter()` rebuilds the value through `TableValue::fromStored()`: only caption,
  the two flags and `rows[r][c]` are kept; anything else posted is dropped.
- Non-scalar cells become empty; control characters (except tab and newline) are removed;
  invalid UTF-8 is repaired (otherwise `json_encode()` would fail and the value disappear);
  cells are cut to 2,000 characters.
- Field options can lower the size limits, never raise them above the hard limits (500 rows, 50
  columns). This holds for reading the stored value too.

## Resource use

A posted table larger than the limits is cut, not processed in full: the loop stops at the
limits. The JSON is decoded once per field per page.

## SQL injection

The plugin runs no queries except in the install script, which updates its own row in
`#__extensions` with bound parameters.

## CSRF

Saving goes through the component's own form (com_content, com_users, …), which checks the
token.

## Direct file access

Every PHP file starts with `\defined('_JEXEC') or die;` (tested).

## Dangerous functions

No `eval`, `exec`, `unserialize`, `extract` (tested).

## Release checklist

- [ ] `composer test`, `composer analyse`, `composer cs`, `composer audit` pass.
- [ ] Layouts: every new output escaped; no new raw echo.
- [ ] New posted keys: handled in `TableValue::fromStored()`, with a test.
- [ ] New options: filtered or validated in `params/datatable.xml` and in the manifest.
- [ ] Cypress run on the development site.
- [ ] "Last full review" line updated.
