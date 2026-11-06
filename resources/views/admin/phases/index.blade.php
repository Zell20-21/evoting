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
        <div class="relative flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
            <div class="max-w-2xl">
                <div class="inline-flex items-center gap-2 rounded-lg border border-white/15 bg-white/5 px-3 py-1">
                    <span class="size-1.5 rounded-full bg-white/50"></span>
                    <span class="text-[11px] font-semibold tracking-[0.14em] text-white/70 uppercase">Siklus Hidup Pemilihan</span>
                </div>
                <h1 class="mt-3 text-[23px] font-extrabold tracking-tight text-white sm:text-[26px]">
                    Kontrol &amp; Transisi Fase Pemilihan
                </h1>
                <p class="mt-1.5 text-[13px] leading-relaxed text-slate-300">
                    Kelola transisi tahapan pemilu secara terstruktur. Setiap perubahan fase diverifikasi berdasarkan integritas data dan langsung diperbarui ke halaman publik serta audit trail permanen.
                </p>
            </div>

            <div class="rounded-xl border border-white/10 px-4 py-3">
                <p class="text-[10.5px] font-semibold tracking-[0.12em] text-white/50 uppercase">Fase Aktif Saat Ini</p>
                <div class="mt-1 flex items-center gap-2">
                    <span class="size-2 rounded-full bg-console-gold"></span>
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

    <!-- 4 Phase Cards Grid (Institutional Lifecycle Matrix) -->
    @php
        $currentIndex = array_search(
            \App\Models\ElectionSetting::normalizePhase($setting->current_phase),
            \App\Models\ElectionSetting::PHASES,
            true
        );
        $stageLabels = [
            0 => '01 Persiapan',
            1 => '02 Pemungutan',
            2 => '03 Rekapitulasi',
            3 => '04 Hasil Akhir',
        ];
    @endphp
    <div class="space-y-4">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between px-0.5">
            <div>
                <div class="flex items-center gap-2">
                    <span class="text-[10.5px] font-bold tracking-[0.14em] text-console-label uppercase">Siklus Tata Kelola</span>
                    <span class="text-slate-300">&bull;</span>
                    <span class="text-[12px] font-semibold text-slate-600">Tahap {{ $currentIndex + 1 }} dari 4</span>
                </div>
                <h2 class="mt-0.5 text-[16px] font-bold tracking-tight text-console-ink">Linimasa Siklus Pemilihan</h2>
            </div>

            <button type="button"
                    id="btnResetPhase"
                    onclick="openResetPhaseModal()"
                    class="inline-flex items-center gap-2 self-start rounded-lg border border-rose-300 bg-rose-50/90 px-3.5 py-1.5 text-[12px] font-bold text-console-maroon shadow-2xs cursor-pointer transition-all duration-150 ease-out hover:bg-rose-100 hover:border-rose-400 hover:shadow-xs active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-console-maroon focus-visible:ring-offset-2 motion-reduce:transition-none motion-reduce:transform-none"
                    title="Reset siklus pemilihan kembali ke Fase 1 (Persiapan &amp; Pendaftaran)">
                <svg class="size-3.5 text-console-maroon shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
                </svg>
                <span>Reset Fase Pemilihan</span>
            </button>
        </div>

        <!-- 4-Stage Segmented Progress Tracker -->
        <div class="hidden xl:grid grid-cols-4 gap-3 pt-1" aria-hidden="true">
            @foreach($stageLabels as $stepIdx => $stepLabel)
                <div class="flex flex-col gap-1.5">
                    <div @class([
                        'h-1.5 w-full rounded-full transition-colors',
                        'bg-emerald-600' => $stepIdx < $currentIndex,
                        'bg-console-maroon' => $stepIdx === $currentIndex,
                        'bg-slate-200' => $stepIdx > $currentIndex,
                    ])></div>
                    <span @class([
                        'text-[10.5px] font-bold tracking-wider uppercase',
                        'text-emerald-700' => $stepIdx < $currentIndex,
                        'text-console-maroon font-extrabold' => $stepIdx === $currentIndex,
                        'text-slate-400' => $stepIdx > $currentIndex,
                    ])>{{ $stepLabel }}</span>
                </div>
            @endforeach
        </div>

        <div class="grid grid-cols-1 gap-4.5 sm:grid-cols-2 xl:grid-cols-4">
            @foreach($phases as $index => $phase)
                @php
                    $isActive = $phase['is_active'];
                    $isCompleted = $index < $currentIndex;
                @endphp
                <article @class([
                    'group relative flex h-full flex-col overflow-hidden rounded-xl border bg-white transition-all duration-200',
                    'border-console-maroon shadow-console-card ring-1 ring-console-maroon/25' => $isActive,
                    'border-console-border shadow-2xs hover:border-slate-300 hover:shadow-xs cursor-pointer' => ! $isActive,
                ])
                @if(! $isActive)
                    onclick="openPhaseConfirmModal('{{ $phase['key'] }}', '{{ addslashes($phase['name']) }}')"
                @endif
                >
                    <div @class([
                        'h-1 w-full shrink-0',
                        'bg-console-maroon' => $isActive,
                        'bg-emerald-600' => $isCompleted,
                        'bg-slate-200' => ! $isActive && ! $isCompleted,
                    ]) aria-hidden="true"></div>

                    <div class="flex flex-1 flex-col p-5 pb-4">
                        <div class="flex items-center justify-between gap-2.5">
                            <span @class([
                                'inline-flex items-center gap-1.5 text-[10.5px] font-bold tracking-[0.12em] uppercase',
                                'text-console-maroon' => $isActive,
                                'text-emerald-700' => $isCompleted,
                                'text-console-label' => ! $isActive && ! $isCompleted,
                            ])>
                                <span class="font-mono tabular-nums">0{{ $index + 1 }}</span>
                                <span class="text-slate-300">/</span>
                                <span>TAHAP</span>
                            </span>

                            @if($isActive)
                                <span class="inline-flex items-center gap-1.5 rounded-md bg-rose-50 px-2 py-0.5 text-[11px] font-bold text-console-maroon ring-1 ring-rose-200/80">
                                    <span class="size-1.5 rounded-full bg-console-maroon"></span>
                                    Fase Aktif
                                </span>
                            @elseif($isCompleted)
                                <span class="inline-flex items-center gap-1 rounded-md bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-700 ring-1 ring-emerald-200/70">
                                    <x-admin.icon name="check" class="size-3 text-emerald-600" />
                                    Selesai
                                </span>
                            @else
                                <span class="inline-flex items-center rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600 ring-1 ring-slate-200/80">
                                    {{ $phase['badge'] }}
                                </span>
                            @endif
                        </div>

                        <div class="mt-4 flex items-start gap-3">
                            <span @class([
                                'flex size-10 shrink-0 items-center justify-center rounded-lg transition-transform',
                                'bg-console-maroon text-white shadow-xs' => $isActive,
                                'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200/70' => $isCompleted,
                                'border border-slate-200/80 bg-slate-100 text-slate-500' => ! $isActive && ! $isCompleted,
                            ])>
                                <x-admin.icon :name="$phaseIcons[$phase['icon']] ?? 'calendar'" class="size-5" />
                            </span>
                            <div class="min-w-0">
                                <h3 class="text-[14.5px] font-bold leading-snug tracking-tight text-console-ink">
                                    {{ $phase['name'] }}
                                </h3>
                            </div>
                        </div>

                        <p class="mt-3 text-[12.5px] leading-relaxed text-console-body">
                            {{ $phase['description'] }}
                        </p>
                    </div>

                    <div @class([
                        'mt-auto flex items-center justify-between gap-3 border-t px-5 py-3 text-[12px]',
                        'border-rose-100 bg-rose-50/40' => $isActive,
                        'border-slate-100 bg-slate-50/60' => ! $isActive,
                    ])>
                        @if($isActive)
                            <span class="text-[11.5px] font-medium text-console-label">Status Tahapan</span>
                            <span class="inline-flex items-center gap-1.5 text-[11.5px] font-bold text-console-maroon">
                                <span class="size-2 rounded-full bg-console-maroon"></span>
                                Sedang Berjalan
                            </span>
                        @elseif($isCompleted)
                            <span class="inline-flex items-center gap-1.5 text-[11.5px] font-semibold text-emerald-700">
                                <x-admin.icon name="check-circle" class="size-3.5 text-emerald-600" />
                                Terlaksana
                            </span>
                            <button type="button"
                                    onclick="event.stopPropagation(); openPhaseConfirmModal('{{ $phase['key'] }}', '{{ addslashes($phase['name']) }}')"
                                    class="inline-flex items-center justify-center rounded-md border border-slate-300 bg-white px-2.5 py-1 text-[11.5px] font-semibold text-slate-700 shadow-2xs cursor-pointer transition-all duration-150 ease-out hover:border-console-maroon hover:bg-rose-50/50 hover:text-console-maroon active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-console-maroon focus-visible:ring-offset-2 motion-reduce:transition-none motion-reduce:transform-none">
                                Pilih Fase Ini
                            </button>
                        @else
                            <span class="text-[11.5px] font-medium text-console-label">Status Tahapan</span>
                            <button type="button"
                                    onclick="event.stopPropagation(); openPhaseConfirmModal('{{ $phase['key'] }}', '{{ addslashes($phase['name']) }}')"
                                    class="inline-flex items-center justify-center rounded-md border border-slate-300 bg-white px-2.5 py-1 text-[11.5px] font-semibold text-slate-700 shadow-2xs cursor-pointer transition-all duration-150 ease-out hover:border-console-maroon hover:bg-rose-50/50 hover:text-console-maroon active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-console-maroon focus-visible:ring-offset-2 motion-reduce:transition-none motion-reduce:transform-none">
                                Pilih Fase Ini
                            </button>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    </div>

    <!-- Phase Transition Execution Form & Governance Guide -->
    <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">
        <x-admin.card
            class="lg:col-span-2"
            title="Eksekusi Perubahan Fase Pemilihan"
            subtitle="Pilih fase target baru untuk mengubah status siklus pemilu. Anda dapat memajukan tahapan atau mengembalikan ke fase sebelumnya bila diperlukan penyesuaian jadwal.">

            <form id="phaseTransitionForm" action="{{ route('admin.phases.update') }}" method="POST" class="space-y-5">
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
                        type="button"
                        onclick="openPhaseConfirmModal()">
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
                    <p class="font-bold text-slate-900">1. Transisi Berjenjang &amp; Opsi Rollback</p>
                    <p class="mt-1">Sistem mendukung transisi maju berjenjang dan pengembalian (rollback) 1 tahap (misalnya dari <em>Berlangsung</em> kembali ke <em>Draft</em> jika voting ditunda). Lompatan acak multi-tahap tetap dicegah demi menjaga integritas data.</p>
                </div>

                <div class="rounded-xl border border-slate-200/80 bg-slate-50 p-3.5">
                    <p class="font-bold text-slate-900">2. Kuorum Pasangan Calon</p>
                    <p class="mt-1">Transisi menuju <em>Berlangsung</em> mewajibkan minimal 2 Pasangan Calon berstatus aktif terdaftar di sistem.</p>
                </div>

                <div class="rounded-xl border border-slate-200/80 bg-slate-50 p-3.5">
                    <p class="font-bold text-slate-900">3. Sinkronisasi Publik Otomatis</p>
                    <p class="mt-1 text-slate-600">Saat fase diatur ke <em>Hasil Diumumkan</em>, saklar publikasi tabulasi suara akan dibuka secara otomatis ke halaman publik.</p>
                </div>
            </div>
        </x-admin.card>
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL POP-UP KONFIRMASI TRANSISI FASE (TENGAH LAYAR)                      -->
    <!-- ========================================================================= -->
    <div id="modalConfirmPhase"
         class="fixed inset-0 z-[999] hidden items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs overflow-y-auto transition-opacity duration-200"
         role="dialog"
         aria-modal="true"
         aria-labelledby="modalPhaseTitle">

        <!-- Backdrop overlay click to dismiss -->
        <div class="fixed inset-0" onclick="closePhaseConfirmModal()" aria-hidden="true"></div>

        <!-- Dialog Panel (Centered) -->
        <div class="relative my-auto w-full max-w-lg rounded-2xl bg-white p-6 sm:p-7 shadow-2xl border border-slate-200/80 transition-all transform scale-100 z-10">
            <!-- Close Button (X) -->
            <button type="button"
                    onclick="closePhaseConfirmModal()"
                    class="absolute right-4 top-4 rounded-lg p-1.5 text-slate-400 cursor-pointer transition-all duration-150 ease-out hover:bg-slate-100 hover:text-slate-600 active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-400 motion-reduce:transition-none motion-reduce:transform-none"
                    aria-label="Tutup modal">
                <x-admin.icon name="close" class="size-5" />
            </button>

            <!-- Icon & Header Title -->
            <div class="flex flex-col items-center text-center">
                <div class="flex size-14 items-center justify-center rounded-2xl bg-rose-50 border border-rose-200 text-console-maroon shadow-xs mb-3.5">
                    <x-admin.icon name="alert" class="size-7 text-console-maroon" />
                </div>

                <h3 id="modalPhaseTitle" class="text-[19px] font-extrabold text-slate-900 tracking-tight">
                    Konfirmasi Perubahan Fase Pemilihan
                </h3>

                <p class="mt-2 text-[13.5px] leading-relaxed text-slate-600">
                    Apakah Anda yakin ingin memperbarui fase pemilihan? Aksi ini akan dicatat dalam audit log permanen.
                </p>
            </div>

            <!-- Transition Comparison Indicator (No overflow, fully responsive) -->
            <div class="mt-5 rounded-2xl border border-slate-200/90 bg-slate-50/90 p-4">
                <!-- Current Phase -->
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Fase Saat Ini</span>
                        <div class="mt-1 flex items-center gap-2">
                            <span class="size-2 rounded-full bg-slate-400 shrink-0"></span>
                            <span id="modalCurrentPhaseText" class="text-[13.5px] font-bold text-slate-700 leading-snug break-words">
                                {{ $setting->current_phase }}
                            </span>
                        </div>
                    </div>
                    <span class="shrink-0 rounded-md bg-slate-200/80 px-2.5 py-0.5 text-[10.5px] font-semibold text-slate-600">
                        Aktif
                    </span>
                </div>

                <!-- Step Divider with Down Arrow -->
                <div class="relative my-3.5 flex items-center justify-center">
                    <div class="absolute inset-0 flex items-center" aria-hidden="true">
                        <div class="w-full border-t border-slate-200"></div>
                    </div>
                    <div class="relative flex size-7 items-center justify-center rounded-full border border-slate-200 bg-white text-console-maroon shadow-2xs">
                        <x-admin.icon name="arrow-right" class="size-3.5 rotate-90" />
                    </div>
                </div>

                <!-- Target Phase -->
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-console-maroon block">Fase Target Baru</span>
                        <div class="mt-1 flex items-center gap-2">
                            <span class="size-2 rounded-full bg-console-maroon animate-pulse shrink-0"></span>
                            <span id="modalTargetPhaseText" class="text-[14px] font-extrabold text-console-maroon leading-snug break-words">
                                -
                            </span>
                        </div>
                    </div>
                    <span class="shrink-0 rounded-md bg-rose-100 px-2.5 py-0.5 text-[10.5px] font-bold text-console-maroon ring-1 ring-rose-200">
                        Target Baru
                    </span>
                </div>
            </div>

            <!-- Optional Reason Sync -->
            <div class="mt-4 text-left">
                <label for="modalTransitionReason" class="block text-[12px] font-semibold text-slate-700 mb-1">
                    Catatan Berita Acara / Alasan Transisi (Opsional):
                </label>
                <input type="text"
                       id="modalTransitionReason"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-[12.5px] text-slate-800 placeholder-slate-400 shadow-2xs focus:border-console-maroon focus:outline-none focus:ring-1 focus:ring-console-maroon"
                       placeholder="Contoh: Rapat pleno penetapan tahapan pemilu...">
            </div>

            <!-- Action Buttons -->
            <div class="mt-6 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2.5">
                <button type="button"
                        onclick="closePhaseConfirmModal()"
                        class="inline-flex w-full sm:w-auto items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-[13px] font-bold text-slate-700 shadow-2xs cursor-pointer transition-all duration-150 ease-out hover:bg-slate-50 active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-400 focus-visible:ring-offset-2 motion-reduce:transition-none motion-reduce:transform-none">
                    Batal
                </button>
                <button type="button"
                        id="btnConfirmPhaseSubmit"
                        onclick="executePhaseTransition()"
                        class="inline-flex w-full sm:w-auto items-center justify-center gap-2 rounded-xl bg-console-maroon px-5 py-2.5 text-[13px] font-bold text-white shadow-md cursor-pointer transition-all duration-150 ease-out hover:bg-rose-900 active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-console-maroon focus-visible:ring-offset-2 motion-reduce:transition-none motion-reduce:transform-none">
                    <x-admin.icon name="check" class="size-4" />
                    <span>Ya, Perbarui Fase</span>
                </button>
            </div>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL POP-UP KONFIRMASI RESET FASE KE FASE 1 (TENGAH LAYAR)               -->
    <!-- ========================================================================= -->
    <div id="modalResetPhase"
         class="fixed inset-0 z-[999] hidden items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs overflow-y-auto transition-opacity duration-200"
         role="dialog"
         aria-modal="true"
         aria-labelledby="modalResetTitle">

        <!-- Backdrop overlay click to dismiss -->
        <div class="fixed inset-0" onclick="closeResetPhaseModal()" aria-hidden="true"></div>

        <!-- Dialog Panel (Centered) -->
        <div class="relative my-auto w-full max-w-lg rounded-2xl bg-white p-6 sm:p-7 shadow-2xl border border-rose-200 transition-all transform scale-100 z-10">
            <!-- Close Button (X) -->
            <button type="button"
                    onclick="closeResetPhaseModal()"
                    class="absolute right-4 top-4 rounded-lg p-1.5 text-slate-400 cursor-pointer transition-all duration-150 ease-out hover:bg-slate-100 hover:text-slate-600 active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-400 motion-reduce:transition-none motion-reduce:transform-none"
                    aria-label="Tutup modal">
                <x-admin.icon name="close" class="size-5" />
            </button>

            <!-- Icon & Header Title -->
            <div class="flex flex-col items-center text-center">
                <div class="flex size-14 items-center justify-center rounded-2xl bg-rose-100 border border-rose-300 text-rose-700 shadow-xs mb-3.5">
                    <svg class="size-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
                    </svg>
                </div>

                <h3 id="modalResetTitle" class="text-[19px] font-extrabold text-slate-900 tracking-tight">
                    Reset Siklus Pemilihan ke Fase 1
                </h3>

                <p class="mt-2 text-[13.5px] leading-relaxed text-slate-600">
                    Apakah Anda yakin ingin mereset seluruh fase pemilihan kembali ke <strong>Fase 1: Persiapan &amp; Pendaftaran</strong>?
                </p>
            </div>

            <!-- Transition Comparison Indicator -->
            <div class="mt-5 rounded-2xl border border-rose-200/90 bg-rose-50/50 p-4">
                <!-- Current Phase -->
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Fase Saat Ini</span>
                        <div class="mt-1 flex items-center gap-2">
                            <span class="size-2 rounded-full bg-slate-400 shrink-0"></span>
                            <span class="text-[13.5px] font-bold text-slate-700 leading-snug">
                                {{ $setting->current_phase }}
                            </span>
                        </div>
                    </div>
                    <span class="shrink-0 rounded-md bg-slate-200/80 px-2.5 py-0.5 text-[10.5px] font-semibold text-slate-600">
                        Aktif
                    </span>
                </div>

                <!-- Step Divider with Down Arrow -->
                <div class="relative my-3.5 flex items-center justify-center">
                    <div class="absolute inset-0 flex items-center" aria-hidden="true">
                        <div class="w-full border-t border-rose-200"></div>
                    </div>
                    <div class="relative flex size-7 items-center justify-center rounded-full border border-rose-200 bg-white text-rose-700 shadow-2xs">
                        <x-admin.icon name="arrow-right" class="size-3.5 rotate-90" />
                    </div>
                </div>

                <!-- Target Phase: Always Draft -->
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-rose-700 block">Fase Target Reset</span>
                        <div class="mt-1 flex items-center gap-2">
                            <span class="size-2 rounded-full bg-rose-600 animate-pulse shrink-0"></span>
                            <span class="text-[14px] font-extrabold text-rose-700 leading-snug">
                                Fase 1: Persiapan &amp; Pendaftaran
                            </span>
                        </div>
                    </div>
                    <span class="shrink-0 rounded-md bg-rose-200 px-2.5 py-0.5 text-[10.5px] font-extrabold text-rose-800 ring-1 ring-rose-300">
                        Reset ke Awal
                    </span>
                </div>
            </div>

            <!-- Audit Trail Notice -->
            <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50/80 p-3 text-[12px] leading-relaxed text-amber-900">
                <p class="font-semibold flex items-center gap-1.5">
                    <x-admin.icon name="alert" class="size-4 shrink-0 text-amber-600" />
                    Perhatian Integritas:
                </p>
                <p class="mt-0.5 text-amber-800">
                    Bilik suara pemilih akan dinonaktifkan sementara hingga fase pemungutan suara dibuka kembali. Aksi reset ini dicatat ke audit log permanen.
                </p>
            </div>

            <!-- Optional Reason Sync -->
            <div class="mt-4 text-left">
                <label for="modalResetReason" class="block text-[12px] font-semibold text-slate-700 mb-1">
                    Catatan Alasan Reset (Opsional):
                </label>
                <input type="text"
                       id="modalResetReason"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-[12.5px] text-slate-800 placeholder-slate-400 shadow-2xs focus:border-rose-600 focus:outline-none focus:ring-1 focus:ring-rose-600"
                       value="Reset siklus pemilihan kembali ke Fase 1 (Persiapan &amp; Pendaftaran)"
                       placeholder="Contoh: Rapat evaluasi KPUD untuk penjadwalan ulang...">
            </div>

            <!-- Action Buttons -->
            <div class="mt-6 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2.5">
                <button type="button"
                        onclick="closeResetPhaseModal()"
                        class="inline-flex w-full sm:w-auto items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-[13px] font-bold text-slate-700 shadow-2xs cursor-pointer transition-all duration-150 ease-out hover:bg-slate-50 active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-400 focus-visible:ring-offset-2 motion-reduce:transition-none motion-reduce:transform-none">
                    Batal
                </button>
                <button type="button"
                        id="btnConfirmResetSubmit"
                        onclick="executeResetPhase()"
                        class="inline-flex w-full sm:w-auto items-center justify-center gap-2 rounded-xl bg-rose-700 hover:bg-rose-800 px-5 py-2.5 text-[13px] font-bold text-white shadow-md cursor-pointer transition-all duration-150 ease-out active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500 focus-visible:ring-offset-2 motion-reduce:transition-none motion-reduce:transform-none">
                    <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
                    </svg>
                    <span>Ya, Reset ke Fase 1</span>
                </button>
            </div>
        </div>
    </div>

</div>

<script>
    const phaseDisplayNames = {
        'Draft': 'Fase 1: Persiapan & Pendaftaran',
        'Berlangsung': 'Fase 2: Pemungutan Suara Aktif',
        'Selesai': 'Fase 3: Pemungutan Suara Selesai',
        'Hasil Diumumkan': 'Fase 4: Hasil Resmi Diumumkan'
    };

    let isPhaseTransitionConfirmed = false;

    function openPhaseConfirmModal(targetKey, targetLabel) {
        const formSelect = document.getElementById('current_phase');
        const formReason = document.getElementById('transition_reason');
        const modal = document.getElementById('modalConfirmPhase');
        const modalCurrentText = document.getElementById('modalCurrentPhaseText');
        const modalTargetText = document.getElementById('modalTargetPhaseText');
        const modalReason = document.getElementById('modalTransitionReason');

        if (targetKey && formSelect) {
            formSelect.value = targetKey;
        }

        const selectedKey = formSelect ? formSelect.value : (targetKey || 'Draft');
        const label = targetLabel || phaseDisplayNames[selectedKey] || selectedKey;

        const currentNormalized = "{{ \App\Models\ElectionSetting::normalizePhase($setting->current_phase) }}";
        const currentPretty = phaseDisplayNames[currentNormalized] || "{{ $setting->current_phase }}";

        if (modalCurrentText) {
            modalCurrentText.textContent = currentPretty;
        }

        if (modalTargetText) {
            modalTargetText.textContent = label;
        }

        if (modalReason && formReason) {
            modalReason.value = formReason.value || '';
        }

        if (modal) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.style.overflow = 'hidden';
        }
    }

    function closePhaseConfirmModal() {
        const modal = document.getElementById('modalConfirmPhase');
        if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.style.overflow = '';
        }
    }

    function executePhaseTransition() {
        const form = document.getElementById('phaseTransitionForm');
        const formReason = document.getElementById('transition_reason');
        const modalReason = document.getElementById('modalTransitionReason');
        const submitBtn = document.getElementById('btnConfirmPhaseSubmit');

        if (formReason && modalReason) {
            formReason.value = modalReason.value;
        }

        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = `
                <svg class="size-4 animate-spin mr-1.5 inline-block text-white" viewBox="0 0 24 24" fill="none">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                </svg>
                <span>Menyimpan...</span>
            `;
        }

        isPhaseTransitionConfirmed = true;
        if (form) {
            form.submit();
        }
    }

    function openResetPhaseModal() {
        const modal = document.getElementById('modalResetPhase');
        if (modal) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.style.overflow = 'hidden';
        }
    }

    function closeResetPhaseModal() {
        const modal = document.getElementById('modalResetPhase');
        if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.style.overflow = '';
        }
    }

    function executeResetPhase() {
        const form = document.getElementById('phaseTransitionForm');
        const formSelect = document.getElementById('current_phase');
        const formReason = document.getElementById('transition_reason');
        const resetReason = document.getElementById('modalResetReason');
        const submitBtn = document.getElementById('btnConfirmResetSubmit');

        if (formSelect) {
            formSelect.value = 'Draft';
        }

        if (formReason && resetReason) {
            formReason.value = resetReason.value;
        }

        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = `
                <svg class="size-4 animate-spin mr-1.5 inline-block text-white" viewBox="0 0 24 24" fill="none">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                </svg>
                <span>Mereset...</span>
            `;
        }

        isPhaseTransitionConfirmed = true;
        if (form) {
            form.submit();
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        const form = document.getElementById('phaseTransitionForm');
        if (form) {
            form.addEventListener('submit', function (e) {
                if (!isPhaseTransitionConfirmed) {
                    e.preventDefault();
                    openPhaseConfirmModal();
                }
            });
        }

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                closePhaseConfirmModal();
                closeResetPhaseModal();
            }
        });
    });
</script>
@endsection
