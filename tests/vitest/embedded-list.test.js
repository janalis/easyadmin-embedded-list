import {
  bindConfirmations,
  DEFAULT_HEADER,
  init,
  loadFragment,
  navigation,
  REFRESHED,
  RELOAD,
  reset,
  runConfirmed,
} from '../../assets/embedded-list.js';

const MODAL = `
  <div class="modal" id="modal-action-confirmation">
    <h4 id="action-confirmation-title">Do you want to %action_name% %entity_name% #%entity_id%?</h4>
    <p id="action-confirmation-message" class="d-none"></p>
    <p id="action-confirmation-content" class="d-none"></p>
    <button type="button" data-bs-dismiss="modal" id="cancel">Cancel</button>
    <button type="button" class="btn btn-danger" data-bs-dismiss="modal" id="modal-action-confirmation-button">Confirm</button>
  </div>
  <form id="action-confirmation-form" method="post"><input name="token" value="t"></form>`;

const LIST = `
  <table><tbody><tr data-id="1">
    <td><a href="/admin/book?page=2" id="next">Next</a></td>
    <td class="actions"><a href="/admin/book/1/edit" id="edit">Edit</a>
      <a href="#" id="delete" data-action-confirmation="true" formaction="/admin/book/1/delete"
        data-action-entity-name="Book" data-action-entity-id="1" data-action-variant="warning">Delete</a></td>
  </tr></tbody></table>
  <form id="search" action="/admin/book?filters=1"><input name="query" value="ada"></form>`;

function deferred() {
  let resolve;
  let reject;
  const promise = new Promise((res, rej) => {
    resolve = res;
    reject = rej;
  });

  return { promise, resolve, reject };
}

function respond(html, ok = true) {
  return Promise.resolve({ ok, status: ok ? 200 : 409, text: () => Promise.resolve(html) });
}

// A list the module already started, unless `started` is false: loading one directly would start the others,
// since every swap starts the lists it brings.
function placeholder(attributes = '', started = true) {
  document.body.insertAdjacentHTML(
    'beforeend',
    `<div class="field-embedded-list" data-src="/admin/book?filters=1" ${attributes}></div>`
  );
  const list = document.body.lastElementChild;
  if (started) {
    list.dataset.eaFragmentInitialised = 'true';
  }

  return list;
}

const flush = () => new Promise((resolve) => setTimeout(resolve, 0));

let submit;

beforeEach(() => {
  document.body.innerHTML = '';
  reset();
  globalThis.fetch = vi.fn(() => respond(LIST));
  submit = vi.spyOn(HTMLFormElement.prototype, 'submit').mockImplementation(() => {});
});

afterEach(() => {
  vi.restoreAllMocks();
});

describe('loading a list', () => {
  it('fetches each placeholder once, with the fragment header, and announces the swap', async () => {
    const list = placeholder('data-ea-fragment-header="X-List"', false);
    const other = placeholder('', false);
    const refreshed = vi.fn();
    document.addEventListener(REFRESHED, refreshed);

    init();
    init();
    await flush();

    expect(fetch).toHaveBeenCalledTimes(2);
    expect(fetch.mock.calls[0][0]).toBe('/admin/book?filters=1');
    expect(fetch.mock.calls[0][1].headers).toEqual({ 'X-List': '1' });
    expect(fetch.mock.calls[1][1].headers).toEqual({ [DEFAULT_HEADER]: '1' });
    expect(fetch.mock.calls[0][1].signal).toBeInstanceOf(AbortSignal);
    expect(fetch.mock.calls[0][1].credentials).toBe('same-origin');
    expect(list.querySelector('#next')).not.toBeNull();
    expect(list.dataset.loaded).toBe('true');
    expect(list.dataset.eaFragmentInitialised).toBe('true');
    expect(other.dataset.loaded).toBe('true');
    expect(refreshed.mock.calls.map(([event]) => event.detail.list)).toEqual([list, other]);
    document.removeEventListener(REFRESHED, refreshed);
  });

  it('reloads the URL the list shows on a reload event', async () => {
    const list = placeholder('', false);
    init();
    await flush();
    list.querySelector('#next').click();
    await flush();

    list.dispatchEvent(new Event(RELOAD));
    await flush();

    expect(
      fetch.mock.calls.map(
        ([url]) => new URL(url, 'http://localhost/').pathname + new URL(url, 'http://localhost/').search
      )
    ).toEqual(['/admin/book?filters=1', '/admin/book?page=2', '/admin/book?page=2']);
    expect(list.dataset.src).toBe('http://localhost/admin/book?page=2');
  });

  it('lets the latest load win and drops the one it aborted', async () => {
    const list = placeholder();
    const first = deferred();
    fetch.mockImplementationOnce(() => first.promise).mockImplementationOnce(() => respond('<p>second</p>'));

    const pending = loadFragment(list, '/first');
    const signal = fetch.mock.calls[0][1].signal;
    await loadFragment(list, '/second');
    first.resolve({ ok: true, text: () => Promise.resolve('<p>first</p>') });
    await pending;

    expect(signal.aborted).toBe(true);
    expect(list.innerHTML).toBe('<p>second</p>');
    expect(list.dataset.src).toBe('/second');
  });

  it('ignores an aborted fetch, and lets any other failure through', async () => {
    const list = placeholder();
    fetch.mockImplementationOnce(() => Promise.reject(new DOMException('Aborted', 'AbortError')));
    await expect(loadFragment(list, '/aborted')).resolves.toBeUndefined();

    fetch.mockImplementationOnce(() => Promise.reject(new TypeError('offline')));
    await expect(loadFragment(list, '/offline')).rejects.toThrow('offline');
    expect(list.dataset.loaded).toBeUndefined();

    // The failed load no longer counts as pending: the next one has nothing to abort.
    await loadFragment(list, '/next');
    expect(fetch.mock.calls[2][1].signal.aborted).toBe(false);
  });

  it('loads the lists a nested list or a new collection entry brings', async () => {
    placeholder('', false);
    document.dispatchEvent(new Event('ea.collection.item-added'));
    await flush();
    expect(fetch).toHaveBeenCalledTimes(1);

    placeholder('', false);
    document.dispatchEvent(new CustomEvent(REFRESHED, { detail: {} }));
    await flush();
    expect(fetch).toHaveBeenCalledTimes(2);
  });
});

describe('navigating in a list', () => {
  it('loads its links in place, but leaves the row actions to the page', async () => {
    const list = placeholder();
    await loadFragment(list, list.dataset.src);
    // The page sees the row action's click as it is, then keeps jsdom from navigating.
    const outside = vi.fn((event) => {
      expect(event.defaultPrevented).toBe(false);
      event.preventDefault();
    });
    document.addEventListener('click', outside);

    const next = new MouseEvent('click', { bubbles: true, cancelable: true });
    list.querySelector('#next').dispatchEvent(next);
    list.querySelector('#edit').dispatchEvent(new MouseEvent('click', { bubbles: true, cancelable: true }));

    expect(next.defaultPrevented).toBe(true);
    expect(outside).toHaveBeenCalledTimes(1);
    expect(outside.mock.calls[0][0].target.id).toBe('edit');
    expect(list.querySelector('#next').dataset.eaFragmentBound).toBe('true');
    expect(list.querySelector('#edit').dataset.eaFragmentBound).toBeUndefined();
    document.removeEventListener('click', outside);
  });

  it('leaves links and forms to other origins, and links that open elsewhere, to the browser', async () => {
    const list = placeholder();
    fetch.mockImplementation(() =>
      respond(`<a href="https://example.org/book" id="away">Away</a>
        <a href="//example.org/book" id="relative-away">Away</a>
        <a href="/admin/book/1" target="_blank" id="tab">Tab</a>
        <a href="http://localhost/admin/book?page=2" id="absolute">Here</a>
        <form action="https://example.org/search" id="search-away"></form>`)
    );
    await loadFragment(list, list.dataset.src);

    expect(list.querySelector('#away').dataset.eaFragmentBound).toBeUndefined();
    expect(list.querySelector('#relative-away').dataset.eaFragmentBound).toBeUndefined();
    expect(list.querySelector('#tab').dataset.eaFragmentBound).toBeUndefined();
    expect(list.querySelector('#search-away').dataset.eaFragmentBound).toBeUndefined();
    expect(list.querySelector('#absolute').dataset.eaFragmentBound).toBe('true');
  });

  it('never fetches a page of another origin', async () => {
    const list = placeholder();

    await expect(loadFragment(list, 'https://example.org/admin/book')).rejects.toThrow(
      'only loads pages of its application'
    );
    expect(fetch).not.toHaveBeenCalled();
    expect(list.innerHTML).toBe('');
  });

  it('submits its forms as a load of their query', async () => {
    const list = placeholder();
    fetch.mockImplementation(() => respond(`${LIST}<form id="plain"><input name="page" value="3"></form>`));
    await loadFragment(list, '/admin/book?filters=1');

    const event = new Event('submit', { bubbles: true, cancelable: true });
    list.querySelector('#search').dispatchEvent(event);
    await flush();
    list.querySelector('#plain').dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
    await flush();

    expect(event.defaultPrevented).toBe(true);
    expect(fetch.mock.calls[1][0]).toBe('/admin/book?filters=1&query=ada');
    // A form without an action submits to the list's own URL.
    expect(fetch.mock.calls[2][0]).toBe('/admin/book?filters=1&query=ada&page=3');
  });

  it('starts a query string when the URL has none', async () => {
    const list = placeholder();
    fetch.mockImplementation(() => respond('<form action="/admin/book"><input name="q" value="x"></form>'));
    await loadFragment(list, '/admin/book');

    list.querySelector('form').dispatchEvent(new Event('submit', { cancelable: true }));
    await flush();

    expect(fetch.mock.calls[1][0]).toBe('/admin/book?q=x');
  });
});

describe('confirming an action of a list', () => {
  async function loaded(attributes = 'data-ea-inline-actions') {
    document.body.insertAdjacentHTML('beforeend', MODAL);
    const list = placeholder(attributes);
    await loadFragment(list, list.dataset.src);

    return { list, action: list.querySelector('#delete') };
  }

  const modal = () => ({
    title: document.querySelector('#action-confirmation-title'),
    message: document.querySelector('#action-confirmation-message'),
    content: document.querySelector('#action-confirmation-content'),
    button: document.querySelector('#modal-action-confirmation-button'),
  });

  it('binds nothing on a page without the confirmation modal', async () => {
    const list = placeholder();
    await loadFragment(list, list.dataset.src);

    expect(list.querySelector('#delete').dataset.eaConfirmationBound).toBeUndefined();
  });

  it('fills the modal from the action, as EasyAdmin does', async () => {
    const { action } = await loaded();
    const click = new MouseEvent('click', { bubbles: true, cancelable: true });

    action.dispatchEvent(click);

    expect(click.defaultPrevented).toBe(true);
    expect(modal().title.textContent).toBe('Do you want to Delete Book #1?');
    expect(modal().title.classList.contains('d-none')).toBe(false);
    expect(modal().message.classList.contains('d-none')).toBe(true);
    expect(modal().content.classList.contains('d-none')).toBe(true);
    expect(modal().button.textContent).toBe('Confirm');
    expect(modal().button.classList.contains('btn-warning')).toBe(true);
    expect(modal().button.classList.contains('btn-danger')).toBe(false);
  });

  it('shows a custom message in place of the title, a content, a title and a button label', async () => {
    const { action } = await loaded();
    action.dataset.actionConfirmationMessage = 'Delete %entity_name% %entity_id% for good?';
    action.dataset.actionConfirmationContent = 'No undo.';
    action.dataset.actionConfirmationButton = 'Yes';
    action.removeAttribute('data-action-variant');
    action.textContent = '';
    action.title = 'Remove';

    action.click();

    expect(modal().title.classList.contains('d-none')).toBe(true);
    expect(modal().message.textContent).toBe('Delete Book 1 for good?');
    expect(modal().message.classList.contains('d-none')).toBe(false);
    expect(modal().content.textContent).toBe('No undo.');
    expect(modal().button.textContent).toBe('Yes');
    expect(modal().button.classList.contains('btn-danger')).toBe(true);

    delete action.dataset.actionConfirmationMessage;
    action.dataset.actionConfirmationTitle = 'Really %action_name%?';
    action.click();
    expect(modal().title.textContent).toBe('Really Remove?');

    delete action.dataset.actionConfirmationTitle;
    delete action.dataset.actionConfirmationButton;
    action.removeAttribute('title');
    action.removeAttribute('data-action-entity-name');
    action.removeAttribute('data-action-entity-id');
    action.click();
    // The texts the page loaded with come back.
    expect(modal().title.textContent).toBe('Do you want to   #?');
    expect(modal().button.textContent).toBe('Confirm');
  });

  it('works on a page without the message and content paragraphs', async () => {
    const { action } = await loaded();
    modal().message.remove();
    modal().content.remove();

    action.click();

    expect(modal().title.textContent).toBe('Do you want to Delete Book #1?');
  });

  it('runs the confirmed action in place, alone, and closes the modal', async () => {
    const { list, action } = await loaded();
    const stale = vi.fn();
    modal().button.addEventListener('click', stale);
    const cancel = vi.fn();
    document.querySelector('#cancel').addEventListener('click', cancel);
    const reload = vi.fn();
    list.addEventListener(RELOAD, reload);

    action.click();
    modal().button.click();
    await flush();

    expect(stale).not.toHaveBeenCalled();
    expect(cancel).toHaveBeenCalledTimes(1);
    expect(fetch).toHaveBeenLastCalledWith('/admin/book/1/delete', { method: 'POST', body: expect.any(FormData) });
    expect(fetch.mock.lastCall[1].body.get('token')).toBe('t');
    expect(document.querySelector('#action-confirmation-form').getAttribute('action')).toBe('/admin/book/1/delete');
    expect(reload).toHaveBeenCalledTimes(1);
    expect(submit).not.toHaveBeenCalled();

    // Once run, the action is no longer pending: the next confirm is the page's.
    modal().button.click();
    expect(stale).toHaveBeenCalledTimes(1);
  });

  it('leaves the page its confirmations: no pending action, a dismissed one, a list swapped since', async () => {
    const { list, action } = await loaded();
    const page = vi.fn();
    modal().button.addEventListener('click', page);

    modal().button.click();
    expect(page).toHaveBeenCalledTimes(1);

    action.click();
    document.querySelector('#modal-action-confirmation').dispatchEvent(new Event('hidden.bs.modal'));
    modal().button.click();
    expect(page).toHaveBeenCalledTimes(2);

    action.click();
    list.innerHTML = '';
    modal().button.click();
    expect(page).toHaveBeenCalledTimes(3);
    expect(fetch).toHaveBeenCalledTimes(1);
  });

  it('binds the modal button once, however many lists load', async () => {
    const { list } = await loaded();
    const spy = vi.spyOn(modal().button, 'addEventListener');

    await loadFragment(list, list.dataset.src);
    bindConfirmations(list);

    expect(spy).not.toHaveBeenCalled();
  });

  it('works with a modal outside a .modal element', async () => {
    document.body.insertAdjacentHTML(
      'beforeend',
      '<h4 id="action-confirmation-title">Sure?</h4><button id="modal-action-confirmation-button">OK</button><form id="action-confirmation-form"></form>'
    );
    const list = placeholder('data-ea-inline-actions');
    await loadFragment(list, list.dataset.src);

    list.querySelector('#delete').click();
    modal().button.click();
    await flush();

    expect(fetch).toHaveBeenCalledTimes(2);
  });
});

describe('running a confirmed action', () => {
  function inList(html, attributes = 'data-ea-inline-actions') {
    document.body.insertAdjacentHTML('beforeend', '<form id="action-confirmation-form"></form>');
    const list = placeholder(attributes);
    list.innerHTML = html;

    return { list, action: list.querySelector('[data-action]') };
  }

  it("posts the list's delete token, and leaves the page form's own", async () => {
    document.body.insertAdjacentHTML(
      'beforeend',
      '<form id="action-confirmation-form"><input name="token" value="page-token"></form>'
    );
    const list = placeholder('data-ea-inline-actions data-ea-delete-token="list-token"');
    list.innerHTML = '<a data-action formaction="/delete">x</a>';
    await runConfirmed(list.querySelector('[data-action]'));

    expect(fetch.mock.calls[0][1].body.get('token')).toBe('list-token');
    expect(document.querySelector('#action-confirmation-form input[name="token"]').value).toBe('page-token');
  });

  it("submits the list's delete token when the action leaves the page", async () => {
    document.body.insertAdjacentHTML(
      'beforeend',
      '<form id="action-confirmation-form"><input name="token" value="page-token"></form>'
    );
    const list = placeholder('data-ea-delete-token="list-token"');
    list.innerHTML = '<a data-action formaction="/delete">x</a>';
    await runConfirmed(list.querySelector('[data-action]'));

    expect(submit).toHaveBeenCalledTimes(1);
    expect(submit.mock.contexts[0].querySelector('input[name="token"]').value).toBe('list-token');
  });

  it("keeps the page form's token for a list without one", async () => {
    document.body.insertAdjacentHTML(
      'beforeend',
      '<form id="action-confirmation-form"><input name="token" value="page-token"></form>'
    );
    const inPlace = placeholder('data-ea-inline-actions');
    inPlace.innerHTML = '<a data-action formaction="/delete">x</a>';
    await runConfirmed(inPlace.querySelector('[data-action]'));
    expect(fetch.mock.calls[0][1].body.get('token')).toBe('page-token');

    const leaving = placeholder('');
    leaving.innerHTML = '<a data-action formaction="/delete">x</a>';
    await runConfirmed(leaving.querySelector('[data-action]'));
    expect(submit.mock.contexts[0].querySelector('input[name="token"]').value).toBe('page-token');
  });

  it('falls back to the page form when the action fails, or fails to answer', async () => {
    const { action } = inList('<a data-action formaction="/delete">x</a>');
    fetch.mockImplementationOnce(() => respond('conflict', false));
    await runConfirmed(action);
    expect(submit).toHaveBeenCalledTimes(1);

    fetch.mockImplementationOnce(() => Promise.reject(new TypeError('offline')));
    await runConfirmed(action);
    expect(submit).toHaveBeenCalledTimes(2);
  });

  it('submits the page form without inline actions, and outside a list', async () => {
    const { action } = inList('<a data-action formaction="/delete">x</a>', '');
    await runConfirmed(action);
    expect(fetch).not.toHaveBeenCalled();
    expect(submit).toHaveBeenCalledTimes(1);

    const outside = document.createElement('a');
    outside.setAttribute('formaction', '/delete');
    document.body.append(outside);
    await runConfirmed(outside);
    expect(submit).toHaveBeenCalledTimes(2);
    expect(submit.mock.contexts.every((form) => 'action-confirmation-form' === form.id)).toBe(true);
  });

  it('submits a dropdown action form, the form around a button, or follows a link', async () => {
    const assign = vi.spyOn(navigation, 'assign').mockImplementation(() => {});
    document.body.insertAdjacentHTML('beforeend', '<form id="dropdown" action="/publish"></form>');

    const { action: dropdown } = inList('<a data-action data-ea-action-form-id="dropdown">x</a>');
    await runConfirmed(dropdown);
    expect(submit.mock.lastCall).toBeDefined();
    expect(submit.mock.contexts.at(-1).id).toBe('dropdown');

    // A form id that is not on the page does nothing.
    dropdown.dataset.eaActionFormId = 'missing';
    await expect(runConfirmed(dropdown)).resolves.toBeUndefined();

    document.body.insertAdjacentHTML(
      'beforeend',
      '<form action="/archive" id="own"><button data-action>x</button></form>'
    );
    await runConfirmed(document.querySelector('#own [data-action]'));
    expect(submit.mock.contexts.at(-1).id).toBe('own');

    document.body.insertAdjacentHTML(
      'beforeend',
      '<form id="bare"><button data-action id="in-bare" href="/go">x</button></form>'
    );
    await runConfirmed(document.querySelector('#in-bare'));
    expect(assign).toHaveBeenCalledWith('/go');

    const nothing = document.createElement('span');
    await expect(runConfirmed(nothing)).resolves.toBeUndefined();
    expect(assign).toHaveBeenCalledTimes(1);
    expect(submit).toHaveBeenCalledTimes(2);
  });

  it('navigates through the window location by default', () => {
    const assign = vi.fn();
    const original = window.location;
    Object.defineProperty(window, 'location', { value: { assign }, configurable: true });
    try {
      navigation.assign('/somewhere');
    } finally {
      Object.defineProperty(window, 'location', { value: original, configurable: true });
    }

    expect(assign).toHaveBeenCalledWith('/somewhere');
  });
});

describe('starting', () => {
  it('waits for the document when it is still loading', async () => {
    vi.resetModules();
    Object.defineProperty(document, 'readyState', { value: 'loading', configurable: true });
    try {
      await import('../../assets/embedded-list.js');
    } finally {
      delete document.readyState;
    }
    placeholder('', false);
    expect(fetch).not.toHaveBeenCalled();

    document.dispatchEvent(new Event('DOMContentLoaded'));
    await flush();

    expect(fetch).toHaveBeenCalledTimes(1);
  });
});
