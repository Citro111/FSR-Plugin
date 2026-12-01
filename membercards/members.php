<?php
if (!defined('ABSPATH')) exit;

add_action('init', 'fsr_register_member_post_type');
add_action('admin_init', 'fsr_maybe_migrate_legacy_members');
add_action('admin_init', 'fsr_register_membercards_layout_settings');
add_action('admin_enqueue_scripts', 'fsr_members_admin_assets');
add_shortcode('fsr_members', 'fsr_members_shortcode_renderer');
add_action('wp_ajax_fsr_save_member_order', 'fsr_ajax_save_member_order_handler');
add_action('wp_ajax_fsr_import_members', 'fsr_ajax_import_members_handler');
add_action('wp_enqueue_scripts', 'fsr_members_frontend_assets');

function fsr_members_frontend_assets() {
    wp_enqueue_style(
        'fsr-members-css',
        plugin_dir_url(__FILE__) . 'members.css',
        [],
        FSR_ETIT_VERSION
    );
}

function fsr_members_admin_assets($hook) {
    $page = isset($_GET['page'])
        ? sanitize_key(fsr_etit_scalar_string(wp_unslash($_GET['page'])))
        : '';

    // Membercards assets are intentionally scoped to their own admin page.
    // Loading them on every FSR ET/IT settings tab caused styling bleed into
    // unrelated tools such as the link marker.
    if ($page !== 'fsr-etit-settings-membercards') {
        return;
    }

    // Load the native WordPress Media Library modal on this settings page only.
    wp_enqueue_media();
    wp_enqueue_script('jquery-ui-sortable');
    wp_enqueue_style(
        'fsr-members-admin-css',
        plugin_dir_url(__FILE__) . 'assets/admin-style.css',
        [],
        FSR_ETIT_VERSION
    );
}

function fsr_register_member_post_type() {
    register_post_type('fsr_member', [
        'labels' => [
            'name' => 'Mitglieder',
            'singular_name' => 'Mitglied',
        ],
        'public' => false,
        'show_ui' => false,
        'show_in_menu' => false,
        'show_in_rest' => false,
        'supports' => ['title', 'page-attributes'],
        'capability_type' => 'post',
        'map_meta_cap' => true,
        'exclude_from_search' => true,
    ]);
}

function fsr_member_default_record() {
    return [
        'id' => 0,
        'sort_order' => 0,
        'first_name' => '',
        'last_name' => '',
        'image' => '',
        'studiengang' => '',
        'abschluss' => '',
        'pronomen' => '',
        'email_prefix' => '',
        'amt' => '',
        'erstes_jahr' => '',
        'semester_anzahl' => '',
        'abgang_jahr' => '',
        'team' => FSR_TEAM1,
    ];
}

function fsr_member_normalize_team($team) {
    $team = sanitize_key((string) $team);
    return in_array($team, [FSR_TEAM1, FSR_TEAM2, FSR_TEAM3], true) ? $team : FSR_TEAM1;
}

function fsr_member_clean_text($value) {
    return trim(sanitize_text_field(wp_unslash((string) $value)));
}

function fsr_member_is_empty($member) {
    foreach (['first_name', 'last_name', 'image', 'studiengang', 'abschluss', 'pronomen', 'email_prefix', 'amt', 'erstes_jahr', 'semester_anzahl', 'abgang_jahr'] as $key) {
        if (!empty($member[$key])) {
            return false;
        }
    }
    return true;
}

function fsr_sanitize_member_record($member) {
    $member = wp_parse_args(is_array($member) ? $member : [], fsr_member_default_record());
    $member['id'] = absint($member['id']);
    $member['sort_order'] = absint($member['sort_order']);
    $member['first_name'] = fsr_member_clean_text($member['first_name']);
    $member['last_name'] = fsr_member_clean_text($member['last_name']);
    $member['image'] = fsr_sanitize_image_value($member['image']);
    $member['studiengang'] = fsr_member_clean_text($member['studiengang']);
    $member['abschluss'] = in_array($member['abschluss'], ['B.Sc.', 'M.Sc.','Abgeschlossen'], true) ? $member['abschluss'] : '';
    $member['pronomen'] = fsr_member_clean_text($member['pronomen']);
    $member['email_prefix'] = fsr_member_clean_text($member['email_prefix']);
    $member['amt'] = fsr_member_clean_text($member['amt']);
    $member['erstes_jahr'] = fsr_member_clean_text($member['erstes_jahr']);
    $member['semester_anzahl'] = $member['semester_anzahl'] === '' ? '' : absint($member['semester_anzahl']);
    $member['abgang_jahr'] = fsr_member_clean_text($member['abgang_jahr']);
    $member['team'] = fsr_member_normalize_team($member['team']);
    $tags = array_filter(array_map('trim', explode(',', $member['amt'])));
    $amt_order = get_option('fsr_membercards_amt_order', FSR_DEFAULT_AMT_ORDER);
    $tags = fsr_sort_tags($tags, $amt_order);
    $member['amt'] = implode(', ', $tags);
    return $member;
}

function fsr_sanitize_members_payload($input) {
    $clean = ['members' => []];
    if (!is_array($input) || empty($input['members']) || !is_array($input['members'])) {
        return $clean;
    }
    foreach ($input['members'] as $member) {
        $member = fsr_sanitize_member_record($member);
        if (fsr_member_is_empty($member) && empty($member['id'])) {
            continue;
        }
        $clean['members'][] = $member;
    }
    return $clean;
}

function fsr_get_members_posts($team = 'all') {
    $query_args = [
        'post_type' => 'fsr_member',
        'post_status' => 'publish',
        'posts_per_page' => -1,
        'orderby' => 'menu_order',
        'order' => 'ASC',
    ];
    if ($team !== 'all') {
        $query_args['meta_query'] = [[
            'key' => 'team',
            'value' => fsr_member_normalize_team($team),
        ]];
    }
    $posts = get_posts($query_args);
    $members = [];
    foreach ($posts as $post) {
        $members[] = fsr_member_post_to_record($post);
    }
    return $members;
}

function fsr_member_post_to_record($post) {
    $record = fsr_member_default_record();
    $record['id'] = $post->ID;
    $record['sort_order'] = (int) $post->menu_order;
    $record['first_name'] = (string) get_post_meta($post->ID, 'first_name', true);
    $record['last_name'] = (string) get_post_meta($post->ID, 'last_name', true);
    $record['image'] = (string) get_post_meta($post->ID, 'image', true);
    $record['studiengang'] = (string) get_post_meta($post->ID, 'studiengang', true);
    $record['abschluss'] = (string) get_post_meta($post->ID, 'abschluss', true);
    $record['pronomen'] = (string) get_post_meta($post->ID, 'pronomen', true);
    $record['email_prefix'] = (string) get_post_meta($post->ID, 'email_prefix', true);
    $record['amt'] = (string) get_post_meta($post->ID, 'amt', true);
    $record['erstes_jahr'] = (string) get_post_meta($post->ID, 'erstes_jahr', true);
    $record['semester_anzahl'] = (string) get_post_meta($post->ID, 'semester_anzahl', true);
    $record['abgang_jahr'] = (string) get_post_meta($post->ID, 'abgang_jahr', true);
    $record['team'] = fsr_member_normalize_team(get_post_meta($post->ID, 'team', true));
    return $record;
}

function fsr_get_members_data($team = 'all') {
    $members = fsr_get_members_posts($team);
    if (!empty($members)) {
        return ['members' => $members];
    }
    $legacy = get_option('fsr_members_settings', ['members' => []]);
    if (!empty($legacy['members']) && is_array($legacy['members'])) {
        $legacy_members = [];
        foreach ($legacy['members'] as $index => $member) {
            $member['sort_order'] = $index;
            $member = fsr_sanitize_member_record($member);
            if ($team === 'ehemalige') {
                continue;
            }
            if ($team !== 'all' && $team !== 'ehemalige' && $member['team'] !== fsr_member_normalize_team($team)) {
                continue;
            }
            if (fsr_member_is_empty($member)) {
                continue;
            }
            $legacy_members[] = $member;
        }
        return ['members' => $legacy_members];
    }
    return ['members' => []];
}

function fsr_member_post_title($member) {
    $name = trim(($member['first_name'] ?? '') . ' ' . ($member['last_name'] ?? ''));
    if ($name !== '') {
        return $name;
    }

    if (!empty($member['email_prefix'])) {
        return $member['email_prefix'];
    }

    return 'Mitglied';
}

function fsr_upsert_member_records($members, $delete_missing = true) {
    $members = array_values($members);
    $existing_posts = get_posts([
        'post_type' => 'fsr_member',
        'post_status' => 'any',
        'posts_per_page' => -1,
        'fields' => 'ids',
    ]);
    $existing_ids = array_map('absint', $existing_posts);
    $saved_ids = [];

    foreach ($members as $index => $member) {
        $member = fsr_sanitize_member_record($member);
        if (fsr_member_is_empty($member) && empty($member['id'])) {
            continue;
        }

        $post_title = fsr_member_post_title($member);
        $post_data = [
            'post_type' => 'fsr_member',
            'post_status' => 'publish',
            'post_title' => $post_title,
            'menu_order' => (int) $index,
        ];

        if (!empty($member['id']) && in_array($member['id'], $existing_ids, true)) {
            $post_data['ID'] = $member['id'];
            $saved_id = wp_update_post($post_data, true);
        } else {
            $saved_id = wp_insert_post($post_data, true);
        }

        if (is_wp_error($saved_id)) {
            continue;
        }

        $saved_id = absint($saved_id);
        $saved_ids[] = $saved_id;

        update_post_meta($saved_id, 'first_name', $member['first_name']);
        update_post_meta($saved_id, 'last_name', $member['last_name']);
        update_post_meta($saved_id, 'image', $member['image']);
        update_post_meta($saved_id, 'studiengang', $member['studiengang']);
        update_post_meta($saved_id, 'abschluss', $member['abschluss']);
        update_post_meta($saved_id, 'pronomen', $member['pronomen']);
        update_post_meta($saved_id, 'email_prefix', $member['email_prefix']);
        update_post_meta($saved_id, 'amt', $member['amt']);
        update_post_meta($saved_id, 'erstes_jahr', $member['erstes_jahr']);
        update_post_meta($saved_id, 'semester_anzahl', $member['semester_anzahl']);
        update_post_meta($saved_id, 'abgang_jahr', $member['abgang_jahr']);
        update_post_meta($saved_id, 'team', $member['team']);
    }

    if ($delete_missing) {
        foreach ($existing_ids as $existing_id) {
            if (!in_array($existing_id, $saved_ids, true)) {
                wp_delete_post($existing_id, true);
            }
        }
    }
    return $saved_ids;
}

function fsr_sort_tags(array $tags, array $amt_order) {
    usort($tags, function($a, $b) use ($amt_order) {
        $posA = array_search($a, $amt_order, true);
        $posB = array_search($b, $amt_order, true);
        $posA = ($posA === false) ? PHP_INT_MAX : $posA;
        $posB = ($posB === false) ? PHP_INT_MAX : $posB;
        if ($posA === $posB) {
            return strcmp($a, $b);
        }
        return $posA <=> $posB;
    });
    return $tags;
}

function fsr_parse_member_import_payload($raw_payload) {
    $raw_payload = trim((string) wp_unslash($raw_payload));
    if ($raw_payload === '') {
        return new WP_Error('empty_import', 'Bitte füge JSON oder CSV-Daten ein.');
    }

    $parsed = null;
    $decoded = json_decode($raw_payload, true);
    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
        if (isset($decoded['members']) && is_array($decoded['members'])) {
            $decoded = $decoded['members'];
        }
        if (!empty($decoded) && (array_keys($decoded) !== range(0, count($decoded) - 1))) {
            $decoded = [$decoded];
        }
        $parsed = $decoded;
    }

    if ($parsed === null) {
        $lines = preg_split('/\r\n|\r|\n/', $raw_payload);
        $lines = array_values(array_filter(array_map('trim', $lines), static function ($line) {
            return $line !== '';
        }));

        if (empty($lines)) {
            return new WP_Error('empty_import', 'Die Importdaten konnten nicht gelesen werden.');
        }

        $header_line = array_shift($lines);
        $delimiter = (substr_count($header_line, ';') >= substr_count($header_line, ',')) ? ';' : ',';
        $headers = array_map('trim', str_getcsv($header_line, $delimiter));
        $parsed = [];

        foreach ($lines as $line) {
            $values = str_getcsv($line, $delimiter);
            $values = array_pad($values, count($headers), '');
            $row = array_combine($headers, $values);
            if (!is_array($row)) {
                continue;
            }
            $parsed[] = $row;
        }
    }
    $members = [];
    foreach ($parsed as $row) {
        if (!is_array($row)) {
            continue;
        }
        $members[] = [
            'id' => $row['id'] ?? $row['post_id'] ?? 0,
            'first_name' => $row['first_name'] ?? $row['vorname'] ?? '',
            'last_name' => $row['last_name'] ?? $row['nachname'] ?? '',
            'image' => $row['image'] ?? $row['bild'] ?? $row['bild_url'] ?? '',
            'studiengang' => $row['studiengang'] ?? $row['study_program'] ?? '',
            'abschluss' => $row['abschluss'] ?? '',
            'pronomen' => $row['pronomen'] ?? '',
            'email_prefix' => $row['email_prefix'] ?? $row['mail_prefix'] ?? '',
            'amt' => $row['amt'] ?? $row['aemter'] ?? $row['ämter'] ?? '',
            'erstes_jahr' => $row['erstes_jahr'] ?? $row['start_year'] ?? '',
            'semester_anzahl' => $row['semester_anzahl'] ?? $row['semester'] ?? '',
            'abgang_jahr' => $row['abgang_jahr'] ?? $row['abgang'] ?? $row['departure_year'] ?? '',
            'team' => $row['team'] ?? $row['team_id'] ?? FSR_TEAM1,
        ];
    }

    return $members;
}

function fsr_maybe_migrate_legacy_members() {
    $existing_posts = get_posts([
        'post_type' => 'fsr_member',
        'post_status' => 'any',
        'posts_per_page' => 1,
        'fields' => 'ids',
    ]);

    if (!empty($existing_posts)) {
        return;
    }

    $legacy = get_option('fsr_members_settings', ['members' => []]);
    if (empty($legacy['members']) || !is_array($legacy['members'])) {
        return;
    }

    $members = [];
    foreach ($legacy['members'] as $member) {
        $member = fsr_sanitize_member_record($member);
        if (fsr_member_is_empty($member)) {
            continue;
        }
        $members[] = $member;
    }

    if (empty($members)) {
        return;
    }

    fsr_upsert_member_records($members, false);
    delete_option('fsr_members_settings');
}

function fsr_ajax_save_member_order_handler() {
    check_ajax_referer('fsr-member-admin-nonce', 'nonce');

    if (!current_user_can('manage_options')) {
        wp_send_json_error('Keine Berechtigung.');
    }

    $payload = isset($_POST['order']) ? wp_unslash($_POST['order']) : '';
    parse_str($payload, $form_data);

    if (!isset($form_data['fsr_members_settings']['members'])) {
        wp_send_json_error('Fehler beim Verarbeiten.');
    }

    $clean_data = fsr_sanitize_members_payload($form_data['fsr_members_settings']);
    $saved_ids = fsr_upsert_member_records($clean_data['members'], true);
    if (!empty($_POST['amt_order']) && is_array($_POST['amt_order'])) {
        update_option(
            'fsr_membercards_amt_order',
            array_values(
                array_map('sanitize_text_field', $_POST['amt_order'])
            )
        );
        fsr_etit_log('AJAX - Amt Order: ' . print_r(get_option('fsr_membercards_amt_order'), true));
    }
    fsr_etit_log('AJAX');

    wp_send_json_success([
        'message' => 'Mitglieder gespeichert.',
        'member_ids' => $saved_ids,
    ]);
}

function fsr_ajax_import_members_handler() {
    check_ajax_referer('fsr-member-admin-nonce', 'nonce');

    if (!current_user_can('manage_options')) {
        wp_send_json_error('Keine Berechtigung.');
    }

    $replace_existing = !empty($_POST['replace_existing']);
    $parsed_members = fsr_parse_member_import_payload($_POST['import_data'] ?? '');
    if (is_wp_error($parsed_members)) {
        wp_send_json_error($parsed_members->get_error_message());
    }

    $clean_members = [];
    foreach ($parsed_members as $member) {
        $member = fsr_sanitize_member_record($member);
        if (fsr_member_is_empty($member)) {
            continue;
        }
        $clean_members[] = $member;
    }

    if (empty($clean_members)) {
        wp_send_json_error('Keine gültigen Mitglieder gefunden.');
    }

    $saved_ids = fsr_upsert_member_records($clean_members, $replace_existing);

    wp_send_json_success([
        'message' => sprintf('%d Mitglieder importiert.', count($saved_ids)),
        'member_ids' => $saved_ids,
    ]);
}

function fsr_members_render_admin_interface() {
    $data = fsr_get_members_data('all');
    $members = $data['members'] ?? [];
    $layout_settings = fsr_get_membercards_layout_settings();
    
    include plugin_dir_path(__FILE__) . 'templates/admin-interface.php';
}

function fsr_members_shortcode_renderer($atts) {
    $a = shortcode_atts([
        'team'  => '',
        'amt'   => '',
        'name'  => '',
        'email' => ''
    ], $atts);
    $team = sanitize_key((string) ($a['team'] ?? 'all'));
    fsr_etit_log('SHORTCODE: Team: ' . $team . ' | Amt: ' . $a['amt'] . ' | Name: ' . $a['name'] . ' | Email: ' . $a['email']);
    if (!in_array($team, ['all', 'gewaehlte', 'helfer', 'ehemalige'], true)) {
        $team = 'all';
        fsr_etit_log('SHORTCODE: Invalid team specified. Defaulting to "all".');
    }
    fsr_etit_log('SHORTCODE: Fetching members for team: ' . $team);
    $data = fsr_get_members_data($team);
    $members = $data['members'] ?? [];
    // Filter nach Amt
    if (!empty($a['amt'])) {
        $filter_amt = strtolower(trim($a['amt']));
        $members = array_filter($members, function($member) use ($filter_amt) {
            $aemter = array_map(
                'trim',
                explode(',', strtolower($member['amt'] ?? ''))
            );
            return in_array($filter_amt, $aemter, true);
        });
        fsr_etit_log('AMT FILTER: ' . $filter_amt . ' | Remaining members: ' . count($members));
    }
    // Filter nach Name
    if (!empty($a['name'])) {
        $filter_name = strtolower(trim($a['name']));
        $members = array_filter($members, function($member) use ($filter_name) {
            $name = strtolower(
                ($member['first_name'] ?? '') . ' ' .
                ($member['last_name'] ?? '')
            );
            return str_contains($name, $filter_name);
        });
        fsr_etit_log('NAME FILTER: ' . $filter_name . ' | Remaining members: ' . count($members));
    }
    // Filter nach Email-Präfix
    if (!empty($a['email'])) {
        $filter_email = strtolower(trim($a['email']));
        $members = array_filter($members, function($member) use ($filter_email) {
            return str_contains(
                strtolower($member['email_prefix'] ?? ''),
                $filter_email
            );
        });
        fsr_etit_log('EMAIL FILTER: ' . $filter_email . ' | Remaining members: ' . count($members));
    }
    $layout_settings = fsr_get_membercards_layout_settings();
    if (empty($members)) {
        fsr_etit_log('NO MATCHING MEMBERS FOUND');
        return '<div class="fsr-members-empty">Keine passenden Mitglieder gefunden.</div>';
    }
    ob_start();
    include plugin_dir_path(__FILE__) . 'templates/frontend-grid.php';
    return ob_get_clean();
}

function fsr_membercards_layout_defaults() {
    return [
        'desktop_cols' => 4,
        'tablet_cols' => 2,
        'mobile_cols' => 1,
    ];
}

function fsr_sanitize_membercards_layout_settings($input) {
    $defaults = fsr_membercards_layout_defaults();
    $input = is_array($input) ? $input : [];

    $desktop = isset($input['desktop_cols']) ? absint($input['desktop_cols']) : $defaults['desktop_cols'];
    $tablet = isset($input['tablet_cols']) ? absint($input['tablet_cols']) : $defaults['tablet_cols'];
    $mobile = isset($input['mobile_cols']) ? absint($input['mobile_cols']) : $defaults['mobile_cols'];

    $desktop = max(1, min(6, $desktop));
    $tablet = max(1, min($desktop, $tablet));
    $mobile = max(1, min($tablet, $mobile));

    return [
        'desktop_cols' => $desktop,
        'tablet_cols' => $tablet,
        'mobile_cols' => $mobile,
    ];
}

function fsr_register_membercards_layout_settings() {
    register_setting(
        'fsr_membercards_layout_settings',
        'fsr_membercards_layout',
        [
            'type' => 'array',
            'sanitize_callback' => 'fsr_sanitize_membercards_layout_settings',
            'default' => fsr_membercards_layout_defaults(),
        ]
    );
}

function fsr_get_membercards_layout_settings() {
    $settings = get_option('fsr_membercards_layout', []);
    return wp_parse_args(is_array($settings) ? $settings : [], fsr_membercards_layout_defaults());
}

function fsr_register_mail_suffix_setting() {
    register_setting(
        'fsr_mail_suffix_url',
        'fsr_mail_suffix_url',
        [
            'type' => 'string',
            'sanitize_callback' => 'fsr_sanitize_image_value',
            'default' => '',
        ]
    );
}
add_action('admin_init', 'fsr_register_mail_suffix_setting');

/**
 * Returns an attachment ID from an explicit attachment value or a legacy
 * numeric value. A zero return value means the value is not a Media Library ID.
 */
function fsr_image_attachment_id($value) {
    if (!is_scalar($value)) {
        return 0;
    }

    $value = trim((string) $value);
    if (!preg_match('/^(?:attachment:)?([1-9][0-9]*)$/i', $value, $matches)) {
        return 0;
    }

    return absint($matches[1]);
}

/**
 * Sanitizes values stored for image fields.
 *
 * New Media Library values use the unambiguous "attachment:123" format.
 * Existing numeric attachment IDs are normalized to that format, while
 * existing HTTP(S) URLs remain compatible.
 */
function fsr_sanitize_image_value($value) {
    if (!is_scalar($value)) {
        return '';
    }

    $value = trim((string) wp_unslash($value));
    if ($value === '') {
        return '';
    }

    $attachment_id = fsr_image_attachment_id($value);
    if ($attachment_id > 0) {
        if (get_post_type($attachment_id) !== 'attachment' || !wp_attachment_is_image($attachment_id)) {
            return '';
        }

        return 'attachment:' . $attachment_id;
    }

    // Only allow ordinary web URLs. Schemes such as javascript: and data: are rejected.
    return esc_url_raw($value, ['http', 'https']);
}

/**
 * Resolves either an attachment reference or an external image URL to a URL.
 * The function is the single lookup point used by all frontend templates.
 */
function fsr_image_to_url($value, $size = 'full') {
    $value = fsr_sanitize_image_value($value);
    if ($value === '') {
        return '';
    }

    $attachment_id = fsr_image_attachment_id($value);
    if ($attachment_id > 0) {
        $url = wp_get_attachment_image_url($attachment_id, $size);
        if (!$url && $size !== 'full') {
            $url = wp_get_attachment_image_url($attachment_id, 'full');
        }

        return $url ? esc_url_raw($url, ['http', 'https']) : '';
    }

    return $value;
}

/**
 * Returns the stored value for the mail suffix field, not its resolved URL.
 * This is important so the admin form can preserve attachment references.
 */
function fsr_get_mail_suffix_setting_raw() {
    return fsr_sanitize_image_value(get_option('fsr_mail_suffix_url', ''));
}

/**
 * Returns the resolved mail suffix image URL for frontend output.
 */
function fsr_get_mail_suffix_setting($size = 'medium') {
    return fsr_image_to_url(get_option('fsr_mail_suffix_url', ''), $size);
}

function fsr_set_mail_suffix_setting($value) {
    update_option('fsr_mail_suffix_url', fsr_sanitize_image_value($value));
}

/**
 * Outputs a reusable URL / Media Library field.
 *
 * The named hidden input is the only submitted value. The URL input and media
 * controls are UI controls, allowing the existing member AJAX save flow and
 * the options.php suffix form to keep their current storage mechanics.
 */
function fsr_render_image_picker_field($name, $value, $wrapper_class = '') {
    $stored_value = fsr_sanitize_image_value($value);
    $attachment_id = fsr_image_attachment_id($stored_value);
    $is_media = $attachment_id > 0;
    $url_value = $is_media ? '' : $stored_value;

    $media_label = '';
    $preview_url = '';
    if ($is_media) {
        $media_label = get_the_title($attachment_id);
        if ($media_label === '') {
            $attachment_path = get_attached_file($attachment_id);
            $media_label = $attachment_path ? wp_basename($attachment_path) : 'Mediathekbild ausgewählt';
        }
        $preview_url = fsr_image_to_url($stored_value, 'thumbnail');
    }
    ?>
    <div class="fsr-image-picker <?php echo esc_attr($wrapper_class); ?><?php echo $is_media ? ' is-media' : ''; ?>">
        <label class="fsr-image-source-label">
            Bildquelle:<br>
            <select class="fsr-image-source" aria-label="Bildquelle">
                <option value="url" <?php selected($is_media, false); ?>>Externe URL</option>
                <option value="media" <?php selected($is_media, true); ?>>WP-Mediathek</option>
            </select>
        </label>

        <input
            type="hidden"
            class="fsr-image-value"
            name="<?php echo esc_attr($name); ?>"
            value="<?php echo esc_attr($stored_value); ?>"
        >

        <div class="fsr-image-url-controls" <?php echo $is_media ? 'hidden' : ''; ?>>
            <label>
                Bild-URL:<br>
                <input
                    type="text"
                    class="fsr-image-url-input"
                    value="<?php echo esc_attr($url_value); ?>"
                    placeholder="https://..."
                    autocomplete="url"
                >
            </label>
        </div>

        <div class="fsr-image-media-controls" <?php echo !$is_media ? 'hidden' : ''; ?>>
            <div class="fsr-image-media-actions">
                <button type="button" class="button fsr-image-select-media">Bild auswählen</button>
                <button type="button" class="button-link-delete fsr-image-clear-media">Auswahl entfernen</button>
            </div>
            <span class="fsr-image-media-status" role="status"><?php echo $is_media ? esc_html($media_label) : 'Kein Bild ausgewählt'; ?></span>
            <img
                class="fsr-image-preview"
                src="<?php echo esc_url($preview_url); ?>"
                alt=""
                <?php echo $preview_url ? '' : 'hidden'; ?>
            >
        </div>
    </div>
    <?php
}


function fsr_membercards_search($search_term) {
    $search_term = trim(wp_strip_all_tags($search_term));
    if ($search_term === '') {
        return '';
    }
    $query = new WP_Query([
        'post_type'      => 'fsr_member',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'orderby'        => 'menu_order',
        'order'          => 'ASC',
    ]);
    if (!$query->have_posts()) {
        return '';
    }
    $virtual_posts = [];
    $url_overview = fsr_etit_get_shortcode_usage('fsr_members');
    foreach ($query->posts as $post) {
        $member = fsr_member_post_to_record($post);
        $searchable = implode(' ', [
            $member['first_name'] ?? '',
            $member['last_name'] ?? '',
            $member['team'] ?? '',
            $member['email_prefix'] ?? '',
            $member['amt'] ?? '',
            $member['studiengang'] ?? '',
            $member['abschluss'] ?? '',
        ]);
        if (stripos($searchable, $search_term) === false) {
            continue;
        }
        $content = $member['first_name'] . ' ' . $member['last_name'] . ' ' . $member['amt'];
        $virtual_posts[] = fsr_etit_create_virtual_post(
            $title = fsr_member_post_title($member),
            $excerpt = $content,
            $content = $content,
            $url = $url_overview['fsr_members'][0]['view'] ?? '',
            $date = '',
            $type = 'page'
        );
    }
    wp_reset_postdata();
    return $virtual_posts;
}


add_shortcode('fsr_member_info', 'fsr_member_info_shortcode_renderer');
function fsr_member_info_shortcode_renderer($atts) {
    $a = shortcode_atts([
        'team'   => 'all',
        'amt'    => '',
        'name'   => '',
        'fields' => 'email',
        'sep'    => '<br>',
    ], $atts);
    $members = fsr_get_members_data($a['team'])['members'] ?? [];
    // Nach Amt filtern
    if (!empty($a['amt'])) {
        $amt = strtolower(trim($a['amt']));
        $members = array_filter($members, function($m) use ($amt) {
            $aemter = array_map('trim', explode(',', strtolower($m['amt'] ?? '')));
            return in_array($amt, $aemter, true);
        });
    }
    // Nach Namen filtern
    if (!empty($a['name'])) {
        $name = strtolower(trim($a['name']));
        $members = array_filter($members, function($m) use ($name) {
            return str_contains(
                strtolower(($m['first_name'] ?? '') . ' ' . ($m['last_name'] ?? '')),
                $name
            );
        });
    }
    if (empty($members)) {
        return '';
    }
    $field_map = [
        'vorname'     => 'first_name',
        'nachname'    => 'last_name',
        'studiengang' => 'studiengang',
        'abschluss'   => 'abschluss',
        'pronomen'    => 'pronomen',
        'amt'         => 'amt',
        'semester'    => 'semester_anzahl',
        'start'       => 'erstes_jahr',
        'abgang'      => 'abgang_jahr',
    ];
    $fields = array_map('trim', explode(',', strtolower($a['fields'])));
    $output = [];
    foreach ($members as $m) {
        $line = [];
        foreach ($fields as $field) {
            if ($field === 'email') {
                if (!empty($m['email_prefix'])) {
                    $suffix_image = fsr_get_mail_suffix_setting();
                    $email_output = esc_html($m['email_prefix']);
                    if (!empty($suffix_image)) {
                        $email_output .= ' <img src="' . esc_url($suffix_image) . '" alt="@" class="fsr-email-suffix">';
                    }
                    $line[] = $email_output;
                }
                continue;
            }
            if (!isset($field_map[$field])) {
                continue;
            }
            $value = $m[$field_map[$field]] ?? '';
            if ($value !== '') {
                $line[] = esc_html($value);
            }
        }
        $output[] = implode(' ', $line);
    }
    return implode($a['sep'], $output);
}