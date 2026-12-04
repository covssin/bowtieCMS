import demoPages from '../data/demo-pages.json';
import demoPosts from '../data/demo-posts.json';
import demoSiteMeta from '../data/demo-site-meta.json';

export interface SiteContact {
  email?: string;
  phone?: string;
  address?: string;
}

export interface BlogSettings {
  enabled: boolean;
  type_name: string;
  singular_name: string;
  slug: string;
  show_in_nav: boolean;
  words_per_minute: number;
}

export interface ThemeBuilderWidget {
  id: string;
  type: 'logo' | 'nav' | 'button' | 'contact' | 'html' | 'social' | 'brand' | 'menu' | 'copyright' | 'theme_toggle' | 'lang_switcher';
  settings: Record<string, unknown>;
}

export interface ThemeColorPalette {
  primary: string;
  secondary: string;
  background: string;
  surface: string;
  text: string;
  muted: string;
}

export interface ThemeTypographyItem {
  font: string;
  size: number;
  lineHeight: number;
  weight: string;
}

export interface ThemeDesignSettings {
  identity?: {
    logo?: CockpitAsset | string | null;
    logoUrl?: string;
    favicon?: CockpitAsset | string | null;
    faviconUrl?: string;
  };
  colors?: {
    light?: Partial<ThemeColorPalette>;
    darkMode?: Partial<ThemeColorPalette> & {
      enabled?: boolean;
      defaultMode?: 'light' | 'dark' | 'system';
    };
  };
  typography?: {
    body?: Partial<ThemeTypographyItem>;
    h1?: Partial<ThemeTypographyItem>;
    h2?: Partial<ThemeTypographyItem>;
    h3?: Partial<ThemeTypographyItem>;
    h4?: Partial<ThemeTypographyItem>;
    h5?: Partial<ThemeTypographyItem>;
  };
}

export interface ThemeBuilderRow {
  enabled: boolean;
  bg: 'white' | 'muted' | 'primary' | 'dark' | 'custom';
  bgColor?: string;
  textColor?: 'auto' | 'light' | 'dark' | string;
  padding?: 'sm' | 'md' | 'lg';
  width?: 'default' | 'wide' | 'full';
  bordered?: boolean;
  slots: {
    left: ThemeBuilderWidget[];
    center: ThemeBuilderWidget[];
    right: ThemeBuilderWidget[];
  };
}

export interface ThemeBuilderLayout {
  header: {
    sticky: boolean;
    rows: {
      top: ThemeBuilderRow;
      main: ThemeBuilderRow;
      bottom: ThemeBuilderRow;
    };
  };
  footer: {
    rows: {
      top: ThemeBuilderRow;
      main: ThemeBuilderRow;
      bottom: ThemeBuilderRow;
    };
  };
  design?: ThemeDesignSettings | null;
}

export interface SiteLanguage {
  code: string;
  name: string;
}

export interface SiteTranslationSettings {
  default_locale: string;
  default_name: string;
  languages: SiteLanguage[];
}

export interface LocaleSwitchItem {
  code: string;
  name: string;
  href: string;
  active: boolean;
}

export interface SiteMeta {
  company_name: string;
  domain: string;
  logo: string;
  primary_color: string;
  contact: SiteContact;
  blog?: BlogSettings;
  theme_layout?: ThemeBuilderLayout | null;
  translations?: SiteTranslationSettings;
}

export const DEFAULT_BLOG_SETTINGS: BlogSettings = {
  enabled: false,
  type_name: 'Wpisy blogowe',
  singular_name: 'Wpis',
  slug: 'blog',
  show_in_nav: true,
  words_per_minute: 200,
};

export const DEFAULT_TRANSLATION_SETTINGS: SiteTranslationSettings = {
  default_locale: 'pl',
  default_name: 'Polski',
  languages: [{ code: 'en', name: 'English' }],
};

export interface CockpitAsset {
  _id?: string;
  path?: string;
  title?: string;
  mime?: string;
  width?: number;
  height?: number;
  altText?: string;
}

export interface BlockStyleOptions {
  bgVariant?: 'white' | 'muted' | 'primary' | 'dark' | 'custom' | '';
  bgColor?: string;
  textColor?: string;
  bgImage?: CockpitAsset | string | null;
  bgImageUrl?: string;
  bgOverlayColor?: string;
  bgOverlayOpacity?: string | number;
  align?: 'left' | 'center' | 'right';
  padding?: 'sm' | 'md' | 'lg';
  width?: 'narrow' | 'default' | 'wide';
}

export interface HeroSectionData extends BlockStyleOptions {
  heading: string;
  subheading?: string;
  ctaText?: string;
  ctaLink?: string;
  image?: CockpitAsset | string | null;
  imagePosition?: 'left' | 'right';
}

export interface TextSectionData extends BlockStyleOptions {
  content: string;
}

export interface ImageSectionData extends BlockStyleOptions {
  image?: CockpitAsset | string | null;
  alt?: string;
  caption?: string;
}

export interface CtaSectionData extends BlockStyleOptions {
  heading: string;
  description?: string;
  buttonText?: string;
  buttonLink?: string;
}

export interface ColumnCardItem {
  title: string;
  text?: string;
  linkText?: string;
  linkUrl?: string;
}

export interface ColumnsSectionData extends BlockStyleOptions {
  heading?: string;
  columnsCount?: string | number;
  items?: ColumnCardItem[];
}

export interface ContactSectionData extends BlockStyleOptions {
  heading: string;
  description?: string;
  email?: string;
  phone?: string;
  address?: string;
  submitText?: string;
  formAction?: string;
}

export interface GroupSectionData extends BlockStyleOptions {
  layoutMode?: 'stack' | 'row' | 'grid';
  gap?: 'sm' | 'md' | 'lg';
  radius?: 'none' | 'md' | 'xl';
  bordered?: boolean;
  blocks?: RawLayoutSection[];
}

export interface CoverSectionData extends BlockStyleOptions {
  image?: CockpitAsset | string | null;
  overlayColor?: 'dark' | 'primary' | 'light';
  overlayOpacity?: string | number;
  minHeight?: 'sm' | 'md' | 'lg';
  verticalAlign?: 'start' | 'center' | 'end';
  blocks?: RawLayoutSection[];
}

export interface PricingPlanItem {
  name: string;
  price: string;
  period?: string;
  description?: string;
  features?: string | string[];
  ctaText?: string;
  ctaLink?: string;
  highlighted?: boolean;
}

export interface PricingSectionData extends BlockStyleOptions {
  heading?: string;
  subheading?: string;
  plans?: PricingPlanItem[];
}

export interface StatItem {
  value: string;
  label: string;
  detail?: string;
}

export interface StatsSectionData extends BlockStyleOptions {
  heading?: string;
  items?: StatItem[];
}

export interface TestimonialItem {
  quote: string;
  author: string;
  role?: string;
  rating?: string | number;
}

export interface TestimonialsSectionData extends BlockStyleOptions {
  heading?: string;
  items?: TestimonialItem[];
}

export interface FaqItem {
  question: string;
  answer: string;
}

export interface FaqSectionData extends BlockStyleOptions {
  heading?: string;
  subheading?: string;
  items?: FaqItem[];
}

export interface RawLayoutSection {
  component: string;
  settings?: Record<string, unknown>;
  data?: Record<string, unknown>;
}

export type PageSection =
  | { component: 'hero'; settings: HeroSectionData }
  | { component: 'text'; settings: TextSectionData }
  | { component: 'image'; settings: ImageSectionData }
  | { component: 'cta'; settings: CtaSectionData }
  | { component: 'columns'; settings: ColumnsSectionData }
  | { component: 'contact'; settings: ContactSectionData }
  | { component: 'group'; settings: GroupSectionData }
  | { component: 'cover'; settings: CoverSectionData }
  | { component: 'pricing'; settings: PricingSectionData }
  | { component: 'stats'; settings: StatsSectionData }
  | { component: 'testimonials'; settings: TestimonialsSectionData }
  | { component: 'faq'; settings: FaqSectionData }
  | { component: string; settings: Record<string, unknown> };

export interface PageEntry {
  _id?: string;
  title: string;
  slug: string;
  seoDescription?: string;
  sections?: RawLayoutSection[];
  [key: string]: unknown;
}

export interface PostEntry {
  _id?: string;
  title: string;
  slug: string;
  featuredImage?: CockpitAsset | string | null;
  publishedAt?: string;
  readingTime?: string;
  seoDescription?: string;
  sections?: RawLayoutSection[];
  _created?: number;
  _modified?: number;
  [key: string]: unknown;
}

const DEFAULT_SITE_META: SiteMeta = {
  company_name: 'bowtieCMS',
  domain: '',
  logo: '',
  primary_color: '#467099',
  contact: {
    email: '',
    phone: '',
    address: '',
  },
  blog: { ...DEFAULT_BLOG_SETTINGS },
  translations: { ...DEFAULT_TRANSLATION_SETTINGS },
};

function getEnv(name: keyof ImportMetaEnv): string {
  const fromImportMeta = import.meta.env[name];
  if (typeof fromImportMeta === 'string' && fromImportMeta.trim() !== '') {
    return fromImportMeta.trim();
  }
  const fromProcess = typeof process !== 'undefined' ? process.env[name] : undefined;
  return typeof fromProcess === 'string' ? fromProcess.trim() : '';
}

function buildAuthHeaders(): Record<string, string> {
  const apiKey = getEnv('COCKPIT_API_KEY');
  const headers: Record<string, string> = {
    Accept: 'application/json',
  };
  if (apiKey !== '') {
    headers['api-key'] = apiKey;
  }
  return headers;
}

const isProdBuild = Boolean(import.meta.env.PROD);
let cachedSiteMeta: Promise<SiteMeta> | null = null;
const collectionCache = new Map<string, Promise<unknown[]>>();

export function normalizeTranslationSettings(raw?: Partial<SiteTranslationSettings> | null): SiteTranslationSettings {
  const defaultLocale = (raw?.default_locale ?? DEFAULT_TRANSLATION_SETTINGS.default_locale)
    .toLowerCase()
    .replace(/[^a-z0-9-]/g, '') || 'pl';
  const defaultName = raw?.default_name?.trim() || defaultLocale.toUpperCase();
  const rawLangs = Array.isArray(raw?.languages) ? raw!.languages : DEFAULT_TRANSLATION_SETTINGS.languages;
  const seen = new Set<string>([defaultLocale, 'default']);
  const languages: SiteLanguage[] = [];
  for (const item of rawLangs) {
    if (!item || typeof item.code !== 'string') continue;
    const code = item.code.toLowerCase().replace(/[^a-z0-9-]/g, '');
    if (!code || seen.has(code)) continue;
    seen.add(code);
    languages.push({
      code,
      name: (typeof item.name === 'string' && item.name.trim()) ? item.name.trim() : code.toUpperCase(),
    });
  }
  return {
    default_locale: defaultLocale,
    default_name: defaultName,
    languages,
  };
}

export function normalizeBlogSettings(raw?: Partial<BlogSettings> | null): BlogSettings {
  const cleanSlug = (raw?.slug ?? DEFAULT_BLOG_SETTINGS.slug)
    .toLowerCase()
    .trim()
    .replace(/[^a-z0-9-]+/g, '-')
    .replace(/^-+|-+$/g, '') || DEFAULT_BLOG_SETTINGS.slug;
  const wpm = Number(raw?.words_per_minute);

  return {
    enabled: Boolean(raw?.enabled),
    type_name: raw?.type_name?.trim() || DEFAULT_BLOG_SETTINGS.type_name,
    singular_name: raw?.singular_name?.trim() || DEFAULT_BLOG_SETTINGS.singular_name,
    slug: cleanSlug,
    show_in_nav: raw?.show_in_nav !== undefined ? Boolean(raw.show_in_nav) : true,
    words_per_minute: Number.isFinite(wpm) && wpm >= 100 && wpm <= 400 ? Math.round(wpm) : DEFAULT_BLOG_SETTINGS.words_per_minute,
  };
}

/**
 * Pobiera metadane witryny wygenerowane podczas instalacji Kickstart (site-meta.php).
 */
export async function fetchSiteMeta(): Promise<SiteMeta> {
  if (isProdBuild && cachedSiteMeta) {
    return cachedSiteMeta;
  }

  const requestPromise = (async () => {
    const metaUrl = getEnv('BOWTIE_META_URL');
    if (metaUrl === '') {
      const raw = demoSiteMeta as Partial<SiteMeta>;
      return {
        company_name: raw.company_name?.trim() || DEFAULT_SITE_META.company_name,
        domain: raw.domain?.trim() || '',
        logo: raw.logo?.trim() || '',
        primary_color: raw.primary_color?.trim() || DEFAULT_SITE_META.primary_color,
        contact: raw.contact ?? DEFAULT_SITE_META.contact,
        blog: raw.blog ? normalizeBlogSettings(raw.blog) : { ...DEFAULT_BLOG_SETTINGS, enabled: true },
        theme_layout: (raw.theme_layout as ThemeBuilderLayout | null | undefined) ?? null,
        translations: raw.translations ? normalizeTranslationSettings(raw.translations) : { ...DEFAULT_TRANSLATION_SETTINGS },
      };
    }
    let result: SiteMeta = { ...DEFAULT_SITE_META, blog: { ...DEFAULT_BLOG_SETTINGS } };

    if (metaUrl !== '') {
      try {
        const response = await fetch(metaUrl, { headers: buildAuthHeaders() });
        if (!response.ok) {
          console.warn(`[bowtieCMS] Blad pobierania site-meta (${response.status}).`);
        } else {
          const data = (await response.json()) as Partial<SiteMeta>;
          const rawColor = typeof data.primary_color === 'string' ? data.primary_color.trim() : '';
          const validColor = /^#[0-9A-Fa-f]{6}$/.test(rawColor) ? rawColor : DEFAULT_SITE_META.primary_color;

          result = {
            company_name: data.company_name?.trim() || DEFAULT_SITE_META.company_name,
            domain: data.domain?.trim() || '',
            logo: data.logo?.trim() || '',
            primary_color: validColor,
            contact: {
              email: data.contact?.email?.trim() || '',
              phone: data.contact?.phone?.trim() || '',
              address: data.contact?.address?.trim() || '',
            },
            blog: data.blog ? normalizeBlogSettings(data.blog) : undefined,
            theme_layout: data.theme_layout ?? null,
            translations: data.translations ? normalizeTranslationSettings(data.translations) : { ...DEFAULT_TRANSLATION_SETTINGS },
          };
        }
      } catch (error) {
        console.warn('[bowtieCMS] Wyjatek podczas pobierania site-meta:', error);
      }
    } else {
      console.warn('[bowtieCMS] Brak zmiennej BOWTIE_META_URL — uzywam domyslnych metadanych.');
    }

    const apiUrl = getEnv('COCKPIT_API_URL').replace(/\/+$/, '');
    if (!result.blog) {
      if (apiUrl !== '') {
        try {
          const blogResp = await fetch(`${apiUrl}/blog/settings`, { headers: buildAuthHeaders() });
          if (blogResp.ok) {
            const blogData = (await blogResp.json()) as Partial<BlogSettings>;
            result.blog = normalizeBlogSettings({ ...blogData, enabled: true });
          }
        } catch {
          // Addon Blog nieaktywny lub niedostepny
        }
      }
      if (!result.blog) {
        result.blog = { ...DEFAULT_BLOG_SETTINGS };
      }
    }

    if (!result.theme_layout && apiUrl !== '') {
      try {
        const themeResp = await fetch(`${apiUrl}/theme/layout`, { headers: buildAuthHeaders() });
        if (themeResp.ok) {
          result.theme_layout = (await themeResp.json()) as ThemeBuilderLayout;
        }
      } catch {
        // Addon ThemeBuilder nieaktywny lub niedostepny
      }
    }

    return result;
  })();

  if (isProdBuild) {
    cachedSiteMeta = requestPromise;
  }

  return requestPromise;
}

/**
 * Pobiera kolekcje wpisow z Cockpit CMS v2 (/api/content/items/{model}).
 */
export async function fetchCollection<T = Record<string, unknown>>(
  model: string,
  options?: {
    filter?: Record<string, unknown>;
    sort?: Record<string, 1 | -1>;
    limit?: number;
  }
): Promise<T[]> {
  const cacheKey = JSON.stringify({ model, options });
  if (isProdBuild) {
    const existing = collectionCache.get(cacheKey);
    if (existing) {
      return existing as Promise<T[]>;
    }
  }

  const requestPromise = (async () => {
    const apiUrl = getEnv('COCKPIT_API_URL').replace(/\/+$/, '');
    if (apiUrl === '') {
      if (model === 'pages') {
        const rows = demoPages as unknown as T[];
        return typeof options?.limit === 'number' ? rows.slice(0, options.limit) : rows;
      }
      if (model === 'posts') {
        const rows = demoPosts as unknown as T[];
        return typeof options?.limit === 'number' ? rows.slice(0, options.limit) : rows;
      }
      return [];
    }

    const url = new URL(`${apiUrl}/content/items/${encodeURIComponent(model)}`);
    if (options?.filter) {
      url.searchParams.set('filter', JSON.stringify(options.filter));
    }
    if (options?.sort) {
      url.searchParams.set('sort', JSON.stringify(options.sort));
    }
    if (typeof options?.limit === 'number') {
      url.searchParams.set('limit', String(options.limit));
    }

    try {
      const response = await fetch(url.toString(), { headers: buildAuthHeaders() });
      if (!response.ok) {
        console.warn(`[bowtieCMS] Blad pobierania kolekcji "${model}" (${response.status}).`);
        return [];
      }

      const data = await response.json();
      return Array.isArray(data) ? (data as T[]) : [];
    } catch (error) {
      console.warn(`[bowtieCMS] Wyjatek podczas pobierania kolekcji "${model}":`, error);
      return [];
    }
  })();

  if (isProdBuild) {
    collectionCache.set(cacheKey, requestPromise);
  }
  return requestPromise;
}

/**
 * Pobiera pojedynczy singleton z Cockpit CMS v2 (/api/content/item/{model}).
 */
export async function fetchSingleton<T = Record<string, unknown>>(model: string): Promise<T | null> {
  const apiUrl = getEnv('COCKPIT_API_URL').replace(/\/+$/, '');
  if (apiUrl === '') {
    console.warn(`[bowtieCMS] Brak zmiennej COCKPIT_API_URL — pomijam pobieranie singletonu "${model}".`);
    return null;
  }

  const url = `${apiUrl}/content/item/${encodeURIComponent(model)}`;

  try {
    const response = await fetch(url, { headers: buildAuthHeaders() });
    if (!response.ok) {
      console.warn(`[bowtieCMS] Blad pobierania singletonu "${model}" (${response.status}).`);
      return null;
    }

    const data = await response.json();
    return data && typeof data === 'object' ? (data as T) : null;
  } catch (error) {
    console.warn(`[bowtieCMS] Wyjatek podczas pobierania singletonu "${model}":`, error);
    return null;
  }
}

/**
 * Zamienia obiekt lub sciezke zasobu Cockpit na pelny adres URL obrazu/pliku.
 */
export function getAssetUrl(asset: CockpitAsset | string | null | undefined): string | null {
  if (!asset) {
    return null;
  }

  const rawPath = typeof asset === 'string' ? asset.trim() : (asset.path ?? '').trim();
  if (rawPath === '') {
    return null;
  }

  if (/^(https?:)?\/\//i.test(rawPath) || rawPath.startsWith('data:')) {
    return rawPath;
  }

  const baseUrl = getEnv('COCKPIT_ASSET_URL').replace(/\/+$/, '');
  if (baseUrl === '') {
    const clean = rawPath.replace(/^\/+/, '');
    if (clean.startsWith('storage/uploads/')) {
      return `/${clean}`;
    }
    return `/storage/uploads/${clean}`;
  }

  let normalizedPath = rawPath.replace(/^\/+/, '');
  if (baseUrl.endsWith('/storage/uploads') && normalizedPath.startsWith('storage/uploads/')) {
    normalizedPath = normalizedPath.slice('storage/uploads/'.length);
  }

  return `${baseUrl}/${normalizedPath}`;
}

/**
 * Normalizuje sekcje layoutu z Cockpit CMS v2 do spójnej struktury komponent + settings.
 */
export function normalizeSections(sections: RawLayoutSection[] | undefined): PageSection[] {
  if (!Array.isArray(sections)) {
    return [];
  }

  return sections
    .filter((section) => section && typeof section.component === 'string')
    .map((section) => ({
      component: section.component,
      settings: (section.settings ?? section.data ?? {}) as Record<string, unknown>,
    })) as PageSection[];
}

/**
 * Normalizuje slug strony do bezpiecznej ścieżki URL.
 */
export function normalizeSlug(slug: string | undefined): string {
  return (slug ?? '').trim().replace(/^\/+|\/+$/g, '');
}

function isValidHexColor(val: unknown): val is string {
  return typeof val === 'string' && /^#[0-9a-fA-F]{6}$/.test(val.trim());
}

function isHexDark(hex: string): boolean {
  const clean = hex.trim().slice(1);
  const r = parseInt(clean.slice(0, 2), 16) / 255;
  const g = parseInt(clean.slice(2, 4), 16) / 255;
  const b = parseInt(clean.slice(4, 6), 16) / 255;
  return 0.2126 * r + 0.7152 * g + 0.0722 * b < 0.54;
}

export interface BlockLayoutResult {
  bg: string;
  isDarkSurface: boolean;
  hasCustomTextColor: boolean;
  bgImageUrl: string | null;
  hasOverlay: boolean;
  overlayClass: string;
  overlayStyle: string;
  sectionClass: string;
  sectionStyle: string;
  containerClass: string;
}

/**
 * Mapuje ustawienia wygladu z inspektora blokow (kolory, tlo, obraz, nakladka) na klasy i style CSS.
 */
export function getBlockLayoutClasses(
  settings: BlockStyleOptions,
  defaults: { bg?: 'white' | 'muted' | 'primary' | 'dark' | 'transparent'; width?: 'narrow' | 'default' | 'wide'; align?: 'left' | 'center' | 'right' } = {},
  context: { nested?: boolean; parentDark?: boolean; isCover?: boolean; coverImage?: CockpitAsset | string | null; coverOverlayColor?: string; coverOverlayOpacity?: string | number } = {}
): BlockLayoutResult {
  const nested = Boolean(context.nested);
  const isCover = Boolean(context.isCover);

  const bgImageUrl =
    (typeof settings.bgImageUrl === 'string' && settings.bgImageUrl.trim() !== '' ? settings.bgImageUrl.trim() : null) ||
    getAssetUrl(settings.bgImage) ||
    (isCover ? getAssetUrl(context.coverImage) : null);

  const bg = settings.bgVariant || (isCover ? 'dark' : nested ? 'transparent' : defaults.bg) || 'white';
  const padding = settings.padding || 'md';
  const width = settings.width || defaults.width || 'default';
  const align = settings.align || (nested ? undefined : defaults.align);

  const bgClasses: Record<string, string> = {
    transparent: 'bg-transparent text-inherit',
    white: 'bg-white text-slate-900',
    muted: 'bg-slate-50 text-slate-900',
    primary: 'bg-primary text-white',
    dark: 'bg-slate-900 text-slate-50',
    custom: '',
  };

  const hasCustomBg = bg === 'custom' && isValidHexColor(settings.bgColor);
  const rawOverlayColor =
    (typeof settings.bgOverlayColor === 'string' && settings.bgOverlayColor.trim() !== ''
      ? settings.bgOverlayColor.trim()
      : '') || (isCover ? context.coverOverlayColor || 'dark' : bgImageUrl ? 'dark' : '');

  const rawOp =
    settings.bgOverlayOpacity !== undefined && settings.bgOverlayOpacity !== ''
      ? Number(settings.bgOverlayOpacity)
      : isCover
        ? Number(context.coverOverlayOpacity ?? 55)
        : bgImageUrl
          ? 55
          : 0;
  const opacityPct = Number.isFinite(rawOp) ? Math.min(100, Math.max(0, rawOp)) : 0;
  const hasOverlay = Boolean(rawOverlayColor && opacityPct > 0);

  let overlayClass = '';
  let overlayStyle = `opacity: ${opacityPct / 100};`;
  if (hasOverlay) {
    if (rawOverlayColor === 'primary') overlayClass = 'bg-primary';
    else if (rawOverlayColor === 'light' || rawOverlayColor === 'white') overlayClass = 'bg-white';
    else if (rawOverlayColor === 'dark') overlayClass = 'bg-slate-950';
    else if (isValidHexColor(rawOverlayColor)) overlayStyle = `background-color: ${rawOverlayColor.trim()}; opacity: ${opacityPct / 100};`;
    else overlayClass = 'bg-slate-950';
  }

  let surfaceIsDark = false;
  if (hasOverlay && opacityPct >= 30) {
    if (isValidHexColor(rawOverlayColor)) surfaceIsDark = isHexDark(rawOverlayColor);
    else surfaceIsDark = rawOverlayColor !== 'light' && rawOverlayColor !== 'white';
  } else if (hasCustomBg && isValidHexColor(settings.bgColor)) {
    surfaceIsDark = isHexDark(settings.bgColor);
  } else if (bg === 'transparent') {
    surfaceIsDark = Boolean(context.parentDark);
  } else {
    surfaceIsDark = bg === 'primary' || bg === 'dark';
  }

  const hasVisibleBox = bg !== 'transparent' || Boolean(bgImageUrl) || hasOverlay || hasCustomBg;
  const padClasses: Record<string, string> = nested
    ? {
        sm: !hasVisibleBox ? 'py-2' : 'p-4 sm:p-5',
        md: !hasVisibleBox ? 'py-3' : 'p-5 sm:p-7',
        lg: !hasVisibleBox ? 'py-4' : 'p-7 sm:p-9',
      }
    : {
        sm: 'py-8 sm:py-10',
        md: 'py-12 sm:py-16',
        lg: 'py-16 sm:py-24',
      };

  const widthClasses: Record<string, string> = {
    narrow: 'max-w-3xl',
    default: 'max-w-6xl',
    wide: 'max-w-7xl',
  };

  const alignClasses: Record<string, string> = {
    left: 'text-left',
    center: 'text-center',
    right: 'text-right',
  };

  let isDarkSurface = surfaceIsDark;
  let hasCustomTextColor = false;
  const styleParts: string[] = [];

  if (hasCustomBg && isValidHexColor(settings.bgColor)) {
    styleParts.push(`background-color: ${settings.bgColor.trim()}`);
  }

  if (settings.textColor === 'light') {
    styleParts.push('color: #ffffff');
    isDarkSurface = true;
    hasCustomTextColor = true;
  } else if (settings.textColor === 'dark') {
    styleParts.push('color: #0f172a');
    isDarkSurface = false;
    hasCustomTextColor = true;
  } else if (isValidHexColor(settings.textColor)) {
    styleParts.push(`color: ${settings.textColor.trim()}`);
    isDarkSurface = !isHexDark(settings.textColor);
    hasCustomTextColor = true;
  } else if (hasCustomBg || (hasOverlay && bg === 'transparent')) {
    styleParts.push(`color: ${isDarkSurface ? '#ffffff' : '#0f172a'}`);
  }

  const containerClass =
    nested && !settings.width
      ? 'w-full'
      : nested
        ? `mx-auto w-full ${widthClasses[width] ?? widthClasses.default}`.trim()
        : `mx-auto px-4 sm:px-6 lg:px-8 ${widthClasses[width] ?? widthClasses.default}`.trim();

  const effectiveBgClass =
    hasCustomBg
      ? ''
      : bg === 'transparent' && (hasOverlay || isCover)
        ? (isDarkSurface ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-900')
        : (bgClasses[bg] ?? bgClasses.white);

  return {
    bg,
    isDarkSurface,
    hasCustomTextColor,
    bgImageUrl,
    hasOverlay,
    overlayClass,
    overlayStyle,
    sectionClass: `${effectiveBgClass} ${padClasses[padding] ?? padClasses.md} ${align ? (alignClasses[align] ?? '') : ''}`.trim(),
    sectionStyle: styleParts.join('; '),
    containerClass,
  };
}

function stripHtmlTags(raw: string): string {
  return raw.replace(/<[^>]*>/g, ' ').replace(/&[a-z0-9#]+;/gi, ' ');
}

function collectWordsFromUnknown(value: unknown): number {
  if (typeof value === 'string') {
    const clean = stripHtmlTags(value).trim();
    return clean ? clean.split(/\s+/).filter(Boolean).length : 0;
  }
  if (Array.isArray(value)) {
    let total = 0;
    for (const entry of value) {
      total += collectWordsFromUnknown(entry);
    }
    return total;
  }
  if (value && typeof value === 'object') {
    const obj = value as Record<string, unknown>;
    let total = 0;
    for (const [k, v] of Object.entries(obj)) {
      if (['bgVariant', 'bgColor', 'textColor', 'bgOverlayColor', 'align', 'padding', 'width', 'ctaLink', 'buttonLink', 'linkUrl', 'path', 'mime', '_id', 'layoutMode', 'gap', 'radius'].includes(k)) {
        continue;
      }
      total += collectWordsFromUnknown(v);
    }
    return total;
  }
  return 0;
}

/**
 * Zlicza orientacyjną liczbę minut potrzebną na przeczytanie bloków wpisu.
 */
export function computeReadingMinutes(sections: RawLayoutSection[] | undefined, wordsPerMinute = 200): number {
  if (!Array.isArray(sections) || sections.length === 0) {
    return 1;
  }
  const words = collectWordsFromUnknown(sections);
  const wpm = Math.max(100, Math.min(400, Number(wordsPerMinute) || 200));
  return Math.max(1, Math.ceil(words / wpm));
}

/**
 * Zwraca znormalizowaną konfigurację języków witryny.
 */
export function getTranslationConfig(siteMeta: SiteMeta): {
  defaultLocale: string;
  defaultName: string;
  languages: SiteLanguage[];
  allLocales: SiteLanguage[];
} {
  const tr = siteMeta.translations ? normalizeTranslationSettings(siteMeta.translations) : DEFAULT_TRANSLATION_SETTINGS;
  return {
    defaultLocale: tr.default_locale,
    defaultName: tr.default_name,
    languages: tr.languages,
    allLocales: [{ code: tr.default_locale, name: tr.default_name }, ...tr.languages],
  };
}

export function getLocalePrefix(locale: string, defaultLocale: string): string {
  return locale && locale !== defaultLocale ? `/${locale}` : '';
}

export function localizeField<T = unknown>(
  entry: Record<string, unknown> | undefined | null,
  field: string,
  locale: string,
  defaultLocale: string
): T | undefined {
  if (!entry) return undefined;
  if (locale && locale !== defaultLocale) {
    const localized = entry[`${field}_${locale}`];
    if (Array.isArray(localized) && localized.length > 0) {
      return localized as T;
    }
    if (typeof localized === 'string' && localized.trim() !== '') {
      return localized as T;
    }
  }
  return entry[field] as T | undefined;
}

export function resolveEntryLocalizedSlug(
  entry: Record<string, unknown>,
  locale: string,
  defaultLocale: string
): string {
  const baseSlug = normalizeSlug(typeof entry.slug === 'string' ? entry.slug : '');
  if (baseSlug === 'home') {
    return 'home';
  }
  if (locale && locale !== defaultLocale) {
    const locSlug = normalizeSlug(typeof entry[`slug_${locale}`] === 'string' ? (entry[`slug_${locale}`] as string) : '');
    if (locSlug !== '') {
      return locSlug;
    }
  }
  return baseSlug;
}

export function localizePage(page: PageEntry, locale: string, defaultLocale: string): PageEntry {
  return {
    ...page,
    title: localizeField<string>(page, 'title', locale, defaultLocale) ?? page.title,
    slug: resolveEntryLocalizedSlug(page, locale, defaultLocale),
    seoDescription: localizeField<string>(page, 'seoDescription', locale, defaultLocale) ?? page.seoDescription,
    sections: localizeField<RawLayoutSection[]>(page, 'sections', locale, defaultLocale) ?? page.sections,
  };
}

export function localizePost(post: PostEntry, locale: string, defaultLocale: string): PostEntry {
  return {
    ...post,
    title: localizeField<string>(post, 'title', locale, defaultLocale) ?? post.title,
    slug: resolveEntryLocalizedSlug(post, locale, defaultLocale),
    readingTime: localizeField<string>(post, 'readingTime', locale, defaultLocale) ?? post.readingTime,
    seoDescription: localizeField<string>(post, 'seoDescription', locale, defaultLocale) ?? post.seoDescription,
    sections: localizeField<RawLayoutSection[]>(post, 'sections', locale, defaultLocale) ?? post.sections,
  };
}

export interface FrontendLocaleStrings {
  skipToContent: string;
  openMenu: string;
  mainNavLabel: string;
  mobileNavLabel: string;
  languageLabel: string;
  homeFallback: string;
  emptyHomeNotice: string;
  blogSubtitle: string;
  blogEmptyTitle: string;
  blogEmptyHint: string;
  readMore: string;
  allInCategory: string;
  emptyPostNotice: string;
  breadcrumbLabel: string;
  minReadUnit: string;
}

export function getFrontendStrings(locale: string): FrontendLocaleStrings {
  const code = (locale || 'pl').toLowerCase().split('-')[0];
  const dict: Record<string, FrontendLocaleStrings> = {
    pl: {
      skipToContent: 'Przejdź do treści',
      openMenu: 'Otwórz menu',
      mainNavLabel: 'Główna nawigacja',
      mobileNavLabel: 'Nawigacja mobilna',
      languageLabel: 'Wybór języka',
      homeFallback: 'Strona główna',
      emptyHomeNotice: 'Witryna jest gotowa. Dodaj w panelu CMS wpis w kolekcji Podstrony ze slugiem home, aby opublikować treść strony głównej.',
      blogSubtitle: 'Najnowsze publikacje, poradniki i materiały przygotowane w edytorze blokowym bowtieCMS.',
      blogEmptyTitle: 'Brak opublikowanych wpisów.',
      blogEmptyHint: 'Dodaj pierwszy wpis w panelu CMS, aby wyświetlić go na tej liście.',
      readMore: 'Czytaj więcej',
      allInCategory: 'Wszystkie w kategorii',
      emptyPostNotice: 'Ten wpis nie ma jeszcze dodanych bloków treści.',
      breadcrumbLabel: 'Ścieżka nawigacji',
      minReadUnit: 'min czytania',
    },
    en: {
      skipToContent: 'Skip to content',
      openMenu: 'Open menu',
      mainNavLabel: 'Main navigation',
      mobileNavLabel: 'Mobile navigation',
      languageLabel: 'Language selector',
      homeFallback: 'Home',
      emptyHomeNotice: 'Website is ready. Add a page entry with slug "home" in CMS to publish your homepage content.',
      blogSubtitle: 'Latest articles, guides, and stories crafted with bowtieCMS visual block editor.',
      blogEmptyTitle: 'No published posts yet.',
      blogEmptyHint: 'Add your first post in CMS to display it here.',
      readMore: 'Read more',
      allInCategory: 'All in',
      emptyPostNotice: 'This post has no content blocks yet.',
      breadcrumbLabel: 'Breadcrumbs',
      minReadUnit: 'min read',
    },
    de: {
      skipToContent: 'Zum Inhalt springen',
      openMenu: 'Menü öffnen',
      mainNavLabel: 'Hauptnavigation',
      mobileNavLabel: 'Mobile Navigation',
      languageLabel: 'Sprachauswahl',
      homeFallback: 'Startseite',
      emptyHomeNotice: 'Die Website ist bereit. Erstellen Sie im CMS eine Seite mit dem Slug "home".',
      blogSubtitle: 'Aktuelle Beiträge, Leitfäden und Inhalte aus dem bowtieCMS-Block-Editor.',
      blogEmptyTitle: 'Noch keine veröffentlichten Beiträge.',
      blogEmptyHint: 'Erstellen Sie den ersten Beitrag im CMS.',
      readMore: 'Weiterlesen',
      allInCategory: 'Alle Beiträge',
      emptyPostNotice: 'Dieser Beitrag enthält noch keine Inhaltsblöcke.',
      breadcrumbLabel: 'Brotkrumenpfad',
      minReadUnit: 'Min. Lesezeit',
    },
  };
  return dict[code] ?? dict.en;
}

/**
 * Zwraca sformatowaną etykietę czasu czytania (z ręcznym nadpisaniem lub automatycznym wyliczeniem).
 */
export function formatReadingTime(post: PostEntry, wordsPerMinute = 200, locale = 'pl'): string {
  const custom = typeof post.readingTime === 'string' ? post.readingTime.trim() : '';
  const unit = getFrontendStrings(locale).minReadUnit;
  if (custom !== '') {
    if (/^\d+$/.test(custom)) {
      return `${custom} ${unit}`;
    }
    return custom;
  }
  const minutes = computeReadingMinutes(post.sections, wordsPerMinute);
  return `${minutes} ${unit}`;
}

/**
 * Rozwiązuje datę publikacji wpisu (pole publishedAt lub _created) do formatu ISO i czytelnej daty w danym języku.
 */
export function resolvePostDate(post: PostEntry, locale = 'pl'): { iso: string; formatted: string; timestamp: number } {
  let date: Date | null = null;
  const raw = typeof post.publishedAt === 'string' ? post.publishedAt.trim() : '';

  if (raw !== '') {
    const parsed = /^\d{4}-\d{2}-\d{2}$/.test(raw) ? new Date(`${raw}T12:00:00Z`) : new Date(raw);
    if (!Number.isNaN(parsed.getTime())) {
      date = parsed;
    }
  }

  if (!date && typeof post._created === 'number' && Number.isFinite(post._created)) {
    const ms = post._created > 1e12 ? post._created : post._created * 1000;
    const parsed = new Date(ms);
    if (!Number.isNaN(parsed.getTime())) {
      date = parsed;
    }
  }

  if (!date) {
    date = new Date();
  }

  const iso = date.toISOString().slice(0, 10);
  const intlLocale = locale === 'en' ? 'en-US' : locale === 'de' ? 'de-DE' : locale === 'pl' ? 'pl-PL' : locale;
  let formatted = iso;
  try {
    formatted = new Intl.DateTimeFormat(intlLocale, {
      day: 'numeric',
      month: 'long',
      year: 'numeric',
    }).format(date);
  } catch {
    formatted = new Intl.DateTimeFormat('en-US', {
      day: 'numeric',
      month: 'long',
      year: 'numeric',
    }).format(date);
  }

  return { iso, formatted, timestamp: date.getTime() };
}

/**
 * Pobiera opublikowane wpisy blogowe posortowane od najnowszych.
 */
export async function fetchBlogPosts(): Promise<PostEntry[]> {
  const posts = await fetchCollection<PostEntry>('posts');
  return posts
    .filter((post) => normalizeSlug(post.slug) !== '')
    .sort((a, b) => resolvePostDate(b).timestamp - resolvePostDate(a).timestamp);
}

export interface NavLinkItem {
  title: string;
  slug: string;
  href: string;
}

/**
 * Buduje wspólną listę linków nawigacyjnych (podstrony + opcjonalnie moduł blogowy) dla danego języka.
 */
export function buildSiteNavLinks(siteMeta: SiteMeta, pages: PageEntry[] = [], locale?: string): NavLinkItem[] {
  const { defaultLocale } = getTranslationConfig(siteMeta);
  const activeLocale = locale || defaultLocale;
  const prefix = getLocalePrefix(activeLocale, defaultLocale);
  const blogMeta = siteMeta.blog ?? DEFAULT_BLOG_SETTINGS;
  const blogSlug = normalizeSlug(blogMeta.slug) || 'blog';
  const ui = getFrontendStrings(activeLocale);

  const pageNavItems = pages
    .map((rawPage) => {
      const page = localizePage(rawPage, activeLocale, defaultLocale);
      const slug = normalizeSlug(page.slug);
      return {
        title: page.title || (slug === 'home' ? ui.homeFallback : slug),
        slug,
        href: slug === 'home' ? (prefix || '/') : `${prefix}/${slug}`,
      };
    })
    .filter((item) => item.slug !== '' && !(blogMeta.enabled && item.slug === blogSlug))
    .sort((a, b) => (a.slug === 'home' ? -1 : b.slug === 'home' ? 1 : 0));

  if (blogMeta.enabled && blogMeta.show_in_nav) {
    return [
      ...pageNavItems,
      {
        title: blogMeta.type_name || 'Wpisy blogowe',
        slug: blogSlug,
        href: `${prefix}/${blogSlug}`,
      },
    ];
  }

  return pageNavItems;
}

export function buildAlternateLocales(
  siteMeta: SiteMeta,
  context: {
    kind: 'home' | 'page' | 'blog-index' | 'blog-post';
    page?: PageEntry;
    post?: PostEntry;
  },
  activeLocale: string
): LocaleSwitchItem[] {
  const { defaultLocale, allLocales } = getTranslationConfig(siteMeta);
  const blogSlug = normalizeSlug(siteMeta.blog?.slug ?? DEFAULT_BLOG_SETTINGS.slug) || 'blog';

  return allLocales.map((lang) => {
    const prefix = getLocalePrefix(lang.code, defaultLocale);
    let href = prefix || '/';

    if (context.kind === 'page' && context.page) {
      const slug = resolveEntryLocalizedSlug(context.page, lang.code, defaultLocale);
      href = slug === 'home' || slug === '' ? (prefix || '/') : `${prefix}/${slug}`;
    } else if (context.kind === 'blog-index') {
      href = `${prefix}/${blogSlug}`;
    } else if (context.kind === 'blog-post' && context.post) {
      const pSlug = resolveEntryLocalizedSlug(context.post, lang.code, defaultLocale);
      href = `${prefix}/${blogSlug}/${pSlug}`;
    }

    return {
      code: lang.code,
      name: lang.name,
      href,
      active: lang.code === activeLocale,
    };
  });
}

export function hasThemeRowWidgets(row?: ThemeBuilderRow | null): boolean {
  if (!row || !row.enabled || !row.slots) return false;
  return Boolean(
    (row.slots.left && row.slots.left.length > 0) ||
    (row.slots.center && row.slots.center.length > 0) ||
    (row.slots.right && row.slots.right.length > 0)
  );
}

/**
 * Oblicza klasy CSS i style wiersza dla Header & Footer Builder.
 */
export function resolveThemeRowPresentation(
  row: ThemeBuilderRow,
  primaryColor: string,
  zone: 'header' | 'footer'
): { rowClass: string; rowStyle: string; containerClass: string; isDark: boolean } {
  const bg = row.bg || 'white';
  const bgClassMap: Record<string, string> = {
    white: 'bg-white',
    muted: 'bg-slate-50',
    primary: 'bg-primary',
    dark: 'bg-slate-900',
    custom: '',
  };

  let isDark = false;
  if (row.textColor === 'light') {
    isDark = true;
  } else if (row.textColor === 'dark') {
    isDark = false;
  } else if (bg === 'custom' && isValidHexColor(row.bgColor)) {
    isDark = isHexDark(row.bgColor);
  } else {
    isDark = bg === 'primary' || bg === 'dark';
  }

  const padMap: Record<string, string> = zone === 'header'
    ? { sm: 'py-2', md: 'py-4', lg: 'py-6' }
    : { sm: 'py-4', md: 'py-10', lg: 'py-14' };

  const widthMap: Record<string, string> = {
    default: 'max-w-6xl',
    wide: 'max-w-7xl',
    full: 'max-w-none',
  };

  const borderClass = row.bordered
    ? (zone === 'header' ? 'border-b' : 'border-t') + (isDark ? ' border-white/15' : ' border-slate-200')
    : '';

  const styles: string[] = [];
  if (bg === 'custom' && isValidHexColor(row.bgColor)) {
    styles.push(`background-color: ${row.bgColor.trim()}`);
  }
  if (isValidHexColor(row.textColor)) {
    styles.push(`color: ${row.textColor.trim()}`);
  }

  const textClass = isValidHexColor(row.textColor)
    ? ''
    : isDark
      ? 'text-white'
      : 'text-slate-900';

  return {
    rowClass: `${bgClassMap[bg] ?? bgClassMap.white} ${textClass} ${borderClass} ${padMap[row.padding || 'md'] ?? padMap.md}`.trim(),
    rowStyle: styles.join('; '),
    containerClass: `mx-auto px-4 sm:px-6 lg:px-8 ${widthMap[row.width || 'default'] ?? widthMap.default}`.trim(),
    isDark,
  };
}

export function sanitizeInlineHtml(raw: unknown): string {
  const html = typeof raw === 'string' ? raw : '';
  return html
    .replace(/<(script|style|iframe|object|embed)\b[^>]*>[\s\S]*?<\/\1>/gi, '')
    .replace(/\s+on[a-z]+\s*=\s*(?:"[^"]*"|'[^']*'|[^\s>]+)/gi, '')
    .replace(/(href|src)\s*=\s*(["'])\s*javascript:[^"']*\2/gi, '$1=$2#$2')
    .trim();
}

export function formatCopyrightText(raw: unknown, companyName: string): string {
  const year = new Date().getFullYear();
  const tpl = typeof raw === 'string' && raw.trim() !== ''
    ? raw.trim()
    : '© {year} {company}. Wszelkie prawa zastrzeżone.';
  return tpl
    .replace(/\{year\}/g, String(year))
    .replace(/\{company\}/g, companyName || 'bowtieCMS');
}

export interface ResolvedThemeDesign {
  identity: {
    logoUrl: string | null;
    faviconUrl: string | null;
  };
  colors: {
    light: ThemeColorPalette;
    darkMode: ThemeColorPalette & {
      enabled: boolean;
      defaultMode: 'light' | 'dark' | 'system';
    };
  };
  typography: {
    body: ThemeTypographyItem;
    h1: ThemeTypographyItem;
    h2: ThemeTypographyItem;
    h3: ThemeTypographyItem;
    h4: ThemeTypographyItem;
    h5: ThemeTypographyItem;
  };
}

export function resolveThemeDesign(siteMeta: SiteMeta): ResolvedThemeDesign {
  const d = siteMeta.theme_layout?.design;
  const fallbackPrimary = isValidHexColor(siteMeta.primary_color) ? siteMeta.primary_color : '#467099';

  const pickHex = (val: unknown, fallback: string) =>
    isValidHexColor(val) ? val.trim() : fallback;

  const logoCandidate = d?.identity?.logo || (d?.identity?.logoUrl ? d.identity.logoUrl : null) || siteMeta.logo || null;
  const faviconCandidate = d?.identity?.favicon || (d?.identity?.faviconUrl ? d.identity.faviconUrl : null) || null;

  const mergeTypo = (raw: Partial<ThemeTypographyItem> | undefined, def: ThemeTypographyItem): ThemeTypographyItem => {
    const sz = Number(raw?.size);
    const lh = Number(raw?.lineHeight);
    const w = typeof raw?.weight === 'string' && /^(300|400|500|600|700|800)$/.test(raw.weight) ? raw.weight : def.weight;
    return {
      font: typeof raw?.font === 'string' && raw.font.trim() !== '' ? raw.font.trim() : def.font,
      size: Number.isFinite(sz) && sz >= 12 && sz <= 88 ? sz : def.size,
      lineHeight: Number.isFinite(lh) && lh >= 1.0 && lh <= 2.2 ? lh : def.lineHeight,
      weight: w,
    };
  };

  const rawDefaultMode = d?.colors?.darkMode?.defaultMode;
  const defaultMode: 'light' | 'dark' | 'system' =
    rawDefaultMode === 'dark' || rawDefaultMode === 'system' ? rawDefaultMode : 'light';

  return {
    identity: {
      logoUrl: getAssetUrl(logoCandidate),
      faviconUrl: getAssetUrl(faviconCandidate),
    },
    colors: {
      light: {
        primary: pickHex(d?.colors?.light?.primary, fallbackPrimary),
        secondary: pickHex(d?.colors?.light?.secondary, '#0f766e'),
        background: pickHex(d?.colors?.light?.background, '#ffffff'),
        surface: pickHex(d?.colors?.light?.surface, '#f8fafc'),
        text: pickHex(d?.colors?.light?.text, '#0f172a'),
        muted: pickHex(d?.colors?.light?.muted, '#475569'),
      },
      darkMode: {
        enabled: d?.colors?.darkMode?.enabled !== undefined ? Boolean(d.colors.darkMode.enabled) : true,
        defaultMode,
        primary: pickHex(d?.colors?.darkMode?.primary, '#60a5fa'),
        secondary: pickHex(d?.colors?.darkMode?.secondary, '#2dd4bf'),
        background: pickHex(d?.colors?.darkMode?.background, '#0b1120'),
        surface: pickHex(d?.colors?.darkMode?.surface, '#111827'),
        text: pickHex(d?.colors?.darkMode?.text, '#f8fafc'),
        muted: pickHex(d?.colors?.darkMode?.muted, '#94a3b8'),
      },
    },
    typography: {
      body: mergeTypo(d?.typography?.body, { font: 'Inter', size: 16, lineHeight: 1.65, weight: '400' }),
      h1: mergeTypo(d?.typography?.h1, { font: 'inherit', size: 42, lineHeight: 1.15, weight: '700' }),
      h2: mergeTypo(d?.typography?.h2, { font: 'inherit', size: 32, lineHeight: 1.2, weight: '700' }),
      h3: mergeTypo(d?.typography?.h3, { font: 'inherit', size: 24, lineHeight: 1.25, weight: '700' }),
      h4: mergeTypo(d?.typography?.h4, { font: 'inherit', size: 20, lineHeight: 1.35, weight: '600' }),
      h5: mergeTypo(d?.typography?.h5, { font: 'inherit', size: 18, lineHeight: 1.4, weight: '600' }),
    },
  };
}

export function formatFontFamilyCss(fontName: string, bodyFontFallback?: string): string {
  const clean = (fontName || '').trim();
  const resolved = clean === '' || clean === 'inherit' ? (bodyFontFallback || 'Inter') : clean;
  if (resolved === 'System UI') {
    return 'system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif';
  }
  const safeName = resolved.replace(/["'\\]/g, '');
  return `"${safeName}", system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif`;
}

export function buildGoogleFontsUrl(typography: ResolvedThemeDesign['typography']): string | null {
  const used = new Set<string>();
  for (const key of ['body', 'h1', 'h2', 'h3', 'h4', 'h5'] as const) {
    const f = typography[key].font;
    if (f && f !== 'inherit' && f !== 'System UI') {
      used.add(f);
    }
  }
  if (used.size === 0) return null;
  const families = Array.from(used)
    .map((f) => `family=${encodeURIComponent(f)}:wght@300;400;500;600;700;800`)
    .join('&');
  return `https://fonts.googleapis.com/css2?${families}&display=swap`;
}
