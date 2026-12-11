<?php
defined('ABSPATH') || exit;

function an_plan_definition($kind) {
    $plans = [
        'courtyard' => [
            'outline' => 'M74 76H686V426H534V222H226V426H74Z',
            'open' => 'M250 222H510 M635 426H671',
            'glass' => 'M250 218H510M250 226H510',
            'walls' => 'M74 252H166M204 252H226M534 268H621M621 268V330M621 370V426M620 76V176M620 218V222',
            'site' => 'M226 228H534V416H226Z',
            'doors' => 'M166 252V294Q204 294 204 252M621 330H581Q581 370 621 370M635 426V391Q671 391 671 426M620 176H579Q579 218 620 218',
            'furniture' => 'M114 127H221V165H114ZM128 136H207M278 138H360V170H278ZM290 130H307M327 130H344M290 178H307M327 178H344M462 99H578V122H462ZM497 128H536V151H497ZM104 307H153V383H104ZM104 326H153M553 306H583V375H553Z',
            'trees' => [[291, 314, 20], [462, 365, 25]],
            'labels' => [[166,200,'Living'],[318,112,'Dining'],[529,193,'Kitchen'],[154,408,'Bedroom'],[577,401,'Study'],[653,317,'Entry'],[378,272,'Court']],
        ],
        'coastal' => [
            'outline' => 'M113 84H648V416H113Z',
            'open' => 'M113 131V271 M413 416H455',
            'glass' => 'M108 131V271M117 131V271',
            'walls' => 'M480 84V195M480 236V283H280M280 283V344M280 384V416M480 283V416M566 283V334M566 371V416',
            'site' => 'M69 93Q84 220 71 363L109 363V93Z',
            'doors' => 'M413 416V376Q455 376 455 416M480 195H440Q440 236 480 236M280 344H319Q319 384 280 384M566 334H530Q530 371 566 371',
            'furniture' => 'M155 149H197V235H155ZM219 180H271V214H219ZM302 117H434V145H302ZM352 194H428V229H352ZM512 109H608V139H512ZM148 320H225V371H148ZM502 305H546V321H502Z',
            'trees' => [],
            'labels' => [[209,113,'Living'],[367,269,'Kitchen'],[558,179,'Stair'],[204,397,'Storage'],[388,329,'Entry'],[605,390,'Service']],
        ],
        'window' => [
            'outline' => 'M127 76H634V425H127Z',
            'open' => 'M173 76H587 M560 425H612',
            'glass' => 'M173 72H587M173 81H587',
            'walls' => 'M461 345H634',
            'site' => 'M157 31H605V72H157Z',
            'doors' => 'M560 425V376Q612 376 612 425',
            'furniture' => 'M159 102H601V147H159ZM225 102V147M330 102V147M435 102V147M542 102V147M169 228H227V329H169ZM179 245H217M179 312H217M281 247H360V296H281ZM404 208H454V244H404ZM464 282H515V320H464ZM145 392H443V413H145ZM205 392V413M267 392V413M329 392V413',
            'trees' => [[242,47,17],[528,48,17]],
            'labels' => [[378,181,'Window seat'],[333,347,'Sitting room'],[334,377,'Low storage'],[540,381,'Entry']],
        ],
        'reading' => [
            'outline' => 'M83 142H673V398H83Z',
            'open' => 'M129 142H551 M584 142H636',
            'glass' => 'M129 138H551M129 147H551',
            'walls' => 'M523 398V292M523 248V142M523 292H673',
            'site' => 'M83 58H673V137H83Z',
            'doors' => 'M584 142V194Q636 194 636 142M523 248H480Q480 292 523 292',
            'furniture' => 'M105 359H494V378H105ZM153 359V378M215 359V378M274 359V378M334 359V378M394 359V378M454 359V378M136 227H220V275H136ZM244 227H328V275H244ZM352 227H436V275H352ZM151 213H180M184 289H209M260 213H288M293 289H315M369 213H397M400 289H426M558 315H639V345H558Z',
            'trees' => [[119,81,22],[286,85,18],[506,81,24]],
            'labels' => [[344,111,'Woodland path'],[286,193,'Reading tables'],[294,341,'Shelves'],[613,252,'Entry'],[602,371,'Quiet room']],
        ],
        'cabin' => [
            'outline' => 'M197 73H563V430H197Z',
            'open' => 'M230 73H526 M563 338V387',
            'glass' => 'M230 68H526M230 78H526',
            'walls' => 'M197 287H337M383 287H563M415 287V345M415 388V430',
            'site' => 'M197 33H563V69H197Z',
            'doors' => 'M563 338H514Q514 387 563 387M337 287V330Q383 330 383 287M415 345H458Q458 388 415 388',
            'furniture' => 'M225 130H263V230H225ZM238 139V222M299 156H350V204H299ZM415 109H536V139H415ZM443 197H522V235H443ZM224 322H300V393H224ZM224 340H300M463 394H514V415H463Z',
            'trees' => [[282,44,16],[476,40,16]],
            'labels' => [[364,250,'Living'],[470,172,'Kitchen'],[347,407,'Bed'],[483,319,'Entry'],[492,382,'Washroom']],
        ],
        'bakery' => [
            'outline' => 'M90 80H669V421H90Z',
            'open' => 'M90 117V282 M163 80H358 M385 80H436',
            'glass' => 'M85 117V282M95 117V282M163 75H358M163 85H358',
            'walls' => 'M530 80V194M530 239V421M530 296H669',
            'site' => 'M51 80H84V421H51Z',
            'doors' => 'M385 80V131Q436 131 436 80M530 194H487Q487 239 530 239',
            'furniture' => 'M266 243H497V275H266ZM443 243V275M108 128H157V147H108ZM108 181H157V200H108ZM108 233H157V252H108ZM284 309H500V335H284ZM551 110H642V140H551ZM560 332H639V355H560ZM560 378H639',
            'trees' => [],
            'labels' => [[203,153,'Window seats'],[397,198,'Queue'],[365,230,'Counter'],[389,377,'Preparation'],[602,255,'Service'],[600,406,'Storage']],
        ],
        'compact' => [
            'outline' => 'M150 85H610V416H150Z',
            'open' => 'M182 85H572 M530 416H575',
            'glass' => 'M182 80H572M182 90H572',
            'walls' => 'M150 273H354M394 273H610M441 273V416',
            'site' => '',
            'doors' => 'M354 273V315Q394 315 394 273M530 416V371Q575 371 575 416',
            'furniture' => 'M189 132H230V222H189ZM266 146H337V193H266ZM469 124H578V151H469ZM177 326H247V386H177Z',
            'trees' => [],
            'labels' => [[358,230,'Main room'],[339,374,'Quiet room'],[526,318,'Entry']],
        ],
    ];

    return $plans[$kind] ?? $plans['compact'];
}

function an_plan_svg($kind, $title = '') {
    $plan = an_plan_definition($kind);
    $pattern_id = wp_unique_id('an-plan-hatch-');
    ob_start();
    ?>
    <svg viewBox="0 0 760 492" role="img" aria-label="<?php echo esc_attr('Concept plan of ' . $title); ?>" xmlns="http://www.w3.org/2000/svg">
        <defs>
            <pattern id="<?php echo esc_attr($pattern_id); ?>" patternUnits="userSpaceOnUse" width="8" height="8">
                <path d="M0 8L8 0" fill="none" stroke="#7b8775" stroke-width="1" opacity=".38"/>
            </pattern>
        </defs>
        <rect width="760" height="492" fill="#f5f2e9"/>
        <path d="<?php echo esc_attr($plan['site']); ?>" fill="url(#<?php echo esc_attr($pattern_id); ?>)" stroke="#a8ad9d"/>
        <path d="<?php echo esc_attr($plan['outline']); ?>" fill="#fbf8ef" stroke="#34372e" stroke-width="10" stroke-linejoin="miter"/>
        <?php if ($kind === 'courtyard') { ?>
            <path d="<?php echo esc_attr($plan['site']); ?>" fill="url(#<?php echo esc_attr($pattern_id); ?>)" opacity=".7"/>
        <?php } ?>
        <path d="<?php echo esc_attr($plan['walls']); ?>" fill="none" stroke="#34372e" stroke-width="6"/>
        <path d="<?php echo esc_attr($plan['open']); ?>" fill="none" stroke="#fbf8ef" stroke-width="12"/>
        <path d="<?php echo esc_attr($plan['glass']); ?>" fill="none" stroke="#516c64" stroke-width="2"/>
        <path d="<?php echo esc_attr($plan['doors']); ?>" fill="none" stroke="#586253" stroke-width="1.8"/>
        <path d="<?php echo esc_attr($plan['furniture']); ?>" fill="none" stroke="#818674" stroke-width="1.5"/>
        <g fill="none" stroke="#748070" stroke-width="1.3">
            <?php foreach ($plan['trees'] as [$x, $y, $radius]) { ?>
                <circle cx="<?php echo $x; ?>" cy="<?php echo $y; ?>" r="<?php echo $radius; ?>"/>
                <circle cx="<?php echo $x + 4; ?>" cy="<?php echo $y - 3; ?>" r="<?php echo $radius - 4; ?>" stroke-dasharray="2 3"/>
                <circle cx="<?php echo $x; ?>" cy="<?php echo $y; ?>" r="2" fill="#748070"/>
            <?php } ?>
        </g>
        <g fill="#34372e" font-family="Manrope, sans-serif" font-size="22" text-anchor="middle">
            <?php foreach ($plan['labels'] as [$x, $y, $label]) { ?>
                <text x="<?php echo $x; ?>" y="<?php echo $y; ?>"><?php echo esc_html($label); ?></text>
            <?php } ?>
        </g>
        <path d="M60 452H700" stroke="#b9b8a8"/>
        <g font-family="Manrope, sans-serif" font-size="14" letter-spacing="1.4" fill="#6f372c">
            <text x="60" y="476"><?php echo $kind === 'coastal' ? 'GROUND FLOOR' : 'FLOOR PLAN'; ?></text>
            <text x="700" y="476" text-anchor="end">ATELIER NORTH</text>
        </g>
    </svg>
    <?php
    return ob_get_clean();
}
