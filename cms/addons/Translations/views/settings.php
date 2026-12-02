<?php
$isPl = str_starts_with((string) $this->helper('i18n')->locale, 'pl');
?>
<kiss-container class="kiss-margin-small" size="small">

    <ul class="kiss-breadcrumbs">
        <li><a href="<?= $this->route('/system') ?>"><?= t('Settings') ?></a></li>
        <li><span><?= $isPl ? 'Tłumaczenia i języki' : 'Translations & Languages' ?></span></li>
    </ul>

    <vue-view>
        <template>

            <div class="kiss-margin-large-bottom kiss-flex kiss-flex-middle">
                <div class="kiss-flex-1">
                    <div class="kiss-size-4 kiss-text-bold">
                        <?= $isPl ? 'Tłumaczenia treści i konfiguracja API' : 'Content Translations & API Settings' ?>
                    </div>
                    <div class="kiss-size-small kiss-color-muted kiss-margin-xsmall-top">
                        <?= $isPl
                            ? 'Zarządzaj wersjami językowymi podstron i wpisów oraz skonfiguruj własny klucz API DeepL lub OpenAI do automatycznego tłumaczenia.'
                            : 'Manage website languages for pages & posts and configure your own DeepL or OpenAI API key.'
                        ?>
                    </div>
                </div>
                <div class="kiss-button-group">
                    <a class="kiss-button kiss-button-small" href="<?= $this->route('/content/collection/items/posts') ?>">
                        <icon class="kiss-margin-small-end">article</icon>
                        <?= $isPl ? 'Wpisy' : 'Posts' ?>
                    </a>
                    <a class="kiss-button kiss-button-small" href="<?= $this->route('/content/collection/items/pages') ?>">
                        <icon class="kiss-margin-small-end">layers</icon>
                        <?= $isPl ? 'Podstrony' : 'Pages' ?>
                    </a>
                </div>
            </div>

            <form :class="{'kiss-disabled': saving}" @submit.prevent="save">

                <!-- 1. Języki witryny -->
                <kiss-card class="kiss-padding-large kiss-margin" theme="contrast bordered">
                    <div class="kiss-text-caption kiss-size-xsmall kiss-text-bold kiss-margin-small-bottom">
                        <?= $isPl ? '1. Język główny witryny (bez prefiksu w URL)' : '1. Primary site language (root URL /)' ?>
                    </div>

                    <div class="kiss-grid kiss-grid-small kiss-child-width-1-2@m kiss-margin">
                        <div>
                            <label class="kiss-size-small kiss-text-bold kiss-display-block kiss-margin-xsmall-bottom">
                                <?= $isPl ? 'Kod języka głównego (ISO)' : 'Primary language code' ?>
                            </label>
                            <input
                                type="text"
                                class="kiss-input kiss-width-1-1 kiss-text-monospace"
                                v-model="settings.default_locale"
                                maxlength="10"
                                pattern="[a-zA-Z0-9\-]+"
                                placeholder="pl"
                                required
                            />
                        </div>
                        <div>
                            <label class="kiss-size-small kiss-text-bold kiss-display-block kiss-margin-xsmall-bottom">
                                <?= $isPl ? 'Nazwa języka głównego' : 'Primary language name' ?>
                            </label>
                            <input
                                type="text"
                                class="kiss-input kiss-width-1-1"
                                v-model="settings.default_name"
                                maxlength="40"
                                placeholder="Polski"
                                required
                            />
                        </div>
                    </div>

                    <hr class="kiss-margin">

                    <div class="kiss-flex kiss-flex-middle kiss-margin-small-bottom">
                        <div class="kiss-text-caption kiss-size-xsmall kiss-text-bold kiss-flex-1">
                            <?= $isPl ? '2. Dodatkowe wersje językowe (prefiks URL, np. /en/...)' : '2. Target languages (URL prefix e.g. /en/...)' ?>
                        </div>
                    </div>

                    <div v-if="!settings.languages.length" class="kiss-padding-small kiss-bgcolor-contrast kiss-color-muted kiss-size-small kiss-margin-small">
                        <?= $isPl ? 'Brak dodatkowych języków. Dodaj je poniżej lub użyj szybkiego presetu.' : 'No target languages added yet.' ?>
                    </div>

                    <div class="kiss-margin-small" v-for="(lang, idx) in settings.languages" :key="idx">
                        <kiss-card class="kiss-padding-small kiss-flex kiss-flex-middle" theme="bordered" gap="small">
                            <input type="checkbox" class="kiss-checkbox" v-model="lang.enabled" :title="lang.enabled ? 'Aktywny' : 'Wyłączony'">
                            <input
                                type="text"
                                class="kiss-input kiss-input-small kiss-text-monospace"
                                style="width:80px;"
                                v-model="lang.code"
                                maxlength="10"
                                placeholder="en"
                            />
                            <input
                                type="text"
                                class="kiss-input kiss-input-small kiss-flex-1"
                                v-model="lang.name"
                                maxlength="40"
                                placeholder="English"
                            />
                            <span class="kiss-size-xsmall kiss-color-muted kiss-text-monospace">/{{ cleanCode(lang.code) || '?' }}/</span>
                            <button type="button" class="kiss-button kiss-button-small kiss-color-danger" @click="removeLang(idx)" title="<?= t('Remove') ?>">
                                <icon>delete</icon>
                            </button>
                        </kiss-card>
                    </div>

                    <div class="kiss-flex kiss-flex-wrap kiss-flex-middle kiss-margin-top" gap="small">
                        <input
                            type="text"
                            class="kiss-input kiss-input-small kiss-text-monospace"
                            style="width:90px;"
                            v-model="newLangCode"
                            placeholder="kod (np. de)"
                            maxlength="10"
                        />
                        <input
                            type="text"
                            class="kiss-input kiss-input-small"
                            style="width:180px;"
                            v-model="newLangName"
                            placeholder="Nazwa (np. Deutsch)"
                            maxlength="40"
                        />
                        <button type="button" class="kiss-button kiss-button-small kiss-button-primary" @click="addCustomLang">
                            <icon class="kiss-margin-xsmall-end">add</icon>
                            <?= $isPl ? 'Dodaj język' : 'Add language' ?>
                        </button>
                    </div>

                    <div class="kiss-size-xsmall kiss-color-muted kiss-margin-small-top">
                        <?= $isPl ? 'Szybkie dodawanie:' : 'Quick add:' ?>
                        <a href @click.prevent="addPreset('en', 'English')">English (en)</a> ·
                        <a href @click.prevent="addPreset('de', 'Deutsch')">Deutsch (de)</a> ·
                        <a href @click.prevent="addPreset('fr', 'Français')">Français (fr)</a> ·
                        <a href @click.prevent="addPreset('es', 'Español')">Español (es)</a> ·
                        <a href @click.prevent="addPreset('uk', 'Українська')">Українська (uk)</a> ·
                        <a href @click.prevent="addPreset('cs', 'Čeština')">Čeština (cs)</a> ·
                        <a href @click.prevent="addPreset('it', 'Italiano')">Italiano (it)</a>
                    </div>
                </kiss-card>

                <!-- 2. Dostawca automatycznego tłumaczenia (własny klucz API) -->
                <kiss-card class="kiss-padding-large kiss-margin" theme="contrast bordered">
                    <div class="kiss-text-caption kiss-size-xsmall kiss-text-bold kiss-margin-small-bottom">
                        <?= $isPl ? '3. Dostawca automatycznego tłumaczenia (własny klucz API)' : '3. Auto-translation provider (BYO API Key)' ?>
                    </div>

                    <div class="kiss-button-group kiss-margin">
                        <button
                            type="button"
                            class="kiss-button"
                            :class="{'kiss-button-primary': settings.provider === 'openai'}"
                            @click="settings.provider = 'openai'"
                        >
                            OpenAI (GPT)
                        </button>
                        <button
                            type="button"
                            class="kiss-button"
                            :class="{'kiss-button-primary': settings.provider === 'deepl'}"
                            @click="settings.provider = 'deepl'"
                        >
                            DeepL API
                        </button>
                    </div>

                    <!-- OpenAI Config -->
                    <div v-if="settings.provider === 'openai'">
                        <div class="kiss-margin">
                            <div class="kiss-flex kiss-flex-middle kiss-margin-xsmall-bottom">
                                <label class="kiss-text-bold kiss-flex-1">
                                    <?= $isPl ? 'Klucz API OpenAI' : 'OpenAI API Key' ?>
                                </label>
                                <span v-if="settings.has_openai_key" class="kiss-badge kiss-badge-outline kiss-color-success">
                                    <?= $isPl ? 'Zapisano:' : 'Saved:' ?> {{ settings.openai_key_hint }}
                                </span>
                                <a v-if="settings.has_openai_key" href class="kiss-size-xsmall kiss-color-danger kiss-margin-small-start" @click.prevent="clearKey('openai')">
                                    <?= $isPl ? 'Usuń klucz' : 'Clear key' ?>
                                </a>
                            </div>
                            <input
                                type="password"
                                autocomplete="off"
                                class="kiss-input kiss-width-1-1 kiss-text-monospace"
                                v-model="newOpenaiKey"
                                :placeholder="settings.has_openai_key ? 'Wpisz nowy klucz tylko jeśli chcesz nadpisać zapisany' : 'sk-...'"
                            />
                            <div class="kiss-size-xsmall kiss-color-muted kiss-margin-xsmall-top">
                                <?= $isPl
                                    ? 'Klucz jest zapisywany bezpiecznie po stronie serwera PHP w pliku konfiguracyjnym i nigdy nie trafia na publiczny frontend.'
                                    : 'Stored safely server-side in PHP settings and never exposed on the public frontend.'
                                ?>
                            </div>
                        </div>

                        <div class="kiss-grid kiss-grid-small kiss-child-width-1-2@m kiss-margin">
                            <div>
                                <label class="kiss-size-small kiss-text-bold kiss-display-block kiss-margin-xsmall-bottom">
                                    <?= $isPl ? 'Model OpenAI' : 'OpenAI Model' ?>
                                </label>
                                <select class="kiss-input kiss-select kiss-width-1-1" v-model="settings.openai_model">
                                    <option value="gpt-4o-mini">gpt-4o-mini (szybki i ekonomiczny)</option>
                                    <option value="gpt-4o">gpt-4o (najwyższa jakość)</option>
                                    <option value="gpt-4.1-mini">gpt-4.1-mini</option>
                                    <option value="gpt-4.1">gpt-4.1</option>
                                </select>
                            </div>
                            <div>
                                <label class="kiss-size-small kiss-text-bold kiss-display-block kiss-margin-xsmall-bottom">
                                    Base URL (opcjonalnie)
                                </label>
                                <input
                                    type="url"
                                    class="kiss-input kiss-width-1-1 kiss-text-monospace"
                                    v-model="settings.openai_base_url"
                                    placeholder="https://api.openai.com/v1"
                                />
                            </div>
                        </div>
                    </div>

                    <!-- DeepL Config -->
                    <div v-if="settings.provider === 'deepl'">
                        <div class="kiss-margin">
                            <div class="kiss-flex kiss-flex-middle kiss-margin-xsmall-bottom">
                                <label class="kiss-text-bold kiss-flex-1">
                                    <?= $isPl ? 'Klucz API DeepL' : 'DeepL API Auth Key' ?>
                                </label>
                                <span v-if="settings.has_deepl_key" class="kiss-badge kiss-badge-outline kiss-color-success">
                                    <?= $isPl ? 'Zapisano:' : 'Saved:' ?> {{ settings.deepl_key_hint }}
                                </span>
                                <a v-if="settings.has_deepl_key" href class="kiss-size-xsmall kiss-color-danger kiss-margin-small-start" @click.prevent="clearKey('deepl')">
                                    <?= $isPl ? 'Usuń klucz' : 'Clear key' ?>
                                </a>
                            </div>
                            <input
                                type="password"
                                autocomplete="off"
                                class="kiss-input kiss-width-1-1 kiss-text-monospace"
                                v-model="newDeeplKey"
                                :placeholder="settings.has_deepl_key ? 'Wpisz nowy klucz tylko jeśli chcesz nadpisać zapisany' : 'xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx:fx'"
                            />
                        </div>

                        <div class="kiss-margin">
                            <label class="kiss-size-small kiss-text-bold kiss-display-block kiss-margin-xsmall-bottom">
                                <?= $isPl ? 'Plan / endpoint DeepL' : 'DeepL API Plan' ?>
                            </label>
                            <select class="kiss-input kiss-select kiss-width-1-2@m" v-model="settings.deepl_plan">
                                <option value="auto"><?= $isPl ? 'Automatyczny (klucze :fx -> API Free)' : 'Auto-detect (:fx -> Free API)' ?></option>
                                <option value="free">DeepL API Free (api-free.deepl.com)</option>
                                <option value="pro">DeepL API Pro (api.deepl.com)</option>
                            </select>
                        </div>
                    </div>

                    <div class="kiss-margin-top">
                        <label class="kiss-flex kiss-flex-middle" gap="small">
                            <input type="checkbox" class="kiss-checkbox" v-model="settings.auto_translate_slug">
                            <span><?= $isPl ? 'Automatycznie generuj przetłumaczony slug URL na podstawie przetłumaczonego tytułu (poza stroną główną home)' : 'Auto-generate localized URL slug from translated title' ?></span>
                        </label>
                    </div>

                    <hr class="kiss-margin">

                    <div class="kiss-flex kiss-flex-middle kiss-flex-wrap" gap="small">
                        <button type="button" class="kiss-button" :class="{'kiss-disabled': testing}" @click="testConnection">
                            <icon class="kiss-margin-small-end">bolt</icon>
                            {{ testing ? '<?= $isPl ? 'Testowanie...' : 'Testing...' ?>' : '<?= $isPl ? 'Testuj połączenie API' : 'Test API connection' ?>' }}
                        </button>
                        <div v-if="testResult" class="kiss-size-small" :class="testResult.ok ? 'kiss-color-success' : 'kiss-color-danger'">
                            {{ testResult.message }}
                        </div>
                    </div>

                </kiss-card>

                <app-actionbar>
                    <kiss-container size="small">
                        <div class="kiss-flex kiss-flex-middle kiss-flex-end">
                            <div class="kiss-button-group">
                                <a class="kiss-button" href="<?= $this->route('/system') ?>">
                                    <?= t('Close') ?>
                                </a>
                                <button type="submit" class="kiss-button kiss-button-primary">
                                    <?= $isPl ? 'Zapisz ustawienia tłumaczeń' : 'Save translation settings' ?>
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
                        testing: false,
                        testResult: null,
                        newLangCode: '',
                        newLangName: '',
                        newOpenaiKey: '',
                        newDeeplKey: '',
                        settings: <?= json_encode($settings, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>
                    };
                },

                methods: {
                    cleanCode(raw) {
                        return String(raw || '').toLowerCase().replace(/[^a-z0-9-]/g, '').slice(0, 12);
                    },

                    addPreset(code, name) {
                        const clean = this.cleanCode(code);
                        if (!clean || clean === this.cleanCode(this.settings.default_locale)) {
                            return;
                        }
                        const existing = this.settings.languages.find(l => this.cleanCode(l.code) === clean);
                        if (existing) {
                            existing.enabled = true;
                            return;
                        }
                        this.settings.languages.push({ code: clean, name, enabled: true });
                    },

                    addCustomLang() {
                        const clean = this.cleanCode(this.newLangCode);
                        if (!clean) {
                            App.ui.notify('Podaj poprawny kod języka, np. de lub fr', 'warning');
                            return;
                        }
                        if (clean === this.cleanCode(this.settings.default_locale)) {
                            App.ui.notify('Ten kod jest już ustawiony jako język główny', 'warning');
                            return;
                        }
                        const existing = this.settings.languages.find(l => this.cleanCode(l.code) === clean);
                        if (existing) {
                            existing.enabled = true;
                            if (this.newLangName.trim()) {
                                existing.name = this.newLangName.trim();
                            }
                        } else {
                            this.settings.languages.push({
                                code: clean,
                                name: this.newLangName.trim() || clean.toUpperCase(),
                                enabled: true
                            });
                        }
                        this.newLangCode = '';
                        this.newLangName = '';
                    },

                    removeLang(idx) {
                        this.settings.languages.splice(idx, 1);
                    },

                    clearKey(provider) {
                        this.saving = true;
                        const payload = Object.assign({}, this.settings);
                        if (provider === 'openai') {
                            payload.clear_openai_key = true;
                            this.newOpenaiKey = '';
                        } else {
                            payload.clear_deepl_key = true;
                            this.newDeeplKey = '';
                        }
                        this.$request('/translations/save', { settings: payload }).then(rsp => {
                            if (rsp && rsp.settings) {
                                this.settings = rsp.settings;
                            }
                            this.saving = false;
                            App.ui.notify('Klucz API został usunięty');
                        }).catch(err => {
                            this.saving = false;
                            App.ui.notify((err && err.error) || 'Błąd usuwania klucza', 'error');
                        });
                    },

                    testConnection() {
                        this.testing = true;
                        this.testResult = null;
                        const payload = {
                            provider: this.settings.provider,
                            openai_model: this.settings.openai_model,
                            openai_base_url: this.settings.openai_base_url,
                            deepl_plan: this.settings.deepl_plan
                        };
                        if (this.newOpenaiKey.trim()) {
                            payload.openai_api_key = this.newOpenaiKey.trim();
                        }
                        if (this.newDeeplKey.trim()) {
                            payload.deepl_api_key = this.newDeeplKey.trim();
                        }

                        this.$request('/translations/testApi', { settings: payload }).then(rsp => {
                            this.testing = false;
                            this.testResult = {
                                ok: true,
                                message: `Połączenie (${rsp.provider.toUpperCase()}) OK -> "${rsp.sample}" [${rsp.target}]`
                            };
                        }).catch(err => {
                            this.testing = false;
                            this.testResult = {
                                ok: false,
                                message: (err && err.error) || 'Test połączenia nie powiódł się'
                            };
                        });
                    },

                    save() {
                        this.saving = true;
                        const payload = Object.assign({}, this.settings);
                        if (this.newOpenaiKey.trim()) {
                            payload.openai_api_key = this.newOpenaiKey.trim();
                        }
                        if (this.newDeeplKey.trim()) {
                            payload.deepl_api_key = this.newDeeplKey.trim();
                        }

                        this.$request('/translations/save', { settings: payload }).then(rsp => {
                            if (rsp && rsp.settings) {
                                this.settings = rsp.settings;
                            }
                            this.newOpenaiKey = '';
                            this.newDeeplKey = '';
                            this.saving = false;
                            App.ui.notify('Zapisano ustawienia tłumaczeń!');
                        }).catch(err => {
                            this.saving = false;
                            App.ui.notify((err && err.error) || 'Nie udało się zapisać ustawień!', 'error');
                        });
                    }
                }
            };
        </script>
    </vue-view>

</kiss-container>
