<script setup lang="ts">
import AppLayout from '../../components/AppLayout.vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import { Eye, Search, SlidersHorizontal } from '@lucide/vue';
import { ref } from 'vue';

type Worker = {
    id: number;
    nama: string;
    profil?: {
        tarif_harian: number | string | null;
        jenis_kelamin: string | null;
        catatan: string | null;
    } | null;
};

const { pekerja, summary } = defineProps<{
    pekerja: { data: Worker[] };
    summary: { total: number; terdaftar: number; belum: number };
}>();

const modalOpen = ref(false);
const selectedWorker = ref<Worker | null>(null);
const form = useForm({
    nama: '',
    tarif_harian: 0,
    jenis_kelamin: '',
    catatan: '',
    alasan: '',
});

const openEdit = (worker: Worker) => {
    selectedWorker.value = worker;
    form.nama = worker.nama;
    form.tarif_harian = Number(worker.profil?.tarif_harian ?? 0);
    form.jenis_kelamin = worker.profil?.jenis_kelamin ?? '';
    form.catatan = worker.profil?.catatan ?? '';
    form.alasan = '';
    modalOpen.value = true;
};

const closeEdit = () => {
    modalOpen.value = false;
    selectedWorker.value = null;
    form.clearErrors();
};

const submit = () => {
    const worker = selectedWorker.value;

    if (!worker) {
        return;
    }

    form.put(`/pekerja/${worker.id}`, {
        preserveScroll: true,
        onSuccess: closeEdit,
    });
};

const search = ref('');
const filter = () => router.get('/pekerja', { search: search.value }, { preserveState: true, replace: true });
</script>

<template>
    <AppLayout>
        <header class="mb-6 flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm font-medium text-emerald-700">Master Data</p>
                <h1 class="mt-1 text-2xl font-bold text-slate-900">Data Pekerja</h1>
                <p class="mt-1 text-sm text-slate-500">Kelola identitas, tarif, dan catatan pekerja kebun.</p>
            </div>
        </header>

        <section class="mb-6 grid grid-cols-2 gap-4 xl:grid-cols-4">
            <article
                v-for="(item, index) in [
                    [summary.total, 'Total pekerja'],
                    [summary.terdaftar, 'Tarif terdaftar'],
                    [summary.belum, 'Belum memiliki tarif'],
                    [pekerja.data.length, 'Pada halaman ini'],
                ]"
                :key="index"
                class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-[0_8px_24px_rgba(15,61,46,.04)]"
            >
                <p class="text-sm text-slate-500">{{ item[1] }}</p>
                <p class="mt-2 text-2xl font-bold text-slate-900">{{ item[0] }}</p>
            </article>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-[0_8px_24px_rgba(15,61,46,.04)]">
            <div class="flex flex-wrap items-center gap-3 border-b border-slate-100 p-4">
                <div class="relative min-w-64 flex-1">
                    <Search class="absolute left-3 top-2.5 text-slate-400" :size="18" />
                    <input
                        v-model="search"
                        type="search"
                        placeholder="Cari nama pekerja"
                        class="w-full rounded-xl border border-slate-200 py-2.5 pl-10 pr-3 text-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100"
                        @input="filter"
                    >
                </div>
                <SlidersHorizontal :size="18" class="text-slate-400" />
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50/80 text-slate-500">
                        <tr>
                            <th class="px-5 py-3 text-left font-semibold">Nama Pekerja</th>
                            <th class="px-3 py-3 text-left font-semibold">Jenis Kelamin</th>
                            <th class="px-3 py-3 text-left font-semibold">Tarif Harian</th>
                            <th class="px-3 py-3 text-left font-semibold">Status Tarif</th>
                            <th class="px-5 py-3 text-right font-semibold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="worker in pekerja.data"
                            :key="worker.id"
                            class="border-t border-slate-100 transition hover:bg-emerald-50/30"
                        >
                            <td class="px-5 py-4">
                                <Link :href="`/pekerja/${worker.id}`" class="font-semibold text-slate-800 hover:text-emerald-800">
                                    {{ worker.nama }}
                                </Link>
                            </td>
                            <td class="px-3 py-4 text-slate-600">{{ worker.profil?.jenis_kelamin || '—' }}</td>
                            <td class="px-3 py-4 font-medium text-slate-700">
                                {{ worker.profil?.tarif_harian ? `Rp${Number(worker.profil.tarif_harian).toLocaleString('id-ID')}` : '—' }}
                            </td>
                            <td class="px-3 py-4">
                                <span
                                    :class="worker.profil?.tarif_harian ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700'"
                                    class="rounded-full px-2.5 py-1 text-xs font-semibold"
                                >
                                    {{ worker.profil?.tarif_harian ? 'Terdaftar' : 'Tarif belum diatur' }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-right">
                                <button
                                    type="button"
                                    class="mr-3 rounded-lg px-2 py-1.5 font-semibold text-emerald-700 transition hover:bg-emerald-50"
                                    @click="openEdit(worker)"
                                >
                                    Edit
                                </button>
                                <Link :href="`/pekerja/${worker.id}`" class="inline-flex items-center gap-1 rounded-lg px-2 py-1.5 font-medium text-slate-600 transition hover:bg-slate-100">
                                    <Eye :size="16" />Detail
                                </Link>
                            </td>
                        </tr>
                    </tbody>
                </table>
                <p v-if="!pekerja.data.length" class="px-5 py-10 text-center text-sm text-slate-500">
                    Tidak ada pekerja yang cocok dengan pencarian.
                </p>
            </div>
        </section>

        <div
            v-if="modalOpen && selectedWorker"
            class="fixed inset-0 z-[60] grid place-items-center overflow-y-auto bg-[#052e25]/45 p-4 backdrop-blur-[2px]"
            @click.self="closeEdit"
        >
            <form
                role="dialog"
                aria-modal="true"
                aria-labelledby="edit-worker-title"
                class="my-auto w-full max-w-lg rounded-2xl bg-white p-6 shadow-2xl"
                @submit.prevent="submit"
            >
                <div class="mb-5">
                    <p class="text-xs font-bold uppercase tracking-[0.14em] text-emerald-700">Perbarui master data</p>
                    <h2 id="edit-worker-title" class="mt-1 text-xl font-bold text-slate-900">Edit data pekerja</h2>
                    <p class="mt-1 text-sm text-slate-500">Perubahan tarif akan tercatat di riwayat tarif pekerja.</p>
                </div>

                <div class="space-y-4">
                    <label class="block">
                        <span class="mb-1.5 block text-sm font-semibold text-slate-700">Nama pekerja</span>
                        <input
                            v-model="form.nama"
                            type="text"
                            maxlength="255"
                            required
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none transition focus:border-emerald-500 focus:ring-4 focus:ring-emerald-100"
                        >
                        <span v-if="form.errors.nama" class="mt-1 block text-sm text-red-600">{{ form.errors.nama }}</span>
                    </label>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="block">
                            <span class="mb-1.5 block text-sm font-semibold text-slate-700">Jenis kelamin</span>
                            <select
                                v-model="form.jenis_kelamin"
                                class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm outline-none transition focus:border-emerald-500 focus:ring-4 focus:ring-emerald-100"
                            >
                                <option value="">Tidak dicatat</option>
                                <option value="Laki-laki">Laki-laki</option>
                                <option value="Perempuan">Perempuan</option>
                            </select>
                        </label>
                        <label class="block">
                            <span class="mb-1.5 block text-sm font-semibold text-slate-700">Tarif harian</span>
                            <input
                                v-model.number="form.tarif_harian"
                                type="number"
                                min="0"
                                step="0.01"
                                required
                                class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none transition focus:border-emerald-500 focus:ring-4 focus:ring-emerald-100"
                            >
                            <span v-if="form.errors.tarif_harian" class="mt-1 block text-sm text-red-600">{{ form.errors.tarif_harian }}</span>
                        </label>
                    </div>

                    <label class="block">
                        <span class="mb-1.5 block text-sm font-semibold text-slate-700">Alasan perubahan tarif <span class="font-normal text-slate-400">(opsional)</span></span>
                        <textarea
                            v-model="form.alasan"
                            rows="2"
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none transition focus:border-emerald-500 focus:ring-4 focus:ring-emerald-100"
                        />
                        <span v-if="form.errors.alasan" class="mt-1 block text-sm text-red-600">{{ form.errors.alasan }}</span>
                    </label>

                    <label class="block">
                        <span class="mb-1.5 block text-sm font-semibold text-slate-700">Catatan <span class="font-normal text-slate-400">(opsional)</span></span>
                        <textarea
                            v-model="form.catatan"
                            rows="2"
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none transition focus:border-emerald-500 focus:ring-4 focus:ring-emerald-100"
                        />
                        <span v-if="form.errors.catatan" class="mt-1 block text-sm text-red-600">{{ form.errors.catatan }}</span>
                    </label>
                </div>

                <div class="mt-6 flex justify-end gap-2">
                    <button
                        type="button"
                        class="rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-100"
                        @click="closeEdit"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="rounded-xl bg-emerald-800 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-900 disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        {{ form.processing ? 'Menyimpan...' : 'Simpan perubahan' }}
                    </button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
