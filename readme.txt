=== Cross-posting Cards ===
Contributors: angeloonair
Tags: gutenberg, acf, cross-posting, cards, featured, block
Requires at least: 6.0
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Text Domain: cross-posting-cards
Domain Path: /languages

Display dynamic cross-post summary cards in the Gutenberg editor: select the target in the block or provide it via an ACF relationship field.

== Description ==

**Cross-posting Cards** adds a Gutenberg block that displays a card linking to another published post or page.
Select the target directly in the block settings (ACF Pro is not required), or provide it through an **Advanced Custom Fields (ACF)** relationship field on the host content. ACF text fields configured in the plugin settings can supply the excerpt; otherwise the target content is used.

Perfect for networks, magazines, or multi-author blogs that want to promote related posts or cross-published content.

**Main features:**
- Native target selection in the block, working with ACF free
- ACF excerpt fields (multi-field fallback)
- Excerpt length: global default, optional per-block override (empty = global, 0 = no trimming)
- Optional “Learn more” button
- Auto-generated 400×400 image crop
- Display of author, date, and categories
- Full translation-ready (English + Italian)

### How it works
1. Install and activate both **Advanced Custom Fields** and **Cross-posting Cards**.
2. Optionally configure ACF excerpt fields in *Settings → Cross-posting Cards*.
3. Add the “Cross-posting Card” block in the block editor.
4. Select the target post or page in the block settings, or let an ACF relationship field on the host content provide it.

If no valid published target is available, nothing is shown to visitors and the editor displays a placeholder with instructions.

The block automatically outputs a responsive card layout that works in both the editor and the frontend.  
Styling can be overridden via your theme’s CSS if desired.

---

== Traduzione italiana ==

**Cross-posting Cards** aggiunge un blocco Gutenberg che mostra una *card* collegata a un altro articolo o pagina pubblicati.
La destinazione si seleziona direttamente nelle impostazioni del blocco (ACF Pro non è necessario) oppure tramite un campo relazione **Advanced Custom Fields (ACF)** sul contenuto ospite. I campi testuali ACF configurati nelle Impostazioni possono fornire l’estratto; in alternativa viene usato il contenuto di destinazione.

**Funzionalità principali:**
- Selezione nativa della destinazione nel blocco, anche con ACF free
- Campi ACF per l’estratto (fallback multiplo)
- Lunghezza estratto: default globale, override opzionale per blocco (vuoto = globale, 0 = nessun taglio)
- Pulsante “Scopri di più” opzionale
- Immagine automatica 400×400
- Visualizzazione autore, data e categorie
- Pronto per traduzione (IT/EN)

### Come si usa
1. Installa e attiva **Advanced Custom Fields** e **Cross-posting Cards**.
2. Facoltativo: imposta i campi ACF per l’estratto in *Impostazioni → Cross-posting Cards*.
3. Aggiungi il blocco “Cross-posting Card” nell’editor.
4. Seleziona articolo o pagina di destinazione nelle impostazioni del blocco, oppure lascia che un campo relazione ACF sul contenuto ospite lo fornisca.

Se non è disponibile una destinazione pubblicata valida, ai visitatori non viene mostrato nulla e nell’editor compare un placeholder con istruzioni.

---

== Installation ==

1. Upload the plugin folder `cross-posting-cards` to the `/wp-content/plugins/` directory.
2. Activate it through the *Plugins* menu in WordPress.
3. Make sure **Advanced Custom Fields** is active.
4. Optionally configure ACF excerpt fields under *Settings → Cross-posting Cards*.
5. Add the block *Cross-posting Card* in the editor and select the target in the block settings.

== Screenshots ==

1. Block preview in the editor  
2. Example card in frontend

== Frequently Asked Questions ==

= Do I need ACF Pro? =
No. The free version of ACF works fine: select the target post or page directly in the block settings. ACF block fields are still supported when ACF Pro is available.

= Does it work with Elementor, Divi or WPBakery? =
This is a Gutenberg block. No dedicated builder widget or shortcode is provided.

= Can I use it with custom post types? =
Yes, any public post type supported by ACF.

= How can I change the default styles? =
You can override the `.cpc-card` CSS classes in your theme or child theme.

== Changelog ==

= 1.1.0 =
* Native target selection in the block settings, working with ACF free; documented target precedence and legacy ACF compatibility
* No silent fallback to the current content: visitors see nothing without a valid published target, the editor shows an instructional placeholder, rendering errors no longer expose technical details publicly
* Fixed block alignment, spacing and custom CSS class in the frontend (Gutenberg wrapper attributes)
* Global excerpt length now applies to blocks without their own value; empty button label uses the translated default

= 1.0 =
* Initial public release  
* Rebrand of ACF Featured Block  
* Added full bilingual support (IT/EN)  
* Settings page redesigned and unified  
* Improved fallback and sanitization

== Upgrade Notice ==

Version 1.1.0 changes empty-state behaviour: cards without a valid published target are no longer rendered to visitors (previously they linked to the current content). Select the target in the block settings or via an ACF relationship field.

== License ==

This plugin is licensed under the GPLv2 or later.  
See the LICENSE file or <https://www.gnu.org/licenses/gpl-2.0.html> for details.
