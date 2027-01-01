<script setup lang="ts">
import AppLayout from '../../components/AppLayout.vue';
import { Link, router } from '@inertiajs/vue3';
import {
    Blocks,
    CheckCircle2,
    CircleDashed,
    ClipboardCheck,
    Clock3,
    Filter,
    Plus,
    Receipt,
    TrendingUp,
    UserCheck,
    Users,
    WalletCards,
} from '@lucide/vue';
import { onMounted, reactive, ref } from 'vue';
import Chart from 'chart.js/auto';
import { formatIndonesianDate, getTodayInJakarta } from '../../dates';

const props = defineProps<{ dashboard: any; filters: any }>();
const filterState = reactive({
    start: props.filters.values.start || props.dashboard.tanggal,
    end: props.filters.values.end || props.dashboard.tanggal,
    jenis_id: props.filters.values.jenis_id || '',
    blok_id: props.filters.values.blok_id || '',
    pekerja_id: props.filters.values.pekerja_id || '',
    kategori_id: props.filters.values.kategori_id || '',
});
const applyFilter = () => router.get('/dashboard', filterState, { preserveState: false });
const applyPreset = (preset: string) => {
    const end = getTodayInJakarta();
    const date = new Date(`${end}T00:00:00Z`);
    let start = end;
    if (preset === 'week') {
        date.setUTCDate(date.getUTCDate() - 6);
        start = date.toISOString().slice(0, 10);
    }
    if (preset === 'month') {
        date.setUTCDate(1);
        start = date.toISOString().slice(0, 10);
    }
    filterState.start = start;
    filterState.end = end;
    applyFilter();
};
const rupiah = (value: number | string) => new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
}).format(Number(value || 0));
const trend = ref<HTMLCanvasElement | null>(null);
const categories = ref<HTMLCanvasElement | null>(null);
const comparison = ref<HTMLCanvasElement | null>(null);

const chartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    scales: {
        x: { grid: { display: false }, border: { display: false } },
        y: {
            beginAtZero: true,
            grid: { color: '#edf2ef' },
            border: { display: false },
            ticks: { callback: (value: string | number) => `Rp${Number(value) / 1000}k` },
        },
    },
    plugins: { legend: { position: 'bottom' as const } },
};

onMounted(() => {
    const trendData = props.dashboard.grafik_harian;
    if (trend.value) {
        new Chart(trend.value, {
            type: 'bar',
            data: {
                labels: trendData.labels.length ? trendData.labels : ['Belum ada data'],
                datasets: [
                    { label: 'Upah nonpanen', data: trendData.upah.length ? trendData.upah : [0], backgroundColor: '#064e3b', borderRadius: 5, stack: 'biaya' },
                    { label: 'Biaya operasional', data: trendData.operasional.length ? trendData.operasional : [0], backgroundColor: '#34d399', borderRadius: 5, stack: 'biaya' },
                ],
            },
            options: { ...chartOptions, scales: { ...chartOptions.scales, x: { ...chartOptions.scales.x, stacked: true }, y: { ...chartOptions.scales.y, stacked: true } } },
        });
    }

    const categoryData = props.dashboard.grafik_jenis;
    if (categories.value) {
        new Chart(categories.value, {
            type: 'doughnut',
            data: {
                labels: categoryData.labels.length ? categoryData.labels : ['Belum ada biaya'],
                datasets: [{
                    data: categoryData.values.length ? categoryData.values : [1],
                    backgroundColor: categoryData.labels.length
                        ? ['#064e3b', '#059669', '#34d399', '#d97706', '#64748b', '#14b8a6', '#84cc16']
                        : ['#dfe8e3'],
                    borderWidth: 0,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '72%',
                plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, boxHeight: 10, usePointStyle: true, padding: 16 } } },
            },
        });
    }

    const comparisonData = props.dashboard.grafik_perbandingan;
    if (comparison.value) {
        new Chart(comparison.value, {
            type: 'bar',
            data: {
                labels: comparisonData.labels,
                datasets: [
                    { label: 'Upah nonpanen', data: comparisonData.upah, backgroundColor: '#064e3b', borderRadius: 6 },
                    { label: 'Biaya operasional', data: comparisonData.operasional, backgroundColor: '#34d399', borderRadius: 6 },
                ],
            },
            options: chartOptions,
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
            <div class="flex flex-wrap gap-2">
                <Link href="/pekerjaan/create" class="inline-flex items-center gap-2 rounded-xl bg-[#064e3b] px-4 py-2.5 text-sm font-bold text-white shadow-[0_8px_20px_rgba(6,78,59,.18)]">
                    <Plus :size="17" />Tambah Pekerjaan
                </Link>
                <Link href="/biaya-operasional/create" class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-bold text-emerald-800">
                    <Receipt :size="17" />Tambah Biaya
                </Link>
                <Link href="/pembayaran" class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-bold text-emerald-800">
                    <WalletCards :size="17" />Pembayaran
                </Link>
            </div>
        </header>

        <form class="mb-5 rounded-2xl border border-slate-200/70 bg-white p-3 shadow-[0_6px_22px_rgba(15,61,46,.035)]" @submit.prevent="applyFilter">
            <div class="mb-2 flex flex-wrap items-center gap-2">
                <button type="button" class="rounded-xl px-3 py-2 text-xs font-bold text-slate-600 hover:bg-slate-100" @click="applyPreset('today')">Hari ini</button>
                <button type="button" class="rounded-xl px-3 py-2 text-xs font-bold text-slate-600 hover:bg-slate-100" @click="applyPreset('week')">7 hari</button>
                <button type="button" class="rounded-xl px-3 py-2 text-xs font-bold text-slate-600 hover:bg-slate-100" @click="applyPreset('month')">Bulan ini</button>
            </div>
            <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-7">
                <input v-model="filterState.start" type="date" aria-label="Tanggal mulai" class="rounded-xl border border-slate-200 px-3 py-2 text-xs outline-none focus:border-emerald-500">
                <input v-model="filterState.end" type="date" aria-label="Tanggal akhir" class="rounded-xl border border-slate-200 px-3 py-2 text-xs outline-none focus:border-emerald-500">
                <select v-model="filterState.jenis_id" class="rounded-xl border border-slate-200 px-3 py-2 text-xs outline-none">
                    <option value="">Semua jenis</option><option v-for="item in filters.jenis" :key="item.id" :value="item.id">{{ item.nama }}</option>
                </select>
                <select v-model="filterState.blok_id" class="rounded-xl border border-slate-200 px-3 py-2 text-xs outline-none">
                    <option value="">Semua blok</option><option v-for="item in filters.blok" :key="item.id" :value="item.id">{{ item.nama }}</option>
                </select>
                <select v-model="filterState.pekerja_id" class="rounded-xl border border-slate-200 px-3 py-2 text-xs outline-none">
                    <option value="">Semua pekerja</option><option v-for="item in filters.pekerja" :key="item.id" :value="item.id">{{ item.nama }}</option>
                </select>
                <select v-model="filterState.kategori_id" class="rounded-xl border border-slate-200 px-3 py-2 text-xs outline-none">
                    <option value="">Semua kategori biaya</option><option v-for="item in filters.kategori" :key="item.id" :value="item.id">{{ item.nama }}</option>
                </select>
                <button class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#064e3b] px-3 py-2 text-xs font-bold text-white">
                    <Filter :size="14" />Terapkan
                </button>
            </div>
        </form>

        <section class="relative overflow-hidden rounded-[20px] bg-[linear-gradient(135deg,#064e3b,#087a64)] p-5 text-white shadow-[0_18px_45px_rgba(6,78,59,.16)] md:p-6">
            <div class="absolute -right-16 -top-20 h-48 w-48 rounded-full border-[30px] border-white/[0.05]"></div>
            <div class="relative flex flex-wrap items-end justify-between gap-5">
                <div>
                    <p class="text-sm font-medium text-emerald-100">Total biaya pekerjaan kebun</p>
                    <p class="mt-1 text-3xl font-bold tracking-tight md:text-4xl">{{ rupiah(dashboard.total_biaya_pekerjaan_kebun) }}</p>
                    <p class="mt-2 text-xs text-emerald-100">Upah nonpanen + biaya operasional · upah panen tidak termasuk</p>
                </div>
                <div class="rounded-xl bg-white/10 px-4 py-3 text-right backdrop-blur">
                    <p class="text-xs text-emerald-100">Pengeluaran kas aktual</p>
                    <p class="mt-1 font-bold">{{ rupiah(dashboard.total_pengeluaran_kas) }}</p>
                    <p class="mt-1 text-[11px] text-emerald-100">Hanya pembayaran yang sudah dilakukan</p>
                </div>
            </div>
            <div class="relative mt-5 grid grid-cols-2 gap-px overflow-hidden rounded-xl bg-white/15 sm:grid-cols-4">
                <div class="bg-white/[0.06] px-4 py-3"><p class="text-xs text-emerald-100">Upah nonpanen</p><p class="mt-1 text-sm font-bold">{{ rupiah(dashboard.total_upah_harian) }}</p></div>
                <div class="bg-white/[0.06] px-4 py-3"><p class="text-xs text-emerald-100">Biaya operasional</p><p class="mt-1 text-sm font-bold">{{ rupiah(dashboard.total_biaya_operasional) }}</p></div>
                <div class="bg-white/[0.06] px-4 py-3"><p class="text-xs text-emerald-100">Upah sudah dibayar</p><p class="mt-1 text-sm font-bold">{{ rupiah(dashboard.total_upah_dibayar) }}</p></div>
                <div class="bg-white/[0.06] px-4 py-3"><p class="text-xs text-emerald-100">Upah belum dibayar</p><p class="mt-1 text-sm font-bold">{{ rupiah(dashboard.total_upah_belum_dibayar) }}</p></div>
            </div>
            <p v-if="dashboard.total_biaya_operasional_belum_dialokasikan > 0" class="relative mt-3 rounded-lg bg-white/10 px-3 py-2 text-xs text-emerald-50">
                Biaya umum belum dialokasikan: {{ rupiah(dashboard.total_biaya_operasional_belum_dialokasikan) }} (kas dibayar: {{ rupiah(dashboard.pengeluaran_kas_belum_dialokasikan) }}). Tidak digandakan ke pekerja, pekerjaan, atau blok terfilter.
            </p>
        </section>

        <section class="mt-5 grid grid-cols-1 gap-3 sm:grid-cols-3">
            <article v-for="item in [
                { label: 'Bahan bakar', value: dashboard.biaya_bahan_bakar },
                { label: 'Konsumsi', value: dashboard.biaya_konsumsi },
                { label: 'Biaya lainnya', value: dashboard.biaya_lainnya },
            ]" :key="item.label" class="rounded-2xl border border-slate-200/70 bg-white p-4 shadow-[0_6px_22px_rgba(15,61,46,.035)]">
                <p class="text-sm text-slate-500">{{ item.label }}</p><p class="mt-1 text-lg font-bold text-slate-900">{{ rupiah(item.value) }}</p>
            </article>
        </section>

        <section class="mt-5 grid grid-cols-2 gap-3 md:grid-cols-4">
            <article v-for="card in [
                { label: 'Pekerja terdaftar', value: dashboard.pekerja_aktif, icon: Users, color: 'bg-emerald-50 text-emerald-700' },
                { label: 'Pekerja bekerja', value: dashboard.pekerja_bekerja_hari_ini, icon: UserCheck, color: 'bg-sky-50 text-sky-700' },
                { label: 'Setengah hari', value: dashboard.pekerja_setengah_hari, icon: Clock3, color: 'bg-amber-50 text-amber-700' },
                { label: 'Hari orang kerja', value: dashboard.total_hok, icon: TrendingUp, color: 'bg-violet-50 text-violet-700' },
                { label: 'Kegiatan', value: dashboard.jumlah_kegiatan_hari_ini, icon: ClipboardCheck, color: 'bg-teal-50 text-teal-700' },
                { label: 'Blok dikerjakan', value: dashboard.jumlah_blok_dikerjakan, icon: Blocks, color: 'bg-lime-50 text-lime-700' },
                { label: 'Pekerjaan selesai', value: dashboard.pekerjaan_selesai || 0, icon: CheckCircle2, color: 'bg-green-50 text-green-700' },
                { label: 'Dalam proses', value: dashboard.pekerjaan_belum_selesai?.length || 0, icon: CircleDashed, color: 'bg-orange-50 text-orange-700' },
            ]" :key="card.label" class="rounded-2xl border border-slate-200/70 bg-white p-4 shadow-[0_6px_22px_rgba(15,61,46,.035)] md:p-5">
                <div class="flex items-start justify-between gap-2">
                    <div><p class="text-xs font-medium text-slate-500 md:text-sm">{{ card.label }}</p><p class="mt-2 text-2xl font-bold text-slate-900">{{ card.value }}</p></div>
                    <div :class="card.color" class="grid h-10 w-10 shrink-0 place-items-center rounded-xl"><component :is="card.icon" :size="19" /></div>
                </div>
            </article>
        </section>

        <section class="mt-5 grid gap-5 xl:grid-cols-2">
            <article class="rounded-2xl border border-slate-200/70 bg-white p-5 shadow-[0_6px_22px_rgba(15,61,46,.035)]">
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-slate-400">Tren pengeluaran</p>
                <h2 class="mt-1 font-bold text-slate-900">Upah dan operasional harian</h2>
                <div class="mt-3 h-64"><canvas ref="trend"></canvas></div>
            </article>
            <article class="rounded-2xl border border-slate-200/70 bg-white p-5 shadow-[0_6px_22px_rgba(15,61,46,.035)]">
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-slate-400">Distribusi kategori</p>
                <h2 class="mt-1 font-bold text-slate-900">Biaya operasional</h2>
                <div class="mt-3 h-64"><canvas ref="categories"></canvas></div>
            </article>
            <article class="rounded-2xl border border-slate-200/70 bg-white p-5 shadow-[0_6px_22px_rgba(15,61,46,.035)] xl:col-span-2">
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-slate-400">Perbandingan biaya</p>
                <h2 class="mt-1 font-bold text-slate-900">Periode terpilih dibanding periode sebelumnya</h2>
                <div class="mt-3 h-64"><canvas ref="comparison"></canvas></div>
            </article>
        </section>

        <section class="mt-5 grid gap-5 xl:grid-cols-2">
            <article class="overflow-hidden rounded-2xl border border-slate-200/70 bg-white shadow-[0_6px_22px_rgba(15,61,46,.035)]">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                    <div><h2 class="font-bold text-slate-900">Pengeluaran operasional terbaru</h2><p class="text-xs text-slate-500">Transaksi tidak digabung atau dihitung ganda.</p></div>
                    <Link href="/biaya-operasional" class="text-xs font-bold text-emerald-700">Lihat semua</Link>
                </div>
                <div v-for="item in dashboard.biaya_operasional_terbaru" :key="item.id" class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-3.5 last:border-0">
                    <div class="min-w-0"><p class="truncate font-bold text-slate-800">{{ item.nama }}</p><p class="mt-0.5 truncate text-xs text-slate-500">{{ item.kategori_biaya?.nama }} · {{ formatIndonesianDate(item.tanggal) }}</p></div>
                    <b class="shrink-0 text-sm text-slate-800">{{ rupiah(item.jumlah) }}</b>
                </div>
                <div v-if="!dashboard.biaya_operasional_terbaru.length" class="px-5 py-10 text-center text-sm text-slate-400">Belum ada biaya operasional pada periode ini.</div>
            </article>
            <article class="overflow-hidden rounded-2xl border border-slate-200/70 bg-white shadow-[0_6px_22px_rgba(15,61,46,.035)]">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4"><h2 class="font-bold text-slate-900">Pekerjaan terbaru</h2><Link href="/pekerjaan" class="text-xs font-bold text-emerald-700">Lihat semua</Link></div>
                <div v-for="job in dashboard.pekerjaan_terbaru" :key="job.id" class="flex items-center justify-between border-b border-slate-100 px-5 py-3.5 last:border-0">
                    <div class="min-w-0"><p class="truncate font-bold text-slate-800">{{ job.jenis_pekerjaan?.nama }}</p><p class="mt-0.5 text-xs text-slate-500">{{ formatIndonesianDate(job.tanggal) }} · {{ job.status }}</p></div>
                    <Link :href="`/pekerjaan/${job.id}`" class="ml-3 rounded-lg bg-slate-50 px-3 py-1.5 text-xs font-bold text-slate-600">Detail</Link>
                </div>
                <div v-if="!dashboard.pekerjaan_terbaru.length" class="px-5 py-10 text-center text-sm text-slate-400">Belum ada pekerjaan.</div>
            </article>
        </section>

        <section class="mt-5 overflow-hidden rounded-2xl border border-slate-200/70 bg-white shadow-[0_6px_22px_rgba(15,61,46,.035)]">
            <div class="border-b border-slate-100 px-5 py-4"><h2 class="font-bold text-slate-900">Pekerjaan belum selesai</h2></div>
            <div v-for="job in dashboard.pekerjaan_belum_selesai" :key="job.id" class="flex items-center justify-between border-b border-slate-100 px-5 py-3.5 last:border-0">
                <div><p class="font-bold text-slate-800">{{ job.jenis_pekerjaan?.nama }}</p><p class="mt-0.5 text-xs text-slate-500">{{ formatIndonesianDate(job.tanggal) }}</p></div>
                <span class="rounded-full bg-amber-50 px-2.5 py-1 text-xs font-bold text-amber-700">{{ job.status }}</span>
            </div>
            <div v-if="!dashboard.pekerjaan_belum_selesai.length" class="px-5 py-10 text-center text-sm text-slate-400">Tidak ada pekerjaan aktif.</div>
        </section>
    </AppLayout>
</template>
