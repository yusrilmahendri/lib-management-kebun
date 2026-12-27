<script setup lang="ts">
import AppLayout from '../../components/AppLayout.vue';
import { useForm } from '@inertiajs/vue3';
import { Plus, Sprout } from '@lucide/vue';
defineProps<{jenis:any}>();
const form=useForm({nama:'',deskripsi:'',satuan:'Pokok',aktif:true});
const submit=()=>form.post('/jenis-pekerjaan',{onSuccess:()=>form.reset()});
</script>
<template>
<AppLayout>
<header class="mb-6"><p class="text-xs font-bold uppercase tracking-[0.16em] text-emerald-600">Master data</p><h1 class="mt-1 text-2xl font-bold text-slate-900">Jenis Pekerjaan</h1></header>
<div class="grid gap-5 lg:grid-cols-[340px_minmax(0,1fr)]">
<form @submit.prevent="submit" class="h-fit rounded-2xl border border-slate-200/70 bg-white p-5 shadow-[0_6px_22px_rgba(15,61,46,.035)]">
<div class="mb-4 flex items-center gap-3"><div class="grid h-10 w-10 place-items-center rounded-xl bg-emerald-50 text-emerald-700"><Plus :size="19"/></div><div><h2 class="font-bold">Jenis pekerjaan baru</h2><p class="text-xs text-slate-500">Tambahkan aktivitas lapangan</p></div></div>
<div class="space-y-3"><input v-model="form.nama" placeholder="Nama jenis pekerjaan" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 outline-none focus:border-emerald-500"><textarea v-model="form.deskripsi" placeholder="Deskripsi" class="min-h-20 w-full rounded-xl border border-slate-200 px-3 py-2.5 outline-none focus:border-emerald-500"></textarea><select v-model="form.satuan" class="w-full rounded-xl border border-slate-200 px-3 py-2.5"><option>Pokok</option><option>Tidak ada</option><option>Kilogram</option><option>Karung</option><option>Hektare</option><option>Meter</option><option>Liter</option><option>Unit</option></select><label class="flex items-center gap-2 text-sm"><input type="checkbox" v-model="form.aktif" class="accent-emerald-700">Aktif digunakan</label><button class="flex w-full items-center justify-center gap-2 rounded-xl bg-[#064e3b] py-2.5 font-bold text-white"><Plus :size="17"/>Simpan Jenis</button></div>
</form>
<section class="overflow-hidden rounded-2xl border border-slate-200/70 bg-white shadow-[0_6px_22px_rgba(15,61,46,.035)]"><div class="flex items-center justify-between border-b border-slate-100 px-5 py-4"><h2 class="font-bold">Daftar jenis pekerjaan</h2><span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-600">{{jenis.data.length}}</span></div><div v-for="j in jenis.data" :key="j.id" class="flex items-center gap-3 border-b border-slate-100 px-5 py-4 last:border-0"><div class="grid h-10 w-10 place-items-center rounded-xl bg-emerald-50 text-emerald-700"><Sprout :size="18"/></div><div class="min-w-0 flex-1"><p class="font-bold text-slate-800">{{j.nama}}</p><p class="truncate text-xs text-slate-500">{{j.deskripsi||j.satuan}}</p></div><div class="text-right"><span :class="j.aktif?'bg-emerald-50 text-emerald-700':'bg-slate-100 text-slate-500'" class="rounded-full px-2.5 py-1 text-xs font-bold">{{j.aktif?'Aktif':'Nonaktif'}}</span><p class="mt-1 text-xs text-slate-400">{{j.satuan}}</p></div></div></section>
</div>
</AppLayout>
</template>
