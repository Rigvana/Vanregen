# Van Regen

Van Regen is a local WordPress website with a React and TypeScript frontend bundled into the custom **Van Regen** theme.

## Local setup

1. Start Apache and MySQL in XAMPP.
2. Open `http://localhost/VanRegen/wp-admin/setup-config.php`.
3. Connect WordPress with:
   - Database: `vanregen_wp`
   - Username: `root`
   - Password: blank by default
   - Database host: `localhost`
   - Table prefix: `wp_`
4. Complete the WordPress installation and create an administrator account.
5. Activate **Van Regen Content** under **Plugins**, then activate **Van Regen** under **Appearance > Themes**.
6. Set **Settings > Permalinks** to **Post name** and save.
7. Configure **Settings > Van Regen SMTP** and send a test email.
8. Confirm that contact and quote submissions appear under **Website Inquiries**.

## Frontend build

Run commands from `wp-content/themes/vanregen`:

```powershell
npm.cmd install
npm.cmd run typecheck
npm.cmd test
npm.cmd run build
```

The theme loads production assets from `assets/dist`.
The frontend regression tests use Node's built-in TypeScript support (Node 22.18+ or 24).
Poppins is loaded for the website, WordPress administration and login screens.

For a WordPress-backed frontend development preview:

```powershell
npm.cmd run dev -- --host 127.0.0.1
```

The development server reads the same route-specific configuration as the live WordPress page, including its content API, navigation and hero media. WordPress must be running (default `http://localhost/`). Set `VANREGEN_WORDPRESS_URL` in the theme's local Vite environment when WordPress uses another base URL or subdirectory. Preview navigation uses WordPress's canonical links. An unavailable backend shows an explicit retry message instead of unrelated static content.

## Updating WordPress content

- Edit page copy, titles, and descriptions under **Pages**.
- Edit service titles, summaries and body content under **Services**. Service detail pages and overview cards use published WordPress content. Older detailed templates are fallback-only when WordPress configuration is absent; the normal development preview loads the actual WordPress configuration.
- ITAD & Asset Buyback and Secure Data Destruction retain the videos configured on their original service records through a one-time migration to their canonical records. Existing canonical hero settings, including explicitly cleared fields, are not overwritten.
- The Industries overview displays clickable cards for published child pages of **Pages > Industries**, using their titles, summaries and permalinks. The existing coverage list becomes the card grid without duplicating its entries; surrounding editor content is preserved.
- Blog and FAQs pages live under **Resources** at `/resources/blog/` and `/resources/faqs/`. The resource-path repair moves existing legacy pages without replacing their IDs, content, or metadata; existing canonical pages are left unchanged.
- Manage blog articles under **Posts**; their public URLs use `/resources/blog/{slug}/`.
- Manage frontend copy with each page's **Van Regen Frontend Copy** fields.
- Edit pickup form headings, contact details and privacy text on **Pages > Request a Pickup**. The frontend reads this canonical page, not the legacy quote page.
- Contact and pickup pages correct the legacy address spelling "Plant Gat" to "Plant Gate" in saved page text and form details without changing saved footer content.
- Footer address, primary phone and primary email follow the shared content API's contact settings.
- Global brand, top-bar labels, footer statement, closing call-to-action and credit use the Home page's frontend-copy fields. Explicitly cleared optional fields stay blank.
- The header has no top-bar call-to-action or corresponding frontend-copy setting. Contact and pickup links are omitted from header navigation, including dropdowns; footer links remain unchanged. A one-time migration also unpublishes existing primary Contact links without deleting the Contact page.
- Home hero buttons, trust text, introduction, service directory and published-project section use their existing editor fields. The Services overview heading also follows its editor field; page-copy fields no longer replace explicitly blank saved text with template defaults.
- Footer contacts include all configured phone numbers and emails, without hardcoded secondary contacts. WhatsApp follows the configured social URL; removing social links removes their footer entries.
- Footer company/resources links follow managed navigation, including renamed labels and new-tab settings. Legal links appear only when their WordPress pages are published.
- Add published projects under **Projects**.
- Set a project featured image for its card and use **Project Photos** for its gallery.
- Project gallery upload URLs saved with `localhost` are served using the current WordPress uploads URL, so migrated photos remain accessible on other devices.
- Manage the separate Projects page gallery and section copy under **Pages > Projects**.
- Configure page, service, project, and post SEO under their **SEO Settings** boxes.
- Set global SEO defaults and Organization details under **Settings > Van Regen SEO**.
- Configure SMTP and the notification recipient under **Settings > Van Regen SMTP**.
- Set the logo under **Appearance > Customize > Site Identity**. The bundled copper-toned logo is used when no custom logo is configured.

The layout and interactive calculator remain theme-controlled rather than WordPress-editable content.
Service cards and related links use the published service permalink. Legacy fallback routes resolve to the five canonical service pages, including when WordPress is installed in a subdirectory. Education navigation aliases are normalized before duplicate removal, without reordering administrator-managed navigation.
Content loading failures show a retry action rather than an editor placeholder. Pickup submission remains disabled until service choices are available. On mobile, Escape closes the active dropdown first, then the navigation panel, returning keyboard focus to the appropriate toggle.

Starter pages and services are seeded once. Later requests do not recreate records an administrator deletes, and example case studies are no longer auto-published. Existing project records and galleries are preserved. Content-kit migrations log failed writes and do not mark themselves complete on failure. Redirected legacy Contact, Quote, Education and Projects pages are kept as drafts when their canonical destination is published; their existing redirects continue to work.

## Content API

- `GET /wp-json/vanregen/v1/site-content` returns shared site data, navigation and published content.
- Use `page` (minimum 1) and `per_page` (1–200, default 200) to retrieve all records. The response includes `pagination`, `X-WP-Total` and `X-WP-TotalPages`; invalid or out-of-range requests return HTTP 400.
- Titles and navigation labels are plain text. `gallery` is a flat, ordered list of unique media URLs.
- `site.copy` exposes shared frontend copy from the same helper as the initial theme configuration. `site.contact.emails` and `site.contact.phones` include configured contact lists (Organization primary first); existing singular fields remain compatible. `site.legal_navigation` contains only published legal-page links.
- Exported robots directives inherit the site-wide indexing setting unless the item overrides it. The standard WordPress REST sitemap-exclusion meta field is boolean.
- `GET /wp-json/vanregen/v1/site-content/missing` requires an administrator and includes missing fields and unpublished/review statuses.

## Hero media

Each Page, Service, Project, and Post has a **Hero Media** box.

- Choose an image or video from the WordPress Media Library for that record only.
- Hero video URLs are included in the initial page configuration for faster playback. Use web-optimized MP4 files with streaming metadata at the beginning.
- Assigned hero images and videos are displayed without replacing the saved media.
- Service heroes without assigned media use a lightweight static service illustration.
- Reduced-motion preferences disable autoplaying hero videos; configured poster images remain visible.
- Social Impact uses its dedicated mixed-photo/video carousel.
- Project galleries support previous/next controls, arrow keys, and touch swipes.

## Social Impact gallery

Edit **Pages > Social Impact** and use the **Hero Media Gallery** box.

### Add photos

1. Click **Add photos**.
2. Select existing media or upload new images.
3. Click **Add selected photos**.
4. Publish or update the page.

### Add videos

1. Click **Add video URL**.
2. Enter a YouTube, Vimeo, or direct MP4 URL.
3. Publish or update the page.

Supported media:

- Photos: JPG, PNG, GIF, and WebP.
- Videos: YouTube, Vimeo, and direct MP4 files.
- Recommended photo size: 1920 × 1080 or larger.
- Keep direct videos optimized for web delivery.

Gallery items are stored in post meta as `vanregen_hero_gallery`, and exposed through the WordPress REST API.

```json
[
  {
    "type": "photo",
    "url": "https://example.com/image.jpg",
    "alt": "Image description"
  },
  {
    "type": "video",
    "url": "https://example.com/video.mp4",
    "alt": ""
  }
]
```

The hero carousel advances automatically every three seconds without navigation buttons. Keyboard arrows and touch swipes can change slides; automatic advancement pauses while the carousel has keyboard focus or reduced motion is enabled.

## Navigation and services

The sticky header keeps navigation visible on desktop and mobile.

- Home is available from the logo and the header menu.
- The footer uses the configured WordPress menu.
- Published service records appear in the default menu.
- Custom menu children become dropdown links.
- The Services control opens a full fallback submenu containing:
  - Rare Earth Minerals
  - Extended Producer Responsibility Documentation
  - IT Asset Disposition and Buyback Solutions
  - Secure Data Destruction and IT Asset Sanitisation
  - E-Waste Recycling
- Escape, outside click, and link selection close the Services submenu.

## Quote products

On each Service editor, use **Quote Product Options** to add, remove, and order products shown after the service is selected on the Ask a Quote page.

## Inquiries

Contact and quote submissions appear under **Website Inquiries**.

- SMTP delivery can be configured under **Van Regen SMTP**.
- Inquiries remain stored in WordPress if email delivery fails.
- Quote requests and their optional PDF, Word, Excel, JPG, PNG, or WebP attachments (up to 2 MB) are emailed to info@vanregen.in. Authorized users can also download attachments from the saved inquiry; they are not publicly accessible.
- Sent replies are recorded on the inquiry.
- Customer responses arrive in the configured email inbox.
- Pickup submissions require city, pickup address, industry and a data-destruction selection; an optional pickup date must be a valid calendar date. Legacy quote payloads without pickup fields remain supported.

## 3D assets

The theme uses local and third-party assets included under:

- `wp-content/themes/vanregen/assets/models`
- `wp-content/themes/vanregen/assets/images`
- `wp-content/themes/vanregen/src/media`

Included 3D sources include Poly Haven, Mint, Grab3D, and Innerscene models used under their supplied licenses. Procedural geometry remains available as a fallback.

## Testing

Run the standalone resource-path migration and SEO/routing regression tests from the repository root:

```powershell
php wp-content\plugins\vanregen-content\tests\resource-paths.php
php wp-content\themes\vanregen\tests\seo.php
```

The resource-path test intentionally simulates one failed write to verify retry behavior; its error-log message is expected.

With local WordPress configured, run the inquiry attachment validation checks with:

```powershell
php wp-content\plugins\vanregen-content\tests\inquiry-attachments.php
php wp-content\plugins\vanregen-content\tests\content-api.php
```

These WordPress integration tests create temporary draft pages/private inquiries and remove them afterward. The inquiry test intercepts email locally; it does not send SMTP messages. The content API/editor test requires an existing local administrator.

### Local URL checks

- Home: `http://localhost/`
- Social Impact: `http://localhost/social-impact/`
- Rare Earth Minerals: `http://localhost/services/rare-earth-minerals/`
- Blog: `http://localhost/resources/blog/`
- FAQs: `http://localhost/resources/faqs/`
- Contact: `http://localhost/contact/`
- Quote: `http://localhost/contact-quote/`

### Gallery diagnostics

In the browser console:

```javascript
console.log(typeof jQuery === 'function');
console.log(document.querySelector('.vanregen-add-gallery-video') !== null);
console.log(document.querySelector('#vanregen_hero_gallery')?.value);
```

If the gallery does not update:

1. Confirm the plugin is active.
2. Confirm the post slug is `social-impact`.
3. Clear browser cache and refresh.
4. Check the WordPress debug log at `wp-content/debug.log`.
5. Confirm that a direct video URL is publicly accessible.

### Frontend diagnostics

Run the typecheck and build before deployment:

```powershell
npm.cmd run typecheck
npm.cmd run build
```

Check the browser console for 404 asset URLs, REST API errors, or Cross-Origin Resource Sharing failures.

The initial HTML includes the WordPress navigation, homepage hero copy, and project links for visitors and crawlers without JavaScript. Service-page aliases use the published service's canonical URL; noindexed, sitemap-excluded, and non-canonical items are omitted from post sitemaps. Review indexing and canonical overrides in each item's SEO Settings and verify `/robots.txt` and `/wp-sitemap.xml` after deployment.

For the Van Regen brand, the existing website and organization structured data also identify the alternate spelling "Vanregen". Verify the production site in Google Search Console, submit `https://vanregen.in/wp-sitemap.xml`, and use URL Inspection to request a homepage crawl. Google controls indexing and rankings; changes do not guarantee a top position.

Run the focused SEO checks with `php wp-content\themes\vanregen\tests\seo.php` from the repository root.

The WordPress site URL and home URL must match the domain used to access the site. When deployed, update both WordPress URL settings to the production domain.

## Content and compliance notes

Verify regulatory claims, certifications, carbon-impact statements, project outcomes, contact details, and partner claims with the company owner before publishing.

The sustainability estimator is illustrative and must not be treated as an emissions calculation or carbon-credit valuation.
