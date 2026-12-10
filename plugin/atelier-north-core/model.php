<?php
defined('ABSPATH') || exit;

function an_render_model_hero($attrs, $project) {
    $heading_id = wp_unique_id('model-title-');
    $end_id = wp_unique_id('model-end-');
    $assets = plugin_dir_url(__FILE__) . 'assets/model/';
    $sizes = '(max-width: 760px) calc(100vw - 40px), (max-width: 1530px) 53vw, 780px';
    $frames = [
        'site' => 'A scale model of the site with a birch tree and no building.',
        'model' => 'The completed Courtyard House model around the same birch tree.',
    ];
    ?>
    <section class="model-intro" aria-labelledby="<?php echo esc_attr($heading_id); ?>">
        <div class="model-stage">
            <div class="model-layout">
                <div class="model-copy">
                    <p class="eyebrow">Architecture portfolio</p>
                    <h1 id="<?php echo esc_attr($heading_id); ?>"><span><?php echo esc_html($attrs['heading']); ?></span>
                        <span><?php echo esc_html($attrs['emphasis']); ?></span></h1>
                    <a class="model-project-link" href="<?php echo esc_url(get_permalink($project)); ?>">
                        <?php echo esc_html($attrs['linkLabel']); ?> <span aria-hidden="true">↗</span>
                    </a>
                </div>
                <figure class="model-figure">
                    <div class="model-media">
                        <?php foreach ($frames as $name => $description) { ?>
                            <img class="model-still model-still-<?php echo esc_attr($name); ?>"
                                width="1280" height="720" alt="<?php echo esc_attr($description); ?>"
                                src="<?php echo esc_url($assets . $name . '-1280.webp'); ?>"
                                srcset="<?php echo esc_attr($assets . $name . '-640.webp 640w, ' . $assets . $name . '-1280.webp 1280w'); ?>"
                                sizes="<?php echo esc_attr($sizes); ?>" decoding="async"
                                fetchpriority="<?php echo $name === 'site' ? 'high' : 'low'; ?>">
                        <?php } ?>
                        <canvas class="model-canvas" width="704" height="396" aria-hidden="true"
                            data-frames="<?php echo esc_url($assets . 'frames-v1/'); ?>"></canvas>
                    </div>
                    <figcaption class="model-caption">
                        <span><?php echo esc_html(get_the_title($project)); ?></span>
                        <span><?php echo an_meta($project->ID, 'location'); ?></span>
                    </figcaption>
                </figure>
            </div>
            <div class="model-footer" hidden>
                <span aria-hidden="true">↓ &nbsp; Scroll to assemble</span>
                <a href="#<?php echo esc_attr($end_id); ?>">Skip to selected work <span aria-hidden="true">↘</span></a>
            </div>
        </div>
    </section>
    <span id="<?php echo esc_attr($end_id); ?>" class="model-end" tabindex="-1"></span>
    <?php
}

function an_is_dune_house($id) {
    return $id && get_post_type($id) === 'an_project' && get_post_field('post_name', $id) === 'dune-house';
}

function an_render_dune_assembly() {
    $assets = plugin_dir_url(__FILE__) . 'assets/dune/';
    $end_id = wp_unique_id('dune-details-');
    ?>
    <section class="dune-sequence" aria-label="Dune House assembly">
        <div class="dune-stage">
            <figure class="dune-figure">
                <div class="model-media">
                    <img width="704" height="396" class="model-still model-still-site" decoding="async" fetchpriority="high"
                        src="<?php echo esc_url($assets . 'plan.webp'); ?>" alt="Ground-floor plan of Dune House.">
                    <img width="704" height="396" class="model-still model-still-model" decoding="async" fetchpriority="low"
                        src="<?php echo esc_url($assets . 'complete.webp'); ?>" alt="Dune House in pale brick with a dark tiled roof, seen from the dunes.">
                    <canvas class="model-canvas" width="704" height="396" aria-hidden="true" data-count="156"
                        data-frames="<?php echo esc_url($assets . 'frames-v1/'); ?>"></canvas>
                </div>
                <figcaption class="model-footer" hidden>
                    <span>↓ &nbsp; Scroll to build</span>
                    <a href="#<?php echo esc_attr($end_id); ?>">Skip animation <span aria-hidden="true">↘</span></a>
                </figcaption>
            </figure>
        </div>
    </section>
    <span id="<?php echo esc_attr($end_id); ?>" class="model-end" tabindex="-1"></span>
    <?php
}
