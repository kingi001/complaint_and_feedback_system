<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\{Builder, Model};
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany};

class Complaint extends Model
{
    use HasFactory;

    protected $fillable = [
        'reference_number',
        'is_anonymous',
        'role_type',
        'submitter_name',
        'submitter_email',
        'submitter_phone',
        'student_or_staff_id',
        'category',
        'department_id',
        'subject',
        'description',
        'incident_date',
        'status',
        'resolution_notes',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'is_anonymous' => 'boolean',
            'incident_date' => 'date',
            'resolved_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Complaint $complaint) {
            if (empty($complaint->reference_number)) {
                $year = now()->year;
                $prefix = "BMA-CMP-{$year}-";
                $letters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
                $digits = '0123456789';

                do {
                    $suffix = $letters[random_int(0, 25)]
                        . $letters[random_int(0, 25)]
                        . $digits[random_int(0, 9)]
                        . $digits[random_int(0, 9)];

                    $candidate = $prefix . $suffix;
                } while (static::where('reference_number', $candidate)->exists());

                $complaint->reference_number = $candidate;
            }

            if (empty($complaint->status)) {
                $complaint->status = 'submitted';
            }
        });
    }
    public function attachments(): HasMany
    {
        return $this->hasMany(ComplaintAttachment::class);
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

        if ($user->can('complaints.view-all') || (method_exists($user, 'canViewAllComplaints') && $user->canViewAllComplaints())) {
            return $query;
        }

        if (blank($user->department_id)) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where('department_id', (int) $user->department_id);
    }
}
