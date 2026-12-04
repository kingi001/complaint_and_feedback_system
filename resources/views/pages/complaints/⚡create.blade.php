<?php

use App\Models\Complaint;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use Illuminate\Support\Facades\Http;
use App\Mail\ComplaintStatusMail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

new #[Title('Submit a Complaint — Bandari Maritime Academy')] class extends Component
{
    public string $turnstileToken = '';
    use WithFileUploads;

    // Step 1: Privacy & Submitter Details (maps to `complaints` columns)
    public bool $is_anonymous = false;
    public string $role_type = '';
    public string $student_or_staff_id = '';
    public string $submitter_name = '';
    public string $submitter_email = '';
    public string $submitter_phone = '';

    // Step 2: Complaint Details (maps to `complaints` columns)
    public string $category = '';
    public string $department = '';
    public string $subject = '';
    public string $incident_date = '';
    public string $description = '';

    // Step 3: Supporting Evidence (maps to `complaint_attachments`)
    public array $attachments = [];
    public array $newAttachments = [];

    // Confirmation State
    public ?string $submittedReference = null;
    public bool $submittedAnonymously = false;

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
            'department'    => ['nullable', 'string', 'max:120'],
            'subject'       => ['required', 'string', 'min:5', 'max:200'],
            'incident_date' => ['nullable', 'date', 'before_or_equal:today'],
            'description'   => ['required', 'string', 'min:20', 'max:5000'],
            'attachments'   => ['array', 'max:5'],
            'attachments.*' => ['file', 'mimes:jpg,jpeg,png,pdf,doc,docx', 'max:5120'],
            'turnstileToken' => ['required', 'string']
        ]);
    }
    protected function messages(): array
    {
        return [
            'submitter_name.required'  => 'Please enter your full name, or toggle "Submit Anonymously" above.',
            'submitter_email.required' => 'Please provide an email address so we can send status updates.',
            'category.required'        => 'Please select the category that best matches your complaint.',
            'subject.required'         => 'Please enter a short summary subject for your complaint.',
            'description.required'     => 'Please describe your complaint in detail.',
            'description.min'          => 'Please provide at least 20 characters so our team has enough context.',
            'incident_date.before_or_equal' => 'The incident date cannot be in the future.',
            'turnstileToken.required' => 'Please complete the security verification check before submitting.',
        ];
    }
    protected function verifyTurnstileToken(): bool
    {
    $secret = config('services.turnstile.secret_key');

    if (blank($secret)) {
        return false;
    }
    $response = Http::asForm()
        ->timeout(10)
        ->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
            'secret'   => $secret,
            'response' => $this->turnstileToken,
            'remoteip' => request()->ip(),
        ]);
    if (! $response->successful()) {
        return false;
    }
    return (bool) data_get($response->json(), 'success', false);
    }
    public function submit(): void
    {
        $validated = $this->validate();
        if (! $this->verifyTurnstileToken()) {
        $this->addError('turnstileToken', 'Security verification failed or expired. Please complete the check again.');
        $this->turnstileToken = '';
        $this->dispatch('reset-turnstile');
        return;
    }
        $complaint = DB::transaction(function () use ($validated) {
            $complaint = Complaint::create([
                'is_anonymous'        => $this->is_anonymous,
                'role_type'           => $validated['role_type'] ?: null,
                'submitter_name'      => $this->is_anonymous ? null : ($validated['submitter_name'] ?: null),
                'submitter_email'     => $this->is_anonymous ? null : ($validated['submitter_email'] ?: null),
                'submitter_phone'     => $this->is_anonymous ? null : ($validated['submitter_phone'] ?: null),
                'student_or_staff_id' => $this->is_anonymous ? null : ($validated['student_or_staff_id'] ?: null),
                'category'            => $validated['category'],
                'department'          => $validated['department'] ?: null,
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
        $this->submittedReference = $reference;
        $this->submittedAnonymously = $wasAnonymous;
        $this->dispatch('reset-turnstile');
    }
    public function submitAnother(): void
    {
        $this->reset();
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
                <!-- Logo container -->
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

            <!-- Right side message -->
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
                    <span></span>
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
            <!-- Brand Tricolor Gradient Top Bar -->
            <div class="h-1.5 w-full bg-gradient-to-r from-[#073B65] via-[#019ed5] to-[#F4C542]"></div>

            <div class="p-6 text-center sm:p-10">
                <!-- Elevated Success Badge -->
                <div
                    class="relative mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white shadow-lg shadow-emerald-500/25 ring-4 ring-emerald-50">
                    <svg class="h-8 w-8" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                </div>
                <!-- Status Pill -->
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
                <!-- Reference Number Ticket Box with Copy-to-Clipboard -->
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
                                <svg x-show="!copied" class="h-4 w-4" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                                </svg>
                                <svg x-show="copied" x-cloak class="h-4 w-4 text-emerald-600" fill="none"
                                    stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                </svg>
                                <span x-text="copied ? 'Copied!' : 'Copy'">Copy</span>
                            </button>
                        </div>
                    </div>
                    <!-- Dashed Receipt Footer Note -->
                    <div
                        class="border-t border-dashed border-sky-200/90 bg-sky-50/40 px-5 py-3 text-xs leading-relaxed text-slate-600">
                        @if ($submittedAnonymously)
                        <span class="inline-flex items-center gap-1.5 font-semibold text-[#073B65]">
                            <svg class="h-3.5 w-3.5 shrink-0 text-[#019ed5]" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                            </svg>
                            Anonymous Submission:
                        </span>
                        Save this code now&mdash;it is the only way to check your progress.
                        @else
                        Keep this reference number safe to check updates on our tracking portal anytime.
                        @endif
                    </div>
                </div>
                <!-- Next Actions -->
                <div class="mt-8 flex flex-col items-center justify-center gap-3 sm:flex-row">
                    <a href="/complaints/track?ref={{ urlencode($submittedReference) }}"
                        class="group inline-flex w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-[#073B65] to-[#0a4d82] px-6 py-3.5 text-xs font-bold text-white shadow-md shadow-[#073B65]/20 transition-all duration-150 hover:from-[#052e50] hover:to-[#073B65] focus:outline-none focus:ring-4 focus:ring-[#019ed5]/20 sm:w-auto sm:text-sm">
                        <span>Track Complaint Progress</span>
                        <svg class="h-4 w-4 transition-transform duration-150 group-hover:translate-x-0.5" fill="none"
                            stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                        </svg>
                    </a>
                    <button type="button" wire:click="submitAnother"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-xl border border-slate-200 bg-slate-50/70 px-5 py-3.5 text-xs font-bold text-[#073B65] transition-all duration-150 hover:border-slate-300 hover:bg-slate-100 focus:outline-none focus:ring-4 focus:ring-slate-100 sm:w-auto sm:text-sm">
                        <svg class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                            stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                        </svg>
                        <span>Submit Another Complaint</span>
                    </button>
                </div>
            </div>
        </div>
        @else
        <!-- ========================================================= -->
        <!-- COMPLAINT SUBMISSION FORM                                 -->
        <!-- ========================================================= -->
        <form wire:submit="submit" class="space-y-2" novalidate>
            <!-- Global Validation Alert Banner -->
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
                    <p class="mt-0.5 text-rose-700">Some required information is missing or needs correction.</p>
                </div>
            </div>
            @endif
            <!-- CARD 1: PRIVACY & SUBMITTER INFORMATION -->
            <div
                class="group overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-lg shadow-slate-200/50 transition-all duration-300 hover:border-slate-300/80">
                <!-- Refined Gradient Top Accent Bar -->
                <div class="h-1.5 w-full bg-gradient-to-r from-[#073B65] via-[#0a4d82] to-[#019ed5]"></div>
                <div class="p-5 sm:p-8">
                    <!-- Card Header + Privacy Mode Segmented Control -->
                    <div
                        class="flex flex-col gap-5 border-b border-slate-100 pb-6 lg:flex-row lg:items-center lg:justify-between">
                        <div class="flex items-start gap-4">
                            <!-- Step Badge -->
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
                        <!-- Interactive Privacy Mode Switcher -->
                        <div
                            class="flex items-center self-start rounded-2xl border border-slate-200/90 bg-slate-100/80 p-1 lg:self-center">
                            <button type="button" wire:click="$set('is_anonymous', false)"
                                class="flex items-center gap-2 rounded-xl px-3.5 py-2 text-xs font-bold transition-all duration-200 {{ ! $is_anonymous ? 'bg-white text-[#073B65] shadow-sm ring-1 ring-slate-200/60' : 'text-slate-500 hover:text-slate-700' }}">
                                <svg class="h-3.5 w-3.5 {{ ! $is_anonymous ? 'text-[#019ed5]' : 'text-slate-400' }}"
                                    fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                </svg>
                                Identified
                            </button>
                            <button type="button" wire:click="$set('is_anonymous', true)"
                                class="flex items-center gap-2 rounded-xl px-3.5 py-2 text-xs font-bold transition-all duration-200 {{ $is_anonymous ? 'bg-[#073B65] text-white shadow-sm' : 'text-slate-500 hover:text-slate-700' }}">
                                <svg class="h-3.5 w-3.5 {{ $is_anonymous ? 'text-[#019ed5]' : 'text-slate-400' }}"
                                    fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                </svg>
                                Anonymous
                            </button>
                        </div>
                    </div>
                    <!-- Form Fields Grid -->
                    <div class="mt-6 grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <!-- Role Type (Always available even when anonymous for statistical insight) -->
                        <div class="{{ $is_anonymous ? 'sm:col-span-2' : '' }}">
                            <label for="role_type"
                                class="flex items-center justify-between text-xs font-bold text-[#073B65]">
                                <span>Your Relationship with BMA</span>
                                <span class="font-medium text-slate-400">Optional</span>
                            </label>
                            <div class="relative mt-1.5">
                                <select id="role_type" wire:model="role_type"
                                    class="block w-full appearance-none rounded-xl border border-slate-200 bg-slate-50/50 py-2.5 pl-3.5 pr-10 text-sm text-slate-800 transition-all duration-150 hover:border-slate-300 focus:border-[#019ed5] focus:bg-white focus:outline-none focus:ring-4 focus:ring-[#019ed5]/15">
                                    <option value="">Select your role...</option>
                                    @foreach ($this->roles as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                                <div
                                    class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-400">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                        stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                    </svg>
                                </div>
                            </div>
                            @error('role_type')
                            <p class="mt-1.5 flex items-center gap-1 text-xs font-semibold text-rose-600">
                                <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd"
                                        d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z"
                                        clip-rule="evenodd" />
                                </svg>
                                {{ $message }}
                            </p>
                            @enderror
                        </div>

                        @if (! $is_anonymous)
                        <!-- Student / Staff ID -->
                        <div>
                            <label for="student_or_staff_id"
                                class="flex items-center justify-between text-xs font-bold text-[#073B65]">
                                <span>Admission / Staff ID</span>
                                <span class="font-medium text-slate-400">Optional</span>
                            </label>
                            <div class="relative mt-1.5">
                                <div
                                    class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                        stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2" />
                                    </svg>
                                </div>
                                <input id="student_or_staff_id" type="text" wire:model="student_or_staff_id"
                                    placeholder="e.g. BMA/2026/0412"
                                    class="block w-full rounded-xl border border-slate-200 bg-slate-50/50 py-2.5 pl-10 pr-3.5 text-sm text-slate-800 placeholder:text-slate-400 transition-all duration-150 hover:border-slate-300 focus:border-[#019ed5] focus:bg-white focus:outline-none focus:ring-4 focus:ring-[#019ed5]/15" />
                            </div>
                            @error('student_or_staff_id')
                            <p class="mt-1.5 flex items-center gap-1 text-xs font-semibold text-rose-600">
                                <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd"
                                        d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z"
                                        clip-rule="evenodd" />
                                </svg>
                                {{ $message }}
                            </p>
                            @enderror
                        </div>

                        <!-- Full Name -->
                        <div>
                            <label for="submitter_name" class="block text-xs font-bold text-[#073B65]">
                                Full Name <span class="text-rose-500">*</span>
                            </label>
                            <div class="relative mt-1.5">
                                <div
                                    class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                        stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                    </svg>
                                </div>
                                <input id="submitter_name" type="text" wire:model="submitter_name"
                                    placeholder="Enter your full name"
                                    class="block w-full rounded-xl border @error('submitter_name') border-rose-400 bg-rose-50/40 @else border-slate-200 bg-slate-50/50 hover:border-slate-300 @enderror py-2.5 pl-10 pr-3.5 text-sm text-slate-800 placeholder:text-slate-400 transition-all duration-150 focus:border-[#019ed5] focus:bg-white focus:outline-none focus:ring-4 focus:ring-[#019ed5]/15" />
                            </div>
                            @error('submitter_name')
                            <p class="mt-1.5 flex items-center gap-1 text-xs font-semibold text-rose-600">
                                <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd"
                                        d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z"
                                        clip-rule="evenodd" />
                                </svg>
                                {{ $message }}
                            </p>
                            @enderror
                        </div>

                        <!-- Email Address -->
                        <div>
                            <label for="submitter_email" class="block text-xs font-bold text-[#073B65]">
                                Email Address <span class="text-rose-500">*</span>
                            </label>
                            <div class="relative mt-1.5">
                                <div
                                    class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                        stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                    </svg>
                                </div>
                                <input id="submitter_email" type="email" wire:model="submitter_email"
                                    placeholder="you@example.com"
                                    class="block w-full rounded-xl border @error('submitter_email') border-rose-400 bg-rose-50/40 @else border-slate-200 bg-slate-50/50 hover:border-slate-300 @enderror py-2.5 pl-10 pr-3.5 text-sm text-slate-800 placeholder:text-slate-400 transition-all duration-150 focus:border-[#019ed5] focus:bg-white focus:outline-none focus:ring-4 focus:ring-[#019ed5]/15" />
                            </div>
                            @error('submitter_email')
                            <p class="mt-1.5 flex items-center gap-1 text-xs font-semibold text-rose-600">
                                <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd"
                                        d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z"
                                        clip-rule="evenodd" />
                                </svg>
                                {{ $message }}
                            </p>
                            @enderror
                        </div>

                        <!-- Phone Number -->
                        <div class="sm:col-span-2">
                            <label for="submitter_phone"
                                class="flex items-center justify-between text-xs font-bold text-[#073B65]">
                                <span>Phone Number</span>
                                <span class="font-medium text-slate-400">Optional &mdash; for urgent
                                    clarification</span>
                            </label>
                            <div class="relative mt-1.5">
                                <div
                                    class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                        stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                                    </svg>
                                </div>
                                <input id="submitter_phone" type="tel" wire:model="submitter_phone"
                                    placeholder="e.g. +254 712 345 678"
                                    class="block w-full rounded-xl border border-slate-200 bg-slate-50/50 py-2.5 pl-10 pr-3.5 text-sm text-slate-800 placeholder:text-slate-400 transition-all duration-150 hover:border-slate-300 focus:border-[#019ed5] focus:bg-white focus:outline-none focus:ring-4 focus:ring-[#019ed5]/15" />
                            </div>
                            @error('submitter_phone')
                            <p class="mt-1.5 flex items-center gap-1 text-xs font-semibold text-rose-600">
                                <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd"
                                        d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z"
                                        clip-rule="evenodd" />
                                </svg>
                                {{ $message }}
                            </p>
                            @enderror
                        </div>
                        @else
                        <!-- Anonymous Reassurance Banner -->
                        <div
                            class="relative overflow-hidden rounded-2xl border border-sky-200/80 bg-gradient-to-br from-sky-50/90 via-white to-sky-50/40 p-5 sm:col-span-2">
                            <div class="flex items-start gap-4">
                                <div
                                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#019ed5]/15 text-[#073B65]">
                                    <svg class="h-5 w-5 text-[#019ed5]" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                    </svg>
                                </div>
                                <div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p class="text-sm font-extrabold text-[#073B65]">
                                            Anonymous Mode Active
                                        </p>
                                        <span
                                            class="rounded-md bg-emerald-100/80 px-2 py-0.5 text-[11px] font-bold text-emerald-800">
                                            Identity Protected
                                        </span>
                                    </div>
                                    <p class="mt-1 text-xs leading-relaxed text-slate-600 sm:text-sm">
                                        Your name, email, phone number, and ID will <span
                                            class="font-semibold text-[#073B65]">not</span> be recorded. Upon
                                        submission, you will receive a unique tracking reference number to follow up
                                        privately.
                                    </p>
                                </div>
                            </div>
                        </div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- CARD 2: COMPLAINT DETAILS & ATTACHMENTS -->
            <div
                class="group overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-lg shadow-slate-200/50 transition-all duration-300 hover:border-slate-300/80">
                <!-- Refined Gradient Top Accent Bar -->
                <div class="h-1.5 w-full bg-gradient-to-r from-[#073B65] via-[#019ed5] to-[#38bdf8]"></div>

                <div class="p-5 sm:p-8">
                    <!-- Card Header -->
                    <div class="flex items-start gap-4 border-b border-slate-100 pb-6">
                        <!-- Step Badge -->
                        <div
                            class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-[#073B65] to-[#019ed5] text-sm font-extrabold tracking-wider text-white shadow-md shadow-[#019ed5]/20">
                            02
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <h2 class="text-base font-extrabold tracking-tight text-[#073B65] sm:text-lg">
                                    Complaint Details &amp; Supporting Evidence
                                </h2>
                                <span
                                    class="hidden rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-semibold text-slate-600 sm:inline-block">
                                    Step 2
                                </span>
                            </div>
                            <p class="mt-1 text-xs leading-relaxed text-slate-500 sm:text-sm">
                                Help us route your concern to the right office by providing specific facts.
                            </p>
                        </div>
                    </div>

                    <!-- Form Fields Grid -->
                    <div class="mt-6 grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <!-- Category -->
                        <div>
                            <label for="category" class="block text-xs font-bold text-[#073B65]">
                                Complaint Category <span class="text-rose-500">*</span>
                            </label>
                            <div class="relative mt-1.5">
                                <select id="category" wire:model="category"
                                    class="block w-full appearance-none rounded-xl border @error('category') border-rose-400 bg-rose-50/40 @else border-slate-200 bg-slate-50/50 hover:border-slate-300 @enderror py-2.5 pl-3.5 pr-10 text-sm text-slate-800 transition-all duration-150 focus:border-[#019ed5] focus:bg-white focus:outline-none focus:ring-4 focus:ring-[#019ed5]/15">
                                    <option value="">Select a category...</option>
                                    @foreach ($this->categories as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                                <div
                                    class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-400">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                        stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                    </svg>
                                </div>
                            </div>
                            @error('category')
                            <p class="mt-1.5 flex items-center gap-1 text-xs font-semibold text-rose-600">
                                <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd"
                                        d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z"
                                        clip-rule="evenodd" />
                                </svg>
                                {{ $message }}
                            </p>
                            @enderror
                        </div>

                        <!-- Department / Office -->
                        <div>
                            <label for="department"
                                class="flex items-center justify-between text-xs font-bold text-[#073B65]">
                                <span>Department / Office Involved</span>
                                <span class="font-medium text-slate-400">Optional</span>
                            </label>
                            <div class="relative mt-1.5">
                                <div
                                    class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                        stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                                    </svg>
                                </div>
                                <input id="department" type="text" wire:model="department"
                                    placeholder="e.g. Examinations, Hostels, Finance, Library"
                                    class="block w-full rounded-xl border border-slate-200 bg-slate-50/50 py-2.5 pl-10 pr-3.5 text-sm text-slate-800 placeholder:text-slate-400 transition-all duration-150 hover:border-slate-300 focus:border-[#019ed5] focus:bg-white focus:outline-none focus:ring-4 focus:ring-[#019ed5]/15" />
                            </div>
                            @error('department')
                            <p class="mt-1.5 flex items-center gap-1 text-xs font-semibold text-rose-600">
                                <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd"
                                        d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z"
                                        clip-rule="evenodd" />
                                </svg>
                                {{ $message }}
                            </p>
                            @enderror
                        </div>

                        <!-- Subject -->
                        <div>
                            <label for="subject" class="block text-xs font-bold text-[#073B65]">
                                Subject / Title <span class="text-rose-500">*</span>
                            </label>
                            <div class="relative mt-1.5">
                                <div
                                    class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                        stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z" />
                                    </svg>
                                </div>
                                <input id="subject" type="text" wire:model="subject"
                                    placeholder="Brief summary of the issue"
                                    class="block w-full rounded-xl border @error('subject') border-rose-400 bg-rose-50/40 @else border-slate-200 bg-slate-50/50 hover:border-slate-300 @enderror py-2.5 pl-10 pr-3.5 text-sm text-slate-800 placeholder:text-slate-400 transition-all duration-150 focus:border-[#019ed5] focus:bg-white focus:outline-none focus:ring-4 focus:ring-[#019ed5]/15" />
                            </div>
                            @error('subject')
                            <p class="mt-1.5 flex items-center gap-1 text-xs font-semibold text-rose-600">
                                <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd"
                                        d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z"
                                        clip-rule="evenodd" />
                                </svg>
                                {{ $message }}
                            </p>
                            @enderror
                        </div>

                        <!-- Incident Date -->
                        <div>
                            <label for="incident_date"
                                class="flex items-center justify-between text-xs font-bold text-[#073B65]">
                                <span>Date of Incident</span>
                                <span class="font-medium text-slate-400">Optional</span>
                            </label>
                            <div class="relative mt-1.5">
                                <input id="incident_date" type="date" wire:model="incident_date"
                                    max="{{ now()->toDateString() }}"
                                    class="block w-full rounded-xl border @error('incident_date') border-rose-400 bg-rose-50/40 @else border-slate-200 bg-slate-50/50 hover:border-slate-300 @enderror px-3.5 py-2.5 text-sm text-slate-800 transition-all duration-150 focus:border-[#019ed5] focus:bg-white focus:outline-none focus:ring-4 focus:ring-[#019ed5]/15" />
                            </div>
                            @error('incident_date')
                            <p class="mt-1.5 flex items-center gap-1 text-xs font-semibold text-rose-600">
                                <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd"
                                        d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z"
                                        clip-rule="evenodd" />
                                </svg>
                                {{ $message }}
                            </p>
                            @enderror
                        </div>

                        <!-- Description with Live Character Counter -->
                        <div class="sm:col-span-2"
                            x-data="{ count: $wire.entangle('description').live ? {{ strlen($description) }} : 0 }">
                            <div class="flex items-center justify-between">
                                <label for="description" class="block text-xs font-bold text-[#073B65]">
                                    Detailed Description <span class="text-rose-500">*</span>
                                </label>
                                <span
                                    class="rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-500">
                                    {{ strlen($description) }} / 5,000 chars
                                </span>
                            </div>

                            <textarea id="description" rows="5" wire:model.live.debounce.300ms="description"
                                placeholder="Please explain clearly what happened, where it took place, any reference numbers or individuals involved, and what resolution you expect..."
                                class="mt-1.5 block w-full rounded-xl border @error('description') border-rose-400 bg-rose-50/40 @else border-slate-200 bg-slate-50/50 hover:border-slate-300 @enderror px-3.5 py-2.5 text-sm leading-relaxed text-slate-800 placeholder:text-slate-400 transition-all duration-150 focus:border-[#019ed5] focus:bg-white focus:outline-none focus:ring-4 focus:ring-[#019ed5]/15"></textarea>

                            @error('description')
                            <p class="mt-1.5 flex items-center gap-1 text-xs font-semibold text-rose-600">
                                <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd"
                                        d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z"
                                        clip-rule="evenodd" />
                                </svg>
                                {{ $message }}
                            </p>
                            @enderror
                        </div>

                        <!-- Supporting File Upload Dropzone -->
                        <div class="sm:col-span-2">
                            <div class="flex items-center justify-between">
                                <label for="newAttachments"
                                    class="flex flex-wrap items-center gap-1.5 text-xs font-bold text-[#073B65]">
                                    <span>Supporting Attachments</span>
                                    <span class="font-medium text-slate-400">Optional &mdash; Max 5 files, 5MB
                                        each</span>
                                </label>
                                <span class="rounded-md bg-sky-50 px-2 py-0.5 text-[11px] font-bold text-[#075985]">
                                    {{ count($attachments) }} / 5 attached
                                </span>
                            </div>

                            @if (count($attachments) < 5) <label for="newAttachments"
                                class="mt-2 flex cursor-pointer flex-col items-center justify-center rounded-2xl border-2 border-dashed border-slate-200 bg-gradient-to-b from-slate-50/80 to-white px-4 py-6 text-center transition-all duration-200 hover:border-[#019ed5] hover:bg-sky-50/40">
                                <div
                                    class="flex h-11 w-11 items-center justify-center rounded-2xl bg-sky-50 text-[#019ed5] ring-1 ring-sky-100 transition-transform duration-200 group-hover:scale-105">
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                        stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                                    </svg>
                                </div>
                                <p class="mt-2.5 text-xs font-bold text-[#073B65] sm:text-sm">
                                    Click to upload supporting documents or screenshots
                                </p>
                                <p class="mt-1 text-[11px] text-slate-500">
                                    Accepted formats: PDF, JPG, PNG, DOC, DOCX (up to 5MB per file)
                                </p>
                                <input id="newAttachments" type="file" wire:model="newAttachments" multiple
                                    accept=".jpg,.jpeg,.png,.pdf,.doc,.docx" class="sr-only" />
                                </label>
                                @endif

                                <!-- Upload Progress Indicator -->
                                <div wire:loading wire:target="newAttachments"
                                    class="mt-2.5 inline-flex items-center gap-2 rounded-xl border border-sky-200 bg-sky-50 px-3 py-1.5 text-xs font-bold text-[#075985]">
                                    <svg class="h-4 w-4 animate-spin text-[#019ed5]" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                            stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                                    </svg>
                                    <span>Uploading file(s), please wait...</span>
                                </div>

                                @error('newAttachments')
                                <p class="mt-1.5 flex items-center gap-1 text-xs font-semibold text-rose-600">
                                    <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="currentColor">
                                        <path fill-rule="evenodd"
                                            d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z"
                                            clip-rule="evenodd" />
                                    </svg>
                                    {{ $message }}
                                </p>
                                @enderror
                                @error('newAttachments.*')
                                <p class="mt-1.5 flex items-center gap-1 text-xs font-semibold text-rose-600">
                                    <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="currentColor">
                                        <path fill-rule="evenodd"
                                            d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z"
                                            clip-rule="evenodd" />
                                    </svg>
                                    {{ $message }}
                                </p>
                                @enderror

                                <!-- Attached Files List -->
                                @if (! empty($attachments))
                                <ul class="mt-3 space-y-2">
                                    @foreach ($attachments as $index => $file)
                                    <li wire:key="complaint-file-{{ $index }}"
                                        class="flex items-center justify-between gap-3 rounded-xl border border-slate-200/90 bg-slate-50/70 px-3.5 py-2.5 text-xs transition hover:border-slate-300 hover:bg-white">
                                        <div class="flex min-w-0 items-center gap-2.5">
                                            <span
                                                class="inline-flex shrink-0 rounded-lg bg-[#073B65] px-2 py-1 font-mono text-[10px] font-bold uppercase text-white">
                                                {{ $file->getClientOriginalExtension() ?: 'FILE' }}
                                            </span>
                                            <span class="truncate font-bold text-slate-700">
                                                {{ $file->getClientOriginalName() }}
                                            </span>
                                            <span
                                                class="shrink-0 rounded-md bg-slate-200/70 px-1.5 py-0.5 text-[11px] font-medium text-slate-600">
                                                {{ number_format($file->getSize() / 1024, 1) }} KB
                                            </span>
                                        </div>

                                        <button type="button" wire:click="removeAttachment({{ $index }})"
                                            class="inline-flex shrink-0 items-center gap-1 rounded-lg px-2.5 py-1 text-xs font-bold text-rose-600 transition hover:bg-rose-50 hover:text-rose-700">
                                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24"
                                                stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                            Remove
                                        </button>
                                    </li>
                                    @endforeach
                                </ul>
                                @endif
                        </div>
                    </div>
                </div>
            </div>
            <!-- SECURITY VERIFICATION (CLOUDFLARE TURNSTILE) -->
            <div class="overflow-hidden rounded-2xl border border-slate-200/90 bg-white p-6 shadow-sm sm:px-8 sm:py-5">
                <div wire:ignore x-data="{
            widgetId: null,
            siteKey: @js(config('services.turnstile.site_key')),
            initWidget() {
                if (!this.siteKey || typeof window.turnstile === 'undefined') {
                    setTimeout(() => this.initWidget(), 150);
                    return;
                }

                if (this.widgetId !== null) {
                    window.turnstile.remove(this.widgetId);
                    this.widgetId = null;
                }

                this.widgetId = window.turnstile.render(this.$refs.container, {
                    sitekey: this.siteKey,
                    theme: 'light',
                    callback: (token) => {
                        $wire.set('turnstileToken', token);
                    },
                    'expired-callback': () => {
                        $wire.set('turnstileToken', '');
                    },
                    'error-callback': () => {
                        $wire.set('turnstileToken', '');
                    },
                });
            },
            resetWidget() {
                $wire.set('turnstileToken', '');
                if (this.widgetId !== null && typeof window.turnstile !== 'undefined') {
                    window.turnstile.reset(this.widgetId);
                }
            }
        }" x-init="initWidget()" @reset-turnstile.window="resetWidget()"
                    class="flex flex-col items-start justify-between gap-4 sm:flex-row sm:items-center">
                    <div>
                        <p class="text-xs font-bold text-[#073B65] sm:text-sm">
                            Automated Submission Protection <span class="text-rose-600">*</span>
                        </p>
                        <p class="mt-0.5 text-xs text-slate-500">
                            Protected by Cloudflare Turnstile to prevent automated spam.
                        </p>
                    </div>

                    <div x-ref="container"></div>
                </div>

                @error('turnstileToken')
                <p class="mt-2 text-xs font-semibold text-rose-600">{{ $message }}</p>
                @enderror
            </div>
            <!-- CARD 3: DECLARATION & SUBMIT BAR -->
            <div
                class="flex flex-col items-center justify-between gap-4 rounded-3xl border border-slate-200/80 bg-white px-5 py-5 shadow-lg shadow-slate-200/50 transition-all duration-300 hover:border-slate-300/80 sm:flex-row sm:px-8 sm:py-5">
                <!-- Accuracy Confirmation Note -->
                <div class="flex items-center gap-3 text-center sm:text-left">
                    <div
                        class="hidden h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-[#019ed5] ring-1 ring-sky-100 sm:flex">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                        </svg>
                    </div>
                    <p class="text-xs leading-relaxed text-slate-500">
                        By submitting, you confirm the details provided are accurate to the best of your knowledge.
                    </p>
                </div>

                <!-- Action Buttons -->
                <div class="flex w-full items-center justify-end gap-3 sm:w-auto">
                    <a href="/"
                        class="inline-flex w-1/2 items-center justify-center rounded-xl border border-slate-200 bg-slate-50/60 px-4 py-3 text-xs font-bold text-slate-700 transition-all duration-150 hover:border-slate-300 hover:bg-slate-100 focus:outline-none focus:ring-4 focus:ring-slate-100 sm:w-auto sm:text-sm">
                        Cancel
                    </a>

                    <button type="submit" wire:loading.attr="disabled" wire:target="submit,newAttachments"
                        class="inline-flex w-1/2 items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-[#073B65] to-[#0a4d82] px-6 py-3 text-xs font-bold text-white shadow-md shadow-[#073B65]/20 transition-all duration-150 hover:from-[#052e50] hover:to-[#073B65] focus:outline-none focus:ring-4 focus:ring-[#019ed5]/20 disabled:cursor-not-allowed disabled:opacity-60 sm:w-auto sm:text-sm">
                        <!-- Loading Spinner -->
                        <svg wire:loading wire:target="submit" class="h-4 w-4 animate-spin text-white" fill="none"
                            viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4">
                            </circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>

                        <span wire:loading.remove wire:target="submit">Submit Complaint</span>
                        <span wire:loading wire:target="submit">Submitting...</span>

                        <svg wire:loading.remove wire:target="submit"
                            class="h-4 w-4 transition-transform duration-150 group-hover:translate-x-0.5" fill="none"
                            stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                        </svg>
                    </button>
                </div>
            </div>
        </form>
        @endif
    </div>
</div>