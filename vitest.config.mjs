import { defineConfig } from 'vitest/config';

export default defineConfig({
  test: {
    environment: 'jsdom',
    // The page URL jsdom starts with; tests compare absolute URLs against it.
    environmentOptions: { jsdom: { url: 'http://localhost/' } },
    // describe / it / expect / vi are ambient in the test files.
    globals: true,
    // tests/vitest mirrors assets.
    include: ['tests/vitest/**/*.test.js'],
    coverage: {
      provider: 'v8',
      include: ['assets/**/*.js'],
      reportsDirectory: 'var/coverage-vitest',
      reporter: ['html', 'text'],
      // `npm run test:coverage` fails below full coverage.
      thresholds: { statements: 100, branches: 100, functions: 100, lines: 100 },
    },
  },
});
