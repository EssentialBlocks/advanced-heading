<?php

/**
 * Load google fonts.
 */

// Exit if accessed directly.
if (!defined('ABSPATH')) {
    exit;
}

class Advanced_Heading_Helper
{

    private static $instance;

    /**
     * Registers the plugin.
     */
    public static function register()
    {
        if (null === self::$instance) {
            self::$instance = new self;
        }
        return self::$instance;
    }

    /**
     * The Constructor.
     */
    public function __construct()
    {
        add_action('admin_enqueue_scripts', array($this, 'enqueues'));
    }

    /**
     * Load fonts.
     *
     * @access public
     */
    public function enqueues()
    {
        global $pagenow;

        /**
         * Only for admin add/edit pages/posts
         */
        $query_string = isset($_SERVER['QUERY_STRING']) ? sanitize_text_field(wp_unslash($_SERVER['QUERY_STRING'])) : '';

        if ($pagenow == 'post-new.php' || $pagenow == 'post.php' || $pagenow == 'site-editor.php' || ($pagenow == 'themes.php' && !empty($query_string) && str_contains($query_string, 'gutenberg-edit-site'))) {

            // `include` (not `include_once`) so the returned array is available even if
            // the file has already been included elsewhere in the request.
            $controls_dependencies = include ADVANCEDHEADING_BLOCK_ADMIN_PATH . '/dist/modules.asset.php';
            if (!is_array($controls_dependencies)) {
                $controls_dependencies = array();
            }
            $controls_dependencies['dependencies'] = isset($controls_dependencies['dependencies']) && is_array($controls_dependencies['dependencies']) ? $controls_dependencies['dependencies'] : array();
            $controls_dependencies['version'] = isset($controls_dependencies['version']) ? $controls_dependencies['version'] : ADVANCEDHEADING_BLOCK_VERSION;

            wp_register_script(
                "advancedheading-block-controls-util",
                ADVANCEDHEADING_BLOCK_ADMIN_URL . 'dist/modules.js',
                array_merge($controls_dependencies['dependencies'],['lodash']),
                $controls_dependencies['version'],
                true
            );

            /**
             * `AdvancedHeadingLocalize`, not `EssentialBlocksLocalize`.
             *
             * This used to merge into a shared `window.EssentialBlocksLocalize` with the
             * existing keys winning, so the controls bundle read whatever another plugin
             * had printed (and nothing of its own when that object lacked a key, e.g.
             * `responsiveBreakpoints` -> `max-width: undefinedpx`). The build now maps the
             * bundle's free `EssentialBlocksLocalize` / `eb_conditional_localize`
             * references onto these names (config/localize.js), so dist/modules.js reads
             * only this object and never touches anyone else's.
             */
            wp_localize_script('advancedheading-block-controls-util', 'AdvancedHeadingLocalize', array(
                'eb_wp_version' => (float) get_bloginfo('version'),
                // Lossless version for new code: (float) '6.10' is 6.1.
                'eb_wp_version_string' => get_bloginfo('version'),
                // supportPanel builds image paths off this; an own-plugin URL beats `undefined`.
                'eb_plugins_url' => ADVANCEDHEADING_BLOCK_ADMIN_URL,
                'rest_rootURL' => get_rest_url(),
                // helpers/apiFetch.js fetches this. No admin_nonce: this plugin answers no
                // Essential Blocks AJAX action, so such a call should fail closed.
                'ajax_url' => admin_url('admin-ajax.php'),
                'fontAwesome' => 'true',
                // typography-control-v2 hides the Google font list only on the string "false".
                'googleFont' => 'true',
                'is_pro_active' => 'false',
                // StyleComponent builds `@media (max-width: {n}px)` from this.
                'responsiveBreakpoints' => self::get_responsive_breakpoints(),
                // ebConditionalRegisterBlockType() destructures `all_blocks`, supportPanel
                // indexes `all_blocks_default`; both must be objects, never undefined.
                'all_blocks' => (object) array(),
                'all_blocks_default' => (object) array(),
            ));

            wp_localize_script('advancedheading-block-controls-util', 'AdvancedHeadingConditionalLocalize', array(
                'editor_type' => ($pagenow == 'post-new.php' || $pagenow == 'post.php') ? 'edit-post' : 'edit-site'
            ));

            wp_register_style(
				'essential-blocks-iconpicker-css',
				ADVANCEDHEADING_BLOCK_ADMIN_URL . 'dist/style-modules.css',
				[],
				ADVANCEDHEADING_BLOCK_VERSION,
				'all'
			);

            wp_enqueue_style(
                'advanced-heading-controls-css',
                ADVANCEDHEADING_BLOCK_ADMIN_URL . '/dist/modules.css',
                array('essential-blocks-iconpicker-css'),
                $controls_dependencies['version'],
                'all'
            );
        }
    }
    /**
     * Breakpoints the editor preview builds its media queries from.
     *
     * Defaults are 1024 / 767, the values the style handler writes into the
     * generated frontend stylesheet; a site that customised them in Essential
     * Blocks' settings gets those instead, so editor and frontend agree.
     *
     * @return array{tablet:int,mobile:int}
     */
    public static function get_responsive_breakpoints()
    {
        $defaults = array('tablet' => 1024, 'mobile' => 767);

        $settings = get_option('eb_settings', array());
        if (!is_array($settings) || empty($settings['responsiveBreakpoints'])) {
            return $defaults;
        }

        $breakpoints = $settings['responsiveBreakpoints'];
        if (is_string($breakpoints)) {
            $breakpoints = json_decode(html_entity_decode(stripslashes($breakpoints)), true);
        }
        if (!is_array($breakpoints)) {
            return $defaults;
        }

        foreach (array('tablet', 'mobile') as $device) {
            if (isset($breakpoints[$device]) && is_numeric($breakpoints[$device]) && (int) $breakpoints[$device] > 0) {
                $defaults[$device] = (int) $breakpoints[$device];
            }
        }

        return $defaults;
    }

    public static function get_block_register_path($blockname, $blockPath)
    {
        if (version_compare(get_bloginfo('version'), '5.6', '<=')) {
            return $blockname;
        } else {
            return $blockPath;
        }
    }
}
Advanced_Heading_Helper::register();
