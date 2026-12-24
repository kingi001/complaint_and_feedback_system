<?php

use App\Mail\ComplaintStatusMail;
use App\Models\Complaint;
use App\Models\Feedback;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.app')] #[Title('Admin Overview — Bandari Maritime Academy')] class extends Component
{
    public ?string $flashMessage = null;

    #[Computed]
    public function stats(): array
    {
        $user = Auth::user();

        $complaintCounts = Complaint::query()
            ->visibleTo($user)
            ->selectRaw("
                COUNT(*) as total_complaints,
                SUM(CASE WHEN status IN ('submitted', 'under_review', 'in_progress') THEN 1 ELSE 0 END) as open_complaints,
                SUM(CASE WHEN status IN ('resolved', 'closed') THEN 1 ELSE 0 END) as resolved_complaints,
                SUM(CASE WHEN status = 'submitted' THEN 1 ELSE 0 END) as new_submitted
            ")
            ->first();

        $totalComplaints = (int) ($complaintCounts?->total_complaints ?? 0);
        $openComplaints = (int) ($complaintCounts?->open_complaints ?? 0);
        $resolvedComplaints = (int) ($complaintCounts?->resolved_complaints ?? 0);
        $newSubmitted = (int) ($complaintCounts?->new_submitted ?? 0);

        $feedbackCounts = Feedback::query()
            ->visibleTo($user)
            ->selectRaw("
                COUNT(*) as total_feedback,
                SUM(CASE WHEN status = 'new' THEN 1 ELSE 0 END) as new_feedback,
                AVG(rating) as avg_rating
            ")
            ->first();

        $totalFeedback = (int) ($feedbackCounts?->total_feedback ?? 0);
        $newFeedback = (int) ($feedbackCounts?->new_feedback ?? 0);
        $avgRating = $feedbackCounts?->avg_rating;

        return [
            'total_complaints'    => $totalComplaints,
            'open_complaints'     => $openComplaints,
            'resolved_complaints' => $resolvedComplaints,
            'new_submitted'       => $newSubmitted,
            'resolution_rate'     => $totalComplaints > 0 ? round(($resolvedComplaints / $totalComplaints) * 100) : 0,
            'total_feedback'      => $totalFeedback,
            'new_feedback'        => $newFeedback,
            'avg_rating'          => $avgRating !== null ? number_format((float) $avgRating, 1) : 'N/A',
        ];
    }

    #[Computed]
    public function activeComplaints()
    {
        return Complaint::query()
            ->visibleTo(Auth::user())
            ->with('departmentRelation')
            ->withCount('attachments')
            ->whereIn('status', ['submitted', 'under_review', 'in_progress'])
            ->latest()
            ->take(6)
            ->get();
    }

    #[Computed]
    public function recentFeedback()
    {
        return Feedback::query()
            ->visibleTo(Auth::user())
            ->with('departmentRelation')
            ->latest()
            ->take(5)
            ->get();
    }

    public function advanceComplaintStatus(int $complaintId, string $nextStatus): void
    {
        $this->authorize('complaints.update-status');

        if (! in_array($nextStatus, ['under_review', 'in_progress', 'resolved'], true)) {
            return;
        }

        $complaint = Complaint::query()
            ->visibleTo(Auth::user())
            ->findOrFail($complaintId);

        $complaint->update([
            'status'      => $nextStatus,
            'resolved_at' => $nextStatus === 'resolved'
                ? ($complaint->resolved_at ?? now())
                : null,
        ]);

        $complaint->refresh();

        if (! $complaint->is_anonymous && filled($complaint->submitter_email)) {
            try {
                Mail::to($complaint->submitter_email)->queue(
                    new ComplaintStatusMail($complaint, 'updated')
                );
            } catch (\Throwable $e) {
                Log::warning('Failed to send complaint status update email.', [
                    'reference_number' => $complaint->reference_number,
                    'error'            => $e->getMessage(),
                ]);
            }
        }

        unset($this->stats, $this->activeComplaints);
        $this->flashMessage = "{$complaint->reference_number} updated to " . ucfirst(str_replace('_', ' ', $nextStatus)) . '.';
    }

    public function markFeedbackReviewed(int $feedbackId): void
    {
        $this->authorize('feedback.view');

        $feedback = Feedback::query()
            ->visibleTo(Auth::user())
            ->findOrFail($feedbackId);

        $feedback->update(['status' => 'reviewed']);

        unset($this->stats, $this->recentFeedback);
        $this->flashMessage = "{$feedback->reference_number} marked as reviewed.";
    }

    public function getCategoryLabel(string $category): string
    {
        return match ($category) {
            'academics_exams'          => 'Academics & Exams',
            'facilities_accommodation' => 'Facilities & Hostels',
            'finance_fees'             => 'Finance & Fees',
            'customer_service_staff'   => 'Customer Service',
            'ict_portal'               => 'ICT & Student Portal',
            'registry_admissions'      => 'Registry & Admissions',
            'safety_security'          => 'Health & Security',
            'service_delivery'         => 'Service Delivery',
            'training_facilities'      => 'Training Facilities',
            'staff_courtesy'           => 'Staff Courtesy',
            'communication'            => 'Communication',
            default                    => 'General',
        };
    }

    public function getStatusBadge(string $status): array
    {
        return match ($status) {
            'submitted'    => ['label' => 'Submitted',    'classes' => 'bg-sky-50 text-[#075985] ring-sky-200'],
            'under_review' => ['label' => 'Under Review', 'classes' => 'bg-indigo-50 text-indigo-700 ring-indigo-200'],
            'in_progress'  => ['label' => 'In Progress',  'classes' => 'bg-amber-50 text-amber-800 ring-amber-200'],
            'resolved'     => ['label' => 'Resolved',     'classes' => 'bg-emerald-50 text-emerald-700 ring-emerald-200'],
            'closed'       => ['label' => 'Closed',       'classes' => 'bg-slate-100 text-slate-700 ring-slate-300'],
            'new'          => ['label' => 'New',          'classes' => 'bg-sky-50 text-[#075985] ring-sky-200'],
            'reviewed'     => ['label' => 'Reviewed',     'classes' => 'bg-emerald-50 text-emerald-700 ring-emerald-200'],
            'acknowledged' => ['label' => 'Acknowledged', 'classes' => 'bg-indigo-50 text-indigo-700 ring-indigo-200'],
            default        => ['label' => ucfirst($status), 'classes' => 'bg-slate-100 text-slate-700 ring-slate-200'],
        };
    }
};
?>

<div class="mx-auto w-full">
    @php
    $loginToast = session()->pull('toast');
    @endphp

    @if ($loginToast)
    <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 4500)" x-show="show"
        x-transition:enter="transition ease-out duration-200" x-transition:enter-start="-translate-y-2 opacity-0"
        x-transition:enter-end="translate-y-0 opacity-100" x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" role="status" aria-live="polite"
        class="fixed top-5 right-5 z-[60] flex max-w-sm items-start gap-3 rounded-xl border border-emerald-200 bg-white px-4 py-3 shadow-lg ring-1 ring-[#005f82]/10">
        <span
            class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200">
            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
            </svg>
        </span>

        <div class="min-w-0 flex-1 text-xs">
            <p class="font-extrabold text-[#005f82]">{{ $loginToast['title'] ?? 'Success' }}</p>
            <p class="mt-0.5 text-slate-600">{{ $loginToast['message'] ?? 'You are logged in.' }}</p>
        </div>

        <button type="button" @click="show = false"
            class="cursor-pointer rounded-md p-1 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
            aria-label="Dismiss notification">
            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>
    @endif
    <header
        class="sticky top-0 z-50 relative w-full overflow-hidden border-b border-white/10 bg-gradient-to-r from-[#073B65] via-[#075985] to-[#019ed5] shadow-md">
        <!-- Decorative background -->
        <div class="pointer-events-none absolute inset-0 opacity-10">
            <div class="absolute -right-20 -top-20 h-64 w-64 rounded-full border-[30px] border-white"></div>
            <div class="absolute -right-5 -bottom-32 h-72 w-72 rounded-full border-[20px] border-white"></div>
        </div>

        <div class="relative mx-auto flex max-w-7xl items-center justify-between px-4 py-1 sm:px-8 lg:px-10">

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
                            Complaint &amp; Feedback Management Portal
                        </p>
                    </div>

                    <p class="mt-1 hidden text-xs text-sky-100 sm:block">
                        Listening to you. Improving our services.
                    </p>
                </div>
            </div>

            <!-- Right side: Promise & Admin Logout -->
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

                <!-- Admin Logout CTA -->
                <form method="POST" action="{{ route('logout') }}" class="inline">
                    @csrf
                    <button type="submit"
                        class="group inline-flex cursor-pointer items-center gap-2 rounded-xl border border-[#F4C542]/40 bg-[#04233d]/60 px-4 py-2.5 text-xs font-bold text-white shadow-sm backdrop-blur-sm transition-all duration-200 hover:border-[#F4C542] hover:bg-[#F4C542] hover:text-[#073B65] focus:outline-none focus:ring-2 focus:ring-[#F4C542]/60">
                        <svg xmlns="http://www.w3.org/2000/svg"
                            class="h-4 w-4 text-[#F4C542] transition-colors group-hover:text-[#073B65]" fill="none"
                            viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                        </svg>
                        <span>Log Out</span>
                    </button>
                </form>

            </div>
        </div>
    </header>
    <!-- Top Header Bar -->
    <div
        class="flex flex-col gap-2.5 rounded-xl border border-slate-200/90 bg-white px-4 py-3 shadow-2xs sm:flex-row sm:items-center sm:justify-between sm:px-5">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-1.5">
                <div
                    class="inline-flex items-center gap-1.5 rounded-full bg-sky-50 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-[#075985] ring-1 ring-sky-200/70">
                    <span class="h-1.5 w-1.5 rounded-full bg-[#019ed5]"></span>
                    Administration Console
                </div>
                @if (! auth()->user()?->canViewAllComplaints())
                @php
                $deptName = auth()->user()?->departmentRelation?->name ?? auth()->user()?->department;
                @endphp
                <span
                    class="rounded-full border border-sky-200 bg-sky-50 px-2 py-0.5 text-[10px] font-bold text-[#075985]">
                    {{ $deptName ? 'Department: '.$deptName : 'No Department Assigned' }}
                </span>
                @endif
            </div>
            <h1 class="mt-1 text-lg font-extrabold leading-tight tracking-tight text-[#073B65] sm:text-xl">
                Complaints &amp; Feedback Overview
            </h1>
            <p class="mt-0.5 text-xs leading-snug text-slate-500">
                Welcome back, <span class="font-semibold text-slate-700">{{ auth()->user()->name }}</span>. Monitor open
                cases, service ratings, and incoming feedback.
            </p>
        </div>

        <div class="flex shrink-0 flex-wrap items-center gap-2">
            <a href="/" target="_blank"
                class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-bold text-[#073B65] transition hover:border-[#019ed5] hover:bg-white">
                <span>Public Portal</span>
                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                </svg>
            </a>

            <a href="{{ route('admin.reports') }}"
                class="group inline-flex items-center gap-1.5 rounded-lg border border-[#019ed5]/40 bg-gradient-to-b from-sky-50 to-sky-100/70 px-3 py-1.5 text-xs font-bold text-[#073B65] shadow-2xs transition-all duration-200 hover:-translate-y-0.5 hover:border-[#019ed5] hover:bg-gradient-to-r hover:from-[#073B65] hover:to-[#019ed5] hover:text-white hover:shadow-md hover:shadow-[#019ed5]/20 focus:outline-none focus:ring-4 focus:ring-[#019ed5]/20 active:translate-y-0">
                <svg class="h-3.5 w-3.5 text-[#019ed5] transition-colors group-hover:text-white" fill="none"
                    stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                <span>View Reports</span>
                <svg class="h-3 w-3 text-[#019ed5] transition-transform duration-200 group-hover:translate-x-0.5 group-hover:text-white"
                    fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                </svg>
            </a>

            <!-- Settings Dropdown -->
            <div class="relative shrink-0" x-data="{ open: false }" @click.outside="open = false"
                @keydown.escape.window="open = false">
                <button type="button" @click="open = !open" :aria-expanded="open" aria-haspopup="true"
                    class="inline-flex cursor-pointer items-center gap-1.5 whitespace-nowrap rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-bold text-[#073B65] shadow-2xs transition-all duration-150 hover:border-[#019ed5] hover:bg-sky-50/60 focus:outline-none focus:ring-2 focus:ring-[#019ed5]/40"
                    :class="{ 'border-[#019ed5] bg-sky-50/70 ring-2 ring-[#019ed5]/20': open }">
                    <svg class="h-3.5 w-3.5 text-[#019ed5] transition-transform duration-300"
                        :class="{ 'rotate-45': open }" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                        stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    <span>Settings</span>
                    <svg class="h-3.5 w-3.5 text-slate-400 transition-transform duration-150"
                        :class="{ 'rotate-180 text-[#019ed5]': open }" fill="none" stroke="currentColor"
                        viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                    </svg>
                </button>

                {{-- Compact Dropdown Panel --}}
                <div x-show="open" x-cloak role="menu" x-transition:enter="transition ease-out duration-150"
                    x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                    x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                    x-transition:leave="transition ease-in duration-100"
                    x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                    x-transition:leave-end="opacity-0 scale-95 -translate-y-1"
                    class="absolute right-0 z-50 mt-1.5 w-60 origin-top-right overflow-hidden rounded-xl border border-slate-200/90 bg-white shadow-xl ring-1 ring-black/5">

                    <div class="h-0.5 w-full bg-gradient-to-r from-[#073B65] via-[#019ed5] to-[#F4C542]"></div>

                    @auth
                    <div class="border-b border-slate-100 bg-slate-50/70 px-3 py-1.5">
                        <p class="truncate text-xs font-extrabold leading-tight text-[#073B65]">
                            {{ auth()->user()->name }}
                        </p>
                        <p class="truncate text-[10px] leading-tight text-slate-500">
                            {{ auth()->user()->email }}
                        </p>
                    </div>
                    @endauth

                    {{-- Account --}}
                    <div class="p-1">
                        <div class="px-2 py-0.5 text-[9px] font-extrabold uppercase tracking-wider text-slate-400">
                            Account
                        </div>

                        <a href="/settings/profile" wire:navigate role="menuitem"
                            class="group flex items-center justify-between rounded-lg px-2 py-1 text-xs font-bold transition-colors focus:bg-sky-50 focus:text-[#073B65] focus:outline-none {{ request()->is('settings/profile*') ? 'bg-sky-50/90 text-[#073B65]' : 'text-slate-700 hover:bg-sky-50 hover:text-[#073B65]' }}">
                            <span class="flex items-center gap-2">
                                <span
                                    class="flex h-6 w-6 shrink-0 items-center justify-center rounded-md transition-colors {{ request()->is('settings/profile*') ? 'bg-[#019ed5] text-white' : 'bg-sky-50 text-[#019ed5] group-hover:bg-[#019ed5] group-hover:text-white' }}">
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                        stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                    </svg>
                                </span>
                                <span>Profile</span>
                            </span>
                            <svg class="h-3 w-3 text-slate-400 opacity-0 transition-opacity group-hover:opacity-100"
                                fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                            </svg>
                        </a>

                        <a href="/settings/security" wire:navigate role="menuitem"
                            class="group flex items-center justify-between rounded-lg px-2 py-1 text-xs font-bold transition-colors focus:bg-sky-50 focus:text-[#073B65] focus:outline-none {{ request()->is('settings/security*') ? 'bg-amber-50/90 text-[#073B65]' : 'text-slate-700 hover:bg-sky-50 hover:text-[#073B65]' }}">
                            <span class="flex items-center gap-2">
                                <span
                                    class="flex h-6 w-6 shrink-0 items-center justify-center rounded-md transition-colors {{ request()->is('settings/security*') ? 'bg-[#F4C542] text-[#073B65]' : 'bg-amber-50 text-amber-600 group-hover:bg-[#F4C542] group-hover:text-[#073B65]' }}">
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                        stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                    </svg>
                                </span>
                                <span>Security</span>
                            </span>
                            <svg class="h-3 w-3 text-slate-400 opacity-0 transition-opacity group-hover:opacity-100"
                                fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                            </svg>
                        </a>
                    </div>

                    <div class="border-t border-slate-100"></div>

                    {{-- Administration --}}
                    <div class="p-1">
                        <div class="px-2 py-0.5 text-[9px] font-extrabold uppercase tracking-wider text-slate-400">
                            Administration
                        </div>

                        <a href="/admin/users" wire:navigate role="menuitem"
                            class="group flex items-center justify-between rounded-lg px-2 py-1 text-xs font-bold transition-colors focus:bg-sky-50 focus:text-[#073B65] focus:outline-none {{ request()->is('admin/users*') ? 'bg-sky-50/90 text-[#073B65]' : 'text-slate-700 hover:bg-sky-50 hover:text-[#073B65]' }}">
                            <span class="flex items-center gap-2">
                                <span
                                    class="flex h-6 w-6 shrink-0 items-center justify-center rounded-md transition-colors {{ request()->is('admin/users*') ? 'bg-[#073B65] text-white' : 'bg-slate-100 text-[#073B65] group-hover:bg-[#073B65] group-hover:text-white' }}">
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                        stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                                    </svg>
                                </span>
                                <span>Account Management</span>
                            </span>
                            <svg class="h-3 w-3 text-slate-400 opacity-0 transition-opacity group-hover:opacity-100"
                                fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                            </svg>
                        </a>

                        <a href="/admin/departments" wire:navigate role="menuitem"
                            class="group flex items-center justify-between rounded-lg px-2 py-1 text-xs font-bold transition-colors focus:bg-sky-50 focus:text-[#073B65] focus:outline-none {{ request()->is('admin/departments*') ? 'bg-sky-50/90 text-[#073B65]' : 'text-slate-700 hover:bg-sky-50 hover:text-[#073B65]' }}">
                            <span class="flex items-center gap-2">
                                <span
                                    class="flex h-6 w-6 shrink-0 items-center justify-center rounded-md transition-colors {{ request()->is('admin/departments*') ? 'bg-[#075985] text-white' : 'bg-sky-50 text-[#075985] group-hover:bg-[#075985] group-hover:text-white' }}">
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                        stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                                    </svg>
                                </span>
                                <span>Department Setup</span>
                            </span>
                            <svg class="h-3 w-3 text-slate-400 opacity-0 transition-opacity group-hover:opacity-100"
                                fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                            </svg>
                        </a>

                        <a href="/admin/roles" wire:navigate role="menuitem"
                            class="group flex items-center justify-between rounded-lg px-2 py-1 text-xs font-bold transition-colors focus:bg-sky-50 focus:text-[#073B65] focus:outline-none {{ request()->is('admin/roles*') ? 'bg-sky-50/90 text-[#073B65]' : 'text-slate-700 hover:bg-sky-50 hover:text-[#073B65]' }}">
                            <span class="flex items-center gap-2">
                                <span
                                    class="flex h-6 w-6 shrink-0 items-center justify-center rounded-md transition-colors {{ request()->is('admin/roles*') ? 'bg-[#019ed5] text-white' : 'bg-sky-50 text-[#019ed5] group-hover:bg-[#019ed5] group-hover:text-white' }}">
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                        stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                                    </svg>
                                </span>
                                <span>Roles &amp; Permissions</span>
                            </span>
                            <svg class="h-3 w-3 text-slate-400 opacity-0 transition-opacity group-hover:opacity-100"
                                fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                            </svg>
                        </a>

                        @can('schedule.view')
                        <a href="/admin/cron" wire:navigate role="menuitem"
                            class="group flex items-center justify-between rounded-lg px-2 py-1 text-xs font-bold transition-colors focus:bg-sky-50 focus:text-[#073B65] focus:outline-none {{ request()->is('admin/cron*') ? 'bg-sky-50/90 text-[#073B65]' : 'text-slate-700 hover:bg-sky-50 hover:text-[#073B65]' }}">
                            <span class="flex items-center gap-2">
                                <span
                                    class="flex h-6 w-6 shrink-0 items-center justify-center rounded-md transition-colors {{ request()->is('admin/cron*') ? 'bg-[#073B65] text-[#F4C542]' : 'bg-amber-50 text-[#073B65] group-hover:bg-[#073B65] group-hover:text-[#F4C542]' }}">
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                        stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                </span>
                                <span>Cron jobs &amp; Schedules</span>
                            </span>
                            <svg class="h-3 w-3 text-slate-400 opacity-0 transition-opacity group-hover:opacity-100"
                                fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                            </svg>
                        </a>
                        @endcan
                    </div>

                    @if (Route::has('logout'))
                    <div class="border-t border-slate-100 bg-slate-50/70 p-1">
                        <form method="POST" action="{{ route('logout') }}" class="w-full">
                            @csrf
                            <button type="submit" role="menuitem"
                                class="group flex w-full cursor-pointer items-center gap-2 rounded-lg px-2 py-1 text-xs font-bold text-rose-600 transition-colors hover:bg-rose-50 hover:text-rose-700 focus:bg-rose-50 focus:outline-none">
                                <span
                                    class="flex h-6 w-6 shrink-0 items-center justify-center rounded-md bg-rose-100/80 text-rose-600 transition-colors group-hover:bg-rose-600 group-hover:text-white">
                                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                        stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                                    </svg>
                                </span>
                                <span>Logout</span>
                            </button>
                        </form>
                    </div>
                    @endif
                </div>
            </div>

            <a href="{{ route('admin.complaints') }}"
                class="inline-flex items-center gap-1.5 rounded-lg bg-[#073B65] px-3.5 py-1.5 text-xs font-bold text-white shadow-2xs transition hover:bg-[#052e50]">
                <span>Manage All Complaints</span>
                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                </svg>
            </a>
        </div>
    </div>
    <!-- Live Action Feedback Toast -->
    @if ($flashMessage)
    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)"
        class="mt-4 flex items-center justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-bold text-emerald-800 shadow-2xs">
        <div class="flex items-center gap-2">
            <svg class="h-4 w-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 13l4 4L19 7" />
            </svg>
            <span>{{ $flashMessage }}</span>
        </div>
        <button type="button" @click="show = false" class="text-emerald-700 hover:text-emerald-900">&times;</button>
    </div>
    @endif

    <!-- ========================================================= -->
    <!-- LIVE KPI CARDS                                            -->
    <!-- ========================================================= -->
    <div class="mt-2 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
        @php
        $totalComplaints = max(1, (int) ($this->stats['total_complaints'] ?? 0));
        $newSubmitted = (int) ($this->stats['new_submitted'] ?? 0);
        $openComplaints = (int) ($this->stats['open_complaints'] ?? 0);
        $resolvedComplaints = (int) ($this->stats['resolved_complaints'] ?? 0);
        $resolutionRate = min(100, max(0, (float) ($this->stats['resolution_rate'] ?? 0)));
        $openShare = min(100, round(($openComplaints / $totalComplaints) * 100));
        $triageShare = min(100, round(($newSubmitted / $totalComplaints) * 100));
        $numericRating = is_numeric($this->stats['avg_rating'] ?? null)
        ? (float) $this->stats['avg_rating']
        : (float) preg_replace('/[^0-9.]/', '', (string) ($this->stats['avg_rating'] ?? 0));
        @endphp

        <!-- KPI 1: Total Complaints -->
        <a href="/admin/complaints"
            class="group relative block overflow-hidden rounded-xl border border-slate-200/90 bg-white p-3.5 shadow-2xs transition-all duration-200 hover:-translate-y-0.5 hover:border-[#073B65]/40 hover:shadow-lg hover:shadow-[#073B65]/10 focus:outline-none focus:ring-4 focus:ring-[#019ed5]/20">
            <div
                class="absolute inset-x-0 top-0 h-0.5 bg-gradient-to-r from-[#073B65] via-[#0a4d82] to-[#019ed5] transition-all duration-200 group-hover:h-1">
            </div>

            <div class="flex items-start justify-between gap-2.5">
                <div class="min-w-0">
                    <p
                        class="text-[11px] font-bold uppercase tracking-wider text-slate-400 transition-colors group-hover:text-[#073B65]">
                        Total Complaints
                    </p>
                    <div class="mt-1 flex items-baseline gap-2">
                        <p class="text-2xl font-extrabold leading-none tracking-tight text-[#073B65]">
                            {{ number_format($this->stats['total_complaints']) }}
                        </p>
                        @if ($newSubmitted > 0)
                        <span
                            class="inline-flex items-center gap-1 rounded-full border border-sky-200 bg-sky-50 px-1.5 py-0.5 text-[10px] font-bold leading-none text-[#075985]">
                            <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-[#019ed5]"></span>
                            +{{ $newSubmitted }} new
                        </span>
                        @endif
                    </div>
                </div>

                <div
                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-sky-50 text-[#073B65] ring-1 ring-sky-100 transition-all duration-200 group-hover:scale-105 group-hover:bg-[#073B65] group-hover:text-white">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
            </div>

            <div class="mt-2.5 h-1 w-full overflow-hidden rounded-full bg-slate-100">
                <div class="h-full rounded-full bg-gradient-to-r from-[#073B65] to-[#019ed5] transition-all duration-500"
                    style="width: {{ $triageShare }}%"></div>
            </div>

            <div
                class="mt-2 flex items-center justify-between gap-2 border-t border-slate-100 pt-2 text-[11px] text-slate-500">
                <p class="truncate">
                    <span class="font-bold text-[#019ed5]">{{ $newSubmitted }}</span> newly submitted awaiting triage
                </p>
                <span
                    class="inline-flex shrink-0 items-center gap-0.5 font-bold text-[#073B65] opacity-75 transition-all group-hover:translate-x-0.5 group-hover:opacity-100">
                    <span>View</span>
                    <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                    </svg>
                </span>
            </div>
        </a>

        <!-- KPI 2: Open / Active Cases -->
        <a href="/admin/complaints?status=open"
            class="group relative block overflow-hidden rounded-xl border border-slate-200/90 bg-white p-3.5 shadow-2xs transition-all duration-200 hover:-translate-y-0.5 hover:border-amber-300 hover:shadow-lg hover:shadow-amber-500/10 focus:outline-none focus:ring-4 focus:ring-amber-400/20">
            <div
                class="absolute inset-x-0 top-0 h-0.5 bg-gradient-to-r from-amber-400 via-[#F4C542] to-orange-400 transition-all duration-200 group-hover:h-1">
            </div>

            <div class="flex items-start justify-between gap-2.5">
                <div class="min-w-0">
                    <p
                        class="text-[11px] font-bold uppercase tracking-wider text-slate-400 transition-colors group-hover:text-amber-700">
                        Open Cases
                    </p>
                    <div class="mt-1 flex items-baseline gap-2">
                        <p class="text-2xl font-extrabold leading-none tracking-tight text-amber-600">
                            {{ number_format($openComplaints) }}
                        </p>
                        <span
                            class="rounded-full border border-amber-200/80 bg-amber-50 px-1.5 py-0.5 text-[10px] font-bold leading-none text-amber-700">
                            {{ $openShare }}% active
                        </span>
                    </div>
                </div>

                <div
                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber-50 text-amber-600 ring-1 ring-amber-100 transition-all duration-200 group-hover:scale-105 group-hover:bg-amber-500 group-hover:text-white">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
            </div>

            <div class="mt-2.5 h-1 w-full overflow-hidden rounded-full bg-slate-100">
                <div class="h-full rounded-full bg-gradient-to-r from-amber-400 to-orange-400 transition-all duration-500"
                    style="width: {{ $openShare }}%"></div>
            </div>

            <div
                class="mt-2 flex items-center justify-between gap-2 border-t border-slate-100 pt-2 text-[11px] text-slate-500">
                <p class="truncate">
                    Submitted, under review, or in progress
                </p>
                <span
                    class="inline-flex shrink-0 items-center gap-0.5 font-bold text-amber-700 opacity-75 transition-all group-hover:translate-x-0.5 group-hover:opacity-100">
                    <span>Queue</span>
                    <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                    </svg>
                </span>
            </div>
        </a>

        <!-- KPI 3: Resolved & Closed -->
        <a href="/admin/complaints?status=resolved"
            class="group relative block overflow-hidden rounded-xl border border-slate-200/90 bg-white p-3.5 shadow-2xs transition-all duration-200 hover:-translate-y-0.5 hover:border-emerald-300 hover:shadow-lg hover:shadow-emerald-500/10 focus:outline-none focus:ring-4 focus:ring-emerald-400/20">
            <div
                class="absolute inset-x-0 top-0 h-0.5 bg-gradient-to-r from-emerald-500 to-teal-400 transition-all duration-200 group-hover:h-1">
            </div>

            <div class="flex items-start justify-between gap-2.5">
                <div class="min-w-0">
                    <p
                        class="text-[11px] font-bold uppercase tracking-wider text-slate-400 transition-colors group-hover:text-emerald-700">
                        Resolved &amp; Closed
                    </p>
                    <div class="mt-1 flex items-baseline gap-2">
                        <p class="text-2xl font-extrabold leading-none tracking-tight text-emerald-600">
                            {{ number_format($resolvedComplaints) }}
                        </p>
                        <span
                            class="rounded-full border border-emerald-200/80 bg-emerald-50 px-1.5 py-0.5 text-[10px] font-bold leading-none text-emerald-700">
                            {{ $resolutionRate }}% rate
                        </span>
                    </div>
                </div>

                <div
                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100 transition-all duration-200 group-hover:scale-105 group-hover:bg-emerald-600 group-hover:text-white">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
            </div>

            <div class="mt-2.5 h-1 w-full overflow-hidden rounded-full bg-slate-100">
                <div class="h-full rounded-full bg-gradient-to-r from-emerald-500 to-teal-400 transition-all duration-500"
                    style="width: {{ $resolutionRate }}%"></div>
            </div>

            <div
                class="mt-2 flex items-center justify-between gap-2 border-t border-slate-100 pt-2 text-[11px] text-slate-500">
                <p class="truncate">
                    <span class="font-bold text-emerald-700">{{ $resolutionRate }}%</span> overall resolution rate
                </p>
                <span
                    class="inline-flex shrink-0 items-center gap-0.5 font-bold text-emerald-700 opacity-75 transition-all group-hover:translate-x-0.5 group-hover:opacity-100">
                    <span>History</span>
                    <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                    </svg>
                </span>
            </div>
        </a>

        <!-- KPI 4: Feedback & Service Rating -->
        <a href="/admin/feedback"
            class="group relative block overflow-hidden rounded-xl border border-slate-200/90 bg-white p-3.5 shadow-2xs transition-all duration-200 hover:-translate-y-0.5 hover:border-[#019ed5]/50 hover:shadow-lg hover:shadow-[#019ed5]/15 focus:outline-none focus:ring-4 focus:ring-[#019ed5]/20">
            <div
                class="absolute inset-x-0 top-0 h-0.5 bg-gradient-to-r from-[#019ed5] via-sky-400 to-[#F4C542] transition-all duration-200 group-hover:h-1">
            </div>

            <div class="flex items-start justify-between gap-2.5">
                <div class="min-w-0">
                    <p
                        class="text-[11px] font-bold uppercase tracking-wider text-slate-400 transition-colors group-hover:text-[#075985]">
                        Feedback &amp; Rating
                    </p>
                    <div class="mt-1 flex items-baseline gap-2">
                        <p class="text-2xl font-extrabold leading-none tracking-tight text-[#073B65]">
                            {{ $this->stats['avg_rating'] }}
                        </p>
                        @if (($this->stats['new_feedback'] ?? 0) > 0)
                        <span
                            class="inline-flex items-center gap-1 rounded-full border border-sky-200 bg-sky-50 px-1.5 py-0.5 text-[10px] font-bold leading-none text-[#075985]">
                            <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-[#019ed5]"></span>
                            +{{ $this->stats['new_feedback'] }} new
                        </span>
                        @endif
                    </div>
                </div>

                <div
                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-sky-50 text-[#019ed5] ring-1 ring-sky-100 transition-all duration-200 group-hover:scale-105 group-hover:bg-[#019ed5] group-hover:text-white">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z" />
                    </svg>
                </div>
            </div>

            <div class="mt-2 flex items-center gap-0.5" aria-label="Average rating {{ $numericRating }} out of 5">
                @for ($star = 1; $star <= 5; $star++) <svg
                    class="h-3 w-3 {{ $numericRating >= ($star - 0.25) ? 'text-[#F4C542]' : 'text-slate-200' }} fill-current"
                    viewBox="0 0 20 20">
                    <path
                        d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                    </svg>
                    @endfor
                    <span class="ml-1 text-[10px] font-semibold text-slate-400">out of 5.0</span>
            </div>

            <div
                class="mt-1.5 flex items-center justify-between gap-2 border-t border-slate-100 pt-2 text-[11px] text-slate-500">
                <p class="truncate">
                    <span class="font-bold text-[#073B65]">{{ $this->stats['total_feedback'] }}</span> total
                    (<span class="font-bold text-[#019ed5]">{{ $this->stats['new_feedback'] }}</span> new)
                </p>
                <span
                    class="inline-flex shrink-0 items-center gap-0.5 font-bold text-[#019ed5] opacity-75 transition-all group-hover:translate-x-0.5 group-hover:opacity-100">
                    <span>Review</span>
                    <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                    </svg>
                </span>
            </div>
        </a>
    </div>


    <div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-12">

        <!-- LEFT: ACTIVE COMPLAINTS QUEUE -->
        <div
            class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm transition-all duration-200 lg:col-span-7">
            <div class="h-0.5 w-full bg-gradient-to-r from-[#073B65] via-[#0a4d82] to-[#019ed5]"></div>

            <div class="flex items-center justify-between gap-2.5 border-b border-slate-100 px-4 py-3 sm:px-5">
                <div class="flex items-center gap-2.5">
                    <div
                        class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-[#073B65] to-[#0a4d82] text-white shadow-xs">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                            stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-sm font-extrabold leading-tight tracking-tight text-[#073B65]">
                            Active Complaints Queue
                        </h2>
                        <p class="text-[11px] leading-tight text-slate-500">
                            Latest open cases requiring review or status updates.
                        </p>
                    </div>
                </div>

                <a href="/admin/complaints"
                    class="inline-flex shrink-0 items-center gap-1 rounded-lg border border-sky-200/80 bg-sky-50/70 px-2.5 py-1 text-[11px] font-bold text-[#075985] transition-colors hover:border-[#019ed5] hover:bg-sky-50 hover:text-[#073B65]">
                    <span>View all</span>
                    <span>&rarr;</span>
                </a>
            </div>

            @if ($this->activeComplaints->isEmpty())
            <div class="p-6 text-center">
                <div
                    class="mx-auto flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 ring-2 ring-emerald-50/80">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                </div>
                <p class="mt-2 text-xs font-extrabold text-[#073B65]">No open complaints right now</p>
                <p class="mt-0.5 text-[11px] text-slate-500">All visible complaints have been resolved or closed.</p>
            </div>
            @else
            <div class="divide-y divide-slate-100">
                @foreach ($this->activeComplaints as $complaint)
                @php
                $badge = $this->getStatusBadge($complaint->status);
                $deptName = $complaint->departmentRelation?->name ?? $complaint->department;
                @endphp
                <div wire:key="queue-complaint-{{ $complaint->id }}"
                    class="flex flex-col gap-2 px-4 py-2.5 transition-colors duration-150 hover:bg-sky-50/30 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span
                                class="rounded-md border border-sky-200/80 bg-sky-50/70 px-1.5 py-0.5 font-mono text-[11px] font-extrabold leading-none text-[#073B65]">
                                {{ $complaint->reference_number }}
                            </span>
                            <span
                                class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-bold leading-none ring-1 {{ $badge['classes'] }}">
                                {{ $badge['label'] }}
                            </span>
                            <span class="text-[10px] font-semibold text-slate-400">
                                &bull; {{ $this->getCategoryLabel($complaint->category) }}
                            </span>
                            @if ($deptName)
                            <span
                                class="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-bold leading-none text-[#073B65]">
                                {{ $deptName }}
                            </span>
                            @endif
                            @if ($complaint->attachments_count > 0)
                            <span
                                class="inline-flex items-center gap-0.5 rounded-md border border-slate-200/80 bg-slate-100/80 px-1.5 py-0.5 text-[10px] font-bold leading-none text-slate-600">
                                <svg class="h-2.5 w-2.5 text-[#019ed5]" fill="none" viewBox="0 0 24 24"
                                    stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13" />
                                </svg>
                                {{ $complaint->attachments_count }}
                            </span>
                            @endif
                        </div>

                        <p class="mt-1 truncate text-xs font-extrabold text-slate-800 sm:text-[13px]">
                            {{ $complaint->subject }}
                        </p>

                        <p class="mt-0.5 text-[11px] leading-tight text-slate-500">
                            <span class="font-semibold text-slate-600">
                                {{ $complaint->is_anonymous ? 'Anonymous Submitter' : ($complaint->submitter_name ?:
                                'Unknown') }}
                            </span>
                            <span class="mx-1 text-slate-300">&bull;</span>
                            <span>{{ $complaint->created_at->diffForHumans() }}</span>
                        </p>
                    </div>

                    <!-- Quick Stage Buttons -->
                    <div class="flex shrink-0 items-center gap-1.5">
                        @if ($complaint->status === 'submitted')
                        <button type="button" wire:click="advanceComplaintStatus({{ $complaint->id }}, 'under_review')"
                            class="cursor-pointer rounded-lg border border-indigo-200 bg-indigo-50/90 px-2.5 py-1 text-[11px] font-bold text-indigo-700 transition-colors hover:border-indigo-600 hover:bg-indigo-600 hover:text-white focus:outline-none">
                            Start Review
                        </button>
                        @elseif ($complaint->status === 'under_review')
                        <button type="button" wire:click="advanceComplaintStatus({{ $complaint->id }}, 'in_progress')"
                            class="cursor-pointer rounded-lg border border-amber-200 bg-amber-50/90 px-2.5 py-1 text-[11px] font-bold text-amber-800 transition-colors hover:border-amber-500 hover:bg-amber-500 hover:text-white focus:outline-none">
                            Mark In Progress
                        </button>
                        @elseif ($complaint->status === 'in_progress')
                        <button type="button" wire:click="advanceComplaintStatus({{ $complaint->id }}, 'resolved')"
                            class="cursor-pointer rounded-lg border border-emerald-200 bg-emerald-50/90 px-2.5 py-1 text-[11px] font-bold text-emerald-700 transition-colors hover:border-emerald-600 hover:bg-emerald-600 hover:text-white focus:outline-none">
                            Quick Resolve
                        </button>
                        @endif

                        <a href="/admin/complaints?search={{ urlencode($complaint->reference_number) }}"
                            class="inline-flex items-center rounded-lg border border-slate-200 bg-slate-50/70 px-2.5 py-1 text-[11px] font-bold text-[#073B65] transition-colors hover:border-[#019ed5] hover:bg-white hover:text-[#019ed5] focus:outline-none">
                            Open
                        </a>
                    </div>
                </div>
                @endforeach
            </div>
            @endif
        </div>

        <!-- RIGHT: RECENT FEEDBACK -->
        <div
            class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm transition-all duration-200 lg:col-span-5">
            <div class="h-0.5 w-full bg-gradient-to-r from-[#019ed5] via-[#075985] to-[#F4C542]"></div>

            <div class="flex items-center justify-between gap-2.5 border-b border-slate-100 px-4 py-3 sm:px-5">
                <div class="flex items-center gap-2.5">
                    <div
                        class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-[#019ed5] to-[#075985] text-white shadow-xs">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                            stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M8 10h8M8 14h5m-9 5l3.5-3H17a3 3 0 003-3V6a3 3 0 00-3-3H7a3 3 0 00-3 3v10a3 3 0 001 3z" />
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-sm font-extrabold leading-tight tracking-tight text-[#073B65]">
                            Recent Feedback
                        </h2>
                        <p class="text-[11px] leading-tight text-slate-500">
                            Latest service ratings and suggestions.
                        </p>
                    </div>
                </div>

                <a href="/admin/feedback"
                    class="inline-flex shrink-0 items-center gap-1 rounded-lg border border-sky-200/80 bg-sky-50/70 px-2.5 py-1 text-[11px] font-bold text-[#075985] transition-colors hover:border-[#019ed5] hover:bg-sky-50 hover:text-[#073B65]">
                    <span>View all</span>
                    <span>&rarr;</span>
                </a>
            </div>

            @if ($this->recentFeedback->isEmpty())
            <div class="p-6 text-center">
                <div
                    class="mx-auto flex h-10 w-10 items-center justify-center rounded-xl bg-sky-50 text-[#019ed5] ring-2 ring-sky-50/80">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M8 10h8M8 14h5m-9 5l3.5-3H17a3 3 0 003-3V6a3 3 0 00-3-3H7a3 3 0 00-3 3v10a3 3 0 001 3z" />
                    </svg>
                </div>
                <p class="mt-2 text-xs font-extrabold text-[#073B65]">No feedback received yet</p>
                <p class="mt-0.5 text-[11px] text-slate-500">Service ratings and comments from users will appear here.
                </p>
            </div>
            @else
            <div class="divide-y divide-slate-100">
                @foreach ($this->recentFeedback as $item)
                @php
                $badge = $this->getStatusBadge($item->status ?? 'new');
                $rating = (int) ($item->rating ?? 0);
                @endphp
                <div wire:key="recent-feedback-{{ $item->id }}"
                    class="px-4 py-2.5 transition-colors duration-150 hover:bg-sky-50/30 sm:px-5">
                    <div class="flex flex-wrap items-center justify-between gap-1.5">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span
                                class="rounded-md border border-sky-200/80 bg-sky-50/70 px-1.5 py-0.5 font-mono text-[11px] font-extrabold leading-none text-[#073B65]">
                                {{ $item->reference_number }}
                            </span>
                            <span
                                class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-bold leading-none ring-1 {{ $badge['classes'] }}">
                                {{ $badge['label'] }}
                            </span>
                        </div>

                        @if ($rating > 0)
                        <div class="flex items-center gap-0.5" aria-label="{{ $rating }} out of 5 stars">
                            @for ($i = 1; $i <= 5; $i++) <svg
                                class="h-3 w-3 {{ $i <= $rating ? 'text-[#F4C542] fill-[#F4C542]' : 'text-slate-200 fill-slate-200' }}"
                                viewBox="0 0 20 20">
                                <path
                                    d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                                </svg>
                                @endfor
                        </div>
                        @endif
                    </div>

                    @if (filled($item->comment ?? $item->message))
                    <p class="mt-1 line-clamp-2 text-xs leading-snug text-slate-700">
                        "{{ $item->comment ?? $item->message }}"
                    </p>
                    @endif

                    <div class="mt-1.5 flex items-center justify-between gap-2 text-[11px] text-slate-500">
                        <div class="truncate">
                            <span class="font-semibold text-slate-600">
                                {{ $item->is_anonymous ? 'Anonymous' : ($item->submitter_name ?: 'Visitor') }}
                            </span>
                            @if (filled($item->category))
                            <span class="mx-1 text-slate-300">&bull;</span>
                            <span>{{ $this->getCategoryLabel($item->category) }}</span>
                            @endif
                            <span class="mx-1 text-slate-300">&bull;</span>
                            <span>{{ $item->created_at->diffForHumans() }}</span>
                        </div>

                        @if (($item->status ?? 'new') !== 'reviewed')
                        <button type="button" wire:click="markFeedbackReviewed({{ $item->id }})"
                            class="shrink-0 cursor-pointer rounded-lg border border-emerald-200 bg-emerald-50/90 px-2 py-0.5 text-[10px] font-bold text-emerald-700 transition-colors hover:border-emerald-600 hover:bg-emerald-600 hover:text-white">
                            Mark Reviewed
                        </button>
                        @endif
                    </div>
                </div>
                @endforeach
            </div>
            @endif
        </div>

    </div>
</div>