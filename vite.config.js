import { defineConfig } from 'vite';
import { resolve } from 'path';
import { readFileSync } from 'fs';

const pkg = JSON.parse( readFileSync( resolve( __dirname, 'package.json' ), 'utf8' ) );

// WordPress reads <script>.asset.php next to the block editor script for its
// dependencies + version. Vite empties dist/ on every build, so the file must
// be emitted by the build itself rather than hand-maintained in dist/.
function emitBlockEditAssetPhp() {
	return {
		name: 'wordavatars-block-edit-asset-php',
		generateBundle() {
			this.emitFile( {
				type: 'asset',
				fileName: 'block-edit.asset.php',
				source:
					"<?php\n\nreturn [\n\t'dependencies' => [ 'wp-blocks', 'wp-block-editor', 'wp-element', 'wp-i18n' ],\n\t'version'      => '" +
					pkg.version +
					"',\n];\n",
			} );
		},
	};
}

export default defineConfig( {
	plugins: [ emitBlockEditAssetPhp() ],
	build: {
		manifest: true,
		outDir: 'dist',
		rollupOptions: {
			input: {
				customizer: resolve( __dirname, 'src-js/customizer/index.js' ),
				'block-edit': resolve( __dirname, 'src-js/block/edit.js' ),
			},
			output: {
				// block.json references dist/block-edit.js by fixed name, so
				// that entry must not be hashed — its version is declared in
				// the emitted block-edit.asset.php instead.
				entryFileNames: ( chunkInfo ) =>
					'block-edit' === chunkInfo.name ? 'block-edit.js' : 'assets/[name]-[hash].js',
			},
		},
	},
} );
