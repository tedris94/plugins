(function($) {
	// ...existing code...
	$(document).ready(function() {

		// Function: Initialize Datatable.
		function wlsmInitializeTable(table, data, dataExport = false, disableOrdering = [], customOptions = {}) {
			// Skip when the target table is not on this page.
			if (!table || !table.length) {
				return;
			}
			// Check if DataTable is available
			if (typeof $.fn.DataTable === 'undefined') {
				console.error('DataTables library not loaded');
				return;
			}

			var wlsmStripWpAdminSuffix = function(raw) {
				if (!raw) {
					return '';
				}
				return String(raw).replace(/\s*[\u2013\u2014\-]\s*WordPress\s*$/i, '').trim();
			};
			var wlsmSanitizeExportFilename = function(name) {
				return wlsmStripWpAdminSuffix(name).replace(/[\\\/:*?"<>|]+/g, '-').replace(/\s+/g, ' ').trim();
			};
			var wlsmExportTitle = wlsmStripWpAdminSuffix(document.title);
			var wlsmExportFilename = wlsmSanitizeExportFilename(document.title || wlsmExportTitle);
			
			var ajaxRequestData = typeof data === 'function'
				? data
				: function(d) {
					return $.extend({}, data, d);
				};

			var tableOptions = {
				'processing': true,
				'serverSide': true,
				'responsive': true,
				'order': [],
				'ajax': {
					url: ajaxurl,
					type: 'POST',
					data: ajaxRequestData,
					complete: function(event, xhr, settings) {
						var wlsmExportBtn = $('#wlsm-export-table-btn');
						wlsmExportBtn.hide();
						if(dataExport) {
							var json = event.responseJSON;
							if(json && json.hasOwnProperty('recordsTotal') && (json.recordsTotal > 0) && json.hasOwnProperty('export')) {
								var exportFields = json.export;
								$('#wlsm-export-nonce').val(exportFields['nonce']);
								$('#wlsm-export-action').val(exportFields['action']);
								$('#wlsm-export-filter').val(exportFields['filter']);

								if(exportFields.hasOwnProperty('data')) {
									var exportFieldsInputs = $('.wlsm-export-fields');
									var exportFieldsData = exportFields['data'];
									for(var exportKey in exportFieldsData) {
										exportFieldsInputs.append('<input type="hidden" name="' + exportKey + '" value="' + exportFieldsData[exportKey] + '">');
									}
								}

								wlsmExportBtn.show();
							}
							if (json && json.hasOwnProperty('total') && $('#expense_total_by_date').length) {
								$('#expense_total_by_date').html(json.total);
							}
						}
					}
				},
				'deferRender': true,
				'language': {
					'processing': wlsmloadingtext
				},
				'lengthMenu': [25, 50, 100, 200],
				'columnDefs': [
					{
						'targets': disableOrdering,
						'orderable': false
					}
				],
				dom: 'lBfrtip',
				buttons: [
				{
					extend: 'copy',
					exportOptions: {
						columns: ':visible',
						modifier: { page: 'all' }
					}
				},{
					extend: 'csv',
					filename: wlsmExportFilename,
					exportOptions: {
						columns: ':visible',
						modifier: { page: 'all' }
					}
				},{
					extend: 'excel',
					title: wlsmExportTitle,
					filename: wlsmExportFilename,
					exportOptions: {
						columns: ':visible',
						modifier: { page: 'all' }
					}
				},{
					extend: 'pdfHtml5',
					title: wlsmExportTitle,
					filename: wlsmExportFilename,
					exportOptions: {
						columns: ':visible',
						modifier: { page: 'all' }
					},
				},{
					extend: 'print',
					title: wlsmExportTitle,
					exportOptions: {
						columns: ':visible',
						modifier: { page: 'all' }
					},
				},'colvis'],
				language: {
					lengthMenu: 'Display _MENU_ records',
					zeroRecords: '-',
					info: `${showing} _START_ to _END_ of _TOTAL_ ${records}`,
					infoEmpty: `${showing} 0 to 0 of 0 ${records}`,
					'search': search,
					'paginate': {
					  'previous': next,
					  'next': previous
					},
				  }
			};

			table.DataTable($.extend(true, {}, tableOptions, customOptions));
		}

		// Manager: Schools Table.
		var schoolsTable = $('#wlsm-schools-table');
		wlsmInitializeTable(schoolsTable, { action: 'wlsm-fetch-schools' });

		// Manager: School Classes Table.
		var schoolClassesTable = $('#wlsm-school-classes-table');
		var school = schoolClassesTable.data('school');
		var nonce = schoolClassesTable.data('nonce');
		if ( school && nonce ) {
			var data = { action: 'wlsm-fetch-school-classes', school: school };
			data['school-classes-' + school] = nonce;
			wlsmInitializeTable(schoolClassesTable, data);
		}

		// Manager: Admins Table.
		var schoolAdminsTable = $('#wlsm-school-admins-table');
		var school = schoolAdminsTable.data('school');
		var nonce = schoolAdminsTable.data('nonce');
		if ( school && nonce ) {
			var data = { action: 'wlsm-fetch-school-admins', school: school };
			data['school-admins-' + school] = nonce;
			wlsmInitializeTable(schoolAdminsTable, data);
		}

		// Manager: Classes Table.
		var classesTable = $('#wlsm-classes-table');
		wlsmInitializeTable(classesTable, { action: 'wlsm-fetch-classes' });

		// Manager: Sessions Table.
		var sessionsTable = $('#wlsm-sessions-table');
		wlsmInitializeTable(sessionsTable, { action: 'wlsm-fetch-sessions' });

		// Copy target content to clipboard on click.
		function copyToClipboard(selector, target) {
			$(document).on('click', selector, function () {
				var value = $(target).text();
				var temp = $('<input>');
				$('body').append(temp);
				temp.val(value).select();
				document.execCommand('copy');
				temp.remove();
				toastr.success();
			});
		}

		// Initialize datatable without server side.
		function wlsmInitializeDataTable(selector, length = [25, 50, 100, 200], action = '', data = '', exportButtons = '') {
			var options = {
				'responsive': true,
				'order': [],
				'language': {
					'processing': wlsmloadingtext
				},
				'pageLength': 0,
				'lengthMenu': length
			}
			if(action) {
				options['ajax'] = {
					url: ajaxurl + '?security=' + wlsmsecurity + '&action=' + action + data,
					dataSrc: 'data'
				};
			}
			if(exportButtons) {
				options['aaSorting'] = [];
				options['lengthChange'] = false;
				options['dom'] = 'lBfrtip';
				options['select'] = true;
				options['buttons'] = exportButtons;
			}
			selector.DataTable(options);
		}

		// Copy shortcodes.
		copyToClipboard('#wlsm_school_register_copy_btn', '#wlsm_school_register_shortcode');
		copyToClipboard('#wlsm_school_management_fees_copy_btn', '#wlsm_school_management_fees_shortcode');
		copyToClipboard('#wlsm_school_management_account_copy_btn', '#wlsm_school_management_account_shortcode');
		copyToClipboard('#wlsm_school_management_inquiry_copy_btn', '#wlsm_school_management_inquiry_shortcode');
		copyToClipboard('#wlsm_school_management_registration_copy_btn', '#wlsm_school_management_registration_shortcode');
		copyToClipboard('#wlsm_school_management_staff_registration_copy_btn', '#wlsm_school_management_staff_registration_shortcode');
		copyToClipboard('#wlsm_school_management_fees_default_session_copy_btn', '#wlsm_school_management_fees_default_session_shortcode');
		copyToClipboard('#wlsm_school_management_exam_time_table_copy_btn', '#wlsm_school_management_exam_time_table_shortcode');
		copyToClipboard('#wlsm_school_management_exam_admit_card_copy_btn', '#wlsm_school_management_exam_admit_card_shortcode');
		copyToClipboard('#wlsm_school_management_exam_result_copy_btn', '#wlsm_school_management_exam_result_shortcode');
		copyToClipboard('#wlsm_school_management_certificate_copy_btn', '#wlsm_school_management_certificate_shortcode');
		copyToClipboard('#wlsm_school_management_lesson_copy_btn', '#wlsm_school_management_lesson_shortcode');
		copyToClipboard('#wlsm_school_management_invoice_history_copy_btn', '#wlsm_school_management_invoice_history_shortcode');
		copyToClipboard('#wlsm_zoom_redirect_copy_btn', '#wlsm_zoom_redirect_shortcode');
		copyToClipboard('#wlsm_school_management_noticeboard_copy_btn', '#wlsm_school_management_noticeboard_shortcode');

		// Loading icon variables.
		var loaderContainer = $('<span/>', {
			'class': 'wlsm-loader ml-2'
		});
		var loader = $('<img/>', {
			'src': wlsmadminurl + 'images/spinner.gif',
			'class': 'wlsm-loader-image mb-1'
		});

		// Function: Before Submit.
		function wlsmBeforeSubmit(button) {
			$('div.text-danger').remove();
			$(".is-invalid").removeClass("is-invalid");
			$('.wlsm .alert-dismissible').remove();
			button.prop('disabled', true);
			loaderContainer.insertAfter(button);
			loader.appendTo(loaderContainer);
			return true;
		}

		// Function: Display Form Erros.
		function wlsmDisplayFormErrors(response, formId) {
			if(response.data && $.isPlainObject(response.data)) {
				$(formId + ' :input').each(function() {
					var input = this;
					$(input).removeClass('is-invalid');
					if(response.data[input.name]) {
						var errorSpan = '<div class="text-danger mt-1">' + response.data[input.name] + '</div>';
						$(input).addClass('is-invalid');
						$(errorSpan).insertAfter(input);
					}
				});
			} else {
				var errorSpan = '<div class="text-danger mt-3">' + response.data + '<hr></div>';
				$(errorSpan).insertBefore(formId);
				toastr.error(response.data);
			}
		}

		// Function: Show Success Alert.
		function wlsmShowSuccessAlert(message, formId) {
			var alertBox = '<div class="mt-2 alert alert-success alert-dismissible" role="alert"><button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button><span class="wlsm-font-bold"><i class="fa fa-check"></i> &nbsp;' + message + '</span></div>';
			$(alertBox).insertBefore(formId);
		}

		// Function: Display Form Error.
		function wlsmDisplayFormError(response, formId, button) {
			button.prop('disabled', false);
			var errorSpan = '<div class="text-danger mt-2"><span class="wlsm-font-bold">' + response.status + '</span>: ' + response.statusText + '<hr></div>';
			$(errorSpan).insertBefore(formId);
			toastr.error(response.data);
		}

		// Function: Complete.
		function wlsmComplete(button) {
			button.prop('disabled', false);
			loaderContainer.remove();
		}

		var subHeader = '.wlsm-sub-header-left';

		// Function: Action.
		function wlsmAction(event, element, data, performActions, color = 'red', showLoadingIcon = false) {
			event.preventDefault();
			$('.wlsm .alert-dismissible').remove();
			var button = $(element);
			var title = button.data('message-title');
			var content = button.data('message-content');
			var cancel = button.data('cancel');
			var submit = button.data('submit');
			$.confirm({
				title: title,
				content: content,
				type: color,
				useBootstrap: false,
				buttons: {
					formSubmit: {
						text: submit,
           				btnClass: 'btn-' + color,
						action: function () {
							$.ajax({
								data: data,
								url: ajaxurl,
								type: 'POST',
								beforeSend: function(xhr) {
									$('.wlsm .alert-dismissible').remove();
									if(showLoadingIcon) {
										return wlsmBeforeSubmit(button);
									}
								},
								success: function(response) {
									if(response.success) {
										var alertBox = '<div class="alert alert-success alert-dismissible clearfix" role="alert"><button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button><strong><i class="fa fa-check"></i> &nbsp;' + response.data.message + '</strong></div>';
										$(alertBox).insertBefore(subHeader);
										toastr.success(
											response.data.message,
											'',
											{
												timeOut: 600,
												fadeOut: 600,
												closeButton: true,
												progressBar: true,
												onHidden: function() {
													performActions(response);
												}
											}
										);
									} else {
										toastr.error(response.data);
										var errorSpan = '<div class="alert alert-danger alert-dismissible clearfix" role="alert"><button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button><strong>' + response.data + '</strong></div>';
										$(errorSpan).insertBefore(subHeader);
									}
								},
								error: function(response) {
									toastr.error(response.status + ': ' + response.statusText);
									var errorSpan = '<div class="alert alert-danger alert-dismissible clearfix" role="alert"><button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button><strong>' + response.status + '</strong>: ' + response.statusText + '</div>';
									$(errorSpan).insertBefore(subHeader);
								},
								complete: function(event, xhr, settings) {
									if(showLoadingIcon) {
										wlsmComplete(button);
									}
								},
							});
						}
					},
					cancel: {
						text: cancel,
						action: function () {
							$('.wlsm .alert-dismissible').remove();
						}
					}
				}
			});
		}

		// Manager: Save school.
		var saveSchoolFormId = '#wlsm-save-school-form';
		var saveSchoolForm = $(saveSchoolFormId);
		var saveSchoolBtn = $('#wlsm-save-school-btn');
		saveSchoolForm.ajaxForm({
			beforeSubmit: function(arr, $form, options) {
				return wlsmBeforeSubmit(saveSchoolBtn);
			},
			success: function(response) {
				if(response.success) {
					wlsmShowSuccessAlert(response.data.message, saveSchoolFormId);
					toastr.success(response.data.message);
					if(response.data.hasOwnProperty('reload') && response.data.reload) {
						window.location.reload();
					} else if(response.data.hasOwnProperty('reset') && response.data.reset) {
						saveSchoolForm[0].reset();
					} else {
						$('.wlsm-page-heading-box').load(location.href + " " + '.wlsm-page-heading', function () {});
					}
				} else {
					wlsmDisplayFormErrors(response, saveSchoolFormId);
				}
			},
			error: function(response) {
				wlsmDisplayFormError(response, saveSchoolFormId, saveSchoolBtn);
			},
			complete: function(event, xhr, settings) {
				wlsmComplete(saveSchoolBtn);
			}
		});

		function wlsmDelay(callback, ms) {
			var timer = 0;
			return function() {
				var context = this, args = arguments;
				clearTimeout(timer);
				timer = setTimeout(function () {
					callback.apply(context, args);
				}, ms || 0);
			};
		}

		function wlsmPad(pad, str) {
			return (pad + str).slice(-pad.length);
		}

		function wlsmUpdateEnrollmentPreview() {
			var prefix = $('input[name="enrollment_prefix"]').val();
			var base = $('input[name="enrollment_base"]').val();
			var padding = $('input[name="enrollment_padding"]').val();

			base = parseInt(base);
			padding = parseInt(padding);

			var defaultBase = saveSchoolForm.data('default-enrollment-base');
			var defaultPadding = saveSchoolForm.data('default-enrollment-padding');

			if(isNaN(base)) {
				base = defaultBase;
			}
			if(isNaN(padding)) {
				padding = defaultPadding;
			}

			var paddedValue = wlsmPad('0'.repeat(padding), 1 + base);

			$('.wlsm-enrollment-text').text(prefix + paddedValue);
		}

		// On change enrollment prefix.
		$(document).on('keyup', '#wlsm-save-school-form input[name="enrollment_prefix"]', wlsmDelay(function(event) {
			wlsmUpdateEnrollmentPreview();
		}, 500));

		// On change enrollment base.
		$(document).on('keyup', '#wlsm-save-school-form input[name="enrollment_base"]', wlsmDelay(function(event) {
			wlsmUpdateEnrollmentPreview();
		}, 500));

		// On change enrollment padding.
		$(document).on('keyup', '#wlsm-save-school-form input[name="enrollment_padding"]', wlsmDelay(function(event) {
			wlsmUpdateEnrollmentPreview();
		}, 500));

		function wlsmUpdateAdmissionPreview() {
			var prefix = $('input[name="admission_prefix"]').val();
			var base = $('input[name="admission_base"]').val();
			var padding = $('input[name="admission_padding"]').val();

			base = parseInt(base);
			padding = parseInt(padding);

			var defaultBase = saveSchoolForm.data('default-admission-base');
			var defaultPadding = saveSchoolForm.data('default-admission-padding');

			if(isNaN(base)) {
				base = defaultBase;
			}
			if(isNaN(padding)) {
				padding = defaultPadding;
			}

			var paddedValue = wlsmPad('0'.repeat(padding), 1 + base);

			$('.wlsm-admission-text').text(prefix + paddedValue);
		}

		// On change admission prefix.
		$(document).on('keyup', '#wlsm-save-school-form input[name="admission_prefix"]', wlsmDelay(function(event) {
			wlsmUpdateAdmissionPreview();
		}, 500));

		// On change admission base.
		$(document).on('keyup', '#wlsm-save-school-form input[name="admission_base"]', wlsmDelay(function(event) {
			wlsmUpdateAdmissionPreview();
		}, 500));

		// On change admission padding.
		$(document).on('keyup', '#wlsm-save-school-form input[name="admission_padding"]', wlsmDelay(function(event) {
			wlsmUpdateAdmissionPreview();
		}, 500));

		// Manager: Delete school.
		$(document).on('click', '.wlsm-delete-school', function(event) {
			event.preventDefault();
			var schoolId = $(this).data('school');
			var nonce = $(this).data('nonce');
			var data = "school_id=" + schoolId + "&delete-school-" + schoolId + "=" + nonce + "&action=wlsm-delete-school";
			var performActions = function() {
				schoolsTable.DataTable().ajax.reload(null, false);
			}
			wlsmAction(event, this, data, performActions);
		});

		// Manager: Delete school class.
		$(document).on('click', '.wlsm-delete-school-class', function(event) {
			event.preventDefault();
			var classId = $(this).data('class');
			var schoolId = $(this).data('school');
			var nonce = $(this).data('nonce');
			var data = "school_id=" + schoolId + "&class_id=" + classId + "&delete-school-class-" + classId + "=" + nonce + "&action=wlsm-delete-school-class";
			var performActions = function() {
				window.location.reload();
			}
			wlsmAction(event, this, data, performActions);
		});

		// Manager: Set school.
		$(document).on('click', '.wlsm-school-card-link', function(event) {
			event.preventDefault();
			var nonce = $(this).data('nonce');
			var school = $(this).data('school');
			$.ajax({
				data: "school=" + school + "&set-school-" + school + "=" + nonce + "&action=wlsm-set-school",
				url: ajaxurl,
				type: 'POST',
				beforeSend: function(xhr) {
					$('.wlsm .alert-dismissible').remove();
				},
				success: function(response) {
					if(response.success) {
						toastr.success(response.data.message);
						window.location.href = response.data.url;
					} else {
						if ( response.data ) {
							toastr.error(response.data);
						}
					}
				},
				error: function(response) {
					if ( response.data ) {
						toastr.error(response.data);
					}
				}
			});
		});

		// Manager: Autocomplete classes.
		var classSearch = $('#wlsm_class_search');
		$('#wlsm_class_search').autocomplete({
			minLength: 1,
			source: function(request, response) {
				$.ajax({
					data: 'action=wlsm-get-keyword-classes&keyword=' + request.term,
					url: ajaxurl,
					type: 'POST',
					success: function(res) {
						if(res.success) {
							response(res.data);
						} else {
							response([]);
						}
					}
				});
			},
			select: function(event, ui) {
				classSearch.val('');
				var id = ui.item.ID;
				var label = ui.item.label;
				var classesInput = $('.wlsm_school_classes_input');
				if(classesInput) {
					var classesToAdd = classesInput.map(function() { return $(this).val(); }).get();
					if(-1 !== $.inArray(id, classesToAdd)) {
						return false;
					}
				}
				if(id) {
					$('.wlsm_school_classes').append('' +
						'<div class="wlsm-school-class-item mb-1">' +
							'<input class="wlsm_school_classes_input" type="hidden" name="classes[]" value="' + id + '">' +
							'<span class="wlsm-badge badge badge-info">' +
								label +
							'</span>' + '&nbsp;<i class="fa fa-times bg-danger text-white wlsm-remove-item"></i>' +
						'</div>' +
					'');
					return false;
				}
				return false;
			}
		});

		// Remove parent on click
		$(document).on('click', '.wlsm-remove-item', function() {
			$(this).parent().remove();
		});

		// Manager: Assign school classes.
		var assignClassesFormId = '#wlsm-assign-classes-form';
		var assignClassesForm = $(assignClassesFormId);
		var assignClassesBtn = $('#wlsm-assign-classes-btn');
		assignClassesForm.ajaxForm({
			beforeSubmit: function(arr, $form, options) {
				return wlsmBeforeSubmit(assignClassesBtn);
			},
			success: function(response) {
				if(response.success) {
					wlsmShowSuccessAlert(response.data.message, assignClassesFormId);
					toastr.success(response.data.message);
					// schoolClassesTable.DataTable().ajax.reload(null, false);
					window.location.reload();
					$('.wlsm_school_classes').html('');
				} else {
					wlsmDisplayFormErrors(response, assignClassesFormId);
				}
			},
			error: function(response) {
				wlsmDisplayFormError(response, assignClassesFormId, assignClassesBtn);
			},
			complete: function(event, xhr, settings) {
				wlsmComplete(assignClassesBtn);
			}
		});

		// Manager: Add new or existing admin user.
		var existingUser = $('.wlsm-assign-exisitng-user');
		var newUser = $('.wlsm-assign-new-user');
		$(document).on('change', 'input[name="new_or_existing"]', function(event) {
			var user = this.value;
			$('.wlsm-assign-user').hide();
			if('new_user' === user) {
				newUser.fadeIn();
			} else {
				existingUser.fadeIn();
			}
		});

		// Manager: Assign school admin.
		var assignAdminFormId = '#wlsm-assign-admin-form';
		var assignAdminForm = $(assignAdminFormId);
		var assignAdminBtn = $('#wlsm-assign-admin-btn');
		assignAdminForm.ajaxForm({
			beforeSubmit: function(arr, $form, options) {
				return wlsmBeforeSubmit(assignAdminBtn);
			},
			success: function(response) {
				if(response.success) {
					wlsmShowSuccessAlert(response.data.message, assignAdminFormId);
					toastr.success(response.data.message);
					if(response.data.hasOwnProperty('reload') && response.data.reload) {
						window.location.reload();
					} else if(response.data.hasOwnProperty('reset') && response.data.reset) {
						assignAdminForm[0].reset();
					}
					schoolAdminsTable.DataTable().ajax.reload(null, false);
				} else {
					wlsmDisplayFormErrors(response, assignAdminFormId);
				}
			},
			error: function(response) {
				wlsmDisplayFormError(response, assignAdminFormId, assignAdminBtn);
			},
			complete: function(event, xhr, settings) {
				wlsmComplete(assignAdminBtn);
			}
		});

		// Manager: Save new or existing admin user.
		var saveAdminExistingUser = $('.wlsm-school-admin-existing-user');
		var saveAdminNewUser = $('.wlsm-school-admin-new-user');
		$(document).on('change', 'input[name="save_new_or_existing"]', function(event) {
			var user = this.value;
			$('.wlsm-save-school-admin').hide();
			if('new_user' === user) {
				saveAdminNewUser.fadeIn();
			} else {
				saveAdminExistingUser.fadeIn();
			}
		});

		// Manager: Save school admin.
		var saveSchoolAdminFormId = '#wlsm-save-school-admin-form';
		var saveSchoolAdminForm = $(saveSchoolAdminFormId);
		var saveSchoolAdminBtn = $('#wlsm-save-school-admin-btn');
		saveSchoolAdminForm.ajaxForm({
			beforeSubmit: function(arr, $form, options) {
				return wlsmBeforeSubmit(saveSchoolAdminBtn);
			},
			success: function(response) {
				if(response.success) {
					wlsmShowSuccessAlert(response.data.message, saveSchoolAdminFormId);
					toastr.success(response.data.message);
					if(response.data.hasOwnProperty('reload') && response.data.reload) {
						window.location.reload();
					}
				} else {
					wlsmDisplayFormErrors(response, saveSchoolAdminFormId);
				}
			},
			error: function(response) {
				wlsmDisplayFormError(response, saveSchoolAdminFormId, saveSchoolAdminBtn);
			},
			complete: function(event, xhr, settings) {
				wlsmComplete(saveSchoolAdminBtn);
			}
		});

		// Manager: Delete school admin.
		$(document).on('click', '.wlsm-delete-school-admin', function(event) {
			var staffId = $(this).data('admin');
			var nonce = $(this).data('nonce');
			var data = "staff_id=" + staffId + "&delete-school-admin-" + staffId + "=" + nonce + "&action=wlsm-delete-school-admin";
			var performActions = function() {
				schoolAdminsTable.DataTable().ajax.reload(null, false);
			}
			wlsmAction(event, this, data, performActions);
		});

		// Manager: Save class.
		var saveClassFormId = '#wlsm-save-class-form';
		var saveClassForm = $(saveClassFormId);
		var saveClassBtn = $('#wlsm-save-class-btn');
		saveClassForm.ajaxForm({
			beforeSubmit: function(arr, $form, options) {
				return wlsmBeforeSubmit(saveClassBtn);
			},
			success: function(response) {
				if(response.success) {
					wlsmShowSuccessAlert(response.data.message, saveClassFormId);
					toastr.success(response.data.message);
					if(response.data.hasOwnProperty('reload') && response.data.reload) {
						window.location.reload();
					} else if(response.data.hasOwnProperty('reset') && response.data.reset) {
						saveClassForm[0].reset();
					} else {
						$('.wlsm-page-heading-box').load(location.href + " " + '.wlsm-page-heading', function () {});
					}
				} else {
					wlsmDisplayFormErrors(response, saveClassFormId);
				}
			},
			error: function(response) {
				wlsmDisplayFormError(response, saveClassFormId, saveClassBtn);
			},
			complete: function(event, xhr, settings) {
				wlsmComplete(saveClassBtn);
			}
		});

		// Manager: Delete class.
		$(document).on('click', '.wlsm-delete-class', function(event) {
			var classId = $(this).data('class');
			var nonce = $(this).data('nonce');
			var data = "class_id=" + classId + "&delete-class-" + classId + "=" + nonce + "&action=wlsm-delete-class";
			var performActions = function() {
				classesTable.DataTable().ajax.reload(null, false);
			}
			wlsmAction(event, this, data, performActions);
		});

		// Manager: Save session.
		var saveSessionFormId = '#wlsm-save-session-form';
		var saveSessionForm = $(saveSessionFormId);
		var saveSessionBtn = $('#wlsm-save-session-btn');
		saveSessionForm.ajaxForm({
			beforeSubmit: function(arr, $form, options) {
				return wlsmBeforeSubmit(saveSessionBtn);
			},
			success: function(response) {
				if(response.success) {
					wlsmShowSuccessAlert(response.data.message, saveSessionFormId);
					toastr.success(response.data.message);
					if(response.data.hasOwnProperty('reload') && response.data.reload) {
						window.location.reload();
					} else if(response.data.hasOwnProperty('reset') && response.data.reset) {
						saveSessionForm[0].reset();
					} else {
						$('.wlsm-page-heading-box').load(location.href + " " + '.wlsm-page-heading', function () {});
					}
				} else {
					wlsmDisplayFormErrors(response, saveSessionFormId);
				}
			},
			error: function(response) {
				wlsmDisplayFormError(response, saveSessionFormId, saveSessionBtn);
			},
			complete: function(event, xhr, settings) {
				wlsmComplete(saveSessionBtn);
			}
		});

		// Manager: Save category.
		var saveCategoryFormId = '#wlsm-save-category-form';
		var saveCategoryForm = $(saveCategoryFormId);
		var saveCategoryBtn = $('#wlsm-save-category-btn');
		saveCategoryForm.ajaxForm({
			beforeSubmit: function(arr, $form, options) {
				return wlsmBeforeSubmit(saveCategoryBtn);
			},
			success: function(response) {
				if(response.success) {
					wlsmShowSuccessAlert(response.data.message, saveCategoryFormId);
					toastr.success(response.data.message);
					if(response.data.hasOwnProperty('reload') && response.data.reload) {
						window.location.reload();
					} else if(response.data.hasOwnProperty('reset') && response.data.reset) {
						saveCategoryForm[0].reset();
					} else {
						$('.wlsm-page-heading-box').load(location.href + " " + '.wlsm-page-heading', function () {});
					}
				} else {
					wlsmDisplayFormErrors(response, saveCategoryFormId);
				}
			},
			error: function(response) {
				wlsmDisplayFormError(response, saveCategoryFormId, saveCategoryBtn);
			},
			complete: function(event, xhr, settings) {
				wlsmComplete(saveCategoryBtn);
			}
		});

		// Manager: Delete category.
		$(document).on('click', '.wlsm-delete-category', function(event) {
			var categoryId = $(this).data('category');
			var nonce = $(this).data('nonce');
			var data = "category_id=" + categoryId + "&delete-category-" + categoryId + "=" + nonce + "&action=wlsm-delete-category";
			var performActions = function() {
				classesTable.DataTable().ajax.reload(null, false);
			}
			wlsmAction(event, this, data, performActions);
		});

		// Manager: Save session.
		var saveSessionFormId = '#wlsm-save-session-form';
		var saveSessionForm = $(saveSessionFormId);
		var saveSessionBtn = $('#wlsm-save-session-btn');
		saveSessionForm.ajaxForm({
			beforeSubmit: function(arr, $form, options) {
				return wlsmBeforeSubmit(saveSessionBtn);
			},
			success: function(response) {
				if(response.success) {
					wlsmShowSuccessAlert(response.data.message, saveSessionFormId);
					toastr.success(response.data.message);
					if(response.data.hasOwnProperty('reload') && response.data.reload) {
						window.location.reload();
					} else if(response.data.hasOwnProperty('reset') && response.data.reset) {
						saveSessionForm[0].reset();
					} else {
						$('.wlsm-page-heading-box').load(location.href + " " + '.wlsm-page-heading', function () {});
					}
				} else {
					wlsmDisplayFormErrors(response, saveSessionFormId);
				}
			},
			error: function(response) {
				wlsmDisplayFormError(response, saveSessionFormId, saveSessionBtn);
			},
			complete: function(event, xhr, settings) {
				wlsmComplete(saveSessionBtn);
			}
		});

		// Staff: Category Table.
		var staffCategoryTable = $('#wlsm-category-table');
		wlsmInitializeTable(staffCategoryTable, { action: 'wlsm-fetch-category' });

		// Manager: Delete session.
		$(document).on('click', '.wlsm-delete-session', function(event) {
			var sessionId = $(this).data('session');
			var nonce = $(this).data('nonce');
			var data = "session_id=" + sessionId + "&delete-session-" + sessionId + "=" + nonce + "&action=wlsm-delete-session";
			var performActions = function() {
				sessionsTable.DataTable().ajax.reload(null, false);
			}
			wlsmAction(event, this, data, performActions);
		});

		// Session start date.
		$('#wlsm_start_date').Zebra_DatePicker({
			format: wlsmdateformat,
			readonly_element: false,
			show_clear_date: true,
			disable_time_picker: true,
			view: 'years'
		});

		// Session end date.
		$('#wlsm_end_date').Zebra_DatePicker({
			format: wlsmdateformat,
			readonly_element: false,
			show_clear_date: true,
			disable_time_picker: true,
			view: 'years'
		});

		// Cheque date.
		$('#wlsm_cheque_date').Zebra_DatePicker({
			format: wlsmdateformat,
			readonly_element: false,
			show_clear_date: true,
			disable_time_picker: true,
			view: 'years'
		});

		// Manager: Save general settings.
		var saveGeneralSettingsFormId = '#wlsm-save-general-settings-form';
		var saveGeneralSettingsForm = $(saveGeneralSettingsFormId);
		var saveGeneralSettingsBtn = $('#wlsm-save-general-settings-btn');
		
		// Function to handle AJAX submission
		function handleGeneralSettingsSubmit(e) {
			e.preventDefault();
			e.stopPropagation();
			e.stopImmediatePropagation();
			
			console.log('WLSM: Form submission intercepted');
			
			// Trigger TinyMCE save before AJAX submission
			if (typeof tinyMCE !== 'undefined') {
				tinyMCE.triggerSave();
			}
			
			if (!wlsmBeforeSubmit(saveGeneralSettingsBtn)) {
				return false;
			}
			
			var formData = saveGeneralSettingsForm.serialize();
			console.log('WLSM: Sending AJAX request');
			
			$.ajax({
				url: saveGeneralSettingsForm.attr('action'),
				type: 'POST',
				data: formData,
				dataType: 'json',
				success: function(response) {
					console.log('WLSM: AJAX Success', response);
					if(response.success) {
						wlsmShowSuccessAlert(response.data.message, saveGeneralSettingsFormId);
						if (typeof toastr !== 'undefined') {
							toastr.success(response.data.message);
						}
						if(response.data.hasOwnProperty('reload') && response.data.reload) {
							window.location.reload();
						} else if(response.data.hasOwnProperty('reset') && response.data.reset) {
							saveGeneralSettingsForm[0].reset();
						} else {
							$('.wlsm-page-heading-box').load(location.href + " " + '.wlsm-page-heading', function () {});
						}
					} else {
						wlsmDisplayFormErrors(response, saveGeneralSettingsFormId);
					}
				},
				error: function(xhr, status, error) {
					console.error('WLSM: AJAX Error', status, error, xhr.responseText);
					wlsmDisplayFormError(xhr, saveGeneralSettingsFormId, saveGeneralSettingsBtn);
				},
				complete: function() {
					wlsmComplete(saveGeneralSettingsBtn);
				}
			});
			
			return false;
		}
		
		// Attach event handlers with multiple methods to ensure it works
		if (saveGeneralSettingsForm.length > 0) {
			console.log('WLSM: Attaching form handlers');
			
			// Remove any existing handlers first
			saveGeneralSettingsForm.off('submit.wlsm');
			saveGeneralSettingsBtn.off('click.wlsm');
			
			// Method 1: Form submit handler
			saveGeneralSettingsForm.on('submit.wlsm', handleGeneralSettingsSubmit);
			
			// Method 2: Button click handler as fallback
			saveGeneralSettingsBtn.on('click.wlsm', function(e) {
				e.preventDefault();
				console.log('WLSM: Button click intercepted');
				handleGeneralSettingsSubmit(e);
				return false;
			});
			
			// Method 3: Immediate prevention of any form submission
			saveGeneralSettingsForm[0].addEventListener('submit', handleGeneralSettingsSubmit, true);
			
			// Form handlers attached successfully
		}

		// Manager: Save appearance settings.
		var saveAppearanceSettingsFormId = '#wlsm-save-appearance-settings-form';
		var saveAppearanceSettingsForm = $(saveAppearanceSettingsFormId);
		var saveAppearanceSettingsBtn = $('#wlsm-save-appearance-settings-btn');
		
		// Use explicit form submit handler for consistency
		saveAppearanceSettingsForm.on('submit', function(e) {
			e.preventDefault();
			
			if (!wlsmBeforeSubmit(saveAppearanceSettingsBtn)) {
				return false;
			}
			
			$.ajax({
				url: $(this).attr('action'),
				type: 'POST',
				data: $(this).serialize(),
				dataType: 'json',
				success: function(response) {
					if(response.success) {
						wlsmShowSuccessAlert(response.data.message, saveAppearanceSettingsFormId);
						toastr.success(response.data.message);
						if(response.data.hasOwnProperty('reload') && response.data.reload) {
							window.location.reload();
						} else if(response.data.hasOwnProperty('reset') && response.data.reset) {
							saveAppearanceSettingsForm[0].reset();
						} else {
							$('.wlsm-page-heading-box').load(location.href + " " + '.wlsm-page-heading', function () {});
						}
					} else {
						wlsmDisplayFormErrors(response, saveAppearanceSettingsFormId);
					}
				},
				error: function(xhr, status, error) {
					console.error('AJAX Error:', status, error);
					wlsmDisplayFormError(xhr, saveAppearanceSettingsFormId, saveAppearanceSettingsBtn);
				},
				complete: function() {
					wlsmComplete(saveAppearanceSettingsBtn);
				}
			});
			
			return false;
		});

		// Manager: Save uninstall settings.
		var saveUninstallSettingsFormId = '#wlsm-save-uninstall-settings-form';
		var saveUninstallSettingsForm = $(saveUninstallSettingsFormId);
		var saveUninstallSettingsBtn = $('#wlsm-save-uninstall-settings-btn');
		saveUninstallSettingsForm.ajaxForm({
			beforeSubmit: function(arr, $form, options) {
				return wlsmBeforeSubmit(saveUninstallSettingsBtn);
			},
			success: function(response) {
				if(response.success) {
					wlsmShowSuccessAlert(response.data.message, saveUninstallSettingsFormId);
					toastr.success(response.data.message);
					if(response.data.hasOwnProperty('reload') && response.data.reload) {
						window.location.reload();
					} else if(response.data.hasOwnProperty('reset') && response.data.reset) {
						saveUninstallSettingsForm[0].reset();
					}
				} else {
					wlsmDisplayFormErrors(response, saveUninstallSettingsFormId);
				}
			},
			error: function(response) {
				wlsmDisplayFormError(response, saveUninstallSettingsFormId, saveUninstallSettingsBtn);
			},
			complete: function(event, xhr, settings) {
				wlsmComplete(saveUninstallSettingsBtn);
			}
		});

		// Manager: Reset plugin.
		var resetPluginFormId = '#wlsm-reset-plugin-form';
		var resetPluginForm = $(resetPluginFormId);
		var resetPluginBtn = $('#wlsm-reset-plugin-btn');

		$(document).on('click', '#wlsm-reset-plugin-btn', function(event) {
			$.confirm({
				title: resetPluginBtn.data('message-title'),
				content: resetPluginBtn.data('message-content'),
				type: 'red',
				useBootstrap: false,
				buttons: {
					confirm: {
						text: resetPluginBtn.data('submit'),
						btnClass: 'btn-red',
						action: function () {
							resetPluginForm.ajaxSubmit({
								beforeSubmit: function(arr, $form, options) {
									return wlsmBeforeSubmit(resetPluginBtn);
								},
								success: function(response) {
									if(response.success) {
										wlsmShowSuccessAlert(response.data.message, resetPluginFormId);
										toastr.success(response.data.message);
										if(response.data.hasOwnProperty('reload') && response.data.reload) {
											window.location.reload();
										} else if(response.data.hasOwnProperty('reset') && response.data.reset) {
											resetPluginForm[0].reset();
										}
									} else {
										wlsmDisplayFormErrors(response, resetPluginFormId);
									}
								},
								error: function(response) {
									wlsmDisplayFormError(response, resetPluginFormId, resetPluginBtn);
								},
								complete: function(event, xhr, settings) {
									wlsmComplete(resetPluginBtn);
								}
							});
						}
					},
					cancel: {
						text: resetPluginBtn.data('cancel'),
						action: function () {
							return;
						}
					}
				}
			});
		});

		// Staff: Set staff school.
		$(document).on('click', '.wlsm-staff-school-card-link', function(event) {
			var nonce = $(this).data('nonce');
			var school = $(this).data('school');
			$.ajax({
				data: "school=" + school + "&set-school-" + school + "=" + nonce + "&action=wlsm-staff-set-school",
				url: ajaxurl,
				type: 'POST',
				beforeSend: function(xhr) {
					$('.wlsm .alert-dismissible').remove();
				},
				success: function(response) {
					if(response.success) {
						toastr.success(response.data.message);
						window.location.href = response.data.url;
					} else {
						if ( response.data ) {
							toastr.error(response.data);
						}
					}
				},
				error: function(response) {
					if ( response.data ) {
						toastr.error(response.data);
					}
				}
			});
		});

		// Manager: Generate demo data.
		var generateDemoDataFormId = '#wlsm-generate-demo-data-form';
		var generateDemoDataForm = $(generateDemoDataFormId);
		var generateDemoDataBtn = $('#wlsm-generate-demo-data-btn');

		$(document).on('submit', generateDemoDataFormId, function(event) {
			event.preventDefault();
			generateDemoDataForm.ajaxSubmit({
				beforeSubmit: function(arr, $form, options) {
					return wlsmBeforeSubmit(generateDemoDataBtn);
				},
				success: function(response) {
					if(response.success) {
						wlsmShowSuccessAlert(response.data.message, generateDemoDataFormId);
						toastr.success(response.data.message);
						if(response.data.hasOwnProperty('reload') && response.data.reload) {
							window.location.reload();
						} else if(response.data.hasOwnProperty('reset') && response.data.reset) {
							generateDemoDataForm[0].reset();
						}
					} else {
						wlsmDisplayFormErrors(response, generateDemoDataFormId);
					}
				},
				error: function(response) {
					wlsmDisplayFormError(response, generateDemoDataFormId, generateDemoDataBtn);
				},
				complete: function() {
					wlsmComplete(generateDemoDataBtn);
				}
			});
		});

		// Clean up demo data.
		var cleanupDemoDataFormId = '#wlsm-cleanup-demo-data-form';
		var cleanupDemoDataForm = $(cleanupDemoDataFormId);
		var cleanupDemoDataBtn = $('#wlsm-cleanup-demo-data-btn');

		$(document).on('submit', cleanupDemoDataFormId, function(event) {
			event.preventDefault();
			var confirmMessage = 'This will delete all demo data. This action cannot be undone. Are you sure you want to continue?';
			if (!confirm(confirmMessage)) {
				return;
			}
			cleanupDemoDataForm.ajaxSubmit({
				beforeSubmit: function(arr, $form, options) {
					return wlsmBeforeSubmit(cleanupDemoDataBtn);
				},
				success: function(response) {
					if(response.success) {
						wlsmShowSuccessAlert(response.data.message, cleanupDemoDataFormId);
						toastr.success(response.data.message);
						if(response.data.hasOwnProperty('reload') && response.data.reload) {
							window.location.reload();
						}
					} else {
						wlsmDisplayFormErrors(response, cleanupDemoDataFormId);
					}
				},
				error: function(response) {
					wlsmDisplayFormError(response, cleanupDemoDataFormId, cleanupDemoDataBtn);
				},
				complete: function() {
					wlsmComplete(cleanupDemoDataBtn);
				}
			});
		});

		// Staff: Set current session.
		$(document).on('change', '#wlsm_user_current_session', function(event) {
			var nonce = $(this).find(':selected').data('nonce');
			var session = this.value;
			$.ajax({
				data: "session=" + session + "&set-session-" + session + "=" + nonce + "&action=wlsm-staff-set-session",
				url: ajaxurl,
				type: 'POST',
				beforeSend: function(xhr) {
					$('.wlsm .alert-dismissible').remove();
				},
				success: function(response) {
					if(response.success) {
						toastr.success(response.data.message);
						window.location.reload();
					} else {
						if ( response.data ) {
							toastr.error(response.data);
						}
					}
				},
				error: function(response) {
					if ( response.data ) {
						toastr.error(response.data);
					}
				}
			});
		});

		// Staff: Classes Table.
		var staffClassesTable = $('#wlsm-staff-classes-table');
		wlsmInitializeTable(staffClassesTable, { action: 'wlsm-fetch-staff-classes' });

		// Staff: Class Sections Table.
		var classSectionsTable = $('#wlsm-class-sections-table');
		var classSchool = classSectionsTable.data('class-school');
		var nonce = classSectionsTable.data('nonce');
		if ( classSchool && nonce ) {
			var data = { action: 'wlsm-fetch-class-sections', 'class_school': classSchool };
			data['class-sections-' + classSchool] = nonce;
			wlsmInitializeTable(classSectionsTable, data);
		}


		// Staff: Class Sections Table.
		var classSectionsTable = $('#wlsm-class-subject-types-table');
		var nonce = classSectionsTable.data('nonce');
		if (  nonce ) {
			var data = { action: 'wlsm-fetch-subject-type' };
			data['subject-type'] = nonce;
			wlsmInitializeTable(classSectionsTable, data);
		}

				// Staff: Save class sections.
		var saveSectionFormId = '#wlsm-save-section-form';
		var saveSectionForm = $(saveSectionFormId);
		var saveSectionBtn = $('#wlsm-save-section-btn');
		saveSectionForm.ajaxForm({
			beforeSubmit: function(arr, $form, options) {
				return wlsmBeforeSubmit(saveSectionBtn);
			},
			success: function(response) {
				if(response.success) {
					wlsmShowSuccessAlert(response.data.message, saveSectionFormId);
					toastr.success(response.data.message);
					// Add delay before reload to show success message
					setTimeout(function() {
						window.location.reload();
					}, 1000);
				} else {
					wlsmDisplayFormErrors(response, saveSectionFormId);
				}
			},
			error: function(response) {
				wlsmDisplayFormError(response, saveSectionFormId, saveSectionBtn);
			},
			complete: function(event, xhr, settings) {
				wlsmComplete(saveSectionBtn);
			}
		});

		// Staff: Save class studentTypes.
		var saveStudentTypeFormId = '#wlsm-save-student-type-form';
		var saveStudentTypeForm = $(saveStudentTypeFormId);
		var saveStudentTypeBtn = $('#wlsm-save-student-type-btn');
		saveStudentTypeForm.ajaxForm({
			beforeSubmit: function(arr, $form, options) {
				return wlsmBeforeSubmit(saveStudentTypeBtn);
			},
			success: function(response) {
				if(response.success) {
					wlsmShowSuccessAlert(response.data.message, saveStudentTypeFormId);
					toastr.success(response.data.message);
					if(response.data.hasOwnProperty('reset') && response.data.reset) {
						saveStudentTypeForm[0].reset();
						classStudentTypeTable.DataTable().ajax.reload(null, false);
					} else {
						$('.wlsm-page-heading-box').load(location.href + " " + '.wlsm-page-heading', function () {});
					}
				} else {
					wlsmDisplayFormErrors(response, saveStudentTypeFormId);
				}
			},
			error: function(response) {
				wlsmDisplayFormError(response, saveStudentTypeFormId, saveStudentTypeBtn);
			},
			complete: function(event, xhr, settings) {
				wlsmComplete(saveStudentTypeBtn);
			}
		});


		// Staff: Delete class studentType.
		$(document).on('click', '.wlsm-delete-student-type', function(event) {
			event.preventDefault();
			var studentTypeId = $(this).data('studentType');
			var nonce = $(this).data('nonce');
			var data = "student_type_id=" + studentTypeId + "&delete-student-type-" + studentTypeId + "=" + nonce + "&action=wlsm-delete-student-type";
			var performActions = function() {
				classStudentTypeTable.DataTable().ajax.reload(null, false);
			}
			wlsmAction(event, this, data, performActions);
		});

		var classStudentTypeTable = $('#wlsm-class-student-type-table');
		var data = { action: 'wlsm-fetch-class-student-type' };
		wlsmInitializeTable(classStudentTypeTable, data);

		// Staff: Save class mediums.
		var saveMediumFormId = '#wlsm-save-medium-form';
		var saveMediumForm = $(saveMediumFormId);
		var saveMediumBtn = $('#wlsm-save-medium-btn');
		saveMediumForm.ajaxForm({
			beforeSubmit: function(arr, $form, options) {
				return wlsmBeforeSubmit(saveMediumBtn);
			},
			success: function(response) {
				if(response.success) {
					wlsmShowSuccessAlert(response.data.message, saveMediumFormId);
					toastr.success(response.data.message);
					if(response.data.hasOwnProperty('reset') && response.data.reset) {
						saveMediumForm[0].reset();
						classMediumTable.DataTable().ajax.reload(null, false);
					} else {
						$('.wlsm-page-heading-box').load(location.href + " " + '.wlsm-page-heading', function () {});
					}
				} else {
					wlsmDisplayFormErrors(response, saveMediumFormId);
				}
			},
			error: function(response) {
				wlsmDisplayFormError(response, saveMediumFormId, saveMediumBtn);
			},
			complete: function(event, xhr, settings) {
				wlsmComplete(saveMediumBtn);
			}
		});


		// Staff: Delete class medium.
		$(document).on('click', '.wlsm-delete-medium', function(event) {
			event.preventDefault();
			var mediumId = $(this).data('medium');
			var classId = $(this).data('class');
			var nonce = $(this).data('nonce');
			var data = "class_id=" + classId + "&medium_id=" + mediumId + "&delete-medium-" + mediumId + "=" + nonce + "&action=wlsm-delete-medium";
			var performActions = function() {
				classMediumTable.DataTable().ajax.reload(null, false);
			}
			wlsmAction(event, this, data, performActions);
		});

		var classMediumTable = $('#wlsm-class-medium-table');
		var data = { action: 'wlsm-fetch-class-medium' };
		wlsmInitializeTable(classMediumTable, data);

		// Staff: Save class sections.
		var saveSubjectTypeFormId = '#wlsm-save-subject-type-form';
		var saveSubjectTypeForm = $(saveSubjectTypeFormId);
		var saveSubjectTypeBtn = $('#wlsm-save-subject-type-btn');
		saveSubjectTypeForm.ajaxForm({
			beforeSubmit: function(arr, $form, options) {
				return wlsmBeforeSubmit(saveSubjectTypeBtn);
			},
			success: function(response) {
				if(response.success) {
					wlsmShowSuccessAlert(response.data.message, saveSubjectTypeFormId);
					toastr.success(response.data.message);
					if(response.data.hasOwnProperty('reset') && response.data.reset) {
						saveSubjectTypeForm[0].reset();
						classSectionsTable.DataTable().ajax.reload(null, false);
					} else {
						$('.wlsm-page-heading-box').load(location.href + " " + '.wlsm-page-heading', function () {});
					}
				} else {
					wlsmDisplayFormErrors(response, saveSubjectTypeFormId);
				}
			},
			error: function(response) {
				wlsmDisplayFormError(response, saveSubjectTypeFormId, saveSubjectTypeBtn);
			},
			complete: function(event, xhr, settings) {
				wlsmComplete(saveSubjectTypeBtn);
			}
		});


		var classSubjectTypeTable = $('#wlsm-class-subject-types-table');
		// Staff: Delete class medium.
		$(document).on('click', '.wlsm-delete-subject-type', function(event) {
			event.preventDefault();
			var subjectTypeId = $(this).data('subject-type');
			var nonce = $(this).data('nonce');
			var data = "subject_type_id=" + subjectTypeId + "&delete-subject-type-" + subjectTypeId + "=" + nonce + "&action=wlsm-delete-subject-type";
			var performActions = function() {
				classSubjectTypeTable.DataTable().ajax.reload(null, false);
			}
			wlsmAction(event, this, data, performActions);
		});

				// Staff: Delete class section.
		$(document).on('click', '.wlsm-delete-section', function(event) {
			event.preventDefault();
			var sectionId = $(this).data('section');
			var classId = $(this).data('class');
			var nonce = $(this).data('nonce');
			var data = "class_id=" + classId + "&section_id=" + sectionId + "&delete-section-" + sectionId + "=" + nonce + "&action=wlsm-delete-section";
			var performActions = function() {
				classSectionsTable.DataTable().ajax.reload(null, false);
				// Add delay before page reload
				setTimeout(function() {
					window.location.reload();
				}, 100);
			}
			wlsmAction(event, this, data, performActions);
		});
		// Date of birth.
		$('#wlsm_date_of_birth').Zebra_DatePicker({
			format: wlsmdateformat,
			readonly_element: false,
			show_clear_date: true,
			disable_time_picker: true,
			view: 'years',
			direction: false
		});

		// Enrollment date.
		$('#wlsm_admission_date').Zebra_DatePicker({
			format: wlsmdateformat,
			readonly_element: false,
			show_clear_date: true,
			disable_time_picker: true
		});

		// Concession date pickers
		$('#wlsm_concession_valid_from').Zebra_DatePicker({
			format: wlsmdateformat,
			readonly_element: false,
			show_clear_date: true,
			disable_time_picker: true
		});

		$('#wlsm_concession_valid_until').Zebra_DatePicker({
			format: wlsmdateformat,
			readonly_element: false,
			show_clear_date: true,
			disable_time_picker: true
		});

		$('#wlsm_concession_approval_date').Zebra_DatePicker({
			format: wlsmdateformat,
			readonly_element: false,
			show_clear_date: true,
			disable_time_picker: true
		});

		// Staff: Add new or existing student user.
		var studentNewUser = $('.wlsm-student-new-user');
		var studentExistingUser = $('.wlsm-student-existing-user');

		var studentUser = $('input[name="student_new_or_existing"]:checked').val();
		if('new_user' === studentUser) {
			studentExistingUser.fadeIn();
			studentNewUser.fadeIn();
		} else if('existing_user' === studentUser) {
			studentExistingUser.fadeIn();
			studentNewUser.hide();
		} else {
			studentExistingUser.hide();
			studentNewUser.hide();
		}

		$(document).on('change', 'input[name="student_new_or_existing"]', function(event) {
			var studentUser = this.value;

			if('new_user' === studentUser) {
				studentExistingUser.hide();
				studentNewUser.fadeIn();
			} else if('existing_user' === studentUser) {
				studentNewUser.hide();
				studentExistingUser.fadeIn();
			} else {
				studentExistingUser.hide();
				studentNewUser.hide();
			}
		});

		// Staff: Add new or existing parent user.
		var parentNewUser = $('.wlsm-parent-new-user');
		var parentExistingUser = $('.wlsm-parent-existing-user');

		var parentUser = $('input[name="parent_new_or_existing"]:checked').val();
		if('new_user' === parentUser) {
			parentExistingUser.fadeIn();
			parentNewUser.fadeIn();
		} else if('existing_user' === parentUser) {
			parentExistingUser.fadeIn();
			parentNewUser.hide();
		} else {
			parentExistingUser.hide();
			parentNewUser.hide();
		}

		$(document).on('change', 'input[name="parent_new_or_existing"]', function(event) {
			var parentUser = this.value;

			if('new_user' === parentUser) {
				parentExistingUser.hide();
				parentNewUser.fadeIn();
			} else if('existing_user' === parentUser) {
				parentNewUser.hide();
				parentExistingUser.fadeIn();
			} else {
				parentExistingUser.hide();
				parentNewUser.hide();
			}
		});

		// Custom file input.
		$(document).on('change', '.custom-file-input', function() {
			var fileName = $(this).val().split('\\').pop();
			$(this).siblings('.custom-file-label').addClass('selected').html(fileName);
		});

		// Staff: Add admission.
		var addAdmissionFormId = '#wlsm-add-admission-form';
		var addAdmissionForm = $(addAdmissionFormId);
		var addAdmissionBtn = $('#wlsm-add-admission-btn');
		addAdmissionForm.ajaxForm({
			beforeSubmit: function(arr, $form, options) {
				return wlsmBeforeSubmit(addAdmissionBtn);
			},
			success: function(response) {
				if(response.success) {
					wlsmShowSuccessAlert(response.data.message, addAdmissionFormId);
					toastr.success(response.data.message);
					addAdmissionForm[0].reset();
					var selectPicker = $('.selectpicker');
					selectPicker.selectpicker('refresh');
					$('.wlsm-photo-box').load(location.href + " " + '.wlsm-photo-section', function () {});
					$('.wlsm-id-proof-box').load(location.href + " " + '.wlsm-id-proof-section', function () {});
					$('.wlsm-parent-id-proof-box').load(location.href + " " + '.wlsm-parent-id-proof-section', function () {});
				} else {
					wlsmDisplayFormErrors(response, addAdmissionFormId);
				}
			},
			error: function(response) {
				wlsmDisplayFormError(response, addAdmissionFormId, addAdmissionBtn);
			},
			complete: function(event, xhr, settings) {
				wlsmComplete(addAdmissionBtn);
			}
		});

		// Staff: Edit student.
		var editStudentFormId = '#wlsm-edit-student-form';
		var editStudentForm = $(editStudentFormId);
		var editStudentBtn = $('#wlsm-edit-student-btn');
		editStudentForm.ajaxForm({
			beforeSubmit: function(arr, $form, options) {
				return wlsmBeforeSubmit(editStudentBtn);
			},
			success: function(response) {
				if(response.success) {
					wlsmShowSuccessAlert(response.data.message, editStudentFormId);
					toastr.success(response.data.message);
                    window.location.reload();
				} else {
					wlsmDisplayFormErrors(response, editStudentFormId);
				}
			},
			error: function(response) {
				wlsmDisplayFormError(response, editStudentFormId, editStudentBtn);
			},
			complete: function(event, xhr, settings) {
				wlsmComplete(editStudentBtn);
			}
		});

		// Staff: Search students.
		var searchKeywordStudents = $('.wlsm-search-keyword-students');
		var searchClassStudents = $('.wlsm-search-class-students');
		var searchDateStudents = $('.wlsm-search-date-students');
		$(document).on('change', 'input[name="search_students_by"]', function(event) {
			var searchBy = this.value;
			$('.wlsm-search-students').hide();
			if('search_by_class' === searchBy) {
				searchKeywordStudents.hide();
				searchClassStudents.fadeIn();
				searchDateStudents.hide();
			} else if('search_by_date' === searchBy) {
				searchKeywordStudents.hide();
				searchClassStudents.hide();
				searchDateStudents.fadeIn();
			} else {
				searchClassStudents.hide();
				searchDateStudents.hide();
				searchKeywordStudents.fadeIn();
			}
		});

	    $.fn.serializeObject = function() {
			var o = {};
			var a = this.serializeArray();
			$.each(a, function() {
				if (o[this.name]) {
					if (!o[this.name].push) {
						o[this.name] = [o[this.name]];
					}
					o[this.name].push(this.value || '');
				} else {
					o[this.name] = this.value || '';
				}
			});
			return o;
	    };

		// Staff: Students Table.
		function wlsmInitializeStudentsTable() {
			var data = $('#wlsm-get-students-form').serializeObject();
			data['from_table'] = true;
			wlsmInitializeTable($('#wlsm-staff-students-table'), data, true, [0]);
		}
		wlsmInitializeStudentsTable();

		$(document).on('click', '#wlsm-get-students-btn', function(event) {
			event.preventDefault();
			var getStudentsFormId = '#wlsm-get-students-form';
			var getStudentsForm = $(getStudentsFormId);
			var getStudentsBtn = $('#wlsm-get-students-btn');
			getStudentsForm.ajaxSubmit({
				beforeSubmit: function(arr, $form, options) {
					return wlsmBeforeSubmit(getStudentsBtn);
				},
				success: function(response) {
					if(response.success) {
						$('#wlsm-staff-students-table').DataTable().clear().destroy();
						wlsmInitializeStudentsTable();
					} else {
						wlsmDisplayFormErrors(response, getStudentsFormId);
					}
				},
				error: function(response) {
					wlsmDisplayFormError(response, getStudentsFormId, getStudentsBtn);
				},
				complete: function(event, xhr, settings) {
					wlsmComplete(getStudentsBtn);
				}
			});
		});

		// Add more fee.
		var feesBox = $('.wlsm-fees-box');
		var ftFeeType = feesBox.data('fee-type');
		var ftFeeTypePlaceholder = feesBox.data('fee-type-placeholder');
		var ftFeePeriod = feesBox.data('fee-period');
		var ftFeeAmount = feesBox.data('fee-amount');
		var ftAmountPlaceholder = feesBox.data('fee-amount-placeholder');
		var ftFeePeriods = feesBox.data('fee-periods');

		feesBox.sortable({
			placeholder: '',
			revert: true
		});

		$(document).on('click', '.wlsm-add-fee-btn', function() {
			var feesCount = $('.wlsm-fee-box:last').data('fee');
			if(feesCount === undefined) {
				feesCount = 0;
			}

			feesCount++;
			var id = feesCount;
			console.log(feesCount);

			var feePeriods = '<select name="fee_period[]" class="form-control selectpicker wlsm_fee_period_selectpicker" id="wlsm_fee_period_' + id + '">';
			$.each(ftFeePeriods, function(key, value) {
				feePeriods += '<option value="' + key + '">' + value;
				feePeriods += '</option>';
			});
			feePeriods += '</select>';

			feesBox.append('' +
				'<div class="wlsm-fee-box card col" data-fee="' + id + '">' +
				'<button type="button" class="btn btn-sm btn-danger wlsm-remove-fee-btn"><i class="fas fa-times"></i></button>' +
					'<input type="hidden" name="active_on_dashboard[]" value="0">' +
					'<input type="hidden" name="active_on_admission[]" value="1">' +
				'<input type="hidden" name="assign_on_admission[]" value="">' +
					'<div class="form-row">' +
						'<div class="form-group col-md-3">' +
							'<label for="wlsm_fee_label_' + id + '" class="wlsm-font-bold"><span class="wlsm-important">*</span> ' + ftFeeType + ':' + '</label>' +
							'<input type="text" name="fee_label[]" class="form-control fee-label-input" id="wlsm_fee_label_' + id + '" placeholder="' + ftFeeTypePlaceholder + '" value="" data-fee-index="' + id + '">' +
						'</div>' +
						'<div class="form-group col-md-3">' +
							'<label for="wlsm_fee_period_' + id + '" class="wlsm-font-bold"><span class="wlsm-important">*</span> ' + ftFeePeriod + ':' + '</label>' + feePeriods +
						'</div>' +
						'<div class="form-group col-md-3">' +
							'<label for="wlsm_fee_amount_' + id + '" class="wlsm-font-bold"><span class="wlsm-important">*</span> ' + ftFeeAmount + ':' + '</label>' +
							'<input type="number" step="1" min="1" name="fee_amount[]" class="form-control" id="wlsm_fee_amount_' + id + '" placeholder="' + ftAmountPlaceholder + '" value="">' +
						'</div>' +
						'<div class="form-group col-md-3">' +
							'<label class="wlsm-font-bold">Discount:</label>' +
							'<div class="input-group">' +
								'<div class="input-group-prepend">' +
									'<span class="input-group-text">' +
										'<input type="checkbox" name="fee_discount_labels[]" value="" class="fee-discount-checkbox" data-fee-index="' + id + '">' +
									'</span>' +
								'</div>' +
								'<input type="number" step="any" min="0" name="fee_discount_percents[]" class="form-control fee-discount-percent" placeholder="%" style="display:none;" data-fee-index="' + id + '">' +
								'<input type="number" step="any" min="0" name="fee_discount_amounts[]" class="form-control fee-discount-amount" placeholder="Amount" style="display:none;" data-fee-index="' + id + '">' +
							'</div>' +
						'</div>' +
					'</div>' +
				'</div>'
			);

			// Fee periods select picker.
			$('.wlsm_fee_period_selectpicker').selectpicker();
		});

		// Remove fee.
		$(document).on('click', '.wlsm-remove-fee-btn', function() {
			if(feesBox.children().size() > 0) {
				$(this).parent().fadeOut(300, function() {
					$(this).remove();
				});
			}
		});

		// Staff: Get student session records.
		$(document).on('click', '.wlsm-view-session-records', function(event) {
			var element = $(this);
			var studentId = element.data('student');
			var title = element.data('message-title');
			var nonce = element.data('nonce');

			var data = {};
			data['student_id'] = studentId;
			data['view-session-records-' + studentId] = nonce;
			data['action'] = 'wlsm-view-session-records';

			$.dialog({
				title: title,
				content: function() {
					var self = this;
					return $.ajax({
						data: data,
						url: ajaxurl,
						type: 'POST',
						success: function(res) {
							self.setContent(res.data.html);
						}
					});
				},
				theme: 'bootstrap',
				useBootstrap: false,
				columnClass: 'medium',
			});
		});

		// Staff: Get student attendance report.
		$(document).on('click', '.wlsm-view-attendance-report', function(event) {
			var element = $(this);
			var studentId = element.data('student');
			var title = element.data('message-title');
			var nonce = element.data('nonce');

			var data = {};
			data['student_id'] = studentId;
			data['view-attendance-report-' + studentId] = nonce;
			data['action'] = 'wlsm-view-attendance-report';

			$.dialog({
				title: title,
				content: function() {
					var self = this;
					return $.ajax({
						data: data,
						url: ajaxurl,
						type: 'POST',
						success: function(res) {
							self.setContent(res.data.html);
						}
					});
				},
				theme: 'bootstrap',
				useBootstrap: true,
				columnClass: 'large',
				containerFluid: true
			});
		});

		// Staff: Get student detail report.
		$(document).on('click', '.wlsm-view-student-detail', function (event) {
			var element = $(this);
			var studentId = element.data('student');
			var title = element.data('message-title');
			var nonce = element.data('nonce');

			var data = {};
			data['student_id'] = studentId;
			data['view-student-detail-' + studentId] = nonce;
			data['action'] = 'wlsm-view-student-detail';

			$.dialog({
				title: title,
				content: function () {
					var self = this;
					return $.ajax({
						data: data,
						url: ajaxurl,
						type: 'POST',
						success: function (res) {
							self.setContent(res.data.html);
						}
					});
				},
				theme: 'bootstrap',
				useBootstrap: true,
				columnClass: 'large',
				containerFluid: true
			});
		});

		// Staff: Get staff attendance report.
		$(document).on('click', '.wlsm-view-staff-attendance-report', function(event) {
			var element = $(this);
			var staffId = element.data('staff');
			var title = element.data('message-title');
			var nonce = element.data('nonce');

			var data = {};
			data['staff_id'] = staffId;
			data['view-staff-attendance-report-' + staffId] = nonce;
			data['action'] = 'wlsm-view-staff-attendance-report';

			$.dialog({
				title: title,
				content: function() {
					var self = this;
					return $.ajax({
						data: data,
						url: ajaxurl,
						type: 'POST',
						success: function(res) {
							self.setContent(res.data.html);
						}
					});
				},
				theme: 'bootstrap',
				useBootstrap: true,
				columnClass: 'large',
				containerFluid: true
			});
		});

		// Staff: Delete student.
		$(document).on('click', '.wlsm-delete-student', function(event) {
			event.preventDefault();
			var studentId = $(this).data('student');
			var nonce = $(this).data('nonce');
			var data = "student_id=" + studentId + "&delete-student-" + studentId + "=" + nonce + "&action=wlsm-delete-student";
			var performActions = function() {
				$('#wlsm-staff-students-table').DataTable().ajax.reload(null, false);
			}
			wlsmAction(event, this, data, performActions);
		});

		// Staff: books sample CSV export.
		$(document).on('click', '#wlsm-books-sample-csv-export-btn', function(e) {
			var nonce = $(this).data('nonce');
			var formId = 'wlsm-books-sample-csv-export-form';
			var classId = $('#wlsm_class').val();
			var sectionId = $('#wlsm_section').val();
			var form = '' +
			'<form action="' + ajaxurl + '" method="post" id="' + formId + '">' +
				'<input type="hidden" name="nonce" value="' + nonce + '">' +
				'<input type="hidden" name="action" value="wlsm-books-sample-csv-export">' +
				'<input type="hidden" name="class_id" value="' + classId + '">' +
				'<input type="hidden" name="section_id" value="' + sectionId + '">' +
			'</form>' +
			'';

			$('#' + formId).remove();
			$(document.body).append(form);
			$('#' + formId).submit();
		});

		// Staff: staff sample CSV export.
		$(document).on('click', '#wlsm-staff-sample-csv-export-btn', function(e) {
			var nonce = $(this).data('nonce');
			var formId = 'wlsm-staff-sample-csv-export-form';
			var classId = $('#wlsm_class').val();
			var sectionId = $('#wlsm_section').val();
			var form = '' +
			'<form action="' + ajaxurl + '" method="post" id="' + formId + '">' +
				'<input type="hidden" name="nonce" value="' + nonce + '">' +
				'<input type="hidden" name="action" value="wlsm-staff-sample-csv-export">' +
				'<input type="hidden" name="class_id" value="' + classId + '">' +
				'<input type="hidden" name="section_id" value="' + sectionId + '">' +
			'</form>' +
			'';

			$('#' + formId).remove();
			$(document.body).append(form);
			$('#' + formId).submit();
		});

		// Staff: Student sample CSV export.
		$(document).on('click', '#wlsm-student-sample-csv-export-btn', function(e) {
			var nonce = $(this).data('nonce');
			var formId = 'wlsm-student-sample-csv-export-form';
			var classId = $('#wlsm_class').val();
			var sectionId = $('#wlsm_section').val();
			var form = '' +
			'<form action="' + ajaxurl + '" method="post" id="' + formId + '">' +
				'<input type="hidden" name="nonce" value="' + nonce + '">' +
				'<input type="hidden" name="action" value="wlsm-student-sample-csv-export">' +
				'<input type="hidden" name="class_id" value="' + classId + '">' +
				'<input type="hidden" name="section_id" value="' + sectionId + '">' +
			'</form>' +
			'';

			$('#' + formId).remove();
			$(document.body).append(form);
			$('#' + formId).submit();
		});

		// Staff: Bulk import students.
		var bulkImportStudentFormId = '#wlsm-bulk-import-student-form';
		var bulkImportStudentForm = $(bulkImportStudentFormId);
		var bulkImportStudentBtn = $('#wlsm-bulk-import-student-btn');
		$(document).on('click', '#wlsm-bulk-import-student-btn', function(e) {
			var bulkImportStudentBtn = $(this);

			e.preventDefault();
			$.confirm({
				title: bulkImportStudentBtn.data('message-title'),
				content: bulkImportStudentBtn.data('message-content'),
				type: 'green',
				useBootstrap: false,
				buttons: {
					confirm: {
						text: bulkImportStudentBtn.data('submit'),
						btnClass: 'btn-success',
						action: function () {
							bulkImportStudentForm.ajaxSubmit({
								beforeSubmit: function(arr, $form, options) {
									return wlsmBeforeSubmit(bulkImportStudentBtn);
								},
								success: function(response) {
									if(response.success) {
										wlsmShowSuccessAlert(response.data.message, bulkImportStudentFormId);
										toastr.success(response.data.message);
									} else {
										wlsmDisplayFormErrors(response, bulkImportStudentFormId);
									}
								},
								error: function(response) {
									wlsmDisplayFormError(response, bulkImportStudentFormId, bulkImportStudentBtn);
								},
								complete: function(event, xhr, settings) {
									wlsmComplete(bulkImportStudentBtn);
								}
							});
						}
					},
					cancel: {
						text: bulkImportStudentBtn.data('cancel'),
						action: function () {
							return;
						}
					}
				}
			});
		});

		// Staff: Bulk import bookss.
		var bulkImportBooksFormId = '#wlsm-bulk-import-books-form';
		var bulkImportBooksForm = $(bulkImportBooksFormId);
		var bulkImportBooksBtn = $('#wlsm-bulk-import-books-btn');
		$(document).on('click', '#wlsm-bulk-import-books-btn', function(e) {
			var bulkImportBooksBtn = $(this);

			e.preventDefault();
			$.confirm({
				title: bulkImportBooksBtn.data('message-title'),
				content: bulkImportBooksBtn.data('message-content'),
				type: 'green',
				useBootstrap: false,
				buttons: {
					confirm: {
						text: bulkImportBooksBtn.data('submit'),
						btnClass: 'btn-success',
						action: function () {
							bulkImportBooksForm.ajaxSubmit({
								beforeSubmit: function(arr, $form, options) {
									return wlsmBeforeSubmit(bulkImportBooksBtn);
								},
								success: function(response) {
									if(response.success) {
										wlsmShowSuccessAlert(response.data.message, bulkImportBooksFormId);
										toastr.success(response.data.message);
									} else {
										wlsmDisplayFormErrors(response, bulkImportBooksFormId);
									}
								},
								error: function(response) {
									wlsmDisplayFormError(response, bulkImportBooksFormId, bulkImportBooksBtn);
								},
								complete: function(event, xhr, settings) {
									wlsmComplete(bulkImportBooksBtn);
								}
							});
						}
					},
					cancel: {
						text: bulkImportBooksBtn.data('cancel'),
						action: function () {
							return;
						}
					}
				}
			});
		});

		// Staff: Bulk import bookss.
		var bulkImportStaffFormId = '#wlsm-bulk-import-staff-form';
		var bulkImportStaffForm = $(bulkImportStaffFormId);
		var bulkImportStaffBtn = $('#wlsm-bulk-import-staff-btn');
		$(document).on('click', '#wlsm-bulk-import-staff-btn', function(e) {
			var bulkImportStaffBtn = $(this);

			e.preventDefault();
			$.confirm({
				title: bulkImportStaffBtn.data('message-title'),
				content: bulkImportStaffBtn.data('message-content'),
				type: 'green',
				useBootstrap: false,
				buttons: {
					confirm: {
						text: bulkImportStaffBtn.data('submit'),
						btnClass: 'btn-success',
						action: function () {
							bulkImportStaffForm.ajaxSubmit({
								beforeSubmit: function(arr, $form, options) {
									return wlsmBeforeSubmit(bulkImportStaffBtn);
								},
								success: function(response) {
									if(response.success) {
										wlsmShowSuccessAlert(response.data.message, bulkImportStaffFormId);
										toastr.success(response.data.message);
									} else {
										wlsmDisplayFormErrors(response, bulkImportStaffFormId);
									}
								},
								error: function(response) {
									wlsmDisplayFormError(response, bulkImportStaffFormId, bulkImportStaffBtn);
								},
								complete: function(event, xhr, settings) {
									wlsmComplete(bulkImportStaffBtn);
								}
							});
						}
					},
					cancel: {
						text: bulkImportStaffBtn.data('cancel'),
						action: function () {
							return;
						}
					}
				}
			});
		});

		// Staff: Print Bulk ID Cards.
		var saveBulkIDCardsFormId = '#wlsm-print-bulk-id-cards-form';
		var saveBulkIDCardsForm = $(saveBulkIDCardsFormId);
		var saveBulkIDCardsBtn = $('#wlsm-print-bulk-id-cards-btn');
		saveBulkIDCardsForm.ajaxForm({
			beforeSubmit: function(arr, $form, options) {
				return wlsmBeforeSubmit(saveBulkIDCardsBtn);
			},
			success: function(response) {
				if(response.success) {
					var data = JSON.parse(response.data.json);
					$.dialog({
						title: data.message_title,
						content: response.data.html,
						theme: 'bootstrap',
						useBootstrap: true,
						columnClass: 'medium',
						containerFluid: true,
						backgroundDismiss: true
					});
				} else {
					wlsmDisplayFormErrors(response, saveBulkIDCardsFormId);
				}
			},
			error: function(response) {
				wlsmDisplayFormError(response, saveBulkIDCardsFormId, saveBulkIDCardsBtn);
			},
			complete: function(event, xhr, settings) {
				wlsmComplete(saveBulkIDCardsBtn);
			}
		});

		// Staff: Print Bulk Staff ID Cards.
		var saveBulkStaffIDCardsFormId = '#wlsm-print-bulk-staff-id-cards-form';
		var saveBulkStaffIDCardsForm = $(saveBulkStaffIDCardsFormId);
		var saveBulkStaffIDCardsBtn = $('#wlsm-print-bulk-staff-id-cards-btn');
		if (saveBulkStaffIDCardsForm.length) {
			saveBulkStaffIDCardsForm.ajaxForm({
			beforeSubmit: function(arr, $form, options) {
				return wlsmBeforeSubmit(saveBulkStaffIDCardsBtn);
			},
			success: function(response) {
				if(response.success) {
					var data = JSON.parse(response.data.json);
					$.dialog({
						title: data.message_title,
						content: response.data.html,
						theme: 'bootstrap',
						useBootstrap: true,
						columnClass: 'medium',
						containerFluid: true,
						backgroundDismiss: true
					});
				} else {
					wlsmDisplayFormErrors(response, saveBulkStaffIDCardsFormId);
				}
			},
			error: function(response) {
				wlsmDisplayFormError(response, saveBulkStaffIDCardsFormId, saveBulkStaffIDCardsBtn);
			},
			complete: function(event, xhr, settings) {
				wlsmComplete(saveBulkStaffIDCardsBtn);
			}
			});
		}

		// Staff: Print Bulk invoices
		var saveBulkInvoiceFormId = '#wlsm-print-bulk-invoices-form';
		var saveBulkInvoiceForm = $(saveBulkInvoiceFormId);
		var saveBulkInvoiceBtn = $('#wlsm-print-bulk-invoices-btn');
		saveBulkInvoiceForm.ajaxForm({
			beforeSubmit: function(arr, $form, options) {
				return wlsmBeforeSubmit(saveBulkInvoiceBtn);
			},
			success: function(response) {
				if(response.success) {
					var data = JSON.parse(response.data.json);
					$.dialog({
						title: data.message_title,
						content: response.data.html,
						theme: 'bootstrap',
						useBootstrap: true,
						columnClass: 'medium',
						containerFluid: true,
						backgroundDismiss: true
					});
				} else {
					wlsmDisplayFormErrors(response, saveBulkInvoiceFormId);
				}
			},
			error: function(response) {
				wlsmDisplayFormError(response, saveBulkInvoiceFormId, saveBulkInvoiceBtn);
			},
			complete: function(event, xhr, settings) {
				wlsmComplete(saveBulkInvoiceBtn);
			}
		});

		// Staff: Consolidated fee reminders.
		var consolidatedFeeReminderForm = $('#wlsm-consolidated-fee-reminder-form');
		var familyListWrap = $('#wlsm-family-list-wrap');
		var familyListContent = $('#wlsm-family-list-content');
		var familyPreviewWrap = $('#wlsm-family-reminder-preview-wrap');
		var familyPreviewContent = $('#wlsm-family-reminder-preview-content');
		var familyPreviewSummary = $('#wlsm-family-reminder-summary');
		var previewFamilyBtn = $('#wlsm-preview-family-reminder-btn');
		var sendFamilyBtn = $('#wlsm-send-family-reminder-btn');
		var selectedFamilyEmail = $('#wlsm_selected_family_email');
		var selectedStudentId = $('#wlsm_selected_student_id');
		var reminderTemplateForm = $('#wlsm-consolidated-reminder-template-form');

		reminderTemplateForm.on('submit', function(e) {
			e.preventDefault();
			var form = $(this);
			var button = $('#wlsm-save-consolidated-reminder-template-btn');
			var status = $('#wlsm-consolidated-reminder-template-status');
			if (typeof tinymce !== 'undefined' && tinymce.get('wlsm_consolidated_reminder_body')) {
				tinymce.get('wlsm_consolidated_reminder_body').save();
			}
			$.ajax({
				url: ajaxurl,
				type: 'POST',
				data: form.serialize() + '&action=wlsm-save-consolidated-fee-reminder-template',
				beforeSend: function() {
					button.prop('disabled', true);
					status.removeClass('text-danger text-success').text('');
				},
				success: function(response) {
					if (response.success) {
						status.addClass('text-success').text(response.data.message);
					} else {
						status.addClass('text-danger').text(response.data || 'Template could not be saved.');
					}
				},
				error: function() {
					status.addClass('text-danger').text('An error occurred while saving the template.');
				},
				complete: function() {
					button.prop('disabled', false);
				}
			});
		});

		function wlsmConsolidatedReminderPayload(actionName, extra) {
			var nonceVal = consolidatedFeeReminderForm.find('input[name="consolidated-fee-reminder"]').val();
			if (!nonceVal) {
				nonceVal = $('#wlsm-get-invoices-report-form input[name="consolidated-fee-reminder"]').val();
			}
			var payload = {
				action: actionName,
				'consolidated-fee-reminder': nonceVal
			};
			if (extra) {
				$.extend(payload, extra);
			}
			return payload;
		}

		function wlsmShowFamilyActionButtons(show) {
			if (show) {
				previewFamilyBtn.show();
				sendFamilyBtn.show();
			} else {
				previewFamilyBtn.hide();
				sendFamilyBtn.hide();
			}
		}

		function wlsmShowReminderPreview(responseData) {
			if (familyPreviewWrap.length) {
				familyPreviewSummary.html(responseData.summary);
				familyPreviewContent.html(responseData.html);
				familyPreviewWrap.show();
				$('html, body').animate({ scrollTop: familyPreviewWrap.offset().top - 80 }, 300);
				return;
			}
			$.dialog({
				title: 'Outstanding Fee Statement',
				content: '<div class="small text-muted mb-2">' + responseData.summary + '</div>' + responseData.html,
				columnClass: 'xlarge',
				useBootstrap: false
			});
		}

		function wlsmPreviewFamilyReminder() {
			var email = selectedFamilyEmail.val();
			if (!email) {
				toastr.error('Please select a family email first.');
				return;
			}
			selectedStudentId.val('');
			$.ajax({
				url: ajaxurl,
				type: 'POST',
				data: wlsmConsolidatedReminderPayload('wlsm-preview-family-reminder', {
					selected_email: email
				}),
				beforeSend: function() {
					previewFamilyBtn.prop('disabled', true);
					familyPreviewContent.html('');
					familyPreviewSummary.html('');
					familyPreviewWrap.hide();
				},
				success: function(response) {
					if (response.success) {
						wlsmShowReminderPreview(response.data);
					} else {
						toastr.error(response.data || 'Preview failed.');
					}
				},
				error: function() {
					toastr.error('An error occurred while loading the preview.');
				},
				complete: function() {
					previewFamilyBtn.prop('disabled', false);
				}
			});
		}

		function wlsmPreviewStudentReminder(studentId, email, studentName) {
			if (!studentId) {
				toastr.error('Please select a student first.');
				return;
			}
			selectedFamilyEmail.val(email || selectedFamilyEmail.val());
			selectedStudentId.val(studentId);
			$('#wlsm_family_email_search').val(selectedFamilyEmail.val());
			wlsmShowFamilyActionButtons(true);
			$.ajax({
				url: ajaxurl,
				type: 'POST',
				data: wlsmConsolidatedReminderPayload('wlsm-preview-student-reminder', {
					student_record_id: studentId,
					selected_email: email || selectedFamilyEmail.val()
				}),
				beforeSend: function() {
					familyPreviewContent.html('');
					familyPreviewSummary.html('');
					familyPreviewWrap.hide();
				},
				success: function(response) {
					if (response.success) {
						wlsmShowReminderPreview(response.data);
						if (studentName) {
							toastr.info('Previewing reminder for ' + studentName + '.');
						}
					} else {
						toastr.error(response.data || 'Preview failed.');
					}
				},
				error: function() {
					toastr.error('An error occurred while loading the preview.');
				}
			});
		}

		function wlsmLoadFamilyList(emailFilter, autoPreview) {
			var searchBtn = $('#wlsm-search-family-reminder-btn');
			$.ajax({
				url: ajaxurl,
				type: 'POST',
				data: wlsmConsolidatedReminderPayload('wlsm-list-family-reminders', {
					student_email: emailFilter || ''
				}),
				beforeSend: function() {
					searchBtn.prop('disabled', true);
					familyListContent.html('<p class="text-muted mb-0"><i class="fas fa-spinner fa-spin"></i> Loading...</p>');
					familyListWrap.show();
					familyPreviewWrap.hide();
				},
				success: function(response) {
					if (response.success) {
						familyListContent.html(response.data.html);
						familyListWrap.show();
						if (autoPreview && selectedFamilyEmail.val()) {
							wlsmPreviewFamilyReminder();
						}
					} else {
						var errMsg = (typeof response.data === 'string') ? response.data : 'Failed to load families.';
						familyListContent.html('<p class="text-danger mb-0">' + errMsg + '</p>');
						familyListWrap.show();
						toastr.error(errMsg);
					}
				},
				error: function(xhr) {
					var errMsg = 'An error occurred while loading families.';
					if (xhr && xhr.responseText) {
						console.error('wlsm-list-family-reminders failed', xhr.responseText);
					}
					familyListContent.html('<p class="text-danger mb-0">' + errMsg + '</p>');
					familyListWrap.show();
					toastr.error(errMsg);
				},
				complete: function() {
					searchBtn.prop('disabled', false);
				}
			});
		}

		$(document).on('click', '#wlsm-search-family-reminder-btn', function() {
			var email = $.trim($('#wlsm_family_email_search').val()).toLowerCase();
			if (!email) {
				toastr.error('Please enter a student email to search.');
				return;
			}
			$('#wlsm_family_email_search').val(email);
			selectedFamilyEmail.val(email);
			selectedStudentId.val('');
			wlsmShowFamilyActionButtons(true);
			wlsmLoadFamilyList(email, true);
		});

		$(document).on('click', '#wlsm-list-all-families-btn', function() {
			selectedFamilyEmail.val('');
			selectedStudentId.val('');
			wlsmShowFamilyActionButtons(false);
			familyPreviewWrap.hide();
			wlsmLoadFamilyList('');
		});

		$(document).on('click', '.wlsm-select-family-email', function(e) {
			e.preventDefault();
			var email = $(this).data('email');
			selectedFamilyEmail.val(email);
			selectedStudentId.val('');
			$('#wlsm_family_email_search').val(email);
			wlsmShowFamilyActionButtons(true);
			$('.wlsm-family-reminder-row').removeClass('table-primary');
			$(this).closest('tr').addClass('table-primary');
			wlsmLoadFamilyList(email, true);
			toastr.info('Selected all children for ' + email + '.');
		});

		$(document).on('click', '.wlsm-preview-student-reminder', function(e) {
			e.preventDefault();
			var studentId = $(this).data('student-id');
			var email = $(this).data('email');
			var studentName = $(this).data('student-name');
			wlsmPreviewStudentReminder(studentId, email, studentName);
		});

		$(document).on('click', '.wlsm-send-student-reminder', function(e) {
			e.preventDefault();
			var btn = $(this);
			if (btn.is(':disabled')) {
				return;
			}
			var studentId = btn.data('student-id');
			var email = btn.data('email');
			var studentName = btn.data('student-name');
			$.confirm({
				title: 'Send Outstanding Fee Reminder',
				content: 'Send an outstanding fee reminder for <strong>' + studentName + '</strong> to ' + email + '?',
				type: 'orange',
				useBootstrap: false,
				buttons: {
					confirm: {
						text: 'Send Reminder',
						btnClass: 'btn-warning',
						action: function() {
							$.ajax({
								url: ajaxurl,
								type: 'POST',
								data: wlsmConsolidatedReminderPayload('wlsm-send-student-reminder', {
									student_record_id: studentId,
									selected_email: email
								}),
								beforeSend: function() {
									btn.prop('disabled', true);
								},
								success: function(response) {
									if (response.success) {
										toastr.success(response.data.message);
									} else {
										toastr.error(response.data);
									}
								},
								error: function() {
									toastr.error('An error occurred while sending the reminder.');
								},
								complete: function() {
									btn.prop('disabled', false);
								}
							});
						}
					},
					cancel: {
						text: 'Cancel',
						action: function() {
							return;
						}
					}
				}
			});
		});

		$(document).on('change', '#wlsm-family-reminder-select-all', function() {
			$('.wlsm-family-reminder-select').prop('checked', $(this).is(':checked'));
		});

		$(document).on('click', '#wlsm-preview-family-reminder-btn', function() {
			wlsmPreviewFamilyReminder();
		});

		$(document).on('click', '#wlsm-send-family-reminder-btn', function() {
			var email = selectedFamilyEmail.val();
			if (!email) {
				toastr.error('Please select a family email first.');
				return;
			}
			selectedStudentId.val('');
			$.confirm({
				title: 'Send Outstanding Fee Reminder',
				content: 'Send a consolidated outstanding fee reminder for <strong>all children</strong> sharing ' + email + '?',
				type: 'orange',
				useBootstrap: false,
				buttons: {
					confirm: {
						text: 'Send Reminder',
						btnClass: 'btn-warning',
						action: function() {
							$.ajax({
								url: ajaxurl,
								type: 'POST',
								data: wlsmConsolidatedReminderPayload('wlsm-send-family-reminder', {
									selected_email: email
								}),
								beforeSend: function() {
									sendFamilyBtn.prop('disabled', true);
								},
								success: function(response) {
									if (response.success) {
										toastr.success(response.data.message);
									} else {
										toastr.error(response.data);
									}
								},
								error: function() {
									toastr.error('An error occurred while sending the reminder.');
								},
								complete: function() {
									sendFamilyBtn.prop('disabled', false);
								}
							});
						}
					},
					cancel: {
						text: 'Cancel',
						action: function() {
							return;
						}
					}
				}
			});
		});

		$(document).on('click', '#wlsm-send-bulk-family-reminders-btn', function() {
			var selectedEmails = $('.wlsm-family-reminder-select:checked').map(function() {
				return $(this).val();
			}).get();

			if (!selectedEmails.length) {
				toastr.error('Please select at least one family from the list, or use List All Families first.');
				return;
			}

			$.confirm({
				title: 'Bulk Send Outstanding Fee Reminders',
				content: 'Send reminders to ' + selectedEmails.length + ' selected famil' + (selectedEmails.length === 1 ? 'y' : 'ies') + '?',
				type: 'orange',
				useBootstrap: false,
				buttons: {
					confirm: {
						text: 'Send All',
						btnClass: 'btn-danger',
						action: function() {
							$.ajax({
								url: ajaxurl,
								type: 'POST',
								data: $.extend(wlsmConsolidatedReminderPayload('wlsm-send-bulk-family-reminders'), {
									family_emails: selectedEmails
								}),
								success: function(response) {
									if (response.success) {
										toastr.success(response.data.message);
									} else {
										toastr.error(response.data);
									}
								},
								error: function() {
									toastr.error('An error occurred during bulk send.');
								}
							});
						}
					},
					cancel: {
						text: 'Cancel',
						action: function() {
							return;
						}
					}
				}
			});
		});

		// Staff: Invoice emails (individual / family-wise).
		var invoiceEmailForm = $('#wlsm-invoice-emails-form');
		var invoiceEmailListWrap = $('#wlsm-invoice-email-list-wrap');
		var invoiceEmailListContent = $('#wlsm-invoice-email-list-content');
		var invoiceEmailPreviewWrap = $('#wlsm-invoice-email-preview-wrap');
		var invoiceEmailPreviewContent = $('#wlsm-invoice-email-preview-content');
		var invoiceEmailPreviewSummary = $('#wlsm-invoice-email-summary');
		var previewInvoiceEmailBtn = $('#wlsm-preview-invoice-email-btn');
		var sendInvoiceEmailFamilyBtn = $('#wlsm-send-invoice-email-family-btn');
		var invoiceSelectedEmail = $('#wlsm_invoice_selected_email');
		var invoiceSelectedStudentId = $('#wlsm_invoice_selected_student_id');
		var invoiceEmailTemplateForm = $('#wlsm-invoice-email-template-form');

		invoiceEmailTemplateForm.on('submit', function(e) {
			e.preventDefault();
			var form = $(this);
			var button = $('#wlsm-save-invoice-email-template-btn');
			var status = $('#wlsm-invoice-email-template-status');
			if (typeof tinymce !== 'undefined' && tinymce.get('wlsm_invoice_email_template_body')) {
				tinymce.get('wlsm_invoice_email_template_body').save();
			}
			$.ajax({
				url: ajaxurl,
				type: 'POST',
				data: form.serialize() + '&action=wlsm-save-invoice-email-template',
				beforeSend: function() {
					button.prop('disabled', true);
					status.removeClass('text-danger text-success').text('');
				},
				success: function(response) {
					if (response.success) {
						status.addClass('text-success').text(response.data.message);
					} else {
						status.addClass('text-danger').text(response.data || 'Template could not be saved.');
					}
				},
				error: function() {
					status.addClass('text-danger').text('An error occurred while saving the template.');
				},
				complete: function() {
					button.prop('disabled', false);
				}
			});
		});

		function wlsmInvoiceEmailPayload(actionName, extra) {
			var nonceVal = invoiceEmailForm.find('input[name="invoice-emails"]').val();
			var payload = {
				action: actionName,
				'invoice-emails': nonceVal
			};
			if (extra) {
				$.extend(payload, extra);
			}
			return payload;
		}

		function wlsmShowInvoiceEmailActionButtons(show) {
			if (show) {
				previewInvoiceEmailBtn.show();
				sendInvoiceEmailFamilyBtn.show();
			} else {
				previewInvoiceEmailBtn.hide();
				sendInvoiceEmailFamilyBtn.hide();
			}
		}

		function wlsmShowInvoiceEmailPreview(responseData) {
			if (invoiceEmailPreviewWrap.length) {
				invoiceEmailPreviewSummary.html(responseData.summary);
				invoiceEmailPreviewContent.html(responseData.html);
				invoiceEmailPreviewWrap.show();
				$('html, body').animate({ scrollTop: invoiceEmailPreviewWrap.offset().top - 80 }, 300);
				return;
			}
			$.dialog({
				title: 'Invoice Email Preview',
				content: '<div class="small text-muted mb-2">' + responseData.summary + '</div>' + responseData.html,
				columnClass: 'xlarge',
				useBootstrap: false
			});
		}

		function wlsmPreviewInvoiceEmailFamily() {
			var email = invoiceSelectedEmail.val();
			if (!email) {
				toastr.error('Please select a family email first.');
				return;
			}
			invoiceSelectedStudentId.val('');
			$.ajax({
				url: ajaxurl,
				type: 'POST',
				data: wlsmInvoiceEmailPayload('wlsm-preview-invoice-email-family', {
					selected_email: email
				}),
				beforeSend: function() {
					previewInvoiceEmailBtn.prop('disabled', true);
					invoiceEmailPreviewContent.html('');
					invoiceEmailPreviewSummary.html('');
					invoiceEmailPreviewWrap.hide();
				},
				success: function(response) {
					if (response.success) {
						wlsmShowInvoiceEmailPreview(response.data);
					} else {
						toastr.error(response.data || 'Preview failed.');
					}
				},
				error: function() {
					toastr.error('An error occurred while loading the preview.');
				},
				complete: function() {
					previewInvoiceEmailBtn.prop('disabled', false);
				}
			});
		}

		function wlsmPreviewInvoiceEmailStudent(studentId, email, studentName) {
			if (!studentId) {
				toastr.error('Please select a student first.');
				return;
			}
			invoiceSelectedEmail.val(email || invoiceSelectedEmail.val());
			invoiceSelectedStudentId.val(studentId);
			$('#wlsm_invoice_email_search').val(invoiceSelectedEmail.val());
			wlsmShowInvoiceEmailActionButtons(true);
			$.ajax({
				url: ajaxurl,
				type: 'POST',
				data: wlsmInvoiceEmailPayload('wlsm-preview-invoice-email-student', {
					student_record_id: studentId,
					selected_email: email || invoiceSelectedEmail.val()
				}),
				beforeSend: function() {
					invoiceEmailPreviewContent.html('');
					invoiceEmailPreviewSummary.html('');
					invoiceEmailPreviewWrap.hide();
				},
				success: function(response) {
					if (response.success) {
						wlsmShowInvoiceEmailPreview(response.data);
						if (studentName) {
							toastr.info('Previewing invoice email for ' + studentName + '.');
						}
					} else {
						toastr.error(response.data || 'Preview failed.');
					}
				},
				error: function() {
					toastr.error('An error occurred while loading the preview.');
				}
			});
		}

		function wlsmLoadInvoiceEmailList(emailFilter, autoPreview) {
			var searchBtn = $('#wlsm-search-invoice-email-btn');
			$.ajax({
				url: ajaxurl,
				type: 'POST',
				data: wlsmInvoiceEmailPayload('wlsm-list-invoice-email-families', {
					student_email: emailFilter || ''
				}),
				beforeSend: function() {
					searchBtn.prop('disabled', true);
					invoiceEmailListContent.html('<p class="text-muted mb-0"><i class="fas fa-spinner fa-spin"></i> Loading...</p>');
					invoiceEmailListWrap.show();
					invoiceEmailPreviewWrap.hide();
				},
				success: function(response) {
					if (response.success) {
						invoiceEmailListContent.html(response.data.html);
						invoiceEmailListWrap.show();
						if (autoPreview && invoiceSelectedEmail.val()) {
							wlsmPreviewInvoiceEmailFamily();
						}
					} else {
						var errMsg = (typeof response.data === 'string') ? response.data : 'Failed to load families.';
						invoiceEmailListContent.html('<p class="text-danger mb-0">' + errMsg + '</p>');
						invoiceEmailListWrap.show();
						toastr.error(errMsg);
					}
				},
				error: function(xhr) {
					var errMsg = 'An error occurred while loading families.';
					if (xhr && xhr.responseText) {
						console.error('wlsm-list-invoice-email-families failed', xhr.responseText);
					}
					invoiceEmailListContent.html('<p class="text-danger mb-0">' + errMsg + '</p>');
					invoiceEmailListWrap.show();
					toastr.error(errMsg);
				},
				complete: function() {
					searchBtn.prop('disabled', false);
				}
			});
		}

		$(document).on('click', '#wlsm-search-invoice-email-btn', function() {
			var email = $.trim($('#wlsm_invoice_email_search').val()).toLowerCase();
			if (!email) {
				toastr.error('Please enter a student email to search.');
				return;
			}
			$('#wlsm_invoice_email_search').val(email);
			invoiceSelectedEmail.val(email);
			invoiceSelectedStudentId.val('');
			wlsmShowInvoiceEmailActionButtons(true);
			wlsmLoadInvoiceEmailList(email, true);
		});

		$(document).on('click', '#wlsm-list-all-invoice-emails-btn', function() {
			invoiceSelectedEmail.val('');
			invoiceSelectedStudentId.val('');
			wlsmShowInvoiceEmailActionButtons(false);
			invoiceEmailPreviewWrap.hide();
			wlsmLoadInvoiceEmailList('');
		});

		$(document).on('click', '.wlsm-select-invoice-email', function(e) {
			e.preventDefault();
			var email = $(this).data('email');
			invoiceSelectedEmail.val(email);
			invoiceSelectedStudentId.val('');
			$('#wlsm_invoice_email_search').val(email);
			wlsmShowInvoiceEmailActionButtons(true);
			$('.wlsm-invoice-email-row').removeClass('table-primary');
			$(this).closest('tr').addClass('table-primary');
			wlsmLoadInvoiceEmailList(email, true);
			toastr.info('Selected family ' + email + '.');
		});

		$(document).on('click', '.wlsm-preview-invoice-student', function(e) {
			e.preventDefault();
			wlsmPreviewInvoiceEmailStudent($(this).data('student-id'), $(this).data('email'), $(this).data('student-name'));
		});

		$(document).on('click', '.wlsm-send-invoice-student', function(e) {
			e.preventDefault();
			var btn = $(this);
			if (btn.is(':disabled')) {
				return;
			}
			var studentId = btn.data('student-id');
			var email = btn.data('email');
			var studentName = btn.data('student-name');
			$.confirm({
				title: 'Send Invoice Email',
				content: 'Send the fee invoice(s) for <strong>' + studentName + '</strong> to ' + email + '?',
				type: 'orange',
				useBootstrap: false,
				buttons: {
					confirm: {
						text: 'Send Invoice Email',
						btnClass: 'btn-warning',
						action: function() {
							$.ajax({
								url: ajaxurl,
								type: 'POST',
								data: wlsmInvoiceEmailPayload('wlsm-send-invoice-email-student', {
									student_record_id: studentId,
									selected_email: email
								}),
								beforeSend: function() {
									btn.prop('disabled', true);
								},
								success: function(response) {
									if (response.success) {
										toastr.success(response.data.message);
									} else {
										toastr.error(response.data);
									}
								},
								error: function() {
									toastr.error('An error occurred while sending the invoice email.');
								},
								complete: function() {
									btn.prop('disabled', false);
								}
							});
						}
					},
					cancel: {
						text: 'Cancel',
						action: function() {
							return;
						}
					}
				}
			});
		});

		$(document).on('change', '#wlsm-invoice-email-select-all', function() {
			$('.wlsm-invoice-email-select').prop('checked', $(this).is(':checked'));
		});

		$(document).on('click', '#wlsm-preview-invoice-email-btn', function() {
			wlsmPreviewInvoiceEmailFamily();
		});

		$(document).on('click', '#wlsm-send-invoice-email-family-btn', function() {
			var email = invoiceSelectedEmail.val();
			if (!email) {
				toastr.error('Please select a family email first.');
				return;
			}
			invoiceSelectedStudentId.val('');
			$.confirm({
				title: 'Send Invoice Email',
				content: 'Send the fee invoice(s) for <strong>all children</strong> sharing ' + email + ' in one email?',
				type: 'orange',
				useBootstrap: false,
				buttons: {
					confirm: {
						text: 'Send Invoice Email',
						btnClass: 'btn-warning',
						action: function() {
							$.ajax({
								url: ajaxurl,
								type: 'POST',
								data: wlsmInvoiceEmailPayload('wlsm-send-invoice-email-family', {
									selected_email: email
								}),
								beforeSend: function() {
									sendInvoiceEmailFamilyBtn.prop('disabled', true);
								},
								success: function(response) {
									if (response.success) {
										toastr.success(response.data.message);
									} else {
										toastr.error(response.data);
									}
								},
								error: function() {
									toastr.error('An error occurred while sending the invoice email.');
								},
								complete: function() {
									sendInvoiceEmailFamilyBtn.prop('disabled', false);
								}
							});
						}
					},
					cancel: {
						text: 'Cancel',
						action: function() {
							return;
						}
					}
				}
			});
		});

		$(document).on('click', '#wlsm-send-bulk-invoice-emails-btn', function() {
			var selectedEmails = $('.wlsm-invoice-email-select:checked').map(function() {
				return $(this).val();
			}).get();

			if (!selectedEmails.length) {
				toastr.error('Please select at least one family from the list, or use List All Families first.');
				return;
			}

			$.confirm({
				title: 'Bulk Send Invoice Emails',
				content: 'Send invoice emails to ' + selectedEmails.length + ' selected famil' + (selectedEmails.length === 1 ? 'y' : 'ies') + '?',
				type: 'orange',
				useBootstrap: false,
				buttons: {
					confirm: {
						text: 'Send All',
						btnClass: 'btn-danger',
						action: function() {
							$.ajax({
								url: ajaxurl,
								type: 'POST',
								data: $.extend(wlsmInvoiceEmailPayload('wlsm-send-bulk-invoice-emails'), {
									family_emails: selectedEmails
								}),
								success: function(response) {
									if (response.success) {
										toastr.success(response.data.message);
									} else {
										toastr.error(response.data);
									}
								},
								error: function() {
									toastr.error('An error occurred during bulk send.');
								}
							});
						}
					},
					cancel: {
						text: 'Cancel',
						action: function() {
							return;
						}
					}
				}
			});
		});

		// Staff: Receipt emails (individual / family-wise).
		var receiptEmailForm = $('#wlsm-receipt-emails-form');
		var receiptEmailListWrap = $('#wlsm-receipt-email-list-wrap');
		var receiptEmailListContent = $('#wlsm-receipt-email-list-content');
		var receiptEmailPreviewWrap = $('#wlsm-receipt-email-preview-wrap');
		var receiptEmailPreviewContent = $('#wlsm-receipt-email-preview-content');
		var receiptEmailPreviewSummary = $('#wlsm-receipt-email-summary');
		var previewReceiptEmailBtn = $('#wlsm-preview-receipt-email-btn');
		var sendReceiptEmailFamilyBtn = $('#wlsm-send-receipt-email-family-btn');
		var receiptSelectedEmail = $('#wlsm_receipt_selected_email');
		var receiptSelectedStudentId = $('#wlsm_receipt_selected_student_id');

		function wlsmReceiptEmailFilterPayload() {
			return {
				class_id: $('#wlsm_class').val() || 0,
				section_id: $('#wlsm_section').val() || 0,
				term: $('#wlsm_receipt_email_term').val() || ''
			};
		}

		function wlsmReceiptEmailPayload(actionName, extra) {
			var nonceVal = receiptEmailForm.find('input[name="receipt-emails"]').val();
			var payload = {
				action: actionName,
				'receipt-emails': nonceVal
			};
			$.extend(payload, wlsmReceiptEmailFilterPayload());
			if (extra) {
				$.extend(payload, extra);
			}
			return payload;
		}

		function wlsmShowReceiptEmailActionButtons(show) {
			if (show) {
				previewReceiptEmailBtn.show();
				sendReceiptEmailFamilyBtn.show();
			} else {
				previewReceiptEmailBtn.hide();
				sendReceiptEmailFamilyBtn.hide();
			}
		}

		function wlsmShowReceiptEmailPreview(responseData) {
			if (receiptEmailPreviewWrap.length) {
				receiptEmailPreviewSummary.html(responseData.summary);
				receiptEmailPreviewContent.html(responseData.html);
				receiptEmailPreviewWrap.show();
				$('html, body').animate({ scrollTop: receiptEmailPreviewWrap.offset().top - 80 }, 300);
				return;
			}
			$.dialog({
				title: 'Receipt Email Preview',
				content: '<div class="small text-muted mb-2">' + responseData.summary + '</div>' + responseData.html,
				columnClass: 'xlarge',
				useBootstrap: false
			});
		}

		function wlsmPreviewReceiptEmailFamily() {
			var email = receiptSelectedEmail.val();
			if (!email) {
				toastr.error('Please select a family email first.');
				return;
			}
			receiptSelectedStudentId.val('');
			$.ajax({
				url: ajaxurl,
				type: 'POST',
				data: wlsmReceiptEmailPayload('wlsm-preview-receipt-email-family', {
					selected_email: email
				}),
				beforeSend: function() {
					previewReceiptEmailBtn.prop('disabled', true);
					receiptEmailPreviewContent.html('');
					receiptEmailPreviewSummary.html('');
					receiptEmailPreviewWrap.hide();
				},
				success: function(response) {
					if (response.success) {
						wlsmShowReceiptEmailPreview(response.data);
					} else {
						toastr.error(response.data || 'Preview failed.');
					}
				},
				error: function() {
					toastr.error('An error occurred while loading the preview.');
				},
				complete: function() {
					previewReceiptEmailBtn.prop('disabled', false);
				}
			});
		}

		function wlsmPreviewReceiptEmailStudent(studentId, email, studentName) {
			if (!studentId) {
				toastr.error('Please select a student first.');
				return;
			}
			receiptSelectedEmail.val(email || receiptSelectedEmail.val());
			receiptSelectedStudentId.val(studentId);
			$('#wlsm_receipt_email_search').val(receiptSelectedEmail.val());
			wlsmShowReceiptEmailActionButtons(true);
			$.ajax({
				url: ajaxurl,
				type: 'POST',
				data: wlsmReceiptEmailPayload('wlsm-preview-receipt-email-student', {
					student_record_id: studentId,
					selected_email: email || receiptSelectedEmail.val()
				}),
				beforeSend: function() {
					receiptEmailPreviewContent.html('');
					receiptEmailPreviewSummary.html('');
					receiptEmailPreviewWrap.hide();
				},
				success: function(response) {
					if (response.success) {
						wlsmShowReceiptEmailPreview(response.data);
						if (studentName) {
							toastr.info('Previewing receipt email for ' + studentName + '.');
						}
					} else {
						toastr.error(response.data || 'Preview failed.');
					}
				},
				error: function() {
					toastr.error('An error occurred while loading the preview.');
				}
			});
		}

		function wlsmLoadReceiptEmailList(emailFilter, autoPreview) {
			var searchBtn = $('#wlsm-search-receipt-email-btn');
			$.ajax({
				url: ajaxurl,
				type: 'POST',
				data: wlsmReceiptEmailPayload('wlsm-list-receipt-email-families', {
					student_email: emailFilter || ''
				}),
				beforeSend: function() {
					searchBtn.prop('disabled', true);
					receiptEmailListContent.html('<p class="text-muted mb-0"><i class="fas fa-spinner fa-spin"></i> Loading...</p>');
					receiptEmailListWrap.show();
					receiptEmailPreviewWrap.hide();
				},
				success: function(response) {
					if (response.success) {
						receiptEmailListContent.html(response.data.html);
						receiptEmailListWrap.show();
						if (autoPreview && receiptSelectedEmail.val()) {
							wlsmPreviewReceiptEmailFamily();
						}
					} else {
						var errMsg = (typeof response.data === 'string') ? response.data : 'Failed to load families.';
						receiptEmailListContent.html('<p class="text-danger mb-0">' + errMsg + '</p>');
						receiptEmailListWrap.show();
						toastr.error(errMsg);
					}
				},
				error: function(xhr) {
					var errMsg = 'An error occurred while loading families.';
					if (xhr && xhr.responseText) {
						console.error('wlsm-list-receipt-email-families failed', xhr.responseText);
					}
					receiptEmailListContent.html('<p class="text-danger mb-0">' + errMsg + '</p>');
					receiptEmailListWrap.show();
					toastr.error(errMsg);
				},
				complete: function() {
					searchBtn.prop('disabled', false);
				}
			});
		}

		$(document).on('click', '#wlsm-search-receipt-email-btn', function() {
			var email = $.trim($('#wlsm_receipt_email_search').val()).toLowerCase();
			if (!email) {
				toastr.error('Please enter a student email to search.');
				return;
			}
			$('#wlsm_receipt_email_search').val(email);
			receiptSelectedEmail.val(email);
			receiptSelectedStudentId.val('');
			wlsmShowReceiptEmailActionButtons(true);
			wlsmLoadReceiptEmailList(email, true);
		});

		$(document).on('click', '#wlsm-list-all-receipt-emails-btn', function() {
			receiptSelectedEmail.val('');
			receiptSelectedStudentId.val('');
			wlsmShowReceiptEmailActionButtons(false);
			receiptEmailPreviewWrap.hide();
			wlsmLoadReceiptEmailList('');
		});

		$(document).on('change', '#wlsm_class, #wlsm_section, #wlsm_receipt_email_term', function() {
			if (!receiptEmailForm.length) {
				return;
			}
			if (receiptEmailListWrap.is(':visible')) {
				wlsmLoadReceiptEmailList(receiptSelectedEmail.val() || '', false);
			}
		});

		$(document).on('click', '.wlsm-select-receipt-email', function(e) {
			e.preventDefault();
			var email = $(this).data('email');
			receiptSelectedEmail.val(email);
			receiptSelectedStudentId.val('');
			$('#wlsm_receipt_email_search').val(email);
			wlsmShowReceiptEmailActionButtons(true);
			$('.wlsm-receipt-email-row').removeClass('table-primary');
			$(this).closest('tr').addClass('table-primary');
			wlsmLoadReceiptEmailList(email, true);
			toastr.info('Selected family ' + email + '.');
		});

		$(document).on('click', '.wlsm-preview-receipt-student', function(e) {
			e.preventDefault();
			wlsmPreviewReceiptEmailStudent($(this).data('student-id'), $(this).data('email'), $(this).data('student-name'));
		});

		$(document).on('click', '.wlsm-send-receipt-student', function(e) {
			e.preventDefault();
			var btn = $(this);
			if (btn.is(':disabled')) {
				return;
			}
			var studentId = btn.data('student-id');
			var email = btn.data('email');
			var studentName = btn.data('student-name');
			$.confirm({
				title: 'Send Receipt Email',
				content: 'Send the payment receipt(s) for <strong>' + studentName + '</strong> to ' + email + '?',
				type: 'orange',
				useBootstrap: false,
				buttons: {
					confirm: {
						text: 'Send Receipt Email',
						btnClass: 'btn-warning',
						action: function() {
							$.ajax({
								url: ajaxurl,
								type: 'POST',
								data: wlsmReceiptEmailPayload('wlsm-send-receipt-email-student', {
									student_record_id: studentId,
									selected_email: email
								}),
								beforeSend: function() {
									btn.prop('disabled', true);
								},
								success: function(response) {
									if (response.success) {
										toastr.success(response.data.message);
									} else {
										toastr.error(response.data);
									}
								},
								error: function() {
									toastr.error('An error occurred while sending the receipt email.');
								},
								complete: function() {
									btn.prop('disabled', false);
								}
							});
						}
					},
					cancel: {
						text: 'Cancel',
						action: function() {
							return;
						}
					}
				}
			});
		});

		$(document).on('change', '#wlsm-receipt-email-select-all', function() {
			$('.wlsm-receipt-email-select').prop('checked', $(this).is(':checked'));
		});

		$(document).on('click', '#wlsm-preview-receipt-email-btn', function() {
			wlsmPreviewReceiptEmailFamily();
		});

		$(document).on('click', '#wlsm-send-receipt-email-family-btn', function() {
			var email = receiptSelectedEmail.val();
			if (!email) {
				toastr.error('Please select a family email first.');
				return;
			}
			receiptSelectedStudentId.val('');
			$.confirm({
				title: 'Send Receipt Email',
				content: 'Send the payment receipt(s) for <strong>all children</strong> sharing ' + email + ' in one email?',
				type: 'orange',
				useBootstrap: false,
				buttons: {
					confirm: {
						text: 'Send Receipt Email',
						btnClass: 'btn-warning',
						action: function() {
							$.ajax({
								url: ajaxurl,
								type: 'POST',
								data: wlsmReceiptEmailPayload('wlsm-send-receipt-email-family', {
									selected_email: email
								}),
								beforeSend: function() {
									sendReceiptEmailFamilyBtn.prop('disabled', true);
								},
								success: function(response) {
									if (response.success) {
										toastr.success(response.data.message);
									} else {
										toastr.error(response.data);
									}
								},
								error: function() {
									toastr.error('An error occurred while sending the receipt email.');
								},
								complete: function() {
									sendReceiptEmailFamilyBtn.prop('disabled', false);
								}
							});
						}
					},
					cancel: {
						text: 'Cancel',
						action: function() {
							return;
						}
					}
				}
			});
		});

		$(document).on('click', '#wlsm-send-bulk-receipt-emails-btn', function() {
			var selectedEmails = $('.wlsm-receipt-email-select:checked').map(function() {
				return $(this).val();
			}).get();

			if (!selectedEmails.length) {
				toastr.error('Please select at least one family from the list, or use List All Families first.');
				return;
			}

			$.confirm({
				title: 'Bulk Send Receipt Emails',
				content: 'Send receipt emails to ' + selectedEmails.length + ' selected famil' + (selectedEmails.length === 1 ? 'y' : 'ies') + '?',
				type: 'orange',
				useBootstrap: false,
				buttons: {
					confirm: {
						text: 'Send All',
						btnClass: 'btn-danger',
						action: function() {
							$.ajax({
								url: ajaxurl,
								type: 'POST',
								data: $.extend(wlsmReceiptEmailPayload('wlsm-send-bulk-receipt-emails'), {
									family_emails: selectedEmails
								}),
								success: function(response) {
									if (response.success) {
										toastr.success(response.data.message);
									} else {
										toastr.error(response.data);
									}
								},
								error: function() {
									toastr.error('An error occurred during bulk send.');
								}
							});
						}
					},
					cancel: {
						text: 'Cancel',
						action: function() {
							return;
						}
					}
				}
			});
		});

		// Staff: Print Bulk admit Cards.
		var saveBulkIDCardsFormId = '#wlsm-print-bulk-admit-cards-form';
		var saveBulkIDCardsForm = $(saveBulkIDCardsFormId);
		var saveBulkIDCardsBtn = $('#wlsm-print-bulk-admit-cards-btn');
		saveBulkIDCardsForm.ajaxForm({
			beforeSubmit: function(arr, $form, options) {
				return wlsmBeforeSubmit(saveBulkIDCardsBtn);
			},
			success: function(response) {
				if(response.success) {
					var data = JSON.parse(response.data.json);
					$.dialog({
						title: data.message_title,
						content: response.data.html,
						theme: 'bootstrap',
						useBootstrap: true,
						columnClass: 'medium',
						containerFluid: true,
						backgroundDismiss: true
					});
				} else {
					wlsmDisplayFormErrors(response, saveBulkIDCardsFormId);
				}
			},
			error: function(response) {
				wlsmDisplayFormError(response, saveBulkIDCardsFormId, saveBulkIDCardsBtn);
			},
			complete: function(event, xhr, settings) {
				wlsmComplete(saveBulkIDCardsBtn);
			}
		});

		// Staff: Class change handler for admit cards exam filtering
		$(document).on('change', '#wlsm_class[data-exam-nonce]', function() {
			var classId = $(this).val();
			var examSelect = $('#wlsm_exam');
			var examNonce = $(this).data('exam-nonce');

			// Clear current exam options
			examSelect.html('<option value="">Select exam</option>');
			examSelect.selectpicker('refresh');

			if (classId && examNonce) {
				// Show loading state
				examSelect.prop('disabled', true);
				examSelect.selectpicker('refresh');

				// AJAX call to get class-specific exams
				$.ajax({
					url: ajaxurl,
					type: 'POST',
					data: {
						action: 'wlsm-get-class-admit-card-exams',
						nonce: examNonce,
						class_id: classId
					},
					success: function(response) {
						if (response && response.length > 0) {
							var examOptions = '<option value="">Select exam</option>';
							$.each(response, function(index, exam) {
								examOptions += '<option value="' + exam.ID + '">' + exam.exam_title + '</option>';
							});
							examSelect.html(examOptions);
						} else {
							examSelect.html('<option value="">No exams found for this class</option>');
						}
						examSelect.prop('disabled', false);
						examSelect.selectpicker('refresh');
					},
					error: function() {
						examSelect.html('<option value="">Error loading exams</option>');
						examSelect.prop('disabled', false);
						examSelect.selectpicker('refresh');
					}
				});
			}
		});

		// Staff: Class change handler for results exam filtering
		$(document).on('change', '#wlsm_class[data-result-exam-nonce]', function() {
			var classId = $(this).val();
			var examSelect = $('#wlsm_exam');
			var resultExamNonce = $(this).data('result-exam-nonce');

			// Clear current exam options
			examSelect.html('<option value="">Select exam</option>');
			examSelect.selectpicker('refresh');

			if (classId && resultExamNonce) {
				// Show loading state
				examSelect.prop('disabled', true);
				examSelect.selectpicker('refresh');

				// AJAX call to get class-specific exams for results
				$.ajax({
					url: ajaxurl,
					type: 'POST',
					data: {
						action: 'wlsm-get-class-result-exams',
						nonce: resultExamNonce,
						class_id: classId
					},
					success: function(response) {
						if (response && response.length > 0) {
							var examOptions = '<option value="">Select exam</option>';
							$.each(response, function(index, exam) {
								examOptions += '<option value="' + exam.ID + '">' + exam.exam_title + '</option>';
							});
							examSelect.html(examOptions);
						} else {
							examSelect.html('<option value="">No exams found for this class</option>');
						}
						examSelect.prop('disabled', false);
						examSelect.selectpicker('refresh');
					},
					error: function() {
						examSelect.html('<option value="">Error loading exams</option>');
						examSelect.prop('disabled', false);
						examSelect.selectpicker('refresh');
					}
				});
			}
		});

		// Staff: Print Bulk result.
		var saveBulkResultFormId = '#wlsm-print-bulk-result-form';
		var saveBulkResultForm = $(saveBulkResultFormId);
		var saveBulkResultBtn = $('#wlsm-print-bulk-result-btn');
		saveBulkResultForm.ajaxForm({
			beforeSubmit: function(arr, $form, options) {
				return wlsmBeforeSubmit(saveBulkResultBtn);
			},
			success: function(response) {
				if(response.success) {
					var data = JSON.parse(response.data.json);
					$.dialog({
						title: data.message_title,
						content: response.data.html,
						theme: 'bootstrap',
						useBootstrap: true,
						columnClass: 'medium',
						containerFluid: true,
						backgroundDismiss: true
					});
				} else {
					wlsmDisplayFormErrors(response, saveBulkResultFormId);
				}
			},
			error: function(response) {
				wlsmDisplayFormError(response, saveBulkResultFormId, saveBulkResultBtn);
			},
			complete: function(event, xhr, settings) {
				wlsmComplete(saveBulkResultBtn);
			}
		});

		// Staff: Print ID Card.
		$(document).on('click', '.wlsm-print-id-card', function(event) {
			var element = $(this);
			var studentId = element.data('id-card');
			var title = element.data('message-title');
			var nonce = element.data('nonce');

			var data = {};
			data['student_id'] = studentId;
			data['print-id-card-' + studentId] = nonce;
			data['action'] = 'wlsm-print-id-card';

			$.dialog({
				title: title,
				content: function() {
					var self = this;
					return $.ajax({
						data: data,
						url: ajaxurl,
						type: 'POST',
						success: function(res) {
							self.setContent(res.data.html);
						}
					});
				},
				theme: 'bootstrap',
				useBootstrap: false,
				columnClass: 'large',
				backgroundDismiss: true
			});
		});


		$(document).on('click', '.wlsm-student-id', function(event) {
			var element = $(this);
			var studentId = element.data('student-id');
			var title = element.data('message-title');
			var nonce = element.data('nonce');

			var data = {};
			data['student_id'] = studentId;
			data['student-id-' + studentId] = nonce;
			data['action'] = 'wlsm-student-id';

			$.dialog({
				title: title,
				content: function() {
					var self = this;
					return $.ajax({
						data: data,
						url: ajaxurl,
						type: 'POST',
						success: function(res) {
							self.setContent(res.data.html);
						}
					});
				},
				theme: 'bootstrap',
				useBootstrap: false,
				columnClass: 'large',
				backgroundDismiss: true
			});
		});

		// Staff: Print fee structure.
		$(document).on('click', '.wlsm-print-fee-structure', function(event) {
			var element = $(this);
			var studentId = element.data('fee-structure');
			var title = element.data('message-title');
			var nonce = element.data('nonce');

			var data = {};
			data['student_id'] = studentId;
			data['print-fee-structure-' + studentId] = nonce;
			data['action'] = 'wlsm-print-fee-structure';

			$.dialog({
				title: title,
				content: function() {
					var self = this;
					return $.ajax({
						data: data,
						url: ajaxurl,
						type: 'POST',
						success: function(res) {
							self.setContent(res.data.html);
						}
					});
				},
				theme: 'bootstrap',
				useBootstrap: false,
				columnClass: 'large',
				backgroundDismiss: true
			});
		});

		// Staff: Manage promotion.
		var promoteStudentFormId = '#wlsm-promote-student-form';
		var promoteStudentForm = $(promoteStudentFormId);
		var managePromotionBtn = $('#wlsm-manage-promotion-btn');

		$(document).on('click', '#wlsm-manage-promotion-btn', function(e) {
			var studentsToPromote = $('.wlsm-students-to-promote');

			var promoteToSession = $('#wlsm-promote-to-session').val();
			var fromClass = $('#wlsm_from_class').val();
			var toClass = $('#wlsm_to_class').val();
			var nonce = $(this).data('nonce');

			var data = {};
			data['promote_to_session'] = promoteToSession;
			data['from_class'] = fromClass;
			data['to_class'] = toClass;
			data['nonce'] = nonce;
			data['action'] = 'wlsm-manage-promotion';

			if(nonce) {
				$.ajax({
					data: data,
					url: ajaxurl,
					type: 'POST',
					beforeSend: function() {
						return wlsmBeforeSubmit(managePromotionBtn);
					},
					success: function(response) {
						if(response.success) {
							studentsToPromote.html(response.data.html);
						} else {
							wlsmDisplayFormErrors(response, promoteStudentFormId);
						}
					},
					error: function(response) {
						wlsmDisplayFormError(response, getStudentsFormId, managePromotionBtn);
					},
					complete: function(event, xhr, settings) {
						wlsmComplete(managePromotionBtn);
					},
				});
			} else {
				studentsToPromote.html('');
			}
		});

		// Staff: Promote student.
		$(document).on('click', '#wlsm-promote-student-btn', function(e) {
			var promoteStudentBtn = $(this);

			e.preventDefault();
			$.confirm({
				title: promoteStudentBtn.data('message-title'),
				content: promoteStudentBtn.data('message-content'),
				type: 'green',
				useBootstrap: false,
				buttons: {
					confirm: {
						text: promoteStudentBtn.data('submit'),
						btnClass: 'btn-success',
						action: function () {
							promoteStudentForm.ajaxSubmit({
								beforeSubmit: function(arr, $form, options) {
									return wlsmBeforeSubmit(promoteStudentBtn);
								},
								success: function(response) {
									if(response.success) {
										wlsmShowSuccessAlert(response.data.message, promoteStudentFormId);
										toastr.success(response.data.message);
										window.location.reload();
									} else {
										wlsmDisplayFormErrors(response, promoteStudentFormId);
									}
								},
								error: function(response) {
									var errorResponse = response.responseJSON || {};
									var errorMessage = errorResponse.data || response.statusText || 'Promotion request failed.';
									wlsmDisplayFormError({
										status: response.status,
										statusText: response.statusText,
										data: errorMessage
									}, promoteStudentFormId, promoteStudentBtn);
								},
								complete: function(event, xhr, settings) {
									wlsmComplete(promoteStudentBtn);
								}
							});
						}
					},
					cancel: {
						text: promoteStudentBtn.data('cancel'),
						action: function () {
							return;
						}
					}
				}
			});
		});

		$(document).on('change', '#wlsm-select-all', function() {
			if($(this).is(':checked')) {
				$('.wlsm-select-single').prop('checked', true);
			} else {
				$('.wlsm-select-single').prop('checked', false);
			}
		});

		// Staff: Manage class move (same session).
		var moveClassFormId = '#wlsm-move-class-form';
		var moveClassForm = $(moveClassFormId);
		var manageClassMoveBtn = $('#wlsm-manage-class-move-btn');

		$(document).on('click', '#wlsm-manage-class-move-btn', function(e) {
			if (window.wlsmMoveClassInlineInit) {
				return;
			}

			var studentsToMove = $('.wlsm-students-to-move');

			var fromClass = $('#wlsm_move_from_class').val();
			var toClass = $('#wlsm_move_to_class').val();
			var nonce = $(this).data('nonce');

			var data = {};
			data['from_class'] = fromClass;
			data['to_class'] = toClass;
			data['nonce'] = nonce;
			data['action'] = 'wlsm-manage-class-move';

			if(nonce) {
				$.ajax({
					data: data,
					url: ajaxurl,
					type: 'POST',
					beforeSend: function() {
						return wlsmBeforeSubmit(manageClassMoveBtn);
					},
					success: function(response) {
						if(response.success) {
							studentsToMove.html(response.data.html);
						} else {
							wlsmDisplayFormErrors(response, moveClassFormId);
						}
					},
					error: function(response) {
						wlsmDisplayFormError(response, moveClassFormId, manageClassMoveBtn);
					},
					complete: function(event, xhr, settings) {
						wlsmComplete(manageClassMoveBtn);
					},
				});
			} else {
				studentsToMove.html('');
			}
		});

		// Staff: Move student class (same session).
		$(document).on('click', '#wlsm-move-student-class-btn', function(e) {
			var moveStudentClassBtn = $(this);

			e.preventDefault();
			$.confirm({
				title: moveStudentClassBtn.data('message-title'),
				content: moveStudentClassBtn.data('message-content'),
				type: 'green',
				useBootstrap: false,
				buttons: {
					confirm: {
						text: moveStudentClassBtn.data('submit'),
						btnClass: 'btn-success',
						action: function () {
							moveClassForm.ajaxSubmit({
								beforeSubmit: function(arr, $form, options) {
									return wlsmBeforeSubmit(moveStudentClassBtn);
								},
								success: function(response) {
									if(response.success) {
										wlsmShowSuccessAlert(response.data.message, moveClassFormId);
										toastr.success(response.data.message);
										window.location.reload();
									} else {
										wlsmDisplayFormErrors(response, moveClassFormId);
									}
								},
								error: function(response) {
									wlsmDisplayFormError(response, moveClassFormId, moveStudentClassBtn);
								},
								complete: function(event, xhr, settings) {
									wlsmComplete(moveStudentClassBtn);
								}
							});
						}
					},
					cancel: {
						text: moveStudentClassBtn.data('cancel'),
						action: function () {
							return;
						}
					}
				}
			});
		});

		$(document).on('change', '#wlsm-move-select-all', function() {
			if($(this).is(':checked')) {
				$('.wlsm-move-select-single').prop('checked', true);
			} else {
				$('.wlsm-move-select-single').prop('checked', false);
			}
		});

		// Staff: Transfer student.
		var transferStudentFormId = '#wlsm-transfer-student-form';
		var transferStudentForm = $(transferStudentFormId);
		var transferStudentBtn = $('#wlsm-transfer-student-btn');
		$(document).on('click', '#wlsm-transfer-student-btn', function(e) {
			var transferStudentBtn = $(this);

			e.preventDefault();
			$.confirm({
				title: transferStudentBtn.data('message-title'),
				content: transferStudentBtn.data('message-content'),
				type: 'green',
				useBootstrap: false,
				buttons: {
					confirm: {
						text: transferStudentBtn.data('submit'),
						btnClass: 'btn-success',
						action: function () {
							transferStudentForm.ajaxSubmit({
								beforeSubmit: function(arr, $form, options) {
									return wlsmBeforeSubmit(transferStudentBtn);
								},
								success: function(response) {
									if(response.success) {
										wlsmShowSuccessAlert(response.data.message, transferStudentFormId);
										toastr.success(response.data.message);
										window.location.reload();
									} else {
										wlsmDisplayFormErrors(response, transferStudentFormId);
									}
								},
								error: function(response) {
									wlsmDisplayFormError(response, transferStudentFormId, transferStudentBtn);
								},
								complete: function(event, xhr, settings) {
									wlsmComplete(transferStudentBtn);
								}
							});
						}
					},
					cancel: {
						text: transferStudentBtn.data('cancel'),
						action: function () {
							return;
						}
					}
				}
			});
		});

		// Staff: Admins Table.
		var adminsTable = $('#wlsm-staff-admin-table');
		wlsmInitializeTable(adminsTable, { action: 'wlsm-fetch-staff-admins' });

		// Staff: Table.
		var staffTable = $('#wlsm-staff-table');
		var staffRole = staffTable.data('role');
		wlsmInitializeTable(staffTable, { action: 'wlsm-fetch-staff-' + staffRole });

		// Staff: Add new or existing staff user.
		var staffNewUser = $('.wlsm-staff-new-user');
		var staffExistingUser = $('.wlsm-staff-existing-user');

		var staffUser = $('input[name="staff_new_or_existing"]:checked').val();
		if('new_user' === staffUser) {
			staffExistingUser.fadeIn();
			staffNewUser.fadeIn();
		} else if('existing_user' === staffUser) {
			staffExistingUser.fadeIn();
			staffNewUser.hide();
		} else {
			staffExistingUser.hide();
			staffNewUser.hide();
		}

		$(document).on('change', 'input[name="staff_new_or_existing"]', function(event) {
			var staffUser = this.value;

			if('new_user' === staffUser) {
				staffExistingUser.hide();
				staffNewUser.fadeIn();
			} else if('existing_user' === staffUser) {
				staffNewUser.hide();
				staffExistingUser.fadeIn();
			} else {
				staffExistingUser.hide();
				staffNewUser.hide();
			}
		});

		// Joining date.
		$('#wlsm_joining_date').Zebra_DatePicker({
			format: wlsmdateformat,
			readonly_element: false,
			show_clear_date: true,
			disable_time_picker: true
		});

		$(document).on('change', '#wlsm_role', function() {
			var role = this.value;
			var nonce = $(this).data('nonce');
			var permissions = $('input[name="permission[]');
			if(role && nonce) {
				$.ajax({
					data: 'action=wlsm-get-role-permissions&nonce=' + nonce + '&role_id=' + role,
					url: ajaxurl,
					type: 'POST',
					success: function(res) {
						if($.isArray(res)) {
							permissions.each(function(permisson) {
								if($.inArray(this.value, res) > -1) {
									$(this).prop('checked', true);
									$(this).prop('disabled', true);
								} else {
									$(this).prop('checked', false);
									$(this).prop('disabled', false);
								}
							});
						}
					}
				});
			} else {
				permissions.prop('disabled', false);
			}
		});

		// Staff: Save staff.
		var saveStaffFormId = '#wlsm-save-staff-form';
		var saveStaffForm = $(saveStaffFormId);
		var saveStaffBtn = $('#wlsm-save-staff-btn');
		saveStaffForm.ajaxForm({
			beforeSubmit: function(arr, $form, options) {
				return wlsmBeforeSubmit(saveStaffBtn);
			},
			success: function(response) {
				if(response.success) {
					wlsmShowSuccessAlert(response.data.message, saveStaffFormId);
					toastr.success(response.data.message);
					if(response.data.hasOwnProperty('reload') && response.data.reload) {
						window.location.reload();
					} else {
						saveStaffForm[0].reset();
						var selectPicker = $('.selectpicker');
						selectPicker.selectpicker('refresh');
					}
				} else {
					wlsmDisplayFormErrors(response, saveStaffFormId);
				}
			},
			error: function(response) {
				wlsmDisplayFormError(response, saveStaffFormId, saveStaffBtn);
			},
			complete: function(event, xhr, settings) {
				wlsmComplete(saveStaffBtn);
			}
		});

		// Bus in-charge.
		var vehicleInCharge = $('.wlsm-vehicle-incharge');
		var isBusInCharge = $('input[name="is_vehicle_incharge"]:checked').val();
		if('1' === isBusInCharge) {
			vehicleInCharge.show();
		}
		$(document).on('change', 'input[name="is_vehicle_incharge"]', function() {
			var isBusInCharge = this.value;
			if('1' === isBusInCharge) {
				vehicleInCharge.fadeIn();
			} else {
				vehicleInCharge.fadeOut();
			}
		});

		// Staff: Delete staff.
		$(document).on('click', '.wlsm-delete-staff', function(event) {
			event.preventDefault();
			var staffId = $(this).data('staff');
			var nonce = $(this).data('nonce');
			var role = $(this).data('role');
			var data = "staff_id=" + staffId + "&delete-staff-" + staffId + "=" + nonce + "&action=wlsm-delete-" + role;
			var performActions = function() {
				staffTable.DataTable().ajax.reload(null, false);
			}
			wlsmAction(event, this, data, performActions);
		});

		// Staff: Roles Table.
		var rolesTable = $('#wlsm-roles-table');
		wlsmInitializeTable(rolesTable, { action: 'wlsm-fetch-roles' });

		// Staff: Save role.
		var saveRoleFormId = '#wlsm-save-role-form';
		var saveRoleForm = $(saveRoleFormId);
		var saveRoleBtn = $('#wlsm-save-role-btn');
		saveRoleForm.ajaxForm({
			beforeSubmit: function(arr, $form, options) {
				return wlsmBeforeSubmit(saveRoleBtn);
			},
			success: function(response) {
				if(response.success) {
					wlsmShowSuccessAlert(response.data.message, saveRoleFormId);
					toastr.success(response.data.message);
					if(response.data.hasOwnProperty('reset') && response.data.reset) {
						saveRoleForm[0].reset();
					} else {
						$('.wlsm-section-heading-box').load(location.href + " " + '.wlsm-section-heading', function () {});
					}
				} else {
					wlsmDisplayFormErrors(response, saveRoleFormId);
				}
			},
			error: function(response) {
				wlsmDisplayFormError(response, saveRoleFormId, saveRoleBtn);
			},
			complete: function(event, xhr, settings) {
				wlsmComplete(saveRoleBtn);
			}
		});

		// Staff: Delete role.
		$(document).on('click', '.wlsm-delete-role', function(event) {
			var roleId = $(this).data('role');
			var nonce = $(this).data('nonce');
			var data = "role_id=" + roleId + "&delete-role-" + roleId + "=" + nonce + "&action=wlsm-delete-role";
			var performActions = function() {
				rolesTable.DataTable().ajax.reload(null, false);
			}
			wlsmAction(event, this, data, performActions);
		});

		// Staff: Certificates Table.
		var certificatesTable = $('#wlsm-certificates-table');
		wlsmInitializeTable(certificatesTable, { action: 'wlsm-fetch-certificates' });

		// Staff: Save certificate.
		var saveCertificateFormId = '#wlsm-save-certificate-form';
		var saveCertificateForm = $(saveCertificateFormId);
		var saveCertificateBtn = $('#wlsm-save-certificate-btn');
		saveCertificateForm.ajaxForm({
			beforeSubmit: function(arr, $form, options) {
				return wlsmBeforeSubmit(saveCertificateBtn);
			},
			success: function(response) {
				if(response.success) {
					wlsmShowSuccessAlert(response.data.message, saveCertificateFormId);
					toastr.success(response.data.message);
					if(response.data.hasOwnProperty('reset') && response.data.reset) {
						saveCertificateForm[0].reset();
					}
					window.location.href = response.data.url;
				} else {
					wlsmDisplayFormErrors(response, saveCertificateFormId);
				}
			},
			error: function(response) {
				wlsmDisplayFormError(response, saveCertificateFormId, saveCertificateBtn);
			},
			complete: function(event, xhr, settings) {
				wlsmComplete(saveCertificateBtn);
			}
		});

		// Staff: Delete certificate.
		$(document).on('click', '.wlsm-delete-certificate', function(event) {
			var certificateId = $(this).data('certificate');
			var nonce = $(this).data('nonce');
			var data = "certificate_id=" + certificateId + "&delete-certificate-" + certificateId + "=" + nonce + "&action=wlsm-delete-certificate";
			var performActions = function() {
				certificatesTable.DataTable().ajax.reload(null, false);
			}
			wlsmAction(event, this, data, performActions);
		});

		// Staff: Distribute certificate.
		var distributeCertificateFormId = '#wlsm-distribute-certificate-form';
		var distributeCertificateForm = $(distributeCertificateFormId);
		var distributeCertificateBtn = $('#wlsm-distribute-certificate-btn');
		distributeCertificateForm.ajaxForm({
			beforeSubmit: function(arr, $form, options) {
				return wlsmBeforeSubmit(distributeCertificateBtn);
			},
			success: function(response) {
				if(response.success) {
					wlsmShowSuccessAlert(response.data.message, distributeCertificateFormId);
					toastr.success(response.data.message);
					if(response.data.hasOwnProperty('reset') && response.data.reset) {
						distributeCertificateForm[0].reset();
					}
					window.location.href = response.data.url;
				} else {
					wlsmDisplayFormErrors(response, distributeCertificateFormId);
				}
			},
			error: function(response) {
				wlsmDisplayFormError(response, distributeCertificateFormId, distributeCertificateBtn);
			},
			complete: function(event, xhr, settings) {
				wlsmComplete(distributeCertificateBtn);
			}
		});

		// Staff: Certificates Distributed Table.
		var certificatesDistributedTable = $('#wlsm-certificates-distributed-table');
		var certificate = certificatesDistributedTable.data('certificate');
		var nonce = certificatesDistributedTable.data('nonce');
		if ( certificate && nonce ) {
			var data = { action: 'wlsm-fetch-certificates-distributed', 'certificate': certificate };
			data['certificate-' + certificate] = nonce;
			wlsmInitializeTable(certificatesDistributedTable, data);
		}

		// Staff: Delete certificate distributed.
		$(document).on('click', '.wlsm-delete-certificate-distributed', function(event) {
			event.preventDefault();
			var certificateDistributedId = $(this).data('certificate-distributed');
			var nonce = $(this).data('nonce');
			var data = "certificate_student_id=" + certificateDistributedId + "&delete-certificate-distributed-" + certificateDistributedId + "=" + nonce + "&action=wlsm-delete-certificate-distributed";
			var performActions = function() {
				certificatesDistributedTable.DataTable().ajax.reload(null, false);
			}
			wlsmAction(event, this, data, performActions);
		});

		// Staff: Send notification.
		var sendNotificationFormId = '#wlsm-send-notification-form';
		var sendNotificationForm = $(sendNotificationFormId);
		var sendNotificationBtn = $('#wlsm-send-notification-btn');
		sendNotificationForm.ajaxForm({
			beforeSubmit: function(arr, $form, options) {
				return wlsmBeforeSubmit(sendNotificationBtn);
			},
			success: function(response) {
				if(response.success) {
					wlsmShowSuccessAlert(response.data.message, sendNotificationFormId);
					toastr.success(response.data.message);
					if(response.data.hasOwnProperty('reset') && response.data.reset) {
						sendNotificationForm[0].reset();
					}
				} else {
					wlsmDisplayFormErrors(response, sendNotificationFormId);
				}
			},
			error: function(response) {
				wlsmDisplayFormError(response, sendNotificationFormId, sendNotificationBtn);
			},
			complete: function(event, xhr, settings) {
				wlsmComplete(sendNotificationBtn);
			}
		});

		// Date issued.
		$('#wlsm_date_issued, #wlsm_default_date_issued').Zebra_DatePicker({
			format: wlsmdateformat,
			readonly_element: false,
			show_clear_date: true,
			disable_time_picker: true
		});

		// Staff: Inquiries Table.
		var inquiriesTable = $('#wlsm-inquiries-table');
		wlsmInitializeTable(inquiriesTable, { action: 'wlsm-fetch-inquiries' }, true);

		// Staff: Get inquiry message.
		$(document).on('click', '.wlsm-view-inquiry-message', function(event) {
			var element = $(this);
			var inquiryId = element.data('inquiry');
			var title = element.data('message-title');
			var nonce = element.data('nonce');

			var data = {};
			data['inquiry_id'] = inquiryId;
			data['view-inquiry-message-' + inquiryId] = nonce;
			data['action'] = 'wlsm-view-inquiry-message';

			$.dialog({
				title: title,
				content: function() {
					var self = this;
					return $.ajax({
						data: data,
						url: ajaxurl,
						type: 'POST',
						success: function(res) {
							self.setContent(res.data);
						}
					});
				},
				theme: 'bootstrap',
				columnClass: 'medium',
			});
		});

		// Inquiry next follow up date.
		$('#wlsm_inquiry_next_follow_up').Zebra_DatePicker({
			format: wlsmdateformat,
			readonly_element: false,
			show_clear_date: true,
			disable_time_picker: true
		});

		// Staff: Save inquiry.
		var saveInquiryFormId = '#wlsm-save-inquiry-form';
		var saveInquiryForm = $(saveInquiryFormId);
		var saveInquiryBtn = $('#wlsm-save-inquiry-btn');
		saveInquiryForm.ajaxForm({
			beforeSubmit: function(arr, $form, options) {
				return wlsmBeforeSubmit(saveInquiryBtn);
			},
			success: function(response) {
				if(response.success) {
					wlsmShowSuccessAlert(response.data.message, saveInquiryFormId);
					toastr.success(response.data.message);
					if(response.data.hasOwnProperty('reset') && response.data.reset) {
						saveInquiryForm[0].reset();
						var selectPicker = $('.selectpicker');
						selectPicker.selectpicker('refresh');
					} else {
						$('.wlsm-section-heading-box').load(location.href + " " + '.wlsm-section-heading', function () {});
					}
				} else {
					wlsmDisplayFormErrors(response, saveInquiryFormId);
				}
			},
			error: function(response) {
				wlsmDisplayFormError(response, saveInquiryFormId, saveInquiryBtn);
			},
			complete: function(event, xhr, settings) {
				wlsmComplete(saveInquiryBtn);
			}
		});

		// Staff: Delete inquiry.
		$(document).on('click', '.wlsm-delete-inquiry', function(event) {
			event.preventDefault();
			var inquiryId = $(this).data('inquiry');
			var nonce = $(this).data('nonce');
			var data = "inquiry_id=" + inquiryId + "&delete-inquiry-" + inquiryId + "=" + nonce + "&action=wlsm-delete-inquiry";
			var performActions = function() {
				inquiriesTable.DataTable().ajax.reload(null, false);
			}
			wlsmAction(event, this, data, performActions);
		});

		// Staff: Notices Table.
		var noticesTable = $('#wlsm-notices-table');
		wlsmInitializeTable(noticesTable, { action: 'wlsm-fetch-notices' });

		// Notice link.
		var noticeAttachment = $('.wlsm-notice-attachment');
		var noticeUrl = $('.wlsm-notice-url');
		var noticeLinkTo = $('input[name="link_to"]:checked').val();
		if('attachment' === noticeLinkTo) {
			noticeAttachment.show();
		} else if('url' === noticeLinkTo) {
			noticeUrl.show();
		}

		// On change notice link.
		$(document).on('change', 'input[name="link_to"]', function() {
			var noticeLinkTo = this.value;
			var noticeLink = $('.wlsm-notice-link');
			noticeLink.hide();
			if('attachment' === noticeLinkTo) {
				noticeAttachment.fadeIn();
			} else if('url' === noticeLinkTo) {
				noticeUrl.fadeIn();
			}
		});

		// Media link.
		var mediaAttachment = $('.wlsm-media-attachment');
		var mediaUrl = $('.wlsm-media-url');
		var mediaLinkTo = $('input[name="link_to"]:checked').val();
		mediaAttachment.hide();
		if ('attachment' === mediaLinkTo) {
			mediaAttachment.show();
		} else if ('url' === mediaLinkTo) {
			mediaUrl.show();
		}

		// On change media link.
		$(document).on('change', 'input[name="link_to"]', function () {
			var mediaLinkTo = this.value;
			var mediaLink = $('.wlsm-media-link');
			mediaLink.hide();
			if ('attachment' === mediaLinkTo) {
				mediaAttachment.fadeIn();
			} else if ('url' === mediaLinkTo) {
				mediaUrl.fadeIn();
			}
		});

		// Staff: Save notice.
		var saveNoticeFormId = '#wlsm-save-notice-form';
		var saveNoticeForm = $(saveNoticeFormId);
		var saveNoticeBtn = $('#wlsm-save-notice-btn');
		saveNoticeForm.ajaxForm({
			beforeSubmit: function(arr, $form, options) {
				return wlsmBeforeSubmit(saveNoticeBtn);
			},
			success: function(response) {
				if(response.success) {
					wlsmShowSuccessAlert(response.data.message, saveNoticeFormId);
					toastr.success(response.data.message);
					if(response.data.hasOwnProperty('reset') && response.data.reset) {
						saveNoticeForm[0].reset();
						var selectPicker = $('.selectpicker');
						selectPicker.selectpicker('refresh');
						$('.wlsm-notice-link').hide();
						$('.wlsm-notice-url').show();
					} else {
						$('.wlsm-attachment-box').load(location.href + " " + '.wlsm-attachment-section', function () {});
						$('.wlsm-section-heading-box').load(location.href + " " + '.wlsm-section-heading', function () {});
					}
				} else {
					wlsmDisplayFormErrors(response, saveNoticeFormId);
				}
			},
			error: function(response) {
				wlsmDisplayFormError(response, saveNoticeFormId, saveNoticeBtn);
			},
			complete: function(event, xhr, settings) {
				wlsmComplete(saveNoticeBtn);
			}
		});

		// Staff: Lecture Table.
		var lectureTable = $('#wlsm-lecture-table');
		wlsmInitializeTable(lectureTable, { action: 'wlsm-fetch-lecture' });

		// Chapter Table.
		var chapterTable = $('#wlsm-chapter-table');
		wlsmInitializeTable(chapterTable, { action: 'wlsm-fetch-chapter' });

		// Staff: Save lecture.
		var saveLectureFormId = '#wlsm-save-lecture-form';
		var saveLectureForm = $(saveLectureFormId);
		var saveLectureBtn = $('#wlsm-save-lecture-btn');
		saveLectureForm.ajaxForm({
			beforeSubmit: function (arr, $form, options) {
				return wlsmBeforeSubmit(saveLectureBtn);
			},
			success: function (response) {
				if (response.success) {
					wlsmShowSuccessAlert(response.data.message, saveLectureFormId);
					toastr.success(response.data.message);
					if (response.data.hasOwnProperty('reset') && response.data.reset) {
						saveLectureForm[0].reset();
						var selectPicker = $('.selectpicker');
						selectPicker.selectpicker('refresh');
						$('.wlsm-lecture-link').hide();
						$('.wlsm-lecture-url').show();
					} else {
						$('.wlsm-attachment-box').load(location.href + " " + '.wlsm-attachment-section', function () { });
						$('.wlsm-section-heading-box').load(location.href + " " + '.wlsm-section-heading', function () { });
					}
				} else {
					wlsmDisplayFormErrors(response, saveLectureFormId);
				}
			},
			error: function (response) {
				wlsmDisplayFormError(response, saveLectureFormId, saveLectureBtn);
			},
			complete: function (event, xhr, settings) {
				wlsmComplete(saveLectureBtn);
			}
		});

		// Staff: Save chapter.
		var saveChapterFormId = '#wlsm-save-chapter-form';
		var saveChapterForm = $(saveChapterFormId);
		var saveChapterBtn = $('#wlsm-save-chapter-btn');
		saveChapterForm.ajaxForm({
			beforeSubmit: function (arr, $form, options) {
				return wlsmBeforeSubmit(saveChapterBtn);
			},
			success: function (response) {
				if (response.success) {
					wlsmShowSuccessAlert(response.data.message, saveChapterFormId);
					toastr.success(response.data.message);
					if (response.data.hasOwnProperty('reset') && response.data.reset) {
						saveChapterForm[0].reset();
						var selectPicker = $('.selectpicker');
						selectPicker.selectpicker('refresh');
						$('.wlsm-chapter-link').hide();
						$('.wlsm-chapter-url').show();
					} else {
						$('.wlsm-attachment-box').load(location.href + " " + '.wlsm-attachment-section', function () { });
						$('.wlsm-section-heading-box').load(location.href + " " + '.wlsm-section-heading', function () { });
					}
				} else {
					wlsmDisplayFormErrors(response, saveChapterFormId);
				}
			},
			error: function (response) {
				wlsmDisplayFormError(response, saveChapterFormId, saveChapterBtn);
			},
			complete: function (event, xhr, settings) {
				wlsmComplete(saveChapterBtn);
			}
		});

		// Staff: Tickets Table.
		var ticketsTable = $('#wlsm-tickets-table');
		wlsmInitializeTable(ticketsTable, { action: 'wlsm-fetch-tickets' });

		// Staff: Save ticket.
		var saveTicketFormId = '#wlsm-save-ticket-form';
		var saveTicketForm = $(saveTicketFormId);
		var saveTicketBtn = $('#wlsm-save-ticket-btn');
		saveTicketForm.ajaxForm({
			beforeSubmit: function (arr, $form, options) {
				return wlsmBeforeSubmit(saveTicketBtn);
			},
			success: function (response) {
				if (response.success) {
					wlsmShowSuccessAlert(response.data.message, saveTicketFormId);
					toastr.success(response.data.message);
					if (response.data.hasOwnProperty('reset') && response.data.reset) {
						saveTicketForm[0].reset();
						var selectPicker = $('.selectpicker');
						selectPicker.selectpicker('refresh');
						$('.wlsm-ticket-link').hide();
						$('.wlsm-ticket-url').show();
					} else {
						$('.wlsm-attachment-box').load(location.href + " " + '.wlsm-attachment-section', function () { });
						$('.wlsm-section-heading-box').load(location.href + " " + '.wlsm-section-heading', function () { });
					}
				} else {
					wlsmDisplayFormErrors(response, saveTicketFormId);
				}
			},
			error: function (response) {
				wlsmDisplayFormError(response, saveTicketFormId, saveTicketBtn);
			},
			complete: function (event, xhr, settings) {
				wlsmComplete(saveTicketBtn);
			}
		});

		// Staff: Delete ticket.
		$(document).on('click', '.wlsm-delete-ticket', function(event) {
			var ticketId = $(this).data('ticket');
			var nonce = $(this).data('nonce');
			var data = "ticket_id=" + ticketId + "&delete-ticket-" + ticketId + "=" + nonce + "&action=wlsm-delete-ticket";
			var performActions = function() {
				ticketsTable.DataTable().ajax.reload(null, false);
			}
			wlsmAction(event, this, data, performActions);
		});

		// Staff: Delete notice.
		$(document).on('click', '.wlsm-delete-notice', function(event) {
			var noticeId = $(this).data('notice');
			var nonce = $(this).data('nonce');
			var data = "notice_id=" + noticeId + "&delete-notice-" + noticeId + "=" + nonce + "&action=wlsm-delete-notice";
			var performActions = function() {
				noticesTable.DataTable().ajax.reload(null, false);
			}
			wlsmAction(event, this, data, performActions);
		});


		// Staff: Delete lecture.
		$(document).on('click', '.wlsm-delete-lecture', function (event) {
			var lectureId = $(this).data('lecture');
			var nonce = $(this).data('nonce');
			var data = "lecture_id=" + lectureId + "&delete-lecture-" + lectureId + "=" + nonce + "&action=wlsm-delete-lecture";
			var performActions = function () {
				lecturesTable.DataTable().ajax.reload(null, false);
			}
			wlsmAction(event, this, data, performActions);
		});

		// Staff: Delete chapter.
		$(document).on('click', '.wlsm-delete-chapter', function (event) {
			var chapterId = $(this).data('chapter');
			var nonce = $(this).data('nonce');
			var data = "chapter_id=" + chapterId + "&delete-chapter-" + chapterId + "=" + nonce + "&action=wlsm-delete-chapter";
			var performActions = function () {
				chaptersTable.DataTable().ajax.reload(null, false);
			}
			wlsmAction(event, this, data, performActions);
		});

		// Staff: Events Table.
		var eventsTable = $('#wlsm-events-table');
		wlsmInitializeTable(eventsTable, { action: 'wlsm-fetch-events' });

		// Event date.
		$('#wlsm_event_date').Zebra_DatePicker({
			format: wlsmdateformat,
			readonly_element: false,
			show_clear_date: true,
			disable_time_picker: true
		});

		// Event date.
		$('#wlsm_due_date').Zebra_DatePicker({
			format: wlsmdateformat,
			readonly_element: false,
			show_clear_date: true,
			disable_time_picker: true
		});


		// Staff: Save event.
		var saveEventFormId = '#wlsm-save-event-form';
		var saveEventForm = $(saveEventFormId);
		var saveEventBtn = $('#wlsm-save-event-btn');
		saveEventForm.ajaxForm({
			beforeSubmit: function(arr, $form, options) {
				return wlsmBeforeSubmit(saveEventBtn);
			},
			success: function(response) {
				if(response.success) {
					wlsmShowSuccessAlert(response.data.message, saveEventFormId);
					toastr.success(response.data.message);
					window.location.reload();
				} else {
					wlsmDisplayFormErrors(response, saveEventFormId);
				}
			},
			error: function(response) {
				wlsmDisplayFormError(response, saveEventFormId, saveEventBtn);
			},
			complete: function(event, xhr, settings) {
				wlsmComplete(saveEventBtn);
			}
		});

		// Staff: Delete event.
		$(document).on('click', '.wlsm-delete-event', function(event) {
			var eventId = $(this).data('event');
			var nonce = $(this).data('nonce');
			var data = "event_id=" + eventId + "&delete-event-" + eventId + "=" + nonce + "&action=wlsm-delete-event";
			var performActions = function() {
				eventsTable.DataTable().ajax.reload(null, false);
			}
			wlsmAction(event, this, data, performActions);
		});

		// Staff: Event Participants Table.
		var eventParticipantsTable = $('#wlsm-event-participants-table');
		var event = eventParticipantsTable.data('event');
		var nonce = eventParticipantsTable.data('nonce');
		if ( event && nonce ) {
			var data = { action: 'wlsm-fetch-event-participants', 'event': event };
			data['event-' + event] = nonce;
			wlsmInitializeTable(eventParticipantsTable, data, true);
		}

		// Staff: Delete event participant.
		$(document).on('click', '.wlsm-delete-event-participant', function(event) {
			event.preventDefault();
			var eventParticipantId = $(this).data('event-participant');
			var nonce = $(this).data('nonce');
			var data = "event_participant_id=" + eventParticipantId + "&delete-event-participant-" + eventParticipantId + "=" + nonce + "&action=wlsm-delete-event-participant";
			var performActions = function() {
				eventParticipantsTable.DataTable().ajax.reload(null, false);
			}
			wlsmAction(event, this, data, performActions);
		});

		// Staff: Subjects Table.
		var subjectsTable = $('#wlsm-subjects-table');
		wlsmInitializeTable(subjectsTable, { action: 'wlsm-fetch-subjects' });

		// Staff: Save subject.
		var saveSubjectFormId = '#wlsm-save-subject-form';
		var saveSubjectForm = $(saveSubjectFormId);
		var saveSubjectBtn = $('#wlsm-save-subject-btn');
		saveSubjectForm.ajaxForm({
			beforeSubmit: function(arr, $form, options) {
				return wlsmBeforeSubmit(saveSubjectBtn);
			},
			success: function(response) {
				if(response.success) {
					wlsmShowSuccessAlert(response.data.message, saveSubjectFormId);
					toastr.success(response.data.message);
					if(response.data.hasOwnProperty('reset') && response.data.reset) {
						saveSubjectForm[0].reset();
						var selectPicker = $('.selectpicker');
						selectPicker.selectpicker('refresh');
					} else {
						$('.wlsm-section-heading-box').load(location.href + " " + '.wlsm-section-heading', function () {});
					}
				} else {
					wlsmDisplayFormErrors(response, saveSubjectFormId);
				}
			},
			error: function(response) {
				wlsmDisplayFormError(response, saveSubjectFormId, saveSubjectBtn);
			},
			complete: function(event, xhr, settings) {
				wlsmComplete(saveSubjectBtn);
			}
		});

		// Staff: Delete subject.
		$(document).on('click', '.wlsm-delete-subject', function(event) {
			var subjectId = $(this).data('subject');
			var nonce = $(this).data('nonce');
			var data = "subject_id=" + subjectId + "&delete-subject-" + subjectId + "=" + nonce + "&action=wlsm-delete-subject";
			var performActions = function() {
				subjectsTable.DataTable().ajax.reload(null, false);
			}
			wlsmAction(event, this, data, performActions);
		});

		// Staff: Subject Admins Table.
		var subjectAdminsTable = $('#wlsm-subject-admins-table');
		var subject = subjectAdminsTable.data('subject');
		var nonce = subjectAdminsTable.data('nonce');
		if ( subject && nonce ) {
			var data = { action: 'wlsm-fetch-subject-admins', subject: subject };
			data['subject-admins-' + subject] = nonce;
			wlsmInitializeTable(subjectAdminsTable, data);
		}

		// Staff: Delete subject admin.
		$(document).on('click', '.wlsm-delete-subject-admin', function(event) {
			event.preventDefault();
			var adminId = $(this).data('admin');
			var subjectId = $(this).data('subject');
			var nonce = $(this).data('nonce');
			var data = "subject_id=" + subjectId + "&admin_id=" + adminId + "&delete-subject-admin-" + adminId + "=" + nonce + "&action=wlsm-delete-subject-admin";
			var performActions = function() {
				subjectAdminsTable.DataTable().ajax.reload(null, false);
			}
			wlsmAction(event, this, data, performActions);
		});

		// Staff: Autocomplete admins.
		var adminSearch = $('#wlsm_admin_search');
		$('#wlsm_admin_search').autocomplete({
			minLength: 1,
			source: function(request, response) {
				$.ajax({
					data: 'action=wlsm-get-keyword-admins&keyword=' + request.term,
					url: ajaxurl,
					type: 'POST',
					success: function(res) {
						if(res.success) {
							response(res.data);
						} else {
							response([]);
						}
					}
				});
			},
			select: function(event, ui) {
				adminSearch.val('');
				var id = ui.item.ID;
				var label = ui.item.label;
				var adminsInput = $('.wlsm_subject_admins_input');
				if(adminsInput) {
					var adminsToAdd = adminsInput.map(function() { return $(this).val(); }).get();
					if(-1 !== $.inArray(id, adminsToAdd)) {
						return false;
					}
				}
				if(id) {
					$('.wlsm_subject_admins').append('' +
						'<div class="wlsm-subject-admin-item mb-1">' +
							'<input class="wlsm_subject_admins_input" type="hidden" name="admins[]" value="' + id + '">' +
							'<span class="wlsm-badge badge badge-info">' +
								label +
							'</span>' + '&nbsp;<i class="fa fa-times bg-danger text-white wlsm-remove-item"></i>' +
						'</div>' +
					'');
					return false;
				}
				return false;
			}
		});

		// Staff: Assign subject admins.
		var assignSubjectAdminsFormId = '#wlsm-assign-subject-admins-form';
		var assignSubjectAdminsForm = $(assignSubjectAdminsFormId);
		var assignSubjectAdminsBtn = $('#wlsm-assign-subject-admins-btn');
		assignSubjectAdminsForm.ajaxForm({
			beforeSubmit: function(arr, $form, options) {
				return wlsmBeforeSubmit(assignSubjectAdminsBtn);
			},
			success: function(response) {
				if(response.success) {
					wlsmShowSuccessAlert(response.data.message, assignSubjectAdminsFormId);
					toastr.success(response.data.message);
					subjectAdminsTable.DataTable().ajax.reload(null, false);
					$('.wlsm_subject_admins').html('');
				} else {
					wlsmDisplayFormErrors(response, assignSubjectAdminsFormId);
				}
			},
			error: function(response) {
				wlsmDisplayFormError(response, assignSubjectAdminsFormId, assignSubjectAdminsBtn);
			},
			complete: function(event, xhr, settings) {
				wlsmComplete(assignSubjectAdminsBtn);
			}
		});

		// Staff: Timetable Table.
		var timetableTable = $('#wlsm-timetable-table');
		wlsmInitializeTable(timetableTable, { action: 'wlsm-fetch-timetable' });


		// Timetable Table.
		var timetableTable = $('#wlsm-staff-timetable-table');
		wlsmInitializeTable(timetableTable, { action: 'wlsm-fetch-staff-timetable' });


		// Staff: Delete timetable.
		$(document).on('click', '.wlsm-delete-timetable', function(event) {
			var timetableId = $(this).data('timetable');
			var nonce = $(this).data('nonce');
			var data = "section_id=" + timetableId + "&delete-timetable-" + timetableId + "=" + nonce + "&action=wlsm-delete-timetable";
			var performActions = function() {
				timetableTable.DataTable().ajax.reload(null, false);
			}
			wlsmAction(event, this, data, performActions);
		});

		// Staff: Save routine.
		var saveRoutineFormId = '#wlsm-save-routine-form';
		var saveRoutineForm = $(saveRoutineFormId);
		var saveRoutineBtn = $('#wlsm-save-routine-btn');
		saveRoutineForm.ajaxForm({
			beforeSubmit: function(arr, $form, options) {
				return wlsmBeforeSubmit(saveRoutineBtn);
			},
			success: function(response) {
				if(response.success) {
					wlsmShowSuccessAlert(response.data.message, saveRoutineFormId);
					toastr.success(response.data.message);
					if(response.data.hasOwnProperty('reset') && response.data.reset) {
						saveRoutineForm[0].reset();
						var selectPicker = $('.selectpicker');
						selectPicker.selectpicker('refresh');
					} else {
						$('.wlsm-section-heading-box').load(location.href + " " + '.wlsm-section-heading', function () {});
					}
				} else {
					wlsmDisplayFormErrors(response, saveRoutineFormId);
				}
			},
			error: function(response) {
				wlsmDisplayFormError(response, saveRoutineFormId, saveRoutineBtn);
			},
			complete: function(event, xhr, settings) {
				wlsmComplete(saveRoutineBtn);
			}
		});

		// Staff: Delete routine.
		$(document).on('click', '.wlsm-delete-routine', function(event) {
			var routineId = $(this).data('routine');
			var nonce = $(this).data('nonce');
			var data = "routine_id=" + routineId + "&delete-routine-" + routineId + "=" + nonce + "&action=wlsm-delete-routine";
			var performActions = function() {
				$('.wlsm-class-timetable-box').load(location.href + " " + '.wlsm-class-timetable', function () {});
			}
			wlsmAction(event, this, data, performActions);
		});

		// Time.
		$('.wlsm_time').Zebra_DatePicker({
			format: 'h:i a',
			readonly_element: false,
			show_clear_date: true,
			disable_time_picker: false,
			view: 'time'
		});

		// Staff: Exams Table.
		var examsTable = $('#wlsm-exams-table');
		wlsmInitializeTable(examsTable, { action: 'wlsm-fetch-exams' });

		// Staff: Exams report.
		var examsTable = $('#wlsm-academic-report-table');
		wlsmInitializeTable(examsTable, { action: 'wlsm-fetch-academic-report' });

		// Staff: Exams Table.
		var examsGroupTable = $('#wlsm-exams-group-table');
		wlsmInitializeTable(examsGroupTable, { action: 'wlsm-fetch-exams-group' });

		// Staff: Exams Admit Cards Table.
		var examsAdmitCardsTable = $('#wlsm-exams-admit-cards-table');
		wlsmInitializeTable(examsAdmitCardsTable, { action: 'wlsm-fetch-exams-admit-cards' });

		// Staff: Exams Results Table.
		var examsResultsTable = $('#wlsm-exams-results-table');
		wlsmInitializeTable(examsResultsTable, { action: 'wlsm-fetch-exams-results' });

		// Add more exam paper.
		var examPapersBox = $('.wlsm-exam-papers-box');
		var epSubjectName = examPapersBox.data('subject-name');
		var epSubjectNamePlaceholder = examPapersBox.data('subject-name-placeholder');
		var epRoomNumber = examPapersBox.data('room-number');
		var epRoomNumberPlaceholder = examPapersBox.data('room-number-placeholder');
		var epSubjectType = examPapersBox.data('subject-type');
		var epMaximumMarks = examPapersBox.data('maximum-marks');
		var epMaximumMarksPlaceholder = examPapersBox.data('maximum-marks-placeholder');
		var epPaperCode = examPapersBox.data('paper-code');
		var epPaperCodePlaceholder = examPapersBox.data('paper-code-placeholder');
		var epPaperDate = examPapersBox.data('paper-date');
		var epPaperDatePlaceholder = examPapersBox.data('paper-date-placeholder');
		var epStartTime = examPapersBox.data('start-time');
		var epStartTimePlaceholder = examPapersBox.data('start-time-placeholder');
		var epEndTime = examPapersBox.data('end-time');
		var epEndTimePlaceholder = examPapersBox.data('end-time-placeholder');
		var epSubjectTypes = examPapersBox.data('subject-types');

		examPapersBox.sortable({
			placeholder: '',
			revert: true
		});

		$(document).on('click', '.wlsm-add-exam-paper-btn', function() {
			var examPapersCount = $('.wlsm-exam-paper-box:last').data('exam-paper');
			if(examPapersCount === undefined) {
				examPapersCount = 0;
			}

			examPapersCount++;
			var id = examPapersCount;

			var subjectTypes = '<select name="subject_type[]" class="form-control selectpicker wlsm_subject_type_selectpicker" id="wlsm_subject_type_' + id + '">';
			$.each(epSubjectTypes, function(key, value) {
				subjectTypes += '<option value="' + key + '">' + value;
				subjectTypes += '</option>';
			});
			subjectTypes += '</select>';

			examPapersBox.append('' +
				'<div class="wlsm-exam-paper-box card col" data-exam-paper="' + id + '">' +
					'<button type="button" class="btn btn-sm btn-danger wlsm-remove-exam-paper-btn"><i class="fas fa-times"></i></button>' +

					'<div class="form-row">' +
						'<div class="form-group col-sm-6 col-md-4">' +
							'<label for="wlsm_subject_label_' + id + '" class="wlsm-font-bold">' + epSubjectName + ':' + '</label>' +
							'<input type="text" name="subject_label[]" class="form-control" id="wlsm_subject_label_' + id + '" placeholder="' + epSubjectNamePlaceholder + '" value="">' +
						'</div>' +
						'<div class="form-group col-sm-6 col-md-3">' +
							'<label for="wlsm_subject_type_' + id + '" class="wlsm-font-bold">' + epSubjectType + ':' + '</label>' + subjectTypes +
						'</div>' +
						'<div class="form-group col-sm-6 col-md-2">' +
							'<label for="wlsm_maximum_marks_' + id + '" class="wlsm-font-bold">' + epMaximumMarks + ':' + '</label>' +
							'<input type="number" step="1" min="1" name="maximum_marks[]" class="form-control" id="wlsm_maximum_marks_' + id + '" placeholder="' + epMaximumMarksPlaceholder + '" value="">' +
						'</div>' +
						'<div class="form-group col-sm-6 col-md-3">' +
							'<label for="wlsm_paper_code_' + id + '" class="wlsm-font-bold">' + epPaperCode + ':' + '</label>' +
							'<input type="text" name="paper_code[]" class="form-control" id="wlsm_paper_code_' + id + '" placeholder="' + epPaperCodePlaceholder + '" value="">' +
						'</div>' +
						'<div class="form-group col-sm-6 col-md-3">' +
							'<label for="wlsm_paper_date_' + id + '" class="wlsm-font-bold">' + epPaperDate + ':' + '</label>' +
							'<input type="text" name="paper_date[]" class="form-control wlsm_paper_date" id="wlsm_paper_date_' + id + '" placeholder="' + epPaperDatePlaceholder + '" value="">' +
						'</div>' +
						'<div class="form-group col-sm-6 col-md-3">' +
							'<label for="wlsm_start_time" class="wlsm-font-bold">' + epStartTime + ':' + '</label>' +
							'<input type="text" name="start_time[]" class="form-control wlsm_paper_time" id="wlsm_start_time" placeholder="' + epStartTimePlaceholder + '" value="">' +
						'</div>' +
						'<div class="form-group col-sm-6 col-md-3">' +
							'<label for="wlsm_end_time_' + id + '" class="wlsm-font-bold">' + epEndTime + ':' + '</label>' +
							'<input type="text" name="end_time[]" class="form-control wlsm_paper_time" id="wlsm_end_time_' + id + '" placeholder="' + epEndTimePlaceholder + '" value="">' +
						'</div>' +
						'<div class="form-group col-sm-6 col-md-3">' +
							'<label for="wlsm_room_number_' + id + '" class="wlsm-font-bold">' + epRoomNumber + ':' + '</label>' +
							'<input type="text" name="room_number[]" class="form-control" id="wlsm_room_number_' + id + '" placeholder="' + epRoomNumberPlaceholder + '" value="">' +
						'</div>' +
					'</div>' +
				'</div>'
			);

			// Subject types select picker.
			$('.wlsm_subject_type_selectpicker').selectpicker();

			// Exam paper date.
			$('.wlsm_paper_date').Zebra_DatePicker({
				format: wlsmdateformat,
				readonly_element: false,
				show_clear_date: true,
				disable_time_picker: true
			});

			// Exam paper time.
			$('.wlsm_paper_time').Zebra_DatePicker({
				format: 'h:i a',
				readonly_element: false,
				show_clear_date: true,
				disable_time_picker: false,
				view: 'time'
			});
		});

		// Remove exam paper.
		$(document).on('click', '.wlsm-remove-exam-paper-btn', function() {
			if(examPapersBox.children().size() > 1) {
				$(this).parent().fadeOut(300, function() {
					$(this).remove();
				});
			}
		});

		// Exam paper date.
		$('.wlsm_paper_date').Zebra_DatePicker({
			format: wlsmdateformat,
			readonly_element: false,
			show_clear_date: true,
			disable_time_picker: true
		});

		// Exam paper time.
		$('.wlsm_paper_time').Zebra_DatePicker({
			format: 'h:i a',
			readonly_element: false,
			show_clear_date: true,
			disable_time_picker: false,
			view: 'time'
		});

		// Add grade criteria.
		$(document).on('click', '.wlsm-grade-criteria-add', function() {
			$('.wlsm-grade-criteria tbody').append('' +
				'<tr>' +
					'<td><input type="number" step="1" min="0" name="grade_criteria[min][]"></td>' +
					'<td><input type="number" step="1" min="1" name="grade_criteria[max][]"></td>' +
					'<td><input type="text" name="grade_criteria[grade][]"></td>' +
					'<td><span class="wlsm-grade-criteria-remove text-danger dashicons dashicons-no"></span></td>' +
				'</tr>' +
			'');
		});

		// Remove grade criteria.
		$(document).on('click', '.wlsm-grade-criteria-remove', function() {
			$(this).parent().parent().remove();
		});

		// Add psych criteria.
		$(document).on('click', '.wlsm-psych-criteria-add', function() {
			$('.wlsm-psych-criteria tbody').append('' +
				'<tr>' +
				'<td><input type="text" name="psych[]" value="" placeholder="Example: Attitude"></td>'+
					'<td><span class="wlsm-psych-criteria-remove text-danger dashicons dashicons-no"></span></td>' +
				'</tr>' +
			'');
		});
		// Remove psych criteria.
		$(document).on('click', '.wlsm-psych-criteria-remove', function() {
			$(this).parent().parent().remove();
		});

		// Add psych scale.
		$(document).on('click', '.wlsm-psych-scale-add', function() {
			$('.wlsm-psych-scale tbody').append('' +
				'<tr>' +
					'<td><input type="number" name="scale[]" value="" placeholder=" Enter"></td>'+
					'<td><input type="text" name="def[]" value="" placeholder="Example : Good"></td>'+
					'<td><span class="wlsm-psych-scale-remove text-danger dashicons dashicons-no"></span></td>' +
				'</tr>' +
			'');
		});
		// Remove psych scale.
		$(document).on('click', '.wlsm-psych-scale-remove', function() {
			$(this).parent().parent().remove();
		});

		// Staff: Save report.
		var saveReportFormId = '#wlsm-save-report-form';
		var saveReportForm = $(saveReportFormId);
		var saveReportBtn = $('#wlsm-save-report-btn');
		saveReportForm.ajaxForm({
			beforeSubmit: function(arr, $form, options) {
				return wlsmBeforeSubmit(saveReportBtn);
			},
			success: function(response) {
				if(response.success) {
					wlsmShowSuccessAlert(response.data.message, saveReportFormId);
					toastr.success(response.data.message);
					if(response.data.hasOwnProperty('reset') && response.data.reset) {
						saveReportForm[0].reset();
					} else {
						$('.wlsm-section-heading-box').load(location.href + " " + '.wlsm-section-heading', function () {});
					}
				} else {
					wlsmDisplayFormErrors(response, saveReportFormId);
				}
			},
			error: function(response) {
				wlsmDisplayFormError(response, saveReportFormId, saveReportBtn);
			},
			complete: function(event, xhr, settings) {
				wlsmComplete(saveReportBtn);
			}
		});

		// Staff: Save exam.
		var saveExamFormId = '#wlsm-save-exam-form';
		var saveExamForm = $(saveExamFormId);
		var saveExamBtn = $('#wlsm-save-exam-btn');
		saveExamForm.ajaxForm({
			beforeSubmit: function(arr, $form, options) {
				return wlsmBeforeSubmit(saveExamBtn);
			},
			success: function(response) {
				if(response.success) {
					wlsmShowSuccessAlert(response.data.message, saveExamFormId);
					toastr.success(response.data.message);
					if(response.data.hasOwnProperty('reset') && response.data.reset) {
						saveExamForm[0].reset();
					} else {
						$('.wlsm-section-heading-box').load(location.href + " " + '.wlsm-section-heading', function () {});
					}
				} else {
					wlsmDisplayFormErrors(response, saveExamFormId);
				}
			},
			error: function(response) {
				wlsmDisplayFormError(response, saveExamFormId, saveExamBtn);
			},
			complete: function(event, xhr, settings) {
				wlsmComplete(saveExamBtn);
			}
		});

		// Staff: Save exam.
		var saveExamGroupFormId = '#wlsm-save-exam-group-form';
		var saveExamGroupForm = $(saveExamGroupFormId);
		var saveExamGroupBtn = $('#wlsm-save-exam-group-btn');
		saveExamGroupForm.ajaxForm({
			beforeSubmit: function(arr, $form, options) {
				return wlsmBeforeSubmit(saveExamGroupBtn);
			},
			success: function(response) {
				if(response.success) {
					wlsmShowSuccessAlert(response.data.message, saveExamGroupFormId);
					toastr.success(response.data.message);
					if(response.data.hasOwnProperty('reset') && response.data.reset) {
						saveExamGroupForm[0].reset();
					} else {
						$('.wlsm-section-heading-box').load(location.href + " " + '.wlsm-section-heading', function () {});
					}
				} else {
					wlsmDisplayFormErrors(response, saveExamGroupFormId);
				}
			},
			error: function(response) {
				wlsmDisplayFormError(response, saveExamGroupFormId, saveExamGroupBtn);
			},
			complete: function(event, xhr, settings) {
				wlsmComplete(saveExamGroupBtn);
			}
		});

		// Staff: Delete exam.
		$(document).on('click', '.wlsm-delete-exam', function(event) {
			var examId = $(this).data('exam');
			var nonce = $(this).data('nonce');
			var data = "exam_id=" + examId + "&delete-exam-" + examId + "=" + nonce + "&action=wlsm-delete-exam";
			var performActions = function() {
				examsTable.DataTable().ajax.reload(null, false);
			}
			wlsmAction(event, this, data, performActions);
		});

		// Staff: Delete academicReport.
		$(document).on('click', '.wlsm-delete-academic-report', function(event) {
			var academicReportId = $(this).data('academicReport');
			var nonce = $(this).data('nonce');
			var data = "academic_report_id=" + academicReportId + "&delete-academic_report-" + academicReportId + "=" + nonce + "&action=wlsm-delete-academic-report";
			var performActions = function() {
				academicReportsTable.DataTable().ajax.reload(null, false);
			}
			wlsmAction(event, this, data, performActions);
		});


		// Staff: Delete exam.
		$(document).on('click', '.wlsm-delete-exam-group', function(event) {
			var examId = $(this).data('exam');
			var nonce = $(this).data('nonce');
			var data = "exam_id=" + examId + "&delete-exam-group-" + examId + "=" + nonce + "&action=wlsm-delete-exam-group";
			var performActions = function() {
				examsTable.DataTable().ajax.reload(null, false);
			}
			wlsmAction(event, this, data, performActions);
		});

		// Staff: Get exam time table.
		$(document).on('click', '.wlsm-view-exam-time-table-btn', function(event) {
			var element = $(this);
			var examId = element.data('exam-time-table');
			var title = element.data('message-title');
			var nonce = element.data('nonce');

			var data = {};
			data['exam_id'] = examId;
			data['view-exam-time-table-' + examId] = nonce;
			data['action'] = 'wlsm-view-exam-time-table';

			$.dialog({
				title: title,
				content: function() {
					var self = this;
					return $.ajax({
						data: data,
						url: ajaxurl,
						type: 'POST',
						success: function(res) {
							self.setContent(res.data.html);
						}
					});
				},
				theme: 'bootstrap',
				useBootstrap: true,
				columnClass: 'large',
				containerFluid: true
			});
		});

		// Staff: Generate admit cards.
		$(document).on('click', '#wlsm-generate-admit-cards-btn', function(e) {
			var generateAdmitCardsFormId = '#wlsm-generate-admit-cards-form';
			var generateAdmitCardsForm = $(generateAdmitCardsFormId);
			var generateAdmitCardsBtn = $(this);

			e.preventDefault();
			$.confirm({
				title: generateAdmitCardsBtn.data('message-title'),
				content: generateAdmitCardsBtn.data('message-content'),
				type: 'green',
				useBootstrap: false,
				buttons: {
					confirm: {
						text: generateAdmitCardsBtn.data('submit'),
						btnClass: 'btn-success',
						action: function () {
							generateAdmitCardsForm.ajaxSubmit({
								beforeSubmit: function(arr, $form, options) {
									return wlsmBeforeSubmit(generateAdmitCardsBtn);
								},
								success: function(response) {
									if(response.success) {
										wlsmShowSuccessAlert(response.data.message, generateAdmitCardsFormId);
										toastr.success(response.data.message);
										if(response.data.hasOwnProperty('reset') && response.data.reset) {
											generateAdmitCardsForm[0].reset();
										} else {
											$('.wlsm-students-without-admit-cards-box').load(location.href + " " + '.wlsm-students-without-admit-cards', function () {});
										}
									} else {
										wlsmDisplayFormErrors(response, generateAdmitCardsFormId);
									}
								},
								error: function(response) {
									wlsmDisplayFormError(response, generateAdmitCardsFormId, generateAdmitCardsBtn);
								},
								complete: function(event, xhr, settings) {
									wlsmComplete(generateAdmitCardsBtn);
								}
							});
						}
					},
					cancel: {
						text: generateAdmitCardsBtn.data('cancel'),
						action: function () {
							return;
						}
					}
				}
			});
		});

		// Staff: Admit cards table.
		var examAdmitCardsTable = $('.wlsm-admit-cards-table');
		wlsmInitializeDataTable(examAdmitCardsTable, [5, 25, 50, 100, 200], 'wlsm-fetch-exam-admit-cards', '&exam_id=' + examAdmitCardsTable.data('exam'));

		// Staff: Delete admit card.
		$(document).on('click', '.wlsm-delete-exam-admit-card', function(event) {
			event.preventDefault();
			var admitCardId = $(this).data('exam-admit-card');
			var nonce = $(this).data('nonce');
			var data = "admit_card_id=" + admitCardId + "&delete-exam-admit-card-" + admitCardId + "=" + nonce + "&action=wlsm-delete-exam-admit-card";
			var performActions = function() {
				examAdmitCardsTable.DataTable().ajax.reload(null, false);
			}
			wlsmAction(event, this, data, performActions);
		});

		// Staff: Edit exam admit card.
		$(document).on('click', '.wlsm-edit-exam-admit-card', function(e) {
			e.preventDefault();

			var editAdmitCardBtn = $(this);
			var admitCardId = editAdmitCardBtn.data('exam-admit-card');
			var nonce = editAdmitCardBtn.data('nonce');
			var title = editAdmitCardBtn.data('message-title');

			var rollNumber = editAdmitCardBtn.data('roll-number');
			var rollNumberLabel = editAdmitCardBtn.data('roll-number-label');
			var rollNumberPlaceholder = editAdmitCardBtn.data('roll-number-placeholder');
			var rollNumberEmptyMessage = editAdmitCardBtn.data('roll-number-empty-message');

			var error = editAdmitCardBtn.data('error');
			var save = editAdmitCardBtn.data('save');
			var cancel = editAdmitCardBtn.data('cancel');

			if(!rollNumber) {
				rollNumber = '';
			}

			var data = {};

			data['admit_card_id'] = admitCardId;
			data['edit-exam-admit-card-' + admitCardId] = nonce;
			data['action'] = 'wlsm-save-exam-admit-card';

			var editAdmitCardConfirm = $.confirm({
				title: title,
				content: '' +
				'<div class="form-group">' +
				'<label>' + rollNumberLabel + '</label>' +
				'<input type="text" placeholder="' + rollNumberPlaceholder + '" class="wlsm-admit-card-roll-number-input form-control" value="' + rollNumber + '">' +
				'</div>',
				type: 'blue',
				useBootstrap: false,
				buttons: {
					formSubmit: {
						text: save,
						btnClass: 'btn-blue',
						action: function () {
							var rollNumber = this.$content.find('.wlsm-admit-card-roll-number-input').val();

							if(!rollNumber) {
								$.alert({title: error, content: rollNumberEmptyMessage, type: 'red'});
								return false;
							}

							data['roll_number'] = rollNumber;

							$.ajax({
								data: data,
								url: ajaxurl,
								type: 'POST',
								beforeSend: function() {
									return wlsmBeforeSubmit(editAdmitCardBtn);
								},
								success: function(response) {
									if(response.success) {
										examAdmitCardsTable.DataTable().ajax.reload(null, false);
										toastr.success(response.data.message);
										editAdmitCardConfirm.close();
									} else {
										$.alert({title: error, content: response.data, type: 'red'});
									}
								},
								error: function(response) {
									$.alert({title: error, content:response.data, type: 'red'});
								},
								complete: function(event, xhr, settings) {
									wlsmComplete(editAdmitCardBtn);
								}
							});

							return false;
						}
					},
					cancel: {
						text: cancel,
						action: function () {
							return;
						}
					}
				}
			});
		});

		// Staff: Print exam admit card.
		$(document).on('click', '.wlsm-print-exam-admit-card', function(event) {
			var element = $(this);
			var examAdmitCardId = element.data('exam-admit-card');
			var title = element.data('message-title');
			var nonce = element.data('nonce');

			var data = {};
			data['admit_card_id'] = examAdmitCardId;
			data['print-exam-admit-card-' + examAdmitCardId] = nonce;
			data['action'] = 'wlsm-print-exam-admit-card';

			$.dialog({
				title: title,
				content: function() {
					var self = this;
					return $.ajax({
						data: data,
						url: ajaxurl,
						type: 'POST',
						success: function(res) {
							self.setContent(res.data.html);
						}
					});
				},
				theme: 'bootstrap',
				useBootstrap: true,
				columnClass: 'large',
				containerFluid: true
			});
		});

		// Staff: Exam results table.
		var examResultsTable = $('.wlsm-exam-results-table');
		wlsmInitializeDataTable(
			examResultsTable,
			[5, 25, 50, 100, 200],
			'wlsm-fetch-exam-results',
			'&exam_id=' + examResultsTable.data('exam'),
			[
				'pageLength',
				{
					'extend': 'excel',
					'exportOptions': {
						'columns': [0, 1, 2, 3, 4, 5, 6],
						'modifier': {
							'selected': null
						}
					}
				},
				{
					'extend': 'csv',
					'exportOptions': {
						'columns': [0, 1, 2, 3, 4, 5, 6],
						'modifier': {
							'selected': null
						}
					}
				}
			]
		);

		// Staff: Save exam results.
		var saveExamResultsFormId = '#wlsm-save-exam-results-form';
		var saveExamResultsForm = $(saveExamResultsFormId);
		var saveExamResultsBtn = $('#wlsm-save-exam-results-btn');
		saveExamResultsForm.ajaxForm({
			beforeSubmit: function(arr, $form, options) {
				return wlsmBeforeSubmit(saveExamResultsBtn);
			},
			success: function(response) {
				if(response.success) {
					wlsmShowSuccessAlert(response.data.message, saveExamResultsFormId);
					toastr.success(response.data.message);
					if(response.data.hasOwnProperty('reload') && response.data.reload) {
						window.location.reload();
					}
				} else {
					wlsmDisplayFormErrors(response, saveExamResultsFormId);
				}
			},
			error: function(response) {
				wlsmDisplayFormError(response, saveExamResultsFormId, saveExamResultsBtn);
			},
			complete: function(event, xhr, settings) {
				wlsmComplete(saveExamResultsBtn);
			}
		});

		// Staff: Exam results sample CSV export.
		$(document).on('click', '#wlsm-exam-results-csv-export-btn', function(e) {
			var nonce = $(this).data('nonce');
			var formId = 'wlsm-exam-results-csv-export-form';
			var examId = $('#wlsm_exam').val();
			var form = '' +
			'<form action="' + ajaxurl + '" method="post" id="' + formId + '">' +
				'<input type="hidden" name="nonce" value="' + nonce + '">' +
				'<input type="hidden" name="action" value="wlsm-exam-results-csv-export">' +
				'<input type="hidden" name="exam_id" value="' + examId + '">' +
			'</form>' +
			'';

			$('#' + formId).remove();
			$(document.body).append(form);
			$('#' + formId).submit();
		});

		// Staff: Bulk import exam results.
		var bulkImportExamResultsFormId = '#wlsm-bulk-import-exam-results-form';
		var bulkImportExamResultsForm = $(bulkImportExamResultsFormId);
		var bulkImportExamResultsBtn = $('#wlsm-bulk-import-exam-results-btn');
		$(document).on('click', '#wlsm-bulk-import-exam-results-btn', function(e) {
			var bulkImportExamResultsBtn = $(this);

			e.preventDefault();
			$.confirm({
				title: bulkImportExamResultsBtn.data('message-title'),
				content: bulkImportExamResultsBtn.data('message-content'),
				type: 'green',
				useBootstrap: false,
				buttons: {
					confirm: {
						text: bulkImportExamResultsBtn.data('submit'),
						btnClass: 'btn-success',
						action: function () {
							bulkImportExamResultsForm.ajaxSubmit({
								beforeSubmit: function(arr, $form, options) {
									return wlsmBeforeSubmit(bulkImportExamResultsBtn);
								},
								success: function(response) {
									if(response.success) {
										wlsmShowSuccessAlert(response.data.message, bulkImportExamResultsFormId);
										toastr.success(response.data.message);
									} else {
										wlsmDisplayFormErrors(response, bulkImportExamResultsFormId);
									}
								},
								error: function(response) {
									wlsmDisplayFormError(response, bulkImportExamResultsFormId, bulkImportExamResultsBtn);
								},
								complete: function(event, xhr, settings) {
									wlsmComplete(bulkImportExamResultsBtn);
								}
							});
						}
					},
					cancel: {
						text: bulkImportExamResultsBtn.data('cancel'),
						action: function () {
							return;
						}
					}
				}
			});
		});

		// Staff: Delete exam results.
		$(document).on('click', '.wlsm-delete-exam-results', function(event) {
			event.preventDefault();
			var admitCardId = $(this).data('exam-admit-card');
			var nonce = $(this).data('nonce');
			var data = "admit_card_id=" + admitCardId + "&delete-exam-results-" + admitCardId + "=" + nonce + "&action=wlsm-delete-exam-results";
			var performActions = function() {
				examResultsTable.DataTable().ajax.reload(null, false);
			}
			wlsmAction(event, this, data, performActions);
		});

		// Staff: Print exam results.
		$(document).on('click', '.wlsm-print-exam-results', function(event) {
			var element = $(this);
			var admitCardId = element.data('exam-results');
			var title = element.data('message-title');
			var nonce = element.data('nonce');

			var data = {};
			data['admit_card_id'] = admitCardId;
			data['print-exam-results-' + admitCardId] = nonce;
			data['action'] = 'wlsm-print-exam-results';

			$.dialog({
				title: title,
				content: function() {
					var self = this;
					return $.ajax({
						data: data,
						url: ajaxurl,
						type: 'POST',
						success: function(res) {
							self.setContent(res.data.html);
						}
					});
				},
				theme: 'bootstrap',
				useBootstrap: false,
				boxWidth: '900px'
			});
		});

		// Staff: Get results assessment.
		var resultsAssessmentFormId = '#wlsm-get-results-assessment-form';
		var resultsAssessmentForm = $(resultsAssessmentFormId);
		var resultsAssessmentBtn = $('#wlsm-get-results-assessment-btn');
		$(document).on('click', '#wlsm-get-results-assessment-btn', function(e) {
			var studentsResultsAssessment = $('.wlsm-students-results-assessment');

			var classId = $('#wlsm_class').val();
			var sectionId = $('#wlsm_section').val();
			var nonce = $(this).data('nonce');

			var data = {};
			data['class_id'] = classId;
			data['section_id'] = sectionId;
			data['nonce'] = nonce;
			data['action'] = 'wlsm-get-results-assessment';

			if(nonce) {
				$.ajax({
					data: data,
					url: ajaxurl,
					type: 'POST',
					beforeSend: function() {
						return wlsmBeforeSubmit(resultsAssessmentBtn);
					},
					success: function(response) {
						if(response.success) {
							studentsResultsAssessment.html(response.data.html);
						} else {
							wlsmDisplayFormErrors(response, resultsAssessmentFormId);
						}
					},
					error: function(response) {
						wlsmDisplayFormError(response, resultsAssessmentFormId, resultsAssessmentBtn);
					},
					complete: function(event, xhr, settings) {
						wlsmComplete(resultsAssessmentBtn);
					},
				});
			} else {
				studentsResultsAssessment.html('');
			}
		});

		// Staff: Get student result assessment.
		$(document).on('click', '.wlsm-get-result-assessment', function(event) {
			var element = $(this);
			var studentId = element.data('student');
			var title = element.data('message-title');
			var nonce = element.data('nonce');

			var data = {};
			data['student_id'] = studentId;
			data['get-result-assessment-' + studentId] = nonce;
			data['action'] = 'wlsm-get-result-assessment';

			$.dialog({
				title: title,
				content: function() {
					var self = this;
					return $.ajax({
						data: data,
						url: ajaxurl,
						type: 'POST',
						success: function(res) {
							self.setContent(res.data.html);
						}
					});
				},
				theme: 'bootstrap',
				columnClass: 'large',
				containerFluid: true,
				backgroundDismiss: true
			});
		});

		// Staff: Get student result subject-wise.
		$(document).on('click', '.wlsm-get-result-subject-wise', function(event) {
			var element = $(this);
			var studentId = element.data('student');
			var title = element.data('message-title');
			var nonce = element.data('nonce');

			var data = {};
			data['student_id'] = studentId;
			data['get-result-subject-wise-' + studentId] = nonce;
			data['action'] = 'wlsm-get-result-subject-wise';

			$.dialog({
				title: title,
				content: function() {
					var self = this;
					return $.ajax({
						data: data,
						url: ajaxurl,
						type: 'POST',
						success: function(res) {
							self.setContent(res.data.html);
						}
					});
				},
				theme: 'bootstrap',
				columnClass: 'large',
				containerFluid: true,
				backgroundDismiss: true
			});
		});

		$(document).on('click', '.wlsm-get-academic-report', function(event) {
			var element = $(this);
			var studentId = element.data('student');
			var reportId = element.data('report');
			var title = element.data('message-title');
			var nonce = element.data('nonce');

			var data = {};
			data['student_id'] = studentId;
			data['report_id'] = reportId;
			data['get-academic-report-' + studentId] = nonce;
			data['action'] = 'wlsm-get-academic-report';

			$.dialog({
				title: title,
				content: function() {
					var self = this;
					return $.ajax({
						data: data,
						url: ajaxurl,
						type: 'POST',
						success: function(res) {
							self.setContent(res.data.html);
						}
					});
				},
				theme: 'bootstrap',
				columnClass: 'large',
				containerFluid: true,
				backgroundDismiss: true
			});
		});

		// Staff: Get student result bulk.
		$(document).on('click', '.wlsm-get-result-bulk', function(event) {
			var element = $(this);
			var title = element.data('message-title');
			var classId = element.data('class-id');
			var sectionId = element.data('section-id');
			var nonce = element.data('nonce');

			var data = {};
			data['class-id'] = classId;
			data['section-id'] = sectionId;
			data['get-result-subject-wise-bulk'] = nonce;
			data['action'] = 'wlsm-get-result-bulk';

			$.dialog({
				title: title,
				content: function() {
					var self = this;
					return $.ajax({
						data: data,
						url: ajaxurl,
						type: 'POST',
						success: function(res) {
							self.setContent(res.data.html);
						}
					});
				},
				theme: 'bootstrap',
				columnClass: 'large',
				containerFluid: true,
				backgroundDismiss: true
			});
		});

		$('.wlsm_at').Zebra_DatePicker({
			format: wlsmatformat,
			default_position: 'below',
			readonly_element: false,
			show_clear_date: true,
			disable_time_picker: false
		});

		// Staff: Meetings Table.
		var meetingsTable = $('#wlsm-meetings-table');
		wlsmInitializeTable(meetingsTable, { action: 'wlsm-fetch-meetings' });

		// Staff: Ratting Table.
		var rattingTable = $('#wlsm-ratting-table');
		wlsmInitializeTable(rattingTable, { action: 'wlsm-fetch-ratting' });

		// Staff: Save meeting.
		var saveMeetingFormId = '#wlsm-save-meeting-form';
		var saveMeetingForm = $(saveMeetingFormId);
		var saveMeetingBtn = $('#wlsm-save-meeting-btn');
		saveMeetingForm.ajaxForm({
			beforeSubmit: function(arr, $form, options) {
				return wlsmBeforeSubmit(saveMeetingBtn);
			},
			success: function(response) {
				if(response.success) {
					wlsmShowSuccessAlert(response.data.message, saveMeetingFormId);
					toastr.success(response.data.message);
					if(response.data.hasOwnProperty('reset') && response.data.reset) {
						saveMeetingForm[0].reset();
						var selectPicker = $('.selectpicker');
						selectPicker.selectpicker('refresh');
					} else {
						$('.wlsm-section-heading-box').load(location.href + " " + '.wlsm-section-heading', function () {});
					}
				} else {
					wlsmDisplayFormErrors(response, saveMeetingFormId);
				}
			},
			error: function(response) {
				wlsmDisplayFormError(response, saveMeetingFormId, saveMeetingBtn);
			},
			complete: function(event, xhr, settings) {
				wlsmComplete(saveMeetingBtn);
			}
		});

		// Staff: Delete meeting.
		$(document).on('click', '.wlsm-delete-meeting', function(event) {
			var meetingId = $(this).data('meeting');
			var nonce = $(this).data('nonce');
			var data = "meeting_id=" + meetingId + "&delete-meeting-" + meetingId + "=" + nonce + "&action=wlsm-delete-meeting";
			var performActions = function() {
				meetingsTable.DataTable().ajax.reload(null, false);
			}
			wlsmAction(event, this, data, performActions);
		});

		// Staff: BigBlueButton Start Meeting.
		$(document).on('click', '.wlsm-bbb-start-meeting', function(event) {
			event.preventDefault();
			console.log('BigBlueButton start meeting clicked');
			var $this = $(this);
			var originalText = $this.html();

			$this.html('<i class="fas fa-spinner fa-spin"></i>').prop('disabled', true);

			var data = {
				action: 'wlsm-bbb-start-meeting',
				meeting_id: $this.data('meeting-id'),
				moderator_code: $this.data('moderator'),
				password: $this.data('password'),
				recordable: $this.data('recordable'),
				nonce: $this.data('nonce')
			};

			$.post(ajaxurl, data, function(response) {
				if (response.success) {
					window.open(response.data.url, '_blank');
				} else {
					toastr.error(response.data || 'Failed to generate meeting URL');
				}
			}).fail(function() {
				toastr.error('Network error occurred');
			}).always(function() {
				$this.html(originalText).prop('disabled', false);
			});
		});

		// Staff: BigBlueButton Join Meeting.
		$(document).on('click', '.wlsm-bbb-join-meeting', function(event) {
			event.preventDefault();
			var $this = $(this);
			var originalText = $this.html();

			$this.html('<i class="fas fa-spinner fa-spin"></i>').prop('disabled', true);

			var data = {
				action: 'wlsm-bbb-join-meeting',
				meeting_id: $this.data('meeting-id'),
				moderator_code: $this.data('moderator'),
				password: $this.data('password'),
				recordable: $this.data('recordable'),
				nonce: $this.data('nonce')
			};

			$.post(ajaxurl, data, function(response) {
				if (response.success) {
					window.open(response.data.url, '_blank');
				} else {
					toastr.error(response.data || 'Failed to generate meeting URL');
				}
			}).fail(function() {
				toastr.error('Network error occurred');
			}).always(function() {
				$this.html(originalText).prop('disabled', false);
			});
		});

		// Staff: Staff Meetings Table.
		var staffMeetingsTable = $('#wlsm-staff-meetings-table');
		wlsmInitializeTable(staffMeetingsTable, { action: 'wlsm-fetch-staff-meetings' });

		// Staff: Study Materials Table.
		var studyMaterialsTable = $('#wlsm-study-materials-table');
		wlsmInitializeTable(studyMaterialsTable, { action: 'wlsm-fetch-study-materials' });

		// Staff: Save study material.
		var saveStudyMaterialFormId = '#wlsm-save-study-material-form';
		var saveStudyMaterialForm = $(saveStudyMaterialFormId);
		var saveStudyMaterialBtn = $('#wlsm-save-study-material-btn');
		saveStudyMaterialForm.ajaxForm({
			beforeSubmit: function(arr, $form, options) {
				return wlsmBeforeSubmit(saveStudyMaterialBtn);
			},
			success: function(response) {
				if(response.success) {
					wlsmShowSuccessAlert(response.data.message, saveStudyMaterialFormId);
					toastr.success(response.data.message);
					if(response.data.hasOwnProperty('reset') && response.data.reset) {
						saveStudyMaterialForm[0].reset();
						var selectPicker = $('.selectpicker');
						selectPicker.selectpicker('refresh');
					} else {
						$('.wlsm-attachment-box').load(location.href + " " + '.wlsm-attachment-section', function () {});
						$('.wlsm-section-heading-box').load(location.href + " " + '.wlsm-section-heading', function () {});
					}
				} else {
					wlsmDisplayFormErrors(response, saveStudyMaterialFormId);
				}
			},
			error: function(response) {
				wlsmDisplayFormError(response, saveStudyMaterialFormId, saveStudyMaterialBtn);
			},
			complete: function(event, xhr, settings) {
				wlsmComplete(saveStudyMaterialBtn);
			}
		});

		$(document).on('click', '.wlsm-remove-study-material-attachment', function(e) {
			$(this).parent().fadeOut(250, function() {
				$(this).remove();
			});
		});

		// Staff: Delete study material.
		$(document).on('click', '.wlsm-delete-study-material', function(event) {
			var studyMaterialId = $(this).data('study-material');
			var nonce = $(this).data('nonce');
			var data = "study_material_id=" + studyMaterialId + "&delete-study-material-" + studyMaterialId + "=" + nonce + "&action=wlsm-delete-study-material";
			var performActions = function() {
				studyMaterialsTable.DataTable().ajax.reload(null, false);
			}
			wlsmAction(event, this, data, performActions);
		});

		// Staff: Homework Table.
		var homeworksTable = $('#wlsm-homeworks-table');
		wlsmInitializeTable(homeworksTable, { action: 'wlsm-fetch-homeworks' });

		// Staff: Homework Submission Table.
		var homeworksTable = $('#wlsm-homeworks-submission-table');
		var id = $('#homework_id').val();
		wlsmInitializeTable(homeworksTable, { action: 'wlsm-fetch-student-homeworks', id });

		// Staff: Save homework.
		var saveHomeworkFormId = '#wlsm-save-homework-form';
		var saveHomeworkForm = $(saveHomeworkFormId);
		var saveHomeworkBtn = $('#wlsm-save-homework-btn');
		saveHomeworkForm.ajaxForm({
			beforeSubmit: function(arr, $form, options) {
				return wlsmBeforeSubmit(saveHomeworkBtn);
			},
			success: function(response) {
				if(response.success) {
					wlsmShowSuccessAlert(response.data.message, saveHomeworkFormId);
					toastr.success(response.data.message);
					if(response.data.hasOwnProperty('reset') && response.data.reset) {
						saveHomeworkForm[0].reset();
						var selectPicker = $('.selectpicker');
						selectPicker.selectpicker('refresh');
					} else {
						$('.wlsm-section-heading-box').load(location.href + " " + '.wlsm-section-heading', function () {});
					}
				} else {
					wlsmDisplayFormErrors(response, saveHomeworkFormId);
				}
			},
			error: function(response) {
				wlsmDisplayFormError(response, saveHomeworkFormId, saveHomeworkBtn);
			},
			complete: function(event, xhr, settings) {
				wlsmComplete(saveHomeworkBtn);
			}
		});

		// Homework date.
		$('#wlsm_homework_date').Zebra_DatePicker({
			format: wlsmdateformat,
			readonly_element: false,
			show_clear_date: true,
			disable_time_picker: true
		});

		// Homework due date.
		$('#wlsm_homework_due_date').Zebra_DatePicker({
			format: wlsmdateformat,
			readonly_element: false,
			show_clear_date: true,
			disable_time_picker: true
		});

		// Staff: Delete homework.
		$(document).on('click', '.wlsm-delete-homework', function(event) {
			var homeworkId = $(this).data('homework');
			var nonce = $(this).data('nonce');
			var data = "homework_id=" + homeworkId + "&delete-homework-" + homeworkId + "=" + nonce + "&action=wlsm-delete-homework";
			var performActions = function() {
				homeworksTable.DataTable().ajax.reload(null, false);
			}
			wlsmAction(event, this, data, performActions);
		});


		// Classes: Zoom or big blue button.
		var ClassTime = $('#class_time');
		var ClassModerator = $('#class_moderator');
		var ClassViewer = $('#class_viewer');
		var ClassApprovalType = $('#class_approval_type');
		var ClassRecurrenceType = $('#recurrence_type');
		var ClassZoomOptional = $('#zoom_optional');
		var ClassbbbOptional = $('#bbb_optional');
		var StartDate = $('#start_date');

		// Initial hide state - will be corrected by ready function
		ClassModerator.hide();
		ClassViewer.hide();
		ClassbbbOptional.hide();

		// Function to toggle class type sections
		function toggleClassTypeSections(classType) {
			if('zoom_class' === classType) {
				ClassTime.fadeIn();
				ClassApprovalType.fadeIn();
				ClassRecurrenceType.fadeIn();
				ClassZoomOptional.fadeIn();
				ClassbbbOptional.hide();
				ClassModerator.hide();
				ClassViewer.hide();
			} else {
				ClassTime.hide();
				ClassApprovalType.hide();
				ClassRecurrenceType.hide();
				ClassZoomOptional.hide();
				ClassbbbOptional.fadeIn();
				ClassModerator.fadeIn();
				ClassViewer.fadeIn();
				StartDate.fadeIn();
			}
		}

		$(document).on('change', 'input[name="class_type"]', function(event) {
			var classType = this.value;
			toggleClassTypeSections(classType);
		});

		// Trigger on page load to set initial state when editing
		$(document).ready(function() {
			var checkedClassType = $('input[name="class_type"]:checked').val();
			if (checkedClassType) {
				toggleClassTypeSections(checkedClassType);
			}
		});

		// Staff: Invoices Table.
		function wlsmInitializeInvoicesTable() {
			var $invTable = $('#wlsm-staff-invoices-table');
			var actionColIndex = $invTable.find('thead th').length ? ($invTable.find('thead th').length - 1) : 11;
			var disableOrderCols = [actionColIndex];
			// Collect payment page: first column is bulk checkbox (not in standard Fee Invoices table).
			if ($invTable.find('thead th').first().find('input#wlsm-select-all, input[name="select_all"]').length) {
				disableOrderCols.unshift(0);
			}
			var columnDefs = [
				{ targets: disableOrderCols, orderable: false }
			];
			// Collect payment: hide Father's Name, Due, Status, Phone, Enrollment Number by default (colvis can show).
			if ($invTable.data('wlsm-invoices-layout') === 'collect') {
				columnDefs.push({ targets: [2, 8, 9, 12, 15], visible: false });
			}
			var invoiceAjaxData = function(d) {
				var formData = $('#wlsm-get-invoices-form').serializeObject();
				formData.from_table = true;
				// DataTables params (draw, columns, order, search…) must win over any name collision.
				return $.extend({}, formData, d);
			};
			wlsmInitializeTable($invTable, invoiceAjaxData, true, [], { columnDefs: columnDefs });
		}
		wlsmInitializeInvoicesTable();

		$(document).on('click', '#wlsm-get-invoices-btn', function(event) {
			event.preventDefault();
			var getInvoicesFormId = '#wlsm-get-invoices-form';
			var getInvoicesForm = $(getInvoicesFormId);
			var getInvoicesBtn = $('#wlsm-get-invoices-btn');
			getInvoicesForm.ajaxSubmit({
				beforeSubmit: function(arr, $form, options) {
					return wlsmBeforeSubmit(getInvoicesBtn);
				},
				success: function(response) {
					if(response.success) {
						$('#wlsm-staff-invoices-table').DataTable().clear().destroy();
						wlsmInitializeInvoicesTable();
					} else {
						wlsmDisplayFormErrors(response, getInvoicesFormId);
					}
				},
				error: function(response) {
					wlsmDisplayFormError(response, getInvoicesFormId, getInvoicesBtn);
				},
				complete: function(event, xhr, settings) {
					wlsmComplete(getInvoicesBtn);
				}
			});
		});

		function wlsmParseMoneyValue(value) {
			if (value === null || value === undefined) {
				return 0;
			}
			var cleaned = String(value).replace(/<[^>]*>/g, '').replace(/[^0-9.\-]/g, '');
			var parsed = parseFloat(cleaned);
			return isNaN(parsed) ? 0 : parsed;
		}

		function wlsmUpdateInvoicesReportBottomTotals() {
			var table = $('#wlsm-staff-invoices-report-table').DataTable();
			if (!table) {
				return;
			}
			var rowsData = table.rows({ search: 'applied' }).data();
			var totalPending = 0;
			var totalPaid = 0;
			var totalPartiallyPaid = 0;

			for (var i = 0; i < rowsData.length; i++) {
				var row = rowsData[i];
				var rowPayable = wlsmParseMoneyValue(row[6]);
				var rowPaid = wlsmParseMoneyValue(row[7]);
				var rowDue = Math.max(0, rowPayable - rowPaid);
				totalPending += rowDue;
				totalPaid += rowPaid;
				if (rowPaid > 0 && rowDue > 0) {
					totalPartiallyPaid += rowPaid;
				}
			}

			$('#wlsm-report-total-pending').text(totalPending.toFixed(2));
			$('#wlsm-report-total-paid').text(totalPaid.toFixed(2));
			$('#wlsm-report-total-partially-paid').text(totalPartiallyPaid.toFixed(2));
		}

		$(document).on('click', '#wlsm-get-invoices-report-btn', function(event) {
			event.preventDefault();
			var getInvoicesFormId = '#wlsm-get-invoices-report-form';
			var getInvoicesForm = $(getInvoicesFormId);
			var getInvoicesBtn = $('#wlsm-get-invoices-report-btn');
			getInvoicesForm.ajaxSubmit({
				beforeSubmit: function(arr, $form, options) {
					return wlsmBeforeSubmit(getInvoicesBtn);
				},
				success: function(response) {
					if(response.success) {
						if ($.fn.DataTable.isDataTable('#wlsm-staff-invoices-report-table')) {
							$('#wlsm-staff-invoices-report-table').DataTable().clear().destroy();
						}
						if ($.fn.DataTable.isDataTable('#wlsm-staff-invoices-report-consolidated-table')) {
							$('#wlsm-staff-invoices-report-consolidated-table').DataTable().clear().destroy();
						}
						wlsmInitializeInvoicesReportTable();
					} else {
						wlsmDisplayFormErrors(response, getInvoicesFormId);
					}
				},
				error: function(response) {
					wlsmDisplayFormError(response, getInvoicesFormId, getInvoicesBtn);
				},
				complete: function(event, xhr, settings) {
					wlsmComplete(getInvoicesBtn);
				}
			});
		});

		$(document).on('click', '#wlsm-print-full-invoices-report-btn', function(event) {
			event.preventDefault();

			var classId = $('#wlsm_class').val() || '0';
			var sectionId = $('#wlsm_section').val() || '';
			var status = $('#wlsm_status').val() || '';
			var paymentMethod = $('#wlsm_payment_method').val() || '';
			var term = $('#wlsm_report_term').val() || '';
			var printUrl = ajaxurl.replace('admin-ajax.php', 'admin.php') +
				'?page=sm-staff-invoices-report-print' +
				'&action=print_full' +
				'&class_id=' + encodeURIComponent(classId) +
				'&section_id=' + encodeURIComponent(sectionId) +
				'&status=' + encodeURIComponent(status) +
				'&payment_method=' + encodeURIComponent(paymentMethod) +
				'&term=' + encodeURIComponent(term);

			window.open(printUrl, '_blank');
		});

				// Add event listener for payment method cards
		$(document).on('click', '.wlsm-stats-block', function() {
			var paymentMethod = $(this).data('payment-method');
			var paymentName = $(this).data('payment-name');

			// Set the payment method in the filter dropdown if it exists
			if ($('#wlsm_payment_method').length) {
				$('#wlsm_payment_method').val(paymentMethod).trigger('change');
			}

			// If we're on the invoices report page
			if ($('#wlsm-staff-invoices-report-table').length) {
				// Set the payment method in the form
				$('select[name="payment_method"]').val(paymentMethod);
				$('select[name="payment_method"]').selectpicker('refresh');

				// Trigger the search button
				$('#wlsm-get-invoices-report-btn').click();

				// Show notification to user
				toastr.info('Showing invoices paid with ' + paymentName);
			}
			// If we're on the invoices page
			else if ($('#wlsm-staff-invoices-table').length) {
				// Set the payment method in the form
				$('select[name="payment_method"]').val(paymentMethod);
				$('select[name="payment_method"]').selectpicker('refresh');

				// Trigger the search button
				$('#wlsm-get-invoices-btn').click();

				// Show notification to user
				toastr.info('Showing invoices paid with ' + paymentName);
			}
			// If neither table exists, redirect to the invoices report page with the payment method
			else {
				var invoicesReportUrl = wlsmAdminUrl + '?page=sm-staff-accounting-invoices&action=payment-history';
				if (invoicesReportUrl.indexOf('?') !== -1) {
					invoicesReportUrl += '&payment_method=' + encodeURIComponent(paymentMethod);
				} else {
					invoicesReportUrl += '?payment_method=' + encodeURIComponent(paymentMethod);
				}
				window.location.href = invoicesReportUrl;
			}
		});

		// invoice report - modify to handle pre-selected payment method from URL
		function wlsmInitializeInvoicesReportTable() {
			var mode = $('input[name="report_view_mode"]:checked').val() || 'standard';
			$('#wlsm_report_table_mode').val(mode);

			if (mode === 'consolidated') {
				$('#wlsm-invoices-report-standard-wrap').hide();
				$('#wlsm-invoices-report-consolidated-wrap').show();
			} else {
				$('#wlsm-invoices-report-standard-wrap').show();
				$('#wlsm-invoices-report-consolidated-wrap').hide();
			}

			var data = $('#wlsm-get-invoices-report-form').serializeObject();
			data['from_table'] = true;
			data['report_table_mode'] = mode;

			var $reportTable = (mode === 'consolidated')
				? $('#wlsm-staff-invoices-report-consolidated-table')
				: $('#wlsm-staff-invoices-report-table');

			var tableOptions = {
				responsive: false,
				scrollX: true,
				scrollCollapse: true,
				autoWidth: true,
				stateSave: false,
				pageLength: -1,
				lengthMenu: [[25, 50, 100, 200, -1], [25, 50, 100, 200, 'All']],
				columnDefs: [
					{ targets: 0, orderable: false, responsivePriority: 1 }
				],
				drawCallback: function() {
					if (mode !== 'consolidated') {
						wlsmUpdateInvoicesReportBottomTotals();
					}
				}
			};

			if (mode !== 'consolidated') {
				tableOptions.columnDefs.push(
					{ targets: [6, 7, 8], className: 'text-nowrap', responsivePriority: 1 },
					{ targets: 8, visible: true }
				);
				tableOptions.initComplete = function() {
					this.api().column(8).visible(true);
				};
			} else {
				tableOptions.columnDefs.push(
					{ targets: [5, 6, 7, 8, 9], className: 'text-nowrap' },
					{ targets: 10, orderable: false }
				);
			}

			wlsmInitializeTable($reportTable, data, true, [0], tableOptions);
		}
		wlsmInitializeInvoicesReportTable();

		var urlParams = new URLSearchParams(window.location.search);
		if (urlParams.has('payment_method') && $('#wlsm-staff-invoices-report-table').length) {
			var paymentMethod = urlParams.get('payment_method');
			$('select[name="payment_method"]').val(paymentMethod);
			$('select[name="payment_method"]').selectpicker('refresh');
			setTimeout(function() {
				$('#wlsm-get-invoices-report-btn').click();
			}, 500);
		}

		$(document).on('change', 'input[name="report_view_mode"]', function() {
			if ($.fn.DataTable.isDataTable('#wlsm-staff-invoices-report-table')) {
				$('#wlsm-staff-invoices-report-table').DataTable().clear().destroy();
			}
			if ($.fn.DataTable.isDataTable('#wlsm-staff-invoices-report-consolidated-table')) {
				$('#wlsm-staff-invoices-report-consolidated-table').DataTable().clear().destroy();
			}
		});

		$(document).on('click', '#wlsm-invoices-view-tabs .nav-link', function(event) {
			event.preventDefault();
			var target = $(this).data('target');
			$('#wlsm-invoices-view-tabs .nav-link').removeClass('active');
			$(this).addClass('active');
			$('#wlsm-invoices-standard-pane, #wlsm-invoices-consolidated-pane').hide();
			$(target).show();
		});

		// Staff: Payments Table.
		function wlsmInitializePaymentsTable() {
			var data = $('#wlsm-fetch-payments-form').serializeObject();
			data['from_table'] = true;
			wlsmInitializeTable($('#wlsm-payments-table'), data, true);

		}
		wlsmInitializePaymentsTable();

		$(document).on('click', '#wlsm-fetch-payments-btn', function(event) {
			event.preventDefault();
			var getPaymentsFormId = '#wlsm-fetch-payments-form';

			var getPaymentsForm = $(getPaymentsFormId);
			var getPaymentsBtn = $('#wlsm-fetch-payments-btn');
			getPaymentsForm.ajaxSubmit({
				beforeSubmit: function(arr, $form, options) {
					return wlsmBeforeSubmit(getPaymentsBtn);
				},
				success: function(response) {

					if(response) {
						$('#wlsm-payments-table').DataTable().clear().destroy();
						wlsmInitializePaymentsTable();

						var res = JSON.parse(response);
						$('#wlsm_history_total').val(res.total)
					} else {
						wlsmDisplayFormErrors(response, getPaymentsFormId);
					}
				},
				error: function(response) {
					wlsmDisplayFormError(response, getPaymentsFormId, getPaymentsBtn);
				},
				complete: function(event, xhr, settings) {
					wlsmComplete(getPaymentsBtn);
				}
			});
		});

		// Staff: Donation Table.
		function wlsmInitializeIncomeTable() {
			var data = $('#wlsm-fetch-income-form').serializeObject();
			data['from_table'] = true;
			wlsmInitializeTable($('#wlsm-income-table'), data, true);

		}
		wlsmInitializeIncomeTable();

		$(document).on('click', '#wlsm-fetch-income-btn', function(event) {
			event.preventDefault();
			var getIncomeFormId = '#wlsm-fetch-income-form';

			var getIncomeForm = $(getIncomeFormId);
			var getIncomeBtn = $('#wlsm-fetch-income-btn');
			getIncomeForm.ajaxSubmit({
				beforeSubmit: function(arr, $form, options) {
					return wlsmBeforeSubmit(getIncomeBtn);
				},
				success: function(response) {

					if(response) {
						$('#wlsm-income-table').DataTable().clear().destroy();
						wlsmInitializeIncomeTable();
					} else {
						wlsmDisplayFormErrors(response, getIncomeFormId);
					}
				},
				error: function(response) {
					wlsmDisplayFormError(response, getIncomeFormId, getIncomeBtn);
				},
				complete: function(event, xhr, settings) {
					wlsmComplete(getIncomeBtn);
				}
			});
		});

		// Staff: Expense Table.
		function wlsmInitializeExpenseTable() {
			var data = $('#wlsm-fetch-expenses-form').serializeObject();
			data['from_table'] = true;
			wlsmInitializeTable($('#wlsm-expenses-table'), data, true);
		}
		wlsmInitializeExpenseTable();

		$(document).on('click', '#wlsm-fetch-expenses-btn', function(event) {
			event.preventDefault();
			var getExpenseFormId = '#wlsm-fetch-expenses-form';

			var getExpenseForm = $(getExpenseFormId);
			var getExpenseBtn = $('#wlsm-fetch-expenses-btn');
			getExpenseForm.ajaxSubmit({
				beforeSubmit: function(arr, $form, options) {
					return wlsmBeforeSubmit(getExpenseBtn);
				},
				success: function(response) {

					if(response) {
						$('#wlsm-expenses-table').DataTable().clear().destroy();
						wlsmInitializeExpenseTable();
						var res = JSON.parse(response);
						// insert total expense amount
						$('#expense_total_by_date').html(res.total);
					} else {
						wlsmDisplayFormErrors(response, getExpenseFormId);
					}
				},
				error: function(response) {
					wlsmDisplayFormError(response, getExpenseFormId, getExpenseBtn);
				},
				complete: function(event, xhr, settings) {
					wlsmComplete(getExpenseBtn);
				}
			});
		});

		// Staff: Birthdays Table.
		function wlsmInitializeBirthdaysTable() {
			var data = $('#wlsm-fetch-student-birthdays-form').serializeObject();
			data['from_table'] = true;
			wlsmInitializeTable($('#wlsm-student-birthdays-table'), data, true);

		}
		wlsmInitializeBirthdaysTable();

		$(document).on('click', '#wlsm-fetch-student-birthdays-btn', function(event) {
			event.preventDefault();
			var getBirthdaysFormId = '#wlsm-fetch-student-birthdays-form';

			var getBirthdaysForm = $(getBirthdaysFormId);
			var getBirthdaysBtn = $('#wlsm-fetch-student-birthdays-btn');
			getBirthdaysForm.ajaxSubmit({
				beforeSubmit: function(arr, $form, options) {
					return wlsmBeforeSubmit(getBirthdaysBtn);
				},
				success: function(response) {

					if(response) {
						$('#wlsm-student-birthdays-table').DataTable().clear().destroy();
						wlsmInitializeBirthdaysTable();
						var res = JSON.parse(response);
						// insert total birthdays amount
						$('#birthdays_total_by_date').html(res.total);
					} else {
						wlsmDisplayFormErrors(response, getBirthdaysFormId);
					}
				},
				error: function(response) {
					wlsmDisplayFormError(response, getBirthdaysFormId, getBirthdaysBtn);
				},
				complete: function(event, xhr, settings) {
					wlsmComplete(getBirthdaysBtn);
				}
			});
		});

		$('#wlsm_invoice_date_issued').Zebra_DatePicker({
			format: wlsmdateformat,
			readonly_element: false,
			show_clear_date: true,
			disable_time_picker: true
		});

		$('.wlsm_payment_date').Zebra_DatePicker({
			format: wlsmdateformat,
			readonly_element: false,
			show_clear_date: true,
			disable_time_picker: true
		});

		$('.wlsm_invoice_date').Zebra_DatePicker({
			format: wlsmdateformat,
			readonly_element: false,
			show_clear_date: true,
			disable_time_picker: true
		});

		$('#wlsm_invoice_due_date').Zebra_DatePicker({
			format: wlsmdateformat,
			readonly_element: false,
			show_clear_date: true,
			disable_time_picker: true
		});

		// Variables
		var invoicePayments             = $('.wlsm-invoice-payments');
		var invoiceStudent              = $('#wlsm_student');
		var invoiceStudentLabel         = $('label[for="wlsm_student"]');
		var feeBox                      = $('#fee-section');
		var invoiceFeeTypeAmount        = $('#wlsm_invoice_fee_type_amount');
		var feeTypeNote                 = $('#fee_type_note');
		var invoiceAmountTotal          = $('#invoice_amount_total');
		var recalculate                 = $('#get-invoices-total_amount');
		var invoiceAmountInput          = $('#wlsm_invoice_amount');
		var invoiceDiscountPercentInput = $('#wlsm_invoice_discount');
		var invoiceDiscountAmountInput  = $('#wlsm_invoice_discount_amount');
		var totalPayableInput           = $('#wlsm_invoice_amount_2');
		var feeAmountInput              = $('#fee-amount');

		// Initialize visibility based on selected invoice type
		var selectedInvoiceType = $('input[name="invoice_type"]:checked').val();
		if (selectedInvoiceType === 'single_invoice_fee_type') {
			feeBox.show();
			recalculate.show();
			feeTypeNote.show();
			invoiceFeeTypeAmount.show();
			invoiceAmountTotal.hide();
			invoicePayments.hide();
		} else if (selectedInvoiceType === 'bulk_invoice') {
			feeBox.show();
			recalculate.show();
			feeTypeNote.show();
			invoiceFeeTypeAmount.show();
			invoiceAmountTotal.show();
			invoicePayments.hide();
		} else {
			feeBox.hide();
			recalculate.hide();
			feeTypeNote.hide();
			invoiceFeeTypeAmount.hide();
			invoiceAmountTotal.show();
			invoicePayments.show();
		}

		// Function to update discount amount based on percentage
		function updateDiscountAmount() {
			var invoiceAmount = parseFloat(invoiceAmountInput.val()) || 0;
			var discountPercent = parseFloat(invoiceDiscountPercentInput.val()) || 0;

			var discountAmount = (discountPercent / 100) * invoiceAmount;
			invoiceDiscountAmountInput.val(discountAmount.toFixed(2));

			var totalPayable = invoiceAmount - discountAmount;
			totalPayableInput.val(totalPayable.toFixed(2));
		}

		// Function to update discount percentage based on amount
		function updateDiscountPercent() {
			var invoiceAmount = parseFloat(invoiceAmountInput.val()) || 0;
			var discountAmount = parseFloat(invoiceDiscountAmountInput.val()) || 0;

			var discountPercent = (discountAmount / invoiceAmount) * 100;
			invoiceDiscountPercentInput.val(discountPercent.toFixed(2));

			var totalPayable = invoiceAmount - discountAmount;
			totalPayableInput.val(totalPayable.toFixed(2));
		}

		// Event listener for discount percentage input
		invoiceDiscountPercentInput.on('input', function() {
			updateDiscountAmount();
		});

		// Event listener for discount amount input
		invoiceDiscountAmountInput.on('input', function() {
			updateDiscountPercent();
		});

		// Event listener for invoice amount input
		invoiceAmountInput.on('input', function() {
			updateDiscountAmount();
		});

		// Event listener for fee amount input (if applicable)
		feeAmountInput.on('input', function() {
			// Update invoice amount based on fee amount
			var feeAmount = parseFloat(feeAmountInput.val()) || 0;
			invoiceAmountInput.val(feeAmount.toFixed(2));

			// Recalculate discount and total payable
			updateDiscountAmount();
		});

		// Event listener for invoice type change
		$(document).on('change', 'input[name="invoice_type"]', function(event) {
			var invoiceType = this.value;

			invoiceStudent.selectpicker('destroy');
			if ('bulk_invoice' === invoiceType) {
				invoicePayments.hide();
				feeBox.fadeIn(); // Show fee structure for bulk invoices
				recalculate.fadeIn(); // Show recalculate button
				invoiceAmountTotal.fadeIn();
				invoiceFeeTypeAmount.fadeIn(); // Show fee type amount
				feeTypeNote.fadeIn(); // Show fee type note
				invoiceStudent.attr('name', 'student[]');
				invoiceStudent.attr('multiple', 'multiple');
				// Add selected text format for bulk mode
				invoiceStudent.attr('data-selected-text-format', 'count > 3');
				invoiceStudent.attr('data-count-selected-text', '{0} students selected');
				invoiceStudentLabel.html(invoiceStudentLabel.data('bulk-label'));
			} else if ('single_invoice_fee_type' === invoiceType) {
				feeBox.fadeIn();
				invoiceFeeTypeAmount.fadeIn();
				feeTypeNote.fadeIn();
				recalculate.fadeIn();
				invoicePayments.hide();
				invoiceAmountTotal.hide();
				invoiceStudent.attr('name', 'student');
				invoiceStudent.removeAttr('multiple');
				invoiceStudent.removeAttr('data-selected-text-format');
				invoiceStudent.removeAttr('data-count-selected-text');
				invoiceStudentLabel.html(invoiceStudentLabel.data('single-label'));
			} else {
				invoicePayments.fadeIn();
				feeBox.hide();
				invoiceAmountTotal.fadeIn();
				recalculate.hide();
				invoiceFeeTypeAmount.hide();
				invoiceStudent.attr('name', 'student');
				invoiceStudent.removeAttr('multiple');
				invoiceStudent.removeAttr('data-selected-text-format');
				invoiceStudent.removeAttr('data-count-selected-text');
				invoiceStudentLabel.html(invoiceStudentLabel.data('single-label'));
			}
			invoiceStudent.selectpicker('render');
			// Only select all if bulk invoice mode
			if ('bulk_invoice' === invoiceType) {
				invoiceStudent.selectpicker('selectAll');
			}
		});

		$(document).ready(function(){
			// Global variable to store student concession data
			window.studentConcessionData = null;
			
			// Initialize invoice type visibility on page load
			var selectedInvoiceType = $('input[name="invoice_type"]:checked').val();
			if (selectedInvoiceType === 'single_invoice_fee_type') {
				feeBox.show();
				recalculate.show();
				feeTypeNote.show();
				invoiceFeeTypeAmount.show();
				invoiceAmountTotal.hide();
				invoicePayments.hide();
			} else if (selectedInvoiceType === 'bulk_invoice') {
				feeBox.show();
				recalculate.show();
				feeTypeNote.show();
				invoiceFeeTypeAmount.show();
				invoiceAmountTotal.show();
				invoicePayments.hide();
			}
			
			// Function to fetch student concession
			window.fetchStudentConcession = function(studentId) {
				if (!studentId) {
					window.studentConcessionData = null;
					return;
				}
				
				$.ajax({
					url: ajaxurl,
					type: 'POST',
					dataType: 'json',
					data: {
						action: 'wlsm-get-student-concession',
						student_id: studentId
					},
					success: function(response) {
						if (response.success && response.data.concession) {
							window.studentConcessionData = response.data.concession;
							// Recalculate totals after concession is loaded
							if (typeof window.calculateInvoiceTotalWithDiscounts === 'function') {
								window.calculateInvoiceTotalWithDiscounts();
							}
						} else {
							window.studentConcessionData = null;
							// Recalculate totals (no concession)
							if (typeof window.calculateInvoiceTotalWithDiscounts === 'function') {
								window.calculateInvoiceTotalWithDiscounts();
							}
						}
					},
					error: function() {
						window.studentConcessionData = null;
					}
				});
			};
			
			// $('input[name="fee_amount[]"]').keyup(function(){
			// Function to calculate total amount with individual fee discounts and concessions
			// Make function globally accessible
			window.calculateInvoiceTotalWithDiscounts = function() {
				var totalOriginalAmount = 0;
				var totalDiscountedAmount = 0;
				var feeBoxes = $('.wlsm-fee-box:visible'); // Only visible fees
				
				feeBoxes.each(function() {
					var $feeBox = $(this);
					var feeAmountInput = $feeBox.find('input[name="fee_amount[]"]');
					var feeIdInput = $feeBox.find('input[name="fee_id[]"]');
					var discountCheckbox = $feeBox.find('input[name="fee_discount_labels[]"]');
					var discountPercentInput = $feeBox.find('input[name="fee_discount_percents[]"]');
					var discountAmountInput = $feeBox.find('input[name="fee_discount_amounts[]"]');
					
					var originalAmount = parseFloat(feeAmountInput.val()) || 0;
					totalOriginalAmount += originalAmount;
					
					var discountedAmount = originalAmount;
					var manualDiscountApplied = 0;
					
					// Apply manual discount first (if any)
					if (discountCheckbox.is(':checked')) {
						var discountPercent = parseFloat(discountPercentInput.val()) || 0;
						var discountAmount = parseFloat(discountAmountInput.val()) || 0;
						
						if (discountPercent > 0) {
							// Percentage discount
							manualDiscountApplied = (originalAmount * discountPercent) / 100;
							discountedAmount = originalAmount - manualDiscountApplied;
						} else if (discountAmount > 0) {
							// Fixed amount discount
							manualDiscountApplied = Math.min(discountAmount, originalAmount);
							discountedAmount = originalAmount - manualDiscountApplied;
						}
					}
					
					// Apply concession if available (match fee row ID or fee label — same as server-side bulk/single fee type).
					var concessionApplied = 0;
					var cdata = window.studentConcessionData;
					if (cdata) {
						var appliesAll = cdata.applies_to_all_fees === true;
						var concessionFeeTypeIds = (Array.isArray(cdata.fee_type_ids) ? cdata.fee_type_ids : []).map(function(id) {
							return parseInt(id, 10);
						});
						var canonicalFeeLabel = function(label) {
							var key = String(label || '').toLowerCase().replace(/\s+/g, ' ').trim();
							var aliases = {
								'tuition': 'tuition',
								'tuition fee': 'tuition',
								'tuition fees': 'tuition',
								'may tuition fee': 'tuition',
								'exam': 'exam',
								'exam fee': 'exam',
								'exam fees': 'exam'
							};
							return aliases[key] || key;
						};
						var concessionFeeLabels = (Array.isArray(cdata.fee_labels) ? cdata.fee_labels : []).map(function(l) {
							return String(l || '').toLowerCase().trim();
						}).filter(function(l) {
							return l.length > 0;
						});
						var concessionFeeCanons = concessionFeeLabels.map(canonicalFeeLabel).filter(function(l) {
							return l.length > 0;
						});

						var feeId = feeIdInput.length ? parseInt(feeIdInput.val(), 10) : 0;
						var feeLabelEl = $feeBox.find('input[name="fee_label[]"]');
						var feeLabelKey = feeLabelEl.length ? String(feeLabelEl.val() || '').toLowerCase().trim() : '';
						var feeCanonKey = canonicalFeeLabel(feeLabelKey);

						var rowMatchesConcession = appliesAll
							|| (concessionFeeTypeIds.length > 0 && concessionFeeTypeIds.indexOf(feeId) !== -1)
							|| (concessionFeeLabels.length > 0 && feeLabelKey && concessionFeeLabels.indexOf(feeLabelKey) !== -1)
							|| (concessionFeeCanons.length > 0 && feeCanonKey && concessionFeeCanons.indexOf(feeCanonKey) !== -1);

						if (rowMatchesConcession) {
							var concessionType = cdata.concession_type;

							if (concessionType === 'percentage') {
								concessionApplied = (originalAmount * cdata.percentage_value) / 100;
								discountedAmount = originalAmount - manualDiscountApplied - concessionApplied;
							} else if (concessionType === 'fixed_amount') {
								var applicableTotal = 0;
								feeBoxes.each(function() {
									var $otherFeeBox = $(this);
									var otherFeeIdInput = $otherFeeBox.find('input[name="fee_id[]"]');
									var otherFeeLabelInput = $otherFeeBox.find('input[name="fee_label[]"]');
									var otherFeeAmountInput = $otherFeeBox.find('input[name="fee_amount[]"]');
									var otherFeeId = otherFeeIdInput.length ? parseInt(otherFeeIdInput.val(), 10) : 0;
									var otherLabelKey = otherFeeLabelInput.length ? String(otherFeeLabelInput.val() || '').toLowerCase().trim() : '';
									var otherCanonKey = canonicalFeeLabel(otherLabelKey);
									var otherMatches = appliesAll
										|| (concessionFeeTypeIds.length > 0 && concessionFeeTypeIds.indexOf(otherFeeId) !== -1)
										|| (concessionFeeLabels.length > 0 && otherLabelKey && concessionFeeLabels.indexOf(otherLabelKey) !== -1)
										|| (concessionFeeCanons.length > 0 && otherCanonKey && concessionFeeCanons.indexOf(otherCanonKey) !== -1);
									if (otherMatches) {
										applicableTotal += parseFloat(otherFeeAmountInput.val()) || 0;
									}
								});

								if (applicableTotal > 0) {
									var proportion = originalAmount / applicableTotal;
									concessionApplied = Math.min(cdata.fixed_amount * proportion, originalAmount);
									discountedAmount = originalAmount - manualDiscountApplied - concessionApplied;
								}
							}
						}
					}
					
					totalDiscountedAmount += discountedAmount;
				});
				
				// Update invoice total fields
				$('#wlsm_invoice_amount').val(totalDiscountedAmount.toFixed(2));
				$('#fee-amount').val(totalOriginalAmount.toFixed(2));
				
				// Apply invoice-level discount if any
				var invoiceDiscountPercent = parseFloat($('#wlsm_invoice_discount').val()) || 0;
				var invoiceDiscountAmount = parseFloat($('#wlsm_invoice_discount_amount').val()) || 0;
				
				var finalAmount = totalDiscountedAmount;
				
				if (invoiceDiscountPercent > 0) {
					var discountValue = (finalAmount * invoiceDiscountPercent) / 100;
					finalAmount = finalAmount - discountValue;
					$('#wlsm_invoice_discount_amount').val(discountValue.toFixed(2));
				} else if (invoiceDiscountAmount > 0) {
					finalAmount = finalAmount - invoiceDiscountAmount;
				}
				
				$('#wlsm_invoice_amount_2').val(Math.max(0, finalAmount).toFixed(2));
				
				return {
					original: totalOriginalAmount,
					discounted: totalDiscountedAmount,
					final: finalAmount
				};
			}
			
			// Event handlers for individual fee discounts
			$(document).on('change', '.fee-discount-checkbox', function() {
				calculateInvoiceTotalWithDiscounts();
			});
			
			$(document).on('input', 'input[name="fee_discount_percents[]"], input[name="fee_discount_amounts[]"]', function() {
				calculateInvoiceTotalWithDiscounts();
			});
			
			// Event handler for fee amount changes
			$(document).on('input', 'input[name="fee_amount[]"]', function() {
				calculateInvoiceTotalWithDiscounts();
			});
			
			$("#get-invoices-total_amount").click(function(){
				calculateInvoiceTotalWithDiscounts();
			});
		});

		var collectInvoicePayment = $('.wlsm-collect-invoice-payment');
		$(document).on('change', '#wlsm_collect_invoice_payment', function(event) {
			if($(this).is(':checked')) {
				collectInvoicePayment.fadeIn();
				wlsmInitializePaymentDatePicker();
			} else {
				collectInvoicePayment.hide();
			}
		});

		var collectDueDatePayment = $('#wlsm-due-date-periods');
		$(document).on('change', '#wlsm_due_date_amont_by_period', function(event) {
			if($(this).is(':checked')) {
				collectDueDatePayment.fadeIn();
				wlsmInitializePaymentDatePicker();
			} else {
				collectDueDatePayment.hide();
			}
		});

		$(document).on('click', '.wlsm-print-invoice-fee-structure', function() {
			var element = $(this);
			var studentsSelected = $("#wlsm_student :selected");
			var length = studentsSelected.length;
			var studentId = studentsSelected.val();
			var title = element.data('message-title');
			var nonce = element.data('nonce');
			var onlyOneStudent = element.data('only-one-student');

			if((1 === length) && studentId && nonce) {
				var data = {};
				data['student_id'] = studentId;
				data['print-invoice-fee-structure'] = nonce;
				data['action'] = 'wlsm-print-invoice-fee-structure';

				$.dialog({
					title: title,
					content: function() {
						var self = this;
						return $.ajax({
							data: data,
							url: ajaxurl,
							type: 'POST',
							success: function(res) {
								self.setContent(res.data.html);
							}
						});
					},
					theme: 'bootstrap',
					columnClass: 'large',
					containerFluid: true,
					backgroundDismiss: true
				});
			} else {
				toastr.error(onlyOneStudent);
			}
		});

		// Staff: Save invoice.
		var saveInvoiceFormId = '#wlsm-save-invoice-form';
		var saveInvoiceForm = $(saveInvoiceFormId);
		var saveInvoiceBtn = $('#wlsm-save-invoice-btn');
		saveInvoiceForm.ajaxForm({
			beforeSubmit: function(arr, $form, options) {
				console.log('Invoice form submitting...', arr);
				return wlsmBeforeSubmit(saveInvoiceBtn);
			},
			success: function(response) {
				console.log('Invoice response:', response);
				if(response.success) {
					wlsmShowSuccessAlert(response.data.message, saveInvoiceFormId);
					toastr.success(response.data.message);
					if(response.data.hasOwnProperty('reset') && response.data.reset) {
						saveInvoiceForm[0].reset();
						var selectPicker = $('.selectpicker');
						selectPicker.selectpicker('refresh');
					} else {
						$('.wlsm-section-heading-box').load(location.href + " " + ' .wlsm-section-heading', function () {});
						$('.wlsm-fee-invoice-status-box').load(location.href + " " + ' .wlsm-fee-invoice-status', function () {});
					}
				} else {
					console.error('Invoice error:', response);
					wlsmDisplayFormErrors(response, saveInvoiceFormId);
				}
			},
			error: function(response) {
				console.error('Invoice AJAX error:', response);
				wlsmDisplayFormError(response, saveInvoiceFormId, saveInvoiceBtn);
			},
			complete: function(event, xhr, settings) {
				console.log('Invoice form complete');
				wlsmComplete(saveInvoiceBtn);
			}
		});

		// Staff: Delete invoice.
		$(document).on('click', '.wlsm-delete-invoice', function(event) {
			event.preventDefault();
			var invoiceId = $(this).data('invoice');
			var nonce = $(this).data('nonce');
			var data = "invoice_id=" + invoiceId + "&delete-invoice-" + invoiceId + "=" + nonce + "&action=wlsm-delete-invoice";
			var performActions = function() {
				$('#wlsm-staff-invoices-table').DataTable().ajax.reload(null, false);
				$('.wlsm-fee-invoices-amount-total-box').load(location.href + " " + '.wlsm-fee-invoices-amount-total', function () {});
			}
			wlsmAction(event, this, data, performActions);
		});

		// Staff: Print invoice.
		$(document).on('click', '.wlsm-print-invoice', function(event) {
			var element = $(this);
			var invoiceId = element.data('invoice');
			var title = element.data('message-title');
			var nonce = element.data('nonce');

			var data = {};
			data['invoice_id'] = invoiceId;
			data['print-invoice-' + invoiceId] = nonce;
			data['action'] = 'wlsm-print-invoice';

			$.dialog({
				title: title,
				content: function() {
					var self = this;
					return $.ajax({
						data: data,
						url: ajaxurl,
						type: 'POST',
						success: function(res) {
							self.setContent(res.data.html);
						}
					});
				},
				theme: 'bootstrap',
				useBootstrap: false,
				boxWidth: '900px'
			});
		});

		// Staff: Send invoice email.
		$(document).on('click', '.wlsm-send-invoice-email', function(event) {
			event.preventDefault();
			var invoiceId = $(this).data('invoice-id');
			var nonce = $(this).data('nonce');
			var sendBtn = $(this);

			$.confirm({
				title: sendBtn.data('message-title'),
				content: 'Send the invoice notification email for this invoice to the student?',
				type: 'blue',
				useBootstrap: false,
				buttons: {
					confirm: {
						text: 'Send',
						btnClass: 'btn-primary',
						action: function() {
							var data = {
								action: 'wlsm-send-invoice-email',
								invoice_id: invoiceId
							};
							data['send-invoice-email-' + invoiceId] = nonce;

							$.ajax({
								url: ajaxurl,
								type: 'POST',
								data: data,
								beforeSend: function() {
									sendBtn.prop('disabled', true);
								},
								success: function(response) {
									if (response.success) {
										toastr.success(response.data.message);
									} else {
										toastr.error(response.data);
									}
								},
								error: function() {
									toastr.error('An error occurred while sending the invoice email.');
								},
								complete: function() {
									sendBtn.prop('disabled', false);
								}
							});
						}
					},
					cancel: {
						text: 'Cancel',
						action: function () {
							return;
						}
					}
				}
			});
		});

		// Staff: Recalculate invoice with concession.
		$(document).on('click', '#wlsm-recalculate-invoice-btn', function(event) {
			event.preventDefault();
			
			var $btn = $(this);
			var invoiceId = $btn.data('invoice-id');
			var nonce = $btn.data('nonce');

			// Confirm action
			var confirmMessage = 'Are you sure you want to recalculate this invoice with the current approved concession? This will update the invoice amount based on the current concession status.';
			
			$.confirm({
				title: 'Recalculate Invoice',
				content: confirmMessage,
				type: 'blue',
				typeAnimated: true,
				buttons: {
					confirm: {
						text: 'Yes, Recalculate',
						btnClass: 'btn-info',
						action: function() {
							// Disable button
							$btn.prop('disabled', true);
							$btn.html('<i class="fas fa-spinner fa-spin"></i>&nbsp;Recalculating...');

							// AJAX request
							$.ajax({
								url: ajaxurl,
								type: 'POST',
								data: {
									action: 'wlsm-recalculate-invoice-with-concession',
									invoice_id: invoiceId,
									'recalculate-invoice-with-concession': nonce
								},
								success: function(response) {
									if (response.success) {
										toastr.success(response.data.message);
										
										// If amount changed, reload the page to show updated amount
										if (response.data.amount_changed) {
											setTimeout(function() {
												location.reload();
											}, 1500);
										}
									} else {
										toastr.error(response.data);
									}
								},
								error: function(xhr, status, error) {
									console.error('Recalculation error:', status, error);
									toastr.error('An error occurred while recalculating the invoice. Please try again.');
								},
								complete: function() {
									$btn.prop('disabled', false);
									$btn.html('<i class="fas fa-calculator"></i>&nbsp;Recalculate with Concession');
								}
							});
						}
					},
					cancel: {
						text: 'Cancel',
						btnClass: 'btn-secondary',
						action: function() {
							// Do nothing
						}
					}
				}
			});
		});

		// Staff: Invoice - Payments table.
		var invoicePaymentsTable = $('#wlsm-invoice-payments-table');
		var invoice = invoicePaymentsTable.data('invoice');
		var nonce = invoicePaymentsTable.data('nonce');
		if ( invoice && nonce ) {
			var data = { action: 'wlsm-fetch-invoice-payments', 'invoice': invoice };
			data['invoice-payments-' + invoice] = nonce;
			wlsmInitializeTable(invoicePaymentsTable, data);
		}

		// Staff: Collect invoice payment.
		var collectInvoicePaymentFormId = '#wlsm-collect-invoice-payment-form';
		var collectInvoicePaymentForm = $(collectInvoicePaymentFormId);

		$(document).on('click', '#wlsm-collect-invoice-payment-btn', function(e) {
			var collectInvoicePaymentBtn = $(this);

			e.preventDefault();
			$.confirm({
				title: collectInvoicePaymentBtn.data('message-title'),
				content: collectInvoicePaymentBtn.data('message-content'),
				type: 'green',
				useBootstrap: false,
				buttons: {
					confirm: {
						text: collectInvoicePaymentBtn.data('submit'),
						btnClass: 'btn-success',
						action: function () {
							collectInvoicePaymentForm.ajaxSubmit({
								beforeSubmit: function(arr, $form, options) {
									return wlsmBeforeSubmit(collectInvoicePaymentBtn);
								},
								success: function(response) {
									if(response.success) {
										wlsmShowSuccessAlert(response.data.message, collectInvoicePaymentFormId);
										toastr.success(response.data.message);
										if(response.data.hasOwnProperty('reload') && response.data.reload) {
											window.location.reload();
										} else {
											if(response.data.hasOwnProperty('reset') && response.data.reset) {
												collectInvoicePaymentForm[0].reset();
											}

											invoicePaymentsTable.DataTable().ajax.reload(null, false);
											$('.wlsm-fee-invoice-status-box').load(location.href + " " + ' .wlsm-fee-invoice-status', function () {});
										}
									} else {
										wlsmDisplayFormErrors(response, collectInvoicePaymentFormId);
									}
								},
								error: function(response) {
									wlsmDisplayFormError(response, collectInvoicePaymentFormId, collectInvoicePaymentBtn);
								},
								complete: function(event, xhr, settings) {
									wlsmComplete(collectInvoicePaymentBtn);
								}
							});
						}
					},
					cancel: {
						text: collectInvoicePaymentBtn.data('cancel'),
						action: function () {
							return;
						}
					}
				}
			});
		});

		function wlsmInitializePaymentDatePicker() {
			// Payment date.
			$('#wlsm_payment_date').Zebra_DatePicker({
				format: wlsmdateformat,
				readonly_element: false,
				show_clear_date: true,
				disable_time_picker: true
			});
		}

		wlsmInitializePaymentDatePicker();

		// Staff: Delete invoice payment.
		$(document).on('click', '.wlsm-delete-invoice-payment', function(event) {
			event.preventDefault();
			var paymentId = $(this).data('payment');
			var invoiceId = $(this).data('invoice');
			var nonce = $(this).data('nonce');
			var data = "invoice_id=" + invoiceId + "&payment_id=" + paymentId + "&delete-payment-" + paymentId + "=" + nonce + "&action=wlsm-delete-invoice-payment";
			var performActions = function(response) {
				if(response.data.hasOwnProperty('reload') && response.data.reload) {
					window.location.reload();
				} else {
					invoicePaymentsTable.DataTable().ajax.reload(null, false);
					$('.wlsm-fee-invoice-status-box').load(location.href + " " + '.wlsm-fee-invoice-status', function () {});
				}
			}
			wlsmAction(event, this, data, performActions);
		});

		// Staff: Send payment receipt.
		$(document).on('click', '.wlsm-send-payment-receipt', function(event) {
			event.preventDefault();
			var paymentId = $(this).data('payment-id');
			var nonce = $(this).data('nonce');
			var sendBtn = $(this);
			
			$.confirm({
				title: sendBtn.data('message-title'),
				content: 'Are you sure you want to send the payment receipt email to the student?',
				type: 'blue',
				useBootstrap: false,
				buttons: {
					confirm: {
						text: 'Send',
						btnClass: 'btn-primary',
					action: function () {
						var data = {
							action: 'wlsm-send-payment-receipt',
							payment_id: paymentId
						};
						data['send-payment-receipt-' + paymentId] = nonce;
						
						$.ajax({
								url: ajaxurl,
								type: 'POST',
								data: data,
								beforeSend: function() {
									sendBtn.prop('disabled', true);
								},
								success: function(response) {
									if(response.success) {
										toastr.success(response.data.message);
									} else {
										toastr.error(response.data);
									}
								},
								error: function() {
									toastr.error('An error occurred while sending the email.');
								},
								complete: function() {
									sendBtn.prop('disabled', false);
								}
							});
						}
					},
					cancel: {
						text: 'Cancel',
						action: function () {
							return;
						}
					}
				}
			});
		});

		// Staff: Pending Payments Table.
		var pendingPaymentsTable = $('#wlsm-pending-payments-table');
		wlsmInitializeTable(pendingPaymentsTable, { action: 'wlsm-fetch-pending-payments' });

		// Staff: Delete pending payment.
		$(document).on('click', '.wlsm-delete-pending-payment', function(event) {
			event.preventDefault();
			var paymentId = $(this).data('payment');
			var nonce = $(this).data('nonce');
			var data = "payment_id=" + paymentId + "&delete-payment-" + paymentId + "=" + nonce + "&action=wlsm-delete-pending-payment";
			var performActions = function(response) {
				pendingPaymentsTable.DataTable().ajax.reload(null, false);
			}
			wlsmAction(event, this, data, performActions);
		});

		// Staff: Approve pending payment.
		$(document).on('click', '.wlsm-approve-pending-payment', function(event) {
			var paymentId = $(this).data('payment');
			var nonce = $(this).data('nonce');
			var data = "payment_id=" + paymentId + "&approve-pending-payment-" + paymentId + "=" + nonce + "&action=wlsm-approve-pending-payment";
			var performActions = function() {
				pendingPaymentsTable.DataTable().ajax.reload(null, false);
			}
			wlsmAction(event, this, data, performActions, 'green');
		});

		// Staff: Payments Table.
		// var paymentsTable = $('#wlsm-payments-table');
		// wlsmInitializeTable(paymentsTable, { action: 'wlsm-fetch-payments' }, true);

		// Staff: Get payment note.
		$(document).on('click', '.wlsm-view-payment-note', function(event) {
			var element = $(this);
			var paymentId = element.data('payment');
			var title = element.data('message-title');
			var nonce = element.data('nonce');

			var data = {};
			data['payment_id'] = paymentId;
			data['view-payment-note-' + paymentId] = nonce;
			data['action'] = 'wlsm-view-payment-note';

			$.dialog({
				title: title,
				content: function() {
					var self = this;
					return $.ajax({
						data: data,
						url: ajaxurl,
						type: 'POST',
						success: function(res) {
							self.setContent(res.data);
						}
					});
				},
				theme: 'bootstrap',
				columnClass: 'medium',
			});
		});

		// Staff: Delete payment.
		$(document).on('click', '.wlsm-delete-payment', function(event) {
			event.preventDefault();
			var paymentId = $(this).data('payment');
			var nonce = $(this).data('nonce');
			var data = "payment_id=" + paymentId + "&delete-payment-" + paymentId + "=" + nonce + "&action=wlsm-delete-payment";
			var performActions = function(response) {
				paymentsTable.DataTable().ajax.reload(null, false);
				$('.wlsm-stats-payment-table').DataTable().ajax.reload(null, false);
			}
			wlsmAction(event, this, data, performActions);
		});

		// Staff: Print invoice payment.
		$(document).on('click', '.wlsm-print-invoice-payment', function(event) {
			var element = $(this);
			var paymentId = element.data('invoice-payment');
			var title = element.data('message-title');
			var nonce = element.data('nonce');

			var data = {};
			data['payment_id'] = paymentId;
			data['print-invoice-payment-' + paymentId] = nonce;
			data['action'] = 'wlsm-print-invoice-payment';

			$.dialog({
				title: title,
				content: function() {
					var self = this;
					return $.ajax({
						data: data,
						url: ajaxurl,
						type: 'POST',
						success: function(res) {
							self.setContent(res.data.html);
						}
					});
				},
				theme: 'bootstrap',
				useBootstrap: false,
				boxWidth: '900px'
			});
		});

		// Staff: Expense Categories Table.
		var expenseCategoriesTable = $('#wlsm-expense-categories-table');
		wlsmInitializeTable(expenseCategoriesTable, { action: 'wlsm-fetch-expense-categories' });

		// // Staff: Save expense category.
		var saveExpenseCategoryFormId = '#wlsm-save-expense-category-form';
		var saveExpenseCategoryForm = $(saveExpenseCategoryFormId);
		var saveExpenseCategoryBtn = $('#wlsm-save-expense-category-btn');
		saveExpenseCategoryForm.ajaxForm({
			beforeSubmit: function(arr, $form, options) {
				return wlsmBeforeSubmit(saveExpenseCategoryBtn);
			},
			success: function(response) {
				if(response.success) {
					wlsmShowSuccessAlert(response.data.message, saveExpenseCategoryFormId);
					toastr.success(response.data.message);
					if(response.data.hasOwnProperty('reset') && response.data.reset) {
						saveExpenseCategoryForm[0].reset();
						expenseCategoriesTable.DataTable().ajax.reload(null, false);
					} else {
						$('.wlsm-page-heading-box').load(location.href + " " + '.wlsm-page-heading', function () {});
					}
				} else {
					wlsmDisplayFormErrors(response, saveExpenseCategoryFormId);
				}
			},
			error: function(response) {
				wlsmDisplayFormError(response, saveExpenseCategoryFormId, saveExpenseCategoryBtn);
			},
			complete: function(event, xhr, settings) {
				wlsmComplete(saveExpenseCategoryBtn);
			}
		});

		// Staff: Delete expense category.
		$(document).on('click', '.wlsm-delete-expense-category', function(event) {
			event.preventDefault();
			var expenseCategoryId = $(this).data('expense-category');
			var nonce = $(this).data('nonce');
			var data = "expense_category_id=" + expenseCategoryId + "&delete-expense-category-" + expenseCategoryId + "=" + nonce + "&action=wlsm-delete-expense-category";
			var performActions = function() {
				expenseCategoriesTable.DataTable().ajax.reload(null, false);
			}
			wlsmAction(event, this, data, performActions);
		});

		// Staff: Donation Categories Table.
		var incomeCategoriesTable = $('#wlsm-income-categories-table');
		wlsmInitializeTable(incomeCategoriesTable, { action: 'wlsm-fetch-income-categories' });

		// Staff: Save income category.
		var saveIncomeCategoryFormId = '#wlsm-save-income-category-form';
		var saveIncomeCategoryForm = $(saveIncomeCategoryFormId);
		var saveIncomeCategoryBtn = $('#wlsm-save-income-category-btn');
		saveIncomeCategoryForm.ajaxForm({
			beforeSubmit: function(arr, $form, options) {
				return wlsmBeforeSubmit(saveIncomeCategoryBtn);
			},
			success: function(response) {
				if(response.success) {
					wlsmShowSuccessAlert(response.data.message, saveIncomeCategoryFormId);
					toastr.success(response.data.message);
					if(response.data.hasOwnProperty('reset') && response.data.reset) {
						saveIncomeCategoryForm[0].reset();
						incomeCategoriesTable.DataTable().ajax.reload(null, false);
					} else {
						$('.wlsm-page-heading-box').load(location.href + " " + '.wlsm-page-heading', function () {});
					}
				} else {
					wlsmDisplayFormErrors(response, saveIncomeCategoryFormId);
				}
			},
			error: function(response) {
				wlsmDisplayFormError(response, saveIncomeCategoryFormId, saveIncomeCategoryBtn);
			},
			complete: function(event, xhr, settings) {
				wlsmComplete(saveIncomeCategoryBtn);
			}
		});

		// Staff: Delete income category.
		$(document).on('click', '.wlsm-delete-income-category', function(event) {
			event.preventDefault();
			var incomeCategoryId = $(this).data('income-category');
			var nonce = $(this).data('nonce');
			var data = "income_category_id=" + incomeCategoryId + "&delete-income-category-" + incomeCategoryId + "=" + nonce + "&action=wlsm-delete-income-category";
			var performActions = function() {
				incomeCategoriesTable.DataTable().ajax.reload(null, false);
			}
			wlsmAction(event, this, data, performActions);
		});

		// // Staff: Expenses Table.
		// var expensesTable = $('#wlsm-expenses-table');
		// wlsmInitializeTable(expensesTable, { action: 'wlsm-fetch-expenses' }, true);

		// Staff: Get expense note.
		$(document).on('click', '.wlsm-view-expense-note', function(event) {
			var element = $(this);
			var expenseId = element.data('expense');
			var title = element.data('message-title');
			var nonce = element.data('nonce');

			var data = {};
			data['expense_id'] = expenseId;
			data['view-expense-note-' + expenseId] = nonce;
			data['action'] = 'wlsm-view-expense-note';

			$.dialog({
				title: title,
				content: function() {
					var self = this;
					return $.ajax({
						data: data,
						url: ajaxurl,
						type: 'POST',
						success: function(res) {
							self.setContent(res.data);
						}
					});
				},
				theme: 'bootstrap',
				columnClass: 'medium',
			});
		});

		// Expense date.
		$('#wlsm_expense_date').Zebra_DatePicker({
			format: wlsmdateformat,
			readonly_element: false,
			show_clear_date: true,
			disable_time_picker: true
		});

		// Staff: Save expense.
		var saveExpenseFormId = '#wlsm-save-expense-form';
		var saveExpenseForm = $(saveExpenseFormId);
		var saveExpenseBtn = $('#wlsm-save-expense-btn');
		saveExpenseForm.ajaxForm({
			beforeSubmit: function(arr, $form, options) {
				return wlsmBeforeSubmit(saveExpenseBtn);
			},
			success: function(response) {
				if(response.success) {
					wlsmShowSuccessAlert(response.data.message, saveExpenseFormId);
					toastr.success(response.data.message);
					
					// Reload expenses table if it exists
					var expensesTable = $('#wlsm-expenses-table');
					if (expensesTable.length && $.fn.DataTable.isDataTable('#wlsm-expenses-table')) {
						expensesTable.DataTable().ajax.reload(function(json) {
							// Update total amount after reload
							if (json && json.total !== undefined) {
								$('#expense_total_by_date').html(json.total);
							}
						}, false);
					}
					
					if(response.data.hasOwnProperty('reset') && response.data.reset) {
						saveExpenseForm[0].reset();
						var selectPicker = $('.selectpicker');
						selectPicker.selectpicker('refresh');
					} else {
						$('.wlsm-section-heading-box').load(location.href + " " + '.wlsm-section-heading', function () {});
					}
				} else {
					wlsmDisplayFormErrors(response, saveExpenseFormId);
				}
			},
			error: function(response) {
				wlsmDisplayFormError(response, saveExpenseFormId, saveExpenseBtn);
			},
			complete: function(event, xhr, settings) {
				wlsmComplete(saveExpenseBtn);
			}
		});

		// Staff: Delete expense.
		var expensesTable = $('#wlsm-expenses-table');
		$(document).on('click', '.wlsm-delete-expense', function(event) {
			event.preventDefault();
			var expenseId = $(this).data('expense');
			var nonce = $(this).data('nonce');
			var data = "expense_id=" + expenseId + "&delete-expense-" + expenseId + "=" + nonce + "&action=wlsm-delete-expense";
			var performActions = function() {
				if (expensesTable.length && $.fn.DataTable.isDataTable('#wlsm-expenses-table')) {
					expensesTable.DataTable().ajax.reload(null, false);
				}
			}
			wlsmAction(event, this, data, performActions);
		});

		// Staff: Fees Table.
		var feesTable = $('#wlsm-fees-table');
		if (feesTable.length) {
			var feeTermFilter = $('#wlsm-fee-term-filter');
			var feeSessionFilter = $('#wlsm-fee-session-filter');

			// Retry initialization if DataTables is not loaded
			var initFeesTable = function() {
				if (typeof $.fn.DataTable !== 'undefined') {
					wlsmInitializeTable(
						feesTable,
						{ action: 'wlsm-fetch-fees' },
						true,
						[],
						{
							ajax: {
								data: function(d) {
									d.action = 'wlsm-fetch-fees';
									d.fee_term_filter = feeTermFilter.length ? feeTermFilter.val() : '';
									d.fee_session_filter = feeSessionFilter.length ? feeSessionFilter.val() : '';
								}
							}
						}
					);
				} else {
					setTimeout(initFeesTable, 100);
				}
			};
			initFeesTable();

			$(document).on('click', '#wlsm-fees-filter-search-btn', function() {
				if ($.fn.DataTable.isDataTable('#wlsm-fees-table')) {
					feesTable.DataTable().ajax.reload(null, false);
				}
			});

			$(document).on('click', '#wlsm-fees-filter-reset-btn', function() {
				if (feeTermFilter.length) {
					feeTermFilter.val('');
				}
				if (feeSessionFilter.length) {
					feeSessionFilter.val('');
				}
				if ($.fn.selectpicker) {
					feeTermFilter.selectpicker('refresh');
					feeSessionFilter.selectpicker('refresh');
				}
				if ($.fn.DataTable.isDataTable('#wlsm-fees-table')) {
					feesTable.DataTable().ajax.reload(null, false);
				}
			});
		}

		// Staff: Concession Types Table.
		var concessionTypesTable = $('#wlsm-concession-types-table');
		wlsmInitializeTable(concessionTypesTable, { action: 'wlsm-fetch-concession-types' }, true);

		// Staff: Save fee.
		var saveFeeFormId = '#wlsm-save-fee-form';
		var saveFeeForm = $(saveFeeFormId);
		var saveFeeBtn = $('#wlsm-save-fee-btn');
		saveFeeForm.ajaxForm({
			beforeSubmit: function(arr, $form, options) {
				return wlsmBeforeSubmit(saveFeeBtn);
			},
			success: function(response) {
				if(response.success) {
					wlsmShowSuccessAlert(response.data.message, saveFeeFormId);
					toastr.success(response.data.message);
					if(response.data.hasOwnProperty('reset') && response.data.reset) {
						saveFeeForm[0].reset();
						var selectPicker = $('.selectpicker');
						selectPicker.selectpicker('refresh');
					} else {
						$('.wlsm-section-heading-box').load(location.href + " " + '.wlsm-section-heading', function () {});
					}
				} else {
					wlsmDisplayFormErrors(response, saveFeeFormId);
				}
			},
			error: function(response) {
				wlsmDisplayFormError(response, saveFeeFormId, saveFeeBtn);
			},
			complete: function(event, xhr, settings) {
				wlsmComplete(saveFeeBtn);
			}
		});

		// Staff: Save concession.
		var saveConcessionFormId = '#wlsm-save-concession-form';
		var saveConcessionForm = $(saveConcessionFormId);
		var saveConcessionBtn = $('#wlsm-save-concession-btn');
		saveConcessionForm.ajaxForm({
			beforeSubmit: function(arr, $form, options) {
				return wlsmBeforeSubmit(saveConcessionBtn);
			},
			success: function(response) {
				if(response.success) {
					wlsmShowSuccessAlert(response.data.message, saveConcessionFormId);
					toastr.success(response.data.message);
					if(response.data.hasOwnProperty('reset') && response.data.reset) {
						saveConcessionForm[0].reset();
						var selectPicker = $('.selectpicker');
						selectPicker.selectpicker('refresh');
						// Reset concession type fields visibility
						wlsmToggleConcessionInputs();
						// Clear fee types table
						wlsmClearFeeTypesTable();
					} else {
						$('.wlsm-section-heading-box').load(location.href + " " + '.wlsm-section-heading', function () {});
					}
				} else {
					wlsmDisplayFormErrors(response, saveConcessionFormId);
				}
			},
			error: function(response) {
				wlsmDisplayFormError(response, saveConcessionFormId, saveConcessionBtn);
			},
			complete: function(event, xhr, settings) {
				wlsmComplete(saveConcessionBtn);
			}
		});

		// Staff: Delete fee.
		$(document).on('click', '.wlsm-delete-fee', function(event) {
			event.preventDefault();
			var feeId = $(this).data('fee');
			var nonce = $(this).data('nonce');
			var data = "fee_id=" + feeId + "&delete-fee-" + feeId + "=" + nonce + "&action=wlsm-delete-fee";
			var performActions = function() {
				feesTable.DataTable().ajax.reload(null, false);
			}
			wlsmAction(event, this, data, performActions);
		});

		// Staff: Cleanup orphaned fees.
		$(document).on('click', '#wlsm-cleanup-orphaned-fees-btn', function(event) {
			event.preventDefault();
			var cleanupBtn = $(this);
			var nonce = cleanupBtn.data('nonce');

			// First, get the count of orphaned fees
			$.ajax({
				url: wlsmAdminUrl,
				type: 'POST',
				data: {
					action: 'wlsm-get-orphaned-fees-count',
					'get-orphaned-fees-count': nonce
				},
				success: function(response) {
					if (response.success) {
						var count = response.data.count;
						
						if (count === 0) {
							toastr.info('No orphaned fees found. Database is clean!');
							return;
						}

						// Show confirmation dialog
						$.confirm({
							title: 'Clean Orphaned Fees',
							content: 'Found ' + count + ' orphaned fee records. These are student fee assignments that reference fee types that no longer exist. Do you want to remove them?<br><br><strong>This action cannot be undone!</strong>',
							type: 'orange',
							useBootstrap: false,
							buttons: {
								confirm: {
									text: 'Yes, Clean Up',
									btnClass: 'btn-warning',
									action: function() {
										// Perform cleanup
										wlsmBeforeSubmit(cleanupBtn);
										
										$.ajax({
											url: wlsmAdminUrl,
											type: 'POST',
											data: {
												action: 'wlsm-cleanup-orphaned-fees',
												'cleanup-orphaned-fees': nonce
											},
											success: function(response) {
												wlsmComplete(cleanupBtn);
												
												if (response.success) {
													toastr.success(response.data.message);
													
													// Show detailed results
													if (response.data.deleted_fees && response.data.deleted_fees.length > 0) {
														var details = 'Cleaned fees for students:\n';
														response.data.deleted_fees.forEach(function(fee) {
															details += '• ' + fee.student_name + ' (' + fee.admission_number + ') - ' + fee.label + '\n';
														});
														
														$.alert({
															title: 'Cleanup Complete',
															content: details,
															type: 'green'
														});
													}
													
													// Reload fees table if it exists
													if (feesTable.length && typeof feesTable.DataTable === 'function') {
														feesTable.DataTable().ajax.reload(null, false);
													} else {
														// Fallback: reload the page
														window.location.reload();
													}
												} else {
													toastr.error(response.data || 'Cleanup failed');
												}
											},
											error: function(xhr, status, error) {
												wlsmComplete(cleanupBtn);
												toastr.error('Cleanup failed: ' + error);
											}
										});
									}
								},
								cancel: {
									text: 'Cancel',
									action: function() {
										// Do nothing
									}
								}
							}
						});
					} else {
						toastr.error('Failed to check for orphaned fees');
					}
				},
				error: function(xhr, status, error) {
					toastr.error('Failed to check for orphaned fees: ' + error);
				}
			});
		});

		// Function: Toggle concession type inputs
		function wlsmToggleConcessionInputs() {
			var concessionType = $('input[name="concession_type"]:checked').val();
			$('.wlsm-concession-input').removeClass('wlsm-active');

			if (concessionType === 'percentage') {
				$('#wlsm_percentage_value_group').addClass('wlsm-active');
			} else {
				$('#wlsm_fixed_amount_group').addClass('wlsm-active');
			}
		}

		// Function: Clear fee types table
		function wlsmClearFeeTypesTable() {
			var tbody = $('#wlsm_fee_types_table tbody');
			var tfoot = $('#wlsm_fee_types_footer');
			tbody.html('<tr><td colspan="7" class="text-muted text-center">Please select a class first</td></tr>');
			tfoot.hide();
			$('#wlsm_concession_row').hide();
			$('#wlsm_payable_row').hide();
			$('#wlsm_fee_total_section').hide();
		}
		
		// Function: Recalculate total based on selected fee types
		function wlsmRecalculateSelectedFeesTotal() {
			var totalSessionAmount = 0;
			var selectedRows = $('#wlsm_fee_types_table tbody tr:has(.wlsm-fee-type-checkbox:checked)');
			
			selectedRows.each(function() {
				var $row = $(this);
				var sessionTotalText = $row.find('.fee-session-total').text().trim();
				// Remove currency symbols and parse
				var sessionTotal = parseFloat(sessionTotalText.replace(/[^\d.-]/g, '')) || 0;
				totalSessionAmount += sessionTotal;
			});

			// Update and show footer with total
			if (totalSessionAmount > 0) {
				$('#wlsm_total_session_amount').text(totalSessionAmount.toFixed(2));

				// Calculate concession and payable amount
				wlsmCalculateConcessionAmount(totalSessionAmount);

				$('#wlsm_fee_types_footer').show();
			} else {
				$('#wlsm_fee_types_footer').hide();
				$('#wlsm_concession_row').hide();
				$('#wlsm_payable_row').hide();
			}
		}
		
		// Event: Fee type checkbox change
		$(document).on('change', '.wlsm-fee-type-checkbox', function() {
			wlsmRecalculateSelectedFeesTotal();
		});
		
		// Event: Select all checkbox
		$(document).on('change', '#wlsm_select_all_fees', function() {
			var isChecked = $(this).is(':checked');
			$('.wlsm-fee-type-checkbox').prop('checked', isChecked);
			wlsmRecalculateSelectedFeesTotal();
		});

		// Function: Render fee types table
		function wlsmRenderFeeTypesTable(feeTypes) {
			var tbody = $('#wlsm_fee_types_table tbody');
			var tfoot = $('#wlsm_fee_types_footer');
			var container = $('#wlsm_fee_types_container');
			var selectedFeeTypes = container.data('selected-fee-types') || [];
			tbody.empty();

			if (!feeTypes || !feeTypes.length) {
				tbody.append('<tr><td colspan="7" class="text-muted text-center">No fee types found for this class</td></tr>');
				tfoot.hide();
				return;
			}

			$.each(feeTypes, function(index, feeType) {
				var rowNumber = index + 1;
				var periodValue = feeType.frequency_multiplier || 1;
				var feeTypeId = feeType.value || feeType.ID;
				var isSelected = selectedFeeTypes.includes(parseInt(feeTypeId)) || selectedFeeTypes.includes(feeTypeId.toString());

				var row = '<tr data-fee-type-id="' + feeTypeId + '">' +
					'<td class="text-center">' +
						'<input type="checkbox" name="selected_fee_types[]" class="wlsm-fee-type-checkbox" value="' + feeTypeId + '" ' + (isSelected ? 'checked' : '') + '>' +
					'</td>' +
					'<td class="text-center">' + rowNumber + '</td>' +
					'<td>' + feeType.text + '</td>' +
					'<td class="text-right">' + (feeType.amount || '-') + '</td>' +
					'<td>' + (feeType.period || '-') + '</td>' +
					'<td class="text-center">' + periodValue + '</td>' +
					'<td class="text-right fee-session-total">' + (feeType.session_total || '-') + '</td>' +
				'</tr>';

				tbody.append(row);
			});

			// Clear selected fee types data after first use
			container.removeData('selected-fee-types');

			// Recalculate totals based on selected fees
			wlsmRecalculateSelectedFeesTotal();
		}

		// Function: Decode HTML entities in currency symbol
		function wlsmDecodeHtmlEntities(text) {
			var textArea = document.createElement('textarea');
			textArea.innerHTML = text;
			return textArea.value;
		}

		// Function: Calculate concession and payable amount
		function wlsmCalculateConcessionAmount(totalSessionAmount) {
			var concessionType = $('input[name="concession_type"]:checked').val();
			var concessionAmount = 0;
			var concessionLabel = '';
			var payableAmount = totalSessionAmount;

			if (concessionType === 'percentage') {
				var percentageValue = parseFloat($('#wlsm_percentage_value').val()) || 0;
				if (percentageValue > 0) {
					concessionAmount = (totalSessionAmount * percentageValue) / 100;
					concessionLabel = 'Concession (' + percentageValue + '%):';
				}
			} else if (concessionType === 'fixed_amount') {
				var fixedAmount = parseFloat($('#wlsm_fixed_amount').val()) || 0;
				if (fixedAmount > 0) {
					concessionAmount = Math.min(fixedAmount, totalSessionAmount); // Don't exceed total amount
					concessionLabel = 'Concession (Fixed):';
				}
			}

			payableAmount = totalSessionAmount - concessionAmount;

			// Update display
			if (concessionAmount > 0) {
				$('#wlsm_concession_label').text(concessionLabel);
				$('#wlsm_concession_amount').text('- ' + concessionAmount.toFixed(2));
				$('#wlsm_payable_amount').text(payableAmount.toFixed(2));
				$('#wlsm_concession_row').show();
				$('#wlsm_payable_row').show();
			} else {
				$('#wlsm_concession_row').hide();
				$('#wlsm_payable_row').hide();
			}
		}

		// Function: Calculate and update total
		function wlsmUpdateFeeTypesTotal() {
			// No longer needed since checkboxes are removed
			$('#wlsm_fee_total_section').hide();
		}		// Function: Load fee types by class
		function wlsmLoadFeeTypesByClass(classId) {
			if (!classId) {
				wlsmClearFeeTypesTable();
				return;
			}

			var tbody = $('#wlsm_fee_types_table tbody');
			var tfoot = $('#wlsm_fee_types_footer');
			tbody.html('<tr><td colspan="7" class="text-center">Loading...</td></tr>');
			tfoot.hide();

			$.ajax({
				url: ajaxurl,
				type: 'POST',
				data: {
					action: 'wlsm-get-concession-fee-types',
					class_id: classId
				},
				success: function(response) {
					if (response.success && response.data.fee_types) {
						wlsmRenderFeeTypesTable(response.data.fee_types);
					} else {
						tbody.html('<tr><td colspan="7" class="text-danger text-center">' + (response.data.message || 'Failed to load fee types') + '</td></tr>');
						tfoot.hide();
						$('#wlsm_concession_row').hide();
						$('#wlsm_payable_row').hide();
					}
				},
				error: function() {
					tbody.html('<tr><td colspan="7" class="text-danger text-center">Failed to load fee types</td></tr>');
					tfoot.hide();
					$('#wlsm_concession_row').hide();
					$('#wlsm_payable_row').hide();
				}
			});
		}		// Event: Concession type change
		$(document).on('change', 'input[name="concession_type"]', function() {
			wlsmToggleConcessionInputs();
			wlsmRecalculateConcession();
		});

		// Event: Percentage value change
		$(document).on('input keyup', '#wlsm_percentage_value', function() {
			wlsmRecalculateConcession();
		});

		// Event: Fixed amount value change
		$(document).on('input keyup', '#wlsm_fixed_amount', function() {
			wlsmRecalculateConcession();
		});

		// Function: Recalculate concession (helper function)
		function wlsmRecalculateConcession() {
			var totalAmountText = $('#wlsm_total_session_amount').text();
			if (totalAmountText && totalAmountText !== '-') {
				var totalAmount = parseFloat(totalAmountText);

				if (!isNaN(totalAmount) && totalAmount > 0) {
					wlsmCalculateConcessionAmount(totalAmount);
				}
			}
		}

		// Event: Class change for concession types
		$(document).on('change', '#wlsm_class_concession_types', function() {
			var classId = $(this).val();
			wlsmLoadFeeTypesByClass(classId);
		});

		// Initialize concession type inputs on page load
		$(document).ready(function() {
			wlsmToggleConcessionInputs();

			// Load fee types if class is already selected (for edit mode)
			var selectedClassId = $('#wlsm_class_concession_types').val();
			if (selectedClassId) {
				wlsmLoadFeeTypesByClass(selectedClassId);
			}
		});

		// Staff: Delete concession.
		$(document).on('click', '.wlsm-delete-concession', function(event) {
			event.preventDefault();
			var concessionId = $(this).data('concession');
			var nonce = $(this).data('nonce');
			var data = "concession_id=" + concessionId + "&delete-concession-" + concessionId + "=" + nonce + "&action=wlsm-delete-concession";
			var performActions = function() {
				concessionTypesTable.DataTable().ajax.reload(null, false);
			}
			wlsmAction(event, this, data, performActions);
		});

		// Staff: Get income note.
		$(document).on('click', '.wlsm-view-income-note', function(event) {
			var element = $(this);
			var incomeId = element.data('income');
			var title = element.data('message-title');
			var nonce = element.data('nonce');

			var data = {};
			data['income_id'] = incomeId;
			data['view-income-note-' + incomeId] = nonce;
			data['action'] = 'wlsm-view-income-note';

			$.dialog({
				title: title,
				content: function() {
					var self = this;
					return $.ajax({
						data: data,
						url: ajaxurl,
						type: 'POST',
						success: function(res) {
							self.setContent(res.data);
						}
					});
				},
				theme: 'bootstrap',
				columnClass: 'medium',
			});
		});

		// Donation date.
		$('#wlsm_income_date').Zebra_DatePicker({
			format: wlsmdateformat,
			readonly_element: false,
			show_clear_date: true,
			disable_time_picker: true
		});

		// Staff: Save income.
		var saveIncomeFormId = '#wlsm-save-income-form';
		var saveIncomeForm = $(saveIncomeFormId);
		var saveIncomeBtn = $('#wlsm-save-income-btn');
		saveIncomeForm.ajaxForm({
			beforeSubmit: function(arr, $form, options) {
				return wlsmBeforeSubmit(saveIncomeBtn);
			},
			success: function(response) {
				if(response.success) {
					wlsmShowSuccessAlert(response.data.message, saveIncomeFormId);
					toastr.success(response.data.message);
					if(response.data.hasOwnProperty('reset') && response.data.reset) {
						saveIncomeForm[0].reset();
						var selectPicker = $('.selectpicker');
						selectPicker.selectpicker('refresh');
					} else {
						$('.wlsm-section-heading-box').load(location.href + " " + '.wlsm-section-heading', function () {});
					}
				} else {
					wlsmDisplayFormErrors(response, saveIncomeFormId);
				}
			},
			error: function(response) {
				wlsmDisplayFormError(response, saveIncomeFormId, saveIncomeBtn);
			},
			complete: function(event, xhr, settings) {
				wlsmComplete(saveIncomeBtn);
			}
		});

		// Staff: Delete income.
		$(document).on('click', '.wlsm-delete-income', function(event) {
			event.preventDefault();
			var incomeId = $(this).data('income');
			var nonce = $(this).data('nonce');
			var data = "income_id=" + incomeId + "&delete-income-" + incomeId + "=" + nonce + "&action=wlsm-delete-income";
			var performActions = function() {
				incomeTable.DataTable().ajax.reload(null, false);
			}
			wlsmAction(event, this, data, performActions);
		});

		// Staff: Print income.
		$(document).on('click', '.wlsm-print-income', function(event) {
			var element = $(this);
			var incomeId = element.data('income');
			var title = element.data('message-title');
			var nonce = element.data('nonce');

			var data = {};
			data['income_id'] = incomeId;
			data['print-income-' + incomeId] = nonce;
			data['action'] = 'wlsm-print-income';

			$.dialog({
				title: title,
				content: function() {
					var self = this;
					return $.ajax({
						data: data,
						url: ajaxurl,
						type: 'POST',
						success: function(res) {
							self.setContent(res.data.html);
						}
					});
				},
				theme: 'bootstrap',
				useBootstrap: false,
				boxWidth: '900px'
			});
		});

		// Staff: Print expense.
		$(document).on('click', '.wlsm-print-expense', function(event) {
			var element = $(this);
			var expenseId = element.data('expense');
			var title = element.data('message-title');
			var nonce = element.data('nonce');

			var data = {};
			data['expense_id'] = expenseId;
			data['print-expense-' + expenseId] = nonce;
			data['action'] = 'wlsm-print-expense';

			$.dialog({
				title: title,
				content: function() {
					var self = this;
					return $.ajax({
						data: data,
						url: ajaxurl,
						type: 'POST',
						success: function(res) {
							self.setContent(res.data.html);
						}
					});
				},
				theme: 'bootstrap',
				useBootstrap: false,
				boxWidth: '900px'
			});
		});

		$('#wlsm_attendance_date').Zebra_DatePicker({
			format: wlsmdateformat,
			readonly_element: false,
			show_clear_date: true,
			disable_time_picker: true
		});

		// Auto-load subjects for staff users with restricted sections (attendance pages only)
		$(document).ready(function() {
			// Only run on attendance pages
			if ($('#wlsm-take-attendance-form').length > 0 || $('.wlsm-students-attendance').length > 0) {
				var classIdInput = $('#wlsm_class');
				var subjectSelect = $('#wlsm_subject');

				// Check if class is pre-selected (restricted section user) and has hidden input
				if (classIdInput.is('input[type="hidden"]') && classIdInput.val()) {
					var classId = classIdInput.val();
					var nonce = subjectSelect.data('nonce');

					if (nonce && classId) {
						var data = 'action=wlsm-get-class-subjects&nonce=' + nonce + '&class_id=' + classId;

						$.ajax({
							data: data,
							url: ajaxurl,
							type: 'POST',
							success: function(res) {
								var options = [];
								options.push('<option value="">Select subject</option>');

								if (res && res.length > 0) {
									res.forEach(function(item) {
										if (item.subject) {
											var option = '<option value="' + item.subject.ID + '">' + item.subject.label + '</option>';
											options.push(option);
										}
									});
								}

								// Only update subjects, don't touch sections for restricted users
								subjectSelect.html(options);
								subjectSelect.selectpicker('refresh');
							},
							error: function(response) {
								console.log('Error loading subjects for restricted staff user');
							}
						});
					}
				}
			}
		});

		$('#wlsm_date_from').Zebra_DatePicker({
			format: wlsmdateformat,
			readonly_element: false,
			show_clear_date: true,
			disable_time_picker: true
		});
		$('#wlsm_date_to').Zebra_DatePicker({
			format: wlsmdateformat,
			readonly_element: false,
			show_clear_date: true,
			disable_time_picker: true
		});

		$('#wlsm_class').on('change', function(e){
			// do your code here
			let subjectSelect = $('#wlsm_subject');
			let attendance_by = $('input[name="attendance_by"]:checked').val();
			if( typeof attendance_by !== 'undefined' ) {
				if( attendance_by === 'subject') {
					var nonce = $(subjectSelect).data('nonce');
					var classId =  $(this).val();
					var data = {};
					data['class_id']        = classId;
					data['nonce']           = nonce;
					data['action']          = 'wlsm-fetch-class-subjects';
					if(nonce) {
						$.ajax({
							data: data,
							url: ajaxurl,
							type: 'POST',
							success: function(response) {
								let sub = JSON.parse(response);
								let subjectHtml = '';
								sub.forEach(function(s) {
									subjectHtml += '<option value="' + s.ID + '">' + s.subject_name + '</option>';
								});
								$(subjectSelect).html(subjectHtml);
								$(subjectSelect).selectpicker('refresh');
							},
							error: function(response) {
								// wlsmDisplayFormError(response, takeAttendanceFormId, manageAttendanceBtn);
							},
						});
					}

				}
			}
			// It will filter the element "Input_Id" from the "body" and apply "onChange effect" on it
		});

		// Staff: Exam attendance sample CSV export.
		$(document).on('click', '#wlsm-attendance-csv-export-btn', function(e) {
			var nonce = $(this).data('nonce');
			var formId = 'wlsm-attendance-csv-export-form';
			var classId = $('#wlsm_class').val();
			var sectionId = $('#wlsm_section').val();
			var form = '' +
			'<form action="' + ajaxurl + '" method="post" id="' + formId + '">' +
				'<input type="hidden" name="nonce" value="' + nonce + '">' +
				'<input type="hidden" name="action" value="wlsm-attendance-csv-export">' +
				'<input type="hidden" name="class_id" value="' + classId + '">' +
				'<input type="hidden" name="section_id" value="' + sectionId + '">' +
			'</form>' +
			'';

			$('#' + formId).remove();
			$(document.body).append(form);
			$('#' + formId).submit();
		});

		// $('#wlsm_attendance_date').change(function (params) {

		// })

		// Staff: Manage attendance.
		var takeAttendanceFormId = '#wlsm-take-attendance-form';
		var takeAttendanceForm = $(takeAttendanceFormId);
		var manageAttendanceBtn = $('#wlsm-manage-attendance-btn');

		$(document).on('click', '#wlsm-manage-attendance-btn', function(e) {
			var studentsAttendance = $('.wlsm-students-attendance');

			var classId = $('#wlsm_class').val();
			var subjectId = $('#wlsm_subject').val();
			var sectionId = $('#wlsm_section').val();
			var attendanceDate = $('#wlsm_attendance_date').val();
			var nonce = $(this).data('nonce');

			var data = {};
			data['class_id']        = classId;
			data['attendance_by']   = $('input[name="attendance_by"]:checked').val();
			data['subject_id']      = subjectId;
			data['section_id']      = sectionId;
			data['attendance_date'] = attendanceDate;
			data['nonce']           = nonce;
			data['action']          = 'wlsm-manage-attendance';

			if(nonce) {
				$.ajax({
					data: data,
					url: ajaxurl,
					type: 'POST',
					beforeSend: function() {
						return wlsmBeforeSubmit(manageAttendanceBtn);
					},
					success: function(response) {
						if(response.success) {
							studentsAttendance.html(response.data.html);
						} else {
							wlsmDisplayFormErrors(response, takeAttendanceFormId);
						}
					},
					error: function(response) {
						wlsmDisplayFormError(response, takeAttendanceFormId, manageAttendanceBtn);
					},
					complete: function(event, xhr, settings) {
						wlsmComplete(manageAttendanceBtn);
					},
				});
			} else {
				studentsAttendance.html('');
			}
		});

		// Staff: Bulk import attendance.
		var bulkImportAttendanceFormId = '#wlsm-bulk-import-attendance-form';
		var bulkImportAttendanceForm = $(bulkImportAttendanceFormId);
		var bulkImportAttendanceBtn = $('#wlsm-bulk-import-attendance-btn');
		$(document).on('click', '#wlsm-bulk-import-attendance-btn', function(e) {
			var bulkImportAttendanceBtn = $(this);

			e.preventDefault();
			$.confirm({
				title: bulkImportAttendanceBtn.data('message-title'),
				content: bulkImportAttendanceBtn.data('message-content'),
				type: 'green',
				useBootstrap: false,
				buttons: {
					confirm: {
						text: bulkImportAttendanceBtn.data('submit'),
						btnClass: 'btn-success',
						action: function () {
							bulkImportAttendanceForm.ajaxSubmit({
								beforeSubmit: function(arr, $form, options) {
									return wlsmBeforeSubmit(bulkImportAttendanceBtn);
								},
								success: function(response) {
									if(response.success) {
										wlsmShowSuccessAlert(response.data.message, bulkImportAttendanceFormId);
										toastr.success(response.data.message);
									} else {
										wlsmDisplayFormErrors(response, bulkImportAttendanceFormId);
									}
								},
								error: function(response) {
									wlsmDisplayFormError(response, bulkImportAttendanceFormId, bulkImportAttendanceBtn);
								},
								complete: function(event, xhr, settings) {
									wlsmComplete(bulkImportAttendanceBtn);
								}
							});
						}
					},
					cancel: {
						text: bulkImportAttendanceBtn.data('cancel'),
						action: function () {
							return;
						}
					}
				}
			});
		});

		$(document).on('click', '.wlsm-mark-all-present', function(e) {
			$('.wlsm-attendance-status-input').val(['p']);
		});

		$(document).on('click', '.wlsm-mark-all-absent', function(e) {
			$('.wlsm-attendance-status-input').val(['a']);
		});

		$(document).on('click', '.wlsm-mark-all-holiday', function(e) {
			$('.wlsm-attendance-status-input').val(['h']);
		});

		// Staff: Take attendance.
		$(document).on('click', '#wlsm-take-attendance-btn', function(e) {
			var takeAttendanceBtn = $(this);

			e.preventDefault();
			$.confirm({
				title: takeAttendanceBtn.data('message-title'),
				content: takeAttendanceBtn.data('message-content'),
				type: 'green',
				useBootstrap: false,
				buttons: {
					confirm: {
						text: takeAttendanceBtn.data('submit'),
						btnClass: 'btn-success',
						action: function () {
							takeAttendanceForm.ajaxSubmit({
								beforeSubmit: function(arr, $form, options) {
									return wlsmBeforeSubmit(takeAttendanceBtn);
								},
								success: function(response) {
									if(response.success) {
										wlsmShowSuccessAlert(response.data.message, takeAttendanceFormId);
										toastr.success(response.data.message);
									} else {
										wlsmDisplayFormErrors(response, takeAttendanceFormId);
									}
								},
								error: function(response) {
									wlsmDisplayFormError(response, takeAttendanceFormId, takeAttendanceBtn);
								},
								complete: function(event, xhr, settings) {
									wlsmComplete(takeAttendanceBtn);
								}
							});
						}
					},
					cancel: {
						text: takeAttendanceBtn.data('cancel'),
						action: function () {
							return;
						}
					}
				}
			});
		});

		$('#wlsm_attendance_year_month').Zebra_DatePicker({
			format: 'F Y',
			readonly_element: false,
			show_clear_date: true,
			disable_time_picker: true
		});


		$('input[name="attendance_by"]').change(function (params) {
			$(this).val() === 'subject' ? $('.form-subject-select').show() : $('.form-subject-select').hide() ;
		});
		// var arr = [
		// 	'input[name="attendance_by"]',
		// 	''
		// ];

		// Staff: View attendance.
		var viewAttendanceFormId = '#wlsm-view-attendance-form';
		var viewAttendanceForm = $(viewAttendanceFormId);
		var viewAttendanceBtn = $('#wlsm-view-attendance-btn');

		$(document).on('click', '#wlsm-view-attendance-btn', function(e) {

			var studentsAttendance = $('.wlsm-students-attendance');

			var classId = $('#wlsm_class').val();
			var sectionId = $('#wlsm_section').val();
			var subjectId = $('#wlsm_subject').val();
			var attendance_by = $("input[name='attendance_by']:checked").val();
			var yearMonth = $('#wlsm_attendance_year_month').val();
			var nonce = $(this).data('nonce');

			var data = {};
			data['class_id'] = classId;
			data['section_id'] = sectionId;
			data['attendance_by'] = attendance_by;
			data['year_month'] = yearMonth;
			data['nonce'] = nonce;
			data['action'] = 'wlsm-view-attendance';
			if( attendance_by == 'subject') {
				data['subject_id'] = subjectId;
			}

			if(nonce) {
				$.ajax({
					data: data,
					url: ajaxurl,
					type: 'POST',
					beforeSend: function() {
						return wlsmBeforeSubmit(viewAttendanceBtn);
					},
					success: function(response) {
						if(response.success) {
							studentsAttendance.html(response.data.html);
						} else {
							wlsmDisplayFormErrors(response, viewAttendanceFormId);
						}
					},
					error: function(response) {
						wlsmDisplayFormError(response, viewAttendanceFormId, viewAttendanceBtn);
					},
					complete: function(event, xhr, settings) {
						wlsmComplete(viewAttendanceBtn);
					},
				});
			} else {
				studentsAttendance.html('');
			}
		});

		// Staff: Manage staff attendance.
		var takeStaffAttendanceFormId = '#wlsm-take-staff-attendance-form';
		var takeStaffAttendanceForm = $(takeStaffAttendanceFormId);
		var manageStaffAttendanceBtn = $('#wlsm-manage-staff-attendance-btn');

		$(document).on('click', '#wlsm-manage-staff-attendance-btn', function(e) {
			var staffAttendance = $('.wlsm-staff-attendance');

			var attendanceDate = $('#wlsm_attendance_date').val();
			var nonce = $(this).data('nonce');

			var data = {};
			data['attendance_date'] = attendanceDate;
			data['nonce'] = nonce;
			data['action'] = 'wlsm-manage-staff-attendance';

			if(nonce) {
				$.ajax({
					data: data,
					url: ajaxurl,
					type: 'POST',
					beforeSend: function() {
						return wlsmBeforeSubmit(manageStaffAttendanceBtn);
					},
					success: function(response) {
						if(response.success) {
							staffAttendance.html(response.data.html);
						} else {
							wlsmDisplayFormErrors(response, takeStaffAttendanceFormId);
						}
					},
					error: function(response) {
						wlsmDisplayFormError(response, takeStaffAttendanceFormId, manageStaffAttendanceBtn);
					},
					complete: function(event, xhr, settings) {
						wlsmComplete(manageStaffAttendanceBtn);
					},
				});
			} else {
				staffAttendance.html('');
			}
		});

		// Staff: Take staff attendance.
		$(document).on('click', '#wlsm-take-staff-attendance-btn', function(e) {
			var takeStaffAttendanceBtn = $(this);

			e.preventDefault();
			$.confirm({
				title: takeStaffAttendanceBtn.data('message-title'),
				content: takeStaffAttendanceBtn.data('message-content'),
				type: 'green',
				useBootstrap: false,
				buttons: {
					confirm: {
						text: takeStaffAttendanceBtn.data('submit'),
						btnClass: 'btn-success',
						action: function () {
							takeStaffAttendanceForm.ajaxSubmit({
								beforeSubmit: function(arr, $form, options) {
									return wlsmBeforeSubmit(takeStaffAttendanceBtn);
								},
								success: function(response) {
									if(response.success) {
										wlsmShowSuccessAlert(response.data.message, takeStaffAttendanceFormId);
										toastr.success(response.data.message);
									} else {
										wlsmDisplayFormErrors(response, takeStaffAttendanceFormId);
									}
								},
								error: function(response) {
									wlsmDisplayFormError(response, takeStaffAttendanceFormId, takeStaffAttendanceBtn);
								},
								complete: function(event, xhr, settings) {
									wlsmComplete(takeStaffAttendanceBtn);
								}
							});
						}
					},
					cancel: {
						text: takeStaffAttendanceBtn.data('cancel'),
						action: function () {
							return;
						}
					}
				}
			});
		});

		// Staff: View staff attendance.
		var viewStaffAttendanceFormId = '#wlsm-view-staff-attendance-form';
		var viewStaffAttendanceForm = $(viewStaffAttendanceFormId);
		var viewStaffAttendanceBtn = $('#wlsm-view-staff-attendance-btn');

		$(document).on('click', '#wlsm-view-staff-attendance-btn', function(e) {
			var staffAttendance = $('.wlsm-staff-attendance');

			var yearMonth = $('#wlsm_attendance_year_month').val();
			var nonce = $(this).data('nonce');

			var data = {};
			data['year_month'] = yearMonth;
			data['nonce'] = nonce;
			data['action'] = 'wlsm-view-staff-attendance';

			if(nonce) {
				$.ajax({
					data: data,
					url: ajaxurl,
					type: 'POST',
					beforeSend: function() {
						return wlsmBeforeSubmit(viewStaffAttendanceBtn);
					},
					success: function(response) {
						if(response.success) {
							staffAttendance.html(response.data.html);
						} else {
							wlsmDisplayFormErrors(response, viewStaffAttendanceFormId);
						}
					},
					error: function(response) {
						wlsmDisplayFormError(response, viewStaffAttendanceFormId, viewStaffAttendanceBtn);
					},
					complete: function(event, xhr, settings) {
						wlsmComplete(viewStaffAttendanceBtn);
					},
				});
			} else {
				staffAttendance.html('');
			}
		});

		// Staff: Staff Leave Requests Table.
		var staffLeaveRequestsTable = $('#wlsm-staff-leave-request-table');
		wlsmInitializeTable(staffLeaveRequestsTable, { action: 'wlsm-fetch-staff-leave-requests' });

		// Staff: Submit leave request.
		var submitLeaveRequestFormId = '#wlsm-submit-staff-leave-request-form';
		var submitLeaveRequestForm = $(submitLeaveRequestFormId);
		var submitLeaveRequestBtn = $('#wlsm-submit-staff-leave-request-btn');
		$(document).on('click', '#wlsm-submit-staff-leave-request-btn', function(e) {
			e.preventDefault();
			var confirmMessage = $(this).data('confirm');
			if(confirm(confirmMessage)) {
				submitLeaveRequestForm.ajaxSubmit({
					beforeSubmit: function(arr, $form, options) {
						return wlsmBeforeSubmit(submitLeaveRequestBtn);
					},
					success: function(response) {
						if(response.success) {
							wlsmShowSuccessAlert(response.data.message, submitLeaveRequestFormId);
							toastr.success(response.data.message);
							if(response.data.hasOwnProperty('reset') && response.data.reset) {
								$('#wlsm_description').val('');
								$('#wlsm_leave_start_date').val('');
								$('#wlsm_leave_end_date').val('');
							}
							staffLeaveRequestsTable.DataTable().ajax.reload(null, false);
						} else {
							wlsmDisplayFormErrors(response, submitLeaveRequestFormId);
						}
					},
					error: function(response) {
						wlsmDisplayFormError(response, submitLeaveRequestFormId, submitLeaveRequestBtn);
						window.location.reload();
					},
					complete: function(event, xhr, settings) {
						wlsmComplete(submitLeaveRequestBtn);
					}
				});
			}
		});

		// Staff: Transferred to table.
		var transferredToSchoolTable = $('#wlsm-transferred-to-school-table');
		wlsmInitializeTable(transferredToSchoolTable, { action: 'wlsm-fetch-transferred-to-school' });

		// Staff: Get transferred to other school note.
		$(document).on('click', '.wlsm-view-transferred-to-note', function(event) {
			var element = $(this);
			var studentId = element.data('transferred-to');
			var title = element.data('message-title');
			var nonce = element.data('nonce');

			var data = {};
			data['student_id'] = studentId;
			data['view-transferred-to-note-' + studentId] = nonce;
			data['action'] = 'wlsm-view-transferred-to-note';

			$.dialog({
				title: title,
				content: function() {
					var self = this;
					return $.ajax({
						data: data,
						url: ajaxurl,
						type: 'POST',
						success: function(res) {
							self.setContent(res.data);
						}
					});
				},
				theme: 'bootstrap',
				columnClass: 'medium',
			});
		});

		// Staff: Delete transferred to other school record.
		$(document).on('click', '.wlsm-delete-transferred-to', function(event) {
			event.preventDefault();
			var studentId = $(this).data('transferred-to');
			var nonce = $(this).data('nonce');
			var data = "student_id=" + studentId + "&delete-transferred-to-" + studentId + "=" + nonce + "&action=wlsm-delete-transferred-to";
			var performActions = function() {
				transferredToSchoolTable.DataTable().ajax.reload(null, false);
			}
			wlsmAction(event, this, data, performActions);
		});

		// Staff: Transferred from table.
		var transferredFromSchoolTable = $('#wlsm-transferred-from-school-table');
		wlsmInitializeTable(transferredFromSchoolTable, { action: 'wlsm-fetch-transferred-from-school' });

		// Staff: Get transferred from other school note.
		$(document).on('click', '.wlsm-view-transferred-from-note', function(event) {
			var element = $(this);
			var studentId = element.data('transferred-from');
			var title = element.data('message-title');
			var nonce = element.data('nonce');

			var data = {};
			data['student_id'] = studentId;
			data['view-transferred-from-note-' + studentId] = nonce;
			data['action'] = 'wlsm-view-transferred-from-note';

			$.dialog({
				title: title,
				content: function() {
					var self = this;
					return $.ajax({
						data: data,
						url: ajaxurl,
						type: 'POST',
						success: function(res) {
							self.setContent(res.data);
						}
					});
				},
				theme: 'bootstrap',
				columnClass: 'medium',
			});
		});

		// Staff: Delete transferred from other school record.
		$(document).on('click', '.wlsm-delete-transferred-from', function(event) {
			event.preventDefault();
			var studentId = $(this).data('transferred-from');
			var nonce = $(this).data('nonce');
			var data = "student_id=" + studentId + "&delete-transferred-from-" + studentId + "=" + nonce + "&action=wlsm-delete-transferred-from";
			var performActions = function() {
				transferredFromSchoolTable.DataTable().ajax.reload(null, false);
			}
			wlsmAction(event, this, data, performActions);
		});

		// Staff: Books Table.
		var booksTable = $('#wlsm-books-table');
		wlsmInitializeTable(booksTable, { action: 'wlsm-fetch-books' });

		// Staff: Save book.
		var saveBookFormId = '#wlsm-save-book-form';
		var saveBookForm = $(saveBookFormId);
		var saveBookBtn = $('#wlsm-save-book-btn');
		saveBookForm.ajaxForm({
			beforeSubmit: function(arr, $form, options) {
				return wlsmBeforeSubmit(saveBookBtn);
			},
			success: function(response) {
				if(response.success) {
					wlsmShowSuccessAlert(response.data.message, saveBookFormId);
					toastr.success(response.data.message);
					if(response.data.hasOwnProperty('reset') && response.data.reset) {
						saveBookForm[0].reset();
					} else {
						$('.wlsm-section-heading-box').load(location.href + " " + '.wlsm-section-heading', function () {});
					}
				} else {
					wlsmDisplayFormErrors(response, saveBookFormId);
				}
			},
			error: function(response) {
				wlsmDisplayFormError(response, saveBookFormId, saveBookBtn);
			},
			complete: function(event, xhr, settings) {
				wlsmComplete(saveBookBtn);
			}
		});

		// Staff: Delete book.
		$(document).on('click', '.wlsm-delete-book', function(event) {
			var bookId = $(this).data('book');
			var nonce = $(this).data('nonce');
			var data = "book_id=" + bookId + "&delete-book-" + bookId + "=" + nonce + "&action=wlsm-delete-book";
			var performActions = function() {
				booksTable.DataTable().ajax.reload(null, false);
			}
			wlsmAction(event, this, data, performActions);
		});

		// Return date.
		$('#wlsm_return_date').Zebra_DatePicker({
			format: wlsmdateformat,
			readonly_element: false,
			show_clear_date: true,
			disable_time_picker: true
		});

		// Staff: Issue book (multi-student).
		var issueBookFormId = '#wlsm-issue-book-form';
		var issueBookForm = $(issueBookFormId);
		var issueBookBtn = $('#wlsm-issue-book-btn');

		function wlsmRecalcIssueBookSummary() {
			if (!issueBookForm.length) {
				return;
			}
			var available = parseInt(issueBookForm.data('available'), 10) || 0;
			var selected = 0;
			var totalQty = 0;
			issueBookForm.find('.wlsm-issue-student-check:checked').each(function() {
				selected++;
				var qtyInput = $(this).closest('tr').find('.wlsm-issue-student-qty');
				var qty = parseInt(qtyInput.val(), 10) || 1;
				totalQty += qty;
			});
			$('#wlsm-issue-selected-count').text(selected);
			$('#wlsm-issue-total-qty').text(totalQty);
			$('#wlsm-issue-remaining-qty').text(Math.max(0, available - totalQty));
			if (selected > 0) {
				$('.wlsm-issue-book-summary').removeClass('d-none');
			} else {
				$('.wlsm-issue-book-summary').addClass('d-none');
			}
		}

		$(document).on('change', '#wlsm-issue-book-form .wlsm-issue-student-check, #wlsm-issue-book-form #wlsm-select-all', function() {
			wlsmRecalcIssueBookSummary();
		});
		$(document).on('input change', '#wlsm-issue-book-form .wlsm-issue-student-qty', function() {
			wlsmRecalcIssueBookSummary();
		});

		function wlsmInitIssueStudentDatePickers(scope) {
			var $scope = scope ? $(scope) : $(document);
			$scope.find('.wlsm-issue-student-date-issued').each(function() {
				var $input = $(this);
				if ($input.data('Zebra_DatePicker')) {
					try {
						$input.data('Zebra_DatePicker').destroy();
					} catch (err) {}
				}
				$input.Zebra_DatePicker({
					format: wlsmdateformat,
					readonly_element: false,
					show_clear_date: true,
					disable_time_picker: true
				});
			});
		}

		$(document).on('click', '#wlsm-manage-issue-book-students-btn', function(e) {
			e.preventDefault();
			var btn = $(this);
			var container = $('.wlsm-issue-book-students');
			var data = {
				class_id: $('#wlsm_class').val(),
				section_id: $('#wlsm_section').val(),
				book_id: $('input[name="book_id"]').val(),
				default_date_issued: $('#wlsm_default_date_issued').val(),
				nonce: btn.data('nonce'),
				action: 'wlsm-manage-issue-book-students'
			};
			$.ajax({
				data: data,
				url: ajaxurl,
				type: 'POST',
				beforeSend: function() {
					return wlsmBeforeSubmit(btn);
				},
				success: function(response) {
					if (response.success) {
						container.html(response.data.html);
						if (typeof response.data.available !== 'undefined') {
							issueBookForm.data('available', response.data.available);
							$('#wlsm-book-available-qty').text(response.data.available);
						}
						wlsmInitIssueStudentDatePickers(container);
						wlsmRecalcIssueBookSummary();
					} else {
						wlsmDisplayFormErrors(response, issueBookFormId);
					}
				},
				error: function(response) {
					wlsmDisplayFormError(response, issueBookFormId, btn);
				},
				complete: function() {
					wlsmComplete(btn);
				}
			});
		});

		// Apply default date issued to all loaded student rows.
		$(document).on('change', '#wlsm_default_date_issued', function() {
			var defaultDate = $(this).val();
			if (!defaultDate) {
				return;
			}
			$('.wlsm-issue-student-date-issued').val(defaultDate);
		});

		$(document).on('click', '#wlsm-issue-book-btn', function(e) {
			var issueBookBtn = $(this);

			e.preventDefault();
			if (issueBookForm.find('.wlsm-issue-student-check:checked').length < 1) {
				toastr.error('Please select at least one student.');
				return;
			}
			var missingDate = false;
			issueBookForm.find('.wlsm-issue-student-check:checked').each(function() {
				var dateVal = $(this).closest('tr').find('.wlsm-issue-student-date-issued').val();
				if (!dateVal) {
					missingDate = true;
					return false;
				}
			});
			if (missingDate) {
				toastr.error('Please provide Date Issued for each selected student.');
				return;
			}
			$.confirm({
				title: issueBookBtn.data('message-title'),
				content: issueBookBtn.data('message-content'),
				type: 'blue',
				useBootstrap: false,
				buttons: {
					confirm: {
						text: issueBookBtn.data('submit'),
						btnClass: 'btn-primary',
						action: function () {
							issueBookForm.ajaxSubmit({
								beforeSubmit: function(arr, $form, options) {
									return wlsmBeforeSubmit(issueBookBtn);
								},
								success: function(response) {
									if(response.success) {
										wlsmShowSuccessAlert(response.data.message, issueBookFormId);
										toastr.success(response.data.message);
										if(response.data.hasOwnProperty('reload') && response.data.reload) {
											window.location.reload();
										} else {
											issueBookForm[0].reset();
											$('.wlsm-issue-book-students').html('');
											wlsmRecalcIssueBookSummary();
										}
									} else {
										wlsmDisplayFormErrors(response, issueBookFormId);
									}
								},
								error: function(response) {
									wlsmDisplayFormError(response, issueBookFormId, issueBookBtn);
								},
								complete: function(event, xhr, settings) {
									wlsmComplete(issueBookBtn);
								}
							});
						}
					},
					cancel: {
						text: issueBookBtn.data('cancel'),
						action: function () {
							return;
						}
					}
				}
			});
		});

		// Staff: Books Issued Table.
		var booksIssuedTable = $('#wlsm-books-issued-table');
		var booksIssuedStatusFilter = '';
		wlsmInitializeTable(booksIssuedTable, function(d) {
			d.action = 'wlsm-fetch-books-issued';
			d.status_filter = booksIssuedStatusFilter;
			return d;
		});

		$(document).on('click', '.wlsm-books-issued-filter', function() {
			var btn = $(this);
			booksIssuedStatusFilter = btn.data('filter') || '';
			$('.wlsm-books-issued-filter').removeClass('active btn-primary').addClass('btn-outline-primary');
			btn.removeClass('btn-outline-primary btn-outline-danger btn-outline-success').addClass('active btn-primary');
			if (booksIssuedTable.length && $.fn.DataTable.isDataTable(booksIssuedTable)) {
				booksIssuedTable.DataTable().ajax.reload();
			}
		});

		// Staff: Delete book issued.
		$(document).on('click', '.wlsm-delete-book-issued', function(event) {
			var bookIssuedId = $(this).data('book-issued');
			var nonce = $(this).data('nonce');
			var data = "book_issued_id=" + bookIssuedId + "&delete-book-issued-" + bookIssuedId + "=" + nonce + "&action=wlsm-delete-book-issued";
			var performActions = function() {
				booksIssuedTable.DataTable().ajax.reload(null, false);
			}
			wlsmAction(event, this, data, performActions);
		});

		// Staff: Mark issued book as returned.
		$(document).on('click', '.wlsm-mark-book-as-returned', function(event) {
			var bookIssuedId = $(this).data('book-issued');
			var nonce = $(this).data('nonce');
			var data = "book_issued_id=" + bookIssuedId + "&mark-book-as-returned-" + bookIssuedId + "=" + nonce + "&action=wlsm-mark-book-as-returned";
			var performActions = function() {
				booksIssuedTable.DataTable().ajax.reload(null, false);
			}
			wlsmAction(event, this, data, performActions, 'green');
		});

		// Staff: Renew book.
		$(document).on('click', '.wlsm-renew-book', function(event) {
			var bookIssuedId = $(this).data('book-issued');
			var nonce = $(this).data('nonce');
			var data = "book_issued_id=" + bookIssuedId + "&renew-book-" + bookIssuedId + "=" + nonce + "&action=wlsm-renew-book";
			var performActions = function() {
				booksIssuedTable.DataTable().ajax.reload(null, false);
			}
			wlsmAction(event, this, data, performActions, 'blue');
		});

		// Staff: Mark lost.
		$(document).on('click', '.wlsm-mark-book-lost', function(event) {
			var bookIssuedId = $(this).data('book-issued');
			var nonce = $(this).data('nonce');
			var data = "book_issued_id=" + bookIssuedId + "&mark-book-lost-" + bookIssuedId + "=" + nonce + "&issue_status=lost&action=wlsm-mark-book-lost-or-damaged";
			var performActions = function() {
				booksIssuedTable.DataTable().ajax.reload(null, false);
			}
			wlsmAction(event, this, data, performActions, 'orange');
		});

		// Staff: Mark damaged.
		$(document).on('click', '.wlsm-mark-book-damaged', function(event) {
			var bookIssuedId = $(this).data('book-issued');
			var nonce = $(this).data('nonce');
			var data = "book_issued_id=" + bookIssuedId + "&mark-book-damaged-" + bookIssuedId + "=" + nonce + "&issue_status=damaged&action=wlsm-mark-book-lost-or-damaged";
			var performActions = function() {
				booksIssuedTable.DataTable().ajax.reload(null, false);
			}
			wlsmAction(event, this, data, performActions, 'orange');
		});

		// Staff: Send library due reminders.
		$(document).on('click', '#wlsm-send-library-due-reminders-btn', function(event) {
			event.preventDefault();
			var btn = $(this);
			$.confirm({
				title: 'Confirm!',
				content: 'Send due reminders for books due soon?',
				type: 'blue',
				useBootstrap: false,
				buttons: {
					confirm: {
						text: 'Send',
						btnClass: 'btn-primary',
						action: function () {
							$.ajax({
								url: ajaxurl,
								type: 'POST',
								data: {
									action: 'wlsm-send-library-due-reminders',
									nonce: btn.data('nonce')
								},
								beforeSend: function() {
									return wlsmBeforeSubmit(btn);
								},
								success: function(response) {
									if (response.success) {
										toastr.success(response.data.message);
									} else {
										toastr.error(response.data);
									}
								},
								complete: function() {
									wlsmComplete(btn);
								}
							});
						}
					},
					cancel: {
						text: 'Cancel'
					}
				}
			});
		});

		// Staff: Library Cards Table.
		var libraryCardsTable = $('#wlsm-library-cards-table');
		wlsmInitializeTable(libraryCardsTable, { action: 'wlsm-fetch-library-cards' });

		// Staff: Manage library cards.
		var manageLibraryCardsFormId = '#wlsm-issue-library-cards-form';
		var manageLibraryCardsForm = $(manageLibraryCardsFormId);
		var manageLibraryCardsBtn = $('#wlsm-manage-library-cards-btn');

		$(document).on('click', '#wlsm-manage-library-cards-btn', function(e) {
			var studentsLibraryCards = $('.wlsm-students-library-cards');

			var classId = $('#wlsm_class').val();
			var sectionId = $('#wlsm_section').val();
			var dateIssued = $('#wlsm_date_issued').val();
			var nonce = $(this).data('nonce');

			var data = {};
			data['class_id'] = classId;
			data['section_id'] = sectionId;
			data['date_issued'] = dateIssued;
			data['nonce'] = nonce;
			data['action'] = 'wlsm-manage-library-cards';

			if(nonce) {
				$.ajax({
					data: data,
					url: ajaxurl,
					type: 'POST',
					beforeSend: function() {
						return wlsmBeforeSubmit(manageLibraryCardsBtn);
					},
					success: function(response) {
						if(response.success) {
							studentsLibraryCards.html(response.data.html);
						} else {
							wlsmDisplayFormErrors(response, manageLibraryCardsFormId);
						}
					},
					error: function(response) {
						wlsmDisplayFormError(response, manageLibraryCardsFormId, manageLibraryCardsBtn);
					},
					complete: function(event, xhr, settings) {
						wlsmComplete(manageLibraryCardsBtn);
					},
				});
			} else {
				studentsLibraryCards.html('');
			}
		});

		// Staff: Issue library cards.
		$(document).on('click', '#wlsm-issue-library-cards-btn', function(e) {
			var manageLibraryCardsBtn = $(this);

			e.preventDefault();
			$.confirm({
				title: manageLibraryCardsBtn.data('message-title'),
				content: manageLibraryCardsBtn.data('message-content'),
				type: 'green',
				useBootstrap: false,
				buttons: {
					confirm: {
						text: manageLibraryCardsBtn.data('submit'),
						btnClass: 'btn-success',
						action: function () {
							manageLibraryCardsForm.ajaxSubmit({
								beforeSubmit: function(arr, $form, options) {
									return wlsmBeforeSubmit(manageLibraryCardsBtn);
								},
								success: function(response) {
									if(response.success) {
										$('.wlsm-students-library-cards-box').load(location.href + " " + '.wlsm-students-library-cards', function () {});
										wlsmShowSuccessAlert(response.data.message, manageLibraryCardsFormId);
										toastr.success(response.data.message);
									} else {
										wlsmDisplayFormErrors(response, manageLibraryCardsFormId);
									}
								},
								error: function(response) {
									wlsmDisplayFormError(response, manageLibraryCardsFormId, manageLibraryCardsBtn);
								},
								complete: function(event, xhr, settings) {
									wlsmComplete(manageLibraryCardsBtn);
								}
							});
						}
					},
					cancel: {
						text: manageLibraryCardsBtn.data('cancel'),
						action: function () {
							return;
						}
					}
				}
			});
		});

		// Staff: Delete issued library card.
		$(document).on('click', '.wlsm-delete-library-card', function(event) {
			var libraryCardId = $(this).data('library-card');
			var nonce = $(this).data('nonce');
			var data = "library_card_id=" + libraryCardId + "&delete-library-card-" + libraryCardId + "=" + nonce + "&action=wlsm-delete-library-card";
			var performActions = function() {
				libraryCardsTable.DataTable().ajax.reload(null, false);
			}
			wlsmAction(event, this, data, performActions);
		});

		// Staff: Print library card.
		$(document).on('click', '.wlsm-print-library-card', function(event) {
			var element = $(this);
			var libraryCardId = element.data('library-card');
			var title = element.data('message-title');
			var nonce = element.data('nonce');

			var data = {};
			data['library_card_id'] = libraryCardId;
			data['print-library-card-' + libraryCardId] = nonce;
			data['action'] = 'wlsm-print-library-card';

			$.dialog({
				title: title,
				content: function() {
					var self = this;
					return $.ajax({
						data: data,
						url: ajaxurl,
						type: 'POST',
						success: function(res) {
							self.setContent(res.data.html);
						}
					});
				},
				theme: 'bootstrap',
				useBootstrap: false,
				columnClass: 'large',
				backgroundDismiss: true
			});
		});

		// Staff: View library card.
		$(document).on('click', '.wlsm-view-library-card', function() {
			var element = $(this);
			var studentsSelected = $("#wlsm_student :selected");
			var length = studentsSelected.length;
			var studentId = studentsSelected.val();
			var title = element.data('message-title');
			var nonce = element.data('nonce');
			var onlyOneStudent = element.data('only-one-student');

			if((1 === length) && studentId && nonce) {
				var data = {};
				data['student_id'] = studentId;
				data['view-library-card'] = nonce;
				data['action'] = 'wlsm-view-library-card';

				$.dialog({
					title: title,
					content: function() {
						var self = this;
						return $.ajax({
							data: data,
							url: ajaxurl,
							type: 'POST',
							success: function(res) {
								if(res.success) {
									self.setContent(res.data.html);
								} else {
									self.setContent('<div class="text-danger wlsm-font-bold">' + res.data + '</div>');
								}
							}
						});
					},
					theme: 'bootstrap',
					columnClass: 'large',
					containerFluid: true,
					backgroundDismiss: true
				});
			} else {
				toastr.error(onlyOneStudent);
			}
		});

		// Staff: hostels Table.
		var hostelsTable = $('#wlsm-hostels-table');
		wlsmInitializeTable(hostelsTable, { action: 'wlsm-fetch-hostels' });

		// Staff: Delete hostel.
		$(document).on('click', '.wlsm-delete-hostel', function(event) {
			var hostelId = $(this).data('hostel');
			var nonce = $(this).data('nonce');
			var data = "hostel_id=" + hostelId + "&delete-hostel-" + hostelId + "=" + nonce + "&action=wlsm-delete-hostel";
			var performActions = function() {
				hostelsTable.DataTable().ajax.reload(null, false);
			}
			wlsmAction(event, this, data, performActions);
		});

		// Staff: Save hostel.
		var saveHostelFormId = '#wlsm-save-hostel-form';
		var saveHostelForm = $(saveHostelFormId);
		var saveHostelBtn = $('#wlsm-save-hostel-btn');
		saveHostelForm.ajaxForm({
			beforeSubmit: function(arr, $form, options) {
				return wlsmBeforeSubmit(saveHostelBtn);
			},
			success: function(response) {
				if(response.success) {
					wlsmShowSuccessAlert(response.data.message, saveHostelFormId);
					toastr.success(response.data.message);
					if(response.data.hasOwnProperty('reset') && response.data.reset) {
						saveHostelForm[0].reset();
					} else {
						$('.wlsm-section-heading-box').load(location.href + " " + '.wlsm-section-heading', function () {});
					}
				} else {
					wlsmDisplayFormErrors(response, saveHostelFormId);
				}
			},
			error: function(response) {
				wlsmDisplayFormError(response, saveHostelFormId, saveHostelBtn);
			},
			complete: function(event, xhr, settings) {
				wlsmComplete(saveHostelBtn);
			}
		});

		// Staff: Save room.
		var saveRoomFormId = '#wlsm-save-room-form';
		var saveRoomForm = $(saveRoomFormId);
		var saveRoomBtn = $('#wlsm-save-room-btn');
		saveRoomForm.ajaxForm({
			beforeSubmit: function(arr, $form, options) {
				return wlsmBeforeSubmit(saveRoomBtn);
			},
			success: function(response) {
				if(response.success) {
					wlsmShowSuccessAlert(response.data.message, saveRoomFormId);
					toastr.success(response.data.message);
					if(response.data.hasOwnProperty('reset') && response.data.reset) {
						saveRoomForm[0].reset();
					} else {
						$('.wlsm-section-heading-box').load(location.href + " " + '.wlsm-section-heading', function () {});
					}
				} else {
					wlsmDisplayFormErrors(response, saveRoomFormId);
				}
			},
			error: function(response) {
				wlsmDisplayFormError(response, saveRoomFormId, saveRoomBtn);
			},
			complete: function(event, xhr, settings) {
				wlsmComplete(saveRoomBtn);
			}
		});

		// Staff: rooms Table.
		var roomsTable = $('#wlsm-rooms-table');
		wlsmInitializeTable(roomsTable, { action: 'wlsm-fetch-rooms' });

		// Staff: Delete room.
		$(document).on('click', '.wlsm-delete-room', function(event) {
			var roomId = $(this).data('room');
			var nonce = $(this).data('nonce');
			var data = "room_id=" + roomId + "&delete-room-" + roomId + "=" + nonce + "&action=wlsm-delete-room";
			var performActions = function() {
				roomsTable.DataTable().ajax.reload(null, false);
			}
			wlsmAction(event, this, data, performActions);
		});

		// Staff: beds Table.
		var bedsTable = $('#wlsm-beds-table');
		wlsmInitializeTable(bedsTable, { action: 'wlsm-fetch-beds' });

		// Staff: Save bed.
		var saveBedFormId = '#wlsm-save-bed-form';
		var saveBedForm = $(saveBedFormId);
		var saveBedBtn = $('#wlsm-save-bed-btn');
		saveBedForm.ajaxForm({
			beforeSubmit: function(arr, $form, options) {
				return wlsmBeforeSubmit(saveBedBtn);
			},
			success: function(response) {
				if(response.success) {
					wlsmShowSuccessAlert(response.data.message, saveBedFormId);
					toastr.success(response.data.message);
					if(response.data.hasOwnProperty('reset') && response.data.reset) {
						saveBedForm[0].reset();
					}
				} else {
					wlsmDisplayFormErrors(response, saveBedFormId);
				}
			},
			error: function(response) {
				wlsmDisplayFormError(response, saveBedFormId, saveBedBtn);
			},
			complete: function(event, xhr, settings) {
				wlsmComplete(saveBedBtn);
			}
		});

		// Staff: Delete bed.
		$(document).on('click', '.wlsm-delete-bed', function(event) {
			var bedId = $(this).data('bed');
			var nonce = $(this).data('nonce');
			var data = "bed_id=" + bedId + "&delete-bed-" + bedId + "=" + nonce + "&action=wlsm-delete-bed";
			var performActions = function() {
				bedsTable.DataTable().ajax.reload(null, false);
			}
			wlsmAction(event, this, data, performActions);
		});

		// Staff: stops Table.
		var stopsTable = $('#wlsm-stops-table');
		wlsmInitializeTable(stopsTable, { action: 'wlsm-fetch-stops' });

		// Staff: Save stop.
		var saveStopFormId = '#wlsm-save-stop-form';
		var saveStopForm = $(saveStopFormId);
		var saveStopBtn = $('#wlsm-save-stop-btn');
		saveStopForm.ajaxForm({
			beforeSubmit: function(arr, $form, options) {
				return wlsmBeforeSubmit(saveStopBtn);
			},
			success: function(response) {
				if(response.success) {
					wlsmShowSuccessAlert(response.data.message, saveStopFormId);
					toastr.success(response.data.message);
					if(response.data.hasOwnProperty('reset') && response.data.reset) {
						saveStopForm[0].reset();
					}
				} else {
					wlsmDisplayFormErrors(response, saveStopFormId);
				}
			},
			error: function(response) {
				wlsmDisplayFormError(response, saveStopFormId, saveStopBtn);
			},
			complete: function(event, xhr, settings) {
				wlsmComplete(saveStopBtn);
			}
		});

		// Staff: Delete stop.
		$(document).on('click', '.wlsm-delete-stop', function(event) {
			var stopId = $(this).data('stop');
			var nonce = $(this).data('nonce');
			var data = "stop_id=" + stopId + "&delete-stop-" + stopId + "=" + nonce + "&action=wlsm-delete-stop";
			var performActions = function() {
				stopsTable.DataTable().ajax.reload(null, false);
			}
			wlsmAction(event, this, data, performActions);
		});


		// Staff: Vehicles Table.
		var vehiclesTable = $('#wlsm-vehicles-table');
		wlsmInitializeTable(vehiclesTable, { action: 'wlsm-fetch-vehicles' });

		// Staff: Save vehicle.
		var saveVehicleFormId = '#wlsm-save-vehicle-form';
		var saveVehicleForm = $(saveVehicleFormId);
		var saveVehicleBtn = $('#wlsm-save-vehicle-btn');
		saveVehicleForm.ajaxForm({
			beforeSubmit: function(arr, $form, options) {
				return wlsmBeforeSubmit(saveVehicleBtn);
			},
			success: function(response) {
				if(response.success) {
					wlsmShowSuccessAlert(response.data.message, saveVehicleFormId);
					toastr.success(response.data.message);
					if(response.data.hasOwnProperty('reset') && response.data.reset) {
						saveVehicleForm[0].reset();
					} else {
						$('.wlsm-section-heading-box').load(location.href + " " + '.wlsm-section-heading', function () {});
					}
				} else {
					wlsmDisplayFormErrors(response, saveVehicleFormId);
				}
			},
			error: function(response) {
				wlsmDisplayFormError(response, saveVehicleFormId, saveVehicleBtn);
			},
			complete: function(event, xhr, settings) {
				wlsmComplete(saveVehicleBtn);
			}
		});

		// Staff: Delete vehicle.
		$(document).on('click', '.wlsm-delete-vehicle', function(event) {
			var vehicleId = $(this).data('vehicle');
			var nonce = $(this).data('nonce');
			var data = "vehicle_id=" + vehicleId + "&delete-vehicle-" + vehicleId + "=" + nonce + "&action=wlsm-delete-vehicle";
			var performActions = function() {
				vehiclesTable.DataTable().ajax.reload(null, false);
			}
			wlsmAction(event, this, data, performActions);
		});

		// Staff: Routes Table.
		var routesTable = $('#wlsm-routes-table');
		wlsmInitializeTable(routesTable, { action: 'wlsm-fetch-routes' });

		// Staff: Save route.
		var saveRouteFormId = '#wlsm-save-route-form';
		var saveRouteForm = $(saveRouteFormId);
		var saveRouteBtn = $('#wlsm-save-route-btn');
		saveRouteForm.ajaxForm({
			beforeSubmit: function(arr, $form, options) {
				return wlsmBeforeSubmit(saveRouteBtn);
			},
			success: function(response) {
				if(response.success) {
					wlsmShowSuccessAlert(response.data.message, saveRouteFormId);
					toastr.success(response.data.message);
					if(response.data.hasOwnProperty('reset') && response.data.reset) {
						saveRouteForm[0].reset();
						var selectPicker = $('.selectpicker');
						selectPicker.selectpicker('refresh');
					} else {
						$('.wlsm-section-heading-box').load(location.href + " " + '.wlsm-section-heading', function () {});
					}
				} else {
					wlsmDisplayFormErrors(response, saveRouteFormId);
				}
			},
			error: function(response) {
				wlsmDisplayFormError(response, saveRouteFormId, saveRouteBtn);
			},
			complete: function(event, xhr, settings) {
				wlsmComplete(saveRouteBtn);
			}
		});

		// Staff: Delete route.
		$(document).on('click', '.wlsm-delete-route', function(event) {
			var routeId = $(this).data('route');
			var nonce = $(this).data('nonce');
			var data = "route_id=" + routeId + "&delete-route-" + routeId + "=" + nonce + "&action=wlsm-delete-route";
			var performActions = function() {
				routesTable.DataTable().ajax.reload(null, false);
			}
			wlsmAction(event, this, data, performActions);
		});

		// Staff: Get transport report.
		var getTransportReportFormId = '#wlsm-get-transport-report-form';
		var getTransportReportForm = $(getTransportReportFormId);
		var getTransportReportBtn = $('#wlsm-get-transport-report-btn');

		$(document).on('click', '#wlsm-get-transport-report-btn', function(e) {
			var studentsTransport = $('.wlsm-students-transport');

			var classId = $('#wlsm_class').val();
			var sectionId = $('#wlsm_section').val();
			var routeId = $('#wlsm_route').val();
			var vehicleId = $('#wlsm_vehicle').val();
			var nonce = $(this).data('nonce');

			var data = {};
			data['class_id'] = classId;
			data['section_id'] = sectionId;
			data['route_id'] = routeId;
			data['vehicle_id'] = vehicleId;
			data['nonce'] = nonce;
			data['action'] = 'wlsm-get-transport-report';

			if(nonce) {
				$.ajax({
					data: data,
					url: ajaxurl,
					type: 'POST',
					beforeSend: function() {
						return wlsmBeforeSubmit(getTransportReportBtn);
					},
					success: function(response) {
						if(response.success) {
							studentsTransport.html(response.data.html);
							$('#wlsm-students-transport-table').DataTable({
								'aaSorting': [],
								'responsive': true,
								'lengthMenu': [25, 50, 100, 200],
								'lengthChange': false,
								'dom': 'lBfrtip',
								'select': true,
								'buttons': [
									'pageLength',
									{
										'extend': 'excel',
										'exportOptions': {
											'columns': [0, 1, 2, 3, 4, 5, 6, 7, 8],
											'modifier': {
												'selected': null
											}
										}
									},
									{
										'extend': 'csv',
										'exportOptions': {
											'columns': [0, 1, 2, 3, 4, 5, 6, 7, 8],
											'modifier': {
												'selected': null
											}
										}
									}
								]
							});
						} else {
							wlsmDisplayFormErrors(response, getTransportReportFormId);
						}
					},
					error: function(response) {
						wlsmDisplayFormError(response, getTransportReportFormId, getTransportReportBtn);
					},
					complete: function(event, xhr, settings) {
						wlsmComplete(getTransportReportBtn);
					},
				});
			} else {
				studentsTransport.html('');
			}
		});

		// Staff: Logs Table.
		var logsTable = $('#wlsm-logs-table');
		wlsmInitializeTable(logsTable, { action: 'wlsm-fetch-logs' }, true);

		// Staff: Student Leaves Table.
		var studentLeavesTable = $('#wlsm-student-leaves-table');
		wlsmInitializeTable(studentLeavesTable, { action: 'wlsm-fetch-student-leaves' });

		// Leave start date.
		$('#wlsm_leave_start_date').Zebra_DatePicker({
			format: wlsmdateformat,
			readonly_element: false,
			show_clear_date: true,
			disable_time_picker: true,
			direction: true,
			pair: $('#wlsm_leave_end_date')
		});

		// Leave end date.
		$('#wlsm_leave_end_date').Zebra_DatePicker({
			format: wlsmdateformat,
			readonly_element: false,
			show_clear_date: true,
			disable_time_picker: true,
			direction: 1
		});

		// Leave for single or multiple days.
		var leaveEndDate = $('.wlsm_leave_end_date');
		var multipleDays = $('input[type="radio"][name="multiple_days"]:checked').val();
		if('1' === multipleDays) {
			leaveEndDate.show();
		} else {
			leaveEndDate.hide();
		}

		$(document).on('change', 'input[type="radio"][name="multiple_days"]', function() {
			var multipleDays = this.value;
			var leaveStartDate = $('#wlsm_leave_start_date');
			var leaveStartDateLabel = $('label[for="wlsm_leave_start_date"]');
			if('1' === multipleDays) {
				leaveStartDateLabel.html(leaveStartDate.data('multiple'));
				leaveStartDate.attr('placeholder', leaveStartDate.data('multiple'));
				leaveEndDate.fadeIn();
			} else {
				leaveStartDateLabel.html(leaveStartDate.data('single'));
				leaveStartDate.attr('placeholder', leaveStartDate.data('single'));
				leaveEndDate.fadeOut();
			}
		});

		// Staff: Save student leave.
		var saveStudentLeaveFormId = '#wlsm-save-student-leave-form';
		var saveStudentLeaveForm = $(saveStudentLeaveFormId);
		var saveStudentLeaveBtn = $('#wlsm-save-student-leave-btn');
		saveStudentLeaveForm.ajaxForm({
			beforeSubmit: function(arr, $form, options) {
				return wlsmBeforeSubmit(saveStudentLeaveBtn);
			},
			success: function(response) {
				if(response.success) {
					wlsmShowSuccessAlert(response.data.message, saveStudentLeaveFormId);
					toastr.success(response.data.message);
					if(response.data.hasOwnProperty('reset') && response.data.reset) {
						$('#wlsm_description').val('');
						$('#wlsm_leave_start_date').val('');
						$('#wlsm_leave_end_date').val('');
						var selectPicker = $('.selectpicker');
						selectPicker.selectpicker('refresh');
					}
				} else {
					wlsmDisplayFormErrors(response, saveStudentLeaveFormId);
				}
			},
			error: function(response) {
				wlsmDisplayFormError(response, saveStudentLeaveFormId, saveStudentLeaveBtn);
			},
			complete: function(event, xhr, settings) {
				wlsmComplete(saveStudentLeaveBtn);
			}
		});

		// Staff: Delete student leave.
		$(document).on('click', '.wlsm-delete-student-leave', function(event) {
			var studentLeaveId = $(this).data('student-leave');
			var nonce = $(this).data('nonce');
			var data = "student_leave_id=" + studentLeaveId + "&delete-student-leave-" + studentLeaveId + "=" + nonce + "&action=wlsm-delete-student-leave";
			var performActions = function() {
				studentLeavesTable.DataTable().ajax.reload(null, false);
			}
			wlsmAction(event, this, data, performActions);
		});

		// Staff: Delete student activity.
		$(document).on('click', '.wlsm-delete-student-activity', function(event) {
			var studentActivityId = $(this).data('student-activity');
			var nonce = $(this).data('nonce');
			var data = "student_activity_id=" + studentActivityId + "&delete-student-activity-" + studentActivityId + "=" + nonce + "&action=wlsm-delete-student-activity";
			var performActions = function() {
				studentActivitysTable.DataTable().ajax.reload(null, false);
			}
			wlsmAction(event, this, data, performActions);
		});

		var studentLeavesTable = $('#wlsm-student-activity-table');
		wlsmInitializeTable(studentLeavesTable, { action: 'wlsm-fetch-student-activity' });

		// Staff: Save student activity.
		var saveStudentActivityFormId = '#wlsm-save-student-activity-form';
		var saveStudentActivityForm = $(saveStudentActivityFormId);
		var saveStudentActivityBtn = $('#wlsm-save-student-activity-btn');
		saveStudentActivityForm.ajaxForm({
			beforeSubmit: function(arr, $form, options) {
				return wlsmBeforeSubmit(saveStudentActivityBtn);
			},
			success: function(response) {
				if(response.success) {
					wlsmShowSuccessAlert(response.data.message, saveStudentActivityFormId);
					toastr.success(response.data.message);
					if(response.data.hasOwnProperty('reset') && response.data.reset) {
						$('#wlsm_description').val('');
						$('#wlsm_activity_start_date').val('');
						$('#wlsm_activity_end_date').val('');
						var selectPicker = $('.selectpicker');
						selectPicker.selectpicker('refresh');
					}
				} else {
					wlsmDisplayFormErrors(response, saveStudentActivityFormId);
				}
			},
			error: function(response) {
				wlsmDisplayFormError(response, saveStudentActivityFormId, saveStudentActivityBtn);
			},
			complete: function(event, xhr, settings) {
				wlsmComplete(saveStudentActivityBtn);
			}
		});

		// Staff: Students Concession Table.
		var studentsConcessionsTable = $('#wlsm-students-concession-table');
		if (studentsConcessionsTable.length) {
			wlsmInitializeTable(studentsConcessionsTable, { action: 'wlsm-fetch-students-concession' });
		}

		// Students Concession Edit Form - Status Change Handler
		$(document).on('change', '#wlsm_concession_status', function() {
			var status = $(this).val();
			console.log('Status changed to:', status); // Debug log

			if (status === 'rejected') {
				$('#rejection-reason-row').show();
				$('#approval-details-row').hide();
			} else if (status === 'approved') {
				$('#rejection-reason-row').hide();
				$('#approval-details-row').show();
			} else {
				$('#rejection-reason-row').hide();
				$('#approval-details-row').hide();
			}
		});

		// Students Concession Edit Form - Form Submission
		$(document).on('submit', '#wlsm-edit-student-concession-form', function(e) {
			e.preventDefault();

			var $form = $(this);
			var $submitBtn = $('#wlsm-edit-student-concession-btn');
			var returnUrl = $form.data('return-url');

			$submitBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>&nbsp;Updating...');

			$.ajax({
				url: ajaxurl,
				type: 'POST',
				data: $form.serialize(),
				success: function(response) {
					if (response.success) {
						toastr.success(response.message);
						setTimeout(function() {
							window.location.href = returnUrl;
						}, 1500);
					} else {
						toastr.error(response.message || 'An error occurred while updating the concession.');
						if (response.errors) {
							$.each(response.errors, function(field, message) {
								$('#wlsm_' + field).addClass('is-invalid');
								toastr.error(message);
							});
						}
					}
				},
				error: function(xhr, status, error) {
					console.error('AJAX Error:', status, error);
					console.error('Response:', xhr.responseText);
					toastr.error('An error occurred while processing your request. Please try again or contact your administrator.');
				},
				complete: function() {
					$submitBtn.prop('disabled', false).html('<i class="fas fa-save"></i>&nbsp;Update Concession');
				}
			});
		});


		// Staff: Staff Leaves Table.
		var staffLeavesTable = $('#wlsm-staff-leaves-table');
		wlsmInitializeTable(staffLeavesTable, { action: 'wlsm-fetch-staff-leaves' });

		$(document).on('change', 'input[type="radio"][name="multiple_days"]', function() {
			var multipleDays = this.value;
			var leaveStartDate = $('#wlsm_leave_start_date');
			var leaveStartDateLabel = $('label[for="wlsm_leave_start_date"]');
			if('1' === multipleDays) {
				leaveStartDateLabel.html(leaveStartDate.data('multiple'));
				leaveStartDate.attr('placeholder', leaveStartDate.data('multiple'));
				leaveEndDate.fadeIn();
			} else {
				leaveStartDateLabel.html(leaveStartDate.data('single'));
				leaveStartDate.attr('placeholder', leaveStartDate.data('single'));
				leaveEndDate.fadeOut();
			}
		});

		// Staff: Autocomplete single admin.
		var singleAdminSearch = $('#wlsm_single_admin_search');
		$('#wlsm_single_admin_search').autocomplete({
			minLength: 1,
			source: function(request, response) {
				$.ajax({
					data: 'action=wlsm-get-keyword-admins&keyword=' + request.term,
					url: ajaxurl,
					type: 'POST',
					success: function(res) {
						if(res.success) {
							response(res.data);
						} else {
							response([]);
						}
					}
				});
			},
			select: function(event, ui) {
				singleAdminSearch.val('');
				var id = ui.item.ID;
				var label = ui.item.label;
				var adminInput = $('.wlsm_single_admin_input');
				if(adminInput) {
					var adminToAdd = adminInput.map(function() { return $(this).val(); }).get();
					if(-1 !== $.inArray(id, adminToAdd)) {
						return false;
					}
				}
				if(id) {
					$('.wlsm_single_admin').html('' +
						'<div class="wlsm-single-admin-item mb-1 mt-2">' +
							'<input class="wlsm_single_admin_input" type="hidden" name="staff" value="' + id + '">' +
							'<span class="text-primary wlsm-font-bold">' +
								label +
							'</span>' + '&nbsp;<i class="fa fa-times bg-danger text-white wlsm-remove-item"></i>' +
						'</div>' +
					'');
					return false;
				}
				return false;
			}
		});


		// Staff: Save staff leave.
		var saveStaffLeaveFormId = '#wlsm-save-staff-leave-form';
		var saveStaffLeaveForm = $(saveStaffLeaveFormId);
		var saveStaffLeaveBtn = $('#wlsm-save-staff-leave-btn');
		saveStaffLeaveForm.ajaxForm({
			beforeSubmit: function(arr, $form, options) {
				return wlsmBeforeSubmit(saveStaffLeaveBtn);
			},
			success: function(response) {
				if(response.success) {
					wlsmShowSuccessAlert(response.data.message, saveStaffLeaveFormId);
					toastr.success(response.data.message);
					if(response.data.hasOwnProperty('reset') && response.data.reset) {
						$('.wlsm_single_admin').html('');
						$('#wlsm_description').val('');
						$('#wlsm_leave_start_date').val('');
						$('#wlsm_leave_end_date').val('');
						var selectPicker = $('.selectpicker');
						selectPicker.selectpicker('refresh');
					}
				} else {
					wlsmDisplayFormErrors(response, saveStaffLeaveFormId);
				}
			},
			error: function(response) {
				wlsmDisplayFormError(response, saveStaffLeaveFormId, saveStaffLeaveBtn);
			},
			complete: function(event, xhr, settings) {
				wlsmComplete(saveStaffLeaveBtn);
			}
		});

		// Staff: Delete staff leave.
		$(document).on('click', '.wlsm-delete-staff-leave', function(event) {
			var staffLeaveId = $(this).data('staff-leave');
			var nonce = $(this).data('nonce');
			var data = "staff_leave_id=" + staffLeaveId + "&delete-staff-leave-" + staffLeaveId + "=" + nonce + "&action=wlsm-delete-staff-leave";
			var performActions = function() {
				staffLeavesTable.DataTable().ajax.reload(null, false);
			}
			wlsmAction(event, this, data, performActions);
		});

		// Staff: Save school general settings.
		var saveSchoolGeneralSettingsFormId = '#wlsm-save-school-general-settings-form';
		var saveSchoolGeneralSettingsForm = $(saveSchoolGeneralSettingsFormId);
		var saveSchoolGeneralSettingsBtn = $('#wlsm-save-school-general-settings-btn');
		saveSchoolGeneralSettingsForm.ajaxForm({
			beforeSubmit: function(arr, $form, options) {
				return wlsmBeforeSubmit(saveSchoolGeneralSettingsBtn);
			},
			success: function(response) {
				if(response.success) {
					wlsmShowSuccessAlert(response.data.message, saveSchoolGeneralSettingsFormId);
					toastr.success(response.data.message);
					if(response.data.hasOwnProperty('reload') && response.data.reload) {
						window.location.reload();
					} else {
						$('.wlsm-school-logo-box').load(location.href + " " + '.wlsm-school-logo-section', function () {});
					}
				} else {
					wlsmDisplayFormErrors(response, saveSchoolGeneralSettingsFormId);
				}
			},
			error: function(response) {
				wlsmDisplayFormError(response, saveSchoolGeneralSettingsFormId, saveSchoolGeneralSettingsBtn);
			},
			complete: function(event, xhr, settings) {
				wlsmComplete(saveSchoolGeneralSettingsBtn);
			}
		});

		 // Staff: Save school firebase settings.
		 var saveSchoolFirebaseSettingsFormId =
		 "#wlsm-save-school-firebase-settings-form";
	   var saveSchoolFirebaseSettingsForm = $(saveSchoolFirebaseSettingsFormId);
	   var saveSchoolFirebaseSettingsBtn = $(
		 "#wlsm-save-school-firebase-settings-btn"
	   );
	   saveSchoolFirebaseSettingsForm.ajaxForm({
		 beforeSubmit: function (arr, $form, options) {
		   return wlsmBeforeSubmit(saveSchoolFirebaseSettingsBtn);
		 },
		 success: function (response) {
		   if (response.success) {
			 wlsmShowSuccessAlert(
			   response.data.message,
			   saveSchoolFirebaseSettingsFormId
			 );
			 toastr.success(response.data.message);
			 if (response.data.hasOwnProperty("reload") && response.data.reload) {
			   window.location.reload();
			 }
		   } else {
			 wlsmDisplayFormErrors(response, saveSchoolFirebaseSettingsFormId);
		   }
		 },
		 error: function (response) {
		   wlsmDisplayFormError(
			 response,
			 saveSchoolFirebaseSettingsFormId,
			 saveSchoolFirebaseSettingsBtn
		   );
		 },
		 complete: function (event, xhr, settings) {
		   wlsmComplete(saveSchoolFirebaseSettingsBtn);
		 },
	   });

		// Staff: Save school email carrier settings.
		var saveSchoolEmailCarrierSettingsFormId = '#wlsm-save-school-email-carrier-settings-form';
		var saveSchoolEmailCarrierSettingsForm = $(saveSchoolEmailCarrierSettingsFormId);
		var saveSchoolEmailCarrierSettingsBtn = $('#wlsm-save-school-email-carrier-settings-btn');
		saveSchoolEmailCarrierSettingsForm.ajaxForm({
			beforeSubmit: function(arr, $form, options) {
				return wlsmBeforeSubmit(saveSchoolEmailCarrierSettingsBtn);
			},
			success: function(response) {
				if(response.success) {
					wlsmShowSuccessAlert(response.data.message, saveSchoolEmailCarrierSettingsFormId);
					toastr.success(response.data.message);
					if(response.data.hasOwnProperty('reload') && response.data.reload) {
						window.location.reload();
					}
				} else {
					wlsmDisplayFormErrors(response, saveSchoolEmailCarrierSettingsFormId);
				}
			},
			error: function(response) {
				wlsmDisplayFormError(response, saveSchoolEmailCarrierSettingsFormId, saveSchoolEmailCarrierSettingsBtn);
			},
			complete: function(event, xhr, settings) {
				wlsmComplete(saveSchoolEmailCarrierSettingsBtn);
			}
		});

		// Trigger TinyMCE on submit.
		function triggerTinyMCE(submitButton) {
			$(submitButton).mousedown(function() {
				tinyMCE.triggerSave();
			});
		}

		// triggerTinyMCE('#wlsm-save-general-settings-btn'); // Moved to beforeSubmit callback
		triggerTinyMCE('#wlsm-save-school-email-templates-settings-btn');
		triggerTinyMCE('#wlsm-send-notification-btn');
		triggerTinyMCE('#wlsm-save-event-btn');

		// Staff: Save school email templates settings.
		var saveSchoolEmailTemplatesSettingsFormId = '#wlsm-save-school-email-templates-settings-form';
		var saveSchoolEmailTemplatesSettingsForm = $(saveSchoolEmailTemplatesSettingsFormId);
		var saveSchoolEmailTemplatesSettingsBtn = $('#wlsm-save-school-email-templates-settings-btn');
		saveSchoolEmailTemplatesSettingsForm.ajaxForm({
			beforeSubmit: function(arr, $form, options) {
				return wlsmBeforeSubmit(saveSchoolEmailTemplatesSettingsBtn);
			},
			success: function(response) {
				if(response.success) {
					wlsmShowSuccessAlert(response.data.message, saveSchoolEmailTemplatesSettingsFormId);
					toastr.success(response.data.message);
					if(response.data.hasOwnProperty('reload') && response.data.reload) {
						window.location.reload();
					}
				} else {
					wlsmDisplayFormErrors(response, saveSchoolEmailTemplatesSettingsFormId);
				}
			},
			error: function(response) {
				wlsmDisplayFormError(response, saveSchoolEmailTemplatesSettingsFormId, saveSchoolEmailTemplatesSettingsBtn);
			},
			complete: function(event, xhr, settings) {
				wlsmComplete(saveSchoolEmailTemplatesSettingsBtn);
			}
		});

		// Staff: Save school notification preferences settings.
		var saveSchoolNotificationPreferencesSettingsFormId = '#wlsm-save-school-notification-preferences-settings-form';
		var saveSchoolNotificationPreferencesSettingsForm = $(saveSchoolNotificationPreferencesSettingsFormId);
		var saveSchoolNotificationPreferencesSettingsBtn = $('#wlsm-save-notification-preferences-btn');
		
		saveSchoolNotificationPreferencesSettingsForm.ajaxForm({
			beforeSubmit: function(arr, $form, options) {
				console.log('Form submitting...', arr);
				return wlsmBeforeSubmit(saveSchoolNotificationPreferencesSettingsBtn);
			},
			success: function(response) {
				console.log('Form response:', response);
				if(response.success) {
					wlsmShowSuccessAlert(response.data.message, saveSchoolNotificationPreferencesSettingsFormId);
					toastr.success(response.data.message);
					if(response.data.hasOwnProperty('reload') && response.data.reload) {
						window.location.reload();
					}
				} else {
					console.log('Form errors:', response.data);
					wlsmDisplayFormErrors(response, saveSchoolNotificationPreferencesSettingsFormId);
				}
			},
			error: function(response) {
				console.log('Form error:', response);
				wlsmDisplayFormError(response, saveSchoolNotificationPreferencesSettingsFormId, saveSchoolNotificationPreferencesSettingsBtn);
			},
			complete: function(event, xhr, settings) {
				wlsmComplete(saveSchoolNotificationPreferencesSettingsBtn);
			}
		});

		// Backup click handler for notification preferences save button
		$(document).on('click', '#wlsm-save-notification-preferences-btn', function(e) {
			e.preventDefault();
			console.log('Save button clicked directly');
			
			var form = $('#wlsm-save-school-notification-preferences-settings-form');
			var formData = form.serialize();
			
			console.log('Form data:', formData);
			
			$.ajax({
				url: ajaxurl,
				type: 'POST',
				data: formData,
				beforeSend: function() {
					$('#wlsm-save-notification-preferences-btn').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Saving...');
				},
				success: function(response) {
					console.log('Direct AJAX response:', response);
					if (response.success) {
						toastr.success(response.data.message);
					} else {
						toastr.error('Save failed: ' + (response.data || 'Unknown error'));
					}
				},
				error: function(xhr, status, error) {
					console.log('Direct AJAX error:', xhr, status, error);
					toastr.error('Save failed: ' + error);
				},
				complete: function() {
					$('#wlsm-save-notification-preferences-btn').prop('disabled', false).html('<i class="fas fa-save"></i> Save Notification Preferences');
				}
			});
		});

		// Notification statistics and management
		function loadNotificationStats(days = 7) {
			$.ajax({
				url: ajaxurl,
				type: 'GET',
				data: {
					action: 'wlsm-get-notification-stats',
					days: days
				},
				success: function(response) {
					if (response.success) {
						var stats = response.data.stats;
						$('#total-notifications').text(stats.total || 0);
						$('#sent-notifications').text(stats.sent || 0);
						$('#queued-notifications').text(stats.queued || 0);
						$('#failed-notifications').text(stats.failed || 0);
					}
				},
				error: function() {
					console.log('Failed to load notification stats');
				}
			});
		}

		// Load stats on page load
		loadNotificationStats();

		// Refresh stats button
		$(document).on('click', '#refresh-stats', function() {
			var days = $('#stats-days').val();
			loadNotificationStats(days);
		});

		// Clear queue button
		$(document).on('click', '#clear-queue', function() {
			if (confirm('Are you sure you want to clear all queued notifications?')) {
				$.ajax({
					url: ajaxurl,
					type: 'POST',
					data: {
						action: 'wlsm-clear-notification-queue'
					},
					success: function(response) {
						if (response.success) {
							toastr.success(response.data.message);
							loadNotificationStats();
						} else {
							toastr.error(response.data);
						}
					},
					error: function() {
						toastr.error('Failed to clear notification queue');
					}
				});
			}
		});

		// Test notification form
		$(document).on('submit', '#test-notification-form', function(e) {
			e.preventDefault();
			var form = $(this);
			var email = $('#test-email').val();
			
			if (!email) {
				toastr.error('Please enter an email address for testing');
				return;
			}

			$.ajax({
				url: ajaxurl,
				type: 'POST',
				data: {
					action: 'wlsm-send-test-notification',
					test_email: email,
					test_notification_nonce: '<?php echo wp_create_nonce("test_notification"); ?>'
				},
				beforeSend: function() {
					form.find('button[type="submit"]').prop('disabled', true);
				},
				success: function(response) {
					if (response.success) {
						toastr.success(response.data.message);
						$('#test-email').val('');
					} else {
						toastr.error(response.data);
					}
				},
				error: function() {
					toastr.error('Failed to send test notification');
				},
				complete: function() {
					form.find('button[type="submit"]').prop('disabled', false);
				}
			});
		});

		// Debug invoices button
		$(document).on('click', '#debug-invoices', function() {
			$.ajax({
				url: ajaxurl,
				type: 'POST',
				data: {
					action: 'wlsm-debug-invoice-creation'
				},
				beforeSend: function() {
					$('#debug-invoices').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Debugging...');
				},
				success: function(response) {
					if (response.success) {
						var debug = response.data;
						var message = 'Debug Information:\n\n';
						message += 'School ID: ' + debug.school_id + '\n';
						message += 'Session ID: ' + debug.session_id + '\n';
						message += 'Auto Invoice Enabled: ' + (debug.auto_invoice_enabled ? 'Yes' : 'No') + '\n';
						message += 'Fee Structures Found: ' + debug.fee_structures_found + '\n';
						message += 'Database Connection: ' + (debug.database_connection ? 'OK' : 'ERROR') + '\n';
						if (debug.last_error) {
							message += 'Last DB Error: ' + debug.last_error + '\n';
						}
						message += '\nFee Structure Details:\n';
						debug.fee_structures.forEach(function(fee, index) {
							message += (index + 1) + '. Student ID: ' + fee.student_record_id + 
									  ', Label: ' + fee.label + 
									  ', Amount: ' + fee.amount + 
									  ', Remaining: ' + fee.remaining_amount + 
									  ', Will Create: ' + (fee.will_create_invoice ? 'Yes' : 'No') + '\n';
						});
						
						alert(message);
					} else {
						toastr.error('Debug failed: ' + response.data);
					}
				},
				error: function() {
					toastr.error('Failed to debug invoice creation');
				},
				complete: function() {
					$('#debug-invoices').prop('disabled', false).html('<i class="fas fa-bug"></i> Debug Invoices');
				}
			});
		});

		$(document).on('click', '.wlsm-send-test-email', function() {
			var button = $(this);
			var nonce = button.data('nonce');
			var template = button.data('template');
			var to = button.parent().find('.wlsm-send-test-email-to').val();
			var data = {
				'to': to,
				'template': template,
				'send-test-email': nonce,
				'action': 'wlsm-send-test-email'
			};
			$.ajax({
				data: data,
				url: ajaxurl,
				type: 'POST',
				beforeSend: function(xhr) {
					$('.wlsm .alert-dismissible').remove();
					return wlsmBeforeSubmit(button);
				},
				success: function(response) {
					if(response.success) {
						toastr.success(response.data.message);
					} else {
						if ( response.data ) {
							toastr.error(response.data);
						}
					}
				},
				error: function(response) {
					if ( response.data ) {
						toastr.error(response.data);
					}
				},
				complete: function(xhr) {
					wlsmComplete(button);
				}
			});
		});

		// Staff: Save school sms carrier settings.
		var saveSchoolSMSCarrierSettingsFormId = '#wlsm-save-school-sms-carrier-settings-form';
		var saveSchoolSMSCarrierSettingsForm = $(saveSchoolSMSCarrierSettingsFormId);
		var saveSchoolSMSCarrierSettingsBtn = $('#wlsm-save-school-sms-carrier-settings-btn');
		saveSchoolSMSCarrierSettingsForm.ajaxForm({
			beforeSubmit: function(arr, $form, options) {
				return wlsmBeforeSubmit(saveSchoolSMSCarrierSettingsBtn);
			},
			success: function(response) {
				if(response.success) {
					wlsmShowSuccessAlert(response.data.message, saveSchoolSMSCarrierSettingsFormId);
					toastr.success(response.data.message);
					if(response.data.hasOwnProperty('reload') && response.data.reload) {
						window.location.reload();
					}
				} else {
					wlsmDisplayFormErrors(response, saveSchoolSMSCarrierSettingsFormId);
				}
			},
			error: function(response) {
				wlsmDisplayFormError(response, saveSchoolSMSCarrierSettingsFormId, saveSchoolSMSCarrierSettingsBtn);
			},
			complete: function(event, xhr, settings) {
				wlsmComplete(saveSchoolSMSCarrierSettingsBtn);
			}
		});

		// Staff: Save school sms templates settings.
		var saveSchoolSMSTemplatesSettingsFormId = '#wlsm-save-school-sms-templates-settings-form';
		var saveSchoolSMSTemplatesSettingsForm = $(saveSchoolSMSTemplatesSettingsFormId);
		var saveSchoolSMSTemplatesSettingsBtn = $('#wlsm-save-school-sms-templates-settings-btn');
		saveSchoolSMSTemplatesSettingsForm.ajaxForm({
			beforeSubmit: function(arr, $form, options) {
				return wlsmBeforeSubmit(saveSchoolSMSTemplatesSettingsBtn);
			},
			success: function(response) {
				if(response.success) {
					wlsmShowSuccessAlert(response.data.message, saveSchoolSMSTemplatesSettingsFormId);
					toastr.success(response.data.message);
					if(response.data.hasOwnProperty('reload') && response.data.reload) {
						window.location.reload();
					}
				} else {
					wlsmDisplayFormErrors(response, saveSchoolSMSTemplatesSettingsFormId);
				}
			},
			error: function(response) {
				wlsmDisplayFormError(response, saveSchoolSMSTemplatesSettingsFormId, saveSchoolSMSTemplatesSettingsBtn);
			},
			complete: function(event, xhr, settings) {
				wlsmComplete(saveSchoolSMSTemplatesSettingsBtn);
			}
		});

		$(document).on('click', '.wlsm-send-test-sms', function() {
			var button = $(this);
			var nonce = button.data('nonce');
			var template = button.data('template');
			var to = button.parent().find('.wlsm-send-test-sms-to').val();
			var data = {
				'to': to,
				'template': template,
				'send-test-sms': nonce,
				'action': 'wlsm-send-test-sms'
			};
			$.ajax({
				data: data,
				url: ajaxurl,
				type: 'POST',
				beforeSend: function(xhr) {
					$('.wlsm .alert-dismissible').remove();
					return wlsmBeforeSubmit(button);
				},
				success: function(response) {
					if(response.success) {
						toastr.success(response.data.message);
					} else {
						if ( response.data ) {
							toastr.error(response.data);
						}
					}
				},
				error: function(response) {
					if ( response.data ) {
						toastr.error(response.data);
					}
				},
				complete: function(xhr) {
					wlsmComplete(button);
				}
			});
		});

		$(document).on('click', '.wlsm-invoice-auto-generate', function() {
			var button = $(this);
			var nonce = button.data('nonce');
			var school_id = button.data('school_id');
			var data = {

				'school_id': school_id,
				'invoice-auto-generate': nonce,
				'action': 'wlsm-invoice-auto-generate'
			};
			$.ajax({
				data: data,
				url: ajaxurl,
				type: 'POST',
				beforeSend: function(xhr) {
					$('.wlsm .alert-dismissible').remove();
					return wlsmBeforeSubmit(button);
				},
				success: function(response) {
					if(response.success) {
						toastr.success(response.data.message);
					} else {
						if ( response.data ) {
							toastr.error(response.data);
						}
					}
				},
				error: function(response) {
					if ( response.data ) {
						toastr.error(response.data);
					}
				},
				complete: function(xhr) {
					wlsmComplete(button);
				}
			});
		});

		// Staff: Save school payment method settings.
		var saveSchoolPaymentMethodSettingsFormId = '#wlsm-save-school-payment-method-settings-form';
		var saveSchoolPaymentMethodSettingsForm = $(saveSchoolPaymentMethodSettingsFormId);
		var saveSchoolPaymentMethodSettingsBtn = $('#wlsm-save-school-payment-method-settings-btn');
		saveSchoolPaymentMethodSettingsForm.ajaxForm({
			beforeSubmit: function(arr, $form, options) {
				return wlsmBeforeSubmit(saveSchoolPaymentMethodSettingsBtn);
			},
			success: function(response) {
				if(response.success) {
					wlsmShowSuccessAlert(response.data.message, saveSchoolPaymentMethodSettingsFormId);
					toastr.success(response.data.message);
					if(response.data.hasOwnProperty('reload') && response.data.reload) {
						window.location.reload();
					}
				} else {
					wlsmDisplayFormErrors(response, saveSchoolPaymentMethodSettingsFormId);
				}
			},
			error: function(response) {
				wlsmDisplayFormError(response, saveSchoolPaymentMethodSettingsFormId, saveSchoolPaymentMethodSettingsBtn);
			},
			complete: function(event, xhr, settings) {
				wlsmComplete(saveSchoolPaymentMethodSettingsBtn);
			}
		});

		// Staff: Save school inquiry settings.
		var saveSchoolInquirySettingsFormId = '#wlsm-save-school-inquiry-settings-form';
		var saveSchoolInquirySettingsForm = $(saveSchoolInquirySettingsFormId);
		var saveSchoolInquirySettingsBtn = $('#wlsm-save-school-inquiry-settings-btn');
		saveSchoolInquirySettingsForm.ajaxForm({
			beforeSubmit: function(arr, $form, options) {
				return wlsmBeforeSubmit(saveSchoolInquirySettingsBtn);
			},
			success: function(response) {
				if(response.success) {
					wlsmShowSuccessAlert(response.data.message, saveSchoolInquirySettingsFormId);
					toastr.success(response.data.message);
					if(response.data.hasOwnProperty('reload') && response.data.reload) {
						window.location.reload();
					}
				} else {
					wlsmDisplayFormErrors(response, saveSchoolInquirySettingsFormId);
				}
			},
			error: function(response) {
				wlsmDisplayFormError(response, saveSchoolInquirySettingsFormId, saveSchoolInquirySettingsBtn);
			},
			complete: function(event, xhr, settings) {
				wlsmComplete(saveSchoolInquirySettingsBtn);
			}
		});

		// Staff: Save school registration settings.
		var saveSchoolRegistrationSettingsFormId = '#wlsm-save-school-registration-settings-form';
		var saveSchoolRegistrationSettingsForm = $(saveSchoolRegistrationSettingsFormId);
		var saveSchoolRegistrationSettingsBtn = $('#wlsm-save-school-registration-settings-btn');
		saveSchoolRegistrationSettingsForm.ajaxForm({
			beforeSubmit: function(arr, $form, options) {
				return wlsmBeforeSubmit(saveSchoolRegistrationSettingsBtn);
			},
			success: function(response) {
				if(response.success) {
					wlsmShowSuccessAlert(response.data.message, saveSchoolRegistrationSettingsFormId);
					toastr.success(response.data.message);
					if(response.data.hasOwnProperty('reload') && response.data.reload) {
						window.location.reload();
					}
				} else {
					wlsmDisplayFormErrors(response, saveSchoolRegistrationSettingsFormId);
				}
			},
			error: function(response) {
				wlsmDisplayFormError(response, saveSchoolRegistrationSettingsFormId, saveSchoolRegistrationSettingsBtn);
			},
			complete: function(event, xhr, settings) {
				wlsmComplete(saveSchoolRegistrationSettingsBtn);
			}
		});

		// Staff: Save school dashboard settings.
		var saveSchoolDashboardSettingsFormId = '#wlsm-save-school-dashboard-settings-form';
		var saveSchoolDashboardSettingsForm = $(saveSchoolDashboardSettingsFormId);
		var saveSchoolDashboardSettingsBtn = $('#wlsm-save-school-dashboard-settings-btn');
		saveSchoolDashboardSettingsForm.ajaxForm({
			beforeSubmit: function (arr, $form, options) {
				return wlsmBeforeSubmit(saveSchoolDashboardSettingsBtn);
			},
			success: function (response) {
				if (response.success) {
					wlsmShowSuccessAlert(response.data.message, saveSchoolDashboardSettingsFormId);
					toastr.success(response.data.message);
					if (response.data.hasOwnProperty('reload') && response.data.reload) {
						window.location.reload();
					}
				} else {
					wlsmDisplayFormErrors(response, saveSchoolDashboardSettingsFormId);
				}
			},
			error: function (response) {
				wlsmDisplayFormError(response, saveSchoolDashboardSettingsFormId, saveSchoolDashboardSettingsBtn);
			},
			complete: function (event, xhr, settings) {
				wlsmComplete(saveSchoolDashboardSettingsBtn);
			}
		});

		// Staff: Save school charts settings.
		var saveSchoolChartsSettingsFormId = '#wlsm-save-school-charts-settings-form';
		var saveSchoolChartsSettingsForm = $(saveSchoolChartsSettingsFormId);
		var saveSchoolChartsSettingsBtn = $('#wlsm-save-school-charts-settings-btn');
		saveSchoolChartsSettingsForm.ajaxForm({
			beforeSubmit: function(arr, $form, options) {
				return wlsmBeforeSubmit(saveSchoolChartsSettingsBtn);
			},
			success: function(response) {
				if(response.success) {
					wlsmShowSuccessAlert(response.data.message, saveSchoolChartsSettingsFormId);
					toastr.success(response.data.message);
					if(response.data.hasOwnProperty('reload') && response.data.reload) {
						window.location.reload();
					}
				} else {
					wlsmDisplayFormErrors(response, saveSchoolChartsSettingsFormId);
				}
			},
			error: function(response) {
				wlsmDisplayFormError(response, saveSchoolChartsSettingsFormId, saveSchoolChartsSettingsBtn);
			},
			complete: function(event, xhr, settings) {
				wlsmComplete(saveSchoolChartsSettingsBtn);
			}
		});

		// Staff: Save school zoom settings.
		var saveSchoolZoomSettingsFormId = '#wlsm-save-school-zoom-settings-form';
		var saveSchoolZoomSettingsForm = $(saveSchoolZoomSettingsFormId);
		var saveSchoolZoomSettingsBtn = $('#wlsm-save-school-zoom-settings-btn');
		saveSchoolZoomSettingsForm.ajaxForm({
			beforeSubmit: function(arr, $form, options) {
				return wlsmBeforeSubmit(saveSchoolZoomSettingsBtn);
			},
			success: function(response) {
				if(response.success) {
					wlsmShowSuccessAlert(response.data.message, saveSchoolZoomSettingsFormId);
					toastr.success(response.data.message);
					if(response.data.hasOwnProperty('reload') && response.data.reload) {
						window.location.reload();
					}
				} else {
					wlsmDisplayFormErrors(response, saveSchoolZoomSettingsFormId);
				}
			},
			error: function(response) {
				wlsmDisplayFormError(response, saveSchoolZoomSettingsFormId, saveSchoolZoomSettingsBtn);
			},
			complete: function(event, xhr, settings) {
				wlsmComplete(saveSchoolZoomSettingsBtn);
			}
		});


		// Staff: Save school valid settings.
		var saveSchoolValidettingsFormId = '#wlsm-save-school-url-settings-form';
		var saveSchoolValidettingsForm = $(saveSchoolValidettingsFormId);
		var saveSchoolValidettingsBtn = $('#wlsm-save-school-url-settings-btn');
		saveSchoolValidettingsForm.ajaxForm({
			beforeSubmit: function(arr, $form, options) {
				return wlsmBeforeSubmit(saveSchoolValidettingsBtn);
			},
			success: function(response) {
				if(response.success) {
					wlsmShowSuccessAlert(response.data.message, saveSchoolValidettingsFormId);
					toastr.success(response.data.message);
					if(response.data.hasOwnProperty('reload') && response.data.reload) {
						window.location.reload();
					}
				} else {
					wlsmDisplayFormErrors(response, saveSchoolValidettingsFormId);
				}
			},
			error: function(response) {
				wlsmDisplayFormError(response, saveSchoolValidettingsFormId, saveSchoolValidettingsBtn);
			},
			complete: function(event, xhr, settings) {
				wlsmComplete(saveSchoolValidettingsBtn);
			}
		});

		// Staff: Save school backgrounds settings.
		var saveSchoolBackgroundSettingsFormId = '#wlsm-save-school-card-backgrounds-settings-form';
		var saveSchoolBackgroundSettingsForm = $(saveSchoolBackgroundSettingsFormId);
		var saveSchoolBackgroundSettingsBtn = $('#wlsm-save-school-card-backgrounds-settings-btn');
		saveSchoolBackgroundSettingsForm.ajaxForm({
			beforeSubmit: function(arr, $form, options) {
				return wlsmBeforeSubmit(saveSchoolBackgroundSettingsBtn);
			},
			success: function(response) {
				if(response.success) {
					wlsmShowSuccessAlert(response.data.message, saveSchoolBackgroundSettingsFormId);
					toastr.success(response.data.message);
					if(response.data.hasOwnProperty('reload') && response.data.reload) {
						window.location.reload();
					}
				} else {
					wlsmDisplayFormErrors(response, saveSchoolBackgroundSettingsFormId);
				}
			},
			error: function(response) {
				wlsmDisplayFormError(response, saveSchoolBackgroundSettingsFormId, saveSchoolBackgroundSettingsBtn);
			},
			complete: function(event, xhr, settings) {
				wlsmComplete(saveSchoolBackgroundSettingsBtn);
			}
		});

		// Staff: Save school logs settings.
		var saveSchoolLogsSettingsFormId = '#wlsm-save-school-logs-settings-form';
		var saveSchoolLogsSettingsForm = $(saveSchoolLogsSettingsFormId);
		var saveSchoolLogsSettingsBtn = $('#wlsm-save-school-logs-settings-btn');
		saveSchoolLogsSettingsForm.ajaxForm({
			beforeSubmit: function(arr, $form, options) {
				return wlsmBeforeSubmit(saveSchoolLogsSettingsBtn);
			},
			success: function(response) {
				if(response.success) {
					wlsmShowSuccessAlert(response.data.message, saveSchoolLogsSettingsFormId);
					toastr.success(response.data.message);
					if(response.data.hasOwnProperty('reload') && response.data.reload) {
						window.location.reload();
					}
				} else {
					wlsmDisplayFormErrors(response, saveSchoolLogsSettingsFormId);
				}
			},
			error: function(response) {
				wlsmDisplayFormError(response, saveSchoolLogsSettingsFormId, saveSchoolLogsSettingsBtn);
			},
			complete: function(event, xhr, settings) {
				wlsmComplete(saveSchoolLogsSettingsBtn);
			}
		});

		// Staff: Save school lessons settings.
		var saveSchoolLessonsSettingsFormId = '#wlsm-save-school-lessons-settings-form';
		var saveSchoolLessonsSettingsForm = $(saveSchoolLessonsSettingsFormId);
		var saveSchoolLessonsSettingsBtn = $('#wlsm-save-school-lessons-settings-btn');
		saveSchoolLessonsSettingsForm.ajaxForm({
			beforeSubmit: function(arr, $form, options) {
				return wlsmBeforeSubmit(saveSchoolLessonsSettingsBtn);
			},
			success: function(response) {
				if(response.success) {
					wlsmShowSuccessAlert(response.data.message, saveSchoolLessonsSettingsFormId);
					toastr.success(response.data.message);
					if(response.data.hasOwnProperty('reload') && response.data.reload) {
						window.location.reload();
					}
				} else {
					wlsmDisplayFormErrors(response, saveSchoolLessonsSettingsFormId);
				}
			},
			error: function(response) {
				wlsmDisplayFormError(response, saveSchoolLessonsSettingsFormId, saveSchoolLessonsSettingsBtn);
			},
			complete: function(event, xhr, settings) {
				wlsmComplete(saveSchoolLessonsSettingsBtn);
			}
		});

		// Staff: Save school library settings.
		var saveSchoolLibrarySettingsFormId = '#wlsm-save-school-library-settings-form';
		var saveSchoolLibrarySettingsForm = $(saveSchoolLibrarySettingsFormId);
		var saveSchoolLibrarySettingsBtn = $('#wlsm-save-school-library-settings-btn');
		saveSchoolLibrarySettingsForm.ajaxForm({
			beforeSubmit: function(arr, $form, options) {
				return wlsmBeforeSubmit(saveSchoolLibrarySettingsBtn);
			},
			success: function(response) {
				if(response.success) {
					wlsmShowSuccessAlert(response.data.message, saveSchoolLibrarySettingsFormId);
					toastr.success(response.data.message);
					if(response.data.hasOwnProperty('reload') && response.data.reload) {
						window.location.reload();
					}
				} else {
					wlsmDisplayFormErrors(response, saveSchoolLibrarySettingsFormId);
				}
			},
			error: function(response) {
				wlsmDisplayFormError(response, saveSchoolLibrarySettingsFormId, saveSchoolLibrarySettingsBtn);
			},
			complete: function(event, xhr, settings) {
				wlsmComplete(saveSchoolLibrarySettingsBtn);
			}
		});

		// Bulk Action.
		$(document).on('click', '.bulk-action-btn', function(event) {
			var button = $(this);
			var nonce = button.data('nonce');
			var tableId = '#' + button.parent().parent().parent().attr('id');
			var bulkActionSelect = $('.bulk-action-select');
			var bulkAction = bulkActionSelect.val();

			var entity = bulkActionSelect.data('entity');

			var bulkValues = $("input[name='bulk_data[]']:checked")
				.map(function() {
					return $(this).val();
				}).get();

			var data = {
				'bulk_action': bulkAction,
				'bulk_values': bulkValues,
				'action': 'wlsm-bulk-action',
				'entity': entity,
				'nonce': nonce
			};

			var performActions = function() {
				$(tableId).DataTable().ajax.reload(null, false);
			}

			wlsmAction(event, this, data, performActions, 'red', true);
		});

		// Staff: School Dashboard - Active Inquiries table.
		wlsmInitializeDataTable($('.wlsm-stats-active-inquiries-table'), [5, 10]);

		// Staff: School Dashboard - Enrollment table.
		wlsmInitializeDataTable($('.wlsm-stats-admission-table'), [5, 10, 15]);

		// Staff: School Dashboard - Payment table.
		wlsmInitializeDataTable($('.wlsm-stats-payment-table'), [5, 10, 15], 'wlsm-fetch-stats-payments');

		// Email carriers.
		var wpMail = $('.wlsm_wp_mail');
		var smtp = $('.wlsm_smtp');
		var wlsmEmailCarrier = $('#wlsm_email_carrier').val();
		if('smtp' === wlsmEmailCarrier) {
			smtp.show();
		} else {
			wpMail.show();
		}

		// On change email carrier.
		$(document).on('change', '#wlsm_email_carrier', function() {
			var wlsmEmailCarrier = this.value;
			var emailCarrier = $('.wlsm_email_carrier');
			emailCarrier.hide();
			if('wp_mail' === wlsmEmailCarrier) {
				wpMail.fadeIn();
			} else if('smtp' === wlsmEmailCarrier) {
				smtp.fadeIn();
			}
		});

		// SMS carriers.
		var smsstriker        = $('.wlsm_smsstriker');
		var nextsms           = $('.wlsm_nextsms');
		var whatsapp          = $('.wlsm_whatsapp');
		var logixsms          = $('.wlsm_logixsms');
		var futuresol         = $('.wlsm_futuresol');
		var gatewaysms        = $('.wlsm_gatewaysms');
		var sms_ir            = $('.wlsm_sms_ir');
		var bulksmsgateway    = $('.wlsm_bulksmsgateway');
		var msgclub           = $('.wlsm_msgclub');
		var pointsms          = $('.wlsm_pointsms');
		var indiatext         = $('.wlsm_indiatext');
		var nexmo             = $('.wlsm_nexmo');
		var smartsms          = $('.wlsm_smartsms');
		var twilio            = $('.wlsm_twilio');
		var msg91             = $('.wlsm_msg91');
		var textlocal         = $('.wlsm_textlocal');
		var tecxsms           = $('.wlsm_tecxsms');
		var switchportlimited = $('.wlsm_switchportlimited');
		var bdbsms            = $('.wlsm_bdbsms');
		var kivalosolutions   = $('.wlsm_kivalosolutions');
		var egosms   	      = $('.wlsm_egosms');
		var ebulksms          = $('.wlsm_ebulksms');
		var sendpk            = $('.wlsm_sendpk');
		var pob               = $('.wlsm_pob');
		var vinuthan          = $('.wlsm_vinuthansms');
		var nimratext   	  = $('.wlsm_nimratext');
		var arkesel           = $('.wlsm_arkesel');
		var bulksmsbd         = $('.wlsm_bulksmsbd');
		var wlsmSMSCarrier    = $('#wlsm_sms_carrier').val();
		if ('msgclub' === wlsmSMSCarrier) {
			msgclub.show();
		} else if ('pointsms' === wlsmSMSCarrier) {
			pointsms.show();
		} else if ('indiatext' === wlsmSMSCarrier) {
			indiatext.show();
		} else if ('pob' === wlsmSMSCarrier) {
			pob.show();
		} else if ('vinuthan' === wlsmSMSCarrier) {
			vinuthan.show();
		} else if ('smsstriker' === wlsmSMSCarrier) {
			smsstriker.show();
		} else if ('nextsms' === wlsmSMSCarrier) {
			nextsms.show();
		} else if ('whatsapp' === wlsmSMSCarrier) {
			whatsapp.show();
		} else if ('logixsms' === wlsmSMSCarrier) {
			logixsms.show();
		} else if ('futuresol' === wlsmSMSCarrier) {
			futuresol.show();
		} else if ('gatewaysms' === wlsmSMSCarrier) {
			gatewaysms.show();
		} else if ('sms_ir' === wlsmSMSCarrier) {
			sms_ir.show();
		} else if ('bulksmsgateway' === wlsmSMSCarrier) {
			bulksmsgateway.show();
		} else if ('nexmo' === wlsmSMSCarrier) {
			nexmo.show();
		} else if ('smartsms' === wlsmSMSCarrier) {
			smartsms.show();
		} else if ('msg91' === wlsmSMSCarrier) {
			msg91.show();
		} else if ('textlocal' === wlsmSMSCarrier) {
			textlocal.show();
		} else if ('tecxsms' === wlsmSMSCarrier) {
			tecxsms.show();
		} else if ('switchportlimited' === wlsmSMSCarrier) {
			switchportlimited.show();
		} else if ('bdbsms' === wlsmSMSCarrier) {
			bdbsms.show();
		} else if ('kivalosolutions' === wlsmSMSCarrier) {
			kivalosolutions.show();
		} else if ('egosms' === wlsmSMSCarrier) {
			egosms.show();
		} else if ('ebulksms' === wlsmSMSCarrier) {
			ebulksms.show();
		} else if ('sendpk' === wlsmSMSCarrier) {
			sendpk.show();
		} else if ('nimratext' === wlsmSMSCarrier) {
			nimratext.show();
		} else if ('arkesel' === wlsmSMSCarrier) {
			arkesel.show();
		} else if ('bulksmsbd' === wlsmSMSCarrier) {
			bulksmsbd.show();
		} else {
			twilio.show();
		}

		// On change sms carrier.
		$(document).on('change', '#wlsm_sms_carrier', function () {
			var wlsmSMSCarrier = this.value;
			var smsCarrier = $('.wlsm_sms_carrier');
			smsCarrier.hide();
			if ('smsstriker' === wlsmSMSCarrier) {
				smsstriker.fadeIn();
			} if ('nextsms' === wlsmSMSCarrier) {
				nextsms.fadeIn();
			} else if ('logixsms' === wlsmSMSCarrier) {
				logixsms.fadeIn();
			} else if ('whatsapp' === wlsmSMSCarrier) {
				whatsapp.fadeIn();
			} else if ('msgclub' === wlsmSMSCarrier) {
				msgclub.fadeIn();
			} else if ('futuresol' === wlsmSMSCarrier) {
				futuresol.fadeIn();
			} else if ('gatewaysms' === wlsmSMSCarrier) {
				gatewaysms.fadeIn();
			} else if ('sms_ir' === wlsmSMSCarrier) {
				sms_ir.fadeIn();
			} else if ('bulksmsgateway' === wlsmSMSCarrier) {
				bulksmsgateway.fadeIn();
			} else if ('pointsms' === wlsmSMSCarrier) {
				pointsms.fadeIn();
			} else if ('indiatext' === wlsmSMSCarrier) {
				indiatext.fadeIn();
			} else if ('pob' === wlsmSMSCarrier) {
				pob.fadeIn();
			} else if ('nexmo' === wlsmSMSCarrier) {
				nexmo.fadeIn();
			} else if ('smartsms' === wlsmSMSCarrier) {
				smartsms.fadeIn();
			} else if ('msg91' === wlsmSMSCarrier) {
				msg91.fadeIn();
			} else if ('textlocal' === wlsmSMSCarrier) {
				textlocal.fadeIn();
			}else if ('tecxsms' === wlsmSMSCarrier) {
				tecxsms.fadeIn();
			}else if ('switchportlimited' === wlsmSMSCarrier) {
				switchportlimited.fadeIn();
			} else if ('bdbsms' === wlsmSMSCarrier) {
				bdbsms.fadeIn();
			} else if ('egosms' === wlsmSMSCarrier) {
				egosms.fadeIn();
			} else if ('kivalosolutions' === wlsmSMSCarrier) {
				kivalosolutions.fadeIn();
			} else if ('twilio' === wlsmSMSCarrier) {
				twilio.fadeIn();
			} else if ('ebulksms' === wlsmSMSCarrier) {
				ebulksms.fadeIn();
			} else if ('sendpk' === wlsmSMSCarrier) {
				sendpk.fadeIn();
			} else if ('vinuthan' === wlsmSMSCarrier) {
				vinuthan.fadeIn();
			} else if ('nimratext' === wlsmSMSCarrier) {
				nimratext.fadeIn();
			} else if ('arkesel' === wlsmSMSCarrier) {
				arkesel.fadeIn();
			} else if ('bulksmsbd' === wlsmSMSCarrier) {
				bulksmsbd.fadeIn();
			}
		});

		$(document).on('change', '#wlsm_class_exam', function() {
			var classId = $('#wlsm_class_exam').val();
			// var nonce = $(this).data('nonce');
			var subjects = $('.wlsm-exam-papers-box');
			$('div.text-danger').remove();

			if(classId) {
				var data = 'action=wlsm-get-class-exam-subjects&nonce='+'&class_id=' + classId;

				$.ajax({
					type: 'POST',
					url: ajaxurl,
					data: data,

					success: function(res) {
						var subjts  = [];

						res.forEach(function(item) {

							if (item) {
								var subj =
								'<div class="wlsm-exam-papers-box" data-subject-name="Subject Name" data-subject-name-placeholder="Enter subject name" data-room-number="Room Number" data-room-number-placeholder="Enter room number" data-subject-type="Subject Type" data-maximum-marks="Maximum Marks" data-maximum-marks-placeholder="Enter maximum marks" data-paper-code="Paper Code / Subject Code" data-paper-code-placeholder="Exam paper code" data-paper-date="Paper Date" data-paper-date-placeholder="Exam paper date" data-start-time="Start Time" data-start-time-placeholder="Exam paper start time" data-end-time="End Time" data-end-time-placeholder="Exam paper end time" data-subject-types="subject type">'+

								'<div class="wlsm-exam-paper-box card col" data-exam-paper="">'+
									'<button type="button" class="btn btn-sm btn-danger wlsm-remove-exam-paper-btn"><i class="fas fa-times"></i></button>'+

									'<input type="hidden" name="paper_id[]" value="">'+
									'<input type="hidden" name="subject_id[]" value='+ item.ID +'>'+

									'<div class="form-row">'+
										'<div class="form-group col-sm-6 col-md-4">'+
											'<label for="wlsm_subject_label_" class="wlsm-font-bold">'+
												'Subject Name:'+
											'</label>'+
											'<input type="text" name="subject_label[]" class="form-control" id="wlsm_subject_label_" placeholder="Enter subject name" value="'+ item.label +'">'+
										'</div>'+
										'<div class="form-group col-sm-6 col-md-3">'+
											'<label for="wlsm_subject_type_" class="wlsm-font-bold">'+
												'Subject Type:'+
											'</label>'+
											'<input type="text" name="subject_type[]" class="form-control" id="wlsm_subject_type_" placeholder="Enter subject name"  value='+ item.type+'>'+
										'</div>'+
										'<div class="form-group col-sm-6 col-md-2">'+
											'<label for="wlsm_maximum_marks_" class="wlsm-font-bold">'+
												'Maximum Marks:'+
										'	</label>'+
											'<input type="number" step="1" min="1" name="maximum_marks[]" class="form-control" id="wlsm_maximum_marks_" placeholder="Enter maximum marks" value="">'+
										'</div>'+
									'	<div class="form-group col-sm-6 col-md-3">'+
										'	<label for="wlsm_paper_code_" class="wlsm-font-bold">'+
												'Paper Code / Subject Code:'+
										'	</label>'+
										'	<input type="text" name="paper_code[]" class="form-control" id="wlsm_paper_code_" placeholder="Exam paper code" value='+ item.code+' readonly>'+
									'</div>'+
									'<div class="form-group col-sm-6 col-md-3">'+
											'<label for="wlsm_paper_date_" class="wlsm-font-bold">'+
												'Paper Date:'+
										'</label>'+
										'<input type="text" name="paper_date[]" class="form-control wlsm_paper_date" id="wlsm_paper_date_" placeholder="Exam paper date" value="">'+
										'</div>'+
										'<div class="form-group col-sm-6 col-md-3">'+
											'<label for="wlsm_start_time_" class="wlsm-font-bold">'+
												'Start Time:'+
										'	</label>'+
										'	<input type="text" name="start_time[]" class="form-control wlsm_paper_time" id="wlsm_start_time_" placeholder="Exam paper start time" value="">'+
										'</div>'+
										'<div class="form-group col-sm-6 col-md-3">'+
										'	<label for="wlsm_end_time_" class="wlsm-font-bold">'+
											'	End Time:'+
										'	</label>'+
										'	<input type="text" name="end_time[]" class="form-control wlsm_paper_time" id="wlsm_end_time_" placeholder="Exam paper end time" value="">'+
									'	</div>'+
										'<div class="form-group col-sm-6 col-md-3">'+
											'<label for="wlsm_room_number_" class="wlsm-font-bold">'+
												'Room Number:'+
										'	</label>'+
											'<input type="text" name="room_number[]" class="form-control" id="wlsm_room_number_" placeholder="Exam room number" value="">'+
										'</div>'+
								'	</div>'+
							'	</div>'+
						'</div>';




								subjts.push(subj);
							}
						});
						subjects.html(subjts);
						$('.wlsm-exam-papers-box').selectpicker();
						// Exam paper date.
						$('.wlsm_paper_date').Zebra_DatePicker({
							format: wlsmdateformat,
							readonly_element: false,
							show_clear_date: true,
							disable_time_picker: true
						});

						// Exam paper time.
						$('.wlsm_paper_time').Zebra_DatePicker({
							format: 'h:i a',
							readonly_element: false,
							show_clear_date: true,
							disable_time_picker: false,
							view: 'time'
						});
					}
				});
			}
			});

		$(document).on('change', '#wlsm_class_report', function() {
			var classId = this.value;
			var nonce = $(this).data('nonce');
			var examsSelect = $('#wlsm_exams');
			$('div.text-danger').remove();
			if (classId) {
				var data = 'action=wlsm-get-class-exams&class_id=' + classId;
				$.ajax({
					data: data,
					url: ajaxurl,
					type: 'POST',
					success: function(res) {
						var options = [];
						res.forEach(function(item) {
							var option = '<option value="' + item.ID + '">' + item.label + '</option>';
							options.push(option);
						});
						examsSelect.html(options);
						examsSelect.selectpicker('refresh');
					}
				});
			} else {
				examsSelect.html([]);
				examsSelect.selectpicker('refresh');
			}
		});

		// Staff: General Actions.
		$(document).on('change', '#wlsm_class', function() {
			var classId = this.value;
			var invoiceFeesBox = $('#fees-box_list');
			var isInvoiceFeePage = invoiceFeesBox.length > 0;
			var feesBox = isInvoiceFeePage ? invoiceFeesBox : $('#fees-box');
			// Removed fee types from the active fees container only
			if (isInvoiceFeePage) {
				invoiceFeesBox.find('.wlsm-fee-box').remove();
			} else {
				$('.wlsm-fee-box').remove();
			}
			var fees_list = feesBox.data('fees-type-list');
			if(feesBox.length ){
				var ftFeePeriods = feesBox.data('fee-periods');
				var ftFeePeriod = feesBox.data('fee-period');
				var ftFeeAmount = feesBox.data('fee-amount');

				var ftFeeType = feesBox.data('fee-type');
				var ftFeeTypePlaceholder = feesBox.data('fee-type-placeholder');
				var ftAmountPlaceholder = feesBox.data('fee-amount-placeholder');

				if (fees_list.length > 0) {
					fees_list.forEach(function (item , index ) {
						let class_name = 'class-id-'+item.class_id;
						var feePeriods = '<select name="fee_period[]" class="form-control selectpicker wlsm_fee_period_selectpicker" id="wlsm_fee_period_' + item.ID + '">';
						$.each(ftFeePeriods, function(key, value) {
							var selected    = (key == item.period ) ? 'selected':'';
								feePeriods += '<option value="' + key + '" '+  selected +'>' + value;
								feePeriods += '</option>';
						});
						feePeriods += '</select>';
						feesBox.append('' +
							'<div class="wlsm-fee-box card col '+class_name +'" data-fee="' + item.ID + '">' +
								'<button type="button" class="btn btn-sm btn-danger wlsm-remove-fee-btn"><i class="fas fa-times"></i></button>' +
								'<input type="hidden" name="fee_id[]" value="'+ item.ID+'">' +
								'<div class="form-row">' +
									'<div class="form-group col-md-4">' +
										'<label for="wlsm_fee_label_' + item.ID + '" class="wlsm-font-bold"><span class="wlsm-important">*</span> ' + ftFeeType + ':' + '</label>' +
										'<input type="text" name="fee_label[]" class="form-control" id="wlsm_fee_label_' + item.ID + '" placeholder="' + ftFeeTypePlaceholder + '" value="'+ item.label +'">' +
									'</div>' +
									'<div class="form-group col-md-4">' +
										'<label for="wlsm_fee_period_' + item.ID + '" class="wlsm-font-bold"><span class="wlsm-important">*</span> ' + ftFeePeriod + ':' + '</label>' + feePeriods +
									'</div>' +
									'<div class="form-group col-md-4">' +
										'<label for="wlsm_fee_amount_' + item.ID + '" class="wlsm-font-bold"><span class="wlsm-important">*</span> ' + ftFeeAmount + ':' + '</label>' +
										'<input type="number" step="1" min="1" name="fee_amount[]" class="form-control" id="wlsm_fee_amount_' + item.ID + '" placeholder="' + ftAmountPlaceholder + '" value="'+ item.amount+'">' +
									'</div>' +
								'</div>' +
							'</div>'
						);
					});
				}
				$('.wlsm_fee_period_selectpicker').selectpicker();
				$('.wlsm-fee-box').not('.class-id-'+classId).remove();
			}

			var nonce 		= $(this).data('nonce');
			var sections 	= $('#wlsm_section');
			var subjects 	= $('#wlsm_subjects');
			var activity = $('#wlsm_activity');
			var fee_box = isInvoiceFeePage ? invoiceFeesBox : $('#fees-box');
			var subjects_study = $('#wlsm_subjects');
			var student_type = $('#student_type');
			var fetchStudents = sections.data('fetch-students');
			$('div.text-danger').remove();
			if(classId && nonce) {
				var data = 'action=wlsm-get-class-sections&nonce=' + nonce + '&class_id=' + classId + '&student_type=' + student_type.val();
				if(sections.data('all-sections')) {
					data += '&all_sections=1';
				}
				$.ajax({
					data: data,
					url: ajaxurl,
					type: 'POST',
					success: function(res) {

						var options      = [];
						var subjts       = [];
						var fees_arr     = [];
						var option_study = [];
						var activities   = [];

						options.push('<option value="">Select Section</option>');

						res.forEach(function(item) {
							if (item.section != null) {
								if (typeof item.section.ID !== 'undefined') {
									var option = '<option value="' + item.section.ID + '">' + item.section.label + '</option>';
									options.push(option);
								}
							}
						});

						res.forEach(function(item) {
							if (item.subject) {
								var subj = '<option value="' + item.subject.ID + '">' + item.subject.subject_name + '</option>';
								subjts.push(subj);

							}
						});

						var seenClassFeeIds = {};

						res.forEach(function(item) {
							if (item.fees) {
								if (seenClassFeeIds[item.fees.ID]) {
									return;
								}
								seenClassFeeIds[item.fees.ID] = true;

								var feeTerm = item.fees.term || '';
								var feeHtml = '';

								if (isInvoiceFeePage) {
									var feePeriods = {};
									if (invoiceFeesBox.length && invoiceFeesBox.data('fee-periods')) {
										feePeriods = invoiceFeesBox.data('fee-periods');
									}
									var periodOptions = '';
									if (typeof feePeriods === 'object' && feePeriods !== null) {
										for (var periodKey in feePeriods) {
											if (feePeriods.hasOwnProperty(periodKey)) {
												var selectedPeriod = (periodKey === item.fees.period) ? ' selected' : '';
												periodOptions += '<option value="' + periodKey + '"' + selectedPeriod + '>' + feePeriods[periodKey] + '</option>';
											}
										}
									} else {
										periodOptions = '<option value="' + (item.fees.period || '') + '">' + (item.fees.period || '') + '</option>';
									}

									feeHtml = '<div class="wlsm-fee-box card col" data-fee="' + item.fees.ID + '" data-fee-term="' + feeTerm + '">' +
									'<button type="button" class="btn btn-sm btn-danger wlsm-remove-fee-btn"><i class="fas fa-times"></i></button>' +
									'<input type="hidden" name="fee_id[]" value="' + item.fees.ID + '">' +
									'<div class="form-row">' +
										'<div class="form-group col-md-3">' +
											'<label for="wlsm_fee_label_' + item.fees.ID + '" class="wlsm-font-bold"><span class="wlsm-important">*</span> Fee Type:</label>' +
											'<input type="text" name="fee_label[]" class="form-control" id="wlsm_fee_label_' + item.fees.ID + '" placeholder="Enter fee type" value="' + (item.fees.label || '') + '">' +
										'</div>' +
										'<div class="form-group col-md-3">' +
											'<label for="wlsm_fee_period_' + item.fees.ID + '" class="wlsm-font-bold"><span class="wlsm-important">*</span> Period:</label>' +
											'<select name="fee_period[]" class="form-control selectpicker wlsm_fee_period_selectpicker" id="wlsm_fee_period_' + item.fees.ID + '" data-live-search="true">' +
												periodOptions +
											'</select>' +
										'</div>' +
										'<div class="form-group col-md-3">' +
											'<label for="wlsm_fee_amount_' + item.fees.ID + '" class="wlsm-font-bold"><span class="wlsm-important">*</span> Amount:</label>' +
											'<input type="number" step="any" min="0" name="fee_amount[]" class="form-control" id="wlsm_fee_amount_' + item.fees.ID + '" placeholder="Enter amount" value="' + (item.fees.amount || '') + '">' +
										'</div>' +
										'<div class="form-group col-md-3">' +
											'<label class="wlsm-font-bold">Discount:</label>' +
											'<div class="input-group">' +
												'<input type="checkbox" name="fee_discount_labels[]" value="' + (item.fees.label || '') + '" class="fee-discount-checkbox" data-fee-index="' + item.fees.ID + '">' +
												'<input type="number" step="any" min="0" name="fee_discount_percents[]" class="form-control fee-discount-percent" placeholder="%" style="display:none;" data-fee-index="' + item.fees.ID + '">' +
												'<input type="number" step="any" min="0" name="fee_discount_amounts[]" class="form-control fee-discount-amount" placeholder="Amount" style="display:none;" data-fee-index="' + item.fees.ID + '">' +
											'</div>' +
										'</div>' +
									'</div>' +
								'</div>';
								} else {
									feeHtml = '<div class="wlsm-fee-box card col " data-fee="' + item.fees.ID + '">' +
									'<button type="button" class="btn btn-sm btn-danger wlsm-remove-fee-btn"><i class="fas fa-times"></i></button>' +
										'<input type="hidden" name="fee_id[]" value="' + item.fees.ID + '">' +
										'<input type="hidden" name="active_on_dashboard[]" value="' + item.fees.active_on_dashboard + '">' +
										'<input type="hidden" name="active_on_admission[]" value="' + item.fees.active_on_admission + '">' +

									'<div class="form-row">' +
										'<div class="form-group col-md-4">' +
											'<label for="wlsm_fee_label_' + item.fees.ID + '" class="wlsm-font-bold"><span class="wlsm-important">*</span> Fee Type:' + '</label>' +
											'<input type="text" name="fee_label[]" class="form-control" id="wlsm_fee_label_' + item.fees.ID + '" placeholder="" value="'+ item.fees.label +'" readonly>' +
										'</div>' +
										'<div class="form-group col-md-4">' +
											'<label for="wlsm_fee_period_' + item.fees.ID + '" class="wlsm-font-bold"><span class="wlsm-important">*</span> Period :' + '</label>'+
											 '<input type="text" step="1" min="1" name="fee_period[]" class="form-control" id="wlsm_fee_amount_' + item.fees.ID + '" placeholder="" value="'+ item.fees.period+'" readonly>' +
										'</div>' +
										'<div class="form-group col-md-4">' +
											'<label for="wlsm_fee_amount_' + item.fees.ID + '" class="wlsm-font-bold"><span class="wlsm-important">*</span>Amont:' + '</label>' +
											'<input type="number" step="1" min="1" name="fee_amount[]" class="form-control" id="wlsm_fee_amount_' + item.fees.ID + '" placeholder="" value="'+ item.fees.amount+'" readonly>' +
										'</div>' +
									'</div>' +
								'</div>';
								}

								fees_arr.push(feeHtml);
							}
						});
						res.forEach(function(item) {
							if (item.subject) {
								var optstudy = '<option value="' + item.subject.ID + '">' + item.subject.subject_name + '</option>';
								option_study.push(optstudy);
							}
						});
						res.forEach(function(item) {
							if (item.activity) {
								var optstudy = '<option value="' + item.activity.ID + '">' + item.activity.title + '</option>';
								activities.push(optstudy);
							}
						});

						sections.html(options);
						subjects.html(subjts);
						activity.html(activities);
						activity.selectpicker('refresh');
						if (isInvoiceFeePage) {
							var feeSection = $('#fee-section');
							if (feeSection.length) {
								feeSection.show();
							}
							fee_box.empty().html(fees_arr.join(''));
							fee_box.find('.wlsm_fee_period_selectpicker').selectpicker();
							if (typeof wlsmToggleHiddenFeeInputs === 'function') {
								wlsmToggleHiddenFeeInputs(fee_box);
							}
							if (typeof wlsmSyncVisibleFeeTotals === 'function') {
								wlsmSyncVisibleFeeTotals(fee_box);
							} else if (typeof window.calculateInvoiceTotalWithDiscounts === 'function') {
								window.calculateInvoiceTotalWithDiscounts();
							}
						} else {
							fee_box.html(fees_arr);
							fee_box.selectpicker('refresh');
						}
						subjects_study.html(option_study);
						$('#wlsm_subject_table').selectpicker();
						$('#wlsm_subjects').selectpicker();
						sections.selectpicker('refresh');
						if(fetchStudents) {
							sections.trigger('change');
						}
					}
				});
			} else {
				sections.html([]);
				sections.selectpicker('refresh');
				if(fetchStudents) {
					sections.trigger('change');
				}
			}

			// Load concessions for this class
			var concessionsSelect = $('#wlsm_concession');
			if (concessionsSelect.length) {
				if (classId) {
					var selectedConcession = concessionsSelect.data('selected-concession') || '';
					loadConcessionsByClass(classId, selectedConcession);
				} else {
					// Clear concessions if no class selected
					concessionsSelect.html('<option value="">Please select a class first</option>');
					concessionsSelect.selectpicker('refresh');
				}
			}
		});

		// Fee type list on student selection
		// Use both change and changed.bs.select events for selectpicker compatibility
		// Flag to prevent multiple simultaneous AJAX calls
		var isLoadingStudentFees = false;
		var lastLoadedStudentId = null;
		
		function loadStudentFees() {
			var studentId = $("#wlsm_student").val();
			
			// CRITICAL: Don't proceed if student ID is empty, null, undefined, or 0
			if (!studentId || studentId === '' || studentId === '0' || studentId === 0) {
				// Reset flags
				isLoadingStudentFees = false;
				lastLoadedStudentId = null;
				return;
			}
			
			// Prevent multiple simultaneous calls
			if (isLoadingStudentFees) {
				return;
			}
			
			// Prevent loading the same student ID again (normalize to string for comparison)
			var studentIdStr = String(studentId);
			if (lastLoadedStudentId && String(lastLoadedStudentId) === studentIdStr) {
				return;
			}
			
			
			var fee_box = $('#fees-box_list');
			var fee_a = $('#fee-amount');
			var invoice_amount = $('#wlsm_invoice_amount');

			$('div.text-danger').remove();
			if(studentId && studentId !== '' && studentId !== '0' && studentId !== 0) {
				// Set loading flag
				isLoadingStudentFees = true;
				lastLoadedStudentId = studentId;
				
				var selectedInvoiceTerm = $('#wlsm_invoice_term').val() || '';
				var data = 'action=wlsm-get-fee-type&student_id=' + studentId + '&invoice_term=' + encodeURIComponent(selectedInvoiceTerm);

				$.ajax({
					data: data,
					url: ajaxurl,
					type: 'POST',
					dataType: 'json',
					success: function(res) {
						var option_study    = [];
						var total_amount = 0;
						
						// Handle both array and object responses
						var feesArray = res;
						if (res && !Array.isArray(res) && typeof res === 'object') {
							// Convert object to array
							feesArray = Object.keys(res).map(function(key) {
								return res[key];
							});
						}
						
						if (feesArray && Array.isArray(feesArray) && feesArray.length > 0) {
							feesArray.forEach(function(item, index) {
								
								if (item && item.fees) {
									var feeTerm = item.fees.term || '';
									// Get fee periods from the container's data attribute
									var feePeriods = {};
									var feesBox = $('#fees-box_list');
									if (feesBox.length && feesBox.data('fee-periods')) {
										feePeriods = feesBox.data('fee-periods');
									}
									
									// Build period select options
									var periodOptions = '';
									if (typeof feePeriods === 'object' && feePeriods !== null) {
										for (var periodKey in feePeriods) {
											if (feePeriods.hasOwnProperty(periodKey)) {
												var selected = (periodKey === item.fees.period) ? ' selected' : '';
												periodOptions += '<option value="' + periodKey + '"' + selected + '>' + feePeriods[periodKey] + '</option>';
											}
										}
									} else {
										// Fallback if periods not available
										periodOptions = '<option value="' + (item.fees.period || '') + '">' + (item.fees.period || '') + '</option>';
									}
									
									var fee_type = '<div class="wlsm-fee-box card col" data-fee="' + item.fees.ID + '" data-fee-term="' + feeTerm + '">' +
									'<button type="button" class="btn btn-sm btn-danger wlsm-remove-fee-btn"><i class="fas fa-times"></i></button>' +
									'<input type="hidden" name="fee_id[]" value="'+ item.fees.ID+'">' +
									'<div class="form-row">' +
										'<div class="form-group col-md-3">' +
											'<label for="wlsm_fee_label_' + item.fees.ID + '" class="wlsm-font-bold"><span class="wlsm-important">*</span> Fee Type:</label>' +
											'<input type="text" name="fee_label[]" class="form-control" id="wlsm_fee_label_' + item.fees.ID + '" placeholder="Enter fee type" value="'+ (item.fees.label || '') +'">' +
										'</div>' +
										'<div class="form-group col-md-3">' +
											'<label for="wlsm_fee_period_' + item.fees.ID + '" class="wlsm-font-bold"><span class="wlsm-important">*</span> Period:</label>' +
											'<select name="fee_period[]" class="form-control selectpicker wlsm_fee_period_selectpicker" id="wlsm_fee_period_' + item.fees.ID + '" data-live-search="true">' +
												periodOptions +
											'</select>' +
										'</div>' +
										'<div class="form-group col-md-3">' +
											'<label for="wlsm_fee_amount_' + item.fees.ID + '" class="wlsm-font-bold"><span class="wlsm-important">*</span> Amount:</label>' +
											'<input type="number" step="any" min="0" name="fee_amount[]" class="form-control" id="wlsm_fee_amount_' + item.fees.ID + '" placeholder="Enter amount" value="'+ (item.fees.amount || '') +'">' +
										'</div>' +
										'<div class="form-group col-md-3">' +
											'<label class="wlsm-font-bold">Discount:</label>' +
											'<div class="input-group">' +
												'<input type="checkbox" name="fee_discount_labels[]" value="' + (item.fees.label || '') + '" class="fee-discount-checkbox" data-fee-index="' + item.fees.ID + '">' +
												'<input type="number" step="any" min="0" name="fee_discount_percents[]" class="form-control fee-discount-percent" placeholder="%" style="display:none;" data-fee-index="' + item.fees.ID + '">' +
												'<input type="number" step="any" min="0" name="fee_discount_amounts[]" class="form-control fee-discount-amount" placeholder="Amount" style="display:none;" data-fee-index="' + item.fees.ID + '">' +
											'</div>' +
										'</div>' +
									'</div>' +
								'</div>';

									option_study.push(fee_type);
									total_amount += Number(item.fees.amount) || 0;
									
								}
							});
							
							// Log how many fees were processed
						} else {
							if (!res || (Array.isArray(res) && res.length === 0)) {
								fee_box.html('<div class="text-muted text-center p-3">No fees found for this student\'s class.</div>');
							}
						}

						// Join array into string before setting HTML
						if (option_study.length > 0) {
							var htmlContent = option_study.join('');
							
							// Ensure the fee-section container is visible (check invoice type)
							var selectedInvoiceType = $('input[name="invoice_type"]:checked').val();
							if (selectedInvoiceType === 'single_invoice_fee_type' || selectedInvoiceType === 'bulk_invoice') {
								var feeSection = $('#fee-section');
								if (feeSection.length) {
									feeSection.show().css({
										'display': 'block',
										'visibility': 'visible'
									});
								}
							}
							
							// Ensure the container is visible
							fee_box.show().css({
								'display': 'block',
								'visibility': 'visible',
								'opacity': '1'
							});
							
							// Clear any existing content first
							fee_box.empty();
							
							// Set the HTML
							fee_box.html(htmlContent);
							
							// Fetch student concession data
							if (typeof window.fetchStudentConcession === 'function') {
								window.fetchStudentConcession(studentId);
							}
							
							// Initialize selectpicker for period selects (with a small delay to ensure DOM is ready)
							setTimeout(function() {
								fee_box.find('.wlsm_fee_period_selectpicker').selectpicker();
								
								// Initialize discount checkbox handlers
								fee_box.find('.fee-discount-checkbox').on('change', function() {
									var checkbox = $(this);
									var percentInput = checkbox.closest('.input-group').find('.fee-discount-percent');
									var amountInput = checkbox.closest('.input-group').find('.fee-discount-amount');
									
									if (checkbox.is(':checked')) {
										percentInput.show();
										amountInput.show();
									} else {
										percentInput.hide().val('');
										amountInput.hide().val('');
									}
									
									// Recalculate invoice total with discounts and concessions
									if (typeof window.calculateInvoiceTotalWithDiscounts === 'function') {
										window.calculateInvoiceTotalWithDiscounts();
									}
								});
								
								// Initialize discount input handlers
								fee_box.find('input[name="fee_discount_percents[]"], input[name="fee_discount_amounts[]"]').on('input', function() {
									// Recalculate invoice total with discounts and concessions
									if (typeof window.calculateInvoiceTotalWithDiscounts === 'function') {
										window.calculateInvoiceTotalWithDiscounts();
									}
								});
								
								// Ensure fee boxes are visible
								fee_box.find('.wlsm-fee-box').show().css({
									'display': 'block',
									'visibility': 'visible',
									'opacity': '1'
								});
								
								// Log that HTML was set
								var feeBoxes = fee_box.find('.wlsm-fee-box');
								var visibleCount = feeBoxes.filter(':visible').length;
							}, 50);
							
							// Log immediately after setting HTML
							var feeBoxes = fee_box.find('.wlsm-fee-box');
							var visibleCount = feeBoxes.filter(':visible').length;
						} else {
							// Log if no fees were added
						}
						jQuery(fee_a).val(total_amount);
						
						// Calculate total with individual fee discounts
						var totalWithDiscounts = 0;
						fee_box.find('.wlsm-fee-box').each(function() {
							var $feeBox = $(this);
							var feeAmountInput = $feeBox.find('input[name="fee_amount[]"]');
							var discountCheckbox = $feeBox.find('input[name="fee_discount_labels[]"]');
							var discountPercentInput = $feeBox.find('input[name="fee_discount_percents[]"]');
							var discountAmountInput = $feeBox.find('input[name="fee_discount_amounts[]"]');
							
							var originalAmount = parseFloat(feeAmountInput.val()) || 0;
							var discountedAmount = originalAmount;
							
							// Check if discount is enabled for this fee
							if (discountCheckbox.is(':checked')) {
								var discountPercent = parseFloat(discountPercentInput.val()) || 0;
								var discountAmount = parseFloat(discountAmountInput.val()) || 0;
								
								if (discountPercent > 0) {
									// Percentage discount
									var discountValue = (originalAmount * discountPercent) / 100;
									discountedAmount = originalAmount - discountValue;
								} else if (discountAmount > 0) {
									// Fixed amount discount
									discountedAmount = originalAmount - Math.min(discountAmount, originalAmount);
								}
							}
							
							totalWithDiscounts += discountedAmount;
						});
						
						jQuery(invoice_amount).val(totalWithDiscounts > 0 ? totalWithDiscounts.toFixed(2) : total_amount);
						// Payable Amount (#wlsm_invoice_amount_2) is what POSTs as invoice_amount — keep in sync until concession AJAX finishes.
						$('#wlsm_invoice_amount_2').val(totalWithDiscounts > 0 ? totalWithDiscounts.toFixed(2) : total_amount);
						
						// Refresh selectpicker if it exists
						if (fee_box.hasClass('selectpicker') || fee_box.find('.selectpicker').length > 0) {
							fee_box.selectpicker('refresh');
						}
						if (fee_a.hasClass('selectpicker') || fee_a.find('.selectpicker').length > 0) {
							fee_a.selectpicker('refresh');
						}
						
						// Apply term filter if one is already selected
						// Use setTimeout to ensure HTML is set before filtering
						setTimeout(function() {
							var selectedTerm = $('#wlsm_invoice_term').val();
							if (selectedTerm && selectedTerm !== '') {
								var feeBoxesBefore = fee_box.find('.wlsm-fee-box').length;
								$('#wlsm_invoice_term').trigger('change');
								
								// After filter, ensure visible fees are still visible
								setTimeout(function() {
									var feeBoxesAfter = fee_box.find('.wlsm-fee-box');
									var visibleAfter = feeBoxesAfter.filter(':visible').length;
									
									// Force show all fee boxes that should be visible
									feeBoxesAfter.each(function() {
										var $box = $(this);
										var feeTerm = $box.data('fee-term') || '';
										if (feeTerm === selectedTerm || feeTerm === 'all_terms' || !selectedTerm) {
											$box.show().css({
												'display': 'block',
												'visibility': 'visible',
												'opacity': '1'
											});
										}
									});
								}, 50);
							} else {
								// No term selected, show all fees
								fee_box.find('.wlsm-fee-box').show().css({
									'display': 'block',
									'visibility': 'visible',
									'opacity': '1'
								});
							}
						}, 150);
						
						// Reset loading flag after a delay to allow DOM updates
						setTimeout(function() {
							isLoadingStudentFees = false;
							// Stop polling since fees are now loaded
							if (typeof stopPolling === 'function') {
								stopPolling();
							}
						}, 200);
					},
					error: function(xhr, status, error) {
						// Log the error
						fee_box.html('<div class="text-danger p-3">Error loading fee types. Please try again.</div>');
						
						// Reset loading flag on error
						isLoadingStudentFees = false;
						lastLoadedStudentId = null;
					}
				});
			} else {
				// Reset flag if no student ID
				isLoadingStudentFees = false;
				lastLoadedStudentId = null;
			}
		}
		
		// Log immediately when script loads
		
		// Attach handler using multiple methods to ensure it works
		// Use event delegation on the document to catch events even after selectpicker refresh
		$(document).on('change', 'select#wlsm_student', function(e) {
			var newValue = $(this).val();
			// Refresh selectpicker to update button text (especially for bulk mode)
			$(this).selectpicker('refresh');
			// Reset the last loaded student ID so it can reload
			lastLoadedStudentId = null;
			// Update polling state
			if (typeof updatePollingState === 'function') {
				updatePollingState(newValue);
			}
			// Restart polling if needed (only if no student selected)
			if ((!newValue || newValue === '' || newValue === '0') && !pollingInterval) {
				startPollingIfNeeded();
			}
			loadStudentFees();
		});
		
		$(document).on('changed.bs.select', 'select#wlsm_student', function(e) {
			var newValue = $(this).val();
			// Refresh selectpicker to update button text (especially for bulk mode)
			$(this).selectpicker('refresh');
			// Reset the last loaded student ID so it can reload
			lastLoadedStudentId = null;
			// Update polling state
			if (typeof updatePollingState === 'function') {
				updatePollingState(newValue);
			}
			// Restart polling if needed (only if no student selected)
			if ((!newValue || newValue === '' || newValue === '0') && !pollingInterval) {
				startPollingIfNeeded();
			}
			loadStudentFees();
		});
		
		// Also listen on the selectpicker container (bootstrap-select creates a wrapper)
		$(document).on('changed.bs.select', function(e) {
			if ($(e.target).is('#wlsm_student') || $(e.target).closest('.bootstrap-select').find('#wlsm_student').length > 0) {
				var newValue = $('#wlsm_student').val();
				// Reset the last loaded student ID so it can reload
				lastLoadedStudentId = null;
				loadStudentFees();
			}
		});
		
		// Also try direct binding after page load
		$(document).ready(function() {
			// Log that handlers are being attached
			
			// Direct binding as backup
			$('#wlsm_student').on('change', function(e) {
				var newValue = $(this).val();
				// Reset the last loaded student ID so it can reload
				lastLoadedStudentId = null;
				// Update polling state
				updatePollingState(newValue);
				loadStudentFees();
			});
			
			$('#wlsm_student').on('changed.bs.select', function(e) {
				var newValue = $(this).val();
				// Reset the last loaded student ID so it can reload
				lastLoadedStudentId = null;
				// Update polling state
				updatePollingState(newValue);
				loadStudentFees();
			});
			
			// Also try manual trigger test
			setTimeout(function() {
			}, 2000);
			
			// Polling fallback: Check if value changes every 500ms (with debouncing)
			// Only poll if no student is selected initially
			var lastStudentValue = $('#wlsm_student').val();
			var pollingTimeout = null;
			var pollingInterval = null;
			var pollingStopped = false; // Flag to prevent restarting polling
			
			// Function to stop polling completely
			function stopPolling() {
				if (pollingInterval) {
					clearInterval(pollingInterval);
					pollingInterval = null;
				}
				if (pollingTimeout) {
					clearTimeout(pollingTimeout);
					pollingTimeout = null;
				}
				pollingStopped = true;
			}
			
			// Function to update polling state when value changes via events
			function updatePollingState(newValue) {
				// Normalize to string for comparison (handles arrays)
				var newValueStr = '';
				if (Array.isArray(newValue)) {
					newValueStr = newValue.sort().join(',');
				} else if (newValue) {
					newValueStr = String(newValue);
				}
				
				var lastValueStr = '';
				if (Array.isArray(lastStudentValue)) {
					lastValueStr = lastStudentValue.sort().join(',');
				} else if (lastStudentValue) {
					lastValueStr = String(lastStudentValue);
				}
				
				// Update lastStudentValue (store as array if it's an array, otherwise as string)
				lastStudentValue = newValue;
				
				// Stop polling if a valid student is selected
				if (newValueStr && newValueStr !== '' && newValueStr !== '0') {
					stopPolling();
				} else if (!newValueStr || newValueStr === '' || newValueStr === '0') {
					// Reset flag if student is cleared
					pollingStopped = false;
				}
			}
			
			// Start polling only if needed (when no student is selected)
			function startPollingIfNeeded() {
				if (pollingInterval || pollingStopped) {
					return; // Already polling or stopped
				}
				
				var currentValue = $('#wlsm_student').val();
				var currentValueStr = currentValue ? String(currentValue) : '';
				
				// Don't start polling if a student is already selected
				if (currentValueStr && currentValueStr !== '' && currentValueStr !== '0') {
					lastStudentValue = currentValue;
					pollingStopped = true;
					return;
				}
				
				pollingInterval = setInterval(function() {
					// Check if polling should be stopped
					if (pollingStopped) {
						stopPolling();
						return;
					}
					
					var currentValue = $('#wlsm_student').val();
					// Normalize to string for proper comparison (handles arrays, null/undefined)
					var currentValueStr = '';
					if (Array.isArray(currentValue)) {
						currentValueStr = currentValue.sort().join(',');
					} else if (currentValue) {
						currentValueStr = String(currentValue);
					}
					
					var lastValueStr = '';
					if (Array.isArray(lastStudentValue)) {
						lastValueStr = lastStudentValue.sort().join(',');
					} else if (lastStudentValue) {
						lastValueStr = String(lastStudentValue);
					}
					
					// CRITICAL: Stop polling if student ID is empty/invalid
					if (!currentValueStr || currentValueStr === '' || currentValueStr === '0') {
						// Update lastStudentValue to prevent false change detection
						if (lastValueStr !== '') {
							lastStudentValue = '';
						}
						return; // Don't process empty values
					}
					
					// CRITICAL: If values are the same, don't do anything (prevent false change detection)
					if (currentValueStr === lastValueStr) {
						// Value hasn't changed - stop polling since student is selected
						stopPolling();
						return;
					}
					
					// Only trigger if value actually changed and we're not already loading
					if (currentValueStr !== lastValueStr && !isLoadingStudentFees) {
						// Clear any pending timeout
						if (pollingTimeout) {
							clearTimeout(pollingTimeout);
						}
						
						// Debounce: wait 500ms before actually calling loadStudentFees
						pollingTimeout = setTimeout(function() {
							// Check again if polling should be stopped
							if (pollingStopped) {
								pollingTimeout = null;
								return;
							}
							
							// Double-check the value hasn't changed again during the debounce period
							var finalValue = $('#wlsm_student').val();
							var finalValueStr = finalValue ? String(finalValue) : '';
							
							// Only proceed if value is valid and hasn't changed
							if (finalValueStr && finalValueStr !== '' && finalValueStr !== '0' && 
							    finalValueStr === currentValueStr && !isLoadingStudentFees) {
								lastStudentValue = finalValue;
								loadStudentFees();
							}
							pollingTimeout = null;
						}, 500);
					}
				}, 1000); // Check every 1 second instead of 500ms to reduce load
			}
			
			// Start polling only if no student is initially selected
			if (!lastStudentValue || lastStudentValue === '' || lastStudentValue === '0') {
				startPollingIfNeeded();
			}
		});

		$(document).on('change', '.wlsm_section', function() {
			var classId = $('#wlsm_class').val();
			var sectionId = this.value;
			if(!sectionId) {
				sectionId = 0;
			}
			var nonce = $(this).data('nonce');
			var students = $('#wlsm_student');
			var subjects = $('#wlsm_subjects');
			$('div.text-danger').remove();
			if(classId && nonce) {
				var data = 'action=wlsm-get-section-students&nonce=' + nonce + '&section_id=' + sectionId + '&class_id=' + classId;
				var onlyActive = $(this).data('only-active');
				var skipTransferred = $(this).data('skip-transferred');
				if(typeof onlyActive !== 'undefined') {
					data += '&only_active=' + onlyActive;
				}
				if(typeof skipTransferred !== 'undefined') {
					data += '&skip_transferred=' + skipTransferred;
				}

				$.ajax({
					data: data,
					url: ajaxurl,
					type: 'POST',
					success: function(res) {
						var options = [];
						// options.push('<option value="all">Select All</option>');
						res.forEach(function(item) {
							var option = '<option value="' + item.ID + '">' + item.name + ' (' + item.enrollment_number + ')' + '</option>';
							options.push(option);
						});
						students.html(options);
						students.selectpicker('refresh');
						
						// Reset polling state since students list changed
						if (typeof updatePollingState === 'function') {
							updatePollingState(null);
						}
						
						// Re-attach fee loading handler after selectpicker refresh
						// Remove all existing handlers first
						students.off('change changed.bs.select');
						
						// Attach using multiple methods
						students.on('change', function() {
							var newValue = $(this).val();
							// Reset the last loaded student ID so it can reload
							lastLoadedStudentId = null;
							// Update polling state
							if (typeof updatePollingState === 'function') {
								updatePollingState(newValue);
							}
							loadStudentFees();
						});
						
						students.on('changed.bs.select', function() {
							var newValue = $(this).val();
							// Refresh selectpicker to update button text (especially for bulk mode)
							students.selectpicker('refresh');
							// Reset the last loaded student ID so it can reload
							lastLoadedStudentId = null;
							// Update polling state
							if (typeof updatePollingState === 'function') {
								updatePollingState(newValue);
							}
							loadStudentFees();
						});
						
						// Also try listening on the selectpicker container
						var selectpickerContainer = students.next('.bootstrap-select');
						if (selectpickerContainer.length > 0) {
							selectpickerContainer.find('select').off('change').on('change', function() {
								var newValue = $(this).val();
								// Reset the last loaded student ID so it can reload
								lastLoadedStudentId = null;
								loadStudentFees();
							});
						}
						
						// Also log that students were loaded
					}
				});
			} else {
				students.html([]);
				students.selectpicker('refresh');
				// Reset polling state since students list was cleared
				if (typeof updatePollingState === 'function') {
					updatePollingState(null);
				}
			}
		});

		// get class fees report total.
		$(document).on('change', '#wlsm_payment_method, #wlsm_report_term, #wlsm_class, #wlsm_section', function() {
			var class_total_pending = $('#fees_report_total_pending');
			var class_total_paid = $('#fees_report_total_paid');
			if (!class_total_pending.length && !class_total_paid.length) {
				return;
			}

			var classId = $('#wlsm_class').val();
			var paymentMethod = $('#wlsm_payment_method').val();
			var reportTerm = $('#wlsm_report_term').val() || '';
			var sectionId = $('#wlsm_section').val();
			if(!sectionId) {
				sectionId = 0;
			}
			var nonce = $('#wlsm_payment_method').data('nonce');
			$('div.text-danger').remove();
			if(classId && nonce) {
				var data = 'action=wlsm-get-fees-total&nonce=' + nonce + '&section_id=' + sectionId + '&class_id=' + classId + '&payment_method=' + paymentMethod + '&term=' + encodeURIComponent(reportTerm);
				$.ajax({
					data: data,
					url: ajaxurl,
					type: 'POST',
					success: function(res) {
						// update text class_total_pending and class_total_paid with res data
						class_total_pending.html(res.total_pending);
						class_total_paid.html(res.total_paid);

					}
				});
			}
		});

		$(document).on('change', '#wlsm_school', function() {
			var schoolId = this.value;
			var nonce = $(this).data('nonce');
			var classes = $('#wlsm_school_class');
			$('div.text-danger').remove();
			if(schoolId && nonce) {
				var data = 'action=wlsm-get-school-classes&nonce=' + nonce + '&school_id=' + schoolId;
				$.ajax({
					data: data,
					url: ajaxurl,
					type: 'POST',
					success: function(res) {
						var options = [];
						res.forEach(function(item) {
							var option = '<option value="' + item.ID + '">' + item.label + '</option>';
							options.push(option);
						});
						classes.html(options);
						classes.selectpicker('refresh');
						classes.trigger('change');
					}
				});
			} else {
				classes.html([]);
				classes.selectpicker('refresh');
				classes.trigger('change');
			}
		});

		$(document).on('change', '#wlsm_school_class', function() {
			var schoolId = $('#wlsm_school').val();
			var classId = this.value;
			var nonce = $(this).data('nonce');
			var sections = $('#wlsm_school_class_section');
			$('div.text-danger').remove();
			if(schoolId && classId && nonce) {
				var data = 'action=wlsm-get-school-class-sections&nonce=' + nonce + '&school_id=' + schoolId + '&class_id=' + classId;
				$.ajax({
					data: data,
					url: ajaxurl,
					type: 'POST',
					success: function(res) {
						var options = [];
						res.forEach(function(item) {
							var option = '<option value="' + item.ID + '">' + item.label + '</option>';
							options.push(option);
						});
						sections.html(options);
						sections.selectpicker('refresh');
					}
				});
			} else {
				sections.html([]);
				sections.selectpicker('refresh');
			}
		});

		$(document).on('change', '.wlsm_class_subjects', function() {
			var classId = this.value;
			var nonce = $(this).data('nonce-subjects');
			var subjects = $('#wlsm_subject');
			var sections = $('#wlsm_section');
			$('div.text-danger').remove();
			if(classId && nonce) {
				var data = 'action=wlsm-get-class-subjects&nonce=' + nonce + '&class_id=' + classId;
				if(sections.data('all-sections')) {
					data += '&all_sections=1';
				}
				$.ajax({
					data: data,
					url: ajaxurl,
					type: 'POST',
					success: function(res) {
						var options = [];
						var section_options = [];
						options.push('<option value="">Select subject</option>');

						res.forEach(function(item) {
							if (item.subject) {
								var option = '<option value="' + item.subject.ID + '">' + item.subject.label + '</option>';
							options.push(option);
							}
						});
						res.forEach(function(item) {
							if (item.section) {
								var option2 = '<option value="' + item.section.ID + '">' + item.section.label + '</option>';
								section_options.push(option2);

							}
						});
						sections.html(section_options);
						sections.selectpicker('refresh');
						subjects.html(options);
						subjects.selectpicker('refresh');
					}
				});
			} else {
				sections.html([]);
				sections.selectpicker('refresh');
				subjects.html([]);
				subjects.selectpicker('refresh');
			}
		});

		$(document).on('change', '.wlsm_class_chapter', function() {
			var subjectID = this.value;
			var nonce = $(this).data('nonce-chapter');
			var chapter = $('#wlsm_chapter');
			$('div.text-danger').remove();
			if(subjectID && nonce) {
				var data = 'action=wlsm-get-class-chapter&nonce=' + nonce + '&subject_id=' + subjectID;
				$.ajax({
					data: data,
					url: ajaxurl,
					type: 'POST',
					success: function(res) {
						var options = [];
						res.forEach(function(item) {
							if (item) {
								var option = '<option value="' + item.ID + '">' + item.title + '</option>';
							options.push(option);
							}
						});
						chapter.html(options);
						chapter.selectpicker('refresh');
					}
				});
			} else {
				chapter.html([]);
				chapter.selectpicker('refresh');
			}
		});

		$(document).on('change', '.wlsm_subject_teachers', function() {
			var subjectId = this.value;
			var nonce = $(this).data('nonce-teachers');
			var teachers = $('#wlsm_teacher');
			$('div.text-danger').remove();
			if(subjectId && nonce) {
				var data = 'action=wlsm-get-subject-teachers&nonce=' + nonce + '&subject_id=' + subjectId;
				$.ajax({
					data: data,
					url: ajaxurl,
					type: 'POST',
					success: function(res) {
						var options = [];
						res.forEach(function(item) {
							var option = '<option value="' + item.ID + '">' + item.label + '</option>';
							options.push(option);
						});
						teachers.html(options);
						teachers.selectpicker('refresh');
					}
				});
			} else {
				teachers.html([]);
				teachers.selectpicker('refresh');
			}
		});

		$(document).on('change', '.wlsm_students_subjects', function() {
			var studentID = this.value;
			var nonce = $(this).data('nonce-subjects');
			var subjects = $('#wlsm_subject');
			if(studentID && nonce) {
				var data = 'action=wlsm-get-students-subjects&nonce=' + nonce + '&student_id=' + studentID;
				$.ajax({
					data: data,
					url: ajaxurl,
					type: 'POST',
					success: function(res) {
						var options = [];
						var section_options = [];
						res.forEach(function(item) {
							if (item.subject) {
								var option = '<option value="' + item.subject.ID + '">' + item.subject.label + '</option>';
							options.push(option);
							}
						});
						subjects.html(options);
						subjects.selectpicker('refresh');
					}
				});
			} else {
				subjects.html([]);
				subjects.selectpicker('refresh');
			}
		});

		var wlsmSendFirebase = $(".wlsm-send-firebase");
		var wlsmSendEmail = $(".wlsm-send-email");
		var wlsmSendSMS = $(".wlsm-send-sms");
		wlsmSendEmail.hide();
		wlsmSendSMS.hide();

		$(document).on("change", "#wlsm_send_firebase_notification", function () {
		  if ($(this).is(":checked")) {
			wlsmSendFirebase.fadeIn();
		  } else {
			wlsmSendFirebase.hide();
		  }
		});

		$(document).on("change", "#wlsm_send_email_notification", function () {
		  if ($(this).is(":checked")) {
			wlsmSendEmail.fadeIn();
		  } else {
			wlsmSendEmail.hide();
		  }
		});

		$(document).on("change", "#wlsm_send_sms_notification", function () {
		  if ($(this).is(":checked")) {
			wlsmSendSMS.fadeIn();
		  } else {
			wlsmSendSMS.hide();
		  }
		});


		// Set certificate data positions.
		var certificateName = $('.ctf-data-name');
		$(document).on('keyup', '#ctf-pos-x-name', function() {
			var pos = $(this).val();
			certificateName.css({'left': pos + 'pt'});
		});
		$(document).on('keyup', '#ctf-pos-y-name', function() {
			var pos = $(this).val();
			certificateName.css({'top': pos + 'pt'});
		});

		var certificateRollNumber = $('.ctf-data-roll-number');
		$(document).on('keyup', '#ctf-pos-x-roll-number', function() {
			var pos = $(this).val();
			certificateRollNumber.css({'left': pos + 'pt'});
		});
		$(document).on('keyup', '#ctf-pos-y-roll-number', function() {
			var pos = $(this).val();
			certificateRollNumber.css({'top': pos + 'pt'});
		});

		// Print.
		function wlsmPrint(targetId, title, styleSheets, css = '') {
			var target = $(targetId).html();

			var frame = $('<iframe />');
			frame[0].name = 'frame';
			frame.css({ 'position': 'absolute', 'top': '-1000000px' });

			var that = frame.appendTo('body');
			var frameDoc = frame[0].contentWindow ? frame[0].contentWindow : frame[0].contentDocument.document ? frame[0].contentDocument.document : frame[0].contentDocument;
			frameDoc.document.open();

			// Create a new HTML document.
			frameDoc.document.write('<html><head>' + title);
			frameDoc.document.write('</head><body>');

			// Append the external CSS file.
			styleSheets.forEach(function(styleSheet, index) {
				$(that).contents().find('head').append('<link href="' + styleSheet + '" rel="stylesheet" type="text/css" referrerpolicy="origin" />');
			});

			if(css) {
				frameDoc.document.write('<style>' + css + '</style>');
			}

			// Append the target.
			frameDoc.document.write(target);
			frameDoc.document.write('</body></html>');
			frameDoc.document.close();

			setTimeout(function () {
				window.frames["frame"].focus();
				window.frames["frame"].print();
				frame.remove();
			}, 1000);
		}

		// Print ID card.
		$(document).on('click', '#wlsm-print-id-card-btn', function() {
			var targetId = '#wlsm-print-id-card';
			var title = $(this).data('title');
			if(title) {
				title = '<title>' + title  + '</title>';
			}
			var styleSheets = $(this).data('styles');

			wlsmPrint(targetId, title, styleSheets);
		});

		$(document).on('click', '#wlsm-print-student-id-btn', function () {
			var targetId = '#wlsm-student-id';
			var title = $(this).data('title');
			if (title) {
				title = '<title>' + title + '</title>';
			}
			var styleSheets = $(this).data('styles');

			wlsmPrint(targetId, title, styleSheets);
		});

		// Print student detail .
		$(document).on('click', '#wlsm-print-student-detail-btn', function () {
			var targetId = '#wlsm-student-detail';
			var title = $(this).data('title');
			if (title) {
				title = '<title>' + title + '</title>';
			}
			var styleSheets = $(this).data('styles');

			wlsmPrint(targetId, title, styleSheets);
		});

		// Print ID cards.
		$(document).on('click', '#wlsm-print-id-cards-btn', function() {
			var targetId = '#wlsm-print-id-cards';
			var title = $(this).data('title');
			if(title) {
				title = '<title>' + title  + '</title>';
			}
			var styleSheets = $(this).data('styles');

			wlsmPrint(targetId, title, styleSheets);
		});

		// Print Staff ID cards.
		$(document).on('click', '#wlsm-print-staff-id-cards-btn', function() {
			var targetId = '#wlsm-print-staff-id-cards';
			var title = $(this).data('title');
			if(title) {
				title = '<title>' + title  + '</title>';
			}
			var styleSheets = $(this).data('styles');

			wlsmPrint(targetId, title, styleSheets);
		});

		// Print fee structure.
		$(document).on('click', '#wlsm-print-fee-structure-btn', function() {
			var targetId = '#wlsm-print-fee-structure';
			var title = $(this).data('title');
			if(title) {
				title = '<title>' + title  + '</title>';
			}
			var styleSheets = $(this).data('styles');

			wlsmPrint(targetId, title, styleSheets);
		});

		// Print attendance sheet.
		$(document).on('click', '#wlsm-print-attendance-sheet-btn', function() {
			var targetId = '#wlsm-print-attendance-sheet';
			var title = $(this).data('title');
			if(title) {
				title = '<title>' + title  + '</title>';
			}
			var styleSheets = $(this).data('styles');

			wlsmPrint(targetId, title, styleSheets);
		});

		// Print staff attendance sheet.
		$(document).on('click', '#wlsm-print-staff-attendance-sheet-btn', function() {
			var targetId = '#wlsm-print-staff-attendance-sheet';
			var title = $(this).data('title');
			if(title) {
				title = '<title>' + title  + '</title>';
			}
			var styleSheets = $(this).data('styles');

			wlsmPrint(targetId, title, styleSheets);
		});

		// Print invoice.
		$(document).on('click', '#wlsm-print-invoice-btn', function() {
			var targetId = '#wlsm-print-invoice';
			var title = $(this).data('title');
			if(title) {
				title = '<title>' + title  + '</title>';
			}
			var styleSheets = $(this).data('styles');

			wlsmPrint(targetId, title, styleSheets);
		});

		// Print income.
		$(document).on('click', '#wlsm-print-income-btn', function() {
			var targetId = '#wlsm-print-income';
			var title = $(this).data('title');
			if(title) {
				title = '<title>' + title  + '</title>';
			}
			var styleSheets = $(this).data('styles');

			wlsmPrint(targetId, title, styleSheets);
		});

		// Print expense.
		$(document).on('click', '#wlsm-print-expense-btn', function() {
			var targetId = '#wlsm-print-expense';
			var title = $(this).data('title');
			if(title) {
				title = '<title>' + title  + '</title>';
			}
			var styleSheets = $(this).data('styles');

			wlsmPrint(targetId, title, styleSheets);
		});

		// Print payment.
		$(document).on('click', '#wlsm-print-invoice-payment-btn', function() {
			var targetId = '#wlsm-print-invoice-payment';
			var title = $(this).data('title');
			if(title) {
				title = '<title>' + title  + '</title>';
			}
			var styleSheets = $(this).data('styles');

			wlsmPrint(targetId, title, styleSheets);
		});

		// Print exam time table.
		$(document).on('click', '#wlsm-print-exam-time-table-btn', function() {
			var targetId = '#wlsm-print-exam-time-table';
			var title = $(this).data('title');
			if(title) {
				title = '<title>' + title  + '</title>';
			}
			var styleSheets = $(this).data('styles');

			wlsmPrint(targetId, title, styleSheets);
		});

		// Print exam admit card.
		$(document).on('click', '#wlsm-print-exam-admit-card-btn', function() {
			var targetId = '#wlsm-print-exam-admit-card';
			var title = $(this).data('title');
			if(title) {
				title = '<title>' + title  + '</title>';
			}
			var styleSheets = $(this).data('styles');

			wlsmPrint(targetId, title, styleSheets);
		});

		// Print exam results.
		$(document).on('click', '#wlsm-print-exam-results-btn', function() {
			var targetId = '#wlsm-print-exam-results';
			var title = $(this).data('title');
			if(title) {
				title = '<title>' + title  + '</title>';
			}
			var styleSheets = $(this).data('styles');

			wlsmPrint(targetId, title, styleSheets);
		});

		// Print certficate.
		$(document).on('click', '#wlsm-print-certificate-btn', function() {
			var targetId = '#wlsm-print-certificate';
			var title = $(this).data('title');
			if(title) {
				title = '<title>' + title  + '</title>';
			}
			var styleSheets = $(this).data('styles');
			var css = $(this).data('css');

			wlsmPrint(targetId, title, styleSheets, css);
		});

		// Print class timetable.
		$(document).on('click', '#wlsm-print-class-timetable-btn', function() {
			var targetId = '#wlsm-print-class-timetable';
			var title = $(this).data('title');
			if(title) {
				title = '<title>' + title  + '</title>';
			}
			var styleSheets = $(this).data('styles');

			wlsmPrint(targetId, title, styleSheets);
		});

		// Print library card.
		$(document).on('click', '#wlsm-print-library-card-btn', function() {
			var targetId = '#wlsm-print-library-card';
			var title = $(this).data('title');
			if(title) {
				title = '<title>' + title  + '</title>';
			}
			var styleSheets = $(this).data('styles');

			wlsmPrint(targetId, title, styleSheets);
		});

		// Print results assessment.
		$(document).on('click', '#wlsm-print-result-assessment-btn', function() {
			var targetId = '#wlsm-print-results-assessment';
			var title = $(this).data('title');
			if(title) {
				title = '<title>' + title  + '</title>';
			}
			var styleSheets = $(this).data('styles');

			wlsmPrint(targetId, title, styleSheets);
		});

		// Print results subject-wise.
		$(document).on('click', '#wlsm-print-result-subject-wise-btn', function() {
			var targetId = '#wlsm-print-results-subject-wise';
			var title = $(this).data('title');
			if(title) {
				title = '<title>' + title  + '</title>';
			}
			var styleSheets = $(this).data('styles');

			wlsmPrint(targetId, title, styleSheets);
		});

		// Staff: Unassign Classes Form
		var unassignClassFormId = '#wlsm-unassign-class-form';
		var unassignClassForm = $(unassignClassFormId);
		var unassignClassBtn = $('#wlsm-unassign-class-btn');

		if (unassignClassForm.length) {
			unassignClassForm.ajaxForm({
				beforeSubmit: function(arr, $form, options) {
					var selectedClasses = $('#wlsm_classes').val();
					var confirmCheckbox = $('#wlsm_confirm_unassign').is(':checked');

					if (!selectedClasses || selectedClasses.length === 0) {
						toastr.error(select_classes_error);
						return false;
					}

					if (!confirmCheckbox) {
						toastr.error(confirm_checkbox_error);
						return false;
					}

					if (!confirm(confirm_unassign_message)) {
						return false;
					}

					return wlsmBeforeSubmit(unassignClassBtn);
				},
				success: function(response) {
					if (response.success) {
						wlsmShowSuccessAlert(response.data.message, unassignClassFormId);
						toastr.success(response.data.message);
						setTimeout(function() {
							location.reload();
						}, 1500);
					} else {
						wlsmDisplayFormErrors(response, unassignClassFormId);
					}
				},
				error: function(response) {
					wlsmDisplayFormError(response, unassignClassFormId, unassignClassBtn);
				},
				complete: function(event, xhr, settings) {
					wlsmComplete(unassignClassBtn);
				}
			});
		}

		// ===================== Inventory Module =====================
		function wlsmInvBindAjaxForm(formId, btnId) {
			var form = $(formId);
			var btn = $(btnId);
			if (!form.length) { return; }
			form.ajaxForm({
				beforeSubmit: function() { return wlsmBeforeSubmit(btn); },
				success: function(response) {
					if (response.success) {
						wlsmShowSuccessAlert(response.data.message, formId);
						toastr.success(response.data.message);
						if (response.data.hasOwnProperty('reset') && response.data.reset) {
							form[0].reset();
							form.find('.selectpicker').selectpicker('refresh');
						} else if (response.data.hasOwnProperty('reload') && response.data.reload) {
							window.location.reload();
						}
					} else {
						wlsmDisplayFormErrors(response, formId);
					}
				},
				error: function(response) { wlsmDisplayFormError(response, formId, btn); },
				complete: function() { wlsmComplete(btn); }
			});
		}

		function wlsmInvCloneLine(tableSelector) {
			var tbody = $(tableSelector).find('tbody');
			var row = tbody.find('tr:first').clone();
			row.find('input').each(function() {
				if ($(this).attr('type') === 'number') {
					var n = $(this).attr('name') || '';
					$(this).val(n.indexOf('qty') === 0 ? 1 : 0);
				} else {
					$(this).val('');
				}
			});
			tbody.append(row);
		}

		$(document).on('click', '.wlsm-remove-line', function() {
			var tbody = $(this).closest('tbody');
			if (tbody.find('tr').length > 1) {
				$(this).closest('tr').remove();
			}
		});

		$(document).on('click', '#wlsm-add-po-line', function() { wlsmInvCloneLine('#wlsm-po-lines'); });
		$(document).on('click', '#wlsm-add-issue-line', function() { wlsmInvCloneLine('#wlsm-issue-lines'); });
		$(document).on('click', '#wlsm-add-sale-line', function() { wlsmInvCloneLine('#wlsm-sale-lines'); });
		$(document).on('click', '#wlsm-add-adj-line', function() { wlsmInvCloneLine('#wlsm-adj-lines'); });
		$(document).on('click', '.wlsm-add-line', function() {
			var target = $(this).data('target');
			if (target) { wlsmInvCloneLine(target); }
		});

		$(document).on('change', '#wlsm_issue_to_type', function() {
			if ($(this).val() === 'student') {
				$('.wlsm-issue-staff').addClass('d-none');
				$('.wlsm-issue-student').removeClass('d-none');
			} else {
				$('.wlsm-issue-student').addClass('d-none');
				$('.wlsm-issue-staff').removeClass('d-none');
			}
		});

		$(document).on('change', '#wlsm_assignee_type', function() {
			if ($(this).val() === 'location') {
				$('.wlsm-assign-staff').addClass('d-none');
				$('.wlsm-assign-location').removeClass('d-none');
			} else {
				$('.wlsm-assign-location').addClass('d-none');
				$('.wlsm-assign-staff').removeClass('d-none');
			}
		});

		$(document).on('change', '.wlsm-sale-item', function() {
			var price = $(this).find('option:selected').data('price') || 0;
			$(this).closest('tr').find('input[name="unit_price[]"]').val(price);
		});

		['#wlsm_po_order_date','#wlsm_po_expected_date','#wlsm_transfer_date','#wlsm_adj_date','#wlsm_sale_date','#wlsm_maint_date','#wlsm_maint_next','#wlsm_gr_date'].forEach(function(sel) {
			if ($(sel).length) {
				$(sel).Zebra_DatePicker({ format: wlsmdateformat, readonly_element: false, show_clear_date: true, disable_time_picker: true });
			}
		});

		var invCategoriesTable = $('#wlsm-inv-categories-table');
		wlsmInitializeTable(invCategoriesTable, { action: 'wlsm-fetch-inv-categories' });
		wlsmInvBindAjaxForm('#wlsm-save-inv-category-form', '#wlsm-save-inv-category-btn');
		$(document).on('click', '.wlsm-delete-inv-category', function(event) {
			var id = $(this).data('category');
			var nonce = $(this).data('nonce');
			var data = 'category_id=' + id + '&delete-inv-category-' + id + '=' + nonce + '&action=wlsm-delete-inv-category';
			wlsmAction(event, this, data, function() { invCategoriesTable.DataTable().ajax.reload(null, false); });
		});

		var invSuppliersTable = $('#wlsm-inv-suppliers-table');
		wlsmInitializeTable(invSuppliersTable, { action: 'wlsm-fetch-inv-suppliers' });
		wlsmInvBindAjaxForm('#wlsm-save-inv-supplier-form', '#wlsm-save-inv-supplier-btn');
		$(document).on('click', '.wlsm-delete-inv-supplier', function(event) {
			var id = $(this).data('supplier');
			var nonce = $(this).data('nonce');
			var data = 'supplier_id=' + id + '&delete-inv-supplier-' + id + '=' + nonce + '&action=wlsm-delete-inv-supplier';
			wlsmAction(event, this, data, function() { invSuppliersTable.DataTable().ajax.reload(null, false); });
		});

		var invStoresTable = $('#wlsm-inv-stores-table');
		wlsmInitializeTable(invStoresTable, { action: 'wlsm-fetch-inv-stores' });
		wlsmInvBindAjaxForm('#wlsm-save-inv-store-form', '#wlsm-save-inv-store-btn');
		$(document).on('click', '.wlsm-delete-inv-store', function(event) {
			var id = $(this).data('store');
			var nonce = $(this).data('nonce');
			var data = 'store_id=' + id + '&delete-inv-store-' + id + '=' + nonce + '&action=wlsm-delete-inv-store';
			wlsmAction(event, this, data, function() { invStoresTable.DataTable().ajax.reload(null, false); });
		});

		var invItemsTable = $('#wlsm-inv-items-table');
		wlsmInitializeTable(invItemsTable, { action: 'wlsm-fetch-inv-items' });
		wlsmInvBindAjaxForm('#wlsm-save-inv-item-form', '#wlsm-save-inv-item-btn');
		$(document).on('click', '.wlsm-delete-inv-item', function(event) {
			var id = $(this).data('item');
			var nonce = $(this).data('nonce');
			var data = 'item_id=' + id + '&delete-inv-item-' + id + '=' + nonce + '&action=wlsm-delete-inv-item';
			wlsmAction(event, this, data, function() { invItemsTable.DataTable().ajax.reload(null, false); });
		});

		var invAssetsTable = $('#wlsm-inv-assets-table');
		wlsmInitializeTable(invAssetsTable, { action: 'wlsm-fetch-inv-assets' });
		wlsmInvBindAjaxForm('#wlsm-save-inv-asset-form', '#wlsm-save-inv-asset-btn');
		$(document).on('click', '.wlsm-delete-inv-asset', function(event) {
			var id = $(this).data('asset');
			var nonce = $(this).data('nonce');
			var data = 'asset_id=' + id + '&delete-inv-asset-' + id + '=' + nonce + '&action=wlsm-delete-inv-asset';
			wlsmAction(event, this, data, function() { invAssetsTable.DataTable().ajax.reload(null, false); });
		});
		$(document).on('click', '.wlsm-dispose-inv-asset', function(event) {
			var id = $(this).data('asset');
			var nonce = $(this).data('nonce');
			var data = 'asset_id=' + id + '&dispose-asset-' + id + '=' + nonce + '&action=wlsm-dispose-inv-asset';
			wlsmAction(event, this, data, function() { invAssetsTable.DataTable().ajax.reload(null, false); });
		});

		var invPoTable = $('#wlsm-inv-po-table');
		wlsmInitializeTable(invPoTable, { action: 'wlsm-fetch-inv-po' });
		wlsmInvBindAjaxForm('#wlsm-save-inv-po-form', '#wlsm-save-inv-po-btn');
		$(document).on('click', '.wlsm-approve-po', function(event) {
			event.preventDefault();
			var id = $(this).data('po');
			var nonce = $(this).data('nonce');
			var data = 'po_id=' + id + '&approve-po-' + id + '=' + nonce + '&action=wlsm-approve-inv-po';
			wlsmAction(event, this, data, function() { invPoTable.DataTable().ajax.reload(null, false); });
		});
		$(document).on('click', '.wlsm-cancel-po', function(event) {
			var id = $(this).data('po');
			var nonce = $(this).data('nonce');
			var data = 'po_id=' + id + '&cancel-po-' + id + '=' + nonce + '&action=wlsm-cancel-inv-po';
			wlsmAction(event, this, data, function() { invPoTable.DataTable().ajax.reload(null, false); });
		});

		var invGrTable = $('#wlsm-inv-gr-table');
		wlsmInitializeTable(invGrTable, { action: 'wlsm-fetch-inv-gr' });
		wlsmInvBindAjaxForm('#wlsm-save-inv-gr-form', '#wlsm-save-inv-gr-btn');

		var invTransfersTable = $('#wlsm-inv-transfers-table');
		wlsmInitializeTable(invTransfersTable, { action: 'wlsm-fetch-inv-transfers' });
		wlsmInvBindAjaxForm('#wlsm-save-inv-transfer-form', '#wlsm-save-inv-transfer-btn');

		var invAdjTable = $('#wlsm-inv-adjustments-table');
		wlsmInitializeTable(invAdjTable, { action: 'wlsm-fetch-inv-adjustments' });
		wlsmInvBindAjaxForm('#wlsm-save-inv-adjustment-form', '#wlsm-save-inv-adjustment-btn');

		var invIssuesTable = $('#wlsm-inv-issues-table');
		wlsmInitializeTable(invIssuesTable, { action: 'wlsm-fetch-inv-issues' });
		wlsmInvBindAjaxForm('#wlsm-save-inv-issue-form', '#wlsm-save-inv-issue-btn');
		wlsmInvBindAjaxForm('#wlsm-return-inv-issue-form', '#wlsm-return-inv-issue-btn');

		var invSalesTable = $('#wlsm-inv-sales-table');
		wlsmInitializeTable(invSalesTable, { action: 'wlsm-fetch-inv-sales' });
		wlsmInvBindAjaxForm('#wlsm-save-inv-sale-form', '#wlsm-save-inv-sale-btn');

		var invAssignmentsTable = $('#wlsm-inv-assignments-table');
		wlsmInitializeTable(invAssignmentsTable, { action: 'wlsm-fetch-inv-assignments' });
		wlsmInvBindAjaxForm('#wlsm-save-inv-assignment-form', '#wlsm-save-inv-assignment-btn');
		$(document).on('click', '.wlsm-return-asset', function(event) {
			event.preventDefault();
			var id = $(this).data('assignment');
			var nonce = $(this).data('nonce');
			var data = 'assignment_id=' + id + '&return-asset-' + id + '=' + nonce + '&action=wlsm-return-inv-assignment';
			wlsmAction(event, this, data, function() { invAssignmentsTable.DataTable().ajax.reload(null, false); });
		});

		var invMaintTable = $('#wlsm-inv-maintenance-table');
		wlsmInitializeTable(invMaintTable, { action: 'wlsm-fetch-inv-maintenance' });
		wlsmInvBindAjaxForm('#wlsm-save-inv-maintenance-form', '#wlsm-save-inv-maintenance-btn');
		$(document).on('click', '.wlsm-delete-inv-maintenance', function(event) {
			var id = $(this).data('maintenance');
			var nonce = $(this).data('nonce');
			var data = 'maintenance_id=' + id + '&delete-inv-maintenance-' + id + '=' + nonce + '&action=wlsm-delete-inv-maintenance';
			wlsmAction(event, this, data, function() { invMaintTable.DataTable().ajax.reload(null, false); });
		});

		wlsmInitializeTable($('#wlsm-inv-report-stock-table'), { action: 'wlsm-fetch-inv-report-stock' });
		wlsmInitializeTable($('#wlsm-inv-report-low-table'), { action: 'wlsm-fetch-inv-report-low-stock' });
		wlsmInitializeTable($('#wlsm-inv-report-movements-table'), { action: 'wlsm-fetch-inv-report-movements' });

		wlsmInvBindAjaxForm('#wlsm-save-school-inventory-settings-form', '#wlsm-save-school-inventory-settings-btn');
		wlsmInvBindAjaxForm('#wlsm-seed-inventory-data-form', '#wlsm-seed-inventory-data-btn');

	});
	// Concession Types - Show/hide percentage or fixed amount fields based on concession type selection
	$(document).on('change', '#wlsm_concession_type', function() {
		var selectedType = $(this).val();
		if (selectedType === 'percentage') {
			$('#percentage_field').show();
			$('#fixed_amount_field').hide();
			$('#wlsm_fixed_amount').val('');
		} else if (selectedType === 'fixed_amount') {
			$('#fixed_amount_field').show();
			$('#percentage_field').hide();
			$('#wlsm_percentage_value').val('');
		}
	});

	// Initialize concession type fields on page load
	$(document).ready(function() {
		if ($('#wlsm_concession_type').length) {
			$('#wlsm_concession_type').trigger('change');
		}

	// Load concessions for edit mode if class is already selected
	if ($('#wlsm_class').length && $('#wlsm_concession').length) {
		var classId = $('#wlsm_class').val();
		var selectedConcession = $('#wlsm_concession').data('selected-concession');
		if (classId) {
			// Load concessions directly instead of triggering change event
			// This now works even if no concession is currently assigned
			loadConcessionsByClass(classId, selectedConcession || '');
		}
	}

		// Initialize concession workflow fields visibility
		if ($('#wlsm_concession_status').length) {
			$('#wlsm_concession_status').trigger('change');
		}

		// Auto-fill concession dates with session dates for new students
		if ($('#wlsm_concession_valid_from').length && $('#wlsm_concession_valid_until').length) {
			// Check if dates are empty (new student) and session data is available
			if (!$('#wlsm_concession_valid_from').val() && !$('#wlsm_concession_valid_until').val()) {
				// Get session dates from hidden fields or data attributes if available
				var sessionStartDate = $('input[name="session_start_date"]').val() || '';
				var sessionEndDate = $('input[name="session_end_date"]').val() || '';

				if (sessionStartDate) {
					$('#wlsm_concession_valid_from').val(sessionStartDate);
				}
				if (sessionEndDate) {
					$('#wlsm_concession_valid_until').val(sessionEndDate);
				}
			}
		}
	});

	// Handle concession type selection to auto-fill amount
	$(document).on('change', '#wlsm_concession', function() {
		var selectedOption = $(this).find('option:selected');
		var amount = selectedOption.data('amount') || '';

		// Auto-fill the concession amount
		if (amount) {
			$('#wlsm_concession_amount').val(amount);
		}
	});

	// Handle concession status change to show/hide workflow fields
	$(document).on('change', '#wlsm_concession_status', function() {
		var status = $(this).val();

		// Hide all workflow fields first
		$('#wlsm_approval_date_field').hide();
		$('#wlsm_approved_by_field').hide();
		$('#wlsm_rejection_reason_field').hide();

		// Show fields based on status
		if (status === 'approved') {
			$('#wlsm_approval_date_field').show();
			$('#wlsm_approved_by_field').show();

			// Auto-fill approval date and approved by if not already set
			if (!$('#wlsm_concession_approval_date').val()) {
				var today = new Date();
				var dateString = today.getFullYear() + '-' +
					String(today.getMonth() + 1).padStart(2, '0') + '-' +
					String(today.getDate()).padStart(2, '0');
				$('#wlsm_concession_approval_date').val(dateString);
			}
			if (!$('#wlsm_concession_approved_by').val()) {
				// Get current user info from WordPress
				var currentUserId = $('#wlsm_concession_approved_by').data('current-user-id') || '';
				var currentUserName = $('#wlsm_concession_approved_by').data('current-user-name') || 'Current User';

				$('#wlsm_concession_approved_by').val(currentUserId);
				$('#wlsm_concession_approved_by_display').val(currentUserName);
			}
		} else if (status === 'rejected') {
			$('#wlsm_rejection_reason_field').show();
		}
	});

	// Load fee types when class is selected for concession types
	$(document).on('change', '#wlsm_class_concession_types', function() {
		var classId = $(this).val();
		var nonce = $(this).data('nonce');
		var feeTypesSelect = $('#wlsm_fee_types');
		var selectedFeeTypes = feeTypesSelect.data('selected-fee-types') || [];

		if (classId && nonce) {
			// Show loading state
			feeTypesSelect.html('<option value="" disabled>Loading fee types...</option>');
			feeTypesSelect.selectpicker('refresh');

			$.ajax({
				url: ajaxurl,
				type: 'POST',
				data: {
					action: 'wlsm-get-class-fee-types',
					class_id: classId,
					'get-class-fee-types': nonce
				},
				success: function(response) {
					if (response.success) {
						var options = '';
						if (response.data.fee_types.length > 0) {
							$.each(response.data.fee_types, function(index, feeType) {
								var selected = selectedFeeTypes.includes(parseInt(feeType.value)) || selectedFeeTypes.includes(feeType.value.toString()) ? 'selected' : '';
								options += '<option value="' + feeType.value + '" ' + selected + '>' + feeType.text + '</option>';
							});
						} else {
							options = '<option value="" disabled>No fee types available for this class</option>';
						}

						feeTypesSelect.html(options);
						feeTypesSelect.selectpicker('refresh');

						// Clear the selected fee types data after first use
						feeTypesSelect.removeData('selected-fee-types');
					} else {
						feeTypesSelect.html('<option value="" disabled>Error loading fee types</option>');
						feeTypesSelect.selectpicker('refresh');
						toastr.error(response.data);
					}
				},
				error: function() {
					feeTypesSelect.html('<option value="" disabled>Error loading fee types</option>');
					feeTypesSelect.selectpicker('refresh');
					toastr.error('Failed to load fee types');
				}
			});
		} else {
			// Clear fee types if no class selected
			feeTypesSelect.html('<option value="" disabled>Please select a class first</option>');
			feeTypesSelect.selectpicker('refresh');
		}
	});

	// Function to load concessions by class (reusable)
	function loadConcessionsByClass(classId, selectedConcession) {
		var concessionsSelect = $('#wlsm_concession');
		var nonce = concessionsSelect.data('nonce');

		if (!classId || !concessionsSelect.length) {
			return;
		}

		// Show loading state
		concessionsSelect.html('<option value="" disabled>Loading concessions...</option>');
		concessionsSelect.selectpicker('refresh');

		// Get fresh nonce if needed
		if (!nonce) {
			$.ajax({
				url: ajaxurl,
				type: 'POST',
				data: {
					action: 'wlsm-get-fresh-nonce',
					nonce_action: 'get-class-concessions'
				},
				success: function(response) {
					if (response.success) {
						nonce = response.data.nonce;
						concessionsSelect.data('nonce', nonce);
						loadConcessionsWithNonce(classId, selectedConcession, nonce);
					} else {
						concessionsSelect.html('<option value="" disabled>Error getting nonce</option>');
						concessionsSelect.selectpicker('refresh');
					}
				},
				error: function() {
					concessionsSelect.html('<option value="" disabled>Error getting nonce</option>');
					concessionsSelect.selectpicker('refresh');
				}
			});
		} else {
			loadConcessionsWithNonce(classId, selectedConcession, nonce);
		}
	}

	// Helper function to load concessions with nonce
	function loadConcessionsWithNonce(classId, selectedConcession, nonce) {
		var concessionsSelect = $('#wlsm_concession');

		$.ajax({
			url: ajaxurl,
			type: 'POST',
			data: {
				action: 'wlsm-get-class-concessions',
				class_id: classId,
				nonce: nonce
			},
			success: function(response) {
				if (response.success) {
					var options = '<option value="">Select Concession (Optional)</option>';
					if (response.data.concessions.length > 0) {
						$.each(response.data.concessions, function(index, concession) {
							var selected = (concession.ID == selectedConcession) ? ' selected' : '';
							options += '<option value="' + concession.ID + '"' + selected + ' data-amount="' + concession.fixed_amount + '">' + concession.label + '</option>';
						});
					} else {
						options = '<option value="" disabled>No concessions available for this class</option>';
					}

					concessionsSelect.html(options);
					concessionsSelect.selectpicker('refresh');
				} else {
					concessionsSelect.html('<option value="" disabled>Error loading concessions</option>');
					concessionsSelect.selectpicker('refresh');
					if (response.data) {
						toastr.error(response.data);
					}
				}
			},
			error: function(xhr, status, error) {
				concessionsSelect.html('<option value="" disabled>Error loading concessions</option>');
				concessionsSelect.selectpicker('refresh');
				toastr.error('Failed to load concessions');
			}
		});
	}

	 function toggleCheckFields(){
		var method = $('#wlsm_payment_method').val();
		var show = (method === 'check');
		$('#wlsm_group_bank_name, #wlsm_group_cheque_number, #wlsm_group_cheque_date').toggle(show);
	}
	$(document).on('change', '#wlsm_payment_method', toggleCheckFields);
	$(document).on('changed.bs.select', '#wlsm_payment_method', toggleCheckFields);
	$(document).ready(toggleCheckFields);

	// Gender Management Functions
	function initGenderManagement() {
		// Add New Gender Option
		$(document).on('click', '#wlsm_add_gender_option', function(e) {
			e.preventDefault();

			var key = $('#wlsm_new_gender_key').val().trim();
			var label = $('#wlsm_new_gender_label').val().trim();

			// Validation
			if (!key || !label) {
				toastr.error('Please fill in both key and label fields.');
				return;
			}

			// Check if key already exists
			var existingKeys = [];
			$('.wlsm-gender-option-item').each(function() {
				existingKeys.push($(this).data('key'));
			});

			if (existingKeys.indexOf(key) !== -1) {
				toastr.error('Gender key already exists. Please use a different key.');
				return;
			}

			// Validate key format (lowercase letters and underscores only)
			if (!/^[a-z_]+$/.test(key)) {
				toastr.error('Key can only contain lowercase letters and underscores.');
				return;
			}

			// Add the new gender option to the list
			var newGenderHtml = '<div class="wlsm-gender-option-item d-flex align-items-center justify-content-between border rounded p-2 mb-2" data-key="' + key + '">' +
				'<div class="d-flex align-items-center">' +
					'<i class="fas fa-grip-vertical text-muted mr-2 wlsm-drag-handle" style="cursor: move;"></i>' +
					'<span class="wlsm-gender-key badge badge-secondary mr-2">' + key + '</span>' +
					'<span class="wlsm-gender-label">' + label + '</span>' +
				'</div>' +
				'<div>' +
					'<button type="button" class="btn btn-sm btn-outline-primary wlsm-edit-gender" title="Edit">' +
						'<i class="fas fa-edit"></i>' +
					'</button>' +
					'<button type="button" class="btn btn-sm btn-outline-danger wlsm-delete-gender ml-1" title="Delete">' +
						'<i class="fas fa-trash"></i>' +
					'</button>' +
				'</div>' +
			'</div>';

			$('#wlsm-gender-options-list').append(newGenderHtml);

			// Clear form fields
			$('#wlsm_new_gender_key').val('');
			$('#wlsm_new_gender_label').val('');

			// Update hidden field and preview
			updateGenderData();
			updateGenderPreview();

			toastr.success('Gender option added successfully!');
		});

		// Edit Gender Option
		$(document).on('click', '.wlsm-edit-gender', function(e) {
			e.preventDefault();

			var container = $(this).closest('.wlsm-gender-option-item');
			var key = container.data('key');
			var currentLabel = container.find('.wlsm-gender-label').text();

			var newLabel = prompt('Enter new gender label:', currentLabel);
			if (newLabel === null || newLabel.trim() === '') {
				return;
			}

			// Update the label
			container.find('.wlsm-gender-label').text(newLabel.trim());

			// Update hidden field and preview
			updateGenderData();
			updateGenderPreview();

			toastr.success('Gender option updated successfully!');
		});

		// Delete Gender Option
		$(document).on('click', '.wlsm-delete-gender', function(e) {
			e.preventDefault();

			var container = $(this).closest('.wlsm-gender-option-item');
			var key = container.data('key');

			// Prevent deletion of required gender options
			if (key === 'male' || key === 'female') {
				toastr.error('Male and Female options cannot be deleted as they are required.');
				return;
			}

			if (confirm('Are you sure you want to delete this gender option?')) {
				container.remove();

				// Update hidden field and preview
				updateGenderData();
				updateGenderPreview();

				toastr.success('Gender option deleted successfully!');
			}
		});

		// Make gender options sortable
		if (typeof $.fn.sortable !== 'undefined') {
			$('#wlsm-gender-options-list').sortable({
				handle: '.wlsm-drag-handle',
				update: function(event, ui) {
					updateGenderData();
					updateGenderPreview();
					toastr.info('Gender options reordered.');
				}
			});
		}
	}

	// Update the hidden gender_list field with current data
	function updateGenderData() {
		var genderData = {};

		$('.wlsm-gender-option-item').each(function() {
			var key = $(this).data('key');
			var label = $(this).find('.wlsm-gender-label').text().trim();
			genderData[key] = label;
		});

		$('#wlsm_gender_list_data').val(JSON.stringify(genderData));
	}

	// Update the preview section
	function updateGenderPreview() {
		var previewHtml = '<strong>Gender:</strong><br>';

		$('.wlsm-gender-option-item').each(function() {
			var key = $(this).data('key');
			var label = $(this).find('.wlsm-gender-label').text().trim();
			previewHtml += '<label class="mr-3"><input type="radio" name="preview_gender" value="' + key + '" disabled> ' + label + '</label>';
		});

		$('#wlsm-gender-preview').html(previewHtml);
	}

	// Initialize gender management if element exists
	if ($('#wlsm-gender-options-list').length > 0) {
		initGenderManagement();
	}

	// Bulk Concession Assignment - Toggle search methods (matching students page pattern exactly)
	var bulkSearchKeywordStudents = $('.wlsm-bulk-search-keyword-students');
	var bulkSearchClassStudents = $('.wlsm-bulk-search-class-students');
	
	// Use more specific selector to only target bulk concession form, and use higher priority
	// Also stop event propagation to prevent students page handler from interfering
	$(document).on('change', '#wlsm-bulk-concession-form input[name="search_students_by"], #wlsm_bulk_search_by_keyword, #wlsm_bulk_search_by_class', function(event) {
		// Only process if we're on the bulk concession page
		if ($('#wlsm-bulk-concession-form').length === 0) {
			return;
		}
		
		// Stop event from bubbling to students page handler
		event.stopImmediatePropagation();
		
		var searchBy = this.value;
		
		// First, remove all visibility classes and hide both sections
		bulkSearchKeywordStudents.removeClass('wlsm-bulk-keyword-visible').addClass('wlsm-bulk-keyword-hidden');
		bulkSearchClassStudents.removeClass('wlsm-bulk-class-visible').addClass('wlsm-bulk-class-hidden');
		$('.wlsm-bulk-search-keyword-students, .wlsm-bulk-search-class-students').hide().css({
			'display': 'none',
			'visibility': 'hidden'
		});
		
		if ('search_by_class' === searchBy) {
			// Use setTimeout to ensure this runs after any other handlers
			setTimeout(function() {
				bulkSearchClassStudents.removeClass('wlsm-bulk-class-hidden').addClass('wlsm-bulk-class-visible');
				bulkSearchClassStudents.removeAttr('style');
				bulkSearchClassStudents.css({
					'display': 'block',
					'visibility': 'visible',
					'opacity': '1'
				});
				bulkSearchClassStudents.show();
			}, 100);
		} else {
			// Use setTimeout to ensure this runs after any other handlers
			setTimeout(function() {
				bulkSearchKeywordStudents.removeClass('wlsm-bulk-keyword-hidden').addClass('wlsm-bulk-keyword-visible');
				bulkSearchKeywordStudents.removeAttr('style');
				bulkSearchKeywordStudents.css({
					'display': 'block',
					'visibility': 'visible',
					'opacity': '1'
				});
				bulkSearchKeywordStudents.show();
			}, 100);
		}
	});
	
	// Initialize on page load (matching students page pattern)
	$(document).ready(function() {
		setTimeout(function() {
			var checkedRadio = $('input[name="search_students_by"]:checked');
			
			if (checkedRadio.length > 0) {
				checkedRadio.trigger('change');
			} else {
				// Default to keyword if nothing is checked
				bulkSearchClassStudents.hide();
				bulkSearchKeywordStudents.removeAttr('style').fadeIn();
			}
		}, 100);
	});

	// Load sections when class is selected in bulk concession
	$(document).on('change', '#wlsm_bulk_class', function() {
		var classId = $(this).val();
		var nonce = $(this).data('nonce');
		var sections = $('#wlsm_bulk_section');
		$('div.text-danger').remove();
		
		if (classId && nonce) {
			var data = 'action=wlsm-get-class-sections&nonce=' + nonce + '&class_id=' + classId;
			if (sections.data('all-sections')) {
				data += '&all_sections=1';
			}
			
			$.ajax({
				data: data,
				url: ajaxurl,
				type: 'POST',
				success: function(res) {
					var options = [];
					options.push('<option value="">All Sections</option>');
					
					if (res && res.length > 0) {
						res.forEach(function(item) {
							if (item.section != null) {
								if (typeof item.section.ID !== 'undefined') {
									var option = '<option value="' + item.section.ID + '">' + item.section.label + '</option>';
									options.push(option);
								}
							}
						});
					}
					
					sections.html(options.join(''));
					sections.selectpicker('refresh');
				},
				error: function() {
					sections.html('<option value="">All Sections</option>');
					sections.selectpicker('refresh');
				}
			});
		} else {
			sections.html('<option value="">All Sections</option>');
			sections.selectpicker('refresh');
		}
	});

	$(document).on('click', '#wlsm-bulk-search-students-btn', function(e) {
		e.preventDefault();
		var form = $('#wlsm-bulk-concession-form');
		var searchBy = $('input[name="search_students_by"]:checked').val();
		var data = {
			action: 'wlsm-bulk-search-students-concession',
			nonce: form.find('input[name="bulk-concession-assignment"]').val(),
			search_students_by: searchBy
		};

		if (searchBy === 'search_by_keyword') {
			data.search_field = $('#wlsm_bulk_search_field').val();
			data.search_keyword = $('#wlsm_bulk_search_keyword').val();
		} else {
			data.class_id = $('#wlsm_bulk_class').val();
			data.section_id = $('#wlsm_bulk_section').val();
		}

		$.ajax({
			url: ajaxurl,
			type: 'POST',
			data: data,
			beforeSend: function() {
				$('#wlsm-bulk-search-students-btn').prop('disabled', true);
			},
			success: function(response) {
				if (response.success) {
					displayBulkConcessionStudents(response.data);
					$('#wlsm-concession-selection-card').show();
					$('#wlsm-students-table-card').show();
				} else {
					toastr.error(response.data);
				}
			},
			error: function() {
				toastr.error('An error occurred while searching students.');
			},
			complete: function() {
				$('#wlsm-bulk-search-students-btn').prop('disabled', false);
			}
		});
	});

	function displayBulkConcessionStudents(students) {
		var tbody = $('#wlsm-bulk-concession-students-tbody');
		tbody.empty();

		if (students.length === 0) {
			tbody.append('<tr><td colspan="8" class="text-center">' + 'No students found.' + '</td></tr>');
			return;
		}

		students.forEach(function(student) {
			var row = '<tr>' +
				'<td><input type="checkbox" class="wlsm-student-checkbox" name="student_ids[]" value="' + student.ID + '"></td>' +
				'<td>' + student.name + '</td>' +
				'<td>' + (student.admission_number || '-') + '</td>' +
				'<td>' + (student.enrollment_number || '-') + '</td>' +
				'<td>' + student.class_label + '</td>' +
				'<td>' + student.section_label + '</td>' +
				'<td>' + (student.roll_number || '-') + '</td>' +
				'<td>' + (student.current_concession || '-') + '</td>' +
				'</tr>';
			tbody.append(row);
		});
	}

	$(document).on('click', '#wlsm-select-all-checkbox', function() {
		$('.wlsm-student-checkbox').prop('checked', $(this).prop('checked'));
	});

	$(document).on('click', '#wlsm-select-all-students', function(e) {
		e.preventDefault();
		$('.wlsm-student-checkbox').prop('checked', true);
		$('#wlsm-select-all-checkbox').prop('checked', true);
	});

	$(document).on('click', '#wlsm-deselect-all-students', function(e) {
		e.preventDefault();
		$('.wlsm-student-checkbox').prop('checked', false);
		$('#wlsm-select-all-checkbox').prop('checked', false);
	});

	$(document).on('submit', '#wlsm-bulk-concession-form', function(e) {
		e.preventDefault();
		var form = $(this);
		var studentIds = [];
		$('.wlsm-student-checkbox:checked').each(function() {
			studentIds.push($(this).val());
		});

		if (studentIds.length === 0) {
			toastr.error('Please select at least one student.');
			return;
		}

		var concessionTypeId = $('#wlsm_bulk_concession_type').val();
		if (!concessionTypeId) {
			toastr.error('Please select a concession type.');
			return;
		}

		var data = {
			action: 'wlsm-bulk-concession-assignment',
			'bulk-concession-assignment': form.find('input[name="bulk-concession-assignment"]').val(),
			concession_type_id: concessionTypeId,
			student_ids: studentIds,
			remarks: $('#wlsm_bulk_concession_remarks').val()
		};

		$.ajax({
			url: ajaxurl,
			type: 'POST',
			data: data,
			beforeSend: function() {
				$('#wlsm-bulk-assign-concession-btn').prop('disabled', true);
			},
			success: function(response) {
				if (response.success) {
					toastr.success(response.data.message);
					form[0].reset();
					$('#wlsm-bulk-concession-students-tbody').empty();
					$('#wlsm-concession-selection-card').hide();
					$('#wlsm-students-table-card').hide();
				} else {
					if (typeof response.data === 'object') {
						var errors = Object.values(response.data).join('<br>');
						toastr.error(errors);
					} else {
						toastr.error(response.data);
					}
				}
			},
			error: function() {
				toastr.error('An error occurred while assigning concessions.');
			},
			complete: function() {
				$('#wlsm-bulk-assign-concession-btn').prop('disabled', false);
			}
		});
	});

	// Fee discount per fee type
	$(document).on('change', '.fee-discount-checkbox', function() {
		var checkbox = $(this);
		var feeIndex = checkbox.data('fee-index');
		var percentInput = $('.fee-discount-percent[data-fee-index="' + feeIndex + '"]');
		var amountInput = $('.fee-discount-amount[data-fee-index="' + feeIndex + '"]');
		
		if (checkbox.is(':checked')) {
			percentInput.show();
			amountInput.show();
		} else {
			percentInput.hide().val('');
			amountInput.hide().val('');
		}
	});

	$(document).on('input', '.fee-discount-percent', function() {
		var percentInput = $(this);
		var amountInput = $('.fee-discount-amount[data-fee-index="' + percentInput.data('fee-index') + '"]');
		if (percentInput.val() > 0) {
			amountInput.val('');
		}
	});

	$(document).on('input', '.fee-discount-amount', function() {
		var amountInput = $(this);
		var percentInput = $('.fee-discount-percent[data-fee-index="' + amountInput.data('fee-index') + '"]');
		if (amountInput.val() > 0) {
			percentInput.val('');
		}
	});

		// Update discount checkbox value when fee label changes
		$(document).on('input', '.fee-label-input', function() {
			var input = $(this);
			var feeIndex = input.data('fee-index');
			var checkbox = $('.fee-discount-checkbox[data-fee-index="' + feeIndex + '"]');
			checkbox.val(input.val());
		});

		// Keep totals and submitted inputs in sync with currently visible term-filtered fees.
		function wlsmSyncVisibleFeeTotals(feesContainer) {
			if (typeof window.calculateInvoiceTotalWithDiscounts === 'function') {
				window.calculateInvoiceTotalWithDiscounts();
				return;
			}
			var totalVisibleAmount = 0;

			feesContainer.find('.wlsm-fee-box:visible').each(function() {
				var feeAmount = parseFloat($(this).find('input[name="fee_amount[]"]').val()) || 0;
				totalVisibleAmount += feeAmount;
			});

			$('#fee-amount').val(totalVisibleAmount.toFixed(2));
			$('#wlsm_invoice_amount').val(totalVisibleAmount.toFixed(2));
			$('#wlsm_invoice_amount_2').val(totalVisibleAmount.toFixed(2));
		}

		function wlsmToggleHiddenFeeInputs(feesContainer) {
			feesContainer.find('.wlsm-fee-box').each(function() {
				var isVisible = $(this).is(':visible');
				$(this).find('input, select, textarea').prop('disabled', !isVisible);
			});
		}

		// Filter fees by term (with debouncing to prevent multiple triggers)
		var termFilterTimeout = null;
		var lastSelectedTerm = null;
		$(document).on('change', '#wlsm_invoice_term', function() {
			var selectedTerm = $(this).val();
			var feesBox = $('#fees-box_list');
			var feeBoxes = feesBox.find('.wlsm-fee-box');
			
			// Skip if term hasn't actually changed
			if (selectedTerm === lastSelectedTerm) {
				return;
			}
			
			// Clear any pending timeout
			if (termFilterTimeout) {
				clearTimeout(termFilterTimeout);
			}
			
			// Debounce: wait 200ms before filtering
			termFilterTimeout = setTimeout(function() {
				// Double-check term hasn't changed during debounce
				var currentTerm = $('#wlsm_invoice_term').val();
				if (currentTerm !== selectedTerm) {
					termFilterTimeout = null;
					return; // Term changed, skip this filter
				}
				
				lastSelectedTerm = selectedTerm;
				
				// Re-get fee boxes in case DOM changed
				var currentFeesBox = $('#fees-box_list');
				var currentFeeBoxes = currentFeesBox.find('.wlsm-fee-box');
				
				// Log the filtering

				if (selectedTerm === '' || selectedTerm === null) {
					// Show all fees when "All Terms" is selected
					currentFeeBoxes.show();
				} else {
					// Filter fees by term - only show fees that match the selected term
					var shownCount = 0;
					var hiddenCount = 0;
					currentFeeBoxes.each(function() {
						var feeBox = $(this);
						var feeTerm = feeBox.data('fee-term') || '';
						
						// Log each fee's term (only for small lists to reduce log spam)
						if (typeof ajaxurl !== 'undefined' && currentFeeBoxes.length <= 5) {
						}
						
						// Show if term exactly matches, or if fee is set to 'all_terms', or if fee has no term (NULL/empty)
						// Fees with no term should show for all terms
						if (feeTerm === selectedTerm || feeTerm === 'all_terms' || feeTerm === '' || feeTerm === null || feeTerm === undefined) {
							feeBox.show();
							shownCount++;
						} else {
							feeBox.hide();
							hiddenCount++;
						}
					});
					
				}

				wlsmToggleHiddenFeeInputs(currentFeesBox);
				wlsmSyncVisibleFeeTotals(currentFeesBox);
				
				termFilterTimeout = null;
			}, 200); // 200ms debounce
		});

	// Additional failsafe for settings form - run on window load
	$(window).on('load', function() {
		var form = $('#wlsm-save-general-settings-form');
		var btn = $('#wlsm-save-general-settings-btn');
		
		if (form.length > 0 && btn.length > 0) {
			console.log('WLSM: Window load - Re-attaching settings form handlers');
			
			// Remove any conflicting handlers
			form.off('submit');
			btn.off('click');
			
			// Attach our AJAX handler
			form.on('submit', function(e) {
				e.preventDefault();
				e.stopPropagation();
				
				console.log('WLSM: Settings form submit intercepted (window load handler)');
				
				// Trigger TinyMCE save
				if (typeof tinyMCE !== 'undefined') {
					tinyMCE.triggerSave();
				}
				
				// Show loading
				btn.prop('disabled', true);
				
				$.ajax({
					url: form.attr('action'),
					type: 'POST',
					data: form.serialize(),
					dataType: 'json',
					success: function(response) {
						console.log('WLSM: Success response', response);
						if (response.success) {
							if (typeof toastr !== 'undefined') {
								toastr.success(response.data.message);
							}
						}
					},
					error: function(xhr, status, error) {
						console.error('WLSM: Error', status, error);
						alert('Error saving settings. Please try again.');
					},
					complete: function() {
						btn.prop('disabled', false);
					}
				});
				
				return false;
			});
			
			// Also attach to button click
			btn.on('click', function(e) {
				e.preventDefault();
				form.trigger('submit');
				return false;
			});
		}
	});

})(jQuery);
