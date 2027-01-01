<script setup lang="ts">
import AppLayout from '../../components/AppLayout.vue';
import { Link, router } from '@inertiajs/vue3';
import { ArrowLeft, CalendarDays, MapPin, Pencil, Receipt, Trash2 } from '@lucide/vue';
import { formatIndonesianDate, formatIndonesianDateTime } from '../../dates';
import { computed } from 'vue';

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
type Snapshot = Record<string, unknown>;
type Activity = {
    id: number;
    aksi: string;
    detail: { sebelum?: Snapshot; sesudah?: Snapshot } | null;
    created_at: string;
};
type ActivityReferences = {
    categories: Record<string, string>;
    blocks: Record<string, string>;
    jobs: Record<string, string>;
};

const props = defineProps<{
    biaya: Expense;
    riwayat: Activity[];
    activityReferences: ActivityReferences;
}>();
const rupiah = (value: number | string) => new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
}).format(Number(value || 0));

const historyFields = [
    { key: 'tanggal', label: 'Tanggal' },
    { key: 'nama', label: 'Nama biaya' },
    { key: 'kategori_biaya_id', label: 'Kategori' },
    { key: 'kuantitas', label: 'Kuantitas' },
    { key: 'satuan', label: 'Satuan' },
    { key: 'harga_satuan', label: 'Harga satuan' },
    { key: 'jumlah', label: 'Total biaya' },
    { key: 'metode_pembayaran', label: 'Metode pembayaran' },
    { key: 'status_pembayaran', label: 'Status pembayaran' },
    { key: 'bukti_pembayaran', label: 'Bukti pembayaran' },
    { key: 'catatan', label: 'Catatan' },
    { key: 'blok_ids', label: 'Blok kebun' },
    { key: 'pekerjaan_ids', label: 'Pekerjaan' },
] as const;

type HistoryField = (typeof historyFields)[number]['key'];

const formatHistoryValue = (key: HistoryField, value: unknown): string => {
    if (value === null || value === undefined || value === '') {
        return 'Tidak ada';
    }

    if (key === 'tanggal') {
        return formatIndonesianDate(String(value));
    }

    if (key === 'kategori_biaya_id') {
        return props.activityReferences.categories[String(value)] ?? 'Kategori tidak tersedia';
    }

    if (key === 'kuantitas' || key === 'satuan') {
        return String(value);
    }

    if (key === 'harga_satuan' || key === 'jumlah') {
        return rupiah(String(value));
    }

    if (key === 'metode_pembayaran') {
        return ({ tunai: 'Tunai', transfer: 'Transfer', lainnya: 'Lainnya' } as Record<string, string>)[String(value)]
            ?? String(value);
    }

    if (key === 'status_pembayaran') {
        return ({ sudah_dibayar: 'Sudah dibayar', belum_dibayar: 'Belum dibayar' } as Record<string, string>)[String(value)]
            ?? String(value);
    }

    if (key === 'bukti_pembayaran') {
        return value ? 'Bukti tersimpan' : 'Tidak ada bukti';
    }

    if (key === 'blok_ids' || key === 'pekerjaan_ids') {
        if (!Array.isArray(value) || value.length === 0) {
            return 'Tidak dialokasikan';
        }

        const references = key === 'blok_ids'
            ? props.activityReferences.blocks
            : props.activityReferences.jobs;

        return value.map((id) => references[String(id)] ?? `Data #${id}`).join(', ');
    }

    if (key === 'catatan' && typeof value === 'string') {
        return value;
    }

    return String(value);
};

const activityTitle = (action: string): string => ({
    ditambahkan: 'Biaya ditambahkan',
    diperbarui: 'Biaya diperbarui',
    dibatalkan: 'Biaya dibatalkan',
}[action] ?? action.replaceAll('_', ' '));

const activityRows = (activity: Activity) => {
    const before = activity.detail?.sebelum;
    const after = activity.detail?.sesudah;
    const isUpdate = activity.aksi === 'diperbarui' && before !== undefined && after !== undefined;
    const snapshot = activity.aksi === 'dibatalkan' ? before : after ?? before;

    if (!snapshot && !isUpdate) {
        return [];
    }

    return historyFields
        .filter(({ key }) => {
            if (isUpdate) {
                return JSON.stringify(before?.[key]) !== JSON.stringify(after?.[key]);
            }

            const value = snapshot?.[key];

            return value !== undefined
                && value !== null
                && value !== ''
                && (!Array.isArray(value) || value.length > 0);
        })
        .map(({ key, label }) => ({
            key,
            label,
            before: before?.[key] === undefined ? '—' : formatHistoryValue(key, before[key]),
            after: snapshot?.[key] === undefined ? '—' : formatHistoryValue(key, snapshot[key]),
            isUpdate,
        }));
};

const historyActivities = computed(() => props.riwayat.map((activity) => ({
    ...activity,
    title: activityTitle(activity.aksi),
    rows: activityRows(activity),
})));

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
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 sm:px-6">
                <div>
                    <h2 class="font-bold text-slate-900">Riwayat perubahan</h2>
                    <p class="mt-1 text-sm text-slate-500">Catatan aktivitas dan rincian yang berubah.</p>
                </div>
                <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-800">
                    {{ riwayat.length }} aktivitas
                </span>
            </div>
            <div v-if="historyActivities.length" class="divide-y divide-slate-100">
                <article v-for="log in historyActivities" :key="log.id" class="relative px-5 py-5 sm:px-6">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <span
                                :class="{
                                    'bg-emerald-100 text-emerald-800': log.aksi === 'ditambahkan',
                                    'bg-blue-100 text-blue-800': log.aksi === 'diperbarui',
                                    'bg-rose-100 text-rose-800': log.aksi === 'dibatalkan',
                                }"
                                class="grid h-10 w-10 shrink-0 place-items-center rounded-xl text-lg font-bold"
                                aria-hidden="true"
                            >
                                {{ log.aksi === 'ditambahkan' ? '+' : log.aksi === 'diperbarui' ? '~' : '-' }}
                            </span>
                            <div>
                                <p class="font-bold text-slate-900">{{ log.title }}</p>
                                <time class="mt-0.5 block text-xs text-slate-500">{{ formatIndonesianDateTime(log.created_at) }}</time>
                            </div>
                        </div>
                        <span
                            :class="{
                                'bg-emerald-50 text-emerald-800': log.aksi === 'ditambahkan',
                                'bg-blue-50 text-blue-800': log.aksi === 'diperbarui',
                                'bg-rose-50 text-rose-800': log.aksi === 'dibatalkan',
                            }"
                            class="rounded-full px-3 py-1 text-xs font-semibold capitalize"
                        >
                            {{ log.aksi.replaceAll('_', ' ') }}
                        </span>
                    </div>

                    <div v-if="log.rows.length" class="mt-4 grid gap-2 sm:grid-cols-2">
                        <div
                            v-for="row in log.rows"
                            :key="row.key"
                            class="min-w-0 rounded-xl border border-slate-100 bg-slate-50/80 p-3"
                        >
                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">{{ row.label }}</p>
                            <div v-if="row.isUpdate" class="mt-1 flex flex-wrap items-center gap-2 text-sm">
                                <span class="break-words text-slate-500">{{ row.before }}</span>
                                <span class="text-xs font-medium text-emerald-600">menjadi</span>
                                <span class="break-words font-semibold text-slate-900">{{ row.after }}</span>
                            </div>
                            <p v-else class="mt-1 break-words text-sm font-semibold text-slate-800">{{ row.after }}</p>
                        </div>
                    </div>
                    <p v-else class="mt-4 rounded-xl bg-slate-50 px-4 py-3 text-sm text-slate-500">
                        Rincian perubahan tidak tersedia.
                    </p>
                </article>
            </div>
            <div v-else class="px-5 py-12 text-center sm:px-6">
                <p class="font-semibold text-slate-700">Belum ada riwayat perubahan</p>
                <p class="mt-1 text-sm text-slate-500">Aktivitas transaksi akan tampil di sini.</p>
            </div>
        </section>
    </AppLayout>
</template>
