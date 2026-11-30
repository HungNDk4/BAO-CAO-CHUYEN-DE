(function () {
    const canvas = document.getElementById('ocean-canvas');
    const ctx = canvas ? canvas.getContext('2d') : null;
    const plane = canvas?.parentElement || null;
    const idleVideo = document.getElementById('idle');
    const revealVideo = document.getElementById('reveal');
    const bottleVideo = document.getElementById('bottle');
    const shallowVideo = document.getElementById('shallow');
    const riftVideo = document.getElementById('rift');
    const floorVideo = document.getElementById('floor');
    const gem = document.getElementById('gem');
    const statusText = document.querySelector('.status');
    const slides = [...document.querySelectorAll('.chapter-slide')];
    const jumpTriggers = [...document.querySelectorAll('[data-chapter-jump]')];
    const bottleStageEls = [...document.querySelectorAll('.bottle-stage')];
    const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)');

    const txVideos = {
        submerge: document.getElementById('tx-submerge'),
        bottleSubmerge: document.getElementById('tx-bottle-submerge'),
        approachRift: document.getElementById('tx-approach-rift'),
        approachFloor: document.getElementById('tx-approach-floor'),
        riseSurface: document.getElementById('tx-rise-surface'),
        riseBottle: document.getElementById('tx-rise-bottle'),
        riseRift: document.getElementById('tx-rise-rift'),
        riseFloor: document.getElementById('tx-rise-floor'),
    };
    const allTxVideos = Object.values(txVideos).filter(Boolean);

    const frameBase = canvas?.dataset.frameBase || '';
    const frameCount = Math.max(1, Number(canvas?.dataset.frameCount || 138));
    const retryGemText = canvas?.dataset.retryGem || 'Chạm vào ngọc để thử lại.';
    const frames = new Array(frameCount).fill(null);
    const loadedFlags = new Array(frameCount).fill(false);

    const chapterConfig = [
        { id: 'surface', frame: 0 },
        { id: 'profondo', frame: 46 },
        { id: 'bleu', frame: 92 },
        { id: 'santal', frame: frameCount - 1 },
    ];

    function createBottleTurntable(stageEl) {
        const bCanvas = stageEl.querySelector('.bottle-360-canvas');
        const bCtx = bCanvas ? bCanvas.getContext('2d') : null;
        const base = stageEl.dataset.frameBase || '';
        const count = Math.max(1, Number(stageEl.dataset.frameCount || 48));
        const chapterIndex = Number(stageEl.dataset.chapterIndex || 0);
        const imgs = new Array(count).fill(null);
        const loaded = new Array(count).fill(false);

        let startedPreload = false;
        let active = false;
        let hovering = false;
        let dragging = false;
        let lastPointerX = 0;
        let lastPointerY = 0;
        let currentAngle = 0;
        let angleVel = 0;
        let targetAngle = 0;
        let dragOffset = 0;
        let tiltX = 0;
        let tiltXVel = 0;
        let targetTiltX = 0;
        let tiltY = 0;
        let tiltYVel = 0;
        let targetTiltY = 0;
        let rollZ = 0;
        let rollZVel = 0;
        let targetRollZ = 0;
        let driftX = 0;
        let driftY = 0;
        let targetDriftX = 0;
        let targetDriftY = 0;
        let lastFrameTime = 0;
        let rafId = null;

        function pad2(n) {
            return String(n).padStart(2, '0');
        }

        function loadSingle(idx) {
            if (!base || idx < 0 || idx >= count || imgs[idx]) return;
            const img = new Image();
            img.decoding = 'async';
            img.onload = () => {
                loaded[idx] = true;
                if (idx === 0 || active) {
                    drawAngle(currentAngle, 0);
                }
            };
            img.src = `${base}${pad2(idx)}.webp`;
            imgs[idx] = img;
        }

        function preloadAll() {
            if (startedPreload) return;
            startedPreload = true;
            for (let i = 0; i < count; i += 4) {
                loadSingle(i);
            }
            let cursor = 0;
            function stepLoad() {
                let batch = 0;
                while (cursor < count && batch < 8) {
                    if (!imgs[cursor]) {
                        loadSingle(cursor);
                        batch += 1;
                    }
                    cursor += 1;
                }
                if (cursor < count) {
                    setTimeout(stepLoad, 30);
                }
            }
            setTimeout(stepLoad, 30);
        }

        function nearestLoaded(idx) {
            const wrapped = ((idx % count) + count) % count;
            if (loaded[wrapped]) return imgs[wrapped];
            for (let d = 1; d < count; d += 1) {
                const prev = ((wrapped - d) % count + count) % count;
                if (loaded[prev]) return imgs[prev];
                const next = (wrapped + d) % count;
                if (loaded[next]) return imgs[next];
            }
            return null;
        }

        function drawAngle(angle, velocity) {
            if (!bCtx || !bCanvas) return;
            const wrapped = ((angle % count) + count) % count;
            const f0 = Math.floor(wrapped);
            const f1 = (f0 + 1) % count;
            const frac = wrapped - f0;
            const fastSpin = Math.abs(velocity) > 0.16;

            bCtx.clearRect(0, 0, bCanvas.width, bCanvas.height);

            if (fastSpin) {
                const img0 = nearestLoaded(f0);
                const img1 = loaded[f1] ? imgs[f1] : null;
                if (!img0) return;
                bCtx.globalAlpha = 1;
                bCtx.drawImage(img0, 0, 0, bCanvas.width, bCanvas.height);
                if (img1 && f1 !== f0 && frac > 0.08 && frac < 0.92) {
                    bCtx.globalAlpha = frac;
                    bCtx.drawImage(img1, 0, 0, bCanvas.width, bCanvas.height);
                    bCtx.globalAlpha = 1;
                }
            } else {
                const img = nearestLoaded(Math.round(wrapped) % count);
                if (!img) return;
                bCtx.globalAlpha = 1;
                bCtx.drawImage(img, 0, 0, bCanvas.width, bCanvas.height);
            }
        }

        function shortestDelta(fromVal, toVal) {
            let diff = ((toVal - fromVal) % count + count) % count;
            if (diff > count / 2) diff -= count;
            return diff;
        }

        function tick(now) {
            if (!active) {
                rafId = null;
                return;
            }

            const dtScale = lastFrameTime ? Math.min(2.2, Math.max(0.5, (now - lastFrameTime) / 16.67)) : 1;
            lastFrameTime = now;

            let desiredAngle = targetAngle;
            let desiredTiltX = targetTiltX;
            let desiredTiltY = targetTiltY;
            let desiredRollZ = targetRollZ;
            let desiredDriftX = targetDriftX;
            let desiredDriftY = targetDriftY;

            if (!hovering && !dragging) {
                const t = now / 1700 + chapterIndex;
                desiredAngle = dragOffset + (reducedMotion.matches ? 0 : Math.sin(t) * 1.15);
                desiredTiltX = reducedMotion.matches ? 0 : Math.cos(t * 0.85) * 3.2;
                desiredTiltY = reducedMotion.matches ? 0 : Math.sin(t * 0.7) * 2.5;
                desiredRollZ = 0;
                desiredDriftX = 0;
                desiredDriftY = 0;
            }

            const angleDiff = shortestDelta(currentAngle, desiredAngle);
            const springK = dragging ? 0.14 : hovering ? 0.032 : 0.018;
            const dragDamp = dragging ? 0.72 : 0.85;
            angleVel = (angleVel + angleDiff * springK * dtScale) * Math.pow(dragDamp, dtScale);
            currentAngle = ((currentAngle + angleVel * dtScale) % count + count) % count;

            const tiltK = dragging ? 0.12 : 0.055;
            const tiltDamp = 0.82;
            tiltXVel = (tiltXVel + (desiredTiltX - tiltX) * tiltK * dtScale) * Math.pow(tiltDamp, dtScale);
            tiltX += tiltXVel * dtScale;

            const spinYawBoost = Math.max(-10, Math.min(10, angleVel * 3.8));
            tiltYVel = (tiltYVel + ((desiredTiltY + spinYawBoost) - tiltY) * tiltK * dtScale) * Math.pow(tiltDamp, dtScale);
            tiltY += tiltYVel * dtScale;

            const spinRollBoost = Math.max(-6.5, Math.min(6.5, angleVel * 2.4));
            rollZVel = (rollZVel + ((desiredRollZ + spinRollBoost) - rollZ) * 0.06 * dtScale) * Math.pow(0.84, dtScale);
            rollZ += rollZVel * dtScale;

            const driftLerp = 1 - Math.pow(0.9, dtScale);
            driftX += (desiredDriftX - driftX) * driftLerp;
            driftY += (desiredDriftY - driftY) * driftLerp;

            stageEl.style.setProperty('--tilt-x', `${tiltX.toFixed(2)}deg`);
            stageEl.style.setProperty('--tilt-y', `${tiltY.toFixed(2)}deg`);
            stageEl.style.setProperty('--roll-z', `${rollZ.toFixed(2)}deg`);
            stageEl.style.setProperty('--drift-x', `${driftX.toFixed(2)}px`);
            stageEl.style.setProperty('--drift-y', `${driftY.toFixed(2)}px`);

            drawAngle(currentAngle, angleVel);
            rafId = requestAnimationFrame(tick);
        }

        function updatePointerTargets(clientX, clientY) {
            const rect = stageEl.getBoundingClientRect();
            const nx = Math.max(0, Math.min(1, (clientX - rect.left) / Math.max(1, rect.width)));
            const ny = Math.max(0, Math.min(1, (clientY - rect.top) / Math.max(1, rect.height)));
            targetTiltX = (0.5 - ny) * 44;
            targetTiltY = (nx - 0.5) * 14;
            targetRollZ = (nx - 0.5) * 4.5;
            targetDriftX = (nx - 0.5) * 16;
            targetDriftY = (ny - 0.5) * 22;
            return { nx, ny };
        }

        stageEl.addEventListener('pointerenter', (event) => {
            if (event.pointerType !== 'mouse') return;
            preloadAll();
            hovering = true;
            stageEl.classList.add('is-hovering', 'has-interacted');
            const { nx } = updatePointerTargets(event.clientX, event.clientY);
            targetAngle = dragOffset + (nx - 0.5) * (count * 0.85);
        });

        stageEl.addEventListener('pointermove', (event) => {
            if (dragging) {
                const dx = event.clientX - lastPointerX;
                const dy = event.clientY - lastPointerY;
                lastPointerX = event.clientX;
                lastPointerY = event.clientY;
                dragOffset = ((dragOffset + dx * 0.14) % count + count) % count;
                targetAngle = dragOffset;
                targetTiltX = Math.max(-28, Math.min(28, targetTiltX - dy * 0.32));
                targetTiltY = Math.max(-14, Math.min(14, dx * 0.45));
                targetDriftY = Math.max(-18, Math.min(18, targetDriftY + dy * 0.18));
                return;
            }
            if (!hovering || event.pointerType !== 'mouse') return;
            const { nx } = updatePointerTargets(event.clientX, event.clientY);
            targetAngle = dragOffset + (nx - 0.5) * (count * 0.85);
        });

        stageEl.addEventListener('pointerleave', () => {
            hovering = false;
            dragging = false;
            stageEl.classList.remove('is-hovering');
            targetAngle = dragOffset;
            targetTiltX = 0;
            targetTiltY = 0;
            targetRollZ = 0;
            targetDriftX = 0;
            targetDriftY = 0;
        });

        stageEl.addEventListener('pointerdown', (event) => {
            preloadAll();
            dragging = true;
            lastPointerX = event.clientX;
            lastPointerY = event.clientY;
            stageEl.classList.add('is-hovering', 'has-interacted');
            try {
                stageEl.setPointerCapture(event.pointerId);
            } catch {
            }
        });

        stageEl.addEventListener('pointerup', (event) => {
            dragging = false;
            try {
                stageEl.releasePointerCapture(event.pointerId);
            } catch {
            }
        });

        loadSingle(0);

        return {
            chapterIndex,
            preloadAll,
            setActive(isActive) {
                active = isActive && !document.hidden;
                if (active) {
                    preloadAll();
                    lastFrameTime = performance.now();
                    drawAngle(currentAngle, 0);
                    if (!rafId) {
                        rafId = requestAnimationFrame(tick);
                    }
                } else if (rafId) {
                    cancelAnimationFrame(rafId);
                    rafId = null;
                }
            },
        };
    }

    const turntables = bottleStageEls.map(createBottleTurntable);

    function syncTurntables(chapterIdx) {
        turntables.forEach((tt) => {
            tt.setActive(tt.chapterIndex === chapterIdx);
            if (tt.chapterIndex === chapterIdx + 1 || tt.chapterIndex === chapterIdx) {
                tt.preloadAll();
            }
        });
    }

    function createSeamlessDeck(primaryVideo) {
        if (!primaryVideo || !plane) return null;

        primaryVideo.loop = false;
        const echoVideo = document.createElement('video');
        echoVideo.muted = true;
        echoVideo.playsInline = true;
        echoVideo.loop = false;
        echoVideo.preload = 'metadata';
        echoVideo.setAttribute('aria-hidden', 'true');
        echoVideo.src = primaryVideo.getAttribute('src') || primaryVideo.currentSrc;
        plane.insertBefore(echoVideo, canvas);

        let activeDeck = primaryVideo;
        let standbyDeck = echoVideo;
        let running = false;
        let fading = false;
        let rafId = null;

        function hideEl(el) {
            el.classList.remove('current', 'loop-echo');
            el.style.opacity = '0';
            el.style.zIndex = '0';
        }

        function showAsBase(el) {
            el.classList.remove('loop-echo');
            el.classList.add('current');
            el.style.opacity = '1';
            el.style.zIndex = '1';
        }

        function tick() {
            if (!running) return;
            const dur = activeDeck.duration;

            if (Number.isFinite(dur) && dur > 1 && !reducedMotion.matches) {
                const fadeSec = Math.min(1.6, Math.max(0.9, dur * 0.26));

                if (!fading && activeDeck.currentTime >= dur - fadeSec) {
                    fading = true;
                    standbyDeck.preload = 'auto';
                    try {
                        standbyDeck.currentTime = 0;
                    } catch {
                    }
                    standbyDeck.classList.add('loop-echo');
                    standbyDeck.style.zIndex = '2';
                    standbyDeck.style.opacity = '0';
                    standbyDeck.play().catch(() => {});
                }

                if (fading) {
                    const standbyProgress = standbyDeck.currentTime > 0.01
                        ? standbyDeck.currentTime / fadeSec
                        : (activeDeck.currentTime - (dur - fadeSec)) / fadeSec;
                    const u = Math.max(0, Math.min(1, standbyProgress));
                    const alpha = 0.5 - 0.5 * Math.cos(Math.PI * u);
                    standbyDeck.style.opacity = String(alpha);

                    if (u >= 1 || activeDeck.ended) {
                        const finishedDeck = activeDeck;
                        activeDeck = standbyDeck;
                        standbyDeck = finishedDeck;
                        fading = false;

                        showAsBase(activeDeck);
                        standbyDeck.pause();
                        hideEl(standbyDeck);
                        try {
                            standbyDeck.currentTime = 0;
                        } catch {
                        }
                    }
                }
            }

            rafId = requestAnimationFrame(tick);
        }

        return {
            warm() {
                if (activeDeck.preload !== 'auto') activeDeck.preload = 'auto';
                if (!document.hidden && !reducedMotion.matches) {
                    activeDeck.play().catch(() => {});
                }
            },
            start() {
                running = true;
                fading = false;
                hideEl(standbyDeck);
                standbyDeck.pause();
                showAsBase(activeDeck);
                if (!document.hidden && !reducedMotion.matches) {
                    activeDeck.play().catch(() => {});
                } else {
                    activeDeck.pause();
                }
                if (rafId) cancelAnimationFrame(rafId);
                rafId = requestAnimationFrame(tick);
            },
            stop(hide) {
                running = false;
                fading = false;
                if (rafId) {
                    cancelAnimationFrame(rafId);
                    rafId = null;
                }
                activeDeck.pause();
                standbyDeck.pause();
                if (hide) {
                    hideEl(activeDeck);
                    hideEl(standbyDeck);
                }
            },
        };
    }

    const decks = [
        createSeamlessDeck(idleVideo),
        createSeamlessDeck(shallowVideo),
        createSeamlessDeck(riftVideo),
        createSeamlessDeck(floorVideo),
    ];

    const singleVideos = [revealVideo, bottleVideo].filter(Boolean);

    let opened = false;
    let revealComplete = false;
    let currentChapter = 0;
    let isTransitioning = false;
    let animRaf = null;
    let activeTxVideo = null;
    let lastWheelAt = 0;
    let touchStartY = null;
    let touchStartX = null;
    let currentFramePos = 0;

    function padFrame(index) {
        return String(index).padStart(3, '0');
    }

    function loadFrame(index) {
        if (!frameBase || index < 0 || index >= frameCount || frames[index]) return;
        const img = new Image();
        img.decoding = 'async';
        img.onload = () => {
            loadedFlags[index] = true;
        };
        img.src = `${frameBase}${padFrame(index)}.webp`;
        frames[index] = img;
    }

    function preloadSequence() {
        chapterConfig.forEach((cfg) => loadFrame(cfg.frame));
        for (let i = 0; i < frameCount; i += 8) {
            loadFrame(i);
        }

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
                    requestIdleCallback(loadBatch, { timeout: 240 });
                } else {
                    setTimeout(loadBatch, 60);
                }
            }
        }
        setTimeout(loadBatch, 400);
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
            if (isTransitioning && !activeTxVideo) {
                drawSequenceFrame(currentFramePos);
            }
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

    function drawSequenceFrame(exactFrame) {
        if (!canvas || !ctx) return;
        const clamped = Math.max(0, Math.min(frameCount - 1, exactFrame));
        const floorIdx = Math.floor(clamped);
        const ceilIdx = Math.min(frameCount - 1, Math.ceil(clamped));
        const frac = clamped - floorIdx;
        const baseImg = findNearestLoaded(floorIdx);
        const nextImg = ceilIdx !== floorIdx && loadedFlags[ceilIdx] ? frames[ceilIdx] : null;
        if (!baseImg) return;
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        drawCoverImage(baseImg, 1);
        if (nextImg && frac > 0.01 && frac < 0.99) {
            drawCoverImage(nextImg, frac);
        }
    }

    function hideSingleVideo(vid) {
        if (!vid) return;
        vid.pause();
        vid.classList.remove('current');
        vid.style.opacity = '0';
        vid.style.zIndex = '0';
    }

    function showSingleVideo(vid, allowPlay) {
        if (!vid) return;
        vid.classList.add('current');
        vid.style.opacity = '1';
        vid.style.zIndex = '1';
        if (allowPlay || vid === revealVideo) {
            vid.play().catch(() => {});
        } else {
            vid.pause();
        }
    }

    function resetAllTxVideos() {
        activeTxVideo = null;
        allTxVideos.forEach((vid) => {
            vid.pause();
            vid.classList.remove('tx-active');
            vid.style.opacity = '0';
        });
    }

    function resolveAdjacentTransition(fromIdx, toIdx) {
        if (fromIdx === 0 && toIdx === 1) {
            return opened
                ? { video: txVideos.bottleSubmerge, maxSec: 3.45, rate: 1.15, fadeIn: 0.34, fadeOut: 0.58 }
                : { video: txVideos.submerge, maxSec: 3.45, rate: 1.12, fadeIn: 0.36, fadeOut: 0.58 };
        }
        if (fromIdx === 1 && toIdx === 2) {
            return { video: txVideos.approachRift, maxSec: 3.15, rate: 1.22, fadeIn: 0.32, fadeOut: 0.55 };
        }
        if (fromIdx === 2 && toIdx === 3) {
            return { video: txVideos.approachFloor, maxSec: 2.7, rate: 1.22, fadeIn: 0.32, fadeOut: 0.55 };
        }
        if (fromIdx === 3 && toIdx === 2) {
            return { video: txVideos.riseFloor, maxSec: 2.7, rate: 1.22, fadeIn: 0.32, fadeOut: 0.55 };
        }
        if (fromIdx === 2 && toIdx === 1) {
            return { video: txVideos.riseRift, maxSec: 3.15, rate: 1.22, fadeIn: 0.32, fadeOut: 0.55 };
        }
        if (fromIdx === 1 && toIdx === 0) {
            return opened
                ? { video: txVideos.riseBottle, maxSec: 3.45, rate: 1.18, fadeIn: 0.34, fadeOut: 0.58 }
                : { video: txVideos.riseSurface, maxSec: 3.45, rate: 1.18, fadeIn: 0.34, fadeOut: 0.58 };
        }
        return null;
    }

    function primeVideo(vid) {
        if (!vid || vid.preload === 'auto') return;
        vid.preload = 'auto';
        if (vid.readyState === 0) {
            vid.load();
        }
    }

    function preloadAdjacentMedia(index) {
        if (index < chapterConfig.length - 1) {
            const downTx = resolveAdjacentTransition(index, index + 1);
            primeVideo(downTx?.video);
        }
        if (index > 0) {
            const upTx = resolveAdjacentTransition(index, index - 1);
            primeVideo(upTx?.video);
        }
    }

    function activateRestingMedia(index) {
        const allowPlay = !document.hidden && !reducedMotion.matches;
        const useGemVideos = index === 0 && opened;

        decks.forEach((deck, idx) => {
            if (!deck) return;
            if (!useGemVideos && idx === index) {
                deck.start();
            } else {
                deck.stop(true);
            }
        });

        singleVideos.forEach((vid) => {
            if (useGemVideos && ((revealComplete && vid === bottleVideo) || (!revealComplete && vid === revealVideo))) {
                showSingleVideo(vid, allowPlay);
            } else {
                hideSingleVideo(vid);
            }
        });
    }

    function pauseAllMedia() {
        decks.forEach((deck) => deck?.stop(false));
        singleVideos.forEach((vid) => vid.pause());
        if (activeTxVideo) activeTxVideo.pause();
        turntables.forEach((tt) => tt.setActive(false));
    }

    function warmChapterMedia(index) {
        if (index === 0 && opened) {
            const vid = revealComplete ? bottleVideo : revealVideo;
            if (vid && !document.hidden) vid.play().catch(() => {});
            return;
        }
        decks[index]?.warm();
    }

    function setActiveSlide(index) {
        slides.forEach((slide, idx) => {
            const active = idx === index;
            slide.classList.toggle('is-active', active);
            slide.setAttribute('aria-hidden', active ? 'false' : 'true');
        });
    }

    function updateHash(index) {
        const cfg = chapterConfig[index];
        if (!cfg || !window.history?.replaceState) return;
        const targetHash = `#${cfg.id}`;
        if (window.location.hash !== targetHash) {
            window.history.replaceState(null, '', targetHash);
        }
    }

    function easeInOutSine(t) {
        return -(Math.cos(Math.PI * t) - 1) / 2;
    }

    function finishChapterSettlement(targetIndex) {
        if (animRaf) {
            cancelAnimationFrame(animRaf);
            animRaf = null;
        }
        resetAllTxVideos();
        currentChapter = targetIndex;
        currentFramePos = chapterConfig[targetIndex].frame;
        isTransitioning = false;
        document.body.classList.remove('is-diving');
        if (canvas) {
            canvas.style.opacity = '0';
        }
        activateRestingMedia(targetIndex);
        setActiveSlide(targetIndex);
        syncTurntables(targetIndex);
        document.body.dataset.oceanDepth = String(Math.min(1, (currentFramePos / (frameCount - 1)) * 3.1));
        if (gem) {
            gem.hidden = opened || targetIndex !== 0;
        }
        updateHash(targetIndex);
        preloadAdjacentMedia(targetIndex);
    }

    function runCanvasTransition(fromIndex, toIndex) {
        const startFrame = chapterConfig[fromIndex].frame;
        const endFrame = chapterConfig[toIndex].frame;
        const distance = Math.abs(toIndex - fromIndex);
        const duration = distance === 1 ? 1850 : distance === 2 ? 2300 : 2650;

        warmChapterMedia(toIndex);

        let swappedMedia = false;
        let revealedSlide = false;
        const startTime = performance.now();

        currentFramePos = startFrame;
        drawSequenceFrame(startFrame);

        function step(now) {
            const rawT = Math.min(1, (now - startTime) / duration);
            const eased = easeInOutSine(rawT);
            currentFramePos = startFrame + (endFrame - startFrame) * eased;
            drawSequenceFrame(currentFramePos);

            let canvasAlpha = 1;
            if (rawT < 0.22) {
                canvasAlpha = easeInOutSine(rawT / 0.22);
            } else if (rawT > 0.72) {
                canvasAlpha = Math.max(0, 1 - easeInOutSine((rawT - 0.72) / 0.28));
            }
            canvas.style.opacity = String(canvasAlpha);

            if (!swappedMedia && rawT >= 0.48) {
                swappedMedia = true;
                activateRestingMedia(toIndex);
            }

            if (!revealedSlide && rawT >= 0.74) {
                revealedSlide = true;
                setActiveSlide(toIndex);
                syncTurntables(toIndex);
            }

            const progress = currentFramePos / (frameCount - 1);
            document.body.dataset.oceanDepth = String(Math.min(1, progress * 3.1));

            if (rawT < 1) {
                animRaf = requestAnimationFrame(step);
            } else {
                animRaf = null;
                finishChapterSettlement(toIndex);
            }
        }

        if (animRaf) cancelAnimationFrame(animRaf);
        animRaf = requestAnimationFrame(step);
    }

    function runNativeVideoTransition(fromIndex, toIndex, tx) {
        const vid = tx.video;
        activeTxVideo = vid;
        primeVideo(vid);
        warmChapterMedia(toIndex);

        try {
            vid.currentTime = 0;
        } catch {
        }
        vid.playbackRate = tx.rate;
        vid.classList.add('tx-active');
        vid.style.opacity = '0';

        const startDepth = Math.min(1, (chapterConfig[fromIndex].frame / (frameCount - 1)) * 3.1);
        const endDepth = Math.min(1, (chapterConfig[toIndex].frame / (frameCount - 1)) * 3.1);

        let swappedMedia = false;
        let revealedSlide = false;
        const startWall = performance.now();

        function monitor() {
            if (!isTransitioning || activeTxVideo !== vid) return;

            const rawDur = Number.isFinite(vid.duration) && vid.duration > 0.5 ? vid.duration : tx.maxSec;
            const targetEnd = Math.min(rawDur - 0.04, tx.maxSec);
            const cur = vid.currentTime;
            const elapsedWall = (performance.now() - startWall) / 1000;
            const effectiveTime = cur > 0.01 ? cur : Math.min(targetEnd, elapsedWall * tx.rate);
            const ratio = Math.max(0, Math.min(1, effectiveTime / Math.max(0.5, targetEnd)));

            let alpha = 1;
            if (effectiveTime < tx.fadeIn) {
                alpha = easeInOutSine(effectiveTime / tx.fadeIn);
            } else if (effectiveTime > targetEnd - tx.fadeOut) {
                const outU = Math.max(0, Math.min(1, (effectiveTime - (targetEnd - tx.fadeOut)) / tx.fadeOut));
                alpha = 1 - easeInOutSine(outU);
            }
            vid.style.opacity = String(alpha);

            if (!swappedMedia && ratio >= 0.45) {
                swappedMedia = true;
                activateRestingMedia(toIndex);
            }

            if (!revealedSlide && ratio >= 0.7) {
                revealedSlide = true;
                setActiveSlide(toIndex);
                syncTurntables(toIndex);
            }

            document.body.dataset.oceanDepth = String(startDepth + (endDepth - startDepth) * easeInOutSine(ratio));

            if (effectiveTime >= targetEnd || vid.ended || elapsedWall > (tx.maxSec / tx.rate) + 1.8) {
                finishChapterSettlement(toIndex);
                return;
            }

            animRaf = requestAnimationFrame(monitor);
        }

        vid.play().then(() => {
            if (!isTransitioning || activeTxVideo !== vid) return;
            animRaf = requestAnimationFrame(monitor);
        }).catch(() => {
            resetAllTxVideos();
            runCanvasTransition(fromIndex, toIndex);
        });
    }

    function goToChapter(targetIndex, instant) {
        const clamped = Math.max(0, Math.min(chapterConfig.length - 1, targetIndex));
        if (clamped === currentChapter && !instant) return;
        if (isTransitioning) return;

        if (clamped > 0 && opened) {
            revealComplete = true;
        }

        if (instant || reducedMotion.matches) {
            finishChapterSettlement(clamped);
            return;
        }

        isTransitioning = true;
        document.body.classList.add('is-diving');
        turntables.forEach((tt) => tt.setActive(false));
        if (gem) gem.hidden = true;
        if (statusText) statusText.textContent = '';

        slides.forEach((slide) => {
            slide.classList.remove('is-active');
            slide.setAttribute('aria-hidden', 'true');
        });

        const tx = resolveAdjacentTransition(currentChapter, clamped);
        if (tx?.video) {
            runNativeVideoTransition(currentChapter, clamped, tx);
        } else if (canvas && ctx) {
            runCanvasTransition(currentChapter, clamped);
        } else {
            finishChapterSettlement(clamped);
        }
    }

    jumpTriggers.forEach((trigger) => {
        trigger.addEventListener('click', (event) => {
            const idx = Number(trigger.dataset.chapterJump);
            if (Number.isNaN(idx)) return;
            event.preventDefault();
            goToChapter(idx, false);
        });
    });

    window.addEventListener('wheel', (event) => {
        event.preventDefault();
        if (isTransitioning) return;
        const now = performance.now();
        if (now - lastWheelAt < 700) return;
        if (Math.abs(event.deltaY) < 18) return;
        lastWheelAt = now;
        if (event.deltaY > 0 && currentChapter < chapterConfig.length - 1) {
            goToChapter(currentChapter + 1, false);
        } else if (event.deltaY < 0 && currentChapter > 0) {
            goToChapter(currentChapter - 1, false);
        }
    }, { passive: false });

    window.addEventListener('keydown', (event) => {
        const tag = event.target?.tagName;
        if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT') return;
        if (event.key === 'ArrowDown' || event.key === 'PageDown') {
            event.preventDefault();
            if (currentChapter < chapterConfig.length - 1) goToChapter(currentChapter + 1, false);
        } else if (event.key === 'ArrowUp' || event.key === 'PageUp') {
            event.preventDefault();
            if (currentChapter > 0) goToChapter(currentChapter - 1, false);
        } else if (event.key === 'Home') {
            event.preventDefault();
            goToChapter(0, false);
        } else if (event.key === 'End') {
            event.preventDefault();
            goToChapter(chapterConfig.length - 1, false);
        }
    });

    window.addEventListener('touchstart', (event) => {
        if (event.touches.length !== 1) return;
        touchStartY = event.touches[0].clientY;
        touchStartX = event.touches[0].clientX;
    }, { passive: true });

    window.addEventListener('touchend', (event) => {
        if (touchStartY === null || isTransitioning) return;
        const endY = event.changedTouches[0]?.clientY;
        const endX = event.changedTouches[0]?.clientX;
        if (typeof endY !== 'number' || typeof endX !== 'number') return;
        const deltaY = touchStartY - endY;
        const deltaX = Math.abs(touchStartX - endX);
        touchStartY = null;
        touchStartX = null;
        if (deltaX > Math.abs(deltaY) || Math.abs(deltaY) < 42) return;
        if (deltaY > 0 && currentChapter < chapterConfig.length - 1) {
            goToChapter(currentChapter + 1, false);
        } else if (deltaY < 0 && currentChapter > 0) {
            goToChapter(currentChapter - 1, false);
        }
    }, { passive: true });

    gem?.addEventListener('click', () => {
        if (opened || currentChapter !== 0 || isTransitioning) return;
        opened = true;
        revealComplete = false;
        gem.hidden = true;
        if (statusText) statusText.textContent = '';
        primeVideo(txVideos.bottleSubmerge);
        activateRestingMedia(0);
        if (revealVideo) {
            revealVideo.currentTime = 0;
            revealVideo.play().catch(() => {
                opened = false;
                gem.hidden = false;
                activateRestingMedia(0);
                if (statusText) statusText.textContent = retryGemText;
            });
        }
    });

    revealVideo?.addEventListener('ended', () => {
        revealComplete = true;
        if (currentChapter === 0 && !isTransitioning) {
            activateRestingMedia(0);
        }
    });

    window.addEventListener('resize', resizeCanvas);

    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            pauseAllMedia();
        } else if (!isTransitioning) {
            activateRestingMedia(currentChapter);
            syncTurntables(currentChapter);
        }
    });

    reducedMotion.addEventListener('change', () => {
        if (!isTransitioning) {
            activateRestingMedia(currentChapter);
            syncTurntables(currentChapter);
        }
    });

    function resolveInitialChapter() {
        const hashId = window.location.hash.replace('#', '');
        const found = chapterConfig.findIndex((cfg) => cfg.id === hashId);
        return found >= 0 ? found : 0;
    }

    preloadSequence();
    resizeCanvas();
    finishChapterSettlement(resolveInitialChapter());
})();
