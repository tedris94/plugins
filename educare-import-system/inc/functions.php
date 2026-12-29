<?php
// Prevent direct access to the file
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}



/**
 * ### Educare enqueue style & javascript
 * 
 * Load CSS, JS to specific pages from created menu and submenu ( only for Educare pages )
 * 
 * @since 1.0.0
 * @last-update 1.0.0
 * 
 * @param mixed $hook
 * @return void
 */
function educare_import_system_enqueue_styles( $hook) {
  // globalize educare main menu and sub menu '$educare_slug_hook'
  global $educare_main_menu, $educare_slug_hook;
  // add main (main menu) page
  array_push($educare_slug_hook, $educare_main_menu);

  // ignore educare style and script if not a educare page
  if ( !in_array($hook, $educare_slug_hook) ) {
    return;
  }

  // Educare stylesheet
  wp_enqueue_style('educare-import-system', EDUCARE_IMPORT_SYSTEM_URL.'assets/css/style.css');
  // JavaScript link
  wp_enqueue_script('educare-import-system', EDUCARE_IMPORT_SYSTEM_URL.'assets/js/educare-import-system.js', array('educare-admin'), '1.0', true);
}

add_action( 'admin_enqueue_scripts', 'educare_import_system_enqueue_styles');

/**
 * Exports student data into an Excel spreadsheet.
 *
 * @since 1.0.0
 *  @last-update 1.0.0
 * 
 * @param array $data  An array containing student, teachers or results data organized by categories (Student Info, Details, Subject, Rattings, remarks).
 * @param string $roles The roles associated with the exported data (e.g., student, teachers, results).
 *
 * @return void The function generates and saves an Excel spreadsheet with the provided student data.
 */
function educare_export_data($data, $roles) {
  if ($data) {
    // Include the PHPExcel library
    // require_once(EDUCARE_INC.'support/Classes/PHPExcel.php');
    require_once(EDUCARE_IMPORT_SYSTEM.'support/PHPExcel/PHPExcel.php');
    $objPHPExcel = new PHPExcel();

    // Set the active sheet
    $objPHPExcel->setActiveSheetIndex(0);
    $sheet = $objPHPExcel->getActiveSheet();

    // Set border style and fill color
    $outsideBorder = array(
      'borders' => array(
          'outline' => array(
            'style' => PHPExcel_Style_Border::BORDER_THIN,
            'color' => array('rgb' => '000000'),
          ),
      ),
    );
    $borderStyle = array(
      'borders' => array(
          'outline' => array(
            'style' => PHPExcel_Style_Border::BORDER_THIN,
            'color' => array('rgb' => '333333'),
          ),
      ),
    );
    $fillColor = array(
      'fill' => array(
        'type' => PHPExcel_Style_Fill::FILL_SOLID,
        'color' => array('rgb' => '333333'),
      ),
      'font' => array(
        'color' => array('rgb' => 'FFFFFF'),
      ),
    );
    $subFillColor = array(
      'fill' => array(
        'type' => PHPExcel_Style_Fill::FILL_SOLID,
        'color' => array('rgb' => 'CCCCCC'),
      ),
      'font' => array(
        'color' => array('rgb' => '333333'),
      ),
    );

    $row = $row_right = $i = 1;
    $total_data = count($data);

    // Loop through each student data
    foreach ($data as $student) {
      $student_no = $i++;
      $student_border = 'E';
      foreach ($student as $key => $details) {
        // Handle Student Info
        if ($key == 'Student Info') {
          // Set the student Student Info captions
          $sheet->setCellValue('A' . $row, 'Student Info')->getStyle('A' . $row)->applyFromArray($fillColor)->getFont()->setBold(true);
          // Merge cells for the caption
          $sheet->mergeCells('A' . $row . ':B' . $row);
          $student_begin = $row++;

          foreach ($details as $field => $value) {
            // Set demo value
            if ($field === 'Name') {
              $value = sanitize_text_field( 'Name ' . $student_no );
            }
            if ($field === 'Roll_No') {
              $value = sanitize_text_field( rand(1000, 2000) );
            }
            if ($field === 'Regi_No') {
              $value = sanitize_text_field( rand(3000, 400000) );
            }

            $sheet->setCellValue('A' . $row, $field)->getStyle('A' . $row)->getFont()->setBold(true);
            $sheet->setCellValue('B' . $row, $value);
            $sheet->getStyle('A' . $row . ':B' . $row)->applyFromArray($borderStyle);
            // Text align left
            $sheet->getStyle('A' . $row . ':B' . $row)->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_LEFT);
            $row++;
          }
        }

        // Handle Details
        if ($key == 'Details') {
          // Set the student Details captions
          $sheet->setCellValue('D' . $row_right, 'Details')->getStyle('D' . $row_right)->applyFromArray($fillColor)->getFont()->setBold(true);
          $sheet->mergeCells('D' . $row_right . ':E' . $row_right);
          
          // Always add Others section for student roles (not results) at the same row
          if ($roles != 'results') {
            $sheet->setCellValue('G' . $row_right, 'Others')->getStyle('G' . $row_right)->applyFromArray($fillColor)->getFont()->setBold(true);
            $sheet->mergeCells('G' . $row_right . ':H' . $row_right);
          }
          
          $row_right++;
          
          foreach ($details as $field => $value) {
            $sheet->setCellValue('D' . $row_right, $field)->getStyle('D' . $row_right)->getFont()->setBold(true);
            $sheet->setCellValue('E' . $row_right, $value);
            $sheet->getStyle('D' . $row_right . ':E' . $row_right)->applyFromArray($borderStyle);
            $row_right++;
          }
          
          // Add Photos field in Others section for student roles
          if ($roles != 'results') {
            // Go back to add Photos field at the correct position
            $photos_row = $row_right - count($details);
            $sheet->setCellValue('G' . $photos_row, 'Photos')->getStyle('G' . $photos_row)->getFont()->setBold(true);
            $sheet->setCellValue('H' . $photos_row, 'student' . $student_no . '.jpg');
            $sheet->getStyle('G' . $photos_row . ':H' . $photos_row)->applyFromArray($borderStyle);
            
            // Update student border to include Others section
            if ($student_border < 'H') {
              $student_border = 'H';
            }
          }
        }

        // Handle Others (Photo)
        if ($key == 'Others') {
          // Set the student Others captions
          $sheet->setCellValue('G' . $row_right, 'Others')->getStyle('G' . $row_right)->applyFromArray($fillColor)->getFont()->setBold(true);
          $sheet->mergeCells('G' . $row_right . ':H' . $row_right);
          $row_right++;
          
          foreach ($details as $field => $value) {
            $sheet->setCellValue('G' . $row_right, $field)->getStyle('G' . $row_right)->getFont()->setBold(true);
            $sheet->setCellValue('H' . $row_right, $value);
            $sheet->getStyle('G' . $row_right . ':H' . $row_right)->applyFromArray($borderStyle);
            $row_right++;
          }
        }

      }

      // Continue with other sections
      foreach ($student as $key => $details) {
        // Handle Subject
        if ($key == 'Subject') {
          // Add spacing between Details and subjects
          if ($row++ < $row_right) {
            $row = 1 + $row_right;
          }

          // Set the grade sheet
          $int_columns = $columns = 'A';
          $sheet->setCellValue($int_columns . $row, 'Grade Sheet')->getStyle($int_columns . $row)->applyFromArray($fillColor)->getFont()->setBold(true);
          $head_row = $row;
          $row++;

          $sheet->setCellValue($columns . $row, 'Subject')->getStyle($columns . $row)->applyFromArray($subFillColor)->getFont()->setBold(true);

          // Dynamicaly get marks terms
          foreach ($details as $subject => $marks) {
            foreach ($marks as $label => $value) {
              $columns++;
              $sheet->setCellValue($columns . $row, $label)->getStyle($columns . $row)->applyFromArray($subFillColor)->getFont()->setBold(true);
            }

            $row++;
            break;
          }

          // Merge head (Grade Sheet)
          $student_border = $columns;
          $sheet->mergeCells($int_columns . $head_row . ':' .$columns . $head_row);

          // Set the subject data
          foreach ($details as $subject => $marks) {
            $sheet->setCellValue($int_columns . $row, $subject);
            $sheet->getStyle($int_columns . $row . ':' . $columns . $row)->applyFromArray($borderStyle);

            $col = $int_columns;
            $col++;
            foreach ($marks as $mark) {
              $sheet->setCellValue($col . $row, $mark);
              $col++;
            }

            $row++;
          }

          $row_right = 1 + $row;
        }
        
        if ($key == 'Rattings') {
          $row++; // Add spacing between Subjects and Rattings
          // Set the student Student Info captions
          $sheet->setCellValue('A' . $row, 'Rattings')->getStyle('A' . $row)->applyFromArray($fillColor)->getFont()->setBold(true);
          // Merge cells for the caption
          $sheet->mergeCells('A' . $row . ':B' . $row);
          $row++;

          foreach ($details as $rattings => $value) {
            $sheet->setCellValue('A' . $row, $rattings)->getStyle('A' . $row)->applyFromArray($fillColor)->applyFromArray($subFillColor)->getFont()->setBold(true);
            $sheet->mergeCells('A' . $row . ':B' . $row);
            $row++;


            foreach ($value as $term => $scal) {
              $sheet->setCellValue('A' . $row, $term)->getStyle('A' . $row)->getFont()->setBold(true);
              $sheet->setCellValue('B' . $row, $scal);
              $sheet->getStyle('A' . $row . ':B' . $row)->applyFromArray($borderStyle);
              $row++;
            }
            
          }

        }

        if ($key == 'remarks') {
          // Set the student Student Info captions
          $sheet->setCellValue('D' . $row_right, 'remarks')->getStyle('D' . $row_right)->applyFromArray($fillColor)->getFont()->setBold(true);
          // Merge cells for the caption
          $sheet->mergeCells('D' . $row_right . ':E' . $row_right);
          $row_right++;

          foreach ($details as $remarks => $value) {
            $sheet->setCellValue('D' . $row_right, $remarks)->getStyle('D' . $row_right)->applyFromArray($fillColor)->applyFromArray($subFillColor)->getFont()->setBold(true);
            $sheet->mergeCells('D' . $row_right . ':E' . $row_right);
            $row_right++;


            foreach ($value as $term => $scal) {
              $sheet->setCellValue('D' . $row_right, $term)->getStyle('D' . $row_right)->getFont()->setBold(true);
              $sheet->setCellValue('B' . $row_right, $scal);
              $sheet->getStyle('D' . $row_right . ':E' . $row_right)->applyFromArray($borderStyle);
              $row_right++;
            }
            
          }

          // Add spacing between Details and subjects
          if ($row < $row_right) {
            $row = $row_right;
          }
        }

      }

      if ($student_border < 'E') {
        $student_border = 'E';
      }

      // Add student border box
      $sheet->getStyle('A' . $student_begin . ':' . $student_border . $row-1)->applyFromArray($outsideBorder);

      // Add spacing between students
      $row += 3;
      $row_right = $row;
    }

    // Set the column widths
    $sheet->getColumnDimension('A')->setWidth(20);
    $sheet->getColumnDimension('B')->setWidth(15);
    $sheet->getColumnDimension('D')->setWidth(20);
    $sheet->getColumnDimension('E')->setWidth(15);

    // Save the spreadsheet
    $objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel2007');
    $objWriter->save(EDUCARE_IMPORT_SYSTEM.'assets/demo-files/demo-file-for-'.esc_attr($roles).'.xlsx');

    // Download the spreadsheet
    // $objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel2007');
    // header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    // header('Content-Disposition: attachment;filename="student_data1.xlsx"');
    // header('Cache-Control: max-age=0');
    // $objWriter->save('php://output');
    // exit;
  }
}



/* * */


/**
 * Imports student data from an Excel spreadsheet.
 * 
 * @since 1.0.0
 * @last-update 1.0.0
 *
 * @param string $roles The roles associated with the imported data (e.g., student roles).
 *
 * @return void The function imports and processes student data from the uploaded Excel spreadsheet.
 */
function educare_import_data($roles = 'results') {
  
  // Suppress deprecation warnings for PHPExcel compatibility
  $old_error_reporting = error_reporting();
  error_reporting($old_error_reporting & ~E_DEPRECATED);
  
  // Include the PHPExcel library
  require_once(EDUCARE_IMPORT_SYSTEM.'support/PHPExcel/PHPExcel.php');
  
  if(isset($_POST['import_data'])) {
    // Verify the nonce to ensure the request originated from the expected source
    educare_verify_nonce('educare_import_data');

    // Check if a file is chosen
    if ($_FILES['xlsx_file']['name']) {
      $extension = pathinfo($_FILES['xlsx_file']['name'], PATHINFO_EXTENSION);

      // check file extension
      if ($extension == 'xlsx' or $extension == 'xlsm' or $extension == 'xls') {
        // Check if a file is uploaded
        if(isset($_FILES['xlsx_file']) && $_FILES['xlsx_file']['error'] === UPLOAD_ERR_OK) {
          $tmpFilePath = $_FILES['xlsx_file']['tmp_name'];

          // Load the Excel file
          $objPHPExcel = PHPExcel_IOFactory::load($tmpFilePath);

          // Get the active sheet
          $sheet = $objPHPExcel->getActiveSheet();

          // Initialize the student data array
          $data = array();
          $student_id = 0;

          $row = 1;
          $row_right = 1;
          // Loop through each row of the sheet
          while ($sheet->getCell('A' . $row)->getValue() !== null) {
            // Check if it's a "Student Info" section
            if ($sheet->getCell('A' . $row)->getValue() == 'Student Info') {
              $student_info = array();

              // Get the student info data
              $row++;
              // $sheet->getCell('A' . $row)->getValue() !== 'Grade Sheet'
              while (!$sheet->getCell('A' . $row)->isInMergeRange()) {
                $field = $sheet->getCell('A' . $row)->getValue();
                $value = $sheet->getCell('B' . $row)->getValue();

                if ($field) {
                  $student_info[$field] = $value;
                }

                $row++;
              }

              // Add the student info to the student data array
              $data[$student_id]['default'] = $student_info;
            }

            // Check if it's a "Details" section
            if ($sheet->getCell('D' . $row_right)->getValue() == 'Details') {
              $details = array();
              $details_start_row = $row_right;

              // Get the details data
              $row_right++;

              // while ($sheet->getCell('D' . $row_right)->getValue() !== null && $sheet->getCell('D' . $row_right)->getValue() !== 'Grade Sheet') {
              while (!$sheet->getCell('A' . $row_right)->isInMergeRange()) {
                $field = $sheet->getCell('D' . $row_right)->getValue();
                $value = $sheet->getCell('E' . $row_right)->getValue();

                if ($field) {
                  $details[$field] = $value;
                }
                
                $row_right++;
              }

              // Add the details to the student data array
              $data[$student_id]['Details'] = $details;
              
              // Reset row position to check for Others section at the same level as Details
              $others_check_row = $details_start_row;
            }

            // Check if it's an "Others" section (at the same row level as Details header)
            $others_check_row = isset($others_check_row) ? $others_check_row : $row_right;
            if ($sheet->getCell('G' . $others_check_row)->getValue() == 'Others') {
              $others = array();

              // Get the others data (start from row after Others header)
              $others_data_row = $others_check_row + 1;

              // Fixed: Check if there's data in column G, not column A merge status
              while ($sheet->getCell('G' . $others_data_row)->getValue() !== null && $sheet->getCell('G' . $others_data_row)->getValue() !== '') {
                $field = $sheet->getCell('G' . $others_data_row)->getValue();
                $value = $sheet->getCell('H' . $others_data_row)->getValue();

                if ($field) {
                  $others[$field] = $value;
                }
                
                $others_data_row++;
              }

              // Add the others to the student data array
              $data[$student_id]['Others'] = $others;
              
              // Check specifically for Photos field
              if (isset($others['Photos'])) {
                // Photos field found
              } else {
                // Photos field not found
              }
            }

            // Get spacing between sections
            $row++;

            // Check if it's a "Subject" section
            if ($sheet->getCell('A' . $row)->getValue() == 'Subject') {
              $int_row = $row;
              
              while ($sheet->getCell('A' . $row)->getValue() !== null) {
                $row++;
                $int_columns = $columns = 'A'; $columns++;
                $sub = $sheet->getCell($int_columns . $row)->getValue();

                if ($sub) {
                  while ($sheet->getCell($columns . $int_row)->getValue() !== null) {
                    $col = $columns++;
                    // $terms[$sub][] = $sheet->getCell($col . $row)->getValue();
                    $term_key = $sheet->getCell($col . $int_row)->getValue();
                    $data[$student_id]['Subject'][0][$sub][$term_key] = $sheet->getCell($col . $row)->getValue();
                  }
                }
                
              }

              // // Add spacing between students
              // $row += 3;
              // $row_right = $row;
              // // Move to the next student
              // $student_id++;
              $row_right = $row;
            }

            if ($roles == 'results' && educare_check_status('rattings_system') == 'checked') {
              $Rattings = educare_check_settings('Rattings');

              if ($Rattings) {
                // Get spacing between sections
                $row++;

                if ($sheet->getCell('A' . $row)->getValue() == 'Rattings') {
                  $row++;
                  
                  while ($sheet->getCell('A' . $row)->getValue() !== null) {
                    if ($sheet->getCell('A' . $row)->isInMergeRange()) {
                      $key = $sheet->getCell('A' . $row)->getValue();
                    } else {
                      $field = $sheet->getCell('A' . $row)->getValue();
                      $value = $sheet->getCell('B' . $row)->getValue();

                      $data[$student_id]['Others']['Rattings'][$key][$field] = $value;
                    }

                    $row++;
                  }
                }

              }
            }


            if ($roles == 'results' && educare_check_status('remarks') == 'checked') {
              $row_right++;

              // Check if it's a "remarks" section
              if ($sheet->getCell('D' . $row_right)->getValue() == 'remarks') {
                $remarks = array();

                // Get the remarks data
                $row_right++;

                while ($sheet->getCell('D' . $row_right)->getValue() !== null) {
                  if ($sheet->getCell('D' . $row_right)->isInMergeRange()) {
                    $key = $sheet->getCell('D' . $row_right)->getValue();
                  } else {
                    $field = $sheet->getCell('D' . $row_right)->getValue();
                    $value = $sheet->getCell('E' . $row_right)->getValue();

                    $data[$student_id]['Others']['remarks'][$key][$field] = $value;
                  }
                  
                  $row_right++;
                }

              }

              if ($row < $row_right) {
                $row = $row_right;
              }
            }

            // Add spacing between students
            $row += 3;
            $row_right = $row;
            // Move to the next student
            $student_id++;

          }

          // Print the converted student data array
          // print_r($data);
          // echo '<pre>';
          // print_r($data);
          // echo '</pre>';

          if ($data) {
            $status = array (
              'total' => count($data),
              'success' => 0,
              'exist' => 0,
              'error' => 0,
              'empty' => 0,
              'error_creating_user' => 0,
            );
            $i = 1;

            // Process uploaded ZIP file once for all students
            $zip_photos = array();
            
            if (isset($_FILES['photos_zip']) && $_FILES['photos_zip']['error'] === UPLOAD_ERR_OK) {
              $zip_photos = educare_process_photo_zip($_FILES['photos_zip']['tmp_name']);
            }

            foreach ($data as $data_key => $import) {
              $i++;
              // Clean Post data
              $_POST = array();
              $_POST['roles'] = $roles;

              foreach ($import as $key => $value) {
                $_POST[$key] = $value;
                // Remove faced data to improve speed!
                unset($import[$key]);
              }

              // Keep original password (username) for imported users
              // Students will be asked to reset to more secure passwords upon first login
              if (educare_check_status('user_profiles') == 'checked' && $roles != 'results') {
                // Use the username as password (original behavior)
                if (isset($_POST['default']['user_login']) && !isset($_POST['default']['user_pass'])) {
                  $_POST['default']['user_pass'] = $_POST['default']['user_login'];
                }
                
                // Check for duplicate users before processing
                if (isset($_POST['default']['user_email']) && email_exists($_POST['default']['user_email'])) {
                  $mapped_status = 'exist';
                  if (key_exists($mapped_status, $status)) {
                    $status[$mapped_status] = $status[$mapped_status] + 1;
                  }
                  continue; // Skip this student
                }
                
                if (isset($_POST['default']['user_login']) && username_exists($_POST['default']['user_login'])) {
                  $mapped_status = 'exist';
                  if (key_exists($mapped_status, $status)) {
                    $status[$mapped_status] = $status[$mapped_status] + 1;
                  }
                  continue; // Skip this student
                }
              }

              // Check specifically for Photos field
              if (isset($_POST['Others']['Photos'])) {
                // Photos field found
              } else {
                // Photos field not found
              }
              
              // Process photo data if available
              $photo_url = '';
              if (isset($_POST['Others']['Photos']) && !empty($_POST['Others']['Photos'])) {
                // Get student info for photo processing
                $student_name = isset($_POST['default']['Name']) ? $_POST['default']['Name'] : 'Student';
                $student_id = isset($_POST['default']['Roll_No']) ? $_POST['default']['Roll_No'] : rand(1000, 9999);
                
                // Handle photo import (using pre-processed ZIP photos)
                $photo_url = educare_import_handle_photos($_POST['Others']['Photos'], $student_id, $student_name, $zip_photos);
              } else {
                // No photo data found for this student
              }

              // Set the processed photo URL (don't save empty strings)
              if ($photo_url) {
                $_POST['Others']['Photos'] = $photo_url;
              } else {
                // Don't set Photos field if no photo was processed
                // This way the database won't have {"Photos":""} entries
                unset($_POST['Others']['Photos']);
              }
              $_POST['crud'] = 'crud';

              $import_data = educare_crud_data_new(true);
              
              // Ensure we have a valid status response
              if (empty($import_data) || !is_string($import_data)) {
                $import_data = 'error';
              }
              
              // Map common return values to expected status keys
              $status_mapping = array(
                'success' => 'success',
                'exist' => 'exist', 
                'error' => 'error',
                'empty' => 'empty',
                'error_creating_user' => 'error_creating_user',
                '1' => 'success', // Sometimes returns '1' for success
                'true' => 'success', // Sometimes returns 'true' for success
                '' => 'error', // Empty response = error
                'false' => 'error' // False response = error
              );
              
              // Use mapped status or default to error
              $mapped_status = isset($status_mapping[$import_data]) ? $status_mapping[$import_data] : 'error';
              
              if (key_exists($mapped_status, $status)) {
                $status[$mapped_status] = $status[$mapped_status] + 1;
              } else {
                $status['error'] = $status['error'] + 1;
              }
              // Remove faced data to improve speed!
              unset($data[$data_key]);
            }

            $user_can_login = educare_check_status('user_profiles');
            
            if ($roles == 'results' || $user_can_login != 'checked') {
              unset($status['error_creating_user']);
            }

            $msgs = '';

            foreach ($status as $key => $value) {
              if ($key == 'total') {
                $class = 'total';
              } elseif ($key == 'success') {
                $class = 'success';
              } else {
                if ($value) {
                  $class = 'error';
                } else {
                  $class = '';
                }
                
              }

              $msgs .= '<p class="'.esc_attr($class).'">'.esc_html(str_replace('_', ' ', ucfirst($key))).': <b>'.esc_html($value).'</b></p>';
            }
            
            echo educare_show_msg($msgs);

            if (isset($status['empty']) && $status['empty'] > 0 ) {
              $required_fields = educare_required_fields($roles);

              $empty_msgs = '<b>Error to import '. esc_html($status['empty']) . ' ' . $roles . ':</b> Because, one or more of their required fields ('.esc_html(implode(', ', $required_fields)).') are empty';

              if (key_exists('error_creating_user', $status)) {
                $empty_msgs .= ' Currently Educare settings allow user login (profiles) system. And you are tyring to import ' . $roles . ' without - User login (name), Email and Password. Please note, when you try to import students and teachers from the demo file, you will need to input these fields manually. Otherwise, you can disable <a href="/wp-admin/admin.php?page=educare-settings&menu=Security" target="_blank">User Profiles</a> from Educare settings to resolve this issue.';
              }
              
              echo educare_show_msg($empty_msgs, false);
            }

            // Show password notice for imported users
            if (educare_check_status('user_profiles') == 'checked' && $roles != 'results' && $status['success'] > 0) {
              echo educare_show_msg('<b>Password Notice:</b> Users have been imported with their username as the initial password. Students should change their passwords to more secure ones upon first login using the "Forgot Password" feature.', false);
            }
          }
        } else {
          // notify users if empty files or invalid extension
          echo educare_show_msg('File not upload yet');
        }
      } else {
        echo educare_show_msg('The file extension is not valid. To import the data, you need to use Excel files with either <b>.xlsx</b>, <b>.xlsm</b> or <b>.xls</b> extension. Please select a file with one of these extensions.', false);
      }

    } else {
      echo educare_show_msg('No file chosen! Please select a files', false);
    }
      } else {
      // import_data POST not set
    }

  // Handle photo-only import (no Excel file needed)
  if (isset($_POST['photo_only_import'])) {
    // Verify the nonce to ensure the request originated from the expected source
    educare_verify_nonce('educare_photo_only_import');

    $msgs = '';
    $status = array(
      'total' => 0,
      'updated' => 0,
      'not_found' => 0,
      'failed' => 0
    );

    // Validate match_by option
    $match_by = isset($_POST['match_by']) ? sanitize_text_field($_POST['match_by']) : 'Regi_No';
    if (!in_array($match_by, array('Regi_No', 'Roll_No'), true)) {
      $match_by = 'Regi_No';
    }

    // Ensure a photos ZIP file was uploaded
    if (isset($_FILES['photos_zip_only']) && $_FILES['photos_zip_only']['error'] === UPLOAD_ERR_OK) {
      $zip_photos = educare_process_photo_zip($_FILES['photos_zip_only']['tmp_name']);
      $status['total'] = count($zip_photos);

      if (!empty($zip_photos)) {
        global $wpdb;
        // Prepare students table name
        $students_table = $wpdb->prefix . EDUCARE_PREFIX . 'students';

        // Determine current user's school for scoping (consistent with CRUD handling)
        $user_school = '';
        if (current_user_can('administrator')) {
          // Admins may operate across schools; if a specific school is set in POST, use it
          if (isset($_POST['photo_only_school']) && $_POST['photo_only_school'] !== '') {
            $user_school = sanitize_text_field($_POST['photo_only_school']);
          }
        } else {
          $user_school = get_user_meta(get_current_user_id(), 'School', true);
        }

        // If matching by Regi_No, pre-fetch all students and create a lookup map by last 4 digits
        // This is more efficient than querying for each photo
        $regi_lookup_map = array();
        if ($match_by === 'Regi_No') {
          $where = array();
          $params = array();
          
          if (!empty($user_school)) {
            $where[] = '`School` = %s';
            $params[] = $user_school;
          }
          $where[] = "`Regi_No` IS NOT NULL AND `Regi_No` != ''";
          
          $sql = $wpdb->prepare(
            'SELECT * FROM ' . $students_table . ' WHERE ' . implode(' AND ', $where),
            $params
          );
          $all_students = $wpdb->get_results($sql);
          
          // Create lookup map: last_4_digits => student object
          // Regi_No format: someText/SomeNumbers/last4digits
          foreach ($all_students as $student) {
            if (isset($student->Regi_No) && !empty($student->Regi_No)) {
              // Split by '/' and get the last segment (last4digits)
              $regi_parts = explode('/', $student->Regi_No);
              $last_segment = end($regi_parts);
              
              // Extract digits from the last segment (should be the last 4 digits)
              $regi_digits = preg_replace('/[^0-9]/', '', $last_segment);
              // Get last 4 digits (in case there are more than 4 digits in the last segment)
              $regi_last_four = strlen($regi_digits) >= 4 ? substr($regi_digits, -4) : $regi_digits;
              
              // Pad with leading zeros if less than 4 digits to ensure consistent matching
              $regi_last_four = str_pad($regi_last_four, 4, '0', STR_PAD_LEFT);
              
              // Store in lookup map (if multiple students have same last 4 digits, keep the first one)
              if (!isset($regi_lookup_map[$regi_last_four])) {
                $regi_lookup_map[$regi_last_four] = $student;
              }
            }
          }
        }

        foreach ($zip_photos as $zip_basename => $zip_path) {
          // Extract identifier from filename (basename without extension)
          $identifier = pathinfo($zip_basename, PATHINFO_FILENAME);
          $identifier = trim($identifier);

          // If matching by Regi_No, match by last 4 digits instead of exact match
          if ($match_by === 'Regi_No') {
            // Extract only digits from identifier and ensure it's 4 digits
            $identifier_digits = preg_replace('/[^0-9]/', '', $identifier);
            $last_four = strlen($identifier_digits) >= 4 ? substr($identifier_digits, -4) : $identifier_digits;
            
            // Pad with leading zeros to ensure consistent matching (e.g., "125" becomes "0125")
            $last_four = str_pad($last_four, 4, '0', STR_PAD_LEFT);
            
            // Look up student by last 4 digits from pre-built map
            $row = isset($regi_lookup_map[$last_four]) ? $regi_lookup_map[$last_four] : null;
          } else {
            // For Roll_No, use exact match as before
            $required = array($match_by => $identifier);
            if (!empty($user_school)) {
              $required['School'] = $user_school;
            }

            // Use core query builder
            if (function_exists('educare_get_sql_new')) {
              $sql = educare_get_sql_new('students', $required);
              $row = $wpdb->get_row($sql);
            } else {
              // Fallback direct query if helper unavailable
              $where = array("`$match_by` = %s");
              $params = array($identifier);
              if (!empty($user_school)) {
                $where[] = '`School` = %s';
                $params[] = $user_school;
              }
              $sql = $wpdb->prepare(
                'SELECT * FROM ' . $students_table . ' WHERE ' . implode(' AND ', $where) . ' LIMIT 1',
                $params
              );
              $row = $wpdb->get_row($sql);
            }
          }

          if ($row) {
            // Import photo file to uploads and get URL
            $student_id_for_name = isset($row->id) ? intval($row->id) : rand(1000, 9999);
            $student_name_for_name = isset($row->Name) ? $row->Name : 'Student';
            $photo_url = educare_import_photo_from_zip($zip_path, $student_id_for_name, $student_name_for_name);

            if ($photo_url) {
              // Merge/update Others JSON -> Photos
              $others = array();
              if (isset($row->Others) && !empty($row->Others)) {
                $decoded = json_decode($row->Others, true);
                if (is_array($decoded)) {
                  $others = $decoded;
                }
              }
              $others['Photos'] = $photo_url;

              $updated = $wpdb->update(
                $students_table,
                array('Others' => wp_json_encode($others)),
                array('id' => intval($row->id))
              );

              if ($updated !== false) {
                $status['updated'] += 1;
              } else {
                $status['failed'] += 1;
              }
            } else {
              $status['failed'] += 1;
            }
          } else {
            $status['not_found'] += 1;
          }
        }

        // Build summary message
        $msgs .= '<p class="total">Total files: <b>' . esc_html($status['total']) . '</b></p>';
        $msgs .= '<p class="success">Updated: <b>' . esc_html($status['updated']) . '</b></p>';
        $msgs .= '<p class="error">Not matched: <b>' . esc_html($status['not_found']) . '</b></p>';
        $msgs .= '<p class="error">Failed: <b>' . esc_html($status['failed']) . '</b></p>';
        echo educare_show_msg($msgs);
      } else {
        echo educare_show_msg('No valid image files found inside the uploaded ZIP.', false);
      }
    } else {
      echo educare_show_msg('No ZIP file chosen! Please select a photos ZIP file.', false);
    }
  }

  // Restore import form and photo guide
  echo educare_guide_for("Notes: Please carefully fill out all the details of your import files. If you miss one, you may have problems to import the data. So, verify the student's admission form well and then give all the details in your import files. So, don't miss all of this required or default field! (Sometimes it may be different based on Educare settings.)");
  
  // Photo import guide
  if ($roles != 'results') {
    echo educare_guide_for("
    <h3>📸 Photo Import Options:</h3>
    <p><strong>Method 1 - URLs:</strong> Add a 'Photos' column in your Excel file with image URLs (e.g., https://example.com/photo.jpg)</p>
    <p><strong>Method 2 - Filenames:</strong> Upload a ZIP file with photos below, then use filenames in the 'Photos' column (e.g., student1.jpg)</p>
    <p><strong>Method 3 - Attachment IDs:</strong> Use WordPress media library attachment IDs in the 'Photos' column</p>
    <p><strong>Method 4 - File Paths:</strong> Use full file paths in the 'Photos' column (e.g., /path/to/photo.jpg)</p>
    ", false);
  }

  ?>
  <form class="add_results" method="post" action="<?php esc_url($_SERVER['REQUEST_URI']); ?>" enctype="multipart/form-data">
    <div class="content">
      <label for="file_selector_box" class="drop-container" id="dropcontainer">
        <span class="drop-title">Drop Excel file here</span>
        <p>or</p>
        <input type="file" id="file_selector_box" name="xlsx_file" accept=".xlsx, .xlsm, .xls">
        <p>Files must be an Excel files with the extensions <b>.xlsx</b>, <b>.xlsm</b> or <b>.xls</b></p>
      </label>
      <?php if ($roles != 'results'): ?>
      <div style="margin-top: 20px; padding: 15px; border: 2px dashed #ccc; border-radius: 5px;">
        <h4>📸 Optional: Upload Student Photos (ZIP file)</h4>
        <p>If you want to import photos using filenames, upload a ZIP file containing all student photos:</p>
        <input type="file" name="photos_zip" accept=".zip" style="margin: 10px 0;">
        <p><small><strong>Note:</strong> Photo filenames in the ZIP should match the values in your Excel 'Photos' column</small></p>
      </div>
      <?php endif; ?>
      <button class="educare_button" type="submit" name="import_data"><i class="dashicons dashicons-database-import"></i> Import</button>
      <?php
      $nonce = wp_create_nonce( 'educare_import_data' );
      echo '<input type="hidden" name="nonce" value="'.esc_attr($nonce).'">';
      ?>
    </div>
  </form>

  <?php if ($roles != 'results'): ?>
  <form class="add_results" method="post" action="<?php esc_url($_SERVER['REQUEST_URI']); ?>" enctype="multipart/form-data" style="margin-top: 20px;">
    <div class="content" style="border: 2px dashed #ccc; padding: 15px; border-radius: 5px;">
      <h3>📷 Import Student Photos Only (No Excel)</h3>
      <p>Upload a ZIP containing student photos. Filenames should match either <b>Regi_No</b> or <b>Roll_No</b> of existing students.</p>
      <div style="margin: 10px 0;">
        <label for="photo_match_by"><b>Match students by</b>:</label>
        <select id="photo_match_by" name="match_by" class="form-control" style="max-width: 240px; display: inline-block; margin-left: 8px;">
          <option value="Regi_No">Regi_No</option>
          <option value="Roll_No">Roll_No</option>
        </select>
      </div>
      <div style="margin: 10px 0;">
        <input type="file" name="photos_zip_only" accept=".zip">
      </div>
      <p><small><strong>Note:</strong> The filename is matched without extension. 
      <br><strong>For Regi_No:</strong> The filename should contain the <b>last 4 digits</b> of the Regi_No (e.g., <code>0125.jpg</code> will match a student with Regi_No like <code>2023-0125</code> or <code>20240125</code>).
      <br><strong>For Roll_No:</strong> The filename should exactly match the Roll_No (e.g., <code>45.png</code> will match a student with Roll_No = <code>45</code>).</small></p>
      <button class="educare_button" type="submit" name="photo_only_import"><i class="dashicons dashicons-format-image"></i> Import Photos</button>
      <?php
        $nonce_photo = wp_create_nonce('educare_photo_only_import');
        echo '<input type="hidden" name="nonce" value="' . esc_attr($nonce_photo) . '">';
      ?>
    </div>
  </form>
  <?php endif; ?>

  <div class='demo'>
  <?php 
    echo educare_guide_for("If you don't know, how to create an import file. Don't worry! Educare will help you do this. Create and download the demo file by clicking the button below.");

    echo '<div style="display: none !important;">';
    educare_get_forms($roles);
    echo '</div>';

    // Security nonce for this form.
    $demo_nonce = wp_create_nonce( 'educare_demo_data' );
    ?>

    <!-- Default value -->
    <div class="educare_data_field">
      <div class="educareImportDemo_demo_nonce" data-value="<?php echo esc_attr($demo_nonce);?>"></div>
    </div>
    
    <div class="select add-subject">
      <div>
        <p>Total <?php echo esc_html($roles)?>:</p>
        <select id="total_demo" name="total_demo" class="form-control">
          <?php 
          for ($i=0; $i < 105; $i+=5) {
            if ($i == 0) {
              // echo '<option value="'.esc_attr( $i ).'">Head only</option>';
              continue;
            }

            echo '<option value="'.esc_attr( $i ).'">'.esc_html( $i ).'</option>';
          }
          ?>
        </select>
      </div>
    </div>
    
    <div id="demo_data"></div>
      <p><button id="download_demo" class='educare_button' title='Download Import Demo.csv Error'><i class='dashicons dashicons-download'></i> Create Demo File</button></p>
  </div>
  <?php
  
  // Restore original error reporting
  if (isset($old_error_reporting)) {
    error_reporting($old_error_reporting);
  }
}



/**
 * Generates and serves a demo Excel file for importing student data.
 *
 * @since 1.0.0
 * @last-update 1.0.0
 * 
 * @return void Generates a demo Excel file and provides a download link for it.
 */
function educare_import_demo() {
  // Verify the nonce to ensure the request originated from the expected source
  educare_verify_nonce('educare_demo_data');

  // Get and sanitize total demo count
  $total_demo = sanitize_text_field($_POST['total_demo']);

  // Parse POST data into $_POST
  wp_parse_str($_POST['form_data'], $_POST);
  $roles = sanitize_text_field($_POST['roles']);
  unset($_POST['roles'], $_POST['educare_attachment_url']);

  // Create an array to hold demo data
  $demo_data = array();

  // Populate demo data sections
  if (isset($_POST['default'])) {
    $demo_data['Student Info'] = $_POST['default'];
  }
  if (isset($_POST['Details'])) {
    $demo_data['Details'] = $_POST['Details'];
  }
  if (isset($_POST['Subject'][0])) {
    $demo_data['Subject'] = $_POST['Subject'][0];
  }
  if (isset($_POST['Others']['Rattings'])) {
    $demo_data['Rattings'] = $_POST['Others']['Rattings'];
  }
  if (isset($_POST['Others']['remarks'])) {
    $demo_data['remarks'] = $_POST['Others']['remarks'];
  }

  // Create an array of demo data for each iteration
  $demo_demo_data = array();

  for ($i = 0; $i < $total_demo; $i++) {
    $demo_demo_data[$i] = $demo_data;
  }

  // Generate and export the demo Excel file
  educare_export_data($demo_demo_data, $roles);

  // Display success message and download link
  echo educare_show_msg('Successfully generated demo file for ' . $roles . '. Total ' . $total_demo . ' ' . $roles . ' have been added to this file. You can modify or follow this file structure to create your own import files.<br><strong>Notes:</strong> This file is created based on your current settings (class templates, additional fields...). If you make any changes to the Educare (plugin) settings, this demo file may not work. For this, you need to modify or re-create this file.');

  // Escaping URL and concatenating safely
  $demoFileURL = EDUCARE_IMPORT_SYSTEM_URL . 'assets/demo-files/demo-file-for-' . esc_attr($roles) . '.xlsx';

  // Display download link
  echo '<a class="button" href="' . esc_url($demoFileURL) . '" download>Download Demo File</a>';
  die;
}

// Hook the function to an AJAX action
add_action('wp_ajax_educare_import_demo', 'educare_import_demo');

/**
 * Handle photo import for students
 * 
 * @param string $photo_data The photo data from the import
 * @param int $student_id The ID of the student
 * @param string $student_name The name of the student (for filename)
 * @param array $zip_photos Array of photos from ZIP file
 * @return string|null The attachment URL or null if no photo
 */
function educare_import_handle_photos($photo_data, $student_id, $student_name, $zip_photos = array()) {
    if (empty($photo_data)) {
        return null;
    }
    
    // Method 1: URL-based photo (starts with http:// or https://)
    if (filter_var($photo_data, FILTER_VALIDATE_URL)) {
        return educare_import_photo_from_url($photo_data, $student_id, $student_name);
    }
    
    // Method 2: Filename-based photo (from ZIP upload)
    if (!empty($zip_photos)) {
        $photo_filename = trim($photo_data);
        
        // Try exact match first
        if (isset($zip_photos[$photo_filename])) {
            return educare_import_photo_from_zip($zip_photos[$photo_filename], $student_id, $student_name);
        }
        
        // Try case-insensitive match by checking all keys
        foreach ($zip_photos as $zip_filename => $zip_path) {
            if (strtolower($zip_filename) === strtolower($photo_filename)) {
                return educare_import_photo_from_zip($zip_path, $student_id, $student_name);
            }
        }
    }
    
    // Method 3: Attachment ID (numeric value) — return the ID
    if (is_numeric($photo_data)) {
        return intval($photo_data);
    }
    
    // Method 4: File path (check if file exists on server)
    if (file_exists($photo_data)) {
        return educare_import_photo_from_path($photo_data, $student_id, $student_name);
    }
    
    return null;
}

/**
 * Import photo from URL
 */
function educare_import_photo_from_url($url, $student_id, $student_name) {
    require_once(ABSPATH . 'wp-admin/includes/media.php');
    require_once(ABSPATH . 'wp-admin/includes/file.php');
    require_once(ABSPATH . 'wp-admin/includes/image.php');
    
    $tmp = download_url($url);
    if (is_wp_error($tmp)) {
        return null;
    }
    
    $file_array = array(
        'name' => sanitize_file_name($student_name . '_photo_' . $student_id . '.jpg'),
        'tmp_name' => $tmp
    );
    
    $attachment_id = media_handle_sideload($file_array, 0);
    
    if (is_wp_error($attachment_id)) {
        @unlink($tmp);
        return null;
    }
    
    // Return attachment ID for consistency with core display helpers
    return $attachment_id;
}

/**
 * Import photo from ZIP file
 */
function educare_import_photo_from_zip($file_path, $student_id, $student_name, $unique_suffix = '') {
    // Check if the original file exists
    if (!file_exists($file_path)) {
        return null;
    }
    
    $file_info = pathinfo($file_path);
    $upload_dir = wp_upload_dir();
    
    // Create a unique filename for this student with more uniqueness
    $unique_timestamp = microtime(true) . '_' . mt_rand(1000, 9999) . '_' . uniqid();
    $final_filename = sanitize_file_name($student_name . '_photo_' . $student_id . '_' . $unique_timestamp . '.' . $file_info['extension']);
    $final_file_path = $upload_dir['path'] . '/' . $final_filename;
    
    // Get source file size for verification
    $source_size = filesize($file_path);
    
    // Copy the file directly to uploads directory (bypass WordPress media library)
    if (!copy($file_path, $final_file_path)) {
        return null;
    }
    
    // Register the copied file in the Media Library and return attachment ID
    require_once(ABSPATH . 'wp-admin/includes/image.php');
    require_once(ABSPATH . 'wp-admin/includes/file.php');
    require_once(ABSPATH . 'wp-admin/includes/media.php');

    $filetype = wp_check_filetype($final_filename, null);
    $attachment = array(
        'post_mime_type' => $filetype['type'],
        'post_title'     => sanitize_file_name($student_name . ' ' . $student_id),
        'post_content'   => '',
        'post_status'    => 'inherit'
    );

    // Insert attachment post
    $attach_id = wp_insert_attachment($attachment, $final_file_path, 0);
    if (is_wp_error($attach_id) || !$attach_id) {
        return null;
    }

    // Generate attachment metadata and update
    $attach_data = wp_generate_attachment_metadata($attach_id, $final_file_path);
    wp_update_attachment_metadata($attach_id, $attach_data);

    return $attach_id;
}

/**
 * Import photo from file path
 */
function educare_import_photo_from_path($file_path, $student_id, $student_name) {
    require_once(ABSPATH . 'wp-admin/includes/media.php');
    require_once(ABSPATH . 'wp-admin/includes/file.php');
    require_once(ABSPATH . 'wp-admin/includes/image.php');
    
    $file_info = pathinfo($file_path);
    $upload_dir = wp_upload_dir();
    $new_filename = sanitize_file_name($student_name . '_photo_' . $student_id . '.' . $file_info['extension']);
    $new_file_path = $upload_dir['path'] . '/' . $new_filename;
    
    if (copy($file_path, $new_file_path)) {
        $file_array = array(
            'name' => $new_filename,
            'tmp_name' => $new_file_path
        );
        
        $attachment_id = media_handle_sideload($file_array, 0);
        
        if (!is_wp_error($attachment_id)) {
            // Return attachment ID for consistency
            return $attachment_id;
        }
    }
    
    return null;
}

/**
 * Process uploaded ZIP file containing photos
 * 
 * @param string $zip_file_path Path to the uploaded ZIP file
 * @return array Array of photo files extracted from ZIP
 */
function educare_process_photo_zip($zip_file_path) {
    if (!class_exists('ZipArchive')) {
        return array();
    }
    
    $zip = new ZipArchive();
    $photos = array();
    
    if ($zip->open($zip_file_path) === TRUE) {
        $upload_dir = wp_upload_dir();
        $extract_path = $upload_dir['path'] . '/educare_photos_' . time() . '/';
        
        if (!file_exists($extract_path)) {
            wp_mkdir_p($extract_path);
        }
        
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $filename = $zip->getNameIndex($i);
            $file_info = pathinfo($filename);
            
            // Check if it's an image file
            if (isset($file_info['extension']) && in_array(strtolower($file_info['extension']), array('jpg', 'jpeg', 'png', 'gif', 'bmp'))) {
                $basename = basename($filename);
                
                // Create unique extraction path to prevent overwrites
                $unique_filename = microtime(true) . '_' . mt_rand(1000, 9999) . '_' . $basename;
                $extracted_path = $extract_path . $unique_filename;
                
                if (copy("zip://" . $zip_file_path . "#" . $filename, $extracted_path)) {
                    // Store ONLY the original basename (no case-insensitive duplicates)
                    $photos[$basename] = $extracted_path;
                }
            }
        }
        
        $zip->close();
    }
    
    return $photos;
}

?>
