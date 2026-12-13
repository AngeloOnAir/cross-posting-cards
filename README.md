# Cross-posting Cards

Gutenberg dynamic block for cross-post summaries/cards. Select the target post or page directly in the block (no ACF Pro required), or provide it through an ACF relationship field on the host content. ACF text fields configured in the plugin settings can supply the excerpt; otherwise the target content is used.

## Requirements

- WordPress 6.0+
- PHP 7.4+
- Advanced Custom Fields (required plugin; the free version is enough)

## Installation

1. Download the latest release from the [Releases](../../releases) page, or clone this repository.
2. Upload the plugin folder to `/wp-content/plugins/`.
3. Activate the plugin through the WordPress "Plugins" screen.
4. Optionally configure ACF excerpt fields under Settings → Cross-posting Cards.
5. Add the "Cross-posting Card" block and select the target post or page in the block settings.

## How the target is resolved

In order of precedence:

1. Target selected in the block (post/page picker, target URL, or chosen ACF relationship field);
2. ACF block fields, when available (ACF Pro);
3. ACF relationship field on the host content, listed in the plugin settings (legacy configurations);
4. No valid target: nothing is shown to visitors, and the editor shows a placeholder with instructions. Draft or private targets are never exposed in the frontend.

## Features

- Dynamic Gutenberg block rendering a card linking to another published post/page.
- Native target selection in the block settings, working with ACF free.
- ACF excerpt fields (multi-field fallback) and excerpt length: global default in the settings, optional per-block override (empty = global, 0 = no trimming).
- Optional button with customizable label; empty label uses the translated default.
- Show/hide author, date and category/terms from the settings page.
- Block alignment, spacing and custom CSS class are applied in the frontend.

This is a Gutenberg block; no dedicated Elementor/Divi/WPBakery widget or shortcode is provided.

## Author

Angelo Cicchiello — [angelocicchiello.dev](https://angelocicchiello.dev) · [GitHub](https://github.com/AngeloOnAir)
