import demoPages from '../data/demo-pages.json';
import demoSiteMeta from '../data/demo-site-meta.json';

export interface SiteContact {
  email?: string;
  phone?: string;
  address?: string;
}

export interface SiteMeta {
  company_name: string;
  domain: string;
  logo: string;
  primary_color: string;
  contact: SiteContact;
}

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
      return demoSiteMeta as SiteMeta;
    }

    try {
      const response = await fetch(metaUrl, { headers: buildAuthHeaders() });
      if (!response.ok) {
        console.warn(`[bowtieCMS] Blad pobierania site-meta (${response.status}).`);
        return DEFAULT_SITE_META;
      }

      const data = (await response.json()) as Partial<SiteMeta>;
      const rawColor = typeof data.primary_color === 'string' ? data.primary_color.trim() : '';
      const validColor = /^#[0-9A-Fa-f]{6}$/.test(rawColor) ? rawColor : DEFAULT_SITE_META.primary_color;

      return {
        company_name: data.company_name?.trim() || DEFAULT_SITE_META.company_name,
        domain: data.domain?.trim() || '',
        logo: data.logo?.trim() || '',
        primary_color: validColor,
        contact: {
          email: data.contact?.email?.trim() || '',
          phone: data.contact?.phone?.trim() || '',
          address: data.contact?.address?.trim() || '',
        },
      };
    } catch (error) {
      console.warn('[bowtieCMS] Wyjatek podczas pobierania site-meta:', error);
      return DEFAULT_SITE_META;
    }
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
 * Mapuje ustawienia wygladu z inspektora Gutenberga (kolory, tlo, obraz, nakladka) na klasy i style CSS.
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
