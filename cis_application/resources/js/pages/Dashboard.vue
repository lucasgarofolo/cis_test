<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { index as importIndex } from '@/actions/App/Http/Controllers/ImportController';
import { index as simulationsIndex, show as simulationsShow } from '@/actions/App/Http/Controllers/SimulationController';
import { dashboard } from '@/routes';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Dashboard', href: dashboard.url() }],
    },
});

interface RecentSimulation {
    id: number;
    title: string;
    simulated_at: string;
    module: { id: number; name: string; code: string | null } | null;
    score: number;
    max_score: number;
    percentage: number;
}

const props = defineProps<{
    hasProva: boolean;
    stats: {
        simulations: number;
        modules: number;
        aspects: number;
        subItems: number;
    };
    recentSimulations: RecentSimulation[];
}>();

function formatDate(dateStr: string): string {
    const [y, m, d] = dateStr.split('-');
    return `${d}/${m}/${y}`;
}

function scoreColor(pct: number): string {
    if (pct >= 90) return 'text-green-600 dark:text-green-400';
    if (pct >= 70) return 'text-yellow-600 dark:text-yellow-400';
    return 'text-red-600 dark:text-red-400';
}

function barColor(pct: number): string {
    if (pct >= 90) return 'bg-green-500';
    if (pct >= 70) return 'bg-yellow-500';
    return 'bg-red-500';
}
</script>

<template>
    <Head title="Dashboard" />

    <div class="flex flex-col gap-6 p-6">

        <!-- No prova imported yet -->
        <div
            v-if="!hasProva"
            class="flex flex-col items-center justify-center rounded-xl border border-dashed border-border py-24 text-center"
        >
            <svg class="mb-4 h-14 w-14 text-muted-foreground" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="1.5"
                    d="M9 13h6m-3-3v6m5 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"
                />
            </svg>
            <h2 class="text-lg font-semibold">Nenhuma prova importada</h2>
            <p class="mt-2 max-w-sm text-sm text-muted-foreground">
                Importe a planilha da prova WorldSkills para começar a criar simulados de avaliação.
            </p>
            <Link
                :href="importIndex.url()"
                class="mt-6 rounded-lg bg-primary px-5 py-2.5 text-sm font-medium text-primary-foreground hover:opacity-90"
            >
                Importar Prova
            </Link>
        </div>

        <template v-else>
            <!-- Stats cards -->
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-xl border border-sidebar-border/70 bg-white p-5 dark:border-sidebar-border dark:bg-sidebar">
                    <p class="text-xs font-medium uppercase tracking-wide text-muted-foreground">Simulados</p>
                    <p class="mt-2 text-3xl font-bold">{{ stats.simulations }}</p>
                </div>
                <div class="rounded-xl border border-sidebar-border/70 bg-white p-5 dark:border-sidebar-border dark:bg-sidebar">
                    <p class="text-xs font-medium uppercase tracking-wide text-muted-foreground">Módulos</p>
                    <p class="mt-2 text-3xl font-bold">{{ stats.modules }}</p>
                </div>
                <div class="rounded-xl border border-sidebar-border/70 bg-white p-5 dark:border-sidebar-border dark:bg-sidebar">
                    <p class="text-xs font-medium uppercase tracking-wide text-muted-foreground">Aspectos</p>
                    <p class="mt-2 text-3xl font-bold">{{ stats.aspects }}</p>
                </div>
                <div class="rounded-xl border border-sidebar-border/70 bg-white p-5 dark:border-sidebar-border dark:bg-sidebar">
                    <p class="text-xs font-medium uppercase tracking-wide text-muted-foreground">Sub-itens</p>
                    <p class="mt-2 text-3xl font-bold">{{ stats.subItems }}</p>
                </div>
            </div>

            <!-- Recent simulations -->
            <div class="rounded-xl border border-sidebar-border/70 bg-white dark:border-sidebar-border dark:bg-sidebar">
                <div class="flex items-center justify-between border-b border-border px-5 py-4">
                    <h2 class="text-sm font-semibold">Simulados Recentes</h2>
                    <Link :href="simulationsIndex.url()" class="text-xs text-muted-foreground hover:text-foreground">
                        Ver todos →
                    </Link>
                </div>

                <div v-if="recentSimulations.length === 0" class="flex flex-col items-center justify-center py-14 text-center">
                    <p class="text-sm text-muted-foreground">Nenhum simulado criado ainda.</p>
                    <Link
                        :href="simulationsIndex.url()"
                        class="mt-4 rounded-lg bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:opacity-90"
                    >
                        Criar Simulado
                    </Link>
                </div>

                <div v-else class="divide-y divide-border">
                    <div
                        v-for="sim in recentSimulations"
                        :key="sim.id"
                        class="flex items-center gap-4 px-5 py-3"
                    >
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-2">
                                <span
                                    v-if="sim.module?.code"
                                    class="inline-flex items-center rounded-full bg-muted px-2 py-0.5 text-xs font-medium"
                                >
                                    {{ sim.module.code }}
                                </span>
                                <Link
                                    :href="simulationsShow.url({ simulation: sim.id })"
                                    class="block truncate text-sm font-medium hover:underline"
                                >
                                    {{ sim.title }}
                                </Link>
                            </div>
                            <p class="text-xs text-muted-foreground">{{ formatDate(sim.simulated_at) }}</p>
                        </div>
                        <div class="flex items-center gap-3">
                            <div class="h-1.5 w-20 overflow-hidden rounded-full bg-muted">
                                <div
                                    class="h-full rounded-full"
                                    :class="barColor(sim.percentage)"
                                    :style="{ width: `${Math.min(sim.percentage, 100)}%` }"
                                />
                            </div>
                            <span class="w-12 text-right text-sm font-semibold tabular-nums" :class="scoreColor(sim.percentage)">
                                {{ sim.percentage.toFixed(1) }}%
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </template>
    </div>
</template>
