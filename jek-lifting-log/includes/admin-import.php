<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Simple CSV Import page under Tools -> LL Import
 */
add_action( 'admin_menu', 'jek_import_admin_menu' );
function jek_import_admin_menu() {
    add_submenu_page(
        'tools.php',
        'LL Import',
        'LL Import',
        'manage_options',
        'jek-import',
        'jek_import_admin_page'
    );
}

function jek_import_admin_page() {
    if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Unauthorized' );

    if ( isset( $_POST['jek_import_nonce'] ) && wp_verify_nonce( $_POST['jek_import_nonce'], 'jek_import_csv' ) ) {
        if ( ! empty( $_FILES['jek_csv']['tmp_name'] ) ) {
            $tmp = $_FILES['jek_csv']['tmp_name'];
            $res = jek_handle_csv_import( $tmp );
            echo '<div class="updated"><p>Import complete. Rows processed: ' . intval( $res['rows'] ) . '. Logs created: ' . intval( $res['logs_created'] ) . '. Sets created: ' . intval( $res['sets_created'] ) . '.</p></div>';
        } else {
            echo '<div class="error"><p>No file uploaded.</p></div>';
        }
    }

    ?>
    <div class="wrap">
        <h1>LL CSV Import</h1>
        <p>CSV columns: <code>user</code> (login or email), <code>parent_log_id</code> or <code>parent_log_title</code>, <code>workout_id</code> or <code>workout_title</code>, <code>weight</code>, <code>reps</code>, <code>set_number</code>, <code>log_date</code> (optional)</p>
        <form method="post" enctype="multipart/form-data">
            <?php wp_nonce_field( 'jek_import_csv', 'jek_import_nonce' ); ?>
            <table class="form-table">
                <tr>
                    <th><label for="jek_csv">CSV File</label></th>
                    <td><input type="file" name="jek_csv" id="jek_csv" accept=".csv" required /></td>
                </tr>
            </table>
            <p class="submit"><input type="submit" class="button button-primary" value="Upload & Import"></p>
        </form>
    </div>
    <?php
}

function jek_handle_csv_import( $file_path ) {
    $rows = 0; $logs_created = 0; $sets_created = 0;
    if ( ( $fh = fopen( $file_path, 'r' ) ) === false ) {
        return array( 'rows' => 0, 'logs_created' => 0, 'sets_created' => 0 );
    }
    $header = fgetcsv( $fh );
    if ( $header === false ) { fclose( $fh ); return array( 'rows' => 0, 'logs_created' => 0, 'sets_created' => 0 ); }
    $header = array_map( function( $h ){ return strtolower( trim( $h ) ); }, $header );
    $log_cache = array();
    $workout_cache = array();

    while ( ( $data = fgetcsv( $fh ) ) !== false ) {
        $rows++;
        $row = array();
        foreach ( $header as $i => $col ) $row[ $col ] = isset( $data[ $i ] ) ? $data[ $i ] : '';

        $user_lookup = isset( $row['user'] ) ? trim( $row['user'] ) : '';
        $user_id = jek_get_user_by_login_or_email( $user_lookup );
        if ( ! $user_id ) continue;

        // parent log
        $parent_log_id = 0;
        if ( ! empty( $row['parent_log_id'] ) ) {
            $parent_log_id = intval( $row['parent_log_id'] );
        } elseif ( ! empty( $row['parent_log_title'] ) ) {
            $cache_key = $user_id . '||' . $row['parent_log_title'];
            if ( isset( $log_cache[ $cache_key ] ) ) {
                $parent_log_id = $log_cache[ $cache_key ];
            } else {
                $found = get_posts( array( 'post_type' => 'workout_log', 'title' => $row['parent_log_title'], 'author' => $user_id, 'posts_per_page' => 1 ) );
                if ( ! empty( $found ) ) {
                    $parent_log_id = $found[0]->ID;
                    $log_cache[ $cache_key ] = $parent_log_id;
                } else {
                    $created = jek_create_workout_log( sanitize_text_field( $row['parent_log_title'] ), $user_id, isset( $row['log_date'] ) ? $row['log_date'] : '' );
                    if ( $created ) { $parent_log_id = $created; $logs_created++; $log_cache[ $cache_key ] = $parent_log_id; }
                }
            }
        } else {
            $default_title = 'Workout';
            $date_key = isset($row['log_date']) ? date('Y-m-d', strtotime($row['log_date'])) : date('Y-m-d');
            $cache_key = $user_id . '||' . $default_title . '||' . $date_key;
            if ( isset( $log_cache[ $cache_key ] ) ) {
                $parent_log_id = $log_cache[ $cache_key ];
            } else {
                $created = jek_create_workout_log( $default_title, $user_id, isset( $row['log_date'] ) ? $row['log_date'] : '' );
                if ( $created ) { $parent_log_id = $created; $logs_created++; $log_cache[ $cache_key ] = $parent_log_id; }
            }
        }
        if ( ! $parent_log_id ) continue;

        // workout id
        $workout_id = 0;
        if ( ! empty( $row['workout_id'] ) ) {
            $workout_id = intval( $row['workout_id'] );
        } elseif ( ! empty( $row['workout_title'] ) ) {
            $wt_key = strtolower( trim( $row['workout_title'] ) );
            if ( isset( $workout_cache[ $wt_key ] ) ) {
                $workout_id = $workout_cache[ $wt_key ];
            } else {
                $found = get_page_by_title( trim( $row['workout_title'] ), OBJECT, 'workouts' );
                if ( $found ) {
                    $workout_id = $found->ID;
                    $workout_cache[ $wt_key ] = $workout_id;
                } else {
                    // create workout automatically
                    $new_w = wp_insert_post( array( 'post_type' => 'workouts', 'post_status' => 'publish', 'post_title' => sanitize_text_field( $row['workout_title'] ) ) );
                    if ( $new_w ) { $workout_id = $new_w; $workout_cache[ $wt_key ] = $workout_id; }
                }
            }
        }
        if ( ! $workout_id ) continue;

        $weight = isset( $row['weight'] ) ? floatval( $row['weight'] ) : 0;
        $reps = isset( $row['reps'] ) ? intval( $row['reps'] ) : 0;
        $setnum = isset( $row['set_number'] ) ? intval( $row['set_number'] ) : 0;

        $set_id = jek_create_workout_set( array(
            'parent_log' => $parent_log_id,
            'workout_id' => $workout_id,
            'weight'     => $weight,
            'reps'       => $reps,
            'set_number' => $setnum,
            'author'     => $user_id,
        ) );
        if ( $set_id ) $sets_created++;
    }

    fclose( $fh );
    return array( 'rows' => $rows, 'logs_created' => $logs_created, 'sets_created' => $sets_created );
}