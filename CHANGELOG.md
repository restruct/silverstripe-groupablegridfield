# Changelog (2.x)

The `v2` line (Silverstripe 4 and 5). Releases before 2.4.3 are described in their tags and
commits; `main` (4.x) has its own CHANGELOG.

## 2.4.4 (2026-12-13)

### Fixed

- **DataObject mode with deferred saving: a dragged group order is stored when the form is saved**
  (#22, same fix as 5.0.1 on `main`). With `GridFieldOrderableRows::setImmediateUpdate(false)` a
  whole-group drag looked right and marked the form changed, but nothing stored the new order, so
  the groups were back in their old order after a reload. The drag now keeps the order in hidden
  inputs under the grid (`{GridName}[GridFieldGroupableGroupOrder][]`, written only after a group
  drag), and `handleSave()` stores it through the same code as the `group_reorder` endpoint (now
  `applyGroupOrder()`, with the `onBeforeReorderGroups` / `onAfterReorderGroups` hooks). Only
  groups of the record being saved are touched. Immediate saving is unchanged.

## 2.4.3 (2026-11-09)

### Security

- **The group endpoints now check the form's CSRF token** (#18, same fix as 4.1.1 on `main`).
  `group_create`, `group_delete`, `group_title_update`, `group_reorder`, `group_action` and
  `group_assignment` checked `canEdit()` but not the form's `SecurityID`, so only the session
  cookie's `SameSite=Lax` default kept a cross-site POST from creating, deleting, renaming or
  reordering groups as a logged-in editor. Each endpoint now answers 400 (core's CSRF message)
  before it does anything, the way core's own GridField actions do, unless the request carries the
  token of the form the grid is in. A form that disabled its token (`disableSecurityToken()`) is
  not checked, as in core. `client/js/groupable.js` sends the token in the `X-SecurityID` header
  with every group request; drags already sent it with the form data.

### Changed

- Code of your own that posts to a group endpoint (a custom script, or a copy of
  `groupable.js`) must send the form's `SecurityID`, as the `SecurityID` request variable or the
  `X-SecurityID` header, or it gets a 400.
