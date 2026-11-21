<?php

namespace SimpleSimple\ClientWheel;

defined( 'ABSPATH' ) || exit;

add_action( 'add_meta_boxes_' . POST_TYPE, static function () {
    add_meta_box( 'sscw-profile', __( 'Client Wheel profile', 'simple-simple-client-wheel' ), __NAMESPACE__ . '\render_profile_editor', POST_TYPE );
} );

add_action( 'admin_enqueue_scripts', static function ( $hook ) {
    $screen = get_current_screen();
    if ( ! $screen || POST_TYPE !== $screen->post_type || ! in_array( $hook, [ 'post.php', 'post-new.php' ], true ) ) {
        return;
    }
    wp_enqueue_media();
    wp_enqueue_script( ASSET_HANDLE . '-admin', plugins_url( 'assets/admin.js', PLUGIN_FILE ), [ 'media-editor' ], VERSION, true );
} );

function render_profile_editor( $post ) {
    $item = profile( $post->ID );
    $image = case_image( $post, $item );
    wp_nonce_field( 'sscw_save_' . $post->ID, 'sscw_nonce' );
    $fields = [
        'name'         => __( 'Client name', 'simple-simple-client-wheel' ),
        'industry'     => __( 'Industry', 'simple-simple-client-wheel' ),
        'subtitle'     => __( 'One-line description', 'simple-simple-client-wheel' ),
        'result'       => __( 'Optional result', 'simple-simple-client-wheel' ),
        'result_label' => __( 'What the result measures', 'simple-simple-client-wheel' ),
    ];
    ?>
    <div class="sscw-profile" data-sscw-profile>
        <p><?php esc_html_e( 'These fields control how this case study appears in the Client Wheel.', 'simple-simple-client-wheel' ); ?></p>
        <?php foreach ( $fields as $key => $label ) : ?>
            <p>
                <label for="sscw-<?php echo esc_attr( $key ); ?>"><strong><?php echo esc_html( $label ); ?></strong></label><br>
                <input class="widefat" id="sscw-<?php echo esc_attr( $key ); ?>" name="sscw[<?php echo esc_attr( $key ); ?>]" type="text" value="<?php echo esc_attr( $item[ $key ] ); ?>">
            </p>
        <?php endforeach; ?>
        <p>
            <label for="sscw-summary"><strong><?php esc_html_e( 'Short summary', 'simple-simple-client-wheel' ); ?></strong></label><br>
            <textarea class="widefat" id="sscw-summary" name="sscw[summary]" rows="3"><?php echo esc_textarea( $item['summary'] ); ?></textarea>
        </p>
        <fieldset>
            <legend><strong><?php esc_html_e( 'Services', 'simple-simple-client-wheel' ); ?></strong></legend>
            <?php foreach ( services() as $key => $label ) : ?>
                <label style="margin-right:12px">
                    <input type="checkbox" name="sscw[services][]" value="<?php echo esc_attr( $key ); ?>" <?php checked( in_array( $key, $item['services'], true ) ); ?>>
                    <?php echo esc_html( $label ); ?>
                </label>
            <?php endforeach; ?>
        </fieldset>
        <p><strong><?php esc_html_e( 'Preview image', 'simple-simple-client-wheel' ); ?></strong></p>
        <img data-sscw-thumb src="<?php echo esc_url( $image['src'] ); ?>" alt="" style="max-width:240px;height:auto;display:block" <?php echo $image['src'] ? '' : 'hidden'; ?>>
        <input data-sscw-image-id name="sscw[image_id]" type="hidden" value="<?php echo esc_attr( $item['image_id'] ); ?>">
        <input data-sscw-image-url name="sscw[image_url]" type="hidden" value="<?php echo esc_attr( $item['image_url'] ); ?>">
        <p>
            <button class="button" type="button" data-sscw-pick><?php esc_html_e( 'Choose image', 'simple-simple-client-wheel' ); ?></button>
            <button class="button" type="button" data-sscw-clear><?php esc_html_e( 'Use featured image', 'simple-simple-client-wheel' ); ?></button>
        </p>
        <p>
            <label><?php esc_html_e( 'Fit', 'simple-simple-client-wheel' ); ?>
                <select name="sscw[fit]">
                    <option value="cover" <?php selected( $item['fit'], 'cover' ); ?>><?php esc_html_e( 'Fill frame', 'simple-simple-client-wheel' ); ?></option>
                    <option value="contain" <?php selected( $item['fit'], 'contain' ); ?>><?php esc_html_e( 'Show entire image', 'simple-simple-client-wheel' ); ?></option>
                </select>
            </label>
            <label><?php esc_html_e( 'Horizontal focus (%)', 'simple-simple-client-wheel' ); ?>
                <input type="number" class="small-text" name="sscw[crop_x]" min="0" max="100" value="<?php echo esc_attr( $item['crop_x'] ); ?>">
            </label>
            <label><?php esc_html_e( 'Vertical focus (%)', 'simple-simple-client-wheel' ); ?>
                <input type="number" class="small-text" name="sscw[crop_y]" min="0" max="100" value="<?php echo esc_attr( $item['crop_y'] ); ?>">
            </label>
        </p>
    </div>
    <?php
}

function sanitize_profile( array $raw ) {
    $output = [];
    foreach ( [ 'name', 'industry', 'subtitle', 'result', 'result_label' ] as $key ) {
        $output[ $key ] = isset( $raw[ $key ] ) && is_string( $raw[ $key ] ) ? sanitize_text_field( $raw[ $key ] ) : '';
    }
    $output['summary'] = isset( $raw['summary'] ) && is_string( $raw['summary'] ) ? sanitize_textarea_field( $raw['summary'] ) : '';
    $tags = isset( $raw['services'] ) && is_array( $raw['services'] ) ? array_filter( $raw['services'], 'is_string' ) : [];
    $output['services'] = array_values( array_intersect( array_keys( services() ), $tags ) );
    $output['fit'] = ( $raw['fit'] ?? '' ) === 'contain' ? 'contain' : 'cover';
    foreach ( [ 'crop_x', 'crop_y' ] as $key ) {
        $output[ $key ] = isset( $raw[ $key ] ) && is_numeric( $raw[ $key ] ) ? max( 0, min( 100, (int) $raw[ $key ] ) ) : 50;
    }
    $output['image_id'] = isset( $raw['image_id'] ) && is_numeric( $raw['image_id'] ) ? absint( $raw['image_id'] ) : 0;
    $output['image_url'] = '';
    $url = isset( $raw['image_url'] ) && is_string( $raw['image_url'] ) ? esc_url_raw( $raw['image_url'], [ 'http', 'https' ] ) : '';
    if ( $url && 0 === strpos( set_url_scheme( $url ), trailingslashit( set_url_scheme( wp_get_upload_dir()['baseurl'] ) ) ) ) {
        $output['image_url'] = $url;
        $output['image_id'] = $output['image_id'] ?: attachment_url_to_postid( $url );
    }
    if ( $output['image_id'] && ! wp_attachment_is_image( $output['image_id'] ) ) {
        $output['image_id'] = 0;
    }
    return $output;
}

add_action( 'save_post_' . POST_TYPE, static function ( $post_id ) {
    if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
        return;
    }
    if ( empty( $_POST['sscw'] ) || ! is_array( $_POST['sscw'] ) || empty( $_POST['sscw_nonce'] ) || ! is_string( $_POST['sscw_nonce'] ) ) {
        return;
    }
    if ( wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sscw_nonce'] ) ), 'sscw_save_' . $post_id ) ) {
        update_post_meta( $post_id, PROFILE_KEY, wp_slash( sanitize_profile( wp_unslash( $_POST['sscw'] ) ) ) );
    }
} );

add_action( 'admin_menu', static function () {
    add_submenu_page(
        'edit.php?post_type=' . POST_TYPE,
        __( 'Import Client Wheel profiles', 'simple-simple-client-wheel' ),
        __( 'Import Client Wheel profiles', 'simple-simple-client-wheel' ),
        'manage_options',
        'sscw-import',
        __NAMESPACE__ . '\render_import'
    );
} );

function render_import() {
    ?>
    <div class="wrap">
        <h1><?php esc_html_e( 'Import Client Wheel profiles', 'simple-simple-client-wheel' ); ?></h1>
        <?php if ( isset( $_GET['sscw_imported'] ) ) : ?>
            <div class="notice notice-success"><p>
                <?php printf( esc_html__( 'Saved %d client profiles.', 'simple-simple-client-wheel' ), absint( $_GET['sscw_imported'] ) ); ?>
            </p></div>
        <?php endif; ?>
        <p><?php esc_html_e( 'Paste an array of profile records identified by case study slug. The import updates the Client Wheel fields for those cases.', 'simple-simple-client-wheel' ); ?></p>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
            <input type="hidden" name="action" value="sscw_import">
            <?php wp_nonce_field( 'sscw_import' ); ?>
            <label for="sscw_json"><?php esc_html_e( 'Profile JSON', 'simple-simple-client-wheel' ); ?></label>
            <textarea id="sscw_json" name="sscw_json" rows="10" class="large-text code" required></textarea>
            <?php submit_button( __( 'Import profiles', 'simple-simple-client-wheel' ) ); ?>
        </form>
    </div>
    <?php
}

add_action( 'admin_post_sscw_import', static function () {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'You do not have permission to import profiles.', 'simple-simple-client-wheel' ), '', [ 'response' => 403 ] );
    }
    check_admin_referer( 'sscw_import' );
    $json = isset( $_POST['sscw_json'] ) && is_string( $_POST['sscw_json'] ) ? wp_unslash( $_POST['sscw_json'] ) : '';
    $rows = strlen( $json ) < 250000 ? json_decode( $json, true, 12 ) : null;
    if ( ! is_array( $rows ) || ! $rows || count( $rows ) > 200 ) {
        wp_die( esc_html__( 'Provide a valid JSON array with up to 200 profiles.', 'simple-simple-client-wheel' ), '', [ 'response' => 400 ] );
    }

    $by_slug = array_column( published_cases(), 'ID', 'post_name' );
    $profiles = [];
    foreach ( $rows as $row ) {
        $slug = is_array( $row ) && isset( $row['slug'] ) && is_string( $row['slug'] ) ? sanitize_title( $row['slug'] ) : '';
        $id = $by_slug[ $slug ] ?? 0;
        if ( ! $id || isset( $profiles[ $id ] ) || ! current_user_can( 'edit_post', $id ) ) {
            wp_die( sprintf( esc_html__( 'Unknown, duplicate, or unavailable case study: %s', 'simple-simple-client-wheel' ), esc_html( $slug ) ), '', [ 'response' => 400 ] );
        }
        $profiles[ $id ] = sanitize_profile( $row );
    }
    foreach ( $profiles as $id => $item ) {
        update_post_meta( $id, PROFILE_KEY, wp_slash( $item ) );
    }
    $redirect = add_query_arg(
        [ 'post_type' => POST_TYPE, 'page' => 'sscw-import', 'sscw_imported' => count( $profiles ) ],
        admin_url( 'edit.php' )
    );
    wp_safe_redirect( $redirect );
    exit;
} );
