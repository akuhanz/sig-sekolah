<?php

namespace App\Observers;

use App\Models\ActivityLog;
use App\Models\Sekolah;
use Illuminate\Support\Facades\Auth;

class SekolahObserver
{
    public function created(Sekolah $sekolah): void
    {
        $this->catat('dibuat', $sekolah, null);
    }

    public function updated(Sekolah $sekolah): void
    {
        $diubah = collect($sekolah->getChanges())->except('updated_at');

        if ($diubah->isEmpty()) {
            return;
        }

        $perubahan = $diubah->mapWithKeys(fn ($baru, $kolom) => [
            $kolom => ['lama' => $sekolah->getOriginal($kolom), 'baru' => $baru],
        ])->all();

        $this->catat('diubah', $sekolah, $perubahan);
    }

    public function deleted(Sekolah $sekolah): void
    {
        $this->catat('dihapus', $sekolah, null);
    }

    private function catat(string $aksi, Sekolah $sekolah, ?array $perubahan): void
    {
        ActivityLog::create([
            'user_id' => Auth::id(),
            'aksi' => $aksi,
            'model' => 'Sekolah',
            'model_id' => $sekolah->id,
            'keterangan' => $sekolah->nama,
            'perubahan' => $perubahan,
        ]);
    }
}