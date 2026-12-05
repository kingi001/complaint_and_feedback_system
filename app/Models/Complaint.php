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
        'department',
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
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if (! $user->is_active) {
            return $query->whereRaw('1=0');
        }
        // Super Admin and Administrator view complaints across all departments
        if ($user->canViewAllComplaints()) {
            return $query;
        }
        // Departmental officer sees only complaints routed to their department
        if (blank($user->department_id) && blank($user->department)) {
            return $query->whereRaw('1 = 0');
        }
        return $query->where(function (Builder $q) use ($user): void {
            if (filled($user->department_id)) {
                $q->where('department_id', $user->department_id);
            }

            if (filled($user->department)) {
                $method = filled($user->department_id) ? 'orWhere' : 'where';
                $q->{$method}('department', $user->department);
            }
        });
    }
}
