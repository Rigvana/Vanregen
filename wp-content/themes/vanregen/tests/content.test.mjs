import assert from 'node:assert/strict';
import test from 'node:test';
import { configuredCopy, contactFormAddress, contactValues } from '../src/content.ts';
import { extractWordPressConfig } from '../vite.config.ts';

test('live copy overrides initial settings, including intentional empty values', () => {
  assert.equal(configuredCopy({ brandName: 'Edited name' }, { brandName: 'Old name' }, 'brandName', 'Default'), 'Edited name');
  assert.equal(configuredCopy({ brandTagline: '' }, { brandTagline: 'Old tagline' }, 'brandTagline', 'Default'), '');
  assert.equal(configuredCopy(undefined, { footerCta: 'Contact the team' }, 'footerCta', 'Default'), 'Contact the team');
  assert.equal(configuredCopy({}, {}, 'footerCta', 'Default'), 'Default');
});

test('contact lists retain all configured entries without restoring removed addresses', () => {
  assert.deepEqual(contactValues([' primary@example.test ', 'second@example.test', 'primary@example.test', '']), ['primary@example.test', 'second@example.test']);
  assert.deepEqual(contactValues([], 'removed@example.test'), []);
  assert.deepEqual(contactValues(undefined, 'primary@example.test'), ['primary@example.test']);
  assert.deepEqual(contactValues(undefined), []);
});

test('contact form corrects the legacy Plant Gat spelling without changing other addresses', () => {
  assert.equal(contactFormAddress('Plant Gat No. 182, Patas'), 'Plant Gate No. 182, Patas');
  assert.equal(contactFormAddress('Plant Gate No. 182, Patas'), 'Plant Gate No. 182, Patas');
  assert.equal(contactFormAddress('Plant Gateway, Patas'), 'Plant Gateway, Patas');
});

test('development preview preserves the actual WordPress route and editable configuration', () => {
  const config = { restUrl: 'http://localhost/wp-json/', pageSlug: 'education-institutions', siteCopy: { brandName: 'Text }; inside a value' } };
  const html = `<script id="vanregen-app-js-extra">/* <![CDATA[ */\nvar vanRegenConfig = ${JSON.stringify(config)};\n/* ]]> */</script>`;
  assert.deepEqual(extractWordPressConfig(html), config);
  assert.throws(() => extractWordPressConfig('<html>Site unavailable</html>'), /did not provide/);
  assert.throws(() => extractWordPressConfig('<script id="vanregen-app-js-extra">var vanRegenConfig = {};</script>'), /invalid frontend configuration/);
});
