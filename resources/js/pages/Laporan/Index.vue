<script setup lang="ts">
import AppLayout from '../../components/AppLayout.vue';
import { router } from '@inertiajs/vue3';
import { CalendarDays, Download, FileSpreadsheet, Printer, Receipt, WalletCards } from '@lucide/vue';
import { reactive } from 'vue';
import { formatIndonesianDate } from '../../dates';

type AmountRow = { label: string; jumlah: number };
const props = defineProps<{
    pekerjaan: any[];
    upah: any[];
    pembayaran: any[];
    biaya: {
        items: any[];
        harian: AmountRow[];
        mingguan: AmountRow[];
        bulanan: AmountRow[];
        kategori: AmountRow[];
        blok: AmountRow[];
        jenis_pekerjaan: AmountRow[];
        total: number;
        dibayar: number;
        belum_dibayar: number;
    };
    ringkasan: {
        total_upah_nonpanen: number;
        total_upah_dibayar: number;
        total_upah_belum_dibayar: number;
        total_biaya_pekerjaan_kebun: number;
        pengeluaran_kas: number;
    };
    filters: { start: string | null; end: string | null };
}>();
const filterValues = reactive({
    start: props.filters.start ?? '',
    end: props.filters.end ?? '',
});
const filter = () => router.get('/laporan', filterValues, { preserveState: true, replace: true });
const print = () => window.print();
const rupiah = (value: number | string) => new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
}).format(Number(value || 0));
const exportUrl = () => {
    const query = new URLSearchParams();
    if (filterValues.start) query.set('start', filterValues.start);
    if (filterValues.end) query.set('end', filterValues.end);
    return `/biaya-operasional/export${query.size ? `?${query.toString()}` : ''}`;
};
</script>

<template>
    <AppLayout>
        <header class="mb-6 flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-emerald-600">Analisis</p>
                <h1 class="mt-1 text-2xl font-bold text-slate-900">Laporan Keuangan Pekerjaan Kebun</h1>
                <p class="mt-1 text-sm text-slate-500">Upah panen dari aplikasi panen tidak dicampur ke laporan biaya nonpanen ini.</p>
            </div>
            <div class="flex gap-2">
                <a :href="exportUrl()" class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-bold text-slate-700"><Download :size="16" />Export biaya</a>
                <button type="button" class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-bold text-slate-700" @click="print"><Printer :size="16" />Cetak halaman</button>
            </div>
        </header>

        <form class="mb-5 rounded-2xl border border-slate-200/70 bg-white p-4 shadow-[0_6px_22px_rgba(15,61,46,.035)]" @submit.prevent="filter">
            <div class="flex flex-wrap items-center gap-2">
                <CalendarDays :size="18" class="mr-1 text-emerald-700" />
                <label class="sr-only" for="report-start">Tanggal mulai</label>
                <input id="report-start" v-model="filterValues.start" type="date" class="rounded-xl border border-slate-200 px-3 py-2.5 text-sm">
                <span class="text-xs text-slate-400">s/d</span>
                <label class="sr-only" for="report-end">Tanggal akhir</label>
                <input id="report-end" v-model="filterValues.end" type="date" class="rounded-xl border border-slate-200 px-3 py-2.5 text-sm">
                <button class="rounded-xl bg-[#064e3b] px-4 py-2.5 text-sm font-bold text-white">Terapkan filter</button>
            </div>
        </form>

        <section class="mb-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <article v-for="card in [
                { label: 'Upah nonpanen', value: ringkasan.total_upah_nonpanen },
                { label: 'Biaya operasional', value: biaya.total },
                { label: 'Total biaya pekerjaan kebun', value: ringkasan.total_biaya_pekerjaan_kebun },
                { label: 'Pengeluaran kas aktual', value: ringkasan.pengeluaran_kas },
            ]" :key="card.label" class="rounded-2xl border border-slate-200/70 bg-white p-4 shadow-[0_6px_22px_rgba(15,61,46,.035)]">
                <p class="text-sm text-slate-500">{{ card.label }}</p><p class="mt-1 text-xl font-bold text-slate-900">{{ rupiah(card.value) }}</p>
            </article>
        </section>

        <section class="mb-5 grid gap-3 sm:grid-cols-2">
            <article class="rounded-2xl border border-slate-200/70 bg-white p-4">
                <p class="text-sm text-slate-500">Upah belum dibayar</p><p class="mt-1 font-bold text-amber-700">{{ rupiah(ringkasan.total_upah_belum_dibayar) }}</p>
            </article>
            <article class="rounded-2xl border border-slate-200/70 bg-white p-4">
                <p class="text-sm text-slate-500">Biaya operasional belum dibayar</p><p class="mt-1 font-bold text-amber-700">{{ rupiah(biaya.belum_dibayar) }}</p>
            </article>
        </section>

        <section class="grid gap-5 xl:grid-cols-2">
            <article class="overflow-hidden rounded-2xl border border-slate-200/70 bg-white shadow-[0_6px_22px_rgba(15,61,46,.035)]">
                <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4">
                    <div class="grid h-9 w-9 place-items-center rounded-xl bg-emerald-50 text-emerald-700"><Receipt :size="18" /></div>
                    <div><h2 class="font-bold">Biaya Operasional per Kategori</h2><p class="text-xs text-slate-500">{{ biaya.items.length }} transaksi biaya nonpanen</p></div>
                </div>
                <div v-if="biaya.kategori.length" class="divide-y divide-slate-100">
                    <div v-for="row in biaya.kategori" :key="row.label" class="flex items-center justify-between px-5 py-3.5"><span class="text-sm text-slate-700">{{ row.label }}</span><b class="text-sm">{{ rupiah(row.jumlah) }}</b></div>
                </div>
                <div v-else class="px-5 py-12 text-center text-sm text-slate-400">Belum ada biaya operasional pada periode ini.</div>
            </article>

            <article class="overflow-hidden rounded-2xl border border-slate-200/70 bg-white shadow-[0_6px_22px_rgba(15,61,46,.035)]">
                <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4">
                    <div class="grid h-9 w-9 place-items-center rounded-xl bg-sky-50 text-sky-700"><FileSpreadsheet :size="18" /></div>
                    <div><h2 class="font-bold">Biaya per Blok</h2><p class="text-xs text-slate-500">Biaya lintas blok ditampilkan satu kali sebagai belum dialokasikan.</p></div>
                </div>
                <div v-if="biaya.blok.length" class="divide-y divide-slate-100">
                    <div v-for="row in biaya.blok" :key="row.label" class="flex items-center justify-between px-5 py-3.5"><span class="text-sm text-slate-700">{{ row.label }}</span><b class="text-sm">{{ rupiah(row.jumlah) }}</b></div>
                </div>
                <div v-else class="px-5 py-12 text-center text-sm text-slate-400">Tidak ada alokasi blok untuk biaya pada periode ini.</div>
            </article>

            <article class="overflow-hidden rounded-2xl border border-slate-200/70 bg-white shadow-[0_6px_22px_rgba(15,61,46,.035)]">
                <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4">
                    <div class="grid h-9 w-9 place-items-center rounded-xl bg-violet-50 text-violet-700"><Receipt :size="18" /></div>
                    <div><h2 class="font-bold">Biaya per Jenis Pekerjaan</h2><p class="text-xs text-slate-500">Biaya bersama beberapa pekerjaan dihitung satu kali.</p></div>
                </div>
                <div v-if="biaya.jenis_pekerjaan.length" class="divide-y divide-slate-100">
                    <div v-for="row in biaya.jenis_pekerjaan" :key="row.label" class="flex items-center justify-between px-5 py-3.5"><span class="text-sm text-slate-700">{{ row.label }}</span><b class="text-sm">{{ rupiah(row.jumlah) }}</b></div>
                </div>
                <div v-else class="px-5 py-12 text-center text-sm text-slate-400">Belum ada alokasi pekerjaan.</div>
            </article>

            <article class="overflow-hidden rounded-2xl border border-slate-200/70 bg-white shadow-[0_6px_22px_rgba(15,61,46,.035)]">
                <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4">
                    <div class="grid h-9 w-9 place-items-center rounded-xl bg-amber-50 text-amber-700"><CalendarDays :size="18" /></div>
                    <div><h2 class="font-bold">Rekap Harian</h2><p class="text-xs text-slate-500">Total biaya operasional menurut tanggal.</p></div>
                </div>
                <div v-if="biaya.harian.length" class="max-h-72 divide-y divide-slate-100 overflow-y-auto">
                    <div v-for="row in biaya.harian" :key="row.label" class="flex items-center justify-between px-5 py-3"><span class="text-sm text-slate-700">{{ row.label }}</span><b class="text-sm">{{ rupiah(row.jumlah) }}</b></div>
                </div>
                <div v-else class="px-5 py-12 text-center text-sm text-slate-400">Belum ada transaksi.</div>
            </article>
        </section>

        <section class="mt-5 grid gap-5 xl:grid-cols-2">
            <article v-for="table in [
                { title: 'Rekap Mingguan', rows: biaya.mingguan },
                { title: 'Rekap Bulanan', rows: biaya.bulanan },
            ]" :key="table.title" class="overflow-hidden rounded-2xl border border-slate-200/70 bg-white shadow-[0_6px_22px_rgba(15,61,46,.035)]">
                <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4">
                    <div class="grid h-9 w-9 place-items-center rounded-xl bg-emerald-50 text-emerald-700"><CalendarDays :size="18" /></div>
                    <h2 class="font-bold">{{ table.title }}</h2>
                </div>
                <div v-if="table.rows.length" class="divide-y divide-slate-100">
                    <div v-for="row in table.rows" :key="row.label" class="flex items-center justify-between px-5 py-3.5"><span class="text-sm text-slate-700">{{ row.label }}</span><b class="text-sm">{{ rupiah(row.jumlah) }}</b></div>
                </div>
                <div v-else class="px-5 py-12 text-center text-sm text-slate-400">Belum ada transaksi pada periode ini.</div>
            </article>
        </section>

        <section class="mt-5 grid gap-5 xl:grid-cols-2">
            <article class="overflow-hidden rounded-2xl border border-slate-200/70 bg-white shadow-[0_6px_22px_rgba(15,61,46,.035)]">
                <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4"><WalletCards class="text-emerald-700" :size="18" /><div><h2 class="font-bold">Upah Nonpanen</h2><p class="text-xs text-slate-500">{{ upah.length }} catatan · tidak termasuk upah panen</p></div></div>
                <div v-if="upah.length" class="max-h-96 divide-y divide-slate-100 overflow-y-auto">
                    <div v-for="wage in upah" :key="wage.id" class="flex items-center justify-between px-5 py-3.5"><div><p class="font-bold text-slate-800">{{ wage.pekerja?.nama }}</p><p class="text-xs text-slate-500">{{ formatIndonesianDate(wage.tanggal) }}</p></div><b class="text-sm">{{ rupiah(wage.total_upah) }}</b></div>
                </div>
                <div v-else class="px-5 py-12 text-center text-sm text-slate-400">Belum ada data upah pada periode ini.</div>
            </article>
            <article class="overflow-hidden rounded-2xl border border-slate-200/70 bg-white shadow-[0_6px_22px_rgba(15,61,46,.035)]">
                <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4"><FileSpreadsheet class="text-sky-700" :size="18" /><div><h2 class="font-bold">Pengeluaran Kas / Pembayaran Upah</h2><p class="text-xs text-slate-500">{{ pembayaran.length }} transaksi pembayaran tercatat</p></div></div>
                <div v-if="pembayaran.length" class="max-h-96 divide-y divide-slate-100 overflow-y-auto">
                    <div v-for="payment in pembayaran" :key="payment.id" class="flex items-center justify-between px-5 py-3.5"><div><p class="font-bold text-slate-800">{{ payment.nomor_rekap }}</p><p class="text-xs text-slate-500">{{ formatIndonesianDate(payment.tanggal_pembayaran) }}</p></div><b class="text-sm">{{ rupiah(payment.total_nominal) }}</b></div>
                </div>
                <div v-else class="px-5 py-12 text-center text-sm text-slate-400">Belum ada pembayaran upah pada periode ini.</div>
            </article>
        </section>

        <section class="mt-5 overflow-hidden rounded-2xl border border-slate-200/70 bg-white shadow-[0_6px_22px_rgba(15,61,46,.035)]">
            <div class="border-b border-slate-100 px-5 py-4">
                <h2 class="font-bold text-slate-900">Daftar Biaya Operasional</h2>
                <p class="text-xs text-slate-500">Setiap transaksi muncul satu kali meski memiliki beberapa alokasi.</p>
            </div>
            <div v-if="biaya.items.length" class="overflow-x-auto">
                <table class="w-full min-w-[700px] text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-5 py-3">Tanggal</th><th class="px-5 py-3">Pengeluaran</th><th class="px-5 py-3">Kategori</th><th class="px-5 py-3">Pembayaran</th><th class="px-5 py-3 text-right">Nominal</th></tr></thead>
                    <tbody>
                        <tr v-for="item in biaya.items" :key="item.id" class="border-t border-slate-100">
                            <td class="px-5 py-3.5">{{ formatIndonesianDate(item.tanggal) }}</td><td class="px-5 py-3.5 font-semibold">{{ item.nama }}</td><td class="px-5 py-3.5">{{ item.kategori_biaya?.nama }}</td><td class="px-5 py-3.5">{{ item.status_pembayaran === 'sudah_dibayar' ? 'Dibayar' : 'Belum dibayar' }}</td><td class="px-5 py-3.5 text-right font-bold">{{ rupiah(item.jumlah) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div v-else class="px-5 py-10 text-center text-sm text-slate-400">Tidak ada biaya operasional pada periode ini.</div>
        </section>
    </AppLayout>
</template>
