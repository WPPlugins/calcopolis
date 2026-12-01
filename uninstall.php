<?php
/**
 * Uninstall Calcopolis — remove options and transients (no leftover credentials).
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'calcopolis_connection' );
delete_option( 'calcopolis_app_base' );
delete_option( 'calcopolis_cdn_base' );
delete_option( 'calcopolis_oauth_pkce' );

delete_transient( 'calcopolis_forms_cache' );

if ( is_multisite() ) {
	$calcopolis_sites = get_sites( array( 'fields' => 'ids' ) );
	foreach ( $calcopolis_sites as $calcopolis_site_id ) {
		switch_to_blog( (int) $calcopolis_site_id );
		delete_option( 'calcopolis_connection' );
		delete_option( 'calcopolis_app_base' );
		delete_option( 'calcopolis_cdn_base' );
		delete_option( 'calcopolis_oauth_pkce' );
		delete_transient( 'calcopolis_forms_cache' );
		restore_current_blog();
	}
}
