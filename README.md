![Saito Navi](.wordpress-org/assets/banner-1544x500.png)

# Navi (Saito Navi)

Plugin WordPress/WooCommerce : un seul bouton flottant (icône engrenage)
qui regroupe plusieurs modules d'engagement client — consentement
cookies, panier automatique, accessibilité, stories vidéo produit.
Architecture découplée : chaque module s'enregistre auprès d'un
registre et communique avec le bouton central via un événement générique
(`navi:action`), sans connaître les autres modules.

> En-tête `Plugin Name` : "Saito Navi" ("Navi" seul est trop court pour
> WordPress.org, minimum 5 lettres). Slug/text-domain/fonctions/classes
> restent `navi`.

Sœur du module [Navi pour PrestaShop](https://github.com/Lucas-tsl/saito-navi-prestashop)
— même esprit, deux implémentations adaptées à chaque écosystème.

📖 **Documentation, captures et essai en ligne : [lucas-troteseil.fr/saito/saito-navi](https://lucas-troteseil.fr/saito/saito-navi)**  
📝 Article : [Navi : d'un correctif ponctuel à un hub d'engagement WordPress et PrestaShop](https://lucas-troteseil.fr/blog/navi-hub-engagement-wordpress-prestashop)

## Modules

Réglages regroupés sur une seule page (Navi > Navi), un onglet par module —
chaque onglet porte à la fois l'activation du module et ses réglages
propres (voir `settings_panel_callback`, `class-navi-module-registry.php`).

- **Consentement cookies** — bannière RGPD, Google Consent Mode V2.
- **Accessibilité** — langue (WPML ou repli GTranslate), taille du
  texte, contraste, curseur, soulignage des liens.
- **Panier automatique** (`sticky-cart`) — produits simples et à
  variations, sélecteur de teinte, sélecteurs CSS personnalisables
  pour les thèmes non reconnus.
- **Stories** — jusqu'à 4 bulles vidéo par produit (YouTube ou MP4),
  onglet dédié sur la fiche produit, panneau desktop + plein écran
  mobile. Affichage automatique après la galerie, ou positionnement
  manuel via le shortcode `[navi_stories]` (`id="123"` pour cibler un
  produit précis) ou le bloc Gutenberg équivalent "Navi Stories". Sous-
  onglets Bulles / Mockup imbriqués dans son propre onglet.

## Architecture

```
navi.php                # Bootstrap
includes/
  core/                  # Registre de modules, i18n, menu admin, frontend
  modules/<nom>/         # Un dossier par module (module.php, admin-settings.php...)
assets/
  css/, js/              # Un fichier par module + core.css/core.js (bouton)
```

Ajouter un module : l'enregistrer via `Navi_Module_Registry::register()`
dans `includes/modules/<nom>/module.php`, require dans `navi.php`, écouter
`navi:action` en JS et appeler `window.navi.showDetail('<nom>', applyFn)`
pour afficher son panneau dans `#navi-fab-detail`.

## Traduction

Toutes les chaînes passent par `__()`/`_e()` (text-domain `navi`).
Les textes du code sont en anglais, la langue de départ des traductions de
WordPress.org. `includes/core/i18n.php` intercepte le filtre `gettext` et fournit
le français depuis un dictionnaire PHP embarqué (détection WPML sinon `get_locale()`, ou
langue forcée manuellement dans Navi > Navi > Langue du plugin) — pas
de fichier `.mo` à compiler. Les autres langues se traduisent sur
translate.wordpress.org, et ces traductions restent prioritaires.

## Développement

```bash
composer install && npm install
vendor/bin/phpcs && npm run lint
vendor/bin/phpunit
```

Tests unitaires (`tests/`) : fonctions pures de validation/sanitisation
(extraction d'ID YouTube, validation MP4, couleurs, rayons, réglages
Stories...) chargées directement via un bootstrap minimal — pas la suite
WordPress complète (`wp-phpunit`), disproportionnée pour ce plugin.

### Docker local

```bash
docker compose up -d

docker exec navi_wp_cli wp core install --path=/var/www/html \
  --url=http://localhost:8082 --title="Navi Dev" \
  --admin_user=admin --admin_password=admin \
  --admin_email=vous@exemple.com --skip-email

docker exec navi_wp_cli wp plugin install woocommerce --activate --path=/var/www/html
docker exec navi_wp_cli wp theme install storefront --activate --path=/var/www/html
docker exec navi_wp_cli wp plugin install wcboost-variation-swatches --activate --path=/var/www/html

# Sinon WooCommerce reste en mode "Coming soon" et bloque les visiteurs
# non connectés (curl, Playwright sans login) sur les pages produit.
docker exec navi_wp_cli wp option update woocommerce_coming_soon no --path=/var/www/html
```

Déployer après chaque changement : `./scripts/deploy-local.sh` (assemble
via `.distignore`, copie dans le conteneur, `chown www-data`).

`navi.php` (`Version:`/`NAVI_VERSION`) et `package.json` doivent rester
synchronisés.

## Soumission WordPress.org

`readme.txt` et `.wordpress-org/assets/` (bannière, icônes, captures
d'écran) sont prêts, exclus du zip du plugin.

Construire et vérifier le zip de soumission : `./scripts/build-wporg-release.sh
--copy-to <dossier>` (voir aussi `.claude/skills/wordpress-org-release/` — même
procédure, invocable directement). Assemble sous le vrai nom de dossier du
slug (`saito-navi`, pas `navi`), vérifie que le Text Domain y correspond,
lance `wp plugin check` si la stack de dev locale tourne.

Avant soumission : passer `readme.txt` au
[validateur officiel](https://wordpress.org/plugins/developers/readme-validator/).

## Publier sur WordPress.org

`.github/workflows/wordpress-org.yml` envoie la version dans le SVN
(`trunk/`, `tags/<version>/` et les visuels de `.wordpress-org/assets/`) :

1. Sur chaque pull request : Plugin Check et simulation, rien n'est envoyé.
2. Une fusion ou un tag seul n'envoie rien.
3. Release GitHub `v<version>` publiée depuis `main` : contrôle, puis attente
   de l'accord dans l'environnement `wordpress-org`, puis envoi.

Réglage à faire une fois, dans **Settings > Environments** : créer
`wordpress-org`, cocher **Required reviewers**, y ajouter le secret
`SVN_PASSWORD` (mot de passe SVN généré dans le profil WordPress.org). Sans
relecteur obligatoire, l'envoi est refusé. Tant que le plugin n'a pas de dépôt
SVN, le workflow n'envoie rien.

Simulation en local, après `build-wporg-release.sh` : `./scripts/deploy-wporg.sh saito-navi`.

## Licence

GPL-2.0-or-later — voir [`LICENSE`](LICENSE).
