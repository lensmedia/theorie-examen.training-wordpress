<?php
// Nederlandse paginatitels en een testklant met een betaalde bestelling.
foreach (['shop' => 'Winkel', 'cart' => 'Winkelmand', 'checkout' => 'Afrekenen', 'myaccount' => 'Mijn account'] as $page => $title) {
    wp_update_post(['ID' => wc_get_page_id($page), 'post_title' => $title]);
}

if (!get_user_by('login', getenv('KLANT_USER'))) {
    $user = wp_insert_user(['user_login' => getenv('KLANT_USER'), 'user_pass' => getenv('KLANT_PASSWORD'), 'user_email' => 'klant@example.test', 'first_name' => 'Test', 'last_name' => 'Klant', 'role' => 'customer']);
    $order = wc_create_order(['customer_id' => $user]);
    foreach (wc_get_products(['limit' => -1]) as $product) {
        if (in_array($product->get_name(), ['5 auto-examens (Nederlands)', '5 motorexamens (Nederlands)'], true)) {
            $order->add_product($product);
        }
    }
    $order->set_billing_email('klant@example.test');
    $order->calculate_totals();
    $order->update_status('completed');
    echo "Testklant aangemaakt.\n";
}
