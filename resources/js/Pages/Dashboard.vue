<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { onMounted, ref } from 'vue';

// Import CSS dan JS Leaflet
import 'leaflet/dist/leaflet.css';
import L from 'leaflet';

const props = defineProps({
    stats: Object,
    checkpoints: Array,
    recent_patrols: Array,
});

// State reactive agar UI update otomatis saat ada broadcast
const activePatrols = ref([...props.recent_patrols]);
const liveStats = ref({ ...props.stats });
let map = null;

// --- FUNGSI NAVIGASI KE DETAIL ---
const goToDetail = (id) => {
    router.get(route('patrol.show', id));
};

// --- FUNGSI MENGGAMBAR TITIK SCAN ---
const drawPatrolMarker = (log) => {
    if (!map) return;

    const scanIconClass = log.is_within_radius ? 'radar-emerald' : 'radar-rose';

    const scanIcon = L.divIcon({
        className: 'bg-transparent',
        html: `<div class="w-4 h-4 ${scanIconClass}"></div>`,
        iconSize: [16, 16],
        iconAnchor: [8, 8]
    });

    const scanMarker = L.marker([log.scanned_lat, log.scanned_lng], { icon: scanIcon }).addTo(map);

    // Tampilan Popup Enterprise
    let popupContent = `
        <div class="p-2 min-w-[160px] font-sans">
            <div class="flex items-center space-x-2 border-b border-gray-100 pb-2 mb-2">
                <div class="bg-blue-50 p-1.5 rounded-full text-blue-600">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                </div>
                <div>
                    <b class="text-slate-800 text-sm block leading-tight">${log.user.name}</b>
                    <small class="text-slate-500">${new Date(log.scanned_at).toLocaleTimeString('id-ID')}</small>
                </div>
            </div>
            <div class="text-sm mb-1 text-slate-700">
                <span class="text-slate-400 text-xs uppercase font-bold tracking-wider block">Lokasi Pos</span>
                <span class="font-semibold">${log.checkpoint.name}</span>
            </div>
            <div class="mt-2 text-xs px-2 py-1 rounded border ${log.is_within_radius ? 'bg-emerald-50 border-emerald-200 text-emerald-700' : 'bg-rose-50 border-rose-200 text-rose-700'} font-bold text-center">
                ${log.is_within_radius ? '✅ Sesuai Radius' : '⚠️ Pelanggaran Jarak'} (${log.distance_from_target}m)
            </div>
        </div>
    `;

    scanMarker.bindPopup(popupContent, { className: 'enterprise-popup' });
};

onMounted(() => {
    // 1. Inisialisasi Peta
    const centerLat = props.checkpoints.length > 0 ? props.checkpoints[0].latitude : -3.3194;
    const centerLng = props.checkpoints.length > 0 ? props.checkpoints[0].longitude : 114.5908;

    map = L.map('patrol-map', { zoomControl: false }).setView([centerLat, centerLng], 17);

    // Pindahkan posisi kontrol zoom agar lebih rapi
    L.control.zoom({ position: 'bottomright' }).addTo(map);

    // 2. Google Satellite Hybrid
    L.tileLayer('http://{s}.google.com/vt/lyrs=s,h&x={x}&y={y}&z={z}', {
        maxZoom: 20,
        subdomains: ['mt0', 'mt1', 'mt2', 'mt3'],
    }).addTo(map);

    // 3. Measure Tool (Geoman)
    if (map.pm) {
        map.pm.addControls({
            position: 'topright',
            drawPolyline: true,
            drawPolygon: true,
            removalMode: true,
            drawMarker: false,
            drawCircleMarker: false,
            drawRectangle: false,
            drawCircle: false,
            editMode: false,
            dragMode: false,
            cutPolygon: false,
        });
    }

    // 4. Marker Pos & Radius Area
    const defaultIcon = L.icon({
        iconUrl: 'https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-blue.png',
        shadowUrl: 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/images/marker-shadow.png',
        iconSize: [25, 41],
        iconAnchor: [12, 41],
    });

    props.checkpoints.forEach(cp => {
        L.circle([cp.latitude, cp.longitude], {
            color: '#3b82f6',
            fillOpacity: 0.15,
            weight: 2,
            dashArray: '5, 5', // Efek garis putus-putus pada batas area agar lebih keren
            radius: cp.radius_meter
        }).addTo(map);

        L.marker([cp.latitude, cp.longitude], { icon: defaultIcon })
            .addTo(map)
            .bindTooltip(`<span class="font-bold tracking-wide">${cp.name}</span>`, {
                permanent: true,
                direction: 'top',
                offset: [0, -40],
                className: 'enterprise-tooltip'
            });
    });

    // 5. Gambar data awal
    activePatrols.value.forEach(log => drawPatrolMarker(log));

    // 6. Echo Listener
    if (window.Echo) {
        window.Echo.channel('patrol-channel')
            .listen('.patrol.new', (e) => {
                const newLog = e.patrolLog;
                activePatrols.value.unshift(newLog);
                if (activePatrols.value.length > 5) activePatrols.value.pop();
                liveStats.value.patrols_today++;

                drawPatrolMarker(newLog);
                map.flyTo([newLog.scanned_lat, newLog.scanned_lng], 18, { duration: 1.5 });
            });
    }
});
</script>

<template>

    <Head title="Security Dashboard" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="font-bold text-2xl text-slate-800 leading-tight tracking-tight">Security Command Center
                    </h2>
                    <p class="text-sm text-slate-500 mt-1">Sistem Pemantauan Patroli Real-time BSKP</p>
                </div>
                <div
                    class="flex items-center space-x-2 text-emerald-600 bg-emerald-50 px-3 py-1.5 rounded-full border border-emerald-100 shadow-sm">
                    <span class="relative flex h-2.5 w-2.5">
                        <span
                            class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-emerald-500"></span>
                    </span>
                    <span class="text-xs font-bold uppercase tracking-wider">System Live</span>
                </div>
            </div>
        </template>

        <div class="py-8 bg-slate-50 min-h-screen">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-8">

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div
                        class="bg-white p-6 shadow-sm rounded-2xl border border-slate-100 flex items-center justify-between hover:shadow-md transition-shadow duration-300">
                        <div>
                            <div class="text-xs font-bold text-slate-400 uppercase tracking-widest mb-1">Total Pos Area
                            </div>
                            <div class="text-3xl font-extrabold text-slate-800">{{ liveStats.total_checkpoints }}</div>
                        </div>
                        <div class="bg-blue-50 p-4 rounded-xl text-blue-600">
                            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z">
                                </path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                            </svg>
                        </div>
                    </div>

                    <div
                        class="bg-white p-6 shadow-sm rounded-2xl border border-slate-100 flex items-center justify-between hover:shadow-md transition-shadow duration-300">
                        <div>
                            <div class="text-xs font-bold text-slate-400 uppercase tracking-widest mb-1">Patroli Hari
                                Ini</div>
                            <div class="text-3xl font-extrabold text-emerald-600">{{ liveStats.patrols_today }}</div>
                        </div>
                        <div class="bg-emerald-50 p-4 rounded-xl text-emerald-600">
                            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </div>
                    </div>

                    <div
                        class="bg-white p-6 shadow-sm rounded-2xl border border-slate-100 flex items-center justify-between hover:shadow-md transition-shadow duration-300 relative overflow-hidden">
                        <div v-if="liveStats.open_incidents > 0"
                            class="absolute right-0 top-0 w-16 h-16 bg-rose-100 rounded-bl-full opacity-50"></div>

                        <div class="z-10">
                            <div class="text-xs font-bold text-slate-400 uppercase tracking-widest mb-1">Insiden Terbuka
                            </div>
                            <div class="text-3xl font-extrabold text-rose-600">{{ liveStats.open_incidents }}</div>
                        </div>
                        <div class="bg-rose-50 p-4 rounded-xl text-rose-600 z-10">
                            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z">
                                </path>
                            </svg>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">

                    <div
                        class="lg:col-span-2 bg-white shadow-sm rounded-2xl border border-slate-100 overflow-hidden flex flex-col">
                        <div
                            class="px-6 py-4 border-b border-slate-100 bg-slate-50/50 flex justify-between items-center">
                            <h3 class="font-bold text-slate-800 flex items-center">
                                <svg class="w-5 h-5 mr-2 text-slate-400" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7">
                                    </path>
                                </svg>
                                Peta Area Patroli
                            </h3>
                        </div>
                        <div class="p-2 flex-grow">
                            <div id="patrol-map" class="w-full h-[500px] rounded-xl border border-slate-200 z-10">
                                <div
                                    class="lg:col-span-2 bg-white shadow-sm rounded-2xl border border-slate-100 overflow-hidden flex flex-col">
                                    <div
                                        class="px-6 py-4 border-b border-slate-100 bg-slate-50/50 flex justify-between items-center">
                                        <h3 class="font-bold text-slate-800 flex items-center">
                                            <svg class="w-5 h-5 mr-2 text-slate-400" fill="none" stroke="currentColor"
                                                viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7">
                                                </path>
                                            </svg>
                                            Peta Area Patroli
                                        </h3>
                                    </div>
                                    <div class="p-2 flex-grow relative">
                                        <div id="patrol-map"
                                            class="w-full h-[500px] rounded-xl border border-slate-200 z-10">
                                        </div>

                                        <div
                                            class="absolute bottom-20 left-6 z-[1000] bg-white/90 backdrop-blur-md p-4 rounded-xl border border-slate-200 shadow-xl max-w-[200px]">
                                            <h4
                                                class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-3 border-b border-slate-100 pb-2">
                                                Legenda Peta</h4>
                                            <div class="space-y-3">
                                                <div class="flex items-center space-x-3">
                                                    <img src="https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-blue.png"
                                                        class="h-5 w-auto" />
                                                    <span class="text-xs font-semibold text-slate-700">Pos
                                                        Checkpoint</span>
                                                </div>
                                                <div class="flex items-center space-x-3">
                                                    <div
                                                        class="w-5 h-5 rounded-full border-2 border-blue-400 border-dashed bg-blue-400/10">
                                                    </div>
                                                    <span class="text-xs font-semibold text-slate-700">Radius
                                                        Monitoring</span>
                                                </div>
                                                <div class="flex items-center space-x-3">
                                                    <div
                                                        class="w-4 h-4 rounded-full bg-emerald-500 shadow-[0_0_8px_rgba(16,185,129,0.6)] border-2 border-white">
                                                    </div>
                                                    <span class="text-xs font-semibold text-slate-700">Scan Valid
                                                        (In)</span>
                                                </div>
                                                <div class="flex items-center space-x-3">
                                                    <div
                                                        class="w-4 h-4 rounded-full bg-rose-500 shadow-[0_0_8px_rgba(244,63,94,0.6)] border-2 border-white">
                                                    </div>
                                                    <span class="text-xs font-semibold text-slate-700">Scan Luar
                                                        (Out)</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>

                    <div
                        class="lg:col-span-1 bg-white shadow-sm rounded-2xl border border-slate-100 flex flex-col overflow-hidden">
                        <div
                            class="px-6 py-4 border-b border-slate-100 bg-slate-50/50 flex justify-between items-center">
                            <h3 class="font-bold text-slate-800 flex items-center">
                                <svg class="w-5 h-5 mr-2 text-slate-400" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                                Log Aktivitas Terkini
                            </h3>
                        </div>

                        <div class="overflow-y-auto max-h-[500px] p-2">
                            <table class="w-full text-sm text-left">
                                <tbody class="divide-y divide-slate-100">
                                    <tr v-if="activePatrols.length === 0">
                                        <td class="px-6 py-10 text-center text-slate-400 font-medium">Belum ada data
                                            patroli
                                            masuk.</td>
                                    </tr>
                                    <tr v-for="log in activePatrols" :key="log.id" @click="goToDetail(log.id)"
                                        class="hover:bg-slate-50 cursor-pointer transition-colors duration-200 group rounded-xl">
                                        <td class="p-4 rounded-l-xl">
                                            <div class="flex items-center space-x-3">
                                                <div
                                                    class="flex-shrink-0 w-10 h-10 rounded-full bg-blue-100 flex items-center justify-center text-blue-600 font-bold border border-blue-200 group-hover:bg-blue-600 group-hover:text-white transition-colors">
                                                    {{ log.user.name.charAt(0).toUpperCase() }}
                                                </div>
                                                <div>
                                                    <div class="font-bold text-slate-800">{{ log.user.name }}</div>
                                                    <div class="text-xs text-slate-500 font-medium">{{
                                                        log.checkpoint.name }}
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="p-4 text-right rounded-r-xl">
                                            <div class="text-xs text-slate-500 mb-1.5">{{ new
                                                Date(log.scanned_at).toLocaleTimeString('id-ID', {
                                                    hour: '2-digit',
                                                    minute: '2-digit'
                                                }) }}</div>
                                            <span v-if="log.is_within_radius"
                                                class="inline-flex items-center px-2.5 py-0.5 rounded-md text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                <svg class="w-3 h-3 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                                    <path fill-rule="evenodd"
                                                        d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"
                                                        clip-rule="evenodd"></path>
                                                </svg>
                                                {{ log.distance_from_target }}m
                                            </span>
                                            <span v-else
                                                class="inline-flex items-center px-2.5 py-0.5 rounded-md text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                                <svg class="w-3 h-3 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                                    <path fill-rule="evenodd"
                                                        d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z"
                                                        clip-rule="evenodd"></path>
                                                </svg>
                                                {{ log.distance_from_target }}m
                                            </span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                            <div v-if="activePatrols.length > 0" class="p-3 text-center">
                                <span class="text-xs text-slate-400">Pilih baris untuk melihat foto & detail
                                    form.</span>
                            </div>
                        </div>
                    </div>

                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style>
/* Enterprise Leaflet Tweaks */
.enterprise-popup .leaflet-popup-content-wrapper {
    border-radius: 12px;
    padding: 0;
    box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
    border: 1px solid #f1f5f9;
}

.enterprise-popup .leaflet-popup-tip {
    background: #fff;
    border-top: 1px solid #f1f5f9;
    border-left: 1px solid #f1f5f9;
}

.enterprise-tooltip {
    background: rgba(255, 255, 255, 0.95) !important;
    border: 1px solid #e2e8f0 !important;
    color: #334155 !important;
    font-size: 11px !important;
    border-radius: 6px !important;
    padding: 4px 10px !important;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1) !important;
}

/* Elegant Radar Animations */
.radar-emerald {
    background: #10b981;
    border-radius: 50%;
    box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7);
    animation: pulse-emerald 2s infinite;
    border: 2px solid white;
}

.radar-rose {
    background: #f43f5e;
    border-radius: 50%;
    box-shadow: 0 0 0 0 rgba(244, 63, 94, 0.7);
    animation: pulse-rose 1.5s infinite;
    border: 2px solid white;
}

@keyframes pulse-emerald {
    0% {
        transform: scale(0.9);
        box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.6);
    }

    70% {
        transform: scale(1.1);
        box-shadow: 0 0 0 12px rgba(16, 185, 129, 0);
    }

    100% {
        transform: scale(0.9);
        box-shadow: 0 0 0 0 rgba(16, 185, 129, 0);
    }
}

@keyframes pulse-rose {
    0% {
        transform: scale(0.9);
        box-shadow: 0 0 0 0 rgba(244, 63, 94, 0.6);
    }

    70% {
        transform: scale(1.2);
        box-shadow: 0 0 0 15px rgba(244, 63, 94, 0);
    }

    100% {
        transform: scale(0.9);
        box-shadow: 0 0 0 0 rgba(244, 63, 94, 0);
    }
}

.bg-transparent {
    background: transparent !important;
    border: none !important;
}
</style>
