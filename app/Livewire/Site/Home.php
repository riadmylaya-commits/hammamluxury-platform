<?php

namespace App\Livewire\Site;

use App\Domain\Catalogue\CatalogueService;
use App\Models\Spa;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.site')]
class Home extends Component
{
    public string $q = '';

    public string $category = '';

    public string $date = '';

    public function render(CatalogueService $catalogue): View
    {
        $cities = Spa::query()->fromSub($catalogue->bookableSpas()->select('city'), 'b')
            ->selectRaw('city, COUNT(*) AS n')->groupBy('city')->orderByDesc('n')->limit(4)->get();

        // Photo de la destination : vue de la ville (public/img/cities/<ville>.jpg, sources dans docs/photos-destinations.md) ; à défaut, couverture d'un établissement publié.
        $cities->each(function ($c) use ($catalogue) {
            $file = 'img/cities/'.Str::slug($c->city).'.jpg';
            $c->photo = is_file(public_path($file))
                ? asset($file).'?v='.filemtime(public_path($file))
                : $catalogue->bookableSpas()->where('city', $c->city)->with('photos')->orderBy('id')->get()
                    ->map(fn (Spa $s) => $s->coverPhoto()?->url())->filter()->first();
        });

        return view('livewire.site.home', [
            'cities' => $cities,
            'featured' => $catalogue->search(null)->limit(4)->get()->map(fn (Spa $s) => $catalogue->spaCard($s) + ['treatments_count' => $s->treatments_count]),
        ])->title(__('ui.hero_title'));
    }
}
