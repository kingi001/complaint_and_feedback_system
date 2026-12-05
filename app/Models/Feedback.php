<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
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
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }
}
