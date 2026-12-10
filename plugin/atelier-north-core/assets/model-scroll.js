(() => {
    'use strict';

    const preference = matchMedia('(prefers-reduced-motion: no-preference) and (min-height: 510px)');
    const clamp = value => Math.max(0, Math.min(1, value));
    const sheetColumns = 4;
    const framesPerSheet = 12;

    async function decodeSheet(url) {
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 8000);
        try {
            const response = await fetch(url, {signal: controller.signal});
            if (!response.ok) throw new Error('Could not load assembly frames');
            const blob = await response.blob();
            if (typeof createImageBitmap === 'function') {
                try {
                    return await createImageBitmap(blob);
                } catch {
                    // Some browsers can decode WebP through an image element only.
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

    for (const scene of document.querySelectorAll('.model-intro, .dune-sequence')) {
        const stage = scene.querySelector('.model-stage, .dune-stage');
        const footer = scene.querySelector('.model-footer');
        const canvas = scene.querySelector('.model-canvas');
        const context = canvas?.getContext('2d', {alpha:false});
        if (!context) continue;
        const frameCount = Number(canvas.dataset.count) || 144;
        const lastFrame = frameCount - 1;
        const sheetCount = Math.ceil(frameCount / framesPerSheet);

        const end = scene.querySelector('.model-still-model');
        const width = matchMedia('(max-width: 760px)').matches ? 480 : 704;
        const height = width * 9 / 16;
        canvas.width = width;
        canvas.height = height;

        const sheets = new Map();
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
                const url = canvas.dataset.frames + width + '-' + String(group).padStart(2, '0') + '.webp';
                sheets.set(group, {loading:true});
                ++pending;
                decodeSheet(url).catch(() => {
                    if (wanted.includes(group)) return decodeSheet(url);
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

        function paint(index, bitmap) {
            if (index === rendered) return;
            if (bitmap) {
                const slot = index % framesPerSheet;
                const x = (slot % sheetColumns) * width;
                const y = Math.floor(slot / sheetColumns) * height;
                context.drawImage(bitmap, x, y, width, height, 0, 0, width, height);
            }
            canvas.style.opacity = String(clamp(index / 7));
            end.style.opacity = String(clamp((index - (lastFrame - 10)) / 10));
            if (index === lastFrame) canvas.style.opacity = '0';
            rendered = index;
        }

        function update(now) {
            animationFrame = undefined;
            if (dirty) {
                const bounds = scene.getBoundingClientRect();
                const distance = scene.offsetHeight - stage.offsetHeight;
                const pinnedTop = parseFloat(getComputedStyle(stage).top) || 0;
                target = distance > 0 ? clamp((pinnedTop - bounds.top) / distance) * lastFrame : 0;
                if (parked && (target === 0 || target === lastFrame)) position = target;
                parked = false;
                if (target > 0) engaged = true;
                dirty = false;
            }

            // Limit catch-up after large wheel steps. Keep the previous frame while a sheet loads.
            const elapsed = lastTick === undefined ? 16.7 : Math.min(27, now - lastTick);
            const difference = target - position;
            const easing = difference * (1 - Math.exp(-elapsed / 78));
            const step = Math.sign(easing) * Math.min(Math.abs(easing), elapsed * .073);
            const candidate = Math.abs(difference) < .24 ? target : position + step;
            const index = Math.round(candidate);
            const group = Math.floor(index / framesPerSheet);
            const direction = difference < 0 ? -1 : 1;
            if (engaged) keep([group, group + direction, group - direction, group + 2 * direction]);

            const entry = sheets.get(group);
            if (index !== 0 && index !== lastFrame && !entry?.bitmap) {
                lastTick = undefined;
                if (entry?.failed) {
                    failed = true;
                    setMode();
                }
                return;
            }
            paint(index, entry?.bitmap);
            position = candidate;
            lastTick = position !== target ? now : undefined;
            if (lastTick !== undefined) schedule();
        }

        function setMode() {
            enabled = preference.matches && !failed;
            scene.classList.toggle('is-scrubbable', enabled);
            footer.hidden = !enabled;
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
                !navigator.connection?.saveData && !document.hidden) keep([0]);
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
            }).observe(scene);
        }
        addEventListener('wheel', engage, {passive:true});
        scene.addEventListener('touchstart', engage, {passive:true});
        addEventListener('scroll', positionChanged, {passive:true});
        addEventListener('resize', positionChanged, {passive:true});
        addEventListener('pageshow', positionChanged);
        document.addEventListener('visibilitychange', positionChanged);
        preference.addEventListener('change', setMode);

        setMode();
        if (document.readyState === 'complete') warmFirstSheet();
        else addEventListener('load', warmFirstSheet, {once:true});
    }
})();
