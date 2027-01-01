<script setup lang="ts">
import AppLayout from '../../components/AppLayout.vue';
import { Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

type Block = {
    id: number;
    nama: string;
    lokasi: string | null;
};

const { blok } = defineProps<{ blok: { data: Block[] } }>();
const modalOpen = ref(false);
const selectedBlock = ref<Block | null>(null);
const form = useForm({ nama: '', lokasi: '' });

const openEdit = (block: Block) => {
    selectedBlock.value = block;
    form.nama = block.nama;
    form.lokasi = block.lokasi ?? '';
    modalOpen.value = true;
};

const closeEdit = () => {
    modalOpen.value = false;
    selectedBlock.value = null;
    form.clearErrors();
};

const submit = () => {
    const block = selectedBlock.value;

    if (!block) {
        return;
    }

    form.put(`/blok-kebun/${block.id}`, {
        preserveScroll: true,
        onSuccess: closeEdit,
    });
};
</script>

<template>
    <AppLayout>
        <header class="mb-6">
            <p class="text-sm font-semibold text-emerald-700">Master Data</p>
            <h1 class="mt-1 text-2xl font-bold text-slate-900">Blok Kebun</h1>
            <p class="mt-1 text-sm text-slate-500">Kelola nama dan lokasi blok perkebunan.</p>
        </header>

        <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-[0_8px_24px_rgba(15,61,46,.04)]">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <div>
                    <h2 class="font-bold text-slate-900">Daftar blok</h2>
                    <p class="mt-1 text-sm text-slate-500">{{ blok.data.length }} blok pada halaman ini</p>
                </div>
            </div>

            <div v-if="blok.data.length" class="divide-y divide-slate-100">
                <article
                    v-for="block in blok.data"
                    :key="block.id"
                    class="flex flex-wrap items-center justify-between gap-4 px-5 py-4 transition hover:bg-emerald-50/30"
                >
                    <div class="min-w-0">
                        <h3 class="truncate font-semibold text-slate-900">{{ block.nama }}</h3>
                        <p class="mt-1 text-sm text-slate-500">{{ block.lokasi || 'Lokasi belum dicatat' }}</p>
                    </div>
                    <div class="flex shrink-0 items-center gap-2">
                        <button
                            type="button"
                            class="rounded-lg border border-slate-200 px-3 py-2 text-sm font-semibold text-slate-700 transition hover:border-emerald-200 hover:bg-emerald-50 hover:text-emerald-800"
                            @click="openEdit(block)"
                        >
                            Edit
                        </button>
                        <Link
                            :href="`/blok-kebun/${block.id}`"
                            class="rounded-lg bg-emerald-700 px-3 py-2 text-sm font-semibold text-white transition hover:bg-emerald-800"
                        >
                            Riwayat
                        </Link>
                    </div>
                </article>
            </div>
            <p v-else class="px-5 py-12 text-center text-sm text-slate-500">Belum ada data blok kebun.</p>
        </section>

        <div
            v-if="modalOpen && selectedBlock"
            class="fixed inset-0 z-[60] grid place-items-center bg-[#052e25]/45 p-4 backdrop-blur-[2px]"
            @click.self="closeEdit"
        >
            <form
                role="dialog"
                aria-modal="true"
                aria-labelledby="edit-block-title"
                class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-2xl"
                @submit.prevent="submit"
            >
                <div class="mb-5">
                    <p class="text-xs font-bold uppercase tracking-[0.14em] text-emerald-700">Perbarui master data</p>
                    <h2 id="edit-block-title" class="mt-1 text-xl font-bold text-slate-900">Edit blok kebun</h2>
                    <p class="mt-1 text-sm text-slate-500">Perubahan nama dan lokasi berlaku pada data blok ini.</p>
                </div>

                <div class="space-y-4">
                    <label class="block">
                        <span class="mb-1.5 block text-sm font-semibold text-slate-700">Nama blok</span>
                        <input
                            v-model="form.nama"
                            type="text"
                            maxlength="255"
                            required
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none transition focus:border-emerald-500 focus:ring-4 focus:ring-emerald-100"
                        >
                        <span v-if="form.errors.nama" class="mt-1 block text-sm text-red-600">{{ form.errors.nama }}</span>
                    </label>
                    <label class="block">
                        <span class="mb-1.5 block text-sm font-semibold text-slate-700">Lokasi <span class="font-normal text-slate-400">(opsional)</span></span>
                        <input
                            v-model="form.lokasi"
                            type="text"
                            maxlength="255"
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none transition focus:border-emerald-500 focus:ring-4 focus:ring-emerald-100"
                        >
                        <span v-if="form.errors.lokasi" class="mt-1 block text-sm text-red-600">{{ form.errors.lokasi }}</span>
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
