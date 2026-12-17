<?php

use App\Mail\FeedbackSubmittedMail;
use App\Mail\SendFeedbackNotificationInternally;
use App\Models\Department;
use App\Models\Feedback;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    // Submitter & Privacy
    public bool $is_anonymous = false;
    public string $role_type = '';
    public string $submitter_name = '';
    public string $submitter_email = '';

    // Feedback Details
    public string $feedback_type = 'suggestion';
    public string $department_id = '';
    public ?int $rating = 5;
    public string $subject = '';
    public string $message = '';

    // Confirmation State
    public ?string $submittedReference = null;

    #[Computed]
    public function departments()
    {
        return Department::query()
            ->when(
                Schema::hasColumn((new Department)->getTable(), 'is_active'),
                fn ($query) => $query->where('is_active', true)
            )
            ->orderBy('name')
            ->get();
    }
    public function getFeedbackTypesProperty(): array
    {
        return [
            'suggestion'         => 'Suggestion / Improvement Idea',
            'compliment'         => 'Compliment / Positive Recognition',
            'service_experience' => 'Service & Experience Rating',
            'general_comment'    => 'General Comment',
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
    public function setRating(int $value): void
    {
        $this->rating = $this->rating === $value ? null : $value;
    }
    public function updatedIsAnonymous(bool $value): void
    {
        if ($value) {
            $this->submitter_name = '';
            $this->submitter_email = '';
            $this->resetValidation(['submitter_name', 'submitter_email']);
        }
    }
    protected function rules(): array
    {
        $contactRules = $this->is_anonymous
            ? [
                'submitter_name'  => ['nullable', 'string', 'max:150'],
                'submitter_email' => ['nullable', 'email', 'max:150'],
            ]
            : [
                'submitter_name'  => ['required', 'string', 'min:2', 'max:150'],
                'submitter_email' => ['required', 'email', 'max:150'],
            ];
        return array_merge($contactRules, [
            'is_anonymous'   => ['boolean'],
            'role_type'      => ['nullable', 'string', 'in:' . implode(',', array_keys($this->roles))],
            'feedback_type'  => ['required', 'string', 'in:' . implode(',', array_keys($this->feedbackTypes))],
            'department_id'  => ['nullable', 'integer', 'exists:departments,id'],
            'rating'         => ['nullable', 'integer', 'min:1', 'max:5'],
            'subject'        => ['nullable', 'string', 'max:200'],
            'message'        => ['required', 'string', 'min:10', 'max:3000'],
        ]);
    }
    protected function messages(): array
    {
        return [
            'submitter_name.required'  => 'Please enter your name, or toggle "Submit Anonymously".',
            'submitter_email.required' => 'Please enter your email address, or toggle "Submit Anonymously".',
            'department_id.exists'     => 'Please select a valid department.',
            'message.required'         => 'Please share your feedback before submitting.',
            'message.min'              => 'Please enter at least 10 characters.',
        ];
    }
    public function submit(): void
    {
        $validated = $this->validate();

        $selectedDept = filled($validated['department_id'] ?? null)
            ? Department::find($validated['department_id'])
            : null;

        $feedback = Feedback::create([
            'is_anonymous'    => $this->is_anonymous,
            'role_type'       => $validated['role_type'] ?: null,
            'submitter_name'  => $this->is_anonymous ? null : ($validated['submitter_name'] ?: null),
            'submitter_email' => $this->is_anonymous ? null : ($validated['submitter_email'] ?: null),
            'feedback_type'   => $validated['feedback_type'],
            'department_id'   => $selectedDept?->id,
            'department'      => $selectedDept?->name,
            'rating'          => $validated['rating'] ?? null,
            'subject'         => $validated['subject'] ?: null,
            'message'         => $validated['message'],
            'status'          => 'new',
        ]);

        if (! $feedback->is_anonymous && filled($feedback->submitter_email)) {
            try {
                Mail::to($feedback->submitter_email)->queue(
                    new FeedbackSubmittedMail($feedback)
                );
            } catch (\Throwable $e) {
                Log::warning('Failed to send feedback confirmation email.', [
                    'reference_number' => $feedback->reference_number,
                    'email'            => $feedback->submitter_email,
                    'error'            => $e->getMessage(),
                ]);
            }
        }

        // Queue notification to active departmental officers
        if ($selectedDept !== null) {
            $recipientEmails = $selectedDept->users()
                ->where('is_active', true)
                ->whereNotNull('email')
                ->pluck('email')
                ->filter()
                ->unique()
                ->values();

            Log::info('Resolved department feedback notification recipients.', [
                'reference_number' => $feedback->reference_number,
                'department_id'    => $selectedDept->id,
                'recipient_count'  => $recipientEmails->count(),
                'recipient_emails' => $recipientEmails->all(),
            ]);

            if ($recipientEmails->isNotEmpty()) {
                try {
                    Mail::to($recipientEmails->all())->queue(
                        new SendFeedbackNotificationInternally($feedback, $selectedDept)
                    );

                    Log::info('Queued department user feedback email notification.', [
                        'reference_number' => $feedback->reference_number,
                        'department_id'    => $selectedDept->id,
                        'recipient_emails' => $recipientEmails->all(),
                    ]);
                } catch (\Throwable $e) {
                    Log::error('Failed to queue department user feedback email notification.', [
                        'reference_number' => $feedback->reference_number,
                        'department_id'    => $selectedDept->id,
                        'recipient_emails' => $recipientEmails->all(),
                        'error'            => $e->getMessage(),
                        'trace'            => $e->getTraceAsString(),
                    ]);
                }
            } else {
                Log::warning('No active users with email found for department; skipped feedback notification.', [
                    'reference_number' => $feedback->reference_number,
                    'department_id'    => $selectedDept->id,
                ]);
            }
        } else {
            Log::warning('No department selected; skipped department feedback notification.', [
                'reference_number' => $feedback->reference_number,
            ]);
        }

        $reference = $feedback->reference_number;

        $this->reset();
        unset($this->departments);
        $this->feedback_type = 'suggestion';
        $this->rating = 5;
        $this->submittedReference = $reference;
    }

    public function submitAnother(): void
    {
        $this->reset();
        unset($this->departments);
        $this->feedback_type = 'suggestion';
        $this->rating = 5;
    }
};
?>

<div class="min-h-screen bg-gradient-to-b from-slate-100/80 via-slate-50 to-slate-100/60 pb-16">
    <!-- Sticky BMA Brand Header -->
    <header
        class="sticky top-0 z-50 w-full overflow-hidden border-b border-white/15 bg-[#009ED8] shadow-lg shadow-[#005a7d]/15">
        <!-- Decorative background -->
        <div class="pointer-events-none absolute inset-0 opacity-15">
            <div class="absolute -right-20 -top-20 h-64 w-64 rounded-full border-[30px] border-white"></div>
            <div class="absolute -right-5 -bottom-32 h-72 w-72 rounded-full border-[20px] border-white"></div>
        </div>

        <div class="relative mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-2 sm:px-8 lg:px-10">
            <!-- Logo and branding -->
            <div class="flex min-w-0 items-center gap-3.5 sm:gap-4">
                <div
                    class="group relative flex h-12 w-12 shrink-0 items-center justify-center rounded-xl border border-white/40 bg-gradient-to-br from-white via-white to-sky-50 p-1.5 shadow-md shadow-[#005a7d]/30 ring-2 ring-white/15 transition-all duration-300 hover:scale-105 hover:ring-white/25 sm:h-15 sm:w-15">
                    <img src="{{ asset('images/BMA_Logo.png') }}" alt="Bandari Maritime Academy Logo"
                        class="h-full w-full object-contain transition-transform duration-300 group-hover:scale-105" />
                </div>

                <div class="min-w-0">
                    <h1
                        class="truncate text-sm font-extrabold leading-tight tracking-wide text-white sm:text-xl md:text-2xl">
                        BANDARI MARITIME ACADEMY
                    </h1>

                    <div class="mt-1 flex items-center gap-2">
                        <div class="h-[2px] w-8 shrink-0 rounded-full bg-[#F4C542]"></div>
                        <p
                            class="truncate text-[10px] font-semibold uppercase tracking-[0.18em] text-white/90 sm:text-xs">
                            Complaint and Feedback Management Portal
                        </p>
                    </div>

                    <p class="mt-0.5 hidden text-xs text-white/90 sm:block">
                        Listening to you. Improving our services.
                    </p>
                </div>
            </div>

            <!-- Right side: Promise & Admin Login -->
            <div class="hidden items-center gap-3 md:flex">
                <div
                    class="flex items-center gap-3 rounded-xl border border-white/20 bg-[#0077a3]/45 px-3.5 py-2 backdrop-blur-sm transition hover:bg-[#0077a3]/60">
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

                <a href="/admin"
                    class="group inline-flex items-center gap-2 rounded-xl border border-[#F4C542] bg-[#005f82] px-4 py-2.5 text-xs font-bold text-white shadow-sm backdrop-blur-sm transition-all duration-200 hover:bg-[#F4C542] hover:text-[#004b66] focus:outline-none focus:ring-2 focus:ring-[#F4C542]/60">
                    <svg xmlns="http://www.w3.org/2000/svg"
                        class="h-4 w-4 text-[#F4C542] transition-colors group-hover:text-[#004b66]" fill="none"
                        viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1" />
                    </svg>
                    <span>Admin Login</span>
                </a>
            </div>
        </div>

        <!-- Subtle Tricolor Accent Line -->
        <div class="h-1 w-full bg-gradient-to-r from-[#0077a3] via-white/70 to-[#F4C542]"></div>
    </header>

    <!-- Compact Top Sub-Bar -->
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
                    <h2 class="truncate text-sm font-extrabold tracking-tight text-[#005f82] sm:text-base">
                        Share Feedback &amp; Suggestions
                    </h2>
                    <p class="truncate text-[11px] text-slate-500">
                        Help Bandari Maritime Academy improve services, facilities, and learning experiences.
                    </p>
                </div>
            </div>

            <a href="/complaints/create" wire:navigate
                class="inline-flex shrink-0 items-center gap-1.5 rounded-lg border border-sky-200/90 bg-sky-50/80 px-3 py-1.5 text-xs font-bold text-[#005f82] transition hover:border-[#009ED8] hover:bg-sky-100/70 hover:text-[#004b66] focus:outline-none focus:ring-3 focus:ring-[#009ED8]/15">
                <span>Formal Complaint?</span>
                <svg class="h-3.5 w-3.5 text-[#009ED8]" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                    stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                </svg>
            </a>
        </div>
    </section>

    <div class="mx-auto max-w-4xl px-4 pt-4 sm:px-8 sm:pt-8">
        @if ($submittedReference)
        <!-- COMPACT FEEDBACK CONFIRMATION CARD -->
        <div
            class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm transition-all duration-200">
            <div class="h-1 w-full bg-gradient-to-r from-[#073B65] via-[#019ed5] to-[#F4C542]"></div>
            <div class="p-4 text-center sm:p-6">
                <div
                    class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-gradient-to-br from-[#073B65] to-[#019ed5] text-white shadow-sm ring-4 ring-sky-50">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                    </svg>
                </div>
                <div class="mt-3">
                    <span
                        class="inline-flex items-center gap-1.5 rounded-full border border-sky-200/80 bg-sky-50/90 px-3 py-0.5 text-[11px] font-bold text-[#075985]">
                        <span class="h-1.5 w-1.5 rounded-full bg-[#019ed5]"></span>
                        Feedback Logged
                    </span>
                </div>
                <h2 class="mt-2 text-xl font-extrabold tracking-tight text-[#073B65] sm:text-2xl">
                    Thank You for Your Feedback
                </h2>
                <p class="mx-auto mt-1 max-w-md text-xs leading-relaxed text-slate-500">
                    Your input has been recorded and shared with the relevant team at Bandari Maritime Academy.
                </p>
                <div x-data="{ copied: false }"
                    class="mx-auto mt-4 max-w-sm rounded-xl border border-sky-200/90 bg-gradient-to-b from-sky-50/80 to-white px-4 py-3 shadow-2xs">
                    <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-[#075985]">
                        Feedback Reference
                    </p>
                    <div class="mt-1.5 flex items-center justify-center gap-2">
                        <span
                            class="select-all font-mono text-lg font-extrabold tracking-wider text-[#073B65] sm:text-xl">
                            {{ $submittedReference }}
                        </span>
                        <button type="button"
                            @click="navigator.clipboard.writeText('{{ $submittedReference }}'); copied = true; setTimeout(() => copied = false, 2000)"
                            :class="copied
                        ? 'border-emerald-200 bg-emerald-50 text-emerald-700'
                        : 'border-slate-200 bg-white text-[#073B65] hover:border-[#073B65] hover:bg-[#073B65] hover:text-white'"
                            class="inline-flex cursor-pointer items-center rounded-lg border px-2.5 py-1 text-[11px] font-bold transition focus:outline-none focus:ring-3 focus:ring-[#019ed5]/15">
                            <span x-text="copied ? 'Copied!' : 'Copy'">Copy</span>
                        </button>
                    </div>
                </div>
                <div class="mt-5 flex flex-col items-center justify-center gap-2 sm:flex-row">
                    <button type="button" wire:click="submitAnother"
                        class="inline-flex w-full cursor-pointer items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-[#073B65] to-[#0a4d82] px-5 py-2.5 text-xs font-bold text-white shadow-xs transition-all duration-150 hover:from-[#052e50] hover:to-[#073B65] sm:w-auto sm:text-sm">
                        <span>Send More Feedback</span>
                    </button>
                    <a href="/" wire:navigate
                        class="inline-flex w-full items-center justify-center rounded-xl border border-slate-200 bg-slate-50/70 px-4 py-2.5 text-xs font-bold text-[#073B65] transition-all duration-150 hover:border-slate-300 hover:bg-slate-100 sm:w-auto sm:text-sm">
                        Return to Portal
                    </a>
                </div>
            </div>
        </div>
        @else
        <form wire:submit="submit" class="space-y-6" novalidate>

            <!-- 1. COMPACT FEEDBACK TYPE & EXPERIENCE RATING -->
            <div
                class="group overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm transition-all duration-200 hover:border-slate-300/80">
                <div class="h-1 w-full bg-gradient-to-r from-[#073B65] via-[#0a4d82] to-[#019ed5]"></div>

                <div class="p-4 sm:p-5">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3.5">
                        <div class="flex items-center gap-2.5">
                            <div
                                class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-[#073B65] to-[#0b4f85] text-xs font-extrabold tracking-wider text-white shadow-xs">
                                01
                            </div>
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="text-sm font-extrabold tracking-tight text-[#073B65] sm:text-base">
                                        Feedback Type &amp; Rating
                                    </h3>
                                    <span
                                        class="hidden rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-600 sm:inline-block">
                                        Step 1
                                    </span>
                                </div>
                                <p class="mt-0.5 text-[11px] text-slate-500">
                                    Select feedback type and optionally rate your experience.
                                </p>
                            </div>
                        </div>

                        <span
                            class="inline-flex items-center gap-1 rounded-full border border-slate-200/80 bg-slate-50 px-2.5 py-0.5 text-[10px] font-semibold text-slate-600">
                            <span class="text-rose-600">*</span> Required fields
                        </span>
                    </div>

                    <!-- Feedback Category -->
                    <div class="mt-3.5">
                        <div class="mb-2 flex items-center justify-between">
                            <span class="text-[11px] font-bold text-[#073B65]">
                                Feedback Category <span class="text-rose-600">*</span>
                            </span>
                            <span class="text-[10px] font-medium text-slate-400">
                                Choose one option
                            </span>
                        </div>

                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-2" role="radiogroup"
                            aria-label="Feedback category">
                            @foreach ($this->feedbackTypes as $value => $label)
                            <label
                                class="flex cursor-pointer items-center justify-between gap-2 rounded-xl border px-3 py-2 text-xs font-bold transition-all duration-150 focus-within:ring-3 focus-within:ring-[#019ed5]/15 {{ $feedback_type === $value ? 'border-[#019ed5] bg-sky-50/80 text-[#073B65] ring-2 ring-[#019ed5]/15' : 'border-slate-200 bg-slate-50/50 text-slate-600 hover:border-slate-300 hover:bg-white' }}">
                                <span class="flex min-w-0 items-center gap-2.5">
                                    <input type="radio" wire:model.live="feedback_type" value="{{ $value }}"
                                        class="sr-only" />
                                    <span
                                        class="h-2 w-2 shrink-0 rounded-full transition {{ $feedback_type === $value ? 'bg-[#019ed5] ring-3 ring-[#019ed5]/20' : 'bg-slate-300' }}"></span>
                                    <span class="truncate">{{ $label }}</span>
                                </span>

                                @if ($feedback_type === $value)
                                <span
                                    class="flex h-4 w-4 shrink-0 items-center justify-center rounded-full bg-[#019ed5] text-white">
                                    <svg class="h-2.5 w-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                        stroke-width="3">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                    </svg>
                                </span>
                                @endif
                            </label>
                            @endforeach
                        </div>

                        @error('feedback_type')
                        <p class="mt-1.5 flex items-center gap-1 text-[11px] font-semibold text-rose-600">
                            <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd"
                                    d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z"
                                    clip-rule="evenodd" />
                            </svg>
                            {{ $message }}
                        </p>
                        @enderror
                    </div>

                    <!-- Compact Star Rating Strip -->
                    @php
                    $ratingLabels = [
                    1 => 'Poor',
                    2 => 'Fair',
                    3 => 'Good',
                    4 => 'Very Good',
                    5 => 'Excellent',
                    ];
                    @endphp
                    <div
                        class="mt-3.5 flex flex-col gap-2 rounded-xl border border-slate-200/70 bg-slate-50/60 px-3.5 py-2.5 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex items-center gap-2">
                            <span class="text-[11px] font-bold text-[#073B65]">
                                Overall Experience Rating
                            </span>
                            <span
                                class="rounded bg-white px-1.5 py-0.5 text-[10px] font-medium text-slate-500 ring-1 ring-slate-200/80">
                                Optional
                            </span>
                        </div>

                        <div class="flex flex-wrap items-center gap-1.5">
                            @for ($star = 1; $star <= 5; $star++) <button type="button"
                                wire:click="setRating({{ $star }})"
                                aria-label="Rate {{ $star }} out of 5 ({{ $ratingLabels[$star] }})"
                                aria-pressed="{{ ($rating ?? 0) >= $star ? 'true' : 'false' }}"
                                class="group/star flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg border transition-all duration-150 focus:outline-none focus-visible:ring-3 focus-visible:ring-amber-300/40 {{ ($rating ?? 0) >= $star ? 'border-amber-300 bg-amber-50 text-[#F4C542] shadow-2xs' : 'border-slate-200 bg-white text-slate-300 hover:border-amber-200 hover:bg-amber-50/50 hover:text-amber-300' }}">
                                <svg class="h-4 w-4 fill-current transition-transform duration-150 group-hover/star:scale-110"
                                    viewBox="0 0 20 20">
                                    <path
                                        d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                                </svg>
                                </button>
                                @endfor

                                @if ($rating)
                                <span
                                    class="ml-1 inline-flex items-center gap-1 rounded-full border border-amber-200/90 bg-amber-50 px-2.5 py-0.5 text-[11px] font-bold text-amber-800">
                                    <span>{{ $rating }}/5</span>
                                    <span class="text-amber-400">&bull;</span>
                                    <span>{{ $ratingLabels[$rating] ?? '' }}</span>
                                </span>
                                <button type="button" wire:click="$set('rating', null)"
                                    class="cursor-pointer px-1 text-[11px] font-semibold text-slate-400 transition hover:text-slate-700 hover:underline">
                                    Clear
                                </button>
                                @else
                                <span class="ml-1 text-[11px] font-medium text-slate-400">Tap a star</span>
                                @endif
                        </div>
                    </div>

                    <!-- Department, Subject & Message -->
                    <div class="mt-3.5 grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label for="department_id"
                                class="flex items-center justify-between text-[11px] font-bold text-[#073B65]">
                                <span>Department / Service Area</span>
                                <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-medium text-slate-500">
                                    Optional
                                </span>
                            </label>
                            <div class="relative mt-1">
                                <div
                                    class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                        stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                                    </svg>
                                </div>
                                <select id="department_id" wire:model="department_id"
                                    class="block w-full appearance-none rounded-xl border @error('department_id') border-rose-400 bg-rose-50/40 @else border-slate-200 bg-slate-50/60 hover:border-slate-300 @enderror py-2 pl-9 pr-8 text-xs text-slate-800 transition-all duration-150 focus:border-[#019ed5] focus:bg-white focus:outline-none focus:ring-3 focus:ring-[#019ed5]/15 sm:text-sm">
                                    <option value="">Select department...</option>
                                    @foreach ($this->departments as $dept)
                                    <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                                    @endforeach
                                </select>
                                <div
                                    class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-2.5 text-slate-400">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                        stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                    </svg>
                                </div>
                            </div>
                            @error('department_id')
                            <p class="mt-1 flex items-center gap-1 text-[11px] font-semibold text-rose-600">
                                <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd"
                                        d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z"
                                        clip-rule="evenodd" />
                                </svg>
                                {{ $message }}
                            </p>
                            @enderror
                        </div>

                        <div>
                            <label for="subject"
                                class="flex items-center justify-between text-[11px] font-bold text-[#073B65]">
                                <span>Topic / Short Title</span>
                                <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-medium text-slate-500">
                                    Optional
                                </span>
                            </label>
                            <div class="relative mt-1">
                                <div
                                    class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                        stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z" />
                                    </svg>
                                </div>
                                <input id="subject" type="text" wire:model="subject" maxlength="200"
                                    placeholder="e.g. Extended study room hours"
                                    class="block w-full rounded-xl border @error('subject') border-rose-400 bg-rose-50/40 @else border-slate-200 bg-slate-50/60 hover:border-slate-300 @enderror py-2 pl-9 pr-3 text-xs text-slate-800 placeholder:text-slate-400 transition-all duration-150 focus:border-[#019ed5] focus:bg-white focus:outline-none focus:ring-3 focus:ring-[#019ed5]/15 sm:text-sm" />
                            </div>
                            @error('subject')
                            <p class="mt-1 flex items-center gap-1 text-[11px] font-semibold text-rose-600">
                                <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd"
                                        d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z"
                                        clip-rule="evenodd" />
                                </svg>
                                {{ $message }}
                            </p>
                            @enderror
                        </div>

                        <div class="sm:col-span-2" x-data="{ count: $wire.message ? $wire.message.length : 0 }">
                            <div class="flex items-center justify-between">
                                <label for="message" class="block text-[11px] font-bold text-[#073B65]">
                                    Your Feedback <span class="text-rose-600">*</span>
                                </label>
                                <span
                                    class="rounded px-2 py-0.5 text-[10px] font-semibold tabular-nums transition-colors"
                                    :class="count >= 2850 ? 'bg-amber-50 text-amber-700 ring-1 ring-amber-200' : 'bg-slate-100 text-slate-500'">
                                    <span x-text="count.toLocaleString()">0</span> / 3,000 chars
                                </span>
                            </div>
                            <textarea id="message" rows="3" maxlength="3000" wire:model="message"
                                x-on:input="count = $event.target.value.length"
                                placeholder="Share your idea, appreciation, or observation..."
                                class="mt-1 block w-full rounded-xl border @error('message') border-rose-400 bg-rose-50/40 @else border-slate-200 bg-slate-50/60 hover:border-slate-300 @enderror px-3 py-2 text-xs leading-relaxed text-slate-800 placeholder:text-slate-400 transition-all duration-150 focus:border-[#019ed5] focus:bg-white focus:outline-none focus:ring-3 focus:ring-[#019ed5]/15 sm:text-sm"></textarea>
                            @error('message')
                            <p class="mt-1 flex items-center gap-1 text-[11px] font-semibold text-rose-600">
                                <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd"
                                        d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z"
                                        clip-rule="evenodd" />
                                </svg>
                                {{ $message }}
                            </p>
                            @enderror
                        </div>
                    </div>
                </div>
            </div>

            <!-- 2. COMPACT SUBMITTER & PRIVACY -->
            <div
                class="group overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm transition-all duration-200 hover:border-slate-300/80">
                <div class="h-1 w-full bg-gradient-to-r from-[#073B65] via-[#0a4d82] to-[#019ed5]"></div>

                <div class="p-4 sm:p-5">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-3.5">
                        <div class="flex items-center gap-2.5">
                            <div
                                class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-[#073B65] to-[#0b4f85] text-xs font-extrabold tracking-wider text-white shadow-xs">
                                02
                            </div>
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="text-sm font-extrabold tracking-tight text-[#073B65] sm:text-base">
                                        Submitter &amp; Privacy
                                    </h3>
                                    <span
                                        class="hidden rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-600 sm:inline-block">
                                        Step 2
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

                        <div role="group" aria-label="Feedback privacy mode"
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
                            <span class="font-extrabold uppercase tracking-wide text-[#073B65]">Anonymous Feedback
                                Protection Enabled:</span>
                            Your name and email address are not collected or stored. Any general role selected below is
                            used only for aggregate service insights.
                            <div class="mt-1.5 flex flex-wrap gap-x-4 gap-y-1 text-[11px] font-medium text-slate-500">
                                <span class="inline-flex items-center gap-1">
                                    <svg class="h-3.5 w-3.5 text-emerald-600" fill="none" viewBox="0 0 24 24"
                                        stroke-width="2.5" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="m4.5 12.75 6 6 9-13.5" />
                                    </svg>
                                    No name or email stored
                                </span>
                                <span class="inline-flex items-center gap-1">
                                    <svg class="h-3.5 w-3.5 text-emerald-600" fill="none" viewBox="0 0 24 24"
                                        stroke-width="2.5" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="m4.5 12.75 6 6 9-13.5" />
                                    </svg>
                                    Direct email reply disabled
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
                                <div
                                    class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                        stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0" />
                                    </svg>
                                </div>
                                <select id="role_type" wire:model="role_type"
                                    class="block w-full appearance-none rounded-xl border @error('role_type') border-rose-400 bg-rose-50/40 @else border-slate-200 bg-slate-50/60 hover:border-slate-300 @enderror py-2 pl-9 pr-8 text-xs text-slate-800 transition-all duration-150 focus:border-[#019ed5] focus:bg-white focus:outline-none focus:ring-3 focus:ring-[#019ed5]/15 sm:text-sm">
                                    <option value="">Select role...</option>
                                    @foreach ($this->roles as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                                <div
                                    class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-2.5 text-slate-400">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                        stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                    </svg>
                                </div>
                            </div>
                            @if ($is_anonymous)
                            <p class="mt-1 text-[11px] text-slate-500">
                                Helps contextualize your feedback without identifying you.
                            </p>
                            @endif
                            @error('role_type')
                            <p class="mt-1 flex items-center gap-1 text-[11px] font-semibold text-rose-600">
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
                        <div>
                            <label for="submitter_name" class="block text-[11px] font-bold text-[#073B65]">
                                Full Name <span class="text-rose-600">*</span>
                            </label>
                            <div class="relative mt-1">
                                <div
                                    class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                        stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                    </svg>
                                </div>
                                <input id="submitter_name" type="text" wire:model="submitter_name"
                                    placeholder="Your full name"
                                    class="block w-full rounded-xl border @error('submitter_name') border-rose-400 bg-rose-50/40 @else border-slate-200 bg-slate-50/60 hover:border-slate-300 @enderror py-2 pl-9 pr-3 text-xs text-slate-800 placeholder:text-slate-400 transition-all duration-150 focus:border-[#019ed5] focus:bg-white focus:outline-none focus:ring-3 focus:ring-[#019ed5]/15 sm:text-sm" />
                            </div>
                            @error('submitter_name')
                            <p class="mt-1 flex items-center gap-1 text-[11px] font-semibold text-rose-600">
                                <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd"
                                        d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z"
                                        clip-rule="evenodd" />
                                </svg>
                                {{ $message }}
                            </p>
                            @enderror
                        </div>

                        <div>
                            <label for="submitter_email" class="block text-[11px] font-bold text-[#073B65]">
                                Email Address <span class="text-rose-600">*</span>
                            </label>
                            <div class="relative mt-1">
                                <div
                                    class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                        stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                    </svg>
                                </div>
                                <input id="submitter_email" type="email" wire:model="submitter_email"
                                    placeholder="you@example.com"
                                    class="block w-full rounded-xl border @error('submitter_email') border-rose-400 bg-rose-50/40 @else border-slate-200 bg-slate-50/60 hover:border-slate-300 @enderror py-2 pl-9 pr-3 text-xs text-slate-800 placeholder:text-slate-400 transition-all duration-150 focus:border-[#019ed5] focus:bg-white focus:outline-none focus:ring-3 focus:ring-[#019ed5]/15 sm:text-sm" />
                            </div>
                            @error('submitter_email')
                            <p class="mt-1 flex items-center gap-1 text-[11px] font-semibold text-rose-600">
                                <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd"
                                        d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z"
                                        clip-rule="evenodd" />
                                </svg>
                                {{ $message }}
                            </p>
                            @enderror
                        </div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- 3. COMPACT SUBMIT FEEDBACK -->
            <div
                class="group overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm transition-all duration-200 hover:border-slate-300/80">
                <div class="h-1 w-full bg-gradient-to-r from-[#073B65] via-[#0a4d82] to-[#019ed5]"></div>

                <div class="p-4 sm:p-5">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex items-center gap-2.5">
                            <div
                                class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-[#073B65] to-[#0b4f85] text-xs font-extrabold tracking-wider text-white shadow-xs">
                                03
                            </div>
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="text-sm font-extrabold tracking-tight text-[#073B65] sm:text-base">
                                        Review &amp; Submit
                                    </h3>
                                    <span
                                        class="hidden rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-600 sm:inline-block">
                                        Step 3
                                    </span>
                                </div>
                                <p class="mt-0.5 text-[11px] text-slate-500">
                                    <span wire:loading.remove wire:target="submit">
                                        Confirm your feedback details to receive a tracking reference.
                                    </span>
                                    <span wire:loading.inline-flex wire:target="submit"
                                        class="items-center gap-1.5 font-semibold text-[#073B65]">
                                        <span class="h-2 w-2 animate-pulse rounded-full bg-[#019ed5]"></span>
                                        <span>Recording your feedback...</span>
                                    </span>
                                </p>
                            </div>
                        </div>

                        <button type="submit" wire:loading.attr="disabled" wire:target="submit" aria-live="polite"
                            class="group/btn inline-flex w-full shrink-0 cursor-pointer items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-[#073B65] to-[#0a4d82] px-5 py-2.5 text-xs font-bold text-white shadow-xs transition-all duration-150 hover:from-[#052e50] hover:to-[#073B65] focus:outline-none focus:ring-3 focus:ring-[#019ed5]/25 disabled:cursor-not-allowed disabled:opacity-70 sm:w-auto sm:text-sm">
                            <span wire:loading.remove wire:target="submit" class="inline-flex items-center gap-2">
                                <span>Submit Feedback</span>
                                <svg class="h-4 w-4 text-[#F4C542] transition-transform duration-150 group-hover/btn:translate-x-0.5"
                                    fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                                </svg>
                            </span>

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
                                <span>Submitting Feedback...</span>
                            </span>
                        </button>
                    </div>
                </div>
            </div>

        </form>
        @endif
    </div>
</div>