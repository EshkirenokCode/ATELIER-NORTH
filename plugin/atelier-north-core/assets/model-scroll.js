(() => {
    'use strict';

    const preference = matchMedia('(prefers-reduced-motion: no-preference) and (min-height: 510px)');
    const clamp = value => Math.max(0, Math.min(1, value));
    const framesPerSecond = 24;
    const followTime = 70;

    for (const scene of document.querySelectorAll('.model-intro')) {
        const stage = scene.querySelector('.model-stage');
        const footer = scene.querySelector('.model-footer');
        const end = scene.querySelector('.model-still-model');
        const video = scene.querySelector('.model-video');

        let frame;
        let lastTick;
        let started = false;
        let failed = false;
        let enabled = false;
        let inView = true;
        let needsPosition = true;
        let target = 0;
        let progress = 0;
        let decoded = 0;
        let hasFrames = false;
        let videoOpacity;
        let endOpacity;

        function requestUpdate() {
            if (enabled && !frame) frame = requestAnimationFrame(update);
        }

        function load() {
            if (!enabled || !inView || started) return;
            started = true;
            video.preload = 'auto';
            video.src = video.dataset.src;
        }

        function update(now) {
            frame = undefined;
            if (needsPosition) {
                const bounds = scene.getBoundingClientRect();
                const distance = scene.offsetHeight - stage.offsetHeight;
                target = distance > 0 ? clamp(-bounds.top / distance) : 0;
                needsPosition = false;
                if (scrollY > 0 && bounds.top < innerHeight && bounds.bottom > 0) load();
            }

            // Ease the video position between wheel steps while the page scrolls normally.
            const elapsed = lastTick === undefined ? 16.7 : Math.min(34, now - lastTick);
            progress += (target - progress) * (1 - Math.exp(-elapsed / followTime));
            const following = Math.abs(target - progress) > .002;
            if (!following) progress = target;
            lastTick = following ? now : undefined;

            const ready = video.readyState >= 2 && Number.isFinite(video.duration);
            if (ready && !video.seeking) {
                const lastIndex = Math.ceil(video.duration * framesPerSecond) - 1;
                const index = Math.min(Math.floor(progress * video.duration * framesPerSecond), lastIndex);
                const time = Math.min((index + .5) / framesPerSecond, video.duration - .001);
                if (Math.abs(video.currentTime - time) > .02) video.currentTime = time;
            }

            // Fade the sharp stills against the frame the browser has actually decoded.
            const shown = hasFrames ? decoded : progress;
            const startBlend = hasFrames && shown > .005 ? clamp(shown / .055) : 0;
            const endBlend = clamp((shown - .90) / .10);
            const finished = shown >= .995 ? 1 : endBlend;
            if (startBlend !== videoOpacity) {
                video.style.opacity = String(startBlend);
                videoOpacity = startBlend;
            }
            if (finished !== endOpacity) {
                end.style.opacity = String(finished);
                endOpacity = finished;
            }
            if (following) requestUpdate();
        }

        function updatePosition() {
            needsPosition = true;
            requestUpdate();
        }

        function setMode() {
            enabled = Boolean(preference.matches && video.canPlayType('video/mp4') && !failed);
            scene.classList.toggle('is-scrubbable', enabled);
            footer.hidden = !enabled;
            if (enabled) {
                updatePosition();
            } else {
                if (frame) cancelAnimationFrame(frame);
                frame = lastTick = videoOpacity = endOpacity = undefined;
                video.style.removeProperty('opacity');
                end.style.removeProperty('opacity');
            }
        }

        video.addEventListener('loadeddata', () => {
            hasFrames = true;
            requestUpdate();
        });
        video.addEventListener('seeked', () => {
            decoded = clamp(video.currentTime / video.duration);
            requestUpdate();
        });
        video.addEventListener('error', () => {
            failed = true;
            setMode();
        });
        if ('IntersectionObserver' in window) {
            new IntersectionObserver(([entry]) => {
                inView = entry.isIntersecting;
                updatePosition();
            }).observe(scene);
        }
        addEventListener('wheel', load, {passive:true});
        scene.addEventListener('touchstart', load, {passive:true});
        addEventListener('scroll', () => {
            if (inView) updatePosition();
        }, {passive:true});
        addEventListener('resize', updatePosition, {passive:true});
        preference.addEventListener('change', setMode);
        setMode();
    }
})();
