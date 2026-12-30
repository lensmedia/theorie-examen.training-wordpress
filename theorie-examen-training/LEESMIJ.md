# Theorie Examen Training voor WooCommerce

Verkoop theorie-examens via je eigen webshop. Je bepaalt zelf de prijs, en betalen gaat via de betaalprovider die je al in WooCommerce gebruikt.

## Installeren

1. Ga naar **Plugins > Plugin toevoegen > Plugin uploaden** en kies het zipbestand. WooCommerce moet actief zijn (WordPress 6.5+, PHP 8.1+).
2. Ga naar **WooCommerce > Theorie-examens** en vul het e-mailadres en wachtwoord van je account bij theorie-examen.training in. Begin met de omgeving **Test**.
3. Kies de **Aankooppagina**: daar komt iedereen die zonder credits op een examen klikt, en wie het demo-examen heeft gedaan. Zonder keuze is dat de winkelpagina.
4. Maak een product en vul bij **Examencredits** in hoeveel examens de klant krijgt. Kies daaronder de **examencategorie** en **examentaal**. Dit kan ook per variatie, bijvoorbeeld 5 of 10 examens, of Nederlands en Engels.
5. Zet het gratis demo-examen op een pagina (zie hieronder).
6. Maak pagina's voor de examens die je verkoopt, met de shortcodes (zie hieronder), en zet ze in het menu van je website.
7. Doe een proefbestelling. Werkt alles, zet de omgeving dan op **Live**.

Je kunt de inloggegevens ook in `wp-config.php` zetten met `TET_API_USERNAME` en `TET_API_PASSWORD`.

## Zo werkt het

- Na betaling krijgt de klant de credits. In de bestelmail en op de bedankpagina staat een link naar de pagina met die examens.
- Credits gelden alleen voor de categorie en taal van het gekochte product. Die liggen vast bij de aankoop, ook als je het product later wijzigt.
- Eén credit is één examen. De credit wordt afgeschreven zodra het examen opent.
- Gaat er iets mis, dan kan de klant hetzelfde examen tot twee uur na de start hervatten, zonder extra credit.
- Na het inleveren kan de klant de antwoorden nakijken tot het examen wordt gesloten. Daarna komt de klant terug op de pagina waar het examen is gestart en is het examen niet meer te openen.
- Een examen dat na twee uur niet is ingeleverd, verloopt. De credit is dan gebruikt.
- Voor examencredits is een klantaccount nodig. Bij het afrekenen wordt dat automatisch aangemaakt.

## Updates

Nieuwe versies verschijnen onder **Plugins**, net als bij andere plugins. Daar kun je ook automatische updates inschakelen. Je instellingen, credits en pagina's blijven staan. Pas je de plugin aan, doe dat dan met een kopie van een sjabloon in je thema (zie **Opmaak**), want wijzigingen in de plugin zelf verdwijnen bij een update.

WordPress kijkt twee keer per dag of er een nieuwe versie is. De plugin moet daarvoor ingeschakeld zijn.

## Pagina's met examens

Maak pagina's met deze shortcodes. Ze staan met een kopieerknop onder **WooCommerce > Theorie-examens**.

- `[theorie_examens categorie="B" taal="nl"]` toont de Nederlandse examens voor categorie B.
- `[theorie_examen_geschiedenis]` toont de gemaakte examens van de klant.

Bij de examens zijn een categorie en taal verplicht. Wil je er meer op één pagina, zet dan meer shortcodes neer.

Iedereen kan de examens zien, ook bezoekers zonder account. Alleen wie is ingelogd en credits heeft voor de categorie en taal, kan een examen starten. Anderen komen na een klik op een examen op de aankooppagina. Bezoekers zien ook een link om in te loggen. De geschiedenis is alleen zichtbaar na inloggen.

De plugin herkent zelf op welke pagina's de shortcodes staan; in de admin zie je die per categorie en taal. Maak een pagina voor elke categorie en taal die je verkoopt: zonder pagina kan een klant de credits niet gebruiken. Ontbreekt er een, dan staat dat in rood in de admin en bij het product.

Na een examen komt de klant terug op de pagina waar het is gestart.

De plugin zet zelf geen uitleg bij de examens. Die schrijf je op de pagina, bijvoorbeeld:

> Eén credit is één examen. Gaat er iets mis, dan kun je hetzelfde examen tot twee uur na de start hervatten. Na het inleveren kun je je antwoorden nakijken tot je het examen sluit.

## Gratis demo-examen

Er is een demo per categorie en taal. Bezoekers hebben er geen account of credits voor nodig. Na afloop komen ze op de aankooppagina. Sluiten ze de demo te vroeg of gaat er iets mis, dan komen ze met een korte melding terug op de pagina met de demo en kunnen ze het opnieuw proberen.

Onder **WooCommerce > Theorie-examens** zie je hoeveel examens en demo's er per categorie en taal zijn. Daar staan ook de shortcodes met een kopieerknop.

`[theorie_examen_demo categorie="B" taal="nl"]` toont de Nederlandse demo voor categorie B. Een categorie en taal zijn verplicht. Wil je meer demo's op een pagina, zet dan meer shortcodes neer, bijvoorbeeld in kolommen.

## Geslaagd of gezakt

Bij elk examen ziet de klant hoe vaak die is geslaagd en gezakt. Dat telt vanaf versie 1.3.0; van eerder gemaakte examens is de uitslag niet bekend.

In de geschiedenis staat ook het aantal fouten, vanaf versie 1.9.0. Vragen die niet zijn beantwoord, tellen als fout. Is het aantal niet bekend, dan staat er een streepje.

De uitslag komt binnen via een verzoek aan je website met `tet_result` in het adres. Een beveiligingsplugin of firewall mag dat niet blokkeren: het inleveren mislukt dan. De klant kan het examen daarna zonder extra credit opnieuw maken, maar zonder uitslag. In de logs staat dan een waarschuwing.

Op een lokale website (`localhost`, `.local` of `.test`) wordt geen uitslag bijgehouden, omdat browsers dat blokkeren.

## Tokens per maand

Onder **WooCommerce > Theorie-examens** staat hoeveel tokens deze website per maand heeft aangevraagd, voor de gekozen omgeving. Eén gestart examen is één token. Hervatten kost geen nieuw token en demo's tellen niet mee. Tokens van verwijderde klanten blijven meetellen.

## Opmaak

Alles behalve het examen zelf kun je aanpassen:

- **Kleuren, lettertypen en knoppen:** die komen uit je thema. Bij een blokthema wijzig je de knoppen onder **Weergave > Editor > Stijlen**.
- **Knopteksten:** die wijzig je onder **WooCommerce > Theorie-examens**.
- **Eigen CSS:** gebruik bijvoorbeeld `.tet-start`, `.tet-buy`, `.tet-demo-start`, `.tet-demo`, `.tet-demo-message`, `.tet-balance`, `.tet-tab`, `.tet-exam`, `.tet-results` en `.tet-history`.
- **De hele indeling en alle teksten:** kopieer `templates/examens.php`, `templates/geschiedenis.php` of `templates/demo.php` uit de plugin naar de map `theorie-examen-training` in je (child-)thema en pas de kopie aan. Zo blijft je versie staan bij een update.

De winkel, het afrekenen en Mijn account zijn gewone WooCommerce-pagina's. De shortcodes kun je op elke pagina tussen je eigen tekst en afbeeldingen zetten.

## Terugbetalen en credits teruggeven

- Bij annuleren of volledig terugbetalen vervallen de ongebruikte credits. Gebruikte credits blijven gebruikt.
- Betaal je een deel terug, vul dan ook het **aantal** in. Alleen een bedrag terugbetalen verandert het saldo niet.
- Wil je een klant een credit geven, maak dan een bestelling van € 0 met een examenproduct en zet die op **Afgerond**.
- Bij rembours worden credits pas toegekend als de bestelling is afgerond.

## Problemen

Meldingen staan onder **WooCommerce > Status > Logs**, bij `theorie-examen-training`.

Kom je er niet uit?

- **Vragen over je account, bestellingen, credits of examens:** mail naar [support@lensmedia.nl](mailto:support@lensmedia.nl) of bel 038-4601818.
- **Fouten in de plugin en ideeën:** meld ze bij de [issues op GitHub](https://github.com/lensmedia/theorie-examen.training-wordpress/issues). Vermeld de versie van de plugin, WordPress en WooCommerce.

Issues zijn voor iedereen te lezen. Zet er dus geen wachtwoorden of klantgegevens in, ook niet in schermafbeeldingen of logs.
