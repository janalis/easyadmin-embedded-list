/**
 * Embedded lists in EasyAdmin forms.
 *
 * The form renders `<div class="field-embedded-list" data-src="URL"></div>` with nothing in it. This module
 * fetches the URL with the fragment header (`data-ea-fragment-header`, `X-EA-Fragment` by default), puts the
 * response in the placeholder, and keeps the list's own navigation (pagination, sorting, search) inside it, so the
 * page around it never reloads. Links in the row actions (`.actions`), links that open elsewhere (`target`) and links
 * and forms to another origin are left to the browser: only the application's own pages are loaded in place.
 *
 * A new load of a list aborts the one still pending for it: the latest navigation wins.
 *
 * Events:
 * - `ea.embedded-list.refreshed`, on `document`, after every swap, with the list in `event.detail.list`;
 * - `ea.embedded-list.reload`, dispatched on a list, loads its current URL (page, sort and search included) again.
 *
 * EasyAdmin binds its confirmation modal to the action buttons present when the page loads, so this module binds
 * the buttons of each list it loads. With `data-ea-inline-actions`, a confirmed POST action in a list (a delete)
 * is sent with fetch and the list reloaded; a failed one falls back to the page's form, so its error page shows.
 */

export const REFRESHED = 'ea.embedded-list.refreshed';
export const RELOAD = 'ea.embedded-list.reload';
export const DEFAULT_HEADER = 'X-EA-Fragment';

const LIST_SELECTOR = '.field-embedded-list[data-src]';

const variantToClass = {
  default: 'btn-secondary',
  primary: 'btn-primary',
  success: 'btn-success',
  warning: 'btn-warning',
  danger: 'btn-danger',
};
const allVariantClasses = Object.values(variantToClass);

/** Where a confirmed GET action goes: a seam, since a test page cannot navigate. */
export const navigation = { assign: (url) => window.location.assign(url) };

const inflight = new WeakMap();
let pending = null;
let modalDefaults = null;

/** Whether `url` is a page of this application: only those are fetched and put in the page. */
export function sameOrigin(url) {
  return new URL(url, window.location.href).origin === window.location.origin;
}

export async function loadFragment(list, url) {
  if (!sameOrigin(url)) {
    throw new Error(`An embedded list only loads pages of its application, not ${url}.`);
  }
  inflight.get(list)?.abort();
  const controller = new AbortController();
  inflight.set(list, controller);
  try {
    const response = await fetch(url, {
      headers: { [list.dataset.eaFragmentHeader || DEFAULT_HEADER]: '1' },
      credentials: 'same-origin',
      signal: controller.signal,
    });
    const html = await response.text();
    if (controller.signal.aborted) {
      return;
    }
    list.innerHTML = html;
    list.dataset.loaded = 'true';
    // An `ea.embedded-list.reload` loads the view the user is looking at, not the first page.
    list.dataset.src = url;
    bindNavigation(list);
    bindConfirmations(list);
    document.dispatchEvent(new CustomEvent(REFRESHED, { detail: { list } }));
  } catch (error) {
    if ('AbortError' !== error.name) {
      throw error;
    }
  } finally {
    if (inflight.get(list) === controller) {
      inflight.delete(list);
    }
  }
}

export function bindNavigation(list) {
  for (const link of list.querySelectorAll('a:not([data-ea-fragment-bound])')) {
    if (link.closest('.actions') || link.hasAttribute('target') || !sameOrigin(link.href)) {
      continue;
    }
    link.dataset.eaFragmentBound = 'true';
    link.addEventListener('click', (event) => {
      event.preventDefault();
      event.stopPropagation();
      loadFragment(list, link.href);
    });
  }

  for (const form of list.querySelectorAll('form:not([data-ea-fragment-bound])')) {
    if (!sameOrigin(form.getAttribute('action') || list.dataset.src)) {
      continue;
    }
    form.dataset.eaFragmentBound = 'true';
    form.addEventListener('submit', (event) => {
      event.preventDefault();
      event.stopPropagation();
      const action = form.getAttribute('action') || list.dataset.src;
      const query = new URLSearchParams(new FormData(form)).toString();
      loadFragment(list, `${action}${action.includes('?') ? '&' : '?'}${query}`);
    });
  }
}

/**
 * The page's confirmation modal: its title and button, with the texts they had when the page loaded (each
 * confirmation overwrites them).
 */
function modal() {
  const title = document.querySelector('#action-confirmation-title');
  const button = document.querySelector('#modal-action-confirmation-button');
  if (null === title || null === button) {
    return null;
  }
  modalDefaults ??= { title: title.textContent, button: button.textContent };

  return {
    title,
    button,
    message: document.querySelector('#action-confirmation-message'),
    content: document.querySelector('#action-confirmation-content'),
  };
}

export function bindConfirmations(list) {
  const elements = modal();
  if (null === elements) {
    return;
  }
  bindModalButton(elements.button);

  for (const action of list.querySelectorAll('[data-action-confirmation="true"]:not([data-ea-confirmation-bound])')) {
    action.dataset.eaConfirmationBound = 'true';
    action.addEventListener('click', (event) => {
      event.preventDefault();
      pending = action;
      fillModal(elements, action);
    });
  }
}

function fillModal({ title, button, message, content }, action) {
  const actionName = action.textContent.trim() || action.getAttribute('title') || '';
  const replace = (template) =>
    template
      .replace('%action_name%', actionName)
      .replace('%entity_name%', action.getAttribute('data-action-entity-name') || '')
      .replace('%entity_id%', action.getAttribute('data-action-entity-id') || '');
  const show = (element, template) => {
    if (null === element) {
      return;
    }
    element.textContent = template ? replace(template) : '';
    element.classList.toggle('d-none', !template);
  };

  // A custom message replaces the title, as in EasyAdmin.
  const customMessage = action.getAttribute('data-action-confirmation-message');
  show(title, customMessage ? null : (action.getAttribute('data-action-confirmation-title') ?? modalDefaults.title));
  show(message, customMessage);
  show(content, action.getAttribute('data-action-confirmation-content'));
  button.textContent = action.getAttribute('data-action-confirmation-button') ?? modalDefaults.button;
  button.classList.remove(...allVariantClasses);
  button.classList.add(variantToClass[action.getAttribute('data-action-variant')] || 'btn-danger');
}

/**
 * One handler on the modal's button, in the capture phase, for the actions of every list. It stops the handlers
 * EasyAdmin arms on the same button for the page's own actions, so a cancelled one does not run with it.
 */
function bindModalButton(button) {
  if ('true' === button.dataset.eaEmbeddedListBound) {
    return;
  }
  button.dataset.eaEmbeddedListBound = 'true';
  button.addEventListener(
    'click',
    (event) => {
      const action = pending;
      pending = null;
      if (null === action || !action.isConnected) {
        return;
      }
      // A cancelled confirmation of the page leaves its handler armed on this button: on the edit page, the
      // Delete of the edited entity itself. Stopping the event keeps it from running, and from reaching
      // Bootstrap's dismiss handler too, so the modal is closed through its other dismiss button.
      event.stopImmediatePropagation();
      button
        .closest('.modal')
        ?.querySelector('[data-bs-dismiss="modal"]:not(#modal-action-confirmation-button)')
        ?.click();
      runConfirmed(action);
    },
    true
  );
  button.closest('.modal')?.addEventListener('hidden.bs.modal', () => {
    pending = null;
  });
}

export function runConfirmed(action) {
  // A POST action with a formaction (a delete, with its CSRF token in the page's form).
  const formAction = action.getAttribute('formaction');
  if (formAction) {
    const form = document.querySelector('#action-confirmation-form');
    form.setAttribute('action', formAction);
    const list = action.closest(LIST_SELECTOR);
    // EasyAdmin checks a delete against its own controller's token, which the list carries; the page's form holds
    // the token of the edited entity's controller.
    const token = list?.dataset.eaDeleteToken;
    if (!list?.hasAttribute('data-ea-inline-actions')) {
      const input = form.querySelector('input[name="token"]');
      if (token && input) {
        input.value = token;
      }
      form.submit();

      return Promise.resolve();
    }

    // A copy of the form's data: the page's own delete keeps its token.
    const body = new FormData(form);
    if (token) {
      body.set('token', token);
    }

    return fetch(formAction, { method: 'POST', body })
      .then((response) => {
        if (!response.ok) {
          throw new Error(`HTTP ${response.status}`);
        }
        list.dispatchEvent(new Event(RELOAD));
      })
      .catch(() => form.submit());
  }

  // A dropdown action rendered as a form.
  const formId = action.getAttribute('data-ea-action-form-id');
  if (formId) {
    document.getElementById(formId)?.submit();

    return Promise.resolve();
  }

  // A button inside a form of its own.
  const parentForm = action.closest('form');
  if (parentForm?.hasAttribute('action')) {
    parentForm.submit();

    return Promise.resolve();
  }

  // A GET action.
  const href = action.getAttribute('href');
  if (href) {
    navigation.assign(href);
  }

  return Promise.resolve();
}

export function init(root = document) {
  for (const list of root.querySelectorAll(`${LIST_SELECTOR}:not([data-ea-fragment-initialised])`)) {
    list.dataset.eaFragmentInitialised = 'true';
    list.addEventListener(RELOAD, () => loadFragment(list, list.dataset.src));
    loadFragment(list, list.dataset.src);
  }
}

/** Test seam: forgets the pending action and the modal's texts. */
export function reset() {
  pending = null;
  modalDefaults = null;
}

if ('loading' === document.readyState) {
  document.addEventListener('DOMContentLoaded', () => init());
} else {
  init();
}
// A list inside a list, and a field EasyAdmin adds later (a collection entry).
document.addEventListener(REFRESHED, () => init());
document.addEventListener('ea.collection.item-added', () => init());
