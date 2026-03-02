<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    users: {
        type: Array,
        default: () => [],
    },
    availableRoles: {
        type: Array,
        default: () => [],
    },
    availablePositions: {
        type: Array,
        default: () => [],
    },
    availableFeet: {
        type: Array,
        default: () => [],
    },
});

const mode = ref('create');
const editingUserId = ref(null);

const form = useForm({
    name: '',
    email: '',
    role: '',
    password: '',
    password_confirmation: '',
    position: '',
    playable_positions: [],
    jersey_number: '',
    date_of_birth: '',
    height: '',
    foot: 'right',
});

const isPlayerRole = computed(() => form.role === 'player');
const showUserFields = computed(() => mode.value === 'edit' || Boolean(form.role));

const resetForm = () => {
    mode.value = 'create';
    editingUserId.value = null;
    form.reset();
    form.clearErrors();
    form.role = '';
    form.foot = 'right';
    form.playable_positions = [];
};

const populateEdit = (user) => {
    mode.value = 'edit';
    editingUserId.value = user.id;

    form.name = user.name || '';
    form.email = user.email || '';
    form.role = user.role || 'player';
    form.password = '';
    form.password_confirmation = '';
    form.position = user.position || '';
    form.playable_positions = Array.isArray(user.playable_positions) ? user.playable_positions : [];
    form.jersey_number = user.jersey_number ?? '';
    form.date_of_birth = user.date_of_birth || '';
    form.height = user.height ?? '';
    form.foot = user.foot || 'right';
    form.clearErrors();
};

const togglePosition = (position) => {
    if (!isPlayerRole.value) {
        return;
    }

    if (form.playable_positions.includes(position)) {
        form.playable_positions = form.playable_positions.filter((item) => item !== position);
        return;
    }

    if (form.playable_positions.length >= 6) {
        return;
    }

    form.playable_positions = [...form.playable_positions, position];
};

const submit = () => {
    if (mode.value === 'create') {
        form.post(route('users.store'), {
            preserveScroll: true,
            onSuccess: () => resetForm(),
        });
        return;
    }

    form.put(route('users.update', editingUserId.value), {
        preserveScroll: true,
        onSuccess: () => resetForm(),
    });
};

const deactivateUser = (user) => {
    if (!confirm(`Deactivate ${user.name}? They will not be able to log in.`)) {
        return;
    }

    form.put(route('users.deactivate', user.id), {
        preserveScroll: true,
    });
};

const activateUser = (user) => {
    form.put(route('users.activate', user.id), {
        preserveScroll: true,
    });
};

const deleteUser = (user) => {
    if (!confirm(`Delete ${user.name}? This cannot be undone.`)) {
        return;
    }

    form.delete(route('users.destroy', user.id), {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head title="Users" />

    <AuthenticatedLayout>
        <div class="py-6">
            <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
                <section class="rounded-2xl border border-emerald-200 bg-white p-5 shadow-sm">
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                        <h1 class="text-2xl font-black text-emerald-900">User Management</h1>
                        <button type="button" class="rounded-full border border-emerald-200 bg-emerald-50 px-4 py-2 text-xs font-bold uppercase tracking-wide text-emerald-700 hover:bg-emerald-100" @click="resetForm">
                            New User
                        </button>
                    </div>

                    <form class="grid gap-4 md:grid-cols-2" @submit.prevent="submit">
                        <div v-if="mode === 'create'" class="md:col-span-2">
                            <label class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Add New User (Start Here)</label>
                            <select v-model="form.role" class="mt-1 w-full rounded-xl border border-emerald-200 bg-white text-sm text-emerald-900">
                                <option value="">Select role to open user fields</option>
                                <option v-for="role in availableRoles" :key="`create-role-${role}`" :value="role">{{ role }}</option>
                            </select>
                            <p class="mt-1 text-xs text-emerald-600">Choose a role to reveal all user fields.</p>
                            <p v-if="form.errors.role" class="mt-1 text-xs font-semibold text-red-500">{{ form.errors.role }}</p>
                        </div>

                        <template v-if="showUserFields">
                        <div>
                            <label class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Name</label>
                            <input v-model="form.name" type="text" class="mt-1 w-full rounded-xl border border-emerald-200 bg-white text-sm text-emerald-900" />
                            <p v-if="form.errors.name" class="mt-1 text-xs font-semibold text-red-500">{{ form.errors.name }}</p>
                        </div>

                        <div>
                            <label class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Email</label>
                            <input v-model="form.email" type="email" class="mt-1 w-full rounded-xl border border-emerald-200 bg-white text-sm text-emerald-900" />
                            <p v-if="form.errors.email" class="mt-1 text-xs font-semibold text-red-500">{{ form.errors.email }}</p>
                        </div>

                        <div v-if="mode === 'edit'">
                            <label class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Role</label>
                            <select v-model="form.role" class="mt-1 w-full rounded-xl border border-emerald-200 bg-white text-sm text-emerald-900">
                                <option v-for="role in availableRoles" :key="role" :value="role">{{ role }}</option>
                            </select>
                            <p v-if="form.errors.role" class="mt-1 text-xs font-semibold text-red-500">{{ form.errors.role }}</p>
                        </div>

                        <div>
                            <label class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Password {{ mode === 'edit' ? '(Optional)' : '' }}</label>
                            <input v-model="form.password" type="password" class="mt-1 w-full rounded-xl border border-emerald-200 bg-white text-sm text-emerald-900" />
                            <p v-if="form.errors.password" class="mt-1 text-xs font-semibold text-red-500">{{ form.errors.password }}</p>
                        </div>

                        <div>
                            <label class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Confirm Password</label>
                            <input v-model="form.password_confirmation" type="password" class="mt-1 w-full rounded-xl border border-emerald-200 bg-white text-sm text-emerald-900" />
                        </div>

                        <template v-if="isPlayerRole">
                            <div>
                                <label class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Primary Position</label>
                                <select v-model="form.position" class="mt-1 w-full rounded-xl border border-emerald-200 bg-white text-sm text-emerald-900">
                                    <option value="">Select position</option>
                                    <option v-for="position in availablePositions" :key="position" :value="position">{{ position }}</option>
                                </select>
                                <p v-if="form.errors.position" class="mt-1 text-xs font-semibold text-red-500">{{ form.errors.position }}</p>
                            </div>

                            <div>
                                <label class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Jersey Number</label>
                                <input v-model="form.jersey_number" type="number" min="1" max="99" class="mt-1 w-full rounded-xl border border-emerald-200 bg-white text-sm text-emerald-900" />
                                <p v-if="form.errors.jersey_number" class="mt-1 text-xs font-semibold text-red-500">{{ form.errors.jersey_number }}</p>
                            </div>

                            <div>
                                <label class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Date of Birth</label>
                                <input v-model="form.date_of_birth" type="date" class="mt-1 w-full rounded-xl border border-emerald-200 bg-white text-sm text-emerald-900" />
                                <p v-if="form.errors.date_of_birth" class="mt-1 text-xs font-semibold text-red-500">{{ form.errors.date_of_birth }}</p>
                            </div>

                            <div>
                                <label class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Height (cm)</label>
                                <input v-model="form.height" type="number" min="90" max="230" class="mt-1 w-full rounded-xl border border-emerald-200 bg-white text-sm text-emerald-900" />
                                <p v-if="form.errors.height" class="mt-1 text-xs font-semibold text-red-500">{{ form.errors.height }}</p>
                            </div>

                            <div>
                                <label class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Preferred Foot</label>
                                <select v-model="form.foot" class="mt-1 w-full rounded-xl border border-emerald-200 bg-white text-sm text-emerald-900">
                                    <option v-for="foot in availableFeet" :key="foot" :value="foot">{{ foot }}</option>
                                </select>
                                <p v-if="form.errors.foot" class="mt-1 text-xs font-semibold text-red-500">{{ form.errors.foot }}</p>
                            </div>

                            <div class="md:col-span-2">
                                <label class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Playable Positions (up to 6)</label>
                                <div class="mt-2 grid grid-cols-4 gap-2 sm:grid-cols-6 md:grid-cols-8">
                                    <button
                                        v-for="position in availablePositions"
                                        :key="`position-${position}`"
                                        type="button"
                                        class="rounded-md border px-2 py-1 text-[11px] font-bold transition"
                                        :class="form.playable_positions.includes(position)
                                            ? 'border-emerald-600 bg-emerald-600 text-white'
                                            : 'border-emerald-200 bg-white text-emerald-700 hover:bg-emerald-50'"
                                        @click="togglePosition(position)"
                                    >
                                        {{ position }}
                                    </button>
                                </div>
                                <p v-if="form.errors.playable_positions" class="mt-1 text-xs font-semibold text-red-500">{{ form.errors.playable_positions }}</p>
                            </div>
                        </template>

                        <div class="md:col-span-2 flex items-center gap-2">
                            <button type="submit" class="rounded-full bg-emerald-700 px-5 py-2 text-xs font-bold uppercase tracking-wide text-white hover:bg-emerald-600" :disabled="form.processing">
                                {{ form.processing ? 'Saving...' : mode === 'create' ? 'Create User' : 'Update User' }}
                            </button>
                            <button v-if="mode === 'edit'" type="button" class="rounded-full border border-emerald-200 bg-white px-5 py-2 text-xs font-bold uppercase tracking-wide text-emerald-700 hover:bg-emerald-50" @click="resetForm">
                                Cancel Edit
                            </button>
                        </div>
                        </template>
                    </form>
                </section>

                <section class="rounded-2xl border border-emerald-200 bg-white p-5 shadow-sm">
                    <h2 class="mb-3 text-lg font-black text-emerald-900">Current Users</h2>
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead>
                                <tr class="border-b border-emerald-100 text-left text-xs uppercase tracking-wide text-emerald-700">
                                    <th class="px-3 py-2">Name</th>
                                    <th class="px-3 py-2">Email</th>
                                    <th class="px-3 py-2">Role</th>
                                    <th class="px-3 py-2">Status</th>
                                    <th class="px-3 py-2">Player Data</th>
                                    <th class="px-3 py-2 text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="user in users" :key="user.id" class="border-b border-emerald-100">
                                    <td class="px-3 py-2 font-semibold text-emerald-900">{{ user.name }}</td>
                                    <td class="px-3 py-2 text-emerald-700">{{ user.email }}</td>
                                    <td class="px-3 py-2">
                                        <span class="rounded-full bg-emerald-100 px-2 py-1 text-[11px] font-bold uppercase text-emerald-700">{{ user.role }}</span>
                                        <span v-if="user.leadership_role === 'captain'" class="ms-1 rounded-full bg-amber-100 px-2 py-1 text-[10px] font-bold uppercase text-amber-700">C</span>
                                        <span v-else-if="user.leadership_role === 'vice_captain'" class="ms-1 rounded-full bg-sky-100 px-2 py-1 text-[10px] font-bold uppercase text-sky-700">VC</span>
                                    </td>
                                    <td class="px-3 py-2">
                                        <span class="rounded-full px-2 py-1 text-[11px] font-bold uppercase" :class="user.is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700'">
                                            {{ user.is_active ? 'active' : 'inactive' }}
                                        </span>
                                    </td>
                                    <td class="px-3 py-2 text-emerald-700">
                                        <template v-if="user.role === 'player'">
                                            {{ user.position || '-' }} · #{{ user.jersey_number || '-' }}
                                        </template>
                                        <template v-else>
                                            -
                                        </template>
                                    </td>
                                    <td class="px-3 py-2 text-right">
                                        <button type="button" class="rounded-full border border-emerald-200 bg-white px-3 py-1 text-xs font-bold uppercase text-emerald-700 hover:bg-emerald-50" @click="populateEdit(user)">
                                            Edit
                                        </button>
                                        <button
                                            v-if="user.is_active"
                                            type="button"
                                            class="ms-1 rounded-full border border-amber-200 bg-amber-50 px-3 py-1 text-xs font-bold uppercase text-amber-700 hover:bg-amber-100"
                                            @click="deactivateUser(user)"
                                        >
                                            Deactivate
                                        </button>
                                        <button
                                            v-else
                                            type="button"
                                            class="ms-1 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-bold uppercase text-emerald-700 hover:bg-emerald-100"
                                            @click="activateUser(user)"
                                        >
                                            Activate
                                        </button>
                                        <button
                                            type="button"
                                            class="ms-1 rounded-full border border-red-200 bg-red-50 px-3 py-1 text-xs font-bold uppercase text-red-700 hover:bg-red-100"
                                            @click="deleteUser(user)"
                                        >
                                            Delete
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
