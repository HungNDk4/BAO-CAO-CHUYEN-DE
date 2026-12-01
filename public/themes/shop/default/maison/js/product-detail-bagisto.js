(function () {
    const catalog = window.MAISON_CATALOG || [];
    const bagisto = window.MAISON_BAGISTO || {};
    const i18n = bagisto.i18n || {};
    const current = bagisto.currentProduct || null;
    if (!current) return;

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

    const meta = catalog.find((p) => p.sku === current.sku) || null;
    const cutouts = window.MAISON_CUTOUTS || {};
    const formatVND = window.MaisonShell ? window.MaisonShell.formatVND : (n) => Number(n).toLocaleString('vi-VN') + ' ₫';

    function escapeHtml(value) {
        return String(value || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function splitDisplayTitle(fullName) {
        const clean = String(fullName || '').trim();
        const words = clean.split(/\s+/);
        if (words.length <= 2) {
            return { main: clean, italic: '' };
        }
        const splitAt = Math.max(2, Math.ceil(words.length / 2));
        return {
            main: words.slice(0, splitAt).join(' '),
            italic: words.slice(splitAt).join(' ')
        };
    }

    const bcCategory = document.getElementById('bc-category');
    const bcName = document.getElementById('bc-name');
    if (bcCategory && meta) bcCategory.textContent = meta.categoryLabel;
    if (bcName) bcName.textContent = meta ? meta.fullName : current.name;

    const cutoutImg = cutouts[current.sku] || '';
    const bottleImg = (meta && meta.transparent)
        ? meta.image
        : (cutoutImg || current.baseImage || (meta ? meta.image : ''));
    const boxImg = current.baseImage || (meta ? (meta.boxImage || meta.image) : '') || bottleImg;
    const isTransparent = Boolean((meta && meta.transparent) || cutoutImg);

    const heroBottle = document.getElementById('hero-bottle');
    const stageInner = document.getElementById('bottle-stage-inner');
    const thumbBottleImg = document.getElementById('thumb-bottle-img');
    const thumbBoxImg = document.getElementById('thumb-box-img');
    const zoomBadge = document.getElementById('zoom-badge');

    function setVisualMode(mode) {
        if (!heroBottle || !stageInner) return;
        heroBottle.classList.remove('macro-zoom');
        if (zoomBadge) zoomBadge.hidden = true;

        if (mode === 'bottle') {
            heroBottle.src = bottleImg;
            heroBottle.alt = current.name;
            stageInner.classList.toggle('studio-mode', !isTransparent);
        } else if (mode === 'box') {
            heroBottle.src = boxImg;
            heroBottle.alt = current.name;
            stageInner.classList.toggle('studio-mode', !cutouts[current.sku] && !isTransparent);
        } else if (mode === 'macro') {
            heroBottle.src = bottleImg;
            heroBottle.alt = current.name;
            stageInner.classList.toggle('studio-mode', !isTransparent);
            heroBottle.classList.add('macro-zoom');
            if (zoomBadge) zoomBadge.hidden = false;
        }
    }

    if (thumbBottleImg) thumbBottleImg.src = bottleImg;
    if (thumbBoxImg) thumbBoxImg.src = boxImg;
    setVisualMode('bottle');

    document.querySelectorAll('.thumb').forEach((thumb) => {
        thumb.addEventListener('click', () => {
            document.querySelectorAll('.thumb').forEach((t) => t.classList.remove('selected'));
            thumb.classList.add('selected');
            setVisualMode(thumb.dataset.mode);
        });
    });

    const eyebrowEl = document.getElementById('p-eyebrow');
    const titleEl = document.getElementById('p-title');
    const subtitleEl = document.getElementById('p-subtitle');
    const descEl = document.getElementById('p-description');
    const notesEl = document.getElementById('p-notes');
    const sizesEl = document.getElementById('p-sizes');
    const priceEl = document.getElementById('p-price');
    const chaptersEl = document.getElementById('p-chapters');

    const resolvedBrand = (meta && meta.brand && meta.brand !== 'MAISON P&H')
        ? meta.brand
        : (current.brand || meta?.brand || 'MAISON P&H');
    const resolvedVolume = (meta && meta.volume) || current.capacity || '100 ml';
    const resolvedConcentration = (meta && meta.concentration) || current.concentration || t('spotlight', 'authentic', 'Chính hãng');
    const resolvedFamily = current.fragranceFamily || meta?.categoryLabel || current.sku;
    const hasEditorial = Boolean(meta && meta.name && meta.italicPart);
    const dossier = current.dossier || null;
    const dossierNotes = dossier?.notes || {};
    const conciseDesc = current.shortDescription || (meta ? meta.description : '') || (dossier?.story || '');

    if (hasEditorial) {
        if (eyebrowEl) eyebrowEl.textContent = `${resolvedBrand} · ${meta.collection || resolvedFamily}`;
        if (titleEl) titleEl.innerHTML = `${escapeHtml(meta.name)}<br><i>${escapeHtml(meta.italicPart)}</i>`;
        if (subtitleEl) {
            subtitleEl.textContent = ((bagisto.locale || 'vi') === 'vi' && meta.subtitle)
                ? meta.subtitle
                : `${resolvedBrand} · ${resolvedConcentration}`;
        }
        if (descEl) descEl.textContent = conciseDesc;
    } else {
        const splitTitle = splitDisplayTitle(current.name);
        if (eyebrowEl) eyebrowEl.textContent = `${resolvedBrand} · ${resolvedFamily}`;
        if (titleEl) {
            titleEl.innerHTML = splitTitle.italic
                ? `${escapeHtml(splitTitle.main)}<br><i>${escapeHtml(splitTitle.italic)}</i>`
                : escapeHtml(splitTitle.main);
        }
        if (subtitleEl) subtitleEl.textContent = `${resolvedBrand} · ${resolvedConcentration}`;
        if (descEl) descEl.textContent = conciseDesc;
    }

    const effectiveNotes = {
        top: (meta?.notes?.top) || dossierNotes.top || '',
        heart: (meta?.notes?.heart) || dossierNotes.heart || '',
        base: (meta?.notes?.base) || dossierNotes.base || ''
    };

    if (notesEl) {
        const hasNotes = Boolean(effectiveNotes.top || effectiveNotes.heart || effectiveNotes.base);
        if (hasNotes) {
            notesEl.hidden = false;
            notesEl.innerHTML = `
                <span><b>${escapeHtml(t('pdp', 'noteTopShort', 'ĐẦU'))}</b> <em>${escapeHtml(effectiveNotes.top || '—')}</em></span>
                <span><b>${escapeHtml(t('pdp', 'noteHeartShort', 'GIỮA'))}</b> <em>${escapeHtml(effectiveNotes.heart || '—')}</em></span>
                <span><b>${escapeHtml(t('pdp', 'noteBaseShort', 'CUỐI'))}</b> <em>${escapeHtml(effectiveNotes.base || '—')}</em></span>
            `;
        } else {
            const specRows = [
                current.fragranceFamily ? `<span><b>${escapeHtml(t('pdp', 'specFamily', 'NHÓM HƯƠNG'))}</b> <em>${escapeHtml(current.fragranceFamily)}</em></span>` : '',
                current.concentration ? `<span><b>${escapeHtml(t('pdp', 'specConcentration', 'NỒNG ĐỘ'))}</b> <em>${escapeHtml(current.concentration)}</em></span>` : '',
                current.capacity ? `<span><b>${escapeHtml(t('pdp', 'specVolume', 'DUNG TÍCH'))}</b> <em>${escapeHtml(current.capacity)}</em></span>` : ''
            ].filter(Boolean);
            if (specRows.length > 0) {
                notesEl.hidden = false;
                notesEl.innerHTML = specRows.join('');
            } else {
                notesEl.hidden = true;
            }
        }
    }

    const basePrice = Number(current.price) || (meta ? meta.price : 0);
    const variants = [
        {
            productId: current.id,
            available: current.inStock,
            sku: current.sku,
            label: `${resolvedVolume} · ${resolvedConcentration}`,
            title: resolvedVolume,
            sub: resolvedConcentration,
            price: basePrice
        }
    ];

    if (current.decantProduct && current.decantProduct.id) {
        const decantTitle = t('pdp', 'decantTitle', 'Chiết 10 ml');
        const decantSub = t('pdp', 'decantSub', 'Ống thử chính hãng');
        variants.push({
            productId: current.decantProduct.id,
            available: true,
            sku: current.decantProduct.sku,
            label: `${decantTitle} · ${decantSub}`,
            title: decantTitle,
            sub: decantSub,
            price: Number(current.decantProduct.price)
        });
    }

    let selectedVariant = variants.find((v) => v.available) || variants[0];
    const addButton = document.getElementById('add');
    let qty = 1;

    if (sizesEl && priceEl) {
        sizesEl.innerHTML = variants.map((v, i) => `
            <button type="button" class="size ${v === selectedVariant ? 'selected' : ''}" data-variant-idx="${i}" ${v.available ? '' : 'disabled'}>
                ${v.title}
                <small>${v.sub}</small>
            </button>
        `).join('');
        priceEl.textContent = formatVND(selectedVariant.price);
        if (addButton) {
            addButton.disabled = !selectedVariant.available;
            addButton.querySelector('[data-order-label]').textContent = selectedVariant.available ? addButton.dataset.order : addButton.dataset.unavailable;
        }

        sizesEl.querySelectorAll('.size').forEach((btn) => {
            btn.addEventListener('click', () => {
                sizesEl.querySelectorAll('.size').forEach((b) => b.classList.remove('selected'));
                btn.classList.add('selected');
                selectedVariant = variants[Number(btn.dataset.variantIdx)];
                priceEl.textContent = formatVND(selectedVariant.price);
            });
        });
    }

    const qtyEl = document.getElementById('quantity');
    document.getElementById('plus')?.addEventListener('click', () => {
        qty += 1;
        if (qtyEl) qtyEl.textContent = qty;
    });
    document.getElementById('minus')?.addEventListener('click', () => {
        qty = Math.max(1, qty - 1);
        if (qtyEl) qtyEl.textContent = qty;
    });

    document.getElementById('add')?.addEventListener('click', async () => {
        if (!bagisto.cartStoreUrl || !selectedVariant.productId || !selectedVariant.available) {
            window.MaisonShell?.showToast(t('shell', 'toastUnavailable', 'Tạm thời chưa thể đặt sản phẩm này.'));
            return;
        }
        try {
            const res = await fetch(bagisto.cartStoreUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': bagisto.csrfToken
                },
                body: JSON.stringify({
                    product_id: selectedVariant.productId,
                    quantity: qty
                })
            });
            const data = await res.json();
            if (res.ok) {
                window.MaisonShell?.showToast(data.message || t('shell', 'toastAddedCart', 'Đã thêm :name vào giỏ hàng', { name: current.name }));
                await window.MaisonShell?.refreshCart?.();
                window.MaisonShell?.openCart?.();
            } else {
                window.MaisonShell?.showToast(data.message || t('shell', 'toastAddFailed', 'Không thể thêm sản phẩm vào giỏ hàng.'));
            }
        } catch {
            window.MaisonShell?.showToast(t('shell', 'toastCartNetworkError', 'Lỗi kết nối giỏ hàng, vui lòng thử lại.'));
        }
    });

    if (chaptersEl) {
        const useEditorialChapters = (bagisto.locale || 'vi') === 'vi' && Array.isArray(meta?.chapters);
        const chapters = useEditorialChapters ? meta.chapters : [
            {
                moment: t('pdp', 'chapter1Moment', 'VỪA XỊT'),
                title: t('pdp', 'chapter1Title', 'Khoảnh khắc mở đầu'),
                text: t('pdp', 'chapter1Text', 'Nốt hương đầu lan tỏa thanh sạch và tinh tế trên làn da.')
            },
            {
                moment: t('pdp', 'chapter2Moment', 'KHI DỊU XUỐNG'),
                title: t('pdp', 'chapter2Title', 'Chiều sâu tầng hương giữa'),
                text: t('pdp', 'chapter2Text', 'Hương thơm dịu lại, hòa quyện tự nhiên cùng nhịp thở.')
            },
            {
                moment: t('pdp', 'chapter3Moment', 'LỚP HƯƠNG CÒN LẠI'),
                title: t('pdp', 'chapter3Title', 'Dư âm bền bỉ'),
                text: t('pdp', 'chapter3Text', 'Lớp hương cuối lưu giữ trầm ấm suốt nhiều giờ.')
            }
        ];
        chaptersEl.innerHTML = chapters.map((ch, idx) => `
            <article class="reveal" style="--reveal-delay:${idx * 90}ms">
                <span class="number">0${idx + 1}</span>
                <p class="moment">${escapeHtml(ch.moment)}</p>
                <h3>${escapeHtml(ch.title)}</h3>
                <p>${escapeHtml(ch.text)}</p>
            </article>
        `).join('');
    }

    const dossierEl = document.getElementById('dossier');
    if (dossierEl && dossier) {
        const specsList = Array.isArray(dossier.specs) ? dossier.specs : [];
        const hasDossierNotes = Boolean(effectiveNotes.top || effectiveNotes.heart || effectiveNotes.base);
        const pyramidBlock = hasDossierNotes
            ? `
                <div class="dossier-pyramid reveal">
                    <p class="dossier-label">${escapeHtml(t('pdp', 'dossierPyramidLabel', 'KIM TỰ THÁP 3 TẦNG HƯƠNG'))}</p>
                    <div class="dossier-pyramid-list">
                        <div class="dossier-tier">
                            <span class="dossier-tier-num">01</span>
                            <span class="dossier-tier-name">${escapeHtml(t('spotlight', 'topNotes', 'Hương đầu'))}</span>
                            <span class="dossier-tier-notes">${escapeHtml(effectiveNotes.top || '—')}</span>
                        </div>
                        <div class="dossier-tier">
                            <span class="dossier-tier-num">02</span>
                            <span class="dossier-tier-name">${escapeHtml(t('spotlight', 'heartNotes', 'Hương giữa'))}</span>
                            <span class="dossier-tier-notes">${escapeHtml(effectiveNotes.heart || '—')}</span>
                        </div>
                        <div class="dossier-tier">
                            <span class="dossier-tier-num">03</span>
                            <span class="dossier-tier-name">${escapeHtml(t('spotlight', 'baseNotes', 'Hương cuối'))}</span>
                            <span class="dossier-tier-notes">${escapeHtml(effectiveNotes.base || '—')}</span>
                        </div>
                    </div>
                </div>
            `
            : '';

        const specsBlock = specsList.length
            ? `
                <div class="dossier-specs reveal" style="--reveal-delay:90ms">
                    <p class="dossier-label">${escapeHtml(t('pdp', 'dossierSpecsLabel', 'THÔNG SỐ KỸ THUẬT & HOÀN CẢNH SỬ DỤNG'))}</p>
                    <div class="dossier-specs-grid">
                        ${specsList.map((spec) => `
                            <div class="dossier-spec-item">
                                <span>${escapeHtml(spec.label)}</span>
                                <strong>${escapeHtml(spec.value)}</strong>
                            </div>
                        `).join('')}
                    </div>
                </div>
            `
            : '';

        dossierEl.innerHTML = `
            <div class="dossier-inner">
                <div class="dossier-header reveal">
                    <div>
                        <p class="eyebrow"><span></span> ${escapeHtml(t('pdp', 'dossierEyebrow', 'ATELIER DOSSIER · HỒ SƠ ĐIỀU HƯƠNG'))}</p>
                        <h2>${escapeHtml(t('pdp', 'dossierTitlePrefix', 'Câu chuyện & bản sắc của'))} <i>${escapeHtml(current.name)}</i></h2>
                    </div>
                    <span class="dossier-stamp">SKU · ${escapeHtml(current.sku)}</span>
                </div>
                <div class="dossier-grid">
                    <div class="dossier-story-card reveal">
                        <p class="dossier-label">${escapeHtml(t('pdp', 'dossierStoryLabel', 'CÂU CHUYỆN & CẢM HỨNG MÙI HƯƠNG'))}</p>
                        <blockquote class="dossier-quote">${escapeHtml(dossier.story || conciseDesc)}</blockquote>
                        <div class="dossier-ritual">
                            <p class="dossier-label">${escapeHtml(t('pdp', 'dossierRitualLabel', 'NGHI THỨC LƯU HƯƠNG & BẢO QUẢN'))}</p>
                            <p>${escapeHtml(dossier.usage || '')}</p>
                        </div>
                        <div class="dossier-guarantee">${escapeHtml(dossier.guarantee || '')}</div>
                    </div>
                    <div class="dossier-right">
                        ${pyramidBlock}
                        ${specsBlock}
                    </div>
                </div>
            </div>
        `;
    }

    const relatedEl = document.getElementById('related-shelf');
    if (relatedEl) {
        const others = catalog
            .filter((p) => p.sku !== current.sku)
            .sort((a, b) => (meta && a.category === meta.category ? -1 : 1))
            .slice(0, 3);

        relatedEl.innerHTML = others.map((p, idx) => {
            const relCutout = cutouts[p.sku] || '';
            const relTransparent = Boolean(p.transparent || relCutout);
            const relImg = p.transparent ? p.image : (relCutout || p.image);
            return `
            <a class="related-card reveal" style="--reveal-delay:${idx * 90}ms" href="${escapeHtml(p.url || (bagisto.searchUrl ? `${bagisto.searchUrl}?query=${encodeURIComponent(p.fullName)}` : '#'))}">
                <div class="related-thumb ${relTransparent ? '' : 'studio'}">
                    <img src="${escapeHtml(relImg)}" alt="${escapeHtml(p.fullName)}" loading="lazy">
                </div>
                <small>${escapeHtml(p.brand)}</small>
                <strong>${escapeHtml(p.fullName)}</strong>
                <span>${escapeHtml(formatVND(p.price))}</span>
            </a>
        `;
        }).join('');
    }

    window.MaisonShell?.observeReveals?.();
})();
