<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed, onMounted, onUnmounted, reactive, ref } from 'vue';
import { index as simulationsIndex, show as simulationsShow } from '@/actions/App/Http/Controllers/SimulationController';
import { upsert as evaluationsUpsert } from '@/actions/App/Http/Controllers/EvaluationController';
import { exportMethod as reportExport } from '@/actions/App/Http/Controllers/ReportController';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Simulados', href: simulationsIndex.url() },
            { title: 'Avaliação', href: '#' },
        ],
    },
});

interface EvaluationData {
    value: number;
    observation: string | null;
}

interface SubItemData {
    id: number;
    description: string;
    max_score: number;
    order: number;
    evaluation: EvaluationData | null;
}

interface AspectData {
    id: number;
    name: string;
    type: 'medido' | 'julgamento';
    order: number;
    max_score: number;
    sub_items: SubItemData[];
    anchor_sub_item_id?: number;
    evaluation?: EvaluationData | null;
}

interface ModuleData {
    id: number;
    name: string;
    code: string | null;
    order: number;
    aspects: AspectData[];
}

interface SimulationData {
    id: number;
    title: string;
    simulated_at: string;
    notes: string | null;
}

const props = defineProps<{
    simulation: SimulationData;
    structure: ModuleData[];
}>();

// Reactive evaluation state
const evalValues = reactive<Record<number, number>>({});
const evalObs = reactive<Record<number, string>>({});
const subItemMaxScores = reactive<Record<number, number>>({});
const dirtyMaxScores = reactive<Set<number>>(new Set());
const obsVisible = reactive<Record<number, boolean>>({});
const moduleOpen = reactive<Record<number, boolean>>({});
const aspectOpen = reactive<Record<number, boolean>>({});

const isSaving = ref(false);
const lastSaved = ref<Date | null>(null);
const saveError = ref(false);
let autoSaveInterval: ReturnType<typeof setInterval> | null = null;

function initState() {
    for (const module of props.structure) {
        moduleOpen[module.id] = true;
        for (const aspect of module.aspects) {
            aspectOpen[aspect.id] = true;
            if (aspect.type === 'julgamento' && aspect.anchor_sub_item_id != null) {
                const anchorId = aspect.anchor_sub_item_id;
                evalValues[anchorId] = aspect.evaluation?.value ?? 0;
                evalObs[anchorId] = aspect.evaluation?.observation ?? '';
            } else {
                for (const si of aspect.sub_items) {
                    subItemMaxScores[si.id] = si.max_score;
                    evalValues[si.id] = si.evaluation?.value ?? 0;
                    evalObs[si.id] = si.evaluation?.observation ?? '';
                }
            }
        }
    }
}

function moduleScore(module: ModuleData): { score: number; max: number } {
    let score = 0;
    let max = 0;
    for (const aspect of module.aspects) {
        max += aspect.max_score;
        if (aspect.type === 'julgamento' && aspect.anchor_sub_item_id != null) {
            const val = evalValues[aspect.anchor_sub_item_id] ?? 0;
            score += (val / 3) * aspect.max_score;
        } else {
            for (const si of aspect.sub_items) {
                const val = evalValues[si.id] ?? 0;
                const ms = subItemMaxScores[si.id] ?? si.max_score;
                score += val * ms;
            }
        }
    }
    return { score: Math.round(score * 1000) / 1000, max: Math.round(max * 1000) / 1000 };
}

const totalScore = computed(() => {
    return Math.round(props.structure.reduce((acc, m) => acc + moduleScore(m).score, 0) * 100) / 100;
});

const totalMax = computed(() => {
    return Math.round(props.structure.reduce((acc, m) => acc + moduleScore(m).max, 0) * 100) / 100;
});

const totalPercentage = computed(() => {
    return totalMax.value > 0 ? Math.round((totalScore.value / totalMax.value) * 1000) / 10 : 0;
});

function buildPayload() {
    const evaluations: Array<{
        sub_item_id: number;
        value: number;
        observation: string | null;
        max_score?: number;
    }> = [];

    for (const module of props.structure) {
        for (const aspect of module.aspects) {
            if (aspect.type === 'julgamento' && aspect.anchor_sub_item_id != null) {
                const id = aspect.anchor_sub_item_id;
                evaluations.push({
                    sub_item_id: id,
                    value: evalValues[id] ?? 0,
                    observation: evalObs[id] || null,
                });
            } else {
                for (const si of aspect.sub_items) {
                    const entry: { sub_item_id: number; value: number; observation: string | null; max_score?: number } = {
                        sub_item_id: si.id,
                        value: evalValues[si.id] ?? 0,
                        observation: evalObs[si.id] || null,
                    };
                    if (dirtyMaxScores.has(si.id)) {
                        entry.max_score = subItemMaxScores[si.id];
                    }
                    evaluations.push(entry);
                }
            }
        }
    }
    return evaluations;
}

function getXsrfToken(): string {
    const cookie = document.cookie.split('; ').find((c) => c.startsWith('XSRF-TOKEN='));
    if (!cookie) {
        return '';
    }
    return decodeURIComponent(cookie.split('=').slice(1).join('='));
}

async function save() {
    if (isSaving.value) {
        return;
    }
    isSaving.value = true;
    saveError.value = false;
    try {
        const res = await fetch(evaluationsUpsert.url(), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-XSRF-TOKEN': getXsrfToken(),
            },
            body: JSON.stringify({
                simulation_id: props.simulation.id,
                evaluations: buildPayload(),
            }),
        });
        if (res.ok) {
            lastSaved.value = new Date();
            dirtyMaxScores.clear();
        } else {
            saveError.value = true;
        }
    } catch {
        saveError.value = true;
    } finally {
        isSaving.value = false;
    }
}

function onMaxScoreChange(subItemId: number) {
    dirtyMaxScores.add(subItemId);
}

function toggleMedido(subItemId: number) {
    evalValues[subItemId] = evalValues[subItemId] === 1 ? 0 : 1;
}

function setJulgamento(anchorId: number, level: number) {
    evalValues[anchorId] = level;
}

function toggleObs(key: number) {
    obsVisible[key] = !obsVisible[key];
}

function formatTime(date: Date): string {
    return date.toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' });
}

function formatDate(dateStr: string): string {
    const [y, m, d] = dateStr.split('-');
    return `${d}/${m}/${y}`;
}

function percentageColor(pct: number): string {
    if (pct >= 70) {
        return 'text-green-600 dark:text-green-400';
    }
    if (pct >= 50) {
        return 'text-yellow-600 dark:text-yellow-400';
    }
    return 'text-red-600 dark:text-red-400';
}

onMounted(() => {
    initState();
    autoSaveInterval = setInterval(save, 30_000);
});

onUnmounted(() => {
    if (autoSaveInterval) {
        clearInterval(autoSaveInterval);
    }
});
</script>

<template>
    <Head :title="`${simulation.title} — Avaliação`" />

    <div class="flex h-full gap-0">
        <!-- Main scrollable content -->
        <div class="flex-1 overflow-y-auto p-6">
            <div class="mb-4 flex items-center gap-3">
                <Link :href="simulationsIndex.url()" class="text-sm text-muted-foreground hover:underline">
                    ← Simulados
                </Link>
                <span class="text-muted-foreground">/</span>
                <span class="text-sm font-medium">{{ simulation.title }}</span>
                <span
                    v-if="structure[0]?.code"
                    class="rounded-full bg-muted px-2 py-0.5 text-xs font-medium"
                >
                    {{ structure[0].code }}
                </span>
                <span class="text-xs text-muted-foreground">{{ formatDate(simulation.simulated_at) }}</span>
            </div>

            <!-- Modules -->
            <div class="flex flex-col gap-4">
                <div
                    v-for="module in structure"
                    :key="module.id"
                    class="rounded-xl border border-sidebar-border/70 bg-white dark:border-sidebar-border dark:bg-sidebar"
                >
                    <!-- Module header -->
                    <button
                        class="flex w-full items-center justify-between px-4 py-3 text-left"
                        @click="moduleOpen[module.id] = !moduleOpen[module.id]"
                    >
                        <div class="flex items-center gap-3">
                            <svg
                                class="h-4 w-4 shrink-0 text-muted-foreground transition-transform"
                                :class="moduleOpen[module.id] ? 'rotate-90' : ''"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke="currentColor"
                            >
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                            </svg>
                            <span class="font-semibold">{{ module.name }}</span>
                        </div>
                        <div class="text-right text-sm">
                            <span class="font-medium">{{ moduleScore(module).score.toFixed(2) }}</span>
                            <span class="text-muted-foreground"> / {{ moduleScore(module).max.toFixed(2) }}</span>
                            <span
                                class="ml-2 text-xs font-medium"
                                :class="percentageColor(moduleScore(module).max > 0 ? Math.round(moduleScore(module).score / moduleScore(module).max * 100) : 0)"
                            >
                                {{ moduleScore(module).max > 0 ? (moduleScore(module).score / moduleScore(module).max * 100).toFixed(1) : '0.0' }}%
                            </span>
                        </div>
                    </button>

                    <!-- Aspects -->
                    <div v-show="moduleOpen[module.id]" class="border-t border-border">
                        <div
                            v-for="aspect in module.aspects"
                            :key="aspect.id"
                            class="border-b border-border/50 last:border-b-0"
                        >
                            <!-- Aspect header -->
                            <button
                                class="flex w-full items-center justify-between px-4 py-2.5 text-left"
                                @click="aspectOpen[aspect.id] = !aspectOpen[aspect.id]"
                            >
                                <div class="flex items-center gap-2 min-w-0">
                                    <svg
                                        class="h-3.5 w-3.5 shrink-0 text-muted-foreground transition-transform"
                                        :class="aspectOpen[aspect.id] ? 'rotate-90' : ''"
                                        fill="none"
                                        viewBox="0 0 24 24"
                                        stroke="currentColor"
                                    >
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                    </svg>
                                    <span class="truncate text-sm font-medium">{{ aspect.name }}</span>
                                    <span
                                        class="shrink-0 rounded-full px-1.5 py-0.5 text-[10px] font-medium uppercase tracking-wide"
                                        :class="aspect.type === 'medido' ? 'bg-blue-100 text-blue-700 dark:bg-blue-950 dark:text-blue-300' : 'bg-purple-100 text-purple-700 dark:bg-purple-950 dark:text-purple-300'"
                                    >
                                        {{ aspect.type }}
                                    </span>
                                </div>
                                <div class="shrink-0 text-right text-xs text-muted-foreground ml-3">
                                    {{ aspect.max_score.toFixed(2) }}pts
                                </div>
                            </button>

                            <!-- Aspect content -->
                            <div v-show="aspectOpen[aspect.id]" class="px-4 pb-3">
                                <!-- MEDIDO: sub-items list -->
                                <template v-if="aspect.type === 'medido'">
                                    <div class="flex flex-col gap-2 pl-5">
                                        <div
                                            v-for="si in aspect.sub_items"
                                            :key="si.id"
                                            class="rounded-lg border border-border/50 bg-muted/20 p-3"
                                        >
                                            <div class="flex items-start gap-3">
                                                <!-- Toggle Sim/Não -->
                                                <button
                                                    class="mt-0.5 flex h-6 w-12 shrink-0 items-center justify-center rounded-full text-xs font-medium transition-colors"
                                                    :class="evalValues[si.id] === 1
                                                        ? 'bg-green-500 text-white'
                                                        : 'bg-muted text-muted-foreground hover:bg-muted/70'"
                                                    @click="toggleMedido(si.id)"
                                                >
                                                    {{ evalValues[si.id] === 1 ? 'Sim' : 'Não' }}
                                                </button>

                                                <div class="flex-1 min-w-0">
                                                    <p class="text-sm leading-snug">{{ si.description }}</p>
                                                    <div class="mt-1.5 flex items-center gap-3">
                                                        <div class="flex items-center gap-1">
                                                            <span class="text-xs text-muted-foreground">Máx:</span>
                                                            <input
                                                                v-model.number="subItemMaxScores[si.id]"
                                                                type="number"
                                                                step="0.01"
                                                                min="0"
                                                                class="w-16 rounded border border-border bg-background px-1.5 py-0.5 text-xs focus:outline-none focus:ring-1 focus:ring-primary"
                                                                @change="onMaxScoreChange(si.id)"
                                                            />
                                                        </div>
                                                        <span class="text-xs text-muted-foreground">
                                                            = <span class="font-medium">{{ ((evalValues[si.id] ?? 0) * (subItemMaxScores[si.id] ?? si.max_score)).toFixed(2) }}pts</span>
                                                        </span>
                                                        <button
                                                            class="ml-auto flex items-center gap-1 text-xs text-muted-foreground hover:text-foreground"
                                                            @click="toggleObs(si.id)"
                                                        >
                                                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z" />
                                                            </svg>
                                                            Obs.
                                                        </button>
                                                    </div>
                                                    <textarea
                                                        v-if="obsVisible[si.id]"
                                                        v-model="evalObs[si.id]"
                                                        rows="2"
                                                        placeholder="Observação..."
                                                        class="mt-2 w-full resize-none rounded border border-border bg-background px-2 py-1.5 text-xs focus:outline-none focus:ring-1 focus:ring-primary"
                                                    />
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </template>

                                <!-- JULGAMENTO: level descriptors + score buttons -->
                                <template v-else-if="aspect.type === 'julgamento' && aspect.anchor_sub_item_id != null">
                                    <div class="pl-5">
                                        <!-- Level descriptors -->
                                        <div class="mb-3 grid grid-cols-2 gap-2">
                                            <div
                                                v-for="si in aspect.sub_items"
                                                :key="si.id"
                                                class="rounded border p-2 text-xs"
                                                :class="evalValues[aspect.anchor_sub_item_id] === si.max_score
                                                    ? 'border-primary bg-primary/5 font-medium'
                                                    : 'border-border/50 bg-muted/10 text-muted-foreground'"
                                            >
                                                <span class="mr-1 font-bold">{{ si.max_score }}.</span>{{ si.description }}
                                            </div>
                                        </div>

                                        <!-- Score buttons -->
                                        <div class="flex items-center gap-2">
                                            <span class="text-xs text-muted-foreground">Nível:</span>
                                            <div class="flex gap-1">
                                                <button
                                                    v-for="level in [0, 1, 2, 3]"
                                                    :key="level"
                                                    class="h-8 w-8 rounded text-sm font-bold transition-colors"
                                                    :class="evalValues[aspect.anchor_sub_item_id] === level
                                                        ? 'bg-primary text-primary-foreground'
                                                        : 'bg-muted text-muted-foreground hover:bg-muted/70'"
                                                    @click="setJulgamento(aspect.anchor_sub_item_id!, level)"
                                                >
                                                    {{ level }}
                                                </button>
                                            </div>
                                            <span class="ml-2 text-xs text-muted-foreground">
                                                = <span class="font-medium text-foreground">
                                                    {{ ((evalValues[aspect.anchor_sub_item_id] ?? 0) / 3 * aspect.max_score).toFixed(2) }}pts
                                                </span>
                                            </span>
                                            <button
                                                class="ml-auto flex items-center gap-1 text-xs text-muted-foreground hover:text-foreground"
                                                @click="toggleObs(aspect.anchor_sub_item_id!)"
                                            >
                                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z" />
                                                </svg>
                                                Obs.
                                            </button>
                                        </div>
                                        <textarea
                                            v-if="obsVisible[aspect.anchor_sub_item_id]"
                                            v-model="evalObs[aspect.anchor_sub_item_id]"
                                            rows="2"
                                            placeholder="Observação..."
                                            class="mt-2 w-full resize-none rounded border border-border bg-background px-2 py-1.5 text-xs focus:outline-none focus:ring-1 focus:ring-primary"
                                        />
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Score panel (sticky sidebar) -->
        <aside class="w-72 shrink-0 border-l border-sidebar-border/70 bg-white dark:border-sidebar-border dark:bg-sidebar">
            <div class="sticky top-0 flex h-screen flex-col overflow-y-auto p-4">
                <!-- Total score -->
                <div class="mb-4 rounded-xl bg-muted/30 p-4 text-center">
                    <p class="text-xs font-medium uppercase tracking-wide text-muted-foreground">Pontuação Total</p>
                    <p class="mt-1 text-3xl font-bold">{{ totalScore.toFixed(2) }}</p>
                    <p class="text-sm text-muted-foreground">de {{ totalMax.toFixed(2) }}</p>
                    <p
                        class="mt-1 text-lg font-semibold"
                        :class="percentageColor(totalPercentage)"
                    >
                        {{ totalPercentage.toFixed(1) }}%
                    </p>
                    <div class="mt-2 h-2 overflow-hidden rounded-full bg-muted">
                        <div
                            class="h-full rounded-full transition-all duration-300"
                            :class="totalPercentage >= 70 ? 'bg-green-500' : totalPercentage >= 50 ? 'bg-yellow-500' : 'bg-red-500'"
                            :style="{ width: `${Math.min(totalPercentage, 100)}%` }"
                        />
                    </div>
                </div>

                <!-- Save controls -->
                <div class="border-t border-border pt-4">
                    <button
                        :disabled="isSaving"
                        class="w-full rounded-lg bg-primary py-2 text-sm font-medium text-primary-foreground transition-opacity hover:opacity-90 disabled:opacity-60"
                        @click="save"
                    >
                        <span v-if="isSaving">Salvando...</span>
                        <span v-else>Salvar Avaliação</span>
                    </button>
                    <p v-if="saveError" class="mt-2 text-center text-xs text-red-600">
                        Erro ao salvar. Tente novamente.
                    </p>
                    <p v-else-if="lastSaved" class="mt-2 text-center text-xs text-muted-foreground">
                        Salvo às {{ formatTime(lastSaved) }}
                    </p>
                    <p v-else class="mt-2 text-center text-xs text-muted-foreground">
                        Auto-save a cada 30s
                    </p>

                    <a
                        :href="reportExport.url(simulation.id)"
                        target="_blank"
                        rel="noopener"
                        class="mt-3 flex w-full items-center justify-center gap-2 rounded-lg border border-border py-2 text-sm font-medium text-foreground transition-colors hover:bg-muted/50"
                    >
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        Exportar PDF
                    </a>
                </div>
            </div>
        </aside>
    </div>
</template>
