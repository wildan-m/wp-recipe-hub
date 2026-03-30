<?php
/**
 * Plugin Name: Recipe Hub
 * Plugin URI:  https://github.com/wildan-m/wp-recipe-hub
 * Description: A community recipe sharing platform with user profiles, frontend submission, star ratings, and AJAX search.
 * Version:     1.0.0
 * Author:      wildan-m
 * License:     GPL-2.0-or-later
 * Text Domain: recipe-hub
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'RH_VERSION', '1.0.0' );
define( 'RH_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'RH_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

require_once RH_PLUGIN_DIR . 'includes/class-rh-post-types.php';
require_once RH_PLUGIN_DIR . 'includes/class-rh-taxonomies.php';
require_once RH_PLUGIN_DIR . 'includes/class-rh-user-profile.php';
require_once RH_PLUGIN_DIR . 'includes/class-rh-recipe-submission.php';
require_once RH_PLUGIN_DIR . 'includes/class-rh-ratings.php';
require_once RH_PLUGIN_DIR . 'includes/class-rh-ajax-search.php';
require_once RH_PLUGIN_DIR . 'includes/class-rh-shortcodes.php';

/**
 * Main plugin initialization.
 */
final class Recipe_Hub {

    /** @var self|null */
    private static $instance = null;

    public static function instance(): self {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action( 'init', array( $this, 'load_textdomain' ) );
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );

        RH_Post_Types::init();
        RH_Taxonomies::init();
        RH_User_Profile::init();
        RH_Recipe_Submission::init();
        RH_Ratings::init();
        RH_Ajax_Search::init();
        RH_Shortcodes::init();
    }

    public function load_textdomain(): void {
        load_plugin_textdomain( 'recipe-hub', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
    }

    public function enqueue_assets(): void {
        wp_enqueue_style(
            'recipe-hub',
            RH_PLUGIN_URL . 'assets/css/recipe-hub.css',
            array(),
            RH_VERSION
        );

        wp_enqueue_script(
            'recipe-hub',
            RH_PLUGIN_URL . 'assets/js/recipe-hub.js',
            array( 'jquery' ),
            RH_VERSION,
            true
        );

        wp_localize_script( 'recipe-hub', 'recipeHub', array(
            'ajaxUrl' => admin_url( 'admin-ajax.php' ),
            'nonce'   => wp_create_nonce( 'rh_public_nonce' ),
        ) );
    }
}

register_activation_hook( __FILE__, 'rh_activate' );

/**
 * Activation callback — flush rewrite rules so CPT permalinks work immediately.
 */
function rh_activate(): void {
    RH_Post_Types::register();
    RH_Taxonomies::register();
    RH_Ratings::create_table();
    flush_rewrite_rules();
}

Recipe_Hub::instance();
