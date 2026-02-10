<?php
/**
 * Uninstall file for AI Paragraph Improver
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

// Cleanup code below
    delete_option( 'aipi_settings' );
