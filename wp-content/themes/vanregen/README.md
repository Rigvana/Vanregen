# Updating the Van Regen website

Publish changes in WordPress and refresh the WordPress site to see them. The
standalone Vite development page does not load WordPress content.

- **Page copy:** Edit page titles and content in **Pages**. The Home, Services,
  Contact, and Projects pages also have **Van Regen Frontend Copy** fields for
  their editable sections.
- **Hero media:** Each Page, Service, Project, and Post has a **Hero Media**
  box. Choose an image or video from the Media Library for that record only.
  Services and other non-service pages use their own settings; they do not
  inherit another page's video. The Home and individual Service heroes display
  animated artwork instead of their saved images or videos. The saved media is
  not deleted. Home's artwork responds to pointer movement and lets visitors
  select objects with a pointer, touch, or the arrow keys and Enter. Plants
  grow from the devices, followed by roots and a trunk. Branches emerge from
  the trunk's top with leaves growing alongside them, followed by hanging roots,
  as the banyan tree absorbs the devices one by one. The animation loops;
  select the tree to restart it.
  Reduced-motion preferences show the completed scene. Textured bark covers
  the trunk and branches, and varied foliage forms the canopy; the original
  canopy remains available if the foliage model cannot load.
  The home hero includes the [Circuit Board model by Poly Haven](https://polyhaven.com/a/circuit_board),
  [Fern 02 by Poly Haven](https://polyhaven.com/a/fern_02),
  [Anthurium Botany 01 by Poly Haven](https://polyhaven.com/a/anthurium_botany_01),
  [Bark Brown 01 by Poly Haven](https://polyhaven.com/a/bark_brown_01),
  [Modern Smartphone by Mint](https://mint.gg/free-3d-models/modern-smartphone),
  [Hard Drive by Grab3D](https://grab3d.com/models/electronics/hard-drive/),
  and [Banyan Tree by Innerscene](https://www.innerscene.com/tools/library/3d-parts/strangler-fig-banyan-style-tree-with-prop-roots-18-m-0b10f680),
  all licensed under CC0. Service heroes reuse the circuit board, hard drive,
  and smartphone models where relevant, with procedural artwork as a fallback.
- **Projects:** Add, edit, publish, or unpublish entries under **Projects**.
  The Projects page contains two sections: published project records and a
  page-level gallery. Set a Featured Image for each project card and use its
  **Project Photos** box for that project's detail gallery. Manage the separate
  Projects page gallery and section copy on **Pages > Projects**. Photo galleries
  support previous/next buttons, arrow keys, and touch swipes.
- **SEO:** Set global defaults, social accounts, and Organization details
  under **Settings > Van Regen SEO**. Each Page, Service, Project, and Post
  has an **SEO Settings** box for its title, description, canonical URL,
  social preview, indexing directive, and optional XML sitemap exclusion.
  Blank per-record values use the site defaults or generated content. The
  theme supplies canonical, robots, Open Graph, X/Twitter, Organization,
  website, page/article/service, and breadcrumb structured metadata.
- The homepage shows up to four published Services and three published
  Projects; their directory pages show all published records. Draft records
  are not shown on the public site.
- **Logo:** Set the logo under **Appearance > Customize > Site Identity**.
  If no custom logo is set, the supplied copper-toned Van Regen logo is used.
  The theme's accent color is Copper Metallic (`#FDCCA2`).
- **Navigation:** The default menu includes published services automatically.
  To customize it, create a menu under **Appearance > Menus** and assign it to
  **Primary Navigation**. Add service links to that menu explicitly; nested
  menu items become dropdowns. On desktop, hovering or focusing the logo opens
  the header menu and clicking it goes home. On mobile, tapping the logo toggles
  the menu. Home is omitted from the header menu; the footer uses the configured menu.
- **Quote products:** On each Service editor, use the **Quote Product Options**
  repeatable rows to add, remove, and order the products shown after that
  service is selected on the Ask a Quote page.
- **Inquiries:** Contact and quote submissions appear under **Website Inquiries**.
  Configure the notification recipient and SMTP delivery under **Settings >
  Van Regen SMTP**. Inquiry pages show email-delivery status and links for
  replying to the submitter in Gmail or another configured email application.

The layout, some labels, background media, and calculator behavior remain part
of the theme rather than WordPress-editable content. Private inquiries and mail
settings are not displayed publicly.
