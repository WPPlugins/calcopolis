<?php
/**
 * Editor script dependencies for the Calcopolis embed block.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'dependencies' => array(
		'wp-blocks',
		'wp-element',
		'wp-block-editor',
		'wp-components',
		'wp-i18n',
	),
	'version'      => defined( 'CALCOPOLIS_VERSION' ) ? CALCOPOLIS_VERSION : '1.0.0',
);
