@extends('layouts.admin')

@section('breadcrumb', 'Rekapitulasi Suara')

@section('content')
<div class="space-y-6">

    <x-admin.page-header
        eyebrow="Tabulasi Suara Resmi"
        title="Rekapitulasi & Publikasi Tabulasi"
        subtitle="Pusat kendali agregasi suara pemilihan Kabupaten Bogor dan saklar otoritas publikasi hasil ke halaman utama publik.">
        <x-slot:actions>
            <x-admin.badge :tone="$setting->is_results_published ? 'success' : 'warning'" dot>
                Status Publik: {{ $setting->is_results_published ? 'Terpublikasi Terbuka' : 'Terkunci (Internal Admin)' }}
            </x-admin.badge>
        </x-slot:actions>
    </x-admin.page-header>

    @if(session('status'))
        <div class="flex items-start gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3.5 text-[13px] font-semibold text-emerald-800 shadow-admin-xs" role="status">
            <x-admin.icon name="check-circle" class="mt-px size-[18px] text-emerald-600" />
            <span>{{ session('status') }}</span>
        </div>
    @endif

    <!-- Publication Authority Command Switch -->
    <div @class([
        'relative overflow-hidden rounded-2xl border p-6 shadow-admin-sm',
        'border-emerald-300 bg-gradient-to-r from-emerald-950 via-emerald-900 to-slate-900 text-white' => $setting->is_results_published,
        'border-amber-300/80 bg-gradient-to-r from-slate-900 via-brand-950 to-slate-900 text-white' => ! $setting->is_results_published,
    ])>
        <div class="flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex items-start gap-4">
                <span @class([
                    'inline-flex size-12 shrink-0 items-center justify-center rounded-xl border shadow-sm',
                    'border-emerald-400/40 bg-emerald-500/20 text-emerald-300' => $setting->is_results_published,
                    'border-amber-400/40 bg-amber-500/20 text-amber-300' => ! $setting->is_results_published,
                ])>
                    <x-admin.icon :name="$setting->is_results_published ? 'eye' : 'eye-off'" class="size-6" />
                </span>

                <div class="min-w-0 space-y-1.5">
                    <div class="inline-flex items-center gap-2">
                        <span class="text-[11px] font-bold tracking-[0.14em] text-amber-300 uppercase">Saklar Otorisasi Publikasi</span>
                    </div>
                    <h2 class="text-[18px] font-extrabold text-white">
                        {{ $setting->is_results_published ? 'Hasil Pemilihan Sedang Ditampilkan ke Publik' : 'Hasil Pemilihan Masih Dirahasiakan dari Publik' }}
                    </h2>
                    <p class="max-w-2xl text-[13px] leading-relaxed text-slate-300">
                        {{ $setting->is_results_published
                            ? 'Warga Kabupaten Bogor saat ini dapat melihat perolehan suara resmi setiap pasangan calon secara terbuka di halaman utama.'
                            : 'Hasil tabulasi suara saat ini terkunci di konsol internal Super Admin. Halaman publik hanya menampilkan persentase partisipasi tanpa rincian angka suara paslon untuk mencegah klaim sepihak sebelum pleno.' }}
                    </p>
                    @if($setting->published_at)
                        <p class="text-[11.5px] font-medium text-emerald-300">
                            Dipublikasikan pada: {{ $setting->published_at->format('d M Y, H:i:s') }} WIB
                        </p>
                    @endif
                </div>
            </div>

            <form action="{{ route('admin.tabulation.toggle') }}" method="POST" class="shrink-0" onsubmit="return confirm('{{ $setting->is_results_published ? 'Sembunyikan hasil tabulasi dari publik?' : 'Publikasikan hasil resmi ke halaman publik sekarang?' }}');">
                @csrf
                <button type="submit" @class([
                    'inline-flex h-11 items-center justify-center gap-2 rounded-xl px-5 text-[13px] font-bold whitespace-nowrap shadow-md transition',
                    'border border-white/20 bg-white/10 text-white hover:bg-white/20' => $setting->is_results_published,
                    'border border-amber-300 bg-gradient-to-r from-amber-400 to-amber-500 text-slate-950 hover:from-amber-300 hover:to-amber-400' => ! $setting->is_results_published,
                ])>
                    <x-admin.icon :name="$setting->is_results_published ? 'lock' : 'globe'" class="size-4" />
                    {{ $setting->is_results_published ? 'Tarik / Sembunyikan Publikasi' : 'Buka & Publikasikan ke Publik' }}
                </button>
            </form>
        </div>
    </div>

    <!-- Candidate Standings & Head-to-Head Bar -->
    <x-admin.card
        title="Perolehan Suara Pasangan Calon"
        subtitle="Agregasi suara sah masuk dari seluruh TPS se-Kabupaten Bogor.">
        <x-slot:actions>
            <div class="rounded-lg border border-brand-200 bg-brand-50 px-3 py-1.5 text-[12.5px] font-semibold text-brand-900">
                Total Suara Masuk: <span class="font-extrabold tabular-nums">{{ number_format($totalVotes, 0, ',', '.') }}</span>
            </div>
        </x-slot:actions>

        @if($candidates->count() >= 2 && $totalVotes > 0)
            @php
                $firstCand = $candidates->first();
                $secondCand = $candidates->skip(1)->first();
                $firstPct = round(($firstCand->votes_count / $totalVotes) * 100, 1);
                $secondPct = round(($secondCand->votes_count / $totalVotes) * 100, 1);
            @endphp
            <div class="mb-6 rounded-xl border border-slate-200/90 bg-slate-50 p-4">
                <div class="flex items-center justify-between text-[12px] font-bold">
                    <span class="text-brand-800">0{{ $firstCand->ballot_number }} &bull; {{ $firstCand->bupati_name }} ({{ $firstPct }}%)</span>
                    <span class="text-slate-500 uppercase tracking-wider text-[10.5px]">Komparasi Suara Masuk</span>
                    <span class="text-slate-800">{{ $secondPct }}% &bull; {{ $secondCand->bupati_name }} &bull; 0{{ $secondCand->ballot_number }}</span>
                </div>
                <div class="mt-2 flex h-3 w-full overflow-hidden rounded-full bg-slate-200 p-0.5 gap-0.5">
                    <div class="h-full rounded-l-full bg-gradient-to-r from-brand-800 to-amber-500" style="width: {{ $firstPct }}%"></div>
                    <div class="h-full rounded-r-full bg-gradient-to-r from-slate-700 to-slate-900" style="width: {{ $secondPct }}%"></div>
                </div>
            </div>
        @endif

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            @foreach($candidates as $candidate)
                @php
                    $percentage = $totalVotes > 0 ? round(($candidate->votes_count / $totalVotes) * 100, 2) : 0;
                    $isFirst = $candidate->ballot_number % 2 === 1;
                @endphp

                <div class="flex flex-col justify-between rounded-xl border border-slate-200/90 bg-white p-5 shadow-admin-xs">
                    <div class="flex items-center justify-between gap-3">
                        <span @class([
                            'inline-flex items-center gap-2 rounded-lg border px-3 py-1 text-[12px] font-bold',
                            'border-amber-300 bg-amber-50 text-amber-900' => $isFirst,
                            'border-slate-300 bg-slate-100 text-slate-800' => ! $isFirst,
                        ])>
                            <span class="inline-flex size-5 items-center justify-center rounded-md bg-brand-800 text-[11px] font-extrabold text-amber-300">
                                {{ $candidate->ballot_number }}
                            </span>
                            Nomor Urut {{ $candidate->ballot_number }}
                        </span>

                        <span class="text-[26px] leading-none font-extrabold tracking-tight text-brand-800 tabular-nums">{{ $percentage }}%</span>
                    </div>

                    <div class="mt-4 flex items-center gap-4">
                        <div class="h-24 w-20 shrink-0 overflow-hidden rounded-xl border border-slate-200 bg-slate-900 shadow-2xs">
                            <img src="{{ $candidate->photo_url }}" alt="{{ $candidate->bupati_name }}" class="size-full object-cover">
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-[10.5px] font-bold tracking-wider text-slate-400 uppercase">Pasangan Calon</p>
                            <h3 class="text-[15.5px] leading-snug font-extrabold text-slate-900">{{ $candidate->bupati_name }}</h3>
                            <p class="text-[13px] font-semibold text-slate-600">{{ $candidate->vice_bupati_name }}</p>
                            <div class="mt-2 inline-flex items-center gap-1.5 rounded-md bg-slate-100 px-2.5 py-1 text-[12px] text-slate-700">
                                Suara Sah: <span class="font-extrabold text-slate-900 tabular-nums">{{ number_format($candidate->votes_count, 0, ',', '.') }}</span> suara
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 pt-2">
                        <div class="h-2.5 w-full overflow-hidden rounded-full bg-slate-100">
                            <div @class([
                                'h-full rounded-full',
                                'bg-gradient-to-r from-brand-700 to-amber-500' => $isFirst,
                                'bg-gradient-to-r from-slate-800 to-brand-700' => ! $isFirst,
                            ]) style="width: {{ $percentage }}%"></div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </x-admin.card>

    <!-- District Tabulation Table -->
    <x-admin.card
        padding="none"
        title="Rekapitulasi Suara Berjenjang per Kecamatan"
        subtitle="Hasil perhitungan suara di 40 Kecamatan Kabupaten Bogor.">
        <div class="max-h-[28rem] overflow-x-auto overflow-y-auto">
            <table class="admin-table">
                <thead class="sticky top-0 z-10">
                    <tr>
                        <th>Kecamatan</th>
                        <th>Zona Dapil</th>
                        <th class="text-right">Total TPS</th>
                        <th class="text-right">Suara Masuk</th>
                        <th>Partisipasi</th>
                        <th>Status Rekap</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($districts as $district)
                        <tr>
                            <td class="font-bold text-slate-900">{{ $district->name }}</td>
                            <td>
                                <span class="inline-flex rounded-md border border-slate-200 bg-slate-50 px-2 py-0.5 text-[11.5px] font-semibold text-slate-700">
                                    {{ $district->dapil }}
                                </span>
                            </td>
                            <td class="text-right font-medium text-slate-700 tabular-nums">{{ number_format($district->total_tps, 0, ',', '.') }}</td>
                            <td class="text-right font-extrabold text-slate-900 tabular-nums">{{ number_format($district->votes_count, 0, ',', '.') }}</td>
                            <td>
                                <div class="flex items-center gap-2">
                                    <div class="h-1.5 w-16 shrink-0 overflow-hidden rounded-full bg-slate-200">
                                        <div class="h-full rounded-full bg-brand-700" style="width: {{ min(100, $district->persentase) }}%"></div>
                                    </div>
                                    <span class="text-[12.5px] font-bold text-brand-800 tabular-nums">{{ $district->persentase }}%</span>
                                </div>
                            </td>
                            <td>
                                <x-admin.badge :tone="$district->status === 'Selesai' ? 'success' : ($district->status === 'Sedang Berlangsung' ? 'warning' : 'neutral')" dot>
                                    {{ $district->status }}
                                </x-admin.badge>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-admin.card>

</div>
@endsection
