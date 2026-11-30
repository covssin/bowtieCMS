function ensureLocaleStore() {
    if (window.bowtieLocaleStore) {
        return window.bowtieLocaleStore;
    }
    const cfg = window.__bowtieTranslationsCfg || {};
    const initial = {
        active: 'default',
        defaultLocale: cfg.defaultLocale || 'pl',
        defaultName: cfg.defaultName || 'Polski',
        languages: Array.isArray(cfg.languages) ? cfg.languages : [],
        provider: cfg.provider || 'openai',
        isConfigured: Boolean(cfg.isConfigured),
        settingsUrl: cfg.settingsUrl || '/translations',
        translating: false,
        rev: 0
    };
    window.bowtieLocaleStore = (window.Vue && typeof window.Vue.reactive === 'function')
        ? window.Vue.reactive(initial)
        : initial;
    return window.bowtieLocaleStore;
}

function slugifyText(val) {
    return String(val || '')
        .toLowerCase()
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .replace(/ł/g, 'l')
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '');
}

function cloneJson(val) {
    return JSON.parse(JSON.stringify(val));
}

export const BowtieTranslationsPanel = {
    name: 'bowtie-translations-panel',

    props: {
        item: {
            type: Object,
            required: true
        },
        modelName: {
            type: String,
            default: 'posts'
        }
    },

    data() {
        return {
            store: ensureLocaleStore(),
            lastError: ''
        };
    },

    watch: {
        item: {
            immediate: true,
            handler(val) {
                window.__bowtieActiveItem = val;
            }
        }
    },

    mounted() {
        this._trListener = (ev) => {
            if (ev?.detail?.code) this.translateTo(ev.detail.code);
        };
        this._cpListener = (ev) => {
            if (ev?.detail?.code) this.copyLayoutFromDefault(ev.detail.code);
        };
        window.addEventListener('bowtie-translate-locale', this._trListener);
        window.addEventListener('bowtie-copy-locale', this._cpListener);
    },

    beforeUnmount() {
        if (this._trListener) window.removeEventListener('bowtie-translate-locale', this._trListener);
        if (this._cpListener) window.removeEventListener('bowtie-copy-locale', this._cpListener);
    },

    computed: {
        isPolish() {
            return (document.documentElement.lang || '').toLowerCase().startsWith('pl');
        },

        activeLangObj() {
            if (this.store.active === 'default') {
                return { code: this.store.defaultLocale, name: this.store.defaultName, isDefault: true };
            }
            const found = this.store.languages.find(l => l.code === this.store.active);
            return found ? Object.assign({ isDefault: false }, found) : { code: this.store.active, name: this.store.active.toUpperCase(), isDefault: false };
        },

        providerLabel() {
            return this.store.provider === 'deepl' ? 'DeepL' : 'OpenAI';
        }
    },

    methods: {
        tr(pl, en) {
            return this.isPolish ? pl : en;
        },

        hasTranslation(code) {
            if (!this.item || code === 'default') return true;
            const titleVal = String(this.item['title_' + code] || '').trim();
            const secVal = this.item['sections_' + code];
            return titleVal !== '' || (Array.isArray(secVal) && secVal.length > 0);
        },

        selectLocale(code) {
            this.lastError = '';
            this.store.active = code;
        },

        copyLayoutFromDefault(code) {
            if (!this.item || !code || code === 'default') return;
            const srcSections = Array.isArray(this.item.sections) ? cloneJson(this.item.sections) : [];
            if (!String(this.item['title_' + code] || '').trim() && this.item.title) {
                this.item['title_' + code] = this.item.title;
            }
            if (!String(this.item['slug_' + code] || '').trim() && this.item.slug) {
                this.item['slug_' + code] = this.item.slug;
            }
            if (!String(this.item['seoDescription_' + code] || '').trim() && this.item.seoDescription) {
                this.item['seoDescription_' + code] = this.item.seoDescription;
            }
            this.item['sections_' + code] = srcSections;
            this.store.active = code;
            this.store.rev++;
            App.ui.notify(this.tr(`Skopiowano strukturę do wersji ${code.toUpperCase()}`, `Copied layout to ${code.toUpperCase()}`));
        },

        translateTo(code) {
            if (!this.item || !code || code === 'default' || this.store.translating) {
                return;
            }
            this.lastError = '';
            if (!this.store.isConfigured) {
                this.lastError = this.tr(
                    `Brak skonfigurowanego klucza API ${this.providerLabel}. Przejdź do ustawień tłumaczeń i wklej swój klucz.`,
                    `Missing ${this.providerLabel} API key. Configure it in Translation settings.`
                );
                App.ui.notify(this.lastError, 'warning');
                return;
            }

            this.store.translating = true;
            const sourcePayload = {
                title: this.item.title || '',
                slug: this.item.slug || '',
                seoDescription: this.item.seoDescription || '',
                readingTime: this.item.readingTime || '',
                slug_target: this.item['slug_' + code] || '',
                sections: Array.isArray(this.item.sections) ? cloneJson(this.item.sections) : []
            };
            sourcePayload['slug_' + code] = this.item['slug_' + code] || '';

            this.$request('/translations/translateItem', {
                model: this.modelName,
                targetLang: code,
                item: sourcePayload
            }).then(rsp => {
                this.store.translating = false;
                if (!rsp || !rsp.translation) {
                    throw new Error('Brak danych tłumaczenia z serwera');
                }
                const trData = rsp.translation;
                this.item['title_' + code] = trData.title || '';
                this.item['slug_' + code] = trData.slug || '';
                this.item['seoDescription_' + code] = trData.seoDescription || '';
                if (this.modelName === 'posts' && trData.readingTime !== undefined) {
                    this.item['readingTime_' + code] = trData.readingTime;
                }
                this.item['sections_' + code] = Array.isArray(trData.sections) ? trData.sections : [];
                this.store.active = code;
                this.store.rev++;
                App.ui.notify(this.tr(
                    `Przetłumaczono na ${code.toUpperCase()} (${trData.translatedCount || 0} pól/bloków) przez ${this.providerLabel}. Zapisz zmiany, aby opublikować.`,
                    `Translated to ${code.toUpperCase()} (${trData.translatedCount || 0} strings) via ${this.providerLabel}. Save item to apply.`
                ));
            }).catch(err => {
                this.store.translating = false;
                const msg = (err && err.error) || (err && err.message) || this.tr('Błąd tłumaczenia API', 'Translation API failed');
                this.lastError = msg;
                App.ui.notify(msg, 'error');
            });
        }
    },

    template: /*html*/`
        <kiss-card class="kiss-margin kiss-padding bowtie-wp-page-panel" theme="contrast bordered" style="order:1;">
            <div class="kiss-flex kiss-flex-middle kiss-margin-small-bottom" style="gap:6px;">
                <div class="kiss-text-caption kiss-size-xsmall kiss-text-bold kiss-flex-1" style="display:flex;align-items:center;gap:6px;">
                    <icon style="font-size:16px;">translate</icon>
                    <span>{{ tr('Wersje językowe', 'Languages') }}</span>
                </div>
                <a :href="store.settingsUrl" class="kiss-size-xsmall kiss-link-muted" :title="tr('Konfiguracja języków i API', 'Configure languages & API')">
                    {{ tr('API / Języki', 'API / Setup') }}
                </a>
            </div>

            <div style="display:flex;flex-wrap:wrap;gap:6px;" class="kiss-margin-small-bottom">
                <button
                    type="button"
                    class="kiss-button kiss-button-small"
                    :class="{'kiss-button-primary': store.active === 'default'}"
                    style="display:inline-flex;align-items:center;gap:5px;padding:4px 10px;"
                    @click="selectLocale('default')"
                >
                    <span style="width:7px;height:7px;border-radius:999px;background:#22c55e;display:inline-block;"></span>
                    <span style="text-transform:uppercase;font-weight:700;">{{ store.defaultLocale }}</span>
                    <span style="font-size:11px;opacity:.85;">({{ tr('Główny', 'Primary') }})</span>
                </button>

                <button
                    type="button"
                    v-for="lang in store.languages"
                    :key="lang.code"
                    class="kiss-button kiss-button-small"
                    :class="{'kiss-button-primary': store.active === lang.code}"
                    style="display:inline-flex;align-items:center;gap:5px;padding:4px 10px;"
                    @click="selectLocale(lang.code)"
                    :title="lang.name"
                >
                    <span
                        style="width:7px;height:7px;border-radius:999px;display:inline-block;"
                        :style="{background: hasTranslation(lang.code) ? '#22c55e' : '#cbd5e1'}"
                    ></span>
                    <span style="text-transform:uppercase;font-weight:700;">{{ lang.code }}</span>
                </button>
            </div>

            <div v-if="!store.languages.length" class="kiss-size-xsmall kiss-color-muted">
                {{ tr('Brak włączonych dodatkowych języków.', 'No additional languages enabled.') }}
                <a :href="store.settingsUrl">{{ tr('Dodaj język', 'Add language') }}</a>
            </div>

            <div v-else-if="store.active === 'default'" class="kiss-margin-small-top">
                <div class="kiss-size-xsmall kiss-color-muted kiss-margin-xsmall-bottom">
                    {{ tr('Wybierz zakładkę języka powyżej, aby edytować lub przetłumaczyć treść:', 'Pick a language tab above or auto-translate:') }}
                </div>
                <div style="display:flex;flex-wrap:wrap;gap:6px;">
                    <button
                        type="button"
                        v-for="lang in store.languages"
                        :key="'tr-' + lang.code"
                        class="kiss-button kiss-button-small"
                        :class="{'kiss-disabled': store.translating}"
                        style="font-size:11px;padding:3px 9px;"
                        @click="translateTo(lang.code)"
                    >
                        <icon class="kiss-margin-xsmall-end" style="font-size:14px;">auto_awesome</icon>
                        {{ store.translating ? tr('Tłumaczenie...', 'Translating...') : tr('Przetłumacz na', 'Translate to') + ' ' + lang.code.toUpperCase() }}
                    </button>
                </div>
            </div>

            <div v-else class="kiss-margin-small-top" style="padding-top:8px;border-top:1px solid rgba(148,163,184,.25);">
                <div class="kiss-size-xsmall kiss-text-bold kiss-margin-xsmall-bottom" style="display:flex;align-items:center;justify-content:space-between;">
                    <span>{{ activeLangObj.name }} ({{ activeLangObj.code.toUpperCase() }})</span>
                    <span class="kiss-color-muted" style="font-weight:500;">{{ providerLabel }}</span>
                </div>

                <div style="display:grid;gap:6px;">
                    <button
                        type="button"
                        class="kiss-button kiss-button-small kiss-button-primary kiss-width-1-1"
                        :class="{'kiss-disabled': store.translating}"
                        @click="translateTo(store.active)"
                    >
                        <icon class="kiss-margin-xsmall-end" style="font-size:15px;">translate</icon>
                        {{ store.translating
                            ? tr('Tłumaczenie przez ' + providerLabel + '...', 'Translating via ' + providerLabel + '...')
                            : tr('Przetłumacz automatycznie (' + providerLabel + ')', 'Auto-translate (' + providerLabel + ')')
                        }}
                    </button>

                    <button
                        type="button"
                        class="kiss-button kiss-button-small kiss-width-1-1"
                        :class="{'kiss-disabled': store.translating}"
                        @click="copyLayoutFromDefault(store.active)"
                    >
                        <icon class="kiss-margin-xsmall-end" style="font-size:15px;">content_copy</icon>
                        {{ tr('Kopiuj bloki z ' + store.defaultLocale.toUpperCase() + ' do edycji ręcznej', 'Copy blocks from ' + store.defaultLocale.toUpperCase()) }}
                    </button>
                </div>

                <div v-if="!store.isConfigured" class="kiss-size-xsmall kiss-margin-small-top" style="color:#b45309;background:rgba(245,158,11,0.12);padding:6px 8px;border-radius:6px;">
                    {{ tr('Aby użyć automatycznego tłumaczenia, podaj własny klucz DeepL lub OpenAI w ', 'To auto-translate, enter your DeepL or OpenAI API key in ') }}
                    <a :href="store.settingsUrl" style="text-decoration:underline;font-weight:600;">{{ tr('Ustawieniach tłumaczeń', 'Translation Settings') }}</a>.
                </div>
            </div>

            <div v-if="lastError" class="kiss-size-xsmall kiss-color-danger kiss-margin-small-top" style="background:rgba(239,68,68,0.1);padding:6px 8px;border-radius:6px;">
                {{ lastError }}
            </div>
        </kiss-card>
    `
};

export const BowtieMetaPanel = {
    name: 'bowtie-meta-panel',

    props: {
        item: {
            type: Object,
            required: true
        },
        modelName: {
            type: String,
            default: 'pages'
        },
        singularName: {
            type: String,
            default: 'Wpis'
        },
        blogSlugPrefix: {
            type: String,
            default: '/blog/'
        },
        blogSettingsUrl: {
            type: String,
            default: '/blog/settings'
        }
    },

    data() {
        return {
            store: ensureLocaleStore()
        };
    },

    computed: {
        isPolish() {
            return (document.documentElement.lang || '').toLowerCase().startsWith('pl');
        },

        isDefault() {
            return this.store.active === 'default';
        },

        suffix() {
            return this.isDefault ? '' : '_' + this.store.active;
        },

        langBadge() {
            return this.isDefault ? this.store.defaultLocale.toUpperCase() : this.store.active.toUpperCase();
        },

        previewUrl() {
            const prefix = this.isDefault ? '' : '/' + this.store.active;
            const slug = String(this.item['slug' + this.suffix] || this.item.slug || '').trim();
            if (this.modelName === 'posts') {
                return `${prefix}${this.blogSlugPrefix}${slug || '...'}`;
            }
            if (slug === 'home' || slug === '') {
                return prefix || '/';
            }
            return `${prefix}/${slug}`;
        }
    },

    methods: {
        tr(pl, en) {
            return this.isPolish ? pl : en;
        },

        fieldKey(base) {
            return base + this.suffix;
        },

        generateSlug() {
            const title = String(this.item[this.fieldKey('title')] || '');
            const baseSlug = String(this.item.slug || '').trim();
            if (this.modelName === 'pages' && baseSlug === 'home') {
                this.item[this.fieldKey('slug')] = 'home';
                return;
            }
            this.item[this.fieldKey('slug')] = slugifyText(title);
        }
    },

    template: /*html*/`
        <kiss-card class="kiss-margin kiss-padding bowtie-wp-page-panel" theme="contrast bordered" style="order:2;">
            <div class="kiss-flex kiss-flex-middle kiss-margin-small-bottom" style="gap:6px;">
                <div class="kiss-text-caption kiss-size-xsmall kiss-text-bold kiss-flex-1" style="display:flex;align-items:center;gap:6px;">
                    <icon style="font-size:16px;">article</icon>
                    <span v-if="modelName === 'posts'">{{ singularName }} — {{ tr('Ustawienia', 'Settings') }}</span>
                    <span v-else>{{ tr('Ustawienia strony i SEO', 'Page & SEO settings') }}</span>
                </div>
                <span class="kiss-badge kiss-badge-outline kiss-color-primary" style="font-size:10px;">{{ langBadge }}</span>
                <a v-if="modelName === 'posts'" :href="blogSettingsUrl" class="kiss-size-xsmall kiss-link-muted" :title="tr('Zmień nazwę typu wpisu', 'Rename Post Type')">
                    {{ tr('Zmień typ', 'Rename type') }}
                </a>
            </div>

            <div class="kiss-margin-small">
                <label class="kiss-size-xsmall kiss-text-bold kiss-display-block kiss-margin-xsmall-bottom">
                    {{ modelName === 'posts' ? tr('Tytuł wpisu', 'Post title') : tr('Tytuł podstrony', 'Page title') }}
                    ({{ langBadge }})
                    <span v-if="isDefault" class="kiss-color-danger">*</span>
                </label>
                <input
                    type="text"
                    class="kiss-input kiss-input-small kiss-width-1-1"
                    v-model="item[fieldKey('title')]"
                    :placeholder="isDefault ? tr('np. Nowy wpis', 'Post title') : (item.title || tr('Przetłumaczony tytuł', 'Translated title'))"
                    :required="isDefault"
                />
            </div>

            <div class="kiss-margin-small">
                <div class="kiss-flex kiss-flex-middle kiss-margin-xsmall-bottom">
                    <label class="kiss-size-xsmall kiss-text-bold kiss-flex-1">
                        {{ tr('Adres URL (slug)', 'Permalink (slug)') }} ({{ langBadge }})
                        <span v-if="isDefault" class="kiss-color-danger">*</span>
                    </label>
                    <button
                        type="button"
                        class="kiss-button kiss-button-small"
                        style="padding:1px 6px;font-size:10px;line-height:1.4;"
                        @click="generateSlug()"
                    >
                        {{ tr('Z tytułu', 'From title') }}
                    </button>
                </div>
                <input
                    type="text"
                    class="kiss-input kiss-input-small kiss-width-1-1 kiss-text-monospace"
                    v-model="item[fieldKey('slug')]"
                    :placeholder="isDefault ? 'np. oferta' : (item.slug || 'translated-slug')"
                    :required="isDefault"
                />
                <div class="kiss-size-xsmall kiss-color-muted kiss-margin-xsmall-top kiss-text-truncate">
                    URL: <code style="font-size:11px;">{{ previewUrl }}</code>
                </div>
            </div>

            <template v-if="modelName === 'posts'">
                <div class="kiss-margin-small">
                    <label class="kiss-size-xsmall kiss-text-bold kiss-display-block kiss-margin-xsmall-bottom">
                        {{ tr('Data dodania wpisu', 'Publish date') }}
                        <span v-if="!isDefault" class="kiss-color-muted" style="font-weight:400;">({{ tr('wspólna', 'shared') }})</span>
                    </label>
                    <input
                        type="date"
                        class="kiss-input kiss-input-small kiss-width-1-1"
                        v-model="item.publishedAt"
                    />
                </div>

                <div class="kiss-margin-small">
                    <label class="kiss-size-xsmall kiss-text-bold kiss-display-block kiss-margin-xsmall-bottom">
                        {{ tr('Obrazek wyróżniający', 'Featured image') }}
                        <span v-if="!isDefault" class="kiss-color-muted" style="font-weight:400;">({{ tr('wspólny', 'shared') }})</span>
                    </label>
                    <field-asset
                        v-model="item.featuredImage"
                        :filter="{type: 'image'}"
                    ></field-asset>
                </div>

                <div class="kiss-margin-small">
                    <label class="kiss-size-xsmall kiss-text-bold kiss-display-block kiss-margin-xsmall-bottom">
                        {{ tr('Orientacyjny czas czytania', 'Estimated reading time') }} ({{ langBadge }})
                    </label>
                    <input
                        type="text"
                        class="kiss-input kiss-input-small kiss-width-1-1"
                        v-model="item[fieldKey('readingTime')]"
                        :placeholder="tr('Auto z bloków lub np. 5 min', 'Auto from blocks or e.g. 5 min')"
                    />
                    <div class="kiss-size-xsmall kiss-color-muted kiss-margin-xsmall-top">
                        {{ tr('Puste = wyliczane automatycznie ze słów w blokach.', 'Empty = auto-calculated from block content.') }}
                    </div>
                </div>
            </template>

            <div class="kiss-margin-xsmall">
                <label class="kiss-size-xsmall kiss-text-bold kiss-display-block kiss-margin-xsmall-bottom">
                    {{ modelName === 'posts' ? tr('Zajawka / Opis meta (SEO)', 'Excerpt / SEO Description') : tr('Opis meta (SEO Description)', 'Meta description (SEO)') }} ({{ langBadge }})
                </label>
                <textarea
                    class="kiss-textarea kiss-input kiss-width-1-1 kiss-size-small"
                    v-model="item[fieldKey('seoDescription')]"
                    rows="3"
                    :maxlength="modelName === 'posts' ? 240 : 160"
                    :placeholder="isDefault ? tr('Krótkie podsumowanie widoczne w wynikach Google', 'Short summary for Google') : (item.seoDescription || tr('Przetłumaczony opis SEO', 'Translated SEO description'))"
                    style="min-height:74px;resize:vertical;"
                ></textarea>
                <div class="kiss-size-xsmall kiss-color-muted kiss-margin-xsmall-top">
                    {{ (item[fieldKey('seoDescription')] || '').length }} / {{ modelName === 'posts' ? 240 : 160 }}
                </div>
            </div>
        </kiss-card>
    `
};

export default BowtieTranslationsPanel;
