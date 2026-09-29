<?php
/**
 * Admin settings screen for enabling avatar replacement.
 *
 * @package WordAvatars
 */

declare(strict_types=1);

namespace WordAvatars;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the Settings > WordAvatars page and its single option.
 */
final class Settings {
	private const OPTION_KEY = 'wordavatars_settings';

	/**
	 * Registers the settings page and option with WordPress.
	 */
	public function register(): void {
		add_action( 'admin_menu', [ $this, 'add_settings_page' ] );
		add_action( 'admin_init', [ $this, 'register_setting' ] );
	}

	/**
	 * Adds the "WordAvatars" submenu under Settings.
	 */
	public function add_settings_page(): void {
		add_options_page(
			__( 'WordAvatars', 'wordavatars' ),
			__( 'WordAvatars', 'wordavatars' ),
			'manage_options',
			'wordavatars',
			[ $this, 'render_settings_page' ]
		);
	}

	/**
	 * Registers the option, section, and field with the Settings API.
	 */
	public function register_setting(): void {
		register_setting(
			'wordavatars',
			self::OPTION_KEY,
			[
				'type'              => 'array',
				'sanitize_callback' => [ self::class, 'sanitize' ],
				'default'           => self::defaults(),
			]
		);

		add_settings_section( 'wordavatars_main', '', '__return_false', 'wordavatars' );

		add_settings_field(
			'wordavatars_enabled',
			__( 'Avatars', 'wordavatars' ),
			[ $this, 'render_enabled_field' ],
			'wordavatars',
			'wordavatars_main'
		);
	}

	/**
	 * Renders the "Enable avatar replacement" checkbox field.
	 */
	public function render_enabled_field(): void {
		$settings = self::get_settings();
		?>
		<label>
			<input type="checkbox" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[enabled]" value="1" <?php checked( $settings['enabled'] ); ?> />
			<?php esc_html_e( 'Enable WordAvatars', 'wordavatars' ); ?>
		</label>
		<p class="description">
			<?php esc_html_e( 'Serve avatars from your own site instead of Gravatar. Users can design their own — everyone else gets one generated from their email.', 'wordavatars' ); ?>
		</p>
		<?php
	}

	/**
	 * Renders the settings page shell.
	 */
	public function render_settings_page(): void {
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'WordAvatars', 'wordavatars' ); ?></h1>
			<form action="options.php" method="post">
				<?php
				settings_fields( 'wordavatars' );
				do_settings_sections( 'wordavatars' );
				submit_button();
				?>
			</form>
		</div>
		<?php
	}

	/**
	 * Whitelists and casts settings form input.
	 *
	 * @param mixed $input Raw input from the settings form.
	 *
	 * @return array{enabled: bool}
	 */
	public static function sanitize( mixed $input ): array {
		$input = is_array( $input ) ? $input : [];

		return [
			'enabled' => ! empty( $input['enabled'] ),
		];
	}

	/**
	 * Whether avatar replacement is enabled.
	 */
	public static function is_enabled(): bool {
		return self::get_settings()['enabled'];
	}

	/**
	 * Reads the settings option, merged over defaults.
	 *
	 * @return array{enabled: bool}
	 */
	private static function get_settings(): array {
		$stored   = get_option( self::OPTION_KEY, [] );
		$stored   = is_array( $stored ) ? $stored : [];
		$defaults = self::defaults();

		// The option can be written without the sanitize callback (WP-CLI, imports),
		// so values are cast here rather than trusted: a string would fatal under strict_types.
		return [
			'enabled' => array_key_exists( 'enabled', $stored ) ? (bool) $stored['enabled'] : $defaults['enabled'],
		];
	}

	/**
	 * Default settings shape.
	 *
	 * @return array{enabled: bool}
	 */
	private static function defaults(): array {
		return [ 'enabled' => false ];
	}
}
