<template>
    <div ref="root" class="sidebar-contest-clock">
        <span v-if="loading" class="text-sm text-muted-foreground" role="status">{{ t('Carregando competição…') }}</span>
        <span v-else-if="failed && clocks.length === 0" class="text-sm text-muted-foreground">
            {{ t('Estado indisponível. Confirme antes de agir.') }}
            <button type="button" class="text-primary underline" @click="fetchClocks">{{ t('Tentar novamente') }}</button>
        </span>
        <span v-else-if="!selectedContest" class="text-sm text-muted-foreground">{{ t('Sem competição ativa') }}</span>
        <template v-else>
            <p v-if="hasMultiple" class="sidebar-contest-name" :title="selectedContest.name">{{ selectedContest.name }}</p>
            <ContestTimer :contest="selectedContest" controlled />
            <div v-if="hasMultiple" class="sidebar-contest-switcher">
                <button
                    ref="toggleButton"
                    type="button"
                    class="sidebar-contest-toggle"
                    :aria-expanded="isOpen ? 'true' : 'false'"
                    :aria-controls="listId"
                    @click="toggleList"
                >
                    <span aria-hidden="true">{{ isOpen ? '▴' : '▾' }}</span>
                    <span>{{ clocks.length }} {{ t('competições') }}</span>
                </button>
                <ul
                    v-if="isOpen"
                    :id="listId"
                    class="sidebar-contest-list"
                    role="listbox"
                    :aria-label="t('Competições ativas')"
                >
                    <li v-for="item in clocks" :key="item.id" role="none">
                        <button
                            type="button"
                            role="option"
                            class="sidebar-contest-item"
                            :class="{ 'is-selected': item.id === selectedContest.id }"
                            :aria-selected="item.id === selectedContest.id ? 'true' : 'false'"
                            @click="selectContest(item.id)"
                        >
                            <span class="sidebar-contest-item-name">{{ item.name }}</span>
                            <span class="sidebar-contest-item-meta">
                                <span class="sidebar-contest-item-state">{{ itemStateLabel(item) }}</span>
                                <span aria-hidden="true" class="sidebar-contest-item-time tabular-nums">{{ itemFormattedTime(item) }}</span>
                            </span>
                        </button>
                    </li>
                </ul>
            </div>
        </template>
    </div>
</template>

<script>
import ContestTimer from './ContestTimer.vue';
import { t } from '../i18n.js';

const STORAGE_KEY = 'microhelium.sidebar_contest_id';

export function readStoredContestId(storage = typeof localStorage !== 'undefined' ? localStorage : null) {
    try {
        if (!storage) return null;
        const raw = storage.getItem(STORAGE_KEY);
        if (!raw) return null;
        const parsed = Number(raw);
        return Number.isInteger(parsed) && parsed > 0 ? parsed : null;
    } catch {
        return null;
    }
}

export function writeStoredContestId(id, storage = typeof localStorage !== 'undefined' ? localStorage : null) {
    try {
        if (!storage) return;
        storage.setItem(STORAGE_KEY, String(id));
    } catch {
        // Ignora falhas de storage (modo privado ou cota excedida).
    }
}

export function resolveSelectedContest(clocks, preferredId) {
    if (!Array.isArray(clocks) || clocks.length === 0) return null;
    if (preferredId !== null && preferredId !== undefined) {
        const match = clocks.find((item) => item.id === preferredId);
        if (match) return match;
    }
    return clocks[0];
}

export function contestTiming(item, now) {
    const start = Date.parse(item?.start_time);
    const duration = Number(item?.duration ?? 0);
    if (!Number.isFinite(start) || duration <= 0) {
        return { state: 'ended', seconds: 0 };
    }
    const end = item?.end_time ? Date.parse(item.end_time) : start + duration * 60000;
    const elapsed = Math.floor((now - start) / 1000);
    const serverTime = Date.parse(item?.server_time);
    const ended = item?.is_finalized === true
        || (item?.is_running === false && Number.isFinite(serverTime) && serverTime >= start)
        || now >= end;

    if (elapsed < 0) {
        return { state: 'upcoming', seconds: -elapsed };
    }
    if (ended) {
        return { state: 'ended', seconds: 0 };
    }
    return { state: 'running', seconds: Math.max(0, Math.ceil((end - now) / 1000)) };
}

export function formatSeconds(seconds) {
    const safe = Math.max(0, Math.floor(seconds));
    return [Math.floor(safe / 3600), Math.floor((safe % 3600) / 60), safe % 60]
        .map((n) => String(n).padStart(2, '0'))
        .join(':');
}

export default {
    components: { ContestTimer },
    data() {
        return {
            clocks: [],
            selectedId: readStoredContestId(),
            isOpen: false,
            loading: true,
            failed: false,
            now: Date.now(),
            clockOffset: 0,
            timer: null,
            refresh: null,
            request: null,
            listId: 'sidebar-contest-list',
        };
    },
    computed: {
        hasMultiple() {
            return this.clocks.length > 1;
        },
        selectedContest() {
            return resolveSelectedContest(this.clocks, this.selectedId);
        },
    },
    mounted() {
        this.fetchClocks();
        this.timer = setInterval(() => {
            this.now = Date.now() + this.clockOffset;
        }, 1000);
        this.refresh = setInterval(this.fetchClocks, 60000);
        document.addEventListener('click', this.handleDocumentClick);
        document.addEventListener('keydown', this.handleKeydown);
    },
    beforeUnmount() {
        clearInterval(this.timer);
        clearInterval(this.refresh);
        this.request?.abort();
        document.removeEventListener('click', this.handleDocumentClick);
        document.removeEventListener('keydown', this.handleKeydown);
    },
    methods: {
        t,
        async fetchClocks() {
            this.request?.abort();
            const request = new AbortController();
            this.request = request;
            const timeout = setTimeout(() => request.abort(), 10000);
            try {
                const response = await fetch('/api/contest/clocks', {
                    signal: request.signal,
                    headers: { Accept: 'application/json' },
                });
                if (!response.ok) throw new Error(String(response.status));
                const data = await response.json();
                if (request !== this.request) return;
                this.clocks = Array.isArray(data) ? data : [];
                const serverTime = Date.parse(this.clocks[0]?.server_time);
                this.clockOffset = Number.isFinite(serverTime) ? serverTime - Date.now() : 0;
                this.failed = false;

                const resolved = resolveSelectedContest(this.clocks, this.selectedId);
                if (resolved && resolved.id !== this.selectedId) {
                    this.selectedId = resolved.id;
                    writeStoredContestId(resolved.id);
                }
                if (this.clocks.length <= 1) {
                    this.isOpen = false;
                }
            } catch (_) {
                if (request === this.request) {
                    this.failed = true;
                }
            } finally {
                clearTimeout(timeout);
                if (request === this.request) {
                    this.loading = false;
                    this.now = Date.now() + this.clockOffset;
                }
            }
        },
        toggleList() {
            this.isOpen = !this.isOpen;
        },
        closeList({ restoreFocus = false } = {}) {
            if (!this.isOpen) return;
            this.isOpen = false;
            if (restoreFocus) {
                this.$nextTick(() => this.$refs.toggleButton?.focus());
            }
        },
        selectContest(id) {
            this.selectedId = id;
            writeStoredContestId(id);
            this.closeList({ restoreFocus: true });
        },
        handleDocumentClick(event) {
            if (!this.isOpen) return;
            const root = this.$refs.root;
            if (root && !root.contains(event.target)) {
                this.closeList();
            }
        },
        handleKeydown(event) {
            if (event.key === 'Escape' && this.isOpen) {
                this.closeList({ restoreFocus: true });
            }
        },
        itemStateLabel(item) {
            const { state } = contestTiming(item, this.now);
            if (state === 'upcoming') return t('Começa em');
            if (state === 'ended') return t('Encerrada');
            return t('Em andamento');
        },
        itemFormattedTime(item) {
            const { seconds } = contestTiming(item, this.now);
            return formatSeconds(seconds);
        },
    },
};
</script>
