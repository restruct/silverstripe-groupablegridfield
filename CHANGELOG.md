# Changelog

## 5.0.1 (2026-12-13)

### Fixed

- **DataObject mode with deferred saving: a dragged group order is stored when the form is saved**
  (#22). With `GridFieldOrderableRows::setImmediateUpdate(false)` a whole-group drag looked right
  and marked the form changed, but nothing stored the new order, so the groups were back in their
  old order after a reload. The drag now keeps the order in hidden inputs under the grid
  (`{GridName}[GridFieldGroupableGroupOrder][]`, written only after a group drag), and
  `handleSave()` stores it through the same code as the `group_reorder` endpoint (now
  `applyGroupOrder()`, with the `onBeforeReorderGroups` / `onAfterReorderGroups` hooks). Only groups
  of the record being saved are touched. Immediate saving is unchanged.

## 5.0.0 (2026-12-13)

API cleanup (#10): what 4.x kept only for code written against 2.x before 2.4 is removed. See
[UPGRADING.md](UPGRADING.md) for each removed API and what to use instead. Silverstripe 5 and 6,
as 4.x.

### Breaking

- **`GridFieldGroupable::$immediateUpdate` is removed.** Immediate or deferred saving follows
  `GridFieldOrderableRows::setImmediateUpdate()` alone, as the JavaScript always did; the property
  only counted without an OrderableRows component (unsupported) and could make the PHP save paths
  and the script disagree again (the silent drag-revert fixed in 2.4.0). Without OrderableRows
  `getImmediateUpdate($grid)` now answers `true`, the property's old default. Setting the property
  is now ignored; reading it throws.
- **Groups submitted as top-level `{groupsField}[key][]` / `[val][]` request vars are ignored**, on
  form save (`handleSave()`) and on a dragged group boundary (`handleGroupAssignment()`). Divider
  inputs have been named under the grid (`{GridName}[{groupsField}][...]`) since 2.4.0; the fallback
  was for custom divider templates from before that. With it goes the lookup of the current
  controller on save.
- **A whole-group drag moves the original rows** instead of replacing them with clones. The
  divider and its item rows keep their jQuery `.data()`, event handlers, live input values and
  whatever else other scripts keep on them; 2.4.1's index-by-index copy of input values into the
  clones is gone with the clones. The `multidrag` and `original` jQuery data keys on the dragged
  divider no longer exist.

### Fixed

- A whole-group drag cancelled half-way (jQuery UI `sortable('cancel')`, from a script or a
  callback returning `false`) left a second, empty divider of the dragged group behind, with the
  group's items under the copy at the drop position. The rows now stay where they were. Measured on
  Silverstripe 5 and 6 with the browser specs in `tests/browser/specs/groupdrag.spec.ts`, which
  fail on 4.1.1.

### Tests

- `ApiCleanupTest` covers the removed APIs; `CrossMajorCompatTest`'s check that the pre-2.4
  fallback still worked is removed with the fallback. The `handleReorder` forwarding contract
  (`testHandleGroupAssignmentImmediateAjax*`, #12) is unchanged and green.
- Browser specs for whole-group dragging: the original nodes, their data and unsaved values survive
  the drag, and a cancelled drag changes nothing.

## 4.1.1 (2026-11-09)

### Security

- **The group endpoints now check the form's CSRF token** (#18). `group_create`, `group_delete`,
  `group_title_update`, `group_reorder`, `group_action` and `group_assignment` checked `canEdit()`
  but not the form's `SecurityID`, so only the session cookie's `SameSite=Lax` default kept a
  cross-site POST from creating, deleting, renaming or reordering groups as a logged-in editor.
  Each endpoint now answers 400 (core's CSRF message) before it does anything, the way core's own
  GridField actions do, unless the request carries the token of the form the grid is in. A form
  that disabled its token (`disableSecurityToken()`) is not checked, as in core.
  `client/js/groupable.js` sends the token in the `X-SecurityID` header with every group request;
  drags already sent it with the form data.

### Removed

- `client/css/groupable.scss` and `client/css/groupable.css.map` (#19). `groupable.css` is the
  stylesheet the module loads and has been edited directly since 2026-02; the SCSS still held the
  2025 rules only, so compiling it would have dropped the DataObject-mode styles (titles, actions,
  metadata, the add-group dialog). The map pointed at that old build and the CSS no longer
  referenced it. Nothing in the module compiled either file. The one rule the SCSS had disabled
  (`background-color: #dae2e7` on divider cells) is kept as a comment in the CSS.

### Changed

- Code of your own that posts to a group endpoint (a custom script, or a copy of
  `groupable.js`) must send the form's `SecurityID`, as the `SecurityID` request variable or the
  `X-SecurityID` header, or it gets a 400.

## 4.1.0 (2026-10-11)

### Fixed

- `GridFieldAddNewDataObjectGroupButton::setInlineInput(false)` did nothing: its button pointed
  Bootstrap's modal data-api at `#add-group-modal-{GridFieldID}`, which nothing rendered, and neither
  CMS loads Bootstrap's modal JavaScript. The button now opens a dialog to name the group, with Create
  and Cancel buttons (Enter creates, Escape cancels), and creates it through the same endpoint and
  `createGroup()` as the inline input. The dialog is jQuery UI's, which both the Silverstripe 5 and 6
  admin still bundle for non-React code; the module renders its markup (hidden, in
  `GFAddNewDataObjectGroupButton.ss`) and opens it from `client/js/groupable.js`. While the create
  request runs the dialog cannot be closed (buttons, X and Escape are off), and it closes itself once
  the group exists. This closes the second half of #14.
- `GridFieldAddNewDataObjectGroupButton`: after a group was created the re-rendered GridField left
  focus on the page body. It now returns to the grid's add-group button, inline input or dialog.
- `GridFieldAddNewDataObjectGroupButton`: a second Enter (or a held one) while the create request was
  still running sent another request and created the group twice, from the inline input as well as
  from the dialog. `createGroup()` now does nothing while its input is disabled for a running request.

### Changed

- Custom copies of `GFAddNewDataObjectGroupButton.ss`: the non-inline branch no longer carries the
  `data-toggle` / `data-bs-toggle` / `data-target` / `data-bs-target` attributes, and gains the hidden
  `.ss-gridfield-add-group-dialog` markup the script opens. A copy that keeps the old branch renders a
  button that still does nothing.
- `createGroup()` (entwine, on `.ss-gridfield-add-new-do-group`) takes an optional input to read the
  name from and returns the request (or `false` when nothing was sent), so the dialog can close
  itself once the group exists.

## 4.0.1 (2026-10-08)

### Fixed

- The notice on a newly added (unsaved) group divider in MultiValue mode was Dutch in every CMS
  whatever its locale: the `_t()` default and translator comment were swapped. The default is now
  the English text, and the Dutch moved to the new `lang/nl.yml` under the same entity
  (`GridFieldExtensions.UnsavedGroupNotice`) (#15).
- Silverstripe 6: the inline input of `GridFieldAddNewDataObjectGroupButton` wrapped its button in
  Bootstrap 4's `.input-group-append`, which the Bootstrap 5 CMS has no rules for, so the button
  did not join the input. The wrapper is now rendered on Silverstripe 5 only; Silverstripe 6 gets
  flat Bootstrap 5 markup (#14). The non-inline variant (`setInlineInput(false)`) still targets a
  modal that is never rendered; that half of #14 is open.

## 4.0.0 (2026-09-25)

Silverstripe 5 and 6 from one codebase. This line is the `v2` code (2.4.1) made to run on
Silverstripe 6, not a continuation of the `3.0.0` tag, which was an unfinished Silverstripe 6 port
of 2.0.0. See [UPGRADING.md](UPGRADING.md).

### Breaking

- **Silverstripe 4 is no longer supported.** `silverstripe/framework` is `^5 || ^6`,
  `symbiote/silverstripe-gridfieldextensions` `^4 || ^5`, `symbiote/silverstripe-multivaluefield`
  `^6 || ^7`. Silverstripe 4 projects keep resolving the 2.x tags. `silverstripe/vendor-plugin`
  `^2 || ^3` is now declared (the `client/` expose depends on it; framework already pulled it in).
- **Group deletion order ('unassign' mode, DataObject mode).** The items are unassigned, then the
  group is deleted while it is still linked to its owner, then a many_many (or many_many through)
  link is removed, all in one database transaction. Before, the group was unlinked from its owner
  before `delete()` ran (#11).
- **`getGroupSortTable()`'s parameter is untyped** (was `SilverStripe\ORM\SS_List`, which has a
  different class name on Silverstripe 6). Calls are unaffected; a subclass that overrides it must
  drop the `SS_List` type from its signature.
- **From 3.0.0 only:** `GroupableDataField::getValues()` no longer turns an empty value into `[]`;
  it returns what `MultiValueField::getValues()` returns (`null` when empty), as on 2.x.

### Security

- Group assignment wrote the source record after checking only the item class's permissions, in
  two places: dragging a group boundary (legacy mode, writes the source's groups field) and
  dropping an item into another group when the group field is a many_many extraField (writes the
  source's join table). Both now also require `canEdit()` on the source record (the grid form's
  record) and answer 403 otherwise; an item drop on such a list with no form record is refused
  too. An item drop that writes the item itself (has_many, or a group field on the item) is
  unchanged: it checks `canEdit()` on the item class, as before.

### Fixed

- Silverstripe 6: `GroupableDataField` fataled at class load (its `scaffoldFormField()` signature
  did not match multivaluefield 7), and `ArrayData`, `FormField::Value()` and
  `Controller::has_curr()` no longer exist there. All are replaced with forms that work on 5 and 6.
- Group reordering failed whenever the group sort field lives on the group record (a has_many, or
  a many_many without the field in its extraFields): `getGroupSortTable()` called
  `DataObject::hasOwnTableDatabaseField()`, which exists in neither Silverstripe 5 nor 6, so
  `handleGroupReorder()` answered "Error reordering groups". On Silverstripe 6 the `SS_List` type
  made it throw before that. Many_many groups with the sort field in extraFields were not affected.
- A group's `onBeforeDelete()` could not resolve its owner, and a veto thrown there left an unlinked
  but still existing group with its items already unassigned (#11). It now sees its owner, and a
  veto rolls the whole deletion back, item unassignment included. A group class with
  `cascade_deletes` on its items keeps the items reached through the grid's group field: they are
  unassigned before the group is deleted. Items the cascade reaches another way (a different
  relation, or items outside the grid's list) are still deleted by it.
- 'prevent' mode left the many_many join row of a deleted group behind.
- Silverstripe 5: a legacy-mode save no longer raises `Controller::has_curr()`'s deprecation notice
  when the groups arrive in the grid value; the controller is only looked up for the pre-2.4
  top-level request-var fallback.
- README: the DataObject-mode example chained the component setters onto the `GridFieldConfig`
  (which fails), and documented a `setGroupDeleteHandler()` method that does not exist; the handler
  is the second argument of `setGroupDeleteBehavior('callback', $handler)`.

### Added

- Everything released on `v2` since 2.0.0, which the `3.0.0` tag did not have: DataObject group
  mode (2.2.0), metadata rendering for group rows (2.3.0), the OrderableRows interplay fixes and
  test suite (2.4.0) and group identity surviving whole-group drags (2.4.1). See the `v2` history.
- Tests for the code paths that differ between Silverstripe 5 and 6 (`CrossMajorCompatTest`) and
  for group deletion (`GroupDeleteTest`), and CI running the suite on Silverstripe 5 and 6.
- `composer.json` `funding`, `.gitattributes` keeping `tests/`, `docs/` and CI files out of dist
  installs.

### Issues

- Fixed here: #8 (port the 2.x work to the Silverstripe 6 line), #11 (delete order), #12
  (`handleGroupAssignment` never forwarded to `GridFieldOrderableRows`; already fixed on `v2` in
  2.4.0 and carried over), and the dependabot alert on master's `phpunit/phpunit ^5.7` dev
  dependency (replaced by `silverstripe/recipe-testing`).
- Not reproduced: #9. `tmpl.js` escapes `{%=...%}` interpolation (`"`, `<`, `>`, `&`), so a group
  name with quotes or markup renders as text in the divider templates.
- Still open: #10 (API cleanup), not done in this release.

## 3.0.0 (2025-10-27)

Unfinished Silverstripe 6 port of 2.0.0 (`^6` only). Superseded by 4.0.0.

## 2.x

See the `v2` branch.
