(function () {
    const canvas = document.getElementById('ocean-canvas');
    const ctx = canvas ? canvas.getContext('2d') : null;
    const idleVideo = document.getElementById('idle');
    const revealVideo = document.getElementById('reveal');
    const bottleVideo = document.getElementById('bottle');
    const gem = document.getElementById('gem');
    const statusText = document.querySelector('.status');
    const depthFill = document.getElementById('depth-fill');
    const depthNeedle = document.getElementById('depth-needle');
    const depthStops = [...document.querySelectorAll('[data-depth-stop]')];
    const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)');

    const frameBase = canvas?.dataset.frameBase || '';
    const frameCount = Math.max(1, Number(canvas?.dataset.frameCount || 138));
    const frames = new Array(frameCount).fill(null);
    const loadedFlags = new Array(frameCount).fill(false);

    let opened = false;
    let revealComplete = false;
    let targetProgress = 0;
    let smoothProgress = 0;
    let lastDrawnFrame = -1;
    let rafId = null;

    if (idleVideo) {
        idleVideo.classList.add('current');
    }

    function padFrame(index) {
        return String(index).padStart(3, '0');
    }

    function loadFrame(index) {
        if (!frameBase || index < 0 || index >= frameCount || frames[index]) return;
        const img = new Image();
        img.decoding = 'async';
        img.onload = () => {
            loadedFlags[index] = true;
            if (lastDrawnFrame < 0 || Math.abs(index - smoothProgress * (frameCount - 1)) <= 6) {
                renderFrame(smoothProgress);
            }
        };
        img.src = `${frameBase}${padFrame(index)}.webp`;
        frames[index] = img;
    }

    function preloadSequence() {
        const keyStep = 10;
        for (let i = 0; i < frameCount; i += keyStep) {
            loadFrame(i);
        }
        loadFrame(frameCount - 1);

        let cursor = 0;
        function loadBatch() {
            const batchSize = 6;
            let loadedInBatch = 0;
            while (cursor < frameCount && loadedInBatch < batchSize) {
                if (!frames[cursor]) {
                    loadFrame(cursor);
                    loadedInBatch += 1;
                }
                cursor += 1;
            }
            if (cursor < frameCount) {
                if ('requestIdleCallback' in window) {
                    requestIdleCallback(loadBatch, { timeout: 220 });
                } else {
                    setTimeout(loadBatch, 60);
                }
            }
        }
        setTimeout(loadBatch, 120);
    }

    function findNearestLoaded(index) {
        if (loadedFlags[index]) return frames[index];
        for (let delta = 1; delta < frameCount; delta += 1) {
            if (index - delta >= 0 && loadedFlags[index - delta]) return frames[index - delta];
            if (index + delta < frameCount && loadedFlags[index + delta]) return frames[index + delta];
        }
        return null;
    }

    function resizeCanvas() {
        if (!canvas) return;
        const dpr = Math.min(window.devicePixelRatio || 1, 1.5);
        const w = Math.max(1, Math.round(canvas.clientWidth * dpr));
        const h = Math.max(1, Math.round(canvas.clientHeight * dpr));
        if (canvas.width !== w || canvas.height !== h) {
            canvas.width = w;
            canvas.height = h;
            lastDrawnFrame = -1;
            renderFrame(smoothProgress);
        }
    }

    function drawCoverImage(img, alpha) {
        if (!ctx || !canvas || !img) return;
        const cw = canvas.width;
        const ch = canvas.height;
        const iw = img.naturalWidth || cw;
        const ih = img.naturalHeight || ch;
        const scale = Math.max(cw / iw, ch / ih);
        const dw = iw * scale;
        const dh = ih * scale;
        ctx.save();
        ctx.globalAlpha = alpha;
        ctx.drawImage(img, (cw - dw) / 2, (ch - dh) / 2, dw, dh);
        ctx.restore();
    }

    function activeSurfaceVideo() {
        if (opened) {
            return revealComplete ? bottleVideo : revealVideo;
        }
        return idleVideo;
    }

    function syncSurfacePlayback(surfaceAlpha) {
        const allowPlay = !document.hidden && !reducedMotion.matches;
        const active = activeSurfaceVideo();
        [idleVideo, revealVideo, bottleVideo].forEach((vid) => {
            if (!vid) return;
            const isCurrent = vid === active;
            vid.classList.toggle('current', isCurrent);
            vid.style.opacity = isCurrent ? String(surfaceAlpha) : '0';
            if (isCurrent && surfaceAlpha > 0.02 && (allowPlay || vid === revealVideo)) {
                vid.play().catch(() => {});
            } else {
                vid.pause();
            }
        });
    }

    function updateDepthRail(progress) {
        const pct = `${(progress * 100).toFixed(2)}%`;
        if (depthFill) depthFill.style.height = pct;
        if (depthNeedle) depthNeedle.style.top = pct;
        const activeIdx = progress < 0.18 ? 0 : progress < 0.52 ? 1 : progress < 0.84 ? 2 : 3;
        depthStops.forEach((stop, i) => {
            stop.classList.toggle('is-active', i === activeIdx);
        });
    }

    function renderFrame(progress) {
        if (!canvas || !ctx) return;
        const exactFrame = Math.max(0, Math.min(frameCount - 1, progress * (frameCount - 1)));
        const floorIdx = Math.floor(exactFrame);
        const ceilIdx = Math.min(frameCount - 1, Math.ceil(exactFrame));
        const frac = exactFrame - floorIdx;

        const baseImg = findNearestLoaded(floorIdx);
        const nextImg = ceilIdx !== floorIdx && loadedFlags[ceilIdx] ? frames[ceilIdx] : null;

        if (baseImg) {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            drawCoverImage(baseImg, 1);
            if (nextImg && frac > 0.02 && frac < 0.98) {
                drawCoverImage(nextImg, frac);
            }
            lastDrawnFrame = exactFrame;
        }

        const fadeStart = 0.004;
        const fadeEnd = 0.068;
        const canvasAlpha = progress <= fadeStart
            ? 0
            : progress >= fadeEnd
                ? 1
                : (progress - fadeStart) / (fadeEnd - fadeStart);

        canvas.style.opacity = String(canvasAlpha);
        syncSurfacePlayback(1 - canvasAlpha);
        updateDepthRail(progress);

        if (gem) {
            gem.hidden = opened || progress > 0.015;
        }
    }

    function computeTargetProgress() {
        const maxScroll = Math.max(1, document.documentElement.scrollHeight - window.innerHeight);
        return Math.max(0, Math.min(1, window.scrollY / maxScroll));
    }

    function tick() {
        const diff = targetProgress - smoothProgress;
        if (reducedMotion.matches || Math.abs(diff) < 0.00025) {
            smoothProgress = targetProgress;
            renderFrame(smoothProgress);
            rafId = null;
            return;
        }

        smoothProgress += diff * 0.18;
        renderFrame(smoothProgress);
        rafId = requestAnimationFrame(tick);
    }

    function scheduleTick() {
        targetProgress = computeTargetProgress();
        if (targetProgress > 0.05 && opened) {
            revealComplete = true;
        }
        if (!rafId) {
            rafId = requestAnimationFrame(tick);
        }
    }

    gem?.addEventListener('click', () => {
        if (opened) return;
        opened = true;
        revealComplete = false;
        gem.hidden = true;
        if (statusText) statusText.textContent = '';
        if (revealVideo) {
            revealVideo.currentTime = 0;
            revealVideo.play().catch(() => {
                opened = false;
                gem.hidden = false;
                if (statusText) statusText.textContent = 'Chạm vào ngọc để thử lại.';
            });
        }
        renderFrame(smoothProgress);
    });

    revealVideo?.addEventListener('ended', () => {
        revealComplete = true;
        renderFrame(smoothProgress);
    });

    window.addEventListener('scroll', scheduleTick, { passive: true });
    window.addEventListener('resize', () => {
        resizeCanvas();
        scheduleTick();
    });

    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            if (rafId) {
                cancelAnimationFrame(rafId);
                rafId = null;
            }
            syncSurfacePlayback(0);
        } else {
            scheduleTick();
        }
    });

    reducedMotion.addEventListener('change', scheduleTick);

    preloadSequence();
    resizeCanvas();
    targetProgress = computeTargetProgress();
    smoothProgress = targetProgress;
    renderFrame(smoothProgress);
})();
