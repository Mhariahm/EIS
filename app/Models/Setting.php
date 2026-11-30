<?php

namespace App\Models;

use App\Models\Concerns\HasProtectedImages;
use App\Models\Concerns\LogsChanges;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;

#[Fillable(['key', 'value'])]
class Setting extends Model implements HasMedia
{
    use HasProtectedImages, LogsChanges;

    public const GENERAL = 'general';

    public const LOGO = 'logo';

    protected function casts(): array
    {
        return ['value' => 'array'];
    }

    public static function imageCollections(): array
    {
        return [self::LOGO];
    }
}
