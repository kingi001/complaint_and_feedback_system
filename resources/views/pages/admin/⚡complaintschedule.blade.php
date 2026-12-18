<?php

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Spatie\Activitylog\Facades\Activity;
use Symfony\Component\Process\Process;


new class extends Component
{
    use AuthorizesRequests;

    public string $selectedCommand = 'app:complaints:auto-close';

    public string $unit = 'days';

    public int $amount = 3;

    public string $output = '';

    public bool $lastRunFailed = false;

    public ?string $lastRanAt = null;

    /**
     * Allowlisted Artisan commands that can be executed manually from this UI.
     *
     * @return array<string, array{label: string, description: string, log_name: string, accepts_cutoff: bool}>
     */
    public function commandCatalog(): array
    {
        return [
            'app:complaints:auto-close' => [
                'label' => 'Complaints Auto-Close',
                'description' => 'Close resolved complaints older than the chosen cutoff period.',
                'log_name' => 'complaints',
                'accepts_cutoff' => true,
            ],
            'backup:clean' => [
                'label' => 'Backup Cleanup (backup:clean)',
                'description' => 'Prune expired backup archives according to backup retention policy.',
                'log_name' => 'backups',
                'accepts_cutoff' => false,
            ],
            'backup:run' => [
                'label' => 'Create Backup (backup:run)',
                'description' => 'Run an immediate database/file backup archive.',
                'log_name' => 'backups',
                'accepts_cutoff' => false,
            ],
        ];
    }

    public function selectCommand(string $command): void
    {
        if (! array_key_exists($command, $this->commandCatalog())) {
            return;
        }

        $this->selectedCommand = $command;
        $this->resetErrorBag();
    }

    public function setPreset(string $unit, int $amount): void
    {
        $this->selectedCommand = 'app:complaints:auto-close';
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

    $catalog = $this->commandCatalog();
    $validated = $this->validate([
        'selectedCommand' => ['required', 'string', 'in:' . implode(',', array_keys($catalog))],
        'unit' => ['required', 'in:days,hours,minutes'],
        'amount' => ['required', 'integer', 'min:0', 'max:3650'],
    ]);

    $command = $validated['selectedCommand'];
    $meta = $catalog[$command];

    $this->lastRunFailed = false;
    $this->lastRanAt = now()->toDateTimeString();

    $parameters = $meta['accepts_cutoff']
        ? ["--{$validated['unit']}" => (string) $validated['amount']]
        : [];

    try {
        if (PHP_OS_FAMILY === 'Windows' && in_array($command, ['backup:run', 'backup:clean'], true)) {
            [$exitCode, $rawOutput] = $this->runWindowsProcess($command, $parameters);
        } else {
            $exitCode = Artisan::call($command, $parameters);
            $rawOutput = trim(Artisan::output());
        }

        $this->lastRunFailed = $exitCode !== 0;
        $this->output = $rawOutput !== ''
            ? $rawOutput
            : ($exitCode === 0 ? 'Command completed with no console output.' : 'Command exited with an error.');

        $this->recordActivity(
            logName: $meta['log_name'],
            event: str_replace([':', '-'], '_', $command) . ($this->lastRunFailed ? '_failed' : '_succeeded'),
            description: ($this->lastRunFailed ? 'Manual run failed: ' : 'Manual run completed: ') . $command,
            properties: [
                'command' => $command,
                'parameters' => $parameters,
                'exit_code' => $exitCode,
                'source' => 'livewire_scheduler',
            ],
        );
    } catch (\Throwable $e) {
        $this->lastRunFailed = true;
        $this->output = 'Error running command: ' . $e->getMessage();

        $this->recordActivity(
            logName: $meta['log_name'],
            event: str_replace([':', '-'], '_', $command) . '_failed',
            description: 'Manual run threw an exception: ' . $command,
            properties: [
                'command' => $command,
                'parameters' => $parameters,
                'error' => $e->getMessage(),
                'source' => 'livewire_scheduler',
            ],
        );
    }
}

/**
 * Execute an Artisan backup command in a child PHP process with a complete Windows Winsock environment.
 *
 * @param  array<string, string>  $parameters
 * @return array{0: int, 1: string}
 */
protected function runWindowsProcess(string $command, array $parameters = []): array
{
    $cmd = [PHP_BINARY, base_path('artisan'), $command];

    foreach ($parameters as $key => $value) {
        $cmd[] = "{$key}={$value}";
    }

    $systemRoot = getenv('SystemRoot')
        ?: ($_SERVER['SystemRoot'] ?? $_SERVER['SYSTEMROOT'] ?? 'C:\\Windows');

    $env = array_merge(getenv() ?: [], $_SERVER, [
        'SystemRoot' => $systemRoot,
        'SYSTEMROOT' => $systemRoot,
        'WINDIR' => $systemRoot,
    ]);

    // Filter out non-string/array entries that Symfony Process rejects
    $env = array_filter($env, fn ($value): bool => is_string($value) || is_numeric($value));

    $process = new Process($cmd, base_path(), $env);
    $process->setTimeout(300);
    $process->run();

    $combined = trim($process->getOutput() . "\n" . $process->getErrorOutput());

    return [$process->getExitCode() ?? 1, $combined];
}

    protected function recordActivity(string $logName, string $event, string $description, array $properties = []): void
    {
        try {
            $logger = Activity::useLog($logName)
                ->event($event)
                ->withProperties($properties);

            if (auth()->check()) {
                $logger->causedBy(auth()->user());
            }

            $logger->log($description);
        } catch (\Throwable $exception) {
            Log::warning('Failed to write activity_log entry from scheduler component.', [
                'log_name' => $logName,
                'event' => $event,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    #[Computed]
    public function tasks(): Collection
    {
        $schedule = app(Schedule::class);
        $timezone = config('app.timezone', 'Africa/Nairobi');
        $knownCommands = array_keys($this->commandCatalog());

        return collect($schedule->events())->map(function ($event) use ($timezone, $knownCommands) {
            $nextRun = $event->nextRunDate($timezone);
            $rawCommand = (string) ($event->command ?? '');
            $command = Str::contains($rawCommand, 'artisan ')
                ? Str::after($rawCommand, 'artisan ')
                : ($rawCommand !== '' ? $rawCommand : ($event->description ?? 'Scheduled Closure/Job'));

            $matchedCommand = collect($knownCommands)->first(
                fn (string $name): bool => Str::startsWith($command, $name)
            );

            return [
                'command' => $command,
                'executable' => $matchedCommand,
                'cron' => $event->expression,
                'timezone' => $event->timezone ?? $timezone,
                'next_run' => $nextRun ? $nextRun->format('Y-m-d H:i:s') : 'N/A',
                'overlap' => $event->withoutOverlapping ? 'Yes' : 'No',
            ];
        });
    }
};
?>

@php
$activeTimezone = config('app.timezone', 'Africa/Nairobi');
$catalog = $this->commandCatalog();
$activeMeta = $catalog[$selectedCommand] ?? $catalog['app:complaints:auto-close'];
@endphp

<div class="min-h-screen bg-slate-50/90 text-slate-800">
    {{-- Full-Width Sticky Portal Header --}}
    <header
        class="sticky top-0 z-50 relative w-full overflow-hidden border-b border-white/10 bg-gradient-to-r from-[#073B65] via-[#075985] to-[#019ed5] shadow-md">
        <div class="pointer-events-none absolute inset-0 opacity-10">
            <div class="absolute -right-20 -top-20 h-64 w-64 rounded-full border-[30px] border-white"></div>
            <div class="absolute -right-5 -bottom-32 h-72 w-72 rounded-full border-[20px] border-white"></div>
        </div>

        <div class="relative mx-auto flex max-w-7xl items-center justify-between px-4 py-2 sm:px-8">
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
                    Scheduler &amp; Backup Command Runner
                </h2>
                <p class="mt-0.5 text-xs leading-snug text-slate-500">
                    Monitor automated cron tasks, select an allowlisted command, and log manual executions to <code
                        class="font-mono text-[#075985]">activity_log</code>.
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

        {{-- Row 1: Manual Command Execution (Left, 5 cols) + Console Output (Right, 7 cols) --}}
        <div class="grid grid-cols-1 gap-3.5 lg:grid-cols-12 lg:items-stretch">

            {{-- Left (5 cols): Command Runner --}}
            <section
                class="flex h-full flex-col justify-between rounded-xl border border-slate-200/90 bg-white px-4 py-3 shadow-2xs sm:px-5 lg:col-span-5">
                <div>
                    <div class="border-b border-slate-100 pb-2">
                        <h3 class="text-xs font-extrabold uppercase tracking-wider text-[#073B65]">
                            Manual Command Execution
                        </h3>
                        <p class="text-[11px] leading-snug text-slate-500">
                            {{ $activeMeta['description'] }}
                        </p>
                    </div>

                    @if ($activeMeta['accepts_cutoff'])
                    {{-- Quick Presets for Auto-Close --}}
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
                    @endif
                </div>

                {{-- Execution Form --}}
                <form wire:submit="runNow" class="mt-3 space-y-2.5">
                    <div>
                        <label for="selectedCommand" class="mb-1 block text-[11px] font-bold text-[#073B65]">
                            Command to Execute
                        </label>
                        <select id="selectedCommand" wire:model.live="selectedCommand"
                            class="w-full rounded-lg border border-slate-200 bg-slate-50/70 px-2.5 py-1.5 font-mono text-xs font-bold text-slate-800 transition focus:border-[#019ed5] focus:bg-white focus:outline-none focus:ring-2 focus:ring-sky-100">
                            @foreach ($catalog as $cmd => $meta)
                            <option value="{{ $cmd }}">{{ $meta['label'] }}</option>
                            @endforeach
                        </select>
                        @error('selectedCommand')
                        <p class="mt-1 text-[10px] font-semibold text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    @if ($activeMeta['accepts_cutoff'])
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
                    @endif

                    <div x-data="{
        elapsed: 0,
        timer: null,
        startTimer() {
            this.elapsed = 0;
            clearInterval(this.timer);
            this.timer = setInterval(() => {
                this.elapsed += 1;
            }, 1000);
        },
        stopTimer() {
            clearInterval(this.timer);
            this.timer = null;
        },
    }" x-init="$el.closest('[wire\\:id]')?.addEventListener('livewire:request-finished', () => stopTimer())"
                        x-on:livewire:request-finished.window="stopTimer()" x-on:livewire:commit.window="stopTimer()"
                        x-destroy="stopTimer()" class="space-y-1.5">
                        <button type="submit" @click="startTimer()" wire:loading.attr="disabled"
                            wire:loading.attr.aria-busy="true" wire:target="runNow"
                            class="relative inline-flex w-full cursor-pointer items-center justify-center gap-2 overflow-hidden rounded-lg bg-[#073B65] px-3.5 py-2 text-xs font-bold text-white shadow-xs transition hover:bg-[#019ed5] disabled:cursor-wait disabled:bg-[#04233d] disabled:opacity-95">
                            {{-- Idle icon & label --}}
                            <svg wire:loading.remove wire:target="runNow" xmlns="http://www.w3.org/2000/svg"
                                class="h-3.5 w-3.5 shrink-0 text-[#F4C542]" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z" />
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span wire:loading.remove wire:target="runNow" class="truncate">
                                Run {{ $selectedCommand }}
                            </span>

                            {{-- Active spinner, status & instant elapsed counter --}}
                            <span wire:loading.flex wire:target="runNow" class="items-center gap-2">
                                <svg class="h-3.5 w-3.5 shrink-0 animate-spin text-[#F4C542]"
                                    xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                        stroke-width="4" />
                                    <path class="opacity-75" fill="currentColor"
                                        d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z" />
                                </svg>
                                <span>Running {{ $selectedCommand }}</span>
                                <span class="rounded bg-white/15 px-1.5 py-0.5 font-mono text-[10px] text-[#F4C542]"
                                    x-text="elapsed + 's'">0s</span>
                            </span>

                            {{-- Indeterminate bottom progress bar --}}
                            <span wire:loading wire:target="runNow"
                                class="pointer-events-none absolute inset-x-0 bottom-0 h-0.5 overflow-hidden bg-white/15">
                                <span class="block h-full w-1/2 animate-pulse bg-[#F4C542]"></span>
                            </span>
                        </button>

                        <p wire:loading wire:target="runNow"
                            class="text-center text-[10px] font-semibold text-[#075985]">
                            Process active in background — elapsed: <span class="font-mono"
                                x-text="elapsed + 's'">0s</span>
                        </p>
                    </div>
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
                            Live output from <code class="font-mono text-[#075985]">{{ $selectedCommand }}</code>.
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
                        <p class="text-xs font-bold text-[#073B65]">No command output yet</p>
                        <p class="mt-0.5 text-[11px] text-slate-500">
                            Choose a command on the left and click <strong class="text-slate-700">Run</strong> to view
                            results here.
                        </p>
                    </div>
                    @endif
                </div>
            </section>

        </div>

        {{-- Row 2: Full-Width Registered Cron Tasks --}}
        <section class="flex flex-col rounded-xl border border-slate-200/90 bg-white px-4 py-3 shadow-2xs sm:px-5">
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

            <div class="mt-2.5 max-h-52 overflow-auto rounded-lg border border-slate-200/80">
                <table class="w-full border-collapse text-left text-xs">
                    <thead class="sticky top-0 z-10">
                        <tr
                            class="border-b border-slate-200 bg-slate-50/95 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                            <th class="px-3.5 py-2">Command</th>
                            <th class="px-3.5 py-2">Cron</th>
                            <th class="px-3.5 py-2">Timezone</th>
                            <th class="px-3.5 py-2">Next Run ({{ $activeTimezone }})</th>
                            <th class="px-3.5 py-2">Lock</th>
                            <th class="px-3.5 py-2 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse ($this->tasks as $task)
                        <tr class="transition hover:bg-sky-50/40">
                            <td class="whitespace-nowrap px-3.5 py-2 font-mono text-[11px] font-bold text-[#073B65]">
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
                            <td class="whitespace-nowrap px-3.5 py-2">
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
                            <td class="whitespace-nowrap px-3.5 py-2 text-right">
                                @if ($task['executable'])
                                <button type="button" wire:click="selectCommand('{{ $task['executable'] }}')"
                                    class="cursor-pointer rounded-md border border-slate-200 bg-slate-50 px-2 py-1 text-[10px] font-bold text-[#073B65] transition hover:border-[#019ed5] hover:bg-sky-50">
                                    {{ $selectedCommand === $task['executable'] ? 'Selected' : 'Select' }}
                                </button>
                                @else
                                <span class="text-[10px] text-slate-400">Cron only</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="px-4 py-6 text-center text-xs font-medium text-slate-500">
                                No scheduled tasks registered in <code
                                    class="font-mono text-[#073B65]">routes/console.php</code>.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

    </main>
</div>