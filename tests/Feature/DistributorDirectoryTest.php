<?php

namespace Tests\Feature;

use App\AreaDistributor;
use App\ProvincialDistributor;
use App\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DistributorDirectoryTest extends TestCase
{
    private $viewRoot;

    protected function setUp()
    {
        parent::setUp();
        config(['audit.enabled' => false, 'app.key' => 'base64:'.base64_encode(str_repeat('d', 32)), 'database.default' => 'directory_test', 'database.connections.directory_test' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
        ]]);
        DB::purge('directory_test');
        foreach ([new User, new AreaDistributor, new ProvincialDistributor, new \App\AreaAd, new \App\ProvincialDistributorArea] as $model) {
            Schema::create($model->getTable(), function (Blueprint $table) use ($model) {
                $table->increments('id');
                foreach (array_diff(array_unique(array_merge($model->getFillable(), ['is_distributor_personnel', 'assigned_distributor_user_id', 'access_permissions'])), ['id', 'created_at', 'updated_at', 'deleted_at']) as $column) $table->string($column)->nullable();
                $table->timestamps(); $table->softDeletes();
            });
        }
        Schema::create('areas', function (Blueprint $table) { $table->increments('id'); $table->string('name'); });
        DB::table('areas')->insert(['name' => 'North']);
        $this->actingAs((new User(['name' => 'Admin', 'role' => 'Admin']))->forceFill(['id' => 999]));
        $this->viewRoot = storage_path('framework/testing/directory-'.uniqid());
        File::makeDirectory($this->viewRoot.'/layouts', 0755, true);
        File::put($this->viewRoot.'/layouts/header.blade.php', '@yield("css") @yield("content") @yield("javascript")');
        app('view')->getFinder()->prependLocation($this->viewRoot);
        app('events')->forget('composing: layouts.header');
        view()->share('errors', new \Illuminate\Support\ViewErrorBag);
    }

    protected function tearDown()
    {
        if ($this->viewRoot) File::deleteDirectory($this->viewRoot);
        parent::tearDown();
    }

    public function directories() { return [[false, 'ads'], [true, 'pds']]; }

    private function profile($provincial, $name, $attributes = [], $awards = ['North'])
    {
        $user = User::create(['name' => $name, 'role' => $provincial ? User::ROLE_PROVINCIAL_DISTRIBUTOR : User::ROLE_AREA_DISTRIBUTOR,
            'email' => uniqid().'@example.test', 'is_distributor_personnel' => false]);
        $class = $provincial ? ProvincialDistributor::class : AreaDistributor::class;
        $profile = $class::create(array_merge(['user_id' => $user->id, 'name' => $name, 'store_code' => 'CODE-'.$name,
            'business_name' => 'Store '.$name, 'business_type' => 'Corporation', 'contact_number' => '09123456789',
            'location_region' => 'Region V', 'status' => 'Active'], $attributes));
        foreach ($awards as $area) $profile->areas()->create(['area_name' => $area, 'project_type' => 'Regular']);
        return $profile;
    }

    private function draw($route, $parameters = [])
    {
        $this->app->forgetInstance('datatables.request');
        return $this->getJson(route($route.'.data').'?'.http_build_query($parameters + ['draw' => 7, 'start' => 0, 'length' => 10]));
    }

    /** @dataProvider directories */
    public function test_table_paginates_sorts_and_excludes_personnel_without_serializing_profiles($pd, $route)
    {
        for ($n = 1; $n <= 24; $n++) $this->profile($pd, sprintf('Partner %02d', $n));
        $personnel = $this->profile($pd, 'Personnel'); $personnel->userAds->forceFill(['is_distributor_personnel' => true])->save();
        $this->profile(!$pd, 'Other distributor type');
        $json = $this->draw($route, ['start' => 10, 'length' => 5, 'order' => [['column' => 2, 'dir' => 'desc']]])->assertOk()->json();
        $this->assertArrayNotHasKey('error', $json);
        $this->assertSame(7, $json['draw']); $this->assertSame(24, $json['recordsTotal']);
        $this->assertCount(5, $json['data']); $this->assertStringContainsString('PARTNER 14', $json['data'][0]['distributor']);
        $keys = array_keys($json['data'][0]); sort($keys);
        $this->assertSame(['actions', 'awards', 'business', 'code', 'contact', 'distributor', 'region', 'status'], $keys);
        $this->assertStringContainsString('data-modal-url=', $json['data'][0]['actions']);
        $this->assertStringNotContainsString('modal fade', json_encode($json['data']));
    }

    /** @dataProvider directories */
    public function test_table_shows_saved_award_names_instead_of_empty_location_badges($pd, $route)
    {
        $this->profile($pd, 'Award labels', [], ['North', 'South & East', "Negros Occidental \u{2014} Region VI (Western Visayas)", "Pe\u{00f1}ablanca"]);
        $json = $this->draw($route)->assertOk()->json();
        $this->assertStringContainsString('NORTH', $json['data'][0]['awards']);
        $this->assertStringContainsString('SOUTH &amp; EAST', $json['data'][0]['awards']);
        $this->assertStringContainsString("NEGROS OCCIDENTAL \u{2014} REGION VI (WESTERN VISAYAS)", $json['data'][0]['awards']);
        $this->assertStringContainsString("PE\u{00d1}ABLANCA", $json['data'][0]['awards']);
    }

    /** @dataProvider directories */
    public function test_filters_search_awards_and_return_correct_filtered_counts($pd, $route)
    {
        $first = $this->profile($pd, 'Alpha', ['status' => 'Inactive', 'location_region' => 'Region VII'], ['South']);
        $first->areas()->update(['project_type' => 'Project Rise']);
        $this->profile($pd, 'Beta');
        foreach ([['keyword' => 'Alpha'], ['search' => ['value' => 'Store Alpha']], ['status' => 'Inactive'], ['region' => 'Region VII'],
            ['project_type' => 'Project Rise'], ['area' => 'South'], ['keyword' => 'South', 'status' => 'Inactive', 'region' => 'Region VII']] as $filters) {
            $json = $this->draw($route, $filters)->assertOk()->json();
            $this->assertArrayNotHasKey('error', $json); $this->assertSame(2, $json['recordsTotal']);
            $this->assertSame(1, $json['recordsFiltered']); $this->assertCount(1, $json['data']);
            $this->assertStringContainsString('ALPHA', $json['data'][0]['distributor']);
        }
        $json = $this->draw($route, ['keyword' => 'Missing'])->json();
        $this->assertSame(0, $json['recordsFiltered']); $this->assertSame([], $json['data']);
    }

    /** @dataProvider directories */
    public function test_initial_page_does_not_fetch_or_render_distributor_forms_and_modal_loads_on_demand($pd, $route)
    {
        $profile = $this->profile($pd, 'Lazy partner');
        DB::enableQueryLog();
        $html = $this->get(route($route))->assertOk()->getContent();
        $queries = DB::getQueryLog(); DB::disableQueryLog();
        $this->assertStringContainsString('serverSide: true', $html);
        $this->assertStringNotContainsString('id="edit_area_distributor-', $html);
        $this->assertStringNotContainsString('id="manageAreaModal-', $html);
        foreach ($queries as $query) $this->assertNotRegExp('/select \* from ["`]?'.($pd ? 'provincial_distributors' : 'area_distributors').'["`]?/i', $query['query']);
        $this->get(route($route.'.modal', [$profile->id, 'edit']))->assertOk()->assertSee('Edit Partner Information')->assertSee('Lazy partner');
        $this->get(route($route.'.modal', [$profile->id, 'areas']))->assertOk()->assertSee('Manage Awarded Areas')->assertSee('North');
        $this->get(route($route.'.modal', [$profile->id, 'invalid']))->assertStatus(404);
    }

    public function test_pd_viewer_and_personnel_only_see_matching_awards_and_cannot_load_management_forms()
    {
        $pd = $this->profile(true, 'Owner', [], ['North']);
        $ad = $this->profile(false, 'Visible', [], ['North', 'Private territory']);
        $this->profile(false, 'Foreign', [], ['South']);
        foreach ([false, true] as $personnel) {
            $viewer = $pd->userAds;
            if ($personnel) {
                $viewer = new User(['name' => 'Staff', 'role' => User::ROLE_PROVINCIAL_DISTRIBUTOR]);
                $viewer->forceFill(['is_distributor_personnel' => true, 'assigned_distributor_user_id' => $pd->user_id])->save();
            }
            $this->actingAs($viewer);
            $json = $this->draw('ads')->assertOk()->json();
            $this->assertSame(1, $json['recordsTotal']); $this->assertCount(1, $json['data']);
            $this->assertStringContainsString('VISIBLE', $json['data'][0]['distributor']);
            $this->assertStringNotContainsString('PRIVATE TERRITORY', $json['data'][0]['awards']);
            $this->assertStringNotContainsString('ad-load-modal', json_encode($json['data']));
            $this->assertSame([], $this->draw('ads', ['keyword' => 'Private territory'])->json()['data']);
            $this->getJson(route('ads.modal', [$ad->id, 'edit']))->assertStatus(403);
            $this->getJson(route('ads.modal', [$ad->id, 'areas']))->assertStatus(403);
        }
        $pd->areas()->delete(); $this->actingAs($pd->userAds);
        $this->assertSame([], $this->draw('ads')->json()['data']);
    }

    public function test_ajax_routes_use_each_modules_existing_access_permissions()
    {
        $viewer = (new User(['role' => 'Admin']))->forceFill(['id' => 999, 'access_permissions' => json_encode([
            'distributors' => ['records' => ['view'], 'provincial' => []],
        ])]);
        $this->actingAs($viewer);
        $this->draw('ads')->assertOk(); $this->draw('pds')->assertStatus(403);
        $this->getJson(route('ads.modal', [1, 'edit']))->assertStatus(403);
        $this->getJson(route('pds.modal', [1, 'areas']))->assertStatus(403);
    }

    public function test_table_escapes_user_content_and_caps_all_rows_requests()
    {
        $this->profile(false, '<script>alert(1)</script>');
        for ($n = 0; $n < 103; $n++) $this->profile(false, 'Partner '.$n);
        $json = $this->draw('ads', ['length' => -1])->assertOk()->json();
        $this->assertCount(1, $json['data']); // Invalid/all lengths are bounded, not unlimited.
        $this->assertStringNotContainsString('<script>', json_encode($json['data']));
        $this->assertCount(100, $this->draw('ads', ['length' => 99999])->json()['data']);
    }
}
