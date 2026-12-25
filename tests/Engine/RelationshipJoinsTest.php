<?php

namespace Tests\Engine;

use App\Filament\Admin\Resources\BookingResource\Pages\ListBookings;
use App\Filament\Partner\Pages\EditSpaProfile;
use App\Models\Partner;
use App\Models\Spa;
use App\Models\User;
use Composer\InstalledVersions;
use Filament\Facades\Filament;
use Livewire\Livewire;

/** Jointures de relations Filament (eloquent-power-joins) : filtre, recherche, tri et listes liées, après la mise à jour de sécurité GHSA-x2qr-f49m-x39g. */
class RelationshipJoinsTest extends BookingFlowTestCase
{
    public function test_power_joins_is_a_fixed_version(): void
    {
        $this->assertTrue(version_compare(InstalledVersions::getVersion('kirschbaum-development/eloquent-power-joins'), '4.4.1', '>='));
    }

    public function test_admin_bookings_filter_search_and_sort_through_the_spa_relationship(): void
    {
        $a = $this->submit($this->intent('10:00', ['treatment' => $this->hm->id, 'party' => 1]))['booking'];
        $b = $this->submit($this->intent('11:30', ['treatment' => $this->hm->id, 'party' => 1]))['booking'];
        $b->forceFill(['total' => $a->total + 100])->save();

        $user = User::create(['name' => 'Autre', 'email' => 'autre@example.test', 'password' => 'secret-test', 'role' => 'partner', 'email_verified_at' => now()]);
        $partner = Partner::create(['user_id' => $user->id, 'company_name' => 'Autre SARL', 'status' => 'approved']);
        $other = Spa::create(['partner_id' => $partner->id, 'slug' => 'autre-spa', 'name' => "Autre Spa' OR 1=1 --", 'city' => 'Fès', 'status' => 'draft']);

        $this->actingAs(User::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'secret-test', 'role' => 'admin', 'email_verified_at' => now()]));
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::test(ListBookings::class)
            ->filterTable('spa_id', $this->spa->id)->assertCanSeeTableRecords([$a, $b])
            ->resetTableFilters()->filterTable('spa_id', $other->id)->assertCanNotSeeTableRecords([$a, $b])
            ->resetTableFilters()->searchTable($this->spa->name)->assertCanSeeTableRecords([$a, $b])
            ->searchTable("' OR 1=1 --")->assertCanNotSeeTableRecords([$a, $b])
            ->searchTable($a->reference)->assertCanSeeTableRecords([$a])->assertCanNotSeeTableRecords([$b])
            ->searchTable()->sortTable('total', 'desc')->assertCanSeeTableRecords([$b, $a], inOrder: true)
            ->sortTable('total', 'asc')->assertCanSeeTableRecords([$a, $b], inOrder: true);
    }

    public function test_partner_profile_lists_related_categories_and_amenities(): void
    {
        $this->actingAs($this->spa->partner->user);
        Filament::setCurrentPanel(Filament::getPanel('partner'));
        Filament::setTenant($this->spa, true);

        Livewire::test(EditSpaProfile::class)->assertOk()->assertFormFieldExists('categories')->assertFormFieldExists('amenities');
    }
}
