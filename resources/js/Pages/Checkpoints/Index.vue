<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { ref, nextTick } from 'vue';

// Import Leaflet
import 'leaflet/dist/leaflet.css';
import L from 'leaflet';

const props = defineProps({ checkpoints: Array });

const isEditing = ref(false);
const showModal = ref(false);

const form = useForm({
    id: null,
    name: '',
    latitude: '',
    longitude: '',
    radius_meter: 20,
});

// Variabel untuk menyimpan instance peta dan marker
let map = null;
let marker = null;

// Fungsi untuk inisialisasi Peta Leaflet di dalam Modal
const initMap = (lat, lng) => {
    // Jika peta sudah pernah dibuat sebelumnya, hapus dulu agar tidak double
    if (map) {
        map.remove();
    }

    map = L.map('picker-map').setView([lat, lng], 17);

    L.tileLayer('http://{s}.google.com/vt/lyrs=s,h&x={x}&y={y}&z={z}', {
        maxZoom: 20,
        subdomains: ['mt0', 'mt1', 'mt2', 'mt3'],
        attribution: '&copy; Google Maps'
    }).addTo(map);

    const defaultIcon = L.icon({
        iconUrl: 'https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-blue.png',
        shadowUrl: 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/images/marker-shadow.png',
        iconSize: [25, 41],
        iconAnchor: [12, 41],
    });

    // Buat marker yang bisa di-drag (digeser)
    marker = L.marker([lat, lng], { icon: defaultIcon, draggable: true }).addTo(map);

    // Event 1: Jika peta di-klik, pindahkan marker ke titik tersebut
    map.on('click', function (e) {
        updateCoordinates(e.latlng.lat, e.latlng.lng);
    });

    // Event 2: Jika marker selesai digeser, update koordinat
    marker.on('dragend', function () {
        const position = marker.getLatLng();
        updateCoordinates(position.lat, position.lng);
    });

    // Trik agar ukuran peta me-refresh otomatis setelah modal terbuka penuh
    setTimeout(() => { map.invalidateSize(); }, 100);
};

// Fungsi update angka ke form otomatis
const updateCoordinates = (lat, lng) => {
    form.latitude = lat.toFixed(6); // Batasi 6 angka di belakang koma
    form.longitude = lng.toFixed(6);
    if (marker) {
        marker.setLatLng([lat, lng]);
    }
};

const openModal = async (item = null) => {
    isEditing.value = !!item;
    form.clearErrors();

    // Default kordinat BSKP kalau tambah titik baru
    let defaultLat = -3.626674;
    let defaultLng = 114.860636;

    if (item) {
        form.id = item.id;
        form.name = item.name;
        form.latitude = item.latitude;
        form.longitude = item.longitude;
        form.radius_meter = item.radius_meter;

        defaultLat = item.latitude;
        defaultLng = item.longitude;
    } else {
        form.reset();
        form.latitude = defaultLat;
        form.longitude = defaultLng;
    }

    showModal.value = true;

    // Tunggu DOM (HTML Modal) selesai di-render oleh Vue, baru panggil Leaflet
    await nextTick();
    initMap(defaultLat, defaultLng);
};

const submit = () => {
    if (isEditing.value) {
        form.put(route('checkpoints.update', form.id), {
            onSuccess: () => (showModal.value = false),
        });
    } else {
        form.post(route('checkpoints.store'), {
            onSuccess: () => (showModal.value = false),
        });
    }
};

const deleteItem = (id) => {
    if (confirm('Hapus titik ini? Semua riwayat tapping terkait akan hilang.')) {
        form.delete(route('checkpoints.destroy', id));
    }
};
</script>

<template>

    <Head title="Master Checkpoint" />
    <AuthenticatedLayout>
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">Master Data Checkpoint</h2>
                <div class="space-x-3">
                    <a :href="route('checkpoints.print-qr')" target="_blank"
                        class="bg-gray-800 text-white px-4 py-2 rounded-lg hover:bg-gray-700 transition text-sm font-medium inline-block">
                        🖨️ Cetak Semua QR
                    </a>
                    <button @click="openModal()"
                        class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition text-sm font-medium">
                        + Tambah Titik
                    </button>
                </div>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-gray-50 uppercase text-xs">
                            <tr>
                                <th class="px-6 py-3">Nama Lokasi</th>
                                <th class="px-6 py-3">Koordinat (Lat, Lng)</th>
                                <th class="px-6 py-3">Radius</th>
                                <th class="px-6 py-3">ID QR (UUID)</th>
                                <th class="px-6 py-3">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="cp in checkpoints" :key="cp.id" class="border-b">
                                <td class="px-6 py-4 font-bold">{{ cp.name }}</td>
                                <td class="px-6 py-4">{{ cp.latitude }}, {{ cp.longitude }}</td>
                                <td class="px-6 py-4">{{ cp.radius_meter }}m</td>
                                <td class="px-6 py-4 text-xs font-mono text-gray-400">{{ cp.location_code }}</td>
                                <td class="px-6 py-4 space-x-2">
                                    <button @click="openModal(cp)" class="text-blue-600 hover:underline">Edit</button>
                                    <button @click="deleteItem(cp.id)"
                                        class="text-red-600 hover:underline">Hapus</button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div v-if="showModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center p-4 z-50">
            <div class="bg-white rounded-xl max-w-2xl w-full p-6 shadow-2xl overflow-y-auto max-h-[90vh]">
                <h3 class="text-lg font-bold mb-4">{{ isEditing ? 'Edit Titik' : 'Tambah Titik Baru' }}</h3>
                <form @submit.prevent="submit" class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium">Nama Lokasi</label>
                        <input v-model="form.name" type="text" class="w-full rounded-md border-gray-300"
                            placeholder="Contoh: Area Factory 1">
                        <div v-if="form.errors.name" class="text-red-500 text-xs mt-1">{{ form.errors.name }}</div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Pilih Lokasi di Peta (Geser pin atau
                            klik
                            area)</label>
                        <div id="picker-map" class="w-full h-64 rounded-md border border-gray-300 z-10"></div>
                        <p class="text-xs text-gray-500 mt-1">Titik tengah otomatis diarahkan ke area BSKP.</p>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium">Latitude</label>
                            <input v-model="form.latitude" type="text" @input="updateMapFromInput"
                                class="w-full rounded-md border-gray-300 bg-gray-50">
                        </div>
                        <div>
                            <label class="block text-sm font-medium">Longitude</label>
                            <input v-model="form.longitude" type="text" @input="updateMapFromInput"
                                class="w-full rounded-md border-gray-300 bg-gray-50">
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium">Radius Toleransi (Meter)</label>
                        <input v-model="form.radius_meter" type="number" class="w-full rounded-md border-gray-300"
                            min="5">
                    </div>

                    <div class="flex justify-end space-x-3 pt-4 border-t mt-4">
                        <button type="button" @click="showModal = false"
                            class="text-gray-500 hover:bg-gray-100 px-4 py-2 rounded-lg">Batal</button>
                        <button type="submit" :disabled="form.processing"
                            class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700">
                            {{ form.processing ? 'Menyimpan...' : 'Simpan Data' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
/* Memastikan Z-index peta tidak menimpa elemen modal lainnya */
#picker-map {
    position: relative;
    z-index: 10;
}
</style>
