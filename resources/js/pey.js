import QRCode from 'qrcode';

const $ = (sel, root = document) => root.querySelector(sel);
const $$ = (sel, root = document) => [...root.querySelectorAll(sel)];

/* ---------- QR dibujado en el navegador a partir de qrString (o de una URL) ---------- */
function renderQrCodes() {
    $$('[data-qr-canvas]').forEach((canvas) => {
        QRCode.toCanvas(canvas, canvas.dataset.qrValue, { errorCorrectionLevel: 'M', margin: 2, width: 320 })
            .then(() => {
                // qrcode fija width/height en línea; se quitan para que .qr-media lo escale en pantallas angostas.
                canvas.style.removeProperty('width');
                canvas.style.removeProperty('height');
            })
            .catch((err) => {
                console.error(err);
                const p = document.createElement('p');
                p.className = 'text-sm text-red-600';
                p.textContent = 'No se pudo dibujar el QR. Usa el botón "Copiar".';
                canvas.replaceWith(p);
            });
    });
}

/* ---------- Copiar al portapapeles (con fallback para contextos no seguros) ---------- */
async function copyText(text) {
    if (navigator.clipboard && window.isSecureContext) {
        return navigator.clipboard.writeText(text);
    }
    const ta = Object.assign(document.createElement('textarea'), { value: text, readOnly: true });
    ta.style.cssText = 'position:fixed;opacity:0';
    document.body.appendChild(ta);
    ta.select();
    document.execCommand('copy');
    ta.remove();
}

function flashLabel(btn, text) {
    const original = btn.dataset.label ?? btn.textContent;
    btn.dataset.label = original;
    btn.textContent = text;
    setTimeout(() => (btn.textContent = original), 2000);
}

function bindActions() {
    $$('[data-copy]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            try {
                await copyText(btn.dataset.copy);
                flashLabel(btn, '¡Copiado!');
            } catch {
                flashLabel(btn, 'No se pudo copiar');
            }
        });
    });

    $$('[data-qr-download]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const img = $('[data-qr-image]');
            const canvas = $('[data-qr-canvas]');
            const href = img ? img.src : canvas?.toDataURL('image/png');
            if (!href) return;
            const a = Object.assign(document.createElement('a'), { href, download: btn.dataset.filename || 'codi-qr.png' });
            a.click();
        });
    });

    $$('[data-print]').forEach((btn) => btn.addEventListener('click', () => window.print()));

    $$('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (e) => {
            if (!window.confirm(form.dataset.confirm)) e.preventDefault();
        });
    });
}

/* ---------- Cuenta regresiva hasta expires_at ---------- */
function countdowns() {
    $$('[data-expires-at]').forEach((el) => {
        const end = new Date(el.dataset.expiresAt).getTime();
        const tick = () => {
            const s = Math.max(0, Math.floor((end - Date.now()) / 1000));
            if (s === 0) {
                el.textContent = 'Expirado';
                el.classList.add('text-red-600', 'font-semibold');
                return;
            }
            const h = Math.floor(s / 3600);
            const m = Math.floor((s % 3600) / 60);
            const sec = String(s % 60).padStart(2, '0');
            el.textContent = `Expira en ${h > 0 ? `${h}h ` : ''}${m}:${sec}`;
            setTimeout(tick, 1000);
        };
        tick();
    });
}

/* ---------- Formularios: metadata dinámica, contadores y anti doble envío ---------- */
function bindForms() {
    $$('[data-metadata]').forEach((wrapper) => {
        const rows = $('[data-metadata-rows]', wrapper);
        const tpl = $('[data-metadata-template]', wrapper);
        let index = 1000; // evita colisiones con los índices que vienen de old()

        $('[data-metadata-add]', wrapper).addEventListener('click', () => {
            if ($$('[data-metadata-row]', rows).length >= 50) return;
            rows.insertAdjacentHTML('beforeend', tpl.innerHTML.replaceAll('__INDEX__', String(index++)));
            $$('[data-metadata-row]', rows).at(-1)?.querySelector('input')?.focus();
        });

        rows.addEventListener('click', (e) => {
            const remove = e.target.closest('[data-metadata-remove]');
            if (remove) remove.closest('[data-metadata-row]').remove();
        });
    });

    $$('[data-char-counter]').forEach((input) => {
        const out = $(input.dataset.charCounter);
        const update = () => (out.textContent = input.value.length);
        input.addEventListener('input', update);
        update();
    });

    $$('form[data-once]').forEach((form) => {
        form.addEventListener('submit', (e) => {
            if (e.defaultPrevented) return;
            const btn = $('[type="submit"]', form);
            if (!btn) return;
            btn.disabled = true;
            btn.textContent = btn.dataset.loading || 'Procesando…';
        });
    });
}

/* ---------- Menú de navegación en móvil ---------- */
function bindNav() {
    const toggle = $('[data-nav-toggle]');
    const menu = $('[data-nav-menu]');
    if (!toggle || !menu) return;

    const setOpen = (open) => {
        menu.classList.toggle('hidden', !open);
        toggle.setAttribute('aria-expanded', String(open));
        toggle.setAttribute('aria-label', open ? 'Cerrar menú' : 'Abrir menú');
        $('[data-nav-icon-open]', toggle).classList.toggle('hidden', open);
        $('[data-nav-icon-close]', toggle).classList.toggle('hidden', !open);
    };

    toggle.addEventListener('click', () => setOpen(menu.classList.contains('hidden')));
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !menu.classList.contains('hidden')) {
            setOpen(false);
            toggle.focus();
        }
    });
    // Al pasar a md+ (rotar la tablet) el menú móvil ya no aplica.
    window.matchMedia('(min-width: 768px)').addEventListener('change', (e) => e.matches && setOpen(false));
}

document.addEventListener('DOMContentLoaded', () => {
    bindNav();
    renderQrCodes();
    bindActions();
    countdowns();
    bindForms();
});
