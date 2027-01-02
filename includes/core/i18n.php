<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Traduction du plugin pilotée par la langue active détectée via WPML (qui
 * gère lui-même l'URL, quel que soit son format configuré : sous-dossier,
 * sous-domaine ou paramètre), avec repli sur la locale WordPress si WPML est
 * absent (celle du profil de l'utilisateur dans l'administration) — sans
 * dépendre d'un fichier .mo compilé ni d'un plugin de traduction
 * supplémentaire (Loco Translate, etc.). Un réglage explicite
 * (Navi > Navi > Langue du plugin) permet de forcer une langue quelle que
 * soit cette détection automatique — voir navi_available_languages().
 *
 * Dans une langue sans traduction, les chaînes d'origine s'affichent telles
 * quelles : l'anglais est la langue "source" du code, comme le demande
 * WordPress.org pour ouvrir le plugin aux traductions.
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
    return substr( determine_locale(), 0, 2 );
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
        'auto' => __( 'Automatic', 'saito-navi' ),
        'fr'   => 'Français',
        'en'   => 'English',
    );
}

function navi_sanitize_language( $value ) {
    return array_key_exists( $value, navi_available_languages() ) ? $value : 'auto';
}

// Intercepte toutes les chaînes du text-domain 'saito-navi' (que ce soit
// via __(), _e(), esc_html__(), esc_html_e(), esc_attr__() ou esc_attr_e() :
// toutes passent par ce même filtre). Une traduction de WordPress.org dans la
// langue active reste prioritaire ; sinon, le texte vient du dictionnaire
// français ci-dessous, ou du code (anglais).
add_filter( 'gettext', 'navi_translate_strings', 10, 3 );
function navi_translate_strings( $translated, $original, $domain ) {
    if ( 'saito-navi' !== $domain ) {
        return $translated;
    }

    $lang = navi_current_language();
    if ( $translated !== $original && 0 === strpos( determine_locale(), $lang ) ) {
        return $translated;
    }

    if ( 'fr' === $lang ) {
        $dictionary = navi_dictionary_fr();
        return isset( $dictionary[ $original ] ) ? $dictionary[ $original ] : $translated;
    }

    // Anglais imposé (réglage de Navi ou WPML) sur un site dans une autre langue.
    return 'en' === $lang ? $original : $translated;
}

/**
 * Dictionnaire anglais → français — une entrée par chaîne __()/_e()/
 * esc_html__()/esc_html_e()/esc_attr__()/esc_attr_e() du domaine 'saito-navi'
 * dans le code (vérifiable par un grep sur ", 'saito-navi' )"). À compléter à
 * chaque nouvelle chaîne ajoutée ailleurs dans le plugin, sous peine de
 * mélange de langues dans le BO/front pour les sites en français. Les textes
 * du menu Saito commun sont traduits à part (includes/saito-hub/i18n.php).
 */
function navi_dictionary_fr() {
    return array(
        'Back to top' => 'Haut de page',
        'Open menu' => 'Ouvrir le menu',
        'Close' => 'Fermer',
        'We use cookies to ensure the site works properly, analyze our traffic, and personalize our ads. You can choose your preferences below.' => 'Nous utilisons des cookies pour assurer le bon fonctionnement du site, analyser notre trafic et personnaliser nos publicités. Vous pouvez choisir vos préférences ci-dessous.',
        'Cookie consent' => 'Consentement cookies',
        'Cookies' => 'Cookies',
        'GDPR banner and Google Consent Mode V2, connected to the GTM DataLayer.' => 'Bannière RGPD et Google Consent Mode V2, connectée au DataLayer GTM.',
        'Logo' => 'Logo',
        'Manage consent' => 'Gérer le consentement',
        'Privacy policy' => 'Politique de confidentialité',
        'Legal notice' => 'Mentions légales',
        'Accept All' => 'Tout Accepter',
        'Reject All' => 'Tout Refuser',
        'Customize my choices' => 'Personnaliser mes choix',
        'Cookie preferences' => 'Préférences des cookies',
        'Strictly Necessary' => 'Strictement Nécessaires',
        'Required for the site (cart, security). Cannot be disabled.' => 'Requis pour le site (panier, sécurité). Non désactivables.',
        'Statistics (Google Analytics)' => 'Statistiques (Google Analytics)',
        'To measure the store\'s audience.' => 'Pour mesurer l\'audience de la boutique.',
        'Marketing (Facebook Pixel, Google Ads)' => 'Marketing (Pixel Facebook, Google Ads)',
        'To display targeted ads.' => 'Pour afficher des publicités ciblées.',
        'Save my choices' => 'Enregistrer mes choix',
        'Cancel' => 'Annuler',
        'Preferences saved' => 'Préférences enregistrées',
        'Manage cookies' => 'Gérer les cookies',
        'Accessibility' => 'Accessibilité',
        'Language (via WPML, or GTranslate if present on the page), text size, high contrast, enlarged cursor and underlined links.' => 'Langue (via WPML, ou GTranslate si présent sur la page), taille du texte, contraste élevé, curseur agrandi et soulignage des liens.',
        'You do not have sufficient permissions to access this page.' => 'Vous n\'avez pas les permissions nécessaires pour accéder à cette page.',
        'Coming soon.' => 'Bientôt disponible.',
        'General' => 'Général',
        'Enable this module' => 'Activer ce module',
        'Logo URL' => 'URL du Logo',
        'Leave empty to automatically use the site\'s logo (Appearance > Customize > Site Identity).' => 'Laisser vide pour utiliser automatiquement le logo du site (Apparence > Personnaliser > Identité du site).',
        'Leave empty if no logo should appear. The site does not yet have a logo configured in Appearance > Customize > Site Identity — as soon as it does, it will be used automatically here.' => 'Laisser vide si aucun logo ne doit apparaître. Le site n\'a pas encore de logo configuré dans Apparence > Personnaliser > Identité du site — dès qu\'il en aura un, il sera utilisé automatiquement ici.',
        'Banner text' => 'Texte de la bannière',
        'Privacy Policy URL' => 'URL Politique de confidentialité',
        'Legal Notice URL' => 'URL Mentions légales',
        'Navi' => 'Navi',
        'Floating button position' => 'Position du bouton flottant',
        'Screen corner' => 'Coin de l\'écran',
        'Bottom right (default)' => 'Bas droite (par défaut)',
        'Bottom left' => 'Bas gauche',
        'Change this if another floating widget (chat, WhatsApp...) already occupies the bottom right of the site.' => 'À changer si un autre widget flottant (chat, WhatsApp...) occupe déjà le bas droite du site.',
        'Appearance' => 'Apparence',
        'Colors of the floating button and panels (cookies, accessibility), corner radius of buttons and the product image (sticky cart): adapt to this site\'s visual identity.' => 'Couleurs du bouton flottant et des panneaux (cookies, accessibilité), arrondis des boutons et de l\'image produit (panier sticky) : à adapter à l\'identité visuelle de ce site.',
        'Primary color' => 'Couleur principale',
        'Secondary color' => 'Couleur secondaire',
        'Button corner radius (px)' => 'Arrondi des boutons (px)',
        'Product image corner radius (px)' => 'Arrondi de l\'image produit (px)',
        '0 = square corners. Affected buttons: cookie banner, sticky cart.' => '0 = angles droits. Boutons concernés : bannière cookies, panier sticky.',
        'Product thumbnail shown in the sticky cart.' => 'Miniature produit affichée dans le panier sticky.',
        'Language' => 'Langue',
        'Text size' => 'Taille du texte',
        'Decrease text size' => 'Réduire la taille du texte',
        'Increase text size' => 'Augmenter la taille du texte',
        'High contrast' => 'Contraste élevé',
        'Enlarged cursor' => 'Curseur agrandi',
        'Underline links' => 'Souligner les liens',
        'Reset settings' => 'Réinitialiser les réglages',
        'Go to settings (accessibility, cookies, cart)' => 'Aller aux réglages (accessibilité, cookies, panier)',
        'Skip to content' => 'Aller au contenu',
        'Top' => 'Haut',
        'Automatic' => 'Automatique',
        'Plugin language' => 'Langue du plugin',
        'By default, Navi follows the automatically detected language (WPML if active, otherwise the site\'s language). Choose a language here to force it, regardless of this detection.' => 'Par défaut, Navi suit la langue détectée automatiquement (WPML si actif, sinon la langue du site). Choisissez une langue ici pour l\'imposer, quelle que soit cette détection.',

        // Onboarding (Navi > Navi, onglet Général) — voir includes/core/onboarding.php.
        'First steps with Navi' => 'Premiers pas avec Navi',
        'Enable the modules you need from their own tab above.' => 'Activez les modules dont vous avez besoin depuis leur propre onglet ci-dessus.',
        'Adjust colors and corner radius to your brand in the "Appearance" card below.' => 'Adaptez les couleurs et les arrondis à votre identité visuelle dans la carte "Apparence" ci-dessous.',
        'Check the floating button position if another widget already occupies that corner of the screen.' => 'Vérifiez la position du bouton flottant si un autre widget occupe déjà ce coin de l\'écran.',

        // Bloc Gutenberg Stories — voir includes/modules/stories/block.php.
        'Video "stories" bubbles for a WooCommerce product.' => 'Bulles vidéo "stories" pour un produit WooCommerce.',

        // Panier automatique (sticky-cart).
        'Sticky add to cart' => 'Ajout au panier',
        'Product panel (image, variation, add to cart) anchored to the button, following the user across product pages.' => 'Panneau produit (image, variation, ajout au panier) ancré au bouton, qui suit l\'utilisateur sur les fiches produit.',
        'Cart' => 'Panier',
        'The cart panel automatically detects the product\'s price, name and image on the product page, trying several common locations (Gutenberg blocks, classic WooCommerce, a few common theme variants). If your theme does not display them correctly, specify a precise CSS selector here: it will be tried first, before automatic detection. Leave empty to keep automatic detection.' => 'Le panneau panier détecte automatiquement le prix, le nom et l\'image du produit sur la fiche produit, en essayant plusieurs emplacements courants (blocs Gutenberg, WooCommerce classique, quelques variantes de thèmes répandues). Si votre thème ne les affiche pas correctement, indiquez ici un sélecteur CSS précis : il sera essayé en priorité, avant la détection automatique. Laisser vide pour garder la détection automatique.',
        'Price CSS selector' => 'Sélecteur CSS du prix',
        'Product name CSS selector' => 'Sélecteur CSS du nom du produit',
        'Product image CSS selector' => 'Sélecteur CSS de l\'image du produit',
        'Add to cart - ' => 'Ajouter au panier - ',
        'Adding...' => 'Ajout en cours...',
        'Added' => 'Ajouté',
        'Out of stock' => 'Rupture de stock',
        'Choose an option' => 'Choisir une option',
        'Add to cart button text' => 'Texte du bouton d\'ajout au panier',
        'Add to cart' => 'Ajouter au panier',
        'The price is added automatically after this text. Leave empty for the default text.' => 'Le prix est ajouté automatiquement après ce texte. Laisser vide pour le texte par défaut.',
        'Out of stock text' => 'Texte de rupture de stock',
        'Shown instead of the button when the product or the selected variation is out of stock. Leave empty for the default text.' => 'Affiché à la place du bouton quand le produit ou la variation choisie est épuisé. Laisser vide pour le texte par défaut.',
        'Navi: WooCommerce is inactive. The "Automatic cart" and "Stories" modules will not work until WooCommerce is reactivated.' => 'Navi : WooCommerce est inactif. Les modules "Panier automatique" et "Stories" ne fonctionneront pas tant que WooCommerce ne sera pas réactivé.',
        'Variation swatch CSS selector' => 'Sélecteur CSS de la vignette de variation',
        'For the shade menu of the floating cart, when the WCBoost Variation Swatches plugin is not used. Enter a CSS selector targeting the container of each variation option in your theme, with {value} in place of the attribute value (e.g. "#{value}" if that element\'s ID matches the value, such as "15ml"). An image inside this container is used first, otherwise its background color. Leave empty if your theme has no swatch per variation.' => 'Pour le menu de teintes du panier flottant, quand le plugin WCBoost Variation Swatches n\'est pas utilisé. Renseignez un sélecteur CSS ciblant le conteneur de chaque option de variation sur votre thème, avec {value} à la place de la valeur de l\'attribut (ex. "#{value}" si l\'identifiant de cet élément correspond à la valeur, comme "15ml"). Une image à l\'intérieur de ce conteneur est utilisée en priorité, sinon sa couleur de fond. Laisser vide si votre thème n\'a pas de vignette par variation.',

        // Bannière cookies (mise à jour BO modernisé).
        'GDPR banner, compliant with Google Consent Mode V2. On every visitor choice, if %1$s is defined on the site, the plugin calls %2$s; it also pushes a %3$s event to the dataLayer on every change. In GTM: enable Consent Mode (default state denied), and use this event as a custom trigger for your own tags gated on consent.' => 'Bannière RGPD conforme au Google Consent Mode V2. À chaque choix du visiteur, si %1$s est défini sur le site, le plugin appelle %2$s ; il pousse aussi un événement %3$s dans le dataLayer à chaque changement. Dans GTM : activez le Consent Mode (état par défaut refusé), et utilisez cet événement comme déclencheur personnalisé pour vos propres balises conditionnées au consentement.',

        // Calendrier (module calendar) et icône du bouton flottant.
        'Calendar' => 'Calendrier',
        'Opens a Saito Calendar Event calendar (advent calendar, countdown) in the floating button, on every page.' => 'Ouvre un calendrier Saito Calendar Event (calendrier de l\'Avent, compte à rebours) dans le bouton flottant, sur toutes les pages.',
        'This module shows a calendar from the Saito Calendar Event plugin in the floating button. Install and activate Saito Calendar Event to use it.' => 'Ce module affiche un calendrier du plugin Saito Calendar Event dans le bouton flottant. Installez et activez Saito Calendar Event pour l\'utiliser.',
        'Install Saito Calendar Event' => 'Installer Saito Calendar Event',
        'When this module is active, the floating button shows a calendar icon that directly opens the calendar chosen below, on every page that does not already show it (except product pages). In the footer, it turns back into the settings gear.' => 'Quand ce module est actif, le bouton flottant prend une icône de calendrier qui ouvre directement le calendrier choisi ci-dessous, sur toutes les pages qui ne l\'affichent pas déjà (sauf les fiches produit). Dans le pied de page, il redevient l\'engrenage des réglages.',
        'Calendar shown' => 'Calendrier affiché',
        'Most recent currently displayed' => 'Le plus récent en cours d\'affichage',
        'Outside its publication period (set in the calendar), the icon does not appear.' => 'En dehors de sa période de publication (réglée dans le calendrier), l\'icône n\'apparaît pas.',

        // Stories.
        'Stories' => 'Stories',
        'Stories (Navi)' => 'Stories (Navi)',
        'Video "stories" bubbles on the product page, up to 4 per product (YouTube or uploaded MP4 video).' => 'Bulles vidéo "stories" sur la fiche produit, jusqu\'à 4 par produit (YouTube ou vidéo MP4 importée).',
        'Automatically display after the product gallery' => 'Afficher automatiquement après la galerie produit',
        'Uncheck to position the bubbles yourself via the %s shortcode (in the content, a page builder, or a theme template) instead of automatically after the product images.' => 'Décocher pour positionner les bulles vous-même via le shortcode %s (dans le contenu, un constructeur de page, ou un template de thème) plutôt qu\'automatiquement après les images du produit.',
        'Show the bubble title' => 'Afficher le titre de la bulle',
        'Show on desktop' => 'Afficher sur ordinateur',
        'Show on mobile' => 'Afficher sur mobile',
        'Bubbles' => 'Bulles',
        'Mockup' => 'Mockup',
        'Bubble appearance' => 'Aspect de la bulle',
        'Border width' => 'Épaisseur de la bordure',
        'Border type' => 'Type de bordure',
        'Gradient' => 'Dégradé',
        'Solid color' => 'Couleur unie',
        'Border color' => 'Couleur de la bordure',
        'Empty = floating button accent color.' => 'Vide = couleur d\'accent du bouton flottant.',
        'Gradient angle' => 'Angle du dégradé',
        'Color 1' => 'Couleur 1',
        'Color 2' => 'Couleur 2',
        'Color 3' => 'Couleur 3',
        'Default setting: dark/light/dark gradient ring at 45°.' => 'Réglage par défaut : anneau dégradé sombre/clair/sombre à 45°.',
        'Bubble size' => 'Taille de la bulle',
        'Phone mockup background color' => 'Couleur du fond du mockup téléphone',
        'Close icon color' => 'Couleur de la croix (icône)',
        'Close button background color' => 'Couleur du fond du bouton de fermeture',
        'Fullscreen background color (mobile)' => 'Couleur du fond plein écran (mobile)',
        'Mockup appearance' => 'Aspect du mockup',
        'Thickness of the frame around the video screen and size of the phone mockup (desktop/laptop/tablet panel).' => 'Épaisseur du cadre autour de l\'écran vidéo et taille du mockup de téléphone (panneau desktop/laptop/tablette).',
        'Frame thickness around the screen' => 'Épaisseur du cadre autour de l\'écran',
        'Phone mockup size' => 'Taille du mockup de téléphone',
        'Video zoom' => 'Zoom de la vidéo',
        'YouTube sometimes shows its own title/channel bar and "Shorts" watermark over the video (especially when loading and at the end), with no other way to remove it. Zooming the video pushes it out of the visible frame, at the cost of a slight crop on the sides. 100% = no cropping.' => 'YouTube affiche parfois son propre bandeau titre/chaîne et son filigrane "Shorts" par-dessus la vidéo (surtout au chargement et à la fin), sans moyen de le retirer autrement. Zoomer la vidéo le pousse hors du cadre visible, au prix d\'un léger recadrage sur les côtés. 100 % = aucun recadrage.',
        'Language, text size, contrast and cursor always stay active for visitors — only their visibility per device is configured here.' => 'Langue, taille du texte, contraste et curseur restent toujours actifs pour les visiteurs — seule leur visibilité par appareil se règle ici.',

        // Onglet Stories de la fiche produit (admin-product-tab.php).
        'Up to 4 stories per product. Each story shows a clickable video bubble on the product page. Paste a YouTube URL or ID for an instant preview, or choose an MP4 video from the media library.' => 'Jusqu\'à 4 stories par produit. Chaque story affiche une bulle vidéo cliquable sur la fiche produit. Collez une URL ou un identifiant YouTube pour un aperçu immédiat, ou choisissez une vidéo MP4 depuis la médiathèque.',
        'Story #%d' => 'Story #%d',
        'Configured' => 'Configurée',
        'Empty' => 'Vide',
        'No video' => 'Aucune vidéo',
        'YouTube URL or ID' => 'URL ou identifiant YouTube',
        'Displayed label' => 'Libellé affiché',
        'Custom preview (optional)' => 'Prévisualisation personnalisée (optionnel)',
        'Without a preview video, the bubble shows a still image (YouTube thumbnail). For an animated bubble (looping mini video, more lively), upload a short MP4 clip below.' => 'Sans vidéo de prévisualisation, la bulle affiche une image fixe (vignette YouTube). Pour une bulle animée (mini-vidéo en boucle, plus vivante), importez un court extrait MP4 ci-dessous.',
        'Preview video URL (MP4)' => 'URL de la vidéo de prévisualisation (MP4)',
        'Leave empty to use the default YouTube thumbnail.' => 'Laisser vide pour utiliser la vignette YouTube par défaut.',
        '...or choose from the media library' => '...ou choisir depuis la médiathèque',
        'Choose a video' => 'Choisir une vidéo',
        'Use this video' => 'Utiliser cette vidéo',
        'Only .mp4 files are accepted.' => 'Seuls les fichiers .mp4 sont acceptés.',

        // Panneau frontend Stories (stories.js, localisé via stories-frontend.php).
        'Previous story' => 'Story précédente',
        'Next story' => 'Story suivante',
        'Video' => 'Vidéo',
    );
}
