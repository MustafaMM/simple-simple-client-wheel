<?php

namespace SimpleSimple\ClientWheel;

defined( 'ABSPATH' ) || exit;

function services() {
    return [
        'strategy'        => __( 'Strategy', 'simple-simple-client-wheel' ),
        'branding'        => __( 'Branding', 'simple-simple-client-wheel' ),
        'advertising'     => __( 'Advertising', 'simple-simple-client-wheel' ),
        'analytics'       => __( 'Analytics', 'simple-simple-client-wheel' ),
        'web-development' => __( 'Web Development', 'simple-simple-client-wheel' ),
    ];
}

function profile( $post_id ) {
    $stored = get_post_meta( $post_id, PROFILE_KEY, true );
    return wp_parse_args( is_array( $stored ) ? $stored : [], [
        'name' => '', 'industry' => '', 'subtitle' => '', 'summary' => '',
        'result' => '', 'result_label' => '', 'services' => [],
        'image_id' => 0, 'image_url' => '', 'crop_x' => 50, 'crop_y' => 50, 'fit' => 'cover',
    ] );
}

function published_cases() {
    return get_posts( [
        'post_type'              => POST_TYPE,
        'post_status'            => 'publish',
        'posts_per_page'         => -1,
        'orderby'                => [ 'menu_order' => 'ASC', 'title' => 'ASC' ],
        'update_post_term_cache' => false,
    ] );
}

function case_image( $case, $item ) {
    $id = absint( $item['image_id'] );
    if ( ! $id && ! $item['image_url'] ) {
        $id = get_post_thumbnail_id( $case );
    }
    $image = $id ? wp_get_attachment_image_src( $id, 'large' ) : false;

    if ( $image ) {
        return [
            'src'    => $image[0],
            'srcset' => wp_get_attachment_image_srcset( $id, 'large' ) ?: '',
            'alt'    => (string) get_post_meta( $id, '_wp_attachment_image_alt', true ),
        ];
    }

    return [ 'src' => $item['image_url'], 'srcset' => '', 'alt' => '' ];
}

function case_preview( $case ) {
    $item = profile( $case->ID );
    $item['id'] = $case->ID;
    $item['name'] = $item['name'] ?: get_the_title( $case );
    $item['summary'] = $item['summary'] ?: wp_strip_all_tags( $case->post_excerpt );
    $item['url'] = get_permalink( $case );
    $item['image'] = case_image( $case, $item );
    unset( $item['image_id'], $item['image_url'] );
    return $item;
}
