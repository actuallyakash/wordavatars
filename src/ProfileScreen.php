<?php

declare(strict_types=1);

namespace WordAvatars;

use WP_User;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ProfileScreen {
	public function register(): void {
		add_action( 'show_user_profile', [ $this, 'render' ] );
		add_action( 'admin_enqueue_scripts', [ $this, 'maybe_enqueue' ] );
	}

	public function maybe_enqueue( string $hook_suffix ): void {
		if ( 'profile.php' !== $hook_suffix ) {
			return;
		}

		Assets::enqueue_customizer();
	}

	public function render( WP_User $user ): void {
		if ( get_current_user_id() !== $user->ID ) {
			return;
		}
		?>
		<h2><?php esc_html_e( 'Avatar', 'wordavatars' ); ?></h2>
		<div data-wordavatars-mount data-mode="profile"></div>
		<?php
	}
}
