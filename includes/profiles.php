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

function local_image_url( $value ) {
    $url = is_string( $value ) ? esc_url_raw( $value, [ 'http', 'https' ] ) : '';
    $uploads = trailingslashit( set_url_scheme( wp_get_upload_dir()['baseurl'] ) );
    return $url && 0 === strpos( set_url_scheme( $url ), $uploads ) ? $url : '';
}

function widget_profile( array $row ) {
    if ( 'yes' !== ( $row['custom_preview'] ?? '' ) ) {
        return [];
    }
    $item = [];
    foreach ( [ 'name', 'industry', 'subtitle', 'result', 'result_label' ] as $key ) {
        $value = $row[ 'preview_' . $key ] ?? '';
        if ( is_string( $value ) && '' !== trim( $value ) ) {
            $item[ $key ] = sanitize_text_field( $value );
        }
    }
    if ( ! empty( $row['preview_summary'] ) && is_string( $row['preview_summary'] ) ) {
        $item['summary'] = sanitize_textarea_field( $row['preview_summary'] );
    }
    if ( ! empty( $row['preview_services'] ) && is_array( $row['preview_services'] ) ) {
        $item['services'] = array_values( array_intersect( array_keys( services() ), $row['preview_services'] ) );
    }
    $media = is_array( $row['preview_image'] ?? null ) ? $row['preview_image'] : [];
    $image_id = isset( $media['id'] ) && is_numeric( $media['id'] ) ? absint( $media['id'] ) : 0;
    $image_url = local_image_url( $media['url'] ?? '' );
    if ( ( $image_id && wp_attachment_is_image( $image_id ) ) || $image_url ) {
        $item['image_id'] = $image_id;
        $item['image_url'] = $image_url;
    }
    foreach ( [ 'crop_x', 'crop_y' ] as $key ) {
        $value = $row[ 'preview_' . $key ] ?? null;
        if ( is_numeric( $value ) ) {
            $item[ $key ] = max( 0, min( 100, (int) $value ) );
        }
    }
    if ( in_array( $row['preview_fit'] ?? '', [ 'cover', 'contain' ], true ) ) {
        $item['fit'] = $row['preview_fit'];
    }
    return $item;
}

function case_preview( $case, array $override = [] ) {
    $item = array_replace( profile( $case->ID ), $override );
    $item['id'] = $case->ID;
    $item['name'] = $item['name'] ?: get_the_title( $case );
    $item['summary'] = $item['summary'] ?: wp_strip_all_tags( $case->post_excerpt );
    $item['url'] = get_permalink( $case );
    $item['image'] = case_image( $case, $item );
    unset( $item['image_id'], $item['image_url'] );
    return $item;
}
