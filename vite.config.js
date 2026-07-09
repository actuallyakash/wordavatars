import { defineConfig } from 'vite';
import { resolve } from 'path';

export default defineConfig( {
	build: {
		manifest: true,
		outDir: 'dist',
		rollupOptions: {
			input: {
				customizer: resolve( __dirname, 'src-js/customizer/index.js' ),
				// 'block-edit' entry is added back in Task 11, once
				// src-js/block/edit.js exists — Vite fails to resolve a
				// missing entry file, so this can't be wired up early.
			},
		},
	},
} );
