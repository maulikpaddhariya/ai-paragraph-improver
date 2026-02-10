<?php
/**
 * Plugin Name: AI Paragraph Improver
 * Description: Improve selected paragraphs using your own OpenAI or Gemini API key.
 * Version: 1.0.0
 * Author: Your Name
 * License: GPL v2 or later
 * Text Domain: ai-paragraph-improver
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'AIPI_PATH', plugin_dir_path( __FILE__ ) );
define( 'AIPI_URL', plugin_dir_url( __FILE__ ) );

/**
 * Load files
 */
require_once AIPI_PATH . 'admin/settings-page.php';
require_once AIPI_PATH . 'api/ai-request.php';

/**
 * Enqueue admin assets
 */
add_action( 'admin_enqueue_scripts', function ( $hook ) {
    if ( $hook === 'settings_page_ai-paragraph-improver' ) {
        wp_enqueue_style(
            'aipi-settings-css',
            AIPI_URL . 'admin/settings-ui.css',
            [],
            '1.0'
        );
        wp_enqueue_script(
            'aipi-settings-js',
            AIPI_URL . 'admin/settings-ui.js',
            [ 'jquery' ],
            '1.0',
            true
        );
        wp_localize_script(
            'aipi-settings-js',
            'aipiVerify',
            [
                'ajaxurl' => admin_url( 'admin-ajax.php' ),
                'nonce'   => wp_create_nonce( 'aipi_verify_nonce' ),
            ]
        );
    }
});


add_action( 'enqueue_block_editor_assets', function () {

    if ( ! aipi_is_api_key_configured() ) {
        return;
    }

    wp_enqueue_script(
        'aipi-gutenberg',
        AIPI_URL . 'editor/gutenberg.js',
        [
            'wp-plugins',
            'wp-edit-post',
            'wp-element',
            'wp-components',
            'wp-data',
            'wp-api-fetch'
        ],
        '1.0',
        true
    );

    wp_localize_script(
        'aipi-gutenberg',
        'aipiData',
        [
            'nonce' => wp_create_nonce( 'wp_rest' ),
        ]
    );
});


/**
 * Register TinyMCE plugin (Classic Editor ONLY)
 */
add_filter( 'mce_external_plugins', function ( $plugins ) {

    // TinyMCE exists ONLY if this filter runs
    if ( ! aipi_is_api_key_configured() ) {
        return $plugins;
    }

    $plugins['aipi_classic'] = AIPI_URL . 'editor/classic.js';
    return $plugins;
});

/**
 * Add TinyMCE button
 */
add_filter( 'mce_buttons', function ( $buttons ) {

    if ( ! aipi_is_api_key_configured() ) {
        return $buttons;
    }

    $buttons[] = 'aipi_improve_paragraph';
    return $buttons;
});


/**
 * Inject Classic Editor config safely
 */
add_action( 'admin_footer', function () {

    if ( ! aipi_is_api_key_configured() ) {
        return;
    }

    if ( ! function_exists( 'get_current_screen' ) ) {
        return;
    }

    $screen = get_current_screen();

    // Only Classic Editor
    if ( ! $screen || $screen->is_block_editor() ) {
        return;
    }
    ?>
    <script>
        window.aipiClassic = {
            restUrl: "<?php echo esc_js( rest_url( 'aipi/v1/improve' ) ); ?>",
            nonce: "<?php echo esc_js( wp_create_nonce( 'wp_rest' ) ); ?>"
        };
    </script>
    <?php
});
