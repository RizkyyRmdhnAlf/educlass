<?php

namespace App\Support;

use App\Models\Attachment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/** Berkas disimpan di disk privat dengan nama acak; nama asli hanya dipakai saat diunduh. */
class Uploads
{
    public static function rules(): array
    {
        return ['file', 'max:'.(static::limitMb() * 1024), 'extensions:'.static::types(), 'mimes:'.static::types()];
    }

    public static function types(): string
    {
        // Jenis yang bisa dieksekusi browser/server tidak pernah diizinkan walau ditulis admin.
        $blocked = ['php', 'phtml', 'phar', 'html', 'htm', 'svg', 'js', 'exe', 'bat', 'cmd', 'sh', 'xml'];
        $types = array_filter(array_map('trim', explode(',', strtolower((string) Settings::get('upload_types')))));

        return implode(',', array_diff($types, $blocked));
    }

    /** Batas efektif: yang terkecil antara pengaturan sekolah dan batas PHP di server. */
    public static function limitMb(): int
    {
        return max(1, min(Settings::int('upload_max_mb'), static::serverLimitMb()));
    }

    public static function serverLimitMb(): int
    {
        return (int) floor(UploadedFile::getMaxFilesize() / 1048576);
    }

    public static function attach(Model $owner, UploadedFile $file, ?int $userId): Attachment
    {
        return $owner->attachments()->create([
            'path' => static::store($file, 'lampiran/'.now()->format('Y/m')),
            'name' => static::cleanName($file->getClientOriginalName()),
            'mime' => $file->getMimeType(),
            'size' => $file->getSize(),
            'uploaded_by' => $userId,
        ]);
    }

    /** Gagal menyimpan = lempar galat, supaya unggahan tidak pernah dianggap berhasil. */
    public static function store(UploadedFile $file, string $dir): string
    {
        $path = Storage::disk('local')->putFileAs($dir, $file, Str::random(40).'.'.strtolower($file->getClientOriginalExtension()));

        if ($path === false || Storage::disk('local')->size($path) !== $file->getSize()) {
            throw new RuntimeException('Berkas gagal disimpan di penyimpanan server.');
        }

        return $path;
    }

    public static function cleanName(string $name): string
    {
        $name = preg_replace('/[\x00-\x1F\x7F\/\\\\:*?"<>|]+/u', '_', $name) ?: 'berkas';

        return mb_substr($name, -180);
    }

    public static function delete(Attachment $attachment): void
    {
        $path = $attachment->path;
        $attachment->delete();
        Storage::disk('local')->delete($path);
    }
}
