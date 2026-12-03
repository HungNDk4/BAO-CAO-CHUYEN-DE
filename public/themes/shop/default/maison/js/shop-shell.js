(function () {
    document.addEventListener('click', async (event) => {
        const button = event.target.closest?.('[data-copy-voucher]');
        if (!button || button.disabled) return;

        const code = button.dataset.voucherCode;
        const label = button.textContent.trim();
        button.disabled = true;

        try {
            if (!navigator.clipboard?.writeText) throw new Error();
            await navigator.clipboard.writeText(code);
        } catch {
            const field = document.createElement('textarea');
            field.value = code;
            field.style.cssText = 'position:fixed;top:0;left:-9999px';
            document.body.append(field);
            let copied = false;
            try {
                field.select();
                copied = document.execCommand('copy');
            } catch {
                copied = false;
            } finally {
                field.remove();
            }
            if (!copied) {
                button.disabled = false;
                window.prompt(button.dataset.copyManual, code);
                button.focus({ preventScroll: true });
                return;
            }
        }

        button.textContent = button.dataset.copySuccess;
        setTimeout(() => {
            button.textContent = label;
            button.disabled = false;
        }, 1800);
    });

    const CART_KEY = 'maison_ph_cart_v1';
    const editorialList = window.MAISON_CATALOG || [];
    const bagisto = window.MAISON_BAGISTO || null;
    const i18n = bagisto?.i18n || {};
    const searchLocale = bagisto?.locale || 'vi';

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

    let catalog = editorialList;

    if (bagisto && Array.isArray(bagisto.dbItems)) {
        const editorialBySku = Object.fromEntries(editorialList.map((item) => [item.sku, item]));
        catalog = bagisto.dbItems.map((dbItem) => {
            const ed = editorialBySku[dbItem.sku] || {};
            return {
                ...ed,
                id: dbItem.id,
                inStock: dbItem.inStock,
                sku: dbItem.sku,
                fullName: dbItem.fullName || ed.fullName || dbItem.sku,
                url: dbItem.url,
                price: dbItem.price > 0 ? Number(dbItem.price) : (ed.price || 0),
                image: ed.transparent ? ed.image : (dbItem.image || ed.image || ''),
                transparent: Boolean(ed.transparent),
                category: dbItem.category,
                categoryKeys: dbItem.categoryKeys,
                categoryLabel: dbItem.categoryLabel || ed.categoryLabel || t('categories', 'curated', 'Tuyển chọn'),
                brand: ed.brand || dbItem.brand || 'MAISON P&H',
                concentration: ed.concentration || dbItem.concentration || '',
                volume: ed.volume || dbItem.volume || '',
                fragranceFamily: dbItem.fragranceFamily || '',
                hoverNote: ed.hoverNote || dbItem.shortDescription || t('shell', 'defaultHoverNote', 'Tuyển chọn chính hãng tại Maison P&H.'),
                moods: dbItem.moods || [],
                notes: (searchLocale !== 'vi' && dbItem.notes && (dbItem.notes.top || dbItem.notes.heart || dbItem.notes.base))
                    ? dbItem.notes
                    : ((ed.notes && (ed.notes.top || ed.notes.heart || ed.notes.base))
                        ? ed.notes
                        : (dbItem.notes || { top: '', heart: '', base: '' }))
            };
        });
        window.MAISON_CATALOG = catalog;
    } else if (bagisto && bagisto.products) {
        catalog.forEach((item) => {
            const dbItem = bagisto.products[item.sku];
            if (dbItem) {
                item.id = dbItem.id;
                item.inStock = dbItem.inStock;
                item.url = dbItem.url;
                if (dbItem.price > 0) item.price = Number(dbItem.price);
                if (dbItem.name) item.fullName = dbItem.name;
            } else if (bagisto.searchUrl) {
                item.url = `${bagisto.searchUrl}?query=${encodeURIComponent(item.fullName)}`;
            }
        });
    }

    function formatVND(amount) {
        return Number(amount).toLocaleString('vi-VN') + ' ₫';
    }

    function getCart() {
        try {
            const raw = localStorage.getItem(CART_KEY);
            return raw ? JSON.parse(raw) : [];
        } catch {
            return [];
        }
    }

    function saveCart(items) {
        localStorage.setItem(CART_KEY, JSON.stringify(items));
        renderCart();
    }

    async function addToCart(sku, variantLabel, unitPrice, qty = 1) {
        const product = catalog.find((p) => p.sku === sku);
        if (!product) return;

        if (bagisto && bagisto.cartStoreUrl) {
            if (!product.id || product.inStock === false) {
                showToast(t('shell', 'toastUnavailable', 'Tạm thời chưa thể đặt sản phẩm này.'));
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
                        product_id: product.id,
                        quantity: qty
                    })
                });
                const data = await res.json();
                if (res.ok) {
                    showToast(data.message || t('shell', 'toastAddedCart', 'Đã thêm :name vào giỏ hàng', { name: product.fullName }));
                    await renderBagistoCart();
                    return;
                }
                showToast(data.message || t('shell', 'toastAddFailed', 'Không thể thêm sản phẩm vào giỏ hàng.'));
                return;
            } catch {
                showToast(t('shell', 'toastCartNetworkError', 'Lỗi kết nối giỏ hàng, vui lòng thử lại.'));
                return;
            }
        }

        const items = getCart();
        const existing = items.find((i) => i.sku === sku && i.variant === variantLabel);
        if (existing) {
            existing.qty += qty;
        } else {
            items.push({
                sku,
                variant: variantLabel,
                price: unitPrice,
                qty
            });
        }
        saveCart(items);
        showToast(t('shell', 'toastAddedBagVariant', 'Đã thêm :name (:variant) vào túi', { name: product.fullName, variant: variantLabel }));
    }

    let toastTimer;
    function showToast(message) {
        const toast = document.getElementById('toast');
        if (!toast) return;
        toast.textContent = message;
        toast.classList.add('show');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => toast.classList.remove('show'), 2600);
    }

    async function renderBagistoCart() {
        if (!bagisto || !bagisto.cartIndexUrl) return;
        try {
            const res = await fetch(bagisto.cartIndexUrl, { headers: { 'Accept': 'application/json' } });
            const json = await res.json();
            const cart = json.data;
            const items = cart?.items || [];
            const totalQty = cart?.items_qty || items.reduce((s, i) => s + Number(i.quantity || 0), 0);
            const subtotal = Number(cart?.sub_total || 0);

            document.querySelectorAll('.bag-count').forEach((el) => {
                el.textContent = totalQty;
            });

            const container = document.getElementById('cart-items');
            const totalEl = document.getElementById('cart-subtotal');
            const shipTextEl = document.getElementById('cart-shipping-text');
            const shipFillEl = document.getElementById('cart-shipping-fill');
            if (!container || !totalEl) return;

            updateShippingBanner(shipTextEl, shipFillEl, subtotal);
            updateGiftBanner(subtotal);

            totalEl.textContent = cart?.formatted_sub_total || formatVND(subtotal);

            if (items.length === 0) {
                container.innerHTML = `
                    <div class="cart-empty">
                        <p>${t('cart', 'emptyTitle', 'Túi hương của bạn đang trống.')}</p>
                        <span>${t('cart', 'emptySubtitle', 'Hãy chọn một mùi hương từ tủ nước hoa để bắt đầu.')}</span>
                    </div>
                `;
                return;
            }

            container.innerHTML = items.map((item) => {
                const matched = catalog.find((c) => c.sku === item.sku);
                const imgSrc = matched?.image || item.base_image?.small_image_url || '';
                const rawKey = item.product_url_key || '';
                const fallbackUrl = rawKey ? (rawKey.startsWith('/') || rawKey.startsWith('http') ? rawKey : `/${rawKey}`) : '#';
                const url = matched?.url || fallbackUrl;
                return `
                    <div class="cart-item" data-cart-row="${item.id}">
                        <div class="cart-item-img ${matched?.transparent ? '' : 'studio'}">
                            <img src="${imgSrc}" alt="${item.name}">
                        </div>
                        <div class="cart-item-meta">
                            <small>${matched?.brand || 'MAISON P&H'}</small>
                            <strong><a href="${url}">${item.name}</a></strong>
                            <span>${item.formatted_price || formatVND(item.price)}</span>
                            <div class="cart-item-qty">
                                <button type="button" data-bg-dec="${item.id}" data-qty="${item.quantity}" aria-label="${t('cart', 'decreaseAria', 'Giảm')}">−</button>
                                <span data-bg-qty="${item.id}">${item.quantity}</span>
                                <button type="button" data-bg-inc="${item.id}" data-qty="${item.quantity}" aria-label="${t('cart', 'increaseAria', 'Tăng')}">+</button>
                            </div>
                        </div>
                        <div class="cart-item-price">
                            <strong>${item.formatted_total || formatVND(item.total)}</strong>
                            <button type="button" class="cart-item-remove" data-bg-remove="${item.id}">${t('cart', 'remove', 'Xóa')}</button>
                        </div>
                    </div>
                `;
            }).join('');

            container.querySelectorAll('[data-bg-dec]').forEach((btn) => {
                btn.addEventListener('click', () => enqueueCartDelta(btn.dataset.bgDec, -1, Number(btn.dataset.qty)));
            });

            container.querySelectorAll('[data-bg-inc]').forEach((btn) => {
                btn.addEventListener('click', () => enqueueCartDelta(btn.dataset.bgInc, 1, Number(btn.dataset.qty)));
            });

            container.querySelectorAll('[data-bg-remove]').forEach((btn) => {
                btn.addEventListener('click', () => enqueueCartRemove(btn.dataset.bgRemove));
            });
        } catch {
            // Keep UI quiet on network hiccup
        }
    }

    const cartItemQueues = new Map();
    const pendingQtyByItem = new Map();
    const pendingOpsByItem = new Map();

    function updateShippingBanner(shipTextEl, shipFillEl, subtotal) {
        if (!shipTextEl || !shipFillEl) return;
        const info = bagisto?.shippingInfo || {
            freeShippingThreshold: null,
            flatRateActive: false,
            flatRate: 0,
            flatRateType: 'per_order',
            flatRateTitle: t('shipping', 'standardTitle', 'Giao hàng tiêu chuẩn')
        };
        const threshold = info.freeShippingThreshold;

        if (threshold === null || threshold === undefined) {
            if (info.flatRateActive && info.flatRate > 0) {
                const suffix = info.flatRateType === 'per_unit'
                    ? t('shipping', 'perUnit', ' / sản phẩm')
                    : t('shipping', 'perOrder', ' / đơn');
                shipTextEl.textContent = `${info.flatRateTitle}: ${formatVND(info.flatRate)}${suffix}`;
            } else {
                shipTextEl.textContent = t('shipping', 'calculatedAtCheckout', 'Phí vận chuyển được tính theo phương thức giao hàng khi thanh toán');
            }
            shipFillEl.style.width = '0%';
            return;
        }

        if (threshold === 0 || subtotal >= threshold) {
            shipTextEl.innerHTML = `${t('shipping', 'unlockedPrefix', 'Bạn đã đạt điều kiện')} <strong>${t('shipping', 'unlockedStrong', 'Miễn phí vận chuyển toàn quốc')}</strong>`;
            shipFillEl.style.width = '100%';
        } else if (subtotal === 0) {
            shipTextEl.textContent = t('shipping', 'freeThreshold', 'Miễn phí giao hàng toàn quốc cho đơn từ :amount', { amount: formatVND(threshold) });
            shipFillEl.style.width = '0%';
        } else {
            const remain = threshold - subtotal;
            shipTextEl.innerHTML = `${t('shipping', 'remainPrefix', 'Thêm')} <strong>${formatVND(remain)}</strong> ${t('shipping', 'remainSuffix', 'để được miễn phí vận chuyển')}`;
            shipFillEl.style.width = Math.min(100, Math.round((subtotal / threshold) * 100)) + '%';
        }
    }

    const DEFAULT_GIFT_TIERS = [
        {
            minAmount: 1,
            badge: 'Mốc 1 · Mọi đơn hàng',
            title: 'Quà Tặng Khởi Đầu Atelier',
            items: ['Thiệp viết tay Maison P&H', '1 Ống thử Vial 2ml chính hãng', 'Túi Tote vải Atelier cao cấp']
        },
        {
            minAmount: 2500000,
            badge: 'Mốc 2 · Từ 2.500.000 ₫',
            title: 'Quà Tặng Tinh Tuyển',
            items: ['Thiệp viết tay + Túi Tote vải Atelier', '2 Ống thử Vial 2ml chính hãng', 'Hộp quà Signature chống sốc 2 lớp']
        },
        {
            minAmount: 5000000,
            badge: 'Mốc 3 · Từ 5.000.000 ₫',
            title: 'Quà Tặng Điều Hương',
            items: ['Thiệp viết tay + Túi Tote + Hộp quà Signature', '1 Ống chiết 5ml vỏ nhôm du lịch (Niche)', '2 Ống thử Vial 2ml chính hãng']
        },
        {
            minAmount: 10000000,
            badge: 'Mốc 4 · Từ 10.000.000 ₫',
            title: 'Đặc Quyền Noir Privé',
            items: ['Thiệp viết tay + Túi Tote + Hộp quà Signature', '1 Chai chiết 10ml cao cấp (Santal 33 / Aventus)', 'Bộ 3 Ống thử Vial 2ml chính hãng']
        }
    ];

    function updateGiftBanner(subtotal) {
        const drawer = document.getElementById('cart-drawer');
        const shipBar = drawer?.querySelector('.cart-shipping-bar');
        if (!drawer || !shipBar) return;

        let box = document.getElementById('cart-gift-box');
        if (!box) {
            box = document.createElement('div');
            box.id = 'cart-gift-box';
            box.className = 'cart-gift-banner';
            shipBar.insertAdjacentElement('afterend', box);
        }

        const tiers = (bagisto && Array.isArray(bagisto.giftTiers) && bagisto.giftTiers.length)
            ? bagisto.giftTiers
            : DEFAULT_GIFT_TIERS;

        let activeTier = null;
        let nextTier = tiers[0] || null;
        if (subtotal > 0) {
            for (let i = 0; i < tiers.length; i += 1) {
                if (subtotal >= tiers[i].minAmount) {
                    activeTier = tiers[i];
                    nextTier = tiers[i + 1] || null;
                }
            }
        }

        box.textContent = '';

        const head = document.createElement('div');
        head.className = 'cart-gift-head';
        const label = document.createElement('span');
        label.textContent = activeTier
            ? t('gifts', 'unlocked', '✦ Đã mở khóa: :title', { title: activeTier.title })
            : t('gifts', 'defaultHeading', '✦ Quà tặng kèm mọi đơn hàng');
        head.appendChild(label);
        if (activeTier?.badge) {
            const badge = document.createElement('small');
            badge.textContent = activeTier.badge;
            head.appendChild(badge);
        }
        box.appendChild(head);

        const list = document.createElement('p');
        list.className = 'cart-gift-items';
        const showTier = activeTier || tiers[0];
        list.textContent = showTier ? showTier.items.join(' · ') : '';
        box.appendChild(list);

        if (subtotal > 0 && nextTier) {
            const remain = Math.max(0, nextTier.minAmount - subtotal);
            const hint = document.createElement('p');
            hint.className = 'cart-gift-next';
            hint.textContent = t('gifts', 'upgradeHint', 'Thêm :amount để nâng cấp lên :title', {
                amount: formatVND(remain),
                title: nextTier.title
            });
            box.appendChild(hint);
        }
    }

    function enqueueCartTask(id, taskFn) {
        const key = String(id);
        pendingOpsByItem.set(key, (pendingOpsByItem.get(key) || 0) + 1);
        const prev = cartItemQueues.get(key) || Promise.resolve();
        const next = prev.then(taskFn).catch(() => {}).finally(() => {
            const left = (pendingOpsByItem.get(key) || 1) - 1;
            if (left <= 0) {
                pendingOpsByItem.delete(key);
                pendingQtyByItem.delete(key);
                cartItemQueues.delete(key);
                renderBagistoCart();
            } else {
                pendingOpsByItem.set(key, left);
            }
        });
        cartItemQueues.set(key, next);
    }

    function enqueueCartDelta(id, delta, baseQty) {
        const key = String(id);
        const current = pendingQtyByItem.has(key) ? pendingQtyByItem.get(key) : baseQty;
        const targetQty = Math.max(0, current + delta);
        pendingQtyByItem.set(key, targetQty);

        const qtySpan = document.querySelector(`[data-bg-qty="${key}"]`);
        if (qtySpan && targetQty > 0) {
            qtySpan.textContent = targetQty;
        }

        enqueueCartTask(key, async () => {
            if (targetQty <= 0) {
                const res = await fetch(bagisto.cartDestroyUrl, {
                    method: 'DELETE',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': bagisto.csrfToken },
                    body: JSON.stringify({ cart_item_id: key })
                });
                const data = await res.json().catch(() => null);
                if (!res.ok) {
                    showToast(data?.message || t('shell', 'toastRemoveFailed', 'Không thể xóa sản phẩm khỏi giỏ hàng.'));
                }
                return;
            }

            const res = await fetch(bagisto.cartUpdateUrl, {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': bagisto.csrfToken },
                body: JSON.stringify({ qty: { [key]: targetQty } })
            });
            const data = await res.json().catch(() => null);
            if (!res.ok) {
                showToast(data?.message || t('shell', 'toastQtyExceeded', 'Số lượng yêu cầu vượt quá tồn kho hiện có.'));
            }
        });
    }

    function enqueueCartRemove(id) {
        const key = String(id);
        pendingQtyByItem.set(key, 0);
        enqueueCartTask(key, async () => {
            const res = await fetch(bagisto.cartDestroyUrl, {
                method: 'DELETE',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': bagisto.csrfToken },
                body: JSON.stringify({ cart_item_id: key })
            });
            const data = await res.json().catch(() => null);
            if (!res.ok) {
                showToast(data?.message || t('shell', 'toastRemoveFailed', 'Không thể xóa sản phẩm khỏi giỏ hàng.'));
            }
        });
    }

    function renderCart() {
        if (bagisto && bagisto.cartIndexUrl) {
            renderBagistoCart();
            return;
        }
        const items = getCart();
        const totalQty = items.reduce((sum, i) => sum + i.qty, 0);
        const subtotal = items.reduce((sum, i) => sum + i.price * i.qty, 0);

        document.querySelectorAll('.bag-count').forEach((el) => {
            el.textContent = totalQty;
        });

        const container = document.getElementById('cart-items');
        const totalEl = document.getElementById('cart-subtotal');
        const shipTextEl = document.getElementById('cart-shipping-text');
        const shipFillEl = document.getElementById('cart-shipping-fill');
        if (!container || !totalEl) return;

        updateShippingBanner(shipTextEl, shipFillEl, subtotal);

        totalEl.textContent = formatVND(subtotal);

        if (items.length === 0) {
            container.innerHTML = `
                <div class="cart-empty">
                    <p>${t('cart', 'emptyTitle', 'Túi hương của bạn đang trống.')}</p>
                    <span>${t('cart', 'emptySubtitle', 'Hãy chọn một mùi hương từ tủ nước hoa để bắt đầu.')}</span>
                </div>
            `;
            return;
        }

        container.innerHTML = items.map((item, idx) => {
            const p = catalog.find((c) => c.sku === item.sku);
            if (!p) return '';
            return `
                <div class="cart-item">
                    <div class="cart-item-img ${p.transparent ? '' : 'studio'}">
                        <img src="${p.image}" alt="${p.fullName}">
                    </div>
                    <div class="cart-item-meta">
                        <small>${p.brand}</small>
                        <strong><a href="product-detail-demo.html?sku=${p.sku}">${p.fullName}</a></strong>
                        <span>${item.variant}</span>
                        <div class="cart-item-qty">
                            <button type="button" data-cart-dec="${idx}" aria-label="${t('cart', 'decreaseAria', 'Giảm')}">−</button>
                            <span>${item.qty}</span>
                            <button type="button" data-cart-inc="${idx}" aria-label="${t('cart', 'increaseAria', 'Tăng')}">+</button>
                        </div>
                    </div>
                    <div class="cart-item-price">
                        <strong>${formatVND(item.price * item.qty)}</strong>
                        <button type="button" class="cart-item-remove" data-cart-remove="${idx}">${t('cart', 'remove', 'Xóa')}</button>
                    </div>
                </div>
            `;
        }).join('');

        container.querySelectorAll('[data-cart-dec]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const idx = Number(btn.dataset.cartDec);
                const next = getCart();
                if (next[idx].qty > 1) {
                    next[idx].qty -= 1;
                } else {
                    next.splice(idx, 1);
                }
                saveCart(next);
            });
        });

        container.querySelectorAll('[data-cart-inc]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const idx = Number(btn.dataset.cartInc);
                const next = getCart();
                next[idx].qty += 1;
                saveCart(next);
            });
        });

        container.querySelectorAll('[data-cart-remove]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const idx = Number(btn.dataset.cartRemove);
                const next = getCart();
                next.splice(idx, 1);
                saveCart(next);
            });
        });
    }

    function openCart() {
        document.getElementById('cart-backdrop')?.classList.add('open');
        document.getElementById('cart-drawer')?.classList.add('open');
    }

    function closeCart() {
        document.getElementById('cart-backdrop')?.classList.remove('open');
        document.getElementById('cart-drawer')?.classList.remove('open');
    }

    function renderSearchOverlay(query = '') {
        const grid = document.getElementById('overlay-search-results');
        if (!grid) return;
        const term = query.trim().toLocaleLowerCase(searchLocale);
        const matches = catalog.filter((p) => {
            if (!term) return true;
            const hay = `${p.fullName} ${p.brand || ''} ${p.categoryLabel || ''} ${(p.moods || []).join(' ')} ${p.notes?.top || ''} ${p.notes?.heart || ''} ${p.notes?.base || ''}`.toLocaleLowerCase(searchLocale);
            return hay.includes(term);
        }).slice(0, 12);

        if (matches.length === 0) {
            const emptyMsg = document.createElement('p');
            emptyMsg.style.color = 'var(--text-muted)';
            emptyMsg.style.gridColumn = '1 / -1';
            emptyMsg.textContent = t('search', 'empty', 'Không tìm thấy chai nước hoa phù hợp với ":query".', { query });
            grid.replaceChildren(emptyMsg);
            return;
        }

        grid.innerHTML = matches.map((p) => `
            <a class="search-result-card" href="${p.url || `product-detail-demo.html?sku=${p.sku}`}">
                <div class="search-result-thumb ${p.transparent ? '' : 'studio'}">
                    <img src="${p.image}" alt="${p.fullName}">
                </div>
                <div class="search-result-info">
                    <small>${p.brand || 'MAISON P&H'}${p.volume ? ` · ${p.volume}` : ''}</small>
                    <strong>${p.fullName}</strong>
                    <span>${formatVND(p.price)}</span>
                </div>
            </a>
        `).join('');
    }

    function openSearch() {
        const overlay = document.getElementById('search-overlay');
        if (!overlay) return;
        overlay.classList.add('open');
        renderSearchOverlay(document.getElementById('overlay-search-input')?.value || '');
        setTimeout(() => document.getElementById('overlay-search-input')?.focus(), 80);
    }

    function closeSearch() {
        document.getElementById('search-overlay')?.classList.remove('open');
    }

    function initShell() {
        const header = document.querySelector('.maison-header');
        if (header) {
            window.addEventListener('scroll', () => {
                header.classList.toggle('scrolled', window.scrollY > 24);
            }, { passive: true });
        }

        const menuBtn = document.getElementById('mobile-menu-btn');
        const navLinks = document.getElementById('nav-links');
        function setMenuOpen(open) {
            navLinks?.classList.toggle('mobile-open', open);
            menuBtn?.setAttribute('aria-expanded', String(open));
        }
        menuBtn?.addEventListener('click', () => setMenuOpen(menuBtn.getAttribute('aria-expanded') !== 'true'));
        navLinks?.addEventListener('click', event => {
            if (event.target.closest('a')) setMenuOpen(false);
        });
        document.addEventListener('click', event => {
            if (!navLinks?.contains(event.target) && !menuBtn?.contains(event.target)) setMenuOpen(false);
        });
        document.addEventListener('keydown', event => {
            if (event.key === 'Escape' && menuBtn?.getAttribute('aria-expanded') === 'true') {
                setMenuOpen(false);
                menuBtn.focus();
            }
        });
        window.matchMedia('(max-width: 980px)').addEventListener('change', () => setMenuOpen(false));

        document.querySelectorAll('[data-user-menu]').forEach((wrap) => {
            const toggle = wrap.querySelector('[data-user-menu-toggle]');
            const dropdown = wrap.querySelector('.user-dropdown');
            if (!toggle || !dropdown) return;

            toggle.addEventListener('click', (e) => {
                e.stopPropagation();
                const isOpen = !dropdown.hidden;
                dropdown.hidden = isOpen;
                toggle.setAttribute('aria-expanded', String(!isOpen));
            });

            document.addEventListener('click', (e) => {
                if (!wrap.contains(e.target)) {
                    dropdown.hidden = true;
                    toggle.setAttribute('aria-expanded', 'false');
                }
            });

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    dropdown.hidden = true;
                    toggle.setAttribute('aria-expanded', 'false');
                }
            });
        });

        document.querySelectorAll('[data-open-search]').forEach((btn) => {
            btn.addEventListener('click', openSearch);
        });
        document.getElementById('close-search-overlay')?.addEventListener('click', closeSearch);

        const overlayInput = document.getElementById('overlay-search-input');
        overlayInput?.addEventListener('input', () => renderSearchOverlay(overlayInput.value));
        overlayInput?.addEventListener('keydown', (e) => {
            if (e.key !== 'Enter') return;
            e.preventDefault();
            if (!bagisto || !bagisto.searchUrl) return;
            const term = overlayInput.value.trim();
            window.location.href = term
                ? `${bagisto.searchUrl}?query=${encodeURIComponent(term)}`
                : bagisto.searchUrl;
        });

        document.querySelectorAll('[data-quick-query]').forEach((btn) => {
            btn.addEventListener('click', () => {
                if (overlayInput) {
                    overlayInput.value = btn.dataset.quickQuery;
                    renderSearchOverlay(overlayInput.value);
                }
            });
        });

        document.querySelectorAll('[data-open-cart]').forEach((btn) => {
            btn.addEventListener('click', openCart);
        });
        document.getElementById('close-cart')?.addEventListener('click', closeCart);
        document.getElementById('cart-backdrop')?.addEventListener('click', closeCart);
        document.getElementById('cart-checkout-btn')?.addEventListener('click', () => {
            if (bagisto && bagisto.checkoutUrl) {
                window.location.href = bagisto.checkoutUrl;
                return;
            }
            const items = getCart();
            if (items.length === 0) {
                showToast(t('shell', 'toastCheckoutEmpty', 'Hãy thêm ít nhất một chai nước hoa trước khi thanh toán.'));
                return;
            }
            showToast(t('shell', 'toastCheckoutDemo', 'Đơn hàng demo đã sẵn sàng — sẽ nối vào /checkout/onepage của Bagisto.'));
        });

        document.addEventListener('keydown', (e) => {
            if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
                e.preventDefault();
                openSearch();
            }
            if (e.key === 'Escape') {
                closeSearch();
                closeCart();
            }
        });

        const newsletterForm = document.getElementById('footer-newsletter-form');
        newsletterForm?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const emailInput = newsletterForm.querySelector('input[type="email"]');
            const email = emailInput?.value.trim();
            if (!email) return;

            if (bagisto && bagisto.subscriptionUrl) {
                try {
                    const res = await fetch(bagisto.subscriptionUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': bagisto.csrfToken
                        },
                        body: new URLSearchParams({
                            email,
                            _token: bagisto.csrfToken
                        })
                    });
                    const data = await res.json().catch(() => null);
                    if (res.ok && data) {
                        showToast(data.message || t('shell', 'toastNewsletterSubscribed', 'Đã đăng ký nhận bản tin Maison P&H cho :email', { email }));
                        if (data.ok) {
                            emailInput.value = '';
                        }
                        return;
                    }
                    showToast(data?.message || t('shell', 'toastNewsletterInvalid', 'Email không hợp lệ hoặc không thể đăng ký lúc này.'));
                    return;
                } catch {
                    showToast(t('shell', 'toastConnectionError', 'Lỗi kết nối, vui lòng thử lại.'));
                    return;
                }
            }

            showToast(t('shell', 'toastNewsletterDemo', 'Đã ghi nhận thư mời bộ sưu tập mới cho :email', { email }));
            emailInput.value = '';
        });

        observeReveals();
        renderCart();
    }

    let revealObserver;
    function revealVisibleOrPassed() {
        const vh = window.innerHeight || document.documentElement.clientHeight;
        document.querySelectorAll('.reveal:not(.is-visible)').forEach((el) => {
            const rect = el.getBoundingClientRect();
            if (rect.top <= vh + 120) {
                el.classList.add('is-visible');
                revealObserver?.unobserve(el);
            }
        });
    }

    let scrollRevealBound = false;
    function observeReveals() {
        const targets = document.querySelectorAll('.reveal:not(.is-visible)');
        if (!targets.length) return;

        if (!('IntersectionObserver' in window) || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            targets.forEach((el) => el.classList.add('is-visible'));
            return;
        }

        if (!revealObserver) {
            revealObserver = new IntersectionObserver((entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting || entry.boundingClientRect.top <= window.innerHeight + 120) {
                        entry.target.classList.add('is-visible');
                        revealObserver.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.01, rootMargin: '100px 0px 100px 0px' });
        }

        targets.forEach((el) => revealObserver.observe(el));
        revealVisibleOrPassed();

        if (!scrollRevealBound) {
            scrollRevealBound = true;
            window.addEventListener('scroll', revealVisibleOrPassed, { passive: true });
        }
    }

    window.MaisonShell = {
        formatVND,
        addToCart,
        openCart,
        openSearch,
        showToast,
        observeReveals,
        refreshCart: renderCart
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initShell);
    } else {
        initShell();
    }
})();
