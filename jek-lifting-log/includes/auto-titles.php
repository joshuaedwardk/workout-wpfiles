<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Auto-generate titles:
 * - workout_log: "username - Workout - YYYY-MM-DD"
 * - workout_set: "Set X - Exercise Title - WxR"
 */

/* workout_log auto title on save if empty or default */
add_action( 'save_post_workout_log', 'jek_autotitle_workout_log', 10, 3 );
function jek_autotitle_workout_log( $post_id, $post, $update ) {
    // only on save, avoid recursion
    $current = get_post( $post_id );
    if ( ! $current ) return;

    $default_title = 'Workout';
    $author = get_user_by( 'id', $post->post_author );
    $date = date( 'Y-m-d', strtotime( $post->post_date ) );
    $new_title = ( $author ? $author->display_name : 'User' ) . ' - ' . $default_title . ' - ' . $date;

    // if user hasn't set a custom title (or title equals 'Workout'), replace it
    if ( empty( trim( $post->post_title ) ) || trim( $post->post_title ) === 'Workout' ) {
        remove_action( 'save_post_workout_log', 'jek_autotitle_workout_log', 10 );
        wp_update_post( array( 'ID' => $post_id, 'post_title' => $new_title ) );
        add_action( 'save_post_workout_log', 'jek_autotitle_workout_log', 10, 3 );
    }
}

/* workout_set auto title */
add_action( 'save_post_workout_set', 'jek_autotitle_workout_set', 10, 3 );
function jek_autotitle_workout_set( $post_id, $post, $update ) {
    $setnum = get_post_meta( $post_id, 'll_set_number', true );
    $workout_id = get_post_meta( $post_id, 'll_workout', true );
    $weight = get_post_meta( $post_id, 'll_weight', true );
    $reps = get_post_meta( $post_id, 'll_reps', true );

    $parts = array();
    if ( $setnum ) $parts[] = 'Set ' . intval( $setnum );
    if ( $workout_id ) {
        $wt = get_post( $workout_id );
        if ( $wt ) $parts[] = $wt->post_title;
    }
    if ( $weight !== '' || $reps !== '' ) $parts[] = intval( $weight ) . 'x' . intval( $reps );

    $title = implode( ' - ', $parts );
    if ( ! empty( $title ) ) {
        remove_action( 'save_post_workout_set', 'jek_autotitle_workout_set', 10 );
        wp_update_post( array( 'ID' => $post_id, 'post_title' => sanitize_text_field( $title ) ) );
        add_action( 'save_post_workout_set', 'jek_autotitle_workout_set', 10, 3 );
    }
}
