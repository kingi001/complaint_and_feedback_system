<?php

// ============================================================================
// Imports & Dependencies
// ============================================================================

use App\Mail\ComplaintStatusMail;
use App\Mail\DepartmentComplaintAssignedMail;
use App\Models\Complaint;
use App\Models\Department;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

// ============================================================================
// Anonymous Class Component: Public Complaint Submission Wizard
// ============================================================================

new #[Title('Submit a Complaint — Bandari Maritime Academy')] class extends Component
{
    use WithFileUploads;

    // ------------------------------------------------------------------------
    // Bot Protection State
    // ------------------------------------------------------------------------

    /** Honeypot field; real users must leave this empty. */
    public string $website = '';

    /** Unix timestamp (microtime) recorded when the form mounts. */
    public float $formLoadedAt = 0;

    // ------------------------------------------------------------------------
    // Step 1: Submitter & Privacy State (`complaints` table)
    // ------------------------------------------------------------------------

    public bool $is_anonymous = false;
    public string $role_type = '';
    public string $student_or_staff_id = '';
    public string $submitter_name = '';
    public string $submitter_email = '';
    public string $submitter_phone = '';

    // ------------------------------------------------------------------------
    // Step 2: Complaint Details State (`complaints` table)
    // ------------------------------------------------------------------------

    public string $category = '';
    public string $department_id = '';
    public string $subject = '';
    public string $incident_date = '';
    public string $description = '';

    // ------------------------------------------------------------------------
    // Step 3: Evidence Uploads State (`complaint_attachments` table)
    // ------------------------------------------------------------------------

    /** @var array<int, \Livewire\Features\SupportFileUploads\TemporaryUploadedFile> */
    public array $attachments = [];

    /** @var array<int, \Livewire\Features\SupportFileUploads\TemporaryUploadedFile> */
    public array $newAttachments = [];

    // ------------------------------------------------------------------------
    // Submission Confirmation State
    // ------------------------------------------------------------------------

    public ?string $submittedReference = null;
    public bool $submittedAnonymously = false;

    // ------------------------------------------------------------------------
    // Lifecycle Hooks
    // ------------------------------------------------------------------------

    /**
     * Capture initial form load time for minimum-fill-time bot checks.
     */
    public function mount(): void
    {
        $this->formLoadedAt = microtime(true);
    }

    /**
     * Clear PII fields and validation errors when switching to anonymous mode.
     */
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

    /**
     * Validate newly selected files and append them up to the 5-file limit.
     */
    public function updatedNewAttachments(): void
    {
        $this->validate([
            'newAttachments'   => ['array', 'max:5'],
            'newAttachments.*' => ['file', 'mimes:jpg,jpeg,png,pdf,doc,docx', 'max:5120'],
        ], [
            'newAttachments.*.mimes' => 'Only JPG, PNG, PDF, DOC, and DOCX files are permitted.',
            'newAttachments.*.max'   => 'Each attachment must be 5MB or smaller.',
        ]);
        $remainingSlots = 5 - count($this->attachments);
        if (count($this->newAttachments) > $remainingSlots) {
            $this->addError(
                'attachments',
                "You can attach at most 5 files in total ({$remainingSlots} slot(s) remaining)."
            );
        }

        foreach (array_slice($this->newAttachments, 0, max(0, $remainingSlots)) as $file) {
            $this->attachments[] = $file;
        }

        // Clear staging buffer so re-selecting files works cleanly.
        $this->newAttachments = [];
    }
    // ------------------------------------------------------------------------
    // Computed Reference Data
    // ------------------------------------------------------------------------

    /**
     * Fetch active BMA departments ordered alphabetically for selection.
     */
    #[Computed]
    public function departments()
    {
        return Department::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    /**
     * Complaint category options keyed by stored database slug.
     */
    #[Computed]
    public function categories(): array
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
    /**
     * Submitter role options keyed by stored database slug.
     */
    #[Computed]
    public function roles(): array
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

    // ------------------------------------------------------------------------
    // Actions & Mutations
    // ------------------------------------------------------------------------

    /**
     * Remove a staged attachment by index and re-index the array.
     */
    public function removeAttachment(int $index): void
    {
        if (isset($this->attachments[$index])) {
            unset($this->attachments[$index]);
            $this->attachments = array_values($this->attachments);
        }
    }

    /**
     * Validate inputs, persist the complaint + attachments atomically,
     * and queue confirmation/assignment emails after commit.
     */
    public function submit(): void
    {
        // Guard 1: Honeypot trap (fake success-free abort for bots).
        if (filled($this->website)) {
            return;
        }

        // Guard 2: Reject instant automated submissions (< 2.5s after mount).
        if ($this->formLoadedAt > 0 && (microtime(true) - $this->formLoadedAt) < 2.5) {
            $this->addError('description', 'Please take a moment to review your complaint before submitting.');
            return;
        }

        // Guard 3: Per-IP rate limit check (5 attempts / 60s).
        $rateLimitKey = 'complaint-submit:' . request()->ip();
        if (RateLimiter::tooManyAttempts($rateLimitKey, 5)) {
            $seconds = RateLimiter::availableIn($rateLimitKey);
            $this->addError('description', "Too many submissions. Please try again in {$seconds} seconds.");
            return;
        }

        // Normalize email casing/whitespace before validation.
        if (! $this->is_anonymous && filled($this->submitter_email)) {
            $this->submitter_email = strtolower(trim($this->submitter_email));
        }

        $validated = $this->validate();
        RateLimiter::hit($rateLimitKey, 60);

        // Re-verify the selected department is still active right before persistence.
        $selectedDepartment = Department::query()
            ->where('is_active', true)
            ->find((int) $validated['department_id']);

        if ($selectedDepartment === null) {
            $this->addError('department_id', 'The selected department is no longer active.');
            return;
        }

        $storedPaths = [];

        try {
            $complaint = DB::transaction(function () use ($validated, $selectedDepartment, &$storedPaths) {
                $complaint = Complaint::create([
                    'is_anonymous'        => $this->is_anonymous,
                    'role_type'           => $validated['role_type'] ?: null,
                    'submitter_name'      => $this->is_anonymous ? null : trim($validated['submitter_name']),
                    'submitter_email'     => $this->is_anonymous ? null : trim($validated['submitter_email']),
                    'submitter_phone'     => $this->is_anonymous ? null : ($validated['submitter_phone'] ?: null),
                    'student_or_staff_id' => $this->is_anonymous ? null : ($validated['student_or_staff_id'] ?: null),
                    'category'            => $validated['category'],
                    'department_id'       => $selectedDepartment->id,
                    'subject'             => trim($validated['subject']),
                    'description'         => trim($validated['description']),
                    'incident_date'       => $validated['incident_date'] ?: null,
                    'status'              => 'submitted',
                ]);

                // Store files on the non-public `local` disk and track paths for rollback safety.
                foreach ($this->attachments as $file) {
                    $storedPath = $file->store('complaint-attachments', 'local');
                    $storedPaths[] = $storedPath;

                    $complaint->attachments()->create([
                        'file_path'     => $storedPath,
                        'original_name' => basename($file->getClientOriginalName()),
                        'mime_type'     => $file->getMimeType() ?? 'application/octet-stream',
                        'file_size'     => (int) ceil(($file->getSize() ?? 0) / 1024),
                    ]);
                }

                return $complaint;
            });
        } catch (\Throwable $e) {
            // Clean up any files written to disk if the DB transaction failed.
            if ($storedPaths !== []) {
                Storage::disk('local')->delete($storedPaths);
            }

            Log::error('Failed to persist complaint submission.', [
                'department_id' => $selectedDepartment->id,
                'error'         => $e->getMessage(),
            ]);

            $this->addError('description', 'We could not submit your complaint right now. Please try again.');
            return;
        }

        // Dispatch post-commit notifications (submitter receipt + department alert).
        $this->dispatchNotifications($complaint, $selectedDepartment);

        // Reset form state while preserving confirmation details for the UI.
        $wasAnonymous = $this->is_anonymous;
        $reference = $complaint->reference_number;

        $this->reset();
        $this->formLoadedAt = microtime(true);
        $this->submittedReference = $reference;
        $this->submittedAnonymously = $wasAnonymous;
    }

    /**
     * Reset the component back to a fresh submission form.
     */
    public function submitAnother(): void
    {
        $this->reset();
        $this->formLoadedAt = microtime(true);
    }

    // ------------------------------------------------------------------------
    // Validation Rules & Messages
    // ------------------------------------------------------------------------

    /**
     * Build dynamic validation rules based on anonymous vs. identified mode.
     */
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
            'role_type'     => ['nullable', 'string', Rule::in(array_keys($this->roles))],
            'category'      => ['required', 'string', Rule::in(array_keys($this->categories))],
            'department_id' => [
                'required',
                'integer',
                Rule::exists('departments', 'id')->where(fn ($query) => $query->where('is_active', true)),
            ],
            'subject'       => ['required', 'string', 'min:5', 'max:200'],
            'incident_date' => ['nullable', 'date', 'before_or_equal:today'],
            'description'   => ['required', 'string', 'min:20', 'max:5000'],
            'attachments'   => ['array', 'max:5'],
            'attachments.*' => ['file', 'mimes:jpg,jpeg,png,pdf,doc,docx', 'max:5120'],
        ]);
    }

    /**
     * Custom user-facing validation messages.
     */
    protected function messages(): array
    {
        return [
            'submitter_name.required'       => 'Please enter your full name, or toggle "Anonymous" above.',
            'submitter_email.required'      => 'Please provide an email address so we can send status updates.',
            'category.required'             => 'Please select the category that best matches your complaint.',
            'department_id.required'        => 'Please select the relevant department.',
            'department_id.exists'          => 'Please choose an active department from the list.',
            'subject.required'              => 'Please enter a short summary subject for your complaint.',
            'description.required'          => 'Please describe your complaint in detail.',
            'description.min'               => 'Please provide at least 20 characters so our team has enough context.',
            'incident_date.before_or_equal' => 'The incident date cannot be in the future.',
        ];
    }

    // ------------------------------------------------------------------------
    // Internal Notification Helpers
    // ------------------------------------------------------------------------

    /**
     * Queue submitter confirmation and departmental assignment emails.
     */
    private function dispatchNotifications(Complaint $complaint, Department $selectedDepartment): void
    {
        // 1. Submitter confirmation email (only for non-anonymous complaints).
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
                ]);
            }
        }

        // 2. Departmental officer assignment email (BCC avoids exposing peer emails).
        $recipientEmails = $selectedDepartment->users()
            ->where('is_active', true)
            ->whereNotNull('email')
            ->pluck('email')
            ->filter()
            ->map(fn (string $email) => strtolower(trim($email)))
            ->unique()
            ->values();

        if ($recipientEmails->isEmpty()) {
            Log::warning('No active users with email found for department; skipped notification.', [
                'reference_number' => $complaint->reference_number,
                'department_id'    => $selectedDepartment->id,
            ]);
            return;
        }
        try {
            Mail::bcc($recipientEmails->all())->queue(
                new DepartmentComplaintAssignedMail($complaint, $selectedDepartment)
            );

            Log::info('Queued department user complaint email notification.', [
                'reference_number' => $complaint->reference_number,
                'department_id'    => $selectedDepartment->id,
                'recipient_count'  => $recipientEmails->count(),
            ]);
        } catch (\Throwable $e) {
            Log::error('Failed to queue department user complaint email notification.', [
                'reference_number' => $complaint->reference_number,
                'department_id'    => $selectedDepartment->id,
                'error'            => $e->getMessage(),
            ]);
        }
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
            class="overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-lg shadow-slate-200/50 transition-all duration-200">
            <!-- Brand Accent Bar -->
            <div class="h-1 w-full bg-gradient-to-r from-[#073B65] via-[#019ed5] to-[#F4C542]"></div>

            <div class="p-5 text-center sm:p-7">
                <!-- Success Icon -->
                <div
                    class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white shadow-md shadow-emerald-500/20 ring-4 ring-emerald-50">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.6">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                </div>

                <!-- Status Pill -->
                <div class="mt-3.5">
                    <span
                        class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200/80 bg-emerald-50 px-3 py-0.5 text-[11px] font-bold text-emerald-700">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                        Status: Submitted &amp; Logged
                    </span>
                </div>

                <h2 class="mt-2.5 text-xl font-extrabold tracking-tight text-[#073B65] sm:text-2xl">
                    Complaint Received
                </h2>

                <p class="mx-auto mt-1.5 max-w-md text-xs leading-relaxed text-slate-500">
                    Your submission has been assigned a tracking reference and routed to the appropriate department for
                    review.
                </p>

                <!-- Reference Number Box -->
                <div x-data="{
                copied: false,
                refCode: @js($submittedReference),
                async copyRef() {
                    try {
                        if (navigator.clipboard && window.isSecureContext) {
                            await navigator.clipboard.writeText(this.refCode);
                        } else {
                            const input = document.createElement('textarea');
                            input.value = this.refCode;
                            input.style.position = 'fixed';
                            input.style.opacity = '0';
                            document.body.appendChild(input);
                            input.select();
                            document.execCommand('copy');
                            document.body.removeChild(input);
                        }
                        this.copied = true;
                        setTimeout(() => (this.copied = false), 2500);
                    } catch (e) {
                        this.copied = false;
                    }
                }
            }" class="mx-auto mt-5 max-w-md overflow-hidden rounded-xl border border-sky-200/90 bg-gradient-to-b from-sky-50/75 via-white to-slate-50/70 shadow-xs">
                    <div class="px-4 py-4 sm:px-5">
                        <p class="text-[10px] font-extrabold uppercase tracking-[0.16em] text-[#075985]">
                            Your Complaint Reference Number
                        </p>
                        <div class="mt-2.5 flex flex-wrap items-center justify-center gap-2">
                            <span
                                class="select-all rounded-lg border border-sky-200/80 bg-white px-3.5 py-1.5 font-mono text-base font-extrabold tracking-wider text-[#073B65] shadow-xs sm:text-xl">
                                {{ $submittedReference }}
                            </span>

                            <button type="button" @click="copyRef()"
                                :class="copied
                            ? 'border-emerald-200 bg-emerald-50 text-emerald-700'
                            : 'border-slate-200 bg-white text-[#073B65] hover:border-[#073B65] hover:bg-[#073B65] hover:text-white'"
                                class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border px-3 py-2 text-xs font-bold shadow-xs transition-all duration-150 focus:outline-none focus:ring-3 focus:ring-[#019ed5]/20">
                                <svg x-show="!copied" class="h-3.5 w-3.5" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                                </svg>
                                <svg x-show="copied" x-cloak class="h-3.5 w-3.5" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                </svg>
                                <span x-text="copied ? 'Copied!' : 'Copy'">Copy</span>
                            </button>
                        </div>
                    </div>

                    <div
                        class="border-t border-dashed border-sky-200/90 bg-sky-50/45 px-4 py-2 text-[11px] leading-relaxed text-slate-600">
                        @if ($submittedAnonymously)
                        <span class="font-semibold text-[#073B65]">Anonymous Submission:</span>
                        Save this code now&mdash;it is the only way to check your progress.
                        @else
                        Keep this reference number safe to check updates on our tracking portal anytime.
                        @endif
                    </div>
                </div>

                <!-- Actions -->
                <div class="mt-5 flex flex-col items-center justify-center gap-2.5 sm:flex-row">
                    <a href="/complaints/track?ref={{ urlencode($submittedReference) }}" wire:navigate
                        class="inline-flex w-full cursor-pointer items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-[#073B65] to-[#0a4d82] px-5 py-2.5 text-xs font-bold text-white shadow-sm shadow-[#073B65]/20 transition hover:from-[#052e50] hover:to-[#073B65] sm:w-auto sm:text-sm">
                        <span>Track Complaint Progress</span>
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                            stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                        </svg>
                    </a>

                    <button type="button" wire:click="submitAnother"
                        class="inline-flex w-full cursor-pointer items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50/70 px-4 py-2.5 text-xs font-bold text-[#073B65] transition hover:border-slate-300 hover:bg-slate-100 sm:w-auto sm:text-sm">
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
                class="flex items-start gap-3 rounded-2xl border border-rose-200 bg-rose-50/95 p-4 text-rose-800 shadow-sm">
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
                <div class="h-1 w-full bg-gradient-to-r from-[#073B65] via-[#0a4d82] to-[#019ed5]"></div>

                <div class="p-4 sm:p-5">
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

                        <!-- Segmented Control Toggle -->
                        <div role="group" aria-label="Submission privacy mode"
                            class="flex items-center rounded-xl border border-slate-200/90 bg-slate-100/80 p-0.5">
                            <button type="button" wire:click="$set('is_anonymous', false)"
                                aria-pressed="{{ ! $is_anonymous ? 'true' : 'false' }}"
                                class="flex cursor-pointer items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-bold transition-all duration-150 {{ ! $is_anonymous ? 'bg-white text-[#073B65] shadow-xs ring-1 ring-slate-200/60' : 'text-slate-500 hover:text-slate-700' }}">
                                <svg class="h-3.5 w-3.5 {{ ! $is_anonymous ? 'text-[#019ed5]' : 'text-slate-400' }}"
                                    fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                                </svg>
                                <span>Identified</span>
                            </button>

                            <button type="button" wire:click="$set('is_anonymous', true)"
                                aria-pressed="{{ $is_anonymous ? 'true' : 'false' }}"
                                class="flex cursor-pointer items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-bold transition-all duration-150 {{ $is_anonymous ? 'bg-[#073B65] text-white shadow-xs' : 'text-slate-500 hover:text-slate-700' }}">
                                <svg class="h-3.5 w-3.5 {{ $is_anonymous ? 'text-[#019ed5]' : 'text-slate-400' }}"
                                    fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z" />
                                </svg>
                                <span>Anonymous</span>
                            </button>
                        </div>
                    </div>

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

                    <div class="mt-3.5 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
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
                                    class="block w-full appearance-none rounded-xl border border-slate-200 bg-slate-50/60 py-2 pl-3 pr-8 text-xs text-slate-800 transition-colors hover:border-slate-300 focus:border-[#019ed5] focus:bg-white focus:outline-none focus:ring-[3px] focus:ring-[#019ed5]/15 sm:text-sm">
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
                                class="mt-1 block w-full rounded-xl border border-slate-200 bg-slate-50/60 px-3 py-2 text-xs text-slate-800 placeholder:text-slate-400 transition-colors hover:border-slate-300 focus:border-[#019ed5] focus:bg-white focus:outline-none focus:ring-[3px] focus:ring-[#019ed5]/15 sm:text-sm" />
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
                                class="mt-1 block w-full rounded-xl border border-slate-200 bg-slate-50/60 px-3 py-2 text-xs text-slate-800 placeholder:text-slate-400 transition-colors hover:border-slate-300 focus:border-[#019ed5] focus:bg-white focus:outline-none focus:ring-[3px] focus:ring-[#019ed5]/15 sm:text-sm" />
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
                                class="mt-1 block w-full rounded-xl border border-slate-200 bg-slate-50/60 px-3 py-2 text-xs text-slate-800 placeholder:text-slate-400 transition-colors hover:border-slate-300 focus:border-[#019ed5] focus:bg-white focus:outline-none focus:ring-[3px] focus:ring-[#019ed5]/15 sm:text-sm" />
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
                                class="mt-1 block w-full rounded-xl border border-slate-200 bg-slate-50/60 px-3 py-2 text-xs text-slate-800 placeholder:text-slate-400 transition-colors hover:border-slate-300 focus:border-[#019ed5] focus:bg-white focus:outline-none focus:ring-[3px] focus:ring-[#019ed5]/15 sm:text-sm" />
                            @error('submitter_phone')
                            <p class="mt-1 text-[11px] font-semibold text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                        @endunless
                    </div>
                </div>
            </div>

            <!-- CARD 2: COMPLAINT DETAILS & DEPARTMENT ROUTING -->
            <div
                class="group overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm transition-all duration-200 hover:border-slate-300/80">
                <div class="h-1 w-full bg-gradient-to-r from-[#073B65] via-[#0a4d82] to-[#019ed5]"></div>

                <div class="p-4 sm:p-5">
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

                    <!-- Classification & Routing -->
                    <div class="mt-3.5">
                        <div class="mb-2 flex items-center gap-2">
                            <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">
                                Classification &amp; Routing
                            </span>
                            <div class="h-px flex-1 bg-slate-100"></div>
                        </div>

                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div x-data="{
        open: false,
        search: '',
        selected: @entangle('category'),
        categories: @js(collect($this->categories)->map(fn($label, $value) => [
            'value' => $value,
            'label' => $label
        ])->values()),

        get filteredCategories() {
            return this.categories.filter(item =>
                item.label.toLowerCase().includes(this.search.toLowerCase())
            );
        },

        chooseCategory(item) {
            this.selected = item.value;
            this.search = item.label;
            this.open = false;
        }
    }" x-init="
        $watch('selected', value => {
            if (!value) search = '';
        });

        $watch('open', value => {
            if (value && selected) {
                const item = categories.find(c => c.value == selected);
                if (item) search = item.label;
            }
        });
    " @click.outside="open = false" class="relative">
                                <label for="category_search" class="block text-[11px] font-bold text-[#073B65]">
                                    Complaint Category <span class="text-rose-600">*</span>
                                </label>

                                <div class="relative mt-1">

                                    <input id="category_search" type="text" x-model="search" @focus="open = true"
                                        @input="open = true; selected = ''" @keydown.escape="open = false"
                                        @keydown.arrow-down.prevent="open = true" autocomplete="off"
                                        placeholder="Search or select a category..." class="block w-full rounded-xl border border-slate-200
                   bg-slate-50/60 py-2 pl-3 pr-9 text-xs text-slate-800
                   transition-colors hover:border-slate-300
                   focus:border-[#019ed5] focus:bg-white
                   focus:outline-none focus:ring-[3px]
                   focus:ring-[#019ed5]/15 sm:text-sm" :aria-expanded="open" aria-controls="category-options"
                                        role="combobox" />

                                    <div class="pointer-events-none absolute inset-y-0 right-0
                    flex items-center pr-2.5 text-slate-400">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2"
                                            stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                                        </svg>
                                    </div>

                                </div>

                                {{-- Autocomplete suggestions --}}
                                <div x-show="open" x-transition id="category-options" role="listbox"
                                    style="display: none;" class="absolute z-50 mt-1 max-h-52 w-full overflow-y-auto
               rounded-xl border border-slate-200 bg-white shadow-lg">

                                    <template x-for="item in filteredCategories" :key="item.value">

                                        <button type="button" @click="chooseCategory(item)" role="option"
                                            :aria-selected="selected == item.value" class="flex w-full items-center justify-between
                       px-3 py-2.5 text-left text-xs text-slate-700
                       transition-colors hover:bg-sky-50
                       hover:text-[#073B65]">
                                            <span x-text="item.label"></span>

                                            <svg x-show="selected == item.value" class="h-4 w-4 text-[#019ed5]"
                                                fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    d="m5 12 4 4L19 6" />
                                            </svg>
                                        </button>

                                    </template>

                                    <div x-show="filteredCategories.length === 0"
                                        class="px-3 py-3 text-xs text-slate-400">
                                        No matching categories found.
                                    </div>

                                </div>

                                @error('category')
                                <p id="category-error" class="mt-1 text-[11px] font-semibold text-rose-600">
                                    {{ $message }}
                                </p>
                                @enderror

                            </div>

                            <div x-data="{
    open: false,
    search: '',
    selected: @entangle('department_id'),
    departments: @js($this->departments->map(fn($department) => [
        'id' => $department->id,
        'name' => $department->name
    ])),

    get filteredDepartments() {
        return this.departments.filter(department =>
            department.name.toLowerCase().includes(this.search.toLowerCase())
        );
    },

    get selectedName() {
        const department = this.departments.find(d => d.id == this.selected);
        return department ? department.name : '';
    },

    chooseDepartment(department) {
        this.selected = department.id;
        this.search = department.name;
        this.open = false;
    }
}" x-init="$watch('selected', value => {
    if (!value) search = '';
})" @click.outside="open = false" class="relative">

                                <label for="department_search" class="block text-[11px] font-bold text-[#073B65]">
                                    Relevant Department <span class="text-rose-600">*</span>
                                </label>

                                <div class="relative mt-1">

                                    <input id="department_search" type="text" x-model="search" @focus="open = true"
                                        @input="open = true; selected = null" @keydown.escape="open = false"
                                        @keydown.arrow-down.prevent="open = true" autocomplete="off"
                                        placeholder="Search or select a department..." class="block w-full rounded-xl border border-slate-200
                   bg-slate-50/60 py-2 pl-3 pr-9 text-xs text-slate-800
                   transition-colors hover:border-slate-300
                   focus:border-[#019ed5] focus:bg-white
                   focus:outline-none focus:ring-[3px]
                   focus:ring-[#019ed5]/15 sm:text-sm" :aria-expanded="open" aria-controls="department-options"
                                        role="combobox" />

                                    <svg class="pointer-events-none absolute right-3 top-1/2
                    h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                        stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                                    </svg>

                                </div>

                                {{-- Dropdown suggestions --}}
                                <div x-show="open" x-transition id="department-options" role="listbox" class="absolute z-50 mt-1 max-h-52 w-full overflow-y-auto
               rounded-xl border border-slate-200 bg-white shadow-lg" style="display: none;">

                                    <template x-for="department in filteredDepartments" :key="department.id">

                                        <button type="button" @click="chooseDepartment(department)" role="option"
                                            :aria-selected="selected == department.id" class="flex w-full items-center justify-between px-3 py-2.5
                       text-left text-xs text-slate-700
                       hover:bg-sky-50 hover:text-[#073B65]
                       transition-colors">

                                            <span x-text="department.name"></span>

                                            <svg x-show="selected == department.id" class="h-4 w-4 text-[#019ed5]"
                                                fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    d="m5 12 4 4L19 6" />
                                            </svg>

                                        </button>

                                    </template>

                                    <div x-show="filteredDepartments.length === 0"
                                        class="px-3 py-3 text-xs text-slate-400">
                                        No matching departments found.
                                    </div>

                                </div>

                                @error('department_id')
                                <p class="mt-1 text-[11px] font-semibold text-rose-600">
                                    {{ $message }}
                                </p>
                                @enderror

                            </div>
                        </div>
                    </div>

                    <!-- Incident Narrative -->
                    <div class="mt-3.5">
                        <div class="mb-2 flex items-center gap-2">
                            <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">
                                Incident Summary &amp; Narrative
                            </span>
                            <div class="h-px flex-1 bg-slate-100"></div>
                        </div>

                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div>
                                <label for="subject" class="block text-[11px] font-bold text-[#073B65]">
                                    Complaint Subject <span class="text-rose-600">*</span>
                                </label>
                                <input id="subject" type="text" wire:model="subject" maxlength="200"
                                    placeholder="e.g. Delayed exam transcript issuance" @error('subject')
                                    aria-invalid="true" aria-describedby="subject-error" @enderror
                                    class="mt-1 block w-full rounded-xl border border-slate-200 bg-slate-50/60 px-3 py-2 text-xs text-slate-800 placeholder:text-slate-400 transition-colors hover:border-slate-300 focus:border-[#019ed5] focus:bg-white focus:outline-none focus:ring-[3px] focus:ring-[#019ed5]/15 sm:text-sm" />
                                @error('subject')
                                <p id="subject-error" class="mt-1 text-[11px] font-semibold text-rose-600">{{ $message
                                    }}</p>
                                @enderror
                            </div>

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
                                    class="mt-1 block w-full rounded-xl border border-slate-200 bg-slate-50/60 px-3 py-2 text-xs text-slate-800 transition-colors hover:border-slate-300 focus:border-[#019ed5] focus:bg-white focus:outline-none focus:ring-[3px] focus:ring-[#019ed5]/15 sm:text-sm" />
                                @error('incident_date')
                                <p id="incident-date-error" class="mt-1 text-[11px] font-semibold text-rose-600">{{
                                    $message }}</p>
                                @enderror
                            </div>

                            <div class="sm:col-span-2" x-data="{ count: ($wire.description ?? '').length }"
                                x-init="$watch('$wire.description', value => count = (value ?? '').length)">
                                <div class="flex items-center justify-between">
                                    <label for="description" class="block text-[11px] font-bold text-[#073B65]">
                                        Detailed Description <span class="text-rose-600">*</span>
                                    </label>
                                    <span class="text-[11px] font-medium text-slate-400 tabular-nums">
                                        <span x-text="count">0</span> / 5000 characters
                                    </span>
                                </div>

                                <textarea id="description" rows="4" maxlength="5000" wire:model="description"
                                    x-on:input="count = $event.target.value.length"
                                    placeholder="Describe what happened clearly, including dates, locations, reference numbers, or prior steps taken..."
                                    @error('description') aria-invalid="true" aria-describedby="description-error"
                                    @enderror
                                    class="mt-1 block w-full rounded-xl border border-slate-200 bg-slate-50/60 px-3 py-2 text-xs leading-relaxed text-slate-800 placeholder:text-slate-400 transition-colors hover:border-slate-300 focus:border-[#019ed5] focus:bg-white focus:outline-none focus:ring-[3px] focus:ring-[#019ed5]/15 sm:text-sm"></textarea>

                                <div
                                    class="mt-1.5 flex items-center gap-1.5 rounded-lg border border-slate-200/70 bg-slate-50/80 px-3 py-1.5 text-[11px] text-slate-500">
                                    <svg class="h-3.5 w-3.5 shrink-0 text-[#019ed5]" fill="none" viewBox="0 0 24 24"
                                        stroke-width="2" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="m11.25 11.25.041-.02a.75.75 0 0 1 1.063.852l-.708 2.836a.75.75 0 0 0 1.063.853l.041-.021M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9-3.75h.008v.008H12V8.25Z" />
                                    </svg>
                                    <span>
                                        <strong class="font-semibold text-slate-700">Tip:</strong> Include dates,
                                        campus/office locations, or reference numbers for faster resolution (minimum 20
                                        characters).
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

            <!-- CARD 3: SUPPORTING ATTACHMENTS & SUBMIT -->
            <div
                class="group overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm transition-all duration-200 hover:border-slate-300/80">
                <div class="h-1 w-full bg-gradient-to-r from-[#073B65] via-[#0a4d82] to-[#019ed5]"></div>

                <div class="p-4 sm:p-5">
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
                                        class="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold text-slate-500">
                                        Optional · Max 5 files
                                    </span>
                                </div>
                                <p class="mt-0.5 text-[11px] text-slate-500">
                                    JPG, PNG, PDF, DOC, or DOCX up to 5MB each.
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="mt-3.5 space-y-3">
                        <label
                            class="flex cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed border-slate-200 bg-slate-50/60 px-4 py-5 text-center transition hover:border-[#019ed5] hover:bg-sky-50/40">
                            <svg class="mb-1.5 h-6 w-6 text-[#019ed5]" fill="none" viewBox="0 0 24 24"
                                stroke-width="1.8" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M12 16.5V9.75m0 0 3 3m-3-3-3 3M6.75 19.5a4.5 4.5 0 0 1-1.41-8.775 5.25 5.25 0 0 1 10.233-2.33 3 3 0 0 1 3.758 3.848A3.752 3.752 0 0 1 18 19.5H6.75Z" />
                            </svg>
                            <span wire:loading.remove wire:target="newAttachments"
                                class="text-xs font-bold text-[#073B65]">
                                Click to choose files
                            </span>
                            <span wire:loading wire:target="newAttachments" class="text-xs font-bold text-[#019ed5]">
                                Uploading files...
                            </span>
                            <span class="mt-0.5 text-[11px] text-slate-500">
                                {{ count($attachments) }} / 5 attached
                            </span>
                            <input type="file" wire:model="newAttachments" multiple
                                accept=".jpg,.jpeg,.png,.pdf,.doc,.docx" class="sr-only" />
                        </label>

                        @error('newAttachments')
                        <p class="text-[11px] font-semibold text-rose-600">{{ $message }}</p>
                        @enderror
                        @error('newAttachments.*')
                        <p class="text-[11px] font-semibold text-rose-600">{{ $message }}</p>
                        @enderror

                        @if (count($attachments) > 0)
                        <ul class="divide-y divide-slate-100 rounded-xl border border-slate-200/80 bg-white">
                            @foreach ($attachments as $index => $file)
                            <li wire:key="attachment-{{ $index }}"
                                class="flex items-center justify-between gap-2 px-3 py-2 text-xs">
                                <span class="truncate font-medium text-slate-700">
                                    {{ $file->getClientOriginalName() }}
                                </span>
                                <button type="button" wire:click="removeAttachment({{ $index }})"
                                    class="cursor-pointer text-[11px] font-bold text-rose-600 hover:underline">
                                    Remove
                                </button>
                            </li>
                            @endforeach
                        </ul>
                        @endif
                    </div>

                    <div class="mt-5 flex items-center justify-end gap-3 border-t border-slate-100 pt-4">
                        <button type="submit" wire:loading.attr="disabled" wire:target="submit,newAttachments"
                            class="inline-flex cursor-pointer items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-[#073B65] to-[#019ed5] px-6 py-2.5 text-xs font-bold text-white shadow-sm transition hover:opacity-95 disabled:cursor-not-allowed disabled:opacity-60 sm:text-sm">
                            <svg wire:loading wire:target="submit" class="h-4 w-4 animate-spin text-[#F4C542]"
                                fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                    stroke-width="4" />
                                <path class="opacity-75" fill="currentColor"
                                    d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z" />
                            </svg>
                            <span wire:loading.remove wire:target="submit">Submit Complaint</span>
                            <span wire:loading wire:target="submit">Submitting...</span>
                        </button>
                    </div>
                </div>
            </div>
        </form>
        @endif
    </div>

</div>