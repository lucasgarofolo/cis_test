<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import {
    destroy as simulationsDestroy,
    index as simulationsIndex,
    store as simulationsStore,
    show as simulationsShow,
} from '@/actions/App/Http/Controllers/SimulationController';
import { exportMethod as reportExport } from '@/actions/App/Http/Controllers/ReportController';
import { index as importIndex } from '@/actions/App/Http/Controllers/ImportController';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Simulados', href: simulationsIndex.url() }],
    },
});

interface ModuleOption {
    id: number;
    name: string;
    code: string | null;
}

interface SimulationItem {
    id: number;
    title: string;
    simulated_at: string;
    notes: string | null;
    module: ModuleOption | null;
    score: number;
    max_score: number;
    percentage: number;
}

const props = defineProps<{
    simulations: SimulationItem[];
    modules: ModuleOption[];
    hasProva: boolean;
}>();

const showCreateModal = ref(false);

const createForm = useForm({
    module_id: null as number | null,
    title: '',
    simulated_at: new Date().toISOString().slice(0, 10),
    notes: '',
});

function openCreateModal() {
    createForm.reset();
    createForm.simulated_at = new Date().toISOString().slice(0, 10);
    showCreateModal.value = true;
}

function moduleLabel(module: ModuleOption | null): string {
    if (!module) {
        return '—';
    }
    return module.code ? `${module.code} — ${module.name}` : module.name;
}

function submitCreate() {
    createForm.post(simulationsStore.url(), {
        onSuccess: () => {
            showCreateModal.value = false;
        },
    });
}

const deleteConfirmId = ref<number | null>(null);
const deleteForm = useForm({});

function submitDelete() {
    if (!deleteConfirmId.value) {
        return;
    }
    deleteForm.delete(simulationsDestroy.url({ simulation: deleteConfirmId.value }), {
        onSuccess: () => {
            deleteConfirmId.value = null;
        },
    });
}

function formatDate(dateStr: string): string {
    const [y, m, d] = dateStr.split('-');
    return `${d}/${m}/${y}`;
}

function scoreBar(percentage: number): string {
    if (percentage >= 90) {
        return 'bg-green-500';
    }
    if (percentage >= 70) {
        return 'bg-yellow-500';
    }
    return 'bg-red-500';
}
</script>

<template>
    <Head title="Simulados" />

    <div class="flex flex-col gap-6 p-6">
        <!-- Header -->
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-xl font-semibold">Simulados</h1>
                <p class="text-sm text-muted-foreground">Histórico de simulações de avaliação</p>
            </div>
            <button
                v-if="hasProva"
                class="rounded-lg bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:opacity-90"
                @click="openCreateModal"
            >
                Novo Simulado
            </button>
        </div>

        <!-- Empty state: no prova imported -->
        <div
            v-if="!hasProva"
            class="flex flex-col items-center justify-center rounded-xl border border-dashed border-border py-20 text-center"
        >
            <svg class="mb-4 h-12 w-12 text-muted-foreground" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="1.5"
                    d="M9 13h6m-3-3v6m5 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"
                />
            </svg>
            <p class="font-medium">Nenhuma prova importada</p>
            <p class="mt-1 text-sm text-muted-foreground">Importe a planilha da prova antes de criar simulados.</p>
            <Link
                :href="importIndex.url()"
                class="mt-4 rounded-lg bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:opacity-90"
            >
                Importar Prova
            </Link>
        </div>

        <!-- Empty state: prova exists but no simulations -->
        <div
            v-else-if="simulations.length === 0"
            class="flex flex-col items-center justify-center rounded-xl border border-dashed border-border py-20 text-center"
        >
            <svg class="mb-4 h-12 w-12 text-muted-foreground" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="1.5"
                    d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"
                />
            </svg>
            <p class="font-medium">Nenhum simulado ainda</p>
            <p class="mt-1 text-sm text-muted-foreground">Crie o primeiro simulado para começar a avaliar.</p>
            <button
                class="mt-4 rounded-lg bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:opacity-90"
                @click="openCreateModal"
            >
                Novo Simulado
            </button>
        </div>

        <!-- Simulations list -->
        <div v-else-if="simulations.length > 0" class="rounded-xl border border-sidebar-border/70 bg-white dark:border-sidebar-border dark:bg-sidebar">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b border-border text-left">
                            <th class="px-4 py-3 text-xs font-medium uppercase tracking-wide text-muted-foreground">Data</th>
                            <th class="px-4 py-3 text-xs font-medium uppercase tracking-wide text-muted-foreground">Sub</th>
                            <th class="px-4 py-3 text-xs font-medium uppercase tracking-wide text-muted-foreground">Título</th>
                            <th class="px-4 py-3 text-xs font-medium uppercase tracking-wide text-muted-foreground">Pontuação</th>
                            <th class="px-4 py-3 text-xs font-medium uppercase tracking-wide text-muted-foreground">%</th>
                            <th class="px-4 py-3 text-xs font-medium uppercase tracking-wide text-muted-foreground">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        <tr
                            v-for="sim in simulations"
                            :key="sim.id"
                            class="transition-colors hover:bg-muted/30"
                        >
                            <td class="whitespace-nowrap px-4 py-3 text-sm text-muted-foreground">
                                {{ formatDate(sim.simulated_at) }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3">
                                <span
                                    v-if="sim.module?.code"
                                    class="inline-flex items-center rounded-full bg-muted px-2 py-0.5 text-xs font-medium"
                                >
                                    {{ sim.module.code }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <Link
                                    :href="simulationsShow.url({ simulation: sim.id })"
                                    class="font-medium hover:underline"
                                >
                                    {{ sim.title }}
                                </Link>
                                <p v-if="sim.notes" class="mt-0.5 text-xs text-muted-foreground line-clamp-1">
                                    {{ sim.notes }}
                                </p>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2">
                                    <div class="h-1.5 w-24 overflow-hidden rounded-full bg-muted">
                                        <div
                                            class="h-full rounded-full transition-all"
                                            :class="scoreBar(sim.percentage)"
                                            :style="{ width: `${Math.min(sim.percentage, 100)}%` }"
                                        />
                                    </div>
                                    <span class="text-sm font-medium">
                                        {{ sim.score.toFixed(2) }} / {{ sim.max_score.toFixed(2) }}
                                    </span>
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <span
                                    class="rounded-full px-2 py-0.5 text-xs font-medium"
                                    :class="sim.percentage >= 70 ? 'bg-green-100 text-green-800 dark:bg-green-950 dark:text-green-300' : 'bg-red-100 text-red-800 dark:bg-red-950 dark:text-red-300'"
                                >
                                    {{ sim.percentage.toFixed(1) }}%
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2">
                                    <Link
                                        :href="simulationsShow.url({ simulation: sim.id })"
                                        class="rounded px-2 py-1 text-xs font-medium text-primary hover:bg-primary/10"
                                    >
                                        Avaliar
                                    </Link>
                                    <a
                                        :href="reportExport.url(sim.id)"
                                        target="_blank"
                                        rel="noopener"
                                        class="rounded px-2 py-1 text-xs font-medium text-muted-foreground hover:bg-muted/50"
                                    >
                                        PDF
                                    </a>
                                    <button
                                        class="rounded px-2 py-1 text-xs font-medium text-red-600 hover:bg-red-50 dark:hover:bg-red-950"
                                        @click="deleteConfirmId = sim.id"
                                    >
                                        Excluir
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Create modal -->
    <Teleport to="body">
        <div
            v-if="showCreateModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
            @click.self="showCreateModal = false"
        >
            <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl dark:bg-sidebar">
                <h3 class="mb-5 text-base font-semibold">Novo Simulado</h3>
                <form class="flex flex-col gap-4" @submit.prevent="submitCreate">
                    <div>
                        <label class="mb-1.5 block text-sm font-medium">Sub (Módulo)</label>
                        <select
                            v-model="createForm.module_id"
                            class="w-full rounded-lg border border-border bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-primary"
                            required
                        >
                            <option :value="null" disabled>Selecione...</option>
                            <option v-for="module in modules" :key="module.id" :value="module.id">
                                {{ moduleLabel(module) }}
                            </option>
                        </select>
                        <p v-if="createForm.errors.module_id" class="mt-1 text-xs text-red-600">{{ createForm.errors.module_id }}</p>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-medium">Título</label>
                        <input
                            v-model="createForm.title"
                            type="text"
                            placeholder="Ex: Simulado 1"
                            class="w-full rounded-lg border border-border bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-primary"
                            required
                        />
                        <p v-if="createForm.errors.title" class="mt-1 text-xs text-red-600">{{ createForm.errors.title }}</p>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-medium">Data</label>
                        <input
                            v-model="createForm.simulated_at"
                            type="date"
                            class="w-full rounded-lg border border-border bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-primary"
                            required
                        />
                        <p v-if="createForm.errors.simulated_at" class="mt-1 text-xs text-red-600">{{ createForm.errors.simulated_at }}</p>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-medium">Observações <span class="text-muted-foreground">(opcional)</span></label>
                        <textarea
                            v-model="createForm.notes"
                            rows="3"
                            class="w-full resize-none rounded-lg border border-border bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-primary"
                        />
                    </div>
                    <div class="flex justify-end gap-3 pt-1">
                        <button
                            type="button"
                            class="rounded-lg border border-border px-4 py-2 text-sm hover:bg-muted/50"
                            @click="showCreateModal = false"
                        >
                            Cancelar
                        </button>
                        <button
                            type="submit"
                            :disabled="createForm.processing"
                            class="rounded-lg bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:opacity-90 disabled:opacity-50"
                        >
                            <span v-if="createForm.processing">Criando...</span>
                            <span v-else>Criar</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </Teleport>

    <!-- Delete confirmation -->
    <Teleport to="body">
        <div
            v-if="deleteConfirmId !== null"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
            @click.self="deleteConfirmId = null"
        >
            <div class="w-full max-w-sm rounded-xl bg-white p-6 shadow-xl dark:bg-sidebar">
                <h3 class="mb-2 text-base font-semibold">Excluir simulado?</h3>
                <p class="mb-6 text-sm text-muted-foreground">
                    Esta ação removerá o simulado e todas as avaliações associadas. Não pode ser desfeita.
                </p>
                <div class="flex justify-end gap-3">
                    <button
                        class="rounded-lg border border-border px-4 py-2 text-sm hover:bg-muted/50"
                        @click="deleteConfirmId = null"
                    >
                        Cancelar
                    </button>
                    <button
                        :disabled="deleteForm.processing"
                        class="rounded-lg bg-red-600 px-4 py-2 text-sm font-medium text-white hover:bg-red-700 disabled:opacity-50"
                        @click="submitDelete"
                    >
                        Excluir
                    </button>
                </div>
            </div>
        </div>
    </Teleport>
</template>
