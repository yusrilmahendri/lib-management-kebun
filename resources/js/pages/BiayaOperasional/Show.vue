<script setup lang="ts">
import AppLayout from '../../components/AppLayout.vue';
import { Link, router } from '@inertiajs/vue3';
import { ArrowLeft, CalendarDays, MapPin, Pencil, Receipt, Trash2 } from '@lucide/vue';

type Expense = {
    id: number;
    tanggal: string;
    nama: string;
    jumlah: string;
    kuantitas: string | null;
    satuan: string | null;
    harga_satuan: string | null;
    metode_pembayaran: string;
    status_pembayaran: string;
    bukti_pembayaran: string | null;
    catatan: string | null;
    kategori_biaya?: { nama: string };
    bloks: { id: number; nama: string }[];
    pekerjaans: { id: number; tanggal: string; jenis_pekerjaan?: { nama: string } }[];
};
const props = defineProps<{ biaya: Expense; riwayat: { id: number; aksi: string; detail: string; created_at: string }[] }>();
const rupiah = (value: number | string) => new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
}).format(Number(value || 0));
const cancelExpense = () => {
    if (window.confirm('Batalkan biaya ini? Biaya akan dikeluarkan dari laporan dan riwayatnya tetap disimpan.')) {
        router.delete(`/biaya-operasional/${props.biaya.id}`);
    }
};
</script>

<template>
    <AppLayout>
        <header class="mb-6 flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-emerald-600">Rincian transaksi</p>
                <h1 class="mt-1 text-2xl font-bold text-slate-900">Detail Biaya Operasional</h1>
            </div>
            <div class="flex gap-2">
                <Link href="/biaya-operasional" class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600">
                    <ArrowLeft :size="16" />Kembali
                </Link>
                <Link :href="`/biaya-operasional/${biaya.id}/edit`" class="inline-flex items-center gap-2 rounded-xl bg-emerald-700 px-4 py-2.5 text-sm font-bold text-white">
                    <Pencil :size="16" />Edit
                </Link>
                <button type="button" class="inline-flex items-center gap-2 rounded-xl border border-red-200 bg-white px-4 py-2.5 text-sm font-bold text-red-700" @click="cancelExpense">
                    <Trash2 :size="16" />Batalkan
                </button>
            </div>
        </header>

        <article class="overflow-hidden rounded-2xl border border-slate-200/70 bg-white shadow-[0_8px_28px_rgba(15,61,46,.045)]">
            <div class="border-b border-emerald-100 bg-gradient-to-br from-emerald-50/90 to-white px-5 py-6 sm:px-7">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-2 rounded-full border border-emerald-100 bg-white px-3 py-1.5 text-sm font-semibold text-emerald-800"><CalendarDays :size="15" />{{ biaya.tanggal }}</span>
                    <span class="rounded-full bg-slate-100 px-3 py-1.5 text-xs font-bold text-slate-700">{{ biaya.kategori_biaya?.nama }}</span>
                    <span :class="biaya.status_pembayaran === 'sudah_dibayar' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800'" class="rounded-full px-3 py-1.5 text-xs font-bold">
                        {{ biaya.status_pembayaran === 'sudah_dibayar' ? 'Sudah dibayar' : 'Belum dibayar' }}
                    </span>
                </div>
                <h2 class="mt-4 text-xl font-bold text-slate-900 sm:text-2xl">{{ biaya.nama }}</h2>
                <p class="mt-2 text-3xl font-bold tracking-tight text-emerald-900">{{ rupiah(biaya.jumlah) }}</p>
            </div>

            <div class="grid gap-4 p-5 sm:p-7 md:grid-cols-2">
                <section class="rounded-xl border border-slate-200/80 p-4">
                    <h3 class="mb-3 font-bold text-slate-800">Rincian nominal</h3>
                    <dl class="space-y-2 text-sm">
                        <div class="flex justify-between gap-4"><dt class="text-slate-500">Kuantitas</dt><dd class="font-semibold text-slate-800">{{ biaya.kuantitas ?? '—' }} {{ biaya.satuan ?? '' }}</dd></div>
                        <div class="flex justify-between gap-4"><dt class="text-slate-500">Harga satuan</dt><dd class="font-semibold text-slate-800">{{ biaya.harga_satuan ? rupiah(biaya.harga_satuan) : '—' }}</dd></div>
                        <div class="flex justify-between gap-4"><dt class="text-slate-500">Metode pembayaran</dt><dd class="font-semibold capitalize text-slate-800">{{ biaya.metode_pembayaran }}</dd></div>
                        <div class="flex justify-between gap-4"><dt class="text-slate-500">Total</dt><dd class="font-bold text-emerald-800">{{ rupiah(biaya.jumlah) }}</dd></div>
                    </dl>
                </section>
                <section class="rounded-xl border border-slate-200/80 p-4">
                    <h3 class="mb-3 flex items-center gap-2 font-bold text-slate-800"><MapPin :size="17" class="text-emerald-700" />Alokasi</h3>
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Blok kebun</p>
                    <p class="mt-1 text-sm text-slate-700">{{ biaya.bloks.map(block => block.nama).join(', ') || 'Biaya umum / belum dialokasikan' }}</p>
                    <p class="mt-3 text-xs font-semibold uppercase tracking-wide text-slate-400">Pekerjaan</p>
                    <p class="mt-1 text-sm text-slate-700">{{ biaya.pekerjaans.map(job => job.jenis_pekerjaan?.nama).filter(Boolean).join(', ') || 'Tidak terkait pekerjaan' }}</p>
                </section>
                <section class="rounded-xl border border-slate-200/80 p-4">
                    <h3 class="font-bold text-slate-800">Catatan</h3>
                    <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-600">{{ biaya.catatan || 'Tidak ada catatan.' }}</p>
                </section>
                <section class="rounded-xl border border-slate-200/80 p-4">
                    <h3 class="flex items-center gap-2 font-bold text-slate-800"><Receipt :size="17" class="text-emerald-700" />Bukti pembayaran</h3>
                    <a v-if="biaya.bukti_pembayaran" :href="`/storage/${biaya.bukti_pembayaran}`" target="_blank" class="mt-2 inline-block text-sm font-semibold text-emerald-700">Buka foto nota</a>
                    <p v-else class="mt-2 text-sm text-slate-500">Tidak ada foto bukti.</p>
                </section>
            </div>
        </article>

        <section class="mt-5 overflow-hidden rounded-2xl border border-slate-200/70 bg-white shadow-[0_6px_22px_rgba(15,61,46,.035)]">
            <div class="border-b border-slate-100 px-5 py-4">
                <h2 class="font-bold text-slate-900">Riwayat perubahan</h2>
                <p class="text-xs text-slate-500">Penambahan, perubahan, dan pembatalan transaksi.</p>
            </div>
            <div v-if="riwayat.length" class="divide-y divide-slate-100">
                <article v-for="log in riwayat" :key="log.id" class="px-5 py-4">
                    <div class="flex flex-wrap justify-between gap-2">
                        <p class="text-sm font-bold capitalize text-slate-800">{{ log.aksi.replaceAll('_', ' ') }}</p>
                        <time class="text-xs text-slate-500">{{ log.created_at }}</time>
                    </div>
                    <pre class="mt-2 overflow-x-auto whitespace-pre-wrap break-all rounded-lg bg-slate-50 p-3 text-xs text-slate-600">{{ log.detail }}</pre>
                </article>
            </div>
            <p v-else class="px-5 py-8 text-center text-sm text-slate-400">Belum ada riwayat perubahan.</p>
        </section>
    </AppLayout>
</template>
