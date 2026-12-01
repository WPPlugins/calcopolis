<?php
/**
 * OAuth 2.0 Authorization Code + PKCE client for Calcopolis.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Calcopolis_OAuth_Client {

	const PKCE_OPTION = 'calcopolis_oauth_pkce';

	/**
	 * Start Connect: create ticket and return authorize_url.
	 *
	 * @return array{ok:bool,authorize_url?:string,error?:string}
	 */
	public static function start_connect() {
		$verifier  = self::generate_code_verifier();
		$challenge = self::code_challenge( $verifier );

		update_option(
			self::PKCE_OPTION,
			array(
				'verifier'   => $verifier,
				'created_at' => time(),
			),
			false
		);

		$return_url = add_query_arg(
			array(
				'page'             => 'calcopolis',
				'calcopolis_oauth' => '1',
			),
			admin_url( 'admin.php' )
		);

		$body = array(
			'client_id'             => CALCOPOLIS_CLIENT_ID,
			'return_url'            => $return_url,
			'site_url'              => home_url( '/' ),
			'site_name'             => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
			'code_challenge'        => $challenge,
			'code_challenge_method' => 'S256',
		);

		$response = wp_remote_post(
			Calcopolis_Hosts::app_base() . '/oauth/ticket',
			array(
				'timeout' => 20,
				'headers' => array( 'Content-Type' => 'application/json' ),
				'body'    => wp_json_encode( $body ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return array( 'ok' => false, 'error' => $response->get_error_message() );
		}

		$code          = wp_remote_retrieve_response_code( $response );
		$data          = json_decode( wp_remote_retrieve_body( $response ), true );
		$authorize_url = ( is_array( $data ) && ! empty( $data['authorize_url'] ) ) ? $data['authorize_url'] : '';
		$allowed_url   = is_string( $authorize_url ) && Calcopolis_Hosts::is_app_url( $authorize_url );
		if ( $code < 200 || $code >= 300 || ! $allowed_url ) {
			$msg = __( 'Could not start Calcopolis connection.', 'calcopolis' );
			if ( ! $authorize_url && is_array( $data ) && ! empty( $data['error_description'] ) ) {
				$msg = $data['error_description'];
			}
			return array( 'ok' => false, 'error' => $msg );
		}

		return array( 'ok' => true, 'authorize_url' => $data['authorize_url'] );
	}

	/**
	 * Exchange authorization code for tokens.
	 *
	 * @param string $code Authorization code.
	 * @return array{ok:bool,error?:string}
	 */
	public static function exchange_code( $code ) {
		$pkce = get_option( self::PKCE_OPTION, array() );
		if ( empty( $pkce['verifier'] ) ) {
			return array( 'ok' => false, 'error' => __( 'Missing PKCE verifier. Please try Connect again.', 'calcopolis' ) );
		}

		$redirect_uri = Calcopolis_Hosts::app_base() . '/oauth/callback/wordpress';
		$body         = array(
			'grant_type'    => 'authorization_code',
			'code'          => $code,
			'redirect_uri'  => $redirect_uri,
			'client_id'     => CALCOPOLIS_CLIENT_ID,
			'code_verifier' => $pkce['verifier'],
		);

		$response = wp_remote_post(
			Calcopolis_Hosts::app_base() . '/oauth/token',
			array(
				'timeout' => 20,
				'headers' => array( 'Content-Type' => 'application/json' ),
				'body'    => wp_json_encode( $body ),
			)
		);

		delete_option( self::PKCE_OPTION );

		if ( is_wp_error( $response ) ) {
			return array( 'ok' => false, 'error' => $response->get_error_message() );
		}

		$code_http = wp_remote_retrieve_response_code( $response );
		$data      = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( $code_http < 200 || $code_http >= 300 || empty( $data['access_token'] ) ) {
			return array( 'ok' => false, 'error' => __( 'Token exchange failed.', 'calcopolis' ) );
		}

		Calcopolis_Connection::store_tokens( $data );
		Calcopolis_Forms_Cache::clear();
		return array( 'ok' => true );
	}

	/**
	 * Refresh access token (rotates refresh token).
	 *
	 * @return bool
	 */
	public static function refresh() {
		$refresh = Calcopolis_Connection::refresh_token();
		if ( ! $refresh ) {
			return false;
		}

		$body = array(
			'grant_type'    => 'refresh_token',
			'refresh_token' => $refresh,
			'client_id'     => CALCOPOLIS_CLIENT_ID,
		);

		$response = wp_remote_post(
			Calcopolis_Hosts::app_base() . '/oauth/token',
			array(
				'timeout' => 20,
				'headers' => array( 'Content-Type' => 'application/json' ),
				'body'    => wp_json_encode( $body ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return false;
		}

		$code = wp_remote_retrieve_response_code( $response );
		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( $code < 200 || $code >= 300 || empty( $data['access_token'] ) ) {
			return false;
		}

		Calcopolis_Connection::store_tokens( $data );
		return true;
	}

	/**
	 * Disconnect: revoke remotely and clear local secrets.
	 */
	public static function disconnect() {
		$token = Calcopolis_Connection::refresh_token();
		if ( ! $token ) {
			$token = Calcopolis_Connection::access_token();
		}
		if ( $token ) {
			wp_remote_post(
				Calcopolis_Hosts::app_base() . '/oauth/revoke',
				array(
					'timeout' => 15,
					'headers' => array( 'Content-Type' => 'application/json' ),
					'body'    => wp_json_encode(
						array(
							'token'           => $token,
							'token_type_hint' => 'refresh_token',
							'client_id'       => CALCOPOLIS_CLIENT_ID,
						)
					),
				)
			);
		}
		Calcopolis_Connection::clear();
		delete_option( self::PKCE_OPTION );
		Calcopolis_Forms_Cache::clear();
	}

	/**
	 * @return string
	 */
	private static function generate_code_verifier() {
		return rtrim( strtr( base64_encode( random_bytes( 64 ) ), '+/', '-_' ), '=' );
	}

	/**
	 * @param string $verifier PKCE verifier.
	 * @return string
	 */
	private static function code_challenge( $verifier ) {
		$hash = hash( 'sha256', $verifier, true );
		return rtrim( strtr( base64_encode( $hash ), '+/', '-_' ), '=' );
	}
}
