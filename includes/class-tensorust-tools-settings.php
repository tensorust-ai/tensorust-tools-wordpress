<?php
/**
 * Settings page: optional API keys and the opt-in credit link.
 *
 * @package Tensorust_Tools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers and renders the plugin settings.
 */
class Tensorust_Tools_Settings {

	const OPTION = 'tensorust_tools_settings';
	const PAGE   = 'tensorust-tools';

	/**
	 * Default option values. Credit links are off until the site owner turns them on.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'credit_link'   => 0,
			'prices_key'    => '',
			'screening_key' => '',
		);
	}

	/**
	 * Read one setting.
	 *
	 * @param string $name Setting name.
	 * @return mixed
	 */
	public static function get( $name ) {
		$options = get_option( self::OPTION, array() );
		$options = wp_parse_args( is_array( $options ) ? $options : array(), self::defaults() );
		return isset( $options[ $name ] ) ? $options[ $name ] : null;
	}

	/**
	 * Hook into WordPress.
	 */
	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( TENSORUST_TOOLS_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * Add a Settings link on the Plugins screen.
	 *
	 * @param array $links Existing links.
	 * @return array
	 */
	public static function action_links( $links ) {
		$url = admin_url( 'options-general.php?page=' . self::PAGE );
		array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'tensorust-tools' ) . '</a>' );
		return $links;
	}

	/**
	 * Register the option with the Settings API (which adds and checks the nonce).
	 */
	public static function register() {
		register_setting(
			'tensorust_tools',
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => self::defaults(),
			)
		);

		add_settings_section( 'tensorust_tools_display', __( 'Display', 'tensorust-tools' ), '__return_false', self::PAGE );
		add_settings_field( 'credit_link', __( 'Credit link', 'tensorust-tools' ), array( __CLASS__, 'field_credit' ), self::PAGE, 'tensorust_tools_display' );

		add_settings_section( 'tensorust_tools_keys', __( 'Optional API keys', 'tensorust-tools' ), array( __CLASS__, 'section_keys' ), self::PAGE );
		add_settings_field( 'prices_key', __( 'llm-prices Pro key', 'tensorust-tools' ), array( __CLASS__, 'field_prices_key' ), self::PAGE, 'tensorust_tools_keys' );
		add_settings_field( 'screening_key', __( 'Restricted-party screening key', 'tensorust-tools' ), array( __CLASS__, 'field_screening_key' ), self::PAGE, 'tensorust_tools_keys' );
	}

	/**
	 * Sanitize submitted settings.
	 *
	 * @param mixed $input Raw input.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$input = is_array( $input ) ? $input : array();
		$old   = get_option( self::OPTION, array() );
		$old   = is_array( $old ) ? $old : array();
		$out   = self::defaults();

		$out['credit_link'] = empty( $input['credit_link'] ) ? 0 : 1;

		foreach ( array( 'prices_key', 'screening_key' ) as $field ) {
			$value = isset( $input[ $field ] ) ? trim( sanitize_text_field( wp_unslash( $input[ $field ] ) ) ) : '';
			$value = preg_replace( '/[^A-Za-z0-9_\-\.]/', '', $value );
			if ( '' === $value && empty( $input[ $field . '_clear' ] ) && ! empty( $old[ $field ] ) ) {
				// Blank field keeps the saved key; the saved key is never printed back into the page.
				$value = $old[ $field ];
			}
			$out[ $field ] = $value;
		}

		Tensorust_Tools_API::flush_cache();
		return $out;
	}

	/**
	 * Add the settings page.
	 */
	public static function menu() {
		add_options_page(
			__( 'Tensorust Tools', 'tensorust-tools' ),
			__( 'Tensorust Tools', 'tensorust-tools' ),
			'manage_options',
			self::PAGE,
			array( __CLASS__, 'render_page' )
		);
	}

	/**
	 * Credit link checkbox.
	 */
	public static function field_credit() {
		printf(
			'<label><input type="checkbox" name="%1$s[credit_link]" value="1" %2$s /> %3$s</label><p class="description">%4$s</p>',
			esc_attr( self::OPTION ),
			checked( 1, (int) self::get( 'credit_link' ), false ),
			esc_html__( 'Show a small "Powered by Tensorust" link under each tool.', 'tensorust-tools' ),
			esc_html__( 'Off by default. Nothing links back to Tensorust on your site unless you turn this on.', 'tensorust-tools' )
		);
	}

	/**
	 * Keys section intro.
	 */
	public static function section_keys() {
		echo '<p>' . esc_html__( 'Every tool works without a key. A key from an existing Tensorust subscription adds the paid features below. Keys stay on your server: requests are made by WordPress, never by visitors\' browsers.', 'tensorust-tools' ) . '</p>';
	}

	/**
	 * Render a password-style key field that never echoes the saved key.
	 *
	 * @param string $field  Field name.
	 * @param string $help   Help text.
	 * @param string $url    Upgrade URL.
	 * @param string $label  Upgrade link label.
	 */
	private static function key_field( $field, $help, $url, $label ) {
		$saved = (string) self::get( $field );
		printf(
			'<input type="password" class="regular-text" autocomplete="off" name="%1$s[%2$s]" value="" placeholder="%3$s" />',
			esc_attr( self::OPTION ),
			esc_attr( $field ),
			esc_attr( '' !== $saved ? __( 'Saved. Leave blank to keep it.', 'tensorust-tools' ) : '' )
		);
		if ( '' !== $saved ) {
			printf(
				' <label><input type="checkbox" name="%1$s[%2$s_clear]" value="1" /> %3$s</label>',
				esc_attr( self::OPTION ),
				esc_attr( $field ),
				esc_html__( 'Remove saved key', 'tensorust-tools' )
			);
		}
		printf(
			'<p class="description">%1$s <a href="%2$s" target="_blank" rel="noopener">%3$s</a></p>',
			esc_html( $help ),
			esc_url( $url ),
			esc_html( $label )
		);
	}

	/**
	 * Prices key field.
	 */
	public static function field_prices_key() {
		self::key_field(
			'prices_key',
			__( 'Adds the hourly-refreshed price table with model display names, batch prices and the date each price was checked.', 'tensorust-tools' ),
			Tensorust_Tools_Plugin::upgrade_url( 'prices' ),
			__( 'Get an llm-prices Pro key', 'tensorust-tools' )
		);
	}

	/**
	 * Screening key field.
	 */
	public static function field_screening_key() {
		self::key_field(
			'screening_key',
			__( 'Adds a full screen to the restricted-party form: sanctions lists, ownership and affiliate matches, rule flags and a hit / review / clear decision with reasons.', 'tensorust-tools' ),
			Tensorust_Tools_Plugin::upgrade_url( 'screening' ),
			__( 'Get a screening key', 'tensorust-tools' )
		);
	}

	/**
	 * Settings page markup.
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
			<form action="options.php" method="post">
				<?php
				settings_fields( 'tensorust_tools' );
				do_settings_sections( self::PAGE );
				submit_button();
				?>
			</form>
			<h2><?php esc_html_e( 'Shortcodes', 'tensorust-tools' ); ?></h2>
			<p><?php esc_html_e( 'Each tool is also a block in the editor (search for "Tensorust").', 'tensorust-tools' ); ?></p>
			<ul>
				<li><code>[tensorust_llm_prices provider="anthropic" limit="25"]</code></li>
				<li><code>[tensorust_llm_calculator]</code></li>
				<li><code>[tensorust_restricted_party_check]</code></li>
				<li><code>[tensorust_tfr_map lat="38.8977" lon="-77.0365" zoom="6"]</code></li>
				<li><code>[tensorust_embed tool="token-counter" height="640"]</code></li>
			</ul>
		</div>
		<?php
	}
}
