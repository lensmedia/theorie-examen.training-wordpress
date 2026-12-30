<?php

defined('ABSPATH') || exit;

/**
 * Credit administration.
 *
 * grants:   one row per order line, `quantity` bought and `used` so far. Valid
 *           for one category and language, where 0 and '' mean all.
 * attempts: one row per used credit, holding the token of that exam. `passed`
 *           is null as long as the result is unknown.
 *
 * An attempt whose token is still in the default state was never opened by the
 * customer. It counts as an available credit and is used for the next start.
 */
final class TET_Credits
{
    public static function init(): void
    {
        add_action('deleted_user', static function (int $user_id): void {
            global $wpdb;
            $wpdb->delete(self::table('grants'), ['user_id' => $user_id], '%d');
            // Kept without the customer, as LENS Media invoices these tokens.
            $wpdb->update(self::table('attempts'), ['user_id' => 0], ['user_id' => $user_id], '%d', '%d');
        });
    }

    public static function table(string $name): string
    {
        global $wpdb;

        return $wpdb->prefix.'tet_'.$name;
    }

    public static function install(): void
    {
        global $wpdb;
        require_once ABSPATH.'wp-admin/includes/upgrade.php';

        $charset = $wpdb->get_charset_collate();
        $grants = self::table('grants');
        $attempts = self::table('attempts');

        dbDelta("CREATE TABLE $grants (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            user_id bigint(20) unsigned NOT NULL,
            order_id bigint(20) unsigned NOT NULL,
            order_item_id bigint(20) unsigned NOT NULL,
            quantity int(10) unsigned NOT NULL,
            used int(10) unsigned NOT NULL DEFAULT 0,
            category_id bigint(20) unsigned NOT NULL DEFAULT 0,
            locale varchar(8) NOT NULL DEFAULT '',
            created_at datetime NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY order_item_id (order_item_id),
            KEY user_id (user_id)
        ) $charset;");

        dbDelta("CREATE TABLE $attempts (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            user_id bigint(20) unsigned NOT NULL,
            grant_id bigint(20) unsigned NOT NULL,
            assessment_uuid varchar(64) NOT NULL,
            title varchar(255) NOT NULL,
            token varchar(32) NOT NULL,
            base_url varchar(191) NOT NULL,
            state smallint(5) unsigned NOT NULL DEFAULT 0,
            created_at datetime NOT NULL,
            used_at datetime DEFAULT NULL,
            expires_at datetime DEFAULT NULL,
            passed tinyint(1) DEFAULT NULL,
            errors smallint(5) unsigned DEFAULT NULL,
            send_result tinyint(1) NOT NULL DEFAULT 1,
            PRIMARY KEY  (id),
            UNIQUE KEY token (token),
            KEY user_id (user_id)
        ) $charset;");

        update_option('tet_db_version', TET_VERSION);
        update_option('tet_flush_rewrite', 1);
    }

    /**
     * Makes the grant of an order line match what is paid for. Safe to repeat.
     * Credits that are already used are never taken back.
     *
     * @return int number of credits added (or removed when negative)
     */
    public static function sync_grant(int $user_id, int $order_id, int $item_id, int $target, int $category_id = 0, string $locale = ''): int
    {
        global $wpdb;
        $table = self::table('grants');

        $before = $wpdb->get_var($wpdb->prepare("SELECT quantity FROM $table WHERE order_item_id = %d", $item_id));
        if (null === $before) {
            if ($target < 1) {
                return 0;
            }

            return (int) $wpdb->query($wpdb->prepare(
                "INSERT IGNORE INTO $table (user_id, order_id, order_item_id, quantity, category_id, locale, created_at) VALUES (%d, %d, %d, %d, %d, %s, %s)",
                $user_id,
                $order_id,
                $item_id,
                $target,
                $category_id,
                $locale,
                current_time('mysql', true)
            )) ? $target : 0;
        }

        $wpdb->query($wpdb->prepare("UPDATE $table SET quantity = GREATEST(used, %d) WHERE order_item_id = %d", max(0, $target), $item_id));

        return (int) $wpdb->get_var($wpdb->prepare("SELECT quantity FROM $table WHERE order_item_id = %d", $item_id)) - (int) $before;
    }

    public static function order_has_grant(int $order_id): bool
    {
        global $wpdb;

        return (bool) $wpdb->get_var($wpdb->prepare('SELECT 1 FROM '.self::table('grants').' WHERE order_id = %d AND quantity > 0 LIMIT 1', $order_id));
    }

    /**
     * All grants of a customer, the most specific first and then the oldest.
     * `available` includes a token that was fetched but never opened.
     *
     * @return object[]
     */
    public static function grants(int $user_id): array
    {
        global $wpdb;

        $grants = $wpdb->get_results($wpdb->prepare(
            'SELECT * FROM '.self::table('grants')." WHERE user_id = %d AND quantity > 0 ORDER BY (category_id > 0) + (locale <> '') DESC, id",
            $user_id
        ));
        $unopened = array_count_values(wp_list_pluck(self::attempts($user_id, [TET_API::STATE_DEFAULT]), 'grant_id'));

        foreach ($grants as $grant) {
            $grant->category_id = (int) $grant->category_id;
            $grant->available = $grant->quantity - $grant->used + ($unopened[$grant->id] ?? 0);
        }

        return $grants;
    }

    /** The grant that pays for an exam. */
    public static function grant_for(array $grants, array $assessment): ?object
    {
        foreach ($grants as $grant) {
            if ($grant->available > 0 && TET_API::matches($assessment, $grant->category_id, $grant->locale)) {
                return $grant;
            }
        }

        return null;
    }

    private static function spend(int $grant_id): bool
    {
        global $wpdb;

        return (bool) $wpdb->query($wpdb->prepare('UPDATE '.self::table('grants').' SET used = used + 1 WHERE id = %d AND used < quantity', $grant_id));
    }

    /**
     * @param int[] $states
     *
     * @return object[] newest first
     */
    public static function attempts(int $user_id, array $states, int $limit = 1000): array
    {
        global $wpdb;

        return $wpdb->get_results($wpdb->prepare(
            'SELECT * FROM '.self::table('attempts').' WHERE user_id = %d AND base_url = %s AND state IN ('.implode(',', array_map('intval', $states)).') ORDER BY id DESC LIMIT %d',
            $user_id,
            TET_API::base_url(),
            $limit
        ));
    }

    public static function attempt(int $user_id, int $attempt_id): ?object
    {
        global $wpdb;

        return $wpdb->get_row($wpdb->prepare('SELECT * FROM '.self::table('attempts').' WHERE id = %d AND user_id = %d', $attempt_id, $user_id));
    }

    /** Proves that a request from the exam page belongs to this attempt, without a login. */
    public static function key(object $attempt): string
    {
        return wp_hash('tet|'.$attempt->id.'|'.$attempt->token);
    }

    public static function attempt_by_key(int $attempt_id, string $key): ?object
    {
        global $wpdb;

        $attempt = $wpdb->get_row($wpdb->prepare('SELECT * FROM '.self::table('attempts').' WHERE id = %d', $attempt_id));

        return $attempt && hash_equals(self::key($attempt), $key) ? $attempt : null;
    }

    /** @param int|null $errors number of wrong answers, null when unknown */
    public static function set_result(int $attempt_id, bool $passed, ?int $errors): void
    {
        global $wpdb;
        $wpdb->update(self::table('attempts'), ['passed' => (int) $passed, 'errors' => $errors], ['id' => $attempt_id]);
    }

    /** The next time this exam is opened, it does not send its result. */
    public static function skip_result(int $attempt_id): void
    {
        global $wpdb;
        $wpdb->update(self::table('attempts'), ['send_result' => 0], ['id' => $attempt_id]);
    }

    /** @return array<string, object> number of times `passed` and `failed`, by exam */
    public static function results(int $user_id): array
    {
        global $wpdb;

        return $wpdb->get_results($wpdb->prepare(
            'SELECT assessment_uuid, SUM(passed = 1) AS passed, SUM(passed = 0) AS failed FROM '.self::table('attempts').'
            WHERE user_id = %d AND base_url = %s AND passed IS NOT NULL GROUP BY assessment_uuid',
            $user_id,
            TET_API::base_url()
        ), OBJECT_K);
    }

    /**
     * Number of tokens this website requested, from the current server.
     *
     * @return array<string, int> by month (Y-m), newest first
     */
    public static function tokens_per_month(): array
    {
        global $wpdb;

        $hours = $wpdb->get_results($wpdb->prepare(
            // By hour, so the months follow the time zone of the website.
            "SELECT DATE_FORMAT(created_at, '%%Y-%%m-%%d %%H:00:00') AS hour, COUNT(*) AS tokens FROM ".self::table('attempts').'
            WHERE base_url = %s GROUP BY hour ORDER BY hour DESC',
            TET_API::base_url()
        ));

        $months = [];
        foreach ($hours as $row) {
            $month = wp_date('Y-m', strtotime($row->hour.' UTC'));
            $months[$month] = ($months[$month] ?? 0) + (int) $row->tokens;
        }

        return $months;
    }

    /** Fetches the current state of all tokens that may still change. */
    public static function refresh(int $user_id): bool|WP_Error
    {
        global $wpdb;

        $open = self::attempts($user_id, [TET_API::STATE_DEFAULT, TET_API::STATE_USED]);
        if (!$open) {
            return true;
        }

        $tokens = TET_API::tokens(wp_list_pluck($open, 'token'));
        if (is_wp_error($tokens)) {
            return $tokens;
        }

        foreach ($open as $attempt) {
            $token = $tokens[$attempt->token] ?? null;
            if (!$token) {
                continue;
            }

            $data = [
                'state' => (int) $token['state'],
                'used_at' => self::to_mysql($token['used_at'] ?? null),
                'expires_at' => self::to_mysql($token['expires_at'] ?? null),
            ];

            // The server decides which exam a token belongs to once it is used.
            $uuid = $token['used_for_assessment']['uuid'] ?? null;
            if ($uuid && $uuid !== $attempt->assessment_uuid) {
                $lists = TET_API::lists();
                $data['assessment_uuid'] = $uuid;
                $data['title'] = is_wp_error($lists) ? $attempt->title : ($lists['assessments'][$uuid]['title'] ?? $attempt->title);
            }

            $wpdb->update(self::table('attempts'), $data, ['id' => $attempt->id]);
        }

        return true;
    }

    /**
     * Returns the attempt to play the exam with: the running one when there is
     * one, otherwise a new one for a single credit.
     */
    public static function start(int $user_id, array $assessment): object
    {
        global $wpdb;

        // Prevents a double click from spending two credits.
        $lock = 'tet_'.md5(DB_NAME.$wpdb->prefix.$user_id);
        if ('1' !== (string) $wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s, 30)', $lock))) {
            return new WP_Error('tet_busy');
        }

        try {
            return self::start_locked($user_id, $assessment);
        } finally {
            $wpdb->query($wpdb->prepare('SELECT RELEASE_LOCK(%s)', $lock));
        }
    }

    private static function start_locked(int $user_id, array $assessment): object
    {
        global $wpdb;

        $refreshed = self::refresh($user_id);
        if (is_wp_error($refreshed)) {
            return $refreshed;
        }

        foreach (self::attempts($user_id, [TET_API::STATE_USED]) as $attempt) {
            if ($attempt->assessment_uuid === $assessment['uuid']) {
                return $attempt;
            }
        }

        $grant = self::grant_for(self::grants($user_id), $assessment);
        if (!$grant) {
            return new WP_Error('tet_no_credits');
        }

        $exam = ['assessment_uuid' => $assessment['uuid'], 'title' => $assessment['title'], 'grant_id' => $grant->id];

        // A token is not tied to an exam until it is opened, so an unopened one
        // can be used here. Its credit moves along to the grant of this exam.
        $unopened = self::attempts($user_id, [TET_API::STATE_DEFAULT], 1)[0] ?? null;
        if ($unopened) {
            if ($unopened->grant_id !== $grant->id) {
                if (!self::spend((int) $grant->id)) {
                    return new WP_Error('tet_no_credits');
                }
                $wpdb->query($wpdb->prepare('UPDATE '.self::table('grants').' SET used = used - 1 WHERE id = %d AND used > 0', $unopened->grant_id));
            }
            $wpdb->update(self::table('attempts'), $exam, ['id' => $unopened->id]);

            return self::attempt($user_id, (int) $unopened->id);
        }

        // Token first, credit second: if anything fails here the customer keeps the credit.
        $token = TET_API::generate_token();
        if (is_wp_error($token)) {
            return $token;
        }

        if (!self::spend((int) $grant->id)) {
            return new WP_Error('tet_no_credits');
        }

        $wpdb->insert(self::table('attempts'), $exam + [
            'user_id' => $user_id,
            'token' => $token,
            'base_url' => TET_API::base_url(),
            'created_at' => current_time('mysql', true),
        ]);

        return self::attempt($user_id, (int) $wpdb->insert_id) ?? new WP_Error('tet_api');
    }

    private static function to_mysql(?string $date): ?string
    {
        $timestamp = $date ? strtotime($date) : false;

        return $timestamp ? gmdate('Y-m-d H:i:s', $timestamp) : null;
    }
}
