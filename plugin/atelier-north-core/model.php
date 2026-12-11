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
            <a class="model-skip-link" href="#<?php echo esc_attr($end_id); ?>" hidden>Skip to selected work</a>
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
        </div>
    </section>
    <span id="<?php echo esc_attr($end_id); ?>" class="model-end" tabindex="-1"></span>
    <?php
}

function an_project_motion($id) {
    $projects = [
        'dune-house' => [
            'folder' => 'dune',
            'button' => 'Assembly',
            'label' => 'Dune House assembly',
            'frames' => 156,
            'stills' => [
                ['plan.webp', 'Ground-floor plan of Dune House.'],
                ['complete.webp', 'Dune House in pale brick with a dark tiled roof, seen from the dunes.'],
            ],
        ],
        'window-room' => [
            'folder' => 'window-room',
            'button' => 'Film',
            'label' => 'Window Room from the garden view to the interior',
            'frames' => 144,
            'format' => 'avif',
            'path' => 'frames-v2',
            'width' => 960,
            'mobile_width' => 640,
            'sheet_rows' => 2,
            'stills' => [
                ['forest-960.webp', 'A forked tree and a moss-covered boulder seen through the oak window.', 'forest-640.webp'],
                ['interior-960.webp', 'The Window Room with a long oak bench, a stone table and a linen sofa.', 'interior-640.webp'],
            ],
        ],
    ];
    return $id && get_post_type($id) === 'an_project' ? ($projects[get_post_field('post_name', $id)] ?? null) : null;
}

function an_render_project_motion($motion, $end_id) {
    $assets = plugin_dir_url(__FILE__) . 'assets/' . $motion['folder'] . '/';
    $width = $motion['width'] ?? 704;
    $height = $width * 9 / 16;
    $mobile_width = $motion['mobile_width'] ?? 480;
    ?>
    <section class="project-motion-sequence" aria-label="<?php echo esc_attr($motion['label']); ?>">
        <a class="model-skip-link" href="#<?php echo esc_attr($end_id); ?>" hidden>Skip to project details</a>
        <figure>
            <div class="model-media">
                <?php foreach ($motion['stills'] as $index => $still) {
                    [$file, $alt] = $still;
                    ?>
                    <img width="<?php echo esc_attr($width); ?>" height="<?php echo esc_attr($height); ?>"
                        class="model-still <?php echo $index === 0 ? 'model-still-site' : 'model-still-model'; ?>"
                        decoding="async" fetchpriority="<?php echo $index === 0 ? 'high' : 'low'; ?>"
                        src="<?php echo esc_url($assets . $file); ?>" alt="<?php echo esc_attr($alt); ?>"
                        <?php if (isset($still[2])) { ?>
                            srcset="<?php echo esc_attr($assets . $still[2] . ' ' . $mobile_width . 'w, ' . $assets . $file . ' ' . $width . 'w'); ?>"
                            sizes="(max-width: 760px) 91vw, min(94svh, 920px)"
                        <?php } ?>>
                <?php } ?>
                <canvas class="model-canvas" width="<?php echo esc_attr($width); ?>" height="<?php echo esc_attr($height); ?>" aria-hidden="true"
                    data-mobile-width="<?php echo esc_attr($mobile_width); ?>" data-sheet-rows="<?php echo esc_attr($motion['sheet_rows'] ?? 3); ?>"
                    data-count="<?php echo esc_attr($motion['frames']); ?>" data-format="<?php echo esc_attr($motion['format'] ?? 'webp'); ?>"
                    data-frames="<?php echo esc_url($assets . ($motion['path'] ?? 'frames-v1') . '/'); ?>"></canvas>
            </div>
        </figure>
    </section>
    <?php
}
