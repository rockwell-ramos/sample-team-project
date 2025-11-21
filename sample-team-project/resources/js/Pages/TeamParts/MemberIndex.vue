<template>
    <AppLayout>
        <h1 class="text-2xl font-bold mb-4">My Team Parts</h1>

        <DataTable
        :value="partsData.data"
        :paginator="true"
        :rows="partsData.per_page"
        :totalRecords="partsData.total"
        :lazy="true"
        :filters="filters"
        @page="onPage"
        responsiveLayout="scroll"
        :globalFilterFields="['type','manufacturer','model_number']"
        >
        <template #header>
            <div class="flex justify-between items-center">
            <span>Search Parts:</span>
                <InputText
                v-model="filters.global.value"
                placeholder="Search..."
                class="p-inputtext-sm"
                @input="onSearch"
                />
            </div>
        </template>

            <Column header="Part Type" field="type" />
            <Column header="Manufacturer" field="manufacturer" />
            <Column header="Model Number" field="model_number" />
            <Column header="List Price" field="part_price" />
            <Column header="Multiplier" field="multiplier" />
            <Column header="Static Price" field="static_price" />
            <Column header="Team Price" field="price" />
        </DataTable>
    </AppLayout>
</template>

<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import { ref, watch } from 'vue';
import { usePage, router } from '@inertiajs/vue3';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import InputText from 'primevue/inputtext';
import { FilterMatchMode } from 'primevue/api';

const props = defineProps({ parts: Object });

const filters = ref({
    global: { value: null, matchMode: FilterMatchMode.CONTAINS },
});

const partsData = ref({ ...props.parts });

const page = usePage();
watch(() => page.props.parts, (newParts) => {
    partsData.value = { ...newParts };
});

function onPage(event) {
    router.get(route('team-parts.member'), { page: event.page + 1, per_page: event.rows }, { preserveState: true, replace: true });
}

function onSearch() {
    router.get(
        route('team-parts.member'),
        {
        page: 1,
        per_page: partsData.value.per_page,
        search: filters.value.global.value,
        },
        { preserveState: true, replace: true }
    );
}
</script>
