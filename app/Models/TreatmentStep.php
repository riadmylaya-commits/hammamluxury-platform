<?php

namespace App\Models;

use App\Models\Concerns\LocksCatalogue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TreatmentStep extends Model
{
    use LocksCatalogue;

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['parallel_with_previous' => 'bool'];

    public function treatment(): BelongsTo
    {
        return $this->belongsTo(Treatment::class);
    }

    public function resourceType(): BelongsTo
    {
        return $this->belongsTo(ResourceType::class);
    }

    /** Libellé affiché au client : texte libre du partenaire, sinon nom du type de ressource. */
    public function displayLabel(): string
    {
        $translated = in_array(app()->getLocale(), ['en', 'es'], true) ? $this->getAttribute('label_'.app()->getLocale()) : null;
        $label = filled($translated) ? $translated : $this->label;

        return filled($label) ? $label : (string) $this->resourceType?->tr('name');
    }
}
