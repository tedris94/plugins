<?php
defined( 'ABSPATH' ) || die();
?>
<div class="row">
	<div class="col-md-12">
		<div class="text-center wlsm-section-heading-block">
			<span class="wlsm-section-heading"><i class="fas fa-chart-bar"></i> <?php esc_html_e( 'Inventory Reports', 'school-management' ); ?></span>
		</div>
		<ul class="nav nav-tabs mt-3" role="tablist">
			<li class="nav-item"><a class="nav-link active" data-toggle="tab" href="#inv-stock"><?php esc_html_e( 'Stock On Hand', 'school-management' ); ?></a></li>
			<li class="nav-item"><a class="nav-link" data-toggle="tab" href="#inv-low"><?php esc_html_e( 'Low Stock', 'school-management' ); ?></a></li>
			<li class="nav-item"><a class="nav-link" data-toggle="tab" href="#inv-movements"><?php esc_html_e( 'Movement Ledger', 'school-management' ); ?></a></li>
		</ul>
		<div class="tab-content mt-3">
			<div class="tab-pane fade show active" id="inv-stock">
				<table class="table table-bordered" id="wlsm-inv-report-stock-table"><thead><tr class="bg-primary text-white"><th><?php esc_html_e( 'SKU', 'school-management' ); ?></th><th><?php esc_html_e( 'Item', 'school-management' ); ?></th><th><?php esc_html_e( 'Store', 'school-management' ); ?></th><th><?php esc_html_e( 'Qty', 'school-management' ); ?></th><th><?php esc_html_e( 'Reorder', 'school-management' ); ?></th><th><?php esc_html_e( 'Value', 'school-management' ); ?></th></tr></thead></table>
			</div>
			<div class="tab-pane fade" id="inv-low">
				<table class="table table-bordered" id="wlsm-inv-report-low-table"><thead><tr class="bg-primary text-white"><th><?php esc_html_e( 'SKU', 'school-management' ); ?></th><th><?php esc_html_e( 'Item', 'school-management' ); ?></th><th><?php esc_html_e( 'Qty', 'school-management' ); ?></th><th><?php esc_html_e( 'Reorder Level', 'school-management' ); ?></th></tr></thead></table>
			</div>
			<div class="tab-pane fade" id="inv-movements">
				<table class="table table-bordered" id="wlsm-inv-report-movements-table"><thead><tr class="bg-primary text-white"><th><?php esc_html_e( 'Date', 'school-management' ); ?></th><th><?php esc_html_e( 'Type', 'school-management' ); ?></th><th><?php esc_html_e( 'Item', 'school-management' ); ?></th><th><?php esc_html_e( 'Store', 'school-management' ); ?></th><th><?php esc_html_e( 'Qty Delta', 'school-management' ); ?></th><th><?php esc_html_e( 'Reference', 'school-management' ); ?></th></tr></thead></table>
			</div>
		</div>
	</div>
</div>
