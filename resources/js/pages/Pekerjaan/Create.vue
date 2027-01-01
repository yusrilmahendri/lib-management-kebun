<script setup lang="ts">
import AppLayout from '../../components/AppLayout.vue';
import { useForm } from '@inertiajs/vue3';
import { CalendarDays, Check, MapPin, Plus, Receipt, Search, Sprout, Trash2, Users } from '@lucide/vue';
import { computed, ref } from 'vue';
import { getTodayInJakarta } from '../../dates';

type CostRow = {
    kategori_biaya_id: number | string;
    tanggal: string;
    nama: string;
    kuantitas: number | string;
    satuan: string;
    harga_satuan: number | string;
    jumlah: number | string;
    metode_pembayaran: string;
    status_pembayaran: string;
    bukti_pembayaran: File | null;
    catatan: string;
    blok_ids: number[];
};

const props = defineProps<{
    pekerja: any[];
    blok: any[];
    jenis: any[];
    kategoriBiaya: { id: number; nama: string }[];
}>();
const form = useForm({
    tanggal: getTodayInJakarta(),
    jenis_pekerjaan_id: '',
    deskripsi: '',
    catatan: '',
    status: 'direncanakan',
    blok_ids: [] as number[],
    pekerja_ids: [] as number[],
    biaya_operasional: [] as CostRow[],
});
const workerSearch = ref('');
const filteredWorkers = computed(() => props.pekerja.filter((worker: any) => (
    worker.nama.toLowerCase().includes(workerSearch.value.toLowerCase())
)));
const totalUpah = computed(() => props.pekerja
    .filter((worker: any) => form.pekerja_ids.includes(worker.id))
    .reduce((total: number, worker: any) => total + Number(worker.profil?.tarif_harian || 0), 0));
const totalBiaya = computed(() => form.biaya_operasional.reduce((total, item) => (
    total + (item.kuantitas !== '' && item.harga_satuan !== ''
        ? Number(item.kuantitas) * Number(item.harga_satuan)
        : Number(item.jumlah || 0))
), 0));
const pilihSemua = () => {
    form.pekerja_ids = props.pekerja.map((worker: any) => worker.id);
};
const submit = () => form.post('/pekerjaan', { forceFormData: true });
const tambahBiaya = () => form.biaya_operasional.push({
    kategori_biaya_id: '',
    tanggal: form.tanggal,
    nama: '',
    kuantitas: '',
    satuan: '',
    harga_satuan: '',
    jumlah: '',
    metode_pembayaran: 'tunai',
    status_pembayaran: 'sudah_dibayar',
    bukti_pembayaran: null,
    catatan: '',
    blok_ids: [],
});
const hitungBiaya = (item: CostRow) => {
    if (item.kuantitas !== '' && item.harga_satuan !== '') {
        item.jumlah = (Number(item.kuantitas) * Number(item.harga_satuan)).toFixed(2);
    }
};
const setBukti = (item: CostRow, event: Event) => {
    const input = event.target as HTMLInputElement;
    item.bukti_pembayaran = input.files?.[0] ?? null;
};
</script>

<template>
    <AppLayout>
        <header class="mb-6 flex items-end justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-emerald-600">Operasional</p>
                <h1 class="mt-1 text-2xl font-bold text-slate-900">Tambah Pekerjaan Harian</h1>
            </div>
        </header>

        <form class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_320px]" @submit.prevent="submit">
            <div class="space-y-5">
                <section class="rounded-2xl border border-slate-200/70 bg-white p-5 shadow-[0_6px_22px_rgba(15,61,46,.035)]">
                    <div class="mb-4 flex items-center gap-3">
                        <div class="grid h-9 w-9 place-items-center rounded-xl bg-emerald-50 text-emerald-700"><Sprout :size="18" /></div>
                        <div><h2 class="font-bold text-slate-900">Informasi pekerjaan</h2><p class="text-xs text-slate-500">Tanggal, jenis kegiatan, dan status</p></div>
                    </div>
                    <div class="grid gap-3 md:grid-cols-3">
                        <label class="space-y-1.5"><span class="text-xs font-bold text-slate-600">Tanggal</span><input v-model="form.tanggal" type="date" required class="w-full rounded-xl border border-slate-200 px-3 py-2.5 outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100"></label>
                        <label class="space-y-1.5"><span class="text-xs font-bold text-slate-600">Jenis pekerjaan</span><select v-model="form.jenis_pekerjaan_id" required class="w-full rounded-xl border border-slate-200 px-3 py-2.5 outline-none focus:border-emerald-500"><option value="">Pilih jenis pekerjaan</option><option v-for="jobType in jenis" :key="jobType.id" :value="jobType.id">{{ jobType.nama }}</option></select></label>
                        <label class="space-y-1.5"><span class="text-xs font-bold text-slate-600">Status</span><select v-model="form.status" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 outline-none focus:border-emerald-500"><option value="direncanakan">Direncanakan</option><option value="sedang_dikerjakan">Sedang dikerjakan</option><option value="selesai">Selesai</option><option value="dilanjutkan">Dilanjutkan hari berikutnya</option></select></label>
                    </div>
                    <div class="mt-3 grid gap-3 md:grid-cols-2"><textarea v-model="form.deskripsi" placeholder="Deskripsi pekerjaan" class="min-h-20 rounded-xl border border-slate-200 px-3 py-2.5 outline-none focus:border-emerald-500"></textarea><textarea v-model="form.catatan" placeholder="Catatan lapangan" class="min-h-20 rounded-xl border border-slate-200 px-3 py-2.5 outline-none focus:border-emerald-500"></textarea></div>
                </section>

                <section class="rounded-2xl border border-slate-200/70 bg-white p-5 shadow-[0_6px_22px_rgba(15,61,46,.035)]">
                    <div class="mb-4 flex items-center justify-between">
                        <div class="flex items-center gap-3"><div class="grid h-9 w-9 place-items-center rounded-xl bg-sky-50 text-sky-700"><MapPin :size="18" /></div><div><h2 class="font-bold text-slate-900">Lokasi pekerjaan</h2><p class="text-xs text-slate-500">Pilih satu atau beberapa blok</p></div></div>
                        <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-600">{{ form.blok_ids.length }} dipilih</span>
                    </div>
                    <div v-if="blok.length" class="grid max-h-64 grid-cols-2 gap-2 overflow-y-auto md:grid-cols-3">
                        <label v-for="block in blok" :key="block.id" :class="form.blok_ids.includes(block.id) ? 'border-emerald-400 bg-emerald-50/70 ring-1 ring-emerald-400' : 'border-slate-200 hover:border-slate-300'" class="flex cursor-pointer items-center gap-2.5 rounded-xl border p-3 transition">
                            <input v-model="form.blok_ids" type="checkbox" :value="block.id" class="h-4 w-4 accent-emerald-700"><span class="text-sm font-semibold text-slate-700">{{ block.nama }}</span>
                        </label>
                    </div>
                    <p v-else class="rounded-xl bg-slate-50 p-4 text-sm text-slate-500">Belum ada data blok kebun pada database bersama.</p>
                </section>

                <section class="rounded-2xl border border-slate-200/70 bg-white p-5 shadow-[0_6px_22px_rgba(15,61,46,.035)]">
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-3"><div class="grid h-9 w-9 place-items-center rounded-xl bg-violet-50 text-violet-700"><Users :size="18" /></div><div><h2 class="font-bold text-slate-900">Pekerja terlibat</h2><p class="text-xs text-slate-500">Pilih banyak pekerja sekaligus</p></div></div>
                        <div class="flex items-center gap-2"><div class="relative"><Search class="absolute left-3 top-2.5 text-slate-400" :size="16" /><input v-model="workerSearch" placeholder="Cari pekerja" class="rounded-xl border border-slate-200 py-2 pl-9 pr-3 text-sm outline-none focus:border-emerald-500"></div><button type="button" @click="pilihSemua" class="rounded-xl border border-emerald-200 px-3 py-2 text-sm font-bold text-emerald-700">Pilih semua</button></div>
                    </div>
                    <div v-if="filteredWorkers.length" class="grid max-h-72 grid-cols-1 gap-2 overflow-y-auto sm:grid-cols-2 lg:grid-cols-3">
                        <label v-for="worker in filteredWorkers" :key="worker.id" :class="form.pekerja_ids.includes(worker.id) ? 'border-emerald-400 bg-emerald-50/60' : 'border-slate-200'" class="flex cursor-pointer items-center gap-3 rounded-xl border p-3 transition">
                            <input v-model="form.pekerja_ids" type="checkbox" :value="worker.id" class="h-4 w-4 accent-emerald-700">
                            <div class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-slate-100 text-xs font-bold text-slate-600">{{ worker.nama.charAt(0).toUpperCase() }}</div>
                            <div class="min-w-0"><p class="truncate text-sm font-bold text-slate-800">{{ worker.nama }}</p><p class="text-xs text-slate-500">{{ worker.profil?.tarif_harian ? `Rp${Number(worker.profil.tarif_harian).toLocaleString('id-ID')}` : 'Tarif belum diatur' }}</p></div>
                        </label>
                    </div>
                    <p v-else class="rounded-xl bg-slate-50 p-4 text-sm text-slate-500">Tidak ada pekerja yang cocok dengan pencarian.</p>
                </section>

                <section class="rounded-2xl border border-slate-200/70 bg-white p-5 shadow-[0_6px_22px_rgba(15,61,46,.035)]">
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-3"><div class="grid h-9 w-9 place-items-center rounded-xl bg-amber-50 text-amber-700"><Receipt :size="18" /></div><div><h2 class="font-bold text-slate-900">Biaya Operasional</h2><p class="text-xs text-slate-500">Opsional · transaksi terkait pekerjaan ini disimpan satu kali.</p></div></div>
                        <button type="button" @click="tambahBiaya" class="inline-flex items-center gap-2 rounded-xl border border-emerald-200 px-3 py-2 text-sm font-bold text-emerald-700"><Plus :size="16" />Tambah biaya</button>
                    </div>
                    <div v-if="!form.biaya_operasional.length" class="rounded-xl border border-dashed border-slate-200 px-4 py-6 text-center text-sm text-slate-500">Belum ada biaya tambahan. Pekerjaan tetap dapat disimpan tanpa biaya operasional.</div>
                    <div v-for="(item, index) in form.biaya_operasional" :key="index" class="mb-3 rounded-xl border border-slate-200 p-4 last:mb-0">
                        <div class="mb-3 flex items-center justify-between"><p class="text-sm font-bold text-slate-800">Pengeluaran {{ index + 1 }}</p><button type="button" class="rounded-lg p-2 text-red-600 hover:bg-red-50" aria-label="Hapus pengeluaran" @click="form.biaya_operasional.splice(index, 1)"><Trash2 :size="16" /></button></div>
                        <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                            <label class="space-y-1"><span class="text-xs font-bold text-slate-600">Kategori</span><select v-model="item.kategori_biaya_id" required class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm"><option value="">Pilih kategori</option><option v-for="category in kategoriBiaya" :key="category.id" :value="category.id">{{ category.nama }}</option></select></label>
                            <label class="space-y-1"><span class="text-xs font-bold text-slate-600">Tanggal pengeluaran</span><input v-model="item.tanggal" type="date" required class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm"></label>
                            <label class="space-y-1"><span class="text-xs font-bold text-slate-600">Nama pengeluaran</span><input v-model="item.nama" required maxlength="255" placeholder="Contoh: Air minum pekerja" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm"></label>
                            <label class="space-y-1"><span class="text-xs font-bold text-slate-600">Kuantitas</span><input v-model="item.kuantitas" type="number" min="0.001" step="0.001" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm" @input="hitungBiaya(item)"></label>
                            <label class="space-y-1"><span class="text-xs font-bold text-slate-600">Satuan</span><input v-model="item.satuan" maxlength="100" placeholder="Liter, unit, orang" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm"></label>
                            <label class="space-y-1"><span class="text-xs font-bold text-slate-600">Harga satuan</span><input v-model="item.harga_satuan" type="number" min="0.01" step="0.01" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm" @input="hitungBiaya(item)"></label>
                            <label class="space-y-1"><span class="text-xs font-bold text-slate-600">Total nominal (Rp)</span><input v-model="item.jumlah" type="number" min="0.01" step="0.01" :readonly="item.kuantitas !== '' && item.harga_satuan !== ''" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm read-only:bg-slate-50"></label>
                            <label class="space-y-1"><span class="text-xs font-bold text-slate-600">Metode pembayaran</span><select v-model="item.metode_pembayaran" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm"><option value="tunai">Tunai</option><option value="transfer">Transfer</option><option value="lainnya">Lainnya</option></select></label>
                            <label class="space-y-1"><span class="text-xs font-bold text-slate-600">Status pembayaran</span><select v-model="item.status_pembayaran" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm"><option value="sudah_dibayar">Sudah dibayar</option><option value="belum_dibayar">Belum dibayar</option></select></label>
                            <label class="space-y-1"><span class="text-xs font-bold text-slate-600">Foto nota</span><input type="file" accept="image/jpeg,image/png,image/webp" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs" @change="setBukti(item, $event)"></label>
                            <label class="space-y-1 md:col-span-2"><span class="text-xs font-bold text-slate-600">Catatan</span><input v-model="item.catatan" maxlength="5000" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm"></label>
                        </div>
                        <fieldset v-if="form.blok_ids.length" class="mt-3 rounded-xl border border-slate-200 p-3">
                            <legend class="px-1 text-xs font-bold text-slate-600">Blok terkait biaya (opsional)</legend>
                            <div class="flex flex-wrap gap-3"><label v-for="block in blok.filter((candidate: any) => form.blok_ids.includes(candidate.id))" :key="block.id" class="flex items-center gap-2 text-xs text-slate-600"><input v-model="item.blok_ids" type="checkbox" :value="block.id" class="accent-emerald-700">{{ block.nama }}</label></div>
                        </fieldset>
                    </div>
                    <p v-if="form.errors.biaya_operasional" class="mt-3 text-sm text-red-600">{{ form.errors.biaya_operasional }}</p>
                </section>
            </div>

            <aside class="h-fit rounded-2xl border border-slate-200/70 bg-white p-5 shadow-[0_8px_26px_rgba(15,61,46,.055)] xl:sticky xl:top-24">
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-slate-400">Ringkasan</p><h2 class="mt-1 font-bold text-slate-900">Siap disimpan</h2>
                <div class="mt-5 space-y-3">
                    <div class="flex justify-between border-b border-slate-100 pb-3 text-sm"><span class="text-slate-500">Pekerja</span><b>{{ form.pekerja_ids.length }} orang</b></div>
                    <div class="flex justify-between border-b border-slate-100 pb-3 text-sm"><span class="text-slate-500">Blok</span><b>{{ form.blok_ids.length }} blok</b></div>
                    <div class="flex justify-between border-b border-slate-100 pb-3 text-sm"><span class="text-slate-500">Total HOK</span><b>{{ form.pekerja_ids.length }} HOK</b></div>
                    <div class="rounded-xl bg-emerald-50 p-3"><p class="text-xs text-emerald-700">Estimasi upah baru</p><p class="mt-1 text-xl font-bold text-emerald-900">Rp{{ Number(totalUpah).toLocaleString('id-ID') }}</p></div>
                    <div class="rounded-xl bg-amber-50 p-3"><p class="text-xs text-amber-700">Biaya operasional</p><p class="mt-1 text-lg font-bold text-amber-900">Rp{{ Number(totalBiaya).toLocaleString('id-ID') }}</p></div>
                </div>
                <div v-if="form.pekerja_ids.length" class="mt-3 rounded-xl border border-sky-100 bg-sky-50 px-3 py-2 text-xs leading-5 text-sky-800">Penugasan tambahan pada tanggal yang sama tidak membuat upah harian baru.</div>
                <button :disabled="form.processing" class="mt-5 flex w-full items-center justify-center gap-2 rounded-xl bg-[#064e3b] py-3 font-bold text-white shadow-[0_8px_20px_rgba(6,78,59,.16)] disabled:opacity-60"><Check :size="18" />{{ form.processing ? 'Menyimpan...' : 'Simpan Pekerjaan' }}</button>
            </aside>
        </form>
    </AppLayout>
</template>
