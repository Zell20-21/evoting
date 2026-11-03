@extends('layouts.admin')

@section('breadcrumb', 'Manajemen Pasangan Calon')

@section('content')
<div class="space-y-6">

    <x-admin.page-header
        eyebrow="Kontestasi Pilkada"
        title="Manajemen Pasangan Calon"
        subtitle="Kelola profil pasangan calon Bupati & Wakil Bupati Kabupaten Bogor (nomor urut, nama resmi, koalisi pengusung, visi-misi, dan foto). Perubahan langsung tersinkronisasi ke halaman publik.">
        <x-slot:actions>
            <x-admin.button :href="route('admin.candidates.create')">
                <x-admin.icon name="plus" class="size-4" />
                Tambah Paslon
            </x-admin.button>
        </x-slot:actions>
    </x-admin.page-header>

    @if(session('status'))
        <div class="flex items-start gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3.5 text-[13px] font-semibold text-emerald-800 shadow-admin-xs" role="status">
            <x-admin.icon name="check-circle" class="mt-px size-[18px] text-emerald-600" />
            <span>{{ session('status') }}</span>
        </div>
    @endif

    @if($candidates->isEmpty())
        <x-admin.card padding="lg" class="text-center">
            <span class="mx-auto inline-flex size-14 items-center justify-center rounded-2xl border border-slate-200 bg-slate-50 text-slate-500">
                <x-admin.icon name="users" class="size-7" />
            </span>
            <h3 class="mt-4 text-[16px] font-bold text-slate-900">Belum Ada Pasangan Calon</h3>
            <p class="mx-auto mt-1 max-w-sm text-[13px] leading-relaxed text-slate-500">
                Daftarkan pasangan calon pertama untuk memulai tahapan kontestasi Pilkada Kabupaten Bogor.
            </p>
            <div class="mt-5">
                <x-admin.button :href="route('admin.candidates.create')" size="sm">
                    <x-admin.icon name="plus" class="size-4" />
                    Tambah Sekarang
                </x-admin.button>
            </div>
        </x-admin.card>
    @else
        @php
            $totalCandidateVotes = max(1, $candidates->sum('votes_count'));
        @endphp

        <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
            @foreach($candidates as $candidate)
                @php
                    $isFirst = $candidate->ballot_number % 2 === 1;
                    $voteShare = $candidates->sum('votes_count') > 0
                        ? round(($candidate->votes_count / $totalCandidateVotes) * 100, 1)
                        : 0;
                    $parties = $candidate->party_endorsements
                        ? array_filter(array_map('trim', explode(',', $candidate->party_endorsements)))
                        : [];
                @endphp

                <div class="relative flex h-full flex-col overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-admin-sm transition-shadow hover:shadow-admin-md">
                    <!-- Top Executive Ribbon -->
                    <div @class([
                        'flex items-center justify-between gap-3 border-b px-5 py-3.5',
                        'border-brand-900/20 bg-gradient-to-r from-brand-800 via-brand-700 to-slate-900 text-white' => $isFirst,
                        'border-slate-800 bg-gradient-to-r from-slate-900 via-slate-800 to-brand-900 text-white' => ! $isFirst,
                    ])>
                        <div class="flex items-center gap-2.5">
                            <span class="inline-flex size-7 items-center justify-center rounded-lg bg-amber-400 text-[13px] font-extrabold text-slate-950 shadow-2xs">
                                0{{ $candidate->ballot_number }}
                            </span>
                            <span class="text-[13px] font-bold tracking-wide text-white">
                                Nomor Urut {{ $candidate->ballot_number }}
                            </span>
                        </div>

                        @if($candidate->is_active)
                            <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-400/30 bg-emerald-400/15 px-2.5 py-0.5 text-[11px] font-bold text-emerald-300">
                                <span class="size-1.5 rounded-full bg-emerald-400"></span>
                                Aktif Berkontestasi
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1.5 rounded-full border border-white/20 bg-white/10 px-2.5 py-0.5 text-[11px] font-semibold text-slate-300">
                                Non-Aktif
                            </span>
                        @endif
                    </div>

                    <div class="flex flex-1 flex-col p-5 sm:p-6">
                        <!-- Candidate Portrait & Names -->
                        <div class="flex flex-col gap-5 sm:flex-row sm:items-start">
                            <div class="h-36 w-28 shrink-0 overflow-hidden rounded-xl border border-slate-200 bg-slate-900 shadow-admin-xs">
                                <img src="{{ $candidate->photo_url }}"
                                     alt="{{ $candidate->bupati_name }}"
                                     class="size-full object-cover"
                                     onerror="this.src='{{ asset('images/logo-diskominfo.png') }}'">
                            </div>

                            <div class="min-w-0 flex-1 space-y-2.5">
                                <div class="rounded-xl border border-slate-200/80 bg-slate-50/70 p-3">
                                    <p class="text-[10.5px] font-bold tracking-[0.12em] text-brand-700 uppercase">Calon Bupati</p>
                                    <h3 class="mt-0.5 text-[16px] leading-snug font-extrabold text-slate-900">{{ $candidate->bupati_name }}</h3>

                                    <div class="my-2 h-px bg-slate-200/80"></div>

                                    <p class="text-[10.5px] font-bold tracking-[0.12em] text-slate-500 uppercase">Calon Wakil Bupati</p>
                                    <h4 class="mt-0.5 text-[14px] leading-snug font-bold text-slate-700">{{ $candidate->vice_bupati_name }}</h4>
                                </div>

                                @if(count($parties) > 0)
                                    <div>
                                        <p class="text-[11px] font-bold tracking-[0.08em] text-slate-500 uppercase">Koalisi Partai Pengusung ({{ count($parties) }})</p>
                                        <div class="mt-1.5 flex flex-wrap gap-1.5">
                                            @foreach($parties as $party)
                                                <span class="inline-flex items-center rounded-md border border-slate-200 bg-white px-2 py-0.5 text-[11.5px] font-semibold text-slate-700 shadow-2xs">
                                                    {{ $party }}
                                                </span>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <!-- Vision & Mission Enclosure -->
                        <div class="mt-5 rounded-xl border border-brand-100 bg-gradient-to-br from-brand-50/50 via-white to-slate-50 p-4">
                            <p class="text-[10.5px] font-bold tracking-[0.12em] text-brand-800 uppercase">Visi Utama Pasangan Calon</p>
                            <p class="mt-1 text-[13px] leading-relaxed font-medium text-slate-800 italic">"{{ $candidate->vision }}"</p>

                            @if($candidate->mission)
                                <div class="mt-3 border-t border-slate-200/70 pt-2.5">
                                    <p class="text-[10.5px] font-bold tracking-[0.12em] text-slate-500 uppercase">Pokok Misi Prioritas</p>
                                    <p class="mt-1 line-clamp-2 text-[12px] leading-relaxed text-slate-600">{{ $candidate->mission }}</p>
                                </div>
                            @endif
                        </div>

                        <!-- Footer Telemetry & Actions -->
                        <div class="mt-auto pt-5">
                            <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200/80 bg-slate-50 px-4 py-3">
                                <div>
                                    <p class="text-[11px] font-bold tracking-wider text-slate-500 uppercase">Perolehan Suara Sementara</p>
                                    <p class="mt-0.5 text-[15px] font-extrabold text-slate-900 tabular-nums">
                                        {{ number_format($candidate->votes_count, 0, ',', '.') }}
                                        <span class="text-[12px] font-semibold text-brand-700">({{ $voteShare }}%)</span>
                                    </p>
                                </div>

                                <div class="flex items-center gap-2">
                                    <x-admin.button :href="route('admin.candidates.edit', $candidate)" variant="secondary" size="sm">
                                        <x-admin.icon name="pencil" class="size-3.5" />
                                        Edit
                                    </x-admin.button>

                                    <form action="{{ route('admin.candidates.destroy', $candidate) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus Paslon No. {{ $candidate->ballot_number }}? Aksi ini permanen.');">
                                        @csrf
                                        @method('DELETE')
                                        <x-admin.button type="submit" variant="danger" size="sm">
                                            <x-admin.icon name="trash" class="size-3.5" />
                                            Hapus
                                        </x-admin.button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

</div>
@endsection
