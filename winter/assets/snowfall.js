(() => {
    'use strict';

    const config = window.FSREtitSnowfall;
    if (!config || !config.imageUrl) {
        return;
    }

    const startSnowfall = () => {
        // Respect the visitor's operating-system accessibility preference.
        if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            return;
        }

        const chance = Math.max(0, Math.min(100, Number(config.chance) || 0));
        if (Math.random() * 100 >= chance) {
            return;
        }

        const layer = document.createElement('div');
        layer.id = 'fsr-etit-snowfall-layer';
        layer.setAttribute('aria-hidden', 'true');

        const count = Math.max(1, Math.min(200, Math.random() * Number(config.flakeCount) || 18));
        let remaining = count;

        for (let i = 0; i < count; i += 1) {
            const flake = document.createElement('img');
            flake.className = 'fsr-etit-snowflake';
            flake.src = config.imageUrl;
            flake.alt = '';
            flake.draggable = false;
            flake.decoding = 'async';

            const size = 18 + Math.random() * 28;
            const duration = 8 + Math.random() * 7;
            const delay = Math.random() * 2.5;
            const drift = (Math.random() * 180) - 90;
            const rotation = (Math.random() * 540) - 270;

            flake.style.left = `${Math.random() * 100}%`;
            flake.style.width = `${size}px`;
            flake.style.opacity = `${0.55 + Math.random() * 0.4}`;
            flake.style.setProperty('--fsr-snow-drift', `${drift}px`);
            flake.style.setProperty('--fsr-snow-rotation', `${rotation}deg`);
            flake.style.setProperty('--fsr-snow-duration', `${duration}s`);
            flake.style.setProperty('--fsr-snow-delay', `${delay}s`);

            flake.addEventListener('animationend', () => {
                flake.remove();
                remaining -= 1;
                if (remaining <= 0) {
                    layer.remove();
                }
            }, { once: true });

            layer.appendChild(flake);
        }

        document.body.appendChild(layer);
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', startSnowfall, { once: true });
    } else {
        startSnowfall();
    }
})();
