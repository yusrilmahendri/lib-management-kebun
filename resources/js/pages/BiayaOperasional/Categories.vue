<script setup lang="ts">
import AppLayout from '../../components/AppLayout.vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Check, Pencil, Plus, Tags, X } from '@lucide/vue';
import { ref } from 'vue';

type Category = {
    id: number;
    nama: string;
    deskripsi: string | null;
    status: string;
    biaya_operasional_count: number;
};
const props = defineProps<{
    categories: { data: Category[]; links: { url: string | null; label: string; active: boolean }[] };
}>();
const editing = ref<number | null>(null);
const form = useForm({ nama: '', deskripsi: '' });
const reset = () => {
    editing.value = null;
    form.reset();
    form.clearErrors();
};
const edit = (category: Category) => {
    editing.value = category.id;
    form.nama = category.nama;
    form.deskripsi = category.deskripsi ?? '';
};
const submit = () => {
    if (editing.value) {
        form.put(`/biaya-operasional/kategori/${editing.value}`, { onSuccess: reset });
        return;
    }
    form.post('/biaya-operasional/kategori', { onSuccess: reset });
};
const deactivate = (category: Category) => {
    if (window.confirm(`Nonaktifkan kategori "${category.nama}"? Riwayat transaksi tetap tersimpan.`)) {
        router.delete(`/biaya-operasional/kategori/${category.id}`);
    }
};
</script>

<template>
    <AppLayout>
        <header class="mb-6 flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-emerald-600">Pengaturan biaya</p>
                <h1 class="mt-1 text-2xl font-bold text-slate-900">Kategori Biaya</h1>
                <p class="mt-1 text-sm text-slate-500">Kategori nonaktif tetap tersedia pada transaksi lama.</p>
            </div>
            <Link href="/biaya-operasional" class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600">
                <ArrowLeft :size="16" />Kembali ke biaya
            </Link>
        </header>

        <div class="grid gap-5 xl:grid-cols-[360px_minmax(0,1fr)]">
            <form class="h-fit rounded-2xl border border-slate-200/70 bg-white p-5 shadow-[0_6px_22px_rgba(15,61,46,.035)]" @submit.prevent="submit">
                <div class="mb-4 flex items-center gap-3">
                    <span class="grid h-9 w-9 place-items-center rounded-xl bg-emerald-50 text-emerald-700"><Tags :size="18" /></span>
                    <div>
                        <h2 class="font-bold text-slate-900">{{ editing ? 'Edit kategori' : 'Tambah kategori' }}</h2>
                        <p class="text-xs text-slate-500">Nama kategori harus unik.</p>
                    </div>
                </div>
                <label class="mb-3 block space-y-1.5">
                    <span class="text-xs font-bold text-slate-600">Nama kategori</span>
                    <input v-model="form.nama" required maxlength="255" placeholder="Contoh: Perawatan mesin" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-emerald-500">
                    <span v-if="form.errors.nama" class="text-xs text-red-600">{{ form.errors.nama }}</span>
                </label>
                <label class="block space-y-1.5">
                    <span class="text-xs font-bold text-slate-600">Deskripsi (opsional)</span>
                    <textarea v-model="form.deskripsi" rows="3" maxlength="2000" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-emerald-500"></textarea>
                </label>
                <div class="mt-4 flex gap-2">
                    <button :disabled="form.processing" class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-[#064e3b] px-4 py-2.5 text-sm font-bold text-white disabled:opacity-60">
                        <Check :size="16" />{{ form.processing ? 'Menyimpan...' : 'Simpan kategori' }}
                    </button>
                    <button v-if="editing" type="button" class="rounded-xl border border-slate-200 px-3 text-slate-600" aria-label="Batal edit" @click="reset"><X :size="17" /></button>
                </div>
            </form>

            <section class="overflow-hidden rounded-2xl border border-slate-200/70 bg-white shadow-[0_6px_22px_rgba(15,61,46,.035)]">
                <div class="border-b border-slate-100 px-5 py-4">
                    <h2 class="font-bold text-slate-900">Kategori tersedia</h2>
                    <p class="text-xs text-slate-500">{{ categories.data.length }} kategori pada halaman ini</p>
                </div>
                <div v-if="categories.data.length" class="divide-y divide-slate-100">
                    <article v-for="category in categories.data" :key="category.id" class="flex flex-wrap items-center justify-between gap-3 px-5 py-4">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="font-bold text-slate-800">{{ category.nama }}</p>
                                <span :class="category.status === 'aktif' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500'" class="rounded-full px-2 py-0.5 text-[11px] font-bold">{{ category.status }}</span>
                            </div>
                            <p class="mt-1 text-xs text-slate-500">{{ category.deskripsi || 'Tanpa deskripsi' }} · {{ category.biaya_operasional_count }} transaksi</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="button" class="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-3 py-2 text-xs font-bold text-slate-600" @click="edit(category)">
                                <Pencil :size="14" />Edit
                            </button>
                            <button v-if="category.status === 'aktif'" type="button" class="rounded-lg border border-red-100 px-3 py-2 text-xs font-bold text-red-700" @click="deactivate(category)">Nonaktifkan</button>
                            <button v-else type="button" class="rounded-lg border border-emerald-100 px-3 py-2 text-xs font-bold text-emerald-700" @click="router.patch(`/biaya-operasional/kategori/${category.id}/aktifkan`)">Aktifkan</button>
                        </div>
                    </article>
                </div>
                <div v-else class="px-5 py-14 text-center">
                    <Plus class="mx-auto text-emerald-700" :size="26" />
                    <p class="mt-3 font-bold text-slate-800">Belum ada kategori</p>
                    <p class="mt-1 text-sm text-slate-500">Buat kategori pertama menggunakan formulir ini.</p>
                </div>
                <nav v-if="categories.links.length > 3" class="flex flex-wrap justify-end gap-1 border-t border-slate-100 p-4">
                    <Link v-for="link in categories.links" :key="link.label" :href="link.url || '#'" :class="link.active ? 'bg-emerald-700 text-white' : 'bg-white text-slate-600'" class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-bold">
                        {{ link.label.replace('&laquo; Previous', '‹').replace('Next &raquo;', '›') }}
                    </Link>
                </nav>
            </section>
        </div>
    </AppLayout>
</template>
