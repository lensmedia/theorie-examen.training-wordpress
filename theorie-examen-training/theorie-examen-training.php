<?php
/**
 * Plugin Name:       Theorie Examen Training voor WooCommerce
 * Plugin URI:        https://github.com/lensmedia/theorie-examen.training-wordpress
 * Description:       Verkoop theorie-examens via je eigen webshop.
 * Version:           1.14.0
 * Author:            LENS Verkeersleermiddelen
 * Author URI:        https://lensmedia.nl
 * Requires at least: 6.5
 * Tested up to:      7.2
 * Requires PHP:      8.1
 * Requires Plugins:  woocommerce
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/old-licenses/gpl-2.0.html
 * Text Domain:       theorie-examen-training
 * Update URI:        https://github.com/lensmedia/theorie-examen.training-wordpress
 */

defined('ABSPATH') || exit;

const TET_VERSION = '1.14.0';
const TET_FILE = __FILE__;

require __DIR__.'/includes/class-tet-settings.php';
require __DIR__.'/includes/class-tet-api.php';
require __DIR__.'/includes/class-tet-credits.php';
require __DIR__.'/includes/class-tet-shop.php';
require __DIR__.'/includes/class-tet-exams.php';
require __DIR__.'/includes/class-tet-demo.php';
require __DIR__.'/includes/class-tet-updates.php';

register_activation_hook(__FILE__, ['TET_Credits', 'install']);

add_action('before_woocommerce_init', static function (): void {
    if (class_exists(\Automattic\WooCommerce\Utilities\FeaturesUtil::class)) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', __FILE__);
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('cart_checkout_blocks', __FILE__);
    }
});

add_action('plugins_loaded', static function (): void {
    // Also without WooCommerce, so a broken shop can still be updated.
    TET_Updates::init();

    if (!class_exists('WooCommerce')) {
        return;
    }

    if (get_option('tet_db_version') !== TET_VERSION) {
        TET_Credits::install();
    }

    TET_Settings::init();
    TET_Credits::init();
    TET_Shop::init();
    TET_Exams::init();
    TET_Demo::init();
});
