<script setup lang="ts">
import AppLayout from '../../components/AppLayout.vue';
import { Link } from '@inertiajs/vue3';
import { Plus, CalendarDays, Users, MapPin, ClipboardCheck, ChevronRight } from '@lucide/vue';
import { formatIndonesianDate } from '../../dates';

defineProps<{ pekerjaan:any }>();

const statusLabels: Record<string, string> = {
    direncanakan: 'Direncanakan',
    sedang_dikerjakan: 'Sedang dikerjakan',
    selesai: 'Selesai',
    dilanjutkan: 'Dilanjutkan',
    dibatalkan: 'Dibatalkan',
};
const statusLabel = (status: string) => statusLabels[status] ?? status;
</script>
<template>
  <AppLayout>
    <header class="mb-6 flex flex-wrap items-end justify-between gap-4">
      <div>
        <p class="text-xs font-bold uppercase tracking-[0.16em] text-emerald-600">Operasional</p>
        <h1 class="mt-1 text-2xl font-bold text-slate-900">Pekerjaan Harian</h1>
      </div>
      <Link href="/pekerjaan/create" class="inline-flex items-center gap-2 rounded-xl bg-[#064e3b] px-4 py-2.5 text-sm font-bold text-white shadow-[0_8px_20px_rgba(6,78,59,.16)]">
        <Plus :size="17" />
        Tambah Pekerjaan
      </Link>
    </header>

    <section class="overflow-hidden rounded-2xl border border-slate-200/70 bg-white shadow-[0_6px_22px_rgba(15,61,46,.035)]">
      <div class="hidden grid-cols-[150px_minmax(190px,1fr)_130px_84px_84px_44px] gap-4 border-b border-slate-100 bg-slate-50/70 px-5 py-3 text-xs font-bold uppercase tracking-wide text-slate-500 xl:grid">
        <span>Tanggal</span>
        <span>Kegiatan</span>
        <span>Status</span>
        <span>Pekerja</span>
        <span>Blok</span>
        <span></span>
      </div>

      <template v-for="p in pekerjaan.data" :key="p.id">
        <article class="border-b border-slate-100 px-4 py-4 last:border-0 sm:px-5 xl:hidden">
          <div class="flex items-start justify-between gap-4">
            <div class="flex min-w-0 items-start gap-2 text-sm font-semibold text-slate-600">
              <CalendarDays :size="16" class="mt-0.5 shrink-0 text-emerald-700" />
              <time class="break-words">{{ formatIndonesianDate(p.tanggal) }}</time>
            </div>
            <span
              :class="p.status === 'selesai' ? 'bg-emerald-50 text-emerald-700' : p.status === 'dibatalkan' ? 'bg-red-50 text-red-700' : 'bg-amber-50 text-amber-700'"
              class="shrink-0 rounded-full px-2.5 py-1 text-xs font-bold"
            >
              {{ statusLabel(p.status) }}
            </span>
          </div>
          <div class="mt-3 min-w-0">
            <p class="font-bold text-slate-900">{{ p.jenis_pekerjaan?.nama }}</p>
            <p class="mt-0.5 break-words text-sm text-slate-500">{{ p.deskripsi || 'Tidak ada deskripsi' }}</p>
          </div>
          <div class="mt-4 flex items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-x-4 gap-y-2 text-sm text-slate-600">
              <span class="inline-flex items-center gap-1.5"><Users :size="15" />{{ p.penugasans?.length || 0 }} pekerja</span>
              <span class="inline-flex items-center gap-1.5"><MapPin :size="15" />{{ p.bloks?.length || 0 }} blok</span>
            </div>
            <Link :href="`/pekerjaan/${p.id}`" :aria-label="`Lihat detail pekerjaan ${p.jenis_pekerjaan?.nama}`" class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-slate-50 text-slate-500 transition hover:bg-emerald-50 hover:text-emerald-700">
              <ChevronRight :size="18" />
            </Link>
          </div>
        </article>

        <div class="hidden gap-4 border-b border-slate-100 px-5 py-4 last:border-0 xl:grid xl:grid-cols-[150px_minmax(190px,1fr)_130px_84px_84px_44px] xl:items-center">
          <div class="flex min-w-0 items-start gap-2 text-sm font-semibold leading-5 text-slate-700">
            <CalendarDays :size="16" class="mt-0.5 shrink-0 text-emerald-700" />
            <time class="break-words">{{ formatIndonesianDate(p.tanggal) }}</time>
          </div>
          <div class="min-w-0">
            <p class="font-bold text-slate-900">{{ p.jenis_pekerjaan?.nama }}</p>
            <p class="mt-0.5 truncate text-xs text-slate-500">{{ p.deskripsi || 'Tidak ada deskripsi' }}</p>
          </div>
          <div>
            <span
              :class="p.status === 'selesai' ? 'bg-emerald-50 text-emerald-700' : p.status === 'dibatalkan' ? 'bg-red-50 text-red-700' : 'bg-amber-50 text-amber-700'"
              class="rounded-full px-2.5 py-1 text-xs font-bold"
            >
              {{ statusLabel(p.status) }}
            </span>
          </div>
          <div class="flex items-center gap-2 text-sm text-slate-600"><Users :size="16" />{{ p.penugasans?.length || 0 }}</div>
          <div class="flex items-center gap-2 text-sm text-slate-600"><MapPin :size="16" />{{ p.bloks?.length || 0 }}</div>
          <Link :href="`/pekerjaan/${p.id}`" :aria-label="`Lihat detail pekerjaan ${p.jenis_pekerjaan?.nama}`" class="grid h-9 w-9 place-items-center rounded-xl bg-slate-50 text-slate-500 transition hover:bg-emerald-50 hover:text-emerald-700">
            <ChevronRight :size="18" />
          </Link>
        </div>
      </template>

      <div v-if="!pekerjaan.data.length" class="flex flex-col items-center px-5 py-16 text-center">
        <div class="grid h-14 w-14 place-items-center rounded-2xl bg-slate-100 text-slate-400"><ClipboardCheck :size="26" /></div>
        <p class="mt-4 font-bold text-slate-700">Belum ada pekerjaan</p>
        <p class="mt-1 text-sm text-slate-500">Tambahkan kegiatan pertama untuk memulai pencatatan.</p>
      </div>
    </section>
  </AppLayout>
</template>
