<?php
/**
 * Removes everything the plugin stored when it is deleted.
 *
 * @package Sajtassistent
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'sajta_settings' );
delete_option( 'sajta_scan' );
delete_option( 'sajta_last_score' );
delete_option( 'sajta_lockouts' );
