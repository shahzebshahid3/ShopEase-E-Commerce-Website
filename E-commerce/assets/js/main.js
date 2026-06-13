// ============================================================
// ShopEase AI — Main JavaScript Engine
// ============================================================

const SITE_URL = document.getElementById('siteUrl')?.value || '';
const CSRF     = document.getElementById('csrfToken')?.value || '';

// ============================================================
// THEME MANAGEMENT
// ============================================================
const ThemeManager = {
    init() {
        const saved = localStorage.getItem('shopease_theme') || 'dark';
        this.apply(saved);
        document.getElementById('themeToggle')?.addEventListener('click', () => {
            const curr = document.documentElement.getAttribute('data-theme');
            this.apply(curr === 'dark' ? 'light' : 'dark');
        });
    },
    apply(theme) {
        document.documentElement.setAttribute('data-theme', theme);
        localStorage.setItem('shopease_theme', theme);
        const darkOpt  = document.getElementById('darkOpt');
        const lightOpt = document.getElementById('lightOpt');
        if (darkOpt)  darkOpt.classList.toggle('active',  theme === 'dark');
        if (lightOpt) lightOpt.classList.toggle('active', theme === 'light');
    }
};

// ============================================================
// TOAST NOTIFICATIONS
// ============================================================
const Toast = {
    show(message, type = 'info', duration = 3500) {
        const icons = { success: 'fa-check-circle', error: 'fa-times-circle', warning: 'fa-exclamation-triangle', info: 'fa-info-circle' };
        const container = document.getElementById('toastContainer');
        const toast = document.createElement('div');
        toast.className = `toast ${type}`;
        toast.innerHTML = `
            <i class="fas ${icons[type] || icons.info} toast-icon"></i>
            <span class="toast-text">${message}</span>
            <button class="toast-close" onclick="this.closest('.toast').remove()"><i class="fas fa-times"></i></button>
        `;
        container.appendChild(toast);
        setTimeout(() => {
            toast.classList.add('removing');
            setTimeout(() => toast.remove(), 300);
        }, duration);
    }
};

// ============================================================
// LIVE SEARCH
// ============================================================
const SearchManager = {
    input: null, dropdown: null, timer: null,
    init() {
        this.input    = document.getElementById('navSearch');
        this.dropdown = document.getElementById('searchDropdown');
        if (!this.input) return;
        this.input.addEventListener('input', () => {
            clearTimeout(this.timer);
            const q = this.input.value.trim();
            if (q.length < 2) { this.close(); return; }
            this.timer = setTimeout(() => this.search(q), 280);
        });
        document.addEventListener('click', e => {
            if (!e.target.closest('#searchContainer')) this.close();
        });
        document.getElementById('searchBtn')?.addEventListener('click', () => {
            const q = this.input.value.trim();
            if (q) window.location.href = `${SITE_URL}/shop.php?q=${encodeURIComponent(q)}`;
        });
        this.input.addEventListener('keypress', e => {
            if (e.key === 'Enter') {
                const q = this.input.value.trim();
                if (q) window.location.href = `${SITE_URL}/shop.php?q=${encodeURIComponent(q)}`;
            }
        });
    },
    async search(q) {
        try {
            const res  = await fetch(`${SITE_URL}/api/search.php?q=${encodeURIComponent(q)}`);
            const data = await res.json();
            this.render(data.products || [], q);
        } catch { this.close(); }
    },
    render(products, q) {
        if (!products.length) {
            this.dropdown.innerHTML = `<div class="search-no-result"><i class="fas fa-search" style="margin-right:6px"></i>No results for "<strong>${q}</strong>"</div>`;
            this.open();
            return;
        }
        this.dropdown.innerHTML = products.slice(0, 6).map(p => `
            <a href="${SITE_URL}/product.php?id=${p.id}" class="search-result-item">
                <img src="${p.thumbnail}" class="search-result-img" alt="${p.name}" onerror="this.src='https://via.placeholder.com/44'">
                <div>
                    <div class="search-result-name">${p.name}</div>
                    <div class="search-result-price">${p.sale_price ? formatPrice(p.sale_price) : formatPrice(p.price)}</div>
                </div>
            </a>
        `).join('') + `<a href="${SITE_URL}/shop.php?q=${encodeURIComponent(q)}" class="search-result-item" style="justify-content:center;color:var(--primary);font-size:.875rem;font-weight:600;border-top:1px solid var(--border)">View all results <i class="fas fa-arrow-right" style="margin-left:4px"></i></a>`;
        this.open();
    },
    open()  { this.dropdown.classList.add('open'); },
    close() { this.dropdown.classList.remove('open'); }
};

// ============================================================
// CART MANAGER
// ============================================================
const Cart = {
    async addItem(productId, qty = 1, btn = null) {
        if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>'; }
        try {
            const res  = await fetch(`${SITE_URL}/api/cart.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'add', product_id: productId, quantity: qty, csrf: CSRF })
            });
            const data = await res.json();
            if (data.success) {
                Toast.show('Item added to cart! 🛒', 'success');
                this.updateBadge(data.cart_count);
                this.animateBadge();
            } else {
                Toast.show(data.message || 'Failed to add item', 'error');
            }
        } catch { Toast.show('Network error. Try again.', 'error'); }
        finally {
            if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fas fa-shopping-cart"></i> Add to Cart'; }
        }
    },
    async removeItem(productId) {
        const res  = await fetch(`${SITE_URL}/api/cart.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'remove', product_id: productId, csrf: CSRF })
        });
        const data = await res.json();
        if (data.success) {
            document.getElementById(`cart-row-${productId}`)?.remove();
            this.updateBadge(data.cart_count);
            this.updateTotals(data);
            Toast.show('Item removed from cart', 'info');
        }
    },
    async updateQty(productId, qty) {
        const res  = await fetch(`${SITE_URL}/api/cart.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'update', product_id: productId, quantity: qty, csrf: CSRF })
        });
        const data = await res.json();
        if (data.success) {
            this.updateBadge(data.cart_count);
            this.updateTotals(data);
        }
    },
    updateBadge(count) {
        const badge = document.getElementById('cartBadge');
        if (badge) { badge.textContent = count; badge.style.display = count > 0 ? 'flex' : 'none'; }
    },
    animateBadge() {
        const badge = document.getElementById('cartBadge');
        if (badge) { badge.style.transform = 'scale(1.5)'; setTimeout(() => badge.style.transform = '', 300); }
    },
    updateTotals(data) {
        if (data.subtotal !== undefined) {
            const el = document.getElementById('cartSubtotal');
            if (el) el.textContent = formatPrice(data.subtotal);
        }
        if (data.total !== undefined) {
            const el = document.getElementById('cartTotal');
            if (el) el.textContent = formatPrice(data.total);
        }
    }
};

// ============================================================
// WISHLIST MANAGER
// ============================================================
const Wishlist = {
    async toggle(productId, btn) {
        try {
            const res  = await fetch(`${SITE_URL}/api/wishlist.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ product_id: productId, csrf: CSRF })
            });
            const data = await res.json();
            if (data.success) {
                btn.classList.toggle('wishlisted', data.action === 'added');
                const badge = document.getElementById('wishlistBadge');
                if (badge) badge.textContent = data.wishlist_count;
                Toast.show(data.action === 'added' ? 'Added to wishlist ❤️' : 'Removed from wishlist', 'success');
            }
        } catch { Toast.show('Please login to use wishlist', 'warning'); }
    }
};

// ============================================================
// VOICE SEARCH
// ============================================================
const VoiceSearch = {
    recognition: null, isListening: false,
    init() {
        const btn = document.getElementById('voiceBtn');
        if (!btn) return;
        if (!('SpeechRecognition' in window || 'webkitSpeechRecognition' in window)) {
            btn.style.display = 'none'; return;
        }
        const SR = window.SpeechRecognition || window.webkitSpeechRecognition;
        this.recognition = new SR();
        this.recognition.lang = 'en-US';
        this.recognition.continuous = false;
        this.recognition.interimResults = true;

        this.recognition.onresult = (event) => {
            const transcript = Array.from(event.results).map(r => r[0].transcript).join('');
            document.getElementById('voiceTranscript').textContent = transcript;
            if (event.results[0].isFinal) {
                setTimeout(() => {
                    this.stop();
                    window.location.href = `${SITE_URL}/shop.php?q=${encodeURIComponent(transcript)}`;
                }, 500);
            }
        };
        this.recognition.onerror = () => { this.stop(); Toast.show('Voice search failed. Try again.', 'error'); };
        this.recognition.onend = () => this.stop();

        btn.addEventListener('click', () => {
            if (this.isListening) this.stop();
            else this.start();
        });
        document.getElementById('voiceModal')?.addEventListener('click', e => {
            if (e.target.id === 'voiceModal') this.stop();
        });
    },
    start() {
        this.isListening = true;
        document.getElementById('voiceModal')?.classList.add('open');
        document.getElementById('voiceAnimation')?.classList.add('listening');
        document.getElementById('voiceStatus').textContent = 'Listening... Speak now';
        document.getElementById('voiceTranscript').textContent = '';
        document.getElementById('voiceBtn')?.classList.add('listening');
        try { this.recognition.start(); } catch {}
    },
    stop() {
        this.isListening = false;
        document.getElementById('voiceModal')?.classList.remove('open');
        document.getElementById('voiceAnimation')?.classList.remove('listening');
        document.getElementById('voiceBtn')?.classList.remove('listening');
        try { this.recognition.stop(); } catch {}
    }
};

function closeVoiceModal() { VoiceSearch.stop(); }

// ============================================================
// CHATBOT
// ============================================================
let chatbotOpen = false;

function toggleChatbot() {
    chatbotOpen = !chatbotOpen;
    document.getElementById('chatbotWindow')?.classList.toggle('open', chatbotOpen);
    document.getElementById('chatBadge').style.display = 'none';
    document.getElementById('chatIcon').className = chatbotOpen ? 'fas fa-times' : 'fas fa-robot';
}
function closeChatbot() {
    chatbotOpen = false;
    document.getElementById('chatbotWindow')?.classList.remove('open');
    document.getElementById('chatIcon').className = 'fas fa-robot';
}
function sendQuickReply(msg) {
    document.getElementById('chatInput').value = msg;
    sendChat();
}

async function sendChat() {
    const input = document.getElementById('chatInput');
    const msg = input.value.trim();
    if (!msg) return;
    input.value = '';

    const messages = document.getElementById('chatMessages');

    // User bubble
    messages.innerHTML += `<div class="chat-msg user"><div class="chat-bubble">${msg}</div></div>`;

    // Typing indicator
    const typingId = 'typing_' + Date.now();
    messages.innerHTML += `<div class="chat-msg bot" id="${typingId}"><div class="chat-bubble"><div class="chat-typing"><span></span><span></span><span></span></div></div></div>`;
    messages.scrollTop = messages.scrollHeight;

    try {
        const res  = await fetch(`${SITE_URL}/api/chatbot.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ message: msg, csrf: CSRF })
        });
        const data = await res.json();
        document.getElementById(typingId)?.remove();
        messages.innerHTML += `<div class="chat-msg bot"><div class="chat-bubble">${data.response || 'Sorry, I did not understand that.'}</div></div>`;
    } catch {
        document.getElementById(typingId)?.remove();
        messages.innerHTML += `<div class="chat-msg bot"><div class="chat-bubble">Sorry, I'm having trouble connecting right now. Please try again! 🔄</div></div>`;
    }
    messages.scrollTop = messages.scrollHeight;
}

// ============================================================
// MOBILE NAV
// ============================================================
function initMobileNav() {
    const hamburger = document.getElementById('hamburger');
    const nav       = document.getElementById('navbarNav');
    hamburger?.addEventListener('click', () => {
        hamburger.classList.toggle('open');
        nav?.classList.toggle('mobile-open');
    });
}

// ============================================================
// SCROLL REVEAL
// ============================================================
function initScrollReveal() {
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(e => { if (e.isIntersecting) { e.target.classList.add('visible'); observer.unobserve(e.target); } });
    }, { threshold: 0.1 });
    document.querySelectorAll('.reveal').forEach(el => observer.observe(el));
}

// ============================================================
// USER DROPDOWN
// ============================================================
function initUserDropdown() {
    const btn  = document.getElementById('userAvatarBtn');
    const menu = document.getElementById('userMenu');
    btn?.addEventListener('click', (e) => { e.stopPropagation(); menu?.classList.toggle('open'); });
    document.addEventListener('click', () => menu?.classList.remove('open'));
}

// ============================================================
// COMPARE TOOL
// ============================================================
const CompareList = {
    items: JSON.parse(localStorage.getItem('shopease_compare') || '[]'),
    add(id, name) {
        if (this.items.length >= 4) { Toast.show('Max 4 products for comparison', 'warning'); return; }
        if (this.items.find(i => i.id == id)) { Toast.show('Already in compare list', 'info'); return; }
        this.items.push({ id, name });
        this.save();
        Toast.show(`${name} added to compare`, 'success');
    },
    remove(id) { this.items = this.items.filter(i => i.id != id); this.save(); },
    save() { localStorage.setItem('shopease_compare', JSON.stringify(this.items)); },
    compare() {
        if (this.items.length < 2) { Toast.show('Add at least 2 products to compare', 'warning'); return; }
        const ids = this.items.map(i => i.id).join(',');
        window.location.href = `${SITE_URL}/compare.php?ids=${ids}`;
    }
};

// ============================================================
// HELPERS
// ============================================================
function formatPrice(amount) {
    return 'Rs. ' + Number(amount).toLocaleString('en-PK', { maximumFractionDigits: 0 });
}

function debounce(fn, delay) {
    let t; return (...args) => { clearTimeout(t); t = setTimeout(() => fn(...args), delay); };
}

// Global add-to-cart
window.addToCart = (productId, btn) => {
    if (!document.getElementById('userId')?.value) {
        Toast.show('Please login to add to cart', 'warning');
        setTimeout(() => window.location.href = `${SITE_URL}/login.php`, 1500);
        return;
    }
    Cart.addItem(productId, 1, btn);
};

// Global wishlist toggle
window.toggleWishlist = (productId, btn) => {
    if (!document.getElementById('userId')?.value) {
        Toast.show('Please login to use wishlist', 'warning');
        return;
    }
    Wishlist.toggle(productId, btn);
};

// Global compare
window.addToCompare = (id, name) => CompareList.add(id, name);

// Product card qty controls
window.updateQty = (productId, delta) => {
    const input = document.getElementById(`qty-${productId}`);
    if (!input) return;
    let val = Math.max(1, (parseInt(input.value) || 1) + delta);
    input.value = val;
    Cart.updateQty(productId, val);
    // Update row total
    const price = parseFloat(input.dataset.price || 0);
    const total = document.getElementById(`row-total-${productId}`);
    if (total) total.textContent = formatPrice(price * val);
};

window.removeFromCart = (productId) => Cart.removeItem(productId);

// ============================================================
// COUPON APPLY
// ============================================================
window.applyCoupon = async () => {
    const code = document.getElementById('couponInput')?.value.trim();
    if (!code) { Toast.show('Enter a coupon code', 'warning'); return; }
    const subtotal = parseFloat(document.getElementById('cartSubtotalRaw')?.value || 0);

    const res  = await fetch(`${SITE_URL}/api/coupon.php`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ code, subtotal, csrf: CSRF })
    });
    const data = await res.json();
    if (data.valid) {
        Toast.show(data.message, 'success');
        document.getElementById('discountRow').style.display = '';
        document.getElementById('discountAmt').textContent   = '-' + formatPrice(data.discount);
        document.getElementById('couponIdInput').value        = data.coupon.id;
        const total = subtotal - data.discount;
        document.getElementById('cartTotal').textContent = formatPrice(total);
        document.getElementById('cartTotalRaw').value = total;
    } else {
        Toast.show(data.message, 'error');
    }
};

// ============================================================
// INIT
// ============================================================
document.addEventListener('DOMContentLoaded', () => {
    ThemeManager.init();
    SearchManager.init();
    VoiceSearch.init();
    initMobileNav();
    initScrollReveal();
    initUserDropdown();

    // Smooth navbar scroll effect
    window.addEventListener('scroll', () => {
        const nav = document.getElementById('mainNav');
        if (nav) nav.style.boxShadow = window.scrollY > 10 ? 'var(--shadow)' : '';
    });
});
