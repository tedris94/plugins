# Changelog - Educare Results Emailer mPDF Addon

## [1.0.7] - 2025-12-25

### Improved - Parent Notice Layout

#### Separated Arabic and English Sections
- ✅ **Arabic section on top** - إشعار لأولياء الأمور (with RTL)
- ✅ **Horizontal divider** - Clear visual separation
- ✅ **English section below** - PARENT NOTICE (with LTR)
- ✅ **Better readability** - Each language has its own dedicated space
- ✅ **Improved spacing** - Better line height (1.8) for easier reading

#### Removed Print/Search Buttons
- ✅ **Cleaner PDF** - Removed "طباعة كشف الدرجات Print Grade Sheet"
- ✅ **Cleaner PDF** - Removed "بحث مرة أخرى Search Again"
- ✅ **Professional look** - No unnecessary buttons in PDF output
- ✅ **Focus on content** - Parent notice is now the clear call-to-action

#### Technical Changes
- Separated heading: "إشعار لأولياء الأمور" (top) and "PARENT NOTICE" (bottom)
- Added `<hr>` divider between Arabic and English sections
- Removed entire `.no_print` div with print/search buttons
- Updated CSS for better spacing and readability
- Adjusted line-height from 1.6 to 1.8 for better text flow

---

## [1.0.6] - 2025-12-25

### Added - PDF Layout Enhancements

#### Page Break for Better Organization
- ✅ **Page 1:** Student details, grades/marks, remarks
- ✅ **Page 2:** Key to Grading, Quick Overview, and other supporting sections
- ✅ **Clean separation:** Major sections now properly organized across pages

#### Parent Login Notice
- ✅ **Bilingual notice** - Arabic and English text
- ✅ **Login button** - Direct link to HMIS portal (https://hmis.hyperiontechhub.com/)
- ✅ **Professional design** - Styled box with school colors (#6D1B72)
- ✅ **Clear instructions** - Encourages parents to view dashboard and print results
- ✅ **Strategic placement** - Appears after remarks section on page 1

#### Technical Implementation
- Added `page-break-before: always` before grading sections
- Created `.parent-notice` CSS styling for print-friendly notice
- Ensured notice doesn't break across pages (`page-break-inside: avoid`)
- Button styled to match HMIS branding
- Responsive design that works in both PDF and screen view

#### User Benefits
- Parents can easily access online dashboard
- Better PDF organization with logical page breaks
- Professional appearance with branded login prompt
- Encourages digital engagement with HMIS platform

---

## [1.0.5] - 2025-12-25

### Fixed - Test PDF Generation

#### Added Dynamic Selection Interface
- ✅ **Dropdown selectors** - Added Class, Year, and Exam dropdowns to test section
- ✅ **No more hardcoded values** - Users select their own test parameters
- ✅ **Better validation** - Client-side validation ensures all selections are made
- ✅ **Improved error messages** - Shows which selections were used when no students found

#### Technical Implementation
- Integrated `educare_get_options()` for dynamic dropdown population
- Replaced hardcoded test values with user-selected values from dropdowns
- Added validation before AJAX request to prevent unnecessary server calls
- Enhanced error messages to help users troubleshoot (e.g., "No students found for Class: 1, Year: 20242025, Exam: 1ST TERM")

#### User Experience
- Users can now test with any Class/Year/Exam combination in their database
- Clear feedback when selected combination has no students
- More intuitive testing workflow

---

## [1.0.4] - 2025-12-25

### Fixed - Student Details Arabic Text (Critical Fix)

#### Comprehensive Font Replacement
- ✅ **Fixed student details section** - Arabic text now renders correctly
- ✅ **Multiple regex patterns** - Catches both `font-family: 'Times` and `font-family:'Times` (with/without space)
- ✅ **str_replace fallback** - Ultimate fallback that catches ANY Times New Roman pattern
- ✅ **Three-layer approach**:
  1. Regex with space after colon: `font-family: 'Times New Roman'`
  2. Regex without space: `font-family:'Times New Roman'`
  3. str_replace for any remaining instances

#### Enhanced CSS Selectors
- ✅ **Universal selector** - `[style*="font-family"]` catches all inline styles
- ✅ **Comprehensive targeting** - All table cells, headers, and wrappers covered
- ✅ **Small text included** - `<small>` tags now have proper font override
- ✅ **Deep nesting** - `table[style*="font-family"] td` for nested tables

#### Technical Details
```php
// Multi-pattern regex
preg_replace('/font-family:\s+[\'"]Times New Roman[\'"].../', ...); // Pattern 1
preg_replace('/font-family:[\'"]Times New Roman[\'"].../', ...);    // Pattern 2
preg_replace('/font-family:\s*[\'"]Times New Roman[\'"].../', ...); // Pattern 3

// Ultimate fallback
str_replace("'Times New Roman'", '"DejaVu Sans"...', $html);
str_replace('"Times New Roman"', '"DejaVu Sans"...', $html);
str_replace('Times New Roman', 'DejaVu Sans...', $html);
```

```css
/* Universal override */
[style*="font-family"] {
    font-family: "DejaVu Sans", "Arial Unicode MS", Arial, sans-serif !important;
}
```

---

## [1.0.3] - 2025-12-25

### Fixed - PDF Rendering Issues for Arabic RTL Template

#### Arabic Text Display Fix
- ✅ **Fixed Arabic text not showing** in student details section
- ✅ **Improved font replacement** - Now properly replaces Times New Roman with DejaVu Sans instead of removing it
- ✅ **Better CSS selectors** - Updated to match actual inline styles in HTML
- ✅ **Preserved text content** - All Arabic labels and values now render correctly

#### Student Photo Sizing Fix
- ✅ **Added `.student-photo` CSS class** with proper sizing constraints (max 100px × 120px)
- ✅ **Object-fit cover** - Photos maintain aspect ratio
- ✅ **Border and styling** - Matches template design
- ✅ **Photo placeholder** - Styled properly when photo is missing

#### Template CSS Alignment
- ✅ **Increased font sizes** - Student details use 10px (base+1) instead of 8px
- ✅ **Proper padding** - Increased to 3px 5px to match template
- ✅ **Line height** - Adjusted to 1.3 for better readability
- ✅ **Small text sizing** - Proper handling of `<small>` tags
- ✅ **Banner styling** - Added CSS for HMIS banner images
- ✅ **School address** - Proper styling with 11pt font size
- ✅ **Signature images** - Limited to 60px × 40px with object-fit
- ✅ **General images** - All images respect container boundaries

#### Technical Improvements
- **Font cascade**: Body font now includes fallback chain: DejaVu Sans → Arial Unicode MS → Arial → Times New Roman → serif
- **Selector improvements**: Better matching of inline styles with `td[style*="font-family"]`
- **Image handling**: All images (banner, photo, signatures) have proper constraints
- **RTL support**: Enhanced direction and text-align properties

---

## [1.0.2] - 2025-12-25

### Added - PDF Management Features

#### PDF Status Section
- ✅ **Added PDF Status management** section to mPDF settings page
- ✅ **Filter by filename** - Search PDFs by year or any text (e.g., 20242025, 20252026)
- ✅ **Total PDFs display** - Shows total count and filtered count
- ✅ **PDF file listing** - View all generated PDFs with filename, size, and date
- ✅ **Download PDFs** - Direct download links for each PDF
- ✅ **Delete individual PDFs** - Remove specific PDF files
- ✅ **Delete all PDFs** - Bulk delete all PDF files
- ✅ **Delete filtered PDFs** - Delete only the filtered subset of PDFs
- ✅ **Real-time filtering** - Instant filter updates as you type
- ✅ **Auto-refresh** - PDF list refreshes after test PDF generation

#### Integration
- Uses same AJAX handlers as main plugin (`educare_get_pdf_status`, `educare_delete_pdf`, `educare_delete_all_pdfs`)
- Consistent UI/UX with main plugin's PDF management interface
- Seamless integration with existing mPDF settings

---

## [1.0.1] - 2025-12-25

### Changed - Alignment with Main Plugin Updates

#### Template Support Updates
- **Updated template list** to reflect actual available templates in the educare ecosystem:
  - `educare_arabic_rtl_template` - Arabic RTL Template (from educare-custom-template)
  - `educare_custom_template` - Custom Template (from educare-custom-template)
  - `educare_modern_template` - Modern Template (from educare-modern-template)
  - `educare_default_results_card` - Default Results Card (from educare core)
- **Removed** non-existent `educare_bosi_arabic_rtl_template` reference
- **Updated** admin interface to show correct template names with plugin sources

#### Integration Improvements
- **Enhanced compatibility** with main plugin's `generate_html_content()` method
- **Added temp directory** configuration for mPDF to prevent write permission issues
- **Improved template detection** to work seamlessly with all available templates
- **Maintained backward compatibility** with existing installations

#### Documentation Updates
- **Updated README.md** with correct template names and sources
- **Updated admin page** template selection interface
- **Added CHANGELOG.md** to track version changes

### Technical Details

#### Files Modified
1. `educare-results-emailer-mpdf-addon.php`
   - Added `tempDir` configuration in mPDF initialization
   - Maintained existing template detection logic (no changes needed)
   
2. `admin/admin-page.php`
   - Updated available templates array with correct template IDs
   - Added plugin source information in template names
   - Improved description text for clarity

3. `README.md`
   - Updated template integration section
   - Corrected template function names
   - Added plugin source references

### Integration Points Verified

✅ **HTML Generation**: Compatible with main plugin's `generate_html_content()` method  
✅ **Template Detection**: Uses `educare_check_status('results_card_template')` correctly  
✅ **PDF Generation Flow**: Properly integrated with main plugin's `generate_mpdf_pdf()` call  
✅ **RTL Support**: Automatic detection for Arabic/RTL templates maintained  
✅ **Fallback Mechanism**: dompdf fallback for non-RTL templates preserved  

### Compatibility

- **Main Plugin**: educare-results-emailer v1.0.0+
- **WordPress**: 5.0+
- **PHP**: 7.4+
- **mPDF**: 8.0+

### Notes

- No breaking changes introduced
- Existing configurations remain valid
- Default settings unchanged (educare_arabic_rtl_template still default RTL template)
- All existing functionality preserved

---

## [1.0.0] - Initial Release

### Features
- Enhanced PDF generation with mPDF library
- Better Arabic and RTL text support
- Automatic template switching for RTL templates
- Configurable font families and sizes
- Fallback protection to dompdf
- Testing and verification tools

