<?php
if ( ! defined( 'ABSPATH' ) ) exit;

// Sous-menu Saito > Navi (menu commun, voir includes/saito-hub/hub.php). Le
// slug navi-main ne change pas : les liens admin.php?page=navi-main
// existants restent valables.
add_action( 'admin_menu', 'navi_add_admin_menu' );
function navi_add_admin_menu() {
    $GLOBALS['navi_admin_page_hook'] = add_submenu_page(
        saito_hub_menu_slug(),
        __( 'Navi', 'saito-navi' ),
        __( 'Navi', 'saito-navi' ),
        'manage_options',
        'navi-main',
        'navi_render_dashboard_page'
    );
}

// Écran de la page Navi : son identifiant dépend du menu parent, d'où la
// valeur renvoyée par add_submenu_page() plutôt qu'un nom écrit en dur.
function navi_is_admin_page( $hook_suffix ) {
    return ! empty( $GLOBALS['navi_admin_page_hook'] ) && $GLOBALS['navi_admin_page_hook'] === $hook_suffix;
}

// Réglages transverses (pas propres à un module) : chacun a sa propre
// option d'activation enregistrée par son propre onglet désormais (voir
// navi_render_module_active_field(), helpers.php, et le
// navi_..._enregistrer_parametres() de chaque module) — seuls les réglages
// globaux ci-dessous vivent dans ce groupe central, rendu par l'onglet
// "Général" (navi_render_dashboard_page() ci-dessous).
add_action( 'admin_init', 'navi_register_module_settings' );
function navi_register_module_settings() {
    // Position du bouton flottant : un widget tiers (chat, WhatsApp...) est
    // très souvent logé en bas-droite sur les sites e-commerce, d'où ce
    // réglage pour éviter toute collision visuelle.
    register_setting(
        'navi_modules_group',
        'navi_fab_position',
        array(
            'type'              => 'string',
            'sanitize_callback' => 'navi_sanitize_fab_position',
            'default'           => 'right',
        )
    );

    // Couleurs de la DA (FAB + panneaux cookies/accessibilité) : chaque site
    // peut les adapter à sa propre identité visuelle sans toucher au CSS
    // (voir assets/css/core.css pour les variables --navi-color-ink*, et
    // includes/core/frontend.php pour la surcharge injectée par site).
    // sanitize_hex_color (WordPress core) renvoie '' pour une valeur vide ou
    // invalide : traité comme "pas de surcharge, garder la couleur par
    // défaut du plugin" par navi_color_ink()/navi_color_ink_soft()
    // (helpers.php), utilisées par la surcharge injectée dans
    // navi_enqueue_core_assets() (includes/core/frontend.php).
    register_setting(
        'navi_modules_group',
        'navi_color_ink',
        array(
            'type'              => 'string',
            'sanitize_callback' => 'sanitize_hex_color',
        )
    );
    register_setting(
        'navi_modules_group',
        'navi_color_ink_soft',
        array(
            'type'              => 'string',
            'sanitize_callback' => 'sanitize_hex_color',
        )
    );

    // Arrondis (boutons bannière cookies/panier sticky, image produit du
    // panier sticky) : même logique de surcharge que les couleurs
    // ci-dessus — voir navi_radius_button()/navi_radius_image() (helpers.php)
    // et la surcharge injectée dans includes/core/frontend.php.
    register_setting(
        'navi_modules_group',
        'navi_radius_button',
        array(
            'type'              => 'integer',
            'sanitize_callback' => 'navi_sanitize_radius',
            'default'           => 4,
        )
    );
    register_setting(
        'navi_modules_group',
        'navi_radius_image',
        array(
            'type'              => 'integer',
            'sanitize_callback' => 'navi_sanitize_radius',
            'default'           => 4,
        )
    );

    // Langue du plugin (voir navi_current_language(), includes/core/i18n.php) :
    // 'auto' laisse WPML/la locale du site décider, sinon force la langue
    // choisie quelle que soit la détection automatique.
    register_setting(
        'navi_modules_group',
        'navi_language',
        array(
            'type'              => 'string',
            'sanitize_callback' => 'navi_sanitize_language',
            'default'           => 'auto',
        )
    );
}

// Sélecteurs de couleur natifs WordPress (wp-color-picker), uniquement sur
// la page du tableau de bord du plugin : pas besoin de charger ce script sur
// le reste de l'admin.
add_action( 'admin_enqueue_scripts', 'navi_enqueue_color_picker_assets' );
function navi_enqueue_color_picker_assets( $hook_suffix ) {
    if ( ! navi_is_admin_page( $hook_suffix ) ) {
        return;
    }
    wp_enqueue_style( 'wp-color-picker' );
    wp_enqueue_script( 'wp-color-picker' );
    wp_add_inline_script(
        'wp-color-picker',
        "jQuery(function($){ $('.navi-color-picker').wpColorPicker(); });"
    );
}

// Design system du BO (assets/css/admin.css) : reskin de la page Navi
// uniquement (page unique désormais — modules réglés par onglet, voir
// navi_render_dashboard_page() ci-dessous), jamais chargé ailleurs dans
// l'admin WordPress.
add_action( 'admin_enqueue_scripts', 'navi_enqueue_admin_assets' );
function navi_enqueue_admin_assets( $hook_suffix ) {
    if ( ! navi_is_admin_page( $hook_suffix ) ) {
        return;
    }
    navi_enqueue_style( 'navi-admin-css', NAVI_PLUGIN_URL . 'assets/css/admin.css', array(), NAVI_VERSION );
    navi_enqueue_script( 'navi-admin-hash-referer-js', NAVI_PLUGIN_URL . 'assets/js/admin-hash-referer.js', array(), NAVI_VERSION, true );
    navi_enqueue_script( 'navi-admin-dashboard-tabs-js', NAVI_PLUGIN_URL . 'assets/js/admin-dashboard-tabs.js', array(), NAVI_VERSION, true );
}

/**
 * Page unique Navi > Navi, avec un onglet "Général" et un onglet par module
 * (contenu fourni par $module['settings_panel_callback'], voir
 * class-navi-module-registry.php et includes/modules/<nom>/admin-settings.php)
 * — remplace les anciennes sous-pages "Réglages" séparées par module.
 */
function navi_render_dashboard_page() {
    if ( ! navi_user_can_manage() ) {
        wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'saito-navi' ) );
    }
    $modules = Navi_Module_Registry::all();
    ?>
    <div class="wrap navi-admin">
        <?php navi_admin_page_header( __( 'Navi', 'saito-navi' ) ); ?>

        <h2 class="nav-tab-wrapper" id="navi-main-tabs">
            <a href="#general" class="nav-tab nav-tab-active" data-tab="general"><?php esc_html_e( 'General', 'saito-navi' ); ?></a>
            <?php foreach ( $modules as $id => $module ) : ?>
                <a href="#<?php echo esc_attr( $id ); ?>" class="nav-tab" data-tab="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( ! empty( $module['short_label'] ) ? $module['short_label'] : $module['label'] ); ?></a>
            <?php endforeach; ?>
        </h2>

        <div class="navi-admin-tab-panel" data-tab-panel="general">
            <?php navi_render_welcome_card(); ?>
            <form method="post" action="options.php">
                <?php settings_fields( 'navi_modules_group' ); ?>
                <?php navi_render_hash_preserving_referer_field(); ?>

                <div class="navi-admin-card">
                    <h2><?php esc_html_e( 'Floating button position', 'saito-navi' ); ?></h2>
                    <p>
                        <label for="navi_fab_position"><?php esc_html_e( 'Screen corner', 'saito-navi' ); ?></label><br />
                        <select name="navi_fab_position" id="navi_fab_position">
                            <option value="right" <?php selected( 'right', get_option( 'navi_fab_position', 'right' ) ); ?>><?php esc_html_e( 'Bottom right (default)', 'saito-navi' ); ?></option>
                            <option value="left" <?php selected( 'left', get_option( 'navi_fab_position', 'right' ) ); ?>><?php esc_html_e( 'Bottom left', 'saito-navi' ); ?></option>
                        </select>
                    </p>
                    <p class="description"><?php esc_html_e( 'Change this if another floating widget (chat, WhatsApp...) already occupies the bottom right of the site.', 'saito-navi' ); ?></p>
                </div>

                <div class="navi-admin-card">
                    <h2><?php esc_html_e( 'Plugin language', 'saito-navi' ); ?></h2>
                    <p class="description"><?php esc_html_e( 'By default, Navi follows the automatically detected language (WPML if active, otherwise the site\'s language). Choose a language here to force it, regardless of this detection.', 'saito-navi' ); ?></p>
                    <p>
                        <label for="navi_language"><?php esc_html_e( 'Language', 'saito-navi' ); ?></label><br />
                        <select name="navi_language" id="navi_language">
                            <?php foreach ( navi_available_languages() as $code => $label ) : ?>
                                <option value="<?php echo esc_attr( $code ); ?>" <?php selected( $code, navi_current_language_override() ); ?>><?php echo esc_html( $label ); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </p>
                </div>

                <div class="navi-admin-card">
                    <h2><?php esc_html_e( 'Appearance', 'saito-navi' ); ?></h2>
                    <p class="description"><?php esc_html_e( 'Colors of the floating button and panels (cookies, accessibility), corner radius of buttons and the product image (sticky cart): adapt to this site\'s visual identity.', 'saito-navi' ); ?></p>
                    <table class="form-table">
                        <tr valign="top">
                            <th scope="row"><label for="navi_color_ink"><?php esc_html_e( 'Primary color', 'saito-navi' ); ?></label></th>
                            <td><input type="text" name="navi_color_ink" id="navi_color_ink" class="navi-color-picker" value="<?php echo esc_attr( navi_color_ink() ); ?>" data-default-color="#1a1a1a" /></td>
                        </tr>
                        <tr valign="top">
                            <th scope="row"><label for="navi_color_ink_soft"><?php esc_html_e( 'Secondary color', 'saito-navi' ); ?></label></th>
                            <td><input type="text" name="navi_color_ink_soft" id="navi_color_ink_soft" class="navi-color-picker" value="<?php echo esc_attr( navi_color_ink_soft() ); ?>" data-default-color="#6b6b6b" /></td>
                        </tr>
                        <tr valign="top">
                            <th scope="row"><label for="navi_radius_button"><?php esc_html_e( 'Button corner radius (px)', 'saito-navi' ); ?></label></th>
                            <td>
                                <input type="number" name="navi_radius_button" id="navi_radius_button" min="0" max="50" value="<?php echo esc_attr( navi_radius_button() ); ?>" class="small-text" /> px
                                <p class="description"><?php esc_html_e( '0 = square corners. Affected buttons: cookie banner, sticky cart.', 'saito-navi' ); ?></p>
                            </td>
                        </tr>
                        <tr valign="top">
                            <th scope="row"><label for="navi_radius_image"><?php esc_html_e( 'Product image corner radius (px)', 'saito-navi' ); ?></label></th>
                            <td>
                                <input type="number" name="navi_radius_image" id="navi_radius_image" min="0" max="50" value="<?php echo esc_attr( navi_radius_image() ); ?>" class="small-text" /> px
                                <p class="description"><?php esc_html_e( 'Product thumbnail shown in the sticky cart.', 'saito-navi' ); ?></p>
                            </td>
                        </tr>
                    </table>
                </div>

                <?php submit_button(); ?>
            </form>
        </div>

        <?php foreach ( $modules as $id => $module ) : ?>
            <div class="navi-admin-tab-panel" data-tab-panel="<?php echo esc_attr( $id ); ?>" style="display:none;">
                <?php if ( ! empty( $module['settings_panel_callback'] ) && is_callable( $module['settings_panel_callback'] ) ) : ?>
                    <?php call_user_func( $module['settings_panel_callback'] ); ?>
                <?php else : ?>
                    <p class="description"><?php esc_html_e( 'Coming soon.', 'saito-navi' ); ?></p>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
    <?php
}
