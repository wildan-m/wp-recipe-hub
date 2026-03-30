<?php
/**
 * Custom Post Type: Recipe.
 *
 * @package RecipeHub
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class RH_Post_Types {

    public static function init(): void {
        add_action( 'init', array( __CLASS__, 'register' ) );
    }

    /**
     * Register the "recipe" custom post type.
     */
    public static function register(): void {
        $labels = array(
            'name'               => esc_html__( 'Recipes', 'recipe-hub' ),
            'singular_name'      => esc_html__( 'Recipe', 'recipe-hub' ),
            'add_new'            => esc_html__( 'Add New Recipe', 'recipe-hub' ),
            'add_new_item'       => esc_html__( 'Add New Recipe', 'recipe-hub' ),
            'edit_item'          => esc_html__( 'Edit Recipe', 'recipe-hub' ),
            'new_item'           => esc_html__( 'New Recipe', 'recipe-hub' ),
            'view_item'          => esc_html__( 'View Recipe', 'recipe-hub' ),
            'search_items'       => esc_html__( 'Search Recipes', 'recipe-hub' ),
            'not_found'          => esc_html__( 'No recipes found.', 'recipe-hub' ),
            'not_found_in_trash' => esc_html__( 'No recipes found in Trash.', 'recipe-hub' ),
        );

        $args = array(
            'labels'       => $labels,
            'public'       => true,
            'has_archive'  => true,
            'rewrite'      => array( 'slug' => 'recipes' ),
            'supports'     => array( 'title', 'editor', 'thumbnail', 'author', 'comments' ),
            'menu_icon'    => 'dashicons-carrot',
            'show_in_rest' => true,
        );

        register_post_type( 'rh_recipe', $args );

        // Register meta fields so they appear in REST and are stored consistently.
        register_post_meta( 'rh_recipe', '_rh_prep_time', array(
            'type'              => 'integer',
            'single'            => true,
            'sanitize_callback' => 'absint',
            'show_in_rest'      => true,
        ) );

        register_post_meta( 'rh_recipe', '_rh_cook_time', array(
            'type'              => 'integer',
            'single'            => true,
            'sanitize_callback' => 'absint',
            'show_in_rest'      => true,
        ) );

        register_post_meta( 'rh_recipe', '_rh_servings', array(
            'type'              => 'integer',
            'single'            => true,
            'sanitize_callback' => 'absint',
            'show_in_rest'      => true,
        ) );

        register_post_meta( 'rh_recipe', '_rh_ingredients', array(
            'type'              => 'string',
            'single'            => true,
            'sanitize_callback' => 'sanitize_textarea_field',
            'show_in_rest'      => true,
        ) );

        register_post_meta( 'rh_recipe', '_rh_instructions', array(
            'type'              => 'string',
            'single'            => true,
            'sanitize_callback' => 'sanitize_textarea_field',
            'show_in_rest'      => true,
        ) );
    }
}
