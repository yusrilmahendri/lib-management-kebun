<script setup lang="ts">
import AppLayout from '../../components/AppLayout.vue';
import { formatIndonesianDate, formatIndonesianDateTime } from '../../dates';
defineProps<{pekerja:any;upahPanen:any[]}>();
</script>
<template><AppLayout><h1 class="text-2xl font-bold mb-6">{{pekerja.nama}}</h1><div class="grid md:grid-cols-2 gap-6"><section class="bg-white border rounded-xl p-5"><h2 class="font-bold mb-3">Riwayat Upah Harian</h2><div v-for="u in pekerja.upah_harian" :key="u.id" class="border-t py-2"><time>{{formatIndonesianDate(u.tanggal)}}</time> · Rp{{Number(u.total_upah).toLocaleString('id-ID')}}</div></section><section class="bg-white border rounded-xl p-5"><h2 class="font-bold mb-3">Riwayat Upah Panen (Read-only)</h2><div v-for="u in upahPanen" :key="u.id" class="border-t py-2">{{u.created_at ? formatIndonesianDateTime(u.created_at) : '-'}} · Rp{{Number(u.total_upah||0).toLocaleString('id-ID')}}</div><p v-if="!upahPanen.length" class="text-slate-500">Tidak ada data atau koneksi panen tidak tersedia.</p></section></div></AppLayout></template>
