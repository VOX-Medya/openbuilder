# OpenBuilder

[English](../README.md) · [Türkçe](README.tr.md) · [Deutsch](README.de.md) · [Español](README.es.md) · **Français**

Une extension gratuite sous licence GPL pour l'extension gratuite Elementor :
constructeur de thème, formulaires, popups, modèles de boucle, balises
dynamiques, widgets WooCommerce, code personnalisé, polices et icônes
personnalisées.

Un site créé avec l'extension payante continue de fonctionner une fois
celle-ci désactivée : OpenBuilder lit les mêmes noms de widgets, clés de
réglages, types de modèles, index des conditions, réglages de popups, champs de
formulaire et noms de balises dynamiques. Rien n'est converti.

OpenBuilder est un projet indépendant, sans lien avec Elementor Ltd.

## État

Version 0.1.0, en développement, non publiée. Vérifiée avec WordPress 7.2,
PHP 8.3 et Elementor 4.4.3, avec 292 tests d'intégration.

## Ce que vous obtenez

- **Constructeur de thème :** modèles d'en-tête, de pied de page, de contenu
  unique, d'archive, de résultats de recherche, de page 404, de section, de
  produit, d'archive de produits et d'élément de boucle, avec conditions
  d'affichage et emplacements du thème. Les conditions se modifient sur
  l'écran du constructeur de thème ou dans l'éditeur.
- **Transfert de kits :** exporter, importer et annuler l’import de modèles de
  thème avec leurs conditions via les kits Elementor, sans l’extension payante.
- **Écrans d’administration :** pleine largeur avec un en-tête commun et compact.
- **Widgets :** les 113 noms de widgets classiques de l'extension payante,
  widgets WooCommerce compris, avec les mêmes clés de réglages.
- **Formulaires :** widget de formulaire, types de champs et formulaires en
  plusieurs étapes. Actions après envoi : e-mail, e-mail 2, redirection,
  webhook, Slack, Discord, journal d'activité, CF7DB, popup, collecte des
  envois et les services d'e-mail marketing Mailchimp, ActiveCampaign,
  GetResponse, ConvertKit, MailerLite, Drip et MailPoet. Un écran des envois
  avec filtres, actions groupées et export CSV.
- **Popups :** déclencheurs, règles de temps et conditions d'affichage.
- **Boucle :** modèles de boucle, Loop Grid, Loop Carousel, filtre de taxonomie
  et recherche.
- **Balises dynamiques :** les 59 noms de balises de l'extension payante, les
  balises ACF et SCF, 12 balises `ob-*` supplémentaires et des options de
  sortie (valeur de repli, troncature, rechercher et remplacer, format).
- **Effets :** conditions d'affichage par élément (avec 13 conditions
  supplémentaires), effets de mouvement, éléments fixes, scroll snap et
  transitions de page.
- **Outils du site :** CSS personnalisé, attributs personnalisés, code
  personnalisé, polices et jeux d'icônes personnalisés, gestionnaire de rôles
  (modification du contenu seul), interrupteurs de modules, une analyse de
  migration et des commandes WP-CLI.
- **Le code personnalisé existant continue de fonctionner :** les hooks de
  formulaires, de conditions de thème et de popups de l'extension payante sont
  déclenchés sous leurs noms d'origine. Voir le
  [guide du développeur](developers.md) (en anglais).

## Prérequis

- WordPress 6.8 ou plus récent et PHP 7.4 ou plus récent
- L'extension gratuite Elementor, 3.30 ou plus récente (testée jusqu'à 4.4.3)

## Installation

1. Installez et activez l'extension gratuite Elementor.
2. Copiez le dossier `openbuilder` dans `wp-content/plugins/` et activez
   OpenBuilder.
3. Ouvrez **OpenBuilder** dans le menu d'administration.

## Passer de l'extension payante à OpenBuilder

1. Activez OpenBuilder à côté de l'extension payante. Dans ce mode, OpenBuilder
   se met en retrait et n'affiche que ses propres écrans.
2. Ouvrez **OpenBuilder > Migration check** et lancez l'analyse. Elle liste les
   widgets et fonctions payants utilisés par vos pages et ceux qu'OpenBuilder
   sait afficher. Rien n'est modifié.
3. Désactivez l'extension payante. Vos modèles, popups, formulaires et
   conditions sont utilisés tels quels.
4. Les actions d'e-mail marketing lisent leurs clés d'API dans **Elementor >
   Réglages > Intégrations**. Les clés déjà enregistrées continuent de
   fonctionner.

Vous pouvez revenir en arrière à tout moment, puisque rien n'est converti.

## Langues

- Anglais (langue source) et turc (complet, 3 991 textes).
- Allemand, espagnol et français : les textes propres à OpenBuilder (3 623) sont
  des traductions assistées par machine qu'aucun locuteur natif n'a encore
  relues. Les libellés partagés avec Elementor viennent de son pack de langue.
- Dans les autres langues, les libellés partagés sont repris du pack de langue
  d'Elementor. Les textes propres à OpenBuilder restent en anglais pour
  l'instant.
- Pour ajouter une langue, traduisez `languages/openbuilder.pot`. Voir
  [Translations](developers.md#translations).

## Documentation

- [Guide du développeur](developers.md) (en anglais) : hooks, compatibilité
  avec les hooks de l'extension payante, interrupteurs de modules, WP-CLI,
  services d'e-mail marketing et traductions
- [Bibliothèque de modèles](template-library.md) (en anglais)
- [Promotions payantes retirées](promotions.md) (en anglais)
- [Journal des modifications](../CHANGELOG.md) (en anglais)
- [Éléments tiers](../THIRD-PARTY.md) (en anglais)

## Limites connues

- La fenêtre de conditions d'un modèle s'ouvre dans l'éditeur depuis les
  réglages du modèle. Elle n'est pas dans le menu Publier et n'est pas proposée
  après la première publication.
- Pas de Notes ni de parcours de modification des widgets globaux.
- Les routes REST de l'extension payante pour les envois de formulaires ne sont
  pas reproduites. Celles d'OpenBuilder sont sous `openbuilder/v1/submissions`.
- Les actions d'e-mail marketing sont couvertes par des tests avec des réponses
  simulées des services. Elles n'ont pas encore été exécutées avec de vrais
  comptes.
- Les scripts et les styles sont livrés minifiés (`*.min.js`, `*.min.css`). Avec
  `SCRIPT_DEBUG` activé, ce sont les sources lisibles qui sont chargées.
  `npm run build` régénère les fichiers minifiés.
- WordPress 6.8 a été testé avec Elementor 4.1 à 4.4.3. PHP 7.4 n’a été vérifié
  que par une analyse statique, sans exécution. Elementor
  3.30 est la version la plus basse sur laquelle le site, l'administration et
  l'éditeur ont été vérifiés sans erreur avec tous les widgets (2026-12-14). En
  dessous, OpenBuilder affiche un avis et reste désactivé.
- La bibliothèque MX Icons est désactivée et absente du ZIP de publication tant
  que sa licence n'est pas réglée. L'administration utilise les icônes Lucide. Voir `THIRD-PARTY.md`.
- Jeux d'icônes : Lucide (activé par défaut), Tabler et Phosphor (désactivés par
  défaut) sont intégrés au sélecteur d'icônes, chacun avec son interrupteur dans
  Modules. Une page ne reçoit que le SVG en ligne des icônes qu'elle utilise. Licences : `THIRD-PARTY.md`.

## Licence

GPL-3.0-or-later. Voir `LICENSE`.
