<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Student extends Model
{
    use HasFactory;

    protected $fillable = [
        'school_class_id',
        'first_name',
        'last_name',
        'student_number',
        'photo_path',
        'date_of_birth',
        'notes',
        'created_by',
    ];

    protected $appends = ['full_name', 'photo_url'];

    protected function casts(): array
    {
        return ['date_of_birth' => 'date'];
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'school_class_id');
    }

    public function observations(): HasMany
    {
        return $this->hasMany(Observation::class);
    }

    public function getFullNameAttribute(): string
    {
        return trim($this->first_name.' '.$this->last_name);
    }

    public function getPhotoUrlAttribute(): ?string
    {
        return $this->photo_path ? '/storage/'.$this->photo_path : null;
    }

    public function scopeSearch($query, ?string $term)
    {
        if (! $term) {
            return $query;
        }

        $term = mb_strtolower(trim($term));
        $words = preg_split('/\s+/u', $term) ?: [];

        return $query->where(function ($q) use ($term, $words) {
            $q->whereRaw('LOWER(COALESCE(student_number, "")) LIKE ?', ['%'.$term.'%'])
                ->orWhere(function ($nameQuery) use ($words) {
                    foreach ($words as $word) {
                        $nameQuery->where(function ($wordQuery) use ($word) {
                            $wordQuery->whereRaw('LOWER(first_name) LIKE ?', ['%'.$word.'%'])
                                ->orWhereRaw('LOWER(last_name) LIKE ?', ['%'.$word.'%']);
                        });
                    }
                });
        });
    }
}
