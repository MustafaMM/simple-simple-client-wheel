<?php
/**
 * Plugin Name: Simple Simple Client Wheel
 * Description: An editable case study wheel for Elementor with desktop and mobile layouts.
 * Version: 1.0.11
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: Simple Simple Advertising
 * Text Domain: simple-simple-client-wheel
 */

namespace SimpleSimple\ClientWheel;

defined( 'ABSPATH' ) || exit;

const VERSION = '1.0.11';
const PLUGIN_FILE = __FILE__;
const POST_TYPE = 'case-studies';
const PROFILE_KEY = '_sscw_client_profile';
const ASSET_HANDLE = 'simple-simple-client-wheel';

require __DIR__ . '/includes/profiles.php';

add_action( 'wp_enqueue_scripts', static function () {
    wp_register_style( ASSET_HANDLE, plugins_url( 'assets/wheel.css', __FILE__ ), [], VERSION );
    wp_register_script( ASSET_HANDLE, plugins_url( 'assets/wheel.js', __FILE__ ), [], VERSION, true );
} );

add_filter( 'wp_script_attributes', static function ( $attributes ) {
    if ( ( $attributes['id'] ?? '' ) === ASSET_HANDLE . '-js' ) {
        $attributes['data-nowprocket'] = true;
    }
    return $attributes;
} );

add_action( 'elementor/widgets/register', static function ( $manager ) {
    require_once __DIR__ . '/includes/class-wheel-widget.php';
    $manager->register( new Wheel_Widget() );
} );

if ( is_admin() ) {
    require __DIR__ . '/includes/admin.php';
}
