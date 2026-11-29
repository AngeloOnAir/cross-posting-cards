=== Cross-posting Cards ===
Contributors: angeloonair
Tags: gutenberg, acf, cross-posting, cards, featured, block
Requires at least: 6.0
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Text Domain: cross-posting-cards
Domain Path: /languages

Display dynamic cross-post summary cards using ACF fields in the Gutenberg editor.

== Description ==

**Cross-posting Cards** adds a flexible Gutenberg block that displays a dynamic 400×400 image card linking to another post (or page).  
It integrates with **Advanced Custom Fields (ACF)** and uses selectors configured in the plugin settings to automatically fetch the correct title, excerpt, image, and metadata.

Perfect for networks, magazines, or multi-author blogs that want to promote related posts or cross-published content.

**Main features:**
- ACF-powered source fields (multi-selector fallback)
- Custom excerpt length (character-based)
- Optional “Learn more” button
- Auto-generated 400×400 image crop
- Display of author, date, and categories
- Full translation-ready (English + Italian)

### How it works
1. Install and activate both **Advanced Custom Fields** and **Cross-posting Cards**.  
2. Configure your preferred ACF selectors in *Settings → Cross-posting Cards*.  
3. Add the “Cross-posting Card” block in the block editor.  
4. Select a target post or let ACF provide the content automatically.

The block automatically outputs a responsive card layout that works in both the editor and the frontend.  
Styling can be overridden via your theme’s CSS if desired.

---

== Traduzione italiana ==

**Cross-posting Cards** aggiunge un blocco Gutenberg che mostra una *card* dinamica 400×400 collegata ad un altro articolo o pagina.  
Si integra con **Advanced Custom Fields (ACF)** e utilizza i campi configurati nelle Impostazioni per estrarre titolo, immagine ed estratto.

**Funzionalità principali:**
- Campi sorgente ACF multipli (fallback automatico)
- Lunghezza estratto personalizzabile
- Pulsante “Scopri di più” opzionale
- Immagine automatica 400×400
- Visualizzazione autore, data e categorie
- Pronto per traduzione (IT/EN)

### Come si usa
1. Installa e attiva **Advanced Custom Fields** e **Cross-posting Cards**.  
2. Imposta i selettori ACF in *Impostazioni → Cross-posting Cards*.  
3. Aggiungi il blocco “Cross-posting Card” nell’editor.  
4. Seleziona il post di destinazione o lascia che ACF lo fornisca automaticamente.

---

== Installation ==

1. Upload the plugin folder `cross-posting-cards` to the `/wp-content/plugins/` directory.
2. Activate it through the *Plugins* menu in WordPress.
3. Make sure **Advanced Custom Fields** is active.
4. Configure it under *Settings → Cross-posting Cards*.
5. Add the block *Cross-posting Card* in the editor.

== Screenshots ==

1. Block preview in the editor  
2. Example card in frontend

== Frequently Asked Questions ==

= Do I need ACF Pro? =
No. The free version of ACF works fine.

= Can I use it with custom post types? =
Yes, any public post type supported by ACF.

= How can I change the default styles? =
You can override the `.cpc-card` CSS classes in your theme or child theme.

== Changelog ==

= 1.0 =
* Initial public release  
* Rebrand of ACF Featured Block  
* Added full bilingual support (IT/EN)  
* Settings page redesigned and unified  
* Improved fallback and sanitization

== Upgrade Notice ==

Version 1.0 introduces the new text domain and settings structure (`cpc_*` prefix).  
Existing options from `ypb_*` are automatically migrated.

== License ==

This plugin is licensed under the GPLv2 or later.  
See the LICENSE file or <https://www.gnu.org/licenses/gpl-2.0.html> for details.
