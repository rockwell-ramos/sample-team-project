<template>
    <AppLayout>
        <div>
            <h1 class="text-2xl font-bold mb-4">Teams</h1>

            <table class="min-w-full border">
            <thead>
                <tr class="bg-gray-100">
                <th class="border px-4 py-2">ID</th>
                <th class="border px-4 py-2">Name</th>
                <th class="border px-4 py-2">Actions</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="team in teams" :key="team.id">
                <td class="border px-4 py-2">{{ team.id }}</td>
                <td class="border px-4 py-2">{{ team.name }}</td>
                <td class="border px-4 py-2">
                    <inertia-link
                    :href="route('teams.edit', team.id)"
                    class="text-blue-600 hover:underline mr-2"
                    >
                    Edit
                    </inertia-link>
                </td>
                </tr>
            </tbody>
            </table>
        </div>
    </AppLayout>
</template>

<script setup>
const { teams } = $page.props;
import AppLayout from '@/Layouts/AppLayout.vue';

definePageMeta({
  layout: AppLayout,
});
</script>
