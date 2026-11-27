<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Observation extends Model
{
    use HasFactory;

    public const CATEGORIES = [
        'Comportement',
        'Discipline',
        'Travail en classe',
        'Participation',
        'Respect des règles',
        'Retard',
        'Absence',
        'Progrès',
        'Observation générale',
    ];

    protected $fillable = [
        'student_id',
        'category',
        'description',
        'teacher_name',
        'observation_date',
        'created_by',
    ];

    protected function casts(): array
    {
        return ['observation_date' => 'date'];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
