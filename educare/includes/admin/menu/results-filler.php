<?php
/**
 * Results Filler Wizard admin page.
 *
 * @package Educare
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('educare_filler_user_can') || !educare_filler_user_can()) {
    wp_die(esc_html__('You do not have permission to use the Results Filler.', 'educare'));
}

global $wpdb;
$results_table = $wpdb->prefix . 'educare_results';

$classes = $wpdb->get_col("SELECT DISTINCT Class FROM $results_table WHERE Class != '' ORDER BY Class ASC");
$exams = $wpdb->get_col("SELECT DISTINCT Exam FROM $results_table WHERE Exam != '' ORDER BY Exam ASC");
$years = $wpdb->get_col("SELECT DISTINCT Year FROM $results_table WHERE Year != '' ORDER BY Year DESC");

if (function_exists('educare_check_settings')) {
    $merge_settings = static function ($key, $list) {
        $raw = educare_check_settings($key);
        $extra = array();
        if (is_object($raw)) {
            $extra = array_keys((array) $raw);
        } elseif (is_array($raw)) {
            $extra = array_keys($raw);
        }
        return array_values(array_unique(array_filter(array_merge((array) $list, $extra))));
    };
    $classes = $merge_settings('Class', $classes);
    $exams = $merge_settings('Exam', $exams);
    $years = $merge_settings('Year', $years);
}

$comment_presets = array(
    __('She is a dedicated student, more practice is encouraged', 'educare'),
    __('He is a dedicated student, more practice is encouraged', 'educare'),
    __('She is a well-behaved and dedicated student, more practice is encouraged', 'educare'),
    __('She is a well-behaved and focused learner, more practice is encouraged', 'educare'),
    __('He has enthusiasm towards learning, more practice is encouraged', 'educare'),
    __('She has enthusiasm towards learning, more practice is encouraged', 'educare'),
    __('She shows strong interest in her studies, more practice is encouraged', 'educare'),
    __('He has developed a better attitude towards grading, more practice is encouraged', 'educare'),
    __('She has developed a better attitude towards grading, more practice is encouraged', 'educare'),
    __('He shows steady progress in his classwork, more practice is encouraged', 'educare'),
);

$import_url = admin_url('admin.php?page=educare-result-import');
$export_url = admin_url('admin.php?page=educare-result-export');
?>
<div class="wrap erf-wrap">
	<div class="erf-app" id="educare-results-filler"
		data-ajax-url="<?php echo esc_url(admin_url('admin-ajax.php')); ?>"
		data-nonce="<?php echo esc_attr(wp_create_nonce('educare_results_filler')); ?>"
		data-import-url="<?php echo esc_url($import_url); ?>"
		data-export-url="<?php echo esc_url($export_url); ?>">

		<header class="erf-hero">
			<div>
				<p class="erf-eyebrow"><?php esc_html_e('Educare', 'educare'); ?></p>
				<h1><?php esc_html_e('Results Filler', 'educare'); ?></h1>
				<p class="erf-lead"><?php esc_html_e('Enter subject totals once. We split them into CA1–CA3 and Exam, then you add ratings and comments — ready for Result Import.', 'educare'); ?></p>
			</div>
			<ol class="erf-steps" aria-label="<?php esc_attr_e('Wizard steps', 'educare'); ?>">
				<li class="is-active" data-step-indicator="1"><span>1</span><?php esc_html_e('Load', 'educare'); ?></li>
				<li data-step-indicator="2"><span>2</span><?php esc_html_e('Totals', 'educare'); ?></li>
				<li data-step-indicator="3"><span>3</span><?php esc_html_e('Skills', 'educare'); ?></li>
				<li data-step-indicator="4"><span>4</span><?php esc_html_e('Download', 'educare'); ?></li>
			</ol>
		</header>

		<div class="erf-alert" id="erf-alert" hidden></div>

		<!-- Step 1 -->
		<section class="erf-panel is-active" data-step="1">
			<div class="erf-cards">
				<article class="erf-card">
					<h2><?php esc_html_e('Upload a Results Template', 'educare'); ?></h2>
					<p><?php esc_html_e('Use a file from Result Export. Best if you already downloaded one.', 'educare'); ?></p>
					<label class="erf-dropzone" id="erf-dropzone">
						<input type="file" id="erf-file" accept=".xlsx,.xls,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" hidden>
						<strong><?php esc_html_e('Drop Excel here or click to browse', 'educare'); ?></strong>
						<span><?php esc_html_e('.xlsx from Educare Result Export', 'educare'); ?></span>
					</label>
					<p class="erf-hint">
						<a href="<?php echo esc_url($export_url); ?>"><?php esc_html_e('Open Result Export', 'educare'); ?></a>
					</p>
				</article>

				<article class="erf-card">
					<h2><?php esc_html_e('Or generate from Educare', 'educare'); ?></h2>
					<p><?php esc_html_e('Build a fresh template for a class, exam and year.', 'educare'); ?></p>
					<div class="erf-form-grid">
						<label>
							<span><?php esc_html_e('Class', 'educare'); ?></span>
							<select id="erf-class">
								<option value=""><?php esc_html_e('Select class…', 'educare'); ?></option>
								<?php foreach ((array) $classes as $class) : ?>
									<option value="<?php echo esc_attr($class); ?>"><?php echo esc_html($class); ?></option>
								<?php endforeach; ?>
							</select>
						</label>
						<label>
							<span><?php esc_html_e('Exam', 'educare'); ?></span>
							<select id="erf-exam">
								<option value=""><?php esc_html_e('Select exam…', 'educare'); ?></option>
								<?php foreach ((array) $exams as $exam) : ?>
									<option value="<?php echo esc_attr($exam); ?>"><?php echo esc_html($exam); ?></option>
								<?php endforeach; ?>
							</select>
						</label>
						<label>
							<span><?php esc_html_e('Year', 'educare'); ?></span>
							<select id="erf-year">
								<option value=""><?php esc_html_e('Select year…', 'educare'); ?></option>
								<?php foreach ((array) $years as $year) : ?>
									<option value="<?php echo esc_attr($year); ?>"><?php echo esc_html($year); ?></option>
								<?php endforeach; ?>
							</select>
						</label>
					</div>

					<details class="erf-copy-skills" id="erf-copy-skills">
						<summary><?php esc_html_e('Optional: copy ratings & comments from a previous exam', 'educare'); ?></summary>
						<p class="erf-hint"><?php esc_html_e('Leave blank to start fresh. You can still edit every rating and comment on the Skills step.', 'educare'); ?></p>
						<div class="erf-form-grid">
							<label>
								<span><?php esc_html_e('Previous class', 'educare'); ?></span>
								<select id="erf-copy-class">
									<option value=""><?php esc_html_e('Same as above / skip…', 'educare'); ?></option>
									<?php foreach ((array) $classes as $class) : ?>
										<option value="<?php echo esc_attr($class); ?>"><?php echo esc_html($class); ?></option>
									<?php endforeach; ?>
								</select>
							</label>
							<label>
								<span><?php esc_html_e('Previous exam', 'educare'); ?></span>
								<select id="erf-copy-exam">
									<option value=""><?php esc_html_e('Select previous exam…', 'educare'); ?></option>
									<?php foreach ((array) $exams as $exam) : ?>
										<option value="<?php echo esc_attr($exam); ?>"><?php echo esc_html($exam); ?></option>
									<?php endforeach; ?>
								</select>
							</label>
							<label>
								<span><?php esc_html_e('Previous year', 'educare'); ?></span>
								<select id="erf-copy-year">
									<option value=""><?php esc_html_e('Any / select year…', 'educare'); ?></option>
									<?php foreach ((array) $years as $year) : ?>
										<option value="<?php echo esc_attr($year); ?>"><?php echo esc_html($year); ?></option>
									<?php endforeach; ?>
								</select>
							</label>
						</div>
					</details>

					<button type="button" class="erf-btn erf-btn-primary" id="erf-generate"><?php esc_html_e('Generate template', 'educare'); ?></button>
				</article>
			</div>
		</section>

		<!-- Step 2 -->
		<section class="erf-panel" data-step="2" hidden>
			<div class="erf-toolbar">
				<div>
					<h2 id="erf-scores-heading"><?php esc_html_e('Subject scores', 'educare'); ?></h2>
					<p class="erf-meta" id="erf-totals-meta"></p>
					<div class="erf-mode-toggle" role="group" aria-label="<?php esc_attr_e('Entry mode', 'educare'); ?>">
						<button type="button" class="erf-mode-btn is-active" data-mode="totals" id="erf-mode-totals">
							<?php esc_html_e('Exam only (out of 100)', 'educare'); ?>
						</button>
						<button type="button" class="erf-mode-btn" data-mode="ca_total" id="erf-mode-ca-total">
							<?php esc_html_e('Exam + CA total', 'educare'); ?>
						</button>
						<button type="button" class="erf-mode-btn" data-mode="parts" id="erf-mode-parts">
							<?php esc_html_e('Exam + CA1–CA3', 'educare'); ?>
						</button>
					</div>
					<p class="erf-hint" id="erf-mode-hint"></p>
				</div>
				<div class="erf-toolbar-actions">
					<button type="button" class="erf-btn erf-btn-scan" id="erf-scan-btn">
						<?php esc_html_e('Scan marksheets (AI)', 'educare'); ?>
					</button>
					<button type="button" class="erf-btn erf-btn-icon" id="erf-ocr-settings-btn" title="<?php esc_attr_e('AI OCR settings', 'educare'); ?>" aria-label="<?php esc_attr_e('AI OCR settings', 'educare'); ?>">&#9881;</button>
					<label class="erf-photo-btn">
						<input type="file" id="erf-photo" accept="image/*" hidden>
						<?php esc_html_e('Pin marksheet photo', 'educare'); ?>
					</label>
					<button type="button" class="erf-btn" id="erf-clear-photo" hidden><?php esc_html_e('Hide photo', 'educare'); ?></button>
				</div>
			</div>

			<div class="erf-workbench">
				<div class="erf-grid-wrap">
					<table class="erf-grid" id="erf-totals-grid">
						<thead></thead>
						<tbody></tbody>
					</table>
				</div>
				<aside class="erf-photo-pane" id="erf-photo-pane" hidden>
					<p><?php esc_html_e('Marksheet reference (stays on your device)', 'educare'); ?></p>
					<img id="erf-photo-preview" alt="<?php esc_attr_e('Marksheet reference', 'educare'); ?>">
				</aside>
			</div>

			<footer class="erf-footer">
				<button type="button" class="erf-btn" data-goto="1"><?php esc_html_e('Back', 'educare'); ?></button>
				<button type="button" class="erf-btn erf-btn-primary" id="erf-to-skills"><?php esc_html_e('Continue to skills & comments', 'educare'); ?></button>
			</footer>
		</section>

		<!-- Step 3 -->
		<section class="erf-panel" data-step="3" hidden>
			<div class="erf-toolbar">
				<div>
					<h2><?php esc_html_e('Ratings & Master/Mistress comments', 'educare'); ?></h2>
					<p class="erf-meta"><?php esc_html_e('Tap a student, set 1–5 scores, pick or type a comment.', 'educare'); ?></p>
				</div>
				<div class="erf-toolbar-actions">
					<button type="button" class="erf-btn" id="erf-load-skills-btn">
						<?php esc_html_e('Load previous skills', 'educare'); ?>
					</button>
				</div>
			</div>

			<div class="erf-skills-layout">
				<nav class="erf-student-list" id="erf-student-list" aria-label="<?php esc_attr_e('Students', 'educare'); ?>"></nav>
				<div class="erf-skills-editor" id="erf-skills-editor">
					<p class="erf-empty"><?php esc_html_e('Select a student to edit ratings.', 'educare'); ?></p>
				</div>
			</div>

			<details class="erf-presets">
				<summary><?php esc_html_e('Comment presets', 'educare'); ?></summary>
				<div class="erf-chips" id="erf-comment-presets">
					<?php foreach ($comment_presets as $preset) : ?>
						<button type="button" class="erf-chip" data-comment="<?php echo esc_attr($preset); ?>"><?php echo esc_html($preset); ?></button>
					<?php endforeach; ?>
				</div>
			</details>

			<footer class="erf-footer">
				<button type="button" class="erf-btn" data-goto="2"><?php esc_html_e('Back', 'educare'); ?></button>
				<button type="button" class="erf-btn erf-btn-primary" id="erf-to-finish"><?php esc_html_e('Preview & download', 'educare'); ?></button>
			</footer>
		</section>

		<!-- Step 4 -->
		<section class="erf-panel" data-step="4" hidden>
			<div class="erf-finish">
				<h2><?php esc_html_e('Ready to download', 'educare'); ?></h2>
				<p id="erf-finish-summary" class="erf-meta"></p>
				<div class="erf-preview-box" id="erf-split-preview"></div>
				<div class="erf-finish-actions">
					<button type="button" class="erf-btn erf-btn-primary" id="erf-build"><?php esc_html_e('Build & download Excel', 'educare'); ?></button>
					<a class="erf-btn" id="erf-import-link" href="<?php echo esc_url($import_url); ?>"><?php esc_html_e('Go to Result Import', 'educare'); ?></a>
				</div>
				<p class="erf-hint"><?php esc_html_e('After downloading, import the file on Result Import to update Educare.', 'educare'); ?></p>
				<footer class="erf-footer">
					<button type="button" class="erf-btn" data-goto="3"><?php esc_html_e('Back', 'educare'); ?></button>
					<button type="button" class="erf-btn" id="erf-restart"><?php esc_html_e('Start over', 'educare'); ?></button>
				</footer>
			</div>
		</section>

		<!-- Load previous skills -->
		<div class="erf-modal" id="erf-skills-modal" hidden role="dialog" aria-modal="true" aria-labelledby="erf-skills-modal-title">
			<div class="erf-modal-card">
				<header class="erf-modal-head">
					<h2 id="erf-skills-modal-title"><?php esc_html_e('Load previous skills', 'educare'); ?></h2>
					<button type="button" class="erf-btn erf-btn-icon" id="erf-skills-modal-close" aria-label="<?php esc_attr_e('Close', 'educare'); ?>">&times;</button>
				</header>
				<div class="erf-modal-body">
					<p class="erf-hint"><?php esc_html_e('Copy ratings and Master/Mistress comments from an earlier Class / Exam / Year. Students are matched by registration number, then roll number, then name. You can still edit everything after loading.', 'educare'); ?></p>
					<div class="erf-form-grid">
						<label>
							<span><?php esc_html_e('Previous class', 'educare'); ?></span>
							<select id="erf-skills-class">
								<option value=""><?php esc_html_e('Select class…', 'educare'); ?></option>
								<?php foreach ((array) $classes as $class) : ?>
									<option value="<?php echo esc_attr($class); ?>"><?php echo esc_html($class); ?></option>
								<?php endforeach; ?>
							</select>
						</label>
						<label>
							<span><?php esc_html_e('Previous exam', 'educare'); ?></span>
							<select id="erf-skills-exam">
								<option value=""><?php esc_html_e('Select exam…', 'educare'); ?></option>
								<?php foreach ((array) $exams as $exam) : ?>
									<option value="<?php echo esc_attr($exam); ?>"><?php echo esc_html($exam); ?></option>
								<?php endforeach; ?>
							</select>
						</label>
						<label>
							<span><?php esc_html_e('Previous year', 'educare'); ?></span>
							<select id="erf-skills-year">
								<option value=""><?php esc_html_e('Any / select year…', 'educare'); ?></option>
								<?php foreach ((array) $years as $year) : ?>
									<option value="<?php echo esc_attr($year); ?>"><?php echo esc_html($year); ?></option>
								<?php endforeach; ?>
							</select>
						</label>
					</div>
					<label class="erf-switch">
						<input type="checkbox" id="erf-skills-replace" checked>
						<span><?php esc_html_e('Replace ratings and comments already entered', 'educare'); ?></span>
					</label>
					<p class="erf-alert erf-inline-alert" id="erf-skills-modal-msg" hidden></p>
				</div>
				<footer class="erf-modal-foot">
					<button type="button" class="erf-btn" id="erf-skills-modal-cancel"><?php esc_html_e('Cancel', 'educare'); ?></button>
					<button type="button" class="erf-btn erf-btn-primary" id="erf-skills-modal-apply"><?php esc_html_e('Load skills', 'educare'); ?></button>
				</footer>
			</div>
		</div>

		<!-- AI OCR: scan queue + review -->
		<div class="erf-modal" id="erf-scan-modal" hidden role="dialog" aria-modal="true" aria-labelledby="erf-scan-title">
			<div class="erf-modal-card erf-modal-wide">
				<header class="erf-modal-head">
					<h2 id="erf-scan-title"><?php esc_html_e('Scan marksheets', 'educare'); ?></h2>
					<button type="button" class="erf-btn erf-btn-icon" id="erf-scan-close" aria-label="<?php esc_attr_e('Close', 'educare'); ?>">&times;</button>
				</header>

				<div class="erf-modal-body">
					<!-- View 1: queue -->
					<div id="erf-scan-view-queue">
						<p class="erf-mode-banner" id="erf-scan-mode-banner"></p>
						<p class="erf-hint" id="erf-scan-engine-note"></p>
						<label class="erf-dropzone erf-dropzone-sm" id="erf-scan-drop">
							<input type="file" id="erf-scan-files" accept="image/jpeg,image/png,image/webp" multiple hidden>
							<strong><?php esc_html_e('Drop marksheet photos here or click to choose', 'educare'); ?></strong>
							<span><?php esc_html_e('Any number of JPG / PNG / WebP images. They are read one at a time.', 'educare'); ?></span>
						</label>
						<ul class="erf-queue" id="erf-scan-queue"></ul>
						<p class="erf-hint"><?php esc_html_e('Gemini free-tier limits apply. When it is busy or out of quota, the remaining images are read on your device instead.', 'educare'); ?></p>
					</div>

					<!-- View 2: review -->
					<div id="erf-scan-view-review" hidden>
						<p class="erf-meta" id="erf-review-summary"></p>
						<p class="erf-modal-status" id="erf-review-status" hidden></p>
						<div id="erf-review-body"></div>
					</div>
				</div>

				<footer class="erf-modal-foot">
					<button type="button" class="erf-btn" id="erf-scan-cancel" hidden><?php esc_html_e('Stop', 'educare'); ?></button>
					<button type="button" class="erf-btn" id="erf-scan-clear" hidden><?php esc_html_e('Clear images', 'educare'); ?></button>
					<button type="button" class="erf-btn" id="erf-review-back" hidden><?php esc_html_e('Back to images', 'educare'); ?></button>
					<button type="button" class="erf-btn erf-btn-primary" id="erf-scan-review" hidden><?php esc_html_e('Review results', 'educare'); ?></button>
					<button type="button" class="erf-btn erf-btn-primary" id="erf-review-apply" hidden><?php esc_html_e('Apply to grid', 'educare'); ?></button>
				</footer>
			</div>
		</div>

		<!-- AI OCR settings -->
		<div class="erf-modal" id="erf-ocr-settings" hidden role="dialog" aria-modal="true" aria-labelledby="erf-ocr-settings-title">
			<div class="erf-modal-card">
				<header class="erf-modal-head">
					<h2 id="erf-ocr-settings-title"><?php esc_html_e('AI OCR settings', 'educare'); ?></h2>
					<button type="button" class="erf-btn erf-btn-icon" id="erf-ocr-settings-close" aria-label="<?php esc_attr_e('Close', 'educare'); ?>">&times;</button>
				</header>
				<div class="erf-modal-body">
					<p class="erf-hint"><?php esc_html_e('Gemini reads handwriting best. Without a key (or when the free limit is reached) photos are read on your device with Tesseract, which is private but less accurate.', 'educare'); ?></p>
					<p class="erf-warn-note"><?php esc_html_e('Privacy: on Google\'s free tier, images you send may be used to improve Google products. They can contain student names and scores. Turn Gemini off to keep everything on this device.', 'educare'); ?></p>

					<label class="erf-switch">
						<input type="checkbox" id="erf-ocr-enabled">
						<span><?php esc_html_e('Use Gemini (free Google AI Studio key)', 'educare'); ?></span>
					</label>

					<label class="erf-field">
						<span><?php esc_html_e('Gemini API key', 'educare'); ?></span>
						<input type="password" id="erf-ocr-key" autocomplete="off" placeholder="<?php esc_attr_e('Paste your key', 'educare'); ?>">
						<small id="erf-ocr-key-status"></small>
					</label>
					<p class="erf-hint">
						<a href="https://aistudio.google.com/apikey" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Get a free key in Google AI Studio', 'educare'); ?></a>
					</p>

					<label class="erf-field">
						<span><?php esc_html_e('Model', 'educare'); ?></span>
						<input type="text" id="erf-ocr-model" autocomplete="off">
						<small><?php esc_html_e('Use a Flash or Flash-Lite model that is free in your AI Studio. Google changes the lineup, so edit this if a model is retired.', 'educare'); ?></small>
					</label>

					<p class="erf-alert erf-inline-alert" id="erf-ocr-settings-msg" hidden></p>
				</div>
				<footer class="erf-modal-foot">
					<button type="button" class="erf-btn" id="erf-ocr-clear-key"><?php esc_html_e('Remove key', 'educare'); ?></button>
					<button type="button" class="erf-btn" id="erf-ocr-test"><?php esc_html_e('Test key', 'educare'); ?></button>
					<button type="button" class="erf-btn erf-btn-primary" id="erf-ocr-save"><?php esc_html_e('Save', 'educare'); ?></button>
				</footer>
			</div>
		</div>

		<div class="erf-loading" id="erf-loading" hidden>
			<div class="erf-spinner"></div>
			<p id="erf-loading-text"><?php esc_html_e('Working…', 'educare'); ?></p>
		</div>
	</div>
</div>
