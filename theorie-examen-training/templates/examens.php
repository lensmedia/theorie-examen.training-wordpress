<?php
/**
 * De examens van de shortcode [theorie_examens categorie="B" taal="nl"].
 *
 * Aanpassen? Kopieer dit bestand naar de map van je (child-)thema:
 * jouw-thema/theorie-examen-training/examens.php
 *
 * Laat in het formulier de regel met wp_nonce_field() en de naam en waarde van
 * de knop staan, anders start het examen niet.
 *
 * @version 1.13.0
 *
 * @var int    $balance      Aantal credits.
 * @var array  $exams        Per examen: title, description, image, passed, failed, button (tekst) en
 *                           buy_url (aankooppagina als er geen credits voor zijn, anders leeg).
 * @var string $login_url    Adres om in te loggen, leeg als de bezoeker al is ingelogd.
 * @var string $action       Adres van het formulier.
 * @var string $button_class Knopklassen van WooCommerce en je thema.
 */

defined('ABSPATH') || exit;

$thumb = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M1 21h4V9H1v12zm22-11c0-1.1-.9-2-2-2h-6.3l1-4.6v-.3c0-.4-.2-.8-.4-1.1L14.2 1 7.6 7.6C7.2 8 7 8.5 7 9v10c0 1.1.9 2 2 2h9c.8 0 1.5-.5 1.8-1.2l3-7.1c.1-.2.2-.5.2-.7v-2z"/></svg>';
?>
<style>
    :where(.tet-balance) { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1em; margin-bottom: 1.5em; }
    /* De afbeeldingen zijn 300 x 300 pixels: groter dan 20em worden ze onscherp. */
    .tet-exams { display: grid; grid-template-columns: repeat(3, minmax(0, 20em)); gap: 1.25em; margin: 0 0 2em; padding: 0; list-style: none; }
    @media (max-width: 600px) { .tet-exams { grid-template-columns: minmax(0, 20em); justify-content: center; } }
    .tet-exams > .tet-exam { position: relative; margin: 0; }
    :where(.tet-exam) { display: flex; flex-direction: column; box-sizing: border-box; overflow: hidden; border: 1px solid rgba(128, 128, 128, .35); border-radius: 6px; }
    :where(.tet-image) { position: relative; }
    :where(.tet-image img) { display: block; width: 100%; height: auto; aspect-ratio: 1; object-fit: cover; }
    :where(.tet-no-image .tet-results) { padding: 1em 1em 0; }
    :where(.tet-body) { display: flex; flex: 1; flex-direction: column; gap: .75em; padding: .85em; }
    :where(.tet-body form, .tet-body .tet-buy) { margin: auto 0 0; text-align: center; }
    .tet-body .tet-start.tet-start, .tet-body a.tet-buy.tet-buy { box-sizing: border-box; width: 100%; padding-left: .5em; padding-right: .5em; font-size: .85em; }
    /* Zonder credits gaat een klik op het hele vak naar de aankooppagina. */
    .tet-exam a.tet-buy.tet-buy { position: static; }
    .tet-exam a.tet-buy::after { content: ""; position: absolute; inset: 0; }
    :where(.tet-results) { display: flex; gap: .75em; font-size: .85em; line-height: 1; }
    :where(.tet-image .tet-results) { position: absolute; top: .75em; right: .75em; padding: .4em .6em; border-radius: 2em; background: rgba(255, 255, 255, .92); color: #222; }
    :where(.tet-results span) { display: inline-flex; align-items: center; gap: .3em; }
    :where(.tet-results svg) { width: 1.25em; height: 1.25em; fill: currentColor; }
    :where(.tet-passed svg) { color: #1a7f37; }
    :where(.tet-failed svg) { color: #c62828; transform: rotate(180deg); }
</style>

<div class="tet-balance">
    <?php if ($login_url) { ?>
        <span class="tet-login"><?php esc_html_e('Voor deze examens heb je credits nodig. Heb je die al?', 'theorie-examen-training'); ?>
            <a href="<?php echo esc_url($login_url); ?>"><?php esc_html_e('Log in', 'theorie-examen-training'); ?></a></span>
    <?php } else { ?>
        <strong><?php
            /* translators: %d: number of credits */
            echo esc_html(sprintf(_n('Je hebt nog %d examencredit.', 'Je hebt nog %d examencredits.', $balance, 'theorie-examen-training'), $balance));
        ?></strong>
    <?php } ?>
</div>

<?php if (!$exams) { ?>
    <p><?php esc_html_e('Er zijn op dit moment geen examens beschikbaar. Probeer het later opnieuw.', 'theorie-examen-training'); ?></p>
<?php } ?>

<ul class="tet-exams">
    <?php foreach ($exams as $uuid => $exam) { ?>
        <li class="tet-exam">
            <div class="<?php echo $exam['image'] ? 'tet-image' : 'tet-no-image'; ?>">
            <?php if ($exam['image']) { ?><img src="<?php echo esc_url($exam['image']); ?>" alt="" loading="lazy"><?php } ?>
            <?php if ($exam['passed'] || $exam['failed']) {
                /* translators: %d: number of times */
                $passed = sprintf(__('%d keer geslaagd', 'theorie-examen-training'), $exam['passed']);
                /* translators: %d: number of times */
                $failed = sprintf(__('%d keer gezakt', 'theorie-examen-training'), $exam['failed']);
                ?>
                <div class="tet-results">
                    <span class="tet-passed" role="img" aria-label="<?php echo esc_attr($passed); ?>" title="<?php echo esc_attr($passed); ?>"><?php echo $thumb.(int) $exam['passed']; ?></span>
                    <span class="tet-failed" role="img" aria-label="<?php echo esc_attr($failed); ?>" title="<?php echo esc_attr($failed); ?>"><?php echo $thumb.(int) $exam['failed']; ?></span>
                </div>
            <?php } ?>
            </div>
            <div class="tet-body">
            <strong><?php echo esc_html($exam['title']); ?></strong>
            <?php if ($exam['description']) { ?><span><?php echo esc_html($exam['description']); ?></span><?php } ?>

            <?php if (!$exam['buy_url']) { ?>
                <form method="post" action="<?php echo esc_url($action); ?>">
                    <?php wp_nonce_field('tet_start', '_wpnonce', false); ?>
                    <button class="<?php echo esc_attr($button_class); ?> tet-start" name="tet_start" value="<?php echo esc_attr($uuid); ?>"><?php echo esc_html($exam['button']); ?></button>
                </form>
            <?php } else { ?>
                <a class="<?php echo esc_attr($button_class); ?> tet-buy" href="<?php echo esc_url($exam['buy_url']); ?>"><?php echo esc_html($exam['button']); ?></a>
            <?php } ?>
            </div>
        </li>
    <?php } ?>
</ul>
