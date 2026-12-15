<?php

/**
 * Plugin Name:     Advanced Heading
 * Description:     Create Advanced Heading with Title, Subtitle and Separator Controls
 * Version:         1.2.4
 * Author:          WPDeveloper
 * Author URI:      https://wpdeveloper.net
 * License:         GPL-3.0-or-later
 * License URI:     https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain:     advanced-heading
 * Requires at least: 6.0
 * Tested up to:    7.1
 * Requires PHP:    7.4
 *
 * @package         advanced-heading
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Registers all block assets so that they can be enqueued through the block editor
 * in the corresponding context.
 *
 * @see https://developer.wordpress.org/block-editor/tutorials/block-tutorial/applying-styles-with-stylesheets/
 */

require_once __DIR__ . '/includes/font-loader.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/dynamic-title.php';

// The style handler is a git submodule; guard against an uninitialised checkout.
// Without it no per-block CSS is generated, so the frontend renders unstyled.
// Surface that in wp-admin instead of failing silently.
$advanced_heading_style_handler = __DIR__ . '/lib/style-handler/style-handler.php';
if ( file_exists( $advanced_heading_style_handler ) ) {
    require_once $advanced_heading_style_handler;
} else {
    add_action( 'admin_notices', function () {
        if ( ! current_user_can( 'activate_plugins' ) ) {
            return;
        }
        printf(
            '<div class="notice notice-error"><p><strong>%1$s</strong> %2$s <code>git submodule update --init --recursive</code></p></div>',
            esc_html__( 'Advanced Heading:', 'advanced-heading' ),
            esc_html__( 'the lib/style-handler submodule is missing, so block styles cannot be generated on the frontend. Run:', 'advanced-heading' )
        );
    } );
}
unset( $advanced_heading_style_handler );

function create_block_advanced_heading_block_init() {
    if ( ! defined( 'ADVANCEDHEADING_BLOCK_VERSION' ) ) {
        define( 'ADVANCEDHEADING_BLOCK_VERSION', "1.2.4" );
    }
    if ( ! defined( 'ADVANCEDHEADING_BLOCK_ADMIN_URL' ) ) {
        define( 'ADVANCEDHEADING_BLOCK_ADMIN_URL', plugin_dir_url( __FILE__ ) );
    }
    if ( ! defined( 'ADVANCEDHEADING_BLOCK_ADMIN_PATH' ) ) {
        define( 'ADVANCEDHEADING_BLOCK_ADMIN_PATH', dirname( __FILE__ ) );
    }

    $script_asset_path = ADVANCEDHEADING_BLOCK_ADMIN_PATH . "/dist/index.asset.php";
    if ( ! file_exists( $script_asset_path ) ) {
        // An uncaught Error on `init` white-screens the whole site, so
        // report the missing build in wp-admin and stop registering instead.
        add_action( 'admin_notices', function () {
            // Only people who can fix it (rebuild or reinstall) see it.
            if ( ! current_user_can( 'activate_plugins' ) ) {
                return;
            }
            echo '<div class="notice notice-error"><p>' . esc_html__(
                'Advanced Heading: the build files are missing. Run `npm run build` or reinstall the plugin.',
                'advanced-heading'
            ) . '</p></div>';
        } );
        return;
    }
    $index_js     = ADVANCEDHEADING_BLOCK_ADMIN_URL . 'dist/index.js';
    $script_asset = require $script_asset_path;
    if ( ! is_array( $script_asset ) ) {
        $script_asset = [];
    }
    $script_asset['dependencies'] = isset( $script_asset['dependencies'] ) && is_array( $script_asset['dependencies'] ) ? $script_asset['dependencies'] : [];
    $script_asset['version']      = isset( $script_asset['version'] ) ? $script_asset['version'] : ADVANCEDHEADING_BLOCK_VERSION;

    $all_dependencies = array_merge( $script_asset['dependencies'], [
        'wp-blocks',
        'wp-i18n',
        'wp-element',
        'wp-block-editor',
        'advancedheading-block-controls-util',
        'essential-blocks-eb-animation'
    ] );

    wp_register_script(
        'create-block-advancedheading-block-editor-script',
        $index_js,
        $all_dependencies,
        $script_asset['version'],
        true
    );

    $load_animation_js = ADVANCEDHEADING_BLOCK_ADMIN_URL . 'lib/resources/js/eb-animation-load.js';
    wp_register_script(
        'essential-blocks-eb-animation',
        $load_animation_js,
        [],
        ADVANCEDHEADING_BLOCK_VERSION,
        true
    );

    /**
     * Font Awesome 5 under this plugin's own handle.
     *
     * It was registered as `fontawesome-frontend-css`, a handle shared with the other
     * Essential Blocks standalone plugins, where `WP_Dependencies::add()` keeps whichever
     * registration came first. This block's icon picker offers FA5 names, so it needs FA5
     * whoever won the shared handle -- and when this plugin won it, siblings that need
     * Font Awesome 6 (Social Share's default `fa-x-twitter`) lost every FA6-only glyph.
     */
    $fontawesome_css = ADVANCEDHEADING_BLOCK_ADMIN_URL . 'lib/resources/css/font-awesome5.css';
    wp_register_style(
        'advanced-heading-fontawesome',
        $fontawesome_css,
        [],
        ADVANCEDHEADING_BLOCK_VERSION
    );

    wp_register_style(
        'fontpicker-default-theme',
        ADVANCEDHEADING_BLOCK_ADMIN_URL . 'lib/resources/css/fonticonpicker.base-theme.react.css',
        [],
        ADVANCEDHEADING_BLOCK_VERSION,
        'all'
    );

    wp_register_style(
        'fontpicker-material-theme',
        ADVANCEDHEADING_BLOCK_ADMIN_URL . 'lib/resources/css/fonticonpicker.material-theme.react.css',
        [],
        ADVANCEDHEADING_BLOCK_VERSION,
        'all'
    );

    $animate_css = ADVANCEDHEADING_BLOCK_ADMIN_URL . 'lib/resources/css/animate.min.css';
    wp_register_style(
        'essential-blocks-animation',
        $animate_css,
        [],
        ADVANCEDHEADING_BLOCK_VERSION
    );

    $style_css = ADVANCEDHEADING_BLOCK_ADMIN_URL . 'dist/style.css';
    //Editor Style
    wp_register_style(
        'create-block-advancedheading-block-editor-style',
        $style_css,
        [
            'advanced-heading-fontawesome',
            'fontpicker-default-theme',
            'fontpicker-material-theme',
            'essential-blocks-animation'
        ],
        ADVANCEDHEADING_BLOCK_VERSION
    );

    //Frontend Style
    wp_register_style(
        'create-block-advancedheading-block-frontend-style',
        $style_css,
        [
            'advanced-heading-fontawesome',
            'essential-blocks-animation'
        ],
        ADVANCEDHEADING_BLOCK_VERSION
    );

    // Must match the name in block.json (and the name registered from src/index.js).
    // Checking a different name here would skip PHP registration while JS still
    // registers the block, leaving the frontend without its stylesheet.
    if ( ! WP_Block_Type_Registry::get_instance()->is_registered( 'advanced-heading/advanced-heading' ) ) {
        register_block_type(
            Advanced_Heading_Helper::get_block_register_path( "advanced-heading/advanced-heading", ADVANCEDHEADING_BLOCK_ADMIN_PATH ),
            [
                'editor_script'   => 'create-block-advancedheading-block-editor-script',
                'editor_style'    => 'create-block-advancedheading-block-editor-style',
                'render_callback' => function ( $attributes, $content, $block = null ) {
                    if ( ! is_admin() ) {
                        wp_enqueue_style( 'create-block-advancedheading-block-frontend-style' );
                        // The separator icon can be a Dashicon, and core does not load
                        // dashicons on the frontend for logged-out visitors.
                        wp_enqueue_style( 'dashicons' );
                        wp_enqueue_script( 'essential-blocks-eb-animation' );
                    }

                    // "Dynamic Title" headings (latest design only) save no markup.
                    if (
                        is_array( $attributes )
                        && isset( $attributes['source'], $attributes['designVersion'] )
                        && 'dynamic-title' === $attributes['source']
                        && (int) $attributes['designVersion'] >= 2
                    ) {
                        return advanced_heading_render_dynamic_title( $attributes, $block );
                    }

                    return $content;
                }
            ]
        );
    }
}
add_action( 'init', 'create_block_advanced_heading_block_init', 99 );

/**
 * Block icons are filled #6C3BFF, which almost disappears on the highlighted row of
 * the "/" inserter, a selected List View row and the drag chip. Recolour them there,
 * as Essential Blocks does. The handle is shared, so the stylesheet prints once when
 * several of these plugins are active.
 */
function advanced_heading_block_icon_selected_style() {
    wp_enqueue_style(
        'eb-block-icon-selected',
        plugins_url( 'assets/css/block-icon-selected.css', __FILE__ ),
        [],
        ADVANCEDHEADING_BLOCK_VERSION
    );
}
add_action( 'enqueue_block_editor_assets', 'advanced_heading_block_icon_selected_style' );

/**
 * Let Essential Blocks' animation assets win on the front end when it is active.
 *
 * Both plugins register these handles and the first registration wins. This
 * plugin's loader doesn't set `window.ebAnimationLoaded`, so Essential Blocks'
 * failsafe would reveal every animated block without playing it. Essential Blocks
 * registers its own at priority 20 and handles the same `.eb___animated` classes.
 */
function advanced_heading_use_essential_blocks_animation() {
    if ( defined( 'ESSENTIAL_BLOCKS_VERSION' ) ) {
        wp_deregister_script( 'essential-blocks-eb-animation' );
        wp_deregister_style( 'essential-blocks-animation' );
    }
}
add_action( 'wp_enqueue_scripts', 'advanced_heading_use_essential_blocks_animation', 19 );
