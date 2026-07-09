import { defineConfig } from 'vite';
import { resolve } from 'path';

export default defineConfig( {
	build: {
		manifest: true,
		outDir: 'dist',
		rollupOptions: {
			input: {
				customizer: resolve( __dirname, 'src-js/customizer/index.js' ),
				'block-edit': resolve( __dirname, 'src-js/block/edit.js' ),
			},
		},
	},
} );
