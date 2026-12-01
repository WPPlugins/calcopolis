<?php
/**
 * Plugin Name:       Calcopolis - Calculator & Form Builder
 * Description:       Connect your Calcopolis account and embed calculators/forms on your WordPress site.
 * Version:           1.0.1
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            Calcopolis
 * Author URI:        https://calcopolis.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       calcopolis
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CALCOPOLIS_VERSION', '1.0.1' );
define( 'CALCOPOLIS_PLUGIN_FILE', __FILE__ );
define( 'CALCOPOLIS_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'CALCOPOLIS_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'CALCOPOLIS_CLIENT_ID', 'calcopolis_wordpress' );

require_once CALCOPOLIS_PLUGIN_DIR . 'includes/class-hosts.php';
require_once CALCOPOLIS_PLUGIN_DIR . 'includes/class-connection.php';
require_once CALCOPOLIS_PLUGIN_DIR . 'includes/class-oauth-client.php';
require_once CALCOPOLIS_PLUGIN_DIR . 'includes/class-api-client.php';
require_once CALCOPOLIS_PLUGIN_DIR . 'includes/class-forms-cache.php';
require_once CALCOPOLIS_PLUGIN_DIR . 'includes/class-embed-renderer.php';
require_once CALCOPOLIS_PLUGIN_DIR . 'includes/class-shortcode.php';
require_once CALCOPOLIS_PLUGIN_DIR . 'includes/class-admin.php';
require_once CALCOPOLIS_PLUGIN_DIR . 'includes/class-block.php';
require_once CALCOPOLIS_PLUGIN_DIR . 'includes/class-elementor.php';
require_once CALCOPOLIS_PLUGIN_DIR . 'includes/class-calcopolis-plugin.php';

/**
 * Shared public embed renderer (shortcode / block / Elementor).
 *
 * @param array $args Embed arguments.
 * @return string
 */
function calcopolis_render_embed( $args ) {
	return Calcopolis_Embed_Renderer::render( $args );
}

function calcopolis() {
	return Calcopolis_Plugin::instance();
}

add_action( 'plugins_loaded', array( 'Calcopolis_Plugin', 'instance' ) );
