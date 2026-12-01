<?php
/**
 * Bearer REST client with automatic token refresh.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Calcopolis_Api_Client {

	/**
	 * @param string $path API path starting with /api/...
	 * @param array  $query Query args.
	 * @param bool   $did_refresh Internal: already attempted refresh.
	 * @return array{ok:bool,status:int,data:mixed,error?:string}
	 */
	public static function get( $path, $query = array(), $did_refresh = false ) {
		$token = self::ensure_access_token();
		if ( ! $token ) {
			return array(
				'ok'     => false,
				'status' => 401,
				'data'   => null,
				'error'  => 'reconnect',
			);
		}

		$url = Calcopolis_Hosts::app_base() . $path;
		if ( $query ) {
			$url = add_query_arg( $query, $url );
		}

		$response = wp_remote_get(
			$url,
			array(
				'timeout' => 20,
				'headers' => array(
					'Authorization' => 'Bearer ' . $token,
					'Accept'        => 'application/json',
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return array(
				'ok'     => false,
				'status' => 0,
				'data'   => null,
				'error'  => $response->get_error_message(),
			);
		}

		$status = (int) wp_remote_retrieve_response_code( $response );
		$body   = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( 401 === $status && ! $did_refresh ) {
			if ( Calcopolis_OAuth_Client::refresh() ) {
				return self::get( $path, $query, true );
			}
			return array(
				'ok'     => false,
				'status' => 401,
				'data'   => null,
				'error'  => 'reconnect',
			);
		}

		if ( 401 === $status ) {
			return array(
				'ok'     => false,
				'status' => 401,
				'data'   => null,
				'error'  => 'reconnect',
			);
		}

		return array(
			'ok'     => $status >= 200 && $status < 300,
			'status' => $status,
			'data'   => $body,
		);
	}

	/**
	 * @return string|null
	 */
	private static function ensure_access_token() {
		if ( ! Calcopolis_Connection::is_connected() ) {
			return null;
		}
		if ( Calcopolis_Connection::access_expired() ) {
			if ( ! Calcopolis_OAuth_Client::refresh() ) {
				return null;
			}
		}
		$token = Calcopolis_Connection::access_token();
		return $token !== '' ? $token : null;
	}
}
