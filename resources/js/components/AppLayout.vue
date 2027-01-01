<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { LayoutDashboard, Users, Map, Sprout, ClipboardCheck, WalletCards, Banknote, ChartNoAxesCombined, Menu, X, CalendarDays, ChevronLeft, Receipt } from '@lucide/vue';
import { ref } from 'vue';
const page = usePage<{ flash?: { success?: string } }>();
const open=ref(false);
const collapsed=ref(false);
const nav=[{label:'Dashboard',href:'/dashboard',icon:LayoutDashboard},{label:'Data Pekerja',href:'/pekerja',icon:Users},{label:'Blok Kebun',href:'/blok-kebun',icon:Map},{label:'Jenis Pekerjaan',href:'/jenis-pekerjaan',icon:Sprout},{label:'Pekerjaan Harian',href:'/pekerjaan',icon:ClipboardCheck},{label:'Upah Harian',href:'/upah-harian',icon:WalletCards},{label:'Pembayaran Tunai',href:'/pembayaran',icon:Banknote},{label:'Biaya Operasional',href:'/biaya-operasional',icon:Receipt},{label:'Laporan',href:'/laporan',icon:ChartNoAxesCombined}];
</script>
<template>
  <div class="min-h-screen bg-[#f4f7f5] text-[#172923] lg:flex">
    <div v-if="open" class="fixed inset-0 z-40 bg-[#052e25]/40 lg:hidden" @click="open=false"></div>
    <aside :class="[collapsed?'lg:w-20':'lg:w-64', open?'translate-x-0':'-translate-x-full']" class="fixed z-50 h-screen w-64 bg-[#052e25] text-white transition-all duration-200 lg:sticky lg:top-0 lg:translate-x-0">
      <div class="flex h-20 items-center justify-between px-5">
        <div class="flex items-center gap-3 overflow-hidden"><div class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-[#059669]"><Sprout :size="22"/></div><div v-if="!collapsed" class="leading-tight"><p class="font-bold">Manajemen</p><p class="text-xs text-emerald-100">Pekerja Kebun</p></div></div>
        <button class="lg:hidden" @click="open=false"><X :size="20"/></button>
      </div>
      <nav class="space-y-1 px-3 py-4">
        <Link v-for="item in nav" :key="item.href" :href="item.href" :class="[page.url.startsWith(item.href)?'bg-[#059669] text-white shadow-sm':'text-emerald-50/80 hover:bg-white/10']" class="flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-medium transition" @click="open=false"><component :is="item.icon" :size="19"/><span v-if="!collapsed">{{item.label}}</span></Link>
      </nav>
      <button class="absolute bottom-5 right-4 hidden h-9 w-9 place-items-center rounded-lg border border-white/10 text-emerald-100 lg:grid" @click="collapsed=!collapsed"><ChevronLeft :size="18" :class="collapsed?'rotate-180':''"/></button>
    </aside>
    <main class="min-w-0 flex-1">
      <header class="sticky top-0 z-30 flex h-16 items-center justify-between border-b border-slate-200/80 bg-white/95 px-4 backdrop-blur md:px-8">
        <div class="flex items-center gap-3"><button class="grid h-10 w-10 place-items-center rounded-xl border border-slate-200 lg:hidden" @click="open=true"><Menu :size="20"/></button><div><p class="text-xs font-medium text-slate-400">Operasional perkebunan</p><p class="text-sm font-bold text-slate-800">{{new Intl.DateTimeFormat('id-ID',{weekday:'long',day:'numeric',month:'long',year:'numeric',timeZone:'Asia/Jakarta'}).format(new Date())}}</p></div></div>
        <div class="flex items-center gap-2 rounded-xl border border-slate-200 px-3 py-2 text-sm text-slate-600"><CalendarDays :size="16"/><span class="hidden sm:inline">Zona Asia/Jakarta</span></div>
      </header>
      <div class="p-4 md:p-7 lg:p-8">
      <div v-if="page.props.flash?.success" class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
        {{ page.props.flash.success }}
      </div>
      <slot />
      </div>
    </main>
  </div>
</template>
