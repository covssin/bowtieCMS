<?php
$isPl = str_starts_with((string) $this->helper('i18n')->locale, 'pl');
?>
<kiss-container class="kiss-margin-small" size="small">

    <ul class="kiss-breadcrumbs">
        <li><a href="<?= $this->route('/system') ?>"><?= t('Settings') ?></a></li>
        <li><a href="<?= $this->route('/content/collection/items/posts') ?>"><?= $this->escape($settings['type_name']) ?></a></li>
    </ul>

    <vue-view>
        <template>

            <div class="kiss-margin-large-bottom kiss-flex kiss-flex-middle">
                <div class="kiss-flex-1">
                    <div class="kiss-size-4 kiss-text-bold">
                        <?= $isPl ? 'Ustawienia modułu wpisów i nazwy typu wpisu' : 'Blog module & Post Type settings' ?>
                    </div>
                    <div class="kiss-size-small kiss-color-muted kiss-margin-xsmall-top">
                        <?= $isPl
                            ? 'Zmień nazwę typu wpisu w całym panelu CMS oraz na frontendzie (np. Wpisy blogowe, Aktualności, Poradnik, Case Studies).'
                            : 'Rename the post type across the CMS panel and frontend navigation (e.g. Blog, News, Case Studies).'
                        ?>
                    </div>
                </div>
                <a class="kiss-button kiss-button-small" href="<?= $this->route('/content/collection/items/posts') ?>">
                    <icon class="kiss-margin-small-end">arrow_back</icon>
                    {{ settings.type_name || 'Wpisy' }}
                </a>
            </div>

            <form :class="{'kiss-disabled': saving}" @submit.prevent="save">

                <kiss-card class="kiss-padding-large kiss-margin" theme="contrast bordered">

                    <div class="kiss-margin">
                        <label class="kiss-text-bold kiss-display-block kiss-margin-xsmall-bottom">
                            <?= $isPl ? 'Nazwa Typu wpisu (liczba mnoga)' : 'Post Type Name (plural)' ?> <span class="kiss-color-danger">*</span>
                        </label>
                        <input
                            class="kiss-input kiss-width-1-1"
                            type="text"
                            v-model="settings.type_name"
                            maxlength="80"
                            placeholder="np. Wpisy blogowe, Aktualności, Poradnik"
                            required
                        >
                        <div class="kiss-size-xsmall kiss-color-muted kiss-margin-xsmall-top">
                            <?= $isPl ? 'Szybkie propozycje:' : 'Quick presets:' ?>
                            <a href @click.prevent="applyPreset('Wpisy blogowe', 'Wpis', 'blog')">Wpisy blogowe</a> ·
                            <a href @click.prevent="applyPreset('Aktualności', 'Aktualność', 'aktualnosci')">Aktualności</a> ·
                            <a href @click.prevent="applyPreset('Artykuły', 'Artykuł', 'artykuly')">Artykuły</a> ·
                            <a href @click.prevent="applyPreset('Poradnik', 'Poradnik', 'poradnik')">Poradnik</a> ·
                            <a href @click.prevent="applyPreset('Case Studies', 'Realizacja', 'realizacje')">Case Studies</a>
                        </div>
                    </div>

                    <div class="kiss-margin">
                        <label class="kiss-text-bold kiss-display-block kiss-margin-xsmall-bottom">
                            <?= $isPl ? 'Nazwa pojedynczego wpisu' : 'Singular item name' ?>
                        </label>
                        <input
                            class="kiss-input kiss-width-1-1"
                            type="text"
                            v-model="settings.singular_name"
                            maxlength="60"
                            placeholder="np. Wpis, Artykuł, Aktualność"
                            required
                        >
                    </div>

                    <div class="kiss-margin">
                        <div class="kiss-flex kiss-flex-middle kiss-margin-xsmall-bottom">
                            <label class="kiss-text-bold kiss-flex-1">
                                <?= $isPl ? 'Adres URL archiwum wpisów (slug)' : 'Archive base URL slug' ?> <span class="kiss-color-danger">*</span>
                            </label>
                            <button
                                type="button"
                                class="kiss-button kiss-button-small"
                                @click="slugFromTypeName()"
                            >
                                <?= $isPl ? 'Generuj z nazwy' : 'From name' ?>
                            </button>
                        </div>
                        <input
                            class="kiss-input kiss-width-1-1 kiss-text-monospace"
                            type="text"
                            v-model="settings.slug"
                            pattern="[a-z0-9\-]+"
                            placeholder="np. blog"
                            required
                        >
                        <div class="kiss-size-xsmall kiss-color-muted kiss-margin-xsmall-top">
                            <?= $isPl ? 'Lista wpisów:' : 'Archive URL:' ?>
                            <code>/{{ cleanSlug }}</code>
                            &nbsp;|&nbsp;
                            <?= $isPl ? 'Pojedynczy wpis:' : 'Single post:' ?>
                            <code>/{{ cleanSlug }}/tytul-wpisu</code>
                        </div>
                    </div>

                    <div class="kiss-margin">
                        <label class="kiss-flex kiss-flex-middle" gap="small">
                            <input type="checkbox" class="kiss-checkbox" v-model="settings.show_in_nav">
                            <span class="kiss-text-bold"><?= $isPl ? 'Pokaż pozycję w głównym menu nawigacji strony' : 'Show archive link in main site navigation' ?></span>
                        </label>
                    </div>

                    <div class="kiss-margin-top kiss-margin-remove-bottom">
                        <label class="kiss-text-bold kiss-display-block kiss-margin-xsmall-bottom">
                            <?= $isPl ? 'Tempo czytania (słów na minutę)' : 'Reading speed (words per minute)' ?>
                        </label>
                        <input
                            class="kiss-input kiss-width-small"
                            type="number"
                            min="100"
                            max="400"
                            v-model.number="settings.words_per_minute"
                        >
                    </div>

                </kiss-card>

                <app-actionbar>
                    <kiss-container size="small">
                        <div class="kiss-flex kiss-flex-middle kiss-flex-end">
                            <div class="kiss-button-group">
                                <a class="kiss-button" href="<?= $this->route('/content/collection/items/posts') ?>">
                                    <?= t('Close') ?>
                                </a>
                                <button type="submit" class="kiss-button kiss-button-primary">
                                    <?= $isPl ? 'Zapisz ustawienia typu wpisu' : 'Save Post Type settings' ?>
                                </button>
                            </div>
                        </div>
                    </kiss-container>
                </app-actionbar>

            </form>

        </template>

        <script type="module">
            export default {
                data() {
                    return {
                        saving: false,
                        settings: <?= json_encode($settings, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>
                    };
                },

                computed: {
                    cleanSlug() {
                        const raw = String(this.settings.slug || 'blog').toLowerCase().replace(/[^a-z0-9-]+/g, '-').replace(/^-+|-+$/g, '');
                        return raw || 'blog';
                    }
                },

                methods: {
                    slugify(val) {
                        return String(val || '')
                            .toLowerCase()
                            .normalize('NFD')
                            .replace(/[\u0300-\u036f]/g, '')
                            .replace(/ł/g, 'l')
                            .replace(/[^a-z0-9]+/g, '-')
                            .replace(/^-+|-+$/g, '') || 'blog';
                    },

                    slugFromTypeName() {
                        this.settings.slug = this.slugify(this.settings.type_name);
                    },

                    applyPreset(typeName, singularName, slug) {
                        this.settings.type_name = typeName;
                        this.settings.singular_name = singularName;
                        this.settings.slug = slug;
                    },

                    save() {
                        this.saving = true;
                        this.$request('/blog/save', { settings: this.settings }).then((rsp) => {
                            if (rsp && rsp.settings) {
                                this.settings = rsp.settings;
                            }
                            this.saving = false;
                            App.ui.notify('Zapisano ustawienia typu wpisu!');
                            setTimeout(() => window.location.reload(), 450);
                        }).catch((err) => {
                            this.saving = false;
                            App.ui.notify((err && err.error) || 'Nie udało się zapisać ustawień.', 'error');
                        });
                    }
                }
            }
        </script>
    </vue-view>

</kiss-container>
