<?php
/**
 * Bootstrap: assets, shortcodes and blocks.
 *
 * @package Tensorust_Tools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Main plugin class.
 */
class Tensorust_Tools_Plugin {

	/**
	 * Tools from tools.tensorust.com that may be embedded, slug => label.
	 *
	 * @return array
	 */
	public static function embed_tools() {
		return array(
			'llm-cost'            => __( 'LLM API cost calculator', 'tensorust-tools' ),
			'compare'             => __( 'LLM model comparison', 'tensorust-tools' ),
			'token-counter'       => __( 'LLM token counter', 'tensorust-tools' ),
			'llm-context-window'  => __( 'LLM context window lookup', 'tensorust-tools' ),
			'llm-price-changes'   => __( 'LLM price changes', 'tensorust-tools' ),
			'llm-budget-planner'  => __( 'LLM budget planner', 'tensorust-tools' ),
			'tfr-check'           => __( 'Drone TFR checker', 'tensorust-tools' ),
			'drone-serial-lookup' => __( 'Drone serial number lookup', 'tensorust-tools' ),
			'section-889-check'   => __( 'Section 889 / FCC Covered List check', 'tensorust-tools' ),
			'sbom-generator'      => __( 'SBOM generator', 'tensorust-tools' ),
			'sbom-viewer'         => __( 'SBOM viewer', 'tensorust-tools' ),
		);
	}

	/**
	 * Purchase or upgrade URL for a product, tagged with the WordPress channel.
	 *
	 * @param string $product prices|screening|uas|tools.
	 * @return string
	 */
	public static function upgrade_url( $product ) {
		$bases = array(
			'prices'    => 'https://prices.tensorust.com/',
			'screening' => 'https://tensorust.com/restricted-parties',
			'uas'       => 'https://uas.tensorust.com/',
			'tools'     => 'https://tools.tensorust.com/',
		);
		$base  = isset( $bases[ $product ] ) ? $bases[ $product ] : $bases['tools'];
		return add_query_arg(
			array(
				'channel'      => 'wordpress',
				'utm_source'   => 'wordpress',
				'utm_medium'   => 'plugin',
				'utm_campaign' => 'tensorust-tools',
			),
			$base
		);
	}

	/**
	 * Hook everything up.
	 */
	public static function init() {
		Tensorust_Tools_Settings::init();
		Tensorust_Tools_REST::init();
		add_action( 'init', array( __CLASS__, 'register' ) );
	}

	/**
	 * Register assets, shortcodes and blocks.
	 */
	public static function register() {
		$v = TENSORUST_TOOLS_VERSION;

		wp_register_style( 'tensorust-tools', TENSORUST_TOOLS_URL . 'assets/css/tensorust-tools.css', array(), $v );
		wp_register_style( 'tensorust-tools-leaflet', TENSORUST_TOOLS_URL . 'assets/vendor/leaflet/leaflet.css', array(), '1.9.4' );
		wp_register_script( 'tensorust-tools-leaflet', TENSORUST_TOOLS_URL . 'assets/vendor/leaflet/leaflet.js', array(), '1.9.4', true );
		wp_register_script(
			'tensorust-tools',
			TENSORUST_TOOLS_URL . 'assets/js/tensorust-tools.js',
			array( 'wp-i18n', 'wp-api-fetch' ),
			$v,
			true
		);
		wp_set_script_translations( 'tensorust-tools', 'tensorust-tools' );
		wp_register_script(
			'tensorust-tools-blocks',
			TENSORUST_TOOLS_URL . 'assets/js/blocks.js',
			array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render', 'wp-i18n' ),
			$v,
			true
		);
		wp_set_script_translations( 'tensorust-tools-blocks', 'tensorust-tools' );
		wp_add_inline_script(
			'tensorust-tools-blocks',
			'window.tensorustToolsEmbeds = ' . wp_json_encode( self::embed_tools() ) . ';',
			'before'
		);

		add_shortcode( 'tensorust_llm_prices', array( 'Tensorust_Tools_Render', 'llm_prices' ) );
		add_shortcode( 'tensorust_llm_calculator', array( 'Tensorust_Tools_Render', 'llm_calculator' ) );
		add_shortcode( 'tensorust_restricted_party_check', array( 'Tensorust_Tools_Render', 'restricted_party_check' ) );
		add_shortcode( 'tensorust_tfr_map', array( 'Tensorust_Tools_Render', 'tfr_map' ) );
		add_shortcode( 'tensorust_embed', array( 'Tensorust_Tools_Render', 'embed' ) );

		$blocks = array(
			'llm-prices'             => 'llm_prices',
			'llm-calculator'         => 'llm_calculator',
			'restricted-party-check' => 'restricted_party_check',
			'tfr-map'                => 'tfr_map',
			'embed'                  => 'embed',
		);
		foreach ( $blocks as $dir => $method ) {
			register_block_type(
				TENSORUST_TOOLS_DIR . 'blocks/' . $dir,
				array(
					'render_callback' => array( 'Tensorust_Tools_Render', 'block_' . $method ),
				)
			);
		}
	}
}
