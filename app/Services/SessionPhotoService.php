<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\EkskulSession;
use App\Models\EkskulSessionPhoto;
use App\Models\User;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class SessionPhotoService
{
    public const MAKS_FOTO = 3;

    public function __construct(private AuditLogService $audit)
    {
    }

    /** @param UploadedFile[] $files */
    public function upload(EkskulSession $sesi, array $files, User $user): void
    {
        $tersimpan = [];

        try {
            DB::transaction(function () use ($sesi, $files, $user, &$tersimpan) {
                $s = EkskulSession::lockForUpdate()->findOrFail($sesi->getKey());
                $this->pastikanTidakTerkunci($s);

                if ($s->photos()->count() + count($files) > self::MAKS_FOTO) {
                    throw new DomainException('Maksimal '.self::MAKS_FOTO.' foto per pertemuan.');
                }

                foreach ($files as $file) {
                    $path = 'foto-kegiatan/'.$s->id.'/'.Str::uuid().'.jpg';
                    Storage::disk('local')->put($path, $this->perkecil($file));
                    $tersimpan[] = $path;

                    $foto = $s->photos()->create(['path' => $path, 'uploaded_by' => $user->id]);
                    $this->audit->record('create', $foto, null, ['session_id' => $s->id, 'path' => $path]);
                }
            });
        } catch (Throwable $e) {
            Storage::disk('local')->delete($tersimpan); // jangan sisakan file yatim
            throw $e;
        }
    }

    public function delete(EkskulSessionPhoto $foto): void
    {
        DB::transaction(function () use ($foto) {
            $this->pastikanTidakTerkunci(EkskulSession::findOrFail($foto->session_id));
            $this->audit->record('delete', $foto, ['session_id' => $foto->session_id, 'path' => $foto->path], null);
            $foto->delete();
        });

        Storage::disk('local')->delete($foto->path);
    }

    private function pastikanTidakTerkunci(EkskulSession $sesi): void
    {
        if (AcademicYear::findOrFail($sesi->academic_year_id)->is_locked) {
            throw new DomainException('Periode terkunci, foto tidak dapat diubah.');
        }
    }

    /** Kecilkan ke maksimal 1000px, perbaiki rotasi kamera HP, simpan sebagai JPG. */
    private function perkecil(UploadedFile $file): string
    {
        ini_set('memory_limit', '512M');

        $asal = @imagecreatefromstring($file->getContent());

        if (! $asal) {
            throw new DomainException('File foto rusak atau tidak bisa dibaca.');
        }

        $lebar = imagesx($asal);
        $tinggi = imagesy($asal);
        $skala = min(1, 1000 / max($lebar, $tinggi));
        $baruL = max(1, (int) round($lebar * $skala));
        $baruT = max(1, (int) round($tinggi * $skala));

        $hasil = imagecreatetruecolor($baruL, $baruT);
        imagefill($hasil, 0, 0, imagecolorallocate($hasil, 255, 255, 255));
        imagecopyresampled($hasil, $asal, 0, 0, 0, 0, $baruL, $baruT, $lebar, $tinggi);

        $exif = function_exists('exif_read_data') ? @exif_read_data($file->getRealPath()) : false;
        $sudut = match ($exif['Orientation'] ?? 1) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        if ($sudut !== 0) {
            $hasil = imagerotate($hasil, $sudut, 0);
        }

        ob_start();
        imagejpeg($hasil, null, 75);

        return ob_get_clean();
    }
}
