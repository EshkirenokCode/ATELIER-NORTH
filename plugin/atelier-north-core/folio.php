<?php
defined('ABSPATH') || exit;

function an_home_folio() {
    static $projects;
    if (isset($projects)) return $projects;
    $projects = an_project_query(4, true);
    if (count($projects) < 4) {
        $by_id = [];
        foreach (array_merge($projects, an_project_query(4)) as $project) {
            $by_id[$project->ID] = $project;
        }
        $projects = array_slice(array_values($by_id), 0, 4);
    }
    return $projects;
}

function an_print_preview($id) {
    $attachment = get_post_thumbnail_id($id);
    $asset = (string) get_post_meta($attachment, '_an_seed_asset', true);
    if (preg_match('/^[a-z0-9-]+\.jpg$/D', $asset) && wp_basename(get_attached_file($attachment) ?: '') === $asset) {
        $path = 'assets/images/cover/' . substr($asset, 0, -4) . '-320.webp';
        if (is_file(__DIR__ . '/' . $path)) return plugins_url($path, __FILE__);
    }
    return wp_get_attachment_image_url($attachment, 'medium') ?: '';
}

function an_render_folio($attrs) {
    $projects = an_home_folio();
    if (!$projects) return;
    if ($projects[0]->post_name === 'courtyard-house' && (is_front_page() || wp_is_serving_rest_request())) {
        an_render_model_hero($attrs, $projects[0]);
        return;
    }
    $heading_id = wp_unique_id('folio-heading-');
    $previews = [];
    foreach ($projects as $project) $previews[$project->ID] = an_print_preview($project->ID);
    ?>
    <section class="an-hero folio" aria-labelledby="<?php echo esc_attr($heading_id); ?>">
        <div class="folio-stage">
            <div class="folio-intro">
                <p class="folio-kicker">Architecture portfolio</p>
                <h1 id="<?php echo esc_attr($heading_id); ?>"><span class="folio-line"><?php echo esc_html($attrs['heading']); ?></span>
                    <span class="folio-line"><?php echo esc_html($attrs['emphasis']); ?></span></h1>
            </div>
            <div class="print-deck">
                <?php foreach ($projects as $i => $project) {
                    $id = $project->ID;
                    $number = sprintf('%02d', $i + 1);
                    ?>
                    <a class="folio-print<?php echo $i === 0 ? ' hero-image' : ''; ?>" data-slot="<?php echo (int) $i; ?>"
                        href="<?php echo esc_url(get_permalink($id)); ?>" <?php if ($i !== 0) echo 'inert aria-hidden="true" tabindex="-1"'; ?>>
                        <div class="print-window">
                            <?php if ($i === 0) {
                                echo an_cover_image($id);
                                $plan_id = absint(get_post_meta($id, '_an_plan_id', true));
                                $kind = get_post_meta($id, '_an_plan_kind', true);
                                if (!$plan_id && $kind) { ?>
                                    <div class="opening-proof" aria-hidden="true"><?php echo an_plan_svg($kind); ?></div>
                                <?php }
                            } else {
                                if ($previews[$id]) { ?><img src="<?php echo esc_url($previews[$id]); ?>" alt="" width="320" height="214" decoding="async"><?php }
                                ?><template><?php echo an_cover_image($id, false); ?></template><?php
                            } ?>
                        </div>
                        <div class="print-legend">
                            <span class="print-title"><?php echo esc_html(get_the_title($project)); ?></span>
                            <span class="print-location"><?php echo an_meta($id, 'location'); ?></span>
                            <span class="print-id" aria-hidden="true">AN / <?php echo esc_html($number); ?></span>
                            <span class="print-link" aria-hidden="true">↗</span>
                            <span class="screen-reader-text"><?php echo esc_html($attrs['linkLabel']); ?></span>
                        </div>
                    </a>
                <?php } ?>
            </div>
        </div>
        <?php if (count($projects) > 1) { ?>
        <div class="folio-transport" hidden>
            <div class="folio-count" aria-hidden="true"><span>Plate</span> <b>01</b> / <?php echo esc_html(sprintf('%02d', count($projects))); ?></div>
            <div class="film-frames" role="group" aria-label="Choose a project">
                <?php foreach ($projects as $i => $project) { ?>
                <button type="button" class="film-frame" data-index="<?php echo (int) $i; ?>"
                    aria-label="<?php echo esc_attr('Show ' . get_the_title($project)); ?>" aria-pressed="<?php echo $i === 0 ? 'true' : 'false'; ?>">
                    <?php if ($previews[$project->ID]) { ?><img src="<?php echo esc_url($previews[$project->ID]); ?>" alt="" width="66" height="42" decoding="async"><?php } ?>
                    <span><?php echo esc_html(get_the_title($project)); ?></span>
                </button>
                <?php } ?>
            </div>
            <div class="print-arrows">
                <button type="button" data-step="-1" aria-label="Previous plate">←</button>
                <button type="button" data-step="1" aria-label="Next plate">→</button>
            </div>
            <span class="screen-reader-text folio-status" role="status"></span>
        </div>
        <?php } ?>
    </section>
    <?php
}
