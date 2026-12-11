const pagePaths: Record<string, string> = {
  home: '/',
  services: '/services/',
  'itad-and-asset-buyback': '/services/itad-and-asset-buyback/',
  'secure-data-destruction': '/services/secure-data-destruction/',
  'e-waste-recycling': '/services/e-waste-recycling/',
  'epr-documentation': '/services/epr-documentation/',
  'rare-earth-minerals': '/services/rare-earth-minerals/',
  industries: '/industries/',
  'it-ites': '/industries/it-ites/',
  'banking-financial-services': '/industries/banking-financial-services/',
  manufacturing: '/industries/manufacturing/',
  'telecom-data-centers': '/industries/telecom-data-centers/',
  'healthcare-pharmaceuticals': '/industries/healthcare-pharmaceuticals/',
  'education-institutions': '/industries/education-institutions/',
  'about-us': '/about-us/',
  leadership: '/about-us/leadership/',
  'our-story': '/about-us/our-story/',
  'compliance-and-authorizations': '/about-us/compliance-and-authorizations/',
  'our-process': '/about-us/our-process/',
  careers: '/about-us/careers/',
  sustainability: '/sustainability/',
  'circular-economy': '/sustainability/circular-economy/',
  'environmental-impact': '/sustainability/environmental-impact/',
  'technology-inclusion': '/sustainability/technology-inclusion/',
  resources: '/resources/',
  guides: '/resources/guides/',
  blog: '/resources/blog/',
  faqs: '/resources/faqs/',
  contact: '/contact/',
  'contact-quote': '/request-a-pickup/',
};

const pageAliases: Record<string, string> = {
  about: 'about-us',
  'itad-asset-buyback': 'itad-and-asset-buyback',
  'it-asset-disposition': 'itad-and-asset-buyback',
  'it-asset-buyback': 'itad-and-asset-buyback',
  'data-destruction': 'secure-data-destruction',
  'epr-compliance': 'epr-documentation',
  'rare-earth-recovery': 'rare-earth-minerals',
  education: 'education-institutions',
  'request-a-pickup': 'contact-quote',
};

export function resolvePageUrl(slug: string, pageUrls: Record<string, string> = {}, siteUrl?: string): string {
  const canonicalSlug = pageAliases[slug] ?? slug;
  const configured = pageUrls[canonicalSlug] ?? pageUrls[slug];
  if (configured) return configured;
  const path = pagePaths[canonicalSlug] ?? `/${canonicalSlug}/`;
  return siteUrl ? new URL(path.slice(1), `${siteUrl.replace(/\/+$/, '')}/`).href : path;
}

export function withoutHeaderContactLinks<T extends { url: string; children?: T[] }>(
  items: T[],
  homeUrl: string,
  contactUrls: string[],
): T[] {
  const targets = [
    ...contactUrls,
    ...['contact/', 'contact-us/', 'contact-quote/', 'request-a-quote/', 'request-a-pickup/'].map((path) => new URL(path, homeUrl).href),
  ].filter((url) => URL.canParse(url, homeUrl)).map((url) => new URL(url, homeUrl));
  const isContact = (url: string) => {
    if (!URL.canParse(url, homeUrl)) return false;
    const candidate = new URL(url, homeUrl);
    return targets.some((target) => candidate.origin === target.origin
      && candidate.pathname.replace(/\/+$/, '') === target.pathname.replace(/\/+$/, '')
      && (!target.search || candidate.search === target.search));
  };
  return items.filter((item) => !isContact(item.url)).map((item) => ({
    ...item,
    ...(item.children ? { children: withoutHeaderContactLinks(item.children, homeUrl, contactUrls) } : {}),
  }));
}

export function headerNavigation<T extends { url: string; children?: T[] }>(
  items: T[],
  homeUrl: string,
  contactUrls: string[],
  contactItem: T,
): T[] {
  return [...withoutHeaderContactLinks(items, homeUrl, contactUrls), contactItem];
}

export function deduplicateNavigation<T extends { title?: string; url?: string }>(
  items: T[],
  homeUrl: string,
  educationUrl: string,
): T[] {
  const seenUrls = new Set<string>();
  const seenTitles = new Set<string>();
  const legacyEducation = new URL('industries/education/', homeUrl);
  return items.map((item) => {
    if (!item.url || !URL.canParse(item.url, homeUrl)) return item;
    const url = new URL(item.url, homeUrl);
    if (url.origin === legacyEducation.origin
      && url.pathname.replace(/\/+$/, '') === legacyEducation.pathname.replace(/\/+$/, '')) {
      return { ...item, url: educationUrl };
    }
    return item;
  }).filter((item) => {
    const title = item.title?.trim().toLowerCase() ?? '';
    const url = item.url && URL.canParse(item.url, homeUrl) ? new URL(item.url, homeUrl) : null;
    if (!url) return false;
    url.pathname = url.pathname.replace(/\/+$/, '') || '/';
    const key = url.href;
    if (seenUrls.has(key) || (title && seenTitles.has(title))) return false;
    seenUrls.add(key);
    if (title) seenTitles.add(title);
    return true;
  });
}
