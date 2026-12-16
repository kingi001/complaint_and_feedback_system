<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Gate, Route, Storage};
use Symfony\Component\HttpFoundation\StreamedResponse;

use App\Models\{Complaint, ComplaintAttachment, Feedback};
/*
|--------------------------------------------------------------------------
| Public Portal Routes
|--------------------------------------------------------------------------
*/

Route::view('/', 'welcome')->name('home');
/*
|--------------------------------------------------------------------------
| Public Complaints & Feedback Routes
|--------------------------------------------------------------------------
*/

Route::prefix('complaints')->name('complaints.')->group(function () {
    Route::livewire('/create', 'pages::complaints.create')->name('create');
    Route::livewire('/track', 'pages::complaints.track')->name('track');
});

Route::prefix('feedback')->name('feedback.')->group(function () {
    Route::livewire('/create', 'pages::feedback.create')->name('create');
});

/*
|--------------------------------------------------------------------------
| Authenticated Admin & User Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'verified'])->group(function () {

    Route::view('/dashboard', 'dashboard')->name('dashboard');

    Route::prefix('admin')->name('admin.')->group(function () {
        // Overview
        Route::livewire('/', 'pages::admin.dashboard')
            ->middleware('permission:dashboard.view')
            ->name('dashboard');

        // Access Control & Organization
        Route::livewire('/users', 'pages::admin.users.index')
            ->middleware('permission:users.view')
            ->name('users');

        Route::livewire('/roles', 'pages::admin.roles.index')
            ->middleware('permission:roles.view')
            ->name('roles');

        Route::livewire('/departments', 'pages::admin.departments.index')
            ->middleware('permission:department.view')
            ->name('departments');

        //Scheduled Tasks
        Route::livewire('/cron', 'pages::admin.complaintschedule')
            ->middleware('can:"schedule.view')
            ->name('schedules');

        // Complaints & Attachments
        Route::livewire('/complaints', 'pages::admin.complaints')
            ->middleware('permission:complaints.view')
            ->name('complaints');

        Route::get('/attachments/{attachment}/download', function (ComplaintAttachment $attachment) {
            Gate::authorize('download-attachments', $attachment);

            $disk = Storage::disk('local');
            $path = $attachment->file_path;

            abort_unless(filled($path) && $disk->exists($path), 404);

            $downloadName = basename($attachment->original_name ?: $path);

            return response()->download($disk->path($path), $downloadName);
        })
            ->middleware('auth')
            ->name('attachments.download');

        // Feedback
        Route::livewire('/feedback', 'pages::admin.feedback')
            ->middleware('permission:feedback.view')
            ->name('feedback');

        // Reports & Exports
        Route::livewire('/reports', 'pages::admin.reports')
            ->middleware('permission:reports.view')
            ->name('reports');

        Route::get('/reports/export', function (Request $request): StreamedResponse {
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

                    Feedback::query()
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
                        ->when($from, fn($q) => $q->whereDate('created_at', '>=', $from))
                        ->when($to, fn($q) => $q->whereDate('created_at', '<=', $to))
                        ->when($status, fn($q) => $q->where('status', $status))
                        ->when($category, fn($q) => $q->where('feedback_type', $category))
                        ->when($rating, fn($q) => $q->where('rating', (int) $rating))
                        ->orderBy('id')
                        ->chunkById(200, function ($rows) use ($handle): void {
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

                    Complaint::query()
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
                        ->when($from, fn($q) => $q->whereDate('created_at', '>=', $from))
                        ->when($to, fn($q) => $q->whereDate('created_at', '<=', $to))
                        ->when($status, fn($q) => $q->where('status', $status))
                        ->when($category, fn($q) => $q->where('category', $category))
                        ->orderBy('id')
                        ->chunkById(200, function ($rows) use ($handle): void {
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
        })
            ->middleware('permission:reports.export')
            ->name('reports.export');
    });
});

require __DIR__ . '/settings.php';
