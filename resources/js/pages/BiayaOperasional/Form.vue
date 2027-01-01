<script setup lang="ts">
import AppLayout from '../../components/AppLayout.vue';
import { Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Calculator, ImagePlus, Plus, Receipt, Trash2 } from '@lucide/vue';
import { computed } from 'vue';
import { getTodayInJakarta } from '../../dates';

type CostRow = {
    kategori_biaya_id: number | string;
    tanggal: string;
    nama: string;
    kuantitas: number | string | null;
    satuan: string;
    harga_satuan: number | string | null;
    jumlah: number | string | null;
    metode_pembayaran: string;
    status_pembayaran: string;
    bukti_pembayaran: File | null;
    hapus_bukti: boolean;
    catatan: string;
    blok_ids: number[];
    pekerjaan_ids: number[];
};
type Expense = Omit<CostRow, 'bukti_pembayaran' | 'hapus_bukti'> & {
    id: number;
    bukti_pembayaran: string | null;
    bloks: { id: number }[];
    pekerjaans: { id: number }[];
};

const props = defineProps<{
    biaya: Expense | null;
    categories: { id: number; nama: string }[];
    blocks: { id: number; nama: string }[];
    jobs: { id: number; tanggal: string; status: string; jenis_pekerjaan?: { nama: string } }[];
}>();

const freshRow = (): CostRow => ({
    kategori_biaya_id: '',
    tanggal: props.biaya?.tanggal ?? getTodayInJakarta(),
    nama: '',
    kuantitas: '',
    satuan: '',
    harga_satuan: '',
    jumlah: '',
    metode_pembayaran: 'tunai',
    status_pembayaran: 'sudah_dibayar',
    bukti_pembayaran: null,
    hapus_bukti: false,
    catatan: '',
    blok_ids: [],
    pekerjaan_ids: [],
});

const initialRow = props.biaya
    ? {
        ...props.biaya,
        bukti_pembayaran: null,
        hapus_bukti: false,
        blok_ids: props.biaya.bloks.map(block => block.id),
        pekerjaan_ids: props.biaya.pekerjaans.map(job => job.id),
    }
    : freshRow();
const form = useForm<{ items: CostRow[] }>({ items: [initialRow] });
const rupiah = (value: number) => new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
}).format(value);
const calculatedAmount = (row: CostRow) => {
    if (row.kuantitas !== '' && row.kuantitas !== null && row.harga_satuan !== '' && row.harga_satuan !== null) {
        return Number(row.kuantitas) * Number(row.harga_satuan);
    }
    return Number(row.jumlah || 0);
};
const total = computed(() => form.items.reduce((sum, row) => sum + calculatedAmount(row), 0));
const hasAutomaticAmount = (row: CostRow) => row.kuantitas !== '' && row.kuantitas !== null
    && row.harga_satuan !== '' && row.harga_satuan !== null;
const recalculate = (row: CostRow) => {
    if (hasAutomaticAmount(row)) row.jumlah = calculatedAmount(row).toFixed(2);
};
const setEvidence = (row: CostRow, event: Event) => {
    const input = event.target as HTMLInputElement;
    row.bukti_pembayaran = input.files?.[0] ?? null;
    row.hapus_bukti = false;
};
const addRow = () => form.items.push(freshRow());
const removeRow = (index: number) => form.items.splice(index, 1);
const errorFor = (index: number, field: string) => props.biaya
    ? form.errors[field as keyof typeof form.errors]
    : form.errors[`items.${index}.${field}` as keyof typeof form.errors];
const submit = () => {
    if (props.biaya) {
        form.transform(data => ({ ...data.items[0], _method: 'put' }))
            .post(`/biaya-operasional/${props.biaya.id}`, { forceFormData: true });
        return;
    }
    form.post('/biaya-operasional', { forceFormData: true });
};
</script>

<template>
    <AppLayout>
        <header class="mb-6 flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-emerald-600">Operasional kebun</p>
                <h1 class="mt-1 text-2xl font-bold text-slate-900">{{ biaya ? 'Edit biaya operasional' : 'Tambah biaya operasional' }}</h1>
            </div>
            <Link href="/biaya-operasional" class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600">
                <ArrowLeft :size="16" />Kembali
            </Link>
        </header>

        <form class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_300px]" @submit.prevent="submit">
            <div class="space-y-4">
                <section v-for="(row, index) in form.items" :key="index" class="rounded-2xl border border-slate-200/70 bg-white p-5 shadow-[0_6px_22px_rgba(15,61,46,.035)]">
                    <div class="mb-4 flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <span class="grid h-9 w-9 place-items-center rounded-xl bg-emerald-50 text-emerald-700"><Receipt :size="18" /></span>
                            <div>
                                <h2 class="font-bold text-slate-900">Pengeluaran {{ index + 1 }}</h2>
                                <p class="text-xs text-slate-500">Nilai biaya disimpan satu kali meski terkait beberapa kegiatan atau blok.</p>
                            </div>
                        </div>
                        <button v-if="!biaya && form.items.length > 1" type="button" class="rounded-lg p-2 text-red-600 hover:bg-red-50" aria-label="Hapus pengeluaran" @click="removeRow(index)">
                            <Trash2 :size="17" />
                        </button>
                    </div>

                    <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                        <label class="space-y-1.5">
                            <span class="text-xs font-bold text-slate-600">Tanggal pengeluaran</span>
                            <input v-model="row.tanggal" type="date" required class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-emerald-500">
                            <span v-if="errorFor(index, 'tanggal')" class="text-xs text-red-600">{{ errorFor(index, 'tanggal') }}</span>
                        </label>
                        <label class="space-y-1.5">
                            <span class="text-xs font-bold text-slate-600">Kategori biaya</span>
                            <select v-model="row.kategori_biaya_id" required class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm outline-none focus:border-emerald-500">
                                <option value="">Pilih kategori</option>
                                <option v-for="category in categories" :key="category.id" :value="category.id">{{ category.nama }}</option>
                            </select>
                            <span v-if="errorFor(index, 'kategori_biaya_id')" class="text-xs text-red-600">{{ errorFor(index, 'kategori_biaya_id') }}</span>
                        </label>
                        <label class="space-y-1.5 md:col-span-2 xl:col-span-1">
                            <span class="text-xs font-bold text-slate-600">Nama / deskripsi</span>
                            <input v-model="row.nama" required maxlength="255" placeholder="Contoh: Bensin mobil" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-emerald-500">
                            <span v-if="errorFor(index, 'nama')" class="text-xs text-red-600">{{ errorFor(index, 'nama') }}</span>
                        </label>
                        <label class="space-y-1.5">
                            <span class="text-xs font-bold text-slate-600">Kuantitas (opsional)</span>
                            <input v-model="row.kuantitas" type="number" min="0.001" step="0.001" placeholder="Contoh: 10" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-emerald-500" @input="recalculate(row)">
                        </label>
                        <label class="space-y-1.5">
                            <span class="text-xs font-bold text-slate-600">Satuan (opsional)</span>
                            <input v-model="row.satuan" maxlength="100" placeholder="Liter, unit, orang" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-emerald-500">
                        </label>
                        <label class="space-y-1.5">
                            <span class="text-xs font-bold text-slate-600">Harga satuan (opsional)</span>
                            <input v-model="row.harga_satuan" type="number" min="0.01" step="0.01" placeholder="0" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-emerald-500" @input="recalculate(row)">
                        </label>
                        <label class="space-y-1.5 md:col-span-2 xl:col-span-1">
                            <span class="text-xs font-bold text-slate-600">Total nominal (Rp)</span>
                            <input v-model="row.jumlah" type="number" min="0.01" step="0.01" :readonly="hasAutomaticAmount(row)" placeholder="0" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-emerald-500 read-only:bg-slate-50">
                            <span class="text-xs text-slate-400">{{ hasAutomaticAmount(row) ? 'Dihitung dari kuantitas × harga satuan.' : 'Masukkan total atau isi kuantitas dan harga satuan.' }}</span>
                            <span v-if="errorFor(index, 'jumlah')" class="block text-xs text-red-600">{{ errorFor(index, 'jumlah') }}</span>
                        </label>
                        <label class="space-y-1.5">
                            <span class="text-xs font-bold text-slate-600">Metode pembayaran</span>
                            <select v-model="row.metode_pembayaran" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm outline-none focus:border-emerald-500">
                                <option value="tunai">Tunai</option>
                                <option value="transfer">Transfer</option>
                                <option value="lainnya">Lainnya</option>
                            </select>
                        </label>
                        <label class="space-y-1.5">
                            <span class="text-xs font-bold text-slate-600">Status pembayaran</span>
                            <select v-model="row.status_pembayaran" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm outline-none focus:border-emerald-500">
                                <option value="sudah_dibayar">Sudah dibayar</option>
                                <option value="belum_dibayar">Belum dibayar</option>
                            </select>
                        </label>
                    </div>

                    <div class="mt-4 grid gap-4 lg:grid-cols-2">
                        <fieldset class="rounded-xl border border-slate-200 p-3">
                            <legend class="px-1 text-xs font-bold text-slate-600">Blok terkait (opsional)</legend>
                            <div v-if="blocks.length" class="grid max-h-28 grid-cols-2 gap-2 overflow-y-auto">
                                <label v-for="block in blocks" :key="block.id" class="flex items-center gap-2 text-xs text-slate-600">
                                    <input v-model="row.blok_ids" type="checkbox" :value="block.id" class="accent-emerald-700">{{ block.nama }}
                                </label>
                            </div>
                            <p v-else class="text-xs text-slate-400">Belum ada data blok kebun pada database.</p>
                        </fieldset>
                        <fieldset class="rounded-xl border border-slate-200 p-3">
                            <legend class="px-1 text-xs font-bold text-slate-600">Pekerjaan terkait (opsional)</legend>
                            <div v-if="jobs.length" class="grid max-h-28 grid-cols-1 gap-2 overflow-y-auto">
                                <label v-for="job in jobs" :key="job.id" class="flex items-center gap-2 text-xs text-slate-600">
                                    <input v-model="row.pekerjaan_ids" type="checkbox" :value="job.id" class="accent-emerald-700">
                                    {{ job.jenis_pekerjaan?.nama || 'Pekerjaan' }} · {{ job.tanggal }}
                                </label>
                            </div>
                            <p v-else class="text-xs text-slate-400">Pengeluaran tetap dapat dicatat sebagai biaya umum.</p>
                        </fieldset>
                    </div>

                    <div class="mt-4 grid gap-4 md:grid-cols-2">
                        <label class="block space-y-1.5">
                            <span class="text-xs font-bold text-slate-600">Foto bukti pembayaran</span>
                            <span class="flex items-center gap-2 rounded-xl border border-dashed border-slate-300 px-3 py-2.5 text-sm text-slate-500">
                                <ImagePlus :size="17" />
                                <input type="file" accept="image/jpeg,image/png,image/webp" class="min-w-0 flex-1 text-xs" @change="setEvidence(row, $event)">
                            </span>
                            <span v-if="biaya?.bukti_pembayaran" class="flex items-center gap-2 text-xs">
                                <a :href="`/storage/${biaya.bukti_pembayaran}`" target="_blank" class="font-semibold text-emerald-700">Lihat bukti tersimpan</a>
                                <label class="flex items-center gap-1 text-slate-500"><input v-model="row.hapus_bukti" type="checkbox">Hapus bukti</label>
                            </span>
                            <span v-if="errorFor(index, 'bukti_pembayaran')" class="text-xs text-red-600">{{ errorFor(index, 'bukti_pembayaran') }}</span>
                        </label>
                        <label class="block space-y-1.5">
                            <span class="text-xs font-bold text-slate-600">Catatan</span>
                            <textarea v-model="row.catatan" rows="2" maxlength="5000" placeholder="Catatan tambahan (opsional)" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-emerald-500"></textarea>
                        </label>
                    </div>
                </section>

                <button v-if="!biaya" type="button" class="inline-flex items-center gap-2 rounded-xl border border-emerald-200 bg-white px-4 py-2.5 text-sm font-bold text-emerald-800" @click="addRow">
                    <Plus :size="16" />Tambah pengeluaran lain
                </button>
            </div>

            <aside class="h-fit rounded-2xl border border-slate-200/70 bg-white p-5 shadow-[0_8px_26px_rgba(15,61,46,.055)] xl:sticky xl:top-24">
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-slate-400">Ringkasan</p>
                <h2 class="mt-1 font-bold text-slate-900">Siap disimpan</h2>
                <div class="mt-5 space-y-3">
                    <div class="flex justify-between border-b border-slate-100 pb-3 text-sm"><span class="text-slate-500">Jumlah transaksi</span><b>{{ form.items.length }}</b></div>
                    <div class="rounded-xl bg-emerald-50 p-3">
                        <p class="text-xs text-emerald-700">Total biaya operasional</p>
                        <p class="mt-1 text-xl font-bold text-emerald-900">{{ rupiah(total) }}</p>
                    </div>
                    <p class="flex items-start gap-2 rounded-xl bg-slate-50 p-3 text-xs leading-5 text-slate-600">
                        <Calculator class="mt-0.5 shrink-0 text-emerald-700" :size="15" />
                        Pengeluaran umum tetap tersimpan satu kali dan tidak dibagi ke blok atau pekerjaan tanpa dasar alokasi.
                    </p>
                    <p v-if="form.errors.items" class="text-sm text-red-600">{{ form.errors.items }}</p>
                </div>
                <button type="submit" :disabled="form.processing" class="mt-5 flex w-full items-center justify-center gap-2 rounded-xl bg-[#064e3b] py-3 font-bold text-white shadow-[0_8px_20px_rgba(6,78,59,.16)] disabled:opacity-60">
                    {{ form.processing ? 'Menyimpan...' : (biaya ? 'Simpan perubahan' : 'Simpan pengeluaran') }}
                </button>
            </aside>
        </form>
    </AppLayout>
</template>
