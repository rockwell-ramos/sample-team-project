<template>
    <div class="min-h-screen flex flex-col">
        <header class="bg-gray-800 text-white">
            <nav class="container mx-auto flex items-center justify-between p-4">
                <div class="text-lg font-bold">{{ appName }}</div>
                    <ul class="flex space-x-4">
                        <li>
                            <Link :href="route('dashboard')"
                                class="hover:underline"
                                :class="{ 'font-semibold': isActive('/dashboard') }">
                            Dashboard
                            </Link>
                        </li>
                        <li v-if="isSystemAdmin">
                            <Link :href="route('system-parts.index')"
                                class="hover:underline"
                                :class="{ 'font-semibold': isActive('/system-parts') }">
                            System Parts
                            </Link>
                        </li>
                        <li v-if="isSystemAdmin">
                            <Link :href="route('teams.index')"
                                class="hover:underline"
                                :class="{ 'font-semibold': isActive('/teams') }">
                            Teams
                            </Link>
                        </li>
                        <li v-if="isTeamAdmin">
                            <Link :href="route('team-parts.associate')"
                                class="hover:underline"
                                :class="{ 'font-semibold': isActive('/team-parts') }">
                            System Parts
                            </Link>
                        </li>
                        <li v-if="isTeamAdmin">
                            <Link :href="route('team-price-upload')" class="hover:underline" :class="{ 'font-semibold': isActive('/team-price-upload') }">
                            My Team Parts
                            </Link>
                        </li>
                        <li v-if="isTeamMember && !isTeamAdmin">
                            <Link :href="route('team-parts.member')"
                                class="hover:underline"
                                :class="{ 'font-semibold': isActive('/team-parts') }">
                                My Team Parts
                            </Link>
                        </li>
                        <li>
                            <a href="#" @click.prevent="logout" class="hover:underline">Logout</a>
                        </li>
                    </ul>
            </nav>
        </header>

        <main class="flex-1 container mx-auto p-4">
        <Toast position="top-right" />
        <slot name="header" />
        <slot />
        </main>
    </div>
</template>

<script setup>
import { usePage } from '@inertiajs/vue3';
import { Inertia } from '@inertiajs/inertia';
import { Link } from '@inertiajs/vue3';
import Toast from 'primevue/toast';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';
const page = usePage();
const user = page.props.auth?.user || {};
const role = user.role || null;

const isSystemAdmin = role === 'system_admin';
const isTeamAdmin = role === 'team_admin';
const isTeamMember = role === 'team_member';

function logout() {
    Inertia.post(route('logout'), {}, {
        replace: true,
        preserveState: false,
        onSuccess: () => Inertia.visit(route('login')),
    });
}

function isActive(path) {
    return window.location.pathname === path;
}
</script>

<style scoped>
header {
  position: sticky;
  top: 0;
  z-index: 50;
}
</style>
