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

/* ---------- Verificación automática del pago (Pey no tiene webhooks) ---------- */
const WATCH_INTERVAL_MS = 5000; // ritmo normal mientras el cobro está abierto
const WATCH_SLOW_MS = 15000; // tras 10 minutos esperando (p. ej. QR sin expiración)
const WATCH_SLOW_AFTER_MS = 10 * 60 * 1000;
const WATCH_BACKOFF_MS = 30000; // si Pey o la app limitan las consultas

function watchPayments() {
    const box = $('[data-payment-watch]');
    if (!box) return;

    const url = box.dataset.statusUrl;
    const text = $('[data-watch-text]', box);
    const startedAt = Date.now();
    let timer = null;
    let failures = 0;
    let done = false;

    const setTone = (tone, message) => {
        const tones = {
            info: 'bg-blue-50 text-blue-800 ring-blue-200',
            ok: 'bg-green-50 text-green-800 ring-green-200',
            warn: 'bg-amber-50 text-amber-900 ring-amber-200',
        };
        Object.values(tones).forEach((c) => box.classList.remove(...c.split(' ')));
        box.classList.add(...tones[tone].split(' '));
        text.textContent = message;
    };

    const finish = (paid, label) => {
        done = true;
        clearTimeout(timer);
        $('[data-watch-dot]', box)?.remove();
        setTone(paid ? 'ok' : 'info', paid ? '¡Pago recibido! Actualizando…' : `Estatus: ${label}. Actualizando…`);
        // Recarga para mostrar el estatus, las transacciones y el aviso que dejó el servidor.
        setTimeout(() => window.location.reload(), 1200);
    };

    const schedule = (ms) => {
        clearTimeout(timer);
        if (!done && !document.hidden) timer = setTimeout(check, ms);
    };

    const nextDelay = () => (Date.now() - startedAt > WATCH_SLOW_AFTER_MS ? WATCH_SLOW_MS : WATCH_INTERVAL_MS);

    async function check() {
        if (done || document.hidden) return;
        try {
            const res = await fetch(url, { headers: { Accept: 'application/json' }, cache: 'no-store' });
            if (res.status === 429) {
                setTone('warn', 'Demasiadas consultas; se reintenta en unos segundos…');
                return schedule(WATCH_BACKOFF_MS);
            }
            if (!res.ok) throw new Error(`HTTP ${res.status}`);

            const data = await res.json();
            failures = 0;

            if (!data.open) return finish(data.paid, data.label);

            if (data.error) {
                setTone('warn', `No se pudo verificar con Pey: ${data.error.message} Reintentando…`);
                return schedule(data.error.rate_limited ? WATCH_BACKOFF_MS : nextDelay());
            }

            setTone('info', 'Esperando pago… se verifica automáticamente');
            schedule(nextDelay());
        } catch (err) {
            console.error(err);
            failures += 1;
            setTone('warn', 'Sin conexión para verificar el pago. Reintentando…');
            schedule(Math.min(WATCH_BACKOFF_MS, WATCH_INTERVAL_MS * 2 ** failures));
        }
    }

    // En segundo plano no se consulta; al volver a la pestaña se verifica de inmediato.
    document.addEventListener('visibilitychange', () => {
        if (document.hidden) clearTimeout(timer);
        else if (!done) check();
    });

    schedule(WATCH_INTERVAL_MS);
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
    watchPayments();
    bindActions();
    countdowns();
    bindForms();
});
