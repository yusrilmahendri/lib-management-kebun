<script setup lang="ts">
import AppLayout from '../../components/AppLayout.vue';
import { Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, CalendarDays, MapPin, Receipt, Users } from '@lucide/vue';
import { formatIndonesianDate } from '../../dates';

const props=defineProps<{pekerjaan:any}>();
const form=useForm({status:props.pekerjaan.status,catatan:''});
const update=()=>form.patch(`/pekerjaan/${props.pekerjaan.id}`);
const rupiah=(value:number|string)=>new Intl.NumberFormat('id-ID',{style:'currency',currency:'IDR',maximumFractionDigits:0}).format(Number(value||0));
const totalBiaya=()=>props.pekerjaan.biaya_operasional.reduce((total:number,item:any)=>total+Number(item.jumlah),0);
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
    <div class="mx-auto max-w-5xl space-y-6">
      <header class="flex flex-wrap items-end justify-between gap-4">
        <div>
          <p class="text-xs font-bold uppercase tracking-[0.16em] text-emerald-600">Operasional</p>
          <h1 class="mt-1 text-2xl font-bold text-slate-900">Detail Pekerjaan</h1>
        </div>
        <Link href="/pekerjaan" class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:border-emerald-200 hover:text-emerald-700">
          <ArrowLeft :size="16" />
          Kembali ke daftar
        </Link>
      </header>

      <article class="overflow-hidden rounded-2xl border border-slate-200/70 bg-white shadow-[0_8px_28px_rgba(15,61,46,.045)]">
        <div class="border-b border-emerald-100 bg-gradient-to-br from-emerald-50/90 to-white px-5 py-6 sm:px-7">
          <div class="flex flex-wrap items-center gap-3">
            <div class="inline-flex items-center gap-2 rounded-full border border-emerald-100 bg-white px-3 py-1.5 text-sm font-semibold text-emerald-800">
              <CalendarDays :size="16" />
              <time>{{ formatIndonesianDate(pekerjaan.tanggal) }}</time>
            </div>
            <span
              :class="pekerjaan.status === 'selesai' ? 'bg-emerald-100 text-emerald-800' : pekerjaan.status === 'dibatalkan' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-800'"
              class="rounded-full px-3 py-1.5 text-xs font-bold"
            >
              {{ statusLabel(pekerjaan.status) }}
            </span>
          </div>
          <h2 class="mt-4 text-xl font-bold text-slate-900 sm:text-2xl">{{ pekerjaan.jenis_pekerjaan?.nama }}</h2>
          <p class="mt-2 max-w-3xl whitespace-pre-line text-sm leading-6 text-slate-600">{{ pekerjaan.deskripsi || 'Tidak ada deskripsi untuk pekerjaan ini.' }}</p>
        </div>

        <div class="grid gap-4 p-5 sm:p-7 md:grid-cols-2">
          <section class="rounded-xl border border-slate-200/80 p-4">
            <div class="mb-3 flex items-center justify-between gap-3">
              <h3 class="flex items-center gap-2 font-bold text-slate-800"><Users :size="18" class="text-emerald-700" />Pekerja</h3>
              <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-600">{{ pekerjaan.penugasans.length }} orang</span>
            </div>
            <ul v-if="pekerjaan.penugasans.length" class="space-y-2">
              <li v-for="penugasan in pekerjaan.penugasans" :key="penugasan.id" class="flex items-center gap-3 rounded-lg bg-slate-50 px-3 py-2.5 text-sm font-medium text-slate-700">
                <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-emerald-100 text-xs font-bold text-emerald-800">{{ penugasan.pekerja?.nama?.slice(0, 1) }}</span>
                {{ penugasan.pekerja?.nama }}
              </li>
            </ul>
            <p v-else class="rounded-lg bg-slate-50 px-3 py-3 text-sm text-slate-500">Belum ada pekerja yang ditugaskan.</p>
          </section>

          <section class="rounded-xl border border-slate-200/80 p-4">
            <div class="mb-3 flex items-center justify-between gap-3">
              <h3 class="flex items-center gap-2 font-bold text-slate-800"><MapPin :size="18" class="text-emerald-700" />Blok Kebun</h3>
              <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-600">{{ pekerjaan.bloks.length }} blok</span>
            </div>
            <ul v-if="pekerjaan.bloks.length" class="space-y-2">
              <li v-for="item in pekerjaan.bloks" :key="item.id" class="flex items-center gap-3 rounded-lg bg-slate-50 px-3 py-2.5 text-sm font-medium text-slate-700">
                <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-sky-100 text-sky-700"><MapPin :size="15" /></span>
                {{ item.blok?.nama }}
              </li>
            </ul>
            <p v-else class="rounded-lg bg-slate-50 px-3 py-3 text-sm text-slate-500">Belum ada blok yang dipilih.</p>
          </section>
        </div>

        <section class="border-t border-slate-100 px-5 py-5 sm:px-7">
          <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3"><div class="grid h-9 w-9 place-items-center rounded-xl bg-amber-50 text-amber-700"><Receipt :size="18"/></div><div><h3 class="font-bold text-slate-900">Biaya Operasional</h3><p class="text-xs text-slate-500">Pengeluaran terkait pekerjaan ini disajikan satu kali.</p></div></div>
            <div class="text-right"><p class="text-xs text-slate-500">Total biaya</p><p class="font-bold text-slate-900">{{rupiah(totalBiaya())}}</p></div>
          </div>
          <div v-if="pekerjaan.biaya_operasional?.length" class="divide-y divide-slate-100 rounded-xl border border-slate-200">
            <div v-for="item in pekerjaan.biaya_operasional" :key="item.id" class="flex flex-wrap items-center justify-between gap-3 p-3.5">
              <div><p class="font-semibold text-slate-800">{{item.nama}}</p><p class="mt-1 text-xs text-slate-500">{{item.kategori_biaya?.nama}} · {{item.tanggal}}</p><p class="mt-1 text-xs text-slate-400">{{item.bloks?.map((block:any)=>block.nama).join(', ')||'Biaya umum pekerjaan'}}</p></div>
              <div class="text-right"><p class="font-bold text-slate-900">{{rupiah(item.jumlah)}}</p><p class="mt-1 text-xs text-slate-500">{{item.status_pembayaran==='sudah_dibayar'?'Sudah dibayar':'Belum dibayar'}}</p></div>
            </div>
          </div>
          <p v-else class="rounded-xl bg-slate-50 px-4 py-3 text-sm text-slate-500">Tidak ada biaya operasional yang dicatat bersama pekerjaan ini.</p>
        </section>

        <form @submit.prevent="update" class="flex flex-col gap-4 border-t border-slate-100 bg-slate-50/60 px-5 py-5 sm:flex-row sm:items-end sm:justify-between sm:px-7">
          <label class="w-full space-y-1.5 sm:max-w-sm">
            <span class="text-sm font-bold text-slate-700">Perbarui status pekerjaan</span>
            <select v-model="form.status" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-700 outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100">
              <option value="direncanakan">Direncanakan</option>
              <option value="sedang_dikerjakan">Sedang dikerjakan</option>
              <option value="selesai">Selesai</option>
              <option value="dilanjutkan">Dilanjutkan</option>
              <option value="dibatalkan">Dibatalkan</option>
            </select>
            <span v-if="form.errors.status" class="block text-sm text-red-600">{{ form.errors.status }}</span>
          </label>
          <button type="submit" :disabled="form.processing" class="inline-flex items-center justify-center rounded-xl bg-[#064e3b] px-5 py-2.5 text-sm font-bold text-white shadow-[0_6px_16px_rgba(6,78,59,.15)] transition hover:bg-emerald-800 disabled:cursor-not-allowed disabled:opacity-60">
            {{ form.processing ? 'Memperbarui...' : 'Update Status' }}
          </button>
        </form>
      </article>
    </div>
  </AppLayout>
</template>
