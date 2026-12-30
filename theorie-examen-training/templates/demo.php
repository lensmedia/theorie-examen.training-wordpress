<?php
/**
 * De gratis demo-examens van de shortcode [theorie_examen_demo categorie="B" taal="nl"].
 *
 * Aanpassen? Kopieer dit bestand naar de map van je (child-)thema:
 * jouw-thema/theorie-examen-training/demo.php
 *
 * Laat het formulier met de verborgen velden staan, anders start de demo niet.
 *
 * @version 1.13.0
 *
 * @var array  $demos        Demo's met title, label (categorie en taal), description, image en fields.
 * @var string $message      Melding na een afgebroken demo, meestal leeg.
 * @var string $action       Adres waar de demo start.
 * @var string $exams_url    Pagina waar de klant de gekochte examens start, leeg als die er niet is.
 * @var string $button_class Knopklassen van WooCommerce en je thema.
 */

defined('ABSPATH') || exit;
?>
<style>
    :where(.tet-demo) { display: grid; grid-template-columns: repeat(auto-fill, minmax(min(16em, 100%), 1fr)); gap: 1.5em; }
    :where(.tet-demo-message) { padding: 1em; border: 1px solid rgba(128, 128, 128, .5); border-radius: 4px; }
    .tet-demo .tet-demo-start.tet-demo-start { font-size: .85em; }
</style>

<?php if ($message) { ?>
    <p class="tet-demo-message" role="status"><?php echo esc_html($message); ?></p>
<?php } ?>

<div class="tet-demo">
    <?php foreach ($demos as $demo) { ?>
        <form method="post" action="<?php echo esc_url($action); ?>">
            <p><strong><?php echo esc_html($demo['title']); ?></strong><br>
            <?php echo esc_html($demo['label']); ?>
            <?php if ($demo['description']) { ?><br><?php echo esc_html($demo['description']); ?><?php } ?></p>
            <?php foreach ($demo['fields'] as $name => $value) { ?>
                <input type="hidden" name="<?php echo esc_attr($name); ?>" value="<?php echo esc_attr($value); ?>">
            <?php } ?>
            <p>
                <button class="<?php echo esc_attr($button_class); ?> tet-demo-start"><?php echo esc_html(TET_Settings::text('text_demo')); ?></button>
                <a href="<?php echo esc_url(TET_Settings::buy_url()); ?>"><?php esc_html_e('Meer examens kopen', 'theorie-examen-training'); ?></a>
            </p>
        </form>
    <?php } ?>
</div>

<?php if ($exams_url) { ?>
    <p class="tet-demo-login"><?php esc_html_e('Heb je al examens gekocht?', 'theorie-examen-training'); ?>
        <a href="<?php echo esc_url($exams_url); ?>"><?php esc_html_e('Ga naar je examens', 'theorie-examen-training'); ?></a></p>
<?php } ?>
