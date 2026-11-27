<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SchoolClass extends Model
{
    use HasFactory;

    protected $table = 'school_classes';

    protected $fillable = [
        'name',
        'level',
        'section',
        'school_year',
        'notes',
    ];

    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    protected static function booted(): void
    {
        static::deleting(function (SchoolClass $class) {
            // Keep students (and their observation history) when a class is removed.
            $class->students()->update(['school_class_id' => null]);
        });
    }
}
