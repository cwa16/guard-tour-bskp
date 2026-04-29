<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { ref, watch } from 'vue';

const props = defineProps({
    attendanceUsers: Array,
});

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
    role: 'security',
});

// Fitur Auto-Fill saat memilih karyawan dari DB Absensi
const selectedUserId = ref('');
watch(selectedUserId, (newId) => {
    const user = props.attendanceUsers.find(u => u.id == newId);
    if (user) {
        form.name = user.name;
        form.email = user.email;
    }
});

const submit = () => {
    form.post(route('users.store'));
};
</script>

<template>

    <Head title="Tambah Akun Mobile" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-bold text-2xl text-slate-800 leading-tight">Manajemen Akun Mobile</h2>
            <p class="text-sm text-slate-500">Daftarkan personel Security & IT ke sistem patroli</p>
        </template>

        <div class="py-12 bg-slate-50 min-h-screen">
            <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white shadow-sm rounded-2xl border border-slate-100 overflow-hidden">
                    <div class="p-8">
                        <form @submit.prevent="submit" class="space-y-6">

                            <div>
                                <label
                                    class="block text-xs font-bold text-slate-400 uppercase tracking-widest mb-2">Pilih
                                    Personel (Source: BSKP Attendance)</label>
                                <select v-model="selectedUserId"
                                    class="w-full rounded-xl border-slate-200 text-slate-700 focus:ring-blue-500 focus:border-blue-500 shadow-sm transition">
                                    <option value="" disabled>-- Cari Nama Karyawan --</option>
                                    <option v-for="user in attendanceUsers" :key="user.id" :value="user.id">
                                        [{{ user.dept }}] - {{ user.name }}
                                    </option>
                                </select>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pt-4 border-t border-slate-50">
                                <div>
                                    <label
                                        class="block text-xs font-bold text-slate-400 uppercase tracking-widest mb-2">Nama
                                        Lengkap</label>
                                    <input v-model="form.name" type="text"
                                        class="w-full rounded-xl border-slate-200 shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                        required>
                                </div>

                                <div>
                                    <label
                                        class="block text-xs font-bold text-slate-400 uppercase tracking-widest mb-2">Alamat
                                        Email</label>
                                    <input v-model="form.email" type="email"
                                        class="w-full rounded-xl border-slate-200 shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                        required>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <label
                                        class="block text-xs font-bold text-slate-400 uppercase tracking-widest mb-2">Password
                                        Baru</label>
                                    <input v-model="form.password" type="password"
                                        class="w-full rounded-xl border-slate-200 shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                        required>
                                </div>

                                <div>
                                    <label
                                        class="block text-xs font-bold text-slate-400 uppercase tracking-widest mb-2">Ulangi
                                        Password</label>
                                    <input v-model="form.password_confirmation" type="password"
                                        class="w-full rounded-xl border-slate-200 shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                        required>
                                </div>
                            </div>

                            <div>
                                <label
                                    class="block text-xs font-bold text-slate-400 uppercase tracking-widest mb-2">Role
                                    Aplikasi</label>
                                <div class="flex space-x-4">
                                    <label class="flex-1 cursor-pointer group">
                                        <input type="radio" v-model="form.role" value="security" class="hidden">
                                        <div :class="form.role === 'security' ? 'bg-blue-50 border-blue-500 ring-1 ring-blue-500' : 'bg-white border-slate-200'"
                                            class="p-4 border rounded-xl text-center transition-all duration-200">
                                            <span class="block font-bold text-slate-700">Security</span>
                                            <small class="text-slate-400">Akses aplikasi mobile & scan QR</small>
                                        </div>
                                    </label>
                                    <label class="flex-1 cursor-pointer group">
                                        <input type="radio" v-model="form.role" value="admin" class="hidden">
                                        <div :class="form.role === 'admin' ? 'bg-emerald-50 border-emerald-500 ring-1 ring-emerald-500' : 'bg-white border-slate-200'"
                                            class="p-4 border rounded-xl text-center transition-all duration-200">
                                            <span class="block font-bold text-slate-700">Admin/IT</span>
                                            <small class="text-slate-400">Akses dashboard & monitoring</small>
                                        </div>
                                    </label>
                                </div>
                            </div>

                            <div class="flex items-center justify-end space-x-4 pt-6">
                                <button type="button" @click="$inertia.get(route('dashboard'))"
                                    class="px-6 py-2.5 text-sm font-bold text-slate-400 hover:text-slate-600 transition">Batal</button>
                                <button type="submit" :disabled="form.processing"
                                    class="px-8 py-2.5 bg-blue-600 text-white rounded-xl text-sm font-bold shadow-lg shadow-blue-200 hover:bg-blue-700 transition transform active:scale-95">
                                    {{ form.processing ? 'Menyimpan...' : 'Buat Akun Sekarang' }}
                                </button>
                            </div>

                        </form>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
