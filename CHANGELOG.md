# Changelog

## 1.16.0 — 2027-01-01
- **Float: the arrow follows the mouse**, now also in Justified Media Carousel (Arrows & dots › Arrow position) and Timeline Slider (Timeline & arrows › Arrows). Click the left half for the previous one, the right half for the next. Links, play buttons, dragging and the keyboard work as before; touch screens show normal arrows. Widgets already on pages don't change.
- **Masonry Gallery**: a video can play by itself in its tile (*Play by itself* on the item): muted, in a loop and only while it is on the screen. A click still opens it with sound. Off for videos already on pages.
- The previews of both, and of Thumbnail Gallery Carousel, have an *Arrow follows the mouse* style.

## 1.15.1 — 2027-01-01
- **Light colours**: new widgets start with dark text on a light background (Timeline Slider, Interactive Map, Animated Menu, play buttons, the lightbox), and so do the WP Pro Widgets pages and previews. Text on a picture stays white on a dark shade: Scroll Scenes, captions on photos and the Glass menu.
- Pages built before keep their colours: on the first visit after the update, the old dark colours are written into those widgets' settings, where they can be changed in Elementor. The lightbox and play buttons without their own colour become light everywhere.
- Interactive Map: new marker shape **Dot with a line to its name**, with the side, colour and line length of the names. On phones only the chosen place shows its name.
- Interactive Map: the notched and double frames are gone; the card is a plain box.
- New sample map in the previews. Previews now use the same starting colours and the same tablet and mobile sizes as a real page.

## 1.14.0 — 2027-01-01
- New: **WP Pro Widgets › Arrows & dots**: one arrow and one dot for the whole site, from 7 arrows and 5 dots or your own SVG. Use it on widgets set to *Site default*, or on every widget.
- Arrow icon and Dot style of each widget start at *Site default*. Until a site arrow or dot is chosen, widgets look as before, and a widget with its own choice keeps it.
- Thumbnail Gallery Carousel has dot styles; Interactive Map has arrow icons. Both carousels: new dots (short lines, squares, diamonds, own icon). The lightbox follows the site's arrow.

## 1.13.1 — 2027-01-01
- Fix: icons from the icon library were missing in the previews on sites that don't use Elementor's inline SVG icons.
- Fix: Timeline Slider › Arrow icon › Arrow in a circle showed two circles, one inside the other.

## 1.13.0 — 2027-01-01
- Details links open the widget's own page on WP Pro (wpprodesign.com/widgets/…).
- Shortcode **[wppmw_demo widget="media-box"]** puts the live demo of a widget on a normal page, and **[wppmw_cards]** lists the widgets as cards. Both are made for the WP Pro guide pages.

## 1.12.0 — 2027-01-01
- New page **WP Pro Widgets** in wp-admin: every widget as a card with a picture, categories, where it is used, an on/off switch and a link to its guide on WP Pro.
- **On/off** decides if a widget is offered in the Elementor panel. Pages that already use a widget keep showing it when it is off.
- **Preview** page for each widget: the real widget with sample photos in ready styles, at desktop, tablet and mobile size, with the settings behind each style.
- Animated Menu: keyboard focus shows by colour, without an outline.

## 1.11.1 — 2027-01-01
- **Scroll Scenes** is now part of the plugin: a full-screen image or video background that stays in place while the scenes scroll over it. Each scene is a container for any widgets. (It was only in a separate 1.10.1 build; pages made with that build keep working.)
- Scroll Scenes: keyboard focus on the pause button shows by colour, without an outline.

## 1.11.0 — 2027-01-01
- Interactive Map: markers can take their name, text, photo and link from a **post** (any post type), so you edit the content in one place. The link is the post's page, a custom field, or none; an empty field hides the button.
- Interactive Map: new marker shape **Circle with a number**, new layout **Text below the map, large image beside** (the photo changes with the marker), a title above the map, a button style with a line under the text, a line above the text, and a switch for the name in capital letters.
- Thumbnail Gallery Carousel: new **Dots** on the large image (size, space, corners and colours; a small bar works too) and a blur behind the arrows.
- Thumbnail Gallery Carousel: a card in a loop grid no longer grows wider than its column.

## 1.10.0 — 2026-12-30
- New widget: **Animated Menu** — a menu button that opens a WordPress menu (Appearance › Menus) with an animation.
  - **Opens as**: fullscreen overlay, circle expanding from the button, side drawer (right or left), bottom sheet (drag down to close on phones), drop-down from the top, curtain (two halves meet) or blur zoom (glass).
  - **Menu button**: the lines turn into an X, an X with a spin, an arrow or one line; 3 lines, 2 lines or 3 with a shorter middle; optional text ("Menu" / "Close") before or after the lines.
  - Menu items come in one by one (from below, from the side, fade, or text rising from a mask) with your own speed and delay; hover effects: line under the text, small move, or the other items fade.
  - Sub-menus open under their parent; text and a button (e.g. phone and "Book now") under the menu.
  - Works inside sticky headers; the page stays still while the menu is open; Esc, keyboard and screen readers supported; "Keep open in the editor" for styling.

## 1.9.0 — 2026-12-27
- New widget: **Masonry Gallery** — photos at their own ratio with YouTube, Vimeo or MP4 videos between them, in the order you set. Rows of one or many photos, full-width rows, captions (under, on mouse over, or only in the lightbox) and filter buttons made from the names you type. Columns end on one line. Videos show a cover; the player loads only when a visitor presses play.
- Lightbox: photos and videos can be in one set, with captions, arrow keys and swipe. YouTube videos no longer risk "Error 153" on sites with a strict referrer policy.

## 1.8.0 — 2026-12-27
- Thumbnail Gallery Carousel: new **Float: follow the mouse** arrows (Content › Arrows) — the arrow takes the place of the mouse pointer over the large image; click the left half for the previous image, the right half for the next. Works with every arrow icon, colour and size. Touch screens show normal arrows at the edges.
- Thumbnail Gallery Carousel: new **Height** per device (Content › Slider), used instead of the ratio — 100 vh makes a full-screen hero carousel.

## 1.7.2 — 2026-12-26
- New widget: **Timeline Slider** — slides with an image or video on one side and text on the other, moved by a timeline (07:00 — 10:00 — 15:00, or step names).
  - **Offset**: none, left, right or both sides, with its own size per side and per device; the previous / next slide shows there and can be clicked. Infinite loop keeps the offset filled.
  - The timeline works like dots: always visible and fixed in place while the slides move.
  - **Image or video** per slide: YouTube, Vimeo, MP4 URL or the Media Library, with a cover. Videos play by themselves (muted, loop, current slide only) or on click in a lightbox with sound.
  - **Dynamic tags** on every slide field, so it works in pages, single templates and loop items; a slide whose fields are all empty is left out, and an empty video shows its cover image.
  - **Arrows**: always, on mouse over or hidden; built-in icons, the icon library or your own SVG for next and previous; size, button size, distance from the edge, corners, and colours for normal / hover.
  - Image side and width, height, space between slides, corner radius; image above the text on mobile, or on tablet and mobile.
  - Small heading, title with a mark (diamond, square, dot or your own icon), text and link; colours and typography for each, and for the timeline.
  - Drag / swipe, keyboard arrows, autoplay.

## 1.6.3 — 2026-12-17
- Fix: swiping the large image of the Thumbnail Gallery Carousel did nothing on phones and tablets (it snapped back); mouse drag was not affected.

## 1.6.2 — 2026-12-17
- Fix: Thumbnail Gallery Carousel in an Elementor container that wraps on mobile (the default) came out too short, so the heading or text under it overlapped the large image and thumbnails on phones.

## 1.6.1 — 2026-12-15
- Fix: on sites with Elementor Pro **Page Transitions**, clicking an image in the Thumbnail Gallery Carousel or Media Box opened the image file instead of the lightbox.

## 1.6.0 — 2026-12-15
- New widget: **Thumbnail Gallery Carousel** — one large image at a time with a row of thumbnails under it (e.g. a room gallery).
  - **Slide** or **Fade** transition, transition time, loop, autoplay, drag / swipe and keyboard arrows.
  - Large image ratio per device (3:2, 4:3, 16:9 … or custom), fill or whole image.
  - **Arrows**: always, on mouse over, or hidden; built-in icons or your own from the icon library or an **uploaded SVG**; size, button size, distance from the edge, colours and background for normal / hover.
  - **Thumbnails**: width and ratio per device, spacing, faded until selected (opacity normal / hover), current-thumbnail border; the row follows the current image and gets arrows when it overflows.
  - **Images from** a gallery, a dynamic tag (e.g. ACF Gallery), or a **custom field** (ACF, Meta Box, JetEngine, Pods, post meta) of the current post — works in pages, single templates and loop items — or of a given post / an options page.
  - Click the large image to open the lightbox with previous / next.
- Lightbox: galleries — previous / next buttons, counter, arrow keys and swipe.

## 1.5.0 — 2026-12-10
- Media Box: new **When there's no video** setting (Content › Media, for videos) — *Show nothing* (default, as before) or *Show the cover image*. Handy when the video comes from a custom field that is empty on some posts: those posts show the cover image (from the Media Library or its own custom field) in the same box, with the same size, ratio, corners and link / lightbox.

## 1.4.2 — 2026-12-04
- Interactive Map: new **Image marker blending** (Style › Markers) — Multiply or Darken blends marker pictures that have a white or light background into the map.

## 1.4.1 — 2026-12-04
- Interactive Map: markers no longer pick up the theme's or Elementor kit's button background, border and padding.

## 1.4.0 — 2026-12-04
- New widget: **Interactive Map** — markers on a map image linked to an info card: click (or hover) a marker and the card shows that place, with previous / next buttons, a counter, swipe on the card and optional autoplay.
- Three marker styles: built-in pin with an icon, colours for normal / selected, size, selected size and hover effect (lift, grow, shadow) — or your own marker images.
- Info card: notched double frame, double frame or plain box; label, name, image, divider image, text and button, each styled.
- In the Elementor editor, drag a marker to move it; Alt (Option) + click on the map adds a marker there.

## 1.3.1 — 2026-12-03
- Media Box: new **Clicking again** setting for videos that play on click in the box — *Stops and goes back to the cover* (default), *Pauses / resumes*, or *Uses the player's own controls* (the old behaviour). Before, once a YouTube/Vimeo video was playing, the player took every click so the box could not be stopped.
- Media Box: a non-looping video set to "Stops" returns to the cover when it ends.

## 1.3.0 — 2026-11-27
- Updates from GitHub Releases: "Update now" appears on the Plugins page, plus a "Check for updates" link under the plugin name.

## 1.2.1 — 2026-11-27
- Justified Media Carousel: infinite loop — endless in both directions, with arrows, dots, dragging, swiping and autoplay (no jump back to the start).
- Justified Media Carousel: arrows and dots no longer shift when the mouse is over an arrow.

## 1.2.0 — 2026-11-27
- New widget: **Media Box** — one image or video in a box sized by width, height or aspect ratio, per breakpoint; autoplay, play on hover or play on click (in the box or a lightbox) with a custom play icon; link or lightbox; image, video, cover and link from custom fields (ACF, JetEngine, Meta Box, Pods, post meta, ACF options).
- Shared lightbox.

## 1.1.0 — 2026-11-27
- Now **WP Pro Media Widgets for Elementor**, a plugin for several widgets (slug `wp-pro-media-widgets`), replacing "WP Pro – Justified Media Carousel". Existing carousels keep working.
- Justified Media Carousel: YouTube videos, Stretch to screen edge, shrink wide items instead of cropping, autoplay, arrow icon choice (built-in, icon library or SVG upload), arrow and dot colours for normal / hover / current, sizes and spacing, dot style.

## 1.0.0 — 2026-11-27
- First release, as "WP Pro – Justified Media Carousel".
