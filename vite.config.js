import { defineConfig } from 'vite';
import path from 'path';
import nette from '@nette/vite-plugin';

export default defineConfig({
	root: '.',
	plugins: [
		nette(),
	],
	build: {
		outDir: 'www/dist',
		emptyOutDir: true,
		manifest: '.vite/manifest.json',
		rollupOptions: {
			input: {
				'main.js': path.resolve(__dirname, 'assets/main.js'),
			},
		},
	},
});
