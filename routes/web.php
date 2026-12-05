<?php
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Gate, Route, Storage};
use Symfony\Component\HttpFoundation\StreamedResponse;

use App\Models\{Complaint, ComplaintAttachment, Feedback};

Route::view('/', 'welcome')->name('home');
Route::middleware(['auth', 'verified'])->group(function () {
    Route::livewire('/admin/users', 'pages::admin.users.index')->middleware('permission:users.view')->name('admin.users');
    
    Route::livewire('/admin/roles', 'pages::admin.roles.index')->name('admin.roles')
    ->middleware('permission:roles.view');
    
    Route::livewire('/admin/departments', 'pages::admin.departments.index')
    ->middleware('can:users.manage')
    ->name('admin.departments');

    Route::livewire('/admin', 'pages::admin.dashboard')->name('admin.dashboard');
    Route::livewire('/admin/complaints', 'pages::admin.complaints')->name('admin.complaints');
    Route::get('/admin/attachments/{attachment}/download', function (ComplaintAttachment $attachment) {
    if (Gate::has('download-attachments')) {
        Gate::authorize('download-attachments');
    }
    $disk = Storage::disk('local');
    $path = $attachment->file_path;
    abort_unless($path && $disk->exists($path), 404);
    return $disk->download($path, $attachment->original_name ?? basename($path));
})->name('admin.attachments.download');

    Route::livewire('/admin/feedback', 'pages::admin.feedback')->name('admin.feedback');
    Route::livewire('/admin/reports', 'pages::admin.reports')->name('admin.reports');

    // -------------------------------------------------------
    Route::get('/admin/reports/export', function (Request $request): StreamedResponse {
        $type = $request->query('type', 'complaints') === 'feedback' ? 'feedback' : 'complaints';
        $from = $request->query('from');
        $to = $request->query('to');
        $status = $request->query('status');
        $category = $request->query('category');
        $rating = $request->query('rating');

        $filename = sprintf(
            'bma-%s-report-%s.csv',
            $type,
            now()->format('Y-m-d-His')
        );

        return response()->streamDownload(function () use ($type, $from, $to, $status, $category, $rating): void {
            $handle = fopen('php://output', 'w');

            // UTF-8 BOM so Microsoft Excel opens special characters properly
            fwrite($handle, "\xEF\xBB\xBF");

            if ($type === 'feedback') {
                fputcsv($handle, [
                    'Reference Number',
                    'Submitted At',
                    'Status',
                    'Feedback Type',
                    'Rating (1-5)',
                    'Department',
                    'Subject',
                    'Message',
                    'Anonymous',
                    'Role',
                    'Submitter Name',
                    'Submitter Email',
                    'Admin Notes',
                ]);

                $query = Feedback::query()
                    ->select([
                        'id',
                        'reference_number',
                        'created_at',
                        'status',
                        'feedback_type',
                        'rating',
                        'department',
                        'subject',
                        'message',
                        'is_anonymous',
                        'role_type',
                        'submitter_name',
                        'submitter_email',
                        'admin_notes',
                    ])
                    ->when($from, fn ($q) => $q->whereDate('created_at', '>=', $from))
                    ->when($to, fn ($q) => $q->whereDate('created_at', '<=', $to))
                    ->when($status, fn ($q) => $q->where('status', $status))
                    ->when($category, fn ($q) => $q->where('feedback_type', $category))
                    ->when($rating, fn ($q) => $q->where('rating', (int) $rating))
                    ->orderBy('id');

                $query->chunkById(200, function ($rows) use ($handle): void {
                    foreach ($rows as $row) {
                        fputcsv($handle, [
                            $row->reference_number,
                            optional($row->created_at)->format('Y-m-d H:i:s'),
                            $row->status,
                            $row->feedback_type,
                            $row->rating ?? '',
                            $row->department ?? '',
                            $row->subject ?? '',
                            $row->message,
                            $row->is_anonymous ? 'Yes' : 'No',
                            $row->role_type ?? '',
                            $row->is_anonymous ? 'Anonymous' : ($row->submitter_name ?? ''),
                            $row->is_anonymous ? '' : ($row->submitter_email ?? ''),
                            $row->admin_notes ?? '',
                        ]);
                    }
                });
            } else {
                fputcsv($handle, [
                    'Reference Number',
                    'Submitted At',
                    'Status',
                    'Category',
                    'Department',
                    'Incident Date',
                    'Subject',
                    'Description',
                    'Anonymous',
                    'Role',
                    'Submitter Name',
                    'Submitter Email',
                    'Submitter Phone',
                    'Student / Staff ID',
                    'Resolution Notes',
                    'Resolved At',
                ]);

                $query = Complaint::query()
                    ->select([
                        'id',
                        'reference_number',
                        'created_at',
                        'status',
                        'category',
                        'department',
                        'incident_date',
                        'subject',
                        'description',
                        'is_anonymous',
                        'role_type',
                        'submitter_name',
                        'submitter_email',
                        'submitter_phone',
                        'student_or_staff_id',
                        'resolution_notes',
                        'resolved_at',
                    ])
                    ->when($from, fn ($q) => $q->whereDate('created_at', '>=', $from))
                    ->when($to, fn ($q) => $q->whereDate('created_at', '<=', $to))
                    ->when($status, fn ($q) => $q->where('status', $status))
                    ->when($category, fn ($q) => $q->where('category', $category))
                    ->orderBy('id');

                $query->chunkById(200, function ($rows) use ($handle): void {
                    foreach ($rows as $row) {
                        fputcsv($handle, [
                            $row->reference_number,
                            optional($row->created_at)->format('Y-m-d H:i:s'),
                            $row->status,
                            $row->category,
                            $row->department ?? '',
                            optional($row->incident_date)->format('Y-m-d') ?? '',
                            $row->subject,
                            $row->description,
                            $row->is_anonymous ? 'Yes' : 'No',
                            $row->role_type ?? '',
                            $row->is_anonymous ? 'Anonymous' : ($row->submitter_name ?? ''),
                            $row->is_anonymous ? '' : ($row->submitter_email ?? ''),
                            $row->is_anonymous ? '' : ($row->submitter_phone ?? ''),
                            $row->is_anonymous ? '' : ($row->student_or_staff_id ?? ''),
                            $row->resolution_notes ?? '',
                            optional($row->resolved_at)->format('Y-m-d H:i:s') ?? '',
                        ]);
                    }
                });
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    })->name('admin.reports.export');

    //--------------------------------------------------------
    Route::view('dashboard', 'dashboard')->name('dashboard');
});

Route::livewire('/complaints/create', 'pages::complaints.create')
    ->name('complaints.create');

Route::livewire('/complaints/track', 'pages::complaints.track')
    ->name('complaints.track');

Route::livewire('/feedback/create', 'pages::feedback.create')
    ->name('feedback.create');

require __DIR__.'/settings.php';