<script setup lang="ts">
import AppLayout from '../../components/AppLayout.vue';
import { WalletCards, CalendarDays } from '@lucide/vue';
import { computed } from 'vue';
import { formatIndonesianDate } from '../../dates';
const props=defineProps<{upah:any;pekerja:any[]}>();
const totalUpah=computed(()=>props.upah.data.reduce((n:number,u:any)=>n+Number(u.total_upah),0));
const sudahBayar=computed(()=>props.upah.data.reduce((n:number,u:any)=>n+Number(u.status_pembayaran==='sudah_dibayar'?u.total_upah:0),0));
const belumBayar=computed(()=>props.upah.data.reduce((n:number,u:any)=>n+(u.status_pembayaran==='sudah_dibayar'?0:Number(u.total_upah)-Number(u.jumlah_dibayar||0)),0));
const statusLabel = (status: string) => status === 'sudah_dibayar' ? 'Sudah dibayar' : 'Belum dibayar';
</script>
<template>
  <AppLayout>
    <header class="mb-6">
      <p class="text-xs font-bold uppercase tracking-[0.16em] text-emerald-600">Keuangan</p>
      <h1 class="mt-1 text-2xl font-bold text-slate-900">Rekap Upah Harian</h1>
    </header>

    <section class="grid gap-4 sm:grid-cols-3">
      <article class="rounded-2xl border border-slate-200/70 bg-white p-5">
        <div class="flex justify-between">
          <div>
            <p class="text-xs text-slate-500">Total upah</p>
            <p class="mt-2 text-xl font-bold">Rp{{ Number(totalUpah).toLocaleString('id-ID') }}</p>
          </div>
          <div class="grid h-10 w-10 place-items-center rounded-xl bg-emerald-50 text-emerald-700"><WalletCards :size="19" /></div>
        </div>
      </article>
      <article class="rounded-2xl border border-slate-200/70 bg-white p-5">
        <p class="text-xs text-slate-500">Sudah dibayar</p>
        <p class="mt-2 text-xl font-bold text-emerald-700">Rp{{ Number(sudahBayar).toLocaleString('id-ID') }}</p>
      </article>
      <article class="rounded-2xl border border-slate-200/70 bg-white p-5">
        <p class="text-xs text-slate-500">Belum dibayar</p>
        <p class="mt-2 text-xl font-bold text-amber-700">Rp{{ Number(belumBayar).toLocaleString('id-ID') }}</p>
      </article>
    </section>

    <section class="mt-5 overflow-hidden rounded-2xl border border-slate-200/70 bg-white shadow-[0_6px_22px_rgba(15,61,46,.035)]">
      <div class="hidden grid-cols-[150px_minmax(170px,1fr)_110px_130px_130px_125px] gap-3 border-b border-slate-100 bg-slate-50/70 px-5 py-3 text-xs font-bold uppercase tracking-wide text-slate-500 xl:grid">
        <span>Tanggal</span>
        <span>Pekerja</span>
        <span>Kehadiran</span>
        <span>Tarif</span>
        <span>Total</span>
        <span>Status</span>
      </div>

      <template v-for="u in upah.data" :key="u.id">
        <article class="border-b border-slate-100 px-4 py-4 last:border-0 sm:px-5 xl:hidden">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2 text-sm font-semibold text-slate-600">
              <CalendarDays :size="16" class="shrink-0 text-emerald-700" />
              <time>{{ formatIndonesianDate(u.tanggal) }}</time>
            </div>
            <span :class="u.status_pembayaran === 'sudah_dibayar' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700'" class="rounded-full px-2.5 py-1 text-xs font-bold">
              {{ statusLabel(u.status_pembayaran) }}
            </span>
          </div>
          <p class="mt-3 text-base font-bold text-slate-900">{{ u.pekerja?.nama }}</p>
          <div class="mt-3 grid grid-cols-2 gap-3 rounded-xl bg-slate-50 p-3 sm:grid-cols-3">
            <div><p class="text-xs text-slate-500">Kehadiran</p><p class="mt-1 text-sm font-semibold text-slate-700">{{ u.kehadiran }}</p></div>
            <div><p class="text-xs text-slate-500">Tarif</p><p class="mt-1 text-sm font-semibold text-slate-700">Rp{{ Number(u.tarif_harian).toLocaleString('id-ID') }}</p></div>
            <div><p class="text-xs text-slate-500">Total upah</p><p class="mt-1 text-sm font-bold text-slate-900">Rp{{ Number(u.total_upah).toLocaleString('id-ID') }}</p></div>
          </div>
        </article>

        <div class="hidden gap-3 border-b border-slate-100 px-5 py-4 text-sm last:border-0 xl:grid xl:grid-cols-[150px_minmax(170px,1fr)_110px_130px_130px_125px] xl:items-center">
          <div class="flex min-w-0 items-start gap-2 leading-5 text-slate-600">
            <CalendarDays :size="15" class="mt-0.5 shrink-0 text-emerald-700" />
            <time class="break-words">{{ formatIndonesianDate(u.tanggal) }}</time>
          </div>
          <p class="min-w-0 break-words font-bold text-slate-800">{{ u.pekerja?.nama }}</p>
          <span class="text-slate-600">{{ u.kehadiran }}</span>
          <span>Rp{{ Number(u.tarif_harian).toLocaleString('id-ID') }}</span>
          <b>Rp{{ Number(u.total_upah).toLocaleString('id-ID') }}</b>
          <span :class="u.status_pembayaran === 'sudah_dibayar' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700'" class="w-fit rounded-full px-2.5 py-1 text-xs font-bold">
            {{ statusLabel(u.status_pembayaran) }}
          </span>
        </div>
      </template>

      <div v-if="!upah.data.length" class="px-5 py-16 text-center text-sm text-slate-400">Belum ada data upah harian.</div>
    </section>
  </AppLayout>
</template>
