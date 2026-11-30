(function () {
    const canvas = document.getElementById('ocean-canvas');
    const ctx = canvas ? canvas.getContext('2d') : null;
    const idleVideo = document.getElementById('idle');
    const revealVideo = document.getElementById('reveal');
    const bottleVideo = document.getElementById('bottle');
    const shallowVideo = document.getElementById('shallow');
    const riftVideo = document.getElementById('rift');
    const floorVideo = document.getElementById('floor');
    const gem = document.getElementById('gem');
    const statusText = document.querySelector('.status');
    const depthFill = document.getElementById('depth-fill');
    const depthNeedle = document.getElementById('depth-needle');
    const readout = document.getElementById('dive-readout');
    const btnRise = document.getElementById('btn-rise');
    const btnDive = document.getElementById('btn-dive');
    const slides = [...document.querySelectorAll('.chapter-slide')];
    const railStops = [...document.querySelectorAll('.chapter-stop')];
    const jumpTriggers = [...document.querySelectorAll('[data-chapter-jump]')];
    const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)');

    const frameBase = canvas?.dataset.frameBase || '';
    const frameCount = Math.max(1, Number(canvas?.dataset.frameCount || 138));
    const retryGemText = canvas?.dataset.retryGem || 'Chạm vào ngọc để thử lại.';
    const frames = new Array(frameCount).fill(null);
    const loadedFlags = new Array(frameCount).fill(false);

    const chapterConfig = [
        { id: 'surface', frame: 0, depthLabel: '00m', code: '01' },
        { id: 'profondo', frame: 46, depthLabel: '15m', code: '02' },
        { id: 'bleu', frame: 92, depthLabel: '45m', code: '03' },
        { id: 'santal', frame: frameCount - 1, depthLabel: '90m', code: '04' },
    ];

    const allVideos = [idleVideo, revealVideo, bottleVideo, shallowVideo, riftVideo, floorVideo].filter(Boolean);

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
        if (nextImg && frac > 0.02 && frac < 0.98) {
            drawCoverImage(nextImg, frac);
        }
    }

    function videoForChapter(index) {
        if (index === 0) {
            if (opened) {
                return revealComplete ? bottleVideo : revealVideo;
            }
            return idleVideo;
        }
        if (index === 1) return shallowVideo;
        if (index === 2) return riftVideo;
        return floorVideo;
    }

    function activateRestingVideo(index, keepPausedOthers) {
        const allowPlay = !document.hidden && !reducedMotion.matches;
        const target = videoForChapter(index);
        allVideos.forEach((vid) => {
            const isTarget = vid === target;
            vid.classList.toggle('current', isTarget);
            if (isTarget) {
                if (allowPlay || vid === revealVideo) {
                    vid.play().catch(() => {});
                } else {
                    vid.pause();
                }
            } else if (keepPausedOthers) {
                vid.pause();
            }
        });
    }

    function updateRailProgress(progress, activeIndex) {
        const pct = `${(Math.max(0, Math.min(1, progress)) * 100).toFixed(2)}%`;
        if (depthFill) depthFill.style.height = pct;
        if (depthNeedle) depthNeedle.style.top = pct;
        document.body.dataset.oceanDepth = String(Math.min(1, progress * 3.1));

        railStops.forEach((btn, idx) => {
            const isActive = idx === activeIndex;
            btn.classList.toggle('is-active', isActive);
            if (isActive) {
                btn.setAttribute('aria-current', 'step');
            } else {
                btn.removeAttribute('aria-current');
            }
        });
    }

    function updateDockControls(index) {
        const cfg = chapterConfig[index];
        if (readout && cfg) {
            readout.textContent = `${cfg.code} / 04 · ${cfg.depthLabel}`;
        }
        if (btnRise) {
            btnRise.disabled = index === 0;
        }
        if (btnDive) {
            const isLast = index === chapterConfig.length - 1;
            const arrow = btnDive.querySelector('.dive-btn-arrow');
            const label = btnDive.querySelector('.dive-btn-text');
            if (arrow) arrow.textContent = isLast ? '↑' : '↓';
            if (label) {
                label.textContent = isLast
                    ? (btnDive.dataset.labelSurface || 'Về mặt nước')
                    : (btnDive.dataset.labelDive || 'Lặn xuống');
            }
        }
        if (gem) {
            gem.hidden = opened || index !== 0 || isTransitioning;
        }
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

    function easeInOutCubic(t) {
        return t < 0.5
            ? 4 * t * t * t
            : 1 - Math.pow(-2 * t + 2, 3) / 2;
    }

    function finishChapterSettlement(targetIndex) {
        currentChapter = targetIndex;
        currentFramePos = chapterConfig[targetIndex].frame;
        isTransitioning = false;
        document.body.classList.remove('is-diving');
        if (canvas) {
            canvas.style.opacity = '0';
        }
        activateRestingVideo(targetIndex, true);
        setActiveSlide(targetIndex);
        updateRailProgress(currentFramePos / (frameCount - 1), targetIndex);
        updateDockControls(targetIndex);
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
        const duration = distance === 1 ? 920 : distance === 2 ? 1240 : 1480;
        const destVideo = videoForChapter(clamped);

        if (destVideo && !document.hidden) {
            destVideo.play().catch(() => {});
        }

        let swappedVideo = false;
        let revealedSlide = false;
        const startTime = performance.now();

        currentFramePos = startFrame;
        drawSequenceFrame(startFrame);

        function step(now) {
            const rawT = Math.min(1, (now - startTime) / duration);
            const eased = easeInOutCubic(rawT);
            currentFramePos = startFrame + (endFrame - startFrame) * eased;
            drawSequenceFrame(currentFramePos);

            let canvasAlpha = 1;
            if (rawT < 0.16) {
                canvasAlpha = rawT / 0.16;
            } else if (rawT > 0.8) {
                canvasAlpha = Math.max(0, 1 - (rawT - 0.8) / 0.2);
            }
            canvas.style.opacity = String(canvasAlpha);

            if (!swappedVideo && rawT >= 0.45) {
                swappedVideo = true;
                activateRestingVideo(clamped, false);
            }

            if (!revealedSlide && rawT >= 0.78) {
                revealedSlide = true;
                setActiveSlide(clamped);
                updateDockControls(clamped);
            }

            const progress = currentFramePos / (frameCount - 1);
            const railActive = rawT >= 0.5 ? clamped : currentChapter;
            updateRailProgress(progress, railActive);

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

    btnDive?.addEventListener('click', () => {
        const nextIdx = currentChapter < chapterConfig.length - 1 ? currentChapter + 1 : 0;
        goToChapter(nextIdx, false);
    });

    btnRise?.addEventListener('click', () => {
        if (currentChapter > 0) {
            goToChapter(currentChapter - 1, false);
        }
    });

    window.addEventListener('wheel', (event) => {
        event.preventDefault();
        if (isTransitioning) return;
        const now = performance.now();
        if (now - lastWheelAt < 900) return;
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
        activateRestingVideo(0, true);
        if (revealVideo) {
            revealVideo.currentTime = 0;
            revealVideo.play().catch(() => {
                opened = false;
                gem.hidden = false;
                activateRestingVideo(0, true);
                if (statusText) statusText.textContent = retryGemText;
            });
        }
    });

    revealVideo?.addEventListener('ended', () => {
        revealComplete = true;
        if (currentChapter === 0 && !isTransitioning) {
            activateRestingVideo(0, true);
        }
    });

    window.addEventListener('resize', resizeCanvas);

    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            allVideos.forEach((vid) => vid.pause());
        } else if (!isTransitioning) {
            activateRestingVideo(currentChapter, true);
        }
    });

    reducedMotion.addEventListener('change', () => {
        if (!isTransitioning) {
            activateRestingVideo(currentChapter, true);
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
