<?php
// Prevent direct access to the file
if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/** 
* == Include Educare Admin Menu ==
*	- All Students
*	- All Results
*	- All Teachers
*	- Attendance
* - Mark Sheet
*	- Performance
*	- Management
*	- Settings
*	- About us
*/
require_once(EDUCARE_ADMIN.'menu.php');
// Educare supported script for front-end 
require_once(EDUCARE_INC.'support/educare-themes.php');
// Mark max validation (Card Settings percentage caps)
require_once(EDUCARE_INC.'support/educare-mark-max-validation.php');
// Educare roles and capabilities
require_once(EDUCARE_INC.'support/educare-roles.php');
// Mark-sheet student roster (incl. login-disabled students on create)
require_once(EDUCARE_INC.'educare-marksheet-students.php');
// Subject sync helpers (Management → students/results/marks)
require_once(EDUCARE_INC.'educare-subject-sync.php');
// Educare grading systems fuctionality
require_once(EDUCARE_INC.'support/grading-systems.php');
// Absent mark helpers (ABS → display ABS, calculate as 0)
require_once(EDUCARE_INC.'support/educare-absent-marks.php');
// Educare results system (front view)
require_once(EDUCARE_INC.'support/results-systems.php');
// Educare profiles shortcode functionality
require_once(EDUCARE_INC.'support/shortcode/educare-profiles.php');
// Educare results and certificate shortcode functionality
require_once(EDUCARE_INC.'support/shortcode/educare-results.php');
// Educare Event Calender Class
require_once(EDUCARE_INC.'support/educare_event_calendar_class.php');
// Educare template list. Custom results card and this functinality
// Defer template loading to prevent activation output issues
// require_once(EDUCARE_TEMP.'template-functions.php');

// Define Educare prefix
define('EDUCARE_PREFIX', 'educare_');
// Define default students photos
define('EDUCARE_STUDENTS_PHOTOS', EDUCARE_URL.'assets/img/default.jpg');
// Define default template thumbnail
define('EDUCARE_TEMPLATE_THUMBNAIL', EDUCARE_URL.'assets/img/template.svg');



/**
 * Sanitize a string by removing any characters that are not alphanumeric, underscores, or dots,
 * and then escaping it using `esc_attr()` to ensure it is safe for use in HTML attributes.
 *
 * @since 1.0.0
 * @last-update 1.0.0
 * 
 * @param string $str The string to be sanitized.
 * @return string The sanitized and escaped string safe for use in HTML attributes.
 */
function educare_esc_str($str) {
	// Ensure $str is a string and is not empty
	if (!is_string($str) || empty($str)) {
		return '';
	}

	// Remove any characters that are not alphanumeric, underscores, or dots
	$str = preg_replace("/[^A-Za-z0-9 _.]/", '', $str);

	// One more protection with WP esc_attr()
	$str = esc_attr($str);
	return $str;
}

/**
 * Normalize stored date strings for HTML5 date inputs.
 *
 * Accepts common stored formats like `Y-m-d`, `d/m/Y`, `d-m-Y`.
 * Returns empty string when value can't be parsed safely.
 *
 * @param string $value Raw date value from DB/post.
 * @return string
 */
function educare_normalize_date_for_input($value) {
	$value = is_string($value) ? trim($value) : '';
	if ($value === '') {
		return '';
	}

	// Already in HTML date format.
	if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
		return $value;
	}

	$formats = array('d/m/Y', 'd-m-Y', 'm/d/Y', 'm-d-Y', 'Y/m/d');
	foreach ($formats as $format) {
		$dt = DateTime::createFromFormat($format, $value);
		if ($dt && $dt->format($format) === $value) {
			return $dt->format('Y-m-d');
		}
	}

	$timestamp = strtotime($value);
	if ($timestamp !== false) {
		return gmdate('Y-m-d', $timestamp);
	}

	return '';
}

/**
 * Others JSON property for affective/psychomotor grids (correct spelling).
 * Legacy data may still use "Rattings".
 */
function educare_others_ratings_key() {
	return 'Ratings';
}

/**
 * Ratings subtree from decoded Others object (prefers Ratings, falls back to Rattings).
 *
 * @param object|null $others Others object.
 * @return array|object|null Traversable category => items, or null if empty / missing.
 */
function educare_get_others_ratings_root( $others ) {
	if ( ! is_object( $others ) ) {
		return null;
	}
	foreach ( array( 'Ratings', 'Rattings' ) as $prop ) {
		if ( ! isset( $others->$prop ) ) {
			continue;
		}
		$v = $others->$prop;
		if ( null === $v || '' === $v ) {
			continue;
		}
		if ( is_array( $v ) ) {
			if ( count( $v ) > 0 ) {
				return $v;
			}
			continue;
		}
		if ( is_object( $v ) && count( get_object_vars( $v ) ) > 0 ) {
			return $v;
		}
	}
	return null;
}

/**
 * Ratings UI mode: default (management-defined lists) or skill_score (fixed 5–1 grids).
 *
 * @return string 'default'|'skill_score'
 */
function educare_get_rattings_display_mode() {
	$m = educare_check_status('rattings_display_mode');
	if ($m === false || $m === '' || $m === null) {
		return 'default';
	}
	$m = sanitize_text_field((string) $m);
	return in_array($m, array('default', 'skill_score'), true) ? $m : 'default';
}

/**
 * Built-in default ratings schema (used when Management → Ratings is empty).
 *
 * @return array<string, array{title:string, items:array<string,string>}>
 */
function educare_get_skill_rattings_schema_defaults() {
	return array(
		'AFFECTIVE_ASSESSMENT'   => array(
			'title' => 'AFFECTIVE ASSESSMENT',
			'items' => array(
				'POLITENESS'          => 'POLITENESS',
				'PUNCTUALITY'         => 'PUNCTUALITY',
				'CLASS_PARTICIPATION' => 'CLASS PARTICIPATION',
				'RELATIONSHIP'        => 'RELATIONSHIP',
				'SELF_CONTROL'        => 'SELF CONTROL',
				'HONESTY'             => 'HONESTY',
				'TEAMWORK'            => 'TEAMWORK',
			),
		),
		'PSYCHOMOTOR_ASSESSMENT' => array(
			'title' => 'PSYCHOMOTOR ASSESSMENT',
			'items' => array(
				'HAND_WRITING'     => 'HAND WRITING',
				'GAMES_SPORTS'     => 'GAMES & SPORTS',
				'CREATIVE_WRITING' => 'CREATIVE WRITING',
				'PERFORMING_ARTS'  => 'PERFORMING ARTS',
			),
		),
	);
}

/**
 * Stable storage key from a management label (group or item).
 *
 * @param string $label Human-readable text.
 * @param int    $index Zero-based index (used to disambiguate duplicate slugs).
 * @return string Non-empty uppercase key.
 */
function educare_ratings_storage_key_from_label( $label, $index = 0 ) {
	$base = strtoupper( preg_replace( '/[^A-Za-z0-9]+/', '_', trim( (string) $label ) ) );
	$base = preg_replace( '/_+/', '_', $base );
	$base = trim( $base, '_' );
	if ( $base === '' ) {
		$base = 'ITEM_' . (int) $index;
	}
	return $base;
}

/**
 * Build ratings schema from Management → Ratings (single source of truth).
 * Group keys and item keys match storage in Others.Ratings for both classic and skill_score UIs.
 *
 * @param object|array|false|null $mgmt educare_check_settings( 'Rattings' ).
 * @return array<string, array{title:string, items:array<string,string>}>
 */
function educare_build_ratings_schema_from_management( $mgmt ) {
	$out      = array();
	$defaults = educare_get_skill_rattings_schema_defaults();
	if ( ! $mgmt || ( ! is_object( $mgmt ) && ! is_array( $mgmt ) ) ) {
		return $out;
	}
	$pairs = is_object( $mgmt ) ? get_object_vars( $mgmt ) : $mgmt;
	if ( ! is_array( $pairs ) || ! count( $pairs ) ) {
		return $out;
	}
	foreach ( $pairs as $group_name => $items ) {
		$list = array();
		if ( is_array( $items ) ) {
			$list = array_values( $items );
		} elseif ( is_object( $items ) ) {
			$list = array_values( get_object_vars( $items ) );
		}
		if ( ! count( $list ) ) {
			continue;
		}
		$group_key = educare_normalize_ratings_group_for_match( $group_name );
		if ( $group_key === '' ) {
			continue;
		}
		$title = is_string( $group_name ) && $group_name !== '' ? $group_name : $group_key;
		$row   = array();
		$used  = array();

		$def_keys = array();
		if ( isset( $defaults[ $group_key ]['items'] ) && is_array( $defaults[ $group_key ]['items'] ) ) {
			$def_keys = array_keys( $defaults[ $group_key ]['items'] );
		}

		foreach ( $list as $idx => $raw ) {
			if ( ! is_string( $raw ) && ! is_numeric( $raw ) ) {
				continue;
			}
			$disp = trim( (string) $raw );
			if ( $disp === '' ) {
				continue;
			}
			if ( isset( $def_keys[ $idx ] ) ) {
				$s = $def_keys[ $idx ];
			} else {
				$ik = educare_ratings_storage_key_from_label( $disp, $idx );
				$s  = $ik;
				$n  = 0;
				while ( isset( $used[ $s ] ) ) {
					++$n;
					$s = $ik . '_' . $n;
				}
			}
			$used[ $s ] = true;
			$row[ $s ]  = $disp;
		}
		if ( count( $row ) ) {
			$out[ $group_key ] = array(
				'title' => $title,
				'items' => $row,
			);
		}
	}
	return $out;
}

/**
 * Effective ratings schema: Management list when set, otherwise built-in defaults.
 * Classic tables and skill score (5–1) both use this so storage keys stay aligned.
 *
 * @return array<string, array{title:string, items:array<string,string>}>
 */
function educare_get_skill_rattings_schema() {
	$mgmt = educare_check_settings( 'Rattings' );
	$from = educare_build_ratings_schema_from_management( $mgmt );
	return count( $from ) ? $from : educare_get_skill_rattings_schema_defaults();
}

/**
 * POST value for one ratings cell (canonical keys plus legacy Management key paths).
 *
 * @param string      $group_key   Canonical group key, e.g. AFFECTIVE_ASSESSMENT.
 * @param string      $item_key    Canonical item key, e.g. POLITENESS.
 * @param string      $group_title Original management group title (optional).
 * @param string      $item_label  Human item label from management (optional).
 * @return string
 */
function educare_ratings_cell_post_value( $group_key, $item_key, $group_title = '', $item_label = '' ) {
	$roots = array( educare_others_ratings_key(), 'Rattings' );
	$pairs = array( array( $group_key, $item_key ) );
	if ( $group_title !== '' && $group_title !== $group_key ) {
		$pairs[] = array( $group_title, $item_key );
	}
	if ( $item_label !== '' && $item_label !== $item_key ) {
		$pairs[] = array( $group_key, $item_label );
		if ( $group_title !== '' ) {
			$pairs[] = array( $group_title, $item_label );
		}
	}
	foreach ( $roots as $rk ) {
		foreach ( $pairs as $p ) {
			list( $gk, $ik ) = $p;
			if ( isset( $_POST['Others'][ $rk ][ $gk ][ $ik ] ) ) {
				return sanitize_text_field( wp_unslash( $_POST['Others'][ $rk ][ $gk ][ $ik ] ) );
			}
		}
	}
	return '';
}

/**
 * Current POST value for one skill ratings cell (1–5), or empty string.
 *
 * @param string $group_key Group key, e.g. AFFECTIVE_ASSESSMENT.
 * @param string $item_key  Item key, e.g. POLITENESS.
 * @return string
 */
function educare_skill_rattings_post_value( $group_key, $item_key ) {
	return educare_ratings_cell_post_value( $group_key, $item_key, '', '' );
}

/**
 * Ratings subgroup object/array under canonical or legacy group name.
 *
 * @param array|object $r           Ratings root from Others.
 * @param string       $group_key   Canonical group key.
 * @return array|object|null
 */
function educare_ratings_get_group_node( $r, $group_key ) {
	if ( ! is_object( $r ) && ! is_array( $r ) ) {
		return null;
	}
	$want = educare_normalize_ratings_group_for_match( $group_key );
	if ( is_object( $r ) ) {
		if ( isset( $r->$group_key ) ) {
			return $r->$group_key;
		}
		foreach ( get_object_vars( $r ) as $k => $v ) {
			if ( educare_normalize_ratings_group_for_match( $k ) === $want ) {
				return $v;
			}
		}
	} else {
		if ( isset( $r[ $group_key ] ) ) {
			return $r[ $group_key ];
		}
		foreach ( $r as $k => $v ) {
			if ( educare_normalize_ratings_group_for_match( (string) $k ) === $want ) {
				return $v;
			}
		}
	}
	return null;
}

/**
 * Scalar value for one item under a ratings group (canonical key, label, or case-insensitive match).
 *
 * @param array|object|null $g          Group node.
 * @param string            $item_key   Canonical item key.
 * @param string            $item_label Management label (optional).
 * @return string
 */
function educare_ratings_get_item_scalar( $g, $item_key, $item_label = '' ) {
	if ( null === $g || ( ! is_object( $g ) && ! is_array( $g ) ) ) {
		return '';
	}
	$candidates = array( $item_key );
	if ( $item_label !== '' && $item_label !== $item_key ) {
		$candidates[] = $item_label;
	}
	foreach ( $candidates as $c ) {
		if ( is_object( $g ) && isset( $g->$c ) && is_scalar( $g->$c ) ) {
			return sanitize_text_field( (string) $g->$c );
		}
		if ( is_array( $g ) && isset( $g[ $c ] ) && is_scalar( $g[ $c ] ) ) {
			return sanitize_text_field( (string) $g[ $c ] );
		}
	}
	$want = array();
	foreach ( $candidates as $c ) {
		$want[] = strtolower( (string) $c );
	}
	if ( is_object( $g ) ) {
		foreach ( get_object_vars( $g ) as $k => $v ) {
			if ( is_scalar( $v ) && in_array( strtolower( (string) $k ), $want, true ) ) {
				return sanitize_text_field( (string) $v );
			}
		}
	} else {
		foreach ( $g as $k => $v ) {
			if ( is_scalar( $v ) && in_array( strtolower( (string) $k ), $want, true ) ) {
				return sanitize_text_field( (string) $v );
			}
		}
	}
	return '';
}

/**
 * Stored ratings value from Others JSON (classic text or skill 1–5).
 *
 * @param object      $others     Others object (decoded).
 * @param string      $group_key  Canonical group key.
 * @param string      $item_key   Canonical item key.
 * @param string      $item_label Optional management label for legacy JSON keys.
 * @return string
 */
function educare_skill_rattings_stored_value( $others, $group_key, $item_key, $item_label = '' ) {
	$r = educare_get_others_ratings_root( $others );
	if ( null === $r ) {
		return '';
	}
	$g = educare_ratings_get_group_node( $r, $group_key );
	return educare_ratings_get_item_scalar( $g, $item_key, $item_label );
}

/**
 * Normalize a ratings group name for matching schema keys to management list keys.
 *
 * @param string $name Group title or key (e.g. "AFFECTIVE ASSESSMENT", AFFECTIVE_ASSESSMENT).
 * @return string Uppercase, spaces collapsed to single underscores.
 */
function educare_normalize_ratings_group_for_match( $name ) {
	$s = strtoupper( preg_replace( '/\s+/', '_', trim( (string) $name ) ) );
	$s = preg_replace( '/_+/', '_', $s );
	return trim( $s, '_' );
}

/**
 * Skill score mode: use Management → Ratings labels on the report while values stay keyed by schema.
 *
 * @param object|array|false|null $mgmt Result of educare_check_settings( 'Rattings' ).
 * @param string                  $schema_group_key e.g. AFFECTIVE_ASSESSMENT.
 * @param array                   $schema_group Schema block with title + items.
 * @return array Associative with keys 'title' (string) and 'items' (item_key => display label).
 */
function educare_skill_ratings_group_display_meta( $mgmt, $schema_group_key, array $schema_group ) {
	$default_title = isset( $schema_group['title'] ) ? (string) $schema_group['title'] : (string) $schema_group_key;
	$items_schema  = isset( $schema_group['items'] ) && is_array( $schema_group['items'] ) ? $schema_group['items'] : array();

	$labels = $items_schema;
	$title  = $default_title;

	if ( ! $mgmt || ( ! is_object( $mgmt ) && ! is_array( $mgmt ) ) ) {
		return array(
			'title' => $title,
			'items' => $labels,
		);
	}

	$pairs = is_object( $mgmt ) ? get_object_vars( $mgmt ) : $mgmt;
	if ( ! is_array( $pairs ) ) {
		return array(
			'title' => $title,
			'items' => $labels,
		);
	}

	$want = educare_normalize_ratings_group_for_match( $schema_group_key );

	foreach ( $pairs as $group_name => $items ) {
		if ( educare_normalize_ratings_group_for_match( $group_name ) !== $want ) {
			continue;
		}

		$title = is_string( $group_name ) && $group_name !== '' ? $group_name : $default_title;

		$list = array();
		if ( is_array( $items ) ) {
			$list = array_values( $items );
		} elseif ( is_object( $items ) ) {
			$list = array_values( get_object_vars( $items ) );
		}

		$keys = array_keys( $items_schema );
		foreach ( $keys as $idx => $sk ) {
			if ( isset( $list[ $idx ] ) && ( is_string( $list[ $idx ] ) || is_numeric( $list[ $idx ] ) ) && trim( (string) $list[ $idx ] ) !== '' ) {
				$labels[ $sk ] = (string) $list[ $idx ];
			}
		}
		break;
	}

	return array(
		'title' => $title,
		'items' => $labels,
	);
}

/**
 * Save handler + markup: Educare Settings → Results System → Ratings layout.
 *
 * @return void
 */
function educare_settings_rattings_display_mode() {
	global $wpdb;
	$table   = $wpdb->prefix . 'educare_settings';
	$query   = $wpdb->prepare( "SELECT * FROM $table WHERE list = %s", 'Settings' );
	$search  = $wpdb->get_results( $query );
	if ( ! $search ) {
		return;
	}
	foreach ( $search as $print ) {
		$data = json_decode( $print->data );
		$id   = $print->id;
	}
	$target = 'rattings_display_mode';

	if ( isset( $_POST['educare_update_settings_status'] ) && isset( $_POST[ $target ] ) ) {
		$val = sanitize_text_field( wp_unslash( $_POST[ $target ] ) );
		if ( ! in_array( $val, array( 'default', 'skill_score' ), true ) ) {
			$val = 'default';
		}
		if ( ! is_object( $data ) ) {
			$data = new stdClass();
		}
		$data->$target = $val;
		$wpdb->update(
			$table,
			array( 'data' => wp_json_encode( $data ) ),
			array( 'ID' => $id )
		);
	}

	$current = 'default';
	if ( is_object( $data ) && property_exists( $data, $target ) && $data->$target !== '' && $data->$target !== false ) {
		$current = (string) $data->$target;
	}
	if ( ! in_array( $current, array( 'default', 'skill_score' ), true ) ) {
		$current = 'default';
	}
	?>
	<div class="educare-settings">
		<div class="title">
			<h3><?php esc_html_e( 'Ratings layout', 'educare' ); ?></h3>
			<p class="comments"><?php esc_html_e( 'Both options use the same list from Management → Ratings: classic mode uses one text field per item; skill score mode uses a 5–1 grid. Stored keys match so you can switch layouts without losing data.', 'educare' ); ?></p>
		</div>
		<div style="padding:0 0 12px 0;">
			<label for="<?php echo esc_attr( $target ); ?>" class="screen-reader-text"><?php esc_html_e( 'Ratings layout', 'educare' ); ?></label>
			<select name="<?php echo esc_attr( $target ); ?>" id="<?php echo esc_attr( $target ); ?>">
				<option value="default" <?php selected( $current, 'default' ); ?>><?php esc_html_e( 'Classic: one text field per rating item', 'educare' ); ?></option>
				<option value="skill_score" <?php selected( $current, 'skill_score' ); ?>><?php esc_html_e( 'Skill score: 5–1 grid per item (same list)', 'educare' ); ?></option>
			</select>
		</div>
	</div>
	<?php
}

/**
 * Admin HTML: skill score ratings tables (5–1 radios with checkmark style).
 *
 * @param string $id_prefix Optional unique prefix for input ids (required when multiple tables on one page, e.g. bulk All Results edit).
 * @return void
 */
function educare_render_skill_rattings_admin_tables( $id_prefix = '' ) {
	$schema = educare_get_skill_rattings_schema();
	$scores = array( '5', '4', '3', '2', '1' );
	$id_prefix = $id_prefix ? sanitize_title( (string) $id_prefix ) . '_' : '';
	echo '<style>
	.educare-skill-rattings-admin .educare-skill-rattings-table thead th { background:#cfe8e8; font-weight:700; text-align:center; border:1px solid #9cc; }
	.educare-skill-rattings-admin .educare-skill-rattings-table td { border:1px solid #ccc; vertical-align:middle; }
	.educare-skill-rattings-admin .educare-skill-rattings-table td.skill-label { font-weight:600; text-transform:none; }
	.educare-skill-rattings-admin .educare-skill-rattings-table td.skill-score-cell { text-align:center; padding:6px 4px; }
	.educare-skill-rattings-admin .educare-skill-score-box { position:relative; display:flex; align-items:center; justify-content:center; min-height:28px; cursor:pointer; }
	.educare-skill-rattings-admin .educare-skill-score-box input[type=radio] { position:absolute; opacity:0; width:0; height:0; margin:0; }
	.educare-skill-rattings-admin .educare-skill-score-box .educare-skill-score-vis { position:relative; width:20px; height:20px; border:1px dashed #999; display:block; box-sizing:border-box; background:#fff; }
	.educare-skill-rattings-admin .educare-skill-score-box input:focus + .educare-skill-score-vis { outline:2px solid #2271b1; outline-offset:1px; }
	.educare-skill-rattings-admin .educare-skill-score-box input:checked + .educare-skill-score-vis::after { content:"\\2713"; position:absolute; left:50%; top:50%; transform:translate(-50%,-52%); font-size:13px; font-weight:700; line-height:1; color:#000; }
	</style>';
	echo '<div class="educare-skill-rattings-admin">';
	$mgmt_ratings = educare_check_settings( 'Rattings' );
	foreach ( $schema as $group_key => $group ) {
		$meta = educare_skill_ratings_group_display_meta( $mgmt_ratings, $group_key, $group );
		echo '<div class="table_container rattings-table-wrapper" style="margin-bottom:16px;">';
		echo '<table class="grade_sheet list rattings-table educare-skill-rattings-table"><thead><tr>';
		echo '<th style="width:48px;">' . esc_html__( 'No.', 'educare' ) . '</th>';
		echo '<th style="text-align:left;">' . esc_html( $meta['title'] ) . '</th>';
		foreach ( $scores as $sc ) {
			echo '<th style="width:52px;">' . esc_html( $sc ) . '</th>';
		}
		echo '</tr></thead><tbody>';
		$no = 1;
		foreach ( $meta['items'] as $item_key => $item_label ) {
			$fname = 'Others[' . educare_others_ratings_key() . '][' . $group_key . '][' . $item_key . ']';
			$cur   = educare_ratings_cell_post_value( $group_key, $item_key, $meta['title'], $item_label );
			echo '<tr>';
			echo '<td>' . esc_html( (string) $no++ ) . '</td>';
			echo '<td class="skill-label">' . esc_html( $item_label ) . '</td>';
			foreach ( $scores as $sc ) {
				$id = $id_prefix . 'sr_' . sanitize_title( $group_key . '_' . $item_key . '_' . $sc );
				echo '<td class="skill-score-cell"><label class="educare-skill-score-box" for="' . esc_attr( $id ) . '">';
				echo '<input type="radio" id="' . esc_attr( $id ) . '" name="' . esc_attr( $fname ) . '" value="' . esc_attr( $sc ) . '" ' . checked( $cur, $sc, false ) . ' />';
				echo '<span class="educare-skill-score-vis" aria-hidden="true"></span>';
				echo '</label></td>';
			}
			echo '</tr>';
		}
		echo '</tbody></table></div>';
	}
	echo '</div>';
}

/**
 * Column keys hidden from the report card grade sheet when “Hide term columns on grade sheet” is on.
 * CA columns (term1, term2, term3, …) stay visible; only full-term 100% and cumulative breakdown columns are hidden.
 * Display-only; calculations still use these values.
 *
 * @param string $key Template field key (e.g. First_Term_100, Cumulative_Average_100).
 * @return bool
 */
function educare_is_grade_sheet_term_breakdown_column_key( $key ) {
	$key = (string) $key;
	if ( preg_match( '/^Cumulative_Average/i', $key ) ) {
		return true;
	}
	return in_array(
		$key,
		array( 'First_Term_100', 'Second_Term_100', 'Third_Term_100' ),
		true
	);
}

/**
 * Remove term breakdown columns from grade sheet display when the setting is enabled.
 * Does not change stored data or auto/cumulative logic elsewhere.
 *
 * @param array $terms Template fields array from educare_get_template_data().
 * @return array
 */
function educare_filter_template_terms_for_grade_sheet_display( $terms ) {
	if ( ! is_array( $terms ) ) {
		return $terms;
	}
	if ( ! function_exists( 'educare_check_status' ) || educare_check_status( 'grade_sheet_hide_term_breakdown_columns' ) !== 'checked' ) {
		return $terms;
	}
	$out = array();
	foreach ( $terms as $key => $info ) {
		if ( educare_is_grade_sheet_term_breakdown_column_key( $key ) ) {
			continue;
		}
		$out[ $key ] = $info;
	}
	return $out;
}


/** =====================( Functions Details )======================
 * For check settings status
 * 
 * * Usage example: educare_check_status('confirmation');
 * For checking settings status, if specific settings is enable return{checked}. or disabled return{unchecked}.
 * 
 * Cunenty there are 18 settings status support
 * @see educare_add_default_settings()
 * @link https://github.com/FixBD/Educare/blob/FixBD/includes/database/default-settings.php
 * 
 * Name	============= 	Default	 ===	Details =================
 * 1. confirmation 	 		checked				for delete confirmation
 * 2. guide			  	 		checked				for helps (guidelines) pop-up
 * 3. photos 	 			  	checked				for students photos
 * 4. auto_results 	 		checked				for auto results calculation
 * 5. delete_subject		checked				for delete subject with results
 * 6. clear_field 		 	checked				for delete extra field with results
 * 7. display 		 	 		array()				for modify Name, Roll and Regi number (@since 1.2.0)
 * 8. grade_system 			array()				for grading systems or custom rules (@since 1.2.0)
 * and more..
 * 
 * for check current status =>
 * 1. educare_check_status('confirmation');
 * 2. educare_check_status('guide');
 * 3. educare_check_status('photos');
 * 4. educare_check_status('auto_results');
 * 5. educare_check_status('delete_subject');
 * 6. educare_check_status('clear_field');
 * 7. educare_check_status('Name', true); // true because, this is an array
 * 
 * Above callback function return current status => checked or unchecked

 * @since 1.0.0
 * @last-update 1.2.0
 * 
 * @param string $target	Select specific key and get value
 * @param bull $display	Select specific key with array
 * 
 * @return string
 */
function educare_check_status($target = null, $display = null) {
	global $wpdb;
	$table = $wpdb->prefix."educare_settings";
   
	$search = $wpdb->get_results(
    $wpdb->prepare("SELECT * FROM $table WHERE list = %s", 'Settings')
	);
	
	if ($search) {
		
		foreach ( $search as $print ) {
			$data = $print->data;
			$data = json_decode($data);
			// $id = $print->id;

			if (empty($target)) {
				return $data;
			}
		}
		
		if ($display) {
			$status = 'unchecked';
			
			if (isset($data->display)) {
				if (property_exists($data->display, $target)) {
					$name = $data->display->$target;
					$value = $name->title;
					$status = $name->status;
				}
			}

			if ($status == 'checked') {
				return $value;
			} else {
				return false;
			}
		} else {
			if ($data) {
				if (property_exists($data, $target)) {
					return $data->$target;
				} else {
					return false;
				}
			} else {
				return false;
			}
		}
	}
}



/**
 * Educare settings data
 * 
 * @since 1.2.0
 * @last-update 1.2.4
 * 
 * @param string $list					Class, Group, Setting, Exam, Year, Extra_field
 * @param string $target				for specific data
 * 
 * @return array|bool
 */
function educare_check_settings($list, $target = null) {
	global $wpdb;
	$table = $wpdb->prefix."educare_settings";
   
	$search = $wpdb->get_results(
    $wpdb->prepare("SELECT * FROM $table WHERE list = %s", $list)
	);
	
	if ($search) {
		
		foreach ( $search as $print ) {
			$data = $print->data;
			$data = json_decode($data);
			// $id = $print->id;

			if (empty($target)) {
				return $data;
			}
		}
		
		if ($target) {
			if (property_exists($data, $target)) {
				return $data->$target;
			} else {
				return false;
			}
		}
	} else {
		return false;
	}
}



/**
 * Notify user if anythink wrong in educare (database)
 * 
 * @since 1.2.0
 * @last-update 1.2.4
 * 
 * @param bool $fix_form		to get database update form
 * @param string $db				for specific database
 * 
 * @return void|HTML
 */
function educare_database_error_notice($fix_form = null, $db = null) {
	echo '<div class="educare_post">';

	if ($fix_form) {
		echo '<div class="logo"><img src="'.esc_url(EDUCARE_URL."assets/img/educare.svg").'" alt="Educare"/></div>';

		if (isset($_POST['update_educre_database'])) {
			// check if user access this request
			educare_check_access('settings');

			global $wpdb;
			$database = array (
				'educare_settings',
				'educare_results',
				'educare_students',
				'educare_marks',
			);

			if ($db == 'educare_settings') {

				foreach ($database as $edb) {
					$edb = sanitize_text_field( $edb );
					$remove = $wpdb->prefix.$edb;
					$wpdb->query( "DROP TABLE $remove" );
				}

				// Recreate tables and insert plugin default rows (custom settings/results/students/marks are not preserved).
				educare_database_table();
				
			} else {
				$edb = sanitize_text_field( $db );
				$edb = $wpdb->prefix.$edb;
				$wpdb->query( "DROP TABLE $edb" );
				educare_database_table($db);
			}
			
			echo '<div class="notice notice-success is-dismissible"><p>'.
				sprintf(
					__(
						'Successfully updated (Educare) database. Click here to <a href="%s">Start</a>.',
						'educare'
					),
					esc_url($_SERVER["REQUEST_URI"])
				)
			.'</p></div>';
		} else {
			?>
			<form class="add_results" action="<?php echo esc_url($_SERVER['REQUEST_URI']); ?>" method="post">
				<div class="content">
					<?php
					echo sprintf(
						__(
							'<b>Database Update Required</b><p>Your current (Educare) database is old or corrupt, you need to update database to run new version <b>%s</b> of educare.</p><p><strong>Warning:</strong> The button below <strong>drops</strong> the Educare settings, results, students, and marks tables and reinstalls <em>default</em> data. Export or back up first. Missing metadata after a manual SQL import is usually fixed automatically; reload this page before using the button.</p><p><strong>Please note:</strong> You should backup your (Educare) database before updating to this new version (only for v1.0.2 or earlier users).</p>',
							'educare'
						),
						esc_html( EDUCARE_VERSION )
					)
					?>
					<button class="button" name="update_educre_database"><?php _e('Update Educare Database', 'educare');?></button>
				</div>
			</form>
			<?php
		}
	} else {
		echo '<div class="notice notice-error is-dismissible"><p>'.sprintf(__(
			'Oops! Something went wrong. Please visit (Educare) settings or <a href="%s">click here to fix</a>.',
			'educare'
		), esc_url(admin_url('admin.php?page=educare-settings'))).'</p></div>';
	}
	echo '<div>';
}



/**
 * Delete confirmation
 * 
 * Pop-up delete/remove confirmation if {confirmation} status is => checked.
 * 
 * For example, when users delete/remove a Subject, like - Science. this function pop-up (alart) the user like this - You want to remove 'Science' from the 'Subject' list. Are you sure?.
 * 
 * Simple but powerful!
 * 
 * @since 1.0.0
 * @last-update 1.0.0
 * 
 * @param string $list				Specific keys value: Subject/Class/Exam/Year/Extra Field...
 * @param string $content			Specific keys value
 * @param string|int $year		Specific keys value
 * 
 * @return string
 */

function educare_confirmation($list, $content = null, $year = null) {
	if (educare_check_status('confirmation') == 'checked') {
		if ($content) {
			if ($list == 'remove_results') {
				if (empty($year)) {
					$message = "Are you sure to delete all results of the ".esc_html($content)."? It will delete all session results.";
					echo "onclick='return confirm(".' " '.esc_js( $message ).' " '.")' ";
				} else {
					$message = "Are you sure to delete all results of the ".esc_html($content)." in ".esc_html($year)." ? It will delete only your selected year (".esc_html($year).") results.";
					echo "onclick='return confirm(".' " '.esc_js( $message ).' " '.")' ";
				}
			} else {
				$message = "You want to remove ".esc_html($content)." from the ".esc_html($list)." list. Are you sure?";
				echo "onclick='return confirm(".' " '.esc_js( $message ).' " '.")' ";
			}
		} else {
			return "onclick='return confirm(".' " '.esc_js( $list ).' " '.")' ";
		}
	}
}



/**
 * Function for educare smart guideline
 * 
 * @since 1.0.0
 * @last-update v1.2.2
 * 
 * @param string $guide	  Specific string/msgs
 * @param string $details	Specific var/string
 * 
 *	@return string|html
 */

function educare_guide_for($guide, $details = null, $success = true) {
	if (educare_check_status('guide') == 'checked') {
		$url = '/wp-admin/admin.php?page=educare-management&';

		if ($guide == 'add_class') {
			$guide = sprintf(
				__(
					"Do you want to add more <b>Class</b>, <b>Exam</b> or <b>Year</b>? Click here to add <a href='%s' target='_blank'>Class</a>, <a href='%s' target='_blank'>Exam</a> or <a href='%s' target='_blank'>Year</a>.",
					'educare'
				),
				esc_url($url . 'Class'),
				esc_url($url . 'Exam'),
				esc_url($url . 'Year')
			);
		}
		
		if ($guide == 'add_extra_field') {
			$guide = sprintf(
				__(
					"Click here to <a href='%s' target='_blank'>Add More Fields</a>.",
					'educare'
				),
				esc_url($url . 'Extra_field')
			);
		}
		
		if ($guide == 'add_subject') {
			$guide = sprintf(
				__(
					"Click here to <a href='%s' target='_blank'>Add More Subject</a>. You can also disable, hide and control one or more of these marks term from <a href='%s' target='_blank'>Card Settings</a>.",
					'educare'
				),
				esc_url($url . 'Subject'),
				esc_url('/wp-admin/admin.php?page=educare-settings&menu=Card_Settings')
			);
		}
		
		if ($guide == 'optinal_subject') {
			$guide = __("If this student has an optional subject, then select optional subject. otherwise ignore it.<br><b>Note: It's important, when students will have a optional subject</b>.", 'educare');
		}

		if ($guide == 'display_msgs') {
			$guide = __("It is not possible to deactivate both (<b>Regi number or Roll number</b>). Because, it is difficult to find students without roll or regi number. So, you need to deactivate one of these (Regi or Roll Number). If your system has one of these, you can select it. Otherwise, it is better to have both selected (<b>Recommended</b>).", 'educare');
		}

		if ($guide == 'db_error') {
			$guide = __("Something went wrong! Please fix it, Otherwise some of our plugin settings will be not work properly. So, please contact to your developer for solve this issue. Make sure to alabled educare <b>(AI) Problem Detection</b> options. Also, you can go to plugin (Educare) settings and press <b>Reset Settings</b> to fix this error. Hope you understand.", 'educare');
		}

		if ($success) {
			$success = 'success';
		} else {
			$success = 'error';
		}

		return "<div class='notice notice-".esc_attr( $success )." is-dismissible'><p>".wp_kses_post($guide)."</p></div>";
	}
}



/**
 * Display a message notice to the user.
 *
 * This function displays a message notice to the user in the WordPress admin area.
 *
 * @param string $msg The message content to display.
 * @param bool $success Whether the message is a success message (default: true).
 * @param bool $sticky Whether the notice should be sticky (default: true).
 * @return string The HTML markup for the notice.
 */
function educare_show_msg($msg, $success = true, $sticky = true) {
	if (educare_check_status('guide') == 'checked') {
		// Determine the notice type based on $success
		$notice_type = $success ? 'success' : 'error';

		if ($sticky) {
			// Create a sticky notice with a dismiss button
			return "<div class='sticky_msg'><div class='notice notice-{$notice_type} is-dismissible'><p>" . wp_kses_post($msg) . "</p><button class='notice-dismiss'></button></div></div>";
		} else {
			// Create a non-sticky notice
			return "<div class='notice notice-{$notice_type} is-dismissible'><p>" . wp_kses_post($msg) . "</p></div>";
		}
	}
}




/**
 * display result value
 * 
 * Usage example: educare_value('Bangla', 1);
 * Simple but super power!
 * Without this function result system is gone!!!!!
 * 
 * @since 1.0.0
 * @last-update 1.4.0
 * 
 * @param string $list					Select object array
 * @param int $id								Select specific database rows by id
 * @param int $arr							If selected data is arr|object
 * @param bool $add_students		if data for students
 * 
 * @return string|int|float|bool / database value
 */

function educare_value($list, $id, $arr = null, $add_students = null) {
	global $wpdb, $import_from;
	
	if ($add_students or $import_from) {
		$table_name = $wpdb->prefix . 'educare_students';
	} else {
		$table_name = $wpdb->prefix . 'educare_results';
	}

	$query = $wpdb->prepare( "SELECT * FROM $table_name WHERE id = %d", $id );
	$educare_results = $wpdb->get_results($query);
	
	if ($educare_results) {
		$value = '';
		
		foreach($educare_results as $print) {
			if (property_exists($print, $list)) {
				$value = $print->$list;
			}
		}
		
		if ($arr) {
			$value = json_decode($value, true);

			// Chek if key exist or not. Otherwise its show an error
			if (is_array($value)) {
				if (key_exists($arr, $value)) {
					return $value[$arr];
				}
			}

		} else {
			return $value;
		}
	}
}



/**
 * Display content options
 * Usage example: educare_get_options('Class', $Class);
 * 
 * it's only return <option>...</option>. soo, when calling this function you have must add <select>...</select> (parent) tags before and after.
 * 
 * Example:
		echo '<select id="Class" name="Class" class="fields">';
			echo '<option value="0">Select Class</option>';
			educare_get_options('Class', $Class)
		echo '</select>';
		
		echo '<select id="Class" name="Exam" class="fields">';
			echo '<option value="0">Select Class</option>';
			educare_get_options('Exam', $Exam)
		echo '</select>';
 * 
 * @since 1.0.0
 * @last-update 1.2.0
 * 
 * @param string $list			Specific string
 * @param int|string $id		Specific var
 * 
 * @return string
 */

function educare_get_options($list, $id, $selected_class = null, $add_students = null) {
	global $wpdb;
	$table = $wpdb->prefix."educare_settings";
	
	if ($list == 'Subject' or $list == 'optinal') {
		$query = $wpdb->prepare( "SELECT * FROM $table WHERE list = %s", 'Class' );
	} else {
		$query = $wpdb->prepare( "SELECT * FROM $table WHERE list = %s", $list );
	}

	$results = $wpdb->get_results($query);
	
	if ($results) {
		
		foreach ( $results as $print ) {
			$results = $print->data;
			// $subject = ["Class", "Regi_No", "Roll_No", "Exam", "Name"];

			if ($list == 'Class' or $list == 'Group' or $list == 'Rattings') {
				$results = json_decode($results, true);
				$cls = array();
				
				// COMPLETE ACCESS CONTROL: Filter classes based on user permissions
				if ($list == 'Class' && function_exists('educare_get_user_accessible_classes')) {
					$accessible_classes = educare_get_user_accessible_classes();
					$normalized_accessible = array_map(function($c) {
						return strtolower(trim((string) $c));
					}, (array) $accessible_classes);
					
					foreach ( $results as $class => $sub ) {
						// Only show classes the user can access (case/space-insensitive match)
						if (in_array(strtolower(trim((string) $class)), $normalized_accessible, true)) {
							$cls[] = $class;
						}
					}
				} else {
					// For non-Class lists, show all options
					foreach ( $results as $class => $sub ) {
						$cls[] = $class;
					}
				}
				
				$results = json_encode($cls);
			}
			
			if ($list == 'Subject' or $list == 'optinal') {
				$results = json_decode($results, true);

				if (!$selected_class) {
					// Auto select first class if not selecet
					// Getting the first class name
					foreach ( $results as $class => $sub) {
						// Get the class
						$selected_class = $class;
						// break to loops!
						break;
					}
				}

				if (key_exists($selected_class, $results)) {
					$results = $results[$selected_class];
				}
				
				if (key_exists('select_subject', $_POST)) {
					$results = array_merge($results, $_POST['select_subject']);
				} else {
					$all_subject = educare_value('Subject', $id, '', $add_students);
					$all_subject =  json_decode($all_subject, true);

					if (isset($_POST['Group'])) {
						$Group = sanitize_text_field($_POST['Group']);
					} else {
						$Group = educare_value('Group', $id, '', $add_students);
					}
					
					if ($Group) {
						$all_group = educare_demo_data('Group');

						if (property_exists($all_group, $Group)) {
							$Group = $all_group->$Group;
							
							if ($all_subject) {
								foreach ($Group as $sub) {
									if (key_exists($sub, $all_subject)) {
										array_push($results, $sub);
									}
								}
							}
						}
						
					}
					
				}
				
				$cls = array();

				if ($results) {
					foreach ( $results as $class) {
						$cls[] = $class;
					}
				}

				$results = json_encode($cls);

			}

			$results = json_decode($results);
			$results = str_replace(' ', '_', $results);
			
		}
	}
	
	$serial = 0;
	
	if ($results) {
		
		foreach ( $results as $print ) {
			$display = str_replace('_', ' ', $print);
			$name = $print;
			$type = $print;
			
			if ($list == 'Extra_field') {
				$display = substr(strstr($display, ' '), 1);
				$name = str_replace(' ', '_', $display);
				
				if ($id == 'add') {
					$value = sanitize_text_field($_POST[$name]);
				} else {
					if ($add_students) {
						$value = sanitize_text_field(educare_value('Details', $id, $name, true));
					} else {
						$value = sanitize_text_field(educare_value('Details', $id, $name));
					}
				}
				
				$type = strtok($print, '_');
				
				if (empty($value)) {
					$placeholder = "Enter Students ".str_replace('_', ' ', $display)."";
				}
				if (!empty($value)) {
					$placeholder = '';
				}
			
				?>
				<div class="wrap-input">
					<span class="input-for"><?php echo esc_html($display);?>:</span>
					<label for="<?php echo esc_attr($name);?>" class="labels" id="<?php echo esc_attr($name);?>"></label>
					<input type="<?php echo esc_attr($type);?>" name="<?php echo esc_attr($name);?>" class="fields" value="<?php echo esc_attr($value);?>" placeholder="<?php echo esc_attr("$value$placeholder");?>">
					<span class="focus-input"></span>
				</div>
				<?php
			}
			
			
			if ($id == 'add') {
				$value = sanitize_text_field($_POST[$name]);
			} else {

				if ($list == 'Subject' or $list == 'optinal') {
					$value = sanitize_text_field(educare_value('Subject', $id, $name, $add_students));
				} else {
					$value = sanitize_text_field(educare_value('Details', $id, $name, $add_students));
				}
				
			}
			
			if ($list == 'Subject') {

				if (isset($_POST[$name])) {
					$value = sanitize_text_field($_POST[$name]);
				}
				
				$optinal = substr(strstr($value, ' '), 1);
						
				if ($optinal != false) {
					$value = $optinal;
				}
				
				if (empty($value)) {
					$placeholder = "0.0";
				}
				if (!empty($value)) {
					$placeholder = '';
				}

				if (educare_check_status('auto_results') == 'checked') {
					$disabled = 'disabled';
				} else {
					$disabled = 'disabled';
				}
				
				?>
				<tr>
					<td><?php echo esc_html($serial+=1);?></td>
					<td><?php echo esc_html($display);?></td>
					
					<?php 
					if ($add_students) {
						echo '<input type="hidden" name="'.esc_attr($name).'">';
					} else {
						?>
						<td><label for="<?php echo esc_attr($name);?>" class="mylabels" id="<?php esc_attr($name);?>"></label>
						<input id="<?php echo esc_attr($name);?>" type="number" name="<?php echo esc_attr($name);?>" class="myfields" value="<?php echo esc_attr($value);?>" placeholder="<?php echo esc_attr("$value $placeholder");?>" step="any"></td>
						
						<td><input type="number" name="grade[]" class="myfields" value="<?php echo esc_attr(educare_letter_grade($value, true));?>" placeholder="auto" step="any" <?php echo esc_attr($disabled);?>></td>
						<?php
					}
					?>
					
				</tr>
				<?php
			}
			
			if ($list == 'optinal') {

				if (isset($_POST[$name])) {
					$value = sanitize_text_field($_POST[$name]);
				}

				if (strpos($value, ' ')) {
					$selected = 'selected';
					$checked = '✓';
				} else {
					$selected = $checked = '';
				}
					
				echo '<option value="'.esc_attr($display).'" '.esc_attr($selected).'>'.esc_html($display).' '.esc_html($checked).'</option>';
				
			}
			
			if ($list == 'Class' or $list == 'Group' or $list == 'Exam' or $list == 'Year') {
				$selected = '';
				$check = "";
				if ($id == $display) {
					$selected = 'selected';
					$check = '✓';
				}
				echo '<option value="'.esc_attr($display).'" '.esc_attr($selected).'>'.esc_html($display).''.esc_html($check).'</option>';
			}
			
		}
	} else {
		if ($list == 'Subject') {
			?>
			<tr>
				<td colspan='4'><div class='notice notice-error is-dismissible'>
					<p>Currently, you don't have added any subject in this class (<?php echo esc_html($selected_class);?>). <?php echo "<a href='".esc_url('/wp-admin/admin.php?page=educare-management&Subject')."' target='_blank'>Click here</a>";?> to add subject or <a href='#Class'>Change Class</a></p>
				</div></td>
			</tr>
			<?php
		} else {
			// echo "<div class='notice notice-error is-dismissible'><p>Currently, You don't have added any ".esc_html(str_replace('_', ' ', $list))." Please, <a href='".esc_url("/wp-admin/admin.php?page=educare-management&$list")."' target='_blank'>Click Here</a> to add ".esc_html(str_replace('_', ' ', strtolower($list))).".</p></div>";

			echo "<option value=''><div class='notice notice-error is-dismissible'><p>".__('Empty', 'educare')."</p></div><option>";
		}
	}
	
}



/**
 * function for all subject
 * usage => for html option
 * echo '<select name="">';
 * echo educare_get_all_subject(true);
 * echo '</select>';
 * 
 * usage => for retrn array
 * educare_get_all_subject();
 * 
 * @param bool $options 			for return subject with html option structure
 * @return mixed
 * @since 1.4.2
 * @last-update 1.4.2
 * 
 */
 function educare_get_all_subject($options = false, $selected_sub = array()) {
	$class = educare_get_data('Class');
	$group = educare_get_data('Group');

	$subject = array();

	// get class wise subject
	if ($class) {
		foreach ($class as $class_name) {
			$sub = educare_get_data('Class', $class_name);
			if ($sub) {
				$subject = array_unique(array_merge($subject, $sub));
			}
		}
	}

	// get group wise subject
	if ($group) {
		foreach ($group as $group_name) {
			$sub = educare_get_data('Group', $group_name);
			if ($sub) {
				$subject = array_unique(array_merge($subject, $sub));
			}
		}
	}

	if ($options) {
		if ($subject) {
			$options = '';

			// $selected_sub = array();
			if (isset($_POST['Subject'][0]['all'])) {
				$selected_sub = $_POST['Subject'][0]['all'];
			}

			foreach ($subject as $value) {
				// keep selected subject
				$is_selected = in_array($value, $selected_sub);
				$options .= '<option value="' . esc_attr($value) . '" ' . selected($is_selected, true, false) . '>' . esc_html($value) . '</option>';
			}

			return $options;
		}
	} else {
		return $subject;
	}
}



/**
 * Get specific class subject
 * 
 * Usage example: educare_get_options_for_subject('Class 6', $Subject);
 * it's only return <option>...</option>. soo, when calling this function you have must add <select>...</select> (parent) tags before and after.
 * Example:
 * 
		echo '<select id="Subject" name="Subject" Subject="fields">';
			echo '<option value="0">Select Subject</option>';
			educare_get_options('Subject', $Subject)
		echo '</select>';

 * @since 1.2.4
 * @last-update 1.2.4
 * @param string $class				For specific class wise subject
 * @param string $value				Specific variable to make fields selected
 * 
 * @return string|html
 */
function educare_get_options_for_subject($data_for, $target, $value = null) {
	// Validate target subject type
	if (!WLSM_Helper::validate_subject_type($target)) {
		return false;
	}

	global $wpdb;
	$table = $wpdb->prefix."educare_settings";
	$query = $wpdb->prepare( "SELECT * FROM $table WHERE list = %s", $data_for );
	$results = $wpdb->get_results($query);
	
	if ($results) {
		foreach ( $results as $print ) {
			$data = $print->data;
			$data = json_decode($data, true);

			if (key_exists($target, $data)) {
				if ($data[$target]) {
					echo '<option value="">All Subject</option>';
					
					foreach ($data[$target] as $subject) {
						$selected = '';
						$check = "";
						if ($subject == $value) {
							$selected = 'selected';
							$check = '✓';
						}

						echo '<option value="'.esc_attr($subject).'" '.esc_attr($selected).'>'.esc_html($subject).''.esc_html($check).'</option>';
					}
				} else {
					echo '<option value="">All Subject</option><option value="" disabled>Subject Not Found</option>';
				}
			}
		}
	}
}



/**
 * Option for class or group
 * 
 * @since 1.2.0
 * @last-update 1.2.4
 * 
 * @param string $target				for specific data
 * @param string $current				selected data
 * @param string $option_for		option for Class or Group
 * 
 * @return mixed
 */
function educare_show_options($target, $current = null, $option_for = 'Class') {
	global $wpdb;
	$table = $wpdb->prefix."educare_settings";
	$query = $wpdb->prepare( "SELECT * FROM $table WHERE list = %s", $option_for );
	$results = $wpdb->get_results($query);
	
	if ($results) {
		foreach ( $results as $print ) {
			$data = $print->data;
			$data = json_decode($data, true);

			if (key_exists($target, $data)) {
				foreach ($data[$target] as $subject) {
					$selected = '';
					$check = "";
					if ($subject == $current) {
						$selected = 'selected';
						$check = '✓';
					}

					if ($option_for == 'Group') {
						echo '<tr><td><input type="checkbox" name="select_subject[]" value="'.esc_attr($subject).'"></td><td>
						<label for="select_subject">'.esc_attr($subject).'</label></td></tr>';
					} else {
						echo '<option value="'.esc_attr($subject).'" '.esc_attr($selected).'>'.esc_html($subject).''.esc_html($check).'</option>';
					}
					
				}

			}
		}
	}
}



/**
 * Display specific class subject
 * 
 * Usage example: educare_get_subject('class name', $id);
 * 
 * @since 1.2.0
 * @last-update 1.2.0
 * 
 * @param string $class			Select class for get subject
 * @param int $id						Select specific database rows by id
 * 
 * @return string
 */
function educare_get_subject($class, $group, $id, $add_students = null) {

	if (isset($_POST['Add'])) {
		$id = 'add';
	}

	if (isset($_POST['Group'])) {
		$group = sanitize_text_field($_POST['Group']);
	}

	?>
	<table class="grade_sheet list">
		<thead>
			<tr>
				<th><?php _e('No.', 'educare');?></th>
				<th><?php _e('Subject', 'educare');?></th>
				<?php 
				if (!$add_students) {
					?>
					<th><?php _e('Marks', 'educare');?></th>
					<th><?php _e('Grade', 'educare');?></th>
					<?php
				}
				?>
			</tr>
		</thead>
		
		<tbody>
			<?php 
			educare_get_options('Subject', $id, $class, $add_students);
			?>

			<tbody id="Group_list"></tbody>

		</tbody>
	</table>

	<div id="sub_msgs"></div>

	<div id="add_to_button">
		<div id='edit_add_subject' class='educare_button'>
			<i class='dashicons dashicons-edit'></i>
		</div>
	</div>
	
	<h4><?php _e('Optional Subject', 'educare');?></h4>
	
	<?php echo educare_guide_for('optinal_subject');?>

	<div class="select">
		<div>
			<p><?php echo (sprintf(__('Select %s', 'educare'), __('Group', 'educare'))); ?>:</p>
			<?php educare_options_by("Group", $group);?>
		</div>

		<div>
			<p><?php _e('Optional Subject', 'educare');?>:</p>
			<select id="optional_subject" class="fields">
				<?php 
				echo '<option>'.__('None', 'educare').'</option>';
				educare_get_options('optinal', $id, $class, $add_students);
				?>
			</select>
		</div>
			
	</div>
	
	<input type="hidden" id="optional" type="text">
	<?php
}



/**
 * Specific students data
 * Usage example: educare_get_data_by_student($id, $data);
 * 
 * @since 1.2.0
 * @last-update 1.2.0
 * 
 * @param int $id			 				database row id
 * @param object $data				$data object
 * 
 * @return mixed
 */
function educare_get_data_by_student($id, $data) {
	global $wpdb;
	$table = $wpdb->prefix."educare_results";
	$id = sanitize_text_field($id);
	$results = $wpdb->get_row("SELECT * FROM $table WHERE id='$id'");

	if ($results) {
		if ($data == 'Details') {
			$details = json_decode($results->Details, true);
			$count = 1; // for add specific tags (div/tr/ul) in every 4 foreach loop

			foreach ($details as $key => $value) {
				// if ($key == 'Photos') {
				// 	break;
				// }

				if ($count%2 == 1) {  
					echo "<tr>";
				}
					
				echo "<td>".esc_html(str_replace('_', ' ', $key))."</td><td>".esc_html($value)."</td>"; 
				
				if ($count%2 == 0) {
					echo "</tr>";
				}
			
				$count++;
			
			}
		}

		if ($data == 'Subject') {
			$subject = json_decode($results->Subject, true);
			$serial = 1;
			$count = 1; // for add specific tags (div/tr/ul) in every 4 foreach loop
			$results_card = educare_get_card_data();
			$results_card = educare_requred_data($results_card, true);

			?>
			<div class="table_body">
				<table class="grade_sheet">
					<thead>
						<tr>
							<?php
							$field = array (
								'no',
								'subject',
								'marks',
								'grade'
							);
	
							foreach ($field as $field_name) {
								if (key_exists($field_name, $results_card)) {
									echo '<th>'.esc_html( $results_card[$field_name] ).'</th>';
								}
							}
							?>
						</tr>
					</thead>
					
					<tbody>
						<?php
						
						foreach ($subject as $name => $marks) {
							$mark = educare_display_marks($marks);
							echo "<tr>";
								if (key_exists('no', $results_card)) echo "<td>".esc_html($serial++)."</td>";
								if (key_exists('subject', $results_card)) echo "<td>".esc_html(str_replace('_', ' ', $name))."</td>";
								if (key_exists('marks', $results_card)) echo "<td>".esc_html($mark)."</td>";
								if (key_exists('grade', $results_card)) echo "<td>".wp_kses_post(educare_letter_grade($marks))."</td>";
							echo "</tr>";
						}
						?>
					</tbody>
				</table>
			</div>
			<?php
		}

	} else {
		echo '<div class="error_results"><div class="error_notice">Something went wrong!</div></div>';
	}

}



/**
 * Get the URL of a WordPress attachment.
 *
 * This function retrieves the URL of a WordPress attachment based on the provided attachment ID.
 *
 * @param int|null $id The attachment ID (default: null).
 * @param bool $blank Whether to return a blank URL if the attachment is not found (default: false).
 * @return string The URL of the attachment.
 */
function educare_get_attachment($id = null, $blank = false) {
    // Accept direct URLs as-is for backward compatibility
    if (is_string($id)) {
        $trimmed = trim($id);
        if (stripos($trimmed, 'http://') === 0 || stripos($trimmed, 'https://') === 0) {
            return $trimmed;
        }
    }

    // Get the attachment URL based on the provided ID
    $attachment = wp_get_attachment_url($id);

    if ($attachment) {
        return $attachment;
    }

    // Banner logo slots (logo1/logo2): no default image — empty/cleared IDs must stay empty so Card Settings "Remove" persists.
    if ($blank === 'logo1' || $blank === 'logo2') {
        return false;
    }

    if ($blank) {
        return false;
    }

    // Get the default attachment URL from settings
    $default_attachment = wp_get_attachment_url(get_option('educare_files_selector', 0));

    if ($default_attachment) {
        return $default_attachment;
    }

    return EDUCARE_STUDENTS_PHOTOS;
}



/**
 * Access WP gallery for upload/import students photos
 * Usage example:
 * educare_files_selector('add_results', '');
 * for update selected photos
 * educare_files_selector('add_results', '$print');
 * 
 * @since 1.0.0
 * @last-update 1.0.0
 * 
 * @param string $list		Getting file selector for Add/Update/Default
 * @param object $print	Get old data when update
 * 
 * @return null|HTML
 */
function educare_files_selector($print) {
	wp_enqueue_media();
	
	$attachment_id = get_option( 'educare_files_selector' );
	$default_img = educare_get_attachment($attachment_id);

	if (isset($_POST['Others']['Photos'])) {
		$img = sanitize_text_field($_POST['Others']['Photos']);
		$img_src = wp_get_attachment_url( $img );
    $img_type = __("Custom Photos", 'educare');
		$guide = __("If you change photos, Please upload or select  a custom photos from gallery that's you want!", 'educare');
	} else {
		$img = '';
		$img_src = $default_img;
		$img_type = __("Default Photos", 'educare');
		$guide = __("Current photos are default. Please upload or select  a custom photos from gallery that's you want!", 'educare');
	}

	if ($img == 'URL' or $img == '') {
		$img_src = $default_img;
	}
	?>

	<!-- Default value -->
	<div class="educare_data_field">
		<div class="educareFileSelector_img_src" data-value="<?php echo esc_url($img_src);?>"></div>
		<div class="educareFileSelector_default_img" data-value="<?php echo esc_url($default_img);?>"></div>
		<div class="educareFileSelector_img" data-value="<?php echo esc_url($img);?>"></div>
		<div class="educareFileSelector_img_type" data-value="<?php echo esc_html($img_type);?>"></div>
		<div class="educareFileSelector_guide" data-value="<?php echo esc_html($guide);?>"></div>
	</div>
	
	<div id='educare_files_selector_disabled'>
		<div id='educare_files_uploader' class='educare_upload add'>
			<div class='educare_files_selector'>
				<img id='educare_attachment_preview' class='educare_student_photos' src='<?php echo esc_url($img_src);?>'/>
				<h3 id='educare_img_type' class='title'><?php echo esc_html($img_type);?></h3>
			</div>
			
			<p id='educare_guide'><?php echo esc_html($guide);?></p>
			<div id='educare_default_help'></div>
				
			<input type="hidden" name='educare_attachment_url' id='educare_attachment_url' value='<?php echo esc_attr($img_src);?>'>
			<input type="hidden" name='Others[Photos]' id='educare_attachment_id' value='<?php echo esc_attr($img);?>'>
		
			<input type='button' id='educare_attachment_title' class="button full" value='<?php _e('Please select a photos', 'educare');?>' disabled>
			
			<input type='button' id='educare_attachment_clean' class='button educare_clean full' value='&#xf171 Undo' style='display: none'>

			<div class="select">
				<input id="educare_upload_button" type="button" class="button" value="<?php _e('Upload Photos', 'educare');?>">

				<?php
				if ($img_src != $default_img) {
					echo "<input type='button' id='educare_attachment_default' class='button' onClick='".esc_js('javascript:;')."' value='Use Default photos'>";
				} else {
					echo "<input type='hidden' id='educare_attachment_default'>";
				}
				?>
			</div>
		</div>
	</div>

	<?php
}



/** ====================( Functions Details )=======================
===================================================================
						      Educare CRUD and Support Functions
===================================================================
====================( BEGIN CRUD FUNCTIONALITY )===================*/

/**
 * Requred form fields
 * 
 * sample array
	$array = array(
		'Roll_No' => 1,
		'Regi_No' => 2,
		'Year' => 2022,
		'Class' => 'Class 6',
		'Exam' => ''
	);
 * Usage example: educare_requred_data(educare_check_status('display');
 * 
 * @since 1.3.0
 * @last-update 1.3.0
 * 
 * @param array $array		select all and retun only requred (checked) field
 * @param array $value		retun all rewured fields with key value
 * @param array $all		  retun all fields key (checked or unchecked)
 * 
 * @return array
 */
function educare_requred_data($array, $value = null, $all = null) {
  $default = $array;
  $requred = array();

	if ($default) {
		foreach ($default as $key => $val) {
			if ($all) {
				if ($value) {
					$requred[$key] = $val->title;
				} else {
					array_push($requred, $key);
				}
			} else {
				if ($val->status == 'checked') {
					
					if ($value) {
						$requred[$key] = $val->title;
					} else {
						array_push($requred, $key);
					}
					
				}
			}
		}
	}

  return $requred;
}



/**
 * Combine requred data with forms field ($_POST)
 * 
 * Usage example: educare_combine_fields($array);
 * 
 * @since 1.3.0
 * @last-update 1.3.0
 * 
 * @param array $array		for combine with $_POST
 * @param array $ignore	for remove specific key from array
 * @return array
 */
function educare_combine_fields($array1, $ignore = null, $array2 = null, $normal = null) {

	if (!$normal) {
		$array1 = educare_requred_data($array1);
	}
  
	if (!$array2) {
		$array2 = $_POST;
	}
  
  $combine = array();

  foreach ($array1 as $value) {
    if (key_exists($value, $array2)) {
      $combine[$value] = sanitize_text_field( $array2[$value] );
    } else {
      $combine[$value] = false;
    }
  }

  if ($ignore) {
    foreach ($ignore as $remove) {
      unset($combine[$remove]);
    }
  }
  
  return $combine;
}



/**
 * Combine keys and properties from a stdClass object based on provided keys.
 *
 * This function combines keys and properties from a stdClass object based on the provided keys.
 *
 * @param array $keys An array of keys to filter the properties.
 * @param stdClass $object The stdClass object containing properties.
 * @return array An associative array with filtered keys and their corresponding values.
 */
function educare_combineKeysAndProperties(array $keys, stdClass $object): array {
	$result = [];

	// Loop through each property of the stdClass object
	foreach ($object as $property => $value) {
		// Check if the property is in the provided keys array
		if (in_array($property, $keys)) {
			// Add the property and its value to the result array
			$result[$property] = $value;
		}
	}

	return $result;
}



/**
 * Check if specific array key is empy or not
 * 
 * Same as array_keys($array, null);
 * 
 * @since 1.3.0
 * @last-update 1.4.0
 * 
 * @param array $array		for check empty
 * @param bool $normal 		for ignore educare settings status
 * @param bool $text_only	return without extra html
 * @return bool|string
 */
function educare_is_empty(array $array, $normal = null, $text_only = null) {
  $empty_key = array();

  // Loop to find empty elements 
  foreach($array as $key => $value) {
		if ($normal) {
			$val = $key;
			$val = str_replace('_', ' ', $val);
		} else {
			if ($key == 'user_login') {
				$val = 'User Name';
			}
			elseif ($key == 'user_email') {
				$val = 'User Email';
			}
			elseif ($key == 'user_pass') {
				$val = 'User Password';
			} else {
				$val = educare_check_status($key, true);

				if (!$val) {
					$val = str_replace('_', ' ', $key);
				}
			}
			
		}

    if(empty($value)) {
      // return empty elements key
      array_push($empty_key, $val);
    }
  }

  // return $empty_key;
  if ($empty_key) {
		$msg = sprintf(__('You mast fill <b>%s</b>', 'educare'), implode(', ', $empty_key));

		if ($text_only) {
			return $msg;
		} else {
			// $msgs = "<div class='notice notice-error is-dismissible'><p>";
			// $msgs .= $msg;
			// $msgs .= "</p></div>";
			return educare_show_msg($msg, false);
		}

  } else {
    return false;
  }
}



/** 
 * Auto create sql command
 * 
 * Usage example: educare_get_sql($requred);
 * array to sql command
 * here array $key = database structure
 * and $value = data
 * 
 * @since 1.3.0
 * @last-update 1.3.0
 * 
 * @param array $requred		for create sql
 * @return string
 */
function educare_get_sql($requred, $cond = 'AND') {
  ob_start();

		$end_sql = end($requred);
		$end_sql = key($requred);

    foreach ($requred as $key => $value) {
      $key = sanitize_text_field( $key );
      $value = sanitize_text_field( $value );
			$cond = esc_sql( $cond );

      $and = "$cond ";

      if ($key == $end_sql) {
        $and = '';
      }

      echo '`' . esc_sql($key) . "`='" . esc_sql($value) . "'" . " " . esc_sql($and);
    }

  $sql = ob_get_clean();
  return $sql;
}



/**
 * Process form when click auto fill button
 * 
 * @since 1.4.0
 * @last-update 1.4.0
 * 
 * @return mixed
 */
function educare_get_data_from_students() {
	// Remove the backslash
	$_POST['form_data'] = stripslashes($_POST['form_data']);
	// parses query strings and sets the parsed values into the $_POST array.
	wp_parse_str($_POST['form_data'], $_POST);

	// Verify the nonce to ensure the request originated from the expected source
	educare_verify_nonce('educare_crud_data', 'crud_data_nonce');

	$form_args = array();
	if ( ! empty( $_POST['bulk_results_stay'] ) ) {
		$filter = array();
		foreach ( array( 'Class', 'Exam', 'Year', 'Group', 'School' ) as $key ) {
			if ( isset( $_POST[ 'bulk_filter_' . $key ] ) && $_POST[ 'bulk_filter_' . $key ] !== '' ) {
				$filter[ $key ] = sanitize_text_field( wp_unslash( $_POST[ 'bulk_filter_' . $key ] ) );
			}
		}
		$form_args = array(
			'form_id'      => ! empty( $_POST['bulk_form_id'] ) ? sanitize_text_field( wp_unslash( $_POST['bulk_form_id'] ) ) : 'crud-forms',
			'wrapper_id'   => ! empty( $_POST['bulk_wrapper_id'] ) ? sanitize_text_field( wp_unslash( $_POST['bulk_wrapper_id'] ) ) : 'educare-form',
			'bulk_context' => true,
			'bulk_filter'  => $filter,
		);
	}

	if (isset($_POST['auto_fill'])) {
		$_POST['roles'] = 'students';
		echo educare_crud_data_new();

		$_POST['roles'] = 'results';
		unset($_POST['default']['id']);
		educare_get_forms( 'results', $form_args );
	} else {
		echo educare_crud_data_new();
		if(!isset($_POST['search'])) {
			educare_get_forms( isset( $_POST['roles'] ) ? sanitize_text_field( wp_unslash( $_POST['roles'] ) ) : 'results', $form_args );
		}
	}
	
	die;
}

add_action('wp_ajax_educare_get_data_from_students', 'educare_get_data_from_students');



/** 
 * educare_get_data_management('results')
 * 
 * @since 1.4.0
 * @last-update 1.4.0
 * 
 * @param bool $add_students		if data for students
 * 
 * @return null|HTML
 */
function educare_get_data_management($students) {

	if ($students == 'students') {
		$icon = 'businessman';
	} elseif ($students == 'results') {
		$icon = 'id-alt';
	} else {
		$icon = 'businessperson';
	}

	?>
	<div class="educare-container">

		<div class="tab students">
			<button class="tablinks active" id="default" title="<?php echo sprintf(__('All %s', 'educare'), esc_html__($students, 'educare'))?>" data="all-data"><i class="dashicons dashicons-<?php echo esc_attr($icon)?>"></i><span><?php _e('All', 'educare')?></span></button>
			
			<?php 
			// Show tabs based on user role and page type
			$show_tabs = true;
			
			// Hide tabs for educare_principal role on teachers page
			if ($students === 'teachers' && educare_is_principal()) {
				$show_tabs = false;
			}
			
			// Hide tabs for users who lack student management capabilities on students page
			if ($students === 'students' && !(
				current_user_can('add_educare_students') ||
				current_user_can('edit_educare_students') ||
				current_user_can('import_educare_students')
			)) {
				$show_tabs = false;
			}
			
			// Hide tabs for non-super admins on teachers page
			if ($students === 'teachers' && !is_super_admin()) {
				$show_tabs = false;
			}
			
			// Show tabs if conditions are met
			if ($show_tabs) {
				// Hide Add and Import tabs for class-assigned users (they can only edit existing results)
				// but allow if the user explicitly has the add/import capabilities
				$show_add_import_tabs = true;
				if (function_exists('educare_get_user_accessible_classes') && !current_user_can('manage_options') &&
					!current_user_can('add_educare_students') && !current_user_can('import_educare_students')) {
					$user_accessible_classes = educare_get_user_accessible_classes();
					if (!empty($user_accessible_classes)) {
						$show_add_import_tabs = false;
					}
				}
				
				if ($show_add_import_tabs):
				?>
				<?php if (current_user_can('add_educare_students')): ?>
				<button class="tablinks" title="<?php echo sprintf(__('Add %s', 'educare'), esc_html__($students, 'educare'))?>" data="add-data"><i class="dashicons dashicons-plus-alt"></i><span><?php _e('Add', 'educare')?></span></button>
				<?php endif; ?>
				<?php endif; ?>
				
				<?php 
				// Hide Edit tab for the 'educare_student_admin' role on the students page
				$user = wp_get_current_user();
				$has_student_admin_role = in_array('educare_student_admin', (array) $user->roles, true);
				if (!($students === 'students' && $has_student_admin_role)) :
				?>
				<button class="tablinks" title="<?php echo sprintf(__('Edit %s', 'educare'), esc_html__($students, 'educare'))?>" data="update-data"><i class="dashicons dashicons-update"></i><span><?php _e('Edit', 'educare')?></span></button>
				<?php endif; ?>
				
				<?php if ($show_add_import_tabs && current_user_can('import_educare_students') && !($students === 'students' && $has_student_admin_role) && !($students === 'results' && $has_student_admin_role)): ?>
				<button class="tablinks" title="<?php echo sprintf(__('Import %s', 'educare'), esc_html__($students, 'educare'))?>" data="import-data"><i class="dashicons dashicons-database-import"></i><span><?php _e('Import', 'educare')?></span></button>
				<?php endif; ?>
			<?php } ?>
			
			<?php 
			// For students page, non-super admins only see 'All' tab (no Add, Edit, or Import tabs)
			// For teachers page, non-super admins only see 'All' tab (no Add, Edit, or Import tabs)
			// For teachers page, educare_principal role only see 'All' tab (no Add, Edit, or Import tabs)
			// This is handled by the condition above - no additional tabs shown for restricted users
			?>
		</div>
		
		<div class="educare_post">
			<div id="educare-data">
				<?php educare_data_management($students);?>
			</div>
		</div> <!-- / .educare Settings -->
		
	</div>

	<?php
	$students_data = '';
	if ($students == 'students') {
		$students_data = true;
	}
	
	$url = admin_url();
	$url .= 'admin.php?page=educare-all-'.$students.'';

	// Keep active tab
	if ( isset($_GET['add-data'])) {
		$tab = 'add-data';
	}
	elseif ( isset($_GET['update-data'])) {
		$tab = 'update-data';
	}
	elseif ( isset($_GET['import-data'])) {
		$tab = 'import-data';
	} else {
		$tab = 'all-data';
	}
	?>

	<!-- Default value -->
	<div class="educare_data_field">
		<div class="educareDataManagement_url" data-value="<?php echo esc_url($url);?>"></div>
		<div class="educareDataManagement_students" data-value="<?php echo esc_js($students);?>"></div>
		<div class="educareDataManagement_tab" data-value="<?php echo esc_attr($tab);?>"></div>
		<div class="educareDataManagement_students_data" data-value="<?php echo esc_attr($students_data);?>"></div>
	</div>

	<?php
}



/**
 * Creat tab in admin page
 * 
 * @since 1.4.0
 * @last-update 1.4.0
 * 
 * @param string $action_for		$_GET request for ajax call
 * @param array $tab						All tab
 * @return mixed
 */
 function educare_tab_management($action_for = 'management', array $tab = null, $front = false) {

	if (!$tab) {
		$tab = array (
			// tab name => icon
			'Class' => 'awards',
			'Group' => 'groups',
			'Rattings' => 'star-half',
			'Exam' => 'welcome-write-blog',
			'Year' => 'calendar',
			'Extra_field' => 'welcome-add-page',
		);
	}

	echo '<div class="educare-container">';
		echo '<div class="tab tab_management">';
			$activate = array_key_first($tab);
			$active_tab = '';

			foreach ($tab as $name => $icon) {
				$title = ucwords(str_replace('-', ' ', $name));
				if ( 'Rattings' === $name ) {
					$title = __( 'Ratings', 'educare' );
				}

				if ($name == $activate) {
					$activate = 'active';
				} else {
					$activate = '';
				}

				echo '<button class="tablinks '.esc_attr($activate).'" id="'.esc_attr($name).'" title="Manage '.esc_html($title).'"><i class="dashicons dashicons-'.esc_attr($icon).'"></i><span>'.esc_html($title).'</span></button>';

				if ( isset($_GET[$name])) {
					$active_tab = sanitize_text_field( $name );
				}

			}

		echo '</div>';
		?>
		
		<div class="educare_post educare_settingss <?php echo esc_attr($action_for) ?>">
			<div id="educare-data">
				<?php educare_get_tab_management($action_for, $front);?>
			</div>
		</div>

	</div>

	<?php
	if ($front) {
		$url = '/'.educare_check_status("profiles_page").'/?'.educare_check_status("front_dashboard").'=';
	} else {
		$url = admin_url().'admin.php?page=';
	}
	
	$url .= 'educare-' . esc_attr($action_for);

	// Keep slected specific menu
	if (isset($_GET['menu'])) {
		$menu = sanitize_text_field( $_GET['menu'] );
	} else {
		$menu = '';
	}
	?>

	<!-- Default value -->
	<div class="educare_data_field">
		<div class="educareTabManagement_url" data-value="<?php echo esc_url($url);?>"></div>
		<div class="educareTabManagement_action_for" data-value="<?php echo esc_attr($action_for);?>"></div>
		<div class="educareTabManagement_front" data-value="<?php echo esc_attr($front);?>"></div>
		<div class="educareTabManagement_menu" data-value="<?php echo esc_attr($menu);?>"></div>
		<div class="educareTabManagement_active_tab" data-value="<?php echo esc_attr($active_tab);?>"></div>
	</div>
	
	<?php
}



/** 
 * Response ajax request from tab button
 * 
 * @since 1.4.0
 * @last-update 1.4.0
 * 
 * @return null|HTML
 */
function educare_process_tab() {
	$action_for = $_POST['action_for'];
	$front = $_POST['front'];
	unset($_POST['front']);

	if (isset($_POST['tab'])) {
		$_GET[$_POST['tab']] = '';
	}

	educare_get_tab_management($action_for, $front);
	die;
}

add_action('wp_ajax_educare_process_tab', 'educare_process_tab');



/** 
 * Proccess ajax request from tab button and display data
 * 
 * @since 1.4.0
 * @last-update 1.4.0
 * 
 * @param string $action_for		$_GET request for ajax response
 * @param bool $front  if display tab in front end dashboard
 * 
 * @return mixed
 */
 function educare_get_tab_management($action_for, $front = false) {
	// $_POST = $_GET = array();
	if ($action_for == 'management') {
		if (isset($_GET['Group'])) {
			echo "<h1>Group List</h1>";
	
			// Group list
			echo '<div id="msg_for_Group">';
				educare_setting_subject("Group");
			echo '</div>';
			
			// Group forms
			educare_setting_subject("Group", true);
		} elseif (isset($_GET['Rattings'])) {
			echo '<h1>' . esc_html__( 'Ratings list', 'educare' ) . '</h1>';
	
			// Group list
			echo '<div id="msg_for_Rattings">';
				educare_setting_subject("Rattings");
			echo '</div>';
			
			// Rattings forms
			educare_setting_subject("Rattings", true);
		} elseif (isset($_GET['Exam'])) {
			echo "<h1>Exam List</h1>";
			educare_get_all_content('Exam');
		} elseif (isset($_GET['Year'])) {
			echo "<h1>Year List</h1>";
			educare_get_all_content('Year');
		} elseif (isset($_GET['Extra_field'])) {
			echo "<h1>Extra Field</h1>";
			educare_get_all_content('Extra_field');
		} else {
			echo '<div class="cover"><img src="'.esc_url(EDUCARE_URL.'assets/img/cover.svg').'" alt="educare cover"/></div>';
			// Class list
			echo '<div id="msg_for_Class">';
				educare_setting_subject("Class");
			echo '</div>';
	
			// Class forms
			educare_setting_subject("Class", true);
		}
		
		return;
	} elseif ($action_for == 'mark-sheet') {
		$_GET['page'] = 'educare-mark-sheet';
		
		if (isset($_GET['import-data'])) {
			echo '<h1>'.sprintf(__('Import %s', 'educare'), __('Marks', 'educare')).'</h1>';

			echo '<div id="msgs" style="text-align:center;">';
			echo '<span style="font-size:100px">&#9785;</span><br><b>'.__('We are working on it!', 'educare').'</b>';
			echo '</div>';

		} elseif  (isset($_GET['update-data'])) {
			echo '<h1>'.sprintf(__('Update %s', 'educare'), __('Marks', 'educare')).'</h1>';
			
			// Add helpful guidance for Edit Marks
			echo educare_guide_for(__("To edit existing marks: 1) Select the Class, Exam, Year, and Subject (optional) 2) Click 'Show Students List' to view students with their current marks 3) Modify the marks as needed 4) Click 'Save Marks' or 'Publish' to update.", 'educare'));

			educare_add_marks('marks', null, $front);
		} elseif  (isset($_GET['add-data'])) {
			echo '<div class="cover"><img src="'.esc_url(EDUCARE_URL.'assets/img/marks.svg').'" alt="Marks List" title="Add Marks"/></div>';

			echo '<h1>'.sprintf(__('Add %s', 'educare'), __('Marks', 'educare')).'</h1>';

			echo educare_guide_for(__("Using this features teacher can add subject wise multiple students results at a same time. So, it's most usefull for (single) teacher. There are different teachers for each subject. Teachers can add marks for their specific subject using this feature. And can print all student marks as a marksheet. After, the mark addition is done for all the subjects, students can view and print their results when admin publish it as results. Also, teacher can publish single subject results. (We call it - <b>THE GOLDEN FEATURES FOR TEACHER!</b>)", 'educare'));

			educare_add_marks('marks', null, $front);
		} else {
			echo '<h1>'.sprintf(__('%s List', 'educare'), __('Marks', 'educare')).'</h1>';

			educare_display_data('marks', null, $front);
			// educare_get_tab_management
		}

		return;
	} elseif ($action_for == 'attendance') {
		$_GET['page'] = 'educare-attendance';

		if ($front) {
			$url = '/'.educare_check_status("profiles_page").'/?'.educare_check_status("front_dashboard").'=';
		} else {
			$url = admin_url().'admin.php?page=';
		}
		
		if (isset($_GET['import-data'])) {
			echo '<h1>'.sprintf(__('Import %s', 'educare'), __('Attendance', 'educare')).'</h1>';

			echo '<div id="msgs" style="text-align:center;">';
			echo '<span style="font-size:100px">&#9785;</span><br><b>'.__('We are working on it!', 'educare').'</b>';
			echo '</div>';

		} elseif  (isset($_GET['update-data'])) {
			echo '<h1>'.sprintf(__('Update %s', 'educare'), __('Attendance', 'educare')).'</h1>';

			// form to find or show students
			educare_add_marks('attendance', null, $front);
		} elseif  (isset($_GET['add-data'])) {
			echo '<h1>'.sprintf(__('Add %s', 'educare'), __('Attendance', 'educare')).'</h1>';

			echo educare_guide_for("Here you can add, edit, delete, print, or view previously saved attendance data. Using this features you can add class or subject wise multiple students attendance at a same time.");

			// form to find or show students
			educare_add_marks('attendance', null, $front);
		} else {
			echo '<div class="cover"><img src="'.esc_url(EDUCARE_URL.'assets/img/marks.svg').'" alt="Attendance List" title="Attendance"/></div>';

			echo '<h1>'.__('Attendance', 'educare').'</h1>';
			// educare_display_data('attendance');
			echo educare_guide_for(
				sprintf(
					__(
						"Please click <a href='%s'>Add</a> (plus icon) or the menu below and select the specific class, subject, and date to edit, delete, print, or view previously saved attendance.",
						'educare'
					),
					admin_url()."admin.php?page=educare-attendance&add-data"
				)
			);
			// educare_get_tab_management
			?>
			<div class="flex">
				<a href="<?php echo $url;?>educare-attendance&add-data" class="flex-content box">
					<div class="box-content">
						<h2><?php _e('Add New', 'educare');?></h2>
					</div>
				</a>
				<a href="<?php echo $url;?>educare-attendance&add-data" class="flex-content box">
					<div class="box-content">
						<h2><?php _e('View Attendance', 'educare');?></h2>
					</div>
				</a>
			</div>
			<?php
		}

		return;
	} elseif ($action_for == 'performance') {
		// check if user access this request
		educare_check_access('performance');

		echo '<div class="cover"><img src="'.esc_url(EDUCARE_URL.'assets/img/achivement.svg').'" alt="Achivement" title="Achivement"/></div>';
		
		echo '<h1>'.__('Promote', 'educare').'</h1>';

		echo educare_guide_for(__('Here you can change multiple students class, year, group just one click! Most usefull when you need to promote students (one class to onother) or need to update mulltiple studens', 'educare'));
		
		echo '<div id="promote_msgs">';
		educare_promote_students();
		echo '</div>';

	} elseif ($action_for == 'settings') {
		// check if user access this request
		educare_check_access('settings');

		if (isset($_GET['default_photos'])) {
			// echo "<h1>Default Photos</h1>";

			if ( isset( $_POST['educare_default_photos'] ) && isset( $_POST['Others']['Photos'] ) ) {
				// Verify the nonce to ensure the request originated from the expected source
				educare_verify_nonce('educare_default_photos');

				// check if user access this request
				educare_check_access('settings');
				
				$attachment_id = sanitize_text_field($_POST['Others']['Photos']);
				update_option( 'educare_files_selector', absint($attachment_id) );
			}

			?>
			<form method='post'>
				<?php 
				// Security nonce for this form.
				$nonce = wp_create_nonce( 'educare_default_photos' );
				echo '<input type="hidden" name="nonce" value="'.esc_attr($nonce).'">';
				
				educare_files_selector('');
				?>
				
				<?php 
				echo '<div class="educare_upload">';

					if ( isset( $_POST['educare_default_photos'] ) && isset( $_POST['Others']['Photos'] ) ) {
						echo "<div class='notice notice-success is-dismissible'><p>".__('Successfully update default students photos', 'educare')."</p></div>";
					}
					?>

					<button id='educare_default_photos' type="submit" name="educare_default_photos" class="educare_button full"><i class="dashicons dashicons-yes-alt"></i> <?php _e('Save', 'educare');?></button>
				</div>
				
			</form>
			
			<?php
		} elseif (isset($_GET['grading_system'])) {
			echo '<h1>'.__('Grading System', 'educare').'</h1>';
			?>
			<?php echo educare_guide_for(__('If you need to change default grading value, simply click edit button and enter your custom (Country) starndard rules. Allso, you can add your custom rules using code. For this please visit Educare support forum or carfully read plugin readme files', 'educare'));?>
			
			<p><?php _e('Grading Systems', 'educare');?>: <i id="help" title="<?php _e('How does it work? Click to view', 'educare');?>" class="dashicons dashicons-editor-help"></i></p>
			<div class="select">
				<select id="grading" name="grading" class="form-control">
					<option value="Default"><?php _e('Default', 'educare');?></option>
					<!-- <option value="Custom" disabled><?php _e('Custom', 'educare');?></option> -->
				</select>
			</div>

			<div id="show_help" style="display: none;">
				<div class="notice notice-success educare-notice"><p>
					<b><?php _e("How it's work?", 'educare');?></b>
					<p>
					<?php _e('We are mentioning the process how to calculate CGPA (GPA) from Marks in HSC. To do this, add up the grade points for the six major subjects and divide with 6 (total subject). For example, your grade points for <b>six</b> main subjects are listed below:', 'educare');?></p><br>
					<div class="table_container">
						<table class="grade_sheet">
							<thead>
								<tr>
								<th><?php _e('Subject', 'educare');?></th>
								<th><?php _e('Mark', 'educare');?></th>
								<th><?php _e('Grade Points', 'educare');?></th>
								<th><?php _e('Letter grade', 'educare');?></th>
								</tr>
							</thead>
							<tbody>
								<tr>
									<td>Subject 1</td>
									<td>85</td>
									<td>5</td>
									<td>A+</td>
								</tr>
								<tr>
									<td>Subject 2</td>
									<td>70</td>
									<td>4</td>
									<td>A</td>
								</tr>
								<tr>
									<td>Subject 3</td>
									<td>68</td>
									<td>3.5</td>
									<td>A-</td>
								</tr>
								<tr>
									<td>Subject 4</td>
									<td>55</td>
									<td>3</td>
									<td>B</td>
								</tr>
								<tr>
									<td>Subject 5</td>
									<td>95</td>
									<td>5</td>
									<td>A+</td>
								</tr>
								<tr>
									<td>Subject 6</td>
									<td>80</td>
									<td>5</td>
									<td>A+</td>
								</tr>
								<tr>
									<td><?php _e('Total', 'educare');?></td>
									<td></td>
									<td>21</td>
									<td></td>
								</tr>
								<tr>
									<td><strong>GPA</strong></td>
									<td></td>
									<td><strong>25.5/6 = 4.25</strong></td>
									<td>A</td>
								</tr>
							</tbody>
						</table>
					</div>

					<br>
					
					<ul style="list-style-type:circle;">
						<li><b>Step 1:</b> Add the grade points i.e <code>5+4+3.5+3+5+5 = 25.5</code></li>
						<li><b>Step 2:</b> Divide the sum by (total subject) 6 i.e <code>25.5/6 = 4.25</code></li>
						<li>Thus, your GPA is <code>4.25</code></li>
						<li>And, Letter grade is <code>A</code></li>
					</ul>

					<p>Basically, GPA = Total grade points/Total subject</p>
					<p><b>How to define grade point and letter grade (Programmally)?</b></p>
					<p><b>Grade point:</b></p>
					</p><pre><code>if ($marks >= 80 and $marks <= 100) { $point = 5; }</code></pre>
					</p>

					<p><b><?php _e('Letter grade', 'educare');?>:</b><br>
					<pre><code>if ($marks >= 80 and $marks <= 100) { $grade = 'A+'; }</code></pre>
					</p>

				</div>
			</div>

			<div id="result_msg" class="grading_system">
				<p><b><?php _e('Default Rules', 'educare');?></b></p>
				<?php educare_show_grade_rule();?>
			</div>
			
			<div id="update_button" class="button-container">
				<button type="submit" name="save_grade_system" class="educare_button disabled"><i class="dashicons dashicons-update" disabled></i></button>
				<button id="edit_grade" type="submit" name="edit_grade_system" class="educare_button"><i class="dashicons dashicons-edit"></i></button>
			</div>

			<?php
		} else {
			echo '<h1>'.__('Settings', 'educare').'</h1>';
			echo '<div id="msg_for_settings">'.educare_settings_form().'</div>';
		}
	} else {
		echo '<div id="msgs" style="text-align:center;">';
		echo '<span style="font-size:100px">&#9785;</span><br>
		<b>'.__('Sorry your requested data is missing!', 'educare').'</b>';
		echo '</div>';
	}
}



/**
 * Display data (Students, Teachers, Results, Marks)
 * Usage: educare_display_data('students', '10');
 * 
 * @since 1.4.2
 * @last-update 1.4.9
 * 
 * @param string $roles			for specific users or data (Students, Teachers, Results, Marks...)
 * @param int $per_page 		Data per (one) page. Default is 15 (baseed on educare settings)
 * @param bool $front 		if display data in front end dashboard
 * 
 * 
 * @return void|HTML
 */
function educare_display_data($roles = 'students', $per_page = null, $front = false) {
	global $wpdb;
	// Define table name to access data
	$table = $wpdb->prefix.EDUCARE_PREFIX.$roles;
	
	// Define all empty fields to ignore php error
  $Year = $Class = $Group = $Exam = $Status = $change_status = $pin_status = $change_pin_status = $search = $order_by = $order = '';

	// default data per page when page load
	if (!$per_page) {
		$per_page = educare_check_status('data_per_page');
	}
	// default page when page load
	$page_no = 1;
	// Center pagination
	$center = 2;
	
	if (isset($_GET['page-no']) && $_GET['page-no']!='' && $_GET['page-no']!='0') {
		$page_no = $_GET['page-no'];
	}
	if (isset($_GET['per-page']) && $_GET['per-page']!=''&& $_GET['per-page']!='0') {
		$per_page = $_GET['per-page'];
	}

	// $url = crickup_admin_url();
	// $url = $front ? '/'.educare_check_status("profiles_page") : admin_url().'admin.php?';

	if ($front) {
		// $url = '/'.educare_check_status("profiles_page").'?'.educare_check_status("front_dashboard").'=';
		$url = '/'.educare_check_status("profiles_page").'/?';
	} else {
		$url = admin_url().'admin.php?';
	}

	if ($_GET) {
		$pageURL = $url;
		foreach ($_GET as $key => $value) {
			if (!$value) {
				continue;
			}
			$$key = $value;
			$pageURL .= $key.'='.$value.'&';
		}
	} else {
		// default
		$pageURL = admin_url().'admin.php?page=educare-all-students&';
	}

	// process same query when request $_POST method
	if ($_POST) {
		$pageURL = $url;
		foreach ($_POST as $key => $value) {
			if (!$value) {
				continue;
			}
			$$key = $value;
			$pageURL .= $key.'='.$value.'&';
		}
	}

	// echo $pageURL;

	$admin_page = isset($_REQUEST['page']) ? $_REQUEST['page'] : '';

	// ignore index page -1, and increase $per_page (by default 5) in each page
  $offset = ($page_no-1) * $per_page;
	// current page - 1
	$previous = $page_no - 1;
	// current page + 1
	$next = $page_no + 1;

	// Create SQL query for face data
	$offset_query = array();
	// Sample query structure
	/*
	$offset_query = array (
    'Class' => 'Class 6',
    'Exam' => 'Exam no 1',
    'Year' => 2022,
    'Status' => 'publish',
		'order_by' => 'id',
    'order' => 'DESC',
		'search' => 'StuDent',
		'offset' => 0,
		'per-page' => 5
	);
	*/
	// Return sample query
	// echo educare_get_sql_where($create_sql);

	// Dynamically create $offset_query based on $_GET method. You can use $_POST, whatever you like. But, this is an data filtaring/searching functionality. So, it's bettter to use $_GET method.
	foreach ($_GET as $key => $value) {
		// if ($key == 'page' or $key == 'page-no' or $key == 'change_status' or !$value) {
		if ($key == 'page' or $key == 'page-no' or $key == 'action' or $key == 'tab' or $key == 'action_for' or $key == 'change_status' or $key == 'change_pin_status' or !$value) {
			continue;
		}
		$offset_query[$key] = sanitize_text_field( $value );
	}

	// process same query when request $_POST method
	if ($_POST && !isset($_POST['id'])) {
		$offset_query = array();
		foreach ($_POST as $key => $value) {
			if ($key == 'page' or $key == 'page-no' or $key == 'action' or $key == 'tab' or $key == 'action_for' or $key == 'change_status' or $key == 'change_pin_status' or !$value) {
				continue;
			}
			$offset_query[$key] = sanitize_text_field( $value );
		}
	}

	// Define default order_by and order DESC
	if (!key_exists('order_by', $offset_query)) {
		$offset_query['order_by'] = 'id';
	}
	if (!key_exists('order', $offset_query)) {
		$offset_query['order'] = 'DESC';
	}

	$user_school = get_user_meta(get_current_user_id(), 'School', true);
	$skip_school_enforcement = false;
	if (function_exists('educare_get_user_accessible_classes') && !current_user_can('manage_options')) {
		$assigned_classes_for_user = educare_get_user_accessible_classes();
		$skip_school_enforcement = !empty($assigned_classes_for_user);
	}
	
	if ($user_school && !$skip_school_enforcement) {
		// unset user data if include
		unset($offset_query["school"]);
		// Then add real data
		$offset_query['School'] = $user_school;
	}

	// echo '<pre>';	
	// print_r($offset_query);	
	// echo '</pre>';

	// ENFORCE CLASS RESTRICTIONS for users with assigned classes (skip for exam admins)
	if (function_exists('educare_get_user_accessible_classes') && !current_user_can('manage_options') && !current_user_can('educare_examadmin') && !current_user_can('manage_educare_exams')) {
		$user_accessible_classes = educare_get_user_accessible_classes();
		
		// If user is assigned to all classes, treat as unrestricted (show "All" behavior).
		$enforce_class_restrictions = !empty($user_accessible_classes);
		if ($enforce_class_restrictions && function_exists('educare_get_all_classes')) {
			$all_classes = educare_get_all_classes();
			if (!empty($all_classes)) {
				$normalize_class = function($value) {
					return strtolower(trim((string) $value));
				};
				$normalized_assigned = array_values(array_unique(array_map($normalize_class, (array) $user_accessible_classes)));
				$normalized_all = array_values(array_unique(array_map($normalize_class, (array) $all_classes)));
				$missing_classes = array_diff($normalized_all, $normalized_assigned);
				if (empty($missing_classes)) {
					$enforce_class_restrictions = false;
				}
			}
		}
		
		if ($enforce_class_restrictions) {
			$normalize_class = function($value) {
				return strtolower(trim((string) $value));
			};
			
			$normalized_allowed = array_map($normalize_class, (array) $user_accessible_classes);
			
			// Resolve allowed classes to actual class values from the current table (prevents
			// empty results when assignment class names differ by case/whitespace).
			$table_classes = $wpdb->get_col("SELECT DISTINCT `Class` FROM $table WHERE `Class` IS NOT NULL AND `Class` != ''");
			$resolved_allowed_classes = array();
			if (!empty($table_classes)) {
				foreach ((array) $table_classes as $table_class) {
					if (in_array($normalize_class($table_class), $normalized_allowed, true)) {
						$resolved_allowed_classes[] = $table_class;
					}
				}
			}
			
			// Fallback to original assignments if no table match was found.
			if (empty($resolved_allowed_classes)) {
				$resolved_allowed_classes = $user_accessible_classes;
			}
			
			// Only set a default if no class filter is currently provided.
			if (!isset($offset_query['Class']) || trim((string) $offset_query['Class']) === '') {
				$offset_query['Class'] = $resolved_allowed_classes[0];
			}
			
			// Validate requested class with normalized compare.
			if (isset($offset_query['Class'])) {
				$current_class_normalized = $normalize_class($offset_query['Class']);
				$is_allowed = false;
				foreach ((array) $resolved_allowed_classes as $allowed_class) {
					if ($normalize_class($allowed_class) === $current_class_normalized) {
						$is_allowed = true;
						// Normalize to actual stored class value.
						$offset_query['Class'] = $allowed_class;
						break;
					}
				}
				
				if (!$is_allowed) {
					$offset_query['Class'] = $resolved_allowed_classes[0];
				}
			}
		}
	}
	
	// Count total data for pagination, So, we need to ignore offset
	$total_query = $offset_query;
	// remove per-page data.
	unset($total_query['per-page']);
	$list_filter_fields = $total_query;
	// Dynamically genarate SQL
	$total_query = educare_dynamic_sql($total_query, $roles);
	// echo '<pre>';	
	// print_r($total_query);	
	// echo '</pre>';
	// Getting offset data (requred/main/called data)
	// for this we need to define $offset and $per_page to LIMIT query like this: "LIMIT $offset, $per_page" || "LIMIT 0, 5"
	$offset_query['offset'] = $offset;
	$offset_query['per-page'] = $per_page;
	$offset_query = educare_dynamic_sql($offset_query, $roles);

	// Process delete request
	$process = false;
	// $process = $wpdb->query("UPDATE wp_educare_results
	// 	SET `Status` = 'publish'
	// 	WHERE `Class` = 'Class 6' AND `Status` = 'scheduled'
	// 	ORDER BY id DESC");

	if (isset($_POST['update_status'])) {
		if ($change_status) {
			$process = $wpdb->query("UPDATE $table SET `Status`='$change_status' $total_query");
		}
		if ($change_pin_status) {
			$process = $wpdb->query("UPDATE $table SET `pin_status`='$change_pin_status' $total_query");
		}
	}

    // delete multiple data
    if (isset($_POST['delete_all'])) {
        // Deletion Whitelist + manage_options (see educare-deletion-whitelist)
        $protected_list = in_array( $roles, array( 'marks', 'results', 'teachers', 'students' ), true );
        $can_delete_list = function_exists( 'educare_user_can_delete_records' )
            ? educare_user_can_delete_records()
            : is_super_admin();
        if ( ! $protected_list ) {
            $can_delete_list = $can_delete_list
                || current_user_can( 'educare_examadmin' )
                || current_user_can( 'manage_educare_exams' );
        }
        if ( ! $can_delete_list ) {
            echo educare_show_msg(__('You do not have permission to delete items. Add your user or role on Deletion Whitelist (and ensure you have Administrator / manage_options).', 'educare'), false);
            // prevent delete
            $_POST['delete_all'] = null;
        } else {
		// delete linked WP users only for students/teachers (not marks/results)
		if ( $roles === 'students' || $roles === 'teachers' ) {
			$delete_where = $total_query;
			if ( function_exists( 'educare_results_sql_where_only' ) ) {
				$delete_where = educare_results_sql_where_only( $total_query );
			}
			$user_info = $wpdb->get_results("SELECT `user_id` FROM $table $delete_where");
			if ($user_info) {
				$total_user_info = count($user_info);
				$count_success = $count_error = 0;

				foreach ($user_info as $user_id) {
					if ( ! empty( $user_id->user_id ) && wp_delete_user( (int) $user_id->user_id ) ) {
						$count_success++;
					} else {
						$count_error++;
					}
				}

				echo educare_show_msg(sprintf(
					__(
						'Based on your request: Total %1$s %2$s (user) found. Successfully delete %3$s %2$s. Error to delete %4$s %2$s.',
						'educare'
					),
					esc_html($total_user_info),
					esc_html($roles),
					esc_html($count_success),
					esc_html($count_error)
				));
			} else {
				echo educare_show_msg(__('No user found to delete.', 'educare'));
			}
		}
        // delete data — strip ORDER BY / LIMIT (invalid on DELETE)
        $delete_sql = $total_query;
        if ( function_exists( 'educare_results_sql_where_only' ) ) {
            $delete_sql = educare_results_sql_where_only( $total_query );
        } else {
            $delete_sql = preg_replace( '/\s+LIMIT\s+\d+\s*,\s*\d+\s*$/i', '', $delete_sql );
            $delete_sql = preg_replace( '/\s+ORDER BY\s+.+$/i', '', $delete_sql );
        }
        $process = $wpdb->query( "DELETE FROM $table $delete_sql" );
        }
	}

    // delete single data
    if (isset($_POST['delete'])) {
        $protected_list = in_array( $roles, array( 'marks', 'results', 'teachers', 'students' ), true );
        $can_delete_list = function_exists( 'educare_user_can_delete_records' )
            ? educare_user_can_delete_records()
            : is_super_admin();
        if ( ! $protected_list ) {
            $can_delete_list = $can_delete_list
                || current_user_can( 'educare_examadmin' )
                || current_user_can( 'manage_educare_exams' );
        }
        if ( ! $can_delete_list ) {
            echo educare_show_msg(__('You do not have permission to delete this item. Add your user or role on Deletion Whitelist (and ensure you have Administrator / manage_options).', 'educare'), false);
        } else {
		if (isset($_POST['id']) && !empty($_POST['id'])) {
			$id = absint( $_POST['id'] );

			if ( $roles === 'results' && function_exists( 'educare_delete_results_group' ) ) {
				$group_row = $wpdb->get_row(
					$wpdb->prepare(
						"SELECT Class, `Group`, Exam, Year, School FROM {$table} WHERE id = %d",
						$id
					)
				);
				if ( $group_row ) {
					$process = educare_delete_results_group( $group_row );
				} else {
					$process = 0;
				}
			} else {
				if ( $roles === 'students' || $roles === 'teachers' ) {
					$user_info = $wpdb->prepare("SELECT `user_id` FROM $table WHERE `id` = %d", $id);
					$user_id = $wpdb->get_var($user_info);

					if ($user_id) {
						if (get_userdata($user_id) !== false) {
							if (!wp_delete_user($user_id)) {
								echo educare_show_msg(__('Failed to delete user.', 'educare'), false);
							}
						} else {
							echo educare_show_msg(__('User does not exist! in WP users list!', 'educare'), false);
						}
					}
				}

				$process = $wpdb->delete(
					$table,
					array(
						'id' => $id,
					)
				);
			}
		}
        }
	}

	// Show messages
	if (isset($_POST['update_status']) or isset($_POST['delete']) or isset($_POST['delete_all'])) {
		// Check if the update was successful
		if ( $process === false ) {
			// handle error
			echo educare_show_msg(__('There was an error processing your request.', 'educare'), false);
		} elseif ( $process == 0 ) {
			// no rows were updated, handle accordingly
			if (isset($_POST['update_status']) or isset($_POST['update_pin_status'])) {
				echo educare_show_msg(__('No changes were found in this request.', 'educare'));
			} else {
				echo educare_show_msg(sprintf(
					__('No %s found to delete', 'educare'),
					esc_html__($roles, 'educare')
				));
			}
			
		} else {
			// update was successful, handle accordingly
			// Execute the DELETE query
			if (isset($_POST['update_status'])) {
				echo educare_show_msg(sprintf(
					__('Successfully updated %s status', 'educare'),
					esc_html__($roles, 'educare')
				));
			} elseif (isset($_POST['delete'])) {
				echo educare_show_msg(sprintf(
					__('Successfully deleted %s', 'educare'),
					esc_html__($roles, 'educare')
				));
			} else {
				echo educare_show_msg(sprintf(
					__('Successfully deleted all %s', 'educare'),
					esc_html__($roles, 'educare')
				));
			}
		}
	}

				// Display data
	// Proccess query to face data
	
	// Show notice for class-assigned users about data restrictions (skip for exam admins)
	if (function_exists('educare_get_user_accessible_classes') && !current_user_can('manage_options') && !current_user_can('educare_examadmin') && !current_user_can('manage_educare_exams')) {
		$user_accessible_classes = educare_get_user_accessible_classes();
		if (!empty($user_accessible_classes)) {
			$current_class = isset($offset_query['Class']) ? $offset_query['Class'] : $user_accessible_classes[0];
			echo '<div class="notice notice-info" style="background: #d1ecf1; border: 1px solid #bee5eb; padding: 15px; margin-bottom: 20px; border-radius: 4px; color: #0c5460;">';
			echo '<strong>🔒 Data Access Restricted</strong><br>';
			echo 'You are viewing results for class: <strong>' . esc_html($current_class) . '</strong><br>';
			echo '<small>Only results from your assigned classes are displayed for security reasons.</small>';
			echo '</div>';
		}
	}
	
	// Count total data for pagination
	if ( $roles === 'results' && function_exists( 'educare_results_get_grouped_list' ) ) {
		$grouped_list = educare_results_get_grouped_list( $list_filter_fields, $offset, $per_page );
		$total_data   = $grouped_list['total'];
		$opset_data   = $grouped_list['rows'];
	} else {
		$total_data = $wpdb->get_var("SELECT COUNT(*) FROM  $table $total_query");
		// Face||Getting main data
		$opset_data = $wpdb->get_results("SELECT * FROM $table $offset_query");
	}
	// for preview $total_data
	// echo '<pre>';
	// print_r($total_data);
	// echo '</pre>';
	// for preview $opset_data || main data
	// echo '<pre>';
	// print_r($opset_data);
	// echo '</pre>';

	$total_pages = ceil($total_data / $per_page);
	$second_last = $total_pages - 1;

	// Check requred fields data
	$requred = educare_check_status('display');
	// Getting all requered field key and title
	$requred_title = educare_requred_data($requred, true, true);

	if ($requred_title) {
		?>
		
		<form method="get" id="filter_data" class="add_results">
			<?php
			foreach ($_GET as $key => $value) {
				if ($key == 'page-no') {
					continue;
				}
				echo '<input type="hidden" name="'.esc_attr( $key ).'" value="'.esc_attr( $value ).'">';
			}

			if ($front) {
				$db_for = $roles;
	
				if ($db_for == 'marks') {
					$db_for = 'mark-sheet';
				}
	
				echo '<input type="hidden" name="'.esc_attr( educare_check_status("front_dashboard") ).'" value="educare-'.esc_attr( $db_for ).'">';
			}
			?>

			<div class="content">
				<?php
				// Check if user has class assignments and implement filter restrictions (skip for exam admins)
				$user_has_class_restrictions = false;
				$user_accessible_classes = array();
				
				if (function_exists('educare_get_user_accessible_classes') && !current_user_can('educare_examadmin') && !current_user_can('manage_educare_exams')) {
					$user_accessible_classes = educare_get_user_accessible_classes();
					$user_has_class_restrictions = !empty($user_accessible_classes) && !current_user_can('manage_options');
					
					// If assigned to all classes, remove class restrictions and restore "All" filter.
					if ($user_has_class_restrictions && function_exists('educare_get_all_classes')) {
						$all_classes = educare_get_all_classes();
						if (!empty($all_classes)) {
							$normalize_class = function($value) {
								return strtolower(trim((string) $value));
							};
							$normalized_assigned = array_values(array_unique(array_map($normalize_class, (array) $user_accessible_classes)));
							$normalized_all = array_values(array_unique(array_map($normalize_class, (array) $all_classes)));
							$missing_classes = array_diff($normalized_all, $normalized_assigned);
							if (empty($missing_classes)) {
								$user_has_class_restrictions = false;
							}
						}
					}
				}
				
				// Show access control notice for class-assigned users
				if ($user_has_class_restrictions) {
					echo '<div class="notice notice-info" style="background: #d1ecf1; border: 1px solid #bee5eb; padding: 15px; margin-bottom: 20px; border-radius: 4px; color: #0c5460;">';
					echo '<strong>🔒 Class Access Control Active</strong><br>';
					echo 'You can only view and filter data for your assigned classes: <strong>' . esc_html(implode(', ', $user_accessible_classes)) . '</strong><br>';
					echo '<small>The "All" filter option has been removed for security reasons. Your first assigned class has been automatically selected.</small>';
					echo '</div>';
					
					// Auto-select the first assigned class if no class is currently selected
					if (empty($Class) && !empty($user_accessible_classes)) {
						$Class = $user_accessible_classes[0];
					}
					
					// Add JavaScript to auto-select class for restricted users
					if ($user_has_class_restrictions && !empty($user_accessible_classes)) {
						echo '<script>
						document.addEventListener("DOMContentLoaded", function() {
							var classSelect = document.getElementById("Class");
							if (classSelect && classSelect.value === "") {
								classSelect.value = "' . esc_js($user_accessible_classes[0]) . '";
								// Trigger change event to update dependent fields
								var event = new Event("change");
								classSelect.dispatchEvent(event);
							}
						});
						</script>';
					}
				}
				?>
				
				<div class="select add-subject">
					<div class="select">
						<div>
							<p id='Class_label'><?php _e(sprintf(__('Select %s', 'educare'), __(esc_html($requred_title['Class']), 'educare'))); ?>:</p>
							<select id='Class' name="Class">
								<?php if (!$user_has_class_restrictions): ?>
								<option value=""><?php _e(__('All', 'educare')); ?></option>
								<?php endif; ?>
								<?php educare_get_options('Class', $Class);?>
							</select>
						</div>

						<div>
							<p id='Exam_label'><?php _e(sprintf(__('Select %s', 'educare'), __(esc_html($requred_title['Exam']), 'educare'))); ?>:</p>
							<select id='Exam' name="Exam">
								<?php if (!$user_has_class_restrictions): ?>
								<option value=""><?php _e(__('All', 'educare')); ?></option>
								<?php endif; ?>
								<?php educare_get_options('Exam', $Exam);?>
							</select>
						</div>
					</div>

				</div>

				<div class="select">
					<div>
						<p><?php _e(sprintf(__('Select %s', 'educare'), __(esc_html($requred_title['Group']), 'educare'))); ?>:</p>
						<select id='Groups' name="Group">
							<?php if (!$user_has_class_restrictions): ?>
							<option value=""><?php _e(__('All', 'educare')); ?></option>
							<?php endif; ?>
							<?php educare_get_options('Group', $Group);?>
						</select>
					</div>
					<div>
						<p><?php _e(sprintf(__('Select %s', 'educare'), __(esc_html($requred_title['Year']), 'educare'))); ?>:</p>
						<select id='Year' name="Year">
							<?php if (!$user_has_class_restrictions): ?>
							<option value=""><?php _e(__('All', 'educare')); ?></option>
							<?php endif; ?>
							<?php educare_get_options('Year', $Year);?>
						</select>
					</div>
				</div>

				<div class="select">
					<div>
						<p><?php _e(__('Order By', 'educare')); ?>:</p>
						<select id='order_by' name="order_by">
							<option value='id' <?php esc_attr(selected( 'id', $order_by )) ;?>><?php _e(__('Time', 'educare')); ?></option>
							<option value='Name' <?php esc_attr(selected( 'Name', $order_by )) ;?>><?php _e(__(esc_html($requred_title['Name']), 'educare')); ?></option>
							<option value='Roll_No' <?php esc_attr(selected( 'Roll_No', $order_by )) ;?>><?php _e(__(esc_html($requred_title['Roll_No']), 'educare')); ?></option>
							<option value='Regi_No' <?php esc_attr(selected( 'Regi_No', $order_by )) ;?>><?php _e(__(esc_html($requred_title['Regi_No']), 'educare')); ?></option>
						</select>
					</div>
					
					<div>
						<p><?php _e(__('Asc', 'educare')); ?>/<?php _e(__('Desc', 'educare')); ?>:</p>
						<select id='select_order' name="order">
							<option value='DESC' <?php esc_attr(selected( 'DESC', $Status )) ;?>><?php _e(__('Desc', 'educare')); ?></option>
							<option value='ASC' <?php esc_attr(selected( 'ASC', $Status )) ;?>><?php _e(__('Asc', 'educare')); ?></option>
						</select>
					</div>
				</div>

				<div class="select">
					<div>
						<p><?php _e(__(esc_html($requred_title['user_pin']), 'educare')); ?>:</p>
						<select id="pin_status" name="pin_status">
							<?php if (!$user_has_class_restrictions): ?>
							<option value=""><?php _e(__('All', 'educare')); ?></option>
							<?php endif; ?>
							<option value="valid" <?php esc_attr(selected( 'valid', $pin_status )) ;?>><?php _e(__('Valid', 'educare')); ?></option>
							<option value="expire" <?php esc_attr(selected( 'expire', $pin_status )) ;?>><?php _e(__('Expire', 'educare')); ?></option>
						</select>
					</div>

					<div>
						<p><?php _e(sprintf(__('Change User Pin', 'educare'), 'educare')); ?>:</p>
						<select id="changepin_status" name="change_pin_status">
							<option value=""><?php _e(__('No Change', 'educare')); ?></options>
							<option value="valid" <?php esc_attr(selected( 'valid', $change_pin_status )) ;?>><?php _e(__('Valid', 'educare')); ?></option>
							<option value="expire" <?php esc_attr(selected( 'expire', $change_pin_status )) ;?>><?php _e(__('Expire', 'educare')); ?></option>
						</select>
					</div>
				</div>

				<div class="select">
					<div>
						<p><?php _e(__('Visibility', 'educare')); ?>:</p>
						<select id="Status" name="Status">
							<option value=""><?php _e(__('All', 'educare')); ?></options>
							<option value="publish" <?php esc_attr(selected( 'publish', $Status )) ;?>><?php _e(__('Publish', 'educare')); ?></option>
							<option value="scheduled" <?php esc_attr(selected( 'scheduled', $Status )) ;?>><?php _e(__('Scheduled', 'educare')); ?></option>
						</select>
					</div>

					<div>
						<p><?php _e(__('Change Visibility', 'educare')); ?>:</p>
						<select id="changeStatus" name="change_status">
							<option value=""><?php _e(__('No Change', 'educare')); ?></options>
							<option value="publish" <?php esc_attr(selected( 'publish', $change_status )) ;?>><?php _e(__('Publish', 'educare')); ?></option>
							<option value="scheduled" <?php esc_attr(selected( 'scheduled', $change_status )) ;?>><?php _e(__('Scheduled', 'educare')); ?></option>
						</select>
					</div>
				</div>

				<div class="select">
					<?php 
					$selected_school = '';
					if (isset($_GET['School'])) {
						$selected_school = $_GET['School'];
					}
					educare_show_school($selected_school);
					?>
					<div>
						<p><?php _e('Search', 'educare');?>: </p>
						<input type="text" name="search" value="<?php echo $search?>" placeholder="<?php _e(__('Type here for search', 'educare')); ?>">
					</div>
				</div>

					<div class="button-container select">
					<button id="filter" type="submit" name="filter" class="educare_button" style="margin: 0;"><i class="dashicons dashicons-filter"></i> <?php _e(__('Filter', 'educare')); ?></button>

					<button id="update_status" type="submit" name="update_status" class="educare_button" style="margin: 0;"><i class="dashicons dashicons-update"></i> <?php _e(__('Update', 'educare')); ?></button>

						<?php 
						// Delete All: Deletion Whitelist + manage_options on Mark Sheet / All Results / Students / Teachers
						$show_delete_all = false;
						if ($roles === 'marks' || $roles === 'results' || $roles === 'teachers' || $roles === 'students') {
							$show_delete_all = function_exists( 'educare_user_can_delete_records' )
								? educare_user_can_delete_records()
								: is_super_admin();
						} else {
							$show_delete_all = true;
						}
						if ( $show_delete_all ) {
							echo '<button id="delete_all" type="submit" name="delete_all" class="educare_button" style="margin: 0;"><i class="dashicons dashicons-trash"></i> ' . __('Delete', 'educare') . '</button>';
						}
						?>
				</div>

			</div>
		</form>

		<?php
	} else {
		// database error
		echo educare_show_msg(__('Search and filte system is not showing. Because, There has been a critical error on this website. Please go to Educare settings, then scroll down and click <b>Reset Settings</b> button.', 'educare'), false);
	}

	if ($search) {
		echo '<h4 class="center">'.__('Search results for', 'educare').' : '.esc_html($search).'</h4>';
	}

	echo '<h5 class="center">'.sprintf(__('Total %s data found', 'educare'), __(esc_html($total_data))).'</h5>';
	?>

	<div class="table_container">
		<table class="view_results <?php echo esc_attr( $roles );?>">
			<thead>
				<tr>
				<th class="serial-no"><?php _e(__('No.', 'educare')); ?></th>

				<?php 
				$photos = educare_check_status('photos');
				$default_data = educare_check_status('display');
				// hide password fields
				if ($roles != 'students') unset($default_data->user_pin);

				$col = 0;

				if ($photos == 'checked' && $roles != 'marks') {
					$col++;
					echo '<th>'.__('Photos', 'educare').'</th>';
				}

				$ignore_data = educare_roles_wise_filed(array('roles' => $roles, 'get_ignore' => true));
				$ignore_thead = array();
				foreach ($ignore_data as $key => $value) {
					$ignore_thead[$value] = $value;
				}
				// All Results list: group by class/exam/year like Mark Sheet (hide per-student columns).
				if ( $roles === 'results' ) {
					foreach ( array( 'Name', 'Roll_No', 'Regi_No', 'Results', 'GPA' ) as $results_list_ignore ) {
						$ignore_thead[ $results_list_ignore ] = $results_list_ignore;
					}
				}
				// Show group for student and results and hide for teachers or others roles
				if ($roles == 'students' or $roles == 'results') unset($ignore_thead['Group']);
				
				if ($default_data) {
					foreach ($default_data as $key => $value) {
						if (key_exists($key, $ignore_thead)) {
							continue;
						}

						$default_check = educare_check_status($key, true);
						if ($default_check) {
							$col++;
							echo "<th>".esc_html__($default_check, 'educare')."</th>";
						}
					}
				}
				?>

				<th><?php _e(__('Action', 'educare')); ?></th>
				</tr>
			</thead>

			<tbody>
				<?php
				if ($total_data) {
					$count = $offset + 1;

					$wp_page_url = $url;

					foreach($opset_data as $print) {
						$id = $print->id;
						if (isset($_POST['remove'])) {
							$wpdb->delete( $tablename, array( 'id' => $id ));
						} else {
							$Details = $print->Details;
							$Details = json_decode($Details);
							$others = json_decode($print->Others);

							echo '<tr>';
								echo "<td>".esc_html($count++)."</td>";
								
								if ($photos == 'checked' && $roles != 'marks' && $roles != 'results') {
									if ($others && isset($others->Photos)) {
										$Photos = educare_get_attachment($others->Photos);
										echo "<td><img src='".esc_url($Photos)."' class='user-img' alt='IMG'/></td>";
									} else {
										echo "<td>".__('No Photo', 'educare')."</td>";
									}
								}
									
								$results_button = '';
								$results_title = sprintf(__('View %s', 'educare'), esc_html__($roles, 'educare'));
								$results_value = '&#xf177';

								if ($default_data) {
									foreach ($default_data as $key => $value) {
										if (key_exists($key, $ignore_thead)) {
											continue;
										}

										$default_check = educare_check_status($key, true);
										if ($default_check) {
											if (isset($print->$key) && $print->$key) {
												if ($key == 'user_pin') {
													echo "<td>".esc_html(educare_decrypt_data($print->$key))."</td>";
												} else {
													echo "<td>".esc_html($print->$key)."</td>";
												}
												
											} else {
												if ($key == 'Group') {
													echo "<td>".__('N/A', 'educare')."</td>";
												} else {
													echo "<td class='error'>".__('N/A', 'educare')."</td>";
													$results_button = 'error';
													$results_value = '&#xf530';
													$results_title = sprintf(__('This %s is not visible for users. Because, some required field are empty. Fill all the required field carefully. Otherwise, users getting arror notice when someone find this %s. Click pen (Edit) button for fix this issue.', 'educare'), esc_html( $roles ), esc_html__( $roles, 'educare' ));
												}
											}
										}
									}
								}
								?>

								<td>
									<div class="action_menu">
										<input type="submit" class="button action_button" value="&#xf349">
										<menu class="action_link">

											<?php
											// $admin_url = admin_url();
											// $link = $admin_url;
											$link = $wp_page_url;

											if ($front) {
												$get_page = educare_check_status("front_dashboard");
											} else {
												$get_page = 'page';
											}

											if (isset($_GET['page'])) {
												$page = sanitize_text_field( $_GET['page'] );
												$link .= esc_attr($get_page).'='.$page;
											} else {
												$link .= esc_attr($get_page).'=educare-all-'.$roles.'';
											}

											// Atik

											if ($roles == 'students' || $roles == 'teachers') {
												$url = '/'.educare_check_status("profiles_page");
												$url .= '?&profiles_id=' . $id.'&profiles_for=' . $roles;
											} else {
												$url = $link;
												$url .= '&profiles=' . $id;
											}
											?>

											<form class="educare-modify" method="post" id="educare_results">
												<?php
												if ($roles == 'marks' || $roles == 'results') {
													$students_list_nonce = wp_create_nonce( 'students_list' );
													echo '<input type="hidden" name="students_list_nonce" value="'.esc_attr($students_list_nonce).'">';
													echo '<input type="hidden" name="students_list" value="students_list">';

													$current_user_id = get_current_user_id();
													$educare_user_id = get_user_meta($current_user_id, 'user_id', true);
													$educare_user_data = educare_get_users_data($educare_user_id, 'teachers');

													// Check if users is a teachers
													if ($educare_user_data) {
														$educare_user_sub = json_decode($educare_user_data->Subject, true);

														if ($educare_user_sub) {
															if (key_exists('all', $educare_user_sub)) {
																// current($educare_user_sub['all']);
																echo '<input type="hidden" name="Subject" value="'.esc_attr(current($educare_user_sub['all'])).'">';
															}
														}
													}

													echo '<input type="hidden" name="Class" value="'.esc_attr($print->Class).'">';
													echo '<input type="hidden" name="Exam" value="'.esc_attr($print->Exam).'">';
													echo '<input type="hidden" name="Year" value="'.esc_attr($print->Year).'">';
													echo '<input type="hidden" name="Group" value="'.esc_attr($print->Group).'">';
													echo '<input type="hidden" name="School" value="'.esc_attr($print->School).'">';

													if ( $roles === 'results' ) {
														$bulk_edit_url = function_exists( 'educare_get_results_bulk_admin_url' )
															? educare_get_results_bulk_admin_url( $print, 'edit' )
															: add_query_arg( 'update-data', '1', $link );
														$bulk_view_url = function_exists( 'educare_get_class_results_view_url' )
															? educare_get_class_results_view_url( $print )
															: ( function_exists( 'educare_get_results_bulk_admin_url' )
																? educare_get_results_bulk_admin_url( $print, 'view_admin' )
																: add_query_arg( 'update-data', '1', $link ) );
														$view_icon_class = ( 'error' === $results_button ) ? 'dashicons-warning' : 'dashicons-visibility';
														echo '<a class="button educare-action-view" href="' . esc_url( $bulk_view_url ) . '" target="_blank" title="' . esc_attr( $results_title ) . '"><span class="dashicons ' . esc_attr( $view_icon_class ) . '" aria-hidden="true"></span></a>';
													} else {
														$bulk_view_action = function_exists( 'educare_get_results_bulk_admin_url' )
															? educare_get_results_bulk_admin_url( $print, 'add' )
															: add_query_arg( 'add-data', '1', $link );
														$bulk_edit_action = $bulk_view_action;
														echo '<input class="button" type="submit" name="view" value="' . wp_check_invalid_utf8($results_value) . '" title="'.sprintf(__('View %s', 'educare'), esc_attr__( $roles, 'educare' )).'" formaction="'.esc_attr( $bulk_view_action ).'" formtarget="_blank">';
													}

													// Edit || Update button visibility based on capabilities, not only super admin status.
													$can_edit_current_role = true;
													if ($roles === 'students') {
														$can_edit_current_role = is_super_admin() || current_user_can('edit_educare_students');
													} elseif ($roles === 'teachers') {
														$can_edit_current_role = is_super_admin() || current_user_can('edit_educare_teachers');
													} elseif ($roles === 'results' || $roles === 'marks') {
														$can_edit_current_role = is_super_admin() || current_user_can('edit_educare_results');
													}
													// Principal cannot edit teachers records.
													if (educare_is_principal() && $roles === 'teachers') {
														$can_edit_current_role = false;
													}
													if ($can_edit_current_role) {
														if ( $roles === 'results' ) {
															$edit_title = sprintf( __( 'Edit %s', 'educare' ), esc_attr__( $roles, 'educare' ) );
															echo '<a class="button educare-action-edit" href="' . esc_url( $bulk_edit_url ) . '" target="_blank" title="' . esc_attr( $edit_title ) . '"><span class="dashicons dashicons-edit" aria-hidden="true"></span></a>';
														} else {
															echo '<input class="button" type="submit" name="edit" value="&#xf464" title="'.sprintf(__('Edit %s', 'educare'), esc_attr__( $roles, 'educare' )).'" formaction="'.esc_attr( $bulk_edit_action ).'" formtarget="_blank">';
														}
													}
												} else {
													$nonce = wp_create_nonce( 'educare_form_nonce' );
													echo '<input type="hidden" name="nonce" value="'.esc_attr($nonce).'">';

													// View Button
													echo '<input class="button" type="submit" ' . esc_attr($results_button) . ' name="view" value="' . wp_check_invalid_utf8($results_value) . '" title="' . esc_attr($results_title) . '" formaction="' . esc_url($url) . '" formtarget="_blank">';

													// Edit || Update button visibility based on capabilities, not only super admin status.
													$can_edit_current_role = true;
													if ($roles === 'students') {
														$can_edit_current_role = is_super_admin() || current_user_can('edit_educare_students');
													} elseif ($roles === 'teachers') {
														$can_edit_current_role = is_super_admin() || current_user_can('edit_educare_teachers');
													} elseif ($roles === 'results' || $roles === 'marks') {
														$can_edit_current_role = is_super_admin() || current_user_can('edit_educare_results');
													}
													// Principal cannot edit teachers records.
													if (educare_is_principal() && $roles === 'teachers') {
														$can_edit_current_role = false;
													}
													if ($can_edit_current_role) {
														echo '<input class="button" type="submit" name="edit" value="&#xf464" title="'.sprintf(__('Edit %s', 'educare'), esc_attr__( $roles, 'educare' )).'" formaction="'.esc_url($link).'&update-data" formtarget="_blank">';
													}
												}
												
												// Define data ID
												echo '<input type="hidden" name="id" value="'.esc_attr( $id ).'">';
												echo '<input type="hidden" name="roles" value="'.esc_attr( $roles ).'">';

                                                // Remove || Delete Button (Deletion Whitelist + manage_options on protected list pages)
                                                $show_row_delete = ! ( $roles === 'marks' || $roles === 'results' || $roles === 'teachers' || $roles === 'students' );
                                                if ( ! $show_row_delete ) {
                                                    $show_row_delete = function_exists( 'educare_user_can_delete_records' )
                                                        ? educare_user_can_delete_records()
                                                        : is_super_admin();
                                                }
                                                if ( $show_row_delete ) {
                                                echo '<input class="button error" type="submit" name="delete" value="&#xf182" title="'.sprintf(__('Delete %s', 'educare'), esc_attr__( $roles, 'educare' )).'">';
                                                }
												?>

											</form>
										</menu>
									</div>
								</td>
								<?php
							echo '</tr>';
						}
					}
				} else {
					echo "<tr><td colspan='".esc_attr($col+2)."'><span class='error'>".sprintf(__('%s not found', 'educare'), esc_html__( $roles, 'educare' ))."</span></td></tr>";
				}
			echo "</tbody>";
		echo "</table>";
	echo "</div>";

	// Pagination
	if ($total_data) {
		// For ajax response
		// $url = $_SERVER["REQUEST_URI"];

		// if (key_exists('HTTP_REFERER', $_SERVER)) {
		// 	$url = $_SERVER["HTTP_REFERER"];
		// }
		
		?>
		<div class='page_status center'>
			<small>
				<?php _e(sprintf(__('Page %d Of %d', 'educare'), esc_html($page_no), esc_html($total_pages))) ?>
			</small>
		</div>

		<ul class="pagination">
			<?php 
			if ($page_no > 1) {
				// echo "<li><a data-id='1' href='?page_no=1'>First</a></li>"; 
			}
			?>
			
			<li <?php if ($page_no <= 1) { echo "class='disabled'"; } ?>>
			<a <?php echo "data-id='$previous'";?> <?php if($page_no > 1) { echo "href='". $pageURL ."page-no=$previous'"; } ?>>&laquo;</a>
			</li>
					
			<?php
			// Display first and second page
			$first_page = "<li><a data-id='1' href='". $pageURL ."page-no=1'>1</a></li>
			<li><a data-id='2' href='". $pageURL ."page-no=2'>2</a></li>
			<li><span>...</span></li>";
			// Display last and second-last page
			$last_page = "<li><span>...</span></li>
			<li><a data-id='$second_last' href='". $pageURL ."page-no=$second_last'>$second_last</a></li>
			<li><a data-id='$total_pages' href='". $pageURL ."page-no=$total_pages'>$total_pages</a></li>";
			
			function fixbd_get_page($counter, $page_no, $url = '?') {
				if ($counter == $page_no) {
					echo "<li class='current'>$counter</li>";
				} else {
					echo "<li><a data-id='$counter' href='". $url ."page-no=$counter'>$counter</a></li>";
				}
			}
			
			if ($total_pages <= 10) {
				/**
				* Display all (10) page if total page qual and less then 10
				* Exp structure: 
				
				1.2.3.4.5.6.7.8.9.10
				
				*
				*/
				for ($counter = 1; $counter <= $total_pages; $counter++) {
					fixbd_get_page($counter, $page_no, $pageURL);
				}
			}
			
			elseif ($total_pages > 10) {
				if ($page_no <= 4) {
					/**
					* Display last 2 page and first 8 page (with ...)
					* Exp structure: 
					
												($last_page)
					1.2.3.4.5.6.7 ... 11.12
					
					*
					*/
					for ($counter = 1; $counter < 8; $counter++) {		 
						fixbd_get_page($counter, $page_no, $pageURL);
					}
					
					// Display last 2 page
					echo $last_page;
				}
			
				elseif ($page_no > 4 && $page_no < $total_pages - 4) {
					/**
					* let's do -
					* Begin display first 2 page
					* Then center pagination with 2 page before and after
					* Then display last 2 page
					* Exp structure:
					
												($center)
					($first_page) 1.2 ... 3.4.5.6.7 ... 11.12 ($last_page)
					
					*
					*/
					// Display first 2 page
					echo $first_page;
					
					/**
					* Display center with 2 page before and after
					* Exp structure: 
					
								center
					3 < 4 < =(5)= > 6 > 7
					
					*
					*/

					for ($counter = $page_no - $center; $counter <= $page_no + $center; $counter++) {			
						fixbd_get_page($counter, $page_no, $pageURL);
					}
					
					// Display last 2 page
					echo $last_page;
				} else {
					/**
					* Display first 2 page and last 8 page (with ...)
					* Exp structure: 
					
					($first_page)
					1.2 ... 6.7.8.9.10.11.12
					
					*
					*/
						echo $first_page;
					
					for ($counter = $total_pages - 6; $counter <= $total_pages; $counter++) {
						fixbd_get_page($counter, $page_no, $pageURL);      
					}
				}
			}
			?>
			
			<li <?php if($page_no >= $total_pages){ echo "class='disabled'"; } ?>>
			<a <?php echo "data-id='$next'";?> <?php if($page_no < $total_pages) { echo "href='". $pageURL ."page-no=$next'"; } ?>>&raquo;</a>
			</li>
			
				<?php if ($page_no < $total_pages) {
				// echo "<li><a data-id='$total_pages' href='?page_no=$total_pages'>Last &rsaquo;&rsaquo;</a></li>";
			} ?>
			
		</ul>

		<div id="educareResults">
			<form class="box">
				<?php
				foreach ($_GET as $key => $value) {
					echo '<input type="hidden" name="'.esc_attr( $key ).'" value="'.esc_attr( $value ).'">';
				}
				?>

				<div class="row">
					<div class="col-25">
						<label for="page-no"><?php _e('Page No', 'educare');?>:</label>
					</div>
					<div class="col-75">
						<input type="number" id="page-no" name="page-no" value="<?php echo $page_no; ?>" placeholder="<?php echo $page_no; ?>">
					</div>
				</div>
				<div class="row">
					<div class="col-25">
						<label for="per-page"><?php _e('Per Page', 'educare');?>:</label>
					</div>
					<div class="col-75">
						<input type="number" id="per-page" name="per-page" value="<?php echo $per_page; ?>" placeholder="<?php echo $per_page; ?>">
					</div>
				</div>
				
				<div class="row">
					<div class="col-25"></div>
					<div class="col-75">
						<input type="submit" value="<?php _e('Go', 'educare');?>">
					</div>
				</div>
			</form>
		</div>
		<?php
	}
}



/**
 * Educare add marks
 * 
 * usage: educare_add_marks('marks')
 * 
 * @since 1.4.2
 * @last-update 3.4.8
 * 
 * @param string $db			for specific users or data (Students, Teachers, Results, Marks...)
 * @param int $per_page 		Data per (one) page. Default is 15 (baseed on educare settings)
 * 
 * @return void|HTML
 */
function educare_add_marks($db = 'marks', $per_page = null, $front = false) {
	global $wpdb;
	// Define table name to access data
	$roles = 'students';
	$table = $wpdb->prefix.EDUCARE_PREFIX.$roles;
	
	// Define all empty fields to ignore php error
  $Year = $Class = $Group = $Exam = $Subject = $search = $School = $Date = $order_by = $order = '';

	// default data per page when page load
	if (!$per_page) {
		$per_page = educare_check_status('data_per_page');
	}
	// default page when page load
	$page_no = 1;
	// Center pagination
	$center = 2;

	$requred = educare_check_status('display');
	// Getting all requered field key and title
	$requred_title = educare_requred_data($requred, true);

  // Simple file logger for marks debug
  if (!function_exists('educare_debug_log')) {
    function educare_debug_log($channel, $message) {
      $upload_dir = wp_upload_dir();
      $dir = trailingslashit($upload_dir['basedir']) . 'educare-debug';
      if (!file_exists($dir)) {
        wp_mkdir_p($dir);
      }
      $file = trailingslashit($dir) . 'educare-' . sanitize_file_name($channel) . '.log';
      $timestamp = date('Y-m-d H:i:s');
      if (is_array($message) || is_object($message)) {
        $message = print_r($message, true);
      }
      @file_put_contents($file, "[$timestamp] $message\n", FILE_APPEND);
    }
  }

  // Early: handle direct POST save for marks regardless of students_list flag
  if ((isset($_POST['add_marks']) || isset($_POST['publish_marks']) || isset($_POST['crud_marks'])) && isset($_POST['marks'])) {
    $publish = isset($_POST['publish_marks']);
    educare_debug_log('marks', 'Early save trigger in educare_add_marks. publish=' . ($publish ? '1' : '0') . ' Class=' . (isset($_POST['Class'])?$_POST['Class']:'') . ' Exam=' . (isset($_POST['Exam'])?$_POST['Exam']:'') . ' Year=' . (isset($_POST['Year'])?$_POST['Year']:'') . ' Subject='.(isset($_POST['Subject'])?$_POST['Subject']:''). ' students='.(isset($_POST['marks'])?count((array)$_POST['marks']):0));
    // Persist selection via GET so the page re-renders with the same filters and student list
    $persist_keys = array('Class','Group','Subject','Exam','Year','School');
    foreach ($persist_keys as $k) {
      if (isset($_POST[$k])) { $_GET[$k] = sanitize_text_field($_POST[$k]); }
    }
    $_GET['students_list'] = true;
    // Provide a valid nonce for the GET verification step to avoid spurious "Invalid Request"
    if (function_exists('wp_create_nonce')) {
        $_GET['students_list_nonce'] = wp_create_nonce('students_list');
    }
    // Save marks but do not exit; allow page to render again with same state
    educare_save_marks($publish);
  }

  // Keep mark-sheet filters in GET after syncing from results (same idea as early save handler)
  if ( isset( $_POST['sync_marks_from_results'] ) && isset( $_POST['Class'], $_POST['Exam'], $_POST['Year'] ) ) {
    $persist_keys = array( 'Class', 'Group', 'Subject', 'Exam', 'Year', 'School', 'selected_student_ids' );
    foreach ( $persist_keys as $k ) {
      if ( isset( $_POST[ $k ] ) ) {
        $_GET[ $k ] = sanitize_text_field( wp_unslash( $_POST[ $k ] ) );
      }
    }
    $_GET['students_list'] = true;
    if ( function_exists( 'wp_create_nonce' ) ) {
      $_GET['students_list_nonce'] = wp_create_nonce( 'students_list' );
    }
  }

	// allow edit when click edit button
	if (isset($_POST['students_list'])) {
		$get_data = array(
			'Class' => '',
			'Exam' => '',
			'Year' => '',
			'Group' => '',
			'Subject' => '',
			'order_by' => 'id',
			'order' => 'DESC',
			'students_list_nonce' => '',
			'students_list' => true,
			'add-data' => true
		);

		if (key_exists('School', $requred_title)) {
			$get_data['School'] = '';
		}

		foreach ($get_data as $get_data_key => $get_data_value) {
			if (isset($_POST[$get_data_key])) {
				$get_data[$get_data_key] = sanitize_text_field($_POST[$get_data_key]);
			}
		}

		foreach ($get_data as $datkey => $datavalue) {
			$_GET[$datkey] = $datavalue;
		}
	}

	if (key_exists('School', $requred_title)) {
		$user_school = get_user_meta(get_current_user_id(), 'School', true);

		if ($user_school) {
			// Then add real data
			$_GET['School'] = $user_school;
		}
	}
	
	if (isset($_GET['page-no']) && $_GET['page-no']!='' && $_GET['page-no']!='0') {
		$page_no = $_GET['page-no'];
	}
	if (isset($_GET['per-page']) && $_GET['per-page']!=''&& $_GET['per-page']!='0') {
		$per_page = $_GET['per-page'];
	}

	// $url = crickup_admin_url();
	if ($front) {
		$url = '/'.educare_check_status("profiles_page").'/?';
	} else {
		$url = admin_url().'admin.php?';
	}

	if ($_GET) {
		$pageURL = $url;
		foreach ($_GET as $key => $value) {
			if (!$value) {
				continue;
			}

			$value = sanitize_text_field( $value );
			// Define dynamic variable
			$$key = $value;
			// Define page url
			$pageURL .= $key.'='.$value.'&';
		}
	} else {
		// Default page url
		$pageURL = admin_url().'admin.php?page=educare-all-students&';
	}

	// For Ajax request
	// $admin_page = $_REQUEST['page'];

	// ignore index page -1, and increase $per_page (by default 5) in each page
  $offset = ($page_no-1) * $per_page;
	// current page - 1
	$previous = $page_no - 1;
	// current page + 1
	$next = $page_no + 1;

	// Create SQL query for face data
	$offset_query = array();
	// Sample query structure
	/*
	$offset_query = array (
    'Class' => 'Class 6',
    'Exam' => 'Exam no 1',
    'Year' => 2022,
    'Status' => 'publish',
		'order_by' => 'id',
    'order' => 'DESC',
		'search' => 'StuDent',
		'offset' => 0,
		'per-page' => 5
	);
	*/
	// Return sample query
	// echo educare_dynamic_sql($create_sql);

	// Dynamically create $offset_query based on $_GET method. You can use $_POST, whatever you like. But, this is an data filtaring/searching functionality. So, it's bettter to use $_GET method.
	// Requred fields to add marks
	$requred_fields = array (
		'Class',
		'Exam',
		'Year'
	);

	if (key_exists('School', $requred_title)) {
		$requred_fields[] = 'School';
	}

	if ($db == 'attendance') {
    $key = array_search('Exam', $requred_fields);
    if ($key !== false) {
      unset($requred_fields[$key]);
    }
	}

	// Others fields to related with marks, for sort, search, group or subject wise student.
	$default_fields = array (
		'Group',
		'Subject',
		'order_by',
		'order'
	);

	// 1. for process marks fuctionality
	$default_fields = array_merge($requred_fields, $default_fields);
	$default_fields = educare_combine_fields($default_fields, '', $_GET, true);

	// 2. for save marks as specific Class, Exam and Year
	$requred_fields = educare_combine_fields($requred_fields, '', $default_fields, true);

	// 3. for get students list
	$search_students = $default_fields;
	if ($search) {
		$search_students['search'] = $search;
	}
	if (!$Group) {
		unset($search_students['Group']);
	}

	unset($search_students['Subject'], $search_students['Exam']);

	// 4. for pagination
	$offset_students = $search_students;
	$offset_students['offset'] = $offset;
	$offset_students['per-page'] = $per_page;

	// 5. for get marks data
	$search_marks = $requred_fields;
	
	if ($db == 'attendance') {
		$search_marks = array();
		$search_marks['Class'] = $Class;
		if ($Subject) {
			$search_marks['Subject'] = $Subject;
		}
		$requred_fields['Date'] = $search_marks['Date'] = $Date;
		$default_row = $search_marks;
	}
	

	// finaly creat dynamic sql
				$search_students = educare_dynamic_sql($search_students, $roles);
			$offset_students = educare_dynamic_sql($offset_students, $roles);
			$search_marks = educare_dynamic_sql($search_marks, $db);
			
			// Debug: Log the SQL queries for troubleshooting
			if (current_user_can('manage_options') && isset($_GET['students_list'])) {
				error_log("Educare Debug - Search Students SQL: " . $search_students);
				error_log("Educare Debug - Offset Students SQL: " . $offset_students);
				error_log("Educare Debug - Search Marks SQL: " . $search_marks);
			}

	// Forms
	// Check requred fields data
	$requred = educare_check_status('display');
	// Getting all requered field key and title
	$requred_title = educare_requred_data($requred, true, true);

	?>
	
	<form method="get" id="filter_data" class="add_results add_marks">
		<?php
		foreach ($_GET as $key => $value) {
			if ($key == 'page-no') {
				continue;
			}
			echo '<input type="hidden" name="'.esc_attr( $key ).'" value="'.esc_attr( $value ).'">';
		}

		if ($front) {
			$db_for = $db;

			if ($db_for == 'marks') {
				$db_for = 'mark-sheet';
			}

			echo '<input type="hidden" name="'.esc_attr( educare_check_status("front_dashboard") ).'" value="educare-'.esc_attr( $db_for ).'">';
		}
		?>

		<div class="content">
			<?php
			// SECURITY NOTICE: Show access control information for non-administrators
			if (!current_user_can('manage_options') && function_exists('educare_get_user_accessible_classes')) {
				$accessible_classes = educare_get_user_accessible_classes();
				if (empty($accessible_classes)) {
					echo '<div class="notice notice-warning" style="background: #fff3cd; border: 1px solid #ffeaa7; padding: 15px; margin-bottom: 20px; border-radius: 4px; color: #856404;">';
					echo '<strong>⚠️ Access Restricted</strong><br>';
					echo 'You have not been assigned to any classes. You cannot view or edit any student data.<br>';
					echo '<small>Contact an administrator to assign you to the appropriate classes.</small>';
					echo '</div>';
				} else {
					echo '<div class="notice notice-info" style="background: #d1ecf1; border: 1px solid #bee5eb; padding: 15px; margin-bottom: 20px; border-radius: 4px; color: #0c5460;">';
					echo '<strong>🔒 Class Access Control Active</strong><br>';
					echo 'You can only view and edit data for your assigned classes: <strong>' . esc_html(implode(', ', $accessible_classes)) . '</strong><br>';
					echo '<small>Other classes are hidden for security reasons.</small>';
					echo '</div>';
				}
			}
			?>
			
			<?php
			// Check if user has class assignments and implement filter restrictions
			$user_has_class_restrictions = false;
			$user_accessible_classes = array();
			
			if (function_exists('educare_get_user_accessible_classes')) {
				$user_accessible_classes = educare_get_user_accessible_classes();
				$user_has_class_restrictions = !empty($user_accessible_classes) && !current_user_can('manage_options');
				
				// If assigned to all classes, remove class restrictions and restore "All" filter.
				if ($user_has_class_restrictions && function_exists('educare_get_all_classes')) {
					$all_classes = educare_get_all_classes();
					if (!empty($all_classes)) {
						$normalize_class = function($value) {
							return strtolower(trim((string) $value));
						};
						$normalized_assigned = array_values(array_unique(array_map($normalize_class, (array) $user_accessible_classes)));
						$normalized_all = array_values(array_unique(array_map($normalize_class, (array) $all_classes)));
						$missing_classes = array_diff($normalized_all, $normalized_assigned);
						if (empty($missing_classes)) {
							$user_has_class_restrictions = false;
						}
					}
				}
			}
			
			// Auto-select the first assigned class if no class is currently selected
			if ($user_has_class_restrictions && empty($Class) && !empty($user_accessible_classes)) {
				$Class = $user_accessible_classes[0];
			}
			
			// Add JavaScript to auto-select class for restricted users
			if ($user_has_class_restrictions && !empty($user_accessible_classes)) {
				echo '<script>
				document.addEventListener("DOMContentLoaded", function() {
					var classSelect = document.getElementById("Class");
					if (classSelect && classSelect.value === "") {
						classSelect.value = "' . esc_js($user_accessible_classes[0]) . '";
						// Trigger change event to update dependent fields
						var event = new Event("change");
						classSelect.dispatchEvent(event);
					}
				});
				</script>';
			}
			?>
			
			<div class="select">
				<div>
					<p><?php _e(sprintf(__('Select %s', 'educare'), __(esc_html($requred_title['Class']), 'educare'))); ?>:</p>
					<select id="Class" name="Class" class="form-control">
						<?php if (!$user_has_class_restrictions): ?>
						<option value=""><?php _e(sprintf(__('Select %s', 'educare'), __(esc_html($requred_title['Class']), 'educare'))); ?></option>
						<?php endif; ?>
						<?php educare_get_options('Class', $Class);?>
					</select>
				</div>
				
				<div>
					<p><?php _e(sprintf(__('Select %s', 'educare'), __(esc_html($requred_title['Group']), 'educare'))); ?>:</p>
					<select id="Group" name="Group" class="form-control">
						<?php if (!$user_has_class_restrictions): ?>
						<option value="">All <?php echo esc_html($requred_title['Group']);?></option>
						<?php endif; ?>
						<?php educare_get_options('Group', $Group);?>
					</select>
				</div>
			</div>

			<div class="select">
				<div>
					<p><?php _e(sprintf(__('Select %s', 'educare'), __(esc_html($requred_title['Year']), 'educare'))); ?>:</p>
					<select id="Year" name="Year" class="form-control">
						<?php educare_get_options('Year', $Year);?>
					</select>
				</div>

				<div>
					<p><?php _e(sprintf(__('Select %s', 'educare'), __('Subject', 'educare'))); ?>:</p>
					<select id="Subject" name="Subject" class="form-control">
						<?php if (!$user_has_class_restrictions): ?>
						<option value=""><?php _e(__('All', 'educare'));?></option>
						<?php endif; ?>
						<?php 
						if ($Subject) {
							if ($Group) {
								educare_get_options_for_subject('Class', $Class, $Subject);
								educare_get_options_for_subject('Group', $Group, $Subject);
							} else {
								educare_get_options_for_subject('Class', $Class, $Subject);
							}
						} else {
							educare_get_options_for_subject('Class', $Class, $Subject);
						}
						?>
					</select>
				</div>
			</div>

			<?php
			if ($db == 'marks') {
				?>
				<div class="select">
					<div>
						<p><?php _e(sprintf(__('Select %s', 'educare'), __(esc_html($requred_title['Exam']), 'educare'))); ?>:</p>
						<select id="Exam" name="Exam" class="form-control">
							<?php educare_get_options('Exam', $Exam);?>
						</select>
					</div>

					<?php 
					$selected_school = '';
					if (isset($_GET['School'])) {
						$selected_school = $_GET['School'];
					}
					
					educare_show_school($selected_school);
					?>
				</div>
				<?php
			} else {
				echo '<div class="select"><div>';
				echo '<p>'.__('Select Date:', 'educare').'</p>';
				echo '<input type="date" name="Date" value="'.esc_attr($Date).'" placeholder="'.sprintf(__('Select %s', 'educare'), __('Date', 'educare')).'"></div>';

				$selected_school = '';
				if (isset($_GET['School'])) {
					$selected_school = $_GET['School'];
				}
				
				educare_show_school($selected_school);
				echo '</div>';
			}
			?>

			<div class="select">
				<div>
					<p><?php _e(__('Order By', 'educare')); ?>:</p>
					<select id='order_by' name="order_by">
						<option value='id' <?php esc_attr(selected( 'id', $order_by )) ;?>><?php _e(__('Time', 'educare')); ?></option>
						<option value='Name' <?php esc_attr(selected( 'Name', $order_by )) ;?>><?php _e(__(esc_html($requred_title['Name']), 'educare')); ?></option>
						<option value='Roll_No' <?php esc_attr(selected( 'Roll_No', $order_by )) ;?>><?php _e(__(esc_html($requred_title['Roll_No']), 'educare')); ?></option>
						<option value='Regi_No' <?php esc_attr(selected( 'Regi_No', $order_by )) ;?>><?php _e(__(esc_html($requred_title['Regi_No']), 'educare')); ?></option>
					</select>
				</div>
				
				<div>
					<p><?php _e(__('Asc', 'educare')); ?>/<?php _e(__('Desc', 'educare')); ?>:</p>
					<select id='select_order' name="order">
						<option value='DESC' <?php esc_attr(selected( 'DESC', $order )) ;?>><?php _e(__('Desc', 'educare')); ?></option>
						<option value='ASC' <?php esc_attr(selected( 'ASC', $order )) ;?>><?php _e(__('Asc', 'educare')); ?></option>
					</select>
				</div>
			</div>

			<input type="text" name="search" value="<?php echo $search?>" placeholder="<?php _e('Type here for search', 'educare');?>">

			<?php
			$students_list_nonce = wp_create_nonce( 'students_list' );
			$get_Group_nonce = wp_create_nonce( 'get_Group' );
			$get_Class_nonce = wp_create_nonce( 'get_Class' );
			
			echo '<input type="hidden" name="students_list_nonce" value="'.esc_attr($students_list_nonce).'">';
			echo '<input type="hidden" name="get_Group_nonce" value="'.esc_attr($get_Group_nonce).'">';
			echo '<input type="hidden" name="get_Class_nonce" value="'.esc_attr($get_Class_nonce).'">';
			?>

			<div class="button-container select">
				<button id="students_list" type="submit" name="students_list" class="educare_button" style="margin: 0;"><i class="dashicons dashicons-groups"></i> Show Students List</button>
			<button id="preview-marksheet" type="button" class="educare_button" style="margin: 0 0 0 12px;"><i class="dashicons dashicons-visibility"></i> Preview</button>
			</div>

		</div>
	</form>

	<div id="msgs"></div>
	<?php
	
	// if request to get students list
	// filter
	if (isset($_GET['students_list'])) {
		// Verify the nonce to ensure the request originated from the expected source
		educare_verify_nonce('students_list', 'students_list_nonce', true);
		
		// Display data
		if (!current_user_can( 'manage_options' ) && !current_user_can('educare_examadmin') && !current_user_can('manage_educare_exams')) {
			$current_user_id = get_current_user_id();
			$educare_user_id = get_user_meta($current_user_id, 'user_id', true);
			$educare_user_data = educare_get_users_data($educare_user_id, 'teachers');
			
			// Add debugging for teachers
			if (current_user_can('manage_options')) {
				echo '<div class="notice notice-info is-dismissible"><p><strong>Teacher Debug Info:</strong> Current User ID: '.esc_html($current_user_id).', Educare User ID: '.esc_html($educare_user_id).', Class: '.esc_html($Class).', Subject: '.esc_html($Subject).'</p><button class="notice-dismiss"></button></div>';
				if ($educare_user_data) {
					echo '<div class="notice notice-info is-dismissible"><p><strong>Teacher Data:</strong> '.esc_html(print_r($educare_user_data, true)).'</p><button class="notice-dismiss"></button></div>';
				}
			}
			
			// Check if user is a teacher (exam admins bypass teacher subject checks)
			if ($educare_user_data || current_user_can('educare_examadmin') || current_user_can('manage_educare_exams')) {
				$educare_user_sub = json_decode($educare_user_data->Subject, true);
				$has_access = (current_user_can('educare_examadmin') || current_user_can('manage_educare_exams')) ? true : false;

				// Add debugging for subject structure
				if (current_user_can('manage_options')) {
					echo '<div class="notice notice-info is-dismissible"><p><strong>Subject Structure:</strong> '.esc_html(print_r($educare_user_sub, true)).'</p><button class="notice-dismiss"></button></div>';
				}

                if ($educare_user_sub) {
                    // Normalize class keys to be case/space-insensitive and honor 'all'
                    $normalized_selected_class = strtolower(trim($Class));
                    $has_class_key = false;
                    foreach ($educare_user_sub as $class_key => $subjects_list) {
                        $normalized_key = strtolower(trim($class_key));
                        if ($normalized_key === 'all' || $normalized_key === $normalized_selected_class) {
                            $has_class_key = true;
                            break;
                        }
                    }

                    if ($has_class_key) {
                        // If no specific subject is selected, allow access
                        if (empty($Subject)) {
                            $has_access = true;
                        } else {
                            // Check if teacher has access to the selected subject
                            // Allow if 'all' class exists or if subject exists in any assigned class list
                            $has_all = array_key_exists('all', $educare_user_sub) || array_key_exists('ALL', $educare_user_sub);
                            if ($has_all) {
                                $has_access = true;
                            } else {
                                foreach ($educare_user_sub as $class_key => $subjects) {
                                    if (is_array($subjects) && in_array($Subject, $subjects)) {
                                        $has_access = true;
                                        break;
                                    }
                                }
                            }
                        }
                    }
                }

				// Add debugging for access decision
				if (current_user_can('manage_options')) {
					echo '<div class="notice notice-info is-dismissible"><p><strong>Access Decision:</strong> Has Access: '.($has_access ? 'Yes' : 'No').'</p><button class="notice-dismiss"></button></div>';
				}

				if (!$has_access && !current_user_can('educare_examadmin') && !current_user_can('manage_educare_exams')) {
					if (empty($Subject)) {
						echo educare_show_msg('Sorry, You are not allowed to access this class <b>'.esc_html( $Class ).'</b> for add '.esc_html( $db ).'.', false);
					} else {
						echo educare_show_msg('Sorry, You are not allowed to access this subject <b>'.esc_html( $Subject ).'</b> for class <b>'.esc_html( $Class ).'</b>. Please select your assigned subject.', false);
					}
					return;
				}
			} else {
				// User is not a teacher; allow if exam admin
				if (!current_user_can('educare_examadmin') && !current_user_can('manage_educare_exams')) {
					echo educare_show_msg('Sorry, You are not allowed to access this feature. Only teachers or exam admins can add/edit marks.', false);
					return;
				}
			}
		}

		if (educare_is_empty($requred_fields)) {
			echo educare_is_empty($requred_fields);
		} else {
			// Display data
			// Proccess query to face data
			// Count total data
			// Define educare students table
			$educare_students = $wpdb->prefix.EDUCARE_PREFIX.esc_sql($roles);
			// Define educare marks table
			$educare_marks = $wpdb->prefix.EDUCARE_PREFIX.esc_sql($db);
			$marksheet_student_registry = array();

			$selected_student_ids = array();
			if ( ! empty( $_GET['selected_student_ids'] ) ) {
				$ids_string = sanitize_text_field( wp_unslash( $_GET['selected_student_ids'] ) );
				$selected_student_ids = array_map( 'absint', array_filter( array_map( 'trim', explode( ',', $ids_string ) ) ) );
			}

			if ( empty( $selected_student_ids ) && isset( $_GET['update-data'] ) && $db === 'marks' ) {
				$saved_marks_row = educare_get_saved_marks_row_for_context( $Class, $Exam, $Year, $Group, isset( $School ) ? $School : '' );
				if ( $saved_marks_row ) {
					$selected_student_ids = educare_get_marksheet_student_ids( $saved_marks_row );
				}
			}

			if ($Subject) {
					if ($db == 'attendance') {
					
				}
					
					// Build students-table-safe search: only Class/Year/Group[/School] and optional search text
					$over_all = 0;
					$students_search_arr = $default_fields;
					if ($search) {
						$students_search_arr['search'] = $search;
					}
					if (!$Group) {
						unset($students_search_arr['Group']);
					}
					unset($students_search_arr['Subject'], $students_search_arr['Exam']);
					$search_students_for_students = educare_dynamic_sql($students_search_arr, $roles);
					$opset_data = $wpdb->get_results("SELECT * FROM $educare_students $search_students_for_students");

                // Fallback: if no students found and School filter might be too restrictive, retry without School
                if (!$opset_data) {
                    $search_students_arr = $default_fields;
                    if ($search) {
                        $search_students_arr['search'] = $search;
                    }
                    if (!$Group) {
                        unset($search_students_arr['Group']);
                    }
                    // Remove filters not applicable to students base list
                    unset($search_students_arr['Subject'], $search_students_arr['Exam']);
                    // Explicitly drop School to broaden search
                    unset($search_students_arr['School']);

                    $search_students_no_school = educare_dynamic_sql($search_students_arr, $roles);
                    $opset_data = $wpdb->get_results("SELECT * FROM $educare_students $search_students_no_school");
                }

				$opset_data = educare_ensure_marksheet_class_roster_on_create( $opset_data, $students_search_arr, $roles );

				if ( ! empty( $selected_student_ids ) && $opset_data ) {
					$opset_data = array_filter(
						$opset_data,
						function ( $student ) use ( $selected_student_ids ) {
							return isset( $student->id ) && in_array( (int) $student->id, $selected_student_ids, true );
						}
					);
					$opset_data = array_values( $opset_data );
				}

                if ($opset_data) {
                    // Keep all students that match Class/Year/Group. Do not hard-filter by Subject here to avoid hiding students due to mismatched subject key formats.
                    $over_all = count($opset_data);
                }

					if ( $db === 'marks' ) {
						$saved_marks_row = educare_get_saved_marks_row_for_context( $Class, $Exam, $Year, $Group, isset( $School ) ? $School : '' );
						$opset_data      = educare_filter_opset_data_for_marksheet( $opset_data, $saved_marks_row );
						$over_all        = count( $opset_data );
					}
				
					// Count total data
					$total_data = count($opset_data);
				// Pagination data || Offset data
				$marksheet_student_registry = $opset_data;
				$opset_data = array_slice($opset_data, $offset, $per_page);

			} else {
					// Build students-table-safe search & offset: only Class/Year/Group[/School] and optional search text
					$students_search_arr = $default_fields;
					if ($search) {
						$students_search_arr['search'] = $search;
					}
					if (!$Group) {
						unset($students_search_arr['Group']);
					}
					unset($students_search_arr['Subject'], $students_search_arr['Exam']);

					$offset_students_arr = $students_search_arr;
					$offset_students_arr['offset'] = $offset;
					$offset_students_arr['per-page'] = $per_page;

					$search_students_for_students = educare_dynamic_sql($students_search_arr, $roles);
					$offset_students_for_students = educare_dynamic_sql($offset_students_arr, $roles);

					// count total data
					$total_data = $wpdb->get_var("SELECT COUNT(*) FROM  $educare_students $search_students_for_students");
					// Face || get main data based on pagination
					$opset_data = $wpdb->get_results("SELECT * FROM $educare_students $offset_students_for_students");

                // Fallback: if no students found and School filter might be too restrictive, retry without School
                if (!$opset_data) {
                    $search_students_arr = $default_fields;
                    if ($search) {
                        $search_students_arr['search'] = $search;
                    }
                    if (!$Group) {
                        unset($search_students_arr['Group']);
                    }
                    unset($search_students_arr['Subject'], $search_students_arr['Exam']);
                    unset($search_students_arr['School']);

                    $offset_students_arr = $search_students_arr;
                    $offset_students_arr['offset'] = $offset;
                    $offset_students_arr['per-page'] = $per_page;

                    $search_students_no_school = educare_dynamic_sql($search_students_arr, $roles);
                    $offset_students_no_school = educare_dynamic_sql($offset_students_arr, $roles);

                    // Recalculate total and page data without School constraint
                    $total_data = $wpdb->get_var("SELECT COUNT(*) FROM  $educare_students $search_students_no_school");
                    $opset_data = $wpdb->get_results("SELECT * FROM $educare_students $offset_students_no_school");
                }

				$opset_data = educare_ensure_marksheet_class_roster_on_create( $opset_data, $students_search_arr, $roles );

				if ( ! empty( $selected_student_ids ) && $opset_data ) {
					$opset_data = array_filter(
						$opset_data,
						function ( $student ) use ( $selected_student_ids ) {
							return isset( $student->id ) && in_array( (int) $student->id, $selected_student_ids, true );
						}
					);
					$opset_data = array_values( $opset_data );
				}

					if ( $db === 'marks' ) {
						$saved_marks_row = educare_get_saved_marks_row_for_context( $Class, $Exam, $Year, $Group, isset( $School ) ? $School : '' );
						$opset_data      = educare_filter_opset_data_for_marksheet( $opset_data, $saved_marks_row );
					}

					$total_data = count($opset_data);
					$marksheet_student_registry = $opset_data;
					$opset_data = array_slice($opset_data, $offset, $per_page);
			}

			$total_pages = ceil($total_data / $per_page);
			$second_last = $total_pages - 1;

			if ($search) {
				echo '<h4 class="center">Search results for: '.esc_html($search).' </h4>';
			}

			if ($total_data) {
				// Show total data
				echo '<h5 class="center">Total '.esc_html($total_data).' '.esc_html($roles).' found</h5>';

				if ($opset_data) {
					// getting previousely saved data
					$marks = new stdClass();
					$marks_data = array();

					if ($db == 'attendance') {
						$marks = $wpdb->get_results("SELECT * FROM $educare_marks $search_marks");

						if ($marks) {
							foreach ($marks as $value) {
								$data_id = $value->id;
								$student_id = $value->Student_ID;
								$status = $value->attendance;

								$marks_data[$student_id]['attendance'] = $status;
								$marks_data[$student_id]['id'] = $data_id;
							}
						}

						if (isset($_POST[$db])) {
							$marks_data = array_replace_recursive($marks_data, $_POST[$db]);
						} else {
							$_POST['attendance'] = $marks_data;
						}
						
					} else {
						$marks = $wpdb->get_row("SELECT * FROM $educare_marks $search_marks");

						// Store marks as $marks_data
						if ($marks) {
							$marks_data = $marks->Marks;
							$marks_data = json_decode($marks_data, true);
						} else {
							$marks = new stdClass();
							$marks_data = array();
							$marks->Class = sanitize_text_field( $Class );
							$marks->Group = sanitize_text_field( $Group );
							$marks->Exam = sanitize_text_field( $Exam );
							$marks->Year = sanitize_text_field( $Year );
						}
					}

					if ($db !== 'attendance') {
						if (current_user_can( 'administrator' )) {
							$marks->School = sanitize_text_field( $School );
						} else {
							$user_school = get_user_meta(get_current_user_id(), 'School', true);

							if ($user_school) {
								$marks->School = sanitize_text_field( $user_school );
							}
						}
					}

					if ( $db === 'marks' && isset( $_POST['sync_marks_from_results'] ) && isset( $_POST['sync_marks_from_results_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sync_marks_from_results_nonce'] ) ), 'sync_marks_from_results' ) ) {
						educare_check_access( 'mark_sheet' );
						if ( ! is_array( $marks_data ) ) {
							$marks_data = array();
						}
						$sync_students = ( ! empty( $marksheet_student_registry ) && is_array( $marksheet_student_registry ) )
							? $marksheet_student_registry
							: $opset_data;
						$school_for_sync = isset( $School ) ? $School : ( isset( $marks->School ) ? $marks->School : '' );
						$persisted = educare_sync_marks_from_results_and_persist(
							$marks_data,
							$sync_students,
							$Class,
							$Exam,
							$Year,
							$Subject,
							$Group,
							$school_for_sync
						);
						if ( $persisted ) {
							echo educare_show_msg( __( 'Marks have been synced from the results table and saved to the marks sheet (results → marks). You can edit further and use Publish to push marks back to results.', 'educare' ), true );
						} else {
							echo educare_show_msg( __( 'Marks were loaded from the results table, but saving to the marks sheet failed. Please try Save marks.', 'educare' ), false );
						}
					}
					

					$access_to_publish_marks = true;
					// disable publish marks if current user is teachers (unless they have exam admin role)
					if (current_user_can( 'educare_teachers' ) && educare_check_status('publish_results_by_teachers') == 'unchecked' && !current_user_can('educare_examadmin')) {
						$access_to_publish_marks = false;
					}

					// Handle direct form submission for marks saving
					if ((isset($_POST['add_marks']) || isset($_POST['publish_marks']) || isset($_POST['crud_marks'])) && isset($_POST[$db])) {
						// Call the educare_save_marks function to handle the saving
						$publish = isset($_POST['publish_marks']) ? true : false;
						educare_save_marks($publish);
						return; // Exit early since educare_save_marks handles everything
					}
					
					if (isset($_POST['crud_marks']) && isset($_POST[$db])) {
						$new = $updated = $success = $error = 0;
						$process = '';
						// We use the array_replace_recursive() function to combine the two arrays while preserving our nested structure.
						// Now resulting $marks_data will contain the combined values from database $marks_data and $_POST['marks'], with the values from $_POST['marks'] overwriting any matching keys in previeus $marks_data. Let's do it!
						if ($db == 'attendance') {
							// $marks_data = $default_row;
							// $marks_data[$db] = $_POST[$db];

							if (isset($_POST[$db])) {
								$marks = $default_row;

								foreach ($_POST[$db] as $student_id => $status) {
									$success++;
									$marks['Student_ID'] = sanitize_text_field( $student_id );
									$data_id = '';
									
									if (isset($marks_data[$student_id]['id'])) {
										$data_id = $marks_data[$student_id]['id'];
									}

									if (isset($_POST['delete'])) {
										$process = $wpdb->delete( 
											$educare_marks, 
											array(
												// replace with the ID of the row to delete
												'id' => $data_id,
											)
										);
									} else {
										foreach ($status as $key => $value) {
											$key = sanitize_text_field( $key );
											$value = sanitize_text_field( $value );
											$marks[$key] = $value;
										}

										if ($data_id) {
											// data already exist update data
											$process = $wpdb->update($educare_marks, $marks, array('ID' => $data_id));
											$status = 'update';
											if ($process != 0) {
												$updated++;
											}
										} else {
											// insert new data
											$process = $wpdb->insert($educare_marks, $marks);
											$status = 'insert';
											$new++;
										}
									}
								}
							}

						} else {
							$marks_data = array_replace_recursive($marks_data, $_POST[$db]);
							$marks->Marks = json_encode($marks_data);

							// Atik

							// Save marks
							// Check is data || marks already esxist or not
							if (isset($marks->id)) {
								$marks_id = sanitize_text_field( $marks->id );
								// Data alreay esxist, update data
								unset($marks->id);
								$process = $wpdb->update($educare_marks, (array) $marks, array('ID' => $marks_id));
								$status = 'update';
								// $updated++;
							} else {
								// Data not esxist, insert data
								$process = $wpdb->insert($educare_marks, (array) $marks);
								$status = 'insert';
							}

							if (isset($_POST['publish_marks'])) {
								if ($access_to_publish_marks) {
									// Check requred fields
									$results_sql = educare_requred_data($requred);
									$ignore = array ('Name', 'Group', 'Exam', 'user_pin');
									$results_sql = array_diff($results_sql, $ignore);

									if ($marks_data) {
										foreach ($marks_data as $student_id => $subject) {
											$student_data = educare_get_users_data($student_id);

											if ($student_data) {
												$educare_results = $wpdb->prefix.EDUCARE_PREFIX.'results';
												$student_results = educare_combineKeysAndProperties($results_sql, $student_data);
												$student_results['Exam'] = sanitize_text_field( $Exam );

												$student_results = educare_get_sql_new('results', $student_results);
												$student_results = $wpdb->get_row("$student_results");

												// Check if results already exist or not
												if ($student_results) {
													
													$old_subject = $student_results->Subject;
													$new_subject = json_encode($subject);
													
													if (strcmp($old_subject, $new_subject) !== 0) {
														// echo "The JSON strings are not identical or equal.";
														$updated++;
														// Add new marks data
														$student_results->Subject = $new_subject;

														// Get results id where to update
														$where = array (
															// replace with the ID of the row to update
															'id' => $student_results->id,
														);
														// Processing update
														$process = $wpdb->update($educare_results, (array) $student_results, $where);
														$status = 'update';
													}

												} else {
													$new++;
													// Results not exist, insert data
													$student_data->Subject = json_encode($subject);
													$student_data->Exam = sanitize_text_field( $Exam );

													$insert_results = (array) $student_data;
													$ignore_keys = array (
														'id',
														'user_id',
														'user_pass',
														'user_login',
														'user_email',
														'user_pin',
														'Student_ID',
														// 'Others'
													);

													foreach ($ignore_keys as $key) {
														if (isset($insert_results[$key])) {
															unset($insert_results[$key]);
														}
													}

													$process = $wpdb->insert($educare_results, $insert_results);
													$status = 'insert';
												}

												// Check if the update was successful
												if ( $process === false ) {
													// handle error
													// Error to porocess request
													$error++;
												} elseif ( $process == 0 ) {
													// no rows were updated, handle accordingly
													// echo educare_show_msg('No changes were found in this request');
												} else {
													// update was successful, handle accordingly
													$success++;
												}
											}
										}
									}
								}
							}
						}

						// Check if the update was successful
						if ( $process === false ) {
							// handle error
							// Error to porocess request
							echo educare_show_msg('There was an error processing your request');
						} elseif ( $process == 0 && $updated == 0 ) {
							// no rows were updated, handle accordingly
							echo educare_show_msg('No changes were found in this request');
						} else {
							// update was successful, handle accordingly
							// Perform the update
							if (isset($_POST['delete'])) {
								// Execute the DELETE query
								// $_POST = array();
								if ($success) {
									echo educare_show_msg('Successfully deleted data');
									// clean data
									$_POST = array();
								} else {
									echo educare_show_msg('No data found for delete');
								}
							} else {
								if (isset($status) && $status === 'insert') {
									// The operation was a successful insert
									// Show insert message
									echo educare_show_msg('Data insert was successful');
								} else {
									// The operation was a successful update
									// Show update message
									echo educare_show_msg('Data update was successful');
								}
							}

							// Show status
							if ($access_to_publish_marks) {
								if (isset($_POST['publish_marks'])) {
									echo educare_show_msg(
										'Success: <span class="success">' . esc_html($success) . '</span><br>' .
										'Updated: ' . esc_html($updated) . '<br>' .
										'New: ' . esc_html($new) . '<br>' .
										'Error: <span class="error">' .esc_html($error) . '</span>', 
										true, false
									);
								}
							}
						}
					}

					$display_group = $Group ? $Group : 'All ' . $requred_title['Group'];
					$display_sub = $Subject ? $Subject : 'All Subject';
					$display_class = $Group ? $requred_title['Group'] : $requred_title['Class'];
					
					if ($Subject) {
						$over_all = 'Total '.$over_all.' students in this '.$display_class.'. '.$total_data.' students were found in this subject';
					} else {
						$over_all = 'Total '.$total_data.' students in this ' .$display_class;
					}

					echo '
					<div class="notice notice-success is-dismissible">
						<p>
							<b>'.esc_html__($requred_title['Class'], 'educare').':</b> '.esc_html__($Class, 'educare').'<br>
							<b>'.esc_html__($requred_title['Group'], 'educare').':</b> '.esc_html__($display_group, 'educare').'<br>
							<b>'.esc_html__($requred_title['Exam'], 'educare').':</b> '.esc_html__($Exam, 'educare').'<br>
							<b>Subject:</b> '.esc_html__($display_sub, 'educare').'<br>
							<b>'.esc_html__($requred_title['Year'], 'educare').':</b> '.esc_html__($Year, 'educare').'<br>
							<b>Students:</b> '.esc_html__($over_all, 'educare').'
						</p>
						<button class="notice-dismiss"></button>
					</div>
					';

					// Build a form for save marks data
					$sync_marks_from_results_nonce = wp_create_nonce( 'sync_marks_from_results' );
					echo'<form id="add-marks" method="post" action="">';
						// Define necessary field
						echo '
						<input type="hidden" name="sync_marks_from_results_nonce" value="'.esc_attr( $sync_marks_from_results_nonce ).'">
						<input type="hidden" name="crud_marks" value="true">
						<input type="hidden" name="Subject" value="'.esc_attr( $Subject ).'">
						<input type="hidden" name="Class" value="'.esc_attr( $Class ).'">
						<input type="hidden" name="Group" value="'.esc_attr( $Group ).'">
						<input type="hidden" name="Exam" value="'.esc_attr( $Exam ).'">
						<input type="hidden" name="Year" value="'.esc_attr( $Year ).'">
						<input type="hidden" name="School" value="'.esc_attr( $School ).'">
						';

						// Persist preview/edit roster so Save can replace Marks membership (not only merge).
						if ( ! empty( $selected_student_ids ) && is_array( $selected_student_ids ) ) {
							echo '<input type="hidden" name="selected_student_ids" value="' . esc_attr( implode( ',', array_map( 'absint', $selected_student_ids ) ) ) . '">';
						}
						echo '<div id="marks-form-students-registry" style="display:none;" aria-hidden="true">';
						$registry_students = ! empty( $marksheet_student_registry ) ? $marksheet_student_registry : $opset_data;
						if ( is_array( $registry_students ) ) {
							foreach ( $registry_students as $registry_student ) {
								if ( is_object( $registry_student ) && isset( $registry_student->id ) ) {
									echo '<input type="hidden" name="marks_form_students[]" value="' . esc_attr( $registry_student->id ) . '">';
								}
							}
						}
						echo '</div>';

						$global_days_opened = '';
						if (isset($_POST['result_meta_global']['Days_School_Opened'])) {
							$global_days_opened = sanitize_text_field($_POST['result_meta_global']['Days_School_Opened']);
						}
						echo '<div class="select" style="align-items:flex-end;gap:10px;margin:8px 0 12px 0;">';
						echo '<div><p style="margin:0 0 4px 0;"><b>' . esc_html__('Number of Days Sch. Opened (apply to all students)', 'educare') . '</b></p><input type="number" min="0" step="1" name="result_meta_global[Days_School_Opened]" value="' . esc_attr($global_days_opened) . '" style="width:140px;"></div>';
						echo '</div>';

						// for print marks data
						echo '<div class="educare_print">';
							// Getting all requered field key and title
							$requred_title = educare_requred_data($requred, true);
							$student_photos = educare_check_status('photos');

							// Serialize data
							$count = $offset + 1;
							// Show data || marks fields for single oe specific subject
							if ($Subject or $db == 'attendance') {
								$terms = educare_get_template_data('fields', false);

								if (isset($educare_user_data->Others)) {
									$user_user_data = json_decode($educare_user_data->Others);
									
									if (isset($user_user_data->terms)) {
										$access_term = $user_user_data->terms;

										// check if user can access all terms
										// Atik
										if (!in_array(0, $access_term)) {
											$terms = array_intersect_key($terms, array_flip($access_term));
										}
									}
								}

								$attendance_fields = array (
									'present' => [
										'title' => 'Present',
										'status' => 'checked',
										'type' => 'radio',
									],
									'late' => [
										'title' => 'Late',
										'status' => 'unchecked',
										'type' => 'radio',
									],
									'absent' => [
										'title' => 'Absent',
										'status' => 'unchecked',
										'type' => 'radio',
									],
									// 'comments' => [
									// 	'title' => 'Comments',
									// 	'value' => 'No comments',
									// 	'type' => 'text',
									// 	'status' => 'unchecked'
									// ],
								);

								?>
								<div class="table_container">
									<table class="grade_sheet view_results">
										<thead>
											<tr>
												<th><?php _e('No.', 'educare')?></th>
												<?php 
												if ($student_photos == 'checked') {
													echo '<th>'.__('Photos', 'educare').'</th>';
												}

												foreach ($requred_title as $field_key => $field_value) {
													if ($field_key == 'Class' || $field_key == 'Exam' || $field_key == 'Year' || $field_key == 'user_pin') {
														continue;
													}
													echo '<th>'.esc_html($field_value).'</th>';
													if ($db != 'attendance' && $field_key === 'Name') {
														echo '<th style="min-width:150px;text-align:center;">' . esc_html__('Date of Birth', 'educare') . '</th>';
														echo '<th style="min-width:160px;text-align:center;">' . esc_html__('Days Sch. Opened', 'educare') . '</th>';
														echo '<th style="min-width:160px;text-align:center;">' . esc_html__('Days Present', 'educare') . '</th>';
														echo '<th style="min-width:150px;text-align:center;">' . esc_html__('Resumption Date', 'educare') . '</th>';
													}
												}

												if ($db == 'attendance') {
													// thead for attendance
													foreach ($attendance_fields as $value) {
														echo '<th>'.esc_html($value['title']).'</th>';
													}
												} else {
													// thead for marks
													foreach ($terms as $term => $termInfo) {
														if (key_exists('hide', $termInfo)) {
															if ($termInfo['hide'] == 'on') {
																continue;
															}
														}
														
														$title = $subtitle = '';

														if (key_exists('title', $termInfo)) {
															$title = $termInfo['title'];
														}
														
														if (key_exists('subtitle', $termInfo)) {
															$subtitle = $termInfo['subtitle'];
															if ($subtitle) {
																$subtitle = '<br><small>'.esc_html($subtitle).'</small>';
															}
														}
														
														echo '<th>'. esc_html($title) . $subtitle.'</th>';
													}
													?>

													<th class="optional_sub">
														<div class="action_menu"><i class="dashicons action_button dashicons-info"></i> <menu class="action_link msg"><b>Optional Subject</b><hr>If this student or your results system has an optional subject, then mark this. otherwise ignore it.</menu></div>
													</th>
													<?php
												}
												?>
											</tr>
										</thead>
										
										<tbody>
											<?php
											foreach($opset_data as $student) {
												$id = $student->id;
												if (!key_exists($id, $marks_data)) {
													// based students data
													$marks_data[$id] = json_decode($student->Subject, true);
												}
											}

											foreach($opset_data as $student) {
												$id = $student->id;
												// $name = $student->Name;
												// $roll_no = $student->Roll_No;
												// $regi_no = $student->Regi_No;
												$details = json_decode($student->Details);
												$others = json_decode($student->Others);
												$date_of_birth = isset($_POST['result_meta'][$id]['Date_of_Birth']) ? sanitize_text_field($_POST['result_meta'][$id]['Date_of_Birth']) : sanitize_text_field($details->Date_of_Birth ?? '');
												$date_of_birth = educare_normalize_date_for_input($date_of_birth);
												$days_opened = isset($_POST['result_meta_global']['Days_School_Opened']) && $_POST['result_meta_global']['Days_School_Opened'] !== '' ? sanitize_text_field($_POST['result_meta_global']['Days_School_Opened']) : (isset($_POST['result_meta'][$id]['Days_School_Opened']) ? sanitize_text_field($_POST['result_meta'][$id]['Days_School_Opened']) : sanitize_text_field($others->Days_School_Opened ?? ''));
												$days_present = isset($_POST['result_meta'][$id]['Days_Present']) ? sanitize_text_field($_POST['result_meta'][$id]['Days_Present']) : sanitize_text_field($others->Days_Present ?? '');
												$resumption_date = isset($_POST['result_meta'][$id]['Resumption_Date']) ? sanitize_text_field($_POST['result_meta'][$id]['Resumption_Date']) : sanitize_text_field($others->Resumption_Date ?? '');
												$resumption_date = educare_normalize_date_for_input($resumption_date);
												
												echo '<tr>';
													echo '<td>'.esc_html( $count++ ).'</td>';

													if ($student_photos == 'checked') {
														echo '<td><img src="'.esc_url(educare_get_attachment($others->Photos)).'" class="user-img" alt="IMG"/></td>';
													}

													foreach ($requred_title as $field_key => $field_value) {
														if ($field_key == 'Class' || $field_key == 'Exam' || $field_key == 'Year' || $field_key == 'user_pin') {
															continue;
														}
														echo '<td>'.esc_html($student->$field_key).'</td>';
														if ($db != 'attendance' && $field_key === 'Name') {
															echo '<td style="text-align:center;vertical-align:middle;"><input type="date" name="result_meta[' . esc_attr($id) . '][Date_of_Birth]" value="' . esc_attr($date_of_birth) . '" style="width:140px;max-width:140px;"></td>';
															echo '<td style="text-align:center;vertical-align:middle;"><input type="number" min="0" step="1" name="result_meta[' . esc_attr($id) . '][Days_School_Opened]" value="' . esc_attr($days_opened) . '" readonly style="width:90px;max-width:90px;background:#f9f9f9;"></td>';
															echo '<td style="text-align:center;vertical-align:middle;"><input type="number" min="0" step="1" name="result_meta[' . esc_attr($id) . '][Days_Present]" value="' . esc_attr($days_present) . '" style="width:90px;max-width:90px;"></td>';
															echo '<td style="text-align:center;vertical-align:middle;"><input type="date" name="result_meta[' . esc_attr($id) . '][Resumption_Date]" value="' . esc_attr($resumption_date) . '" style="width:140px;max-width:140px;"></td>';
														}
													}

													if ($db == 'attendance') {
														// tbody for attendance
														foreach ($attendance_fields as $key => $value) {
															$type = sanitize_text_field( $value['type'] );
															echo '<td class="attendance">';

															if ($type == 'radio') {
																$input_val = '';
																if (isset($_POST['attendance'][$id]['attendance'])) {
																	$input_val = $_POST['attendance'][$id]['attendance'];
																}
																echo '<input type="'.esc_attr($type).'" name="attendance['.esc_attr($id).'][attendance]" value="'.esc_attr($key).'" id="'.esc_attr($key).'_'.esc_attr($id).'" '.esc_attr(checked( $input_val, $key, false )).'><label class="'.esc_attr($key).'" for="'.esc_attr($key).'_'.esc_attr($id).'"></label>';
															} else {
																echo '<input type="'.esc_attr($key).'" name="attendance['.esc_attr($id).']['.esc_attr($key).']" value="'.esc_attr($key).'">';
															}

															echo '</td>';
														}
													} else {
                                                    // tbody for marks
                                                    $_POST['marks'] = $marks_data;
                                                    // Ensure the Subject key used for inputs exists in posted marks
                                                    if (!empty($Subject)) {
                                                        if (!isset($_POST['marks'][$id][$Subject]) && isset($_POST['marks'][$id]) && is_array($_POST['marks'][$id])) {
                                                            // Try to find an alternate subject key variant already stored (e.g., "B5: Mathematics")
                                                            $alts = educare_get_alternative_subject_keys_for_student($id, $Subject);
                                                            foreach ($alts as $altKey) {
                                                                if (isset($_POST['marks'][$id][$altKey])) {
                                                                    $_POST['marks'][$id][$Subject] = $_POST['marks'][$id][$altKey];
                                                                    break;
                                                                }
                                                            }
                                                        }
                                                    }
													if ( function_exists( 'educare_enrich_marks_post_with_prior_term_scores' ) && isset( $student->Roll_No, $student->Regi_No ) ) {
														educare_enrich_marks_post_with_prior_term_scores( 'marks', $id, $Class, $Year, $Exam, $Group, $student->Roll_No, $student->Regi_No );
													}
                                                    educare_get_marks_input($terms, 'marks', $id, $Subject);
													}

												echo '</tr>';
											}
											?>
										</tbody>
									</table>
								</div>
								<?php
							} else {
								// Show data || marks fields for multiple subject
								foreach($opset_data as $student) {
									$id = $student->id;
									$name = $student->Name;
									$roll_no = $student->Roll_No;
									$regi_no = $student->Regi_No;
									$details = json_decode($student->Details);
									$others = json_decode($student->Others);
									$sub = json_decode($student->Subject);

									?>
									<div class="educare-marks">
										<div class="table_container">
											<table class="grade_sheet list view_results">
												<thead>
													<tr>
														<th><?php _e('No.', 'educare')?></th>

														<?php 
														if ($student_photos == 'checked') {
															echo '<th>'.__('Photos', 'educare').'</th>';
														}

														foreach ($requred_title as $field_key => $field_value) {
															if ($field_key == 'Class' || $field_key == 'Exam' || $field_key == 'Year' || $field_key == 'user_pin') {
																continue;
															}
															echo '<th>'.esc_html($field_value).'</th>';
															if ($field_key === 'Name') {
																echo '<th style="min-width:150px;text-align:center;">' . esc_html__('Date of Birth', 'educare') . '</th>';
																echo '<th style="min-width:160px;text-align:center;">' . esc_html__('Days Sch. Opened', 'educare') . '</th>';
																echo '<th style="min-width:160px;text-align:center;">' . esc_html__('Days Present', 'educare') . '</th>';
																echo '<th style="min-width:150px;text-align:center;">' . esc_html__('Resumption Date', 'educare') . '</th>';
															}
														}
														?>

													</tr>
												</thead>

												<tbody>
													<tr>
														<?php
														echo'<td class="student-no">'.esc_html( $count++ ).'</td>';

														if ($student_photos == 'checked') {
															echo '<td><img src="'.esc_url(educare_get_attachment($others->Photos)).'" class="user-img" alt="IMG"/></td>';
														}
		
														foreach ($requred_title as $field_key => $field_value) {
															if ($field_key == 'Class' || $field_key == 'Exam' || $field_key == 'Year' || $field_key == 'user_pin') {
																continue;
															}
															echo '<td>'.esc_html($student->$field_key).'</td>';
															if ($field_key === 'Name') {
																$date_of_birth = isset($_POST['result_meta'][$id]['Date_of_Birth']) ? sanitize_text_field($_POST['result_meta'][$id]['Date_of_Birth']) : sanitize_text_field($details->Date_of_Birth ?? '');
																$date_of_birth = educare_normalize_date_for_input($date_of_birth);
																$days_opened = isset($_POST['result_meta_global']['Days_School_Opened']) && $_POST['result_meta_global']['Days_School_Opened'] !== '' ? sanitize_text_field($_POST['result_meta_global']['Days_School_Opened']) : (isset($_POST['result_meta'][$id]['Days_School_Opened']) ? sanitize_text_field($_POST['result_meta'][$id]['Days_School_Opened']) : sanitize_text_field($others->Days_School_Opened ?? ''));
																$days_present = isset($_POST['result_meta'][$id]['Days_Present']) ? sanitize_text_field($_POST['result_meta'][$id]['Days_Present']) : sanitize_text_field($others->Days_Present ?? '');
																$resumption_date = isset($_POST['result_meta'][$id]['Resumption_Date']) ? sanitize_text_field($_POST['result_meta'][$id]['Resumption_Date']) : sanitize_text_field($others->Resumption_Date ?? '');
																$resumption_date = educare_normalize_date_for_input($resumption_date);

																echo '<td style="text-align:center;vertical-align:middle;"><input type="date" name="result_meta[' . esc_attr($id) . '][Date_of_Birth]" value="' . esc_attr($date_of_birth) . '" style="width:140px;max-width:140px;"></td>';
																echo '<td style="text-align:center;vertical-align:middle;"><input type="number" min="0" step="1" name="result_meta[' . esc_attr($id) . '][Days_School_Opened]" value="' . esc_attr($days_opened) . '" readonly style="width:90px;max-width:90px;background:#f9f9f9;"></td>';
																echo '<td style="text-align:center;vertical-align:middle;"><input type="number" min="0" step="1" name="result_meta[' . esc_attr($id) . '][Days_Present]" value="' . esc_attr($days_present) . '" style="width:90px;max-width:90px;"></td>';
																echo '<td style="text-align:center;vertical-align:middle;"><input type="date" name="result_meta[' . esc_attr($id) . '][Resumption_Date]" value="' . esc_attr($resumption_date) . '" style="width:140px;max-width:140px;"></td>';
															}
														}
														?>
													</tr>
												</tbody>
											</table>
										</div>
										<?php

										if (key_exists($id, $marks_data)) {
											// based marks data
											$_POST['marks'][$id] = $marks_data[$id];
										} else {
											// based students data
											$_POST['marks'][$id] = json_decode(json_encode($sub), true);
										}
										if ( function_exists( 'educare_enrich_marks_post_with_prior_term_scores' ) && isset( $student->Roll_No, $student->Regi_No ) ) {
											educare_enrich_marks_post_with_prior_term_scores( 'marks', $id, $Class, $Year, $Exam, $Group, $student->Roll_No, $student->Regi_No );
										}
										
										// In the above, the $sub is an object. We use get_object_vars() to convert the object into an associative array, and then we apply array_keys() to retrieve the keys from the array. The resulting keys are stored in the $student_sub
										if ($sub) {
											$student_sub = array_keys(get_object_vars($sub));
											// echo '<pre>';
											// print_r($student_sub);	
											// echo '</pre>';
											educare_get_marks_fields('results', $student_sub, $id, 'marks');
										} else {
											echo educare_show_msg('Subject not found for this students', false, false);
										}

									echo '</div>';
								}
							}
						
						// Close print data || div
						echo '<br><div class="select"><button type="reset" class="button">Reset</button><div class="button" onclick="'.esc_js('clearFormData("add-marks")').'">Clear All</div></div>';
						echo '</div>';

						echo '<div class="select">';
						if ( $db === 'marks' ) {
							echo '<input type="submit" name="sync_marks_from_results" class="educare_button" value="' . esc_attr__( 'Sync marks from results table', 'educare' ) . '">';
						}
						echo '<input type="submit" name="add_marks" class="educare_button" value="Save '. esc_attr($db).'">';
						
							if ($db == 'attendance') {
								// Only super admin can delete attendance entries
								if (is_super_admin()) {
									echo "<input type='submit' name='delete' ".educare_confirmation('Are you sure to delete this attendance data')." class='educare_button' value='Delete'>";
								}
							} else {
								if (current_user_can('manage_options') || 
									current_user_can('educare_admin') || 
								current_user_can('educare_class_admin') || 
								(current_user_can('educare_teachers') && educare_check_status('publish_results_by_teachers') == 'checked') ||
								current_user_can('educare_examadmin')) {
								echo '<input type="submit" name="publish_marks" class="educare_button" value="Publish">';
							}
						}

						echo '<input type="button" id="print" class="educare_button" value="&#xf02f; Print"></div>';

						// echo '<div class="action_menu">
						// 	<i class="dashicons action_button dashicons-info"></i>
						// 	<menu class="action_link info">
						// 		<strong>Mark not visible when print?</strong><hr>
						// 		Please, fill up students marks and save. Then, select <b>Students List</b> again and print marksheet (Save then Print).</menu>
						// </div>';

                        // Nonces for secure processing (AJAX and direct form post)
                        $add_marks_nonce = wp_create_nonce( 'add_marks' );
                        $publish_marks_nonce = wp_create_nonce( 'publish_marks' );
                        $get_class_nonce = wp_create_nonce( 'get_Class' );
                        $get_group_nonce = wp_create_nonce( 'get_Group' );
                        $delete_nonce = wp_create_nonce( 'delete' );

                        echo '<input type="hidden" name="add_marks_nonce" value="'.esc_attr($add_marks_nonce).'">';
                        echo '<input type="hidden" name="publish_marks_nonce" value="'.esc_attr($publish_marks_nonce).'">';
                        echo '<input type="hidden" name="get_Class_nonce" value="'.esc_attr($get_class_nonce).'">';
                        echo '<input type="hidden" name="get_Group_nonce" value="'.esc_attr($get_group_nonce).'">';
                        echo '<input type="hidden" name="delete_nonce" value="'.esc_attr($delete_nonce).'">';

					echo '</form>';
				} else {
					echo educare_show_msg('No more students found in this page <b>('.esc_html($offset).')</b>');
				}
			} else {
				echo educare_show_msg('No student found in this class <b>('.esc_html($Class).')</b>. <a href="/wp-admin/admin.php?page=educare-all-students&add-data" target="_blank">click add students</a>');
			}

			// Pagination
			if ($total_data) {
				// For Ajax based pagination
				// $url = $_SERVER["REQUEST_URI"];

				// if (key_exists('HTTP_REFERER', $_SERVER)) {
				// 	$url = $_SERVER["HTTP_REFERER"];
				// }
				
				?>
				<div class='page_status center'>
					<small>Page <?php echo esc_html($page_no) . ' Of ' . esc_html($total_pages);?></small>
				</div>

				<ul class="pagination">
					<?php 
					if ($page_no > 1) {
						// echo "<li><a data-id='1' href='?page_no=1'>First</a></li>"; 
					}
					?>
					
					<li <?php if ($page_no <= 1) { echo "class='disabled'"; } ?>>
					<a <?php echo "data-id='$previous'";?> <?php if($page_no > 1) { echo "href='". $pageURL ."page-no=$previous'"; } ?>>&laquo;</a>
					</li>
							
					<?php
					// Display first and second page
					$first_page = "<li><a data-id='1' href='". $pageURL ."page-no=1'>1</a></li>
					<li><a data-id='2' href='". $pageURL ."page-no=2'>2</a></li>
					<li><span>...</span></li>";
					// Display last and second-last page
					$last_page = "<li><span>...</span></li>
					<li><a data-id='$second_last' href='". $pageURL ."page-no=$second_last'>$second_last</a></li>
					<li><a data-id='$total_pages' href='". $pageURL ."page-no=$total_pages'>$total_pages</a></li>";
					
					function fixbd_get_page($counter, $page_no, $url = '?') {
						if ($counter == $page_no) {
							echo "<li class='current'>$counter</li>";
						} else {
							echo "<li><a data-id='$counter' href='". $url ."page-no=$counter'>$counter</a></li>";
						}
					}
					
					if ($total_pages <= 10) {
						/**
						* Display all (10) page if total page qual and less then 10
						* Exp structure: 
						
						1.2.3.4.5.6.7.8.9.10
						
						*
						*/
						for ($counter = 1; $counter <= $total_pages; $counter++) {
							fixbd_get_page($counter, $page_no, $pageURL);
						}
					}
					
					elseif ($total_pages > 10) {
						if ($page_no <= 4) {
							/**
							* Display last 2 page and first 8 page (with ...)
							* Exp structure: 
							
														($last_page)
							1.2.3.4.5.6.7 ... 11.12
							
							*
							*/
							for ($counter = 1; $counter < 8; $counter++) {		 
								fixbd_get_page($counter, $page_no, $pageURL);
							}
							
							// Display last 2 page
							echo $last_page;
						}
					
						elseif ($page_no > 4 && $page_no < $total_pages - 4) {
							/**
							* let's do -
							* Begin display first 2 page
							* Then center pagination with 2 page before and after
							* Then display last 2 page
							* Exp structure:
							
													($center)
							($first_page) 1.2 ... 3.4.5.6.7 ... 11.12 ($last_page)
							
							*
							*/
							// Display first 2 page
							echo $first_page;
							
							/**
							* Display center with 2 page before and after
							* Exp structure: 
							
										center
							3 < 4 < =(5)= > 6 > 7
							
							*
							*/

							for ($counter = $page_no - $center; $counter <= $page_no + $center; $counter++) {			
								fixbd_get_page($counter, $page_no, $pageURL);
							}
							
							// Display last 2 page
							echo $last_page;
						} else {
							/**
							* Display first 2 page and last 8 page (with ...)
							* Exp structure: 
							
							($first_page)
							1.2 ... 6.7.8.9.10.11.12
							
							*
							*/
								echo $first_page;
							
							for ($counter = $total_pages - 6; $counter <= $total_pages; $counter++) {
								fixbd_get_page($counter, $page_no, $pageURL);      
							}
						}
					}
					?>
					
					<li <?php if($page_no >= $total_pages){ echo "class='disabled'"; } ?>>
					<a <?php echo "data-id='$next'";?> <?php if($page_no < $total_pages) { echo "href='". $pageURL ."page-no=$next'"; } ?>>&raquo;</a>
					</li>
					
						<?php if ($page_no < $total_pages) {
						// echo "<li><a data-id='$total_pages' href='?page_no=$total_pages'>Last &rsaquo;&rsaquo;</a></li>";
					} ?>
					
				</ul>

				<?php echo educare_show_msg("Don't forget to save data before exiting, change or reload the page.");?>
				<div id="educareResults">
					<form class="box">
						<?php
						foreach ($_GET as $key => $value) {
							echo '<input type="hidden" name="'.esc_attr( $key ).'" value="'.esc_attr( $value ).'">';
						}
						?>

						<div class="row">
							<div class="col-25">
								<label for="page-no"><?php _e('Page No', 'educare');?>:</label>
							</div>
							<div class="col-75">
								<input type="number" id="page-no" name="page-no" value="<?php echo $page_no; ?>" placeholder="<?php echo $page_no; ?>">
							</div>
						</div>
						<div class="row">
							<div class="col-25">
								<label for="per-page">Per Page:</label>
							</div>
							<div class="col-75">
								<input type="number" id="per-page" name="per-page" value="<?php echo $per_page; ?>" placeholder="<?php echo $per_page; ?>">
							</div>
						</div>
						
						<div class="row">
							<div class="col-25"></div>
							<div class="col-75">
								<input type="submit" value="Go">
							</div>
						</div>
					</form>
				</div>
				<?php
			}
		}
	}
}



/**
 * Get specific field data
 * 
 * For import demo or specific field data
 * Usage example: educare_demo_data('Extra_field');
 * 
 * @since 1.2.0
 * @last-update 1.2.0
 * 
 * @param string $list 	for specific data (class, exam, year, extra fields)
 * 
 * @return mixed
 */
function educare_demo_data($list) {
	global $wpdb;
	$table = $wpdb->prefix."educare_settings";
	// Prepare the query with placeholders
	$query = $wpdb->prepare( "SELECT * FROM $table WHERE list = %s", $list );
	// Execute the prepared query and get the results
	$search = $wpdb->get_results( $query );

	$data = '';

	foreach ( $search as $print ) {
		$data = $print->data;
	}

	$data = json_decode($data);
	return $data;
}



/**
 * For replace old key to new key. Also, change the value
 * 
 * Usage example: educare_replace_key_n_val($arr, $oldkey, $newkey);
 * 
 * @since 1.2.0
 * @last-update 1.2.0
 * 
 * @param array $arr   	where to replace key/value
 * @param str $oldkey  	old key to replace key/value
 * @param str $newkey 	 	replace key/value to new key
 * @param mixed $value 	replace specific key value
 * 
 * @return arr
 */
function educare_replace_key_n_val($arr, $oldkey, $newkey, $value = null) {
	if(array_key_exists( $oldkey, $arr)) {

    if ($value) {
      $arr[$oldkey] = $value;
    }

		$keys = array_keys($arr);
    $keys[array_search($oldkey, $keys)] = $newkey;
    return array_combine($keys, $arr);	
	}
    return $arr;    
}



/**
 * remove specific value from array
 * 
 * Usage example: educare_remove_value($value, $array);
 * 
 * @since 1.2.0
 * @last-update 1.2.0
 * 
 * @param mixed $val 	remove specific value
 * @param array $arr   from array
 * 
 * @return arr
 */
function educare_remove_value($val, $arr) {
	
	if (($key = array_search($val, $arr)) !== false) {
		unset($arr[$key]);
	}

	return array_values($arr);
}



/**
 * Replace Specific Array Key
 * 
 * Usage example: $educare_replace_key = replace_key($array, 'b', 'e');
 * 
 * @since 1.0.0
 * @last-update 1.0.0
 * 
 * @param array $array						Where to replace key
 * @param string|int $old_key 		key to replace
 * @param string|int $new_key 		peplace old key to new key
 * 
 * @return array
 */
function educare_replace_key($array, $old_key, $new_key) {
	$keys = array_keys($array);

	if (false === $index = array_search($old_key, $keys, true)) {
			throw new Exception(sprintf('Key "%s" does not exist', $old_key));
	}

	$keys[$index] = $new_key;
	return array_combine($keys, array_values($array));
}



/** =====================( Functions Details )=======================
===================================================================
						HERE SOME OF AJAX FUNCTIONS THAT USE EDUCARE
===================================================================
===================( BEGIN AJAX FUNCTIONALITY )===================*/


/**
 * Get/show specific class subject wehen user select any subject
 * 
 * @since 1.2.0
 * @last-update 1.2.0
 * 
 * @return mised/HTML
 */
function educare_class() {
	// Remove the backslash
	$_POST['form_data'] = stripslashes($_POST['form_data']);
	// parses query strings and sets the parsed values into the $_POST array.
	wp_parse_str($_POST['form_data'], $_POST);

	// Verify the nonce to ensure the request originated from the expected source
	educare_verify_nonce('educare_crud_data', 'crud_data_nonce');
	
	// educare_get_subject($class, $Group, $id, $add_students);
	unset($_POST['default']['id']);
	// For clean fields data
	// unset($_POST['Subject']);
	educare_get_subject_field();
	die;
}

add_action('wp_ajax_educare_class', 'educare_class');



/**
 * Check educare default settings
 * 
 * @since 1.2.4
 * @last-update 1.3.0
 * 
 * @return void
 */
function educare_ai_fix() {
	// check if user access this request
	// educare_check_access('settings');

	$current_settings = educare_check_status();
	$current_data = $current_settings->display;
	$current_data = json_decode(json_encode($current_data), TRUE);
	$settings_data = educare_add_default_settings('Settings', true);
	$default_data = $settings_data['display'];
	// @since 1.4.0
	$group = educare_check_settings('Group');
	// $group_list = educare_check_settings('Group_list');
	$msgs = $update_settings = $update_current_data = $update_group = false;

	foreach ($settings_data as $key => $data) {
		// keep user old settings
		if (!property_exists($current_settings, $key)) {
			$current_settings->$key = $data;
			$msgs = true;
			$update_settings = true;
		}
	}

	// $error_key = array_diff_key($current_data, $default_data);
	$error_key = array();
	if (is_array($current_data) && is_array($default_data)) {
    $error_key = array_diff_key($current_data, $default_data);
	}

	// remove unkhown key from data

	if ($error_key) {
		foreach ($error_key as $key => $value) {
			unset($current_data[$key]);
		}
	}

	// insert educare new data in database settings
	foreach ($default_data as $key => $data) {
		if ($current_data) {
			// keep user old settings
			if (!key_exists($key, $current_data)) {
				$current_data[$key] = $data;
				$msgs = true;
				$update_current_data = true;
			}
		}
	}

	if ($group === false) $msgs = true;
	
	if ($msgs) {
		if (educare_check_status('problem_detection') == 'checked') {

			if ($update_settings) {
				educare_add_default_settings('Settings', false, $current_settings);
			}

			if ($update_current_data) {
				foreach ($current_data as $key => $value) {
					$default_data[$key] = $value;
				}

				$current_settings->display = $default_data;
				educare_add_default_settings('Settings', false, $current_settings);
			}

			if ($group === false) {
				global $wpdb;
				$results_table = $wpdb->prefix.'educare_results';
				$students_table = $wpdb->prefix.'educare_students';
				// Add Group list
				educare_add_default_settings('Group');
				// Add group head/structure in table
				$wpdb->query("ALTER TABLE `$results_table` ADD `Group` VARCHAR(80) NOT NULL AFTER `Details`;");

				$wpdb->query("ALTER TABLE `$students_table` ADD `Group` VARCHAR(80) NOT NULL AFTER `Details`;");

				$wpdb->query("ALTER TABLE `$students_table` ADD `Student_ID` mediumint(11) NOT NULL AFTER `Others`;");
			}
			
			$msgs = '<div class="educare_post">'.educare_guide_for("<strong>Educare (AI) Detection:</strong> Successfully complete update process and fixed all bugs and error").'</div>';
		} else {
			$msgs = educare_guide_for('There are some issues found and you will get an error while proccessing some options. Because, Your current settings are disabled educare AI Problem Detection options. Please, Go to educare <code>Settings > Advance Settings > <b>(AI) Problem Detection</b></code> enable it to fix (remove) this messege. Note: To show advanced settings you must enable advanced settings in Settings > Other > Advanced settings.', '', false);
		}
	}
	
	return $msgs;

}



if (!function_exists('log_it')){
	function log_it( $message ) {
		if( WP_DEBUG === true ){
			if( is_array( $message ) || is_object( $message ) ){
				error_log( print_r( $message, true ) );
			} else {
				error_log( $message );
			}
		}
	}
}




function educare_sanitize_array($data) {
	// Before using array_map on $_POST['for'], you should ensure that $_POST['for'] is set to avoid potential warnings or errors. 
	if (isset($data) && is_array($data)) {
		$sanitize_data = array_filter($data, 'sanitize_text_field');
	} else {
		$sanitize_data = sanitize_text_field($data);
	}

	return $sanitize_data;
}



/**
 * Add, Updata or Remove Data
 * 
 * Usage example: educare_settings('Settings');
 * 
 * Add / Update / Remove - Subject, Exam, Class, Year, Extra field... and settings status.
 * 
 * this is a main function for update all above (Settings) content. it's decide which content need to Add / Update / Remove and where to store Data into database.
 *
 * this function also provide - Error / Success notification when users Add / Update / Remove any Data.
 * 
 * it's make temporary history data for notify the users. 
 * 
 * for example, when users update a Subject like - Science to Biology. this function notify the users like this - Successfully update Subject (Science) to (Biology).
 * 
 * @since 1.2.4
 * @last-update 1.2.4
 * 
 * @param string $list	Select database
 * @return null|HTML 
 */
function educare_process_settings($list) {
	global $wpdb;
	$table = $wpdb->prefix."educare_settings";
   
	// Prepare the query with placeholders
	$query = $wpdb->prepare( "SELECT * FROM $table WHERE list = %s", $list );
	// Execute the prepared query and get the results
	$search = $wpdb->get_results( $query );
	
	if ($search) {
		foreach ( $search as $print ) {
			$data = $print->data;
			$id = $print->id;
		}
		
		$data = json_decode($data, true);
		
		/* Convert index to associative array (number to name)
		and ignore Settings data, because our settings data is not array, it's an object. so, its not possible to combination [with: array_combine() func] between array and object. so, ignore Settings {object} to combine array. Otherwise, it's will give an error!
		*/
	
		// for add list items
		if (isset($_POST['educare_add_'.$list.''])) {
			// check if user access this request
			educare_check_access('management');
			
			$in_list = $list;
			// remove all _ characters from the list (normalize the $list)
			$list = str_replace('_', ' ', $in_list);
			
			if (isset($_POST["educare_add_Extra_field"])) {
				$target = sanitize_text_field($_POST['field']);
			} else {
				$target = sanitize_text_field($_POST[$in_list]);
				// $target = str_replace('_', ' ', $target);
			}
			
			if (empty($target)) {
				?>
				<div class="sticky_msg">
					<div class="notice notice-error is-dismissible"> 
						<p><?php
							echo sprintf(
								__(
									'You must fill the form for add the <b>%s</b>.',
									'educare'
								),
								esc_html__($list, 'educare')
							)
							?></p>
						<button class='notice-dismiss'></button>
					</div>
				</div>
				<?php
			
			} else {
				
				$unique_target = strtolower($target);
				$y = array();

				if (isset($_POST["educare_add_Extra_field"])) {
					$unique_target = strtolower(sanitize_text_field($_POST['field']));

					if ($data) {
						// log_it($data);
						foreach ($data as $value) {
							$y[] = strtolower($value['title']);
						}
					}

				} else {
					for ($i = 0; $i < count($data); $i++) {
						$x = strtolower($data[$i]);
						$y[] = $x;
					}
				}

				$unique_data = $y;
				
				if (in_array($unique_target, $unique_data)) {
					echo '<div class="sticky_msg"><div class="notice notice-error is-dismissible"><p>'.
					sprintf(
						__(
							'<b>%1$s</b> is allready exist!',
							'educare'
						),
						// esc_html__($new, 'educare'),
						esc_html__($target, 'educare')
					)
					.'</p><button class="notice-dismiss"></button></div></div>';
				} else {
					if (!$data) {
						$data = array();
					}
					
					if (isset($_POST['Extra_field'])) {
						$target = array(
							'title' => sanitize_text_field($_POST['field']),
							'type' => sanitize_text_field($_POST['type']),
							'for' => isset($_POST['for']) ? educare_sanitize_array(($_POST['for'])) : array()
						);
					}
					
					// Add new data
					array_push($data, $target);
					
					$wpdb->update(
						$table, 			//table
						array( 				// data
							"data" => json_encode($data)
						),
					
						array( 				//where
							'ID' => $id
						)
					);
					
					// for hide extra field type
					if (isset($_POST["educare_add_Extra_field"])) {
						// $type = strtok($target, ' ');
						$target = $target['title'];
					}

					echo '<div class="sticky_msg"><div class="notice notice-success is-dismissible"><p>'.
					sprintf(
						__(
							'Successfully Added <b>%1$s</b> at the %2$s list <br>Total: <b>%3$d</b> %2$s added.',
							'educare'
						),
						esc_html__($target, 'educare'),
						esc_html__($list, 'educare'),
						esc_html__(count($data), 'educare'),
					)
					.'</p><button class="notice-dismiss"></button></div></div>';
				}
			}
		}
		
		if (isset($_POST['educare_edit_'.$list.''])) {
			// check if user access this request
			educare_check_access('management');
			
			$in_list = $list;
			// remove all _ characters from the list (normalize the $list)
			$list = str_replace('_', ' ', $in_list);
			
			$target = sanitize_text_field($_POST[$in_list]);
			$target = str_replace('_', ' ', $target);
			
			$check = strtolower($target);
			
			// Create nonce for update or remove forms
			$update_nonce = wp_create_nonce( 'educare_update_'.esc_attr($in_list) );
			$remove_nonce = wp_create_nonce( 'remove_'.esc_attr($in_list) );
						
			if ($in_list == 'Extra_field') {
				$data_type = $Target = '';

				if ($data) {
					foreach ($data as $value) {
						if ($value['title'] == $target) {
							$data_type = $value['type'];
							$data_for = $value['for'];
							// $Target = $value['title'];
						}
					}
				}
				
				?>
				<div class="sticky_msg">
					<div class="notice notice-success is-dismissible">
						<p>

							<form action="<?php echo esc_url($_SERVER['REQUEST_URI']); ?>" method="post" class="add_results educare_update_data">

								<h2 class="center"><?php echo __('Edit', 'educare') .': '. esc_html__($target, 'educare');?></h2>

								<input type="hidden" name="remove" value="<?php echo esc_attr($target);?>"/>
								<input type="hidden" name="old_data" value="<?php echo esc_attr($target);?>"/>
								<input type="hidden" name="old_type" value="<?php echo esc_attr($data_type);?>"/>

								<?php
								// Before using array_map on $_POST['for'], you should ensure that $_POST['for'] is set to avoid potential warnings or errors. 
								if (isset($data_for) && is_array($data_for)) {
									foreach ($data_for as $value) {
										echo '<input type="hidden" name="old_for[]" value="'.esc_attr($value).'"/>';
									}
								} else {
									echo '<input type="hidden" name="old_for[]" value="'.esc_attr($data_for).'"/>';
								}
								?>
								
								<div class="select add-subject">
									<div>
										<p><?php _e('Field Name', 'educare');?>:</p>
										<input type="text" name="field" class="fields" value="<?php echo esc_attr($target);?>" placeholder="<?php echo esc_attr($target);?>">
									</div>
								</div>

								<div class="select add-subject">
									<div>
										<p><?php _e('Select type', 'educare');?>:</p>
										<select name="type">
											<option value="text" <?php esc_attr(selected( 'text', $data_type ));?>><?php _e('Text', 'educare');?></option>
											<option value="number" <?php esc_attr(selected( 'number', $data_type ));?>><?php _e('Number', 'educare');?></option>
											<option value="date" <?php esc_attr(selected( 'date', $data_type ));?>><?php _e('Date', 'educare');?></option>
											<option value="email" <?php esc_attr(selected( 'email', $data_type ));?>><?php _e('Email', 'educare');?></option>
										<select>
									</div>

									<div>
										<p><?php _e('Fieds For', 'educare');?>:</p>
										<select name="for[]" multiple>
											<option value="students" <?php esc_attr( selected( is_array($data_for) ? in_array('students', $data_for) : ('students' === $data_for), true ) ); ?>><?php _e('Students', 'educare');?></option>
											
											<option value="teachers" <?php esc_attr( selected( is_array($data_for) ? in_array('teachers', $data_for) : ('teachers' === $data_for), true ) ); ?>><?php _e('Teachers', 'educare');?></option>
										<select>
									</div>
								</div>
										
								<input type="hidden" name="<?php echo esc_attr($in_list);?>">
						
								<input type="submit" name="educare_update_<?php echo esc_attr($list);?>" class="educare_button update<?php echo esc_attr(str_replace(' ', '', $list));?>" onClick="<?php echo esc_js('add(this.form)');?>" value="&#xf464 <?php _e('Edit', 'educare');?>">
						
								<input type="submit" name="<?php echo esc_attr("remove_$list");?>" class="educare_button remove<?php echo esc_attr(str_replace(' ', '', $list));?>" value="&#xf182">

								<?php
								echo '<input type="hidden" name="educare_update_'.esc_attr($in_list).'_nonce" value="'.esc_attr($update_nonce).'">';
								echo '<input type="hidden" name="remove_'.esc_attr($in_list).'_nonce" value="'.esc_attr($remove_nonce).'">';
								?>

							</form>
						</p>

						<button class="notice-dismiss"></button>
					</div>
				</div>
				<?php
			} else {
				?>
				<div class="sticky_msg">
					<div class="notice notice-success is-dismissible">
						<p>
							
							<form action="<?php echo esc_url($_SERVER['REQUEST_URI']); ?>" method="post" class="add_results">

							<h2 class="center"><?php echo __('Edit', 'educare') .': '. esc_html__($target, 'educare');?></h2>

								<input type="hidden" name="remove" value="<?php echo esc_attr($target);?>"/>
								
								<input type="hidden" name="old_data" value="<?php echo esc_attr($target);?>"/>

								<p><?php esc_html_e($list, 'educare');?>:</p>
								<label for="Name" class="labels" id="name"></label>
								<input type="text" name="<?php echo esc_attr($list);?>" value="<?php echo esc_attr($target);?>" placeholder="<?php echo esc_attr($target);?>">

								<br>
							
								<input type="submit" name="educare_update_<?php echo esc_attr($list);?>" class="educare_button update<?php echo esc_attr(str_replace(' ', '', $list));?>" value="&#xf464 <?php _e('Edit', 'educare');?>">
									
								<input type="submit" name="<?php echo esc_attr("remove_$list");?>" class="educare_button remove<?php echo esc_attr(str_replace(' ', '', $list));?>" value="&#xf182">

								<?php
								echo '<input type="hidden" name="educare_update_'.esc_attr($in_list).'_nonce" value="'.esc_attr($update_nonce).'">';
								echo '<input type="hidden" name="remove_'.esc_attr($in_list).'_nonce" value="'.esc_attr($remove_nonce).'">';
								?>
															
							</form>
						</p>

						<button class="notice-dismiss"></button>
					</div>
				</div>
			<?php
			}
		}
		
		// for update list content
		if (isset($_POST['educare_update_'.$list.''])) {
			// check if user access this request
			educare_check_access('management');
			
			$in_list = $list;
			// remove all _ characters from the list (normalize the $list)
			$list = str_replace('_', ' ', $in_list);
			
			$old_data = sanitize_text_field($_POST['old_data']);
			
			if (isset($_POST["educare_update_Extra_field"])) {
				$target = sanitize_text_field($_POST['field']);
			} else {
				$target = sanitize_text_field($_POST[$in_list]);
			}

			$target = str_replace('_', ' ', $target);
			
			if (empty($target)) {
				echo '<div class="sticky_msg"><div class="notice notice-error is-dismissible"><p>'.
				sprintf(
					__(
						'Sorry, its not possible to update empty field. You must fill the form for update the <b>%s</b>.',
						'educare'
					),
					esc_html__($list, 'educare')
				)
				.'</p><button class="notice-dismiss"></button></div></div>';
			} else {
				$unique_target = strtolower($target);

				if (isset($_POST["educare_update_Extra_field"])) {
					$old_content = strtolower($old_data);
					$old_type = sanitize_text_field($_POST['old_type']);
					$old_for = isset($_POST['old_for']) ? educare_sanitize_array(($_POST['old_for'])) : array();
					
					$target_type = sanitize_text_field($_POST['type']);
					$target_for = isset($_POST['for']) ? educare_sanitize_array(($_POST['for'])) : array();
					// $target_content = strtolower($target);
					
					$old = $old_data;
					$new = $target;

					if ($data) {
						// log_it($data);
						foreach ($data as $value) {
							$y[] = strtolower($value['title']);
						}
					}

				} else {

					$old_type = $old_for = $target_for = false;
					$old_content = strtolower($old_data);
					
					$target_type = false;
					// $target_content = strtolower($target);
					
					$old = $old_data;
					$new = $target;

					for ($i = 0; $i < count($data); $i++) {
						$x = strtolower($data[$i]);
						$y[] = $x;
					}

				}
				
				$unique_data = $y;
				$exist = '<div class="sticky_msg"><div class="notice notice-error is-dismissible"><p>'.
				sprintf(
					__(
						'Update failed. Because, <b>%1$s</b> is already exist in your selected %2$s list. Please try a different <i>(unique)</i> one!',
						'educare'
					),
					esc_html__($new, 'educare'),
					esc_html__($list, 'educare')
				)
				.'</p><button class="notice-dismiss"></button></div></div>';
				

				if (isset($_POST["educare_update_Extra_field"])) {
					if ($data) {
						foreach ($data as $key => $value) {
							if ( strtolower($value['title']) == $old_content) {
								$data[$key] = array(
									'title' => $target,
									'type' => $target_type,
									'for' => $target_for
								);
							}
						}
					}
				} else {
					// getting the key where we need to update data
					$update_key = array_search($old_data, $data);
					$data[$update_key] = $target;
				}
				
				// make it unique
				// $data = array_unique($data);
				
				function update_data($wpdb, $table, $old, $new, $data, $id, $msgs) {
					echo wp_kses_post($msgs);
					
					$wpdb->update(
			      $table,
						array( 
							"data" => json_encode($data)
					  ),
					
			      array(
							'ID' => $id
						)
					);
				}
				
				$target_content = $unique_target;
				
				if ( $old_type == $target_type and $old_for == $target_for and $old_content == $target_content) {
					$msg = '<div class="sticky_msg"><div class="notice notice-error is-dismissible"><p>'.__('No changes were found in this request.', 'educare').'</p><button class="notice-dismiss"></button></div></div>';
				}
				
				if ( $old_type != $target_type and $old_content == $target_content) {
					// $msgs = "Change $old_type to $target_type";
					$msgs = '<div class="sticky_msg"><div class="notice notice-success is-dismissible"><p>'.
					sprintf(
						__(
							'Successfully update %1$s %2$s type <b class="error">%3$s</b> to <b class="success">%4$s</b>.',
							'educare'
						),
						esc_html__($list, 'educare'),
						esc_html__($new, 'educare'),
						esc_html__($old_type, 'educare'),
						esc_html__($target_type, 'educare')
					)
					.'</p><button class="notice-dismiss"></button></div></div>';
					$msg = update_data($wpdb, $table, $old, $new, $data, $id, $msgs);
				}

				if ( $old_for != $target_for and $old_content == $target_content) {
					// $msgs = "Change $old_type to $target_type";
					$msgs = '<div class="sticky_msg"><div class="notice notice-success is-dismissible"><p>'.
					sprintf(
						__(
							'Successfully update %1$s %2$s data for <b class="error">%3$s</b> to <b class="success">%4$s</b>.',
							'educare'
						),
						esc_html__($list, 'educare'),
						esc_html__($new, 'educare'),
						esc_html__(implode(', ', $old_for), 'educare'),
						esc_html__(implode(', ', $target_for), 'educare')
					)
					.'</p><button class="notice-dismiss"></button></div></div>';
					$msg = update_data($wpdb, $table, $old, $new, $data, $id, $msgs);
				}

				if ( $old_type == $target_type and $old_content != $target_content) {
					if (in_array($target_content, $unique_data)) {
						return $exist;
					} else {
						// $msgs = "Change $old_content to $target_content";
						$msgs = '<div class="sticky_msg"><div class="notice notice-success is-dismissible"><p>'.
						sprintf(
							__(
								'Successfully update %1$s <b class="error">%2$s</b> to <b class="success">%3$s</b>.',
								'educare'
							),
							esc_html__($list, 'educare'),
							esc_html__($old, 'educare'),
							esc_html__($new, 'educare'),
						)
						.'</p><button class="notice-dismiss"></button></div></div>';

						$msg = update_data($wpdb, $table, $old, $new, $data, $id, $msgs);
					}
				}
				
				if ( $old_type != $target_type and $old_content != $target_content) {
					if (in_array($target_content, $unique_data)) {
						return $exist;
					} else {
						// $msgs = "Full Update: Change $old_content to $target_content and also Change old type $old_type to $target_type ";
						$msgs = '<div class="sticky_msg"><div class="notice notice-success is-dismissible"><p>'.
						sprintf(
							__(
								'Successfully update %1$s <b class="error">%2$s</b> to <b class="success">%3$s</b>. also changed type <b class="error">%4$s</b> to <b class="success">%5$s</b>.',
								'educare'
							),
							esc_html__($list, 'educare'),
							esc_html__($old, 'educare'),
							esc_html__($new, 'educare'),
							esc_html__($old_type, 'educare'),
							esc_html__($target_type, 'educare')
						)
						.'</p><button class="notice-dismiss"></button></div></div>';

						$msg = update_data($wpdb, $table, $old, $new, $data, $id, $msgs);
					}
				}
				
				return $msg;
			}
		}
		
		// for remove list items
		if (isset($_POST["remove_$list"])) {
			// check if user access this request
			educare_check_access('management');
			
			$in_list = $list;
			// remove all _ characters from the list (normalize the $list)
			$list = str_replace('_', ' ', $in_list);
			$target = sanitize_text_field($_POST["remove"]);

			$target = str_replace('_', ' ', $target);
			
			if (isset($_POST["remove_Extra_field"])) {
				$remove_data = educare_removeElementsByKeyValue($data, $target, 'title');
			} else {
				$remove_data = educare_removeElementsByKeyValue($data, $target);
			}
			

			// Check if the key was found
			if ($remove_data !== false) {
				$wpdb->update(
					$table, 				//table
					array( 					// data
						"data" => json_encode($remove_data)
					),
				
					array( 					//where
						'ID' => $id
					)
				);
				
				// for hide extra field type
				if (isset($_POST["remove_Extra_field"])) {
					// $target = substr(strstr($target, ' '), 1);
					$status = educare_check_status('clear_field');
				}
				if (isset($_POST["remove_Subject"])) {
					$status = educare_check_status('delete_subject');
				}
				
				echo '<div class="sticky_msg"><div class="notice notice-success is-dismissible"><p>'.
				sprintf(
					__(
						'Successfully removed <b>%1$s</b> from the %2$s list.',
						'educare'
					),
					esc_html__($target, 'educare'),
					esc_html__($list, 'educare')
				)
				.'</p><button class="notice-dismiss"></button></div></div>';
			} else {
				echo '<div class="sticky_msg"><div class="notice notice-error is-dismissible"><p>'.
				sprintf(
					__(
						'Sorry, %1$s <b>%2$s</b> is not found!',
						'educare'
					),
					esc_html__($list, 'educare'),
					esc_html__($target, 'educare')
				)
				.'</p><button class="notice-dismiss"></button></div></div>';
			}
		}
		
		if ($list == 'Settings') {
			// check if user access this request
			educare_check_access('settings');

			if (isset($_POST['educare_reset_default_settings'])) {
				$wpdb->query("DELETE FROM $table WHERE id = $id");
				educare_add_default_settings('Settings');
				
				echo "<div class='sticky_msg'><div class='notice notice-success is-dismissible'> <p>".__('Default settings reset successfully', 'educare')."</p><button class='notice-dismiss'></button></div></div>";
			}
			
			if (isset($_POST['educare_update_settings_status'])) {
				echo "<div class='sticky_msg'><div class='notice notice-success is-dismissible'><p>".__('Settings update was successful', 'educare')."</p><button class='notice-dismiss'></button></div></div>";
			}
			
			if ( isset( $_POST['educare_default_photos'] ) && isset( $_POST['educare_attachment_id'] ) ) {
					echo "<div class='notice notice-success is-dismissible'><p>".__('Successfully updated default student photos', 'educare')."</p><button class='notice-dismiss'></button></div>";
			}
		}
	}
}


/**
 * Settings Status
 * 
 * Usage example: educare_settings_status($target, $title, $comments);
 * 
 * One more exp: educare_settings_status('confirmation', 'Delete confirmation', "Enable and disable delete/remove confirmation");
 * 
 * Enable or Disable Settings status
 * Display toggle switch to update status
 * 
 * it's return radio or input. so, always call function under form tags. Exp: 
	<form class="educare-update-settings" action="<?php echo esc_url($_SERVER['REQUEST_URI']); ?>" method="post">
	
	<?php
	educare_settings_status('confirmation', 'Delete confirmation', "Enable and disable delete/remove confirmation");
	
	educare_settings_status('guide', 'Guidelines', "Enable and disable guide/help messages");
	?>

	<input type="submit" name="educare_update_settings_status" class="educare_button" value="&#x464 Update">
	</form>
 *
 * @since 1.0.0
 * @last-update 1.4.1
 * 
 * @param string $target				Select settings status
 * @param string $title					Display settings title
 * @param string $comments			Settings informations
 * @param bool $input						for input fields
 * 
 * @return void|HTML
 */
function educare_settings_status($target, $title, $comments, $input = null) {
	global $wpdb;
	$table = $wpdb->prefix."educare_settings";
	// Prepare the query with placeholders
	$query = $wpdb->prepare( "SELECT * FROM $table WHERE list = %s", 'Settings' );
	// Execute the prepared query and get the results
	$search = $wpdb->get_results( $query );
	
	if ($search) {

		foreach ( $search as $print ) {
			$data = $print->data;
			$data = json_decode($data);
			$id = $print->id;
		}

		// for update settings status
		if (isset($_POST['educare_update_settings_status'])) {
			
			$status = 'unchecked';
			if (property_exists($data, $target)) {
				$status = $data->$target;
			}

			if ( $target === 'bulk_reset_temp_password' ) {
				$raw = isset( $_POST['bulk_reset_temp_password'] ) ? wp_unslash( (string) $_POST['bulk_reset_temp_password'] ) : '';
				$update_data = str_replace( "\0", '', $raw );
			} elseif ($target != 'display' or $target != 'results_card') {
				$update_data = sanitize_text_field($_POST[$target]);
			}

			if ($target == 'display') {
				$update_data = json_decode(json_encode($_POST[$target]));
			}

			if ($target == 'results_card') {
				// Getting Active template name|function
				$active_template = educare_check_status('results_card_template');
				// Getting current template field
				$template_fields = educare_get_template_data('fields');
				// Escape all data and Convert array to object
				// Update banner (normalize logo IDs so cleared hidden fields persist as empty, not previous JSON)
				$data->banner = json_decode(json_encode($_POST['banner']));
				if ( is_object( $data->banner ) ) {
					foreach ( array( 'logo1', 'logo2' ) as $logo_key ) {
						if ( ! property_exists( $data->banner, $logo_key ) ) {
							$data->banner->$logo_key = '';
							continue;
						}
						$raw = $data->banner->$logo_key;
						if ( $raw === '' || $raw === null ) {
							$data->banner->$logo_key = '';
						} elseif ( is_numeric( $raw ) ) {
							$data->banner->$logo_key = (int) $raw;
						} else {
							$data->banner->$logo_key = sanitize_text_field( (string) $raw );
						}
					}
				}
				$update_data = json_decode(json_encode($_POST[$target]));
				
				$data->$target->details = $update_data->details;
				$data->$target->grade_sheet = $update_data->grade_sheet;

				if (!property_exists($data->$target->template, $active_template)) {
					$data->$target->template->$active_template = json_decode(json_encode($template_fields));
				}

				foreach ($data->$target->template as $template_name => $template_data) {
					if (property_exists($update_data->template, $template_name)) {
						$data->$target->template->$template_name = $update_data->template->$template_name;
					}
				}

			} else {
				$data->$target = $update_data;
			}

			if (isset($_POST['template_settings'])) {
				$template_settings = json_decode(json_encode($_POST['template_settings']));
				$data->template_settings = $template_settings;
			}
			
			// now update desired data
			$wpdb->update(
	      $table, 				//table
				array( 					// data - we need to encode our data for store array/object into database
					"data" => json_encode($data)
			  ),
	      array( 					//where
					'ID' => $id
				)
			);
		}
	
		// Get updated data
		$status = 'unchecked';
		if (property_exists($data, $target)) {
			$status = $data->$target;
		}

		// $clear_field = $data->clear_field;
		// for input field

		if ($input) {
			if ($input === 'files') {
				$attachmentPreview = educare_get_attachment(educare_check_status($target), true);
				echo "<div class='educare-settings'>";
				echo "<div class='title'>
				<h3>".esc_html__($title, 'educare')."<h3>
				<p class='comments'>".wp_kses_post(__($comments, 'educare'))."</p>";

				echo '<div class="getAttachment">';
				echo '<div class="attachmentPreview">';

					if ($attachmentPreview) {
						echo '<div class="attachmentImg"><img src="'.esc_url($attachmentPreview).'"></div>';
					}

				echo '</div>';

				echo "<input type='hidden' id='".esc_attr($target)."' name='".esc_attr($target)."' value='".esc_attr(educare_check_status($target))."' placeholder='".esc_attr(educare_check_status($target))."'>";

				echo '<div class="button-container">';
				echo '<span class="button attachmentInput">'.__('Select Background', 'educare').'</span>';
				echo '<span class="button attachmentRemove">'.__('Remove BG', 'educare').'</span>';
				echo '</div></div>';

				echo "</div></div>";
			} else {
				$field_val = educare_check_status( $target );
				$field_val = ( false === $field_val || null === $field_val ) ? '' : $field_val;
				$auto      = ( 'bulk_reset_temp_password' === $target ) ? " autocomplete='off'" : '';
				echo "<div class='educare-settings'>";
				echo "<div class='title'>
				<h3>".esc_html__($title, 'educare')."<h3>
				<p class='comments'>".wp_kses_post(__($comments, 'educare'))."</p>
				<input type='text' id='".esc_attr($target)."' name='".esc_attr($target)."' value='".esc_attr($field_val)."' placeholder='".esc_attr($field_val)."'".$auto.">
				</div></div>";
			}
		} else {
			if ($target == 'display') {
				// $results_card = educare_check_status('results_card');
				// $results_card = educare_requred_data($results_card, true, true);
				// $results_card_checked = educare_requred_data($results_card, true);
				$display = $status;

				if ($display) {
					foreach ($display as $key => $value) {
						// $target = $key;
						$field_name = $value->title;
						$status = $value->status;
						if ($key == 'Class' or $key == 'Exam' or $key == 'Year' or $key == 'user_pass') {
							$info = '<div class="action_menu"><i class="dashicons action_button dashicons-info"></i> <menu class="action_link info">';
							if ($key == 'Class') {
								$info .= 'If you want to disable the class from <b>View Results</b> and <b>Front-End</b> search form, you can disable it. But you need to fill in the class while adding or importing results.';
							}
							if ($key == 'Exam') {
								$info .= 'If you want to disable the exam from <b>View Results</b> and <b>Front-End</b> search form, you can disable it. But you need to fill in the exam while adding or importing results.';
							}
							if ($key == 'Year') {
								$info .= "<b class='error'>You can't disable year!</b><hr>Because, without year will be a bit complicated to specifying data. But, you can rename it. like - Passing Year, Exam Year...";
							}
							if ($key == 'user_pass') {
								$info .= "<b>Protected Results</b><hr>Protected results allow users to search results with password/pin. Using this features you can show results for specific users only.";
							}
							$info .= '</menu></div>';
						} else {
							$info = '';
						}

						?>
						<div class="educare-settings">
							<div class="title">
								<h3><?php echo esc_html(ucwords(str_replace('_', ' ', __($key, 'educare')))) . ' ' . wp_kses_post( __($info, 'educare') );?><h3>
								<p class="comments">
									<input type='text' id='<?php echo esc_attr($key);?>' name='<?php echo esc_attr( $target . '[' . $key . ']');?>[title]' value='<?php echo esc_attr($field_name);?>' placeholder='<?php echo sprintf(esc_attr__('Type here to modify (%s)'), __($field_name, 'educare'));?>'>
								</p>
							</div>
							
							<div class="status-button">
								<div class="switch-radio">
									<?php if ($key != 'Year') {
										?>
										<input type="radio" id="<?php echo esc_attr($target.'_'.$key);?>_no" name="<?php echo esc_attr( $target . '[' . $key . ']');?>[status]" value="unchecked" <?php checked( esc_attr($status), 'unchecked' );?>>
										<label for="<?php echo esc_attr($target.'_'.$key);?>_no"><?php _e('No', 'educare')?></label>
										<?php
									}?>
									
									<input type="radio" id="<?php echo esc_attr($target.'_'.$key);?>_yes" name="<?php echo esc_attr( $target . '[' . $key . ']');?>[status]" value="checked" <?php checked( esc_attr($status), 'checked' );?>>
									<label for="<?php echo esc_attr($target.'_'.$key);?>_yes"><?php _e('Yes', 'educare')?></label>
								</div>
							</div>
						</div>
						<?php
					}
				} else {
					echo educare_show_msg(__('There has been a critical issues on this website. Please scroll down and click <b>Reset Settings</b> button.', 'educare'), false);
				}
			} elseif ($target == 'results_card') {
				// $results_card = educare_check_status('results_card');
				// $results_card = educare_requred_data($results_card, true, true);
				// $results_card_checked = educare_requred_data($results_card, true);
				$display = $status;
				$current_template = educare_check_status('results_card_template');

				// echo '<pre>';
				// print_r($display);
				// echo '</pre>';
				
				foreach ($display as $card_key => $card_value) {
					if ($card_key == 'details' or $card_key == 'grade_sheet') {
						$results_card = educare_requred_data($card_value, true, true);

						foreach ($card_value as $key => $value) {

							$info = '';
							$field_name = $value->title;
							$status = $value->status;

							if ($key == 'details') {
								$info = '<div class="action_menu"><i class="dashicons action_button dashicons-info"></i> <menu class="action_link info">'.
								sprintf(
									__(
										'Hide or show %1$s header (h2) title from the results. If you want to disable the entire %1$s section from the card, please scroll down and uncheck <b>Students %1$s</b>',
										'educare'
									),
									esc_html($field_name)
								)
								.'</menu></div>';
								
								$logo1 = educare_get_attachment($data->banner->logo1, 'logo1');
								$logo2 = educare_get_attachment($data->banner->logo2, 'logo2');
								?>
								<div class="template-info-container fixbd-flex banner">
									<div class="banner-logo">
										<div class="getAttachment">
											<div class="attachmentPreview attachmentInput">
												<div class="attachmentImg">
													<?php
													if ($logo1) {
														echo '<img class="attachmentPreview" src="'.esc_url($logo1).'">';
													}
													?>
												</div>
											</div>

											<span class="button attachmentRemove"><?php _e('Remove', 'educare');?></span>
											<input type="hidden" name="banner[logo1]" value="<?php echo esc_attr($data->banner->logo1);?>">
										</div>
									</div>

									<div class="title">
										<div>
											<h1><input type="text" name="banner[title]" value="<?php echo esc_attr( $data->banner->title );?>" placeholder="<?php _e('Instutions name or slogan', 'educare');?>"></h1>
											<p class="sub-title"><input type="text" name="banner[subtitle1]" value="<?php echo esc_attr( $data->banner->subtitle1 );?>" placeholder="<?php _e('Address or something like this', 'educare');?>"></p>
											<p class="sub-title"><input type="text" name="banner[subtitle2]" value="<?php echo esc_attr( $data->banner->subtitle2 );?>" placeholder="<?php _e('Phone or something like this', 'educare');?>"></p>
											<p class="sub-title"><input type="text" name="banner[subtitle3]" value="<?php echo esc_attr( $data->banner->subtitle3 );?>" placeholder="<?php _e('Year or something like this', 'educare');?>"></p>
										</div>
									</div>

									<div class="banner-logo">
										<div class="getAttachment">
											<div class="attachmentPreview attachmentInput">
												<div class="attachmentImg">
													<?php
													if ($logo2) {
														echo '<img class="attachmentPreview" src="'.esc_url($logo2).'">';
													}
													?>
												</div>
											</div>
											
											<span class="button attachmentRemove"><?php _e('Remove', 'educare');?></span>
											<input type="hidden" name="banner[logo2]" value="<?php echo esc_attr($data->banner->logo2);?>">
										</div>
									</div>
								</div>
								<?php do_action( 'educare_after_banner_settings' ); ?>
								<?php do_action( 'educare_after_logo_settings' ); ?>
								
								<!-- Details -->
								<h2 class="educare-title"><?php esc_html_e($field_name, 'educare');?></h2>
								<div class="table_container">
									<table class="demo-table">
										<tbody>
											<tr>
												<td><?php esc_html_e($results_card['result'], 'educare');?></td>
												<td><div class="success results_passed"><?php esc_html_e(educare_check_status('passed'), 'educare');?></div></td>
												<td><?php esc_html_e($results_card['year'], 'educare');?></td>
												<td><?php esc_html_e(date('Y'), 'educare');?></td>
											</tr>
											<tr>
												<td><?php esc_html_e($results_card['gpa'], 'educare');?></td>
												<td>00</td>					
											</tr>
										</tbody>
									</table>
								</div>
								<?php
							}
							
							if ($key == 'grade_sheet') {
								?>
								<h2 class="educare-title <?php echo esc_attr($status);?>"><?php esc_html_e($field_name, 'educare');?></h2>
								<div class="table_container">
									<table class="grade_sheet demo-table">
										<tbody>
											<tr>
												<th class="<?php echo esc_attr($card_value->no->status);?>"><?php esc_html_e($results_card['no'], 'educare');?></th>
												<th class="<?php echo esc_attr($card_value->subject->status);?>"><?php esc_html_e($results_card['subject'], 'educare');?></th>
												<?php
												// check currrent template
												if (isset($display->template->$current_template)) {
													// loop all fields and get title, subtitle and status
													foreach ($display->template->$current_template as $card_field) {
														// define field titile
														$termTitle = $card_field->title;
														// define subtitle
														$subtitle = $card_field->subtitle;
														// add some html to beautify!
														if ($subtitle) {
															$subtitle = '<small>'.esc_html__($subtitle, 'educare').'</small>';
														}
														// show fields
														echo '<th class="'.esc_attr($card_field->status).'">'. esc_html__($termTitle, 'educare') . wp_kses_post( $subtitle ).'</th>';
													}
												}
												?>
											</tr>
										</tbody>
									</table>
								</div>
								<?php
								$info = '<div class="action_menu"><i class="dashicons action_button dashicons-info"></i> <menu class="action_link info">'.
								sprintf(
									__(
										'Hide or show %1$s header (h2) title from the results. If you want to disable the entire %1$s section from the card, please scroll down and uncheck <b>Students %1$s</b>',
										'educare'
									),
									esc_html($field_name)
								)
								.'</menu></div>';
							}

							// echo esc_attr( $target . '[' . $card_key . ']' . '[' . $key . '][0]');
								
							// echo '<pre>';	
							// print_r($value);
							// echo '</pre>';

							?>
							<div class="educare-settings">
								<div class="title">
									<h3 class="educare-menu-container"><?php esc_html_e(ucwords(str_replace('_', ' ', $key)), 'educare') . ' ' . wp_kses_post( $info );?><h3>
									<p class="comments">
										<input type='text' id='<?php echo esc_attr($key);?>' name='<?php echo esc_attr( $target . '[' . $card_key . ']' . '[' . $key . '][title]');?>' value='<?php echo esc_attr($field_name);?>' placeholder='<?php echo sprintf(esc_attr__('Type here to modify (%s)'), __($field_name, 'educare'));?>'>
									</p>
								</div>
								
								<div class="status-button">
									<div class="switch-radio">
										<?php if ($key != 'Year') {
											?>
											<input type="radio" id="<?php echo esc_attr($target.'_'.$key);?>_no" name="<?php echo esc_attr( $target . '[' . $card_key . ']' . '[' . $key . '][status]');?>" value="unchecked" <?php checked( esc_attr($status), 'unchecked' );?>>
											<label for="<?php echo esc_attr($target.'_'.$key);?>_no"><?php _e('No', 'educare')?></label>
											<?php
										}?>
										
										<input type="radio" id="<?php echo esc_attr($target.'_'.$key);?>_yes" name="<?php echo esc_attr( $target . '[' . $card_key . ']' . '[' . $key . '][status]');?>" value="checked" <?php checked( esc_attr($status), 'checked' );?>>
										<label for="<?php echo esc_attr($target.'_'.$key);?>_yes"><?php _e('Yes', 'educare')?></label>
									</div>
								</div>

								<div class="submenu">
									<p><?php _e('Sub Titile', 'educare')?>:</p>
									<input type="text" name="<?php echo esc_attr( $target . '[' . $card_key . ']' . '[' . $key . '][subtitle]');?>" value="<?php echo esc_attr($value->subtitle);?>" palaceholder="<?php _e('Sub Titile', 'educare')?>">
								</div>
							</div>
							<?php
						}
					}

					if ($card_key == 'template') {
						// $current_template = educare_check_status('results_card_template');

						if (property_exists($card_value, $current_template)) {
							$fields = array (
								'title' => 'Marks',
								'subtitle' => 'Marks',
								'status' => 'unchecked',
								'default_value' => '80',
								'placeholder' => '00',
								'type' => 'number',
								'auto' => 'off',
								'hide' => 'off'
							);

							foreach ($card_value->$current_template as $key => $value) {
								foreach ($fields as $field_key => $field_value) {
									$$field_key = sanitize_text_field( $field_value );
									
									if (property_exists($value, $field_key)) {
										$$field_key = sanitize_text_field( $value->$field_key );
									}
								}

								// echo esc_attr( $target . '[' .$card_key. '][' .$current_template. '][' .$key. '][title]');

								// for default active submenu -
								// <div class="title active current">
								?>
								<div class="educare-settings">
									<div class="title">
										<h3 class="educare-menu-container"><?php esc_html_e( $title, 'educare' );?></h3>
										<p class="comments">
											<input type="text" id="marks" name="<?php echo esc_attr( $target . '[' .$card_key. '][' .$current_template. '][' .$key. '][title]');?>" value="<?php echo esc_attr( $title );?>" placeholder="<?php echo sprintf(esc_attr__('Type here to modify (%s)'), __($title, 'educare'));?>">
										</p>
									</div>

									<div class="status-button">
										<div class="switch-radio">
											<input type="radio" id="<?php echo esc_attr($title.'_'.$key);?>_no" name="<?php echo esc_attr( $target . '[' .$card_key. '][' .$current_template. '][' .$key. '][status]');?>" value="unchecked"  <?php esc_attr(checked( 'unchecked', $status ));?>>
											<label for="<?php echo esc_attr($title.'_'.$key);?>_no"><?php _e('No', 'educare')?></label>
											
											<input type="radio" id="<?php echo esc_attr($title.'_'.$key);?>_yes" name="<?php echo esc_attr( $target . '[' .$card_key. '][' .$current_template. '][' .$key. '][status]');?>" value="checked"  <?php esc_attr(checked( 'checked', $status ));?>>
											<label for="<?php echo esc_attr($title.'_'.$key);?>_yes"><?php _e('Yes', 'educare')?></label>
										</div>
									</div>

									<div class="submenu">
										<p><?php _e('Sub Titile', 'educare')?>:</p>
										<input type="text" name="<?php echo esc_attr( $target . '[' .$card_key. '][' .$current_template. '][' .$key. '][subtitle]');?>" value="<?php echo esc_attr($subtitle);?>" palaceholder="<?php _e('Sub Titile', 'educare')?>">
										<p><?php _e('Default value', 'educare')?>:</p>
										<input type="text" name="<?php echo esc_attr( $target . '[' .$card_key. '][' .$current_template. '][' .$key. '][default_value]');?>" value="<?php echo esc_attr($default_value);?>" palaceholder="><?php _e('Default value', 'educare')?>">
										<p><?php _e('Placeholder', 'educare')?>:</p>
										<input type="text" name="<?php echo esc_attr( $target . '[' .$card_key. '][' .$current_template. '][' .$key. '][placeholder]');?>" value="<?php echo esc_attr($placeholder);?>" palaceholder="<?php _e('Placeholder', 'educare')?>">
										
										<div class="select">
											<div>
												<p><?php _e('Select Type', 'educare');?>:</p>
												<select name="<?php echo esc_attr( $target . '[' .$card_key. '][' .$current_template. '][' .$key. '][type]');?>">
													<option value="text" <?php esc_attr(selected( $type, 'text' ));?>><?php _e('Text', 'educare')?></option>
													<option value="number" <?php esc_attr(selected( $type, 'number' ));?>><?php _e('Number', 'educare')?></option>
													<option value="date" <?php esc_attr(selected( $type, 'date' ));?>><?php _e('Date', 'educare')?></option>
													<option value="select" <?php esc_attr(selected( $type, 'select' ));?>><?php _e('Options', 'educare')?></option>
												</select>
											</div>

											<div>
												<p><?php _e('Auto Results', 'educare')?>:</p>
												<select name="<?php echo esc_attr( $target . '[' .$card_key. '][' .$current_template. '][' .$key. '][auto]');?>">
													<option value="on" <?php esc_attr(selected( $auto, 'on' ));?>><?php _e('Yes', 'educare')?></option>
													<option value="off" <?php esc_attr(selected( $auto, 'off' ));?>><?php _e('No', 'educare')?></option>
												</select>
											</div>

											<div>
												<p><?php _e('Hide Fields', 'educare')?>:</p>
												<select name="<?php echo esc_attr( $target . '[' .$card_key. '][' .$current_template. '][' .$key. '][hide]');?>">
													<option value="on" <?php esc_attr(selected( $hide, 'on' ));?>><?php _e('Yes', 'educare')?></option>
													<option value="off" <?php esc_attr(selected( $hide, 'off' ));?>><?php _e('No', 'educare')?></option>
												</select>
											</div>
										</div>

										<?php
										if	($type == 'select') {
											echo '<p>'.__('Options Value', 'educare').':</p>';

											if	(property_exists($value, 'value')) {
												if ($value->value) {
													if (is_array($value->value)) {
														foreach ($value->value as $options_key => $options) {
															echo '<input name="'.esc_attr( $target . '[' .$card_key. '][' .$current_template. '][' .$key. '][value][]').'" type="text" value="'.esc_attr($options).'">';
														}
													}
												} else {
													echo '<input name="'.esc_attr( $target . '[' .$card_key. '][' .$current_template. '][' .$key. '][value][]').'" type="text" value="Options1">';
													echo '<input name="'.esc_attr( $target . '[' .$card_key. '][' .$current_template. '][' .$key. '][value][]').'" type="text" value="Options2">';
												}
											}
										}
										?>

									</div>
								</div>
								<?php
							}
						}
					}
				}
			} else {
				// for radio button
				if ($target == 'results_card_template' or $target == 'search_form_template' or $target == 'certificate_template' or $target == 'profiles_template') {
					// Show all template
					educare_show_template('educare_'.$target);

					if ($target == 'search_form_template' or $target == 'certificate_template' or $target == 'profiles_template') {
						$target_template = educare_check_status($target);
						$template_data = educare_get_template_details($target, 'fields');

						if ($template_data) {
							echo '<br><br><div class="center">
								<b>'.__('Template Settings', 'educare').'</b>
							</div><hr>';

							foreach ($template_data as $field => $value) {
								echo "<div class='educare-settings'>";
								echo "<div class='title'>
								<h3>".esc_html__($value['title'], 'educare')."<h3>
								<p class='comments'>".esc_html__($value['subtitle'], 'educare')."</p>
								<input type='text' name='template_settings".esc_attr('['.$target.']['.$target_template.']['.$field.'][value]')."' value='".esc_attr($value['value'])."' placeholder='".esc_attr($value['value'])."'>
								</div></div>";
							}
						}
					}
				} else {
					?>
					<div class="educare-settings">
						<div class="title">
							<h3><?php esc_html_e($title, 'educare');?><h3>
							<p class="comments"><?php echo wp_kses_post(__($comments, 'educare'));?></p>
						</div>
						
						<div class="status-button">
							<div class="switch-radio">
								<input type="radio" id="<?php echo esc_attr($target);?>_no" name="<?php echo esc_attr($target);?>" value="unchecked" <?php checked( esc_attr($status), 'unchecked' );?>>
								<label for="<?php echo esc_attr($target);?>_no"><?php _e('No', 'educare')?></label>
								
								<input type="radio" id="<?php echo esc_attr($target);?>_yes" name="<?php echo esc_attr($target);?>" value="checked" <?php checked( esc_attr($status), 'checked' );?>>
								<label for="<?php echo esc_attr($target);?>_yes"><?php _e('Yes', 'educare')?></label>
							</div>
						</div>
					</div>
					<?php
				}
			}
		}
		
	} else {
		echo educare_guide_for('db_error');
	}
}



/**
 * Get details of a specific template.
 *
 * Retrieves details of a specified template using a provided template identifier and optional field name.
 *
 * @param string $template The identifier for the template to retrieve details for.
 * @param string $field    Optional. The specific field within the template details to retrieve. Default is 'fields'.
 *
 * @return mixed|null|array Returns the specified field from the template details if found, or the entire template details.
 *                         Returns null if the template or field does not exist, and false if the template exists but the field does not.
 */
function educare_get_template_details($template, $field = 'fields') {
	$target_template = educare_check_status($template);
	
	if (function_exists($target_template)) {
		$template_data = call_user_func($target_template, null, true);

		if ($template_data) {
			if ($field) {
				if (key_exists($field, $template_data)) {
					return $template_data[$field];
				} else {
					return false;
				}
			}
			
			return $template_data;
		}

	}

	return null;
}



/**
 * Get template settings with modified fields based on specified criteria.
 *
 * Retrieves template settings for a given template and modifies specified fields.
 *
 * @param string $template_for The identifier for the template settings to retrieve.
 * @param array  $fields       An array of fields to modify within the template settings.
 *
 * @return array Modified template settings with specified fields updated, or the original fields if conditions are not met.
 */
function educare_get_template_settings(array $fields, $template_name, $template_for = 'search_form_template') {
	$template_settings = educare_check_status('template_settings');

	if ($template_settings) {
		if (property_exists($template_settings, $template_for)) {
			$saved_fields = $template_settings->$template_for;

			if ($template_name) {
				if (property_exists($saved_fields, $template_name)) {
					$current_template = $saved_fields->$template_name;

					if ($current_template) {
						foreach ($fields as $key => $value) {
							if (isset($current_template->$key->value)) {
								$fields[$key]['value'] = sanitize_text_field( $current_template->$key->value );
							}
						}

						// return saved fields
						return $fields;
					}
				} else {
					return $fields;
				}
			}
		}
	}

	// return original fields
	return $fields;
}



/** 
 * Educare settings forms
 * 
 * @since 1.4.0
 * @last-update 1.4.1
 * 
 * @return mixed
 */
function educare_settings_form() {
	?>
		<form class="educareUpdateSettings" action="<?php echo esc_url($_SERVER['REQUEST_URI']); ?>" method="post">
			<?php
			ob_start();
			echo bloginfo('url');
			$domain = ob_get_clean();

			$active_menu = '';
			if (isset($_POST['active_menu'])) {
				$active_menu = sanitize_text_field( $_POST['active_menu'] );
			}

			?>
			<div class="collapses">
				<div class="collapse">
					<input class="head" type="radio" name="settings_status_menu" id="Shortcode_menu" checked>
					<label class="collapse-label" for="Shortcode_menu"><div><i class="dashicons dashicons-shortcode"></i> <?php _e('Shortcode', 'educare');?></div></label>
					
					<div class="collapse-content">
						<?php
						$certificate_code = '[educare_results certificate="true" results="false" ]';
						$both_code = '[educare_results certificate="true"]';
						
						echo "<div style='padding: 1px 0;'>";
						echo educare_guide_for(sprintf(__('Enter your Front-End page slug (where you use educare shortcode in WP editor, template or any shortcode-ready area for front end results system). Don\'t need to insert with domain - <strike class="dissable">%s/</strike><span class="success"><code>results</code></span>. Only slug will be accepted, for exp: <code>results</code> or <code>index.php/results</code>.', 'educare'), esc_url($domain)));
						echo '</div>';

						echo '
						<div class="educare-settings"><div class="title"><h3>'.__('Results Shortcode', 'educare').'</h3><h3>
						<p class="comments">'.sprintf(__('Copy and paste this <strong>`%1$s`</strong> shortcode in your editor, template or any shortcode-ready area for front end (%2$s).', 'educare'), '[educare_results]', __('results system', 'educare')).'</p>
						<input type="text" id="results_hortcode" value="[educare_results]" disabled>
						</h3></div></div>

						<div class="educare-settings"><div class="title"><h3>'.__('Certificate Shortcode', 'educare').'</h3><h3>
						<p class="comments">'.sprintf(__('Copy and paste this <strong>`%1$s`</strong> shortcode in your editor, template or any shortcode-ready area for front end (%2$s).', 'educare'), esc_html($certificate_code), __('certificate system', 'educare')).'</p>
						<input type="text" id="results_hortcode" value="'.esc_attr($certificate_code).'" disabled>
						</h3></div></div>

						<div class="educare-settings"><div class="title"><h3>'.__('Both (Results and Certificate)', 'educare').'</h3><h3>
						<p class="comments">'.sprintf(__('Copy and paste this <strong>`%1$s`</strong> shortcode in your editor, template or any shortcode-ready area for front end (%2$s).', 'educare'), esc_html($both_code), __('results and certificate system', 'educare')).'</p>
						<input type="text" id="results_hortcode" value="'.esc_attr($both_code).'" disabled>
						</h3></div></div>

						<div class="educare-settings"><div class="title"><h3>'.__('Profiles Shortcode', 'educare').'</h3><h3>
						<p class="comments">'.sprintf(__('Copy and paste this <strong>`%1$s`</strong> shortcode in your editor, template or any shortcode-ready area for front end (%2$s).', 'educare'), '[educare_profiles]', __('profiles system', 'educare')).'</p>
						<input type="text" id="profiles_hortcode" value="[educare_profiles]" disabled>
						</h3></div></div>
						
						<div class="educare-settings"><div class="title"><h3>'.__('Edit Profiles Shortcode', 'educare').'</h3><h3>
						<p class="comments">'.sprintf(__('Copy and paste this <strong>`%1$s`</strong> shortcode in your editor, template or any shortcode-ready area for front end (%2$s).', 'educare'), '[educare_edit_profiles]', __('edit profile page', 'educare')).'</p>
						<input type="text" id="profiles_hortcode" value="[educare_edit_profiles]" disabled>
						</h3></div></div>';

						educare_settings_status('results_page', 'Results Page', sprintf(__('Enter your front-end page slug, where you use <strong>`%1$s`</strong> shortcode in your editor, template or any shortcode-ready area for front end (%2$s).', 'educare'), '[educare_results]', __('results system', 'educare')), true);
						
						educare_settings_status('profiles_page', 'Profiles Page', sprintf(__('Enter your front-end page slug, where you use <strong>`%1$s`</strong> shortcode in your editor, template or any shortcode-ready area for front end (%2$s).', 'educare'), '[educare_profiles]', __('profiles system', 'educare')), true);

						educare_settings_status('edit_profiles_page', 'Edit Profiles Page', sprintf(__('Enter your front-end page slug, where you use <strong>`%1$s`</strong> shortcode in your editor, template or any shortcode-ready area for front end (%2$s).', 'educare'), '[educare_edit_profiles]', __('profiles system', 'educare')), true);

						educare_settings_status(
							'bulk_reset_temp_password',
							__( 'Bulk / forced reset password', 'educare' ),
							__( 'Temporary password used when you bulk-reset accounts (WP-CLI) and for Educare “change password on first login”. Must match what you distribute to users. If this field is empty, the same setting under <strong>Settings → HTH Login</strong> is used, then a built-in default. Keep this secret.', 'educare' ),
							true
						);

						educare_settings_status('front_dashboard', 'Front-End Dashboard Tab', sprintf(__('Enter your front-end dashboard tab slug, where you use <strong>`%1$s`</strong> shortcode in your editor, template or any shortcode-ready area for front end (%2$s).', 'educare'), '[educare_profiles]', __('profiles system', 'educare')), true);
						?>
					</div>
				</div>

				<div class="collapse">
					<div style="background-color: inicial;">
					<input class="head" type="radio" name="settings_status_menu" id="Display_menu" <?php echo esc_attr(checked($active_menu, 'Display_menu'))?> />
					<label class="collapse-label" for="Display_menu"><div><i class="dashicons dashicons-editor-spellcheck"></i> <?php _e('Default Fields', 'educare');?></div></label>
					<div class="collapse-content">
						<?php
						echo "<div style='padding: 1px 0;'>";
						echo educare_guide_for('display_msgs');
						echo '</div>';
			
						educare_settings_status('display', 'Delete confirmation', "Enable and disable delete/remove confirmation");
						?>
					</div>
					
					</div>
				</div>

				<div class="collapse">
					<div style="background-color: inicial;">
					<input class="head" type="radio" name="settings_status_menu" id="Profiles_menu" <?php echo esc_attr(checked($active_menu, 'Profiles_menu'))?> />
					<label class="collapse-label" for="Profiles_menu"><div><i class="dashicons dashicons-businessman"></i> <?php _e('Profiles', 'educare')?></div></label>
					<div class="collapse-content">
					<div style='padding: 1px 0;'></div>

						<?php
						educare_settings_status('profiles_template', 'Profiles', "Select one for front-end result card layout");
						?>

					</div>
					
					</div>
				</div>

				<div class="collapse">
					<div style="background-color: inicial;">
					<input class="head" type="radio" name="settings_status_menu" id="Search_Form_menu" <?php echo esc_attr(checked($active_menu, 'Search_Form_menu'))?> />
					<label class="collapse-label" for="Search_Form_menu"><div><i class="dashicons dashicons-search"></i> <?php _e('Search Form', 'educare')?></div></label>
					<div class="collapse-content">
					<div style='padding: 1px 0;'></div>

						<?php
						educare_settings_status('search_form_template', 'Search Form Template', "Select one for front-end result card layout");
						?>

					</div>
					
					</div>
				</div>

				<div class="collapse">
					<div style="background-color: inicial;">
					<input class="head" type="radio" name="settings_status_menu" id="Certificate_Card_menu" <?php echo esc_attr(checked($active_menu, 'Certificate_Card_menu'))?> />
					<label class="collapse-label" for="Certificate_Card_menu"><div><i class="dashicons dashicons-id"></i> <?php _e('Certificate Card', 'educare')?></div></label>
					<div class="collapse-content">

						<div style='padding: 1px 0;'></div>
							<?php
							educare_settings_status('certificate_template', 'Certificate Template', "Select one for front-end certificate layout");

							educare_settings_status('custom_certificate_bg', 'Custom Background', "Select custom background for certificate template. If you want to change your selected template background, you can easily select your custom certificate template from here.", 'files');
							?>
						</div>

					</div>
				</div>

				<div class="collapse">
					<div style="background-color: inicial;">
					<input class="head" type="radio" name="settings_status_menu" id="Results_card_menu" <?php echo esc_attr(checked($active_menu, 'Results_card_menu'))?> />
					<label class="collapse-label" for="Results_card_menu"><div><i class="dashicons dashicons-id"></i> <?php _e('Results Card', 'educare')?></div></label>
					<div class="collapse-content">
					<div style='padding: 1px 0;'></div>

						<?php
						// educare_settings_status('search_form_template', 'Search Form Template', "Select one for front-end result card layout");
						educare_settings_status('results_card_template', 'Result Card Template', "Select one for front-end result card layout");
						?>

					</div>
					
					</div>
				</div>

				<div class="collapse">
					<div style="background-color: inicial;">
					<input class="head" type="radio" name="settings_status_menu" id="Card_Settings_menu" <?php echo esc_attr(checked($active_menu, 'Card_Settings_menu'))?> />
					<label class="collapse-label" for="Card_Settings_menu"><div><i class="dashicons dashicons-admin-appearance"></i> <?php _e('Card Settings', 'educare')?></div></label>
					<div class="collapse-content" style="height: 100%;">
						<div style='padding: 1px 0;'></div>
						
						<?php
						educare_settings_status('results_card', '', "");

						echo educare_show_msg(__('All options are performed based on the active template. So make sure, your active template supports these options.', 'educare'));

						educare_settings_status('show_banner', 'Show Banner', "Show or Hide banner (Title, Subtitle and Logo) in results card");

						educare_settings_status('photos', 'Students Photos', "Show or Hide students photos");

						educare_settings_status('student_info', 'Student Info', "Show information of students on result card");
						
						educare_settings_status('details', 'Students Details', "Show extra-field/details of students on result card");

						educare_settings_status('grade_sheet', 'Grade Sheet', "Show the grade sheet on the result card");

						educare_settings_status('quick_overview', 'Quick Overview', "Disable this option when don't need to quick overview section on results card");

						educare_settings_status('quick_overview_position_in_class', 'Quick Overview Position in Class', 'Show or hide the Position in Class field inside Quick Overview section on results card');

						educare_settings_status('print_only_remarks', 'Print Only Remarks', "Hide remarks section from front-end result card and show only when print results. Checked this when you want to hide remarks from fornt end and Unchecked when need show remarks section both (front-end and also print).");
						?>
						<div style='padding-bottom: 10px;'></div>
					</div>
					
					</div>
				</div>

				<div class="collapse">
					<input class="head" type="radio" name="settings_status_menu" id="Results_System_menu" <?php echo esc_attr(checked($active_menu, 'Results_System_menu'))?> />
					<label class="collapse-label" for="Results_System_menu"><div><i class="dashicons dashicons-welcome-learn-more"></i> <?php _e('Results System', 'educare')?></div></label>
					<div class="collapse-content">
						<?php
						educare_settings_status('passed', 'Passed Status', "Define text when results is passed", true);
						educare_settings_status('failed', 'Failed Status', "Define text when results is failed", true);
						
						educare_settings_status('optional_sybmbol', 'Optional Subject Detection', "Define optional subject identifier character/symbol. In this way educare define and identify optional subjects when you add or import results.", true);
		
						educare_settings_status('group_subject', 'Group Based Subject', "Define how many subject in each group. For disable or unlimited set <code>0</code>", true);

						educare_settings_status('auto_results', 'Auto Results', "Automatically calculate students results status Passed/Failed and GPA");

						educare_settings_status('position_filtering', 'Position Filtering', "Filter position based on passed or failed status (Every single subject). Example: S1 fails in 2 subjects and S2 in 1 subject. In this case, S1 will be in first and other person will be in second position. Because, S2 failed in less subjects than S1.");

						educare_settings_status('certificate_system', 'Certificate System', "This features allow students to view and download certificate");

						educare_settings_status('rattings_system', 'Ratings system', 'When enabled, students can be assessed using ratings (affective / psychomotor scales).');

						if ( function_exists( 'educare_settings_rattings_display_mode' ) ) {
							educare_settings_rattings_display_mode();
						}

						educare_settings_status('grade_sheet_hide_term_breakdown_columns', 'Hide term columns on grade sheet', "When enabled, 1st/2nd/3rd Term (100%) columns (First_Term_100, Second_Term_100, Third_Term_100) and Cumulative Average columns (e.g. Cumulative_Average_100) are hidden from the report card grade sheet only. CA columns (term1, term2, term3) stay visible. Stored marks and auto calculations (totals, cumulative logic, etc.) are unchanged.");

						educare_settings_status('lock_previous_term_fields', 'Lock Previous-Term Fields', "When enabled, 1st Term and 2nd Term (100%) columns (First_Term_100, Second_Term_100) on the results edit form are read-only. Values are always loaded from the pupil's saved earlier-term results, so staff cannot accidentally clear or overwrite them. Use <a href=\"" . esc_url( admin_url( 'admin.php?page=educare-fill-previous-terms' ) ) . "\">Fill Previous Terms</a> to batch-fill empty slots for a class.");

						educare_settings_status('report_card_class_summary_pupil_averages', 'Class summary from pupils\' averages (report card)', "When enabled, the student-details fields Class Average, Highest Class Average, and Lowest Class Average use each pupil's overall average (same method as Pupil's Average: mean of per-subject CA+exam totals). Class Average is the mean of those pupil averages; Highest and Lowest are the max and min among them. When disabled, the previous behaviour applies (based on per-subject class means in the grade sheet).");

						educare_settings_status('grade_sheet_class_average_from_pupil_averages', 'Grade sheet Class Average from pupils\' averages', "When enabled, the Grade Sheet column \"Class Average\" shows the overall class average computed from pupils' overall averages (same method as Pupil's Average), instead of the per-subject class mean. This affects only the grade sheet cell output for the class_average field; other grade sheet stats (highest/lowest) remain subject-based.");

						educare_settings_status('grading_key', 'Key to Grading', "Show grading key table on result cards to display current grading system");

						educare_settings_status('remarks', 'Remarks System', "If you don't need to remarks section, judt uncheck it");

						educare_settings_status('publish_results_by_teachers', 'Allow Teachers To Publish Results', "Allow teachers to publish results while adding marks");
						?>
					</div>
				</div>

				<div class="collapse">
					<input class="head" type="radio" name="settings_status_menu" id="Security_menu" <?php echo esc_attr(checked($active_menu, 'Security_menu'))?> />
					<label class="collapse-label" for="Security_menu"><div><i class="dashicons dashicons-lock"></i> <?php _e('Security', 'educare')?></div></label>
					<div class="collapse-content">
						<?php
						echo "<div style='padding: 1px 0;'>";

						educare_settings_status('user_profiles', 'User Profiles', "Students or Teachers can login their profiles and access roles based data. If you don't need this just disable it.");

						// educare_settings_status('secure_results', 'Secure Results', "Show results for specific login users only");

						// Google reCAPTCHA
						echo educare_guide_for("<i>FAQ:</i> How to get my site or secret key?<br>Please go to <a href ='https://www.google.com/recaptcha' target='_blank'>google recaptcha</a>. Click Admin Console or Get Started with Enterprise at the top right corner. Enter a label for your ReCaptcha and select the V2 checkbox. Add the URL for your site in the Domain section. Accept the terms of service and click Submit. Copy the Site Key and Secret Key that Google generates.");
						echo '</div>';

						// Site Key: 
						educare_settings_status('re_captcha', 'Google Re-Captcha', "Enable google recaptcha to improve security. Here, You need to enter/paste your google re-captcha v2 site or secret key. (Currently it's only supports <b>ReCaptcha V2</b>)");

						// Sectet Key: 
						educare_settings_status('site_key', 'Site Key', "Paste your google re-captcha v2 site key:", true);

						educare_settings_status('secret_key', 'Secret Key', "Paste your google re-captcha v2 secret key:", true);
						?>
					</div>
				</div>

				<div class="collapse">
					<input class="head" type="radio" name="settings_status_menu" id="Others_menu" <?php echo esc_attr(checked($active_menu, 'Others_menu'))?> />
					<label class="collapse-label" for="Others_menu"><div><i class="dashicons dashicons-admin-tools"></i> <?php _e('Others', 'educare')?></div></label>
					<div class="collapse-content">
						<?php
						educare_settings_status('data_per_page', 'Data Per Page', "Define how many data display on one page. This is for default paginaton. You can change it anytime", true);

						educare_settings_status('guide', 'Guidelines', "Enable this options to receive smart guidance or help messages. These features guide you to - how to use educare (recommended for new users).");

						educare_settings_status('confirmation', 'Delete confirmation', "Enable these options to get a popup confirmation when you delete something.");

						educare_settings_status('copy_demo', 'Copy Import Data', "<strong>Recommendation:</strong> Allow this option when your systems don't allow to download import file. If you enable this options, all demo data will be show in text box. You can copy and paste this data into csv files.");
						
						educare_settings_status('advance', 'Advance Settings', "Enable these options to access or view the Advanced/Developer menu. (This is only for developers or advanced users).");
						?>
					</div>
				</div>

			</div>
			
			<?php
			if (educare_check_status('advance') == 'checked') {
				?>
				<div id="advance_settings">
					<br>
					<div class="collapses">
						<div class="collapse">
							<input class="head" type="radio" name="advance_settings_status" id="Advance_Settings_menu" checked>
							<label class="collapse-label" for="Advance_Settings_menux"><div><i class="dashicons dashicons-performance"></i> <?php _e('Advance Settings', 'educare')?></div></label>
							<div class="collapse-content">
								<?php
								echo "<div style='padding: 1px 0;'>";
								educare_settings_status('problem_detection', '(AI) Problem Detection', "Automatically detect and fix Educare related problems. Recommended to enable this options when update Educare.");
								echo '</div>';

								educare_settings_status('clear_data', 'Clear Data', "Clear all (Educare) data from database when you uninstall or delete Educare from plugin list? Make sure to disable it while updating Educare");
								?>
							</div>
						</div>
					</div>
				</div>
				<?php
			} else {
				echo '<input type="hidden" name="problem_detection" value="'.esc_attr(educare_check_status('problem_detection')).'">';
				echo '<input type="hidden" name="clear_data" value="'.esc_attr(educare_check_status('clear_data')).'">';
			}

			$update_settings = wp_create_nonce( 'educare_update_settings_status' );
			$reset_settings = wp_create_nonce( 'educare_reset_default_settings' );

			echo '<input type="hidden" name="educare_update_settings_status_nonce" value="'.esc_attr($update_settings).'">';
			echo '<input type="hidden" name="educare_reset_default_settings_nonce" value="'.esc_attr($reset_settings).'">';
			?>
			
			<div class="button-container">
				<button type="submit" name="educare_update_settings_status" class="educare_button"><i class="dashicons dashicons-yes-alt"></i> <?php _e('Save', 'educare')?></button>
				<button type="submit" name="educare_reset_default_settings" class="educare_button"><i class="dashicons dashicons-update"></i> <?php _e('Reset Settings', 'educare')?></button>
			</div>
				
		</form>
	<?php
}



/**
 * Class wise Jubject
 * Usage example: educare_setting_subject('Subject');
 * 
 * @since 1.2.0
 * @last-update 1.2.4
 * 
 * @param string|mixed $list			select specific data
 * 
 * @return void
 * 
 * This is a most important function of educare. Because, additing this function its possible to add different grading rules. here some necessity of this function given below:
 * 
 * 1. Sossible to add class wise subject
 * 2. Sossible to add different grading systems
 * 3. Possible to manage or modify grading systems
 * 4. Macking Educare_results database unique
 * 5. Make database clean
 * and much more...............
 */
 function educare_process_class($list) {
	global $wpdb;
	$table = $wpdb->prefix."educare_settings";
  // Prepare the query with placeholders
	$query = $wpdb->prepare( "SELECT * FROM $table WHERE list = %s", $list );
	// Execute the prepared query and get the results
	$search = $wpdb->get_results( $query );

	if ($search) {
		foreach ( $search as $print ) {
			$data = $print->data;
			$id = $print->id;
		}

		$data = json_decode( (string) $data, true );
		if ( ! is_array( $data ) ) {
			$data = array();
		}

		if ($list == 'Rattings') {
			$msgs = 'remark';
		} else {
			$msgs = 'subject';
		}

		// check if user access this request
		educare_check_access('management');

		// for add list items (Subject)
		if (isset($_POST["educare_process_$list"])) {
			// geting form data and store as a var
			if (isset($_POST['edit_class']) or isset($_POST['update_class']) or isset($_POST['remove_class']) or isset($_POST['add_class'])) {
				$target = sanitize_text_field($_POST['class']);
			} else {
				$target = sanitize_text_field($_POST['subject']);
			}

			if (isset($_POST['update_class'])) {
				$class = sanitize_text_field($_POST['old_class']);
			} else {
				$class = sanitize_text_field($_POST['class']);
			}

			// Check if selected class exist or not, if exist then apply this logic
			if (key_exists($class, $data)) {
				// Choice selected grouo

				if (isset($_POST['add_class'])) {
					echo '<div class="sticky_msg"><div class="notice notice-error is-dismissible"><p>'.
					sprintf(
						__(
							'<b>%1$s</b> is already exist in %2$s list',
							'educare'
						),
						esc_html__($target, 'educare'),
						esc_html__($list, 'educare')
					)
					.'</p><button class="notice-dismiss"></button></div></div>';
				}

				if (isset($_POST['edit_class'])) {
					$subject_list = array();
					foreach ($data as $key => $value) {
						$subject_list[$key] = $key;
					}
				} else {
					$subject_list = $data[$class];
				}
				
				// check if subject field is empty or not
				if (empty($target)) {
					echo '<div class="sticky_msg"><div class="notice notice-error is-dismissible"><p>'.sprintf(
						__(
							'You must fill the form for add the <b>%s</b>.',
							'educare'
						),
						esc_html__($msgs, 'educare')
					).'</p><button class="notice-dismiss"></button></div></div>';
				} else {
					// Do not use WLSM_Helper::validate_subject_type() here: this handler only runs for
					// Class, Group, and Rattings lists. $target is a class/group name or a remark label
					// (e.g. POLITENESS), not a WLSM subject type (theory/practical/...).

				$search_terget = in_array(strtolower($target), array_map('strtolower', $subject_list));
					
				if (isset($_POST['update_class']) or isset($_POST['add_class'])) {
					$search_terget = key_exists(strtolower($target), $data);
				}

				$process = true;
				$msg = '';

					// check if subject exist or not
					if ($search_terget) {
						if (isset($_POST['add_subject']) or isset($_POST['update_subject']) or isset($_POST['add_class']) or isset($_POST['update_class'])) {
							// if add_Subject
							$process = false;
							$update_subject = false;
							if (isset($_POST['update_subject'])) {
								$old_subject = strtolower(sanitize_text_field( $_POST['old_subject'] ));
								$old_class = strtolower(sanitize_text_field( $_POST['old_class'] ));

								if (strtolower($target) == $old_subject and strtolower($class) == $old_class) {
									$update_subject = true;
								}
							}

							if (isset($_POST['update_class'])) {
								$old_class = strtolower(sanitize_text_field( $_POST['old_class'] ));

								if (strtolower($target) !== $old_class) {
									$update_subject = true;
								}
							}

							if ($update_subject) {
								$msg = '<div class="sticky_msg"><div class="notice notice-error is-dismissible"> <p>'.__('No changes were found in this request.', 'educare').'</p><button class="notice-dismiss"></button></div></div>';
							} else {
								$msg = '<div class="sticky_msg"><div class="notice notice-error is-dismissible"> <p>'.
								sprintf(
									__(
										'<b>%1$s</b> is already exist in your selected %2$s (%3$s)',
										'educare'
									),
									esc_html__($target, 'educare'),
									esc_html__($list, 'educare'),
									esc_html__($class, 'educare')
								)
								.'</p><button class="notice-dismiss"></button></div></div>';

								if (isset($_POST['update_class'])) {
									$msg = '<div class="sticky_msg"><div class="notice notice-error is-dismissible"> <p>'.
									sprintf(
										__(
											'<b>%1$s</b> is already exist in %2$s list',
											'educare'
										),
										esc_html__($target, 'educare'),
										esc_html__($list, 'educare')
									)
									.'</p><button class="notice-dismiss"></button></div></div>';
								}
								
							}
						}
						elseif (isset($_POST['edit_subject'])) {
							?>
							<div class="sticky_msg">
								<div class="notice notice-success is-dismissible add_results">
									<p>

										<form action="" method="post" class="add_results">

										<h2 class="center"><?php echo __('Edit', 'educare') .': '. esc_html__($target, 'educare');?></h2>

											<input type="hidden" name="educare_process_<?php echo esc_attr($list);?>">
											<input type="hidden" name="old_subject" value="<?php echo esc_attr($target);?>">
											<input type="hidden" name="old_class" value="<?php echo esc_attr($class);?>">

											<div class="select add-subject">
												<div>
													<p><?php esc_html_e(ucfirst($msgs), 'educare');?>:</p>

													<input type="text" name="subject" class="fields" value="<?php echo esc_attr($target);?>" placeholder="<?php echo esc_attr($target);?>" pattern="[A-Za-z0-9 ]+" title="<?php _e('Only characters, numbers and space allowed. (A-Za-z0-9)', 'educare')?>">
												</div>

												<div>
													<p><?php esc_html_e(ucfirst($list), 'educare');?>:</p>
													
													<select name='class'>
														<?php
														foreach ($data as $key => $value) {
															if ($key == $class) {
																$selected = 'selected';
															} else {
																$selected = '';
															}
															echo "<option value='".esc_attr( $key )."' ".esc_attr( $selected ).">".esc_html( $key )."</option>";
														}
														?>
													</select>
												</div>
											</div>

											<input id="educare_results_btn" class="educare_button proccess_<?php echo esc_attr($list);?>" name="update_subject" type="submit" value="&#xf464 <?php _e('Edit', 'educare');?>">

											<input type="submit" name="remove_subject" class="educare_button proccess_<?php echo esc_attr($list);?>" value="&#xf182">

											<?php
											$update_subject_nonce = wp_create_nonce( 'update_subject' );
											$remove_subject_nonce = wp_create_nonce( 'remove_subject' );
											
											echo '<input type="hidden" name="update_subject_nonce" value="'.esc_attr($update_subject_nonce).'">';
											echo '<input type="hidden" name="remove_subject_nonce" value="'.esc_attr($remove_subject_nonce).'">';
											?>
											
										</form>
									</p>

									<button class="notice-dismiss"></button>
								</div>
							</div>
							<?php
						}
						elseif (isset($_POST['edit_class'])) {
							?>
							<div class="sticky_msg">
								<div class="notice notice-success is-dismissible add_results">
									<p>

										<form action="" method="post" class="add_results">

										<h2 class="center"><?php echo __('Edit', 'educare') .': '. esc_html__($class, 'educare');?></h2>

											<p><?php echo esc_html(ucfirst($list));?> Name:</p>
											<input type="hidden" name="educare_process_<?php echo esc_attr($list);?>">
											<input type="hidden" name="old_class" value="<?php echo esc_attr($class);?>">
											<input type="text" name="class" class="fields" value="<?php echo esc_attr($class);?>" placeholder="<?php echo esc_attr($class);?>" pattern="[A-Za-z0-9 ]+" title="<?php _e('Only characters, numbers and space allowed. (A-Za-z0-9)', 'educare')?>">

											<br>
											
											<button id="educare_results_btn" class="educare_button proccess_<?php echo esc_attr($list);?>" name="update_class" type="submit"><i class="dashicons dashicons-edit"></i> <?php _e('Edit', 'educare')?></button>

											<?php
											$update_class_nonce = wp_create_nonce( 'update_class' );
											
											echo '<input type="hidden" name="update_class_nonce" value="'.esc_attr($update_class_nonce).'">';
											?>

										</form>
									</p>
									
									<button class="notice-dismiss"></button>
								</div>
							</div>
							<?php
						}

						elseif (isset($_POST['remove_subject'])) {
							$msg = '<div class="sticky_msg"><div class="notice notice-success is-dismissible"><p>'.
							sprintf(
								__(
									'Successfully removed <b>%1$s</b> from the %2$s list.',
									'educare'
								),
								esc_html__($target, 'educare'),
								esc_html__($list, 'educare')
							)
							.'</p><button class="notice-dismiss"></button></div></div>';
							
							// convert indexed array to associative array. So, we can essily select your specific data/value by specific key. Otherwise, it's hard to detect specific data with indexed key.
							$subject_list = array_combine($subject_list, $subject_list);
							// remove data by specific key
							unset($subject_list[$target]);
							$subject_list = array_values($subject_list);

							$data[$class] = $subject_list;
						} else {
							echo '<div class="notice notice-error is-dismissible"> <p><b class="error">'.__('Somethink went wrong!</b> Maybe its a bug. Soon, we (Educare) will fix these issues after the next update', 'educare').'</p><button class="notice-dismiss"></button></div>';
						}
					} else {
						if (isset($_POST['add_subject'])) {
							//  if add sobject
							$subject_list = array_unique($subject_list);
							array_push($subject_list, $target);
							$data[$class] = $subject_list;
							
							$msg = '<div class="sticky_msg"><div class="notice notice-success is-dismissible"> <p>'.
							sprintf(
								__(
									'Successfully Added <b>%1$s</b> at the %2$s list<br>%3$s: <b>%4$s</b><br>Total: <b>%5$s</b> %2$s added.',
									'educare'
								),
								esc_html__($target, 'educare'),
								esc_html__($msgs, 'educare'),
								esc_html__($list, 'educare'),
								esc_html__($class, 'educare'),
								esc_html(count($subject_list))
							)
							.'</p><button class="notice-dismiss"></button>
							</div></div>';
						}

						if (isset($_POST['update_subject'])) {
							$old_sub = sanitize_text_field( $_POST['old_subject'] );
							$old_subject = strtolower($old_sub);

							$old_class = sanitize_text_field( $_POST['old_class'] );
							$class = $class;

							// echo "Old Subject: $old_subject <br>Old Class: $old_class <br>";
							// echo "New Subject: $target <br>New Class: $class <br>";
							$get_key = array_search($old_sub, $data[$old_class]);

							if (strtolower($target) != $old_subject and $class == $old_class) {
								$data[$old_class][$get_key] = $target;

								$msg = '<div class="sticky_msg"><div class="notice notice-success is-dismissible"> <p>'.
								sprintf(
									__(
										'Successfully change %1$s <b class="error">%2$s</b> to <b class="success">%3$s</b>',
										'educare'
									),
									esc_html__($msgs, 'educare'),
									esc_html__($old_sub, 'educare'),
									esc_html__($target, 'educare')
								)
								.'</p><button class="notice-dismiss"></button></div></div>';
							}
							elseif (strtolower($target) == $old_subject and $class != $old_class) {
								unset($data[$old_class][$get_key]);
								array_values($data[$old_class]);
								array_push($data[$class], $target);
								
								$msg = '<div class="sticky_msg"><div class="notice notice-success is-dismissible"> <p>'.
								sprintf(
									__(
										'Successfully change %1$s <b class="error">%2$s</b> to <b class="success">%3$s</b>',
										'educare'
									),
									esc_html__($list, 'educare'),
									esc_html__($old_class, 'educare'),
									esc_html__($class, 'educare')
								)
								.'</p><button class="notice-dismiss"></button></div></div>';
							} else {
								// Add data
								$data[$old_class][$get_key] = $target;
								// Remove data
								unset($data[$old_class][$get_key]);
								array_values($data[$old_class]);
								array_push($data[$class], $target);

								$msg = '<div class="sticky_msg"><div class="notice notice-success is-dismissible"><p>'.
								sprintf(
									__(
										'Successfully update %1$s <b class="error">%2$s</b> to <b class="success">%3$s</b>. also changed %4$s <b class="error">%5$s</b> to <b class="success">%6$s</b>.',
										'educare'
									),
									esc_html__($msgs, 'educare'),
									esc_html__($old_sub, 'educare'),
									esc_html__($target, 'educare'),
									esc_html__($list, 'educare'),
									esc_html__($old_class, 'educare'),
									esc_html__($class, 'educare')
								)
								.'</p><button class="notice-dismiss"></button></div></div>';
							}
						}

						if (isset($_POST['update_class'])) {
							$old_class = sanitize_text_field( $_POST['old_class'] );
							$get_key = array_search($data[$old_class], $data);

							if(strtolower($old_class) == strtolower($target)) {
								$msg = '<div class="sticky_msg"><div class="notice notice-error is-dismissible"><p>'.__('No changes were found in this request.', 'educare').'</p><button class="notice-dismiss"></button></div></div>';
							} else {
								if (key_exists(strtolower($target), array_change_key_case($data))) {
									echo '<div class="sticky_msg"><div class="notice notice-error is-dismissible"> <p>'.
									sprintf(
										__(
											'<b>%1$s</b> is already exist in %2$s list',
											'educare'
										),
										esc_html__($target, 'educare'),
										esc_html__($list, 'educare')
									)
									.'</p><button class="notice-dismiss"></button></div></div>';
								} else {
									if ($target !== $old_class) {
										$data = educare_replace_key($data, $old_class, $target);
										$msg = '<div class="sticky_msg"><div class="notice notice-success is-dismissible"> <p>'.
										sprintf(
											__(
												'Successfully change %1$s <b class="error">%2$s</b> to <b class="success">%3$s</b>',
												'educare'
											),
											esc_html__($list, 'educare'),
											esc_html__($old_class, 'educare'),
											esc_html__($target, 'educare')
										)
										.'</p><button class="notice-dismiss"></button></div></div>';
									}
								}
							}
						}

						if (isset($_POST['remove_class'])) {
							$class = sanitize_text_field( $_POST['class'] );
							
							unset($data[$class]);
							
							$msg = '<div class="sticky_msg"><div class="notice notice-success is-dismissible"><p>'.
							sprintf(
								__(
									'Successfully removed <b>%1$s</b> from the %2$s list.',
									'educare'
								),
								esc_html__($class, 'educare'),
								esc_html__($list, 'educare')
							)
							.'</p><button class="notice-dismiss"></button></div></div>';
						}
						
					} // unique data

					if ($process) {
						$wpdb->update(
							$table, 			//table
							array( 				// data
								"data" => json_encode($data)
							),
						
							array( 				//where
								'ID' => $id
							)
						);
						
					}
					
					echo $msg;
				}

			} else {

				if (isset($_POST['add_class'])) {
					if (key_exists(strtolower($class), array_change_key_case($data))) {
						echo '<div class="sticky_msg"><div class="notice notice-error is-dismissible"> <p>'.
						sprintf(
							__(
								'<b>%1$s</b> is already exist in %2$s list',
								'educare'
							),
							esc_html__($class, 'educare'),
							esc_html__($list, 'educare')
						)
						.'</p><button class="notice-dismiss"></button></div></div>';
					} else {
						if (empty($class)) {
							echo '<div class="sticky_msg"><div class="notice notice-error is-dismissible"> <p>'.sprintf(
								__(
									'You must fill the form for add the <b>%s</b>.',
									'educare'
								),
								esc_html__($list, 'educare')
							).'</p><button class="notice-dismiss"></button></div></div>';
						} else {
							$data[$class] = array();
							
							$wpdb->update(
								$table, //table
								array( // data
									"data" => json_encode($data)
								),
							
								array( //where
									'ID' => $id
								)
							);

							echo '<div class="sticky_msg"><div class="notice notice-success is-dismissible"> <p>'.
							sprintf(
								__(
									'Successfully Added <b>%1$s</b> at the %2$s list.',
									'educare'
								),
								esc_html__($target, 'educare'),
								esc_html__($list, 'educare')
							)
							.'</p><button class="notice-dismiss"></button>
							</div></div>';
						}
					}
				} else {
					echo '<div class="sticky_msg"><div class="notice notice-error is-dismissible"><p>';

					if ($data) {
						echo sprintf(
							__(
								'Sorry, <b>%1$s</b> not exist<b></b> at the %2$s list<br>If you need to add subject in this (%1$s) %2$s. First, You need to add this (%1$s) in the %2$s list. Then, You would be allowed to add some subject.',
								'educare'
							),
							esc_html__($class, 'educare'),
							esc_html__($list, 'educare')
						);
					} else {
						echo sprintf(
							__(
								'Sorry, you don\'t have added any %1$s yet. For adding a subject, you need to add a %1$s first. Then, you can add a subject for this %1$s.',
								'educare'
							),
							esc_html__($list, 'educare')
						);
					}
						
					echo '</p><button class="notice-dismiss"></button></div></div>';
				}
			}
		}
	} else {
		echo educare_guide_for('db_error', '', false);
	}

	// Add newly adde class or group in options without realoding the page
	if (isset($_POST['educare_process_Class']) or isset($_POST['educare_process_Group'])) {
		$class = sanitize_text_field( $_POST['class'] );

		if (isset($_POST['educare_process_Group'])) {
			$data_for = 'Group';
		} elseif (isset($_POST['educare_process_Rattings'])) {
			$data_for = 'Rattings';
		} else {
			$data_for = 'Class';
		}
		
		?>
		<script>
			jQuery(document).ready(function($) {
				$('#add_<?php echo esc_js($data_for);?>').html('<?php esc_js(educare_get_options($data_for, $class))?>');
			});
		</script>
		<?php
	}
}



/**
 * Displays the setting options for subjects or classes in the Educare theme or plugin.
 *
 * The `educare_setting_subject` function is responsible for displaying the setting options for subjects or classes in the Educare theme or plugin.
 * The function takes two parameters: `$list` and `$form`. The `$list` parameter specifies whether it's for subjects or classes, while the `$form` parameter
 * is optional and determines whether the form for adding subjects or classes should be displayed.
 *
 * The function retrieves data from the database for the specified `$list` (subjects or classes) using the `$wpdb` global object.
 * If `$form` is not specified (or set to `null`), the function displays the existing subjects or classes in collapsible sections, allowing the user to edit or remove them.
 * If `$form` is set to `true`, the function displays a form that allows the user to add a new subject or class.
 *
 * If the `$form` parameter is set to `true`, the function outputs the form for adding subjects or classes. The form includes text inputs for subject or class names,
 * and a select dropdown to specify the subject's associated class (if applicable). The user can then submit the form to add a new subject or class to the database.
 *
 * If `$form` is `null` or not specified, the function outputs the existing subjects or classes in collapsible sections. Each section displays the subjects or classes associated
 * with a specific class (for subjects) or lists the available classes (for classes). The collapsible sections allow the user to view and edit subjects or classes,
 * and options to edit or remove them are provided.
 *
 * The function makes use of various HTML elements, CSS classes, and JavaScript to create the collapsible sections and handle user interactions.
 *
 * @param string $list The type of setting to display, either "subjects" or "classes".
 * @param bool|null $form Optional. Specifies whether to display the form for adding a new subject or class. Default is null.
 *
 * @return void The function outputs the setting options for subjects or classes in the Educare theme or plugin.
 *
 * @since 1.4.0
 * @last-update 1.4.0
 * 
 * @example
 * Display existing subjects in the Educare theme or plugin without the form for adding a new subject.
 * educare_setting_subject('subjects');
 *
 * Display existing classes in the Educare theme or plugin without the form for adding a new class.
 * educare_setting_subject('classes');
 *
 * Display the form for adding a new subject in the Educare theme or plugin.
 * educare_setting_subject('subjects', true);
 *
 * Display the form for adding a new class in the Educare theme or plugin.
 * educare_setting_subject('classes', true);
 */
 function educare_setting_subject($list, $form = null) {
	global $wpdb;
	$table = $wpdb->prefix."educare_settings";
	
	// add subject/extra field to (database) results table
	// $Educare_results = $wpdb->prefix . 'educare_results';
   
	// Prepare the query with placeholders
	$query = $wpdb->prepare( "SELECT * FROM $table WHERE list = %s", $list );
	// Execute the prepared query and get the results
	$search = $wpdb->get_results( $query );

	if ($search) {
		foreach ( $search as $print ) {
			$data = $print->data;
			$id = $print->id;
		}

		$data = json_decode( (string) $data, true );
		if ( ! is_array( $data ) ) {
			$data = array();
		}
	} else {
		$data = array();
	}

	if ($list == 'Rattings') {
		$msgs = 'remarks';
	} else {
		$msgs = 'subject';
	}
	
	if (!$form) {
		$count = 1;
		// Checked first class content (Subjects)
		$first = array_key_first($data);

		if ($data) {
			// echo '<h3 id="'.esc_attr( $list ).'">'.esc_html( $list ).'</h3>';
			echo '<div class="collapses">';
			foreach ($data as $class => $val) {
				// here $val = total subject in this class
				?>
				<div class="collapse">
					<input class="head" type="radio" name="<?php echo esc_attr($list);?>" data="<?php echo esc_attr($class);?>" id="<?php echo esc_attr( $list . '_' . $class );?>" <?php if ($class == $first or isset($_POST['class']) and $_POST['class'] == $class) {echo 'checked';}?>>
					<label class="collapse-label" for="<?php echo esc_attr( $list . '_' . $class );?>">
						<?php echo esc_html__( $count++ , 'educare') . '. ' . esc_html__( $class, 'educare' );?>
						<span>
							<form action="<?php echo esc_url($_SERVER['REQUEST_URI']); ?>" method="post">

								<input type="hidden" name="educare_process_<?php echo esc_attr($list);?>">
								<input type="hidden" name="class" value="<?php echo esc_attr( $class );?>">
								<input type="submit" class="proccess_<?php echo esc_attr($list);?>" name="edit_class" value="&#xf464">
								<input type="submit" class="proccess_<?php echo esc_attr($list);?>" name="remove_class" value="&#xf182">

								<?php
								$edit_class_nonce = wp_create_nonce( 'edit_class' );
								$remove_class_nonce = wp_create_nonce( 'remove_class' );

								echo '<input type="hidden" name="edit_class_nonce" value="'.esc_attr($edit_class_nonce).'">';
								echo '<input type="hidden" name="remove_class_nonce" value="'.esc_attr($remove_class_nonce).'">';
								?>

							</form>
						</span>
					</label>

					<div class="collapse-content bg-white">
						<table class='grade_sheet list'>
							<thead>
								<tr>
									<th><?php _e('No.', 'educare');?></th>
									<th width='100%'><?php echo esc_html__(ucfirst($msgs), 'educare');?></th>
									<th><?php _e('Edit', 'educare');?></th>
									<th><?php _e('Delete', 'educare');?></th>
								</tr>
							</thead>

							<tbody>
							<?php
							if ($val) {
								$no = 1;
								
								foreach ($val as $subject) {
									?>
									<tr>
										<td><?php echo esc_html__($no++, 'educare');?></td>
										<td><?php echo esc_html__($subject, 'educare');?></td>
										<td colspan='2'>
											<form class="educare-modify" action="<?php echo esc_url($_SERVER['REQUEST_URI']); ?>" method="post">
												<input type="hidden" name="educare_process_<?php echo esc_attr($list);?>">

												<input type="hidden" name="class" value="<?php echo esc_attr($class);?>"/>

												<input type="hidden" name="subject" value="<?php echo esc_attr($subject);?>"/>
												
												<input type="submit" name="edit_subject" class="button success proccess_<?php echo esc_attr($list);?>" value="&#xf464">
												
												<input type="submit" name="<?php echo esc_attr("remove_subject");?>" class="button error proccess_<?php echo esc_attr($list);?>" value="&#xf182">

												<?php
												$edit_subject_nonce = wp_create_nonce( 'edit_subject' );
												$remove_subject_nonce = wp_create_nonce( 'remove_subject' );
												
												echo '<input type="hidden" name="edit_subject_nonce" value="'.esc_attr($edit_subject_nonce).'">';
												echo '<input type="hidden" name="remove_subject_nonce" value="'.esc_attr($remove_subject_nonce).'">';
												?>
													
											</form>
										</td>
									</tr>
									<?php
								}

							} else {

								echo '<tr><td colspan="4"><div class="notice notice-error is-dismissible"><p>
									'.sprintf(
										__(
											'Currently, you have not added any %1$s to this %2$s. Please add a %1$s for this %2$s using the form given below.',
											'educare'
										),
										esc_html__($msgs, 'educare'),
										esc_html__($list, 'educare')
									).'
								</p></div></td></tr>';
							}
							?>
							</tbody>
						</table>
					</div>
				</div>
				<?php
			}
			echo '</div>';
		} else {
			echo '<div class="notice notice-error is-dismissible"><p>
			'.sprintf(
				__(
					'Currently, you have not added any %1$s. Please add a %1$s using the form given below.',
					'educare'
				),
				esc_html__($list, 'educare')
			).'
			</p></div>';
		}
		
	}
	
	if ($form) {
		?>
		<div class="educare_tabs form_tab">
			<div class="tab_head">
				<button class="tablink educare_button" data="<?php echo esc_attr($list);?>_subject"><?php echo sprintf(__('Add %s', 'educare'), esc_html__(ucfirst($msgs), 'educare'));?></button>
				<button class="tablink" data="<?php echo esc_attr($list);?>_class"><?php
					$add_list_label = ( 'Rattings' === $list )
						? esc_html__( 'Ratings', 'educare' )
						: esc_html( ucfirst( $list ) );
					echo esc_html( sprintf( __( 'Add %s', 'educare' ), $add_list_label ) );
				?></button>
			</div>
			
			<div id="<?php echo esc_attr($list);?>_subject" class="section_name">
				<form class="add_results" action="" method="post" id="add_subject">
					<div class="content">
						<input type="hidden" name="educare_process_<?php echo esc_attr($list);?>">

						<div class="select add-subject">
							<div>
								<p><?php echo esc_html__(ucfirst($msgs), 'educare');?>:</p>
								<input type="text" name="subject" class="fields" placeholder="<?php echo esc_html__(ucfirst($msgs), 'educare');?>" pattern="[A-Za-z0-9 ]+" title="<?php _e('Only characters, numbers and space allowed. (A-Za-z0-9)', 'educare')?>">
							</div>
						
							<div>
								<p><?php esc_html_e($list, 'educare')?>:</p>
								<select id='add_<?php echo esc_attr($list);?>' name='class'>
									<?php
									foreach ($data as $key => $value) {
										echo "<option value='".esc_attr($key)."'>".esc_html__($key, 'educare')."</option>";
									}
									?>
								</select>
							</div>
						</div>

						<?php
						$nonce = wp_create_nonce( 'add_subject' );
						echo '<input type="hidden" name="add_subject_nonce" value="'.esc_attr($nonce).'">';
						?>

						<button id="educare_results_btn" class="educare_button proccess_<?php echo esc_attr($list);?>" name="add_subject" type="submit"><i class="dashicons dashicons-plus-alt"></i> <?php _e('Add', 'educare')?></button>
					</div>
				</form>
			</div>

			<div id="<?php echo esc_attr($list);?>_class" class="section_name" style="display:none">
				<form class="add_results" action="" method="post" id="add_subject">
					<div class="content">
						<input type="hidden" name="educare_process_<?php echo esc_attr($list);?>">
						<div class="select add-subject">
							<div>
								<p><?php esc_html_e($list, 'educare')?>:</p>
								<input type="text" name="class" class="fields" placeholder="<?php esc_html_e($list, 'educare')?>" pattern="[A-Za-z0-9 ]+" title="<?php _e('Only characters, numbers and space allowed. (A-Za-z0-9)', 'educare')?>">
							</div>
						</div>

						<?php
						$nonce = wp_create_nonce( 'add_class' );
						echo '<input type="hidden" name="add_class_nonce" value="'.esc_attr($nonce).'">';
						?>
						
						<button id="educare_results_btn" class="educare_button proccess_<?php echo esc_attr($list);?>" name="add_class" type="submit"><i class="dashicons dashicons-plus-alt"></i> <?php _e('Add', 'educare')?></button>
					</div>
				</form>
			</div>
		</div>
		<?php
	}
}



function educare_removeElementsByKeyValue(array &$array, $searchValue, $searchKey = null) {
	$removed_array = array();

	if ($searchKey) {
		foreach ($array as $key => $item) {
			if (isset($item[$searchKey]) && $item[$searchKey] === $searchValue) {
				unset($array[$key]);
				$removed_array = array_values($array);
			}
		}
	} else {
		$remove_key = array_search($searchValue, $array);
		if ($remove_key !== false) {
			// Unset or remove the key from the array
			unset($array[$remove_key]);
			$removed_array = array_values($array);
		}
	}

	return $removed_array;
}



/**
 * Display Content
 * Usage example: educare_content('Exam');
 * 
 * @since 1.0.0
 * @last-update 1.0.0
 * 
 * @param string $list	Exam, Year, Extra field
 * @param bool $form return form for add data
 * @return void|HTML
 * 
 * Display Content - Subject, Exam, Class, Year Extra field...
 */
function educare_content($list, $form = null) {
	global $wpdb;
	$table = $wpdb->prefix."educare_settings";
	// remove all _ characters from the list (normalize the $list)
	$List = str_replace('_', ' ', $list);
   
	// Prepare the query with placeholders
	$query = $wpdb->prepare( "SELECT * FROM $table WHERE list = %s", $list );
	// Execute the prepared query and get the results
	$search = $wpdb->get_results( $query );
	
	if ($search) {
		
		foreach ( $search as $print ) {
			$target = $print->data;
			$target = json_decode($target);
		}
		
		if ($target) {
			
			ob_start();
			$count = 0;
			for ($i = 0; $i < count($target); $i++) {
				$Content = $target[$i];
				$type_th = '';
				$type_td = '';
				
				if ($list == 'Extra_field') {
					$get_type = $Content->type;
					$Content = $Content->title;
					
					$type_th = '<th>'.__('Type', 'educare').'</th>';
					$type_td = "<td><span class='type ".esc_attr($get_type)."'></span></td>";
				}
				
				if ($list) {
				?>
					<tr>
						<td><?php esc_html_e(++$count, 'educare');?></td>
						<td><b><?php esc_html_e($Content, 'educare');?></b></td>
						<?php echo wp_kses_post($type_td);?>
						<td colspan='2'>
							<form class="educare-modify" action="<?php echo esc_url($_SERVER['REQUEST_URI']); ?>" method="post">

								<input type="hidden" name="remove" value="<?php echo esc_attr($Content);?>"/>

								<input type="hidden" name="<?php echo esc_attr($list);?>" value="<?php echo esc_attr($Content);?>"/>
								
								<input type="submit" name="educare_edit_<?php echo esc_attr($list);?>" class="button success edit<?php echo esc_attr(str_replace('_', '', $list));?>" value="&#xf464">
								
								<input type="submit" name="<?php echo esc_attr("remove_$list");?>" class="button error remove<?php echo esc_attr(str_replace('_', '', $list));?>" value="&#xf182">

								<?php
								$update_nonce = wp_create_nonce( 'educare_edit_'.esc_attr($list) );
								$remove_nonce = wp_create_nonce( 'remove_'.esc_attr($list) );
								
								echo '<input type="hidden" name="educare_edit_'.esc_attr($list).'_nonce" value="'.esc_attr($update_nonce).'">';
								echo '<input type="hidden" name="remove_'.esc_attr($list).'_nonce" value="'.esc_attr($remove_nonce).'">';

								?>
							</form>
						</td>
					</tr>
				<?php
				
				} // end if ($list)
			}
			
			$target = ob_get_clean();
		}
		
		if (!$form) {
			if (!empty($target)) {
				?>
				<table class='grade_sheet list'>
					<thead>
						<tr>
							<th><?php _e('No.', 'educare');?></th>
							<th width='100%'><?php echo esc_html__($List, 'educare');?></th>
							<?php echo wp_kses_post($type_th);?>
							<th><?php _e('Edit', 'educare');?></th>
							<th><?php _e('Delete', 'educare');?></th>
						</tr>
					</thead>
					<tbody>
						<?php echo wp_check_invalid_utf8(str_replace('_', ' ', $target));?>
					</tbody>
				</table>
				<?php
			} else {
				echo '<div class="notice notice-error is-dismissible"><p>
				'.sprintf(
					__(
						'Currently, you have not added any %1$s. Please add a %1$s using the form given below.',
						'educare'
					),
					esc_html__($List, 'educare')
				).'
				</p></div>';
			}
		}

		if ($form) {
			// Create nonce for this form
			$nonce = wp_create_nonce( 'educare_add_'.esc_attr($list) );

			if ($list == 'Extra_field') {
				?>
				<form class="add_results" action="" method="post">
				<div class="content">
					<div class="select add-subject">
						<div>
							<p><?php _e('Field Name', 'educare');?>:</p>
							<input type="text" name="field" class="fields" placeholder="<?php _e('Field Name', 'educare');?>" pattern="[A-Za-z0-9 ]+" title="<?php _e('Only characters, numbers and space allowed. (A-Za-z0-9)', 'educare')?>">
						</div>
					</div>
						
					<div class="select add-subject">
						<div>
							<p><?php _e('Select type', 'educare');?>:</p>
							<select name="type">
								<option value="text"><?php _e('Text', 'educare');?></option>
								<option value="number"><?php _e('Number', 'educare');?></option>
								<option value="date"><?php _e('Date', 'educare');?></option>
								<option value="email"><?php _e('Email', 'educare');?></option>
							<select>
						</div>
						
						<div>
							<p><?php _e('Fieds For', 'educare');?>:</p>
							<select name="for[]" multiple>
								<option value="students"><?php _e('Students', 'educare');?></option>
								<option value="teachers"><?php _e('Teachers', 'educare');?></option>
							<select>
						</div>
					</div>
					
					<input type="hidden" name="<?php echo esc_attr($list);?>">

					<?php
					// Print nonce value
					echo '<input type="hidden" name="educare_add_'.esc_attr($list).'_nonce" value="'.esc_attr($nonce).'">';
					?>

					<button id="educare_add_<?php echo esc_attr($list);?>" class="educare_button" name="educare_add_<?php echo esc_attr($list);?>" type="submit" onClick="<?php echo esc_js('add(this.form)');?>"><i class="dashicons dashicons-plus-alt"></i> <?php _e('Add', 'educare');?></button>
				</div>
				</form>
				<br>
				<?php
				
			} else {
				?>
				<form class="add_results" action="" method="post">
					<div class="content">
						<?php esc_html_e($List, 'educare');?>:
						<label for="<?php echo esc_attr($list);?>" class="labels" id="<?php echo esc_attr($list);?>"></label>
						<input type="text" name="<?php echo esc_attr($list);?>" class="fields" placeholder="<?php echo esc_attr($List);?> name" pattern="[A-Za-z0-9 ]+" title="<?php _e('Only characters, numbers and space allowed. (A-Za-z0-9)', 'educare')?>">

						<?php
						// Print nonce value
						echo '<input type="hidden" name="educare_add_'.esc_attr($list).'_nonce" value="'.esc_attr($nonce).'">';
						?>
						
						<button id="educare_add_<?php echo esc_attr($list);?>" class="educare_button" name="educare_add_<?php echo esc_attr($list);?>" type="submit"><i class="dashicons dashicons-plus-alt"></i> <?php _e('Add', 'educare');?></button>
					</div>
				</form>
				<br>
				<?php
			}
		}
		
		
	} else {
		// database error
	}
	
}



/** 
 * Pack all in one
 * 
 * @since 1.4.0
 * @last-update 1.4.0
 * 
 * @param string $list		for specific data - Class or Group
 * @return mixed
 */
function educare_get_all_content($list) {
	// content list
	ob_start();
	educare_content($list);
	$data = ob_get_clean();

	echo '<div id="msg_for_'.esc_attr($list).'">'.wp_check_invalid_utf8(str_replace('_', ' ', $data)).'</div>';
	
	// Content forms
	educare_content($list, true);
	
}



/** 
 * Responce all content
 * 
 * Ajax respnce for management menu/page
 * 
 * @since 1.4.0
 * @last-update 1.4.0
 * 
 * @return mixed
 */
 function educare_process_content() {
	$action_for = sanitize_text_field($_POST['action_for']);
	// $currenTab = sanitize_text_field($_POST['currenTab']);
	
	if (isset($_POST['active_menu'])) {
		$active_menu = sanitize_text_field($_POST['active_menu']);
	} else {
		$active_menu = '';
	}

	// Remove the backslash
	$_POST['form_data'] = stripslashes($_POST['form_data']);
	// parses query strings and sets the parsed values into the $_POST array.
	wp_parse_str($_POST['form_data'], $_POST);
	$_POST[$action_for] = $action_for;
	$_POST['active_menu'] = $active_menu;

	// Verify the nonce to ensure the request originated from the expected source
	educare_verify_nonce($action_for, $action_for.'_nonce');

	if (isset($_POST['educare_process_Class'])) {
		educare_process_class('Class');
		educare_setting_subject('Class');
	}
	elseif (isset($_POST['educare_process_Group'])) {
		educare_process_class('Group');
		educare_setting_subject('Group');
	}
	elseif (isset($_POST['educare_process_Rattings'])) {
		educare_process_class('Rattings');
		educare_setting_subject('Rattings');
	}
	elseif (isset($_POST['educare_update_settings_status']) or isset($_POST['educare_reset_default_settings'])) {
		echo educare_process_settings('Settings');
		educare_settings_form();
	} 
	elseif (isset($_POST['educare_import_results'])) {
		// educare_import_result();
		if (function_exists('educare_import_data')) {
			educare_import_data();
		} else {
			echo educare_show_msg(__('You can not use this feature. Because, currently you have not installed <b>Educare Import and Export</b> add-ons. Please, contact your developers to install or enable this features.', 'educare'), false);
		}

	} else {
		echo educare_process_settings('Exam');
		echo educare_process_settings('Year');
		echo educare_process_settings('Extra_field');

		if (isset($_POST['Exam'])) {
			educare_content('Exam');
		}
		elseif (isset($_POST['Year'])) {
			educare_content('Year');
		} else {
			educare_content('Extra_field');
		}
	}

	die;
}

add_action('wp_ajax_educare_process_content', 'educare_process_content');



/** 
 * Students and Results page tab management
 * 
 * Show element for add, update, import - results or students
 * 
 * @since 1.4.0
 * @last-update 1.4.0
 * 
 * @param string $roles		for specific data - Students or Results
 * @return mixed
 */
function educare_data_management($roles = null, $front = false) {
	// Escape roles
	$roles = sanitize_text_field( $roles );
	// get the slug of the page we want to display 
	// then we include the page
	// Add WP page value for control Ajax request
	$_GET['page'] = 'educare-all-'.esc_attr($roles);
	// Display data for specific page || tabe
	if (isset($_GET['add-data'])) {
		// include (EDUCARE_ADMIN."menu/view-results.php");
		echo '<h1>'.sprintf(__('Add %s', 'educare'), esc_html__($roles, 'educare')).'</h1>';

		if ($roles == 'results') {
			echo educare_guide_for(__("Select Class, Exam, Year, and Group. Click 'Preview / Select Students', check only the students to add (e.g. the ones missing from an existing result), then click 'Show Students List'. Those students are added to the result group automatically; enter marks and save.", 'educare'));
			if ( function_exists( 'educare_bulk_results_handle_list_post' ) ) {
				educare_bulk_results_handle_list_post();
			}
			if ( function_exists( 'educare_add_results_classwise' ) ) {
				educare_add_results_classwise( $front, false );
			}
		} elseif ($roles == 'students') {
			echo educare_guide_for(
				sprintf(
					__(
						"Once, if you add and fill student details then you don't need to fill student details again while adding or publishing any results. If you miss something or need to update, you can do this from <a href='admin.php?page=educare-all-%s&update-data'>Update Menu</a>. Also, you can import unlimited %s from <a href='admin.php?page=educare-all-%s&import-data'>Import</a> tab.",
						'educare'
					),
					esc_html($roles),
					esc_html($roles),
					esc_html($roles)
				)
			);
		} else {
			echo educare_guide_for(
				sprintf(
					__(
						"If you miss something or need to update, you can do this from <a href='admin.php?page=educare-all-%s&update-data'>Update Menu</a>. Also, you can import unlimited %s from <a href='admin.php?page=educare-all-%s&import-data'>Import</a> tab.",
						'educare'
					),
					esc_html($roles),
					esc_html($roles),
					esc_html($roles)
				)			
			);
		}
		
		if ($roles != 'results') {
			// get results forms for add result
			echo '<div id="msgs_forms">';
			echo educare_crud_data_new();
			educare_get_forms($roles);
			echo '</div>';
		}
		
	} elseif (isset($_GET['update-data'])) {
		// include (EDUCARE_ADMIN."menu/view-results.php");
		echo '<h1>'.sprintf(__('Update %s', 'educare'), esc_html__($roles, 'educare')).'</h1>';

		if ($roles == 'results') {
			echo educare_guide_for(__("Select Class, Exam, and Year, then click 'Show Students List' to edit existing results for that class. Only students who already have a result row for the selected filters are shown.", 'educare'));
			if ( function_exists( 'educare_bulk_results_handle_list_post' ) ) {
				educare_bulk_results_handle_list_post();
			}
			if ( function_exists( 'educare_add_results_classwise' ) ) {
				educare_add_results_classwise( $front, true );
			}
		} else {
			echo educare_guide_for(sprintf(__('Search %s by roll, reg no, class and year for update or remove specific data (All fields are requred).', 'educare'), esc_html__($roles)));

			echo '<div id="msgs_forms">';
			echo educare_crud_data_new();
			if(!isset($_POST['default']['id'])) {
				educare_get_search_form($roles);
			}
			echo '</div>';
		}
		
	} elseif (isset($_GET['import-data'])) {
		// include (EDUCARE_ADMIN."menu/view-results.php");
		echo '<h1>'.sprintf(__('Import %s', 'educare'), esc_html__($roles, 'educare')).'</h1>';
		// educare_import_result($roles);
		if (function_exists('educare_import_data')) {
			educare_import_data($roles);
		} else {
			echo educare_show_msg(__('You can not use this feature. Because, currently you have not installed <b>Educare Import and Export</b> add-ons. Please, contact your developers to install or enable this features.', 'educare'), false);
		}
	} elseif (isset($_GET['profiles'])) {
    echo '<div id="msgs">';
		// echo do_shortcode( '[educare_profiles]' );

		educare_show_student_profiles();
		echo '</div>';
	} else {
		echo '<h1>'.sprintf(__('All %s', 'educare'), esc_html__($roles, 'educare')).'</h1>';
		echo educare_guide_for(__('You can control the data through these options. Change the options as per your requirement and submit to view the results.', 'educare'));

		educare_display_data($roles, null, $front);
	}
}



/** 
 * Ajax responce for students and results page
 * 
 * @since 1.4.0
 * @last-update 1.4.0
 * 
 * @return mixed
 */
function educare_process_data() {
	$action_for = sanitize_text_field($_GET['action_for']);
	// $currenTab = sanitize_text_field($_POST['currenTab']);
	wp_parse_str($_GET['form_data'], $_GET);

	educare_data_management($action_for);

	die;
}

add_action('wp_ajax_educare_process_data', 'educare_process_data');


/**
 * Merge Subject marks from educare_results into mark-sheet $marks_data (by student id).
 *
 * @param array   $marks_data Modified by reference.
 * @param array   $students   List of student row objects (id, Roll_No, Regi_No).
 * @param string  $Class
 * @param string  $Exam
 * @param string  $Year
 * @param string  $Subject    When set, only that subject column is filled (uses key variants).
 * @param string  $Group      When non-empty, restricts the result row match.
 * @return void
 */
function educare_merge_marks_from_results_table( &$marks_data, $students, $Class, $Exam, $Year, $Subject = '', $Group = '' ) {
	if ( ! is_array( $marks_data ) ) {
		$marks_data = array();
	}
	if ( empty( $students ) || ! is_array( $students ) ) {
		return;
	}
	foreach ( $students as $student ) {
		if ( ! is_object( $student ) || ! isset( $student->id ) ) {
			continue;
		}
		$id      = (int) $student->id;
		$roll_no = isset( $student->Roll_No ) ? $student->Roll_No : '';
		$regi_no = isset( $student->Regi_No ) ? $student->Regi_No : '';
		$name    = isset( $student->Name ) ? $student->Name : '';

		// Soft match (empty Roll_No, year variants, Regi/Name fallbacks) — same as prior-term lookup.
		if ( function_exists( 'educare_results_fetch_subjects_for_student_exam' ) ) {
			$subjects = educare_results_fetch_subjects_for_student_exam( $Class, $Year, $Exam, $roll_no, $regi_no, $Group, $name );
		} else {
			global $wpdb;
			$table  = $wpdb->prefix . 'educare_results';
			$sql    = "SELECT Subject FROM {$table} WHERE Class=%s AND Exam=%s AND Year=%s AND Roll_No=%s AND Regi_No=%s";
			$params = array( $Class, $Exam, $Year, $roll_no, $regi_no );
			if ( $Group !== '' && $Group !== null ) {
				$sql     .= ' AND `Group`=%s';
				$params[] = $Group;
			}
			$sql     .= ' ORDER BY id DESC LIMIT 1';
			$row      = $wpdb->get_row( $wpdb->prepare( $sql, $params ) );
			$subjects = ( $row && ! empty( $row->Subject ) ) ? json_decode( $row->Subject, true ) : array();
		}
		if ( ! is_array( $subjects ) || empty( $subjects ) ) {
			continue;
		}
		if ( $Subject ) {
			$matched_key = null;
			if ( isset( $subjects[ $Subject ] ) ) {
				$matched_key = $Subject;
			} elseif ( function_exists( 'educare_get_alternative_subject_keys_for_student' ) ) {
				foreach ( educare_get_alternative_subject_keys_for_student( $id, $Subject ) as $alt ) {
					if ( isset( $subjects[ $alt ] ) ) {
						$matched_key = $alt;
						break;
					}
				}
			}
			if ( $matched_key === null ) {
				continue;
			}
			$from = is_array( $subjects[ $matched_key ] ) ? $subjects[ $matched_key ] : array();
			if ( ! isset( $marks_data[ $id ] ) || ! is_array( $marks_data[ $id ] ) ) {
				$marks_data[ $id ] = array();
			}
			$existing = isset( $marks_data[ $id ][ $Subject ] ) && is_array( $marks_data[ $id ][ $Subject ] ) ? $marks_data[ $id ][ $Subject ] : array();
			$marks_data[ $id ][ $Subject ] = array_replace( $existing, $from );
		} else {
			$existing = isset( $marks_data[ $id ] ) && is_array( $marks_data[ $id ] ) ? $marks_data[ $id ] : array();
			$marks_data[ $id ] = array_replace_recursive( $existing, $subjects );
		}
	}
}

/**
 * Persist marks JSON to educare_marks (counterpart of Publish writing to educare_results).
 *
 * @param array  $marks_data Full Marks JSON (student_id => subjects).
 * @param string $Class      Class.
 * @param string $Exam       Exam / term.
 * @param string $Year       Year / session.
 * @param string $Group      Optional group.
 * @param string $School     Optional school.
 * @return bool True when insert/update succeeded.
 */
function educare_persist_marks_data_to_table( $marks_data, $Class, $Exam, $Year, $Group = '', $School = '' ) {
	global $wpdb;

	if ( ! $Class || ! $Exam || ! $Year || ! is_array( $marks_data ) ) {
		return false;
	}

	$educare_marks = $wpdb->prefix . 'educare_marks';
	$id            = 0;
	$existing      = null;

	if ( function_exists( 'educare_get_saved_marks_row_for_context' ) ) {
		$existing = educare_get_saved_marks_row_for_context( $Class, $Exam, $Year, $Group, $School );
	}
	if ( ! $existing ) {
		$existing = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$educare_marks} WHERE Class=%s AND Exam=%s AND Year=%s ORDER BY id DESC LIMIT 1",
				$Class,
				$Exam,
				$Year
			)
		);
	}

	if ( $existing && ! empty( $existing->Marks ) ) {
		$id           = (int) $existing->id;
		$existing_map = json_decode( $existing->Marks, true );
		if ( is_array( $existing_map ) ) {
			$marks_data = array_replace_recursive( $existing_map, $marks_data );
		}
	} elseif ( $existing ) {
		$id = (int) $existing->id;
	}

	$data = array(
		'Class'   => sanitize_text_field( $Class ),
		'Exam'    => sanitize_text_field( $Exam ),
		'Year'    => sanitize_text_field( $Year ),
		'Marks'   => wp_json_encode( $marks_data ),
		'Status'  => ( $existing && ! empty( $existing->Status ) ) ? $existing->Status : 'pending',
		'Details' => ( $existing && isset( $existing->Details ) ) ? $existing->Details : '',
		'Others'  => ( $existing && isset( $existing->Others ) ) ? $existing->Others : '',
	);

	if ( $Group !== '' && $Group !== null ) {
		$data['Group'] = sanitize_text_field( $Group );
	} elseif ( $existing && isset( $existing->Group ) ) {
		$data['Group'] = $existing->Group;
	}

	if ( $School !== '' && $School !== null ) {
		$data['School'] = sanitize_text_field( $School );
	} elseif ( $existing && isset( $existing->School ) ) {
		$data['School'] = $existing->School;
	}

	if ( $id > 0 ) {
		return $wpdb->update( $educare_marks, $data, array( 'id' => $id ) ) !== false;
	}

	return $wpdb->insert( $educare_marks, $data ) !== false;
}

/**
 * Sync marks from educare_results into educare_marks and update $marks_data in place.
 * Bi-directional counterpart to Publish (marks → results).
 *
 * @param array  $marks_data Current marks map (by ref).
 * @param array  $students   Students to sync.
 * @param string $Class      Class.
 * @param string $Exam       Exam.
 * @param string $Year       Year.
 * @param string $Subject    Optional subject.
 * @param string $Group      Optional group.
 * @param string $School     Optional school.
 * @return bool Whether persistence succeeded.
 */
function educare_sync_marks_from_results_and_persist( &$marks_data, $students, $Class, $Exam, $Year, $Subject = '', $Group = '', $School = '' ) {
	if ( ! is_array( $marks_data ) ) {
		$marks_data = array();
	}

	educare_merge_marks_from_results_table( $marks_data, $students, $Class, $Exam, $Year, $Subject, $Group );
	return educare_persist_marks_data_to_table( $marks_data, $Class, $Exam, $Year, $Group, $School );
}

/**
 * Ordered exam names from Educare settings (Management → Exam). Order = term order (1st, 2nd, 3rd, …).
 *
 * @return string[]
 */
function educare_get_ordered_exam_list() {
	if ( ! function_exists( 'educare_get_data' ) ) {
		return array();
	}
	$exams = educare_get_data( 'Exam' );
	if ( ! is_array( $exams ) ) {
		return array();
	}
	return array_values( $exams );
}

/**
 * Alternate spellings of the same academic session (e.g. 2025/2026 vs 2025-2026) for DB lookups.
 *
 * @param string $year Value from the results form (Year field).
 * @return string[]
 */
function educare_academic_year_search_variants( $year ) {
	$y = trim( (string) $year );
	if ( $y === '' ) {
		return array();
	}
	$variants   = array( $y );
	$normalized = str_replace( array( '–', '—', '−' ), '-', $y );
	if ( $normalized !== $y ) {
		$variants[] = $normalized;
	}
	if ( strpos( $normalized, '/' ) !== false ) {
		$variants[] = preg_replace( '#\s*/\s*#', '-', $normalized );
		$variants[] = preg_replace( '#\s*/\s*#', ' / ', $normalized );
	}
	if ( strpos( $normalized, '-' ) !== false && strpos( $normalized, '/' ) === false ) {
		$variants[] = preg_replace( '#\s*-\s*#', '/', $normalized );
	}
	return array_values( array_unique( array_filter( $variants ) ) );
}

/**
 * Fill missing Roll_No from students when the results form only has Regi_No + Class (common on update / auto-fill).
 *
 * @param string $roll_no Current roll (may be empty).
 * @param string $regi_no Registration / admission number.
 * @param string $class   Class name.
 * @return string
 */
function educare_results_resolve_roll_no_for_results_lookup( $roll_no, $regi_no, $class ) {
	$roll_no = trim( (string) $roll_no );
	$regi_no = trim( (string) $regi_no );
	$class   = trim( (string) $class );
	if ( $roll_no !== '' || $regi_no === '' ) {
		return $roll_no;
	}
	global $wpdb;
	$table = $wpdb->prefix . 'educare_students';
	if ( $class !== '' ) {
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT Roll_No FROM {$table} WHERE Regi_No = %s AND Class = %s LIMIT 1", $regi_no, $class ) );
		if ( $row && isset( $row->Roll_No ) && (string) $row->Roll_No !== '' ) {
			return sanitize_text_field( (string) $row->Roll_No );
		}
	}
	$row = $wpdb->get_row( $wpdb->prepare( "SELECT Roll_No FROM {$table} WHERE Regi_No = %s LIMIT 1", $regi_no ) );
	if ( $row && isset( $row->Roll_No ) && (string) $row->Roll_No !== '' ) {
		return sanitize_text_field( (string) $row->Roll_No );
	}
	return '';
}

/**
 * Index of $exam_name in ordered exam list (exact or case-insensitive trim match).
 *
 * @param string   $exam_name Current exam label.
 * @param string[] $exam_list Ordered exams.
 * @return int|null
 */
function educare_match_exam_index( $exam_name, $exam_list ) {
	$exam_name = trim( (string) $exam_name );
	if ( $exam_name === '' || ! is_array( $exam_list ) ) {
		return null;
	}
	foreach ( $exam_list as $i => $e ) {
		if ( (string) $e === $exam_name ) {
			return (int) $i;
		}
	}
	$want = strtolower( $exam_name );
	foreach ( $exam_list as $i => $e ) {
		if ( strtolower( trim( (string) $e ) ) === $want ) {
			return (int) $i;
		}
	}
	// e.g. DB "First Term" vs settings "1st Term"
	$hint = educare_exam_ordinal_hint( $exam_name );
	if ( $hint !== null ) {
		foreach ( $exam_list as $i => $e ) {
			if ( educare_exam_ordinal_hint( (string) $e ) === $hint ) {
				return (int) $i;
			}
		}
	}
	return null;
}

/**
 * Map common exam labels to 0-based term index (1st, 2nd, 3rd …).
 *
 * @param string $exam_name
 * @return int|null
 */
function educare_exam_ordinal_hint( $exam_name ) {
	$s = strtolower( trim( (string) $exam_name ) );
	if ( $s === '' ) {
		return null;
	}
	// "Term 1", "Term One" style (common in DB even when settings use "1st Term")
	if ( preg_match( '/\bterm\s*1\b/i', $exam_name ) || preg_match( '/\bterm\s*one\b/i', $exam_name ) ) {
		return 0;
	}
	if ( preg_match( '/\bterm\s*2\b/i', $exam_name ) || preg_match( '/\bterm\s*two\b/i', $exam_name ) ) {
		return 1;
	}
	if ( preg_match( '/\bterm\s*3\b/i', $exam_name ) || preg_match( '/\bterm\s*three\b/i', $exam_name ) ) {
		return 2;
	}
	if ( preg_match( '/\bterm\s*4\b/i', $exam_name ) || preg_match( '/\bterm\s*four\b/i', $exam_name ) ) {
		return 3;
	}
	// Avoid matching "10th" as "1st" — require word boundaries / term context
	if ( preg_match( '/\b(1\s*st|first)\b/i', $exam_name ) && ! preg_match( '/\b(10|11|12)\s*(st|nd|th)?\b/i', $exam_name ) ) {
		return 0;
	}
	if ( preg_match( '/\b(2\s*nd|second)\b/i', $exam_name ) ) {
		return 1;
	}
	if ( preg_match( '/\b(3\s*rd|third)\b/i', $exam_name ) ) {
		return 2;
	}
	if ( preg_match( '/\b(4\s*th|fourth)\b/i', $exam_name ) ) {
		return 3;
	}
	return null;
}

/**
 * 100% subject total from a stored subject marks array (total field or CA + exam).
 *
 * @param array $fields Subject column data.
 * @return string Numeric string or ''.
 */
function educare_extract_subject_total_percent_from_marks_array( $fields ) {
	if ( ! is_array( $fields ) ) {
		return '';
	}
	if ( function_exists( 'educare_subject_fields_summary' ) ) {
		$summary = educare_subject_fields_summary( $fields );
		if ( ! $summary['has_entry'] ) {
			foreach ( array( 'total', 'Total', 'marks' ) as $tk ) {
				if ( isset( $fields[ $tk ] ) && educare_mark_has_entry( $fields[ $tk ] ) ) {
					return educare_is_absent_mark( $fields[ $tk ] ) ? '0' : (string) educare_mark_to_float( $fields[ $tk ] );
				}
			}
			return '';
		}
		return (string) round( $summary['total'], 2 );
	}
	foreach ( array( 'total', 'Total', 'marks' ) as $tk ) {
		if ( isset( $fields[ $tk ] ) && $fields[ $tk ] !== '' && is_numeric( $fields[ $tk ] ) ) {
			return (string) $fields[ $tk ];
		}
	}

	$has_mark = false;
	$ca       = 0.0;
	$has_ca   = false;
	foreach ( array( 'term1', 'term2', 'term3', 'term4' ) as $tk ) {
		if ( isset( $fields[ $tk ] ) && $fields[ $tk ] !== '' && $fields[ $tk ] !== null && is_numeric( $fields[ $tk ] ) ) {
			$ca      += (float) $fields[ $tk ];
			$has_ca   = true;
			$has_mark = true;
		}
	}
	if ( ! $has_ca && isset( $fields['ca_total'] ) && $fields['ca_total'] !== '' && $fields['ca_total'] !== null && is_numeric( $fields['ca_total'] ) ) {
		$ca       = (float) $fields['ca_total'];
		$has_mark = true;
	}

	$exam = 0.0;
	if ( isset( $fields['exam'] ) && $fields['exam'] !== '' && $fields['exam'] !== null && is_numeric( $fields['exam'] ) ) {
		$exam     = (float) $fields['exam'];
		$has_mark = true;
	}
	if ( ! $has_mark ) {
		return '';
	}
	return (string) round( $ca + $exam, 2 );
}

/**
 * Find score for a form subject key inside a Subject JSON map from another result row.
 *
 * @param string               $post_subject Subject key as used in the form.
 * @param array<string,array> $subjects_map  Decoded Subject column.
 * @return string
 */
function educare_results_lookup_subject_score( $post_subject, $subjects_map ) {
	if ( ! is_array( $subjects_map ) ) {
		return '';
	}
	if ( isset( $subjects_map[ $post_subject ] ) ) {
		return educare_extract_subject_total_percent_from_marks_array( $subjects_map[ $post_subject ] );
	}
	if ( function_exists( 'educare_subject_keys_match' ) ) {
		foreach ( $subjects_map as $db_key => $fields ) {
			if ( educare_subject_keys_match( $db_key, $post_subject ) ) {
				return educare_extract_subject_total_percent_from_marks_array( $fields );
			}
		}
	}
	return '';
}

/**
 * Alternate Regi_No values for the same pupil when admission numbers changed mid-session.
 * Matches by exact Name within the same Year (and Class when provided).
 *
 * @param string $regi_no Current registration number.
 * @param string $name    Pupil name (required for fallback).
 * @param string $class   Class filter (optional).
 * @param string $year    Session / Year.
 * @return string[] Unique Regi_No list (current first).
 */
function educare_results_resolve_alternate_regi_nos( $regi_no, $name, $class, $year ) {
	$regi_no = trim( (string) $regi_no );
	$name    = trim( (string) $name );
	$class   = trim( (string) $class );
	$year    = trim( (string) $year );
	$list    = array();
	if ( $regi_no !== '' ) {
		$list[] = $regi_no;
	}
	if ( $name === '' || $year === '' ) {
		return array_values( array_unique( $list ) );
	}

	global $wpdb;
	$table = $wpdb->prefix . 'educare_results';
	$year_tries = educare_academic_year_search_variants( $year );
	if ( empty( $year_tries ) ) {
		$year_tries = array( $year );
	}

	foreach ( $year_tries as $ytry ) {
		if ( $class !== '' ) {
			$rows = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT DISTINCT Regi_No FROM {$table} WHERE Year=%s AND Name=%s AND Class=%s AND Regi_No IS NOT NULL AND Regi_No<>''",
					$ytry,
					$name,
					$class
				)
			);
		} else {
			$rows = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT DISTINCT Regi_No FROM {$table} WHERE Year=%s AND Name=%s AND Regi_No IS NOT NULL AND Regi_No<>''",
					$ytry,
					$name
				)
			);
		}
		if ( $rows ) {
			foreach ( $rows as $alt ) {
				$alt = trim( (string) $alt );
				if ( $alt !== '' ) {
					$list[] = $alt;
				}
			}
		}
	}

	return array_values( array_unique( $list ) );
}

/**
 * Load decoded Subject map for a student row (publish first, else latest any status).
 *
 * @param string $class
 * @param string $year   Session / Year.
 * @param string $exam
 * @param string $roll_no
 * @param string $regi_no
 * @param string $group
 * @param string $name   Optional pupil name for Regi_No-change fallback.
 * @return array<string,array>
 */
function educare_results_fetch_subjects_for_student_exam( $class, $year, $exam, $roll_no, $regi_no, $group = '', $name = '' ) {
	global $wpdb;
	$table = $wpdb->prefix . 'educare_results';
	$class   = trim( (string) $class );
	$year    = trim( (string) $year );
	$exam    = trim( (string) $exam );
	$roll_no = trim( (string) $roll_no );
	$regi_no = trim( (string) $regi_no );
	$name    = trim( (string) $name );
	if ( $year === '' || $exam === '' || ( $regi_no === '' && $name === '' ) ) {
		return array();
	}

	$year_tries = educare_academic_year_search_variants( $year );
	if ( empty( $year_tries ) ) {
		$year_tries = array( $year );
	}

	// Prefer exact Class, then retry without Class (section rename / transfer within session).
	$class_tries = array();
	if ( $class !== '' ) {
		$class_tries[] = $class;
	}
	$class_tries[] = '';

	$group_tries = array( $group );
	if ( $group !== '' && $group !== null ) {
		$group_tries[] = '';
	}

	// Prefer Roll_No + Regi_No, then Regi_No alone (many older result rows have empty Roll_No).
	$roll_tries = array();
	if ( $roll_no !== '' ) {
		$roll_tries[] = $roll_no;
	}
	$roll_tries[] = '';

	$regi_tries = educare_results_resolve_alternate_regi_nos( $regi_no, $name, $class, $year );
	if ( empty( $regi_tries ) && $regi_no !== '' ) {
		$regi_tries = array( $regi_no );
	}

	foreach ( $regi_tries as $regi_try ) {
		foreach ( $class_tries as $ctry ) {
			foreach ( $year_tries as $ytry ) {
				foreach ( $group_tries as $gtry ) {
					foreach ( $roll_tries as $rtry ) {
						$g_sql   = '';
						$g_param = array();
						if ( $gtry !== '' && $gtry !== null ) {
							$g_sql     = ' AND `Group`=%s';
							$g_param[] = $gtry;
						}
						$c_sql   = '';
						$c_param = array();
						if ( $ctry !== '' ) {
							$c_sql     = ' AND Class=%s';
							$c_param[] = $ctry;
						}

						foreach ( array( 'exact', 'lower' ) as $mode ) {
							foreach ( array( " AND Status='publish'", '' ) as $status_sql ) {
								if ( $rtry !== '' ) {
									if ( $mode === 'exact' ) {
										$sql    = "SELECT Subject FROM {$table} WHERE Year=%s AND Exam=%s AND Roll_No=%s AND Regi_No=%s{$c_sql}{$g_sql}{$status_sql} ORDER BY id DESC LIMIT 1";
										$params = array_merge( array( $ytry, $exam, $rtry, $regi_try ), $c_param, $g_param );
									} else {
										$sql    = "SELECT Subject FROM {$table} WHERE Year=%s AND LOWER(TRIM(`Exam`))=LOWER(TRIM(%s)) AND Roll_No=%s AND Regi_No=%s{$c_sql}{$g_sql}{$status_sql} ORDER BY id DESC LIMIT 1";
										$params = array_merge( array( $ytry, $exam, $rtry, $regi_try ), $c_param, $g_param );
									}
								} elseif ( $mode === 'exact' ) {
									$sql    = "SELECT Subject FROM {$table} WHERE Year=%s AND Exam=%s AND Regi_No=%s{$c_sql}{$g_sql}{$status_sql} ORDER BY id DESC LIMIT 1";
									$params = array_merge( array( $ytry, $exam, $regi_try ), $c_param, $g_param );
								} else {
									$sql    = "SELECT Subject FROM {$table} WHERE Year=%s AND LOWER(TRIM(`Exam`))=LOWER(TRIM(%s)) AND Regi_No=%s{$c_sql}{$g_sql}{$status_sql} ORDER BY id DESC LIMIT 1";
									$params = array_merge( array( $ytry, $exam, $regi_try ), $c_param, $g_param );
								}
								$row = $wpdb->get_row( $wpdb->prepare( $sql, $params ) );
								if ( $row && ! empty( $row->Subject ) ) {
									$dec = json_decode( $row->Subject, true );
									if ( is_array( $dec ) ) {
										return $dec;
									}
								}
							}
						}
					}
				}
			}
		}
	}

	// Last resort: same Name + Year + Exam (handles Regi_No changes when alternate list was empty).
	if ( $name !== '' ) {
		foreach ( $class_tries as $ctry ) {
			foreach ( $year_tries as $ytry ) {
				$c_sql   = '';
				$c_param = array();
				if ( $ctry !== '' ) {
					$c_sql     = ' AND Class=%s';
					$c_param[] = $ctry;
				}
				foreach ( array( " AND Status='publish'", '' ) as $status_sql ) {
					$sql    = "SELECT Subject FROM {$table} WHERE Year=%s AND Exam=%s AND Name=%s{$c_sql}{$status_sql} ORDER BY id DESC LIMIT 1";
					$params = array_merge( array( $ytry, $exam, $name ), $c_param );
					$row    = $wpdb->get_row( $wpdb->prepare( $sql, $params ) );
					if ( $row && ! empty( $row->Subject ) ) {
						$dec = json_decode( $row->Subject, true );
						if ( is_array( $dec ) ) {
							return $dec;
						}
					}
					$sql    = "SELECT Subject FROM {$table} WHERE Year=%s AND LOWER(TRIM(`Exam`))=LOWER(TRIM(%s)) AND Name=%s{$c_sql}{$status_sql} ORDER BY id DESC LIMIT 1";
					$params = array_merge( array( $ytry, $exam, $name ), $c_param );
					$row    = $wpdb->get_row( $wpdb->prepare( $sql, $params ) );
					if ( $row && ! empty( $row->Subject ) ) {
						$dec = json_decode( $row->Subject, true );
						if ( is_array( $dec ) ) {
							return $dec;
						}
					}
				}
			}
		}
	}

	return array();
}

/**
 * When exact exam label fails, find Subject JSON for the Nth exam in settings order (0 = first term).
 *
 * @param string   $class
 * @param string   $year
 * @param string   $roll_no
 * @param string   $regi_no
 * @param string   $group
 * @param int      $slot_index 0 = first exam in list, 1 = second, …
 * @param string   $name Optional pupil name for Regi_No-change fallback.
 * @return array<string,array>
 */
function educare_results_fetch_subjects_by_exam_slot_index( $class, $year, $roll_no, $regi_no, $group, $slot_index, $name = '' ) {
	$exam_list = educare_get_ordered_exam_list();
	if ( ! isset( $exam_list[ $slot_index ] ) ) {
		return array();
	}
	$label = $exam_list[ $slot_index ];
	$map   = educare_results_fetch_subjects_for_student_exam( $class, $year, $label, $roll_no, $regi_no, $group, $name );
	if ( ! empty( $map ) ) {
		return $map;
	}

	global $wpdb;
	$table = $wpdb->prefix . 'educare_results';
	$class   = trim( (string) $class );
	$year    = trim( (string) $year );
	$roll_no = trim( (string) $roll_no );
	$regi_no = trim( (string) $regi_no );
	$name    = trim( (string) $name );
	if ( $year === '' || ( $regi_no === '' && $name === '' ) ) {
		return array();
	}

	$year_tries = educare_academic_year_search_variants( $year );
	if ( empty( $year_tries ) ) {
		$year_tries = array( $year );
	}

	$class_tries = array();
	if ( $class !== '' ) {
		$class_tries[] = $class;
	}
	$class_tries[] = '';

	$group_tries = array( $group );
	if ( $group !== '' && $group !== null ) {
		$group_tries[] = '';
	}

	$roll_tries = array();
	if ( $roll_no !== '' ) {
		$roll_tries[] = $roll_no;
	}
	$roll_tries[] = '';

	$regi_tries = educare_results_resolve_alternate_regi_nos( $regi_no, $name, $class, $year );
	if ( empty( $regi_tries ) && $regi_no !== '' ) {
		$regi_tries = array( $regi_no );
	}

	$pick_from_rows = static function ( $rows, $exam_list, $slot_index ) {
		if ( ! $rows ) {
			return array();
		}
		$best_pub = null;
		$best_any = null;
		foreach ( $rows as $r ) {
			$idx = educare_match_exam_index( $r->Exam, $exam_list );
			if ( $idx !== (int) $slot_index ) {
				continue;
			}
			if ( $r->Status === 'publish' ) {
				$best_pub = $r;
				break;
			}
			if ( ! $best_any ) {
				$best_any = $r;
			}
		}
		$pick = $best_pub ? $best_pub : $best_any;
		if ( $pick && ! empty( $pick->Subject ) ) {
			$dec = json_decode( $pick->Subject, true );
			if ( is_array( $dec ) ) {
				return $dec;
			}
		}
		return array();
	};

	foreach ( $regi_tries as $regi_try ) {
		foreach ( $class_tries as $ctry ) {
			foreach ( $year_tries as $ytry ) {
				foreach ( $group_tries as $gtry ) {
					foreach ( $roll_tries as $rtry ) {
						if ( $rtry !== '' ) {
							$sql    = "SELECT Subject, Exam, Status, id FROM {$table} WHERE Year=%s AND Roll_No=%s AND Regi_No=%s";
							$params = array( $ytry, $rtry, $regi_try );
						} else {
							$sql    = "SELECT Subject, Exam, Status, id FROM {$table} WHERE Year=%s AND Regi_No=%s";
							$params = array( $ytry, $regi_try );
						}
						if ( $ctry !== '' ) {
							$sql     .= ' AND Class=%s';
							$params[] = $ctry;
						}
						if ( $gtry !== '' && $gtry !== null ) {
							$sql     .= ' AND `Group`=%s';
							$params[] = $gtry;
						}
						$sql .= ' ORDER BY id DESC';
						$found = $pick_from_rows( $wpdb->get_results( $wpdb->prepare( $sql, $params ) ), $exam_list, $slot_index );
						if ( ! empty( $found ) ) {
							return $found;
						}
					}
				}
			}
		}
	}

	// Name-only slot match when Regi_No changed and alternate Regi list missed the row.
	if ( $name !== '' ) {
		foreach ( $class_tries as $ctry ) {
			foreach ( $year_tries as $ytry ) {
				$sql    = "SELECT Subject, Exam, Status, id FROM {$table} WHERE Year=%s AND Name=%s";
				$params = array( $ytry, $name );
				if ( $ctry !== '' ) {
					$sql     .= ' AND Class=%s';
					$params[] = $ctry;
				}
				$sql .= ' ORDER BY id DESC';
				$found = $pick_from_rows( $wpdb->get_results( $wpdb->prepare( $sql, $params ) ), $exam_list, $slot_index );
				if ( ! empty( $found ) ) {
					return $found;
				}
			}
		}
	}

	return array();
}

/**
 * Whether a results-card field key is a previous-term total column.
 *
 * @param string $key
 * @return bool
 */
function educare_is_previous_term_column_key( $key ) {
	return in_array( (string) $key, array( 'First_Term_100', 'Second_Term_100' ), true );
}

/**
 * Settings → Results System → Lock Previous-Term Fields.
 * Defaults to locked when the setting has not been saved yet (safer against accidental edits).
 *
 * @return bool
 */
function educare_previous_term_fields_locked() {
	if ( ! function_exists( 'educare_check_status' ) ) {
		return true;
	}
	$status = educare_check_status( 'lock_previous_term_fields' );
	if ( $status === false || $status === null || $status === '' ) {
		return true;
	}
	return $status === 'checked';
}

/**
 * Fill First_Term_100 / Second_Term_100 on a subject map from earlier exams in the same Year.
 *
 * @param array<string,array> $subjects_map Subject JSON map (by reference).
 * @param string              $class
 * @param string              $year
 * @param string              $current_exam
 * @param string              $group
 * @param string              $roll_no
 * @param string              $regi_no
 * @param bool|null           $force When true, overwrite existing values. Null = follow lock setting.
 * @param string              $name  Optional pupil name for Regi_No-change fallback.
 * @return void
 */
function educare_enrich_subject_map_with_prior_term_scores( &$subjects_map, $class, $year, $current_exam, $group, $roll_no, $regi_no, $force = null, $name = '' ) {
	if ( ! is_array( $subjects_map ) ) {
		return;
	}
	$class        = trim( (string) $class );
	$year         = trim( (string) $year );
	$current_exam = trim( (string) $current_exam );
	$roll_no      = trim( (string) $roll_no );
	$regi_no      = trim( (string) $regi_no );
	$name         = trim( (string) $name );
	if ( $year === '' || $current_exam === '' || ( $regi_no === '' && $name === '' ) ) {
		return;
	}
	$roll_no = educare_results_resolve_roll_no_for_results_lookup( $roll_no, $regi_no, $class );

	$exam_list = educare_get_ordered_exam_list();
	if ( count( $exam_list ) < 1 ) {
		return;
	}

	$cur_idx     = educare_match_exam_index( $current_exam, $exam_list );
	$second_exam = isset( $exam_list[1] ) ? $exam_list[1] : '';

	$need_first  = ( $cur_idx === null || $cur_idx >= 1 );
	$need_second = ( $cur_idx === null || $cur_idx >= 2 );

	$map_first  = $need_first ? educare_results_fetch_subjects_by_exam_slot_index( $class, $year, $roll_no, $regi_no, $group, 0, $name ) : array();
	$map_second = ( $need_second && $second_exam !== '' ) ? educare_results_fetch_subjects_by_exam_slot_index( $class, $year, $roll_no, $regi_no, $group, 1, $name ) : array();

	if ( $force === null ) {
		$force = educare_previous_term_fields_locked();
	}

	foreach ( $subjects_map as $sub_name => &$bucket ) {
		if ( $sub_name === 'all' ) {
			continue;
		}
		if ( is_object( $bucket ) ) {
			$bucket = (array) $bucket;
			$subjects_map[ $sub_name ] = $bucket;
		}
		if ( ! is_array( $bucket ) ) {
			continue;
		}
		if ( $need_first && ! empty( $map_first ) ) {
			$v = educare_results_lookup_subject_score( $sub_name, $map_first );
			if ( $v !== '' ) {
				$cur = isset( $bucket['First_Term_100'] ) ? $bucket['First_Term_100'] : null;
				if ( $force || $cur === '' || $cur === null || ! isset( $bucket['First_Term_100'] ) ) {
					$bucket['First_Term_100'] = $v;
				}
			}
		}
		if ( $need_second && ! empty( $map_second ) ) {
			$v2 = educare_results_lookup_subject_score( $sub_name, $map_second );
			if ( $v2 !== '' ) {
				$cur2 = isset( $bucket['Second_Term_100'] ) ? $bucket['Second_Term_100'] : null;
				if ( $force || $cur2 === '' || $cur2 === null || ! isset( $bucket['Second_Term_100'] ) ) {
					$bucket['Second_Term_100'] = $v2;
				}
			}
		}
	}
	unset( $bucket );
}

/**
 * Fill First_Term_100 / Second_Term_100 from earlier exams in the same Year (session), same student.
 * Only sets empty fields so manual values are kept, unless previous-term fields are locked (or $force).
 *
 * @param string     $post_key    'Subject' or 'marks'.
 * @param int|string $unique      0 for Subject[0], or student id for marks.
 * @param string     $class
 * @param string     $year
 * @param string     $current_exam
 * @param string     $group
 * @param string     $roll_no
 * @param string     $regi_no
 * @param bool|null  $force
 * @param string     $name
 */
function educare_enrich_marks_post_with_prior_term_scores( $post_key, $unique, $class, $year, $current_exam, $group, $roll_no, $regi_no, $force = null, $name = '' ) {
	$class        = trim( (string) $class );
	$year         = trim( (string) $year );
	$current_exam = trim( (string) $current_exam );
	$roll_no      = trim( (string) $roll_no );
	$regi_no      = trim( (string) $regi_no );
	$name         = trim( (string) $name );
	if ( $year === '' || $current_exam === '' || ( $regi_no === '' && $name === '' ) ) {
		return;
	}
	if ( ! isset( $_POST[ $post_key ] ) || ! isset( $_POST[ $post_key ][ $unique ] ) || ! is_array( $_POST[ $post_key ][ $unique ] ) ) {
		return;
	}
	if ( $name === '' && isset( $_POST['default']['Name'] ) ) {
		$name = sanitize_text_field( (string) $_POST['default']['Name'] );
	}
	educare_enrich_subject_map_with_prior_term_scores(
		$_POST[ $post_key ][ $unique ],
		$class,
		$year,
		$current_exam,
		$group,
		$roll_no,
		$regi_no,
		$force,
		$name
	);
}

/**
 * Apply prior-term enrichment to $_POST['Subject'][0] using $_POST['default'] identity fields.
 * Used before saving results so empty previous-term columns are persisted.
 *
 * @return void
 */
function educare_results_apply_prior_term_enrichment_before_save() {
	if ( ! isset( $_POST['Subject'][0] ) || ! is_array( $_POST['Subject'][0] ) || ! isset( $_POST['default'] ) || ! is_array( $_POST['default'] ) ) {
		return;
	}
	$d     = $_POST['default'];
	$class = isset( $d['Class'] ) ? sanitize_text_field( (string) $d['Class'] ) : '';
	$year  = isset( $d['Year'] ) ? sanitize_text_field( (string) $d['Year'] ) : '';
	$exam  = isset( $d['Exam'] ) ? sanitize_text_field( (string) $d['Exam'] ) : '';
	$group = isset( $d['Group'] ) ? sanitize_text_field( (string) $d['Group'] ) : '';
	$roll  = isset( $d['Roll_No'] ) ? sanitize_text_field( (string) $d['Roll_No'] ) : '';
	$regi  = isset( $d['Regi_No'] ) ? sanitize_text_field( (string) $d['Regi_No'] ) : '';
	$name  = isset( $d['Name'] ) ? sanitize_text_field( (string) $d['Name'] ) : '';
	if ( $year === '' || $exam === '' || ( $regi === '' && $name === '' ) ) {
		return;
	}
	$force = educare_previous_term_fields_locked();
	educare_enrich_marks_post_with_prior_term_scores( 'Subject', 0, $class, $year, $exam, $group, $roll, $regi, $force, $name );
}


/** 
 * Get students
 * Get student by specific class, year, subject
 * 
 * @since 1.4.0
 * @last-update 1.4.0
 * 
 * @param string $Class 		for spicific class students
 * @param string|int $Year	for specific year students
 * @return mixed
 */
function educare_get_students_list($Class = null, $Year = null) {
	global $wpdb;
	$educare_students = $wpdb->prefix."educare_students";
	$educare_marks = $wpdb->prefix."educare_marks";

	if (isset($_POST['students_list'])) {
		// Requred fields to add marks
		$requred_fields = array (
			'Class',
			'Exam',
			'Year'
		);

		// Others fields to related with marks, for sort, search, group or subject wise student.
		$default_fields = array (
			'Group',
			'Subject',
			'order_by',
			'order'
		);

		// Merge all in one
		$default_fields = array_merge($requred_fields, $default_fields);
		$default_fields = educare_combine_fields($default_fields, '', $_POST, true);
		$requred_fields = educare_combine_fields($requred_fields, '', $default_fields, true);

		foreach ($default_fields as $fields => $field_value) {
			$$fields = sanitize_text_field($field_value);
		}

		// Check requred fields valid || filled or not
		if (educare_is_empty($requred_fields)) {
			echo educare_is_empty($requred_fields);
		} else {
			$search_students = $default_fields;
			// remove group if Empty || All Group
			if (!$Group) {
				unset($search_students['Group']);
			}

			// Also remove Subject and Exam
			unset($search_students['Subject'], $search_students['Exam']);

			$search_marks = $search_students;
			unset($search_marks['Group']);
			$search_marks = educare_dynamic_sql($search_marks, 'marks');
			$search_students = educare_dynamic_sql($search_students, 'students');
			$search_students = $wpdb->get_results("SELECT * FROM $educare_students $search_students");

			if (count($search_students) > 0) {
				$terms = educare_get_template_data('fields');
				$marks = $wpdb->get_results("SELECT * FROM $educare_marks $search_marks");
				$marks_data = array();

				if(count($marks) > 0) {
					foreach($marks as $print) {
						$marks_data = $print->Marks;
						$marks_data = json_decode($marks_data, true);
					}
				}

				if ( ! is_array( $marks_data ) ) {
					$marks_data = array();
				}

				if ( isset( $_POST['sync_marks_from_results'] ) && isset( $_POST['sync_marks_from_results_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sync_marks_from_results_nonce'] ) ), 'sync_marks_from_results' ) ) {
					educare_check_access( 'mark_sheet' );
					$school_for_sync = isset( $School ) ? $School : '';
					$persisted = educare_sync_marks_from_results_and_persist(
						$marks_data,
						$search_students,
						$Class,
						$Exam,
						$Year,
						$Subject,
						$Group,
						$school_for_sync
					);
					if ( $persisted ) {
						echo educare_show_msg( __( 'Marks have been synced from the results table and saved to the marks sheet (results → marks).', 'educare' ), true );
					} else {
						echo educare_show_msg( __( 'Marks were loaded from the results table, but saving to the marks sheet failed. Please try Save marks.', 'educare' ), false );
					}
				}
				
				?>
				<form method='post' action="">
					<div class="educare_print">
						<?php
						$sync_marks_nonce = wp_create_nonce( 'sync_marks_from_results' );
						echo '
						<input type="hidden" name="students_list" value="students_list">
						<input type="hidden" name="sync_marks_from_results_nonce" value="'.esc_attr( $sync_marks_nonce ).'">
						<input type="hidden" name="Subject" value="'.esc_attr( $Subject ).'">
						<input type="hidden" name="Class" value="'.esc_attr( $Class ).'">
						<input type="hidden" name="Group" value="'.esc_attr( $Group ).'">
						<input type="hidden" name="Exam" value="'.esc_attr( $Exam ).'">
						<input type="hidden" name="Year" value="'.esc_attr( $Year ).'">
						';

						echo "<div class='notice notice-success is-dismissible'><p>
							<b>".esc_html__('Class', 'educare').":</b> ".esc_html__($Class, 'educare')."<br>
							<b>".esc_html__('Group', 'educare')."Group:</b> ".esc_html__($Group, 'educare')."<br>
							<b>".esc_html__('Exam', 'educare')."Exam:</b> ".esc_html__($Exam, 'educare')."<br>
							<b>".esc_html__('Subject', 'educare')."Subject:</b> ".esc_html__($Subject, 'educare')."<br>
							<b>".esc_html__('Year', 'educare').":</b> ".esc_html__($Year, 'educare')."<br>
							<b>".esc_html__('Total Students', 'educare').":</b> ".esc_html(count($search_students))."
						</p><button class='notice-dismiss'></button></div>";

						echo '<input type="text" name="search" value="" placeholder="'._e('Type here for search', 'educare').'" width="100%">';

						if ($Subject) {
							?>
							<div class="table_container">
								<table class="grade_sheet list">
									<thead>
										<tr>
											<th><?php _e('No.', 'educare')?></th>
											<th><?php _e('Photos', 'educare')?></th>
											<th><?php _e('Name', 'educare')?></th>
											<th><?php _e('Roll No', 'educare')?></th>
											<th><?php _e('Regi No', 'educare')?></th>
											<?php
											foreach ($terms as $term => $termInfo) {
												$title = $subtitle = '';

												if (key_exists('title', $termInfo)) {
													$title = $termInfo['title'];
												}
												
												if (key_exists('subtitle', $termInfo)) {
													$subtitle = $termInfo['subtitle'];
													if ($subtitle) {
														$subtitle = '<br><small>('.esc_html($subtitle).')</small>';
													}
												}
												
												echo '<th>'. esc_html($title) . $subtitle.'</th>';
											}
											?>

											<th class="optional_sub">
												<div class="action_menu"><i class="dashicons action_button dashicons-info"></i> <menu class="action_link msg"><b><?php _e('Optional Subject</b><hr>If this student or your results system has an optional subject, then mark this. otherwise ignore it.', 'educare')?></menu></div>
											</th>
										</tr>
									</thead>
								<?php
						}

						$serialNo = 1;
						$sub_in = 0;

						// Student data
						foreach($search_students as $student) {
							$id = $student->id;
							$name = $student->Name;
							$roll_no = $student->Roll_No;
							$regi_no = $student->Regi_No;
							$details = json_decode($student->Details);
							$others = json_decode($student->Others);
							$sub = json_decode($student->Subject);

							if ($Subject) {
								if ($sub) {
									if (property_exists($sub, $Subject)) {
										$sub_in++;
										if ( ! isset( $marks_data[ $id ] ) || ! is_array( $marks_data[ $id ] ) ) {
											$marks_data[ $id ] = array();
										}
										if ( ! isset( $marks_data[ $id ][ $Subject ] ) || ! is_array( $marks_data[ $id ][ $Subject ] ) ) {
											$marks_data[ $id ][ $Subject ] = array();
										}
										$_POST['marks'][ $id ] = $marks_data[ $id ];
										if ( function_exists( 'educare_enrich_marks_post_with_prior_term_scores' ) ) {
											educare_enrich_marks_post_with_prior_term_scores( 'marks', $id, $Class, $Year, $Exam, $Group, $roll_no, $regi_no );
										}
										$marks_data[ $id ] = $_POST['marks'][ $id ];
										echo '
										<tr>
											<td>'.esc_html( $serialNo++ ).'</td>
											<td><img src="'.esc_url(educare_get_attachment($others->Photos)).'" class="user-img" alt="IMG"/></td>
											<td>'.esc_html( $name ).'</td>
											<td>'.esc_html( $roll_no ).'</td>
											<td>'.esc_html( $regi_no ).'</td>
											';

											foreach ($terms as $term => $termInfo) {
												$value = '';
												if (isset($marks_data[$id][$Subject][$term])) {
													$value = $marks_data[$id][$Subject][$term];
												}

												echo '<td>';

												// Select field
												if ($termInfo['type'] == 'select') {
													echo '<select name="marks['.esc_attr($term).'][]">';
													foreach ($termInfo['value'] as $val) {
														echo '<option value="'.esc_attr($val).'">' . esc_html($val) . '</option>';
													}
													echo '</select>';
												} else {
													// Input field — allow ABS for absent papers when type is number
													$input_meta = function_exists( 'educare_mark_input_type_attrs' )
														? educare_mark_input_type_attrs( $termInfo['type'] )
														: array( 'type' => $termInfo['type'], 'attrs' => '' );
													$display_value = function_exists( 'educare_normalize_mark_value' )
														? educare_normalize_mark_value( $value )
														: $value;
													if ( $display_value === '' && $value !== '' && $value !== null ) {
														$display_value = $value;
													}
													$max_attr = function_exists( 'educare_mark_field_max_attrs' )
														? educare_mark_field_max_attrs( $termInfo )
														: '';
													echo '<input type="' . esc_attr( $input_meta['type'] ) . '" name="marks['.esc_attr($id).']['.esc_attr($Subject).']['.esc_attr($term).']" value="'.esc_attr($display_value).'"' . $input_meta['attrs'] . $max_attr . '>';
												}

												echo '</td>';
						
											}

											$value = '';
											if (isset($marks_data[$id][$Subject]['optional'])) {
												$value = $marks_data[$id][$Subject]['optional'];
											}

											echo '<td>
											<input type="hidden" name="marks['.esc_attr($id).']['.esc_attr($Subject).'][optional]">
											<input type="checkbox" value="yes" name="marks['.esc_attr($id).']['.esc_attr($Subject).'][optional]" '.checked($value, 'yes', false).'>
											</td>';
										echo '</tr>';
									}
								}

							} else {
								?>
								<div class="educare-marks">
									<div class="table_container">
										<table class="grade_sheet list view_results">
											<thead>
												<tr>
													<th><?php _e('No.', 'educare')?></th>
													<th><?php _e('Photos', 'educare')?></th>
													<th><?php _e('Name', 'educare')?></th>
													<th><?php _e('Roll No', 'educare')?></th>
													<th><?php _e('Regi No', 'educare')?></th>
													<th><?php _e('Group', 'educare')?></th>
												</tr>
											</thead>

											<tbody>
												<tr>
													<?php
													echo'
													<td class="student-no">'.esc_html( $serialNo++ ).'</td>
													<td><img src="'.esc_url(educare_get_attachment($others->Photos)).'" class="user-img" alt="IMG"/></td>
													<td>'.esc_html( $name ).'</td>
													<td>'.esc_html( $roll_no ).'</td>
													<td>'.esc_html( $regi_no ).'</td>
													<td>'.esc_html( $group ).'</td>
													';
													?>
												</tr>
											</tbody>
										</table>
									</div>
									<?php

									if ( key_exists( $id, $marks_data ) ) {
										$_POST['marks'][ $id ] = $marks_data[ $id ];
									} elseif ( $sub ) {
										$_POST['marks'][ $id ] = json_decode( json_encode( $sub ), true );
									} else {
										$_POST['marks'][ $id ] = array();
									}
									if ( function_exists( 'educare_enrich_marks_post_with_prior_term_scores' ) && $roll_no !== '' && $regi_no !== '' ) {
										educare_enrich_marks_post_with_prior_term_scores( 'marks', $id, $Class, $Year, $Exam, $Group, $roll_no, $regi_no );
									}
									$marks_data[ $id ] = $_POST['marks'][ $id ];
									
									// In the above, the $sub is an object. We use get_object_vars() to convert the object into an associative array, and then we apply array_keys() to retrieve the keys from the array. The resulting keys are stored in the $student_sub
									$student_sub = array_keys(get_object_vars($sub));
									// echo '<pre>';
									// print_r($student_sub);	
									// echo '</pre>';
									educare_get_marks_fields('results', $student_sub, $id, 'marks');

								echo '</div>';
							}
						}

						if ($Subject) {
							if (empty($sub_in)) {
								echo '<tr><td colspan="100">Sorry, no student found in this subject <b>('.esc_html( $Subject++ ).')</b></td></tr>';
							} else {
								echo "<div class='notice notice-success is-dismissible'><p># Total ".esc_html($sub_in)." students found in this subject</p><button class='notice-dismiss'></button></div>";
							}

							echo '</table>
							</div>';
						}
						?>
					</div>
					
					<div class="button-container">
						<input type="submit" name="sync_marks_from_results" class="educare_button" value="<?php echo esc_attr__( 'Sync marks from results table', 'educare' ); ?>">
						<input type="submit" name="add_marks" class="educare_button" value="Save Marks">
						<?php 
						// Show publish button for administrators, educare_admin, educare_class_admin, educare_teachers (if enabled), and educare_examadmin
						if (current_user_can('manage_options') || 
							current_user_can('educare_admin') || 
							current_user_can('educare_class_admin') || 
							(current_user_can('educare_teachers') && educare_check_status('publish_results_by_teachers') == 'checked') ||
							current_user_can('educare_examadmin')) {
							echo '<input type="submit" name="publish_marks" class="educare_button" value="Publish">';
						}
						?>
						<input type="button" id="print" class="educare_button" value="&#xf02f; Print">
						<div class="action_menu"><i class="dashicons action_button dashicons-info"></i> <menu class="action_link info"><?php _e('<strong>Mark not visible when print?</strong><br> Please, fill up students marks and save. Then, select <b>Students List</b> again and print marksheet (Save then Print).', 'educare')?></menu></div>
					</div>
					
				</form>
				<?php
			} else {
				echo '<div class="notice notice-error is-dismissible"><p> No student found in this class <b>('.esc_html($Class).')</b>. <a href="/wp-admin/admin.php?page=educare-all-students&add-data" target="_blank">click add students</a></p><button class="notice-dismiss"></button></div>';
				
				// Add debugging information
				if (current_user_can('manage_options')) {
					echo '<div class="notice notice-info is-dismissible"><p><strong>Debug Info:</strong> Class: '.esc_html($Class).', Year: '.esc_html($Year).', Group: '.esc_html($Group).', Subject: '.esc_html($Subject).', Exam: '.esc_html($Exam).'</p><button class="notice-dismiss"></button></div>';
				}
			}
		}
	}
}


/** 
 * Get students by id
 * Get student by specific id
 * 
 * @since 1.4.0
 * @last-update 1.4.0
 * 
 * @param int $id	for 	specific students by id
 * @param array $sql		for auto sql
 * @return object|array
 */
function educare_get_students($id, $sql = null) {
	global $wpdb;
	// Table name
	$educare_students = $wpdb->prefix."educare_students";

	if ($sql) {
		$sql = educare_get_sql($sql, 'OR');
	} else {
		$sql = "id='$id'";
	}

	$search = $wpdb->get_results("SELECT * FROM ".$educare_students." WHERE $sql");

	if ($search) {
		return $search;
	}
}



/**
 * Get user data based on ID and role.
 *
 * This function retrieves data for a specific user based on their ID and role.
 * It constructs a database query to fetch the user data from the specified table
 * corresponding to the given role.
 *
 * @param int $id The ID of the user whose data is being retrieved.
 * @param string $roles The role of the user (default: 'students').
 * @return object|null The retrieved user data as an object, or null if not found.
 */
function educare_get_users_data($id, $roles = 'students') {
	$select = array (
		'table' => $roles,     			// SELECT * FROM $select
		'row' => 'id',           		// WHERE $row (need to compare with value)
		'value' => $id,       			// WHERE $row equal to $value ($row='$value')
		'get_results' => 'get_row',
	);

	return educare_get_results($select);
}



/**
 * Display student profiles and details on a dedicated page.
 *
 * This function retrieves and displays detailed information about a student's profile,
 * including their personal details, exam analytics, subject information, and historical
 * class data. The function checks for the presence of a student ID in the request data
 * ($_POST or $_GET) and then fetches and displays the corresponding student data.
 *
 * @since 1.4.0
 * @last-update 1.4.0
 * 
 * @param int|null $id The ID of the student whose profile is being displayed.
 * @return void
 */
function educare_show_student_profiles($id = null) {
	if (isset($_POST['educare_results_by_id'])) {
		$id = sanitize_text_field($_POST['id']);
	} elseif (isset($_GET['profiles'])) {
		$id = sanitize_text_field($_GET['profiles']);
	} else {
		$id = $id;
	}

	if ($id and educare_get_students($id)) {
		$students = educare_get_students($id);
		$Mobile = $DoB = '';
		if ($students) {
			foreach ($students as $students) {
				$Name = $students->Name;
				$Roll_No = $students->Roll_No;
				$Regi_No = $students->Regi_No;
				$Class = $students->Class;
				$Group = $students->Group;
				$Year = $students->Year;
				$Details = $students->Details;

				if ($Details) {
					$Details = json_decode($Details);
				}
				
				$others = json_decode($students->Others);
				$Photos = $others->Photos;
				$Subject = json_decode($students->Subject);
				$Student_ID = $students->Student_ID;

				if (!$Student_ID) {
					$Student_ID = $id;
				}

				if ($Photos == 'URL') {
					$Photos = EDUCARE_STUDENTS_PHOTOS;
				}

				if (property_exists($Details, 'Date_of_Birth')) {
					$DoB = $Details->Date_of_Birth;
				}
				if (property_exists($Details, 'Mobile_No')) {
					$Mobile = $Details->Mobile_No;
				}

				echo '
				<div class="educare-card">
					<div class="card-head">
						<h2><img src="'.esc_url( educare_get_attachment($Photos) ).'">'.esc_html( educare_check_status('institute') ).'</h2>
						<!-- <span>Educare School Management Systems</span> -->
					</div>

					<div class="card-body">
						<div class="photos">
							<img src="'.esc_url( educare_get_attachment($Photos) ).'" alt="'.esc_url( $Name ).'">
						</div>

						<div class="deatails">
							<li><b>'.__('Name', 'educare').'</b> <span>'.esc_html( $Name ).'</span></li>
							<li><b>'.__('Roll No', 'educare').'</b> <span>'.esc_html( $Roll_No ).'</span></li>
							<li><b>'.__('Reg No', 'educare').'</b> <span>'.esc_html( $Regi_No ).'</span></li>
							<li><b>'.__('Class', 'educare').'</b> <span>'.esc_html( $Class ).'</span></li>
							<li><b>'.__('Group', 'educare').'</b> <span>'.esc_html( $Group ).'</span></li>
							<li><b>'.__('Birthday', 'educare').'</b> <span>'.esc_html( $DoB ).'</span></li>
							<li><b>'.__('Mobile', 'educare').'</b> <span>'.esc_html( $Mobile ).'</span></li>
						</div>

						<div class="id">
							<li><b>ID.</b> <span>'.esc_html( $id ).'</span></li>
						</div>

						<div class="sign">
							<small>'.__('Signathure', 'educare').'</small>
						</div>
					</div>
				</div>
				';

				?>

				<div class="educare_tabs">
					<div class="tab_head form_tab">
						<button class="tablink educare_button" data="Alalytics"><?php _e('Alalytics', 'educare')?></button>
						<button class="tablink" data="Details"><?php _e('Details', 'educare')?></button>
						<button class="tablink" data="Subject"><?php _e('Subject', 'educare')?></button>
						<button class="tablink" data="Old-Data"><?php _e('Old Data', 'educare')?></button>
					</div>
					
					<div id="Alalytics" class="section_name" style="display: block;">
						<div class="add_results">
							<div class="content">
								<div class="analytics">
									<h3><?php _e('Analytics', 'educare')?> <div class="action_menu"><i class="dashicons action_button dashicons-info"></i> <menu class="action_link info"><strong>Under Construction</strong><hr> If you need these features, please send your feedback on the Educare plugin forum. If we get 2 requests, this feature will be added in the next update.</menu></div></h3>

									<div class="select add-subject">
										<div>
											<b><?php _e('Last Exam', 'educare')?></b><br>
											<p for="file"><?php _e('Average', 'educare')?>: 82</p>
											<progress id="file" value="82" max="100"> 82% </progress><br>
											<p for="file"><?php _e('Position', 'educare')?>: 10/85</p>
											<progress class="position" id="file" value="10" max="85"> 10% </progress><hr>
										</div><div>
											<b><?php _e('Curent Status', 'educare')?></b><br>
											<p for="file"><?php _e('Average', 'educare')?>: 76</p>
											<progress id="file" value="76" max="100"> 76% </progress><br>
											<p for="file"><?php _e('Position', 'educare')?>: 15/85</p>
											<progress class="position" id="file" value="12" max="85"> 15 </progress><hr>
										</div>
									</div>

									<div class="select add-subject">
										<div>
											<b><?php _e('Exam Details', 'educare')?></b><br>
											<p for="file"><?php _e('Exam participation', 'educare')?>: 3/3</p>
											<progress id="file" value="3" max="3"> 100% </progress>
											<p for="file"><?php _e('Passed', 'educare')?>: 2/3</p>
											<progress id="file" value="2" max="3"> 66% </progress><br>
										</div>
									</div>
								</div>
							</div>
						</div>
					</div>

					<div id="Details" class="section_name" style="display: none;">
						<div class="add_results">
							<div class="content">
								<div class="table_container">
									<table>
										<thead>
											<tr>
												<th colspan="4"><?php _e('Student Info', 'educare')?></th>
											</tr>
										</thead>
										<?php
										$count = 1; // for add specific tags (div/tr/ul) in every 4 foreach loop
										
										if ($Details) {
											foreach ($Details as $key => $value) {
												if ($count%2 == 1) {  
													echo "<tr>";
												}
													
												echo "<td>".esc_html(str_replace('_', ' ', $key))."</td><td>".esc_html($value)."</td>";
												
												if ($count%2 == 0) {
													echo "</tr>";
												}

												$count++;

											}
										} else {
											echo '<tr><td colspan="5">No more data</td></tr>';
										}
										?>
									</table>
								</div>
								<br>
								<ul>
									<li>Class ID: <?php echo esc_html($id)?></li>
									<li>Student ID: <?php echo esc_html($Student_ID)?></li>
								</ul>

							</div>
						</div>
					</div>

					<div id="Subject" class="section_name" style="display: none;">
						<div class="add_results">
							<div class="content">
								<table class="grade_sheet list">
									<thead>
										<tr>
											<th><?php _e('No.', 'educare')?></th>
											<th><?php _e('Subject', 'educare')?></th>
										</tr>
									</thead>
									<tbody>
										<?php 
										$no = 1;

										if ($Subject) {
											foreach ($Subject as $sub_name => $sub_data) {
												$optional_check = '';

												if (property_exists($sub_data, 'optional') && !empty($sub_data->optional)) {
													// Property exists and is not empty
													$optional_check = '✓';
												}

												echo '<tr?><td>'.esc_html($no++).'</td><td>'.esc_html($sub_name).' '.esc_html($optional_check).'</td></tr>';
											}
										} else {
											echo '<tr><td colspan="2">Empty</td></tr>';
										}
										
										?>
									</tbody>
								</table>
							</div>
						</div>
					</div>

					<div id="Old-Data" class="section_name" style="display: none;">
						<div class="add_results">
							<div class="content">
								<table class="grade_sheet list">
									<thead>
										<tr>
											<th><?php _e('No.', 'educare')?></th>
											<th><?php _e('Class', 'educare')?></th>
											<th><?php _e('Roll No', 'educare')?></th>
											<th><?php _e('Regi No', 'educare')?></th>
											<th><?php _e('Year', 'educare')?></th>
										</tr>
									</thead>
									<tbody>
										<?php 
										$no = 1;
										
										if ($Student_ID) {
											$s_id = $Student_ID;
										} else {
											$s_id = $id;
											$Student_ID = $id;
										}

										$sql = array (
											'id' => $s_id,
											'Student_ID' => $Student_ID
										);

										$old_class = educare_get_students($id, $sql);
										
										if ($old_class) {
											foreach ($old_class as $old_data) {
												$old_id = $old_data->id;
												$old_class = $old_data->Class;
												$old_year = $old_data->Year;
												$old_Roll_No = $old_data->Roll_No;
												$old_Regi_No = $old_data->Regi_No;
												$url = admin_url() . 'admin.php?page=educare-all-students&profiles=' . $old_id;
												
												if ($old_id != $id) {
													$old_class = '<a href="'.esc_url($url).'">'.esc_html($old_class).'</a>';
												}

												echo '<tr?><td>'.esc_html($no++).'</td><td>'.wp_kses_post($old_class).'</td><td class="center">'.esc_html($old_Roll_No).'</td><td class="center">'.esc_html($old_Regi_No).'</td><td class="center">'.esc_html($old_year).'</td></tr>';
											}
										} else {
											echo '<tr><td colspan="5">No more data</td></tr>';
										}
													
										?>
									</tbody>
								</table>
							</div>
						</div>
					</div>
				</div>

				<?php
			}
		}
	} else {
		// save forms data
    echo '<h1>Profiles</h1><div id="msgs" style="text-align:center;">';

		echo '<span style="font-size:100px">&#9785;</span><br>
		<b>Students Not Fount!</b>';

		echo '</div>';
	}
}



/**
 * Save or publish student marks for a specific class, exam, subject, and year.
 *
 * This function handles the process of saving or publishing student marks based on the provided
 * input data. It checks for access permissions, processes and updates marks data, and provides
 * appropriate success/error messages. If the $publish parameter is set to true, the function will
 * publish the marks and update the corresponding results table. If $publish is false, it will only
 * save the marks to the marks table.
 *
 * @since 1.4.0
 * @last-update 1.4.0
 * @param bool|null $publish Whether to publish the marks and update results table (true) or save marks only (false).
 * @return void
 */
function educare_save_marks($publish = null) {
	// check if user access this request
	educare_check_access('mark_sheet');

	global $wpdb;
	// Table name
	$educare_marks = $wpdb->prefix."educare_marks";
	$educare_results = $wpdb->prefix."educare_results";
	$educare_students = $wpdb->prefix."educare_students";

    if (isset($_POST['add_marks']) || isset($_POST['publish_marks']) || isset($_POST['crud_marks'])) {
		// Determine if this is a publish action — check for explicit publish flag or derive from button clicked
		if ($publish === null) {
			$publish = isset($_POST['publish_marks']) ? true : false;
		}
		$Class = sanitize_text_field($_POST['Class']);
		$Exam = sanitize_text_field($_POST['Exam']);
		$Subject = sanitize_text_field($_POST['Subject']);
		$Year = sanitize_text_field($_POST['Year']);
		$Group = isset( $_POST['Group'] ) ? sanitize_text_field( wp_unslash( $_POST['Group'] ) ) : '';
		$School = isset( $_POST['School'] ) ? sanitize_text_field( wp_unslash( $_POST['School'] ) ) : '';
		$result_meta = array();
		$global_days_opened = '';
		if (isset($_POST['result_meta_global']['Days_School_Opened'])) {
			$global_days_opened = sanitize_text_field($_POST['result_meta_global']['Days_School_Opened']);
		}
		if (isset($_POST['result_meta']) && is_array($_POST['result_meta'])) {
			foreach ($_POST['result_meta'] as $student_id => $meta) {
				$student_id = (int) $student_id;
				if ($student_id <= 0 || !is_array($meta)) {
					continue;
				}
				$result_meta[$student_id] = array(
					'Date_of_Birth' => isset($meta['Date_of_Birth']) ? sanitize_text_field($meta['Date_of_Birth']) : '',
					'Days_School_Opened' => isset($meta['Days_School_Opened']) && $meta['Days_School_Opened'] !== '' ? sanitize_text_field($meta['Days_School_Opened']) : $global_days_opened,
					'Days_Present' => isset($meta['Days_Present']) ? sanitize_text_field($meta['Days_Present']) : '',
					'Resumption_Date' => isset($meta['Resumption_Date']) ? sanitize_text_field($meta['Resumption_Date']) : '',
				);
			}
		}
        if (function_exists('educare_debug_log')) {
            educare_debug_log('marks', 'educare_save_marks entry publish=' . ($publish?'1':'0') . ' Class=' . $Class . ' Exam=' . $Exam . ' Year=' . $Year . ' Subject=' . $Subject);
        }

		$details = array();
		$id = '';

		// Prefer context-scoped marks row (Class/Exam/Year/Group/School) when helper exists.
		if ( function_exists( 'educare_get_saved_marks_row_for_context' ) ) {
			$existing_row = educare_get_saved_marks_row_for_context( $Class, $Exam, $Year, $Group, $School );
			$search = $existing_row ? array( $existing_row ) : array();
		} else {
			$search = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT * FROM $educare_marks WHERE Class=%s AND Exam=%s AND Year=%s",
					$Class,
					$Exam,
					$Year
				)
			);
		}
        if (function_exists('educare_debug_log')) {
            educare_debug_log('marks', 'educare_save_marks found existing rows: ' . count($search));
        }

		if(count($search) > 0) {
			foreach($search as $print) {
				$id = $print->id;
				$Class = $print->Class;
				$Exam = $print->Exam;
				$Year = $print->Year;
				
				$details = $print->Marks;
				$details = json_decode($details, TRUE);
				if ( ! is_array( $details ) ) {
					$details = array();
				}
			}
		}

		// Authoritative roster from preview selection and/or form registry.
		$roster_ids = array();
		if ( ! empty( $_POST['selected_student_ids'] ) ) {
			$roster_ids = array_merge(
				$roster_ids,
				array_map(
					'absint',
					array_filter(
						array_map( 'trim', explode( ',', sanitize_text_field( wp_unslash( $_POST['selected_student_ids'] ) ) ) )
					)
				)
			);
		}
		if ( empty( $roster_ids ) && ! empty( $_GET['selected_student_ids'] ) ) {
			$roster_ids = array_map(
				'absint',
				array_filter(
					array_map( 'trim', explode( ',', sanitize_text_field( wp_unslash( $_GET['selected_student_ids'] ) ) ) )
				)
			);
		}
		$form_students = array();
		if ( isset( $_POST['marks_form_students'] ) && is_array( $_POST['marks_form_students'] ) ) {
			$form_students = array_values( array_unique( array_filter( array_map( 'absint', $_POST['marks_form_students'] ) ) ) );
		}
		if ( empty( $roster_ids ) && ! empty( $form_students ) ) {
			$roster_ids = $form_students;
		}
		$roster_ids = array_values( array_unique( array_filter( array_map( 'intval', $roster_ids ) ) ) );

		// When a roster is provided (preview checked list / form registry), replace Marks
		// membership so unchecked students are removed from the saved JSON.
		if ( ! empty( $roster_ids ) ) {
			$allowed = array_fill_keys( $roster_ids, true );
			$pruned  = array();
			foreach ( $details as $sid => $subject_marks ) {
				$sid_int = (int) $sid;
				if ( isset( $allowed[ $sid_int ] ) ) {
					$pruned[ $sid_int ] = $subject_marks;
				}
			}
			$details = $pruned;
		}
		
		// $students = array();
        if (!isset($_POST['marks']) || !is_array($_POST['marks'])) {
            echo educare_show_msg('No marks were submitted. Please enter marks before saving.', false);
            if (function_exists('educare_debug_log')) { educare_debug_log('marks', 'No marks in POST'); }
            return;
        }

		if ( function_exists( 'educare_collect_marks_grid_max_violations' ) ) {
			$mark_max_errors = educare_collect_marks_grid_max_violations( $_POST['marks'] );
			if ( ! empty( $mark_max_errors ) ) {
				echo educare_show_msg( educare_mark_max_violation_message( $mark_max_errors ), false );
				if ( function_exists( 'educare_debug_log' ) ) {
					educare_debug_log( 'marks', 'Mark max validation failed: ' . count( $mark_max_errors ) . ' issue(s)' );
				}
				return;
			}
		}

        foreach ($_POST['marks'] as $student_id => $marks) {
			$student_id = (int) $student_id;
			if ( $student_id <= 0 ) {
				continue;
			}
			// Skip students outside the authoritative roster when one was provided.
			if ( ! empty( $roster_ids ) && ! in_array( $student_id, $roster_ids, true ) ) {
				continue;
			}

            // Normalize selected subject to student's actual subject key (e.g., "B5: Mathematics")
            $normalizedSubject = $Subject ? educare_normalize_subject_key_for_student($student_id, $Subject) : '';

            // for single subject
            if ($Subject) {
                if (!isset($details[$student_id])) {
                    $details[$student_id] = array();
                }
                if (isset($_POST['marks'][$student_id][$Subject])) {
                    $details[$student_id][$normalizedSubject] = $_POST['marks'][$student_id][$Subject];
                } elseif ($normalizedSubject !== $Subject && isset($_POST['marks'][$student_id][$normalizedSubject])) {
                    // In case the form posted using normalized subject already
                    $details[$student_id][$normalizedSubject] = $_POST['marks'][$student_id][$normalizedSubject];
                }
				if ( function_exists( 'educare_normalize_subject_marks_map' ) && isset( $details[ $student_id ] ) && is_array( $details[ $student_id ] ) ) {
					$details[ $student_id ] = educare_normalize_subject_marks_map( $details[ $student_id ] );
				}
            } else {
                // for multiple subjects
                $details[$student_id] = $_POST['marks'][$student_id];
            }
        }

		// Ensure blank entries exist for roster students not on the current page (pagination-safe).
		if ( ! empty( $roster_ids ) ) {
			foreach ( $roster_ids as $roster_sid ) {
				if ( ! isset( $details[ $roster_sid ] ) && ! isset( $details[ (string) $roster_sid ] ) ) {
					$details[ $roster_sid ] = $Subject ? array( $Subject => '' ) : array();
				}
			}
		}

		// Ensure results rows are created/updated even when no marks were submitted.
		// If $details is empty (no posted marks), build empty entries for all students
		// in the selected Class/Year (and optional Group/School). This forces the
		// publish/save logic below to insert/update `educare_results` rows even
		// when actual marks are empty.
		if (empty($details) && $Class && $Exam && $Year) {
			$students_table = $wpdb->prefix . 'educare_students';
			$where_clauses = array();
			$where_args = array();

			$where_clauses[] = "Class=%s"; $where_args[] = $Class;
			$where_clauses[] = "Year=%s"; $where_args[] = $Year;

			if ( $Group !== '' ) {
				$where_clauses[] = "`Group`=%s";
				$where_args[]    = $Group;
			}
			if ( $School !== '' ) {
				$where_clauses[] = "School=%s";
				$where_args[]    = $School;
			}

			if (!empty($where_clauses)) {
				$sql = "SELECT * FROM $students_table WHERE " . implode(' AND ', $where_clauses);
				$prepared = call_user_func_array(array($wpdb, 'prepare'), array_merge(array($sql), $where_args));
				$students_list = $wpdb->get_results($prepared);

				if ($students_list) {
					foreach ($students_list as $stu) {
						$sid = isset($stu->id) ? $stu->id : (isset($stu->Student_ID) ? $stu->Student_ID : 0);
						if (!$sid) continue;
						if ($Subject) {
							// For single-subject mode, create an empty entry for the subject
							$details[$sid] = array($Subject => '');
						} else {
							// For all-subject mode, create an empty subject map
							$details[$sid] = array();
						}
					}
				}
			}
		}

        $data = array (
			'Class' => $Class,
			'Exam' => $Exam,
			'Year' => $Year,
			'Marks' => json_encode($details),
			'Status' => 'pending'
		);

        // Ensure School is saved with marks if present
        if (isset($_POST['School']) && $_POST['School'] !== '') {
            $data['School'] = sanitize_text_field($_POST['School']);
        }
        // Persist Group column if available
        if (isset($_POST['Group'])) {
            $data['Group'] = sanitize_text_field($_POST['Group']);
        }
        // Satisfy NOT NULL columns with safe defaults if missing
        if (!isset($data['Details'])) { $data['Details'] = ''; }
        if (!isset($data['Others'])) { $data['Others'] = ''; }

		if ($publish) {
			$count = $updated = $new = $error = 0;
			// Track whether any non-empty marks were provided across all students
			$non_empty_marks_total = 0;
			$unset = array(
				'id',
				'Student_ID'
			);

			foreach ($details as $student_id => $subject) {
				$students = educare_get_users_data($student_id);
				if ($students) {
					$Roll_No = $students->Roll_No;
					$Regi_No = $students->Regi_No;
					
					foreach ($unset as $key) {
						if (property_exists($students, $key)) {
							unset($students->$key);
						}
					}
					
					$students->Exam = $Exam;
					// Ensure result rows are stamped with the selected session/term context
					// rather than inheriting potentially stale values from the student record.
					$students->Year = $Year;
					$students->Class = $Class;
					// Mark published status for results rows so they appear under visibility filters
					$students->Status = 'publish';

					// Count non-empty marks for notice and decision-making
					if (is_array($subject)) {
						foreach ($subject as $val) {
							if ($val !== null && $val !== '') {
								$non_empty_marks_total++;
								break;
							}
						}
					}

					// Prepare default subject payload; will be merged with existing result subject
					$new_subject_payload = is_array($subject) ? $subject : array();
					$students->Subject = json_encode($new_subject_payload);
					$students = json_decode(json_encode($students), TRUE);

					if (isset($result_meta[$student_id])) {
						$meta = $result_meta[$student_id];
						$details_data = array();
						$others_data = array();

						if (isset($students['Details']) && !empty($students['Details'])) {
							$decoded_details = json_decode($students['Details'], true);
							if (is_array($decoded_details)) {
								$details_data = $decoded_details;
							}
						}
						if (isset($students['Others']) && !empty($students['Others'])) {
							$decoded_others = json_decode($students['Others'], true);
							if (is_array($decoded_others)) {
								$others_data = $decoded_others;
							}
						}

						if ($meta['Date_of_Birth'] !== '') {
							$details_data['Date_of_Birth'] = $meta['Date_of_Birth'];
						}
						if ($meta['Days_School_Opened'] !== '') {
							$others_data['Days_School_Opened'] = $meta['Days_School_Opened'];
						}
						if ($meta['Days_Present'] !== '') {
							$others_data['Days_Present'] = $meta['Days_Present'];
						}
						if ($meta['Resumption_Date'] !== '') {
							$others_data['Resumption_Date'] = $meta['Resumption_Date'];
						}

						$students['Details'] = !empty($details_data) ? json_encode($details_data) : '';
						$students['Others'] = !empty($others_data) ? json_encode($others_data) : '';

						$wpdb->update(
							$educare_students,
							array(
								'Details' => $students['Details'],
								'Others' => $students['Others'],
							),
							array('id' => $student_id)
						);
					}

                    // Restrict to valid columns for results table and avoid inserting WP user fields
                    $results_allowed_columns = array(
                        'user_pin', 'pin_status', 'Name', 'Roll_No', 'Regi_No', 'Class', 'Exam', 'Year', 'Group',
                        'Details', 'Subject', 'Result', 'GPA', 'School', 'Others', 'Status'
                    );
                    $students = array_intersect_key($students, array_flip($results_allowed_columns));

                    // Ensure NOT NULL columns exist with safe defaults if missing
                    $ensure_keys = array('user_pin','pin_status','Name','Roll_No','Regi_No','Class','Exam','Year','Group','Details','Subject','School','Others');
                    foreach ($ensure_keys as $k) {
                        if (!isset($students[$k])) { $students[$k] = ''; }
                    }

                    $requred = educare_check_status('display');
                    $requred_fields = educare_combine_fields($requred, array('Name'), $students);
                    // Build a prepared SQL using the existing helper
                    $requred_fields = educare_get_sql_new('results', $requred_fields);

					// $find_results = $wpdb->get_results("SELECT * FROM $educare_results WHERE Roll_NO='$Roll_No' AND Regi_No='$Regi_No' AND `Class`='$Class' AND Exam='$Exam' AND `Year`='$Year'");
					$find_results = $wpdb->get_results($requred_fields);

					$count++;

					if ($find_results) {
						foreach ($find_results as $results_data) {
							// Merge subject payload: preserve existing non-empty subject values and
							// only overwrite when incoming value is non-empty.
							$existing_subject = array();
							if (!empty($results_data->Subject)) {
								$existing_subject = json_decode($results_data->Subject, true);
								if (!is_array($existing_subject)) $existing_subject = array();
							}

							$merged_subject = $existing_subject;
							foreach ($new_subject_payload as $subk => $subv) {
								// If existing has a non-empty value and new value is empty, keep existing
								if (isset($existing_subject[$subk]) && $existing_subject[$subk] !== '' && ($subv === null || $subv === '')) {
									$merged_subject[$subk] = $existing_subject[$subk];
								} else {
									$merged_subject[$subk] = $subv;
								}
							}

							// Ensure students array uses merged subject
							$students_for_update = $students;
							$students_for_update['Subject'] = json_encode($merged_subject);

							// Define the where condition and update
							$where = array('id' => $results_data->id);
							$process = $wpdb->update($educare_results, $students_for_update, $where);
							if ( $process === false ) {
								$error++;
							} elseif ( $process == 0 ) {
								// no rows were updated
							} else {
								$updated++;
							}
						}
					} else {
						// No existing results row — insert with provided (possibly empty) subject
						$students['Subject'] = json_encode($new_subject_payload);
						$insert = $wpdb->insert($educare_results, $students);
						if ($insert === false) {
							$error++;
						} else {
							$new++;
						}
					}
				}
			}

			$data['Status'] = 'published';

			if($count == $updated) {
				$msgs = 'updated';
			} else {
				$msgs = 'publish';
			}

			// If no non-empty marks were present, add explicit note to the message
			$empty_note = '';
			if ($non_empty_marks_total == 0) {
				$empty_note = '<br><strong>Note:</strong> No actual marks were provided. Results rows were created/updated with empty marks.';
			}

			$msgs = "<div class='notice notice-success is-dismissible'><p>
			Successfully ".esc_html( $msgs )." all (".esc_html( $count ).") results. <br>
			<b>Total Students:</b> ".esc_html( $count )." <br>
			<b>Updated Results:</b> ".esc_html( $updated )." <br>
			<b>New Results:</b> ".esc_html( $new )." <br>
			<b>Error:</b> <span class='error'>".esc_html( $error )."</span> <br>
			" . $empty_note . "
			</p><button class='notice-dismiss'></button></div>";

		}
        if ($search) {
            $wpdb->update($educare_marks, $data, array('ID' => $id));
        } else {
            // Try to find row by Class/Exam/Year to update if it exists, else insert
            $existing_id = $wpdb->get_var(
                $wpdb->prepare(
                    "SELECT id FROM $educare_marks WHERE Class=%s AND Exam=%s AND Year=%s",
                    $Class,
                    $Exam,
                    $Year
                )
            );
            if ($existing_id) {
                $wpdb->update($educare_marks, $data, array('ID' => $existing_id));
                if (function_exists('educare_debug_log')) { educare_debug_log('marks', 'Updated existing marks row ID=' . $existing_id . ' DB error=' . $wpdb->last_error); }
            } else {
                $wpdb->insert($educare_marks, $data);
                if (function_exists('educare_debug_log')) { educare_debug_log('marks', 'Inserted new marks row ID=' . $wpdb->insert_id . ' DB error=' . $wpdb->last_error); }
            }
        }
		
        if (!$publish) { 
			// Also propagate mark updates into existing results for the same Class/Exam/Year combination
            if ($Subject && !empty($details)) {
				$requred = educare_check_status('display');
				$ignore = array ('Name', 'Group', 'Exam', 'user_pin');
				$results_sql = array_diff(educare_requred_data($requred), $ignore);
				
				foreach ($details as $student_id => $subject_marks) {
					$student_data = educare_get_users_data($student_id);
					
					if ($student_data) {
						$student_results = educare_combineKeysAndProperties($results_sql, $student_data);
						$student_results['Exam'] = $Exam;
						
						$student_results = educare_get_sql_new('results', $student_results);
						$result_row = $wpdb->get_row("$student_results");
						
                        if ($result_row) {
							// Update the specific subject marks in existing results
							$old_subject = json_decode($result_row->Subject, true);
							if (is_array($old_subject)) {
                                // Compute the best result-subject key to update, matching by normalized name
                                $target_key_in_results = null;
                                foreach ($old_subject as $resKey => $_) {
                                    if (educare_subject_keys_match($resKey, $Subject)) { $target_key_in_results = $resKey; break; }
                                }

                                // If not found, allow inserting under the normalized student subject key as fallback
                                if ($target_key_in_results === null) {
                                    $alts = educare_get_alternative_subject_keys_for_student($student_id, $Subject);
                                    $target_key_in_results = end($alts); // last alt is usually the plain subject
                                }

                                // Find the posted marks for this subject (check both plain and prefixed keys)
                                $posted_value = null;
                                if (isset($subject_marks[$Subject])) { $posted_value = $subject_marks[$Subject]; }
                                else {
                                    foreach ($subject_marks as $key => $val) {
                                        if (educare_subject_keys_match($key, $Subject)) { $posted_value = $val; break; }
                                    }
                                }

                                if ($posted_value !== null) {
                                    $old_subject[$target_key_in_results] = $posted_value;
                                }
								$update_data = array('Subject' => json_encode($old_subject));

								if (isset($result_meta[$student_id])) {
									$meta = $result_meta[$student_id];
									$details_data = json_decode($result_row->Details, true);
									$others_data = json_decode($result_row->Others, true);
									if (!is_array($details_data)) $details_data = array();
									if (!is_array($others_data)) $others_data = array();

									if ($meta['Date_of_Birth'] !== '') {
										$details_data['Date_of_Birth'] = $meta['Date_of_Birth'];
									}
									if ($meta['Days_School_Opened'] !== '') {
										$others_data['Days_School_Opened'] = $meta['Days_School_Opened'];
									}
									if ($meta['Days_Present'] !== '') {
										$others_data['Days_Present'] = $meta['Days_Present'];
									}
									if ($meta['Resumption_Date'] !== '') {
										$others_data['Resumption_Date'] = $meta['Resumption_Date'];
									}

									$update_data['Details'] = json_encode($details_data);
									$update_data['Others'] = json_encode($others_data);
								}

								$wpdb->update($educare_results, $update_data, array('id' => $result_row->id));
                                if (function_exists('educare_debug_log')) { educare_debug_log('marks', 'Updated results row id=' . $result_row->id . ' DB error=' . $wpdb->last_error); }
							}
						}
					}
				}
			}
			
            if ($wpdb->insert_id > 0) {
                $subjectLabel = $Subject ? $Subject : 'All Subjects';
                $msgs = "<div class='notice notice-success is-dismissible'><p>Successfully added your sellected subject (<b>".esc_html($subjectLabel)."</b>) marks for all students of class <b>".esc_html($Class)."</b></p><button class='notice-dismiss'></button></div>";
            } else {
                $subjectLabel = $Subject ? $Subject : 'All Subjects';
                $msgs = "<div class='notice notice-success is-dismissible'><p>Successfully updated your sellected subject (<b>".esc_html($subjectLabel)."</b>) marks for all students of class <b>".esc_html($Class)."</b></p><button class='notice-dismiss'></button></div>";
            }
            // Clear posted marks to avoid stale values on reload
            unset($_POST['marks']);
		}

		echo $msgs;

	}
}



/**
 * Normalize a subject key for a specific student so it matches how the subject is stored
 * in that student's Subject mapping (e.g., "B5: Mathematics" vs "Mathematics").
 */
function educare_normalize_subject_key_for_student($student_id, $selectedSubject) {
    // Validate selected subject type
    if (!WLSM_Helper::validate_subject_type($selectedSubject)) {
        return false;
    }

    $student = educare_get_users_data($student_id); 
    if (!$student || empty($student->Subject)) {
        return $selectedSubject;
    }
    $subjectObject = json_decode($student->Subject);
    if (!is_object($subjectObject)) {
        return $selectedSubject;
    }
    $keys = array_keys(get_object_vars($subjectObject));
    // Exact case-insensitive match first
    foreach ($keys as $key) {
        if (strcasecmp(trim($key), trim($selectedSubject)) === 0) {
            return $key;
        }
    }
    // Then partial contains match (handles prefixes like "B5: Mathematics")
    foreach ($keys as $key) {
        if (stripos($key, $selectedSubject) !== false) {
            return $key;
        }
    }
    return $selectedSubject;
}

/**
 * Get all alternative subject keys for a student that correspond to the same logical subject name.
 * Example: for selected "Mathematics", return ["Mathematics", "B5: Mathematics"] if present.
 */
function educare_get_alternative_subject_keys_for_student($student_id, $selectedSubject) {
    $alternates = array();
    $student = educare_get_users_data($student_id);
    if (!$student || empty($student->Subject)) {
        return array($selectedSubject);
    }
    $subjectObject = json_decode($student->Subject);
    if (!is_object($subjectObject)) {
        return array($selectedSubject);
    }
    $keys = array_keys(get_object_vars($subjectObject));
    $needle = strtolower(trim($selectedSubject));
    foreach ($keys as $key) {
        $candidate = strtolower(trim($key));
        // Strip any prefix before ':' then trim
        $stripped = $candidate;
        if (strpos($candidate, ':') !== false) {
            $parts = explode(':', $candidate, 2);
            $stripped = trim($parts[1]);
        }
        if ($candidate === $needle || $stripped === $needle || strpos($candidate, $needle) !== false) {
            $alternates[] = $key; // keep original casing
        }
    }
    // Always include the selected subject key itself as a fallback
    if (!in_array($selectedSubject, $alternates, true)) {
        $alternates[] = $selectedSubject;
    }
    return $alternates;
}

/**
 * Compare two subject keys, treating prefixes before ':' as optional (e.g., 'B5: Mathematics' ~ 'Mathematics').
 */
function educare_subject_keys_match($a, $b) {
    $norm = function($s) {
        $s = strtolower(trim($s));
        if (strpos($s, ':') !== false) {
            $parts = explode(':', $s, 2);
            $s = trim($parts[1]);
        }
        return $s;
    };
    return $norm($a) === $norm($b);
}

/** 
 * Get mark for specific student
 * 
 * @since 1.4.0
 * @last-update 1.4.0
 * @param int $id				select specific students
 * @return mixed|void
 */
function educare_get_marks_by_id($id) {
	global $wpdb;
	$educare_marks = $wpdb->prefix."educare_marks";

	$Class = sanitize_text_field($_POST['Class']);
	$Exam = sanitize_text_field($_POST['Exam']);
	$Year = sanitize_text_field($_POST['Year']);
	$Subject = sanitize_text_field($_POST['Subject']);

	// Execute database query to fetch marks for the provided class, exam, and year
    $marks = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT * FROM $educare_marks WHERE Class=%s AND Exam=%s AND Year=%s",
            $Class,
            $Exam,
            $Year
        )
    );

	if(count($marks) > 0) {
		foreach($marks as $print) {
			$details = $print->Marks;
			$details = json_decode($details, true);
		}
		
        if (isset($details[$id][$Subject])) {
            return $details[$id][$Subject];
        }
        // Try alternative subject key variants
        $alts = educare_get_alternative_subject_keys_for_student($id, $Subject);
        foreach ($alts as $alt) {
            if (isset($details[$id][$alt])) {
                return $details[$id][$alt];
            }
        }
	}
}



/**
 * AJAX action to process marks for a specific class, group, subject, exam, and year combination.
 *
 * The `educare_process_marks` function is an AJAX callback used to process marks for a specific class, group, subject, exam, and year
 * within the Educare theme or plugin. It is triggered when the corresponding AJAX action is called.
 *
 * The function first sanitizes and parses the necessary data from the AJAX request, including 'action_for', 'data_for', and 'form_data'.
 * It then sets the corresponding 'action_for' and 'data_for' values in the `$_POST` array for further processing.
 *
 * Depending on the specific action requested through AJAX, the function takes different actions:
 *
 * - If the AJAX request is to retrieve options for the 'Class' field based on the selected subject, it calls the `educare_get_options_for_subject`
 *   function with the 'Class' field as the target and the selected 'Class' and 'Subject' values.
 *
 * - If the AJAX request is to retrieve options for the 'Group' field based on the selected subject, it calls the `educare_get_options_for_subject`
 *   function with the 'Group' field as the target and the selected 'Group' and 'Subject' values.
 *
 * - If the AJAX request is to publish marks, it calls the `educare_save_marks` function with the 'publish_marks' parameter set to true. This saves
 *   the marks and publishes them, then calls the `educare_get_students_list` function to retrieve the updated students' list.
 *
 * - For any other action or if the AJAX request is not one of the above, the function calls the `educare_save_marks` function to save the marks,
 *   and then calls the `educare_get_students_list` function to retrieve the updated students' list.
 *
 * The function terminates script execution with `die()` after processing the marks and retrieving the students' list to prevent any further output.
 *
 * @return void The function processes marks for a specific class, group, subject, exam, and year combination and terminates script execution.
 *
 * @since 1.4.0
 * @last-update 1.4.0
 * 
 * @example
 * This AJAX action is hooked to the 'educare_process_marks' action.
 * add_action('wp_ajax_educare_process_marks', 'educare_process_marks');
 *
 * The function is triggered via AJAX when the 'educare_process_marks' action is called.
 * It processes marks and performs actions based on the specific AJAX request.
 */
function educare_process_marks() {
	// Sanitize and parse necessary data from the AJAX request
	$action_for = sanitize_text_field($_POST['action_for']);
	$data_for = isset($_POST['data_for']) ? sanitize_text_field($_POST['data_for']) : '';
	// Remove the backslash
	$_POST['form_data'] = stripslashes($_POST['form_data']);
	// parses query strings and sets the parsed values into the $_POST array.
	wp_parse_str($_POST['form_data'], $_POST);
	$_POST[$action_for] = $action_for;
	$_POST['data_for'] = $data_for;

	// Verify the nonce to ensure the request originated from the expected source
	educare_verify_nonce($action_for, $action_for.'_nonce');

	$Class = sanitize_text_field($_POST['Class']);
	$Group = sanitize_text_field($_POST['Group']);
	$Subject = sanitize_text_field($_POST['Subject']);
	$Exam = sanitize_text_field($_POST['Exam']);
	$Year = sanitize_text_field($_POST['Year']);

	if (isset($_POST['get_Class'])) {
		educare_get_options_for_subject('Class', $Class, $Subject);
	} elseif (isset($_POST['get_Group'])) {
		educare_get_options_for_subject('Group', $Group, $Subject);
	} elseif (isset($_POST['publish_marks'])) {
		educare_save_marks(true);
		educare_get_students_list();
	} else {
		educare_save_marks();
		educare_get_students_list();
	}

	die;
}

add_action('wp_ajax_educare_process_marks', 'educare_process_marks');



/** 
 * Ajax responce when request for class or group options
 * 
 * @since 1.4.0
 * @last-update 1.4.0
 * @return mixed
 */
function educare_process_options_by() {
	// Verify the nonce to ensure the request originated from the expected source
	educare_verify_nonce('educare_crud_data');
	
	$data_for = sanitize_text_field($_POST['data_for']);
	$subject = sanitize_text_field($_POST['subject']);
	educare_show_options($data_for, $subject, 'Group');
	
	die;
}

add_action('wp_ajax_educare_process_options_by', 'educare_process_options_by');



/**
 * Display options for a given target based on a selected value.
 *
 * This function generates HTML markup to display a select dropdown element containing
 * options for a specific target, based on a selected value. It is commonly used for generating
 * dropdowns for classes and subjects, and includes an option to select "None (Default)".
 * Additionally, it includes an input field to store the old value for comparison.
 *
 * @since 1.4.0
 * @last-update 1.4.0
 * @param string $target The target for which options are being generated (e.g., "Class", "Group").
 * @param string $val The selected value to determine options based on.
 * @return void
 */
function educare_options_by($target, $val) {
	?>
	<div class="select">
		<select id="<?php echo esc_attr($target);?>" name="Group" class="form-control">
			<option value="">None (Default)</option>
			<?php educare_get_options($target, $val);?>
		</select>

		<?php
		// data for class/add marks page
		if ($target == 'Class') {
			echo '<select id="'.esc_attr($target).'_list" name="'.esc_attr($target).'_list" class="form-control"><option value="">Select Subject</option></select>';
		}
		?>
	</div>

	<input type="hidden" id="old-<?php echo esc_attr($target)?>" type="text" value="<?php echo esc_attr($val)?>">
	<?php
}



/**
 * SQL fragment for promotion enrollment Status filters.
 *
 * Active enrollments treat empty/null Status as publish (legacy rows).
 *
 * @param string $enrollment_status publish|promoted
 * @return string
 */
function educare_promote_enrollment_status_sql($enrollment_status = 'publish') {
	if ($enrollment_status === 'promoted') {
		return "`Status` = 'promoted'";
	}

	return "(`Status` = 'publish' OR `Status` IS NULL OR `Status` = '')";
}

/**
 * Whether a student row is an active (promotable) enrollment.
 *
 * @param object|array $row Student row
 * @return bool
 */
function educare_is_active_enrollment($row) {
	$status = '';
	if (is_object($row) && isset($row->Status)) {
		$status = (string) $row->Status;
	} elseif (is_array($row) && isset($row['Status'])) {
		$status = (string) $row['Status'];
	}

	return ($status === 'publish' || $status === '');
}

/**
 * Resolve the current (publish) enrollment for a Student_ID lineage.
 *
 * @param string|int $student_id Shared Student_ID across class copies
 * @return object|null
 */
function educare_resolve_current_enrollment($student_id) {
	global $wpdb;

	$student_id = trim((string) $student_id);
	if ($student_id === '' || $student_id === '0') {
		return null;
	}

	$students_table = $wpdb->prefix . 'educare_students';
	$status_sql = educare_promote_enrollment_status_sql('publish');

	return $wpdb->get_row(
		$wpdb->prepare(
			"SELECT Class, Year, `Group` FROM $students_table WHERE Student_ID = %s AND $status_sql ORDER BY id DESC LIMIT 1",
			$student_id
		)
	);
}

/**
 * Fetch promotion roster candidates for Class/Year(/Group).
 *
 * @param array $requred_fields Filters from educare_combine_fields()
 * @param bool  $include_promoted Include Status=promoted historical rows
 * @return array{active: array, promoted: array}
 */
function educare_get_promote_roster($requred_fields, $include_promoted = false) {
	global $wpdb;

	$students_table = $wpdb->prefix . 'educare_students';
	$sql = educare_get_sql($requred_fields);
	$active_sql = educare_promote_enrollment_status_sql('publish');

	$active = $wpdb->get_results("SELECT * FROM $students_table WHERE $sql AND $active_sql");
	$promoted = array();

	if ($include_promoted) {
		$promoted_sql = educare_promote_enrollment_status_sql('promoted');
		$promoted = $wpdb->get_results("SELECT * FROM $students_table WHERE $sql AND $promoted_sql");
	}

	return array(
		'active'   => $active ? $active : array(),
		'promoted' => $promoted ? $promoted : array(),
	);
}

/**
 * Stamp older enrollment rows in a set as promoted; keep newest as publish.
 *
 * @param array $rows Rows with id/Status ordered newest-first
 * @return array{updated:int,kept:int,processed:bool}
 */
function educare_stamp_older_enrollments_promoted($rows) {
	global $wpdb;

	$students_table = $wpdb->prefix . 'educare_students';
	$updated = 0;
	$kept = 0;

	if (!$rows || count($rows) < 2) {
		return array(
			'updated'   => 0,
			'kept'      => 0,
			'processed' => false,
		);
	}

	$keep_id = (int) $rows[0]->id;

	foreach ($rows as $row) {
		$row_id = (int) $row->id;
		if ($row_id === $keep_id) {
			if (!educare_is_active_enrollment($row)) {
				$wpdb->update($students_table, array('Status' => 'publish'), array('id' => $row_id));
			}
			$kept++;
			continue;
		}

		if (isset($row->Status) && (string) $row->Status === 'promoted') {
			continue;
		}

		$result = $wpdb->update($students_table, array('Status' => 'promoted'), array('id' => $row_id));
		if ($result !== false) {
			$updated++;
		}
	}

	return array(
		'updated'   => $updated,
		'kept'      => $kept,
		'processed' => true,
	);
}

/**
 * Backfill Status=promoted on older duplicate enrollments.
 *
 * Matches by Student_ID first, then by Regi_No when lineage IDs are missing.
 * Keeps the highest-id row as publish; stamps older siblings as promoted.
 * Does not delete rows or touch results.
 *
 * @return array{groups:int,updated:int,kept:int}
 */
function educare_backfill_promoted_enrollment_status() {
	global $wpdb;

	$students_table = $wpdb->prefix . 'educare_students';
	$groups = 0;
	$updated = 0;
	$kept = 0;
	$handled_ids = array();

	$dupes = $wpdb->get_results(
		"SELECT Student_ID, COUNT(*) AS cnt
		 FROM $students_table
		 WHERE Student_ID IS NOT NULL
		   AND TRIM(CAST(Student_ID AS CHAR)) <> ''
		   AND TRIM(CAST(Student_ID AS CHAR)) <> '0'
		 GROUP BY Student_ID
		 HAVING cnt > 1"
	);

	if ($dupes) {
		foreach ($dupes as $dupe) {
			$sid = (string) $dupe->Student_ID;
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT id, Status FROM $students_table WHERE Student_ID = %s ORDER BY id DESC",
					$sid
				)
			);

			$result = educare_stamp_older_enrollments_promoted($rows);
			if (!$result['processed']) {
				continue;
			}

			$groups++;
			$updated += $result['updated'];
			$kept += $result['kept'];

			foreach ($rows as $row) {
				$handled_ids[(int) $row->id] = true;
			}
		}
	}

	// Fallback: same Regi_No across multiple class rows (legacy moves without Student_ID).
	$regi_dupes = $wpdb->get_results(
		"SELECT Regi_No, COUNT(*) AS cnt, COUNT(DISTINCT Class) AS class_cnt
		 FROM $students_table
		 WHERE Regi_No IS NOT NULL AND TRIM(Regi_No) <> ''
		 GROUP BY Regi_No
		 HAVING cnt > 1 AND class_cnt > 1"
	);

	if ($regi_dupes) {
		foreach ($regi_dupes as $dupe) {
			$regi = (string) $dupe->Regi_No;
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT id, Status FROM $students_table WHERE Regi_No = %s ORDER BY id DESC",
					$regi
				)
			);

			if (!$rows || count($rows) < 2) {
				continue;
			}

			// Skip groups already fully handled via Student_ID.
			$all_handled = true;
			foreach ($rows as $row) {
				if (empty($handled_ids[(int) $row->id])) {
					$all_handled = false;
					break;
				}
			}
			if ($all_handled) {
				continue;
			}

			$result = educare_stamp_older_enrollments_promoted($rows);
			if (!$result['processed']) {
				continue;
			}

			$groups++;
			$updated += $result['updated'];
			$kept += $result['kept'];
		}
	}

	return array(
		'groups'  => $groups,
		'updated' => $updated,
		'kept'    => $kept,
	);
}

/**
 * Promote students to a new class/year/group based on specified criteria.
 *
 * This function handles the process of promoting students to a new class, year, and/or group
 * based on the provided criteria. It verifies user access, retrieves necessary data, performs
 * checks, and updates student records as needed.
 * 
 * @since 1.4.0
 * @last-update 1.4.0
 * @return void
 */
function educare_promote_students() {
	// check if user access this request
	educare_check_access('performance');
	
	global $wpdb;
	$students_table = $wpdb->prefix . 'educare_students';
	$results_table = $wpdb->prefix . 'educare_results';
	$status = '';
	$Class = $Year = $Group = $Promoted_Class = $Promoted_Year = $Promoted_Group = $Promoted_Exam = '';

	if (isset($_POST['promote'])) {
		// Verify the nonce to ensure the request originated from the expected source
		educare_verify_nonce('educare_promote_nonce');

		$requred = array (
			'Class',
			'Year',
		);
		
		foreach ($_POST as $key => $val) {
			if (is_array($val)) {
				continue;
			}
			$$key = sanitize_text_field($val);
		}

		unset($_POST['status'], $_POST['promote']);
		
		if ($Group) {
			array_push($requred, 'Group');
		} else {
			unset($_POST['Group']);
		}

		if (!$Promoted_Exam) {
			unset($_POST['Promoted_Exam']);
		}
		if (!$Promoted_Group) {
			unset($_POST['Promoted_Group']);
		}
		
		$requred_fields = educare_combine_fields($requred, '', '', true);

		if (!educare_is_empty($_POST)) {
			// Only active (publish) enrollments are promotable; historical rows stay intact.
			$roster = educare_get_promote_roster($requred_fields, false);
			$students = $roster['active'];

			if (!empty($_POST['selected_students']) && is_array($_POST['selected_students'])) {
				$allowed = array_flip(array_map('absint', $_POST['selected_students']));
				$students = array_values(array_filter($students, static function ($row) use ($allowed) {
					return isset($allowed[(int) $row->id]);
				}));
			}

			$total = $promoted = $failed = $exist =  0;
			$modify_msgs = 'promoted';

			if ($students) {
				$total = count($students);

				$ignore = array(
					'Name',
					'Exam'
				);

				if (isset($_POST['Promoted_Exam'])) {
					$Exam = sanitize_text_field($_POST['Promoted_Exam']);
				} else {
					$Exam = false;
				}
				
				$display_requred = educare_check_status('display');
				$display_requred = educare_combine_fields($display_requred, $ignore);
				$target_fields = array();

				foreach ($students as $print) {
					$source_row_id = (int) $print->id;
					$Student_ID = $print->Student_ID;
					$Roll_No = $print->Roll_No;
					$Regi_No = $print->Regi_No;
					$Group = $print->Group;
					$_POST['Promoted_Roll_No'] = $Roll_No;
					$_POST['Promoted_Regi_No'] = $Regi_No;
					$promote = false;

					foreach ($display_requred as $key => $value) {
						if (key_exists('Promoted_'.$key, $_POST)) {
							$target_fields[$key] = $_POST['Promoted_'.$key];
						} else {
							if (property_exists($print, $key)) {
								$target_fields[$key] = sanitize_text_field($print->$key);
							} else {
								$target_fields[$key] = '';
							}
						}
					}

					$sql = educare_get_sql($target_fields);
					$existing_target = $wpdb->get_results("SELECT * FROM $students_table WHERE $sql AND " . educare_promote_enrollment_status_sql('publish'));
					
					if ($existing_target) {
						$exist++;
					} else {

						if ($Exam) {
							$find_results = array (
								'Roll_No' => $Roll_No,
								'Regi_No' => $Regi_No,
								'Class' => $Class,
								'Exam' => $Exam,
								'Year' => $Year,
							);

							$sql = educare_get_sql($find_results);
							$select = "SELECT * FROM $results_table WHERE $sql";
							$results = $wpdb->get_results($select);

							if ($results) {

								if ($status == 'passed') {
									if (!function_exists('educare_results_status')) {
										$promote = false;
										$failed++;
									} else {
										$promote = true;
										foreach ($results as $show) {
											$result_id = $show->id;
											$subject = json_decode($show->Subject, true);
											$passed = educare_results_status($subject, $result_id, '', true);

											if (!$passed) {
												$promote = false;
												$failed++;
												break;
											}
										}
									}
								} else {
									$promote = true;
								}

							} else {
								$promote = false;
								$failed++;
							}

						} else {
							$promote = true;
						}

						if ($promote) {
							unset($print->id);
							if ($Student_ID) {
								$print->Student_ID = $Student_ID;
							} else {
								$print->Student_ID = $source_row_id;
							}

							$print->Year = sanitize_text_field($_POST['Promoted_Year']);
							$new_class = sanitize_text_field($_POST['Promoted_Class']);
							$print->Class = $new_class;
							$print->Status = 'publish';

							// if request to change group
							$subject = json_decode($print->Subject);

							if (isset($_POST['Promoted_Group'])) {
								$group = sanitize_text_field($_POST['Promoted_Group']);
								$print->Group = $group;
							} else {
								$group = $print->Group;
							}

							$new_sub = educare_check_settings('Class', $new_class);

							$add_new_sub = array();

							// add new class subject
							if ($new_sub) {
								foreach ($new_sub as $sub) {
									if (isset($subject->$sub->optional)) {
										$add_new_sub[$sub]['optional'] = 'yes';
									} else {
										$add_new_sub[$sub]['optional'] = '';
									}
								}
							}

							// add new group subject
							if ($group) {
								$new_group = educare_check_settings('Group', $group);
								
								if ($new_group) {
									foreach ($new_group as $sub) {
										if (isset($subject->$sub->optional)) {
											$add_new_sub[$sub]['optional'] = 'yes';
										} else {
											$add_new_sub[$sub]['optional'] = '';
										}
									}
								}
							}
							
							// convert object to json for insert data
							$print->Subject = json_encode($add_new_sub);

							// Insert data
							$print = json_decode(json_encode($print), TRUE);
							$print['Status'] = 'publish';

							if (isset($_POST['old_data']) && $_POST['old_data'] == 'on') {
								$inserted = $wpdb->insert($students_table, $print);
								if ($inserted) {
									$wpdb->update(
										$students_table,
										array('Status' => 'promoted'),
										array('id' => $source_row_id)
									);
									if ( function_exists( 'educare_sync_student_emails' ) ) {
										educare_sync_student_emails( (int) $wpdb->insert_id, null );
									}
								}
								$modify_msgs = 'promoted';
							} else {
								$promote_email_before = function_exists( 'educare_email_sync_snapshot' ) ? educare_email_sync_snapshot( $source_row_id ) : null;
								$wpdb->update($students_table, $print, array('id' => $source_row_id));
								if ( function_exists( 'educare_sync_student_emails' ) ) {
									educare_sync_student_emails( (int) $source_row_id, $promote_email_before );
								}
								$modify_msgs = 'update';
							}
							
							// Count promoted data/students
							$promoted++;
						}

					}

				}

				if ($promoted) {
					$msgs = sprintf(__('Successfully %s %d students', 'educare'), esc_html($modify_msgs), esc_html($promoted));
					$success = 'success';
				} else {
					$msgs = __('No students were found for promotion.', 'educare');
					$success = 'error';
				}

				if ($Exam) {
					$failed = $failed . ' students';
				} else {
					$failed = 'Not required';
				}

				echo "<div class='notice notice-".esc_html($success)." is-dismissible'><p>
					".esc_html($msgs)." <br>
					".sprintf(__('Total: %d students', 'educare'), esc_html($total))."<br>
					".sprintf(__('Promote: %d students', 'educare'), esc_html($promoted))."<br>
					".sprintf(__('Already exist: %d students', 'educare'), esc_html($exist))."<br>
					".sprintf(__('Failed: %s', 'educare'), esc_html($failed))."
				</p><button class='notice-dismiss'></button></div>";
				
			} else {
				echo educare_guide_for(sprintf(__('%s not found', 'educare'), __('Students', 'educare')));
			} 
		} else {
			echo educare_is_empty($_POST, true);
		}
		
	}
	
	$old_data = 'on';

	// keep old data check box
	if (isset($_POST['old_data'])) {
		$old_data = sanitize_text_field( $_POST['old_data'] );
	}
	
	?>
		<div id="educare-form">
		<form class="add_results" id="promote-form" action="" method="post">
			<div class="content">
				
				<div class="select">
					<div>
						<p><?php echo sprintf(__('Select %s', 'educare'), __('Class', 'educare'));?>:</p>
						<select id="Class" name="Class" class="form-control">
							<?php educare_get_options('Class', $Class);?>
						</select>

						<p><?php echo sprintf(__('Select %s', 'educare'), __('Year', 'educare'));?>:</p>
						<select id="Year" name="Year" class="fields">
							<?php educare_get_options('Year', $Year);?>
						</select>

						<p><?php echo sprintf(__('Select %s', 'educare'), __('Group', 'educare'));?>:</p>
						<select id="Group" name="Group" class="fields">
						<option value=""><?php echo sprintf(__('All %s', 'educare'), __('Group', 'educare'));?></option>
							<?php educare_get_options('Group', $Group);?>
						</select>

						<p><?php echo sprintf(__('Select %s', 'educare'), __('Condition', 'educare'));?>:</p>
						<select id="status" name="status" class="fields">
						<option value="passed" <?php selected( $status, 'passed' ); ?>><?php _e('Students have passed', 'educare')?></option>
						<option value="participated" <?php selected( $status, 'participated' ); ?>><?php _e('Participated in the exam', 'educare')?></option>
						</select>
					</div>

					<div>
						<p><?php echo sprintf(__('New %s', 'educare'), __('Class', 'educare'));?>:</p>
						<select id="Promoted_Class" name="Promoted_Class" class="form-control">
							<option value=""><?php echo sprintf(__('Select %s', 'educare'), __('Class', 'educare'));?></option>
							<?php educare_get_options('Class', $Promoted_Class);?>
						</select>

						<p><?php echo sprintf(__('New %s', 'educare'), __('Year', 'educare'));?>:</p>
						<select id="Promoted_Year" name="Promoted_Year" class="fields">
						<option value=""><?php echo sprintf(__('Select %s', 'educare'), __('Year', 'educare'));?></option>
							<?php educare_get_options('Year', $Promoted_Year);?>
						</select>

						<p><?php echo sprintf(__('New %s', 'educare'), __('Group', 'educare'));?>:</p>
						<select id="Promoted_Group" name="Promoted_Group" class="fields">
						<option value=""><?php echo sprintf(__('Select %s', 'educare'), __('Group', 'educare'));?></option>
							<?php educare_get_options('Group', $Promoted_Group);?>
						</select>

						<p><?php _e('Requred condition ', 'educare');?>:</p>
						<select id="Promoted_Exam" name="Promoted_Exam" class="fields">
							<option value=""><?php _e('Not required', 'educare');?></option>
							<option value="all" disabled><?php echo sprintf(__('All %s', 'educare'), __('Exam', 'educare'));?></option>
							<?php educare_get_options('Exam', $Promoted_Exam);?>
						</select>
					</div>
				</div>
				
				<p><input type="hidden" name="old_data" value="off"></p>
				<p><input type="checkbox" name="old_data" value="on" <?php checked($old_data, 'on' );?>> <?php _e('Keep old (Class) data', 'educare');?></p>
				<p class="description"><?php esc_html_e('When checked, previous class rows are kept and marked as already moved so they cannot be promoted again.', 'educare'); ?></p>

				<?php
				// Nonce for this form
				$nonce = wp_create_nonce( 'educare_promote_nonce' );
				echo '<input type="hidden" name="nonce" value="'.esc_attr($nonce).'">';
				?>

				<div id="student-selection-container" style="display:none;margin-top:15px;">
					<p><span id="selected-count"></span></p>
					<p class="student-selection-actions">
						<button type="button" id="select-all-students" class="button"><?php esc_html_e('Select all', 'educare'); ?></button>
						<button type="button" id="deselect-all-students" class="button"><?php esc_html_e('Deselect all', 'educare'); ?></button>
					</p>
					<div id="students-list"></div>
				</div>

				<p class="promote-actions" style="margin-top:15px;">
					<button type="button" id="preview-students" class="educare_button"><?php esc_html_e('Preview', 'educare'); ?></button>
					<input type="submit" id="promote" name="promote" class="educare_button" value="&#xf118 Promote">
					<button type="button" id="backfill-promoted-status" class="button"><?php esc_html_e('Mark already-moved students', 'educare'); ?></button>
				</p>
				<p class="description"><?php esc_html_e('Use “Mark already-moved students” once to stamp older class copies as promoted. History and results are kept.', 'educare'); ?></p>
				<div id="backfill-promote-msgs" style="margin-top:10px;"></div>

			</div>
		</form>
	</div>
	<?php
}



/**
 * AJAX: student list matching current Promotion filters (for Preview button).
 *
 * @since 1.4.0
 * @return void
 */
function educare_preview_promote_students() {
	educare_check_access('performance');
	educare_verify_nonce('educare_crud_data');

	if (!isset($_POST['form_data']) || $_POST['form_data'] === '') {
		wp_send_json_error(array('message' => __('Missing form data.', 'educare')));
	}

	wp_parse_str(wp_unslash($_POST['form_data']), $_POST);

	$requred = array(
		'Class',
		'Year',
	);

	$Class = $Year = $Group = '';

	foreach ($_POST as $key => $val) {
		if (is_array($val)) {
			continue;
		}
		$$key = sanitize_text_field(wp_unslash($val));
	}

	unset($_POST['status'], $_POST['promote']);

	if (!empty($Group)) {
		$requred[] = 'Group';
	} else {
		unset($_POST['Group']);
	}

	if (empty($Class) || empty($Year)) {
		wp_send_json_error(array('message' => __('Class and Year are required.', 'educare')));
	}

	$requred_fields = educare_combine_fields($requred, '', '', true);
	$roster = educare_get_promote_roster($requred_fields, true);

	$list = array();

	foreach ($roster['active'] as $print) {
		$list[] = array(
			'id'            => isset($print->id) ? (int) $print->id : 0,
			'name'          => isset($print->Name) ? (string) $print->Name : '',
			'roll_no'       => isset($print->Roll_No) ? (string) $print->Roll_No : '',
			'regi_no'       => isset($print->Regi_No) ? (string) $print->Regi_No : '',
			'class'         => isset($print->Class) ? (string) $print->Class : '',
			'group'         => isset($print->Group) ? (string) $print->Group : '',
			'eligible'      => true,
			'already_moved' => false,
			'moved_to'      => '',
			'note'          => '',
		);
	}

	foreach ($roster['promoted'] as $print) {
		$moved_to = '';
		$lineage_id = !empty($print->Student_ID) ? $print->Student_ID : (isset($print->id) ? $print->id : 0);
		$current = educare_resolve_current_enrollment($lineage_id);
		if ($current && !empty($current->Class)) {
			$moved_to = (string) $current->Class;
			if (!empty($current->Year)) {
				$moved_to .= ' (' . $current->Year . ')';
			}
		}

		$note = $moved_to
			? sprintf(__('Already moved to %s', 'educare'), $moved_to)
			: __('Already moved', 'educare');

		$list[] = array(
			'id'            => isset($print->id) ? (int) $print->id : 0,
			'name'          => isset($print->Name) ? (string) $print->Name : '',
			'roll_no'       => isset($print->Roll_No) ? (string) $print->Roll_No : '',
			'regi_no'       => isset($print->Regi_No) ? (string) $print->Regi_No : '',
			'class'         => isset($print->Class) ? (string) $print->Class : '',
			'group'         => isset($print->Group) ? (string) $print->Group : '',
			'eligible'      => false,
			'already_moved' => true,
			'moved_to'      => $moved_to,
			'note'          => $note,
		);
	}

	$eligible_count = count($roster['active']);
	$moved_count = count($roster['promoted']);

	wp_send_json_success(array(
		'students'      => $list,
		'total'         => $eligible_count + $moved_count,
		'eligible'      => $eligible_count,
		'already_moved' => $moved_count,
	));
}

add_action('wp_ajax_educare_preview_promote_students', 'educare_preview_promote_students');

/**
 * AJAX: one-time backfill of Status=promoted for older duplicate enrollments.
 *
 * Always returns JSON (never HTML) so admin-ajax clients can show real errors.
 *
 * @return void
 */
function educare_ajax_backfill_promoted_status() {
	$can_access = current_user_can('manage_options')
		|| current_user_can('access_educare_performance')
		|| (function_exists('educare_user_can_access_admin_page') && educare_user_can_access_admin_page('educare-performance'));

	if (!$can_access) {
		wp_send_json_error(array(
			'message' => __('Sorry, you are not allowed to access this page.', 'educare'),
		), 403);
	}

	if (!check_ajax_referer('educare_crud_data', 'nonce', false)) {
		wp_send_json_error(array(
			'message' => __('Invalid request. Please refresh the page and try again.', 'educare'),
		), 403);
	}

	try {
		$result = educare_backfill_promoted_enrollment_status();
	} catch (Throwable $e) {
		if (defined('WP_DEBUG') && WP_DEBUG) {
			error_log('Educare backfill promoted status failed: ' . $e->getMessage());
		}
		wp_send_json_error(array(
			'message' => __('Could not mark already-moved students due to a server error.', 'educare'),
		), 500);
	}

	if (defined('WP_DEBUG') && WP_DEBUG) {
		error_log(sprintf(
			'Educare backfill promoted status: groups=%d updated=%d kept=%d',
			(int) $result['groups'],
			(int) $result['updated'],
			(int) $result['kept']
		));
	}

	wp_send_json_success(array(
		'message' => sprintf(
			/* translators: 1: groups processed, 2: rows stamped promoted, 3: current rows kept */
			__('Processed %1$d student groups. Marked %2$d older rows as already moved. Kept %3$d current enrollments.', 'educare'),
			(int) $result['groups'],
			(int) $result['updated'],
			(int) $result['kept']
		),
		'groups'  => (int) $result['groups'],
		'updated' => (int) $result['updated'],
		'kept'    => (int) $result['kept'],
	));
}

add_action('wp_ajax_educare_backfill_promoted_status', 'educare_ajax_backfill_promoted_status');

/** 
 * Ajax response for promote students form
 * 
 * @since 1.4.0
 * @last-update 1.4.0
 * 
 * @return mixed
 */
function educare_proccess_promote_students() {
	$selected_students = null;
	if (isset($_POST['selected_students']) && is_array($_POST['selected_students'])) {
		$selected_students = wp_unslash($_POST['selected_students']);
	}

	if (!isset($_POST['form_data'])) {
		educare_show_msg(__('Missing form data.', 'educare'), false);
		die;
	}

	$_POST['form_data'] = stripslashes(wp_unslash($_POST['form_data']));
	wp_parse_str($_POST['form_data'], $_POST);

	if (is_array($selected_students)) {
		$_POST['selected_students'] = array_values(array_unique(array_filter(array_map('absint', $selected_students))));
	}

	$_POST['promote'] = true;
	educare_promote_students();
	die;
}

add_action('wp_ajax_educare_proccess_promote_students', 'educare_proccess_promote_students');



/**
 * Check user access based on capabilities.
 *
 * This function checks if the current logged-in user has the required capabilities to access a specific feature or page.
 * It takes an array of capabilities as a parameter and verifies whether the user has the necessary permissions.
 * If the user does not have the required capabilities, an error message is displayed, and the script execution is terminated.
 *
 * @param array $capabilities An array of capabilities required to access the feature or page.
 * @return void
 */
function educare_check_access($capabilities) {
	// WP admins can open Educare screens via manage_options; keep AJAX in sync.
	if (current_user_can('manage_options')) {
		return;
	}

	$page_slug = 'educare-' . str_replace('_', '-', sanitize_key($capabilities));
	if (function_exists('educare_user_can_access_admin_page') && educare_user_can_access_admin_page($page_slug)) {
		return;
	}

	if (!current_user_can( 'access_educare_'.$capabilities )) {
		if (wp_doing_ajax()) {
			wp_send_json_error(array(
				'message' => __('Sorry, you are not allowed to access this page.', 'educare'),
			), 403);
		}
		echo educare_guide_for('Sorry, you are not allowed to access this page. Because, your behaviour look like a hacker!', '', false);
		die;
	}
}



/**
 * Retrieve all functions hooked to a specific action.
 *
 * Usage
 * $action_name = 'educare_results_card_template';
 * $hooked_functions = educare_get_hooked_functions($action_name);
 * 
 * Display hooked functions
 * echo '<pre>';
 * print_r($hooked_functions);
 * echo '</pre>';

 * This function retrieves all functions hooked to a specific WordPress action. It accesses the global
 * `$wp_filter` variable to get the list of hooked functions for the provided action name. The function
 * returns an array of hooked functions or, if the `$only_function` parameter is set to `true`, it returns
 * an array containing only the names of the hooked functions without any additional information.
 *
 * @param string  $action_name   The name of the WordPress action to retrieve hooked functions for.
 * @param boolean $only_function Optional. Whether to return only the names of the hooked functions. Default is `false`.
 * @return array An array of hooked functions or their names.
 */
function educare_get_hooked_functions($action_name, $only_function = false) {
  global $wp_filter;
  
  $hooked_functions = array();
  
  // Check if the action has hooks
  if (isset($wp_filter[$action_name]) && !empty($wp_filter[$action_name])) {
    $hooked_functions = $wp_filter[$action_name];
  }

	if ($only_function) {
		$hooked_functions_all = array();
		$i = 0;

		foreach ($hooked_functions as $priority => $callbacks) {
			foreach ($callbacks as $callback) {
				$function_name = '';
				$is_class_method = is_array($callback['function']) && is_object($callback['function'][0]);
				
				// Get the function name or class method name
				if ($is_class_method) {
					$function_name = get_class($callback['function'][0]) . '->' . $callback['function'][1];
				} else {
					$function_name = $callback['function'];
				}

				$hooked_functions_all[$i++] = $function_name;

			}
		}

		return $hooked_functions_all;
	}
  
  return $hooked_functions;
}



/**
 * Displays a list of available template options for a specific template type.
 *
 * usage:
 * educare_show_template('educare_results_card_template');
 * 
 * This function generates and displays a list of available template options for a given template type. It is typically used
 * in the admin panel to allow users to select a template for a specific purpose. The function retrieves hooked functions for
 * the provided template type, retrieves template information such as title and thumbnail from these functions, and generates
 * image radio buttons for each template option. Users can then select the desired template option from the list.
 *
 * @param string $template The template type to display options for.
 * @return void
 */
function educare_show_template($template = 'educare_results_card_template') {
	$template_for = sanitize_text_field( str_replace('educare_', '', $template) );

	echo '<div class="template_list">
	<div class="center">
		<b>'.esc_html__(ucwords(str_replace('_', ' ', $template_for)), 'educare').'</b>
		<br><small>'.sprintf(__('You can find more template from <a href="%s" target="_blank">Here</a>', 'educare'), 'https://fixbd.net').'</small>
	</div><br>
	
	<div class="radio-container">';

	// Replace with the action name you want to retrieve hooked functions for
	$hooked_functions = educare_get_hooked_functions($template);
	// Loop through hooked functions and generate image radio buttons
	// Check active template
	$active_template = educare_check_status($template_for);
	
	foreach ($hooked_functions as $priority => $callbacks) {
		foreach ($callbacks as $callback) {
			$function_name = '';
			$is_class_method = is_array($callback['function']) && is_object($callback['function'][0]);
			
			// Get the function name or class method name
			if ($is_class_method) {
				$function_name = get_class($callback['function'][0]) . '->' . $callback['function'][1];
			} else {
				$function_name = $callback['function'];
			}
			
			// Template details
			$template_info = $function_name('', true);
			if (is_array($template_info)) {
				// get title from hoocked function
				$template_title = key_exists('title', $template_info) ? $template_info['title'] : $function_name;
				// get thumbnail from hoocked function
				$template_thumbnail = key_exists('thumbnail', $template_info) ? $template_info['thumbnail'] : EDUCARE_TEMPLATE_THUMBNAIL;
			} else {
				// get title from hoocked function
				$template_title = $function_name;
				// get thumbnail from hoocked function
				$template_thumbnail = EDUCARE_TEMPLATE_THUMBNAIL;
			}
			
			// Output the image radio button with the function name as the value
			echo '<input type="radio" id="' . esc_attr($function_name) . '" name="' . esc_attr($template_for) . '" value="' . esc_attr($function_name) . '" '.checked($function_name, $active_template, false).'>';
			echo '<label class="template-info-container" for="' . esc_attr($function_name) . '">
				<img class="template-img" src="'.esc_url($template_thumbnail).'" alt="' . esc_attr($template_title) . '">
				<div class="template-details">
					<div class="template-info">
						<b>'.esc_html__( str_replace('_',  ' ', $template_title), 'educare' ).'</b>
						<p>'.__('INSTALLED', 'educare').'</p>
					</div>
				</div>
			</label>';
		}
	}

	// show premium template for results card
	/*
	if ($template_for == 'results_card_template') {
		if ($function_name != 'educare_modern_template') {
			?>
			<input type="radio" id="educare_modern_template" name="<?php echo esc_attr($template_for);?>" value="educare_modern_template" disabled>
			<label class="template-info-container" for="educare_modern_template">
				<img class="template-img" src="<?php echo esc_url(EDUCARE_URL . 'assets/img/modern-template.png'); ?>" alt="educare_modern_template">
				<div class="template-details">
					<div class="template-info">
						<b>Modern Template</b>
						<p style="color: yellow;">PREMIUM</p>
						<div class="button">Download Demo</div>
					</div>
				</div>
			</label>
			<?php
		}
	}
	*/

	echo '</div></div>';
}



/**
 * Change event thought Ajax request
 */
function educare_change_event() {
	// parses query strings and sets the parsed values into the $_GET array.
	wp_parse_str($_POST['form_data'], $_GET);
	educare_show_attendance(13);
	die;
}

add_action('wp_ajax_nopriv_educare_change_event', 'educare_change_event');
add_action('wp_ajax_educare_change_event', 'educare_change_event');



/**
 *  Function to sort array by key
* @since 1.4.2
 * @last-update 1.4.2
 * 
 * @param $array array for sort
 * @param $sort_key specific key for sort
 * @return str
 */
function educare_sort_array_by_key($array, $sort_key) {
  // Find all unique keys across all sub-arrays
  $allKeys = array();
  foreach ($array as $item) {
      $allKeys = array_merge($allKeys, array_keys($item));
  }
  $allKeys = array_unique($allKeys);

  // Loop through each sub-array and add missing keys with empty values
  foreach ($array as &$item) {
    foreach ($allKeys as $key) {
      if (!isset($item[$key])) {
        $item[$key] = 0;
      }
    }
  }

  $key_array = array_column($array, $sort_key);
  //or SORT_ASC or SORT_DESC
  array_multisort($key_array, SORT_DESC, $array); 
  return $array;
}



/**
 * Generates an encryption key for the Educare system.
 *
 * @return array An array containing the generated encryption key and its salt value.
 */
function educare_encryption_key() {
  // Generate a unique salt value
  $salt = random_bytes(16);
  
  // Derive a key from the salt using a key derivation function (e.g., PBKDF2)
  $passphrase = 'strong@care!';
  $key = openssl_pbkdf2($passphrase, $salt, 32, 10000, 'sha256');

  return array (
    'key' => $key,
    'salt' => base64_encode($salt)
  );
}



/**
 * Encrypts the given data using AES-256-GCM encryption.
 *
 * @param string $data The data to be encrypted.
 * @return string The encrypted data.
 */
function educare_encrypt_data($data) {
  $keyData = educare_encryption_key();
  $key = $keyData['key'];
  // Generate a random initialization vector (IV)
  $iv = random_bytes(12); // 96 bits

  // Encrypt the data using AES-256-GCM algorithm with associated data
  $encrypted = openssl_encrypt($data, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);

  // Combine the encrypted data, IV, and authentication tag into a single string
  $encryptedData = base64_encode($iv . $encrypted . $tag . $key);

  return $encryptedData;
}



/**
 * Decrypts the given encrypted data using AES-256-GCM decryption.
 *
 * @param string $encryptedData The encrypted data to be decrypted.
 * @return string The decrypted data.
 */
function educare_decrypt_data($encryptedData) {
	if ($encryptedData) {
		// Separate the IV, encrypted data, authentication tag, and key
		$decodedData = base64_decode($encryptedData);
		$iv = substr($decodedData, 0, 12); // Extract IV (96 bits)
		$encrypted = substr($decodedData, 12, -48); // Extract encrypted data
		$tag = substr($decodedData, -48, 16); // Extract authentication tag (128 bits)
		$key = substr($decodedData, -32); // Extract key (256 bits)
	
		// Decrypt the data using AES-256-GCM algorithm with associated data
		$decrypted = openssl_decrypt($encrypted, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);

		return $decrypted;
	} else {
		return false;
	}
  
}



/**
 * Verifies the nonce associated with a specific action before processing sensitive form submissions.
 *
 * The `educare_verify_nonce` function checks whether the submitted nonce is valid for the specified action
 * to prevent Cross-Site Request Forgery (CSRF) attacks. It is typically used in WordPress themes or plugins
 * when handling form submissions that require an additional layer of security.
 *
 * @param string $nonce (optional) A unique string representing the action or context for which the nonce was generated.
 * Default is 'educare_form_nonce' if not provided.
 * @param string $nonce_field for specific nonce field
 *
 * @return void The function displays an error message if the nonce is missing or invalid. Execution terminates
 * immediately after displaying the error, preventing further processing of the form submission.
 *
 * @example
 * Assuming you have defined your action (nonce) name as 'my_custom_action'
 * educare_verify_nonce('my_custom_action');
 *
 * Your form submission processing code comes here
 * ...
 */
function educare_verify_nonce($nonce = 'educare_form_nonce', $nonce_field = 'nonce', $get_method = false) {
	$nonce = sanitize_text_field( $nonce );
	$nonce_field = sanitize_text_field( $nonce_field );

	$method = $_POST;

	if ($get_method) {
		$method = $_GET;
	}

	// check_ajax_referer( 'educare_form_nonce', 'nonce' );
	if ( ! isset( $method[$nonce_field] ) || ! wp_verify_nonce( $method[$nonce_field], $nonce ) ) {
    // Nonce is not valid, handle error or unauthorized access
		echo educare_show_msg('Invalid Request', false);
		die;
	}
}

/**
 * Determine if the current user can access comprehensive search filters on front-end shortcodes.
 */
function educare_can_access_comprehensive_filters() {
    if (current_user_can('manage_options') || current_user_can('administrator') || current_user_can('educare_examadmin') || current_user_can('manage_educare_exams')) {
        return true;
    }
    $caps = array(
        'view_educare_results',
        'edit_educare_results',
        'view_educare_marksheets',
        'edit_educare_marksheets',
        'manage_educare_marks',
        'access_educare_all_results',
        'manage_educare_exams',
    );
    foreach ($caps as $cap) {
        if (current_user_can($cap)) {
            return true;
        }
    }
    if (function_exists('educare_is_restricted_user') && educare_is_restricted_user()) {
        return true;
    }
    return false;
}

/**
 * Determine if current user can edit data in a given context (e.g., 'results', 'marksheet').
 */
function educare_can_edit_data($context = '') {
    // Super admins/admins
    if (current_user_can('manage_options') || current_user_can('administrator')) {
        return true;
    }

    // Principals: allow principal-specific edits only, not general results editing
    if (function_exists('educare_is_principal') && educare_is_principal() && $context === 'results') {
        return false;
    }

    // Restricted users are allowed to edit marksheet/results per policy
    if (function_exists('educare_is_restricted_user') && educare_is_restricted_user()) {
        if ($context === 'marksheet' || $context === 'results' || $context === '') {
            return true;
        }
    }

    // Capability-based checks
    $caps = array(
        'edit_educare_results',
        'edit_educare_marksheets',
        'manage_educare_marks',
    );
    foreach ($caps as $cap) {
        if (current_user_can($cap)) {
            return true;
        }
    }

    return false;
}

/**
 * Determine if current user can delete data in given context
 */
function educare_can_delete_data($context = '') {
    if ( function_exists( 'educare_user_can_delete_records' ) ) {
        return educare_user_can_delete_records();
    }
    // Fallback when whitelist module is unavailable
    if (current_user_can('manage_options') || current_user_can('administrator')) {
        return true;
    }
    if (function_exists('educare_is_restricted_user') && educare_is_restricted_user()) {
        return false;
    }
    $caps = array(
        'delete_educare_results',
        'manage_educare_marks',
    );
    foreach ($caps as $cap) {
        if (current_user_can($cap)) {
            return true;
        }
    }
    return false;
}

/**
 * Determine if current user can add data in given context
 */
function educare_can_add_data($context = '') {
    // Admins can add
    if (current_user_can('manage_options') || current_user_can('administrator')) {
        return true;
    }
    // Restricted users: do not allow add (policy)
    if (function_exists('educare_is_restricted_user') && educare_is_restricted_user()) {
        return false;
    }
    // Capability-based add
    $map = array(
        'students' => 'add_educare_students',
        'teachers' => 'add_educare_teachers',
        'marksheet' => 'add_educare_marksheets',
        'marks' => 'add_educare_marksheets',
        'results' => 'add_educare_results',
        '' => 'add_educare_marksheets',
    );
    $cap = isset($map[$context]) ? $map[$context] : '';
    if ($cap && current_user_can($cap)) {
        return true;
    }
    return false;
}










function educare_show_school($selected = null, $field_name = 'School') {
	$school = educare_get_data('School');
	$multi_school = educare_check_status('School', true);
	
	if (current_user_can( 'administrator' ) && $multi_school) {
		echo '<div class="select-school">';
			echo '<p>'.__('Select School', 'educare').':</p>';
			echo '<select name="'.esc_attr($field_name).'">';
				echo '<option value="">'.__('All', 'educare').'</option>';

				if ($school) {
					foreach ($school as $name) {
						echo '<option value="'.esc_attr($name).'" '.selected($selected, esc_attr($name), false).'>'.esc_html($name).'</option>';
					}
				}
			echo '</select>';
		echo '</div>';
	}
}


function educare_show_school_admin($selected = null, $field_name = 'School') {
	$school = educare_get_data('School');
	$multi_school = educare_check_status('School', true);
	
	if (current_user_can( 'administrator' ) && $multi_school) {
		echo '<table class="form-table" role="presentation">
		<tbody><tr class="user-user-login-wrap">
			<th><label for="'.esc_attr($field_name).'">'.__('Select School', 'educare').':</label></th>
			<td>';
				
				echo '<select name="'.esc_attr($field_name).'" id="'.esc_attr($field_name).'">';
					echo '<option value="">'.__('All', 'educare').'</option>';
					if ($school) {
						foreach ($school as $name) {
							echo '<option value="'.esc_attr($name).'" '.selected($selected, esc_attr($name), false).'>'.esc_html($name).'</option>';
						}
					}
				echo '</select>';

				echo '<p class="description">Select school wise admin (User roles must be Educare Admin)</p>';

			echo '</td>
		</tr><t/body></table>';
	}
}





function display_custom_user_field($user) {
	$school = '';

	if (is_object($user)) {
		$school = get_user_meta($user->ID, 'School', true);
	}
	
	educare_show_school_admin($school);
}

add_action('user_new_form', 'display_custom_user_field');
add_action('edit_user_profile', 'display_custom_user_field');

function save_custom_user_field($user_id) {
	if (isset($_POST['School'])) {
		update_user_meta($user_id, 'School', sanitize_text_field($_POST['School']));
	}
}

add_action('user_register', 'save_custom_user_field');
add_action('edit_user_profile_update', 'save_custom_user_field');



if (!function_exists('educare_force_login')) {
  function educare_force_login() {
    global $post;
    
    if (!is_user_logged_in()) {
      auth_redirect();
    }
  }
}

function educare_is_associative_array($array) {
	return count(array_filter(array_keys($array), 'is_string')) > 0;
}


/**
 * Check if the current user can access principal fields
 * 
 * This function checks if the current user has the principal role or principal capabilities
 * to access and edit principal remarks and signature fields.
 * 
 * @return bool True if user can access principal fields, false otherwise
 */
function educare_can_access_principal_fields() {
	// Check if user has the principal role
	if (educare_is_principal()) {
		return true;
	}
	
	// Check if user has principal capabilities
	if (current_user_can('educare_principal') || current_user_can('manage_educare_principal')) {
		return true;
	}
	
	// Check if user has the educare_principal role
	$user = wp_get_current_user();
	if (in_array('educare_principal', $user->roles)) {
		return true;
	}
	
	return false;
}


/**
 * Check if the current user is a principal
 * 
 * This function checks if the current user has the principal role or capabilities
 * 
 * @return bool True if user is a principal, false otherwise
 */
function educare_is_principal() {
	// Check if user has the principal role
	$user = wp_get_current_user();
	if (in_array('educare_principal', $user->roles)) {
		return true;
	}
	
	// Check if user has principal capabilities
	if (current_user_can('educare_principal') || current_user_can('manage_educare_principal')) {
		return true;
	}
	
	return false;
}


/**
 * Create principal role if it doesn't exist
 * 
 * This function creates the educare_principal role with appropriate capabilities
 * 
 * @return bool True if role was created or already exists, false otherwise
 */
function educare_create_principal_role_if_not_exists() {
	// Check if role already exists
	if (get_role('educare_principal')) {
		return true;
	}
	
	// Create the principal role
	$result = add_role(
		'educare_principal',
		'Educare Principal',
		array(
			'read' => true,
			'edit_educare_results' => true,
			'educare_principal' => true,
			'manage_educare_principal' => true,
		)
	);
	
	return $result !== null;
}


/**
 * Grant principal capabilities to a user
 * 
 * This function grants principal capabilities to a specific user
 * 
 * @param string $username The username to grant capabilities to
 * @return bool True if capabilities were granted, false otherwise
 */
function educare_grant_principal_capabilities($username) {
	$user = get_user_by('login', $username);
	
	if (!$user) {
		return false;
	}
	
	// Grant principal capabilities
	$user->add_cap('educare_principal');
	$user->add_cap('manage_educare_principal');
	$user->add_cap('edit_educare_results');
	
	return true;
}


/**
 * Revoke principal capabilities from a user
 * 
 * This function revokes principal capabilities from a specific user
 * 
 * @param string $username The username to revoke capabilities from
 * @return bool True if capabilities were revoked, false otherwise
 */
function educare_revoke_principal_capabilities($username) {
	$user = get_user_by('login', $username);
	
	if (!$user) {
		return false;
	}
	
	// Revoke principal capabilities
	$user->remove_cap('educare_principal');
	$user->remove_cap('manage_educare_principal');
	
	return true;
}

/**
 * Load Educare templates on-demand to prevent activation output issues
 * 
 * This function loads the template files only when they're actually needed,
 * rather than during plugin activation which can cause "unexpected output" errors.
 * 
 * @since 3.4.9
 * @return void
 */
function educare_load_templates() {
	// Only load templates if they haven't been loaded yet
	if (!function_exists('educare_get_template_data')) {
		require_once(EDUCARE_TEMP.'template-functions.php');
	}
}

// Hook template loading to appropriate WordPress actions
add_action('init', 'educare_load_templates');
add_action('wp_loaded', 'educare_load_templates');
add_action('admin_init', 'educare_load_templates');