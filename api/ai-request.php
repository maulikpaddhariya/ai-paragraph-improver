<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function aipi_get_settings() {
    $defaults = [
        'provider' => 'openai',
        'api_key'  => '',
    ];

    $settings = get_option( 'aipi_settings', [] );

    // TEMP DEBUG (remove after testing)
    // error_log( 'AIPI SETTINGS: ' . print_r( $settings, true ) );

    return wp_parse_args( $settings, $defaults );
}

function aipi_is_api_key_configured() {
    $settings = aipi_get_settings();
    return ! empty( $settings['api_key'] );
}


add_action( 'rest_api_init', function () {

    register_rest_route( 'aipi/v1', '/improve', [
        'methods'  => 'POST',
        'callback' => 'aipi_rest_improve',
        'permission_callback' => function () {
            return current_user_can( 'edit_posts' );
        }
    ]);

});

function aipi_rest_improve( WP_REST_Request $request ) {

    $settings = aipi_get_settings();

    if ( empty( $settings['api_key'] ) ) {
        return new WP_REST_Response(
            [
                'error' => __( 'AI API key is not configured. Please add it in settings.', 'ai-paragraph-improver' ),
            ],
            400
        );
    }

    $rate = aipi_rate_limit_check();

    if ( is_wp_error( $rate ) ) {
        return new WP_REST_Response(
            [ 'error' => $rate->get_error_message() ],
            429
        );
    }

    $text = sanitize_textarea_field( $request->get_param( 'text' ) );

    if ( empty( $text ) ) {
        return new WP_Error(
            'aipi_empty_text',
            __( 'No text provided.', 'ai-paragraph-improver' ),
            [ 'status' => 400 ]
        );
    }

    $result = aipi_improve_paragraph( $text );

    if ( is_wp_error( $result ) ) {
        return new WP_REST_Response(
            [ 'error' => $result->get_error_message() ],
            400
        );
    }

    return [
        'result' => $result,
    ];
}

function aipi_call_openai( $prompt ) {

    $settings = aipi_get_settings();

    if ( empty( $settings['api_key'] ) ) {
        return new WP_Error(
            'aipi_no_api_key',
            __( 'OpenAI API key is missing.', 'ai-paragraph-improver' )
        );
    }

    $response = wp_remote_post(
        'https://api.openai.com/v1/chat/completions',
        [
            'timeout' => 30,
            'headers' => [
                'Authorization' => 'Bearer ' . $settings['api_key'],
                'Content-Type'  => 'application/json',
            ],
            'body' => wp_json_encode( [
                'model' => 'gpt-4o-mini',
                'messages' => [
                    [
                        'role'    => 'system',
                        'content' => __( 'You are a helpful editor that improves clarity and readability.', 'ai-paragraph-improver' ),
                    ],
                    [
                        'role'    => 'user',
                        'content' => $prompt,
                    ],
                ],
                'temperature' => 0.4,
                'max_tokens'  => 300,
            ] ),
        ]
    );

    if ( is_wp_error( $response ) ) {
        return $response;
    }

    $code = wp_remote_retrieve_response_code( $response );
    $body = json_decode( wp_remote_retrieve_body( $response ), true );

    if ( isset( $body['error']['message'] ) ) {
        return new WP_Error(
            'aipi_openai_error',
            $body['error']['message']
        );
    }

    if ( $code !== 200 || empty( $body['choices'][0]['message']['content'] ) ) {
        return new WP_Error(
            'aipi_openai_error',
            __( 'OpenAI API request failed.', 'ai-paragraph-improver' )
        );
    }

    return trim( wp_kses_post( $body['choices'][0]['message']['content'] ) );
}

function aipi_call_gemini( $prompt ) {

    $settings = aipi_get_settings();

    if ( empty( $settings['api_key'] ) ) {
        return new WP_Error(
            'aipi_no_api_key',
            __( 'Gemini API key is missing.', 'ai-paragraph-improver' )
        );
    }

    $endpoint = add_query_arg(
        'key',
        rawurlencode( $settings['api_key'] ),
        'https://generativelanguage.googleapis.com/v1beta/models/gemini-pro:generateContent'
    );

    $response = wp_remote_post(
        $endpoint,
        [
            'timeout' => 30,
            'headers' => [
                'Content-Type' => 'application/json',
            ],
            'body' => wp_json_encode( [
                'contents' => [
                    [
                        'parts' => [
                            [ 'text' => $prompt ],
                        ],
                    ],
                ],
            ] ),
        ]
    );

    if ( is_wp_error( $response ) ) {
        return $response;
    }

    $code = wp_remote_retrieve_response_code( $response );
    $body = json_decode( wp_remote_retrieve_body( $response ), true );

    if (
        $code !== 200 ||
        empty( $body['candidates'][0]['content']['parts'][0]['text'] )
    ) {
        return new WP_Error(
            'aipi_gemini_error',
            __( 'Gemini API request failed.', 'ai-paragraph-improver' )
        );
    }

    return trim(
        wp_kses_post(
            $body['candidates'][0]['content']['parts'][0]['text']
        )
    );
}

function aipi_improve_paragraph( $text ) {

    $settings = aipi_get_settings();

    if ( empty( $settings['api_key'] ) ) {
        return new WP_Error(
            'aipi_no_api_key',
            __( 'AI API key is not configured.', 'ai-paragraph-improver' )
        );
    }

    $prompt = sprintf(
        "Improve the clarity, grammar, and readability of the following paragraph. Do not add new information.\n\n%s",
        $text
    );

    if ( $settings['provider'] === 'gemini' ) {
        return aipi_call_gemini( $prompt );
    }

    return aipi_call_openai( $prompt );
}


function aipi_rate_limit_check() {

    $user_id = get_current_user_id();

    if ( ! $user_id ) {
        return true;
    }

    $key = 'aipi_rate_' . $user_id;
    $count = (int) get_transient( $key );

    if ( $count >= 5 ) {
        return new WP_Error(
            'aipi_rate_limited',
            __( 'Too many requests. Please wait a moment.', 'ai-paragraph-improver' )
        );
    }

    set_transient( $key, $count + 1, MINUTE_IN_SECONDS );

    return true;
}
