import { execFileSync } from 'node:child_process';
import { defineConfig } from 'vitepress';

const repo = 'https://github.com/janalis/easyadmin-embedded-list';
const base = '/easyadmin-embedded-list/';
const site = `https://janalis.github.io${base}`;

// Latest release tag, shown in the nav ("dev" before the first release or outside a git checkout).
function version(): string {
  try {
    return execFileSync('git', ['describe', '--tags', '--abbrev=0'], { stdio: ['ignore', 'pipe', 'ignore'] })
      .toString()
      .trim();
  } catch {
    return 'dev';
  }
}

export default defineConfig({
  title: 'easyadmin-embedded-list',
  description:
    "Embedded lists for EasyAdmin forms: a related entity's own CRUD index, paginated, sorted and filtered, inside the edit form.",
  lang: 'en-US',
  base,
  cleanUrls: true,
  lastUpdated: true,
  srcExclude: ['internals/**'],
  sitemap: { hostname: site },
  head: [
    ['link', { rel: 'icon', type: 'image/svg+xml', href: `${base}favicon.svg` }],
    ['meta', { name: 'theme-color', content: '#2f5bd3' }],
    ['meta', { property: 'og:type', content: 'website' }],
    ['meta', { property: 'og:site_name', content: 'easyadmin-embedded-list' }],
  ],
  themeConfig: {
    logo: { src: '/logo.svg', alt: 'easyadmin-embedded-list' },
    nav: [
      { text: 'Guide', link: '/guide/introduction', activeMatch: '/guide/' },
      { text: 'Contributing', link: '/contributing/', activeMatch: '/contributing/' },
      {
        text: version(),
        items: [
          { text: 'Changelog', link: '/changelog' },
          { text: 'Releases', link: `${repo}/releases` },
        ],
      },
    ],
    sidebar: {
      '/guide/': [
        {
          text: 'Introduction',
          items: [
            { text: 'What is an embedded list?', link: '/guide/introduction' },
            { text: 'Installation', link: '/guide/installation' },
            { text: 'Getting started', link: '/guide/getting-started' },
          ],
        },
        {
          text: 'Reference',
          items: [
            { text: 'Configuration', link: '/guide/configuration' },
            { text: 'Computed collections', link: '/guide/computed-collections' },
            { text: 'Row actions', link: '/guide/row-actions' },
            { text: 'JavaScript events', link: '/guide/javascript' },
            { text: 'Sessions and CSRF', link: '/guide/sessions-and-csrf' },
          ],
        },
      ],
      '/contributing/': [
        {
          text: 'Contributing',
          items: [
            { text: 'Contributing', link: '/contributing/' },
            { text: 'Architecture', link: '/contributing/architecture' },
            { text: 'Testing', link: '/contributing/testing' },
            { text: 'Releasing', link: '/contributing/releasing' },
          ],
        },
      ],
    },
    search: { provider: 'local' },
    editLink: {
      pattern: 'https://github.com/janalis/easyadmin-embedded-list/edit/main/docs/:path',
      text: 'Edit this page on GitHub',
    },
    socialLinks: [{ icon: 'github', link: repo }],
    outline: { level: [2, 3] },
    footer: {
      message: 'Released under the MIT License.',
    },
  },
});
