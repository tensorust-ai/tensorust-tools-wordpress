<?php
/**
 * Markup for shortcodes and blocks. All output is escaped here.
 *
 * @package Tensorust_Tools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders each tool.
 */
class Tensorust_Tools_Render {

	/**
	 * Enqueue the shared front-end assets.
	 *
	 * @param bool $map Whether the map library is needed.
	 */
	private static function enqueue( $map = false ) {
		wp_enqueue_style( 'tensorust-tools' );
		if ( $map ) {
			wp_enqueue_style( 'tensorust-tools-leaflet' );
			wp_enqueue_script( 'tensorust-tools-leaflet' );
		}
		wp_enqueue_script( 'tensorust-tools' );
	}

	/**
	 * Wrap a tool in its container, adding the opt-in credit link.
	 *
	 * @param string $tool    Tool slug for the CSS class.
	 * @param string $inner   Inner HTML (already escaped).
	 * @param string $product Product for the credit link.
	 * @param string $attrs   Extra wrapper attributes (already escaped).
	 * @return string
	 */
	private static function wrap( $tool, $inner, $product, $attrs = '' ) {
		$credit = '';
		if ( (int) Tensorust_Tools_Settings::get( 'credit_link' ) ) {
			$credit = sprintf(
				'<p class="tensorust-tools__credit"><a href="%1$s" target="_blank" rel="noopener">%2$s</a></p>',
				esc_url( Tensorust_Tools_Plugin::upgrade_url( $product ) ),
				esc_html__( 'Powered by Tensorust', 'tensorust-tools' )
			);
		}
		if ( '' === $attrs ) {
			$attrs = 'class="tensorust-tools tensorust-tools--' . esc_attr( $tool ) . '"';
		}
		return '<div ' . $attrs . '>' . $inner . $credit . '</div>';
	}

	/**
	 * Wrapper attributes for a block render.
	 *
	 * @param string $tool Tool slug.
	 * @return string
	 */
	private static function block_attrs( $tool ) {
		return get_block_wrapper_attributes( array( 'class' => 'tensorust-tools tensorust-tools--' . $tool ) );
	}

	/**
	 * Format a USD price per 1M tokens.
	 *
	 * @param float|null $value Value.
	 * @return string
	 */
	private static function money( $value ) {
		if ( null === $value ) {
			return '&ndash;';
		}
		$decimals = $value < 1 ? 3 : 2;
		return esc_html( '$' . number_format_i18n( $value, $decimals ) );
	}

	/**
	 * [tensorust_llm_prices provider="" limit="50" search="yes"]
	 *
	 * @param array  $atts    Attributes.
	 * @param string $wrapper Optional wrapper attributes (blocks).
	 * @return string
	 */
	private static function render_llm_prices( $atts, $wrapper = '' ) {
		$atts = shortcode_atts(
			array(
				'provider' => '',
				'limit'    => 50,
				'search'   => 'yes',
			),
			$atts,
			'tensorust_llm_prices'
		);
		self::enqueue();

		$data = Tensorust_Tools_API::llm_prices();
		if ( is_wp_error( $data ) ) {
			return self::wrap( 'prices', '<p class="tensorust-tools__error">' . esc_html( $data->get_error_message() ) . '</p>', 'prices', $wrapper );
		}

		$providers = array_filter( array_map( 'trim', explode( ',', strtolower( sanitize_text_field( $atts['provider'] ) ) ) ) );
		$rows      = array();
		foreach ( $data['rows'] as $r ) {
			if ( null === $r['input'] || null === $r['output'] ) {
				continue;
			}
			if ( $providers && ! in_array( strtolower( $r['provider'] ), $providers, true ) ) {
				continue;
			}
			$rows[] = $r;
		}
		$limit = absint( $atts['limit'] );
		if ( $limit > 0 ) {
			$rows = array_slice( $rows, 0, $limit );
		}
		$pro = ! empty( $data['pro'] );

		$html = '';
		if ( in_array( strtolower( (string) $atts['search'] ), array( 'yes', '1', 'true' ), true ) ) {
			$html .= sprintf(
				'<p><label class="tensorust-tools__label">%1$s <input type="search" class="tensorust-tools__filter" placeholder="%2$s" /></label></p>',
				esc_html__( 'Filter models', 'tensorust-tools' ),
				esc_attr__( 'e.g. claude, gpt, gemini', 'tensorust-tools' )
			);
		}
		$html .= '<div class="tensorust-tools__scroll"><table class="tensorust-tools__table"><thead><tr>';
		$html .= '<th scope="col">' . esc_html__( 'Model', 'tensorust-tools' ) . '</th>';
		$html .= '<th scope="col">' . esc_html__( 'Provider', 'tensorust-tools' ) . '</th>';
		$html .= '<th scope="col">' . esc_html__( 'Input', 'tensorust-tools' ) . '</th>';
		$html .= '<th scope="col">' . esc_html__( 'Output', 'tensorust-tools' ) . '</th>';
		$html .= '<th scope="col">' . esc_html__( 'Cached input', 'tensorust-tools' ) . '</th>';
		if ( $pro ) {
			$html .= '<th scope="col">' . esc_html__( 'Batch input', 'tensorust-tools' ) . '</th>';
			$html .= '<th scope="col">' . esc_html__( 'Batch output', 'tensorust-tools' ) . '</th>';
			$html .= '<th scope="col">' . esc_html__( 'Checked', 'tensorust-tools' ) . '</th>';
		}
		$html .= '</tr></thead><tbody>';
		foreach ( $rows as $r ) {
			$html .= '<tr data-search="' . esc_attr( strtolower( $r['model'] . ' ' . $r['name'] . ' ' . $r['provider'] ) ) . '">';
			$html .= '<td>' . esc_html( $r['name'] ) . '</td>';
			$html .= '<td>' . esc_html( $r['provider'] ) . '</td>';
			$html .= '<td>' . self::money( $r['input'] ) . '</td>';
			$html .= '<td>' . self::money( $r['output'] ) . '</td>';
			$html .= '<td>' . self::money( $r['cache_read'] ) . '</td>';
			if ( $pro ) {
				$html .= '<td>' . self::money( $r['batch_input'] ) . '</td>';
				$html .= '<td>' . self::money( $r['batch_output'] ) . '</td>';
				$html .= '<td>' . esc_html( $r['checked'] ) . '</td>';
			}
			$html .= '</tr>';
		}
		$html .= '</tbody></table></div>';
		$html .= '<p class="tensorust-tools__note">' . esc_html(
			sprintf(
				/* translators: %s: date the prices were last checked. */
				__( 'USD per 1M tokens. Prices as of %s.', 'tensorust-tools' ),
				$data['as_of']
			)
		) . '</p>';

		return self::wrap( 'prices', $html, 'prices', $wrapper );
	}

	/**
	 * [tensorust_llm_calculator model="claude-sonnet-5-5"]
	 *
	 * @param array  $atts    Attributes.
	 * @param string $wrapper Optional wrapper attributes (blocks).
	 * @return string
	 */
	private static function render_llm_calculator( $atts, $wrapper = '' ) {
		$atts = shortcode_atts( array( 'model' => '' ), $atts, 'tensorust_llm_calculator' );
		self::enqueue();
		$uid    = wp_unique_id( 'tensorust-calc-' );
		$html   = '<form class="tensorust-tools__calc" data-model="' . esc_attr( sanitize_text_field( $atts['model'] ) ) . '">';
		$html  .= '<p><label for="' . esc_attr( $uid ) . '-model">' . esc_html__( 'Model', 'tensorust-tools' ) . '</label><br />';
		$html  .= '<select id="' . esc_attr( $uid ) . '-model" name="model" class="tensorust-tools__model"><option value="">' . esc_html__( 'Loading prices...', 'tensorust-tools' ) . '</option></select></p>';
		$fields = array(
			'input'    => array( __( 'Input tokens per request', 'tensorust-tools' ), 2000 ),
			'output'   => array( __( 'Output tokens per request', 'tensorust-tools' ), 500 ),
			'requests' => array( __( 'Requests per day', 'tensorust-tools' ), 1000 ),
			'cached'   => array( __( 'Share of input served from cache (%)', 'tensorust-tools' ), 0 ),
		);
		foreach ( $fields as $name => $f ) {
			$html .= sprintf(
				'<p><label for="%1$s">%2$s</label><br /><input id="%1$s" type="number" min="0" step="any" name="%3$s" value="%4$s" /></p>',
				esc_attr( $uid . '-' . $name ),
				esc_html( $f[0] ),
				esc_attr( $name ),
				esc_attr( (string) $f[1] )
			);
		}
		$html .= '</form><div class="tensorust-tools__result" aria-live="polite"></div>';
		return self::wrap( 'calculator', $html, 'prices', $wrapper );
	}

	/**
	 * [tensorust_restricted_party_check]
	 *
	 * @param array  $atts    Attributes.
	 * @param string $wrapper Optional wrapper attributes (blocks).
	 * @return string
	 */
	private static function render_restricted_party_check( $atts, $wrapper = '' ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- Shared signature.
		self::enqueue();
		$uid   = wp_unique_id( 'tensorust-rp-' );
		$html  = '<form class="tensorust-tools__rp">';
		$html .= '<label for="' . esc_attr( $uid ) . '">' . esc_html__( 'Company or supplier name', 'tensorust-tools' ) . '</label><br />';
		$html .= '<input id="' . esc_attr( $uid ) . '" type="text" name="name" required minlength="2" maxlength="200" autocomplete="organization" /> ';
		$html .= '<button type="submit">' . esc_html__( 'Check', 'tensorust-tools' ) . '</button>';
		$html .= '</form><div class="tensorust-tools__result" aria-live="polite"></div>';
		$html .= '<p class="tensorust-tools__note">' . esc_html__( 'Name match against public US restricted-party lists. Not a legal determination.', 'tensorust-tools' ) . '</p>';
		return self::wrap( 'rp', $html, 'screening', $wrapper );
	}

	/**
	 * [tensorust_tfr_map lat="39.5" lon="-98.35" zoom="4" height="480"]
	 *
	 * @param array  $atts    Attributes.
	 * @param string $wrapper Optional wrapper attributes (blocks).
	 * @return string
	 */
	private static function render_tfr_map( $atts, $wrapper = '' ) {
		$atts   = shortcode_atts(
			array(
				'lat'    => 39.5,
				'lon'    => -98.35,
				'zoom'   => 4,
				'height' => 480,
			),
			$atts,
			'tensorust_tfr_map'
		);
		$lat    = max( -90, min( 90, (float) $atts['lat'] ) );
		$lon    = max( -180, min( 180, (float) $atts['lon'] ) );
		$zoom   = max( 1, min( 18, absint( $atts['zoom'] ) ) );
		$height = max( 200, min( 1200, absint( $atts['height'] ) ) );
		self::enqueue( true );

		$html  = sprintf(
			'<div class="tensorust-tools__map" style="height:%1$dpx" data-lat="%2$s" data-lon="%3$s" data-zoom="%4$d" role="region" aria-label="%5$s"></div>',
			$height,
			esc_attr( (string) $lat ),
			esc_attr( (string) $lon ),
			$zoom,
			esc_attr__( 'Map of current temporary flight restrictions', 'tensorust-tools' )
		);
		$html .= '<p class="tensorust-tools__hint">' . esc_html__( 'Click the map to check a spot for flight restrictions within 30 nautical miles.', 'tensorust-tools' ) . '</p>';
		$html .= '<div class="tensorust-tools__result" aria-live="polite"></div>';
		$html .= '<p class="tensorust-tools__note">' . esc_html__( 'FAA temporary flight restrictions. Not for navigation: get an official briefing before every flight.', 'tensorust-tools' ) . '</p>';
		return self::wrap( 'tfr', $html, 'uas', $wrapper );
	}

	/**
	 * [tensorust_embed tool="llm-cost" height="640"]
	 *
	 * @param array  $atts    Attributes.
	 * @param string $wrapper Optional wrapper attributes (blocks).
	 * @return string
	 */
	private static function render_embed( $atts, $wrapper = '' ) {
		$atts   = shortcode_atts(
			array(
				'tool'   => 'llm-cost',
				'height' => 640,
			),
			$atts,
			'tensorust_embed'
		);
		$tools  = Tensorust_Tools_Plugin::embed_tools();
		$tool   = sanitize_key( $atts['tool'] );
		$height = max( 200, min( 2000, absint( $atts['height'] ) ) );
		wp_enqueue_style( 'tensorust-tools' );
		if ( ! isset( $tools[ $tool ] ) ) {
			return self::wrap( 'embed', '<p class="tensorust-tools__error">' . esc_html__( 'Unknown tool.', 'tensorust-tools' ) . '</p>', 'tools', $wrapper );
		}
		$html = sprintf(
			'<iframe src="%1$s" title="%2$s" width="100%%" height="%3$d" style="border:0" loading="lazy" referrerpolicy="strict-origin-when-cross-origin"></iframe>',
			esc_url( 'https://tools.tensorust.com/' . $tool . '?embed=1' ),
			esc_attr( $tools[ $tool ] ),
			$height
		);
		return self::wrap( 'embed', $html, 'tools', $wrapper );
	}

	/**
	 * Block render callbacks.
	 *
	 * @param array $attrs Block attributes.
	 * @return string
	 */
	public static function block_llm_prices( $attrs ) {
		return self::render_llm_prices(
			array(
				'provider' => isset( $attrs['provider'] ) ? $attrs['provider'] : '',
				'limit'    => isset( $attrs['limit'] ) ? $attrs['limit'] : 50,
				'search'   => ! isset( $attrs['search'] ) || $attrs['search'] ? 'yes' : 'no',
			),
			self::block_attrs( 'prices' )
		);
	}

	/**
	 * Calculator block.
	 *
	 * @param array $attrs Block attributes.
	 * @return string
	 */
	public static function block_llm_calculator( $attrs ) {
		return self::render_llm_calculator( array( 'model' => isset( $attrs['model'] ) ? $attrs['model'] : '' ), self::block_attrs( 'calculator' ) );
	}

	/**
	 * Restricted-party block.
	 *
	 * @return string
	 */
	public static function block_restricted_party_check() {
		return self::render_restricted_party_check( array(), self::block_attrs( 'rp' ) );
	}

	/**
	 * TFR map block.
	 *
	 * @param array $attrs Block attributes.
	 * @return string
	 */
	public static function block_tfr_map( $attrs ) {
		return self::render_tfr_map( is_array( $attrs ) ? $attrs : array(), self::block_attrs( 'tfr' ) );
	}

	/**
	 * Embed block.
	 *
	 * @param array $attrs Block attributes.
	 * @return string
	 */
	public static function block_embed( $attrs ) {
		return self::render_embed( is_array( $attrs ) ? $attrs : array(), self::block_attrs( 'embed' ) );
	}

	/**
	 * Shortcode callbacks.
	 *
	 * @param array|string $atts Shortcode attributes.
	 * @return string
	 */
	public static function llm_prices( $atts = array() ) {
		return self::render_llm_prices( is_array( $atts ) ? $atts : array() );
	}

	/**
	 * Shortcode callback.
	 *
	 * @param array|string $atts Shortcode attributes.
	 * @return string
	 */
	public static function llm_calculator( $atts = array() ) {
		return self::render_llm_calculator( is_array( $atts ) ? $atts : array() );
	}

	/**
	 * Shortcode callback.
	 *
	 * @param array|string $atts Shortcode attributes.
	 * @return string
	 */
	public static function restricted_party_check( $atts = array() ) {
		return self::render_restricted_party_check( is_array( $atts ) ? $atts : array() );
	}

	/**
	 * Shortcode callback.
	 *
	 * @param array|string $atts Shortcode attributes.
	 * @return string
	 */
	public static function tfr_map( $atts = array() ) {
		return self::render_tfr_map( is_array( $atts ) ? $atts : array() );
	}

	/**
	 * Shortcode callback.
	 *
	 * @param array|string $atts Shortcode attributes.
	 * @return string
	 */
	public static function embed( $atts = array() ) {
		return self::render_embed( is_array( $atts ) ? $atts : array() );
	}
}
