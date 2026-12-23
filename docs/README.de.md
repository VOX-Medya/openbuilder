# OpenBuilder: die kostenlose Open-Source-Alternative zu Elementor Pro

[English](../README.md) · [Türkçe](README.tr.md) · **Deutsch** · [Español](README.es.md) · [Français](README.fr.md)

**OpenBuilder ist ein kostenloses WordPress-Plugin unter der GPL, das dem
kostenlosen Elementor-Plugin die professionellen Funktionen eines kostenpflichtigen
Page Builders hinzufügt.** Dazu gehören ein Theme Builder, Formulare, Popups,
Loop-Vorlagen, dynamische Tags, WooCommerce-Widgets, Bewegungseffekte, eigener
Code, eigene Schriften und Icons. Es liest dieselben Widget-Namen, Einstellungen
und Vorlagen wie Elementor Pro. Daher behält eine bestehende Elementor-Pro-Website
beim Wechsel ihr Design: Nichts wird umgewandelt und weder ein Lizenzschlüssel
noch eine jährliche Verlängerung ist nötig.

> OpenBuilder ist ein unabhängiges Projekt. Es ist weder mit Elementor Ltd.
> verbunden noch von Elementor Ltd. befürwortet oder gesponsert. „Elementor“ und
> „Elementor Pro“ sind Marken ihres Inhabers und werden hier ausschließlich zur
> Beschreibung der Kompatibilität genannt.

---

## Warum wechseln?

| | **OpenBuilder** | Elementor Pro |
|---|---|---|
| Preis | **Kostenlos, für beliebig viele Websites** | Jährlich kostenpflichtige Lizenz, ab $60 pro Jahr für eine Website¹ |
| Lizenz | GPL-3.0-or-later, gesamter Code öffentlich | GPL, als Abonnement verkauft |
| Lizenzschlüssel oder Konto | **Keines von beidem** | Für Updates und die Vorlagenbibliothek erforderlich |
| Anzahl der Websites | **Unbegrenzt** | Je nach Tarif (1, 3 oder 25 Websites sowie mehr in Agentur-Tarifen)¹ |
| Wenn Sie nicht mehr zahlen | Nichts ändert sich | Updates und Support enden |
| Pro-Widgets im kostenlosen Elementor-Plugin | 113 Widgets, einschließlich der WooCommerce-Widgets | Inbegriffen |
| Ihre bestehenden Pro-Seiten, Vorlagen, Popups und Formulare | **Bleiben unverändert erhalten, nichts wird umgewandelt** | n/a |
| Upgrade-Hinweise im Editor und Admin | **Entfernt** | n/a |
| Automatisierte Tests | 744 Integrationstests | Nicht öffentlich |

¹ elementor.com/pricing, geprüft am 15. Dezember 2026. Preise und Tarife können sich ändern.

**Kurz gesagt:** Wenn Sie Elementor Pro nur wegen des Theme Builders, der
Formulare, Popups und Pro-Widgets bezahlen, bietet OpenBuilder dieselben
Funktionen kostenlos und erhält die Seiten, die Sie bereits erstellt haben.

## Was OpenBuilder dem kostenlosen Elementor-Plugin hinzufügt

- **Theme Builder.** Vorlagen für Header, Footer, einzelne Beiträge, einzelne
  Seiten, Archive, Suchergebnisse, 404-Seiten, Abschnitte, Produkte,
  Produktarchive und Loop-Elemente, mit Anzeigebedingungen und Theme-Positionen.
  Sie können die Bedingungen auf der Theme-Builder-Seite oder direkt im Editor
  bearbeiten.
- **Formular-Builder.** Ein Formular-Widget mit allen Feldtypen, mehrstufigen
  Formularen und einer Einsendungsübersicht mit Filtern, Sammelaktionen und
  CSV-Export.
  - Aktionen nach dem Absenden: E-Mail, zweite E-Mail, Weiterleitung, Webhook,
    Slack, Discord, Aktivitätsprotokoll, Popup, Collect Submissions und CF7DB.
  - E-Mail-Marketing: Mailchimp, ActiveCampaign, GetResponse, ConvertKit,
    MailerLite, Drip und MailPoet.
- **Popup-Builder.** Auslöser, Zeitregeln und Anzeigebedingungen.
- **Loop-Builder.** Loop-Vorlagen, Loop Grid, Loop Carousel, Taxonomie-Filter
  und Suche.
- **113 Pro-Widgets** unter ihren gewohnten Namen und mit denselben
  Steuerungsschlüsseln. Dazu gehören Posts, Portfolio, Slides, Nav Menu, Price
  Table, Countdown, Flip Box, Animated Headline, Gallery, Media Carousel, Table
  of Contents und die WooCommerce-Widgets.
- **Dynamische Tags.** Die 59 vertrauten Tag-Namen, ACF- und SCF-Tags, 12
  zusätzliche `ob-*`-Tags sowie Ausgabeoptionen: Ersatzwert, Kürzen, Suchen und
  Ersetzen sowie Format.
- **Effekte.** Bewegungseffekte, Sticky-Elemente, Scroll Snap, Seitenübergänge
  und Anzeigebedingungen für Elemente, mit 13 zusätzlichen Bedingungen.
- **Website-Werkzeuge.** Eigenes CSS, eigene Attribute, eigener Code, eigene
  Schriften, eigene Icon-Sets und Adobe Fonts. Außerdem eine Rollenverwaltung
  mit Bearbeitung nur der Inhalte, Modulschalter, ein Migrations-Scan und
  WP-CLI-Befehle.
- **Icons inbegriffen.** Lucide-, Tabler- und Phosphor-Icon-Sets in der
  Icon-Auswahl. Eine Seite lädt nur das Inline-SVG der Icons, die sie verwendet.
- **Kits.** Theme-Vorlagen zusammen mit ihren Anzeigebedingungen exportieren,
  importieren und zurücksetzen.
- **Eigener Code ist nur in der GitHub-Version enthalten.** Im WordPress.org-Paket
  fehlt er, weil das Verzeichnis keine neuen Plugins aufnimmt, mit denen man Skripte einfügen kann.
  Das kostenlose Add-on [OpenBuilder Code](https://github.com/VOX-Medya/openbuilder/releases) ergänzt ihn dort wieder.
- **Eigener Code für das Premium-Add-on kann weiterlaufen.** Schalten Sie das
  Modul „Premium Add-on Hooks“ (`pro-hooks`) ein, das bei neuen Installationen
  aus ist. Die Formular-, Theme-Bedingungs- und Popup-Hooks werden unter ihren ursprünglichen Namen ausgelöst.
  Siehe den [Leitfaden für Entwickler](developers.md).

## In vier Schritten von Elementor Pro wechseln

1. **OpenBuilder auf der Website installieren, so wie sie ist, mit aktivem
   Elementor Pro.** Sie müssen vorher nichts abschalten. Solange beide aktiv
   sind, lässt OpenBuilder seine Kompatibilitätsschicht aus: Elementor Pro
   stellt Ihre Seiten genau wie bisher dar, und OpenBuilder zeigt nur die
   eigenen Seiten im Admin-Bereich.
2. **Die Migrationsprüfung** unter **OpenBuilder › Migration check** ausführen.
   Sie listet die Pro-Widgets und Funktionen auf, die Ihre Seiten verwenden,
   und zeigt, welche davon OpenBuilder darstellt. Sie verändert nichts.
3. **Elementor Pro deaktivieren.** OpenBuilder übernimmt mit denselben Daten:
   Ihre Vorlagen, Popups, Formulare, Bedingungen und dynamischen Tags
   funktionieren wie zuvor. Wenn Sie die Website geprüft haben, können Sie
   Elementor Pro löschen.
4. **Ihre Formular-Integrationen beibehalten.** E-Mail-Marketing-Aktionen lesen
   ihre API-Schlüssel unter **Elementor › Settings › Integrations** aus. Dort
   zuvor gespeicherte Schlüssel funktionieren also weiterhin.

Sie können jederzeit zurückwechseln, da nichts umgewandelt wurde.

## Voraussetzungen

- WordPress 6.8 oder neuer und PHP 7.4 oder neuer.
- Das kostenlose Elementor-Plugin, Version 3.30 oder neuer (getestet bis 4.4.3).

## Installation

1. Das kostenlose Elementor-Plugin installieren und aktivieren.
2. Den Ordner `openbuilder` nach `wp-content/plugins/` kopieren und OpenBuilder
   aktivieren.
3. **OpenBuilder** im Admin-Menü öffnen.

## Status und Tests

- **Version:** 1.2.2, stabil (24. Dezember 2026; erste Version 1.0.0 am 15. Dezember 2026).
- **Geprüft mit:** WordPress 7.2, PHP 8.3 und Elementor 4.4.3.
- **Automatisierte Tests:** 744 Integrationstests.
- **Paritätsprüfung:** Rendert dieselben Seiten mit Elementor Pro und mit
  OpenBuilder aus einer Datenbank und vergleicht das HTML.
- **Live-Websites:** Im Dezember 2026 betreibt der Maintainer OpenBuilder auf
  100 Live-Websites.

## Häufig gestellte Fragen

**Ist OpenBuilder wirklich kostenlos?**
Ja. Es ist GPL-Software ohne kostenpflichtige Stufe, Lizenzschlüssel, Konto oder
Begrenzung der Anzahl an Websites. Wenn Sie damit Geld sparen, können Sie
[das Projekt unterstützen](https://buymeacoffee.com/mehmetaksoy).

**Benötige ich Elementor Pro?**
Nein. OpenBuilder benötigt nur das kostenlose Elementor-Plugin von WordPress.org.

**Werden meine Elementor-Pro-Seiten beim Wechsel beschädigt?**
Sie sind so konzipiert, dass das nicht passiert. OpenBuilder liest dieselben
Widget-Namen, Einstellungsschlüssel, Vorlagentypen, Anzeigebedingungen,
Popup-Einstellungen, Formularfelder und Namen dynamischer Tags und rendert daher,
was bereits gespeichert ist. Führen Sie zuerst die Migrationsprüfung aus: Sie
zeigt vor jeder Änderung, was Ihre Website verwendet und welche dieser Elemente
OpenBuilder abdeckt.

**Kann ich OpenBuilder auf einer Website mit aktivem Elementor Pro installieren?**
Ja, so ist der Wechsel gedacht. Installieren und aktivieren Sie OpenBuilder,
während Elementor Pro aktiv ist; das Dashboard zeigt dann an, dass es neben
Elementor Pro läuft. Solange Elementor Pro aktiv ist, ändert OpenBuilder nichts
an Ihren Seiten. Sobald Sie Elementor Pro deaktivieren, stellt OpenBuilder
dieselben Vorlagen, Popups, Formulare und Bedingungen aus derselben Datenbank
dar. Wir haben das an der Kopie einer fünfsprachigen Live-Website geprüft: Mit
beiden Plugins aktiv waren 40 Seiten identisch mit der Ausgabe von Elementor Pro
allein; nach dem Deaktivieren von Elementor Pro blieb ihr sichtbarer Text
gleich (geprüft mit Version 1.0.0); und das erneute Aktivieren von Elementor Pro stellte die ursprünglichen
Seiten wieder her. Danach können Sie Elementor Pro löschen. Es hat keine
Deinstallationsroutine (geprüft mit Version 4.4.3), daher entfernt das Löschen
nur seine Dateien, und Ihre Inhalte bleiben in der Datenbank.

**Kann ich zu Elementor Pro zurückkehren?**
Ja. Es wird nichts umgewandelt, daher können Sie Elementor Pro jederzeit wieder
aktivieren.

**Funktioniert es mit WooCommerce?**
Ja. Vorlagen für Produkte und Produktarchive sowie Widgets für Produkte,
Warenkorb, Kasse und Mini-Warenkorb sind inbegriffen.

**Wurde OpenBuilder von Elementor entwickelt?**
Nein. Es ist ein unabhängiges Open-Source-Projekt und steht in keiner Verbindung
zu Elementor Ltd.

**Welche Sprachen werden unterstützt?**
Englisch und Türkisch sind vollständig. Deutsch, Spanisch und Französisch sind
maschinengestützte Übersetzungen. Bezeichnungen, die OpenBuilder mit Elementor
gemeinsam hat, stammen in jeder Sprache aus den eigenen Sprachpaketen von
Elementor.

## Sprachen

- **Englisch** (Ausgangssprache) und **Türkisch**: vollständig, 4.174 Zeichen.
- **Deutsch, Spanisch und Französisch:** Die eigenen Texte von OpenBuilder
  (3.806 Zeichen) sind maschinengestützte Übersetzungen, die noch von keiner
  Muttersprachlerin oder keinem Muttersprachler geprüft wurden. Gemeinsam mit
  Elementor verwendete Bezeichnungen stammen aus den Sprachpaketen von
  Elementor.
- **Alle anderen Sprachen:** Bezeichnungen, die OpenBuilder mit Elementor
  gemeinsam hat, stammen aus den Sprachpaketen von Elementor. Die eigenen Texte
  von OpenBuilder bleiben dort vorerst auf Englisch.
- **Eine Sprache hinzufügen:** `languages/openbuilder.pot` übersetzen. Siehe
  [Übersetzungen](developers.md#translations).

## Dokumentation

- [Leitfaden für Entwickler](developers.md) ([Türkçe](developers.tr.md)):
  Hooks, Kompatibilität mit Premium-Hooks, Modulschalter, WP-CLI,
  E-Mail-Marketing-Dienste und Übersetzungen.
- [OpenBuilder vs. Elementor Pro](openbuilder-vs-elementor-pro.md) (Englisch)
- [Vorlagenbibliothek](template-library.md)
- [Von OpenBuilder entfernte Upgrade-Hinweise](promotions.md)
- [Änderungsprotokoll](../CHANGELOG.md)
- [Material von Dritten](../THIRD-PARTY.md)

## Bekannte Lücken

- **REST-Routen:** Die eigenen REST-Pfade des Premium-Add-ons für
  Formular-Einsendungen werden nicht nachgebildet. Die Routen von OpenBuilder
  liegen unter `openbuilder/v1/submissions`.
- **E-Mail-Marketing-Dienste:** Die Aktionen sind mit Tests abgedeckt, in denen
  Dienstantworten simuliert werden. Sie wurden noch nicht mit Live-Konten
  ausgeführt.
- **Ältere Versionen:** WordPress 6.8 wurde mit Elementor 4.1 bis 4.4.3
  getestet. PHP 7.4 wurde nur statisch geprüft und nicht ausgeführt.
- **Mindestversion von Elementor:** 3.30 ist die älteste Version, mit der
  Frontend, Admin und Editor mit jedem Widget fehlerfrei geprüft wurden. Bei
  einer älteren Elementor-Version zeigt OpenBuilder einen Hinweis an und bleibt
  deaktiviert.

## Entwicklung

    # Integration tests against a test site with Elementor and OpenBuilder active
    OB_WP_LOAD=/path/to/wp-load.php phpunit

    # Coding standards (needs WordPress Coding Standards)
    composer install && composer lint

    # Translation template and language files
    wp i18n make-pot . languages/openbuilder.pot --exclude=vendor,tests,node_modules,tools
    wp i18n make-mo languages && wp i18n make-php languages && wp i18n make-json languages

    # Rebuild the minified scripts and styles (esbuild; run npm install once)
    npm run build

    # Rebuild the admin icon sprite (tools/admin-icons.txt) and the icon sets
    # from the pinned lucide-static, @tabler/icons and @phosphor-icons/core packages
    node tools/build-admin-icons.mjs
    npm run build:icon-sets

- **Minifizierte Dateien:** Skripte und Styles werden minifiziert ausgeliefert
  (`*.min.js`, `*.min.css`) und liegen neben ihren lesbaren Quelldateien. Ist
  `SCRIPT_DEBUG` aktiviert, werden stattdessen die Quelldateien geladen.
- **Paritätsprüfung:** Siehe `tests/parity/`.
- **Release-Zip:** `.distignore` listet auf, was nicht enthalten ist
  (Entwicklungsabhängigkeiten, Tests und Build-Tools).

## Das Projekt unterstützen

OpenBuilder wird von [Mehmet Aksoy](https://mehmetaksoy.dev/) entwickelt und
gepflegt. Wenn es bei Ihnen eine kostenpflichtige Lizenz ersetzt hat, hält eine
[Spende](https://buymeacoffee.com/mehmetaksoy) das Projekt am Laufen. Auch ein Stern für das
Repository hilft anderen, das Projekt zu finden.

## Lizenz

GPL-3.0-or-later. Siehe `LICENSE`.
