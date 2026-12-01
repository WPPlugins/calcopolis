<?php
/**
 * [calcopolis] shortcode.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Calcopolis_Shortcode {

	public static function register() {
		add_shortcode( 'calcopolis', array( __CLASS__, 'render' ) );
	}

	/**
	 * @param array|string $atts Shortcode attributes.
	 * @return string
	 */
	public static function render( $atts ) {
		$atts = shortcode_atts(
			array(
				'id'        => '',
				'anchor'    => '',
				'position'  => '',
				'animation' => 'yes',
				'lazy'      => 'no',
			),
			$atts,
			'calcopolis'
		);

		// Allowlist only — drop unknown keys already via shortcode_atts.
		return Calcopolis_Embed_Renderer::render(
			array(
				'id'        => $atts['id'],
				'anchor'    => $atts['anchor'],
				'position'  => $atts['position'],
				'animation' => $atts['animation'],
				'lazy'      => $atts['lazy'],
			)
		);
	}
}
