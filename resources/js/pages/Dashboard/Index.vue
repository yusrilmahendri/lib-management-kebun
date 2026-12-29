<script setup lang="ts">
import AppLayout from '../../components/AppLayout.vue';
import { Link } from '@inertiajs/vue3';
import { router } from '@inertiajs/vue3';
import { Users, UserCheck, Clock3, Blocks, ClipboardCheck, CheckCircle2, CircleDashed, Plus, WalletCards, TrendingUp } from '@lucide/vue';
import { onMounted, ref } from 'vue';
import Chart from 'chart.js/auto';
import { formatIndonesianDate, getTodayInJakarta } from '../../dates';
const props=defineProps<{ dashboard: any; filters:any }>();
const applyPreset=(preset:string)=>{const end=getTodayInJakarta();const d=new Date(`${end}T00:00:00Z`);let start=end;if(preset==='week'){d.setUTCDate(d.getUTCDate()-6);start=d.toISOString().slice(0,10)}if(preset==='month'){d.setUTCDate(1);start=d.toISOString().slice(0,10)}router.get('/dashboard',{start,end},{preserveState:false})};
const applyFilter=()=>router.get('/dashboard',{start:(document.querySelector('#dash-start') as HTMLInputElement)?.value,end:(document.querySelector('#dash-end') as HTMLInputElement)?.value,jenis_id:(document.querySelector('#dash-type') as HTMLSelectElement)?.value,blok_id:(document.querySelector('#dash-block') as HTMLSelectElement)?.value,pekerja_id:(document.querySelector('#dash-worker') as HTMLSelectElement)?.value},{preserveState:false});
const rupiah=(n:any)=>new Intl.NumberFormat('id-ID',{style:'currency',currency:'IDR',maximumFractionDigits:0}).format(Number(n||0));
const trend=ref<HTMLCanvasElement|null>(null);
const expense=ref<HTMLCanvasElement|null>(null);
onMounted(() => {
  const labels = props.dashboard.grafik_harian?.labels?.length
    ? props.dashboard.grafik_harian.labels
    : ['Sen','Sel','Rab','Kam','Jum','Sab','Min'];
  const values = props.dashboard.grafik_harian?.values?.length
    ? props.dashboard.grafik_harian.values
    : [0,0,0,0,0,0,0];

  if (trend.value) {
    new Chart(trend.value, {
      type: 'bar',
      data: { labels, datasets: [{ label: 'Biaya tenaga kerja', data: values, backgroundColor: '#059669', borderRadius: 8, maxBarThickness: 24 }] },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
          x: { grid: { display: false }, border: { display: false } },
          y: { beginAtZero: true, grid: { color: '#edf2ef' }, border: { display: false }, ticks: { callback: (v) => `Rp${Number(v)/1000}k` } },
        },
      },
    });
  }

  const expenseLabels = props.dashboard.grafik_jenis?.labels || [];
  const expenseValues = props.dashboard.grafik_jenis?.values || [];
  if (expense.value) {
    new Chart(expense.value, {
      type: 'doughnut',
      data: {
        labels: expenseLabels.length ? expenseLabels : ['Belum ada data'],
        datasets: [{ data: expenseValues.length ? expenseValues : [1], backgroundColor: expenseLabels.length ? ['#064e3b','#059669','#84cc16','#d97706','#64748b','#14b8a6'] : ['#dfe8e3'], borderWidth: 0 }],
      },
      options: { responsive: true, maintainAspectRatio: false, cutout: '72%', plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, boxHeight: 10, usePointStyle: true, padding: 16 } } } },
    });
  }
});
</script>
<template>
<AppLayout>
  <header class="mb-7 flex flex-wrap items-end justify-between gap-4">
    <div>
      <p class="mb-1 text-xs font-bold uppercase tracking-[0.18em] text-emerald-600">Dashboard operasional</p>
      <h1 class="text-2xl font-bold tracking-tight text-slate-900 md:text-[28px]">Ringkasan {{ formatIndonesianDate(dashboard.tanggal) }}</h1>
    </div>
    <div class="flex gap-2">
      <Link href="/pekerjaan/create" class="inline-flex items-center gap-2 rounded-xl bg-[#064e3b] px-4 py-2.5 text-sm font-bold text-white shadow-[0_8px_20px_rgba(6,78,59,.18)]"><Plus :size="17"/>Tambah Pekerjaan</Link>
      <Link href="/pembayaran" class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-bold text-emerald-800"><WalletCards :size="17"/>Pembayaran</Link>
    </div>
  </header>
  <section class="mb-5 rounded-2xl border border-slate-200/70 bg-white p-3 shadow-[0_6px_22px_rgba(15,61,46,.035)]">
    <div class="flex flex-wrap items-center gap-2">
      <button @click="applyPreset('today')" class="rounded-xl px-3 py-2 text-xs font-bold text-slate-600 hover:bg-slate-100">Hari ini</button>
      <button @click="applyPreset('week')" class="rounded-xl px-3 py-2 text-xs font-bold text-slate-600 hover:bg-slate-100">7 hari</button>
      <button @click="applyPreset('month')" class="rounded-xl px-3 py-2 text-xs font-bold text-slate-600 hover:bg-slate-100">Bulan ini</button>
      <div class="hidden h-7 w-px bg-slate-200 sm:block"></div>
      <input id="dash-start" type="date" :value="filters.values.start||''" class="rounded-xl border border-slate-200 px-3 py-2 text-xs outline-none focus:border-emerald-500">
      <span class="text-xs text-slate-400">s/d</span>
      <input id="dash-end" type="date" :value="filters.values.end||filters.values.tanggal||''" class="rounded-xl border border-slate-200 px-3 py-2 text-xs outline-none focus:border-emerald-500">
      <select id="dash-type" :value="filters.values.jenis_id||''" class="max-w-40 rounded-xl border border-slate-200 px-3 py-2 text-xs outline-none"><option value="">Semua jenis</option><option v-for="j in filters.jenis" :key="j.id" :value="j.id">{{j.nama}}</option></select>
      <select id="dash-block" :value="filters.values.blok_id||''" class="max-w-40 rounded-xl border border-slate-200 px-3 py-2 text-xs outline-none"><option value="">Semua blok</option><option v-for="b in filters.blok" :key="b.id" :value="b.id">{{b.nama}}</option></select>
      <select id="dash-worker" :value="filters.values.pekerja_id||''" class="max-w-40 rounded-xl border border-slate-200 px-3 py-2 text-xs outline-none"><option value="">Semua pekerja</option><option v-for="p in filters.pekerja" :key="p.id" :value="p.id">{{p.nama}}</option></select>
      <button @click="applyFilter" class="rounded-xl bg-[#064e3b] px-4 py-2 text-xs font-bold text-white">Terapkan</button>
    </div>
  </section>
  <section class="relative overflow-hidden rounded-[20px] bg-[linear-gradient(135deg,#064e3b,#087a64)] p-5 text-white shadow-[0_18px_45px_rgba(6,78,59,.16)] md:p-6">
    <div class="absolute -right-16 -top-20 h-48 w-48 rounded-full border-[30px] border-white/[0.05]"></div>
    <div class="relative flex flex-wrap items-end justify-between gap-5">
      <div><p class="text-sm font-medium text-emerald-100">Total upah nonpanen hari ini</p><p class="mt-1 text-3xl font-bold tracking-tight md:text-4xl">{{rupiah(dashboard.total_upah_harian)}}</p></div>
      <div class="rounded-xl bg-white/10 px-4 py-2 text-right backdrop-blur"><p class="text-xs text-emerald-100">Biaya bulan ini</p><p class="mt-0.5 font-bold">{{rupiah(dashboard.biaya_bulan_ini)}}</p></div>
    </div>
    <div class="relative mt-5 grid grid-cols-2 gap-px overflow-hidden rounded-xl bg-white/15 md:grid-cols-3">
      <div class="bg-white/[0.06] px-4 py-3"><p class="text-xs text-emerald-100">Sudah dibayar</p><p class="mt-1 text-sm font-bold">{{rupiah(dashboard.total_dibayar)}}</p></div>
      <div class="bg-white/[0.06] px-4 py-3"><p class="text-xs text-emerald-100">Belum dibayar</p><p class="mt-1 text-sm font-bold">{{rupiah(dashboard.total_belum_dibayar)}}</p></div>
      <div class="col-span-2 bg-white/[0.06] px-4 py-3 md:col-span-1"><p class="text-xs text-emerald-100">Status pembayaran</p><p class="mt-1 text-sm font-bold">{{dashboard.total_upah_harian ? Math.round((dashboard.total_dibayar/dashboard.total_upah_harian)*100) : 0}}% selesai</p></div>
    </div>
  </section>
  <section class="mt-5 grid grid-cols-2 gap-3 md:grid-cols-4">
    <article v-for="card in [
      {label:'Pekerja terdaftar',value:dashboard.pekerja_aktif,icon:Users,color:'bg-emerald-50 text-emerald-700'},
      {label:'Pekerja bekerja',value:dashboard.pekerja_bekerja_hari_ini,icon:UserCheck,color:'bg-sky-50 text-sky-700'},
      {label:'Setengah hari',value:dashboard.pekerja_setengah_hari,icon:Clock3,color:'bg-amber-50 text-amber-700'},
      {label:'Hari orang kerja',value:dashboard.total_hok,icon:TrendingUp,color:'bg-violet-50 text-violet-700'},
      {label:'Kegiatan hari ini',value:dashboard.jumlah_kegiatan_hari_ini,icon:ClipboardCheck,color:'bg-teal-50 text-teal-700'},
      {label:'Blok dikerjakan',value:dashboard.jumlah_blok_dikerjakan,icon:Blocks,color:'bg-lime-50 text-lime-700'},
      {label:'Pekerjaan selesai',value:dashboard.pekerjaan_selesai||0,icon:CheckCircle2,color:'bg-green-50 text-green-700'},
      {label:'Dalam proses',value:dashboard.pekerjaan_belum_selesai?.length||0,icon:CircleDashed,color:'bg-orange-50 text-orange-700'}
    ]" :key="card.label" class="rounded-2xl border border-slate-200/70 bg-white p-4 shadow-[0_6px_22px_rgba(15,61,46,.035)] md:p-5">
      <div class="flex items-start justify-between gap-2"><div><p class="text-xs font-medium text-slate-500 md:text-sm">{{card.label}}</p><p class="mt-2 text-2xl font-bold text-slate-900">{{card.value}}</p></div><div :class="card.color" class="grid h-10 w-10 shrink-0 place-items-center rounded-xl"><component :is="card.icon" :size="19"/></div></div>
    </article>
  </section>
  <section class="mt-5 grid gap-5 xl:grid-cols-[minmax(0,1.65fr)_minmax(280px,.75fr)]">
    <article class="rounded-2xl border border-slate-200/70 bg-white p-5 shadow-[0_6px_22px_rgba(15,61,46,.035)]">
      <div class="mb-4 flex items-center justify-between"><div><p class="text-xs font-bold uppercase tracking-[0.14em] text-slate-400">Analitik</p><h2 class="mt-1 font-bold text-slate-900">Tren biaya tenaga kerja</h2></div><span class="rounded-lg bg-slate-50 px-2.5 py-1 text-xs font-medium text-slate-500">Bulan ini</span></div>
      <div class="h-64"><canvas ref="trend"></canvas></div>
    </article>
    <article class="rounded-2xl border border-slate-200/70 bg-white p-5 shadow-[0_6px_22px_rgba(15,61,46,.035)]">
      <p class="text-xs font-bold uppercase tracking-[0.14em] text-slate-400">Distribusi</p><h2 class="mt-1 font-bold text-slate-900">Jenis pekerjaan</h2><div class="mt-3 h-64"><canvas ref="expense"></canvas></div>
    </article>
  </section>
  <section class="mt-5 grid gap-5 xl:grid-cols-2">
    <article class="overflow-hidden rounded-2xl border border-slate-200/70 bg-white shadow-[0_6px_22px_rgba(15,61,46,.035)]">
      <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4"><h2 class="font-bold text-slate-900">Pekerjaan terbaru</h2><Link href="/pekerjaan" class="text-xs font-bold text-emerald-700">Lihat semua</Link></div>
      <div v-for="p in dashboard.pekerjaan_terbaru" :key="p.id" class="flex items-center justify-between border-b border-slate-100 px-5 py-3.5 last:border-0"><div class="min-w-0"><p class="truncate font-bold text-slate-800">{{p.jenis_pekerjaan?.nama}}</p><p class="mt-0.5 text-xs text-slate-500">{{formatIndonesianDate(p.tanggal)}} · {{p.status}}</p></div><Link :href="`/pekerjaan/${p.id}`" class="ml-3 rounded-lg bg-slate-50 px-3 py-1.5 text-xs font-bold text-slate-600">Detail</Link></div>
      <div v-if="!dashboard.pekerjaan_terbaru.length" class="px-5 py-10 text-center text-sm text-slate-400">Belum ada pekerjaan.</div>
    </article>
    <article class="overflow-hidden rounded-2xl border border-slate-200/70 bg-white shadow-[0_6px_22px_rgba(15,61,46,.035)]">
      <div class="border-b border-slate-100 px-5 py-4"><h2 class="font-bold text-slate-900">Pekerjaan belum selesai</h2></div>
      <div v-for="p in dashboard.pekerjaan_belum_selesai" :key="p.id" class="flex items-center justify-between border-b border-slate-100 px-5 py-3.5 last:border-0"><div><p class="font-bold text-slate-800">{{p.jenis_pekerjaan?.nama}}</p><p class="mt-0.5 text-xs text-slate-500">{{formatIndonesianDate(p.tanggal)}}</p></div><span class="rounded-full bg-amber-50 px-2.5 py-1 text-xs font-bold text-amber-700">{{p.status}}</span></div>
      <div v-if="!dashboard.pekerjaan_belum_selesai.length" class="px-5 py-10 text-center text-sm text-slate-400">Tidak ada pekerjaan aktif.</div>
    </article>
  </section>
</AppLayout>
</template>
