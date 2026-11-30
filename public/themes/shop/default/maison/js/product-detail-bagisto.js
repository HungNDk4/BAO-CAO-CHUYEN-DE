(function () {
    const catalog = window.MAISON_CATALOG || [];
    const bagisto = window.MAISON_BAGISTO || {};
    const current = bagisto.currentProduct || null;
    if (!current) return;

    const meta = catalog.find((p) => p.sku === current.sku) || null;
    const formatVND = window.MaisonShell ? window.MaisonShell.formatVND : (n) => Number(n).toLocaleString('vi-VN') + ' ₫';

    const bcCategory = document.getElementById('bc-category');
    const bcName = document.getElementById('bc-name');
    if (bcCategory && meta) bcCategory.textContent = meta.categoryLabel;
    if (bcName) bcName.textContent = meta ? meta.fullName : current.name;

    const bottleImg = meta && meta.transparent ? meta.image : (current.baseImage || (meta ? meta.image : ''));
    const boxImg = current.baseImage || (meta ? (meta.boxImage || meta.image) : '');
    const isTransparent = Boolean(meta && meta.transparent);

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
            heroBottle.alt = `${current.name} - ảnh chai`;
            stageInner.classList.toggle('studio-mode', !isTransparent);
        } else if (mode === 'box') {
            heroBottle.src = boxImg;
            heroBottle.alt = `${current.name} - chai và hộp`;
            stageInner.classList.add('studio-mode');
        } else if (mode === 'macro') {
            heroBottle.src = bottleImg;
            heroBottle.alt = `${current.name} - cận cảnh nhãn`;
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

    if (meta) {
        if (eyebrowEl) eyebrowEl.textContent = `${meta.brand} · ${meta.collection}`;
        if (titleEl) titleEl.innerHTML = `${meta.name}<br><i>${meta.italicPart}</i>`;
        if (subtitleEl) subtitleEl.textContent = meta.subtitle;
        if (descEl) descEl.textContent = current.shortDescription || meta.description;
        if (notesEl) {
            notesEl.innerHTML = `
                <span><b>ĐẦU</b> <em>${meta.notes.top}</em></span>
                <span><b>GIỮA</b> <em>${meta.notes.heart}</em></span>
                <span><b>CUỐI</b> <em>${meta.notes.base}</em></span>
            `;
        }
    } else {
        if (eyebrowEl) eyebrowEl.textContent = `MAISON P&H · ${current.sku}`;
        if (titleEl) titleEl.textContent = current.name;
        if (subtitleEl) subtitleEl.textContent = 'Tuyển chọn chính hãng tại Maison P&H.';
        if (descEl) descEl.textContent = current.shortDescription || current.description || '';
        if (notesEl) notesEl.hidden = true;
    }

    const basePrice = Number(current.price) || (meta ? meta.price : 0);
    const variants = [
        {
            productId: current.id,
            available: current.inStock,
            sku: current.sku,
            label: meta ? `${meta.volume} · ${meta.concentration}` : 'Bản tiêu chuẩn',
            title: meta ? meta.volume : 'Fullbox',
            sub: meta ? meta.concentration : 'Chính hãng',
            price: basePrice
        }
    ];

    if (current.decantProduct && current.decantProduct.id) {
        variants.push({
            productId: current.decantProduct.id,
            available: true,
            sku: current.decantProduct.sku,
            label: 'Chiết 10 ml · Ống thủy tinh',
            title: 'Chiết 10 ml',
            sub: 'Ống thử chính hãng',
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
            window.MaisonShell?.showToast('Tạm thời chưa thể đặt sản phẩm này.');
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
                window.MaisonShell?.showToast(data.message || `Đã thêm ${current.name} vào giỏ hàng`);
                await window.MaisonShell?.refreshCart?.();
                window.MaisonShell?.openCart?.();
            } else {
                window.MaisonShell?.showToast(data.message || 'Không thể thêm sản phẩm vào giỏ hàng.');
            }
        } catch {
            window.MaisonShell?.showToast('Lỗi kết nối giỏ hàng, vui lòng thử lại.');
        }
    });

    if (chaptersEl) {
        const chapters = meta?.chapters || [
            { moment: 'VỪA XỊT', title: 'Khoảnh khắc mở đầu', text: 'Nốt hương đầu lan tỏa thanh sạch và tinh tế trên làn da.' },
            { moment: 'KHI DỊU XUỐNG', title: 'Chiều sâu tầng hương giữa', text: 'Hương thơm dịu lại, hòa quyện tự nhiên cùng nhịp thở.' },
            { moment: 'LỚP HƯƠNG CÒN LẠI', title: 'Dư âm bền bỉ', text: 'Lớp hương cuối lưu giữ trầm ấm suốt nhiều giờ.' }
        ];
        chaptersEl.innerHTML = chapters.map((ch, idx) => `
            <article class="reveal" style="--reveal-delay:${idx * 90}ms">
                <span class="number">0${idx + 1}</span>
                <p class="moment">${ch.moment}</p>
                <h3>${ch.title}</h3>
                <p>${ch.text}</p>
            </article>
        `).join('');
    }

    const relatedEl = document.getElementById('related-shelf');
    if (relatedEl) {
        const others = catalog
            .filter((p) => p.sku !== current.sku)
            .sort((a, b) => (meta && a.category === meta.category ? -1 : 1))
            .slice(0, 3);

        relatedEl.innerHTML = others.map((p, idx) => `
            <a class="related-card reveal" style="--reveal-delay:${idx * 90}ms" href="${p.url || (bagisto.searchUrl ? `${bagisto.searchUrl}?query=${encodeURIComponent(p.fullName)}` : '#')}">
                <div class="related-thumb ${p.transparent ? '' : 'studio'}">
                    <img src="${p.image}" alt="${p.fullName}" loading="lazy">
                </div>
                <small>${p.brand}</small>
                <strong>${p.fullName}</strong>
                <span>${formatVND(p.price)}</span>
            </a>
        `).join('');
    }

    window.MaisonShell?.observeReveals?.();
})();
