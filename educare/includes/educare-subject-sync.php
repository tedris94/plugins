<?php
// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Subject names configured in Management for a class (and optional group).
 *
 * @param string $class Class name.
 * @param string $group Optional group name.
 * @return string[]
 */
function educare_get_management_subjects_for_class( $class, $group = '' ) {
	$subjects = array();
	if ( $class !== '' && function_exists( 'educare_get_data' ) ) {
		$class_subs = educare_get_data( 'Class', $class );
		if ( is_array( $class_subs ) ) {
			$subjects = array_merge( $subjects, $class_subs );
		}
	}
	if ( $group !== '' && function_exists( 'educare_get_data' ) ) {
		$group_subs = educare_get_data( 'Group', $group );
		if ( is_array( $group_subs ) ) {
			$subjects = array_merge( $subjects, $group_subs );
		}
	}
	return array_values( array_unique( array_filter( array_map( 'strval', $subjects ) ) ) );
}

/**
 * Whether a management subject already exists in a Subject/Marks key set.
 */
function educare_subject_sync_subject_already_present( $mgmt_subject, array $existing_keys ) {
	foreach ( $existing_keys as $key ) {
		if ( educare_subject_keys_match( $key, $mgmt_subject ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Whether a stored key matches any Management subject.
 */
function educare_subject_sync_key_matches_management( $key, array $mgmt_subjects ) {
	foreach ( $mgmt_subjects as $mgmt_sub ) {
		if ( educare_subject_keys_match( $key, $mgmt_sub ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Whether a Management subject name already includes the class prefix.
 */
function educare_subject_sync_mgmt_has_class_prefix( $class, $mgmt_subject ) {
	$class   = trim( (string) $class );
	$subject = trim( (string) $mgmt_subject );
	if ( $class === '' || $subject === '' ) {
		return false;
	}
	return (bool) preg_match( '/^' . preg_quote( $class, '/' ) . '\s*:/iu', $subject );
}

/**
 * Remove a duplicated class prefix from a stored subject key.
 */
function educare_subject_sync_normalize_storage_key( $class, $key ) {
	$key   = trim( (string) $key );
	$class = trim( (string) $class );
	if ( $class === '' || $key === '' ) {
		return $key;
	}
	$normalized = preg_replace(
		'/^(' . preg_quote( $class, '/' ) . ')\s*:\s*\1\s*:\s*/iu',
		'$1: ',
		$key,
		1
	);
	return is_string( $normalized ) ? $normalized : $key;
}

/**
 * Rename keys that were double-prefixed and merge any duplicate buckets.
 *
 * @return array{map:array,changed:bool}
 */
function educare_subject_sync_rekey_subject_map( $class, array $subject_map ) {
	$changed = false;
	$new_map = array();
	foreach ( $subject_map as $key => $val ) {
		$new_key = educare_subject_sync_normalize_storage_key( $class, $key );
		if ( $new_key !== $key ) {
			$changed = true;
		}
		if ( isset( $new_map[ $new_key ] ) && is_array( $new_map[ $new_key ] ) && is_array( $val ) ) {
			foreach ( $val as $field => $field_val ) {
				if ( $field_val !== '' && $field_val !== null && ( ! isset( $new_map[ $new_key ][ $field ] ) || $new_map[ $new_key ][ $field ] === '' ) ) {
					$new_map[ $new_key ][ $field ] = $field_val;
				}
			}
			$changed = true;
		} else {
			$new_map[ $new_key ] = $val;
		}
	}
	return array(
		'map'     => $new_map,
		'changed' => $changed,
	);
}

/**
 * Whether any key in a subject map looks mojibake-corrupted.
 */
function educare_subject_sync_map_had_mojibake( array $keys ) {
	foreach ( $keys as $key ) {
		if ( educare_subject_sync_is_mojibake( $key ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Detect UTF-8 Arabic text that was misinterpreted as Windows-1252 (mojibake).
 */
function educare_subject_sync_is_mojibake( $string ) {
	if ( ! is_string( $string ) || $string === '' ) {
		return false;
	}
	if ( preg_match( '/[\x{0600}-\x{06FF}]/u', $string ) ) {
		return false;
	}
	return (bool) preg_match( '/[ØÙÃÂ]/u', $string );
}

/**
 * Attempt to recover Arabic text from mojibake subject keys.
 */
function educare_subject_sync_try_fix_mojibake_string( $string ) {
	if ( ! educare_subject_sync_is_mojibake( $string ) ) {
		return $string;
	}
	$fixed = @iconv( 'UTF-8', 'WINDOWS-1252//IGNORE', $string );
	if ( is_string( $fixed ) && $fixed !== '' && preg_match( '/[\x{0600}-\x{06FF}]/u', $fixed ) ) {
		return $fixed;
	}
	return $string;
}

/**
 * Merge two subject buckets, keeping non-empty values.
 */
function educare_subject_sync_merge_subject_buckets( array $base, array $incoming ) {
	foreach ( $incoming as $field => $value ) {
		if ( $value !== '' && $value !== null && ( ! isset( $base[ $field ] ) || $base[ $field ] === '' ) ) {
			$base[ $field ] = $value;
		}
	}
	return $base;
}

/**
 * Repair mojibake subject keys using Management names and preserved mark buckets.
 *
 * @return array{map:array,changed:bool}
 */
function educare_subject_sync_repair_subject_map_encoding( $class, array $subject_map, array $mgmt_subjects = array() ) {
	if ( empty( $subject_map ) ) {
		return array(
			'map'     => $subject_map,
			'changed' => false,
		);
	}

	$has_moji = false;
	foreach ( array_keys( $subject_map ) as $key ) {
		if ( educare_subject_sync_is_mojibake( $key ) ) {
			$has_moji = true;
			break;
		}
	}
	if ( ! $has_moji ) {
		return array(
			'map'     => $subject_map,
			'changed' => false,
		);
	}

	$fixed_map = array();
	$changed   = false;
	foreach ( $subject_map as $key => $bucket ) {
		$new_key = educare_subject_sync_try_fix_mojibake_string( $key );
		if ( $new_key !== $key ) {
			$changed = true;
		}
		if ( ! is_array( $bucket ) ) {
			$bucket = array();
		}
		if ( isset( $fixed_map[ $new_key ] ) ) {
			$fixed_map[ $new_key ] = educare_subject_sync_merge_subject_buckets( $fixed_map[ $new_key ], $bucket );
			$changed               = true;
		} else {
			$fixed_map[ $new_key ] = $bucket;
		}
	}

	$still_bad = false;
	foreach ( array_keys( $fixed_map ) as $key ) {
		if ( educare_subject_sync_is_mojibake( $key ) ) {
			$still_bad = true;
			break;
		}
	}

	if ( $still_bad && ! empty( $mgmt_subjects ) ) {
		$rebuilt  = array();
		$old_keys = array_keys( $fixed_map );
		foreach ( $mgmt_subjects as $index => $mgmt_key ) {
			$bucket = educare_subject_sync_clone_empty_bucket( null, 'student' );
			foreach ( $old_keys as $old_key ) {
				$fixed_old = educare_subject_sync_try_fix_mojibake_string( $old_key );
				if ( educare_subject_keys_match( $fixed_old, $mgmt_key ) || educare_subject_keys_match( $old_key, $mgmt_key ) ) {
					$bucket = $fixed_map[ $old_key ];
					break;
				}
			}
			if ( isset( $old_keys[ $index ], $fixed_map[ $old_keys[ $index ] ] ) && $bucket === educare_subject_sync_clone_empty_bucket( null, 'student' ) ) {
				$bucket = $fixed_map[ $old_keys[ $index ] ];
			}
			$rebuilt[ $mgmt_key ] = is_array( $bucket ) ? $bucket : educare_subject_sync_clone_empty_bucket( null, 'student' );
		}
		return array(
			'map'     => $rebuilt,
			'changed' => true,
		);
	}

	return array(
		'map'     => $fixed_map,
		'changed' => $changed,
	);
}

/**
 * Resolve how to store a new subject key, matching existing "Class: Subject" vs plain name style.
 *
 * @return string|null Storage key, or null if subject is already present.
 */
function educare_subject_sync_resolve_storage_key( $class, $mgmt_subject, array $existing_keys ) {
	if ( educare_subject_sync_subject_already_present( $mgmt_subject, $existing_keys ) ) {
		return null;
	}
	if ( educare_subject_sync_mgmt_has_class_prefix( $class, $mgmt_subject ) ) {
		return $mgmt_subject;
	}
	$use_prefix = false;
	$sep        = ': ';
	foreach ( $existing_keys as $ek ) {
		if ( strpos( $ek, ':' ) !== false ) {
			$use_prefix = true;
			$sep        = ( strpos( $ek, ': ' ) !== false ) ? ': ' : ':';
			break;
		}
	}
	if ( $use_prefix && $class !== '' ) {
		return $class . $sep . $mgmt_subject;
	}
	return $mgmt_subject;
}

/**
 * Build an empty subject bucket, optionally cloning structure from an existing bucket.
 */
function educare_subject_sync_clone_empty_bucket( array $template = null, $type = 'student' ) {
	if ( 'student' === $type ) {
		return array( 'optional' => '' );
	}
	if ( is_array( $template ) && ! empty( $template ) ) {
		$empty = array();
		foreach ( $template as $key => $value ) {
			$empty[ $key ] = is_array( $value ) ? '' : '';
		}
		if ( ! isset( $empty['optional'] ) ) {
			$empty['optional'] = '';
		}
		return $empty;
	}
	$empty = array( 'optional' => '' );
	if ( function_exists( 'educare_get_template_data' ) ) {
		$terms = educare_get_template_data( 'fields', false );
		if ( is_array( $terms ) ) {
			foreach ( $terms as $term => $info ) {
				$empty[ $term ] = '';
			}
		}
	}
	return $empty;
}

/**
 * Whether a subject bucket has no stored scores or remarks.
 */
function educare_subject_sync_bucket_is_empty( array $bucket ) {
	foreach ( $bucket as $value ) {
		if ( is_array( $value ) ) {
			foreach ( $value as $nested ) {
				if ( $nested !== '' && $nested !== null && $nested !== false ) {
					return false;
				}
			}
		} elseif ( $value !== '' && $value !== null && $value !== false ) {
			return false;
		}
	}
	return true;
}

/**
 * Add missing management subjects into a decoded Subject map (merge only; never removes data).
 *
 * @return array{map:array,changed:bool,added_keys:string[]}
 */
function educare_subject_sync_merge_into_subject_map( $class, array $mgmt_subjects, array $subject_map, $bucket_type = 'student', array $only_subjects = array() ) {
	if ( ! empty( $only_subjects ) ) {
		$mgmt_subjects = array_values( array_intersect( $mgmt_subjects, $only_subjects ) );
	}
	$repair      = educare_subject_sync_repair_subject_map_encoding( $class, $subject_map, $mgmt_subjects );
	$subject_map = $repair['map'];
	$changed     = $repair['changed'];
	$rekey       = educare_subject_sync_rekey_subject_map( $class, $subject_map );
	$subject_map = $rekey['map'];
	if ( $rekey['changed'] ) {
		$changed = true;
	}
	$sample_bucket = null;
	foreach ( $subject_map as $val ) {
		if ( is_array( $val ) ) {
			$sample_bucket = $val;
			break;
		}
	}
	$added_keys = array();
	foreach ( $mgmt_subjects as $mgmt_sub ) {
		$key = educare_subject_sync_resolve_storage_key( $class, $mgmt_sub, array_keys( $subject_map ) );
		if ( null === $key ) {
			continue;
		}
		$subject_map[ $key ] = educare_subject_sync_clone_empty_bucket( $sample_bucket, $bucket_type );
		$added_keys[]          = $key;
		$changed               = true;
	}
	return array(
		'map'        => $subject_map,
		'changed'    => $changed || ! empty( $added_keys ),
		'added_keys' => $added_keys,
	);
}

/**
 * Remove subject keys not in Management.
 *
 * Students: always remove extras. Results/marks: only remove empty buckets.
 *
 * @return array{map:array,changed:bool,removed_keys:string[]}
 */
function educare_subject_sync_remove_from_subject_map( $class, array $mgmt_subjects, array $subject_map, $bucket_type = 'student', array $only_subjects = array() ) {
	$repair      = educare_subject_sync_repair_subject_map_encoding( $class, $subject_map, $mgmt_subjects );
	$subject_map = $repair['map'];
	$changed     = $repair['changed'];
	$rekey       = educare_subject_sync_rekey_subject_map( $class, $subject_map );
	$subject_map = $rekey['map'];
	if ( $rekey['changed'] ) {
		$changed = true;
	}

	$removed_keys = array();
	foreach ( array_keys( $subject_map ) as $key ) {
		if ( educare_subject_sync_key_matches_management( $key, $mgmt_subjects ) ) {
			continue;
		}

		if ( ! empty( $only_subjects ) ) {
			$consider = false;
			foreach ( $only_subjects as $only_sub ) {
				if ( educare_subject_keys_match( $key, $only_sub ) ) {
					$consider = true;
					break;
				}
			}
			if ( ! $consider ) {
				continue;
			}
		}

		if ( 'student' === $bucket_type ) {
			unset( $subject_map[ $key ] );
			$removed_keys[] = $key;
			$changed        = true;
			continue;
		}

		$bucket = $subject_map[ $key ];
		if ( is_array( $bucket ) && educare_subject_sync_bucket_is_empty( $bucket ) ) {
			unset( $subject_map[ $key ] );
			$removed_keys[] = $key;
			$changed        = true;
		}
	}

	return array(
		'map'          => $subject_map,
		'changed'      => $changed || ! empty( $removed_keys ),
		'removed_keys' => $removed_keys,
	);
}

/**
 * Apply add and/or remove sync operations to a subject map.
 *
 * @return array{map:array,changed:bool,added_keys:string[],removed_keys:string[]}
 */
function educare_subject_sync_apply_to_subject_map( $class, array $mgmt_subjects, array $subject_map, $bucket_type = 'student', $mode = 'add', array $only_subjects = array() ) {
	$added_keys   = array();
	$removed_keys = array();
	$changed      = false;

	if ( in_array( $mode, array( 'add', 'both' ), true ) ) {
		$merge        = educare_subject_sync_merge_into_subject_map( $class, $mgmt_subjects, $subject_map, $bucket_type, $only_subjects );
		$subject_map  = $merge['map'];
		$added_keys   = $merge['added_keys'];
		$changed      = $changed || $merge['changed'];
	}

	if ( in_array( $mode, array( 'remove', 'both' ), true ) ) {
		$remove       = educare_subject_sync_remove_from_subject_map( $class, $mgmt_subjects, $subject_map, $bucket_type, $only_subjects );
		$subject_map  = $remove['map'];
		$removed_keys = $remove['removed_keys'];
		$changed      = $changed || $remove['changed'];
	}

	return array(
		'map'          => $subject_map,
		'changed'      => $changed,
		'added_keys'   => $added_keys,
		'removed_keys' => $removed_keys,
	);
}

/**
 * Build WHERE clause fragments for Subject Sync scope filters.
 *
 * @return array{where:string[],params:array}
 */
function educare_subject_sync_build_scope_where( $table, array $columns, array $args ) {
	$class         = isset( $args['class'] ) ? sanitize_text_field( (string) $args['class'] ) : '';
	$group         = isset( $args['group'] ) ? sanitize_text_field( (string) $args['group'] ) : '';
	$exam          = isset( $args['exam'] ) ? sanitize_text_field( (string) $args['exam'] ) : '';
	$year          = isset( $args['year'] ) ? sanitize_text_field( (string) $args['year'] ) : '';
	$school        = isset( $args['school'] ) ? sanitize_text_field( (string) $args['school'] ) : '';
	$ignore_school = ! empty( $args['ignore_school'] );

	$where  = array( 'Class = %s' );
	$params = array( $class );

	if ( $group !== '' ) {
		$where[]  = '`Group` = %s';
		$params[] = $group;
	}
	if ( in_array( 'Exam', $columns, true ) && $exam !== '' ) {
		$where[]  = 'Exam = %s';
		$params[] = $exam;
	}
	if ( in_array( 'Year', $columns, true ) && $year !== '' ) {
		$where[]  = 'Year = %s';
		$params[] = $year;
	}
	if ( ! $ignore_school && $school !== '' ) {
		$where[]  = 'School = %s';
		$params[] = $school;
	}

	return array(
		'where'  => $where,
		'params' => $params,
		'table'  => $table,
	);
}

/**
 * Count rows that match Subject Sync scope filters (for admin preview).
 *
 * @param array $args Same keys as educare_subject_sync_run (class required).
 * @return array{students:int,results:int,marks:int}
 */
function educare_subject_sync_scope_counts( array $args ) {
	global $wpdb;

	$class = isset( $args['class'] ) ? sanitize_text_field( (string) $args['class'] ) : '';
	$counts = array(
		'students' => 0,
		'results'  => 0,
		'marks'    => 0,
	);

	if ( $class === '' ) {
		return $counts;
	}

	$students_table = $wpdb->prefix . 'educare_students';
	$results_table  = $wpdb->prefix . 'educare_results';
	$marks_table    = $wpdb->prefix . 'educare_marks';

	$count_for = function ( $table, $columns ) use ( $args, $wpdb ) {
		$scope = educare_subject_sync_build_scope_where( $table, $columns, $args );
		$sql   = 'SELECT COUNT(*) FROM ' . $scope['table'] . ' WHERE ' . implode( ' AND ', $scope['where'] );
		return (int) $wpdb->get_var( $wpdb->prepare( $sql, $scope['params'] ) );
	};

	$counts['students'] = $count_for( $students_table, array( 'Class', 'Year' ) );
	$counts['results']  = $count_for( $results_table, array( 'Class', 'Exam', 'Year' ) );
	$counts['marks']    = $count_for( $marks_table, array( 'Class', 'Exam', 'Year' ) );

	return $counts;
}

/**
 * Sync subjects from Management into students, results, and/or marks tables.
 *
 * @param array $args {
 *   @type string   $class          Required class filter.
 *   @type string   $group          Optional group filter.
 *   @type string   $exam           Optional exam filter (results/marks).
 *   @type string   $year           Optional year filter.
 *   @type string   $school         Optional school scope.
 *   @type bool     $ignore_school  Skip school scope.
 *   @type string   $mode           add|remove|both (default add).
 *   @type string[] $targets        students|results|marks
 *   @type string[] $only_subjects  Limit to these management subjects (empty = all).
 *   @type bool     $dry_run        Preview only.
 * }
 * @return array Stats and messages.
 */
function educare_subject_sync_run( array $args ) {
	global $wpdb;

	$class         = isset( $args['class'] ) ? sanitize_text_field( (string) $args['class'] ) : '';
	$group         = isset( $args['group'] ) ? sanitize_text_field( (string) $args['group'] ) : '';
	$exam          = isset( $args['exam'] ) ? sanitize_text_field( (string) $args['exam'] ) : '';
	$year          = isset( $args['year'] ) ? sanitize_text_field( (string) $args['year'] ) : '';
	$school        = isset( $args['school'] ) ? sanitize_text_field( (string) $args['school'] ) : '';
	$ignore_school = ! empty( $args['ignore_school'] );
	$mode          = isset( $args['mode'] ) ? sanitize_text_field( (string) $args['mode'] ) : 'add';
	$targets       = isset( $args['targets'] ) && is_array( $args['targets'] ) ? $args['targets'] : array();
	$only_subjects = isset( $args['only_subjects'] ) && is_array( $args['only_subjects'] ) ? array_map( 'strval', $args['only_subjects'] ) : array();
	$dry_run       = ! empty( $args['dry_run'] );

	if ( ! in_array( $mode, array( 'add', 'remove', 'both' ), true ) ) {
		$mode = 'add';
	}

	$stats = array(
		'students_checked'  => 0,
		'students_updated'  => 0,
		'results_checked'   => 0,
		'results_updated'   => 0,
		'marks_checked'     => 0,
		'marks_updated'     => 0,
		'subjects_added'    => 0,
		'subjects_removed'  => 0,
		'encoding_repaired' => 0,
		'errors'            => array(),
	);

	if ( $class === '' ) {
		$stats['errors'][] = __( 'Class is required.', 'educare' );
		return $stats;
	}
	if ( empty( $targets ) ) {
		$stats['errors'][] = __( 'Select at least one table to update.', 'educare' );
		return $stats;
	}

	$mgmt_subjects = educare_get_management_subjects_for_class( $class, $group );

	if ( in_array( $mode, array( 'add', 'both' ), true ) && empty( $mgmt_subjects ) ) {
		$stats['errors'][] = __( 'No subjects found in Management for this class.', 'educare' );
		return $stats;
	}

	if ( ! empty( $only_subjects ) && in_array( $mode, array( 'add', 'both' ), true ) ) {
		$filtered = array_values( array_intersect( $mgmt_subjects, $only_subjects ) );
		if ( empty( $filtered ) && 'add' === $mode ) {
			$stats['errors'][] = __( 'None of the selected subjects exist in Management for this class.', 'educare' );
			return $stats;
		}
	}

	$scope_args = array(
		'class'         => $class,
		'group'         => $group,
		'exam'          => $exam,
		'year'          => $year,
		'school'        => $school,
		'ignore_school' => $ignore_school,
	);

	$students_table = $wpdb->prefix . 'educare_students';
	$results_table  = $wpdb->prefix . 'educare_results';
	$marks_table    = $wpdb->prefix . 'educare_marks';

	if ( in_array( 'students', $targets, true ) ) {
		$scope = educare_subject_sync_build_scope_where( $students_table, array( 'Class', 'Year' ), $scope_args );
		$sql   = 'SELECT id, Subject FROM ' . $scope['table'] . ' WHERE ' . implode( ' AND ', $scope['where'] );
		$rows  = $wpdb->get_results( $wpdb->prepare( $sql, $scope['params'] ), ARRAY_A );
		if ( $rows ) {
			foreach ( $rows as $row ) {
				$stats['students_checked']++;
				$subject_map = json_decode( isset( $row['Subject'] ) ? $row['Subject'] : '', true );
				if ( ! is_array( $subject_map ) ) {
					$subject_map = array();
				}
				$before_keys = array_keys( $subject_map );
				$apply       = educare_subject_sync_apply_to_subject_map( $class, $mgmt_subjects, $subject_map, 'student', $mode, $only_subjects );
				if ( ! $apply['changed'] ) {
					continue;
				}
				if ( educare_subject_sync_map_had_mojibake( $before_keys ) ) {
					$stats['encoding_repaired']++;
				}
				$stats['subjects_added']   += count( $apply['added_keys'] );
				$stats['subjects_removed'] += count( $apply['removed_keys'] );
				if ( $dry_run ) {
					$stats['students_updated']++;
					continue;
				}
				$updated = $wpdb->update(
					$students_table,
					array( 'Subject' => wp_json_encode( $apply['map'] ) ),
					array( 'id' => (int) $row['id'] )
				);
				if ( false === $updated ) {
					$stats['errors'][] = sprintf( __( 'Failed to update student id %d.', 'educare' ), (int) $row['id'] );
				} else {
					$stats['students_updated']++;
				}
			}
		}
	}

	if ( in_array( 'results', $targets, true ) ) {
		$scope = educare_subject_sync_build_scope_where( $results_table, array( 'Class', 'Exam', 'Year' ), $scope_args );
		$sql   = 'SELECT id, Subject FROM ' . $scope['table'] . ' WHERE ' . implode( ' AND ', $scope['where'] );
		$rows  = $wpdb->get_results( $wpdb->prepare( $sql, $scope['params'] ), ARRAY_A );
		if ( $rows ) {
			foreach ( $rows as $row ) {
				$stats['results_checked']++;
				$subject_map = json_decode( isset( $row['Subject'] ) ? $row['Subject'] : '', true );
				if ( ! is_array( $subject_map ) ) {
					$subject_map = array();
				}
				$before_keys = array_keys( $subject_map );
				$apply       = educare_subject_sync_apply_to_subject_map( $class, $mgmt_subjects, $subject_map, 'results', $mode, $only_subjects );
				if ( ! $apply['changed'] ) {
					continue;
				}
				if ( educare_subject_sync_map_had_mojibake( $before_keys ) ) {
					$stats['encoding_repaired']++;
				}
				$stats['subjects_added']   += count( $apply['added_keys'] );
				$stats['subjects_removed'] += count( $apply['removed_keys'] );
				if ( $dry_run ) {
					$stats['results_updated']++;
					continue;
				}
				$updated = $wpdb->update(
					$results_table,
					array( 'Subject' => wp_json_encode( $apply['map'] ) ),
					array( 'id' => (int) $row['id'] )
				);
				if ( false === $updated ) {
					$stats['errors'][] = sprintf( __( 'Failed to update results id %d.', 'educare' ), (int) $row['id'] );
				} else {
					$stats['results_updated']++;
				}
			}
		}
	}

	if ( in_array( 'marks', $targets, true ) ) {
		$scope = educare_subject_sync_build_scope_where( $marks_table, array( 'Class', 'Exam', 'Year' ), $scope_args );
		$sql   = 'SELECT id, Marks FROM ' . $scope['table'] . ' WHERE ' . implode( ' AND ', $scope['where'] );
		$rows  = $wpdb->get_results( $wpdb->prepare( $sql, $scope['params'] ), ARRAY_A );
		if ( $rows ) {
			foreach ( $rows as $row ) {
				$stats['marks_checked']++;
				$marks_map = json_decode( isset( $row['Marks'] ) ? $row['Marks'] : '', true );
				if ( ! is_array( $marks_map ) ) {
					$marks_map = array();
				}
				$row_changed = false;
				foreach ( $marks_map as $student_id => $student_subjects ) {
					if ( ! is_array( $student_subjects ) ) {
						$student_subjects = array();
					}
					$before_keys = array_keys( $student_subjects );
					$apply       = educare_subject_sync_apply_to_subject_map( $class, $mgmt_subjects, $student_subjects, 'marks', $mode, $only_subjects );
					if ( $apply['changed'] ) {
						$marks_map[ $student_id ] = $apply['map'];
						$stats['subjects_added']   += count( $apply['added_keys'] );
						$stats['subjects_removed'] += count( $apply['removed_keys'] );
						if ( educare_subject_sync_map_had_mojibake( $before_keys ) ) {
							$stats['encoding_repaired']++;
						}
						$row_changed = true;
					}
				}
				if ( ! $row_changed ) {
					continue;
				}
				if ( $dry_run ) {
					$stats['marks_updated']++;
					continue;
				}
				$updated = $wpdb->update(
					$marks_table,
					array( 'Marks' => wp_json_encode( $marks_map ) ),
					array( 'id' => (int) $row['id'] )
				);
				if ( false === $updated ) {
					$stats['errors'][] = sprintf( __( 'Failed to update marks id %d.', 'educare' ), (int) $row['id'] );
				} else {
					$stats['marks_updated']++;
				}
			}
		}
	}

	return $stats;
}
