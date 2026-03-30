<?php
/**
 * Shortcode registrations.
 *
 * [rh_user_profile]   — Frontend profile editor
 * [rh_submit_recipe]  — Frontend recipe submission / edit form
 * [rh_recipe_search]  — AJAX search & filter grid
 * [rh_recipe_rating]  — Star rating widget (use inside a recipe template)
 *
 * @package RecipeHub
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class RH_Shortcodes {

    public static function init(): void {
        add_shortcode( 'rh_user_profile', array( __CLASS__, 'user_profile' ) );
        add_shortcode( 'rh_submit_recipe', array( __CLASS__, 'submit_recipe' ) );
        add_shortcode( 'rh_recipe_search', array( __CLASS__, 'recipe_search' ) );
        add_shortcode( 'rh_recipe_rating', array( __CLASS__, 'recipe_rating' ) );
    }

    public static function user_profile(): string {
        return RH_User_Profile::render();
    }

    public static function submit_recipe(): string {
        return RH_Recipe_Submission::render();
    }

    public static function recipe_search(): string {
        return RH_Ajax_Search::render();
    }

    /**
     * Render the rating widget via shortcode.
     *
     * Usage: [rh_recipe_rating] (auto-detects current post) or [rh_recipe_rating id="123"]
     *
     * @param array $atts Shortcode attributes.
     * @return string HTML output.
     */
    public static function recipe_rating( $atts ): string {
        $atts = shortcode_atts( array( 'id' => 0 ), $atts, 'rh_recipe_rating' );

        $post_id = $atts['id'] ? absint( $atts['id'] ) : get_the_ID();

        if ( ! $post_id || 'rh_recipe' !== get_post_type( $post_id ) ) {
            return '';
        }

        return RH_Ratings::render( $post_id );
    }
}
