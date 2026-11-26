// Manter sincronizado com o script inline em resources/views/layouts/app.blade.php.
export const SIDEBAR_SCROLL_KEY = 'microhelium.sidebar-scroll';

function getSafeSessionStorage() {
    try {
        return typeof window !== 'undefined' ? window.sessionStorage : null;
    } catch (_) {
        return null;
    }
}

/**
 * Salva o scrollTop atual da sidebar no storage informado.
 * Ignora silenciosamente se o elemento ou o storage estiver indisponível.
 */
export function saveSidebarScroll(el, storage) {
    if (!el || !storage) return false;
    const top = Number(el.scrollTop);
    if (!Number.isFinite(top) || top < 0) return false;

    try {
        storage.setItem(SIDEBAR_SCROLL_KEY, String(Math.round(top)));
        return true;
    } catch (_) {
        return false;
    }
}

/**
 * Restaura o scrollTop salvo da sidebar a partir do storage informado.
 * Retorna true quando um valor válido foi aplicado e false caso contrário.
 */
export function restoreSidebarScroll(el, storage) {
    if (!el || !storage) return false;

    let raw;
    try {
        raw = storage.getItem(SIDEBAR_SCROLL_KEY);
    } catch (_) {
        return false;
    }

    if (raw === null || raw === undefined || String(raw).trim() === '') return false;
    const pos = Number(raw);
    if (!Number.isFinite(pos) || pos < 0) return false;

    el.scrollTop = Math.round(pos);
    return true;
}

/**
 * Registra os listeners de scroll (com throttle via requestAnimationFrame)
 * e pagehide para persistir a posição de rolagem da sidebar entre navegações.
 */
export function initializeSidebarScroll(
    nav = typeof document !== 'undefined' ? document.getElementById('sidebar-nav') : null,
    storage = getSafeSessionStorage(),
    win = typeof window !== 'undefined' ? window : null,
) {
    if (!nav || !win) return () => {};

    let frame = 0;
    const raf = win.requestAnimationFrame?.bind(win) ?? globalThis.requestAnimationFrame;
    const caf = win.cancelAnimationFrame?.bind(win) ?? globalThis.cancelAnimationFrame;

    const onScroll = () => {
        if (frame) return;
        frame = raf(() => {
            frame = 0;
            saveSidebarScroll(nav, storage);
        });
    };

    const onPageHide = () => {
        if (frame) {
            caf(frame);
            frame = 0;
        }
        saveSidebarScroll(nav, storage);
    };

    nav.addEventListener('scroll', onScroll, { passive: true });
    win.addEventListener('pagehide', onPageHide);

    return () => {
        if (frame) {
            caf(frame);
            frame = 0;
        }
        nav.removeEventListener('scroll', onScroll);
        win.removeEventListener('pagehide', onPageHide);
    };
}
