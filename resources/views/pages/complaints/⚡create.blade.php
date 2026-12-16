<?php

use App\Mail\ComplaintStatusMail;
use App\Mail\DepartmentComplaintAssignedMail;
use Illuminate\Support\Facades\Mail;
use App\Models\Complaint;
use App\Models\Department;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

new #[Title('Submit a Complaint — Bandari Maritime Academy')] class extends Component
{
    use WithFileUploads;

    // Lightweight Bot Protection
    public string $website = '';
    public float $formLoadedAt = 0;

    // Step 1: Privacy & Submitter Details (maps to `complaints` columns)
    public bool $is_anonymous = false;
    public string $role_type = '';
    public string $student_or_staff_id = '';
    public string $submitter_name = '';
    public string $submitter_email = '';
    public string $submitter_phone = '';

    // Step 2: Complaint Details (maps to `complaints` columns)
    public string $category = '';
    public string $department_id = '';
    public string $subject = '';
    public string $incident_date = '';
    public string $description = '';

    // Step 3: Supporting Evidence (maps to `complaint_attachments`)
    public array $attachments = [];
    public array $newAttachments = [];

    // Confirmation State
    public ?string $submittedReference = null;
    public bool $submittedAnonymously = false;

    public function mount(): void
    {
        $this->formLoadedAt = microtime(true);
    }
    #[Computed]
    public function departments()
    {
        return Department::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }
    public function getCategoriesProperty(): array
    {
        return [
            'academics_exams'          => 'Academics, Training & Examinations',
            'facilities_accommodation' => 'Campus Facilities, Hostels & Catering',
            'finance_fees'             => 'Finance, Billing & Fee Statements',
            'customer_service_staff'   => 'Customer Service & Staff Conduct',
            'ict_portal'               => 'ICT Systems, Wi-Fi & Student Portal',
            'registry_admissions'      => 'Registry, Admissions & Certification',
            'safety_security'          => 'Health, Safety & Campus Security',
            'other'                    => 'Other General Concern',
        ];
    }
    public function getRolesProperty(): array
    {
        return [
            'student'         => 'Student / Maritime Cadet',
            'staff'           => 'Faculty / Staff Member',
            'parent_guardian' => 'Parent / Sponsor / Guardian',
            'visitor_partner' => 'Visitor / Industry Partner / Supplier',
            'alumni'          => 'Alumni',
            'other'           => 'Other Member of the Public',
        ];
    }

    public function updatedIsAnonymous(bool $value): void
    {
        if ($value) {
            $this->submitter_name = '';
            $this->submitter_email = '';
            $this->submitter_phone = '';
            $this->student_or_staff_id = '';

            $this->resetValidation([
                'submitter_name',
                'submitter_email',
                'submitter_phone',
                'student_or_staff_id',
            ]);
        }
    }

    public function updatedNewAttachments(): void
    {
        $this->validate([
            'newAttachments'   => ['array', 'max:5'],
            'newAttachments.*' => ['file', 'mimes:jpg,jpeg,png,pdf,doc,docx', 'max:5120'],
        ], [
            'newAttachments.*.mimes' => 'Only JPG, PNG, PDF, DOC, and DOCX files are permitted.',
            'newAttachments.*.max'   => 'Each attachment must be 5MB or smaller.',
        ]);

        foreach ($this->newAttachments as $file) {
            if (count($this->attachments) < 5) {
                $this->attachments[] = $file;
            }
        }

        $this->newAttachments = [];
    }

    public function removeAttachment(int $index): void
    {
        if (isset($this->attachments[$index])) {
            unset($this->attachments[$index]);
            $this->attachments = array_values($this->attachments);
        }
    }

    protected function rules(): array
    {
        $identityRules = $this->is_anonymous
            ? [
                'submitter_name'      => ['nullable', 'string', 'max:150'],
                'submitter_email'     => ['nullable', 'email', 'max:150'],
                'submitter_phone'     => ['nullable', 'string', 'max:40'],
                'student_or_staff_id' => ['nullable', 'string', 'max:80'],
            ]
            : [
                'submitter_name'      => ['required', 'string', 'min:2', 'max:150'],
                'submitter_email'     => ['required', 'email', 'max:150'],
                'submitter_phone'     => ['nullable', 'string', 'max:40'],
                'student_or_staff_id' => ['nullable', 'string', 'max:80'],
            ];

        return array_merge($identityRules, [
            'is_anonymous'  => ['boolean'],
            'role_type'     => ['nullable', 'string', 'in:' . implode(',', array_keys($this->roles))],
            'category'      => ['required', 'string', 'in:' . implode(',', array_keys($this->categories))],
            'department_id' => ['required', 'integer', 'exists:departments,id'],
            'subject'       => ['required', 'string', 'min:5', 'max:200'],
            'incident_date' => ['nullable', 'date', 'before_or_equal:today'],
            'description'   => ['required', 'string', 'min:20', 'max:5000'],
            'attachments'   => ['array', 'max:5'],
            'attachments.*' => ['file', 'mimes:jpg,jpeg,png,pdf,doc,docx', 'max:5120'],
        ]);
    }

    protected function messages(): array
    {
        return [
            'submitter_name.required'       => 'Please enter your full name, or toggle "Anonymous" above.',
            'submitter_email.required'      => 'Please provide an email address so we can send status updates.',
            'category.required'             => 'Please select the category that best matches your complaint.',
            'department_id.required'        => 'Please select the relevant department.',
            'department_id.exists'          => 'Please choose a valid department from the list.',
            'subject.required'              => 'Please enter a short summary subject for your complaint.',
            'description.required'          => 'Please describe your complaint in detail.',
            'description.min'               => 'Please provide at least 20 characters so our team has enough context.',
            'incident_date.before_or_equal' => 'The incident date cannot be in the future.',
        ];
    }

    public function submit(): void
    {
        // 1. Silent honeypot check
        if (filled($this->website)) {
            return;
        }
        // 2. Minimum fill-time check (2.5s)
        if ($this->formLoadedAt > 0 && (microtime(true) - $this->formLoadedAt) < 2.5) {
            $this->addError('description', 'Please take a moment to review your complaint before submitting.');
            return;
        }
        // 3. IP rate limiting (max 5 submissions per minute)
        $rateLimitKey = 'complaint-submit:' . request()->ip();
        if (RateLimiter::tooManyAttempts($rateLimitKey, 5)) {
            $seconds = RateLimiter::availableIn($rateLimitKey);
            $this->addError('description', "Too many submissions. Please try again in {$seconds} seconds.");
            return;
        }
        RateLimiter::hit($rateLimitKey, 60);
        $validated = $this->validate();
        $selectedDepartment = ! empty($validated['department_id'])
            ? Department::find((int) $validated['department_id'])
            : null;
        $complaint = DB::transaction(function () use ($validated, $selectedDepartment) {
            $complaint = Complaint::create([
                'is_anonymous'        => $this->is_anonymous,
                'role_type'           => $validated['role_type'] ?: null,
                'submitter_name'      => $this->is_anonymous ? null : ($validated['submitter_name'] ?: null),
                'submitter_email'     => $this->is_anonymous ? null : ($validated['submitter_email'] ?: null),
                'submitter_phone'     => $this->is_anonymous ? null : ($validated['submitter_phone'] ?: null),
                'student_or_staff_id' => $this->is_anonymous ? null : ($validated['student_or_staff_id'] ?: null),
                'category'            => $validated['category'],
                'department_id'       => $selectedDepartment?->id,
                'department'          => $selectedDepartment?->name,
                'subject'             => $validated['subject'],
                'description'         => $validated['description'],
                'incident_date'       => $validated['incident_date'] ?: null,
                'status'              => 'submitted',
            ]);
            foreach ($this->attachments as $file) {
                $storedPath = $file->store('complaint-attachments', 'local');
                $complaint->attachments()->create([
                    'file_path'     => $storedPath,
                    'original_name' => $file->getClientOriginalName(),
                    'mime_type'     => $file->getMimeType(),
                    'file_size'     => (int) ceil($file->getSize() / 1024),
                ]);
            }
            return $complaint;
        });
        // 4. Queue confirmation email AFTER transaction commits so the record exists in DB
// 4. Queue confirmation email AFTER transaction commits so the record exists in DB
Log::info('Evaluating submitter confirmation email.', [
    'reference_number' => $complaint->reference_number,
    'is_anonymous'     => (bool) $complaint->is_anonymous,
    'submitter_email'  => $complaint->submitter_email,
    'queue_connection' => config('queue.default'),
    'mail_mailer'      => config('mail.default'),
]);

if (! $complaint->is_anonymous && filled($complaint->submitter_email)) {
    try {
        Mail::to($complaint->submitter_email)->queue(
            new ComplaintStatusMail($complaint, 'submitted')
        );

        Log::info('Queued complaint confirmation email.', [
            'reference_number' => $complaint->reference_number,
            'email'            => $complaint->submitter_email,
        ]);
    } catch (\Throwable $e) {
        Log::error('Failed to queue complaint confirmation email.', [
            'reference_number' => $complaint->reference_number,
            'email'            => $complaint->submitter_email,
            'error'            => $e->getMessage(),
            'trace'            => $e->getTraceAsString(),
        ]);
    }
} else {
    Log::info('Skipped submitter confirmation email.', [
        'reference_number' => $complaint->reference_number,
        'reason'           => $complaint->is_anonymous ? 'complaint is anonymous' : 'submitter_email is empty',
    ]);
}

// QUEUE NOTIFICATION TO THE ACTIVE DEPARTMENTAL OFFICER
if ($selectedDepartment !== null) {
    $recipientEmails = $selectedDepartment->users()
        ->where('is_active', true)
        ->whereNotNull('email')
        ->pluck('email')
        ->filter()
        ->unique()
        ->values();

    Log::info('Resolved department notification recipients.', [
        'reference_number' => $complaint->reference_number,
        'department_id'    => $selectedDepartment->id,
        'recipient_count'  => $recipientEmails->count(),
        'recipient_emails' => $recipientEmails->all(),
    ]);

    if ($recipientEmails->isNotEmpty()) {
        try {
            Mail::to($recipientEmails->all())->queue(
                new DepartmentComplaintAssignedMail($complaint, $selectedDepartment)
            );

            Log::info('Queued department user complaint email notification.', [
                'reference_number' => $complaint->reference_number,
                'department_id'    => $selectedDepartment->id,
                'recipient_emails' => $recipientEmails->all(),
            ]);
        } catch (\Throwable $e) {
            Log::error('Failed to queue department user complaint email notification.', [
                'reference_number' => $complaint->reference_number,
                'department_id'    => $selectedDepartment->id,
                'recipient_emails' => $recipientEmails->all(),
                'error'            => $e->getMessage(),
                'trace'            => $e->getTraceAsString(),
            ]);
        }
    } else {
        Log::warning('No active users with email found for department; skipped notification.', [
            'reference_number' => $complaint->reference_number,
            'department_id'    => $selectedDepartment->id,
        ]);
    }
} else {
    Log::warning('No department selected; skipped department email notification.', [
        'reference_number' => $complaint->reference_number,
    ]);
}
        $wasAnonymous = $this->is_anonymous;
        $reference = $complaint->reference_number;
        $this->reset();
        $this->formLoadedAt = microtime(true);
        $this->submittedReference = $reference;
        $this->submittedAnonymously = $wasAnonymous;
    }
    public function submitAnother(): void
    {
        $this->reset();
        $this->formLoadedAt = microtime(true);
    }
};
?>
<div class="min-h-screen bg-slate-50/80 pb-16">
    <header class="sticky top-0 z-50 relative w-full overflow-hidden border-b border-white/15 bg-[#009ED8] shadow-md">
        <!-- Decorative background -->
        <div class="pointer-events-none absolute inset-0 opacity-15">
            <div class="absolute -right-20 -top-20 h-64 w-64 rounded-full border-[30px] border-white"></div>
            <div class="absolute -right-5 -bottom-32 h-72 w-72 rounded-full border-[20px] border-white"></div>
        </div>
        <div class="relative mx-auto flex max-w-6xl items-center justify-between px-4 py-1 sm:px-8 lg:px-10">
            <!-- Logo and branding -->
            <div class="flex min-w-0 items-center gap-4">
                <!-- Logo container -->
                <div
                    class="group relative flex h-14 w-14 shrink-0 items-center justify-center rounded-xl border border-white/40 bg-gradient-to-br from-white via-white to-sky-50 p-1.5 shadow-md shadow-[#005a7d]/30 ring-2 ring-white/15 transition-all duration-300 hover:scale-105 hover:ring-white/25 sm:h-16 sm:w-16">
                    <img src="{{ asset('images/BMA_Logo.png') }}" alt="Bandari Maritime Academy Logo"
                        class="h-full w-full object-contain transition-transform duration-300 group-hover:scale-105" />
                </div>
                <!-- Academy information -->
                <div class="min-w-0">
                    <h1 class="text-sm font-extrabold leading-tight tracking-wide text-white sm:text-xl md:text-2xl">
                        BANDARI MARITIME ACADEMY
                    </h1>
                    <div class="mt-1 flex items-center gap-2">
                        <div class="h-[2px] w-8 rounded-full bg-[#F4C542]"></div>
                        <p class="text-[10px] font-semibold uppercase tracking-[0.18em] text-white/90 sm:text-xs">
                            Complaint and Feedback Management Portal
                        </p>
                    </div>
                    <p class="mt-1 hidden text-xs text-white/90 sm:block">
                        Listening to you. Improving our services.
                    </p>
                </div>
            </div>
            <!-- Right side: Promise & Admin Login -->
            <div class="hidden md:flex items-center gap-3">
                <!-- Your voice matters card -->
                <div
                    class="flex items-center gap-3 rounded-xl border border-white/20 bg-[#0077a3]/45 px-3.5 py-2.5 backdrop-blur-sm transition hover:bg-[#0077a3]/60">
                    <div
                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-white/15 ring-1 ring-white/25">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-white" fill="none"
                            viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M8 10h8M8 14h5m-9 5l3.5-3H17a3 3 0 003-3V6a3 3 0 00-3-3H7a3 3 0 00-3 3v10a3 3 0 001 3z" />
                        </svg>
                    </div>
                    <div>
                        <p class="text-xs font-bold leading-tight text-white">
                            Your voice matters
                        </p>
                        <p class="mt-0.5 text-[11px] leading-tight text-white/85">
                            We listen. We act.
                        </p>
                    </div>
                </div>
                <!-- Admin Login CTA -->
                <a href="/admin"
                    class="group inline-flex items-center gap-2 rounded-xl border border-[#F4C542] bg-[#005f82] px-4 py-2.5 text-xs font-bold text-white shadow-sm backdrop-blur-sm transition-all duration-200 hover:bg-[#F4C542] hover:text-[#004b66] focus:outline-none focus:ring-2 focus:ring-[#F4C542]/60">
                    <svg xmlns="http://www.w3.org/2000/svg"
                        class="h-4 w-4 text-[#F4C542] transition-colors group-hover:text-[#004b66]" fill="none"
                        viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1" />
                    </svg>
                    <span>Admin</span>
                </a>
            </div>
        </div>
    </header>
    <!-- Compact Top Banner -->
    <section class="w-full border-b border-slate-200/80 bg-white/95 px-4 py-2 shadow-2xs backdrop-blur-xs sm:px-6">
        <div class="mx-auto flex max-w-5xl items-center justify-between gap-3">
            <div class="flex min-w-0 items-center gap-2.5">
                <a href="/" wire:navigate
                    class="inline-flex shrink-0 items-center gap-1 rounded-lg border border-slate-200 bg-slate-50/90 px-2.5 py-1.5 text-xs font-bold text-[#005f82] transition hover:border-[#009ED8] hover:bg-white hover:text-[#009ED8] focus:outline-none focus:ring-3 focus:ring-[#009ED8]/15">
                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                    <span>Back</span>
                </a>
                <div class="hidden h-5 w-px bg-slate-200 sm:block"></div>
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <h2 class="truncate text-sm font-extrabold tracking-tight text-[#005f82] sm:text-base">
                            Submit a Formal Complaint
                        </h2>
                        <span
                            class="hidden rounded-md bg-amber-50 px-1.5 py-0.5 text-[10px] font-bold text-amber-800 ring-1 ring-amber-200/80 md:inline-block">
                            * Required
                        </span>
                    </div>
                    <p class="truncate text-[11px] text-slate-500">
                        Log a concern for review. Fields marked <span class="font-bold text-rose-600">*</span> are
                        required.
                    </p>
                </div>
            </div>

            <a href="/complaints/track" wire:navigate
                class="inline-flex shrink-0 items-center gap-1.5 rounded-lg border border-sky-200/90 bg-sky-50/80 px-3 py-1.5 text-xs font-bold text-[#005f82] transition hover:border-[#009ED8] hover:bg-sky-100/70 hover:text-[#004b66] focus:outline-none focus:ring-3 focus:ring-[#009ED8]/15">
                <span>Track Status</span>
                <svg class="h-3.5 w-3.5 text-[#009ED8]" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                    stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                </svg>
            </a>
        </div>
    </section>

    <!-- Main Container -->
    <div class="mx-auto max-w-5xl px-4 pt-2 sm:px-8 sm:pt-4">

        @if ($submittedReference)
        <!-- ========================================================= -->
        <!-- CONFIRMATION RECEIPT SCREEN                               -->
        <!-- ========================================================= -->
        <div
            class="overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-xl shadow-slate-200/60 transition-all duration-300">
            <div class="h-1.5 w-full bg-gradient-to-r from-[#073B65] via-[#019ed5] to-[#F4C542]"></div>

            <div class="p-6 text-center sm:p-10">
                <div
                    class="relative mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white shadow-lg shadow-emerald-500/25 ring-4 ring-emerald-50">
                    <svg class="h-8 w-8" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                </div>

                <div class="mt-5">
                    <span
                        class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200/80 bg-emerald-50/90 px-3.5 py-1 text-xs font-bold text-emerald-700">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                        Status: Submitted &amp; Logged
                    </span>
                </div>

                <h2 class="mt-3.5 text-2xl font-extrabold tracking-tight text-[#073B65] sm:text-3xl">
                    Complaint Received
                </h2>

                <p class="mx-auto mt-2.5 max-w-lg text-xs leading-relaxed text-slate-500 sm:text-sm">
                    Thank you for bringing this to our attention. Your submission has been assigned a unique tracking
                    reference and routed to the appropriate office for review.
                </p>

                <div x-data="{ copied: false }"
                    class="mx-auto mt-7 max-w-md overflow-hidden rounded-2xl border border-sky-200/90 bg-gradient-to-b from-sky-50/80 via-white to-slate-50/60 shadow-sm">
                    <div class="p-5 sm:p-6">
                        <p class="text-[11px] font-bold uppercase tracking-[0.16em] text-[#075985]">
                            Your Complaint Reference Number
                        </p>
                        <div class="mt-3 flex flex-wrap items-center justify-center gap-2.5">
                            <span
                                class="select-all rounded-xl border border-sky-200/80 bg-white px-4 py-2 font-mono text-lg font-extrabold tracking-wider text-[#073B65] shadow-2xs sm:text-2xl">
                                {{ $submittedReference }}
                            </span>
                            <button type="button"
                                @click="navigator.clipboard.writeText('{{ $submittedReference }}'); copied = true; setTimeout(() => copied = false, 2500)"
                                :class="copied
                                    ? 'border-emerald-200 bg-emerald-50 text-emerald-700'
                                    : 'border-slate-200 bg-white text-[#073B65] hover:border-[#073B65] hover:bg-[#073B65] hover:text-white'"
                                class="inline-flex items-center gap-1.5 rounded-xl border px-3.5 py-2.5 text-xs font-bold shadow-2xs transition-all duration-150 focus:outline-none focus:ring-4 focus:ring-[#019ed5]/15">
                                <span x-text="copied ? 'Copied!' : 'Copy'">Copy</span>
                            </button>
                        </div>
                    </div>

                    <div
                        class="border-t border-dashed border-sky-200/90 bg-sky-50/40 px-5 py-3 text-xs leading-relaxed text-slate-600">
                        @if ($submittedAnonymously)
                        <span class="inline-flex items-center gap-1.5 font-semibold text-[#073B65]">
                            Anonymous Submission:
                        </span>
                        Save this code now&mdash;it is the only way to check your progress.
                        @else
                        Keep this reference number safe to check updates on our tracking portal anytime.
                        @endif
                    </div>
                </div>

                <div class="mt-8 flex flex-col items-center justify-center gap-3 sm:flex-row">
                    <a href="/complaints/track?ref={{ urlencode($submittedReference) }}"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-[#073B65] to-[#0a4d82] px-6 py-3.5 text-xs font-bold text-white shadow-md shadow-[#073B65]/20 transition-all duration-150 hover:from-[#052e50] hover:to-[#073B65] sm:w-auto sm:text-sm">
                        <span>Track Complaint Progress</span>
                    </a>
                    <button type="button" wire:click="submitAnother"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-xl border border-slate-200 bg-slate-50/70 px-5 py-3.5 text-xs font-bold text-[#073B65] transition-all duration-150 hover:border-slate-300 hover:bg-slate-100 sm:w-auto sm:text-sm">
                        <span>Submit Another Complaint</span>
                    </button>
                </div>
            </div>
        </div>
        @else
        <!-- ========================================================= -->
        <!-- COMPLAINT SUBMISSION FORM                                 -->
        <!-- ========================================================= -->
        <form wire:submit="submit" class="space-y-4" novalidate>
            <!-- Honeypot field for bot filtering -->
            <div class="sr-only" aria-hidden="true">
                <label for="website">Website</label>
                <input id="website" type="text" wire:model="website" tabindex="-1" autocomplete="off" />
            </div>

            @if ($errors->any())
            <div
                class="flex items-start gap-3 rounded-2xl border border-rose-200 bg-rose-50/90 p-4 text-rose-800 shadow-2xs">
                <svg class="mt-0.5 h-5 w-5 shrink-0 text-rose-600" fill="none" stroke="currentColor"
                    viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <div class="text-xs sm:text-sm">
                    <p class="font-bold">Please review the highlighted fields below before submitting.</p>
                    <ul class="mt-1 list-disc space-y-0.5 pl-4 text-rose-700">
                        @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
            @endif

            <!-- CARD 1: PRIVACY & SUBMITTER INFORMATION -->
            <div
                class="group overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm transition-all duration-200 hover:border-slate-300/80">
                {{-- Top Brand Accent Bar --}}
                <div class="h-1 w-full bg-gradient-to-r from-[#073B65] via-[#0a4d82] to-[#019ed5]"></div>

                <div class="p-4 sm:p-5">
                    {{-- Card Header & Mode Switcher --}}
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-3.5">
                        <div class="flex items-center gap-2.5">
                            <div
                                class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-[#073B65] to-[#0b4f85] text-xs font-extrabold tracking-wider text-white shadow-xs">
                                01
                            </div>
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <h4 class="text-sm font-extrabold tracking-tight text-[#073B65] sm:text-base">
                                        Identity &amp; Privacy Preference
                                    </h4>
                                    <span
                                        class="hidden rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-600 sm:inline-block">
                                        Step 1
                                    </span>
                                    @if ($is_anonymous)
                                    <span
                                        class="inline-flex items-center gap-1 rounded-full bg-[#073B65]/10 px-2 py-0.5 text-[10px] font-bold text-[#073B65]">
                                        <span class="h-1.5 w-1.5 rounded-full bg-[#019ed5]"></span>
                                        Anonymous Active
                                    </span>
                                    @endif
                                </div>
                                <p class="mt-0.5 text-[11px] text-slate-500">
                                    {{ $is_anonymous
                                    ? 'Your personal identity is hidden; only non-identifying context is shared.'
                                    : 'Share your contact details for follow-up, or switch to anonymous mode.' }}
                                </p>
                            </div>
                        </div>

                        {{-- Segmented Control Toggle --}}
                        <div role="group" aria-label="Submission privacy mode"
                            class="flex items-center rounded-xl border border-slate-200/90 bg-slate-100/80 p-0.5">
                            <button type="button" wire:click="$set('is_anonymous', false)"
                                aria-pressed="{{ ! $is_anonymous ? 'true' : 'false' }}"
                                class="flex cursor-pointer items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-bold transition-all duration-150 {{ ! $is_anonymous ? 'bg-white text-[#073B65] shadow-2xs ring-1 ring-slate-200/60' : 'text-slate-500 hover:text-slate-700' }}">
                                <svg class="h-3.5 w-3.5 {{ ! $is_anonymous ? 'text-[#019ed5]' : 'text-slate-400' }}"
                                    fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                                </svg>
                                <span>Identified</span>
                            </button>

                            <button type="button" wire:click="$set('is_anonymous', true)"
                                aria-pressed="{{ $is_anonymous ? 'true' : 'false' }}"
                                class="flex cursor-pointer items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-bold transition-all duration-150 {{ $is_anonymous ? 'bg-[#073B65] text-white shadow-2xs' : 'text-slate-500 hover:text-slate-700' }}">
                                <svg class="h-3.5 w-3.5 {{ $is_anonymous ? 'text-[#019ed5]' : 'text-slate-400' }}"
                                    fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z" />
                                </svg>
                                <span>Anonymous</span>
                            </button>
                        </div>
                    </div>

                    {{-- Compact Anonymous Mode Assurance Banner --}}
                    @if ($is_anonymous)
                    <div
                        class="mt-3 flex items-start gap-2.5 rounded-xl border border-[#019ed5]/25 bg-gradient-to-r from-[#073B65]/[0.04] via-[#019ed5]/[0.06] to-slate-50 px-3.5 py-2.5">
                        <div
                            class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-[#073B65] text-white">
                            <svg class="h-4 w-4 text-[#38bdf8]" fill="none" viewBox="0 0 24 24" stroke-width="2"
                                stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                            </svg>
                        </div>
                        <div class="min-w-0 flex-1 text-xs text-slate-600">
                            <span class="font-extrabold uppercase tracking-wide text-[#073B65]">Anonymous Protection
                                Enabled:</span>
                            Name, email, phone, and ID are not stored. Save your <strong
                                class="font-semibold text-[#073B65]">tracking reference code</strong> after submitting
                            to check updates.
                            <div class="mt-1.5 flex flex-wrap gap-x-4 gap-y-1 text-[11px] font-medium text-slate-500">
                                <span class="inline-flex items-center gap-1">
                                    <svg class="h-3.5 w-3.5 text-emerald-600" fill="none" viewBox="0 0 24 24"
                                        stroke-width="2.5" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="m4.5 12.75 6 6 9-13.5" />
                                    </svg>
                                    Zero personal identifiers stored
                                </span>
                                <span class="inline-flex items-center gap-1">
                                    <svg class="h-3.5 w-3.5 text-emerald-600" fill="none" viewBox="0 0 24 24"
                                        stroke-width="2.5" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="m4.5 12.75 6 6 9-13.5" />
                                    </svg>
                                    Direct email/phone follow-up disabled
                                </span>
                            </div>
                        </div>
                    </div>
                    @endif

                    {{-- Compact Form Fields Grid --}}
                    <div class="mt-3.5 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        {{-- Relationship / Role Field (Visible in Both Modes) --}}
                        <div class="{{ $is_anonymous ? 'sm:col-span-2 lg:col-span-3' : '' }}">
                            <label for="role_type"
                                class="flex items-center justify-between text-[11px] font-bold text-[#073B65]">
                                <span>Your Relationship with BMA</span>
                                <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-medium text-slate-500">
                                    Optional
                                </span>
                            </label>
                            <div class="relative mt-1">
                                <select id="role_type" wire:model="role_type"
                                    class="block w-full appearance-none rounded-xl border border-slate-200 bg-slate-50/60 py-2 pl-3 pr-8 text-xs text-slate-800 transition-colors hover:border-slate-300 focus:border-[#019ed5] focus:bg-white focus:outline-none focus:ring-3 focus:ring-[#019ed5]/15 sm:text-sm">
                                    <option value="">Select your role...</option>
                                    @foreach ($this->roles as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                                <div
                                    class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-2.5 text-slate-400">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2"
                                        stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                                    </svg>
                                </div>
                            </div>
                            @if ($is_anonymous)
                            <p class="mt-1 text-[11px] text-slate-500">
                                Helps route your submission to the right department without identifying you.
                            </p>
                            @endif
                            @error('role_type')
                            <p class="mt-1 text-[11px] font-semibold text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Identified Mode Fields --}}
                        @unless ($is_anonymous)
                        <div>
                            <label for="student_or_staff_id"
                                class="flex items-center justify-between text-[11px] font-bold text-[#073B65]">
                                <span>Admission / Staff No</span>
                                <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-medium text-slate-500">
                                    Optional
                                </span>
                            </label>
                            <input id="student_or_staff_id" type="text" wire:model="student_or_staff_id"
                                placeholder="e.g. BMA/2026/0123"
                                class="mt-1 block w-full rounded-xl border border-slate-200 bg-slate-50/60 px-3 py-2 text-xs text-slate-800 placeholder:text-slate-400 transition-colors hover:border-slate-300 focus:border-[#019ed5] focus:bg-white focus:outline-none focus:ring-3 focus:ring-[#019ed5]/15 sm:text-sm" />
                            @error('student_or_staff_id')
                            <p class="mt-1 text-[11px] font-semibold text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="submitter_name" class="block text-[11px] font-bold text-[#073B65]">
                                Full Name <span class="text-rose-600">*</span>
                            </label>
                            <input id="submitter_name" type="text" wire:model="submitter_name"
                                placeholder="Enter your full name"
                                class="mt-1 block w-full rounded-xl border border-slate-200 bg-slate-50/60 px-3 py-2 text-xs text-slate-800 placeholder:text-slate-400 transition-colors hover:border-slate-300 focus:border-[#019ed5] focus:bg-white focus:outline-none focus:ring-3 focus:ring-[#019ed5]/15 sm:text-sm" />
                            @error('submitter_name')
                            <p class="mt-1 text-[11px] font-semibold text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="submitter_email" class="block text-[11px] font-bold text-[#073B65]">
                                Email Address <span class="text-rose-600">*</span>
                            </label>
                            <input id="submitter_email" type="email" wire:model="submitter_email"
                                placeholder="you@example.com"
                                class="mt-1 block w-full rounded-xl border border-slate-200 bg-slate-50/60 px-3 py-2 text-xs text-slate-800 placeholder:text-slate-400 transition-colors hover:border-slate-300 focus:border-[#019ed5] focus:bg-white focus:outline-none focus:ring-3 focus:ring-[#019ed5]/15 sm:text-sm" />
                            @error('submitter_email')
                            <p class="mt-1 text-[11px] font-semibold text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="submitter_phone"
                                class="flex items-center justify-between text-[11px] font-bold text-[#073B65]">
                                <span>Phone Number</span>
                                <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-medium text-slate-500">
                                    Optional
                                </span>
                            </label>
                            <input id="submitter_phone" type="text" wire:model="submitter_phone"
                                placeholder="e.g. +254 7XX XXX XXX"
                                class="mt-1 block w-full rounded-xl border border-slate-200 bg-slate-50/60 px-3 py-2 text-xs text-slate-800 placeholder:text-slate-400 transition-colors hover:border-slate-300 focus:border-[#019ed5] focus:bg-white focus:outline-none focus:ring-3 focus:ring-[#019ed5]/15 sm:text-sm" />
                            @error('submitter_phone')
                            <p class="mt-1 text-[11px] font-semibold text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                        @endunless
                    </div>
                </div>
            </div>


            <!-- CARD 2: COMPACT COMPLAINT DETAILS & DEPARTMENT ROUTING -->
            <div
                class="group overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm transition-all duration-200 hover:border-slate-300/80">
                {{-- Top Brand Accent Bar --}}
                <div class="h-1 w-full bg-gradient-to-r from-[#073B65] via-[#0a4d82] to-[#019ed5]"></div>

                <div class="p-4 sm:p-5">
                    {{-- Card Header --}}
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3.5">
                        <div class="flex items-center gap-2.5">
                            <div
                                class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-[#073B65] to-[#0b4f85] text-xs font-extrabold tracking-wider text-white shadow-xs">
                                02
                            </div>
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <h4 class="text-sm font-extrabold tracking-tight text-[#073B65] sm:text-base">
                                        Complaint Details
                                        {{-- &amp; Routing --}}
                                    </h4>
                                    <span
                                        class="hidden rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-600 sm:inline-block">
                                        Step 2
                                    </span>
                                </div>
                                <p class="mt-0.5 text-[11px] text-slate-500">
                                    Select category and department for routing, then provide a clear, factual account.
                                </p>
                            </div>
                        </div>

                        <span
                            class="inline-flex items-center gap-1 rounded-full border border-slate-200/80 bg-slate-50 px-2.5 py-0.5 text-[10px] font-semibold text-slate-600">
                            <span class="text-rose-600">*</span> Required fields
                        </span>
                    </div>

                    {{-- Section 1: Classification & Routing --}}
                    <div class="mt-3.5">
                        <div class="mb-2 flex items-center gap-2">
                            <span class="text-[10px] font-extrabold tracking-wider text-slate-400 uppercase">
                                Classification &amp; Routing
                            </span>
                            <div class="h-px flex-1 bg-slate-100"></div>
                        </div>

                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            {{-- Complaint Category --}}
                            <div>
                                <label for="category" class="block text-[11px] font-bold text-[#073B65]">
                                    Complaint Category <span class="text-rose-600">*</span>
                                </label>
                                <div class="relative mt-1">
                                    <select id="category" wire:model="category" @error('category') aria-invalid="true"
                                        aria-describedby="category-error" @enderror
                                        class="block w-full appearance-none rounded-xl border border-slate-200 bg-slate-50/60 py-2 pl-3 pr-8 text-xs text-slate-800 transition-colors hover:border-slate-300 focus:border-[#019ed5] focus:bg-white focus:outline-none focus:ring-3 focus:ring-[#019ed5]/15 sm:text-sm">
                                        <option value="">Select a category...</option>
                                        @foreach ($this->categories as $value => $label)
                                        <option value="{{ $value }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    <div
                                        class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-2.5 text-slate-400">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2"
                                            stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                                        </svg>
                                    </div>
                                </div>
                                @error('category')
                                <p id="category-error" class="mt-1 text-[11px] font-semibold text-rose-600">{{ $message
                                    }}</p>
                                @enderror
                            </div>

                            {{-- Relevant Department --}}
                            <div>
                                <label for="department_id" class="block text-[11px] font-bold text-[#073B65]">
                                    Relevant Department <span class="text-rose-600">*</span>
                                </label>
                                <div class="relative mt-1">
                                    <select id="department_id" wire:model="department_id" @error('department_id')
                                        aria-invalid="true" aria-describedby="department-error" @enderror
                                        class="block w-full appearance-none rounded-xl border border-slate-200 bg-slate-50/60 py-2 pl-3 pr-8 text-xs text-slate-800 transition-colors hover:border-slate-300 focus:border-[#019ed5] focus:bg-white focus:outline-none focus:ring-3 focus:ring-[#019ed5]/15 sm:text-sm">
                                        <option value="">Select a department...</option>
                                        @foreach ($this->departments as $department)
                                        <option value="{{ $department->id }}">{{ $department->name }}</option>
                                        @endforeach
                                    </select>
                                    <div
                                        class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-2.5 text-slate-400">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2"
                                            stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                                        </svg>
                                    </div>
                                </div>
                                @error('department_id')
                                <p id="department-error" class="mt-1 text-[11px] font-semibold text-rose-600">{{
                                    $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </div>

                    {{-- Section 2: Incident Narrative --}}
                    <div class="mt-3.5">
                        <div class="mb-2 flex items-center gap-2">
                            <span class="text-[10px] font-extrabold tracking-wider text-slate-400 uppercase">
                                Incident Summary &amp; Narrative
                            </span>
                            <div class="h-px flex-1 bg-slate-100"></div>
                        </div>

                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            {{-- Complaint Subject --}}
                            <div>
                                <label for="subject" class="block text-[11px] font-bold text-[#073B65]">
                                    Complaint Subject <span class="text-rose-600">*</span>
                                </label>
                                <input id="subject" type="text" wire:model="subject" maxlength="150"
                                    placeholder="e.g. Delayed exam transcript issuance" @error('subject')
                                    aria-invalid="true" aria-describedby="subject-error" @enderror
                                    class="mt-1 block w-full rounded-xl border border-slate-200 bg-slate-50/60 px-3 py-2 text-xs text-slate-800 placeholder:text-slate-400 transition-colors hover:border-slate-300 focus:border-[#019ed5] focus:bg-white focus:outline-none focus:ring-3 focus:ring-[#019ed5]/15 sm:text-sm" />
                                @error('subject')
                                <p id="subject-error" class="mt-1 text-[11px] font-semibold text-rose-600">{{ $message
                                    }}</p>
                                @enderror
                            </div>

                            {{-- Date of Incident --}}
                            <div>
                                <label for="incident_date"
                                    class="flex items-center justify-between text-[11px] font-bold text-[#073B65]">
                                    <span>Date of Incident</span>
                                    <span
                                        class="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-medium text-slate-500">
                                        Optional
                                    </span>
                                </label>
                                <input id="incident_date" type="date" wire:model="incident_date"
                                    max="{{ now()->toDateString() }}" @error('incident_date') aria-invalid="true"
                                    aria-describedby="incident-date-error" @enderror
                                    class="mt-1 block w-full rounded-xl border border-slate-200 bg-slate-50/60 px-3 py-2 text-xs text-slate-800 transition-colors hover:border-slate-300 focus:border-[#019ed5] focus:bg-white focus:outline-none focus:ring-3 focus:ring-[#019ed5]/15 sm:text-sm" />
                                @error('incident_date')
                                <p id="incident-date-error" class="mt-1 text-[11px] font-semibold text-rose-600">{{
                                    $message }}</p>
                                @enderror
                            </div>

                            {{-- Detailed Description with Live Character Counter --}}
                            <div class="sm:col-span-2"
                                x-data="{ count: $wire.description ? $wire.description.length : 0 }">
                                <div class="flex items-center justify-between">
                                    <label for="description" class="block text-[11px] font-bold text-[#073B65]">
                                        Detailed Description <span class="text-rose-600">*</span>
                                    </label>
                                    <span class="text-[11px] font-medium text-slate-400 tabular-nums">
                                        <span x-text="count">0</span> characters
                                    </span>
                                </div>

                                <textarea id="description" rows="3" wire:model="description"
                                    x-on:input="count = $event.target.value.length"
                                    placeholder="Describe what happened clearly, including dates, locations, reference numbers, or prior steps taken..."
                                    @error('description') aria-invalid="true" aria-describedby="description-error"
                                    @enderror
                                    class="mt-1 block w-full rounded-xl border border-slate-200 bg-slate-50/60 px-3 py-2 text-xs leading-relaxed text-slate-800 placeholder:text-slate-400 transition-colors hover:border-slate-300 focus:border-[#019ed5] focus:bg-white focus:outline-none focus:ring-3 focus:ring-[#019ed5]/15 sm:text-sm"></textarea>

                                {{-- Compact Documentation Hint --}}
                                <div
                                    class="mt-1.5 flex items-center gap-1.5 rounded-lg border border-slate-200/70 bg-slate-50/80 px-3 py-1.5 text-[11px] text-slate-500">
                                    <svg class="h-3.5 w-3.5 shrink-0 text-[#019ed5]" fill="none" viewBox="0 0 24 24"
                                        stroke-width="2" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="m11.25 11.25.041-.02a.75.75 0 0 1 1.063.852l-.708 2.836a.75.75 0 0 0 1.063.853l.041-.021M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9-3.75h.008v.008H12V8.25Z" />
                                    </svg>
                                    <span>
                                        <strong class="font-semibold text-slate-700">Tip:</strong> Include dates,
                                        campus/office locations, or reference numbers for faster resolution.
                                    </span>
                                </div>

                                @error('description')
                                <p id="description-error" class="mt-1 text-[11px] font-semibold text-rose-600">{{
                                    $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>
            </div>


            <!-- CARD 3: COMPACT SUPPORTING EVIDENCE -->
            <div
                class="group overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm transition-all duration-200 hover:border-slate-300/80">
                {{-- Top Brand Accent Bar --}}
                <div class="h-1 w-full bg-gradient-to-r from-[#073B65] via-[#0a4d82] to-[#019ed5]"></div>

                <div class="p-4 sm:p-5">
                    {{-- Card Header --}}
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3.5">
                        <div class="flex items-center gap-2.5">
                            <div
                                class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-[#073B65] to-[#0b4f85] text-xs font-extrabold tracking-wider text-white shadow-xs">
                                03
                            </div>
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <h4 class="text-sm font-extrabold tracking-tight text-[#073B65] sm:text-base">
                                        Supporting Attachments
                                    </h4>
                                    <span
                                        class="hidden rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-600 sm:inline-block">
                                        Step 3
                                    </span>
                                    <span
                                        class="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-medium text-slate-500">
                                        Optional
                                    </span>
                                </div>
                                <p class="mt-0.5 text-[11px] text-slate-500">
                                    Attach receipts, screenshots, or documents to support your submission.
                                </p>
                            </div>
                        </div>

                        <span
                            class="inline-flex items-center rounded-full border border-slate-200/80 bg-slate-50 px-2.5 py-0.5 text-[11px] font-bold text-[#073B65] tabular-nums">
                            {{ count($attachments) }} / 5 Files Attached
                        </span>
                    </div>

                    {{-- Compact Upload Zone & File List --}}
                    <div class="mt-3.5">
                        <label for="newAttachments"
                            class="group/dropzone flex cursor-pointer flex-col items-center justify-center gap-2 rounded-xl border-2 border-dashed border-slate-300 bg-slate-50/60 px-4 py-4 text-center transition-all duration-150 hover:border-[#019ed5] hover:bg-sky-50/40 focus-within:border-[#019ed5] focus-within:bg-white focus-within:ring-3 focus-within:ring-[#019ed5]/15 sm:flex-row sm:justify-between sm:text-left">
                            <div class="flex flex-col items-center gap-2 sm:flex-row sm:gap-3">
                                <div
                                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#073B65]/10 text-[#019ed5] transition-colors group-hover/dropzone:bg-[#019ed5] group-hover/dropzone:text-white">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M12 16.5V9.75m0 0 3 3m-3-3-3 3M6.75 19.5a4.5 4.5 0 0 1-1.41-8.775 5.25 5.25 0 0 1 10.233-2.33 3 3 0 0 1 3.758 3.848A3.752 3.752 0 0 1 18 19.5H6.75Z" />
                                    </svg>
                                </div>

                                <div>
                                    <span class="block text-xs font-bold text-[#073B65] sm:text-sm">
                                        Click to select files from your device
                                    </span>
                                    <span class="block text-[11px] text-slate-500">
                                        JPG, JPEG, PNG, PDF, DOC, DOCX &bull; Up to 5 files &bull; Max 5 MB each
                                    </span>
                                </div>
                            </div>

                            <span
                                class="inline-flex shrink-0 items-center rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-[11px] font-bold text-[#073B65] shadow-2xs transition group-hover/dropzone:border-[#019ed5] group-hover/dropzone:text-[#019ed5]">
                                Choose Files
                            </span>

                            <input id="newAttachments" type="file" wire:model="newAttachments" multiple
                                accept=".jpg,.jpeg,.png,.pdf,.doc,.docx" class="sr-only" />
                        </label>

                        {{-- Uploading State --}}
                        <div wire:loading wire:target="newAttachments"
                            class="mt-2.5 flex items-center gap-2 rounded-xl border border-[#019ed5]/25 bg-[#019ed5]/5 px-3.5 py-2 text-xs font-semibold text-[#073B65]">
                            <svg class="h-4 w-4 animate-spin text-[#019ed5]" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                    stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor"
                                    d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                                </path>
                            </svg>
                            <span>Uploading and validating selected file(s)...</span>
                        </div>

                        {{-- Validation Errors --}}
                        @error('newAttachments')
                        <p class="mt-1.5 text-[11px] font-semibold text-rose-600">{{ $message }}</p>
                        @enderror
                        @error('newAttachments.*')
                        <p class="mt-1.5 text-[11px] font-semibold text-rose-600">{{ $message }}</p>
                        @enderror
                        @error('attachments')
                        <p class="mt-1.5 text-[11px] font-semibold text-rose-600">{{ $message }}</p>
                        @enderror
                        @error('attachments.*')
                        <p class="mt-1.5 text-[11px] font-semibold text-rose-600">{{ $message }}</p>
                        @enderror

                        {{-- Attached Files List --}}
                        @if (count($attachments) > 0)
                        <div class="mt-3">
                            <div class="mb-1.5 flex items-center justify-between">
                                <span class="text-[10px] font-extrabold tracking-wider text-slate-400 uppercase">
                                    Selected Files
                                </span>
                                <span class="text-[10px] text-slate-400">
                                    Stored upon submission
                                </span>
                            </div>

                            <ul class="space-y-1.5">
                                @foreach ($attachments as $index => $file)
                                @php
                                $extension = strtoupper(pathinfo($file->getClientOriginalName(), PATHINFO_EXTENSION));
                                $sizeKb = number_format($file->getSize() / 1024, 1);
                                @endphp
                                <li
                                    class="flex items-center justify-between gap-2.5 rounded-xl border border-slate-200/90 bg-slate-50/70 px-3 py-2 transition-colors hover:bg-slate-50">
                                    <div class="flex min-w-0 items-center gap-2.5">
                                        <span
                                            class="inline-flex shrink-0 items-center rounded-md bg-[#073B65] px-2 py-0.5 text-[10px] font-extrabold tracking-wider text-white">
                                            {{ $extension ?: 'FILE' }}
                                        </span>
                                        <div class="min-w-0">
                                            <p class="truncate text-xs font-bold text-slate-800">
                                                {{ $file->getClientOriginalName() }}
                                            </p>
                                            <p class="text-[10px] text-slate-500 tabular-nums">
                                                {{ $sizeKb }} KB
                                            </p>
                                        </div>
                                    </div>

                                    <button type="button" wire:click="removeAttachment({{ $index }})"
                                        wire:loading.attr="disabled"
                                        class="inline-flex shrink-0 cursor-pointer items-center gap-1 rounded-lg px-2 py-1 text-[11px] font-bold text-rose-600 transition-colors hover:bg-rose-50 hover:text-rose-700 disabled:opacity-50">
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2"
                                            viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                        </svg>
                                        <span>Remove</span>
                                    </button>
                                </li>
                                @endforeach
                            </ul>
                        </div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- COMPACT SUBMIT ACTION BAR -->
            <div
                class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm transition-all duration-200 hover:border-slate-300/80">
                {{-- Subtle Brand Accent Line --}}
                <div class="h-1 w-full bg-gradient-to-r from-[#073B65] via-[#0a4d82] to-[#019ed5]"></div>

                <div class="flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between sm:px-5 sm:py-3.5">
                    {{-- Status & Verification Guidance --}}
                    <div class="space-y-1 text-xs">
                        <div wire:loading.remove wire:target="submit,newAttachments"
                            class="flex items-center gap-2 text-slate-600">
                            <svg class="h-4 w-4 shrink-0 text-[#019ed5]" fill="none" viewBox="0 0 24 24"
                                stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                            </svg>
                            <p class="text-[11px] sm:text-xs">
                                <span class="font-bold text-[#073B65]">Ready to submit?</span>
                                You will receive a tracking reference code immediately after submission.
                            </p>
                        </div>

                        <div wire:loading.inline-flex wire:target="submit"
                            class="items-center gap-2 text-[11px] font-semibold text-[#073B65] sm:text-xs">
                            <span class="h-2 w-2 animate-pulse rounded-full bg-[#019ed5]"></span>
                            <span>Logging your complaint, generating reference number, and sending
                                confirmation...</span>
                        </div>

                        <div wire:loading.inline-flex wire:target="newAttachments"
                            class="items-center gap-2 text-[11px] font-semibold text-[#019ed5] sm:text-xs">
                            <span class="h-2 w-2 animate-pulse rounded-full bg-[#019ed5]"></span>
                            <span>Uploading attachment(s), please wait before submitting...</span>
                        </div>
                    </div>

                    {{-- Primary Submit Button --}}
                    <button type="submit" wire:loading.attr="disabled" wire:target="submit,newAttachments"
                        aria-live="polite"
                        class="group inline-flex w-full shrink-0 cursor-pointer items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-[#073B65] to-[#0a4d82] px-5 py-2.5 text-xs font-bold text-white shadow-xs transition-all duration-150 hover:from-[#052e50] hover:to-[#073B65] focus:outline-none focus:ring-3 focus:ring-[#019ed5]/25 disabled:cursor-not-allowed disabled:opacity-70 sm:w-auto sm:text-sm">
                        {{-- Default State --}}
                        <span wire:loading.remove wire:target="submit,newAttachments"
                            class="inline-flex items-center gap-2">
                            <span>Submit Complaint</span>
                            <svg class="h-4 w-4 text-[#F4C542] transition-transform duration-150 group-hover:translate-x-0.5"
                                fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                            </svg>
                        </span>

                        {{-- Uploading Attachments State --}}
                        <span wire:loading.inline-flex wire:target="newAttachments" class="items-center gap-2">
                            <svg class="h-4 w-4 animate-spin text-[#F4C542]" xmlns="http://www.w3.org/2000/svg"
                                fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                    stroke-width="3">
                                </circle>
                                <path class="opacity-90" fill="currentColor"
                                    d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                                </path>
                            </svg>
                            <span>Uploading Files...</span>
                        </span>

                        {{-- Submitting Complaint State --}}
                        <span wire:loading.inline-flex wire:target="submit" class="items-center gap-2">
                            <svg class="h-4 w-4 animate-spin text-[#F4C542]" xmlns="http://www.w3.org/2000/svg"
                                fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                    stroke-width="3">
                                </circle>
                                <path class="opacity-90" fill="currentColor"
                                    d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                                </path>
                            </svg>
                            <span>Submitting Complaint...</span>
                        </span>
                    </button>
                </div>
            </div>
        </form>
        @endif
    </div>
</div>