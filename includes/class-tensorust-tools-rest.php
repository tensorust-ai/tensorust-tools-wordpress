<?php
/**
 * Read-only REST routes the front-end widgets call. They proxy public data through WordPress so
 * visitors' browsers never contact a third party directly and saved API keys stay on the server.
 *
 * @package Tensorust_Tools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * REST routes under /wp-json/tensorust-tools/v1/.
 */
class Tensorust_Tools_REST {

	const NS = 'tensorust-tools/v1';

	/**
	 * Hook into WordPress.
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}

	/**
	 * Register routes. All are public, read-only lookups of public data.
	 */
	public static function routes() {
		register_rest_route(
			self::NS,
			'/prices',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'prices' ),
				'permission_callback' => '__return_true',
			)
		);
		register_rest_route(
			self::NS,
			'/rp-check',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'rp_check' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'name' => array(
						'type'              => 'string',
						'required'          => true,
						'sanitize_callback' => 'sanitize_text_field',
						'validate_callback' => array( __CLASS__, 'validate_name' ),
					),
				),
			)
		);
		register_rest_route(
			self::NS,
			'/tfr',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'tfr' ),
				'permission_callback' => '__return_true',
			)
		);
		register_rest_route(
			self::NS,
			'/tfr-check',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'tfr_check' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'lat' => array(
						'type'     => 'number',
						'required' => true,
						'minimum'  => -90,
						'maximum'  => 90,
					),
					'lon' => array(
						'type'     => 'number',
						'required' => true,
						'minimum'  => -180,
						'maximum'  => 180,
					),
				),
			)
		);
	}

	/**
	 * Validate a name query.
	 *
	 * @param mixed $value Value.
	 * @return bool
	 */
	public static function validate_name( $value ) {
		if ( ! is_string( $value ) ) {
			return false;
		}
		$len = function_exists( 'mb_strlen' ) ? mb_strlen( trim( $value ) ) : strlen( trim( $value ) );
		return $len >= 2 && $len <= 200;
	}

	/**
	 * Simple per-visitor rate limit for lookups that call the data service.
	 *
	 * @param string $bucket Bucket name.
	 * @param int    $limit  Requests allowed per 10 minutes.
	 * @return bool True when the request may proceed.
	 */
	private static function allow( $bucket, $limit ) {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		// Only a short-lived hash is kept, never the address itself.
		$key   = 'tensorust_tools_rl_' . $bucket . '_' . md5( wp_salt( 'nonce' ) . $ip );
		$count = (int) get_transient( $key );
		if ( $count >= $limit ) {
			return false;
		}
		set_transient( $key, $count + 1, 10 * MINUTE_IN_SECONDS );
		return true;
	}

	/**
	 * Turn a WP_Error into a REST error.
	 *
	 * @param WP_Error $error Error.
	 * @return WP_Error
	 */
	private static function fail( $error ) {
		return new WP_Error( $error->get_error_code(), $error->get_error_message(), array( 'status' => 502 ) );
	}

	/**
	 * Too many requests error.
	 *
	 * @return WP_Error
	 */
	private static function too_many() {
		return new WP_Error( 'tensorust_tools_rate', __( 'Too many lookups. Please wait a few minutes.', 'tensorust-tools' ), array( 'status' => 429 ) );
	}

	/**
	 * GET /prices: compact rows for the cost calculator.
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	public static function prices() {
		$data = Tensorust_Tools_API::llm_prices();
		if ( is_wp_error( $data ) ) {
			return self::fail( $data );
		}
		$rows = array();
		foreach ( $data['rows'] as $r ) {
			if ( null === $r['input'] || null === $r['output'] ) {
				continue;
			}
			$rows[] = array( $r['model'], $r['provider'], $r['name'], $r['input'], $r['output'], $r['cache_read'] );
		}
		$response = rest_ensure_response(
			array(
				'as_of' => $data['as_of'],
				'unit'  => 'USD per 1M tokens',
				'rows'  => $rows,
			)
		);
		$response->header( 'Cache-Control', 'public, max-age=600' );
		return $response;
	}

	/**
	 * GET /rp-check?name=
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function rp_check( $request ) {
		if ( ! self::allow( 'rp', 30 ) ) {
			return self::too_many();
		}
		$name = trim( (string) $request['name'] );
		if ( ! self::validate_name( $name ) ) {
			return new WP_Error( 'rest_invalid_param', __( 'Enter a name of at least 2 characters.', 'tensorust-tools' ), array( 'status' => 400 ) );
		}
		$data = Tensorust_Tools_API::restricted_party_check( $name );
		if ( is_wp_error( $data ) ) {
			return self::fail( $data );
		}
		return rest_ensure_response( $data );
	}

	/**
	 * GET /tfr: current TFRs as GeoJSON.
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	public static function tfr() {
		$data = Tensorust_Tools_API::tfr_all();
		if ( is_wp_error( $data ) ) {
			return self::fail( $data );
		}
		$response = rest_ensure_response( $data );
		$response->header( 'Cache-Control', 'public, max-age=300' );
		return $response;
	}

	/**
	 * GET /tfr-check?lat=&lon=
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function tfr_check( $request ) {
		if ( ! self::allow( 'tfr', 60 ) ) {
			return self::too_many();
		}
		$data = Tensorust_Tools_API::tfr_point( (float) $request['lat'], (float) $request['lon'] );
		if ( is_wp_error( $data ) ) {
			return self::fail( $data );
		}
		return rest_ensure_response( $data );
	}
}
