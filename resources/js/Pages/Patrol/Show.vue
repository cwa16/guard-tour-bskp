<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { onMounted } from 'vue';
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

const props = defineProps({
    patrol: Object, // Data patrol_log beserta relasi user, checkpoint, checklist, dan incidents
});

onMounted(() => {
    // Inisialisasi Peta Lokasi Scan
    const map = L.map('detail-map').setView([props.patrol.scanned_lat, props.patrol.scanned_lng], 18);

    L.tileLayer('http://{s}.google.com/vt/lyrs=s,h&x={x}&y={y}&z={z}', {
        maxZoom: 20,
        subdomains: ['mt0', 'mt1', 'mt2', 'mt3'],
        attribution: '&copy; Google Maps'
    }).addTo(map);

    // Marker Lokasi Scan Satpam
    const scanMarker = L.marker([props.patrol.scanned_lat, props.patrol.scanned_lng]).addTo(map)
        .bindPopup("Lokasi Scan Satpam").openPopup();

    // Marker Lokasi Pos Sebenarnya
    const cpMarker = L.circle([props.patrol.checkpoint.latitude, props.patrol.checkpoint.longitude], {
        color: 'blue',
        fillColor: '#30f',
        fillOpacity: 0.2,
        radius: props.patrol.checkpoint.radius_meter
    }).addTo(map);

    // Garis penghubung jika di luar radius
    if (!props.patrol.is_within_radius) {
        L.polyline([
            [props.patrol.scanned_lat, props.patrol.scanned_lng],
            [props.patrol.checkpoint.latitude, props.patrol.checkpoint.longitude]
        ], { color: 'red', weight: 3, dashArray: '10, 10' }).addTo(map);
    }
});
</script>

<template>
    <Head title="Detail Patroli" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">Detail Laporan Patroli</h2>
                <Link :href="route('dashboard')" class="text-sm text-blue-600 hover:underline">← Kembali ke Dashboard</Link>
            </div>
        </template>

        <div class="py-12 bg-gray-50">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

                    <div class="lg:col-span-1 space-y-6">
                        <div class="bg-white overflow-hidden shadow sm:rounded-lg p-6">
                            <h3 class="text-lg font-bold border-b pb-2 mb-4 text-gray-700">Informasi Personel</h3>
                            <div class="space-y-3">
                                <div>
                                    <label class="text-xs text-gray-500 block">Nama Satpam</label>
                                    <span class="font-semibold text-gray-900">{{ patrol.user.name }}</span>
                                </div>
                                <div>
                                    <label class="text-xs text-gray-500 block">Waktu Scan</label>
                                    <span class="font-semibold text-gray-900">{{ new Date(patrol.scanned_at).toLocaleString('id-ID') }}</span>
                                </div>
                                <div>
                                    <label class="text-xs text-gray-500 block">Titik Lokasi (Checkpoint)</label>
                                    <span class="font-semibold text-blue-600">{{ patrol.checkpoint.name }}</span>
                                </div>
                                <div class="pt-2">
                                    <label class="text-xs text-gray-500 block mb-1">Status Kehadiran</label>
                                    <span v-if="patrol.is_within_radius" class="px-3 py-1 bg-green-100 text-green-700 rounded-full text-xs font-bold">
                                        ✅ SESUAI RADIUS ({{ patrol.distance_from_target }}m)
                                    </span>
                                    <span v-else class="px-3 py-1 bg-red-100 text-red-700 rounded-full text-xs font-bold">
                                        ⚠️ DI LUAR RADIUS ({{ patrol.distance_from_target }}m)
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="bg-white overflow-hidden shadow sm:rounded-lg p-4">
                            <h3 class="text-sm font-bold mb-3 text-gray-700 italic">Koordinat GPS</h3>
                            <div id="detail-map" class="w-full h-64 rounded-md border"></div>
                        </div>
                    </div>

                    <div class="lg:col-span-2 space-y-6">

                    <div class="bg-white overflow-hidden shadow sm:rounded-lg p-6">
                        <h3 class="text-lg font-bold border-b pb-2 mb-4 text-gray-700">Hasil Pemeriksaan (Checklist)</h3>

                        <div v-if="patrol.checklist && Object.keys(patrol.checklist).length > 0" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div v-for="(val, key) in patrol.checklist" :key="key"
                                v-show="!['id', 'patrol_log_id', 'created_at', 'updated_at', 'others_note'].includes(key)"
                                class="flex items-center justify-between p-3 border rounded-lg">

                                <span class="capitalize text-gray-600 font-medium">{{ key.replace(/_/g, ' ') }}</span>

                                <span v-if="val == 'yes' || val == 1 || val === true" class="text-green-600 font-bold flex items-center">
                                    <svg class="w-4 h-4 mr-1" fill="currentColor" viewBox="0 0 20 20"><path d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"/></svg>
                                    YA
                                </span>
                                <span v-else class="text-red-600 font-bold flex items-center">
                                    <svg class="w-4 h-4 mr-1" fill="currentColor" viewBox="0 0 20 20"><path d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z"/></svg>
                                    TIDAK
                                </span>
                            </div>
                        </div>

                        <div v-if="patrol.checklist" class="mt-6 p-4 bg-gray-50 rounded-lg border border-dashed text-sm">
                            <label class="text-gray-400 block mb-1 uppercase font-bold text-[10px]">Catatan Tambahan:</label>
                            <p class="text-gray-700 italic">{{ patrol.checklist.others_note || 'Tidak ada catatan.' }}</p>
                        </div>

                        <div v-else class="text-center py-10 border-2 border-dashed rounded-lg">
                            <p class="text-gray-400">Data checklist tidak termuat. Periksa relasi database.</p>
                        </div>
                    </div>

                    <div class="bg-white overflow-hidden shadow sm:rounded-lg p-6">
                        <h3 class="text-lg font-bold border-b pb-2 mb-4 text-gray-700">Foto Temuan Lapangan</h3>

                        <div v-if="patrol.incidents && patrol.incidents.length > 0" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div v-for="incident in patrol.incidents" :key="incident.id" class="border rounded-lg overflow-hidden shadow-sm">
                                <img :src="'/storage/' + incident.photo_path" class="w-full h-48 object-cover hover:scale-105 transition duration-300" />
                                <div class="p-3 bg-white">
                                    <p class="text-xs font-bold text-gray-800">{{ incident.description || 'Tanpa keterangan' }}</p>
                                </div>
                            </div>
                        </div>

                        <div v-else class="text-center py-10 text-gray-400 italic border-2 border-dashed rounded-lg">
                            <div class="flex flex-col items-center">
                                <span class="text-3xl mb-2">✅</span>
                                <p>Patroli Aman. Tidak ada temuan/foto insiden.</p>
                            </div>
                        </div>
                    </div>

                </div>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
