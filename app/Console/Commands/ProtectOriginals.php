<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

#[Signature('eis:protect-originals')]
#[Description('Déplace les images d\'origine encore publiques vers l\'espace privé')]
class ProtectOriginals extends Command
{
    public function handle(): int
    {
        $moved = 0;
        $failed = 0;

        foreach (Media::where('disk', 'public')->lazyById() as $media) {
            $path = $media->getPathRelativeToRoot();
            $public = Storage::disk('public');
            $stream = $public->exists($path) ? $public->readStream($path) : null;

            // L'original public n'est supprimé qu'une fois la copie privée vérifiée.
            if (! $stream
                || ! Storage::disk('originals')->writeStream($path, $stream)
                || Storage::disk('originals')->size($path) !== $public->size($path)) {
                $this->error("Image {$media->id} : échec, original non déplacé.");
                $failed++;

                continue;
            }

            $media->disk = 'originals';
            $media->conversions_disk = 'public';
            $media->saveQuietly();
            $public->delete($path);
            $moved++;
        }

        $this->info("{$moved} image(s) protégée(s), {$failed} échec(s).");

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}
