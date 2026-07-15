<?php
/**
 * Gutenberg block registration.
 *
 * @package WordAvatars
 */

declare(strict_types=1);

namespace WordAvatars;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the wordavatars/customizer block.
 */
final class Block {
	/**
	 * Hooks block registration into init.
	 */
	public function register(): void {
		add_action( 'init', [ $this, 'register_block' ] );
	}

	/**
	 * Registers the block from its block.json metadata.
	 */
	public function register_block(): void {
		register_block_type( WORDAVATARS_DIR . '/assets' );
	}
}
