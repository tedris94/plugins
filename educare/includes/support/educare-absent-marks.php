<?php
/**
 * Absent mark helpers (ABS).
 *
 * Teachers may enter ABS / Abs / Absent / AB in score cells. Stored as "ABS".
 * Display shows ABS; calculations treat ABS as 0 so the subject still counts
 * toward the class subject load and pupil average denominator.
 *
 * @package Educare
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether a raw mark value means absent.
 *
 * @param mixed $value Stored or posted mark.
 * @return bool
 */
function educare_is_absent_mark( $value ) {
	if ( $value === null || $value === false ) {
		return false;
	}
	$norm = strtoupper( trim( (string) $value ) );
	if ( $norm === '' ) {
		return false;
	}
	$norm = preg_replace( '/[^A-Z]/', '', $norm );
	return in_array( $norm, array( 'ABS', 'AB', 'ABSENT' ), true );
}

/**
 * Normalize a single mark for storage: ABS, numeric string, or empty.
 *
 * @param mixed $value Raw mark.
 * @return string
 */
function educare_normalize_mark_value( $value ) {
	if ( $value === null || $value === false ) {
		return '';
	}
	if ( is_string( $value ) ) {
		$value = trim( $value );
	}
	if ( $value === '' ) {
		return '';
	}
	if ( educare_is_absent_mark( $value ) ) {
		return 'ABS';
	}
	if ( is_numeric( $value ) ) {
		return (string) $value;
	}
	return '';
}

/**
 * Convert a mark to a float for calculations.
 *
 * @param mixed $value Mark value.
 * @return float|null Null when empty / not entered; 0.0 for ABS; otherwise the number.
 */
function educare_mark_to_float( $value ) {
	if ( $value === null || $value === false ) {
		return null;
	}
	if ( is_string( $value ) && trim( $value ) === '' ) {
		return null;
	}
	if ( educare_is_absent_mark( $value ) ) {
		return 0.0;
	}
	if ( is_numeric( $value ) ) {
		return (float) $value;
	}
	return null;
}

/**
 * Whether a mark cell has an entered value (numeric or ABS).
 *
 * @param mixed $value Mark value.
 * @return bool
 */
function educare_mark_has_entry( $value ) {
	return educare_mark_to_float( $value ) !== null;
}

/**
 * Display string for a mark cell.
 *
 * @param mixed $value Mark value.
 * @return string ABS, numeric string, or empty.
 */
function educare_format_mark_display( $value ) {
	if ( educare_is_absent_mark( $value ) ) {
		return 'ABS';
	}
	if ( $value === null || $value === false ) {
		return '';
	}
	if ( is_string( $value ) && trim( $value ) === '' ) {
		return '';
	}
	if ( is_numeric( $value ) ) {
		return (string) $value;
	}
	return '';
}

/**
 * Summarise CA + exam components for one subject.
 *
 * @param object|array|null $fields Subject fields.
 * @param array             $ca_keys CA component keys.
 * @param string            $exam_key Exam key.
 * @return array{
 *   ca_total: float,
 *   exam: float,
 *   total: float,
 *   has_entry: bool,
 *   has_numeric: bool,
 *   has_absent: bool,
 *   all_absent: bool,
 *   ca_all_absent: bool,
 *   exam_absent: bool,
 *   ca_display: string,
 *   exam_display: string,
 *   total_display: string
 * }
 */
function educare_subject_fields_summary( $fields, $ca_keys = array( 'term1', 'term2', 'term3' ), $exam_key = 'exam' ) {
	$out = array(
		'ca_total'       => 0.0,
		'exam'           => 0.0,
		'total'          => 0.0,
		'has_entry'      => false,
		'has_numeric'    => false,
		'has_absent'     => false,
		'all_absent'     => false,
		'ca_all_absent'  => false,
		'exam_absent'    => false,
		'ca_display'     => '',
		'exam_display'   => '',
		'total_display'  => '',
	);

	if ( is_object( $fields ) ) {
		$fields = (array) $fields;
	}
	if ( ! is_array( $fields ) ) {
		return $out;
	}

	$ca_entered   = 0;
	$ca_absent_n  = 0;
	$ca_numeric_n = 0;

	foreach ( $ca_keys as $key ) {
		if ( ! array_key_exists( $key, $fields ) ) {
			continue;
		}
		$raw = $fields[ $key ];
		if ( ! educare_mark_has_entry( $raw ) ) {
			continue;
		}
		$out['has_entry'] = true;
		$ca_entered++;
		if ( educare_is_absent_mark( $raw ) ) {
			$out['has_absent'] = true;
			$ca_absent_n++;
		} else {
			$out['has_numeric'] = true;
			$ca_numeric_n++;
			$out['ca_total'] += (float) educare_mark_to_float( $raw );
		}
	}

	$exam_raw = null;
	if ( array_key_exists( $exam_key, $fields ) ) {
		$exam_raw = $fields[ $exam_key ];
	} elseif ( array_key_exists( 'Exam', $fields ) ) {
		$exam_raw = $fields['Exam'];
	}

	if ( educare_mark_has_entry( $exam_raw ) ) {
		$out['has_entry'] = true;
		if ( educare_is_absent_mark( $exam_raw ) ) {
			$out['has_absent']  = true;
			$out['exam_absent'] = true;
			$out['exam']        = 0.0;
		} else {
			$out['has_numeric'] = true;
			$out['exam']        = (float) educare_mark_to_float( $exam_raw );
		}
	}

	$out['total'] = $out['ca_total'] + $out['exam'];

	$out['ca_all_absent'] = ( $ca_entered > 0 && $ca_absent_n === $ca_entered && $ca_numeric_n === 0 );
	$out['all_absent']    = $out['has_entry'] && ! $out['has_numeric'] && $out['has_absent'];

	if ( $ca_entered > 0 ) {
		$out['ca_display'] = $out['ca_all_absent'] ? 'ABS' : (string) ( $out['ca_total'] == (int) $out['ca_total'] ? (int) $out['ca_total'] : $out['ca_total'] );
	}
	$out['exam_display'] = educare_format_mark_display( $exam_raw );

	if ( $out['has_entry'] ) {
		if ( $out['all_absent'] ) {
			$out['total_display'] = 'ABS';
		} else {
			$out['total_display'] = (string) ( $out['total'] == (int) $out['total'] ? (int) $out['total'] : round( $out['total'], 2 ) );
		}
	}

	return $out;
}

/**
 * Normalize all mark-like values inside a Subject map (array form).
 *
 * @param array $subjects Subject name => fields.
 * @return array
 */
function educare_normalize_subject_marks_map( $subjects ) {
	if ( ! is_array( $subjects ) ) {
		return $subjects;
	}
	$mark_keys = array( 'term1', 'term2', 'term3', 'term4', 'exam', 'Exam', 'marks', 'ca_total', 'total', 'First_Term_100', 'Second_Term_100' );
	foreach ( $subjects as $subject => $fields ) {
		if ( ! is_array( $fields ) ) {
			continue;
		}
		foreach ( $mark_keys as $key ) {
			if ( ! array_key_exists( $key, $fields ) ) {
				continue;
			}
			$fields[ $key ] = educare_normalize_mark_value( $fields[ $key ] );
		}
		$subjects[ $subject ] = $fields;
	}
	return $subjects;
}

/**
 * HTML attributes for mark inputs that must accept numbers or ABS.
 *
 * @param string $configured_type Field type from settings (usually number).
 * @return array{type: string, attrs: string}
 */
function educare_mark_input_type_attrs( $configured_type = 'number' ) {
	if ( $configured_type === 'number' ) {
		return array(
			'type'  => 'text',
			'attrs' => ' inputmode="decimal" placeholder="' . esc_attr__( 'e.g. 20 or ABS', 'educare' ) . '" title="' . esc_attr__( 'Enter a score or ABS if the pupil was absent', 'educare' ) . '"',
		);
	}
	return array(
		'type'  => $configured_type,
		'attrs' => '',
	);
}

/**
 * Whether a subject has any current-term CA/exam entry (score or ABS).
 *
 * @param object|array $fields Subject fields.
 * @return bool
 */
function educare_subject_has_current_term_entry( $fields ) {
	if ( is_object( $fields ) ) {
		$fields = (array) $fields;
	}
	if ( ! is_array( $fields ) ) {
		return false;
	}
	foreach ( array( 'term1', 'term2', 'term3', 'term4', 'exam', 'Exam' ) as $key ) {
		if ( array_key_exists( $key, $fields ) && educare_mark_has_entry( $fields[ $key ] ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Whether a subject has prior-term history (1st/2nd term totals).
 *
 * @param object|array $fields Subject fields.
 * @return bool
 */
function educare_subject_has_prior_term_entry( $fields ) {
	if ( is_object( $fields ) ) {
		$fields = (array) $fields;
	}
	if ( ! is_array( $fields ) ) {
		return false;
	}
	foreach ( array( 'First_Term_100', 'Second_Term_100' ) as $key ) {
		if ( array_key_exists( $key, $fields ) && educare_mark_has_entry( $fields[ $key ] ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Fill empty current-term cells with ABS when the pupil already has other
 * current-term scores and this subject has prior-term history (missed papers).
 *
 * @param object|array $subjects Decoded Subject map.
 * @return object|array
 */
function educare_apply_implicit_absent_marks_to_subjects( $subjects ) {
	$as_object = is_object( $subjects );
	if ( $as_object ) {
		$subjects = json_decode( wp_json_encode( $subjects ), true );
	}
	if ( ! is_array( $subjects ) || empty( $subjects ) ) {
		return $as_object ? (object) array() : $subjects;
	}

	$has_any_current = false;
	foreach ( $subjects as $fields ) {
		if ( educare_subject_has_current_term_entry( $fields ) ) {
			$has_any_current = true;
			break;
		}
	}
	if ( ! $has_any_current ) {
		return $as_object ? json_decode( wp_json_encode( $subjects ) ) : $subjects;
	}

	$current_keys = array( 'term1', 'term2', 'term3', 'exam' );
	foreach ( $subjects as $subject => $fields ) {
		if ( ! is_array( $fields ) ) {
			continue;
		}
		if ( educare_subject_has_current_term_entry( $fields ) ) {
			continue;
		}
		if ( ! educare_subject_has_prior_term_entry( $fields ) ) {
			continue;
		}
		foreach ( $current_keys as $key ) {
			if ( ! array_key_exists( $key, $fields ) || $fields[ $key ] === '' || $fields[ $key ] === null ) {
				$fields[ $key ] = 'ABS';
			}
		}
		$subjects[ $subject ] = $fields;
	}

	return $as_object ? json_decode( wp_json_encode( $subjects ) ) : $subjects;
}

/**
 * Max score allowed for a grade-sheet field, from Card Settings subtitle (e.g. "20%").
 *
 * Only applies to manual numeric fields. Auto/select/text fields return null.
 *
 * @param array|object $term_info Field config from results_card template.
 * @return float|null
 */
function educare_parse_mark_field_max( $term_info ) {
	if ( is_object( $term_info ) ) {
		$term_info = (array) $term_info;
	}
	if ( ! is_array( $term_info ) ) {
		return null;
	}
	if ( isset( $term_info['auto'] ) && $term_info['auto'] === 'on' ) {
		return null;
	}
	if ( isset( $term_info['type'] ) && $term_info['type'] !== 'number' ) {
		return null;
	}

	$subtitle = isset( $term_info['subtitle'] ) ? (string) $term_info['subtitle'] : '';
	if ( $subtitle === '' ) {
		return null;
	}

	if ( preg_match( '/(\d+(?:\.\d+)?)\s*%/', $subtitle, $matches ) ) {
		return (float) $matches[1];
	}

	return null;
}

/**
 * HTML attributes for max-mark validation on editable mark inputs.
 *
 * @param array|object $term_info Field config.
 * @return string Attribute string (leading space when non-empty).
 */
function educare_mark_field_max_attrs( $term_info ) {
	$max = educare_parse_mark_field_max( $term_info );
	if ( $max === null ) {
		return '';
	}

	if ( is_object( $term_info ) ) {
		$term_info = (array) $term_info;
	}
	$title = isset( $term_info['title'] ) ? (string) $term_info['title'] : '';
	$hint  = sprintf(
		/* translators: 1: field title, 2: max mark */
		__( '%1$s must be between 0 and %2$s (as set in Card Settings). ABS is allowed.', 'educare' ),
		$title !== '' ? $title : __( 'This mark', 'educare' ),
		educare_format_mark_max_display( $max )
	);

	return sprintf(
		' min="0" max="%1$s" data-educare-max="%1$s" data-educare-field-title="%2$s" title="%3$s"',
		esc_attr( educare_format_mark_max_display( $max ) ),
		esc_attr( $title ),
		esc_attr( $hint )
	);
}

/**
 * Pretty-print a max mark (drop trailing .0).
 *
 * @param float|int $max Max value.
 * @return string
 */
function educare_format_mark_max_display( $max ) {
	$max = (float) $max;
	if ( floor( $max ) == $max ) {
		return (string) (int) $max;
	}
	return rtrim( rtrim( number_format( $max, 2, '.', '' ), '0' ), '.' );
}

/**
 * Whether a posted mark violates its max (or is negative).
 *
 * @param mixed     $value Mark value.
 * @param float|null $max  Allowed maximum.
 * @return bool True when invalid.
 */
function educare_mark_exceeds_max( $value, $max ) {
	if ( $max === null ) {
		return false;
	}
	if ( $value === null || $value === '' ) {
		return false;
	}
	if ( function_exists( 'educare_is_absent_mark' ) && educare_is_absent_mark( $value ) ) {
		return false;
	}
	$num = function_exists( 'educare_mark_to_float' ) ? educare_mark_to_float( $value ) : null;
	if ( $num === null ) {
		return false;
	}
	return ( $num < 0 || $num > (float) $max );
}

/**
 * Collect max-mark violations from a subject => fields map (edit results shape).
 *
 * @param array $subjects_map Subject key => term fields.
 * @return string[] Human-readable error lines.
 */
function educare_collect_mark_max_violations( $subjects_map ) {
	$errors = array();
	if ( ! is_array( $subjects_map ) || empty( $subjects_map ) ) {
		return $errors;
	}
	if ( ! function_exists( 'educare_get_template_data' ) ) {
		return $errors;
	}

	$terms = educare_get_template_data( 'fields', false );
	if ( ! is_array( $terms ) || empty( $terms ) ) {
		return $errors;
	}

	foreach ( $subjects_map as $subject => $fields ) {
		if ( ! is_array( $fields ) ) {
			continue;
		}
		foreach ( $fields as $term => $value ) {
			if ( $term === 'optional' || ! isset( $terms[ $term ] ) ) {
				continue;
			}
			$term_info = $terms[ $term ];
			$max       = educare_parse_mark_field_max( $term_info );
			if ( ! educare_mark_exceeds_max( $value, $max ) ) {
				continue;
			}
			$title     = isset( $term_info['title'] ) ? (string) $term_info['title'] : (string) $term;
			$entered   = function_exists( 'educare_format_mark_display' )
				? educare_format_mark_display( $value )
				: (string) $value;
			$errors[]  = sprintf(
				/* translators: 1: subject, 2: field title, 3: entered value, 4: max */
				__( '%1$s — %2$s: %3$s exceeds the maximum of %4$s.', 'educare' ),
				$subject,
				$title,
				$entered,
				educare_format_mark_max_display( $max )
			);
		}
	}

	return $errors;
}

/**
 * Validate a marks grid (student => subject => fields) against Card Settings maxes.
 *
 * @param array $marks_by_student Posted marks array.
 * @return string[] Error lines.
 */
function educare_collect_marks_grid_max_violations( $marks_by_student ) {
	$errors = array();
	if ( ! is_array( $marks_by_student ) ) {
		return $errors;
	}
	foreach ( $marks_by_student as $student_id => $subjects ) {
		if ( ! is_array( $subjects ) ) {
			continue;
		}
		$subject_errors = educare_collect_mark_max_violations( $subjects );
		foreach ( $subject_errors as $line ) {
			$errors[] = sprintf(
				/* translators: 1: student id, 2: violation message */
				__( 'Student #%1$s: %2$s', 'educare' ),
				(int) $student_id,
				$line
			);
		}
	}
	return $errors;
}

/**
 * Build an Educare error notice for mark-max violations, or empty string if valid.
 *
 * @param array $errors Violation lines.
 * @return string HTML message or empty.
 */
function educare_mark_max_violation_message( $errors ) {
	if ( empty( $errors ) ) {
		return '';
	}
	$list = '<ul style="margin:8px 0 0 18px;">';
	$shown = array_slice( $errors, 0, 12 );
	foreach ( $shown as $line ) {
		$list .= '<li>' . esc_html( $line ) . '</li>';
	}
	if ( count( $errors ) > 12 ) {
		$list .= '<li>' . esc_html(
			sprintf(
				/* translators: %d: remaining error count */
				__( '…and %d more.', 'educare' ),
				count( $errors ) - 12
			)
		) . '</li>';
	}
	$list .= '</ul>';

	return '<b>' . esc_html__( 'Mark validation failed', 'educare' ) . ':</b> '
		. esc_html__( 'Values cannot exceed the percentage set for each column in Card Settings (for example CA 1–3 at 20%).', 'educare' )
		. $list;
}
