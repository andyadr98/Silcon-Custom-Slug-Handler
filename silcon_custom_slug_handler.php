<?php
/**
 * Plugin Name: Silcon Custom Slug Handler
 * Description: Reads the post_slug attribute from the [dynamic_template] shortcode
 *              and applies it as the page slug immediately after REST API creation
 *              (e.g. when Zapier publishes a new page).
 * Version:     1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// ─────────────────────────────────────────────────────────────────────────────
// HOOK: fires once after Zapier (or any REST client) creates or updates a page.
// We use BOTH post and page hooks to be safe regardless of your post type.
// ─────────────────────────────────────────────────────────────────────────────
add_action( 'rest_after_insert_page', 'silcon_apply_shortcode_slug', 10, 3 );
add_action( 'rest_after_insert_post', 'silcon_apply_shortcode_slug', 10, 3 );

/**
 * Parses the [dynamic_template] shortcode in the newly saved post content,
 * extracts the post_slug attribute, and applies it as the post's slug.
 */
function silcon_apply_shortcode_slug( $post, $request, $creating ) {

    $content = $post->post_content;

    if ( ! has_shortcode( $content, 'dynamic_template' ) ) {
        return;
    }

    $pattern = get_shortcode_regex( array( 'dynamic_template' ) );

    if ( ! preg_match( '/' . $pattern . '/s', $content, $matches ) ) {
        return;
    }
    $raw_atts = $matches[3];
    $atts = shortcode_parse_atts( $raw_atts );
    if ( empty( $atts['post_slug'] ) ) {
        return;
    }
    $desired_slug = sanitize_title( trim( $atts['post_slug'] ) );

    if ( empty( $desired_slug ) ) {
        return;
    }
    if ( $post->post_name === $desired_slug ) {
        return;
    }

    remove_action( 'rest_after_insert_page', 'silcon_apply_shortcode_slug', 10 );
    remove_action( 'rest_after_insert_post', 'silcon_apply_shortcode_slug', 10 );

    $result = wp_update_post( array(
        'ID'        => $post->ID,
        'post_name' => $desired_slug,
    ), true ); 

    if ( is_wp_error( $result ) ) {
        error_log(
            '[Silcon Slug Handler] Failed to update slug for post ID ' .
            $post->ID . ': ' . $result->get_error_message()
        );
    }

    add_action( 'rest_after_insert_page', 'silcon_apply_shortcode_slug', 10, 3 );
    add_action( 'rest_after_insert_post', 'silcon_apply_shortcode_slug', 10, 3 );
}
