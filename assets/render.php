<?php
/**
 * Front-end render callback for the Avatar Customizer block.
 *
 * @package WordAvatars
 */

declare(strict_types=1);

namespace WordAvatars;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! is_user_logged_in() ) {
	printf(
		'<p class="wordavatars-login-prompt">%s <a href="%s">%s</a></p>',
		esc_html__( 'Please log in to design your avatar.', 'wordavatars' ),
		esc_url( wp_login_url( get_permalink() ?: '' ) ),
		esc_html__( 'Log in', 'wordavatars' )
	);

	return;
}

Assets::enqueue_customizer();
?>
<div data-wordavatars-mount data-mode="block"></div>
