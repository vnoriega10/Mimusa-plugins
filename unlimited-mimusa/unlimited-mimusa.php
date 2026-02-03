<?php
/**
 * Plugin Name: Unlimited Mimusa Widgets
 * Description: Conjunto de widgets para Elementor - incluye Scroll Horizontal con links (Cat Scroller).
 * Version: 0.1.0
 * Author: Víctor Noriega / Mimusa
 * Text Domain: unlimited-mimusa
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'UNMIM_DIR', plugin_dir_path( __FILE__ ) );
define( 'UNMIM_URL', plugin_dir_url( __FILE__ ) );

// Auto-load widget files (simple)
require_once UNMIM_DIR . 'includes/shortcodes.php';

// Enqueue frontend assets (only when Elementor or shortcode renders)
function unmim_enqueue_assets() {
    wp_register_style( 'unmim-cat-scroller', UNMIM_URL . 'assets/css/cat-scroller.css', array(), '0.1.0' );
    wp_register_script( 'unmim-cat-scroller', UNMIM_URL . 'assets/js/cat-scroller.js', array('jquery'), '0.1.0', true );

}
add_action( 'wp_enqueue_scripts', 'unmim_enqueue_assets' );

function unmim_register_assets() {
    wp_register_script( 'unmim-remote-arrows', UNMIM_URL . 'assets/js/remote-arrows.js', array('jquery'), '0.1.0', true );
    wp_register_style( 'unmim-remote-arrows', UNMIM_URL . 'assets/css/remote-arrows.css', array(), '0.1.0' );
}
add_action( 'wp_enqueue_scripts', 'unmim_register_assets' );
add_action( 'elementor/frontend/after_register_scripts', 'unmim_register_assets' ); // opcional


// Register Elementor widgets
function unmim_register_elementor_widgets( $widgets_manager ) {
    if ( ! did_action( 'elementor/loaded' ) ) {
        return;
    }
    require_once UNMIM_DIR . 'widgets/class-widget-cat-scroller.php';
    $widgets_manager->register( new \Unlimited_Mimusa\Widgets\Cat_Scroller_Widget() );
    
    require_once UNMIM_DIR . 'widgets/class-widget-remote-arrows.php';

    if ( class_exists( '\Unlimited_Mimusa\Widgets\Remote_Arrows_Widget' ) ) {
        $widgets_manager->register( new \Unlimited_Mimusa\Widgets\Remote_Arrows_Widget() );
    } else {
        error_log('Unlimited Mimusa: clase Remote_Arrows_Widget NO encontrada.');
    }
}
add_action( 'elementor/widgets/register', 'unmim_register_elementor_widgets' );

// Load textdomain
function unmim_load_textdomain() {
    load_plugin_textdomain( 'unlimited-mimusa', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
}
add_action( 'plugins_loaded', 'unmim_load_textdomain' );


