<?php
/**
 * Plugin Name: JEK Lifting Log
 * Description: Lift-tracking plugin. CPTs: workouts, workout_log, workout_set. CSV importer, frontend logging, admin UX and privacy.
 * Version: 1.0
 * Author: Josh E Koitzsch
 * Text Domain: jek-lifting-log
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'JEK_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'JEK_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/* Includes */
require_once JEK_PLUGIN_DIR . 'includes/post-types.php';
require_once JEK_PLUGIN_DIR . 'includes/helpers.php';
require_once JEK_PLUGIN_DIR . 'includes/permissions.php';
require_once JEK_PLUGIN_DIR . 'includes/admin-columns.php';
require_once JEK_PLUGIN_DIR . 'includes/auto-titles.php';
require_once JEK_PLUGIN_DIR . 'includes/admin-import.php';
require_once JEK_PLUGIN_DIR . 'includes/frontend.php';

/* Activation / Deactivation */
register_activation_hook( __FILE__, 'jek_activate' );
function jek_activate() {
    // ensure CPTs exist for rewrite flush
    jek_register_post_types();
    flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'jek_deactivate' );
function jek_deactivate() {
    flush_rewrite_rules();
}
