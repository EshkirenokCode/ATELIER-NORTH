<?php
defined('ABSPATH') || exit;

function an_render_process_drawing() {
    $plan = an_plan_definition('courtyard');
    $drawing_id = wp_unique_id('process-drawing-');
    ?>
    <figure class="process-diagram" data-view="layout">
        <svg id="<?php echo esc_attr($drawing_id); ?>" viewBox="0 0 760 492" role="img"
            aria-label="Courtyard House layout with rooms wrapped around an open court.">
            <g class="process-site-layer" fill="none">
                <path class="process-contours" d="M0 26C105 57 121 2 227 13S383 52 452 24 567 6 628 33 712 46 760 21M0 52C109 79 120 21 228 34S382 70 463 45 572 26 634 56 711 72 760 47M0 393C45 360 45 332 30 278S11 175 37 135M0 431C70 390 68 343 53 287S32 197 50 168M0 468C80 425 87 369 72 325M435 473C494 445 552 462 595 479S701 488 760 454M698 420C718 361 702 326 721 269S740 199 721 144M713 427C738 370 722 320 741 273L760 226"/>
                <path class="process-boundary" d="M53 57H711V451H53Z"/>
                <path class="process-tree" d="M291 294a20 20 0 1 0 0 40 20 20 0 1 0 0-40m-12 20h24m-12-12v24M462 340a25 25 0 1 0 0 50 25 25 0 1 0 0-50m-15 25h30m-15-15v30"/>
            </g>
            <g class="process-layout-layer" fill="none">
                <path class="process-outline process-trace" pathLength="1" d="M74 76H686V426H671M635 426H534V222H510M250 222H226V426H74V76"/>
                <path class="process-walls process-trace" pathLength="1" d="<?php echo esc_attr($plan['walls']); ?>"/>
                <path class="process-fitout" d="<?php echo esc_attr($plan['glass'] . $plan['doors'] . $plan['furniture']); ?>"/>
                <path class="process-court" d="M238 240H522V415H238Z"/>
            </g>
            <g class="process-route-layer" fill="none">
                <path class="process-route process-trace" pathLength="1" d="M653 473V216Q653 197 634 197H608Q598 197 590 187L579 176Q570 167 550 167H518"/>
                <circle class="process-route-dot" cx="518" cy="167" r="5"/>
            </g>
            <g class="process-detail-layer">
                <g fill="none">
                    <path class="process-contours" d="M79 415H682M79 291H682M340 65V430M425 65V430"/>
                    <path class="process-outline process-trace" pathLength="1"
                        d="M370 69V231H410V69M370 231H359V267H328V306H450V267H425V231H410M327 306H272V334H482V306H451"/>
                    <path class="process-fitout"
                        d="M382 69V233M397 69V233M370 247H410M368 269H429M342 278H439M345 288H439M272 334V378H482V334M272 345L283 334M277 374L317 334M307 378L351 334M340 378L384 334M372 378L416 334M403 378L447 334M434 378L478 334M465 378L482 361M79 321H272M482 321H682M79 335H271M482 335H682"/>
                    <path class="process-leaders" d="M397 118H520m-95 149 30-43h65M181 321V264H93"/>
                    <path class="process-detail-accent process-trace" pathLength="1" d="M370 228H411V258H425V270H449"/>
                </g>
                <g class="process-detail-labels">
                    <text x="532" y="125">Glazing</text>
                    <text x="532" y="230">Oak frame</text>
                    <text x="80" y="253">Stone paving</text>
                    <text x="80" y="410">Courtyard</text>
                    <text x="680" y="410" text-anchor="end">Inside</text>
                </g>
            </g>
        </svg>
        <figcaption>Courtyard House <span aria-hidden="true">/</span> Concept study</figcaption>
    </figure>
    <?php
}
