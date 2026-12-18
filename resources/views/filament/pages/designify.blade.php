<x-filament-panels::page>
    <div
        class="designify-editor"
        wire:ignore.self
        x-data="{
            draft: @js($this->getPreviewSettings()),
            savedFormData: @js($this->data),
            isDirty: false,
            isDesktop: true,
            workspacePanel: 'preview',
            editorSurface: 'panel',
            emailDirty: false,
            emailBusy: true,
            emailReadOnly: @js(config('panel.load_environment_only')),
            previewMode: 'home',
            viewport: sessionStorage.getItem('designify-preview-viewport') || 'desktop',
            mediaQuery: null,
            syncMedia: null,
            handleBeforeUnload: null,
            handlePreviewReady: null,
            previewUrls: {
                home: @js(url('/')),
                403: @js(url('/preview/403')),
                404: @js(url('/preview/404')),
                500: @js(url('/preview/500')),
            },
            init() {
                this.mediaQuery = window.matchMedia('(max-width: 70rem)');
                this.syncMedia = () => this.isDesktop = !this.mediaQuery.matches;
                this.handleBeforeUnload = (event) => {
                    if ((!this.isDirty && !this.emailDirty) || window.__designifySkipBeforeUnload) return;
                    event.preventDefault();
                    event.returnValue = '';
                };
                this.handlePreviewReady = (event) => {
                    if (event.origin !== window.location.origin) return;
                    if (event.source !== this.$refs.previewFrame?.contentWindow) return;
                    if (event.data?.type !== 'reviactyl:designify-preview-ready') return;
                    this.sendPreview();
                };

                this.syncMedia();
                this.mediaQuery.addEventListener('change', this.syncMedia);
                window.addEventListener('beforeunload', this.handleBeforeUnload);
                window.addEventListener('message', this.handlePreviewReady);
                this.$wire.$watch('data', () => this.updateDirty());
                this.$nextTick(() => this.sendPreview());
            },
            destroy() {
                this.mediaQuery?.removeEventListener('change', this.syncMedia);
                window.removeEventListener('beforeunload', this.handleBeforeUnload);
                window.removeEventListener('message', this.handlePreviewReady);
            },
            sendPreview(settings = this.draft) {
                const payload = JSON.parse(JSON.stringify(settings));
                this.draft = payload;
                this.$refs.previewFrame?.contentWindow?.postMessage({
                    type: 'reviactyl:designify-preview',
                    settings: payload,
                }, window.location.origin);
            },
            updateDirty() {
                this.isDirty = JSON.stringify(this.$wire.data) !== JSON.stringify(this.savedFormData);
            },
            setPreview(mode) {
                this.previewMode = mode;
                this.$refs.previewFrame.src = this.previewUrls[mode];
            },
            setViewport(viewport) {
                this.viewport = viewport;
                sessionStorage.setItem('designify-preview-viewport', viewport);
            },
            refreshPreview() {
                const url = new URL(this.previewUrls[this.previewMode]);
                url.searchParams.set('designify-preview', Date.now().toString());
                this.$refs.previewFrame.src = url.toString();
            },
            openPreview() {
                if (this.isDirty) return;
                window.open(this.previewUrls[this.previewMode], '_blank', 'noopener,noreferrer');
            },
        }"
        x-on:designify-tab-changed="editorSurface = $event.detail.emails ? 'emails' : 'panel'"
        x-on:designify-preview-updated.window="sendPreview($event.detail.settings); updateDirty()"
        x-on:designify-saved.window="
            draft = $event.detail.settings;
            if (draft.animationPreset) document.documentElement.dataset.panelMotion = draft.animationPreset;
            if (draft.animationSpeed) document.documentElement.dataset.panelMotionSpeed = draft.animationSpeed;
            document.documentElement.toggleAttribute('data-reduced-motion', draft.disableAnimations === true);
            savedFormData = JSON.parse(JSON.stringify($event.detail.formData));
            updateDirty();
        "
        x-on:designify-reset.window="isDirty = false; window.__designifySkipBeforeUnload = true"
        x-on:email-state.window="emailDirty = $event.detail.dirty; emailBusy = $event.detail.busy"
        x-on:reload-iframe.window="refreshPreview()"
    >
        <header class="designify-editor__header">
            <div class="designify-editor__brand">
                <a
                    href="{{ url('/admin') }}"
                    class="designify-editor__back"
                    aria-label="{{ trans('admin/settings.designify.editor-return-to-admin') }}"
                >
                    <x-tabler-arrow-left />
                </a>
                <div class="designify-editor__brand-copy">
                    <p class="designify-editor__brand-title">Designify</p>
                </div>
            </div>

            <div x-show="editorSurface === 'panel'" class="designify-editor__mobile-switcher" aria-label="{{ trans('admin/settings.designify.editor-panel-label') }}">
                <button
                    type="button"
                    class="designify-editor__tool-button"
                    x-bind:aria-pressed="workspacePanel === 'settings'"
                    x-on:click="workspacePanel = 'settings'"
                >
                    <x-tabler-adjustments-horizontal />
                    <span>{{ trans('admin/settings.designify.editor-settings') }}</span>
                </button>
                <button
                    type="button"
                    class="designify-editor__tool-button"
                    x-bind:aria-pressed="workspacePanel === 'preview'"
                    x-on:click="workspacePanel = 'preview'"
                >
                    <x-tabler-eye />
                    <span>{{ trans('admin/settings.designify.editor-preview') }}</span>
                </button>
            </div>

            <div class="designify-editor__actions" x-show="editorSurface === 'emails'" x-cloak>
                <span class="designify-editor__save-state" :data-dirty="emailDirty.toString()" aria-live="polite">
                    <span class="designify-editor__save-state-dot" aria-hidden="true"></span>
                    <span x-text="emailDirty ? @js(trans('admin/settings.designify.editor-unsaved')) : @js(trans('admin/settings.designify.editor-saved'))"></span>
                </span>
                <x-filament::button color="gray" icon="tabler-restore" @click="$dispatch('email-reset')" x-bind:disabled="emailBusy || emailReadOnly">{{ trans('admin/settings.designify.editor-reset') }}</x-filament::button>
                <x-filament::button icon="tabler-device-floppy" @click="$dispatch('email-save')" x-bind:disabled="emailBusy || !emailDirty || emailReadOnly">{{ trans('admin/settings.designify.editor-save-changes') }}</x-filament::button>
            </div>
            <div class="designify-editor__actions" x-show="editorSurface === 'panel'">
                <span class="designify-editor__save-state" x-bind:data-dirty="isDirty.toString()" aria-live="polite">
                    <span class="designify-editor__save-state-dot" aria-hidden="true"></span>
                    <span x-text="isDirty ? @js(trans('admin/settings.designify.editor-unsaved')) : @js(trans('admin/settings.designify.editor-saved'))"></span>
                </span>
                <x-filament::button
                    color="gray"
                    icon="tabler-restore"
                    data-secondary-action="true"
                    wire:click="mountAction('reset')"
                    :disabled="config('panel.load_environment_only')"
                >
                    {{ trans('admin/settings.designify.editor-reset') }}
                </x-filament::button>
                <x-filament::button
                    icon="tabler-device-floppy"
                    wire:click="save"
                    wire:loading.attr="disabled"
                    wire:target="save"
                    :disabled="config('panel.load_environment_only')"
                >
                    <span wire:loading.remove wire:target="save">{{ trans('admin/settings.designify.editor-save-changes') }}</span>
                    <span wire:loading wire:target="save">{{ trans('admin/settings.designify.editor-saving') }}</span>
                </x-filament::button>
            </div>
        </header>

        <section x-show="editorSurface === 'emails'" x-cloak class="email-customization-workspace">
            <livewire:email-template-editor />
        </section>
        <main class="designify-editor__workspace">
            <aside
                class="designify-editor__panel designify-editor__controls"
                aria-label="{{ trans('admin/settings.designify.editor-settings-label') }}"
                x-show="editorSurface === 'emails' || isDesktop || workspacePanel === 'settings'"
                x-cloak
            >
                <div class="designify-editor__controls-form">
                    {{ $this->form }}
                </div>
            </aside>

            <section
                class="designify-editor__panel designify-editor__preview"
                aria-label="{{ trans('admin/settings.designify.editor-live-preview-label') }}"
                x-show="editorSurface === 'panel' && (isDesktop || workspacePanel === 'preview')"
                x-cloak
            >
                <div class="designify-editor__preview-bar">
                    <div class="designify-editor__preview-tools">
                        <div class="designify-editor__page-switcher" aria-label="{{ trans('admin/settings.designify.editor-preview-page') }}">
                            <button type="button" class="designify-editor__tool-button" x-bind:aria-pressed="previewMode === 'home'" x-on:click="setPreview('home')">
                                <x-tabler-home />
                                <span>{{ trans('admin/settings.designify.editor-panel') }}</span>
                            </button>
                            @foreach ([403, 404, 500] as $status)
                                <button
                                    type="button"
                                    class="designify-editor__tool-button"
                                    x-bind:aria-pressed="previewMode === '{{ $status }}'"
                                    x-on:click="setPreview('{{ $status }}')"
                                >
                                    <span>{{ $status }}</span>
                                </button>
                            @endforeach
                            <button type="button" class="designify-editor__tool-button" aria-label="{{ trans('admin/settings.designify.editor-reload-preview') }}" x-on:click="refreshPreview()">
                                <x-tabler-refresh />
                            </button>
                            <button
                                type="button"
                                class="designify-editor__tool-button"
                                aria-label="{{ trans('admin/settings.designify.editor-open-saved-preview') }}"
                                x-bind:disabled="isDirty"
                                x-bind:title="isDirty ? @js(trans('admin/settings.designify.editor-save-before-open')) : @js(trans('admin/settings.designify.editor-open-new-tab'))"
                                x-on:click="openPreview()"
                            >
                                <x-tabler-external-link />
                            </button>
                        </div>

                        <div class="designify-editor__device-switcher" aria-label="{{ trans('admin/settings.designify.editor-preview-viewport') }}">
                            <button type="button" class="designify-editor__tool-button" x-bind:aria-pressed="viewport === 'desktop'" x-on:click="setViewport('desktop')">
                                <x-tabler-device-desktop />
                                <span>{{ trans('admin/settings.designify.editor-desktop') }}</span>
                            </button>
                            <button type="button" class="designify-editor__tool-button" x-bind:aria-pressed="viewport === 'tablet'" x-on:click="setViewport('tablet')">
                                <x-tabler-device-tablet />
                                <span>{{ trans('admin/settings.designify.editor-tablet') }}</span>
                            </button>
                            <button type="button" class="designify-editor__tool-button" x-bind:aria-pressed="viewport === 'mobile'" x-on:click="setViewport('mobile')">
                                <x-tabler-device-mobile />
                                <span>{{ trans('admin/settings.designify.editor-mobile') }}</span>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="designify-editor__canvas">
                    <div class="designify-editor__frame-shell" x-bind:data-viewport="viewport">
                        <iframe
                            wire:ignore
                            x-ref="previewFrame"
                            class="designify-editor__frame"
                            src="{{ url('/') }}"
                            title="{{ trans('admin/settings.designify.editor-live-preview-title') }}"
                            x-on:load="sendPreview()"
                        ></iframe>
                    </div>
                </div>

            </section>
        </main>
    </div>
</x-filament-panels::page>
