<?php
// Prevent direct access to the file
if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Export Results Template
 * 
 * Exports a template Excel file for a selected class with existing student data
 * that subject teachers can fill with test and exam scores
 * 
 * @param string $class The class to export
 * @param string $exam Optional exam name
 * @param string $year Optional year
 * @param string $format Export format (xlsx or csv), defaults to xlsx
 * @return void
 */
function educare_export_results_template($class, $exam = '', $year = '', $format = 'xlsx') {
    global $wpdb;
    
    // Load template functions if not already loaded
    if (!function_exists('educare_checked_data')) {
        require_once(EDUCARE_TEMP.'template-functions.php');
    }
    
    $results_table = $wpdb->prefix.'educare_results';
    $students_table = $wpdb->prefix.'educare_students';
    
    // Build WHERE conditions for students table (no Exam column in students table)
    $students_where_conditions = array('Class = %s');
    $students_where_values = array($class);
    
    if (!empty($year)) {
        $students_where_conditions[] = 'Year = %s';
        $students_where_values[] = $year;
    }
    
    $students_where_clause = implode(' AND ', $students_where_conditions);
    
    // Build WHERE conditions for results table (includes Exam filter)
    $results_where_conditions = array('Class = %s');
    $results_where_values = array($class);
    
    if (!empty($year)) {
        $results_where_conditions[] = 'Year = %s';
        $results_where_values[] = $year;
    }
    
    if (!empty($exam)) {
        $results_where_conditions[] = 'Exam = %s';
        $results_where_values[] = $exam;
    }
    
    $results_where_clause = implode(' AND ', $results_where_conditions);
    
    // Get students for the class - prioritize students table to get ALL students
    // Note: Students table doesn't have Exam column, so we only filter by Class and Year
    // We want ALL students in the class/year, not just those with existing results
    $students_query = "SELECT Name, Roll_No, Regi_No, Class, Year, `Group` FROM $students_table 
                       WHERE $students_where_clause AND Status = 'publish' 
                       ORDER BY Roll_No ASC";
    
    $students = $wpdb->get_results($wpdb->prepare($students_query, $students_where_values));
    
    // If no students found in students table, try to get from results table as fallback
    // This handles cases where students might only exist in results table
    if (empty($students)) {
        // When getting from results table, don't filter by exam - get all students who have ANY results
        $fallback_where_conditions = array('Class = %s');
        $fallback_where_values = array($class);
        
        if (!empty($year)) {
            $fallback_where_conditions[] = 'Year = %s';
            $fallback_where_values[] = $year;
        }
        
        $fallback_where_clause = implode(' AND ', $fallback_where_conditions);
        
        $results_query = "SELECT DISTINCT Name, Roll_No, Regi_No, Class, Year, `Group` FROM $results_table 
                          WHERE $fallback_where_clause 
                          ORDER BY Roll_No ASC";
        $students = $wpdb->get_results($wpdb->prepare($results_query, $fallback_where_values));
    }
    
    // IMPORTANT: Do NOT filter students by exam - we want ALL students in the class
    // The exam filter is only used to determine which subjects to include, not which students
    // This allows teachers to fill in results for students who don't have results yet
    
    // If still no students found, return error
    if (empty($students)) {
        // Build error message with filter details
        $filter_details = array();
        if (!empty($class)) {
            $filter_details[] = sprintf(__('Class: %s', 'educare'), $class);
        }
        if (!empty($exam)) {
            $filter_details[] = sprintf(__('Exam: %s', 'educare'), $exam);
        }
        if (!empty($year)) {
            $filter_details[] = sprintf(__('Year: %s', 'educare'), $year);
        }
        
        $error_message = __('No students found for the selected criteria.', 'educare');
        if (!empty($filter_details)) {
            $error_message .= ' (' . implode(', ', $filter_details) . ')';
        }
        
        // Set transient for admin notice and redirect back
        set_transient('educare_export_error', $error_message, 30);
        wp_safe_redirect(admin_url('admin.php?page=educare-result-export'));
        exit;
    }
    
    // Get exam and year from first result if not provided
    // Use the same filters to get appropriate defaults
    if (empty($exam) || empty($year)) {
        $default_where = array('Class = %s');
        $default_values = array($class);
        
        if (!empty($year)) {
            $default_where[] = 'Year = %s';
            $default_values[] = $year;
        }
        
        if (!empty($exam)) {
            $default_where[] = 'Exam = %s';
            $default_values[] = $exam;
        }
        
        $default_where_clause = implode(' AND ', $default_where);
        $first_result = $wpdb->get_row($wpdb->prepare(
            "SELECT Exam, Year FROM $results_table WHERE $default_where_clause ORDER BY id DESC LIMIT 1",
            $default_values
        ));
        $exam = $exam ?: ($first_result ? $first_result->Exam : '');
        $year = $year ?: ($first_result ? $first_result->Year : date('Y'));
    }
    
    // Get subjects for the class and year
    $subjects = educare_get_subjects_for_class($class, $year);
    
    // Get CA fields from template data - get from results_card settings
    $ca_fields = array();
    if (function_exists('educare_check_status')) {
        $results_card = educare_check_status('results_card');
        if ($results_card && is_object($results_card)) {
            $card_data = json_decode(json_encode($results_card), true);
            // Get the fields from the active template
            $template_name = educare_check_status('results_card_template');
            if ($template_name && isset($card_data['template'][$template_name])) {
                $fields = $card_data['template'][$template_name];
                foreach ($fields as $field_key => $field_info) {
                    // Skip auto-calculated fields
                    $is_auto = false;
                    if (isset($field_info['auto'])) {
                        $is_auto = ($field_info['auto'] === 'on' || $field_info['auto'] === true);
                    }
                    
                    // Only include checked, non-auto fields
                    // IMPORTANT: Skip 'exam' field here - we'll add it separately to prevent duplication
                    if (isset($field_info['status']) && $field_info['status'] === 'checked' && !$is_auto && $field_key !== 'exam') {
                        if (isset($field_info['title'])) {
                            $ca_fields[$field_key] = $field_info['title'];
                        }
                    }
                }
            }
        }
    }
    
    // Get exam field title from template settings
    $exam_field_title = 'Exam'; // Default title
    if (function_exists('educare_check_status')) {
        $results_card = educare_check_status('results_card');
        if ($results_card && is_object($results_card)) {
            $card_data = json_decode(json_encode($results_card), true);
            $template_name = educare_check_status('results_card_template');
            if ($template_name && isset($card_data['template'][$template_name]['exam'])) {
                $exam_field = $card_data['template'][$template_name]['exam'];
                if (isset($exam_field['status']) && $exam_field['status'] === 'checked') {
                    if (isset($exam_field['title'])) {
                        $exam_field_title = $exam_field['title'];
                    }
                }
            }
        }
    }
    
    // Normalize format parameter
    $format = strtolower($format);
    if (!in_array($format, array('xls', 'xlsx', 'csv'))) {
        $format = 'xlsx'; // Default to xlsx as latest format
    }

    // Create header row
    $headers = array('Roll_No', 'Regi_No', 'Name', 'Class', 'Exam', 'Year', 'Group');
    
    // DEBUG: Log CA fields before creating headers
    error_log('CA Fields for export: ' . print_r($ca_fields, true));
    error_log('Exam field title: ' . $exam_field_title);
    
    // Add subject columns with CA fields and Exam
    foreach ($subjects as $subject) {
        error_log('Processing subject: ' . $subject);
        
        // Add CA columns only
        foreach ($ca_fields as $field_key => $field_title) {
            $header = $subject . ' (' . $field_title . ')';
            error_log('  Adding CA header: ' . $header);
            $headers[] = $header;
        }
        
        // Add Exam column once only
        $header = $subject . ' (' . $exam_field_title . ')';
        error_log('  Adding Exam header: ' . $header);
        $headers[] = $header;
    }

    // Decide sheet direction: enable RTL only when Arabic characters exist in headers.
    // This prevents English-only exports from opening in RTL mode in Excel 2021.
    $rtl = false;
    foreach ($headers as $hdr) {
        $hdrStr = (string) $hdr;
        if (preg_match('/[\x{0600}-\x{06FF}\x{0750}-\x{077F}\x{08A0}-\x{08FF}\x{FB50}-\x{FDFF}\x{FE70}-\x{FEFF}]/u', $hdrStr)) {
            $rtl = true;
            break;
        }
    }
    
    // Export based on selected format
    if ($format === 'csv') {
        // CSV Export with UTF-16LE encoding and TAB delimiter for perfect Excel compatibility with Arabic
        $filename = 'educare-results-' . $class . '-' . date('Y-m-d') . '.csv';
        
        // Create temporary memory stream for UTF-8 CSV with TAB delimiter
        $temp = fopen('php://temp', 'r+');
        
        // Write header row with TAB delimiter
        fputcsv($temp, $headers, "\t");
        
        // Write data rows
        foreach ($students as $student) {
            $row = array(
                $student->Roll_No,
                $student->Regi_No,
                $student->Name,
                $student->Class,
                $exam,
                $student->Year ?: $year,
                $student->Group
            );
            
            // Add empty cells for subject scores
            foreach ($subjects as $subject) {
                // Add CA columns
                foreach (array_keys($ca_fields) as $field_key) {
                    $row[] = ''; // Empty value for input
                }
                // Add Exam column
                $row[] = ''; // Empty value for input
            }
            
            fputcsv($temp, $row, "\t");
        }
        
        // Get CSV content in UTF-8
        rewind($temp);
        $csv_utf8 = stream_get_contents($temp);
        fclose($temp);
        
        // Convert to UTF-16LE with BOM for Excel (best for Arabic)
        $csv_utf16le = chr(0xFF) . chr(0xFE) . mb_convert_encoding($csv_utf8, 'UTF-16LE', 'UTF-8');
        
        // Send headers
        header('Content-Type: text/plain; charset=UTF-16LE');
        header('Content-Disposition: attachment; filename="' . rawurlencode($filename) . '"');
        header('Content-Length: ' . strlen($csv_utf16le));
        header('Pragma: no-cache');
        header('Expires: 0');
        header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
        
        // Output CSV
        echo $csv_utf16le;
        exit;
        
    } elseif ($format === 'xlsx') {
        // Try to use PHPExcel for genuine .xlsx output
        $filename = 'educare-results-' . $class . '-' . date('Y-m-d') . '.xlsx';

        // Include PHPExcel library if available (educare-import-system plugin ships it)
        if (!class_exists('PHPExcel') && file_exists(WP_PLUGIN_DIR . '/educare-import-system/support/PHPExcel/PHPExcel.php')) {
            require_once WP_PLUGIN_DIR . '/educare-import-system/support/PHPExcel/PHPExcel.php';
        }

        if (class_exists('PHPExcel')) {
            $objPHPExcel = new PHPExcel();
            $sheet = $objPHPExcel->setActiveSheetIndex(0);
            $sheet->setTitle('Results Template');
            $sheet->setRightToLeft($rtl);

            // Add header row
            $col = 'A';
            foreach ($headers as $header) {
                $sheet->setCellValue($col . '1', $header);
                $col++;
            }

            // Add data rows
            $rowNumber = 2;
            foreach ($students as $student) {
                $col = 'A';
                $sheet->setCellValue($col++ . $rowNumber, $student->Roll_No);
                $sheet->setCellValue($col++ . $rowNumber, $student->Regi_No);
                $sheet->setCellValue($col++ . $rowNumber, $student->Name);
                $sheet->setCellValue($col++ . $rowNumber, $student->Class);
                $sheet->setCellValue($col++ . $rowNumber, $exam);
                $sheet->setCellValue($col++ . $rowNumber, $student->Year ?: $year);
                $sheet->setCellValue($col++ . $rowNumber, $student->Group);

                foreach ($subjects as $subject) {
                    foreach (array_keys($ca_fields) as $field_key) {
                        $sheet->setCellValue($col++ . $rowNumber, '');
                    }
                    $sheet->setCellValue($col++ . $rowNumber, '');
                }

                $rowNumber++;
            }

            // Auto size columns
            for ($c = 'A'; $c !== $col; $c++) {
                $sheet->getColumnDimension($c)->setAutoSize(true);
            }

            $objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel2007');
            
            // Important: Excel 2021 is sensitive to any extra output before XLSX bytes.
            // Render to a buffer first, validate it's a real XLSX (zip header "PK"),
            // then send headers + bytes.
            while (ob_get_level()) {
                ob_end_clean();
            }
            
            ob_start();
            $objWriter->save('php://output');
            $xlsxBytes = ob_get_clean();
            
            // If XLSX generation failed/corrupted (e.g., PHP notices injected),
            // fall back to the safer legacy .xls SpreadsheetML.
            $xlsxValid = (!empty($xlsxBytes) && substr($xlsxBytes, 0, 2) === "PK");
            if ($xlsxValid && class_exists('ZipArchive')) {
                $tmpFile = tempnam(sys_get_temp_dir(), 'educare_xlsx_');
                if ($tmpFile) {
                    @file_put_contents($tmpFile, $xlsxBytes);
                    $zip = new ZipArchive();
                    $openResult = $zip->open($tmpFile);
                    $zip->close();
                    @unlink($tmpFile);
                    $xlsxValid = ($openResult === true);
                }
            }
            
            if (!$xlsxValid) {
                $format = 'xls';
            } else {
                header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
                header('Content-Disposition: attachment; filename="' . rawurlencode($filename) . '"');
                header('Content-Length: ' . strlen($xlsxBytes));
                header('Cache-Control: max-age=0');
                echo $xlsxBytes;
                exit;
            }
        }

        // Fallback to legacy .xls XML if PHPExcel not available
        $format = 'xls';
    }

    if ($format === 'xls') {
        // Excel 2003 XML (SpreadsheetML) - Opens without warnings, perfect Arabic support
        $filename = 'educare-results-' . $class . '-' . date('Y-m-d') . '.xls';
        
        // Build Excel 2003 XML (SpreadsheetML) format
        $content = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $content .= '<?mso-application progid="Excel.Sheet"?>' . "\n";
        $content .= '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"' . "\n";
        $content .= ' xmlns:o="urn:schemas-microsoft-com:office:office"' . "\n";
        $content .= ' xmlns:x="urn:schemas-microsoft-com:office:excel"' . "\n";
        $content .= ' xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet"' . "\n";
        $content .= ' xmlns:html="http://www.w3.org/TR/REC-html40">' . "\n";
        
        // Document Properties
        $content .= '<DocumentProperties xmlns="urn:schemas-microsoft-com:office:office">' . "\n";
        $content .= '<Author>Educare</Author>' . "\n";
        $content .= '<Created>' . date('Y-m-d\TH:i:s\Z') . '</Created>' . "\n";
        $content .= '</DocumentProperties>' . "\n";
        
        // Styles
        $content .= '<Styles>' . "\n";
        $content .= '<Style ss:ID="Default" ss:Name="Normal">' . "\n";
        $content .= '<Alignment ss:Vertical="Bottom" ss:Horizontal="Right"/>' . "\n";
        $content .= '<Font ss:FontName="Arial" ss:Size="11"/>' . "\n";
        $content .= '</Style>' . "\n";
        $content .= '<Style ss:ID="Header">' . "\n";
        $content .= '<Alignment ss:Horizontal="Center" ss:Vertical="Center"/>' . "\n";
        $content .= '<Font ss:FontName="Arial" ss:Size="11" ss:Bold="1" ss:Color="#FFFFFF"/>' . "\n";
        $content .= '<Interior ss:Color="#4472C4" ss:Pattern="Solid"/>' . "\n";
        $content .= '<Borders>' . "\n";
        $content .= '<Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1"/>' . "\n";
        $content .= '<Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1"/>' . "\n";
        $content .= '<Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1"/>' . "\n";
        $content .= '<Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1"/>' . "\n";
        $content .= '</Borders>' . "\n";
        $content .= '</Style>' . "\n";
        $content .= '<Style ss:ID="Data">' . "\n";
        $content .= '<Alignment ss:Horizontal="Right" ss:Vertical="Center"/>' . "\n";
        $content .= '<Borders>' . "\n";
        $content .= '<Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1"/>' . "\n";
        $content .= '<Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1"/>' . "\n";
        $content .= '<Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1"/>' . "\n";
        $content .= '<Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1"/>' . "\n";
        $content .= '</Borders>' . "\n";
        $content .= '</Style>' . "\n";
        $content .= '<Style ss:ID="Input">' . "\n";
        $content .= '<Alignment ss:Horizontal="Center" ss:Vertical="Center"/>' . "\n";
        $content .= '<Interior ss:Color="#E7E6E6" ss:Pattern="Solid"/>' . "\n";
        $content .= '<Borders>' . "\n";
        $content .= '<Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1"/>' . "\n";
        $content .= '<Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1"/>' . "\n";
        $content .= '<Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1"/>' . "\n";
        $content .= '<Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1"/>' . "\n";
        $content .= '</Borders>' . "\n";
        $content .= '</Style>' . "\n";
        $content .= '</Styles>' . "\n";
        
        // Worksheet
        $content .= '<Worksheet ss:Name="Results Template" ss:RightToLeft="' . ($rtl ? '1' : '0') . '">' . "\n";
        $content .= '<Table>' . "\n";
        
        // Header row
        $content .= '<Row>' . "\n";
        foreach ($headers as $header) {
            $content .= '<Cell ss:StyleID="Header"><Data ss:Type="String">' . htmlspecialchars($header, ENT_QUOTES | ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
        }
        $content .= '</Row>' . "\n";
        
        // Data rows
        foreach ($students as $student) {
            $content .= '<Row>' . "\n";
            
            // Basic student info
            $content .= '<Cell ss:StyleID="Data"><Data ss:Type="String">' . htmlspecialchars($student->Roll_No, ENT_QUOTES | ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
            $content .= '<Cell ss:StyleID="Data"><Data ss:Type="String">' . htmlspecialchars($student->Regi_No, ENT_QUOTES | ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
            $content .= '<Cell ss:StyleID="Data"><Data ss:Type="String">' . htmlspecialchars($student->Name, ENT_QUOTES | ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
            $content .= '<Cell ss:StyleID="Data"><Data ss:Type="String">' . htmlspecialchars($student->Class, ENT_QUOTES | ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
            $content .= '<Cell ss:StyleID="Data"><Data ss:Type="String">' . htmlspecialchars($exam, ENT_QUOTES | ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
            $content .= '<Cell ss:StyleID="Data"><Data ss:Type="String">' . htmlspecialchars($student->Year ?: $year, ENT_QUOTES | ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
            $content .= '<Cell ss:StyleID="Data"><Data ss:Type="String">' . htmlspecialchars($student->Group, ENT_QUOTES | ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
            
            // Add empty cells for subject scores
            foreach ($subjects as $subject) {
                // Add CA columns
                foreach (array_keys($ca_fields) as $field_key) {
                    $content .= '<Cell ss:StyleID="Input"><Data ss:Type="String"></Data></Cell>' . "\n";
                }
                // Add Exam column
                $content .= '<Cell ss:StyleID="Input"><Data ss:Type="String"></Data></Cell>' . "\n";
            }
            
            $content .= '</Row>' . "\n";
        }
        
        $content .= '</Table>' . "\n";
        $content .= '<WorksheetOptions xmlns="urn:schemas-microsoft-com:office:excel">' . "\n";
        $content .= '<PageSetup>' . "\n";
        $content .= '<Header x:Margin="0.3"/>' . "\n";
        $content .= '<Footer x:Margin="0.3"/>' . "\n";
        $content .= '</PageSetup>' . "\n";
        $content .= '<Print>' . "\n";
        $content .= '<ValidPrinterInfo/>' . "\n";
        $content .= '<HorizontalResolution>600</HorizontalResolution>' . "\n";
        $content .= '<VerticalResolution>600</VerticalResolution>' . "\n";
        $content .= '</Print>' . "\n";
        $content .= '<Selected/>' . "\n";
        $content .= '<ProtectObjects>False</ProtectObjects>' . "\n";
        $content .= '<ProtectScenarios>False</ProtectScenarios>' . "\n";
        $content .= '</WorksheetOptions>' . "\n";
        $content .= '</Worksheet>' . "\n";
        $content .= '</Workbook>';
        
        // Send headers for Excel XML format
        header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . rawurlencode($filename) . '"');
        header('Content-Length: ' . strlen($content));
        header('Pragma: no-cache');
        header('Expires: 0');
        header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
        
        // Output content
        echo $content;
        exit;
    }
}

/**
 * Get subjects for a class
 * 
 * @param string $class The class name
 * @param string $year Optional year to filter by
 * @return array List of subjects
 */
function educare_get_subjects_for_class($class, $year = '') {
    global $wpdb;
    
    // First, try to get class-specific subjects from settings (this is the source of truth)
    // Load template functions if not already loaded
    if (!function_exists('educare_get_data')) {
        require_once(EDUCARE_TEMP.'template-functions.php');
    }
    
    // Try exact class name first
    $class_subjects = educare_get_data('Class', $class);
    if (!empty($class_subjects) && is_array($class_subjects) && count($class_subjects) > 0) {
        return $class_subjects;
    }
    
    // Try trimmed class name (in case of whitespace issues)
    $class_trimmed = trim($class);
    if ($class_trimmed !== $class) {
        $class_subjects = educare_get_data('Class', $class_trimmed);
        if (!empty($class_subjects) && is_array($class_subjects) && count($class_subjects) > 0) {
            return $class_subjects;
        }
    }
    
    // If no class-specific subjects found in settings, try to get from results
    $results_table = $wpdb->prefix.'educare_results';
    
    // Try multiple query strategies to find subjects, starting with most specific
    $query_strategies = array();
    
    // Strategy 1: With year filter (if provided)
    if (!empty($year)) {
        $query_strategies[] = array(
            'where' => array('Class = %s', 'Year = %s'),
            'values' => array($class, $year),
            'order' => 'ORDER BY id DESC'
        );
    }
    
    // Strategy 2: Without year filter (get all results for the class)
    $query_strategies[] = array(
        'where' => array('Class = %s'),
        'values' => array($class),
        'order' => 'ORDER BY id DESC'
    );
    
    // Try each strategy until we find subjects
    $all_subjects = array();
    foreach ($query_strategies as $strategy) {
        $where_clause = implode(' AND ', $strategy['where']);
        $order_clause = $strategy['order'];
        $query = "SELECT Subject FROM $results_table WHERE $where_clause AND Subject IS NOT NULL AND Subject != '' $order_clause LIMIT 10";
        
        $results = $wpdb->get_results($wpdb->prepare($query, $strategy['values']));
        
        if ($results) {
            foreach ($results as $result) {
                if ($result->Subject) {
                    $subjects = json_decode($result->Subject, true);
                    if (is_array($subjects) && !empty($subjects)) {
                        // Merge all subjects from all results
                        $all_subjects = array_merge($all_subjects, array_keys($subjects));
                    }
                }
            }
            
            // If we found subjects, return unique list
            if (!empty($all_subjects)) {
                return array_values(array_unique($all_subjects));
            }
        }
    }
    
    // As a last resort, try to get all subjects from settings (not class-specific)
    $subjects_list = educare_check_status('subjects');
    
    if ($subjects_list) {
        $subjects_obj = json_decode($subjects_list);
        if (is_object($subjects_obj)) {
            return array_keys((array) $subjects_obj);
        }
    }
    
    // Return empty array if no subjects found
    return array();
}

/**
 * Import Results from CSV/Excel
 * 
 * Processes uploaded CSV file and imports results data
 * 
 * @return void
 */
function educare_import_results_from_csv() {
    global $wpdb;
    
    // Load template functions if not already loaded
    if (!function_exists('educare_checked_data')) {
        require_once(EDUCARE_TEMP.'template-functions.php');
    }
    
    if (!isset($_FILES['educare_results_file']) || $_FILES['educare_results_file']['error'] !== UPLOAD_ERR_OK) {
        wp_send_json_error(array('message' => __('File upload failed.', 'educare')));
        return;
    }
    
    $file = $_FILES['educare_results_file'];
    
    // Validate file type
    $file_ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $allowed_ext = array('csv', 'xlsx', 'xls');
    
    if (!in_array(strtolower($file_ext), $allowed_ext)) {
        wp_send_json_error(array('message' => __('Invalid file type. Please upload a CSV or Excel file.', 'educare')));
        return;
    }
    
    $file_ext_lower = strtolower($file_ext);
    $data_rows = array();
    
    if ($file_ext_lower === 'xlsx' || $file_ext_lower === 'xls') {
        // Detect if the "Excel" file is actually HTML-based Excel
        $sample = file_get_contents($file['tmp_name'], false, null, 0, 4096);
        $is_html_excel = ($sample !== false && stripos($sample, '<table') !== false && stripos($sample, '<html') !== false);
        
        if ($is_html_excel) {
            $file_content = file_get_contents($file['tmp_name']);
            if ($file_content === false) {
                wp_send_json_error(array('message' => __('Could not read the uploaded file.', 'educare')));
                return;
            }
            
            // Parse HTML table
            libxml_use_internal_errors(true); // Suppress HTML parsing warnings
            $dom = new DOMDocument();
            $dom->loadHTML('<?xml encoding="UTF-8">' . $file_content);
            libxml_clear_errors();
            
            $tables = $dom->getElementsByTagName('table');
            if ($tables->length === 0) {
                wp_send_json_error(array('message' => __('No table found in the Excel file.', 'educare')));
                return;
            }
            
            $table = $tables->item(0);
            $rows = $table->getElementsByTagName('tr');
            
            foreach ($rows as $row) {
                $cols = array();
                $cells = $row->getElementsByTagName('td');
                if ($cells->length === 0) {
                    $cells = $row->getElementsByTagName('th');
                }
                
                foreach ($cells as $cell) {
                    $cols[] = trim($cell->textContent);
                }
                
                if (!empty($cols)) {
                    $data_rows[] = $cols;
                }
            }
            
            if (empty($data_rows)) {
                wp_send_json_error(array('message' => __('No data found in the Excel file.', 'educare')));
                return;
            }
        } else {
            // Parse real .xls/.xlsx using the bundled PHPExcel library.
            if (!class_exists('PHPExcel') && file_exists(WP_PLUGIN_DIR . '/educare-import-system/support/PHPExcel/PHPExcel.php')) {
                require_once WP_PLUGIN_DIR . '/educare-import-system/support/PHPExcel/PHPExcel.php';
            }
            
            if (!class_exists('PHPExcel_IOFactory')) {
                wp_send_json_error(array('message' => __('PHPExcel loader not available. Cannot read Excel file.', 'educare')));
                return;
            }
            
            try {
                $objPHPExcel = PHPExcel_IOFactory::load($file['tmp_name']);
            } catch (Exception $e) {
                wp_send_json_error(array('message' => __('Could not read the Excel file.', 'educare')));
                return;
            }
            
            $sheet = $objPHPExcel->getActiveSheet();
            $highestRow = (int) $sheet->getHighestRow();
            $highestColumn = $sheet->getHighestColumn();
            $highestColumnIndex = PHPExcel_Cell::columnIndexFromString($highestColumn);
            
            for ($rowIndex = 1; $rowIndex <= $highestRow; $rowIndex++) {
                $row = array();
                $hasAnyValue = false;
                
                for ($colIndex = 0; $colIndex < $highestColumnIndex; $colIndex++) {
                    $cell = $sheet->getCellByColumnAndRow($colIndex, $rowIndex);
                    $val = $cell ? $cell->getValue() : '';
                    
                    if ($val !== null && $val !== '') {
                        $hasAnyValue = true;
                    }
                    
                    $row[] = ($val === null) ? '' : trim((string) $val);
                }
                
                if ($hasAnyValue || $rowIndex === 1) {
                    $data_rows[] = $row;
                }
            }
        }
    } else {
        // CSV handling (original behavior) with proper encoding detection
        $file_content = file_get_contents($file['tmp_name']);
        if ($file_content === false) {
            wp_send_json_error(array('message' => __('Could not read the uploaded file.', 'educare')));
            return;
        }
        
        $encoding = 'UTF-8'; // Default
        $bom_removed = false;
        
        // Check for UTF-16LE BOM (FF FE) - Our export format for CSV
        if (substr($file_content, 0, 2) === chr(0xFF) . chr(0xFE)) {
            $encoding = 'UTF-16LE';
            $file_content = substr($file_content, 2); // Remove BOM
            $bom_removed = true;
        }
        // Check for UTF-16BE BOM (FE FF)
        elseif (substr($file_content, 0, 2) === chr(0xFE) . chr(0xFF)) {
            $encoding = 'UTF-16BE';
            $file_content = substr($file_content, 2); // Remove BOM
            $bom_removed = true;
        }
        // Check for UTF-8 BOM (EF BB BF)
        elseif (substr($file_content, 0, 3) === chr(0xEF) . chr(0xBB) . chr(0xBF)) {
            $encoding = 'UTF-8';
            $file_content = substr($file_content, 3); // Remove BOM
            $bom_removed = true;
        }
        
        // If no BOM found, try to detect encoding
        if (!$bom_removed) {
            $detected = mb_detect_encoding($file_content, array('UTF-16LE', 'UTF-16BE', 'UTF-8', 'ISO-8859-1'), true);
            if ($detected) {
                $encoding = $detected;
            }
        }
        
        // Convert to UTF-8 if necessary
        if ($encoding !== 'UTF-8') {
            $file_content = mb_convert_encoding($file_content, 'UTF-8', $encoding);
        }
        
        // Create temporary stream from converted content
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $file_content);
        rewind($handle);
        
        // Detect delimiter (comma or tab)
        $first_line = fgets($handle);
        rewind($handle);
        
        $delimiter = ','; // Default
        if ($first_line) {
            $tab_count = substr_count($first_line, "\t");
            $comma_count = substr_count($first_line, ",");
            if ($tab_count > $comma_count) {
                $delimiter = "\t";
            }
        }
        
        // Read CSV data with detected delimiter
        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
            $data_rows[] = $row;
        }
        fclose($handle);
    }
    
    if (empty($data_rows) || count($data_rows) < 2) {
        wp_send_json_error(array('message' => __('File appears to be empty or has no data rows.', 'educare')));
        return;
    }
    
    // First row is header
    $header = array_shift($data_rows);
    
    $results_table = $wpdb->prefix.'educare_results';
    $students_table = $wpdb->prefix.'educare_students';
    
    // Normalize header columns (trim whitespace and make case-insensitive search)
    $normalized_header = array();
    foreach ($header as $index => $col) {
        $normalized_header[trim($col)] = $index;
    }
    
    // Find column indices (case-insensitive and trimmed)
    $roll_index = false;
    $regi_index = false;
    $name_index = false;
    $class_index = false;
    $exam_index = false;
    $year_index = false;
    $group_index = false;
    
    foreach ($normalized_header as $col_name => $index) {
        $col_lower = strtolower($col_name);
        if ($col_lower === 'roll_no' || $col_lower === 'rollno') {
            $roll_index = $index;
        } elseif ($col_lower === 'regi_no' || $col_lower === 'regino' || $col_lower === 'registration_no') {
            $regi_index = $index;
        } elseif ($col_lower === 'name') {
            $name_index = $index;
        } elseif ($col_lower === 'class') {
            $class_index = $index;
        } elseif ($col_lower === 'exam') {
            $exam_index = $index;
        } elseif ($col_lower === 'year') {
            $year_index = $index;
        } elseif ($col_lower === 'group') {
            $group_index = $index;
        }
    }
    
    // Validate required columns - Class is required, Roll_No is optional
    if ($class_index === false) {
        wp_send_json_error(array('message' => __('Class column not found in the file. Please ensure you are using a file exported from the Result Export page.', 'educare')));
        return;
    }
    
    // Validate that Exam and Year columns exist (required for proper matching)
    if ($exam_index === false) {
        wp_send_json_error(array('message' => __('Exam column not found in the file. Please ensure you are using a file exported from the Result Export page.', 'educare')));
        return;
    }
    
    if ($year_index === false) {
        wp_send_json_error(array('message' => __('Year column not found in the file. Please ensure you are using a file exported from the Result Export page.', 'educare')));
        return;
    }
    
    // Find subject columns - parse subject name and field type from column names
    $subject_start_index = $group_index !== false ? $group_index + 1 : count($header);
    $subject_pairs = array();
    
    // Group columns by subject name and field type
    for ($i = $subject_start_index; $i < count($header); $i++) {
        if (!empty($header[$i])) {
            $column_name = $header[$i];
            // Parse format: "Subject Name (Field Title)"
            if (preg_match('/^(.*?)\s+\((.*?)\)$/', $column_name, $matches)) {
                $subject_name = trim($matches[1]);
                $field_title = trim($matches[2]);
                
                if (!isset($subject_pairs[$subject_name])) {
                    $subject_pairs[$subject_name] = array();
                }
                $subject_pairs[$subject_name][$field_title] = $i;
            }
        }
    }
    
    $imported = 0;
    $updated = 0;
    $errors = array();
    
    // Process each data row
    foreach ($data_rows as $row) {
        if (count($row) < count($header)) {
            continue; // Skip incomplete rows
        }
        
        $roll_no = $roll_index !== false ? sanitize_text_field($row[$roll_index]) : '';
        $class = sanitize_text_field($row[$class_index]);
        $exam = $exam_index !== false ? sanitize_text_field($row[$exam_index]) : '';
        $year = $year_index !== false ? sanitize_text_field($row[$year_index]) : date('Y');
        
        // Validate required fields - Class is required, Roll_No is optional
        if (empty($class)) {
            $errors[] = sprintf(__('Row %d: Missing required data (Class)', 'educare'), $imported + $updated + count($errors) + 1);
            continue; // Skip rows with missing required data
        }
        
        // Validate Exam and Year are provided
        if (empty($exam)) {
            $row_identifier = !empty($roll_no) ? sprintf(__('Roll_No: %s', 'educare'), $roll_no) : sprintf(__('Row %d', 'educare'), $imported + $updated + count($errors) + 1);
            $errors[] = sprintf(__('Row %d (%s): Exam field is required', 'educare'), $imported + $updated + count($errors) + 1, $row_identifier);
            continue;
        }
        
        if (empty($year)) {
            $row_identifier = !empty($roll_no) ? sprintf(__('Roll_No: %s', 'educare'), $roll_no) : sprintf(__('Row %d', 'educare'), $imported + $updated + count($errors) + 1);
            $errors[] = sprintf(__('Row %d (%s): Year field is required', 'educare'), $imported + $updated + count($errors) + 1, $row_identifier);
            continue;
        }
        
        // Get or create student record
        $name = $name_index !== false ? sanitize_text_field($row[$name_index]) : '';
        $regi_no = $regi_index !== false ? sanitize_text_field($row[$regi_index]) : '';
        $group = $group_index !== false ? sanitize_text_field($row[$group_index]) : '';
        
        // Check if result already exists - match by Class, Exam, Year, and Roll_No (if provided) or Regi_No
        // If Roll_No is empty, try to match by Regi_No and Name combination
        if (!empty($roll_no)) {
            $existing = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM $results_table WHERE Roll_No = %s AND Class = %s AND Exam = %s AND Year = %s",
                $roll_no, $class, $exam, $year
            ));
        } elseif (!empty($regi_no)) {
            // If Roll_No is empty, try matching by Regi_No
            $existing = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM $results_table WHERE Regi_No = %s AND Class = %s AND Exam = %s AND Year = %s",
                $regi_no, $class, $exam, $year
            ));
        } elseif (!empty($name)) {
            // If both Roll_No and Regi_No are empty, try matching by Name
            $existing = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM $results_table WHERE Name = %s AND Class = %s AND Exam = %s AND Year = %s",
                $name, $class, $exam, $year
            ));
        } else {
            $existing = null;
        }
        
        // Build subject data - store as JSON structure matching the existing format
        // Get CA fields from results_card settings (excluding auto-calculated fields)
        $ca_fields = array();
        $exam_field_title = 'Exam'; // Default exam field title
        
        if (function_exists('educare_check_status')) {
            $results_card = educare_check_status('results_card');
            if ($results_card && is_object($results_card)) {
                $card_data = json_decode(json_encode($results_card), true);
                // Get the fields from the active template
                $template_name = educare_check_status('results_card_template');
                if ($template_name && isset($card_data['template'][$template_name])) {
                    $fields = $card_data['template'][$template_name];
                    foreach ($fields as $field_key => $field_info) {
                        // Skip auto-calculated fields
                        $is_auto = false;
                        if (isset($field_info['auto'])) {
                            $is_auto = ($field_info['auto'] === 'on' || $field_info['auto'] === true);
                        }
                        
                        // Get exam field title
                        if ($field_key === 'exam' && isset($field_info['status']) && $field_info['status'] === 'checked') {
                            if (isset($field_info['title'])) {
                                $exam_field_title = $field_info['title'];
                            }
                        }
                        
                        // Only include checked, non-auto fields
                        // IMPORTANT: Skip 'exam' field here - we'll add it separately to prevent duplication
                        if (isset($field_info['status']) && $field_info['status'] === 'checked' && !$is_auto && $field_key !== 'exam') {
                            if (isset($field_info['title'])) {
                                $ca_fields[$field_key] = $field_info['title'];
                            }
                        }
                    }
                }
            }
        }
        
        $subjects_data = array();
        foreach ($subject_pairs as $subject_name => $indices) {
            // Initialize the subject data structure
            $subject_data = array();
            
            // Get all CA fields from template configuration
            foreach ($ca_fields as $field_key => $field_title) {
                // Check if we have data for this field in the CSV
                if (isset($indices[$field_title])) {
                    $field_value = isset($row[$indices[$field_title]]) ? trim($row[$indices[$field_title]]) : '';
                    $subject_data[$field_key] = $field_value;
                } else {
                    // Default empty value
                    $subject_data[$field_key] = '';
                }
            }
            
            // Add exam field if it exists in the CSV for this subject
            if (isset($indices[$exam_field_title])) {
                $exam_value = isset($row[$indices[$exam_field_title]]) ? trim($row[$indices[$exam_field_title]]) : '';
                $subject_data['exam'] = $exam_value;
            } else {
                $subject_data['exam'] = '';
            }
            
            // Add calculated fields (preserve these from existing data if updating)
            $subject_data['First_Term_100'] = '';
            $subject_data['Second_Term_100'] = '';
            $subject_data['Cumulative_Average_100'] = '';
            $subject_data['class_average'] = '';
            $subject_data['highest_in_class'] = '';
            $subject_data['lowest_in_class'] = '';
            $subject_data['grade'] = '';
            $subject_data['remark'] = '';
            $subject_data['optional'] = '';
            
            // Only add if there's at least one score (excluding calculated fields)
            $has_data = false;
            foreach ($subject_data as $key => $value) {
                if (!in_array($key, array('First_Term_100', 'Second_Term_100', 'Cumulative_Average_100', 'class_average', 'highest_in_class', 'lowest_in_class', 'grade', 'remark', 'optional')) && (!empty($value) || $value === '0' || $value === 0)) {
                    $has_data = true;
                    break;
                }
            }
            
            if ($has_data) {
                $subjects_data[$subject_name] = $subject_data;
            }
        }
        
        if (empty($subjects_data)) {
            continue; // Skip rows with no subject data
        }
        
        $details = array(
            'Name' => $name,
            'Roll_No' => $roll_no,
            'Regi_No' => $regi_no,
            'Class' => $class,
            'Group' => $group
        );
        
        // If updating existing result, merge with existing subject data
        // This allows different teachers to import different subjects without overriding each other
        if ($existing) {
            $existing_subjects = json_decode($existing->Subject, true);
            if (is_array($existing_subjects)) {
                // Start with existing subjects to preserve all data
                $merged_subjects = $existing_subjects;
                
                // List of calculated fields that should be preserved from existing data
                $calculated_fields = array('First_Term_100', 'Second_Term_100', 'Cumulative_Average_100', 
                                          'class_average', 'highest_in_class', 'lowest_in_class', 'grade', 
                                          'remark', 'optional');
                
                // For each subject in the new import data, merge only the fields that have values
                foreach ($subjects_data as $subject_name => $new_data) {
                    if (isset($merged_subjects[$subject_name])) {
                        // Subject exists - merge field by field, only updating fields with data
                        $existing_subject = $merged_subjects[$subject_name];
                        
                        foreach ($new_data as $field_key => $field_value) {
                            // Preserve calculated fields from existing data (don't overwrite with empty values)
                            if (in_array($field_key, $calculated_fields)) {
                                // Only update calculated fields if new value is provided and not empty
                                if (!empty($field_value) || $field_value === '0' || $field_value === 0) {
                                    $existing_subject[$field_key] = $field_value;
                                } else {
                                    // Keep existing calculated field value if new value is empty
                                    if (!isset($existing_subject[$field_key])) {
                                        $existing_subject[$field_key] = '';
                                    }
                                }
                            } else {
                                // For non-calculated fields, update if new value is provided
                                if (!empty($field_value) || $field_value === '0' || $field_value === 0) {
                                    $existing_subject[$field_key] = $field_value;
                                } else {
                                    // If new value is empty, keep existing value if it exists
                                    if (!isset($existing_subject[$field_key])) {
                                        $existing_subject[$field_key] = '';
                                    }
                                }
                            }
                        }
                        $merged_subjects[$subject_name] = $existing_subject;
                    } else {
                        // New subject - add it completely
                        $merged_subjects[$subject_name] = $new_data;
                    }
                }
                $subjects_data = $merged_subjects;
            } else {
                // Existing record has invalid subject data, use new data
                // This shouldn't happen normally, but handle gracefully
            }
        }
        
        $data = array(
            'Roll_No' => $roll_no,
            'Name' => $name,
            'Regi_No' => $regi_no,
            'Class' => $class,
            'Exam' => $exam,
            'Year' => $year,
            'Group' => $group,
            'Details' => json_encode($details),
            'Subject' => json_encode($subjects_data),
            'Status' => 'publish',
            'School' => sanitize_text_field(get_option('school_name', ''))
        );
        
        if ($existing) {
            // Update existing result
            $wpdb->update($results_table, $data, array('id' => $existing->id));
            $updated++;
        } else {
            // Insert new result
            $wpdb->insert($results_table, $data);
            $imported++;
        }
    }
    
    // Build success/error message
    $message_parts = array();
    
    if ($imported > 0) {
        $message_parts[] = sprintf(_n('%d new result imported', '%d new results imported', $imported, 'educare'), $imported);
    }
    
    if ($updated > 0) {
        $message_parts[] = sprintf(_n('%d result updated', '%d results updated', $updated, 'educare'), $updated);
    }
    
    if (!empty($errors)) {
        $error_count = count($errors);
        $message_parts[] = sprintf(_n('%d error occurred', '%d errors occurred', $error_count, 'educare'), $error_count);
    }
    
    if (empty($message_parts)) {
        $message = __('No data was imported. Please check your file format and ensure it matches the exported template.', 'educare');
        wp_send_json_error(array(
            'message' => $message,
            'errors' => $errors,
            'imported' => $imported,
            'updated' => $updated
        ));
    } else {
        $message = __('Import completed. ', 'educare') . implode(', ', $message_parts) . '.';
        
        if (!empty($errors)) {
            $message .= ' ' . __('Some rows had errors and were skipped.', 'educare');
        }
        
        wp_send_json_success(array(
            'message' => $message,
            'errors' => $errors,
            'imported' => $imported,
            'updated' => $updated
        ));
    }
}

/**
 * Render export page content
 */
function educare_render_export_page() {
    global $wpdb;
    
    $results_table = $wpdb->prefix.'educare_results';
    
    // Get available classes
    $classes = $wpdb->get_results("SELECT DISTINCT Class FROM $results_table WHERE Class != '' ORDER BY Class ASC");
    
    // Get available exams
    $exams = $wpdb->get_results("SELECT DISTINCT Exam FROM $results_table WHERE Exam != '' ORDER BY Exam ASC");
    
    // Get available years
    $years = $wpdb->get_results("SELECT DISTINCT Year FROM $results_table WHERE Year != '' ORDER BY Year DESC");
    
    // Display admin notice if there was an export error
    $export_error = get_transient('educare_export_error');
    if ($export_error) {
        delete_transient('educare_export_error');
        ?>
        <div class="notice notice-error is-dismissible">
            <p><strong><?php _e('Export Failed:', 'educare'); ?></strong> <?php echo esc_html($export_error); ?></p>
        </div>
        <?php
    }
    ?>
    <div class="wrap">
        <h1><?php _e('Export Results Template', 'educare'); ?></h1>
        <p><?php _e('Export an Excel template file for a specific class. Subject teachers can fill test and exam scores and return for import.', 'educare'); ?></p>
        
        <div class="notice notice-success" style="margin: 15px 0;">
            <p>
                <strong>✓ <?php _e('Perfect Arabic Support:', 'educare'); ?></strong>
            </p>
            <ul style="margin-left: 20px; list-style: none;">
                <li style="margin-bottom: 10px;">
                    <strong>📊 Excel (.xlsx)</strong> - <?php _e('Recommended! Double-click to open. Perfect Arabic/RTL formatting.', 'educare'); ?>
                </li>
                <li style="margin-bottom: 10px;">
                    <strong>📄 CSV (.csv)</strong> - <?php _e('Universal format.', 'educare'); ?>
                    <ul style="margin-left: 20px; margin-top: 5px; font-size: 0.95em;">
                        <li><?php _e('Method 1: Double-click to open (may need encoding selection)', 'educare'); ?></li>
                        <li><?php _e('Method 2: Excel → Data → Get Data → From File → From Text/CSV → Select "1200: Unicode (UTF-16)" encoding', 'educare'); ?></li>
                    </ul>
                </li>
            </ul>
        </div>
        
        <form id="educare-export-form" method="post" style="max-width: 600px;">
            <?php wp_nonce_field('educare_export_results', 'educare_export_nonce'); ?>
            <input type="hidden" name="action" value="educare_export_results">
            
            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="export-class"><?php _e('Select Class', 'educare'); ?> <span style="color:red;">*</span></label>
                    </th>
                    <td>
                        <select name="export_class" id="export-class" required class="regular-text">
                            <option value=""><?php _e('-- Select Class --', 'educare'); ?></option>
                            <?php foreach ($classes as $class): ?>
                                <option value="<?php echo esc_attr($class->Class); ?>">
                                    <?php echo esc_html($class->Class); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="export-exam"><?php _e('Exam', 'educare'); ?></label>
                    </th>
                    <td>
                        <select name="export_exam" id="export-exam" class="regular-text">
                            <option value=""><?php _e('-- Select Exam --', 'educare'); ?></option>
                            <?php foreach ($exams as $exam): ?>
                                <option value="<?php echo esc_attr($exam->Exam); ?>">
                                    <?php echo esc_html($exam->Exam); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="export-year"><?php _e('Year', 'educare'); ?></label>
                    </th>
                    <td>
                        <select name="export_year" id="export-year" class="regular-text">
                            <option value=""><?php _e('-- Select Year --', 'educare'); ?></option>
                            <?php foreach ($years as $year): ?>
                                <option value="<?php echo esc_attr($year->Year); ?>" <?php selected($year->Year, date('Y')); ?>>
                                    <?php echo esc_html($year->Year); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="export-format"><?php _e('Export Format', 'educare'); ?> <span style="color:red;">*</span></label>
                    </th>
                    <td>
                        <select name="export_format" id="export-format" required class="regular-text">
                            <option value="xlsx"><?php _e('Excel (.xlsx) - Recommended', 'educare'); ?></option>
                            <option value="csv"><?php _e('CSV (.csv) - Universal', 'educare'); ?></option>
                        </select>
                        <p class="description">
                            <strong><?php _e('For CSV:', 'educare'); ?></strong> <?php _e('If Arabic appears as special characters, use: Data → From Text/CSV → Select "1200: Unicode (UTF-16)" encoding', 'educare'); ?>
                        </p>
                    </td>
                </tr>
            </table>
            
            <p class="submit">
                <input type="submit" class="button button-primary" value="<?php _e('Export Template', 'educare'); ?>">
            </p>
        </form>
    </div>
    
    <script>
    jQuery(document).ready(function($) {
        $('#educare-export-form').on('submit', function(e) {
            e.preventDefault();
            
            var classVal = $('#export-class').val();
            if (!classVal) {
                alert('<?php _e('Please select a class.', 'educare'); ?>');
                return;
            }
            
            var form = $(this);
            var urlParams = new URLSearchParams(window.location.search);
            
            // Build the URL with all parameters
            urlParams.set('educare_export_download', '1');
            
            // Get form data
            var formParams = new FormData(form[0]);
            formParams.forEach(function(value, key) {
                urlParams.set(key, value);
            });
            
            window.location.href = window.location.pathname + '?' + urlParams.toString();
        });
    });
    </script>
    <?php
}

/**
 * Render import page content
 */
function educare_render_import_page() {
    ?>
    <div class="wrap">
        <h1><?php _e('Import Results', 'educare'); ?></h1>
        <p><?php _e('Import a filled template file to update results. Upload the file (.xls or .csv) that you exported and filled with student scores.', 'educare'); ?></p>
        
        <div class="notice notice-info" style="margin: 15px 0; max-width: 600px;">
            <p><strong><?php _e('Supported File Formats:', 'educare'); ?></strong></p>
            <ul style="margin-left: 20px;">
                <li><?php _e('Excel files (.xls, .xlsx) - Exported from Result Export page', 'educare'); ?></li>
                <li><?php _e('CSV files (.csv) - Exported from Result Export page or manually created', 'educare'); ?></li>
            </ul>
            <p><?php _e('Both formats support Arabic text perfectly. Make sure to use files exported from the Result Export page for best compatibility.', 'educare'); ?></p>
        </div>
        
        <form id="educare-import-form" enctype="multipart/form-data" style="max-width: 600px;">
            <?php wp_nonce_field('educare_import_results', 'educare_import_nonce'); ?>
            
            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="educare-results-file"><?php _e('Select File', 'educare'); ?> <span style="color:red;">*</span></label>
                    </th>
                    <td>
                        <input type="file" name="educare_results_file" id="educare-results-file" accept=".xls,.xlsx,.csv" required>
                        <p class="description"><?php _e('Accepted formats: Excel (.xls, .xlsx), CSV', 'educare'); ?></p>
                    </td>
                </tr>
            </table>
            
            <p class="submit">
                <input type="submit" class="button button-primary" value="<?php _e('Import File', 'educare'); ?>">
            </p>
        </form>
        
        <div id="import-result" style="margin-top: 20px;"></div>
    </div>
    
    <script>
    jQuery(document).ready(function($) {
        $('#educare-import-form').on('submit', function(e) {
            e.preventDefault();
            
            var fileInput = $('#educare-results-file')[0];
            if (!fileInput.files || !fileInput.files[0]) {
                alert('<?php _e('Please select a file to upload.', 'educare'); ?>');
                return;
            }
            
            var formData = new FormData(this);
            formData.append('action', 'educare_import_results_ajax');
            
            $('#import-result').html('<p><?php _e('Importing... Please wait.', 'educare'); ?></p>');
            
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    var resultHtml = '';
                    if (response.success) {
                        resultHtml = '<div class="notice notice-success is-dismissible"><p><strong>' + response.data.message + '</strong></p></div>';
                        
                        // Display errors if any
                        if (response.data.errors && response.data.errors.length > 0) {
                            resultHtml += '<div class="notice notice-warning is-dismissible" style="margin-top: 10px;"><p><strong><?php _e('Errors:', 'educare'); ?></strong></p><ul style="margin-left: 20px;">';
                            response.data.errors.forEach(function(error) {
                                resultHtml += '<li>' + error + '</li>';
                            });
                            resultHtml += '</ul></div>';
                        }
                        
                        $('#import-result').html(resultHtml);
                        // Clear file input
                        $('#educare-results-file').val('');
                    } else {
                        resultHtml = '<div class="notice notice-error is-dismissible"><p><strong>' + (response.data.message || '<?php _e('Import failed.', 'educare'); ?>') + '</strong></p></div>';
                        
                        // Display errors if any
                        if (response.data.errors && response.data.errors.length > 0) {
                            resultHtml += '<div class="notice notice-warning is-dismissible" style="margin-top: 10px;"><p><strong><?php _e('Errors:', 'educare'); ?></strong></p><ul style="margin-left: 20px;">';
                            response.data.errors.forEach(function(error) {
                                resultHtml += '<li>' + error + '</li>';
                            });
                            resultHtml += '</ul></div>';
                        }
                        
                        $('#import-result').html(resultHtml);
                    }
                },
                error: function() {
                    $('#import-result').html('<div class="notice notice-error is-dismissible"><p><strong><?php _e('An error occurred during import.', 'educare'); ?></strong></p></div>');
                }
            });
        });
    });
    </script>
    <?php
}

// Hook to handle export
add_action('init', function() {
    // Check for GET parameters since the form uses window.location redirect
    if (isset($_GET['educare_export_download']) && $_GET['educare_export_download'] == '1' && 
        isset($_GET['action']) && $_GET['action'] === 'educare_export_results' &&
        isset($_GET['educare_export_nonce']) && wp_verify_nonce($_GET['educare_export_nonce'], 'educare_export_results')) {
        
        // Ensure nothing is echoed before we output the file bytes.
        while (ob_get_level()) {
            ob_end_clean();
        }
        
        $class = isset($_GET['export_class']) ? sanitize_text_field($_GET['export_class']) : '';
        $exam = isset($_GET['export_exam']) ? sanitize_text_field($_GET['export_exam']) : '';
        $year = isset($_GET['export_year']) ? sanitize_text_field($_GET['export_year']) : '';
        $format = isset($_GET['export_format']) ? sanitize_text_field($_GET['export_format']) : 'xls';
        
        educare_export_results_template($class, $exam, $year, $format);
    }
});

// Hook to handle import AJAX
add_action('wp_ajax_educare_import_results_ajax', 'educare_import_results_from_csv');


