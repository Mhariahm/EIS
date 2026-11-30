<?php

namespace App\Models;

use App\Enums\AdmissionItemType;
use App\Models\Concerns\LogsChanges;
use App\Models\Concerns\PublishesTranslations;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Translatable\HasTranslations;

#[Fillable(['campus_id', 'type', 'title', 'description', 'items', 'position', 'is_published'])]
class AdmissionItem extends Model
{
    use HasTranslations, LogsChanges, PublishesTranslations;

    /** @var array<int, string> */
    public array $translatable = ['title', 'description', 'items'];

    protected function casts(): array
    {
        return ['type' => AdmissionItemType::class, 'is_published' => 'boolean'];
    }

    public static function requiredTranslations(): array
    {
        return ['title'];
    }

    /** @return BelongsTo<Campus, $this> */
    public function campus(): BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }

    /**
     * Informations du campus et informations communes, jamais celles d'un autre campus.
     *
     * @param  Builder<AdmissionItem>  $query
     */
    #[Scope]
    protected function forCampus(Builder $query, ?Campus $campus): void
    {
        $query->where(fn (Builder $query) => $query
            ->whereNull('campus_id')
            ->when($campus, fn (Builder $query) => $query->orWhere('campus_id', $campus->getKey())));
    }
}
