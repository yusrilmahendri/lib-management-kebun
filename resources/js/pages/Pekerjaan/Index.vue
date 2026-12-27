<script setup lang="ts">
import AppLayout from '../../components/AppLayout.vue';
import { Link } from '@inertiajs/vue3';
import { Plus, CalendarDays, Users, MapPin, ClipboardCheck, ChevronRight } from '@lucide/vue';
defineProps<{ pekerjaan:any }>();
</script>
<template><AppLayout>
<header class="mb-6 flex items-end justify-between gap-4"><div><p class="text-xs font-bold uppercase tracking-[0.16em] text-emerald-600">Operasional</p><h1 class="mt-1 text-2xl font-bold text-slate-900">Pekerjaan Harian</h1></div><Link href="/pekerjaan/create" class="inline-flex items-center gap-2 rounded-xl bg-[#064e3b] px-4 py-2.5 text-sm font-bold text-white shadow-[0_8px_20px_rgba(6,78,59,.16)]"><Plus :size="17"/>Tambah Pekerjaan</Link></header>
<section class="overflow-hidden rounded-2xl border border-slate-200/70 bg-white shadow-[0_6px_22px_rgba(15,61,46,.035)]">
<div class="hidden grid-cols-[110px_minmax(170px,1fr)_150px_100px_100px_50px] gap-3 border-b border-slate-100 bg-slate-50/70 px-5 py-3 text-xs font-bold uppercase tracking-wide text-slate-500 md:grid"><span>Tanggal</span><span>Kegiatan</span><span>Status</span><span>Pekerja</span><span>Blok</span><span></span></div>
<div v-for="p in pekerjaan.data" :key="p.id" class="grid gap-3 border-b border-slate-100 px-5 py-4 last:border-0 md:grid-cols-[110px_minmax(170px,1fr)_150px_100px_100px_50px] md:items-center">
<div class="flex items-center gap-2 text-sm font-bold text-slate-700"><CalendarDays :size="16" class="text-slate-400"/>{{p.tanggal}}</div><div><p class="font-bold text-slate-900">{{p.jenis_pekerjaan?.nama}}</p><p class="mt-0.5 truncate text-xs text-slate-500">{{p.deskripsi||'Tidak ada deskripsi'}}</p></div><div><span :class="p.status==='selesai'?'bg-emerald-50 text-emerald-700':p.status==='dibatalkan'?'bg-red-50 text-red-700':'bg-amber-50 text-amber-700'" class="rounded-full px-2.5 py-1 text-xs font-bold">{{p.status}}</span></div><div class="flex items-center gap-2 text-sm text-slate-600"><Users :size="16"/>{{p.penugasans?.length||0}}</div><div class="flex items-center gap-2 text-sm text-slate-600"><MapPin :size="16"/>{{p.bloks?.length||0}}</div><Link :href="`/pekerjaan/${p.id}`" class="grid h-9 w-9 place-items-center rounded-xl bg-slate-50 text-slate-500"><ChevronRight :size="18"/></Link>
</div>
<div v-if="!pekerjaan.data.length" class="flex flex-col items-center px-5 py-16 text-center"><div class="grid h-14 w-14 place-items-center rounded-2xl bg-slate-100 text-slate-400"><ClipboardCheck :size="26"/></div><p class="mt-4 font-bold text-slate-700">Belum ada pekerjaan</p><p class="mt-1 text-sm text-slate-500">Tambahkan kegiatan pertama untuk memulai pencatatan.</p></div>
</section>
</AppLayout></template>
