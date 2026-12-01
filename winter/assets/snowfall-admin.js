jQuery(function ($) {
    'use strict';

    let mediaFrame;
    const $imageId = $('#fsr-etit-snowfall-image-id');
    const $preview = $('#fsr-etit-snowfall-preview');
    const $removeButton = $('#fsr-etit-snowfall-remove-image');

    $('#fsr-etit-snowfall-select-image').on('click', function (event) {
        event.preventDefault();

        if (mediaFrame) {
            mediaFrame.open();
            return;
        }

        mediaFrame = wp.media({
            title: 'Schneeflocken-Bild auswählen',
            button: { text: 'Bild verwenden' },
            library: { type: 'image' },
            multiple: false
        });

        mediaFrame.on('select', function () {
            const attachment = mediaFrame.state().get('selection').first().toJSON();
            const previewUrl = attachment.sizes && attachment.sizes.medium
                ? attachment.sizes.medium.url
                : attachment.url;

            $imageId.val(attachment.id);
            $preview.empty().append(
                $('<img>', {
                    src: previewUrl,
                    alt: 'Ausgewähltes Schneeflocken-Bild'
                }).css({
                    display: 'block',
                    maxWidth: '160px',
                    maxHeight: '160px',
                    width: 'auto',
                    height: 'auto'
                })
            );
            $removeButton.prop('hidden', false);
        });

        mediaFrame.open();
    });

    $removeButton.on('click', function (event) {
        event.preventDefault();
        $imageId.val('0');
        $preview.empty().append(
            $('<p>', {
                class: 'description',
                text: 'Noch kein Bild ausgewählt.'
            })
        );
        $removeButton.prop('hidden', true);
    });
});
