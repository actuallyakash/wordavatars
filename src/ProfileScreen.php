<?php
/**
 * Profile-screen customizer integration.
 *
 * @package WordAvatars
 */

declare(strict_types=1);

namespace WordAvatars;

use WP_User;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Mounts the avatar customizer on the user's own profile screen.
 */
final class ProfileScreen {
	/**
	 * Registers the profile-screen hooks.
	 */
	public function register(): void {
		add_action( 'show_user_profile', [ $this, 'render' ] );
		add_action( 'admin_enqueue_scripts', [ $this, 'maybe_enqueue' ] );
	}

	/**
	 * Enqueues the customizer bundle on profile.php only.
	 *
	 * @param string $hook_suffix Current admin page hook suffix.
	 */
	public function maybe_enqueue( string $hook_suffix ): void {
		if ( 'profile.php' !== $hook_suffix ) {
			return;
		}

		Assets::enqueue_customizer();
	}

	/**
	 * Outputs the customizer mount point on the user's own profile.
	 *
	 * @param WP_User $user Profile being displayed.
	 */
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
