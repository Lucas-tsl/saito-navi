<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Traduction du plugin pilotée par la langue active détectée via WPML (qui
 * gère lui-même l'URL, quel que soit son format configuré : sous-dossier,
 * sous-domaine ou paramètre), avec repli sur la locale WordPress si WPML est
 * absent — sans dépendre d'un fichier .mo compilé ni d'un plugin de
 * traduction supplémentaire (Loco Translate, etc.). Un réglage explicite
 * (Navi > Navi > Langue du plugin) permet de forcer une langue quelle que
 * soit cette détection automatique — voir navi_available_languages().
 *
 * Si aucun dictionnaire ne correspond à la langue retenue, les chaînes
 * françaises d'origine s'affichent simplement telles quelles (le français
 * est la langue "source" du code, jamais absente).
 */
function navi_current_language() {
    $override = navi_current_language_override();
    if ( 'auto' !== $override ) {
        return $override;
    }

    if ( has_filter( 'wpml_current_language' ) ) {
        $lang = apply_filters( 'wpml_current_language', null ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- hook de WPML, pas un hook déclaré par ce plugin.
        if ( ! empty( $lang ) ) {
            return $lang;
        }
    }
    return substr( get_locale(), 0, 2 );
}

// Valeur brute du réglage (Navi > Navi > Langue du plugin) : 'auto', ou un
// code de langue forcé — contrairement à navi_current_language() ci-dessus,
// qui résout 'auto' en une langue effective. Sert à présélectionner la
// bonne option dans le <select> (voir navi_render_dashboard_page()).
function navi_current_language_override() {
    return get_option( 'navi_language', 'auto' );
}

// Langues proposées dans le sélecteur (Navi > Navi) : 'auto' + une entrée
// par dictionnaire disponible (voir navi_translate_strings() ci-dessous).
// Nom affiché dans sa propre langue (autonyme), sauf 'auto'.
function navi_available_languages() {
    return array(
        'auto' => __( 'Automatique', 'saito-navi' ),
        'fr'   => 'Français',
        'en'   => 'English',
    );
}

function navi_sanitize_language( $value ) {
    return array_key_exists( $value, navi_available_languages() ) ? $value : 'auto';
}

// Intercepte toutes les chaînes du text-domain 'saito-navi' (que ce soit
// via __(), _e(), esc_html__(), esc_html_e(), esc_attr__() ou esc_attr_e() :
// toutes passent par ce même filtre) pour les remplacer par leur traduction
// si la langue active correspond à un dictionnaire connu.
add_filter( 'gettext', 'navi_translate_strings', 10, 3 );
function navi_translate_strings( $translated, $original, $domain ) {
    if ( 'saito-navi' !== $domain ) {
        return $translated;
    }

    $dictionaries = array(
        'en' => navi_dictionary_en(),
    );

    $lang = navi_current_language();
    if ( ! isset( $dictionaries[ $lang ] ) ) {
        return $translated;
    }

    $dictionary = $dictionaries[ $lang ];
    return isset( $dictionary[ $original ] ) ? $dictionary[ $original ] : $translated;
}

/**
 * Dictionnaire français → anglais — une entrée par chaîne __()/_e()/
 * esc_html__()/esc_html_e()/esc_attr__()/esc_attr_e() du domaine 'saito-navi'
 * dans le code (vérifiable par un grep sur ", 'saito-navi' )"). À compléter à
 * chaque nouvelle chaîne ajoutée ailleurs dans le plugin, sous peine de
 * mélange de langues dans le BO/front pour les sites en anglais.
 */
function navi_dictionary_en() {
    return array(
        'Haut de page' => 'Back to top',
        'Ouvrir le menu' => 'Open menu',
        'Fermer' => 'Close',
        "Nous utilisons des cookies pour assurer le bon fonctionnement du site, analyser notre trafic et personnaliser nos publicités. Vous pouvez choisir vos préférences ci-dessous." => 'We use cookies to ensure the site works properly, analyze our traffic, and personalize our ads. You can choose your preferences below.',
        'Consentement cookies' => 'Cookie consent',
        'Cookies' => 'Cookies',
        'Bannière RGPD et Google Consent Mode V2, connectée au DataLayer GTM.' => 'GDPR banner and Google Consent Mode V2, connected to the GTM DataLayer.',
        'Logo' => 'Logo',
        'Gérer le consentement' => 'Manage consent',
        'Politique de confidentialité' => 'Privacy policy',
        'Mentions légales' => 'Legal notice',
        'Tout Accepter' => 'Accept All',
        'Tout Refuser' => 'Reject All',
        'Personnaliser mes choix' => 'Customize my choices',
        'Préférences des cookies' => 'Cookie preferences',
        'Strictement Nécessaires' => 'Strictly Necessary',
        'Requis pour le site (panier, sécurité). Non désactivables.' => 'Required for the site (cart, security). Cannot be disabled.',
        'Statistiques (Google Analytics)' => 'Statistics (Google Analytics)',
        "Pour mesurer l'audience de la boutique." => "To measure the store's audience.",
        'Marketing (Pixel Facebook, Google Ads)' => 'Marketing (Facebook Pixel, Google Ads)',
        'Pour afficher des publicités ciblées.' => 'To display targeted ads.',
        'Enregistrer mes choix' => 'Save my choices',
        'Annuler' => 'Cancel',
        'Préférences enregistrées' => 'Preferences saved',
        'Gérer les cookies' => 'Manage cookies',
        'Accessibilité' => 'Accessibility',
        'Langue (via WPML, ou GTranslate si présent sur la page), taille du texte, contraste élevé, curseur agrandi et soulignage des liens.' => 'Language (via WPML, or GTranslate if present on the page), text size, high contrast, enlarged cursor and underlined links.',
        "Vous n'avez pas les permissions nécessaires pour accéder à cette page." => 'You do not have sufficient permissions to access this page.',
        'Bientôt disponible.' => 'Coming soon.',
        'Général' => 'General',
        'Activer ce module' => 'Enable this module',
        'URL du Logo' => 'Logo URL',
        'Laisser vide pour utiliser automatiquement le logo du site (Apparence > Personnaliser > Identité du site).' => "Leave empty to automatically use the site's logo (Appearance > Customize > Site Identity).",
        "Laisser vide si aucun logo ne doit apparaître. Le site n'a pas encore de logo configuré dans Apparence > Personnaliser > Identité du site — dès qu'il en aura un, il sera utilisé automatiquement ici." => "Leave empty if no logo should appear. The site does not yet have a logo configured in Appearance > Customize > Site Identity — as soon as it does, it will be used automatically here.",
        'Texte de la bannière' => 'Banner text',
        'URL Politique de confidentialité' => 'Privacy Policy URL',
        'URL Mentions légales' => 'Legal Notice URL',
        'Navi' => 'Navi',
        'Position du bouton flottant' => 'Floating button position',
        "Coin de l'écran" => 'Screen corner',
        'Bas droite (par défaut)' => 'Bottom right (default)',
        'Bas gauche' => 'Bottom left',
        "À changer si un autre widget flottant (chat, WhatsApp...) occupe déjà le bas droite du site." => "Change this if another floating widget (chat, WhatsApp...) already occupies the bottom right of the site.",
        'Apparence' => 'Appearance',
        "Couleurs du bouton flottant et des panneaux (cookies, accessibilité), arrondis des boutons et de l'image produit (panier sticky) : à adapter à l'identité visuelle de ce site." => "Colors of the floating button and panels (cookies, accessibility), corner radius of buttons and the product image (sticky cart): adapt to this site's visual identity.",
        'Couleur principale' => 'Primary color',
        'Couleur secondaire' => 'Secondary color',
        'Arrondi des boutons (px)' => 'Button corner radius (px)',
        "Arrondi de l'image produit (px)" => 'Product image corner radius (px)',
        '0 = angles droits. Boutons concernés : bannière cookies, panier sticky.' => '0 = square corners. Affected buttons: cookie banner, sticky cart.',
        'Miniature produit affichée dans le panier sticky.' => 'Product thumbnail shown in the sticky cart.',
        'Langue' => 'Language',
        'Taille du texte' => 'Text size',
        'Réduire la taille du texte' => 'Decrease text size',
        'Augmenter la taille du texte' => 'Increase text size',
        'Contraste élevé' => 'High contrast',
        'Curseur agrandi' => 'Enlarged cursor',
        'Souligner les liens' => 'Underline links',
        'Réinitialiser les réglages' => 'Reset settings',
        'Aller aux réglages (accessibilité, cookies, panier)' => 'Go to settings (accessibility, cookies, cart)',
        'Aller au contenu' => 'Skip to content',
        'Haut' => 'Top',
        'Automatique' => 'Automatic',
        'Langue du plugin' => 'Plugin language',
        "Par défaut, Navi suit la langue détectée automatiquement (WPML si actif, sinon la langue du site). Choisissez une langue ici pour l'imposer, quelle que soit cette détection." => "By default, Navi follows the automatically detected language (WPML if active, otherwise the site's language). Choose a language here to force it, regardless of this detection.",

        // Onboarding (Navi > Navi, onglet Général) — voir includes/core/onboarding.php.
        'Premiers pas avec Navi' => 'First steps with Navi',
        'Activez les modules dont vous avez besoin depuis leur propre onglet ci-dessus.' => 'Enable the modules you need from their own tab above.',
        'Adaptez les couleurs et les arrondis à votre identité visuelle dans la carte "Apparence" ci-dessous.' => 'Adjust colors and corner radius to your brand in the "Appearance" card below.',
        "Vérifiez la position du bouton flottant si un autre widget occupe déjà ce coin de l'écran." => 'Check the floating button position if another widget already occupies that corner of the screen.',

        // Bloc Gutenberg Stories — voir includes/modules/stories/block.php.
        'Bulles vidéo "stories" pour un produit WooCommerce.' => 'Video "stories" bubbles for a WooCommerce product.',

        // Panier automatique (sticky-cart).
        'Ajout au panier' => 'Add to cart',
        'Panneau produit (image, variation, ajout au panier) ancré au bouton, qui suit l\'utilisateur sur les fiches produit.' => 'Product panel (image, variation, add to cart) anchored to the button, following the user across product pages.',
        'Panier' => 'Cart',
        'Le panneau panier détecte automatiquement le prix, le nom et l\'image du produit sur la fiche produit, en essayant plusieurs emplacements courants (blocs Gutenberg, WooCommerce classique, quelques variantes de thèmes répandues). Si votre thème ne les affiche pas correctement, indiquez ici un sélecteur CSS précis : il sera essayé en priorité, avant la détection automatique. Laisser vide pour garder la détection automatique.' => "The cart panel automatically detects the product's price, name and image on the product page, trying several common locations (Gutenberg blocks, classic WooCommerce, a few common theme variants). If your theme does not display them correctly, specify a precise CSS selector here: it will be tried first, before automatic detection. Leave empty to keep automatic detection.",
        'Sélecteur CSS du prix' => 'Price CSS selector',
        'Sélecteur CSS du nom du produit' => 'Product name CSS selector',
        "Sélecteur CSS de l'image du produit" => 'Product image CSS selector',
        'Ajouter au panier - ' => 'Add to cart - ',
        'Ajout en cours...' => 'Adding...',
        'Ajouté' => 'Added',
        'Rupture de stock' => 'Out of stock',
        'Choisir une option' => 'Choose an option',
        "Texte du bouton d'ajout au panier" => 'Add to cart button text',
        'Ajouter au panier' => 'Add to cart',
        'Le prix est ajouté automatiquement après ce texte. Laisser vide pour le texte par défaut.' => 'The price is added automatically after this text. Leave empty for the default text.',
        'Texte de rupture de stock' => 'Out of stock text',
        'Affiché à la place du bouton quand le produit ou la variation choisie est épuisé. Laisser vide pour le texte par défaut.' => 'Shown instead of the button when the product or the selected variation is out of stock. Leave empty for the default text.',
        'Navi : WooCommerce est inactif. Les modules "Panier automatique" et "Stories" ne fonctionneront pas tant que WooCommerce ne sera pas réactivé.' => 'Navi: WooCommerce is inactive. The "Automatic cart" and "Stories" modules will not work until WooCommerce is reactivated.',
        'Sélecteur CSS de la vignette de variation' => 'Variation swatch CSS selector',
        'Pour le menu de teintes du panier flottant, quand le plugin WCBoost Variation Swatches n\'est pas utilisé. Renseignez un sélecteur CSS ciblant le conteneur de chaque option de variation sur votre thème, avec {value} à la place de la valeur de l\'attribut (ex. "#{value}" si l\'identifiant de cet élément correspond à la valeur, comme "15ml"). Une image à l\'intérieur de ce conteneur est utilisée en priorité, sinon sa couleur de fond. Laisser vide si votre thème n\'a pas de vignette par variation.' => 'For the shade menu of the floating cart, when the WCBoost Variation Swatches plugin is not used. Enter a CSS selector targeting the container of each variation option in your theme, with {value} in place of the attribute value (e.g. "#{value}" if that element\'s ID matches the value, such as "15ml"). An image inside this container is used first, otherwise its background color. Leave empty if your theme has no swatch per variation.',

        // Menu Saito commun (includes/saito-hub/hub.php).
        'Bouton flottant : consentement cookies (Google Consent Mode V2), panier flottant, accessibilité et stories produit.' => 'Floating button: cookie consent (Google Consent Mode V2), floating cart, accessibility and product stories.',
        'Questions/réponses sur les articles, pages, produits et catégories de produits, avec schéma FAQPage.' => 'Questions and answers on posts, pages, products and product categories, with FAQPage schema.',
        'Calendrier de l\'Avent (ou tout calendrier à cases) relié aux produits et codes promo WooCommerce.' => 'Advent calendar (or any calendar with doors) linked to WooCommerce products and coupons.',
        'Carte des points de vente avec recherche, fiches magasin indexables, import CSV et synchronisation Google Sheets.' => 'Store map with search, indexable store pages, CSV import and Google Sheets sync.',
        'Swatches image, couleur ou icône pour les variations WooCommerce, prix à l\'unité et badge de rupture de stock.' => 'Image, color or icon swatches for WooCommerce variations, unit price and out of stock badge.',
        'Mini-panier WooCommerce : barre de livraison gratuite, produits recommandés et boutons personnalisés.' => 'WooCommerce mini-cart: free shipping bar, recommended products and custom buttons.',
        'Mentions « généré ou modifié par IA » sur les articles, pages, produits et images.' => '"AI-generated or modified" notices on posts, pages, products and images.',
        'Tableau de bord' => 'Dashboard',
        'Documentation' => 'Documentation',
        'Les plugins Saito installés sur ce site, et ceux qui peuvent l\'être.' => 'The Saito plugins installed on this site, and those that can be.',
        'Actif — version %s' => 'Active — version %s',
        'Non installé ou inactif' => 'Not installed or inactive',
        'Réglages' => 'Settings',
        'Voir sur WordPress.org' => 'View on WordPress.org',
        'Saito : le CSS additionnel de l\'ancienne page Saito > Outils a été déplacé dans le CSS additionnel de WordPress (Apparence > Personnaliser > CSS additionnel, ou Éditeur > Styles).' => 'Saito: the additional CSS from the former Saito > Tools page has been moved to the WordPress additional CSS (Appearance > Customize > Additional CSS, or Editor > Styles).',
        'Saito : le JavaScript additionnel n\'est plus ajouté à votre site.' => 'Saito: the additional JavaScript is no longer added to your site.',
        'La page Saito > Outils a été retirée : les règles de WordPress.org n\'autorisent plus les plugins à enregistrer du code libre. Recopiez ce code là où vous gérez vos scripts (thème enfant, Google Tag Manager, extension dédiée), puis supprimez-le d\'ici.' => 'The Saito > Tools page has been removed: WordPress.org rules no longer allow plugins to store arbitrary code. Copy this code to wherever you manage your scripts (child theme, Google Tag Manager, dedicated plugin), then delete it from here.',
        'Ancien JavaScript additionnel' => 'Former additional JavaScript',
        'Je l\'ai recopié : le supprimer' => 'I have copied it: delete it',
        'Action non autorisée.' => 'Action not allowed.',
        'Plugin' => 'Plugin',
        'Code source' => 'Source code',
        'Notion' => 'Notion',
        'WordPress.org' => 'WordPress.org',
        'Actif sur ce site' => 'Active on this site',
        'Non installé' => 'Not installed',
        'Site de documentation' => 'Documentation site',
        'Page du plugin' => 'Plugin page',

        // Bannière cookies (mise à jour BO modernisé).
        "Bannière RGPD conforme au Google Consent Mode V2. À chaque choix du visiteur, si %1\$s est défini sur le site, le plugin appelle %2\$s ; il pousse aussi un événement %3\$s dans le dataLayer à chaque changement. Dans GTM : activez le Consent Mode (état par défaut refusé), et utilisez cet événement comme déclencheur personnalisé pour vos propres balises conditionnées au consentement." => "GDPR banner, compliant with Google Consent Mode V2. On every visitor choice, if %1\$s is defined on the site, the plugin calls %2\$s; it also pushes a %3\$s event to the dataLayer on every change. In GTM: enable Consent Mode (default state denied), and use this event as a custom trigger for your own tags gated on consent.",

        // Calendrier (module calendar) et icône du bouton flottant.
        'Calendrier' => 'Calendar',
        "Ouvre un calendrier Saito Calendar Event (calendrier de l'Avent, compte à rebours) dans le bouton flottant, sur toutes les pages." => 'Opens a Saito Calendar Event calendar (advent calendar, countdown) in the floating button, on every page.',
        "Ce module affiche un calendrier du plugin Saito Calendar Event dans le bouton flottant. Installez et activez Saito Calendar Event pour l'utiliser." => 'This module shows a calendar from the Saito Calendar Event plugin in the floating button. Install and activate Saito Calendar Event to use it.',
        'Installer Saito Calendar Event' => 'Install Saito Calendar Event',
        "Quand ce module est actif, le bouton flottant prend une icône de calendrier qui ouvre directement le calendrier choisi ci-dessous, sur toutes les pages qui ne l'affichent pas déjà (sauf les fiches produit). Dans le pied de page, il redevient l'engrenage des réglages." => 'When this module is active, the floating button shows a calendar icon that directly opens the calendar chosen below, on every page that does not already show it (except product pages). In the footer, it turns back into the settings gear.',
        'Calendrier affiché' => 'Calendar shown',
        "Le plus récent en cours d'affichage" => 'Most recent currently displayed',
        "En dehors de sa période de publication (réglée dans le calendrier), l'icône n'apparaît pas." => 'Outside its publication period (set in the calendar), the icon does not appear.',

        // Stories.
        'Stories' => 'Stories',
        'Stories (Navi)' => 'Stories (Navi)',
        'Bulles vidéo "stories" sur la fiche produit, jusqu\'à 4 par produit (YouTube ou vidéo MP4 importée).' => 'Video "stories" bubbles on the product page, up to 4 per product (YouTube or uploaded MP4 video).',
        'Afficher automatiquement après la galerie produit' => 'Automatically display after the product gallery',
        'Décocher pour positionner les bulles vous-même via le shortcode %s (dans le contenu, un constructeur de page, ou un template de thème) plutôt qu\'automatiquement après les images du produit.' => 'Uncheck to position the bubbles yourself via the %s shortcode (in the content, a page builder, or a theme template) instead of automatically after the product images.',
        'Afficher le titre de la bulle' => 'Show the bubble title',
        'Afficher sur ordinateur' => 'Show on desktop',
        'Afficher sur mobile' => 'Show on mobile',
        'Bulles' => 'Bubbles',
        'Mockup' => 'Mockup',
        'Aspect de la bulle' => 'Bubble appearance',
        'Épaisseur de la bordure' => 'Border width',
        'Type de bordure' => 'Border type',
        'Dégradé' => 'Gradient',
        'Couleur unie' => 'Solid color',
        'Couleur de la bordure' => 'Border color',
        "Vide = couleur d'accent du bouton flottant." => 'Empty = floating button accent color.',
        'Angle du dégradé' => 'Gradient angle',
        'Couleur 1' => 'Color 1',
        'Couleur 2' => 'Color 2',
        'Couleur 3' => 'Color 3',
        'Réglage par défaut : anneau dégradé sombre/clair/sombre à 45°.' => 'Default setting: dark/light/dark gradient ring at 45°.',
        'Taille de la bulle' => 'Bubble size',
        'Couleur du fond du mockup téléphone' => 'Phone mockup background color',
        'Couleur de la croix (icône)' => 'Close icon color',
        'Couleur du fond du bouton de fermeture' => 'Close button background color',
        'Couleur du fond plein écran (mobile)' => 'Fullscreen background color (mobile)',
        'Aspect du mockup' => 'Mockup appearance',
        "Épaisseur du cadre autour de l'écran vidéo et taille du mockup de téléphone (panneau desktop/laptop/tablette)." => 'Thickness of the frame around the video screen and size of the phone mockup (desktop/laptop/tablet panel).',
        "Épaisseur du cadre autour de l'écran" => 'Frame thickness around the screen',
        'Taille du mockup de téléphone' => 'Phone mockup size',
        'Zoom de la vidéo' => 'Video zoom',
        'YouTube affiche parfois son propre bandeau titre/chaîne et son filigrane "Shorts" par-dessus la vidéo (surtout au chargement et à la fin), sans moyen de le retirer autrement. Zoomer la vidéo le pousse hors du cadre visible, au prix d\'un léger recadrage sur les côtés. 100 % = aucun recadrage.' => 'YouTube sometimes shows its own title/channel bar and "Shorts" watermark over the video (especially when loading and at the end), with no other way to remove it. Zooming the video pushes it out of the visible frame, at the cost of a slight crop on the sides. 100% = no cropping.',
        'Langue, taille du texte, contraste et curseur restent toujours actifs pour les visiteurs — seule leur visibilité par appareil se règle ici.' => 'Language, text size, contrast and cursor always stay active for visitors — only their visibility per device is configured here.',

        // Onglet Stories de la fiche produit (admin-product-tab.php).
        'Jusqu\'à 4 stories par produit. Chaque story affiche une bulle vidéo cliquable sur la fiche produit. Collez une URL ou un identifiant YouTube pour un aperçu immédiat, ou choisissez une vidéo MP4 depuis la médiathèque.' => 'Up to 4 stories per product. Each story shows a clickable video bubble on the product page. Paste a YouTube URL or ID for an instant preview, or choose an MP4 video from the media library.',
        'Story #%d' => 'Story #%d',
        'Configurée' => 'Configured',
        'Vide' => 'Empty',
        'Aucune vidéo' => 'No video',
        'URL ou identifiant YouTube' => 'YouTube URL or ID',
        'Libellé affiché' => 'Displayed label',
        'Prévisualisation personnalisée (optionnel)' => 'Custom preview (optional)',
        'Sans vidéo de prévisualisation, la bulle affiche une image fixe (vignette YouTube). Pour une bulle animée (mini-vidéo en boucle, plus vivante), importez un court extrait MP4 ci-dessous.' => 'Without a preview video, the bubble shows a still image (YouTube thumbnail). For an animated bubble (looping mini video, more lively), upload a short MP4 clip below.',
        'URL de la vidéo de prévisualisation (MP4)' => 'Preview video URL (MP4)',
        'Laisser vide pour utiliser la vignette YouTube par défaut.' => 'Leave empty to use the default YouTube thumbnail.',
        '...ou choisir depuis la médiathèque' => '...or choose from the media library',
        'Choisir une vidéo' => 'Choose a video',
        'Utiliser cette vidéo' => 'Use this video',
        'Seuls les fichiers .mp4 sont acceptés.' => 'Only .mp4 files are accepted.',

        // Panneau frontend Stories (stories.js, localisé via stories-frontend.php).
        'Story précédente' => 'Previous story',
        'Story suivante' => 'Next story',
        'Vidéo' => 'Video',
    );
}
