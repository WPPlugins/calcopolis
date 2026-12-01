<?php
/**
 * App/API base and CDN base — production defaults, optional wp-config overrides.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Calcopolis_Hosts {

	const DEFAULT_APP_BASE = 'https://calcopolis.com';
	const DEFAULT_CDN_BASE = 'https://cdn.calcopolis.com';

	/**
	 * @return string
	 */
	public static function app_base() {
		$base = self::DEFAULT_APP_BASE;
		if ( defined( 'CALCOPOLIS_APP_BASE' ) && is_string( CALCOPOLIS_APP_BASE ) && CALCOPOLIS_APP_BASE !== '' ) {
			$base = CALCOPOLIS_APP_BASE;
		}
		/**
		 * Filter Calcopolis App/API base URL.
		 *
		 * @param string $base App base URL.
		 */
		$base = apply_filters( 'calcopolis_app_base', $base );
		return untrailingslashit( esc_url_raw( $base ) );
	}

	/**
	 * @return string
	 */
	public static function cdn_base() {
		$base = self::DEFAULT_CDN_BASE;
		if ( defined( 'CALCOPOLIS_CDN_BASE' ) && is_string( CALCOPOLIS_CDN_BASE ) && CALCOPOLIS_CDN_BASE !== '' ) {
			$base = CALCOPOLIS_CDN_BASE;
		}
		/**
		 * Filter Calcopolis CDN base URL.
		 *
		 * @param string $base CDN base URL.
		 */
		$base = apply_filters( 'calcopolis_cdn_base', $base );
		return untrailingslashit( esc_url_raw( $base ) );
	}

	/**
	 * @param string $hashcode Form hashcode.
	 * @return string
	 */
	public static function preview_url( $hashcode ) {
		return self::app_base() . '/preview/v1/form/' . rawurlencode( $hashcode );
	}

	/**
	 * @param string $hashcode Form hashcode.
	 * @return string
	 */
	public static function edit_url( $hashcode ) {
		return self::app_base() . '/app/#/form/' . rawurlencode( $hashcode );
	}

	/**
	 * @return string
	 */
	public static function create_url() {
		return self::app_base() . '/app/#/form/new';
	}

	/**
	 * Whether a URL belongs to the configured Calcopolis app (scheme, host, and port).
	 *
	 * @param string $url Absolute URL.
	 * @return bool
	 */
	public static function is_app_url( $url ) {
		$expected = wp_parse_url( self::app_base() );
		$actual   = wp_parse_url( (string) $url );
		if ( ! is_array( $expected ) || ! is_array( $actual ) ) {
			return false;
		}
		if ( empty( $expected['host'] ) || empty( $actual['host'] ) ) {
			return false;
		}
		if ( isset( $actual['user'] ) || isset( $actual['pass'] ) ) {
			return false;
		}

		$scheme = isset( $actual['scheme'] ) ? strtolower( (string) $actual['scheme'] ) : '';
		if ( ! in_array( $scheme, array( 'http', 'https' ), true ) ) {
			return false;
		}

		$expected_scheme = isset( $expected['scheme'] ) ? strtolower( (string) $expected['scheme'] ) : '';
		if ( $scheme !== $expected_scheme ) {
			return false;
		}
		if ( strtolower( (string) $actual['host'] ) !== strtolower( (string) $expected['host'] ) ) {
			return false;
		}

		$expected_port = isset( $expected['port'] ) ? (int) $expected['port'] : ( 'https' === $expected_scheme ? 443 : 80 );
		$actual_port   = isset( $actual['port'] ) ? (int) $actual['port'] : ( 'https' === $scheme ? 443 : 80 );

		return $expected_port === $actual_port;
	}
}
