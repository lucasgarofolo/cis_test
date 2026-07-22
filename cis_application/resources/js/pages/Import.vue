<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { index as importIndex, store as importStore } from '@/actions/App/Http/Controllers/ImportController';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Importação', href: importIndex.url() }],
    },
});

interface ModuleStat {
    id: number;
    name: string;
    code: string | null;
    aspects: number;
    sub_items: number;
}

interface ImportResult {
    module: { id: number; name: string; code: string | null };
    aspects: number;
    sub_items: number;
}

const props = defineProps<{
    modules: ModuleStat[];
    importResult: ImportResult | null;
    importError: string | null;
}>();

const showModal = ref(false);

const form = useForm({
    module_id: null as number | null,
    file: null as File | null,
});

const selectedModule = computed(() => props.modules.find((m) => m.id === form.module_id) ?? null);
const hasExistingData = computed(() => (selectedModule.value?.aspects ?? 0) > 0);

function moduleLabel(module: ModuleStat): string {
    return module.code ? `${module.code} — ${module.name}` : module.name;
}

function handleFile(e: Event) {
    const target = e.target as HTMLInputElement;
    form.file = target.files?.[0] ?? null;
    form.clearErrors('file');
}

function submit() {
    if (!form.module_id) {
        form.setError('module_id', 'Selecione o Sub que está sendo importado.');
        return;
    }
    if (!form.file) {
        form.setError('file', 'Selecione um arquivo para importar.');
        return;
    }
    form.post(importStore.url(), { forceFormData: true });
}

function requestSubmit() {
    if (hasExistingData.value) {
        showModal.value = true;
    } else {
        submit();
    }
}

function confirmReimport() {
    showModal.value = false;
    submit();
}
</script>

<template>
    <Head title="Importação" />

    <div class="flex flex-col gap-6 p-6">
        <!-- Success banner -->
        <div
            v-if="importResult"
            class="flex items-center gap-3 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-green-800 dark:border-green-800 dark:bg-green-950 dark:text-green-300"
        >
            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
            </svg>
            <span>
                Importação concluída para o módulo
                <strong>{{ importResult.module.code ? `${importResult.module.code} — ` : '' }}{{ importResult.module.name }}</strong>:
                <strong>{{ importResult.aspects }} aspectos</strong>,
                <strong>{{ importResult.sub_items }} sub-itens</strong>.
            </span>
        </div>

        <!-- Error banner -->
        <div
            v-if="importError"
            class="flex items-start gap-3 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-red-800 dark:border-red-800 dark:bg-red-950 dark:text-red-300"
        >
            <svg class="mt-0.5 h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <div>
                <p class="font-medium">Erro na importação</p>
                <p class="mt-1 text-sm">{{ importError }}</p>
            </div>
        </div>

        <!-- Current stats per module -->
        <div v-if="modules.length > 0" class="rounded-xl border border-sidebar-border/70 bg-white p-6 dark:border-sidebar-border dark:bg-sidebar">
            <h2 class="mb-4 text-sm font-semibold uppercase tracking-wide text-muted-foreground">
                Gabarito atual por Sub
            </h2>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b border-border text-left">
                            <th class="px-3 py-2 text-xs font-medium uppercase tracking-wide text-muted-foreground">Sub</th>
                            <th class="px-3 py-2 text-xs font-medium uppercase tracking-wide text-muted-foreground">Aspectos</th>
                            <th class="px-3 py-2 text-xs font-medium uppercase tracking-wide text-muted-foreground">Sub-itens</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        <tr v-for="module in modules" :key="module.id">
                            <td class="px-3 py-2 text-sm">{{ moduleLabel(module) }}</td>
                            <td class="px-3 py-2 text-sm">{{ module.aspects }}</td>
                            <td class="px-3 py-2 text-sm">{{ module.sub_items }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Upload form -->
        <div class="rounded-xl border border-sidebar-border/70 bg-white p-6 dark:border-sidebar-border dark:bg-sidebar">
            <h2 class="mb-1 text-base font-semibold">
                {{ hasExistingData ? 'Reimportar gabarito do módulo' : 'Importar gabarito do módulo' }}
            </h2>
            <p class="mb-6 text-sm text-muted-foreground">
                Selecione o Sub e o arquivo CSV ou XLSX exportado do sistema da prova.
                {{ hasExistingData ? 'Os aspectos e sub-itens existentes desse módulo serão substituídos.' : '' }}
            </p>

            <form class="flex flex-col gap-4" @submit.prevent="requestSubmit">
                <div>
                    <label class="mb-1.5 block text-sm font-medium">Sub (Módulo)</label>
                    <select
                        v-model="form.module_id"
                        class="w-full rounded-lg border border-border bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-primary"
                        required
                    >
                        <option :value="null" disabled>Selecione...</option>
                        <option v-for="module in modules" :key="module.id" :value="module.id">
                            {{ moduleLabel(module) }}
                        </option>
                    </select>
                    <p v-if="form.errors.module_id" class="mt-1 text-xs text-red-600">{{ form.errors.module_id }}</p>
                </div>

                <!-- File drop area -->
                <label
                    class="flex cursor-pointer flex-col items-center gap-3 rounded-lg border-2 border-dashed border-border p-8 transition-colors hover:border-primary hover:bg-muted/30"
                    :class="{ 'border-primary bg-primary/5': form.file }"
                >
                    <svg class="h-10 w-10 text-muted-foreground" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 13h6m-3-3v6m5 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <span v-if="!form.file" class="text-center text-sm text-muted-foreground">
                        Clique para selecionar ou arraste o arquivo<br />
                        <span class="text-xs">CSV ou XLSX até 5 MB</span>
                    </span>
                    <span v-else class="text-center text-sm font-medium text-primary">
                        {{ form.file.name }}
                        <span class="block text-xs font-normal text-muted-foreground">
                            {{ (form.file.size / 1024).toFixed(1) }} KB
                        </span>
                    </span>
                    <input
                        type="file"
                        class="sr-only"
                        accept=".csv,.xlsx"
                        @change="handleFile"
                    />
                </label>

                <p v-if="form.errors.file" class="text-sm text-red-600 dark:text-red-400">
                    {{ form.errors.file }}
                </p>

                <button
                    type="submit"
                    :disabled="form.processing || !form.file || !form.module_id"
                    class="self-start rounded-lg bg-primary px-5 py-2 text-sm font-medium text-primary-foreground transition-opacity hover:opacity-90 disabled:cursor-not-allowed disabled:opacity-50"
                >
                    <span v-if="form.processing">Importando...</span>
                    <span v-else>{{ hasExistingData ? 'Reimportar' : 'Importar' }}</span>
                </button>
            </form>
        </div>
    </div>

    <!-- Confirmation modal -->
    <Teleport to="body">
        <div
            v-if="showModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
            @click.self="showModal = false"
        >
            <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl dark:bg-sidebar">
                <h3 class="mb-2 text-base font-semibold">Confirmar reimportação</h3>
                <p class="mb-6 text-sm text-muted-foreground">
                    Isso apagará os aspectos e sub-itens existentes do módulo
                    <strong>{{ selectedModule ? moduleLabel(selectedModule) : '' }}</strong>. Deseja continuar?
                </p>
                <div class="flex justify-end gap-3">
                    <button
                        class="rounded-lg border border-border px-4 py-2 text-sm hover:bg-muted/50"
                        @click="showModal = false"
                    >
                        Cancelar
                    </button>
                    <button
                        class="rounded-lg bg-red-600 px-4 py-2 text-sm font-medium text-white hover:bg-red-700"
                        @click="confirmReimport"
                    >
                        Sim, reimportar
                    </button>
                </div>
            </div>
        </div>
    </Teleport>
</template>
