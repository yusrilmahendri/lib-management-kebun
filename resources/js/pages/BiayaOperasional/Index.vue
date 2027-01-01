<script setup lang="ts">
import AppLayout from '../../components/AppLayout.vue';
import { Link, router } from '@inertiajs/vue3';
import { CalendarDays, Download, Filter, Plus, Printer, Receipt, Search, Tags, Wallet } from '@lucide/vue';
import { reactive } from 'vue';

type Expense = {
    id: number;
    tanggal: string;
    nama: string;
    jumlah: string;
    status_pembayaran: string;
    metode_pembayaran: string;
    kategori_biaya: { nama: string };
    bloks: { id: number; nama: string }[];
    pekerjaans: { jenis_pekerjaan?: { nama: string } }[];
};

const props = defineProps<{
    biaya: { data: Expense[]; links: { url: string | null; label: string; active: boolean }[]; total: number };
    summary: { total: number; dibayar: number; belum_dibayar: number };
    filters: Record<string, string | number | null>;
    categories: { id: number; nama: string }[];
    blocks: { id: number; nama: string }[];
    jobTypes: { id: number; nama: string }[];
}>();

const filters = reactive({ ...props.filters });
const rupiah = (value: number | string) => new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
}).format(Number(value || 0));
const applyFilters = () => router.get('/biaya-operasional', filters, { preserveState: true, replace: true });
const queryString = () => {
    const query = new URLSearchParams();
    Object.entries(filters).forEach(([key, value]) => {
        if (value !== null && value !== '') query.set(key, String(value));
    });
    return query.size ? `?${query.toString()}` : '';
};
const pageLabel = (label: string) => label
    .replace('&laquo; Previous', '‹')
    .replace('Next &raquo;', '›');
</script>

<template>
    <AppLayout>
        <header class="mb-6 flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-emerald-600">Operasional kebun</p>
                <h1 class="mt-1 text-2xl font-bold text-slate-900">Biaya Operasional</h1>
                <p class="mt-1 text-sm text-slate-500">Catat pengeluaran kerja kebun tanpa mencampurnya dengan biaya panen.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <Link href="/biaya-operasional/kategori" class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-bold text-slate-700">
                    <Tags :size="16" />Kategori
                </Link>
                <a :href="`/biaya-operasional/export${queryString()}`" class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-bold text-slate-700">
                    <Download :size="16" />Export CSV
                </a>
                <a :href="`/biaya-operasional/cetak${queryString()}`" target="_blank" class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-bold text-slate-700">
                    <Printer :size="16" />Cetak
                </a>
                <Link href="/biaya-operasional/create" class="inline-flex items-center gap-2 rounded-xl bg-[#064e3b] px-4 py-2.5 text-sm font-bold text-white shadow-[0_8px_20px_rgba(6,78,59,.16)]">
                    <Plus :size="17" />Tambah Biaya
                </Link>
            </div>
        </header>

        <section class="mb-5 grid gap-3 sm:grid-cols-3">
            <article class="rounded-2xl border border-slate-200/70 bg-white p-4 shadow-[0_6px_22px_rgba(15,61,46,.035)]">
                <p class="text-sm text-slate-500">Total biaya terfilter</p>
                <p class="mt-1 text-xl font-bold text-slate-900">{{ rupiah(summary.total) }}</p>
            </article>
            <article class="rounded-2xl border border-slate-200/70 bg-white p-4 shadow-[0_6px_22px_rgba(15,61,46,.035)]">
                <p class="text-sm text-slate-500">Sudah dibayar</p>
                <p class="mt-1 text-xl font-bold text-emerald-800">{{ rupiah(summary.dibayar) }}</p>
            </article>
            <article class="rounded-2xl border border-slate-200/70 bg-white p-4 shadow-[0_6px_22px_rgba(15,61,46,.035)]">
                <p class="text-sm text-slate-500">Belum dibayar</p>
                <p class="mt-1 text-xl font-bold text-amber-700">{{ rupiah(summary.belum_dibayar) }}</p>
            </article>
        </section>

        <form class="mb-5 rounded-2xl border border-slate-200/70 bg-white p-4 shadow-[0_6px_22px_rgba(15,61,46,.035)]" @submit.prevent="applyFilters">
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-6">
                <label class="relative">
                    <Search class="absolute left-3 top-3 text-slate-400" :size="16" />
                    <input v-model="filters.q" type="search" placeholder="Cari pengeluaran" class="w-full rounded-xl border border-slate-200 py-2.5 pl-9 pr-3 text-sm outline-none focus:border-emerald-500">
                </label>
                <label class="relative">
                    <CalendarDays class="absolute left-3 top-3 text-slate-400" :size="16" />
                    <input v-model="filters.start" type="date" aria-label="Tanggal mulai" class="w-full rounded-xl border border-slate-200 py-2.5 pl-9 pr-3 text-sm outline-none focus:border-emerald-500">
                </label>
                <input v-model="filters.end" type="date" aria-label="Tanggal akhir" class="rounded-xl border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-emerald-500">
                <select v-model="filters.kategori_id" aria-label="Kategori" class="rounded-xl border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-emerald-500">
                    <option value="">Semua kategori</option>
                    <option v-for="category in categories" :key="category.id" :value="category.id">{{ category.nama }}</option>
                </select>
                <select v-model="filters.blok_id" aria-label="Blok kebun" class="rounded-xl border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-emerald-500">
                    <option value="">Semua blok</option>
                    <option v-for="block in blocks" :key="block.id" :value="block.id">{{ block.nama }}</option>
                </select>
                <select v-model="filters.jenis_id" aria-label="Jenis pekerjaan" class="rounded-xl border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-emerald-500">
                    <option value="">Semua pekerjaan</option>
                    <option v-for="jobType in jobTypes" :key="jobType.id" :value="jobType.id">{{ jobType.nama }}</option>
                </select>
            </div>
            <button class="mt-3 inline-flex items-center gap-2 rounded-xl bg-[#064e3b] px-4 py-2.5 text-sm font-bold text-white">
                <Filter :size="16" />Terapkan filter
            </button>
        </form>

        <section class="overflow-hidden rounded-2xl border border-slate-200/70 bg-white shadow-[0_6px_22px_rgba(15,61,46,.035)]">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <div class="flex items-center gap-3">
                    <span class="grid h-9 w-9 place-items-center rounded-xl bg-emerald-50 text-emerald-700"><Receipt :size="18" /></span>
                    <div>
                        <h2 class="font-bold text-slate-900">Daftar pengeluaran</h2>
                        <p class="text-xs text-slate-500">{{ biaya.total }} catatan biaya</p>
                    </div>
                </div>
            </div>
            <div v-if="biaya.data.length" class="overflow-x-auto">
                <table class="w-full min-w-[850px] text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3 font-bold">Tanggal / Pengeluaran</th>
                            <th class="px-5 py-3 font-bold">Kategori</th>
                            <th class="px-5 py-3 font-bold">Kaitan</th>
                            <th class="px-5 py-3 font-bold">Pembayaran</th>
                            <th class="px-5 py-3 text-right font-bold">Nominal</th>
                            <th class="px-5 py-3"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="item in biaya.data" :key="item.id" class="border-t border-slate-100">
                            <td class="px-5 py-4">
                                <p class="font-bold text-slate-800">{{ item.nama }}</p>
                                <p class="mt-1 text-xs text-slate-500">{{ item.tanggal }}</p>
                            </td>
                            <td class="px-5 py-4 text-slate-600">{{ item.kategori_biaya?.nama }}</td>
                            <td class="px-5 py-4 text-xs text-slate-600">
                                <p>{{ item.bloks?.map(block => block.nama).join(', ') || 'Umum' }}</p>
                                <p class="mt-1 text-slate-400">{{ item.pekerjaans?.map(job => job.jenis_pekerjaan?.nama).filter(Boolean).join(', ') || 'Tanpa pekerjaan' }}</p>
                            </td>
                            <td class="px-5 py-4">
                                <span :class="item.status_pembayaran === 'sudah_dibayar' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700'" class="rounded-full px-2.5 py-1 text-xs font-bold">
                                    {{ item.status_pembayaran === 'sudah_dibayar' ? 'Dibayar' : 'Belum dibayar' }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-right font-bold text-slate-900">{{ rupiah(item.jumlah) }}</td>
                            <td class="px-5 py-4 text-right">
                                <Link :href="`/biaya-operasional/${item.id}`" class="font-bold text-emerald-700 hover:text-emerald-900">Detail</Link>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div v-else class="px-5 py-16 text-center">
                <Wallet class="mx-auto text-emerald-700" :size="30" />
                <h3 class="mt-3 font-bold text-slate-800">Belum ada biaya operasional</h3>
                <p class="mt-1 text-sm text-slate-500">Catat pengeluaran pendukung kerja kebun. Biaya umum dapat dicatat tanpa mengaitkannya ke pekerjaan.</p>
                <Link href="/biaya-operasional/create" class="mt-4 inline-flex rounded-xl bg-[#064e3b] px-4 py-2.5 text-sm font-bold text-white">Tambah pengeluaran pertama</Link>
            </div>
            <nav v-if="biaya.links.length > 3" class="flex flex-wrap justify-end gap-1 border-t border-slate-100 p-4">
                <template v-for="link in biaya.links" :key="link.label">
                    <Link v-if="link.url" :href="link.url" :class="link.active ? 'bg-emerald-700 text-white' : 'bg-white text-slate-600 hover:bg-slate-50'" class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-bold">
                        {{ pageLabel(link.label) }}
                    </Link>
                    <span v-else class="rounded-lg border border-slate-100 px-3 py-2 text-xs text-slate-300">{{ pageLabel(link.label) }}</span>
                </template>
            </nav>
        </section>
    </AppLayout>
</template>
