(() => {
    'use strict';

    const motion = matchMedia('(prefers-reduced-motion: no-preference)');
    if (motion.matches && 'IntersectionObserver' in window) {
        const reveal = new IntersectionObserver(records => {
            for (const { target, isIntersecting } of records) {
                if (!isIntersecting) continue;
                reveal.unobserve(target);
                target.classList.add('an-media-in');
            }
        }, { rootMargin: '0px 0px -60px 0px', threshold: 0 });
        for (const frame of document.querySelectorAll('.selected-grid .project-card-media, .project-editorial .wp-block-image')) {
            reveal.observe(frame);
        }
    }

    for (const process of document.querySelectorAll('.home-process')) {
        const diagram = process.querySelector('.process-diagram');
        const drawing = diagram?.querySelector('svg');
        const headings = [...process.querySelectorAll('.process-columns .wp-block-column > h3')];
        if (!drawing || headings.length !== 3) continue;

        const views = [
            ['site', 'Courtyard House site contours, trees and the approach from the entry.'],
            ['layout', 'Courtyard House layout with rooms wrapped around an open court.'],
            ['details', 'Section through the courtyard window, showing glazing, oak frame and stone paving.'],
        ];
        let observer;

        function trace() {
            if (!motion.matches) return;
            if (diagram.classList.contains('is-drawing')) {
                diagram.classList.remove('is-drawing');
                // Recalculate once on a view change so the selected linework can redraw.
                diagram.getBoundingClientRect();
            }
            diagram.classList.add('is-drawing');
        }

        const buttons = headings.map((heading, index) => {
            const [view, description] = views[index];
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'process-step-button';
            button.setAttribute('aria-controls', drawing.id);
            button.setAttribute('aria-pressed', String(diagram.dataset.view === view));
            button.append(...heading.childNodes);
            const marker = document.createElement('span');
            marker.className = 'process-step-marker';
            marker.setAttribute('aria-hidden', 'true');
            marker.textContent = '↗';
            button.append(marker);
            heading.append(button);
            button.addEventListener('click', () => {
                observer?.disconnect();
                if (diagram.dataset.view === view) return;
                diagram.dataset.view = view;
                drawing.setAttribute('aria-label', description);
                for (const control of buttons) control.setAttribute('aria-pressed', String(control === button));
                trace();
            });
            return button;
        });

        if (motion.matches && 'IntersectionObserver' in window) {
            observer = new IntersectionObserver(([entry]) => {
                if (!entry.isIntersecting) return;
                observer.disconnect();
                trace();
            }, { rootMargin: '0px 0px 80px 0px', threshold: .25 });
            observer.observe(diagram);
        }
    }

    for (const folio of document.querySelectorAll('.folio')) {
        const deck = folio.querySelector('.print-deck');
        const prints = [...deck.querySelectorAll('.folio-print')];
        const transport = folio.querySelector('.folio-transport');
        if (!transport || prints.length < 2) continue;

        const frames = [...transport.querySelectorAll('.film-frame')];
        const status = transport.querySelector('.folio-status');
        let current = 0;
        let outgoing;
        let gesture;
        let suppressClick = 0;

        function turn(index, direction) {
            index = (index + prints.length) % prints.length;
            if (index === current) return;
            if (outgoing) outgoing.cancel();
            deck.querySelector('.opening-proof')?.remove();
            const old = prints[current];
            const next = prints[index];
            const focusedPrint = document.activeElement === old;
            const start = getComputedStyle(old).transform;
            old.style.removeProperty('transform');
            old.classList.remove('is-dragging');
            deck.classList.add('has-turned');

            const preview = next.querySelector('template');
            if (preview) {
                const full = preview.content.cloneNode(true);
                const image = full.querySelector('img');
                if (image) {
                    const window = preview.parentElement;
                    const thumb = window.querySelector('img');
                    if (thumb) {
                        image.addEventListener('load', () => thumb.remove(), { once: true });
                        image.addEventListener('error', () => (image.closest('picture') || image).remove(), { once: true });
                    }
                    window.append(full);
                }
                preview.remove();
            }
            current = index;
            for (const [i, print] of prints.entries()) {
                print.dataset.slot = (i - index + prints.length) % prints.length;
                print.inert = i !== index;
                if (i === index) {
                    print.removeAttribute('aria-hidden');
                    print.removeAttribute('tabindex');
                } else {
                    print.setAttribute('aria-hidden','true');
                    print.tabIndex = -1;
                }
                frames[i].setAttribute('aria-pressed', String(i === index));
            }
            transport.querySelector('.folio-count b').textContent = String(index + 1).padStart(2,'0');
            status.textContent = (index + 1) + ' of ' + prints.length + '. ' + next.querySelector('.print-title').textContent;
            if (focusedPrint) next.focus({preventScroll:true});

            if (!motion.matches || !old.animate) return;
            old.classList.add('is-leaving');
            const swing = direction > 0 ? -1 : 1;
            const flight = old.animate([
                {transform:start,opacity:1},
                {transform:'translate('+swing*30+'%,-12%) rotate('+swing*15+'deg)',opacity:1,offset:.55},
                {transform:'translate('+swing*54+'%,-18%) rotate('+swing*23+'deg)',opacity:0},
            ], {duration:480, easing:'cubic-bezier(.32,.12,.3,1)'});
            outgoing = flight;
            function finish() {
                old.classList.remove('is-leaving');
                if (outgoing === flight) outgoing = undefined;
            }
            flight.onfinish = finish;
            flight.oncancel = finish;
        }

        transport.addEventListener('click', event => {
            const button = event.target.closest('button');
            if (!button) return;
            const step = Number(button.dataset.step);
            if (step) turn(current + step, step);
            else {
                const index = Number(button.dataset.index);
                turn(index, index >= current ? 1 : -1);
            }
        });
        folio.addEventListener('keydown', event => {
            const step = event.key === 'ArrowRight' ? 1 : event.key === 'ArrowLeft' ? -1 : 0;
            if (!step || event.altKey || event.metaKey || event.ctrlKey) return;
            event.preventDefault();
            turn(current + step, step);
            if (frames.includes(event.target)) frames[current].focus({preventScroll:true});
        });
        deck.addEventListener('dragstart', event => event.preventDefault());
        deck.addEventListener('pointerdown', event => {
            if (!event.isPrimary || event.button !== 0) return;
            gesture = {id:event.pointerId,x:event.clientX,y:event.clientY,card:prints[current],dx:0,active:false};
        });
        deck.addEventListener('pointermove', event => {
            if (!gesture || event.pointerId !== gesture.id) return;
            if (event.pointerType === 'mouse' && !event.buttons) { resetGesture(); return; }
            const dx = event.clientX - gesture.x;
            const dy = event.clientY - gesture.y;
            if (!gesture.active) {
                if (Math.abs(dy) > 10 && Math.abs(dy) > Math.abs(dx)) { resetGesture(); return; }
                if (Math.abs(dx) < 8 || Math.abs(dx) < Math.abs(dy) * 1.3) return;
                deck.setPointerCapture(event.pointerId);
                deck.classList.add('has-turned');
                gesture.active = true;
                gesture.card.classList.add('is-dragging');
            }
            gesture.dx = dx;
            if (motion.matches) {
                const offset = Math.max(-180,Math.min(180,dx));
                gesture.card.style.transform = 'translateX('+offset+'px) rotate('+(-2+offset*.045)+'deg)';
            }
        });
        function resetGesture() {
            if (!gesture) return;
            gesture.card.classList.remove('is-dragging');
            gesture.card.style.removeProperty('transform');
            if (deck.hasPointerCapture(gesture.id)) deck.releasePointerCapture(gesture.id);
            gesture = undefined;
        }
        deck.addEventListener('pointerup', event => {
            if (!gesture || event.pointerId !== gesture.id) return;
            if (gesture.active) {
                suppressClick = performance.now() + 450;
                const step = gesture.dx < 0 ? 1 : -1;
                if (Math.abs(gesture.dx) >= 35) turn(current + step,step);
            }
            resetGesture();
        });
        deck.addEventListener('pointercancel', resetGesture);
        deck.addEventListener('lostpointercapture', event => {
            if (event.target === deck && gesture?.id === event.pointerId) resetGesture();
        });
        deck.addEventListener('click', event => {
            if (event.detail && performance.now() < suppressClick) event.preventDefault();
        },true);
        motion.addEventListener('change', () => { if (!motion.matches) outgoing?.cancel(); });
        const proof = deck.querySelector('.opening-proof');
        proof?.addEventListener('animationend', event => {
            if (event.target === proof) proof.remove();
        });
        transport.hidden = false;
    }

    for (const study of document.querySelectorAll('.space-study')) {
        const controls = study.querySelector('.view-controls');
        if (!controls) continue;

        const photo = study.querySelector('.study-photo');
        const plan = study.querySelector('.study-plan');
        const buttons = controls.querySelectorAll('[data-view]');
        const sequence = study.querySelector('.project-motion-sequence');
        const panes = study.querySelector('.study-panes');
        const reel = study.querySelector('.project-motion-reel');
        if (reel?.dataset.sequence === 'dune') {
            const story = study.closest('.project-main')?.querySelector('.project-story');
            const editorial = story?.querySelector(':scope > .project-editorial');
            const copy = editorial?.querySelector(':scope > .project-copy');
            if (copy) {
                study.prepend(copy);
                if (!editorial.children.length && !editorial.textContent.trim()) editorial.remove();
                if (!story.children.length && !story.textContent.trim()) story.remove();
            }
        }

        const wipe = study.querySelector('.wipe-control');
        const slider = wipe?.querySelector('input');
        const help = study.querySelector('.wipe-help');
        const planFrame = plan?.querySelector('.study-plan-frame');
        const seam = wipe?.querySelector('.wipe-seam');
        slider?.addEventListener('input', () => {
            const percent = slider.valueAsNumber;
            planFrame.style.transform = 'translate3d(' + (percent - 100) + '%,0,0)';
            planFrame.firstElementChild.style.transform = 'translate3d(' + (100 - percent) + '%,0,0)';
            seam.style.transform = 'translate3d(' + percent + '%,0,0)';
            slider.setAttribute('aria-valuetext', percent + '% plan');
        });

        function setView(view) {
            if (study.dataset.view === view) return;
            if (reel?.classList.contains('is-scrubbable') && study.dataset.view === 'motion') {
                // Return the reader to the controls before removing the scroll distance.
                const pin = parseFloat(getComputedStyle(controls.parentElement).top);
                const top = reel.getBoundingClientRect().top;
                if (top < pin) window.scrollTo({top: scrollY + top - pin, behavior: 'instant'});
            }
            study.dataset.view = view;
            if (sequence) {
                sequence.hidden = view !== 'motion';
                panes.hidden = view === 'motion';
                reel.dispatchEvent(new Event('an:viewchange'));
            }
            if (wipe) {
                wipe.hidden = view !== 'wipe';
                if (view === 'wipe') slider.dispatchEvent(new Event('input'));
                else {
                    planFrame.style.removeProperty('transform');
                    planFrame.firstElementChild.style.removeProperty('transform');
                }
            }
            if (help) help.hidden = view !== 'wipe';
            photo.hidden = view === 'plan';
            plan.hidden = view === 'photo';
            for (const button of buttons) {
                button.setAttribute('aria-pressed', String(button.dataset.view === view));
            }
        }

        for (const button of buttons) {
            button.addEventListener('click', () => setView(button.dataset.view));
        }
        setView(sequence ? 'motion' : 'photo');
        controls.hidden = false;
    }

    for (const collection of document.querySelectorAll('.project-collection')) {
        const filter = collection.querySelector('.project-filter');
        if (!filter) continue;

        const select = filter.elements.namedItem('type');
        const entries = collection.querySelectorAll('.project-entry');
        const empty = collection.querySelector('.filter-empty');
        const status = collection.querySelector('.filter-status');

        function renderFilter() {
            const selected = new URL(location.href).searchParams.get('type') || '';
            select.value = selected;
            let count = 0;
            for (const entry of entries) {
                entry.hidden = !!selected && !entry.dataset.type.split(' ').includes(selected);
                if (!entry.hidden) count++;
            }
            empty.hidden = count > 0;
            status.textContent = count + (count === 1 ? ' project' : ' projects');
        }

        function updateFilter() {
            const url = new URL(location.href);
            if (select.value) url.searchParams.set('type', select.value);
            else url.searchParams.delete('type');
            if (url.href !== location.href) history.pushState(null, '', url);
            renderFilter();
        }

        filter.addEventListener('submit', event => {
            event.preventDefault();
            updateFilter();
        });
        select.addEventListener('change', updateFilter);
        window.addEventListener('popstate', renderFilter);
        renderFilter();
    }

    for (const form of document.querySelectorAll('.an-contact')) {
        const status = form.querySelector('.form-status');
        const button = form.querySelector('[type=submit]');

        form.addEventListener('submit', async event => {
            event.preventDefault();
            if (button.disabled || !form.reportValidity()) return;

            for (const error of form.querySelectorAll('.field-error')) error.textContent = '';
            for (const field of form.querySelectorAll('[aria-invalid]')) field.removeAttribute('aria-invalid');

            button.disabled = true;
            button.setAttribute('aria-busy', 'true');
            status.textContent = 'Checking your brief…';

            try {
                const fields = new FormData(form);
                fields.delete('an_nonce');
                fields.delete('action');
                fields.delete('_wp_http_referer');
                const response = await fetch(window.anSite.endpoint, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(Object.fromEntries(fields)),
                    signal: AbortSignal.timeout(15000),
                });
                const data = await response.json();

                if (response.status === 422 && data.errors) {
                    for (const [key, message] of Object.entries(data.errors)) {
                        const field = form.elements.namedItem(key);
                        if (!field) continue;
                        field.setAttribute('aria-invalid', 'true');
                        field.closest('label').querySelector('.field-error').textContent = message;
                    }
                    status.textContent = 'Please check the marked fields.';
                    form.querySelector('[aria-invalid=true]')?.focus();
                } else {
                    if (!response.ok || typeof data.message !== 'string') throw new Error('Unexpected response');
                    status.textContent = data.message;
                    form.reset();
                }
            } catch {
                status.textContent = 'The check failed. Your entries are still here. Try again.';
            } finally {
                button.disabled = false;
                button.removeAttribute('aria-busy');
            }
        });
    }
})();
