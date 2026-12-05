<?php

use App\Mail\ComplaintStatusMail;
use App\Models\Complaint;
use App\Models\Department;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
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

            if (! $complaint->is_anonymous && filled($complaint->submitter_email)) {
                try {
                    Mail::to($complaint->submitter_email)->send(
                        new ComplaintStatusMail($complaint, 'submitted')
                    );
                } catch (\Throwable $e) {
                    Log::warning('Failed to send complaint confirmation email.', [
                        'reference_number' => $complaint->reference_number,
                        'error'            => $e->getMessage(),
                    ]);
                }
            }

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
    <header
        class="sticky top-0 z-50 relative w-full overflow-hidden border-b border-white/10 bg-gradient-to-r from-[#073B65] via-[#075985] to-[#019ed5] shadow-md">
        <!-- Decorative background -->
        <div class="pointer-events-none absolute inset-0 opacity-10">
            <div class="absolute -right-20 -top-20 h-64 w-64 rounded-full border-[30px] border-white"></div>
            <div class="absolute -right-5 -bottom-32 h-72 w-72 rounded-full border-[20px] border-white"></div>
        </div>

        <div class="relative mx-auto flex max-w-6xl items-center justify-between px-4 py-1 sm:px-8 lg:px-10">

            <!-- Logo and branding -->
            <div class="flex min-w-0 items-center gap-4">

                <!-- Logo container -->
                <div
                    class="group relative flex h-14 w-14 shrink-0 items-center justify-center rounded-xl border border-white/40 bg-gradient-to-br from-white via-white to-sky-50 p-1.5 shadow-md shadow-[#04233d]/30 ring-2 ring-white/15 transition-all duration-300 hover:scale-105 hover:ring-white/25 sm:h-16 sm:w-16">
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

                        <p class="text-[10px] font-semibold uppercase tracking-[0.18em] text-white/80 sm:text-xs">
                            Complaint and Feedback Management Portal
                        </p>
                    </div>
                    <p class="mt-1 hidden text-xs text-sky-100 sm:block">
                        Listening to you. Improving our services.
                    </p>
                </div>
            </div>

            <!-- Right side: Promise & Admin Login -->
            <div class="hidden md:flex items-center gap-3">

                <!-- Your voice matters card -->
                <div
                    class="flex items-center gap-3 rounded-xl border border-white/15 bg-white/10 px-3.5 py-2.5 backdrop-blur-sm transition hover:bg-white/15">
                    <div
                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#019ed5]/25 ring-1 ring-white/20">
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
                        <p class="mt-0.5 text-[11px] leading-tight text-sky-100">
                            We listen. We act.
                        </p>
                    </div>
                </div>

                <!-- Admin Login CTA -->
                <a href="/admin"
                    class="group inline-flex items-center gap-2 rounded-xl border border-[#F4C542]/40 bg-[#04233d]/60 px-4 py-2.5 text-xs font-bold text-white shadow-sm backdrop-blur-sm transition-all duration-200 hover:border-[#F4C542] hover:bg-[#F4C542] hover:text-[#073B65] focus:outline-none focus:ring-2 focus:ring-[#F4C542]/60">
                    <svg xmlns="http://www.w3.org/2000/svg"
                        class="h-4 w-4 text-[#F4C542] transition-colors group-hover:text-[#073B65]" fill="none"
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
    <section class="w-full border-b border-slate-200/80 bg-white px-4 py-2 sm:px-8">
        <div class="mx-auto flex max-w-5xl flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-3">
                <a href="/"
                    class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs font-bold text-[#073B65] transition hover:border-[#019ed5] hover:text-[#019ed5]">
                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M15 19l-7-7 7-7" />
                    </svg>
                    <span>Back</span>
                </a>

                <div>
                    <h1 class="text-lg font-extrabold tracking-tight text-[#073B65] sm:text-xl">
                        Submit a Formal Complaint
                    </h1>
                    <p class="text-xs text-slate-500">
                        Log a concern for review. Fields marked <span class="font-bold text-rose-600">*</span> are
                        required.
                    </p>
                </div>
            </div>

            <a href="/complaints/track"
                class="inline-flex items-center gap-1 text-xs font-bold text-[#019ed5] transition hover:text-[#073B65]">
                <span>Track Status</span>
                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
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
                class="group overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-lg shadow-slate-200/50 transition-all duration-300 hover:border-slate-300/80">
                <div class="h-1.5 w-full bg-gradient-to-r from-[#073B65] via-[#0a4d82] to-[#019ed5]"></div>
                <div class="p-5 sm:p-8">
                    <div
                        class="flex flex-col gap-5 border-b border-slate-100 pb-6 lg:flex-row lg:items-center lg:justify-between">
                        <div class="flex items-start gap-4">
                            <div
                                class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-[#073B65] to-[#0b4f85] text-sm font-extrabold tracking-wider text-white shadow-md shadow-[#073B65]/20">
                                01
                            </div>
                            <div>
                                <div class="flex items-center gap-2">
                                    <h4 class="text-base font-extrabold tracking-tight text-[#073B65] sm:text-lg">
                                        Identity &amp; Privacy Preference
                                    </h4>
                                    <span
                                        class="hidden rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-semibold text-slate-600 sm:inline-block">
                                        Step 1
                                    </span>
                                </div>
                                <p class="mt-1 text-xs leading-relaxed text-slate-500 sm:text-sm">
                                    Share your details for direct follow-up, or switch to anonymous mode.
                                </p>
                            </div>
                        </div>

                        <div
                            class="flex items-center self-start rounded-2xl border border-slate-200/90 bg-slate-100/80 p-1 lg:self-center">
                            <button type="button" wire:click="$set('is_anonymous', false)"
                                class="flex items-center gap-2 rounded-xl px-3.5 py-2 text-xs font-bold transition-all duration-200 {{ ! $is_anonymous ? 'bg-white text-[#073B65] shadow-sm ring-1 ring-slate-200/60' : 'text-slate-500 hover:text-slate-700' }}">
                                Identified
                            </button>
                            <button type="button" wire:click="$set('is_anonymous', true)"
                                class="flex items-center gap-2 rounded-xl px-3.5 py-2 text-xs font-bold transition-all duration-200 {{ $is_anonymous ? 'bg-[#073B65] text-white shadow-sm' : 'text-slate-500 hover:text-slate-700' }}">
                                Anonymous
                            </button>
                        </div>
                    </div>

                    <div class="mt-6 grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <div class="{{ $is_anonymous ? 'sm:col-span-2' : '' }}">
                            <label for="role_type"
                                class="flex items-center justify-between text-xs font-bold text-[#073B65]">
                                <span>Your Relationship with BMA</span>
                                <span class="font-medium text-slate-400">Optional</span>
                            </label>
                            <select id="role_type" wire:model="role_type"
                                class="mt-1.5 block w-full rounded-xl border border-slate-200 bg-slate-50/50 py-2.5 px-3.5 text-sm text-slate-800 focus:border-[#019ed5] focus:bg-white focus:outline-none focus:ring-4 focus:ring-[#019ed5]/15">
                                <option value="">Select your role...</option>
                                @foreach ($this->roles as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('role_type')
                            <p class="mt-1.5 text-xs font-semibold text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        @unless ($is_anonymous)
                        <div>
                            <label for="student_or_staff_id"
                                class="flex items-center justify-between text-xs font-bold text-[#073B65]">
                                <span>Admission / Staff ID</span>
                                <span class="font-medium text-slate-400">Optional</span>
                            </label>
                            <input id="student_or_staff_id" type="text" wire:model="student_or_staff_id"
                                placeholder="e.g. BMA/2026/0123"
                                class="mt-1.5 block w-full rounded-xl border border-slate-200 bg-slate-50/50 py-2.5 px-3.5 text-sm text-slate-800 focus:border-[#019ed5] focus:bg-white focus:outline-none focus:ring-4 focus:ring-[#019ed5]/15" />
                            @error('student_or_staff_id')
                            <p class="mt-1.5 text-xs font-semibold text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="submitter_name" class="block text-xs font-bold text-[#073B65]">
                                Full Name <span class="text-rose-600">*</span>
                            </label>
                            <input id="submitter_name" type="text" wire:model="submitter_name"
                                placeholder="Enter your full name"
                                class="mt-1.5 block w-full rounded-xl border border-slate-200 bg-slate-50/50 py-2.5 px-3.5 text-sm text-slate-800 focus:border-[#019ed5] focus:bg-white focus:outline-none focus:ring-4 focus:ring-[#019ed5]/15" />
                            @error('submitter_name')
                            <p class="mt-1.5 text-xs font-semibold text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="submitter_email" class="block text-xs font-bold text-[#073B65]">
                                Email Address <span class="text-rose-600">*</span>
                            </label>
                            <input id="submitter_email" type="email" wire:model="submitter_email"
                                placeholder="you@example.com"
                                class="mt-1.5 block w-full rounded-xl border border-slate-200 bg-slate-50/50 py-2.5 px-3.5 text-sm text-slate-800 focus:border-[#019ed5] focus:bg-white focus:outline-none focus:ring-4 focus:ring-[#019ed5]/15" />
                            @error('submitter_email')
                            <p class="mt-1.5 text-xs font-semibold text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="sm:col-span-2">
                            <label for="submitter_phone"
                                class="flex items-center justify-between text-xs font-bold text-[#073B65]">
                                <span>Phone Number</span>
                                <span class="font-medium text-slate-400">Optional</span>
                            </label>
                            <input id="submitter_phone" type="text" wire:model="submitter_phone"
                                placeholder="e.g. +254 7XX XXX XXX"
                                class="mt-1.5 block w-full rounded-xl border border-slate-200 bg-slate-50/50 py-2.5 px-3.5 text-sm text-slate-800 focus:border-[#019ed5] focus:bg-white focus:outline-none focus:ring-4 focus:ring-[#019ed5]/15" />
                            @error('submitter_phone')
                            <p class="mt-1.5 text-xs font-semibold text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                        @endunless
                    </div>
                </div>
            </div>

            <!-- CARD 2: COMPLAINT DETAILS & DEPARTMENT ROUTING -->
            <div
                class="group overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-lg shadow-slate-200/50 transition-all duration-300 hover:border-slate-300/80">
                <div class="h-1.5 w-full bg-gradient-to-r from-[#073B65] via-[#0a4d82] to-[#019ed5]"></div>
                <div class="p-5 sm:p-8">
                    <div class="flex items-start gap-4 border-b border-slate-100 pb-6">
                        <div
                            class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-[#073B65] to-[#0b4f85] text-sm font-extrabold tracking-wider text-white shadow-md shadow-[#073B65]/20">
                            02
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <h4 class="text-base font-extrabold tracking-tight text-[#073B65] sm:text-lg">
                                    Complaint Details &amp; Routing
                                </h4>
                                <span
                                    class="hidden rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-semibold text-slate-600 sm:inline-block">
                                    Step 2
                                </span>
                            </div>
                            <p class="mt-1 text-xs leading-relaxed text-slate-500 sm:text-sm">
                                Choose the category and department, then describe what happened clearly.
                            </p>
                        </div>
                    </div>

                    <div class="mt-6 grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <div>
                            <label for="category" class="block text-xs font-bold text-[#073B65]">
                                Complaint Category <span class="text-rose-600">*</span>
                            </label>
                            <select id="category" wire:model="category"
                                class="mt-1.5 block w-full rounded-xl border border-slate-200 bg-slate-50/50 py-2.5 px-3.5 text-sm text-slate-800 focus:border-[#019ed5] focus:bg-white focus:outline-none focus:ring-4 focus:ring-[#019ed5]/15">
                                <option value="">Select a category...</option>
                                @foreach ($this->categories as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('category')
                            <p class="mt-1.5 text-xs font-semibold text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="department_id" class="block text-xs font-bold text-[#073B65]">
                                Relevant Department <span class="text-rose-600">*</span>
                            </label>
                            <select id="department_id" wire:model="department_id"
                                class="mt-1.5 block w-full rounded-xl border border-slate-200 bg-slate-50/50 py-2.5 px-3.5 text-sm text-slate-800 focus:border-[#019ed5] focus:bg-white focus:outline-none focus:ring-4 focus:ring-[#019ed5]/15">
                                <option value="">Select a department...</option>
                                @foreach ($this->departments as $department)
                                <option value="{{ $department->id }}">{{ $department->name }}</option>
                                @endforeach
                            </select>
                            @error('department_id')
                            <p class="mt-1.5 text-xs font-semibold text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="subject" class="block text-xs font-bold text-[#073B65]">
                                Complaint Subject <span class="text-rose-600">*</span>
                            </label>
                            <input id="subject" type="text" wire:model="subject"
                                placeholder="Brief summary of the issue"
                                class="mt-1.5 block w-full rounded-xl border border-slate-200 bg-slate-50/50 py-2.5 px-3.5 text-sm text-slate-800 focus:border-[#019ed5] focus:bg-white focus:outline-none focus:ring-4 focus:ring-[#019ed5]/15" />
                            @error('subject')
                            <p class="mt-1.5 text-xs font-semibold text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="incident_date"
                                class="flex items-center justify-between text-xs font-bold text-[#073B65]">
                                <span>Date of Incident</span>
                                <span class="font-medium text-slate-400">Optional</span>
                            </label>
                            <input id="incident_date" type="date" wire:model="incident_date"
                                max="{{ now()->toDateString() }}"
                                class="mt-1.5 block w-full rounded-xl border border-slate-200 bg-slate-50/50 py-2.5 px-3.5 text-sm text-slate-800 focus:border-[#019ed5] focus:bg-white focus:outline-none focus:ring-4 focus:ring-[#019ed5]/15" />
                            @error('incident_date')
                            <p class="mt-1.5 text-xs font-semibold text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="sm:col-span-2">
                            <label for="description" class="block text-xs font-bold text-[#073B65]">
                                Detailed Description <span class="text-rose-600">*</span>
                            </label>
                            <textarea id="description" rows="5" wire:model="description"
                                placeholder="Provide relevant dates, locations, reference numbers, and what happened..."
                                class="mt-1.5 block w-full rounded-xl border border-slate-200 bg-slate-50/50 py-2.5 px-3.5 text-sm text-slate-800 focus:border-[#019ed5] focus:bg-white focus:outline-none focus:ring-4 focus:ring-[#019ed5]/15"></textarea>
                            @error('description')
                            <p class="mt-1.5 text-xs font-semibold text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>
            </div>

            <!-- CARD 3: SUPPORTING EVIDENCE -->
            <div
                class="group overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-lg shadow-slate-200/50 transition-all duration-300 hover:border-slate-300/80">
                <div class="h-1.5 w-full bg-gradient-to-r from-[#073B65] via-[#0a4d82] to-[#019ed5]"></div>
                <div class="p-5 sm:p-8">
                    <div class="flex items-start gap-4 border-b border-slate-100 pb-6">
                        <div
                            class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-[#073B65] to-[#0b4f85] text-sm font-extrabold tracking-wider text-white shadow-md shadow-[#073B65]/20">
                            03
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <h4 class="text-base font-extrabold tracking-tight text-[#073B65] sm:text-lg">
                                    Supporting Attachments
                                </h4>
                                <span
                                    class="hidden rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-semibold text-slate-600 sm:inline-block">
                                    Optional
                                </span>
                            </div>
                            <p class="mt-1 text-xs leading-relaxed text-slate-500 sm:text-sm">
                                Attach up to 5 files (JPG, PNG, PDF, DOC, DOCX; max 5MB each).
                            </p>
                        </div>
                    </div>

                    <div class="mt-6">
                        <label for="newAttachments"
                            class="flex cursor-pointer flex-col items-center justify-center rounded-2xl border-2 border-dashed border-slate-300 bg-slate-50/60 px-6 py-6 text-center transition hover:border-[#019ed5] hover:bg-sky-50/40">
                            <svg class="h-8 w-8 text-[#019ed5]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                            </svg>
                            <span class="mt-2 text-xs font-bold text-[#073B65] sm:text-sm">
                                Click to choose files
                            </span>
                            <span class="mt-1 text-[11px] text-slate-500">
                                JPG, JPEG, PNG, PDF, DOC, DOCX &bull; Up to 5 files &bull; Max 5MB each
                            </span>
                            <input id="newAttachments" type="file" wire:model="newAttachments" multiple
                                accept=".jpg,.jpeg,.png,.pdf,.doc,.docx" class="sr-only" />
                        </label>

                        <div wire:loading wire:target="newAttachments"
                            class="mt-2 text-xs font-semibold text-[#019ed5]">
                            Uploading file(s)...
                        </div>

                        @error('newAttachments')
                        <p class="mt-1.5 text-xs font-semibold text-rose-600">{{ $message }}</p>
                        @enderror
                        @error('newAttachments.*')
                        <p class="mt-1.5 text-xs font-semibold text-rose-600">{{ $message }}</p>
                        @enderror
                        @error('attachments')
                        <p class="mt-1.5 text-xs font-semibold text-rose-600">{{ $message }}</p>
                        @enderror
                        @error('attachments.*')
                        <p class="mt-1.5 text-xs font-semibold text-rose-600">{{ $message }}</p>
                        @enderror

                        @if (count($attachments) > 0)
                        <ul class="mt-4 space-y-2">
                            @foreach ($attachments as $index => $file)
                            <li
                                class="flex items-center justify-between rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-xs">
                                <span class="truncate font-semibold text-slate-700">
                                    {{ $file->getClientOriginalName() }}
                                </span>
                                <button type="button" wire:click="removeAttachment({{ $index }})"
                                    class="ml-3 shrink-0 font-bold text-rose-600 hover:text-rose-800">
                                    Remove
                                </button>
                            </li>
                            @endforeach
                        </ul>
                        @endif
                    </div>
                </div>
            </div>

            <!-- SUBMIT ACTION BAR -->
            <!-- SUBMIT ACTION BAR -->
            <div
                class="flex flex-col gap-3 rounded-3xl border border-slate-200/80 bg-white p-5 shadow-lg shadow-slate-200/50 sm:flex-row sm:items-center sm:justify-between sm:px-8 sm:py-6">
                <p class="text-xs text-slate-500">
                    <span wire:loading.remove wire:target="submit,newAttachments">
                        Please verify your details before submitting.
                    </span>
                    <span wire:loading.inline-flex wire:target="submit"
                        class="items-center gap-1.5 font-semibold text-[#073B65]">
                        <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-[#019ed5]"></span>
                        Logging your complaint and sending confirmation...
                    </span>
                    <span wire:loading.inline-flex wire:target="newAttachments"
                        class="items-center gap-1.5 font-semibold text-[#019ed5]">
                        <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-[#019ed5]"></span>
                        Uploading attachment(s), please wait...
                    </span>
                </p>

                <button type="submit" wire:loading.attr="disabled" wire:target="submit,newAttachments"
                    aria-live="polite"
                    class="group inline-flex w-full cursor-pointer items-center justify-center gap-2.5 rounded-xl bg-gradient-to-r from-[#073B65] to-[#0a4d82] px-7 py-3.5 text-sm font-bold text-white shadow-md shadow-[#073B65]/20 transition-all duration-200 hover:-translate-y-0.5 hover:from-[#052e50] hover:to-[#073B65] hover:shadow-lg hover:shadow-[#073B65]/25 focus:outline-none focus:ring-4 focus:ring-[#019ed5]/25 active:translate-y-0 disabled:translate-y-0 disabled:cursor-not-allowed disabled:opacity-75 sm:w-auto">
                    {{-- Default State --}}
                    <span wire:loading.remove wire:target="submit" class="inline-flex items-center gap-2">
                        <span>Submit Complaint</span>
                        <svg class="h-4 w-4 text-[#F4C542] transition-transform duration-200 group-hover:translate-x-0.5"
                            fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                        </svg>
                    </span>

                    {{-- Submitting State with Spinner --}}
                    <span wire:loading.inline-flex wire:target="submit" class="items-center gap-2.5">
                        <svg class="h-4 w-4 animate-spin text-[#F4C542]" xmlns="http://www.w3.org/2000/svg" fill="none"
                            viewBox="0 0 24 24" aria-hidden="true">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3">
                            </circle>
                            <path class="opacity-90" fill="currentColor"
                                d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                            </path>
                        </svg>
                        <span>Submitting Complaint...</span>
                    </span>
                </button>
            </div>
        </form>
        @endif
    </div>
</div>