<?php
/*
Plugin Name: Mimusa WP Performance Helper
Description: Panel con recomendaciones automáticas para imágenes pesadas, CSS/JS grandes, plugins sin actualizar, tamaño de base de datos y sugerencias para Core Web Vitals.
Version: 1.0.1
Author: Mimusa
Text Domain: mimusa-wp-performance-helper
*/
if (!defined('ABSPATH')) exit;
define('MIMUSA_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('MIMUSA_PLUGIN_URL', plugin_dir_url(__FILE__));
add_action('admin_menu', 'mimusa_add_admin_menu');
add_action('admin_enqueue_scripts', 'mimusa_enqueue_assets');
add_action('wp_ajax_mimusa_scan', 'mimusa_ajax_scan');
function mimusa_add_admin_menu() {
    add_menu_page('Mimusa WP Performance Helper', 'Mimusa Performance', 'manage_options', 'mimusa-performance', 'mimusa_admin_page', 'dashicons-performance', 58);
}
function mimusa_enqueue_assets($hook) {
    if (!isset($_GET['page']) || $_GET['page'] !== 'mimusa-performance') return;
    wp_register_style('mimusa-admin-css', MIMUSA_PLUGIN_URL . 'assets/css/admin.css', array(), '1.0.1');
    wp_register_script('mimusa-admin-js', MIMUSA_PLUGIN_URL . 'assets/js/admin.js', array('jquery'), '1.0.1', true);
    wp_enqueue_style('mimusa-admin-css');
    wp_enqueue_script('mimusa-admin-js');
    wp_localize_script('mimusa-admin-js', 'mimusa_ajax', array(
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('mimusa_nonce'),
    ));
}
function mimusa_admin_page() {
    echo '<div class="mimusa-root">';
    echo '<header class="mimusa-header"><h1>Mimusa WP Performance Helper</h1><button id="mimusa-scan" class="mimusa-button">Ejecutar análisis</button></header>';
    echo '<div id="mimusa-results" class="mimusa-results">';
    echo '<section class="mimusa-panel" id="mimusa-images"><h2>Imágenes pesadas</h2><div class="mimusa-body">Presiona "Ejecutar análisis" para buscar imágenes mayores a 1MB.</div></section>';
    echo '<section class="mimusa-panel" id="mimusa-assets"><h2>CSS / JS grandes</h2><div class="mimusa-body">Presiona "Ejecutar análisis" para buscar archivos grandes en el tema activo.</div></section>';
    echo '<section class="mimusa-panel" id="mimusa-plugins"><h2>Plugins sin actualizar</h2><div class="mimusa-body">Presiona "Ejecutar análisis" para listar plugins con actualizaciones disponibles.</div></section>';
    echo '<section class="mimusa-panel" id="mimusa-db"><h2>Tamaño base de datos</h2><div class="mimusa-body">Presiona "Ejecutar análisis" para calcular el tamaño de la base de datos.</div></section>';
    echo '<section class="mimusa-panel" id="mimusa-cwv"><h2>Sugerencias Core Web Vitals</h2><div class="mimusa-body">Presiona "Ejecutar análisis" para ver sugerencias personalizadas.</div></section>';
    echo '</div>';
    echo '</div>';
}
function mimusa_ajax_scan() {
    if (!current_user_can('manage_options')) wp_send_json_error(array('message' => 'No autorizado'), 403);
    if (!check_ajax_referer('mimusa_nonce', 'nonce', false)) wp_send_json_error(array('message' => 'Nonce inválido'), 400);
    global $wpdb;
    $image_threshold = 1048576;
    $asset_threshold = 204800;
    $images = array();
    $args = array('post_type' => 'attachment', 'post_mime_type' => 'image', 'posts_per_page' => -1);
    $attachments = get_posts($args);
    foreach ($attachments as $att) {
        $file = get_attached_file($att->ID);
        if ($file && file_exists($file)) {
            $size = filesize($file);
            if ($size >= $image_threshold) {
                $images[] = array('id' => $att->ID, 'file' => str_replace(ABSPATH, '', $file), 'size' => $size, 'url' => wp_get_attachment_url($att->ID));
            }
        }
    }
    $assets = array();
    $theme_dir = get_stylesheet_directory();
    if (is_dir($theme_dir)) {
        $iter = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($theme_dir));
        foreach ($iter as $file) {
            if (!$file->isFile()) continue;
            $ext = strtolower(pathinfo($file->getFilename(), PATHINFO_EXTENSION));
            if ($ext === 'css' || $ext === 'js') {
                $size = $file->getSize();
                if ($size >= $asset_threshold) {
                    $rel = str_replace(trailingslashit(ABSPATH), '', $file->getPathname());
                    $assets[] = array('type' => $ext === 'css' ? 'css' : 'js', 'handle' => basename($file->getFilename()), 'path' => $rel, 'size' => $size);
                }
            }
        }
    }
    require_once ABSPATH . 'wp-admin/includes/plugin.php';
    $all_plugins = get_plugins();
    $updates = get_site_transient('update_plugins');
    $outdated = array();
    if (!empty($updates->response) && is_array($updates->response)) {
        foreach ($updates->response as $plugin_file => $update_data) {
            if (isset($all_plugins[$plugin_file])) {
                $outdated[] = array('file' => $plugin_file, 'name' => $all_plugins[$plugin_file]['Name'], 'version' => $all_plugins[$plugin_file]['Version'], 'new_version' => $update_data->new_version);
            }
        }
    }
    $tables = $wpdb->get_results("SHOW TABLE STATUS", ARRAY_A);
    $db_size = 0;
    $table_details = array();
    if ($tables) {
        foreach ($tables as $t) {
            $data_length = isset($t['Data_length']) ? intval($t['Data_length']) : 0;
            $index_length = isset($t['Index_length']) ? intval($t['Index_length']) : 0;
            $total = $data_length + $index_length;
            $db_size += $total;
            $table_details[] = array('name' => $t['Name'], 'size' => $total);
        }
    }
    $suggestions = array();
    if (!empty($images)) $suggestions[] = 'Optimizar imágenes: convertir a WebP, reducir resolución o calidad, y activar lazy-loading.';
    else $suggestions[] = 'Imágenes optimizadas. Mantén la conversión a WebP y compresión al subir nuevas imágenes.';
    if (!empty($assets)) $suggestions[] = 'Reducir CSS/JS grandes en el tema: minificar, dividir carga y diferir scripts no críticos.';
    else $suggestions[] = 'Los assets del tema parecen dentro de límites.';
    if (!empty($outdated)) $suggestions[] = 'Actualizar plugins: haz backup antes y actualiza los plugins listados.';
    else $suggestions[] = 'No hay plugins con actualizaciones pendientes.';
    $cwv = array();
    $total_render_blocking = 0;
    foreach ($assets as $a) {
        if ($a['type'] === 'css') $total_render_blocking++;
        if ($a['type'] === 'js') $total_render_blocking++;
    }
    if ($total_render_blocking > 5) $cwv[] = 'Detectados varios recursos potencialmente de bloqueo de render: carga críticos en línea y difiere el resto.';
    else $cwv[] = 'Recursos críticos bajo control.';
    if ($db_size > 104857600) $cwv[] = 'La base de datos excede 100MB: limpiar tablas transitorias y revisa revisiones de post.';
    else $cwv[] = 'Tamaño de base de datos dentro de rangos normales.';
    $response = array(
        'images' => $images,
        'assets' => $assets,
        'outdated_plugins' => $outdated,
        'db' => array('size' => $db_size, 'tables' => $table_details),
        'suggestions' => $suggestions,
        'cwv' => $cwv,
        'thresholds' => array('image_bytes' => $image_threshold, 'asset_bytes' => $asset_threshold),
    );
    wp_send_json_success($response);
}
