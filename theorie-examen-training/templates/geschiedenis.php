<?php
/**
 * De gemaakte examens van de shortcode [theorie_examen_geschiedenis].
 *
 * Aanpassen? Kopieer dit bestand naar de map van je (child-)thema:
 * jouw-thema/theorie-examen-training/geschiedenis.php
 *
 * @version 1.13.0
 *
 * @var array $history Gemaakte examens met title, label (categorie en taal), date,
 *                     errors (aantal fouten, leeg als dat niet bekend is) en status.
 */

defined('ABSPATH') || exit;
?>
<?php if (!$history) { ?>
    <p><?php esc_html_e('Je hebt nog geen examens gemaakt.', 'theorie-examen-training'); ?></p>
<?php } else { ?>
    <table class="shop_table shop_table_responsive tet-history">
        <thead><tr>
            <th><?php esc_html_e('Examen', 'theorie-examen-training'); ?></th>
            <th><?php esc_html_e('Gestart', 'theorie-examen-training'); ?></th>
            <th><?php esc_html_e('Fouten', 'theorie-examen-training'); ?></th>
            <th><?php esc_html_e('Status', 'theorie-examen-training'); ?></th>
        </tr></thead>
        <tbody>
        <?php foreach ($history as $attempt) { ?>
            <tr>
                <td data-title="<?php esc_attr_e('Examen', 'theorie-examen-training'); ?>"><?php echo esc_html($attempt['title']); ?><?php if ($attempt['label']) { ?><br><small><?php echo esc_html($attempt['label']); ?></small><?php } ?></td>
                <td data-title="<?php esc_attr_e('Gestart', 'theorie-examen-training'); ?>"><?php echo esc_html($attempt['date']); ?></td>
                <td data-title="<?php esc_attr_e('Fouten', 'theorie-examen-training'); ?>"><?php echo esc_html('' === $attempt['errors'] ? '–' : $attempt['errors']); ?></td>
                <td data-title="<?php esc_attr_e('Status', 'theorie-examen-training'); ?>"><?php echo esc_html($attempt['status']); ?></td>
            </tr>
        <?php } ?>
        </tbody>
    </table>
<?php } ?>
