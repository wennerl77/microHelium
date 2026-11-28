const normalizeText = value => String(value ?? '')
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .toLowerCase();

const isTruthyMetric = value => (
    value !== undefined
    && value !== null
    && value !== ''
    && value !== 'false'
    && (value === 'true' || Number(value) > 0)
);

const isTop10Entry = (el, index) => {
    if (el.dataset.top10 !== undefined) {
        return el.dataset.top10 === 'true' || el.dataset.top10 === '1';
    }
    if (el.dataset.rank !== undefined && el.dataset.rank !== '') {
        const rank = Number(el.dataset.rank);
        return Number.isFinite(rank) && rank > 0 && rank <= 10;
    }
    return index < 10;
};

export function initializeScoreboard(root = document, { onReload = () => window.location.reload() } = {}) {
    const container = root.matches?.('[data-scoreboard-root]')
        ? root
        : root.querySelector('[data-scoreboard-root]');
    if (!container) return;

    const doc = root.ownerDocument || root;
    const win = doc.defaultView || (typeof window !== 'undefined' ? window : null);

    const getMatchMedia = () => {
        if (win && typeof win.matchMedia === 'function') return win.matchMedia.bind(win);
        if (typeof matchMedia === 'function') return matchMedia;
        return null;
    };

    const readStorage = key => {
        try {
            const storage = win?.sessionStorage ?? (typeof sessionStorage !== 'undefined' ? sessionStorage : null);
            return storage?.getItem(key) ?? null;
        } catch {
            return null;
        }
    };

    const writeStorage = (key, value) => {
        try {
            const storage = win?.sessionStorage ?? (typeof sessionStorage !== 'undefined' ? sessionStorage : null);
            storage?.setItem(key, value);
        } catch {
            // Ignore storage errors in restricted contexts.
        }
    };

    // 1. Search + quick filter chips
    const toolbar = container.querySelector('[data-scoreboard-filter="scoreboard-table"]')
        || root.querySelector('[data-scoreboard-filter="scoreboard-table"]');
    const search = toolbar?.querySelector('#sb-search, input[type="search"]')
        || container.querySelector('#sb-search, input[type="search"]');
    const clearBtn = toolbar?.querySelector('[data-filter-clear]')
        || container.querySelector('[data-filter-clear]');
    const chips = [...(toolbar
        ? toolbar.querySelectorAll('[data-sb-chip]')
        : container.querySelectorAll('[data-sb-chip]'))];
    const statusEl = container.querySelector('#sb-filter-status') || doc.getElementById('sb-filter-status');
    const tableEmpty = container.querySelector('#scoreboard-table-empty') || doc.getElementById('scoreboard-table-empty');
    const cardsEmpty = container.querySelector('#scoreboard-cards-empty') || doc.getElementById('scoreboard-cards-empty');
    const tableView = container.querySelector('[data-sb-table-view]');
    const cardsView = container.querySelector('[data-sb-cards-view]');
    const rows = tableView
        ? [...tableView.querySelectorAll('[data-sb-row]')]
        : [...container.querySelectorAll('[data-sb-row]')].filter(el => !cardsView?.contains(el));
    const cards = cardsView
        ? [...cardsView.querySelectorAll('[data-sb-card], [data-sb-row]')]
        : [...container.querySelectorAll('[data-sb-card]')];

    const validChips = chips.length
        ? new Set(chips.map(chip => chip.dataset.sbChip).filter(Boolean))
        : new Set(['all', 'top10', 'solved', 'pending']);
    const searchParam = 'ui-scoreboard-table';
    const chipParam = 'ui-scoreboard-table-chip';
    let activeChip = 'all';

    const matchesChip = (el, index) => {
        if (activeChip === 'top10') return isTop10Entry(el, index);
        if (activeChip === 'solved') return isTruthyMetric(el.dataset.solved ?? el.dataset.hasSolved ?? el.dataset.problemsSolved);
        if (activeChip === 'pending') return isTruthyMetric(el.dataset.pending ?? el.dataset.hasPending);
        return true;
    };

    const matchesFilter = (el, index, query) => {
        const text = normalizeText(el.dataset.teamSearch || el.textContent);
        return (!query || text.includes(query)) && matchesChip(el, index);
    };

    const readURL = () => {
        const loc = win?.location ?? location;
        const params = new URL(loc.href).searchParams;
        if (search) search.value = params.get(searchParam) || '';
        const chipFromUrl = params.get(chipParam) || 'all';
        activeChip = validChips.has(chipFromUrl) ? chipFromUrl : 'all';
    };

    const applyFilter = (save = false) => {
        if (save) {
            const loc = win?.location ?? location;
            const hist = win?.history ?? history;
            const url = new URL(loc.href);
            const queryValue = search?.value || '';
            if (queryValue) url.searchParams.set(searchParam, queryValue);
            else url.searchParams.delete(searchParam);
            if (activeChip && activeChip !== 'all') url.searchParams.set(chipParam, activeChip);
            else url.searchParams.delete(chipParam);
            hist.replaceState(hist.state, '', url);
        }

        const query = normalizeText((search?.value || '').trim());
        let visibleRows = 0;
        rows.forEach((row, index) => {
            const match = matchesFilter(row, index, query);
            row.hidden = !match;
            if (match) visibleRows++;
        });

        let visibleCards = 0;
        cards.forEach((card, index) => {
            const match = matchesFilter(card, index, query);
            card.hidden = !match;
            if (match) visibleCards++;
        });

        const totalCount = rows.length > 0 ? rows.length : cards.length;
        const visibleCount = rows.length > 0 ? visibleRows : visibleCards;

        chips.forEach(chip => {
            chip.setAttribute('aria-pressed', String(chip.dataset.sbChip === activeChip));
        });

        if (statusEl) {
            const template = statusEl.dataset.statusTemplate || '';
            statusEl.textContent = template
                .replace(':visible', String(visibleCount))
                .replace(':total', String(totalCount));
        }

        const hideEmpty = visibleCount > 0 || totalCount === 0;
        if (tableEmpty) tableEmpty.hidden = hideEmpty;
        if (cardsEmpty) cardsEmpty.hidden = hideEmpty;
    };

    readURL();
    applyFilter(false);

    search?.addEventListener('input', () => applyFilter(true));
    chips.forEach(chip => chip.addEventListener('click', () => {
        activeChip = chip.dataset.sbChip || 'all';
        applyFilter(true);
    }));
    clearBtn?.addEventListener('click', () => {
        if (search) search.value = '';
        activeChip = 'all';
        applyFilter(true);
        search?.focus();
    });
    win?.addEventListener('popstate', () => {
        readURL();
        applyFilter(false);
    });
    win?.addEventListener('pageshow', () => {
        readURL();
        applyFilter(false);
    });

    // 2. Density (comfortable | compact)
    const densityBtns = [...container.querySelectorAll('[data-sb-density-btn]')];
    const savedDensity = readStorage('sb-density');
    let density = (savedDensity === 'compact' || savedDensity === 'comfortable')
        ? savedDensity
        : (container.dataset.density === 'compact' ? 'compact' : 'comfortable');

    const applyDensity = (nextDensity, save = false) => {
        density = nextDensity === 'compact' ? 'compact' : 'comfortable';
        container.dataset.density = density;
        densityBtns.forEach(btn => {
            const target = btn.dataset.sbDensityBtn;
            const pressed = (target === 'comfortable' || target === 'compact')
                ? target === density
                : density === 'compact';
            btn.setAttribute('aria-pressed', String(pressed));
        });
        if (save) writeStorage('sb-density', density);
    };

    applyDensity(density, false);
    densityBtns.forEach(btn => btn.addEventListener('click', () => {
        const target = btn.dataset.sbDensityBtn;
        const next = (target === 'comfortable' || target === 'compact')
            ? target
            : (density === 'compact' ? 'comfortable' : 'compact');
        applyDensity(next, true);
    }));

    // 3. View toggle (table | cards)
    const viewBtns = [...container.querySelectorAll('[data-sb-view-btn]')];
    const matchMediaFn = getMatchMedia();
    const viewQuery = matchMediaFn ? matchMediaFn('(max-width: 699px)') : null;
    const hasSavedView = () => {
        const stored = readStorage('sb-view');
        return stored === 'table' || stored === 'cards';
    };

    let view = hasSavedView()
        ? readStorage('sb-view')
        : (viewQuery?.matches ? 'cards' : 'table');

    const applyView = (nextView, save = false) => {
        view = nextView === 'cards' ? 'cards' : 'table';
        container.dataset.view = view;
        if (tableView) tableView.hidden = view !== 'table';
        if (cardsView) cardsView.hidden = view !== 'cards';
        viewBtns.forEach(btn => {
            const target = btn.dataset.sbViewBtn;
            const pressed = (target === 'table' || target === 'cards')
                ? target === view
                : view === 'cards';
            btn.setAttribute('aria-pressed', String(pressed));
        });
        if (save) writeStorage('sb-view', view);
    };

    const onViewportChange = event => {
        if (hasSavedView()) {
            viewQuery?.removeEventListener?.('change', onViewportChange);
            return;
        }
        applyView(event.matches ? 'cards' : 'table', false);
    };

    applyView(view, false);
    if (!hasSavedView()) {
        viewQuery?.addEventListener?.('change', onViewportChange);
    }
    viewBtns.forEach(btn => btn.addEventListener('click', () => {
        const target = btn.dataset.sbViewBtn;
        const next = (target === 'table' || target === 'cards')
            ? target
            : (view === 'cards' ? 'table' : 'cards');
        viewQuery?.removeEventListener?.('change', onViewportChange);
        applyView(next, true);
    }));

    // 4. Horizontal scroll indicator
    const tableRegion = container.querySelector('#scoreboard-table-region')
        || doc.getElementById('scoreboard-table-region');
    if (tableRegion) {
        const updateScrollX = () => {
            tableRegion.classList.toggle('is-scrolled-x', tableRegion.scrollLeft > 2);
        };
        updateScrollX();
        tableRegion.addEventListener('scroll', updateScrollX, { passive: true });
        win?.addEventListener('resize', updateScrollX, { passive: true });
    }

    // 5. Jump to my team
    const jumpBtn = container.querySelector('[data-sb-jump-me]');
    let pulseTimer = null;
    let pulsedEl = null;

    jumpBtn?.addEventListener('click', () => {
        const currentUserId = container.dataset.currentUserId;
        if (!currentUserId) return;

        const findIn = list => list.find(el => (el.dataset.userId ?? el.dataset.sbUserId) === currentUserId);
        let target = findIn(view === 'cards' ? cards : rows) || findIn(rows) || findIn(cards);
        if (!target) return;

        if (target.hidden) {
            if (search) search.value = '';
            activeChip = 'all';
            applyFilter(true);
            target = findIn(view === 'cards' ? cards : rows) || target;
        }

        const reducedMotion = Boolean(getMatchMedia()?.('(prefers-reduced-motion: reduce)')?.matches);
        if (typeof target.scrollIntoView === 'function') {
            target.scrollIntoView({
                behavior: reducedMotion ? 'auto' : 'smooth',
                block: 'center',
            });
        }

        if (pulseTimer !== null) {
            clearTimeout(pulseTimer);
            pulseTimer = null;
        }
        if (pulsedEl && pulsedEl !== target) {
            pulsedEl.classList.remove('sb-row--pulse');
        }
        target.classList.add('sb-row--pulse');
        pulsedEl = target;
        pulseTimer = setTimeout(() => {
            target.classList.remove('sb-row--pulse');
            if (pulsedEl === target) pulsedEl = null;
            pulseTimer = null;
        }, 2000);
    });

    // 6. Projector mode
    const projectorToggle = container.querySelector('[data-sb-projector]')
        || doc.getElementById('sb-projector-toggle');
    const projectorExit = container.querySelector('[data-sb-projector-exit]')
        || doc.getElementById('sb-projector-exit');
    const savedProjector = readStorage('sb-projector');
    let projectorActive = savedProjector === '1' || savedProjector === 'true';

    const applyProjector = (active, save = false) => {
        projectorActive = Boolean(active);
        doc.body?.classList.toggle('scoreboard-projector', projectorActive);
        if (projectorToggle) {
            projectorToggle.setAttribute('aria-pressed', String(projectorActive));
            const label = projectorActive
                ? projectorToggle.dataset.labelOn
                : projectorToggle.dataset.labelOff;
            if (label !== undefined) projectorToggle.textContent = label;
        }
        if (projectorExit) {
            projectorExit.hidden = !projectorActive;
        }
        if (save) {
            writeStorage('sb-projector', projectorActive ? '1' : '0');
        }
    };

    const focusProjectorToggle = () => {
        (doc.getElementById('sb-projector-toggle') || projectorToggle)?.focus();
    };

    applyProjector(projectorActive, false);
    projectorToggle?.addEventListener('click', () => applyProjector(!projectorActive, true));
    projectorExit?.addEventListener('click', () => {
        applyProjector(false, true);
        focusProjectorToggle();
    });
    doc.addEventListener('keydown', event => {
        if (!projectorActive) return;
        if (event.key?.toLowerCase() === 'escape') {
            event.preventDefault();
            applyProjector(false, true);
            focusProjectorToggle();
        }
    });

    // 7. Auto-refresh 30s
    const refreshBtn = container.querySelector('[data-sb-autorefresh]');
    const parsedRefresh = Number.parseInt(refreshBtn?.dataset.sbAutorefresh || '', 10);
    const refreshSeconds = Number.isFinite(parsedRefresh) && parsedRefresh > 0 ? parsedRefresh : 30;
    const savedRefresh = readStorage('sb-autorefresh');
    let refreshActive = savedRefresh === '1' || savedRefresh === 'true';
    let remaining = refreshSeconds;
    let refreshTimer = null;
    let reloaded = false;

    const clearRefreshTimer = () => {
        if (refreshTimer !== null) {
            clearInterval(refreshTimer);
            refreshTimer = null;
        }
    };

    const updateRefreshLabel = () => {
        if (!refreshBtn) return;
        refreshBtn.setAttribute('aria-pressed', String(refreshActive));
        if (refreshActive) {
            const tpl = refreshBtn.dataset.labelOn;
            if (tpl !== undefined) {
                refreshBtn.textContent = tpl.replace(':seconds', String(remaining));
            }
        } else {
            const label = refreshBtn.dataset.labelOff;
            if (label !== undefined) {
                refreshBtn.textContent = label;
            }
        }
    };

    const applyAutoRefresh = (active, save = false) => {
        clearRefreshTimer();
        refreshActive = Boolean(active);
        remaining = refreshSeconds;
        reloaded = false;
        updateRefreshLabel();
        if (save) {
            writeStorage('sb-autorefresh', refreshActive ? '1' : '0');
        }
        if (refreshActive && refreshBtn) {
            refreshTimer = setInterval(() => {
                if (doc.hidden) return;
                if (remaining <= 0) return;
                remaining -= 1;
                updateRefreshLabel();
                if (remaining <= 0) {
                    clearRefreshTimer();
                    if (!reloaded) {
                        reloaded = true;
                        onReload();
                    }
                }
            }, 1000);
        }
    };

    if (refreshBtn) {
        applyAutoRefresh(refreshActive, false);
        refreshBtn.addEventListener('click', () => applyAutoRefresh(!refreshActive, true));
        win?.addEventListener('pagehide', clearRefreshTimer);
    }
}
