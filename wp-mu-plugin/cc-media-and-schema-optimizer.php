<?php
/**
 * Plugin Name: CC Autopilot v3.1 — JSON-LD Schema, Frontend Image LCP/CLS & WebP Optimizer
 * Version: 3.1.0
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'init', function () {
    register_post_meta( '', '_cc_json_ld', array(
        'show_in_rest'      => true,
        'single'            => true,
        'type'              => 'string',
        'sanitize_callback' => 'cc_v31_sanitize_json_ld',
        'auth_callback'     => function () { return current_user_can( 'edit_posts' ); },
    ) );
} );

function cc_v31_sanitize_json_ld( $raw_value ) {
    if ( empty( $raw_value ) ) { return ''; }
    $clean   = is_string( $raw_value ) ? preg_replace( '#^\s*<script[^>]*>|</script>\s*$#i', '', trim( $raw_value ) ) : $raw_value;
    $decoded = is_string( $clean ) ? json_decode( $clean, true ) : $clean;
    if ( empty( $decoded ) || ( is_string( $clean ) && json_last_error() !== JSON_ERROR_NONE ) ) { return ''; }
    return str_replace( '</', '<\/', wp_json_encode( $decoded, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) );
}

add_action( 'wp_after_insert_post', function ( $post_id ) {
    if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) { return; }
    if ( ! current_user_can( 'edit_post', $post_id ) && empty( $_SERVER['HTTP_X_CC_SIGNATURE'] ) ) { return; }
    $raw = file_get_contents( 'php://input' );
    if ( ! empty( $raw ) ) {
        $data = json_decode( $raw, true );
        if ( is_array( $data ) && ! empty( $data['json_ld'] ) ) {
            $san = cc_v31_sanitize_json_ld( $data['json_ld'] );
            if ( ! empty( $san ) ) {
                $prev = get_post_meta( $post_id, '_cc_json_ld', true );
                if ( ! empty( $prev ) && $prev !== $san ) {
                    add_post_meta( $post_id, '_cc_json_ld_history', wp_json_encode( array( 'archived_at' => gmdate( 'c' ), 'json_ld' => $prev ) ) );
                }
                update_post_meta( $post_id, '_cc_json_ld', $san );
            }
        }
    }
}, 10, 1 );

add_filter( 'image_editor_output_format', function ( $formats ) {
    if ( function_exists( 'wp_image_editor_supports' ) && wp_image_editor_supports( array( 'mime_type' => 'image/webp' ) ) ) {
        $formats['image/jpeg'] = 'image/webp';
        $formats['image/png']  = 'image/webp';
    }
    return $formats;
} );

add_filter( 'wp_editor_set_quality', function ( $quality, $mime_type = '' ) {
    return ( 'image/webp' === $mime_type || empty( $mime_type ) ) ? 80 : $quality;
}, 10, 2 );

add_filter( 'big_image_size_threshold', function () { return 1600; } );

add_filter( 'the_content', function ( $content ) {
    if ( empty( $content ) || false === stripos( $content, '<img' ) ) { return $content; }
    $count = 0;
    return preg_replace_callback( '#<img\b([^>]*?)(/?)>#i', function ( $m ) use ( &$count ) {
        $count++;
        $attrs = $m[1];
        if ( false === stripos( $attrs, 'decoding=' ) ) { $attrs .= ' decoding="async"'; }
        if ( 1 === $count ) {
            if ( false === stripos( $attrs, 'fetchpriority=' ) ) { $attrs .= ' fetchpriority="high"'; }
            $attrs = preg_replace( '#\bloading=["\']lazy["\']#i', 'loading="eager"', $attrs );
        } elseif ( false === stripos( $attrs, 'loading=' ) ) {
            $attrs .= ' loading="lazy"';
        }
        return '<img' . $attrs . ' />';
    }, $content );
}, 20 );

add_action( 'wp_head', function () {
    echo "\n<style id=\"cc-zero-cls-media\">img.cc-opt-img,.entry-content img{max-width:100%;height:auto;border-radius:10px}</style>\n";
    if ( is_singular() ) {
        $json_ld = get_post_meta( get_queried_object_id(), '_cc_json_ld', true );
        if ( ! empty( $json_ld ) ) {
            echo "<script type=\"application/ld+json\">" . $json_ld . "</script>\n";
        }
    }
}, 20 );
