<?php
if (! defined('ABSPATH')) exit;

/* enqueue assets */
add_action('wp_enqueue_scripts', 'jek_frontend_assets');

function jek_frontend_assets() {

    // Main JS
    wp_enqueue_script(
        'jek-frontend',
        JEK_PLUGIN_URL . 'assets/js/jek-frontend.js',
        array('jquery'),
        '1.0',
        true
    );

    // Additional JS files jek-typehead.js
    wp_enqueue_script(
        'jek-typehead',
        JEK_PLUGIN_URL . 'assets/js/jek-typehead.js',
        array('jquery'),
        '1.0',
        true
    );

    wp_enqueue_script(
        'jek-mobile',
        JEK_PLUGIN_URL . 'assets/js/jek-mobile.js',
        array('jquery'),
        '1.0',
        true
    );

    // Localize
   wp_localize_script('jek-typehead', 'jek_frontend', array(
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce'    => wp_create_nonce('jek_frontend_nonce'),
    ));

    
    /* Main Stylesheet */
    wp_enqueue_style(
        'jek-frontend',
        JEK_PLUGIN_URL . 'assets/css/jek-frontend.css',
        array(),
        '1.0'
    );

    /* Searching solution CSS */
    wp_enqueue_style(
        'jek-typehead',
        JEK_PLUGIN_URL . 'assets/css/jek-typehead.css'
    );

    /* Mobile-only CSS */
    wp_enqueue_style(
        'jek-mobile',
        JEK_PLUGIN_URL . 'assets/css/jek-mobile.css',
        array('jek-frontend'),
        '1.0'
    );
}

/* shortcode */
add_shortcode('jek_log_workout', 'jek_frontend_log_form');
function jek_frontend_log_form()
{
    if (! is_user_logged_in()) {
        return '<p>Please <a href="' . wp_login_url(get_permalink()) . '">log in</a> to log workouts.</p>';
    }

    ob_start();

    if (isset($_POST['jek_frontend_submit']) && isset($_POST['jek_frontend_nonce']) && wp_verify_nonce($_POST['jek_frontend_nonce'], 'jek_frontend_action')) {
        $current_user = wp_get_current_user();
        $title = isset($_POST['jek_log_title']) && $_POST['jek_log_title'] ? sanitize_text_field(wp_unslash($_POST['jek_log_title'])) : 'Workout';
        $log_id = jek_create_workout_log($title, $current_user->ID, isset($_POST['jek_log_date']) ? sanitize_text_field($_POST['jek_log_date']) : '');

        if ($log_id) {
            $workout_ids = isset($_POST['jek_workout_id']) ? (array) $_POST['jek_workout_id'] : array();
            $weights     = isset($_POST['jek_weight']) ? (array) $_POST['jek_weight'] : array();
            $reps_arr    = isset($_POST['jek_reps']) ? (array) $_POST['jek_reps'] : array();
            $set_nums    = isset($_POST['jek_set_number']) ? (array) $_POST['jek_set_number'] : array();

            $created = 0;
            for ($i = 0; $i < count($workout_ids); $i++) {
                $w = intval($workout_ids[$i]);
                if (! $w) continue;
                $weight = isset($weights[$i]) ? floatval($weights[$i]) : 0;
                $reps   = isset($reps_arr[$i]) ? intval($reps_arr[$i]) : 0;
                $setnum = isset($set_nums[$i]) ? intval($set_nums[$i]) : 0;

                $s = jek_create_workout_set(array(
                    'parent_log' => $log_id,
                    'workout_id' => $w,
                    'weight'     => $weight,
                    'reps'       => $reps,
                    'set_number' => $setnum,
                    'author'     => $current_user->ID,
                ));
                if ($s) $created++;
            }

            echo '<div class="jek-success">Workout logged. Sets created: ' . intval($created) . '</div>';
        } else {
            echo '<div class="jek-error">Failed to create workout log.</div>';
        }
    }

    // Build simple form
    $workouts = get_posts(
        array(
            'post_type' => 'workouts',
            'posts_per_page' => 200,
            'orderby' => 'title',
            'order' => 'ASC',
            )
    );
?>
<!-- form start (inside PHP) -->
<form method="post" class="jek-frontend-form">
	<?php wp_nonce_field('jek_frontend_action', 'jek_frontend_nonce'); ?>

	<!-- ⭐ BEGIN: Mobile Exercise Selector Panel -->
	<div id="jek-modal" class="jek-modal hidden">
		<div class="jek-modal-content">

			<div class="jek-modal-header">
				<input type="text" id="jek-search-input" placeholder="Search exercises…">
				<button id="jek-modal-close">Close</button>
			</div>

			<div id="jek-search-results" class="jek-results"></div>

			<div class="jek-modal-footer">
				<button id="jek-create-new-workout">+ Create New Workout</button>
			</div>

		</div>
	</div>
	<!-- ⭐ END: Mobile Exercise Selector Panel -->
	<div class="jek-table-wrapper">
		<table class="jek-table">
			<thead>
				<tr>
					<th>Exercise</th>
					<th>Set</th>
					<th>Weight</th>
					<th>Reps</th>
					<th></th>
				</tr>
			</thead>
			<tbody id="jek-sets-wrapper">
				<tr class="jek-set-row" data-row-index="1">

					<td>
						<div class="jek-typeahead-wrapper">
							<input type="text" class="jek-typeahead-input" placeholder="Search workouts...">
							<input type="hidden" name="jek_workout_id[]" class="jek-selected-workout-id">
							<div class="jek-typeahead-results jek-hidden"></div>
						</div>

					</td>
					<td>
						<input type="number" name="jek_weight[]" class="jek-weight" placeholder="Weight">
					</td>

					<td>
						<input type="number" name="jek_reps[]" class="jek-reps" placeholder="Reps">
					</td>
					<td>
						<input type="number" name="jek_set_number[]" class="jek-set-number" value="1" min="1">
					</td>

					<td>
						<button class="jek-remove-set" type="button" title="Remove">✕</button>
					</td>
				</tr>
			</tbody>
		</table>
	</div>
	<div class="jek-actions">
		<button type="button" id="jek-add-set" class="jek-btn">Add Set</button>
		<button type="button" id="jek-add-new-exercise" class="jek-btn">Add New Exercise</button>
		<input type="submit" name="jek_frontend_submit" class="jek-btn submit-btn" value="Save Workout">
	</div>
</form>
<!-- form end -->
<?php

    return ob_get_clean();
}

// ---
/**
 * =================================
 * 3. AJAX ENDPOINT: WORKOUT SEARCH
 * =================================
 */
// The AJAX hooks use the action defined in JS localization: 'jek_search_workouts'
add_action('wp_ajax_jek_search_workouts', 'jek_ajax_search_workouts');
add_action('wp_ajax_nopriv_jek_search_workouts', 'jek_ajax_search_workouts');

function jek_ajax_search_workouts() {

    check_ajax_referer('jek_frontend_nonce', 'nonce');

    $q = sanitize_text_field($_GET['q'] ?? '');

    $posts = get_posts([
        'post_type' => 'workouts',
        's' => $q,
        'posts_per_page' => 1000
    ]);

    $out = [];

    foreach ($posts as $p) {
        $thumb = get_the_post_thumbnail_url($p->ID, 'thumbnail');
        $out[] = [
            'id' => $p->ID,
            'title' => $p->post_title,
            'thumb' => $thumb
        ];
    }

    wp_send_json_success($out);
}