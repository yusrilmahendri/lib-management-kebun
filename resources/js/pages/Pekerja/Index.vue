<script setup lang="ts">
import AppLayout from '../../components/AppLayout.vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import { Search, SlidersHorizontal, WalletCards, Eye } from '@lucide/vue';
import { ref } from 'vue';
defineProps<{ pekerja:any; summary:any }>();
const modal=ref(false);const selected=ref<any>(null);
const form=useForm({tarif_harian:0,jenis_kelamin:'',catatan:'',alasan:''});
const openTarif=(p:any)=>{selected.value=p;form.tarif_harian=p.profil?.tarif_harian??0;form.jenis_kelamin=p.profil?.jenis_kelamin??'';form.catatan=p.profil?.catatan??'';modal.value=true};
const submit=()=>form.post(`/pekerja/${selected.value.id}/tarif`,{preserveScroll:true,onSuccess:()=>modal.value=false});
const search=ref('');
const filter=()=>router.get('/pekerja',{search:search.value},{preserveState:true,replace:true});
</script>
<template>
<AppLayout>
<header class="mb-6 flex flex-wrap items-end justify-between gap-4"><div><p class="text-sm font-medium text-emerald-700">Master Data</p><h1 class="mt-1 text-2xl font-bold">Data Pekerja</h1></div></header>
<section class="mb-6 grid grid-cols-2 gap-4 xl:grid-cols-4">
<article v-for="(v,i) in [[summary.total,'Total pekerja'],[summary.terdaftar,'Tarif terdaftar'],[summary.belum,'Belum memiliki tarif'],[pekerja.data.length,'Pada halaman ini']]" :key="i" class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-[0_8px_24px_rgba(15,61,46,.04)]"><p class="text-sm text-slate-500">{{v[1]}}</p><p class="mt-2 text-2xl font-bold">{{v[0]}}</p></article>
</section>
<section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-[0_8px_24px_rgba(15,61,46,.04)]">
<div class="flex flex-wrap items-center gap-3 border-b border-slate-100 p-4"><div class="relative min-w-64 flex-1"><Search class="absolute left-3 top-2.5 text-slate-400" :size="18"/><input v-model="search" @input="filter" placeholder="Cari nama pekerja" class="w-full rounded-xl border border-slate-200 py-2 pl-10 pr-3 outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100"></div><SlidersHorizontal :size="18" class="text-slate-400"/></div>
<div class="overflow-x-auto"><table class="w-full text-sm"><thead class="bg-slate-50/80 text-slate-500"><tr><th class="px-5 py-3 text-left">Nama Pekerja</th><th>Jenis Kelamin</th><th>Tarif Harian</th><th>Status Tarif</th><th class="px-5 text-right">Aksi</th></tr></thead><tbody><tr v-for="p in pekerja.data" :key="p.id" class="border-t border-slate-100 hover:bg-emerald-50/30"><td class="px-5 py-4"><Link :href="`/pekerja/${p.id}`" class="font-semibold text-slate-800">{{p.nama}}</Link></td><td>{{p.profil?.jenis_kelamin||'-'}}</td><td>{{p.profil?.tarif_harian?`Rp${Number(p.profil.tarif_harian).toLocaleString('id-ID')}`:'-'}}</td><td><span :class="p.profil?.tarif_harian?'bg-emerald-100 text-emerald-700':'bg-amber-100 text-amber-700'" class="rounded-full px-2.5 py-1 text-xs font-semibold">{{p.profil?.tarif_harian?'Terdaftar':'Tarif belum diatur'}}</span></td><td class="px-5 py-4 text-right"><button @click="openTarif(p)" class="mr-3 inline-flex items-center gap-1 text-emerald-700"><WalletCards :size="16"/>Tarif</button><Link :href="`/pekerja/${p.id}`" class="inline-flex items-center gap-1 text-slate-600"><Eye :size="16"/>Detail</Link></td></tr></tbody></table></div>
</section>
<div v-if="modal" class="fixed inset-0 z-[60] grid place-items-center bg-[#052e25]/40 p-4" @click.self="modal=false"><form @submit.prevent="submit" class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl"><h2 class="text-lg font-bold">Pengaturan Tarif</h2><p class="mb-5 mt-1 text-sm text-slate-500">{{selected?.nama}}</p><div class="space-y-3"><select v-model="form.jenis_kelamin" class="w-full rounded-xl border border-slate-200 px-3 py-2.5"><option value="">Jenis kelamin tidak dicatat</option><option>Laki-laki</option><option>Perempuan</option></select><input v-model.number="form.tarif_harian" type="number" min="0" placeholder="Tarif harian" class="w-full rounded-xl border border-slate-200 px-3 py-2.5"><textarea v-model="form.alasan" placeholder="Alasan perubahan tarif" class="w-full rounded-xl border border-slate-200 px-3 py-2.5"></textarea><textarea v-model="form.catatan" placeholder="Catatan" class="w-full rounded-xl border border-slate-200 px-3 py-2.5"></textarea></div><div class="mt-5 flex justify-end gap-2"><button type="button" @click="modal=false" class="rounded-xl px-4 py-2 text-slate-600">Batal</button><button class="rounded-xl bg-[#064e3b] px-4 py-2 font-semibold text-white">Simpan Tarif</button></div></form></div>
</AppLayout>
</template>
