import assert from 'node:assert/strict';
import test from 'node:test';
import { deduplicateNavigation, headerNavigation, resolvePageUrl, withoutHeaderContactLinks } from '../src/navigation.ts';

test('legacy service links resolve to canonical service routes', () => {
  for (const [slug, path] of [
    ['data-destruction', 'secure-data-destruction'],
    ['it-asset-buyback', 'itad-and-asset-buyback'],
    ['it-asset-disposition', 'itad-and-asset-buyback'],
    ['epr-compliance', 'epr-documentation'],
    ['rare-earth-recovery', 'rare-earth-minerals'],
  ]) {
    assert.equal(resolvePageUrl(slug), `/services/${path}/`);
  }
});

test('configured links take precedence and fallback links preserve a WordPress subdirectory', () => {
  assert.equal(resolvePageUrl('epr-compliance', { 'epr-documentation': 'https://example.test/custom-epr/' }), 'https://example.test/custom-epr/');
  assert.equal(resolvePageUrl('education', {}, 'https://example.test/VanRegen'), 'https://example.test/VanRegen/industries/education-institutions/');
  assert.equal(resolvePageUrl('home', {}, 'https://example.test/VanRegen/'), 'https://example.test/VanRegen/');
});

test('Education aliases collapse to one canonical link regardless of record order', () => {
  const base = 'https://example.test/VanRegen/';
  const canonical = `${base}industries/education-institutions/`;
  const legacy = { title: 'Education & Institutions', url: `${base}industries/education/` };
  const current = { title: 'Education & Institutions', url: canonical };
  for (const items of [[legacy, current], [current, legacy]]) {
    const result = deduplicateNavigation(items, base, canonical);
    assert.equal(result.length, 1);
    assert.equal(result[0].url, canonical);
  }
});

test('navigation handles relative duplicates without conflating case-sensitive routes', () => {
  const items = [
    { title: 'Services', url: '/services/' },
    { title: 'Service overview', url: 'https://example.test/services' },
    { title: 'Uppercase resource', url: '/Guide/' },
    { title: 'Lowercase resource', url: '/guide/' },
    { title: 'External education', url: 'https://elsewhere.test/industries/education/' },
  ];
  assert.deepEqual(
    deduplicateNavigation(items, 'https://example.test/', 'https://example.test/industries/education-institutions/').map((item) => item.title),
    ['Services', 'Uppercase resource', 'Lowercase resource', 'External education'],
  );
});

test('header hides contact and pickup routes including nested and legacy links without mutating footer data', () => {
  const base = 'https://example.test/VanRegen/';
  const items = [
    { title: 'Contact us', url: `${base}contact-us/` },
    { title: 'Pickup', url: `${base}request-a-pickup/?source=nav` },
    { title: 'About', url: `${base}about-us/`, children: [
      { title: 'Contact', url: `${base}contact/` },
      { title: 'External', url: 'https://other.test/contact/' },
    ] },
  ];
  const result = withoutHeaderContactLinks(items, base, [`${base}contact/`, `${base}request-a-pickup/`]);
  assert.deepEqual(result.map((item) => item.title), ['About']);
  assert.deepEqual(result[0].children.map((item) => item.title), ['External']);
  assert.equal(items.length, 3);
  assert.equal(items[2].children.length, 2);
  const plain = [{ url: `${base}?page_id=12` }, { url: `${base}?page_id=34` }];
  assert.deepEqual(withoutHeaderContactLinks(plain, base, [`${base}?page_id=12`]), [plain[1]]);
});

test('header adds one canonical Contact link even when managed links are missing or duplicated', () => {
  const base = 'https://example.test/VanRegen/';
  const contact = { id: 'header-contact', title: 'Contact', url: `${base}contact/` };
  const urls = [contact.url, `${base}request-a-pickup/`];
  for (const items of [
    [{ id: 'home', title: 'Home', url: base }],
    [{ id: 'legacy', title: 'Contact us', url: `${base}contact-us/` }, { id: 'pickup', title: 'Pickup', url: urls[1] }],
  ]) {
    const result = headerNavigation(items, base, urls, contact);
    assert.deepEqual(result.filter((item) => item.title === 'Contact'), [contact]);
    assert.equal(result.some((item) => item.title === 'Pickup'), false);
  }
});
