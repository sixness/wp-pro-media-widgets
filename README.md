# WP Pro Media Widgets for Elementor

Elementor widgets by **WP Pro Design**. Requires Elementor (free is enough), WordPress 6.0+ and PHP 7.4+.

## Widgets

### Justified Media Carousel
Images and videos (Vimeo, YouTube, MP4) at one equal height, each item as wide as its own aspect ratio.
- **Infinite loop**, arrows, dots, mouse drag, swipe, keyboard, autoplay (pauses on hover / off-screen).
- Videos autoplay muted with no controls on every device, and load only when near the screen.
- Item height and spacing per device; **stretch to the screen edge** while the first item lines up with your content; wide items shrink on narrow screens instead of being cropped.
- Arrow icons: built-in styles, the Elementor icon library or your own SVG. Colours for normal / hover / current, sizes and spacing for arrows and dots.

### Media Box
One image or video in a box you size freely.
- **Width, height and aspect ratio** (1:1, 4:3, 3:4, 3:2, 2:3, 4:5, 5:4, 16:9, 9:16, 21:9 or custom) **per breakpoint**; cover / contain / stretch and focus point.
- Video: **autoplay**, **play on mouse over** or **play on click** (in the box or a lightbox), with a custom play icon.
- **Link** or **lightbox** (the media itself, or another video).
- **No video? Show the cover image** — when the video (e.g. from a custom field) is empty, the box can show the cover image instead of nothing.
- **Custom fields**: image, video, cover image and link can come from ACF, JetEngine, Meta Box, Pods, plain post meta or an ACF options page — from the current post (single template or loop item) or a given post ID.

### Thumbnail Gallery Carousel
One large image at a time with a row of thumbnails under it — e.g. a room gallery.
- **Slide** or **fade**, loop, autoplay, drag / swipe, keyboard; large image ratio per device.
- **Arrows**: always / on hover / **float (follows the mouse)** / hidden; built-in icons, the Elementor icon library or **your own SVG**; colours, background, size and position.
- **Thumbnails**: size and ratio per device, faded until selected, current border; the row scrolls with arrows when it overflows.
- **Images** from a gallery, a dynamic tag (ACF Gallery) or a **custom field** of the current post (page, single template or loop item), a given post or an options page.
- Lightbox with previous / next.

### Masonry Gallery
Photos at their own ratio with YouTube, Vimeo or MP4 videos between them: filter buttons, full-width rows, captions, and one lightbox for photos and videos. Players load only when a visitor presses play.

### Timeline Slider
Slides with an image or video and text, moved by a timeline — a day at the hotel, or the steps of a process.
- **Offset** none / left / right / both, sized per side and per device: the neighbouring slide shows at the edge and can be clicked.
- **Image or video** (YouTube, Vimeo, MP4, Media Library): plays by itself, muted, on the current slide — or on click in a lightbox.
- **Dynamic tags** on every slide field; works in pages, single templates and loop items.
- Timeline labels (times, numbers or step names), infinite loop, autoplay, drag / swipe, keyboard.
- **Arrows**: always / on hover / hidden; built-in icons, the Elementor icon library or **your own SVG**; colours, background, border, size and position.
- Image left or right, width and height per device, image above the text on mobile (or tablet too).

### Scroll Scenes
A full-screen background that stays in place while the scenes scroll over it. Each scene has its own image or video (YouTube, Vimeo, MP4, Media Library) and is an Elementor container for any widgets. Background change: fade with the scroll, fade by itself, wipe or none. Needs Elementor's Container and Nested Elements (on by default).

### Animated Menu
A menu button that opens your WordPress menu with an animation — fullscreen overlay, circle expanding from the button, side drawer, bottom sheet, drop-down, curtain or blur zoom.
- The hamburger lines morph into an **X**, an X with a spin, an **arrow** or one line; optional "Menu" / "Close" text.
- Items come in one by one (from below, side, fade or rising from a mask); hover line, move or fade-others.
- Sub-menus as an accordion, text and a button under the menu.
- Works in sticky headers, locks page scroll, Esc / focus trap / ARIA, "Keep open in the editor".

Updates come from GitHub Releases: "Update now" appears on the Plugins page.

## Install

1. Download `wp-pro-media-widgets.zip` from the [latest release](https://github.com/sixness/wp-pro-media-widgets/releases/latest).
2. WordPress admin → **Plugins → Add New → Upload Plugin** → choose the zip → **Install Now** → **Activate**.
3. In Elementor, find the widgets in the **WP Pro** category.

Full settings reference: [readme.txt](readme.txt).

## The WP Pro Widgets page
wp-admin › **WP Pro Widgets** lists every widget with an on/off switch (off = not offered in the Elementor panel, pages that use it keep it), a preview page with ready styles, and a link to the guide. Cards and categories are in `includes/dashboard.php`, sample content and styles in `includes/preview.php`, pictures in `assets/img/thumbs/{slug}-{style}.webp` (640 × 420).

## Adding a widget

Class in `includes/widgets/class-wppmw-{slug}.php`, CSS in `assets/css/{slug}.css`, JS in `assets/js/{slug}.js`, then add it to `wppmw_widgets()` in `wp-pro-media-widgets.php`. Shared helpers are in `includes/helpers.php`.

## Releasing a new version

1. In `wp-pro-media-widgets.php` bump **both** the `Version:` header and `WPPMW_VERSION` to the same number (and `Last Updated:`).
2. Add a `## X.Y.Z — YYYY-MM-DD` section at the top of `CHANGELOG.md`.
3. Commit to `main` (locally or in GitHub's web editor).

The **Release** workflow then builds `wp-pro-media-widgets.zip`, creates Release `vX.Y.Z` with the changelog notes and attaches the zip. Sites pick it up within ~6 hours, or immediately via **Check for updates** under the plugin name.

## License

GPL-2.0-or-later
