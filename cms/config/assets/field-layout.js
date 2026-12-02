let blockUid = 0;

function cloneDeep(val) {
    return JSON.parse(JSON.stringify(val));
}

function getSharedLocaleStore() {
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

export default {
    _meta: {
        label: 'Visual Block Editor',
        info: 'Visual WYSIWYG block editor with live preview, nesting & inspector',
        icon: 'system:assets/icons/list-items.svg',
        render(value) {
            const count = Array.isArray(value) ? value.length : 0;
            return `<span class="kiss-badge kiss-badge-outline">${count}</span>`;
        }
    },

    provide() {
        return {
            bowtieEditor: this
        };
    },

    props: {
        modelValue: {
            default: () => []
        },
        components: {
            type: Object,
            default: () => ({})
        }
    },

    data() {
        const localeStore = getSharedLocaleStore();
        const blocks = this.normalizeValue(this.modelValue);
        return {
            localeStore,
            blocks,
            selectedUid: blocks.length ? blocks[0]._uid : null,
            inspectorTab: 'content',
            inserterOpen: false,
            insertTargetList: null,
            insertAtIndex: null,
            insertTargetLabel: '',
            blockSearch: '',
            fullscreen: false,
            viewport: 'desktop',
            codeMode: false,
            codeDraft: '',
            codeError: '',
            syncingFromSelf: false
        };
    },

    watch: {
        modelValue: {
            deep: true,
            handler(next) {
                if (this.syncingFromSelf) {
                    this.syncingFromSelf = false;
                    return;
                }
                if (this.localeStore && this.localeStore.active !== 'default') {
                    return;
                }
                this.blocks = this.normalizeValue(next);
                if (this.blocks.length && !this.findBlockContext(this.blocks, this.selectedUid)) {
                    this.selectedUid = this.blocks[0]._uid;
                }
            }
        },
        'localeStore.active'() {
            this.loadActiveLocaleBlocks();
        },
        'localeStore.rev'() {
            this.loadActiveLocaleBlocks();
        }
    },

    mounted() {
        this._escHandler = (e) => {
            if (e.key === 'Escape') {
                if (this.inserterOpen) {
                    this.inserterOpen = false;
                } else if (this.fullscreen) {
                    this.fullscreen = false;
                }
            }
        };
        document.addEventListener('keydown', this._escHandler);
    },

    beforeUnmount() {
        if (this._escHandler) {
            document.removeEventListener('keydown', this._escHandler);
        }
    },

    computed: {
        isPolish() {
            return (document.documentElement.lang || '').toLowerCase().startsWith('pl');
        },

        primaryColor() {
            return getComputedStyle(document.documentElement).getPropertyValue('--bowtie-primary').trim() || '#467099';
        },

        selectedContext() {
            if (!this.selectedUid) return null;
            return this.findBlockContext(this.blocks, this.selectedUid);
        },

        selectedBlock() {
            return this.selectedContext ? this.selectedContext.block : null;
        },

        selectedIndex() {
            return this.selectedContext ? this.selectedContext.index : -1;
        },

        selectedBreadcrumb() {
            return this.selectedContext ? this.selectedContext.path : [];
        },

        outlineItems() {
            return this.flattenOutline(this.blocks, 0, '');
        },

        totalBlockCount() {
            return this.outlineItems.length;
        },

        availableBlocks() {
            const defs = this.components && typeof this.components === 'object' ? this.components : {};
            const term = (this.blockSearch || '').trim().toLowerCase();

            return Object.keys(defs)
                .map((key) => {
                    const def = defs[key] || {};
                    return {
                        key,
                        label: def.label || key,
                        info: def.info || '',
                        icon: def.icon || 'system:assets/icons/module.svg',
                        fields: Array.isArray(def.fields) ? def.fields : []
                    };
                })
                .filter((b) => {
                    if (!term) return true;
                    return b.label.toLowerCase().includes(term)
                        || b.key.toLowerCase().includes(term)
                        || b.info.toLowerCase().includes(term);
                });
        },

        canvasWidthStyle() {
            if (this.viewport === 'mobile') return 'max-width: 390px;';
            if (this.viewport === 'tablet') return 'max-width: 768px;';
            return 'max-width: 100%;';
        }
    },

    methods: {
        tr(pl, en) {
            return this.isPolish ? pl : en;
        },

        pluralBlocks(count) {
            if (!this.isPolish) {
                return count === 1 ? 'block' : 'blocks';
            }
            if (count === 1) return 'blok';
            const mod10 = count % 10;
            const mod100 = count % 100;
            if (mod10 >= 2 && mod10 <= 4 && (mod100 < 10 || mod100 >= 20)) {
                return 'bloki';
            }
            return 'bloków';
        },

        isContainerBlock(componentKey) {
            return componentKey === 'group' || componentKey === 'cover';
        },

        normalizeBlock(item) {
            const component = String(item.component || 'text');
            const rawSettings = item.settings && typeof item.settings === 'object'
                ? cloneDeep(item.settings)
                : (item.data && typeof item.data === 'object' ? cloneDeep(item.data) : {});

            if (this.isContainerBlock(component)) {
                rawSettings.blocks = this.normalizeValue(rawSettings.blocks || []);
            }

            return {
                _uid: item._uid || `blk-${++blockUid}`,
                component,
                settings: rawSettings
            };
        },

        normalizeValue(raw) {
            if (!Array.isArray(raw)) {
                return [];
            }
            return raw
                .filter((item) => item && typeof item === 'object')
                .map((item) => this.normalizeBlock(item));
        },

        serializeList(list) {
            if (!Array.isArray(list)) return [];
            return list.map((b) => {
                const settings = cloneDeep(b.settings || {});
                if (this.isContainerBlock(b.component) || Array.isArray(settings.blocks)) {
                    settings.blocks = this.serializeList(b.settings?.blocks || []);
                }
                return {
                    component: b.component,
                    settings
                };
            });
        },

        serializeBlocks() {
            return this.serializeList(this.blocks);
        },

        findBlockContext(list, uid, ancestors = []) {
            if (!Array.isArray(list) || !uid) return null;
            for (let i = 0; i < list.length; i++) {
                const block = list[i];
                const path = [...ancestors, block];
                if (block._uid === uid) {
                    return {
                        block,
                        list,
                        index: i,
                        parent: ancestors.length ? ancestors[ancestors.length - 1] : null,
                        path
                    };
                }
                if (block.settings && Array.isArray(block.settings.blocks) && block.settings.blocks.length) {
                    const found = this.findBlockContext(block.settings.blocks, uid, path);
                    if (found) return found;
                }
            }
            return null;
        },

        flattenOutline(list, depth = 0, prefix = '') {
            if (!Array.isArray(list)) return [];
            const out = [];
            list.forEach((block, idx) => {
                const numLabel = prefix ? `${prefix}.${idx + 1}` : `${idx + 1}`;
                out.push({ block, depth, numLabel });
                if (block.settings && Array.isArray(block.settings.blocks) && block.settings.blocks.length) {
                    out.push(...this.flattenOutline(block.settings.blocks, depth + 1, numLabel));
                }
            });
            return out;
        },

        findHostItem() {
            let p = this.$parent;
            while (p) {
                if (p.item && typeof p.item === 'object' && p.model) {
                    return p.item;
                }
                p = p.$parent;
            }
            return window.__bowtieActiveItem || null;
        },

        loadActiveLocaleBlocks() {
            const lang = this.localeStore ? this.localeStore.active : 'default';
            let raw;
            if (lang === 'default') {
                raw = this.modelValue;
            } else {
                const host = this.findHostItem();
                raw = host ? host['sections_' + lang] : [];
            }
            this.blocks = this.normalizeValue(Array.isArray(raw) ? raw : []);
            this.selectedUid = this.blocks.length ? this.blocks[0]._uid : null;
            this.inserterOpen = false;
            this.codeMode = false;
        },

        triggerTranslate(code) {
            window.dispatchEvent(new CustomEvent('bowtie-translate-locale', { detail: { code } }));
        },

        triggerCopyLocale(code) {
            window.dispatchEvent(new CustomEvent('bowtie-copy-locale', { detail: { code } }));
        },

        emitUpdate() {
            const lang = this.localeStore ? this.localeStore.active : 'default';
            const serialized = this.serializeBlocks();
            if (lang === 'default') {
                this.syncingFromSelf = true;
                this.$emit('update:modelValue', serialized);
                return;
            }
            const host = this.findHostItem();
            if (host) {
                host['sections_' + lang] = serialized;
            }
        },

        selectBlock(uid) {
            this.selectedUid = uid;
        },

        getBlockDef(key) {
            return (this.components && this.components[key]) ? this.components[key] : null;
        },

        getBlockLabel(key) {
            const def = this.getBlockDef(key);
            if (def && def.label) return def.label;
            if (key === 'group') return this.tr('Grupa (Kontener bloków)', 'Group (Block container)');
            if (key === 'cover') return this.tr('Okładka (Zdjęcie w tle + bloki)', 'Cover (Background media + blocks)');
            return key;
        },

        getBlockIcon(key) {
            const def = this.getBlockDef(key);
            const icon = (def && def.icon) ? def.icon : 'system:assets/icons/module.svg';
            return icon.includes('/') ? icon : 'system:assets/icons/module.svg';
        },

        getBlockFields(key) {
            const def = this.getBlockDef(key);
            const fields = (def && Array.isArray(def.fields)) ? def.fields : [];
            return fields.filter((f) => !['bgVariant', 'align', 'padding', 'width', 'imagePosition', 'blocks'].includes(f.name));
        },

        getBlockPreview(block) {
            const s = block.settings || {};
            if (block.component === 'group' || block.component === 'cover') {
                const cnt = Array.isArray(s.blocks) ? s.blocks.length : 0;
                return `${cnt} ${this.pluralBlocks(cnt)}`;
            }
            if (s.heading) return App.utils.truncate(App.utils.stripTags(String(s.heading)), 46);
            if (s.content) return App.utils.truncate(App.utils.stripTags(String(s.content)), 46);
            if (s.caption) return App.utils.truncate(App.utils.stripTags(String(s.caption)), 46);
            if (s.email) return String(s.email);
            return this.getBlockLabel(block.component);
        },

        createDefaultSettings(key) {
            const fields = (this.getBlockDef(key)?.fields) || [];
            const settings = {};
            fields.forEach((f) => {
                if (!f || !f.name) return;
                if (f.opts && f.opts.default !== undefined) {
                    settings[f.name] = cloneDeep(f.opts.default);
                } else if (f.type === 'boolean') {
                    settings[f.name] = false;
                } else if (f.multiple) {
                    settings[f.name] = [];
                } else {
                    settings[f.name] = '';
                }
            });

            if (key === 'hero' && !settings.heading) {
                settings.heading = this.tr('Nowy nagłówek sekcji Hero', 'New Hero Headline');
                settings.subheading = this.tr('Wpisz tutaj krótki opis wprowadzający dla odwiedzających.', 'Add a concise introductory description here.');
                settings.ctaText = this.tr('Dowiedz się więcej', 'Learn more');
                settings.ctaLink = '/kontakt';
            } else if (key === 'text' && !settings.content) {
                settings.content = this.tr('<h2>Nagłówek sekcji</h2><p>Kliknij tutaj i zacznij pisać treść bezpośrednio na podglądzie strony...</p>', '<h2>Section heading</h2><p>Click here and start writing content...</p>');
            } else if (key === 'cta' && !settings.heading) {
                settings.heading = this.tr('Gotowy na współpracę?', 'Ready to get started?');
                settings.description = this.tr('Skontaktuj się z nami, aby omówić szczegóły projektu.', 'Get in touch to discuss your project.');
                settings.buttonText = this.tr('Skontaktuj się', 'Contact us');
                settings.buttonLink = '/kontakt';
            } else if (key === 'columns' && (!Array.isArray(settings.items) || !settings.items.length)) {
                settings.heading = this.tr('Kluczowe zalety', 'Key highlights');
                settings.columnsCount = '3';
                settings.items = [
                    { title: this.tr('Pierwsza karta', 'First card'), text: this.tr('Krótki opis funkcji lub oferty.', 'Short description.') },
                    { title: this.tr('Druga karta', 'Second card'), text: this.tr('Krótki opis funkcji lub oferty.', 'Short description.') },
                    { title: this.tr('Trzecia karta', 'Third card'), text: this.tr('Krótki opis funkcji lub oferty.', 'Short description.') }
                ];
            } else if (key === 'contact' && !settings.heading) {
                settings.heading = this.tr('Dane kontaktowe', 'Contact details');
                settings.email = 'kontakt@kmucha.pl';
                settings.phone = '+48 797 455 805';
                settings.address = 'Kraków';
                settings.submitText = this.tr('Wyślij wiadomość', 'Send message');
            } else if (key === 'group') {
                settings.layoutMode = settings.layoutMode || 'stack';
                settings.gap = settings.gap || 'md';
                settings.radius = settings.radius || 'md';
                settings.bordered = settings.bordered !== undefined ? Boolean(settings.bordered) : true;
                settings.bgVariant = settings.bgVariant || 'muted';
                settings.blocks = [
                    this.normalizeBlock({
                        component: 'text',
                        settings: {
                            content: this.tr('<h3>Blok w Grupie</h3><p>Kliknij poniżej „Dodaj blok do Grupy”, aby zagnieździć tu dowolne kolejne sekcje.</p>', '<h3>Grouped block</h3><p>Add more nested blocks inside this Group.</p>')
                        }
                    })
                ];
            } else if (key === 'cover') {
                settings.overlayColor = settings.overlayColor || 'dark';
                settings.overlayOpacity = settings.overlayOpacity || '55';
                settings.minHeight = settings.minHeight || 'md';
                settings.verticalAlign = settings.verticalAlign || 'center';
                settings.align = settings.align || 'center';
                settings.blocks = [
                    this.normalizeBlock({
                        component: 'text',
                        settings: {
                            content: this.tr('<h2>Nagłówek na Okładce</h2><p>Ten blok tekstowy jest zagnieżdżony wewnątrz Okładki. Zmień tło okładki i dodaj kolejne bloki w środku.</p>', '<h2>Cover Headline</h2><p>Nested block inside Cover. Customize overlay or add more blocks inside.</p>')
                        }
                    })
                ];
            } else if (key === 'pricing' && (!Array.isArray(settings.plans) || !settings.plans.length)) {
                settings.heading = this.tr('Przejrzyste pakiety wdrożenia', 'Transparent pricing plans');
                settings.subheading = this.tr('Model licencyjny i wsparcia projektowego w trakcie klarowania — wybierz wariant dopasowany do skali serwisu.', 'Choose a plan tailored to your website scale.');
                settings.plans = [
                    {
                        name: this.tr('Start / Open-Source', 'Start / Open-Source'),
                        price: '0 zł',
                        period: this.tr('na własnym hostingu', 'self-hosted'),
                        description: this.tr('Kompletny silnik Astro 5 + Cockpit CMS v2 do własnych wdrożeń.', 'Complete Astro 5 + Cockpit engine.'),
                        features: "100% statyczny HTML/CSS\nEdytor WYSIWYG i zagnieżdżanie bloków\nBaza w plikach SQLite lub MySQL/MariaDB",
                        ctaText: this.tr('Pobierz z GitHub', 'Get started'),
                        ctaLink: '/kontakt',
                        highlighted: false
                    },
                    {
                        name: this.tr('Studio / Wdrożenie', 'Studio / Pro'),
                        price: 'od 1 900 zł',
                        period: this.tr('jednorazowo / wdrożenie', 'one-time setup'),
                        description: this.tr('Indywidualny projekt UI, konfiguracja hostingu, CI/CD i wdrożenie pod markę.', 'Custom UI, hosting & CI/CD setup.'),
                        features: "Projekt graficzny i sekcje dedykowane\nKonfiguracja MySQL/MariaDB i webhooków\nSzkolenie z obsługi panelu\nWsparcie powdrożeniowe",
                        ctaText: this.tr('Zapytaj o wycenę', 'Request quote'),
                        ctaLink: '/kontakt',
                        highlighted: true
                    },
                    {
                        name: this.tr('Moduły / Partner', 'Modules / Partner'),
                        price: this.tr('Wycena indyw.', 'Custom'),
                        period: this.tr('planowane rozszerzenia', 'planned add-ons'),
                        description: this.tr('Dedykowane moduły e-commerce, bramki płatności i rozbudowane integracje.', 'Custom payment & blog modules.'),
                        features: "Bramki płatności (Stripe, Przelewy24)\nModuł bloga / aktualności\nDedykowane panele klienta i API",
                        ctaText: this.tr('Porozmawiajmy', 'Let\'s talk'),
                        ctaLink: '/kontakt',
                        highlighted: false
                    }
                ];
            } else if (key === 'stats' && (!Array.isArray(settings.items) || !settings.items.length)) {
                settings.heading = this.tr('Liczby, które robią różnicę', 'Metrics that matter');
                settings.items = [
                    { value: '100/100', label: 'Google Lighthouse', detail: this.tr('Statyczny HTML bez narzutu PHP na froncie', 'Static HTML output') },
                    { value: '< 50 ms', label: this.tr('Czas odpowiedzi (TTFB)', 'Time to First Byte'), detail: this.tr('Brak zapytań do bazy przy odwiedzinach', 'Zero runtime DB queries') },
                    { value: '2 tryby', label: this.tr('SQLite lub MySQL', 'SQLite or MySQL'), detail: this.tr('Wybór silnika bazy przy pierwszej instalacji', 'Choice during Kickstart') },
                    { value: '0', label: this.tr('Podatności wtyczek', 'Plugin vulnerabilities'), detail: this.tr('Czysty frontend bez ciężkiego runtime', 'Zero bloated frontend plugins') }
                ];
            } else if (key === 'testimonials' && (!Array.isArray(settings.items) || !settings.items.length)) {
                settings.heading = this.tr('Co mówią o podejściu bowtieCMS?', 'What teams appreciate about bowtieCMS');
                settings.items = [
                    { quote: this.tr('Po przejściu na statyczny build Astro z edytorem blokowym strony otwierają się natychmiast, a panel dla redaktora pozostał bajecznie prosty.', 'Pages load instantly while editors enjoy a super clean block workflow.'), author: 'Krzysztof Mucha', role: this.tr('Twórca bowtieCMS, Kraków', 'Creator of bowtieCMS'), rating: '5' },
                    { quote: this.tr('Możliwość instalacji zarówno na zwykłych plikach SQLite, jak i w bazie MySQL hostingu oszczędza godziny konfiguracji u klientów.', 'Supporting both file-based SQLite and hosting MySQL saves hours of client setup.'), author: 'Zespół Wdrożeniowy', role: this.tr('Architektura Jamstack', 'Jamstack Architecture'), rating: '5' },
                    { quote: this.tr('Zagnieżdżane bloki Grupa i Okładka z edycją kolorów i nakładek pozwalają układać dowolne landingi bez dotykania kodu.', 'Nested Group & Cover blocks with live overlay controls let us build landing pages effortlessly.'), author: 'Studio Produktowe', role: this.tr('Design & Frontend', 'Design & Frontend'), rating: '5' }
                ];
            } else if (key === 'faq' && (!Array.isArray(settings.items) || !settings.items.length)) {
                settings.heading = this.tr('Najczęściej zadawane pytania (FAQ)', 'Frequently asked questions');
                settings.subheading = this.tr('Dowiedz się więcej o architekturze, bezpieczeństwie i rozwoju modułowym bowtieCMS.', 'Learn more about architecture, security and modules.');
                settings.items = [
                    { question: this.tr('Czy bowtieCMS wymaga płatnych motywów lub ciężkich wtyczek?', 'Does bowtieCMS require paid themes or heavy plugins?'), answer: this.tr('Nie. Frontend powstaje w Astro 5 i Tailwind CSS v4 jako lekki statyczny kod, a edycja treści i bloków wbudowana jest w lekki panel Cockpit CMS v2.', 'No. Frontend compiles cleanly to Astro 5 + Tailwind v4 static pages.') },
                    { question: this.tr('Jaką bazę danych mogę wybrać podczas instalacji?', 'Which databases are supported?'), answer: this.tr('Podczas pierwszego uruchomienia kreatora Kickstart wybierasz bazę w plikach projektu (SQLite) albo bazę MySQL/MariaDB na swoim hostingu.', 'Choose between file-based SQLite or MySQL/MariaDB on your hosting.') },
                    { question: this.tr('Czy system jest przygotowany na przyszłe moduły (płatności, blog)?', 'Can bowtieCMS be extended with future modules?'), answer: this.tr('Tak. Cockpit posiada architekturę addons/ z własnymi trasami API i widokami w panelu, a Astro pozwala w dowolnym momencie dodać trasy bloga lub podpiąć endpointy płatności w PHP.', 'Yes, Cockpit supports modular addons under cms/addons/ alongside Astro routes.') }
                ];
            }
            return settings;
        },

        openInserter(targetList = null, index = null, label = '') {
            this.insertTargetList = Array.isArray(targetList) ? targetList : this.blocks;
            this.insertAtIndex = typeof index === 'number' ? index : this.insertTargetList.length;
            this.insertTargetLabel = label || '';
            this.blockSearch = '';
            this.inserterOpen = true;
            this.$nextTick(() => {
                const input = document.getElementById('bowtie-block-search');
                if (input) input.focus();
            });
        },

        openTopbarInserter() {
            const ctx = this.selectedContext;
            if (ctx) {
                const parentLabel = ctx.parent ? this.getBlockLabel(ctx.parent.component) : '';
                this.openInserter(ctx.list, ctx.index + 1, parentLabel);
            } else {
                this.openInserter(this.blocks, this.blocks.length, '');
            }
        },

        addBlock(key) {
            const targetList = Array.isArray(this.insertTargetList) ? this.insertTargetList : this.blocks;
            const block = this.normalizeBlock({
                component: key,
                settings: this.createDefaultSettings(key)
            });

            if (this.insertAtIndex !== null && this.insertAtIndex >= 0 && this.insertAtIndex <= targetList.length) {
                targetList.splice(this.insertAtIndex, 0, block);
            } else {
                targetList.push(block);
            }

            this.selectedUid = block._uid;
            this.inserterOpen = false;
            this.insertTargetList = null;
            this.insertAtIndex = null;
            this.insertTargetLabel = '';
            this.emitUpdate();
        },

        reassignUidsDeep(block) {
            const copy = this.normalizeBlock({
                component: block.component,
                settings: cloneDeep(block.settings || {})
            });
            const strip = (b) => {
                b._uid = `blk-${++blockUid}`;
                if (b.settings && Array.isArray(b.settings.blocks)) {
                    b.settings.blocks.forEach(strip);
                }
            };
            strip(copy);
            return copy;
        },

        duplicateBlockInList(list, index) {
            if (!Array.isArray(list) || !list[index]) return;
            const copy = this.reassignUidsDeep(list[index]);
            list.splice(index + 1, 0, copy);
            this.selectedUid = copy._uid;
            this.emitUpdate();
        },

        removeBlockInList(list, index) {
            if (!Array.isArray(list)) return;
            const removed = list[index];
            list.splice(index, 1);
            if (removed && (removed._uid === this.selectedUid || !this.findBlockContext(this.blocks, this.selectedUid))) {
                const fallback = list[index] || list[index - 1] || this.blocks[0] || null;
                this.selectedUid = fallback ? fallback._uid : null;
            }
            this.emitUpdate();
        },

        moveBlockInList(list, index, delta) {
            if (!Array.isArray(list)) return;
            const target = index + delta;
            if (target < 0 || target >= list.length) return;
            const [item] = list.splice(index, 1);
            list.splice(target, 0, item);
            this.emitUpdate();
        },

        setStyleProp(prop, value) {
            if (!this.selectedBlock) return;
            if (!this.selectedBlock.settings || typeof this.selectedBlock.settings !== 'object') {
                this.selectedBlock.settings = {};
            }
            this.selectedBlock.settings[prop] = value;
            this.emitUpdate();
        },

        isValidHexColor(val) {
            return typeof val === 'string' && /^#[0-9a-fA-F]{6}$/.test(val.trim());
        },

        isHexDark(hex) {
            if (!this.isValidHexColor(hex)) return false;
            const clean = hex.trim().slice(1);
            const r = parseInt(clean.slice(0, 2), 16) / 255;
            const g = parseInt(clean.slice(2, 4), 16) / 255;
            const b = parseInt(clean.slice(4, 6), 16) / 255;
            const luminance = 0.2126 * r + 0.7152 * g + 0.0722 * b;
            return luminance < 0.54;
        },

        resolveNamedColor(token) {
            if (this.isValidHexColor(token)) return token.trim();
            if (token === 'dark') return '#0f172a';
            if (token === 'primary') return this.primaryColor;
            if (token === 'white' || token === 'light') return '#ffffff';
            if (token === 'muted') return '#f8fafc';
            return null;
        },

        resolveBlockVisuals(block, parentDark = false, nested = false) {
            const s = (block && block.settings) || {};
            const isCover = block.component === 'cover';
            const isGroup = block.component === 'group';

            const bgImageUrl = (s.bgImageUrl && String(s.bgImageUrl).trim())
                || this.getAssetPreviewUrl(s.bgImage)
                || (isCover ? this.getAssetPreviewUrl(s.image) : null);

            const defaultBg = isCover
                ? 'dark'
                : (block.component === 'hero'
                    ? (nested ? '' : 'muted')
                    : (block.component === 'cta' ? 'primary' : (nested ? '' : 'white')));

            const bgMode = s.bgVariant !== undefined && s.bgVariant !== '' ? s.bgVariant : defaultBg;
            let bgCss = nested ? 'transparent' : '#ffffff';
            if (bgMode === 'custom' && this.isValidHexColor(s.bgColor)) {
                bgCss = s.bgColor.trim();
            } else {
                const resolved = this.resolveNamedColor(bgMode);
                if (resolved) bgCss = resolved;
            }

            const overlayRaw = (s.bgOverlayColor && String(s.bgOverlayColor).trim())
                || (isCover ? (s.overlayColor || 'dark') : (bgImageUrl ? 'dark' : ''));
            const overlayColorCss = this.resolveNamedColor(overlayRaw) || '#0f172a';

            const rawOp = s.bgOverlayOpacity !== undefined && s.bgOverlayOpacity !== ''
                ? Number(s.bgOverlayOpacity)
                : (isCover ? Number(s.overlayOpacity ?? 55) : (bgImageUrl ? 55 : 0));
            const opacityPct = Number.isFinite(rawOp) ? Math.min(100, Math.max(0, rawOp)) : 0;
            const hasOverlay = Boolean(overlayRaw && opacityPct > 0);
            const overlayOpacity = opacityPct / 100;

            let surfaceIsDark = false;
            if (hasOverlay && opacityPct >= 30) {
                surfaceIsDark = this.isHexDark(overlayColorCss);
            } else if (bgCss !== 'transparent') {
                surfaceIsDark = this.isHexDark(bgCss);
            } else if (nested) {
                surfaceIsDark = Boolean(parentDark);
            }

            let colorCss = (nested && bgCss === 'transparent' && !hasOverlay) ? 'inherit' : (surfaceIsDark ? '#ffffff' : '#0f172a');
            let isDarkSurface = surfaceIsDark;

            if (s.textColor === 'light') {
                colorCss = '#ffffff';
                isDarkSurface = true;
            } else if (s.textColor === 'dark') {
                colorCss = '#0f172a';
                isDarkSurface = false;
            } else if (this.isValidHexColor(s.textColor)) {
                colorCss = s.textColor.trim();
                isDarkSurface = !this.isHexDark(colorCss);
            }

            const padMap = { sm: '24px 28px', md: '44px 36px', lg: '64px 40px' };
            const nestedPadMap = { sm: '12px 14px', md: '20px 22px', lg: '30px 28px' };
            const hasVisibleBox = bgCss !== 'transparent' || Boolean(bgImageUrl) || hasOverlay;
            const pad = (nested && !hasVisibleBox && !s.padding)
                ? '10px 12px'
                : (nested ? (nestedPadMap[s.padding || 'md'] || nestedPadMap.md) : (padMap[s.padding || 'md'] || padMap.md));
            const align = s.align || (isCover ? 'center' : (block.component === 'hero' && !this.getAssetPreviewUrl(s.image) ? 'center' : (nested ? 'inherit' : 'left')));

            let extraCss = '';
            if (isCover) {
                const minHMap = { sm: '300px', md: '440px', lg: '580px' };
                const minH = minHMap[s.minHeight || 'md'] || minHMap.md;
                const justifyMap = { start: 'flex-start', center: 'center', end: 'flex-end' };
                const justify = justifyMap[s.verticalAlign || 'center'] || 'center';
                extraCss += `min-height:${minH};display:flex;flex-direction:column;justify-content:${justify};border-radius:10px;`;
            }
            if (isGroup) {
                const radiusMap = { none: '0px', md: '10px', xl: '18px' };
                const radius = radiusMap[s.radius || 'md'] || '10px';
                const border = s.bordered
                    ? `1px solid ${isDarkSurface ? 'rgba(255,255,255,0.22)' : 'rgba(15,23,42,0.14)'}`
                    : '0';
                extraCss += `border-radius:${radius};border:${border};`;
            } else if (nested && (bgCss !== 'transparent' || bgImageUrl || hasOverlay)) {
                extraCss += 'border-radius:10px;';
            }

            const schemeCss = (nested && bgCss === 'transparent' && !hasOverlay)
                ? ''
                : (isDarkSurface ? 'color-scheme:dark;' : 'color-scheme:light;');

            return {
                bgImageUrl,
                isDarkSurface,
                overlayStyle: hasOverlay ? `background:${overlayColorCss};opacity:${overlayOpacity};` : '',
                surfaceStyle: `background:${bgCss};color:${colorCss};padding:${pad};text-align:${align};${schemeCss}${extraCss}transition:background .15s,padding .15s;`
            };
        },

        onCustomBgColor(hex) {
            if (!this.selectedBlock) return;
            if (!this.selectedBlock.settings || typeof this.selectedBlock.settings !== 'object') {
                this.selectedBlock.settings = {};
            }
            this.selectedBlock.settings.bgVariant = 'custom';
            this.selectedBlock.settings.bgColor = hex;
            this.emitUpdate();
        },

        onOverlayColorPick(hex) {
            if (!this.selectedBlock) return;
            if (!this.selectedBlock.settings || typeof this.selectedBlock.settings !== 'object') {
                this.selectedBlock.settings = {};
            }
            if (this.selectedBlock.component === 'cover') {
                this.selectedBlock.settings.overlayColor = hex;
            }
            this.selectedBlock.settings.bgOverlayColor = hex;
            if (!this.selectedBlock.settings.bgOverlayOpacity && !this.selectedBlock.settings.overlayOpacity) {
                this.selectedBlock.settings.bgOverlayOpacity = '55';
            }
            this.emitUpdate();
        },

        getBlockOverlayColorValue(block) {
            const s = (block && block.settings) || {};
            if (s.bgOverlayColor) return s.bgOverlayColor;
            if (block && block.component === 'cover') return s.overlayColor || 'dark';
            return (s.bgImage || s.bgImageUrl) ? 'dark' : '';
        },

        getBlockOverlayOpacityValue(block) {
            const s = (block && block.settings) || {};
            if (s.bgOverlayOpacity !== undefined && s.bgOverlayOpacity !== '') return Number(s.bgOverlayOpacity);
            if (block && block.component === 'cover') return Number(s.overlayOpacity ?? 55);
            return (s.bgImage || s.bgImageUrl) ? 55 : 0;
        },

        getStyleProp(block, prop, fallback) {
            return (block && block.settings && block.settings[prop]) ? block.settings[prop] : fallback;
        },

        getAssetPreviewUrl(asset) {
            if (!asset) return null;
            const path = typeof asset === 'string' ? asset.trim() : (asset.path || '').trim();
            if (!path) return null;
            if (/^(https?:)?\/\//i.test(path) || path.startsWith('data:')) return path;
            const clean = path.replace(/^\/+/, '');
            if (clean.startsWith('storage/uploads/')) {
                return App.base('/' + clean);
            }
            return App.base('/storage/uploads/' + clean);
        },

        getBlockSurfaceStyle(block, parentDark = false, nested = false) {
            const s = block.settings || {};
            const defaultBg = block.component === 'hero'
                ? (nested ? '' : 'muted')
                : (block.component === 'cta' ? 'primary' : (nested ? '' : 'white'));
            const bg = s.bgVariant !== undefined && s.bgVariant !== '' ? s.bgVariant : defaultBg;
            const padMap = { sm: '24px 28px', md: '44px 36px', lg: '64px 40px' };
            const nestedPadMap = { sm: '12px 14px', md: '20px 22px', lg: '30px 28px' };
            const pad = (nested && !bg && !s.padding)
                ? '10px 12px'
                : (nested ? (nestedPadMap[s.padding || 'md'] || nestedPadMap.md) : (padMap[s.padding || 'md'] || padMap.md));
            const align = s.align || (block.component === 'hero' && !this.getAssetPreviewUrl(s.image) ? 'center' : (nested ? 'inherit' : 'left'));

            let bgCss = nested ? 'transparent' : '#ffffff';
            let colorCss = nested ? 'inherit' : '#0f172a';
            let schemeCss = '';

            if (bg === 'white') {
                bgCss = '#ffffff';
                colorCss = '#0f172a';
                schemeCss = 'color-scheme:light;';
            } else if (bg === 'muted') {
                bgCss = '#f8fafc';
                colorCss = '#0f172a';
                schemeCss = 'color-scheme:light;';
            } else if (bg === 'primary') {
                bgCss = this.primaryColor;
                colorCss = '#ffffff';
                schemeCss = 'color-scheme:dark;';
            } else if (bg === 'dark') {
                bgCss = '#0f172a';
                colorCss = '#f8fafc';
                schemeCss = 'color-scheme:dark;';
            } else if (nested && parentDark) {
                colorCss = '#ffffff';
                schemeCss = 'color-scheme:dark;';
            }

            return `background:${bgCss};color:${colorCss};padding:${pad};text-align:${align};${schemeCss}transition:background .15s,padding .15s;`;
        },

        getInnerContainerStyle(block, nested = false) {
            if (nested && (!block.settings || !block.settings.width)) {
                return 'width:100%;';
            }
            const width = (block.settings && block.settings.width) || 'default';
            const map = { narrow: '720px', default: '1040px', wide: '1240px' };
            return `max-width:${map[width] || map.default};margin:0 auto;`;
        },

        addRepeaterItem(block, prop, itemTemplate) {
            if (!block || !block.settings) return;
            if (!Array.isArray(block.settings[prop])) {
                block.settings[prop] = [];
            }
            block.settings[prop].push(cloneDeep(itemTemplate));
            this.emitUpdate();
        },

        removeRepeaterItem(block, prop, idx) {
            if (!block || !block.settings || !Array.isArray(block.settings[prop])) return;
            block.settings[prop].splice(idx, 1);
            this.emitUpdate();
        },

        addColumnCard(block) {
            this.addRepeaterItem(block, 'items', {
                title: this.tr('Nowa karta', 'New card'),
                text: this.tr('Opis nowej karty...', 'Card description...'),
                linkText: '',
                linkUrl: ''
            });
        },

        removeColumnCard(block, idx) {
            this.removeRepeaterItem(block, 'items', idx);
        },

        addSectionItem(block) {
            if (!block) return;
            if (block.component === 'pricing') {
                this.addRepeaterItem(block, 'plans', {
                    name: this.tr('Nowy pakiet', 'New plan'),
                    price: '990 zł',
                    period: '/ projekt',
                    description: '',
                    features: "Funkcja 1\nFunkcja 2",
                    ctaText: this.tr('Wybierz', 'Select'),
                    ctaLink: '/kontakt',
                    highlighted: false
                });
                return;
            }
            if (block.component === 'stats') {
                this.addRepeaterItem(block, 'items', {
                    value: '100%',
                    label: this.tr('Nowa metryka', 'Metric'),
                    detail: ''
                });
                return;
            }
            if (block.component === 'testimonials') {
                this.addRepeaterItem(block, 'items', {
                    quote: this.tr('Świetne rozwiązanie...', 'Great solution...'),
                    author: this.tr('Autor', 'Author'),
                    role: '',
                    rating: '5'
                });
                return;
            }
            if (block.component === 'faq') {
                this.addRepeaterItem(block, 'items', {
                    question: this.tr('Nowe pytanie?', 'New question?'),
                    answer: this.tr('Odpowiedź...', 'Answer...')
                });
            }
        },

        toggleCodeMode() {
            if (!this.codeMode) {
                this.codeDraft = JSON.stringify(this.serializeBlocks(), null, 2);
                this.codeError = '';
                this.codeMode = true;
            } else {
                try {
                    const parsed = JSON.parse(this.codeDraft || '[]');
                    if (!Array.isArray(parsed)) {
                        this.codeError = this.tr('Dane muszą być tablicą bloków JSON.', 'Data must be a JSON array of blocks.');
                        return;
                    }
                    this.blocks = this.normalizeValue(parsed);
                    this.selectedUid = this.blocks.length ? this.blocks[0]._uid : null;
                    this.codeError = '';
                    this.codeMode = false;
                    this.emitUpdate();
                } catch (e) {
                    this.codeError = this.tr('Nieprawidłowy JSON: ', 'Invalid JSON: ') + e.message;
                }
            }
        }
    },

    template: /*html*/`
        <div class="bowtie-gutenberg-editor" :class="{'is-fullscreen': fullscreen}" field="layout">
            <!-- Górny pasek narzędzi edytora -->
            <div class="bowtie-gb-topbar">
                <div class="kiss-flex kiss-flex-middle kiss-flex-wrap" gap="small" style="flex:1;">
                    <button type="button" class="kiss-button kiss-button-small kiss-button-primary" @click="openTopbarInserter" style="min-width:34px;">
                        <icon class="kiss-margin-xsmall-end">add</icon>
                        {{ tr('Dodaj blok', 'Add block') }}
                    </button>

                    <button type="button" class="kiss-button kiss-button-small" :class="{'kiss-button-primary': inspectorTab === 'outline'}" @click="inspectorTab = (inspectorTab === 'outline' ? 'content' : 'outline')" :title="tr('Przegląd listy bloków', 'Document outline')">
                        <icon class="kiss-margin-xsmall-end">format_list_bulleted</icon>
                        {{ totalBlockCount }} {{ pluralBlocks(totalBlockCount) }}
                    </button>

                    <div class="kiss-button-group" v-if="!codeMode">
                        <button type="button" class="kiss-button kiss-button-small" :class="{'kiss-button-primary': viewport === 'desktop'}" @click="viewport = 'desktop'" :title="tr('Widok Desktop', 'Desktop view')">
                            <icon>desktop_windows</icon>
                        </button>
                        <button type="button" class="kiss-button kiss-button-small" :class="{'kiss-button-primary': viewport === 'tablet'}" @click="viewport = 'tablet'" :title="tr('Widok Tablet', 'Tablet view')">
                            <icon>tablet_mac</icon>
                        </button>
                        <button type="button" class="kiss-button kiss-button-small" :class="{'kiss-button-primary': viewport === 'mobile'}" @click="viewport = 'mobile'" :title="tr('Widok Telefon', 'Mobile view')">
                            <icon>smartphone</icon>
                        </button>
                    </div>
                </div>

                <div class="kiss-flex kiss-flex-middle kiss-flex-wrap" gap="small">
                    <div class="kiss-button-group" v-if="localeStore && localeStore.languages && localeStore.languages.length">
                        <button
                            type="button"
                            class="kiss-button kiss-button-small"
                            :class="{'kiss-button-primary': localeStore.active === 'default'}"
                            @click="localeStore.active = 'default'"
                            :title="localeStore.defaultName"
                        >
                            {{ (localeStore.defaultLocale || 'pl').toUpperCase() }}
                        </button>
                        <button
                            type="button"
                            v-for="lang in localeStore.languages"
                            :key="lang.code"
                            class="kiss-button kiss-button-small"
                            :class="{'kiss-button-primary': localeStore.active === lang.code}"
                            @click="localeStore.active = lang.code"
                            :title="lang.name"
                        >
                            {{ lang.code.toUpperCase() }}
                        </button>
                    </div>

                    <button type="button" class="kiss-button kiss-button-small" :class="{'kiss-button-primary': fullscreen}" @click="fullscreen = !fullscreen">
                        <icon class="kiss-margin-xsmall-end">{{ fullscreen ? 'fullscreen_exit' : 'fullscreen' }}</icon>
                        {{ fullscreen ? tr('Zamknij pełny ekran', 'Exit fullscreen') : tr('Pełny ekran', 'Fullscreen') }}
                    </button>

                    <button type="button" class="kiss-button kiss-button-small" :class="{'kiss-button-primary': codeMode}" @click="toggleCodeMode">
                        <icon class="kiss-margin-xsmall-end">{{ codeMode ? 'visibility' : 'code' }}</icon>
                        {{ codeMode ? tr('Edytor wizualny', 'Visual editor') : 'JSON' }}
                    </button>
                </div>
            </div>

            <!-- Tryb kodu JSON -->
            <div v-if="codeMode" class="kiss-padding">
                <textarea
                    class="kiss-textarea kiss-input kiss-width-1-1 kiss-text-monospace kiss-size-small"
                    v-model="codeDraft"
                    rows="20"
                    style="min-height: 420px;"
                ></textarea>
                <div class="kiss-color-danger kiss-size-small kiss-margin-xsmall-top" v-if="codeError">{{ codeError }}</div>
                <div class="kiss-margin-small-top">
                    <button type="button" class="kiss-button kiss-button-small kiss-button-primary" @click="toggleCodeMode">
                        {{ tr('Zastosuj JSON i wróć do widoku WYSIWYG', 'Apply JSON & return to WYSIWYG') }}
                    </button>
                </div>
            </div>

            <!-- Główny obszar roboczy: Canvas WYSIWYG + Prawy Inspektor -->
            <div v-else class="bowtie-gb-workspace">
                <!-- Środek: Wizualne płótno WYSIWYG -->
                <div class="bowtie-gb-canvas-scroll">
                    <div class="bowtie-gb-canvas-frame" :style="canvasWidthStyle">
                        <div class="bowtie-gb-empty" v-if="!blocks.length">
                            <div v-if="localeStore && localeStore.active !== 'default'" style="margin-bottom:1.25rem;padding:1rem;border-radius:10px;background:#f8fafc;border:1px solid #cbd5e1;">
                                <p style="margin:0 0 0.75rem;color:#0f172a;font-weight:600;">
                                    {{ tr('Wersja językowa ' + localeStore.active.toUpperCase() + ' nie ma jeszcze bloków.', 'No blocks yet for ' + localeStore.active.toUpperCase() + '.') }}
                                </p>
                                <div class="kiss-flex kiss-flex-center kiss-flex-wrap" gap="small">
                                    <button
                                        type="button"
                                        class="kiss-button kiss-button-small kiss-button-primary"
                                        :class="{'kiss-disabled': localeStore.translating}"
                                        @click="triggerTranslate(localeStore.active)"
                                    >
                                        <icon class="kiss-margin-xsmall-end">translate</icon>
                                        {{ localeStore.translating ? tr('Tłumaczenie...', 'Translating...') : tr('Przetłumacz automatycznie (' + (localeStore.provider === 'deepl' ? 'DeepL' : 'OpenAI') + ')', 'Auto-translate') }}
                                    </button>
                                    <button
                                        type="button"
                                        class="kiss-button kiss-button-small"
                                        :class="{'kiss-disabled': localeStore.translating}"
                                        @click="triggerCopyLocale(localeStore.active)"
                                    >
                                        <icon class="kiss-margin-xsmall-end">content_copy</icon>
                                        {{ tr('Kopiuj bloki z ' + (localeStore.defaultLocale || 'pl').toUpperCase(), 'Copy blocks from default') }}
                                    </button>
                                </div>
                            </div>
                            <p style="margin:0 0 1rem;color:#475569;">
                                {{ tr('Strona jest pusta. Wybierz pierwszy blok, aby zacząć projektować wizualnie:', 'Page is empty. Pick your first block to start designing:') }}
                            </p>
                            <div class="kiss-flex kiss-flex-center kiss-flex-wrap" gap="small">
                                <button
                                    type="button"
                                    class="kiss-button kiss-button-small kiss-button-primary"
                                    v-for="def in availableBlocks"
                                    :key="def.key"
                                    @click="openInserter(blocks, 0, ''); addBlock(def.key)"
                                >
                                    <icon class="kiss-margin-xsmall-end">add</icon>
                                    {{ def.label }}
                                </button>
                            </div>
                        </div>

                        <bowtie-block-list
                            v-if="blocks.length"
                            v-model="blocks"
                            :nested="false"
                            :parent-dark="false"
                        ></bowtie-block-list>
                    </div>
                </div>

                <!-- Prawy panel: Inspektor zaznaczonego bloku + Mapa bloków -->
                <aside class="bowtie-gb-inspector">
                    <div class="bowtie-inspector-tabs">
                        <button type="button" :class="{'is-active': inspectorTab === 'content'}" @click="inspectorTab = 'content'">
                            {{ tr('Ustawienia bloku', 'Block settings') }}
                        </button>
                        <button type="button" :class="{'is-active': inspectorTab === 'style'}" @click="inspectorTab = 'style'">
                            {{ tr('Wygląd i układ', 'Style & layout') }}
                        </button>
                        <button type="button" :class="{'is-active': inspectorTab === 'outline'}" @click="inspectorTab = 'outline'">
                            {{ tr('Lista bloków', 'Outline') }}
                        </button>
                    </div>

                    <div class="bowtie-inspector-body" v-if="inspectorTab === 'outline' || !selectedBlock">
                        <div class="kiss-size-xsmall kiss-text-bold kiss-color-muted kiss-margin-small-bottom" style="text-transform:uppercase;">
                            {{ tr('Struktura strony (drzewo bloków)', 'Document outline') }}
                        </div>
                        <div v-if="!outlineItems.length" class="kiss-size-small kiss-color-muted">
                            {{ tr('Brak bloków.', 'No blocks.') }}
                        </div>
                        <div
                            v-for="item in outlineItems"
                            :key="item.block._uid"
                            class="bowtie-outline-item"
                            :class="{'is-active': item.block._uid === selectedUid}"
                            :style="{ paddingLeft: (item.depth * 14 + 8) + 'px' }"
                            @click="selectBlock(item.block._uid); inspectorTab = 'content'"
                        >
                            <span class="bowtie-outline-num">{{ item.numLabel }}</span>
                            <div style="min-width:0;flex:1;">
                                <div class="kiss-size-small kiss-text-bold">{{ getBlockLabel(item.block.component) }}</div>
                                <div class="kiss-size-xsmall kiss-color-muted kiss-text-truncate">{{ getBlockPreview(item.block) }}</div>
                            </div>
                        </div>
                    </div>

                    <div class="bowtie-inspector-body" v-else-if="inspectorTab === 'content'">
                        <!-- Ścieżka zagnieżdżenia (Breadcrumb) -->
                        <div class="bowtie-inspector-breadcrumb" v-if="selectedBreadcrumb.length > 1">
                            <template v-for="(anc, aIdx) in selectedBreadcrumb" :key="anc._uid">
                                <span v-if="aIdx > 0" style="opacity:.5;">›</span>
                                <button
                                    type="button"
                                    :class="{'is-current': aIdx === selectedBreadcrumb.length - 1}"
                                    @click="selectBlock(anc._uid)"
                                >
                                    {{ getBlockLabel(anc.component) }}
                                </button>
                            </template>
                        </div>

                        <div class="kiss-flex kiss-flex-middle kiss-margin-small-bottom" gap="small">
                            <kiss-svg class="kiss-color-primary" :src="$baseUrl(getBlockIcon(selectedBlock.component))" width="20" height="20"><canvas width="20" height="20"></canvas></kiss-svg>
                            <strong class="kiss-size-small">{{ getBlockLabel(selectedBlock.component) }}</strong>
                        </div>

                        <fields-renderer
                            :key="selectedBlock._uid"
                            v-model="selectedBlock.settings"
                            :fields="getBlockFields(selectedBlock.component)"
                            :nested="true"
                            @update:modelValue="emitUpdate"
                        ></fields-renderer>

                        <!-- Zarządzanie zagnieżdżonymi blokami w Grupie / Okładce -->
                        <div v-if="isContainerBlock(selectedBlock.component)" class="kiss-margin-top">
                            <div class="kiss-flex kiss-flex-middle kiss-margin-small-bottom">
                                <strong class="kiss-size-xsmall kiss-flex-1">
                                    {{ tr('Bloki wewnątrz', 'Nested blocks') }} ({{ (selectedBlock.settings.blocks || []).length }})
                                </strong>
                                <button
                                    type="button"
                                    class="kiss-button kiss-button-small kiss-button-primary"
                                    @click="openInserter(selectedBlock.settings.blocks || (selectedBlock.settings.blocks = []), (selectedBlock.settings.blocks || []).length, getBlockLabel(selectedBlock.component))"
                                >
                                    <icon>add</icon>
                                </button>
                            </div>
                            <div
                                v-for="(child, chIdx) in (selectedBlock.settings.blocks || [])"
                                :key="child._uid"
                                class="bowtie-outline-item"
                                style="border:1px solid rgba(128,128,128,.22);"
                                @click="selectBlock(child._uid)"
                            >
                                <span class="bowtie-outline-num">{{ chIdx + 1 }}</span>
                                <div style="min-width:0;flex:1;">
                                    <div class="kiss-size-xsmall kiss-text-bold">{{ getBlockLabel(child.component) }}</div>
                                    <div class="kiss-size-xsmall kiss-color-muted kiss-text-truncate">{{ getBlockPreview(child) }}</div>
                                </div>
                            </div>
                        </div>

                        <div v-if="selectedBlock.component === 'columns'" class="kiss-margin-top">
                            <div class="kiss-flex kiss-flex-middle kiss-margin-small-bottom">
                                <strong class="kiss-size-xsmall kiss-flex-1">{{ tr('Zarządzanie kartami', 'Manage cards') }}</strong>
                                <button type="button" class="kiss-button kiss-button-small kiss-button-primary" @click="addColumnCard(selectedBlock)">
                                    <icon>add</icon>
                                </button>
                            </div>
                            <div v-for="(c, cIdx) in (selectedBlock.settings.items || [])" :key="cIdx" class="kiss-padding-small kiss-margin-xsmall-bottom" style="border:1px solid rgba(128,128,128,.2);border-radius:6px;">
                                <div class="kiss-flex kiss-flex-middle kiss-margin-xsmall-bottom" gap="small">
                                    <input type="text" class="kiss-input kiss-input-small kiss-flex-1" v-model="c.title" @input="emitUpdate" :placeholder="tr('Tytuł', 'Title')" />
                                    <button type="button" class="kiss-button kiss-button-small kiss-color-danger" @click="removeColumnCard(selectedBlock, cIdx)"><icon>delete</icon></button>
                                </div>
                                <input type="text" class="kiss-input kiss-input-small kiss-margin-xsmall-bottom kiss-width-1-1" v-model="c.linkText" @input="emitUpdate" :placeholder="tr('Tekst linku (opcj.)', 'Link text (opt.)')" />
                                <input type="text" class="kiss-input kiss-input-small kiss-width-1-1" v-model="c.linkUrl" @input="emitUpdate" :placeholder="tr('URL linku (np. /kontakt)', 'Link URL')" />
                            </div>
                        </div>

                        <div v-if="selectedBlock.component === 'pricing'" class="kiss-margin-top">
                            <div class="kiss-flex kiss-flex-middle kiss-margin-small-bottom">
                                <strong class="kiss-size-xsmall kiss-flex-1">{{ tr('Pakiety cenowe', 'Pricing plans') }}</strong>
                                <button type="button" class="kiss-button kiss-button-small kiss-button-primary" @click="addSectionItem(selectedBlock)">
                                    <icon>add</icon>
                                </button>
                            </div>
                            <div v-for="(p, pIdx) in (selectedBlock.settings.plans || [])" :key="pIdx" class="kiss-padding-small kiss-margin-xsmall-bottom" style="border:1px solid rgba(128,128,128,.2);border-radius:6px;">
                                <div class="kiss-flex kiss-flex-middle kiss-margin-xsmall-bottom" gap="small">
                                    <input type="text" class="kiss-input kiss-input-small kiss-flex-1" v-model="p.name" @input="emitUpdate" :placeholder="tr('Nazwa', 'Name')" />
                                    <button type="button" class="kiss-button kiss-button-small kiss-color-danger" @click="removeRepeaterItem(selectedBlock, 'plans', pIdx)"><icon>delete</icon></button>
                                </div>
                                <div class="kiss-flex kiss-margin-xsmall-bottom" gap="small">
                                    <input type="text" class="kiss-input kiss-input-small kiss-flex-1" v-model="p.price" @input="emitUpdate" :placeholder="tr('Cena', 'Price')" />
                                    <input type="text" class="kiss-input kiss-input-small kiss-flex-1" v-model="p.period" @input="emitUpdate" :placeholder="tr('Okres', 'Period')" />
                                </div>
                                <label class="kiss-flex kiss-flex-middle kiss-size-xsmall kiss-margin-xsmall-bottom" gap="xsmall">
                                    <input type="checkbox" v-model="p.highlighted" @change="emitUpdate" />
                                    <span>{{ tr('Wyróżniony (Polecany)', 'Highlighted') }}</span>
                                </label>
                                <textarea class="kiss-textarea kiss-input kiss-width-1-1 kiss-size-xsmall" v-model="p.features" @input="emitUpdate" rows="3" :placeholder="tr('Lista funkcji (1 w linii)', 'Features (1 per line)')"></textarea>
                            </div>
                        </div>

                        <div v-if="selectedBlock.component === 'stats' || selectedBlock.component === 'testimonials' || selectedBlock.component === 'faq'" class="kiss-margin-top">
                            <div class="kiss-flex kiss-flex-middle kiss-margin-small-bottom">
                                <strong class="kiss-size-xsmall kiss-flex-1">{{ tr('Elementy sekcji', 'Section items') }}</strong>
                                <button
                                    type="button"
                                    class="kiss-button kiss-button-small kiss-button-primary"
                                    @click="addSectionItem(selectedBlock)"
                                >
                                    <icon>add</icon>
                                </button>
                            </div>
                            <div v-for="(it, itIdx) in (selectedBlock.settings.items || [])" :key="itIdx" class="kiss-padding-small kiss-margin-xsmall-bottom" style="border:1px solid rgba(128,128,128,.2);border-radius:6px;">
                                <div class="kiss-flex kiss-flex-middle kiss-margin-xsmall-bottom" gap="small">
                                    <span class="kiss-size-xsmall kiss-text-bold kiss-flex-1 kiss-text-truncate">{{ it.question || it.author || it.value || ('#' + (itIdx + 1)) }}</span>
                                    <button type="button" class="kiss-button kiss-button-small kiss-color-danger" @click="removeRepeaterItem(selectedBlock, 'items', itIdx)"><icon>delete</icon></button>
                                </div>
                                <template v-if="selectedBlock.component === 'stats'">
                                    <input type="text" class="kiss-input kiss-input-small kiss-margin-xsmall-bottom kiss-width-1-1" v-model="it.value" @input="emitUpdate" :placeholder="tr('Wartość', 'Value')" />
                                    <input type="text" class="kiss-input kiss-input-small kiss-width-1-1" v-model="it.label" @input="emitUpdate" :placeholder="tr('Etykieta', 'Label')" />
                                </template>
                                <template v-else-if="selectedBlock.component === 'testimonials'">
                                    <input type="text" class="kiss-input kiss-input-small kiss-margin-xsmall-bottom kiss-width-1-1" v-model="it.author" @input="emitUpdate" :placeholder="tr('Autor', 'Author')" />
                                    <input type="text" class="kiss-input kiss-input-small kiss-width-1-1" v-model="it.role" @input="emitUpdate" :placeholder="tr('Rola / Firma', 'Role')" />
                                </template>
                                <template v-else>
                                    <input type="text" class="kiss-input kiss-input-small kiss-width-1-1" v-model="it.question" @input="emitUpdate" :placeholder="tr('Pytanie', 'Question')" />
                                </template>
                            </div>
                        </div>
                    </div>

                    <div class="bowtie-inspector-body" v-else-if="inspectorTab === 'style'">
                        <div class="bowtie-inspector-breadcrumb" v-if="selectedBreadcrumb.length > 1">
                            <template v-for="(anc, aIdx) in selectedBreadcrumb" :key="anc._uid">
                                <span v-if="aIdx > 0" style="opacity:.5;">›</span>
                                <button
                                    type="button"
                                    :class="{'is-current': aIdx === selectedBreadcrumb.length - 1}"
                                    @click="selectBlock(anc._uid)"
                                >
                                    {{ getBlockLabel(anc.component) }}
                                </button>
                            </template>
                        </div>

                        <div class="bowtie-insp-group">
                            <label>{{ tr('Kolor i tło bloku', 'Block background & color') }}</label>
                            <div class="bowtie-swatch-row">
                                <button type="button" :class="{'is-active': !selectedBlock.settings.bgVariant}" @click="setStyleProp('bgVariant', '')">{{ tr('Domyślne', 'Auto') }}</button>
                                <button type="button" :class="{'is-active': selectedBlock.settings.bgVariant === 'white'}" @click="setStyleProp('bgVariant', 'white')">{{ tr('Białe', 'White') }}</button>
                                <button type="button" :class="{'is-active': selectedBlock.settings.bgVariant === 'muted'}" @click="setStyleProp('bgVariant', 'muted')">{{ tr('Szare', 'Muted') }}</button>
                                <button type="button" :class="{'is-active': selectedBlock.settings.bgVariant === 'primary'}" @click="setStyleProp('bgVariant', 'primary')">{{ tr('Marka', 'Brand') }}</button>
                                <button type="button" :class="{'is-active': selectedBlock.settings.bgVariant === 'dark'}" @click="setStyleProp('bgVariant', 'dark')">{{ tr('Ciemne', 'Dark') }}</button>
                                <button type="button" :class="{'is-active': selectedBlock.settings.bgVariant === 'custom'}" @click="setStyleProp('bgVariant', 'custom')">{{ tr('Własny', 'Custom') }}</button>
                            </div>
                            <div class="bowtie-color-row">
                                <input
                                    type="color"
                                    class="bowtie-color-picker"
                                    :value="isValidHexColor(selectedBlock.settings.bgColor) ? selectedBlock.settings.bgColor : '#1e293b'"
                                    @input="onCustomBgColor($event.target.value)"
                                    :title="tr('Wybierz własny kolor tła', 'Pick custom background color')"
                                >
                                <input
                                    type="text"
                                    class="kiss-input kiss-input-small kiss-flex-1 kiss-text-monospace"
                                    :value="selectedBlock.settings.bgColor || ''"
                                    @input="onCustomBgColor($event.target.value)"
                                    placeholder="#1e293b"
                                >
                                <button
                                    type="button"
                                    class="kiss-button kiss-button-small"
                                    v-if="selectedBlock.settings.bgColor || selectedBlock.settings.bgVariant === 'custom'"
                                    @click="selectedBlock.settings.bgColor = ''; setStyleProp('bgVariant', '')"
                                    :title="tr('Resetuj kolor', 'Reset color')"
                                >
                                    <icon>close</icon>
                                </button>
                            </div>
                        </div>

                        <div class="bowtie-insp-group">
                            <label>{{ tr('Kolor tekstu', 'Text color') }}</label>
                            <div class="bowtie-swatch-row">
                                <button type="button" :class="{'is-active': !selectedBlock.settings.textColor}" @click="setStyleProp('textColor', '')">{{ tr('Auto kontrast', 'Auto contrast') }}</button>
                                <button type="button" :class="{'is-active': selectedBlock.settings.textColor === 'dark'}" @click="setStyleProp('textColor', 'dark')">{{ tr('Ciemny', 'Dark') }}</button>
                                <button type="button" :class="{'is-active': selectedBlock.settings.textColor === 'light'}" @click="setStyleProp('textColor', 'light')">{{ tr('Jasny', 'Light') }}</button>
                            </div>
                            <div class="bowtie-color-row">
                                <input
                                    type="color"
                                    class="bowtie-color-picker"
                                    :value="isValidHexColor(selectedBlock.settings.textColor) ? selectedBlock.settings.textColor : '#0f172a'"
                                    @input="setStyleProp('textColor', $event.target.value)"
                                    :title="tr('Własny kolor tekstu', 'Custom text color')"
                                >
                                <input
                                    type="text"
                                    class="kiss-input kiss-input-small kiss-flex-1 kiss-text-monospace"
                                    :value="selectedBlock.settings.textColor || ''"
                                    @input="setStyleProp('textColor', $event.target.value)"
                                    :placeholder="tr('Auto lub #hex', 'Auto or #hex')"
                                >
                                <button
                                    type="button"
                                    class="kiss-button kiss-button-small"
                                    v-if="selectedBlock.settings.textColor"
                                    @click="setStyleProp('textColor', '')"
                                    :title="tr('Resetuj kolor tekstu', 'Reset text color')"
                                >
                                    <icon>close</icon>
                                </button>
                            </div>
                        </div>

                        <div class="bowtie-insp-group">
                            <label>{{ tr('Obraz w tle i nakładka kolorystyczna', 'Background image & color overlay') }}</label>
                            <field-asset
                                v-if="selectedBlock.component !== 'cover'"
                                :key="'bg-asset-' + selectedBlock._uid"
                                v-model="selectedBlock.settings.bgImage"
                                :filter="{type: 'image'}"
                                @update:modelValue="emitUpdate"
                            ></field-asset>
                            <div class="bowtie-color-row" v-if="selectedBlock.component !== 'cover'">
                                <input
                                    type="text"
                                    class="kiss-input kiss-input-small kiss-flex-1"
                                    v-model="selectedBlock.settings.bgImageUrl"
                                    @input="emitUpdate"
                                    :placeholder="tr('lub wklej URL obrazu tła (https://...)', 'or paste background image URL...')"
                                >
                                <button
                                    type="button"
                                    class="kiss-button kiss-button-small"
                                    v-if="selectedBlock.settings.bgImageUrl"
                                    @click="setStyleProp('bgImageUrl', '')"
                                >
                                    <icon>close</icon>
                                </button>
                            </div>

                            <div class="kiss-size-xsmall kiss-color-muted kiss-margin-small-top kiss-margin-xsmall-bottom">
                                {{ tr('Nakładka kolorystyczna', 'Color overlay') }}
                            </div>
                            <div class="bowtie-swatch-row">
                                <button type="button" :class="{'is-active': !getBlockOverlayColorValue(selectedBlock)}" @click="selectedBlock.settings.bgOverlayColor = ''; selectedBlock.settings.overlayColor = ''; setStyleProp('bgOverlayOpacity', '0')">{{ tr('Brak', 'None') }}</button>
                                <button type="button" :class="{'is-active': getBlockOverlayColorValue(selectedBlock) === 'dark'}" @click="onOverlayColorPick('dark')">{{ tr('Ciemna', 'Dark') }}</button>
                                <button type="button" :class="{'is-active': getBlockOverlayColorValue(selectedBlock) === 'primary'}" @click="onOverlayColorPick('primary')">{{ tr('Marka', 'Brand') }}</button>
                                <button type="button" :class="{'is-active': getBlockOverlayColorValue(selectedBlock) === 'light'}" @click="onOverlayColorPick('light')">{{ tr('Jasna', 'Light') }}</button>
                            </div>
                            <div class="bowtie-color-row">
                                <input
                                    type="color"
                                    class="bowtie-color-picker"
                                    :value="isValidHexColor(getBlockOverlayColorValue(selectedBlock)) ? getBlockOverlayColorValue(selectedBlock) : '#0f172a'"
                                    @input="onOverlayColorPick($event.target.value)"
                                    :title="tr('Własny kolor nakładki', 'Custom overlay color')"
                                >
                                <input
                                    type="text"
                                    class="kiss-input kiss-input-small kiss-flex-1 kiss-text-monospace"
                                    :value="getBlockOverlayColorValue(selectedBlock)"
                                    @input="onOverlayColorPick($event.target.value)"
                                    placeholder="#0f172a"
                                >
                            </div>
                            <div class="bowtie-range-row kiss-margin-small-top">
                                <span class="kiss-size-xsmall kiss-color-muted">{{ tr('Krycie', 'Opacity') }}</span>
                                <input
                                    type="range"
                                    min="0"
                                    max="95"
                                    step="5"
                                    :value="getBlockOverlayOpacityValue(selectedBlock)"
                                    @input="setStyleProp('bgOverlayOpacity', $event.target.value); if (selectedBlock.component === 'cover') setStyleProp('overlayOpacity', $event.target.value);"
                                >
                                <span class="kiss-size-xsmall kiss-text-bold" style="min-width:34px;text-align:right;">{{ getBlockOverlayOpacityValue(selectedBlock) }}%</span>
                            </div>
                        </div>

                        <div class="bowtie-insp-group">
                            <label>{{ tr('Wyrównanie tekstu', 'Text alignment') }}</label>
                            <div class="kiss-button-group kiss-width-1-1 kiss-flex">
                                <button type="button" class="kiss-button kiss-button-small kiss-flex-1" :class="{'kiss-button-primary': (selectedBlock.settings.align || 'left') === 'left'}" @click="setStyleProp('align', 'left')"><icon>format_align_left</icon></button>
                                <button type="button" class="kiss-button kiss-button-small kiss-flex-1" :class="{'kiss-button-primary': selectedBlock.settings.align === 'center'}" @click="setStyleProp('align', 'center')"><icon>format_align_center</icon></button>
                                <button type="button" class="kiss-button kiss-button-small kiss-flex-1" :class="{'kiss-button-primary': selectedBlock.settings.align === 'right'}" @click="setStyleProp('align', 'right')"><icon>format_align_right</icon></button>
                            </div>
                        </div>

                        <div class="bowtie-insp-group">
                            <label>{{ tr('Odstępy pionowe (Padding)', 'Vertical spacing') }}</label>
                            <div class="kiss-button-group kiss-width-1-1 kiss-flex">
                                <button type="button" class="kiss-button kiss-button-small kiss-flex-1" :class="{'kiss-button-primary': selectedBlock.settings.padding === 'sm'}" @click="setStyleProp('padding', 'sm')">S</button>
                                <button type="button" class="kiss-button kiss-button-small kiss-flex-1" :class="{'kiss-button-primary': (selectedBlock.settings.padding || 'md') === 'md'}" @click="setStyleProp('padding', 'md')">M</button>
                                <button type="button" class="kiss-button kiss-button-small kiss-flex-1" :class="{'kiss-button-primary': selectedBlock.settings.padding === 'lg'}" @click="setStyleProp('padding', 'lg')">L</button>
                            </div>
                        </div>

                        <div class="bowtie-insp-group">
                            <label>{{ tr('Szerokość treści', 'Content width') }}</label>
                            <div class="kiss-button-group kiss-width-1-1 kiss-flex">
                                <button type="button" class="kiss-button kiss-button-small kiss-flex-1" :class="{'kiss-button-primary': selectedBlock.settings.width === 'narrow'}" @click="setStyleProp('width', 'narrow')">{{ tr('Wąska', 'Narrow') }}</button>
                                <button type="button" class="kiss-button kiss-button-small kiss-flex-1" :class="{'kiss-button-primary': (selectedBlock.settings.width || 'default') === 'default'}" @click="setStyleProp('width', 'default')">{{ tr('Standard', 'Default') }}</button>
                                <button type="button" class="kiss-button kiss-button-small kiss-flex-1" :class="{'kiss-button-primary': selectedBlock.settings.width === 'wide'}" @click="setStyleProp('width', 'wide')">{{ tr('Szeroka', 'Wide') }}</button>
                            </div>
                        </div>

                        <div class="bowtie-insp-group" v-if="selectedBlock.component === 'hero'">
                            <label>{{ tr('Pozycja zdjęcia w Hero', 'Hero image position') }}</label>
                            <div class="kiss-button-group kiss-width-1-1 kiss-flex">
                                <button type="button" class="kiss-button kiss-button-small kiss-flex-1" :class="{'kiss-button-primary': (selectedBlock.settings.imagePosition || 'right') === 'right'}" @click="setStyleProp('imagePosition', 'right')">{{ tr('Po prawej', 'Right') }}</button>
                                <button type="button" class="kiss-button kiss-button-small kiss-flex-1" :class="{'kiss-button-primary': selectedBlock.settings.imagePosition === 'left'}" @click="setStyleProp('imagePosition', 'left')">{{ tr('Po lewej', 'Left') }}</button>
                            </div>
                        </div>
                    </div>
                </aside>
            </div>

            <!-- Modal wyboru bloku (Block Inserter) -->
            <teleport to="body">
                <kiss-dialog open="true" size="large" v-if="inserterOpen">
                    <kiss-content class="animated fadeInUp faster">
                        <div class="kiss-flex kiss-flex-middle kiss-margin-bottom">
                            <div class="kiss-size-4 kiss-flex-1">
                                <strong v-if="insertTargetLabel">{{ tr('Wstaw blok wewnątrz:', 'Insert block inside:') }} {{ insertTargetLabel }}</strong>
                                <strong v-else>{{ tr('Wybierz blok do wstawienia', 'Choose a block to insert') }}</strong>
                            </div>
                            <button type="button" class="kiss-button kiss-button-small" @click="inserterOpen = false">
                                <icon>close</icon>
                            </button>
                        </div>

                        <div class="kiss-margin-bottom">
                            <input
                                id="bowtie-block-search"
                                type="text"
                                class="kiss-input kiss-width-1-1"
                                v-model="blockSearch"
                                :placeholder="tr('Szukaj bloku (np. grupa, okładka, hero, tekst, obrazek, cta, kolumny)...', 'Search block...')"
                            >
                        </div>

                        <kiss-grid cols="2@m" gap="small">
                            <kiss-card
                                v-for="def in availableBlocks"
                                :key="def.key"
                                theme="bordered contrast"
                                class="kiss-padding kiss-cursor-pointer"
                                style="border-radius: 10px;"
                                @click="addBlock(def.key)"
                            >
                                <div class="kiss-flex kiss-flex-middle" gap="small">
                                    <kiss-svg class="kiss-color-primary" :src="$baseUrl(def.icon)" width="28" height="28"><canvas width="28" height="28"></canvas></kiss-svg>
                                    <div class="kiss-flex-1">
                                        <div class="kiss-text-bold">{{ def.label }}</div>
                                        <div class="kiss-size-xsmall kiss-color-muted" v-if="def.info">{{ def.info }}</div>
                                    </div>
                                    <icon class="kiss-color-primary">add_circle_outline</icon>
                                </div>
                            </kiss-card>
                        </kiss-grid>

                        <div class="kiss-margin-top kiss-align-right">
                            <button type="button" class="kiss-button" @click="inserterOpen = false">{{ tr('Anuluj', 'Cancel') }}</button>
                        </div>
                    </kiss-content>
                </kiss-dialog>
            </teleport>
        </div>
    `
};
