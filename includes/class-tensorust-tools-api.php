<?php
/**
 * Server-side calls to Tensorust endpoints, with transient caching.
 *
 * @package Tensorust_Tools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Fetches and normalizes data. Every request is made by WordPress, so API keys never reach the browser.
 */
class Tensorust_Tools_API {

	const PRICES_FREE_URL = 'https://prices.tensorust.com/export/litellm.json';
	const PRICES_PRO_URL  = 'https://prices.tensorust.com/v1/prices';
	const RP_FREE_URL     = 'https://tools.tensorust.com/api/rp-check';
	const RP_PAID_URL     = 'https://feed.tensorust.com/v1/screen';
	const TFR_URL         = 'https://tools.tensorust.com/api/tfr';

	/**
	 * Transient keys this plugin writes (other than per-query keys, which expire on their own).
	 *
	 * @var string[]
	 */
	private static $cache_keys = array( 'tensorust_tools_prices_free', 'tensorust_tools_prices_pro', 'tensorust_tools_tfr_all' );

	/**
	 * Delete cached data, e.g. after the keys change.
	 */
	public static function flush_cache() {
		foreach ( self::$cache_keys as $key ) {
			delete_transient( $key );
		}
	}

	/**
	 * GET a JSON document.
	 *
	 * @param string $url     URL.
	 * @param string $api_key Optional bearer key.
	 * @return array|WP_Error Decoded JSON.
	 */
	private static function get_json( $url, $api_key = '' ) {
		$headers = array(
			'Accept' => 'application/json',
		);
		if ( '' !== $api_key ) {
			$headers['Authorization'] = 'Bearer ' . $api_key;
		}
		$response = wp_remote_get(
			$url,
			array(
				'timeout'    => 15,
				'headers'    => $headers,
				'user-agent' => 'Tensorust-Tools-WordPress/' . TENSORUST_TOOLS_VERSION,
			)
		);
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( 401 === $code || 402 === $code || 403 === $code ) {
			return new WP_Error( 'tensorust_tools_key', __( 'The saved API key was not accepted.', 'tensorust-tools' ), array( 'status' => $code ) );
		}
		if ( 429 === $code ) {
			return new WP_Error( 'tensorust_tools_quota', __( 'The monthly limit for this key has been reached.', 'tensorust-tools' ), array( 'status' => $code ) );
		}
		if ( $code < 200 || $code >= 300 ) {
			return new WP_Error( 'tensorust_tools_http', __( 'The data service is not available right now. Please try again later.', 'tensorust-tools' ), array( 'status' => $code ) );
		}
		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $data ) ) {
			return new WP_Error( 'tensorust_tools_json', __( 'The data service returned an unexpected response.', 'tensorust-tools' ) );
		}
		return $data;
	}

	/**
	 * Convert a per-token price to a per-1M-token price.
	 *
	 * @param mixed $value Per-token price.
	 * @return float|null
	 */
	private static function per_million( $value ) {
		return is_numeric( $value ) ? round( (float) $value * 1000000, 6 ) : null;
	}

	/**
	 * Numeric value or null.
	 *
	 * @param mixed $value Value.
	 * @return float|null
	 */
	private static function num( $value ) {
		return is_numeric( $value ) ? (float) $value : null;
	}

	/**
	 * LLM API prices, normalized. Each row: model, provider, name, input, output, cache_read, batch_input, batch_output, checked.
	 * Prices are USD per 1M tokens.
	 *
	 * @return array|WP_Error { rows: array, pro: bool, as_of: string }
	 */
	public static function llm_prices() {
		$key = (string) Tensorust_Tools_Settings::get( 'prices_key' );
		if ( '' !== $key ) {
			$cached = get_transient( 'tensorust_tools_prices_pro' );
			if ( is_array( $cached ) ) {
				return $cached;
			}
			$data = self::get_json( self::PRICES_PRO_URL, $key );
			if ( ! is_wp_error( $data ) && isset( $data['models'] ) && is_array( $data['models'] ) ) {
				$rows = array();
				foreach ( $data['models'] as $m ) {
					if ( ! is_array( $m ) || empty( $m['model'] ) || ( isset( $m['status'] ) && 'listed' !== $m['status'] ) ) {
						continue;
					}
					$rows[] = array(
						'model'        => (string) $m['model'],
						'provider'     => isset( $m['provider'] ) ? (string) $m['provider'] : '',
						'name'         => isset( $m['name'] ) ? (string) $m['name'] : (string) $m['model'],
						'input'        => self::num( isset( $m['input'] ) ? $m['input'] : null ),
						'output'       => self::num( isset( $m['output'] ) ? $m['output'] : null ),
						'cache_read'   => self::num( isset( $m['cache_read'] ) ? $m['cache_read'] : null ),
						'batch_input'  => self::num( isset( $m['batch_input'] ) ? $m['batch_input'] : null ),
						'batch_output' => self::num( isset( $m['batch_output'] ) ? $m['batch_output'] : null ),
						'checked'      => isset( $m['checked'] ) ? (string) $m['checked'] : '',
					);
				}
				$result = array(
					'rows'  => $rows,
					'pro'   => true,
					'as_of' => isset( $data['prices_as_of'] ) ? (string) $data['prices_as_of'] : '',
				);
				set_transient( 'tensorust_tools_prices_pro', $result, HOUR_IN_SECONDS );
				return $result;
			}
			// Fall through to the free table when the key fails, so the page still renders.
		}

		$cached = get_transient( 'tensorust_tools_prices_free' );
		if ( is_array( $cached ) ) {
			return $cached;
		}
		$data = self::get_json( self::PRICES_FREE_URL );
		if ( is_wp_error( $data ) ) {
			return $data;
		}
		$rows  = array();
		$as_of = '';
		foreach ( $data as $model => $m ) {
			if ( 'sample_spec' === $model || ! is_array( $m ) || ( isset( $m['mode'] ) && 'chat' !== $m['mode'] ) ) {
				continue;
			}
			$checked = isset( $m['llm_prices_checked'] ) ? (string) $m['llm_prices_checked'] : '';
			if ( $checked > $as_of ) {
				$as_of = $checked;
			}
			$rows[] = array(
				'model'        => (string) $model,
				'provider'     => isset( $m['litellm_provider'] ) ? (string) $m['litellm_provider'] : '',
				'name'         => (string) $model,
				'input'        => self::per_million( isset( $m['input_cost_per_token'] ) ? $m['input_cost_per_token'] : null ),
				'output'       => self::per_million( isset( $m['output_cost_per_token'] ) ? $m['output_cost_per_token'] : null ),
				'cache_read'   => self::per_million( isset( $m['cache_read_input_token_cost'] ) ? $m['cache_read_input_token_cost'] : null ),
				'batch_input'  => null,
				'batch_output' => null,
				'checked'      => $checked,
			);
		}
		$result = array(
			'rows'  => $rows,
			'pro'   => false,
			'as_of' => $as_of,
		);
		set_transient( 'tensorust_tools_prices_free', $result, 6 * HOUR_IN_SECONDS );
		return $result;
	}

	/**
	 * Restricted-party name check. Uses the full screen when a screening key is saved.
	 *
	 * @param string $name Business or person name.
	 * @return array|WP_Error Normalized result.
	 */
	public static function restricted_party_check( $name ) {
		$key       = (string) Tensorust_Tools_Settings::get( 'screening_key' );
		$cache_key = 'tensorust_tools_rp_' . md5( strtolower( $name ) . '|' . ( '' !== $key ? 'k' : 'f' ) );
		$cached    = get_transient( $cache_key );
		if ( is_array( $cached ) ) {
			return $cached;
		}

		if ( '' !== $key ) {
			$data = self::get_json( add_query_arg( 'name', rawurlencode( $name ), self::RP_PAID_URL ), $key );
			if ( is_wp_error( $data ) ) {
				return $data;
			}
			$result = self::normalize_paid_screen( $name, $data );
		} else {
			$data = self::get_json( add_query_arg( 'name', rawurlencode( $name ), self::RP_FREE_URL ) );
			if ( is_wp_error( $data ) ) {
				return $data;
			}
			$result = self::normalize_free_check( $name, $data );
		}
		set_transient( $cache_key, $result, HOUR_IN_SECONDS );
		return $result;
	}

	/**
	 * Normalize the free name check.
	 *
	 * @param string $name Query.
	 * @param array  $data Response.
	 * @return array
	 */
	private static function normalize_free_check( $name, $data ) {
		$matches = array();
		if ( isset( $data['matches'] ) && is_array( $data['matches'] ) ) {
			foreach ( $data['matches'] as $m ) {
				if ( ! is_array( $m ) ) {
					continue;
				}
				$matches[] = array(
					'name'   => isset( $m['name'] ) ? (string) $m['name'] : '',
					'list'   => isset( $m['list'] ) ? (string) $m['list'] : '',
					'since'  => isset( $m['listed_on'] ) ? (string) $m['listed_on'] : '',
					'source' => isset( $m['source_url'] ) ? esc_url_raw( (string) $m['source_url'] ) : '',
				);
			}
		}
		$result_code = isset( $data['result'] ) ? (string) $data['result'] : '';
		return array(
			'name'          => $name,
			'full'          => false,
			'decision'      => empty( $matches ) ? 'no-match' : ( 'listed-name-match' === $result_code ? 'hit' : 'possible' ),
			'reasons'       => array(),
			'matches'       => $matches,
			'lists_checked' => isset( $data['lists_checked'] ) && is_array( $data['lists_checked'] ) ? array_map( 'strval', $data['lists_checked'] ) : array(),
			'not_checked'   => isset( $data['not_checked'] ) && is_array( $data['not_checked'] ) ? array_map( 'strval', $data['not_checked'] ) : array(),
			'note'          => isset( $data['note'] ) ? (string) $data['note'] : '',
		);
	}

	/**
	 * Normalize the keyed full screen.
	 *
	 * @param string $name Query.
	 * @param array  $data Response.
	 * @return array
	 */
	private static function normalize_paid_screen( $name, $data ) {
		$r = ( isset( $data['results'][0] ) && is_array( $data['results'][0] ) ) ? $data['results'][0] : array();

		$matches = array();
		if ( isset( $r['restricted_list_hits'] ) && is_array( $r['restricted_list_hits'] ) ) {
			foreach ( $r['restricted_list_hits'] as $h ) {
				$lists = array();
				if ( isset( $h['lists'] ) && is_array( $h['lists'] ) ) {
					foreach ( $h['lists'] as $l ) {
						$lists[] = isset( $l['list'] ) ? (string) $l['list'] : '';
					}
				}
				$matches[] = array(
					'name'   => isset( $h['name'] ) ? (string) $h['name'] : '',
					'list'   => implode( ', ', array_filter( $lists ) ),
					'since'  => '',
					'source' => '',
				);
			}
		}
		if ( isset( $r['sanctions_hits'] ) && is_array( $r['sanctions_hits'] ) ) {
			foreach ( $r['sanctions_hits'] as $h ) {
				$matches[] = array(
					'name'   => isset( $h['name'] ) ? (string) $h['name'] : '',
					'list'   => trim( ( isset( $h['list'] ) ? (string) $h['list'] : '' ) . ( ! empty( $h['program'] ) ? ' (' . $h['program'] . ')' : '' ) ),
					'since'  => '',
					'source' => '',
				);
			}
		}
		if ( isset( $r['affiliate_hits'] ) && is_array( $r['affiliate_hits'] ) ) {
			foreach ( $r['affiliate_hits'] as $h ) {
				$matches[] = array(
					'name'   => isset( $h['name'] ) ? (string) $h['name'] : '',
					'list'   => __( 'Owned or controlled by a listed party', 'tensorust-tools' ),
					'since'  => '',
					'source' => '',
				);
			}
		}
		$reasons = isset( $r['reasons'] ) && is_array( $r['reasons'] ) ? array_map( 'strval', $r['reasons'] ) : array();
		if ( isset( $r['rule_flags'] ) && is_array( $r['rule_flags'] ) ) {
			foreach ( $r['rule_flags'] as $f ) {
				if ( ! empty( $f['why'] ) ) {
					$reasons[] = (string) $f['why'];
				}
			}
		}
		$decision = isset( $r['decision'] ) ? (string) $r['decision'] : '';
		return array(
			'name'          => $name,
			'full'          => true,
			'decision'      => in_array( $decision, array( 'hit', 'review', 'clear' ), true ) ? $decision : 'review',
			'reasons'       => $reasons,
			'matches'       => $matches,
			'lists_checked' => array(),
			'not_checked'   => array(),
			'note'          => isset( $r['disclaimer'] ) ? (string) $r['disclaimer'] : '',
		);
	}

	/**
	 * All current TFRs as GeoJSON.
	 *
	 * @return array|WP_Error
	 */
	public static function tfr_all() {
		$cached = get_transient( 'tensorust_tools_tfr_all' );
		if ( is_array( $cached ) ) {
			return $cached;
		}
		$data = self::get_json( self::TFR_URL );
		if ( is_wp_error( $data ) ) {
			return $data;
		}
		if ( ! isset( $data['features'] ) || ! is_array( $data['features'] ) ) {
			return new WP_Error( 'tensorust_tools_json', __( 'The data service returned an unexpected response.', 'tensorust-tools' ) );
		}
		$keep     = array( 'notam_id', 'type', 'description', 'faa_url', 'floor_ft', 'floor_ref', 'ceiling_ft', 'ceiling_ref', 'effective_utc', 'expires_utc', 'active_now' );
		$features = array();
		foreach ( $data['features'] as $f ) {
			if ( ! is_array( $f ) || empty( $f['geometry'] ) ) {
				continue;
			}
			$props = array();
			foreach ( $keep as $k ) {
				$props[ $k ] = isset( $f['properties'][ $k ] ) ? $f['properties'][ $k ] : null;
			}
			$features[] = array(
				'type'       => 'Feature',
				'properties' => $props,
				'geometry'   => $f['geometry'],
			);
		}
		$result = array(
			'type'          => 'FeatureCollection',
			'generated_utc' => isset( $data['generated_utc'] ) ? (string) $data['generated_utc'] : '',
			'features'      => $features,
		);
		set_transient( 'tensorust_tools_tfr_all', $result, 10 * MINUTE_IN_SECONDS );
		return $result;
	}

	/**
	 * TFRs near a point.
	 *
	 * @param float $lat Latitude.
	 * @param float $lon Longitude.
	 * @return array|WP_Error
	 */
	public static function tfr_point( $lat, $lon ) {
		$cache_key = 'tensorust_tools_tfrp_' . md5( round( $lat, 3 ) . '|' . round( $lon, 3 ) );
		$cached    = get_transient( $cache_key );
		if ( is_array( $cached ) ) {
			return $cached;
		}
		$url  = add_query_arg(
			array(
				'lat' => round( $lat, 5 ),
				'lon' => round( $lon, 5 ),
			),
			self::TFR_URL
		);
		$data = self::get_json( $url );
		if ( is_wp_error( $data ) ) {
			return $data;
		}
		$tfrs = array();
		$seen = array();
		if ( isset( $data['tfrs'] ) && is_array( $data['tfrs'] ) ) {
			foreach ( $data['tfrs'] as $t ) {
				$id = isset( $t['notam_id'] ) ? (string) $t['notam_id'] : '';
				if ( isset( $seen[ $id ] ) ) {
					continue;
				}
				$seen[ $id ] = true;
				$tfrs[]      = array(
					'notam_id'    => $id,
					'type'        => isset( $t['type'] ) ? (string) $t['type'] : '',
					'description' => isset( $t['description'] ) ? (string) $t['description'] : '',
					'distance_nm' => isset( $t['distance_nm'] ) ? (float) $t['distance_nm'] : null,
					'inside'      => ! empty( $t['inside'] ),
					'active'      => ! empty( $t['active_now'] ) || ! empty( $t['active'] ),
					'faa_url'     => isset( $t['faa_url'] ) ? esc_url_raw( (string) $t['faa_url'] ) : '',
				);
			}
		}
		$result = array(
			'verdict'   => isset( $data['verdict'] ) ? (string) $data['verdict'] : '',
			'radius_nm' => isset( $data['radius_nm'] ) ? (float) $data['radius_nm'] : null,
			'tfrs'      => $tfrs,
		);
		set_transient( $cache_key, $result, 10 * MINUTE_IN_SECONDS );
		return $result;
	}
}
