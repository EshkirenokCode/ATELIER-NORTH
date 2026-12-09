<?php
defined('ABSPATH') || exit;
add_action('after_setup_theme',function(){add_theme_support('editor-styles');add_editor_style(['assets/style.css','assets/edition.css','assets/motion.css']);add_theme_support('post-thumbnails');add_image_size('an-card',1000,850,false);});
add_action('wp_enqueue_scripts', function () {
    foreach (['style', 'edition', 'motion'] as $name) {
        $file = 'assets/' . $name . '.css';
        $handle = 'atelier-north-' . $name;
        $dependencies = match ($name) {
            'motion' => ['atelier-north-edition'],
            'edition' => ['atelier-north-style'],
            default => [],
        };
        wp_enqueue_style($handle, get_theme_file_uri($file), $dependencies, filemtime(get_theme_file_path($file)));
    }
});
add_filter('body_class',function($classes){$classes[]='atelier-north';return $classes;});
add_filter('render_block',function($html){return preg_replace_callback('~href="(/(?!/)[^"]*)"~',function($m){return 'href="'.esc_url(home_url($m[1])).'"';},$html);});

add_action('wp_head', function () {
    printf('<noscript><link rel="stylesheet" href="%s"></noscript>' . "\n", esc_url(get_theme_file_uri('assets/noscript.css')));
});

add_filter('render_block_core/group', function ($html, $block) {
    if (($block['attrs']['tagName'] ?? '') !== 'main') {
        return $html;
    }
    $tags = new WP_HTML_Tag_Processor($html);
    if ($tags->next_tag('MAIN')) {
        $tags->set_attribute('tabindex', '-1');
    }
    return $tags->get_updated_html();
}, 10, 2);
