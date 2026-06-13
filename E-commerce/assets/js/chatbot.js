// ============================================================
// ShopEase AI — AI Chatbot Module
// ============================================================

(function ChatbotModule() {
  'use strict';

  const SITE_URL = () => document.getElementById('siteUrl')?.value || '';
  const CSRF     = () => document.getElementById('csrfToken')?.value || '';

  // ── State ───────────────────────────────────────────────────
  const State = {
    isOpen      : false,
    isTyping    : false,
    messageCount: 0,
    history     : []
  };

  // ── DOM Helpers ─────────────────────────────────────────────
  const $ = (id) => document.getElementById(id);

  // ── Greeting Logic ──────────────────────────────────────────
  function getGreeting() {
    const h = new Date().getHours();
    if (h < 12) return 'Good morning! ☀️';
    if (h < 18) return 'Good afternoon! 👋';
    return 'Good evening! 🌙';
  }

  // ── Render Message ──────────────────────────────────────────
  function renderMessage(text, role = 'bot', html = false) {
    const container = $('chatMessages');
    if (!container) return;

    const div = document.createElement('div');
    div.className = `chat-msg ${role}`;

    const bubble = document.createElement('div');
    bubble.className = 'chat-bubble';
    if (html) {
      bubble.innerHTML = text;
    } else {
      bubble.textContent = text;
    }

    div.appendChild(bubble);

    // Timestamp
    const ts = document.createElement('div');
    ts.className = 'chat-timestamp';
    ts.textContent = new Date().toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
    div.appendChild(ts);

    container.appendChild(div);
    container.scrollTop = container.scrollHeight;
    State.messageCount++;
    State.history.push({ role, text });
  }

  // ── Typing Indicator ────────────────────────────────────────
  function showTyping() {
    const container = $('chatMessages');
    if (!container || State.isTyping) return;
    State.isTyping = true;

    const div = document.createElement('div');
    div.className = 'chat-msg bot';
    div.id = 'chatTypingIndicator';
    div.innerHTML = `
      <div class="chat-bubble">
        <div class="chat-typing">
          <span></span><span></span><span></span>
        </div>
      </div>
    `;
    container.appendChild(div);
    container.scrollTop = container.scrollHeight;
  }

  function hideTyping() {
    $('chatTypingIndicator')?.remove();
    State.isTyping = false;
  }

  // ── Send Message ─────────────────────────────────────────────
  async function sendMessage(msg) {
    if (!msg || State.isTyping) return;

    renderMessage(msg, 'user');
    const input = $('chatInput');
    if (input) input.value = '';

    showTyping();

    try {
      const res  = await fetch(`${SITE_URL()}/api/chatbot.php`, {
        method : 'POST',
        headers: { 'Content-Type': 'application/json' },
        body   : JSON.stringify({
          message  : msg,
          csrf     : CSRF(),
          history  : State.history.slice(-10)
        })
      });

      const data = await res.json();
      hideTyping();

      const reply = data.response || "I'm sorry, I didn't quite catch that. Could you rephrase? 😊";
      renderMessage(reply, 'bot', true);

      // Show quick replies if provided
      if (data.quick_replies?.length) {
        renderQuickReplies(data.quick_replies);
      }

      // Show product suggestions if provided
      if (data.products?.length) {
        renderProductSuggestions(data.products);
      }

    } catch {
      hideTyping();
      renderMessage("I'm having trouble connecting right now. Please try again in a moment! 🔄", 'bot');
    }
  }

  // ── Quick Replies ────────────────────────────────────────────
  function renderQuickReplies(replies) {
    const container = $('chatMessages');
    if (!container) return;

    const div = document.createElement('div');
    div.className = 'chat-quick-replies';
    div.style.cssText = 'display:flex;flex-wrap:wrap;gap:6px;padding:6px 0;';
    div.innerHTML = replies.map(r => `
      <button onclick="ChatBot.send('${r.replace(/'/g, "\\'")}')"
              style="padding:5px 12px;border:1px solid var(--primary);border-radius:20px;background:transparent;color:var(--primary);font-size:.75rem;cursor:pointer;transition:.2s;"
              onmouseover="this.style.background='var(--primary)';this.style.color='#fff';"
              onmouseout="this.style.background='transparent';this.style.color='var(--primary)';">
        ${r}
      </button>
    `).join('');
    container.appendChild(div);
    container.scrollTop = container.scrollHeight;
  }

  // ── Product Suggestions ─────────────────────────────────────
  function renderProductSuggestions(products) {
    const container = $('chatMessages');
    if (!container) return;

    const div = document.createElement('div');
    div.style.cssText = 'display:grid;gap:8px;padding:8px 0;';
    div.innerHTML = products.map(p => `
      <a href="${SITE_URL()}/product.php?id=${p.id}"
         style="display:flex;align-items:center;gap:10px;padding:8px;background:rgba(108,99,255,.08);border-radius:10px;text-decoration:none;border:1px solid rgba(108,99,255,.2);transition:.2s;"
         onmouseover="this.style.background='rgba(108,99,255,.15)'"
         onmouseout="this.style.background='rgba(108,99,255,.08)'">
        <img src="${p.thumbnail || p.img}" alt="${p.name}"
             style="width:44px;height:44px;object-fit:cover;border-radius:8px;"
             onerror="this.src='https://via.placeholder.com/44'">
        <div>
          <div style="font-size:.8rem;font-weight:700;color:var(--text-primary);">${p.name}</div>
          <div style="font-size:.75rem;color:var(--primary);font-weight:600;">
            Rs. ${Number(p.sale_price || p.price).toLocaleString('en-PK')}
          </div>
        </div>
        <i class="fas fa-chevron-right" style="margin-left:auto;color:var(--text-muted);font-size:.7rem;"></i>
      </a>
    `).join('');
    container.appendChild(div);
    container.scrollTop = container.scrollHeight;
  }

  // ── Open / Close ────────────────────────────────────────────
  function open() {
    State.isOpen = true;
    $('chatbotWindow')?.classList.add('open');
    $('chatBadge') && ($('chatBadge').style.display = 'none');
    $('chatIcon') && ($('chatIcon').className = 'fas fa-times');
    $('chatInput')?.focus();

    // Send greeting on first open
    if (State.messageCount === 0) {
      setTimeout(() => {
        renderMessage(
          `${getGreeting()} I'm <strong>ShopEase AI</strong> — your personal shopping assistant! 🤖<br><br>
          I can help you find products, track orders, apply coupons, and more. What can I do for you today?`,
          'bot', true
        );
        renderQuickReplies([
          'Find me a product',
          'Track my order',
          'Apply a coupon',
          'Best deals today'
        ]);
      }, 400);
    }
  }

  function close() {
    State.isOpen = false;
    $('chatbotWindow')?.classList.remove('open');
    $('chatIcon') && ($('chatIcon').className = 'fas fa-robot');
  }

  function toggle() { State.isOpen ? close() : open(); }

  // ── Keyboard Shortcuts ───────────────────────────────────────
  function initKeyboard() {
    const input = $('chatInput');
    if (!input) return;

    input.addEventListener('keydown', (e) => {
      if (e.key === 'Enter' && !e.shiftKey) {
        e.preventDefault();
        const msg = input.value.trim();
        if (msg) sendMessage(msg);
      }
    });

    // Ctrl+K or Cmd+K to open chatbot
    document.addEventListener('keydown', (e) => {
      if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
        e.preventDefault();
        toggle();
      }
    });
  }

  // ── Drag to Resize Chat Window ───────────────────────────────
  function initDraggable() {
    const handle = document.getElementById('chatDragHandle');
    const win    = document.getElementById('chatbotWindow');
    if (!handle || !win) return;

    let dragging = false, startY, startH;

    handle.addEventListener('mousedown', (e) => {
      dragging = true;
      startY   = e.clientY;
      startH   = win.offsetHeight;
      document.body.style.userSelect = 'none';
    });

    document.addEventListener('mousemove', (e) => {
      if (!dragging) return;
      const newH = Math.min(600, Math.max(300, startH - (e.clientY - startY)));
      win.style.height = newH + 'px';
    });

    document.addEventListener('mouseup', () => {
      dragging = false;
      document.body.style.userSelect = '';
    });
  }

  // ── Public API ───────────────────────────────────────────────
  window.ChatBot = {
    open,
    close,
    toggle,
    send: sendMessage
  };

  // Override global functions used by PHP templates
  window.toggleChatbot  = toggle;
  window.closeChatbot   = close;
  window.sendQuickReply = sendMessage;
  window.sendChat       = () => {
    const msg = $('chatInput')?.value.trim();
    if (msg) sendMessage(msg);
  };

  // ── Init ────────────────────────────────────────────────────
  document.addEventListener('DOMContentLoaded', () => {
    initKeyboard();
    initDraggable();

    // Pulsing badge hint after 5s
    setTimeout(() => {
      const badge = $('chatBadge');
      if (badge && !State.isOpen) {
        badge.style.display = 'flex';
        badge.textContent   = '1';
        badge.classList.add('badge-pop');
      }
    }, 5000);
  });

})();
