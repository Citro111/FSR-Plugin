<?php
/**
 * FSR ET/IT – optionaler Schneefall-Effekt.
 *
 * Dieses Modul wird über den Haupteinstieg des Plugins eingebunden.
 */

if (!defined('ABSPATH')) {
    exit;
}

const FSR_ETIT_SNOWFALL_OPTION = 'fsr_etit_snowfall_settings';
const FSR_ETIT_SNOWFALL_PAGE   = 'fsr-etit-settings-snowfall';

add_action('admin_menu', 'fsr_etit_snowfall_admin_menu');
add_action('admin_init', 'fsr_etit_snowfall_register_settings');
add_action('admin_enqueue_scripts', 'fsr_etit_snowfall_admin_assets');
add_action('wp_enqueue_scripts', 'fsr_etit_snowfall_frontend_assets');

/** Default configuration. Disabled until an admin explicitly enables it. */
function fsr_etit_snowfall_defaults(): array {
    return [
        'enabled'  => false,
        'image_id' => 0,
        'chance'   => 5,
    ];
}

/** Return normalized, validated settings. */
function fsr_etit_snowfall_settings(): array {
    $stored = get_option(FSR_ETIT_SNOWFALL_OPTION, []);
    $stored = is_array($stored) ? $stored : [];
    $settings = wp_parse_args($stored, fsr_etit_snowfall_defaults());

    $image_id = absint($settings['image_id']);
    if ($image_id && !wp_attachment_is_image($image_id)) {
        $image_id = 0;
    }

    $chance = max(1, min(100, absint($settings['chance'])));

    return [
        'enabled'  => !empty($settings['enabled']),
        'image_id' => $image_id,
        'chance'   => $chance,
    ];
}

/** Register the option with WordPress' Settings API. */
function fsr_etit_snowfall_register_settings(): void {
    register_setting(
        'fsr_etit_snowfall_settings_group',
        FSR_ETIT_SNOWFALL_OPTION,
        [
            'type'              => 'array',
            'sanitize_callback' => 'fsr_etit_snowfall_sanitize_settings',
            'default'           => fsr_etit_snowfall_defaults(),
        ]
    );
}

/** Sanitize submitted settings; only image attachments can be selected. */
function fsr_etit_snowfall_sanitize_settings($input): array {
    $input = is_array($input) ? wp_unslash($input) : [];

    $image_id = absint($input['image_id'] ?? 0);
    if ($image_id && !wp_attachment_is_image($image_id)) {
        $image_id = 0;
    }

    $chance = absint($input['chance'] ?? 5);
    $chance = max(1, min(100, $chance));

    return [
        'enabled'  => !empty($input['enabled']),
        'image_id' => $image_id,
        'chance'   => $chance,
    ];
}

/** Add a dedicated page below the existing FSR ET/IT menu. */
function fsr_etit_snowfall_admin_menu(): void {
    add_submenu_page(
        'fsr-etit-settings',
        'Schneefall – FSR ET/IT',
        'Schneefall',
        'manage_options',
        FSR_ETIT_SNOWFALL_PAGE,
        'fsr_etit_snowfall_render_admin_page'
    );
}

/** Load the WordPress media picker only on this settings page. */
function fsr_etit_snowfall_admin_assets(string $hook_suffix): void {
    $page = isset($_GET['page'])
        ? sanitize_key(fsr_etit_scalar_string(wp_unslash($_GET['page'])))
        : '';

    if ($page !== FSR_ETIT_SNOWFALL_PAGE) {
        return;
    }

    wp_enqueue_media();
    wp_enqueue_script(
        'fsr-etit-snowfall-admin',
        FSR_ETIT_URL . 'winter/assets/snowfall-admin.js',
        ['jquery'],
        FSR_ETIT_VERSION,
        true
    );
}

/** Render the settings form. */
function fsr_etit_snowfall_render_admin_page(): void {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Du hast keine Berechtigung, diese Seite aufzurufen.', 'fsr-etit-website-tools'));
    }

    $settings = fsr_etit_snowfall_settings();
    $image_url = $settings['image_id']
        ? wp_get_attachment_image_url($settings['image_id'], 'medium')
        : false;
    ?>
    <div class="wrap">
        <h1>Schneefall</h1>
        <p>Mit geringer Wahrscheinlichkeit rieseln beim Laden einer Seite Bilder über den Bildschirm.</p>

        <form method="post" action="options.php">
            <?php settings_fields('fsr_etit_snowfall_settings_group'); ?>

            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row">Effekt aktivieren</th>
                    <td>
                        <label for="fsr-etit-snowfall-enabled">
                            <input
                                type="checkbox"
                                id="fsr-etit-snowfall-enabled"
                                name="<?php echo esc_attr(FSR_ETIT_SNOWFALL_OPTION); ?>[enabled]"
                                value="1"
                                <?php checked($settings['enabled']); ?>
                            >
                            Schneefall im Frontend erlauben
                        </label>
                    </td>
                </tr>
                <tr>
                    <th scope="row">Schneeflocken-Bild</th>
                    <td>
                        <input
                            type="hidden"
                            id="fsr-etit-snowfall-image-id"
                            name="<?php echo esc_attr(FSR_ETIT_SNOWFALL_OPTION); ?>[image_id]"
                            value="<?php echo esc_attr((string) $settings['image_id']); ?>"
                        >
                        <div id="fsr-etit-snowfall-preview" style="margin-bottom:10px;">
                            <?php if ($image_url) : ?>
                                <img src="<?php echo esc_url($image_url); ?>" alt="Ausgewähltes Schneeflocken-Bild" style="display:block;max-width:160px;max-height:160px;width:auto;height:auto;">
                            <?php else : ?>
                                <p class="description">Noch kein Bild ausgewählt.</p>
                            <?php endif; ?>
                        </div>
                        <button type="button" class="button" id="fsr-etit-snowfall-select-image">Bild auswählen</button>
                        <button type="button" class="button" id="fsr-etit-snowfall-remove-image" <?php echo $settings['image_id'] ? '' : 'hidden'; ?>>Bild entfernen</button>
                        <p class="description">Am besten eignet sich ein PNG oder WebP mit transparentem Hintergrund.</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="fsr-etit-snowfall-chance">Wahrscheinlichkeit</label></th>
                    <td>
                        <input
                            type="number"
                            id="fsr-etit-snowfall-chance"
                            name="<?php echo esc_attr(FSR_ETIT_SNOWFALL_OPTION); ?>[chance]"
                            value="<?php echo esc_attr((string) $settings['chance']); ?>"
                            min="1"
                            max="100"
                            step="1"
                            class="small-text"
                        > % pro Seitenaufruf
                        <p class="description">Beispiel: 5 bedeutet, dass der Effekt bei ungefähr 5 von 100 Seitenaufrufen startet.</p>
                    </td>
                </tr>
            </table>

            <?php submit_button('Einstellungen speichern'); ?>
        </form>
    </div>
    <?php
}

/** Enqueue frontend assets only when the effect can actually run. */
function fsr_etit_snowfall_frontend_assets(): void {
    if (is_admin()) {
        return;
    }

    $settings = fsr_etit_snowfall_settings();
    if (!$settings['enabled'] || !$settings['image_id']) {
        return;
    }

    $image_url = wp_get_attachment_image_url($settings['image_id'], 'full');
    if (!$image_url) {
        return;
    }

    wp_enqueue_style(
        'fsr-etit-snowfall',
        FSR_ETIT_URL . 'winter/assets/snowfall.css',
        [],
        FSR_ETIT_VERSION
    );

    wp_enqueue_script(
        'fsr-etit-snowfall',
        FSR_ETIT_URL . 'winter/assets/snowfall.js',
        [],
        FSR_ETIT_VERSION,
        true
    );

    wp_localize_script(
        'fsr-etit-snowfall',
        'FSREtitSnowfall',
        [
            'imageUrl'  => esc_url_raw($image_url),
            'chance'    => $settings['chance'],
            'flakeCount'=> 18,
        ]
    );
}
