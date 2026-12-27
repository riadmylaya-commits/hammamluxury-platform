<?php

use App\Domain\Media\PhotoProcessor;
use App\Http\Controllers\CspReportController;
use App\Http\Controllers\MailWebhookController;
use App\Http\Middleware\SetLocale;
use App\Livewire\Site\BookingFlow;
use App\Livewire\Site\BookingRecover;
use App\Livewire\Site\BookingShow;
use App\Livewire\Site\Contact;
use App\Livewire\Site\Home;
use App\Livewire\Site\ReviewForm;
use App\Livewire\Site\Search;
use App\Livewire\Site\SpaShow;
use App\Livewire\Site\StaticPage;
use App\Models\ReviewPhoto;
use App\Models\SpaPhoto;
use App\Support\Seo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

// Pas de « throttle » : un 429 serait compté comme une erreur par fail2ban ; le contrôleur ignore lui-même les rapports en excès.
Route::post('/csp-report', CspReportController::class)->name('csp.report');

// Retours du service d'envoi (rejets, signalements) : répond 404 tant que HL_MAIL_WEBHOOK_SECRET est vide.
Route::post('/webhooks/mail/{provider}', MailWebhookController::class)->whereIn('provider', ['resend', 'brevo'])->name('webhooks.mail');

// Plan du site : pages indexables dans chaque langue active ; absent là où rien ne doit être indexé (staging).
Route::get('/sitemap.xml', function () {
    abort_if(config('hl.noindex'), 404);

    return response()->view('seo.sitemap', ['pages' => Seo::sitemap()])->header('Content-Type', 'application/xml; charset=UTF-8');
})->name('sitemap');

Route::get('/', function (Request $request) {
    $locale = $request->getPreferredLanguage(config('hl.locales')) ?: config('app.locale');

    return redirect("/$locale");
});

// Adresse sans langue (« /cgu », « /contact »…) : renvoyée vers la même page dans la langue du visiteur, au lieu d'une page introuvable.
Route::get('/{page}', function (Request $request, string $page) {
    $locale = $request->getPreferredLanguage(config('hl.locales')) ?: config('app.locale');
    $query = $request->getQueryString();

    return redirect("/$locale/$page".($query ? "?$query" : ''));
})->where('page', implode('|', [...array_keys(StaticPage::PAGES), 'contact', 'recherche', 'retrouver-ma-reservation']));

// Langue préparée mais désactivée (HL_LOCALES) : les liens déjà envoyés (suivi de réservation, avis) restent valables.
if ($inactive = array_diff(config('hl.prepared_locales'), config('hl.locales'))) {
    Route::get('/{locale}/{rest?}', function (Request $request, string $locale, string $rest = '') {
        $query = $request->getQueryString();

        return redirect('/'.config('hl.locales')[0].($rest === '' ? '' : "/$rest").($query ? "?$query" : ''));
    })->where(['locale' => implode('|', $inactive), 'rest' => '.*']);
}

Route::prefix('{locale}')->where(['locale' => implode('|', config('hl.locales'))])->middleware(SetLocale::class)->group(function () {
    Route::get('/', Home::class)->name('home');
    Route::get('/recherche', Search::class)->name('search');
    Route::get('/spa/{spa:slug}', SpaShow::class)->name('spa.show');
    Route::get('/spa/{spa:slug}/reserver', BookingFlow::class)->name('spa.book');
    Route::get('/retrouver-ma-reservation', BookingRecover::class)->name('booking.recover');
    Route::get('/reservation/{token}', BookingShow::class)->name('booking.show');
    Route::get('/avis/{token}', ReviewForm::class)->name('review.form');
    Route::get('/contact', Contact::class)->name('contact');
    Route::get('/{page}', StaticPage::class)->where('page', implode('|', array_keys(StaticPage::PAGES)))->name('page');
});

// Photo d'établissement : fichier hors dossier public. Fiche publiée → tout visiteur (cache court) ;
// sinon uniquement l'Admin (prévisualisation privée) ou le propriétaire de la fiche ; tout autre visiteur reçoit 404.
Route::get('/photos/{photo}', function (SpaPhoto $photo, Request $request) {
    $public = $photo->isPubliclyVisible();
    $user = $request->user();
    abort_unless($public || ($user && ($user->isAdmin() || $user->canAccessTenant($photo->spa))), 404);
    $disk = $photo->storedDisk();
    abort_unless($disk !== null, 404);

    // Une heure au plus dans les caches : une photographie retirée, isolée ou dépubliée cesse d'être servie dans l'heure.
    $headers = ['Cache-Control' => $public ? 'public, max-age='.(int) config('hl.photo_cache_seconds') : 'private, no-store'];
    // ?w= : copie réduite pour les petits écrans, parmi des largeurs fixes ; toute autre valeur sert l'original.
    $width = (int) $request->query('w');
    if (in_array($width, SpaPhoto::WIDTHS, true) && ($variant = PhotoProcessor::variant($disk, $photo->path, $width))) {
        $response = response()->file($variant, ['Content-Type' => 'image/webp']);
        // Une réponse « fichier » est publique par défaut : la règle de cache de la photo est réappliquée explicitement.
        $response->headers->set('Cache-Control', $headers['Cache-Control']);

        return $response;
    }

    return Storage::disk($disk)->response($photo->path, null, $headers);
})->middleware('web')->name('spa.photo');

// Photo d'avis encore privée (avant publication) : administration, ou partenaire de l'établissement concerné.
Route::get('/review-photos/{photo}', function (ReviewPhoto $photo, Request $request) {
    $user = $request->user();
    abort_unless($user && ($user->isAdmin() || $user->canAccessTenant($photo->review->spa)), 403);
    abort_unless(Storage::disk($photo->disk)->exists($photo->path), 404);

    return Storage::disk($photo->disk)->response($photo->path);
})->middleware('web')->name('review.photo');
