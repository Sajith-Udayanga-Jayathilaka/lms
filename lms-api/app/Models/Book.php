<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Book extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'author',
        'isbn',
        'published_year',
        'quantity',
        'is_active',
        'is_deleted',
    ];

    protected $casts = [
        'published_year' => 'integer',
        'quantity' => 'integer',
        'is_active' => 'boolean',
        'is_deleted' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope('not_deleted', function (Builder $builder): void {
            $builder->where('is_deleted', false);
        });
    }

    /**
     * Get all copies of this book
     */
    public function copies(): HasMany
    {
        return $this->hasMany(BookCopy::class);
    }
}
