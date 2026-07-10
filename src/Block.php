<?php

declare(strict_types=1);

namespace WordAvatars;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Block {
	public function register(): void {
		add_action( 'init', [ $this, 'register_block' ] );
	}

	public function register_block(): void {
		register_block_type( WORDAVATARS_DIR . '/assets' );
	}
}
