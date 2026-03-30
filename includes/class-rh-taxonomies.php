<?php
/**
 * Custom Taxonomies: Cuisine and Difficulty.
 *
 * @package RecipeHub
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class RH_Taxonomies {

    public static function init(): void {
        add_action( 'init', array( __CLASS__, 'register' ) );
    }

    /**
     * Register taxonomies for the recipe post type.
     */
    public static function register(): void {
        // Cuisine taxonomy (hierarchical, like categories).
        register_taxonomy( 'rh_cuisine', 'rh_recipe', array(
            'labels'            => array(
                'name'          => esc_html__( 'Cuisines', 'recipe-hub' ),
                'singular_name' => esc_html__( 'Cuisine', 'recipe-hub' ),
                'search_items'  => esc_html__( 'Search Cuisines', 'recipe-hub' ),
                'all_items'     => esc_html__( 'All Cuisines', 'recipe-hub' ),
                'edit_item'     => esc_html__( 'Edit Cuisine', 'recipe-hub' ),
                'add_new_item'  => esc_html__( 'Add New Cuisine', 'recipe-hub' ),
            ),
            'hierarchical'      => true,
            'public'            => true,
            'rewrite'           => array( 'slug' => 'cuisine' ),
            'show_in_rest'      => true,
            'show_admin_column' => true,
        ) );

        // Difficulty taxonomy (non-hierarchical, like tags).
        register_taxonomy( 'rh_difficulty', 'rh_recipe', array(
            'labels'            => array(
                'name'          => esc_html__( 'Difficulty Levels', 'recipe-hub' ),
                'singular_name' => esc_html__( 'Difficulty', 'recipe-hub' ),
                'search_items'  => esc_html__( 'Search Difficulty Levels', 'recipe-hub' ),
                'all_items'     => esc_html__( 'All Difficulty Levels', 'recipe-hub' ),
                'edit_item'     => esc_html__( 'Edit Difficulty', 'recipe-hub' ),
                'add_new_item'  => esc_html__( 'Add New Difficulty', 'recipe-hub' ),
            ),
            'hierarchical'      => false,
            'public'            => true,
            'rewrite'           => array( 'slug' => 'difficulty' ),
            'show_in_rest'      => true,
            'show_admin_column' => true,
        ) );
    }
}
