<?php
/**
 * BOS legacy: remarks above dotted rules; signature above solid rule; name & calendar date centered under headings.
 *
 * Expects in scope: $remarks (object), $master_remark, $principal_remark (comment strings).
 *
 * @package Educare_Custom_Template
 */

if ( ! is_object( $remarks ) ) {
	$remarks = json_decode( wp_json_encode( $remarks ) );
}
$mm = isset( $remarks->master_mistress ) && is_object( $remarks->master_mistress ) ? $remarks->master_mistress : null;
$pr = isset( $remarks->principal ) && is_object( $remarks->principal ) ? $remarks->principal : null;

$mm_name = $mm && isset( $mm->name ) ? (string) $mm->name : '';
$pr_name = $pr && isset( $pr->name ) ? (string) $pr->name : '';

$mm_date = $mm && isset( $mm->date ) ? (string) $mm->date : '';
$pr_date = $pr && isset( $pr->date ) ? (string) $pr->date : '';

$mm_sig = '';
if ( $mm && ! empty( $mm->signature ) ) {
	$mm_sig = educare_get_attachment( $mm->signature, true );
}
$pr_sig = '';
if ( $pr && ! empty( $pr->signature ) ) {
	$pr_sig = educare_get_attachment( $pr->signature, true );
}
?>
<div class="remarks-legacy-text">
	<div class="remarks-legacy-dotted-block">
		<div class="remarks-legacy-dotted-line">
			<div class="remarks-legacy-dotted-text-row">
				<span class="remarks-legacy-dotted-label"><?php esc_html_e( "CLASS TEACHER'S COMMENTS:", 'educare-custom-template' ); ?></span>
				<span class="remarks-legacy-dotted-comment"><?php echo esc_html( $master_remark ); ?></span>
			</div>
			<div class="remarks-legacy-dotted-rule-bar" role="presentation"></div>
		</div>
		<div class="remarks-legacy-dotted-line">
			<div class="remarks-legacy-dotted-text-row">
				<span class="remarks-legacy-dotted-label"><?php esc_html_e( "HEAD OF SCHOOL'S REMARKS:", 'educare-custom-template' ); ?></span>
				<span class="remarks-legacy-dotted-comment"><?php echo esc_html( $principal_remark ); ?></span>
			</div>
			<div class="remarks-legacy-dotted-rule-bar" role="presentation"></div>
		</div>
	</div>

	<div class="remarks-legacy-signatures">
		<div class="remarks-legacy-sign-col remarks-legacy-sign-col--head">
			<div class="remarks-legacy-sign-sig-above">
				<?php if ( $pr_sig ) : ?>
					<img src="<?php echo esc_url( $pr_sig ); ?>" alt="<?php echo esc_attr__( 'Head of School Signature', 'educare-custom-template' ); ?>" class="remarks-legacy-signature-img">
				<?php endif; ?>
			</div>
			<div class="remarks-legacy-sign-rule" role="presentation"></div>
			<p class="remarks-legacy-sign-heading"><?php esc_html_e( "HEAD OF SCHOOL'S NAME & SIGNATURE", 'educare-custom-template' ); ?></p>
			<p class="remarks-legacy-sign-name"><?php echo esc_html( $pr_name ); ?></p>
			<p class="remarks-legacy-date-line"><?php echo esc_html( $pr_date ); ?></p>
		</div>
		<div class="remarks-legacy-sign-col remarks-legacy-sign-col--teacher">
			<div class="remarks-legacy-sign-sig-above">
				<?php if ( $mm_sig ) : ?>
					<img src="<?php echo esc_url( $mm_sig ); ?>" alt="<?php echo esc_attr__( 'Class Teacher Signature', 'educare-custom-template' ); ?>" class="remarks-legacy-signature-img">
				<?php endif; ?>
			</div>
			<div class="remarks-legacy-sign-rule" role="presentation"></div>
			<p class="remarks-legacy-sign-heading"><?php esc_html_e( "CLASS TEACHER'S NAME & SIGNATURE", 'educare-custom-template' ); ?></p>
			<p class="remarks-legacy-sign-name"><?php echo esc_html( $mm_name ); ?></p>
			<p class="remarks-legacy-date-line"><?php echo esc_html( $mm_date ); ?></p>
		</div>
	</div>
</div>
