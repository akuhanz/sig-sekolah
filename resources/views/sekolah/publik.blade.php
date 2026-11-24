@extends('layouts.app')
@section('title', $sekolah->nama)

@section('content')
@php $p = $sekolah->profil; @endphp

<a href="{{ url('/') }}" class="text-blue-700 text-sm">&larr; Kembali ke peta</a>
<h1 class="text-2xl font-bold mt-2">{{ $sekolah->nama }}</h1>
<p class="text-gray-600 mb-4">NPSN {{ $sekolah->npsn }}
    - {{ $sekolah->jenjang }} {{ $sekolah->status }}</p>

<div class="grid md:grid-cols-2 gap-6">
    <div class="bg-white rounded shadow p-6 space-y-2 text-sm">
        <p><strong>Alamat:</strong> {{ $sekolah->alamat }}, {{ $sekolah->kecamatan }}</p>
        <p><strong>Telepon:</strong> {{ $sekolah->telepon ?: '-' }}</p>
        <p><strong>Kepala Sekolah:</strong> {{ $p?->kepala_sekolah ?: '-' }}</p>
        <p><strong>Akreditasi:</strong> {{ $p?->akreditasi ?: '-' }}</p>
        <p><strong>Tahun Berdiri:</strong> {{ $p?->tahun_berdiri ?: '-' }}</p>
        <p><strong>Jumlah Siswa:</strong> {{ $p?->jumlah_siswa ?? '-' }}</p>
        <p><strong>Jumlah Guru:</strong> {{ $p?->jumlah_guru ?? '-' }}</p>
        <p><strong>Website:</strong>
            @if ($p?->website && \Illuminate\Support\Str::startsWith($p->website, ['http://', 'https://']))
                <a href="{{ $p->website }}" target="_blank" rel="noopener noreferrer"
                   class="text-blue-700">{{ $p->website }}</a>
            @else
                -
            @endif
        </p>
        @if ($p?->deskripsi)
            <div class="pt-2">
                <strong>Deskripsi:</strong>
                <p>{!! nl2br(e($p->deskripsi)) !!}</p>
            </div>
        @endif
    </div>

    <div>
        <div id="peta-mini" class="h-72 rounded border"></div>
        <p class="text-xs text-gray-500 mt-1">
            Koordinat: {{ $sekolah->latitude }}, {{ $sekolah->longitude }}
        </p>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const pos = [@json($sekolah->latitude), @json($sekolah->longitude)];
    const peta = L.map('peta-mini').setView(pos, 16);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
    }).addTo(peta);
    L.marker(pos).addTo(peta);
</script>
@endpush