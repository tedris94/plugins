<?php
defined('ABSPATH') || die();

require_once WLSM_PLUGIN_DIR_PATH . 'admin/inc/school/global.php';

$action = '';
if (isset($_GET['action'])) {
	$action = sanitize_text_field($_GET['action']);
}

$nonce_action = 'educare-migration';

$page_url = WLSM_M_Staff_General::get_students_page_url();
$migration_url = admin_url('admin.php?page=sm-staff-educare-migration');

require_once WLSM_PLUGIN_DIR_PATH . 'admin/inc/school/staff/general/educare-migration/inc/helpers.php';
require_once WLSM_PLUGIN_DIR_PATH . 'admin/inc/school/staff/general/educare-migration/inc/migration.php';
?>
<div class="wlsm container-fluid">
	<?php
	require_once WLSM_PLUGIN_DIR_PATH . 'admin/inc/school/staff/partials/header.php';
	?>

	<div class="row">
		<div class="col-md-12">
			<div class="text-center wlsm-section-heading-block">
				<span class="wlsm-section-heading-box">
					<span class="wlsm-section-heading">
						<?php esc_html_e('Educare to School Management Pro Migration', 'school-management'); ?>
					</span>
				</span>
			</div>
		</div>
	</div>

	<div class="row mt-3 mb-3">
		<div class="col-md-12">
			<div class="card">
				<div class="card-header">
					<h5 class="card-title">
						<?php esc_html_e('Student Migration Tool', 'school-management'); ?>
					</h5>
				</div>
				<div class="card-body">
					<?php if (isset($_GET['message'])) { ?>
						<div class="alert alert-<?php echo esc_attr($_GET['message_type'] ?? 'info'); ?> alert-dismissible fade show" role="alert">
							<?php echo esc_html($_GET['message']); ?>
							<button type="button" class="close" data-dismiss="alert" aria-label="Close">
								<span aria-hidden="true">&times;</span>
							</button>
						</div>
					<?php } ?>

					<?php if (!WLSM_Educare_Migration_Helper::is_educare_available()) { ?>
						<div class="alert alert-warning">
							<?php esc_html_e('Educare students table not found. Please ensure the Educare plugin is installed and activated.', 'school-management'); ?>
						</div>
					<?php } else { ?>

					<form id="wlsm-educare-migration-form" class="wlsm-educare-migration-form">
						<?php
						$nonce = wp_create_nonce($nonce_action);
						$session_id = ! empty( $current_session['ID'] ) ? absint( $current_session['ID'] ) : 0;
						$session_label = ! empty( $current_session['label'] ) ? $current_session['label'] : '';
						?>
						<input type="hidden" name="nonce" value="<?php echo esc_attr($nonce); ?>">
						<input type="hidden" name="school_id" value="<?php echo esc_attr($current_school['id']); ?>">
						<input type="hidden" name="session_id" value="<?php echo esc_attr( $session_id ); ?>">

						<?php if ( $session_id ) { ?>
						<div class="alert alert-info">
							<?php
							echo wp_kses(
								sprintf(
									/* translators: %s: academic session label */
									__( 'Students will be migrated into the currently active session: %s', 'school-management' ),
									'<strong>' . esc_html( $session_label ) . '</strong>'
								),
								array( 'strong' => array() )
							);
							?>
						</div>
						<?php } else { ?>
						<div class="alert alert-danger">
							<?php esc_html_e( 'No active session is selected. Please select a session before migrating students.', 'school-management' ); ?>
						</div>
						<?php } ?>

						<div class="row">
							<div class="col-md-6">
								<div class="form-group">
									<label for="wlsm_migration_class" class="wlsm-font-bold">
										<?php esc_html_e('Select Class', 'school-management'); ?>
									</label>
									<select name="class_name" id="wlsm_migration_class" class="form-control" required>
										<option value=""><?php esc_html_e('Loading classes...', 'school-management'); ?></option>
									</select>
									<small class="form-text text-muted">
										<?php esc_html_e('Select a class to migrate. Students will be processed class by class.', 'school-management'); ?>
									</small>
								</div>
							</div>
							<div class="col-md-6">
								<div class="form-group">
									<label for="wlsm_batch_size" class="wlsm-font-bold">
										<?php esc_html_e('Batch Size', 'school-management'); ?>
									</label>
									<input type="number" name="batch_size" id="wlsm_batch_size" class="form-control" value="100" min="1" max="100">
									<small class="form-text text-muted">
										<?php esc_html_e('Number of students to process per batch (1-100). Larger batches are faster but may timeout.', 'school-management'); ?>
									</small>
								</div>
							</div>
						</div>

						<div class="row">
							<div class="col-md-12">
								<div class="form-group">
									<label for="wlsm_skip_existing" class="wlsm-font-bold">
										<input type="checkbox" name="skip_existing" id="wlsm_skip_existing" value="1" checked>
										<?php esc_html_e('Skip existing students', 'school-management'); ?>
									</label>
									<small class="form-text text-muted">
										<?php esc_html_e('If checked, students matched by email or user_id in the active session are skipped and greyed out. Uncheck, then click Preview again to allow selecting them (e.g. siblings sharing a parent email). Matched WLSM records are still shown.', 'school-management'); ?>
									</small>
								</div>
							</div>
						</div>

						<div class="row">
							<div class="col-md-12">
								<button type="button" class="btn btn-secondary" id="wlsm-preview-migration">
									<?php esc_html_e('Preview / Select Students', 'school-management'); ?>
								</button>
								<button type="button" class="btn btn-primary" id="wlsm-start-migration" disabled>
									<?php esc_html_e('Migrate Selected', 'school-management'); ?>
								</button>
								<button type="button" class="btn btn-info" id="wlsm-refresh-classes">
									<?php esc_html_e('Refresh Classes', 'school-management'); ?>
								</button>
							</div>
						</div>
						<small class="form-text text-muted mt-2">
							<?php esc_html_e('Preview the class first, then tick the ready students you want to migrate.', 'school-management'); ?>
						</small>
					</form>

					<div id="wlsm-migration-progress" class="mt-4" style="display: none;">
						<div class="progress mb-3">
							<div class="progress-bar progress-bar-striped progress-bar-animated" role="progressbar" style="width: 0%"></div>
						</div>
						<div id="wlsm-migration-status" class="alert alert-info"></div>
						<div id="wlsm-migration-log" class="border p-3" style="max-height: 400px; overflow-y: auto; background: #f5f5f5;">
							<pre id="wlsm-migration-log-content" style="margin: 0; font-size: 12px;"></pre>
						</div>
					</div>

					<div id="wlsm-migration-results" class="mt-4" style="display: none;">
						<h5><?php esc_html_e('Students', 'school-management'); ?></h5>
						<div id="wlsm-migration-results-content"></div>
					</div>

					<?php } ?>
				</div>
			</div>
		</div>
	</div>
</div>

<script>
jQuery(document).ready(function($) {
	let migrationInProgress = false;
	let currentClass = '';
	let currentOffset = 0;
	let totalStudents = 0;
	let processedCount = 0;
	let skippedCount = 0;
	let errorCount = 0;
	let batchSize = 100;
	let selectedStudentIds = [];
	let previewLoaded = false;

	const nonce = '<?php echo esc_js(wp_create_nonce($nonce_action)); ?>';
	const schoolId = '<?php echo esc_js($current_school['id']); ?>';
	const sessionId = '<?php echo esc_js( $session_id ); ?>';
	const sessionLabel = '<?php echo esc_js( $session_label ); ?>';

	loadClasses();

	function loadClasses() {
		$('#wlsm_migration_class').html('<option value="">Loading classes...</option>');
		previewLoaded = false;
		selectedStudentIds = [];
		updateMigrateButton();
		
		$.ajax({
			url: ajaxurl,
			type: 'POST',
			data: {
				action: 'wlsm-educare-get-classes',
				nonce: nonce,
				school_id: schoolId
			},
			success: function(response) {
				if (response.success) {
					let options = '<option value=""><?php echo esc_js(__('Select a class...', 'school-management')); ?></option>';
					response.data.classes.forEach(function(cls) {
						options += '<option value="' + cls.name + '">' + cls.name + ' (' + cls.count + ' students)</option>';
					});
					$('#wlsm_migration_class').html(options);
				} else {
					$('#wlsm_migration_class').html('<option value="">Error loading classes</option>');
					alert('Error: ' + (response.data.message || 'Failed to load classes'));
				}
			},
			error: function(xhr, status, error) {
				$('#wlsm_migration_class').html('<option value="">Error loading classes</option>');
				console.error('AJAX Error:', status, error);
				alert('Error: Failed to communicate with server. Check browser console for details.');
			}
		});
	}

	function getSelectedStudentIds() {
		const ids = [];
		$('.wlsm-migrate-student:checked').each(function() {
			const id = parseInt($(this).val(), 10);
			if (id) {
				ids.push(id);
			}
		});
		return ids;
	}

	function updateSelectionCount() {
		selectedStudentIds = getSelectedStudentIds();
		const count = selectedStudentIds.length;
		const readyCount = $('.wlsm-migrate-student').length;
		$('#wlsm-selection-count').text(count + ' of ' + readyCount + ' ready student(s) selected');
		$('#wlsm-select-all-ready').prop('checked', readyCount > 0 && count === readyCount);
		updateMigrateButton();
	}

	function updateMigrateButton() {
		const canMigrate = !migrationInProgress && previewLoaded && getSelectedStudentIds().length > 0 && !!sessionId;
		$('#wlsm-start-migration').prop('disabled', !canMigrate);
	}

	function escHtml(text) {
		if (text === null || text === undefined) {
			return '';
		}
		return String(text)
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;');
	}

	$('#wlsm-refresh-classes').on('click', function() {
		loadClasses();
		$('#wlsm-migration-results').hide();
	});

	$('#wlsm_migration_class').on('change', function() {
		previewLoaded = false;
		selectedStudentIds = [];
		$('#wlsm-migration-results').hide();
		updateMigrateButton();
	});

	$(document).on('change', '#wlsm-select-all-ready', function() {
		const checked = $(this).is(':checked');
		$('.wlsm-migrate-student').prop('checked', checked);
		updateSelectionCount();
	});

	$(document).on('change', '.wlsm-migrate-student', function() {
		updateSelectionCount();
	});

	$('#wlsm-start-migration').on('click', function() {
		if (migrationInProgress) {
			return false;
		}

		if (!sessionId) {
			alert('No active session is selected. Please select a session before migrating students.');
			return false;
		}

		const class_name = $('#wlsm_migration_class').val();
		if (!class_name) {
			alert('Please select a class first');
			return false;
		}

		if (!previewLoaded) {
			alert('Please preview the class and select students first');
			return false;
		}

		selectedStudentIds = getSelectedStudentIds();
		if (!selectedStudentIds.length) {
			alert('Please select at least one ready student to migrate');
			return false;
		}

		const skipExisting = $('#wlsm_skip_existing').is(':checked') ? 1 : 0;
		batchSize = parseInt($('#wlsm_batch_size').val()) || 100;

		currentClass = class_name;
		currentOffset = 0;
		processedCount = 0;
		skippedCount = 0;
		errorCount = 0;
		totalStudents = selectedStudentIds.length;
		migrationInProgress = true;
		updateMigrateButton();

		$('#wlsm-migration-progress').show();
		$('#wlsm-preview-migration').prop('disabled', true);
		$('#wlsm-refresh-classes').prop('disabled', true);
		$('#wlsm-migration-log-content').text(
			'Starting migration for class: ' + class_name +
			' into session: ' + (sessionLabel || sessionId) +
			'\nSelected students: ' + selectedStudentIds.length + '\n'
		);
		$('#wlsm-migration-status').html(
			'Class: <strong>' + escHtml(class_name) + '</strong> | Selected: ' + selectedStudentIds.length
		);
		$('.progress-bar').css('width', '0%').text('0%');

		processBatch(class_name, currentOffset, skipExisting, batchSize);
	});

	function processBatch(class_name, offset, skipExisting, batchSize) {
		$.ajax({
			url: ajaxurl,
			type: 'POST',
			data: {
				action: 'wlsm-educare-migrate-students',
				nonce: nonce,
				school_id: schoolId,
				session_id: sessionId,
				skip_existing: skipExisting,
				class_name: class_name,
				offset: offset,
				batch_size: batchSize,
				student_ids: JSON.stringify(selectedStudentIds)
			},
			success: function(response) {
				if (response.success) {
					const data = response.data;
					processedCount += data.processed || 0;
					skippedCount += data.skipped || 0;
					errorCount += data.errors || 0;

					let logContent = $('#wlsm-migration-log-content').text();
					if (data.log) {
						logContent += data.log;
					}
					$('#wlsm-migration-log-content').text(logContent);
					$('#wlsm-migration-log').scrollTop($('#wlsm-migration-log')[0].scrollHeight);

					const totalProcessed = processedCount + skippedCount + errorCount;
					const progress = totalStudents > 0 ? Math.round(totalProcessed / totalStudents * 100) : 0;
					$('.progress-bar').css('width', progress + '%').text(progress + '%');

					$('#wlsm-migration-status').html(
						'Class: <strong>' + escHtml(class_name) + '</strong> | ' +
						'Processed: ' + processedCount + ' | Skipped: ' + skippedCount + ' | Errors: ' + errorCount +
						' | Selected: ' + totalStudents
					);

					if (data.has_more) {
						currentOffset = offset + batchSize;
						setTimeout(function() {
							processBatch(class_name, currentOffset, skipExisting, batchSize);
						}, 100);
					} else {
						$('#wlsm-migration-log-content').text(
							$('#wlsm-migration-log-content').text() +
							'\n=== Migration complete for class: ' + class_name + ' ===\n'
						);
						showResults();
						resetMigration();
					}
				} else {
					const errorMsg = response.data && response.data.message ? response.data.message : 'Unknown error';
					$('#wlsm-migration-log-content').text($('#wlsm-migration-log-content').text() + '\nError: ' + errorMsg);
					errorCount++;
					resetMigration();
				}
			},
			error: function(xhr, status, error) {
				console.error('AJAX Error:', status, error);
				$('#wlsm-migration-log-content').text(
					$('#wlsm-migration-log-content').text() +
					'\nError: Failed to communicate with server. Status: ' + status
				);
				errorCount++;
				resetMigration();
			}
		});
	}

	function showResults() {
		const resultsHtml =
			'<div class="alert alert-success">' +
				'<h6>Migration Complete!</h6>' +
				'<p><strong>Class:</strong> ' + escHtml(currentClass) + '</p>' +
				'<p><strong>Session:</strong> ' + escHtml(sessionLabel || sessionId) + '</p>' +
				'<p>Processed: ' + processedCount +
					' | Skipped: ' + skippedCount +
					' | Errors: ' + errorCount +
					' | Selected: ' + totalStudents +
				'</p>' +
			'</div>';
		$('#wlsm-migration-results-content').prepend(resultsHtml);
		$('#wlsm-migration-results').show();
	}

	function resetMigration() {
		migrationInProgress = false;
		$('#wlsm-preview-migration').prop('disabled', false);
		$('#wlsm-refresh-classes').prop('disabled', false);
		updateMigrateButton();
	}

	$('#wlsm-preview-migration').on('click', function() {
		const class_name = $('#wlsm_migration_class').val();
		if (!class_name) {
			alert('Please select a class first');
			return false;
		}

		if (!sessionId) {
			alert('No active session is selected. Please select a session before previewing.');
			return false;
		}

		$('#wlsm-preview-migration').prop('disabled', true);

		const skipExisting = $('#wlsm_skip_existing').is(':checked') ? 1 : 0;

		$.ajax({
			url: ajaxurl,
			type: 'POST',
			data: {
				action: 'wlsm-educare-preview-migration',
				nonce: nonce,
				school_id: schoolId,
				session_id: sessionId,
				class_name: class_name,
				skip_existing: skipExisting,
				limit: 2000
			},
			success: function(response) {
				$('#wlsm-preview-migration').prop('disabled', false);

				if (!response.success) {
					alert('Error: ' + (response.data.message || 'Failed to preview'));
					return;
				}

				function formatExistingMatches(matches) {
					if (!matches || !matches.length) {
						return '';
					}
					return matches.map(function(match) {
						const activeLabel = match.is_active ? 'Active' : 'Inactive';
						return '<div class="mb-1"><strong>' + escHtml(match.name) + '</strong><br>' +
							'<small>Class: ' + escHtml(match.class || '—') +
							' | Section: ' + escHtml(match.section || '—') +
							' | Session: ' + escHtml(match.session || '—') +
							' | Admission: ' + escHtml(match.admission_number || '—') +
							' | ' + activeLabel +
							' <em>(' + escHtml(match.match_reason) + ')</em></small></div>';
					}).join('');
				}

				const students = response.data.students || [];
				const readyCount = response.data.ready_count || 0;

				let previewHtml = '<div class="d-flex flex-wrap align-items-center justify-content-between mb-2">';
				previewHtml += '<h6 class="mb-2 mb-md-0">Preview for class: <strong>' + escHtml(class_name) + '</strong> (' + students.length + ' students, ' + readyCount + ' selectable)</h6>';
				previewHtml += '<div class="mb-2 mb-md-0">';
				previewHtml += '<button type="button" class="btn btn-sm btn-outline-secondary mr-1" id="wlsm-check-ready">Select all ready</button>';
				previewHtml += '<button type="button" class="btn btn-sm btn-outline-secondary" id="wlsm-uncheck-ready">Clear selection</button>';
				previewHtml += '</div></div>';
				previewHtml += '<p class="text-muted mb-2" id="wlsm-selection-count">0 of ' + readyCount + ' selectable student(s) selected</p>';
				previewHtml += '<div class="table-responsive" style="max-height: 480px; overflow-y: auto;">';
				previewHtml += '<table class="table table-bordered table-sm table-striped mb-0"><thead><tr>';
				previewHtml += '<th style="width:40px;"><input type="checkbox" id="wlsm-select-all-ready" title="Select all ready"></th>';
				previewHtml += '<th>Name</th><th>Regi No</th><th>Class</th><th>Group</th><th>Email</th><th>Status</th><th>Matched in WLSM</th>';
				previewHtml += '</tr></thead><tbody>';

				if (students.length === 0) {
					previewHtml += '<tr><td colspan="8" class="text-center">No students found in this class</td></tr>';
				} else {
					students.forEach(function(student) {
						const statusClass = student.status === 'READY' ? 'success' : (student.status === 'EXISTS' ? 'warning' : 'danger');
						let matchedCell = '—';
						if (student.status === 'EXISTS' && student.existing_matches && student.existing_matches.length) {
							matchedCell = formatExistingMatches(student.existing_matches);
						} else if (student.status === 'READY') {
							matchedCell = '<small class="text-muted">None</small>';
						} else if (student.status_detail) {
							matchedCell = '<small class="text-danger">' + escHtml(student.status_detail) + '</small>';
						}

						const canSelect = !!student.selectable;
						const forceAllowed = !!student.force_allowed;
						previewHtml += '<tr' + (canSelect ? ' class="table-success"' : '') + '>';
						previewHtml += '<td>';
						if (canSelect) {
							previewHtml += '<input type="checkbox" class="wlsm-migrate-student" value="' + escHtml(student.id) + '" checked>';
						} else {
							previewHtml += '<input type="checkbox" disabled title="Only selectable students can be migrated">';
						}
						previewHtml += '</td>';
						previewHtml += '<td>' + escHtml(student.name) + '</td>';
						previewHtml += '<td>' + escHtml(student.regi_no) + '</td>';
						previewHtml += '<td>' + escHtml(student.class) + '</td>';
						previewHtml += '<td>' + escHtml(student.group) + '</td>';
						previewHtml += '<td>' + escHtml(student.email) + '</td>';
						previewHtml += '<td><span class="badge badge-' + statusClass + '">' + escHtml(student.status) + '</span>';
						if (forceAllowed) {
							previewHtml += '<br><small class="text-success">Email/user match — force migrate allowed</small>';
						} else if (student.status === 'EXISTS') {
							previewHtml += '<br><small class="text-muted">Already exists in system</small>';
						} else if (student.status_detail) {
							previewHtml += '<br><small>' + escHtml(student.status_detail) + '</small>';
						}
						previewHtml += '</td>';
						previewHtml += '<td>' + matchedCell + '</td>';
						previewHtml += '</tr>';
					});
				}
				previewHtml += '</tbody></table></div>';

				$('#wlsm-migration-results-content').html(previewHtml);
				$('#wlsm-migration-results').show();
				previewLoaded = true;
				updateSelectionCount();

				$('#wlsm-check-ready').on('click', function() {
					$('.wlsm-migrate-student').prop('checked', true);
					updateSelectionCount();
				});
				$('#wlsm-uncheck-ready').on('click', function() {
					$('.wlsm-migrate-student').prop('checked', false);
					updateSelectionCount();
				});
			},
			error: function(xhr, status, error) {
				$('#wlsm-preview-migration').prop('disabled', false);
				console.error('AJAX Error:', status, error);
				alert('Error: Failed to communicate with server. Check browser console for details.');
			}
		});
	});
});
</script>
