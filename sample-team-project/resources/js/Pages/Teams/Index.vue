<template>
    <AppLayout>
        <template #header>
            <h1 class="text-2xl font-bold">Teams</h1>
        </template>

        <div class="space-y-4">
            <a :href="route('teams.export-parts')" class="btn btn-primary">Download CSV</a>

            <div class="flex items-center space-x-2">
                <input type="file" ref="fileInput" accept=".csv,.xlsx" />
                <button
                @click.prevent="uploadCsv"
                class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700"
                >
                Upload
                </button>
            </div>

        <DataTable
            :value="teams.data"
            :paginator="true"
            :rows="teams.per_page"
            :totalRecords="teams.total"
            :lazy="true"
            @page="onPage"
            responsiveLayout="scroll"
        >
            <Column field="name" header="Team Name" />
            <Column field="users_count" header="Members Count" />
        </DataTable>
        </div>
    </AppLayout>
</template>

<script>
import { ref, watch } from 'vue';
import { Inertia } from '@inertiajs/inertia';
import { usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import { useToast } from 'primevue/usetoast';

export default {
    components: { AppLayout, DataTable, Column },
    setup() {
        const toast = useToast();
        const fileInput = ref(null);

        const page = usePage();
        const teams = ref(page.props.teams);

        watch(
            () => page.props.teams,
            (newTeams) => {
                teams.value = newTeams;
            }
        );

        const uploadCsv = () => {
        const file = fileInput.value.files[0];
        if (!file) {
            toast.add({ severity: 'warn', summary: 'No file', detail: 'Please select a CSV file' });
            return;
        }

        const formData = new FormData();
        formData.append('file', file);

        Inertia.post(route('teams.import-parts'), formData, { preserveState: true });
            toast.add({ severity: 'info', summary: 'Upload started', detail: 'Your CSV is being processed.' });
        };

        const onPage = (event) => {
        Inertia.get(
            route('teams.index'),
            { page: event.page + 1 },
            { preserveState: true, replace: true }
        );
        };

        return { fileInput, teams, uploadCsv, onPage };
    },
};
</script>
