<?php

use App\Ai\Agents\BmaPortalAssistant;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Ai\Exceptions\ProviderOverloadedException;
use Livewire\Component;

new class extends Component
{
    public bool $isOpen = false;
    public string $prompt = '';
    public array $messages = [];
    public ?string $errorMessage = null;

    public function mount(): void
    {
        $this->messages = [
            [
                'role' => 'assistant',
                'content' => 'Welcome to the Bandari Maritime Academy Portal Assistant. Ask me how to submit a complaint, give feedback, or paste your reference code (e.g. BMA-CMP-2026-AB12) to check status.',
            ],
        ];
    }

    public function toggle(): void
    {
        $this->isOpen = ! $this->isOpen;
        $this->errorMessage = null;
    }

    public function useQuickPrompt(string $text): void
    {
        $this->prompt = $text;
        $this->send();
    }

    public function clearChat(): void
    {
        $this->errorMessage = null;
        $this->prompt = '';
        $this->mount();
    }

    public function send(): void
    {
        $this->errorMessage = null;

        $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', trim($this->prompt)) ?? '';

        if ($text === '') {
            return;
        }

        if (mb_strlen($text) > 600) {
            $this->errorMessage = 'Please keep your message under 600 characters.';
            return;
        }

        // Scope rate limiting by IP + session ID to reduce shared-network collisions
        // Scope rate limiting by IP + session ID to reduce shared-network collisions
    $sessionPart = (request()->hasSession() && session()->isStarted())
            ? session()->getId()
            : (session()->getId() ?: 'stateless');

        $key = 'bma-assistant:' . sha1((request()->ip() ?? 'unknown') . '|' . $sessionPart);

        if (RateLimiter::tooManyAttempts($key, 15)) {
            $seconds = RateLimiter::availableIn($key);
            $this->errorMessage = "Too many messages. Please wait {$seconds} seconds before trying again.";
            return;
        }

        RateLimiter::hit($key, 60);

        $this->messages[] = [
            'role' => 'user',
            'content' => $text,
        ];

        $this->prompt = '';

        $contextualPrompt = $this->buildContextualPrompt($text);

        try {
            $response = $this->callAssistantWithFallback($contextualPrompt);

            $reply = trim((string) $response);
            $this->messages[] = [
                'role' => 'assistant',
                'content' => $reply !== '' ? $reply : 'I could not generate a response right now. Please try rephrasing your question.',
            ];
        } catch (\Throwable $e) {
            report($e);

            $this->messages[] = [
                'role' => 'assistant',
                'content' => 'I am temporarily unavailable right now. You can still submit a complaint directly or check your status using the Track Complaint page.',
            ];
        }
    }

    protected function buildContextualPrompt(string $latestMessage): string
    {
        // Exclude the initial greeting and the message we just appended, keeping last 6 turns
        $history = array_slice($this->messages, 1, -1);
        $history = array_slice($history, -6);

        if ($history === []) {
            return $latestMessage;
        }

        $formatted = collect($history)
            ->map(fn (array $msg) => strtoupper($msg['role']) . ': ' . $msg['content'])
            ->implode("\n");

        return "Recent conversation:\n{$formatted}\n\nUSER: {$latestMessage}";
    }

    protected function callAssistantWithFallback(string $input): mixed
{
    $agent = new BmaPortalAssistant;

    try {
        return $agent->prompt($input, provider: 'gemini');
    } catch (ProviderOverloadedException) {
        usleep(250_000);

        return (new BmaPortalAssistant)->prompt(
            $input,
            provider: 'gemini',
            model: 'gemini-3.5-flash-lite',
        );
    }
}
};
?>

<div class="fixed bottom-5 right-5 z-50 flex flex-col items-end gap-3" x-data="{
         scrollToBottom() {
             this.$nextTick(() => {
                 if (this.$refs.chatBody) {
                     this.$refs.chatBody.scrollTop = this.$refs.chatBody.scrollHeight;
                 }
             });
         }
     }"
    x-init="$watch('$wire.messages.length', () => scrollToBottom()); $watch('$wire.isOpen', (open) => { if (open) scrollToBottom(); })">

    {{-- Floating Chat Panel --}}
    @if ($isOpen)
    <div role="dialog" aria-modal="false" aria-label="{{ __('BMA Portal AI Assistant') }}"
        class="flex h-[500px] w-[calc(100vw-2.5rem)] max-w-sm flex-col overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-2xl shadow-[#073B65]/20 ring-1 ring-slate-900/[0.04]">

        {{-- Header --}}
        <div
            class="relative overflow-hidden bg-gradient-to-r from-[#073B65] via-[#075985] to-[#019ed5] px-4 py-3 text-white">
            <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-[#073B65] via-[#38bdf8] to-[#F4C542]"></div>

            <div class="flex items-center justify-between gap-2">
                <div class="flex min-w-0 items-center gap-2.5">
                    <div
                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-white/40 bg-white p-1 shadow-2xs">
                        <img src="{{ asset('images/BMA_Logo.png') }}" alt="{{ __('Bandari Maritime Academy Logo') }}"
                            class="h-full w-full object-contain" />
                    </div>
                    <div class="min-w-0">
                        <p class="truncate text-xs font-extrabold tracking-wide text-white">
                            {{ __('BMA Portal Assistant') }}
                        </p>
                        <p class="flex items-center gap-1.5 text-[10px] text-sky-100/90">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-400" aria-hidden="true"></span>
                            <span>{{ __('FAQ & Complaint Lookup') }}</span>
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-1">
                    <button type="button" wire:click="clearChat" title="{{ __('Reset conversation') }}"
                        aria-label="{{ __('Reset conversation') }}"
                        class="cursor-pointer rounded-lg p-1.5 text-sky-100 transition hover:bg-white/15 hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-white/60">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"
                            aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                    </button>
                    <button type="button" wire:click="toggle" title="{{ __('Close assistant') }}"
                        aria-label="{{ __('Close assistant') }}"
                        class="cursor-pointer rounded-lg p-1.5 text-sky-100 transition hover:bg-white/15 hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-white/60">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"
                            aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>
        </div>

        {{-- Messages Area --}}
        <div x-ref="chatBody" aria-live="polite" class="flex-1 space-y-3 overflow-y-auto bg-slate-50/70 p-3.5 text-xs">
            @foreach ($messages as $idx => $msg)
            <div wire:key="msg-{{ $idx }}" class="flex {{ $msg['role'] === 'user' ? 'justify-end' : 'justify-start' }}">
                <div class="max-w-[85%] rounded-2xl px-3.5 py-2.5 leading-relaxed shadow-2xs {{ $msg['role'] === 'user'
                            ? 'rounded-br-sm bg-[#073B65] text-white'
                            : 'rounded-bl-sm border border-slate-200/80 bg-white text-slate-700' }}">
                    <p class="whitespace-pre-line">{{ $msg['content'] }}</p>
                </div>
            </div>
            @endforeach

            {{-- Loading / Typing Indicator --}}
            <div wire:loading wire:target="send, useQuickPrompt" class="flex justify-start">
                <div
                    class="inline-flex items-center gap-2 rounded-2xl rounded-bl-sm border border-slate-200/80 bg-white px-3.5 py-2.5 text-slate-500 shadow-2xs">
                    <span class="h-3.5 w-3.5 animate-spin rounded-full border-2 border-[#019ed5]/30 border-t-[#073B65]"
                        aria-hidden="true"></span>
                    <span>{{ __('Checking...') }}</span>
                </div>
            </div>
        </div>

        {{-- Quick Prompts (shown on fresh chat) --}}
        @if (count($messages) <= 1) <div class="flex flex-wrap gap-1.5 border-t border-slate-100 bg-white px-3 py-2">
            <button type="button" wire:click="useQuickPrompt('How do I submit an anonymous complaint?')"
                class="cursor-pointer rounded-full border border-sky-200 bg-sky-50/70 px-2.5 py-1 text-[11px] font-semibold text-[#075985] transition hover:border-[#019ed5] hover:bg-sky-100">
                {{ __('Anonymous complaint?') }}
            </button>
            <button type="button" wire:click="useQuickPrompt('How do I track my complaint?')"
                class="cursor-pointer rounded-full border border-sky-200 bg-sky-50/70 px-2.5 py-1 text-[11px] font-semibold text-[#075985] transition hover:border-[#019ed5] hover:bg-sky-100">
                {{ __('Track status') }}
            </button>
    </div>
    @endif

    {{-- Human Fallback Strip --}}
    <div
        class="flex items-center justify-between border-t border-slate-100 bg-slate-50 px-3 py-1.5 text-[10px] font-semibold text-slate-500">
        <span>{{ __('Need direct action?') }}</span>
        <div class="flex items-center gap-2.5">
            <a href="{{ url('/complaints/create') }}" wire:navigate
                class="text-[#073B65] hover:text-[#019ed5] hover:underline">
                {{ __('New Complaint') }}
            </a>
            <span class="text-slate-300" aria-hidden="true">|</span>
            <a href="{{ url('/complaints/track') }}" wire:navigate
                class="text-[#073B65] hover:text-[#019ed5] hover:underline">
                {{ __('Track Page') }}
            </a>
        </div>
    </div>

    {{-- Input Form --}}
    <form wire:submit="send" class="border-t border-slate-200/80 bg-white p-2.5">
        @if ($errorMessage)
        <p role="alert" class="mb-1.5 px-1 text-[11px] font-semibold text-rose-600">{{ $errorMessage }}</p>
        @endif

        <div class="flex items-center gap-2">
            <input type="text" wire:model.live.debounce.150ms="prompt" maxlength="600"
                aria-label="{{ __('Ask the BMA Portal Assistant') }}"
                placeholder="{{ __('Ask a question or paste BMA-CMP-...') }}"
                class="block w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-800 placeholder:text-slate-400 transition focus:border-[#019ed5] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#019ed5]/20" />
            <button type="submit" wire:loading.attr="disabled" wire:target="send, useQuickPrompt"
                aria-label="{{ __('Send message') }}"
                class="inline-flex h-9 w-9 shrink-0 cursor-pointer items-center justify-center rounded-xl bg-gradient-to-r from-[#073B65] to-[#0a4d82] text-white shadow-2xs transition hover:from-[#052e50] hover:to-[#073B65] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#019ed5] disabled:cursor-not-allowed disabled:opacity-50">
                <svg class="h-4 w-4 text-[#F4C542]" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                    stroke-width="2.2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5" />
                </svg>
            </button>
        </div>

        @if (mb_strlen($prompt) >= 520)
        <p class="mt-1 px-1 text-right text-[10px] text-slate-400 tabular-nums">
            {{ mb_strlen($prompt) }} / 600
        </p>
        @endif
    </form>
</div>
@endif

{{-- Floating Launcher Button --}}
<button type="button" wire:click="toggle" aria-expanded="{{ $isOpen ? 'true' : 'false' }}"
    aria-label="{{ $isOpen ? __('Close portal assistant') : __('Open portal assistant') }}"
    class="group relative inline-flex cursor-pointer items-center gap-2.5 rounded-full border border-[#F4C542]/60 bg-gradient-to-r from-[#073B65] to-[#075985] px-4 py-3 text-xs font-extrabold text-white shadow-lg shadow-[#073B65]/30 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-xl focus:outline-none focus-visible:ring-4 focus-visible:ring-[#019ed5]/35">
    <span class="relative flex h-2.5 w-2.5" aria-hidden="true">
        <span
            class="absolute inline-flex h-full w-full rounded-full bg-[#F4C542] opacity-75 motion-safe:animate-ping"></span>
        <span class="relative inline-flex h-2.5 w-2.5 rounded-full bg-[#F4C542]"></span>
    </span>
    <span>{{ $isOpen ? __('Close Help') : __('BMA Assistant') }}</span>
    <svg class="h-4 w-4 text-[#F4C542]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"
        aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round"
            d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" />
    </svg>
</button>
</div>