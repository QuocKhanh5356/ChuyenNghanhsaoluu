<?php

namespace App\Models;

use App\Support\TraVinhArea;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'category_id',
    'name',
    'address',
    'description',
    'latitude',
    'longitude',
])]
class Place extends Model
{
    protected $table = 'dia_diem';

    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'is_public' => 'boolean',
            'reviewed_at' => 'datetime',
            'thong_tin_bo_sung' => 'array',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function images(): HasMany
    {
        return $this->hasMany(PlaceImage::class)->orderBy('sort_order')->orderBy('id');
    }

    public function moderationLogs(): HasMany
    {
        return $this->hasMany(ModerationLog::class)->orderByDesc('id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(PlaceReview::class);
    }

    #[Scope]
    protected function publiclyVisible(Builder $query): void
    {
        TraVinhArea::constrain($query);
        $query
            ->where('dia_diem.status', 'approved')
            ->where('dia_diem.is_public', true)
            ->whereNull('dia_diem.deleted_at');
    }
}
