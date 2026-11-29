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

export interface HeroSectionData {
  heading: string;
  subheading?: string;
  ctaText?: string;
  ctaLink?: string;
  image?: CockpitAsset | string | null;
}

export interface TextSectionData {
  content: string;
}

export interface RawLayoutSection {
  component: string;
  settings?: Record<string, unknown>;
  data?: Record<string, unknown>;
}

export type PageSection =
  | { component: 'hero'; settings: HeroSectionData }
  | { component: 'text'; settings: TextSectionData }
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

let cachedSiteMeta: Promise<SiteMeta> | null = null;
const collectionCache = new Map<string, Promise<unknown[]>>();

/**
 * Pobiera metadane witryny wygenerowane podczas instalacji Kickstart (site-meta.php).
 */
export async function fetchSiteMeta(): Promise<SiteMeta> {
  if (cachedSiteMeta) {
    return cachedSiteMeta;
  }

  cachedSiteMeta = (async () => {
    const metaUrl = getEnv('BOWTIE_META_URL');
    if (metaUrl === '') {
      console.warn('[bowtieCMS] Brak zmiennej BOWTIE_META_URL — uzywam domyslnych metadanych.');
      return DEFAULT_SITE_META;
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

  return cachedSiteMeta;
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
  const existing = collectionCache.get(cacheKey);
  if (existing) {
    return existing as Promise<T[]>;
  }

  const requestPromise = (async () => {
    const apiUrl = getEnv('COCKPIT_API_URL').replace(/\/+$/, '');
    if (apiUrl === '') {
      console.warn(`[bowtieCMS] Brak zmiennej COCKPIT_API_URL — pomijam pobieranie kolekcji "${model}".`);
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

  collectionCache.set(cacheKey, requestPromise);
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
    return rawPath.startsWith('/') ? rawPath : `/${rawPath}`;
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
