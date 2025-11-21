<template>
  <AppLayout>
    <h1 class="text-2xl font-bold mb-4">System Parts</h1>

    <div class="flex justify-between mb-2">
        <button @click="saveAssociations" class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700">Save Selected</button>

        <div class="flex items-center">
            <InputText
            v-model="search"
            placeholder="Search parts..."
            class="p-inputtext-sm"
            @input="onSearch"
            />
        </div>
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
        <Column header="Select">
            <template #body="{ data }">
            <input
                type="checkbox"
                :value="data.id"
                :checked="selected.includes(data.id)"
                @change="toggleSelection(data.id, $event.target.checked)"
            />
            </template>
        </Column>
        <Column field="type" header="Part Type" />
        <Column field="manufacturer" header="Manufacturer" />
        <Column field="model_number" header="Model Number" />
        <Column field="part_price" header="List Price" />
    </DataTable>
  </AppLayout>
</template>

<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import { ref, watch } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import InputText from 'primevue/inputtext';
import { useToast } from 'primevue/usetoast';

const props = defineProps({ parts: Object });
const toast = useToast();

const partsData = ref(props.parts);
const selected = ref([]);
const search = ref('');

const page = usePage();
watch(() => page.props.parts, (newParts) => {
    partsData.value = newParts;
});

function toggleSelection(id, checked) {
    if (checked && !selected.value.includes(id)) {
        selected.value.push(id);
    } else if (!checked && selected.value.includes(id)) {
        selected.value = selected.value.filter(i => i !== id);
    }
}

function onPage(event) {
    fetchParts(event.page + 1, partsData.value.per_page, search.value);
}

function onSearch() {
    fetchParts(1, partsData.value.per_page, search.value);
}

function fetchParts(page = 1, perPage = 10, searchTerm = '') {
    router.get('/parts/associate', { page, per_page: perPage, search: searchTerm }, {
        preserveState: true,
        replace: true,
    });
}

function saveAssociations() {
    if (!selected.value.length) {
        toast.add({ severity: 'warn', summary: 'No Selection', detail: 'Please select parts to associate.' });
        return;
    }

    router.post('/parts/associate', { parts: selected.value }, {
        onSuccess: () => {
        toast.add({ severity: 'success', summary: 'Saved', detail: 'Parts associated successfully.' });
        partsData.value.data = partsData.value.data.filter(p => !selected.value.includes(p.id));
        selected.value = [];
        },
        preserveScroll: true,
    });
}
</script>
