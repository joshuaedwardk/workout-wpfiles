<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Add admin columns for workout_log and workout_set
 */

/* Workout Log columns */
add_filter( 'manage_workout_log_posts_columns', 'jek_workout_log_columns' );
function jek_workout_log_columns( $cols ) {
    $cols = array(
        'cb'       => $cols['cb'],
        'title'    => 'Title',
        'author'   => 'User',
        'date'     => 'Date',
        'sets_cnt' => 'Sets',
    );
    return $cols;
}

add_action( 'manage_workout_log_posts_custom_column', 'jek_workout_log_column_content', 10, 2 );
function jek_workout_log_column_content( $column, $post_id ) {
    if ( $column === 'sets_cnt' ) {
        $count = new WP_Query( array( 'post_type' => 'workout_set', 'meta_key' => 'll_parent_log', 'meta_value' => $post_id, 'posts_per_page' => -1, 'fields' => 'ids' ) );
        echo intval( $count->post_count );
    }
}

/* Workout Set columns */
add_filter( 'manage_workout_set_posts_columns', 'jek_workout_set_columns' );
function jek_workout_set_columns( $cols ) {
    $cols = array(
        'cb'        => $cols['cb'],
        'title'     => 'Title',
        'll_parent' => 'Parent Log',
        'll_exer'   => 'Exercise',
        'll_weight' => 'Weight',
        'll_reps'   => 'Reps',
        'author'    => 'User',
        'date'      => 'Date',
    );
    return $cols;
}

add_action( 'manage_workout_set_posts_custom_column', 'jek_workout_set_column_content', 10, 2 );
function jek_workout_set_column_content( $column, $post_id ) {
    switch ( $column ) {
        case 'll_parent':
            $parent = get_post_meta( $post_id, 'll_parent_log', true );
            if ( $parent ) {
                $p = get_post( $parent );
                if ( $p ) echo '<a href="' . get_edit_post_link( $p->ID ) . '">' . esc_html( $p->post_title ) . '</a>';
            }
            break;
        case 'll_exer':
            $w = get_post_meta( $post_id, 'll_workout', true );
            if ( $w ) {
                $wt = get_post( $w );
                if ( $wt ) echo '<a href="' . get_edit_post_link( $wt->ID ) . '">' . esc_html( $wt->post_title ) . '</a>';
            }
            break;
        case 'll_weight':
            echo esc_html( get_post_meta( $post_id, 'll_weight', true ) );
            break;
        case 'll_reps':
            echo esc_html( get_post_meta( $post_id, 'll_reps', true ) );
            break;
    }
}

/* Add filters on top of list table for workout_set */
add_action( 'restrict_manage_posts', 'jek_add_filters_to_admin' );
function jek_add_filters_to_admin() {
    $screen = get_current_screen();
    if ( ! $screen ) return;
    if ( $screen->post_type === 'workout_set' ) {
        // workout filter
        $workouts = get_posts( array( 'post_type' => 'workouts', 'posts_per_page' => -1, 'orderby' => 'title' ) );
        echo '<select name="jek_filter_workout">';
        echo '<option value="">All Workouts</option>';
        $sel = isset( $_GET['jek_filter_workout'] ) ? sanitize_text_field( $_GET['jek_filter_workout'] ) : '';
        foreach ( $workouts as $w ) {
            printf( '<option value="%d"%s>%s</option>', $w->ID, selected( $sel, $w->ID, false ), esc_html( $w->post_title ) );
        }
        echo '</select>';
    }
}

/* Apply the filter */
add_action( 'pre_get_posts', 'jek_apply_admin_filters' );
function jek_apply_admin_filters( $query ) {
    if ( is_admin() && $query->is_main_query() ) {
        $screen = get_current_screen();
        if ( $screen && $screen->post_type === 'workout_set' && ! empty( $_GET['jek_filter_workout'] ) ) {
            $query->set( 'meta_key', 'll_workout' );
            $query->set( 'meta_value', intval( $_GET['jek_filter_workout'] ) );
        }
    }
}
