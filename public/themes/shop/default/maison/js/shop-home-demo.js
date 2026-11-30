(function () {
    const catalog = window.MAISON_CATALOG || [];
    const shelvesContainer = document.getElementById('shelves-container');
    const emptyState = document.getElementById('empty-state');
    const resultCount = document.getElementById('result-count');
    const cabinetSearch = document.getElementById('cabinet-search');
    const activeMoodPill = document.getElementById('active-mood-pill');
    const activeMoodLabel = document.getElementById('active-mood-label');
    const clearMoodBtn = document.getElementById('clear-mood');

    let currentCategory = 'all';
    let currentMood = '';

    function chunkArray(arr, size) {
        const chunks = [];
        for (let i = 0; i < arr.length; i += size) {
            chunks.push(arr.slice(i, i + size));
        }
        return chunks;
    }

    function createCardHTML(p, indexInRow = 0) {
        const formatVND = window.MaisonShell ? window.MaisonShell.formatVND : (n) => n.toLocaleString('vi-VN') + ' ₫';
        const isBagisto = Boolean(window.MAISON_BAGISTO);
        const canOrder = !isBagisto || (Boolean(p.id) && p.inStock !== false);
        const visualHTML = p.transparent
            ? `<img class="cutout" src="${p.image}" alt="${p.fullName}" loading="lazy">`
            : `<div class="studio-alcove"><img src="${p.image}" alt="${p.fullName}" loading="lazy"></div>`;

        return `
            <article class="perfume reveal" style="--reveal-delay:${indexInRow * 80}ms" data-sku="${p.sku}">
                <div class="bottle-stage">
                    <span class="light" aria-hidden="true"></span>
                    <div class="quick-actions">
                        <button type="button" class="quick-btn" data-quick-add="${p.sku}" ${canOrder ? '' : 'disabled'}>${canOrder ? '+ Thêm' : 'Tạm thời chưa thể đặt'}</button>
                        <a class="quick-btn" href="${p.url || `product-detail-demo.html?sku=${p.sku}`}">Xem ↗</a>
                    </div>
                    <a href="${p.url || `product-detail-demo.html?sku=${p.sku}`}" style="display:flex;align-items:flex-end;justify-content:center;width:100%;height:100%;">
                        ${visualHTML}
                    </a>
                    <span class="hover-note">${p.hoverNote}</span>
                </div>
                <div class="product-meta">
                    <div>
                        <p class="brand">${p.brand || 'MAISON P&H'}</p>
                        <h3><a href="${p.url || `product-detail-demo.html?sku=${p.sku}`}">${p.fullName}</a></h3>
                        <p class="volume">${p.concentration ? `${p.concentration}${p.volume ? ` · ${p.volume}` : ''}` : (p.categoryLabel || 'Chính hãng')}</p>
                    </div>
                    <strong>${formatVND(p.price)}</strong>
                </div>
            </article>
        `;
    }

    function renderShelves() {
        const term = (cabinetSearch?.value || '').trim().toLocaleLowerCase('vi');

        const filtered = catalog.filter((p) => {
            const matchCat = currentCategory === 'all' || p.category === currentCategory;
            const matchMood = !currentMood || (p.moods || []).includes(currentMood);
            const hay = `${p.fullName} ${p.brand || ''} ${p.categoryLabel || ''} ${(p.moods || []).join(' ')} ${p.notes?.top || ''} ${p.notes?.heart || ''} ${p.notes?.base || ''}`.toLocaleLowerCase('vi');
            const matchText = !term || hay.includes(term);
            return matchCat && matchMood && matchText;
        });

        if (resultCount) {
            resultCount.textContent = filtered.length === catalog.length
                ? `${catalog.length} hương thơm được tuyển chọn`
                : `${filtered.length} / ${catalog.length} chai phù hợp`;
        }

        if (emptyState) {
            emptyState.hidden = filtered.length > 0;
        }

        if (!shelvesContainer) return;

        const rows = chunkArray(filtered, 3);
        shelvesContainer.innerHTML = rows.map((row) => `
            <div class="shelf-row">
                ${row.map((p, idx) => createCardHTML(p, idx)).join('')}
            </div>
        `).join('');

        window.MaisonShell?.observeReveals?.();

        shelvesContainer.querySelectorAll('[data-quick-add]').forEach((btn) => {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                const sku = btn.dataset.quickAdd;
                const p = catalog.find((c) => c.sku === sku);
                if (p && window.MaisonShell) {
                    window.MaisonShell.addToCart(p.sku, `${p.volume} · ${p.concentration}`, p.price, 1);
                }
            });
        });
    }

    document.querySelectorAll('.tabs button').forEach((btn) => {
        btn.addEventListener('click', () => {
            document.querySelector('.tabs .active')?.classList.remove('active');
            btn.classList.add('active');
            currentCategory = btn.dataset.filter;
            renderShelves();
        });
    });

    cabinetSearch?.addEventListener('input', renderShelves);

    document.querySelectorAll('.mood-list button').forEach((btn) => {
        btn.addEventListener('click', () => {
            currentCategory = 'all';
            document.querySelector('.tabs .active')?.classList.remove('active');
            document.querySelector('.tabs [data-filter="all"]')?.classList.add('active');

            currentMood = btn.dataset.mood;
            if (activeMoodLabel && activeMoodPill) {
                activeMoodLabel.textContent = btn.dataset.label;
                activeMoodPill.hidden = false;
            }
            renderShelves();
            document.getElementById('collection')?.scrollIntoView({ behavior: 'smooth' });
        });
    });

    clearMoodBtn?.addEventListener('click', () => {
        currentMood = '';
        if (activeMoodPill) activeMoodPill.hidden = true;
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
