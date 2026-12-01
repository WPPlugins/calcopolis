<?php
/**
 * Shared embed HTML/JS builder — parity with frontend buildEmbedCode.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Calcopolis_Embed_Renderer {

	/**
	 * @param array $args {
	 *   @type string     $id         hashcode or company_id/hashcode
	 *   @type string     $anchor     CSS selector
	 *   @type string     $position   before|after
	 *   @type string|bool $animation yes/no (default yes)
	 *   @type string|bool $lazy      yes/no (default no)
	 *   @type array|null $defaults   Variable defaults for Calcopolis.config
	 *   @type string|null $advanced_json JSON object string (overrides structured defaults)
	 * }
	 * @return string
	 */
	public static function render( $args ) {
		$args = is_array( $args ) ? $args : array();

		$id_raw = isset( $args['id'] ) ? trim( (string) $args['id'] ) : '';
		$parsed = self::parse_id( $id_raw );
		if ( is_wp_error( $parsed ) ) {
			return self::error_comment( $parsed->get_error_message() );
		}

		$company_id = $parsed['company_id'];
		$hashcode   = $parsed['hashcode'];

		$defaults = null;
		if ( ! empty( $args['advanced_json'] ) && is_string( $args['advanced_json'] ) && trim( $args['advanced_json'] ) !== '' ) {
			$decoded = json_decode( trim( $args['advanced_json'] ), true );
			if ( ! is_array( $decoded ) || array_keys( $decoded ) === range( 0, count( $decoded ) - 1 ) ) {
				return self::error_comment( 'invalid advanced JSON; expected a JSON object' );
			}
			$defaults = $decoded;
		} elseif ( ! empty( $args['defaults'] ) && is_array( $args['defaults'] ) ) {
			$defaults = $args['defaults'];
		}

		$anchor   = isset( $args['anchor'] ) ? self::sanitize_anchor( (string) $args['anchor'] ) : '';
		$position = isset( $args['position'] ) ? strtolower( trim( (string) $args['position'] ) ) : '';
		if ( $position !== '' && ! in_array( $position, array( 'before', 'after' ), true ) ) {
			$position = '';
		}

		$animation = self::to_bool( isset( $args['animation'] ) ? $args['animation'] : 'yes', true );
		$lazy      = self::to_bool( isset( $args['lazy'] ) ? $args['lazy'] : 'no', false );

		$cdn_base   = Calcopolis_Hosts::cdn_base();
		$script_url = $cdn_base . '/form/' . rawurlencode( (string) $company_id ) . '/' . rawurlencode( $hashcode ) . '.js';

		$query = '';
		if ( $anchor !== '' && $position !== '' && $position !== 'inline' ) {
			$query = '?anchor=' . rawurlencode( $anchor ) . '&position=' . rawurlencode( $position );
		}
		$full_src = $script_url . $query;

		$config_js = '';
		if ( is_array( $defaults ) ) {
			$config_json = wp_json_encode( array( 'defaults' => $defaults ) );
			$config_js   = 'window.Calcopolis=window.Calcopolis||{};'
				. 'window.Calcopolis.config=window.Calcopolis.config||{};'
				. 'window.Calcopolis.config[' . wp_json_encode( $hashcode ) . ']=' . $config_json . ';';
		}

		self::enqueue( $hashcode, $full_src, $animation, $lazy, $config_js );

		$parts = array();
		$hid   = esc_attr( $hashcode );

		if ( $animation ) {
			$parts[] = '<div id="cp-loading-' . $hid . '" class="cp-loading">'
				. '<div class="cp-loading__spinner" aria-hidden="true"></div>'
				. esc_html__( 'Loading form', 'calcopolis' )
				. '</div>';
		}

		// The bundle mounts on #form-{hashcode}. This div is that element.
		// The CDN file is enqueued separately and must not reuse this id.
		if ( $lazy ) {
			$parts[] = '<div id="form-' . $hid . '" data-cp-lazy="1" data-cp-hash="' . $hid . '" data-cp-src="' . esc_url( $full_src ) . '"></div>';
		} else {
			$parts[] = '<div id="form-' . $hid . '"></div>';
		}

		return implode( "\n", $parts );
	}

	/**
	 * Load embed CSS and the Calcopolis script through the WordPress APIs.
	 *
	 * @param string $hashcode Form hashcode.
	 * @param string $full_src CDN script URL (with optional query).
	 * @param bool   $animation Whether to show loading spinner.
	 * @param bool   $lazy Whether to lazy-load the CDN script.
	 * @param string $config_js Inline config JS (empty if none).
	 */
	private static function enqueue( $hashcode, $full_src, $animation, $lazy, $config_js ) {
		if ( $animation ) {
			wp_enqueue_style(
				'calcopolis-embed',
				CALCOPOLIS_PLUGIN_URL . 'assets/embed.css',
				array(),
				CALCOPOLIS_VERSION
			);
		}

		$safe_handle = preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $hashcode );
		$form_handle = 'calcopolis-form-' . $safe_handle;

		if ( $lazy ) {
			wp_enqueue_script(
				'calcopolis-embed-lazy',
				CALCOPOLIS_PLUGIN_URL . 'assets/embed-lazy.js',
				array(),
				CALCOPOLIS_VERSION,
				true
			);
			if ( $config_js !== '' ) {
				wp_add_inline_script( 'calcopolis-embed-lazy', $config_js, 'before' );
			}
			return;
		}

		wp_register_script(
			$form_handle,
			$full_src,
			array(),
			CALCOPOLIS_VERSION,
			array(
				'strategy'  => 'async',
				'in_footer' => true,
			)
		);
		wp_enqueue_script( $form_handle );

		if ( $config_js !== '' ) {
			wp_add_inline_script( $form_handle, $config_js, 'before' );
		}
	}

	/**
	 * @param string $id Shortcode/block id.
	 * @return array{company_id:int,hashcode:string}|WP_Error
	 */
	public static function parse_id( $id ) {
		$id = trim( (string) $id );
		if ( $id === '' ) {
			return new WP_Error( 'missing_id', 'missing id attribute' );
		}
		if ( preg_match( '/^(\d+)\/([A-Za-z0-9]+)$/', $id, $m ) ) {
			return array(
				'company_id' => (int) $m[1],
				'hashcode'   => $m[2],
			);
		}
		if ( preg_match( '/^([A-Za-z0-9]+)$/', $id, $m ) ) {
			$company_id = Calcopolis_Connection::company_id();
			if ( ! $company_id ) {
				return new WP_Error(
					'missing_company',
					'missing company_id for bare hashcode; use id="company_id/hashcode" for shared forms'
				);
			}
			return array(
				'company_id' => (int) $company_id,
				'hashcode'   => $m[1],
			);
		}
		return new WP_Error( 'invalid_id', 'invalid id format; expected hashcode or company_id/hashcode' );
	}

	/**
	 * @param string $anchor CSS selector candidate.
	 * @return string
	 */
	public static function sanitize_anchor( $anchor ) {
		$anchor = trim( $anchor );
		if ( $anchor === '' ) {
			return '';
		}
		if ( preg_match( '/[<>"\']/', $anchor ) || stripos( $anchor, 'javascript:' ) !== false ) {
			return '';
		}
		// Reasonable length for a CSS selector
		if ( strlen( $anchor ) > 200 ) {
			return '';
		}
		return $anchor;
	}

	/**
	 * @param mixed $value Input.
	 * @param bool  $default Default.
	 * @return bool
	 */
	public static function to_bool( $value, $default ) {
		if ( is_bool( $value ) ) {
			return $value;
		}
		$v = strtolower( trim( (string) $value ) );
		if ( in_array( $v, array( '1', 'true', 'yes', 'on' ), true ) ) {
			return true;
		}
		if ( in_array( $v, array( '0', 'false', 'no', 'off' ), true ) ) {
			return false;
		}
		return (bool) $default;
	}

	/**
	 * @param string $message Safe diagnostic message.
	 * @return string
	 */
	private static function error_comment( $message ) {
		$safe = preg_replace( '/[^\x20-\x7E]/', '', (string) $message );
		return '<!-- calcopolis embed error: ' . esc_html( $safe ) . ' -->';
	}

	/**
	 * Build shortcode string from attributes (for Copy shortcode UI).
	 *
	 * @param array $args Attributes.
	 * @return string
	 */
	public static function build_shortcode( $args ) {
		$id = isset( $args['id'] ) ? (string) $args['id'] : '';
		$parts = array( 'id="' . esc_attr( $id ) . '"' );
		if ( ! empty( $args['anchor'] ) ) {
			$parts[] = 'anchor="' . esc_attr( $args['anchor'] ) . '"';
		}
		if ( ! empty( $args['position'] ) ) {
			$parts[] = 'position="' . esc_attr( $args['position'] ) . '"';
		}
		if ( isset( $args['animation'] ) && ! self::to_bool( $args['animation'], true ) ) {
			$parts[] = 'animation="no"';
		}
		if ( ! empty( $args['lazy'] ) && self::to_bool( $args['lazy'], false ) ) {
			$parts[] = 'lazy="yes"';
		}
		return '[calcopolis ' . implode( ' ', $parts ) . ']';
	}
}
