<?php
/*
Plugin Name: Mimusa WebP Converter
Description: Selecciona imágenes y conviértelas a WebP con método fiable (cwebp -> Imagick -> GD) y nombres únicos.
Version: 1.4
Author: Mimusa
Text Domain: mimusa-webp-converter
*/

if (!defined('ABSPATH')) exit;

add_action('admin_menu', 'mwc_add_menu');
function mwc_add_menu() {
    add_media_page('WebP Converter', 'WebP Converter', 'upload_files', 'mwc-webp-converter', 'mwc_page_markup');
}

add_action('admin_enqueue_scripts', 'mwc_enqueue');
function mwc_enqueue($hook) {
    if ($hook !== 'media_page_mwc-webp-converter') return;
    wp_enqueue_style('mwc-admin-css', plugin_dir_url(__FILE__) . 'assets/admin.css');
    wp_enqueue_script('mwc-admin-js', plugin_dir_url(__FILE__) . 'assets/admin.js', array('jquery'), null, true);
    wp_localize_script('mwc-admin-js', 'mwc_ajax', array(
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('mwc_nonce'),
        'defaults' => array('quality' => 'high')
    ));
    wp_enqueue_media();
}

function mwc_page_markup() {
    ?>
    <div class="mwc-root">
        <div class="mwc-panel">
            <h1 class="mwc-title">Conversor WebP</h1>
            <p class="mwc-sub">Selecciona una o varias imágenes desde la biblioteca y conviértelas a WebP.</p>
            <div class="mwc-controls">
                <div class="mwc-config">
                    <label class="mwc-label">Calidad</label>
                    <div class="mwc-select-wrap">
                        <select id="mwc-quality" class="mwc-select">
                            <option value="low">Baja</option>
                            <option value="medium">Media</option>
                            <option value="high" selected>Alta</option>
                        </select>
                        <div class="mwc-hint">Baja = menor peso · Alta = máxima fidelidad</div>
                    </div>
                </div>
                <div class="mwc-actions">
                    <button id="mwc-select" class="mwc-btn">Seleccionar imágenes</button>
                    <button id="mwc-convert" class="mwc-btn mwc-primary" disabled>Convertir a WebP</button>
                </div>
            </div>
            <div id="mwc-list" class="mwc-list"></div>
            <div id="mwc-log" class="mwc-log"></div>
        </div>
    </div>
    <?php
}

add_action('wp_ajax_mwc_convert_attachments', 'mwc_convert_attachments');
function mwc_convert_attachments() {
    if (!check_ajax_referer('mwc_nonce', 'nonce', false)) {
        wp_send_json_error(array('message' => 'nonce'));
    }
    if (!current_user_can('upload_files')) {
        wp_send_json_error(array('message' => 'perm'));
    }
    $ids = isset($_POST['ids']) ? array_map('intval', (array) $_POST['ids']) : array();
    $quality_label = isset($_POST['quality']) ? sanitize_text_field($_POST['quality']) : 'high';
    $quality_map = array('low' => 30, 'medium' => 65, 'high' => 100);
    $quality = isset($quality_map[$quality_label]) ? $quality_map[$quality_label] : 100;
    if (empty($ids)) {
        wp_send_json_error(array('message' => 'none'));
    }
    $results = array();
    foreach ($ids as $id) {
        $results[$id] = mwc_convert_attachment_to_webp($id, $quality_label, $quality);
    }
    wp_send_json_success($results);
}

function mwc_has_cwebp() {
    if (defined('MWC_FORCE_NO_CWEBP') && MWC_FORCE_NO_CWEBP) return false;
    if (function_exists('shell_exec')) {
        $out = @shell_exec('cwebp -version 2>&1');
        if ($out && stripos($out, 'cwebp') !== false) return true;
    }
    if (function_exists('exec')) {
        @exec('cwebp -version 2>&1', $o, $r);
        if ($r === 0) return true;
    }
    if (function_exists('proc_open')) {
        $proc = @proc_open('cwebp -version', array(array('pipe','r'),array('pipe','w'),array('pipe','w')), $pipes);
        if (is_resource($proc)) {
            $s = stream_get_contents($pipes[1]);
            foreach ($pipes as $p) @fclose($p);
            $r = @proc_close($proc);
            if ($r === 0 || stripos($s, 'cwebp') !== false) return true;
        }
    }
    return false;
}

function mwc_generate_unique_path($dir, $basename) {
    $base = pathinfo($basename, PATHINFO_FILENAME);
    $ext = pathinfo($basename, PATHINFO_EXTENSION);
    $candidate = $dir . '/' . $base . '.' . $ext;
    if (!file_exists($candidate)) return $candidate;
    $i = 1;
    while (true) {
        $candidate = $dir . '/' . $base . '-' . $i . '.' . $ext;
        if (!file_exists($candidate)) return $candidate;
        $i++;
    }
}

function mwc_convert_attachment_to_webp($attachment_id, $quality_label = 'high', $quality = 100) {
    $file = get_attached_file($attachment_id);
    if (!$file || !file_exists($file)) return array('status' => 'error', 'message' => 'no_file');
    $mime = get_post_mime_type($attachment_id);
    $allowed = array('image/jpeg', 'image/png', 'image/jpg');
    if (!in_array($mime, $allowed)) return array('status' => 'error', 'message' => 'unsupported');
    $uploads = wp_get_upload_dir();
    $orig_metadata = wp_get_attachment_metadata($attachment_id);
    $orig_dir = dirname($file);
    $orig_basename = pathinfo($file, PATHINFO_FILENAME);
    $tentative_new_name = $orig_basename . '.webp';
    $new_file = mwc_generate_unique_path($orig_dir, $tentative_new_name);
    $method_used = 'none';
    $cwebp_available = mwc_has_cwebp();
    if ($cwebp_available) {
        $is_png = in_array($mime, array('image/png'));
        $lossless = ($quality_label === 'high' && $is_png) ? '-lossless' : '';
        $q = (int)$quality;
        $cmd = 'cwebp -quiet -m 6 ' . $lossless . ' -q ' . $q . ' ' . escapeshellarg($file) . ' -o ' . escapeshellarg($new_file) . ' 2>&1';
        $output = null;
        $return_var = null;
        @exec($cmd, $output, $return_var);
        if ($return_var === 0 && file_exists($new_file)) {
            $method_used = 'cwebp';
        } else {
            if (file_exists($new_file)) @unlink($new_file);
            $cwebp_available = false;
        }
    }
    if (!$cwebp_available && class_exists('Imagick')) {
        try {
            $im = new Imagick($file);
            if ($quality_label === 'high') {
                $im->setImageFormat('webp');
                $im->setOption('webp:lossless', 'true');
                $im->setOption('webp:method', '6');
            } else {
                $im->setImageFormat('webp');
                $im->setImageCompressionQuality((int)$quality);
                $im->setOption('webp:lossless', 'false');
                $im->setOption('webp:method', '6');
            }
            $im->stripImage();
            $im->writeImage($new_file);
            $im->clear();
            $im->destroy();
            if (file_exists($new_file)) $method_used = 'imagick';
        } catch (Exception $e) {
            if (file_exists($new_file)) @unlink($new_file);
            $method_used = 'none';
        }
    }
    if ($method_used === 'none') {
        $data = @file_get_contents($file);
        if ($data === false) return array('status' => 'error', 'message' => 'read_fail');
        $img = @imagecreatefromstring($data);
        if ($img === false) return array('status' => 'error', 'message' => 'create_fail');
        $w = imagesx($img);
        $h = imagesy($img);
        $dst = imagecreatetruecolor($w, $h);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        $transparent = imagecolorallocatealpha($dst, 255, 255, 255, 127);
        imagefilledrectangle($dst, 0, 0, $w, $h, $transparent);
        imagecopyresampled($dst, $img, 0, 0, 0, 0, $w, $h, $w, $h);
        $saved = @imagewebp($dst, $new_file, (int)$quality);
        imagedestroy($dst);
        imagedestroy($img);
        if ($saved === false || !file_exists($new_file)) return array('status' => 'error', 'message' => 'save_fail');
        $method_used = 'gd';
    }
    $sizes_to_remove = array();
    if (is_array($orig_metadata) && isset($orig_metadata['sizes'])) {
        foreach ($orig_metadata['sizes'] as $size) {
            if (isset($size['file'])) $sizes_to_remove[] = $orig_dir . '/' . $size['file'];
        }
    }
    foreach ($sizes_to_remove as $sfile) {
        if (file_exists($sfile)) @unlink($sfile);
    }
    if (file_exists($file)) @unlink($file);
    $relative_new = str_replace(trailingslashit($uploads['basedir']), '', $new_file);
    $relative_new = ltrim($relative_new, '/');
    update_post_meta($attachment_id, '_wp_attached_file', $relative_new);
    $new_meta = wp_generate_attachment_metadata($attachment_id, $new_file);
    if (is_array($new_meta) && !empty($new_meta)) {
        wp_update_attachment_metadata($attachment_id, $new_meta);
    }
    $new_url = trailingslashit($uploads['baseurl']) . $relative_new;
    wp_update_post(array('ID' => $attachment_id, 'post_mime_type' => 'image/webp', 'guid' => $new_url));
    return array('status' => 'success', 'url' => $new_url, 'quality' => $quality, 'method' => $method_used);
}
