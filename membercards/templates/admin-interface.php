<?php
if (!defined('ABSPATH')) exit;
$members = $members ?? [];

$all_ameter = [];
foreach ($members as $m) {
    if (!empty($m['amt'])) {
        $parts = array_map('trim', explode(',', $m['amt']));
        $all_ameter = array_merge($all_ameter, $parts);
    }
}
$unique_amter = array_unique(array_filter($all_ameter));
$amt_order = get_option('fsr_membercards_amt_order', FSR_DEFAULT_AMT_ORDER);
$unique_amter = fsr_sort_tags($unique_amter, $amt_order);

$team_labels = [
    'gewaehlte' => 'Gewählte',
    'helfer' => 'Helfer',
    'ehemalige' => 'Ehemalige'
];

$layout_settings = isset($layout_settings) && is_array($layout_settings) ? $layout_settings : [];
$desktop_cols = max(1, min(6, absint($layout_settings['desktop_cols'] ?? 4)));
$tablet_cols = max(1, min($desktop_cols, absint($layout_settings['tablet_cols'] ?? 2)));
$mobile_cols = max(1, min($tablet_cols, absint($layout_settings['mobile_cols'] ?? 1)));

$mail_suffix = fsr_get_mail_suffix_setting_raw();

$shortcode_usage = isset($shortcode_usage) && is_array($shortcode_usage) ? $shortcode_usage : [];
$all_amt_tags_json = wp_json_encode(array_values($unique_amter));
?>
<datalist id="fsr-amter-list">
    <?php foreach ($unique_amter as $amt) : ?>
        <option value="<?php echo esc_attr($amt); ?>">
    <?php endforeach; ?>
</datalist>

<div class="fsr-settings-card-wrapper">
    <h3 class="fsr-card-title">
        <span class="dashicons dashicons-groups"></span>
        Mitglieder-Konfiguration
    </h3>

    <div class="fsr-shortcode-info">
        <form method="post" action="options.php" class="fsr-layout-settings-form">
            <?php settings_fields('fsr_membercards_layout_settings'); ?>
            <h4>Responsive Spalten (global für alle [fsr_members]-Shortcodes)</h4>
            <div class="fsr-layout-grid">
                <label>Desktop<br><input type="number" min="1" max="6" name="fsr_membercards_layout[desktop_cols]" value="<?php echo esc_attr($desktop_cols); ?>"></label>
                <label>Tablet<br><input type="number" min="1" max="6" name="fsr_membercards_layout[tablet_cols]" value="<?php echo esc_attr($tablet_cols); ?>"></label>
                <label>Mobil<br><input type="number" min="1" max="6" name="fsr_membercards_layout[mobile_cols]" value="<?php echo esc_attr($mobile_cols); ?>"></label>
            </div>
            <?php submit_button('Layout speichern', 'secondary', 'submit', false); ?>
        </form>
    </div>

    <div class="fsr-mail-atsuffix">
        <h4>Bild für das Mail @-Suffix</h4>
        <form method="post" action="options.php" class="fsr-mail-suffix-form">
            <?php settings_fields('fsr_mail_suffix_url'); ?>
            <?php fsr_render_image_picker_field('fsr_mail_suffix_url', $mail_suffix, 'fsr-image-picker-suffix'); ?>
            <?php submit_button('Suffix speichern', 'secondary', 'submit', false); ?>
        </form>
    </div>

    <div class="fsr-admin-top-bar">
        <button type="button" class="button button-primary" id="add-member-btn">
            <span class="dashicons dashicons-plus" style="font-size:16px; vertical-align:middle; margin-top:-2px;"></span> Mitglied hinzufügen
        </button>
        <button type="button" class="button button-secondary" id="save-changes-btn">
            <span class="dashicons dashicons-update" style="font-size:16px; vertical-align:middle; margin-top:-2px;"></span> Änderungen speichern
        </button>
        <div id="fsr-save-indicator">✓ Änderungen gespeichert</div>
    </div>

    <div class="fsr-filter-wrapper">
        <div class="fsr-filter-group">
            <span class="fsr-filter-label">Filter:</span>
            <button type="button" class="button fsr-filter-btn active" data-filter="gewaehlte">Gewählte</button>
            <button type="button" class="button fsr-filter-btn" data-filter="helfer">Helfer</button>
            <button type="button" class="button fsr-filter-btn" data-filter="ehemalige">Ehemalige</button>
        </div>
        <div class="fsr-action-group">
            <button type="button" class="button" id="fsr-expand-all">Alle auf</button>
            <button type="button" class="button" id="fsr-collapse-all">Alle zu</button>
        </div>
    </div>

    <div id="fsr-sortable-members">
        <?php foreach ($members as $index => $member) :
            $team = $member['team'] ?? 'gewaehlte';
            $team_classes = ['fsr-team-' . $team];
            $full_display_name = trim(($member['first_name'] ?? '') . ' ' . ($member['last_name'] ?? ''));
            $team_label = $team_labels[$team] ?? ucfirst($team);
        ?>
            <div class="fsr-member-row <?php echo esc_attr(implode(' ', $team_classes)); ?>" data-member-id="<?php echo esc_attr($member['id'] ?? 0); ?>">
                <div class="fsr-row-header">
                    <div class="fsr-toggle-trigger">
                        <span class="fsr-arrow">▶</span>
                        <span class="fsr-drag-handle">☰</span>
                        <span class="member-display-name"><?php echo esc_html($full_display_name ?: 'Unbenannt'); ?></span>
                        <span class="badge-team-name"><?php echo esc_html($team_label); ?></span>
                    </div>
                </div>

                <div class="fsr-row-body" style="display:none;">
                    <div class="fsr-grid-inputs">
                        <input type="hidden" class="fsr-member-id" name="fsr_members_settings[members][<?php echo $index; ?>][id]" value="<?php echo esc_attr($member['id'] ?? 0); ?>" />
                        <label class="col-4">Vorname:<br><input type="text" class="fsr-input-firstname" name="fsr_members_settings[members][<?php echo $index; ?>][first_name]" value="<?php echo esc_attr($member['first_name'] ?? ''); ?>" required /></label>
                        <label class="col-4">Nachname:<br><input type="text" class="fsr-input-lastname" name="fsr_members_settings[members][<?php echo $index; ?>][last_name]" value="<?php echo esc_attr($member['last_name'] ?? ''); ?>" required /></label>
                        <?php fsr_render_image_picker_field('fsr_members_settings[members][' . $index . '][image]', $member['image'] ?? '', 'col-4'); ?>

                        <label class="col-4">Studiengang:<br><input type="text" name="fsr_members_settings[members][<?php echo $index; ?>][studiengang]" value="<?php echo esc_attr($member['studiengang'] ?? ''); ?>" /></label>
                        <label class="col-2">Abschluss:<br>
                            <select name="fsr_members_settings[members][<?php echo $index; ?>][abschluss]">
                                <option value="" <?php selected($member['abschluss'] ?? '', ''); ?>>-</option>
                                <option value="B.Sc." <?php selected($member['abschluss'] ?? '', 'B.Sc.'); ?>>B.Sc.</option>
                                <option value="M.Sc." <?php selected($member['abschluss'] ?? '', 'M.Sc.'); ?>>M.Sc.</option>
                                <option value="Abgeschlossen" <?php selected($member['abschluss'] ?? '', 'Abgeschlossen'); ?>>Abgeschlossen</option>
                            </select>
                        </label>
                        <label class="col-2">Pronomen:<br><input type="text" name="fsr_members_settings[members][<?php echo $index; ?>][pronomen]" value="<?php echo esc_attr($member['pronomen'] ?? ''); ?>" placeholder="er/ihm" /></label>
                        <label class="col-4">Mail-Präfix:<br><input type="text" class="fsr-input-email" name="fsr_members_settings[members][<?php echo $index; ?>][email_prefix]" value="<?php echo esc_attr($member['email_prefix'] ?? ''); ?>" /></label>

                        <label class="col-4">Ämter (kommagetrennt):<br>
                            <input type="text" list="fsr-amter-list" class="fsr-input-amt" name="fsr_members_settings[members][<?php echo $index; ?>][amt]" value="<?php echo esc_attr($member['amt'] ?? ''); ?>" />
                            <div class="fsr-amt-quicktags">
                                <?php foreach ($unique_amter as $amt_tag) : ?>
                                    <button type="button" class="button button-small fsr-amt-tag-btn" data-tag="<?php echo esc_attr($amt_tag); ?>"><?php echo esc_html($amt_tag); ?></button>
                                <?php endforeach; ?>
                            </div>
                        </label>
                        <label class="col-2">Erstes Jahr:<br><input type="text" name="fsr_members_settings[members][<?php echo $index; ?>][erstes_jahr]" value="<?php echo esc_attr($member['erstes_jahr'] ?? ''); ?>" /></label>
                        <label class="col-2">Semester:<br><input type="number" name="fsr_members_settings[members][<?php echo $index; ?>][semester_anzahl]" value="<?php echo esc_attr($member['semester_anzahl'] ?? ''); ?>" /></label>
                        <label class="col-4">Team:<br>
                            <select class="fsr-team-selector" name="fsr_members_settings[members][<?php echo $index; ?>][team]">
                                <option value="gewaehlte" <?php selected($member['team'] ?? '', 'gewaehlte'); ?>>Gewählte</option>
                                <option value="helfer" <?php selected($member['team'] ?? '', 'helfer'); ?>>Helfer</option>
                                <option value="ehemalige" <?php selected($member['team'] ?? '', 'ehemalige'); ?>>Ehemalige</option>
                            </select>
                        </label>
                        <label class="col-2">Abgegangen im Jahr:<br><input type="text" name="fsr_members_settings[members][<?php echo $index; ?>][abgang_jahr]" value="<?php echo esc_attr($member['abgang_jahr'] ?? ''); ?>" placeholder="z. B. 2025" /></label>
                    </div>
                    <div class="fsr-row-footer-actions">
                        <button type="button" class="button button-link-delete remove-member">Dauerhaft löschen</button>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    <div class="fsr-import-panel">
        <div class="fsr-import-copy">
            <h4>Bulk Import für das Setup</h4>
            <p>Füge hier JSON oder CSV ein, um bestehende Daten schnell anzulegen. Der Import ersetzt auf Wunsch die vorhandenen Mitglieder und legt jeden Eintrag als eigenen Datensatz an.</p>
        </div>
        <textarea id="fsr-member-import-data" rows="10" placeholder='JSON-Beispiel: [{"first_name":"Max","last_name":"Mustermann","team":"gewaehlte"}]\nCSV-Beispiel: first_name,last_name,team'></textarea>
        <div class="fsr-import-tools">
            <label class="fsr-import-file">
                <span>Optional Datei laden</span>
                <input type="file" id="fsr-member-import-file" accept=".json,.csv,.txt,application/json,text/csv,text/plain">
            </label>
            <label class="fsr-import-replace">
                <input type="checkbox" id="fsr-member-import-replace" checked>
                Vorhandene Mitglieder vor dem Import löschen
            </label>
            <button type="button" class="button button-secondary" id="fsr-member-import-btn">Import starten</button>
        </div>
        <div class="fsr-import-hint">
            JSON-Objekte können die Felder <code>first_name</code>, <code>last_name</code>, <code>image</code>, <code>studiengang</code>, <code>abschluss</code>, <code>pronomen</code>, <code>email_prefix</code>, <code>amt</code>, <code>erstes_jahr</code>, <code>semester_anzahl</code>, <code>team</code> und <code>abgang_jahr</code> enthalten.
        </div>
        <div class="fsr-known-tags">
            <strong>Aktuelle Ämter-Tags:</strong>
            <div class="fsr-known-tags-list" id="fsr-sortable-amter">
                <?php foreach ($unique_amter as $amt_tag) : ?>
                    <div class="fsr-known-tag" data-tag="<?php echo esc_attr($amt_tag); ?>">
                        <span class="dashicons dashicons-menu-alt3"></span>
                        <?php echo '   ' . esc_html($amt_tag); ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <div id="fsr-import-status" aria-live="polite"></div>
    </div>
</div>

<input type="hidden" id="fsr_member_admin_nonce" value="<?php echo esc_attr(wp_create_nonce('fsr-member-admin-nonce')); ?>">

<script>
jQuery(document).ready(function($) {
    const nonce = $('#fsr_member_admin_nonce').val();
    const allAmtTags = <?php echo $all_amt_tags_json ? $all_amt_tags_json : '[]'; ?>;
    let activeFilter = 'all';

    // Keep both source values while switching, so toggling the mode does not
    // accidentally discard a URL or a previously selected Media Library image.
    $('.fsr-image-picker').each(function() {
        const field = $(this);
        const mode = field.find('.fsr-image-source').val();
        const value = String(field.find('.fsr-image-value').val() || '');
        field.data('image-url', mode === 'url' ? value : '');
        field.data('image-media', mode === 'media' ? value : '');
    });

    function setImagePickerMode(field, mode) {
        const valueField = field.find('.fsr-image-value');
        const currentMode = field.find('.fsr-image-source').val();
        const currentValue = String(valueField.val() || '');

        if (currentMode === 'media') {
            field.data('image-media', currentValue);
        } else {
            field.data('image-url', currentValue);
        }

        if (mode === 'media') {
            const mediaValue = String(field.data('image-media') || '');
            valueField.val(mediaValue);
            field.find('.fsr-image-url-controls').prop('hidden', true);
            field.find('.fsr-image-media-controls').prop('hidden', false);
            if (!mediaValue) {
                field.find('.fsr-image-media-status').text('Kein Bild ausgewählt');
                field.find('.fsr-image-preview').prop('hidden', true).attr('src', '');
            }
            field.addClass('is-media');
        } else {
            const urlValue = String(field.data('image-url') || '');
            valueField.val(urlValue);
            field.find('.fsr-image-url-input').val(urlValue);
            field.find('.fsr-image-url-controls').prop('hidden', false);
            field.find('.fsr-image-media-controls').prop('hidden', true);
            field.removeClass('is-media');
        }

        field.find('.fsr-image-source').val(mode);
    }

    $(document).on('change', '.fsr-image-source', function() {
        setImagePickerMode($(this).closest('.fsr-image-picker'), $(this).val());
    });

    $(document).on('input change', '.fsr-image-url-input', function() {
        const field = $(this).closest('.fsr-image-picker');
        field.data('image-url', $(this).val());
        field.find('.fsr-image-value').val($(this).val());
    });

    $(document).on('click', '.fsr-image-select-media', function(event) {
        event.preventDefault();

        const field = $(this).closest('.fsr-image-picker');
        if (!window.wp || !wp.media) {
            field.find('.fsr-image-media-status').text('Die WordPress-Mediathek konnte nicht geladen werden.');
            return;
        }

        const frame = wp.media({
            title: 'Bild aus der Mediathek auswählen',
            button: { text: 'Bild übernehmen' },
            library: { type: 'image' },
            multiple: false
        });

        frame.on('select', function() {
            const attachment = frame.state().get('selection').first().toJSON();
            const imageValue = 'attachment:' + parseInt(attachment.id, 10);
            const previewUrl = attachment.sizes && attachment.sizes.thumbnail
                ? attachment.sizes.thumbnail.url
                : attachment.url;

            field.data('image-media', imageValue);
            field.find('.fsr-image-value').val(imageValue);
            field.find('.fsr-image-media-status').text(attachment.filename || attachment.title || ('Bild #' + attachment.id));
            field.find('.fsr-image-preview').attr('src', previewUrl).prop('hidden', !previewUrl);
        });

        frame.open();
    });

    $(document).on('click', '.fsr-image-clear-media', function(event) {
        event.preventDefault();

        const field = $(this).closest('.fsr-image-picker');
        field.data('image-media', '');
        field.find('.fsr-image-value').val('');
        field.find('.fsr-image-media-status').text('Kein Bild ausgewählt');
        field.find('.fsr-image-preview').attr('src', '').prop('hidden', true);
    });

    function slugify(text) {
        return text.toString().toLowerCase()
            .replace(/ä/g, 'ae').replace(/ö/g, 'oe').replace(/ü/g, 'ue').replace(/ß/g, 'ss')
            .replace(/[^a-z0-9_.-]/g, '');
    }

    function escapeHtml(value) {
        return String(value || '').replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function teamLabel(value, isEhemalige) {
        const labels = { gewaehlte: 'Gewählte', helfer: 'Helfer', ehemalige: 'Ehemalige' };
        let label = labels[value] || value.charAt(0).toUpperCase() + value.slice(1);
        if (isEhemalige && value !== 'ehemalige') {
            label += ' + Ehemalige';
        }
        return label;
    }

    function parseAmtTags(value) {
        return String(value || '')
            .split(',')
            .map(function(item) { return item.trim(); })
            .filter(function(item) { return item !== ''; });
    }

    function setAmtTags(input, tags) {
        const normalized = [];
        tags.forEach(function(tag) {
            const clean = String(tag || '').trim();
            if (clean !== '' && normalized.indexOf(clean) === -1) {
                normalized.push(clean);
            }
        });
        input.val(normalized.join(', '));
    }

    function renderDynamicQuickTags(scope) {
        scope.find('.fsr-amt-quicktags-dynamic').each(function() {
            const container = $(this);
            if (container.data('ready')) {
                return;
            }
            allAmtTags.forEach(function(tag) {
                const button = $('<button/>', {
                    type: 'button',
                    class: 'button button-small fsr-amt-tag-btn',
                    'data-tag': tag,
                    text: tag
                });
                container.append(button);
            });
            container.data('ready', true);
        });
    }

    function applyRowTeamState(row) {
        const val = row.find('.fsr-team-selector').val();
        const isEhemalige = row.find('.fsr-is-ehemalige').is(':checked');

        row.removeClass('fsr-team-gewaehlte fsr-team-helfer fsr-team-ehemalige');
        row.addClass('fsr-team-' + val);
        if (isEhemalige) {
            row.addClass('fsr-team-ehemalige');
        }

        row.find('.badge-team-name').text(teamLabel(val, isEhemalige));
    }

    function filterRows(filter) {
        $('#fsr-sortable-members .fsr-member-row').each(function() {
            const row = $(this);
            const match = filter === 'all' || row.hasClass('fsr-team-' + filter);
            row.toggleClass('fsr-is-filter-hidden', !match);
        });
    }

    function applyCurrentFilter() {
        filterRows(activeFilter);
    }

    function triggerAutoSave() {
        reindexMemberRows();
        $('#fsr-save-indicator').text('Speichert...').removeClass('is-success is-error').fadeIn();
        const formData = $('#fsr-sortable-members :input').serialize();
        const amtOrder = $('#fsr-sortable-amter').data('order') || [];
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: { action: 'fsr_save_member_order', order: formData, amt_order: amtOrder, nonce: nonce },
            success: function(response) {
                if(response.success) {
                    if (response.data && response.data.member_ids) {
                        $('#fsr-sortable-members .fsr-member-row').each(function(index) {
                            const memberId = response.data.member_ids[index] || '';
                            $(this).find('.fsr-member-id').val(memberId);
                            $(this).attr('data-member-id', memberId);
                        });
                    }
                    $('#fsr-save-indicator').text('✓ Gespeichert').removeClass('is-error').addClass('is-success').delay(1500).fadeOut();
                } else {
                    $('#fsr-save-indicator').text('❌ Fehler').removeClass('is-success').addClass('is-error').fadeIn();
                }
            }
        });
    }

    function createImagePickerField(fieldName) {
        return `
        <div class="fsr-image-picker col-4">
            <label class="fsr-image-source-label">
                Bildquelle:<br>
                <select class="fsr-image-source" aria-label="Bildquelle">
                    <option value="url" selected>Externe URL</option>
                    <option value="media">WP-Mediathek</option>
                </select>
            </label>
            <input type="hidden" class="fsr-image-value" name="${escapeHtml(fieldName)}" value="">
            <div class="fsr-image-url-controls">
                <label>Bild-URL:<br>
                    <input type="text" class="fsr-image-url-input" value="" placeholder="https://..." autocomplete="url">
                </label>
            </div>
            <div class="fsr-image-media-controls" hidden>
                <div class="fsr-image-media-actions">
                    <button type="button" class="button fsr-image-select-media">Bild auswählen</button>
                    <button type="button" class="button-link-delete fsr-image-clear-media">Auswahl entfernen</button>
                </div>
                <span class="fsr-image-media-status" role="status">Kein Bild ausgewählt</span>
                <img class="fsr-image-preview" src="" alt="" hidden>
            </div>
        </div>`;
    }

    function createMemberRow(index) {
        const imageField = createImagePickerField('fsr_members_settings[members][' + index + '][image]');
        return `
        <div class="fsr-member-row fsr-team-gewaehlte is-expanded" data-member-id="0">
            <div class="fsr-row-header">
                <div class="fsr-toggle-trigger">
                    <span class="fsr-arrow">▶</span>
                    <span class="fsr-drag-handle">☰</span>
                    <span class="member-display-name">Neues Mitglied</span>
                    <span class="badge-team-name">Gewählte</span>
                </div>
            </div>
            <div class="fsr-row-body" style="display:block;">
                <div class="fsr-grid-inputs">
                    <input type="hidden" class="fsr-member-id" name="fsr_members_settings[members][${index}][id]" value="" />
                    <label class="col-4">Vorname:<br><input type="text" class="fsr-input-firstname" name="fsr_members_settings[members][${index}][first_name]" required /></label>
                    <label class="col-4">Nachname:<br><input type="text" class="fsr-input-lastname" name="fsr_members_settings[members][${index}][last_name]" required /></label>
                    ${imageField}
                    <label class="col-4">Studiengang:<br><input type="text" name="fsr_members_settings[members][${index}][studiengang]" /></label>
                    <label class="col-2">Abschluss:<br><select name="fsr_members_settings[members][${index}][abschluss]"><option value="">-</option><option value="B.Sc.">B.Sc.</option><option value="M.Sc.">M.Sc.</option><option value="Abgeschlossen">Abgeschlossen</option></select></label>
                    <label class="col-2">Pronomen:<br><input type="text" name="fsr_members_settings[members][${index}][pronomen]" placeholder="er/ihm" /></label>
                    <label class="col-4">Mail-Präfix:<br><input type="text" class="fsr-input-email" name="fsr_members_settings[members][${index}][email_prefix]" /></label>
                    <label class="col-4">Ämter:<br>
                        <input type="text" list="fsr-amter-list" class="fsr-input-amt" name="fsr_members_settings[members][${index}][amt]" />
                        <div class="fsr-amt-quicktags fsr-amt-quicktags-dynamic"></div>
                    </label>
                    <label class="col-2">Erstes Jahr:<br><input type="text" name="fsr_members_settings[members][${index}][erstes_jahr]" /></label>
                    <label class="col-2">Semester:<br><input type="number" name="fsr_members_settings[members][${index}][semester_anzahl]" /></label>
                    <label class="col-4">Team:<br>
                        <select class="fsr-team-selector" name="fsr_members_settings[members][${index}][team]">
                            <option value="gewaehlte">Gewählte</option>
                            <option value="helfer">Helfer</option>
                            <option value="ehemalige">Ehemalige</option>
                        </select>
                    </label>
                    <label class="col-2">Abgegangen im Jahr:<br><input type="text" name="fsr_members_settings[members][${index}][abgang_jahr]" placeholder="z. B. 2025" /></label>
                </div>
                <div class="fsr-row-footer-actions">
                    <button type="button" class="button button-link-delete remove-member">Dauerhaft löschen</button>
                </div>
            </div>
        </div>`;
    }

    function handleImport(rawData) {
        $('#fsr-import-status').text('Import läuft...').removeClass('is-error is-success').addClass('is-loading');
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'fsr_import_members',
                nonce: nonce,
                import_data: rawData,
                replace_existing: $('#fsr-member-import-replace').is(':checked') ? 1 : 0
            },
            success: function(response) {
                if (response.success) {
                    $('#fsr-import-status').text(response.data.message || 'Import erfolgreich. Seite wird neu geladen.').removeClass('is-loading is-error').addClass('is-success');
                    window.setTimeout(function() { window.location.reload(); }, 800);
                } else {
                    $('#fsr-import-status').text(response.data || 'Import fehlgeschlagen.').removeClass('is-loading is-success').addClass('is-error');
                }
            },
            error: function() {
                $('#fsr-import-status').text('Import fehlgeschlagen.').removeClass('is-loading is-success').addClass('is-error');
            }
        });
    }

    $('#save-changes-btn').on('click', function() { triggerAutoSave(); });

    $('#fsr-sortable-members').sortable({
        handle: '.fsr-row-header', placeholder: 'ui-state-highlight', forcePlaceholderSize: true,
        start: function(e, ui){ ui.placeholder.css({'height': ui.item.find('.fsr-row-header').outerHeight()}); },
        update: function() { triggerAutoSave(); }
    });

    $('#fsr-sortable-amter').sortable({
        placeholder: 'ui-state-highlight',
        tolerance: 'pointer',
        update: function () {
            const amtOrder = [];
            $('#fsr-sortable-amter .fsr-known-tag').each(function () {
                amtOrder.push($(this).data('tag'));
            });
            $('#fsr-sortable-amter').data('order', amtOrder);
            triggerAutoSave();
        }
    });

    $(document).on('click', '.fsr-toggle-trigger', function() {
        const row = $(this).closest('.fsr-member-row');
        const body = row.find('.fsr-row-body');

        body.slideToggle(200, function() {
            if(body.is(':visible')) {
                row.addClass('is-expanded');
            } else {
                row.removeClass('is-expanded');
            }
        });
    });

    $('#fsr-expand-all').on('click', function() { $('.fsr-row-body').slideDown(200); $('.fsr-member-row').addClass('is-expanded'); });
    $('#fsr-collapse-all').on('click', function() { $('.fsr-row-body').slideUp(200); $('.fsr-member-row').removeClass('is-expanded'); });

    $(document).on('change', '#fsr-sortable-members input, #fsr-sortable-members select', function() { triggerAutoSave(); });

    $(document).on('input', '.fsr-input-firstname, .fsr-input-lastname', function() {
        const row = $(this).closest('.fsr-member-row');
        const fname = row.find('.fsr-input-firstname').val() || '';
        const lname = row.find('.fsr-input-lastname').val() || '';
        row.find('.member-display-name').text((fname + ' ' + lname).trim() || 'Unbenannt');

        const mailField = row.find('.fsr-input-email');
        if($(this).hasClass('fsr-input-firstname') && !mailField.val()) {
            mailField.attr('placeholder', slugify(fname));
        }
    });

    $(document).on('change', '.fsr-team-selector, .fsr-is-ehemalige', function() {
        const row = $(this).closest('.fsr-member-row');
        applyRowTeamState(row);
        applyCurrentFilter();
    });

    $('.fsr-filter-btn').on('click', function() {
        $('.fsr-filter-btn').removeClass('active');
        $(this).addClass('active');
        activeFilter = $(this).data('filter');
        applyCurrentFilter();
    });

    $(document).on('click', '.fsr-amt-tag-btn', function() {
        const button = $(this);
        const row = button.closest('.fsr-member-row');
        const input = row.find('.fsr-input-amt').first();
        const tag = String(button.data('tag') || '').trim();
        if (!tag || !input.length) {
            return;
        }

        const tags = parseAmtTags(input.val());
        if (tags.indexOf(tag) !== -1) {
            setAmtTags(input, tags.filter(function(item) { return item !== tag; }));
            button.removeClass('is-selected');
        } else {
            tags.push(tag);
            setAmtTags(input, tags);
            button.addClass('is-selected');
        }

        triggerAutoSave();
    });

    $(document).on('input', '.fsr-input-amt', function() {
        const input = $(this);
        const tags = parseAmtTags(input.val());
        input.closest('.fsr-member-row').find('.fsr-amt-tag-btn').each(function() {
            const btn = $(this);
            const tag = String(btn.data('tag') || '').trim();
            btn.toggleClass('is-selected', tags.indexOf(tag) !== -1);
        });
    });

    $(document).on('click', '.remove-member', function() {
        if(confirm('Mitglied wirklich löschen?')) {
            $(this).closest('.fsr-member-row').remove();
            triggerAutoSave();
        }
    });

    $('#add-member-btn').on('click', function() {
        const index = $('#fsr-sortable-members').children().length;
        const row = $(createMemberRow(index));
        $('#fsr-sortable-members').prepend(row);
        renderDynamicQuickTags(row);
        applyRowTeamState(row);
        applyCurrentFilter();
        triggerAutoSave();
    });

    $('#fsr-member-import-btn').on('click', function() {
        const fileInput = document.getElementById('fsr-member-import-file');
        const textValue = $('#fsr-member-import-data').val().trim();

        if (fileInput.files && fileInput.files[0]) {
            const reader = new FileReader();
            reader.onload = function(event) {
                handleImport(event.target.result || '');
            };
            reader.readAsText(fileInput.files[0]);
            return;
        }

        if (!textValue) {
            $('#fsr-import-status').text('Bitte JSON oder CSV einfügen oder eine Datei auswählen.').removeClass('is-loading is-success').addClass('is-error');
            return;
        }

        handleImport(textValue);
    });

    function reindexMemberRows() {
        $('#fsr-sortable-members .fsr-member-row').each(function(index, row) {
            $(row).find('input, select').each(function() {
                const nameAttr = $(this).attr('name');
                if(nameAttr) { $(this).attr('name', nameAttr.replace(/\[members\]\[\d+\]/, '[members][' + index + ']')); }
            });
        });
    }

    $('#fsr-sortable-members .fsr-member-row').each(function() {
        const row = $(this);
        applyRowTeamState(row);
        const amtInput = row.find('.fsr-input-amt');
        if (amtInput.length) {
            amtInput.trigger('input');
        }
    });

    renderDynamicQuickTags($('#fsr-sortable-members'));
    applyCurrentFilter();
});
</script>
