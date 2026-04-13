<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Student extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'department',
        'photo_path',
        'student_id',
        'is_active',
        'is_deleted',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_deleted' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope('not_deleted', function (Builder $builder): void {
            $builder->where('is_deleted', false);
        });

        static::creating(function (Student $student) {
            if (! $student->student_id) {
                $student->student_id = self::generateUniqueStudentId();
            }
        });
    }

    public static function generateUniqueStudentId(): string
    {
        $year = date('Y');
        $count = self::withoutGlobalScopes()->whereYear('created_at', $year)->count() + 1;

        return 'STD-' . $year . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);
    }

    public function getPhotoUrlAttribute(): ?string
    {
        return $this->photo_path ? asset('storage/' . $this->photo_path) : null;
    }

    public function getPhotoDataUriAttribute(): ?string
    {
        if (! $this->photo_path || ! file_exists(storage_path('app/public/' . $this->photo_path))) {
            return null;
        }

        $filePath = storage_path('app/public/' . $this->photo_path);
        $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));

        if (! in_array($extension, ['jpg', 'jpeg'], true)) {
            // Dompdf PNG/GIF paths require GD on this server, so only embed JPEG.
            return null;
        }

        $imageData = base64_encode(file_get_contents($filePath));

        return "data:image/jpeg;base64,{$imageData}";
    }

    public function issues(): HasMany
    {
        return $this->hasMany(BookIssue::class);
    }
}
