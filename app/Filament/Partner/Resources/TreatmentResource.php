<?php

namespace App\Filament\Partner\Resources;

use App\Domain\Catalogue\Presentation;
use App\Domain\Policy\CancellationPolicy;
use App\Filament\Partner\Resources\TreatmentResource\Pages;
use App\Filament\Partner\Resources\TreatmentResource\RelationManagers\ExtrasRelationManager;
use App\Models\ResourceType;
use App\Models\Treatment;
use Filament\Facades\Filament;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class TreatmentResource extends Resource
{
    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $model = Treatment::class;

    protected static ?string $navigationIcon = 'heroicon-o-sparkles';

    protected static ?int $navigationSort = 20;

    public static function getModelLabel(): string
    {
        return __('partner.treatment');
    }

    public static function getPluralModelLabel(): string
    {
        return __('partner.treatments');
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make(__('partner.section_treatment'))->schema([
                Forms\Components\TextInput::make('name_fr')->label(__('partner.name_fr'))->required()->maxLength(190)
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn (Forms\Set $set, ?string $state, ?Model $record) => $record ?: $set('slug', Str::slug((string) $state))),
                Forms\Components\TextInput::make('name_en')->label(__('partner.name_en'))->maxLength(190),
                Forms\Components\TextInput::make('name_es')->label(__('partner.name_es'))->maxLength(190),
                Forms\Components\Hidden::make('slug'),
                Forms\Components\Select::make('category')->label(__('partner.category'))->options(__('ui.cat'))->required()->default('hammam'),
                Forms\Components\Select::make('status')->label(__('partner.status'))->options(['active' => __('partner.active'), 'inactive' => __('partner.inactive')])->default('active')->required(),
                Forms\Components\Textarea::make('description_fr')->label(__('partner.description_fr'))->rows(3)->maxLength(2000),
                Forms\Components\Textarea::make('description_en')->label(__('partner.description_en'))->rows(3)->maxLength(2000),
                Forms\Components\Textarea::make('description_es')->label(__('partner.description_es'))->rows(3)->maxLength(2000),
            ])->columns(2),

            Forms\Components\Section::make(__('partner.included'))
                ->description(__('partner.included_help'))
                ->schema([
                    Forms\Components\CheckboxList::make('included')->label('')->options(Presentation::includedOptions())->columns(['default' => 2, 'lg' => 5]),
                    Forms\Components\Select::make('featured_badge')->label(__('partner.featured'))->options(Presentation::badgeOptions())->placeholder('—')->native(false)
                        ->helperText(fn (?Model $record) => self::featuredHelp($record)),
                ]),

            Forms\Components\Section::make(__('partner.section_prices'))
                ->description(__('partner.prices_help'))
                ->schema([
                    Forms\Components\TextInput::make('price_solo')->label(__('partner.price_solo'))->numeric()->minValue(0)->suffix(config('hl.currency'))->required(),
                    Forms\Components\TextInput::make('price_couple')->label(__('partner.price_couple'))->numeric()->minValue(0)->suffix(config('hl.currency'))->helperText(__('partner.price_couple_help')),
                    Forms\Components\TextInput::make('price_group')->label(__('partner.price_group'))->numeric()->minValue(0)->suffix(config('hl.currency'))->helperText(__('partner.price_group_help')),
                    Forms\Components\TextInput::make('party_min')->label(__('partner.party_min'))->numeric()->minValue(1)->default(1)->required(),
                    Forms\Components\TextInput::make('party_max')->label(__('partner.party_max'))->numeric()->minValue(1)->maxValue(config('hl.max_participants'))->default(10)->required(),
                ])->columns(3),

            Forms\Components\Section::make(__('ui.policy.title'))
                ->description(__('partner.cancellation_policy_help'))
                ->schema([
                    Forms\Components\Select::make('cancellation_hours')->label(__('partner.treatment_cancellation_hours'))->options(CancellationPolicy::options())
                        ->placeholder(__('partner.spa_default'))->native(false)->helperText(__('partner.treatment_cancellation_help')),
                    Forms\Components\TextInput::make('nr_discount_pct')->label(__('partner.nr_discount_pct'))->numeric()->minValue(CancellationPolicy::MIN_NR_DISCOUNT)->maxValue(CancellationPolicy::MAX_NR_DISCOUNT)->suffix('%')->live(onBlur: true)->visible(fn () => CancellationPolicy::nrEnabled())
                        ->helperText(fn (Forms\Get $get) => self::nrPreview($get) ?? __('partner.nr_discount_help')),
                ])->columns(2),

            Forms\Components\Section::make(__('partner.section_steps'))
                ->description(__('partner.steps_help'))
                ->schema([
                    Forms\Components\Repeater::make('steps')
                        ->relationship()
                        ->label('')
                        ->orderColumn('position')
                        ->reorderable()
                        ->minItems(1)
                        ->schema([
                            Forms\Components\Select::make('resource_type_id')->label(__('partner.resource_type'))
                                ->options(fn () => ResourceType::where('spa_id', Filament::getTenant()->id)->orderBy('sort_order')->pluck('name_fr', 'id'))
                                ->rule(fn () => Rule::exists('resource_types', 'id')->where('spa_id', Filament::getTenant()->id))
                                ->required(),
                            Forms\Components\TextInput::make('duration_min')->label(__('partner.duration'))->numeric()->minValue(5)->step(5)->suffix(__('ui.min'))->required()->default(60),
                            Forms\Components\TextInput::make('label')->label(__('partner.step_label'))->maxLength(120)->placeholder(__('partner.component_label_help')),
                            Forms\Components\TextInput::make('label_en')->label(__('partner.step_label_en'))->maxLength(190),
                            Forms\Components\TextInput::make('label_es')->label(__('partner.step_label_es'))->maxLength(190),
                            Forms\Components\Select::make('staff_per_person')->label(__('partner.staff_per_person'))->options(__('partner.staff_options_all'))->default(0)->native(false)->dehydrateStateUsing(fn ($state) => (int) $state)
                                ->helperText(__('partner.staff_per_person_help')),
                            Forms\Components\Toggle::make('parallel_with_previous')->label(__('partner.component_parallel'))->helperText(__('partner.component_parallel_help'))->inline(false)->default(false)->dehydrateStateUsing(fn ($state) => (bool) $state),
                        ])
                        ->columns(3)
                        ->addActionLabel(__('partner.add_step'))
                        ->defaultItems(1),
                ]),
        ]);
    }

    private static function nrPreview(Forms\Get $get): ?string
    {
        $pct = (int) $get('nr_discount_pct');
        $solo = $get('price_solo');
        if (! CancellationPolicy::isValidDiscount($pct) || $solo === null || $solo === '') {
            return null;
        }
        $f = function ($v) use ($pct) {
            $nr = CancellationPolicy::discounted((float) $v, $pct);

            return number_format($nr, fmod($nr, 1) ? 2 : 0, ',', "\u{00A0}").' '.config('hl.currency');
        };
        $couple = $get('price_couple');
        $group = $get('price_group');

        return __('partner.nr_preview', ['solo' => $f($solo), 'couple' => $couple !== null && $couple !== '' ? ' · couple '.$f($couple) : '', 'group' => $group !== null && $group !== '' ? ' · groupe '.$f($group) : '']);
    }

    private static function featuredHelp(?Model $record): string
    {
        $other = Treatment::where('spa_id', Filament::getTenant()->id)->whereNotNull('featured_badge')
            ->when($record, fn ($q) => $q->whereKeyNot($record->getKey()))->first();

        return $other ? __('partner.featured_replaces').' ('.$other->name_fr.')' : __('partner.featured_help');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->columns([
                Tables\Columns\TextColumn::make('name_fr')->label(__('partner.treatment'))->searchable()->wrap()->weight('bold')
                    ->icon(fn (Treatment $t) => $t->featured_badge ? 'heroicon-s-star' : null)->iconColor('warning')
                    ->description(fn (Treatment $t) => $t->steps->count() > 1 ? __('ui.package').' · '.$t->steps->map(fn ($s) => $s->duration_min.' min')->implode(' → ') : null),
                Tables\Columns\TextColumn::make('category')->visibleFrom('lg')->label(__('partner.category'))->formatStateUsing(fn ($state) => __('ui.cat')[$state] ?? $state)->badge()->color('gray'),
                Tables\Columns\TextColumn::make('duration_min')->visibleFrom('sm')->label(__('partner.duration'))->suffix(__('ui.min')),
                Tables\Columns\TextColumn::make('price_solo')->label(__('partner.price_solo'))->money(config('hl.currency'), locale: 'fr'),
                Tables\Columns\TextColumn::make('price_couple')->visibleFrom('md')->label(__('partner.price_couple'))->money(config('hl.currency'), locale: 'fr')->placeholder('—'),
                Tables\Columns\TextColumn::make('nr_discount_pct')->visibleFrom('lg')->label(__('ui.policy.non_refundable'))->formatStateUsing(fn ($state) => '−'.$state.' %')->placeholder('—')->badge()->color('success')->visible(fn () => CancellationPolicy::nrEnabled()),
                Tables\Columns\TextColumn::make('cancellation_hours')->visibleFrom('2xl')->label(__('partner.cancellation_hours'))->formatStateUsing(fn ($state) => CancellationPolicy::label((int) $state))->placeholder(__('partner.spa_default'))->toggleable(),
                Tables\Columns\TextColumn::make('extras_count')->visibleFrom('lg')->counts('extras')->label(__('partner.extras')),
                Tables\Columns\IconColumn::make('status')->visibleFrom('sm')->label(__('partner.status'))->boolean()->getStateUsing(fn (Treatment $t) => $t->status === 'active'),
            ])
            ->actions([Tables\Actions\EditAction::make()->iconButton()])
            ->emptyStateHeading(__('partner.no_treatments'))
            ->emptyStateDescription(__('partner.no_treatments_help'));
    }

    public static function getRelations(): array
    {
        return [ExtrasRelationManager::class];
    }

    /** Les étapes s'enchaînent (ou démarrent avec la précédente si « en parallèle ») : offsets recalculés, durée totale dérivée des étapes persistées. */
    public static function syncDuration(Treatment $t): void
    {
        $offsets = [];
        $end = 0;
        foreach ($t->steps()->orderBy('position')->orderBy('id')->get() as $i => $step) {
            $parallel = $i > 0 && $step->parallel_with_previous;
            $offsets[$i] = $parallel ? $offsets[$i - 1] : $end;
            $step->update(['offset_min' => $offsets[$i], 'position' => $i, 'parallel_with_previous' => $parallel]);
            $end = max($end, $offsets[$i] + (int) $step->duration_min);
        }
        $t->load('steps');
        $t->update(['duration_min' => $t->computedDuration() ?: 60]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTreatments::route('/'),
            'create' => Pages\CreateTreatment::route('/create'),
            'edit' => Pages\EditTreatment::route('/{record}/edit'),
        ];
    }
}
