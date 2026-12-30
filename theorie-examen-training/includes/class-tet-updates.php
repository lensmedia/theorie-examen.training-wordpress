<?php

defined('ABSPATH') || exit;

/**
 * Lets WordPress update this plugin from the releases on GitHub.
 *
 * WordPress asks for updates itself, because of the "Update URI" in the plugin
 * header. Every release holds two files: the plugin as a zip, and update.json
 * with the version and the changes. That file is a normal download, so shops on
 * the same server do not run into the request limit of the GitHub API.
 */
final class TET_Updates
{
    private const SLUG = 'theorie-examen-training';

    public static function init(): void
    {
        add_filter('update_plugins_github.com', [self::class, 'check'], 10, 3);
        add_filter('plugins_api', [self::class, 'details'], 10, 3);
    }

    /** The Update URI, so the address is in one place. */
    private static function repository(): string
    {
        return untrailingslashit(get_file_data(TET_FILE, ['uri' => 'Update URI'])['uri']);
    }

    /** @return array<string, mixed>|null the contents of update.json, null when it can not be read */
    private static function latest(): ?array
    {
        static $latest = false;
        if (false !== $latest) {
            return $latest;
        }

        $response = wp_remote_get(self::repository().'/releases/latest/download/update.json', [
            'timeout' => 10,
            'limit_response_size' => 200 * KB_IN_BYTES,
            // WordPress would send the address of the shop.
            'user-agent' => self::SLUG.'/'.TET_VERSION,
        ]);
        $data = 200 === wp_remote_retrieve_response_code($response) ? json_decode(wp_remote_retrieve_body($response), true) : null;

        return $latest = is_array($data) && preg_match('~^\d+\.\d+\.\d+$~', (string) ($data['version'] ?? '')) ? $data : null;
    }

    /** WordPress compares the versions and shows the update. */
    public static function check(mixed $update, array $plugin, string $file): mixed
    {
        if (plugin_basename(TET_FILE) !== $file) {
            return $update;
        }

        $latest = self::latest();

        return $latest ? self::info($latest) + ['url' => self::repository()] : $update;
    }

    /** The window behind "View details". */
    public static function details(mixed $result, string $action, mixed $args): mixed
    {
        if ('plugin_information' !== $action || self::SLUG !== ($args->slug ?? '')) {
            return $result;
        }

        $latest = self::latest();
        if (!$latest) {
            return new WP_Error('tet_update', __('De informatie over de nieuwste versie kon niet worden opgehaald. Probeer het later opnieuw.', 'theorie-examen-training'));
        }

        $info = self::info($latest);

        return (object) ($info + [
            'name' => 'Theorie Examen Training voor WooCommerce',
            'author' => 'LENS Verkeersleermiddelen',
            'homepage' => self::repository(),
            'download_link' => $info['package'],
            'last_updated' => (string) ($latest['date'] ?? ''),
            'sections' => ['changelog' => wp_kses_post((string) ($latest['changelog'] ?? ''))],
        ]);
    }

    /** @return array<string, string> */
    private static function info(array $latest): array
    {
        return [
            'slug' => self::SLUG,
            'version' => $latest['version'],
            // Built here, so update.json can never point to another address.
            'package' => self::repository().'/releases/download/v'.$latest['version'].'/'.self::SLUG.'.zip',
            'requires' => (string) ($latest['requires'] ?? ''),
            'requires_php' => (string) ($latest['requires_php'] ?? ''),
            'tested' => (string) ($latest['tested'] ?? ''),
        ];
    }
}
