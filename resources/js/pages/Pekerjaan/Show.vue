<script setup lang="ts">
import AppLayout from '../../components/AppLayout.vue';
import { useForm } from '@inertiajs/vue3';
const props=defineProps<{pekerjaan:any}>();
const form=useForm({status:props.pekerjaan.status,catatan:''});
const update=()=>form.patch(`/pekerjaan/${props.pekerjaan.id}`);
</script>
<template><AppLayout><h1 class="text-2xl font-bold mb-6">Detail Pekerjaan</h1><div class="bg-white border rounded-xl p-5 max-w-4xl"><p class="text-slate-500">{{pekerjaan.tanggal}}</p><h2 class="text-xl font-bold">{{pekerjaan.jenis_pekerjaan?.nama}}</h2><p class="mt-2">{{pekerjaan.deskripsi||'-'}}</p><section class="mt-5"><h3 class="font-bold">Pekerja</h3><p v-for="p in pekerjaan.penugasans" :key="p.id" class="border-t py-2">{{p.pekerja?.nama}}</p></section><section class="mt-5"><h3 class="font-bold">Blok</h3><p v-for="b in pekerjaan.bloks" :key="b.id" class="border-t py-2">{{b.blok?.nama}}</p></section><form @submit.prevent="update" class="mt-6 flex gap-2"><select v-model="form.status" class="border rounded px-3 py-2"><option value="direncanakan">Direncanakan</option><option value="sedang_dikerjakan">Sedang dikerjakan</option><option value="selesai">Selesai</option><option value="dilanjutkan">Dilanjutkan</option><option value="dibatalkan">Dibatalkan</option></select><button class="bg-emerald-700 text-white rounded px-4 py-2">Update Status</button></form></div></AppLayout></template>
