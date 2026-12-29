(function ($) {
	'use strict';

	var cfg = window.educarePaymentBlacklist || {};
	var i18n = cfg.i18n || {};
	var loadedStudents = {};

	function setStatus(text, type) {
		var $el = $('#educare-pb-status');
		$el.removeClass('is-error is-success');
		if (type) {
			$el.addClass('is-' + type);
		}
		$el.text(text || '');
	}

	function renderStudents(students) {
		var $tbody = $('#educare-pb-students-table tbody');
		$tbody.empty();
		$('#educare-pb-select-all').prop('checked', false);
		loadedStudents = {};

		if (!students || !students.length) {
			$('#educare-pb-students-panel').prop('hidden', true);
			setStatus(i18n.noStudents || 'No students found.', 'error');
			return;
		}

		students.forEach(function (s) {
			loadedStudents[String(s.id)] = s;
			var disabled = s.blacklisted ? ' disabled' : '';
			var status = s.blacklisted
				? '<span class="educare-pb-badge educare-pb-badge--blocked">Blacklisted</span>'
				: '<span class="educare-pb-badge educare-pb-badge--ok">Eligible</span>';

			var $tr = $('<tr/>').attr('data-id', s.id);
			$tr.append(
				$('<td/>').html(
					'<input type="checkbox" class="educare-pb-student-cb" data-id="' +
						s.id +
						'"' +
						disabled +
						' />'
				)
			);
			$tr.append($('<td/>').text(s.Name || ''));
			$tr.append($('<td/>').text(s.Roll_No || ''));
			$tr.append($('<td/>').text(s.Regi_No || ''));
			$tr.append($('<td/>').text(s.Group || ''));
			$tr.append($('<td/>').text(s.user_login || '—'));
			$tr.append($('<td/>').html(status));
			$tbody.append($tr);
		});

		$('#educare-pb-students-panel').prop('hidden', false);
		setStatus('Loaded ' + students.length + ' student(s).', 'success');
	}

	function renderBlacklist(list) {
		var $tbody = $('#educare-pb-blacklist-table tbody');
		$tbody.empty();
		$('#educare-pb-count').text('(' + (list ? list.length : 0) + ')');

		if (!list || !list.length) {
			$tbody.append(
				$('<tr class="educare-pb-empty"/>').append(
					$('<td colspan="8"/>').text('No students are currently blacklisted.')
				)
			);
			return;
		}

		list.forEach(function (entry) {
			var key = entry.key || '';
			var $tr = $('<tr/>').attr('data-key', key);
			$tr.append($('<td/>').text(entry.name || ''));
			$tr.append($('<td/>').text(entry.regi_no || ''));
			$tr.append($('<td/>').text(entry.class || ''));
			$tr.append($('<td/>').text(entry.year || ''));
			$tr.append($('<td/>').text(entry.group || ''));
			$tr.append($('<td/>').text(entry.user_login || '—'));
			$tr.append($('<td/>').text(entry.added_at || ''));
			var $btn = $('<button type="button" class="button button-small educare-pb-remove"/>')
				.attr('data-key', key)
				.text('Remove');
			$tr.append($('<td/>').append($btn));
			$tbody.append($tr);
		});
	}

	function loadStudents() {
		var classVal = $('#educare-pb-class').val();
		var yearVal = $('#educare-pb-year').val();

		if (!classVal || !yearVal) {
			setStatus(i18n.selectFilters || 'Please select Class and Year.', 'error');
			return;
		}

		setStatus(i18n.loading || 'Loading…');
		$('#educare-pb-load').prop('disabled', true);

		$.post(cfg.ajaxUrl, {
			action: 'educare_payment_blacklist_get_students',
			nonce: cfg.nonce,
			class: classVal,
			year: yearVal,
			exam: $('#educare-pb-exam').val() || '',
			group: $('#educare-pb-group').val() || ''
		})
			.done(function (res) {
				if (res && res.success) {
					renderStudents(res.data);
				} else {
					$('#educare-pb-students-panel').prop('hidden', true);
					setStatus(
						(res && res.data && res.data.message) || i18n.noStudents || 'No students found.',
						'error'
					);
				}
			})
			.fail(function () {
				setStatus(i18n.error || 'Error', 'error');
			})
			.always(function () {
				$('#educare-pb-load').prop('disabled', false);
			});
	}

	function addSelected() {
		var students = [];
		$('.educare-pb-student-cb:checked:not(:disabled)').each(function () {
			var id = String($(this).data('id'));
			if (loadedStudents[id]) {
				students.push(loadedStudents[id]);
			}
		});

		if (!students.length) {
			setStatus(i18n.selectStudents || 'Select at least one student.', 'error');
			return;
		}

		$('#educare-pb-add').prop('disabled', true);

		$.post(cfg.ajaxUrl, {
			action: 'educare_payment_blacklist_add',
			nonce: cfg.nonce,
			students: JSON.stringify(students)
		})
			.done(function (res) {
				if (res && res.success) {
					setStatus((res.data && res.data.message) || i18n.added, 'success');
					if (res.data && res.data.blacklist) {
						renderBlacklist(res.data.blacklist);
					}
					loadStudents();
				} else {
					setStatus((res && res.data && res.data.message) || i18n.error, 'error');
				}
			})
			.fail(function () {
				setStatus(i18n.error || 'Error', 'error');
			})
			.always(function () {
				$('#educare-pb-add').prop('disabled', false);
			});
	}

	function removeEntry(key) {
		if (!key) {
			return;
		}
		if (!window.confirm(i18n.confirmRemove || 'Remove this student?')) {
			return;
		}

		$.post(cfg.ajaxUrl, {
			action: 'educare_payment_blacklist_remove',
			nonce: cfg.nonce,
			key: key
		})
			.done(function (res) {
				if (res && res.success) {
					setStatus((res.data && res.data.message) || i18n.removed, 'success');
					if (res.data && res.data.blacklist) {
						renderBlacklist(res.data.blacklist);
					}
					if (!$('#educare-pb-students-panel').prop('hidden')) {
						loadStudents();
					}
				} else {
					setStatus((res && res.data && res.data.message) || i18n.error, 'error');
				}
			})
			.fail(function () {
				setStatus(i18n.error || 'Error', 'error');
			});
	}

	$(function () {
		$('#educare-pb-load').on('click', loadStudents);
		$('#educare-pb-add').on('click', addSelected);

		$('#educare-pb-select-all').on('change', function () {
			var on = $(this).is(':checked');
			$('.educare-pb-student-cb:not(:disabled)').prop('checked', on);
		});

		$(document).on('click', '.educare-pb-remove', function () {
			removeEntry($(this).attr('data-key'));
		});
	});
})(jQuery);
