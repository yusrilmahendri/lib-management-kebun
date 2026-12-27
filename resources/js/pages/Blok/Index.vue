<script setup lang="ts">
import AppLayout from '../../components/AppLayout.vue';
import { Link } from '@inertiajs/vue3';
defineProps<{blok:any}>();
</script>
<template><AppLayout><h1 class="text-2xl font-bold mb-6">Master Blok Kebun</h1><div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm"><div v-for="b in blok.data" :key="b.id" class="p-5 border-b border-slate-100 flex justify-between"><div><b>{{b.nama}}</b><p class="text-sm text-slate-500">{{b.lokasi||'-'}}</p></div><Link :href="`/blok-kebun/${b.id}`" class="text-emerald-700 font-medium">Riwayat</Link></div></div></AppLayout></template>
