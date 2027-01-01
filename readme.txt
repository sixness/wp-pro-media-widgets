=== WP Pro Media Widgets for Elementor ===
By WP Pro Design. Requires Elementor (free is enough).
Widgets appear in the Elementor panel under "WP Pro".

Widgets
- Justified Media Carousel
- Media Box
- Interactive Map
- Thumbnail Gallery Carousel
- Timeline Slider
- Masonry Gallery
- Animated Menu
- Scroll Scenes

--------------------------------------------------------------------------------
Justified Media Carousel
--------------------------------------------------------------------------------
Images and videos at one equal height; each item is as wide as its own aspect ratio.

Content > Items
- Type: Image | Vimeo video | YouTube video | Video file (MP4)
- Vimeo URL (unlisted links with a hash work too) / YouTube URL (watch, youtu.be, shorts, embed)
- Image / poster: the picture, or the cover shown while a video loads (optional for videos)
- Aspect ratio (optional): empty = the media's own ratio (images and MP4 from the Media Library;
  Vimeo and YouTube read from the provider and cached 30 days; YouTube Shorts = 9:16). E.g. 9:16 to override.
- Link (optional)

Content > Layout
- Item height (desktop / tablet / mobile)
- Space between items (desktop / tablet / mobile; px, em, rem, vw)
- Snap items to: left edge / centre
- Stretch to screen edge: No | Right side | Both sides — the first item stays lined up with the content.
  (A parent section/container with "Overflow: hidden" will clip it.)
- Shrink items wider than the carousel (on by default): on narrow screens wide items get shorter instead
  of being cropped at the sides. Off = every item exactly the same height.
- Side padding inside the track (when not stretched), Image size

Content > Carousel
- Infinite loop (on by default): endless — after the last item comes the first again, in both directions,
  with arrows, dots, dragging, swiping and autoplay. Off = the carousel stops at the first and last item.
- Autoplay, Seconds per item, Pause on hover. Autoplay also stops while the visitor drags/swipes or uses
  the keyboard, when the carousel is off-screen or the tab is hidden, and for visitors who ask for
  reduced motion.

Content > Arrows & dots
- Arrows on/off; Arrow icon: long arrow (thin / bold), short arrow, chevron (thin / bold), triangle,
  arrow in a circle, or Custom.
- Custom: pick any icon from the Elementor icon library, or Upload SVG, for the next arrow. The previous
  arrow can have its own icon; leave it empty to use the next arrow mirrored.
  Uploading SVG needs Elementor > Settings > Advanced > Enable Unfiltered File Uploads.
  One-colour SVGs are recoloured with the arrow colour.
- Dots on/off

Style > Items
- Corner radius

Style > Arrows & dots
- Colour (arrows & dots), Space above arrows & dots, Space between arrows and dots
- Arrows: Icon size (responsive); Colour — Normal / Hover (empty hover colour = fades a little)
- Dots: Dot size, Space between dots (responsive); Dot style (outline with the current one filled, or all
  filled); Colour — Normal / Hover / Current, and size of the current dot

Videos
- Vimeo: background mode — autoplay, muted, loop, no controls, on every device
- YouTube: autoplay, muted, loop, no controls (youtube-nocookie.com). YouTube may show its logo/title
  briefly while starting; Vimeo is cleaner for background-style video.
- MP4: autoplay muted loop playsinline, paused while off-screen
- Videos load only when the carousel is near the screen

--------------------------------------------------------------------------------
Media Box
--------------------------------------------------------------------------------
One image or video in a box you size freely — like Elementor's Image / Video widgets, with more control.

Content > Media
- Type: Image | Video
- Image from: Media Library | Custom field (the Media Library image is the fallback when the field is empty)
- Video from: Media Library | URL (YouTube, Vimeo, MP4) | Custom field
- Cover image (video): Media Library | Custom field; YouTube / Vimeo use their own thumbnail when empty
- When there's no video: Show nothing | Show the cover image (e.g. the video field is empty on some posts —
  those show the cover image in the same box instead)
- Image size, Alt text (empty = the Media Library alt)
- Read custom fields from: Current post (the page, a single template, or a loop item) | A specific post ID |
  Options page (ACF) / site option
  The field can be plain post meta or an ACF / JetEngine / Meta Box / Pods field: an image or file field
  (ID, array or URL), a URL or oEmbed field (YouTube / Vimeo / MP4 URL), or a gallery (the first item is used).
- Elementor Pro dynamic tags also work on the image, video, URL, alt and link controls.

Content > Size (every setting can differ per device / breakpoint)
- Width and Max width (px, %, vw, em, rem)
- Aspect ratio: Media's own, 1:1, 4:3, 3:4, 3:2, 2:3, 4:5, 5:4, 16:9, 9:16, 21:9, Custom (e.g. 5/2 or 1.85)
- Height (px, vh, vw, %, em, rem) — when set, it wins over the ratio
- Alignment; Fill the box: Cover (crop) | Contain (whole) | Stretch; Focus point (which part stays in view)
  YouTube / Vimeo are scaled the same way (Cover crops the player, Contain letterboxes it).

Content > Video playback
- Play: Autoplay (muted, loop) | On mouse over (muted; on touch screens, tap to play) | On click
- On click: plays In the box or In a lightbox; Start muted, Player controls, Loop
- Clicking again (in the box): Stops and goes back to the cover (default) | Pauses / resumes | Uses the player's
  own controls. Stop and pause keep the whole box clickable, so the player's controls are hidden.
- On mouse over: "Back to start when the mouse leaves" (MP4)
- Play icon on/off, icon from the Elementor library or an uploaded SVG
- Videos load only when needed; autoplaying videos pause while off-screen.

Content > Link / lightbox
- On click: Nothing | Open a link | Open in a lightbox (not for "On click" videos, which use the click to play)
- Link from: URL | Custom field (URL, page link or link field) | Current post's page
- Lightbox shows: this media full size, or another video (URL); lightbox background colour
- Lightbox closes with Esc, the × button or a click outside; keyboard focus stays inside while it's open.

Style
- Box: border radius, border, shadow, background (seen with Contain), zoom on hover
- Play icon: icon size, background shape size and roundness, colours for Normal / Hover

Notes
- Uploading SVG icons needs Elementor > Settings > Advanced > Enable Unfiltered File Uploads.
- iPhone/iPad may need a second tap to start a YouTube / Vimeo video with sound (browser rule).

--------------------------------------------------------------------------------
Moving from "WP Pro – Justified Media Carousel" 1.0.0
--------------------------------------------------------------------------------
1. Install and activate WP Pro Media Widgets for Elementor.
2. Deactivate, then delete, WP Pro – Justified Media Carousel. (While both are active this plugin leaves the
   widget to the old one and shows a notice.)
3. Elementor > Tools > Regenerate CSS & Data (the styling class changed from .wpp-jc to .wppmw).
The widget keeps its internal name (wpp-justified-carousel), so existing pages keep all their settings.

--------------------------------------------------------------------------------
Interactive Map
--------------------------------------------------------------------------------
Markers on a map image, linked to an info card: click (or hover) a marker and the card shows that place.

Content > Map: map image, image size, alt text, note on the map ("Illustrative map, not to scale").
Content > Markers
- Each marker: name, small label, marker style (1-3), left/top in %, card image, description, button link and text
- In the editor preview: drag a marker to move it; Alt (Option) + click on the map adds a marker there
- Marker shown first, show on click or mouse over, go through places automatically
- Marker shape: pin, circle with its number, or dot with a line to its name (side per marker)
- Style 1-3: icon in the built-in pin, or your own marker image (+ image when selected)
Content > Info card & layout: card right / left / below / none, column width, max width, gap,
  stack on tablet / mobile, label, name tag, image + ratio, divider image, button text, prev/next, counter.
Style > Markers: size, size when selected, icon size, hover effect (lift, grow, shadow, none),
  selected colours on hover, image marker blending (multiply / darken), speed, pin and icon colours per style (normal / selected), note text.
Style > Info card: background, padding, alignment, label / name / description / counter typography and colours, image border, button, prev/next.

--------------------------------------------------------------------------------
Thumbnail Gallery Carousel
--------------------------------------------------------------------------------
One large image at a time with a row of thumbnails under it (e.g. a room gallery).

Content > Images
- Images from: Gallery (pick images, or a dynamic tag such as an ACF Gallery field) | Custom field
- Custom field: field name of a gallery (ACF, Meta Box, JetEngine, Pods or post meta; IDs, "12,34,56",
  image arrays or one image per meta row), read from the current post (page, single template or loop
  item), a specific post ID, or an ACF options page.
- Large image size, Thumbnail image size
- Click on the large image: Open lightbox (previous / next, counter, arrow keys, swipe) | Nothing

Content > Slider
- Large image ratio per device (3:2, 4:3, 16:9, 21:9, 1:1, 4:5, 3:4, 2:3 or custom), Image fit (fill / whole)
- Height per device, instead of the ratio (vh, px); 100 vh = full-screen hero
- Transition: Slide | Fade, Transition time
- Loop, Autoplay, Seconds per image, Pause on hover. Drag / swipe and keyboard arrows always work.

Content > Arrows
- Arrows on the large image: Always | On mouse over (always on touch screens) | Float | Hidden
- Float: the arrow follows the mouse; click the left half = previous, right half = next. With a mouse the
  lightbox does not open in this mode. Touch screens show normal arrows at the edges.
- Arrow icon: chevron, bold chevron, short arrow, long arrows, triangle, arrow in a circle, or Custom
  (Elementor icon library or Upload SVG; previous = next mirrored when left empty). Also used in the thumbnail row.

Content > Thumbnails
- Show thumbnails, width and ratio per device, space between, space above, arrows when the row overflows.
  The row follows the current image.

Style > Large image: corner radius, background.
Style > Arrows: icon size, button size, distance from edge, corner radius, icon / background colours (normal, hover).
Style > Thumbnails: opacity of the other thumbnails (normal / hover), corner radius, current thumbnail
  border, row arrow size / width / colours.

--------------------------------------------------------------------------------
Adding a widget (developers)
--------------------------------------------------------------------------------
- Class in includes/widgets/class-wppmw-{slug}.php, category 'wp-pro', style/script handle 'wppmw-{slug}'
- CSS in assets/css/{slug}.css, JS in assets/js/{slug}.js
- Add it to wppmw_widgets() in wp-pro-media-widgets.php
- Shared helpers (Vimeo/YouTube parsing, oEmbed size cache, ratio parsing) are in includes/helpers.php

--------------------------------------------------------------------------------
Timeline Slider
--------------------------------------------------------------------------------
Slides with an image or video on one side and text on the other, moved by a timeline.

Content > Slides (every field takes dynamic tags: pages, single templates and loop items)
- Timeline label (a time, a number or a step name; empty = the slide's number)
- Type: Image | Video. Video from: URL (YouTube, Vimeo, MP4) | Media Library
- Image / video cover: for a video, shown until it plays, and instead of it when there is no video;
  YouTube / Vimeo use their own thumbnail when empty. Focus point.
- Small heading, Title, Text, Link text, Link. A slide with all fields empty is left out.
- Videos play: By themselves (muted, loop; only the current slide, only on screen) | On click, in a lightbox
  with sound
- Image size, Title HTML tag, Name for screen readers

Content > Layout
- Offset: None | Left | Right | Both — where the previous / next slide shows; click it to go there
- Offset size, left / right (desktop / tablet / mobile; px, %, vw). 0 = no offset on that device.
- Space between slides, Image side, Image width, Height, Image above the text on (mobile / tablet and mobile /
  never), Text position

Content > Timeline & arrows
- Timeline on/off
- Arrows: Always | On mouse over | Hidden; Arrow icon (built-in or Custom: next and previous from the icon
  library or an uploaded SVG)
- Loop (infinite), Transition time, Autoplay, Seconds per slide, Pause on hover

Style
- Slide (background, padding, corners), Text (small heading, title, text, link, mark before the title),
  Timeline (label, current, line, typography, distance from the bottom)
- Arrows: icon size, button size, distance from the edge, corners; Normal / Hover: icon, background, border
- Play button (videos in a lightbox): size, colours

Masonry Gallery

Content
- Rows: Photos (one or many) or Video (YouTube, Shorts, Vimeo, MP4; own cover or automatic), Width (one column / full row), Caption, Filter names
- Click: everything in the lightbox, or videos play in place
- Filter buttons, text for "all", order; Columns and space per device; Even edges; Fade in on scroll; Captions

Style
- Pictures (corners, loading colour, play button, lightbox background), Captions, Filter buttons

Animated Menu

Content
- Menu (from Appearance > Menus), Show sub-menus, Close when a link is clicked, Text and Button under the menu
- Menu button: lines turn into X | X with a spin | Arrow | One line; 3 lines | 2 lines | 3 lines, middle shorter; Text and text when open, before / after the lines; Alignment
- Animation: Fullscreen overlay | Circle expand | Side drawer right / left | Bottom sheet | Drop-down | Curtain | Blur zoom; Speed; Items come in (from below / side / fade / mask / all at once); Delay between items; Keep open in the editor

Style
- Menu button (line width, thickness, space, button size, corners, colours closed / open), Menu panel (background, page shade, drawer width, max height, corners, padding, alignment), Menu items (typography, spacing, normal / hover / current page colours, hover effect, sub-menu), Under the menu (text, button)

Changelog
1.16.0 – Arrows that follow the mouse in Justified Media Carousel and Timeline Slider; videos that play by themselves in Masonry Gallery.
1.15.1 – Light colours for new widgets; Interactive Map: dot markers with names, no more notched frame. Older pages keep their colours.
1.14.0 – WP Pro Widgets › Arrows & dots: one arrow and one dot (or your SVG) for the whole site; more dot styles; arrow icons in Interactive Map.
1.13.1 – Fixes: icon library icons missing in previews; double circle on Timeline Slider arrows.
1.13.0 – Details links open each widget's own page on WP Pro; shortcodes [wppmw_demo] and [wppmw_cards] for the guide pages.
1.12.0 – New wp-admin page WP Pro Widgets: all widgets with categories, on/off switch, live preview in ready styles and links to the guide. A widget that is off is hidden from the Elementor panel; pages that use it keep it.
1.11.1 – Scroll Scenes widget added (full-screen background that stays while container scenes scroll over it).
1.11.0 – Interactive Map: markers from posts, number markers, text below the map with a large image beside; Thumbnail Gallery Carousel: dots, arrow blur, fix inside loop grids.
1.10.0 – New widget: Animated Menu (hamburger that morphs to X / arrow; overlay, circle, drawer, sheet, drop-down, curtain or blur; items one by one).
1.9.0 – New widget: Masonry Gallery (photos with YouTube / Vimeo videos between them, filters, shared lightbox with captions).
1.8.0 – Thumbnail Gallery Carousel: floating arrows that follow the mouse, and Height per device.
1.7.2 – New widget: Timeline Slider (image or video and text, moved by a timeline; offset left / right / both; dynamic tags).
1.6.3 – Fix: Thumbnail Gallery Carousel swipe works on touch screens again.
1.6.2 – Fix: Thumbnail Gallery Carousel no longer overlaps the widget under it on phones (wrapping containers).
1.6.1 – Fix: with Elementor Pro Page Transitions on, image clicks opened the file instead of the lightbox.
1.6.0 – New widget: Thumbnail Gallery Carousel (large image + thumbnail row; slide or fade; custom
        arrows incl. SVG upload; images from a gallery, dynamic tag or custom field). Lightbox: galleries.
1.5.0 – Media Box: "When there's no video" — show the cover image instead of nothing.
1.4.2 – Interactive Map: Image marker blending (Multiply / Darken) for marker pictures with a light background.
1.4.1 – Interactive Map: markers no longer get the theme's button background, border and padding.
1.4.0 – New widget: Interactive Map (markers linked to an info card, drag markers in the editor).
1.3.1 – Media Box: "Clicking again" stops (back to the cover) or pauses a video playing in the box.
1.3.0 – Updates from GitHub Releases ("Update now" on the Plugins page, "Check for updates" link).
1.2.1 – Justified Media Carousel: infinite loop (endless, no jump back to the start); arrows and dots no
        longer shift when the mouse is over an arrow.
1.2.0 – New widget: Media Box (image or video; width / height / ratio per breakpoint; autoplay, hover or
        click to play; link or lightbox; media and links from custom fields). Shared lightbox.
1.1.0 – Now "WP Pro Media Widgets for Elementor", a plugin for several widgets (slug wp-pro-media-widgets,
        prefix wppmw). Justified Media Carousel: YouTube videos; Stretch to screen edge; shrink wide items
        instead of cropping; autoplay; arrow icon choice incl. icon library and SVG upload; arrow & dot
        colours for normal / hover / current, sizes and spacing; dot style; more units for item spacing;
        arrows and dots snap correctly when the track has side padding.
1.0.0 – First release, as the single-widget plugin "WP Pro – Justified Media Carousel".
