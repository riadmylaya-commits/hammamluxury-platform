<?php

namespace App\Support;

use App\Domain\Catalogue\CatalogueService;
use App\Livewire\Site\StaticPage;
use Illuminate\Support\Str;

/** Référencement des pages publiques : adresses par langue, titre et description d'une fiche, plan du site. */
class Seo
{
    /** Adresse de la page courante dans une autre langue, sans paramètres. */
    public static function localized(string $locale): string
    {
        $root = url('/');
        $current = url()->current();

        return $current === $root ? url('/'.$locale) : preg_replace('#^'.preg_quote($root, '#').'/[a-z]{2}(?=/|$)#', url('/'.$locale), $current);
    }

    /** @param array<string, mixed> $card */
    public static function spaTitle(array $card): string
    {
        return implode(' · ', array_filter([$card['name'], $card['category_label'] ?? null, implode(', ', array_filter([$card['area'] ?? null, $card['city'] ?? null]))]));
    }

    /** @param array<string, mixed> $card */
    public static function spaDescription(array $card): string
    {
        $text = trim((string) preg_replace('/\s+/u', ' ', (string) ($card['description'] ?? '')));

        return Str::limit($text !== '' ? $text : self::spaTitle($card).'. '.__('ui.hero_sub'), 155, '…');
    }

    /**
     * Pages indexables, chacune avec son adresse dans chaque langue active : accueil, liste, pages d'information et fiches publiées non fictives.
     *
     * @return list<array<string, string>>
     */
    public static function sitemap(): array
    {
        $locales = config('hl.locales');
        $each = fn (callable $url) => collect($locales)->mapWithKeys(fn (string $l) => [$l => $url($l)])->all();

        $pages = [$each(fn ($l) => route('home', ['locale' => $l])), $each(fn ($l) => route('search', ['locale' => $l]))];
        foreach (app(CatalogueService::class)->bookableSpas()->orderBy('id')->get() as $spa) {
            if (! $spa->isDemo()) {
                $pages[] = $each(fn ($l) => route('spa.show', ['locale' => $l, 'spa' => $spa->slug]));
            }
        }
        foreach (array_keys(StaticPage::PAGES) as $page) {
            $pages[] = $each(fn ($l) => route('page', ['locale' => $l, 'page' => $page]));
        }
        $pages[] = $each(fn ($l) => route('contact', ['locale' => $l]));

        return $pages;
    }
}
