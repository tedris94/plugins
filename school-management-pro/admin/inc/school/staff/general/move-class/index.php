<?php
defined( 'ABSPATH' ) || die();

$school_id  = $current_school['id'];
$session_id = $current_session['ID'];

$nonce_action = 'move-class-' . $session_id;

$classes = WLSM_M_Staff_Class::fetch_classes( $school_id );
?>
<div class="row">
	<div class="col-md-12">
		<div class="mt-2 text-center wlsm-section-heading-block">
			<span class="wlsm-section-heading">
				<i class="fas fa-exchange-alt"></i>
				<?php esc_html_e( 'Move Student Class', 'school-management' ); ?>
			</span>
		</div>

		<form action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" method="post" id="wlsm-move-class-form">

			<?php $nonce = wp_create_nonce( $nonce_action ); ?>
			<input type="hidden" name="<?php echo esc_attr( $nonce_action ); ?>" value="<?php echo esc_attr( $nonce ); ?>">

			<input type="hidden" name="action" value="<?php echo esc_attr( 'wlsm-move-student-class' ); ?>">

			<div class="wlsm-form-section">
				<div class="alert alert-info">
					<strong><?php esc_html_e( 'Note: ', 'school-management' ); ?></strong>
					<?php esc_html_e( 'Use this to correct student class placement within the current session. The student record, enrollment number, invoices, and attendance history are preserved.', 'school-management' ); ?>
				</div>

				<div class="row">
					<div class="col-md-12">
						<div class="wlsm-form-sub-heading wlsm-font-bold">
							<?php esc_html_e( 'Class Move', 'school-management' ); ?>
							<br>
							<small class="text-dark">
								<em><?php esc_html_e( 'Select the current class and the correct target class.', 'school-management' ); ?></em>
							</small>
						</div>
					</div>
				</div>

				<div class="form-row mt-2">
					<div class="form-group col-md-4">
						<div class="wlsm-font-bold mb-2 pb-1"><?php esc_html_e( 'Current Session', 'school-management' ); ?>:</div>
						<div class="ml-1"><?php echo esc_html( $current_session['label'] ); ?></div>
					</div>

					<div class="form-group col-md-4">
						<label for="wlsm_move_from_class" class="wlsm-font-bold">
							<span class="wlsm-important">*</span> <?php esc_html_e( 'Move From Class', 'school-management' ); ?>:
						</label>
						<?php
						if ( $restrict_to_section ) {
						?>
						<div class="ml-2">
							<?php echo esc_html( WLSM_M_Class::get_label_text( $restrict_to_section_detail->class_label ) ); ?>
						</div>
						<input type="hidden" name="from_class" id="wlsm_move_from_class" value="<?php echo esc_attr( $restrict_to_section_detail->class_id ); ?>">
						<?php
						} else {
						?>
						<select name="from_class" class="form-control selectpicker" id="wlsm_move_from_class" data-live-search="true">
							<option value=""><?php esc_html_e( 'Select Class', 'school-management' ); ?></option>
							<?php foreach ( $classes as $class ) { ?>
							<option value="<?php echo esc_attr( $class->ID ); ?>">
								<?php echo esc_html( WLSM_M_Class::get_label_text( $class->label ) ); ?>
							</option>
							<?php } ?>
						</select>
						<?php
						}
						?>
					</div>

					<div class="form-group col-md-4">
						<label for="wlsm_move_to_class" class="wlsm-font-bold">
							<span class="wlsm-important">*</span> <?php esc_html_e( 'Move To Class', 'school-management' ); ?>:
						</label>
						<select name="to_class" class="form-control selectpicker" id="wlsm_move_to_class" data-live-search="true">
							<option value=""><?php esc_html_e( 'Select Class', 'school-management' ); ?></option>
							<?php foreach ( $classes as $class ) { ?>
							<option value="<?php echo esc_attr( $class->ID ); ?>">
								<?php echo esc_html( WLSM_M_Class::get_label_text( $class->label ) ); ?>
							</option>
							<?php } ?>
						</select>
					</div>
				</div>
			</div>

			<div class="row mt-2">
				<div class="col-md-12 text-center">
					<button type="button" class="btn btn-sm btn-primary" id="wlsm-manage-class-move-btn" data-nonce="<?php echo esc_attr( wp_create_nonce( 'manage-class-move' ) ); ?>">
						<?php esc_html_e( 'Manage Class Move', 'school-management' ); ?>
					</button>
				</div>
			</div>

			<div class="wlsm-students-to-move mt-2"></div>

		</form>
	</div>
</div>

<script>
jQuery(document).ready(function($) {
	window.wlsmMoveClassInlineInit = true;

	var moveClassFormId = '#wlsm-move-class-form';
	var moveClassForm = $(moveClassFormId);
	var manageNonce = '<?php echo esc_js( wp_create_nonce( 'manage-class-move' ) ); ?>';

	function wlsmMoveClassGetVal(selector) {
		var $el = $(selector);
		if ($el.length && $el.hasClass('selectpicker') && typeof $el.selectpicker === 'function') {
			var val = $el.selectpicker('val');
			return Array.isArray(val) ? val[0] : val;
		}
		return $el.val();
	}

	function wlsmMoveClassShowErrors(response) {
		if (response && response.data && $.isPlainObject(response.data)) {
			var messages = [];
			$.each(response.data, function(key, message) {
				messages.push(message);
			});
			if (messages.length) {
				alert(messages.join('\n'));
				return;
			}
		}
		var message = (response && response.data) ? response.data : '<?php echo esc_js( __( 'An error occurred. Please try again.', 'school-management' ) ); ?>';
		alert(message);
	}

	$('#wlsm-manage-class-move-btn').on('click', function(e) {
		e.preventDefault();

		var btn = $(this);
		var studentsToMove = $('.wlsm-students-to-move');
		var fromClass = wlsmMoveClassGetVal('#wlsm_move_from_class');
		var toClass = wlsmMoveClassGetVal('#wlsm_move_to_class');

		if (!fromClass) {
			alert('<?php echo esc_js( __( 'Please select move from class.', 'school-management' ) ); ?>');
			return;
		}
		if (!toClass) {
			alert('<?php echo esc_js( __( 'Please select move to class.', 'school-management' ) ); ?>');
			return;
		}
		if (fromClass === toClass) {
			alert('<?php echo esc_js( __( 'Target class must be different from the current class.', 'school-management' ) ); ?>');
			return;
		}

		btn.prop('disabled', true);

		$.ajax({
			url: ajaxurl,
			type: 'POST',
			data: {
				action: 'wlsm-manage-class-move',
				nonce: manageNonce,
				from_class: fromClass,
				to_class: toClass
			},
			success: function(response) {
				if (response.success) {
					studentsToMove.html(response.data.html);
				} else {
					wlsmMoveClassShowErrors(response);
				}
			},
			error: function(xhr) {
				console.error('Move class error:', xhr.responseText);
				alert('<?php echo esc_js( __( 'Failed to communicate with server. Please try again.', 'school-management' ) ); ?>');
			},
			complete: function() {
				btn.prop('disabled', false);
			}
		});
	});

	$(document).on('click', '#wlsm-move-student-class-btn', function(e) {
		e.preventDefault();

		var moveBtn = $(this);

		if (typeof $.confirm === 'undefined') {
			if (!confirm(moveBtn.data('message-content'))) {
				return;
			}
			moveClassForm.submit();
			return;
		}

		$.confirm({
			title: moveBtn.data('message-title'),
			content: moveBtn.data('message-content'),
			type: 'green',
			useBootstrap: false,
			buttons: {
				confirm: {
					text: moveBtn.data('submit'),
					btnClass: 'btn-success',
					action: function() {
						moveClassForm.ajaxSubmit({
							beforeSubmit: function() {
								moveBtn.prop('disabled', true);
								return true;
							},
							success: function(response) {
								if (response.success) {
									alert(response.data.message);
									window.location.reload();
								} else {
									wlsmMoveClassShowErrors(response);
								}
							},
							error: function(xhr) {
								console.error('Move class submit error:', xhr.responseText);
								alert('<?php echo esc_js( __( 'Failed to communicate with server. Please try again.', 'school-management' ) ); ?>');
							},
							complete: function() {
								moveBtn.prop('disabled', false);
							}
						});
					}
				},
				cancel: {
					text: moveBtn.data('cancel'),
					action: function() {}
				}
			}
		});
	});

	$(document).on('change', '#wlsm-move-select-all', function() {
		$('.wlsm-move-select-single').prop('checked', $(this).is(':checked'));
	});
});
</script>
