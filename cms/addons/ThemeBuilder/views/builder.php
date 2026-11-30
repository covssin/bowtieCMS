<?php
$isPl = str_starts_with((string) $this->helper('i18n')->locale, 'pl');
?>
<style>
.tb-builder-wrap {
    --nb-border: rgba(148, 163, 184, 0.28);
    --nb-surface: var(--kiss-bgcolor-contrast, #ffffff);
    --nb-muted: rgba(148, 163, 184, 0.12);
    --nb-primary: <?= htmlspecialchars($sitePreview['primary_color'] ?: '#467099', ENT_QUOTES, 'UTF-8') ?>;
}
.tb-topbar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 10px;
    justify-content: space-between;
    margin-bottom: 14px;
}
.tb-workspace {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 340px;
    gap: 16px;
    align-items: start;
}
@media (max-width: 1120px) {
    .tb-workspace {
        grid-template-columns: 1fr;
    }
}
.tb-preview-shell {
    border: 1px solid var(--nb-border);
    border-radius: 12px;
    overflow: hidden;
    background: #f1f5f9;
    margin-bottom: 16px;
}
[data-theme="dark"] .tb-preview-shell {
    background: #0b1120;
}
.tb-preview-chrome {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 8px 14px;
    border-bottom: 1px solid var(--nb-border);
    background: var(--nb-surface);
    font-size: 12px;
}
.tb-preview-stage {
    padding: 18px;
    display: flex;
    justify-content: center;
}
.tb-preview-frame {
    width: 100%;
    background: #ffffff;
    color: #0f172a;
    border-radius: 8px;
    overflow: hidden;
    box-shadow: 0 10px 30px rgba(15, 23, 42, 0.12);
    border: 1px solid rgba(15, 23, 42, 0.08);
    transition: max-width .2s ease;
}
.tb-preview-frame.is-mobile {
    max-width: 390px;
}
.tb-pv-row {
    position: relative;
    cursor: pointer;
    transition: outline .12s ease;
}
.tb-pv-row:hover {
    outline: 2px dashed rgba(70, 112, 153, 0.65);
    outline-offset: -2px;
}
.tb-pv-row.is-selected {
    outline: 2px solid var(--nb-primary);
    outline-offset: -2px;
}
.tb-pv-inner {
    margin: 0 auto;
    padding-left: 20px;
    padding-right: 20px;
    display: grid;
    grid-template-columns: minmax(0, 1fr) auto minmax(0, 1fr);
    align-items: center;
    gap: 16px;
}
.tb-pv-inner.is-footer-row {
    grid-template-columns: repeat(3, minmax(0, 1fr));
    align-items: start;
    gap: 24px;
}
.tb-preview-frame.is-mobile .tb-pv-inner,
.tb-preview-frame.is-mobile .tb-pv-inner.is-footer-row {
    grid-template-columns: 1fr;
    gap: 10px;
}
.tb-pv-slot {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 12px;
    min-width: 0;
}
.tb-pv-slot.is-center {
    justify-content: center;
}
.tb-pv-slot.is-right {
    justify-content: flex-end;
}
.tb-pv-inner.is-footer-row .tb-pv-slot {
    flex-direction: column;
    align-items: flex-start;
    justify-content: flex-start;
}
.tb-pv-inner.is-footer-row .tb-pv-slot.is-center {
    align-items: flex-start;
}
.tb-pv-inner.is-footer-row .tb-pv-slot.is-right {
    align-items: flex-start;
}
.tb-preview-frame.is-mobile .tb-pv-slot.is-right,
.tb-preview-frame.is-mobile .tb-pv-slot.is-center {
    justify-content: flex-start;
}
.tb-pv-widget {
    border-radius: 6px;
    padding: 3px 5px;
    margin: -3px -5px;
    cursor: pointer;
    transition: background .12s ease, outline .12s ease;
}
.tb-pv-widget:hover {
    outline: 1px dashed currentColor;
}
.tb-pv-widget.is-selected {
    outline: 2px solid var(--nb-primary);
    background: rgba(70, 112, 153, 0.12);
}
.tb-pv-page-stub {
    padding: 28px 24px;
    text-align: center;
    font-size: 12px;
    color: #64748b;
    background: repeating-linear-gradient(
        -45deg,
        #f8fafc,
        #f8fafc 10px,
        #f1f5f9 10px,
        #f1f5f9 20px
    );
}
.tb-grid-rows {
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.tb-row-box {
    border: 1px solid var(--nb-border);
    border-radius: 10px;
    background: var(--nb-surface);
    overflow: visible;
}
.tb-row-box.is-selected {
    border-color: var(--nb-primary);
    box-shadow: 0 0 0 1px var(--nb-primary);
}
.tb-row-box.is-disabled {
    opacity: 0.6;
}
.tb-row-grid {
    display: grid;
    grid-template-columns: 165px repeat(3, minmax(0, 1fr));
}
@media (max-width: 820px) {
    .tb-row-grid {
        grid-template-columns: 1fr;
    }
}
.tb-row-meta {
    padding: 10px 12px;
    border-right: 1px solid var(--nb-border);
    background: var(--nb-muted);
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    gap: 6px;
    border-radius: 9px 0 0 9px;
}
.tb-slot-cell {
    padding: 10px;
    min-height: 76px;
    border-right: 1px dashed var(--nb-border);
    display: flex;
    flex-direction: column;
    gap: 6px;
    position: relative;
    transition: background .12s ease;
}
.tb-slot-cell:last-child {
    border-right: 0;
}
.tb-slot-cell.is-drag-over {
    background: rgba(70, 112, 153, 0.14);
}
.tb-slot-label {
    font-size: 10px;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    opacity: 0.55;
    display: flex;
    align-items: center;
    justify-content: space-between;
}
.tb-chip {
    display: flex;
    align-items: center;
    gap: 6px;
    padding: 5px 8px;
    border-radius: 7px;
    border: 1px solid var(--nb-border);
    background: var(--kiss-bgcolor-base, #f8fafc);
    font-size: 12px;
    font-weight: 600;
    cursor: grab;
    user-select: none;
}
[data-theme="dark"] .tb-chip {
    background: rgba(255, 255, 255, 0.05);
}
.tb-chip.is-selected {
    border-color: var(--nb-primary);
    background: rgba(70, 112, 153, 0.15);
    color: var(--nb-primary);
}
.tb-chip-actions {
    margin-left: auto;
    display: flex;
    align-items: center;
    gap: 2px;
}
.tb-chip-btn {
    border: 0;
    background: transparent;
    color: inherit;
    opacity: 0.65;
    cursor: pointer;
    padding: 0 3px;
    font-size: 13px;
    line-height: 1;
}
.tb-chip-btn:hover {
    opacity: 1;
}
.tb-add-btn {
    align-self: flex-start;
    border: 1px dashed var(--nb-border);
    background: transparent;
    color: inherit;
    border-radius: 6px;
    padding: 3px 8px;
    font-size: 11px;
    cursor: pointer;
    opacity: 0.78;
}
.tb-add-btn:hover {
    opacity: 1;
    border-color: var(--nb-primary);
    color: var(--nb-primary);
}
.tb-picker-menu {
    position: absolute;
    left: 8px;
    top: calc(100% - 4px);
    z-index: 40;
    min-width: 210px;
    padding: 6px;
    border-radius: 8px;
    border: 1px solid var(--nb-border);
    background: var(--nb-surface);
    box-shadow: 0 12px 28px rgba(15, 23, 42, 0.22);
    display: flex;
    flex-direction: column;
    gap: 3px;
}
.tb-picker-opt {
    display: flex;
    align-items: center;
    gap: 8px;
    width: 100%;
    text-align: left;
    border: 0;
    background: transparent;
    color: inherit;
    padding: 6px 8px;
    border-radius: 6px;
    font-size: 12px;
    cursor: pointer;
}
.tb-picker-opt:hover {
    background: rgba(70, 112, 153, 0.14);
}
.tb-inspector {
    border: 1px solid var(--nb-border);
    border-radius: 12px;
    background: var(--nb-surface);
    padding: 16px;
    position: sticky;
    top: 76px;
}
.tb-swatch-row {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    align-items: center;
}
.tb-swatch {
    width: 26px;
    height: 26px;
    border-radius: 6px;
    border: 2px solid rgba(128, 128, 128, 0.35);
    cursor: pointer;
    padding: 0;
}
.tb-swatch.is-active {
    border-color: var(--nb-primary);
    box-shadow: 0 0 0 2px rgba(70, 112, 153, 0.35);
}
.tb-wysiwyg-toolbar {
    display: flex;
    flex-wrap: wrap;
    gap: 4px;
    margin-bottom: 6px;
}
.tb-design-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
}
@media (max-width: 960px) {
    .tb-design-grid {
        grid-template-columns: 1fr;
    }
}
.tb-color-field {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 8px 10px;
    border: 1px solid var(--nb-border);
    border-radius: 8px;
}
.tb-color-field input[type="color"] {
    width: 34px;
    height: 30px;
    padding: 0;
    border: 0;
    background: transparent;
    cursor: pointer;
}
.tb-typo-row {
    display: grid;
    grid-template-columns: 110px minmax(0, 1.5fr) 85px 90px 100px;
    gap: 10px;
    align-items: center;
    padding: 10px 12px;
    border: 1px solid var(--nb-border);
    border-radius: 8px;
    margin-bottom: 8px;
}
@media (max-width: 820px) {
    .tb-typo-row {
        grid-template-columns: 1fr 1fr;
    }
}
</style>

<kiss-container class="kiss-margin-small tb-builder-wrap">

    <ul class="kiss-breadcrumbs">
        <li><a href="<?= $this->route('/system') ?>"><?= t('Settings') ?></a></li>
        <li><span><?= $isPl ? 'Nagłówek, stopka i wygląd' : 'Header, Footer & Design' ?></span></li>
    </ul>

    <vue-view>
        <template>

            <div class="tb-topbar">
                <div>
                    <div class="kiss-size-4 kiss-text-bold">
                        <?= $isPl ? 'Personalizacja nagłówka, stopki i wyglądu (WYSIWYG)' : 'Header, Footer & Appearance WYSIWYG Builder' ?>
                    </div>
                    <div class="kiss-size-xsmall kiss-color-muted">
                        <?= $isPl
                            ? 'Przeciągaj komponenty między kolumnami (Lewa / Środek / Prawa) w 3 wierszach oraz konfiguruj logo, favikonę, kolory i typografię.'
                            : 'Drag & drop widgets across Top, Main and Bottom rows and configure logo, favicon, colors and typography.'
                        ?>
                    </div>
                </div>

                <div class="kiss-flex kiss-flex-middle kiss-flex-wrap" gap="small">
                    <div class="kiss-button-group">
                        <button
                            type="button"
                            class="kiss-button kiss-button-small"
                            :class="{'kiss-button-primary': activeZone === 'header'}"
                            @click="switchZone('header')"
                        >
                            <icon class="kiss-margin-xsmall-end">web_asset</icon>
                            <?= $isPl ? 'Nagłówek' : 'Header' ?>
                        </button>
                        <button
                            type="button"
                            class="kiss-button kiss-button-small"
                            :class="{'kiss-button-primary': activeZone === 'footer'}"
                            @click="switchZone('footer')"
                        >
                            <icon class="kiss-margin-xsmall-end">dock_to_bottom</icon>
                            <?= $isPl ? 'Stopka' : 'Footer' ?>
                        </button>
                        <button
                            type="button"
                            class="kiss-button kiss-button-small"
                            :class="{'kiss-button-primary': activeZone === 'identity'}"
                            @click="switchZone('identity')"
                        >
                            <icon class="kiss-margin-xsmall-end">badge</icon>
                            <?= $isPl ? 'Logo i Favicon' : 'Site Identity' ?>
                        </button>
                        <button
                            type="button"
                            class="kiss-button kiss-button-small"
                            :class="{'kiss-button-primary': activeZone === 'colors'}"
                            @click="switchZone('colors')"
                        >
                            <icon class="kiss-margin-xsmall-end">palette</icon>
                            <?= $isPl ? 'Kolory i Tryb ciemny' : 'Colors & Dark' ?>
                        </button>
                        <button
                            type="button"
                            class="kiss-button kiss-button-small"
                            :class="{'kiss-button-primary': activeZone === 'typography'}"
                            @click="switchZone('typography')"
                        >
                            <icon class="kiss-margin-xsmall-end">title</icon>
                            <?= $isPl ? 'Typografia (H1–H5)' : 'Typography' ?>
                        </button>
                    </div>

                    <div class="kiss-button-group" v-if="activeZone === 'header' || activeZone === 'footer'">
                        <button
                            type="button"
                            class="kiss-button kiss-button-small"
                            :class="{'kiss-button-primary': previewDevice === 'desktop'}"
                            @click="previewDevice = 'desktop'"
                            title="Desktop"
                        >
                            <icon>desktop_windows</icon>
                        </button>
                        <button
                            type="button"
                            class="kiss-button kiss-button-small"
                            :class="{'kiss-button-primary': previewDevice === 'mobile'}"
                            @click="previewDevice = 'mobile'"
                            title="Mobile"
                        >
                            <icon>smartphone</icon>
                        </button>
                    </div>

                    <div class="kiss-overlay-input" v-if="activeZone === 'header' || activeZone === 'footer'">
                        <button type="button" class="kiss-button kiss-button-small">
                            <icon class="kiss-margin-xsmall-end">auto_awesome</icon>
                            <?= $isPl ? 'Szablony' : 'Presets' ?>
                            <icon class="kiss-margin-xsmall-start">expand_more</icon>
                        </button>
                        <select @change="onPresetSelect($event)">
                            <option value=""><?= $isPl ? 'Wybierz gotowy układ...' : 'Choose preset...' ?></option>
                            <option value="classic"><?= $isPl ? 'Klasyczny (domyślny)' : 'Classic (default)' ?></option>
                            <option value="topbar_cta"><?= $isPl ? 'Ciemny Top Bar + Przycisk CTA' : 'Dark Top Bar + CTA' ?></option>
                            <option value="centered"><?= $isPl ? 'Wyśrodkowane Logo + Ciemna Stopka' : 'Centered Logo + Dark Footer' ?></option>
                        </select>
                    </div>

                    <button type="button" class="kiss-button kiss-button-small" @click="resetLayout()" :disabled="saving">
                        <?= $isPl ? 'Resetuj' : 'Reset' ?>
                    </button>
                    <button type="button" class="kiss-button kiss-button-small kiss-button-primary" @click="saveLayout()" :disabled="saving">
                        <icon class="kiss-margin-xsmall-end">save</icon>
                        {{ saving ? tr('Zapisywanie...', 'Saving...') : tr('Zapisz zmiany', 'Save changes') }}
                    </button>
                </div>
            </div>

            <template v-if="activeZone === 'header' || activeZone === 'footer'">
            <!-- GÓRNY ŻYWY PODGLĄD WYSIWYG -->
            <div class="tb-preview-shell">
                <div class="tb-preview-chrome">
                    <div class="kiss-flex kiss-flex-middle" gap="small">
                        <icon>visibility</icon>
                        <strong>{{ tr('Podgląd na żywo (WYSIWYG)', 'Live WYSIWYG Preview') }}</strong>
                        <span class="kiss-color-muted">— {{ activeZone === 'header' ? tr('Nagłówek witryny', 'Site Header') : tr('Stopka witryny', 'Site Footer') }}</span>
                    </div>
                    <span class="kiss-color-muted">
                        {{ previewDevice === 'desktop' ? 'Desktop (100%)' : 'Mobile (390px)' }}
                    </span>
                </div>

                <div class="tb-preview-stage" @click="pickerTarget = null">
                    <div class="tb-preview-frame" :class="{'is-mobile': previewDevice === 'mobile'}">

                        <div v-if="activeZone === 'footer'" class="tb-pv-page-stub">
                            {{ tr('↑ Treść główna strony (sekcje blokowe)', '↑ Page main content') }}
                        </div>

                        <template v-for="rowKey in ['top', 'main', 'bottom']" :key="'pv-' + activeZone + '-' + rowKey">
                            <div
                                v-if="hasRowContent(activeZone, rowKey) && layout[activeZone].rows[rowKey].enabled"
                                class="tb-pv-row"
                                :class="{'is-selected': selectedType === 'row' && selectedRow === rowKey}"
                                :style="getPreviewRowStyle(layout[activeZone].rows[rowKey], activeZone, rowKey)"
                                @click.stop="selectRow(rowKey)"
                            >
                                <div
                                    class="tb-pv-inner"
                                    :class="{'is-footer-row': activeZone === 'footer' && rowKey !== 'bottom'}"
                                    :style="getPreviewInnerStyle(layout[activeZone].rows[rowKey])"
                                >
                                    <div
                                        v-for="slotKey in ['left', 'center', 'right']"
                                        :key="'pvs-' + slotKey"
                                        class="tb-pv-slot"
                                        :class="'is-' + slotKey"
                                    >
                                        <div
                                            v-for="widget in layout[activeZone].rows[rowKey].slots[slotKey]"
                                            :key="'pvw-' + widget.id"
                                            class="tb-pv-widget"
                                            :class="{'is-selected': selectedType === 'widget' && selectedWidget && selectedWidget.id === widget.id}"
                                            @click.stop="selectWidget(rowKey, slotKey, widget)"
                                        >
                                            <!-- HEADER LOGO / FOOTER BRAND -->
                                            <template v-if="widget.type === 'logo'">
                                                <div style="display:flex;align-items:center;gap:10px;">
                                                    <span
                                                        v-if="widget.settings.showLogo && effectiveLogoUrl"
                                                        style="display:inline-flex;align-items:center;"
                                                    >
                                                        <img :src="effectiveLogoUrl" :style="{height: (widget.settings.logoHeight || 36) + 'px', width: 'auto'}" alt="Logo" />
                                                    </span>
                                                    <span
                                                        v-else-if="widget.settings.showLogo"
                                                        :style="{
                                                            width: Math.min(44, widget.settings.logoHeight || 36) + 'px',
                                                            height: Math.min(44, widget.settings.logoHeight || 36) + 'px',
                                                            borderRadius: '8px',
                                                            background: effectivePrimaryColor,
                                                            color: '#fff',
                                                            display: 'inline-flex',
                                                            alignItems: 'center',
                                                            justifyContent: 'center',
                                                            fontWeight: 700,
                                                            fontSize: '13px'
                                                        }"
                                                    >{{ (sitePreview.company_name || 'BO').slice(0, 2).toUpperCase() }}</span>
                                                    <span v-if="widget.settings.showTitle" style="font-size:16px;font-weight:700;">{{ sitePreview.company_name }}</span>
                                                </div>
                                            </template>

                                            <!-- THEME TOGGLE PREVIEW -->
                                            <template v-else-if="widget.type === 'theme_toggle'">
                                                <span style="display:inline-flex;align-items:center;gap:5px;padding:4px 9px;border:1px solid currentColor;border-radius:999px;font-size:11px;font-weight:600;opacity:.9;">
                                                    <span>◐</span>
                                                    <span v-if="widget.settings.showLabel">{{ tr('Motyw', 'Theme') }}</span>
                                                </span>
                                            </template>

                                            <!-- LANG SWITCHER PREVIEW -->
                                            <template v-else-if="widget.type === 'lang_switcher'">
                                                <span style="display:inline-flex;align-items:center;gap:4px;padding:3px 8px;border:1px solid currentColor;border-radius:999px;font-size:11px;font-weight:700;opacity:.9;">
                                                    <span>PL</span>
                                                    <span style="opacity:.45;">|</span>
                                                    <span style="opacity:.7;">EN</span>
                                                </span>
                                            </template>

                                            <!-- HEADER NAV -->
                                            <template v-else-if="widget.type === 'nav'">
                                                <div v-if="previewDevice === 'mobile'" style="display:inline-flex;align-items:center;gap:6px;padding:4px 8px;border:1px solid currentColor;border-radius:6px;font-size:12px;">
                                                    <span>☰</span>
                                                    <span>Menu</span>
                                                </div>
                                                <div
                                                    v-else
                                                    :style="{
                                                        display: 'flex',
                                                        flexWrap: 'wrap',
                                                        alignItems: 'center',
                                                        gap: widget.settings.gap === 'sm' ? '12px' : (widget.settings.gap === 'lg' ? '26px' : '18px'),
                                                        fontSize: '13px',
                                                        fontWeight: 500
                                                    }"
                                                >
                                                    <span
                                                        v-for="(lnk, lIdx) in (sitePreview.nav_links || []).slice(0, 6)"
                                                        :key="lIdx"
                                                        :style="getNavPreviewItemStyle(widget.settings.style, lIdx === 0)"
                                                    >{{ lnk.title }}</span>
                                                </div>
                                            </template>

                                            <!-- BUTTON CTA -->
                                            <template v-else-if="widget.type === 'button'">
                                                <div v-if="widget.settings.heading && activeZone === 'footer'" style="font-weight:700;font-size:13px;margin-bottom:6px;">{{ widget.settings.heading }}</div>
                                                <span :style="getButtonPreviewStyle(widget.settings.variant)">
                                                    {{ widget.settings.text || 'Skontaktuj się' }}
                                                </span>
                                            </template>

                                            <!-- CONTACT -->
                                            <template v-else-if="widget.type === 'contact'">
                                                <div v-if="widget.settings.heading" style="font-weight:700;font-size:13px;margin-bottom:5px;">{{ widget.settings.heading }}</div>
                                                <div style="display:flex;flex-wrap:wrap;gap:12px;font-size:12px;opacity:.92;" :style="{flexDirection: activeZone === 'footer' ? 'column' : 'row', gap: activeZone === 'footer' ? '4px' : '12px'}">
                                                    <span v-if="widget.settings.showEmail">✉ {{ sitePreview.contact.email || 'kontakt@example.com' }}</span>
                                                    <span v-if="widget.settings.showPhone">☎ {{ sitePreview.contact.phone || '+48 500 000 000' }}</span>
                                                    <span v-if="widget.settings.showAddress">⌖ {{ sitePreview.contact.address || 'Polska' }}</span>
                                                </div>
                                            </template>

                                            <!-- HTML / WYSIWYG -->
                                            <template v-else-if="widget.type === 'html'">
                                                <div v-if="widget.settings.heading" style="font-weight:700;font-size:13px;margin-bottom:5px;">{{ widget.settings.heading }}</div>
                                                <div style="font-size:12px;line-height:1.45;" v-html="widget.settings.content || '<span style=&quot;opacity:.6&quot;>Wpisz własny tekst lub HTML...</span>'"></div>
                                            </template>

                                            <!-- SOCIAL -->
                                            <template v-else-if="widget.type === 'social'">
                                                <div v-if="widget.settings.heading" style="font-weight:700;font-size:13px;margin-bottom:5px;">{{ widget.settings.heading }}</div>
                                                <div style="display:flex;gap:8px;flex-wrap:wrap;font-size:11px;font-weight:600;">
                                                    <span
                                                        v-for="(s, sIdx) in (widget.settings.links || [])"
                                                        :key="sIdx"
                                                        style="padding:2px 8px;border-radius:999px;border:1px solid currentColor;opacity:.9;"
                                                    >{{ s.label || s.network }}</span>
                                                    <span v-if="!(widget.settings.links || []).length" style="opacity:.6;">Brak linków</span>
                                                </div>
                                            </template>

                                            <!-- FOOTER BRAND -->
                                            <template v-else-if="widget.type === 'brand'">
                                                <div style="display:flex;flex-direction:column;gap:5px;font-size:13px;">
                                                    <strong v-if="widget.settings.showName" style="font-size:15px;">{{ sitePreview.company_name }}</strong>
                                                    <span v-if="widget.settings.description" style="font-size:12px;opacity:.85;line-height:1.45;max-width:280px;">{{ widget.settings.description }}</span>
                                                    <span v-if="widget.settings.showAddress && sitePreview.contact.address" style="font-size:12px;opacity:.8;">{{ sitePreview.contact.address }}</span>
                                                </div>
                                            </template>

                                            <!-- FOOTER MENU -->
                                            <template v-else-if="widget.type === 'menu'">
                                                <div v-if="widget.settings.heading" style="font-weight:700;font-size:13px;margin-bottom:5px;">{{ widget.settings.heading }}</div>
                                                <div style="display:flex;flex-direction:column;gap:4px;font-size:12px;opacity:.9;">
                                                    <span v-for="(lnk, mIdx) in getFooterMenuLinksPreview(widget).slice(0, 6)" :key="mIdx">{{ lnk.label }}</span>
                                                </div>
                                            </template>

                                            <!-- FOOTER COPYRIGHT -->
                                            <template v-else-if="widget.type === 'copyright'">
                                                <span style="font-size:12px;opacity:.85;">{{ formatCopyrightPreview(widget.settings.text) }}</span>
                                            </template>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </template>

                        <div v-if="activeZone === 'header'" class="tb-pv-page-stub">
                            {{ tr('↓ Treść główna strony (sekcje blokowe)', '↓ Page main content') }}
                        </div>
                    </div>
                </div>
            </div>

            <!-- DOLNA SEKCJA: SIATKA 3x3 + INSPEKTOR PRAWY -->
            <div class="tb-workspace" @click="pickerTarget = null">

                <div>
                    <div class="tb-grid-rows">
                        <div
                            v-for="rowKey in ['top', 'main', 'bottom']"
                            :key="'row-' + activeZone + '-' + rowKey"
                            class="tb-row-box"
                            :class="{
                                'is-selected': selectedType === 'row' && selectedRow === rowKey,
                                'is-disabled': !layout[activeZone].rows[rowKey].enabled
                            }"
                        >
                            <div class="tb-row-grid">
                                <div class="tb-row-meta">
                                    <div>
                                        <div class="kiss-text-bold kiss-size-small">{{ getRowLabel(rowKey) }}</div>
                                        <div class="kiss-size-xsmall kiss-color-muted">{{ getRowBgLabel(layout[activeZone].rows[rowKey]) }}</div>
                                    </div>
                                    <div class="kiss-flex kiss-flex-middle" gap="xsmall">
                                        <button
                                            type="button"
                                            class="kiss-button kiss-button-small"
                                            style="display:inline-flex;align-items:center;gap:5px;"
                                            :class="{'kiss-button-primary': selectedType === 'row' && selectedRow === rowKey}"
                                            @click.stop="selectRow(rowKey)"
                                            :title="tr('Ustawienia wiersza', 'Row settings')"
                                        >
                                            <icon style="font-size:15px;">settings</icon>
                                            <span>{{ tr('Styl', 'Style') }}</span>
                                        </button>
                                        <label class="kiss-flex kiss-flex-middle" :title="tr('Włącz/wyłącz wiersz', 'Toggle row')">
                                            <input type="checkbox" class="kiss-checkbox" v-model="layout[activeZone].rows[rowKey].enabled">
                                        </label>
                                    </div>
                                </div>

                                <div
                                    v-for="slotKey in ['left', 'center', 'right']"
                                    :key="'slot-' + rowKey + '-' + slotKey"
                                    class="tb-slot-cell"
                                    :class="{'is-drag-over': dragOverKey === (rowKey + ':' + slotKey)}"
                                    @dragover.prevent="dragOverKey = rowKey + ':' + slotKey"
                                    @dragleave="onDragLeave(rowKey, slotKey)"
                                    @drop.prevent="onDropToSlot(rowKey, slotKey)"
                                >
                                    <div class="tb-slot-label">
                                        <span>{{ getSlotLabel(slotKey) }}</span>
                                        <span>{{ layout[activeZone].rows[rowKey].slots[slotKey].length }}</span>
                                    </div>

                                    <div
                                        v-for="(widget, wIdx) in layout[activeZone].rows[rowKey].slots[slotKey]"
                                        :key="widget.id"
                                        class="tb-chip"
                                        :class="{'is-selected': selectedType === 'widget' && selectedWidget && selectedWidget.id === widget.id}"
                                        draggable="true"
                                        @dragstart="onDragStart(rowKey, slotKey, wIdx, widget)"
                                        @dragend="onDragEnd()"
                                        @click.stop="selectWidget(rowKey, slotKey, widget)"
                                    >
                                        <icon style="font-size:15px;opacity:.7;">drag_indicator</icon>
                                        <span class="kiss-text-truncate">{{ getWidgetLabel(widget.type) }}</span>
                                        <span class="tb-chip-actions" @click.stop>
                                            <button
                                                v-if="wIdx > 0"
                                                type="button"
                                                class="tb-chip-btn"
                                                @click="moveWidgetOrder(rowKey, slotKey, wIdx, -1)"
                                                title="↑"
                                            >↑</button>
                                            <button
                                                type="button"
                                                class="tb-chip-btn kiss-color-danger"
                                                @click="removeWidget(rowKey, slotKey, wIdx)"
                                                :title="tr('Usuń komponent', 'Remove widget')"
                                            >×</button>
                                        </span>
                                    </div>

                                    <button
                                        type="button"
                                        class="tb-add-btn"
                                        @click.stop="togglePicker(rowKey, slotKey)"
                                    >
                                        + {{ tr('Dodaj', 'Add') }}
                                    </button>

                                    <div
                                        v-if="pickerTarget && pickerTarget.row === rowKey && pickerTarget.slot === slotKey"
                                        class="tb-picker-menu"
                                        @click.stop
                                    >
                                        <div class="kiss-size-xsmall kiss-text-bold kiss-color-muted kiss-padding-xsmall">
                                            {{ tr('Wybierz komponent', 'Choose widget') }}
                                        </div>
                                        <button
                                            v-for="opt in getAvailableWidgets(activeZone)"
                                            :key="opt.type"
                                            type="button"
                                            class="tb-picker-opt"
                                            @click="addWidget(rowKey, slotKey, opt.type)"
                                        >
                                            <icon style="font-size:16px;">{{ opt.icon }}</icon>
                                            <span>{{ opt.label }}</span>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- PRAWY INSPEKTOR WYSIWYG -->
                <aside class="tb-inspector">

                    <!-- INSPEKTOR WIERSZA -->
                    <template v-if="selectedType === 'row' && currentRowObj">
                        <div class="kiss-flex kiss-flex-middle kiss-margin-small-bottom">
                            <icon class="kiss-margin-xsmall-end">tune</icon>
                            <strong class="kiss-size-small">{{ getRowLabel(selectedRow) }} — {{ tr('Ustawienia', 'Settings') }}</strong>
                        </div>

                        <div v-if="activeZone === 'header'" class="kiss-margin-small">
                            <label class="kiss-flex kiss-flex-middle" gap="small">
                                <input type="checkbox" class="kiss-checkbox" v-model="layout.header.sticky">
                                <span class="kiss-size-small kiss-text-bold">{{ tr('Przyklejony nagłówek (Sticky)', 'Sticky header') }}</span>
                            </label>
                        </div>

                        <div class="kiss-margin-small">
                            <label class="kiss-flex kiss-flex-middle" gap="small">
                                <input type="checkbox" class="kiss-checkbox" v-model="currentRowObj.enabled">
                                <span class="kiss-size-small">{{ tr('Wiersz aktywny', 'Row enabled') }}</span>
                            </label>
                        </div>

                        <div class="kiss-margin-small">
                            <label class="kiss-size-xsmall kiss-text-bold kiss-display-block kiss-margin-xsmall-bottom">
                                {{ tr('Tło wiersza', 'Row background') }}
                            </label>
                            <div class="tb-swatch-row">
                                <button
                                    v-for="sw in rowBgSwatches"
                                    :key="sw.id"
                                    type="button"
                                    class="tb-swatch"
                                    :class="{'is-active': currentRowObj.bg === sw.id}"
                                    :style="{background: sw.color}"
                                    :title="sw.label"
                                    @click="currentRowObj.bg = sw.id"
                                ></button>
                                <input
                                    type="color"
                                    v-model="currentRowObj.bgColor"
                                    @input="currentRowObj.bg = 'custom'"
                                    :title="tr('Własny kolor tła', 'Custom background color')"
                                    style="width:32px;height:28px;border:0;padding:0;cursor:pointer;background:transparent;"
                                />
                            </div>
                        </div>

                        <div class="kiss-margin-small">
                            <label class="kiss-size-xsmall kiss-text-bold kiss-display-block kiss-margin-xsmall-bottom">
                                {{ tr('Kolor tekstu', 'Text color') }}
                            </label>
                            <select class="kiss-select kiss-input kiss-input-small kiss-width-1-1" v-model="currentRowObj.textColor">
                                <option value="auto">{{ tr('Automatyczny (wg kontrastu)', 'Auto contrast') }}</option>
                                <option value="light">{{ tr('Jasny (biały)', 'Light (white)') }}</option>
                                <option value="dark">{{ tr('Ciemny', 'Dark') }}</option>
                            </select>
                        </div>

                        <div class="kiss-flex kiss-margin-small" gap="small">
                            <div class="kiss-flex-1">
                                <label class="kiss-size-xsmall kiss-text-bold kiss-display-block kiss-margin-xsmall-bottom">{{ tr('Wysokość', 'Padding') }}</label>
                                <select class="kiss-select kiss-input kiss-input-small kiss-width-1-1" v-model="currentRowObj.padding">
                                    <option value="sm">{{ tr('Mały', 'Small') }}</option>
                                    <option value="md">{{ tr('Średni', 'Medium') }}</option>
                                    <option value="lg">{{ tr('Duży', 'Large') }}</option>
                                </select>
                            </div>
                            <div class="kiss-flex-1">
                                <label class="kiss-size-xsmall kiss-text-bold kiss-display-block kiss-margin-xsmall-bottom">{{ tr('Szerokość', 'Width') }}</label>
                                <select class="kiss-select kiss-input kiss-input-small kiss-width-1-1" v-model="currentRowObj.width">
                                    <option value="default">{{ tr('Standard (6xl)', 'Default') }}</option>
                                    <option value="wide">{{ tr('Szeroki (7xl)', 'Wide') }}</option>
                                    <option value="full">{{ tr('Pełna (100%)', 'Full') }}</option>
                                </select>
                            </div>
                        </div>

                        <div class="kiss-margin-xsmall">
                            <label class="kiss-flex kiss-flex-middle" gap="small">
                                <input type="checkbox" class="kiss-checkbox" v-model="currentRowObj.bordered">
                                <span class="kiss-size-small">{{ tr('Linia obramowania', 'Row border line') }}</span>
                            </label>
                        </div>
                    </template>

                    <!-- INSPEKTOR KOMPONENTU -->
                    <template v-else-if="selectedType === 'widget' && selectedWidget">
                        <div class="kiss-flex kiss-flex-middle kiss-margin-small-bottom">
                            <strong class="kiss-size-small kiss-flex-1">{{ getWidgetLabel(selectedWidget.type) }}</strong>
                            <button type="button" class="kiss-button kiss-button-small" @click="selectRow(selectedRow)">
                                {{ tr('Wiersz', 'Row') }}
                            </button>
                        </div>

                        <!-- LOGO -->
                        <template v-if="selectedWidget.type === 'logo'">
                            <label class="kiss-flex kiss-flex-middle kiss-margin-xsmall-bottom" gap="small">
                                <input type="checkbox" class="kiss-checkbox" v-model="selectedWidget.settings.showLogo">
                                <span class="kiss-size-small">{{ tr('Pokaż znak logo / inicjały', 'Show logo mark') }}</span>
                            </label>
                            <label class="kiss-flex kiss-flex-middle kiss-margin-small-bottom" gap="small">
                                <input type="checkbox" class="kiss-checkbox" v-model="selectedWidget.settings.showTitle">
                                <span class="kiss-size-small">{{ tr('Pokaż nazwę firmy', 'Show company name') }}</span>
                            </label>
                            <label class="kiss-size-xsmall kiss-text-bold kiss-display-block kiss-margin-xsmall-bottom">
                                {{ tr('Wysokość logo (px)', 'Logo height (px)') }}
                            </label>
                            <input type="number" min="20" max="80" class="kiss-input kiss-input-small kiss-width-1-1" v-model.number="selectedWidget.settings.logoHeight">
                        </template>

                        <!-- NAV -->
                        <template v-else-if="selectedWidget.type === 'nav'">
                            <div class="kiss-margin-small">
                                <label class="kiss-size-xsmall kiss-text-bold kiss-display-block kiss-margin-xsmall-bottom">{{ tr('Styl aktywnego linku', 'Link style') }}</label>
                                <select class="kiss-select kiss-input kiss-input-small kiss-width-1-1" v-model="selectedWidget.settings.style">
                                    <option value="underline">{{ tr('Podkreślenie', 'Underline') }}</option>
                                    <option value="pills">{{ tr('Pigułki (Zaokrąglone tło)', 'Pills') }}</option>
                                    <option value="plain">{{ tr('Prosty', 'Plain') }}</option>
                                </select>
                            </div>
                            <label class="kiss-size-xsmall kiss-text-bold kiss-display-block kiss-margin-xsmall-bottom">{{ tr('Odstępy między linkami', 'Menu spacing') }}</label>
                            <select class="kiss-select kiss-input kiss-input-small kiss-width-1-1" v-model="selectedWidget.settings.gap">
                                <option value="sm">{{ tr('Zwarte', 'Compact') }}</option>
                                <option value="md">{{ tr('Standardowe', 'Normal') }}</option>
                                <option value="lg">{{ tr('Szerokie', 'Wide') }}</option>
                            </select>
                        </template>

                        <!-- BUTTON -->
                        <template v-else-if="selectedWidget.type === 'button'">
                            <div v-if="activeZone === 'footer'" class="kiss-margin-small">
                                <label class="kiss-size-xsmall kiss-text-bold kiss-display-block kiss-margin-xsmall-bottom">{{ tr('Nagłówek kolumny', 'Heading') }}</label>
                                <input type="text" class="kiss-input kiss-input-small kiss-width-1-1" v-model="selectedWidget.settings.heading">
                            </div>
                            <div class="kiss-margin-small">
                                <label class="kiss-size-xsmall kiss-text-bold kiss-display-block kiss-margin-xsmall-bottom">{{ tr('Tekst przycisku', 'Button label') }}</label>
                                <input type="text" class="kiss-input kiss-input-small kiss-width-1-1" v-model="selectedWidget.settings.text">
                            </div>
                            <div class="kiss-margin-small">
                                <label class="kiss-size-xsmall kiss-text-bold kiss-display-block kiss-margin-xsmall-bottom">{{ tr('Adres URL', 'URL') }}</label>
                                <input type="text" class="kiss-input kiss-input-small kiss-width-1-1" v-model="selectedWidget.settings.url" placeholder="/kontakt">
                            </div>
                            <div class="kiss-margin-small">
                                <label class="kiss-size-xsmall kiss-text-bold kiss-display-block kiss-margin-xsmall-bottom">{{ tr('Wariant przycisku', 'Style variant') }}</label>
                                <select class="kiss-select kiss-input kiss-input-small kiss-width-1-1" v-model="selectedWidget.settings.variant">
                                    <option value="primary">{{ tr('Główny kolor', 'Primary') }}</option>
                                    <option value="outline">{{ tr('Obramowanie', 'Outline') }}</option>
                                    <option value="dark">{{ tr('Ciemny', 'Dark') }}</option>
                                    <option value="light">{{ tr('Jasny', 'Light') }}</option>
                                </select>
                            </div>
                            <label class="kiss-flex kiss-flex-middle" gap="small">
                                <input type="checkbox" class="kiss-checkbox" v-model="selectedWidget.settings.newTab">
                                <span class="kiss-size-small">{{ tr('Otwórz w nowej karcie', 'Open in new tab') }}</span>
                            </label>
                        </template>

                        <!-- CONTACT -->
                        <template v-else-if="selectedWidget.type === 'contact'">
                            <div v-if="activeZone === 'footer'" class="kiss-margin-small">
                                <label class="kiss-size-xsmall kiss-text-bold kiss-display-block kiss-margin-xsmall-bottom">{{ tr('Nagłówek kolumny', 'Heading') }}</label>
                                <input type="text" class="kiss-input kiss-input-small kiss-width-1-1" v-model="selectedWidget.settings.heading" placeholder="Kontakt">
                            </div>
                            <label class="kiss-flex kiss-flex-middle kiss-margin-xsmall-bottom" gap="small">
                                <input type="checkbox" class="kiss-checkbox" v-model="selectedWidget.settings.showEmail">
                                <span class="kiss-size-small">{{ tr('Pokaż e-mail', 'Show email') }}</span>
                            </label>
                            <label class="kiss-flex kiss-flex-middle kiss-margin-xsmall-bottom" gap="small">
                                <input type="checkbox" class="kiss-checkbox" v-model="selectedWidget.settings.showPhone">
                                <span class="kiss-size-small">{{ tr('Pokaż telefon', 'Show phone') }}</span>
                            </label>
                            <label class="kiss-flex kiss-flex-middle" gap="small">
                                <input type="checkbox" class="kiss-checkbox" v-model="selectedWidget.settings.showAddress">
                                <span class="kiss-size-small">{{ tr('Pokaż adres', 'Show address') }}</span>
                            </label>
                        </template>

                        <!-- HTML / WYSIWYG -->
                        <template v-else-if="selectedWidget.type === 'html'">
                            <div v-if="activeZone === 'footer'" class="kiss-margin-small">
                                <label class="kiss-size-xsmall kiss-text-bold kiss-display-block kiss-margin-xsmall-bottom">{{ tr('Nagłówek kolumny', 'Heading') }}</label>
                                <input type="text" class="kiss-input kiss-input-small kiss-width-1-1" v-model="selectedWidget.settings.heading">
                            </div>
                            <label class="kiss-size-xsmall kiss-text-bold kiss-display-block kiss-margin-xsmall-bottom">{{ tr('Treść (Tekst / HTML WYSIWYG)', 'Rich Text / HTML') }}</label>
                            <div class="tb-wysiwyg-toolbar">
                                <button type="button" class="kiss-button kiss-button-small" @click="appendHtmlSnippet('<strong>Pogrubienie</strong>')"><b>B</b></button>
                                <button type="button" class="kiss-button kiss-button-small" @click="appendHtmlSnippet('<em>Kursywa</em>')"><i>I</i></button>
                                <button type="button" class="kiss-button kiss-button-small" @click="appendHtmlSnippet('<a href=&quot;/kontakt&quot; style=&quot;text-decoration:underline;&quot;>Link</a>')">Link</button>
                                <button type="button" class="kiss-button kiss-button-small" @click="appendHtmlSnippet('<br>')">BR</button>
                            </div>
                            <textarea class="kiss-textarea kiss-input kiss-width-1-1 kiss-size-small" rows="4" v-model="selectedWidget.settings.content" placeholder="np. Darmowa konsultacja · <strong>+48 500 000 000</strong>"></textarea>
                        </template>

                        <!-- SOCIAL -->
                        <template v-else-if="selectedWidget.type === 'social'">
                            <div v-if="activeZone === 'footer'" class="kiss-margin-small">
                                <label class="kiss-size-xsmall kiss-text-bold kiss-display-block kiss-margin-xsmall-bottom">{{ tr('Nagłówek kolumny', 'Heading') }}</label>
                                <input type="text" class="kiss-input kiss-input-small kiss-width-1-1" v-model="selectedWidget.settings.heading">
                            </div>
                            <div class="kiss-flex kiss-flex-middle kiss-margin-small-bottom">
                                <strong class="kiss-size-xsmall kiss-flex-1">{{ tr('Linki społecznościowe', 'Social links') }}</strong>
                                <button type="button" class="kiss-button kiss-button-small kiss-button-primary" @click="addSocialLink()">+</button>
                            </div>
                            <div v-for="(s, sIdx) in (selectedWidget.settings.links || [])" :key="sIdx" class="kiss-padding-small kiss-margin-xsmall-bottom" style="border:1px solid var(--nb-border);border-radius:6px;">
                                <div class="kiss-flex kiss-margin-xsmall-bottom" gap="small">
                                    <select class="kiss-select kiss-input kiss-input-small kiss-flex-1" v-model="s.network" @change="onSocialNetworkChange(s)">
                                        <option value="facebook">Facebook</option>
                                        <option value="instagram">Instagram</option>
                                        <option value="linkedin">LinkedIn</option>
                                        <option value="x">X / Twitter</option>
                                        <option value="github">GitHub</option>
                                        <option value="youtube">YouTube</option>
                                    </select>
                                    <button type="button" class="kiss-button kiss-button-small kiss-color-danger" @click="selectedWidget.settings.links.splice(sIdx, 1)">×</button>
                                </div>
                                <input type="text" class="kiss-input kiss-input-small kiss-margin-xsmall-bottom kiss-width-1-1" v-model="s.label" placeholder="Etykieta (np. LinkedIn)">
                                <input type="text" class="kiss-input kiss-input-small kiss-width-1-1" v-model="s.url" placeholder="https://...">
                            </div>
                        </template>

                        <!-- BRAND -->
                        <template v-else-if="selectedWidget.type === 'brand'">
                            <label class="kiss-flex kiss-flex-middle kiss-margin-xsmall-bottom" gap="small">
                                <input type="checkbox" class="kiss-checkbox" v-model="selectedWidget.settings.showName">
                                <span class="kiss-size-small">{{ tr('Pokaż nazwę firmy', 'Show company name') }}</span>
                            </label>
                            <label class="kiss-flex kiss-flex-middle kiss-margin-xsmall-bottom" gap="small">
                                <input type="checkbox" class="kiss-checkbox" v-model="selectedWidget.settings.showLogo">
                                <span class="kiss-size-small">{{ tr('Pokaż logo', 'Show logo') }}</span>
                            </label>
                            <label class="kiss-flex kiss-flex-middle kiss-margin-small-bottom" gap="small">
                                <input type="checkbox" class="kiss-checkbox" v-model="selectedWidget.settings.showAddress">
                                <span class="kiss-size-small">{{ tr('Pokaż adres', 'Show address') }}</span>
                            </label>
                            <label class="kiss-size-xsmall kiss-text-bold kiss-display-block kiss-margin-xsmall-bottom">{{ tr('Krótki opis w stopce', 'Footer description') }}</label>
                            <textarea class="kiss-textarea kiss-input kiss-width-1-1 kiss-size-small" rows="3" v-model="selectedWidget.settings.description" placeholder="np. Nowoczesna agencja webowa..."></textarea>
                        </template>

                        <!-- FOOTER MENU -->
                        <template v-else-if="selectedWidget.type === 'menu'">
                            <div class="kiss-margin-small">
                                <label class="kiss-size-xsmall kiss-text-bold kiss-display-block kiss-margin-xsmall-bottom">{{ tr('Nagłówek kolumny', 'Column heading') }}</label>
                                <input type="text" class="kiss-input kiss-input-small kiss-width-1-1" v-model="selectedWidget.settings.heading">
                            </div>
                            <div class="kiss-margin-small">
                                <label class="kiss-size-xsmall kiss-text-bold kiss-display-block kiss-margin-xsmall-bottom">{{ tr('Źródło linków', 'Link source') }}</label>
                                <select class="kiss-select kiss-input kiss-input-small kiss-width-1-1" v-model="selectedWidget.settings.source">
                                    <option value="auto">{{ tr('Automatyczne (podstrony + blog)', 'Automatic (pages + blog)') }}</option>
                                    <option value="custom">{{ tr('Własna lista linków', 'Custom links') }}</option>
                                </select>
                            </div>
                            <div v-if="selectedWidget.settings.source === 'custom'">
                                <div class="kiss-flex kiss-flex-middle kiss-margin-xsmall-bottom">
                                    <strong class="kiss-size-xsmall kiss-flex-1">{{ tr('Linki', 'Links') }}</strong>
                                    <button type="button" class="kiss-button kiss-button-small kiss-button-primary" @click="addMenuCustomLink()">+</button>
                                </div>
                                <div v-for="(lnk, mIdx) in (selectedWidget.settings.customLinks || [])" :key="mIdx" class="kiss-padding-small kiss-margin-xsmall-bottom" style="border:1px solid var(--nb-border);border-radius:6px;">
                                    <div class="kiss-flex kiss-margin-xsmall-bottom" gap="small">
                                        <input type="text" class="kiss-input kiss-input-small kiss-flex-1" v-model="lnk.label" placeholder="Etykieta">
                                        <button type="button" class="kiss-button kiss-button-small kiss-color-danger" @click="selectedWidget.settings.customLinks.splice(mIdx, 1)">×</button>
                                    </div>
                                    <input type="text" class="kiss-input kiss-input-small kiss-width-1-1" v-model="lnk.url" placeholder="/polityka-prywatnosci">
                                </div>
                            </div>
                        </template>

                        <!-- COPYRIGHT -->
                        <template v-else-if="selectedWidget.type === 'copyright'">
                            <label class="kiss-size-xsmall kiss-text-bold kiss-display-block kiss-margin-xsmall-bottom">{{ tr('Tekst praw autorskich', 'Copyright text') }}</label>
                            <textarea class="kiss-textarea kiss-input kiss-width-1-1 kiss-size-small" rows="3" v-model="selectedWidget.settings.text"></textarea>
                            <div class="kiss-size-xsmall kiss-color-muted kiss-margin-xsmall-top">
                                {{ tr('Zmienne: {year} = bieżący rok, {company} = nazwa firmy', 'Placeholders: {year}, {company}') }}
                            </div>
                        </template>

                        <!-- THEME TOGGLE -->
                        <template v-else-if="selectedWidget.type === 'theme_toggle'">
                            <label class="kiss-flex kiss-flex-middle" gap="small">
                                <input type="checkbox" class="kiss-checkbox" v-model="selectedWidget.settings.showLabel">
                                <span class="kiss-size-small">{{ tr('Pokaż etykietę tekstową obok ikony', 'Show label next to icon') }}</span>
                            </label>
                        </template>

                        <!-- LANG SWITCHER -->
                        <template v-else-if="selectedWidget.type === 'lang_switcher'">
                            <p class="kiss-size-small kiss-color-muted">
                                {{ tr('Automatycznie wyświetla przełącznik włączonych języków witryny (konfigurowanych w module Tłumaczenia).', 'Automatically renders active site language links configured in Translations module.') }}
                            </p>
                        </template>
                    </template>

                    <div v-else class="kiss-size-small kiss-color-muted">
                        {{ tr('Kliknij dowolny element w podglądzie lub siatce poniżej, aby edytować jego wygląd i treść.', 'Click any row or widget above/below to customize it.') }}
                    </div>
                </aside>
            </div>
            </template>

            <!-- ZAKŁADKA: LOGO I FAVIKONA WITRYNY -->
            <template v-else-if="activeZone === 'identity'">
                <div class="tb-design-grid">
                    <kiss-card class="kiss-padding-large" theme="contrast bordered">
                        <div class="kiss-flex kiss-flex-middle kiss-margin-small-bottom" gap="small">
                            <icon>image</icon>
                            <strong class="kiss-size-3">{{ tr('Logo witryny', 'Site Logo') }}</strong>
                        </div>
                        <p class="kiss-size-small kiss-color-muted kiss-margin-bottom">
                            {{ tr('Wyświetlane w komponencie Logo w nagłówku (i opcjonalnie w stopce).', 'Displayed in Header Logo widget and optionally Footer.') }}
                        </p>

                        <field-asset v-model="layout.design.identity.logo" :filter="{type: 'image'}"></field-asset>

                        <div class="kiss-margin-top">
                            <label class="kiss-size-xsmall kiss-text-bold kiss-display-block kiss-margin-xsmall-bottom">
                                {{ tr('lub bezpośredni adres URL logo', 'or direct Logo URL') }}
                            </label>
                            <input type="text" class="kiss-input kiss-input-small kiss-width-1-1" v-model="layout.design.identity.logoUrl" placeholder="https://... lub /storage/uploads/..." />
                        </div>

                        <div class="kiss-margin-top kiss-padding" style="border:1px dashed var(--nb-border);border-radius:8px;display:flex;align-items:center;gap:14px;">
                            <img v-if="effectiveLogoUrl" :src="effectiveLogoUrl" style="max-height:48px;width:auto;" alt="Logo preview" />
                            <div v-else :style="{width:'40px',height:'40px',borderRadius:'8px',background:effectivePrimaryColor,color:'#fff',display:'flex',alignItems:'center',justifyContent:'center',fontWeight:700}">
                                {{ (sitePreview.company_name || 'BO').slice(0, 2).toUpperCase() }}
                            </div>
                            <div class="kiss-size-small">
                                <strong>{{ sitePreview.company_name }}</strong>
                                <div class="kiss-size-xsmall kiss-color-muted">{{ effectiveLogoUrl ? tr('Własne logo aktywne', 'Custom logo active') : tr('Domyślny monogram z inicjałami', 'Default initials badge') }}</div>
                            </div>
                        </div>
                    </kiss-card>

                    <kiss-card class="kiss-padding-large" theme="contrast bordered">
                        <div class="kiss-flex kiss-flex-middle kiss-margin-small-bottom" gap="small">
                            <icon>tab</icon>
                            <strong class="kiss-size-3">{{ tr('Favikona witryny (Favicon)', 'Site Favicon') }}</strong>
                        </div>
                        <p class="kiss-size-small kiss-color-muted kiss-margin-bottom">
                            {{ tr('Ikona wyświetlana na karcie przeglądarki i w zakładkach (zalecane PNG/SVG/WebP 64×64 lub 512×512).', 'Browser tab & bookmark icon (recommended PNG/SVG/WebP).') }}
                        </p>

                        <field-asset v-model="layout.design.identity.favicon" :filter="{type: 'image'}"></field-asset>

                        <div class="kiss-margin-top">
                            <label class="kiss-size-xsmall kiss-text-bold kiss-display-block kiss-margin-xsmall-bottom">
                                {{ tr('lub bezpośredni adres URL favikony', 'or direct Favicon URL') }}
                            </label>
                            <input type="text" class="kiss-input kiss-input-small kiss-width-1-1" v-model="layout.design.identity.faviconUrl" placeholder="https://... lub /storage/uploads/..." />
                        </div>

                        <div class="kiss-margin-top kiss-padding" style="border:1px solid var(--nb-border);border-radius:8px;">
                            <div class="kiss-size-xsmall kiss-color-muted kiss-margin-xsmall-bottom">{{ tr('Symulacja karty przeglądarki:', 'Browser tab preview:') }}</div>
                            <div style="display:inline-flex;align-items:center;gap:8px;padding:6px 14px;border-radius:8px 8px 0 0;border:1px solid var(--nb-border);background:var(--kiss-bgcolor-base,#f8fafc);font-size:12px;">
                                <img v-if="effectiveFaviconUrl" :src="effectiveFaviconUrl" style="width:16px;height:16px;object-fit:contain;" alt="Favicon" />
                                <svg v-else xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64" width="16" height="16" aria-hidden="true">
                                    <path fill="#111111" d="M6.5 16.5C4.6 15.6 3 16.8 3 19.2v25.6c0 2.4 1.6 3.6 3.5 2.7l20.2-10.1a4 4 0 0 0 1.3-.9h8a4 4 0 0 0 1.3.9l20.2 10.1c1.9.9 3.5-.3 3.5-2.7V19.2c0-2.4-1.6-3.6-3.5-2.7L37.3 26.6a4 4 0 0 0-1.3.9h-8a4 4 0 0 0-1.3-.9L6.5 16.5Z"/>
                                    <rect x="27" y="23.5" width="10" height="17" rx="4.5" fill="#000000"/>
                                </svg>
                                <span>{{ sitePreview.company_name }} — Strona główna</span>
                            </div>
                        </div>
                    </kiss-card>
                </div>
            </template>

            <!-- ZAKŁADKA: KOLORY WITRYNY I TRYB CIEMNY -->
            <template v-else-if="activeZone === 'colors'">
                <div class="tb-preview-shell">
                    <div class="tb-preview-chrome">
                        <div class="kiss-flex kiss-flex-middle" gap="small">
                            <icon>palette</icon>
                            <strong>{{ tr('Podgląd palety kolorów na żywo', 'Live Color Palette Preview') }}</strong>
                        </div>
                        <div class="kiss-button-group">
                            <button type="button" class="kiss-button kiss-button-small" :class="{'kiss-button-primary': designPreviewMode === 'light'}" @click="designPreviewMode = 'light'">
                                {{ tr('Tryb jasny', 'Light') }}
                            </button>
                            <button type="button" class="kiss-button kiss-button-small" :class="{'kiss-button-primary': designPreviewMode === 'dark'}" @click="designPreviewMode = 'dark'">
                                {{ tr('Tryb ciemny', 'Dark') }}
                            </button>
                        </div>
                    </div>
                    <div class="tb-preview-stage">
                        <div class="tb-preview-frame" :style="getDesignCanvasPreviewStyle()">
                            <div style="padding:22px 24px;">
                                <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:16px;">
                                    <span :style="{fontWeight:700,fontSize:'16px',color:activePreviewPalette.primary}">{{ sitePreview.company_name }}</span>
                                    <span :style="{padding:'4px 10px',borderRadius:'999px',fontSize:'11px',fontWeight:600,background:activePreviewPalette.secondary,color:'#ffffff'}">{{ tr('Dodatkowy akcent', 'Secondary Accent') }}</span>
                                </div>
                                <div :style="{padding:'18px',borderRadius:'10px',background:activePreviewPalette.surface,border:'1px solid rgba(148,163,184,0.2)'}">
                                    <div :style="{fontSize:'22px',fontWeight:700,color:activePreviewPalette.text,marginBottom:'6px'}">
                                        {{ tr('Przykładowy nagłówek sekcji', 'Sample Section Heading') }}
                                    </div>
                                    <p :style="{fontSize:'14px',color:activePreviewPalette.muted,margin:'0 0 14px',lineHeight:1.55}">
                                        {{ tr('Tło witryny, powierzchnie pomocnicze oraz kolory obu akcentów są natychmiast odwzorowane.', 'Site background, surface cards and both accent colors update live.') }}
                                    </p>
                                    <div style="display:flex;gap:10px;flex-wrap:wrap;">
                                        <span :style="{padding:'8px 14px',borderRadius:'7px',background:activePreviewPalette.primary,color:'#ffffff',fontSize:'13px',fontWeight:600}">{{ tr('Główny akcent', 'Primary CTA') }}</span>
                                        <span :style="{padding:'8px 14px',borderRadius:'7px',background:activePreviewPalette.secondary,color:'#ffffff',fontSize:'13px',fontWeight:600}">{{ tr('Drugi akcent', 'Secondary CTA') }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="tb-design-grid">
                    <kiss-card class="kiss-padding-large" theme="contrast bordered">
                        <strong class="kiss-size-3 kiss-display-block kiss-margin-small-bottom">{{ tr('Paleta główna (Tryb jasny)', 'Light Mode Palette') }}</strong>
                        <div class="kiss-grid" style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;">
                            <div v-for="cf in colorFieldList" :key="'lt-' + cf.key" class="tb-color-field">
                                <input type="color" v-model="layout.design.colors.light[cf.key]" />
                                <div class="kiss-flex-1" style="min-width:0;">
                                    <div class="kiss-size-xsmall kiss-text-bold">{{ cf.label }}</div>
                                    <input type="text" class="kiss-input kiss-input-small kiss-text-monospace kiss-width-1-1" v-model="layout.design.colors.light[cf.key]" maxlength="7" />
                                </div>
                            </div>
                        </div>
                    </kiss-card>

                    <kiss-card class="kiss-padding-large" theme="contrast bordered">
                        <div class="kiss-flex kiss-flex-middle kiss-margin-small-bottom" gap="small">
                            <strong class="kiss-size-3 kiss-flex-1">{{ tr('Paleta trybu ciemnego (Dark Mode)', 'Dark Mode Palette') }}</strong>
                            <label class="kiss-flex kiss-flex-middle" gap="xsmall">
                                <input type="checkbox" class="kiss-checkbox" v-model="layout.design.colors.darkMode.enabled" />
                                <span class="kiss-size-xsmall">{{ tr('Aktywny', 'Enabled') }}</span>
                            </label>
                        </div>

                        <div class="kiss-margin-small-bottom">
                            <label class="kiss-size-xsmall kiss-text-bold kiss-display-block kiss-margin-xsmall-bottom">
                                {{ tr('Domyślny tryb odwiedzającego', 'Default visitor theme') }}
                            </label>
                            <select class="kiss-select kiss-input kiss-input-small kiss-width-1-1" v-model="layout.design.colors.darkMode.defaultMode">
                                <option value="light">{{ tr('Jasny (Light)', 'Light') }}</option>
                                <option value="dark">{{ tr('Ciemny (Dark)', 'Dark') }}</option>
                                <option value="system">{{ tr('Automatycznie wg systemu użytkownika', 'Follow system preference') }}</option>
                            </select>
                        </div>

                        <div class="kiss-grid" style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;" :class="{'kiss-disabled': !layout.design.colors.darkMode.enabled}">
                            <div v-for="cf in colorFieldList" :key="'dk-' + cf.key" class="tb-color-field">
                                <input type="color" v-model="layout.design.colors.darkMode[cf.key]" />
                                <div class="kiss-flex-1" style="min-width:0;">
                                    <div class="kiss-size-xsmall kiss-text-bold">{{ cf.label }}</div>
                                    <input type="text" class="kiss-input kiss-input-small kiss-text-monospace kiss-width-1-1" v-model="layout.design.colors.darkMode[cf.key]" maxlength="7" />
                                </div>
                            </div>
                        </div>
                    </kiss-card>
                </div>
            </template>

            <!-- ZAKŁADKA: TYPOGRAFIA I STYLOWANIE GŁÓWNEGO CONTENTU -->
            <template v-else-if="activeZone === 'typography'">
                <div class="tb-preview-shell">
                    <div class="tb-preview-chrome">
                        <div class="kiss-flex kiss-flex-middle" gap="small">
                            <icon>title</icon>
                            <strong>{{ tr('Podgląd typografii głównego contentu (Body + H1–H5)', 'Live Content Typography Preview') }}</strong>
                        </div>
                        <div class="kiss-button-group">
                            <button type="button" class="kiss-button kiss-button-small" :class="{'kiss-button-primary': designPreviewMode === 'light'}" @click="designPreviewMode = 'light'">
                                {{ tr('Tryb jasny', 'Light') }}
                            </button>
                            <button type="button" class="kiss-button kiss-button-small" :class="{'kiss-button-primary': designPreviewMode === 'dark'}" @click="designPreviewMode = 'dark'">
                                {{ tr('Tryb ciemny', 'Dark') }}
                            </button>
                        </div>
                    </div>
                    <div class="tb-preview-stage">
                        <div class="tb-preview-frame" :style="getDesignCanvasPreviewStyle()">
                            <div style="padding:22px 26px;">
                                <div :style="getTypoSampleStyle('h1')" style="margin:0 0 8px;">Nagłówek H1 — {{ layout.design.typography.h1.font === 'inherit' ? layout.design.typography.body.font : layout.design.typography.h1.font }} ({{ layout.design.typography.h1.size }}px)</div>
                                <div :style="getTypoSampleStyle('h2')" style="margin:0 0 8px;">Nagłówek H2 — Sekcja oferty ({{ layout.design.typography.h2.size }}px)</div>
                                <div :style="getTypoSampleStyle('h3')" style="margin:0 0 6px;">Nagłówek H3 — Podtytuł karty ({{ layout.design.typography.h3.size }}px)</div>
                                <div :style="getTypoSampleStyle('h4')" style="margin:0 0 6px;">Nagłówek H4 — Wyróżnienie ({{ layout.design.typography.h4.size }}px)</div>
                                <div :style="getTypoSampleStyle('h5')" style="margin:0 0 12px;">Nagłówek H5 — Etykieta grupy ({{ layout.design.typography.h5.size }}px)</div>
                                <p :style="getTypoSampleStyle('body')" style="margin:0;">
                                    To jest przykładowy akapit głównej treści witryny (<strong>Body</strong>: {{ layout.design.typography.body.font }}, {{ layout.design.typography.body.size }}px, interlinia {{ layout.design.typography.body.lineHeight }}). Dobrze dobrany krój pisma poprawia czytelność artykułów blogowych i podstron firmowych.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <kiss-card class="kiss-padding-large" theme="contrast bordered">
                    <strong class="kiss-size-3 kiss-display-block kiss-margin-small-bottom">{{ tr('Ustawienia fontów dla Body oraz nagłówków H1–H5', 'Body & Headings (H1–H5) Font Settings') }}</strong>
                    <div v-for="rowItem in typoRowList" :key="'tp-' + rowItem.key" class="tb-typo-row">
                        <div>
                            <strong class="kiss-size-small">{{ rowItem.label }}</strong>
                            <div class="kiss-size-xsmall kiss-color-muted">{{ rowItem.hint }}</div>
                        </div>
                        <div>
                            <label class="kiss-size-xsmall kiss-color-muted kiss-display-block">{{ tr('Rodzina fontu', 'Font family') }}</label>
                            <select class="kiss-select kiss-input kiss-input-small kiss-width-1-1" v-model="layout.design.typography[rowItem.key].font">
                                <option v-if="rowItem.key !== 'body'" value="inherit">{{ tr('Dziedzicz z Body', 'Inherit Body font') }}</option>
                                <option v-for="fName in availableFonts" :key="fName" :value="fName">{{ fName }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="kiss-size-xsmall kiss-color-muted kiss-display-block">{{ tr('Rozmiar (px)', 'Size (px)') }}</label>
                            <input type="number" min="12" max="88" class="kiss-input kiss-input-small kiss-width-1-1" v-model.number="layout.design.typography[rowItem.key].size" />
                        </div>
                        <div>
                            <label class="kiss-size-xsmall kiss-color-muted kiss-display-block">{{ tr('Interlinia', 'Line height') }}</label>
                            <input type="number" min="1.0" max="2.2" step="0.05" class="kiss-input kiss-input-small kiss-width-1-1" v-model.number="layout.design.typography[rowItem.key].lineHeight" />
                        </div>
                        <div>
                            <label class="kiss-size-xsmall kiss-color-muted kiss-display-block">{{ tr('Grubość', 'Weight') }}</label>
                            <select class="kiss-select kiss-input kiss-input-small kiss-width-1-1" v-model="layout.design.typography[rowItem.key].weight">
                                <option value="300">300 (Light)</option>
                                <option value="400">400 (Regular)</option>
                                <option value="500">500 (Medium)</option>
                                <option value="600">600 (SemiBold)</option>
                                <option value="700">700 (Bold)</option>
                                <option value="800">800 (ExtraBold)</option>
                            </select>
                        </div>
                    </div>
                </kiss-card>
            </template>

        </template>

        <script type="module">
            const clone = (v) => JSON.parse(JSON.stringify(v));

            export default {
                data() {
                    return {
                        saving: false,
                        activeZone: 'header',
                        previewDevice: 'desktop',
                        designPreviewMode: 'light',
                        selectedType: 'row',
                        selectedRow: 'main',
                        selectedSlot: 'left',
                        selectedWidgetId: null,
                        pickerTarget: null,
                        dragState: null,
                        dragOverKey: null,
                        layout: <?= json_encode($layout, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
                        defaults: <?= json_encode($defaults, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
                        sitePreview: <?= json_encode($sitePreview, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
                        availableFonts: [
                            'Inter',
                            'Plus Jakarta Sans',
                            'Poppins',
                            'Montserrat',
                            'Lato',
                            'Open Sans',
                            'Roboto',
                            'Space Grotesk',
                            'Playfair Display',
                            'Merriweather',
                            'Lora',
                            'Source Serif 4',
                            'JetBrains Mono',
                            'System UI'
                        ],
                        colorFieldList: [
                            { key: 'primary', label: 'Główny akcent' },
                            { key: 'secondary', label: 'Dodatkowy akcent' },
                            { key: 'background', label: 'Tło witryny' },
                            { key: 'surface', label: 'Tło pomocnicze' },
                            { key: 'text', label: 'Tekst główny' },
                            { key: 'muted', label: 'Tekst pomocniczy' }
                        ],
                        typoRowList: [
                            { key: 'body', label: 'Body', hint: 'Treść główna' },
                            { key: 'h1', label: 'H1', hint: 'Główny tytuł' },
                            { key: 'h2', label: 'H2', hint: 'Nagłówki sekcji' },
                            { key: 'h3', label: 'H3', hint: 'Podnagłówki' },
                            { key: 'h4', label: 'H4', hint: 'Karty i śródtytuły' },
                            { key: 'h5', label: 'H5', hint: 'Drobne nagłówki' }
                        ],
                        rowBgSwatches: [
                            { id: 'white', label: 'Białe', color: '#ffffff' },
                            { id: 'muted', label: 'Jasnoszare', color: '#f8fafc' },
                            { id: 'primary', label: 'Kolor wiodący', color: '<?= htmlspecialchars($sitePreview['primary_color'] ?: '#467099', ENT_QUOTES, 'UTF-8') ?>' },
                            { id: 'dark', label: 'Ciemne (Granat)', color: '#0f172a' }
                        ]
                    };
                },

                mounted() {
                    this.syncPreviewFonts();
                },

                watch: {
                    'layout.design.typography': {
                        deep: true,
                        handler() {
                            this.syncPreviewFonts();
                        }
                    }
                },

                computed: {
                    effectivePrimaryColor() {
                        const p = this.layout && this.layout.design && this.layout.design.colors && this.layout.design.colors.light
                            ? this.layout.design.colors.light.primary
                            : '';
                        return /^#[0-9a-fA-F]{6}$/.test(p || '') ? p : (this.sitePreview.primary_color || '#467099');
                    },
                    effectiveLogoUrl() {
                        const id = this.layout && this.layout.design ? this.layout.design.identity : null;
                        const candidate = id ? (id.logo && id.logo.path ? id.logo.path : (typeof id.logo === 'string' && id.logo ? id.logo : id.logoUrl)) : '';
                        return this.resolveAssetUrl(candidate || this.sitePreview.logo || '');
                    },
                    effectiveFaviconUrl() {
                        const id = this.layout && this.layout.design ? this.layout.design.identity : null;
                        const candidate = id ? (id.favicon && id.favicon.path ? id.favicon.path : (typeof id.favicon === 'string' && id.favicon ? id.favicon : id.faviconUrl)) : '';
                        return this.resolveAssetUrl(candidate || '');
                    },
                    activePreviewPalette() {
                        const c = this.layout && this.layout.design ? this.layout.design.colors : null;
                        if (!c) return { primary: '#467099', secondary: '#0f766e', background: '#ffffff', surface: '#f8fafc', text: '#0f172a', muted: '#475569' };
                        return this.designPreviewMode === 'dark' ? c.darkMode : c.light;
                    },
                    currentRowObj() {
                        if (!this.layout || !this.layout[this.activeZone] || !this.layout[this.activeZone].rows) return null;
                        return this.layout[this.activeZone].rows[this.selectedRow] || null;
                    },
                    selectedWidget() {
                        if (this.selectedType !== 'widget' || !this.selectedWidgetId || !this.layout[this.activeZone] || !this.layout[this.activeZone].rows) return null;
                        const rows = this.layout[this.activeZone].rows;
                        for (const rKey of ['top', 'main', 'bottom']) {
                            for (const sKey of ['left', 'center', 'right']) {
                                const list = rows[rKey].slots[sKey] || [];
                                const found = list.find((w) => w.id === this.selectedWidgetId);
                                if (found) return found;
                            }
                        }
                        return null;
                    }
                },

                methods: {
                    tr(pl, en) {
                        return (document.documentElement.lang || 'pl').startsWith('en') ? en : pl;
                    },
                    switchZone(zone) {
                        this.activeZone = zone;
                        this.selectedType = 'row';
                        this.selectedRow = 'main';
                        this.selectedWidgetId = null;
                        this.pickerTarget = null;
                    },
                    selectRow(rowKey) {
                        this.selectedType = 'row';
                        this.selectedRow = rowKey;
                        this.selectedWidgetId = null;
                    },
                    selectWidget(rowKey, slotKey, widget) {
                        this.selectedType = 'widget';
                        this.selectedRow = rowKey;
                        this.selectedSlot = slotKey;
                        this.selectedWidgetId = widget.id;
                        this.pickerTarget = null;
                    },
                    hasRowContent(zone, rowKey) {
                        const row = this.layout[zone].rows[rowKey];
                        if (!row || !row.slots) return false;
                        return (row.slots.left && row.slots.left.length)
                            || (row.slots.center && row.slots.center.length)
                            || (row.slots.right && row.slots.right.length);
                    },
                    getRowLabel(rowKey) {
                        const map = {
                            top: this.tr('Górny pasek (Top)', 'Top Row'),
                            main: this.tr('Pasek główny (Main)', 'Main Row'),
                            bottom: this.tr('Dolny pasek (Bottom)', 'Bottom Row')
                        };
                        return map[rowKey] || rowKey;
                    },
                    getRowBgLabel(row) {
                        const map = { white: 'Białe', muted: 'Jasnoszare', primary: 'Kolor główny', dark: 'Ciemne', custom: row.bgColor || 'Własne' };
                        return row.enabled ? (map[row.bg] || row.bg) : this.tr('Wyłączony', 'Disabled');
                    },
                    getSlotLabel(slotKey) {
                        const map = { left: this.tr('Lewa', 'Left'), center: this.tr('Środek', 'Center'), right: this.tr('Prawa', 'Right') };
                        return map[slotKey] || slotKey;
                    },
                    getAvailableWidgets(zone) {
                        if (zone === 'header') {
                            return [
                                { type: 'logo', label: this.tr('Logo i nazwa', 'Logo & Title'), icon: 'badge' },
                                { type: 'nav', label: this.tr('Menu główne', 'Primary Menu'), icon: 'menu' },
                                { type: 'button', label: this.tr('Przycisk CTA', 'CTA Button'), icon: 'smart_button' },
                                { type: 'contact', label: this.tr('Dane kontaktowe', 'Contact Info'), icon: 'call' },
                                { type: 'html', label: this.tr('Tekst / HTML', 'HTML / Text'), icon: 'code' },
                                { type: 'social', label: this.tr('Ikony social', 'Social Icons'), icon: 'share' },
                                { type: 'theme_toggle', label: this.tr('Przełącznik jasny/ciemny', 'Theme Toggle'), icon: 'dark_mode' },
                                { type: 'lang_switcher', label: this.tr('Przełącznik języka', 'Language Switcher'), icon: 'translate' }
                            ];
                        }
                        return [
                            { type: 'brand', label: this.tr('Marka i opis', 'Brand Info'), icon: 'business' },
                            { type: 'menu', label: this.tr('Kolumna linków', 'Menu Column'), icon: 'list' },
                            { type: 'contact', label: this.tr('Dane kontaktowe', 'Contact Info'), icon: 'call' },
                            { type: 'html', label: this.tr('Tekst / HTML', 'HTML / Text'), icon: 'code' },
                            { type: 'social', label: this.tr('Ikony social', 'Social Icons'), icon: 'share' },
                            { type: 'button', label: this.tr('Przycisk CTA', 'CTA Button'), icon: 'smart_button' },
                            { type: 'copyright', label: this.tr('Copyright', 'Copyright'), icon: 'copyright' },
                            { type: 'theme_toggle', label: this.tr('Przełącznik jasny/ciemny', 'Theme Toggle'), icon: 'dark_mode' },
                            { type: 'lang_switcher', label: this.tr('Przełącznik języka', 'Language Switcher'), icon: 'translate' }
                        ];
                    },
                    getWidgetLabel(type) {
                        const map = {
                            logo: this.tr('Logo i nazwa', 'Logo'),
                            nav: this.tr('Menu główne', 'Navigation'),
                            button: this.tr('Przycisk CTA', 'CTA Button'),
                            contact: this.tr('Kontakt', 'Contact'),
                            html: this.tr('Tekst / HTML', 'HTML'),
                            social: this.tr('Social media', 'Social'),
                            brand: this.tr('Marka i opis', 'Brand'),
                            menu: this.tr('Kolumna linków', 'Footer Menu'),
                            copyright: 'Copyright',
                            theme_toggle: this.tr('Tryb jasny/ciemny', 'Theme Toggle'),
                            lang_switcher: this.tr('Przełącznik języka', 'Language Switcher')
                        };
                        return map[type] || type;
                    },
                    createDefaultWidget(type) {
                        const id = this.activeZone.slice(0, 3) + '-' + type + '-' + Math.random().toString(36).slice(2, 7);
                        const settingsMap = {
                            logo: { showLogo: true, showTitle: true, logoHeight: 36 },
                            nav: { style: 'underline', gap: 'md' },
                            button: { heading: '', text: this.tr('Darmowa wycena', 'Get a quote'), url: '/kontakt', variant: 'primary', newTab: false },
                            contact: { heading: '', showEmail: true, showPhone: true, showAddress: false },
                            html: { heading: '', content: 'Szybki kontakt lub informacja w pasku' },
                            social: {
                                heading: '',
                                links: [
                                    { network: 'linkedin', label: 'LinkedIn', url: 'https://linkedin.com' },
                                    { network: 'github', label: 'GitHub', url: 'https://github.com' }
                                ]
                            },
                            brand: { showLogo: false, showName: true, description: 'Nowoczesne strony firmowe z Astro i CMS.', showAddress: true },
                            menu: { heading: this.tr('Nawigacja', 'Navigation'), source: 'auto', customLinks: [] },
                            copyright: { text: '© {year} {company}. Wszelkie prawa zastrzeżone.' },
                            theme_toggle: { showLabel: false },
                            lang_switcher: {}
                        };
                        return { id, type, settings: clone(settingsMap[type] || {}) };
                    },
                    togglePicker(rowKey, slotKey) {
                        if (this.pickerTarget && this.pickerTarget.row === rowKey && this.pickerTarget.slot === slotKey) {
                            this.pickerTarget = null;
                        } else {
                            this.pickerTarget = { row: rowKey, slot: slotKey };
                        }
                    },
                    addWidget(rowKey, slotKey, type) {
                        const widget = this.createDefaultWidget(type);
                        this.layout[this.activeZone].rows[rowKey].slots[slotKey].push(widget);
                        this.pickerTarget = null;
                        this.selectWidget(rowKey, slotKey, widget);
                    },
                    removeWidget(rowKey, slotKey, idx) {
                        const list = this.layout[this.activeZone].rows[rowKey].slots[slotKey];
                        const removed = list.splice(idx, 1)[0];
                        if (removed && this.selectedWidgetId === removed.id) {
                            this.selectRow(rowKey);
                        }
                    },
                    moveWidgetOrder(rowKey, slotKey, idx, delta) {
                        const list = this.layout[this.activeZone].rows[rowKey].slots[slotKey];
                        const target = idx + delta;
                        if (target < 0 || target >= list.length) return;
                        const item = list.splice(idx, 1)[0];
                        list.splice(target, 0, item);
                    },
                    onDragStart(rowKey, slotKey, idx, widget) {
                        this.dragState = { row: rowKey, slot: slotKey, idx, id: widget.id };
                    },
                    onDragLeave(rowKey, slotKey) {
                        if (this.dragOverKey === (rowKey + ':' + slotKey)) {
                            this.dragOverKey = null;
                        }
                    },
                    onDragEnd() {
                        this.dragState = null;
                        this.dragOverKey = null;
                    },
                    onSocialNetworkChange(s) {
                        if (s && !s.label) {
                            s.label = s.network;
                        }
                    },
                    onDropToSlot(targetRow, targetSlot) {
                        this.dragOverKey = null;
                        if (!this.dragState) return;
                        const { row, slot, idx } = this.dragState;
                        const sourceList = this.layout[this.activeZone].rows[row].slots[slot];
                        const item = sourceList.splice(idx, 1)[0];
                        if (item) {
                            this.layout[this.activeZone].rows[targetRow].slots[targetSlot].push(item);
                            this.selectWidget(targetRow, targetSlot, item);
                        }
                        this.dragState = null;
                    },
                    appendHtmlSnippet(snippet) {
                        if (!this.selectedWidget || this.selectedWidget.type !== 'html') return;
                        const cur = this.selectedWidget.settings.content || '';
                        this.selectedWidget.settings.content = cur ? (cur + ' ' + snippet) : snippet;
                    },
                    addSocialLink() {
                        if (!this.selectedWidget || this.selectedWidget.type !== 'social') return;
                        if (!Array.isArray(this.selectedWidget.settings.links)) {
                            this.selectedWidget.settings.links = [];
                        }
                        this.selectedWidget.settings.links.push({ network: 'linkedin', label: 'LinkedIn', url: 'https://' });
                    },
                    addMenuCustomLink() {
                        if (!this.selectedWidget || this.selectedWidget.type !== 'menu') return;
                        if (!Array.isArray(this.selectedWidget.settings.customLinks)) {
                            this.selectedWidget.settings.customLinks = [];
                        }
                        this.selectedWidget.settings.customLinks.push({ label: 'Nowy link', url: '/' });
                    },
                    resolveAssetUrl(pathOrAsset) {
                        const path = (pathOrAsset && typeof pathOrAsset === 'object') ? (pathOrAsset.path || '') : String(pathOrAsset || '');
                        if (!path) return '';
                        if (/^(https?:)?\/\//.test(path) || path.startsWith('/')) return path;
                        return '/storage/uploads/' + path;
                    },
                    syncPreviewFonts() {
                        const typo = this.layout && this.layout.design ? this.layout.design.typography : null;
                        if (!typo) return;
                        const used = new Set();
                        for (const k of ['body', 'h1', 'h2', 'h3', 'h4', 'h5']) {
                            const f = typo[k] && typo[k].font ? typo[k].font : '';
                            if (f && f !== 'inherit' && f !== 'System UI') {
                                used.add(f);
                            }
                        }
                        let linkEl = document.getElementById('tb-builder-gfonts');
                        if (!used.size) {
                            if (linkEl) linkEl.remove();
                            return;
                        }
                        const families = Array.from(used).map((f) => 'family=' + encodeURIComponent(f) + ':wght@300;400;500;600;700;800').join('&');
                        const href = 'https://fonts.googleapis.com/css2?' + families + '&display=swap';
                        if (!linkEl) {
                            linkEl = document.createElement('link');
                            linkEl.id = 'tb-builder-gfonts';
                            linkEl.rel = 'stylesheet';
                            document.head.appendChild(linkEl);
                        }
                        if (linkEl.href !== href) {
                            linkEl.href = href;
                        }
                    },
                    fontFamilyCss(fontName) {
                        if (!fontName || fontName === 'System UI') {
                            return 'system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif';
                        }
                        return '"' + fontName + '", system-ui, -apple-system, sans-serif';
                    },
                    getDesignCanvasPreviewStyle() {
                        const p = this.activePreviewPalette;
                        const b = this.layout && this.layout.design && this.layout.design.typography ? this.layout.design.typography.body : null;
                        const f = b ? this.fontFamilyCss(b.font) : 'system-ui, sans-serif';
                        return `background:${p.background};color:${p.text};font-family:${f};`;
                    },
                    getTypoSampleStyle(level) {
                        const typo = this.layout && this.layout.design ? this.layout.design.typography : null;
                        if (!typo || !typo[level]) return {};
                        const cfg = typo[level];
                        const bodyFont = typo.body ? typo.body.font : 'Inter';
                        const resolvedFont = (cfg.font && cfg.font !== 'inherit') ? cfg.font : bodyFont;
                        const p = this.activePreviewPalette;
                        return {
                            fontFamily: this.fontFamilyCss(resolvedFont),
                            fontSize: (cfg.size || 16) + 'px',
                            lineHeight: String(cfg.lineHeight || 1.4),
                            fontWeight: String(cfg.weight || '400'),
                            color: level === 'body' ? p.muted : p.text
                        };
                    },
                    isColorDark(hex) {
                        const clean = String(hex || '').replace('#', '');
                        if (clean.length !== 6) return false;
                        const r = parseInt(clean.slice(0, 2), 16) / 255;
                        const g = parseInt(clean.slice(2, 4), 16) / 255;
                        const b = parseInt(clean.slice(4, 6), 16) / 255;
                        return (0.2126 * r + 0.7152 * g + 0.0722 * b) < 0.54;
                    },
                    getPreviewRowStyle(row, zone, rowKey) {
                        const primary = this.effectivePrimaryColor;
                        const bgMap = { white: '#ffffff', muted: '#f8fafc', primary, dark: '#0f172a', custom: row.bgColor || '#ffffff' };
                        const bg = bgMap[row.bg] || '#ffffff';
                        const isDark = row.textColor === 'light' || (row.textColor === 'auto' && this.isColorDark(bg));
                        const color = row.textColor === 'dark' ? '#0f172a' : (isDark ? '#ffffff' : '#0f172a');
                        const padMap = { sm: '8px', md: '14px', lg: '24px' };
                        const pad = padMap[row.padding] || '14px';
                        const border = row.bordered
                            ? (zone === 'header' ? 'border-bottom:1px solid rgba(148,163,184,0.28);' : 'border-top:1px solid rgba(148,163,184,0.28);')
                            : '';
                        return `background:${bg};color:${color};padding:${pad} 0;${border}`;
                    },
                    getPreviewInnerStyle(row) {
                        const map = { default: '1152px', wide: '1280px', full: '100%' };
                        return 'max-width:' + (map[row.width] || '1152px') + ';';
                    },
                    getNavPreviewItemStyle(style, isActive) {
                        const primary = this.effectivePrimaryColor;
                        if (style === 'pills') {
                            return isActive
                                ? `background:${primary};color:#fff;padding:4px 10px;border-radius:999px;font-weight:600;`
                                : 'padding:4px 8px;opacity:.85;';
                        }
                        if (style === 'plain') {
                            return isActive ? 'font-weight:700;' : 'opacity:.85;';
                        }
                        return isActive
                            ? 'font-weight:600;text-decoration:underline;text-underline-offset:6px;text-decoration-thickness:2px;'
                            : 'opacity:.85;';
                    },
                    getButtonPreviewStyle(variant) {
                        const primary = this.effectivePrimaryColor;
                        const base = 'display:inline-flex;align-items:center;padding:6px 13px;border-radius:7px;font-size:12px;font-weight:600;white-space:nowrap;';
                        if (variant === 'outline') return base + 'border:1px solid currentColor;';
                        if (variant === 'dark') return base + 'background:#0f172a;color:#fff;';
                        if (variant === 'light') return base + 'background:#ffffff;color:#0f172a;';
                        return base + `background:${primary};color:#ffffff;`;
                    },
                    getFooterMenuLinksPreview(widget) {
                        if (widget.settings.source === 'custom' && Array.isArray(widget.settings.customLinks) && widget.settings.customLinks.length) {
                            return widget.settings.customLinks;
                        }
                        return (this.sitePreview.nav_links || []).map((l) => ({ label: l.title, url: l.href }));
                    },
                    formatCopyrightPreview(tpl) {
                        const y = new Date().getFullYear();
                        const c = this.sitePreview.company_name || 'bowtieCMS';
                        return String(tpl || '').replace(/\{year\}/g, String(y)).replace(/\{company\}/g, c);
                    },
                    onPresetSelect(ev) {
                        const val = ev.target.value;
                        ev.target.value = '';
                        if (!val) return;
                        this.applyPreset(val);
                    },
                    applyPreset(name) {
                        const next = clone(this.defaults);
                        if (this.layout && this.layout.design) {
                            next.design = clone(this.layout.design);
                        }
                        if (name === 'topbar_cta') {
                            next.header.rows.top.slots.left = [
                                { id: 'hdr-contact-p1', type: 'contact', settings: { heading: '', showEmail: true, showPhone: true, showAddress: false } }
                            ];
                            next.header.rows.top.slots.right = [
                                { id: 'hdr-social-p1', type: 'social', settings: { heading: '', links: [{ network: 'linkedin', label: 'LinkedIn', url: 'https://linkedin.com' }, { network: 'github', label: 'GitHub', url: 'https://github.com' }] } }
                            ];
                            next.header.rows.main.slots.center = clone(next.header.rows.main.slots.right);
                            next.header.rows.main.slots.right = [
                                { id: 'hdr-btn-p1', type: 'button', settings: { heading: '', text: this.tr('Skontaktuj się', 'Contact us'), url: '/kontakt', variant: 'primary', newTab: false } }
                            ];
                            next.footer.rows.main.bg = 'dark';
                            next.footer.rows.bottom.bg = 'dark';
                        } else if (name === 'centered') {
                            next.header.rows.main.slots.center = clone(next.header.rows.main.slots.left);
                            next.header.rows.main.slots.left = [];
                            next.header.rows.bottom.slots.center = clone(next.header.rows.main.slots.right);
                            next.header.rows.main.slots.right = [];
                            next.footer.rows.main.bg = 'dark';
                            next.footer.rows.bottom.bg = 'dark';
                            next.footer.rows.main.slots.center = [
                                { id: 'ftr-menu-c1', type: 'menu', settings: { heading: this.tr('Nawigacja', 'Navigation'), source: 'auto', customLinks: [] } }
                            ];
                        }
                        this.layout = next;
                        this.selectRow('main');
                    },
                    resetLayout() {
                        this.saving = true;
                        this.$request('/theme-builder/reset', {}).then((rsp) => {
                            if (rsp && rsp.layout) this.layout = rsp.layout;
                            this.saving = false;
                            App.ui.notify(this.tr('Przywrócono domyślny układ!', 'Default layout restored!'));
                        }).catch((err) => {
                            this.saving = false;
                            App.ui.notify((err && err.error) || 'Reset failed!', 'error');
                        });
                    },
                    saveLayout() {
                        this.saving = true;
                        this.$request('/theme-builder/save', { layout: this.layout }).then((rsp) => {
                            if (rsp && rsp.layout) this.layout = rsp.layout;
                            this.saving = false;
                            App.ui.notify(this.tr('Zapisano układ nagłówka i stopki!', 'Header & footer layout saved!'));
                        }).catch((err) => {
                            this.saving = false;
                            App.ui.notify((err && err.error) || 'Save failed!', 'error');
                        });
                    }
                }
            };
        </script>
    </vue-view>

</kiss-container>
