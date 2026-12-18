<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ config('designify.errors.404.title') ?? '404 - Page Not Found' }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        :root { --designify-error-color: {{ config('designify.errors.404.color') ?? '#3b82f6' }}; }
        .accent-color { color: var(--designify-error-color); }
        .accent-bg { background-color: var(--designify-error-color); }
        .accent-ring { --tw-ring-color: var(--designify-error-color); }
    </style>
    @include('errors.theme')
</head>
<body class="bg-[var(--error-background)] text-[var(--error-text)] min-h-screen flex items-center justify-center p-6">
    <div class="max-w-2xl w-full text-center space-y-8">
        <img data-designify-error-image @if($panelConfiguration['errors'][404]['image']) src="{{ $panelConfiguration['errors'][404]['image'] }}" @endif alt="404" class="mx-auto max-h-64 object-contain mb-8 {{ $panelConfiguration['errors'][404]['image'] ? '' : 'hidden' }}">
        <div data-designify-error-code class="text-9xl font-bold opacity-10 absolute inset-0 items-center justify-center pointer-events-none select-none {{ $panelConfiguration['errors'][404]['image'] ? 'hidden' : 'flex' }}">404</div>

        <div data-panel-page class="relative z-10 space-y-4">
            <h1 data-designify-error-title class="text-4xl md:text-5xl font-bold tracking-tight">
                {{ config('designify.errors.404.title') ?? 'Page Not Found' }}
            </h1>
            <p data-designify-error-message class="text-[var(--error-muted)] text-lg md:text-xl max-w-md mx-auto">
                {{ config('designify.errors.404.message') ?? 'The page you are looking for might have been removed, had its name changed, or is temporarily unavailable.' }}
            </p>
        </div>

        <div class="pt-4">
            <a data-panel-control data-designify-error-button href="/" class="inline-flex items-center px-8 py-3 rounded-xl font-semibold text-[var(--error-on-accent)] accent-bg hover:opacity-90 transition-all focus:ring-4 accent-ring outline-none">
                {{ config('designify.errors.404.button') ?? 'Back to Dashboard' }}
            </a>
        </div>
    </div>
    @include('errors.designify-preview', ['status' => 404])
</body>
</html>
