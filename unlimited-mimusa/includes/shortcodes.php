<?php
if ( ! defined( 'ABSPATH' ) ) exit;

function unmim_cat_scroller_shortcode( $atts ) {
    $atts = shortcode_atts( array(
        'items' => '', // formato JSON o coma-separado label|url,label|url
    ), $atts, 'unmim_cat_scroller' );

    // If items provided parse them; otherwise return empty
    $items = array();
    if( ! empty( $atts['items'] ) ){
        // flexible parsing: support JSON first
        $json = json_decode( $atts['items'], true );
        if ( json_last_error() === JSON_ERROR_NONE && is_array( $json ) ) {
            $items = $json;
        } else {
            $pairs = explode(',', $atts['items']);
            foreach($pairs as $p){
                $parts = explode('|', $p);
                $items[] = array( 'label' => trim($parts[0]), 'url' => isset($parts[1]) ? trim($parts[1]) : '#' );
            }
        }
    }

    if ( empty($items) ) return '';

    // emit simple markup (no controls)
    ob_start();
    echo '<div class="unmim-cat-scroller">';
    foreach($items as $it){
        echo '<a href="' . esc_url($it['url']) . '">' . esc_html($it['label']) . '</a>';
    }
    echo '</div>';
    unmim_enqueue_assets(); // ensure assets registered/enqueued
    wp_enqueue_style( 'unmim-cat-scroller' );
    wp_enqueue_script( 'unmim-cat-scroller' );
    return ob_get_clean();
}
add_shortcode( 'unmim_cat_scroller', 'unmim_cat_scroller_shortcode' );
