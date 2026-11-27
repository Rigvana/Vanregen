# Social Impact Hero Gallery Implementation

## Overview
Added a comprehensive admin interface for managing the Social Impact page hero section with support for both photos and videos that display in a carousel.

## Backend Components

### Admin Meta Box
**Location:** `wp-content/plugins/vanregen-content/vanregen-content.php`

#### Functions:
1. **`vanregen_add_social_impact_hero_gallery_box($post)`**
   - Adds the meta box to the Social Impact page (only when `post_name === 'social-impact'`)
   - Registered via `add_meta_boxes_page` hook

2. **`vanregen_render_social_impact_hero_gallery_box($post)`**
   - Renders the admin interface with:
     - Description of the feature
     - Three buttons:
       - "Add photos" - Opens WordPress media picker for images
       - "Add video URL" - Prompts for video URL input
       - "Clear all" - Removes all gallery items
     - Preview of added media with remove buttons for each item

3. **`vanregen_save_social_impact_hero_gallery($post_id)`**
   - Saves the gallery data to `vanregen_hero_gallery` post meta
   - Verifies nonce and user permissions
   - Sanitizes data via `vanregen_sanitize_hero_gallery()`
   - Only applies to Social Impact page

### Sanitization
**Function:** `vanregen_sanitize_hero_gallery($value)`
- Accepts JSON string or array
- Validates each item has:
  - `type`: 'photo' or 'video'
  - `url`: valid URL (sanitized with `esc_url_raw()`)
  - `alt`: optional alt text
- Returns array of validated items

### JavaScript Handlers
**Location:** Inline in `vanregen_enqueue_hero_media_picker()` via `wp_add_inline_script()`

#### Event Handlers:
1. **`.vanregen-add-gallery-photo`** - Opens media picker for photos
   - Supports multiple selection
   - Converts to `{ type: 'photo', url, alt }` format
   - Updates preview in real-time

2. **`.vanregen-add-gallery-video`** - Prompts for video URL
   - Accepts YouTube, Vimeo, or direct MP4 URLs
   - Converts to `{ type: 'video', url, alt: '' }` format
   - Updates preview in real-time

3. **`.vanregen-remove-gallery-item`** - Removes individual items
   - Removes item at specified index
   - Updates hidden input field
   - Refreshes preview

4. **`.vanregen-clear-social-impact-gallery`** - Clears all items
   - Resets gallery to empty array
   - Clears preview

#### Helper Function:
**`vanregen_update_hero_gallery_preview(preview, items)`**
- Updates the admin preview display
- Photos: Shows thumbnail with remove button
- Videos: Shows video placeholder with remove button

## Frontend Components

### Media Carousel
**Location:** `wp-content/themes/vanregen/src/App.tsx`

#### Type Definition:
```typescript
type MediaItem = { type: 'photo' | 'video'; url: string; alt?: string };
```

#### Component: `MediaCarousel({ title, media })`
Features:
- Smooth carousel/slideshow with keyboard navigation
- Touch/swipe support for mobile devices
- Previous/Next buttons and counter display
- Responsive image loading (eager for first, lazy for others)
- Full accessibility (ARIA labels, keyboard shortcuts)

Keyboard Controls:
- Arrow Left/Right: Navigate slides
- Slide counter displays current position

Touch Controls:
- Swipe left: Next slide
- Swipe right: Previous slide

### Integration
The gallery is displayed on the Social Impact page when:
- Page slug is 'social-impact'
- `vanregen_hero_gallery` meta contains valid items
- Renders before the hero content (title, description)

Data Flow:
1. Admin saves gallery via meta box
2. Data stored in `vanregen_hero_gallery` post meta
3. REST API retrieves `page.meta.vanregen_hero_gallery`
4. React App parses and validates items
5. `MediaCarousel` renders carousel for valid items

## Data Storage

### Meta Key: `vanregen_hero_gallery`
**Post Type:** page
**Post Slug:** social-impact

**Data Structure:**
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

## Admin User Interface

### Location
WordPress Admin → Pages → Social Impact → "Hero Media Gallery" meta box

### Workflow
1. Click "Add photos" to select images from Media Library
2. Click "Add video URL" to paste video URLs
3. Preview shows all added items
4. Click "×" on any item to remove it
5. Click "Clear all" to reset the gallery
6. Click "Publish" or "Update" to save

### Supported Media
- **Photos:** All image formats supported by WordPress (JPG, PNG, GIF, WebP, etc.)
- **Videos:** MP4 files, YouTube URLs, Vimeo URLs, or any direct video URL

## Frontend User Experience

### Display
- Carousel automatically displays on Social Impact page hero
- Large, full-width media viewer
- Navigation controls for switching between items
- Touch/swipe support on mobile devices
- Keyboard navigation on desktop

### Accessibility
- Proper ARIA labels and roles
- Keyboard navigable (Arrow keys)
- Screen reader friendly
- Lazy loading for performance

## Validation

### Admin-side:
- Nonce verification
- User capability check (edit_post)
- Post type and slug verification
- URL validation with `esc_url_raw()`
- Type validation (photo|video only)

### Frontend-side:
- Type checking before rendering
- URL presence validation
- Fallback to empty gallery if meta is invalid

## Browser Compatibility

- Modern browsers with ES6 support
- Touch events for mobile
- CSS transforms for smooth carousel animation
- Video tag with MP4 source support
- Lazy loading support via loading attribute

## Performance Considerations

- Images use lazy loading (except first)
- Videos preload only metadata
- Smooth CSS transform transitions
- Efficient re-renders in React
- Minimal JavaScript overhead

## Future Enhancements

Possible improvements:
- Video thumbnail generation
- Drag-to-reorder gallery items
- Crop/rotate image options
- Video autoplay settings
- Transition effect options
- Full-screen mode
- Lightbox/modal view
