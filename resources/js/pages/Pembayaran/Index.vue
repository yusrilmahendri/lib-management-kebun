<script setup lang="ts">
import AppLayout from '../../components/AppLayout.vue';
import { router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import { CalendarDays, Users, Check, Printer, ReceiptText, WalletCards } from '@lucide/vue';
import { formatIndonesianDate, getTodayInJakarta } from '../../dates';
const props=defineProps<{tanggal:string;upah:any[];riwayat:any[]}>();
const tanggalUpah=ref(props.tanggal);
const form=useForm({tanggal_pembayaran:getTodayInJakarta(),upah_ids:[] as number[],catatan:''});
const konfirmasi=ref(false);
const tampilkanUpah=()=>router.get('/pembayaran',{tanggal:tanggalUpah.value},{preserveState:false});
const submit=()=>{konfirmasi.value=false;form.post('/pembayaran')};
const pilihSemua=()=>form.upah_ids=props.upah.filter(u=>u.status_pembayaran!=='sudah_dibayar').map(u=>u.id);
const payAll=()=>useForm({tanggal:props.tanggal}).post('/pembayaran/pay-all');
const statusUpahLabel=(status:string)=>status==='sudah_dibayar'?'Sudah dibayar':'Belum dibayar';
</script>
<template><AppLayout>
<header class="mb-6"><p class="text-xs font-bold uppercase tracking-[0.16em] text-emerald-600">Keuangan</p><h1 class="mt-1 text-2xl font-bold text-slate-900">Pembayaran Tunai</h1></header>
<form @submit.prevent="tampilkanUpah" class="mb-5 flex flex-wrap items-end justify-between gap-4 rounded-2xl border border-slate-200/70 bg-white p-4 shadow-[0_6px_22px_rgba(15,61,46,.035)] sm:p-5">
  <div>
    <label for="tanggal-upah" class="block text-sm font-bold text-slate-700">Pilih tanggal upah</label>
    <p class="mt-1 text-xs text-slate-500">Pilih tanggal pekerjaan untuk melihat upah yang bisa dibayar.</p>
  </div>
  <div class="flex w-full flex-wrap items-end gap-2 sm:w-auto">
    <input id="tanggal-upah" v-model="tanggalUpah" type="date" required class="rounded-xl border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100">
    <button type="submit" class="rounded-xl bg-[#064e3b] px-4 py-2.5 text-sm font-bold text-white transition hover:bg-emerald-800">Tampilkan upah</button>
  </div>
</form>
<section class="grid gap-4 md:grid-cols-3"><article class="rounded-2xl border border-slate-200/70 bg-white p-5"><p class="text-xs font-medium text-slate-500">Total kewajiban</p><p class="mt-2 text-2xl font-bold">Rp{{Number(upah.reduce((n,u)=>n+Number(u.total_upah),0)).toLocaleString('id-ID')}}</p></article><article class="rounded-2xl border border-slate-200/70 bg-white p-5"><p class="text-xs font-medium text-slate-500">Sudah dibayar</p><p class="mt-2 text-2xl font-bold text-emerald-700">Rp{{Number(upah.reduce((n,u)=>n+Number(u.jumlah_dibayar||0),0)).toLocaleString('id-ID')}}</p></article><article class="rounded-2xl border border-slate-200/70 bg-white p-5"><p class="text-xs font-medium text-slate-500">Belum dibayar</p><p class="mt-2 text-2xl font-bold text-amber-700">Rp{{Number(upah.reduce((n,u)=>n+(u.status_pembayaran==='sudah_dibayar'?0:Number(u.total_upah)-Number(u.jumlah_dibayar||0)),0)).toLocaleString('id-ID')}}</p></article></section>
<form @submit.prevent="submit" class="mt-5 overflow-hidden rounded-2xl border border-slate-200/70 bg-white shadow-[0_6px_22px_rgba(15,61,46,.035)]">
<div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4"><div class="flex items-center gap-2"><CalendarDays :size="18" class="text-emerald-700"/><time class="font-bold">{{formatIndonesianDate(tanggal)}}</time></div><div class="flex gap-2"><button type="button" @click="pilihSemua" class="rounded-xl border border-slate-200 px-3 py-2 text-xs font-bold text-slate-600">Pilih semua</button><button type="button" @click="payAll" class="rounded-xl border border-emerald-200 px-3 py-2 text-xs font-bold text-emerald-700">Bayar semua</button></div></div>
<div v-if="upah.length" class="grid max-h-96 gap-2 overflow-y-auto p-5 md:grid-cols-2"><label v-for="u in upah" :key="u.id" :class="u.status_pembayaran==='sudah_dibayar'?'bg-slate-50 opacity-70':'hover:border-emerald-300'" class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 p-4"><input type="checkbox" v-model="form.upah_ids" :value="u.id" :disabled="u.status_pembayaran==='sudah_dibayar'" class="h-4 w-4 accent-emerald-700"><div class="min-w-0 flex-1"><p class="font-bold text-slate-800">{{u.pekerja?.nama}}</p><p class="text-xs text-slate-500">{{u.kehadiran}} · {{statusUpahLabel(u.status_pembayaran)}}</p></div><b class="text-sm text-slate-900">Rp{{Number(u.total_upah).toLocaleString('id-ID')}}</b></label></div><div v-else class="px-5 py-14 text-center"><WalletCards :size="30" class="mx-auto text-slate-300"/><p class="mt-3 font-bold text-slate-700">Tidak ada kewajiban upah</p><p class="mt-1 text-sm text-slate-500">Pilih tanggal lain atau catat pekerjaan terlebih dahulu.</p></div>
<div class="flex flex-wrap items-end gap-3 border-t border-slate-100 p-5">
  <label class="space-y-1.5"><span class="block text-xs font-bold text-slate-600">Tanggal pembayaran</span><input v-model="form.tanggal_pembayaran" type="date" required class="rounded-xl border border-slate-200 px-3 py-2.5 text-sm"></label>
  <label class="min-w-48 flex-1 space-y-1.5"><span class="block text-xs font-bold text-slate-600">Catatan (opsional)</span><input v-model="form.catatan" placeholder="Catatan pembayaran" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm"></label>
  <button type="button" @click="konfirmasi=true" :disabled="!form.upah_ids.length" class="inline-flex items-center gap-2 rounded-xl bg-[#064e3b] px-4 py-2.5 text-sm font-bold text-white disabled:cursor-not-allowed disabled:opacity-50"><Check :size="17"/>Konfirmasi Cash</button>
</div>
</form>
<div v-if="konfirmasi" class="fixed inset-0 z-[60] grid place-items-center bg-[#052e25]/40 p-4" @click.self="konfirmasi=false"><div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl"><h2 class="text-lg font-bold">Konfirmasi pembayaran tunai</h2><p class="mt-2 text-sm text-slate-500">Pastikan data pembayaran dan jumlah pekerja terpilih sudah benar. Pembayaran ganda tidak akan diproses.</p><div class="mt-5 flex justify-end gap-2"><button @click="konfirmasi=false" class="px-4 py-2 text-slate-600">Batal</button><button @click="submit" class="rounded-xl bg-emerald-700 px-4 py-2 font-semibold text-white">Bayar Sekarang</button></div></div></div>
<section class="mt-5 overflow-hidden rounded-2xl border border-slate-200/70 bg-white shadow-[0_6px_22px_rgba(15,61,46,.035)]"><div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4"><div><h2 class="font-bold">Riwayat Pembayaran</h2><p class="mt-1 text-xs text-slate-500">Bukti cetak hanya tersedia untuk transaksi yang tercatat.</p></div><a :href="`/laporan/harian/cetak?tanggal=${encodeURIComponent(tanggal)}`" target="_blank" rel="noopener" class="inline-flex items-center gap-2 rounded-xl bg-emerald-800 px-3 py-2 text-xs font-bold text-white transition hover:bg-emerald-900"><Printer :size="15"/>Cetak Rekap Harian</a></div><div v-if="riwayat.length"><div v-for="p in riwayat" :key="p.id" class="flex items-center gap-3 border-b border-slate-100 px-5 py-4 last:border-0"><div class="grid h-10 w-10 place-items-center rounded-xl bg-emerald-50 text-emerald-700"><ReceiptText :size="18"/></div><div class="min-w-0 flex-1"><p class="font-bold text-slate-800">{{p.nomor_rekap}}</p><p class="text-xs text-slate-500">{{formatIndonesianDate(p.tanggal_pembayaran)}}</p></div><div class="flex shrink-0 flex-col items-end gap-1"><b class="text-sm">Rp{{Number(p.total_nominal).toLocaleString('id-ID')}}</b><a :href="`/pembayaran/${p.id}/cetak`" target="_blank" rel="noopener" class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-700 hover:text-emerald-900"><Printer :size="13"/>Cetak bukti</a></div></div></div><div v-else class="px-5 py-12 text-center text-sm text-slate-400">Belum ada riwayat pembayaran.</div></section>
</AppLayout></template>
