<?php

defined('ABSPATH') || exit;

/** Connects credits to WooCommerce products and orders. */
final class TET_Shop
{
    private const META = '_tet_credits';
    private const CATEGORY = '_tet_category';
    private const LOCALE = '_tet_locale';
    private const VOID = ['cancelled', 'refunded', 'failed'];

    public static function init(): void
    {
        // Product screen.
        add_action('woocommerce_product_options_general_product_data', [self::class, 'product_field']);
        add_action('woocommerce_admin_process_product_object', [self::class, 'save_product']);
        add_action('woocommerce_variation_options_pricing', [self::class, 'variation_field'], 10, 3);
        add_action('woocommerce_admin_process_variation_object', [self::class, 'save_variation'], 10, 2);

        // Credits are not shipped and need no handling, so a paid order completes by itself.
        add_filter('woocommerce_is_virtual', static fn ($virtual, $product) => self::credits($product) ? true : $virtual, 10, 2);
        add_filter('woocommerce_order_item_needs_processing', static fn ($needs, $product) => self::credits($product) ? false : $needs, 10, 2);

        // Credits belong to an account.
        add_filter('woocommerce_checkout_registration_required', static fn ($required) => $required || self::cart_has_credits());
        add_filter('woocommerce_checkout_registration_enabled', static fn ($enabled) => $enabled || self::cart_has_credits());

        // Orders.
        add_action('woocommerce_checkout_create_order_line_item', [self::class, 'remember_credits'], 10, 4);
        foreach (array_merge(wc_get_is_paid_statuses(), self::VOID) as $status) {
            add_action('woocommerce_order_status_'.$status, [self::class, 'sync_order']);
        }
        add_action('woocommerce_order_refunded', [self::class, 'sync_order']);
        add_action('woocommerce_refund_deleted', static fn ($refund_id, $order_id) => self::sync_order($order_id), 10, 2);

        // One readable line in the order screen, instead of the names of the stored data.
        add_filter('woocommerce_hidden_order_itemmeta', static fn (array $keys): array => [...$keys, self::META, self::CATEGORY, self::LOCALE]);
        add_action('woocommerce_after_order_itemmeta', [self::class, 'order_item'], 10, 2);

        // Show the customer where to go.
        add_action('woocommerce_thankyou', [self::class, 'thankyou'], 5);
        add_action('woocommerce_email_before_order_table', [self::class, 'email'], 10, 4);
    }

    private static function credits(mixed $product): int
    {
        return $product instanceof WC_Product ? self::offer($product)['credits'] : 0;
    }

    /** @return array{credits: int, category: int, locale: string} what a product or order line gives */
    private static function offer(WC_Data|false|null $source): array
    {
        return [
            'credits' => $source ? max(0, (int) $source->get_meta(self::META)) : 0,
            'category' => $source ? (int) $source->get_meta(self::CATEGORY) : 0,
            'locale' => $source ? (string) $source->get_meta(self::LOCALE) : '',
        ];
    }

    private static function set_offer(WC_Data $target, array $offer): void
    {
        foreach ([self::META => $offer['credits'], self::CATEGORY => $offer['category'], self::LOCALE => $offer['locale']] as $key => $value) {
            $value ? $target->update_meta_data($key, $value) : $target->delete_meta_data($key);
        }
    }

    /** @param int|null $loop index of the variation, null for a simple product */
    private static function fields(array $offer, ?int $loop = null): void
    {
        $lists = TET_API::lists();
        $assessments = is_wp_error($lists) ? [] : $lists['assessments'];
        $categories = is_wp_error($lists) ? [] : $lists['categories'];
        $locales = array_filter(array_unique(array_column($assessments, 'locale')));

        // Keep the saved choice, also when the server can not be reached.
        $category_ids = array_unique([0, ...array_keys($categories), $offer['category']]);
        $locales = array_unique(['', ...$locales, $offer['locale']]);

        $field = static fn (string $key): array => null === $loop
            ? ['id' => $key]
            : ['id' => $key.'_variation_'.$loop, 'name' => $key.'_variation['.$loop.']', 'wrapper_class' => 'form-row form-row-full'];

        printf(
            '<div style="clear:both;margin:0 0 9px;padding:12px;border-left:4px solid #2271b1;background:#f0f6fc"><strong style="font-size:14px">%s</strong><br>%s</div>',
            esc_html__('Theorie-examens', 'theorie-examen-training'),
            esc_html__('Verkoop je met dit product examens van LENS Verkeersleermiddelen? Vul dan deze velden in. Bij andere producten laat je de velden leeg.', 'theorie-examen-training')
        );
        woocommerce_wp_text_input($field(self::META) + [
            'label' => __('Examencredits', 'theorie-examen-training'),
            'description' => __('Aantal examens dat de klant per stuk krijgt.', 'theorie-examen-training'),
            'desc_tip' => true,
            'type' => 'number',
            'custom_attributes' => ['min' => 0, 'step' => 1],
            'value' => $offer['credits'] ?: '',
        ]);
        woocommerce_wp_select($field(self::CATEGORY) + [
            'label' => __('Examencategorie', 'theorie-examen-training'),
            'options' => [0 => __('Kies een categorie', 'theorie-examen-training')]
                + array_combine($category_ids, array_map([TET_API::class, 'category_label'], $category_ids)),
            'value' => $offer['category'],
        ]);
        woocommerce_wp_select($field(self::LOCALE) + [
            'label' => __('Examentaal', 'theorie-examen-training'),
            'options' => ['' => __('Kies een taal', 'theorie-examen-training')]
                + array_combine($locales, array_map([TET_API::class, 'locale_label'], $locales)),
            'value' => $offer['locale'],
        ]);

        if (!$offer['credits'] || !$assessments) {
            return;
        }

        $exams = array_filter(
            $assessments,
            static fn (array $assessment): bool => !$assessment['demo'] && TET_API::matches($assessment, $offer['category'], $offer['locale'])
        );
        $warning = match (true) {
            !$exams => __('Let op: er zijn geen examens in deze categorie en taal. De klant kan de credits niet gebruiken.', 'theorie-examen-training'),
            !TET_Exams::page_for($offer['category'], $offer['locale']) => __('Let op: er is nog geen pagina met deze examens. De klant kan de credits niet gebruiken. De shortcode voor de pagina staat onder WooCommerce > Theorie-examens.', 'theorie-examen-training'),
            default => '',
        };
        if ($warning) {
            printf('<p class="form-row form-row-full form-field" style="color:#b32d2e">%s</p>', esc_html($warning));
        }
    }

    /** Whether a published product sells exams of this category and language. */
    public static function sells(int $category, string $locale): bool
    {
        global $wpdb;

        return (bool) $wpdb->get_var($wpdb->prepare(
            "SELECT 1 FROM $wpdb->posts p
            JOIN $wpdb->postmeta n ON n.post_id = p.ID AND n.meta_key = %s AND n.meta_value > 0
            JOIN $wpdb->postmeta c ON c.post_id = p.ID AND c.meta_key = %s AND c.meta_value = %d
            JOIN $wpdb->postmeta l ON l.post_id = p.ID AND l.meta_key = %s AND l.meta_value = %s
            LEFT JOIN $wpdb->posts parent ON parent.ID = p.post_parent AND p.post_type = 'product_variation'
            WHERE p.post_type IN ('product', 'product_variation') AND p.post_status = 'publish'
            AND (parent.ID IS NULL OR parent.post_status = 'publish') LIMIT 1",
            self::META,
            self::CATEGORY,
            $category,
            self::LOCALE,
            $locale
        ));
    }

    public static function product_field(): void
    {
        global $product_object;
        echo '<div class="options_group show_if_simple">';
        self::fields(self::offer($product_object));
        echo '</div>';
    }

    public static function variation_field(int $loop, array $variation_data, WP_Post $variation): void
    {
        self::fields(self::offer(wc_get_product($variation->ID)), $loop);
    }

    // phpcs:disable WordPress.Security.NonceVerification.Missing -- verified by WooCommerce.
    public static function save_product(WC_Product $product): void
    {
        self::save($product, $_POST[self::META] ?? null, $_POST[self::CATEGORY] ?? 0, $_POST[self::LOCALE] ?? '');
    }

    public static function save_variation(WC_Product $variation, int $loop): void
    {
        self::save(
            $variation,
            $_POST[self::META.'_variation'][$loop] ?? null,
            $_POST[self::CATEGORY.'_variation'][$loop] ?? 0,
            $_POST[self::LOCALE.'_variation'][$loop] ?? ''
        );
    }
    // phpcs:enable

    private static function save(WC_Product $product, mixed $credits, mixed $category, mixed $locale): void
    {
        // Without a category or language the credits would be valid for all of them.
        if (absint($credits) && (!absint($category) || '' === sanitize_key($locale))) {
            WC_Admin_Meta_Boxes::add_error(__('Theorie-examens: de examenvelden zijn niet opgeslagen. Kies eerst een examencategorie en examentaal.', 'theorie-examen-training'));

            return;
        }

        if (null !== $credits) {
            self::set_offer($product, [
                'credits' => absint($credits),
                'category' => absint($category),
                'locale' => substr(sanitize_key($locale), 0, 8),
            ]);
        }
    }

    private static function cart_has_credits(): bool
    {
        foreach (WC()->cart ? WC()->cart->get_cart() : [] as $item) {
            if (self::credits($item['data'])) {
                return true;
            }
        }

        return false;
    }

    /** Later changes to the product must not change what was bought. */
    public static function remember_credits(WC_Order_Item_Product $item, $key, $values, $order): void
    {
        $offer = self::offer($item->get_product());
        if ($offer['credits']) {
            self::set_offer($item, $offer);
        }
    }

    public static function sync_order(int $order_id): void
    {
        $order = wc_get_order($order_id);
        if (!$order instanceof WC_Order) {
            return;
        }

        // Cash on delivery is "processing" before it is paid.
        $paid = 'cod' === $order->get_payment_method() ? $order->has_status('completed') : $order->is_paid();
        if (!$paid && !$order->has_status(self::VOID)) {
            return;
        }

        $missing_account = false;
        foreach ($order->get_items() as $item_id => $item) {
            $offer = self::offer($item);
            if (!$offer['credits']) {
                // Orders made by hand did not go through the checkout.
                $offer = self::offer($item->get_product());
                if (!$offer['credits']) {
                    continue;
                }
                if ($paid) {
                    self::set_offer($item, $offer);
                    $item->save();
                }
            }

            // The refunded quantity is a negative number.
            $target = $paid ? $offer['credits'] * ($item->get_quantity() + $order->get_qty_refunded_for_item($item_id)) : 0;

            if (!$order->get_customer_id()) {
                $missing_account = $missing_account || $target > 0;
                continue;
            }

            $changed = TET_Credits::sync_grant($order->get_customer_id(), $order_id, $item_id, (int) $target, $offer['category'], $offer['locale']);
            if ($changed) {
                $order->add_order_note(sprintf(
                    $changed > 0
                        /* translators: 1: number of credits, 2: category and language */
                        ? __('%1$d examencredits toegekend (%2$s).', 'theorie-examen-training')
                        /* translators: 1: number of credits, 2: category and language */
                        : __('%1$d ongebruikte examencredits ingetrokken (%2$s).', 'theorie-examen-training'),
                    abs($changed),
                    TET_API::scope_label($offer['category'], $offer['locale'])
                ));
            }
        }

        if ($missing_account) {
            $order->add_order_note(__('Examencredits niet toegekend: de bestelling heeft geen klantaccount. Koppel een klant en zet de status opnieuw op Afgerond.', 'theorie-examen-training'));
        }
    }

    public static function order_item(mixed $item_id, mixed $item): void
    {
        $offer = $item instanceof WC_Order_Item_Product ? self::offer($item) : ['credits' => 0];
        if ($offer['credits']) {
            printf(
                '<div class="wc-order-item-sku"><strong>%s</strong> %s</div>',
                esc_html__('Theorie-examens:', 'theorie-examen-training'),
                esc_html(sprintf(
                    /* translators: 1: number of credits, 2: category and language */
                    _n('%1$d credit per stuk, %2$s', '%1$d credits per stuk, %2$s', $offer['credits'], 'theorie-examen-training'),
                    $offer['credits'],
                    TET_API::scope_label($offer['category'], $offer['locale'])
                ))
            );
        }
    }

    /** @return array<string, string> where the customer starts the exams of an order: address => name */
    private static function exam_links(WC_Order $order): array
    {
        $links = [];
        foreach ($order->get_items() as $item) {
            $offer = self::offer($item);
            $page = $offer['credits'] ? TET_Exams::page_for($offer['category'], $offer['locale']) : 0;
            if ($page) {
                $links[TET_Exams::url([], $page)] = get_the_title($page);
            }
        }

        return $links;
    }

    public static function thankyou(mixed $order_id): void
    {
        $order = wc_get_order($order_id);
        $links = $order && TET_Credits::order_has_grant($order->get_id()) ? self::exam_links($order) : [];
        if (!$links) {
            return;
        }

        echo '<p>';
        foreach ($links as $url => $name) {
            printf(
                '<a class="%s" href="%s">%s</a> ',
                esc_attr(TET_Exams::button_class()),
                esc_url($url),
                /* translators: %s: name of a page */
                esc_html(sprintf(__('Naar %s', 'theorie-examen-training'), $name))
            );
        }
        echo '</p>';
    }

    public static function email($order, $sent_to_admin, $plain_text, $email = null): void
    {
        if ($sent_to_admin
            || !in_array($email->id ?? '', ['customer_processing_order', 'customer_completed_order'], true)
            || !TET_Credits::order_has_grant($order->get_id())) {
            return;
        }

        $links = self::exam_links($order);
        if (!$links) {
            return;
        }

        $text = __('Je examens staan voor je klaar:', 'theorie-examen-training');
        if ($plain_text) {
            echo esc_html($text)."\n";
            foreach ($links as $url => $name) {
                echo esc_html($name).': '.esc_url_raw($url)."\n";
            }
            echo "\n";
        } else {
            $html = [];
            foreach ($links as $url => $name) {
                $html[] = sprintf('<a href="%s">%s</a>', esc_url($url), esc_html($name));
            }
            echo '<p>'.esc_html($text).' '.implode(', ', $html).'</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
        }
    }
}
