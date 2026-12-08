<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Support\Facades\Storage;

class Controller extends BaseController
{
    use AuthorizesRequests, ValidatesRequests;

    /** Simpan gambar publik (foto profil, foto tim, logo) ke public/uploads/{dir}. */
    protected function storePublicFile(UploadedFile $file, string $dir): string
    {
        return $file->store($dir, 'uploads');
    }

    protected function deletePublicFile(?string $path): void
    {
        if ($path) {
            Storage::disk('uploads')->delete($path);
        }
    }

    /** Simpan berkas privat (tugas, dokumen) ke storage/app/private/{dir}. */
    protected function storePrivateFile(UploadedFile $file, string $dir): string
    {
        return $file->store('private/'.$dir, 'local');
    }

    protected function deletePrivateFile(?string $path): void
    {
        if ($path) {
            Storage::disk('local')->delete($path);
        }
    }

    /** Nama berkas asli yang aman untuk disimpan & ditampilkan. */
    protected function cleanFileName(UploadedFile $file): string
    {
        $name = preg_replace('/[^\pL\pN\s\.\-_()]/u', '', $file->getClientOriginalName()) ?: 'berkas';

        return mb_substr($name, 0, 180);
    }
}
