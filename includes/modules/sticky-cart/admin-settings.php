<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Réglages du panneau panier : aucun des trois sites d'origine n'avait ce
 * réglage (l'activation seule suffisait, chacun avait son propre code
 * adapté à son thème). Un plugin public ne peut pas deviner à l'avance le
 * balisage de chaque thème WooCommerce existant — la chaîne de sélecteurs
 * CSS intégrée à assets/js/sticky-cart.js couvre les cas les plus courants
 * (blocs Gutenberg, WooCommerce classique, quelques variantes de thèmes
 * répandues), mais un marchand sur un thème non couvert doit pouvoir
 * renseigner lui-même le bon sélecteur plutôt que d'attendre une mise à
 * jour du plugin — même mécanisme que la surcharge de couleur (Navi >
 * Navi > Apparence, includes/core/admin-menu.php) : valeur par défaut =
 * chaîne de secours intégrée, un réglage explicite est essayé en premier.
 */
add_action( 'admin_init', 'navi_sticky_enregistrer_parametres' );
function navi_sticky_enregistrer_parametres() {
    register_setting( 'navi_sticky_options_group', 'navi_sticky_selector_price', array( 'sanitize_callback' => 'sanitize_text_field' ) );
    register_setting( 'navi_sticky_options_group', 'navi_sticky_selector_name', array( 'sanitize_callback' => 'sanitize_text_field' ) );
    register_setting( 'navi_sticky_options_group', 'navi_sticky_selector_image', array( 'sanitize_callback' => 'sanitize_text_field' ) );
    register_setting( 'navi_sticky_options_group', 'navi_sticky_selector_swatch', array( 'sanitize_callback' => 'sanitize_text_field' ) );

    // Textes du panneau : vide = texte par défaut traduit (voir
    // navi_sticky_text(), sticky-frontend.php).
    register_setting( 'navi_sticky_options_group', 'navi_sticky_text_add_to_cart', array( 'sanitize_callback' => 'sanitize_text_field' ) );
    register_setting( 'navi_sticky_options_group', 'navi_sticky_text_out_of_stock', array( 'sanitize_callback' => 'sanitize_text_field' ) );

    // Activation du module + visibilité par appareil (voir navi_render_module_active_field()/
    // navi_render_visibility_fields, helpers.php).
    register_setting( 'navi_sticky_options_group', 'navi_module_active_sticky-cart', array( 'type' => 'integer', 'sanitize_callback' => 'navi_sanitize_checkbox', 'default' => 1 ) );
    register_setting( 'navi_sticky_options_group', 'navi_show_desktop_sticky-cart', array( 'type' => 'integer', 'sanitize_callback' => 'navi_sanitize_checkbox', 'default' => 1 ) );
    register_setting( 'navi_sticky_options_group', 'navi_show_mobile_sticky-cart', array( 'type' => 'integer', 'sanitize_callback' => 'navi_sanitize_checkbox', 'default' => 1 ) );
}

// Contenu de l'onglet "Panier" (Navi > Navi) — voir
// navi_cookie_render_settings_panel() (cookie-consent/admin-settings.php)
// pour le patron général.
function navi_sticky_render_settings_panel() {
    ?>
    <form method="post" action="options.php">
        <?php settings_fields( 'navi_sticky_options_group' ); ?>
        <?php navi_render_hash_preserving_referer_field(); ?>
        <div class="navi-admin-card">
            <p class="description">
                <?php esc_html_e( 'The cart panel automatically detects the product\'s price, name and image on the product page, trying several common locations (Gutenberg blocks, classic WooCommerce, a few common theme variants). If your theme does not display them correctly, specify a precise CSS selector here: it will be tried first, before automatic detection. Leave empty to keep automatic detection.', 'saito-navi' ); ?>
            </p>
            <table class="form-table">
                <?php navi_render_module_active_field( 'sticky-cart' ); ?>
                <tr valign="top">
                    <th scope="row"><label for="navi_sticky_selector_price"><?php esc_html_e( 'Price CSS selector', 'saito-navi' ); ?></label></th>
                    <td><input type="text" name="navi_sticky_selector_price" id="navi_sticky_selector_price" value="<?php echo esc_attr( get_option( 'navi_sticky_selector_price', '' ) ); ?>" class="regular-text" placeholder=".summary .price" /></td>
                </tr>
                <tr valign="top">
                    <th scope="row"><label for="navi_sticky_selector_name"><?php esc_html_e( 'Product name CSS selector', 'saito-navi' ); ?></label></th>
                    <td><input type="text" name="navi_sticky_selector_name" id="navi_sticky_selector_name" value="<?php echo esc_attr( get_option( 'navi_sticky_selector_name', '' ) ); ?>" class="regular-text" placeholder="h1.product_title" /></td>
                </tr>
                <tr valign="top">
                    <th scope="row"><label for="navi_sticky_selector_image"><?php esc_html_e( 'Product image CSS selector', 'saito-navi' ); ?></label></th>
                    <td><input type="text" name="navi_sticky_selector_image" id="navi_sticky_selector_image" value="<?php echo esc_attr( get_option( 'navi_sticky_selector_image', '' ) ); ?>" class="regular-text" placeholder=".woocommerce-product-gallery__image img" /></td>
                </tr>
                <tr valign="top">
                    <th scope="row"><label for="navi_sticky_selector_swatch"><?php esc_html_e( 'Variation swatch CSS selector', 'saito-navi' ); ?></label></th>
                    <td>
                        <input type="text" name="navi_sticky_selector_swatch" id="navi_sticky_selector_swatch" value="<?php echo esc_attr( get_option( 'navi_sticky_selector_swatch', '' ) ); ?>" class="regular-text" placeholder="#{value}" />
                        <p class="description">
                            <?php esc_html_e( 'For the shade menu of the floating cart, when the WCBoost Variation Swatches plugin is not used. Enter a CSS selector targeting the container of each variation option in your theme, with {value} in place of the attribute value (e.g. "#{value}" if that element\'s ID matches the value, such as "15ml"). An image inside this container is used first, otherwise its background color. Leave empty if your theme has no swatch per variation.', 'saito-navi' ); ?>
                        </p>
                    </td>
                </tr>
                <tr valign="top">
                    <th scope="row"><label for="navi_sticky_text_add_to_cart"><?php esc_html_e( 'Add to cart button text', 'saito-navi' ); ?></label></th>
                    <td>
                        <input type="text" name="navi_sticky_text_add_to_cart" id="navi_sticky_text_add_to_cart" value="<?php echo esc_attr( get_option( 'navi_sticky_text_add_to_cart', '' ) ); ?>" class="regular-text" placeholder="<?php esc_attr_e( 'Add to cart', 'saito-navi' ); ?>" />
                        <p class="description"><?php esc_html_e( 'The price is added automatically after this text. Leave empty for the default text.', 'saito-navi' ); ?></p>
                    </td>
                </tr>
                <tr valign="top">
                    <th scope="row"><label for="navi_sticky_text_out_of_stock"><?php esc_html_e( 'Out of stock text', 'saito-navi' ); ?></label></th>
                    <td>
                        <input type="text" name="navi_sticky_text_out_of_stock" id="navi_sticky_text_out_of_stock" value="<?php echo esc_attr( get_option( 'navi_sticky_text_out_of_stock', '' ) ); ?>" class="regular-text" placeholder="<?php esc_attr_e( 'Out of stock', 'saito-navi' ); ?>" />
                        <p class="description"><?php esc_html_e( 'Shown instead of the button when the product or the selected variation is out of stock. Leave empty for the default text.', 'saito-navi' ); ?></p>
                    </td>
                </tr>
                <?php navi_render_visibility_fields( 'sticky-cart' ); ?>
            </table>
        </div>
        <?php submit_button(); ?>
    </form>
    <?php
}
