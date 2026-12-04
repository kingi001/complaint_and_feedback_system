<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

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

                $latest = static::where('reference_number', 'like', "{$prefix}%")
                    ->orderByDesc('id')
                    ->value('reference_number');

                $nextSequence = 1;
                if ($latest && preg_match('/(\d+)$/', $latest, $matches)) {
                    $nextSequence = ((int) $matches[1]) + 1;
                }

                $complaint->reference_number = $prefix . str_pad((string) $nextSequence, 4, '0', STR_PAD_LEFT);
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
}
