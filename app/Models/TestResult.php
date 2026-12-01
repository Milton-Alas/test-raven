<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TestResult extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * Criterio de aptitud definido por el psicólogo encargado (C1):
     * percentil 50 o superior → APTO; por debajo → NO APTO.
     */
    public const APTO_DESDE_PERCENTIL = 50;

    protected $fillable = [
        'test_session_id',
        'candidate_id',
        'career_id',
        'series_a_score',
        'series_b_score',
        'series_c_score',
        'series_d_score',
        'series_e_score',
        'total_score',
        'percentile',
        'diagnostic_range',
        'diagnostic_label',
        'norm_group',
        'is_valid',
        'validity_notes',
        'score_distribution',
        'total_time_seconds',
        'average_time_per_question',
        'calculated_at',
        'calculated_by',
    ];

    protected function casts(): array
    {
        return [
            'is_valid' => 'boolean',
            'score_distribution' => 'array',
            'calculated_at' => 'datetime',
        ];
    }

    // Relaciones
    public function testSession()
    {
        return $this->belongsTo(TestSession::class);
    }

    public function candidate()
    {
        return $this->belongsTo(Candidate::class);
    }

    /**
     * Carrera aplicada al momento de calcular el resultado (snapshot).
     */
    public function career()
    {
        return $this->belongsTo(Career::class);
    }

    public function calculatedBy()
    {
        return $this->belongsTo(User::class, 'calculated_by');
    }

    // Accessors
    public function getDiagnosticRangeRomanAttribute(): string
    {
        $romans = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V'];
        return $romans[$this->diagnostic_range] ?? '';
    }

    public function getTotalTimeFormattedAttribute(): string
    {
        $minutes = floor($this->total_time_seconds / 60);
        $seconds = $this->total_time_seconds % 60;
        return sprintf('%d:%02d', $minutes, $seconds);
    }

    /**
     * Carrera del resultado. Se usa el snapshot guardado al calcular y, para
     * resultados anteriores a ese campo, la carrera actual del aspirante.
     */
    public function getCareerNameAttribute(): ?string
    {
        return $this->career?->name ?? $this->candidate?->career?->name;
    }

    /**
     * Condición del aspirante según el criterio del psicólogo (C1).
     *
     * Devuelve `null` cuando el baremo no arrojó percentil (edad o puntaje sin
     * registro), porque en ese caso no hay base para clasificar al aspirante.
     */
    public function getIsAptoAttribute(): ?bool
    {
        if ($this->percentile === null) {
            return null;
        }

        return $this->percentile >= self::APTO_DESDE_PERCENTIL;
    }

    public function getAptoLabelAttribute(): string
    {
        return match ($this->is_apto) {
            true => 'APTO',
            false => 'NO APTO',
            null => 'SIN CLASIFICAR',
        };
    }

    // Scopes
    public function scopeValid($query)
    {
        return $query->where('is_valid', true);
    }

    public function scopeInvalid($query)
    {
        return $query->where('is_valid', false);
    }

    public function scopeByDiagnosticRange($query, int $range)
    {
        return $query->where('diagnostic_range', $range);
    }

    public function scopeByPercentileRange($query, int $min, int $max)
    {
        return $query->whereBetween('percentile', [$min, $max]);
    }
}
