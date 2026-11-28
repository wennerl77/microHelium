<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { Bell, CheckCircle2, Volume2, VolumeX, X } from '@lucide/vue';
import { t } from '../i18n.js';

const SOUND_STORAGE_KEY = 'microhelium.staff-sound';
const POLL_INTERVAL_MS = 5000;

const lab = ref(null);
const hasAssignedLab = ref(true);
const isAdmin = ref(false);
const tasks = ref([]);
const pendingCount = ref(0);
const toasts = ref([]);
const dropdownOpen = ref(false);
const soundEnabled = ref(readSoundPreference());
const initialized = ref(false);
const lastSeenTaskId = ref(0);
const completingIds = ref(new Set());

let pollTimer = null;
let inFlight = false;
let stopped = false;

function readSoundPreference() {
    try {
        const stored = localStorage.getItem(SOUND_STORAGE_KEY);
        return stored === null ? true : stored === '1';
    } catch {
        return true;
    }
}

function toggleSound() {
    soundEnabled.value = !soundEnabled.value;
    try {
        localStorage.setItem(SOUND_STORAGE_KEY, soundEnabled.value ? '1' : '0');
    } catch {
        // Ignora falha de storage em modo privado.
    }
    if (soundEnabled.value) {
        playChime();
    }
}

function playChime() {
    if (!soundEnabled.value || typeof window === 'undefined') return;
    const AudioCtx = window.AudioContext || window.webkitAudioContext;
    if (!AudioCtx) return;

    try {
        const ctx = new AudioCtx();
        const playTone = (freq, startAt, duration) => {
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = 'sine';
            osc.frequency.setValueAtTime(freq, startAt);
            gain.gain.setValueAtTime(0.001, startAt);
            gain.gain.exponentialRampToValueAtTime(0.12, startAt + 0.02);
            gain.gain.exponentialRampToValueAtTime(0.001, startAt + duration);
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start(startAt);
            osc.stop(startAt + duration);
        };

        const now = ctx.currentTime;
        playTone(659.25, now, 0.16);
        playTone(880, now + 0.13, 0.24);
    } catch {
        // Navegador pode bloquear áudio antes da primeira interação do usuário.
    }
}

function safeHex(hex) {
    return typeof hex === 'string' && /^#[0-9a-fA-F]{6}$/.test(hex) ? hex : '#079BD0';
}

function formatLocation(task) {
    if (task.lab_number == null) {
        return t('Sem lab definido');
    }
    const labLabel = t('Lab :number', { number: task.lab_number });
    if (task.pc_number != null) {
        return `${labLabel} · PC ${String(task.pc_number).padStart(2, '0')}`;
    }
    return `${labLabel} · ${t('Sem PC')}`;
}

function syncSidebarBadge(count) {
    const badges = document.querySelectorAll('[data-staff-tasks-badge]');
    for (const badge of badges) {
        if (count > 0) {
            badge.textContent = String(count);
            badge.classList.remove('hidden');
        } else {
            badge.textContent = '';
            badge.classList.add('hidden');
        }
    }
}

function dismissToast(taskId) {
    toasts.value = toasts.value.filter(item => item.id !== taskId);
}

async function fetchNotifications() {
    if (inFlight || stopped) return;
    inFlight = true;

    try {
        const response = await fetch('/api/frontend/staff/notifications', {
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        });

        if (response.status === 401 || response.status === 403 || response.redirected) {
            stopped = true;
            if (pollTimer) clearInterval(pollTimer);
            return;
        }

        if (!response.ok) return;
        const json = await response.json();
        const data = json?.data;
        if (!data) return;

        lab.value = data.lab || null;
        hasAssignedLab.value = Boolean(data.has_assigned_lab);
        isAdmin.value = Boolean(data.is_admin);
        tasks.value = Array.isArray(data.tasks) ? data.tasks : [];
        pendingCount.value = Number(data.pending_count || 0);

        syncSidebarBadge(pendingCount.value);

        const latestId = Number(data.latest_task_id || 0);
        if (!initialized.value) {
            initialized.value = true;
            lastSeenTaskId.value = latestId;
            return;
        }

        const newlyArrived = tasks.value.filter(item => Number(item.id) > lastSeenTaskId.value);
        if (newlyArrived.length > 0) {
            lastSeenTaskId.value = Math.max(lastSeenTaskId.value, ...newlyArrived.map(i => Number(i.id)));
            const existingIds = new Set(toasts.value.map(i => i.id));
            for (const item of newlyArrived) {
                if (!existingIds.has(item.id)) {
                    toasts.value.unshift(item);
                }
            }
            toasts.value = toasts.value.slice(0, 5);
            playChime();
        }
    } catch {
        // Falha transitória de rede não derruba o polling.
    } finally {
        inFlight = false;
    }
}

async function completeTask(task) {
    if (!task || completingIds.value.has(task.id)) return;
    completingIds.value.add(task.id);

    try {
        const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
        const response = await fetch(`/api/frontend/staff/tasks/${task.id}/complete`, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrf,
            },
        });

        if (response.ok) {
            dismissToast(task.id);
            tasks.value = tasks.value.filter(item => item.id !== task.id);
            pendingCount.value = Math.max(0, pendingCount.value - 1);
            syncSidebarBadge(pendingCount.value);
        }
    } finally {
        completingIds.value.delete(task.id);
    }
}

const labBadgeLabel = computed(() => {
    if (lab.value) {
        return t('Lab :number', { number: lab.value.lab_number });
    }
    if (isAdmin.value) {
        return t('Todos os labs');
    }
    return t('Sem lab');
});

onMounted(() => {
    fetchNotifications();
    pollTimer = setInterval(fetchNotifications, POLL_INTERVAL_MS);
});

onUnmounted(() => {
    stopped = true;
    if (pollTimer) clearInterval(pollTimer);
});
</script>

<template>
    <div class="relative flex items-center gap-1.5">
        <button
            type="button"
            class="inline-flex items-center gap-2 rounded-lg border border-border px-2.5 py-1.5 text-xs font-medium text-foreground hover:bg-accent transition-colors"
            :aria-expanded="dropdownOpen ? 'true' : 'false'"
            :aria-label="t('Notificações de balões e tarefas')"
            @click="dropdownOpen = !dropdownOpen"
        >
            <Bell class="h-4 w-4 text-primary" aria-hidden="true" />
            <span class="hidden sm:inline font-mono">{{ labBadgeLabel }}</span>
            <span
                v-if="pendingCount > 0"
                class="inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 rounded-full bg-primary text-primary-foreground text-[11px] font-bold"
            >
                {{ pendingCount }}
            </span>
        </button>

        <button
            type="button"
            class="p-1.5 rounded-lg text-muted-foreground hover:bg-accent hover:text-foreground transition-colors"
            :title="soundEnabled ? t('Silenciar alertas de balão') : t('Ativar som nos alertas de balão')"
            :aria-label="soundEnabled ? t('Silenciar alertas de balão') : t('Ativar som nos alertas de balão')"
            @click="toggleSound"
        >
            <Volume2 v-if="soundEnabled" class="h-4 w-4" aria-hidden="true" />
            <VolumeX v-else class="h-4 w-4" aria-hidden="true" />
        </button>

        <!-- Dropdown de entregas pendentes -->
        <div
            v-if="dropdownOpen"
            class="absolute right-0 top-full mt-2 w-80 sm:w-96 rounded-xl border border-border bg-popover text-popover-foreground shadow-xl z-50 overflow-hidden"
        >
            <div class="px-4 py-3 border-b border-border flex items-center justify-between gap-2 bg-muted/40">
                <div>
                    <p class="text-sm font-semibold text-foreground">{{ t('Entregas pendentes') }}</p>
                    <p class="text-xs text-muted-foreground">
                        {{ lab ? `${t('Lab :number', { number: lab.lab_number })} · ${lab.name}` : (isAdmin ? t('Todos os laboratórios') : t('Nenhum laboratório vinculado')) }}
                    </p>
                </div>
                <a href="/staff/tasks" class="text-xs font-medium text-primary hover:underline">{{ t('Ver todas') }}</a>
            </div>

            <div v-if="!hasAssignedLab" class="p-4 text-xs text-warning">
                {{ t('Sua conta ainda não está vinculada a nenhum laboratório. Solicite ao administrador.') }}
            </div>

            <div v-else-if="tasks.length === 0" class="p-4 text-xs text-muted-foreground text-center">
                {{ t('Nenhum balão ou solicitação pendente no momento.') }}
            </div>

            <ul v-else class="max-h-80 overflow-y-auto divide-y divide-border">
                <li v-for="task in tasks" :key="task.id" class="p-3 space-y-1.5 hover:bg-muted/30">
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-center gap-2 min-w-0">
                            <svg v-if="task.is_balloon" viewBox="0 0 24 24" class="h-5 w-5 shrink-0" aria-hidden="true">
                                <path
                                    :fill="safeHex(task.color_hex)"
                                    stroke="currentColor"
                                    stroke-width="1.2"
                                    d="M12 2C8.13 2 5 5.13 5 9c0 3.72 2.9 7.12 6.5 7.9V19l-1.5 2h4l-1.5-2v-2.1C16.1 16.12 19 12.72 19 9c0-3.87-3.13-7-7-7z"
                                />
                            </svg>
                            <div class="min-w-0">
                                <p class="text-xs font-semibold text-foreground truncate">{{ task.description }}</p>
                                <p v-if="task.color_name" class="text-[11px] text-muted-foreground">{{ t('Balão:') }} {{ task.color_name }}</p>
                            </div>
                        </div>
                        <span class="px-2 py-0.5 rounded bg-primary-soft text-primary font-mono text-[11px] font-semibold shrink-0">
                            {{ formatLocation(task) }}
                        </span>
                    </div>

                    <div class="flex items-center justify-between gap-2 text-xs">
                        <span class="text-muted-foreground truncate">
                            {{ task.team_name }} <span v-if="task.team_username" class="font-mono">({{ task.team_username }})</span>
                        </span>
                        <button
                            type="button"
                            class="inline-flex items-center gap-1 px-2 py-1 rounded bg-primary text-primary-foreground text-[11px] font-medium hover:bg-primary-hover shrink-0"
                            :disabled="completingIds.has(task.id)"
                            @click="completeTask(task)"
                        >
                            <CheckCircle2 class="h-3 w-3" aria-hidden="true" />
                            {{ t('Entregue') }}
                        </button>
                    </div>
                </li>
            </ul>
        </div>

        <!-- Toasts flutuantes para novos balões (Teleport para evitar clipping por backdrop-blur do header) -->
        <Teleport to="body">
            <div
                v-if="toasts.length > 0"
                data-staff-toast-stack
                class="fixed bottom-4 right-4 z-50 flex flex-col gap-3 w-80 sm:w-96 max-w-[calc(100vw-2rem)] max-h-[calc(100vh-5rem)] overflow-y-auto"
                aria-live="polite"
            >
                <article
                    v-for="toast in toasts"
                    :key="toast.id"
                    class="rounded-xl border-2 border-primary bg-card text-card-foreground shadow-2xl p-4 space-y-2.5"
                    role="status"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <svg viewBox="0 0 24 24" class="h-7 w-7 shrink-0" aria-hidden="true">
                                <path
                                    :fill="safeHex(toast.color_hex)"
                                    stroke="currentColor"
                                    stroke-width="1.2"
                                    d="M12 2C8.13 2 5 5.13 5 9c0 3.72 2.9 7.12 6.5 7.9V19l-1.5 2h4l-1.5-2v-2.1C16.1 16.12 19 12.72 19 9c0-3.87-3.13-7-7-7z"
                                />
                            </svg>
                            <div class="min-w-0">
                                <p class="text-xs font-bold uppercase tracking-wider text-primary">
                                    {{ toast.is_balloon ? t('Novo balão para entregar!') : t('Nova tarefa de apoio!') }}
                                </p>
                                <p class="text-sm font-semibold text-foreground truncate">{{ toast.description }}</p>
                            </div>
                        </div>
                        <button
                            type="button"
                            class="p-1 text-muted-foreground hover:text-foreground rounded"
                            :aria-label="t('Fechar notificação')"
                            @click="dismissToast(toast.id)"
                        >
                            <X class="h-4 w-4" aria-hidden="true" />
                        </button>
                    </div>

                    <div class="rounded-lg bg-muted/60 px-3 py-2 text-xs space-y-1">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-semibold text-foreground">{{ toast.team_name }}</span>
                            <span class="px-2 py-0.5 rounded bg-primary text-primary-foreground font-mono font-bold">
                                {{ formatLocation(toast) }}
                            </span>
                        </div>
                        <p v-if="toast.color_name" class="text-muted-foreground">
                            {{ t('Cor do balão:') }} <strong class="text-foreground">{{ toast.color_name }}</strong>
                        </p>
                        <p v-if="toast.members?.length" class="text-muted-foreground truncate">
                            {{ t('Alunos:') }} {{ toast.members.join(', ') }}
                        </p>
                    </div>

                    <div class="flex items-center justify-end gap-2">
                        <a href="/staff/tasks" class="px-3 py-1.5 text-xs font-medium rounded-lg border border-border text-foreground hover:bg-accent">
                            {{ t('Abrir Tarefas') }}
                        </a>
                        <button
                            type="button"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg bg-primary text-primary-foreground hover:bg-primary-hover"
                            :disabled="completingIds.has(toast.id)"
                            @click="completeTask(toast)"
                        >
                            <CheckCircle2 class="h-3.5 w-3.5" aria-hidden="true" />
                            {{ t('Marcar entregue') }}
                        </button>
                    </div>
                </article>
            </div>
        </Teleport>
    </div>
</template>
