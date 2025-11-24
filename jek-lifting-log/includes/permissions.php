<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Limit admin lists so non-admins only see their own logs/sets.
 */
add_action( 'pre_get_posts', 'jek_restrict_admin_posts_to_author' );
function jek_restrict_admin_posts_to_author( $query ) {
    if ( is_admin() && $query->is_main_query() ) {
        $screen = get_current_screen();
        if ( ! $screen ) return;

        $post_type = $screen->post_type;
        if ( in_array( $post_type, array( 'workout_log', 'workout_set' ), true ) ) {
            if ( ! current_user_can( 'manage_options' ) ) {
                // restrict to current user
                $query->set( 'author', get_current_user_id() );
            }
        }
    }
}

/**
 * Prevent editing others' posts via direct post ID (security)
 */
add_action( 'admin_init', 'jek_block_editing_others' );
function jek_block_editing_others() {
    if ( ! is_admin() ) return;
    if ( ! isset( $_GET['post'] ) && ! isset( $_POST['post_ID'] ) ) return;

    $post_id = isset( $_GET['post'] ) ? intval( $_GET['post'] ) : intval( $_POST['post_ID'] );
    if ( ! $post_id ) return;

    $post = get_post( $post_id );
    if ( ! $post ) return;

    $ptype = $post->post_type;
    if ( in_array( $ptype, array( 'workout_log', 'workout_set' ), true ) ) {
        if ( ! current_user_can( 'manage_options' ) ) {
            if ( intval( $post->post_author ) !== get_current_user_id() ) {
                wp_die( 'You do not have permission to edit this item.' );
            }
        }
    }
}