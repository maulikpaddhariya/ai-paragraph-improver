<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

add_action( 'admin_menu', function () {
    add_options_page(
        __( 'AI Paragraph Improver', 'ai-paragraph-improver' ),
        __( 'AI Paragraph Improver', 'ai-paragraph-improver' ),
        'manage_options',
        'ai-paragraph-improver',
        'aipi_render_settings_page'
    );
});

add_action( 'admin_init', function () {

    register_setting(
        'aipi_settings_group',
        'aipi_settings',
        [
            'sanitize_callback' => 'aipi_sanitize_settings'
        ]
    );

});

add_action( 'admin_notices', function () {

    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    if ( aipi_is_api_key_configured() ) {
        return;
    }

    echo '<div class="notice notice-warning">';
        echo '<p>' . esc_html__( 'Please add your AI API key to enable editor features.', 'ai-paragraph-improver' ) . '</p>';
    echo '</div>';
});


function aipi_sanitize_settings( $input ) {

    $output = [];

    if ( isset( $input['provider'] ) ) {
        $output['provider'] = in_array(
            $input['provider'],
            ['openai', 'gemini'],
            true
        ) ? $input['provider'] : 'openai';
    }

    if ( isset( $input['api_key'] ) ) {
        $output['api_key'] = sanitize_text_field( $input['api_key'] );
    }

    return $output;
}

function aipi_render_settings_page() {

    $settings = get_option( 'aipi_settings', [] );
    $provider = $settings['provider'] ?? 'openai';
    
    ?>

    <div class="wrap aipi-wrap">
        <h1><?php esc_html_e( 'AI Paragraph Improver', 'ai-paragraph-improver' ); ?></h1>
        <?php if ( ! empty( $settings['api_key'] ) ) : ?>
            <p style="color:green;">
                ✔ <?php esc_html_e( 'API key is saved.', 'ai-paragraph-improver' ); ?>
            </p>
        <?php else : ?>
            <p style="color:red;">
                ✖ <?php esc_html_e( 'API key not configured.', 'ai-paragraph-improver' ); ?>
            </p>
        <?php endif; ?>

        <form method="post" action="options.php">
            <?php settings_fields( 'aipi_settings_group' ); ?>

            <div class="aipi-card">
                <label><strong><?php esc_html_e( 'AI Provider', 'ai-paragraph-improver' ); ?></strong></label>

                <select name="aipi_settings[provider]">
                    <option value="openai" <?php selected( $provider, 'openai' ); ?>>OpenAI</option>
                    <option value="gemini" <?php selected( $provider, 'gemini' ); ?>>Gemini</option>
                </select>

                <label><strong><?php esc_html_e( 'API Key', 'ai-paragraph-improver' ); ?></strong></label>
                <input type="password"
                       name="aipi_settings[api_key]"
                       value=""
                       placeholder="<?php esc_attr_e( 'Paste your API key here', 'ai-paragraph-improver' ); ?>">

                <p class="description">
                    <?php esc_html_e( 'We do not store or send your API key anywhere except directly to the AI provider.', 'ai-paragraph-improver' ); ?>
                </p>

                <div class="aipi-help">
                    <strong><?php esc_html_e( 'How to get API key:', 'ai-paragraph-improver' ); ?></strong>
                    <ul>
                        <li><?php esc_html_e( 'OpenAI:', 'ai-paragraph-improver' ); ?> <a href="https://platform.openai.com/api-keys" target="_blank"><?php esc_html_e( 'Create API Key', 'ai-paragraph-improver' ); ?></a></li>
                        <li><?php esc_html_e( 'Gemini:', 'ai-paragraph-improver' ); ?> <a href="https://ai.google.dev/" target="_blank"><?php esc_html_e( 'Get Gemini API Key', 'ai-paragraph-improver' ); ?></a></li>
                    </ul>
                </div>
            </div>

            <?php submit_button(); ?>
            <button type="button" class="button" id="aipi-verify-key">
                <?php esc_html_e( 'Verify API Key', 'ai-paragraph-improver' ); ?>
            </button>
            <span id="aipi-verify-result"></span>
        </form>
    </div>
    <?php
}

add_action( 'wp_ajax_aipi_verify_key', 'aipi_verify_key' );

function aipi_verify_key() {

    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( __( 'Unauthorized', 'ai-paragraph-improver' ) );
    }

    check_ajax_referer( 'aipi_verify_nonce' );

    $settings = aipi_get_settings();

    if ( empty( $settings['api_key'] ) ) {
        wp_send_json_error( __( 'API key not configured.', 'ai-paragraph-improver' ) );
    }

    if ( $settings['provider'] === 'openai' ) {

        $response = wp_remote_get(
            'https://api.openai.com/v1/models',
            [
                'headers' => [
                    'Authorization' => 'Bearer ' . $settings['api_key'],
                ],
            ]
        );

    } else {

        $response = wp_remote_get(
            add_query_arg(
                'key',
                rawurlencode( $settings['api_key'] ),
                'https://generativelanguage.googleapis.com/v1beta/models'
            )
        );
    }

    if ( is_wp_error( $response ) ) {
        wp_send_json_error( __( 'Request failed.', 'ai-paragraph-improver' ) );
    }

    $code = wp_remote_retrieve_response_code( $response );

    if ( $code === 200 ) {
        wp_send_json_success( __( 'API key is valid.', 'ai-paragraph-improver' ) );
    }

    wp_send_json_error( __( 'Invalid API key or billing not enabled.', 'ai-paragraph-improver' ) );
}
