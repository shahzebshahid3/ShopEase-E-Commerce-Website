// ============================================================
// ShopEase AI — Voice Search Module
// ============================================================

(function VoiceModule() {
  'use strict';

  const SITE_URL = () => document.getElementById('siteUrl')?.value || '';
  const $ = (id) => document.getElementById(id);

  // ── State ───────────────────────────────────────────────────
  const State = {
    recognition : null,
    isListening : false,
    finalText   : '',
    supportedLangs: ['en-US', 'ur-PK', 'hi-IN'],
    currentLang : 'en-US'
  };

  // ── Check Browser Support ────────────────────────────────────
  function isSupported() {
    return 'SpeechRecognition' in window || 'webkitSpeechRecognition' in window;
  }

  // ── Setup Recognition Engine ─────────────────────────────────
  function setupRecognition() {
    const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
    const rec = new SpeechRecognition();

    rec.lang            = State.currentLang;
    rec.continuous      = false;
    rec.interimResults  = true;
    rec.maxAlternatives = 3;

    rec.onstart = () => {
      State.isListening = true;
      updateUI('listening');
    };

    rec.onresult = (event) => {
      let interim  = '';
      let final    = '';

      for (let i = event.resultIndex; i < event.results.length; i++) {
        const transcript = event.results[i][0].transcript;
        if (event.results[i].isFinal) {
          final += transcript;
        } else {
          interim += transcript;
        }
      }

      const displayed = final || interim;
      const transcriptEl = $('voiceTranscript');
      if (transcriptEl) transcriptEl.textContent = displayed;

      if (final) {
        State.finalText = final.trim();
        updateUI('success');
        setTimeout(() => executeSearch(State.finalText), 600);
      } else {
        updateUI('interim');
      }
    };

    rec.onerror = (e) => {
      const msgs = {
        'no-speech'         : 'No speech detected. Please try again.',
        'audio-capture'     : 'Microphone not accessible. Check permissions.',
        'not-allowed'       : 'Microphone permission denied.',
        'network'           : 'Network error. Check your connection.',
        'aborted'           : null
      };
      const msg = msgs[e.error];
      if (msg && typeof Toast !== 'undefined') Toast.show(msg, 'error');
      stop();
    };

    rec.onend = () => {
      if (State.isListening && !State.finalText) {
        // No final result received
        stop();
        if (typeof Toast !== 'undefined') Toast.show('Could not understand. Please try again.', 'warning');
      }
    };

    return rec;
  }

  // ── Start Listening ──────────────────────────────────────────
  function start() {
    if (!isSupported()) {
      if (typeof Toast !== 'undefined') Toast.show('Voice search not supported in this browser.', 'warning');
      return;
    }

    State.finalText    = '';
    State.recognition  = setupRecognition();
    State.isListening  = true;

    $('voiceModal')?.classList.add('open');
    $('voiceBtn')?.classList.add('listening');
    document.body.style.overflow = 'hidden';

    try {
      State.recognition.start();
    } catch (e) {
      stop();
      if (typeof Toast !== 'undefined') Toast.show('Could not start microphone. Please try again.', 'error');
    }
  }

  // ── Stop Listening ───────────────────────────────────────────
  function stop() {
    State.isListening = false;
    $('voiceModal')?.classList.remove('open');
    $('voiceBtn')?.classList.remove('listening');
    document.body.style.overflow = '';

    try { State.recognition?.stop(); } catch {}
    State.recognition = null;
    updateUI('idle');
  }

  // ── Execute Search ───────────────────────────────────────────
  function executeSearch(query) {
    if (!query) return;

    // Fill nav search box too
    const navSearch = $('navSearch');
    if (navSearch) navSearch.value = query;

    // Navigate to shop results
    window.location.href = `${SITE_URL()}/shop.php?q=${encodeURIComponent(query)}`;
  }

  // ── Update Modal UI ──────────────────────────────────────────
  function updateUI(state) {
    const animation = $('voiceAnimation');
    const statusEl  = $('voiceStatus');

    if (!animation || !statusEl) return;

    const states = {
      idle     : { cls: '',            text: 'Tap the microphone to speak' },
      listening: { cls: 'listening',   text: '🎤 Listening… speak now' },
      interim  : { cls: 'processing',  text: '💭 Processing…' },
      success  : { cls: 'success',     text: '✅ Found it! Searching…' }
    };

    const s = states[state] || states.idle;
    animation.className = `voice-animation ${s.cls}`;
    statusEl.textContent = s.text;
  }

  // ── Language Switcher ────────────────────────────────────────
  function initLangSwitcher() {
    document.querySelectorAll('[data-voice-lang]').forEach(btn => {
      btn.addEventListener('click', () => {
        State.currentLang = btn.dataset.voiceLang;
        document.querySelectorAll('[data-voice-lang]').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
      });
    });
  }

  // ── Server-side Voice Search API ─────────────────────────────
  async function serverVoiceSearch(query) {
    try {
      const res  = await fetch(`${SITE_URL()}/api/voice-search.php?q=${encodeURIComponent(query)}`);
      const data = await res.json();
      if (data.redirect) {
        window.location.href = data.redirect;
      } else if (data.query) {
        window.location.href = `${SITE_URL()}/shop.php?q=${encodeURIComponent(data.query)}`;
      }
    } catch {
      executeSearch(query);
    }
  }

  // ── Continuous Mode (hold-to-talk) ──────────────────────────
  function initHoldToTalk() {
    const btn = $('voiceBtn');
    if (!btn) return;

    let holdTimer = null;
    let isHolding = false;

    btn.addEventListener('mousedown', () => {
      holdTimer = setTimeout(() => {
        isHolding = true;
        start();
      }, 300);
    });

    btn.addEventListener('mouseup', () => {
      clearTimeout(holdTimer);
      if (isHolding) {
        isHolding = false;
        // Stop after a short delay to capture last word
        setTimeout(() => stop(), 800);
      }
    });

    btn.addEventListener('touchstart', (e) => {
      e.preventDefault();
      holdTimer = setTimeout(() => { isHolding = true; start(); }, 300);
    });

    btn.addEventListener('touchend', (e) => {
      e.preventDefault();
      clearTimeout(holdTimer);
      if (isHolding) { isHolding = false; setTimeout(() => stop(), 800); }
    });
  }

  // ── Waveform Bars ────────────────────────────────────────────
  function initWaveform() {
    const container = $('voiceWaveform');
    if (!container) return;
    container.innerHTML = Array.from({ length: 7 }, (_, i) =>
      `<div class="voice-bar" style="animation-delay:${i * 0.1}s;"></div>`
    ).join('');
  }

  // ── Public API ───────────────────────────────────────────────
  window.VoiceSearch = { start, stop, toggle: () => State.isListening ? stop() : start() };
  window.closeVoiceModal = stop;

  // ── Init ────────────────────────────────────────────────────
  document.addEventListener('DOMContentLoaded', () => {
    const btn = $('voiceBtn');

    if (!isSupported()) {
      btn?.setAttribute('title', 'Voice search not supported');
      btn?.classList.add('disabled');
      return;
    }

    // Simple click toggle
    btn?.addEventListener('click', () => {
      State.isListening ? stop() : start();
    });

    // Close modal on backdrop click
    $('voiceModal')?.addEventListener('click', (e) => {
      if (e.target.id === 'voiceModal') stop();
    });

    // Escape key
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && State.isListening) stop();
    });

    initLangSwitcher();
    initWaveform();

    // Keyboard shortcut: Alt+V
    document.addEventListener('keydown', (e) => {
      if (e.altKey && e.key.toLowerCase() === 'v') {
        e.preventDefault();
        State.isListening ? stop() : start();
      }
    });
  });

})();
