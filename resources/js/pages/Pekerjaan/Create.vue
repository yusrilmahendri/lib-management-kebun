<script setup lang="ts">
import AppLayout from '../../components/AppLayout.vue';
import { useForm } from '@inertiajs/vue3';
import { CalendarDays, Sprout, MapPin, Users, Plus, Search, Check } from '@lucide/vue';
import { computed, ref } from 'vue';
import { getTodayInJakarta } from '../../dates';
const props=defineProps<{pekerja:any[];blok:any[];jenis:any[]}>();
const form=useForm({tanggal:getTodayInJakarta(),jenis_pekerjaan_id:'',deskripsi:'',catatan:'',status:'direncanakan',blok_ids:[] as number[],pekerja_ids:[] as number[]});
const pilihSemua=()=>form.pekerja_ids=props.pekerja.map(p=>p.id);
const submit=()=>form.post('/pekerjaan');
const workerSearch=ref('');const filteredWorkers=computed(()=>props.pekerja.filter((p:any)=>p.nama.toLowerCase().includes(workerSearch.value.toLowerCase())));
const totalUpah=computed(()=>props.pekerja.filter((p:any)=>form.pekerja_ids.includes(p.id)).reduce((n:number,p:any)=>n+(Number(p.profil?.tarif_harian||0)),0));
</script>
<template>
<AppLayout>
  <header class="mb-6 flex items-end justify-between"><div><p class="text-xs font-bold uppercase tracking-[0.16em] text-emerald-600">Operasional</p><h1 class="mt-1 text-2xl font-bold text-slate-900">Tambah Pekerjaan Harian</h1></div></header>
  <form @submit.prevent="submit" class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_320px]">
    <div class="space-y-5">
      <section class="rounded-2xl border border-slate-200/70 bg-white p-5 shadow-[0_6px_22px_rgba(15,61,46,.035)]">
        <div class="mb-4 flex items-center gap-3"><div class="grid h-9 w-9 place-items-center rounded-xl bg-emerald-50 text-emerald-700"><Sprout :size="18"/></div><div><h2 class="font-bold text-slate-900">Informasi pekerjaan</h2><p class="text-xs text-slate-500">Tanggal, jenis kegiatan, dan status</p></div></div>
        <div class="grid gap-3 md:grid-cols-3">
          <label class="space-y-1.5"><span class="text-xs font-bold text-slate-600">Tanggal</span><input v-model="form.tanggal" type="date" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100"></label>
          <label class="space-y-1.5"><span class="text-xs font-bold text-slate-600">Jenis pekerjaan</span><select v-model="form.jenis_pekerjaan_id" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 outline-none focus:border-emerald-500"><option value="">Pilih jenis pekerjaan</option><option v-for="j in jenis" :key="j.id" :value="j.id">{{j.nama}}</option></select></label>
          <label class="space-y-1.5"><span class="text-xs font-bold text-slate-600">Status</span><select v-model="form.status" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 outline-none focus:border-emerald-500"><option value="direncanakan">Direncanakan</option><option value="sedang_dikerjakan">Sedang dikerjakan</option><option value="selesai">Selesai</option><option value="dilanjutkan">Dilanjutkan hari berikutnya</option></select></label>
        </div>
        <div class="mt-3 grid gap-3 md:grid-cols-2"><textarea v-model="form.deskripsi" placeholder="Deskripsi pekerjaan" class="min-h-20 rounded-xl border border-slate-200 px-3 py-2.5 outline-none focus:border-emerald-500"></textarea><textarea v-model="form.catatan" placeholder="Catatan lapangan" class="min-h-20 rounded-xl border border-slate-200 px-3 py-2.5 outline-none focus:border-emerald-500"></textarea></div>
      </section>
      <section class="rounded-2xl border border-slate-200/70 bg-white p-5 shadow-[0_6px_22px_rgba(15,61,46,.035)]">
        <div class="mb-4 flex items-center justify-between"><div class="flex items-center gap-3"><div class="grid h-9 w-9 place-items-center rounded-xl bg-sky-50 text-sky-700"><MapPin :size="18"/></div><div><h2 class="font-bold text-slate-900">Lokasi pekerjaan</h2><p class="text-xs text-slate-500">Pilih satu atau beberapa blok</p></div></div><span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-600">{{form.blok_ids.length}} dipilih</span></div>
        <div class="grid max-h-64 grid-cols-2 gap-2 overflow-y-auto md:grid-cols-3"><label v-for="b in blok" :key="b.id" :class="form.blok_ids.includes(b.id)?'border-emerald-400 bg-emerald-50/70 ring-1 ring-emerald-400':'border-slate-200 hover:border-slate-300'" class="flex cursor-pointer items-center gap-2.5 rounded-xl border p-3 transition"><input type="checkbox" v-model="form.blok_ids" :value="b.id" class="h-4 w-4 accent-emerald-700"><span class="text-sm font-semibold text-slate-700">{{b.nama}}</span></label></div>
      </section>
      <section class="rounded-2xl border border-slate-200/70 bg-white p-5 shadow-[0_6px_22px_rgba(15,61,46,.035)]">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3"><div class="flex items-center gap-3"><div class="grid h-9 w-9 place-items-center rounded-xl bg-violet-50 text-violet-700"><Users :size="18"/></div><div><h2 class="font-bold text-slate-900">Pekerja terlibat</h2><p class="text-xs text-slate-500">Pilih banyak pekerja sekaligus</p></div></div><div class="flex items-center gap-2"><div class="relative"><Search class="absolute left-3 top-2.5 text-slate-400" :size="16"/><input v-model="workerSearch" placeholder="Cari pekerja" class="rounded-xl border border-slate-200 py-2 pl-9 pr-3 text-sm outline-none focus:border-emerald-500"></div><button type="button" @click="pilihSemua" class="rounded-xl border border-emerald-200 px-3 py-2 text-sm font-bold text-emerald-700">Pilih semua</button></div></div>
        <div class="grid max-h-72 grid-cols-1 gap-2 overflow-y-auto sm:grid-cols-2 lg:grid-cols-3"><label v-for="p in filteredWorkers" :key="p.id" :class="form.pekerja_ids.includes(p.id)?'border-emerald-400 bg-emerald-50/60':'border-slate-200'" class="flex cursor-pointer items-center gap-3 rounded-xl border p-3 transition"><input type="checkbox" v-model="form.pekerja_ids" :value="p.id" class="h-4 w-4 accent-emerald-700">        <div class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-slate-100 text-xs font-bold text-slate-600">{{p.nama.charAt(0).toUpperCase()}}</div><div class="min-w-0"><p class="truncate text-sm font-bold text-slate-800">{{p.nama}}</p><p class="text-xs text-slate-500">{{p.profil?.tarif_harian?`Rp${Number(p.profil.tarif_harian).toLocaleString('id-ID')}`:'Tarif belum diatur'}}</p></div></label></div>
      </section>
    </div>
    <aside class="h-fit rounded-2xl border border-slate-200/70 bg-white p-5 shadow-[0_8px_26px_rgba(15,61,46,.055)] xl:sticky xl:top-24">
      <p class="text-xs font-bold uppercase tracking-[0.14em] text-slate-400">Ringkasan</p><h2 class="mt-1 font-bold text-slate-900">Siap disimpan</h2>
      <div class="mt-5 space-y-3"><div class="flex justify-between border-b border-slate-100 pb-3 text-sm"><span class="text-slate-500">Pekerja</span><b>{{form.pekerja_ids.length}} orang</b></div><div class="flex justify-between border-b border-slate-100 pb-3 text-sm"><span class="text-slate-500">Blok</span><b>{{form.blok_ids.length}} blok</b></div><div class="flex justify-between border-b border-slate-100 pb-3 text-sm"><span class="text-slate-500">Total HOK</span><b>{{form.pekerja_ids.length}} HOK</b></div><div class="rounded-xl bg-emerald-50 p-3"><p class="text-xs text-emerald-700">Estimasi upah baru</p><p class="mt-1 text-xl font-bold text-emerald-900">Rp{{Number(totalUpah).toLocaleString('id-ID')}}</p></div></div>
      <div v-if="form.pekerja_ids.length" class="mt-3 rounded-xl border border-sky-100 bg-sky-50 px-3 py-2 text-xs leading-5 text-sky-800">Penugasan tambahan pada tanggal yang sama tidak membuat upah harian baru.</div>
      <button class="mt-5 flex w-full items-center justify-center gap-2 rounded-xl bg-[#064e3b] py-3 font-bold text-white shadow-[0_8px_20px_rgba(6,78,59,.16)]"><Check :size="18"/>Simpan Pekerjaan</button>
    </aside>
  </form>
</AppLayout>
</template>
