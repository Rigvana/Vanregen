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
npm.cmd run build
```

The theme loads production assets from `assets/dist`.

For a standalone frontend preview:

```powershell
npm.cmd run dev -- --host 127.0.0.1
```

WordPress REST content and inquiry submission require the complete WordPress site to be installed and active.

## Updating WordPress content

- Edit page copy, titles, and descriptions under **Pages**.
- Manage frontend copy with each page's **Van Regen Frontend Copy** fields.
- Add published projects under **Projects**.
- Set a project featured image for its card and use **Project Photos** for its gallery.
- Manage the separate Projects page gallery and section copy under **Pages > Projects**.
- Configure page, service, project, and post SEO under their **SEO Settings** boxes.
- Set global SEO defaults and Organization details under **Settings > Van Regen SEO**.
- Configure SMTP and the notification recipient under **Settings > Van Regen SMTP**.
- Set the logo under **Appearance > Customize > Site Identity**. The bundled copper-toned logo is used when no custom logo is configured.

The layout and interactive calculator remain theme-controlled rather than WordPress-editable content.

## Hero media

Each Page, Service, Project, and Post has a **Hero Media** box.

- Choose an image or video from the WordPress Media Library for that record only.
- Hero video URLs are included in the initial page configuration for faster playback. Use web-optimized MP4 files with streaming metadata at the beginning.
- Home and individual Service heroes display animated artwork.
- The saved media is not deleted when the animated hero is used.
- The home hero includes interactive 3D devices and a growing banyan scene.
- Reduced-motion preferences display the completed scene.
- Service heroes use local Three.js artwork and reuse circuit board, hard drive, and smartphone models where appropriate.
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

## 3D assets

The theme uses local and third-party assets included under:

- `wp-content/themes/vanregen/assets/models`
- `wp-content/themes/vanregen/assets/images`
- `wp-content/themes/vanregen/src/media`

Included 3D sources include Poly Haven, Mint, Grab3D, and Innerscene models used under their supplied licenses. Procedural geometry remains available as a fallback.

## Testing

With local WordPress configured, run the inquiry attachment validation checks with:

```powershell
php wp-content\plugins\vanregen-content\tests\inquiry-attachments.php
```

### Local URL checks

- Home: `http://localhost/`
- Social Impact: `http://localhost/social-impact/`
- Rare Earth Minerals: `http://localhost/capabilities/rare-earth-minerals/`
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
