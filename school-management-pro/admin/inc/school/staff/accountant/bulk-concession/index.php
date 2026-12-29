<?php
defined( 'ABSPATH' ) || die();

$school_id = $current_school['id'];
$session_id = $current_session['ID'];

$search_fields = WLSM_Helper::search_field_list();
$classes       = WLSM_M_Staff_Class::fetch_classes( $school_id );

// Fetch all concession types for the school with class information
global $wpdb;
$concession_types = $wpdb->get_results( $wpdb->prepare(
	'SELECT ct.ID, ct.concession_name, ct.concession_type, ct.percentage_value, ct.fixed_amount, ct.is_active, c.label as class_label 
	FROM ' . WLSM_CONCESSION_TYPES . ' as ct
	JOIN ' . WLSM_CLASSES . ' as c ON c.ID = ct.class_id
	WHERE ct.school_id = %d AND ct.is_active = 1
	ORDER BY ct.concession_name ASC, c.label ASC',
	$school_id
) );
?>
<div class="row">
	<div class="col-md-12">
		<div class="text-center wlsm-section-heading-block">
			<span class="wlsm-section-heading">
				<i class="fas fa-users-cog"></i>
				<?php esc_html_e( 'Bulk Concession Assignment', 'school-management' ); ?>
			</span>
		</div>
		<div class="wlsm-bulk-concession-block wlsm-form-section">
			<div class="row">
				<div class="col-md-12">
					<form action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" method="post" id="wlsm-bulk-concession-form" class="mb-3">
						<?php
						$nonce_action = 'bulk-concession-assignment';
						$nonce = wp_create_nonce( $nonce_action );
						?>
						<input type="hidden" name="<?php echo esc_attr( $nonce_action ); ?>" value="<?php echo esc_attr( $nonce ); ?>">
						<input type="hidden" name="action" value="wlsm-bulk-concession-assignment">

						<div class="row">
							<div class="col-md-12">
								<div class="h6 text-secondary wlsm-font-bold">
									<span class="border-bottom"><?php esc_html_e( 'Filter Students', 'school-management' ); ?></span>
								</div>
							</div>
						</div>

						<div class="form-row">
							<div class="form-group col-md-12">
								<div class="form-check form-check-inline">
									<input checked class="form-check-input" type="radio" name="search_students_by" id="wlsm_bulk_search_by_keyword" value="search_by_keyword">
									<label class="ml-1 form-check-label wlsm-font-bold" for="wlsm_bulk_search_by_keyword">
										<?php esc_html_e( 'Search By Keyword', 'school-management' ); ?>
									</label>
								</div>
								<?php if ( ! $restrict_to_section ) { ?>
								<div class="form-check form-check-inline">
									<input class="form-check-input" type="radio" name="search_students_by" id="wlsm_bulk_search_by_class" value="search_by_class">
									<label class="ml-1 form-check-label wlsm-font-bold" for="wlsm_bulk_search_by_class">
										<?php esc_html_e( 'Search By Class', 'school-management' ); ?>
									</label>
								</div>
								<?php } ?>
							</div>
						</div>

						<div class="wlsm-search-students wlsm-bulk-search-keyword-students pt-2">
							<div class="row">
								<div class="col-md-8 mb-1">
									<div class="h6">
										<span class="text-secondary border-bottom">
										<?php esc_html_e( 'Search Student By Keyword', 'school-management' ); ?>
										</span>
									</div>
								</div>
							</div>
							<div class="form-row">
								<div class="form-group col-md-6">
									<label for="wlsm_bulk_search_field" class="wlsm-font-bold">
										<?php esc_html_e( 'Search Field', 'school-management' ); ?>:
									</label>
									<select name="search_field" class="form-control selectpicker" id="wlsm_bulk_search_field" data-live-search="true">
										<option value=""><?php esc_html_e( 'Select Search Field', 'school-management' ); ?></option>
										<?php foreach ( $search_fields as $key => $value ) { ?>
										<option value="<?php echo esc_attr( $key ); ?>">
											<?php echo esc_html( $value ); ?>
										</option>
										<?php } ?>
									</select>
								</div>
								<div class="form-group col-md-6">
									<label for="wlsm_bulk_search_keyword" class="wlsm-font-bold">
										<?php esc_html_e( 'Keyword', 'school-management' ); ?>:
									</label>
									<input type="text" name="search_keyword" class="form-control" id="wlsm_bulk_search_keyword" placeholder="<?php esc_attr_e( 'Enter Search Keyword', 'school-management' ); ?>">
								</div>
							</div>
						</div>

						<div class="wlsm-search-students wlsm-bulk-search-class-students pt-2 wlsm-bulk-class-section" style="display: none;">
							<div class="row">
								<div class="col-md-8 mb-1">
									<div class="h6">
										<span class="text-secondary border-bottom">
										<?php esc_html_e( 'Search Students By Class', 'school-management' ); ?>
										</span>
									</div>
								</div>
							</div>
							<div class="form-row">
								<div class="form-group col-md-4">
									<label for="wlsm_bulk_class" class="wlsm-font-bold">
										<?php esc_html_e( 'Class', 'school-management' ); ?>:
									</label>
									<select name="class_id" class="form-control selectpicker" id="wlsm_bulk_class" data-live-search="true" data-nonce="<?php echo esc_attr( wp_create_nonce( 'get-class-sections' ) ); ?>">
										<option value=""><?php esc_html_e( 'Select Class', 'school-management' ); ?></option>
										<?php foreach ( $classes as $class ) { ?>
										<option value="<?php echo esc_attr( $class->ID ); ?>">
											<?php echo esc_html( WLSM_M_Class::get_label_text( $class->label ) ); ?>
										</option>
										<?php } ?>
									</select>
								</div>
								<div class="form-group col-md-4">
									<label for="wlsm_bulk_section" class="wlsm-font-bold">
										<?php esc_html_e( 'Section', 'school-management' ); ?>:
									</label>
									<select name="section_id" class="form-control selectpicker wlsm_section" id="wlsm_bulk_section" data-live-search="true" data-nonce="<?php echo esc_attr( wp_create_nonce( 'get-class-sections' ) ); ?>" title="<?php esc_attr_e( 'All Sections', 'school-management' ); ?>" data-all-sections="1">
										<option value=""><?php esc_html_e( 'All Sections', 'school-management' ); ?></option>
									</select>
								</div>
							</div>
						</div>

						<div class="form-row">
							<div class="col-md-12">
								<button type="button" class="btn btn-sm btn-outline-primary" id="wlsm-bulk-search-students-btn">
									<i class="fas fa-search"></i>&nbsp;
									<?php esc_html_e( 'Search Students', 'school-management' ); ?>
								</button>
							</div>
						</div>

						<!-- Concession Selection Section -->
						<div id="wlsm-concession-selection-card" style="display: none;">
							<div class="row mt-3">
								<div class="col-md-12">
									<div class="h6 text-secondary wlsm-font-bold">
										<span class="border-bottom"><?php esc_html_e( 'Select Concession Type', 'school-management' ); ?></span>
									</div>
								</div>
							</div>
							<div class="form-row">
								<div class="form-group col-md-12">
									<label for="wlsm_bulk_concession_type" class="wlsm-font-bold">
										<?php esc_html_e( 'Concession Type', 'school-management' ); ?>:
									</label>
									<select name="concession_type_id" class="form-control selectpicker" id="wlsm_bulk_concession_type" data-live-search="true" required>
										<option value=""><?php esc_html_e( 'Select Concession Type', 'school-management' ); ?></option>
										<?php foreach ( $concession_types as $concession ) { 
											$class_label = WLSM_M_Class::get_label_text( $concession->class_label );
											$concession_value = '';
											if ( $concession->concession_type === 'percentage' ) {
												$concession_value = esc_html( $concession->percentage_value ) . '%';
											} else {
												$concession_value = WLSM_Config::get_money_text( $concession->fixed_amount, $school_id );
											}
										?>
										<option value="<?php echo esc_attr( $concession->ID ); ?>" data-type="<?php echo esc_attr( $concession->concession_type ); ?>" data-percentage="<?php echo esc_attr( $concession->percentage_value ); ?>" data-fixed="<?php echo esc_attr( $concession->fixed_amount ); ?>">
											<?php echo esc_html( $concession->concession_name ); ?> 
											(<?php echo esc_html( $concession_value ); ?>) - <?php echo esc_html( $class_label ); ?>
										</option>
										<?php } ?>
									</select>
								</div>
							</div>
							<div class="form-row">
								<div class="form-group col-md-12">
									<label for="wlsm_bulk_concession_remarks" class="wlsm-font-bold">
										<?php esc_html_e( 'Remarks (Optional)', 'school-management' ); ?>:
									</label>
									<textarea name="remarks" class="form-control" id="wlsm_bulk_concession_remarks" rows="3" placeholder="<?php esc_attr_e( 'Enter remarks for this assignment', 'school-management' ); ?>"></textarea>
								</div>
							</div>
						</div>

						<!-- Students Table Section -->
						<div id="wlsm-students-table-card" style="display: none;">
							<div class="row mt-3">
								<div class="col-md-12">
									<div class="h6 text-secondary wlsm-font-bold">
										<span class="border-bottom"><?php esc_html_e( 'Select Students', 'school-management' ); ?></span>
										<span class="float-md-right">
											<button type="button" class="btn btn-sm btn-outline-primary" id="wlsm-select-all-students">
												<i class="fas fa-check-square"></i>&nbsp;
												<?php esc_html_e( 'Select All', 'school-management' ); ?>
											</button>
											<button type="button" class="btn btn-sm btn-outline-primary ml-2" id="wlsm-deselect-all-students">
												<i class="fas fa-square"></i>&nbsp;
												<?php esc_html_e( 'Deselect All', 'school-management' ); ?>
											</button>
										</span>
									</div>
								</div>
							</div>
							<div class="wlsm-table-block mt-3">
								<table class="table table-hover table-bordered" id="wlsm-bulk-concession-students-table">
									<thead>
										<tr class="text-white bg-primary">
											<th scope="col" style="width: 50px;">
												<input type="checkbox" id="wlsm-select-all-checkbox">
											</th>
											<th scope="col"><?php esc_html_e( 'Student Name', 'school-management' ); ?></th>
											<th scope="col"><?php esc_html_e( 'Admission Number', 'school-management' ); ?></th>
											<th scope="col"><?php esc_html_e( 'Enrollment Number', 'school-management' ); ?></th>
											<th scope="col"><?php esc_html_e( 'Class', 'school-management' ); ?></th>
											<th scope="col"><?php esc_html_e( 'Section', 'school-management' ); ?></th>
											<th scope="col"><?php esc_html_e( 'Roll Number', 'school-management' ); ?></th>
											<th scope="col"><?php esc_html_e( 'Current Concession', 'school-management' ); ?></th>
										</tr>
									</thead>
									<tbody id="wlsm-bulk-concession-students-tbody">
									</tbody>
								</table>
							</div>
							<div class="form-row mt-3">
								<div class="form-group col-md-12 text-right">
									<button type="submit" class="btn btn-sm btn-outline-primary" id="wlsm-bulk-assign-concession-btn">
										<i class="fas fa-save"></i>&nbsp;
										<?php esc_html_e( 'Assign Concession to Selected Students', 'school-management' ); ?>
									</button>
								</div>
							</div>
						</div>
					</form>
				</div>
			</div>
		</div>
	</div>
</div>

