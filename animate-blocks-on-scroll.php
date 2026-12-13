<?php
/**
 * Plugin Name: Animate Blocks On Scroll
 * Description: Adds a custom panel to the block inspector for adding scroll animations.
 * Version: 1.1.0
 * Author: Ross Morsali
 * License: GPL v2 or later
 */

if (!defined('ABSPATH')) {
    exit;
}

// Register our assets
function abos_register_block_editor_assets() {
    $asset_file = include(plugin_dir_path(__FILE__) . 'build/index.asset.php');
    
    wp_register_script(
        'animate-blocks-on-scroll',
        plugins_url('build/index.js', __FILE__),
        array_merge($asset_file['dependencies'], ['wp-blocks', 'wp-dom-ready', 'wp-edit-post']),
        $asset_file['version']
    );

    wp_enqueue_script('animate-blocks-on-scroll');
}
add_action('enqueue_block_editor_assets', 'abos_register_block_editor_assets');

define( 'ABOS_VERSION', '1.1.0' );

/**
 * sal.js's options, passed to sal() on the front end (see https://github.com/mciastek/sal#options).
 *
 * sal.js's own threshold, 0.5, only animates an element once half of it is in view, so a row of blocks just
 * inside the window stays blank until it's scrolled further. 0.01 animates anything at least 1% on screen,
 * on load or as it scrolls in (not 0: sal animates when intersectionRatio >= threshold, which 0 always is).
 * With reduced motion, sal is switched off whatever these say, and sal.css shows everything.
 *
 * @since 1.1.0
 * @return array
 */
function abos_get_sal_options() {
    /**
     * Filters sal.js's options, such as threshold, rootMargin or once.
     *
     * @since 1.1.0
     * @param array $options Options for sal(), as JSON-encodable values.
     */
    return (array) apply_filters( 'abos_sal_options', array( 'threshold' => 0.01 ) );
}

/**
 * The inline script that starts sal.js. `disabled` is passed as true or false: sal.js counts any function
 * as true (`disabled || typeof disabled === "function" && disabled()`).
 *
 * @since 1.1.0
 * @return string
 */
function abos_get_sal_init_script() {
    return '( function () { var options = ' . wp_json_encode( abos_get_sal_options() ) . '; '
        . 'if ( window.matchMedia && window.matchMedia( "(prefers-reduced-motion: reduce)" ).matches ) { options.disabled = true; } '
        . 'sal( options ); } )();';
}

// Register SAL.js and SAL.css on the frontend; abos_filter_block_output() loads them where a block uses them.
function abos_register_frontend_assets() {
    if ( is_admin() ) {
        return;
    }
    wp_register_script( 'sal', plugins_url( 'sal.js', __FILE__ ), array(), ABOS_VERSION, true );
    wp_register_style( 'sal', plugins_url( 'sal.css', __FILE__ ), array(), ABOS_VERSION );
    wp_add_inline_script( 'sal', abos_get_sal_init_script(), 'after' );
}
add_action( 'init', 'abos_register_frontend_assets' );

/**
 * Load SAL.js and SAL.css on a page with a block that has data attributes. A block theme renders the page
 * before wp_head, so both load in the head; a block rendered later (a classic theme's content) loads them
 * in the footer.
 *
 * @since 1.1.0
 */
function abos_enqueue_frontend_assets() {
    if ( is_admin() || ! wp_script_is( 'sal', 'registered' ) ) {
        return;
    }
    wp_enqueue_script( 'sal' );
    wp_enqueue_style( 'sal' );
}

// Filter block output to add data attributes
function abos_filter_block_output($block_content, $block) {
    if (empty($block['attrs']['dataAttributes'])) {
        return $block_content;
    }

    abos_enqueue_frontend_assets();

    // Use HTML_Tag_Processor to safely modify HTML
    $processor = new WP_HTML_Tag_Processor($block_content);
    
    // Find the first HTML element
    if ($processor->next_tag()) {
        // Add each data attribute
        foreach ($block['attrs']['dataAttributes'] as $attr) {
            if (!empty($attr['name']) && isset($attr['value'])) {
                $processor->set_attribute(
                    'data-' . sanitize_key($attr['name']), 
                    sanitize_text_field($attr['value'])
                );
            }
        }
    }

    return $processor->get_updated_html();
}
add_filter('render_block', 'abos_filter_block_output', 10, 2);

// Register block attributes
function abos_register_block_attributes() {
    register_meta('post', 'dataAttributes', [
        'show_in_rest' => array(
            'schema' => array(
                'type'  => 'array',
                'items' => array(
                    'type' => 'string',
                )
            )
        ),
        'single' => true,
        'type' => 'array',
        'default' => [],
    ]);
}
add_action('init', 'abos_register_block_attributes'); 