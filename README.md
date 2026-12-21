<p align="center">
  <img src="docs/public/logo.svg" alt="easyadmin-embedded-list" width="160">
</p>

<h1 align="center">easyadmin-embedded-list</h1>

<p align="center">
  <strong>Lists inside EasyAdmin forms.</strong><br>
  A related entity's own CRUD index · paginated, sorted, with its row actions · upstream EasyAdmin, no fork
</p>

<p align="center">
  <a href="https://github.com/janalis/easyadmin-embedded-list/actions/workflows/ci.yml"><img src="https://github.com/janalis/easyadmin-embedded-list/actions/workflows/ci.yml/badge.svg" alt="CI"></a>
  <a href="https://janalis.github.io/easyadmin-embedded-list/"><img src="https://github.com/janalis/easyadmin-embedded-list/actions/workflows/docs.yml/badge.svg" alt="Docs"></a>
  <a href="https://github.com/janalis/easyadmin-embedded-list/releases"><img src="https://img.shields.io/github/v/release/janalis/easyadmin-embedded-list?sort=semver" alt="Latest release"></a>
  <a href="https://packagist.org/packages/janalis/easyadmin-embedded-list"><img src="https://img.shields.io/packagist/v/janalis/easyadmin-embedded-list" alt="Packagist"></a>
  <a href="LICENSE"><img src="https://img.shields.io/github/license/janalis/easyadmin-embedded-list" alt="MIT license"></a>
</p>

<p align="center">
  <a href="https://janalis.github.io/easyadmin-embedded-list/"><strong>Documentation</strong></a> ·
  <a href="https://janalis.github.io/easyadmin-embedded-list/guide/getting-started">Getting started</a> ·
  <a href="https://janalis.github.io/easyadmin-embedded-list/guide/configuration">Configuration</a> ·
  <a href="https://janalis.github.io/easyadmin-embedded-list/guide/javascript">JavaScript events</a>
</p>

---

`janalis/easyadmin-embedded-list` is a Symfony bundle that shows a
collection of the entity being edited, in an [EasyAdmin](https://github.com/EasyCorp/EasyAdminBundle)
form, as the index page of the collection's own CRUD controller: editing an
author, you see and manage their books as the book index shows them.

- **The target's own index**: its columns, sorting, pagination and row
  actions, filtered on the edited entity, loaded into the form and kept
  there as you page and sort.
- **Mapped or computed collections**: a Doctrine collection finds its CRUD
  controller and filter from the mapping; a computed one names them.
- **Row actions in place**: a confirmed delete runs without leaving the form
  and reloads the list; a cancelled confirmation of the page never runs with
  it.
- **No session lock**: each list releases the session as soon as the user is
  loaded, so the lists of a page load side by side.
- **Configurable**: the fragment header and layout, the field's template and
  columns, filters and batch actions in lists, in-place actions, the session
  handling.

## Install

```sh
composer require janalis/easyadmin-embedded-list
```

Requires PHP 8.4+, Symfony 7.4 or 8, EasyAdmin 5.10.1+, Doctrine ORM 3 and
AssetMapper.

## Quick start

The target CRUD controller filters on the association back to the edited
entity:

```php
final class BookCrudController extends AbstractCrudController
{
    public function configureFilters(Filters $filters): Filters
    {
        return $filters->add(EntityFilter::new('author'));
    }
}
```

The edited entity's CRUD controller shows the collection:

```php
use Janalis\EasyAdminEmbeddedList\Field\EmbeddedListField;

final class AuthorCrudController extends AbstractCrudController
{
    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('name');
        yield EmbeddedListField::new('books', 'Books');
        // A collection Doctrine does not map names its CRUD controller and filter.
        yield EmbeddedListField::new('reviews', 'Reviews')
            ->setEmbeddedController(ReviewCrudController::class, 'author')
            ->setVirtual(true);
    }
}
```

## Configuration

Every option has a default; see [Configuration](https://janalis.github.io/easyadmin-embedded-list/guide/configuration).

```yaml
easyadmin_embedded_list:
    fragment: { header: X-EA-Fragment, filters: false, batch_actions: false }
    field: { columns: 'col-md-7 col-xxl-6' }
    inline_actions: true
    session: true
```

## Contributing

```sh
make install
make verify
```

See [CONTRIBUTING.md](CONTRIBUTING.md) and the [contributor guide](https://janalis.github.io/easyadmin-embedded-list/contributing/).

## License

[MIT](LICENSE).
