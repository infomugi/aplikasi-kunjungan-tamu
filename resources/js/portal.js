import { createIcons, icons } from 'lucide';

/* =========================================================
   PORTAL JABAR ISTIMEWA — CLIENT INTERACTIONS
   ========================================================= */

const LS = {
    theme: 'ji_theme_v3',
    saved: 'ji_saved_v2',
    reactions: 'ji_reactions_v2',
    comments: 'ji_comments_v2',
    font: 'ji_reader_font',
    shortLikes: 'ji_short_likes_v2',
};

const safeParse = (key, fallback) => {
    try {
        const val = JSON.parse(localStorage.getItem(key));
        return val ?? fallback;
    } catch (e) {
        return fallback;
    }
};

const state = {
    savedIds: safeParse(LS.saved, []),
    reactions: safeParse(LS.reactions, {}),
    comments: safeParse(LS.comments, {}),
    shortLikes: safeParse(LS.shortLikes, []),
    currentArticleId: null,
    currentArticleUrl: '',
    currentShortIndex: 0,
    heroIndex: 0,
    heroAutoPlay: true,
    heroTimer: null,
    videoTimer: null,
    videoPlaying: false,
    shortTimer: null,
    spotlightId: null,
    font: localStorage.getItem(LS.font) || 'base',
};

const portalData = () => window.PORTAL_DATA || {};
const isBeranda = () => document.body?.dataset?.portalPage === 'beranda';
const articles = () => portalData().articles || [];
const findArticle = (id) => articles().find((a) => String(a.id) === String(id));

function createPortalIcons() {
    try {
        createIcons({ icons });
    } catch (e) {
        // safe
    }
}

function escapeHtml(value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function lockBody(lock) {
    document.body.classList.toggle('portal-locked', !!lock);
}

/* ---------------- Video embed ---------------- */
function buatIframeVideo(video) {
    if (!video || !video.platform || !video.videoId) return null;

    let src = '';

    if (video.platform === 'youtube') {
        src = `https://www.youtube.com/embed/${encodeURIComponent(video.videoId)}?autoplay=1&rel=0&playsinline=1`;
    } else if (video.platform === 'tiktok') {
        src = `https://www.tiktok.com/player/v1/${encodeURIComponent(video.videoId)}?autoplay=1&music_info=0&description=0`;
    } else {
        return null;
    }

    const iframe = document.createElement('iframe');
    iframe.src = src;
    iframe.className = 'w-full h-full border-0';
    iframe.setAttribute('allow', 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; fullscreen');
    iframe.setAttribute('allowfullscreen', '');
    iframe.setAttribute('referrerpolicy', 'strict-origin-when-cross-origin');
    iframe.setAttribute('title', video.title || 'Pemutar video');
    iframe.loading = 'eager';

    return iframe;
}

function pasangEmbed(wadahId, video) {
    const wadah = document.getElementById(wadahId);
    if (!wadah) return false;

    const kunci = video && video.platform && video.videoId ? `${video.platform}:${video.videoId}` : '';

    if (kunci && wadah.dataset.embedKey === kunci && wadah.childElementCount > 0) {
        wadah.classList.remove('hidden');
        return true;
    }

    wadah.replaceChildren();
    delete wadah.dataset.embedKey;

    const iframe = buatIframeVideo(video);

    if (!iframe) {
        wadah.classList.add('hidden');
        return false;
    }

    wadah.appendChild(iframe);
    wadah.dataset.embedKey = kunci;
    wadah.classList.remove('hidden');

    return true;
}

function kosongkanEmbed(wadahId) {
    const wadah = document.getElementById(wadahId);
    if (!wadah) return;

    // replaceChildren menghapus iframe sehingga pemutaran langsung berhenti.
    wadah.replaceChildren();
    delete wadah.dataset.embedKey;
    wadah.classList.add('hidden');
}

function embedAktif(wadahId) {
    const wadah = document.getElementById(wadahId);
    return !!wadah && !wadah.classList.contains('hidden') && wadah.childElementCount > 0;
}

/* ---------------- Theme ---------------- */
function applyTheme(theme) {
    const dark = theme === 'dark';
    document.documentElement.classList.toggle('dark', dark);
    localStorage.setItem(LS.theme, dark ? 'dark' : 'light');
    document.querySelectorAll('[data-theme-label]').forEach((el) => {
        el.textContent = dark ? 'Terang' : 'Gelap';
    });
    document.querySelectorAll('[data-theme-icon]').forEach((el) => {
        el.setAttribute('data-lucide', dark ? 'sun' : 'moon');
    });
    createPortalIcons();
}

function initTheme() {
    const stored = localStorage.getItem(LS.theme);
    // Default ke mode terang (white mode); dark hanya jika dipilih pengguna.
    applyTheme(stored === 'dark' ? 'dark' : 'light');
}

function toggleTheme() {
    applyTheme(document.documentElement.classList.contains('dark') ? 'light' : 'dark');
}

/* ---------------- Toast ---------------- */
function showToast(message, type = 'success') {
    const container = document.getElementById('toastContainer');
    if (!container) return;

    const toast = document.createElement('div');
    const palette = type === 'error'
        ? 'bg-red-600 text-white'
        : 'bg-forest text-gold-light border border-gold/40';
    toast.className = `${palette} px-4 py-2.5 rounded-xl shadow-xl text-xs sm:text-sm font-bold flex items-center gap-2 pointer-events-auto transition-all duration-300 opacity-0 translate-y-2`;
    toast.innerHTML = `<i data-lucide="${type === 'error' ? 'alert-circle' : 'check-circle'}" class="w-4 h-4 shrink-0"></i><span>${escapeHtml(message)}</span>`;
    container.appendChild(toast);
    createPortalIcons();

    requestAnimationFrame(() => {
        toast.classList.remove('opacity-0', 'translate-y-2');
    });

    setTimeout(() => {
        toast.classList.add('opacity-0', 'translate-y-2');
        setTimeout(() => toast.remove(), 300);
    }, 2600);
}

/* ---------------- Saved / Bookmarks ---------------- */
function persistSaved() {
    localStorage.setItem(LS.saved, JSON.stringify(state.savedIds));
    updateSavedBadges();
    applySavedState();
}

function updateSavedBadges() {
    const count = state.savedIds.length;
    ['savedBadgeCount', 'mobileSavedBadge'].forEach((id) => {
        const el = document.getElementById(id);
        if (!el) return;
        el.textContent = count;
        el.classList.toggle('hidden', count === 0);
    });
}

function applySavedState() {
    document.querySelectorAll('[data-save-id]').forEach((btn) => {
        const saved = state.savedIds.includes(btn.dataset.saveId);
        btn.classList.toggle('text-gold', saved);
        btn.classList.toggle('text-slate-400', !saved && !btn.dataset.keepColor);
        const icon = btn.querySelector('svg, i');
        if (icon) icon.classList.toggle('fill-current', saved);
    });
    document.querySelectorAll('[data-reader-bookmark]').forEach((btn) => {
        const saved = state.savedIds.includes(state.currentArticleId);
        const icon = btn.querySelector('svg, i');
        if (icon) {
            icon.classList.toggle('fill-current', saved);
            btn.classList.toggle('text-gold', saved);
        }
    });
}

function toggleSaved(id) {
    if (!id) return;
    const idx = state.savedIds.indexOf(id);
    if (idx >= 0) {
        state.savedIds.splice(idx, 1);
        showToast('Berita dihapus dari daftar tersimpan');
    } else {
        state.savedIds.push(id);
        showToast('Berita disimpan ke daftar bacaan');
    }
    persistSaved();
    renderSavedDrawer();
}

/* ---------------- Saved drawer ---------------- */
function renderSavedDrawer() {
    const list = document.getElementById('savedDrawerList');
    if (!list) return;

    const saved = state.savedIds.map(findArticle).filter(Boolean);
    if (saved.length === 0) {
        list.innerHTML = `
            <div class="text-center py-12 space-y-2">
                <div class="w-12 h-12 rounded-full bg-gold-tint dark:bg-forest-charcoal text-gold mx-auto flex items-center justify-center">
                    <i data-lucide="bookmark" class="w-5 h-5"></i>
                </div>
                <p class="text-sm font-bold text-slate-700 dark:text-slate-200">Belum ada berita tersimpan</p>
                <p class="text-xs text-slate-500">Tekan ikon bookmark pada berita untuk menyimpannya.</p>
            </div>`;
        createPortalIcons();
        return;
    }

    list.innerHTML = saved.map((art) => `
        <article class="bg-alabaster dark:bg-forest-charcoal rounded-xl border border-line dark:border-forest-border p-3 flex gap-3 items-start">
            <img src="${escapeHtml(art.image)}" alt="${escapeHtml(art.title)}" class="w-16 h-16 rounded-lg object-cover shrink-0 bg-forest-dark" loading="lazy" />
            <div class="flex-1 min-w-0 space-y-0.5">
                <span class="text-[10px] font-bold uppercase text-gold">${escapeHtml(art.category)}</span>
                <h4 data-open-article="${escapeHtml(art.id)}" class="text-xs font-bold leading-snug text-slate-900 dark:text-white line-clamp-2 cursor-pointer hover:text-forest dark:hover:text-gold-light">${escapeHtml(art.title)}</h4>
                <div class="flex items-center justify-between pt-1">
                    <span class="text-[10px] text-slate-500">${escapeHtml(art.time)}</span>
                    <button data-unsave-id="${escapeHtml(art.id)}" class="text-[10px] font-bold text-red-500 hover:underline">Hapus</button>
                </div>
            </div>
        </article>
    `).join('');
    createPortalIcons();
}

function openSavedDrawer() {
    const backdrop = document.getElementById('savedDrawerBackdrop');
    const panel = document.getElementById('savedDrawerPanel');
    if (!backdrop || !panel) return;
    renderSavedDrawer();
    backdrop.classList.remove('hidden');
    lockBody(true);
    requestAnimationFrame(() => {
        panel.classList.remove('translate-y-full', 'md:translate-x-full');
        panel.classList.add('translate-y-0', 'md:translate-x-0');
    });
}

function closeSavedDrawer() {
    const backdrop = document.getElementById('savedDrawerBackdrop');
    const panel = document.getElementById('savedDrawerPanel');
    if (!backdrop || !panel) return;
    panel.classList.add('translate-y-full', 'md:translate-x-full');
    panel.classList.remove('translate-y-0', 'md:translate-x-0');
    setTimeout(() => {
        backdrop.classList.add('hidden');
        lockBody(false);
    }, 260);
}

/* ---------------- Region sheet ---------------- */
function renderRegionSheet() {
    const list = document.getElementById('regionSheetList');
    if (!list) return;
    const regions = portalData().regions || [];
    list.innerHTML = [{ nama: 'Semua Wilayah', cakupan: 'Seluruh 27 Kabupaten/Kota Jawa Barat' }, ...regions]
        .map((reg) => `
            <button data-region="${escapeHtml(reg.nama)}" class="w-full text-left px-3.5 py-2.5 rounded-xl border border-line dark:border-forest-border hover:border-gold transition flex items-center justify-between gap-2">
                <span>
                    <span class="block text-sm font-extrabold text-slate-900 dark:text-white">${escapeHtml(reg.nama)}</span>
                    <span class="block text-[11px] text-slate-500">${escapeHtml(reg.cakupan || '')}</span>
                </span>
                <i data-lucide="chevron-right" class="w-4 h-4 text-gold shrink-0"></i>
            </button>
        `).join('');
    createPortalIcons();
}

function openRegionSheet() {
    const backdrop = document.getElementById('regionSheetBackdrop');
    const panel = document.getElementById('regionSheetPanel');
    if (!backdrop || !panel) return;
    renderRegionSheet();
    backdrop.classList.remove('hidden');
    lockBody(true);
    requestAnimationFrame(() => panel.classList.remove('translate-y-full'));
}

function closeRegionSheet() {
    const backdrop = document.getElementById('regionSheetBackdrop');
    const panel = document.getElementById('regionSheetPanel');
    if (!backdrop || !panel) return;
    panel.classList.add('translate-y-full');
    setTimeout(() => {
        backdrop.classList.add('hidden');
        lockBody(false);
    }, 260);
}

/* ---------------- Search overlay ---------------- */
function renderSearchResults(query = '') {
    const container = document.getElementById('overlaySearchResults');
    const clearBtn = document.getElementById('clearSearchBtn');
    if (!container) return;

    if (clearBtn) clearBtn.classList.toggle('hidden', query.length === 0);

    const q = query.trim().toLowerCase();
    const results = articles()
        .filter((a) => q === ''
            || a.title.toLowerCase().includes(q)
            || a.category.toLowerCase().includes(q)
            || a.region.toLowerCase().includes(q)
            || (a.excerpt || '').toLowerCase().includes(q)
            || (a.tags || []).some((t) => t.toLowerCase().includes(q)))
        .slice(0, 6);

    if (results.length === 0) {
        container.innerHTML = `<p class="p-5 text-center text-sm text-slate-500">Tidak ada berita yang cocok dengan “${escapeHtml(query)}”.</p>`;
        return;
    }

    container.innerHTML = results.map((a) => `
        <button data-open-article="${escapeHtml(a.id)}" data-open-url="${escapeHtml(a.url)}" class="w-full text-left p-3 flex items-center gap-3 hover:bg-alabaster dark:hover:bg-forest-charcoal transition">
            <img src="${escapeHtml(a.image)}" alt="" class="w-14 h-11 rounded-lg object-cover bg-forest-dark shrink-0" loading="lazy" />
            <span class="min-w-0">
                <span class="block text-[10px] font-bold uppercase text-gold">${escapeHtml(a.category)} <span class="text-slate-400">• ${escapeHtml(a.time)}</span></span>
                <span class="block text-sm font-bold text-slate-900 dark:text-white line-clamp-2">${escapeHtml(a.title)}</span>
            </span>
        </button>
    `).join('');
}

function openSearchOverlay() {
    const overlay = document.getElementById('searchOverlay');
    const input = document.getElementById('overlaySearchInput');
    if (!overlay) return;
    overlay.classList.remove('hidden');
    lockBody(true);
    renderSearchResults('');
    setTimeout(() => input?.focus(), 40);
}

function closeSearchOverlay() {
    const overlay = document.getElementById('searchOverlay');
    if (!overlay) return;
    overlay.classList.add('hidden');
    lockBody(false);
    stopAllMedia();
}

function applySearchToFeed() {
    const input = document.getElementById('overlaySearchInput');
    const q = input?.value.trim() || '';
    closeSearchOverlay();

    if (isBeranda()) {
        dispatchLivewire('portal-apply-search', { query: q });
        scrollToSection('newsFeedSection');
        if (q) showToast(`Filter pencarian: "${q}"`);
    } else {
        window.location.href = `${portalData().beritaUrl}?cari=${encodeURIComponent(q)}`;
    }
}

/* ---------------- Navigation helpers ---------------- */
function dispatchLivewire(event, params = {}) {
    if (window.Livewire?.dispatch) {
        window.Livewire.dispatch(event, params);
    }
}

function scrollToSection(id) {
    const el = document.getElementById(id);
    if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function setActiveCategoryNav(slug) {
    document.querySelectorAll('header [data-category]').forEach((el) => {
        const active = el.dataset.category === slug;
        el.classList.toggle('text-forest', active);
        el.classList.toggle('dark:text-gold-light', active);
        el.classList.toggle('text-slate-600', !active);
        el.classList.toggle('dark:text-slate-300', !active);
        el.classList.toggle('hover:text-forest', !active);
        el.classList.toggle('dark:hover:text-gold-light', !active);
        if (active) {
            el.setAttribute('aria-current', 'page');
        } else {
            el.removeAttribute('aria-current');
        }
        el.querySelector('span')?.classList.toggle('scale-x-100', active);
        el.querySelector('span')?.classList.toggle('scale-x-0', !active);
    });
}

function goCategory(slug, kategori, label) {
    if (isBeranda()) {
        if (label === 'ISTIMEWA+') {
            scrollToSection('istimewaPlusSection');
            return;
        }
        setActiveCategoryNav(slug);
        dispatchLivewire('portal-set-category', { category: label === 'HOME' ? 'HOME' : (kategori || 'HOME') });
        scrollToSection('newsFeedSection');
    } else {
        window.location.href = slug === 'home'
            ? portalData().beritaUrl
            : `${portalData().beritaUrl}/kategori/${encodeURIComponent(slug)}`;
    }
}

function beritaBasePath() {
    const path = window.location.pathname.replace(/\/+$/, '');
    // Hanya halaman indeks/kanal berita yang mempertahankan path saat filter berubah.
    if (path === '/berita' || path.startsWith('/berita/kategori/')) {
        return path;
    }
    return portalData().beritaUrl;
}

function goRegion(region) {
    if (isBeranda()) {
        dispatchLivewire('portal-set-region', { region });
        scrollToSection('newsFeedSection');
    } else {
        window.location.href = `${beritaBasePath()}?wilayah=${encodeURIComponent(region)}`;
    }
}

/* ---------------- Article reader ---------------- */
const reactionTypes = [
    { key: 'suka', label: 'Suka', emoji: '👍', base: 24 },
    { key: 'keren', label: 'Keren', emoji: '🔥', base: 18 },
    { key: 'kaget', label: 'Kaget', emoji: '😮', base: 7 },
    { key: 'sedih', label: 'Sedih', emoji: '😢', base: 3 },
];

function initReader(articleId) {
    state.currentArticleId = articleId || state.currentArticleId;
    applySavedState();
    applyReaderFont(state.font);
    renderReactions();
    renderComments();
    updateReadingProgress();
}

function readerBodyEl() {
    return document.querySelector('[data-reader-body]');
}

function readerTitleEl() {
    return document.querySelector('[data-reader-title]');
}

function applyReaderFont(size) {
    const next = ['sm', 'base', 'lg'].includes(size) ? size : 'base';
    state.font = next;
    localStorage.setItem(LS.font, next);

    const body = readerBodyEl();
    if (body) {
        body.classList.remove('reader-size-sm', 'reader-size-base', 'reader-size-lg');
        body.classList.add(`reader-size-${next}`);
    }

    document.querySelectorAll('[data-font-size]').forEach((btn) => {
        btn.setAttribute('aria-pressed', btn.dataset.fontSize === next ? 'true' : 'false');
    });
}

function updateReadingProgress() {
    const bar = document.querySelector('[data-reading-progress]');
    if (!bar) return;
    const area = document.querySelector('[data-reader-scroll]');

    let pct = 0;
    if (area) {
        const maxScroll = area.scrollHeight - area.clientHeight;
        pct = maxScroll > 0 ? (area.scrollTop / maxScroll) * 100 : 0;
    } else {
        const doc = document.documentElement;
        const max = doc.scrollHeight - doc.clientHeight;
        pct = max > 0 ? (doc.scrollTop / max) * 100 : 0;
    }
    bar.style.width = `${Math.min(100, Math.max(0, pct))}%`;
}

function renderReactions() {
    const container = document.querySelector('[data-reactions]');
    if (!container || !state.currentArticleId) return;
    const choice = state.reactions[state.currentArticleId];

    container.innerHTML = reactionTypes.map((r) => {
        const active = choice === r.key;
        const count = r.base + (active ? 1 : 0);
        return `
            <button data-reaction="${r.key}" aria-pressed="${active}" title="Beri reaksi ${r.label}" class="group inline-flex flex-1 min-w-0 items-center justify-center gap-1 h-9 px-1.5 rounded-md text-[11px] font-bold transition ${
                active
                    ? 'bg-forest text-gold-light'
                    : 'text-slate-600 dark:text-slate-300 hover:bg-white dark:hover:bg-forest-charcoal hover:text-forest dark:hover:text-gold-light'
            }">
                <span class="text-[15px] leading-none transition-transform group-hover:scale-110">${r.emoji}</span>
                <span class="truncate">${r.label}</span>
                <span class="text-[10px] font-semibold tabular-nums ${active ? 'text-gold-light/90' : 'text-slate-400 dark:text-slate-500'}">${count}</span>
            </button>
        `;
    }).join('');
}

function selectReaction(key) {
    if (!state.currentArticleId) return;
    state.reactions[state.currentArticleId] = state.reactions[state.currentArticleId] === key ? null : key;
    localStorage.setItem(LS.reactions, JSON.stringify(state.reactions));
    renderReactions();
    if (state.reactions[state.currentArticleId]) showToast('Terima kasih atas reaksi Anda!');
}

function renderComments() {
    const container = document.querySelector('[data-comments-list]');
    const badge = document.querySelector('[data-comment-count]');
    if (!container || !state.currentArticleId) return;

    const list = state.comments[state.currentArticleId] || [];
    if (badge) badge.textContent = list.length;

    if (list.length === 0) {
        container.innerHTML = `<p class="text-xs text-slate-500 italic">Belum ada komentar. Jadilah pembaca pertama yang memberikan tanggapan!</p>`;
        return;
    }

    container.innerHTML = list.map((c) => `
        <div class="p-3.5 rounded-xl bg-alabaster/70 dark:bg-forest-charcoal/70 border border-line dark:border-forest-border space-y-1">
            <div class="flex items-center justify-between text-xs">
                <span class="font-extrabold text-forest dark:text-gold-light">${escapeHtml(c.author)}</span>
                <span class="text-[10px] text-slate-400">${escapeHtml(c.time)}</span>
            </div>
            <p class="text-xs sm:text-sm text-slate-700 dark:text-slate-200 leading-relaxed">${escapeHtml(c.text)}</p>
        </div>
    `).join('');
}

function submitComment(form) {
    if (!state.currentArticleId) return;
    const author = form.querySelector('[name="author"]')?.value.trim();
    const text = form.querySelector('[name="text"]')?.value.trim();
    if (!author || !text) return;

    if (!Array.isArray(state.comments[state.currentArticleId])) {
        state.comments[state.currentArticleId] = [];
    }
    state.comments[state.currentArticleId].unshift({
        author,
        text,
        time: new Date().toLocaleString('id-ID', { dateStyle: 'short', timeStyle: 'short' }),
    });
    localStorage.setItem(LS.comments, JSON.stringify(state.comments));
    form.reset();
    renderComments();
    showToast('Komentar Anda terkirim');
}

/* ---------------- TTS ---------------- */
let ttsChunks = [];
let ttsIndex = 0;
let ttsActive = false;
let ttsPaused = false;
let ttsTimer = null;
let ttsVoice = null;

function ttsSupported() {
    return 'speechSynthesis' in window && 'SpeechSynthesisUtterance' in window;
}

function pickIndonesianVoice() {
    if (!ttsSupported()) return null;
    const voices = window.speechSynthesis.getVoices() || [];
    return (
        voices.find((voice) => /^id([-_]|$)/i.test(voice.lang)) ||
        voices.find((voice) => /indones/i.test(voice.name)) ||
        null
    );
}

function loadTtsVoices() {
    if (!ttsSupported()) return;
    ttsVoice = pickIndonesianVoice();
    // Chrome/Safari may return an empty list until voiceschanged fires.
    if (!ttsVoice) {
        window.speechSynthesis.addEventListener('voiceschanged', () => {
            ttsVoice = pickIndonesianVoice();
        }, { once: true });
    }
}

function readerSpeechText() {
    const title = readerTitleEl()?.textContent?.trim() || '';
    const body = readerBodyEl()?.innerText?.replace(/\u00a0/g, ' ').trim() || '';
    return `${title}. ${body}`.replace(/\s+/g, ' ').trim();
}

// Split long text into sentence-sized chunks: Chrome cuts off single long
// utterances and the queue keeps pause/resume working across the article.
function chunkForSpeech(text, max = 200) {
    const chunks = [];
    let buffer = '';
    const push = () => {
        if (buffer) chunks.push(buffer.trim());
        buffer = '';
    };

    (text.match(/[^.!?]+[.!?]+|[^.!?]+$/g) || [text]).forEach((sentence) => {
        const clean = sentence.trim();
        if (!clean) return;

        if (clean.length > max) {
            clean.split(/\s+/).forEach((word) => {
                if ((`${buffer} ${word}`).trim().length > max) push();
                buffer = (`${buffer} ${word}`).trim();
            });
            return;
        }

        if ((`${buffer} ${clean}`).trim().length > max) push();
        buffer = (`${buffer} ${clean}`).trim();
    });
    push();

    return chunks.length ? chunks : [text];
}

function toggleTts() {
    if (!ttsSupported()) {
        showToast('Perangkat Anda tidak mendukung pembaca suara', 'error');
        return;
    }

    if (!ttsActive) {
        startTts();
        return;
    }

    const synth = window.speechSynthesis;
    if (ttsPaused) {
        ttsPaused = false;
        synth.resume();
        updateTtsUi('playing');
    } else {
        ttsPaused = true;
        synth.pause();
        updateTtsUi('paused');
    }
}

function startTts() {
    const text = readerSpeechText();
    if (!text) {
        showToast('Tidak ada teks untuk dibacakan', 'error');
        return;
    }

    if (!ttsVoice) ttsVoice = pickIndonesianVoice();

    ttsChunks = chunkForSpeech(text);
    ttsIndex = 0;
    ttsActive = true;
    ttsPaused = false;

    window.speechSynthesis.cancel();
    clearTimeout(ttsTimer);
    // Chrome silently drops utterances spoken synchronously after cancel().
    ttsTimer = setTimeout(speakNextTtsChunk, 90);

    updateTtsUi('playing');
    showToast('Membacakan berita (Bahasa Indonesia)');
}

function speakNextTtsChunk() {
    if (!ttsActive) return;
    if (ttsIndex >= ttsChunks.length) {
        stopTts();
        return;
    }

    const utterance = new SpeechSynthesisUtterance(ttsChunks[ttsIndex]);
    ttsIndex += 1;
    utterance.lang = 'id-ID';
    if (ttsVoice) utterance.voice = ttsVoice;
    utterance.rate = 1;
    utterance.pitch = 1;
    utterance.onend = () => {
        if (ttsActive) ttsTimer = setTimeout(speakNextTtsChunk, 60);
    };
    utterance.onerror = (event) => {
        const reason = event?.error || '';
        if (reason === 'interrupted' || reason === 'canceled') return;
        stopTts();
        showToast('Pembaca suara gagal dijalankan di perangkat ini', 'error');
    };

    window.speechSynthesis.speak(utterance);
}

function stopTts() {
    clearTimeout(ttsTimer);
    ttsTimer = null;
    ttsChunks = [];
    ttsIndex = 0;
    ttsActive = false;
    ttsPaused = false;
    if (ttsSupported()) {
        window.speechSynthesis.cancel();
        window.speechSynthesis.resume();
    }
    updateTtsUi('idle');
}

function updateTtsUi(mode) {
    document.querySelectorAll('[data-tts]').forEach((btn) => {
        const label = btn.querySelector('[data-tts-label]');
        const icon = btn.querySelector('[data-lucide]');
        const active = mode !== 'idle' && mode !== false;
        btn.setAttribute('aria-pressed', active ? 'true' : 'false');
        if (label) {
            label.textContent = mode === 'playing' ? 'Jeda' : mode === 'paused' ? 'Lanjutkan' : 'Dengarkan';
        }
        if (icon) {
            icon.setAttribute('data-lucide', mode === 'playing' ? 'pause' : mode === 'paused' ? 'play' : 'volume-2');
        }
    });
    createPortalIcons();
}

/* ---------------- Share / copy ---------------- */
function copyText(text, successMsg = 'Tautan berita disalin') {
    if (navigator.clipboard?.writeText) {
        navigator.clipboard.writeText(text).then(() => showToast(successMsg)).catch(() => fallbackCopy(text, successMsg));
    } else {
        fallbackCopy(text, successMsg);
    }
}

function fallbackCopy(text, successMsg) {
    const input = document.createElement('input');
    input.value = text;
    document.body.appendChild(input);
    input.select();
    try {
        document.execCommand('copy');
        showToast(successMsg);
    } catch (e) {
        showToast('Gagal menyalin tautan', 'error');
    }
    input.remove();
}

function shareUrlFor(id) {
    const art = findArticle(id);
    if (art?.url) return art.url;
    return id && state.currentArticleId === id && state.currentArticleUrl
        ? state.currentArticleUrl
        : window.location.href;
}

function copyArticleLink(id) {
    copyText(shareUrlFor(id || state.currentArticleId));
}

function shareWhatsApp(id) {
    const articleId = id || state.currentArticleId;
    const art = findArticle(articleId);
    const title = art?.title || readerTitleEl()?.textContent || 'Berita Jabar Istimewa';
    const url = shareUrlFor(articleId);
    window.open(`https://wa.me/?text=${encodeURIComponent(`${title} — Baca selengkapnya di ${url}`)}`, '_blank');
}

function initNativeShareButtons() {
    if (!navigator.share) return;
    document.querySelectorAll('[data-share-native]').forEach((btn) => btn.classList.remove('hidden'));
}

function shareNative(btn) {
    const title = btn.dataset.shareTitle || readerTitleEl()?.textContent?.trim() || document.title;
    const url = btn.dataset.shareUrl || window.location.href;

    if (!navigator.share) {
        copyText(url);
        return;
    }

    navigator.share({ title, text: title, url }).catch(() => {});
}

/* ---------------- Hero carousel ---------------- */
function heroSlides() {
    return Array.from(document.querySelectorAll('[data-hero-slide]'));
}

function showHeroSlide(index) {
    const slides = heroSlides();
    if (slides.length === 0) return;
    state.heroIndex = (index + slides.length) % slides.length;
    slides.forEach((slide, i) => slide.classList.toggle('hidden', i !== state.heroIndex));

    document.querySelectorAll('[data-hero-dot]').forEach((dot, i) => {
        const active = i === state.heroIndex;
        dot.classList.toggle('w-5', active);
        dot.classList.toggle('bg-gold', active);
        dot.classList.toggle('w-1.5', !active);
        dot.classList.toggle('bg-white/55', !active);
    });
}

function stepHero(delta) {
    showHeroSlide(state.heroIndex + delta);
}

function startHeroAutoPlay() {
    clearInterval(state.heroTimer);
    if (!state.heroAutoPlay) return;
    state.heroTimer = setInterval(() => stepHero(1), 6500);
}

function toggleHeroAutoPlay() {
    state.heroAutoPlay = !state.heroAutoPlay;
    const btn = document.getElementById('heroAutoPlayIcon');
    if (btn) btn.setAttribute('data-lucide', state.heroAutoPlay ? 'pause' : 'play');
    createPortalIcons();
    startHeroAutoPlay();
}

/* ---------------- Spotlight ---------------- */
function selectSpotlight(id) {
    const videos = portalData().spotlight || [];
    const video = videos.find((v) => String(v.id) === String(id)) || videos[0];
    if (!video) return;
    state.spotlightId = video.id;

    const img = document.getElementById('spotlightImg');
    const tag = document.getElementById('spotlightTag');
    const title = document.getElementById('spotlightTitle');
    const desc = document.getElementById('spotlightDesc');
    const meta = document.getElementById('spotlightDurationViews');

    if (img) img.src = video.thumb;
    if (tag) tag.textContent = video.tag;
    if (title) title.textContent = video.title;
    if (desc) desc.textContent = video.desc;
    if (meta) {
        meta.textContent = video.duration ? `Durasi ${video.duration} • ${video.views}` : `${video.views}`;
    }

    document.querySelectorAll('[data-spotlight-id]').forEach((btn) => {
        const selected = String(btn.dataset.spotlightId) === String(video.id);
        btn.classList.toggle('border-gold', selected);
        btn.classList.toggle('ring-2', selected);
        btn.classList.toggle('ring-gold/40', selected);
        btn.classList.toggle('bg-white/10', selected);
        btn.classList.toggle('border-white/15', !selected);
        btn.classList.toggle('bg-black/25', !selected);
    });

    document.querySelectorAll('[data-open-video]').forEach((btn) => {
        btn.dataset.videoId = video.id;
    });
}

/* ---------------- Video modal ---------------- */
function openVideoModal(videoId) {
    const modal = document.getElementById('videoModal');
    const videos = portalData().spotlight || [];
    const video = videos.find((v) => String(v.id) === String(videoId)) || videos[0];
    if (!modal || !video) return;

    const img = document.getElementById('videoModalThumb');
    const title = document.getElementById('videoModalTitle');
    const desc = document.getElementById('videoModalDesc');
    const duration = document.getElementById('videoDurationLabel');

    if (img) img.src = video.thumb;
    if (title) title.textContent = video.title;
    if (desc) desc.textContent = video.desc;
    if (duration) duration.textContent = video.duration || '';

    const punyaEmbed = pasangEmbed('videoEmbedWrap', video);

    modal.classList.remove('hidden');
    lockBody(true);
    state.videoPlaying = true;
    updateVideoUi(true);
    clearInterval(state.videoTimer);

    if (!punyaEmbed) {
        showToast('Sumber video belum tersedia untuk tayangan ini.', 'error');
        state.videoTimer = setInterval(() => {
            const bar = document.getElementById('videoProgressBar');
            if (!bar || !state.videoPlaying) return;
            const current = parseFloat(bar.dataset.progress || '12');
            const next = current >= 100 ? 12 : current + 0.6;
            bar.dataset.progress = next;
            bar.style.width = `${next}%`;
        }, 220);
    }
}

function closeVideoModal() {
    const modal = document.getElementById('videoModal');
    if (!modal) return;
    modal.classList.add('hidden');
    kosongkanEmbed('videoEmbedWrap');
    lockBody(false);
    clearInterval(state.videoTimer);
    state.videoPlaying = false;
}

function toggleVideoPlay() {
    state.videoPlaying = !state.videoPlaying;
    updateVideoUi(state.videoPlaying);
}

function updateVideoUi(playing) {
    const status = document.getElementById('videoStatusText');
    const icon = document.querySelector('#videoPlayIconWrap svg, #videoPlayIconWrap i');
    if (status) status.textContent = playing ? 'Sedang Memutar...' : 'Dijeda';
    if (icon) icon.setAttribute('data-lucide', playing ? 'pause' : 'play');
    createPortalIcons();
}

/* ---------------- Shorts modal ---------------- */
function shortsList() {
    return portalData().shorts || [];
}

function openShorts(index) {
    state.currentShortIndex = index;
    renderShortModal();
    const modal = document.getElementById('shortsModal');
    if (!modal) return;
    modal.classList.remove('hidden');
    lockBody(true);
    clearInterval(state.shortTimer);
    state.shortTimer = setInterval(() => {
        if (embedAktif('shortsEmbedWrap')) return;
        const bar = document.getElementById('shortsProgressBar');
        if (!bar) return;
        const current = parseFloat(bar.dataset.progress || '5');
        const next = current >= 100 ? 5 : current + 0.5;
        bar.dataset.progress = next;
        bar.style.width = `${next}%`;
    }, 220);
}

function renderShortModal() {
    const list = shortsList();
    const video = list[state.currentShortIndex];
    if (!video) return;

    const thumb = document.getElementById('shortsModalThumb');
    const title = document.getElementById('shortsModalTitle');
    const desc = document.getElementById('shortsModalDesc');
    const views = document.getElementById('shortsViewsLabel');
    const duration = document.getElementById('shortsDurationLabel');
    const likeCircle = document.getElementById('shortsLikeCircle');
    const likeCount = document.getElementById('shortsLikeCount');
    const liked = state.shortLikes.includes(video.id);

    if (thumb) thumb.src = video.thumb;
    if (title) title.textContent = video.title;
    if (desc) desc.textContent = video.desc;

    const viewsText = String(video.views || '0');
    if (views) views.textContent = /tayangan/i.test(viewsText) ? viewsText : `${viewsText} tayangan`;
    if (duration) duration.textContent = video.duration || '';

    const pemisah = document.getElementById('shortsMetaSeparator');
    if (pemisah) pemisah.classList.toggle('hidden', !video.duration);

    const punyaEmbed = pasangEmbed('shortsEmbedWrap', video);
    if (!punyaEmbed) {
        showToast('Sumber video belum tersedia untuk short ini.', 'error');
    }
    if (likeCircle) {
        likeCircle.classList.toggle('bg-red-600', liked);
        likeCircle.classList.toggle('border-red-500', liked);
    }
    if (likeCount) {
        likeCount.textContent = `${video.likes + (liked ? 1 : 0)}`;
    }
    const likeIcon = document.querySelector('#shortsLikeCircle svg, #shortsLikeCircle i');
    if (likeIcon) likeIcon.classList.toggle('fill-current', liked);
    createPortalIcons();
}

function closeShortsModal() {
    const modal = document.getElementById('shortsModal');
    if (!modal) return;
    modal.classList.add('hidden');
    kosongkanEmbed('shortsEmbedWrap');
    lockBody(false);
    clearInterval(state.shortTimer);
}

function stepShort(delta) {
    const len = shortsList().length;
    if (len === 0) return;
    state.currentShortIndex = (state.currentShortIndex + delta + len) % len;
    const bar = document.getElementById('shortsProgressBar');
    if (bar) {
        bar.dataset.progress = 5;
        bar.style.width = '5%';
    }
    renderShortModal();
}

function toggleShortLike() {
    const video = shortsList()[state.currentShortIndex];
    if (!video) return;
    const idx = state.shortLikes.indexOf(video.id);
    if (idx >= 0) {
        state.shortLikes.splice(idx, 1);
    } else {
        state.shortLikes.push(video.id);
        showToast('Anda menyukai Jabar Short ini');
    }
    localStorage.setItem(LS.shortLikes, JSON.stringify(state.shortLikes));
    renderShortModal();
}

function shareShort() {
    const video = shortsList()[state.currentShortIndex];
    if (video) copyText(`${video.title} — Jabar Shorts ${window.location.origin}`, 'Tautan short disalin');
}

/* ---------------- Weather tabs ---------------- */
function selectWeather(city) {
    document.querySelectorAll('[data-weather-tab]').forEach((tab) => {
        const active = tab.dataset.weatherTab === city;
        tab.classList.toggle('bg-forest', active);
        tab.classList.toggle('text-white', active);
        tab.classList.toggle('bg-alabaster', !active);
        tab.classList.toggle('text-slate-600', !active);
    });
    document.querySelectorAll('[data-weather-panel]').forEach((panel) => {
        panel.classList.toggle('hidden', panel.dataset.weatherPanel !== city);
    });
}

/* ---------------- Jadwal Shalat ---------------- */
const PRAYER_ORDER = ['subuh', 'dzuhur', 'ashar', 'maghrib', 'isya'];
const PRAYER_LABEL = { subuh: 'Subuh', dzuhur: 'Dzuhur', ashar: 'Ashar', maghrib: 'Maghrib', isya: 'Isya' };
const prayerState = { city: null, timer: null };

function prayerWidgetData() {
    const el = document.getElementById('prayerWidget');
    if (!el) return null;
    try {
        return {
            cities: JSON.parse(el.dataset.prayerCities || '{}'),
            defaultCity: el.dataset.prayerDefault || null,
        };
    } catch (e) {
        return null;
    }
}

function prayerDateKey(date = new Date()) {
    return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
}

function prayerApiDate(date = new Date()) {
    return `${String(date.getDate()).padStart(2, '0')}-${String(date.getMonth() + 1).padStart(2, '0')}-${date.getFullYear()}`;
}

function prayerMinutes(value) {
    const [h, m] = String(value || '0:0').split(':').map((n) => parseInt(n, 10) || 0);
    return h * 60 + m;
}

function updatePrayerCountdown(times) {
    if (!times || !document.getElementById('prayerWidget')) return;
    const now = new Date();
    const nowMin = now.getHours() * 60 + now.getMinutes() + now.getSeconds() / 60;
    let next = PRAYER_ORDER.find((key) => times[key] && prayerMinutes(times[key]) > nowMin);
    const isTomorrow = !next;
    if (!next) next = 'subuh';

    document.querySelectorAll('[data-prayer-time]').forEach((cell) => {
        const active = cell.dataset.prayerTime === next;
        cell.classList.toggle('bg-white/10', active);
        cell.classList.toggle('ring-1', active);
        cell.classList.toggle('ring-gold/40', active);
        cell.querySelector('[data-prayer-value]')?.classList.toggle('text-gold-light', active);
    });

    const label = document.querySelector('[data-prayer-next-label]');
    if (label) label.textContent = PRAYER_LABEL[next] || '—';
    const timeEl = document.querySelector('[data-prayer-next-time]');
    if (timeEl) timeEl.textContent = times[next] || '--:--';

    const countdown = document.querySelector('[data-prayer-countdown]');
    if (countdown) {
        let diff = prayerMinutes(times[next]) - nowMin;
        if (diff < 0 || isTomorrow) diff += 24 * 60;
        const total = Math.max(0, Math.round(diff));
        const h = Math.floor(total / 60);
        const m = total % 60;
        countdown.textContent = h > 0 ? `dalam ${h} jam ${m} menit` : `dalam ${m} menit`;
    }
}

function renderPrayerTimes(city, times) {
    if (!times) return;
    document.querySelectorAll('[data-prayer-value]').forEach((el) => {
        const value = times[el.dataset.prayerValue];
        if (value && String(value).includes(':')) el.textContent = value;
    });
    const cityLabel = document.querySelector('[data-prayer-city-label]');
    if (cityLabel) cityLabel.textContent = city;
    updatePrayerCountdown(times);
}

async function fetchPrayerTimes(city) {
    const info = prayerWidgetData()?.cities?.[city];
    if (!info || info.lat == null || info.lng == null) return null;

    const cacheKey = `ji_prayer_${city}_${prayerDateKey()}`;
    try {
        const cached = JSON.parse(localStorage.getItem(cacheKey) || 'null');
        if (cached && cached.subuh) return cached;
    } catch (e) {
        // cache tidak valid, lanjut fetch
    }

    try {
        const url = `https://api.aladhan.com/v1/timings/${prayerApiDate()}?latitude=${info.lat}&longitude=${info.lng}&method=20&school=0`;
        const res = await fetch(url, { headers: { Accept: 'application/json' } });
        if (!res.ok) return null;
        const payload = await res.json();
        const timings = payload?.data?.timings;
        if (!timings) return null;

        const clean = (v) => String(v || '').split(' ')[0];
        const times = {
            subuh: clean(timings.Fajr),
            dzuhur: clean(timings.Dhuhr),
            ashar: clean(timings.Asr),
            maghrib: clean(timings.Maghrib),
            isya: clean(timings.Isha),
        };
        try {
            localStorage.setItem(cacheKey, JSON.stringify(times));
        } catch (e) {
            // abaikan bila storage penuh/diblokir
        }
        return times;
    } catch (e) {
        return null;
    }
}

function applyPrayerCity(city) {
    const info = prayerWidgetData()?.cities?.[city];
    if (!info) return;

    prayerState.city = city;
    renderPrayerTimes(city, info);

    document.querySelectorAll('[data-prayer-city]').forEach((tab) => {
        const active = tab.dataset.prayerCity === city;
        tab.classList.toggle('bg-gold', active);
        tab.classList.toggle('text-forest-dark', active);
        tab.classList.toggle('border-gold', active);
        tab.classList.toggle('bg-white/10', !active);
        tab.classList.toggle('text-emerald-50/90', !active);
        tab.classList.toggle('border-white/10', !active);
    });

    fetchPrayerTimes(city).then((live) => {
        if (live && prayerState.city === city) renderPrayerTimes(city, live);
    });
}

function initPrayerWidget() {
    const data = prayerWidgetData();
    if (!data) return;

    const city = (prayerState.city && data.cities[prayerState.city])
        ? prayerState.city
        : (data.defaultCity && data.cities[data.defaultCity] ? data.defaultCity : Object.keys(data.cities)[0]);
    if (!city) return;

    applyPrayerCity(city);

    clearInterval(prayerState.timer);
    prayerState.timer = setInterval(() => {
        const shown = {};
        document.querySelectorAll('[data-prayer-value]').forEach((el) => {
            shown[el.dataset.prayerValue] = el.textContent.trim();
        });
        updatePrayerCountdown(shown);
    }, 30000);
}

/* ---------------- Misc ---------------- */
function stopAllMedia() {
    stopTts();
    clearInterval(state.videoTimer);
    clearInterval(state.shortTimer);
}

function initHeaderScroll() {
    const header = document.getElementById('mainHeader');
    const backToTop = document.getElementById('backToTopBtn');
    const onScroll = () => {
        const y = window.scrollY;
        header?.classList.toggle('is-scrolled', y > 8);
        backToTop?.classList.toggle('hidden', y < 420);
    };
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
}

function syncReaderPage() {
    const reader = document.querySelector('[data-reader-static]');
    if (!reader) {
        stopTts();
        return;
    }
    state.currentArticleId = reader.dataset.articleId || null;
    state.currentArticleUrl = window.location.href;
    initReader(state.currentArticleId);
}

function initReaderListeners() {
    document.querySelector('[data-reader-scroll]')?.addEventListener('scroll', updateReadingProgress, { passive: true });
    window.addEventListener('scroll', () => {
        if (!document.querySelector('[data-reader-static]')) return;
        updateReadingProgress();
    }, { passive: true });

    syncReaderPage();
}

function handleOpenArticle(id, url) {
    const target = url || findArticle(id)?.url;
    if (target) window.location.href = target;
}

/* ---------------- Galeri Berita: panggung 1 foto + auto-slide ---------------- */
const GALERI_JEDA_MS = 6500;
const GALERI_EASE = 'cubic-bezier(0.22, 0.61, 0.36, 1)';
const GALERI_ALASAN_JEDA = new WeakMap();

function galeriKurangiGerak() {
    return !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
}

function galeriItems(root) {
    return root ? Array.from(root.querySelectorAll('[data-galeri-item]')) : [];
}

function galeriIndexAktif(root) {
    return Math.max(0, Number.parseInt(root?.dataset.galeriIndex || '0', 10) || 0);
}

function galeriNomor(n) {
    return String(n).padStart(2, '0');
}

/**
 * Mode slide berputar melingkar (auto-slide tidak pernah berhenti di foto terakhir);
 * mode pagination berhenti di halaman pertama/terakhir seperti halaman artikel.
 */
function galeriTarget(root, index) {
    const jumlah = galeriItems(root).length;
    if (jumlah === 0) return 0;
    if (root?.dataset.galeriAutoplay === '1') return ((index % jumlah) + jumlah) % jumlah;
    return Math.max(0, Math.min(index, jumlah - 1));
}

function galeriGeser(root, index, animasikan) {
    const track = root?.querySelector('[data-galeri-track]');
    if (!track || galeriItems(root).length === 0) return;

    // Tiap slide selebar panggung (w-full) dan track tidak melebar, jadi
    // 100% transform = tepat satu slide. Tidak ada foto yang menyembul.
    track.style.transition = animasikan && !galeriKurangiGerak() ? `transform 520ms ${GALERI_EASE}` : 'none';
    track.style.transform = `translateX(-${index * 100}%)`;
}

function terapkanGaleri(root, index, smooth = true) {
    if (!root) return;
    const items = galeriItems(root);
    if (items.length === 0) return;

    const target = galeriTarget(root, index);
    root.dataset.galeriIndex = String(target);
    galeriGeser(root, target, smooth);
    perbaruiGaleriUi(root, target);
}

/**
 * Perbarui counter, segmen, dan caption tanpa menggeser track.
 * Dipakai tombol, segmen, maupun hasil geseran manual (swipe).
 */
function perbaruiGaleriUi(root, index) {
    if (!root) return;
    const items = galeriItems(root);
    if (items.length === 0) return;

    const target = galeriTarget(root, index);

    const counter = root.querySelector('[data-galeri-counter]');
    if (counter) counter.textContent = `${galeriNomor(target + 1)} / ${galeriNomor(items.length)}`;

    root.querySelectorAll('[data-galeri-dot]').forEach((dot, i) => {
        dot.setAttribute('aria-selected', i === target ? 'true' : 'false');
    });

    const caption = root.querySelector('[data-galeri-caption]');
    if (caption) caption.textContent = items[target]?.dataset.keterangan || '';

    items.forEach((item, i) => item.setAttribute('aria-hidden', i === target ? 'false' : 'true'));

    // Pagination berhenti di tepi; slide berputar jadi tombolnya selalu aktif.
    if (root.dataset.galeriAutoplay !== '1') {
        const prev = root.querySelector('[data-galeri-prev]');
        const next = root.querySelector('[data-galeri-next]');
        if (prev) prev.disabled = target === 0;
        if (next) next.disabled = target >= items.length - 1;
    }

    // Track di-clip, jadi lazy loading bisa tertunda: siapkan gambar berikutnya lebih dulu.
    const berikut = items[(target + 1) % items.length]?.querySelector('img');
    if (berikut && !berikut.complete) {
        const pratinjau = new Image();
        pratinjau.src = berikut.src;
    }
}

function galeriJedaTambah(root, alasan) {
    const set = GALERI_ALASAN_JEDA.get(root) || new Set();
    GALERI_ALASAN_JEDA.set(root, set);
    if (set.has(alasan)) return;
    set.add(alasan);
    setopGaleriAuto(root);
}

function galeriJedaHapus(root, alasan) {
    const set = GALERI_ALASAN_JEDA.get(root);
    if (!set || !set.has(alasan)) return;
    set.delete(alasan);
    if (set.size === 0) jalanGaleriAuto(root);
}

function setopGaleriAuto(root) {
    if (root?.__galeriTimer) {
        window.clearInterval(root.__galeriTimer);
        root.__galeriTimer = null;
    }
}

function jalanGaleriAuto(root) {
    setopGaleriAuto(root);
    if (!root || root.dataset.galeriAutoplay !== '1') return;
    if (galeriItems(root).length < 2 || galeriKurangiGerak()) return;
    if ((GALERI_ALASAN_JEDA.get(root) || new Set()).size > 0) return;

    root.__galeriTimer = window.setInterval(() => {
        if (!root.isConnected || document.hidden || root.dataset.galeriKasat === '0') {
            setopGaleriAuto(root);
            return;
        }
        terapkanGaleri(root, galeriIndexAktif(root) + 1);
    }, GALERI_JEDA_MS);
}

/** Jeda saat kursor di atas panggung atau ada elemen di dalamnya yang terfokus. */
function pasangGaleriJeda(root) {
    if (root.dataset.galeriJedaSiap === '1') return;
    root.dataset.galeriJedaSiap = '1';

    const viewport = root.querySelector('[data-galeri-viewport]') || root;
    viewport.addEventListener('pointerenter', () => galeriJedaTambah(root, 'hover'));
    viewport.addEventListener('pointerleave', () => galeriJedaHapus(root, 'hover'));
    root.addEventListener('focusin', () => galeriJedaTambah(root, 'fokus'));
    root.addEventListener('focusout', (e) => {
        if (!root.contains(e.relatedTarget)) galeriJedaHapus(root, 'fokus');
    });
}

/** Hanya jalan ketika panggung terlihat, agar tidak berputar di luar layar. */
function pasangGaleriKasat(root) {
    if (root.dataset.galeriKasatSiap === '1') return;
    root.dataset.galeriKasatSiap = '1';

    if (!('IntersectionObserver' in window)) {
        root.dataset.galeriKasat = '1';
        return;
    }

    const observer = new IntersectionObserver((entries) => {
        const terlihat = entries.some((entry) => entry.isIntersecting);
        root.dataset.galeriKasat = terlihat ? '1' : '0';
        if (terlihat) jalanGaleriAuto(root);
        else setopGaleriAuto(root);
    }, { threshold: 0.2 });

    observer.observe(root);
    root.__galeriObserver = observer;
}

/** Seret horizontal (mouse/touch) untuk berpindah slide; geseran vertikal tetap menggulung halaman. */
function pasangGaleriSeret(root) {
    const viewport = root.querySelector('[data-galeri-viewport]');
    const track = root.querySelector('[data-galeri-track]');
    if (!viewport || !track || viewport.dataset.galeriSeret === '1') return;
    viewport.dataset.galeriSeret = '1';

    const drag = { aktif: false, id: null, x0: 0, y0: 0, dx: 0, vertikal: false };

    viewport.addEventListener('pointerdown', (e) => {
        if (e.pointerType === 'mouse' && e.button !== 0) return;
        if (e.target.closest('button')) return;
        if (galeriItems(root).length < 2) return;

        drag.aktif = true;
        drag.id = e.pointerId;
        drag.x0 = e.clientX;
        drag.y0 = e.clientY;
        drag.dx = 0;
        drag.vertikal = false;

        galeriJedaTambah(root, 'seret');
        track.style.transition = 'none';
        viewport.setPointerCapture?.(drag.id);
    });

    viewport.addEventListener('pointermove', (e) => {
        if (!drag.aktif || e.pointerId !== drag.id) return;

        const geserX = e.clientX - drag.x0;
        const geserY = e.clientY - drag.y0;
        if (!drag.vertikal && Math.abs(geserY) > Math.abs(geserX) && Math.abs(geserY) > 10) {
            drag.vertikal = true;
        }
        if (drag.vertikal) return;

        drag.dx = geserX;
        const dasar = -(galeriIndexAktif(root) * (viewport.clientWidth || 1));
        track.style.transform = `translate3d(${dasar + geserX}px, 0, 0)`;
    });

    const selesai = (e) => {
        if (!drag.aktif || (e && e.pointerId !== drag.id)) return;
        drag.aktif = false;

        const lebar = viewport.clientWidth || 1;
        const langkah = Math.abs(drag.dx) > lebar * 0.16 ? (drag.dx < 0 ? 1 : -1) : 0;
        drag.dx = 0;

        viewport.releasePointerCapture?.(drag.id);
        galeriJedaHapus(root, 'seret');
        terapkanGaleri(root, galeriIndexAktif(root) + langkah);
    };

    viewport.addEventListener('pointerup', selesai);
    viewport.addEventListener('pointercancel', selesai);
    viewport.addEventListener('lostpointercapture', selesai);
}

function langkahGaleri(root, delta) {
    terapkanGaleri(root, galeriIndexAktif(root) + delta);
}

function initGaleriBerita() {
    document.querySelectorAll('[data-galeri]').forEach((root) => {
        // Idempoten: jangan bind ulang, cukup sinkronkan state setelah morph Livewire.
        if (root.dataset.galeriSiap === '1') {
            terapkanGaleri(root, galeriIndexAktif(root), false);
            jalanGaleriAuto(root);
            return;
        }

        root.dataset.galeriSiap = '1';
        terapkanGaleri(root, 0, false);
        pasangGaleriSeret(root);
        pasangGaleriJeda(root);
        pasangGaleriKasat(root);
        jalanGaleriAuto(root);
    });

    if (!window.__galeriVisibilitasSiap) {
        window.__galeriVisibilitasSiap = true;
        document.addEventListener('visibilitychange', () => {
            document.querySelectorAll('[data-galeri]').forEach((root) => {
                if (document.hidden) setopGaleriAuto(root);
                else jalanGaleriAuto(root);
            });
        });
    }
}

/* ---------------- Event delegation ---------------- */
function bindGlobalEvents() {
    document.addEventListener('click', (event) => {
        const saveBtn = event.target.closest('[data-save-id]');
        if (saveBtn) {
            event.preventDefault();
            event.stopPropagation();
            toggleSaved(saveBtn.dataset.saveId);
            return;
        }

        const unsave = event.target.closest('[data-unsave-id]');
        if (unsave) {
            event.preventDefault();
            toggleSaved(unsave.dataset.unsaveId);
            return;
        }

        const back = event.target.closest('[data-reader-back]');
        if (back) {
            event.preventDefault();
            if (history.length > 1) history.back();
            else window.location.href = back.getAttribute('href');
            return;
        }

        const target = event.target.closest('[data-open-article]');
        if (target) {
            event.preventDefault();
            handleOpenArticle(target.dataset.openArticle, target.dataset.openUrl);
            return;
        }

        const category = event.target.closest('[data-category]');
        if (category) {
            // Di halaman berita biarkan anchor menuju URL kategori yang ramah SEO.
            if (!isBeranda()) return;
            event.preventDefault();
            goCategory(category.dataset.category, category.dataset.kategori, category.dataset.label);
            return;
        }

        const tab = event.target.closest('[data-feed-tab]');
        if (tab) {
            event.preventDefault();
            dispatchLivewire('portal-set-tab', { tab: tab.dataset.feedTab });
            return;
        }

        const view = event.target.closest('[data-view-mode]');
        if (view) {
            event.preventDefault();
            dispatchLivewire('portal-set-view', { mode: view.dataset.viewMode });
            return;
        }

        const region = event.target.closest('[data-region]');
        if (region) {
            event.preventDefault();
            goRegion(region.dataset.region);
            closeRegionSheet();
            return;
        }

        const weatherTab = event.target.closest('[data-weather-tab]');
        if (weatherTab) {
            event.preventDefault();
            selectWeather(weatherTab.dataset.weatherTab);
            return;
        }

        const prayerCity = event.target.closest('[data-prayer-city]');
        if (prayerCity) {
            event.preventDefault();
            applyPrayerCity(prayerCity.dataset.prayerCity);
            return;
        }

        const spotlight = event.target.closest('[data-spotlight-id]');
        if (spotlight) {
            event.preventDefault();
            selectSpotlight(spotlight.dataset.spotlightId);
            return;
        }

        const shortCard = event.target.closest('[data-short-index]');
        if (shortCard) {
            event.preventDefault();
            openShorts(Number(shortCard.dataset.shortIndex));
            return;
        }

        const videoBtn = event.target.closest('[data-open-video]');
        if (videoBtn) {
            event.preventDefault();
            openVideoModal(videoBtn.dataset.videoId || state.spotlightId);
            return;
        }

        const reaction = event.target.closest('[data-reaction]');
        if (reaction) {
            event.preventDefault();
            selectReaction(reaction.dataset.reaction);
            return;
        }

        const fontBtn = event.target.closest('[data-font-size]');
        if (fontBtn) {
            event.preventDefault();
            applyReaderFont(fontBtn.dataset.fontSize);
            return;
        }

        if (event.target.closest('[data-tts]')) {
            event.preventDefault();
            toggleTts();
            return;
        }

        if (event.target.closest('[data-reader-bookmark]')) {
            event.preventDefault();
            toggleSaved(state.currentArticleId);
            return;
        }

        if (event.target.closest('[data-share-native]')) {
            event.preventDefault();
            shareNative(event.target.closest('[data-share-native]'));
            return;
        }

        const shareBtn = event.target.closest('[data-share-copy]');
        if (shareBtn) {
            event.preventDefault();
            copyArticleLink(shareBtn.dataset.shareCopy || state.currentArticleId);
            return;
        }

        if (event.target.closest('[data-share-wa]')) {
            event.preventDefault();
            shareWhatsApp();
            return;
        }

        if (event.target.closest('[data-toggle-theme]')) {
            event.preventDefault();
            toggleTheme();
            return;
        }

        if (event.target.closest('[data-open-search]')) {
            event.preventDefault();
            openSearchOverlay();
            return;
        }

        if (event.target.closest('[data-open-saved]')) {
            event.preventDefault();
            openSavedDrawer();
            return;
        }

        if (event.target.closest('[data-open-regions]')) {
            event.preventDefault();
            openRegionSheet();
            return;
        }

        if (event.target.closest('[data-close-video]')) {
            event.preventDefault();
            closeVideoModal();
            return;
        }

        if (event.target.closest('[data-close-shorts]')) {
            event.preventDefault();
            closeShortsModal();
            return;
        }

        if (event.target.closest('[data-close-saved]')) {
            event.preventDefault();
            closeSavedDrawer();
            return;
        }

        if (event.target.closest('[data-close-regions]')) {
            event.preventDefault();
            closeRegionSheet();
            return;
        }

        if (event.target.closest('[data-close-search]')) {
            event.preventDefault();
            closeSearchOverlay();
            return;
        }

        if (event.target.closest('[data-hero-step]')) {
            event.preventDefault();
            stepHero(Number(event.target.closest('[data-hero-step]').dataset.heroStep));
            return;
        }

        const heroDot = event.target.closest('[data-hero-dot]');
        if (heroDot) {
            event.preventDefault();
            showHeroSlide(Number(heroDot.dataset.heroDot));
            return;
        }

        const galeriPrev = event.target.closest('[data-galeri-prev]');
        if (galeriPrev) {
            event.preventDefault();
            langkahGaleri(galeriPrev.closest('[data-galeri]'), -1);
            return;
        }

        const galeriNext = event.target.closest('[data-galeri-next]');
        if (galeriNext) {
            event.preventDefault();
            langkahGaleri(galeriNext.closest('[data-galeri]'), 1);
            return;
        }

        const galeriDot = event.target.closest('[data-galeri-dot]');
        if (galeriDot) {
            event.preventDefault();
            terapkanGaleri(galeriDot.closest('[data-galeri]'), Number(galeriDot.dataset.galeriDot) || 0);
            return;
        }

        if (event.target.closest('#heroAutoPlayToggle')) {
            event.preventDefault();
            toggleHeroAutoPlay();
            return;
        }

        if (event.target.closest('[data-scroll-shorts]')) {
            event.preventDefault();
            const amount = Number(event.target.closest('[data-scroll-shorts]').dataset.scrollShorts);
            document.getElementById('shortVideosCarousel')?.scrollBy({ left: amount, behavior: 'smooth' });
            return;
        }

        if (event.target.closest('[data-toggle-video-play]')) {
            event.preventDefault();
            toggleVideoPlay();
            return;
        }

        if (event.target.closest('[data-step-short]')) {
            event.preventDefault();
            stepShort(Number(event.target.closest('[data-step-short]').dataset.stepShort));
            return;
        }

        if (event.target.closest('[data-short-like]')) {
            event.preventDefault();
            toggleShortLike();
            return;
        }

        if (event.target.closest('[data-short-share]')) {
            event.preventDefault();
            shareShort();
            return;
        }

        if (event.target.closest('[data-apply-search]')) {
            event.preventDefault();
            applySearchToFeed();
            return;
        }

        if (event.target.closest('[data-clear-search]')) {
            event.preventDefault();
            const input = document.getElementById('overlaySearchInput');
            if (input) input.value = '';
            renderSearchResults('');
            return;
        }
    });

    // Backdrop clicks
    document.getElementById('searchOverlay')?.addEventListener('click', (e) => {
        if (e.target.id === 'searchOverlay') closeSearchOverlay();
    });
    document.getElementById('savedDrawerBackdrop')?.addEventListener('click', (e) => {
        if (e.target.id === 'savedDrawerBackdrop') closeSavedDrawer();
    });
    document.getElementById('regionSheetBackdrop')?.addEventListener('click', (e) => {
        if (e.target.id === 'regionSheetBackdrop') closeRegionSheet();
    });
    document.getElementById('videoModal')?.addEventListener('click', (e) => {
        if (e.target.id === 'videoModal') closeVideoModal();
    });
    document.getElementById('shortsModal')?.addEventListener('click', (e) => {
        if (e.target.id === 'shortsModal') closeShortsModal();
    });

    // Search input
    const overlayInput = document.getElementById('overlaySearchInput');
    overlayInput?.addEventListener('input', (e) => renderSearchResults(e.target.value));
    overlayInput?.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            applySearchToFeed();
        }
    });

    // Dark mode / search shortcut
    document.addEventListener('keydown', (e) => {
        const tag = document.activeElement?.tagName;
        const typing = ['INPUT', 'TEXTAREA', 'SELECT'].includes(tag);

        if (!typing && (e.key === 'ArrowLeft' || e.key === 'ArrowRight')) {
            const galeri = document.activeElement?.closest?.('[data-galeri]');
            if (galeri) {
                e.preventDefault();
                langkahGaleri(galeri, e.key === 'ArrowRight' ? 1 : -1);
                return;
            }
        }

        if (e.key === '/' && !typing) {
            e.preventDefault();
            openSearchOverlay();
        }
        if (e.key === 'Escape') {
            closeSearchOverlay();
            closeSavedDrawer();
            closeRegionSheet();
            closeVideoModal();
            closeShortsModal();
        }
    });

    document.querySelectorAll('[data-comment-form]').forEach((form) => {
        form.addEventListener('submit', (e) => {
            e.preventDefault();
            submitComment(form);
        });
    });

    document.querySelectorAll('[data-mobile-nav]').forEach((btn) => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            const target = btn.dataset.mobileNav;
            if (target === 'regions') openRegionSheet();
            else if (target === 'saved') openSavedDrawer();
            else if (target === 'search') openSearchOverlay();
            else if (target) scrollToSection(target);
        });
    });

    window.addEventListener('scroll', () => {
        const bar = document.querySelector('[data-reading-progress]');
        if (bar && !document.querySelector('[data-reader-scroll]')) updateReadingProgress();
    }, { passive: true });

    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            clearInterval(state.heroTimer);
            clearInterval(state.videoTimer);
            clearInterval(state.shortTimer);
        } else if (state.heroAutoPlay) {
            startHeroAutoPlay();
        }
    });
}

/* ---------------- Livewire ---------------- */
function startPageProgress() {
    const bar = document.getElementById('pageProgress');
    if (!bar) return;
    const fill = bar.firstElementChild;
    bar.classList.remove('opacity-0');
    bar.classList.add('opacity-100');
    fill.style.width = '65%';
}

function finishPageProgress() {
    const bar = document.getElementById('pageProgress');
    if (!bar) return;
    const fill = bar.firstElementChild;
    fill.style.width = '100%';
    setTimeout(() => {
        bar.classList.remove('opacity-100');
        bar.classList.add('opacity-0');
        setTimeout(() => { fill.style.width = '0'; }, 250);
    }, 200);
}

function registerLivewireEvents() {
    if (!window.Livewire) return;

    if (typeof Livewire.hook === 'function') {
        Livewire.hook('commit', ({ succeed, fail }) => {
            startPageProgress();
            succeed(() => {
                finishPageProgress();
                createPortalIcons();
                applySavedState();
                initPrayerWidget();
                initGaleriBerita();
            });
            if (typeof fail === 'function') {
                fail(() => finishPageProgress());
            }
        });
    }
}

/* ---------------- Boot ---------------- */
function boot() {
    initTheme();
    createPortalIcons();
    initHeaderScroll();
    initReaderListeners();
    loadTtsVoices();
    bindGlobalEvents();
    updateSavedBadges();
    applySavedState();
    initNativeShareButtons();
    showHeroSlide(0);
    startHeroAutoPlay();
    initGaleriBerita();

    const firstSpotlight = (portalData().spotlight || [])[0];
    if (firstSpotlight) selectSpotlight(firstSpotlight.id);
    selectWeather('Bandung');
    initPrayerWidget();

    if (window.Livewire) {
        registerLivewireEvents();
    } else {
        document.addEventListener('livewire:initialized', registerLivewireEvents);
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
} else {
    boot();
}

document.addEventListener('livewire:navigated', () => {
    stopTts();
    createPortalIcons();
    applySavedState();
    updateSavedBadges();
    initNativeShareButtons();
    syncReaderPage();
    initGaleriBerita();
});

window.addEventListener('pagehide', () => {
    stopTts();
});

window.portalToast = showToast;
window.createPortalIcons = createPortalIcons;
