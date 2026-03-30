<?php
/**
 * Star rating system for recipes.
 *
 * Uses a custom database table for efficient querying and aggregation.
 *
 * @package RecipeHub
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class RH_Ratings {

    public static function init(): void {
        add_action( 'wp_ajax_rh_rate_recipe', array( __CLASS__, 'handle_rating' ) );
    }

    /**
     * Create the ratings table on activation.
     */
    public static function create_table(): void {
        global $wpdb;

        $table   = $wpdb->prefix . 'rh_ratings';
        $charset = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS {$table} (
            id         BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            post_id    BIGINT(20) UNSIGNED NOT NULL,
            user_id    BIGINT(20) UNSIGNED NOT NULL,
            rating     TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY user_post (user_id, post_id),
            KEY post_id (post_id)
        ) {$charset};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta( $sql );
    }

    /**
     * Render the star rating widget for a recipe.
     *
     * @param int $post_id Recipe post ID.
     * @return string HTML output.
     */
    public static function render( int $post_id ): string {
        $average  = self::get_average( $post_id );
        $count    = self::get_count( $post_id );
        $user_rating = 0;

        if ( is_user_logged_in() ) {
            $user_rating = self::get_user_rating( $post_id, get_current_user_id() );
        }

        ob_start();
        ?>
        <div class="rh-rating-widget" data-post-id="<?php echo esc_attr( $post_id ); ?>">
            <div class="rh-stars" data-user-rating="<?php echo esc_attr( $user_rating ); ?>">
                <?php for ( $i = 1; $i <= 5; $i++ ) : ?>
                    <span class="rh-star <?php echo $i <= round( $average ) ? 'filled' : ''; ?>"
                          data-value="<?php echo esc_attr( $i ); ?>"
                          role="button"
                          tabindex="0"
                          aria-label="<?php
                              /* translators: %d: star number */
                              echo esc_attr( sprintf( __( 'Rate %d stars', 'recipe-hub' ), $i ) );
                          ?>">&#9733;</span>
                <?php endfor; ?>
            </div>
            <span class="rh-rating-info">
                <?php
                printf(
                    /* translators: 1: average rating, 2: number of ratings */
                    esc_html__( '%1$s / 5 (%2$s ratings)', 'recipe-hub' ),
                    '<strong>' . esc_html( number_format( $average, 1 ) ) . '</strong>',
                    esc_html( number_format_i18n( $count ) )
                );
                ?>
            </span>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * AJAX handler for submitting a rating.
     */
    public static function handle_rating(): void {
        check_ajax_referer( 'rh_public_nonce', 'nonce' );

        if ( ! is_user_logged_in() ) {
            wp_send_json_error( array( 'message' => __( 'You must be logged in to rate.', 'recipe-hub' ) ) );
        }

        $post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
        $rating  = isset( $_POST['rating'] ) ? absint( $_POST['rating'] ) : 0;

        if ( ! $post_id || $rating < 1 || $rating > 5 ) {
            wp_send_json_error( array( 'message' => __( 'Invalid rating.', 'recipe-hub' ) ) );
        }

        if ( 'rh_recipe' !== get_post_type( $post_id ) ) {
            wp_send_json_error( array( 'message' => __( 'Invalid recipe.', 'recipe-hub' ) ) );
        }

        global $wpdb;
        $table   = $wpdb->prefix . 'rh_ratings';
        $user_id = get_current_user_id();

        // Upsert: insert or update the user's rating.
        $wpdb->replace( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
            $table,
            array(
                'post_id' => $post_id,
                'user_id' => $user_id,
                'rating'  => $rating,
            ),
            array( '%d', '%d', '%d' )
        );

        wp_send_json_success( array(
            'average' => self::get_average( $post_id ),
            'count'   => self::get_count( $post_id ),
            'message' => __( 'Rating saved.', 'recipe-hub' ),
        ) );
    }

    /**
     * Get the average rating for a recipe.
     */
    public static function get_average( int $post_id ): float {
        global $wpdb;
        $table = $wpdb->prefix . 'rh_ratings';

        $avg = $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
            $wpdb->prepare( "SELECT AVG(rating) FROM {$table} WHERE post_id = %d", $post_id )
        );

        return $avg ? (float) $avg : 0.0;
    }

    /**
     * Get the total rating count for a recipe.
     */
    public static function get_count( int $post_id ): int {
        global $wpdb;
        $table = $wpdb->prefix . 'rh_ratings';

        return (int) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
            $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE post_id = %d", $post_id )
        );
    }

    /**
     * Get a specific user's rating for a recipe.
     */
    public static function get_user_rating( int $post_id, int $user_id ): int {
        global $wpdb;
        $table = $wpdb->prefix . 'rh_ratings';

        $rating = $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
            $wpdb->prepare(
                "SELECT rating FROM {$table} WHERE post_id = %d AND user_id = %d",
                $post_id,
                $user_id
            )
        );

        return $rating ? (int) $rating : 0;
    }
}
