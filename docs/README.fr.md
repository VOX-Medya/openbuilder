# OpenBuilder : l’alternative gratuite et open source à Elementor Pro

[English](../README.md) · [Türkçe](README.tr.md) · [Deutsch](README.de.md) · [Español](README.es.md) · **Français**

**OpenBuilder est une extension WordPress gratuite, sous licence GPL, qui ajoute à
l’extension gratuite Elementor les fonctionnalités professionnelles d’un
constructeur de pages payant.** Elle comprend un constructeur de thème, des
formulaires, des popups, des modèles de boucle, des balises dynamiques, des
widgets WooCommerce, des effets de mouvement, du code personnalisé, des polices
et des icônes personnalisées. Elle utilise les mêmes noms de widgets, réglages
et modèles qu’Elementor Pro : un site Elementor Pro existant conserve donc son
apparence lorsque vous passez à OpenBuilder. Rien n’est converti et aucune clé
de licence ni aucun renouvellement annuel n’est nécessaire.

> OpenBuilder est un projet indépendant. Il n’est ni affilié à Elementor Ltd, ni
> approuvé ou parrainé par cette société. « Elementor » et « Elementor Pro »
> sont des marques de leur propriétaire et ne sont citées ici que pour décrire
> la compatibilité.

---

## Pourquoi passer à OpenBuilder

| | **OpenBuilder** | Elementor Pro |
|---|---|---|
| Prix | **Gratuit, quel que soit le nombre de sites** | Licence annuelle payante, à partir de 60 $ par an pour un site¹ |
| Licence | GPL-3.0-or-later, code entièrement public | GPL, vendu sous forme d’abonnement |
| Clé de licence ou compte | **Aucun** | Nécessaire pour les mises à jour et la bibliothèque de modèles |
| Nombre de sites | **Illimité** | Défini par l’offre (1, 3 ou 25 sites, et plus pour les offres agence)¹ |
| En cas d’arrêt des paiements | Rien ne s’arrête | Les mises à jour et le support prennent fin |
| Widgets Pro sur l’extension gratuite Elementor | 113 widgets, y compris les widgets WooCommerce | Inclus |
| Pages, modèles, popups et formulaires Pro existants | **Conservés tels quels, rien n’est converti** | s. o. |
| Invitations à passer à la version supérieure dans l’éditeur et l’administration | **Supprimées** | s. o. |
| Tests automatisés | 744 tests d’intégration | Non publics |

¹ elementor.com/pricing, vérifié le 15 décembre 2026. Les prix et les offres peuvent changer.

**En bref :** si vous payez Elementor Pro uniquement pour le constructeur de
thème, les formulaires, les popups et les widgets Pro, OpenBuilder vous offre les
mêmes fonctionnalités gratuitement et conserve les pages que vous avez déjà
créées.

## Ce qu’OpenBuilder ajoute à l’extension gratuite Elementor

- **Constructeur de thème.** Modèles d’en-tête, de pied de page, d’article
  unique, de page unique, d’archive, de résultats de recherche, de page 404, de
  section, de produit, d’archive de produits et d’élément de boucle, avec
  conditions d’affichage et emplacements du thème. Vous pouvez modifier les
  conditions sur l’écran du constructeur de thème ou dans l’éditeur.
- **Constructeur de formulaires.** Un widget de formulaire avec tous les types
  de champs, des formulaires en plusieurs étapes et un écran des envois avec
  filtres, actions groupées et exportation CSV.
  - Actions après l’envoi : e-mail, deuxième e-mail, redirection, webhook,
    Slack, Discord, journal d’activité, popup, Collect Submissions et CF7DB.
  - Marketing par e-mail : Mailchimp, ActiveCampaign, GetResponse, ConvertKit,
    MailerLite, Drip et MailPoet.
- **Constructeur de popups.** Déclencheurs, règles de temporisation et
  conditions d’affichage.
- **Constructeur de boucles.** Modèles de boucle, Loop Grid, Loop Carousel,
  filtre de taxonomie et recherche.
- **113 widgets Pro** sous leurs noms habituels et avec les mêmes clés de
  réglage. Parmi eux : Posts, Portfolio, Slides, Nav Menu, Price Table,
  Countdown, Flip Box, Animated Headline, Gallery, Media Carousel, Table of
  Contents et les widgets WooCommerce.
- **Balises dynamiques.** Les 59 noms de balises connus, les balises ACF et SCF,
  12 balises `ob-*` supplémentaires et des options de sortie : valeur de repli,
  troncature, rechercher et remplacer, et format.
- **Effets.** Effets de mouvement, éléments fixes, défilement par sections,
  transitions de page et conditions d’affichage des éléments, avec 13 conditions
  supplémentaires.
- **Outils du site.** CSS personnalisé, attributs personnalisés, code
  personnalisé, polices personnalisées, jeux d’icônes personnalisés et Adobe
  Fonts. Également un gestionnaire de rôles avec modification du contenu
  uniquement, des interrupteurs de modules, une analyse de migration et des
  commandes WP-CLI.
- **Icônes incluses.** Jeux d’icônes Lucide, Tabler et Phosphor dans le sélecteur
  d’icônes. Une page ne charge que le SVG en ligne des icônes qu’elle utilise.
- **Kits.** Exporter, importer et rétablir les modèles de thème avec leurs
  conditions d’affichage.
- **Le code personnalisé se trouve uniquement dans la version GitHub.** Le paquet
  WordPress.org ne le contient pas, car le répertoire n’accepte plus de nouvelles extensions permettant d’insérer des scripts.
  Le module complémentaire gratuit [OpenBuilder Code](https://github.com/VOX-Medya/openbuilder/releases) l’y rétablit.
- **Le code personnalisé conçu pour l’extension premium peut continuer de
  fonctionner.** Activez le module « Premium Add-on Hooks » (`pro-hooks`),
  désactivé sur les nouvelles installations : ses hooks de formulaire, de conditions de thème et de popup sont déclenchés
  sous leurs noms d’origine. Consultez le
  [guide du développeur](developers.md).

## Passer d’Elementor Pro en quatre étapes

1. **Installez OpenBuilder sur le site tel qu’il est, avec Elementor Pro
   toujours actif.** Inutile de désactiver quoi que ce soit avant. Tant que les
   deux extensions sont actives, OpenBuilder laisse sa couche de compatibilité
   éteinte : Elementor Pro affiche vos pages exactement comme avant, et
   OpenBuilder n’affiche que ses propres écrans.
2. **Lancez la vérification de migration** dans **OpenBuilder › Migration check**.
   Elle répertorie les widgets et fonctionnalités Pro utilisés par vos pages,
   ainsi que ceux qu’OpenBuilder peut afficher. Elle ne modifie rien.
3. **Désactivez Elementor Pro.** OpenBuilder prend le relais avec les mêmes
   données : vos modèles, popups, formulaires, conditions et balises dynamiques
   fonctionnent tels quels. Une fois le site vérifié, vous pouvez supprimer
   Elementor Pro.
4. **Conservez vos intégrations de formulaires.** Les actions de marketing par
   e-mail lisent leurs clés d’API dans **Elementor › Settings › Integrations**,
   de sorte que les clés que vous y avez déjà enregistrées continuent de
   fonctionner.

Vous pouvez revenir en arrière à tout moment, puisque rien n’a été converti.

## Prérequis

- WordPress 6.8 ou plus récent et PHP 7.4 ou plus récent.
- L’extension gratuite Elementor, version 3.30 ou plus récente (testée jusqu’à 4.4.3).

## Installation

1. Installez et activez l’extension gratuite Elementor.
2. Copiez le dossier `openbuilder` dans `wp-content/plugins/` et activez
   OpenBuilder.
3. Ouvrez **OpenBuilder** dans le menu d’administration.

## État et tests

- **Version :** 1.2.2, stable (24 décembre 2026 ; première version 1.0.0 le 15 décembre 2026).
- **Vérifié avec :** WordPress 7.2, PHP 8.3 et Elementor 4.4.3.
- **Tests automatisés :** 744 tests d’intégration.
- **Vérification de parité :** affiche les mêmes pages avec Elementor Pro et
  OpenBuilder à partir d’une seule base de données, puis compare le HTML.
- **Sites en production :** en décembre 2026, le responsable du projet utilise
  OpenBuilder sur 100 sites en production.

## Foire aux questions

**OpenBuilder est-il vraiment gratuit ?**
Oui. C’est un logiciel sous licence GPL, sans offre payante, sans clé de
licence, sans compte et sans limite du nombre de sites. Si le projet vous fait
économiser de l’argent, vous pouvez
[soutenir le projet](https://buymeacoffee.com/mehmetaksoy).

**Ai-je besoin d’Elementor Pro ?**
Non. OpenBuilder nécessite uniquement l’extension gratuite Elementor disponible
sur WordPress.org.

**Mes pages Elementor Pro cesseront-elles de fonctionner lorsque je passerai à OpenBuilder ?**
Elles sont conçues pour continuer à fonctionner. OpenBuilder lit les mêmes noms
de widgets, clés de réglage, types de modèles, conditions d’affichage, réglages
de popup, champs de formulaire et noms de balises dynamiques ; il affiche donc
ce qui est déjà enregistré. Lancez d’abord la vérification de migration : elle
indique ce qu’utilise votre site et ce qu’OpenBuilder prend en charge, avant que
vous ne changiez quoi que ce soit.

**Puis-je installer OpenBuilder sur un site où Elementor Pro est actif ?**
Oui, c’est la manière prévue de faire la transition. Installez et activez
OpenBuilder avec Elementor Pro toujours actif ; son tableau de bord indique
alors qu’il fonctionne à côté d’Elementor Pro. Tant qu’Elementor Pro est actif,
OpenBuilder ne change rien à vos pages. Quand vous désactivez Elementor Pro,
OpenBuilder affiche les mêmes modèles, popups, formulaires et conditions à
partir de la même base de données. Nous l’avons vérifié sur la copie d’un site
réel en cinq langues : avec les deux extensions actives, 40 pages étaient
identiques à celles d’Elementor Pro seul ; après la désactivation d’Elementor
Pro, leur texte visible est resté le même (vérifié avec la version 1.0.0) ; et la réactivation d’Elementor Pro a
rétabli les pages d’origine. Vous pouvez ensuite supprimer Elementor Pro. Il n’a
pas de routine de désinstallation (vérifié avec la version 4.4.3) : le supprimer
n’efface que ses fichiers, et votre contenu reste dans la base de données.

**Puis-je revenir à Elementor Pro ?**
Oui. Rien n’est converti, vous pouvez donc réactiver Elementor Pro à tout
moment.

**Est-ce compatible avec WooCommerce ?**
Oui. Les modèles de produit et d’archive de produits, ainsi que les widgets de
produit, panier, commande et mini-panier, sont inclus.

**OpenBuilder est-il développé par Elementor ?**
Non. C’est un projet open source indépendant, non affilié à Elementor Ltd.

**Quelles langues sont prises en charge ?**
L’anglais et le turc sont complets. L’allemand, l’espagnol et le français sont
proposés sous forme de traductions assistées par machine. Les libellés qu’OpenBuilder
partage avec Elementor proviennent des propres packs de langue d’Elementor, dans
toutes les langues.

## Langues

- **Anglais** (source) et **turc** : complets, 4 174 chaînes.
- **Allemand, espagnol et français :** les textes propres à OpenBuilder (3 806
  chaînes) sont des traductions assistées par machine qu’aucun locuteur natif
  n’a encore relues. Les libellés partagés avec Elementor proviennent des packs
  de langue d’Elementor.
- **Toutes les autres langues :** les libellés qu’OpenBuilder partage avec
  Elementor proviennent des packs de langue d’Elementor. Pour l’instant, les
  textes propres à OpenBuilder restent en anglais dans ces langues.
- **Ajouter une langue :** traduisez `languages/openbuilder.pot`. Consultez
  [Traductions](developers.md#translations).

## Documentation

- [Guide du développeur](developers.md) ([Türkçe](developers.tr.md)) :
  hooks, compatibilité des hooks premium, interrupteurs de modules, WP-CLI,
  services de marketing par e-mail et traductions.
- [OpenBuilder ou Elementor Pro](openbuilder-vs-elementor-pro.md) (en anglais)
- [Bibliothèque de modèles](template-library.md)
- [Invitations à passer à la version supérieure supprimées par OpenBuilder](promotions.md)
- [Journal des modifications](../CHANGELOG.md)
- [Contenu tiers](../THIRD-PARTY.md)

## Limites connues

- **Routes REST :** les chemins REST propres à l’extension premium pour les
  envois de formulaires ne sont pas reproduits. Les routes d’OpenBuilder se
  trouvent sous `openbuilder/v1/submissions`.
- **Services de marketing par e-mail :** les actions sont couvertes par des
  tests utilisant des réponses simulées des services. Elles n’ont pas encore
  été exécutées avec de vrais comptes.
- **Versions antérieures :** WordPress 6.8 a été testé avec Elementor 4.1 à
  4.4.3. PHP 7.4 a uniquement été vérifié par analyse statique, sans exécution.
- **Version minimale d’Elementor :** 3.30 est la version la plus ancienne avec
  laquelle l’interface publique, l’administration et l’éditeur ont été vérifiés
  sans erreur avec chaque widget. Avec une version antérieure d’Elementor,
  OpenBuilder affiche un avis et reste désactivé.

## Développement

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

- **Fichiers minifiés :** les scripts et feuilles de style sont livrés minifiés
  (`*.min.js`, `*.min.css`) à côté de leurs sources lisibles. Lorsque
  `SCRIPT_DEBUG` est activé, ce sont les sources qui sont chargées.
- **Vérification de parité :** consultez `tests/parity/`.
- **Archive de distribution :** `.distignore` répertorie les éléments exclus
  (dépendances de développement, tests et outils de compilation).

## Soutenir le projet

OpenBuilder est développé et maintenu par [Mehmet Aksoy](https://mehmetaksoy.dev/).
Si le projet a remplacé une licence payante pour vous, un
[don](https://buymeacoffee.com/mehmetaksoy) l’aide à perdurer. Ajouter une étoile au dépôt
aide également d’autres personnes à le découvrir.

## Licence

GPL-3.0-or-later. Consultez `LICENSE`.
