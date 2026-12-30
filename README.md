# Theorie Examen Training voor WooCommerce

Verkoop theorie-examens via je eigen webshop. Je klanten kopen credits in je WooCommerce-webshop en starten daarmee theorie-examens op je website. Je bepaalt zelf de prijs, en betalen gaat via je eigen betaalprovider.

## Wat heb je nodig?

- Een website met WordPress 6.5 of hoger en PHP 8.1 of hoger
- De gratis plugin [WooCommerce](https://nl.wordpress.org/plugins/woocommerce/)
- Een account bij theorie-examen.training. Heb je dat nog niet? Mail naar [support@lensmedia.nl](mailto:support@lensmedia.nl) of bel 038-4601818.

## Installeren

1. Download `theorie-examen-training.zip` bij de [nieuwste versie](https://github.com/lensmedia/theorie-examen.training-wordpress/releases/latest). Pak het bestand niet uit. Gebruik niet de groene knop **Code** op deze pagina, want dat zipbestand werkt niet in WordPress.
2. Ga in WordPress naar **Plugins > Plugin toevoegen** en klik op **Plugin uploaden**.
3. Kies het zipbestand, klik op **Nu installeren** en daarna op **Plugin activeren**.

## Instellen

1. Ga naar **WooCommerce > Theorie-examens** en vul het e-mailadres en wachtwoord van je account in. Begin met de omgeving **Test**.
2. Maak een product en vul in hoeveel **examencredits** de klant krijgt. Kies ook de examencategorie en examentaal.
3. Maak een pagina voor de examens en zet daar de shortcode op, bijvoorbeeld:

   ```
   [theorie_examens categorie="B" taal="nl"]
   ```

   De juiste shortcodes staan klaar om te kopiëren onder **WooCommerce > Theorie-examens**.
4. Doe een proefbestelling. Werkt alles, zet de omgeving dan op **Live**.

In de [handleiding](theorie-examen-training/LEESMIJ.md) lees je meer, bijvoorbeeld over gratis demo-examens, de geschiedenis van je klanten en de opmaak.

## Updates

Nieuwe versies verschijnen vanzelf onder **Plugins** in WordPress. Je instellingen en de credits van je klanten blijven bewaard.

## Hulp nodig?

- **Vragen over je account, bestellingen, credits of examens:** mail naar [support@lensmedia.nl](mailto:support@lensmedia.nl) of bel 038-4601818.
- **Fouten in de plugin en ideeën:** meld ze bij de [issues](https://github.com/lensmedia/theorie-examen.training-wordpress/issues). Die zijn voor iedereen te lezen, dus zet er geen wachtwoorden of klantgegevens in.

Werk je zelf aan de plugin? Lees dan [ONTWIKKELEN.md](ONTWIKKELEN.md).

## Licentie

Copyright LENS Verkeersleermiddelen. Uitgebracht onder de [GNU General Public License](LICENSE), versie 2 of later.
