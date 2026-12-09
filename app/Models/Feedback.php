<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\{Builder, Model};
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Feedback extends Model
{
    use HasFactory;

    protected $table = 'feedback';

    protected $fillable = [
        'reference_number',
        'is_anonymous',
        'role_type',
        'submitter_name',
        'submitter_email',
        'feedback_type',
        'department',
        'department_id',
        'rating',
        'subject',
        'message',
        'status',
        'admin_notes',
    ];

    protected function casts(): array
    {
        return [
            'is_anonymous' => 'boolean',
            'rating' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Feedback $feedback) {
            if (empty($feedback->reference_number)) {
                $year = now()->year;
                $prefix = "BMA-FBK-{$year}-";

                $latest = static::where('reference_number', 'like', "{$prefix}%")
                    ->orderByDesc('id')
                    ->value('reference_number');

                $nextSequence = 1;
                if ($latest && preg_match('/(\d+)$/', $latest, $matches)) {
                    $nextSequence = ((int) $matches[1]) + 1;
                }

                $feedback->reference_number = $prefix . str_pad((string) $nextSequence, 4, '0', STR_PAD_LEFT);
            }

            if (empty($feedback->status)) {
                $feedback->status = 'new';
            }
        });
    }
    public function departmentRelation(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_id');
    }
    public function scopeVisibleTo(Builder $query, ?User $user): Builder
    {
        if (! $user) {
            return $query->whereRaw('1 = 0');
        }

        if ($user->can('feedback.view-all')) {
            return $query;
        }

        $deptId = $user->department_id;
        $deptName = $user->departmentRelation?->name ?? $user->department;

        if (! $deptId && blank($deptName)) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(function (Builder $q) use ($deptId, $deptName) {
            if ($deptId) {
                $q->where('department_id', $deptId);
            }

            if (filled($deptName)) {
                $method = $deptId ? 'orWhere' : 'where';
                $q->{$method}('department', $deptName);
            }
        });
    }
}
