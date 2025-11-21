<template>
    <AppLayout>
        <template #header>
            <h1 class="text-2xl font-bold">System Parts</h1>
        </template>

        <div class="space-y-4">
            <a :href="route('parts.export')" class="btn btn-primary">Download CSV</a>

            <div class="flex items-center space-x-2">
                <input type="file" ref="fileInput" accept=".csv,.xlsx" />
                <button
                @click.prevent="uploadFile"
                class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700"
                :disabled="importInProgress"
                >
                Upload
                </button>
            </div>

            <div class="flex items-center space-x-2 my-2">
                <input
                type="text"
                v-model="search"
                @input="onSearch"
                placeholder="Search by type, manufacturer, or model"
                class="border rounded p-2"
                />
            </div>

            <DataTable
                :value="partsData.data"
                :paginator="true"
                :rows="partsData.per_page"
                :totalRecords="partsData.total"
                :lazy="true"
                @page="onPage"
                responsiveLayout="scroll"
            >
                <Column field="active" header="Active">
                <template #body="{ data }">
                    <input type="checkbox" :checked="data.active" disabled />
                </template>
                </Column>
                <Column field="type" header="Part Type" />
                <Column field="manufacturer" header="Manufacturer" />
                <Column field="model_number" header="Model Number" />
                <Column field="part_price" header="List Price" />
            </DataTable>
        </div>
    </AppLayout>
</template>

<script>
import AppLayout from '@/Layouts/AppLayout.vue';
import { ref, watch } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import { useToast } from 'primevue/usetoast';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';

export default {
    components: { AppLayout, DataTable, Column },
    props: { parts: Object, search: String },
    setup(props) {
        const toast = useToast();
        const fileInput = ref(null);
        const importInProgress = ref(false);
        const search = ref(props.search || '');

        const page = usePage();
        const partsData = ref(props.parts);

        watch(() => page.props.parts, (newParts) => {
            partsData.value = newParts;
        });

        function uploadFile() {
            const files = fileInput.value.files;
            if (!files.length) {
                toast.add({
                severity: 'warn',
                summary: 'No file',
                detail: 'Please select a CSV or XLSX file.',
                });
                return;
            }

            const formData = new FormData();
            formData.append('file', files[0]);

            toast.add({
                severity: 'info',
                summary: 'Import started',
                detail: 'Your import is running in background...',
            });

            importInProgress.value = true;

            router.post(route('parts.import'), formData, {
                onSuccess: () => pollImportStatus(),
            });
        }

        function pollImportStatus() {
            if (!importInProgress.value) return;

            axios.get(route('parts.import-status'))
                .then((res) => {
                if (res.data.done) {
                    importInProgress.value = false;
                    toast.add({
                    severity: 'success',
                    summary: 'Import finished',
                    detail: 'All parts imported successfully!',
                    });
                    router.reload();
                } else {
                    setTimeout(pollImportStatus, 2000);
                }
                })
                .catch(() => {
                importInProgress.value = false;
                toast.add({
                    severity: 'error',
                    summary: 'Import failed',
                    detail: 'There was a problem checking import status.',
                });
            });
        }

        function onPage(event) {
            router.get(
                route('system-parts.index'),
                { page: event.page + 1, per_page: event.rows, search: search.value },
                { preserveState: true, replace: true }
            );
        }

        function fetchParts(page = 1, perPage = 10, searchTerm = '') {
            router.get(route('system-parts.index'), { page, per_page: perPage, search: searchTerm }, {
                preserveState: true,
                replace: true,
            });
        }

        function onSearch() {
            fetchParts(1, partsData.value.per_page, search.value);
        }

        return {
        fileInput,
        importInProgress,
        partsData,
        search,
        uploadFile,
        onPage,
        onSearch,
        fetchParts,
        };
    },
};
</script>
