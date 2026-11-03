@extends('layouts.admin')

@section('breadcrumb', 'Pendaftaran Pasangan Calon')

@section('content')
<div class="max-w-3xl space-y-6">

    <x-admin.page-header
        eyebrow="Kontestasi"
        title="Daftarkan Pasangan Calon Baru"
        subtitle="Lengkapi berkas pendaftaran pasangan Calon Bupati dan Wakil Bupati Kabupaten Bogor.">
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
                Terdapat kesalahan pengisian formulir:
            </p>
            <ul class="mt-1.5 list-inside list-disc space-y-0.5 text-[12.5px] text-rose-700">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('admin.candidates.store') }}" method="POST" enctype="multipart/form-data" class="space-y-5">
        @csrf

        <x-admin.card title="Data Kontestasi" subtitle="Identitas paslon dan status pencalonan.">
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
                <x-admin.field name="ballot_number" label="Nomor Urut Paslon" required>
                    <x-admin.input type="number" id="ballot_number" name="ballot_number" min="1" value="{{ old('ballot_number', $suggestedNumber) }}" required />
                </x-admin.field>

                <div class="sm:col-span-2">
                    <p class="block text-[13px] font-medium text-stone-700">Status Paslon</p>
                    <label for="is_active" class="mt-2 flex h-11 cursor-pointer items-center gap-2.5 rounded-lg border border-stone-200 bg-white px-3.5 shadow-admin-xs">
                        <input type="checkbox" id="is_active" name="is_active" value="1" {{ old('is_active', true) ? 'checked' : '' }} class="size-4 rounded border-stone-300 accent-brand-800 focus:ring-brand-600">
                        <span class="text-[13px] text-stone-700">Aktif dalam Kontestasi Pemilihan</span>
                    </label>
                </div>
            </div>
        </x-admin.card>

        <x-admin.card title="Profil Pasangan Calon" subtitle="Nama resmi, berkas dukungan, dan foto resmi.">
            <div class="space-y-5">
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <x-admin.field name="bupati_name" label="Nama Calon Bupati" required>
                        <x-admin.input id="bupati_name" name="bupati_name" value="{{ old('bupati_name') }}" placeholder="Contoh: H. Rudy Susmanto, S.Si." required />
                    </x-admin.field>

                    <x-admin.field name="vice_bupati_name" label="Nama Calon Wakil Bupati" required>
                        <x-admin.input id="vice_bupati_name" name="vice_bupati_name" value="{{ old('vice_bupati_name') }}" placeholder="Contoh: Ade Ruhandi, S.E. (Jaro Ade)" required />
                    </x-admin.field>
                </div>

                <x-admin.field name="photo" label="Foto Resmi Pasangan Calon" hint="Maks. 2MB, format JPG, PNG, WEBP.">
                    <input type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp"
                           class="w-full cursor-pointer rounded-lg border border-stone-200 bg-white text-[12.5px] text-stone-500 shadow-admin-xs file:mr-3 file:cursor-pointer file:rounded-md file:border-0 file:bg-brand-800 file:px-3.5 file:py-2.5 file:text-[12.5px] file:font-medium file:text-white hover:file:bg-brand-700">
                </x-admin.field>

                <x-admin.field name="party_endorsements" label="Partai Politik Pengusung / Koalisi">
                    <x-admin.input id="party_endorsements" name="party_endorsements" value="{{ old('party_endorsements') }}" placeholder="Contoh: Gerindra, Golkar, PPP, PAN, Demokrat, PKS..." />
                </x-admin.field>

                <x-admin.field name="vision" label="Visi Pasangan Calon" required>
                    <x-admin.textarea id="vision" name="vision" rows="3" required placeholder="Tuliskan visi kepemimpinan...">{{ old('vision') }}</x-admin.textarea>
                </x-admin.field>

                <x-admin.field name="mission" label="Misi Pasangan Calon" required>
                    <x-admin.textarea id="mission" name="mission" rows="4" required placeholder="Tuliskan butir-butir misi pasangan calon...">{{ old('mission') }}</x-admin.textarea>
                </x-admin.field>
            </div>
        </x-admin.card>

        <div class="flex items-center justify-end gap-2.5 border-t border-stone-200 pt-4">
            <x-admin.button :href="route('admin.candidates.index')" variant="secondary">
                Batal
            </x-admin.button>
            <x-admin.button type="submit">
                <x-admin.icon name="check" class="size-4" />
                Daftarkan Paslon
            </x-admin.button>
        </div>
    </form>

</div>
@endsection
