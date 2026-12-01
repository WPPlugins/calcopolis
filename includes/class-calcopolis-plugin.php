<?php
/**
 * Plugin bootstrap.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Calcopolis_Plugin {

	/** @var self|null */
	private static $instance = null;

	/**
	 * @return self
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		Calcopolis_Shortcode::register();
		Calcopolis_Admin::register();
		Calcopolis_Block::register();
		Calcopolis_Elementor::register();
	}
}
