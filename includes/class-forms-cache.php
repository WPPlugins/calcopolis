<?php
/**
 * Combined forms list + 30-day stats cache (15 minutes).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Calcopolis_Forms_Cache {

	const TRANSIENT = 'calcopolis_forms_cache';
	const TTL       = 900; // 15 minutes

	/**
	 * @param bool $force_refresh Bypass cache.
	 * @return array{ok:bool,forms?:array,truncated?:bool,error?:string}
	 */
	public static function get_forms( $force_refresh = false ) {
		if ( ! $force_refresh ) {
			$cached = get_transient( self::TRANSIENT );
			if ( is_array( $cached ) && isset( $cached['forms'] ) ) {
				return array(
					'ok'        => true,
					'forms'     => $cached['forms'],
					'truncated' => ! empty( $cached['truncated'] ),
					'from_cache'=> true,
				);
			}
		}

		$list = Calcopolis_Api_Client::get( '/api/forms/', array( 'page_size' => 100 ) );
		if ( ! $list['ok'] ) {
			return array(
				'ok'    => false,
				'error' => isset( $list['error'] ) ? $list['error'] : 'api_error',
				'status'=> isset( $list['status'] ) ? $list['status'] : 0,
			);
		}

		$payload = $list['data'];
		$forms   = array();
		if ( is_array( $payload ) ) {
			if ( isset( $payload['results'] ) && is_array( $payload['results'] ) ) {
				$forms = $payload['results'];
			} elseif ( array_keys( $payload ) === range( 0, count( $payload ) - 1 ) ) {
				$forms = $payload;
			}
		}

		$truncated = false;
		if ( isset( $payload['count'] ) && (int) $payload['count'] > 100 ) {
			$truncated = true;
		} elseif ( count( $forms ) >= 100 ) {
			$truncated = true;
		}

		$end   = gmdate( 'Y-m-d' );
		$start = gmdate( 'Y-m-d', strtotime( '-30 days' ) );
		$hashcodes = array();
		foreach ( $forms as $form ) {
			if ( ! empty( $form['hashcode'] ) ) {
				$hashcodes[] = $form['hashcode'];
			}
		}

		$stats_map = array();
		if ( $hashcodes ) {
			$stats = Calcopolis_Api_Client::get(
				'/api/forms/stats/',
				array(
					'forms'      => implode( ',', $hashcodes ),
					'date_start' => $start,
					'date_end'   => $end,
				)
			);
			if ( $stats['ok'] && is_array( $stats['data'] ) ) {
				foreach ( $stats['data'] as $row ) {
					if ( ! empty( $row['hashcode'] ) ) {
						$stats_map[ $row['hashcode'] ] = $row;
					}
				}
			}
		}

		$merged = array();
		foreach ( $forms as $form ) {
			$hc = isset( $form['hashcode'] ) ? $form['hashcode'] : '';
			$s  = isset( $stats_map[ $hc ] ) ? $stats_map[ $hc ] : array();
			$form['total_views']  = isset( $s['total_views'] ) ? (int) $s['total_views'] : 0;
			$form['total_emails'] = isset( $s['total_emails'] ) ? (int) $s['total_emails'] : 0;
			$form['total_leads']  = isset( $s['total_leads'] ) ? (int) $s['total_leads'] : 0;
			$form['total_goals']  = isset( $s['total_goals'] ) ? (int) $s['total_goals'] : 0;
			$merged[]             = $form;
		}

		set_transient(
			self::TRANSIENT,
			array(
				'forms'     => $merged,
				'truncated' => $truncated,
				'fetched_at'=> time(),
			),
			self::TTL
		);

		return array(
			'ok'        => true,
			'forms'     => $merged,
			'truncated' => $truncated,
			'from_cache'=> false,
		);
	}

	/**
	 * Clear list/stats cache.
	 */
	public static function clear() {
		delete_transient( self::TRANSIENT );
	}

	/**
	 * @param string $hashcode Form hashcode.
	 * @return array{ok:bool,data?:array,error?:string}
	 */
	public static function get_variables( $hashcode ) {
		$result = Calcopolis_Api_Client::get( '/api/forms/' . rawurlencode( $hashcode ) . '/variables/' );
		if ( ! $result['ok'] ) {
			return array(
				'ok'    => false,
				'error' => isset( $result['error'] ) ? $result['error'] : 'api_error',
				'status'=> isset( $result['status'] ) ? $result['status'] : 0,
			);
		}
		return array( 'ok' => true, 'data' => $result['data'] );
	}
}
