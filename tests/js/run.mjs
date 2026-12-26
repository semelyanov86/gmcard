import { globSync } from 'node:fs';
import path from 'node:path';
import { createServer } from 'vite';

/**
 * Runs the tests of the client code with the test runner of Node. Vite only reads TypeScript and the aliases,
 * so the tests need neither other dependencies nor built assets.
 */
const root = path.resolve(import.meta.dirname, '../..');

const vite = await createServer({
    root,
    configFile: false,
    appType: 'custom',
    logLevel: 'error',
    server: { middlewareMode: true, hmr: false, ws: false, watch: null },
    optimizeDeps: { noDiscovery: true },
    resolve: {
        alias: {
            '@': path.join(root, 'resources/js'),
            // The toasts need a browser.
            'vue-toastification': path.join(root, 'tests/js/support/toasts.ts'),
        },
    },
});

const files = globSync('tests/js/**/*.test.ts', { cwd: root });

if (files.length === 0) {
    throw new Error('There are no client tests to run.');
}

try {
    for (const file of files) {
        await vite.ssrLoadModule(`/${file}`);
    }
} finally {
    await vite.close();
}
