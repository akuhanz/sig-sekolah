@php
    $teks = [
        'npsn'      => 'NPSN (8 digit)',
        'nama'      => 'Nama Sekolah',
        'kecamatan' => 'Kecamatan',
        'telepon'   => 'Telepon',
    ];
    $pilihan = [
        'jenjang' => ['SD', 'SMP', 'SMA', 'SMK'],
        'status'  => ['Negeri', 'Swasta'],
    ];
    $cls = 'w-full border rounded px-3 py-2';
@endphp

<style>
    .form-sekolah {
        display: flex;
        flex-direction: row;
        gap: 24px;
        align-items: flex-start;
        background: #fff;
        padding: 24px;
        border-radius: 8px;
        box-shadow: 0 1px 3px rgba(0,0,0,.15);
    }
    .form-sekolah .kolom-kiri  { flex: 1 1 50%; min-width: 0; }
    .form-sekolah .kolom-kanan { flex: 1 1 50%; min-width: 0; }
    .form-sekolah .kolom-kiri > div,
    .form-sekolah .kolom-kanan > div { margin-bottom: 16px; }
    .form-sekolah input,
    .form-sekolah select,
    .form-sekolah textarea { width: 100%; box-sizing: border-box; }
    .form-sekolah .baris-koordinat { display: flex; gap: 16px; }
    .form-sekolah .baris-koordinat > div { flex: 1; }

    /* Tombol lokasi saya */
    .baris-lokasi {
        display: flex; align-items: center; gap: 12px;
        margin-bottom: 12px;
    }
    #btn-lokasi {
        padding: 8px 14px; border: none; border-radius: 4px;
        background: #059669; color: #fff; font-size: 14px;
        cursor: pointer; white-space: nowrap;
    }
    #btn-lokasi:hover { background: #047857; }
    #btn-lokasi:disabled { background: #9ca3af; cursor: wait; }
    #status-lokasi { font-size: 13px; color: #4b5563; }
    #status-lokasi.galat { color: #dc2626; }
    #status-lokasi.sukses { color: #059669; }

    @media (max-width: 700px) {
        .form-sekolah { flex-direction: column; }
        .form-sekolah .kolom-kiri,
        .form-sekolah .kolom-kanan { width: 100%; flex: none; }
    }
</style>

<div class="form-sekolah">

    {{-- KOLOM KIRI: data sekolah --}}
    <div class="kolom-kiri">
        @foreach ($teks as $name => $label)
        <div>
            <label for="{{ $name }}" class="block font-medium">{{ $label }}</label>
            <input type="text" id="{{ $name }}" name="{{ $name }}"
            value="{{ old($name, $sekolah->$name) }}"
            @readonly($name === 'npsn' && auth()->user()->isSekolah())
            class="{{ $cls }}">
            @error($name)
                <p class="text-red-600 text-sm">{{ $message }}</p>
            @enderror
        </div>
        @endforeach

        @foreach ($pilihan as $name => $opsi)
        <div>
            <label for="{{ $name }}" class="block font-medium">{{ ucfirst($name) }}</label>
            <select id="{{ $name }}" name="{{ $name }}" class="{{ $cls }}">
                <option value="">-- Pilih --</option>
                @foreach ($opsi as $o)
                    <option value="{{ $o }}" @selected(old($name, $sekolah->$name) === $o)>
                        {{ $o }}
                    </option>
                @endforeach
            </select>
            @error($name)
                <p class="text-red-600 text-sm">{{ $message }}</p>
            @enderror
        </div>
        @endforeach

        <div>
            <label for="alamat" class="block font-medium">Alamat</label>
            <textarea id="alamat" name="alamat" rows="3"
                      class="{{ $cls }}">{{ old('alamat', $sekolah->alamat) }}</textarea>
            @error('alamat')
                <p class="text-red-600 text-sm">{{ $message }}</p>
            @enderror
        </div>
    </div>

    {{-- KOLOM KANAN: peta dan koordinat --}}
    <div class="kolom-kanan">
        <p class="font-medium" style="margin-bottom: 8px;">
            Klik peta atau geser marker untuk menentukan lokasi sekolah
        </p>

        {{-- Tombol Gunakan lokasi saya --}}
        <div class="baris-lokasi">
            <button type="button" id="btn-lokasi">📍 Gunakan lokasi saya</button>
            <span id="status-lokasi"></span>
        </div>

        <div id="map-picker"
             style="height: 380px; width: 100%; position: relative; z-index: 0;"
             class="rounded border"></div>

        <div class="baris-koordinat" style="margin-top: 16px;">
            <div>
                <label for="latitude" class="block font-medium">Latitude</label>
                <input type="number" step="any" id="latitude" name="latitude"
                       value="{{ old('latitude', $sekolah->latitude) }}"
                       class="{{ $cls }}">
                @error('latitude')
                    <p class="text-red-600 text-sm">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="longitude" class="block font-medium">Longitude</label>
                <input type="number" step="any" id="longitude" name="longitude"
                       value="{{ old('longitude', $sekolah->longitude) }}"
                       class="{{ $cls }}">
                @error('longitude')
                    <p class="text-red-600 text-sm">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div style="display: flex; gap: 12px; margin-top: 16px;">
            <button type="submit" class="px-5 py-2 bg-blue-700 text-white rounded">
                Simpan
            </button>
            <a href="{{ auth()->user()->isDinas()
                ? route('dinas.sekolah.index')
                : route('dashboard') }}"
            class="px-5 py-2 bg-gray-300 rounded">Batal</a>
        </div>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const latInput = document.getElementById('latitude');
        const lngInput = document.getElementById('longitude');
        const sudahAda = latInput.value !== '' && lngInput.value !== '';
        const pusat = sudahAda
            ? [parseFloat(latInput.value), parseFloat(lngInput.value)]
            : [-3.3194, 114.5908]; // pusat Kota Banjarmasin

        const map = L.map('map-picker').setView(pusat, sudahAda ? 16 : 13);

        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
        }).addTo(map);

        const marker = L.marker(pusat, { draggable: true }).addTo(map);

        function isiKoordinat(lat, lng) {
            latInput.value = lat.toFixed(7);
            lngInput.value = lng.toFixed(7);
        }

        map.on('click', function (e) {
            marker.setLatLng(e.latlng);
            isiKoordinat(e.latlng.lat, e.latlng.lng);
        });

        marker.on('dragend', function () {
            const p = marker.getLatLng();
            isiKoordinat(p.lat, p.lng);
        });

        [latInput, lngInput].forEach(function (el) {
            el.addEventListener('change', function () {
                const lat = parseFloat(latInput.value);
                const lng = parseFloat(lngInput.value);
                if (!isNaN(lat) && !isNaN(lng)) {
                    marker.setLatLng([lat, lng]);
                    map.setView([lat, lng], 16);
                }
            });
        });

        // ===== Gunakan lokasi saya (Geolocation API) =====
        const btnLokasi = document.getElementById('btn-lokasi');
        const statusLokasi = document.getElementById('status-lokasi');
        let lingkaranAkurasi = null;

        function setStatus(teks, kelas) {
            statusLokasi.textContent = teks;
            statusLokasi.className = kelas || '';
        }

        btnLokasi.addEventListener('click', function () {
            if (!('geolocation' in navigator)) {
                setStatus('Browser tidak mendukung geolokasi.', 'galat');
                return;
            }

            btnLokasi.disabled = true;
            setStatus('Mencari lokasi Anda...');

            navigator.geolocation.getCurrentPosition(
                function (pos) {
                    const lat = pos.coords.latitude;
                    const lng = pos.coords.longitude;
                    const akurasi = Math.round(pos.coords.accuracy);

                    marker.setLatLng([lat, lng]);
                    isiKoordinat(lat, lng);
                    map.setView([lat, lng], 17);

                    // Lingkaran menunjukkan perkiraan akurasi lokasi
                    if (lingkaranAkurasi) map.removeLayer(lingkaranAkurasi);
                    lingkaranAkurasi = L.circle([lat, lng], {
                        radius: akurasi,
                        weight: 1,
                        color: '#059669',
                        fillOpacity: 0.12
                    }).addTo(map);

                    setStatus('Lokasi ditemukan (akurasi ± ' + akurasi + ' m).', 'sukses');
                    btnLokasi.disabled = false;
                },
                function (err) {
                    const pesan = {
                        1: 'Izin lokasi ditolak. Aktifkan izin lokasi pada browser.',
                        2: 'Lokasi tidak tersedia. Periksa GPS atau koneksi Anda.',
                        3: 'Waktu pencarian lokasi habis. Coba lagi.'
                    };
                    setStatus(pesan[err.code] || 'Gagal mendapatkan lokasi.', 'galat');
                    btnLokasi.disabled = false;
                },
                {
                    enableHighAccuracy: true,
                    timeout: 15000,
                    maximumAge: 0
                }
            );
        });

        // Hitung ulang ukuran peta setelah layout selesai
        setTimeout(function () { map.invalidateSize(); }, 200);
        window.addEventListener('load', function () { map.invalidateSize(); });
    });
</script>
@endpush