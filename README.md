# 5Pints Ticker

A lightweight and customizable WordPress announcement ticker plugin built for displaying scrolling news, alerts, announcements, promotional messages, or a logo/image carousel.

## Features

- 🚀 Lightweight and optimized for performance
- 📢 Create unlimited announcement ticker items
- ✅ Enable or disable the entire ticker
- 📄 Display on all pages or selected pages only
- 📍 Display at the top or bottom of the page
- 👁 Enable or disable individual ticker items
- 🖼 Choose between Text & Icon slides or Image slides
- 🎨 Optional Font Awesome icon (paste icon HTML directly) for each announcement
- 📝 Custom title and separate clickable link text
- 🔗 Optional clickable link for each announcement (absolute or relative URLs)
- 🖼 Per-image link, opening in a new tab
- 🌓 Grayscale-until-hover effect for image slides (logo carousel style)
- 📏 Adjustable ticker bar height and font size
- 🔤 Upload a custom font (.woff2, .woff, .ttf, .otf)
- ⚡ Adjustable marquee speed (4 levels, up to Fastest)
- ↔️ Right-to-left or left-to-right scrolling
- 🎨 Customizable background, icon, text, link, and hover colors
- 🌫 Adjustable color opacity controls
- 📱 Fully responsive and mobile-friendly
- 🔽 Optional collapsible toggle button
- 🎨 Customizable toggle button icon color
- 🗂 Collapsible (accordion) admin settings cards
- ⚙️ Easy-to-use WordPress admin interface

## Requirements

- WordPress 6.5+
- PHP 8.0+

## Installation

1. Download or clone this repository.

```bash
git clone https://github.com/vbuaquina/ticker-plugin.git
```

2. Add/Install the plugin

3. Activate **5Pints Ticker** from the WordPress Plugins page.

4. Configure the ticker under:

```
Dashboard → 5Pints Ticker
```

## Usage

Choose a Slide Content type — **Text & Icon** or **Images** — then create one or more ticker items and configure:

- Text title and clickable link text (Text & Icon mode)
- Icon HTML pasted from Font Awesome (Text & Icon mode)
- Image and image link (Images mode)
- Link (optional, absolute or relative URL)
- Colors, opacity, height, and font size
- Direction and speed

Then display the ticker wherever the plugin is configured.

## Development

Clone the repository:

```bash
git clone https://github.com/vbuaquina/ticker-plugin.git
```

Typical Git workflow:

```bash
git add .
git commit -m "Describe your changes"
git push
```

### Cache busting

`admin.css`, `admin.js`, and `5pints-ticker.css` are enqueued with a version string derived from each file's own last-modified time (`filemtime()`), not a hardcoded number. If you edit these files directly on a server, make sure the file's modification time actually changes (a normal save does this automatically) so browsers and any caching/minification plugins pick up the new version.

## Project Structure

```
5pints-ticker/
├── assets/
│   ├── admin.css
│   ├── admin.js
├── fontawesome/
│   ├── css/
│       ├── all.min.css
│   ├── webfonts/
├── 5pints-ticker.css
├── 5pints-ticker.php
└── README.md
```

## Changelog

### v4.2.1

- Fixed the settings page not showing a "Settings saved" confirmation after clicking Save Changes. The Settings API requires an explicit `settings_errors()` call to display it; it was never being called, so saves worked but gave no visible feedback.

### v4.1.10

- Image slides now scale to 60% of the ticker bar height instead of 100%, so they no longer touch the top/bottom edges of the ticker. The proportion scales automatically with the Height setting, so images stay well-proportioned at any bar height.
- Added sizing guidance under the per-item Image upload field (recommended ~300×120px, 2.5:1 ratio, transparent PNG/SVG) to help avoid blurry upscaled logos.

### v4.1.9

- Fixed image slides rendering far larger than the ticker bar and bleeding into surrounding page content on sites whose theme resets `img { height: auto }`. Image sizing rules now use `!important` to guarantee the plugin stays in control of ticker image dimensions.
- Replaced the JavaScript `requestAnimationFrame` marquee animation with a pure CSS `@keyframes` animation. The item list now renders twice in the markup and the track scrolls via `transform: translateX(-50%)`, which loops seamlessly regardless of item count or content width, with no JS measuring or per-frame positioning required. Pausing on hover is now done with `animation-play-state: paused` instead of JS event listeners.
- Added a 4th Speed level ("Fastest"). Speed now maps directly to the CSS animation duration in seconds: 1=130s (Slow), 2=110s (Moderate), 3=80s (Fast), 4=40s (Fastest).

### v4.1.8

- Fixed a caching bug where `admin.css`, `admin.js`, and `5pints-ticker.css` were enqueued with a hardcoded version string, which could cause browsers or caching plugins to keep serving stale assets after an update. Versions are now derived from each file's modification time.
- Added a Slide Content setting to choose between Text & Icon slides and Image slides.
- Added per-item image upload, image link (opens in a new tab), and an optional grayscale-until-hover effect for image slides.
- Added adjustable ticker bar Height and Font Size.
- Added support for uploading a custom font (.woff2, .woff, .ttf, .otf).
- Added a separate Link Text field so a ticker item's title and its clickable text can differ.
- Icon field now accepts full icon HTML pasted from Font Awesome instead of just a class name.
- Toggle button icon color is now configurable independently of the ticker background.
- Text Link field accepts relative URLs (e.g. `/about-us`), not just absolute ones.
- Redesigned the admin settings page with collapsible (accordion) cards and opacity-capable color pickers.

### v4.0.6

- Set default ticker direction to Right to Left

## License

This project is licensed under the GPL v2 or later.

## Author

**Five Pints**
