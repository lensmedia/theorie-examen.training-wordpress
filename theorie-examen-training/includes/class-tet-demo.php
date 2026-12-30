<?php

defined('ABSPATH') || exit;

/**
 * Free demo exams for visitors: [theorie_examen_demo categorie="B" taal="nl"].
 *
 * Demos need no account, credit or real token, so the form goes straight to
 * theorie-examen.training. That also keeps it working on cached pages.
 */
final class TET_Demo
{
    public const SHORTCODE = 'theorie_examen_demo';

    public static function init(): void
    {
        add_shortcode(self::SHORTCODE, [self::class, 'render']);
    }

    public static function render(array|string $attributes): string
    {
        $attributes = shortcode_atts(['categorie' => '', 'taal' => ''], $attributes, self::SHORTCODE);

        $lists = TET_API::lists();
        $category = TET_API::category_id($attributes['categorie']);
        $locale = strtolower($attributes['taal']);
        $demos = is_wp_error($lists) || $category < 1 || '' === $locale ? [] : array_filter(
            $lists['assessments'],
            static fn (array $assessment): bool => $assessment['demo']
                && TET_API::matches($assessment, $category, $locale)
        );

        if (!$demos) {
            return current_user_can('manage_woocommerce')
                ? '<p>'.esc_html__('Geen demo-examen gevonden. De shortcode heeft een categorie en taal nodig. Kopieer hem opnieuw onder WooCommerce > Theorie-examens. Alleen beheerders zien deze melding.', 'theorie-examen-training').'</p>'
                : '';
        }

        $done = add_query_arg('tet_return', 'demo', home_url('/'));
        // Not finished: back to this page, where the visitor can try again.
        $error = add_query_arg(['tet_return' => 'demo_error', 'tet_page' => is_singular() ? get_queried_object_id() : 0], home_url('/'));

        $data = [];
        foreach ($demos as $uuid => $demo) {
            $data[] = [
                'title' => $demo['title'],
                'label' => self::label($demo),
                'description' => $demo['description'],
                'image' => $demo['image'],
                'fields' => [
                    'assessment' => $uuid,
                    'token' => 'demo',
                    'affiliate[callback][success]' => $done,
                    'affiliate[callback][error]' => $error,
                ],
            ];
        }

        $page = TET_Exams::page_for($category, $locale);

        ob_start();
        TET_Exams::template('demo.php', [
            'demos' => $data,
            'message' => self::message(),
            'action' => TET_API::base_url().'/',
            'button_class' => TET_Exams::button_class(),
            'exams_url' => $page ? TET_Exams::url([], $page) : '',
        ]);

        return (string) ob_get_clean();
    }

    private static function message(): string
    {
        // Once, as a page can hold several demos.
        static $shown = false;
        if ($shown) {
            return '';
        }
        $shown = true;

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only selects a message.
        return match (sanitize_key($_GET['tet_demo'] ?? '')) {
            'stopped' => __('Je hebt het proefexamen gesloten voordat het klaar was. Je kunt het gratis opnieuw proberen.', 'theorie-examen-training'),
            'failed' => __('Er ging iets mis met het proefexamen. Probeer het opnieuw.', 'theorie-examen-training'),
            default => '',
        };
    }

    /** Category and language of an exam, as many exams have the same title. */
    public static function label(array $demo): string
    {
        $parts = array_map([TET_API::class, 'category_label'], $demo['categories']);
        if ('' !== $demo['locale']) {
            $parts[] = TET_API::locale_label($demo['locale']);
        }

        return implode(', ', $parts);
    }
}
