<?php
/**
 * Batch backfill for empty First_Term_100 / Second_Term_100 on saved result rows.
 *
 * @package Educare
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * @return array{class:string,exam:string,year:string,group:string,school:string}
 */
function educare_prior_term_backfill_get_filter() {
	$filter = array(
		'Class'  => '',
		'Exam'   => '',
		'Year'   => '',
		'Group'  => '',
		'School' => '',
	);

	$source = array_merge( $_GET, $_POST );
	foreach ( array_keys( $filter ) as $key ) {
		$field = 'filter_' . strtolower( $key );
		if ( isset( $source[ $field ] ) && $source[ $field ] !== '' ) {
			$filter[ $key ] = sanitize_text_field( wp_unslash( $source[ $field ] ) );
		} elseif ( isset( $source[ $key ] ) && $source[ $key ] !== '' ) {
			$filter[ $key ] = sanitize_text_field( wp_unslash( $source[ $key ] ) );
		}
	}

	$user_school = get_user_meta( get_current_user_id(), 'School', true );
	if ( $user_school && empty( $filter['School'] ) && empty( $source['ignore_school'] ) ) {
		$filter['School'] = $user_school;
	}

	return $filter;
}

/**
 * @param array $filter Filter values.
 * @return bool
 */
function educare_prior_term_backfill_filter_is_complete( $filter ) {
	return ! empty( $filter['Class'] ) && ! empty( $filter['Exam'] ) && ! empty( $filter['Year'] );
}

/**
 * Which previous-term columns apply for the selected exam.
 *
 * @param string $current_exam
 * @return array{need_first:bool,need_second:bool,cur_idx:int|null}
 */
function educare_prior_term_backfill_exam_needs( $current_exam ) {
	$exam_list = function_exists( 'educare_get_ordered_exam_list' ) ? educare_get_ordered_exam_list() : array();
	$cur_idx   = function_exists( 'educare_match_exam_index' )
		? educare_match_exam_index( $current_exam, $exam_list )
		: null;

	return array(
		'need_first'  => ( $cur_idx === null || $cur_idx >= 1 ),
		'need_second' => ( $cur_idx === null || $cur_idx >= 2 ),
		'cur_idx'     => $cur_idx,
	);
}

/**
 * Count empty prior-term slots in a decoded Subject map.
 *
 * @param array  $subjects_map
 * @param string $current_exam
 * @return array{missing_first:int,missing_second:int,subjects:int,need_first:bool,need_second:bool}
 */
function educare_prior_term_backfill_count_missing( $subjects_map, $current_exam ) {
	$needs = educare_prior_term_backfill_exam_needs( $current_exam );
	$out   = array(
		'missing_first'  => 0,
		'missing_second' => 0,
		'subjects'       => 0,
		'need_first'     => $needs['need_first'],
		'need_second'    => $needs['need_second'],
	);

	if ( ! is_array( $subjects_map ) ) {
		return $out;
	}

	foreach ( $subjects_map as $sub_name => $bucket ) {
		if ( $sub_name === 'all' || ! is_array( $bucket ) ) {
			continue;
		}
		$out['subjects']++;
		if ( $needs['need_first'] ) {
			$v = isset( $bucket['First_Term_100'] ) ? trim( (string) $bucket['First_Term_100'] ) : '';
			if ( $v === '' ) {
				$out['missing_first']++;
			}
		}
		if ( $needs['need_second'] ) {
			$v2 = isset( $bucket['Second_Term_100'] ) ? trim( (string) $bucket['Second_Term_100'] ) : '';
			if ( $v2 === '' ) {
				$out['missing_second']++;
			}
		}
	}

	return $out;
}

/**
 * Query result rows for the backfill tool.
 *
 * @param array $filter
 * @return array<int,object>
 */
function educare_prior_term_backfill_query_rows( $filter ) {
	global $wpdb;

	if ( ! educare_prior_term_backfill_filter_is_complete( $filter ) ) {
		return array();
	}

	$table = $wpdb->prefix . EDUCARE_PREFIX . 'results';
	$query = array(
		'Class'    => $filter['Class'],
		'Exam'     => $filter['Exam'],
		'Year'     => $filter['Year'],
		'order_by' => 'Roll_No',
		'order'    => 'ASC',
	);

	if ( ! empty( $filter['Group'] ) ) {
		$query['Group'] = $filter['Group'];
	}
	if ( ! empty( $filter['School'] ) ) {
		$query['School'] = $filter['School'];
	}

	$sql  = educare_dynamic_sql( $query, 'results' );
	$rows = $wpdb->get_results( "SELECT * FROM {$table} {$sql}" );

	return $rows ? array_values( $rows ) : array();
}

/**
 * Explain why prior-term lookup could not fill empty slots for one pupil.
 *
 * @param object $row   Result row.
 * @param array  $needs From educare_prior_term_backfill_exam_needs().
 * @return string
 */
function educare_prior_term_backfill_missing_reason( $row, $needs ) {
	$exam_list = function_exists( 'educare_get_ordered_exam_list' ) ? educare_get_ordered_exam_list() : array();
	$class     = isset( $row->Class ) ? (string) $row->Class : '';
	$year      = isset( $row->Year ) ? (string) $row->Year : '';
	$group     = isset( $row->Group ) ? (string) $row->Group : '';
	$roll      = isset( $row->Roll_No ) ? (string) $row->Roll_No : '';
	$regi      = isset( $row->Regi_No ) ? (string) $row->Regi_No : '';
	$name      = isset( $row->Name ) ? (string) $row->Name : '';

	$parts = array();

	if ( ! empty( $needs['need_first'] ) ) {
		$label = isset( $exam_list[0] ) ? $exam_list[0] : '1st term';
		$map   = function_exists( 'educare_results_fetch_subjects_by_exam_slot_index' )
			? educare_results_fetch_subjects_by_exam_slot_index( $class, $year, $roll, $regi, $group, 0, $name )
			: array();
		if ( empty( $map ) ) {
			$parts[] = sprintf(
				/* translators: 1: exam label, 2: year */
				__( 'No “%1$s” result in %2$s (checked Regi No + Name)', 'educare' ),
				$label,
				$year
			);
		} else {
			$parts[] = sprintf(
				/* translators: %s: exam label */
				__( '“%s” found but subject totals could not be matched', 'educare' ),
				$label
			);
		}
	}

	if ( ! empty( $needs['need_second'] ) ) {
		$label = isset( $exam_list[1] ) ? $exam_list[1] : '2nd term';
		$map   = function_exists( 'educare_results_fetch_subjects_by_exam_slot_index' )
			? educare_results_fetch_subjects_by_exam_slot_index( $class, $year, $roll, $regi, $group, 1, $name )
			: array();
		if ( empty( $map ) ) {
			$parts[] = sprintf(
				/* translators: 1: exam label, 2: year */
				__( 'No “%1$s” result in %2$s (checked Regi No + Name)', 'educare' ),
				$label,
				$year
			);
		} else {
			$parts[] = sprintf(
				/* translators: %s: exam label */
				__( '“%s” found but subject totals could not be matched', 'educare' ),
				$label
			);
		}
	}

	return $parts ? implode( '; ', $parts ) : __( 'No prior result found', 'educare' );
}

/**
 * Preview pupils with missing prior-term values.
 *
 * @param array $filter
 * @return array{rows:array,summary:array}
 */
function educare_prior_term_backfill_preview( $filter ) {
	$rows    = educare_prior_term_backfill_query_rows( $filter );
	$preview = array();
	$summary = array(
		'total'            => count( $rows ),
		'with_gaps'        => 0,
		'fillable'         => 0,
		'still_missing'    => 0,
		'subjects_filled'  => 0,
		'need_first'       => false,
		'need_second'      => false,
		'searched_first'   => '',
		'searched_second'  => '',
	);

	$exam_list = function_exists( 'educare_get_ordered_exam_list' ) ? educare_get_ordered_exam_list() : array();
	$summary['searched_first']  = isset( $exam_list[0] ) ? $exam_list[0] : '';
	$summary['searched_second'] = isset( $exam_list[1] ) ? $exam_list[1] : '';

	if ( empty( $rows ) ) {
		return array( 'rows' => $preview, 'summary' => $summary );
	}

	$needs = educare_prior_term_backfill_exam_needs( $filter['Exam'] );
	$summary['need_first']  = $needs['need_first'];
	$summary['need_second'] = $needs['need_second'];

	foreach ( $rows as $row ) {
		$subjects = json_decode( (string) $row->Subject, true );
		$before   = educare_prior_term_backfill_count_missing( $subjects, $filter['Exam'] );
		$has_gap  = ( $before['need_first'] && $before['missing_first'] > 0 )
			|| ( $before['need_second'] && $before['missing_second'] > 0 );

		if ( ! $has_gap ) {
			continue;
		}

		$summary['with_gaps']++;
		$sim = is_array( $subjects ) ? $subjects : array();
		if ( function_exists( 'educare_enrich_subject_map_with_prior_term_scores' ) ) {
			educare_enrich_subject_map_with_prior_term_scores(
				$sim,
				$row->Class,
				$row->Year,
				$row->Exam,
				isset( $row->Group ) ? $row->Group : '',
				isset( $row->Roll_No ) ? $row->Roll_No : '',
				isset( $row->Regi_No ) ? $row->Regi_No : '',
				false,
				isset( $row->Name ) ? $row->Name : ''
			);
		}
		$after = educare_prior_term_backfill_count_missing( $sim, $filter['Exam'] );

		$filled_first  = max( 0, $before['missing_first'] - $after['missing_first'] );
		$filled_second = max( 0, $before['missing_second'] - $after['missing_second'] );
		$can_fill      = ( $filled_first + $filled_second ) > 0;

		if ( $can_fill ) {
			$summary['fillable']++;
			$summary['subjects_filled'] += $filled_first + $filled_second;
		} else {
			$summary['still_missing']++;
		}

		$preview[] = array(
			'id'              => (int) $row->id,
			'name'            => (string) $row->Name,
			'regi_no'         => (string) $row->Regi_No,
			'roll_no'         => (string) $row->Roll_No,
			'class'           => (string) $row->Class,
			'group'           => (string) $row->Group,
			'missing_first'   => $before['missing_first'],
			'missing_second'  => $before['missing_second'],
			'after_first'     => $after['missing_first'],
			'after_second'    => $after['missing_second'],
			'can_fill'        => $can_fill,
			'reason'          => $can_fill
				? __( 'Ready to fill', 'educare' )
				: educare_prior_term_backfill_missing_reason( $row, $needs ),
		);
	}

	return array( 'rows' => $preview, 'summary' => $summary );
}

/**
 * Backfill empty prior-term columns on matching result rows (Subject JSON only).
 *
 * @param array $filter
 * @return array{updated:int,skipped:int,errors:int,checked:int,subjects_filled:int}
 */
function educare_prior_term_backfill_run( $filter ) {
	global $wpdb;

	$stats = array(
		'updated'         => 0,
		'skipped'         => 0,
		'errors'          => 0,
		'checked'         => 0,
		'subjects_filled' => 0,
	);

	if ( ! educare_prior_term_backfill_filter_is_complete( $filter ) ) {
		return $stats;
	}

	$table = $wpdb->prefix . EDUCARE_PREFIX . 'results';
	$rows  = educare_prior_term_backfill_query_rows( $filter );

	foreach ( $rows as $row ) {
		$stats['checked']++;
		$subjects = json_decode( (string) $row->Subject, true );
		if ( ! is_array( $subjects ) || empty( $subjects ) ) {
			$stats['skipped']++;
			continue;
		}

		$before_json = wp_json_encode( $subjects );
		$before      = educare_prior_term_backfill_count_missing( $subjects, $filter['Exam'] );
		$has_gap     = ( $before['need_first'] && $before['missing_first'] > 0 )
			|| ( $before['need_second'] && $before['missing_second'] > 0 );

		if ( ! $has_gap ) {
			$stats['skipped']++;
			continue;
		}

		if ( ! function_exists( 'educare_enrich_subject_map_with_prior_term_scores' ) ) {
			$stats['errors']++;
			continue;
		}

		educare_enrich_subject_map_with_prior_term_scores(
			$subjects,
			$row->Class,
			$row->Year,
			$row->Exam,
			isset( $row->Group ) ? $row->Group : '',
			isset( $row->Roll_No ) ? $row->Roll_No : '',
			isset( $row->Regi_No ) ? $row->Regi_No : '',
			false,
			isset( $row->Name ) ? $row->Name : ''
		);

		$after_json = wp_json_encode( $subjects );
		if ( $before_json === $after_json ) {
			$stats['skipped']++;
			continue;
		}

		$after = educare_prior_term_backfill_count_missing( $subjects, $filter['Exam'] );
		$stats['subjects_filled'] += max( 0, $before['missing_first'] - $after['missing_first'] );
		$stats['subjects_filled'] += max( 0, $before['missing_second'] - $after['missing_second'] );

		$result = $wpdb->update(
			$table,
			array( 'Subject' => $after_json ),
			array( 'id' => (int) $row->id ),
			array( '%s' ),
			array( '%d' )
		);

		if ( false === $result ) {
			$stats['errors']++;
		} else {
			$stats['updated']++;
		}
	}

	return $stats;
}

/**
 * Whether the current user may run the prior-term backfill tool.
 *
 * @return bool
 */
function educare_prior_term_backfill_user_can_run() {
	return current_user_can( 'manage_options' )
		|| current_user_can( 'edit_educare_results' )
		|| current_user_can( 'educare_admin' )
		|| current_user_can( 'educare_class_admin' );
}
