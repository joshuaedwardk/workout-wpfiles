<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Helpers for the plugin
 */

/**
 * Find workout by title (exact)
 */
function jek_get_workout_by_title( $title ) {
    if ( empty( $title ) ) return null;
    $p = get_page_by_title( trim( $title ), OBJECT, 'workouts' );
    return $p ? $p->ID : null;
}

/**
 * Get user by login or email
 */
function jek_get_user_by_login_or_email( $val ) {
    if ( empty( $val ) ) return null;
    $u = get_user_by( 'login', $val );
    if ( $u ) return $u->ID;
    $u = get_user_by( 'email', $val );
    if ( $u ) return $u->ID;
    return null;
}

/**
 * Create workout_log
 */
function jek_create_workout_log( $title = '', $author_id = 0, $date = '' ) {
    $postarr = array(
        'post_type'   => 'workout_log',
        'post_status' => 'publish',
        'post_title'  => $title ? sanitize_text_field( $title ) : 'Workout',
    );
    if ( $author_id ) $postarr['post_author'] = (int) $author_id;
    if ( ! empty( $date ) && strtotime( $date ) ) {
        $postarr['post_date'] = date( 'Y-m-d H:i:s', strtotime( $date ) );
    }
    $id = wp_insert_post( $postarr );
    return $id ? $id : null;
}

/**
 * Create workout_set
 */
function jek_create_workout_set( $args = array() ) {
    $defaults = array(
        'parent_log' => 0,
        'workout_id' => 0,
        'weight'     => 0,
        'reps'       => 0,
        'set_number' => 0,
        'author'     => 0,
    );
    $r = wp_parse_args( $args, $defaults );

    $title_parts = array();
    if ( $r['set_number'] ) $title_parts[] = 'Set ' . intval( $r['set_number'] );
    if ( $r['workout_id'] ) {
        $wt = get_post( $r['workout_id'] );
        if ( $wt ) $title_parts[] = $wt->post_title;
    }
    if ( $r['weight'] !== '' || $r['reps'] !== '' ) {
        $title_parts[] = intval( $r['weight'] ) . 'x' . intval( $r['reps'] );
    }
    $title = implode( ' - ', $title_parts );

    $postarr = array(
        'post_type'   => 'workout_set',
        'post_status' => 'publish',
        'post_title'  => sanitize_text_field( $title ? $title : 'Set' ),
    );
    if ( $r['author'] ) $postarr['post_author'] = (int) $r['author'];
    $id = wp_insert_post( $postarr );
    if ( $id ) {
        update_post_meta( $id, 'll_parent_log', (int) $r['parent_log'] );
        update_post_meta( $id, 'll_workout', (int) $r['workout_id'] );
        update_post_meta( $id, 'll_weight', floatval( $r['weight'] ) );
        update_post_meta( $id, 'll_reps', intval( $r['reps'] ) );
        update_post_meta( $id, 'll_set_number', intval( $r['set_number'] ) );
    }
    return $id ? $id : null;
}