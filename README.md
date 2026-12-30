# Theorie Examen Training voor WooCommerce

WordPress-plugin waarmee partners theorie-examens van [theorie-examen.training](https://theorie-examen.training) verkopen via hun eigen webshop.

- `theorie-examen-training/`: de plugin. De handleiding staat in [LEESMIJ.md](theorie-examen-training/LEESMIJ.md).
- `testsite/`: een lokale WordPress met WooCommerce en de plugin, op http://localhost:8090.
- `maak-release.sh`: maakt de bestanden voor een release.

## Testsite starten

Nodig: Docker. Maak eenmalig `testsite/.env` op basis van `testsite/.env.voorbeeld` en kies zelf de wachtwoorden. Daarna:

```sh
cd testsite
docker compose up -d
docker compose run --rm cli
```

Vul in de admin onder **WooCommerce > Theorie-examens** de gegevens van je testaccount in. Op een lokale site komt geen uitslag binnen, omdat browsers dat blokkeren.

## Nieuwe versie uitbrengen

1. Verhoog het versienummer in `theorie-examen-training/theorie-examen-training.php` (twee keer) en beschrijf de wijzigingen bovenaan in `theorie-examen-training/WIJZIGINGEN.md`.
2. Voer `./maak-release.sh` uit.
3. Maak een release met de tag `v` plus het versienummer, bijvoorbeeld `v1.14.0`, en voeg `theorie-examen-training.zip` en `update.json` toe.

Websites met de plugin vinden de nieuwe versie dan vanzelf. Dat werkt alleen als deze repo openbaar is.

## Licentie

Copyright LENS Verkeersleermiddelen. Uitgebracht onder de [GNU General Public License](LICENSE), versie 2 of later.
