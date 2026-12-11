(() => {
    'use strict';

    const preference = matchMedia('(prefers-reduced-motion: no-preference) and (min-height: 510px)');
    const clamp = value => Math.max(0, Math.min(1, value));
    const sheetColumns = 4;

    async function decodeSheet(url, cache) {
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 8000);
        try {
            let blob = cache?.get(url);
            if (!blob) {
                const response = await fetch(url, {signal: controller.signal, cache:'force-cache'});
                if (!response.ok) throw new Error('Could not load animation frames');
                blob = await response.blob();
                cache?.set(url, blob);
            }
            if (typeof createImageBitmap === 'function') {
                try {
                    return await createImageBitmap(blob);
                } catch {
                    // Some browsers can decode the format through an image element only.
                }
            }
            const objectUrl = URL.createObjectURL(blob);
            try {
                const image = new Image();
                image.src = objectUrl;
                await image.decode();
                return image;
            } finally {
                URL.revokeObjectURL(objectUrl);
            }
        } finally {
            clearTimeout(timeout);
        }
    }

    for (const scene of document.querySelectorAll('.model-intro, .project-motion-reel')) {
        const stage = scene.querySelector('.model-stage, .project-motion-stage');
        const sequence = scene.querySelector('.project-motion-sequence');
        const runway = scene.querySelector('.project-motion-runway');
        const skipLink = scene.querySelector('.model-skip-link');
        const canvas = scene.querySelector('.model-canvas');
        const context = canvas?.getContext('2d', {alpha:false});
        if (!context) continue;
        const frameCount = Number(canvas.dataset.count) || 144;
        const format = canvas.dataset.format || 'webp';
        const lastFrame = frameCount - 1;
        const framesPerSheet = sheetColumns * (Number(canvas.dataset.sheetRows) || 3);
        const sheetCount = Math.ceil(frameCount / framesPerSheet);

        const end = scene.querySelector('.model-still-model');
        const width = matchMedia('(max-width: 760px)').matches ? (Number(canvas.dataset.mobileWidth) || 480) : canvas.width;
        const height = width * 9 / 16;
        canvas.width = width;
        canvas.height = height;

        const sheets = new Map();
        const compressedSheets = runway ? new Map() : undefined;
        let wanted = [];
        let pending = 0;
        let animationFrame;
        let lastTick;
        let enabled = false;
        let active = true;
        let engaged = false;
        let parked = false;
        let failed = false;
        let dirty = true;
        let target = 0;
        let position = 0;
        let rendered = -1;

        function schedule() {
            if (enabled && active && !document.hidden && !animationFrame) {
                animationFrame = requestAnimationFrame(update);
            }
        }

        function fetchWanted() {
            for (const group of wanted) {
                if (pending >= 2) break;
                if (sheets.has(group)) continue;
                const url = canvas.dataset.frames + width + '-' + String(group).padStart(2, '0') + '.' + format;
                sheets.set(group, {loading:true});
                ++pending;
                decodeSheet(url, compressedSheets).catch(() => {
                    if (wanted.includes(group)) {
                        compressedSheets?.delete(url);
                        return decodeSheet(url, compressedSheets);
                    }
                }).then(bitmap => {
                    if (bitmap && wanted.includes(group)) sheets.set(group, {bitmap});
                    else {
                        bitmap?.close?.();
                        sheets.delete(group);
                    }
                }).catch(() => {
                    sheets.set(group, {failed:true});
                }).finally(() => {
                    --pending;
                    fetchWanted();
                    schedule();
                });
            }
        }

        function keep(groups) {
            wanted = groups.filter(group => group >= 0 && group < sheetCount);
            for (const [group, entry] of sheets) {
                if (!wanted.includes(group) && !entry.loading) {
                    entry.bitmap?.close?.();
                    sheets.delete(group);
                }
            }
            fetchWanted();
        }

        function draw(index, bitmap) {
            const slot = index % framesPerSheet;
            const x = (slot % sheetColumns) * width;
            const y = Math.floor(slot / sheetColumns) * height;
            context.drawImage(bitmap, x, y, width, height, 0, 0, width, height);
        }

        function paint(frame, bitmap) {
            if (frame === rendered) return;
            if (bitmap) {
                const index = Math.floor(frame);
                draw(index, bitmap);
                if (frame > index) {
                    const following = sheets.get(Math.floor((index + 1) / framesPerSheet))?.bitmap;
                    if (following) {
                        context.globalAlpha = frame - index;
                        draw(index + 1, following);
                        context.globalAlpha = 1;
                    }
                }
            }
            canvas.style.opacity = frame === lastFrame ? '0' : String(clamp(frame / (runway ? 3 : 7)));
            const fade = runway ? 4 : 10;
            end.style.opacity = String(clamp((frame - (lastFrame - fade)) / fade));
            rendered = frame;
        }

        function update(now) {
            animationFrame = undefined;
            if (dirty) {
                const bounds = scene.getBoundingClientRect();
                const distance = runway ? runway.offsetHeight : scene.offsetHeight - stage.offsetHeight;
                const pinnedTop = parseFloat(getComputedStyle(stage).top) || 0;
                const progress = distance > 0 ? clamp((pinnedTop - bounds.top) / distance) : 0;
                const paced = runway ? progress + .28 * progress * (1 - progress) : progress;
                target = paced * lastFrame;
                if (parked && (target === 0 || target === lastFrame)) position = target;
                parked = false;
                if (target > 0) engaged = true;
                dirty = false;
            }

            // Limit catch-up after large wheel steps. Keep the previous frame while a sheet loads.
            const elapsed = lastTick === undefined ? 16.7 : Math.min(27, now - lastTick);
            const difference = target - position;
            // Settle before the end of the sticky hold even after a fast flick.
            const finishing = runway && target === lastFrame;
            const response = finishing ? 34 : (runway ? 64 : 78);
            const easing = difference * (1 - Math.exp(-elapsed / response));
            const speed = finishing ? .24 : (runway ? .098 + .067 * clamp(Math.abs(difference) / 58) : .073);
            const step = Math.sign(easing) * Math.min(Math.abs(easing), elapsed * speed);
            const candidate = Math.abs(difference) < .24 ? target : position + step;
            const frame = runway ? Math.round(candidate * 4) / 4 : Math.round(candidate);
            const index = Math.floor(frame);
            const group = Math.floor(index / framesPerSheet);
            const direction = difference < 0 ? -1 : 1;
            if (engaged) {
                keep(runway
                    ? [group, group + direction, group + 2 * direction, group - direction, group + 3 * direction]
                    : [group, group + direction, group - direction, group + 2 * direction]);
            }

            const entry = sheets.get(group);
            if (frame !== 0 && frame !== lastFrame && !entry?.bitmap) {
                lastTick = undefined;
                if (entry?.failed) {
                    failed = true;
                    setMode();
                }
                return;
            }
            paint(frame, entry?.bitmap);
            position = candidate;
            lastTick = position !== target ? now : undefined;
            if (lastTick !== undefined) schedule();
        }

        function setMode() {
            enabled = preference.matches && !failed && !sequence?.hidden;
            scene.classList.toggle('is-scrubbable', enabled);
            if (failed) scene.classList.add('has-frame-error');
            if (skipLink) skipLink.hidden = !enabled;
            if (enabled) {
                dirty = true;
                schedule();
                return;
            }
            if (animationFrame) cancelAnimationFrame(animationFrame);
            animationFrame = lastTick = undefined;
            keep([]);
            position = 0;
            rendered = -1;
            canvas.style.removeProperty('opacity');
            end.style.removeProperty('opacity');
        }

        function positionChanged() {
            dirty = true;
            schedule();
        }

        function engage() {
            if (!enabled || !active) return;
            engaged = true;
            schedule();
        }

        function warmFirstSheet() {
            if (document.readyState === 'complete' && enabled && active && !engaged &&
                !navigator.connection?.saveData && !document.hidden) keep(runway ? [0, 1] : [0]);
        }

        if ('IntersectionObserver' in window) {
            new IntersectionObserver(([entry]) => {
                active = entry.isIntersecting;
                if (!enabled) return;
                if (!active) {
                    keep([]);
                    parked = true;
                    engaged = false;
                    position = entry.boundingClientRect.bottom < 0 ? lastFrame : 0;
                    lastTick = undefined;
                    paint(position);
                } else {
                    positionChanged();
                    warmFirstSheet();
                }
            }, {rootMargin: runway ? '220px 0px' : '0px'}).observe(scene);
        }
        addEventListener('wheel', engage, {passive:true});
        scene.addEventListener('touchstart', engage, {passive:true});
        addEventListener('scroll', positionChanged, {passive:true});
        addEventListener('resize', positionChanged, {passive:true});
        addEventListener('pageshow', positionChanged);
        document.addEventListener('visibilitychange', positionChanged);
        preference.addEventListener('change', setMode);
        if (runway) scene.addEventListener('an:viewchange', () => {
            setMode();
            warmFirstSheet();
        });

        setMode();
        if (document.readyState === 'complete') warmFirstSheet();
        else addEventListener('load', warmFirstSheet, {once:true});
    }
})();
