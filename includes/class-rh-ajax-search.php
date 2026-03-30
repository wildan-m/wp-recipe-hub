<?php
/**
 * AJAX-powered recipe search and filtering.
 *
 * Shortcode [rh_recipe_search] renders a search/filter bar and results grid
 * that updates via AJAX without full page reloads.
 *
 * @package RecipeHub
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class RH_Ajax_Search {

    public static function init(): void {
        add_action( 'wp_ajax_rh_search_recipes', array( __CLASS__, 'handle_search' ) );
        add_action( 'wp_ajax_nopriv_rh_search_recipes', array( __CLASS__, 'handle_search' ) );
    }

    /**
     * Render the search/filter UI and results container.
     *
     * @return string HTML output.
     */
    public static function render(): string {
        $cuisines     = get_terms( array( 'taxonomy' => 'rh_cuisine', 'hide_empty' => true ) );
        $difficulties = get_terms( array( 'taxonomy' => 'rh_difficulty', 'hide_empty' => true ) );

        ob_start();
        ?>
        <div class="rh-search-wrap">
            <form id="rh-search-form" class="rh-search-bar">
                <input type="text" id="rh-search-keyword" name="keyword"
                       placeholder="<?php esc_attr_e( 'Search recipes...', 'recipe-hub' ); ?>" />

                <select id="rh-search-cuisine" name="cuisine">
                    <option value=""><?php esc_html_e( 'All Cuisines', 'recipe-hub' ); ?></option>
                    <?php if ( ! is_wp_error( $cuisines ) ) :
                        foreach ( $cuisines as $term ) : ?>
                            <option value="<?php echo esc_attr( $term->slug ); ?>">
                                <?php echo esc_html( $term->name ); ?>
                            </option>
                        <?php endforeach;
                    endif; ?>
                </select>

                <select id="rh-search-difficulty" name="difficulty">
                    <option value=""><?php esc_html_e( 'All Levels', 'recipe-hub' ); ?></option>
                    <?php if ( ! is_wp_error( $difficulties ) ) :
                        foreach ( $difficulties as $term ) : ?>
                            <option value="<?php echo esc_attr( $term->slug ); ?>">
                                <?php echo esc_html( $term->name ); ?>
                            </option>
                        <?php endforeach;
                    endif; ?>
                </select>

                <select id="rh-search-sort" name="sort">
                    <option value="date"><?php esc_html_e( 'Newest First', 'recipe-hub' ); ?></option>
                    <option value="title"><?php esc_html_e( 'Alphabetical', 'recipe-hub' ); ?></option>
                    <option value="rating"><?php esc_html_e( 'Top Rated', 'recipe-hub' ); ?></option>
                </select>

                <button type="submit" class="rh-btn"><?php esc_html_e( 'Search', 'recipe-hub' ); ?></button>
            </form>

            <div id="rh-search-results" class="rh-recipe-grid">
                <?php echo self::get_results_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped internally ?>
            </div>

            <div id="rh-load-more-wrap" style="display:none;">
                <button id="rh-load-more" class="rh-btn rh-btn-outline"><?php esc_html_e( 'Load More', 'recipe-hub' ); ?></button>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * AJAX handler for recipe search.
     */
    public static function handle_search(): void {
        check_ajax_referer( 'rh_public_nonce', 'nonce' );

        $keyword    = isset( $_POST['keyword'] ) ? sanitize_text_field( wp_unslash( $_POST['keyword'] ) ) : '';
        $cuisine    = isset( $_POST['cuisine'] ) ? sanitize_text_field( wp_unslash( $_POST['cuisine'] ) ) : '';
        $difficulty = isset( $_POST['difficulty'] ) ? sanitize_text_field( wp_unslash( $_POST['difficulty'] ) ) : '';
        $sort       = isset( $_POST['sort'] ) ? sanitize_text_field( wp_unslash( $_POST['sort'] ) ) : 'date';
        $page       = isset( $_POST['page'] ) ? absint( $_POST['page'] ) : 1;

        $html       = self::get_results_html( $keyword, $cuisine, $difficulty, $sort, $page );
        $has_more   = self::has_more( $keyword, $cuisine, $difficulty, $page );

        wp_send_json_success( array(
            'html'     => $html,
            'has_more' => $has_more,
        ) );
    }

    /**
     * Build the recipe results HTML.
     */
    private static function get_results_html(
        string $keyword = '',
        string $cuisine = '',
        string $difficulty = '',
        string $sort = 'date',
        int $page = 1
    ): string {
        $args = array(
            'post_type'      => 'rh_recipe',
            'post_status'    => 'publish',
            'posts_per_page' => 12,
            'paged'          => $page,
        );

        if ( $keyword ) {
            $args['s'] = $keyword;
        }

        $tax_query = array();
        if ( $cuisine ) {
            $tax_query[] = array(
                'taxonomy' => 'rh_cuisine',
                'field'    => 'slug',
                'terms'    => $cuisine,
            );
        }
        if ( $difficulty ) {
            $tax_query[] = array(
                'taxonomy' => 'rh_difficulty',
                'field'    => 'slug',
                'terms'    => $difficulty,
            );
        }
        if ( $tax_query ) {
            $args['tax_query'] = $tax_query; // phpcs:ignore WordPress.DB.SlowDBQuery
        }

        switch ( $sort ) {
            case 'title':
                $args['orderby'] = 'title';
                $args['order']   = 'ASC';
                break;
            case 'rating':
                // Sort by average rating using a meta-based approach is complex;
                // we do a post-query sort for simplicity.
                $args['orderby'] = 'date';
                $args['order']   = 'DESC';
                break;
            default:
                $args['orderby'] = 'date';
                $args['order']   = 'DESC';
        }

        $query = new WP_Query( $args );

        if ( ! $query->have_posts() ) {
            return '<p class="rh-no-results">' . esc_html__( 'No recipes found.', 'recipe-hub' ) . '</p>';
        }

        $posts = $query->posts;

        // If sorting by rating, re-order after the query.
        if ( 'rating' === $sort ) {
            usort( $posts, function ( $a, $b ) {
                return RH_Ratings::get_average( $b->ID ) <=> RH_Ratings::get_average( $a->ID );
            } );
        }

        ob_start();
        foreach ( $posts as $post ) :
            $prep = get_post_meta( $post->ID, '_rh_prep_time', true );
            $cook = get_post_meta( $post->ID, '_rh_cook_time', true );
            $total_time = ( $prep ? (int) $prep : 0 ) + ( $cook ? (int) $cook : 0 );
            ?>
            <div class="rh-recipe-card">
                <?php if ( has_post_thumbnail( $post->ID ) ) : ?>
                    <a href="<?php echo esc_url( get_permalink( $post->ID ) ); ?>" class="rh-card-image">
                        <?php echo get_the_post_thumbnail( $post->ID, 'medium' ); ?>
                    </a>
                <?php endif; ?>
                <div class="rh-card-body">
                    <h3 class="rh-card-title">
                        <a href="<?php echo esc_url( get_permalink( $post->ID ) ); ?>">
                            <?php echo esc_html( $post->post_title ); ?>
                        </a>
                    </h3>
                    <?php echo RH_Ratings::render( $post->ID ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                    <?php if ( $total_time ) : ?>
                        <span class="rh-card-meta">
                            <?php
                            printf(
                                /* translators: %d: total time in minutes */
                                esc_html__( '%d min total', 'recipe-hub' ),
                                $total_time
                            );
                            ?>
                        </span>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach;

        wp_reset_postdata();
        return ob_get_clean();
    }

    /**
     * Determine whether there are more pages.
     */
    private static function has_more(
        string $keyword,
        string $cuisine,
        string $difficulty,
        int $current_page
    ): bool {
        $args = array(
            'post_type'      => 'rh_recipe',
            'post_status'    => 'publish',
            'posts_per_page' => 12,
            'paged'          => $current_page,
            'fields'         => 'ids',
        );

        if ( $keyword ) {
            $args['s'] = $keyword;
        }

        $tax_query = array();
        if ( $cuisine ) {
            $tax_query[] = array(
                'taxonomy' => 'rh_cuisine',
                'field'    => 'slug',
                'terms'    => $cuisine,
            );
        }
        if ( $difficulty ) {
            $tax_query[] = array(
                'taxonomy' => 'rh_difficulty',
                'field'    => 'slug',
                'terms'    => $difficulty,
            );
        }
        if ( $tax_query ) {
            $args['tax_query'] = $tax_query; // phpcs:ignore WordPress.DB.SlowDBQuery
        }

        $query = new WP_Query( $args );
        return $current_page < $query->max_num_pages;
    }
}
