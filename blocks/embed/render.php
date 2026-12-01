<?php
/**
 * Dynamic block front-end render.
 *
 * @var array    $attributes Block attributes.
 * @var string   $content    Block content (unused).
 * @var WP_Block $block      Block instance.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$calcopolis_args = array(
	'id'            => isset( $attributes['id'] ) ? $attributes['id'] : '',
	'anchor'        => isset( $attributes['anchor'] ) ? $attributes['anchor'] : '',
	'position'      => isset( $attributes['position'] ) ? $attributes['position'] : '',
	'animation'     => isset( $attributes['animation'] ) ? $attributes['animation'] : true,
	'lazy'          => isset( $attributes['lazy'] ) ? $attributes['lazy'] : false,
	'defaults'      => isset( $attributes['defaults'] ) && is_array( $attributes['defaults'] ) ? $attributes['defaults'] : array(),
	'advanced_json' => isset( $attributes['advancedJson'] ) ? $attributes['advancedJson'] : '',
);

echo calcopolis_render_embed( $calcopolis_args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- renderer escapes.
