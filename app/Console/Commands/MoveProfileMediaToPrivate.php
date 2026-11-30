<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class MoveProfileMediaToPrivate extends Command
{
    protected $signature = 'media:move-profile-to-private';
    protected $description = 'Kopē esošos profila avatarus un vākus uz private disku.';

    public function handle(): int
    {
        $copied = 0;
        $skipped = 0;
        $missing = 0;

        foreach (['avatars', 'covers'] as $directory) {
            foreach (Storage::disk('public')->files($directory) as $path) {
                if (Storage::disk('private')->exists($path)) {
                    $skipped++;
                    continue;
                }
                if (! Storage::disk('public')->exists($path)) {
                    $missing++;
                    continue;
                }
                $stream = Storage::disk('public')->readStream($path);
                if ($stream === false || ! Storage::disk('private')->writeStream($path, $stream)) {
                    $missing++;
                    continue;
                }
                if (is_resource($stream)) {
                    fclose($stream);
                }
                $copied++;
            }
        }

        $this->table(
            ['Pārkopēti', 'Jau private', 'Neizdevās'],
            [[$copied, $skipped, $missing]],
        );

        return self::SUCCESS;
    }
}
