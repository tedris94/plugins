<?php
function eduacre_default_edit_profiles($attr) {
  if (has_action('educare_custom_edit_profiles')) {
		return do_action('educare_custom_edit_profiles', $attr);
	} else {
    ob_start();
    ?>
    <section id="post-<?php the_ID(); ?>">
      <div class="container">
        <?php
        if ('demo' == 'no') {
          echo '<div class="bg-warning p-3 mb-5 rounded">' . __('Sorry, You can not update your profile in demo mode!', 'academia') . '</div>';
        } else {
          if (!is_user_logged_in()) {
          ?>
            <p class="warning">
              <?php echo '<div class="bg-danger text-light p-3 mb-5 rounded">' . __('You must be logged in to access your profile.', 'academia') . '</div>'; ?>
            </p><!-- .warning -->
          <?php
          } else {
            global $current_user, $wp_roles;
            // get_currentuserinfo(); //deprecated since 3.1
            // Load the registration file.
            //require_once( ABSPATH . WPINC . '/registration.php' ); //deprecated since 3.1

            if ( function_exists( 'educare_forced_reset_password_active' ) && educare_forced_reset_password_active( $current_user ) ) {
              echo '<div class="bg-warning text-dark p-3 mb-4 rounded border border-warning" role="alert"><strong>' . esc_html__( 'Password update required', 'educare' ) . '</strong><br>' . esc_html__( 'You signed in with a temporary password. Set a new password below before using the rest of the site.', 'educare' ) . '</div>';
            }

            // Form POST is handled in educare_edit_profiles_early_post_handler() (template_redirect) so
            // wp_set_auth_cookie() runs before any HTML output; shortcode-time cookies were dropped by the browser.

            $error = array();
            $flash_key = 'educare_edit_profiles_flash_' . $current_user->ID;
            $flash     = get_transient( $flash_key );
            if ( $flash ) {
              delete_transient( $flash_key );
              if ( ! empty( $flash['error'] ) ) {
                $error[] = '<div class="bg-danger text-light p-3 mb-5 rounded">' . esc_html( $flash['error'] ) . '</div>';
              }
              if ( ! empty( $flash['errors'] ) && is_array( $flash['errors'] ) ) {
                foreach ( $flash['errors'] as $msg ) {
                  $error[] = '<div class="bg-danger text-light p-3 mb-5 rounded">' . esc_html( $msg ) . '</div>';
                }
              }
            }
            if ( ! empty( $_GET['educare_profile_updated'] ) ) {
              echo '<div class="bg-success text-light p-3 mb-5 rounded">' . esc_html__( 'Successfully updated your profile.', 'educare' ) . '</div>';
            }

            ?>
            <div class="wow fadeInUp card border-0 shadow" data-wow-duration="1s" data-wow-delay=".1s">
              <div class="card-header bg-primary text-white fs-5"><a href="javascript:history.back()" class="float-start text-white me-2"><i class="fa fa-angle-left"></i></a> <?php _e('Edit Profiles', 'academia'); ?></div>

              <div class="card-body">
                <div class="entry-content">
                  <?php if (count($error) > 0) echo '<p class="error">' . implode("<br />", $error) . '</p>'; ?>
                  <form method="post" id="updateUser" action="<?php the_permalink(); ?>">
                    <!-- <div class="row mb-3">
                      <label for="first-name" class="col-sm-2 col-form-label"><?php _e('First Name', 'academia'); ?></label>
                      <div class="col-sm-10">
                        <input type="text" class="form-control" id="first-name" name="first-name" value="<?php the_author_meta('first_name', $current_user->ID); ?>" disabled>
                      </div>
                    </div>

                    <div class="row mb-3">
                      <label for="last-name" class="col-sm-2 col-form-label"><?php _e('Last Name', 'academia'); ?></label>
                      <div class="col-sm-10">
                        <input type="text" class="form-control" id="last-name" name="last-name" value="<?php the_author_meta('last_name', $current_user->ID); ?>" disabled>
                      </div>
                    </div>

                    <div class="row mb-3">
                      <label for="email" class="col-sm-2 col-form-label"><?php _e('E-mail *', 'academia'); ?></label>
                      <div class="col-sm-10">
                        <input type="email" class="form-control" id="email" name="email" value="<?php the_author_meta('user_email', $current_user->ID); ?>">
                      </div>
                    </div> -->

                    <div class="row mb-3">
                      <label for="pass1" class="col-sm-2 col-form-label"><?php _e('Password *', 'academia'); ?></label>
                      <div class="col-sm-10">
                        <input type="password" class="form-control" id="pass1" name="pass1">
                      </div>
                    </div>

                    <div class="row mb-3">
                      <label for="pass2" class="col-sm-2 col-form-label"><?php _e('Repeat Password *', 'academia'); ?></label>
                      <div class="col-sm-10">
                        <input type="password" class="form-control" id="pass2" name="pass2">
                      </div>
                    </div>

                    <div class="row mb-3">
                      <label for="description" class="col-sm-2 col-form-label"><?php _e('Biographical Information', 'academia') ?></label>
                      <div class="col-sm-10">
                        <textarea class="form-control" name="description" id="description" rows="3"><?php the_author_meta('description', $current_user->ID); ?></textarea>
                      </div>
                    </div>

                    <?php
                    //action hook for plugin and extra fields
                    do_action('edit_user_profile', $current_user);
                    ?>

                    <input name="action" type="hidden" id="action" value="update-user" />
                    <?php wp_nonce_field('update-user') ?>

                    <button type="submit" class="btn btn-primary" name="updateuser"><?php _e('Update', 'academia'); ?></button>

                  </form><!-- #updateUser -->
                </div><!-- .entry-content -->
              </div>
            </div>
            <?php
          }
        }
        ?>
      </div>
    </section>
    <?php

    return ob_get_clean();
  }
}

add_shortcode('educare_edit_profiles', 'eduacre_default_edit_profiles');
?>
