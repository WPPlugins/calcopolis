<?php
/**
 * OAuth connection storage in wp_options (autoload=false).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Calcopolis_Connection {

	const OPTION = 'calcopolis_connection';

	/**
	 * @return array{access_token?:string,refresh_token?:string,expires_at?:int,user_id?:int,company_id?:int,scope?:string,username?:string,company_name?:string}
	 */
	public static function get() {
		$data = get_option( self::OPTION, array() );
		return is_array( $data ) ? $data : array();
	}

	/**
	 * @return bool
	 */
	public static function is_connected() {
		$data = self::get();
		return ! empty( $data['access_token'] ) || ! empty( $data['refresh_token'] );
	}

	/**
	 * @return int|null
	 */
	public static function company_id() {
		$data = self::get();
		return isset( $data['company_id'] ) ? (int) $data['company_id'] : null;
	}

	/**
	 * @return string
	 */
	public static function username() {
		$data = self::get();
		return isset( $data['username'] ) ? (string) $data['username'] : '';
	}

	/**
	 * @return string
	 */
	public static function company_name() {
		$data = self::get();
		return isset( $data['company_name'] ) ? (string) $data['company_name'] : '';
	}

	/**
	 * Human-readable connection label, e.g. "alice from Acme" or just "alice".
	 *
	 * @return string
	 */
	public static function display_label() {
		$username = self::username();
		$company  = self::company_name();
		if ( $username && $company ) {
			return sprintf(
				/* translators: 1: username 2: company name */
				__( '%1$s from %2$s', 'calcopolis' ),
				$username,
				$company
			);
		}
		if ( $username ) {
			return $username;
		}
		if ( $company ) {
			return $company;
		}
		$cid = self::company_id();
		return $cid ? sprintf( 'company #%d', $cid ) : __( 'Calcopolis', 'calcopolis' );
	}

	/**
	 * @param array $token_response Token endpoint payload.
	 */
	public static function store_tokens( array $token_response ) {
		$existing   = self::get();
		$expires_in = isset( $token_response['expires_in'] ) ? (int) $token_response['expires_in'] : 3600;
		$data       = array(
			'access_token'  => isset( $token_response['access_token'] ) ? (string) $token_response['access_token'] : '',
			'refresh_token' => isset( $token_response['refresh_token'] ) ? (string) $token_response['refresh_token'] : '',
			'expires_at'    => time() + max( 60, $expires_in ) - 30,
			'user_id'       => isset( $token_response['user_id'] ) ? (int) $token_response['user_id'] : 0,
			'company_id'    => isset( $token_response['company_id'] ) ? (int) $token_response['company_id'] : 0,
			'scope'         => isset( $token_response['scope'] ) ? (string) $token_response['scope'] : '',
			'username'      => isset( $token_response['username'] )
				? (string) $token_response['username']
				: ( isset( $existing['username'] ) ? (string) $existing['username'] : '' ),
			'company_name'  => isset( $token_response['company_name'] )
				? (string) $token_response['company_name']
				: ( isset( $existing['company_name'] ) ? (string) $existing['company_name'] : '' ),
		);
		update_option( self::OPTION, $data, false );
	}

	/**
	 * Fetch and cache username / company name via REST when missing (older connections).
	 */
	public static function ensure_profile() {
		if ( ! self::is_connected() ) {
			return;
		}
		$data = self::get();
		if ( ! empty( $data['username'] ) ) {
			return;
		}
		$user_id    = isset( $data['user_id'] ) ? (int) $data['user_id'] : 0;
		$company_id = isset( $data['company_id'] ) ? (int) $data['company_id'] : 0;
		if ( $user_id ) {
			$account = Calcopolis_Api_Client::get( '/api/account/' . $user_id . '/' );
			if ( ! empty( $account['ok'] ) && is_array( $account['data'] ) ) {
				$data['username'] = isset( $account['data']['username'] )
					? (string) $account['data']['username']
					: ( isset( $account['data']['email'] ) ? (string) $account['data']['email'] : '' );
			}
		}
		if ( $company_id ) {
			$company = Calcopolis_Api_Client::get( '/api/company/' . $company_id . '/' );
			if ( ! empty( $company['ok'] ) && is_array( $company['data'] ) && ! empty( $company['data']['name'] ) ) {
				$data['company_name'] = (string) $company['data']['name'];
			}
		}
		update_option( self::OPTION, $data, false );
	}

	/**
	 * Clear connection secrets.
	 */
	public static function clear() {
		delete_option( self::OPTION );
	}

	/**
	 * @return string
	 */
	public static function access_token() {
		$data = self::get();
		return isset( $data['access_token'] ) ? (string) $data['access_token'] : '';
	}

	/**
	 * @return string
	 */
	public static function refresh_token() {
		$data = self::get();
		return isset( $data['refresh_token'] ) ? (string) $data['refresh_token'] : '';
	}

	/**
	 * @return bool
	 */
	public static function access_expired() {
		$data = self::get();
		if ( empty( $data['expires_at'] ) ) {
			return true;
		}
		return time() >= (int) $data['expires_at'];
	}
}
