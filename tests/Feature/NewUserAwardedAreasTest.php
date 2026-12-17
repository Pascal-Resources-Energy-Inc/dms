<?php

namespace Tests\Feature;

use App\AreaAd;
use App\AreaDistributor;
use App\ProvincialDistributor;
use App\ProvincialDistributorArea;
use App\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NewUserAwardedAreasTest extends TestCase
{
    protected function setUp()
    {
        parent::setUp();
        config(['app.key' => 'base64:' . base64_encode(str_repeat('t', 32)), 'audit.enabled' => false,
            'database.default' => 'award_creation_test', 'database.connections.award_creation_test' => [
                'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
            ],
        ]);
        Storage::fake('local');
        Schema::create('users', function (Blueprint $table) {
            $table->increments('id');
            foreach (['first_name', 'middle_name', 'last_name', 'name', 'email', 'password', 'address', 'warehouse',
                'territory', 'delivery_address', 'role', 'mfi_type', 'type', 'project_tag', 'birthdate', 'age',
                'mothers_name', 'designation', 'employee_number', 'department', 'approval_types', 'access_permissions', 'can_add', 'can_edit'] as $column) {
                $table->string($column)->nullable();
            }
            $table->boolean('is_distributor_personnel')->default(false);
            $table->rememberToken();
            $table->timestamps();
        });
        require_once database_path('migrations/2026_11_26_000001_add_assigned_distributor_to_users.php');
        (new \AddAssignedDistributorToUsers)->up();
        foreach ([new AreaDistributor, new ProvincialDistributor] as $profile) {
            Schema::create($profile->getTable(), function (Blueprint $table) use ($profile) {
                $table->increments('id');
                foreach (array_diff($profile->getFillable(), ['nature_of_business']) as $column) $table->string($column)->nullable();
                $table->timestamps(); $table->softDeletes();
            });
        }
        foreach (['ad_areas' => 'ad_id', 'provincial_distributor_areas' => 'provincial_distributor_id'] as $name => $foreignKey) {
            Schema::create($name, function (Blueprint $table) use ($foreignKey) {
                $table->increments('id'); $table->unsignedInteger($foreignKey);
                $table->unsignedInteger('ad_user_id')->nullable(); $table->unsignedInteger('user_id')->nullable();
                $table->string('area_name'); $table->string('project_type')->nullable(); $table->string('user_role');
                $table->date('joining_date')->nullable(); $table->decimal('package_amount', 12, 2)->nullable();
                $table->timestamps(); $table->softDeletes();
            });
        }
        require_once database_path('migrations/2026_11_19_000001_add_business_and_offer_sheet_to_distributor_areas.php');
        (new \AddBusinessAndOfferSheetToDistributorAreas)->up();
        require_once database_path('migrations/2026_11_19_000002_add_business_type_to_distributor_areas.php');
        (new \AddBusinessTypeToDistributorAreas)->up();
        require_once database_path('migrations/2026_11_19_000003_add_nature_of_business_to_distributors.php');
        (new \AddNatureOfBusinessToDistributors)->up();
        require_once database_path('migrations/2026_12_14_000001_add_nature_of_business_to_distributor_areas.php');
        (new \AddNatureOfBusinessToDistributorAreas)->up();
        require_once database_path('migrations/2026_12_16_000001_add_province_coverage_to_pd_awards.php');
        (new \AddProvinceCoverageToPdAwards)->up();
        Schema::create('areas', function (Blueprint $table) { $table->increments('id'); $table->string('name'); });
        DB::table('areas')->insert([['name' => 'Area A'], ['name' => 'Area B'], ['name' => 'Area C']]);
        $admin = new User(['role' => 'Admin', 'name' => 'QA Admin']); $admin->id = 999;
        $admin->forceFill(['can_add' => 'on']);
        $this->actingAs($admin);
    }

    public function roles()
    {
        return [['Area Distributor', AreaDistributor::class, AreaAd::class],
            ['Provincial Distributor', ProvincialDistributor::class, ProvincialDistributorArea::class]];
    }

    public function pdViewerCases()
    {
        return [[false], [true]];
    }

    private function pdViewer($personnel)
    {
        return (new User(['role' => User::ROLE_PROVINCIAL_DISTRIBUTOR, 'name' => 'PD Viewer']))->forceFill([
            'id' => 501, 'is_distributor_personnel' => $personnel,
            'access_permissions' => json_encode(['distributors' => ['records' => ['view', 'add', 'edit', 'delete']]]),
        ]);
    }

    /** @dataProvider pdViewerCases */
    public function test_pd_users_cannot_change_area_distributors_even_with_saved_edit_permissions($personnel)
    {
        $profile = $this->personnelOwner(User::ROLE_AREA_DISTRIBUTOR, AreaDistributor::class);
        $award = $profile->areas()->create(['area_name' => 'Area A', 'user_role' => User::ROLE_AREA_DISTRIBUTOR,
            'ad_user_id' => $profile->user_id, 'package_amount' => 2000]);
        $this->actingAs($this->pdViewer($personnel));
        $this->putJson(route('edit-ads', $profile->id), ['name' => 'Unauthorized change'])->assertStatus(403);
        $this->postJson(route('update.areas', $profile->id), ['areas' => []])->assertStatus(403);
        $this->postJson(route('new-ad'), ['name' => 'Unauthorized new AD'])->assertStatus(403);
        $this->assertSame('Existing distributor', $profile->fresh()->name);
        $this->assertSame('Area A', $award->fresh()->area_name);
        $this->assertSame('2000.00', $award->fresh()->package_amount);
        $this->assertNull($award->fresh()->deleted_at);
        $this->assertSame(1, AreaDistributor::count());
    }

    /** @dataProvider pdViewerCases */
    public function test_pd_partner_directory_keeps_viewing_and_omits_management_forms($personnel)
    {
        $profile = $this->personnelOwner(User::ROLE_AREA_DISTRIBUTOR, AreaDistributor::class);
        $profile->areas()->create(['area_name' => 'Area A', 'user_role' => User::ROLE_AREA_DISTRIBUTOR]);
        $this->actingAs($this->pdViewer($personnel));
        $this->withPartnerLayout(function () use ($profile) {
            $this->get(route('ad.view', $profile->id))->assertOk()->assertSee('Existing distributor');
            $html = $this->partnerDirectoryHtml($profile);
            $this->assertContains('data-source="'.route('ads.data').'"', $html);
            foreach (['data-bs-target="#edit_area_distributor-', 'data-bs-target="#manageAreaModal-',
                'id="edit_area_distributor-', 'id="manageAreaModal-', 'id="new_area_distributor"'] as $marker) {
                $this->assertNotContains($marker, $html);
            }
        });
    }

    public function test_admin_partner_directory_defers_management_forms_until_requested()
    {
        $profile = $this->personnelOwner(User::ROLE_AREA_DISTRIBUTOR, AreaDistributor::class);
        $this->withPartnerLayout(function () use ($profile) {
            $html = $this->partnerDirectoryHtml($profile);
            $this->assertContains('data-source="'.route('ads.data').'"', $html);
            $this->assertNotContains('id="edit_area_distributor-'.$profile->id.'"', $html);
            $this->assertNotContains('id="manageAreaModal-'.$profile->id.'"', $html);
        });
    }

    private function withPartnerLayout(callable $callback)
    {
        $root = storage_path('framework/testing/ad-read-only-'.uniqid());
        File::makeDirectory($root.'/layouts', 0755, true);
        File::put($root.'/layouts/header.blade.php', '@yield("content")');
        $finder = app('view')->getFinder();
        $originalPaths = $finder->getPaths();
        $finder->prependLocation($root);
        $finder->flush();
        app('events')->forget('composing: layouts.header');
        view()->share('errors', new \Illuminate\Support\ViewErrorBag);
        try { $callback(); }
        finally {
            $finder->setPaths($originalPaths); $finder->flush();
            File::deleteDirectory($root);
        }
    }

    private function partnerDirectoryHtml($profile)
    {
        return view('area_distributor.index', [
            'ads' => new \Illuminate\Pagination\LengthAwarePaginator(collect([$profile->load('areas', 'userAds')]), 1, 10),
            'totalAds' => 1, 'activeAds' => 1, 'inactiveAds' => 0, 'totalAwardedAreas' => $profile->areas->count(),
            'regions' => collect(), 'projectTypes' => collect(), 'areas' => \App\Area::all(), 'centers' => collect(),
            'showCreateButton' => true,
        ])->render();
    }

    private function personnelOwner($role, $profileClass, array $attributes = [])
    {
        $owner = new User(['role' => $role, 'name' => 'Existing distributor', 'email' => 'owner-'.User::count().'@example.test']);
        $owner->save();
        return $profileClass::create(array_merge([
            'user_id' => $owner->id, 'name' => 'Existing distributor', 'store_code' => 'EXISTING-001',
            'business_name' => 'Existing store', 'status' => 'Active',
        ], $attributes));
    }

    private function personnelInput($role, $owner, array $changes = [])
    {
        return array_replace([
            'role' => $role, 'is_distributor_personnel' => '1', 'assigned_distributor_user_id' => $owner->user_id,
            'first_name' => 'QA', 'last_name' => 'Personnel', 'email_address' => 'personnel@example.test',
            'facebook' => 'qa-personnel',
        ], $changes);
    }

    private function allowUserEditing()
    {
        auth()->user()->forceFill(['can_edit' => 'on']);
    }

    private function editPersonnelInput($user, array $changes = [])
    {
        return array_replace(['id' => $user->id, 'name' => 'Updated personnel', 'email' => $user->email,
            'is_distributor_personnel' => '1', 'assigned_distributor_user_id' => $user->assigned_distributor_user_id], $changes);
    }

    /** @dataProvider roles */
    public function test_personnel_access_can_be_saved_reloaded_and_cleared_without_changing_the_owner($role, $profileClass)
    {
        $owner = $this->personnelOwner($role, $profileClass);
        $owner->userAds->forceFill(['access_permissions' => json_encode(['products' => ['catalog' => ['view', 'edit']]])])->save();
        $this->postJson('/new-user', $this->personnelInput($role, $owner))->assertStatus(201);
        $staff = User::where('email', 'personnel@example.test')->firstOrFail();
        $this->postJson('/users/access-update', ['id' => $staff->id, 'access_permissions' => json_encode([
            'products' => ['catalog' => ['view', 'execute']], 'inventory_transfers' => ['transfers' => ['view', 'add']],
        ])])->assertOk()->assertJson(['success' => true]);
        $saved = json_decode($staff->fresh()->access_permissions, true);
        $this->assertSame(['view'], $saved['products']['catalog']);
        $this->assertSame(['view', 'add'], $saved['inventory_transfers']['transfers']);
        $this->assertSame([], $saved['customers']['records']);
        $this->assertSame($role, $staff->fresh()->role);
        $this->assertSame((int) $owner->user_id, (int) $staff->fresh()->assigned_distributor_user_id);
        $this->assertSame(['view', 'edit'], json_decode($owner->userAds->fresh()->access_permissions, true)['products']['catalog']);
        foreach (['dealers', 'clients'] as $tableName) {
            Schema::create($tableName, function (Blueprint $table) {
                $table->increments('id'); $table->integer('user_id');
                $table->string('address')->nullable(); $table->string('status')->nullable();
            });
        }
        $this->getJson('/users/'.$staff->id.'/show')->assertOk()->assertJson(['access_permissions' => $saved]);
        $this->postJson('/users/access-update', ['id' => $staff->id, 'access_permissions' => '{}'])->assertOk();
        $empty = json_decode($staff->fresh()->access_permissions, true);
        $this->assertNotEmpty($empty);
        foreach ($empty as $rows) foreach ($rows as $actions) $this->assertSame([], $actions);
        $this->assertFalse(\App\Support\ModulePermissions::allows($staff->fresh(), 'products.catalog'));
    }

    /** @dataProvider roles */
    public function test_personnel_access_button_is_available_only_on_supported_accounts_for_authorized_managers($role, $profileClass)
    {
        foreach (['dealers', 'clients'] as $tableName) {
            Schema::create($tableName, function (Blueprint $table) {
                $table->increments('id'); $table->integer('user_id');
                $table->string('address')->nullable(); $table->string('status')->nullable();
            });
        }
        $owner = $this->personnelOwner($role, $profileClass);
        $this->postJson('/new-user', $this->personnelInput($role, $owner))->assertStatus(201);
        $staff = User::where('email', 'personnel@example.test')->firstOrFail();
        $response = $this->getJson('/users/data?draw=1')->assertOk();
        $rows = collect($response->json('data'));
        $this->assertContains('btn-access-user', $rows->firstWhere('id', $staff->id)['actions']);
        $this->assertNotContains('btn-access-user', $rows->firstWhere('id', $owner->user_id)['actions']);
        $this->postJson('/users/access-update', ['id' => $owner->user_id, 'access_permissions' => '{}'])->assertStatus(422);
        $this->actingAs($staff);
        $this->postJson('/users/access-update', ['id' => $staff->id, 'access_permissions' => '{"users":{"accounts":["edit"]}}'])->assertStatus(403);
        $this->assertNull($staff->fresh()->access_permissions);
    }

    public function test_pd_personnel_fulfillment_permissions_apply_to_shared_order_detail_and_status_routes()
    {
        Schema::create('ad_purchase_orders', function (Blueprint $table) {
            $table->increments('id'); $table->integer('provincial_distributor_id')->nullable();
            $table->string('order_source'); $table->softDeletes();
        });
        $owner = $this->personnelOwner(User::ROLE_PROVINCIAL_DISTRIBUTOR, ProvincialDistributor::class);
        $this->postJson('/new-user', $this->personnelInput(User::ROLE_PROVINCIAL_DISTRIBUTOR, $owner))->assertStatus(201);
        $staff = User::where('email', 'personnel@example.test')->firstOrFail();
        $staff->forceFill(['access_permissions' => json_encode(['purchase_orders' => ['provincial' => ['view', 'edit'], 'adpo' => []]])]);
        DB::table('ad_purchase_orders')->insert([
            ['id' => 1, 'provincial_distributor_id' => $owner->id, 'order_source' => 'provincial_distributor'],
            ['id' => 2, 'provincial_distributor_id' => null, 'order_source' => 'prei_warehouse'],
        ]);
        $allowed = function ($id, $name) use ($staff) {
            $request = \Illuminate\Http\Request::create('/ad-purchase-orders/'.$id);
            $request->setUserResolver(function () use ($staff) { return $staff; });
            $route = new \Illuminate\Routing\Route('GET', '/ad-purchase-orders/{id}', ['as' => $name]);
            $route->bind($request);
            $request->setRouteResolver(function () use ($route) { return $route; });
            try {
                return (new \App\Http\Middleware\EnsureModuleAccess)->handle($request, function () { return true; });
            } catch (\Symfony\Component\HttpKernel\Exception\HttpException $exception) {
                $this->assertSame(403, $exception->getStatusCode());
                return false;
            }
        };
        $this->assertTrue($allowed(1, 'ad-purchase-orders.show'));
        $this->assertTrue($allowed(1, 'ad-purchase-orders.updateStatus'));
        $this->assertFalse($allowed(2, 'ad-purchase-orders.show'));
        $this->assertFalse($allowed(2, 'ad-purchase-orders.updateStatus'));
        $staff->access_permissions = json_encode(['purchase_orders' => ['provincial' => ['view'], 'adpo' => []]]);
        $this->assertFalse($allowed(1, 'ad-purchase-orders.updateStatus'));
    }

    /** @dataProvider roles */
    public function test_edit_loads_saved_personnel_assignment_and_active_options($role, $profileClass)
    {
        foreach (['dealers', 'clients'] as $tableName) {
            Schema::create($tableName, function (Blueprint $table) {
                $table->increments('id'); $table->integer('user_id');
                $table->string('address')->nullable(); $table->string('status')->nullable();
            });
        }
        $owner = $this->personnelOwner($role, $profileClass);
        $this->postJson('/new-user', $this->personnelInput($role, $owner))->assertStatus(201);
        $staff = User::where('email', 'personnel@example.test')->firstOrFail();
        $this->getJson('/users/'.$staff->id.'/show')->assertOk()->assertJson([
            'id' => $staff->id, 'role' => $role, 'is_distributor_personnel' => true,
            'assigned_distributor_user_id' => $owner->user_id, 'has_distributor_profile' => false,
        ])->assertJsonCount(1, 'personnel_distributors');
        $owner->update(['status' => 'Inactive']);
        $this->getJson('/users/'.$staff->id.'/show')->assertOk()->assertJson([
            'assigned_distributor_user_id' => $owner->user_id, 'assigned_distributor_name' => 'Existing distributor',
        ])->assertJsonCount(0, 'personnel_distributors');
    }

    /** @dataProvider roles */
    public function test_edit_reassigns_personnel_without_mutating_distributor_profiles_or_areas($role, $profileClass, $areaClass)
    {
        $this->allowUserEditing();
        $owner = $this->personnelOwner($role, $profileClass);
        $secondOwner = $this->personnelOwner($role, $profileClass, ['business_name' => 'Second owner store']);
        $this->postJson('/new-user', $this->personnelInput($role, $owner))->assertStatus(201);
        $staff = User::where('email', 'personnel@example.test')->firstOrFail();
        $this->postJson('/users/update', $this->editPersonnelInput($staff, [
            'assigned_distributor_user_id' => $secondOwner->user_id, 'role' => 'Admin', 'address' => 'Updated address',
        ]))->assertOk()->assertJson(['success' => true]);
        $saved = $staff->fresh();
        $this->assertTrue($saved->is_distributor_personnel);
        $this->assertSame($role, $saved->role);
        $this->assertSame((int) $secondOwner->user_id, (int) $saved->assigned_distributor_user_id);
        $this->assertSame('Updated personnel', $saved->name);
        $this->assertSame('Updated address', $saved->address);
        $this->assertSame('qa-personnel', $saved->personnel_facebook);
        $this->assertSame('Second owner store', $saved->assignedDistributorProfile()->business_name);
        $this->assertSame('Existing store', $owner->fresh()->business_name);
        $this->assertSame(2, $profileClass::count());
        $this->assertSame(0, $areaClass::count());
    }

    /** @dataProvider roles */
    public function test_edit_rejects_invalid_assignments_and_rolls_back_all_user_changes($role, $profileClass)
    {
        $this->allowUserEditing();
        $owner = $this->personnelOwner($role, $profileClass);
        $this->postJson('/new-user', $this->personnelInput($role, $owner))->assertStatus(201);
        $staff = User::where('email', 'personnel@example.test')->firstOrFail();
        foreach ([null, '', 'bad', 999999, $staff->id, [$owner->user_id]] as $id) {
            $this->postJson('/users/update', $this->editPersonnelInput($staff, ['assigned_distributor_user_id' => $id]))
                ->assertStatus(422)->assertJsonValidationErrors('assigned_distributor_user_id');
        }
        $otherRole = $role === User::ROLE_PROVINCIAL_DISTRIBUTOR ? User::ROLE_AREA_DISTRIBUTOR : User::ROLE_PROVINCIAL_DISTRIBUTOR;
        $otherClass = $profileClass === ProvincialDistributor::class ? AreaDistributor::class : ProvincialDistributor::class;
        $wrongOwner = $this->personnelOwner($otherRole, $otherClass);
        $this->postJson('/users/update', $this->editPersonnelInput($staff, ['assigned_distributor_user_id' => $wrongOwner->user_id]))
            ->assertStatus(422)->assertJsonValidationErrors('assigned_distributor_user_id');
        $owner->update(['status' => 'Inactive']);
        $this->postJson('/users/update', $this->editPersonnelInput($staff))->assertStatus(422);
        $this->assertSame('QA Personnel', $staff->fresh()->name);
        $this->assertSame((int) $owner->user_id, (int) $staff->fresh()->assigned_distributor_user_id);
    }

    /** @dataProvider roles */
    public function test_edit_can_toggle_owner_personnel_and_restore_its_preserved_profile($role, $profileClass, $areaClass)
    {
        $this->allowUserEditing();
        $owner = $this->personnelOwner($role, $profileClass);
        $targetProfile = $this->personnelOwner($role, $profileClass, ['business_name' => 'Preserved business']);
        $target = $targetProfile->userAds;
        $this->postJson('/users/update', $this->editPersonnelInput($target, ['assigned_distributor_user_id' => $owner->user_id]))
            ->assertOk();
        $this->assertTrue($target->fresh()->is_distributor_personnel);
        $this->assertFalse($profileClass::withoutPersonnel()->where('id', $targetProfile->id)->exists());
        $this->assertSame('Preserved business', $targetProfile->fresh()->business_name);
        $this->assertSame(2, $profileClass::count());
        $this->postJson('/users/update', $this->editPersonnelInput($target, ['is_distributor_personnel' => '0']))->assertOk();
        $saved = $target->fresh();
        $this->assertFalse($saved->is_distributor_personnel);
        $this->assertNull($saved->assigned_distributor_user_id);
        $this->assertTrue($profileClass::withoutPersonnel()->where('id', $targetProfile->id)->exists());
        $this->assertSame('Preserved business', $targetProfile->fresh()->business_name);
        $this->assertSame(0, $areaClass::count());
    }

    /** @dataProvider roles */
    public function test_edit_cannot_uncheck_personnel_without_own_profile_or_create_a_personnel_chain($role, $profileClass)
    {
        $this->allowUserEditing();
        $owner = $this->personnelOwner($role, $profileClass);
        $other = $this->personnelOwner($role, $profileClass);
        $this->postJson('/new-user', $this->personnelInput($role, $owner))->assertStatus(201);
        $staff = User::where('email', 'personnel@example.test')->firstOrFail();
        $this->postJson('/users/update', $this->editPersonnelInput($staff, ['is_distributor_personnel' => '0']))
            ->assertStatus(422)->assertJsonValidationErrors('is_distributor_personnel');
        $this->postJson('/users/update', $this->editPersonnelInput($owner->userAds, ['assigned_distributor_user_id' => $other->user_id]))
            ->assertStatus(422)->assertJsonValidationErrors('is_distributor_personnel');
        $this->assertTrue($staff->fresh()->is_distributor_personnel);
        $this->assertFalse((bool) $owner->userAds->fresh()->is_distributor_personnel);
        $this->assertSame('QA Personnel', $staff->fresh()->name);
    }

    /** @dataProvider roles */
    public function test_edit_without_personnel_fields_keeps_saved_assignment_and_requires_edit_permission($role, $profileClass)
    {
        $owner = $this->personnelOwner($role, $profileClass);
        $this->postJson('/new-user', $this->personnelInput($role, $owner))->assertStatus(201);
        $staff = User::where('email', 'personnel@example.test')->firstOrFail();
        $input = ['id' => $staff->id, 'name' => 'Updated only name', 'email' => $staff->email];
        $this->postJson('/users/update', $input)->assertStatus(403);
        $this->allowUserEditing();
        $this->postJson('/users/update', $input)->assertOk();
        $this->assertTrue($staff->fresh()->is_distributor_personnel);
        $this->assertSame((int) $owner->user_id, (int) $staff->fresh()->assigned_distributor_user_id);
    }

    /** @dataProvider roles */
    public function test_personnel_are_linked_to_existing_distributor_without_creating_distributors_or_areas($role, $profileClass, $areaClass)
    {
        $owner = $this->personnelOwner($role, $profileClass);
        $before = [$profileClass::count(), AreaDistributor::count(), ProvincialDistributor::count(), $areaClass::count()];
        $this->postJson('/new-user', $this->personnelInput($role, $owner, [
            'business_name' => 'Forged business', 'store_code' => 'FORGED', 'area_name' => ['Area A'], 'type' => ['Project Rise'],
        ]))->assertStatus(201)->assertJson(['success' => true]);
        $staff = User::where('email', 'personnel@example.test')->firstOrFail();
        $this->assertTrue($staff->is_distributor_personnel);
        $this->assertSame($role, $staff->role);
        $this->assertSame($owner->user_id, (int) $staff->assigned_distributor_user_id);
        $this->assertSame('qa-personnel', $staff->personnel_facebook);
        $this->assertSame($before, [$profileClass::count(), AreaDistributor::count(), ProvincialDistributor::count(), $areaClass::count()]);
        $this->assertSame('Existing store', $owner->fresh()->business_name);
        $this->assertSame($owner->id, $staff->assignedDistributorProfile()->id);
        $relation = $role === User::ROLE_PROVINCIAL_DISTRIBUTOR ? 'provincialDistributor' : 'ad';
        $this->assertSame($owner->id, $staff->{$relation}->id);
        $this->assertSame($owner->id, User::with($relation)->findOrFail($staff->id)->{$relation}->id);
        $this->assertFalse(User::where('id', $staff->id)->has($relation)->exists());
        $this->assertSame($owner->user_id, $owner->fresh()->userAds->id);
        $this->assertSame(0, $profileClass::where('user_id', $staff->id)->count());
        $this->assertSame('[]', $staff->type);
    }

    /** @dataProvider roles */
    public function test_personnel_requires_matching_active_owner_and_rejects_personnel_as_owner($role, $profileClass)
    {
        $owner = $this->personnelOwner($role, $profileClass);
        $input = $this->personnelInput($role, $owner);
        foreach ([null, '', 999999, 'bad', [$owner->user_id]] as $value) {
            $this->postJson('/new-user', array_replace($input, ['assigned_distributor_user_id' => $value]))
                ->assertStatus(422)->assertJsonValidationErrors('assigned_distributor_user_id');
        }
        $otherRole = $role === User::ROLE_PROVINCIAL_DISTRIBUTOR ? User::ROLE_AREA_DISTRIBUTOR : User::ROLE_PROVINCIAL_DISTRIBUTOR;
        $this->postJson('/new-user', array_replace($input, ['role' => $otherRole]))->assertStatus(422);
        $owner->update(['status' => 'Inactive']);
        $this->postJson('/new-user', $input)->assertStatus(422);
        $owner->update(['status' => 'Active']);
        $owner->userAds->forceFill(['is_distributor_personnel' => true])->save();
        $this->postJson('/new-user', $input)->assertStatus(422);
        $this->assertSame(1, User::count());
        $this->assertSame(1, $profileClass::count());
    }

    /** @dataProvider roles */
    public function test_personnel_login_uses_assigned_distributor_status($role, $profileClass)
    {
        $owner = $this->personnelOwner($role, $profileClass);
        $this->postJson('/new-user', $this->personnelInput($role, $owner))->assertStatus(201);
        \Auth::guard()->setUser(User::where('email', 'personnel@example.test')->firstOrFail());
        \Auth::logout();
        $this->postJson('/login', ['email' => 'personnel@example.test', 'password' => '12345678', 'selected_role' => $role])
            ->assertOk()->assertJson(['success' => true, 'redirect' => '/ad-dashboard']);
        \Auth::logout();
        $owner->update(['status' => 'Inactive']);
        $this->postJson('/login', ['email' => 'personnel@example.test', 'password' => '12345678', 'selected_role' => $role])
            ->assertStatus(422)->assertJson(['success' => false, 'message' => 'Your account is inactive.']);
        $this->assertGuest();
    }

    /** @dataProvider roles */
    public function test_distributor_creation_does_not_become_personnel_from_stale_assignment($role, $profileClass)
    {
        $owner = $this->personnelOwner($role, $profileClass);
        $this->postJson('/new-user', $this->input($role, [
            'is_distributor_personnel' => '0', 'assigned_distributor_user_id' => $owner->user_id,
        ]))->assertStatus(201);
        $created = User::where('email', 'qa@example.test')->firstOrFail();
        $this->assertFalse($created->is_distributor_personnel);
        $this->assertNull($created->assigned_distributor_user_id);
        $this->assertSame(1, $profileClass::where('user_id', $created->id)->count());
    }

    public function test_new_users_selection_contains_both_owner_types_and_excludes_inactive_deleted_and_personnel_profiles()
    {
        Schema::create('stoves', function (Blueprint $table) {
            $table->increments('id'); $table->string('serial_number'); $table->integer('client_id')->nullable();
        });
        Schema::create('centers', function (Blueprint $table) {
            $table->increments('id'); $table->string('name'); $table->softDeletes();
        });
        foreach (['dealers', 'clients'] as $tableName) {
            Schema::create($tableName, function (Blueprint $table) {
                $table->increments('id'); $table->integer('user_id');
                $table->string('address')->nullable(); $table->string('status')->nullable();
            });
        }
        $ad = $this->personnelOwner('Area Distributor', AreaDistributor::class);
        $pd = $this->personnelOwner('Provincial Distributor', ProvincialDistributor::class);
        $ad->areas()->create(['area_name' => 'Area A', 'ad_user_id' => $ad->user_id, 'user_role' => 'Area Distributor']);
        $retiredArea = $ad->areas()->create(['area_name' => 'Area B', 'ad_user_id' => $ad->user_id, 'user_role' => 'Area Distributor']);
        $retiredArea->delete();
        $inactive = $this->personnelOwner('Area Distributor', AreaDistributor::class, ['status' => 'Inactive']);
        $deleted = $this->personnelOwner('Provincial Distributor', ProvincialDistributor::class);
        $deleted->delete();
        $staff = $this->personnelOwner('Area Distributor', AreaDistributor::class);
        $staff->userAds->forceFill(['is_distributor_personnel' => true])->save();
        $view = (new \App\Http\Controllers\UserController)->index(\Illuminate\Http\Request::create('/users'));
        $options = $view->getData()['personnelDistributors'];
        $this->assertCount(2, $options);
        $this->assertSame([$pd->user_id, $ad->user_id], $options->pluck('user_id')->all());
        $this->assertSame(['Area A'], $options->last()['areas']);
    }

    /** @dataProvider roles */
    public function test_existing_unassigned_personnel_flags_keep_their_existing_profile($role, $profileClass)
    {
        $owner = $this->personnelOwner($role, $profileClass);
        $user = $owner->userAds;
        $user->forceFill(['is_distributor_personnel' => true])->save();
        $relation = $role === User::ROLE_PROVINCIAL_DISTRIBUTOR ? 'provincialDistributor' : 'ad';
        $this->assertSame($owner->id, User::with($relation)->findOrFail($user->id)->{$relation}->id);
    }

    /** @dataProvider roles */
    public function test_partner_code_preview_uses_the_correct_distributor_table_and_largest_suffix($role, $profileClass)
    {
        $prefix = ($role === 'Provincial Distributor' ? 'PD' : 'AD') . '-' . now()->format('Y') . '-';
        $table = (new $profileClass)->getTable();
        DB::table($table)->insert([
            ['store_code' => $prefix . '0012'],
            ['store_code' => $prefix . '0003'],
            ['store_code' => $prefix . 'invalid'],
            ['store_code' => str_replace(now()->format('Y'), now()->subYear()->format('Y'), $prefix) . '9000'],
        ]);
        $otherTable = $table === 'provincial_distributors' ? 'area_distributors' : 'provincial_distributors';
        DB::table($otherTable)->insert(['store_code' => $prefix . '9999']);

        $this->postJson('/generate-partner-code', ['role' => $role])
            ->assertOk()->assertJson(['success' => true, 'code' => $prefix . '0013']);
        $this->assertSame(0, User::count());
        $this->assertSame(4, DB::table($table)->count());
    }

    /** @dataProvider roles */
    public function test_partner_code_does_not_reuse_deleted_codes_or_truncate_large_numbers($role, $profileClass)
    {
        $prefix = ($role === 'Provincial Distributor' ? 'PD' : 'AD') . '-' . now()->format('Y') . '-';
        $table = (new $profileClass)->getTable();
        $this->postJson('/generate-partner-code', ['role' => $role])
            ->assertOk()->assertJson(['code' => $prefix . '0001']);
        DB::table($table)->insert(['store_code' => $prefix . '9999', 'deleted_at' => now()]);

        $this->postJson('/generate-partner-code', ['role' => $role])
            ->assertOk()->assertJson(['code' => $prefix . '10000']);
    }

    /** @dataProvider roles */
    public function test_distributor_save_allocates_a_fresh_code_instead_of_trusting_the_preview($role, $profileClass)
    {
        $prefix = ($role === 'Provincial Distributor' ? 'PD' : 'AD') . '-' . now()->format('Y') . '-';
        $table = (new $profileClass)->getTable();
        DB::table($table)->insert(['store_code' => $prefix . '0007']);
        $this->postJson('/generate-partner-code', ['role' => $role])->assertJson(['code' => $prefix . '0008']);
        // Another saved profile takes the code while the modal is open.
        DB::table($table)->insert(['store_code' => $prefix . '0008']);

        $this->postJson('/new-user', $this->input($role, ['store_code' => $prefix . '0008']))
            ->assertStatus(201);
        $this->assertSame($prefix . '0009', $profileClass::where('email_address', 'qa@example.test')->firstOrFail()->store_code);

        $this->postJson('/new-user', $this->input($role, [
            'first_name' => 'Second', 'email_address' => 'second@example.test',
            'area_name' => [0 => 'Area C'], 'store_code' => '',
        ]))->assertStatus(201);
        $this->assertSame($prefix . '0010', $profileClass::where('email_address', 'second@example.test')->firstOrFail()->store_code);
    }

    public function test_mega_dealer_preview_keeps_its_prefix_and_invalid_roles_do_not_generate_codes()
    {
        $prefix = 'MD-' . now()->format('Y') . '-';
        DB::table('area_distributors')->insert(['store_code' => $prefix . '0004']);
        $this->postJson('/generate-partner-code', ['role' => 'Mega Dealer'])
            ->assertOk()->assertJson(['success' => true, 'code' => $prefix . '0005']);
        foreach (['Admin', 'MFI', '', ['Provincial Distributor']] as $role) {
            $this->postJson('/generate-partner-code', ['role' => $role])
                ->assertOk()->assertJson(['success' => false]);
        }
    }

    /** @dataProvider roles */
    public function test_super_admin_creates_distributors_with_awarded_areas_despite_saved_restrictions($role, $profileClass)
    {
        $admin = new User(['role' => 'Admin', 'name' => 'Super Administrator']);
        $admin->forceFill(['id' => '1', 'can_add' => 'off',
            'access_permissions' => json_encode(['users' => ['accounts' => []]])]);
        $this->actingAs($admin);

        $this->postJson('/new-user', $this->input($role))
            ->assertStatus(201)->assertJson(['success' => true, 'redirect' => url('/users')]);

        $user = User::where('role', $role)->firstOrFail();
        $profile = $profileClass::where('user_id', $user->id)->firstOrFail();
        $this->assertSame('LPG TRADING', $profile->nature_of_business);
        $this->assertCount(4, $profile->areas);
        $this->assertSame('4500.50', $profile->areas->first()->package_amount);
        $this->assertSame('Main Business', $profile->areas->first()->business_name);
        $this->assertSame('Sole Proprietorship', $profile->areas->first()->business_type);
    }

    /** @dataProvider roles */
    public function test_restricted_admin_cannot_create_a_distributor_without_users_add_access($role, $profileClass)
    {
        $admin = auth()->user();
        $admin->forceFill(['access_permissions' => json_encode(['users' => ['accounts' => ['view']]])]);
        $this->actingAs($admin);

        $this->postJson('/new-user', $this->input($role))->assertStatus(403);
        $this->assertSame(0, User::count());
        $this->assertSame(0, $profileClass::count());
    }

    /** @dataProvider roles */
    public function test_users_add_permission_allows_distributor_creation_without_legacy_flag($role, $profileClass)
    {
        $admin = auth()->user();
        $admin->forceFill(['can_add' => 'off',
            'access_permissions' => json_encode(['users' => ['accounts' => ['view', 'add']]])]);
        $this->actingAs($admin);

        $this->postJson('/new-user', $this->input($role))->assertStatus(201);
        $this->assertSame(1, $profileClass::count());
    }

    public function test_super_admin_still_receives_validation_errors_without_creating_records()
    {
        $admin = auth()->user();
        $admin->forceFill(['id' => 1, 'can_add' => 'off']);
        $this->actingAs($admin);

        $this->postJson('/new-user', $this->input('Area Distributor', ['area_name' => []]))
            ->assertStatus(422)->assertJsonValidationErrors(['area_name']);
        $this->assertSame(0, User::count());
        $this->assertSame(0, AreaDistributor::count());
    }

    private function manageUrl($profile)
    {
        return route($profile instanceof ProvincialDistributor ? 'pds.areas.update' : 'update.areas', $profile->id);
    }

    /** @dataProvider roles */
    public function test_new_distributor_saves_selected_nature_independently_of_business_type($role, $profileClass)
    {
        $nature = 'GADGET, APPLIANCE & ELECTRONIC SHOP';
        $this->postJson('/new-user', $this->input($role, ['nature_of_business' => $nature]))->assertStatus(201);
        $profile = $profileClass::firstOrFail();
        $this->assertSame($nature, $profile->fresh()->nature_of_business);
        $this->assertSame('Sole Proprietorship', $profile->business_type);
        $this->assertSame('Main Business', $profile->business_name);
        $otherClass = $profileClass === ProvincialDistributor::class ? AreaDistributor::class : ProvincialDistributor::class;
        $this->assertSame(0, $otherClass::count());
    }

    /** @dataProvider roles */
    public function test_new_distributor_rejects_missing_or_invalid_nature_without_creating_records($role, $profileClass)
    {
        foreach ([null, '', 'Unknown business', ['LPG TRADING']] as $nature) {
            $this->postJson('/new-user', $this->input($role, ['nature_of_business' => $nature]))
                ->assertStatus(422)->assertJsonValidationErrors(['nature_of_business']);
        }
        $this->assertSame(0, User::count());
        $this->assertSame(0, $profileClass::count());
        $this->assertSame(0, AreaAd::count());
        $this->assertSame(0, ProvincialDistributorArea::count());
    }

    /** @dataProvider roles */
    public function test_manage_nature_fields_save_and_reopen_main_and_custom_values($role, $profileClass)
    {
        $this->postJson('/new-user', $this->input($role, ['type' => []]))->assertStatus(201);
        $profile = $profileClass::firstOrFail();
        $first = $profile->areas->first();
        $second = $profile->areas->last();
        // A disabled copied select is omitted by the browser; the flag uses the saved main value.
        $this->postJson($this->manageUrl($profile), ['nature_of_business' => 'BAKERY', 'rows' => [
            ['id' => $first->id, 'area_name' => $first->area_name, 'same_nature_of_business' => '1'],
            ['id' => $second->id, 'area_name' => $second->area_name,
                'same_nature_of_business' => '0', 'nature_of_business' => 'GROCERY'],
            ['area_name' => 'Area C', 'same_business_name' => '1', 'same_nature_of_business' => '1'],
        ]])->assertOk()->assertJson(['status' => true]);
        $this->assertSame('LPG TRADING', $first->fresh()->nature_of_business);
        $this->assertSame('GROCERY', $second->fresh()->nature_of_business);
        $this->assertSame('LPG TRADING', $profile->areas()->where('area_name', 'Area C')->firstOrFail()->nature_of_business);
        $this->assertSame('Sole Proprietorship', $first->fresh()->business_type);
        $this->assertSame('Limited Liability Company (LLC)', $second->fresh()->business_type);

        $xpath = $this->manageNatureFields($profile);
        $this->assertSame(3, $xpath->query('//select[contains(@class,"manage-area-business-nature")]')->length);
        foreach ([0 => 'LPG TRADING', 1 => 'GROCERY', 2 => 'LPG TRADING'] as $index => $nature) {
            $select = $xpath->query('//select[@name="rows['.$index.'][nature_of_business]"]')->item(0);
            $this->assertSame($nature, $xpath->query('option[@selected]', $select)->item(0)->getAttribute('value'));
            $checkbox = $xpath->query('//input[@name="rows['.$index.'][same_nature_of_business]"][@type="checkbox"]')->item(0);
            $this->assertSame($index !== 1, $checkbox->hasAttribute('checked'));
            $this->assertSame($index !== 1, $select->hasAttribute('disabled'));
            $this->assertSame(config('distributors.natures_of_business'), array_map(function ($option) {
                return $option->getAttribute('value');
            }, iterator_to_array($xpath->query('option[@value!=""]', $select))));
        }
        // An omitted field preserves its value; explicitly clearing a custom value is supported.
        $this->postJson($this->manageUrl($profile), ['rows' => [
            ['id' => $first->id, 'area_name' => $first->area_name],
            ['id' => $second->id, 'area_name' => $second->area_name,
                'same_nature_of_business' => '0', 'nature_of_business' => ''],
        ]])->assertOk();
        $this->assertSame('LPG TRADING', $first->fresh()->nature_of_business);
        $this->assertNull($second->fresh()->nature_of_business);
    }

    /** @dataProvider roles */
    public function test_manage_legacy_areas_inherit_main_nature_and_allow_custom_when_main_is_missing($role, $profileClass)
    {
        $this->postJson('/new-user', $this->input($role, ['type' => []]))->assertStatus(201);
        $profile = $profileClass::firstOrFail();
        $area = $profile->areas->first();
        $this->assertNull($area->nature_of_business);
        $xpath = $this->manageNatureFields($profile);
        $this->assertSame(2, $xpath->query('//input[contains(@class,"manage-area-same-nature")][@checked]')->length);
        $profile->update(['nature_of_business' => null]);
        $area->update(['nature_of_business' => 'BAKERY']);
        $xpath = $this->manageNatureFields($profile);
        $this->assertSame(2, $xpath->query('//input[contains(@class,"manage-area-same-nature")][@disabled][not(@checked)]')->length);
        $this->assertSame(2, $xpath->query('//select[contains(@class,"manage-area-business-nature")][not(@disabled)]')->length);
        $this->assertSame('BAKERY', $xpath->query('//select[@name="rows[0][nature_of_business]"]/option[@selected]')->item(0)->getAttribute('value'));
        $this->postJson($this->manageUrl($profile), ['rows' => [['id' => $area->id, 'area_name' => $area->area_name,
            'same_nature_of_business' => '0', 'nature_of_business' => 'GROCERY STORE']]])->assertOk();
        $this->assertSame('GROCERY STORE', $area->fresh()->nature_of_business);
    }

    /** @dataProvider roles */
    public function test_manage_rejects_invalid_natures_or_copy_flags_without_changing_areas($role, $profileClass)
    {
        $this->postJson('/new-user', $this->input($role, ['type' => []]))->assertStatus(201);
        $profile = $profileClass::firstOrFail();
        $area = $profile->areas->first();
        foreach ([['nature_of_business' => 'Corporation'], ['same_nature_of_business' => 'invalid']] as $invalid) {
            $this->postJson($this->manageUrl($profile), ['rows' => [array_merge([
                'id' => $area->id, 'area_name' => $area->area_name, 'package_amount' => '999',
            ], $invalid)]])->assertStatus(422)->assertJsonValidationErrors('rows.0.'.key($invalid));
        }
        $profile->update(['nature_of_business' => null]);
        $this->postJson($this->manageUrl($profile), ['nature_of_business' => 'BAKERY', 'rows' => [[
            'id' => $area->id, 'area_name' => $area->area_name, 'same_nature_of_business' => '1',
        ]]])->assertStatus(422)->assertJsonValidationErrors('nature_of_business');
        $this->assertNull($area->fresh()->nature_of_business);
        $this->assertSame('4500.50', $area->fresh()->package_amount);
        $this->assertSame(2, $profile->areas()->count());
    }

    private function manageNatureFields($profile)
    {
        $html = view('area_distributor.manage_areas', [
            'ad' => $profile->fresh()->load('areas'), 'areas' => \App\Area::all(), 'deferDistributorAssets' => true,
            'updateAreasRoute' => $profile instanceof ProvincialDistributor ? 'pds.areas.update' : 'update.areas',
        ])->render();
        $this->assertContains('Same as main nature of business', $html);
        $this->assertNotContains('[business_type]', $html);
        $this->assertNotContains('[same_business_type]', $html);
        $dom = new \DOMDocument; @$dom->loadHTML('<?xml encoding="UTF-8">'.$html);
        $xpath = new \DOMXPath($dom);
        $this->assertSame(1, $xpath->query('//template//select[@name="rows[__INDEX__][nature_of_business]"]')->length);
        $this->assertSame(1, $xpath->query('//template//input[@name="rows[__INDEX__][same_nature_of_business]"][@type="checkbox"]')->length);
        foreach (iterator_to_array($dom->getElementsByTagName('template')) as $template) $template->parentNode->removeChild($template);
        return new \DOMXPath($dom);
    }

    private function provinceLocations()
    {
        $locations = new class extends \App\Services\ProvincialAwardLocations {
            protected function locations($path)
            {
                return [
                    'regions' => [['code' => '0500000000', 'name' => 'Region V (Bicol Region)'],
                        ['code' => '0700000000', 'name' => 'Region VII (Central Visayas)'],
                        ['code' => '1300000000', 'name' => 'National Capital Region (NCR)']],
                    'regions/0500000000/provinces' => [['code' => '0500500000', 'name' => 'Albay'], ['code' => '0501700000', 'name' => 'Camarines Sur']],
                    'regions/0700000000/provinces' => [['code' => '0702200000', 'name' => 'Cebu']],
                ][$path] ?? [];
            }
        };
        $this->app->instance(\App\Services\ProvincialAwardLocations::class, $locations);
        return $locations;
    }

    public function test_manage_pd_awards_whole_provinces_and_reopens_saved_region_and_province()
    {
        $this->provinceLocations();
        $profile = $this->personnelOwner('Provincial Distributor', ProvincialDistributor::class,
            ['business_name' => 'Main Business', 'nature_of_business' => 'LPG TRADING']);
        $this->postJson($this->manageUrl($profile), ['province_awards' => '1', 'rows' => [
            3 => ['region_code' => '0500000000', 'province_code' => '0500500000', 'area_name' => 'Forged location',
                'region' => 'Wrong region', 'province' => 'Wrong province', 'same_business_name' => '1',
                'same_nature_of_business' => '1', 'package_amount' => '4500.75', 'joining_date' => '2026-01-01'],
            9 => ['region_code' => '0700000000', 'province_code' => '0702200000', 'business_name' => 'Cebu Store', 'nature_of_business' => 'BAKERY'],
        ]])->assertOk()->assertJson(['status' => true]);
        $awards = $profile->areas()->orderBy('id')->get();
        $this->assertCount(2, $awards);
        $award = $awards->first();
        $this->assertSame('Albay — Region V (Bicol Region)', $award->area_name);
        $this->assertSame('0500000000', $award->region_code);
        $this->assertSame('Region V (Bicol Region)', $award->region);
        $this->assertSame('0500500000', $award->province_code);
        $this->assertSame('Albay', $award->province);
        $this->assertSame('Main Business', $award->business_name);
        $this->assertSame('LPG TRADING', $award->nature_of_business);
        $this->assertSame('4500.75', $award->package_amount);
        $this->assertSame($award->area_name, AreaAd::where('ad_user_id', $profile->user_id)->orderBy('id')->firstOrFail()->area_name);
        $html = view('area_distributor.manage_areas', ['ad' => $profile->fresh()->load('areas'),
            'areas' => \App\Area::all(), 'updateAreasRoute' => 'pds.areas.update', 'deferDistributorAssets' => true])->render();
        $dom = new \DOMDocument; @$dom->loadHTML('<?xml encoding="UTF-8">'.$html); $xpath = new \DOMXPath($dom);
        $this->assertSame(0, $xpath->query('//select[contains(@class,"manage-area-select")]')->length);
        $this->assertSame('0500000000', $xpath->query('//select[@name="rows[0][region_code]"]/option[@selected]')->item(0)->getAttribute('value'));
        $this->assertSame('0500500000', $xpath->query('//select[@name="rows[0][province_code]"]/option[@selected]')->item(0)->getAttribute('value'));
        $this->assertSame(1, $xpath->query('//template//select[@name="rows[__INDEX__][region_code]"]')->length);
        $this->assertContains('Whole-province coverage', $html);

        $this->postJson($this->manageUrl($profile), ['province_awards' => '1', 'rows' => [[
            'id' => $award->id, 'region_code' => '0500000000', 'province_code' => '0501700000',
        ]]])->assertOk();
        $this->assertSame('Camarines Sur', $award->fresh()->province);
        $this->assertSame('4500.75', $award->fresh()->package_amount);
        $this->assertSame('Cebu', $awards->last()->fresh()->province);
        $this->postJson($this->manageUrl($profile), ['removed_area_ids' => [$award->id],
            'disengagement_dates' => [$award->id => '2026-02-01']])->assertOk();
        $this->assertSame('2026-02-01', $award->fresh()->deleted_at->format('Y-m-d'));
    }

    public function test_pd_province_validation_rejects_wrong_regions_missing_values_and_duplicates_atomically()
    {
        $this->provinceLocations();
        $profile = $this->personnelOwner('Provincial Distributor', ProvincialDistributor::class);
        $valid = ['region_code' => '0500000000', 'province_code' => '0500500000'];
        foreach ([['region_code' => 'invalid'], ['province_code' => '0702200000'], ['region_code' => ''], ['province_code' => '']] as $invalid) {
            $this->postJson($this->manageUrl($profile), ['province_awards' => '1', 'rows' => [array_replace($valid, $invalid)]])
                ->assertStatus(422)->assertJsonValidationErrors('rows.0.'.key($invalid));
        }
        $this->postJson($this->manageUrl($profile), ['province_awards' => '1', 'rows' => [$valid, $valid]])->assertStatus(422);
        $this->assertSame(0, $profile->areas()->count());
        $this->postJson($this->manageUrl($profile), ['province_awards' => '1', 'rows' => [$valid]])->assertOk();
        $this->postJson($this->manageUrl($profile), ['province_awards' => '1', 'rows' => [$valid]])->assertStatus(422);
        $this->assertSame(1, $profile->areas()->count());
        $award = $profile->areas()->firstOrFail();
        $this->postJson($this->manageUrl($profile), ['rows' => [['id' => $award->id, 'area_name' => 'Area C']]])->assertStatus(422);
        $this->assertSame('Albay', $award->fresh()->province);
    }

    public function test_existing_pd_area_is_only_converted_when_a_province_is_selected()
    {
        $this->provinceLocations();
        $profile = $this->personnelOwner('Provincial Distributor', ProvincialDistributor::class);
        $award = $profile->areas()->create(['area_name' => 'Area A', 'user_role' => 'Provincial Distributor', 'package_amount' => 1200]);
        $this->postJson($this->manageUrl($profile), ['province_awards' => '1', 'rows' => [['id' => $award->id, 'area_name' => 'Area A']]])->assertStatus(422);
        $this->assertSame('Area A', $award->fresh()->area_name);
        $this->postJson($this->manageUrl($profile), ['province_awards' => '1', 'rows' => [[
            'id' => $award->id, 'region_code' => '0500000000', 'province_code' => '0500500000',
        ]]])->assertOk();
        $this->assertSame('Albay', $award->fresh()->province);
        $this->assertSame('1200.00', $award->fresh()->package_amount);
    }

    public function test_pd_location_endpoint_filters_provinces_handles_ncr_and_requires_edit_access()
    {
        $this->provinceLocations();
        $this->getJson(route('pds.award-locations'))->assertOk()->assertJsonCount(3, 'locations');
        $this->getJson(route('pds.award-locations', ['region' => '0500000000']))->assertOk()
            ->assertJsonFragment(['name' => 'Albay'])->assertJsonMissing(['name' => 'Cebu']);
        $this->getJson(route('pds.award-locations', ['region' => '1300000000']))->assertOk()
            ->assertJson(['locations' => [['code' => 'NCR', 'name' => 'Metro Manila']]]);
        $this->getJson(route('pds.award-locations', ['region' => 'bad']))->assertStatus(422);
        $viewer = (new User(['role' => 'Admin', 'name' => 'Viewer']))->forceFill(['id' => 800,
            'access_permissions' => json_encode(['distributors' => ['provincial' => ['view']]])]);
        $this->actingAs($viewer);
        $this->getJson(route('pds.award-locations'))->assertStatus(403);
    }

    public function test_province_awards_expand_to_current_catalog_areas_without_exposing_other_provinces()
    {
        $this->provinceLocations();
        Schema::create('area_geographic_coverages', function (Blueprint $table) {
            $table->increments('id'); $table->integer('area_id'); $table->string('region'); $table->string('province');
        });
        foreach ([['Area A', 'Region V', 'Albay'], ['Area B', 'Region V (Bicol Region)', 'Albay'], ['Area C', 'Region VII', 'Cebu']] as $coverage) {
            DB::table('area_geographic_coverages')->insert(['area_id' => DB::table('areas')->where('name', $coverage[0])->value('id'),
                'region' => $coverage[1], 'province' => $coverage[2]]);
        }
        $profile = $this->personnelOwner('Provincial Distributor', ProvincialDistributor::class);
        $this->postJson($this->manageUrl($profile), ['province_awards' => '1', 'rows' => [[
            'region_code' => '0500000000', 'province_code' => '0500500000',
        ]]])->assertOk();
        $territories = app(\App\Services\DistributorTerritories::class);
        $this->assertSame(['Area A', 'Area B'], $territories->areaNames($profile)->sort()->values()->all());
        $this->assertSame([$profile->areas->first()->id], $territories->matchingProvinceAwardIds(['Area B']));
        $this->assertSame([], $territories->matchingProvinceAwardIds(['Area C']));
        $this->assertSame(1, $profile->areas()->count());
        $this->assertSame('Albay — Region V (Bicol Region)', $profile->areas->first()->area_name);
        $profile->areas()->first()->delete();
        $profile->unsetRelation('areas');
        $this->assertSame([], $territories->areaNames($profile)->all());
        $this->assertSame([], $territories->matchingProvinceAwardIds(['Area B']));
    }

    /** @dataProvider roles */
    public function test_manage_saves_business_details_files_and_preserves_omitted_areas($role, $profileClass)
    {
        $this->postJson('/new-user', $this->input($role, ['type' => []]))->assertStatus(201);
        $profile = $profileClass::firstOrFail();
        $first = $profile->areas->first();
        $second = $profile->areas->last();
        $this->post($this->manageUrl($profile), [
            'business_name' => 'Forged main name', 'business_type' => 'Nonprofit', 'nature_of_business' => 'BAKERY',
            'rows' => [5 => ['id' => $first->id, 'area_name' => $first->area_name, 'project_type' => 'Project Genesis',
                'package_amount' => '5500.75', 'joining_date' => '2026-01-01',
                'same_business_name' => '1', 'same_business_type' => '1', 'same_nature_of_business' => '1',
                'offer_sheet' => UploadedFile::fake()->create('offer.pdf', 20)],
                9 => ['area_name' => 'Area C', 'business_name' => 'Custom business', 'business_type' => 'Cooperative', 'nature_of_business' => 'GROCERY', 'package_amount' => '0']],
        ], ['Accept' => 'application/json'])->assertOk()->assertJson(['status' => true]);
        $saved = $first->fresh();
        $this->assertSame('Main Business', $saved->business_name);
        $this->assertSame('Sole Proprietorship', $saved->business_type);
        $this->assertSame('LPG TRADING', $saved->nature_of_business);
        $this->assertSame('LPG TRADING', $profile->fresh()->nature_of_business);
        $this->assertSame('5500.75', $saved->package_amount);
        $this->assertNull($saved->project_type);
        Storage::disk('local')->assertExists($saved->offer_sheet_path);
        $this->get(route($profile instanceof ProvincialDistributor ? 'pds.areas.offer-sheet' : 'ad.areas.offer-sheet', [$profile->id, $first->id]))->assertOk();
        $this->assertNull($second->fresh()->deleted_at);
        $this->assertSame('Second Business', $second->fresh()->business_name);
        $added = $profile->areas()->where('area_name', 'Area C')->firstOrFail();
        $this->assertSame('Cooperative', $added->business_type);
        $this->assertSame('GROCERY', $added->nature_of_business);
        $this->assertSame('Custom business', $added->business_name);
        $this->assertSame('0.00', $added->package_amount);

        $this->postJson($this->manageUrl($profile), ['rows' => [['id' => $first->id, 'area_name' => $first->area_name]]])->assertOk();
        $this->assertSame($saved->offer_sheet_path, $first->fresh()->offer_sheet_path);
        $this->post($this->manageUrl($profile), ['rows' => [['id' => $first->id, 'area_name' => $first->area_name,
            'offer_sheet' => UploadedFile::fake()->create('replacement.pdf', 20)]]], ['Accept' => 'application/json'])->assertOk();
        $this->assertSame('replacement.pdf', $first->fresh()->offer_sheet_name);
        $this->assertNotSame($saved->offer_sheet_path, $first->fresh()->offer_sheet_path);
    }

    /** @dataProvider roles */
    public function test_manage_removal_records_selected_disengagement_date_and_keeps_other_rows($role, $profileClass)
    {
        $this->postJson('/new-user', $this->input($role, ['type' => []]))->assertStatus(201);
        $profile = $profileClass::firstOrFail();
        $first = $profile->areas->first();
        $first->update(['joining_date' => '2026-01-01']);
        $this->postJson($this->manageUrl($profile), [
            'removed_area_ids' => [$first->id], 'disengagement_dates' => [$first->id => '2026-02-01'],
        ])->assertOk()->assertJson(['status' => true]);
        $this->assertSame('2026-02-01', $first->fresh()->deleted_at->format('Y-m-d'));
        $this->assertSame(1, $profile->areas()->count());
        $this->assertSame('4500.50', $first->fresh()->package_amount);
        if ($profile instanceof ProvincialDistributor) {
            $legacy = AreaDistributor::where('user_id', $profile->user_id)->firstOrFail();
            $this->assertSame('2026-02-01', $legacy->trashedAreas()->firstOrFail()->deleted_at->format('Y-m-d'));
        }
    }

    /** @dataProvider roles */
    public function test_manage_rejects_invalid_dates_foreign_ids_and_duplicate_area_without_changes($role, $profileClass)
    {
        $this->postJson('/new-user', $this->input($role, ['type' => []]))->assertStatus(201);
        $profile = $profileClass::firstOrFail();
        $first = $profile->areas->first();
        $first->update(['joining_date' => '2026-01-01']);
        foreach ([null, 'bad-date', '2026-02-31', '2025-12-31', now()->addDay()->format('Y-m-d')] as $date) {
            $this->postJson($this->manageUrl($profile), ['removed_area_ids' => [$first->id], 'disengagement_dates' => [$first->id => $date]])
                ->assertStatus(422)->assertJsonValidationErrors(['disengagement_dates.'.$first->id]);
        }
        foreach ([['rows' => [['id' => 99999, 'area_name' => 'Area C']]], ['removed_area_ids' => [99999]],
            ['rows' => [['id' => $first->id, 'area_name' => 'Area B']]], ['rows' => [['area_name' => 'area a']]]] as $invalid) {
            $this->postJson($this->manageUrl($profile), $invalid)->assertStatus(422);
        }
        $this->assertSame(2, $profile->areas()->count());
        $this->assertSame('Area A', $first->fresh()->area_name);
    }

    /** @dataProvider roles */
    public function test_manage_rejects_invalid_upload_and_rolls_back_failed_save($role, $profileClass, $areaClass)
    {
        $this->postJson('/new-user', $this->input($role, ['type' => []]))->assertStatus(201);
        $profile = $profileClass::firstOrFail();
        $first = $profile->areas->first();
        foreach ([UploadedFile::fake()->create('bad.php', 1), UploadedFile::fake()->create('large.pdf', 10241)] as $file) {
            $this->post($this->manageUrl($profile), ['rows' => [['id' => $first->id, 'area_name' => $first->area_name, 'offer_sheet' => $file]]], ['Accept' => 'application/json'])
                ->assertStatus(422)->assertJsonValidationErrors(['rows.0.offer_sheet']);
        }
        $areaClass::updating(function () { throw new \RuntimeException('Simulated failed write'); });
        try {
            $this->post($this->manageUrl($profile), ['rows' => [['id' => $first->id, 'area_name' => $first->area_name, 'package_amount' => '200',
                'offer_sheet' => UploadedFile::fake()->create('offer.pdf', 20)]]], ['Accept' => 'application/json'])->assertStatus(500);
        } finally { $areaClass::flushEventListeners(); }
        $this->assertSame('4500.50', $first->fresh()->package_amount);
        $this->assertCount(0, Storage::disk('local')->allFiles());
    }

    /** @dataProvider roles */
    public function test_manage_allows_existing_same_area_assignments_across_projects($role, $profileClass)
    {
        $this->postJson('/new-user', $this->input($role))->assertStatus(201);
        $profile = $profileClass::firstOrFail();
        $rows = $profile->areas->map(function ($area) { return ['id' => $area->id, 'area_name' => $area->area_name, 'package_amount' => '75']; })->all();
        $this->postJson($this->manageUrl($profile), ['rows' => $rows])->assertOk()->assertJson(['status' => true]);
        $this->assertSame(4, $profile->areas()->count());
        $this->assertSame(2, $profile->areas()->where('project_type', 'Project Rise')->count());
    }

    private function provinceUserInput(array $changes = [])
    {
        return $this->input('Provincial Distributor', array_replace([
            'province_awards' => '1', 'area_name' => [],
            'area_region_code' => [0 => '0500000000', 2 => '0700000000'],
            'area_province_code' => [0 => '0500500000', 2 => '0702200000'],
            'area_same_nature_of_business' => [0 => '1', 2 => '0'], 'area_nature_of_business' => [2 => 'BAKERY'],
        ], $changes));
    }

    public function test_new_pd_saves_whole_provinces_with_business_details_amounts_files_and_project_tags()
    {
        $this->provinceLocations();
        $this->post('/new-user', $this->provinceUserInput([
            'area_name' => [0 => 'Forged area', 2 => 'Another forged area'],
            'area_offer_sheet' => [2 => UploadedFile::fake()->create('cebu-offer.pdf', 20)],
        ]), ['Accept' => 'application/json'])->assertStatus(201)->assertJson(['success' => true]);
        $profile = ProvincialDistributor::firstOrFail();
        $this->assertSame(1, User::count());
        $this->assertSame(0, AreaDistributor::count());
        $this->assertSame(0, AreaAd::count());
        $this->assertCount(4, $profile->areas);
        foreach ($profile->areas as $award) {
            $albay = $award->province === 'Albay';
            $this->assertSame($albay ? '0500000000' : '0700000000', $award->region_code);
            $this->assertSame($albay ? '0500500000' : '0702200000', $award->province_code);
            $this->assertSame($albay ? 'Region V (Bicol Region)' : 'Region VII (Central Visayas)', $award->region);
            $this->assertSame($award->province.' — '.$award->region, $award->area_name);
            $this->assertSame($albay ? 'Main Business' : 'Second Business', $award->business_name);
            $this->assertSame($albay ? 'LPG TRADING' : 'BAKERY', $award->nature_of_business);
            $this->assertSame($albay ? '4500.50' : '0.00', $award->package_amount);
            $this->assertSame($albay ? '2026-11-19' : '2026-11-20', $award->joining_date);
            $this->assertContains($award->project_type, ['Regular', 'Project Rise']);
            if (!$albay) {
                $this->assertSame('cebu-offer.pdf', $award->offer_sheet_name);
                Storage::disk('local')->assertExists($award->offer_sheet_path);
            }
        }
        $this->assertCount(1, Storage::disk('local')->allFiles());
        $html = $this->pdEditProvinceHtml($profile);
        $this->assertContains('Albay', $html);
        $this->assertContains('Cebu', $html);
    }

    public function test_new_pd_province_fields_are_required_and_invalid_inputs_do_not_create_users()
    {
        $this->provinceLocations();
        foreach ([
            ['area_region_code' => null], ['area_province_code' => []],
            ['area_region_code' => [0 => '']], ['area_province_code' => [0 => '0702200000', 2 => '0702200000']],
            ['area_region_code' => [0 => 'invalid', 2 => '0700000000']],
            ['area_province_code' => [0 => ['0500500000'], 2 => '0702200000']],
            ['area_region_code' => [9 => '0500000000']],
            ['area_province_code' => ['bad' => '0500500000']],
            ['joining_date' => [0 => '2026-11-19']], ['package_amount' => [0 => '-1']],
        ] as $invalid) {
            $this->postJson('/new-user', $this->provinceUserInput($invalid))->assertStatus(422);
            $this->assertSame(0, User::count());
            $this->assertSame(0, ProvincialDistributor::count());
            $this->assertSame(0, ProvincialDistributorArea::count());
        }
    }

    public function test_new_pd_rejects_duplicate_provinces_and_invalid_offer_sheets_before_creating_records()
    {
        $this->provinceLocations();
        $this->postJson('/new-user', $this->provinceUserInput([
            'area_region_code' => [0 => '0500000000', 2 => '0500000000'],
            'area_province_code' => [0 => '0500500000', 2 => '0500500000'],
        ]))->assertStatus(422)->assertJsonValidationErrors('area_province_code.2');
        $this->post('/new-user', $this->provinceUserInput(['area_offer_sheet' => [2 => UploadedFile::fake()->create('invalid.php', 1)]]),
            ['Accept' => 'application/json'])->assertStatus(422)->assertJsonValidationErrors('area_offer_sheet.2');
        $this->assertSame(0, User::count());
        $this->assertCount(0, Storage::disk('local')->allFiles());
    }

    public function test_new_pd_creates_ncr_award_without_an_area_catalog_entry()
    {
        $this->provinceLocations();
        $this->postJson('/new-user', $this->provinceUserInput([
            'area_name' => [], 'area_region_code' => [0 => '1300000000'], 'area_province_code' => [0 => 'NCR'], 'type' => [],
        ]))->assertStatus(201);
        $award = ProvincialDistributorArea::firstOrFail();
        $this->assertSame('Metro Manila', $award->province);
        $this->assertSame('National Capital Region (NCR)', $award->region);
        $this->assertSame(1, ProvincialDistributorArea::count());
        $this->assertSame(3, DB::table('areas')->count());
    }

    public function test_new_pd_personnel_does_not_create_province_awards_and_ad_area_rules_stay_enforced()
    {
        $this->provinceLocations();
        $owner = $this->personnelOwner('Provincial Distributor', ProvincialDistributor::class);
        $this->postJson('/new-user', array_replace($this->personnelInput('Provincial Distributor', $owner), [
            'province_awards' => '1', 'area_region_code' => [0 => 'invalid'], 'area_province_code' => [0 => 'invalid'],
        ]))->assertStatus(201);
        $this->assertSame(1, ProvincialDistributor::count());
        $this->assertSame(0, ProvincialDistributorArea::count());
        $this->postJson('/new-user', $this->input('Area Distributor', [
            'province_awards' => '1', 'area_name' => [0 => 'Albay'],
            'area_region_code' => [0 => '0500000000'], 'area_province_code' => [0 => '0500500000'],
        ]))->assertStatus(422)->assertJsonValidationErrors('area_name.0');
        $this->assertSame(0, AreaDistributor::count());
    }

    public function test_new_user_location_choices_follow_users_add_permissions_without_requiring_pd_edit_access()
    {
        $this->provinceLocations();
        $this->getJson(route('users.award-locations'))->assertOk()->assertJsonCount(3, 'locations');
        $this->getJson(route('users.award-locations', ['region' => '0500000000']))->assertOk()
            ->assertJsonFragment(['name' => 'Albay'])->assertJsonMissing(['name' => 'Cebu']);
        foreach (['Admin', 'MFI'] as $role) {
            $creator = (new User(['role' => $role]))->forceFill(['id' => 700,
                'access_permissions' => json_encode(['users' => ['accounts' => ['add']], 'distributors' => ['provincial' => []]])]);
            $this->actingAs($creator);
            $this->getJson(route('users.award-locations'))->assertOk();
        }
        $viewer = (new User(['role' => 'Admin']))->forceFill(['id' => 800,
            'access_permissions' => json_encode(['users' => ['accounts' => ['view']], 'distributors' => ['provincial' => ['edit']]])]);
        $this->actingAs($viewer);
        $this->getJson(route('users.award-locations'))->assertStatus(403);
    }

    public function test_new_pd_handles_unavailable_location_service_without_creating_a_user()
    {
        $locations = \Mockery::mock(\App\Services\ProvincialAwardLocations::class)->makePartial();
        $locations->shouldReceive('regions')->andThrow(new \RuntimeException('Unavailable test service'));
        $this->app->instance(\App\Services\ProvincialAwardLocations::class, $locations);
        $this->getJson(route('users.award-locations'))->assertStatus(503);
        $this->postJson('/new-user', $this->provinceUserInput())->assertStatus(422)->assertJsonValidationErrors('area_region_code.0');
        $this->assertSame(0, User::count());
    }

    private function input($role = 'Area Distributor', array $changes = [])
    {
        return array_replace([
            'role' => $role, 'first_name' => 'QA', 'last_name' => 'Distributor', 'email_address' => 'qa@example.test',
            'facebook' => 'qa-profile', 'business_name' => 'Main Business', 'business_type' => 'Sole Proprietorship', 'address' => 'Test address',
            'nature_of_business' => 'LPG TRADING',
            'delivery_address' => 'Test address', 'has_service_vehicle' => '0', 'business_years_operation' => '3',
            'type' => ['Regular', 'Project Rise'],
            'area_name' => [0 => 'Area A', 2 => 'Area B'], 'joining_date' => [0 => '2026-11-19', 2 => '2026-11-20'],
            'package_amount' => [0 => '4500.50', 2 => '0'], 'area_same_business_name' => [0 => '1'],
            'area_business_name' => [0 => 'Ignore this stale value', 2 => 'Second Business'],
            'area_business_type' => [0 => 'Sole Proprietorship', 2 => 'Limited Liability Company (LLC)'],
        ], $changes);
    }

    /** @dataProvider roles */
    public function test_creates_each_area_with_its_own_amount_business_and_optional_file($role, $profileClass, $areaClass)
    {
        $this->post('/new-user', $this->input($role, [
            'area_offer_sheet' => [2 => UploadedFile::fake()->create('offer-b.pdf', 20)],
        ]), ['Accept' => 'application/json'])->assertStatus(201)->assertJson(['success' => true]);
        $profile = $profileClass::firstOrFail();
        $this->assertSame($role, User::firstOrFail()->role);
        $this->assertSame('LPG TRADING', $profile->nature_of_business);
        $this->assertCount(4, $profile->areas);
        foreach ($profile->areas as $area) {
            $isFirst = $area->area_name === 'Area A';
            $this->assertSame($isFirst ? 'Main Business' : 'Second Business', $area->business_name);
            $this->assertSame($isFirst ? 'Sole Proprietorship' : 'Limited Liability Company (LLC)', $area->business_type);
            $this->assertSame($isFirst ? '4500.50' : '0.00', $area->package_amount);
            $this->assertSame($isFirst ? '2026-11-19' : '2026-11-20', $area->joining_date);
            if ($isFirst) $this->assertNull($area->offer_sheet_path);
            else {
                Storage::disk('local')->assertExists($area->offer_sheet_path);
                $this->assertSame('offer-b.pdf', $area->offer_sheet_name);
            }
        }
        $this->assertCount(1, Storage::disk('local')->allFiles());
        $other = $role === 'Area Distributor' ? 'provincial_distributor_areas' : 'ad_areas';
        $this->assertSame(0, DB::table($other)->count());
    }

    /** @dataProvider roles */
    public function test_areas_save_without_a_project_tag_and_optional_amount($role, $profileClass)
    {
        $this->from('/users')->post('/new-user', $this->input($role, ['type' => [], 'package_amount' => []]))
            ->assertRedirect('/users')->assertSessionHasNoErrors();
        $this->assertCount(2, $profileClass::firstOrFail()->areas);
        $this->assertNull($profileClass::firstOrFail()->areas->first()->package_amount);
        $this->assertNull($profileClass::firstOrFail()->areas->first()->project_type);
    }

    public function invalidInputs()
    {
        return [
            [['area_name' => []], 'area_name'],
            [['area_name' => ['Area A', 'Area A'], 'joining_date' => ['2026-11-19', '2026-11-19'], 'area_same_business_name' => [1, 1]], 'area_name.1'],
            [['area_name' => ['Missing Area']], 'area_name.0'],
            [['joining_date' => [0 => 'invalid', 2 => '2026-11-19']], 'joining_date.0'],
            [['package_amount' => [0 => '-1']], 'package_amount.0'],
            [['package_amount' => [0 => '10000000000']], 'package_amount.0'],
            [['package_amount' => [0 => '1.123']], 'package_amount.0'],
            [['area_business_name' => [2 => '']], 'area_business_name.2'],
            [['area_same_business_name' => ['0' => 'invalid']], 'area_same_business_name.0'],
            [['area_business_type' => [0 => 'Invalid type']], 'area_business_type.0'],
            [['area_same_business_type' => [0 => 'invalid']], 'area_same_business_type.0'],
            [['business_type' => 'Retail Shop', 'area_same_business_type' => [0 => '1']], 'business_type'],
            [['business_type' => '', 'area_same_business_type' => [0 => '1']], 'business_type'],
        ];
    }

    /** @dataProvider invalidInputs */
    public function test_invalid_area_details_are_rejected_without_creating_a_user($changes, $field)
    {
        $this->postJson('/new-user', $this->input('Area Distributor', $changes))->assertStatus(422)->assertJsonValidationErrors([$field]);
        $this->assertSame(0, User::count());
        $this->assertSame(0, AreaDistributor::count());
    }

    public function test_unsafe_or_oversized_offer_sheets_are_rejected()
    {
        foreach ([UploadedFile::fake()->create('script.php', 1), UploadedFile::fake()->create('large.pdf', 10241)] as $file) {
            $this->post('/new-user', $this->input('Provincial Distributor', ['area_offer_sheet' => [0 => $file]]), ['Accept' => 'application/json'])
                ->assertStatus(422)->assertJsonValidationErrors(['area_offer_sheet.0']);
        }
        $this->assertSame(0, User::count());
        $this->assertCount(0, Storage::disk('local')->allFiles());
    }

    public function test_area_assignment_failure_rolls_back_user_profile_and_uploaded_offer_sheet()
    {
        AreaAd::creating(function () { throw new \RuntimeException('Simulated area write failure'); });
        try {
            $this->post('/new-user', $this->input('Area Distributor', [
                'area_offer_sheet' => [0 => UploadedFile::fake()->create('offer.pdf', 10)],
            ]), ['Accept' => 'application/json'])->assertStatus(500);
            $this->assertSame(0, User::count());
            $this->assertSame(0, AreaDistributor::count());
            $this->assertSame(0, AreaAd::count());
            $this->assertCount(0, Storage::disk('local')->allFiles());
        } finally { AreaAd::flushEventListeners(); }
    }

    /** @dataProvider roles */
    public function test_offer_sheet_download_requires_module_access_or_ownership($role, $profileClass)
    {
        $this->post('/new-user', $this->input($role, ['area_offer_sheet' => [0 => UploadedFile::fake()->create('offer.pdf', 10)]]), ['Accept' => 'application/json'])->assertStatus(201);
        $profile = $profileClass::firstOrFail(); $area = $profile->areas->first();
        $route = $role === 'Area Distributor' ? 'ad.areas.offer-sheet' : 'pds.areas.offer-sheet';
        $url = route($route, ['id' => $profile->id, 'area' => $area->id]);
        $this->get($url)->assertStatus(200)->assertHeader('content-disposition', 'attachment; filename=offer.pdf');
        $this->actingAs(User::firstOrFail())->get($url)->assertStatus(200);
        $outsider = new User(['role' => $role]); $outsider->id = 777;
        $this->actingAs($outsider)->get($url)->assertStatus(403);
        $limited = new User(['role' => 'Admin']); $limited->id = 999;
        $limited->access_permissions = json_encode(['distributors' => ['records' => [], 'provincial' => []]]);
        $this->actingAs($limited)->get($url)->assertStatus(403);
    }

    /** @dataProvider roles */
    public function test_same_business_type_is_resolved_from_main_type_for_checked_rows_only($role, $profileClass)
    {
        $this->postJson('/new-user', $this->input($role, [
            'business_type' => 'Corporation', 'area_same_business_type' => [0 => '1', 2 => '0'],
            'area_business_type' => [0 => 'Partnership', 2 => 'Cooperative'],
        ]))->assertStatus(201);
        $profile = $profileClass::firstOrFail();
        $this->assertSame('Corporation', $profile->business_type);
        foreach ($profile->areas as $area) {
            $this->assertSame($area->area_name === 'Area A' ? 'Corporation' : 'Cooperative', $area->business_type);
            $this->assertSame($area->area_name === 'Area A' ? 'Main Business' : 'Second Business', $area->business_name);
        }
    }

    /** @dataProvider roles */
    public function test_checked_business_type_does_not_require_a_submitted_disabled_select($role, $profileClass)
    {
        $this->postJson('/new-user', $this->input($role, [
            'business_type' => 'Nonprofit', 'area_same_business_type' => [0 => '1', 2 => '1'], 'area_business_type' => [],
        ]))->assertStatus(201);
        foreach ($profileClass::firstOrFail()->areas as $area) $this->assertSame('Nonprofit', $area->business_type);
    }

    /** @dataProvider roles */
    public function test_new_awarded_areas_save_main_or_custom_nature_in_their_own_field($role, $profileClass)
    {
        $this->postJson('/new-user', $this->input($role, [
            'area_business_type' => [], 'area_same_business_type' => [],
            'area_same_nature_of_business' => [0 => '1', 2 => '0'],
            'area_nature_of_business' => [0 => 'GROCERY', 2 => 'BAKERY'],
        ]))->assertStatus(201);
        $profile = $profileClass::firstOrFail();
        $this->assertSame('LPG TRADING', $profile->nature_of_business);
        $this->assertSame('Sole Proprietorship', $profile->business_type);
        $this->assertCount(4, $profile->areas);
        foreach ($profile->areas as $area) {
            $this->assertSame($area->area_name === 'Area A' ? 'LPG TRADING' : 'BAKERY', $area->nature_of_business);
            $this->assertNull($area->business_type);
            $this->assertSame($area->area_name === 'Area A' ? 'Main Business' : 'Second Business', $area->business_name);
        }
    }

    /** @dataProvider roles */
    public function test_same_nature_saves_without_disabled_area_selects_and_survives_area_edits($role, $profileClass)
    {
        $this->postJson('/new-user', $this->input($role, [
            'nature_of_business' => 'FLOWER SHOP', 'area_nature_of_business' => [],
            'area_same_nature_of_business' => [0 => '1', 2 => '1'],
        ]))->assertStatus(201);
        $profile = $profileClass::firstOrFail();
        foreach ($profile->areas as $area) $this->assertSame('FLOWER SHOP', $area->nature_of_business);
        $area = $profile->areas->first();
        $this->postJson($this->manageUrl($profile), ['rows' => [['id' => $area->id, 'area_name' => $area->area_name, 'package_amount' => '1200']]])->assertOk();
        $this->postJson($this->editUrl($profile), $this->editInput($profile, []))->assertStatus(200);
        foreach ($profile->fresh()->areas as $saved) $this->assertSame('FLOWER SHOP', $saved->nature_of_business);
        if ($role === 'Provincial Distributor') {
            $legacy = AreaDistributor::where('user_id', $profile->user_id)->firstOrFail();
            foreach ($legacy->areas as $saved) $this->assertSame('FLOWER SHOP', $saved->nature_of_business);
        }
        (new \AddNatureOfBusinessToDistributorAreas)->up();
        $this->assertSame('FLOWER SHOP', $area->fresh()->nature_of_business);
    }

    /** @dataProvider roles */
    public function test_invalid_area_nature_and_copy_flags_are_rejected_before_creating_a_user($role, $profileClass)
    {
        foreach ([
            [['area_nature_of_business' => [0 => 'Corporation']], 'area_nature_of_business.0'],
            [['area_nature_of_business' => [0 => ['BAKERY']]], 'area_nature_of_business.0'],
            [['area_same_nature_of_business' => [0 => 'invalid']], 'area_same_nature_of_business.0'],
        ] as $case) {
            $this->postJson('/new-user', $this->input($role, $case[0]))->assertStatus(422)->assertJsonValidationErrors([$case[1]]);
            $this->assertSame(0, User::count());
            $this->assertSame(0, $profileClass::count());
        }
    }

    public function test_new_user_area_template_offers_natures_and_the_matching_copy_checkbox()
    {
        view()->share('errors', new \Illuminate\Support\ViewErrorBag);
        $html = view('users.create', ['allAreas' => \App\Area::all(), 'areas' => \App\Area::all(),
            'stoves' => collect(), 'centers' => collect(), 'mfiTypes' => collect(), 'personnelDistributors' => collect()])->render();
        $dom = new \DOMDocument; @$dom->loadHTML('<?xml encoding="UTF-8">'.$html);
        $xpath = new \DOMXPath($dom);
        $this->assertSame(1, $xpath->query('//select[@data-area-field="area_nature_of_business"]')->length);
        $this->assertSame(0, $xpath->query('//*[@data-area-field="area_business_type"]')->length);
        $this->assertSame(0, $xpath->query('//*[@data-area-field="area_same_business_type"]')->length);
        $this->assertSame(1, $xpath->query('//input[@data-area-field="area_same_nature_of_business"][@checked]')->length);
        $this->assertSame(1, $xpath->query('//select[@data-area-field="area_nature_of_business"]/option[@value="BAKERY"]')->length);
        $this->assertSame(1, $xpath->query('//select[@data-area-field="area_nature_of_business"]/option[@value="FLOWER SHOP"]')->length);
        $this->assertSame(0, $xpath->query('//select[@data-area-field="area_nature_of_business"]/option[@value="Corporation"]')->length);
    }

    private function editInput($profile, array $rows)
    {
        return [
            '_method' => 'PUT', 'sync_project_areas' => '1', 'store_code' => 'QA001',
            'first_name' => 'QA', 'last_name' => 'Distributor', 'email_address' => 'qa@example.test',
            'contact_number' => '09123456789', 'business_name' => 'Updated Main Business', 'business_type' => 'Retail Shop',
            'nature_of_business' => $profile->nature_of_business,
            'has_service_vehicle' => 0, 'business_years_operation' => 3, 'address' => 'Test address',
            'delivery_address' => 'Test address', 'type' => ['Regular', 'Project Rise'], 'status' => 'Active', 'rows' => $rows,
        ];
    }

    private function editUrl($profile)
    {
        return $profile instanceof ProvincialDistributor ? '/pds/' . $profile->id : '/edit-ads/' . $profile->id;
    }

    public function test_edit_pd_loads_saved_provinces_and_saves_region_changes_with_business_details_and_offer_sheets()
    {
        $this->provinceLocations();
        $this->postJson('/new-user', $this->input('Provincial Distributor', ['type' => []]))->assertStatus(201);
        $profile = ProvincialDistributor::firstOrFail();
        $first = $profile->areas->first(); $second = $profile->areas->last();
        $this->post($this->manageUrl($profile), ['province_awards' => '1', 'rows' => [[
            'id' => $first->id, 'region_code' => '0500000000', 'province_code' => '0500500000',
            'offer_sheet' => UploadedFile::fake()->create('original.pdf', 10),
        ]]], ['Accept' => 'application/json'])->assertOk();
        $originalOffer = $first->fresh()->offer_sheet_path;
        $html = $this->pdEditProvinceHtml($profile);
        $dom = new \DOMDocument; @$dom->loadHTML('<?xml encoding="UTF-8">'.$html); $xpath = new \DOMXPath($dom);
        $this->assertSame('0500000000', $xpath->query('//select[@name="rows[0][region_code]"]/option[@selected]')->item(0)->getAttribute('value'));
        $this->assertSame('0500500000', $xpath->query('//select[@name="rows[0][province_code]"]/option[@selected]')->item(0)->getAttribute('value'));
        $this->assertSame(1, $xpath->query('//input[@name="province_awards"][@value="1"]')->length);
        $this->assertSame(0, $xpath->query('//select[contains(@class,"ad-row-area-name")]')->length);
        $this->assertSame(1, $xpath->query('//template//select[@name="rows[__INDEX__][region_code]"]')->length);
        $this->assertSame(1, $xpath->query('//template//select[@name="rows[__INDEX__][province_code]"]')->length);
        $this->assertContains('original.pdf', $html);

        $rows = [2 => ['id' => $first->id, 'region_code' => '0500000000', 'province_code' => '0501700000',
            'area_name' => 'Ignore forged location', 'same_business_name' => '1', 'same_nature_of_business' => '1', 'package_amount' => '7200.25'],
            8 => ['id' => $second->id, 'region_code' => '0500000000', 'province_code' => '0500500000',
                'business_name' => 'Albay Store', 'nature_of_business' => 'BAKERY', 'package_amount' => '0'],
            13 => ['region_code' => '0700000000', 'province_code' => '0702200000', 'project_type' => 'Regular',
                'business_name' => 'Cebu Store', 'nature_of_business' => 'GROCERY', 'joining_date' => '2026-01-02',
                'offer_sheet' => UploadedFile::fake()->create('cebu.pdf', 10)],
        ];
        $this->post($this->editUrl($profile), array_replace($this->editInput($profile, $rows), [
            'province_awards' => '1', 'nature_of_business' => 'FLOWER SHOP',
        ]), ['Accept' => 'application/json'])->assertOk()->assertJson(['success' => true]);
        $saved = $first->fresh();
        $this->assertSame('Camarines Sur', $saved->province);
        $this->assertSame('Camarines Sur — Region V (Bicol Region)', $saved->area_name);
        $this->assertSame('Updated Main Business', $saved->business_name);
        $this->assertSame('FLOWER SHOP', $saved->nature_of_business);
        $this->assertSame('7200.25', $saved->package_amount);
        $this->assertSame($originalOffer, $saved->offer_sheet_path);
        Storage::disk('local')->assertExists($originalOffer);
        $this->assertSame('Albay', $second->fresh()->province);
        $this->assertSame('BAKERY', $second->fresh()->nature_of_business);
        $this->assertSame('0.00', $second->fresh()->package_amount);
        $added = $profile->areas()->where('province', 'Cebu')->firstOrFail();
        $this->assertSame('Regular', $added->project_type);
        $this->assertSame('cebu.pdf', $added->offer_sheet_name);
        Storage::disk('local')->assertExists($added->offer_sheet_path);
        $this->assertSame(3, $profile->areas()->count());
        $this->assertSame($saved->area_name, AreaAd::where('ad_user_id', $profile->user_id)->whereNull('project_type')->orderBy('id')->firstOrFail()->area_name);
        $this->assertContains('Camarines Sur', $this->pdEditProvinceHtml($profile));
    }

    public function test_edit_pd_rejects_missing_wrong_region_and_duplicate_provinces_before_writing_profile_changes()
    {
        $this->provinceLocations();
        $this->postJson('/new-user', $this->input('Provincial Distributor', ['type' => []]))->assertStatus(201);
        $profile = ProvincialDistributor::firstOrFail(); $first = $profile->areas->first();
        $valid = ['id' => $first->id, 'region_code' => '0500000000', 'province_code' => '0500500000', 'package_amount' => '999'];
        foreach ([['region_code' => ''], ['province_code' => ''], ['region_code' => ['0500000000']],
            ['province_code' => '0702200000'], ['region_code' => 'invalid']] as $invalid) {
            $this->postJson($this->editUrl($profile), array_replace($this->editInput($profile, [array_replace($valid, $invalid)]), ['province_awards' => '1']))
                ->assertStatus(422)->assertJsonValidationErrors('rows.0.'.key($invalid));
            $this->assertSame('Main Business', $profile->fresh()->business_name);
            $this->assertSame('Area A', $first->fresh()->area_name);
            $this->assertSame('4500.50', $first->fresh()->package_amount);
        }
        $duplicate = $valid; unset($duplicate['id']);
        $this->postJson($this->editUrl($profile), array_replace($this->editInput($profile, [$valid, $duplicate]), ['province_awards' => '1']))
            ->assertStatus(422)->assertJsonValidationErrors('rows');
        $this->assertSame(2, $profile->areas()->count());
    }

    public function test_edit_pd_keeps_omitted_provinces_checks_duplicates_against_them_and_can_remove_an_award()
    {
        $this->provinceLocations();
        $this->postJson('/new-user', $this->input('Provincial Distributor', ['type' => []]))->assertStatus(201);
        $profile = ProvincialDistributor::firstOrFail(); $first = $profile->areas->first(); $second = $profile->areas->last();
        $this->postJson($this->manageUrl($profile), ['province_awards' => '1', 'rows' => [
            ['id' => $first->id, 'region_code' => '0500000000', 'province_code' => '0500500000'],
            ['id' => $second->id, 'region_code' => '0700000000', 'province_code' => '0702200000'],
        ]])->assertOk();
        $this->postJson($this->editUrl($profile), array_replace($this->editInput($profile, [[
            'region_code' => '0700000000', 'province_code' => '0702200000',
        ]]), ['province_awards' => '1']))->assertStatus(422)->assertJsonValidationErrors('rows');
        $this->postJson($this->editUrl($profile), array_replace($this->editInput($profile, [[
            'id' => $first->id, 'region_code' => '0500000000', 'province_code' => '0501700000',
        ]]), ['province_awards' => '1']))->assertOk();
        $this->assertSame('Cebu', $second->fresh()->province);
        $this->postJson($this->editUrl($profile), array_replace($this->editInput($profile, []), [
            'province_awards' => '1', 'removed_area_ids' => [$first->id],
        ]))->assertOk();
        $this->assertNotNull($first->fresh()->deleted_at);
        $this->assertSame('Camarines Sur', $first->fresh()->province);
        $this->assertSame(1, $profile->areas()->count());
    }

    private function pdEditProvinceHtml($profile)
    {
        return view('area_distributor.edit', ['ad' => $profile->fresh(['areas', 'trashedAreas', 'userAds']),
            'areas' => \App\Area::all(), 'centers' => collect(), 'errors' => new \Illuminate\Support\ViewErrorBag,
            'updateRoute' => 'pds.update'])->render();
    }

    public function test_edit_pd_restores_region_and_province_selections_after_validation_failure()
    {
        $this->postJson('/new-user', $this->input('Provincial Distributor', ['type' => []]))->assertStatus(201);
        $profile = ProvincialDistributor::firstOrFail(); $award = $profile->areas->first();
        app('request')->setLaravelSession(app('session.store'));
        session()->flashInput(['distributor_form' => ProvincialDistributor::class.':'.$profile->id, 'rows' => [[
            'id' => $award->id, 'region_code' => '0700000000', 'province_code' => '0702200000',
            'package_amount' => '3210.50', 'business_name' => 'Unsaved Cebu Store', 'nature_of_business' => 'BAKERY',
        ]]]);
        $html = $this->pdEditProvinceHtml($profile);
        $dom = new \DOMDocument; @$dom->loadHTML('<?xml encoding="UTF-8">'.$html); $xpath = new \DOMXPath($dom);
        $this->assertSame('0700000000', $xpath->query('//select[@name="rows[0][region_code]"]/option[@selected]')->item(0)->getAttribute('value'));
        $this->assertSame('0702200000', $xpath->query('//select[@name="rows[0][province_code]"]/option[@selected]')->item(0)->getAttribute('value'));
        $this->assertSame('3210.50', $xpath->query('//input[@name="rows[0][package_amount]"]')->item(0)->getAttribute('value'));
        $this->assertSame('Unsaved Cebu Store', $xpath->query('//input[@name="rows[0][business_name]"]')->item(0)->getAttribute('value'));
    }

    public function test_edit_pd_can_keep_the_same_province_in_separate_projects()
    {
        $this->provinceLocations();
        $this->postJson('/new-user', $this->input('Provincial Distributor', ['type' => []]))->assertStatus(201);
        $profile = ProvincialDistributor::firstOrFail();
        $rows = [];
        foreach (['Regular', 'Project Rise'] as $project) $rows[] = ['region_code' => '0500000000', 'province_code' => '0500500000', 'project_type' => $project];
        $this->postJson($this->editUrl($profile), array_replace($this->editInput($profile, $rows), ['province_awards' => '1']))->assertOk();
        $this->assertSame(2, $profile->areas()->where('province', 'Albay')->count());
        $this->assertSame(['Project Rise', 'Regular'], $profile->areas()->where('province', 'Albay')->orderBy('project_type')->pluck('project_type')->all());
    }

    /** @dataProvider roles */
    public function test_edit_saves_split_names_without_the_obsolete_full_name_field($role, $profileClass)
    {
        $this->postJson('/new-user', $this->input($role))->assertStatus(201);
        $profile = $profileClass::firstOrFail();
        foreach (['D. ALBIS', ''] as $middleName) {
            $input = array_replace($this->editInput($profile, []), [
                'first_name' => 'NORA', 'middle_name' => $middleName, 'last_name' => 'DE LA CRUZ',
            ]);
            $this->assertArrayNotHasKey('name', $input);
            $this->postJson($this->editUrl($profile), $input)->assertOk()->assertJson(['success' => true]);
            $expectedName = $middleName === '' ? 'NORA DE LA CRUZ' : 'NORA D. ALBIS DE LA CRUZ';
            $saved = $profile->fresh('userAds');
            $this->assertSame($expectedName, $saved->name);
            $this->assertSame($expectedName, $saved->userAds->name);
            $this->assertSame('NORA', $saved->userAds->first_name);
            $this->assertSame($middleName ?: null, $saved->userAds->middle_name);
            $this->assertSame('DE LA CRUZ', $saved->userAds->last_name);
            if ($profile instanceof ProvincialDistributor) {
                $this->assertSame($expectedName, AreaDistributor::where('user_id', $profile->user_id)->firstOrFail()->name);
            }
        }
    }

    /** @dataProvider roles */
    public function test_edit_round_trips_per_area_nature_and_copies_current_main_nature($role, $profileClass)
    {
        $this->postJson('/new-user', $this->input($role, [
            'area_same_nature_of_business' => [0 => '1', 2 => '0'],
            'area_nature_of_business' => [2 => 'GROCERY'],
        ]))->assertStatus(201);
        $profile = $profileClass::firstOrFail();
        $first = $profile->areas()->where('area_name', 'Area A')->where('project_type', 'Regular')->firstOrFail();
        $second = $profile->areas()->where('area_name', 'Area B')->where('project_type', 'Regular')->firstOrFail();
        $omitted = $profile->areas()->where('area_name', 'Area A')->where('project_type', 'Project Rise')->firstOrFail();
        $rows = [
            0 => ['id' => $first->id, 'area_name' => $first->area_name, 'same_nature_of_business' => '1'],
            2 => ['id' => $second->id, 'area_name' => $second->area_name, 'same_nature_of_business' => '0', 'nature_of_business' => 'BAKERY'],
            9 => ['area_name' => 'Area C', 'same_nature_of_business' => '1', 'nature_of_business' => 'GROCERY'],
        ];
        $this->postJson($this->editUrl($profile), array_replace($this->editInput($profile, $rows), ['nature_of_business' => 'FLOWER SHOP']))
            ->assertOk()->assertJson(['success' => true]);
        $this->assertSame('FLOWER SHOP', $profile->fresh()->nature_of_business);
        $this->assertSame('FLOWER SHOP', $first->fresh()->nature_of_business);
        $this->assertSame('BAKERY', $second->fresh()->nature_of_business);
        $this->assertSame('LPG TRADING', $omitted->fresh()->nature_of_business);
        $this->assertSame('FLOWER SHOP', $profile->areas()->where('area_name', 'Area C')->firstOrFail()->nature_of_business);
        $this->assertSame('4500.50', $first->fresh()->package_amount);
        $this->assertSame('Sole Proprietorship', $first->fresh()->business_type);
        $this->assertCount(5, $profile->areas()->get());
        if ($profile instanceof ProvincialDistributor) {
            $legacy = AreaDistributor::where('user_id', $profile->user_id)->firstOrFail();
            $this->assertSame('BAKERY', $legacy->areas()->where('area_name', 'Area B')->where('project_type', 'Regular')->firstOrFail()->nature_of_business);
        }
        $profile = $profile->fresh(['areas', 'trashedAreas', 'userAds']);
        $html = view('area_distributor.edit', ['ad' => $profile, 'areas' => \App\Area::all(), 'centers' => collect(),
            'errors' => new \Illuminate\Support\ViewErrorBag, 'updateRoute' => $profile instanceof ProvincialDistributor ? 'pds.update' : 'edit-ads'])->render();
        $dom = new \DOMDocument; @$dom->loadHTML('<?xml encoding="UTF-8">'.$html);
        foreach (iterator_to_array($dom->getElementsByTagName('template')) as $template) $template->parentNode->removeChild($template);
        $xpath = new \DOMXPath($dom);
        $firstRow = '//*[@data-project-row][input[@class="ad-row-id"][@value="'.$first->id.'"]]';
        $secondRow = '//*[@data-project-row][input[@class="ad-row-id"][@value="'.$second->id.'"]]';
        $this->assertSame('FLOWER SHOP', $xpath->query($firstRow.'//select[contains(@class,"ad-row-nature-of-business")]/option[@selected]')->item(0)->getAttribute('value'));
        $this->assertTrue($xpath->query($firstRow.'//input[contains(@class,"ad-row-same-nature")]')->item(0)->hasAttribute('checked'));
        $this->assertSame('BAKERY', $xpath->query($secondRow.'//select[contains(@class,"ad-row-nature-of-business")]/option[@selected]')->item(0)->getAttribute('value'));
        $this->assertFalse($xpath->query($secondRow.'//input[contains(@class,"ad-row-same-nature")]')->item(0)->hasAttribute('checked'));
        $this->assertSame(0, $xpath->query('//*[@data-project-row]//select[contains(@name,"[business_type]")]')->length);
    }

    /** @dataProvider roles */
    public function test_edit_rejects_invalid_area_nature_and_copy_flags_before_writes($role, $profileClass)
    {
        $this->postJson('/new-user', $this->input($role, ['area_same_nature_of_business' => [0 => '1', 2 => '1']]))->assertStatus(201);
        $profile = $profileClass::firstOrFail(); $area = $profile->areas->first();
        foreach ([
            [['nature_of_business' => 'Corporation'], 'rows.0.nature_of_business'],
            [['nature_of_business' => ['BAKERY']], 'rows.0.nature_of_business'],
            [['same_nature_of_business' => 'invalid'], 'rows.0.same_nature_of_business'],
        ] as $case) {
            $row = $case[0] + ['id' => $area->id, 'area_name' => $area->area_name];
            $this->postJson($this->editUrl($profile), $this->editInput($profile, [$row]))
                ->assertStatus(422)->assertJsonValidationErrors([$case[1]]);
            $this->assertSame('LPG TRADING', $area->fresh()->nature_of_business);
            $this->assertSame('LPG TRADING', $profile->fresh()->nature_of_business);
            $this->assertSame(4, $profile->areas()->count());
        }
        $this->postJson($this->editUrl($profile), array_replace($this->editInput($profile, [
            ['id' => $area->id, 'area_name' => $area->area_name, 'same_nature_of_business' => '1'],
        ]), ['nature_of_business' => '']))->assertStatus(422)->assertJsonValidationErrors(['nature_of_business']);
        $this->assertSame('LPG TRADING', $area->fresh()->nature_of_business);
    }

    public function test_provincial_distributor_edit_rejects_missing_or_invalid_split_names()
    {
        $this->postJson('/new-user', $this->input('Provincial Distributor'))->assertStatus(201);
        $profile = ProvincialDistributor::firstOrFail();
        foreach (['first_name', 'last_name'] as $field) {
            foreach (['', ['invalid']] as $invalid) {
                $input = array_replace($this->editInput($profile, []), [$field => $invalid]);
                $this->postJson($this->editUrl($profile), $input)->assertStatus(422)->assertJsonValidationErrors([$field]);
            }
        }
        $this->assertSame($profile->name, $profile->fresh()->name);
        $this->assertSame($profile->userAds->name, $profile->userAds->fresh()->name);
    }

    /** @dataProvider roles */
    public function test_edit_updates_nature_and_reopens_with_the_saved_choice($role, $profileClass)
    {
        $this->postJson('/new-user', $this->input($role))->assertStatus(201);
        $profile = $profileClass::firstOrFail();
        $input = array_replace($this->editInput($profile, []), ['nature_of_business' => 'DISTRIBUTOR/WHOLESALER']);
        $this->post($this->editUrl($profile), $input, ['Accept' => 'application/json'])->assertOk()->assertJson(['success' => true]);
        $profile = $profile->fresh(['areas', 'trashedAreas', 'userAds']);
        $this->assertSame('DISTRIBUTOR/WHOLESALER', $profile->nature_of_business);
        $this->assertSame('Retail Shop', $profile->business_type);
        $this->assertCount(4, $profile->areas);
        if ($profile instanceof ProvincialDistributor) {
            $this->assertSame('DISTRIBUTOR/WHOLESALER', AreaDistributor::where('user_id', $profile->user_id)->firstOrFail()->nature_of_business);
        }
        $html = view('area_distributor.edit', ['ad' => $profile, 'areas' => collect(), 'centers' => collect(),
            'errors' => new \Illuminate\Support\ViewErrorBag])->render();
        $dom = new \DOMDocument; @$dom->loadHTML('<?xml encoding="UTF-8">'.$html);
        $selected = (new \DOMXPath($dom))->query('//select[@name="nature_of_business"]/option[@selected]');
        $this->assertSame(1, $selected->length);
        $this->assertSame('DISTRIBUTOR/WHOLESALER', $selected->item(0)->getAttribute('value'));
    }

    /** @dataProvider roles */
    public function test_edit_rejects_invalid_nature_without_changing_profile_or_areas($role, $profileClass)
    {
        $this->postJson('/new-user', $this->input($role))->assertStatus(201);
        $profile = $profileClass::firstOrFail();
        $area = $profile->areas->first();
        foreach ([null, '', 'Not listed', ['BAKERY']] as $invalid) {
            $input = array_replace($this->editInput($profile, [['id' => $area->id, 'area_name' => $area->area_name, 'package_amount' => '900']]), ['nature_of_business' => $invalid]);
            $this->postJson($this->editUrl($profile), $input)->assertStatus(422)->assertJsonValidationErrors(['nature_of_business']);
        }
        $input = $this->editInput($profile, []);
        unset($input['nature_of_business']);
        $this->postJson($this->editUrl($profile), $input)->assertStatus(422)->assertJsonValidationErrors(['nature_of_business']);
        $this->assertSame('LPG TRADING', $profile->fresh()->nature_of_business);
        $this->assertSame('Main Business', $profile->fresh()->business_name);
        $this->assertSame('Sole Proprietorship', $profile->fresh()->business_type);
        $this->assertSame('4500.50', $area->fresh()->package_amount);
    }

    /** @dataProvider roles */
    public function test_edit_can_set_nature_for_existing_distributor_without_a_saved_value($role, $profileClass)
    {
        $this->postJson('/new-user', $this->input($role))->assertStatus(201);
        $profile = $profileClass::firstOrFail();
        $profile->update(['nature_of_business' => null]);
        $input = array_replace($this->editInput($profile, []), ['nature_of_business' => 'BAKERY']);
        $this->postJson($this->editUrl($profile), $input)->assertOk()->assertJson(['success' => true]);
        $this->assertSame('BAKERY', $profile->fresh()->nature_of_business);
    }

    /** @dataProvider roles */
    public function test_edit_saves_area_business_details_and_preserves_then_replaces_its_offer_sheet($role, $profileClass)
    {
        $this->post('/new-user', $this->input($role, ['area_offer_sheet' => [0 => UploadedFile::fake()->create('original.pdf', 10)]]), ['Accept' => 'application/json'])->assertStatus(201);
        $profile = $profileClass::firstOrFail(); $area = $profile->areas->first(); $originalPath = $area->offer_sheet_path;
        $untouched = $profile->areas->where('area_name', 'Area B')->first();
        $rows = [4 => ['id' => $area->id, 'area_name' => $area->area_name, 'business_name' => 'Local Branch',
            'business_type' => 'Cooperative', 'package_amount' => '9000.25'],
            9 => ['area_name' => 'Area C', 'business_name' => 'Ignore stale name', 'same_business_name' => '1', 'business_type' => 'Corporation', 'package_amount' => '0']];
        $this->post($this->editUrl($profile), $this->editInput($profile, $rows), ['Accept' => 'application/json'])->assertStatus(200)->assertJson(['success' => true]);
        $this->assertSame('Local Branch', $area->fresh()->business_name);
        $this->assertSame('Cooperative', $area->fresh()->business_type);
        $this->assertSame('9000.25', $area->fresh()->package_amount);
        $this->assertSame($originalPath, $area->fresh()->offer_sheet_path);
        $this->assertSame('Second Business', $untouched->fresh()->business_name);
        $created = $profile->areas()->where('area_name', 'Area C')->firstOrFail();
        $this->assertSame('Updated Main Business', $created->business_name);
        $this->assertSame('Corporation', $created->business_type);
        $this->assertSame('0.00', $created->package_amount);

        $rows = [7 => ['id' => $area->id, 'area_name' => $area->area_name, 'offer_sheet' => UploadedFile::fake()->create('replacement.pdf', 10)]];
        $this->post($this->editUrl($profile), $this->editInput($profile, $rows), ['Accept' => 'application/json'])->assertStatus(200);
        $this->assertNotSame($originalPath, $area->fresh()->offer_sheet_path);
        $this->assertSame('replacement.pdf', $area->fresh()->offer_sheet_name);
        $this->assertSame('Cooperative', $area->fresh()->business_type);
        Storage::disk('local')->assertExists($area->fresh()->offer_sheet_path);
        // Other project assignments can still share the original document.
        Storage::disk('local')->assertExists($originalPath);
        if ($profile instanceof ProvincialDistributor) {
            $this->assertSame('Cooperative', AreaAd::where('area_name', $area->area_name)->where('project_type', $area->project_type)->firstOrFail()->business_type);
        }
    }

    /** @dataProvider roles */
    public function test_invalid_edit_details_cannot_modify_the_profile_or_areas($role, $profileClass)
    {
        $this->postJson('/new-user', $this->input($role))->assertStatus(201);
        $profile = $profileClass::firstOrFail(); $area = $profile->areas->first();
        foreach ([['business_type' => 'Invalid'], ['business_name' => '', 'same_business_name' => 0],
            ['offer_sheet' => UploadedFile::fake()->create('unsafe.php', 1)], ['id' => 99999]] as $invalid) {
            $row = array_replace(['id' => $area->id, 'area_name' => $area->area_name], $invalid);
            $this->post($this->editUrl($profile), $this->editInput($profile, [0 => $row]), ['Accept' => 'application/json'])->assertStatus(422);
        }
        $this->assertSame('Main Business', $profile->fresh()->business_name);
        $this->assertSame('Main Business', $area->fresh()->business_name);
        $this->assertSame('Sole Proprietorship', $area->fresh()->business_type);
        $this->assertCount(0, Storage::disk('local')->allFiles());
    }

    /** @dataProvider roles */
    public function test_edit_copies_main_business_type_for_checked_existing_and_new_areas($role, $profileClass)
    {
        $this->postJson('/new-user', $this->input($role))->assertStatus(201);
        $profile = $profileClass::firstOrFail();
        $first = $profile->areas->first();
        $second = $profile->areas->where('area_name', 'Area B')->first();
        $rows = [
            0 => ['id' => $first->id, 'area_name' => $first->area_name, 'same_business_type' => '1'],
            2 => ['id' => $second->id, 'area_name' => $second->area_name, 'same_business_type' => '0', 'business_type' => 'Nonprofit'],
            9 => ['area_name' => 'Area C', 'same_business_type' => '1', 'business_type' => 'Partnership'],
        ];
        $input = array_replace($this->editInput($profile, $rows), ['business_type' => 'Corporation']);
        $this->post($this->editUrl($profile), $input, ['Accept' => 'application/json'])->assertStatus(200)->assertJson(['success' => true]);
        $this->assertSame('Corporation', $first->fresh()->business_type);
        $this->assertSame('Nonprofit', $second->fresh()->business_type);
        $this->assertSame('Corporation', $profile->areas()->where('area_name', 'Area C')->firstOrFail()->business_type);
        $this->assertSame('Main Business', $first->fresh()->business_name);
        $this->assertSame('4500.50', $first->fresh()->package_amount);
        $this->assertSame('Sole Proprietorship', $profile->areas()->where('area_name', 'Area A')->where('id', '!=', $first->id)->firstOrFail()->business_type);
    }

    /** @dataProvider roles */
    public function test_edit_rejects_invalid_copy_flag_or_main_type_but_keeps_legacy_profiles_editable($role, $profileClass)
    {
        $this->postJson('/new-user', $this->input($role))->assertStatus(201);
        $profile = $profileClass::firstOrFail(); $area = $profile->areas->first();
        $row = ['id' => $area->id, 'area_name' => $area->area_name, 'same_business_type' => '1'];
        $this->post($this->editUrl($profile), $this->editInput($profile, [0 => $row]), ['Accept' => 'application/json'])
            ->assertStatus(422)->assertJsonValidationErrors(['business_type']);
        $row['same_business_type'] = 'invalid';
        $this->post($this->editUrl($profile), $this->editInput($profile, [0 => $row]), ['Accept' => 'application/json'])
            ->assertStatus(422)->assertJsonValidationErrors(['rows.0.same_business_type']);
        $this->assertSame('Sole Proprietorship', $area->fresh()->business_type);
        $row['same_business_type'] = '0'; $row['business_type'] = 'Cooperative';
        $this->post($this->editUrl($profile), $this->editInput($profile, [0 => $row]), ['Accept' => 'application/json'])->assertStatus(200);
        $this->assertSame('Cooperative', $area->fresh()->business_type);
        $this->assertSame('Retail Shop', $profile->fresh()->business_type);
    }

    /** @dataProvider roles */
    public function test_failed_edit_keeps_previous_document_and_rolls_back_new_upload($role, $profileClass, $areaClass)
    {
        $this->post('/new-user', $this->input($role, ['area_offer_sheet' => [0 => UploadedFile::fake()->create('original.pdf', 10)]]), ['Accept' => 'application/json'])->assertStatus(201);
        $profile = $profileClass::firstOrFail(); $area = $profile->areas->first(); $originalPath = $area->offer_sheet_path;
        $areaClass::updating(function () { throw new \RuntimeException('Simulated write failure'); });
        try {
            $rows = [['id' => $area->id, 'area_name' => $area->area_name, 'business_name' => 'Changed', 'offer_sheet' => UploadedFile::fake()->create('replacement.pdf', 10)]];
            $this->post($this->editUrl($profile), $this->editInput($profile, $rows), ['Accept' => 'application/json'])->assertStatus(500);
            $this->assertSame('Main Business', $profile->fresh()->business_name);
            $this->assertSame('Main Business', $area->fresh()->business_name);
            $this->assertSame($originalPath, $area->fresh()->offer_sheet_path);
            $this->assertCount(1, Storage::disk('local')->allFiles());
        } finally { $areaClass::flushEventListeners(); }
    }
}
