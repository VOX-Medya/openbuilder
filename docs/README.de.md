# OpenBuilder

[English](../README.md) · [Türkçe](README.tr.md) · **Deutsch** · [Español](README.es.md) · [Français](README.fr.md)

Eine kostenlose Erweiterung unter GPL für das kostenlose Elementor-Plugin:
Theme Builder, Formulare, Popups, Loop-Vorlagen, dynamische Tags,
WooCommerce-Widgets, eigener Code, eigene Schriften und Icons.

Eine Website, die mit der kostenpflichtigen Erweiterung gebaut wurde, läuft
weiter, nachdem diese deaktiviert wurde: OpenBuilder liest dieselben
Widget-Namen, Einstellungsschlüssel, Vorlagentypen, den Bedingungsindex, die
Popup-Einstellungen, Formularfelder und Namen der dynamischen Tags. Nichts wird
umgewandelt.

OpenBuilder ist ein unabhängiges Projekt und steht in keiner Verbindung zu
Elementor Ltd.

## Stand

Version 0.1.0, in Entwicklung, nicht veröffentlicht. Geprüft mit WordPress 7.2,
PHP 8.3 und Elementor 4.4.3, mit 292 Integrationstests.

## Funktionen

- **Theme Builder:** Vorlagen für Header, Footer, Einzelseite, Archiv,
  Suchergebnisse, 404, Abschnitt, Produkt, Produktarchiv und Loop-Element, mit
  Anzeigebedingungen und Theme-Positionen. Bedingungen werden auf der
  Theme-Builder-Seite oder direkt im Editor bearbeitet.
- **Kit-Übertragung:** Theme-Vorlagen mit ihren Anzeigebedingungen über
  Elementor-Kits exportieren, importieren und zurücksetzen, ohne die
  kostenpflichtige Erweiterung.
- **Admin-Seiten:** volle Breite mit einer gemeinsamen schmalen Kopfzeile.
- **Widgets:** die 113 klassischen Widget-Namen der kostenpflichtigen
  Erweiterung, einschließlich der WooCommerce-Widgets, mit denselben
  Einstellungsschlüsseln.
- **Formulare:** Formular-Widget, Feldtypen und mehrstufige Formulare. Aktionen
  nach dem Absenden: E-Mail, E-Mail 2, Weiterleitung, Webhook, Slack, Discord,
  Aktivitätsprotokoll, CF7DB, Popup, Einsendungen sammeln sowie die
  E-Mail-Marketing-Dienste Mailchimp, ActiveCampaign, GetResponse, ConvertKit,
  MailerLite, Drip und MailPoet. Eine Übersicht der Einsendungen mit Filtern,
  Sammelaktionen und CSV-Export.
- **Popups:** Auslöser, Zeitregeln und Anzeigebedingungen.
- **Loop:** Loop-Vorlagen, Loop Grid, Loop Carousel, Taxonomie-Filter und Suche.
- **Dynamische Tags:** die 59 Tag-Namen der kostenpflichtigen Erweiterung, ACF-
  und SCF-Tags, 12 zusätzliche `ob-*`-Tags und Ausgabeoptionen (Ersatzwert,
  Kürzen, Suchen und Ersetzen, Format).
- **Effekte:** Anzeigebedingungen für Elemente (mit 13 zusätzlichen
  Bedingungen), Bewegungseffekte, Sticky, Scroll Snap und Seitenübergänge.
- **Website-Werkzeuge:** eigenes CSS, eigene Attribute, eigener Code, eigene
  Schriften und Icon-Sets, Rollenverwaltung (nur Inhalte bearbeiten),
  Modulschalter, eine Migrationsprüfung und WP-CLI-Befehle.
- **Vorhandener eigener Code läuft weiter:** Die Formular-, Theme-Bedingungs-
  und Popup-Hooks der kostenpflichtigen Erweiterung werden unter ihren
  ursprünglichen Namen ausgelöst. Siehe den
  [Leitfaden für Entwickler](developers.md) (Englisch).

## Voraussetzungen

- WordPress 6.8 oder neuer und PHP 7.4 oder neuer
- Das kostenlose Elementor-Plugin, 3.30 oder neuer (getestet bis 4.4.3)

## Installation

1. Das kostenlose Elementor-Plugin installieren und aktivieren.
2. Den Ordner `openbuilder` nach `wp-content/plugins/` kopieren und OpenBuilder
   aktivieren.
3. Im Admin-Menü **OpenBuilder** öffnen.

## Umstieg von der kostenpflichtigen Erweiterung

1. OpenBuilder neben der kostenpflichtigen Erweiterung aktivieren. In diesem
   Modus hält sich OpenBuilder zurück und zeigt nur seine eigenen Seiten.
2. **OpenBuilder > Migration check** öffnen und die Prüfung starten. Sie listet
   die kostenpflichtigen Widgets und Funktionen Ihrer Seiten auf und zeigt,
   welche davon OpenBuilder darstellt. Nichts wird verändert.
3. Die kostenpflichtige Erweiterung deaktivieren. Vorlagen, Popups, Formulare
   und Bedingungen werden unverändert verwendet.
4. Die E-Mail-Marketing-Aktionen lesen ihre API-Schlüssel unter **Elementor >
   Einstellungen > Integrationen**. Dort bereits gespeicherte Schlüssel
   funktionieren weiter.

Der Weg zurück ist jederzeit möglich, weil nichts umgewandelt wird.

## Sprachen

- Englisch (Ausgangssprache) und Türkisch (vollständig, 3.991 Texte).
- Deutsch, Spanisch und Französisch: Die OpenBuilder-eigenen Texte (3.623) sind
  maschinengestützt übersetzt und noch von keinem Muttersprachler geprüft.
  Beschriftungen, die OpenBuilder mit Elementor teilt, kommen aus dem
  Sprachpaket von Elementor.
- In allen anderen Sprachen kommen die gemeinsamen Beschriftungen aus dem
  Sprachpaket von Elementor. Die OpenBuilder-eigenen Texte bleiben dort vorerst
  englisch.
- Für eine neue Sprache `languages/openbuilder.pot` übersetzen. Siehe
  [Translations](developers.md#translations).

## Dokumentation

- [Leitfaden für Entwickler](developers.md) (Englisch): Hooks, Kompatibilität
  mit den Hooks der kostenpflichtigen Erweiterung, Modulschalter, WP-CLI,
  E-Mail-Marketing-Dienste und Übersetzungen
- [Vorlagenbibliothek](template-library.md) (Englisch)
- [Entfernte Upgrade-Hinweise](promotions.md) (Englisch)
- [Änderungsprotokoll](../CHANGELOG.md) (Englisch)
- [Material von Dritten](../THIRD-PARTY.md) (Englisch)

## Bekannte Lücken

- Der Bedingungsdialog einer Vorlage öffnet sich im Editor über die
  Einstellungen der Vorlage. Er steht nicht im Veröffentlichen-Menü und wird
  nach dem ersten Veröffentlichen nicht automatisch angeboten.
- Keine Notizen und kein Ablauf zum Bearbeiten globaler Widgets.
- Die REST-Pfade der kostenpflichtigen Erweiterung für Einsendungen werden
  nicht nachgebildet. Die Routen von OpenBuilder liegen unter
  `openbuilder/v1/submissions`.
- Die E-Mail-Marketing-Aktionen sind durch Tests mit simulierten Antworten der
  Dienste abgedeckt. Mit echten Konten wurden sie noch nicht ausgeführt.
- Skripte und Stile werden minifiziert ausgeliefert (`*.min.js`, `*.min.css`).
  Ist `SCRIPT_DEBUG` aktiv, werden stattdessen die lesbaren Quelldateien
  geladen. `npm run build` erzeugt die minifizierten Dateien neu.
- WordPress 6.8 wurde mit Elementor 4.1 bis 4.4.3 getestet. PHP 7.4 wurde nur
  statisch geprüft, nicht ausgeführt. Elementor
  3.30 ist die niedrigste Version, auf der Frontend, Admin und Editor mit allen
  Widgets fehlerfrei geprüft wurden (2026-12-14). Darunter zeigt OpenBuilder einen
  Hinweis und bleibt ausgeschaltet.
- Die MX-Icons-Bibliothek ist ausgeschaltet und nicht im Release-ZIP, bis ihre
  Lizenz geklärt ist. Die Admin-Seiten nutzen Lucide-Icons. Siehe `THIRD-PARTY.md`.
- Icon-Sets: Lucide (standardmäßig an), Tabler und Phosphor (standardmäßig aus)
  sind in der Icon-Auswahl eingebaut, jedes mit eigenem Schalter unter Module. Eine
  Seite erhält nur das Inline-SVG der Icons, die sie nutzt. Lizenzen: `THIRD-PARTY.md`.

## Lizenz

GPL-3.0-or-later. Siehe `LICENSE`.
