<?php
defined('ABSPATH') || exit;
function an_p($text,$class=''){return '<!-- wp:paragraph'.($class?' {"className":"'.esc_attr($class).'"}':'').' --><p'.($class?' class="'.esc_attr($class).'"':'').'>'.$text.'</p><!-- /wp:paragraph -->';}
function an_h($text,$level=2){return '<!-- wp:heading {"level":'.$level.'} --><h'.$level.' class="wp-block-heading">'.$text.'</h'.$level.'><!-- /wp:heading -->';}
function an_group($content,$class){return '<!-- wp:group {"className":"'.$class.'","layout":{"type":"default"}} --><div class="wp-block-group '.$class.'">'.$content.'</div><!-- /wp:group -->';}
function an_columns($cols,$class=''){return '<!-- wp:columns {"className":"'.$class.'"} --><div class="wp-block-columns '.$class.'">'.implode('',array_map(function($c){return '<!-- wp:column --><div class="wp-block-column">'.$c.'</div><!-- /wp:column -->';},$cols)).'</div><!-- /wp:columns -->';}
function an_img_block($id,$caption='',$class=''){return '<!-- wp:image {"id":'.$id.',"sizeSlug":"full","linkDestination":"none","className":"'.$class.'"} --><figure class="wp-block-image size-full '.$class.'"><img src="'.esc_url(wp_get_attachment_url($id)).'" alt="'.esc_attr(get_post_meta($id,'_wp_attachment_image_alt',true)).'" class="wp-image-'.$id.'"/>'.($caption?'<figcaption class="wp-element-caption">'.esc_html($caption).'</figcaption>':'').'</figure><!-- /wp:image -->';}
function an_home_process_section($heading, $steps) {
    $spread = an_group('<!-- wp:atelier/process-drawing /-->' . $steps, 'process-spread');
    return an_group($heading . $spread, 'home-section home-process');
}
function an_seed_media($filename,$alt,$caption=''){
    $source=__DIR__.'/assets/images/'.$filename;if(!file_exists($source))return 0;
    $existing=get_posts(['post_type'=>'attachment','post_status'=>'inherit','meta_key'=>'_an_seed_asset','meta_value'=>$filename,'posts_per_page'=>1]);
    if($existing){$id=$existing[0]->ID;$target=get_attached_file($id);if($target&&hash_file('sha256',$source)!==get_post_meta($id,'_an_seed_sha',true)){copy($source,$target);require_once ABSPATH.'wp-admin/includes/image.php';wp_update_attachment_metadata($id,wp_generate_attachment_metadata($id,$target));update_post_meta($id,'_an_seed_sha',hash_file('sha256',$source));}return $id;}
    $upload=wp_upload_bits($filename,null,file_get_contents($source));if($upload['error'])return 0;
    $id=wp_insert_attachment(['post_mime_type'=>'image/jpeg','post_title'=>str_replace(['-','.jpg'],[' ',''],$filename),'post_status'=>'inherit','post_excerpt'=>$caption,'post_content'=>'AI-generated concept image for the ATELIER NORTH fictional portfolio.'], $upload['file']);
    if(is_wp_error($id))return 0;
    require_once ABSPATH.'wp-admin/includes/image.php';wp_update_attachment_metadata($id,wp_generate_attachment_metadata($id,$upload['file']));update_post_meta($id,'_wp_attachment_image_alt',$alt);update_post_meta($id,'_an_seed_asset',$filename);update_post_meta($id,'_an_seed_sha',hash_file('sha256',$source));return $id;
}
function an_edition_records($data, $media) {
    $records = ['an_project' => [], 'post' => [], 'page' => []];
    foreach ($data['projects'] as $project) {
        $slug = $project['slug'];
        $copy = an_h($project['heading']);
        foreach ($project['paragraphs'] as $paragraph) {
            $copy .= an_p($paragraph);
        }
        $filename = $slug === 'courtyard-house' ? 'courtyard-interior.jpg' : "$slug-detail.jpg";
        $detail = '';
        $plan_note = '';
        if ($slug !== 'dune-house') {
            $detail = !empty($media[$filename]) ? an_img_block($media[$filename], $project['detail_caption']) : '';
            $plan_note = an_group(an_h('On the plan') . an_p($project['plan_note']), 'project-plan-note');
        }
        $records['an_project'][$slug] = [
            'post_title' => $project['title'],
            'post_excerpt' => $project['paragraphs'][0],
            'post_content' => an_group(an_group($copy, 'project-copy') . $detail, 'project-editorial') . $plan_note,
        ];
    }

    foreach ($data['articles'] as $article) {
        $body = '';
        foreach ($article['sections'] as $section) {
            if (isset($section['heading'])) {
                $body .= an_h($section['heading']);
            }
            foreach ($section['paragraphs'] as $paragraph) {
                $body .= an_p($paragraph);
            }
        }
        $records['post'][$article['slug']] = [
            'post_title' => $article['title'],
            'post_excerpt' => $article['excerpt'],
            'post_content' => $body,
        ];
    }

    $home = '<!-- wp:atelier/hero /-->';
    $home .= an_group(
        an_group(an_h('Selected work') . an_p('<a href="/projects/">All projects</a>'), 'section-heading')
        . '<!-- wp:atelier/projects {"limit":3} /-->',
        'home-section'
    );
    $home .= an_group(
        an_h('Start with the way in')
        . an_p('In Courtyard House, the entrance turns towards the kitchen. In Corner Bakery, you can see where to order from the door. Both plans begin with what someone does when they arrive.')
        . an_p('<a class="text-link" href="/studio/">About Atelier North</a>'),
        'home-section studio-intro'
    );
    $home .= an_home_process_section(
        an_group(an_h('How a plan develops'), 'section-heading'),
        an_columns([
            an_h('Site', 3) . an_p('Walk the approach and note where the sun falls and what is worth keeping.'),
            an_h('Layout', 3) . an_p('Draw the rooms with people and furniture in them. Check which doors need to close.'),
            an_h('Details', 3) . an_p('Draw the window, wall and floor together. Decide which parts someone will need to clean or repair.'),
        ], 'process-columns')
    );
    $home .= an_group(
        an_h('Have a brief in mind?') . an_p('<a class="text-link" href="/contact/">Try a sample brief</a>'),
        'home-section invitation'
    );

    $studio = an_group(
        an_h('Small buildings and the rooms inside them')
        . an_p('Atelier North studies houses, interiors and small public buildings. The projects look at ordinary decisions such as where somebody puts down a bag, whether a reader can sit by the window, and which rooms need a door.')
        . an_p('The drawings start with those things. Materials and openings develop alongside the plan, once it is clear how the rooms will be used.'),
        'studio-copy'
    );
    if (!empty($media['courtyard-house.jpg'])) {
        $studio .= an_img_block($media['courtyard-house.jpg'], 'Courtyard House, seen from the garden.', 'studio-photo');
    }
    $studio .= an_group(
        '<!-- wp:heading {"anchor":"about-this-portfolio"} --><h2 class="wp-block-heading" id="about-this-portfolio">About this portfolio</h2><!-- /wp:heading -->'
        . an_p('Ilya Gulevskii built Atelier North as a WordPress portfolio. The studio and projects are fictional. The architectural images were generated for the project. The floor plans are original concept drawings.')
        . an_p('<a href="/services/">Read the sample project scopes</a>'),
        'studio-copy'
    );

    $services = an_p('Sample scopes for houses, interiors and small public buildings.', 'intro-note');
    foreach ($data['services'] as $service) {
        $services .= an_group(an_columns([
            an_h($service['title']),
            an_p($service['description']) . an_h('What you get', 3) . an_p($service['scope'])
                . an_h('How it starts', 3) . an_p($service['stages']),
        ]), 'service-block');
    }

    foreach ([
        'home' => ['Home', $home],
        'studio' => ['Studio', $studio],
        'services' => ['Services', $services],
        'journal' => ['Journal', '<!-- wp:atelier/journal /-->'],
        'contact' => ['Contact', '<!-- wp:atelier/contact /-->'],
    ] as $slug => [$title, $content]) {
        $records['page'][$slug] = ['post_title' => $title, 'post_content' => $content, 'post_excerpt' => ''];
    }
    return $records;
}

function an_seed() {
    $example = get_page_by_path('hello-world', OBJECT, ['post']);
    if ($example && $example->post_title === 'Hello world!') {
        wp_update_post(['ID' => $example->ID, 'post_status' => 'draft']);
    }
    $example = get_page_by_path('sample-page', OBJECT, ['page']);
    if ($example && $example->post_title === 'Sample Page' && str_contains($example->post_content, 'This is an example page')) {
        wp_update_post(['ID' => $example->ID, 'post_status' => 'draft']);
    }

    $data = json_decode(file_get_contents(__DIR__ . '/content.json'), true);
    $media = [];
    foreach ($data['projects'] as $project) {
        $slug = $project['slug'];
        $file = $project['image'];
        $media[$file] = an_seed_media($file, $project['alt'], $project['caption']);
        $detail = $slug === 'courtyard-house' ? 'courtyard-interior.jpg' : "$slug-detail.jpg";
        $media[$detail] = an_seed_media($detail, $project['detail_caption']);
    }

    foreach (['Private house', 'Interior', 'Public space'] as $type) {
        if (!term_exists($type, 'an_type')) {
            wp_insert_term($type, 'an_type');
        }
    }

    $project_settings = array_column($data['projects'], null, 'slug');
    $article_settings = array_column($data['articles'], null, 'slug');
    $records = an_edition_records($data, $media);
    foreach ($records as $type => $group) {
        $order = 0;
        foreach ($group as $slug => $record) {
            $order++;
            if (get_page_by_path($slug, OBJECT, [$type])) {
                continue;
            }

            if ($type === 'post') {
                $record['post_date'] = sprintf('2026-11-%02d 12:00:00', 24 - $order * 4);
            }
            $id = wp_insert_post($record + [
                'post_type' => $type,
                'post_status' => 'publish',
                'comment_status' => 'closed',
                'ping_status' => 'closed',
                'post_name' => $slug,
                'menu_order' => $type === 'an_project' ? $order : 0,
            ], true);
            if (is_wp_error($id)) {
                continue;
            }

            if ($type === 'post') {
                $cover = $project_settings[$article_settings[$slug]['cover']]['image'];
                set_post_thumbnail($id, $media[$cover]);
            }
            if ($type === 'an_project') {
                $project = $project_settings[$slug];
                set_post_thumbnail($id, $media[$project['image']]);
                wp_set_object_terms($id, $project['type'], 'an_type');
                foreach (['location', 'year', 'area', 'materials', 'plan_kind'] as $key) {
                    update_post_meta($id, '_an_' . $key, $project[$key]);
                }
                update_post_meta($id, '_an_featured', in_array($order, [1, 2, 6], true));
            }
        }
    }

    if (!get_option('an_seed_complete')) {
        update_option('blogname', 'ATELIER NORTH');
        update_option('blogdescription', 'An architecture portfolio by Ilya Gulevskii.');
        update_option('show_on_front', 'page');
        update_option('page_on_front', get_page_by_path('home', OBJECT, ['page'])->ID);
        update_option('permalink_structure', '/%postname%/');
        update_option('an_seed_complete', true);
        flush_rewrite_rules();
    }
}
