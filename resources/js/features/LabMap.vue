<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { ArrowRightLeft, FileDown, Monitor, Plus, Save, Search, Users, X } from '@lucide/vue';
import { request } from './api.js';
import { t } from '../i18n.js';

const GRID_COLS_CLASS = {
    2: 'grid-cols-2',
    3: 'grid-cols-2 sm:grid-cols-3',
    4: 'grid-cols-2 sm:grid-cols-4',
    5: 'grid-cols-2 sm:grid-cols-3 md:grid-cols-5',
    6: 'grid-cols-2 sm:grid-cols-3 md:grid-cols-6',
    7: 'grid-cols-2 sm:grid-cols-4 md:grid-cols-7',
    8: 'grid-cols-2 sm:grid-cols-4 md:grid-cols-8',
    9: 'grid-cols-3 sm:grid-cols-5 md:grid-cols-9',
    10: 'grid-cols-2 sm:grid-cols-5 md:grid-cols-10',
    11: 'grid-cols-3 sm:grid-cols-6 md:grid-cols-11',
    12: 'grid-cols-3 sm:grid-cols-6 md:grid-cols-12',
};

const loading = ref(false);
const saving = ref(false);
const error = ref('');
const notice = ref('');

const contests = ref([]);
const contestId = ref('');
const sites = ref([]);
const siteId = ref('');
const labs = ref([]);
const unassignedTeams = ref([]);
const staffUsers = ref([]);

const searchQuery = ref('');
const draggedTeam = ref(null);
const dragOverTarget = ref(null);

// Formulários de configuração por Lab
const labForms = reactive({});

// Modal de alocação / movimentação
const dialogOpen = ref(false);
const dialogMode = ref('assign-to-slot'); // 'assign-to-slot' | 'move-team'
const dialogTeamId = ref('');
const dialogLabId = ref('');
const dialogPcNumber = ref('');

function syncLabForms(labList) {
    for (const lab of labList) {
        labForms[lab.id] = {
            name: lab.name,
            pc_count: lab.pc_count,
            grid_columns: lab.grid_columns,
            staff_id: lab.staff_id ? String(lab.staff_id) : '',
        };
    }
}

function errorMessageFrom(err, fallback) {
    if (err?.errors && typeof err.errors === 'object') {
        const list = Object.values(err.errors).flat().filter(Boolean);
        if (list.length > 0) return list.join(' ');
    }
    return err?.message || fallback;
}

async function loadMap(params = {}) {
    loading.value = true;
    error.value = '';
    try {
        const query = new URLSearchParams();
        const nextContest = params.contest_id ?? contestId.value;
        const nextSite = params.site_id ?? siteId.value;
        if (nextContest) query.set('contest_id', String(nextContest));
        if (nextSite) query.set('site_id', String(nextSite));
        const qs = query.toString();
        const data = await request(`/api/frontend/labs${qs ? `?${qs}` : ''}`);
        contests.value = data.contests || [];
        contestId.value = data.contest_id ? String(data.contest_id) : '';
        sites.value = data.sites || [];
        siteId.value = data.site_id ? String(data.site_id) : '';
        labs.value = data.labs || [];
        unassignedTeams.value = data.unassigned_teams || [];
        staffUsers.value = data.staff_users || [];
        syncLabForms(labs.value);
    } catch (err) {
        error.value = errorMessageFrom(err, t('Não foi possível carregar o mapa dos laboratórios.'));
    } finally {
        loading.value = false;
    }
}

function onContestChange() {
    siteId.value = '';
    loadMap({ contest_id: contestId.value, site_id: '' });
}

function onSiteChange() {
    loadMap({ contest_id: contestId.value, site_id: siteId.value });
}

function gridClassFor(columns) {
    const n = Number(columns);
    return GRID_COLS_CLASS[n] || GRID_COLS_CLASS[5];
}

function matchesSearch(team) {
    const q = searchQuery.value.trim().toLowerCase();
    if (!q) return true;
    const fields = [
        team.fullname,
        team.username,
        team.school_name,
        team.pc_number != null ? `pc ${team.pc_number}` : '',
        team.pc_number != null ? String(team.pc_number) : '',
        ...(team.members || []).flatMap(m => [m.name, m.academic_registry]),
    ];
    return fields.some(val => val && String(val).toLowerCase().includes(q));
}

const isSearching = computed(() => searchQuery.value.trim() !== '');

const filteredUnassigned = computed(() => unassignedTeams.value.filter(matchesSearch));

const totalTeamsCount = computed(() => {
    const assignedCount = labs.value.reduce((acc, lab) => acc + (lab.assignments?.length || 0), 0);
    return assignedCount + unassignedTeams.value.length;
});

const assignedTeamsCount = computed(() => totalTeamsCount.value - unassignedTeams.value.length);

const allTeamsInSite = computed(() => {
    const assigned = labs.value.flatMap(lab => lab.assignments || []);
    return [...unassignedTeams.value, ...assigned];
});

function pcsForLab(lab) {
    const byPc = new Map();
    for (const item of lab.assignments || []) {
        if (item.pc_number != null) {
            byPc.set(Number(item.pc_number), item);
        }
    }
    const slots = [];
    const total = Math.max(1, Number(lab.pc_count || 20));
    for (let pc = 1; pc <= total; pc++) {
        slots.push({
            pc_number: pc,
            occupant: byPc.get(pc) || null,
        });
    }
    return slots;
}

function unnumberedForLab(lab) {
    return (lab.assignments || []).filter(item => item.pc_number == null);
}

function staffOptionDisabled(staff, lab) {
    return staff.assigned_lab_id != null && Number(staff.assigned_lab_id) !== Number(lab.id);
}

async function saveLabConfig(lab) {
    const form = labForms[lab.id];
    if (!form) return;
    saving.value = true;
    error.value = '';
    notice.value = '';
    try {
        await request(`/api/frontend/labs/${lab.id}`, {
            method: 'PUT',
            body: {
                name: form.name,
                pc_count: Number(form.pc_count),
                grid_columns: Number(form.grid_columns),
                staff_id: form.staff_id ? Number(form.staff_id) : null,
            },
        });
        notice.value = t('Configuração do Lab :number salva.', { number: lab.lab_number });
        await loadMap();
    } catch (err) {
        error.value = errorMessageFrom(err, t('Não foi possível salvar a configuração do laboratório.'));
    } finally {
        saving.value = false;
    }
}

async function assignTeamTo(userId, labId, pcNumber = null) {
    if (!siteId.value || !userId || !labId) return;
    saving.value = true;
    error.value = '';
    notice.value = '';
    try {
        await request('/api/frontend/labs/assignments', {
            method: 'POST',
            body: {
                site_id: Number(siteId.value),
                lab_id: Number(labId),
                user_id: Number(userId),
                pc_number: pcNumber !== null && pcNumber !== '' ? Number(pcNumber) : null,
            },
        });
        notice.value = t('Alocação atualizada com sucesso.');
        dialogOpen.value = false;
        await loadMap();
    } catch (err) {
        error.value = errorMessageFrom(err, t('Não foi possível alocar a equipe.'));
    } finally {
        saving.value = false;
    }
}

async function unassignTeam(userId) {
    if (!siteId.value || !userId) return;
    saving.value = true;
    error.value = '';
    notice.value = '';
    try {
        await request(`/api/frontend/labs/assignments/${userId}`, {
            method: 'DELETE',
            body: {
                site_id: Number(siteId.value),
            },
        });
        notice.value = t('Equipe removida do laboratório.');
        await loadMap();
    } catch (err) {
        error.value = errorMessageFrom(err, t('Não foi possível remover a alocação da equipe.'));
    } finally {
        saving.value = false;
    }
}

function openAssignToSlot(labId, pcNumber = null) {
    dialogMode.value = 'assign-to-slot';
    dialogLabId.value = String(labId);
    dialogPcNumber.value = pcNumber != null ? String(pcNumber) : '';
    const firstAvailable = unassignedTeams.value[0]?.user_id ?? allTeamsInSite.value[0]?.user_id ?? '';
    dialogTeamId.value = firstAvailable ? String(firstAvailable) : '';
    dialogOpen.value = true;
}

function openMoveTeam(team, currentLabId, currentPcNumber = null) {
    dialogMode.value = 'move-team';
    dialogTeamId.value = String(team.user_id);
    dialogLabId.value = String(currentLabId || labs.value[0]?.id || '');
    dialogPcNumber.value = currentPcNumber != null ? String(currentPcNumber) : '';
    dialogOpen.value = true;
}

function submitDialog() {
    assignTeamTo(
        Number(dialogTeamId.value),
        Number(dialogLabId.value),
        dialogPcNumber.value !== '' ? Number(dialogPcNumber.value) : null
    );
}

const dialogSelectedLab = computed(() => labs.value.find(l => Number(l.id) === Number(dialogLabId.value)) || null);

const dialogAvailablePcs = computed(() => {
    const lab = dialogSelectedLab.value;
    if (!lab) return [];
    const occupied = new Map();
    for (const item of lab.assignments || []) {
        if (item.pc_number != null && Number(item.user_id) !== Number(dialogTeamId.value)) {
            occupied.set(Number(item.pc_number), item.fullname || item.username);
        }
    }
    const options = [];
    for (let pc = 1; pc <= Number(lab.pc_count || 20); pc++) {
        options.push({
            pc,
            occupiedBy: occupied.get(pc) || null,
        });
    }
    return options;
});

// Drag and drop
function startDrag(team) {
    draggedTeam.value = team;
}

function endDrag() {
    draggedTeam.value = null;
    dragOverTarget.value = null;
}

function dropOnPc(labId, pcNumber) {
    const team = draggedTeam.value;
    draggedTeam.value = null;
    dragOverTarget.value = null;
    if (!team) return;
    assignTeamTo(team.user_id, labId, pcNumber);
}

function dropOnLabUnnumbered(labId) {
    const team = draggedTeam.value;
    draggedTeam.value = null;
    dragOverTarget.value = null;
    if (!team) return;
    assignTeamTo(team.user_id, labId, null);
}

function padPc(n) {
    return String(n).padStart(2, '0');
}

onMounted(() => {
    loadMap();
});
</script>

<template>
    <div class="space-y-6">
        <!-- Barra superior: seleção de prova/site e busca por aluno/equipe -->
        <section class="bg-card rounded-xl border border-border p-4 sm:p-5 shadow-sm space-y-4">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div class="flex flex-wrap items-end gap-3">
                    <div>
                        <label for="lab-map-contest" class="block text-xs font-semibold uppercase tracking-wider text-muted-foreground mb-1">
                            {{ t('Competição') }}
                        </label>
                        <select
                            id="lab-map-contest"
                            v-model="contestId"
                            name="contest_id"
                            class="px-3 py-2 bg-background border border-border rounded-lg text-sm text-foreground"
                            @change="onContestChange"
                        >
                            <option v-if="contests.length === 0" value="">{{ t('Nenhuma competição') }}</option>
                            <option v-for="c in contests" :key="c.id" :value="String(c.id)">
                                {{ c.name }}{{ c.is_active ? ` (${t('Ativa')})` : '' }}
                            </option>
                        </select>
                    </div>

                    <div v-if="sites.length > 1">
                        <label for="lab-map-site" class="block text-xs font-semibold uppercase tracking-wider text-muted-foreground mb-1">
                            {{ t('Site') }}
                        </label>
                        <select
                            id="lab-map-site"
                            v-model="siteId"
                            name="site_id"
                            class="px-3 py-2 bg-background border border-border rounded-lg text-sm text-foreground"
                            @change="onSiteChange"
                        >
                            <option v-for="s in sites" :key="s.id" :value="String(s.id)">{{ s.name }}</option>
                        </select>
                    </div>
                </div>

                <div class="flex-1 min-w-[220px] max-w-md">
                    <label for="lab-map-search" class="block text-xs font-semibold uppercase tracking-wider text-muted-foreground mb-1">
                        {{ t('Localizar aluno, equipe ou PC') }}
                    </label>
                    <div class="relative">
                        <Search class="h-4 w-4 text-muted-foreground absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true" />
                        <input
                            id="lab-map-search"
                            v-model="searchQuery"
                            type="search"
                            name="q"
                            :placeholder="t('Nome do aluno, equipe, login ou nº do PC…')"
                            class="w-full pl-9 pr-3 py-2 bg-background border border-border rounded-lg text-sm text-foreground"
                        >
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-3 text-sm">
                    <span class="px-3 py-1.5 rounded-lg bg-muted text-foreground font-medium">
                        {{ t('Alocadas:') }} <span class="font-mono font-semibold">{{ assignedTeamsCount }}/{{ totalTeamsCount }}</span>
                    </span>
                    <a
                        v-if="siteId"
                        :href="`/backend/lab-map/export-pdf?site_id=${siteId}`"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-primary text-primary-foreground font-medium hover:bg-primary-hover transition-colors"
                    >
                        <FileDown class="h-4 w-4" aria-hidden="true" />
                        {{ t('Exportar PDF') }}
                    </a>
                </div>
            </div>

            <div v-if="error" role="alert" class="p-3 rounded-lg border border-destructive/40 bg-destructive-soft text-destructive text-sm flex items-center justify-between gap-2">
                <span>{{ error }}</span>
                <button type="button" class="text-xs font-medium underline" @click="error = ''">{{ t('Fechar') }}</button>
            </div>
            <div v-if="notice" role="status" class="p-3 rounded-lg border border-success/40 bg-success-soft text-success text-sm flex items-center justify-between gap-2">
                <span>{{ notice }}</span>
                <button type="button" class="text-xs font-medium underline" @click="notice = ''">{{ t('Fechar') }}</button>
            </div>
        </section>

        <div v-if="!loading && labs.length === 0" class="bg-card rounded-xl border border-border p-8 text-center text-muted-foreground">
            {{ t('Crie uma competição com pelo menos um site para mapear os laboratórios.') }}
        </div>

        <div v-else class="grid gap-6 lg:grid-cols-[300px_1fr] items-start">
            <!-- Barra lateral: Equipes sem Lab -->
            <aside class="bg-card rounded-xl border border-border shadow-sm p-4 space-y-3 lg:sticky lg:top-20">
                <div class="flex items-center justify-between gap-2 border-b border-border pb-3">
                    <div class="flex items-center gap-2">
                        <Users class="h-4 w-4 text-primary" aria-hidden="true" />
                        <h2 class="text-sm font-semibold text-foreground">{{ t('Equipes sem Lab') }}</h2>
                    </div>
                    <span class="px-2 py-0.5 text-xs font-mono font-semibold rounded-full bg-muted text-foreground">
                        {{ filteredUnassigned.length }}
                    </span>
                </div>

                <p class="text-xs text-muted-foreground">
                    {{ t('Arraste uma equipe para um PC ou para a área "Sem PC" de um laboratório, ou clique em Alocar.') }}
                </p>

                <div v-if="filteredUnassigned.length === 0" class="py-6 text-center text-xs text-muted-foreground border border-dashed border-border rounded-lg">
                    {{ unassignedTeams.length === 0 ? t('Todas as equipes deste site já estão alocadas.') : t('Nenhuma equipe sem lab corresponde à busca.') }}
                </div>

                <div v-else class="space-y-2 max-h-[65vh] overflow-y-auto pr-1">
                    <article
                        v-for="team in filteredUnassigned"
                        :key="team.user_id"
                        draggable="true"
                        class="p-3 rounded-lg border border-border bg-background hover:border-primary/60 cursor-grab active:cursor-grabbing transition-colors space-y-1.5"
                        @dragstart="startDrag(team)"
                        @dragend="endDrag"
                    >
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-foreground truncate">{{ team.fullname }}</p>
                                <p class="text-xs font-mono text-muted-foreground truncate">{{ team.username }}</p>
                            </div>
                            <button
                                type="button"
                                class="px-2 py-1 text-xs font-medium rounded bg-primary text-primary-foreground hover:bg-primary-hover shrink-0"
                                @click="openMoveTeam(team, labs[0]?.id, null)"
                            >
                                {{ t('Alocar') }}
                            </button>
                        </div>
                        <p v-if="team.school_name" class="text-xs text-muted-foreground truncate">{{ team.school_name }}</p>
                        <ul v-if="team.members?.length" class="text-xs text-muted-foreground space-y-0.5 pt-1 border-t border-border/60">
                            <li v-for="(member, idx) in team.members" :key="idx" class="truncate">• {{ member.name }}</li>
                        </ul>
                    </article>
                </div>
            </aside>

            <!-- Mapa Visual dos 3 Laboratórios -->
            <div class="space-y-6">
                <section
                    v-for="lab in labs"
                    :key="lab.id"
                    class="bg-card rounded-xl border border-border shadow-sm overflow-hidden"
                    :data-lab-number="lab.lab_number"
                >
                    <!-- Cabeçalho e Configurações do Lab -->
                    <div class="p-4 sm:p-5 border-b border-border bg-muted/30 space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <span class="inline-flex items-center justify-center px-3 py-1 rounded-lg bg-primary text-primary-foreground font-mono text-sm font-bold">
                                    {{ t('Lab :number', { number: lab.lab_number }) }}
                                </span>
                                <div>
                                    <h3 class="text-base font-semibold text-foreground">{{ lab.name }}</h3>
                                    <p class="text-xs text-muted-foreground">
                                        {{ t(':count equipe(s) alocada(s)', { count: lab.assignments?.length || 0 }) }}
                                        <span v-if="lab.staff"> · {{ t('Staff: :name', { name: lab.staff.fullname || lab.staff.username }) }}</span>
                                        <span v-else class="text-warning"> · {{ t('Sem staff vinculado') }}</span>
                                    </p>
                                </div>
                            </div>

                            <button
                                type="button"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium rounded-lg border border-border bg-background text-foreground hover:bg-accent transition-colors"
                                @click="openAssignToSlot(lab.id, null)"
                            >
                                <Plus class="h-3.5 w-3.5" aria-hidden="true" />
                                {{ t('Adicionar equipe') }}
                            </button>
                        </div>

                        <!-- Formulário de configuração do Lab (Nome, Staff exclusivo, PCs, Colunas) -->
                        <form
                            v-if="labForms[lab.id]"
                            class="grid gap-3 sm:grid-cols-2 lg:grid-cols-[1.2fr_1.4fr_90px_90px_auto] items-end"
                            @submit.prevent="saveLabConfig(lab)"
                        >
                            <div>
                                <label :for="`lab-name-${lab.id}`" class="block text-xs font-medium text-muted-foreground mb-1">{{ t('Nome do Lab') }}</label>
                                <input
                                    :id="`lab-name-${lab.id}`"
                                    v-model="labForms[lab.id].name"
                                    type="text"
                                    maxlength="100"
                                    required
                                    class="w-full px-2.5 py-1.5 bg-background border border-border rounded-lg text-sm text-foreground"
                                >
                            </div>

                            <div>
                                <label :for="`lab-staff-${lab.id}`" class="block text-xs font-medium text-muted-foreground mb-1">{{ t('Staff responsável (exclusivo)') }}</label>
                                <select
                                    :id="`lab-staff-${lab.id}`"
                                    v-model="labForms[lab.id].staff_id"
                                    class="w-full px-2.5 py-1.5 bg-background border border-border rounded-lg text-sm text-foreground"
                                >
                                    <option value="">{{ t('Nenhum staff selecionado') }}</option>
                                    <option
                                        v-for="staff in staffUsers"
                                        :key="staff.user_id"
                                        :value="String(staff.user_id)"
                                        :disabled="staffOptionDisabled(staff, lab)"
                                    >
                                        {{ staff.fullname || staff.username }} ({{ staff.username }})
                                        {{ staffOptionDisabled(staff, lab) ? `— ${t('Em uso no Lab :number', { number: staff.assigned_lab_number })}` : '' }}
                                    </option>
                                </select>
                            </div>

                            <div>
                                <label :for="`lab-pcs-${lab.id}`" class="block text-xs font-medium text-muted-foreground mb-1">{{ t('Qtd. PCs') }}</label>
                                <input
                                    :id="`lab-pcs-${lab.id}`"
                                    v-model.number="labForms[lab.id].pc_count"
                                    type="number"
                                    min="1"
                                    max="200"
                                    required
                                    class="w-full px-2.5 py-1.5 bg-background border border-border rounded-lg text-sm text-foreground font-mono"
                                >
                            </div>

                            <div>
                                <label :for="`lab-cols-${lab.id}`" class="block text-xs font-medium text-muted-foreground mb-1">{{ t('Colunas') }}</label>
                                <input
                                    :id="`lab-cols-${lab.id}`"
                                    v-model.number="labForms[lab.id].grid_columns"
                                    type="number"
                                    min="2"
                                    max="12"
                                    required
                                    class="w-full px-2.5 py-1.5 bg-background border border-border rounded-lg text-sm text-foreground font-mono"
                                >
                            </div>

                            <button
                                type="submit"
                                :disabled="saving"
                                class="inline-flex items-center justify-center gap-1.5 px-3 py-1.5 bg-primary text-primary-foreground rounded-lg text-sm font-medium hover:bg-primary-hover transition-colors disabled:opacity-50"
                            >
                                <Save class="h-4 w-4" aria-hidden="true" />
                                {{ t('Salvar') }}
                            </button>
                        </form>
                    </div>

                    <!-- Grade Visual do Mapa de PCs -->
                    <div class="p-4 sm:p-5 space-y-5">
                        <div class="grid gap-3" :class="gridClassFor(lab.grid_columns)">
                            <div
                                v-for="slot in pcsForLab(lab)"
                                :key="`${lab.id}-pc-${slot.pc_number}`"
                                class="rounded-lg border p-2.5 min-h-[104px] flex flex-col justify-between transition-all"
                                :class="[
                                    slot.occupant
                                        ? 'bg-background border-border shadow-xs'
                                        : 'bg-muted/20 border-dashed border-border hover:border-primary/60',
                                    dragOverTarget === `${lab.id}-pc-${slot.pc_number}` ? 'ring-2 ring-primary bg-primary-soft/30' : '',
                                    isSearching && slot.occupant && matchesSearch(slot.occupant) ? 'ring-2 ring-primary border-primary' : '',
                                    isSearching && slot.occupant && !matchesSearch(slot.occupant) ? 'opacity-40' : '',
                                ]"
                                @dragover.prevent="dragOverTarget = `${lab.id}-pc-${slot.pc_number}`"
                                @dragleave="dragOverTarget = null"
                                @drop.prevent="dropOnPc(lab.id, slot.pc_number)"
                            >
                                <div class="flex items-center justify-between gap-1">
                                    <span class="inline-flex items-center gap-1 text-xs font-mono font-bold text-foreground">
                                        <Monitor class="h-3.5 w-3.5 text-primary" aria-hidden="true" />
                                        PC {{ padPc(slot.pc_number) }}
                                    </span>
                                    <button
                                        v-if="slot.occupant"
                                        type="button"
                                        :title="t('Remover equipe do laboratório')"
                                        class="p-1 text-muted-foreground hover:text-destructive rounded"
                                        @click="unassignTeam(slot.occupant.user_id)"
                                    >
                                        <X class="h-3.5 w-3.5" aria-hidden="true" />
                                    </button>
                                </div>

                                <template v-if="slot.occupant">
                                    <div
                                        draggable="true"
                                        class="mt-1.5 cursor-grab active:cursor-grabbing space-y-1"
                                        @dragstart="startDrag(slot.occupant)"
                                        @dragend="endDrag"
                                    >
                                        <p class="text-xs font-semibold text-foreground leading-tight break-words">
                                            {{ slot.occupant.fullname }}
                                        </p>
                                        <p class="text-[11px] font-mono text-muted-foreground truncate">
                                            {{ slot.occupant.username }}
                                        </p>
                                        <p v-if="slot.occupant.members?.length" class="text-[11px] text-muted-foreground line-clamp-2">
                                            {{ slot.occupant.members.map(m => m.name).join(', ') }}
                                        </p>
                                    </div>
                                    <div class="mt-2 pt-1.5 border-t border-border/60 flex justify-end">
                                        <button
                                            type="button"
                                            class="inline-flex items-center gap-1 text-[11px] font-medium text-primary hover:underline"
                                            @click="openMoveTeam(slot.occupant, lab.id, slot.pc_number)"
                                        >
                                            <ArrowRightLeft class="h-3 w-3" aria-hidden="true" />
                                            {{ t('Mover') }}
                                        </button>
                                    </div>
                                </template>

                                <template v-else>
                                    <button
                                        type="button"
                                        class="mt-2 w-full py-2 rounded border border-dashed border-border/80 text-xs text-muted-foreground hover:text-primary hover:border-primary transition-colors"
                                        @click="openAssignToSlot(lab.id, slot.pc_number)"
                                    >
                                        + {{ t('Alocar aqui') }}
                                    </button>
                                </template>
                            </div>
                        </div>

                        <!-- Área para equipes no Lab sem PC especificado -->
                        <div
                            class="rounded-lg border border-dashed p-3 transition-colors"
                            :class="dragOverTarget === `${lab.id}-unnumbered` ? 'border-primary bg-primary-soft/20' : 'border-border bg-muted/20'"
                            @dragover.prevent="dragOverTarget = `${lab.id}-unnumbered`"
                            @dragleave="dragOverTarget = null"
                            @drop.prevent="dropOnLabUnnumbered(lab.id)"
                        >
                            <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                                <span class="text-xs font-semibold uppercase tracking-wider text-muted-foreground">
                                    {{ t('Equipes neste Lab sem PC especificado') }} ({{ unnumberedForLab(lab).length }})
                                </span>
                                <button
                                    type="button"
                                    class="text-xs font-medium text-primary hover:underline"
                                    @click="openAssignToSlot(lab.id, null)"
                                >
                                    + {{ t('Adicionar sem PC') }}
                                </button>
                            </div>

                            <p v-if="unnumberedForLab(lab).length === 0" class="text-xs text-muted-foreground">
                                {{ t('Arraste uma equipe para cá caso ainda não tenha um PC numerado definido.') }}
                            </p>

                            <div v-else class="flex flex-wrap gap-2">
                                <div
                                    v-for="item in unnumberedForLab(lab)"
                                    :key="item.user_id"
                                    draggable="true"
                                    class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg border border-border bg-background text-xs cursor-grab active:cursor-grabbing"
                                    :class="[
                                        isSearching && matchesSearch(item) ? 'ring-2 ring-primary border-primary' : '',
                                        isSearching && !matchesSearch(item) ? 'opacity-40' : '',
                                    ]"
                                    @dragstart="startDrag(item)"
                                    @dragend="endDrag"
                                >
                                    <div>
                                        <span class="font-semibold text-foreground">{{ item.fullname }}</span>
                                        <span class="font-mono text-muted-foreground ml-1.5">{{ item.username }}</span>
                                        <span v-if="item.members?.length" class="text-muted-foreground ml-1.5">
                                            ({{ item.members.map(m => m.name).join(', ') }})
                                        </span>
                                    </div>
                                    <button
                                        type="button"
                                        class="text-primary hover:underline font-medium"
                                        @click="openMoveTeam(item, lab.id, null)"
                                    >
                                        {{ t('Definir PC / Mover') }}
                                    </button>
                                    <button
                                        type="button"
                                        :title="t('Remover equipe do laboratório')"
                                        class="text-muted-foreground hover:text-destructive"
                                        @click="unassignTeam(item.user_id)"
                                    >
                                        <X class="h-3.5 w-3.5" aria-hidden="true" />
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </div>

        <!-- Diálogo acessível para alocar ou mover equipe -->
        <div v-if="dialogOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-xs">
            <div class="bg-card rounded-xl border border-border shadow-xl w-full max-w-md overflow-hidden" role="dialog" aria-modal="true">
                <div class="flex items-center justify-between gap-3 p-5 border-b border-border">
                    <h3 class="text-base font-semibold text-foreground">
                        {{ dialogMode === 'move-team' ? t('Mover equipe de laboratório / PC') : t('Alocar equipe no laboratório') }}
                    </h3>
                    <button type="button" class="p-1.5 rounded-lg hover:bg-muted" :aria-label="t('Fechar')" @click="dialogOpen = false">
                        <X class="h-4 w-4" aria-hidden="true" />
                    </button>
                </div>

                <form class="p-5 space-y-4" @submit.prevent="submitDialog">
                    <div>
                        <label for="dialog-team" class="block text-sm font-medium text-foreground mb-1">{{ t('Equipe') }}</label>
                        <select
                            id="dialog-team"
                            v-model="dialogTeamId"
                            required
                            :disabled="dialogMode === 'move-team'"
                            class="w-full px-3 py-2 bg-background border border-border rounded-lg text-sm text-foreground disabled:opacity-75"
                        >
                            <option value="">{{ t('Selecione uma equipe') }}</option>
                            <option v-for="team in allTeamsInSite" :key="team.user_id" :value="String(team.user_id)">
                                {{ team.fullname }} ({{ team.username }})
                            </option>
                        </select>
                    </div>

                    <div>
                        <label for="dialog-lab" class="block text-sm font-medium text-foreground mb-1">{{ t('Laboratório') }}</label>
                        <select
                            id="dialog-lab"
                            v-model="dialogLabId"
                            required
                            class="w-full px-3 py-2 bg-background border border-border rounded-lg text-sm text-foreground"
                        >
                            <option v-for="lab in labs" :key="lab.id" :value="String(lab.id)">
                                {{ t('Lab :number', { number: lab.lab_number }) }} — {{ lab.name }}
                            </option>
                        </select>
                    </div>

                    <div>
                        <label for="dialog-pc" class="block text-sm font-medium text-foreground mb-1">{{ t('PC numerado (opcional)') }}</label>
                        <select
                            id="dialog-pc"
                            v-model="dialogPcNumber"
                            class="w-full px-3 py-2 bg-background border border-border rounded-lg text-sm text-foreground"
                        >
                            <option value="">{{ t('Sem PC especificado') }}</option>
                            <option
                                v-for="opt in dialogAvailablePcs"
                                :key="opt.pc"
                                :value="String(opt.pc)"
                                :disabled="Boolean(opt.occupiedBy)"
                            >
                                PC {{ padPc(opt.pc) }}{{ opt.occupiedBy ? ` — ${t('Ocupado por :name', { name: opt.occupiedBy })}` : '' }}
                            </option>
                        </select>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button type="button" class="px-4 py-2 text-sm rounded-lg border border-border text-foreground hover:bg-muted" @click="dialogOpen = false">
                            {{ t('Cancelar') }}
                        </button>
                        <button type="submit" :disabled="saving || !dialogTeamId || !dialogLabId" class="px-4 py-2 text-sm font-medium rounded-lg bg-primary text-primary-foreground hover:bg-primary-hover disabled:opacity-50">
                            {{ t('Confirmar') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>
