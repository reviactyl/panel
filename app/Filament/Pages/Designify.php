<?php

namespace App\Filament\Pages;

use App\Contracts\Repository\SettingsRepositoryInterface;
use App\Filament\AdminAccess;
use App\Filament\Components\Alert;
use App\Filament\Components\ImageInput;
use App\Filament\Components\SiteImageInput;
use App\Services\Acl\RolePermission;
use App\Services\Designify\SiteImageService;
use App\Traits\Helpers\AvailableLanguages;
use Filament\Actions\Action;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Notifications\Notification;
use Filament\Pages\Concerns\InteractsWithHeaderActions;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Contracts\HasSchemas;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class Designify extends Page implements HasSchemas
{
    use AvailableLanguages;
    use InteractsWithForms;
    use InteractsWithHeaderActions;

    public static function canAccess(): bool
    {
        return AdminAccess::allows(RolePermission::RESOURCE_DESIGNIFY, RolePermission::UPDATE);
    }

    protected static string|\BackedEnum|null $navigationIcon = 'tabler-palette';

    protected static string|\BackedEnum|null $activeNavigationIcon = 'tabler-palette-filled';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.designify';

    public ?array $data = [];

    public array $siteImageFiles = [];

    public bool $hasSelectedBackgroundIcon = false;

    protected array $settingKeys = [
        'designify:customCopyright',
        'designify:copyright',
        'designify:defaultTheme',
        'designify:disableAnimations',
        'designify:isUnderMaintenance',
        'designify:maintenance',
        'designify:colorPrimary',
        'designify:colorSuccess',
        'designify:colorDanger',
        'designify:colorSecondary',
        'designify:palettePreset',
        'designify:color50',
        'designify:color100',
        'designify:color200',
        'designify:color300',
        'designify:color400',
        'designify:color500',
        'designify:color600',
        'designify:color700',
        'designify:color800',
        'designify:color900',
        'designify:color950',
        'designify:color50L',
        'designify:color100L',
        'designify:color200L',
        'designify:color300L',
        'designify:color400L',
        'designify:color500L',
        'designify:color600L',
        'designify:color700L',
        'designify:color800L',
        'designify:color900L',
        'designify:color950L',
        'designify:sidebarLogout',
        'designify:sidebarButtons',
        'designify:background',
        'designify:backgroundScope',
        'designify:backgroundOverlay',
        'designify:backgroundOverlayOpacity',
        'designify:backgroundOverlayColor',
        'designify:backgroundOverlayStyle',
        'designify:backgroundOverlayColorEnd',
        'designify:backgroundOverlayDirection',
        'designify:backgroundSize',
        'designify:backgroundPosition',
        'designify:backgroundRepeat',
        'designify:backgroundAttachment',
        'designify:backgroundSurfaceOpacity',
        'designify:radius',
        'designify:allocationBlur',
        'designify:fontFamily',
        'designify:headingFontFamily',
        'designify:interfaceScale',
        'designify:headingFontWeight',
        'designify:bodyLineHeight',
        'designify:letterSpacing',
        'designify:surfaceStyle',
        'designify:surfaceBlur',
        'designify:cardStyle',
        'designify:cardHoverEffect',
        'designify:buttonStyle',
        'designify:buttonShape',
        'designify:animationPreset',
        'designify:animationSpeed',
        'designify:site_color',
        'designify:site_title',
        'designify:site_description',
        'designify:site_image',
        'designify:site_favicon',
        'designify:alwaysShowKillButton',
        'designify:cardType',
        'designify:cardIconStyle',
        'designify:cardIconSize',
        'designify:fileLayout',
        'designify:serverOrganization',
        'designify:layoutType',
        'designify:headerStyle',
        'designify:avatarType',
        'designify:errors:403:title',
        'designify:errors:403:message',
        'designify:errors:403:button',
        'designify:errors:403:image',
        'designify:errors:403:color',
        'designify:errors:404:title',
        'designify:errors:404:message',
        'designify:errors:404:button',
        'designify:errors:404:image',
        'designify:errors:404:color',
        'designify:errors:500:title',
        'designify:errors:500:message',
        'designify:errors:500:button',
        'designify:errors:500:image',
        'designify:errors:500:color',
    ];

    public function getHeading(): string
    {
        return trans('admin/settings.designify.title');
    }

    public static function getNavigationLabel(): string
    {
        return trans('admin/settings.designify.title');
    }

    public function getTitle(): string
    {
        return trans('admin/settings.designify.title');
    }

    public static function getNavigationGroup(): ?string
    {
        return trans('admin/navigation.administration.title');
    }

    public function mount(): void
    {
        $settings = app(SettingsRepositoryInterface::class);
        $config = app(ConfigRepository::class);

        $formData = [];

        foreach ($this->settingKeys as $key) {

            $value = $settings->get("settings::$key", null);

            if ($value === null) {
                $value = $config->get(Str::replace(':', '.', $key));
            }

            if ($value === 'true') {
                $value = true;
            }
            if ($value === 'false') {
                $value = false;
            }

            // Decode JSON for fields that should be arrays
            if ($key === 'designify:sidebarButtons') {
                $value = is_string($value) ? json_decode($value, true) ?? [] : $value;
            }

            $formData[$key] = $value;
        }

        $form = $this->getForm('form');

        if ($form !== null) {
            $form->fill($formData);
        }

        $this->hasSelectedBackgroundIcon = ($formData['designify:cardIconStyle'] ?? 'classic') === 'background';
    }

    protected function getFormSchema(): array
    {
        return [
            Tabs::make('settings-tabs')
                ->disabled(fn (): bool => config('panel.load_environment_only'))
                ->live(debounce: 300)
                ->persistTabInQueryString()
                ->vertical()
                ->extraAttributes(['class' => 'designify-settings-tabs', 'x-effect' => "\$dispatch('designify-tab-changed', { emails: tab === 'emails' })"])
                ->tabs([
                    Tab::make('general')
                        ->label(trans('admin/settings.designify.general'))
                        ->icon('tabler-settings-2')
                        ->schema($this->generalSettings()),

                    Tab::make('colors')
                        ->label(trans('admin/settings.designify.colors'))
                        ->icon('tabler-palette')
                        ->schema($this->colorSettings()),

                    Tab::make('looks')
                        ->label(trans('admin/settings.designify.look-and-feel'))
                        ->icon('tabler-layers-intersect')
                        ->schema($this->lookAndFeelSettings()),

                    Tab::make('layout')
                        ->label(trans('admin/settings.designify.layout'))
                        ->icon('tabler-layout-grid')
                        ->schema($this->layoutSettings()),

                    Tab::make('meta')
                        ->label(trans('admin/settings.designify.meta-options'))
                        ->icon('tabler-link')
                        ->schema($this->siteSettings()),

                    Tab::make('errors')
                        ->label(trans('admin/settings.designify.error-pages'))
                        ->icon('tabler-device-imac-exclamation')
                        ->schema($this->errorSettings()),

                    Tab::make('emails')
                        ->key('emails')
                        ->label(trans('admin/email.emails'))
                        ->icon('tabler-mail')
                        ->schema([]),

                    Tab::make('sidebar')
                        ->label(trans('admin/settings.designify.sidebar'))
                        ->icon('tabler-layout-sidebar')
                        ->schema($this->sidebarSettings()),
                ]),
            ...$this->environmentNotice(),
        ];
    }

    private function environmentNotice(): array
    {
        return [
            Alert::make()
                ->title('App Environment Only Mode Enabled')
                ->description(new HtmlString('Your Panel is currently configured to read settings from the environment only. You will need to set <code>APP_ENVIRONMENT_ONLY=false</code> in your environment file in order to load settings dynamically.'))
                ->warning()
                ->columnSpanFull()
                ->visible(fn (): bool => config('panel.load_environment_only')),

        ];
    }

    private function generalSettings(): array
    {
        return [
            Section::make(trans('admin/settings.designify.section-footer'))
                ->description(trans('admin/settings.designify.section-footer-description'))
                ->icon('tabler-copyright')
                ->columns(1)
                ->schema([
                    Toggle::make('designify:customCopyright')
                        ->label(trans('admin/settings.designify.custom-copyright'))
                        ->inline(false)
                        ->columnSpan(1),

                    Textarea::make('designify:copyright')
                        ->label(trans('admin/settings.designify.copyright-text'))
                        ->rows(3)
                        ->required()
                        ->columnSpan(1),
                ]),

            Section::make(trans('admin/settings.designify.section-maintenance'))
                ->description(trans('admin/settings.designify.section-maintenance-description'))
                ->icon('tabler-tool')
                ->columns(1)
                ->schema([
                    Toggle::make('designify:isUnderMaintenance')
                        ->label(trans('admin/settings.designify.maintenance-mode'))
                        ->inline(false)
                        ->columnSpan(1),

                    Textarea::make('designify:maintenance')
                        ->label(trans('admin/settings.designify.maintenance-message'))
                        ->rows(3)
                        ->required()
                        ->columnSpan(1),
                ]),

            Section::make(trans('admin/settings.designify.section-behavior'))
                ->description(trans('admin/settings.designify.section-behavior-description'))
                ->icon('tabler-adjustments-horizontal')
                ->columns(1)
                ->schema([
                    Toggle::make('designify:alwaysShowKillButton')
                        ->label(trans('admin/settings.designify.always-show-kill-button'))
                        ->inline(false)
                        ->columnSpan(1),

                    Select::make('designify:defaultTheme')
                        ->label(trans('admin/settings.designify.default-theme'))
                        ->helperText(trans('admin/settings.designify.default-theme-helper'))
                        ->options([
                            'system' => trans('admin/settings.designify.theme-system'),
                            'light' => trans('admin/settings.designify.theme-light'),
                            'dark' => trans('admin/settings.designify.theme-dark'),
                        ])
                        ->native(false)
                        ->required()
                        ->columnSpan(1),

                    Toggle::make('designify:disableAnimations')
                        ->label(trans('admin/settings.designify.disable-animations'))
                        ->helperText(trans('admin/settings.designify.disable-animations-helper'))
                        ->live()
                        ->inline(false)
                        ->columnSpan(1),

                    Select::make('designify:avatarType')
                        ->label(trans('admin/settings.designify.avatar-type'))
                        ->helperText(trans('admin/settings.designify.avatar-type-description'))
                        ->options([
                            'gravatar' => 'Gravatar',
                            'initials' => 'Initials',
                            'identicon' => 'Identicon',
                            'loops' => 'Loops',
                            'waves' => 'Waves',
                            'critters' => 'Critters',
                            'pixelbot' => 'Pixelbot',
                            'thumbs' => 'Thumbs',
                        ])
                        ->required()
                        ->columnSpan(1),
                ]),
        ];
    }

    private function colorSettings(): array
    {
        return [
            Section::make(trans('admin/settings.designify.palette-presets'))
                ->description(trans('admin/settings.designify.palette-presets-helper'))
                ->icon('tabler-color-swatch')
                ->columns(1)
                ->schema([
                    Select::make('designify:palettePreset')
                        ->label(trans('admin/settings.designify.palette-preset'))
                        ->options([
                            'blue' => trans('admin/settings.designify.palette-blue'),
                            'violet' => trans('admin/settings.designify.palette-violet'),
                            'emerald' => trans('admin/settings.designify.palette-emerald'),
                            'rose' => trans('admin/settings.designify.palette-rose'),
                            'amber' => trans('admin/settings.designify.palette-amber'),
                            'cyan' => trans('admin/settings.designify.palette-cyan'),
                            'slate' => trans('admin/settings.designify.palette-slate'),
                            'custom' => trans('admin/settings.designify.palette-custom'),
                        ])
                        ->native(false)
                        ->live()
                        ->afterStateUpdated(function (?string $state, Set $set): void {
                            $palettes = [
                                'blue' => ['colorPrimary' => '#3b82f6', 'colorSuccess' => '#3D8F1F', 'colorDanger' => '#8F1F20', 'colorSecondary' => '#2B2B40'],
                                'violet' => ['colorPrimary' => '#8b5cf6', 'colorSuccess' => '#16a34a', 'colorDanger' => '#e11d48', 'colorSecondary' => '#312e81'],
                                'emerald' => ['colorPrimary' => '#10b981', 'colorSuccess' => '#84cc16', 'colorDanger' => '#ef4444', 'colorSecondary' => '#064e3b'],
                                'rose' => ['colorPrimary' => '#f43f5e', 'colorSuccess' => '#22c55e', 'colorDanger' => '#be123c', 'colorSecondary' => '#4c0519'],
                                'amber' => ['colorPrimary' => '#f59e0b', 'colorSuccess' => '#16a34a', 'colorDanger' => '#dc2626', 'colorSecondary' => '#78350f'],
                                'cyan' => ['colorPrimary' => '#06b6d4', 'colorSuccess' => '#22c55e', 'colorDanger' => '#f43f5e', 'colorSecondary' => '#164e63'],
                                'slate' => ['colorPrimary' => '#64748b', 'colorSuccess' => '#16a34a', 'colorDanger' => '#ef4444', 'colorSecondary' => '#1e293b'],
                            ];

                            foreach ($palettes[$state ?? ''] ?? [] as $key => $color) {
                                $set('designify:'.$key, $color);
                            }
                        }),
                ]),

            Section::make(trans('admin/settings.designify.basic-colors'))
                ->columns(2)
                ->icon('tabler-palette')
                ->schema([
                    ColorPicker::make('designify:colorPrimary')
                        ->label(trans('admin/settings.designify.primary'))
                        ->afterStateUpdated(fn (Set $set) => $set('designify:palettePreset', 'custom')),
                    ColorPicker::make('designify:colorSuccess')
                        ->label(trans('admin/settings.designify.success'))
                        ->afterStateUpdated(fn (Set $set) => $set('designify:palettePreset', 'custom')),
                    ColorPicker::make('designify:colorDanger')
                        ->label(trans('admin/settings.designify.danger'))
                        ->afterStateUpdated(fn (Set $set) => $set('designify:palettePreset', 'custom')),
                    ColorPicker::make('designify:colorSecondary')
                        ->label(trans('admin/settings.designify.secondary'))
                        ->afterStateUpdated(fn (Set $set) => $set('designify:palettePreset', 'custom')),
                ]),

            Section::make(trans('admin/settings.designify.dark-colors'))
                ->columns(2)
                ->icon('tabler-color-swatch')
                ->schema([
                    ColorPicker::make('designify:color50')->label('50'),
                    ColorPicker::make('designify:color100')->label('100'),
                    ColorPicker::make('designify:color200')->label('200'),
                    ColorPicker::make('designify:color300')->label('300'),
                    ColorPicker::make('designify:color400')->label('400'),
                    ColorPicker::make('designify:color500')->label('500'),
                    ColorPicker::make('designify:color600')->label('600'),
                    ColorPicker::make('designify:color700')->label('700'),
                    ColorPicker::make('designify:color800')->label('800'),
                    ColorPicker::make('designify:color900')->label('900'),
                    ColorPicker::make('designify:color950')->label('950'),
                ]),

            Section::make(trans('admin/settings.designify.light-colors'))
                ->columns(2)
                ->icon('tabler-color-swatch')
                ->schema([
                    ColorPicker::make('designify:color50L')->label('50'),
                    ColorPicker::make('designify:color100L')->label('100'),
                    ColorPicker::make('designify:color200L')->label('200'),
                    ColorPicker::make('designify:color300L')->label('300'),
                    ColorPicker::make('designify:color400L')->label('400'),
                    ColorPicker::make('designify:color500L')->label('500'),
                    ColorPicker::make('designify:color600L')->label('600'),
                    ColorPicker::make('designify:color700L')->label('700'),
                    ColorPicker::make('designify:color800L')->label('800'),
                    ColorPicker::make('designify:color900L')->label('900'),
                    ColorPicker::make('designify:color950L')->label('950'),
                ]),
        ];
    }

    private function lookAndFeelSettings(): array
    {
        return [
            Section::make(trans('admin/settings.designify.animations.title'))
                ->description(trans('admin/settings.designify.animations.description'))
                ->icon('tabler-sparkles')
                ->columns(2)
                ->schema([
                    Select::make('designify:animationPreset')
                        ->label(trans('admin/settings.designify.animations.preset'))
                        ->options([
                            'off' => trans('admin/settings.designify.animations.off'),
                            'fade' => trans('admin/settings.designify.animations.fade'),
                            'slide' => trans('admin/settings.designify.animations.slide'),
                            'scale' => trans('admin/settings.designify.animations.scale'),
                        ])
                        ->required()
                        ->live(),

                    Select::make('designify:animationSpeed')
                        ->label(trans('admin/settings.designify.animations.speed'))
                        ->options([
                            'fast' => trans('admin/settings.designify.animations.fast'),
                            'normal' => trans('admin/settings.designify.animations.normal'),
                            'slow' => trans('admin/settings.designify.animations.slow'),
                        ])
                        ->required()
                        ->live(),
                ]),
            Section::make(trans('admin/settings.designify.section-navigation'))
                ->description(trans('admin/settings.designify.section-navigation-description'))
                ->icon('tabler-layout-sidebar')
                ->columns(1)
                ->schema([

                    Toggle::make('designify:sidebarLogout')
                        ->label(trans('admin/settings.designify.sidebar-logout-button'))
                        ->inline(false)
                        ->columnSpan(1),
                ]),
            Section::make(trans('admin/settings.designify.background-settings'))
                ->icon('tabler-photo')
                ->columns(2)
                ->schema([
                    SiteImageInput::make('designify:background')
                        ->label(trans('admin/settings.designify.panel-background'))
                        ->helperText(trans('admin/settings.designify.panel-background-helper'))
                        ->maxLength(255)
                        ->columnSpanFull(),

                    Select::make('designify:backgroundScope')
                        ->label(trans('admin/settings.designify.background-scope'))
                        ->options([
                            'page' => trans('admin/settings.designify.background-scope-page'),
                            'all' => trans('admin/settings.designify.background-scope-all'),
                        ])
                        ->helperText(trans('admin/settings.designify.background-scope-helper'))
                        ->required()
                        ->columnSpanFull(),

                    Toggle::make('designify:backgroundOverlay')
                        ->label(trans('admin/settings.designify.background-overlay'))
                        ->helperText(trans('admin/settings.designify.background-overlay-helper'))
                        ->inline(false)
                        ->live()
                        ->columnSpanFull(),

                    TextInput::make('designify:backgroundOverlayOpacity')
                        ->label(trans('admin/settings.designify.background-overlay-opacity'))
                        ->numeric()
                        ->integer()
                        ->minValue(0)
                        ->maxValue(100)
                        ->suffix('%')
                        ->required()
                        ->visible(fn (Get $get): bool => (bool) $get('designify:backgroundOverlay'))
                        ->dehydratedWhenHidden(),

                    ColorPicker::make('designify:backgroundOverlayColor')
                        ->label(trans('admin/settings.designify.background-overlay-color'))
                        ->placeholder(trans('admin/settings.designify.background-overlay-theme'))
                        ->helperText(trans('admin/settings.designify.background-overlay-color-helper'))
                        ->regex('/^#[0-9a-fA-F]{6}$/')
                        ->nullable()
                        ->visible(fn (Get $get): bool => (bool) $get('designify:backgroundOverlay'))
                        ->dehydratedWhenHidden(),

                    Select::make('designify:backgroundOverlayStyle')
                        ->label(trans('admin/settings.designify.background-overlay-style'))
                        ->options([
                            'solid' => trans('admin/settings.designify.background-overlay-solid'),
                            'gradient' => trans('admin/settings.designify.background-overlay-gradient'),
                        ])
                        ->live()
                        ->required()
                        ->visible(fn (Get $get): bool => (bool) $get('designify:backgroundOverlay'))
                        ->dehydratedWhenHidden(),

                    ColorPicker::make('designify:backgroundOverlayColorEnd')
                        ->label(trans('admin/settings.designify.background-overlay-end-color'))
                        ->helperText(trans('admin/settings.designify.background-overlay-end-color-helper'))
                        ->regex('/^#[0-9a-fA-F]{6}$/')
                        ->nullable()
                        ->visible(fn (Get $get): bool => (bool) $get('designify:backgroundOverlay') && $get('designify:backgroundOverlayStyle') === 'gradient')
                        ->dehydratedWhenHidden(),

                    Select::make('designify:backgroundOverlayDirection')
                        ->label(trans('admin/settings.designify.background-overlay-direction'))
                        ->options([
                            'to bottom' => trans('admin/settings.designify.direction-down'),
                            'to top' => trans('admin/settings.designify.direction-up'),
                            'to right' => trans('admin/settings.designify.direction-right'),
                            'to left' => trans('admin/settings.designify.direction-left'),
                            'to bottom right' => trans('admin/settings.designify.direction-down-right'),
                            'to bottom left' => trans('admin/settings.designify.direction-down-left'),
                            'to top right' => trans('admin/settings.designify.direction-up-right'),
                            'to top left' => trans('admin/settings.designify.direction-up-left'),
                        ])
                        ->native(false)
                        ->required()
                        ->visible(fn (Get $get): bool => (bool) $get('designify:backgroundOverlay') && $get('designify:backgroundOverlayStyle') === 'gradient')
                        ->dehydratedWhenHidden(),

                    Select::make('designify:backgroundSize')
                        ->label(trans('admin/settings.designify.background-size'))
                        ->options([
                            'cover' => trans('admin/settings.designify.background-size-cover'),
                            'contain' => trans('admin/settings.designify.background-size-contain'),
                            'auto' => trans('admin/settings.designify.background-size-auto'),
                        ])
                        ->native(false)
                        ->required(),

                    Select::make('designify:backgroundPosition')
                        ->label(trans('admin/settings.designify.background-position'))
                        ->options([
                            'center' => trans('admin/settings.designify.position-center'),
                            'top' => trans('admin/settings.designify.position-top'),
                            'right' => trans('admin/settings.designify.position-right'),
                            'bottom' => trans('admin/settings.designify.position-bottom'),
                            'left' => trans('admin/settings.designify.position-left'),
                            'top right' => trans('admin/settings.designify.position-top-right'),
                            'top left' => trans('admin/settings.designify.position-top-left'),
                            'bottom right' => trans('admin/settings.designify.position-bottom-right'),
                            'bottom left' => trans('admin/settings.designify.position-bottom-left'),
                        ])
                        ->native(false)
                        ->required(),

                    Select::make('designify:backgroundRepeat')
                        ->label(trans('admin/settings.designify.background-repeat'))
                        ->options([
                            'no-repeat' => trans('admin/settings.designify.background-repeat-none'),
                            'repeat' => trans('admin/settings.designify.background-repeat-all'),
                            'repeat-x' => trans('admin/settings.designify.background-repeat-horizontal'),
                            'repeat-y' => trans('admin/settings.designify.background-repeat-vertical'),
                        ])
                        ->native(false)
                        ->required(),

                    Select::make('designify:backgroundAttachment')
                        ->label(trans('admin/settings.designify.background-attachment'))
                        ->helperText(trans('admin/settings.designify.background-attachment-helper'))
                        ->options([
                            'fixed' => trans('admin/settings.designify.background-attachment-fixed'),
                            'scroll' => trans('admin/settings.designify.background-attachment-scroll'),
                        ])
                        ->native(false)
                        ->required(),

                    TextInput::make('designify:backgroundSurfaceOpacity')
                        ->label(trans('admin/settings.designify.background-surface-opacity'))
                        ->helperText(trans('admin/settings.designify.background-surface-opacity-helper'))
                        ->numeric()
                        ->integer()
                        ->minValue(0)
                        ->maxValue(100)
                        ->suffix('%')
                        ->required()
                        ->visible(fn (Get $get): bool => $get('designify:backgroundScope') === 'all')
                        ->dehydratedWhenHidden(),
                ]),
            Section::make(trans('admin/settings.designify.section-surface'))
                ->description(trans('admin/settings.designify.section-surface-description'))
                ->icon('tabler-brush')
                ->columns(1)
                ->schema([
                    Toggle::make('designify:allocationBlur')
                        ->label(trans('admin/settings.designify.allocation-blur'))
                        ->inline(false)
                        ->columnSpan(1),

                    TextInput::make('designify:radius')
                        ->label(trans('admin/settings.designify.border-radius'))
                        ->helperText(trans('admin/settings.designify.border-radius-helper'))
                        ->maxLength(32)
                        ->columnSpan(1),

                    Select::make('designify:fontFamily')
                        ->label(trans('admin/settings.designify.font-family'))
                        ->options([
                            'Poppins' => 'Poppins',
                            'Inter' => 'Inter',
                            'Roboto' => 'Roboto',
                            'Cairo' => 'Cairo',
                            'Google+Sans' => 'Google Sans',
                            'Playpen+Sans+Arabic' => 'Playpen Sans Arabic',
                            'Noto+Sans' => 'Noto Sans',
                        ])
                        ->searchable()
                        ->native(false),

                    Select::make('designify:headingFontFamily')
                        ->label(trans('admin/settings.designify.heading-font-family'))
                        ->options([
                            'IBM+Plex+Sans' => 'IBM Plex Sans',
                            'Inter' => 'Inter',
                            'Poppins' => 'Poppins',
                            'Roboto' => 'Roboto',
                            'Manrope' => 'Manrope',
                            'DM+Sans' => 'DM Sans',
                            'Space+Grotesk' => 'Space Grotesk',
                            'Nunito+Sans' => 'Nunito Sans',
                            'Cairo' => 'Cairo',
                            'Noto+Sans' => 'Noto Sans',
                        ])
                        ->searchable()
                        ->native(false),

                    Select::make('designify:interfaceScale')
                        ->label(trans('admin/settings.designify.interface-scale'))
                        ->helperText(trans('admin/settings.designify.interface-scale-helper'))
                        ->options([90 => '90%', 95 => '95%', 100 => '100%', 105 => '105%', 110 => '110%'])
                        ->native(false)
                        ->required(),

                    Select::make('designify:headingFontWeight')
                        ->label(trans('admin/settings.designify.heading-font-weight'))
                        ->options([
                            400 => trans('admin/settings.designify.font-weight-normal'),
                            500 => trans('admin/settings.designify.font-weight-medium'),
                            600 => trans('admin/settings.designify.font-weight-semibold'),
                            700 => trans('admin/settings.designify.font-weight-bold'),
                        ])
                        ->native(false)
                        ->required(),

                    Select::make('designify:bodyLineHeight')
                        ->label(trans('admin/settings.designify.body-line-height'))
                        ->options([
                            'compact' => trans('admin/settings.designify.line-height-compact'),
                            'normal' => trans('admin/settings.designify.line-height-normal'),
                            'relaxed' => trans('admin/settings.designify.line-height-relaxed'),
                        ])
                        ->native(false)
                        ->required(),

                    Select::make('designify:letterSpacing')
                        ->label(trans('admin/settings.designify.letter-spacing'))
                        ->options([
                            'tight' => trans('admin/settings.designify.letter-spacing-tight'),
                            'normal' => trans('admin/settings.designify.letter-spacing-normal'),
                            'wide' => trans('admin/settings.designify.letter-spacing-wide'),
                        ])
                        ->native(false)
                        ->required()
                        ->columnSpanFull(),
                ]),

            Section::make(trans('admin/settings.designify.surface-controls'))
                ->description(trans('admin/settings.designify.surface-controls-helper'))
                ->icon('tabler-layers')
                ->columns(2)
                ->schema([
                    Select::make('designify:surfaceStyle')
                        ->label(trans('admin/settings.designify.surface-style'))
                        ->options(['solid' => trans('admin/settings.designify.surface-solid'), 'glass' => trans('admin/settings.designify.surface-glass')])
                        ->native(false)
                        ->live()
                        ->required(),

                    TextInput::make('designify:surfaceBlur')
                        ->label(trans('admin/settings.designify.surface-blur'))
                        ->helperText(trans('admin/settings.designify.surface-blur-helper'))
                        ->numeric()
                        ->integer()
                        ->minValue(0)
                        ->maxValue(24)
                        ->suffix('px')
                        ->required()
                        ->visible(fn (Get $get): bool => $get('designify:surfaceStyle') === 'glass')
                        ->dehydratedWhenHidden(),

                    Select::make('designify:cardStyle')
                        ->label(trans('admin/settings.designify.card-style'))
                        ->options([
                            'standard' => trans('admin/settings.designify.card-standard'),
                            'flat' => trans('admin/settings.designify.card-flat'),
                            'raised' => trans('admin/settings.designify.card-raised'),
                        ])
                        ->native(false)
                        ->required(),

                    Select::make('designify:cardHoverEffect')
                        ->label(trans('admin/settings.designify.card-hover-effect'))
                        ->options([
                            'none' => trans('admin/settings.designify.effect-none'),
                            'lift' => trans('admin/settings.designify.effect-lift'),
                            'glow' => trans('admin/settings.designify.effect-glow'),
                        ])
                        ->native(false)
                        ->required(),

                    Select::make('designify:buttonStyle')
                        ->label(trans('admin/settings.designify.button-style'))
                        ->options([
                            'solid' => trans('admin/settings.designify.button-solid'),
                            'soft' => trans('admin/settings.designify.button-soft'),
                            'outline' => trans('admin/settings.designify.button-outline'),
                        ])
                        ->native(false)
                        ->required(),

                    Select::make('designify:buttonShape')
                        ->label(trans('admin/settings.designify.button-shape'))
                        ->options([
                            'inherit' => trans('admin/settings.designify.button-shape-default'),
                            'rounded' => trans('admin/settings.designify.button-shape-rounded'),
                            'pill' => trans('admin/settings.designify.button-shape-pill'),
                            'square' => trans('admin/settings.designify.button-shape-square'),
                        ])
                        ->native(false)
                        ->required(),
                ]),
        ];
    }

    private function layoutSettings(): array
    {
        return [
            Section::make(trans('admin/settings.designify.section-layout'))
                ->description(trans('admin/settings.designify.section-layout-description'))
                ->icon('tabler-layout-dashboard')
                ->columns(1)
                ->schema([
                    ToggleButtons::make('designify:serverOrganization')
                        ->label(trans('dashboard/index.folders.organization'))
                        ->inline()
                        ->options([
                            'categories' => trans('dashboard/index.folders.categories'),
                            'folders' => trans('dashboard/index.folders.folders'),
                        ])
                        ->required()
                        ->columnSpanFull(),
                    ToggleButtons::make('designify:cardType')
                        ->label(trans('admin/settings.designify.server-card-layout'))
                        ->live()
                        ->inline()
                        ->icons([
                            'grid' => 'tabler-layout-grid',
                            'row' => 'tabler-layout-row',
                        ])
                        ->options([
                            'grid' => trans('admin/settings.designify.grid'),
                            'row' => trans('admin/settings.designify.row'),
                        ])
                        ->required()
                        ->columnSpanFull(),
                    Grid::make(1)
                        ->dehydratedWhenHidden()
                        ->visible(fn (Get $get): bool => $get('designify:cardType') === 'grid')
                        ->schema([
                            ToggleButtons::make('designify:cardIconStyle')
                                ->dehydratedWhenHidden()
                                ->label(trans('admin/settings.designify.card-icon-style'))
                                ->live()
                                ->afterStateUpdated(function (?string $state, Set $set): void {
                                    if ($state === 'background' && ! $this->hasSelectedBackgroundIcon) {
                                        $set('designify:cardIconSize', 'standard');
                                        $this->hasSelectedBackgroundIcon = true;
                                    }
                                })
                                ->inline()
                                ->options([
                                    'classic' => trans('admin/settings.designify.card-icon-classic'),
                                    'background' => trans('admin/settings.designify.card-icon-background'),
                                ])
                                ->required(),
                            ToggleButtons::make('designify:cardIconSize')
                                ->dehydratedWhenHidden()
                                ->label(trans('admin/settings.designify.card-icon-size'))
                                ->inline()
                                ->options([
                                    'standard' => trans('admin/settings.designify.card-icon-centered'),
                                    'enlarged' => trans('admin/settings.designify.card-icon-enlarged'),
                                ])
                                ->visible(fn (Get $get): bool => $get('designify:cardIconStyle') === 'background')
                                ->required(),
                        ]),
                    ToggleButtons::make('designify:fileLayout')
                        ->label(trans('admin/settings.designify.file-layout'))
                        ->inline()
                        ->icons([
                            'list' => 'tabler-layout-list',
                            'grid' => 'tabler-layout-grid',
                        ])
                        ->options([
                            'list' => trans('admin/settings.designify.list'),
                            'grid' => trans('admin/settings.designify.grid'),
                        ])
                        ->required()
                        ->columnSpanFull(),
                    ToggleButtons::make('designify:headerStyle')
                        ->label(trans('admin/settings.designify.header-style'))
                        ->inline()
                        ->options([
                            'classic' => trans('admin/settings.designify.classic'),
                            'modern' => trans('admin/settings.designify.modern'),
                        ])
                        ->required()
                        ->columnSpanFull(),
                    ToggleButtons::make('designify:layoutType')
                        ->label(trans('admin/settings.designify.navbar-sidebar-layout'))
                        ->inline()
                        ->icons([
                            'modern' => 'tabler-layout-dashboard',
                            'classic' => 'tabler-layout-kanban',
                            'compact' => 'tabler-layout-list',
                            'accent' => 'tabler-layout-bottombar',
                        ])
                        ->options([
                            'modern' => trans('admin/settings.designify.modern'),
                            'classic' => trans('admin/settings.designify.classic'),
                            'compact' => trans('admin/settings.designify.compact'),
                            'accent' => trans('admin/settings.designify.accent'),
                        ])
                        ->required()
                        ->columnSpanFull(),
                ]),
        ];
    }

    private function siteSettings(): array
    {
        return [
            Section::make(trans('admin/settings.designify.section-identity'))
                ->description(trans('admin/settings.designify.section-identity-description'))
                ->icon('tabler-world-www')
                ->columns(1)
                ->schema([
                    TextInput::make('designify:site_title')
                        ->label(trans('admin/settings.designify.site-title'))
                        ->required()
                        ->maxLength(255)
                        ->columnSpan(1),

                    Textarea::make('designify:site_description')
                        ->label(trans('admin/settings.designify.site-description'))
                        ->rows(3)
                        ->required()
                        ->columnSpan(1),

                    SiteImageInput::make('designify:site_image')
                        ->label(trans('admin/settings.designify.site-image'))
                        ->required()
                        ->maxLength(255)
                        ->columnSpan(1),

                    SiteImageInput::make('designify:site_favicon')
                        ->label(trans('admin/settings.designify.site-favicon'))
                        ->required()
                        ->maxLength(255)
                        ->columnSpan(1),

                    ColorPicker::make('designify:site_color')
                        ->label(trans('admin/settings.designify.site-color'))
                        ->required()
                        ->columnSpan(1),
                ]),
        ];
    }

    public function updatedSiteImageFiles(mixed $value, string $key): void
    {
        abort_unless(static::canAccess() && ! config('panel.load_environment_only'), 403);
        abort_unless(in_array($key, ['site_image', 'site_favicon', 'background'], true), 422);
        if (! $value instanceof TemporaryUploadedFile) {
            return;
        }

        $attribute = 'siteImageFiles.'.$key;
        $this->resetValidation($attribute);
        $this->data['designify:'.$key] = app(SiteImageService::class)->store(
            $value,
            $attribute,
            trans('admin/settings.designify.'.($key === 'background' ? 'panel-background' : str_replace('_', '-', $key))),
        );
        unset($this->siteImageFiles[$key]);
        $this->updatedData();
    }

    private function errorSettings(): array
    {
        return [
            Section::make(trans('admin/settings.designify.error-404'))
                ->columns(1)
                ->iconColor('warning')
                ->icon('tabler-device-imac-exclamation')
                ->schema([
                    TextInput::make('designify:errors:404:title')
                        ->label(trans('admin/settings.designify.title'))
                        ->required()
                        ->columnSpan(1),
                    TextInput::make('designify:errors:404:button')
                        ->label(trans('admin/settings.designify.button-text'))
                        ->required()
                        ->columnSpan(1),
                    Textarea::make('designify:errors:404:message')
                        ->label(trans('admin/settings.designify.message'))
                        ->rows(3)
                        ->required()
                        ->columnSpanFull(),
                    ImageInput::make('designify:errors:404:image')
                        ->label(trans('admin/settings.designify.site-image')),
                    ColorPicker::make('designify:errors:404:color')
                        ->label(trans('admin/settings.designify.site-color')),
                ]),

            Section::make(trans('admin/settings.designify.error-403'))
                ->columns(1)
                ->icon('tabler-device-imac-exclamation')
                ->iconColor('primary')
                ->schema([
                    TextInput::make('designify:errors:403:title')
                        ->label(trans('admin/settings.designify.title'))
                        ->required()
                        ->columnSpan(1),
                    TextInput::make('designify:errors:403:button')
                        ->label(trans('admin/settings.designify.button-text'))
                        ->required()
                        ->columnSpan(1),
                    Textarea::make('designify:errors:403:message')
                        ->label(trans('admin/settings.designify.message'))
                        ->rows(3)
                        ->required()
                        ->columnSpanFull(),
                    ImageInput::make('designify:errors:403:image')
                        ->label(trans('admin/settings.designify.site-image')),
                    ColorPicker::make('designify:errors:403:color')
                        ->label(trans('admin/settings.designify.site-color')),
                ]),

            Section::make(trans('admin/settings.designify.error-500'))
                ->iconColor('danger')
                ->icon('tabler-device-imac-exclamation')
                ->columns(1)
                ->schema([
                    TextInput::make('designify:errors:500:title')
                        ->label(trans('admin/settings.designify.title'))
                        ->required()
                        ->columnSpan(1),
                    TextInput::make('designify:errors:500:button')
                        ->label(trans('admin/settings.designify.button-text'))
                        ->required()
                        ->columnSpan(1),
                    Textarea::make('designify:errors:500:message')
                        ->label(trans('admin/settings.designify.message'))
                        ->rows(3)
                        ->required()
                        ->columnSpanFull(),
                    ImageInput::make('designify:errors:500:image')
                        ->label(trans('admin/settings.designify.site-image')),
                    ColorPicker::make('designify:errors:500:color')
                        ->label(trans('admin/settings.designify.site-color')),
                ]),
        ];
    }

    private function sidebarSettings(): array
    {
        return [
            Section::make(trans('admin/settings.designify.section-sidebar-links'))
                ->description(trans('admin/settings.designify.section-sidebar-links-description'))
                ->icon('tabler-link-plus')
                ->schema([
                    Repeater::make('designify:sidebarButtons')
                        ->label(trans('admin/settings.designify.sidebar-links'))
                        ->defaultItems(1)
                        ->schema([
                            TextInput::make('label')
                                ->label(trans('admin/settings.designify.label'))
                                ->placeholder('phpMyAdmin')
                                ->maxLength(60),

                            TextInput::make('url')
                                ->label(trans('admin/settings.designify.url'))
                                ->placeholder('https://pma.reviactyl.app')
                                ->maxLength(255),

                            Toggle::make('newTab')
                                ->label(trans('admin/settings.designify.open-in-new-tab'))
                                ->inline(false),
                        ])
                        ->columns(1)
                        ->addActionLabel(trans('admin/settings.designify.add-link'))
                        ->columnSpanFull(),
                ]),
        ];
    }

    protected function getFormStatePath(): ?string
    {
        return 'data';
    }

    public function updatedData(): void
    {
        $this->dispatch('designify-preview-updated', settings: $this->getPreviewSettings());
    }

    public function getPreviewSettings(): array
    {
        $preview = [];

        foreach ($this->data ?? [] as $key => $value) {
            if (! is_string($key) || ! str_starts_with($key, 'designify:')) {
                continue;
            }

            if (in_array($key, [
                'designify:site_image',
                'designify:site_favicon',
                'designify:background',
                'designify:errors:403:image',
                'designify:errors:404:image',
                'designify:errors:500:image',
            ], true)) {
                $value = SiteImageService::normalizeUrl($value);
            }

            Arr::set($preview, str_replace(':', '.', Str::after($key, 'designify:')), $value);
        }

        return $preview;
    }

    public function save(): void
    {
        if (config('panel.load_environment_only')) {
            return;
        }

        $settings = app(SettingsRepositoryInterface::class);
        $kernel = app(Kernel::class);
        $form = $this->getForm('form');
        $data = $form?->getState() ?? [];

        foreach ($data as $key => $value) {
            // JSON encode arrays for storage
            if ($key === 'designify:sidebarButtons') {
                $value = is_array($value) ? json_encode($value) : $value;
            }

            $settings->set(
                'settings::'.$key,
                is_bool($value) ? ($value ? 'true' : 'false') : $value
            );
        }

        try {
            $kernel->call('queue:restart');
        } catch (\Throwable) {
        }

        Notification::make()
            ->title(trans('admin/settings.overview.saved'))
            ->success()
            ->send();

        $this->dispatch('$refresh');
        $this->dispatch('designify-saved', settings: $this->getPreviewSettings(), formData: $this->data);
        $this->js("window.dispatchEvent(new CustomEvent('reload-iframe'))");
    }

    public function resetToDefaults(): void
    {
        if (config('panel.load_environment_only')) {
            return;
        }

        DB::table('settings')
            ->where(fn ($query) => $query->where('key', 'like', 'settings::designify:%')->orWhere('key', 'like', 'settings::email-template:%'))
            ->delete();

        try {
            app(Kernel::class)->call('queue:restart');
        } catch (\Throwable) {
        }

        Notification::make()
            ->title(trans('admin/settings.designify.reset-to-defaults'))
            ->success()
            ->send();

        $this->dispatch('$refresh');

        $this->dispatch('designify-reset');

        // We have to reload the window after resetting designify settings.
        // Please open PR if there's another way without running js code.
        $this->js('window.__designifySkipBeforeUnload = true; window.location.reload()');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('save')
                ->label(trans('admin/settings.overview.save-btn'))
                ->icon('tabler-device-floppy')
                ->action('save')
                ->disabled(fn (): bool => config('panel.load_environment_only'))
                ->keyBindings(['mod+s']),

            Action::make('reset')
                ->label(trans('admin/settings.designify.reset-to-defaults'))
                ->icon('tabler-restore')
                ->color('danger')
                ->requiresConfirmation()
                ->disabled(fn (): bool => config('panel.load_environment_only'))
                ->modalHeading(trans('admin/settings.designify.reset-designify'))
                ->modalDescription(trans('admin/settings.designify.reset-description'))
                ->action(fn () => $this->resetToDefaults()),
        ];
    }
}
