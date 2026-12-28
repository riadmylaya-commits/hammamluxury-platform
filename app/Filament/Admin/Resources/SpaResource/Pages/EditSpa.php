<?php

namespace App\Filament\Admin\Resources\SpaResource\Pages;

use App\Domain\Catalogue\CapacityReadiness;
use App\Domain\Catalogue\PublicationChecklist;
use App\Domain\Partner\OnboardingService;
use App\Filament\Admin\Resources\SpaResource;
use App\Models\ActivityLog;
use App\Models\Spa;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditSpa extends EditRecord
{
    protected static string $resource = SpaResource::class;

    private ?string $statusBefore = null;

    /** @var array<string, array{before: int, after: int}> */
    private array $descriptionsChanged = [];

    /** @var array<string, ?string> présentations telles qu'affichées à l'administrateur */
    public array $descriptionsLoaded = [];

    protected function afterFill(): void
    {
        $this->rememberDescriptions();
    }

    private function rememberDescriptions(): void
    {
        foreach (['fr', 'en', 'es'] as $lang) {
            $this->descriptionsLoaded[$lang] = self::cleanDescription($this->data["description_$lang"] ?? null);
        }
    }

    private static function cleanDescription(?string $text): ?string
    {
        return filled($text) ? trim($text) : null;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        /** @var Spa $spa */
        $spa = $this->record;
        $this->statusBefore = $spa->status;
        // Présentations : mêmes champs que l'espace partenaire. Un texte que l'administrateur n'a pas touché n'est pas réécrit
        // (le partenaire a pu le modifier depuis l'ouverture du formulaire) ; seules les langues modifiées vont au journal.
        $this->descriptionsChanged = [];
        foreach (['fr', 'en', 'es'] as $lang) {
            if (! array_key_exists("description_$lang", $data)) {
                continue;
            }
            $data["description_$lang"] = self::cleanDescription($data["description_$lang"]);
            if ($data["description_$lang"] === ($this->descriptionsLoaded[$lang] ?? null)) {
                unset($data["description_$lang"]);
            } elseif ($data["description_$lang"] !== self::cleanDescription($spa->{"description_$lang"})) {
                $this->descriptionsChanged[$lang] = ['before' => mb_strlen((string) $spa->{"description_$lang"}), 'after' => mb_strlen((string) $data["description_$lang"])];
            }
        }
        // Accord écrit, droits photos et présentation française : contrôlés sur les valeurs en cours d'enregistrement, pas sur les anciennes.
        $candidate = (clone $spa)->fill(array_intersect_key($data, array_flip(['written_agreement_at', 'written_agreement_ref', 'photo_rights_verified_at', 'description_fr'])));
        $publishing = ($data['status'] ?? null) === 'published';
        if ($publishing && ($spa->status !== 'published' ? ! PublicationChecklist::passes($candidate) : $spa->hasPublicationConsent() && ! $candidate->hasPublicationConsent())) {
            Notification::make()->title(__('admin.checklist_blocking'))->body(implode(' · ', PublicationChecklist::failures($candidate)))->danger()->send();
            $this->halt();
        }
        if (($data['status'] ?? null) === 'published') {
            $data['published_at'] = $spa->published_at ?? now();
        }
        $wantsInstant = (bool) ($data['instant_booking'] ?? false);
        if ($wantsInstant && ! $spa->instant_booking && ! CapacityReadiness::passes($spa)) {
            Notification::make()->title(__('admin.readiness_ko'))->body(implode(' · ', CapacityReadiness::failures($spa)))->danger()->send();
            $this->halt();
        }
        if ($wantsInstant !== (bool) $spa->instant_booking) {
            $data['instant_booking_at'] = $wantsInstant ? now() : null;
            ActivityLog::record($wantsInstant ? 'spa.instant_booking_on' : 'spa.instant_booking_off', $spa);
        }

        return $data;
    }

    protected function afterSave(): void
    {
        /** @var Spa $spa */
        $spa = $this->record;
        $before = $this->statusBefore;
        if ($this->descriptionsChanged) {
            ActivityLog::record('spa.descriptions_updated', $spa, ['languages' => array_keys($this->descriptionsChanged), 'lengths' => $this->descriptionsChanged]);
            $this->descriptionsChanged = [];
        }
        $this->rememberDescriptions();
        if ($before !== $spa->status && $spa->status === 'published') {
            OnboardingService::notifyDecision($spa, 'published');
        } elseif ($before === 'pending' && $spa->status === 'draft') {
            OnboardingService::notifyDecision($spa, 'refused');
        } elseif ($before !== $spa->status && $spa->status === 'suspended') {
            ActivityLog::record('spa.suspended', $spa, array_filter(['note' => $spa->status_note]));
        }
    }
}
