<?php
/**
 * Plugin Name: Atelier North Core
 * Description: Projects, editable project parameters, comparison views and a privacy-preserving demonstration form.
 * Version: 1.10.1
 * Author: Ilya Gulevskii
 * License: GPL-2.0-or-later
 */
defined('ABSPATH') || exit;
require_once __DIR__ . '/plans.php';
require_once __DIR__ . '/process.php';
require_once __DIR__ . '/folio.php';
require_once __DIR__ . '/model.php';

function an_register() {
    register_post_type('an_project', [
        'labels' => ['name'=>'Projects','singular_name'=>'Project','add_new_item'=>'Add project','edit_item'=>'Edit project'],
        'public'=>true,'show_in_rest'=>true,'has_archive'=>'projects','rewrite'=>['slug'=>'projects'],
        'menu_icon'=>'dashicons-building','supports'=>['title','editor','thumbnail','excerpt','revisions','custom-fields','page-attributes'],
        'template'=>[['core/paragraph', ['placeholder'=>'Explain the brief, light, layout and material choices.']], ['core/gallery',[]]],
    ]);
    register_taxonomy('an_type','an_project', ['labels'=>['name'=>'Project types','singular_name'=>'Project type'],'public'=>true,'show_in_rest'=>true,'hierarchical'=>true,'rewrite'=>['slug'=>'project-type']]);
    foreach (['_an_location','_an_year','_an_area','_an_materials','_an_plan_kind'] as $key) {
        register_post_meta('an_project',$key,['type'=>'string','single'=>true,'show_in_rest'=>true,'sanitize_callback'=>'sanitize_text_field','auth_callback'=>function($allowed,$key,$id){return current_user_can('edit_post',$id);}]);
    }
    register_post_meta('an_project','_an_plan_id',['type'=>'integer','single'=>true,'show_in_rest'=>true,'sanitize_callback'=>'absint','auth_callback'=>function($allowed,$key,$id){return current_user_can('edit_post',$id);}]);
    register_post_meta('an_project','_an_featured',['type'=>'boolean','single'=>true,'show_in_rest'=>true,'sanitize_callback'=>'rest_sanitize_boolean','auth_callback'=>function($allowed,$key,$id){return current_user_can('edit_post',$id);}]);
    $blocks = [
        'hero' => [
            'heading' => ['type' => 'string', 'default' => 'Houses, rooms and'],
            'emphasis' => ['type' => 'string', 'default' => 'small public buildings.'],
            'linkLabel' => ['type' => 'string', 'default' => 'View project'],
        ],
        'projects' => ['limit' => ['type' => 'integer', 'default' => 6]],
        'process-drawing' => [],
        'project-details' => [],
        'next-project' => [],
        'journal' => [],
        'contact' => [],
        'disclosure' => [],
        'footer-contact' => [],
    ];
    foreach ($blocks as $name => $attributes) {
        register_block_type('atelier/'.$name, [
            'api_version' => 3,
            'editor_script' => 'an-editor',
            'attributes' => $attributes,
            'uses_context' => ['postId'],
            'render_callback' => function ($attrs, $content, $block) use ($name) {
                return an_render($name, $attrs, $block->context['postId'] ?? get_the_ID());
            },
        ]);
    }
}
add_action('init','an_register');
add_action('init',function(){wp_register_script('an-editor',plugins_url('assets/editor.js',__FILE__),['wp-blocks','wp-element','wp-components','wp-plugins','wp-edit-post','wp-data','wp-block-editor','wp-server-side-render'],filemtime(__DIR__.'/assets/editor.js'),true);}, 5);
add_action('enqueue_block_editor_assets',function(){wp_enqueue_script('an-editor');});
add_action('wp_enqueue_scripts',function(){
    wp_enqueue_script('an-interactions',plugins_url('assets/site.js',__FILE__),[],filemtime(__DIR__.'/assets/site.js'),true);
    if (is_front_page() || (is_singular('an_project') && an_project_motion(get_queried_object_id()))) {
        wp_enqueue_script('an-model-scroll', plugins_url('assets/model-scroll.js', __FILE__), [], filemtime(__DIR__ . '/assets/model-scroll.js'), true);
    }
    wp_localize_script('an-interactions','anSite',['endpoint'=>rest_url('atelier/v1/contact')]);
});

function an_url($path='') { return esc_url(home_url('/'.ltrim($path,'/'))); }
function an_meta($id,$key) { return esc_html(get_post_meta($id,'_an_'.$key,true)); }
function an_type_name($id) { $t=get_the_terms($id,'an_type');return $t&&!is_wp_error($t)?esc_html($t[0]->name):'Project'; }
function an_image($id,$size='large',$attrs=[]) {return get_the_post_thumbnail($id,$size,array_merge(['loading'=>'lazy','decoding'=>'async'],$attrs));}

function an_cover_image($id, $priority = true) {
    $image = an_image($id, 'full', [
        'loading' => 'eager', 'fetchpriority' => $priority ? 'high' : 'auto', 'alt' => '',
        'sizes' => '(max-width: 860px) max(100vw, 128svh), 100vw',
    ]);
    $attachment = get_post_thumbnail_id($id);
    $asset = (string) get_post_meta($attachment, '_an_seed_asset', true);
    if (!preg_match('/^[a-z0-9-]+\.jpg$/D', $asset) || wp_basename(get_attached_file($attachment) ?: '') !== $asset) {
        return $image;
    }
    $base = 'assets/images/cover/' . substr($asset, 0, -4);
    if (!is_file(__DIR__ . '/' . $base . '-1500.webp')) {
        return $image;
    }
    return '<picture><source type="image/webp" media="(max-width: 860px)" srcset="'
        . esc_url(plugins_url($base . '-1120.webp', __FILE__)) . '"><source type="image/webp" srcset="'
        . esc_url(plugins_url($base . '-1500.webp', __FILE__)) . '">' . $image . '</picture>';
}

function an_project_query($limit=6,$featured=false) {
    $args=['post_type'=>'an_project','post_status'=>'publish','posts_per_page'=>$limit,'orderby'=>['menu_order'=>'ASC','date'=>'DESC','ID'=>'ASC'],'no_found_rows'=>true];
    if($featured) $args['meta_query']=[['key'=>'_an_featured','value'=>'1']];
    return get_posts($args);
}
function an_card($p,$index=0) {
    $id=$p->ID; $url=get_permalink($id);
    $image = an_image($id, 'large', ['sizes' => '(max-width: 767px) 94vw, 48vw']);
    return '<article class="project-card"><a class="project-card-link" href="'.esc_url($url).'"><div class="project-card-media">'.$image.'</div><div class="card-caption"><span class="project-number">'.esc_html(sprintf('%02d',$index+1)).'</span><div><h2>'.esc_html(get_the_title($id)).'</h2><p>'.an_meta($id,'location').' <span aria-hidden="true">/</span> '.an_type_name($id).'</p></div><span class="card-year">'.an_meta($id,'year').'</span></div></a></article>';
}

function an_render($name, $attrs = [], $post_id = 0) {
    ob_start();
    if($name==='hero') {
        an_render_folio($attrs);
    } elseif ($name === 'process-drawing') {
        an_render_process_drawing();
    } elseif($name==='projects') {
        $limit=isset($attrs['limit'])?absint($attrs['limit']):6;
        $featured = $limit === 3;
        $projects = $featured ? array_slice(an_home_folio(), 1) : an_project_query(-1);
        $selected = isset($_GET['type']) && is_string($_GET['type']) ? sanitize_title(wp_unslash($_GET['type'])) : '';
        $terms=get_terms(['taxonomy'=>'an_type','hide_empty'=>true]);
        $terms = is_wp_error($terms) ? [] : $terms;
        $select_id = wp_unique_id('project-type-');
        ?>
        <div class="project-collection">
        <?php if(!$featured){ ?>
            <form class="project-filter" action="<?php echo an_url('projects/');?>" method="get">
                <label for="<?php echo esc_attr($select_id); ?>">Filter by type</label>
                <select name="type" id="<?php echo esc_attr($select_id); ?>">
                    <option value="">All projects</option>
                    <?php foreach ($terms as $term) { ?>
                        <option value="<?php echo esc_attr($term->slug); ?>" <?php selected($selected, $term->slug); ?>><?php echo esc_html($term->name); ?></option>
                    <?php } ?>
                </select>
                <button type="submit">Apply filter</button>
            </form>
            <p class="filter-status" role="status" aria-live="polite"></p>
        <?php } ?>
        <div class="project-grid <?php echo $featured?'selected-grid':'';?>">
        <?php $shown=0;foreach($projects as $i=>$p){$slugs=wp_get_post_terms($p->ID,'an_type',['fields'=>'slugs']);$visible=$featured||!$selected||(!is_wp_error($slugs)&&in_array($selected,$slugs,true));if($visible)$shown++;echo '<div class="project-entry" data-type="'.esc_attr(is_wp_error($slugs)?'':implode(' ',$slugs)).'" '.(!$visible?'hidden':'').'>'.an_card($p,$i).'</div>';}?>
        </div><p class="filter-empty" <?php echo $shown?'hidden':'';?>>No projects in this category yet. Choose another type.</p>
        </div>
        <?php
    } elseif($name==='project-details') {
        $id = $post_id;
        if (get_post_type($id) !== 'an_project') {
            return ob_get_clean();
        }
        $plan_id = absint(get_post_meta($id, '_an_plan_id', true));
        $plan = wp_get_attachment_image($plan_id, 'large', false, ['alt' => 'Schematic plan of ' . get_the_title($id)]);
        $kind = get_post_meta($id, '_an_plan_kind', true);
        $motion = has_post_thumbnail($id) && ($plan || $kind) ? an_project_motion($id) : null;
        $photo = an_image($id, 'full', $motion ? [] : ['loading' => 'eager', 'fetchpriority' => 'high']);
        $caption = wp_get_attachment_caption(get_post_thumbnail_id($id));
        ?>
        <header class="project-header"><p class="eyebrow"><?php echo an_type_name($id);?> <span aria-hidden="true">/</span> <?php echo an_meta($id,'location'); ?></p><h1><?php echo esc_html(get_the_title($id));?></h1><dl class="project-facts"><div><dt>Floor area</dt><dd><?php echo an_meta($id,'area');?> m²</dd></div><div><dt>Study year</dt><dd><?php echo an_meta($id,'year');?></dd></div><div><dt>Materials</dt><dd><?php echo an_meta($id,'materials');?></dd></div></dl></header>
        <?php if ($photo || $plan || $kind) { ?>
            <section class="space-study<?php echo $motion ? ' has-project-motion' : ''; ?>" aria-label="Visual study">
                <?php if ($motion) { ?>
                <?php $end_id = wp_unique_id($motion['folder'] . '-details-'); ?>
                <div class="project-motion-reel" data-sequence="<?php echo esc_attr($motion['folder']); ?>">
                    <div class="project-motion-stage">
                <?php } ?>
                <?php if ($photo && ($plan || $kind)) { ?>
                    <div class="view-controls" hidden>
                        <div role="group" aria-label="Project views">
                            <?php if ($motion) { ?>
                                <button type="button" data-view="motion" aria-pressed="true"><?php echo esc_html($motion['button']); ?></button>
                            <?php } ?>
                            <button type="button" data-view="photo" aria-pressed="<?php echo $motion ? 'false' : 'true'; ?>">Image</button>
                            <button type="button" data-view="plan" aria-pressed="false">Plan</button>
                            <button type="button" data-view="both" aria-pressed="false">Compare</button>
                            <button type="button" data-view="wipe" aria-pressed="false">Reveal</button>
                        </div>
                    </div>
                <?php } ?>
                <?php if ($motion) an_render_project_motion($motion, $end_id); ?>
                <div class="study-panes">
                    <?php if ($photo) { ?><figure class="study-photo"><div class="study-photo-frame"><?php echo $photo; ?></div><?php if ($caption) { ?><figcaption><?php echo esc_html($caption); ?></figcaption><?php } ?></figure><?php } ?>
                    <?php if($plan||$kind){?><figure class="study-plan"><div class="study-plan-frame"><?php echo $plan ?: an_plan_svg($kind, get_the_title($id)); ?></div><figcaption>Concept plan. Not to scale.</figcaption></figure><?php }?>
                <?php if ($photo && ($plan || $kind)) { ?>
                <label class="wipe-control" hidden>
                    <span class="screen-reader-text">Reveal floor plan</span>
                    <input type="range" min="0" max="100" value="50" aria-label="Reveal floor plan" aria-valuetext="50% plan">
                    <span class="wipe-seam" aria-hidden="true"><span>↔</span></span>
                </label>
                <?php } ?>
                </div>
                <p class="wipe-help" hidden>Slide to compare the floor plan and photograph.</p>
                <?php if ($motion) { ?>
                    </div>
                    <div class="project-motion-runway" aria-hidden="true"></div>
                </div>
                <?php } ?>
            </section>
            <?php if ($motion) { ?>
                <span id="<?php echo esc_attr($end_id); ?>" class="model-end" tabindex="-1"></span>
            <?php } ?>
        <?php } ?>
        <?php
    } elseif ($name === 'next-project') {
        $projects = an_project_query(-1);
        $position = array_search($post_id, array_column($projects, 'ID'), true);
        $next = $position !== false ? ($projects[$position + 1] ?? null) : null;
        ?>
        <nav class="project-next" aria-label="Project navigation">
            <?php if ($next) { ?>
                <p class="eyebrow">Next project</p>
                <a class="next-project-link" href="<?php echo esc_url(get_permalink($next)); ?>"><?php echo esc_html(get_the_title($next)); ?> <span aria-hidden="true">↗</span></a>
            <?php } ?>
            <p><a href="<?php echo esc_url(get_post_type_archive_link('an_project')); ?>">All projects</a></p>
        </nav>
        <?php
    } elseif($name==='journal') {
        echo '<div class="journal-grid">';foreach(get_posts(['post_type'=>'post','post_status'=>'publish','numberposts'=>-1]) as $p){echo '<article><a href="'.esc_url(get_permalink($p)).'">'.an_image($p->ID).'<p class="eyebrow">'.esc_html(get_the_date('M Y',$p)).'</p><h2>'.esc_html($p->post_title).'</h2><p>'.esc_html(get_the_excerpt($p)).'</p></a></article>';}echo '</div>';
    } elseif($name==='contact') { ?>
        <div class="contact-layout"><div><h2>Try a sample brief</h2><p>Use made-up details. The form checks your brief and discards it. It sends no email.</p></div>
        <form class="an-contact" action="<?php echo esc_url(admin_url('admin-post.php'));?>" method="post">
            <input type="hidden" name="action" value="an_demo_contact"><?php wp_nonce_field('an_demo_contact','an_nonce');?>
            <div class="form-row"><label>Name<input name="name" autocomplete="name" required minlength="2" maxlength="100" aria-describedby="name-error"><span class="field-error" id="name-error"></span></label><label>Email<input name="email" type="email" autocomplete="email" required maxlength="200" aria-describedby="email-error"><span class="field-error" id="email-error"></span></label></div>
            <div class="form-row"><label>Project type<select name="type" required aria-describedby="type-error"><option value="">Choose a type</option><option>Private house</option><option>Interior</option><option>Public space</option></select><span class="field-error" id="type-error"></span></label><label>Approximate area (m²)<input name="area" type="number" min="1" max="100000" step="1" required aria-describedby="area-error"><span class="field-error" id="area-error"></span></label></div>
            <label>What do you need the space to do?<textarea name="message" rows="5" required minlength="20" maxlength="5000" aria-describedby="message-error"></textarea><span class="field-error" id="message-error"></span></label>
            <button type="submit" class="submit-button">Check brief</button><p class="form-status" role="status" aria-live="polite"></p>
        </form></div>
    <?php } elseif($name==='disclosure') {echo '<p class="demo-notice"><a href="'.an_url('studio/').'#about-this-portfolio">About this portfolio</a></p>';
    } elseif($name==='footer-contact') {$email=get_option('an_contact_email','');$url=get_option('an_contact_url','');if($email)echo '<p>Portfolio enquiries: <a href="mailto:'.esc_attr($email).'">'.esc_html($email).'</a></p>';if($url)echo '<a href="'.esc_url($url).'">Visit the developer’s portfolio</a>';
    }
    return ob_get_clean();
}

function an_validate_form($data) {
    $errors = [];
    $name = is_string($data['name'] ?? null) ? trim($data['name']) : '';
    $email = is_string($data['email'] ?? null) ? trim($data['email']) : '';
    $message = is_string($data['message'] ?? null) ? trim($data['message']) : '';
    $area = $data['area'] ?? '';
    $name_length = mb_strlen($name, 'UTF-8');
    $message_length = mb_strlen($message, 'UTF-8');
    if($name_length<2||$name_length>100)$errors['name']='Enter a name between 2 and 100 characters.';
    if(!is_email($email)||strlen($email)>200)$errors['email']='Enter a valid email address.';
    if(!in_array($data['type']??'',['Private house','Interior','Public space'],true))$errors['type']='Choose a project type.';
    if(!is_numeric($area)||$area<1||$area>100000||floor((float)$area)!=(float)$area)$errors['area']='Enter a whole area between 1 and 100,000 m².';
    if($message_length<20||$message_length>5000)$errors['message']='Describe the task in 20 to 5,000 characters.';
    return $errors;
}
add_action('rest_api_init',function(){register_rest_route('atelier/v1','/contact',['methods'=>'POST','permission_callback'=>'__return_true','callback'=>function($request){$errors=an_validate_form($request->get_params());return new WP_REST_Response($errors?['errors'=>$errors]:['message'=>'The brief passed the check. We discarded it without sending an email.'],$errors?422:200);}]);});
function an_contact_fallback(){
    if(!isset($_POST['an_nonce'])||!is_string($_POST['an_nonce'])||!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['an_nonce'])),'an_demo_contact'))wp_die('The form has expired. Return to Contact and try again.', 'Form expired',['response'=>403,'back_link'=>true]);
    $errors=an_validate_form(wp_unslash($_POST));$content=$errors?implode(' ',array_values($errors)):'The brief passed the check. We discarded it without sending an email.';
    wp_die(esc_html($content).'<p><a href="'.an_url('contact/').'">Return to the form</a></p>','Atelier North form test',['response'=>$errors?422:200]);
}
add_action('admin_post_an_demo_contact','an_contact_fallback');add_action('admin_post_nopriv_an_demo_contact','an_contact_fallback');

add_action('admin_menu',function(){add_options_page('Atelier North','Atelier North','manage_options','atelier-north','an_settings');});
add_action('admin_init',function(){register_setting('an_settings','an_contact_email',['sanitize_callback'=>'sanitize_email']);register_setting('an_settings','an_contact_url',['sanitize_callback'=>'esc_url_raw']);});
function an_settings(){if(!current_user_can('manage_options'))return;?>
    <div class="wrap"><h1>Atelier North</h1><p>Fictional studio portfolio. The contact form always runs in demonstration mode: no message storage or email.</p><form action="options.php" method="post"><?php settings_fields('an_settings');?><table class="form-table"><tr><th><label for="an-contact-email">Developer contact email</label></th><td><input id="an-contact-email" name="an_contact_email" type="email" value="<?php echo esc_attr(get_option('an_contact_email'));?>" class="regular-text"><p>Optional. Publicly displayed in the footer as the developer’s contact.</p></td></tr><tr><th><label for="an-contact-url">Developer portfolio URL</label></th><td><input id="an-contact-url" name="an_contact_url" type="url" value="<?php echo esc_attr(get_option('an_contact_url'));?>" class="regular-text"></td></tr></table><?php submit_button();?></form><h2>Demo content</h2><p>Install the theme first, then import the six projects, three articles and editable pages. Existing content is not overwritten.</p><form action="<?php echo esc_url(admin_url('admin-post.php'));?>" method="post"><input type="hidden" name="action" value="an_seed"><?php wp_nonce_field('an_seed');submit_button('Install demonstration content','secondary');?></form></div>
<?php }
add_action('admin_post_an_seed',function(){if(!current_user_can('manage_options'))wp_die('Not allowed',403);check_admin_referer('an_seed');require_once __DIR__.'/seed.php';an_seed();wp_safe_redirect(admin_url('options-general.php?page=atelier-north&imported=1'));exit;});
register_activation_hook(__FILE__,function(){an_register();flush_rewrite_rules();});
register_deactivation_hook(__FILE__,function(){flush_rewrite_rules();});
