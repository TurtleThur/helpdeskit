<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    /** Memindahkan lampiran lama dari folder publik ke storage/app/private. */
    public function up(): void
    {
        $private = Storage::disk('local');

        foreach (DB::table('attachments')->pluck('path') as $path) {
            foreach (['uploads', 'public'] as $disk) {
                $source = Storage::disk($disk);
                if (! $source->exists($path)) {
                    continue;
                }
                if (! $private->exists($path)) {
                    $private->writeStream($path, $source->readStream($path));
                }
                // Hapus sumber hanya setelah salinannya utuh.
                if ($private->exists($path) && $private->size($path) === $source->size($path)) {
                    $source->delete($path);
                }
            }
        }
    }

    public function down(): void
    {
        // Berkas tetap di disk privat; route lampiran tetap dapat membacanya.
    }
};
