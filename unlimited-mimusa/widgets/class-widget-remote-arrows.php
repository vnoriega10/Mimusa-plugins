<?php
namespace Unlimited_Mimusa\Widgets;

if ( ! defined( 'ABSPATH' ) ) exit;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;

class Remote_Arrows_Widget extends Widget_Base {

    public function get_name() { return 'unmim_remote_arrows'; }
    public function get_title() { return __( 'Remote Arrows - Unlimited Mimusa', 'unlimited-mimusa' ); }
    public function get_icon() { return 'eicon-arrow-carousel'; }
    public function get_categories() { return [ 'general' ]; }

    public function get_script_depends() {
        return [ 'unmim-remote-arrows' ]; // registrar handle en plugin principal
    }

    public function get_style_depends() {
        return [ 'unmim-remote-arrows' ];
    }

    protected function register_controls() {
        $this->start_controls_section('content_section', ['label'=>__( 'Contenido', 'unlimited-mimusa' )]);

        $this->add_control('auto_attach', [
            'label' => __( 'Detectar carrusel más cercano', 'unlimited-mimusa' ),
            'type' => Controls_Manager::SWITCHER,
            'default' => 'yes',
            'label_on' => 'Sí',
            'label_off' => 'No',
            'return_value' => 'yes',
        ]);

        $this->add_control('target_selector', [
            'label' => __( 'Selector CSS del carrusel objetivo', 'unlimited-mimusa' ),
            'type' => Controls_Manager::TEXT,
            'placeholder' => '.mi-carousel, #gal-1 (dejar vacío para auto)',
            'description' => __( 'Si está vacío, intentará detectar el carrusel más cercano.', 'unlimited-mimusa' ),
        ]);

        $this->add_control('arrow_skin', [
            'label' => __( 'Estilo de flechas', 'unlimited-mimusa' ),
            'type' => Controls_Manager::SELECT,
            'options' => [ 'light'=>'Light','dark'=>'Dark','outline'=>'Outline' ],
            'default' => 'light',
        ]);

        $this->add_control('arrow_size', [
            'label'=>__( 'Tamaño (px)', 'unlimited-mimusa' ),
            'type'=>Controls_Manager::NUMBER,
            'default'=>36,
        ]);

        $this->add_control('show_on_hover', [
            'label' => __( 'Mostrar solo al pasar el ratón', 'unlimited-mimusa' ),
            'type' => Controls_Manager::SWITCHER,
            'default' => '',
        ]);
        
        // ---------- Estilos de las flechas ----------
        $this->add_control(
            'arrow_border_color',
            [
                'label' => __( 'Color del borde', 'unlimited-mimusa' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .unmim-remote-arrow' => 'border-color: {{VALUE}};',
                ],
                'default' => '#e6e6e6',
            ]
        );
        
        $this->add_control(
            'arrow_border_width',
            [
                'label' => __( 'Grosor del borde (px)', 'unlimited-mimusa' ),
                'type' => \Elementor\Controls_Manager::SLIDER,
                'size_units' => [ 'px' ],
                'range' => [ 'px' => [ 'min' => 0, 'max' => 8 ] ],
                'selectors' => [
                    '{{WRAPPER}} .unmim-remote-arrow' => 'border-width: {{SIZE}}{{UNIT}};',
                ],
                'default' => [ 'size' => 1 ],
            ]
        );
        
        $this->add_control(
            'arrow_bg_color',
            [
                'label' => __( 'Fondo', 'unlimited-mimusa' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .unmim-remote-arrow' => 'background-color: {{VALUE}};',
                ],
                'default' => '#ffffff',
            ]
        );
        
        $this->add_control(
            'arrow_border_radius',
            [
                'label' => __( 'Border radius (px)', 'unlimited-mimusa' ),
                'type' => \Elementor\Controls_Manager::SLIDER,
                'size_units' => [ 'px' ],
                'range' => [ 'px' => [ 'min' => 0, 'max' => 50 ] ],
                'selectors' => [
                    '{{WRAPPER}} .unmim-remote-arrow' => 'border-radius: {{SIZE}}{{UNIT}};',
                ],
                'default' => [ 'size' => 50 ],
            ]
        );
        
        // Color del icono SVG (path fill)
        $this->add_control(
            'arrow_icon_color',
            [
                'label' => __( 'Color del icono', 'unlimited-mimusa' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    // 1) para SVG inline path
                    '{{WRAPPER}} .unmim-remote-arrow .unmim-remote-icon path' => 'fill: {{VALUE}};',
                    // 2) fallback: si usas icon font o texto, color
                    '{{WRAPPER}} .unmim-remote-arrow' => 'color: {{VALUE}};',
                ],
                'default' => '#222222',
            ]
        );
        
        $this->add_responsive_control(
            'arrow_icon_size',
            [
                'label' => __( 'Tamaño del icono (px)', 'unlimited-mimusa' ),
                'type' => \Elementor\Controls_Manager::SLIDER,
                'size_units' => [ 'px' ],
                'range' => [ 'px' => [ 'min' => 8, 'max' => 80 ] ],
                'selectors' => [
                    '{{WRAPPER}} .unmim-remote-arrow .unmim-remote-icon' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
                    '{{WRAPPER}} .unmim-remote-arrow' => 'font-size: {{SIZE}}{{UNIT}};', // fallback
                ],
                'default' => [ 'size' => 20 ],
            ]
        );


        $this->end_controls_section();

        // Style tab: alignment, spacing...
        $this->start_controls_section('style_section', ['label'=>__( 'Estilos', 'unlimited-mimusa' ), 'tab'=>Controls_Manager::TAB_STYLE]);

        $this->add_control('arrows_align', [
            'label'=>__('Alineación', 'unlimited-mimusa'),
            'type'=>Controls_Manager::CHOOSE,
            'options'=>[
                'left'=>['title'=>'Left','icon'=>'eicon-h-align-left'],
                'center'=>['title'=>'Center','icon'=>'eicon-h-align-center'],
                'right'=>['title'=>'Right','icon'=>'eicon-h-align-right'],
            ],
            'default'=>'center',
            'selectors' => [
                '{{WRAPPER}} .unmim-remote-arrows' => 'justify-content: {{VALUE}};',
            ],
        ]);

        $this->end_controls_section();
    }

    protected function render() {
        $settings = $this->get_settings_for_display();
        $uid = 'unmim-remote-' . $this->get_id();

        // data- attributes
        $auto = ( isset($settings['auto_attach']) && $settings['auto_attach'] === 'yes' ) ? '1':'0';
        $sel = isset($settings['target_selector']) ? esc_attr( $settings['target_selector'] ) : '';

        // wrapper (flex container)
        echo '<div id="'.esc_attr($uid).'" class="unmim-remote-arrows" data-auto="'.$auto.'" data-target-selector="'.esc_attr($sel).'" role="group" aria-label="'.esc_attr__( 'Controles de carrusel', 'unlimited-mimusa' ).'">';

        // left arrow
        echo '<button class="unmim-remote-arrow unmim-remote-arrow--prev" aria-label="'.esc_attr__('Anterior','unlimited-mimusa').'" type="button">&lsaquo;</button>';

        // right arrow
        echo '<button class="unmim-remote-arrow unmim-remote-arrow--next" aria-label="'.esc_attr__('Siguiente','unlimited-mimusa').'" type="button">&rsaquo;</button>';

        echo '</div>';
        

        // Inline styles: tamaño y skin
        $size = intval( $settings['arrow_size'] );
        $skin = esc_attr( $settings['arrow_skin'] );
        $hideOnHover = ( isset($settings['show_on_hover']) && $settings['show_on_hover'] ) ? true : false;

        $inline_css = "
        #{$uid} .unmim-remote-arrow { width: {$size}px; height: {$size}px; line-height: {$size}px; }
        #{$uid} { --unmim-remote-skin: {$skin}; }
        ";
        if ( $hideOnHover ) {
            $inline_css .= "#{$uid} .unmim-remote-arrow { opacity: 0; transition: opacity .25s; } #{$uid}:hover .unmim-remote-arrow { opacity: 1; }";
        }

        echo '<style>'. $inline_css .'</style>';
    }
}
