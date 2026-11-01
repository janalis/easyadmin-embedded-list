import { execFileSync } from 'node:child_process';
import { expect, test } from '@playwright/test';

// Ada (author 1) has five books, three to a page, and a review of each; Grace (author 2) has one book.
const books = (page) => page.locator('.field-embedded-list[data-src*="/admin/book"]');
const reviews = (page) => page.locator('.field-embedded-list[data-src*="/admin/review"]');
const rows = (list) => list.locator('tbody tr[data-id]');

// Opens the confirmation dialog with `opener`, then answers it. Bootstrap ignores a click on a dialog that still
// fades in, so the answer waits for `shown.bs.modal`.
async function confirmWith(page, opener, name) {
  const modal = page.locator('#modal-action-confirmation');
  const shown = modal.evaluate(
    (element) => new Promise((resolve) => element.addEventListener('shown.bs.modal', resolve, { once: true }))
  );
  await opener.click();
  await shown;
  await modal.getByRole('button', { name }).click();
  await expect(modal).toBeHidden();
}

async function deleteBook(page, title) {
  const row = rows(books(page)).filter({ hasText: title });
  await row.locator('.dropdown-toggle').click();
  await confirmWith(page, row.getByRole('link', { name: 'Delete' }), 'Confirm');
}

const onAdaEdit = /\/admin\/author\/1\/edit#?$/;

async function editAda(page) {
  await page.goto('/admin/author/1/edit');
  await expect(books(page)).toHaveAttribute('data-loaded', 'true');
}

test.beforeEach(() => {
  execFileSync(process.env.PHP || 'php', ['tests/Application/bin/console.php', 'app:setup'], {
    env: { ...process.env, APP_ENV: 'e2e' },
  });
});

test('lists a mapped and a computed collection inside the edit form', async ({ page }) => {
  await editAda(page);

  await expect(rows(books(page))).toHaveText([/Analytical Engine/, /Bernoulli Numbers/, /Calculus/]);
  await expect(reviews(page)).toHaveAttribute('data-loaded', 'true');
  await expect(rows(reviews(page))).toHaveCount(5);
  // A fragment carries no page chrome and no form of its own.
  await expect(books(page).locator('.main-sidebar, form, #modal-action-confirmation')).toHaveCount(0);
});

test('paginates and sorts inside the list', async ({ page }) => {
  await editAda(page);

  await books(page).getByRole('link', { name: 'Next' }).click();
  await expect(rows(books(page))).toHaveText([/Difference Engine/, /Euclid/]);
  await expect(page).toHaveURL(onAdaEdit);

  await books(page).locator('th').getByRole('link', { name: 'Title' }).click();
  await expect(rows(books(page)).first()).toHaveText(/Euclid/);
  await expect(page).toHaveURL(onAdaEdit);
});

test('renders a list URL opened on its own as a full page', async ({ page }) => {
  await editAda(page);
  const url = await books(page).getAttribute('data-src');

  await page.goto(url);

  await expect(page.locator('#main-menu, .main-menu').first()).toBeVisible();
  await expect(page.locator('tbody tr[data-id]')).toHaveCount(3);
});

test('deletes a row in place, and the edit form still saves', async ({ page }) => {
  await editAda(page);
  await deleteBook(page, 'Calculus');

  await expect(rows(books(page))).toHaveText([/Analytical Engine/, /Bernoulli Numbers/, /Difference Engine/]);
  await expect(page).toHaveURL(onAdaEdit);

  await page.getByLabel('Name').fill('Ada Lovelace');
  await page.getByRole('button', { name: 'Save changes' }).click();
  await expect(page).toHaveURL(/\/admin\/author(\?|$)/);
  await expect(page.locator('tbody')).toContainText('Ada Lovelace');
});

test('a confirmation cancelled on the page does not run with a confirmed row action', async ({ page }) => {
  await editAda(page);

  // The edit page's own Delete, cancelled: EasyAdmin leaves its handler armed on the modal's button.
  await confirmWith(page, page.locator('.page-actions .action-delete'), 'Cancel');

  await books(page).getByRole('link', { name: 'Next' }).click();
  await expect(rows(books(page))).toHaveCount(2);
  await deleteBook(page, 'Euclid');

  await expect(rows(books(page))).toHaveCount(1);
  await expect(page).toHaveURL(onAdaEdit);
  await page.goto('/admin/author');
  await expect(page.locator('tbody')).toContainText('Ada');
});
