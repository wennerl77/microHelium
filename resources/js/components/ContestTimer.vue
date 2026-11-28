<template>
    <div class="space-y-1">
        <span v-if="loading" class="text-sm text-muted-foreground" role="status">{{ t('Carregando competição…') }}</span>
        <template v-else-if="hasContest">
            <span class="block text-xs font-mono uppercase tracking-wider font-semibold" :class="timerClass">{{ statusLabel }}</span>
            <span role="timer" :aria-label="statusLabel" class="block text-2xl font-mono font-bold tracking-tight tabular-nums" :class="timerClass">{{ formattedTime }}</span>
            <span v-if="frozen && !upcoming" class="inline-block rounded px-2 py-0.5 text-xs font-mono font-semibold bg-warning-soft text-warning">{{ t('Placar congelado') }}</span>
        </template>
        <span v-if="failed" class="text-sm text-muted-foreground">{{ t('Estado indisponível. Confirme antes de agir.') }} <button type="button" @click="fetchContestData" class="text-primary underline">{{ t('Tentar novamente') }}</button></span>
        <span v-else-if="!loading && !hasContest" class="text-sm text-muted-foreground">{{ t('Sem competição ativa') }}</span>
    </div>
</template>
<script>
import { t } from '../i18n.js';

export default {
    props: {
        startTime: { type: String, default: null },
        duration: { type: Number, default: 0 },
        freezeTime: { type: Number, default: 60 },
        contest: { type: Object, default: null },
        controlled: { type: Boolean, default: false },
        reloadOnTransition: { type: Boolean, default: false },
        reloadOnFreeze: { type: Boolean, default: false },
    },
    data() {
        const isControlled = this.controlled || this.contest !== null;
        return {
            now: Date.now(),
            clockOffset: 0,
            timer: null,
            refresh: null,
            reloadTimer: null,
            contestData: isControlled ? this.contest : null,
            loading: !isControlled,
            failed: false,
            request: null,
            reloading: false,
        };
    },
    watch: {
        contest: {
            immediate: true,
            handler(value) {
                if (!this.controlled && value === null) return;
                this.contestData = value;
                const serverTime = Date.parse(value?.server_time);
                this.clockOffset = Number.isFinite(serverTime) ? serverTime - Date.now() : 0;
                this.now = Date.now() + this.clockOffset;
                this.loading = false;
                this.failed = false;
            },
        },
        phase(newPhase, oldPhase) {
            if (!this.reloadOnTransition) return;
            if (oldPhase && newPhase && oldPhase !== newPhase) {
                this.triggerReload();
            }
        },
        frozen(isFrozen, wasFrozen) {
            if (!this.reloadOnFreeze) return;
            if (wasFrozen === false && isFrozen === true) {
                this.triggerReload();
            }
        },
    },
    computed: {
        contestStartTime() { return this.contestData?.start_time ?? this.startTime; },
        contestDuration() { return Number(this.contestData?.duration ?? this.duration); },
        start() { return new Date(this.contestStartTime).getTime(); },
        hasContest() { return Boolean(this.contestStartTime) && Number.isFinite(this.start) && this.contestDuration > 0; },
        end() { return this.contestData?.end_time ? new Date(this.contestData.end_time).getTime() : this.start + this.contestDuration * 60000; },
        elapsed() { return Math.floor((this.now - this.start) / 1000); },
        upcoming() { return this.elapsed < 0; },
        ended() { return this.contestData?.is_finalized === true || (this.contestData?.is_running === false && Date.parse(this.contestData?.server_time) >= this.start) || this.now >= this.end; },
        phase() { return !this.hasContest ? null : this.upcoming ? 'upcoming' : this.ended ? 'ended' : 'live'; },
        frozen() {
            if (this.contestData?.is_unfrozen === true) return false;
            if (typeof this.contestData?.is_frozen === 'boolean') {
                if (this.contestData.is_frozen) return true;
                if (this.contestData?.is_unfrozen !== false) return false;
            }
            if (!this.hasContest || this.upcoming) return false;
            const freezeMinutes = Number(this.contestData?.freeze_time ?? this.freezeTime ?? 0);
            if (!(freezeMinutes > 0)) return false;
            return this.now >= this.end - freezeMinutes * 60000;
        },
        remainingSeconds() { return this.ended ? 0 : this.upcoming ? -this.elapsed : Math.max(0, Math.ceil((this.end - this.now) / 1000)); },
        statusLabel() { return this.contestData?.is_finalized ? t('Competição finalizada') : this.upcoming ? t('Começa em') : this.ended ? t('Competição encerrada') : t('Tempo restante'); },
        timerClass() { return this.ended || this.upcoming ? 'text-muted-foreground' : this.remainingSeconds <= 300 ? 'text-destructive' : this.remainingSeconds <= 900 ? 'text-warning' : 'text-primary'; },
        formattedTime() {
            const seconds = this.remainingSeconds;
            return [Math.floor(seconds / 3600), Math.floor(seconds % 3600 / 60), seconds % 60].map(n => String(n).padStart(2, '0')).join(':');
        },
    },
    mounted() {
        const shouldPoll = (!this.controlled && this.contest === null) || this.reloadOnTransition || this.reloadOnFreeze;
        if (!this.controlled && this.contest === null) {
            this.fetchContestData();
        }
        if (shouldPoll) {
            const jitterMs = Math.floor(Math.random() * 5000);
            this.refresh = setInterval(this.fetchContestData, 60000 + jitterMs);
        }
        this.timer = setInterval(() => { this.now = Date.now() + this.clockOffset; }, 1000);
    },
    beforeUnmount() { clearInterval(this.timer); clearInterval(this.refresh); clearTimeout(this.reloadTimer); this.request?.abort(); },
    methods: {
        t,
        performReload() {
            if (typeof window !== 'undefined' && window.location && typeof window.location.reload === 'function') {
                window.location.reload();
            }
        },
        triggerReload() {
            if (this.reloading) return;
            this.reloading = true;
            const jitterMs = 150 + Math.floor(Math.random() * 1050);
            this.reloadTimer = setTimeout(async () => {
                if (this.reloadOnTransition && this.phase === 'live') {
                    try {
                        const response = await fetch('/api/contest/current', { headers: { Accept: 'application/json' } });
                        if (response.ok) {
                            const data = await response.json();
                            if (data?.is_running === false && Date.parse(data?.server_time) < Date.parse(data?.start_time)) {
                                this.contestData = data;
                                const serverTime = Date.parse(data?.server_time);
                                this.clockOffset = Number.isFinite(serverTime) ? serverTime - Date.now() : 0;
                                this.now = Date.now() + this.clockOffset;
                                this.reloading = false;
                                return;
                            }
                        }
                    } catch {
                        // Fall through to reload on transient network failure.
                    }
                }
                this.performReload();
            }, jitterMs);
        },
        async fetchContestData() {
            this.request?.abort();
            const request = new AbortController();
            this.request = request;
            const timeout = setTimeout(() => request.abort(), 10000);
            try {
                const response = await fetch('/api/contest/current', { signal: request.signal, headers: { Accept: 'application/json' } });
                if (!response.ok) throw new Error(String(response.status));
                const data = await response.json();
                if (request !== this.request) return;
                this.contestData = data?.start_time ? data : null;
                const serverTime = Date.parse(data?.server_time);
                this.clockOffset = Number.isFinite(serverTime) ? serverTime - Date.now() : 0;
                this.failed = false;
            } catch (_) { if (request === this.request) { this.failed = true; this.contestData = null; } }
            finally { clearTimeout(timeout); if (request === this.request) { this.loading = false; this.now = Date.now() + this.clockOffset; } }
        },
    },
};
</script>
