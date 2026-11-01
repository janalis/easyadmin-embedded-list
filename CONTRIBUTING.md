# Contributing to easyadmin-embedded-list

Thanks for your interest! The full contributor guide is at
**<https://janalis.github.io/easyadmin-embedded-list/contributing/>** (sources in
[`docs/contributing/`](docs/contributing/)).

## Reporting a problem

Open an issue and pick a template. Include:

- what you did, in order, and what the page showed;
- the smallest entities and CRUD controllers that show the problem, and
  your `easyadmin_embedded_list` configuration;
- the versions of the bundle, PHP, Symfony, EasyAdmin and Doctrine ORM;
- errors from the browser console and the response of the list request
  (the one with the `X-EA-Fragment` header) from the network panel.

Report security issues privately, through the repository's **Security →
Report a vulnerability**.

## Before opening a pull request

```sh
make install           # Composer and npm
npm ci --prefix docs   # once: markdownlint (and the docs site)
make verify            # composer validate, mago fmt/lint/analyze, PHPUnit, Vitest
```

- Changed behavior comes with tests: PHPUnit for PHP, Vitest for the
  script, Playwright for what the page shows.
- Names shared by PHP, Twig and JavaScript are listed in
  [`docs/internals/contract.md`](docs/internals/contract.md); keep it
  current.
- User-visible changes get a line under `## [Unreleased]` in
  `CHANGELOG.md`.

See [Make targets](https://janalis.github.io/easyadmin-embedded-list/contributing/#make-targets)
for the full list.
