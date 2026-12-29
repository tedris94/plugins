<?php
/**
 * Mark max validation from Card Settings percentage subtitles (e.g. CA 1 = 20%).
 *
 * @package Educare
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Max score allowed for a grade-sheet field, from Card Settings subtitle (e.g. "20%").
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
		__( '%1$s must be between 0 and %2$s (as set in Card Settings).', 'educare' ),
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
 * Convert a mark value to float when numeric; null when empty/non-numeric/ABS.
 *
 * @param mixed $value Mark value.
 * @return float|null
 */
function educare_mark_max_to_float( $value ) {
	if ( $value === null || $value === false ) {
		return null;
	}
	if ( is_string( $value ) ) {
		$value = trim( $value );
	}
	if ( $value === '' ) {
		return null;
	}
	$norm = strtoupper( preg_replace( '/[^A-Z]/', '', (string) $value ) );
	if ( in_array( $norm, array( 'ABS', 'AB', 'ABSENT' ), true ) ) {
		return null;
	}
	if ( is_numeric( $value ) ) {
		return (float) $value;
	}
	return null;
}

/**
 * Whether a posted mark violates its max (or is negative).
 *
 * @param mixed      $value Mark value.
 * @param float|null $max   Allowed maximum.
 * @return bool True when invalid.
 */
function educare_mark_exceeds_max( $value, $max ) {
	if ( $max === null ) {
		return false;
	}
	if ( $value === null || $value === '' ) {
		return false;
	}
	$num = educare_mark_max_to_float( $value );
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
			$title    = isset( $term_info['title'] ) ? (string) $term_info['title'] : (string) $term;
			$entered  = is_scalar( $value ) ? (string) $value : '';
			$errors[] = sprintf(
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
	$list  = '<ul style="margin:8px 0 0 18px;">';
	$shown = array_slice( $errors, 0, 12 );
	foreach ( $shown as $line ) {
		$list .= '<li>' . esc_html( $line ) . '</li>';
	}
	if ( count( $errors ) > 12 ) {
		$list .= '<li>' . esc_html(
			sprintf(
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
