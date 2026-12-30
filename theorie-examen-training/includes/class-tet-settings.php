<?php

defined('ABSPATH') || exit;

/** Settings screen (WooCommerce > Theorie-examens). */
final class TET_Settings
{
    private const OPTION = 'tet_settings';
    private const TEXTS = ['text_start', 'text_demo'];

    public static function init(): void
    {
        add_action('admin_menu', [self::class, 'menu']);
        add_action('admin_init', static function (): void {
            register_setting('tet', self::OPTION, ['sanitize_callback' => [self::class, 'sanitize']]);
        });
        add_filter('option_page_capability_tet', static fn (): string => 'manage_woocommerce');
    }

    public static function get(string $key): mixed
    {
        $constant = 'TET_API_'.strtoupper($key);
        if (in_array($key, ['username', 'password'], true) && defined($constant)) {
            return constant($constant);
        }

        $settings = wp_parse_args((array) get_option(self::OPTION, []), [
            'environment' => 'test',
            'username' => '',
            'password' => '',
            'buy_page' => 0,
        ] + array_fill_keys(self::TEXTS, ''));

        return $settings[$key] ?? null;
    }

    /** Text of a button, the shop owner can change it. */
    public static function text(string $key): string
    {
        return self::get($key) ?: self::default_text($key);
    }

    private static function default_text(string $key): string
    {
        return match ($key) {
            'text_start' => __('Starten (1 credit)', 'theorie-examen-training'),
            'text_demo' => __('Gratis proberen', 'theorie-examen-training'),
        };
    }

    public static function buy_url(): string
    {
        $page = (int) self::get('buy_page');

        return ($page && 'publish' === get_post_status($page) ? get_permalink($page) : null) ?: wc_get_page_permalink('shop');
    }

    public static function menu(): void
    {
        add_submenu_page(
            'woocommerce',
            __('Theorie-examens', 'theorie-examen-training'),
            __('Theorie-examens', 'theorie-examen-training'),
            'manage_woocommerce',
            'tet-settings',
            [self::class, 'render']
        );
    }

    public static function sanitize(mixed $input): array
    {
        $input = (array) $input;
        $password = (string) ($input['password'] ?? '');
        $stored = (array) get_option(self::OPTION, []);

        $texts = [];
        foreach (self::TEXTS as $key) {
            $texts[$key] = sanitize_text_field($input[$key] ?? '');
        }

        return $texts + [
            'environment' => 'live' === ($input['environment'] ?? '') ? 'live' : 'test',
            'username' => sanitize_text_field($input['username'] ?? ''),
            // The stored password is never sent to the browser, so empty means "unchanged".
            'password' => '' !== $password ? $password : (string) ($stored['password'] ?? ''),
            'buy_page' => absint($input['buy_page'] ?? 0),
        ];
    }

    public static function render(): void
    {
        $configured = '' !== self::get('username') && '' !== self::get('password');
        $lists = $configured ? TET_API::lists(true) : null;
        $name = self::OPTION;
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('Theorie-examens', 'theorie-examen-training'); ?></h1>
            <p><?php
                printf(
                    /* translators: 1: email link, 2: phone link */
                    esc_html__('Voor deze plugin heb je een aansluiting nodig bij LENS Verkeersleermiddelen. Je kunt contact opnemen via %1$s of telefonisch via %2$s', 'theorie-examen-training'),
                    '<a href="mailto:support@lensmedia.nl">support@lensmedia.nl</a>',
                    '<a href="tel:+31384601818">038-4601818</a>'
                );
            ?></p>
            <?php settings_errors(); ?>

            <?php if (is_wp_error($lists)) { ?>
                <div class="notice notice-error"><p><?php echo esc_html($lists->get_error_message()); ?></p></div>
            <?php } elseif ($lists) { ?>
                <div class="notice notice-success"><p><?php
                    esc_html_e('Succesvol verbonden.', 'theorie-examen-training');
                    if ($lists['skipped']) {
                        /* translators: %d: number of exams */
                        echo ' '.esc_html(sprintf(__('%d examens zonder uuid worden niet getoond.', 'theorie-examen-training'), $lists['skipped']));
                    }
                ?></p></div>
            <?php } ?>

            <form method="post" action="options.php">
                <?php settings_fields('tet'); ?>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><label for="tet-environment"><?php esc_html_e('Omgeving', 'theorie-examen-training'); ?></label></th>
                        <td>
                            <select id="tet-environment" name="<?php echo esc_attr($name); ?>[environment]">
                                <option value="test" <?php selected(self::get('environment'), 'test'); ?>><?php esc_html_e('Test', 'theorie-examen-training'); ?></option>
                                <option value="live" <?php selected(self::get('environment'), 'live'); ?>><?php esc_html_e('Live', 'theorie-examen-training'); ?></option>
                            </select>
                            <p class="description"><?php esc_html_e('Op live wordt elk gestart examen door LENS Media in rekening gebracht.', 'theorie-examen-training'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="tet-username"><?php esc_html_e('E-mailadres account', 'theorie-examen-training'); ?></label></th>
                        <td><input id="tet-username" class="regular-text" type="text" autocomplete="off" name="<?php echo esc_attr($name); ?>[username]" value="<?php echo esc_attr(self::get('username')); ?>" <?php disabled(defined('TET_API_USERNAME')); ?>></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="tet-password"><?php esc_html_e('Wachtwoord', 'theorie-examen-training'); ?></label></th>
                        <td>
                            <input id="tet-password" class="regular-text" type="password" autocomplete="new-password" name="<?php echo esc_attr($name); ?>[password]" value="" placeholder="<?php echo self::get('password') ? '••••••••' : ''; ?>" <?php disabled(defined('TET_API_PASSWORD')); ?>>
                            <p class="description"><?php esc_html_e('Leeg laten om het huidige wachtwoord te houden. Liever niet in de database? Zet TET_API_USERNAME en TET_API_PASSWORD in wp-config.php.', 'theorie-examen-training'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="tet_buy_page"><?php esc_html_e('Aankooppagina', 'theorie-examen-training'); ?></label></th>
                        <td><?php wp_dropdown_pages([
                            'id' => 'tet_buy_page',
                            'name' => esc_attr($name.'[buy_page]'),
                            'selected' => absint(self::get('buy_page')),
                            'show_option_none' => esc_html__('Winkelpagina', 'theorie-examen-training'),
                            'option_none_value' => '0',
                        ]); ?>
                            <p class="description"><?php esc_html_e('Hier komen klanten die credits willen kopen, en bezoekers die het demo-examen hebben afgesloten.', 'theorie-examen-training'); ?></p>
                        </td>
                    </tr>
                    <?php foreach ([
                        'text_start' => __('Knop: examen starten', 'theorie-examen-training'),
                        'text_demo' => __('Knop: demo starten', 'theorie-examen-training'),
                    ] as $key => $label) { ?>
                        <tr>
                            <th scope="row"><label for="tet-<?php echo esc_attr($key); ?>"><?php echo esc_html($label); ?></label></th>
                            <td><input id="tet-<?php echo esc_attr($key); ?>" class="regular-text" type="text" name="<?php echo esc_attr($name.'['.$key.']'); ?>" value="<?php echo esc_attr(self::get($key)); ?>" placeholder="<?php echo esc_attr(self::default_text($key)); ?>"></td>
                        </tr>
                    <?php } ?>
                </table>
                <?php submit_button(); ?>
            </form>

            <?php if (is_array($lists)) {
                self::overview($lists);
            }
            self::tokens();
            self::copy_script(); ?>
        </div>
        <?php
    }

    /** Number of exams and demos for every category and language, with their shortcodes. */
    private static function overview(array $lists): void
    {
        $demos = array_filter($lists['assessments'], static fn (array $assessment): bool => $assessment['demo']);

        self::table(
            __('Beschikbare examens', 'theorie-examen-training'),
            __('Zet deze shortcodes op een pagina naar keuze. Iedereen kan de examens daar zien, starten kan alleen met credits. Maak voor alles wat je verkoopt een pagina, anders kunnen klanten hun credits niet gebruiken.', 'theorie-examen-training'),
            array_diff_key($lists['assessments'], $demos),
            TET_Exams::SHORTCODE_EXAMS,
            true
        );
        self::table(
            __("Gratis demo's", 'theorie-examen-training'),
            __('Zet deze shortcodes op een pagina naar keuze. Bezoekers kunnen een demo zonder account maken en gaan daarna naar je aankooppagina.', 'theorie-examen-training'),
            $demos,
            TET_Demo::SHORTCODE
        );
    }

    /** @param bool $history also a row for the history of the customer */
    private static function table(string $title, string $description, array $assessments, string $tag, bool $history = false): void
    {
        $rows = [];
        foreach ($assessments as $assessment) {
            // An exam can belong to several categories, 0 is for exams without any.
            foreach ($assessment['categories'] ?: [0] as $id) {
                $rows[$id][$assessment['locale']] = ($rows[$id][$assessment['locale']] ?? 0) + 1;
            }
        }
        ksort($rows);
        ?>
        <h2><?php echo esc_html($title); ?></h2>
        <p><?php echo esc_html($description); ?></p>
        <table class="widefat striped" style="table-layout:fixed">
            <thead><tr>
                <th scope="col" style="width:14%"><?php esc_html_e('Categorie', 'theorie-examen-training'); ?></th>
                <th scope="col" style="width:10%"><?php esc_html_e('Taal', 'theorie-examen-training'); ?></th>
                <th scope="col" style="width:7%"><?php esc_html_e('Aantal', 'theorie-examen-training'); ?></th>
                <th scope="col" style="width:14%"><?php esc_html_e('Pagina', 'theorie-examen-training'); ?></th>
                <th scope="col"><?php esc_html_e('Shortcode', 'theorie-examen-training'); ?></th>
            </tr></thead>
            <tbody>
            <?php foreach ($rows as $id => $locales) {
                ksort($locales);
                foreach ($locales as $locale => $count) { ?>
                    <tr>
                        <td><?php echo esc_html($id ? TET_API::category_label($id) : __('Zonder categorie', 'theorie-examen-training')); ?></td>
                        <td><?php echo esc_html('' === $locale ? __('Onbekend', 'theorie-examen-training') : TET_API::locale_label($locale)); ?></td>
                        <td><?php echo esc_html($count); ?></td>
                        <td><?php self::page_link(TET_Exams::page_for($id, $locale, $tag), $history && TET_Shop::sells($id, $locale)); ?></td>
                        <td><?php $id && '' !== $locale ? self::copyable(TET_API::shortcode($tag, $id, $locale), true) : print '–'; ?></td>
                    </tr>
                <?php }
            } ?>
            </tbody>
            <tfoot>
                <tr>
                    <th scope="row" colspan="2"><?php esc_html_e('Totaal', 'theorie-examen-training'); ?></th>
                    <td><?php echo esc_html(count($assessments)); ?></td>
                    <td></td>
                    <td></td>
                </tr>
                <?php if ($history) { ?>
                    <tr>
                        <th scope="row" colspan="3"><?php esc_html_e('Geschiedenis van de klant', 'theorie-examen-training'); ?></th>
                        <td><?php self::page_link(TET_Exams::history_page()); ?></td>
                        <td><?php self::copyable('['.TET_Exams::SHORTCODE_HISTORY.']', true); ?></td>
                    </tr>
                <?php } ?>
            </tfoot>
        </table>
        <?php
    }

    /** @param bool $sold customers buy these exams, so they need the page */
    private static function page_link(int $page, bool $sold = false): void
    {
        if ($page) {
            printf('<a href="%s">%s</a>', esc_url(get_permalink($page)), esc_html(get_the_title($page)));
        } elseif ($sold) {
            echo '<strong style="color:#b32d2e">'.esc_html__('Ontbreekt', 'theorie-examen-training').'</strong><br>'.esc_html__('Wordt al verkocht', 'theorie-examen-training');
        } else {
            echo '–';
        }
    }

    private static function tokens(): void
    {
        $months = TET_Credits::tokens_per_month();
        ?>
        <h2><?php esc_html_e('Tokens per maand', 'theorie-examen-training'); ?></h2>
        <p><?php
            echo esc_html('live' === self::get('environment')
                ? __('Elk gestart examen gebruikt één token. Dit zijn de tokens die deze website op live heeft aangevraagd; de factuur van LENS Media is leidend.', 'theorie-examen-training')
                : __('Elk gestart examen gebruikt één token. Dit zijn de tokens die deze website op de testomgeving heeft aangevraagd.', 'theorie-examen-training'));
        ?></p>
        <table class="widefat striped">
            <thead><tr>
                <th scope="col"><?php esc_html_e('Maand', 'theorie-examen-training'); ?></th>
                <th scope="col"><?php esc_html_e('Tokens', 'theorie-examen-training'); ?></th>
            </tr></thead>
            <tbody>
            <?php foreach ($months as $month => $count) { ?>
                <tr>
                    <td><?php echo esc_html(wp_date('F Y', strtotime($month.'-15'))); ?></td>
                    <td><?php echo esc_html(number_format_i18n($count)); ?></td>
                </tr>
            <?php } ?>
            <?php if (!$months) { ?>
                <tr><td colspan="2"><?php esc_html_e('Nog geen tokens aangevraagd.', 'theorie-examen-training'); ?></td></tr>
            <?php } ?>
            </tbody>
            <?php if ($months) { ?>
                <tfoot><tr>
                    <th scope="row"><?php esc_html_e('Totaal', 'theorie-examen-training'); ?></th>
                    <td><?php echo esc_html(number_format_i18n(array_sum($months))); ?></td>
                </tr></tfoot>
            <?php } ?>
        </table>
        <?php
    }

    private static function copyable(string $text, bool $spread = false): void
    {
        ?>
        <div style="display:flex;flex-wrap:wrap;align-items:center;gap:.5em;<?php echo $spread ? 'justify-content:space-between' : ''; ?>">
            <code><?php echo esc_html($text); ?></code>
            <button type="button" class="button button-small tet-copy" aria-live="polite" data-copy="<?php echo esc_attr($text); ?>"><?php esc_html_e('Kopiëren', 'theorie-examen-training'); ?></button>
        </div>
        <?php
    }

    private static function copy_script(): void
    {
        ?>
        <script>
        document.querySelectorAll('.tet-copy').forEach((button) => {
            const label = button.textContent;
            button.addEventListener('click', async () => {
                let copied = true;
                try {
                    await navigator.clipboard.writeText(button.dataset.copy);
                } catch (error) {
                    // The clipboard API only exists on https.
                    getSelection().selectAllChildren(button.previousElementSibling);
                    copied = document.execCommand('copy');
                }
                button.textContent = copied ? <?php echo wp_json_encode(__('Gekopieerd', 'theorie-examen-training')); ?> : label;
                setTimeout(() => { button.textContent = label; }, 2000);
            });
        });
        </script>
        <?php
    }
}
