@extends('layouts.admin')

@section('breadcrumb', 'Audit Log')

@section('content')
<div class="space-y-6">

    <x-admin.page-header
        eyebrow="Tata Kelola & Kepatuhan Forensik"
        title="Log Audit & Jejak Aktivitas Admin"
        subtitle="Catatan kronologis dan tidak dapat diubah (immutable) atas seluruh tindakan administratif pemilihan Kabupaten Bogor.">
        <x-slot:actions>
            <x-admin.badge tone="info" dot>
                <x-admin.icon name="shield-check" class="size-3.5" />
                Audit Trail Terverifikasi
            </x-admin.badge>
        </x-slot:actions>
    </x-admin.page-header>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <x-admin.stat-card
            label="Total Catatan Audit"
            :value="number_format($stats['total_logs'], 0, ',', '.')"
            note="Seluruh Riwayat Operasi Sistem"
            icon="document-text"
            tone="brand"
            size="md" />

        <x-admin.stat-card
            label="Aktivitas Hari Ini"
            :value="number_format($stats['today_logs'], 0, ',', '.')"
            :note="'Tanggal: ' . now()->format('d M Y')"
            icon="clock"
            tone="info"
            size="md" />

        <x-admin.stat-card
            label="Kategori Tindakan"
            :value="$stats['unique_actions'].' Tipe'"
            note="Klasifikasi Event Keamanan"
            icon="chart-bar"
            tone="neutral"
            size="md" />
    </div>

    <x-admin.card padding="sm">
        <form action="{{ route('admin.audit-logs.index') }}" method="GET" class="flex flex-col gap-3 sm:flex-row sm:items-center">
            <div class="w-full grow">
                <x-admin.input type="text" name="q" value="{{ $search }}" placeholder="Cari deskripsi, eksekutor, IP, atau kode tindakan..." leading="search" />
            </div>

            <div class="flex w-full flex-wrap items-center gap-2 sm:w-auto">
                <x-admin.select name="action" class="sm:w-56">
                    <option value="">Semua Kategori Aksi</option>
                    @foreach($actionTypes as $type)
                        <option value="{{ $type }}" {{ $actionFilter === $type ? 'selected' : '' }}>{{ $type }}</option>
                    @endforeach
                </x-admin.select>

                <x-admin.button type="submit" class="shrink-0">
                    <x-admin.icon name="search" class="size-4" />
                    Filter Log
                </x-admin.button>

                @if($search || $actionFilter)
                    <x-admin.button :href="route('admin.audit-logs.index')" variant="secondary" class="shrink-0">
                        Reset
                    </x-admin.button>
                @endif
            </div>
        </form>
    </x-admin.card>

    <x-admin.card padding="none" title="Jejak Audit Sistem" subtitle="Urutan kronologis tindakan administratif terbaru.">
        <div class="overflow-x-auto">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Waktu &amp; Tanggal</th>
                        <th>Eksekutor</th>
                        <th>Kategori Aksi</th>
                        <th>Deskripsi Tindakan &amp; Payload</th>
                        <th>Alamat IP</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($auditLogs as $log)
                        <tr>
                            <td class="whitespace-nowrap">
                                <div class="font-mono text-[12.5px] font-bold text-slate-900">{{ $log->created_at->format('d/m/Y H:i:s') }}</div>
                                <div class="mt-0.5 text-[11px] font-medium text-slate-500">{{ $log->created_at->diffForHumans() }}</div>
                            </td>
                            <td class="whitespace-nowrap">
                                <div class="flex items-center gap-2.5">
                                    <span class="flex size-7 items-center justify-center rounded-lg border border-brand-200 bg-brand-50 text-[11px] font-extrabold text-brand-800">
                                        {{ strtoupper(substr($log->user_name ?? 'A', 0, 1)) }}
                                    </span>
                                    <span class="font-bold text-slate-900">{{ $log->user_name ?? 'System' }}</span>
                                </div>
                            </td>
                            <td class="whitespace-nowrap">
                                @php
                                    $actionTone = match(true) {
                                        str_contains($log->action, 'phase') => 'info',
                                        str_contains($log->action, 'candidate') => 'warning',
                                        str_contains($log->action, 'tabulation') => 'success',
                                        str_contains($log->action, 'auth') => 'brand',
                                        default => 'neutral',
                                    };
                                @endphp
                                <x-admin.badge :tone="$actionTone" dot>
                                    <span class="font-mono">{{ $log->action }}</span>
                                </x-admin.badge>
                            </td>
                            <td class="max-w-md">
                                <div class="text-[13px] leading-relaxed font-medium text-slate-800">{{ $log->description }}</div>
                                @if($log->details)
                                    <div class="mt-1.5 inline-block max-w-full truncate rounded-md border border-slate-200 bg-slate-50 px-2 py-0.5 font-mono text-[11px] text-slate-600">
                                        {{ json_encode($log->details) }}
                                    </div>
                                @endif
                            </td>
                            <td class="whitespace-nowrap">
                                <span class="rounded-md border border-slate-200 bg-slate-50 px-2 py-1 font-mono text-[12px] font-semibold text-slate-700">
                                    {{ $log->ip_address ?? '127.0.0.1' }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-12 text-center text-[13px] text-slate-500">
                                Belum ada catatan log audit yang terekam.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($auditLogs->hasPages())
            <div class="border-t border-slate-200/80 bg-slate-50/50 p-4">
                {{ $auditLogs->links() }}
            </div>
        @endif
    </x-admin.card>

</div>
@endsection
