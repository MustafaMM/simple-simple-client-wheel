<?php

namespace SimpleSimple\ClientWheel;

use Elementor\Controls_Manager as Controls;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;
use Elementor\Widget_Base;

defined( 'ABSPATH' ) || exit;

final class Wheel_Widget extends Widget_Base {
    public function get_name() {
        return 'simple_simple_client_wheel';
    }

    public function get_title() {
        return __( 'Client Wheel', 'simple-simple-client-wheel' );
    }

    public function get_icon() {
        return 'eicon-slider-album';
    }

    public function get_categories() {
        return [ 'general' ];
    }

    public function get_keywords() {
        return [ 'client', 'portfolio', 'case study', 'carousel', 'wheel' ];
    }

    public function get_style_depends(): array {
        return [ ASSET_HANDLE ];
    }

    public function get_script_depends(): array {
        return [ ASSET_HANDLE ];
    }

    protected function register_controls() {
        $options = [];
        foreach ( published_cases() as $case ) {
            $options[ $case->ID ] = profile( $case->ID )['name'] ?: get_the_title( $case );
        }

        $this->start_controls_section( 'clients', [
            'label' => __( 'Clients', 'simple-simple-client-wheel' ),
        ] );
        $this->add_control( 'source', [
            'label'   => __( 'Show', 'simple-simple-client-wheel' ),
            'type'    => Controls::SELECT,
            'options' => [
                'all'      => __( 'All published case studies', 'simple-simple-client-wheel' ),
                'selected' => __( 'Selected case studies', 'simple-simple-client-wheel' ),
            ],
            'default' => 'all',
        ] );
        $order = new Repeater();
        $order->add_control( 'case_id', [
            'label'   => __( 'Case study', 'simple-simple-client-wheel' ),
            'type'    => Controls::SELECT2,
            'options' => $options,
            'default' => '',
        ] );
        $order->add_control( 'custom_preview', [
            'label'        => __( 'Edit preview in this widget', 'simple-simple-client-wheel' ),
            'type'         => Controls::SWITCHER,
            'return_value' => 'yes',
        ] );
        $custom = [ 'custom_preview' => 'yes' ];
        $preview_fields = [
            'preview_name'         => __( 'Client name', 'simple-simple-client-wheel' ),
            'preview_industry'     => __( 'Industry', 'simple-simple-client-wheel' ),
            'preview_subtitle'     => __( 'One-line description', 'simple-simple-client-wheel' ),
            'preview_summary'      => __( 'Short summary', 'simple-simple-client-wheel' ),
            'preview_result'       => __( 'Optional result', 'simple-simple-client-wheel' ),
            'preview_result_label' => __( 'What the result measures', 'simple-simple-client-wheel' ),
        ];
        foreach ( $preview_fields as $key => $label ) {
            $order->add_control( $key, [
                'label'       => $label,
                'type'        => 'preview_summary' === $key ? Controls::TEXTAREA : Controls::TEXT,
                'label_block' => true,
                'condition'   => $custom,
            ] );
        }
        $order->add_control( 'preview_services', [
            'label'       => __( 'Services', 'simple-simple-client-wheel' ),
            'type'        => Controls::SELECT2,
            'options'     => services(),
            'multiple'    => true,
            'label_block' => true,
            'condition'   => $custom,
        ] );
        $order->add_control( 'preview_image', [
            'label'     => __( 'Preview image', 'simple-simple-client-wheel' ),
            'type'      => Controls::MEDIA,
            'default'   => [ 'id' => '', 'url' => '' ],
            'condition' => $custom,
        ] );
        $order->add_control( 'preview_fit', [
            'label'     => __( 'Image fit', 'simple-simple-client-wheel' ),
            'type'      => Controls::SELECT,
            'options'   => [ '' => __( 'Case study default', 'simple-simple-client-wheel' ), 'cover' => __( 'Fill frame', 'simple-simple-client-wheel' ), 'contain' => __( 'Show entire image', 'simple-simple-client-wheel' ) ],
            'default'   => '',
            'condition' => $custom,
        ] );
        foreach ( [ 'x' => __( 'Horizontal image focus (%)', 'simple-simple-client-wheel' ), 'y' => __( 'Vertical image focus (%)', 'simple-simple-client-wheel' ) ] as $axis => $label ) {
            $order->add_control( 'preview_crop_' . $axis, [
                'label'     => $label,
                'type'      => Controls::NUMBER,
                'min'       => 0,
                'max'       => 100,
                'condition' => $custom,
            ] );
        }
        $this->add_control( 'client_order', [
            'label'       => __( 'Client order', 'simple-simple-client-wheel' ),
            'description' => __( 'Drag these clients into order. In All mode, other published case studies follow them.', 'simple-simple-client-wheel' ),
            'type'        => Controls::REPEATER,
            'fields'      => $order->get_controls(),
            'title_field' => '<# var sscwNames = ' . wp_json_encode( (object) $options, JSON_HEX_TAG | JSON_HEX_AMP ) .
                '; var sscwName = typeof preview_name !== "undefined" && preview_name; #>{{{ _.escape(sscwName || sscwNames[case_id] || ' .
                wp_json_encode( __( 'Choose a case study', 'simple-simple-client-wheel' ) ) . ') }}}',
        ] );
        $this->add_control( 'exclude', [
            'label'     => __( 'Hide case studies', 'simple-simple-client-wheel' ),
            'type'      => Controls::SELECT2,
            'options'   => $options,
            'multiple'  => true,
            'condition' => [ 'source' => 'all' ],
        ] );
        $this->add_control( 'start_case', [
            'label'       => __( 'Opening client', 'simple-simple-client-wheel' ),
            'type'        => Controls::SELECT2,
            'options'     => $options,
            'label_block' => true,
            'description' => __( 'Leave empty to start with the first case study.', 'simple-simple-client-wheel' ),
        ] );
        $this->add_control( 'filters', [
            'label'        => __( 'Service filters', 'simple-simple-client-wheel' ),
            'type'         => Controls::SWITCHER,
            'return_value' => 'yes',
            'default'      => 'yes',
        ] );
        $this->add_control( 'results', [
            'label'        => __( 'Show results on desktop', 'simple-simple-client-wheel' ),
            'type'         => Controls::SWITCHER,
            'return_value' => 'yes',
            'default'      => 'yes',
        ] );
        $this->end_controls_section();

        $this->start_controls_section( 'wheel_style', [
            'label' => __( 'Wheel and preview', 'simple-simple-client-wheel' ),
            'tab'   => Controls::TAB_STYLE,
        ] );
        $colors = [
            'ink'      => __( 'Text color', 'simple-simple-client-wheel' ),
            'muted'    => __( 'Secondary text color', 'simple-simple-client-wheel' ),
            'accent'   => __( 'Accent color', 'simple-simple-client-wheel' ),
            'line'     => __( 'Divider color', 'simple-simple-client-wheel' ),
            'surface'  => __( 'Selected item background', 'simple-simple-client-wheel' ),
        ];
        foreach ( $colors as $key => $label ) {
            $this->add_control( 'color_' . $key, [
                'label'     => $label,
                'type'      => Controls::COLOR,
                'selectors' => [ '{{WRAPPER}} .sscw' => '--sscw-' . $key . ': {{VALUE}};' ],
            ] );
        }
        $this->add_group_control( Group_Control_Typography::get_type(), [
            'name'     => 'client_heading_typography',
            'label'    => __( 'Client heading typography', 'simple-simple-client-wheel' ),
            'selector' => '{{WRAPPER}} .sscw__name',
        ] );
        $this->add_group_control( Group_Control_Typography::get_type(), [
            'name'     => 'wheel_typography',
            'label'    => __( 'Wheel label typography', 'simple-simple-client-wheel' ),
            'selector' => '{{WRAPPER}} .sscw__choice-name',
        ] );
        $this->add_group_control( Group_Control_Typography::get_type(), [
            'name'     => 'summary_typography',
            'label'    => __( 'Summary typography', 'simple-simple-client-wheel' ),
            'selector' => '{{WRAPPER}} .sscw__summary',
        ] );
        $this->add_responsive_control( 'image_ratio', [
            'label'     => __( 'Image width-to-height ratio', 'simple-simple-client-wheel' ),
            'type'      => Controls::NUMBER,
            'min'       => 1.25,
            'max'       => 3.5,
            'step'      => 0.05,
            'selectors' => [ '{{WRAPPER}} .sscw' => '--sscw-aspect: {{VALUE}};' ],
        ] );
        $this->add_responsive_control( 'layout_gap', [
            'label'      => __( 'Space between wheel and card', 'simple-simple-client-wheel' ),
            'type'       => Controls::SLIDER,
            'size_units' => [ 'px' ],
            'range'      => [ 'px' => [ 'min' => 12, 'max' => 96 ] ],
            'selectors'  => [ '{{WRAPPER}} .sscw' => '--sscw-gap: {{SIZE}}{{UNIT}};' ],
        ] );
        $this->add_control( 'wheel_height', [
            'label'     => __( 'Desktop wheel height', 'simple-simple-client-wheel' ),
            'type'      => Controls::SLIDER,
            'range'     => [ 'px' => [ 'min' => 300, 'max' => 650 ] ],
            'selectors' => [ '{{WRAPPER}} .sscw' => '--sscw-wheel-height: {{SIZE}}{{UNIT}};' ],
        ] );
        $this->add_control( 'mobile_width', [
            'label'     => __( 'Mobile client tile width', 'simple-simple-client-wheel' ),
            'type'      => Controls::SLIDER,
            'range'     => [ 'px' => [ 'min' => 125, 'max' => 270 ] ],
            'selectors' => [ '{{WRAPPER}} .sscw' => '--sscw-mobile-width: {{SIZE}}{{UNIT}};' ],
        ] );
        $this->end_controls_section();
    }

    protected function render() {
        $settings = $this->get_settings_for_display();
        $posts = array_column( published_cases(), null, 'ID' );
        $all = 'selected' !== ( $settings['source'] ?? 'all' );
        $rows = [];
        foreach ( (array) ( $settings['client_order'] ?? [] ) as $row ) {
            $id = absint( $row['case_id'] ?? 0 );
            if ( isset( $posts[ $id ] ) && ! isset( $rows[ $id ] ) ) {
                $rows[ $id ] = $row;
            }
        }
        $order = array_keys( $rows );
        $excluded = $all ? array_map( 'absint', (array) ( $settings['exclude'] ?? [] ) ) : [];
        $ids = array_unique( array_diff( array_merge( $order, $all ? array_keys( $posts ) : [] ), $excluded ) );
        $ids = array_values( array_intersect( $ids, array_keys( $posts ) ) );
        if ( ! $ids ) {
            if ( current_user_can( 'edit_pages' ) ) {
                echo '<p>' . esc_html__( 'Choose published case studies in the Client Wheel settings.', 'simple-simple-client-wheel' ) . '</p>';
            }
            return;
        }

        $items = array_map( static function ( $id ) use ( $posts, $rows ) {
            return case_preview( $posts[ $id ], widget_profile( $rows[ $id ] ?? [] ) );
        }, $ids );
        $start_id = absint( $settings['start_case'] ?? 0 );
        $start = array_search( $start_id, $ids, true );
        $start = false === $start ? 0 : $start;
        $active = $items[ $start ];
        $labels = services();
        $show_results = 'yes' === ( $settings['results'] ?? 'yes' );
        $counts = array_fill_keys( array_keys( $labels ), 0 );
        foreach ( $items as $item ) {
            foreach ( $item['services'] as $service ) {
                if ( isset( $counts[ $service ] ) ) {
                    ++$counts[ $service ];
                }
            }
        }
        $filters = array_filter( $counts );
        $token = wp_unique_id( 'sscw-' );
        $image = $active['image'];
        $position = sprintf( '%d%% %d%%', $active['crop_x'], $active['crop_y'] );
        $show_result = $show_results && $active['result'] && $active['result_label'];
        $result_class = $show_results ? '' : ' sscw--hide-results';
        $data = [ 'items' => $items, 'labels' => $labels, 'start' => $start, 'showResults' => $show_results ];
        ?>
        <section class="sscw<?php echo esc_attr( $result_class ); ?>" data-sscw aria-label="<?php esc_attr_e( 'Client case studies', 'simple-simple-client-wheel' ); ?>">
            <?php if ( 'yes' === ( $settings['filters'] ?? 'yes' ) && $filters ) : ?>
                <div class="sscw__filters" hidden>
                    <div class="sscw__chips" role="group" aria-label="<?php esc_attr_e( 'Filter by service', 'simple-simple-client-wheel' ); ?>">
                        <button type="button" data-filter="all" aria-pressed="true"><?php esc_html_e( 'All', 'simple-simple-client-wheel' ); ?><span><?php echo esc_html( count( $items ) ); ?></span></button>
                        <?php foreach ( $filters as $key => $count ) : ?>
                            <button type="button" data-filter="<?php echo esc_attr( $key ); ?>" aria-pressed="false"><?php echo esc_html( $labels[ $key ] ); ?><span><?php echo esc_html( $count ); ?></span></button>
                        <?php endforeach; ?>
                    </div>
                    <label class="sscw__filter-mobile">
                        <span><?php esc_html_e( 'Filter by service', 'simple-simple-client-wheel' ); ?></span>
                        <select data-filter-select>
                            <option value="all"><?php printf( esc_html__( 'All clients (%d)', 'simple-simple-client-wheel' ), count( $items ) ); ?></option>
                            <?php foreach ( $filters as $key => $count ) : ?>
                                <option value="<?php echo esc_attr( $key ); ?>"><?php printf( '%s (%d)', esc_html( $labels[ $key ] ), $count ); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                </div>
            <?php endif; ?>
            <div class="sscw__layout">
                <article class="sscw__card" aria-labelledby="<?php echo esc_attr( $token ); ?>-name">
                    <a class="sscw__photo" data-photo href="<?php echo esc_url( $active['url'] ); ?>" aria-label="<?php echo esc_attr( $active['name'] . ' case study' ); ?>">
                        <?php if ( $image['src'] ) : ?>
                            <img src="<?php echo esc_url( $image['src'] ); ?>" <?php if ( $image['srcset'] ) : ?>srcset="<?php echo esc_attr( $image['srcset'] ); ?>" sizes="(max-width: 920px) 92vw, 55vw"<?php endif; ?> alt="<?php echo esc_attr( $image['alt'] ); ?>"
                                style="object-position:<?php echo esc_attr( $position ); ?>;object-fit:<?php echo esc_attr( $active['fit'] ); ?>" decoding="async">
                        <?php endif; ?>
                    </a>
                    <div class="sscw__meta">
                        <p data-subtitle class="sscw__subtitle"><?php echo esc_html( $active['subtitle'] ); ?></p>
                        <span data-count class="sscw__count"><?php printf( esc_html__( '%1$d of %2$d', 'simple-simple-client-wheel' ), $start + 1, count( $items ) ); ?></span>
                    </div>
                    <h2 data-name id="<?php echo esc_attr( $token ); ?>-name" class="sscw__name"><?php echo esc_html( $active['name'] ); ?></h2>
                    <div class="sscw__details">
                        <div class="sscw__detail-grid">
                            <p data-summary class="sscw__summary"><?php echo esc_html( $active['summary'] ); ?></p>
                            <div data-result class="sscw__result" <?php echo $show_result ? '' : 'hidden'; ?>>
                                <strong data-result-value><?php echo esc_html( $active['result'] ); ?></strong>
                                <span data-result-label><?php echo esc_html( $active['result_label'] ); ?></span>
                            </div>
                        </div>
                        <p data-tags class="sscw__tags"><?php echo esc_html( implode( ' / ', array_intersect_key( $labels, array_flip( $active['services'] ) ) ) ); ?></p>
                    </div>
                    <div class="sscw__action">
                        <a data-link class="sscw__case-link" href="<?php echo esc_url( $active['url'] ); ?>"><?php esc_html_e( 'Read the case study', 'simple-simple-client-wheel' ); ?></a>
                    </div>
                </article>
                <div class="sscw__picker">
                    <div class="sscw__wheel" data-wheel>
                        <ul class="sscw__list" data-client-list>
                            <?php foreach ( $items as $item ) : ?>
                                <li class="sscw__option" data-case="<?php echo esc_attr( $item['id'] ); ?>">
                                    <a class="sscw__choice" href="<?php echo esc_url( $item['url'] ); ?>">
                                        <span class="sscw__choice-name"><?php echo esc_html( $item['name'] ); ?></span>
                                        <?php if ( $item['industry'] ) : ?><span class="sscw__industry"><?php echo esc_html( $item['industry'] ); ?></span><?php endif; ?>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <div class="sscw__picker-controls" hidden>
                        <span class="sscw__hint"><?php esc_html_e( 'Scroll, drag, or use the arrow keys', 'simple-simple-client-wheel' ); ?></span>
                        <div class="sscw__arrows">
                            <button type="button" data-previous aria-label="<?php esc_attr_e( 'Previous client', 'simple-simple-client-wheel' ); ?>">&#8592;</button>
                            <button type="button" data-next aria-label="<?php esc_attr_e( 'Next client', 'simple-simple-client-wheel' ); ?>">&#8594;</button>
                        </div>
                    </div>
                </div>
            </div>
            <span class="sscw__sr" data-status role="status" aria-live="polite"></span>
            <script type="application/json" data-nowprocket data-sscw-content><?php echo wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?></script>
        </section>
        <?php
    }
}
