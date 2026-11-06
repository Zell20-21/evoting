@extends('layouts.admin')

@section('breadcrumb', 'Edit Pasangan Calon')

@section('content')
<div class="max-w-3xl space-y-6">

    <x-admin.page-header
        eyebrow="Kontestasi"
        title="Edit Paslon No. {{ $candidate->ballot_number }}"
        subtitle="Perbarui informasi pasangan calon {{ $candidate->bupati_name }} & {{ $candidate->vice_bupati_name }}.">
        <x-slot:actions>
            <x-admin.button :href="route('admin.candidates.index')" variant="secondary" size="sm">
                <x-admin.icon name="arrow-left" class="size-4" />
                Kembali
            </x-admin.button>
        </x-slot:actions>
    </x-admin.page-header>

    @if($errors->any())
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-rose-800" role="alert">
            <p class="flex items-center gap-2 text-[13px] font-semibold">
                <x-admin.icon name="alert" class="size-[18px] text-rose-600" />
                Terdapat kesalahan validasi formulir:
            </p>
            <ul class="mt-1.5 list-inside list-disc space-y-0.5 text-[12.5px] text-rose-700">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('admin.candidates.update', $candidate) }}" method="POST" enctype="multipart/form-data" class="space-y-5">
        @csrf
        @method('PUT')

        <x-admin.card title="Data Kontestasi" subtitle="Identitas paslon dan status pencalonan.">
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
                <x-admin.field name="ballot_number" label="Nomor Urut Paslon" required>
                    <x-admin.input type="number" id="ballot_number" name="ballot_number" min="1" value="{{ old('ballot_number', $candidate->ballot_number) }}" required />
                </x-admin.field>

                <div class="sm:col-span-2">
                    <p class="block text-[13px] font-medium text-stone-700">Status Paslon</p>
                    <label for="is_active" class="mt-2 flex h-11 cursor-pointer items-center gap-2.5 rounded-lg border border-stone-200 bg-white px-3.5 shadow-admin-xs">
                        <input type="checkbox" id="is_active" name="is_active" value="1" {{ old('is_active', $candidate->is_active) ? 'checked' : '' }} class="size-4 rounded border-stone-300 accent-brand-800 focus:ring-brand-600">
                        <span class="text-[13px] text-stone-700">Aktif dalam Kontestasi Pemilihan</span>
                    </label>
                </div>
            </div>
        </x-admin.card>

        <x-admin.card title="Profil Pasangan Calon" subtitle="Nama resmi, berkas dukungan, dan foto resmi.">
            <div class="space-y-5">
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <x-admin.field name="bupati_name" label="Nama Calon Kepala Desa" required>
                        <x-admin.input id="bupati_name" name="bupati_name" value="{{ old('bupati_name', $candidate->bupati_name) }}" required />
                    </x-admin.field>

                    <x-admin.field name="vice_bupati_name" label="Nama Calon Wakil Kepala Desa" required>
                        <x-admin.input id="vice_bupati_name" name="vice_bupati_name" value="{{ old('vice_bupati_name', $candidate->vice_bupati_name) }}" required />
                    </x-admin.field>
                </div>

                <x-admin.field name="photo" label="Foto Resmi Pasangan Calon" hint="Maks. 2MB, kosongkan jika tidak diubah.">
                    <div class="flex items-center gap-4">
                        <div class="h-20 w-16 shrink-0 overflow-hidden rounded-lg border border-stone-200 bg-stone-100">
                            <img src="{{ $candidate->photo_url }}" alt="{{ $candidate->bupati_name }}" class="size-full object-cover">
                        </div>
                        <input type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp"
                               class="w-full cursor-pointer rounded-lg border border-stone-200 bg-white text-[12.5px] text-stone-500 shadow-admin-xs file:mr-3 file:cursor-pointer file:rounded-md file:border-0 file:bg-brand-800 file:px-3.5 file:py-2.5 file:text-[12.5px] file:font-medium file:text-white hover:file:bg-brand-700">
                    </div>
                </x-admin.field>

                <x-admin.field name="party_endorsements" label="Partai Politik Pengusung / Koalisi">
                    <x-admin.input id="party_endorsements" name="party_endorsements" value="{{ old('party_endorsements', $candidate->party_endorsements) }}" />
                </x-admin.field>

                <x-admin.field name="vision" label="Visi Pasangan Calon" required>
                    <x-admin.textarea id="vision" name="vision" rows="3" required>{{ old('vision', $candidate->vision) }}</x-admin.textarea>
                </x-admin.field>

                <x-admin.field name="mission" label="Misi Pasangan Calon" required>
                    <x-admin.textarea id="mission" name="mission" rows="4" required>{{ old('mission', $candidate->mission) }}</x-admin.textarea>
                </x-admin.field>
            </div>
        </x-admin.card>

        <div class="flex items-center justify-end gap-2.5 border-t border-stone-200 pt-4">
            <x-admin.button :href="route('admin.candidates.index')" variant="secondary">
                Batal
            </x-admin.button>
            <x-admin.button type="submit">
                <x-admin.icon name="check" class="size-4" />
                Perbarui Paslon
            </x-admin.button>
        </div>
    </form>

</div>
@endsection
