/**
 * Educare functionality only (mainly for ajax)
 *
 * Autor: FixBD
 * Autor Link: https://fixbd.net
 * Source: https://github.com/fixbd/educare/assets/js/educare.js
 *
 */

// Suppress console.log for production - MUST run before any other code
(function() {
    'use strict';
    if (typeof console !== 'undefined') {
        // Suppress all console methods
        var noop = function() {};
        console.log = noop;
        console.debug = noop;
        console.info = noop;
        console.warn = noop;
        console.error = noop;
    }
})();

// jQuery 
jQuery(document).ready(function ($) {
  // Immediately remove "Auto-fill Previous Terms" tabs
  function removeAutoFillTabs() {
    $('.tab_management .tablinks').each(function() {
      var tabText = $(this).find('span').text();
      var tabId = $(this).attr('id');
      
      if (tabText.toLowerCase().includes('auto-fill') || 
          tabText.toLowerCase().includes('previous terms') ||
          tabText.toLowerCase().includes('auto fill') ||
          (tabId && (tabId.toLowerCase().includes('auto') || 
                    tabId.toLowerCase().includes('fill') || 
                    tabId.toLowerCase().includes('previous')))) {
        $(this).remove();
      }
    });
  }
  
  // Run immediately
  removeAutoFillTabs();
  
  // Run again after a short delay to catch any dynamically added tabs
  setTimeout(removeAutoFillTabs, 100);
  setTimeout(removeAutoFillTabs, 500);
  setTimeout(removeAutoFillTabs, 1000);
  
  // Also run when AJAX content is loaded
  $(document).on('ajaxComplete', removeAutoFillTabs);

  // Settings functionality
  function educareSettingsPage() {
    $(document).on("submit", ".educareUpdateSettings", function (event) {
      event.preventDefault();

      var form_data = $(this).serialize();
      var active_menu = $('.head:checked').attr('id');

      // Find the clicked button within the form
      var clickedButton = $(this).find(':submit:focus');
      // Get the 'name' attribute value of the clicked button
      var action_for = clickedButton.attr('name');

      // Check if the clicked button has the name "undefined"
      if (!action_for) {
        // The "undefined" button was clicked. set default button
        action_for = 'educare_update_settings_status';
      }

      $.ajax({
        url: educareAjax.url,
        type: 'POST',
        data: {
          action: 'educare_process_content',
          form_data: form_data,
          active_menu: active_menu,
          action_for
        },
        beforeSend: function (event) {
          if (action_for == 'educare_reset_default_settings') {
            if (educareSettings.confirmation == 'checked') {
              return confirm("Are you sure to reset default settings? This will not effect your content (Class, Subject, Exam, Year, Extra Field), Its only reset your current settings status and value.");
            }
          } else {
            $('#educare-loading').fadeIn();
          }

          clickedButton.children('.dashicons').addClass('educare-loader');
        },
        success: function (data) {
          $('#educare-data').html(data);
        },
        error: function (data) {
          $('#educare-data').html(educareSettings.db_error);
        },
        complete: function () {
          $('#educare-loading').fadeOut();
          clickedButton.children('.dashicons').removeClass('educare-loader');
          // event.remove();
        },
      });

    });

    // =========== Script for Grading System Page ===========
    // Edit button
    var result_msg_data = false;

    $(document).on("click", "#edit_grade", function (event) {
      event.preventDefault();

      $(this).attr('disabled', true);
      var class_name = $('#grading').val();
      result_msg_data = $('#result_msg').html();

      $.ajax({
        url: educareAjax.url,
        type: 'POST',
        data: {
          action: 'educare_proccess_grade_system',
          nonce: educareNonce.edit_grade_system,
          class: class_name
        },
        beforeSend: function (event) {
          $('#educare-loading').fadeIn();
        },
        success: function (data) {
          // $('#result_msg').hide();
          $('#result_msg').html(data).fadeIn();
          $('#update_button').fadeOut();
          $('#edit_grade').attr('disabled', false);
        },
        error: function (data) {
          $('#result_msg').html(educareSettings.db_error);
        },
        complete: function () {
          $('#educare-loading').fadeOut();
        }
      });
    });

    // Update buttton
    $(document).on("click", "#save_addForm", function (event) {
      event.preventDefault();

      $(this).attr('disabled', true);
      var form_data = $(this).parents('form').serialize();

      $.ajax({
        url: educareAjax.url,
        type: 'POST',
        data: {
          action: 'educare_save_grade_system',
          form_data: form_data,
          update_grade_rules: true
        },
        beforeSend: function (event) {
          $('#educare-loading').fadeIn();
        },
        success: function (data) {
          $('#result_msg').hide();
          $('#result_msg').html(data).fadeIn();
          $('#update_button').fadeIn();
          $('#edit_grade').attr('disabled', false);
        },
        error: function (data) {
          $('#result_msg').html(educareSettings.db_error);
        },
        complete: function () {
          $('#educare-loading').fadeOut();
        }
      });
    });

    $(document).on("click", "#help", function () {
      $(this).css('color', 'green');
      $("#show_help").slideToggle();
    });

    // show edit button when close Grading Systems (Edit) window
    $(document).on("click", ".grading_system .notice-dismiss", function () {
      $(this).parent('div').fadeOut();
      $('#result_msg').hide().html(result_msg_data).fadeIn();
      $('#update_button').fadeIn();
    });

    // Default roll and regi no checked term
    $(document).on("click", 'input[name="display[Roll_No][status]"]', function () {
      if ($(this).val() == 'checked') {
        $('#Regi_No_no').attr("disabled", false);
      } else {
        $('input[name="display[Regi_No][status]"]').prop("checked", true);
      }
    });

    $(document).on("click", 'input[name="display[Regi_No][status]"]', function () {
      if ($(this).val() == 'checked') {
        $('#Roll_No_no').attr("disabled", false);
      } else {
        $('input[name="display[Roll_No][status]"]').prop("checked", true);
      }
    });

    // Show submenu when click title on Educare Settings > Card Settings
    $(document).on("click", ".educare-settings .title", function () {
      // hide other submenus
      $('.submenu').not($(this).siblings('.submenu')).slideUp();
      $('.submenu').not($(this).siblings('.submenu')).siblings('.title').removeClass('current');
      // Show curret submenu
      $(this).siblings('.submenu').slideDown(300);
      // toggle submenu and rotate icon
      $(this).addClass('current');
    });
  }
  
  // settings functionality callback
  educareSettingsPage();

  // Performance functionality
  function educarePerformancePage() {
    function eligibleStudentCheckboxes() {
      return $('.student-checkbox:not(:disabled)');
    }

    function updateSelectedCount() {
      var $eligible = eligibleStudentCheckboxes();
      var checked = $eligible.filter(':checked').length;
      var eligible = $eligible.length;
      var moved = $('.student-checkbox:disabled').length;
      var parts = [];

      if (eligible > 0) {
        parts.push(checked + ' of ' + eligible + ' eligible selected');
      }
      if (moved > 0) {
        parts.push(moved + ' already moved');
      }
      if (parts.length) {
        $('#selected-count').text(parts.join(' · '));
      } else {
        $('#selected-count').text('');
      }
    }

    // Preview students for promotion - using event delegation for dynamically loaded content
    $(document).on("click", "#preview-students", function (event) {
      event.preventDefault();
      event.stopPropagation();
      
      // Try to find the form - it might be .add_results or #promote-form
      var form = $('#promote-form');
      if (form.length === 0) {
        form = $(this).closest('form');
      }
      
      if (form.length === 0) {
        // Form not found; nothing to do
        return;
      }
      
      // Check if educareAjax is available
      if (typeof educareAjax === 'undefined') {
        // AJAX configuration missing; nothing to do
        return;
      }
      
      var formData = form.serialize();
      
      // Validate required fields
      var classVal = $('#Class').val();
      var yearVal = $('#Year').val();
      var promotedClassVal = $('#Promoted_Class').val();
      var promotedYearVal = $('#Promoted_Year').val();
      
      if (!classVal || !yearVal || !promotedClassVal || !promotedYearVal) {
        alert('Please fill in all required fields: Current Class, Year, New Class, and New Year.');
        return;
      }
      
      $('#students-list').html('<p>Loading students...</p>');
      $('#student-selection-container').show();
      
      // Show loading indicator if it exists
      if ($('#educare-loading').length) {
        $('#educare-loading').fadeIn();
      }
      
      $.ajax({
        url: educareAjax.url,
        type: 'POST',
        dataType: 'json',
        data: {
          action: 'educare_preview_promote_students',
          form_data: formData,
          nonce: educareAjax.nonce
        },
        success: function(response) {
          if ($('#educare-loading').length) {
            $('#educare-loading').fadeOut();
          }
          
          if (response && response.success && response.data && response.data.students) {
            var students = response.data.students;
            var eligibleCount = typeof response.data.eligible !== 'undefined' ? response.data.eligible : students.length;
            var movedCount = typeof response.data.already_moved !== 'undefined' ? response.data.already_moved : 0;

            // Build filters
            var filterHtml = ''
              + '<div class="promote-filters" style="margin-bottom: 10px;">'
              + '<label style="margin-right:10px;">Name: '
              + '<input type="text" id="filter-name" style="width:180px;" placeholder="Search by name"></label>'
              + '<label>Regi No: '
              + '<input type="text" id="filter-regi" style="width:180px;" placeholder="Search by Regi No"></label>'
              + '</div>';

            // Build table
            var html = filterHtml;
            html += '<table class="wp-list-table widefat fixed striped" id="students-table"><thead><tr>'
              + '<th style="width: 30px;"><input type="checkbox" id="select-all-checkbox"></th>'
              + '<th data-sort="text" class="sortable-column">Name</th>'
              + '<th data-sort="text" class="sortable-column">Roll No</th>'
              + '<th data-sort="text" class="sortable-column">Regi No</th>'
              + '<th data-sort="text" class="sortable-column">Class</th>'
              + '<th data-sort="text" class="sortable-column">Group</th>'
              + '<th data-sort="text" class="sortable-column">Status</th>'
              + '</tr></thead><tbody>';
            
            if (students.length > 0) {
              students.forEach(function(student) {
                var alreadyMoved = !!student.already_moved;
                var checkboxAttrs = alreadyMoved
                  ? ' disabled aria-disabled="true"'
                  : ' checked';
                var rowStyle = alreadyMoved ? ' style="opacity:0.65;background:#f6f7f7;"' : '';
                var statusNote = alreadyMoved
                  ? (student.note || 'Already moved')
                  : 'Eligible';

                html += '<tr' + rowStyle + '>'
                  + '<td><input type="checkbox" name="selected_students[]" value="' + student.id + '" class="student-checkbox"' + checkboxAttrs + '></td>'
                  + '<td class="col-name">' + (student.name || '') + '</td>'
                  + '<td class="col-roll">' + (student.roll_no || '') + '</td>'
                  + '<td class="col-regi">' + (student.regi_no || '') + '</td>'
                  + '<td class="col-class">' + (student.class || '') + '</td>'
                  + '<td class="col-group">' + (student.group || '') + '</td>'
                  + '<td class="col-status">' + statusNote + '</td>'
                  + '</tr>';
              });
              
              html += '</tbody></table>';
              html += '<p style="margin-top: 10px;"><strong>'
                + eligibleCount + ' eligible'
                + (movedCount > 0 ? (', ' + movedCount + ' already moved') : '')
                + ' (total ' + (response.data.total || students.length) + ')'
                + '</strong></p>';
              
              $('#students-list').html(html);
              updateSelectedCount();
              if (eligibleCount > 0) {
                $('#promote').show();
              } else {
                $('#promote').hide();
              }

              // Simple client-side filtering
              $('#filter-name, #filter-regi').off('keyup').on('keyup', function() {
                var nameFilter = $('#filter-name').val().toLowerCase();
                var regiFilter = $('#filter-regi').val().toLowerCase();

                $('#students-table tbody tr').each(function() {
                  var nameText = $(this).find('.col-name').text().toLowerCase();
                  var regiText = $(this).find('.col-regi').text().toLowerCase();

                  var matchesName = !nameFilter || nameText.indexOf(nameFilter) !== -1;
                  var matchesRegi = !regiFilter || regiText.indexOf(regiFilter) !== -1;

                  if (matchesName && matchesRegi) {
                    $(this).show();
                  } else {
                    $(this).hide();
                  }
                });
              });

              // Simple client-side sorting
              $('#students-table thead').off('click', '.sortable-column').on('click', '.sortable-column', function() {
                var $header = $(this);
                var index = $header.index();
                var $table = $header.closest('table');
                var $tbody = $table.find('tbody');
                var rows = $tbody.find('tr').get();

                var ascending = !$header.data('asc');
                $header.data('asc', ascending);

                rows.sort(function(a, b) {
                  var keyA = $(a).children('td').eq(index).text().toLowerCase();
                  var keyB = $(b).children('td').eq(index).text().toLowerCase();

                  if (keyA < keyB) return ascending ? -1 : 1;
                  if (keyA > keyB) return ascending ? 1 : -1;
                  return 0;
                });

                $.each(rows, function(idx, row) {
                  $tbody.append(row);
                });
              });

            } else {
              $('#students-list').html('<p class="notice notice-warning">No students found matching the criteria.</p>');
              $('#promote').hide();
            }
          } else {
            $('#students-list').html('<p class="notice notice-error">Invalid response from server. Response: ' + JSON.stringify(response) + '</p>');
            $('#promote').hide();
          }
        },
        error: function(xhr, status, error) {
          if ($('#educare-loading').length) {
            $('#educare-loading').fadeOut();
          }
          var errorMsg = 'Error loading students: ' + error;
          if (xhr.responseText) {
            errorMsg += '<br>Response: ' + xhr.responseText.substring(0, 200);
          }
          $('#students-list').html('<p class="notice notice-error">' + errorMsg + '</p>');
          $('#promote').hide();
        }
      });
    });
    
    // Select/Deselect all students (eligible only)
    $(document).on('change', '#select-all-checkbox', function() {
      eligibleStudentCheckboxes().prop('checked', $(this).prop('checked'));
      updateSelectedCount();
    });
    
    $(document).on('click', '#select-all-students', function(e) {
      e.preventDefault();
      eligibleStudentCheckboxes().prop('checked', true);
      $('#select-all-checkbox').prop('checked', true);
      updateSelectedCount();
    });
    
    $(document).on('click', '#deselect-all-students', function(e) {
      e.preventDefault();
      eligibleStudentCheckboxes().prop('checked', false);
      $('#select-all-checkbox').prop('checked', false);
      updateSelectedCount();
    });
    
    // Update count when individual checkboxes change
    $(document).on('change', '.student-checkbox', function() {
      var $eligible = eligibleStudentCheckboxes();
      var total = $eligible.length;
      var checked = $eligible.filter(':checked').length;
      $('#select-all-checkbox').prop('checked', total > 0 && total === checked);
      updateSelectedCount();
    });
    
    // Handle promote button click
    $(document).on("click", "#promote", function (event) {
      event.preventDefault();

      // Check if at least one eligible student is selected
      var selectedCount = eligibleStudentCheckboxes().filter(':checked').length;
      if (selectedCount === 0) {
        alert('Please select at least one eligible student to promote.');
        return;
      }

      var form = $('#promote-form');
      var form_data = form.serialize();
      
      // Add selected eligible student IDs to form data
      var selectedStudents = [];
      eligibleStudentCheckboxes().filter(':checked').each(function() {
        selectedStudents.push($(this).val());
      });
      
      $('#educare-loading').fadeIn();
      $.ajax({
        url: educareAjax.url,
        type: 'POST',
        data: {
          action: 'educare_proccess_promote_students',
          form_data: form_data,
          selected_students: selectedStudents,
          nonce: educareAjax.nonce
        },
        beforeSend: function (data) {
          $('#educare-loading').fadeIn();
        },
        success: function (data) {
          $('#promote_msgs').html(data);
          // Scroll to messages
          $('html, body').animate({
            scrollTop: $('#promote_msgs').offset().top - 100
          }, 500);
        },
        error: function (data) {
          $('#educare-loading').fadeOut();
          $('#promote_msgs').html(educareSettings.db_error);
        },
        complete: function () {
          $('#educare-loading').fadeOut();
        },
      });
    });

    // One-time backfill: stamp older duplicate enrollments as promoted
    $(document).on('click', '#backfill-promoted-status', function (event) {
      event.preventDefault();

      if (typeof educareAjax === 'undefined') {
        $('#backfill-promote-msgs').html(
          '<div class="notice notice-error is-dismissible"><p>AJAX is not available. Please hard-refresh the page (Ctrl+F5) and try again.</p></div>'
        );
        return;
      }

      if (!window.confirm('Mark older class copies as already moved? Current enrollments and all results stay intact.')) {
        return;
      }

      if ($('#educare-loading').length) {
        $('#educare-loading').fadeIn();
      }

      $.ajax({
        url: educareAjax.url,
        type: 'POST',
        dataType: 'json',
        data: {
          action: 'educare_backfill_promoted_status',
          nonce: educareAjax.nonce
        },
        success: function (response) {
          var msg = (response && response.data && response.data.message)
            ? response.data.message
            : 'Backfill completed.';
          var noticeClass = (response && response.success) ? 'notice-success' : 'notice-error';
          if (response && response.success) {
            msg += ' Click Preview again to refresh the list.';
            $('#students-list').empty();
            $('#student-selection-container').hide();
            $('#promote').hide();
          }
          $('#backfill-promote-msgs').html(
            '<div class="notice ' + noticeClass + ' is-dismissible"><p>' + msg + '</p></div>'
          );
        },
        error: function (xhr) {
          var detail = 'Could not mark already-moved students. Please try again.';
          if (xhr && xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) {
            detail = xhr.responseJSON.data.message;
          } else if (xhr && xhr.responseText) {
            var raw = String(xhr.responseText).replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ').trim();
            if (raw) {
              detail += ' Server said: ' + raw.substring(0, 180);
            }
          }
          if (xhr && xhr.status) {
            detail += ' (HTTP ' + xhr.status + ')';
          }
          $('#backfill-promote-msgs').html(
            '<div class="notice notice-error is-dismissible"><p>' + detail + '</p></div>'
          );
        },
        complete: function () {
          if ($('#educare-loading').length) {
            $('#educare-loading').fadeOut();
          }
        }
      });
    });
  }
  // performance functionality callback
  educarePerformancePage();

  // Shared student preview (marksheet + add results)
  function educareRenderStudentPreview($container, students, total, checkboxClass, selectAllId) {
    checkboxClass = checkboxClass || 'marksheet-student-checkbox';
    selectAllId = selectAllId || 'select-all-marksheet';
    var html = '<table class="wp-list-table widefat fixed striped"><thead><tr>'
      + '<th style="width:30px"><input type="checkbox" id="' + selectAllId + '"></th>'
      + '<th>Name</th><th>Roll No</th><th>Regi No</th><th>Class</th><th>Group</th></tr></thead><tbody>';
    if (students.length > 0) {
      students.forEach(function(s) {
        html += '<tr>'
          + '<td><input type="checkbox" class="' + checkboxClass + '" value="' + (s.id || '') + '" checked></td>'
          + '<td>' + (s.name || '') + '</td>'
          + '<td>' + (s.roll_no || '') + '</td>'
          + '<td>' + (s.regi_no || '') + '</td>'
          + '<td>' + (s.Class || s.class || '') + '</td>'
          + '<td>' + (s.Group || '') + '</td>'
          + '</tr>';
      });
      html += '</tbody></table>';
      html += '<p style="margin-top:8px"><strong>Total: ' + (total || students.length) + ' students found</strong></p>';
      html += '<p class="description">Check only the students you want, then click Show Students List.</p>';
    } else {
      html = '<p class="notice notice-warning">No students found matching the criteria.</p>';
    }
    $container.html(html);
    $container.off('change', '#' + selectAllId).on('change', '#' + selectAllId, function() {
      $container.find('.' + checkboxClass).prop('checked', $(this).prop('checked'));
      updateStudentsListButton($container, checkboxClass);
    });
    $container.off('change', '.' + checkboxClass).on('change', '.' + checkboxClass, function() {
      updateStudentsListButton($container, checkboxClass);
    });
    updateStudentsListButton($container, checkboxClass);
  }

  function educareLoadStudentPreview(options) {
    var $btn = options.$btn;
    var $form = $btn.closest('form#filter_data');
    if ($form.length === 0) {
      return;
    }

    var classVal = $form.find('#Class').val() || $form.find('[name="Class"]').val();
    var yearVal = $form.find('#Year').val() || $form.find('[name="Year"]').val();
    var examVal = $form.find('#Exam').val() || $form.find('[name="Exam"]').val();
    if (!classVal || !yearVal) {
      alert('Please select Class and Year to preview students.');
      return;
    }
    if (options.requireExam && !examVal) {
      alert('Please select Class, Exam, and Year to preview students.');
      return;
    }

    var formData = $form.serialize();
    var containerId = options.containerId;
    var $container = $('#' + containerId);
    if ($container.length === 0) {
      $container = $('<div id="' + containerId + '" style="margin-top:12px"></div>');
      $form.after($container);
    }
    $container.html('<p>Loading students...</p>');
    if ($('#educare-loading').length) {
      $('#educare-loading').fadeIn();
    }

    var ajaxUrl = (typeof educareAjax !== 'undefined' && educareAjax.url) ? educareAjax.url : (typeof ajaxurl !== 'undefined' ? ajaxurl : null);
    var ajaxNonce = (typeof educareAjax !== 'undefined' && educareAjax.nonce) ? educareAjax.nonce : '';
    if (!ajaxUrl) {
      $container.html('<p class="notice notice-error">AJAX URL missing.</p>');
      if ($('#educare-loading').length) {
        $('#educare-loading').fadeOut();
      }
      return;
    }

    $.ajax({
      url: ajaxUrl,
      type: 'POST',
      dataType: 'json',
      data: {
        action: options.action,
        form_data: formData,
        nonce: ajaxNonce
      },
      success: function(response) {
        if ($('#educare-loading').length) {
          $('#educare-loading').fadeOut();
        }
        if (response && response.success && response.data && response.data.students) {
          educareRenderStudentPreview(
            $container,
            response.data.students,
            response.data.total,
            options.checkboxClass,
            options.selectAllId
          );
        } else {
          var errMsg = (response && response.data) ? response.data : 'Invalid response from server.';
          $container.html('<p class="notice notice-error">' + errMsg + '</p>');
        }
      },
      error: function(xhr) {
        if ($('#educare-loading').length) {
          $('#educare-loading').fadeOut();
        }
        var msg = 'Error loading students';
        if (xhr.responseText) {
          msg += ': ' + xhr.responseText.substring(0, 200);
        }
        $container.html('<p class="notice notice-error">' + msg + '</p>');
      }
    });
  }

  // Marksheet preview functionality
  function educareMarksheetPage() {
    $(document).on('click', '#preview-marksheet', function(event) {
      event.preventDefault();
      event.stopPropagation();
      educareLoadStudentPreview({
        $btn: $(this),
        action: 'educare_preview_marksheet',
        containerId: 'marksheet-students-list',
        checkboxClass: 'marksheet-student-checkbox',
        selectAllId: 'select-all-marksheet',
        requireExam: false
      });
    });
  }

  // Add New Result student preview / selection
  function educareBulkResultsPreview() {
    $(document).on('click', '#preview-bulk-results', function(event) {
      event.preventDefault();
      event.stopPropagation();
      educareLoadStudentPreview({
        $btn: $(this),
        action: 'educare_preview_bulk_results',
        containerId: 'bulk-results-students-list',
        checkboxClass: 'bulk-results-student-checkbox',
        selectAllId: 'select-all-bulk-results',
        requireExam: true
      });
    });
  }

  function updateStudentsListButton($container, checkboxClass) {
    var $btn = $('#students_list');
    if ($btn.length === 0 || !$container || $container.length === 0) return;
    checkboxClass = checkboxClass || 'marksheet-student-checkbox';
    var checked = $container.find('.' + checkboxClass + ':checked').length;
    if (checked > 0) {
      $btn.prop('disabled', false);
      $btn.attr('aria-pressed', 'true');
      $btn.attr('data-selected-count', checked);
    } else {
      $btn.prop('disabled', true);
      $btn.attr('aria-pressed', 'false');
      $btn.removeAttr('data-selected-count');
    }
  }

  educareMarksheetPage();
  educareBulkResultsPreview();

  $(document).on('click', '#students_list', function(event) {
    event.preventDefault();
    var $btn = $(this);
    var $form = $('#filter_data');
    var $previewContainer = $('#marksheet-students-list');
    var checkboxClass = 'marksheet-student-checkbox';

    if ($('#bulk-results-students-list').length && $('#bulk-results-students-list').find('.bulk-results-student-checkbox').length) {
      $previewContainer = $('#bulk-results-students-list');
      checkboxClass = 'bulk-results-student-checkbox';
    }

    var selectedIds = [];
    if ($previewContainer.length > 0) {
      $previewContainer.find('.' + checkboxClass + ':checked').each(function() {
        var id = $(this).val();
        if (id) {
          selectedIds.push(id);
        }
      });
      if (selectedIds.length === 0 && $previewContainer.find('.' + checkboxClass).length > 0) {
        alert('Please select at least one student from the preview.');
        return false;
      }
    }

    $form.find('input[name="selected_student_ids"]').remove();
    if (selectedIds.length > 0) {
      $form.append('<input type="hidden" name="selected_student_ids" value="' + selectedIds.join(',') + '">');
    }

    // Keep Add/Edit tab when submitting (AJAX tabs often leave add-data empty).
    var bulkMode = $form.attr('data-bulk-mode');
    if (bulkMode === 'add-data' || bulkMode === 'update-data') {
      $form.find('input[name="add-data"], input[name="update-data"]').remove();
      $form.append('<input type="hidden" name="' + bulkMode + '" value="1">');
    }

    var btnName = $btn.attr('name');
    if (btnName) {
      $form.find('input[name="' + btnName + '"]').remove();
      var btnValue = $btn.val() || '1';
      $form.append('<input type="hidden" name="' + btnName + '" value="' + btnValue + '">');
    }

    $btn.prop('disabled', true);
    setTimeout(function() {
      $form.trigger('submit');
    }, 10);
  });

  // ============================
  // Teacher subject filter (class-based)
  // ============================
  $(document).on('change', '#teacher-subject-class-filter', function () {
    var selectedClass = $(this).val();
    var $select = $('#teacher-subjects-select');

    if ($select.length === 0) return;

    // Cache all original options the first time
    var allOptions = $select.data('allOptions');
    if (!allOptions) {
      allOptions = $select.find('option').clone();
      $select.data('allOptions', allOptions);
    }

    // Preserve current selections
    var selectedValues = $select.val() || [];

    // Clear current options
    $select.empty();

    // Rebuild options based on selected class
    allOptions.each(function () {
      var $opt = $(this).clone();
      var optionClass = $opt.data('class') || '';

      if (!selectedClass || optionClass === selectedClass || optionClass === '') {
        // Re-apply selection if previously selected
        if (selectedValues.indexOf($opt.val()) !== -1) {
          $opt.prop('selected', true);
        }
        $select.append($opt);
      }
    });
  });

  // Attendance functionality
  function educareAttendancePage() {
    // Check All functionality for attendance
    $(document).on("change", "[class*='educare-check-all-']", function () {
      var attendanceType = $(this).data('attendance-type');
      var isChecked = $(this).is(':checked');
      
      // When check all is clicked for a specific attendance type
      if (isChecked) {
        // First uncheck all other check-all checkboxes
        $("[class*='educare-check-all-']").not(this).prop('checked', false);
        
        // Then check all radio buttons for this attendance type
        $("input[type='radio'][value='" + attendanceType + "']").prop('checked', true);
      } else {
        // Uncheck all radio buttons for this attendance type
        $("input[type='radio'][value='" + attendanceType + "']").prop('checked', false);
      }
    });

    // When individual radio buttons are changed, update check all status
    $(document).on("change", "input[type='radio'][name*='attendance']", function () {
      var attendanceType = $(this).val();
      var totalRadios = $("input[type='radio'][value='" + attendanceType + "']").length;
      var checkedRadios = $("input[type='radio'][value='" + attendanceType + "']:checked").length;
      
      // Update the corresponding check all checkbox
      var checkAllBox = $(".educare-check-all-" + attendanceType);
      
      if (checkedRadios === totalRadios && totalRadios > 0) {
        checkAllBox.prop('checked', true);
      } else {
        checkAllBox.prop('checked', false);
      }
      
      // Uncheck other check all boxes when radio selection changes
      $("[class*='educare-check-all-']").not(checkAllBox).prop('checked', false);
    });
  }
  
  // attendance functionality callback
  educareAttendancePage();

  // FileSelector functionality
  function educareFileSelectorPage() {
    if (typeof educareSettings !== 'undefined' && educareSettings.photos == 'checked') {
      // console.log(educareFileSelector);
      // Uploading files
      var file_frame;
      var wp_media_post_id = 0; // Store the old id
      var educare_media_post_id = ''; // Set this

      $(document).on("click", "#educare_upload_button", function (event) {
        event.preventDefault();
        // not important!!
        // If the media frame already exists, reopen it.
        if (file_frame) {
          // Set the post ID to what we want
          file_frame.uploader.uploader.param('post_id', educare_media_post_id);
          // Open frame
          file_frame.open();
          return;
        } else {
          // Set the wp.media post id so the uploader grabs the ID we want when initialised
          // wp.media.model.settings.post.id = educare_media_post_id;
        }

        // Create the media frame.
        file_frame = wp.media.frames.file_frame = wp.media({
          title: 'Select Students Photos',
          button: {
            text: 'Use this image',
          },
          multiple: false // Set to true to allow multiple files to be selected
        });

        // When an image is selected, run a callback.
        file_frame.on('select', function () {
          // We set multiple to false so only get one image from the uploader
          attachment = file_frame.state().get('selection').first().toJSON();
          // Do something with attachment.id and/or attachment.url here
          // $( '#educare_attachment_preview' ).attr( 'src', attachment.url ).css( 'width', '100px' );
          $('#educare_attachment_preview').attr('src', attachment.url);
          $('#educare_upload_button').val('Edit Photos');
          $('#educare_attachment_clean').css('display', 'block');
          $("#educare_img_type").html('Custom photos');
          $("#educare_guide").html('Please click edit button for change carently selected photos or click close/clean button for default photos');
          $('#educare_attachment_id').val(attachment.id);
          $('#educare_attachment_url').val(attachment.url);
          $('#educare_attachment_title').val(attachment.title).attr('value', this.val);
          // Restore the main post ID
          wp.media.model.settings.post.id = wp_media_post_id;
        });

        // Finally, open the modal
        file_frame.open();
      });

      // Restore the main ID when the add media button is pressed
      $('a.add_media').on('click', function () {
        wp.media.model.settings.post.id = wp_media_post_id;
      });

      // clean files/photos
      $(document).on("click", "input.educare_clean", function (event) {
        event.preventDefault();
        // default value
        var educareFileSelector_img_src = $('.educareFileSelector_img_src').data('value');
        var educareFileSelector_img = $('.educareFileSelector_img').data('value');
        var educareFileSelector_img_type = $('.educareFileSelector_img_type').data('value');
        var educareFileSelector_guide = $('.educareFileSelector_guide').data('value');

        $("#educare_attachment_url").val(educareFileSelector_img_src);
        $("#educare_attachment_id").val(educareFileSelector_img);
        $("#educare_attachment_preview").attr("src", educareFileSelector_img_src);
        $("input.educare_clean").css("display", "none");
        $("#educare_attachment_title").val("Cleaned! please select onother one");
        $("#educare_upload_button").val("Upload photos again");
        $("#educare_img_type").html(educareFileSelector_img_type);
        $("#educare_guide").html(educareFileSelector_guide);
        $("#educare_attachment_default").css("display", "block");
      });

      // set default photos
      $(document).on("click", "#educare_attachment_default", function (event) {
        event.preventDefault();
        // default photos
        var educareFileSelector_default_img = $('.educareFileSelector_default_img').data('value');

        $("#educare_attachment_url").val(educareFileSelector_default_img);
        $("#educare_attachment_id").val("");
        $("#educare_attachment_preview").attr("src", educareFileSelector_default_img);
        $("#educare_attachment_clean").css("display", "block");
        $(this).css("display", "none");
        $("#educare_attachment_title").val('Successfully set default photos!');
      });
    } else {
      $("#educare_default_help").html("Currently students photos are disabled. If you upload or display student photos, first check/enable students photos from the settings sections");
      $("#educare_upload_button").attr("disabled", "disabled");
      $("#educare_attachment_default").attr("disabled", "disabled");
      $("#educare_files_selector_disabled").className = 'educare_files_selector_disabled';
      $("#educare_upload_button").attr("disabled", "disabled");
      // $("#educare_default_photos").setAttribute("disabled", "disabled");
      $("#educare_attachment_clean").css("display", "none");
    }
  }
  // FileSelector functionality callback
  educareFileSelectorPage();

  // DataManagemen functionality
  function educareDataManagementPage() {
    // default value
    var educareDataManagement_url = $('.educareDataManagement_url').data('value');
    var educareDataManagement_students = $('.educareDataManagement_students').data('value');
    var educareDataManagement_tab = $('.educareDataManagement_tab').data('value');

    $(document).on("click", ".students .tablinks", function (event) {
      event.preventDefault();
      
      tablinks = $(".tablinks");

      for (i = 0; i < tablinks.length; i++) {
        tablinks[i].className = tablinks[i].className.replace("active", "");
      }

      // var currenTab = $(".head[name=subject]:checked").attr("id");
      var current = $(this);
      current.addClass('active');
      // $(current).css('color', 'red');
      var form_data = current.attr('data');

      // Optimistically update the URL immediately so users see &add-data / &all-data even if AJAX is blocked
      try {
        history.pushState('', 'form_data', educareDataManagement_url + '&' + form_data);
      } catch (e) {}

      $.ajax({
        url: educareAjax.url,
        type: 'GET',
        data: {
          action: 'educare_process_data',
          form_data: form_data,
          action_for: educareDataManagement_students
        },
        beforeSend: function () {
          // $('#' + form_data).html("<center>Loading</center>");
          $('#educare-loading').fadeIn();
        },
        success: function (data) {
          // Ensure URL reflects the current tab when AJAX succeeds as well
          try {
            history.pushState('', 'form_data', educareDataManagement_url + '&' + form_data);
          } catch (e) {}
          $('#educare-data').html(data);
        },
        error: function (data) {
          $('#educare-data').html(educareSettings.db_error);
        },
        complete: function () {
          // event.remove();
          $('#educare-loading').fadeOut();
        },
      });

    });

    $(".students .active").removeClass('active');
    $(".students [data=" + educareDataManagement_tab + "]").addClass('active');
  }
  // DataManagemen functionality callback
  educareDataManagementPage();

  // OptionsByAjax options by ajax functionality
  function educareOptionsByAjaxPage() {
    var educareLoading = $('#educare-loading');
    var connectionsError = '<div class="notice notice-error is-dismissible"><p>Sorry, (database) connections error!</p></div>';

    var target = "Group";
    var students_data = $('.educareDataManagement_students_data').data('value');
    var add_students = students_data;

    function changeClass(currentData) {
      var class_name = $('#Class').val();
      var id_no = $('#id_no').val();
      var form_data = $(currentData).parents('form').serialize();

      $.ajax({
        url: educareAjax.url,
        type: 'POST',
        data: {
          action: 'educare_class',
          class: class_name,
          id: id_no,
          form_data: form_data,
          add_students: add_students,
        },
        beforeSend: function (data) {
          educareLoading.fadeIn();
          // educare_crud.prop('disabled', true);
          $('#sub_msgs').html('<div class="notice notice-success is-dismissible"><p>Loading Subject</b></p></div>');
        },
        success: function (data) {
          $('#result_msg').html(data);
          $('#Class').attr('disabled', false);
          $('#sub_msgs').html('<div class="notice notice-error is-dismissible"><p>Please select the group. If this class has a group, then select group. otherwise ignore it.</p></div>');
        },
        error: function (data) {
          $('#result_msg').html('<div class="notice notice-error is-dismissible"><p>Sorry, database connection error!</p></div>');
        },
        complete: function () {
          educareLoading.fadeOut();
          educare_crud.prop('disabled', false);
        }
      });
    }

    // select optional subject
    function educareOptional() {
      var optional = $('#optional_subject').val();
      var subValue = $('#' + optional).val();

      $('#optional').val(1 + ' ' + subValue).attr('name', optional);
    }

    $(document).on("change", "#optional_subject", function () {
      educareOptional();
    });


    function educareGroupSub(action_for, currentData) {
      var educare_crud = $('.educare_crud');
      var nonce_value = $('[name=crud_data_nonce]').val();

      if (action_for) {
        $.ajax({
          url: educareAjax.url,
          type: 'POST',
          data: {
            action: 'educare_process_options_by',
            nonce: nonce_value,
            data_for: action_for
          },
          beforeSend: function (data) {
            educareLoading.fadeIn();
            educare_crud.prop('disabled', true);
            $('#sub_msgs').html('<div class="notice notice-success is-dismissible"><p>Loading Subject</b></p></div>');
          },
          success: function (data) {
            var closeSub = "<input type='submit' id='" + target + "_close_subject' class='educare_button' value='&#xf158'>";

            if ($.trim(data)) {
              var add_subject = "<div class='button-container'><input type='submit' id='" + target + "_add_subject' class='educare_button' value='&#xf502'>" + closeSub + "</div>";
              $('#' + target + '_list').html(data);
              $("#add_to_button").html(add_subject);
              $('#sub_msgs').html('');
            } else {
              $('#' + target + '_list').html('');

              $('#sub_msgs').html('<div class="notice notice-error is-dismissible"><p>Sorry, subject not found in this <b>(' + action_for + ')</b> group. <a href="/wp-admin/admin.php?page=educare-management&Group&Group_' + action_for + '" target="_blank">Click here</a> to add subject</b></p></div>');
              $("#add_to_button").html(closeSub);
            }
          },
          error: function (data) {
            $('#sub_msgs').html(connectionsError);
          },
          complete: function () {
            educareLoading.fadeOut();
            // do some
            // educare_crud.prop('disabled', false);
          },
        });
      } else {
        changeClass(currentData);
      }
    }

    $(document).on("change", "#crud-forms #Class", function (event) {
      event.preventDefault();
      currentData = $(this);
      changeClass(currentData);
    });

    $(document).on("change", "#" + target, function (event) {
      event.preventDefault();
      // var current = $(this);
      var action_for = $(this).val();
      educareGroupSub(action_for, this);
    });

    $(document).on("click", "#edit_add_subject", function (event) {
      event.preventDefault();
      var action_for = $('#Group').val();
      educareGroupSub(action_for, this);
    });

    function checkGroup() {
      var numberOfChecked = $("[name|='select_subject[]']:checked").length;
      var group_subject = educareSettings.group_subject;

      var changeLink = 'You can change this group wise requred subject from <code>Educare Settings > Results System > Group Subject</code>. <a href="/wp-admin/admin.php?page=educare-settings" target="_blank">Click here</a> to change';

      if (group_subject == 0 || !group_subject) {
        return true;
      } else if (numberOfChecked == false) {
        $('#sub_msgs').html('<div class="notice notice-error is-dismissible"><p>Please choice subject to add</b></p></div>');
        return false;
      } else if (numberOfChecked < group_subject) {
        $('#sub_msgs').html('<div class="notice notice-error is-dismissible"><p>Please select minimum <b>(' + group_subject + ')</b> subject. ' + changeLink + '</p></div>');
        return false;
      } else if (numberOfChecked > group_subject) {
        $('#sub_msgs').html('<div class="notice notice-error is-dismissible"><p>Sorry, you are trying to add miximum number of subject! Please select only requred <b>(' + group_subject + ')</b> subject. ' + changeLink + '</p></div>');
        return false;
      } else {
        return true;
      }

    }

    // Validate subject type on selection
    // NOTE: Disabled for teacher subject assignment to prevent interference
    // The validation was filtering out valid subjects incorrectly
    $(document).on('change', '.validate-subject-type', function() {
        // Skip validation for teacher subject selection - allow all subjects
        // The validation was causing issues with subject assignment
        var $select = $(this);
        var isTeacherForm = $select.closest('form').find('input[name="roles"]').val() === 'teachers';
        
        if (isTeacherForm) {
            // Don't validate for teachers - allow all subjects
            return;
        }
        
        var selectedSubjects = $(this).val();
        if (selectedSubjects) {
            $.ajax({
                url: educareAjax.url,
                type: 'POST', 
                data: {
                    action: 'validate_subject_types',
                    subjects: selectedSubjects,
                    nonce: educareAjax.nonce
                },
                success: function(response) {
                    if (!response.success) {
                        alert('Invalid subject type selected');
                    }
                }
            });
        }
    });

    // when trying to add (group) subject into the subject list 
    $(document).on("click", "#" + target + "_add_subject", function (event) {
      event.preventDefault();
      var class_name = $('#Class').val();
      var id_no = $('#id_no').val();
      var form_data = $(this).parents('form').serialize();

      if (checkGroup() === true) {
        $.ajax({
          url: educareAjax.url,
          type: 'POST',
          data: {
            action: 'educare_class',
            class: class_name,
            id: id_no,
            form_data: form_data,
            add_students: add_students,
          },
          beforeSend: function (data) {
            educareLoading.fadeIn();
            $('#sub_msgs').html('<div class="notice notice-success is-dismissible"><p>Addeting Subject</b></p></div>');
          },
          success: function (data) {
            $('#result_msg').html(data);
            $('#Class').attr('disabled', false);
          },
          error: function (data) {
            $('#result_msg').html(connectionsError);
          },
          complete: function () {
            educareLoading.fadeOut();
            $('.educare_crud').prop('disabled', false);
          }
        });

      } else {
        checkGroup(currentData);
      }
    });

    // when click close button
    $(document).on("click", "#" + target + "_close_subject", function (event) {
      event.preventDefault();
      var class_name = $('#' + target + '_list').empty();
      $('#sub_msgs').empty();
      $('#add_to_button').html("<div id='edit_add_subject' class='educare_button'><i class='dashicons dashicons-edit'></i></div>");

      var oldGroup = $('#old-Group').val();

      $('#Group').val(oldGroup);
      $('.educare_crud').prop('disabled', false);
    })

    // import data from students
    /*
    $(document).on("click", "#data_from_students", function (event) {
      // event.preventDefault();
      var current = $(this);
      var form_data = $(this).parents('form').serialize();
      // alert('Ok');
      $.ajax({
        url: educareAjax.url,
        type: 'POST',
        data: {
          action: 'educare_get_data_from_students',
          form_data: form_data
        },
        beforeSend: function (data) {
          $('#educare-loading').fadeIn();
        },
        success: function (data) {
          $('#educare-form').html(data);
        },
        error: function (data) {
          $('#educare-loading').fadeOut();
          alert('Error');
        },
        complete: function () {
          $('#educare-loading').fadeOut();
          // do some
        },
      });
    });
    */

    /**
     * Immediate mark-field validation against Card Settings % (data-educare-max).
     * Uses native Constraint Validation + inline messages (like standard form JS).
     */
    function educareIsAbsentMarkValue(raw) {
      return /^(abs|ab|absent)$/i.test($.trim(String(raw || '')));
    }

    function educareMarkMaxLabel(max) {
      return (Math.floor(max) === max) ? String(parseInt(max, 10)) : String(max);
    }

    function educareMarkMaxErrorMessage($el, max, raw) {
      var title = $el.attr('data-educare-field-title') || 'This mark';
      var maxLabel = educareMarkMaxLabel(max);
      if (raw !== undefined && raw !== '') {
        return title + ' cannot exceed ' + maxLabel + ' (entered: ' + raw + ').';
      }
      return title + ' must be between 0 and ' + maxLabel + '.';
    }

    function educareClearMarkMaxState($el) {
      var el = $el.get(0);
      if (el && typeof el.setCustomValidity === 'function') {
        el.setCustomValidity('');
      }
      $el.removeClass('educare-mark-invalid').css({
        borderColor: '',
        boxShadow: ''
      });
      $el.closest('td').find('.educare-mark-max-inline').remove();
    }

    function educareShowMarkMaxInline($el, message) {
      var $cell = $el.closest('td');
      if (!$cell.length) {
        $cell = $el.parent();
      }
      $cell.find('.educare-mark-max-inline').remove();
      $cell.append(
        '<div class="educare-mark-max-inline" role="alert" style="color:#d63638;font-size:11px;margin-top:4px;line-height:1.35;font-weight:600;">' +
        $('<div/>').text(message).html() +
        '</div>'
      );
      $el.addClass('educare-mark-invalid').css({
        borderColor: '#d63638',
        boxShadow: '0 0 0 1px #d63638'
      });
    }

    /**
     * Validate one mark input. Returns true when valid.
     * @param {jQuery} $el
     * @param {{report?: boolean}} options report=true shows native browser tooltip
     */
    function educareValidateSingleMarkMax($el, options) {
      options = options || {};
      if (!$el || !$el.length || $el.is('[readonly], :disabled')) {
        return true;
      }
      var max = parseFloat($el.attr('data-educare-max'));
      if (isNaN(max)) {
        educareClearMarkMaxState($el);
        return true;
      }

      var raw = $.trim(String($el.val() || ''));
      var el = $el.get(0);

      if (!raw || educareIsAbsentMarkValue(raw)) {
        educareClearMarkMaxState($el);
        return true;
      }

      // Allow partial typing while composing (e.g. "-", ".", "1.")
      if (!/^-?\d+(\.\d+)?$/.test(raw)) {
        // Incomplete numeric draft: don't hard-fail mid-keystroke unless reporting
        if (!options.report) {
          educareClearMarkMaxState($el);
          return true;
        }
        var incompleteMsg = educareMarkMaxErrorMessage($el, max);
        if (el && typeof el.setCustomValidity === 'function') {
          el.setCustomValidity(incompleteMsg);
        }
        educareShowMarkMaxInline($el, incompleteMsg);
        if (options.report && el && typeof el.reportValidity === 'function') {
          el.reportValidity();
        }
        return false;
      }

      var num = parseFloat(raw);
      if (num < 0 || num > max) {
        var msg = educareMarkMaxErrorMessage($el, max, raw);
        if (el && typeof el.setCustomValidity === 'function') {
          el.setCustomValidity(msg);
        }
        educareShowMarkMaxInline($el, msg);
        if (options.report && el && typeof el.reportValidity === 'function') {
          el.reportValidity();
        }
        return false;
      }

      educareClearMarkMaxState($el);
      return true;
    }

    function educareValidateMarkMaxInputs($scope, options) {
      options = options || {};
      var showNotice = options.showNotice !== false;
      var $root = $scope && $scope.length ? $scope : $(document);
      var $inputs = $root.find('input[data-educare-max]');
      var messages = [];
      var $firstInvalid = null;

      $root.find('.educare-mark-max-notice').remove();

      $inputs.each(function () {
        var $el = $(this);
        if (!educareValidateSingleMarkMax($el, { report: false })) {
          var max = parseFloat($el.attr('data-educare-max'));
          var raw = $.trim(String($el.val() || ''));
          messages.push(educareMarkMaxErrorMessage($el, max, raw));
          if (!$firstInvalid) {
            $firstInvalid = $el;
          }
        }
      });

      if (!messages.length) {
        return true;
      }

      if ($firstInvalid && $firstInvalid.length) {
        educareValidateSingleMarkMax($firstInvalid, { report: true });
        try {
          $('html, body').stop(true).animate({
            scrollTop: Math.max($firstInvalid.offset().top - 140, 0)
          }, 200);
        } catch (e) { /* ignore */ }
        $firstInvalid.focus();
      }

      if (showNotice) {
        var list = messages.slice(0, 10).map(function (m) {
          return '<li>' + $('<div/>').text(m).html() + '</li>';
        }).join('');
        if (messages.length > 10) {
          list += '<li>…and ' + (messages.length - 10) + ' more.</li>';
        }
        var notice = $(
          '<div class="educare-mark-max-notice notice notice-error" style="margin:10px 0;padding:10px 12px;border-left:4px solid #d63638;background:#fcf0f1;">' +
          '<p style="margin:0 0 6px;"><strong>Please fix the highlighted marks</strong> before saving. Each score must stay within the column percentage from Card Settings.</p>' +
          '<ul style="margin:0 0 0 18px;">' + list + '</ul></div>'
        );
        var $form = $root.is('form') ? $root : $root.closest('form');
        if (!$form.length) {
          $form = $root.find('form').first();
        }
        if ($form.length) {
          $form.prepend(notice);
        } else {
          $root.prepend(notice);
        }
      }

      return false;
    }

    // Live validation while typing / leaving the field
    $(document).on('input', 'input[data-educare-max]', function () {
      educareValidateSingleMarkMax($(this), { report: false });
    });

    $(document).on('blur change', 'input[data-educare-max]', function () {
      educareValidateSingleMarkMax($(this), { report: true });
    });

    // Mark Sheet / classic form posts (add_marks, publish_marks, etc.)
    $(document).on('submit', 'form.add_results, form.add_marks, form#filter_data', function (event) {
      var $form = $(this);
      if (!$form.find('input[data-educare-max]').length) {
        return;
      }
      if (!educareValidateMarkMaxInputs($form)) {
        event.preventDefault();
        event.stopImmediatePropagation();
        return false;
      }
    });

    // Save (CRUD) forms data
    // import data from students
    $(document).on("click", ".crud-forms", function (event) {
      event.preventDefault();
      var current = $(this);
      var action_for = $(this).attr('name');
      var $form = $(this).closest('form');
      var $wrapper = $form.closest('.educare-form-wrapper');

      if (action_for === 'crud' || action_for === 'edit' || !action_for) {
        if (!educareValidateMarkMaxInputs($form)) {
          $('#educare-loading').fadeOut();
          return false;
        }
      }

      // var form_data = $(this).parents('form').serialize();
      var form_data = $form.serialize() + '&' + action_for + '=' + action_for;
      // alert('Ok');
      return $.ajax({
        url: educareAjax.url,
        type: 'POST',
        data: {
          action: 'educare_get_data_from_students',
          form_data: form_data
        },
        beforeSend: function (data) {
          $('#educare-loading').fadeIn();
        },
        success: function (data) {
          if ($wrapper.length) {
            $wrapper.replaceWith($('<div/>').html(data).contents());
          } else {
            $('#educare-form').html(data);
          }
        },
        error: function (data) {
          $('#educare-loading').fadeOut();
          alert('Error');
        },
        complete: function () {
          $('#educare-loading').fadeOut();
          // do some
        },
      });
    });

    // Bulk edit: Update All Results (mirrors Print All on class view)
    $(document).on('click', '#educare-update-all-results', function (event) {
      event.preventDefault();
      var $btn = $(this);
      var $status = $('.educare-update-all-status');
      var wrapperIds = [];

      $('.educare-bulk-result-panel .educare-form-wrapper').each(function () {
        var id = this.id;
        if (id && $(this).find('button.crud-forms[name="crud"]').length) {
          wrapperIds.push(id);
        }
      });

      if (!wrapperIds.length) {
        $status.removeClass('is-success').addClass('is-error').text('No updatable results found.');
        return;
      }

      if (!window.confirm('Update all ' + wrapperIds.length + ' results now?')) {
        return;
      }

      $btn.prop('disabled', true);
      $status.removeClass('is-error is-success').text('Updating 0 of ' + wrapperIds.length + '…');

      var index = 0;
      var failed = 0;

      function updateNext() {
        if (index >= wrapperIds.length) {
          $btn.prop('disabled', false);
          if (failed) {
            $status.removeClass('is-success').addClass('is-error').text('Finished with ' + failed + ' error(s). Check individual forms.');
          } else {
            $status.removeClass('is-error').addClass('is-success').text('All ' + wrapperIds.length + ' results updated.');
          }
          return;
        }

        var wrapperId = wrapperIds[index];
        var $wrapper = $('#' + wrapperId);
        var $currentBtn = $wrapper.find('button.crud-forms[name="crud"]').first();
        index += 1;
        $status.removeClass('is-error is-success').text('Updating ' + index + ' of ' + wrapperIds.length + '…');

        if (!$currentBtn.length) {
          failed += 1;
          updateNext();
          return;
        }

        var action_for = $currentBtn.attr('name');
        var $form = $currentBtn.closest('form');
        var form_data = $form.serialize() + '&' + action_for + '=' + action_for;

        $.ajax({
          url: educareAjax.url,
          type: 'POST',
          data: {
            action: 'educare_get_data_from_students',
            form_data: form_data
          },
          beforeSend: function () {
            $('#educare-loading').fadeIn();
          },
          success: function (data) {
            if ($wrapper.length) {
              $wrapper.replaceWith($('<div/>').html(data).contents());
            }
          },
          error: function () {
            failed += 1;
          },
          complete: function () {
            $('#educare-loading').fadeOut();
            updateNext();
          }
        });
      }

      updateNext();
    });
  }
  // Educare options by ajax functionality callback
  educareOptionsByAjaxPage();


  // eTabManagement functionality
  function educareTabManagementPage() {
    var educareTabManagement_url = $('.educareTabManagement_url').data('value');
    var educareTabManagement_action_for = $('.educareTabManagement_action_for').data('value');
    var educareTabManagement_menu = $('.educareTabManagement_menu').data('value');
    var educareTabManagement_active_tab = $('.educareTabManagement_active_tab').data('value');
    var educareTabManagement_front = $('.educareTabManagement_front').data('value');

    $(document).on("click", ".tab_management .tablinks", function (event) {
      event.preventDefault();

      tablinks = $(".tablinks");

      for (i = 0; i < tablinks.length; i++) {
        tablinks[i].className = tablinks[i].className.replace("active", "");
      }

      var current = $(this);
      current.addClass('active');
      var tab = current.attr('id');

      $.ajax({
        url: educareAjax.url,
        data: {
          action: 'educare_process_tab',
          tab: tab,
          action_for: educareTabManagement_action_for,
          front: educareTabManagement_front,
        },
        type: 'POST',
        beforeSend: function () {
          $('#educare-loading').fadeIn();
        },
        success: function (data) {
          history.pushState('', 'tab', educareTabManagement_url + '&' + tab);

          $('#educare-loading').fadeOut();
          $('#educare-data').html(data);
        },
        error: function (data) {
          $('#educare-data').html(educareSettings.db_error);
        },
        complete: function () {
          $('#educare-loading').fadeOut();
        },
      });

    });

    if (educareTabManagement_active_tab) {
      $(".tab_management .active").removeClass('active');
      $(".tab_management #" + educareTabManagement_active_tab).addClass('active');
    }

    if (educareTabManagement_menu) {
      $('#' + educareTabManagement_menu + '_menu').prop("checked", true);
    }
  }
  // eTabManagement functionality callback
  educareTabManagementPage();
  
  // ProcessContent functionality
  function educareProcessContentPage() {
    // Function for Class and Group
    $(document).on("click", ".proccess_Class, .proccess_Group, .proccess_Rattings", function (event) {
      event.preventDefault();
      var current = $(this);
      var form_data = $(this).parents('form').serialize();
      var action_for = $(this).attr("name");
      var action_data = $(this).attr("class");
      var msgs = '#msg_for_Class';

      if (action_data.indexOf('proccess_Group') > -1) {
        msgs = '#msg_for_Group';
      }
      if (action_data.indexOf('proccess_Rattings') > -1) {
        msgs = '#msg_for_Rattings';
      }

      // Function to perform AJAX request after confirmation
      function performAjaxRequest() {
        $.ajax({
          url: educareAjax.url,
          type: 'POST',
          data: {
            action: 'educare_process_content',
            form_data: form_data,
            action_for
          },
          beforeSend: function (event) {
            current.children('.dashicons').addClass('educare-loader');
            $('#educare-loading').fadeIn();
          },
          success: function (data) {
            $(msgs).html(data);
          },
          error: function (data) {
            $(msgs).html(educareSettings.db_error);
          },
          complete: function () {
            $('#educare-loading').fadeOut();
            current.children('.dashicons').removeClass('educare-loader');
            // event.remove();
          },
        });
      }

      if (action_for == 'remove_class' || action_for == 'remove_subject') {
        if (educareSettings.confirmation == 'checked') {
          var target = '';
          if (action_for == 'remove_class') {
            target = $(current).prevAll("[name='class']").val();
          } else {
            target = $(current).prevAll("[name='subject']").val();
          }

          // Show the confirm dialog
          var confirmResult = confirm("Are you sure to remove (" + target + ") from this list?");

          // Check the result of the confirm dialog
          if (confirmResult) {
            // If the user clicked 'OK' (confirmed), then perform the AJAX request
            performAjaxRequest();
          } else {
            // If the user clicked 'Cancel' (not confirmed), do nothing.
            // You can add additional handling here if needed.
          }
        } else {
          // If confirmation is not required, perform the AJAX request directly
          performAjaxRequest();
        }
      } else {
        // For other actions, perform the AJAX request directly
        performAjaxRequest();
      }
    });



    // management add class or group form tab
    $(document).on("click", ".form_tab .tablink", function (event) {
      event.preventDefault();
      var i, allTab, tablinks;
      var crntButton = $(this);
      tablinks = $(this).attr('data');
      var educareTabs = $(this).parents('.educare_tabs');
      // remove active class
      allButton = $(this).siblings(".tablink").removeClass('educare_button');
      allTab = educareTabs.children(".section_name");

      allTab.each(function () {
        var crntTabs = $(this).attr('id');
        if (crntTabs == tablinks) {
          $(this).css('display', 'block');
          // add active class
          crntButton.addClass('educare_button');
        } else {
          $(this).css('display', 'none');
        }
      });

    });

    var list = $('.educareSettingSubForm').data('value');
    // Auto select class or group in select box
    $(document).on("click", ".collapse [name=" + list + "]", function () {
      $("#add_" + list).val($(this).attr("data"));
    });
  }
  // ProcessContent functionality callback
  educareProcessContentPage();

  // AjaxContent functionality
  function educareAjaxContentPage($list) {
    var educareLoading = $('#educare-loading');
    var $list_button = $list.replace(/_/g, '');

    $(document).on("click", "#educare_add_" + $list, function (event) {
      event.preventDefault();
      // $(this).attr('disabled', true);
      var current = $(this);
      var form_data = $(this).parents('form').serialize();
      var action_for = "educare_add_" + $list;
      $.ajax({
        url: educareAjax.url,
        type: 'POST',
        data: {
          action: 'educare_process_content',
          form_data: form_data,
          action_for
        },
        beforeSend: function (event) {
          educareLoading.fadeIn();
          current.children('.dashicons').addClass('educare-loader');
        },
        success: function (data) {
          $("#msg_for_" + $list).html(data);
          $("#educare_add_" + $list).attr('disabled', false);
        },
        error: function (data) {
          educareLoading.fadeOut();
          $("#msg_for_" + $list).html(educareSettings.db_error);
        },
        complete: function () {
          // event.remove();
          educareLoading.fadeOut();
          current.children('.dashicons').removeClass('educare-loader');
        },
      });

    });

    $(document).on("click", "input.remove" + $list_button, function (event) {
      // $(this).attr('disabled', true);
      event.preventDefault();
      var form_data = $(this).parents('form').serialize();
      var target = $(this).prevAll("[name='remove']").val();
      var action_for = "remove_" + $list;
      $.ajax({
        url: educareAjax.url,
        type: 'POST',
        data: {
          action: 'educare_process_content',
          form_data: form_data,
          action_for
        },
        beforeSend: function () {
          if (educareSettings.confirmation == 'checked') {
            var confirmThis = confirm("Are you sure to remove (" + target + ") from this " + $list.replace(/_/g, ' ') + " list?");

            // Confirm and decide to abort the request
            if (confirmThis) {
              $('#educare-loading').fadeIn();
            } else {
              // Abort the request
              this.abort();
            }

          } else {
            $('#educare-loading').fadeIn();
          }
        },
        success: function (data) {
          $("#msg_for_" + $list).html(data);
          $('#educare-loading').fadeOut();
        },
        error: function (data) {
          $("#msg_for_" + $list).html(educareSettings.db_error);
        },
        complete: function () {
          $('#educare-loading').fadeOut();
        },
      });
    });


    $(document).on("click", "input.edit" + $list_button, function (event) {
      // $(this).attr('disabled', true);
      event.preventDefault();
      var form_data = $(this).parents('form').serialize();
      var action_for = "educare_edit_" + $list;
      $.ajax({
        url: educareAjax.url,
        type: 'POST',
        data: {
          action: 'educare_process_content',
          form_data: form_data,
          action_for
        },
        beforeSend: function (event) {
          educareLoading.fadeIn();
        },
        success: function (data) {
          $("#msg_for_" + $list).html(data);
        },
        error: function (data) {
          educareLoading.fadeOut();
          $("#msg_for_" + $list).html(educareSettings.db_error);
        },
        complete: function () {
          // event.remove();
          educareLoading.fadeOut();
        },
      });
    });


    $(document).on("click", "input.update" + $list_button, function (event) {
      // $(this).attr('disabled', true);
      event.preventDefault();
      var form_data = $(this).parents('form').serialize();
      var action_for = "educare_update_" + $list;
      $.ajax({
        url: educareAjax.url,
        type: 'POST',
        data: {
          action: 'educare_process_content',
          form_data: form_data,
          action_for
        },
        beforeSend: function (event) {
          educareLoading.fadeIn();
        },
        success: function (data) {
          $("#msg_for_" + $list).html(data);
        },
        error: function (data) {
          educareLoading.fadeOut();
          $("#msg_for_" + $list).html(educareSettings.db_error);
        },
        complete: function () {
          // event.remove();
          educareLoading.fadeOut();
        },
      });
    });

    $(document).on("click", "[name=" + $list_button + "]", function () {
      $('#add_' + $list_button).val($(this).attr('data'));
    });

    $(document).on("click", ".notice-dismiss", function (event) {
      $(this).parent('div').fadeOut();
    });
  }
  // AjaxContent functionality callback
  educareAjaxContentPage('Class');
  educareAjaxContentPage('Group');
  educareAjaxContentPage('Rattings');
  educareAjaxContentPage('Exam');
  educareAjaxContentPage('Year');
  educareAjaxContentPage('School');
  educareAjaxContentPage('Extra_field');


  // DisplayData functionality
  function educareDisplayDataPage() {
    var confirmation = educareSettingsPage.confirmation;

    $(document).on("click", "#update_status, #delete_all", function (event) {
    // $('#update_status, #delete_all').click(function (e) {
      if (confirmation == 'checked') {
        var action;
        var current = $(this).attr('name');
        if (current == 'update_status') {
          action = 'update to this status?';
        } else {
          action = 'delete?';
        }
        // Show the confirmation dialog
        if (confirm("Are you sure you want to " + action)) {
          // If confirmed, update the form method and submit
          $('#filter_data').attr('method', 'post').submit();
        } else {
          // If canceled, prevent form submission
          event.preventDefault();
        }
      } else {
        $('#filter_data').attr('method', 'post').submit();
      }
    });
  }
  // DisplayData functionality callback
  educareDisplayDataPage();

  // AddMarks functionality
  function educareAddMarksPage() {
    $(document).on("change", ".add_marks #Class, .add_marks #Group", function (event) {
      event.preventDefault();
      var current = $(this);
      var form_data = $(this).parents('form').serialize();
      var action_for = "get_" + $(this).attr("name");
      $.ajax({
        url: educareAjax.url,
        type: 'POST',
        data: {
          action: 'educare_process_marks',
          form_data: form_data,
          action_for: action_for,
          // Include nonce matching the server-side expected action
          [action_for + '_nonce']: $('#'+$(this).attr('id')).closest('form').find('input[name="'+action_for+'_nonce"]').val() || ''
        },
        beforeSend: function (data) {
          $('#educare-loading').fadeIn();
          $('#Subject').html('<option value="">Loading Subject</option>');
        },
        success: function (data) {
          if ($.trim(data)) {
            // var all = '<option value="">All Subject</option>';
            // $('#Subject').html(all + data);
            $('#Subject').html(data);
          } else {
            $('#Subject').html('<option value="">All Subject</option><option value="" disabled>Subject Not Found</option>');
          }
        },
        error: function (data) {
          $('#educare-loading').fadeOut();
          $('#Subject').html('<option value="">Loading Error</option>');
        },
        complete: function () {
          $('#educare-loading').fadeOut();
          // do some
        },
      });
    });

    $(document).on("click", "#print", function (event) {
      event.preventDefault();

      var content = $('.educare_print').html();
      var headerContent = '<style>body {padding: 4%;} .view_results {width: 100%;} th:nth-child(2), td:nth-child(2), button, .action_link {display: none;} thead {background-color: #00ac4e !important; color: white !important; -webkit-print-color-adjust: exact;} table, td, th {border: 1px solid black; text-align: left; padding: 8px; border-collapse: collapse;} th {white-space: nowrap;} input {border: none;}</style>';
      var realContent = document.body.innerHTML;
      var mywindow = window.open();
      mywindow.document.write(headerContent + content);
      mywindow.document.title = "Marksheet";
      mywindow.document.close(); // necessary for IE >= 10
      mywindow.focus(); // necessary for IE >= 10*/
      mywindow.print();
      document.body.innerHTML = realContent;
      mywindow.close();
      return true;
    });

    $('#add-marks').unsavedChangesAlert();
  }
  // AddMarks functionality callback
  educareAddMarksPage();

  // TemplateForm functionality
  function educareTemplateFormPage() {
    var id = $('.educareTemplateForm_id').data('value');

    $('.pass-control').each(function () {
      var passControl = $(this);
      var updatePasswordBtn = passControl.find('.updatePasswordBtn');
      var user_pass = passControl.find('.user_pass');
      var user_pin = passControl.find('.user_pin');
      var showHideBtn = passControl.find('.showHideBtn');

      // Hide the show/hide password button if the field is disabled
      if (user_pass.is(':disabled')) {
        showHideBtn.hide();
      }

      if (id) {
        user_pin.prop("disabled", true);
        updatePasswordBtn.show();
      }
    });

    $(document).on("click", ".updatePasswordBtn", function (event) {
      event.preventDefault();
    
      // Find the parent .pass-control element
      var passControl = $(this).closest('.pass-control');
      
      // Find the elements within the pass-control element
      var user_pass = passControl.find('.user_pass');
      var user_pin = passControl.find('.user_pin');
      var showHideBtn = passControl.find('.showHideBtn');
      var cancelBtn = passControl.find('.cancelBtn');
      var user_pass_val = user_pass.val();
    
      // Enable the user_pass field and show the showHideBtn and cancelBtn
      user_pass.prop("disabled", false);
      showHideBtn.show();
      cancelBtn.show();
    
      // Generate a random number with 9 digits
      var min = Math.pow(10, 8); // Minimum value (100000000)
      var max = Math.pow(10, 9) - 1; // Maximum value (999999999)
      var randomNumber = Math.floor(Math.random() * (max - min + 1)) + min;
    
      // Display the random number in the user_pin field
      user_pin.val(randomNumber);
    
      // Cancel button functionality
      cancelBtn.click(function (event) {
        event.preventDefault();
        user_pass.prop("disabled", true).val('');
        showHideBtn.hide();
        cancelBtn.hide();
        user_pass.val(user_pass_val);
      });
    });

    $(document).on("click", ".showHideBtn", function (event) {
      event.preventDefault();
      var passControl = $(this).closest('.pass-control');
      var user_pass = passControl.find('.user_pass');
      var fieldType = user_pass.attr('type');
      if (fieldType === 'password') {
        user_pass.attr('type', 'text');
        $(this).text('Hide');
      } else {
        user_pass.attr('type', 'password');
        $(this).text('Show');
      }
    });

    // Enhanced secure signature upload system
    $(document).on("click", ".educare-secure-signature-btn", function (event) {
      event.preventDefault();
      
      var clickedElement = $(this).closest('.educare-secure-signature');
      var signatureType = clickedElement.data('signature-type');
      
      // Create secure file upload dialog
      var fileInput = $('<input type="file" accept="image/jpeg,image/jpg,image/png,image/gif" style="display: none;">');
      
      fileInput.on('change', function() {
        var file = this.files[0];
        if (!file) return;
        
        // Validate file type
        var allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
        if (allowedTypes.indexOf(file.type) === -1) {
          alert('Invalid file type. Only JPG, PNG, and GIF files are allowed.');
          return;
        }
        
        // Validate file size (max 2MB)
        if (file.size > 2 * 1024 * 1024) {
          alert('File size too large. Maximum 2MB allowed.');
          return;
        }
        
        // Create FormData for secure upload
        var formData = new FormData();
        formData.append('signature_file', file);
        formData.append('action', 'educare_secure_signature_upload');
        formData.append('signature_type', signatureType);
        formData.append('nonce', educare_ajax.nonce || $('#educare_signature_nonce').val() || $('input[name="signature_nonce"]').val() || $('input[name="nonce"]').val());
        
        // Show loading state
        clickedElement.find('.signature-controls').append('<div class="upload-loading">Uploading...</div>');
        
        // Upload via AJAX
        $.ajax({
          url: educare_ajax.ajaxurl,
          type: 'POST',
          data: formData,
          processData: false,
          contentType: false,
          success: function(response) {
            if (response.success) {
              // Update signature preview
              clickedElement.find('.signature-preview').html(
                '<img src="' + response.data.url + '" alt="' + signatureType + ' Signature" style="max-width: 150px; max-height: 75px; border: 1px solid #ddd;">'
              );
              
              // Update hidden input with secure file reference
              clickedElement.find('.signature-input').val(response.data.url);
              
              alert('Signature uploaded successfully!');
            } else {
              alert('Upload failed: ' + (response.data || 'Unknown error'));
            }
          },
          error: function() {
            alert('Upload failed: Network error');
          },
          complete: function() {
            clickedElement.find('.upload-loading').remove();
          }
        });
      });
      
      // Trigger file selection
      fileInput.click();
    });

    // Media library picker for banner logos, card background, and other .getAttachment fields.
    // Principal / master-mistress signatures use .educare-secure-signature-btn (separate handler above).
    $(document).on("click", ".attachmentInput", function (event) {
      event.preventDefault();

      var clickedElement = $(this).parents('.getAttachment');

      // Open the WordPress media library dialog box
      wp.media.editor.open();

      // Override the "send" function of the media frame
      wp.media.editor.send.attachment = function (props, attachment) {
        // Set the selected attachment ID as the value of the clicked element
        // console.log(attachment);
        $(this).html(attachment.title);
        clickedElement.children('.attachmentPreview').html('<div class="attachmentImg"><img src="' + attachment.url + '"></div>');
        clickedElement.children('input').val(attachment.id);

        // Restore the default "send" function for future use
        wp.media.editor.send.attachment = sendAttachment;
      };

      // Store the default "send" function for future use
      var sendAttachment = wp.media.editor.send.attachment;
    });

    // Enhanced signature removal
    $(document).on("click", ".educare-signature-remove", function (event) {
      event.preventDefault();
      
      if (!confirm('Are you sure you want to remove this signature?')) {
        return;
      }
      
      var clickedElement = $(this).closest('.educare-secure-signature');
      
      // Clear signature preview and input
      clickedElement.find('.signature-preview').html('');
      clickedElement.find('.signature-input').val('');
      
      // Optional: Delete file from server via AJAX
      // This can be implemented if you want to immediately remove files from server
    });

    // Legacy signature removal
    $(document).on("click", ".attachmentRemove", function (event) {
      event.preventDefault();
      var clickedElement = $(this).parents('.getAttachment');
      clickedElement.children('.attachmentPreview').html('');
      clickedElement.children('input').val('');
    });
  }
  // TemplateForm functionality callback
  educareTemplateFormPage();

  // Individual student publish functionality
  function educareIndividualPublish() {
    $(document).on("click", ".publish-single", function (event) {
      event.preventDefault();
      event.stopPropagation();
      
      var $button = $(this);
      var originalText = $button.text();
      var studentId = $button.data('student-id');
      var rollNo = $button.data('roll-no');
      var regiNo = $button.data('regi-no');
      var classVal = $button.data('class');
      var exam = $button.data('exam');
      var year = $button.data('year');
      var subject = $button.data('subject');
      var group = $button.data('group') || '';
      
      // Disable button and show loading
      $button.prop('disabled', true).text('Publishing...');
      
      // Check if educareAjax is available
      if (typeof educareAjax === 'undefined') {
        alert('Error: AJAX configuration not found. Please refresh the page.');
        $button.prop('disabled', false).text(originalText);
        return;
      }
      
      // Make AJAX request
      $.ajax({
        url: educareAjax.url,
        type: 'POST',
        dataType: 'json',
        data: {
          action: 'educare_publish_single_student',
          student_id: studentId,
          roll_no: rollNo,
          regi_no: regiNo,
          class: classVal,
          exam: exam,
          year: year,
          subject: subject,
          group: group,
          nonce: educareAjax.nonce
        },
        success: function(response) {
          if (response && response.success) {
            // Update button to show published state
            $button.removeClass('publish-single').addClass('published');
            $button.data('status', 'published');
            $button.text('Published');
            
            // Show success message
            var $row = $button.closest('tr');
            var $notice = $('<div class="notice notice-success is-dismissible inline" style="margin: 5px 0;"><p>' + (response.data.message || 'Student published successfully.') + '</p><button type="button" class="notice-dismiss"><span class="screen-reader-text">Dismiss this notice.</span></button></div>');
            $row.after($notice);
            
            // Auto-dismiss notice after 3 seconds
            setTimeout(function() {
              $notice.fadeOut(function() {
                $(this).remove();
              });
            }, 3000);
            
            // Handle notice dismiss button
            $notice.find('.notice-dismiss').on('click', function() {
              $notice.fadeOut(function() {
                $(this).remove();
              });
            });
          } else {
            // Show error message
            var errorMsg = response && response.data && response.data.message ? response.data.message : 'Failed to publish student.';
            alert(errorMsg);
            $button.prop('disabled', false).text(originalText);
          }
        },
        error: function(xhr, status, error) {
          var errorMsg = 'Error publishing student: ' + error;
          if (xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) {
            errorMsg = xhr.responseJSON.data.message;
          }
          alert(errorMsg);
          $button.prop('disabled', false).text(originalText);
        }
      });
    });
  }
  
  // Initialize individual publish functionality
  educareIndividualPublish();

  // Publish all subjects for a student functionality
  function educarePublishAllSubjects() {
    $(document).on("click", ".publish-all", function (event) {
      event.preventDefault();
      event.stopPropagation();
      
      var $button = $(this);
      var originalText = $button.text();
      var studentId = $button.data('student-id');
      var rollNo = $button.data('roll-no');
      var regiNo = $button.data('regi-no');
      var classVal = $button.data('class');
      var exam = $button.data('exam');
      var year = $button.data('year');
      var group = $button.data('group') || '';
      
      // Confirm action
      if (!confirm('Are you sure you want to publish all subjects for this student?')) {
        return;
      }
      
      // Disable button and show loading
      $button.prop('disabled', true).text('Publishing...');
      
      // Check if educareAjax is available
      if (typeof educareAjax === 'undefined') {
        alert('Error: AJAX configuration not found. Please refresh the page.');
        $button.prop('disabled', false).text(originalText);
        return;
      }
      
      // Make AJAX request
      $.ajax({
        url: educareAjax.url,
        type: 'POST',
        dataType: 'json',
        data: {
          action: 'educare_publish_all_student_subjects',
          student_id: studentId,
          roll_no: rollNo,
          regi_no: regiNo,
          class: classVal,
          exam: exam,
          year: year,
          group: group,
          nonce: educareAjax.nonce
        },
        success: function(response) {
          if (response && response.success) {
            // Update button to show published state
            $button.removeClass('publish-all').addClass('published');
            $button.data('status', 'published');
            $button.text('All Published');
            
            // Update all individual subject publish buttons in this student's section
            var $studentSection = $button.closest('.educare-marks');
            $studentSection.find('.publish-single').each(function() {
              var $subjBtn = $(this);
              $subjBtn.removeClass('publish-single').addClass('published');
              $subjBtn.data('status', 'published');
              $subjBtn.text('Published');
            });
            
            // Show success message
            var $row = $button.closest('tr');
            var $notice = $('<div class="notice notice-success is-dismissible inline" style="margin: 5px 0;"><p>' + (response.data.message || 'All subjects published successfully.') + '</p><button type="button" class="notice-dismiss"><span class="screen-reader-text">Dismiss this notice.</span></button></div>');
            $row.after($notice);
            
            // Auto-dismiss notice after 5 seconds
            setTimeout(function() {
              $notice.fadeOut(function() {
                $(this).remove();
              });
            }, 5000);
            
            // Handle notice dismiss button
            $notice.find('.notice-dismiss').on('click', function() {
              $notice.fadeOut(function() {
                $(this).remove();
              });
            });
          } else {
            // Show error message
            var errorMsg = response && response.data && response.data.message ? response.data.message : 'Failed to publish all subjects.';
            alert(errorMsg);
            $button.prop('disabled', false).text(originalText);
          }
        },
        error: function(xhr, status, error) {
          var errorMsg = 'Error publishing all subjects: ' + error;
          if (xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) {
            errorMsg = xhr.responseJSON.data.message;
          }
          alert(errorMsg);
          $button.prop('disabled', false).text(originalText);
        }
      });
    });
  }
  
  // Initialize publish all functionality
  educarePublishAllSubjects();

  // // demo structure functionality
  // function educareDemoStructurePage() {

  // }
  // // demo structure functionality callback
  // educareDemoStructurePage();

});


// === With Pure JavaScript ===

function add(form) {
  var type = form.type.value;
  var field = form.field.value;
  if (field) {
    form.Extra_field.value = type + " " + field;
  }
}

function clearFormData(myForm) {
  var form = document.getElementById(myForm);
  var formElements = form.elements;

  for (var i = 0; i < formElements.length; i++) {
    var element = formElements[i];

    // Exclude buttons from clearing
    if (element.type !== "button" && element.type !== "submit") {
      // Clear input fields and textareas
      if (element.tagName === "INPUT" || element.tagName === "TEXTAREA") {
        element.value = "";
      }
      // Clear selected radio buttons
      if (element.type === "radio") {
        element.checked = false;
      }
      // Clear selected checkboxes
      if (element.type === "checkbox") {
        element.checked = false;
      }
      // Handle select elements (dropdowns)
      if (element.tagName === "SELECT") {
        element.selectedIndex = 0;
      }
    }
  }
}

// Remove "Auto-fill Previous Terms" tab if it exists
jQuery(document).ready(function($) {
	// Remove any tab with "Auto-fill Previous Terms" text
	$('.tab_management .tablinks').each(function() {
		var tabText = $(this).find('span').text();
		if (tabText.toLowerCase().includes('auto-fill') || tabText.toLowerCase().includes('previous terms')) {
			$(this).remove();
		}
	});
	
	// Also check for any tab with auto-fill in the ID
	$('.tab_management .tablinks').each(function() {
		var tabId = $(this).attr('id');
		if (tabId && (tabId.toLowerCase().includes('auto') || tabId.toLowerCase().includes('fill') || tabId.toLowerCase().includes('previous'))) {
			$(this).remove();
		}
	});
});