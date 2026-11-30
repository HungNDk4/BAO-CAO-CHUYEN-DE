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
    let lastWheelAt = 0;
    let touchStartY = null;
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
        for (let i = 0; i < frameCount; i += 6) {
            loadFrame(i);
        }

        let cursor = 0;
        function loadBatch() {
            const batchSize = 8;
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
                    requestIdleCallback(loadBatch, { timeout: 200 });
                } else {
                    setTimeout(loadBatch, 50);
                }
            }
        }
        setTimeout(loadBatch, 80);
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
            if (isTransitioning) {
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
        currentChapter = targetIndex;
        currentFramePos = chapterConfig[targetIndex].frame;
        isTransitioning = false;
        document.body.classList.remove('is-diving');
        if (canvas) {
            canvas.style.opacity = '0';
        }
        activateRestingMedia(targetIndex);
        setActiveSlide(targetIndex);
        document.body.dataset.oceanDepth = String(Math.min(1, (currentFramePos / (frameCount - 1)) * 3.1));
        if (gem) {
            gem.hidden = opened || targetIndex !== 0;
        }
        updateHash(targetIndex);
    }

    function goToChapter(targetIndex, instant) {
        const clamped = Math.max(0, Math.min(chapterConfig.length - 1, targetIndex));
        if (clamped === currentChapter && !instant) return;
        if (isTransitioning) return;

        if (clamped > 0 && opened) {
            revealComplete = true;
        }

        if (instant || reducedMotion.matches || !canvas || !ctx) {
            finishChapterSettlement(clamped);
            return;
        }

        isTransitioning = true;
        document.body.classList.add('is-diving');
        if (gem) gem.hidden = true;
        if (statusText) statusText.textContent = '';

        slides.forEach((slide) => {
            slide.classList.remove('is-active');
            slide.setAttribute('aria-hidden', 'true');
        });

        const startFrame = chapterConfig[currentChapter].frame;
        const endFrame = chapterConfig[clamped].frame;
        const distance = Math.abs(clamped - currentChapter);
        const duration = distance === 1 ? 2250 : distance === 2 ? 3200 : 3900;

        warmChapterMedia(clamped);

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
                activateRestingMedia(clamped);
            }

            if (!revealedSlide && rawT >= 0.74) {
                revealedSlide = true;
                setActiveSlide(clamped);
            }

            const progress = currentFramePos / (frameCount - 1);
            document.body.dataset.oceanDepth = String(Math.min(1, progress * 3.1));

            if (rawT < 1) {
                animRaf = requestAnimationFrame(step);
            } else {
                animRaf = null;
                finishChapterSettlement(clamped);
            }
        }

        if (animRaf) cancelAnimationFrame(animRaf);
        animRaf = requestAnimationFrame(step);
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
        if (now - lastWheelAt < 1400) return;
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
    }, { passive: true });

    window.addEventListener('touchend', (event) => {
        if (touchStartY === null || isTransitioning) return;
        const endY = event.changedTouches[0]?.clientY;
        if (typeof endY !== 'number') return;
        const delta = touchStartY - endY;
        touchStartY = null;
        if (Math.abs(delta) < 42) return;
        if (delta > 0 && currentChapter < chapterConfig.length - 1) {
            goToChapter(currentChapter + 1, false);
        } else if (delta < 0 && currentChapter > 0) {
            goToChapter(currentChapter - 1, false);
        }
    }, { passive: true });

    gem?.addEventListener('click', () => {
        if (opened || currentChapter !== 0 || isTransitioning) return;
        opened = true;
        revealComplete = false;
        gem.hidden = true;
        if (statusText) statusText.textContent = '';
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
        }
    });

    reducedMotion.addEventListener('change', () => {
        if (!isTransitioning) {
            activateRestingMedia(currentChapter);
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
