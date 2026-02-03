<?php
/**
 * Plugin Name: Countdown Programable por Zona Horaria
 * Description: Contadores programables por zona horaria. Shortcode: [tz_countdown id="slug"]
 * Version: 0.4
 * Author: Víctor Noriega
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class TZ_Countdown_Plugin {

    public function __construct(){
        add_action('init', [ $this, 'register_cpt' ]);
        add_action('add_meta_boxes', [ $this, 'add_meta_boxes' ]);
        add_action('save_post', [ $this, 'save_meta' ]);
        add_action('wp_enqueue_scripts', [ $this, 'enqueue_assets' ]);
        add_shortcode('tz_countdown', [ $this, 'shortcode_render' ]);
    }

    public function register_cpt(){
        register_post_type('tz_countdown', [
            'label' => 'Countdown TZ',
            'public' => false,
            'show_ui' => true,
            'supports' => ['title','editor'],
        ]);
    }

    public function add_meta_boxes(){
        add_meta_box('tzc_main', 'Countdown Settings', [ $this, 'meta_box_html' ], 'tz_countdown', 'normal', 'default');
    }

    public function meta_box_html($post){
        wp_nonce_field('tzc_save', 'tzc_nonce');

        $start = get_post_meta($post->ID, 'tzc_start', true);
        $end = get_post_meta($post->ID, 'tzc_end', true);
        $tz = get_post_meta($post->ID, 'tzc_timezone', true) ?: 'UTC';
        $format = get_post_meta($post->ID, 'tzc_format', true) ?: 'DHMS';
        $preset = get_post_meta($post->ID, 'tzc_preset_style', true) ?: 'cards';

        $style_vars = get_post_meta($post->ID, 'tzc_style_vars', true);
        if (!$style_vars || !is_array($style_vars)) {
            // valores por defecto
            $style_vars = [
                // cards
                'card_bg' => '#0f172a',
                'card_color' => '#ffffff',
                'sep_color' => '#9aa4b2',
                'card_radius' => '10px',
                'card_padding' => '12px 18px',
                'card_gap' => '12px',
                'card_num_size' => '1.6rem',
                'card_label_size' => '0.75rem',
                // title
                'title_color' => '#ffffff',
                'title_size' => '2rem',
                // cta
                'cta_bg' => '#ffd400',
                'cta_color' => '#111111',
                'cta_radius' => '999px',
                'cta_padding' => '14px 30px',
                'cta_font_size' => '1rem',
                // root
                'root_bg' => '#000000',
                'root_padding' => '18px 28px',
            ];
        }

        $msg_before = get_post_meta($post->ID, 'tzc_before', true) ?: 'La promoción empieza en:';
        $msg_active = get_post_meta($post->ID, 'tzc_active', true) ?: '¡Promoción activa!';
        $msg_after = get_post_meta($post->ID, 'tzc_after', true) ?: 'Promoción finalizada.';

        $show_active = get_post_meta($post->ID, 'tzc_show_active', true);
        if ($show_active === '') $show_active = '1'; // por defecto mostrar

        $show_sep = get_post_meta($post->ID, 'tzc_show_sep', true);
        if ($show_sep === '') $show_sep = '1'; // por defecto mostrar separadores

        ?>

        <!-- Zona horaria y fechas -->
        <p>
            <label>Zona horaria:</label><br/>
            <select id="tzc_timezone" name="tzc_timezone">
                <?php
                $zones = timezone_identifiers_list();
                foreach($zones as $zone){
                    $sel = selected($tz, $zone, false);
                    echo "<option value=\"{$zone}\" {$sel}>{$zone}</option>";
                }
                ?>
            </select>
        </p>

        <p>
            <label>Fecha inicio (local a la zona seleccionada):</label><br/>
            <input type="datetime-local" id="tzc_start" name="tzc_start" value="<?php echo esc_attr( $this->utc_to_local_datetime($start, $tz) ); ?>" />
        </p>

        <p>
            <label>Fecha fin (local a la zona seleccionada):</label><br/>
            <input type="datetime-local" id="tzc_end" name="tzc_end" value="<?php echo esc_attr( $this->utc_to_local_datetime($end, $tz) ); ?>" />
        </p>

        <p>
            <label>Formato:</label><br/>
            <select name="tzc_format">
                <option value="DHMS" <?php selected($format,'DHMS'); ?>>Días:Horas:Minutos:Segundos</option>
                <option value="HMS" <?php selected($format,'HMS'); ?>>Horas:Minutos:Segundos</option>
            </select>
        </p>

        <hr/>

        <h4>Estilo / Preset</h4>
        <p>
            <label>Preset de estilo:</label><br/>
            <select name="tzc_preset_style" id="tzc_preset_style">
                <option value="cards" <?php selected($preset,'cards'); ?>>Cards (bloques numéricos)</option>
                <option value="flip" <?php selected($preset,'flip'); ?>>Flip (animación)</option>
                <option value="ring" <?php selected($preset,'ring'); ?>>Ring (anillos)</option>
                <option value="digital" <?php selected($preset,'digital'); ?>>Digital</option>
                <option value="minimal" <?php selected($preset,'minimal'); ?>>Minimal</option>
            </select>
        </p>

        <div id="tzc_style_vars" style="margin-top:12px;">
            <h5>Variables (Cards / Título / CTA / Root)</h5>

            <p>
                <label>Color fondo card:</label><br/>
                <input type="text" name="tzc_style_vars[card_bg]" value="<?php echo esc_attr($style_vars['card_bg']); ?>" class="tzc-color-field" />
            </p>
            <p>
                <label>Color texto card:</label><br/>
                <input type="text" name="tzc_style_vars[card_color]" value="<?php echo esc_attr($style_vars['card_color']); ?>" class="tzc-color-field" />
            </p>
            <p>
                <label>Color separador:</label><br/>
                <input type="text" name="tzc_style_vars[sep_color]" value="<?php echo esc_attr($style_vars['sep_color']); ?>" class="tzc-color-field" />
            </p>

            <p>
                <label>Border radius (cards):</label><br/>
                <input type="text" name="tzc_style_vars[card_radius]" value="<?php echo esc_attr($style_vars['card_radius']); ?>" />
            </p>
            <p>
                <label>Padding (cards, ej: 12px 18px):</label><br/>
                <input type="text" name="tzc_style_vars[card_padding]" value="<?php echo esc_attr($style_vars['card_padding']); ?>" />
            </p>
            <p>
                <label>Gap entre cards:</label><br/>
                <input type="text" name="tzc_style_vars[card_gap]" value="<?php echo esc_attr($style_vars['card_gap']); ?>" />
            </p>
            <p>
                <label>Tamaño número (ej: 1.6rem):</label><br/>
                <input type="text" name="tzc_style_vars[card_num_size]" value="<?php echo esc_attr($style_vars['card_num_size']); ?>" />
            </p>
            <p>
                <label>Tamaño label (ej: 0.75rem):</label><br/>
                <input type="text" name="tzc_style_vars[card_label_size]" value="<?php echo esc_attr($style_vars['card_label_size']); ?>" />
            </p>

            <hr/>

            <h5>Título</h5>
            <p>
                <label>Color título:</label><br/>
                <input type="text" name="tzc_style_vars[title_color]" value="<?php echo esc_attr($style_vars['title_color']); ?>" class="tzc-color-field" />
            </p>
            <p>
                <label>Tamaño título (ej: 2rem):</label><br/>
                <input type="text" name="tzc_style_vars[title_size]" value="<?php echo esc_attr($style_vars['title_size']); ?>" />
            </p>

            <hr/>

            <h5>Botón (CTA)</h5>
            <p>
                <label>Color fondo botón:</label><br/>
                <input type="text" name="tzc_style_vars[cta_bg]" value="<?php echo esc_attr($style_vars['cta_bg']); ?>" class="tzc-color-field" />
            </p>
            <p>
                <label>Color texto botón:</label><br/>
                <input type="text" name="tzc_style_vars[cta_color]" value="<?php echo esc_attr($style_vars['cta_color']); ?>" class="tzc-color-field" />
            </p>
            <p>
                <label>Border radius (ej: 999px):</label><br/>
                <input type="text" name="tzc_style_vars[cta_radius]" value="<?php echo esc_attr($style_vars['cta_radius']); ?>" />
            </p>
            <p>
                <label>Padding botón (ej: 14px 30px):</label><br/>
                <input type="text" name="tzc_style_vars[cta_padding]" value="<?php echo esc_attr($style_vars['cta_padding']); ?>" />
            </p>
            <p>
                <label>Tamaño texto botón (ej: 1rem):</label><br/>
                <input type="text" name="tzc_style_vars[cta_font_size]" value="<?php echo esc_attr($style_vars['cta_font_size']); ?>" />
            </p>

            <hr/>

            <h5>Root / Fondo</h5>
            <p>
                <label>Color fondo contenedor (root):</label><br/>
                <input type="text" name="tzc_style_vars[root_bg]" value="<?php echo esc_attr($style_vars['root_bg']); ?>" class="tzc-color-field" />
            </p>
            <p>
                <label>Padding root (ej: 18px 28px):</label><br/>
                <input type="text" name="tzc_style_vars[root_padding]" value="<?php echo esc_attr($style_vars['root_padding']); ?>" />
            </p>

        </div>

        <hr/>

        <h4>Botón (CTA) - contenido</h4>
        <p>
            <label>Texto del botón:</label><br/>
            <input type="text" name="tzc_button_text" value="<?php echo esc_attr( get_post_meta($post->ID,'tzc_button_text', true) ?: 'Comprar' ); ?>" style="width:100%;" />
        </p>
        <p>
            <label>URL del botón (ej: mi-tienda.com/coleccion o www.tienda.com):</label><br/>
            <!-- Cambiado a text para permitir entradas sin scheme (https://) -->
            <input type="text" name="tzc_button_url" value="<?php echo esc_attr( get_post_meta($post->ID,'tzc_button_url', true) ?: '' ); ?>" style="width:100%;" />
        </p>

        <hr/>

        <p>
            <label>Mensaje antes:</label><br/>
            <input type="text" name="tzc_before" value="<?php echo esc_attr($msg_before); ?>" style="width:100%;" />
        </p>

        <p>
            <label>
                <input type="checkbox" name="tzc_show_active" value="1" <?php checked($show_active, '1'); ?> />
                Mostrar mensaje activo
            </label>
        </p>

        <p>
            <label>Mensaje activo:</label><br/>
            <input type="text" name="tzc_active" value="<?php echo esc_attr($msg_active); ?>" style="width:100%;" />
        </p>

        <hr/>

        <p>
            <label>
                <input type="checkbox" name="tzc_show_sep" value="1" <?php checked($show_sep, '1'); ?> />
                Mostrar separadores (:) entre unidades
            </label>
            <br/><small>Si lo desmarcas, no se mostrarán los ":" entre cards.</small>
        </p>

        <p>
            <label>Mensaje después:</label><br/>
            <input type="text" name="tzc_after" value="<?php echo esc_attr($msg_after); ?>" style="width:100%;" />
        </p>

        <p><em>Nota: al guardar, las fechas se convertirán a UTC para almacenamiento.</em></p>

        <script>
        // Pequeño helper: añadir color picker nativo (si el navegador lo soporta)
        (function(){
            document.querySelectorAll('.tzc-color-field').forEach(function(inp){
                try{
                    var color = inp.value || '#000000';
                    var picker = document.createElement('input');
                    picker.type = 'color';
                    picker.value = color;
                    picker.style.marginLeft = '8px';
                    picker.addEventListener('input', function(){ inp.value = picker.value; });
                    inp.parentNode.appendChild(picker);
                }catch(e){}
            });
        })();
        </script>

        <?php
    }


    // Convert stored UTC ISO to local datetime-local value for admin input
    private function utc_to_local_datetime($utc_iso, $tz){
        if (!$utc_iso) return '';
        try {
            $dt = new DateTime($utc_iso, new DateTimeZone('UTC'));
            $dt->setTimezone(new DateTimeZone($tz));
            return $dt->format('Y-m-d\TH:i'); // for datetime-local input
        } catch(Exception $e){
            return '';
        }
    }

    // Normaliza URL: si no tiene esquema (http:// o https://) le añade https://
    private function tzc_normalize_url_scheme($raw_url){
        $u = trim($raw_url);
        if ($u === '') return '';
        // Si ya tiene esquema (ej: http://, https://, mailto:, ftp:, etc.) dejamos tal cual
        if (preg_match('#^[a-zA-Z][a-zA-Z0-9+.-]*://#', $u)) {
            return $u;
        }
        // Si empieza con '//' (protocolo relativo), preservarlo y añadir 'https:' para hacerlo absoluto
        if (strpos($u, '//') === 0) {
            return 'https:' . $u;
        }
        // Sino, añadimos https:// por defecto
        return 'https://' . $u;
    }

    public function save_meta($post_id){
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
        if (!isset($_POST['tzc_nonce']) || !wp_verify_nonce($_POST['tzc_nonce'], 'tzc_save')) return;
        if (get_post_type($post_id) !== 'tz_countdown') return;

        $tz = sanitize_text_field($_POST['tzc_timezone'] ?? 'UTC');
        $start_local = sanitize_text_field($_POST['tzc_start'] ?? '');
        $end_local = sanitize_text_field($_POST['tzc_end'] ?? '');
        $format = sanitize_text_field($_POST['tzc_format'] ?? 'DHMS');

        // Guardar texto y url del botón CTA
        $button_text = sanitize_text_field($_POST['tzc_button_text'] ?? 'Comprar');
        $button_url_raw  = isset($_POST['tzc_button_url']) ? trim($_POST['tzc_button_url']) : '';
        $button_url_normalized = $this->tzc_normalize_url_scheme($button_url_raw);
        $button_url  = $button_url_normalized ? esc_url_raw($button_url_normalized) : '#';

        // Convert local datetimes to UTC ISO using PHP DateTime and the selected tz
        if ($start_local){
            try {
                $dt = new DateTime($start_local, new DateTimeZone($tz));
                $dt->setTimezone(new DateTimeZone('UTC'));
                update_post_meta($post_id, 'tzc_start', $dt->format(DATE_ATOM));
            } catch(Exception $e){
                // ignore
            }
        } else {
            delete_post_meta($post_id, 'tzc_start');
        }

        if ($end_local){
            try {
                $dt = new DateTime($end_local, new DateTimeZone($tz));
                $dt->setTimezone(new DateTimeZone('UTC'));
                update_post_meta($post_id, 'tzc_end', $dt->format(DATE_ATOM));
            } catch(Exception $e){
                // ignore
            }
        } else {
            delete_post_meta($post_id, 'tzc_end');
        }

        update_post_meta($post_id, 'tzc_timezone', $tz);
        update_post_meta($post_id, 'tzc_format', $format);
        update_post_meta($post_id, 'tzc_before', sanitize_text_field($_POST['tzc_before'] ?? ''));
        update_post_meta($post_id, 'tzc_after', sanitize_text_field($_POST['tzc_after'] ?? ''));

        // show active checkbox
        $show_active = isset($_POST['tzc_show_active']) ? '1' : '0';
        update_post_meta($post_id, 'tzc_show_active', $show_active);

        // show sep checkbox
        $show_sep = isset($_POST['tzc_show_sep']) ? '1' : '0';
        update_post_meta($post_id, 'tzc_show_sep', $show_sep);

        // save active message (even if hidden; admin can toggle)
        update_post_meta($post_id, 'tzc_active', sanitize_text_field($_POST['tzc_active'] ?? ''));

        // Preset style
        $preset_style = sanitize_text_field($_POST['tzc_preset_style'] ?? 'cards');
        update_post_meta($post_id, 'tzc_preset_style', $preset_style);

        // Style vars (array)
        $style_vars_raw = $_POST['tzc_style_vars'] ?? [];
        $style_vars_clean = [];
        if (is_array($style_vars_raw)) {
            foreach ($style_vars_raw as $k => $v) {
                // permitimos valores como colores y unidades
                $style_vars_clean[$k] = sanitize_text_field($v);
            }
        }
        update_post_meta($post_id, 'tzc_style_vars', $style_vars_clean);

        // existing saves for messages and other fields (ya implementados)
        update_post_meta($post_id, 'tzc_format', $format);
        update_post_meta($post_id, 'tzc_button_text', $button_text);
        update_post_meta($post_id, 'tzc_button_url', $button_url);
    }

    public function enqueue_assets(){
        // Luxon CDN + plugin JS
        wp_register_script('luxon', 'https://cdn.jsdelivr.net/npm/luxon@3/build/global/luxon.min.js', [], null, true);
        wp_register_script('tzc-frontend', plugins_url('assets/tzc-frontend.js', __FILE__), ['luxon','jquery'], null, true);
        wp_register_style('tzc-style', plugins_url('assets/tzc-style.css', __FILE__));
        wp_enqueue_style('tzc-style');
        wp_enqueue_script('tzc-frontend');
    }

    public function shortcode_render($atts){
        $atts = shortcode_atts(['id' => ''], $atts, 'tz_countdown');
        $id = sanitize_text_field($atts['id']);
        if (!$id) return '<!-- tz_countdown: missing id -->';

        // Lookup CPT by slug
        $posts = get_posts([
            'name' => $id,
            'post_type' => 'tz_countdown',
            'post_status' => 'publish',
            'numberposts' => 1,
        ]);
        if (empty($posts)) return "<div class='tzc-root'>Counter '{$id}' not found.</div>";

        $post = $posts[0];
        $start = get_post_meta($post->ID,'tzc_start',true);
        $end = get_post_meta($post->ID,'tzc_end',true);
        $tz = get_post_meta($post->ID,'tzc_timezone',true) ?: 'UTC';
        $format = get_post_meta($post->ID,'tzc_format',true) ?: 'DHMS';
        $before = esc_html(get_post_meta($post->ID,'tzc_before',true) ?: 'Starts in:');
        $active = esc_html(get_post_meta($post->ID,'tzc_active',true) ?: '');
        $after = esc_html(get_post_meta($post->ID,'tzc_after',true) ?: 'Ended');

        // preset & style vars
        $preset = get_post_meta($post->ID, 'tzc_preset_style', true) ?: 'cards';
        $style_vars = get_post_meta($post->ID, 'tzc_style_vars', true) ?: [];

        // normalize var map (keys that JS expects as short names)
        $var_map = [
            'card_bg' => $style_vars['card_bg'] ?? '#0f172a',
            'card_color' => $style_vars['card_color'] ?? '#ffffff',
            'sep_color' => $style_vars['sep_color'] ?? '#9aa4b2',
            'card_radius' => $style_vars['card_radius'] ?? '10px',
            'card_padding' => $style_vars['card_padding'] ?? '12px 18px',
            'card_gap' => $style_vars['card_gap'] ?? '12px',
            'card_num_size' => $style_vars['card_num_size'] ?? '1.6rem',
            'card_label_size' => $style_vars['card_label_size'] ?? '0.75rem',
            'title_color' => $style_vars['title_color'] ?? '#ffffff',
            'title_size' => $style_vars['title_size'] ?? '2rem',
            'cta_bg' => $style_vars['cta_bg'] ?? '#ffd400',
            'cta_color' => $style_vars['cta_color'] ?? '#111111',
            'cta_radius' => $style_vars['cta_radius'] ?? '999px',
            'cta_padding' => $style_vars['cta_padding'] ?? '14px 30px',
            'cta_font_size' => $style_vars['cta_font_size'] ?? '1rem',
            'root_bg' => $style_vars['root_bg'] ?? '#000000',
            'root_padding' => $style_vars['root_padding'] ?? '18px 28px',
        ];

        // JSON para dataset (el JS lo parsea)
        $data_vars_json = wp_json_encode($var_map);

        // inline CSS custom properties (para que CSS los tome sin depender solo de JS)
        $style_inline = sprintf(
            '--tzc-card-bg:%s; --tzc-card-color:%s; --tzc-sep-color:%s; --tzc-card-radius:%s; --tzc-card-padding:%s; --tzc-card-gap:%s; --tzc-card-num-size:%s; --tzc-card-label-size:%s; --tzc-title-color:%s; --tzc-title-size:%s; --tzc-cta-bg:%s; --tzc-cta-color:%s; --tzc-cta-radius:%s; --tzc-cta-padding:%s; --tzc-cta-font-size:%s; --tzc-root-bg:%s; --tzc-root-padding:%s;',
            esc_attr($var_map['card_bg']),
            esc_attr($var_map['card_color']),
            esc_attr($var_map['sep_color']),
            esc_attr($var_map['card_radius']),
            esc_attr($var_map['card_padding']),
            esc_attr($var_map['card_gap']),
            esc_attr($var_map['card_num_size']),
            esc_attr($var_map['card_label_size']),
            esc_attr($var_map['title_color']),
            esc_attr($var_map['title_size']),
            esc_attr($var_map['cta_bg']),
            esc_attr($var_map['cta_color']),
            esc_attr($var_map['cta_radius']),
            esc_attr($var_map['cta_padding']),
            esc_attr($var_map['cta_font_size']),
            esc_attr($var_map['root_bg']),
            esc_attr($var_map['root_padding'])
        );

        $button_text = esc_html( get_post_meta($post->ID,'tzc_button_text', true) ?: 'Comprar' );
        $button_url  = esc_url( get_post_meta($post->ID,'tzc_button_url', true) ?: '#' );

        // show_active & show_sep flags
        $show_active = get_post_meta($post->ID, 'tzc_show_active', true);
        if ($show_active === '') $show_active = '1';
        $show_sep = get_post_meta($post->ID, 'tzc_show_sep', true);
        if ($show_sep === '') $show_sep = '1';

        ob_start();
        ?>
        <div class="tzc-root-container" style="background:<?php echo esc_attr($var_map['root_bg']); ?>; padding:<?php echo esc_attr($var_map['root_padding']); ?>; border:none;">
          <div class="tzc-root" id="tzc-<?php echo esc_attr($id); ?>"
               data-start="<?php echo esc_attr($start); ?>"
               data-end="<?php echo esc_attr($end); ?>"
               data-tz="<?php echo esc_attr($tz); ?>"
               data-format="<?php echo esc_attr($format); ?>"
               data-before="<?php echo esc_attr($before); ?>"
               data-active="<?php echo esc_attr($active); ?>"
               data-after="<?php echo esc_attr($after); ?>"
               data-style="<?php echo esc_attr($preset); ?>"
               data-style-vars="<?php echo esc_attr($data_vars_json); ?>"
               data-show-active="<?php echo esc_attr($show_active); ?>"
               data-show-sep="<?php echo esc_attr($show_sep); ?>"
               style="<?php echo esc_attr($style_inline); ?>"
               >
            <div class="tzc-inner" role="region" aria-label="Cuenta regresiva">
              <div class="tzc-headline">
                <?php
                  echo '<div class="tzc-title">' . esc_html( get_the_title($post->ID) ?: 'Oferta' ) . '</div>';
                ?>
              </div>

              <div class="tzc-timer-wrapper">
                <div class="tzc-message">Cargando contador…</div>
                <div class="tzc-timer" aria-live="polite" role="status"></div>
              </div>

              <div class="tzc-cta-wrapper">
                <a class="tzc-cta" href="<?php echo esc_attr($button_url); ?>" target="_blank" rel="noopener noreferrer"><?php echo $button_text; ?></a>
              </div>
            </div>
          </div>
        </div>
        <?php
        return ob_get_clean();

    }

}

new TZ_Countdown_Plugin();
