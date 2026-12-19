<?php

namespace App\Ai\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

use App\Models\Complaint;

class LookupComplaintStatus implements Tool
{
    public function description(): Stringable|string
    {
        return 'Look up the public status of a Bandari Maritime Academy complaint using its reference number (format: BMA-CMP-YYYY-LLNN).';
    }

    public function handle(Request $request): Stringable|string
    {
        $reference = strtoupper(trim((string) $request['reference_number']));

        if ($reference === '') {
            return 'Please provide a valid complaint reference number (e.g. BMA-CMP-2026-AB12).';
        }

        $complaint = Complaint::query()
            ->with('departmentRelation:id,name')
            ->whereRaw('UPPER(reference_number) = ?', [$reference])
            ->first([
                'reference_number',
                'category',
                'department_id',
                'status',
                'subject',
                'resolution_notes',
                'created_at',
                'updated_at',
            ]);

        if (! $complaint) {
            return json_encode([
                'found' => false,
                'message' => "No complaint found matching reference {$reference}.",
            ]) ?: '{"found":false}';
        }

        // Only return safe, public-facing fields
        return json_encode([
            'found' => true,
            'reference_number' => $complaint->reference_number,
            'status' => $complaint->status,
            'category' => $complaint->category,
            'department' => $complaint->departmentRelation?->name ?? 'Assigned Office',
            'subject' => $complaint->subject,
            'submitted_on' => $complaint->created_at?->format('M d, Y, h:i A'),
            'last_updated' => $complaint->updated_at?->format('M d, Y, h:i A'),
            'official_resolution_note' => $complaint->resolution_notes ?: null,
        ]) ?: '{"found":true}';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'reference_number' => $schema->string()
                ->description('The complaint tracking reference code, e.g. BMA-CMP-2026-AB12')
                ->required(),
        ];
    }
}