<?php

defined('ABSPATH') || exit;

/** Client for https://github.com/lensmedia/theorie-examen.training-public/wiki */
final class TET_API
{
    public const STATE_DEFAULT = 0;
    public const STATE_USED = 1;
    public const STATE_INVALIDATED = 2;
    public const STATE_EXPIRED = 4;
    public const STATE_REMOVED = 8;

    private const CACHE = 'tet_lists';

    public static function base_url(): string
    {
        if (defined('TET_BASE_URL')) {
            return untrailingslashit(TET_BASE_URL);
        }

        return 'live' === TET_Settings::get('environment')
            ? 'https://theorie-examen.training'
            : 'https://test.theorie-examen.training';
    }

    /**
     * Requests one token. Tokens are invoiced when they are generated, so only
     * call this when an exam really starts, and never retry automatically.
     */
    public static function generate_token(): string|WP_Error
    {
        $response = self::get('/tokens/generate/1');
        if (is_wp_error($response)) {
            return $response;
        }

        $token = $response['tokens'][0]['token'] ?? '';
        if (!is_string($token) || !preg_match('~^[a-f\d]{32}$~i', $token)) {
            return self::error('Antwoord bevat geen geldig token.');
        }

        return $token;
    }

    /**
     * @param string[] $tokens
     *
     * @return array<string, array>|WP_Error token details, keyed by token
     */
    public static function tokens(array $tokens): array|WP_Error
    {
        $result = [];
        foreach (array_chunk($tokens, 50) as $chunk) {
            $response = self::get('/tokens/'.implode(',', $chunk));
            if (is_wp_error($response)) {
                return $response;
            }

            // One token is returned as is, several are wrapped.
            foreach ($response['tokens'] ?? [$response] as $token) {
                if (isset($token['token'], $token['state'])) {
                    $result[$token['token']] = $token;
                }
            }
        }

        return $result;
    }

    /**
     * Exams and categories, cached for an hour. When the server is unreachable
     * the last known lists are used.
     *
     * @return array{assessments: array<string, array>, categories: array<int, string>, skipped: int}|WP_Error
     */
    public static function lists(bool $refresh = false): array|WP_Error
    {
        $key = md5(TET_VERSION.'|'.self::base_url().'|'.TET_Settings::get('username'));
        $cache = get_option(self::CACHE);
        if (!is_array($cache) || ($cache['key'] ?? '') !== $key) {
            $cache = null;
        }

        if ($cache && !$refresh && $cache['expires'] > time()) {
            return $cache;
        }

        $assessments = self::get('/assessments');
        $categories = is_wp_error($assessments) ? $assessments : self::get('/categories');
        if (is_wp_error($categories)) {
            if (!$cache || $refresh) {
                return $categories;
            }

            $cache['expires'] = time() + 5 * MINUTE_IN_SECONDS;
            update_option(self::CACHE, $cache, false);

            return $cache;
        }

        $cache = ['key' => $key, 'expires' => time() + HOUR_IN_SECONDS, 'assessments' => [], 'categories' => [], 'skipped' => 0];
        foreach ($categories as $category) {
            $description = (string) ($category['description'] ?? '');
            $cache['categories'][(int) $category['id']] = $category['title'].('' !== $description ? ' ('.$description.')' : '');
        }

        foreach ($assessments as $assessment) {
            // Exams are referenced by uuid only: `id` changes from number to string on 1 February 2027.
            $uuid = $assessment['uuid'] ?? null;
            if (!is_string($uuid) || !wp_is_uuid($uuid)) {
                ++$cache['skipped'];
                continue;
            }

            $cache['assessments'][$uuid] = [
                'uuid' => $uuid,
                'title' => (string) ($assessment['title'] ?? ''),
                'description' => (string) ($assessment['description'] ?? ''),
                'image' => (string) ($assessment['image'] ?? ''),
                'locale' => (string) ($assessment['locale'] ?? ''),
                'demo' => !empty($assessment['demo']),
                'categories' => array_map(
                    static fn ($category): int => (int) (is_array($category) ? $category['id'] : $category),
                    (array) ($assessment['categories'] ?? [])
                ),
            ];
        }

        update_option(self::CACHE, $cache, false);

        return $cache;
    }

    /** Whether credits for this category and language (0 and '' mean all) can be used for the exam. */
    public static function matches(array $assessment, int $category_id, string $locale): bool
    {
        return (!$category_id || in_array($category_id, $assessment['categories'], true))
            && ('' === $locale || $locale === $assessment['locale']);
    }

    /** Short name: labels look like "B (Personenauto)". */
    public static function category_title(int $category_id): string
    {
        $lists = self::lists();

        return explode(' (', is_wp_error($lists) ? '' : $lists['categories'][$category_id] ?? '')[0];
    }

    /** Accepts the short name ("B") as well as the number. Returns 0 for no category, -1 when unknown. */
    public static function category_id(string $wanted): int
    {
        if ('' === $wanted) {
            return 0;
        }

        $lists = self::lists();
        foreach (is_wp_error($lists) ? [] : array_keys($lists['categories']) as $id) {
            if ($wanted === (string) $id || 0 === strcasecmp($wanted, self::category_title($id))) {
                return $id;
            }
        }

        return -1;
    }

    /** A shortcode for one category and language. */
    public static function shortcode(string $tag, int $category_id, string $locale): string
    {
        $title = self::category_title($category_id);

        // Quotes and brackets would break the shortcode, the number always works.
        return sprintf('[%s categorie="%s" taal="%s"]', $tag, preg_match('~^[\w -]+$~u', $title) ? $title : $category_id, $locale);
    }

    public static function category_label(int $category_id): string
    {
        if (!$category_id) {
            return __('Alle categorieën', 'theorie-examen-training');
        }

        $lists = self::lists();

        /* translators: %d: category number */
        return (is_wp_error($lists) ? null : $lists['categories'][$category_id] ?? null)
            ?? sprintf(__('Categorie %d', 'theorie-examen-training'), $category_id);
    }

    public static function locale_label(string $locale): string
    {
        return match ($locale) {
            '' => __('Alle talen', 'theorie-examen-training'),
            'nl' => __('Nederlands', 'theorie-examen-training'),
            'en' => __('Engels', 'theorie-examen-training'),
            // theorie-examen.training uses "be" for nl_BE.
            'be' => __('Nederlands (België)', 'theorie-examen-training'),
            'de' => __('Duits', 'theorie-examen-training'),
            'fr' => __('Frans', 'theorie-examen-training'),
            default => strtoupper($locale),
        };
    }

    public static function scope_label(int $category_id, string $locale): string
    {
        return self::category_label($category_id).', '.self::locale_label($locale);
    }

    private static function get(string $path): array|WP_Error
    {
        $response = wp_remote_get(self::base_url().'/api/v1'.$path, [
            'timeout' => 20,
            'redirection' => 0,
            'headers' => [
                'Accept' => 'application/json',
                'Authorization' => 'Basic '.base64_encode(TET_Settings::get('username').':'.TET_Settings::get('password')),
            ],
        ]);

        if (is_wp_error($response)) {
            return self::error($response->get_error_message());
        }

        $status = wp_remote_retrieve_response_code($response);
        if (in_array($status, [401, 403], true)) {
            return self::error('Inloggen mislukt, controleer e-mailadres en wachtwoord.');
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);
        if (200 !== $status || !is_array($body)) {
            return self::error('Onverwacht antwoord (HTTP '.$status.').');
        }

        return $body;
    }

    private static function error(string $message): WP_Error
    {
        $message = 'theorie-examen.training: '.$message;
        wc_get_logger()->error($message, ['source' => 'theorie-examen-training']);

        return new WP_Error('tet_api', $message);
    }
}
