<?php
/**
 * HMIS Arabic RTL legacy remarks — same structure as BOS legacy remarks, bilingual labels.
 *
 * Expects in scope: $remarks (object), $master_remark, $principal_remark (comment strings).
 *
 * @package Educare_Custom_Template
 */

if (! is_object($remarks)) {
	$remarks = json_decode(wp_json_encode($remarks));
}
$mm = isset($remarks->master_mistress) && is_object($remarks->master_mistress) ? $remarks->master_mistress : null;
$pr = isset($remarks->principal) && is_object($remarks->principal) ? $remarks->principal : null;

$mm_name = $mm && isset($mm->name) ? (string) $mm->name : '';
$pr_name = $pr && isset($pr->name) ? (string) $pr->name : '';

$mm_date = $mm && isset($mm->date) ? (string) $mm->date : '';
$pr_date = $pr && isset($pr->date) ? (string) $pr->date : '';

$mm_sig = '';
if ($mm && ! empty($mm->signature)) {
	$mm_sig = educare_get_attachment($mm->signature, true);
}
$pr_sig = '';
if ($pr && ! empty($pr->signature)) {
	$pr_sig = educare_get_attachment($pr->signature, true);
}
?>
<div class="remarks-legacy-text" dir="rtl">
	<div class="remarks-legacy-dotted-block">
		<div class="remarks-legacy-dotted-line">
			<div class="remarks-legacy-dotted-text-row">
				<span class="remarks-legacy-dotted-label remarks-legacy-dotted-label--stack">
					<span dir="rtl" class="remarks-legacy-dotted-label-ar"><?php echo esc_html( 'تعليق المعلم/المعلمة:' ); ?></span><br>
					<span dir="ltr" class="remarks-legacy-dotted-label-en"><?php echo esc_html( "CLASS TEACHER'S COMMENTS:" ); ?></span>
				</span>
				<span class="remarks-legacy-dotted-comment"><span dir="ltr" class="remarks-legacy-dotted-comment-inner"><?php echo esc_html($master_remark); ?></span></span>
			</div>
			<div class="remarks-legacy-dotted-rule-bar" role="presentation"></div>
		</div>
		<div class="remarks-legacy-dotted-line">
			<div class="remarks-legacy-dotted-text-row">
				<span class="remarks-legacy-dotted-label remarks-legacy-dotted-label--stack">
					<span dir="rtl" class="remarks-legacy-dotted-label-ar"><?php echo esc_html( 'ملاحظات مدير المدرسة:' ); ?></span><br>
					<span dir="ltr" class="remarks-legacy-dotted-label-en"><?php echo esc_html( "HEAD OF SCHOOL'S REMARKS:" ); ?></span>
				</span>
				<span class="remarks-legacy-dotted-comment"><span dir="ltr" class="remarks-legacy-dotted-comment-inner"><?php echo esc_html($principal_remark); ?></span></span>
			</div>
			<div class="remarks-legacy-dotted-rule-bar" role="presentation"></div>
		</div>
	</div>

	<div class="remarks-legacy-signatures">
		<div class="remarks-legacy-sign-col remarks-legacy-sign-col--head">
			<div class="remarks-legacy-sign-sig-above">
				<?php if ($pr_sig) : ?>
					<img src="<?php echo esc_url($pr_sig); ?>" alt="<?php echo esc_attr__('توقيع المدير / Head of School Signature', 'educare-custom-template'); ?>" class="remarks-legacy-signature-img">
				<?php endif; ?>
			</div>
			<div class="remarks-legacy-sign-rule" role="presentation"></div>
			<p class="remarks-legacy-sign-heading">
				<span dir="rtl" class="remarks-legacy-sign-heading-ar"><?php echo esc_html( 'اسم مدير المدرسة والتوقيع' ); ?></span><br>
				<span dir="ltr" class="remarks-legacy-sign-heading-en"><?php echo esc_html( "HEAD OF SCHOOL'S NAME & SIGNATURE" ); ?></span>
			</p>
			<p class="remarks-legacy-sign-name"><?php echo esc_html($pr_name); ?></p>
			<p class="remarks-legacy-date-line"><?php echo esc_html($pr_date); ?></p>
		</div>
		<div class="remarks-legacy-sign-col remarks-legacy-sign-col--teacher">
			<div class="remarks-legacy-sign-sig-above">
				<?php if ($mm_sig) : ?>
					<img src="<?php echo esc_url($mm_sig); ?>" alt="<?php echo esc_attr__('توقيع المعلم/المعلمة — Class Teacher Signature', 'educare-custom-template'); ?>" class="remarks-legacy-signature-img">
				<?php endif; ?>
			</div>
			<div class="remarks-legacy-sign-rule" role="presentation"></div>
			<p class="remarks-legacy-sign-heading">
				<span dir="rtl" class="remarks-legacy-sign-heading-ar"><?php echo esc_html( 'اسم المعلم/المعلمة والتوقيع' ); ?></span><br>
				<span dir="ltr" class="remarks-legacy-sign-heading-en"><?php echo esc_html( "CLASS TEACHER'S NAME & SIGNATURE" ); ?></span>
			</p>
			<p class="remarks-legacy-sign-name"><?php echo esc_html($mm_name); ?></p>
			<p class="remarks-legacy-date-line"><?php echo esc_html($mm_date); ?></p>
		</div>
	</div>
</div>
