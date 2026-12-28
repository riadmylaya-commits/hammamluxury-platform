<?php

namespace App\Filament\Partner\Forms;

use App\Domain\Catalogue\Presentation;
use App\Domain\Geo\WebsiteUrl;
use App\Domain\Media\PhotoPathPolicy;
use App\Domain\Media\PhotoProcessor;
use App\Domain\Policy\CancellationPolicy;
use App\Filament\Forms\Components\MapPicker;
use App\Filament\Forms\Components\PhoneField;
use App\Filament\Partner\Pages\RegisterSpa;
use App\Models\Amenity;
use App\Models\Category;
use App\Models\City;
use App\Models\Spa;
use App\Models\SpaHour;
use App\Models\SpaPhoto;
use Filament\Facades\Filament;
use Filament\Forms\Components\Actions;
use Filament\Forms\Components\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class SpaForm
{
    /** @return array<string, string> slug => libellé (catégorie principale) */
    public static function categories(): array
    {
        return Category::query()->active()->get()->mapWithKeys(fn (Category $c) => [$c->slug => $c->label()])->all();
    }

    /** Upload photo sécurisé : types réels, 12 Mo max, 800×600 min, ré-encodage JPEG 1600 px côté serveur (PhotoProcessor). */
    public static function photoUpload(string $name, bool $multiple = false): FileUpload
    {
        $upload = FileUpload::make($name)->label('')->image()->disk(SpaPhoto::DISK)->visibility('private')->directory('spas')
            ->acceptedFileTypes(PhotoProcessor::MIMES)->maxSize((int) (PhotoProcessor::MAX_BYTES / 1024))
            ->rules(PhotoProcessor::rules())
            ->helperText(__('partner.photo_rules', ['w' => PhotoProcessor::MIN_WIDTH, 'h' => PhotoProcessor::MIN_HEIGHT, 'mb' => (int) (PhotoProcessor::MAX_BYTES / 1024 / 1024)]))
            ->saveUploadedFileUsing(fn (FileUpload $component, TemporaryUploadedFile $file) => PhotoProcessor::storeForSpa($file, self::photoSpa($component)))
            ->fetchFileInformation(false)
            ->getUploadedFileUsing(function (FileUpload $component, string $file): ?array {
                try {
                    PhotoPathPolicy::assertCanAttach(self::photoSpa($component), $file);
                } catch (ValidationException $exception) {
                    return null;
                }
                if (PhotoPathPolicy::isExternal($file)) {
                    return ['name' => basename(parse_url($file, PHP_URL_PATH) ?: $file), 'size' => 0, 'type' => 'image/jpeg', 'url' => $file];
                }
                $disk = $component->getDisk();
                if (! $disk->exists($file)) {
                    return null;
                }

                $photo = SpaPhoto::query()->where('path', $file)->first();
                $url = $photo ? $photo->url() : $disk->temporaryUrl($file, now()->addMinutes(30));

                return ['name' => basename($file), 'size' => $disk->size($file), 'type' => $disk->mimeType($file), 'url' => $url];
            });

        return $multiple ? $upload->multiple()->reorderable()->appendFiles()->panelLayout('grid') : $upload;
    }

    /** Resolve server-owned context, never a hidden spa_id submitted with the photo. */
    private static function photoSpa(FileUpload $component): Spa
    {
        $livewire = $component->getLivewire();
        $spa = $livewire instanceof RegisterSpa ? $livewire->spa() : Filament::getTenant();
        if (! $spa instanceof Spa && method_exists($livewire, 'getRecord')) {
            $spa = $livewire->getRecord();
        }
        if (! $spa instanceof Spa) {
            throw ValidationException::withMessages([$component->getStatePath() => __('partner.photo_owner_error')]);
        }
        PhotoPathPolicy::assertCanManage($spa);

        return $spa;
    }

    public static function citySelect(): Select
    {
        return Select::make('city_id')->label(__('partner.city'))->options(fn () => City::options())->searchable()->preload()->required()->native(false);
    }

    /** Expériences proposées + équipements (référentiels admin), enregistrés via les relations many-to-many. */
    public static function services(): array
    {
        return [
            CheckboxList::make('categories')->label(__('partner.experiences'))->relationship('categories', 'name_fr', fn (Builder $query) => $query->active())
                ->getOptionLabelFromRecordUsing(fn (Category $c) => $c->label())->columns(2)->helperText(__('partner.experiences_help')),
            CheckboxList::make('amenities')->label(__('partner.amenities'))->relationship('amenities', 'name_fr', fn (Builder $query) => $query->active())
                ->getOptionLabelFromRecordUsing(fn (Amenity $a) => $a->label())->columns(2),
        ];
    }

    /** Champs minimaux pour créer un établissement. */
    public static function map(): MapPicker
    {
        return MapPicker::make('location')->label(__('partner.map'))->helperText(__('partner.map_help'));
    }

    /** Site web saisi librement (avec ou sans https://), normalisé en URL complète à l'enregistrement. */
    public static function website(): TextInput
    {
        return TextInput::make('website')->label(__('partner.website'))->maxLength(190)->placeholder('www.mon-spa.com')
            ->rule(fn () => WebsiteUrl::rule())->dehydrateStateUsing(fn (?string $state) => WebsiteUrl::normalize($state))
            ->live(onBlur: true)->afterStateUpdated(fn (Set $set, ?string $state) => $set('website', WebsiteUrl::normalize($state) ?? $state));
    }

    public static function identity(): array
    {
        return [
            TextInput::make('name')->label(__('partner.spa_name'))->required()->maxLength(190),
            Select::make('category')->label(__('partner.category'))->options(self::categories())->default('hammam')->required()->live(),
            self::citySelect(),
            TextInput::make('area')->label(__('partner.area'))->maxLength(120)->helperText(__('partner.area_help')),
        ];
    }

    /** @return array<string, string> */
    public static function licenseAuthorities(): array
    {
        return collect(Spa::LICENSE_AUTHORITIES)->mapWithKeys(fn (string $k) => [$k => __('partner.license_authority_'.$k)])->all();
    }

    /** Autorisation administrative d'exploitation : numéro déclaré (facultatif), jamais affiché au public. */
    public static function license(): Section
    {
        return Section::make(__('partner.license_section'))
            ->description(fn (Get $get) => in_array($get('category'), Spa::LICENSE_EXPECTED_CATEGORIES, true)
                ? __('partner.license_help_hammam') : __('partner.license_help_other'))
            ->schema([
                TextInput::make('license_number')->label(__('partner.license_number'))->maxLength(60)
                    ->helperText(__('partner.license_number_help')),
                Select::make('license_authority')->label(__('partner.license_authority'))->options(self::licenseAuthorities())
                    ->native(false)->placeholder('—')->live(),
                TextInput::make('license_authority_other')->label(__('partner.license_authority_other_name'))->maxLength(120)
                    ->visible(fn (Get $get) => $get('license_authority') === 'other')
                    ->required(fn (Get $get) => $get('license_authority') === 'other'),
            ])->columns(2);
    }

    /** Infos pratiques (FAQ du spa), toutes facultatives, stockées dans `spas.practical_info`. */
    public static function practical(bool $collapsed = true): Section
    {
        return Section::make(__('partner.practical_info'))
            ->description(__('partner.practical_info_help'))
            ->collapsible()->collapsed($collapsed)
            ->statePath('practical_info')
            ->schema([
                Select::make('gender')->label(__('ui.practical.gender'))->options(Presentation::genderOptions())->native(false)->placeholder('—'),
                Select::make('children')->label(__('ui.practical.children'))->options(Presentation::yesNoAskOptions())->native(false)->placeholder('—'),
                Select::make('pregnant')->label(__('ui.practical.pregnant'))->options(Presentation::yesNoAskOptions())->native(false)->placeholder('—'),
                Select::make('accessible')->label(__('ui.practical.accessible'))->options(Presentation::yesNoAskOptions())->native(false)->placeholder('—'),
                CheckboxList::make('languages')->label(__('ui.practical.languages'))->options(Presentation::languageOptions())->columns(3)->columnSpanFull(),
                TextInput::make('bring')->label(__('ui.practical.bring'))->maxLength(190)->placeholder(__('partner.practical_bring_placeholder')),
                TextInput::make('notes')->label(__('ui.practical.notes'))->maxLength(190),
            ])->columns(2);
    }

    public static function full(): array
    {
        return [
            Section::make(__('partner.section_identity'))->schema([
                Placeholder::make('status_info')
                    ->label(__('partner.status'))
                    ->content(fn ($record) => new HtmlString('<strong>'.__('partner.spa_status_'.$record->status).'</strong>'
                        .($record->status_note ? '<br><span class="text-sm text-gray-500">'.e($record->status_note).'</span>' : ''))),
                ...self::identity(),
                Textarea::make('description_fr')->label(__('partner.description_fr'))->rows(4)->maxLength(4000),
                Textarea::make('description_en')->label(__('partner.description_en'))->rows(4)->maxLength(4000),
                Textarea::make('description_es')->label(__('partner.description_es'))->rows(4)->maxLength(4000),
            ])->columns(2),

            Section::make(__('partner.section_services'))->schema(self::services())->columns(2),

            self::license(),
            self::practical(),

            Section::make(__('partner.section_photos'))
                ->description(__('partner.photos_help', ['min' => config('hl.min_photos')]))
                ->schema([
                    Repeater::make('photos')
                        ->relationship()
                        ->label('')
                        ->orderColumn('sort_order')
                        ->grid(3)
                        ->itemLabel(fn (array $state): ?string => filled($state['hidden_at'] ?? null) ? '⚠ '.__('partner.photo_rights_pending') : null)
                        ->schema([
                            Hidden::make('hidden_at')->dehydrated(false),
                            self::photoUpload('path')->required(),
                            TextInput::make('caption_fr')->label(__('partner.caption'))->maxLength(190),
                            Toggle::make('is_cover')->label(__('partner.is_cover')),
                        ])
                        ->addActionLabel(__('partner.add_photo'))
                        ->defaultItems(0),
                ]),

            Section::make(__('partner.section_address'))->schema([
                TextInput::make('address')->label(__('partner.address'))->maxLength(255)->columnSpanFull()->helperText(__('partner.address_help')),
                self::map()->columnSpanFull(),
                TextInput::make('google_maps_url')->label(__('partner.google_maps_url'))->url()->maxLength(255)->placeholder('https://maps.app.goo.gl/…')->helperText(__('partner.google_maps_url_help'))->columnSpan(['lg' => 2]),
                TextInput::make('google_place_id')->label(__('partner.google_place_id'))->maxLength(64)->placeholder('ChIJ…')->regex('/^[A-Za-z0-9_-]{10,64}$/')->helperText(__('partner.google_place_id_help')),
                PhoneField::make('phone', __('partner.phone'))->columnSpanFull(),
                PhoneField::make('whatsapp', __('partner.whatsapp'))->columnSpanFull(),
                TextInput::make('email')->label(__('ui.email'))->email()->maxLength(190),
                self::website(),
                Placeholder::make('privacy')->label('')->content(__('partner.contact_privacy'))->columnSpanFull(),
            ])->columns(3),

            Section::make(__('partner.section_hours'))
                ->description(__('partner.hours_help'))
                ->schema([
                    Actions::make([
                        Action::make('hours_every_day')
                            ->label(__('partner.hours_every_day'))
                            ->icon('heroicon-o-calendar-days')
                            ->color('gray')
                            ->modalHeading(__('partner.hours_every_day'))
                            ->modalDescription(__('partner.hours_every_day_profile_help'))
                            ->modalSubmitActionLabel(__('partner.hours_every_day_apply'))
                            ->form([
                                TimePicker::make('opens')->label(__('partner.opens'))->seconds(false)->required()->default('10:00'),
                                TimePicker::make('closes')->label(__('partner.closes'))->seconds(false)->required()->default('20:00')->after('opens')
                                    ->validationMessages(['after' => __('partner.hours_order_error')]),
                            ])
                            ->action(function (array $data, Set $set) {
                                $rows = [];
                                foreach (range(0, 6) as $d) {
                                    $rows[(string) Str::uuid()] = ['weekday' => $d, 'opens_min' => $data['opens'], 'closes_min' => $data['closes']];
                                }
                                $set('hours', $rows);
                            }),
                    ]),
                    Repeater::make('hours')
                        ->relationship()
                        ->label('')
                        ->schema([
                            Select::make('weekday')->label(__('partner.weekday'))->options(self::weekdays())->required(),
                            TimePicker::make('opens_min')->label(__('partner.opens'))->seconds(false)->required()
                                ->formatStateUsing(fn ($state) => $state === null ? null : SpaHour::toHhmm((int) $state))
                                ->dehydrateStateUsing(fn ($state) => SpaHour::toMinutes((string) $state)),
                            TimePicker::make('closes_min')->label(__('partner.closes'))->seconds(false)->required()
                                ->formatStateUsing(fn ($state) => $state === null ? null : SpaHour::toHhmm((int) $state))
                                ->dehydrateStateUsing(fn ($state) => SpaHour::toMinutes((string) $state)),
                        ])
                        ->columns(3)
                        ->addActionLabel(__('partner.add_hours'))
                        ->defaultItems(0),
                ]),

            Section::make(__('partner.section_rules'))->schema([
                Select::make('slot_step_minutes')->label(__('partner.slot_step'))->options([15 => '15 min', 30 => '30 min', 60 => '60 min'])->placeholder(__('partner.default_value', ['v' => config('hl.slot_step_minutes').' min'])),
                TextInput::make('min_lead_minutes')->label(__('partner.min_lead'))->numeric()->minValue(0)->suffix(__('ui.min'))->placeholder((string) config('hl.min_lead_minutes')),
                Toggle::make('last_minute_enabled')->label(__('partner.last_minute'))
                    ->helperText(fn (?Spa $record) => $record && $record->last_minute_allowed === false ? __('partner.last_minute_withdrawn') : __('partner.last_minute_help', ['minutes' => config('hl.last_minute.response_minutes'), 'open' => config('hl.admin_hours')[0], 'close' => config('hl.admin_hours')[1]]))
                    ->disabled(fn (?Spa $record) => $record && $record->last_minute_allowed === false)
                    ->visible(fn (?Spa $record) => ! $record || (! $record->isReferenced() && ! $record->managedByAdmin()))->columnSpanFull(),
                Select::make('cancellation_hours')->label(__('partner.cancellation_hours'))->options(CancellationPolicy::options())->placeholder(__('ui.policy.spa_policy_to_confirm'))->nullable()->native(false)
                    ->helperText(__('partner.cancellation_policy_help')),
            ])->columns(3),
        ];
    }

    public static function weekdays(): array
    {
        return __('ui.days');
    }
}
