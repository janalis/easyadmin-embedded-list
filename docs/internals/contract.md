# Contract

Names shared by PHP, Twig and JavaScript. Change them together, in one
release, with a changelog line.

| Name | Written by | Read by |
|---|---|---|
| `.field-embedded-list[data-src]` | `form_theme.html.twig` | `embedded-list.js`, host scripts |
| `data-ea-fragment-header` | `form_theme.html.twig` (`fragment.header`) | `embedded-list.js` |
| `data-ea-inline-actions` | `form_theme.html.twig` (`inline_actions`) | `embedded-list.js` |
| `data-ea-delete-token` | `form_theme.html.twig` (`EmbeddedListType`: `ea-delete-<target controller>`) | `embedded-list.js` (`runConfirmed`) |
| `X-EA-Fragment: 1` (configurable) | `embedded-list.js` | `FragmentListener`, `FragmentSessionListener` |
| `data-loaded`, `data-ea-fragment-initialised`, `data-ea-fragment-bound`, `data-ea-confirmation-bound` | `embedded-list.js` | host scripts and tests |
| `ea.embedded-list.refreshed` (`detail.list`) | `embedded-list.js` | host scripts |
| `ea.embedded-list.reload` | host scripts | `embedded-list.js` |
| `embedded_list_parent` | `FragmentListener` | `crud/index.html.twig` |
| `#action-confirmation-form`, `#modal-action-confirmation`, `#modal-action-confirmation-button`, `#action-confirmation-title`, `#action-confirmation-message`, `#action-confirmation-content` | EasyAdmin | `embedded-list.js` |
| `AdminContext::$i18nContext`, `I18nContext::$templateRegistry` (private) | EasyAdmin | `FragmentListener` |
