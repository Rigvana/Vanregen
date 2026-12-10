import { defineConfig, loadEnv } from 'vite';
import react from '@vitejs/plugin-react';

export function extractWordPressConfig(html: string): Record<string, unknown> {
  const script = html.match(/<script\b[^>]*id=["']vanregen-app-js-extra["'][^>]*>([\s\S]*?)<\/script>/i)?.[1];
  const prefix = 'var vanRegenConfig = ';
  const start = script?.indexOf(prefix) ?? -1;
  const end = script?.lastIndexOf('};') ?? -1;
  if (!script || start < 0 || end < start) throw new Error('The WordPress page did not provide the Van Regen theme configuration.');
  const config: unknown = JSON.parse(script.slice(start + prefix.length, end + 1));
  if (!config || typeof config !== 'object' || !('restUrl' in config) || typeof config.restUrl !== 'string') {
    throw new Error('WordPress returned an invalid frontend configuration.');
  }
  return config as Record<string, unknown>;
}

export default defineConfig(({ mode }) => ({
  plugins: [
    react(),
    {
      name: 'vanregen-wordpress-preview',
      apply: 'serve',
      async transformIndexHtml(html, context) {
        const environment = loadEnv(mode, '.', 'VANREGEN_');
        const baseUrl = `${(environment.VANREGEN_WORDPRESS_URL || 'http://localhost/').replace(/\/+$/, '')}/`;
        try {
          const target = new URL((context.originalUrl || '/').replace(/^\/+/, ''), baseUrl);
          const response = await fetch(target, { headers: { Accept: 'text/html' }, signal: AbortSignal.timeout(8000) });
          if (!response.ok) throw new Error(`WordPress returned HTTP ${response.status}.`);
          const wordpressHtml = await response.text();
          const config = extractWordPressConfig(wordpressHtml);
          const title = wordpressHtml.match(/<title>[\s\S]*?<\/title>/i)?.[0];
          return {
            html: title ? html.replace(/<title>[\s\S]*?<\/title>/i, title) : html,
            tags: [{ tag: 'script', children: `window.vanRegenConfig = ${JSON.stringify(config).replace(/</g, '\\u003c')};`, injectTo: 'head-prepend' }],
          };
        } catch (error) {
          console.error('The WordPress-backed frontend preview could not load.', error);
          return {
            html,
            tags: [{ tag: 'script', children: 'window.vanRegenConfigError = "WordPress could not be loaded. Start the configured WordPress site and retry."; ', injectTo: 'head-prepend' }],
          };
        }
      },
    },
  ],
  base: './',
  build: {
    manifest: true,
    outDir: 'assets/dist',
    emptyOutDir: true,
    rollupOptions: {
      input: 'index.html',
    },
  },
}));
