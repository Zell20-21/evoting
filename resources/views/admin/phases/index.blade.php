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

            <div class="inline-flex items-center gap-2 self-start rounded-lg border border-console-border bg-white px-3 py-1.5 text-[12px] shadow-2xs">
                <span class="text-console-label">Fase Aktif:</span>
                <span class="font-bold text-console-maroon">{{ $setting->current_phase }}</span>
            </div>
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
                    onclick="const sel = document.getElementById('current_phase'); if(sel){ sel.value = '{{ $phase['key'] }}'; sel.focus(); sel.scrollIntoView({behavior: 'smooth', block: 'center'}); }"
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
                                    onclick="event.stopPropagation(); const sel = document.getElementById('current_phase'); if(sel){ sel.value = '{{ $phase['key'] }}'; sel.focus(); sel.scrollIntoView({behavior: 'smooth', block: 'center'}); }"
                                    class="inline-flex items-center justify-center rounded-md border border-slate-300 bg-white px-2.5 py-1 text-[11.5px] font-semibold text-slate-700 shadow-2xs transition-colors hover:border-console-maroon hover:bg-rose-50/50 hover:text-console-maroon focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-console-maroon">
                                Pilih Fase Ini
                            </button>
                        @else
                            <span class="text-[11.5px] font-medium text-console-label">Status Tahapan</span>
                            <button type="button"
                                    onclick="event.stopPropagation(); const sel = document.getElementById('current_phase'); if(sel){ sel.value = '{{ $phase['key'] }}'; sel.focus(); sel.scrollIntoView({behavior: 'smooth', block: 'center'}); }"
                                    class="inline-flex items-center justify-center rounded-md border border-slate-300 bg-white px-2.5 py-1 text-[11.5px] font-semibold text-slate-700 shadow-2xs transition-colors hover:border-console-maroon hover:bg-rose-50/50 hover:text-console-maroon focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-console-maroon">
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

</div>
@endsection
