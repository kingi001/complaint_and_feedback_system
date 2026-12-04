<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit" defer></script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @fluxAppearance
    <title>BMA Complaint &amp; Feedback Management System</title>
</head>

<body>
    {{ $slot }}

    <flux:toast />

    @stack('scripts')
    @livewireScripts
    @fluxScripts
</body>
</html>