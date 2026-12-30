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
        add_filter('all_plugins', [self::class, 'details_link']);
        add_filter('plugin_row_meta', [self::class, 'documentation_link'], 10, 2);
    }

    /** WordPress shows "View details" for plugins with a slug, which it only knows after finding a release. */
    public static function details_link(array $plugins): array
    {
        $file = plugin_basename(TET_FILE);
        if (isset($plugins[$file])) {
            $plugins[$file]['slug'] = self::SLUG;
        }

        return $plugins;
    }

    public static function documentation_link(array $links, string $file): array
    {
        if (plugin_basename(TET_FILE) === $file) {
            $links[] = sprintf(
                '<a href="%s" target="_blank" rel="noopener">%s</a>',
                esc_url(self::documentation()),
                esc_html__('Documentatie', 'theorie-examen-training')
            );
        }

        return $links;
    }

    private static function documentation(): string
    {
        return self::repository().'/blob/main/theorie-examen-training/LEESMIJ.md';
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

        $header = get_file_data(TET_FILE, [
            'name' => 'Plugin Name',
            'description' => 'Description',
            'author' => 'Author',
            'author_uri' => 'Author URI',
            'version' => 'Version',
            'requires' => 'Requires at least',
            'requires_php' => 'Requires PHP',
            'tested' => 'Tested up to',
        ]);
        // Without a connection the window shows the installed version.
        $latest = self::latest();
        $info = self::info($latest ?? $header);

        return (object) ($info + [
            'name' => $header['name'],
            'author' => sprintf('<a href="%s">%s</a>', esc_url($header['author_uri']), esc_html($header['author'])),
            'homepage' => self::repository(),
            'download_link' => $latest ? $info['package'] : '',
            'last_updated' => (string) ($latest['date'] ?? ''),
            'sections' => [
                'description' => sprintf(
                    '<p>%s</p><p>%s</p><p><a href="%s" target="_blank">%s</a></p>',
                    esc_html($header['description']),
                    esc_html__('Je klanten kopen credits in je WooCommerce-webshop en starten daarmee theorie-examens op je website. Je bepaalt zelf de prijs, en betalen gaat via je eigen betaalprovider.', 'theorie-examen-training'),
                    esc_url(self::documentation()),
                    esc_html__('Bekijk de documentatie', 'theorie-examen-training')
                ),
                'changelog' => $latest ? wp_kses_post((string) ($latest['changelog'] ?? '')) : self::changelog(),
            ],
        ]);
    }

    /** The changes of the installed version, in the same form as maak-release.sh makes them. */
    private static function changelog(): string
    {
        $html = '';
        foreach (file(dirname(TET_FILE).'/WIJZIGINGEN.md', FILE_IGNORE_NEW_LINES) ?: [] as $line) {
            $html .= match (substr($line, 0, 2)) {
                '##' => '<h4>'.esc_html(trim($line, '# ')).'</h4>',
                '- ' => '<ul><li>'.esc_html(substr($line, 2)).'</li></ul>',
                default => '',
            };
        }

        return str_replace('</ul><ul>', '', $html);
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
