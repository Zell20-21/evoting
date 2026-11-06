@extends('layouts.admin')

@section('breadcrumb', 'Tambah Pengguna')

@section('content')
<div class="space-y-5">

    <x-admin.page-header
        eyebrow="Pelaporan Domisili Pilkades"
        title="Tambah Pengguna"
        subtitle="Laporan warga pindah domisili dari halaman landing. Verifikasi lalu setujui (Acc) atau tolak — pemilih baru terdaftar setelah laporan disetujui.">
        <x-slot:actions>
            <x-admin.badge tone="brand" dot>
                <x-admin.icon name="shield-check" class="size-3.5" />
                Masking NIK & Perlindungan Data
            </x-admin.badge>
        </x-slot:actions>
    </x-admin.page-header>

    {{-- ============================ CONTROL RAIL: STATUS + SEARCH ============================ --}}
    <section class="overflow-hidden rounded-2xl border border-console-border bg-white shadow-console-card">
        <div class="flex flex-col gap-3 p-3 lg:flex-row lg:items-center lg:justify-between lg:gap-6">

            <div class="flex w-full rounded-xl bg-slate-100 p-1 lg:w-auto" role="tablist" aria-label="Filter status laporan">
                <a href="{{ route('admin.citizen-reports.index', array_filter(['tab' => 'acc', 'q' => $search])) }}"
                   role="tab"
                   aria-selected="{{ $tab === 'acc' ? 'true' : 'false' }}"
                   @class([
                       'inline-flex h-10 flex-1 items-center justify-center gap-2.5 rounded-lg px-4 text-[12.5px] font-semibold transition-colors focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-brand-600 lg:flex-none',
                       'bg-white text-console-maroon shadow-sm ring-1 ring-slate-200/80' => $tab === 'acc',
                       'text-console-label hover:text-console-ink' => $tab !== 'acc',
                   ])>
                    <x-admin.icon name="check-circle" class="size-4 {{ $tab === 'acc' ? 'text-console-maroon' : 'text-slate-400' }}" />
                    <span>Di-acc</span>
                    <span @class([
                        'rounded-md px-1.5 py-0.5 font-mono text-[11px] tabular-nums',
                        'bg-brand-50 text-brand-800' => $tab === 'acc',
                        'bg-slate-200/80 text-slate-500' => $tab !== 'acc',
                    ])>{{ number_format($counts['acc'], 0, ',', '.') }}</span>
                </a>
                <a href="{{ route('admin.citizen-reports.index', array_filter(['tab' => 'baru', 'q' => $search])) }}"
                   role="tab"
                   aria-selected="{{ $tab === 'baru' ? 'true' : 'false' }}"
                   @class([
                       'inline-flex h-10 flex-1 items-center justify-center gap-2.5 rounded-lg px-4 text-[12.5px] font-semibold transition-colors focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-brand-600 lg:flex-none',
                       'bg-white text-console-maroon shadow-sm ring-1 ring-slate-200/80' => $tab === 'baru',
                       'text-console-label hover:text-console-ink' => $tab !== 'baru',
                   ])>
                    <x-admin.icon name="clock" class="size-4 {{ $tab === 'baru' ? 'text-console-maroon' : 'text-slate-400' }}" />
                    <span>Baru Lapor</span>
                    <span @class([
                        'rounded-md px-1.5 py-0.5 font-mono text-[11px] tabular-nums',
                        'bg-brand-50 text-brand-800' => $tab === 'baru',
                        'bg-slate-200/80 text-slate-500' => $tab !== 'baru',
                    ])>{{ number_format($counts['baru'], 0, ',', '.') }}</span>
                </a>
            </div>

            <form action="{{ route('admin.citizen-reports.index') }}" method="GET"
                  class="flex w-full items-center gap-2 lg:w-[400px]">
                <input type="hidden" name="tab" value="{{ $tab }}" />
                <div class="relative min-w-0 grow">
                    <x-admin.input type="text" name="q" value="{{ $search }}" class="pr-9"
                                   placeholder="Cari NIK atau nama pelapor…" leading="search" />
                    @if($search)
                        <a href="{{ route('admin.citizen-reports.index', ['tab' => $tab]) }}"
                           class="absolute inset-y-0 right-0 flex w-9 items-center justify-center rounded-r-lg text-slate-400 cursor-pointer transition-all duration-150 ease-out hover:text-slate-700 active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-console-maroon motion-reduce:transition-none motion-reduce:transform-none"
                           title="Hapus pencarian" aria-label="Hapus pencarian">
                            <x-admin.icon name="close" class="size-3.5" />
                        </a>
                    @endif
                </div>
                <button type="submit"
                        class="flex size-11 shrink-0 items-center justify-center rounded-lg bg-console-maroon text-white shadow-admin-xs cursor-pointer transition-all duration-150 ease-out hover:bg-console-maroon-hover active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-console-maroon focus-visible:ring-offset-2 motion-reduce:transition-none motion-reduce:transform-none"
                        aria-label="Cari laporan" title="Cari laporan">
                    <x-admin.icon name="search" class="size-4" />
                </button>
            </form>
        </div>
    </section>

    {{-- ============================ VERIFICATION LEDGER ============================ --}}
    <section class="overflow-hidden rounded-2xl border border-console-border bg-white shadow-console-card">

        <header class="flex flex-col gap-3 border-b border-console-border px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <div class="min-w-0">
                <div class="flex items-center gap-2">
                    <span @class([
                        'size-1.5 rounded-full',
                        'bg-amber-500' => $tab === 'baru',
                        'bg-emerald-500' => $tab === 'acc',
                    ]) aria-hidden="true"></span>
                    <p @class([
                        'text-[10.5px] font-bold tracking-[0.14em] uppercase',
                        'text-amber-700' => $tab === 'baru',
                        'text-emerald-700' => $tab === 'acc',
                    ])>{{ $tab === 'baru' ? 'Antrean Verifikasi' : 'Arsip Disetujui' }}</p>
                </div>

                <h2 class="mt-1 text-[16px] font-bold tracking-tight text-console-ink">
                    {{ $tab === 'baru' ? 'Laporan menunggu keputusan' : 'Laporan disetujui (Di-acc)' }}
                </h2>

                <p class="mt-0.5 text-[12.5px] leading-relaxed text-console-label">
                    {{ $tab === 'baru'
                        ? 'Periksa NIK, asal daerah, dan domisili tujuan sebelum menyetujui pendaftaran pemilih.'
                        : 'Laporan yang telah disetujui petugas — pemilihnya terdaftar pada DPT Pilkades.' }}
                </p>
            </div>

            <div class="flex items-baseline gap-1.5 text-[11.5px] whitespace-nowrap text-console-label">
                <span class="font-mono text-[12px] font-semibold text-console-ink tabular-nums">{{ $reports->count() }}</span>
                <span>dari</span>
                <span class="font-mono text-[12px] font-semibold text-console-ink tabular-nums">{{ number_format($reports->total(), 0, ',', '.') }}</span>
                <span>laporan</span>
            </div>
        </header>

        @if($reports->isEmpty())
            <div class="flex flex-col items-center justify-center gap-3 px-6 py-16 text-center">
                <span @class([
                    'flex size-12 items-center justify-center rounded-full ring-1',
                    'bg-amber-50 text-amber-600 ring-amber-200' => $tab === 'baru',
                    'bg-emerald-50 text-emerald-600 ring-emerald-200' => $tab === 'acc',
                ])>
                    <x-admin.icon :name="$tab === 'baru' ? 'clock' : 'check-circle'" class="size-5" />
                </span>

                <div>
                    <p class="text-[14px] font-semibold text-console-ink">
                        {{ $tab === 'baru' ? 'Tidak ada laporan menunggu verifikasi' : 'Belum ada laporan yang disetujui' }}
                    </p>
                    <p class="mx-auto mt-1 max-w-sm text-[12.5px] leading-relaxed text-console-label">
                        {{ $tab === 'baru'
                            ? 'Semua laporan sudah diproses. Laporan baru dari halaman landing akan muncul di sini.'
                            : 'Laporan yang kamu setujui dari antrean verifikasi akan tersimpan di sini.' }}
                    </p>
                </div>

                @if($tab === 'baru' && $counts['acc'] > 0)
                    <a href="{{ route('admin.citizen-reports.index', ['tab' => 'acc']) }}"
                       class="inline-flex items-center gap-1.5 text-[12.5px] font-semibold text-console-maroon hover:underline">
                        Lihat laporan disetujui
                        <x-admin.icon name="arrow-right" class="size-3.5" />
                    </a>
                @elseif($tab === 'acc' && $counts['baru'] > 0)
                    <a href="{{ route('admin.citizen-reports.index', ['tab' => 'baru']) }}"
                       class="inline-flex items-center gap-1.5 text-[12.5px] font-semibold text-console-maroon hover:underline">
                        Tinjau {{ number_format($counts['baru'], 0, ',', '.') }} laporan menunggu
                        <x-admin.icon name="arrow-right" class="size-3.5" />
                    </a>
                @endif
            </div>
        @else
            {{-- Mobile: kartu per laporan — tabel 7 kolom tidak layak digeser di layar sempit --}}
            <ul class="divide-y divide-console-border xl:hidden">
                @foreach($reports as $report)
                    <li class="space-y-3 px-4 py-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex min-w-0 items-center gap-2.5">
                                <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-brand-50 to-slate-100 text-[13px] font-bold text-brand-800 ring-1 ring-brand-100">
                                    {{ mb_strtoupper(mb_substr($report->name, 0, 1)) }}
                                </span>
                                <div class="min-w-0">
                                    <div class="truncate text-[13.5px] font-semibold text-console-ink">{{ $report->name }}</div>
                                    <div class="font-mono text-[11px] tabular-nums text-console-label">
                                        Laporan #{{ str_pad((string) $report->id, 5, '0', STR_PAD_LEFT) }}
                                    </div>
                                </div>
                            </div>

                            @if($report->status === 'approved')
                                <x-admin.badge tone="success" dot class="shrink-0 whitespace-nowrap">Di-acc</x-admin.badge>
                            @elseif($report->status === 'pending')
                                <x-admin.badge tone="warning" dot class="shrink-0 whitespace-nowrap">Menunggu</x-admin.badge>
                            @elseif($report->status === 'revoked')
                                <x-admin.badge tone="danger" dot class="shrink-0 whitespace-nowrap">Dihapus</x-admin.badge>
                            @else
                                <x-admin.badge tone="danger" dot class="shrink-0 whitespace-nowrap">Ditolak</x-admin.badge>
                            @endif
                        </div>

                        @if($report->decision_reason)
                            <p class="rounded-lg bg-rose-50 px-2.5 py-1.5 text-[11.5px] text-rose-800 ring-1 ring-rose-200 ring-inset">
                                <span class="font-semibold">Alasan admin:</span> {{ $report->decision_reason }}
                            </p>
                        @endif

                        <dl class="grid grid-cols-2 gap-x-3 gap-y-2">
                            <div class="col-span-2 flex items-center justify-between gap-2 rounded-lg bg-slate-50 px-2.5 py-1.5 ring-1 ring-slate-200 ring-inset">
                                <dt class="text-[10px] font-bold tracking-[0.12em] text-console-label uppercase">NIK</dt>
                                <dd class="flex items-center gap-1.5 font-mono text-[12px] font-semibold text-slate-700">
                                    <x-admin.icon name="lock" class="size-3 text-slate-400" />
                                    {{ $report->masked_nik }}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-[10px] font-bold tracking-[0.12em] text-console-label uppercase">Asal Daerah</dt>
                                <dd class="mt-0.5 text-[12.5px] font-medium text-console-ink">{{ $report->origin_region ?? '—' }}</dd>
                            </div>
                            <div>
                                <dt class="text-[10px] font-bold tracking-[0.12em] text-console-label uppercase">Waktu Lapor</dt>
                                <dd class="mt-0.5 font-mono text-[12px] text-console-body">
                                    {{ $report->created_at?->format('d/m/Y') ?? '—' }} · {{ $report->created_at?->format('H:i') ?? '—' }} WIB
                                </dd>
                            </div>
                            <div class="col-span-2">
                                <dt class="text-[10px] font-bold tracking-[0.12em] text-console-label uppercase">Domisili Tujuan</dt>
                                <dd class="mt-0.5 text-[12.5px] font-semibold text-console-ink">
                                    {{ $report->village?->name ?? '—' }}
                                    <span class="font-normal text-console-label">· Kec. {{ $report->district?->name ?? '—' }}</span>
                                </dd>
                            </div>
                        </dl>

                        @if($report->status === 'pending')
                            <div class="flex items-center gap-2 pt-0.5">
                                <form action="{{ route('admin.citizen-reports.approve', $report) }}" method="POST" class="grow">
                                    @csrf
                                    <button type="submit"
                                            class="inline-flex h-9 w-full items-center justify-center gap-1.5 rounded-lg bg-emerald-600 text-[12.5px] font-semibold text-white shadow-2xs cursor-pointer transition-all duration-150 ease-out hover:bg-emerald-700 active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 motion-reduce:transition-none motion-reduce:transform-none">
                                        <x-admin.icon name="check" class="size-3.5" />
                                        Acc
                                    </button>
                                </form>
                                <form action="{{ route('admin.citizen-reports.reject', $report) }}" method="POST"
                                      onsubmit="return confirm('Tolak laporan ini?');" class="grow">
                                    @csrf
                                    <button type="submit"
                                            class="inline-flex h-9 w-full items-center justify-center gap-1.5 rounded-lg border border-slate-200 bg-white text-[12.5px] font-semibold text-rose-700 cursor-pointer transition-all duration-150 ease-out hover:border-rose-200 hover:bg-rose-50 active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500 focus-visible:ring-offset-2 motion-reduce:transition-none motion-reduce:transform-none">
                                        <x-admin.icon name="close" class="size-3.5" />
                                        Tolak
                                    </button>
                                </form>
                            </div>
                        @elseif($report->status === 'approved')
                            <form action="{{ route('admin.citizen-reports.revoke', $report) }}" method="POST" class="pt-0.5"
                                  onsubmit="const reason = prompt('Alasan menghapus laporan & pemilih ini (min. 5 karakter):'); if (reason === null) return false; if (reason.trim().length < 5) { alert('Alasan minimal 5 karakter.'); return false; } this.reason.value = reason.trim(); return confirm('Hapus laporan ini dan cabut pemilih dari DPT?');">
                                @csrf
                                <input type="hidden" name="reason" />
                                <button type="submit"
                                        class="inline-flex h-9 w-full items-center justify-center gap-1.5 rounded-lg border border-rose-200 bg-white text-[12.5px] font-semibold text-rose-700 cursor-pointer transition-all duration-150 ease-out hover:bg-rose-50 active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500 focus-visible:ring-offset-2 motion-reduce:transition-none motion-reduce:transform-none">
                                    <x-admin.icon name="trash" class="size-3.5" />
                                    Hapus Pemilih
                                </button>
                            </form>
                        @else
                            <p class="flex items-center gap-1.5 text-[11.5px] font-medium text-slate-400">
                                <x-admin.icon name="check" class="size-3.5" />
                                Selesai diproses
                            </p>
                        @endif
                    </li>
                @endforeach
            </ul>

            <div class="hidden overflow-x-auto xl:block">
                <table class="admin-table admin-table--compact">
                    <thead>
                        <tr>
                            <th>NIK Terproteksi</th>
                            <th class="min-w-[180px]">Nama Pelapor</th>
                            <th>Asal Daerah</th>
                            <th>Domisili Tujuan</th>
                            <th>Status</th>
                            <th>Waktu Lapor</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($reports as $report)
                            <tr>
                                <td>
                                    <span class="inline-flex items-center gap-1.5 rounded-md bg-slate-50 px-2 py-1 font-mono text-[12px] font-semibold whitespace-nowrap text-slate-700 ring-1 ring-slate-200 ring-inset">
                                        <x-admin.icon name="lock" class="size-3 text-slate-400" />
                                        {{ $report->masked_nik }}
                                    </span>
                                </td>
                                <td>
                                    <div class="flex items-center gap-2.5">
                                        <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-brand-50 to-slate-100 text-[13px] font-bold text-brand-800 ring-1 ring-brand-100">
                                            {{ mb_strtoupper(mb_substr($report->name, 0, 1)) }}
                                        </span>
                                        <div class="min-w-0">
                                            <div class="truncate text-[13.5px] font-semibold text-console-ink">{{ $report->name }}</div>
                                            <div class="font-mono text-[11px] text-console-label tabular-nums">
                                                Laporan #{{ str_pad((string) $report->id, 5, '0', STR_PAD_LEFT) }}
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="whitespace-nowrap text-slate-600">{{ $report->origin_region ?? '—' }}</td>
                                <td>
                                    <div class="text-[13px] font-semibold whitespace-nowrap text-console-ink">{{ $report->village?->name ?? '—' }}</div>
                                    <div class="text-[11.5px] whitespace-nowrap text-console-label">Kec. {{ $report->district?->name ?? '—' }}</div>
                                </td>
                                <td>
                                    @if($report->status === 'approved')
                                        <x-admin.badge tone="success" dot class="whitespace-nowrap">Di-acc</x-admin.badge>
                                    @elseif($report->status === 'pending')
                                        <x-admin.badge tone="warning" dot class="whitespace-nowrap">Menunggu</x-admin.badge>
                                    @elseif($report->status === 'revoked')
                                        <x-admin.badge tone="danger" dot class="whitespace-nowrap">Dihapus</x-admin.badge>
                                    @else
                                        <x-admin.badge tone="danger" dot class="whitespace-nowrap">Ditolak</x-admin.badge>
                                    @endif

                                    @if($report->decision_reason)
                                        <div class="mt-1 max-w-[240px] text-[11px] leading-snug text-rose-700">
                                            <span class="font-semibold">Alasan:</span> {{ $report->decision_reason }}
                                        </div>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap">
                                    <div class="font-mono text-[12px] text-slate-600">{{ $report->created_at?->format('d/m/Y') ?? '—' }}</div>
                                    <div class="text-[11px] text-console-label">{{ $report->created_at?->format('H:i') ?? '—' }} WIB</div>
                                </td>
                                <td class="whitespace-nowrap">
                                    @if($report->status === 'pending')
                                        <div class="flex items-center gap-1.5">
                                            <form action="{{ route('admin.citizen-reports.approve', $report) }}" method="POST">
                                                @csrf
                                                <button type="submit"
                                                        class="inline-flex h-8 items-center gap-1 rounded-md bg-emerald-600 px-2.5 text-[11.5px] font-semibold text-white shadow-2xs cursor-pointer transition-all duration-150 ease-out hover:bg-emerald-700 active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 motion-reduce:transition-none motion-reduce:transform-none">
                                                    <x-admin.icon name="check" class="size-3.5" />
                                                    Acc
                                                </button>
                                            </form>
                                            <form action="{{ route('admin.citizen-reports.reject', $report) }}" method="POST"
                                                  onsubmit="return confirm('Tolak laporan ini?');">
                                                @csrf
                                                <button type="submit"
                                                        class="inline-flex h-8 items-center gap-1 rounded-md border border-slate-200 bg-white px-2.5 text-[11.5px] font-semibold text-rose-700 cursor-pointer transition-all duration-150 ease-out hover:border-rose-200 hover:bg-rose-50 active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500 focus-visible:ring-offset-2 motion-reduce:transition-none motion-reduce:transform-none">
                                                    <x-admin.icon name="close" class="size-3.5" />
                                                    Tolak
                                                </button>
                                            </form>
                                        </div>
                                    @elseif($report->status === 'approved')
                                        <form action="{{ route('admin.citizen-reports.revoke', $report) }}" method="POST"
                                              onsubmit="const reason = prompt('Alasan menghapus laporan & pemilih ini (min. 5 karakter):'); if (reason === null) return false; if (reason.trim().length < 5) { alert('Alasan minimal 5 karakter.'); return false; } this.reason.value = reason.trim(); return confirm('Hapus laporan ini dan cabut pemilih dari DPT?');">
                                            @csrf
                                            <input type="hidden" name="reason" />
                                            <button type="submit"
                                                    class="inline-flex h-8 items-center gap-1 rounded-md border border-rose-200 bg-white px-2.5 text-[11.5px] font-semibold text-rose-700 cursor-pointer transition-all duration-150 ease-out hover:bg-rose-50 active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500 focus-visible:ring-offset-2 motion-reduce:transition-none motion-reduce:transform-none">
                                                <x-admin.icon name="trash" class="size-3.5" />
                                                Hapus
                                            </button>
                                        </form>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 text-[11.5px] font-medium text-slate-400">
                                            <x-admin.icon name="check" class="size-3.5" />
                                            Selesai
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if($reports->hasPages())
                <div class="border-t border-console-border bg-slate-50/60 px-4 py-3">
                    {{ $reports->links() }}
                </div>
            @endif
        @endif
    </section>

</div>
@endsection
