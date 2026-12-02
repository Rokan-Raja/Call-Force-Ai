<?php

namespace Tests\Feature;

use App\Enums\PackagePurchaseStatus;
use App\Enums\PackageStatus;
use App\Filament\Resources\PackagePurchases\Pages\ListPackagePurchases;
use App\Filament\Resources\Packages\Pages\CreatePackage;
use App\Models\Organization;
use App\Models\Package;
use App\Models\PackagePurchase;
use App\Models\User;
use App\Services\PackageService;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\TestCase;

class PackageModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_view_packages_but_only_finance_and_super_admin_can_manage_them(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $finance = User::factory()->finance()->create();
        $support = User::factory()->support()->create();
        $client = User::factory()->client()->create();

        foreach ([$superAdmin, $finance, $support] as $staff) {
            $this->actingAs($staff, 'admin')
                ->get('/admin/packages')
                ->assertOk();
        }

        $this->assertTrue(Gate::forUser($finance)->allows('manage-packages'));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('manage-packages'));
        $this->assertFalse(Gate::forUser($support)->allows('manage-packages'));

        $this->actingAs($support, 'admin')
            ->get('/admin/packages/create')
            ->assertForbidden();

        $this->actingAs($client, 'admin')
            ->get('/admin/packages')
            ->assertForbidden();
    }

    public function test_package_form_validates_and_creates_a_package(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs(User::factory()->finance()->create(), 'admin');

        Livewire::test(CreatePackage::class)
            ->fillForm([
                'name' => '',
                'price' => '0.00',
                'credits' => '0.00',
                'status' => PackageStatus::Active->value,
            ])
            ->call('create')
            ->assertHasFormErrors(['name', 'price', 'credits']);

        Livewire::test(CreatePackage::class)
            ->fillForm([
                'name' => 'Starter Credits',
                'description' => 'Small starter package',
                'price' => '19.99',
                'credits' => '25.00',
                'status' => PackageStatus::Active->value,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('packages', [
            'name' => 'Starter Credits',
            'price' => '19.99',
            'credits' => '25.00',
            'status' => PackageStatus::Active->value,
        ]);
    }

    public function test_package_service_updates_status_and_preserves_deleted_records(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create(), 'admin');
        $package = Package::factory()->active()->create();
        $service = app(PackageService::class);

        $updated = $service->update($package, [
            'name' => 'Updated Package',
            'description' => 'Updated description',
            'price' => '49.00',
            'credits' => '75.00',
            'status' => PackageStatus::Active->value,
        ]);

        $this->assertSame('Updated Package', $updated->name);
        $this->assertSame('49.00', $updated->price);

        $service->setStatus([$updated], PackageStatus::Inactive);
        $this->assertSame(PackageStatus::Inactive, $updated->fresh()->status);

        $service->softDeleteMany([$updated]);
        $this->assertSoftDeleted('packages', ['id' => $updated->id]);

        $service->restoreMany([$updated]);
        $this->assertNotNull($updated->fresh());
    }

    public function test_support_cannot_create_packages_through_the_service(): void
    {
        $this->actingAs(User::factory()->support()->create(), 'admin');

        try {
            app(PackageService::class)->create([
                'name' => 'Unauthorized Package',
                'price' => '10.00',
                'credits' => '10.00',
                'status' => PackageStatus::Active->value,
            ]);
            $this->fail('Support unexpectedly created a package.');
        } catch (AuthorizationException) {
            $this->assertDatabaseMissing('packages', ['name' => 'Unauthorized Package']);
        }
    }

    public function test_purchase_history_is_restricted_to_financial_staff_and_filters_on_the_server(): void
    {
        $finance = User::factory()->finance()->create();
        $superAdmin = User::factory()->superAdmin()->create();
        $support = User::factory()->support()->create();
        $organization = Organization::factory()->create();
        $otherOrganization = Organization::factory()->create();
        $package = Package::factory()->active()->create();

        PackagePurchase::factory()
            ->for($organization)
            ->forPackage($package)
            ->count(12)
            ->create();
        $pendingPurchase = PackagePurchase::factory()
            ->for($organization)
            ->forPackage($package)
            ->pending()
            ->create();
        $olderPurchase = PackagePurchase::factory()
            ->for($organization)
            ->forPackage($package)
            ->create(['purchased_at' => now()->subDay()]);
        $otherOrganizationPurchase = PackagePurchase::factory()
            ->for($otherOrganization)
            ->forPackage($package)
            ->create();

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs($finance, 'admin');

        $table = Livewire::test(ListPackagePurchases::class)
            ->filterTable('organization_id', $organization->id)
            ->filterTable('status', PackagePurchaseStatus::Completed->value)
            ->filterTable('purchased_at', [
                'purchased_from' => now()->toDateString(),
                'purchased_until' => now()->toDateString(),
            ])
            ->assertCountTableRecords(12)
            ->assertCanNotSeeTableRecords([$pendingPurchase, $olderPurchase, $otherOrganizationPurchase]);

        $this->assertCount(10, $table->instance()->getTableRecords());

        $this->actingAs($superAdmin, 'admin')
            ->get('/admin/package-purchases')
            ->assertOk();

        $this->actingAs($support, 'admin')
            ->get('/admin/package-purchases')
            ->assertForbidden();
    }

    public function test_purchase_snapshots_and_relationship_survive_package_edits_and_soft_deletion(): void
    {
        $organization = Organization::factory()->create();
        $package = Package::factory()->create([
            'price' => '20.00',
            'credits' => '30.00',
        ]);
        $purchase = PackagePurchase::factory()
            ->for($organization)
            ->forPackage($package)
            ->create();

        $package->update([
            'price' => '40.00',
            'credits' => '60.00',
        ]);
        $package->delete();

        $purchase = $purchase->fresh();

        $this->assertSame('20.00', $purchase->amount);
        $this->assertSame('30.00', $purchase->credits);
        $this->assertSame($package->id, $purchase->package->id);
        $this->assertNotNull($purchase->package->deleted_at);
    }
}
