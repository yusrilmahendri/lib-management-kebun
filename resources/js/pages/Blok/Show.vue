<script setup lang="ts">
import AppLayout from '../../components/AppLayout.vue';
import { formatIndonesianDate } from '../../dates';
defineProps<{blok:any;history:any[]}>();
</script>
<template><AppLayout><h1 class="text-2xl font-bold mb-6">{{blok.nama}}</h1><p class="mb-4 text-slate-500">{{blok.lokasi||'-'}}</p><div class="bg-white border rounded-xl"><div v-for="h in history" :key="h.id" class="p-4 border-b">{{h.pekerjaan?.jenis_pekerjaan?.nama}} · {{h.pekerjaan?.tanggal ? formatIndonesianDate(h.pekerjaan.tanggal) : '-'}} · {{h.pekerjaan?.status}}</div></div></AppLayout></template>
