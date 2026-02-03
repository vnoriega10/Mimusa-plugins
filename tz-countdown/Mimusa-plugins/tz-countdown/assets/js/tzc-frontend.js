(function(window, document, luxon, $){
    const DateTime = luxon.DateTime;

    function pad(n){ return String(n).padStart(2,'0'); }

    function formatParts(diffMs, format) {
        if (diffMs <= 0) {
            return null;
        }
        let totalSeconds = Math.floor(diffMs / 1000);
        let seconds = totalSeconds % 60;
        let minutes = Math.floor(totalSeconds / 60) % 60;
        let hours = Math.floor(totalSeconds / 3600) % 24;
        let days = Math.floor(totalSeconds / (3600*24));

        if(format === 'HMS'){
            let h = (days*24) + hours;
            return { h: pad(h), m: pad(minutes), s: pad(seconds), days: days };
        } else {
            // pad days for visual consistency
            return { d: pad(days), h: pad(hours), m: pad(minutes), s: pad(seconds) };
        }
    }

    // --- read css vars from root AND merge with data-style-vars JSON (dataset) ---
    function getStyleVarsFromRoot(root){
        const cs = getComputedStyle(root);
        const keys = [
            '--tzc-card-bg','--tzc-card-color','--tzc-sep-color',
            '--tzc-card-radius','--tzc-card-padding','--tzc-card-gap',
            '--tzc-card-num-size','--tzc-card-label-size',
            '--tzc-title-color','--tzc-title-size',
            '--tzc-cta-bg','--tzc-cta-color','--tzc-cta-radius','--tzc-cta-padding','--tzc-cta-font-size',
            '--tzc-root-bg','--tzc-root-padding'
        ];
        const out = {};
        keys.forEach(k => {
            let v = cs.getPropertyValue(k);
            if (v && v.trim().length) out[k] = v.trim();
        });

        // parse dataset JSON (if present) and merge: dataset values override missing keys
        if (root.dataset.styleVars) {
            try {
                const parsed = JSON.parse(root.dataset.styleVars);
                // parsed keys are like 'card_bg' etc OR possibly with prefix; normalize both
                Object.keys(parsed).forEach(k => {
                    const normalizedKey = k.startsWith('--') ? k : ('--tzc-' + k.replace(/^tzc-?/,''));
                    out[normalizedKey] = parsed[k];
                });
            } catch (e) {
                // ignore parse errors
            }
        }

        // final fallback defaults if still missing
        const defaults = {
            '--tzc-card-bg': '#0f172a',
            '--tzc-card-color': '#ffffff',
            '--tzc-sep-color': '#9aa4b2',
            '--tzc-card-radius': '10px',
            '--tzc-card-padding': '12px 18px',
            '--tzc-card-gap': '12px',
            '--tzc-card-num-size': '1.6rem',
            '--tzc-card-label-size': '0.75rem',
            '--tzc-title-color': '#ffffff',
            '--tzc-title-size': '2rem',
            '--tzc-cta-bg': '#ffd400',
            '--tzc-cta-color': '#111111',
            '--tzc-cta-radius': '999px',
            '--tzc-cta-padding': '14px 30px',
            '--tzc-cta-font-size': '1rem',
            '--tzc-root-bg': '#000000',
            '--tzc-root-padding': '18px 28px'
        };
        Object.keys(defaults).forEach(k => {
            if (!out[k] || out[k].length === 0) out[k] = defaults[k];
        });

        return out;
    }

    function applyCardStyles(cardEl, vars){
        if(vars['--tzc-card-bg']) cardEl.style.background = vars['--tzc-card-bg'];
        if(vars['--tzc-card-color']) cardEl.style.color = vars['--tzc-card-color'];
        if(vars['--tzc-card-radius']) cardEl.style.borderRadius = vars['--tzc-card-radius'];
        if(vars['--tzc-card-padding']) cardEl.style.padding = vars['--tzc-card-padding'];
        const num = cardEl.querySelector('.tzc-num');
        const label = cardEl.querySelector('.tzc-label');
        if(num && vars['--tzc-card-num-size']) num.style.fontSize = vars['--tzc-card-num-size'];
        if(label && vars['--tzc-card-label-size']) label.style.fontSize = vars['--tzc-card-label-size'];
    }

    function buildCardsHtml(root, format, vars, showSep){
        const timer = root.querySelector('.tzc-timer');
        timer.innerHTML = ''; // limpiar
        // apply gap to timer if provided
        if(vars['--tzc-card-gap']) timer.style.gap = vars['--tzc-card-gap'];
        timer.style.display = 'flex';
        timer.style.alignItems = 'center';
        timer.style.flexWrap = 'nowrap';

        const units = (format === 'HMS') ? ['h','m','s'] : ['d','h','m','s'];
        units.forEach((u, index) => {
            const card = document.createElement('div');
            card.className = 'tzc-card tzc-unit-' + u;
            const num = document.createElement('div');
            num.className = 'tzc-num';
            num.textContent = (u === 'd') ? '00' : '00';
            const label = document.createElement('div');
            label.className = 'tzc-label';
            label.textContent = (u === 'd') ? 'Días' : (u === 'h' ? 'Horas' : (u === 'm' ? 'Min' : 'Seg'));
            card.appendChild(num);
            card.appendChild(label);

            // apply CSS variable-based styles directly to the card (inline)
            applyCardStyles(card, vars);

            timer.appendChild(card);
            if (index < units.length - 1 && showSep) {
                const sep = document.createElement('div');
                sep.className = 'tzc-sep';
                sep.textContent = ':';
                if(vars['--tzc-sep-color']) sep.style.color = vars['--tzc-sep-color'];
                sep.style.margin = '0 8px';
                timer.appendChild(sep);
            }
        });
    }

    function renderCardsValues(root, parts, format){
        if(!parts) {
            root.querySelectorAll('.tzc-num').forEach(n => n.textContent = '');
            return;
        }
        if(format === 'HMS'){
            const h = parts.h, m = parts.m, s = parts.s;
            const unitH = root.querySelector('.tzc-unit-h .tzc-num');
            const unitM = root.querySelector('.tzc-unit-m .tzc-num');
            const unitS = root.querySelector('.tzc-unit-s .tzc-num');
            if(unitH) unitH.textContent = h;
            if(unitM) unitM.textContent = m;
            if(unitS) unitS.textContent = s;
        } else {
            const d = parts.d, h = parts.h, m = parts.m, s = parts.s;
            const unitD = root.querySelector('.tzc-unit-d .tzc-num');
            const unitH = root.querySelector('.tzc-unit-h .tzc-num');
            const unitM = root.querySelector('.tzc-unit-m .tzc-num');
            const unitS = root.querySelector('.tzc-unit-s .tzc-num');
            if(unitD) unitD.textContent = d;
            if(unitH) unitH.textContent = h;
            if(unitM) unitM.textContent = m;
            if(unitS) unitS.textContent = s;
        }
    }

    function applyTitleAndCtaStyles(root, vars){
        // Title
        const title = root.querySelector('.tzc-title');
        if(title){
            if(vars['--tzc-title-color']) title.style.color = vars['--tzc-title-color'];
            if(vars['--tzc-title-size']) title.style.fontSize = vars['--tzc-title-size'];
        }

        // CTA
        const cta = root.querySelector('.tzc-cta');
        if(cta){
            if(vars['--tzc-cta-bg']) cta.style.background = vars['--tzc-cta-bg'];
            if(vars['--tzc-cta-color']) cta.style.color = vars['--tzc-cta-color'];
            if(vars['--tzc-cta-radius']) cta.style.borderRadius = vars['--tzc-cta-radius'];
            if(vars['--tzc-cta-padding']) cta.style.padding = vars['--tzc-cta-padding'];
            if(vars['--tzc-cta-font-size']) cta.style.fontSize = vars['--tzc-cta-font-size'];
        }
    }

    function hideRootCompletely(root){
        try {
            // stop interval if exists
            if (root._tzc_interval) {
                clearInterval(root._tzc_interval);
                delete root._tzc_interval;
            }
            // hide visually (use inline style so temas no lo sobreescriban fácilmente)
            root.style.display = 'none';
            // also hide the outer container if exists
            const outer = root.closest('.tzc-root-container');
            if (outer) outer.style.display = 'none';
            // add class for fallback CSS if needed
            root.classList.add('tzc-hidden');
            if (outer) outer.classList.add('tzc-hidden');
        } catch(e){}
    }

    function initOne(root){
        try {
            const startIso = root.dataset.start; // stored in UTC ISO
            const endIso = root.dataset.end;
            const tz = root.dataset.tz || 'UTC';
            const format = root.dataset.format || 'DHMS';
            const msgBefore = root.dataset.before || '';
            const msgActive = root.dataset.active || '';
            const msgAfter = root.dataset.after || '';
            const stylePreset = root.dataset.style || 'cards';
            const showActive = (root.dataset.showActive === '1'); // flag
            const showSep = (root.dataset.showSep === '1'); // flag for separators

            const $msg = root.querySelector('.tzc-message');
            const $timer = root.querySelector('.tzc-timer');

            // read computed style vars (merged with dataset and defaults)
            const vars = getStyleVarsFromRoot(root);
            // expose for debugging
            try { root.dataset._computedVars = JSON.stringify(vars); } catch(e){}

            // Apply title & CTA styles from vars
            applyTitleAndCtaStyles(root, vars);

            // If sep disabled, add helper class for CSS fallback
            if (!showSep) {
                root.classList.add('tzc-no-sep');
            } else {
                root.classList.remove('tzc-no-sep');
            }

            // Prepare HTML according to preset (apply vars)
            if (stylePreset === 'cards') {
                buildCardsHtml(root, format, vars, showSep);
            } else {
                // fallback simple timer text
                $timer.textContent = '---:--:--';
            }

            function tick(){
                const nowUtc = DateTime.now().toUTC();
                const startUtc = startIso ? DateTime.fromISO(startIso, { zone: 'utc' }) : null;
                const endUtc = endIso ? DateTime.fromISO(endIso, { zone: 'utc' }) : null;

                if (startUtc && nowUtc < startUtc){
                    $msg.textContent = msgBefore;
                    const diffMs = startUtc.toMillis() - nowUtc.toMillis();
                    const parts = formatParts(diffMs, format);
                    if (stylePreset === 'cards') renderCardsValues(root, parts, format);
                } else if (startUtc && endUtc && nowUtc >= startUtc && nowUtc <= endUtc){
                    // Active state: show message only if admin enabled it
                    if (showActive) {
                        $msg.textContent = msgActive;
                    } else {
                        $msg.textContent = '';
                    }
                    const diffMs = endUtc.toMillis() - nowUtc.toMillis();
                    const parts = formatParts(diffMs, format);
                    if (stylePreset === 'cards') renderCardsValues(root, parts, format);
                } else if (!startUtc && endUtc && nowUtc < endUtc) {
                    // caso sólo end definido
                    $msg.textContent = msgBefore;
                    const diffMs = endUtc.toMillis() - nowUtc.toMillis();
                    const parts = formatParts(diffMs, format);
                    if (stylePreset === 'cards') renderCardsValues(root, parts, format);
                } else {
                    // FINAL: esconder completamente el componente (title, timer, cta)
                    hideRootCompletely(root);
                    return; // stop further updates
                }
            }

            tick();
            const intervalId = setInterval(tick, 1000);
            root._tzc_interval = intervalId;

        } catch (e){
            console.error('tzc error', e);
        }
    }

    // init all
    document.addEventListener('DOMContentLoaded', function(){
        document.querySelectorAll('.tzc-root').forEach(initOne);
    });

})(window, document, luxon, jQuery);
