/**
 * Alpine component untuk halaman API Explorer.
 * Menjalankan permintaan GET langsung dari browser ke endpoint publik situs.
 */
export function apiExplorer(config = {}) {
    const endpoints = Array.isArray(config.endpoints) ? config.endpoints : [];
    const defaultSlug = typeof config.contohSlug === 'string' ? config.contohSlug : '';

    return {
        tab: 'console',
        endpoints,
        baseUrl: typeof config.baseUrl === 'string' ? config.baseUrl : '',
        feedUrl: typeof config.feedUrl === 'string' ? config.feedUrl : '',
        activeId: endpoints[0]?.id ?? null,

        values: {},
        slug: defaultSlug,
        slugDefault: defaultSlug,

        requestTab: 'params',
        responseTab: 'pretty',
        response: null,
        loading: false,
        formError: '',
        copied: null,
        copyTimer: null,

        init() {
            this.resetAllValues();
        },

        resetAllValues() {
            this.values = {};
            this.endpoints.forEach((endpoint) => {
                this.values[endpoint.id] = (endpoint.params ?? []).map((param) => ({
                    ...param,
                    enabled: false,
                    value: param.default ?? '',
                }));
            });
            this.slug = this.slugDefault;
            this.formError = '';
        },

        resetParams() {
            if (!this.endpoint) {
                return;
            }

            this.values[this.endpoint.id] = (this.endpoint.params ?? []).map((param) => ({
                ...param,
                enabled: false,
                value: param.default ?? '',
            }));
            this.slug = this.slugDefault;
            this.formError = '';
        },

        get endpoint() {
            return this.endpoints.find((item) => item.id === this.activeId) ?? this.endpoints[0] ?? null;
        },

        get groups() {
            const groups = new Map();

            this.endpoints.forEach((endpoint) => {
                const name = endpoint.group ?? 'Endpoint';

                if (!groups.has(name)) {
                    groups.set(name, []);
                }

                groups.get(name).push(endpoint);
            });

            return Array.from(groups, ([name, items]) => ({ name, items }));
        },

        get params() {
            return this.endpoint ? (this.values[this.endpoint.id] ?? []) : [];
        },

        get activeParamCount() {
            const queryCount = this.params.filter((param) => param.enabled && String(param.value).trim() !== '').length;
            const slugCount = this.endpoint?.slug && String(this.slug).trim() !== '' ? 1 : 0;

            return queryCount + slugCount;
        },

        get requestUrl() {
            if (!this.endpoint) {
                return '';
            }

            let url = this.endpoint.url;

            if (this.endpoint.slug) {
                const slug = String(this.slug).trim();
                url = url.replace('{slug}', slug !== '' ? encodeURIComponent(slug) : '{slug}');
            }

            const query = new URLSearchParams();

            this.params.forEach((param) => {
                if (param.enabled && String(param.value).trim() !== '') {
                    query.append(param.key, String(param.value).trim());
                }
            });

            const queryString = query.toString();

            if (queryString !== '') {
                url += (url.includes('?') ? '&' : '?') + queryString;
            }

            return url;
        },

        get curl() {
            if (!this.endpoint) {
                return '';
            }

            return 'curl --request GET \\' + '\n'
                + '  --url "' + this.requestUrl + '" \\' + '\n'
                + '  --header "Accept: ' + this.endpoint.accept + '"';
        },

        get prettyHtml() {
            if (!this.response?.text) {
                return '';
            }

            if (this.response.hasJson) {
                return this.highlightJson(JSON.stringify(this.response.json, null, 4));
            }

            if (/^\s*</.test(this.response.text)) {
                return this.escapeHtml(this.formatXml(this.response.text));
            }

            return this.escapeHtml(this.response.text);
        },

        get responseHeaders() {
            return this.response?.headers ?? [];
        },

        pilih(id) {
            if (this.activeId === id) {
                return;
            }

            this.activeId = id;
            this.response = null;
            this.formError = '';
            this.requestTab = 'params';
            this.responseTab = 'pretty';
        },

        async kirim() {
            if (this.loading || !this.endpoint) {
                return;
            }

            if (this.endpoint.slug && String(this.slug).trim() === '') {
                this.formError = 'Slug berita wajib diisi sebelum mengirim permintaan.';
                this.requestTab = 'params';

                return;
            }

            this.formError = '';
            this.loading = true;
            this.response = null;

            const startedAt = performance.now();
            const url = this.requestUrl;

            try {
                const res = await fetch(url, {
                    method: 'GET',
                    headers: { Accept: this.endpoint.accept },
                    credentials: 'same-origin',
                    cache: 'no-store',
                });

                const text = await res.text();
                const headers = [];

                res.headers.forEach((value, key) => headers.push([key, value]));
                headers.sort((a, b) => a[0].localeCompare(b[0]));

                let json = null;
                let hasJson = false;

                try {
                    json = JSON.parse(text);
                    hasJson = true;
                } catch (e) {
                    hasJson = false;
                }

                this.response = {
                    ok: res.ok,
                    status: res.status,
                    statusText: res.statusText,
                    ms: Math.round(performance.now() - startedAt),
                    size: new Blob([text]).size,
                    text,
                    json,
                    hasJson,
                    headers,
                    url,
                };
                this.responseTab = 'pretty';
            } catch (error) {
                this.response = {
                    ok: false,
                    error: error?.message || 'Gagal mengirim permintaan ke endpoint.',
                    ms: Math.round(performance.now() - startedAt),
                    url,
                };
            } finally {
                this.loading = false;
            }
        },

        highlightJson(json) {
            return this.escapeHtml(json).replace(
                /("(?:\\u[a-fA-F0-9]{4}|\\[^u]|[^\\"])*"(?:\s*:)?|\b(?:true|false)\b|\bnull\b|-?\d+(?:\.\d+)?(?:[eE][+\-]?\d+)?)/g,
                (match) => {
                    let color = '#fcd34d';

                    if (match.startsWith('"')) {
                        color = /:$/.test(match) ? '#7dd3fc' : '#86efac';
                    } else if (match === 'true' || match === 'false') {
                        color = '#c4b5fd';
                    } else if (match === 'null') {
                        color = '#94a3b8';
                    }

                    return '<span style="color:' + color + '">' + match + '</span>';
                }
            );
        },

        formatXml(xml) {
            const lines = String(xml).replace(/>\s*</g, '>\n<').split('\n');
            let padding = 0;

            return lines.map((rawLine) => {
                const line = rawLine.trim();

                if (line === '') {
                    return '';
                }

                if (/^<\//.test(line)) {
                    padding = Math.max(0, padding - 1);
                }

                const output = '  '.repeat(padding) + line;

                if (/^<[^!?/][^>]*[^/]>$/.test(line) && !/^<[^>]+\/>$/.test(line)) {
                    padding += 1;
                }

                return output;
            }).join('\n');
        },

        escapeHtml(value) {
            return String(value)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;');
        },

        statusClass(status) {
            if (!status) {
                return 'bg-rose-50 text-rose-700 border-rose-200/80';
            }

            if (status >= 200 && status < 300) {
                return 'bg-emerald-50 text-emerald-700 border-emerald-200/80';
            }

            if (status >= 400 && status < 500) {
                return 'bg-amber-50 text-amber-700 border-amber-200/80';
            }

            return 'bg-rose-50 text-rose-700 border-rose-200/80';
        },

        formatBytes(bytes) {
            if (!Number.isFinite(bytes)) {
                return '0 B';
            }

            if (bytes < 1024) {
                return bytes + ' B';
            }

            if (bytes < 1024 * 1024) {
                return (bytes / 1024).toFixed(1).replace('.', ',') + ' KB';
            }

            return (bytes / (1024 * 1024)).toFixed(1).replace('.', ',') + ' MB';
        },

        salin(id, text) {
            const done = () => {
                this.copied = id;
                clearTimeout(this.copyTimer);
                this.copyTimer = setTimeout(() => {
                    if (this.copied === id) {
                        this.copied = null;
                    }
                }, 1800);
            };

            const fallback = () => {
                const area = document.createElement('textarea');
                area.value = text ?? '';
                area.setAttribute('readonly', '');
                area.style.position = 'fixed';
                area.style.top = '-9999px';
                document.body.appendChild(area);
                area.select();

                try {
                    document.execCommand('copy');
                } catch (e) {
                    // Clipboard API dan fallback sama-sama tidak tersedia.
                }

                document.body.removeChild(area);
                done();
            };

            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(text ?? '').then(done).catch(fallback);
            } else {
                fallback();
            }
        },
    };
}