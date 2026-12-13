# Upgrading

## To 5.x from 4.x

5.0.0 removes what 4.x kept only for backward compatibility with 2.x before 2.4 (#10). Most
projects need only the constraint change: `"restruct/silverstripe-groupable-gridfield": "^5"`.
Check your code for each point below.

| Removed | Use instead |
|---|---|
| `GridFieldGroupable::$immediateUpdate` (public property) | `GridFieldOrderableRows::setImmediateUpdate(bool)`. Immediate or deferred saving has followed the OrderableRows component since 2.4.0; the property only counted without one, which `GridFieldGroupable` does not support. Setting it is now silently ignored (the component's base class stores unknown properties as data); reading it throws an `ArgumentCountError`, because the base class resolves it to `getImmediateUpdate()`, which needs the grid. `GridFieldGroupable::getImmediateUpdate($grid)` tells you the mode in effect. |
| Groups submitted as top-level `{groupsField}[key][]` / `[val][]` request vars (a custom divider template from before 2.4.0) | Name the inputs under the grid: `{GridName}[{groupsField}][key][]` and `[val][]`, as `GFEnhancedGroupableDivider.ss` has since 2.4.0. Top-level inputs are now ignored on save and on a dragged group boundary: the groups stay as they were, without an error. |
| Whole-group drag replacing the rows with clones | Nothing to do, unless your own script relied on it. The original divider and item rows are moved now, keeping their jQuery `.data()`, event handlers and live input values. A script that looked up the dragged rows again after a group drag because the old ones were gone can keep doing so; one that held on to the clones (`ui.item.data('multidrag')`, `ui.item.data('original')`) must use the rows in the grid instead: those two data keys no longer exist. |

Also new in 5.0.0, no action needed: `handleSave()` no longer looks up the current controller
(`Controller::curr()`), so a save outside a request (a task, a queued job) has nothing to warn about.

## To 4.x from 2.x

Most projects need only the constraint change: `"restruct/silverstripe-groupable-gridfield": "^4"`.
The code is 2.4.1 plus the changes below.

1. **Silverstripe 5 or 6 is required.** Silverstripe 4 projects stay on `^2`.
2. **Group deletion order ('unassign' mode, DataObject mode).** 4.0 unassigns the items, then
   deletes the group record while it is still linked to its owner, then removes a many_many (or
   many_many through) link, all in one database transaction. If your group class's
   `onBeforeDelete()` or `onAfterDelete()` assumed the group was already unlinked from its owner, it
   now sees it still linked. The usual reason to care is the opposite one: code that needs the owner
   in `onBeforeDelete()`, or that vetoes a delete by throwing (the whole deletion, unassignment
   included, is then rolled back), now works as expected. 'callback' mode is unchanged.
3. **`getGroupSortTable()`** takes an untyped list parameter instead of `SS_List` (whose class
   name differs between Silverstripe 5 and 6). Only relevant if you override it in a subclass:
   drop the type from your signature. A groups method returning a plain `DataList` keeps working.
4. **Writes to the source record need `canEdit()` on it.** Dragging a group divider (legacy mode)
   writes the source record, and dropping an item into another group writes the source's join
   table when the group field is a many_many extraField. Both now answer 403 when the member cannot
   edit the grid form's record (before, only the item class was checked). An item drop on such a
   many_many list is also refused when the grid's form has no record to check against.
5. **Flush after upgrading**, as for any module update.

## To 4.x from 3.0.0

3.0.0 was an unfinished Silverstripe 6 port of 2.0.0. 4.x is the 2.x line ported to Silverstripe 6,
so upgrading from 3.0.0 also brings in everything added in 2.1 to 2.4 (see the `v2` history and
the README). The points above apply, plus:

- `GroupableDataField::getValues()` returns `null` for an empty value again, as on 2.x (3.0.0
  returned `[]`).
- The legacy-mode divider inputs are namespaced under the grid name
  (`{GridName}[{groupsField}][key][]`, since 2.4.0). A custom divider template still submitting
  top-level `{groupsField}[key][]` inputs keeps working through a fallback.
- Immediate-vs-deferred saving follows `GridFieldOrderableRows::setImmediateUpdate()` (since 2.4.0);
  do not rely on `GridFieldGroupable::$immediateUpdate`.
