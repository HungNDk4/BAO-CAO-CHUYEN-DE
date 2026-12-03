(function () {
    const catalog = window.MAISON_CATALOG || [];
    const bagisto = window.MAISON_BAGISTO || {};
    const i18n = bagisto.i18n || {};
    const searchLocale = bagisto.locale || 'vi';
    const vitrineWrap = document.getElementById('vitrine-wrap');
    const vitrineStage = document.getElementById('vitrine-stage');
    const vitrineArc = document.getElementById('vitrine-arc');
    const vitrineSpotlight = document.getElementById('vitrine-spotlight');
    const prevBtn = document.getElementById('vitrine-prev');
    const nextBtn = document.getElementById('vitrine-next');
    const dialSlider = document.getElementById('vitrine-slider');
    const dialTicks = document.getElementById('dial-ticks');
    const dialCounter = document.getElementById('dial-counter');
    const emptyState = document.getElementById('empty-state');
    const resultCount = document.getElementById('result-count');
    const cabinetSearch = document.getElementById('cabinet-search');
    const activeMoodPill = document.getElementById('active-mood-pill');
    const activeMoodLabel = document.getElementById('active-mood-label');
    const clearMoodBtn = document.getElementById('clear-mood');

    let currentCategory = 'all';
    const guide = document.querySelector('.scent-guide');
    const steps = [...document.querySelectorAll('[data-scent-step]')];
    const choices = {};
    let stepIndex = 0;
    const normalize = value => value.toLocaleLowerCase().trim();
    const profiles = [
        [/citrus|cam chanh|marine|biển|tươi mát/i, ['spring','summer','work','outing','cool','daily','travel','bright','serene']],
        [/floral|hoa|trái cây/i, ['spring','summer','work','outing','balanced','dating','daily','gentle','elegant']],
        [/wood|gỗ/i, ['autumn','winter','work','evening','warm','formal','dating','elegant','serene','mysterious']],
        [/oriental|phương đông|vani|khói|hổ phách/i, ['autumn','winter','evening','outing','warm','party','dating','alluring','mysterious']]
    ];
    const productFacets = new Map(catalog.map(product => {
        const family = [product.fragranceFamily,...(product.moods || [])].join(' ');
        const notes = Object.values(product.notes || {}).flatMap(row => String(row).split(/[·,;]/)).map(normalize).filter(Boolean);
        return [product.sku, {tags: profiles.filter(([pattern]) => pattern.test(family)).flatMap(([,tags])=>tags), notes}];
    }));
    const rememberMood = document.getElementById('remember-mood');
    const preferenceKey = 'maison-scent-preference-v1';

    function matchesChoice(product, key, value) {
        return !value || product[key === 'note' ? 'notes' : 'tags'].includes(value);
    }

    function savePreference() {
        try {
            if (rememberMood.checked) localStorage.setItem(preferenceKey, JSON.stringify({ facets: choices }));
            else localStorage.removeItem(preferenceKey);
        } catch {}
    }

    function showStep(focus = true) {
        const done = guide.querySelector('[data-scent-done]');
        steps.forEach((step, index) => { step.hidden = index !== stepIndex; });
        done.hidden = stepIndex !== steps.length;
        const step = steps[stepIndex];
        if (step) {
            const key = step.dataset.scentStep;
            const candidates = [...productFacets.values()].filter(product => steps.slice(0, stepIndex).every(previous => {
                const facet = previous.dataset.scentStep;
                return matchesChoice(product, facet, choices[facet]);
            }));
            if (key === 'note') {
                const notes = [...new Set(candidates.flatMap(product => product.notes))].sort((a,b) => a.localeCompare(b, searchLocale));
                step.querySelector('.mood-list').replaceChildren(...notes.map(note => {
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.dataset.choice = note;
                    button.append(document.createElement('span'));
                    button.firstChild.textContent = note;
                    return button;
                }));
            }
            step.querySelectorAll('[data-choice]').forEach(button => {
                button.disabled = !candidates.some(product => matchesChoice(product, key, button.dataset.choice)) && !!button.dataset.choice;
                button.setAttribute('aria-pressed', String(button.dataset.choice === choices[key]));
            });
        }
        const labels = steps.flatMap(section => {
            const value = choices[section.dataset.scentStep];
            const match = [...section.querySelectorAll('[data-choice]')].find(button => button.dataset.choice === value);
            return value ? [match?.textContent.trim() || value] : [];
        });
        const summary = labels.join(' · ');
        guide.querySelector('[data-scent-summary]').textContent = summary || steps[0].querySelector('[data-choice=""]').textContent.replace('→', '').trim();
        activeMoodPill.hidden = !summary;
        activeMoodLabel.textContent = summary;
        if (focus) (step || done).querySelector('h3').focus({ preventScroll: true });
    }

    if (guide) {
        try {
            const saved = JSON.parse(localStorage.getItem(preferenceKey));
            if (saved?.facets) {
                for (const step of steps) {
                    const key = step.dataset.scentStep;
                    const value = saved.facets[key];
                    if (typeof value === 'string' && [...productFacets.values()].some(product => matchesChoice(product, key, value))) choices[key] = value;
                }
                rememberMood.checked = true;
            }
        } catch {}
        showStep(false);
        rememberMood.addEventListener('change', savePreference);
        guide.addEventListener('click', event => {
            const button = event.target.closest('button');
            if (!button) return;
            if (button.hasAttribute('data-back')) stepIndex--;
            else if (button.hasAttribute('data-choice')) {
                const key = steps[stepIndex].dataset.scentStep;
                if (choices[key] !== button.dataset.choice) {
                    steps.slice(stepIndex + 1).forEach(step => delete choices[step.dataset.scentStep]);
                }
                choices[key] = button.dataset.choice;
                stepIndex++;
                savePreference();
                renderShelves();
            } else return;
            showStep();
        });
    }

    let filteredItems = [];
    let activeIndex = 0;
    let wheelCooldown = 0;

    function t(section, key, fallback, replacements = {}) {
        let value = i18n?.[section]?.[key];
        if (typeof value !== 'string' || !value.length) {
            value = fallback;
        }
        return Object.entries(replacements).reduce(
            (text, [name, val]) => text.replaceAll(`:${name}`, String(val)),
            value
        );
    }

    function escapeHtml(value) {
        return String(value || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function padIndex(num) {
        return String(num).padStart(2, '0');
    }

    function canOrderProduct(p) {
        const isBagisto = Boolean(window.MAISON_BAGISTO);
        return !isBagisto || (Boolean(p.id) && p.inStock !== false);
    }

    function formatPrice(price) {
        return window.MaisonShell ? window.MaisonShell.formatVND(price) : `${Number(price || 0).toLocaleString('vi-VN')} ₫`;
    }

    function buildDialTicks(total) {
        if (!dialTicks) return;
        const tickCount = Math.min(Math.max(total, 2), 24);
        let html = '';
        for (let i = 0; i < tickCount; i += 1) {
            const isMajor = i === 0 || i === tickCount - 1 || i === Math.floor((tickCount - 1) / 2) || i % 4 === 0;
            html += `<span class="dial-tick${isMajor ? ' is-major' : ''}"><i></i></span>`;
        }
        dialTicks.innerHTML = html;
    }

    function renderSpotlight(p) {
        if (!vitrineSpotlight || !p) return;
        const canOrder = canOrderProduct(p);
        const authenticLabel = t('spotlight', 'authentic', 'Chính hãng');
        const subtitle = p.concentration
            ? `${p.concentration}${p.volume ? ` · ${p.volume}` : ''}`
            : (p.volume ? `${p.categoryLabel || authenticLabel} · ${p.volume}` : (p.categoryLabel || authenticLabel));
        const url = p.url || `product-detail-demo.html?sku=${encodeURIComponent(p.sku)}`;
        const notes = p.notes || {};
        const pyramidHTML = `
            <div class="spotlight-tier">
                <span>${escapeHtml(t('spotlight', 'topNotes', 'Hương đầu'))}</span>
                <p>${escapeHtml(notes.top || '—')}</p>
            </div>
            <div class="spotlight-tier">
                <span>${escapeHtml(t('spotlight', 'heartNotes', 'Hương giữa'))}</span>
                <p>${escapeHtml(notes.heart || '—')}</p>
            </div>
            <div class="spotlight-tier">
                <span>${escapeHtml(t('spotlight', 'baseNotes', 'Hương cuối'))}</span>
                <p>${escapeHtml(notes.base || '—')}</p>
            </div>
        `;

        vitrineSpotlight.innerHTML = `
            <div class="spotlight-head">
                <p class="spotlight-brand">${escapeHtml(p.brand || 'MAISON P&H')}</p>
                <h3 class="spotlight-title"><a href="${escapeHtml(url)}">${escapeHtml(p.fullName)}</a></h3>
                <p class="spotlight-sub">
                    <span>${escapeHtml(subtitle)}</span>
                    <span class="spotlight-price">${escapeHtml(formatPrice(p.price))}</span>
                </p>
            </div>
            <div class="spotlight-pyramid">${pyramidHTML}</div>
            <div class="spotlight-actions">
                <button type="button" class="spotlight-add" data-vitrine-add="${escapeHtml(p.sku)}" ${canOrder ? '' : 'disabled'}>
                    ${escapeHtml(canOrder ? t('spotlight', 'addToBag', '+ Thêm vào túi') : t('spotlight', 'unavailable', 'Tạm thời chưa thể đặt'))}
                </button>
                <a class="spotlight-detail" href="${escapeHtml(url)}">${escapeHtml(t('spotlight', 'viewDetails', 'Xem chi tiết ↗'))}</a>
            </div>
        `;

        const addBtn = vitrineSpotlight.querySelector('[data-vitrine-add]');
        addBtn?.addEventListener('click', () => {
            if (!window.MaisonShell) return;
            window.MaisonShell.addToCart(p.sku, `${p.volume || ''} · ${p.concentration || ''}`.replace(/^\s*·\s*|\s*·\s*$/g, ''), p.price, 1);
        });
    }

    function syncArcTransforms() {
        if (!vitrineArc) return;
        const compact = window.innerWidth <= 640;
        const stepX = compact ? 176 : 278;
        const total = filteredItems.length;
        const nodes = vitrineArc.querySelectorAll('.vitrine-item');

        nodes.forEach((node, idx) => {
            const offset = idx - activeIndex;
            const abs = Math.abs(offset);
            const hidden = abs > 3;

            node.dataset.hidden = hidden ? 'true' : 'false';
            node.classList.toggle('is-active', offset === 0);

            if (hidden) {
                const sign = offset < 0 ? -1 : 1;
                node.style.setProperty('--v-x', `${sign * stepX * 3.25}px`);
                node.style.setProperty('--v-y', '0px');
                node.style.setProperty('--v-z', '-280px');
                node.style.setProperty('--v-rot', `${sign * -40}deg`);
                node.style.setProperty('--v-scale', '0.42');
                node.style.setProperty('--v-opacity', '0');
                node.style.setProperty('--v-blur', '3.5px');
                node.style.setProperty('--v-zindex', '1');
                node.setAttribute('aria-hidden', 'true');
                return;
            }

            const curveX = offset === 0 ? 0 : offset * stepX * (1 - abs * 0.045);
            const curveZ = abs === 0 ? 150 : abs === 1 ? 80 : abs === 2 ? 30 : 0;
            const rotY = offset * -13;
            const scale = abs === 0 ? 1.04 : abs === 1 ? 0.84 : abs === 2 ? 0.66 : 0.50;
            const opacity = abs === 0 ? 1 : abs === 1 ? 0.84 : abs === 2 ? 0.52 : 0.22;
            const blur = abs <= 1 ? 0 : abs === 2 ? 0.8 : 1.6;
            const zIndex = 12 - abs * 2;

            node.style.setProperty('--v-x', `${Math.round(curveX)}px`);
            node.style.setProperty('--v-y', '0px');
            node.style.setProperty('--v-z', `${curveZ}px`);
            node.style.setProperty('--v-rot', `${rotY}deg`);
            node.style.setProperty('--v-scale', String(scale));
            node.style.setProperty('--v-opacity', String(opacity));
            node.style.setProperty('--v-blur', `${blur}px`);
            node.style.setProperty('--v-zindex', String(zIndex));
            node.setAttribute('aria-hidden', 'false');
        });

        if (prevBtn) prevBtn.disabled = activeIndex <= 0;
        if (nextBtn) nextBtn.disabled = activeIndex >= total - 1;
        if (dialSlider) {
            dialSlider.max = String(Math.max(total - 1, 0));
            dialSlider.value = String(activeIndex);
            dialSlider.disabled = total <= 1;
        }
        if (dialCounter) {
            dialCounter.textContent = `${padIndex(total ? activeIndex + 1 : 0)} / ${padIndex(total)}`;
        }
        if (filteredItems[activeIndex]) {
            renderSpotlight(filteredItems[activeIndex]);
        }
    }

    function setActive(index) {
        if (!filteredItems.length) return;
        const clamped = Math.max(0, Math.min(index, filteredItems.length - 1));
        if (clamped === activeIndex && vitrineSpotlight?.innerHTML) return;
        activeIndex = clamped;
        syncArcTransforms();
    }

    function createBottleNode(p, idx) {
        const article = document.createElement('article');
        article.className = 'vitrine-item';
        article.dataset.index = String(idx);
        article.dataset.sku = p.sku;

        const cutouts = window.MAISON_CUTOUTS || {};
        const cutoutSrc = ['PERFUME-0153','PERFUME-0102'].includes(p.sku) ? p.image : (cutouts[p.sku] || (p.transparent ? p.image : ''));
        const isCutout = Boolean(cutoutSrc);
        const imgSrc = cutoutSrc || p.image;
        const visualHTML = isCutout
            ? `<img class="cutout" src="${escapeHtml(imgSrc)}" alt="${escapeHtml(p.fullName)}" loading="lazy" draggable="false">`
            : `<div class="studio-alcove"><img src="${escapeHtml(imgSrc)}" alt="${escapeHtml(p.fullName)}" loading="lazy" draggable="false"></div>`;

        article.innerHTML = `
            <div class="bottle-stage">
                <span class="light" aria-hidden="true"></span>
                ${visualHTML}
            </div>
        `;

        article.addEventListener('click', (e) => {
            if (vitrineStage?.dataset.dragMoved === 'true') {
                e.preventDefault();
                return;
            }
            if (idx !== activeIndex) {
                e.preventDefault();
                setActive(idx);
                return;
            }
            const url = p.url || `product-detail-demo.html?sku=${encodeURIComponent(p.sku)}`;
            window.location.href = url;
        });

        return article;
    }

    function renderShelves() {
        const term = (cabinetSearch?.value || '').trim().toLocaleLowerCase(searchLocale);

        filteredItems = catalog.filter((p) => {
            const matchCat = currentCategory === 'all' || (p.categoryKeys || [p.category]).includes(currentCategory);
            const hay = `${p.fullName} ${p.brand || ''} ${p.categoryLabel || ''} ${(p.moods || []).join(' ')} ${p.notes?.top || ''} ${p.notes?.heart || ''} ${p.notes?.base || ''}`.toLocaleLowerCase(searchLocale);
            const matchText = !term || hay.includes(term);
            return matchCat && matchText && Object.entries(choices).every(([key, value]) => matchesChoice(productFacets.get(p.sku), key, value));
        });

        if (resultCount) {
            resultCount.textContent = filteredItems.length === catalog.length
                ? t('catalog', 'resultAll', ':count hương thơm được tuyển chọn', { count: catalog.length })
                : t('catalog', 'resultFiltered', ':matched / :total chai phù hợp', { matched: filteredItems.length, total: catalog.length });
        }

        const hasItems = filteredItems.length > 0;
        if (emptyState) emptyState.hidden = hasItems;
        if (vitrineWrap) vitrineWrap.hidden = !hasItems;
        if (!hasItems || !vitrineArc) return;

        activeIndex = 0;
        vitrineArc.innerHTML = '';
        const fragment = document.createDocumentFragment();
        filteredItems.forEach((p, idx) => {
            fragment.appendChild(createBottleNode(p, idx));
        });
        vitrineArc.appendChild(fragment);

        buildDialTicks(filteredItems.length);
        syncArcTransforms();
    }

    prevBtn?.addEventListener('click', () => setActive(activeIndex - 1));
    nextBtn?.addEventListener('click', () => setActive(activeIndex + 1));

    dialSlider?.addEventListener('input', (e) => {
        setActive(Number(e.target.value));
    });

    vitrineStage?.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowLeft') {
            e.preventDefault();
            setActive(activeIndex - 1);
        } else if (e.key === 'ArrowRight') {
            e.preventDefault();
            setActive(activeIndex + 1);
        }
    });

    vitrineStage?.addEventListener('wheel', (e) => {
        const horizontal = Math.abs(e.deltaX) > Math.abs(e.deltaY) ? e.deltaX : (e.shiftKey ? e.deltaY : 0);
        if (!horizontal) return;
        e.preventDefault();
        const now = Date.now();
        if (now - wheelCooldown < 180) return;
        wheelCooldown = now;
        setActive(activeIndex + (horizontal > 0 ? 1 : -1));
    }, { passive: false });

    if (vitrineStage) {
        let dragStartX = null;
        vitrineStage.addEventListener('pointerdown', (e) => {
            if (e.target.closest('button')) return;
            dragStartX = e.clientX;
            vitrineStage.dataset.dragMoved = 'false';
            vitrineStage.classList.add('is-dragging');
        });
        window.addEventListener('pointermove', (e) => {
            if (dragStartX === null) return;
            const deltaX = e.clientX - dragStartX;
            if (Math.abs(deltaX) > 38) {
                vitrineStage.dataset.dragMoved = 'true';
                setActive(activeIndex + (deltaX < 0 ? 1 : -1));
                dragStartX = e.clientX;
            }
        });
        const endDrag = () => {
            if (dragStartX === null) return;
            dragStartX = null;
            vitrineStage.classList.remove('is-dragging');
            setTimeout(() => {
                if (vitrineStage) vitrineStage.dataset.dragMoved = 'false';
            }, 60);
        };
        window.addEventListener('pointerup', endDrag);
        window.addEventListener('pointercancel', endDrag);
    }

    window.addEventListener('resize', () => {
        if (filteredItems.length) syncArcTransforms();
    });

    document.querySelectorAll('.tabs button').forEach((btn) => {
        btn.addEventListener('click', () => {
            document.querySelector('.tabs .active')?.classList.remove('active');
            btn.classList.add('active');
            currentCategory = btn.dataset.filter;
            renderShelves();
        });
    });

    cabinetSearch?.addEventListener('input', renderShelves);

    clearMoodBtn?.addEventListener('click', () => {
        for (const key of Object.keys(choices)) delete choices[key];
        stepIndex = 0;
        savePreference();
        showStep(false);
        renderShelves();
    });

    const reducedMotionQuery = window.matchMedia('(prefers-reduced-motion: reduce)');
    const cabinetVideo = document.getElementById('cabinet-bg-video');
    const heroVideo = document.querySelector('.hero-video');
    const storyVideo = document.querySelector('.story-ambient-video');
    const sectionVideos = [
        { section: document.querySelector('.intro'), video: heroVideo },
        { section: document.querySelector('.catalog'), video: cabinetVideo },
        { section: document.querySelector('.story'), video: storyVideo }
    ].filter((entry) => entry.section && entry.video);
    const visibleSections = new Set();

    if (cabinetVideo) {
        const START_AT = 11.0;
        const seekToStart = () => {
            if (cabinetVideo.duration && cabinetVideo.duration > START_AT && cabinetVideo.currentTime < START_AT) {
                cabinetVideo.currentTime = START_AT;
            }
        };
        cabinetVideo.addEventListener('loadedmetadata', seekToStart);
        cabinetVideo.addEventListener('timeupdate', () => {
            if (cabinetVideo.currentTime < START_AT) {
                cabinetVideo.currentTime = START_AT;
            }
            if (cabinetVideo.duration && cabinetVideo.currentTime >= cabinetVideo.duration - 0.18) {
                cabinetVideo.currentTime = START_AT;
                if (!reducedMotionQuery.matches && !document.hidden && visibleSections.has(cabinetVideo)) {
                    cabinetVideo.play().catch(() => {});
                }
            }
        });
        cabinetVideo.addEventListener('ended', () => {
            cabinetVideo.currentTime = START_AT;
            if (!reducedMotionQuery.matches && !document.hidden && visibleSections.has(cabinetVideo)) {
                cabinetVideo.play().catch(() => {});
            }
        });
    }

    function syncVideoPlayback() {
        const allowPlay = !reducedMotionQuery.matches && !document.hidden;
        sectionVideos.forEach(({ video }) => {
            if (allowPlay && visibleSections.has(video)) {
                video.play().catch(() => {});
            } else {
                video.pause();
            }
        });
    }

    if (sectionVideos.length > 0 && 'IntersectionObserver' in window) {
        const videoObserver = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                const match = sectionVideos.find((item) => item.section === entry.target);
                if (!match) return;
                if (entry.isIntersecting) {
                    visibleSections.add(match.video);
                } else {
                    visibleSections.delete(match.video);
                }
            });
            syncVideoPlayback();
        }, { threshold: 0.05 });

        sectionVideos.forEach(({ section }) => videoObserver.observe(section));
        document.addEventListener('visibilitychange', syncVideoPlayback);
        reducedMotionQuery.addEventListener('change', syncVideoPlayback);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', renderShelves);
    } else {
        renderShelves();
    }
})();
