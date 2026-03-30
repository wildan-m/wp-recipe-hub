<?php
/**
 * Frontend recipe submission form.
 *
 * Shortcode [rh_submit_recipe] lets logged-in users submit (and edit) recipes
 * from the frontend without touching wp-admin.
 *
 * @package RecipeHub
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class RH_Recipe_Submission {

    public static function init(): void {
        add_action( 'wp_ajax_rh_submit_recipe', array( __CLASS__, 'handle_submission' ) );
    }

    /**
     * Render the submission form.
     *
     * @return string HTML output.
     */
    public static function render(): string {
        if ( ! is_user_logged_in() ) {
            return '<p class="rh-notice">' . esc_html__( 'Please log in to submit a recipe.', 'recipe-hub' ) . '</p>';
        }

        $editing   = false;
        $recipe_id = isset( $_GET['recipe_id'] ) ? absint( $_GET['recipe_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
        $recipe    = null;

        if ( $recipe_id ) {
            $recipe = get_post( $recipe_id );
            if ( $recipe && 'rh_recipe' === $recipe->post_type && (int) $recipe->post_author === get_current_user_id() ) {
                $editing = true;
            }
        }

        $cuisines    = get_terms( array( 'taxonomy' => 'rh_cuisine', 'hide_empty' => false ) );
        $difficulties = get_terms( array( 'taxonomy' => 'rh_difficulty', 'hide_empty' => false ) );

        ob_start();
        ?>
        <div class="rh-submission-wrap">
            <h2><?php echo $editing ? esc_html__( 'Edit Recipe', 'recipe-hub' ) : esc_html__( 'Submit a Recipe', 'recipe-hub' ); ?></h2>
            <div id="rh-submission-message"></div>

            <form id="rh-submission-form" class="rh-form" method="post" enctype="multipart/form-data">
                <?php wp_nonce_field( 'rh_submit_recipe', 'rh_submission_nonce' ); ?>
                <input type="hidden" name="recipe_id" value="<?php echo esc_attr( $recipe_id ); ?>" />

                <div class="rh-field">
                    <label for="rh-title"><?php esc_html_e( 'Recipe Title', 'recipe-hub' ); ?> <span class="required">*</span></label>
                    <input type="text" id="rh-title" name="recipe_title"
                           value="<?php echo $editing ? esc_attr( $recipe->post_title ) : ''; ?>" required />
                </div>

                <div class="rh-field">
                    <label for="rh-description"><?php esc_html_e( 'Description', 'recipe-hub' ); ?></label>
                    <textarea id="rh-description" name="recipe_description" rows="3"><?php
                        echo $editing ? esc_textarea( $recipe->post_content ) : '';
                    ?></textarea>
                </div>

                <div class="rh-field-row">
                    <div class="rh-field">
                        <label for="rh-prep-time"><?php esc_html_e( 'Prep Time (min)', 'recipe-hub' ); ?></label>
                        <input type="number" id="rh-prep-time" name="prep_time" min="0"
                               value="<?php echo $editing ? esc_attr( get_post_meta( $recipe_id, '_rh_prep_time', true ) ) : ''; ?>" />
                    </div>
                    <div class="rh-field">
                        <label for="rh-cook-time"><?php esc_html_e( 'Cook Time (min)', 'recipe-hub' ); ?></label>
                        <input type="number" id="rh-cook-time" name="cook_time" min="0"
                               value="<?php echo $editing ? esc_attr( get_post_meta( $recipe_id, '_rh_cook_time', true ) ) : ''; ?>" />
                    </div>
                    <div class="rh-field">
                        <label for="rh-servings"><?php esc_html_e( 'Servings', 'recipe-hub' ); ?></label>
                        <input type="number" id="rh-servings" name="servings" min="1"
                               value="<?php echo $editing ? esc_attr( get_post_meta( $recipe_id, '_rh_servings', true ) ) : ''; ?>" />
                    </div>
                </div>

                <div class="rh-field">
                    <label for="rh-ingredients"><?php esc_html_e( 'Ingredients (one per line)', 'recipe-hub' ); ?> <span class="required">*</span></label>
                    <textarea id="rh-ingredients" name="ingredients" rows="6" required><?php
                        echo $editing ? esc_textarea( get_post_meta( $recipe_id, '_rh_ingredients', true ) ) : '';
                    ?></textarea>
                </div>

                <div class="rh-field">
                    <label for="rh-instructions"><?php esc_html_e( 'Instructions', 'recipe-hub' ); ?> <span class="required">*</span></label>
                    <textarea id="rh-instructions" name="instructions" rows="8" required><?php
                        echo $editing ? esc_textarea( get_post_meta( $recipe_id, '_rh_instructions', true ) ) : '';
                    ?></textarea>
                </div>

                <div class="rh-field-row">
                    <div class="rh-field">
                        <label for="rh-cuisine"><?php esc_html_e( 'Cuisine', 'recipe-hub' ); ?></label>
                        <select id="rh-cuisine" name="cuisine">
                            <option value=""><?php esc_html_e( '-- Select --', 'recipe-hub' ); ?></option>
                            <?php
                            $current_cuisines = $editing ? wp_get_post_terms( $recipe_id, 'rh_cuisine', array( 'fields' => 'ids' ) ) : array();
                            if ( ! is_wp_error( $cuisines ) ) :
                                foreach ( $cuisines as $term ) : ?>
                                    <option value="<?php echo esc_attr( $term->term_id ); ?>"
                                        <?php selected( in_array( $term->term_id, $current_cuisines, true ) ); ?>>
                                        <?php echo esc_html( $term->name ); ?>
                                    </option>
                                <?php endforeach;
                            endif;
                            ?>
                        </select>
                    </div>
                    <div class="rh-field">
                        <label for="rh-difficulty"><?php esc_html_e( 'Difficulty', 'recipe-hub' ); ?></label>
                        <select id="rh-difficulty" name="difficulty">
                            <option value=""><?php esc_html_e( '-- Select --', 'recipe-hub' ); ?></option>
                            <?php
                            $current_diff = $editing ? wp_get_post_terms( $recipe_id, 'rh_difficulty', array( 'fields' => 'ids' ) ) : array();
                            if ( ! is_wp_error( $difficulties ) ) :
                                foreach ( $difficulties as $term ) : ?>
                                    <option value="<?php echo esc_attr( $term->term_id ); ?>"
                                        <?php selected( in_array( $term->term_id, $current_diff, true ) ); ?>>
                                        <?php echo esc_html( $term->name ); ?>
                                    </option>
                                <?php endforeach;
                            endif;
                            ?>
                        </select>
                    </div>
                </div>

                <div class="rh-field">
                    <label for="rh-image"><?php esc_html_e( 'Recipe Image', 'recipe-hub' ); ?></label>
                    <input type="file" id="rh-image" name="recipe_image" accept="image/*" />
                    <?php if ( $editing && has_post_thumbnail( $recipe_id ) ) : ?>
                        <div class="rh-current-image">
                            <?php echo get_the_post_thumbnail( $recipe_id, 'thumbnail' ); ?>
                            <small><?php esc_html_e( 'Upload a new image to replace the current one.', 'recipe-hub' ); ?></small>
                        </div>
                    <?php endif; ?>
                </div>

                <button type="submit" class="rh-btn"><?php
                    echo $editing ? esc_html__( 'Update Recipe', 'recipe-hub' ) : esc_html__( 'Submit Recipe', 'recipe-hub' );
                ?></button>
            </form>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * AJAX handler for recipe submission / editing.
     */
    public static function handle_submission(): void {
        check_ajax_referer( 'rh_submit_recipe', 'rh_submission_nonce' );

        if ( ! is_user_logged_in() ) {
            wp_send_json_error( array( 'message' => __( 'Authentication required.', 'recipe-hub' ) ) );
        }

        $recipe_id   = isset( $_POST['recipe_id'] ) ? absint( $_POST['recipe_id'] ) : 0;
        $title       = isset( $_POST['recipe_title'] ) ? sanitize_text_field( wp_unslash( $_POST['recipe_title'] ) ) : '';
        $description = isset( $_POST['recipe_description'] ) ? wp_kses_post( wp_unslash( $_POST['recipe_description'] ) ) : '';
        $prep_time   = isset( $_POST['prep_time'] ) ? absint( $_POST['prep_time'] ) : 0;
        $cook_time   = isset( $_POST['cook_time'] ) ? absint( $_POST['cook_time'] ) : 0;
        $servings    = isset( $_POST['servings'] ) ? absint( $_POST['servings'] ) : 0;
        $ingredients = isset( $_POST['ingredients'] ) ? sanitize_textarea_field( wp_unslash( $_POST['ingredients'] ) ) : '';
        $instructions = isset( $_POST['instructions'] ) ? sanitize_textarea_field( wp_unslash( $_POST['instructions'] ) ) : '';
        $cuisine     = isset( $_POST['cuisine'] ) ? absint( $_POST['cuisine'] ) : 0;
        $difficulty  = isset( $_POST['difficulty'] ) ? absint( $_POST['difficulty'] ) : 0;

        if ( empty( $title ) || empty( $ingredients ) || empty( $instructions ) ) {
            wp_send_json_error( array( 'message' => __( 'Title, ingredients, and instructions are required.', 'recipe-hub' ) ) );
        }

        $post_data = array(
            'post_title'   => $title,
            'post_content' => $description,
            'post_type'    => 'rh_recipe',
            'post_status'  => 'pending',
        );

        // Editing an existing recipe.
        if ( $recipe_id ) {
            $existing = get_post( $recipe_id );
            if ( ! $existing || (int) $existing->post_author !== get_current_user_id() ) {
                wp_send_json_error( array( 'message' => __( 'You do not have permission to edit this recipe.', 'recipe-hub' ) ) );
            }
            $post_data['ID'] = $recipe_id;
            $result = wp_update_post( $post_data, true );
        } else {
            $post_data['post_author'] = get_current_user_id();
            $result = wp_insert_post( $post_data, true );
        }

        if ( is_wp_error( $result ) ) {
            wp_send_json_error( array( 'message' => $result->get_error_message() ) );
        }

        $post_id = is_int( $result ) ? $result : $recipe_id;

        // Save meta.
        update_post_meta( $post_id, '_rh_prep_time', $prep_time );
        update_post_meta( $post_id, '_rh_cook_time', $cook_time );
        update_post_meta( $post_id, '_rh_servings', $servings );
        update_post_meta( $post_id, '_rh_ingredients', $ingredients );
        update_post_meta( $post_id, '_rh_instructions', $instructions );

        // Set taxonomy terms.
        if ( $cuisine ) {
            wp_set_object_terms( $post_id, array( $cuisine ), 'rh_cuisine' );
        }
        if ( $difficulty ) {
            wp_set_object_terms( $post_id, array( $difficulty ), 'rh_difficulty' );
        }

        // Handle featured image upload.
        if ( ! empty( $_FILES['recipe_image'] ) && ! empty( $_FILES['recipe_image']['name'] ) ) {
            require_once ABSPATH . 'wp-admin/includes/image.php';
            require_once ABSPATH . 'wp-admin/includes/file.php';
            require_once ABSPATH . 'wp-admin/includes/media.php';

            $attachment_id = media_handle_upload( 'recipe_image', $post_id );
            if ( ! is_wp_error( $attachment_id ) ) {
                set_post_thumbnail( $post_id, $attachment_id );
            }
        }

        $message = $recipe_id
            ? __( 'Recipe updated. It will be visible after review.', 'recipe-hub' )
            : __( 'Recipe submitted for review. Thank you!', 'recipe-hub' );

        wp_send_json_success( array( 'message' => $message, 'post_id' => $post_id ) );
    }
}
