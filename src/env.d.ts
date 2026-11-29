/// <reference types="astro/client" />

interface ImportMetaEnv {
  readonly COCKPIT_API_URL?: string;
  readonly COCKPIT_API_KEY?: string;
  readonly COCKPIT_ASSET_URL?: string;
  readonly BOWTIE_META_URL?: string;
}

interface ImportMeta {
  readonly env: ImportMetaEnv;
}
