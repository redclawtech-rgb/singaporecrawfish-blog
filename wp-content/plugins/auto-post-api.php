<?php
/**
 * Plugin Name: Auto-Post API
 * Description: REST API endpoint for marketing team auto-posting
 * Version: 1.0
 * Author: Arvis
 */

// Register REST API endpoint for auto-posting
add_action( 'rest_api_init', function () {
    register_rest_route( 'api/v1', '/post', array(
        'methods'             => 'POST',
        'callback'            => 'auto_post_article',
        'permission_callback' => 'check_api_key',
    ) );
} );

// Verify API key
function check_api_key( WP_REST_Request $request ) {
    $api_key = $request->get_header( 'X-API-Key' );
    $valid_key = get_option( 'auto_post_api_key', 'crawfish-default-key-2026' );
    return $api_key === $valid_key;
}

// Auto-post article
function auto_post_article( WP_REST_Request $request ) {
    $params = $request->get_json_params();

    // Validate required fields
    if ( ! isset( $params['title'] ) || ! isset( $params['content'] ) ) {
        return new WP_Error( 'missing_fields', 'Title and content are required', array( 'status' => 400 ) );
    }

    // Create post
    $post_id = wp_insert_post( array(
        'post_type'    => 'post',
        'post_title'   => sanitize_text_field( $params['title'] ),
        'post_content' => wp_kses_post( $params['content'] ),
        'post_status'  => isset( $params['status'] ) ? sanitize_text_field( $params['status'] ) : 'publish',
        'post_author'  => 1, // Admin user
    ) );

    if ( is_wp_error( $post_id ) ) {
        return $post_id;
    }

    // Add tags/categories if provided
    if ( isset( $params['categories'] ) && is_array( $params['categories'] ) ) {
        wp_set_post_categories( $post_id, array_map( 'intval', $params['categories'] ) );
    }

    if ( isset( $params['tags'] ) && is_array( $params['tags'] ) ) {
        wp_set_post_tags( $post_id, $params['tags'] );
    }

    // Set SEO meta if provided
    if ( isset( $params['seo_title'] ) ) {
        update_post_meta( $post_id, '_yoast_wpseo_title', sanitize_text_field( $params['seo_title'] ) );
    }
    if ( isset( $params['seo_description'] ) ) {
        update_post_meta( $post_id, '_yoast_wpseo_metadesc', sanitize_text_field( $params['seo_description'] ) );
    }

    return array(
        'success' => true,
        'post_id' => $post_id,
        'url'     => get_permalink( $post_id ),
    );
}
