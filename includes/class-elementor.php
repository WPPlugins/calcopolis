<?php
/**
 * Elementor Free integration.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Calcopolis_Elementor {

	public static function register() {
		add_action( 'elementor/widgets/register', array( __CLASS__, 'register_widget' ) );
		add_action( 'elementor/editor/after_enqueue_scripts', array( __CLASS__, 'editor_scripts' ) );
	}

	/**
	 * Editor-only script: persist selected form name into a hidden widget setting.
	 */
	public static function editor_scripts() {
		wp_enqueue_script(
			'calcopolis-elementor-editor',
			CALCOPOLIS_PLUGIN_URL . 'assets/elementor-editor.js',
			array( 'jquery', 'elementor-editor' ),
			CALCOPOLIS_VERSION,
			true
		);
	}

	/**
	 * @param \Elementor\Widgets_Manager $widgets_manager Widgets manager.
	 */
	public static function register_widget( $widgets_manager ) {
		require_once CALCOPOLIS_PLUGIN_DIR . 'elementor/widgets/class-form-widget.php';
		$widgets_manager->register( new Calcopolis_Elementor_Form_Widget() );
	}
}
