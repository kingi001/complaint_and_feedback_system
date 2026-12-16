<?php

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

new class extends Component
{
    use AuthorizesRequests;

    public string $unit = 'days';

    public int $amount = 3;

    public string $output = '';

    public bool $lastRunFailed = false;

    public ?string $lastRanAt = null;



    public function setPreset(string $unit, int $amount): void
    {
        $this->unit = $unit;
        $this->amount = $amount;
        $this->resetErrorBag();
    }

    public function clearOutput(): void
    {
        $this->output = '';
        $this->lastRunFailed = false;
        $this->lastRanAt = null;
    }

    public function runNow(): void
    {
        $this->authorize('schedule.view');
        $validated = $this->validate([
            'unit'   => ['required', 'in:days,hours,minutes'],
            'amount' => ['required', 'integer', 'min:0', 'max:3650'],
        ]);

        $this->lastRunFailed = false;
        $this->lastRanAt = now()->toDateTimeString();

        try {
            $exitCode = Artisan::call('app:complaints:auto-close', [
                "--{$validated['unit']}" => (string) $validated['amount'],
            ]);

            $rawOutput = trim(Artisan::output());

            $this->lastRunFailed = $exitCode !== 0;
            $this->output = $rawOutput !== ''
                ? $rawOutput
                : ($exitCode === 0 ? 'Command completed with no console output.' : 'Command exited with an error.');
        } catch (\Throwable $e) {
            $this->lastRunFailed = true;
            $this->output = 'Error running command: ' . $e->getMessage();
        }
    }

    /**
     * @return Collection<int, array<string, string>>
     */
    #[Computed]
    public function tasks(): Collection
    {
        $schedule = app(Schedule::class);
        $timezone = config('app.timezone', 'Africa/Nairobi');

        return collect($schedule->events())->map(function ($event) use ($timezone) {
            $nextRun = $event->nextRunDate($timezone);
            $rawCommand = (string) ($event->command ?? '');
            $command = Str::contains($rawCommand, 'artisan ')
                ? Str::after($rawCommand, 'artisan ')
                : ($rawCommand !== '' ? $rawCommand : ($event->description ?? 'Scheduled Closure/Job'));

            return [
                'command'  => $command,
                'cron'     => $event->expression,
                'timezone' => $event->timezone ?? $timezone,
                'next_run' => $nextRun ? $nextRun->format('Y-m-d H:i:s') : 'N/A',
                'overlap'  => $event->withoutOverlapping ? 'Yes' : 'No',
            ];
        });
    }
};
?>

@php
$activeTimezone = config('app.timezone', 'Africa/Nairobi');
@endphp

<div class="min-h-screen bg-slate-50/90 text-slate-800">
    {{-- Full-Width Sticky Portal Header --}}
    <header
        class="sticky top-0 z-50 relative w-full overflow-hidden border-b border-white/10 bg-gradient-to-r from-[#073B65] via-[#075985] to-[#019ed5] shadow-md">
        <!-- Decorative background -->
        <div class="pointer-events-none absolute inset-0 opacity-10">
            <div class="absolute -right-20 -top-20 h-64 w-64 rounded-full border-[30px] border-white"></div>
            <div class="absolute -right-5 -bottom-32 h-72 w-72 rounded-full border-[20px] border-white"></div>
        </div>

        <div class="relative mx-auto flex max-w-7xl items-center justify-between px-4 py-2 sm:px-8">
            <!-- Logo and branding -->
            <div class="flex min-w-0 items-center gap-3.5">
                <div
                    class="group relative flex h-12 w-12 shrink-0 items-center justify-center rounded-xl border border-white/40 bg-gradient-to-br from-white via-white to-sky-50 p-1.5 shadow-md shadow-[#04233d]/30 ring-2 ring-white/15 transition-all duration-300 hover:scale-105 sm:h-14 sm:w-14">
                    <img src="{{ asset('images/BMA_Logo.png') }}" alt="Bandari Maritime Academy Logo"
                        class="h-full w-full object-contain transition-transform duration-300 group-hover:scale-105" />
                </div>

                <div class="min-w-0">
                    <h1
                        class="truncate text-sm font-extrabold leading-tight tracking-wide text-white sm:text-lg md:text-xl">
                        BANDARI MARITIME ACADEMY
                    </h1>

                    <div class="mt-0.5 flex items-center gap-2">
                        <div class="h-[2px] w-6 rounded-full bg-[#F4C542]"></div>
                        <p
                            class="truncate text-[10px] font-semibold uppercase tracking-[0.18em] text-white/85 sm:text-xs">
                            Complaint &amp; Feedback Management Portal
                        </p>
                    </div>
                </div>
            </div>

            <!-- Right side: Promise & Admin Logout -->
            <div class="flex items-center gap-2.5 sm:gap-3">
                <div
                    class="hidden lg:flex items-center gap-2.5 rounded-xl border border-white/15 bg-white/10 px-3 py-1.5 backdrop-blur-sm">
                    <div
                        class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#019ed5]/25 ring-1 ring-white/20">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-white" fill="none"
                            viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M8 10h8M8 14h5m-9 5l3.5-3H17a3 3 0 003-3V6a3 3 0 00-3-3H7a3 3 0 00-3 3v10a3 3 0 001 3z" />
                        </svg>
                    </div>
                    <div>
                        <p class="text-xs font-bold leading-tight text-white">Your voice matters</p>
                        <p class="text-[10px] leading-tight text-sky-100">We listen. We act.</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('logout') }}" class="inline">
                    @csrf
                    <button type="submit"
                        class="group inline-flex cursor-pointer items-center gap-1.5 rounded-xl border border-[#F4C542]/40 bg-[#04233d]/60 px-3.5 py-2 text-xs font-bold text-white shadow-sm backdrop-blur-sm transition-all duration-200 hover:border-[#F4C542] hover:bg-[#F4C542] hover:text-[#073B65] focus:outline-none focus:ring-2 focus:ring-[#F4C542]/60">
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

    <main class="mx-auto max-w-7xl space-y-5 px-4 py-5 sm:px-8">

        {{-- Compact Sub-Header & Navigation Bar --}}
        <div
            class="flex flex-col gap-2.5 rounded-xl border border-slate-200/90 bg-white px-4 py-3 shadow-2xs sm:flex-row sm:items-center sm:justify-between sm:px-5">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-1.5">
                    @can('dashboard.view')
                    <a href="/admin"
                        class="inline-flex items-center gap-1 rounded-md border border-slate-200 bg-slate-50 px-2 py-0.5 text-[11px] font-bold text-[#073B65] transition hover:border-[#019ed5] hover:text-[#019ed5]">
                        &larr; Overview
                    </a>
                    @endcan
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">System Automation</span>
                    <span
                        class="inline-flex items-center gap-1 rounded-full bg-[#073B65] px-2 py-0.5 text-[10px] font-bold leading-none text-[#F4C542]">
                        <span class="h-1.5 w-1.5 rounded-full bg-[#F4C542]"></span>
                        {{ $activeTimezone }}
                    </span>
                </div>
                <h2 class="mt-1 text-lg font-extrabold leading-tight tracking-tight text-[#073B65]">
                    Complaint Auto-Close Scheduler
                </h2>
                <p class="mt-0.5 text-xs leading-snug text-slate-500">
                    Monitor automated cron tasks and execute manual cutoff batches for resolved complaints.
                </p>
            </div>

            <div class="flex shrink-0 flex-wrap items-center gap-2">
                <button type="button" wire:click="$refresh" wire:loading.attr="disabled"
                    class="inline-flex cursor-pointer items-center justify-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-bold text-[#073B65] transition hover:border-[#019ed5] hover:bg-white disabled:opacity-50">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 text-[#019ed5]" fill="none"
                        viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                    </svg>
                    <span wire:loading.remove wire:target="$refresh">Refresh</span>
                    <span wire:loading wire:target="$refresh">Syncing...</span>
                </button>

                @can('complaints.view')
                <a href="/admin/complaints"
                    class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-bold text-[#073B65] transition hover:border-[#019ed5] hover:bg-white">
                    <span>Complaints Register</span>
                    <span>&rarr;</span>
                </a>
                @endcan
            </div>
        </div>

        {{-- Row 1: Manual Batch Execution (Left, 5 cols) + Console Output (Right, 7 cols) — Equal Height --}}
        <div class="grid grid-cols-1 gap-3.5 lg:grid-cols-12 lg:items-stretch">

            {{-- Left (5 cols): Manual Batch Execution --}}
            <section
                class="flex h-full flex-col justify-between rounded-xl border border-slate-200/90 bg-white px-4 py-3 shadow-2xs sm:px-5 lg:col-span-5">
                <div>
                    <div class="border-b border-slate-100 pb-2">
                        <h3 class="text-xs font-extrabold uppercase tracking-wider text-[#073B65]">
                            Manual Batch Execution
                        </h3>
                        <p class="text-[11px] leading-snug text-slate-500">
                            Close resolved complaints older than the chosen cutoff period.
                        </p>
                    </div>

                    {{-- Quick Presets --}}
                    <div class="mt-2.5">
                        <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">
                            Quick Cutoff Presets
                        </span>
                        <div class="mt-1 grid grid-cols-4 gap-1.5">
                            @foreach ([['days', 3, '3 Days'], ['days', 1, '1 Day'], ['hours', 6, '6 Hrs'], ['minutes',
                            15, '15 Mins']] as [$pUnit, $pAmount, $pLabel])
                            @php
                            $isActivePreset = $unit === $pUnit && (int) $amount === $pAmount;
                            @endphp
                            <button type="button" wire:click="setPreset('{{ $pUnit }}', {{ $pAmount }})"
                                class="cursor-pointer rounded-lg border px-2 py-1 text-center text-[11px] font-bold transition {{ $isActivePreset ? 'border-[#073B65] bg-[#073B65] text-[#F4C542]' : 'border-slate-200 bg-slate-50 text-[#073B65] hover:border-[#019ed5] hover:bg-white' }}">
                                {{ $pLabel }}
                            </button>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- Execution Form --}}
                <form wire:submit="runNow" class="mt-3 space-y-2.5">
                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label for="amount" class="mb-1 block text-[11px] font-bold text-[#073B65]">
                                Cutoff Period
                            </label>
                            <input id="amount" type="number" min="0" max="3650" wire:model="amount"
                                class="w-full rounded-lg border border-slate-200 bg-slate-50/70 px-2.5 py-1.5 text-xs font-bold text-slate-800 transition focus:border-[#019ed5] focus:bg-white focus:outline-none focus:ring-2 focus:ring-sky-100">
                            @error('amount')
                            <p class="mt-1 text-[10px] font-semibold text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="unit" class="mb-1 block text-[11px] font-bold text-[#073B65]">
                                Time Unit
                            </label>
                            <select id="unit" wire:model="unit"
                                class="w-full rounded-lg border border-slate-200 bg-slate-50/70 px-2.5 py-1.5 text-xs font-bold text-slate-800 transition focus:border-[#019ed5] focus:bg-white focus:outline-none focus:ring-2 focus:ring-sky-100">
                                <option value="days">Days</option>
                                <option value="hours">Hours</option>
                                <option value="minutes">Minutes</option>
                            </select>
                            @error('unit')
                            <p class="mt-1 text-[10px] font-semibold text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <button type="submit" wire:loading.attr="disabled" wire:target="runNow"
                        class="inline-flex w-full cursor-pointer items-center justify-center gap-1.5 rounded-lg bg-[#073B65] px-3.5 py-1.5 text-xs font-bold text-white shadow-xs transition hover:bg-[#019ed5] disabled:opacity-50">
                        <svg wire:loading.remove wire:target="runNow" xmlns="http://www.w3.org/2000/svg"
                            class="h-3.5 w-3.5 text-[#F4C542]" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                            stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z" />
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span wire:loading.remove wire:target="runNow">Run Auto-Close Now</span>
                        <span wire:loading wire:target="runNow">Executing Batch...</span>
                    </button>
                </form>
            </section>

            {{-- Right (7 cols): Console Output --}}
            <section
                class="flex h-full flex-col rounded-xl border border-slate-200/90 bg-white px-4 py-3 shadow-2xs sm:px-5 lg:col-span-7">
                <div class="flex items-center justify-between gap-2 border-b border-slate-100 pb-2">
                    <div>
                        <h3 class="text-xs font-extrabold uppercase tracking-wider text-[#073B65]">
                            Console Output
                        </h3>
                        <p class="text-[11px] leading-snug text-slate-500">
                            Live batch table and execution summary from <code
                                class="font-mono text-[#075985]">app:complaints:auto-close</code>.
                        </p>
                    </div>

                    <div class="flex shrink-0 items-center gap-1.5">
                        @if ($lastRanAt)
                        <span
                            class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold leading-none text-slate-600">
                            {{ $lastRanAt }}
                        </span>
                        @endif

                        @if ($output !== '')
                        <button type="button" wire:click="clearOutput"
                            class="cursor-pointer rounded-md border border-slate-200 bg-slate-50 px-2 py-0.5 text-[11px] font-bold text-slate-600 transition hover:border-[#019ed5] hover:text-[#019ed5]">
                            Clear
                        </button>
                        @endif
                    </div>
                </div>

                <div class="mt-2.5 flex flex-1 flex-col">
                    @if ($output !== '')
                    <span
                        class="mb-1 inline-block text-[10px] font-extrabold uppercase tracking-wider {{ $lastRunFailed ? 'text-red-700' : 'text-[#073B65]' }}">
                        {{ $lastRunFailed ? 'Execution Error' : 'Latest Run Log' }}
                    </span>

                    <pre
                        class="min-h-32 flex-1 overflow-auto rounded-lg border p-3 font-mono text-[11px] leading-relaxed {{ $lastRunFailed ? 'border-red-200 bg-red-50 text-red-900' : 'border-slate-800 bg-[#04233d] text-[#F4C542]' }}">{{ $output }}</pre>
                    @else
                    <div
                        class="flex min-h-32 flex-1 flex-col items-center justify-center rounded-lg border border-dashed border-slate-200 bg-slate-50/60 px-4 py-4 text-center">
                        <p class="text-xs font-bold text-[#073B65]">No batch output yet</p>
                        <p class="mt-0.5 text-[11px] text-slate-500">
                            Select a cutoff period on the left and click <strong class="text-slate-700">Run Auto-Close
                                Now</strong> to view results here.
                        </p>
                    </div>
                    @endif
                </div>
            </section>

        </div>

        {{-- Row 2: Full-Width Registered Cron Tasks (Increased Width & Matched Compact Height) --}}
        <div class="grid grid-cols-1 gap-3.5 lg:grid-cols-8 lg:items-stretch">
            <section
                class="flex h-full flex-col rounded-xl border border-slate-200/90 bg-white px-4 py-3 shadow-2xs sm:px-5 lg:col-span-12">
                <div class="flex items-center justify-between gap-2 border-b border-slate-100 pb-2">
                    <div>
                        <h3 class="text-xs font-extrabold uppercase tracking-wider text-[#073B65]">
                            Registered Cron Tasks
                        </h3>
                        <p class="text-[11px] leading-snug text-slate-500">
                            Active schedule definitions from <code
                                class="font-mono text-[#075985]">routes/console.php</code>
                        </p>
                    </div>
                    <span
                        class="shrink-0 rounded-full border border-sky-200 bg-sky-50 px-2 py-0.5 text-[10px] font-bold leading-none text-[#075985]">
                        {{ $this->tasks->count() }} {{ Str::plural('Task', $this->tasks->count()) }}
                    </span>
                </div>

                <div class="mt-2.5 max-h-44 overflow-auto rounded-lg border border-slate-200/80">
                    <table class="w-full border-collapse text-left text-xs">
                        <thead class="sticky top-0 z-10">
                            <tr
                                class="border-b border-slate-200 bg-slate-50/95 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                                <th class="px-3.5 py-2">Command</th>
                                <th class="px-3.5 py-2">Cron</th>
                                <th class="px-3.5 py-2">Timezone</th>
                                <th class="px-3.5 py-2">Next Run ({{ $activeTimezone }})</th>
                                <th class="px-3.5 py-2 text-right">Lock</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @forelse ($this->tasks as $task)
                            <tr class="transition hover:bg-sky-50/40">
                                <td
                                    class="whitespace-nowrap px-3.5 py-2 font-mono text-[11px] font-bold text-[#073B65]">
                                    {{ $task['command'] }}
                                </td>
                                <td class="whitespace-nowrap px-3.5 py-2 font-mono text-[11px] text-slate-600">
                                    <span class="rounded bg-slate-100 px-1.5 py-0.5 font-semibold text-slate-700">
                                        {{ $task['cron'] }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-3.5 py-2 text-[11px] text-slate-600">
                                    {{ $task['timezone'] }}
                                </td>
                                <td class="whitespace-nowrap px-3.5 py-2 text-[11px] font-semibold text-slate-800">
                                    {{ $task['next_run'] }}
                                </td>
                                <td class="whitespace-nowrap px-3.5 py-2 text-right">
                                    @if ($task['overlap'] === 'Yes')
                                    <span
                                        class="inline-flex items-center rounded-full border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[10px] font-bold leading-none text-emerald-700">
                                        Protected
                                    </span>
                                    @else
                                    <span
                                        class="inline-flex items-center rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-bold leading-none text-slate-600">
                                        Standard
                                    </span>
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="px-4 py-6 text-center text-xs font-medium text-slate-500">
                                    No scheduled tasks registered in <code
                                        class="font-mono text-[#073B65]">routes/console.php</code>.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
        </section>
</div>
</main>
</div>