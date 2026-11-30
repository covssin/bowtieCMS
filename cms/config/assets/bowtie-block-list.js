export default {
    name: 'bowtie-block-list',

    inject: ['bowtieEditor'],

    props: {
        modelValue: {
            type: Array,
            default: () => []
        },
        nested: {
            type: Boolean,
            default: false
        },
        parentDark: {
            type: Boolean,
            default: false
        },
        containerLabel: {
            type: String,
            default: ''
        },
        layoutClass: {
            type: String,
            default: 'layout-stack gap-md'
        }
    },

    emits: ['update:modelValue'],

    computed: {
        dragGroup() {
            return {
                name: 'bowtie-blocks',
                pull: true,
                put: (to, from, dragEl) => {
                    if (!dragEl || !to || !to.el) return true;
                    return !dragEl.contains(to.el);
                }
            };
        }
    },

    methods: {
        tr(pl, en) {
            return this.bowtieEditor.tr(pl, en);
        },

        onDragListUpdate(nextList) {
            this.$emit('update:modelValue', Array.isArray(nextList) ? nextList : []);
            this.bowtieEditor.emitUpdate();
        },

        checkCanMove(evt) {
            if (evt && evt.dragged && evt.to && evt.dragged.contains(evt.to)) {
                return false;
            }
            return true;
        },

        ensureChildBlocks(block) {
            if (!block.settings || typeof block.settings !== 'object') {
                block.settings = {};
            }
            if (!Array.isArray(block.settings.blocks)) {
                block.settings.blocks = [];
            }
            return block.settings.blocks;
        },

        visualsOf(block) {
            return this.bowtieEditor.resolveBlockVisuals(block, this.parentDark, this.nested);
        },

        getGroupLayoutClass(block) {
            const s = block.settings || {};
            const mode = ['stack', 'row', 'grid'].includes(s.layoutMode) ? s.layoutMode : 'stack';
            const gap = ['sm', 'md', 'lg'].includes(s.gap) ? s.gap : 'md';
            return `layout-${mode} gap-${gap}`;
        },

        addQuickNested(block, componentKey) {
            const children = this.ensureChildBlocks(block);
            this.bowtieEditor.openInserter(children, children.length, this.bowtieEditor.getBlockLabel(block.component));
            if (componentKey) {
                this.bowtieEditor.addBlock(componentKey);
            }
        },

        parseFeatureLines(raw) {
            return String(raw || '').split(/\r?\n/).map((s) => s.trim()).filter(Boolean);
        },

        renderStars(rating) {
            const n = Math.max(1, Math.min(5, parseInt(rating || '5', 10) || 5));
            return '★'.repeat(n) + '☆'.repeat(5 - n);
        }
    },

    template: /*html*/`
        <div :class="nested ? ['bowtie-nested-blocks', layoutClass] : 'bowtie-root-blocks'">
            <vue-draggable
                :modelValue="modelValue"
                handle=".bowtie-block-handle"
                animation="150"
                :group="dragGroup"
                :move="checkCanMove"
                @update:modelValue="onDragListUpdate"
                @end="bowtieEditor.emitUpdate"
            >
                <div
                    v-for="(block, index) in modelValue"
                    :key="block._uid"
                    class="bowtie-wysiwyg-block"
                    :class="{'is-selected': bowtieEditor.selectedUid === block._uid, 'bowtie-nested-block': nested}"
                    @click.stop="bowtieEditor.selectBlock(block._uid)"
                >
                    <!-- Pływający pasek narzędzi zaznaczonego bloku -->
                    <div class="bowtie-floating-bar" v-if="bowtieEditor.selectedUid === block._uid">
                        <a class="bowtie-block-handle" :title="tr('Przeciągnij blok', 'Drag block')">
                            <icon>drag_indicator</icon>
                        </a>
                        <span class="bowtie-floating-label">{{ bowtieEditor.getBlockLabel(block.component) }}</span>
                        <span class="bowtie-bar-sep"></span>
                        <button type="button" :disabled="index === 0" @click.stop="bowtieEditor.moveBlockInList(modelValue, index, -1)" :title="tr('Przesuń wyżej', 'Move up')">
                            <icon>arrow_upward</icon>
                        </button>
                        <button type="button" :disabled="index === modelValue.length - 1" @click.stop="bowtieEditor.moveBlockInList(modelValue, index, 1)" :title="tr('Przesuń niżej', 'Move down')">
                            <icon>arrow_downward</icon>
                        </button>
                        <button type="button" @click.stop="bowtieEditor.duplicateBlockInList(modelValue, index)" :title="tr('Duplikuj blok', 'Duplicate block')">
                            <icon>content_copy</icon>
                        </button>
                        <button type="button" v-if="bowtieEditor.isContainerBlock(block.component)" @click.stop="bowtieEditor.openInserter(ensureChildBlocks(block), ensureChildBlocks(block).length, bowtieEditor.getBlockLabel(block.component))" :title="tr('Dodaj blok wewnątrz', 'Add nested block')">
                            <icon>playlist_add</icon>
                        </button>
                        <button type="button" @click.stop="bowtieEditor.openInserter(modelValue, index + 1, containerLabel)" :title="tr('Wstaw blok poniżej', 'Insert block below')">
                            <icon>add</icon>
                        </button>
                        <button type="button" class="is-danger" @click.stop="bowtieEditor.removeBlockInList(modelValue, index)" :title="tr('Usuń blok', 'Delete block')">
                            <icon>delete</icon>
                        </button>
                    </div>

                    <!-- Etykieta podpowiedzi przy najechaniu -->
                    <div class="bowtie-hover-tag" v-else>
                        {{ bowtieEditor.getBlockLabel(block.component) }}
                    </div>

                    <!-- JEDNOLITA POWIERZCHNIA TŁA, KOLORU, OBRAZU I NAKŁADKI DLA KAŻDEGO BLOKU -->
                    <div class="bowtie-canvas-surface" :style="visualsOf(block).surfaceStyle">
                        <img
                            v-if="visualsOf(block).bgImageUrl"
                            class="bowtie-block-bg-media"
                            :src="visualsOf(block).bgImageUrl"
                            alt=""
                        />
                        <div
                            v-if="visualsOf(block).overlayStyle"
                            class="bowtie-block-bg-overlay"
                            :style="visualsOf(block).overlayStyle"
                        ></div>

                        <div class="bowtie-block-inner" :style="bowtieEditor.getInnerContainerStyle(block, nested)">

                            <!-- 0. KONTENER ZAGNIEŻDŻONYCH BLOKÓW: GRUPA LUB OKŁADKA -->
                            <div v-if="block.component === 'group' || block.component === 'cover'" class="bowtie-preview-group">
                                <div class="bowtie-nested-zone">
                                    <bowtie-block-list
                                        v-if="ensureChildBlocks(block).length"
                                        v-model="block.settings.blocks"
                                        :nested="true"
                                        :parent-dark="visualsOf(block).isDarkSurface"
                                        :container-label="bowtieEditor.getBlockLabel(block.component)"
                                        :layout-class="block.component === 'group' ? getGroupLayoutClass(block) : 'layout-stack gap-md'"
                                    ></bowtie-block-list>

                                    <div v-else class="bowtie-nested-empty">
                                        <span style="font-size:12px;opacity:.9;">
                                            {{ block.component === 'cover'
                                                ? tr('Okładka — dodaj bloki wewnątrz (np. tekst, CTA, grupa):', 'Cover — add inner blocks:')
                                                : tr('Pusta Grupa — zagnieźdź dowolne bloki wewnątrz:', 'Empty Group — nest blocks inside:')
                                            }}
                                        </span>
                                        <div class="kiss-flex kiss-flex-center kiss-flex-wrap" gap="small">
                                            <button type="button" class="bowtie-nested-add-btn" @click.stop="bowtieEditor.openInserter(ensureChildBlocks(block), 0, bowtieEditor.getBlockLabel(block.component))">
                                                <icon style="font-size:15px;">add</icon>
                                                <span>{{ tr('Wybierz blok', 'Choose block') }}</span>
                                            </button>
                                            <button type="button" class="bowtie-nested-add-btn" @click.stop="addQuickNested(block, 'text')">+ {{ tr('Tekst', 'Text') }}</button>
                                            <button type="button" class="bowtie-nested-add-btn" @click.stop="addQuickNested(block, 'cta')">+ {{ tr('CTA', 'CTA') }}</button>
                                        </div>
                                    </div>

                                    <div class="bowtie-nested-footer-add" v-if="ensureChildBlocks(block).length">
                                        <button type="button" class="bowtie-nested-add-btn" @click.stop="bowtieEditor.openInserter(ensureChildBlocks(block), ensureChildBlocks(block).length, bowtieEditor.getBlockLabel(block.component))">
                                            <icon style="font-size:15px;">add</icon>
                                            <span>{{ block.component === 'cover' ? tr('Dodaj blok w Okładce', 'Add block in Cover') : tr('Dodaj blok do Grupy', 'Add block to Group') }}</span>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- 1. BLOK HERO -->
                            <div v-else-if="block.component === 'hero'" class="bowtie-preview-hero" :class="{'has-image': !!bowtieEditor.getAssetPreviewUrl(block.settings.image), 'image-left': block.settings.imagePosition === 'left'}">
                                <div class="bowtie-hero-text">
                                    <textarea
                                        class="bowtie-inline-h1"
                                        rows="2"
                                        v-model="block.settings.heading"
                                        @input="bowtieEditor.emitUpdate"
                                        :placeholder="tr('Wpisz główny nagłówek H1...', 'Enter H1 headline...')"
                                    ></textarea>
                                    <textarea
                                        class="bowtie-inline-lead"
                                        v-model="block.settings.subheading"
                                        @input="bowtieEditor.emitUpdate"
                                        rows="2"
                                        :placeholder="tr('Wpisz opis pod nagłówkiem...', 'Enter subtitle...')"
                                    ></textarea>
                                    <div class="bowtie-hero-cta-wrap" v-if="block.settings.ctaText || bowtieEditor.selectedUid === block._uid">
                                        <span class="bowtie-cta-pill" :style="{ background: visualsOf(block).isDarkSurface ? '#ffffff' : bowtieEditor.primaryColor, color: visualsOf(block).isDarkSurface ? '#0f172a' : '#ffffff' }">
                                            <input
                                                type="text"
                                                class="bowtie-inline-btn-input"
                                                v-model="block.settings.ctaText"
                                                @input="bowtieEditor.emitUpdate"
                                                :placeholder="tr('Tekst przycisku CTA...', 'CTA label...')"
                                            />
                                        </span>
                                    </div>
                                </div>

                                <div class="bowtie-hero-media" v-if="bowtieEditor.getAssetPreviewUrl(block.settings.image)">
                                    <img :src="bowtieEditor.getAssetPreviewUrl(block.settings.image)" :alt="block.settings.heading || ''" />
                                </div>
                            </div>

                            <!-- 2. BLOK TEKSTOWY -->
                            <div v-else-if="block.component === 'text'" class="bowtie-preview-prose">
                                <field-wysiwyg
                                    v-model="block.settings.content"
                                    height="auto"
                                    @update:modelValue="bowtieEditor.emitUpdate"
                                ></field-wysiwyg>
                            </div>

                            <!-- 3. BLOK OBRAZKA -->
                            <div v-else-if="block.component === 'image'" class="bowtie-preview-image">
                                <img v-if="bowtieEditor.getAssetPreviewUrl(block.settings.image)" :src="bowtieEditor.getAssetPreviewUrl(block.settings.image)" :alt="block.settings.alt || ''" />
                                <div v-else class="bowtie-media-placeholder" @click.stop="bowtieEditor.selectBlock(block._uid); bowtieEditor.inspectorTab = 'content'">
                                    <icon size="larger">image</icon>
                                    <div>{{ tr('Wybierz obraz w prawym panelu inspektora →', 'Select an image in the right inspector panel →') }}</div>
                                </div>
                                <input
                                    type="text"
                                    class="bowtie-inline-caption"
                                    v-model="block.settings.caption"
                                    @input="bowtieEditor.emitUpdate"
                                    :placeholder="tr('Dodaj podpis pod zdjęciem (opcjonalnie)...', 'Add image caption (optional)...')"
                                />
                            </div>

                            <!-- 4. BANER CTA -->
                            <div v-else-if="block.component === 'cta'" class="bowtie-preview-cta">
                                <div style="flex:1;min-width:180px;">
                                    <textarea
                                        class="bowtie-inline-h2"
                                        rows="1"
                                        v-model="block.settings.heading"
                                        @input="bowtieEditor.emitUpdate"
                                        :placeholder="tr('Nagłówek banera CTA...', 'CTA heading...')"
                                    ></textarea>
                                    <textarea
                                        class="bowtie-inline-lead"
                                        v-model="block.settings.description"
                                        @input="bowtieEditor.emitUpdate"
                                        rows="2"
                                        :placeholder="tr('Opis zachęcający do akcji...', 'Supporting text...')"
                                    ></textarea>
                                </div>
                                <div class="bowtie-cta-pill" :style="{ background: visualsOf(block).isDarkSurface ? '#ffffff' : bowtieEditor.primaryColor, color: visualsOf(block).isDarkSurface ? '#0f172a' : '#ffffff', border: '1px solid rgba(15,23,42,.12)' }">
                                    <input
                                        type="text"
                                        class="bowtie-inline-btn-input"
                                        v-model="block.settings.buttonText"
                                        @input="bowtieEditor.emitUpdate"
                                        :placeholder="tr('Przycisk...', 'Button...')"
                                    />
                                </div>
                            </div>

                            <!-- 5. KOLUMNY / KARTY -->
                            <div v-else-if="block.component === 'columns'" class="bowtie-preview-columns">
                                <input
                                    type="text"
                                    class="bowtie-inline-h2"
                                    v-model="block.settings.heading"
                                    @input="bowtieEditor.emitUpdate"
                                    :placeholder="tr('Nagłówek sekcji kolumn (opcjonalnie)...', 'Columns heading (optional)...')"
                                    style="margin-bottom: 1.25rem;"
                                />
                                <div class="bowtie-cols-grid" :style="{ gridTemplateColumns: 'repeat(' + (String(block.settings.columnsCount) === '2' ? 2 : 3) + ', minmax(0, 1fr))' }">
                                    <div class="bowtie-col-card" v-for="(card, cIdx) in (block.settings.items || [])" :key="cIdx">
                                        <input
                                            type="text"
                                            class="bowtie-inline-card-title"
                                            v-model="card.title"
                                            @input="bowtieEditor.emitUpdate"
                                            :placeholder="tr('Tytuł karty', 'Card title')"
                                        />
                                        <textarea
                                            class="bowtie-inline-card-text"
                                            v-model="card.text"
                                            @input="bowtieEditor.emitUpdate"
                                            rows="3"
                                            :placeholder="tr('Opis karty...', 'Card text...')"
                                        ></textarea>
                                        <div class="bowtie-col-card-link" v-if="card.linkText">
                                            <span>{{ card.linkText }} →</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- 6. SEKCJA KONTAKTOWA -->
                            <div v-else-if="block.component === 'contact'" class="bowtie-preview-contact">
                                <div class="bowtie-contact-info">
                                    <textarea
                                        class="bowtie-inline-h2"
                                        rows="1"
                                        v-model="block.settings.heading"
                                        @input="bowtieEditor.emitUpdate"
                                        :placeholder="tr('Nagłówek sekcji kontaktowej...', 'Contact heading...')"
                                    ></textarea>
                                    <textarea
                                        class="bowtie-inline-lead"
                                        v-model="block.settings.description"
                                        @input="bowtieEditor.emitUpdate"
                                        rows="2"
                                        :placeholder="tr('Krótki opis...', 'Short description...')"
                                    ></textarea>
                                    <div class="bowtie-contact-meta">
                                        <div><strong>E-mail:</strong> {{ block.settings.email || 'kontakt@kmucha.pl' }}</div>
                                        <div v-if="block.settings.phone"><strong>Telefon:</strong> {{ block.settings.phone }}</div>
                                        <div v-if="block.settings.address"><strong>Lokalizacja:</strong> {{ block.settings.address }}</div>
                                    </div>
                                </div>
                                <div class="bowtie-contact-form-mock">
                                    <div class="bowtie-mock-field">{{ tr('Imię i nazwisko *', 'Full name *') }}</div>
                                    <div class="bowtie-mock-field">{{ tr('Adres e-mail *', 'Email *') }}</div>
                                    <div class="bowtie-mock-field">{{ tr('Temat wiadomości *', 'Subject *') }}</div>
                                    <div class="bowtie-mock-area">{{ tr('Treść wiadomości *', 'Message *') }}</div>
                                    <span class="bowtie-mock-btn" :style="{ background: bowtieEditor.primaryColor }">{{ block.settings.submitText || tr('Wyślij wiadomość', 'Send message') }}</span>
                                </div>
                            </div>

                            <!-- 7. CENNIK / PAKIETY CENOWE -->
                            <div v-else-if="block.component === 'pricing'" class="bowtie-preview-pricing">
                                <input
                                    type="text"
                                    class="bowtie-inline-h2"
                                    v-model="block.settings.heading"
                                    @input="bowtieEditor.emitUpdate"
                                    :placeholder="tr('Nagłówek cennika...', 'Pricing heading...')"
                                />
                                <textarea
                                    v-if="block.settings.subheading || bowtieEditor.selectedUid === block._uid"
                                    class="bowtie-inline-lead"
                                    v-model="block.settings.subheading"
                                    @input="bowtieEditor.emitUpdate"
                                    rows="2"
                                    style="margin-bottom:1.1rem;"
                                    :placeholder="tr('Krótki opis nad cennikiem...', 'Subheading...')"
                                ></textarea>
                                <div class="bowtie-pricing-grid" :style="{ gridTemplateColumns: 'repeat(' + Math.min(3, Math.max(1, (block.settings.plans || []).length)) + ', minmax(0, 1fr))' }">
                                    <div class="bowtie-pricing-card" :class="{'is-featured': !!plan.highlighted}" v-for="(plan, pIdx) in (block.settings.plans || [])" :key="pIdx">
                                        <div>
                                            <span class="bowtie-pricing-badge" v-if="plan.highlighted">{{ tr('Polecany', 'Recommended') }}</span>
                                            <input type="text" class="bowtie-inline-card-title" v-model="plan.name" @input="bowtieEditor.emitUpdate" :placeholder="tr('Nazwa pakietu', 'Plan name')" />
                                            <input type="text" class="bowtie-pricing-price" v-model="plan.price" @input="bowtieEditor.emitUpdate" placeholder="0 zł" />
                                            <input type="text" class="bowtie-inline-card-text" v-model="plan.period" @input="bowtieEditor.emitUpdate" :placeholder="tr('Okres / dopisek', 'Period')" style="font-size:0.78rem;margin-bottom:0.4rem;" />
                                            <textarea class="bowtie-inline-card-text" v-model="plan.description" @input="bowtieEditor.emitUpdate" rows="2" :placeholder="tr('Opis pakietu...', 'Description...')"></textarea>
                                            <ul class="bowtie-pricing-features" v-if="parseFeatureLines(plan.features).length">
                                                <li v-for="(feat, fIdx) in parseFeatureLines(plan.features)" :key="fIdx">✓ {{ feat }}</li>
                                            </ul>
                                        </div>
                                        <div style="margin-top:0.85rem;">
                                            <span class="bowtie-mock-btn" :style="{ background: plan.highlighted ? bowtieEditor.primaryColor : '#0f172a', width: '100%', textAlign: 'center' }">
                                                {{ plan.ctaText || tr('Wybierz pakiet', 'Choose plan') }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- 8. LICZBY / STATYSTYKI -->
                            <div v-else-if="block.component === 'stats'" class="bowtie-preview-stats">
                                <input
                                    v-if="block.settings.heading || bowtieEditor.selectedUid === block._uid"
                                    type="text"
                                    class="bowtie-inline-h2"
                                    v-model="block.settings.heading"
                                    @input="bowtieEditor.emitUpdate"
                                    :placeholder="tr('Nagłówek statystyk (opcjonalnie)...', 'Stats heading...')"
                                    style="margin-bottom:1rem;"
                                />
                                <div class="bowtie-stats-grid" :style="{ gridTemplateColumns: 'repeat(' + Math.min(4, Math.max(1, (block.settings.items || []).length)) + ', minmax(0, 1fr))' }">
                                    <div class="bowtie-stat-card" v-for="(st, sIdx) in (block.settings.items || [])" :key="sIdx">
                                        <input type="text" class="bowtie-stat-value" v-model="st.value" @input="bowtieEditor.emitUpdate" placeholder="100%" />
                                        <input type="text" class="bowtie-inline-card-title" v-model="st.label" @input="bowtieEditor.emitUpdate" style="text-align:center!important;font-size:0.92rem;" :placeholder="tr('Etykieta', 'Label')" />
                                        <input type="text" class="bowtie-inline-card-text" v-model="st.detail" @input="bowtieEditor.emitUpdate" style="text-align:center!important;font-size:0.8rem;" :placeholder="tr('Opis...', 'Detail...')" />
                                    </div>
                                </div>
                            </div>

                            <!-- 9. OPINIE / REFERENCJE -->
                            <div v-else-if="block.component === 'testimonials'" class="bowtie-preview-testimonials">
                                <input
                                    type="text"
                                    class="bowtie-inline-h2"
                                    v-model="block.settings.heading"
                                    @input="bowtieEditor.emitUpdate"
                                    :placeholder="tr('Nagłówek opinii...', 'Testimonials heading...')"
                                    style="margin-bottom:1rem;"
                                />
                                <div class="bowtie-testimonials-grid" :style="{ gridTemplateColumns: 'repeat(' + Math.min(3, Math.max(1, (block.settings.items || []).length)) + ', minmax(0, 1fr))' }">
                                    <div class="bowtie-testimonial-card" v-for="(tm, tIdx) in (block.settings.items || [])" :key="tIdx">
                                        <div class="bowtie-testimonial-stars">{{ renderStars(tm.rating) }}</div>
                                        <textarea class="bowtie-inline-card-text" v-model="tm.quote" @input="bowtieEditor.emitUpdate" rows="3" :placeholder="tr('Cytat...', 'Quote...')"></textarea>
                                        <input type="text" class="bowtie-inline-card-title" v-model="tm.author" @input="bowtieEditor.emitUpdate" style="margin-top:0.5rem;margin-bottom:0.1rem;font-size:0.92rem;" :placeholder="tr('Autor', 'Author')" />
                                        <input type="text" class="bowtie-inline-card-text" v-model="tm.role" @input="bowtieEditor.emitUpdate" style="font-size:0.8rem;" :placeholder="tr('Rola / Firma', 'Role')" />
                                    </div>
                                </div>
                            </div>

                            <!-- 10. FAQ (PYTANIA I ODPOWIEDZI) -->
                            <div v-else-if="block.component === 'faq'" class="bowtie-preview-faq">
                                <input
                                    type="text"
                                    class="bowtie-inline-h2"
                                    v-model="block.settings.heading"
                                    @input="bowtieEditor.emitUpdate"
                                    :placeholder="tr('Nagłówek FAQ...', 'FAQ heading...')"
                                />
                                <textarea
                                    v-if="block.settings.subheading || bowtieEditor.selectedUid === block._uid"
                                    class="bowtie-inline-lead"
                                    v-model="block.settings.subheading"
                                    @input="bowtieEditor.emitUpdate"
                                    rows="2"
                                    style="margin-bottom:1rem;"
                                    :placeholder="tr('Krótki opis...', 'Subheading...')"
                                ></textarea>
                                <div class="bowtie-faq-list">
                                    <div class="bowtie-faq-item" v-for="(fq, fIdx) in (block.settings.items || [])" :key="fIdx">
                                        <input type="text" class="bowtie-inline-card-title" v-model="fq.question" @input="bowtieEditor.emitUpdate" :placeholder="tr('Pytanie...', 'Question...')" />
                                        <textarea class="bowtie-inline-card-text" v-model="fq.answer" @input="bowtieEditor.emitUpdate" rows="2" :placeholder="tr('Odpowiedź...', 'Answer...')"></textarea>
                                    </div>
                                </div>
                            </div>

                            <!-- Fallback -->
                            <div v-else>
                                <fields-renderer
                                    v-model="block.settings"
                                    :fields="bowtieEditor.getBlockFields(block.component)"
                                    :nested="true"
                                    @update:modelValue="bowtieEditor.emitUpdate"
                                ></fields-renderer>
                            </div>

                        </div>
                    </div>

                    <!-- Łącznik wstawiania między blokami -->
                    <div class="bowtie-between-inserter">
                        <button type="button" @click.stop="bowtieEditor.openInserter(modelValue, index + 1, containerLabel)" :title="tr('Wstaw blok poniżej', 'Insert block below')">
                            <icon>add</icon>
                        </button>
                    </div>
                </div>
            </vue-draggable>
        </div>
    `
};
