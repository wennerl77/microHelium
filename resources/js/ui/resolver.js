const escapeHtml = value => String(value ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');

const cloneData = data => JSON.parse(JSON.stringify(data));

const compareKeys = (a, b) => {
    if (!a && !b) return 0;
    if (!a) return 1;
    if (!b) return -1;
    if (a[0] !== b[0]) return a[0] - b[0];
    return a[1] - b[1];
};

/**
 * Ordena equipes seguindo os critérios ICPC:
 * problems_solved DESC, total_time ASC, last_solved_time ASC, user_id ASC.
 */
export function rankTeams(teams) {
    teams.sort((a, b) => {
        if (b.problems_solved !== a.problems_solved) return b.problems_solved - a.problems_solved;
        if (a.total_time !== b.total_time) return a.total_time - b.total_time;
        const aLast = a.last_solved_time ?? 0;
        const bLast = b.last_solved_time ?? 0;
        if (aLast !== bLast) return aLast - bLast;
        return a.user_id - b.user_id;
    });

    let rank = 1;
    let prev = null;

    teams.forEach((team, index) => {
        const current = `${team.problems_solved}|${team.total_time}|${team.last_solved_time ?? 0}`;
        if (current !== prev) {
            rank = index + 1;
        }
        team.rank = rank;
        prev = current;
    });

    return teams;
}

/**
 * Seleciona a última equipe (de baixo para cima) com alguma célula pendente,
 * retornando o índice da equipe e o ID do primeiro problema pendente.
 */
export function findNextCursor(teams, problems) {
    for (let i = teams.length - 1; i >= 0; i--) {
        const team = teams[i];
        for (const problem of problems) {
            const cell = team.cells?.[String(problem.id)];
            if (cell && cell.pending > 0) {
                return { teamIndex: i, userId: team.user_id, problemId: problem.id };
            }
        }
    }
    return null;
}

const renderBalloonSvg = (problemId, isFirstSolver) => `
    <span class="sb-balloon">
        <svg aria-hidden="true" focusable="false" viewBox="0 0 28 36" class="sb-balloon-svg sb-balloon-svg--sm balloon-problem-${Number(problemId)}${isFirstSolver ? ' sb-balloon-svg--fts' : ''}">
            <path class="sb-balloon-string" d="M14 26.6C12.4 29.4 15.6 32.2 14 35.2" fill="none" stroke-width="1.5" stroke-linecap="round" />
            <polygon class="sb-balloon-knot" points="14,23.6 11.7,26.6 16.3,26.6" />
            <path class="sb-balloon-body" d="M14 1.5C19.8 1.5 24 5.2 24 10.5C24 16.4 18.8 21.4 14 23.8C9.2 21.4 4 16.4 4 10.5C4 5.2 8.2 1.5 14 1.5Z" />
            <path class="sb-balloon-highlight" d="M9.4 5.8C7.9 7.6 7.4 9.9 7.9 12.2" fill="none" stroke-linecap="round" />
            ${isFirstSolver ? '<circle cx="21.5" cy="6.5" r="5" fill="#091B4A" stroke="#FFFFFF" stroke-width="1.2" /><polygon points="21.5,3.2 22.5,5.2 24.7,5.5 23.1,7.1 23.5,9.3 21.5,8.2 19.5,9.3 19.9,7.1 18.3,5.5 20.5,5.2" fill="#FFD900" />' : ''}
        </svg>
    </span>
`;

const renderCellContent = (cell, problem) => {
    if (!cell) {
        return `
            <div class="sb-cell sb-cell--empty">
                <span aria-hidden="true" class="sb-cell-dot">&middot;</span>
            </div>
        `;
    }

    if (cell.is_solved) {
        const wrongBeforeAc = Math.max(0, (cell.attempts ?? 0) - 1);
        const cls = cell.is_first_solver ? 'sb-cell--fts' : 'sb-cell--ac';
        return `
            <div class="sb-cell ${cls}">
                ${renderBalloonSvg(problem.id, Boolean(cell.is_first_solver))}
                <span class="sb-cell-meta" aria-hidden="true">
                    <span class="sb-cell-mark">+${wrongBeforeAc > 0 ? wrongBeforeAc : ''}</span>
                    <span class="sb-cell-time">${Number(cell.solved_time ?? 0)}'</span>
                </span>
            </div>
        `;
    }

    if (cell.pending > 0) {
        const attemptsPrefix = cell.attempts > 0 ? `<span class="sb-resolver-prev-attempts">-${Number(cell.attempts)}</span> ` : '';
        return `
            <div class="sb-cell sb-cell--pending">
                <span aria-hidden="true" class="sb-cell-pending-text">${attemptsPrefix}?${Number(cell.pending)}</span>
            </div>
        `;
    }

    if (cell.attempts > 0) {
        return `
            <div class="sb-cell sb-cell--wa">
                <span aria-hidden="true" class="sb-cell-wa-text">&minus;${Number(cell.attempts)}</span>
            </div>
        `;
    }

    return `
        <div class="sb-cell sb-cell--empty">
            <span aria-hidden="true" class="sb-cell-dot">&middot;</span>
        </div>
    `;
};

const DEFAULT_REVEAL_BLINK_MS = 650;
const CLIMB_TRANSITION_MS = 1400;
const CLIMB_HIGHLIGHT_MS = 1800;

export function initializeResolver(root = document, options = {}) {
    const revealDelayMs = Number(options.revealDelayMs ?? DEFAULT_REVEAL_BLINK_MS);
    const container = root.matches?.('[data-resolver-root]')
        ? root
        : root.querySelector('[data-resolver-root]');
    if (!container) return;

    const doc = root.ownerDocument || root;
    const win = doc.defaultView || (typeof window !== 'undefined' ? window : null);
    const dataScript = container.querySelector('#resolver-initial-data') || doc.getElementById('resolver-initial-data');
    if (!dataScript) return;

    let initialData;
    try {
        initialData = JSON.parse(dataScript.textContent || 'null');
    } catch {
        return;
    }
    if (!initialData || !Array.isArray(initialData.teams)) return;

    const tbody = container.querySelector('#resolver-tbody');
    const nextBtn = container.querySelector('[data-resolver-next]');
    const resetBtn = container.querySelector('[data-resolver-reset]');
    const maximizeBtn = container.querySelector('[data-resolver-maximize]');
    const projectorBtn = container.querySelector('[data-resolver-projector]');
    const statusEl = container.querySelector('[data-resolver-status]');
    const pendingCounterEl = container.querySelector('[data-resolver-pending-count]');
    const unfreezeForm = container.querySelector('[data-resolver-unfreeze-form]');

    if (!tbody) return;

    let state = cloneData(initialData);
    const rowMap = new Map();
    let climbingTimer = null;
    let revealTimer = null;
    let isRevealing = false;

    const countTotalPending = () => {
        let total = 0;
        for (const team of state.teams) {
            for (const cell of Object.values(team.cells || {})) {
                if (cell && cell.pending > 0) {
                    total += cell.pending;
                }
            }
        }
        return total;
    };

    const recomputeFirstSolver = problemId => {
        const key = String(problemId);
        let bestKey = null;

        for (const team of state.teams) {
            const cell = team.cells?.[key];
            if (!cell || !cell.is_solved || !cell.first_solve_key) continue;
            if (bestKey === null || compareKeys(cell.first_solve_key, bestKey) < 0) {
                bestKey = cell.first_solve_key;
            }
        }

        for (const team of state.teams) {
            const cell = team.cells?.[key];
            if (!cell) continue;
            cell.is_first_solver = Boolean(
                cell.is_solved
                && cell.first_solve_key
                && bestKey
                && compareKeys(cell.first_solve_key, bestKey) === 0
            );
        }
    };

    const buildRowElement = team => {
        const tr = doc.createElement('tr');
        tr.dataset.userId = String(team.user_id);

        const rankTd = doc.createElement('td');
        rankTd.className = 'sb-cell-rank';
        const rankPill = doc.createElement('span');
        rankPill.className = 'sb-rank-pill';
        rankTd.appendChild(rankPill);
        tr.appendChild(rankTd);

        const teamTh = doc.createElement('th');
        teamTh.scope = 'row';
        teamTh.className = 'sb-cell-team';
        teamTh.innerHTML = `
            <div class="sb-team-wrap">
                <span class="sb-team-name">${escapeHtml(team.name)}</span>
                ${team.site_name ? `<span class="sb-team-site">${escapeHtml(team.site_name)}</span>` : ''}
            </div>
        `;
        tr.appendChild(teamTh);

        const solvedTd = doc.createElement('td');
        solvedTd.className = 'sb-cell-solved';
        const solvedPill = doc.createElement('span');
        solvedPill.className = 'sb-solved-pill';
        solvedTd.appendChild(solvedPill);
        tr.appendChild(solvedTd);

        const totalTimeTd = doc.createElement('td');
        totalTimeTd.className = 'sb-cell-time-total';
        tr.appendChild(totalTimeTd);

        for (const problem of state.problems) {
            const td = doc.createElement('td');
            td.className = 'sb-cell-prob';
            td.dataset.problemId = String(problem.id);
            tr.appendChild(td);
        }

        return tr;
    };

    const updateRowContent = (tr, team, cursor, climbingUserId) => {
        const topClass = team.rank >= 1 && team.rank <= 3 ? `sb-row--top${team.rank}` : '';
        const isActiveRow = cursor && cursor.userId === team.user_id;
        const isClimbing = climbingUserId === team.user_id;

        tr.className = [
            'sb-row',
            topClass,
            isActiveRow ? 'sb-resolver-active-row' : '',
            isClimbing ? 'sb-resolver-climbing-row' : '',
        ].filter(Boolean).join(' ');

        const rankPill = tr.querySelector('.sb-rank-pill');
        if (rankPill) rankPill.textContent = String(team.rank);

        const solvedPill = tr.querySelector('.sb-solved-pill');
        if (solvedPill) solvedPill.textContent = String(team.problems_solved);

        const totalTimeTd = tr.querySelector('.sb-cell-time-total');
        if (totalTimeTd) {
            totalTimeTd.innerHTML = `<span>${Number(team.total_time)}</span> <span class="sb-unit" translate="no">min</span>`;
        }

        for (const problem of state.problems) {
            const td = tr.querySelector(`td[data-problem-id="${problem.id}"]`);
            if (!td) continue;
            const cell = team.cells?.[String(problem.id)] ?? null;
            const isActiveCell = Boolean(isActiveRow && cursor.problemId === problem.id);
            td.classList.toggle('sb-resolver-active-cell', isActiveCell);
            td.innerHTML = renderCellContent(cell, problem);
        }
    };

    const updateControls = cursor => {
        const remaining = countTotalPending();
        if (pendingCounterEl) {
            pendingCounterEl.textContent = String(remaining);
        }

        if (!cursor) {
            if (nextBtn) nextBtn.disabled = true;
            if (statusEl) {
                statusEl.textContent = 'Todas as submissões pendentes foram reveladas!';
            }
            if (unfreezeForm) {
                unfreezeForm.classList.add('sb-resolver-unfreeze--ready');
            }
            return;
        }

        if (nextBtn) nextBtn.disabled = false;
        if (unfreezeForm) {
            unfreezeForm.classList.remove('sb-resolver-unfreeze--ready');
        }

        const team = state.teams[cursor.teamIndex];
        const problem = state.problems.find(p => p.id === cursor.problemId);
        if (statusEl && team && problem) {
            statusEl.textContent = `Revelando: #${team.rank} ${team.name} — Problema ${problem.short_name}`;
        }
    };

    const scrollCursorIntoView = cursor => {
        if (!cursor) return;
        const tr = rowMap.get(cursor.userId);
        if (tr && typeof tr.scrollIntoView === 'function') {
            tr.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
        }
    };

    const renderAll = ({ animate = false, climbingUserId = null } = {}) => {
        const firstTops = new Map();
        if (animate) {
            for (const [userId, tr] of rowMap.entries()) {
                tr.style.transition = 'none';
                tr.style.transform = '';
                firstTops.set(userId, tr.getBoundingClientRect().top);
            }
        }

        const cursor = findNextCursor(state.teams, state.problems);

        state.teams.forEach(team => {
            let tr = rowMap.get(team.user_id);
            if (!tr) {
                tr = buildRowElement(team);
                rowMap.set(team.user_id, tr);
            }
            updateRowContent(tr, team, cursor, climbingUserId);
            tbody.appendChild(tr);
        });

        updateControls(cursor);

        if (animate && firstTops.size > 0) {
            const movedRows = [];
            for (const [userId, tr] of rowMap.entries()) {
                const oldTop = firstTops.get(userId);
                if (oldTop === undefined) continue;
                const newTop = tr.getBoundingClientRect().top;
                const deltaY = oldTop - newTop;
                if (Math.abs(deltaY) > 0.5) {
                    tr.style.transition = 'none';
                    tr.style.transform = `translateY(${deltaY}px)`;
                    movedRows.push(tr);
                }
            }

            if (movedRows.length > 0) {
                void tbody.offsetHeight;
                const raf = win?.requestAnimationFrame ?? (cb => setTimeout(cb, 0));
                raf(() => {
                    for (const tr of movedRows) {
                        tr.style.transition = `transform ${CLIMB_TRANSITION_MS}ms cubic-bezier(0.22, 1, 0.36, 1)`;
                        tr.style.transform = '';
                    }
                });
            }
        }

        if (climbingUserId !== null) {
            if (climbingTimer) clearTimeout(climbingTimer);
            climbingTimer = setTimeout(() => {
                const tr = rowMap.get(climbingUserId);
                tr?.classList.remove('sb-resolver-climbing-row');
            }, CLIMB_HIGHLIGHT_MS);
        }

        scrollCursorIntoView(cursor);
    };

    const applyReveal = () => {
        const cursor = findNextCursor(state.teams, state.problems);
        if (!cursor) return;

        const team = state.teams[cursor.teamIndex];
        const cell = team.cells?.[String(cursor.problemId)];
        if (!cell || cell.pending <= 0) return;

        const oldRank = team.rank;
        const oldIndex = cursor.teamIndex;
        let rankChanged = false;
        let climbingUserId = null;

        const pendingRuns = Array.isArray(cell.pending_runs) ? cell.pending_runs : [];
        const run = pendingRuns.shift();

        if (!run) {
            cell.pending = Math.max(0, cell.pending - 1);
        } else if (run.is_accepted) {
            cell.attempts = (cell.attempts ?? 0) + 1;
            cell.is_solved = true;
            cell.solved_time = Number(run.solved_time ?? 0);
            cell.penalty_time = Math.max(0, cell.attempts - 1) * Number(state.contest.penalty ?? 20);
            cell.pending = 0;
            cell.pending_runs = [];
            cell.first_solve_key = [Number(run.solved_seconds ?? (cell.solved_time * 60)), Number(run.id ?? 0)];

            let solved = 0;
            let totalTime = 0;
            let penaltyTimeTotal = 0;
            let lastSolvedTime = 0;
            for (const c of Object.values(team.cells || {})) {
                if (c && c.is_solved) {
                    solved += 1;
                    penaltyTimeTotal += Number(c.penalty_time ?? 0);
                    totalTime += Number(c.solved_time ?? 0) + Number(c.penalty_time ?? 0);
                    lastSolvedTime = Math.max(lastSolvedTime, Number(c.solved_time ?? 0));
                }
            }
            team.problems_solved = solved;
            team.total_time = totalTime;
            team.penalty_time = penaltyTimeTotal;
            team.last_solved_time = lastSolvedTime;

            recomputeFirstSolver(cursor.problemId);
            rankTeams(state.teams);

            const newIndex = state.teams.findIndex(t => t.user_id === team.user_id);
            rankChanged = newIndex !== oldIndex || team.rank !== oldRank;
            if (newIndex < oldIndex) {
                climbingUserId = team.user_id;
            }
        } else {
            if (run.counts_as_attempt) {
                cell.attempts = (cell.attempts ?? 0) + 1;
            }
            cell.pending = Math.max(0, cell.pending - 1);
            if (pendingRuns.length === 0) {
                cell.pending = 0;
            }
        }

        renderAll({ animate: rankChanged, climbingUserId });
    };

    const nextStep = () => {
        if (isRevealing) return;
        const cursor = findNextCursor(state.teams, state.problems);
        if (!cursor) return;

        const team = state.teams[cursor.teamIndex];
        const cell = team.cells?.[String(cursor.problemId)];
        if (!cell || cell.pending <= 0) return;

        const tr = rowMap.get(cursor.userId);
        const td = tr?.querySelector(`td[data-problem-id="${cursor.problemId}"]`);

        if (revealDelayMs > 0 && td) {
            isRevealing = true;
            nextBtn?.setAttribute('aria-busy', 'true');
            td.classList.add('sb-resolver-blinking-cell');
            revealTimer = setTimeout(() => {
                revealTimer = null;
                isRevealing = false;
                nextBtn?.removeAttribute('aria-busy');
                td.classList.remove('sb-resolver-blinking-cell');
                applyReveal();
            }, revealDelayMs);
            return;
        }

        applyReveal();
    };

    const resetSimulation = () => {
        if (revealTimer) {
            clearTimeout(revealTimer);
            revealTimer = null;
        }
        if (climbingTimer) {
            clearTimeout(climbingTimer);
            climbingTimer = null;
        }
        isRevealing = false;
        nextBtn?.removeAttribute('aria-busy');
        state = cloneData(initialData);
        rowMap.clear();
        tbody.innerHTML = '';
        renderAll({ animate: false });
    };

    nextBtn?.addEventListener('click', nextStep);
    resetBtn?.addEventListener('click', resetSimulation);

    const setMaximized = active => {
        doc.body?.classList.toggle('sb-resolver-maximized', active);
        container.classList.toggle('sb-resolver--maximized', active);
        if (maximizeBtn) {
            maximizeBtn.setAttribute('aria-pressed', active ? 'true' : 'false');
            maximizeBtn.textContent = active
                ? (maximizeBtn.dataset.labelOn || 'Restaurar placar')
                : (maximizeBtn.dataset.labelOff || 'Maximizar placar');
        }
    };

    maximizeBtn?.addEventListener('click', () => {
        setMaximized(!doc.body?.classList.contains('sb-resolver-maximized'));
        if (nextBtn && !nextBtn.disabled) {
            nextBtn.focus({ preventScroll: true });
        } else {
            maximizeBtn.blur();
        }
    });

    if (projectorBtn) {
        const setProjector = active => {
            doc.body?.classList.toggle('scoreboard-projector', active);
            projectorBtn.setAttribute('aria-pressed', active ? 'true' : 'false');
            projectorBtn.textContent = active
                ? (projectorBtn.dataset.labelOn || 'Sair do telão')
                : (projectorBtn.dataset.labelOff || 'Modo telão');
        };
        projectorBtn.addEventListener('click', () => {
            setProjector(!doc.body?.classList.contains('scoreboard-projector'));
        });
    }

    doc.addEventListener('keydown', event => {
        const target = event.target;
        const tag = target?.tagName?.toUpperCase();
        if (tag === 'INPUT' || tag === 'SELECT' || tag === 'TEXTAREA') {
            return;
        }

        if (event.key === 'Escape' && doc.body?.classList.contains('sb-resolver-maximized')) {
            setMaximized(false);
            return;
        }

        if (event.key === 'Escape' && doc.body?.classList.contains('scoreboard-projector')) {
            doc.body.classList.remove('scoreboard-projector');
            if (projectorBtn) {
                projectorBtn.setAttribute('aria-pressed', 'false');
                projectorBtn.textContent = projectorBtn.dataset.labelOff || 'Modo telão';
            }
            return;
        }

        if (event.key === 'ArrowRight') {
            event.preventDefault();
            nextStep();
            return;
        }

        if (event.key === ' ' || event.key === 'Enter') {
            if (tag === 'BUTTON' || tag === 'A') {
                return;
            }
            event.preventDefault();
            nextStep();
        }
    });

    renderAll({ animate: false });
}
