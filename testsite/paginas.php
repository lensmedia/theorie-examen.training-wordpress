<?php
// Voorbeeldpagina's met de shortcodes voor klanten.
foreach ([
    'auto-examens' => ['Auto-examens', 'Oefen hier voor je auto-theorie. Kies een examen en start wanneer je er klaar voor bent.', '[theorie_examens categorie="B" taal="nl"]'],
    'motorexamens' => ['Motorexamens', 'Oefen hier voor je motortheorie.', '[theorie_examens categorie="A" taal="nl"]'],
    'mijn-resultaten' => ['Mijn resultaten', 'Hier zie je welke examens je hebt gemaakt.', '[theorie_examen_geschiedenis]'],
] as $slug => [$title, $text, $shortcode]) {
    if (!get_page_by_path($slug)) {
        wp_insert_post(['post_type' => 'page', 'post_status' => 'publish', 'post_title' => $title, 'post_name' => $slug,
            'post_content' => "<!-- wp:paragraph --><p>$text</p><!-- /wp:paragraph -->\n<!-- wp:shortcode -->$shortcode<!-- /wp:shortcode -->"]);
    }
}
