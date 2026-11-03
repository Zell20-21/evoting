@extends('layouts.admin')

@section('breadcrumb', 'Fase Pemilihan')

@php
    $phaseIcons = [
        'app_registration' => 'document-text',
        'how_to_vote' => 'check-circle',
        'fact_check' => 'chart-bar',
        'military_tech' => 'shield-check',
    ];
@endphp

@section('content')
<div class="space-y-6">

    <!-- Executive Header Banner -->
    <div class="admin-command-banner relative overflow-hidden rounded-2xl p-6 text-white sm:p-7">
        <div class="pointer-events-none absolute -top-24 -right-24 size-72 rounded-full bg-brand-500/20 blur-3xl" aria-hidden="true"></div>
        <div class="relative flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
            <div class="max-w-2xl">
                <div class="inline-flex items-center gap-2 rounded-lg border border-amber-400/30 bg-amber-400/10 px-3 py-1">
                    <span class="size-1.5 rounded-full bg-amber-400"></span>
                    <span class="text-[11px] font-bold tracking-[0.14em] text-amber-300 uppercase">Siklus Hidup Pemilihan</span>
                </div>
                <h1 class="mt-3 text-[23px] font-extrabold tracking-tight text-white sm:text-[26px]">
                    Kontrol &amp; Transisi Fase Pemilihan
                </h1>
                <p class="mt-1.5 text-[13px] leading-relaxed text-slate-300">
                    Kelola transisi tahapan pemilu secara terstruktur. Setiap perubahan fase diverifikasi berdasarkan integritas data dan langsung diperbarui ke halaman publik serta audit trail permanen.
                </p>
            </div>

            <div class="rounded-xl border border-white/15 bg-white/10 px-4 py-3 backdrop-blur-xs">
                <p class="text-[10.5px] font-bold tracking-[0.12em] text-amber-300 uppercase">Fase Aktif Saat Ini</p>
                <div class="mt-1 flex items-center gap-2">
                    <span class="relative flex size-2.5">
                        <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-75"></span>
                        <span class="relative inline-flex size-2.5 rounded-full bg-emerald-400"></span>
                    </span>
                    <span class="text-[16px] font-extrabold text-white">{{ $setting->current_phase }}</span>
                </div>
                <p class="mt-1 text-[11px] text-slate-300">
                    Diperbarui: {{ $setting->phase_updated_at ? $setting->phase_updated_at->format('d M Y, H:i') : '-' }} WIB
                </p>
            </div>
        </div>
    </div>

    @if(session('status'))
        <div class="flex items-start gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3.5 text-[13px] font-semibold text-emerald-800 shadow-admin-xs" role="status">
            <x-admin.icon name="check-circle" class="mt-px size-[18px] text-emerald-600" />
            <span>{{ session('status') }}</span>
        </div>
    @endif

    @if($errors->any())
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-rose-800 shadow-admin-xs" role="alert">
            <p class="flex items-center gap-2 text-[13px] font-bold">
                <x-admin.icon name="alert" class="size-[18px] text-rose-600" />
                Peringatan Validasi Transisi:
            </p>
            <ul class="mt-1.5 list-inside list-disc space-y-0.5 text-[12.5px] text-rose-700">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- 4 Phase Cards Grid -->
    <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
        @foreach($phases as $index => $phase)
            @php
                $isActive = $phase['is_active'];
            @endphp
            <div @class([
                'relative flex h-full flex-col justify-between overflow-hidden rounded-xl border p-5 transition-all',
                'border-brand-300 bg-gradient-to-br from-brand-50/90 via-white to-amber-50/40 shadow-admin-md ring-2 ring-brand-600/20' => $isActive,
                'border-slate-200/90 bg-white shadow-admin-sm hover:border-slate-300' => ! $isActive,
            ])>
                <span @class([
                    'absolute inset-x-0 top-0 h-1.5',
                    'bg-gradient-to-r from-brand-700 via-brand-600 to-amber-500' => $isActive,
                    'bg-slate-200' => ! $isActive,
                ]) aria-hidden="true"></span>

                <div>
                    <div class="flex items-center justify-between gap-3 pt-1">
                        <span @class([
                            'inline-flex items-center gap-1.5 rounded-lg border px-2.5 py-1 text-[11.5px] font-bold',
                            'border-brand-800 bg-brand-800 text-amber-300 shadow-2xs' => $isActive,
                            'border-slate-200 bg-slate-100 text-slate-700' => ! $isActive,
                        ])>
                            TAHAP 0{{ $index + 1 }}
                        </span>

                        @if($isActive)
                            <x-admin.badge tone="brand" dot>Aktif Sekarang</x-admin.badge>
                        @else
                            <x-admin.badge tone="neutral">{{ $phase['badge'] }}</x-admin.badge>
                        @endif
                    </div>

                    <div class="mt-4 flex items-center gap-3">
                        <span @class([
                            'inline-flex size-11 shrink-0 items-center justify-center rounded-xl border',
                            'border-brand-200 bg-brand-100/80 text-brand-800' => $isActive,
                            'border-slate-200 bg-slate-50 text-slate-600' => ! $isActive,
                        ])>
                            <x-admin.icon :name="$phaseIcons[$phase['icon']] ?? 'calendar'" class="size-5" />
                        </span>
                        <h3 class="text-[14.5px] leading-snug font-bold text-slate-900">{{ $phase['name'] }}</h3>
                    </div>

                    <p class="mt-3 text-[12.5px] leading-relaxed text-slate-600">{{ $phase['description'] }}</p>
                </div>

                <div class="-mx-5 -mb-5 mt-5 flex items-center justify-between gap-3 border-t border-slate-200/70 bg-slate-50/80 px-5 py-3 text-[12px]">
                    <span class="font-medium text-slate-500">Status Tahapan</span>
                    @if($isActive)
                        <span class="inline-flex items-center gap-1.5 font-bold text-brand-800">
                            <span class="size-1.5 rounded-full bg-brand-600"></span>
                            Sedang Berjalan
                        </span>
                    @else
                        <button type="button"
                                onclick="const sel = document.getElementById('current_phase'); if(sel){ sel.value = '{{ $phase['key'] }}'; sel.focus(); sel.scrollIntoView({behavior: 'smooth', block: 'center'}); }"
                                class="inline-flex items-center gap-1 font-semibold text-brand-700 hover:text-brand-900 hover:underline">
                            Pilih Fase Ini &rarr;
                        </button>
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    <!-- Phase Transition Execution Form & Governance Guide -->
    <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">
        <x-admin.card
            class="lg:col-span-2"
            title="Eksekusi Perubahan Fase Pemilihan"
            subtitle="Pilih fase target baru untuk mengubah status siklus pemilu. Perubahan ini langsung memperbarui status di halaman publik.">

            <form action="{{ route('admin.phases.update') }}" method="POST" class="space-y-5">
                @csrf
                @method('PUT')

                <x-admin.field name="current_phase" label="Pilih Fase Target Baru" required>
                    <x-admin.select id="current_phase" name="current_phase" required>
                        <option value="Draft" {{ $setting->current_phase === 'Draft' ? 'selected' : '' }}>
                            Fase 1: Draft (Persiapan &amp; Pendaftaran Paslon)
                        </option>
                        <option value="Berlangsung" {{ $setting->current_phase === 'Berlangsung' ? 'selected' : '' }}>
                            Fase 2: Berlangsung (Pemungutan Suara Aktif)
                        </option>
                        <option value="Selesai" {{ $setting->current_phase === 'Selesai' ? 'selected' : '' }}>
                            Fase 3: Selesai (Pemungutan Suara Ditutup &amp; Rekapitulasi)
                        </option>
                        <option value="Hasil Diumumkan" {{ $setting->current_phase === 'Hasil Diumumkan' ? 'selected' : '' }}>
                            Fase 4: Hasil Diumumkan (Publikasi Pemenang Resmi)
                        </option>
                    </x-admin.select>
                </x-admin.field>

                <x-admin.field
                    name="transition_reason"
                    label="Catatan Berita Acara / Alasan Transisi (Opsional)"
                    hint="Catatan ini disimpan secara permanen ke dalam tabel jejak audit (Audit Log).">
                    <x-admin.textarea id="transition_reason" name="transition_reason" rows="3" placeholder="Contoh: Rapat pleno pembukaan bilik suara 15.288 TPS Kabupaten Bogor..." />
                </x-admin.field>

                <div class="flex items-center justify-between gap-3 border-t border-slate-100 pt-4">
                    <span class="text-[12px] text-slate-500">Otoritas: Super Admin KPUD</span>
                    <x-admin.button
                        type="submit"
                        onclick="return confirm('Apakah Anda yakin ingin memperbarui fase pemilihan? Aksi ini akan dicatat dalam audit log permanen.');">
                        <x-admin.icon name="check" class="size-4" />
                        Simpan Perubahan Fase
                    </x-admin.button>
                </div>
            </form>
        </x-admin.card>

        <x-admin.card
            title="Aturan Integritas Transisi"
            subtitle="Prasyarat wajib state-machine pemilu.">
            <div class="space-y-3.5 text-[12.5px] leading-relaxed text-slate-600">
                <div class="rounded-xl border border-slate-200/80 bg-slate-50 p-3.5">
                    <p class="font-bold text-slate-900">1. Transisi Sekuensial Berjenjang</p>
                    <p class="mt-1">Sistem menolak lompatan fase secara langsung (misalnya dari <em>Draft</em> langsung ke <em>Selesai</em>) demi menjaga keabsahan prosedur KPUD.</p>
                </div>

                <div class="rounded-xl border border-slate-200/80 bg-slate-50 p-3.5">
                    <p class="font-bold text-slate-900">2. Kuorum Pasangan Calon</p>
                    <p class="mt-1">Transisi menuju <em>Berlangsung</em> mewajibkan minimal 2 Pasangan Calon berstatus aktif terdaftar di sistem.</p>
                </div>

                <div class="rounded-xl border border-brand-200/80 bg-brand-50/60 p-3.5 text-brand-950">
                    <p class="font-bold text-brand-900">3. Sinkronisasi Publik Otomatis</p>
                    <p class="mt-1 text-slate-700">Saat fase diatur ke <em>Hasil Diumumkan</em>, saklar publikasi tabulasi suara akan dibuka secara otomatis ke halaman publik.</p>
                </div>
            </div>
        </x-admin.card>
    </div>

</div>
@endsection
