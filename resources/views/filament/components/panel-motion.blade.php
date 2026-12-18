<script>
    document.documentElement.dataset.panelMotion = @js($panelConfiguration['animationPreset']);
    document.documentElement.dataset.panelMotionSpeed = @js($panelConfiguration['animationSpeed']);
    document.documentElement.toggleAttribute('data-reduced-motion', @js($panelConfiguration['disableAnimations']));
</script>

<div
    x-data="{ busy: false }"
    x-on:livewire:navigate.document="queueMicrotask(() => busy = !$event.defaultPrevented && !$event.detail.cached)"
    x-on:livewire:navigating.document="busy = false"
    x-on:livewire:navigated.document="busy = false"
    x-show="busy"
    x-cloak
    data-panel-progress
    aria-hidden="true"
    class="panel-progress-delayed pointer-events-none fixed inset-x-0 top-0 z-60 h-0.5"
>
    <div class="panel-progress-fill h-full bg-primary-500"></div>
</div>
