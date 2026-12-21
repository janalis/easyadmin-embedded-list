# Changelog

All notable changes to `janalis/easyadmin-embedded-list`. Format: [Keep a Changelog](https://keepachangelog.com/en/1.1.0/);
versions follow [Semantic Versioning](https://semver.org/).

## [Unreleased]

## [0.1.1] - 2026-12-21

### Fixed

- A row deleted from a list on EasyAdmin 5.10.1 and later: EasyAdmin checks a
  delete against `ea-delete-<crud-controller-fqcn>`, and the confirmation
  form of the page carries the edited entity's controller's token, so the
  delete was refused. The placeholder now carries the token of the list's
  own controller (`data-ea-delete-token`), minted by the edit page, and a
  confirmed delete posts it.
- The CSRF tokens of a list's boolean toggles are checked by origin again on
  EasyAdmin 5.10.1 and later, which names them
  `ea-toggle-<crud-controller-fqcn>-<property>`: `ea-toggle-` joins the
  default `stateless_csrf_token_prefixes`.

### Changed

- Requires EasyAdmin 5.10.1 or later.

## [0.1.0] - 2026-11-02

### Added

- `EmbeddedListField`: a collection of the edited entity shown in its form
  as the index of the collection's own CRUD controller, filtered on the
  edited entity, with its pagination, sorting and row actions. A Doctrine
  collection takes its CRUD controller and filter from its mapping, owning
  or inverse side; a computed one names them with
  `setEmbeddedController()`. On index and detail pages, the field shows the
  size of the collection.
- Fragment rendering on upstream EasyAdmin: a request with the
  `X-EA-Fragment: 1` header renders its action without the dashboard
  layout, and an index without the confirmation modal, whose form cannot
  nest in the edit form, and without its filters and batch actions.
- `embedded-list.js`: loads each list, keeps its links and forms to the
  application's own pages inside it,
  aborts a load superseded by a newer one, binds the confirmation modal to
  the row actions it brings, runs a confirmed delete in place and reloads
  the list, and keeps a cancelled confirmation of the page from running with
  it. Events `ea.embedded-list.refreshed` and `ea.embedded-list.reload`.
- Session release: a list request saves the session once the user is
  loaded, and the CSRF tokens a list mints (`ea-toggle`,
  `ea-batch-action-*`) are checked by origin.
- Options for the fragment header and layout, filters and batch actions in
  lists, the field's template and columns, in-place actions, and the
  session handling.

[Unreleased]: https://github.com/janalis/easyadmin-embedded-list/compare/v0.1.1...HEAD
[0.1.1]: https://github.com/janalis/easyadmin-embedded-list/compare/v0.1.0...v0.1.1
[0.1.0]: https://github.com/janalis/easyadmin-embedded-list/releases/tag/v0.1.0
