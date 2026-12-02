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

    function notifyChapter(chapterIdx) {
        window.dispatchEvent(new CustomEvent('ocean:chapter', { detail: { chapter: chapterIdx } }));
    }

    function createSeamlessDeck(primaryVideo) {
        if (!primaryVideo || !plane) return null;

        primaryVideo.loop = false;
        const echoVideo = document.createElement('video');
        echoVideo.muted = true;
        echoVideo.playsInline = true;
        echoVideo.disablePictureInPicture = true;
        echoVideo.disableRemotePlayback = true;
        echoVideo.loop = false;
        echoVideo.preload = 'metadata';
        echoVideo.dataset.deck = primaryVideo.id || '';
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
                ? { video: txVideos.bottleSubmerge, maxSec: 15, rate: 1.35, fadeIn: 0.34, fadeOut: 0.58 }
                : { video: txVideos.submerge, maxSec: 15, rate: 1.35, fadeIn: 0.36, fadeOut: 0.58 };
        }
        if (fromIdx === 1 && toIdx === 2) {
            return { video: txVideos.approachRift, maxSec: 15, rate: 1.35, fadeIn: 0.32, fadeOut: 0.55 };
        }
        if (fromIdx === 2 && toIdx === 3) {
            return { video: txVideos.approachFloor, maxSec: 15, rate: 1.35, fadeIn: 0.32, fadeOut: 0.55 };
        }
        if (fromIdx === 3 && toIdx === 2) {
            return { video: txVideos.riseFloor, maxSec: 15, rate: 1.35, fadeIn: 0.32, fadeOut: 0.55 };
        }
        if (fromIdx === 2 && toIdx === 1) {
            return { video: txVideos.riseRift, maxSec: 15, rate: 1.35, fadeIn: 0.32, fadeOut: 0.55 };
        }
        if (fromIdx === 1 && toIdx === 0) {
            return opened
                ? { video: txVideos.riseBottle, maxSec: 15, rate: 1.35, fadeIn: 0.34, fadeOut: 0.58 }
                : { video: txVideos.riseSurface, maxSec: 15, rate: 1.35, fadeIn: 0.34, fadeOut: 0.58 };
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
        notifyChapter(-1);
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
            canvas.style.opacity = '1';
        }
        activateRestingMedia(targetIndex);
        setActiveSlide(targetIndex);
        notifyChapter(targetIndex);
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
                notifyChapter(toIndex);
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
            if (vid.readyState < 2 || cur <= 0.015) {
                alpha = 0;
            } else if (effectiveTime < tx.fadeIn) {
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
                notifyChapter(toIndex);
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
            finishChapterSettlement(toIndex);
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
        notifyChapter(-1);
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
            finishChapterSettlement(clamped);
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

    let touchPanel = null;
    let touchPanelStartTop = 0;

    window.addEventListener('touchstart', (event) => {
        touchStartY = null;
        touchStartX = null;
        touchPanel = null;
        touchPanelStartTop = 0;
        if (event.touches.length !== 1 || event.target.closest?.('.bottle-3d-ready')) return;
        const panel = event.target.closest?.('.story-panel');
        if (panel && panel.scrollHeight > panel.clientHeight + 2) {
            touchPanel = panel;
            touchPanelStartTop = panel.scrollTop;
        }
        touchStartY = event.touches[0].clientY;
        touchStartX = event.touches[0].clientX;
    }, { passive: true });

    window.addEventListener('touchcancel', () => {
        touchStartY = null;
        touchStartX = null;
        touchPanel = null;
    }, { passive: true });

    window.addEventListener('touchend', (event) => {
        if (touchStartY === null || isTransitioning) return;
        const endY = event.changedTouches[0]?.clientY;
        const endX = event.changedTouches[0]?.clientX;
        const panel = touchPanel;
        const startTop = touchPanelStartTop;
        const deltaY = touchStartY - endY;
        const deltaX = Math.abs(touchStartX - endX);
        touchStartY = null;
        touchStartX = null;
        touchPanel = null;
        if (typeof endY !== 'number' || typeof endX !== 'number') return;
        if (deltaX > Math.abs(deltaY) || Math.abs(deltaY) < 42) return;
        if (panel) {
            const atTop = startTop <= 2 && panel.scrollTop <= 2;
            const atBottom = startTop + panel.clientHeight >= panel.scrollHeight - 4
                && panel.scrollTop + panel.clientHeight >= panel.scrollHeight - 4;
            if (deltaY > 0 && !atBottom) return;
            if (deltaY < 0 && !atTop) return;
        }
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
            notifyChapter(currentChapter);
        }
    });

    reducedMotion.addEventListener('change', () => {
        if (!isTransitioning) {
            activateRestingMedia(currentChapter);
            notifyChapter(currentChapter);
        }
    });

    function resolveInitialChapter() {
        const hashId = window.location.hash.replace('#', '');
        const found = chapterConfig.findIndex((cfg) => cfg.id === hashId);
        return found >= 0 ? found : 0;
    }


    let pointerTargetX = 0;
    let pointerTargetY = 0;
    let pointerCurX = 0;
    let pointerCurY = 0;
    let parallaxRaf = null;

    function applyCursorParallax() {
        parallaxRaf = null;
        if (reducedMotion.matches || document.hidden) return;

        pointerCurX += (pointerTargetX - pointerCurX) * 0.085;
        pointerCurY += (pointerTargetY - pointerCurY) * 0.085;

        const activeSlide = slides[currentChapter];
        if (activeSlide) {
            activeSlide.style.setProperty('--copy-x', `${(-pointerCurX * 10).toFixed(2)}px`);
            activeSlide.style.setProperty('--copy-y', `${(-pointerCurY * 7).toFixed(2)}px`);
            activeSlide.style.setProperty('--panel-x', `${(pointerCurX * 14).toFixed(2)}px`);
            activeSlide.style.setProperty('--panel-y', `${(pointerCurY * 10).toFixed(2)}px`);
            activeSlide.style.setProperty('--panel-rx', `${(-pointerCurY * 4.2).toFixed(2)}deg`);
            activeSlide.style.setProperty('--panel-ry', `${(pointerCurX * 4.8).toFixed(2)}deg`);
            activeSlide.style.setProperty('--glow-x', `${(50 + pointerCurX * 36).toFixed(1)}%`);
            activeSlide.style.setProperty('--glow-y', `${(45 + pointerCurY * 36).toFixed(1)}%`);
        }

        const settled = Math.abs(pointerTargetX - pointerCurX) < 0.002 && Math.abs(pointerTargetY - pointerCurY) < 0.002;
        if (!settled) {
            parallaxRaf = requestAnimationFrame(applyCursorParallax);
        }
    }

    function scheduleCursorParallax() {
        if (reducedMotion.matches || document.hidden || parallaxRaf) return;
        parallaxRaf = requestAnimationFrame(applyCursorParallax);
    }

    window.addEventListener('pointermove', (event) => {
        if (event.pointerType === 'touch') return;
        pointerTargetX = Math.max(-1, Math.min(1, (event.clientX / Math.max(1, window.innerWidth)) * 2 - 1));
        pointerTargetY = Math.max(-1, Math.min(1, (event.clientY / Math.max(1, window.innerHeight)) * 2 - 1));
        scheduleCursorParallax();
    }, { passive: true });

    window.addEventListener('pointerleave', () => {
        pointerTargetX = 0;
        pointerTargetY = 0;
        scheduleCursorParallax();
    });

    function drawVideoLayer(video, alpha) {
        if (!ctx || !canvas || !video || alpha <= 0.004 || video.readyState < 2 || !video.videoWidth || !video.videoHeight) {
            return false;
        }
        const cw = canvas.width;
        const ch = canvas.height;
        const vw = video.videoWidth;
        const vh = video.videoHeight;
        const isIdle = video.id === 'idle' || video.dataset.deck === 'idle';
        const zoom = isIdle ? 1 : 1.12;
        const ox = isIdle ? 0.5 : 0.36;
        const oy = isIdle ? 0.5 : 0.42;

        const baseScale = Math.max(cw / vw, ch / vh);
        const effScale = baseScale * zoom;
        const drawW = vw * effScale;
        const drawH = vh * effScale;
        const dx = cw * ox - drawW * ox;
        const dy = ch * oy - drawH * oy;

        ctx.globalAlpha = Math.max(0, Math.min(1, alpha));
        ctx.drawImage(video, dx, dy, drawW, drawH);
        ctx.globalAlpha = 1;
        return true;
    }

    function renderBackdropCanvas() {
        if (ctx && canvas && plane && !document.hidden) {
            const baseVideos = plane.querySelectorAll('video.current');
            const echoVideos = plane.querySelectorAll('video.loop-echo');
            const txActive = plane.querySelectorAll('video.tx-active');

            baseVideos.forEach((v) => {
                const a = v.style.opacity === '' ? 1 : Number(v.style.opacity);
                drawVideoLayer(v, Number.isFinite(a) ? a : 1);
            });
            echoVideos.forEach((v) => {
                const a = Number(v.style.opacity || 0);
                drawVideoLayer(v, Number.isFinite(a) ? a : 0);
            });
            txActive.forEach((v) => {
                const a = Number(v.style.opacity || 0);
                drawVideoLayer(v, Number.isFinite(a) ? a : 0);
            });
        }
        requestAnimationFrame(renderBackdropCanvas);
    }

    resizeCanvas();
    finishChapterSettlement(resolveInitialChapter());
    if (ctx && canvas) {
        canvas.style.opacity = '1';
        requestAnimationFrame(renderBackdropCanvas);
    }
})();
