---
layout: home

hero:
  name: easyadmin-embedded-list
  text: Lists inside EasyAdmin forms
  tagline: Show a related entity's own CRUD index, paginated, sorted and with its row actions, inside the edit form of its parent. Upstream EasyAdmin, no fork.
  image:
    src: /logo.svg
    alt: easyadmin-embedded-list, a list inside a form
  actions:
    - theme: brand
      text: Get started
      link: /guide/getting-started
    - theme: alt
      text: What is an embedded list?
      link: /guide/introduction
    - theme: alt
      text: GitHub
      link: https://github.com/janalis/easyadmin-embedded-list

features:
  - icon: 📋
    title: The target's own index
    details: The list is the related entity's CRUD index, filtered on the edited entity, with its fields, sorting, pagination and actions as that CRUD controller configures them.
    link: /guide/getting-started
    linkText: Getting started
  - icon: 🧮
    title: Mapped or computed
    details: A Doctrine collection finds its CRUD controller and filter from the mapping; a computed one names them.
    link: /guide/computed-collections
    linkText: Computed collections
  - icon: 🗑️
    title: Row actions in place
    details: A confirmed delete in a list runs without leaving the form and reloads the list; a cancelled confirmation of the page never runs with it.
    link: /guide/row-actions
    linkText: Row actions
  - icon: 🔓
    title: No session lock
    details: Each list releases the session as soon as the user is loaded, so the lists of a page load side by side.
    link: /guide/sessions-and-csrf
    linkText: Sessions and CSRF
---
