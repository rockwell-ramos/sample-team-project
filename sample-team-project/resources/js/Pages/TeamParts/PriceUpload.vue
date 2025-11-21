<template>
    <AppLayout>
        <h1 class="text-2xl font-bold mb-4">Team Price Upload</h1>

        <div class="mb-4">
            <a :href="downloadUrl" class="btn btn-primary mr-2">Download CSV</a>

            <form @submit.prevent="uploadCsv" :disabled="importInProgress" class="inline-block">
                <input type="file" ref="fileInput" accept=".csv,.xlsx" />
                <button type="submit" class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700">Upload CSV</button>
            </form>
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
            <Column header="Part Type" field="part.type" />
            <Column header="Manufacturer" field="part.manufacturer" />
            <Column header="Model Number" field="part.model_number" />
            <Column header="List Price" field="part.part_price" />

            <Column header="Multiplier">
                <template #body="{ data }">
                <InputNumber
                    v-model.number="data.multiplier"
                    mode="decimal"
                    :min="0"
                    :step="0.001"
                    :maxFractionDigits="4"
                    @input="recalculatePrice(data)"
                />
                </template>
            </Column>

            <Column header="Static Price">
                <template #body="{ data }">
                <InputNumber
                    v-model.number="data.static_price"
                    mode="decimal"
                    :min="0"
                    :step="0.01"
                    @input="recalculatePrice(data)"
                />
                </template>
            </Column>

            <Column header="Team Price">
                <template #body="{ data }">
                {{ data.price.toFixed(2) }}
                </template>
            </Column>
        </DataTable>

        <Button label="Save Changes" class="mt-2 px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700" @click="saveManualEdits" />
    </AppLayout>
</template>

<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import { ref, watch } from 'vue';
import { usePage, router } from '@inertiajs/vue3';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import InputNumber from 'primevue/inputnumber';
import Button from 'primevue/button';
import { useToast } from 'primevue/usetoast';

const toast = useToast();
const props = defineProps({ parts: Object });
const fileInput = ref(null);
const importInProgress = ref(false);
const search = ref(props.search || '');

const partsData = ref({
    ...props.parts,
    data: props.parts.data.map(p => ({
        ...p,
        multiplier: parseFloat(p.multiplier) || 0,
        static_price: parseFloat(p.static_price) || 0,
        price: parseFloat(p.price) || parseFloat(p.part.part_price),
    }))
});

const page = usePage();
watch(() => page.props.parts, (newParts) => {
    partsData.value = {
        ...newParts,
        data: newParts.data.map(p => ({
        ...p,
        multiplier: parseFloat(p.multiplier) || 0,
        static_price: parseFloat(p.static_price) || 0,
        price: parseFloat(p.price) || parseFloat(p.part.part_price),
        }))
    };
});

const downloadUrl = route('team-price-upload.download');

function recalculatePrice(item) {
    if (item.multiplier > 0) {
        item.price = parseFloat(item.part.part_price) * parseFloat(item.multiplier);
    } else if (item.static_price > 0) {
        item.price = parseFloat(item.static_price);
    } else {
        item.price = parseFloat(item.part.part_price);
    }
}

function uploadCsv() {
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

    router.post(route('team-price-upload.upload'), formData, {
        onSuccess: () => pollImportStatus(),
    });
}

function pollImportStatus() {
    if (!importInProgress.value) return;

    axios.get(route('team-price-upload.import-status'))
        .then((res) => {
        if (res.data.done) {
            importInProgress.value = false;
            toast.add({
            severity: 'success',
            summary: 'Import finished',
            detail: 'All team parts imported successfully!',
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

function saveManualEdits() {
    const updates = partsData.value.data.map(p => ({
        id: p.id,
        multiplier: p.multiplier,
        static_price: p.static_price,
    }));

    router.post(route('team-price-save-manual'), { updates }, {
        preserveState: true,
        onSuccess: (page) => {
        partsData.value.data = page.props.parts.data.map(p => ({
            ...p,
            multiplier: parseFloat(p.multiplier) || 0,
            static_price: parseFloat(p.static_price) || 0,
            price: parseFloat(p.price) || parseFloat(p.part.part_price),
        }));

        toast.add({
            severity: 'success',
            summary: 'Saved',
            detail: 'Team prices updated successfully',
            life: 3000
        });
        }
    });
}

function onPage(event) {
    router.get(
    route('team-price-upload'),
    { page: event.page + 1, per_page: event.rows, search: search.value },
    { preserveState: true, replace: true }
    );
}

function fetchParts(page = 1, perPage = 10, searchTerm = '') {
    router.get(route('team-price-upload'), { page, per_page: perPage, search: searchTerm }, {
        preserveState: true,
        replace: true,
    });
}

function onSearch() {
    fetchParts(1, partsData.value.per_page, search.value);
}
</script>
