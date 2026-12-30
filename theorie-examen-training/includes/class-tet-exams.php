<?php

defined('ABSPATH') || exit;

/**
 * The exams of a customer: list, start, resume and return.
 *
 * Pages with [theorie_examens categorie="B" taal="nl"] show the exams to
 * everyone, but only customers with credits can start. The history is on
 * pages with [theorie_examen_geschiedenis].
 */
final class TET_Exams
{
    public const SHORTCODE_EXAMS = 'theorie_examens';
    public const SHORTCODE_HISTORY = 'theorie_examen_geschiedenis';

    // Codes from the exam page itself.
    private const CLOSED = 73700;
    private const HAND_IN_FAILED = 737084;

    public static function init(): void
    {
        add_shortcode(self::SHORTCODE_EXAMS, [self::class, 'exams_shortcode']);
        add_shortcode(self::SHORTCODE_HISTORY, [self::class, 'history_shortcode']);

        add_action('init', [self::class, 'flush'], 99);
        add_action('init', [self::class, 'handle_result'], 0);
        add_action('init', [self::class, 'handle_return'], 1);
        add_action('template_redirect', [self::class, 'handle_request']);
    }

    /** @param int $page a page with one of the shortcodes, the customer account when it is gone */
    public static function url(array $args = [], int $page = 0): string
    {
        return add_query_arg($args, self::page_url($page) ?? wc_get_page_permalink('myaccount'));
    }

    private static function page_url(int $page): ?string
    {
        return ($page && 'publish' === get_post_status($page) ? get_permalink($page) : null) ?: null;
    }

    /**
     * Published pages with the shortcode for exams or demos.
     *
     * @return array<int, array{page: int, category: int, locale: string}>
     */
    public static function pages(string $tag = self::SHORTCODE_EXAMS): array
    {
        static $found = [];
        if (isset($found[$tag])) {
            return $found[$tag];
        }

        $pages = [];
        foreach (self::posts_with($tag) as $post) {
            preg_match_all('/'.get_shortcode_regex([$tag]).'/', $post->post_content, $matches);
            foreach ($matches[3] as $attributes) {
                $attributes = shortcode_atts(['categorie' => '', 'taal' => ''], shortcode_parse_atts($attributes));
                $category = TET_API::category_id($attributes['categorie']);
                $locale = strtolower($attributes['taal']);
                if ($category > 0 && '' !== $locale) {
                    $pages[] = ['page' => (int) $post->ID, 'category' => $category, 'locale' => $locale];
                }
            }
        }

        return $found[$tag] = $pages;
    }

    /** The page with the history of the customer, 0 when there is none. */
    public static function history_page(): int
    {
        foreach (self::posts_with(self::SHORTCODE_HISTORY) as $post) {
            if (has_shortcode($post->post_content, self::SHORTCODE_HISTORY)) {
                return (int) $post->ID;
            }
        }

        return 0;
    }

    /** @return object[] published pages that mention a shortcode, oldest first */
    private static function posts_with(string $tag): array
    {
        global $wpdb;

        return $wpdb->get_results($wpdb->prepare(
            "SELECT ID, post_content FROM $wpdb->posts WHERE post_type = 'page' AND post_status = 'publish' AND post_password = '' AND post_content LIKE %s ORDER BY ID",
            '%'.$wpdb->esc_like('['.$tag).'%'
        ));
    }

    /** The page with the exams (or demos) of a category and language, 0 when there is none. */
    public static function page_for(int $category, string $locale, string $tag = self::SHORTCODE_EXAMS): int
    {
        foreach (self::pages($tag) as $page) {
            if ($page['category'] === $category && $page['locale'] === $locale) {
                return $page['page'];
            }
        }

        return 0;
    }

    /** The page the customer is on, 0 when it is not a single page. */
    private static function current_page(): int
    {
        return is_singular() ? get_queried_object_id() : 0;
    }

    public static function exams_shortcode(array|string $attributes): string
    {
        $attributes = shortcode_atts(['categorie' => '', 'taal' => ''], $attributes, self::SHORTCODE_EXAMS);

        return self::shortcode(static function () use ($attributes): void {
            $category = TET_API::category_id($attributes['categorie']);
            $locale = strtolower($attributes['taal']);
            if ($category < 1 || '' === $locale) {
                if (current_user_can('manage_woocommerce')) {
                    echo '<p>'.esc_html__('Deze shortcode heeft een geldige categorie en taal nodig. Kopieer hem opnieuw onder WooCommerce > Theorie-examens. Alleen beheerders zien deze melding.', 'theorie-examen-training').'</p>';
                }

                return;
            }

            self::render($category, $locale);
        });
    }

    public static function history_shortcode(): string
    {
        return self::shortcode(static function (): void {
            TET_Credits::refresh(get_current_user_id());
            self::template('geschiedenis.php', ['history' => self::history()]);
        }, true);
    }

    private static function shortcode(callable $render, bool $customers_only = false): string
    {
        // Only for visitors, not for SEO plugins or the editor.
        if (doing_action('wp_head') || !function_exists('wc_print_notice') || (defined('REST_REQUEST') && REST_REQUEST)) {
            return '';
        }

        // A page can hold several shortcodes, but needs one form.
        static $form = false;

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only shows the login form.
        $login = !is_user_logged_in() && ($customers_only || isset($_GET['tet_login']));
        if ($login || is_user_logged_in()) {
            self::no_cache();
        }

        ob_start();
        if ($login && !$form) {
            $form = true;
            echo '<div id="tet-login">';
            wc_get_template('myaccount/form-login.php');
            echo '</div>';
        }
        if (!$customers_only || is_user_logged_in()) {
            $render();
        }
        $html = trim((string) ob_get_clean());

        return '' === $html ? '' : '<div class="woocommerce">'.$html.'</div>';
    }

    /** Cache plugins skip the WooCommerce account, but do not know about pages with a shortcode. */
    private static function no_cache(): void
    {
        defined('DONOTCACHEPAGE') || define('DONOTCACHEPAGE', true);
        if (!headers_sent()) {
            nocache_headers();
        }
    }

    /** Older versions had a page in the customer account, of which the address must be forgotten. */
    public static function flush(): void
    {
        if (get_option('tet_flush_rewrite')) {
            delete_option('tet_flush_rewrite');
            flush_rewrite_rules(false);
        }
    }

    /**
     * Receives the result, posted by the exam page in the customer's browser
     * when the exam is handed in.
     *
     * The exam throws the customer out when this fails, so always answer with
     * success, also when the result cannot be stored.
     */
    public static function handle_result(): void
    {
        // phpcs:disable WordPress.Security.NonceVerification -- the key replaces the nonce.
        if (!isset($_GET['tet_result'])) {
            return;
        }

        $attempt = TET_Credits::attempt_by_key(absint($_GET['tet_result']), sanitize_key($_GET['key'] ?? ''));
        // phpcs:enable

        $result = 'POST' === ($_SERVER['REQUEST_METHOD'] ?? '') ? json_decode((string) file_get_contents('php://input'), true) : null;
        if ($attempt && is_scalar($result['passed'] ?? null)) {
            // The wiki shows the text "false" here, the exam page sends a boolean.
            // Wrong and unanswered questions by subject, empty when all answers are right.
            $errors = $result['subject_errors'] ?? null;
            $errors = is_array($errors) ? min(999, array_sum(array_map('absint', $errors))) : null;
            TET_Credits::set_result((int) $attempt->id, wp_validate_boolean($result['passed']), $errors);
        }

        nocache_headers();
        $origin = get_http_origin();
        if ($origin && in_array($origin, [TET_API::base_url(), $attempt->base_url ?? ''], true)) {
            header('Access-Control-Allow-Origin: '.$origin);
            header('Access-Control-Allow-Credentials: true');
            header('Access-Control-Allow-Methods: POST, OPTIONS');
            header('Access-Control-Allow-Headers: '.preg_replace('~[^\w, -]~', '', $_SERVER['HTTP_ACCESS_CONTROL_REQUEST_HEADERS'] ?? 'Content-Type'));
            header('Vary: Origin');
        }
        status_header(204);
        exit;
    }

    /**
     * Landing point when theorie-examen.training sends the customer back.
     *
     * Errors arrive as a cross-site POST (a 307 redirect), for which browsers
     * leave out the login cookie. Redirecting to a normal page view fixes that.
     */
    public static function handle_return(): void
    {
        // phpcs:disable WordPress.Security.NonceVerification -- only selects a message.
        if (!isset($_GET['tet_return'])) {
            return;
        }

        // After a public demo the visitor goes on to the page that sells exams.
        if ('demo' === $_GET['tet_return']) {
            nocache_headers();
            wp_safe_redirect(TET_Settings::buy_url(), 303);
            exit;
        }

        // The server adds the code to the address, the exam page posts it.
        $code = absint($_GET['code'] ?? $_POST['code'] ?? 0);
        $page = absint($_GET['tet_page'] ?? 0);

        if ('demo_error' === $_GET['tet_return']) {
            nocache_headers();
            wp_safe_redirect(add_query_arg('tet_demo', self::CLOSED === $code ? 'stopped' : 'failed', self::page_url($page) ?? home_url('/')), 303);
            exit;
        }

        $message = '';
        if ('error' === $_GET['tet_return']) {
            $message = match ($code) {
                737060, 737120 => 'expired',
                737070, 737130 => 'finished',
                self::HAND_IN_FAILED => 'hand_in',
                default => 'stopped',
            };
        }

        if ('hand_in' === $message) {
            $attempt = TET_Credits::attempt_by_key(absint($_GET['tet_attempt'] ?? 0), sanitize_key($_GET['key'] ?? ''));
            if ($attempt) {
                TET_Credits::skip_result((int) $attempt->id);
                wc_get_logger()->warning('Inleveren van een examen is mislukt, waarschijnlijk omdat de uitslag niet bij deze website aankwam. Controleer of een beveiligingsplugin of firewall verzoeken met "tet_result" blokkeert.', ['source' => 'theorie-examen-training']);
            }
        }
        // phpcs:enable

        nocache_headers();
        wp_safe_redirect(self::url($message ? ['tet' => $message] : [], $page), 303);
        exit;
    }

    public static function handle_request(): void
    {
        $content = is_singular() ? (string) get_queried_object()->post_content : '';
        // For visitors the exams are the same for everyone, so that page may be cached.
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only shows the login form.
        $personal = is_user_logged_in() || isset($_GET['tet_login']);
        if (($personal && has_shortcode($content, self::SHORTCODE_EXAMS)) || has_shortcode($content, self::SHORTCODE_HISTORY)) {
            self::no_cache();
        }

        if (!is_user_logged_in()) {
            return;
        }

        if (isset($_POST['tet_start'])) {
            if (!wp_verify_nonce(sanitize_key($_POST['_wpnonce'] ?? ''), 'tet_start')) {
                self::redirect(['tet' => 'retry']);
            }

            self::start(sanitize_text_field(wp_unslash($_POST['tet_start'])));
        }

        if (isset($_GET['tet_play'])) {
            self::play(absint($_GET['tet_play']));
        }
    }

    private static function start(string $uuid): void
    {
        $assessment = self::assessments()[$uuid] ?? null;
        // Demo exams refuse real tokens and have their own shortcode.
        if (!$assessment || $assessment['demo']) {
            self::redirect(['tet' => 'unavailable']);
        }

        $attempt = TET_Credits::start(get_current_user_id(), $assessment);
        if (is_wp_error($attempt)) {
            if ('tet_no_credits' === $attempt->get_error_code()) {
                wp_safe_redirect(TET_Settings::buy_url(), 303);
                exit;
            }
            self::redirect(['tet' => match ($attempt->get_error_code()) {
                'tet_busy' => 'retry',
                default => 'offline',
            }]);
        }

        // Redirect first, so going back or reloading can never spend another credit.
        self::redirect(['tet_play' => $attempt->id]);
    }

    private static function play(int $attempt_id): void
    {
        TET_Credits::refresh(get_current_user_id());

        $attempt = TET_Credits::attempt(get_current_user_id(), $attempt_id);
        if (!$attempt) {
            self::redirect();
        }

        match ((int) $attempt->state) {
            TET_API::STATE_DEFAULT, TET_API::STATE_USED => self::launch($attempt),
            TET_API::STATE_EXPIRED => self::redirect(['tet' => 'expired']),
            default => self::redirect(['tet' => 'finished']),
        };
    }

    private static function redirect(array $args = []): never
    {
        nocache_headers();
        wp_safe_redirect(self::url($args, self::current_page()), 303);
        exit;
    }

    /** Browsers block or question requests from a public site to a local one, which would end the exam when it is handed in. */
    private static function is_local(): bool
    {
        return (bool) preg_match('~^(localhost|127\.[\d.]+|\[::1\])$|\.(localhost|local|test)$~', (string) wp_parse_url(home_url(), PHP_URL_HOST));
    }

    /** Posts the customer to the exam, see the wiki page "Launching". */
    private static function launch(object $attempt): never
    {
        $key = TET_Credits::key($attempt);
        // Back to the page where the exam was started.
        $return = add_query_arg('tet_page', self::current_page(), home_url('/'));
        $fields = [
            'assessment' => $attempt->assessment_uuid,
            'token' => $attempt->token,
            'affiliate[callback][success]' => add_query_arg('tet_return', 'done', $return),
            'affiliate[callback][error]' => add_query_arg(['tet_return' => 'error', 'tet_attempt' => $attempt->id, 'key' => $key], $return),
        ];
        if ($attempt->send_result && !self::is_local()) {
            $fields['affiliate[callback][analytics]'] = add_query_arg(['tet_result' => $attempt->id, 'key' => $key], home_url('/'));
        }

        nocache_headers();
        header('Content-Type: text/html; charset=utf-8');
        ?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title><?php esc_html_e('Examen wordt geopend', 'theorie-examen-training'); ?></title>
</head>
<body>
    <form id="tet" method="post" action="<?php echo esc_url($attempt->base_url.'/'); ?>">
        <?php foreach ($fields as $name => $value) { ?>
            <input type="hidden" name="<?php echo esc_attr($name); ?>" value="<?php echo esc_attr($value); ?>">
        <?php } ?>
        <p><?php esc_html_e('Je examen wordt geopend…', 'theorie-examen-training'); ?></p>
        <button><?php esc_html_e('Open examen', 'theorie-examen-training'); ?></button>
    </form>
    <script>document.getElementById('tet').submit();</script>
</body>
</html>
        <?php
        exit;
    }

    /** @return array<string, array> */
    private static function assessments(): array
    {
        $lists = TET_API::lists();

        return is_wp_error($lists) ? [] : $lists['assessments'];
    }

    private static function message(): void
    {
        // Once, also when a page holds several shortcodes.
        static $shown = false;
        if ($shown) {
            return;
        }
        $shown = true;

        $messages = [
            'stopped' => ['notice', __('Het examen is gestopt voordat het was ingeleverd. Je kunt het hieronder hervatten zolang de tijd nog niet om is.', 'theorie-examen-training')],
            'hand_in' => ['error', __('Het inleveren is niet gelukt. Je kunt het examen hieronder opnieuw maken zonder extra credit, zolang de tijd nog niet om is.', 'theorie-examen-training')],
            'expired' => ['error', __('De twee uur voor dit examen zijn voorbij. Je kunt het niet meer hervatten.', 'theorie-examen-training')],
            'finished' => ['notice', __('Dit examen is al ingeleverd en kan niet opnieuw worden geopend.', 'theorie-examen-training')],
            'unavailable' => ['error', __('Dit examen is niet beschikbaar.', 'theorie-examen-training')],
            'offline' => ['error', __('Het examen kon niet worden gestart. Er is geen credit afgeschreven. Probeer het later opnieuw.', 'theorie-examen-training')],
            'retry' => ['error', __('Dat lukte niet. Probeer het opnieuw.', 'theorie-examen-training')],
        ];

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only selects a message.
        $message = $messages[sanitize_key($_GET['tet'] ?? '')] ?? null;
        if ($message) {
            wc_print_notice($message[1], $message[0]);
        }
    }

    /** Block themes style buttons with a class of their own. */
    public static function button_class(): string
    {
        return trim('button '.wc_wp_theme_get_element_class_name('button'));
    }

    /** The customer's attempts, newest first. */
    private static function attempts(): array
    {
        // The attempts of deleted customers are kept for user 0.
        if (!is_user_logged_in()) {
            return [];
        }

        $attempts = TET_Credits::attempts(get_current_user_id(), [TET_API::STATE_USED, TET_API::STATE_INVALIDATED, TET_API::STATE_EXPIRED, TET_API::STATE_REMOVED], 50);
        foreach ($attempts as $attempt) {
            // Checked here too, for when the server could not be reached.
            if (TET_API::STATE_USED === (int) $attempt->state && strtotime($attempt->expires_at.' UTC') <= time()) {
                $attempt->state = TET_API::STATE_EXPIRED;
            }
        }

        return $attempts;
    }

    /** @return array<int, array{title: string, label: string, date: string, errors: string, status: string}> */
    private static function history(): array
    {
        $all = self::assessments();

        return array_map(static fn (object $attempt): array => [
            'title' => $attempt->title,
            'label' => isset($all[$attempt->assessment_uuid]) ? TET_Demo::label($all[$attempt->assessment_uuid]) : '',
            'date' => self::date($attempt->used_at ?? $attempt->created_at, get_option('date_format').' '.get_option('time_format')),
            'errors' => $attempt->errors ?? '',
            'status' => self::status($attempt),
        ], self::attempts());
    }

    private static function render(int $category, string $locale): void
    {
        $user_id = get_current_user_id();
        if ($user_id) {
            TET_Credits::refresh($user_id);
        }

        $grants = array_filter(
            $user_id ? TET_Credits::grants($user_id) : [],
            static fn (object $grant): bool => in_array($grant->category_id, [0, $category], true) && in_array($grant->locale, ['', $locale], true)
        );

        $running = [];
        foreach (self::attempts() as $attempt) {
            if (TET_API::STATE_USED === (int) $attempt->state) {
                $running[$attempt->assessment_uuid] = $attempt;
            }
        }

        $results = $user_id ? TET_Credits::results($user_id) : [];
        $exams = array_filter(
            self::assessments(),
            static fn (array $exam): bool => !$exam['demo'] && TET_API::matches($exam, $category, $locale)
        );

        foreach ($exams as $uuid => &$exam) {
            $exam['passed'] = (int) ($results[$uuid]->passed ?? 0);
            $exam['failed'] = (int) ($results[$uuid]->failed ?? 0);
            $exam['button'] = isset($running[$uuid])
                /* translators: %s: time */
                ? sprintf(__('Hervatten (tot %s)', 'theorie-examen-training'), self::date($running[$uuid]->expires_at, get_option('time_format')))
                : TET_Settings::text('text_start');
            $exam['buy_url'] = isset($running[$uuid]) || TET_Credits::grant_for($grants, $exam) ? '' : TET_Settings::buy_url();
        }
        unset($exam);

        self::message();
        self::template('examens.php', [
            'balance' => array_sum(array_column($grants, 'available')),
            'exams' => $exams,
            'login_url' => $user_id ? '' : self::login_url(),
            'action' => self::url([], self::current_page()),
            'button_class' => self::button_class(),
        ]);
    }

    /** The same page with the login form, so the customer also returns here. */
    private static function login_url(): string
    {
        $page = self::page_url(self::current_page());

        return $page ? add_query_arg('tet_login', 1, $page).'#tet-login' : self::url();
    }

    private static function status(object $attempt): string
    {
        return match ((int) $attempt->state) {
            TET_API::STATE_USED => __('Bezig', 'theorie-examen-training'),
            TET_API::STATE_INVALIDATED => match ($attempt->passed) {
                '1' => __('Geslaagd', 'theorie-examen-training'),
                '0' => __('Gezakt', 'theorie-examen-training'),
                default => __('Ingeleverd', 'theorie-examen-training'),
            },
            TET_API::STATE_EXPIRED => __('Verlopen', 'theorie-examen-training'),
            default => __('Ingetrokken', 'theorie-examen-training'),
        };
    }

    /** Shows a template, or the copy in the folder theorie-examen-training of the theme. */
    public static function template(string $name, array $args): void
    {
        wc_get_template($name, $args, 'theorie-examen-training/', dirname(__DIR__).'/templates/');
    }

    private static function date(string $utc, string $format): string
    {
        return wp_date($format, strtotime($utc.' UTC'));
    }
}
