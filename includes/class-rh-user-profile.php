<?php
/**
 * Frontend user profile management.
 *
 * Shortcode [rh_user_profile] renders an editable profile form on the frontend.
 *
 * @package RecipeHub
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class RH_User_Profile {

    public static function init(): void {
        add_action( 'wp_ajax_rh_update_profile', array( __CLASS__, 'handle_update' ) );
    }

    /**
     * Render the frontend profile form.
     *
     * @return string HTML output.
     */
    public static function render(): string {
        if ( ! is_user_logged_in() ) {
            return '<p class="rh-notice">' . esc_html__( 'Please log in to view your profile.', 'recipe-hub' ) . '</p>';
        }

        $user = wp_get_current_user();

        ob_start();
        ?>
        <div class="rh-profile-wrap">
            <h2><?php esc_html_e( 'My Profile', 'recipe-hub' ); ?></h2>
            <div id="rh-profile-message"></div>
            <form id="rh-profile-form" class="rh-form" method="post">
                <?php wp_nonce_field( 'rh_update_profile', 'rh_profile_nonce' ); ?>

                <div class="rh-field">
                    <label for="rh-display-name"><?php esc_html_e( 'Display Name', 'recipe-hub' ); ?></label>
                    <input type="text" id="rh-display-name" name="display_name"
                           value="<?php echo esc_attr( $user->display_name ); ?>" required />
                </div>

                <div class="rh-field">
                    <label for="rh-email"><?php esc_html_e( 'Email Address', 'recipe-hub' ); ?></label>
                    <input type="email" id="rh-email" name="email"
                           value="<?php echo esc_attr( $user->user_email ); ?>" required />
                </div>

                <div class="rh-field">
                    <label for="rh-bio"><?php esc_html_e( 'Bio', 'recipe-hub' ); ?></label>
                    <textarea id="rh-bio" name="bio" rows="4"><?php echo esc_textarea( $user->description ); ?></textarea>
                </div>

                <div class="rh-field">
                    <label for="rh-website"><?php esc_html_e( 'Website', 'recipe-hub' ); ?></label>
                    <input type="url" id="rh-website" name="website"
                           value="<?php echo esc_url( $user->user_url ); ?>" />
                </div>

                <fieldset class="rh-fieldset">
                    <legend><?php esc_html_e( 'Change Password (leave blank to keep current)', 'recipe-hub' ); ?></legend>
                    <div class="rh-field">
                        <label for="rh-password"><?php esc_html_e( 'New Password', 'recipe-hub' ); ?></label>
                        <input type="password" id="rh-password" name="password" autocomplete="new-password" />
                    </div>
                    <div class="rh-field">
                        <label for="rh-password-confirm"><?php esc_html_e( 'Confirm Password', 'recipe-hub' ); ?></label>
                        <input type="password" id="rh-password-confirm" name="password_confirm" autocomplete="new-password" />
                    </div>
                </fieldset>

                <button type="submit" class="rh-btn"><?php esc_html_e( 'Save Profile', 'recipe-hub' ); ?></button>
            </form>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * AJAX handler for profile updates.
     */
    public static function handle_update(): void {
        check_ajax_referer( 'rh_update_profile', 'rh_profile_nonce' );

        if ( ! is_user_logged_in() ) {
            wp_send_json_error( array( 'message' => __( 'Authentication required.', 'recipe-hub' ) ) );
        }

        $user_id = get_current_user_id();

        $display_name = isset( $_POST['display_name'] ) ? sanitize_text_field( wp_unslash( $_POST['display_name'] ) ) : '';
        $email        = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
        $bio          = isset( $_POST['bio'] ) ? sanitize_textarea_field( wp_unslash( $_POST['bio'] ) ) : '';
        $website      = isset( $_POST['website'] ) ? esc_url_raw( wp_unslash( $_POST['website'] ) ) : '';
        $password     = isset( $_POST['password'] ) ? $_POST['password'] : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- password intentionally unsanitized.
        $password_confirm = isset( $_POST['password_confirm'] ) ? $_POST['password_confirm'] : ''; // phpcs:ignore

        // Validate email uniqueness.
        $existing = email_exists( $email );
        if ( $existing && $existing !== $user_id ) {
            wp_send_json_error( array( 'message' => __( 'That email address is already in use.', 'recipe-hub' ) ) );
        }

        $userdata = array(
            'ID'           => $user_id,
            'display_name' => $display_name,
            'user_email'   => $email,
            'description'  => $bio,
            'user_url'     => $website,
        );

        // Password change.
        if ( ! empty( $password ) ) {
            if ( $password !== $password_confirm ) {
                wp_send_json_error( array( 'message' => __( 'Passwords do not match.', 'recipe-hub' ) ) );
            }
            if ( strlen( $password ) < 8 ) {
                wp_send_json_error( array( 'message' => __( 'Password must be at least 8 characters.', 'recipe-hub' ) ) );
            }
            $userdata['user_pass'] = $password;
        }

        $result = wp_update_user( $userdata );

        if ( is_wp_error( $result ) ) {
            wp_send_json_error( array( 'message' => $result->get_error_message() ) );
        }

        wp_send_json_success( array( 'message' => __( 'Profile updated successfully.', 'recipe-hub' ) ) );
    }
}
