<?php
foreach ([
    'woocommerce_coming_soon' => 'no', 'woocommerce_currency' => 'EUR', 'woocommerce_default_country' => 'NL',
    'woocommerce_price_thousand_sep' => '.', 'woocommerce_price_decimal_sep' => ',', 'timezone_string' => 'Europe/Amsterdam', 'date_format' => 'j F Y', 'time_format' => 'H:i',
    'woocommerce_onboarding_profile' => ['skipped' => true], 'woocommerce_bacs_settings' => ['enabled' => 'yes', 'title' => 'Bankoverschrijving'],
] as $key => $value) {
    update_option($key, $value);
}

// Categorienummers volgens de wiki: 1 = B, 2 = A, 3 = AM.
foreach ([
    ['5 auto-examens (Nederlands)', '9.95', 5, 1, 'nl'],
    ['10 auto-examens (Nederlands)', '17.50', 10, 1, 'nl'],
    ['5 auto-examens (Engels)', '9.95', 5, 1, 'en'],
    ['5 motorexamens (Nederlands)', '9.95', 5, 2, 'nl'],
] as [$name, $price, $credits, $category, $locale]) {
    $product = new WC_Product_Simple();
    $product->set_name($name);
    $product->set_regular_price($price);
    $product->update_meta_data('_tet_credits', $credits);
    $product->update_meta_data('_tet_category', $category);
    $product->update_meta_data('_tet_locale', $locale);
    $product->save();
}

$coupon = new WC_Coupon();
$coupon->set_code('gratis');
$coupon->set_discount_type('percent');
$coupon->set_amount(100);
$coupon->save();

$home = wp_insert_post(['post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Gratis proefexamen', 'post_name' => 'gratis-proefexamen',
    'post_content' => "<!-- wp:paragraph --><p>Probeer gratis een theorie-examen.</p><!-- /wp:paragraph -->\n<!-- wp:columns --><div class=\"wp-block-columns\"><!-- wp:column --><div class=\"wp-block-column\"><!-- wp:shortcode -->[theorie_examen_demo categorie=\"B\" taal=\"nl\"]<!-- /wp:shortcode --></div><!-- /wp:column --><!-- wp:column --><div class=\"wp-block-column\"><!-- wp:shortcode -->[theorie_examen_demo categorie=\"A\" taal=\"nl\"]<!-- /wp:shortcode --></div><!-- /wp:column --><!-- wp:column --><div class=\"wp-block-column\"><!-- wp:shortcode -->[theorie_examen_demo categorie=\"AM\" taal=\"nl\"]<!-- /wp:shortcode --></div><!-- /wp:column --></div><!-- /wp:columns -->"]);
update_option('show_on_front', 'page');
update_option('page_on_front', $home);
