<?php

namespace App\Http\Controllers;

use App\Models\VehicleDocument;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Menyajikan berkas dokumen kendaraan yang bersifat privat.
 *
 * Berkas STNK/pajak/KIR disimpan pada disk "local" (di luar public/),
 * sehingga hanya dapat diunduh lewat route ini setelah melewati
 * pemeriksaan izin (Policy VehicleDocument). Hal ini mencegah berkas
 * sensitif diakses langsung lewat URL publik.
 */
class VehicleDocumentController extends Controller
{
    public function download(VehicleDocument $document): StreamedResponse
    {
        Gate::authorize('view', $document);

        $disk = Storage::disk('local');

        abort_unless($document->file_path && $disk->exists($document->file_path), 404, 'Berkas dokumen tidak ditemukan.');

        $extension = pathinfo($document->file_path, PATHINFO_EXTENSION) ?: 'bin';
        $filename = sprintf(
            '%s-%s.%s',
            str($document->typeLabel())->slug('-'),
            str($document->vehicle?->unit_code ?? 'unit')->slug('-'),
            $extension
        );

        return $disk->download($document->file_path, $filename);
    }
}
