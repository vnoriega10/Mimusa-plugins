<?php
namespace Unlimited_Mimusa\Widgets;

if ( ! defined( 'ABSPATH' ) ) exit;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Repeater;
use Elementor\Group_Control_Typography;

class Cat_Scroller_Widget extends Widget_Base {

    public function get_name() {
        return 'unmim_cat_scroller';
    }

    public function get_title() {
        return __( 'Cat Scroller - Unlimited Mimusa', 'unlimited-mimusa' );
    }

    public function get_icon() {
        return 'eicon-slider-album';
    }

    public function get_categories() {
        return [ 'general' ];
    }

    public function get_style_depends() {
        return [ 'unmim-cat-scroller' ];
    }

    public function get_script_depends() {
        return [ 'unmim-cat-scroller' ];
    }

    protected function register_controls() {
        // Content
        $this->start_controls_section(
            'section_content',
            [ 'label' => __( 'Contenido', 'unlimited-mimusa' ) ]
        );

        $repeater = new Repeater();

        $repeater->add_control(
            'label',
            [
                'label' => __( 'Texto', 'unlimited-mimusa' ),
                'type' => Controls_Manager::TEXT,
                'default' => __( 'Categoría', 'unlimited-mimusa' ),
                'label_block' => true,
            ]
        );

        $repeater->add_control(
            'url',
            [
                'label' => __( 'URL', 'unlimited-mimusa' ),
                'type' => Controls_Manager::URL,
                'placeholder' => 'https://',
            ]
        );

        $this->add_control(
            'items',
            [
                'label' => __( 'Ítems (links)', 'unlimited-mimusa' ),
                'type' => Controls_Manager::REPEATER,
                'fields' => $repeater->get_controls(),
                'default' => [
                    [ 'label' => 'Item 1', 'url' => [ 'url' => '#' ] ],
                    [ 'label' => 'Item 2', 'url' => [ 'url' => '#' ] ],
                    [ 'label' => 'Item 3', 'url' => [ 'url' => '#' ] ],
                    [ 'label' => 'Item 4', 'url' => [ 'url' => '#' ] ],
                    [ 'label' => 'Item 5', 'url' => [ 'url' => '#' ] ],
                    [ 'label' => 'Item 6', 'url' => [ 'url' => '#' ] ],
                    [ 'label' => 'Item 7', 'url' => [ 'url' => '#' ] ],
                    [ 'label' => 'Item 8', 'url' => [ 'url' => '#' ] ],
                ],
                'title_field' => '{{{ label }}}',
            ]
        );

        // Option: number visible on desktop (informative)
        $this->add_control(
            'visible_desktop',
            [
                'label' => __( 'Visibles en desktop (referencia)', 'unlimited-mimusa' ),
                'type' => Controls_Manager::SELECT,
                'options' => [
                    '6' => '6',
                    '7' => '7',
                    '8' => '8',
                    '9' => '9',
                ],
                'default' => '8',
            ]
        );
        
        // Visibles en móvil
        $this->add_control(
            'visible_mobile',
            [
                'label' => __( 'Visibles en móvil', 'unlimited-mimusa' ),
                'type' => Controls_Manager::SELECT,
                'options' => [
                    '1' => '1',
                    '2' => '2',
                    '3' => '3',
                    '4' => '4',
                ],
                'default' => '2',
            ]
        );


        $this->add_control(
            'drag_to_scroll',
            [
                'label' => __( 'Habilitar arrastre con mouse', 'unlimited-mimusa' ),
                'type' => Controls_Manager::SWITCHER,
                'label_on' => 'Sí',
                'label_off' => 'No',
                'default' => 'yes',
            ]
        );

        $this->end_controls_section();

        // Style
        $this->start_controls_section(
            'section_style',
            [ 'label' => __( 'Estilos', 'unlimited-mimusa' ), 'tab' => Controls_Manager::TAB_STYLE ]
        );

        $this->add_control(
            'gap',
            [
                'label' => __( 'Separación entre botones (px)', 'unlimited-mimusa' ),
                'type' => Controls_Manager::NUMBER,
                'default' => 8,
            ]
        );

        $this->add_control(
            'btn_bg',
            [
                'label' => __( 'Fondo del botón', 'unlimited-mimusa' ),
                'type' => Controls_Manager::COLOR,
                'default' => '#ffffff',
                'selectors' => [
                    '{{WRAPPER}} .unmim-cat-scroller a' => 'background: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'btn_border',
            [
                'label' => __( 'Color borde', 'unlimited-mimusa' ),
                'type' => Controls_Manager::COLOR,
                'default' => '#005A54',
                'selectors' => [
                    '{{WRAPPER}} .unmim-cat-scroller a' => 'border-color: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'btn_color',
            [
                'label' => __( 'Color texto', 'unlimited-mimusa' ),
                'type' => Controls_Manager::COLOR,
                'default' => '#000000',
                'selectors' => [
                    '{{WRAPPER}} .unmim-cat-scroller a' => 'color: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'scrollbar_color',
            [
                'label' => __( 'Color scrollbar', 'unlimited-mimusa' ),
                'type' => Controls_Manager::COLOR,
                'default' => '#005f56',
            ]
        );
        
        // Alineación de texto
        $this->add_control(
            'text_alignment',
            [
                'label' => __( 'Alineación del texto', 'unlimited-mimusa' ),
                'type' => Controls_Manager::CHOOSE,
                'options' => [
                    'left' => [
                        'title' => __( 'Izquierda', 'unlimited-mimusa' ),
                        'icon' => 'eicon-text-align-left',
                    ],
                    'center' => [
                        'title' => __( 'Centro', 'unlimited-mimusa' ),
                        'icon' => 'eicon-text-align-center',
                    ],
                    'right' => [
                        'title' => __( 'Derecha', 'unlimited-mimusa' ),
                        'icon' => 'eicon-text-align-right',
                    ],
                ],
                'default' => 'center',
                'selectors' => [
                    '{{WRAPPER}} .unmim-cat-scroller .unmim-cat-item' => 'text-align: {{VALUE}};',
                ],
            ]
        );


        $this->add_group_control( Group_Control_Typography::get_type(), [
            'name' => 'btn_typo',
            'selector' => '{{WRAPPER}} .unmim-cat-scroller a',
        ] );
        

        $this->end_controls_section();
    }

    protected function render() {
    $settings = $this->get_settings_for_display();

    // Enqueue assets explícitamente
    wp_enqueue_style( 'unmim-cat-scroller' );
    wp_enqueue_script( 'unmim-cat-scroller' );

    // Unique ID per widget instance
    $uid = 'unmim-cat-' . $this->get_id();

    // Leer gap y visible, con sanitización
    $gap = isset( $settings['gap'] ) ? intval( $settings['gap'] ) : 8;
    $visible = isset( $settings['visible_desktop'] ) ? intval( $settings['visible_desktop'] ) : 8;

    // Evitar valores inválidos
    if ( $visible < 1 ) {
        $visible = 1;
    }

    // Generar CSS específico para esta instancia (solo desktop)
    // Nota: usamos px para gap y calc con 100% para distribuir porcentajes
    $css = "
    /* CSS generado por Unlimited Mimusa - instancia {$uid} */
    #{$uid} { gap: {$gap}px; box-sizing: border-box; }
    @media (min-width: 1025px) {
        #{$uid} .unmim-cat-item {
            -webkit-box-flex: 0;
            -ms-flex: 0 0 calc((100% - ((" . ($visible - 1) . ") * {$gap}px)) / {$visible});
            flex: 0 0 calc((100% - ((" . ($visible - 1) . ") * {$gap}px)) / {$visible});
            max-width: calc((100% - ((" . ($visible - 1) . ") * {$gap}px)) / {$visible});
        }
    }
    ";
    
    // CSS para móviles
    $css .= "
    @media (max-width: 640px) {
        #{$uid} .unmim-cat-item {
            -webkit-box-flex: 0;
            -ms-flex: 0 0 calc((100% - ((" . ($settings['visible_mobile'] - 1) . ") * {$gap}px)) / {$settings['visible_mobile']});
            flex: 0 0 calc((100% - ((" . ($settings['visible_mobile'] - 1) . ") * {$gap}px)) / {$settings['visible_mobile']});
            max-width: calc((100% - ((" . ($settings['visible_mobile'] - 1) . ") * {$gap}px)) / {$settings['visible_mobile']});
            box-sizing: border-box;
            min-width: 0;
        }
    }";


    // Imprimir estilo inline para que tenga prioridad y sea específico
    echo '<style type="text/css">' . $css . '</style>';

    // Output principal
    echo '<div id="' . esc_attr( $uid ) . '" class="unmim-cat-scroller" data-drag="' . ( $settings['drag_to_scroll'] === 'yes' ? '1' : '0' ) . '" data-scrollbar="' . esc_attr( $settings['scrollbar_color'] ) . '" data-gap="' . esc_attr( $gap ) . '">';

    if ( ! empty( $settings['items'] ) && is_array( $settings['items'] ) ) {
        foreach ( $settings['items'] as $item ) {
            $label = isset( $item['label'] ) ? $item['label'] : '';
            $url = isset( $item['url']['url'] ) ? $item['url']['url'] : '#';
            $label_esc = esc_html( $label );
            $url_esc = esc_url( $url );
            echo '<a class="unmim-cat-item" href="' . $url_esc . '" title="' . esc_attr( $label ) . '">' . $label_esc . '</a>';
        }
    }

    echo '</div>';
}


    protected function _content_template() {
        ?>
        <#
        var uid = 'unmim-cat-' + settings.__widgetId;
        var gap = settings.gap || 8;
        var items = settings.items;
        #>
        <div id="{{ uid }}" class="unmim-cat-scroller" data-drag="{{ settings.drag_to_scroll }}" data-gap="{{ gap }}">
            <# if ( Array.isArray( items ) ) { items.forEach(function(item){ #>
                <a class="unmim-cat-item" href="{{ item.url.url }}">{{{ item.label }}}</a>
            <# }); } #>
        </div>
        <?php
    }
}
