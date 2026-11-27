# Social Impact Hero Gallery - Quick Start Guide

## ✅ Implementation Complete

The Social Impact page hero section now supports multiple photos and videos in a carousel format!

## How to Use

### Admin Panel

1. **Navigate to Social Impact Page**
   - Go to WordPress Admin → Pages
   - Click "Edit" on the "Social Impact" page

2. **Find the Hero Media Gallery Box**
   - Scroll down to find the "Hero Media Gallery" meta box
   - This box only appears on the Social Impact page

3. **Add Photos**
   - Click "Add photos" button
   - Select one or more images from the Media Library
   - Or upload new images directly
   - Photos will appear in the preview below

4. **Add Videos**
   - Click "Add video URL" button
   - Enter a video URL (supports):
     - Direct MP4 files (e.g., `https://example.com/video.mp4`)
     - YouTube URLs
     - Vimeo URLs
   - Videos will appear as placeholder boxes in the preview

5. **Remove Items**
   - Hover over any item in the preview
   - Click the "×" button to remove it

6. **Clear Everything**
   - Click "Clear all" to remove all items at once

7. **Save**
   - Click "Publish" or "Update" to save your changes

### Frontend Display

The hero carousel will automatically display on the Social Impact page with:
- Full-width media viewer
- Previous/Next navigation buttons
- Item counter (e.g., "2 / 5")
- Touch/swipe support on mobile
- Keyboard navigation on desktop

**Navigation:**
- Click Previous/Next buttons
- Use Arrow keys on keyboard
- Swipe on mobile devices
- Each photo and video rotates through smoothly

## Data Structure

Gallery items are stored as an array of objects:

```json
[
  {
    "type": "photo",
    "url": "https://example.com/image1.jpg",
    "alt": "Team working on recycling"
  },
  {
    "type": "video",
    "url": "https://example.com/video.mp4",
    "alt": ""
  }
]
```

## Supported Media Types

✅ **Photos**
- JPG, PNG, GIF, WebP
- Any image format WordPress supports
- Recommended: 1920x1080 or larger for best quality

✅ **Videos**
- MP4 files
- YouTube URLs
- Vimeo URLs
- Direct video links

## Tips

📝 **Alt Text**
- Photos: Alt text is automatically captured from Media Library
- Videos: Alt text is optional (can be left blank)

🎬 **Video Best Practices**
- Use MP4 format for best browser compatibility
- Optimize file size for faster loading
- Keep videos under 30 seconds for carousel display
- YouTube/Vimeo URLs will embed as iframes

📸 **Photo Best Practices**
- Use high-resolution images (1920x1080 minimum)
- Compress images to reduce file size
- Maintain consistent aspect ratios for better carousel display
- Use meaningful alt text for accessibility

⚡ **Performance**
- Photos load lazily (except first item)
- Videos preload metadata only (not full download)
- Smooth CSS transitions for carousel animation
- Minimal JavaScript overhead

## Troubleshooting

**Gallery not showing?**
- Make sure you're on the Social Impact page (slug: social-impact)
- Save the page after adding items
- Refresh the front-end page (browser cache might be old)

**Videos not playing?**
- Check that the URL is correct and accessible
- For direct MP4 links, ensure CORS headers are set properly
- YouTube/Vimeo may have embedding restrictions

**Items disappeared after saving?**
- Check browser console for JavaScript errors
- Verify that the JSON data is valid
- Try using the Media Library method instead of URL input

**Preview not updating?**
- Refresh the browser
- Try a different browser to rule out cache issues
- Check that JSON is valid in the hidden input field

## Browser Support

✅ Works on:
- Chrome 60+
- Firefox 55+
- Safari 11+
- Edge 79+
- Mobile browsers (iOS Safari, Chrome Mobile)

## Code Files

**Backend:**
- `wp-content/plugins/vanregen-content/vanregen-content.php`
  - Admin meta box functions
  - Sanitization logic
  - Save callbacks
  - JavaScript handlers

**Frontend:**
- `wp-content/themes/vanregen/src/App.tsx`
  - `MediaItem` type definition
  - `MediaCarousel` component
  - Gallery data population
  - Integration with Social Impact page

## Keyboard Shortcuts

| Key | Action |
|-----|--------|
| **←** | Previous media |
| **→** | Next media |
| **Space** | Focus carousel (accessibility) |

## Accessibility

✅ Features:
- ARIA labels and roles
- Keyboard navigation
- Screen reader friendly
- Alt text support for images
- Proper semantic HTML

## REST API

The gallery data is accessible via WordPress REST API:

**Endpoint:** `/wp-json/wp/v2/pages?slug=social-impact`

**Response includes:**
```json
{
  "meta": {
    "vanregen_hero_gallery": [
      {
        "type": "photo|video",
        "url": "https://...",
        "alt": "Description"
      }
    ]
  }
}
```

## Admin Capabilities Required

Only users with the following capabilities can edit the gallery:
- `edit_post` - For the Social Impact page

Typically available to:
- Administrators
- Editors
- Authors (of the Social Impact page)

## Future Enhancements

Potential additions:
- Drag-to-reorder functionality
- Image cropping/rotation
- Video thumbnail customization
- Autoplay configuration
- Transition animation options
- Full-screen mode
- Lightbox/modal viewer
- Caption overlays
- Background positioning control

---

**Need help?** Check the main documentation: `SOCIAL_IMPACT_HERO_GALLERY.md`
