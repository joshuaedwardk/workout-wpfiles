<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Registers CPTs and Taxonomies
 */
add_action( 'init', 'jek_register_post_types', 0 );
function jek_register_post_types() {

    // Workouts CPT (exercise library)
    $labels = array(
        'name'               => 'Workouts',
        'singular_name'      => 'Workout',
        'menu_name'          => 'Workouts',
    );
    register_post_type( 'workouts', array(
        'labels'             => $labels,
        'public'             => true,
        'has_archive'        => true,
        'show_in_rest'       => true,
        'supports'           => array( 'title', 'editor', 'thumbnail' ),
        'menu_icon'          => 'dashicons-heart',
    ) );

    // Workout Log CPT (session container) - admin-only view; not public
    $labels = array(
        'name'               => 'Workout Logs',
        'singular_name'      => 'Workout Log',
        'menu_name'          => 'Workout Logs',
    );
    register_post_type( 'workout_log', array(
        'labels'             => $labels,
        'public'             => true,
        'show_ui'            => true,
        'show_in_rest'       => true,
        'supports'           => array( 'title', 'author' ),
        'menu_icon'          => 'dashicons-clipboard',
    ) );

    // Workout Set CPT (one set = one post)
    $labels = array(
        'name'               => 'Workout Sets',
        'singular_name'      => 'Workout Set',
        'menu_name'          => 'Workout Sets',
    );
    register_post_type( 'workout_set', array(
        'labels'             => $labels,
        'public'             => true,
        'show_ui'            => true,
        'show_in_rest'       => true,
        'supports'           => array( 'title' ),
        'menu_icon'          => 'dashicons-editor-ol',
    ) );

    // Taxonomy: equipment (attached to workouts)
    register_taxonomy( 'equipment', array( 'workouts' ), array(
        'labels'            => array(
            'name'          => 'Equipment',
            'singular_name' => 'Equipment',
        ),
        'public'            => true,
        'hierarchical'      => false,
        'show_in_rest'      => true,
    ) );

    // Taxonomy: body_region (attached to workouts)
    register_taxonomy( 'body_region', array( 'workouts' ), array(
        'labels'            => array(
            'name'          => 'Body Regions',
            'singular_name' => 'Body Region',
        ),
        'public'            => true,
        'hierarchical'      => true,
        'show_in_rest'      => true,
    ) );
}
