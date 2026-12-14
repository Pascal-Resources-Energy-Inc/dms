<?php

namespace Tests\Feature;

use App\Http\Controllers\CustomerController;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class DistributorCustomersTest extends TestCase
{
    private $viewRoot;

    protected function setUp()
    {
        parent::setUp();
        config(['audit.enabled' => false, 'database.default' => 'customer_scope_test',
            'app.key' => 'base64:' . base64_encode(str_repeat('t', 32)), 'session.driver' => 'array']);
        foreach (['customer_scope_test', 'admin_crms', 'admin_crms2'] as $connection) {
            config(['database.connections.' . $connection => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
            DB::purge($connection);
            $db = DB::connection($connection);
            $db->statement('CREATE TABLE clients (id INTEGER PRIMARY KEY, user_id INTEGER, name TEXT, area TEXT,
                client_reference TEXT, email_address TEXT, number TEXT, facebook TEXT, address TEXT,
                location_region TEXT, location_province TEXT, location_city TEXT, location_barangay TEXT,
                postal_code TEXT, street_address TEXT, spo TEXT, center TEXT, status TEXT, serial_number INTEGER,
                latitude NUMERIC, longitude NUMERIC, created_at TEXT, updated_at TEXT)');
            $db->statement('CREATE TABLE stoves (id INTEGER PRIMARY KEY, serial_number TEXT, client_id INTEGER, remarks TEXT, updated_at TEXT)');
            $db->statement('CREATE TABLE transaction_details (id INTEGER PRIMARY KEY, client_id INTEGER, user_id INTEGER,
                item TEXT, qty NUMERIC, price NUMERIC, points_client NUMERIC, created_at TEXT, deleted_at TEXT)');
            $db->table('clients')->insert([
                ['id' => 1, 'user_id' => 51, 'name' => 'Matched ' . $connection, 'area' => ' north ', 'client_reference' => 'PRC00001', 'status' => 'Active'],
                ['id' => 2, 'user_id' => 52, 'name' => 'Outside ' . $connection, 'area' => 'South', 'client_reference' => 'PRC00002', 'status' => 'Active'],
                ['id' => 3, 'user_id' => 53, 'name' => 'Disengaged ' . $connection, 'area' => 'Old area', 'client_reference' => 'PRC00003', 'status' => 'Inactive'],
                ['id' => 4, 'user_id' => 54, 'name' => 'Unassigned ' . $connection, 'area' => null, 'client_reference' => 'PRC00004', 'status' => 'Inactive'],
            ]);
            $db->table('transaction_details')->insert([
                ['id' => 1, 'client_id' => 1, 'user_id' => 500, 'item' => 'Matched purchase', 'points_client' => 5],
                // Another customer ID collides with the matched customer's user ID.
                ['id' => 2, 'client_id' => 51, 'user_id' => 51, 'item' => 'Unrelated purchase', 'points_client' => 900],
            ]);
        }
        DB::statement('CREATE TABLE users (id INTEGER PRIMARY KEY, role TEXT, name TEXT, first_name TEXT,
            middle_name TEXT, last_name TEXT, email TEXT, password TEXT, birthdate TEXT, age INTEGER,
            created_at TEXT, updated_at TEXT)');
        DB::statement('CREATE TABLE centers (id INTEGER PRIMARY KEY, name TEXT)');
        DB::statement('CREATE TABLE area_distributors (id INTEGER PRIMARY KEY, user_id INTEGER)');
        DB::statement('CREATE TABLE provincial_distributors (id INTEGER PRIMARY KEY, user_id INTEGER, deleted_at TEXT)');
        DB::statement('CREATE TABLE ad_areas (id INTEGER PRIMARY KEY, ad_id INTEGER, area_name TEXT, deleted_at TEXT)');
        DB::statement('CREATE TABLE provincial_distributor_areas (id INTEGER PRIMARY KEY, provincial_distributor_id INTEGER, area_name TEXT, deleted_at TEXT)');
        DB::table('users')->insert(['id' => 51, 'role' => 'Client', 'first_name' => 'Matched', 'last_name' => 'Customer', 'email' => 'existing@example.test']);
        DB::table('stoves')->insert([
            ['id' => 1, 'serial_number' => 'AVAILABLE', 'client_id' => null],
            ['id' => 2, 'serial_number' => 'TAKEN', 'client_id' => 2],
        ]);

        $this->viewRoot = storage_path('framework/testing/distributor-customers-' . uniqid());
        File::makeDirectory($this->viewRoot . '/layouts', 0755, true);
        File::put($this->viewRoot . '/layouts/header.blade.php', '<!doctype html><html><head><meta name="viewport" content="width=device-width, initial-scale=1">@yield("css")</head><body>@yield("content")@yield("javascript")</body></html>');
        app('view')->getFinder()->prependLocation($this->viewRoot);
        app('events')->forget('composing: layouts.header');
    }

    protected function tearDown()
    {
        if ($this->viewRoot) File::deleteDirectory($this->viewRoot);
        parent::tearDown();
    }

    public function roles()
    {
        return [['Provincial Distributor'], ['Area Distributor']];
    }

    private function distributor($role)
    {
        DB::table('users')->insert(['id' => 100, 'role' => $role, 'name' => 'Distributor']);
        // Same profile ID in both tables, with deliberately different assignments.
        DB::table('area_distributors')->insert(['id' => 10, 'user_id' => 100]);
        DB::table('provincial_distributors')->insert(['id' => 10, 'user_id' => 100]);
        foreach (['ad_areas' => 'ad_id', 'provincial_distributor_areas' => 'provincial_distributor_id'] as $table => $foreignKey) {
            $correct = ($role === 'Area Distributor') === ($table === 'ad_areas');
            DB::table($table)->insert([
                ['id' => 1, $foreignKey => 10, 'area_name' => $correct ? 'North' : 'South', 'deleted_at' => null],
                ['id' => 2, $foreignKey => 10, 'area_name' => 'Old area', 'deleted_at' => '2026-01-01'],
            ]);
        }
        $this->actingAs(User::findOrFail(100));
    }

    /** @dataProvider roles */
    public function test_list_matches_only_active_awarded_areas_across_all_projects($role)
    {
        $this->distributor($role);
        $data = (new CustomerController)->myCustomers(Request::create('/my-customers'))->getData();
        $this->assertSame(3, $data['totalCustomers']);
        $this->assertSame(['North'], $data['customerAreaNames']);
        $this->assertSame(3, $data['activeCustomers']);
        $this->assertSame(0, $data['inactiveCustomers']);
        foreach (['Regular', 'admin_crms', 'admin_crms2'] as $tab) {
            $page = $this->directoryData($tab);
            $this->assertSame(1, $page['recordsTotal']);
            $this->assertCount(1, $page['data']);
            $this->assertSame('5', strip_tags($page['data'][0]['points']));
            $this->assertContains('MATCHED', $page['data'][0]['customer']);
            $this->assertNotContains('OUTSIDE', json_encode($page));
        }
        $response = $this->get('/my-customers')->assertOk();
        $response->assertSee('Project Rise')->assertSee('Project Genesis')->assertSee('Add Customer')
            ->assertDontSee('MATCHED CUSTOMER_SCOPE_TEST')->assertDontSee('OUTSIDE CUSTOMER_SCOPE_TEST')
            ->assertDontSee('DISENGAGED')->assertDontSee('UNASSIGNED')->assertSee('name="area"');
        $this->get('/customers')->assertOk()->assertDontSee('OUTSIDE CUSTOMER_SCOPE_TEST');
    }

    /** @dataProvider roles */
    public function test_local_customer_actions_cannot_escape_awarded_areas($role)
    {
        $this->distributor($role);
        $this->get('/view-client/2')->assertStatus(403);
        $this->post('/customer/update/2', $this->payload())->assertStatus(403);
        $this->post('/change-avatar/2')->assertStatus(403);
        $this->post('/valid-id/2')->assertStatus(403);
        $this->post('/submit-contract/2')->assertStatus(403);
        $this->get('/signature/2')->assertStatus(403);
        $this->assertSame('Outside customer_scope_test', DB::table('clients')->where('id', 2)->value('name'));
    }

    /** @dataProvider roles */
    public function test_project_profile_and_transactions_are_scoped($role)
    {
        $this->distributor($role);
        $this->get('/admin-crm-customer/admin_crms/2')->assertStatus(404);
        $this->get('/admin-crm-customer/admin_crms/3')->assertStatus(404);
        $data = (new CustomerController)->viewAdminCrmCustomer(Request::create('/'), 'admin_crms', 1)->getData();
        $this->assertCount(1, $data['transactions']);
        $this->assertSame('Matched purchase', $data['transactions']->first()->item);
        $this->assertTrue($data['isRemoteCustomer']);
        $this->get('/admin-crm-customer/admin_crms/1')->assertOk()->assertSee('Matched purchase')->assertDontSee('Unrelated purchase')->assertDontSee('Edit Customer');
    }

    public function test_project_without_area_column_is_excluded()
    {
        $this->distributor('Provincial Distributor');
        DB::connection('admin_crms2')->statement('DROP TABLE clients');
        DB::connection('admin_crms2')->statement('CREATE TABLE clients (id INTEGER PRIMARY KEY, name TEXT)');
        DB::connection('admin_crms2')->table('clients')->insert(['id' => 1, 'name' => 'No area']);
        $data = (new CustomerController)->myCustomers(Request::create('/'))->getData();
        $this->assertSame(0, $data['customerSourceCounts']['admin_crms2']);
        $this->assertSame(2, $data['totalCustomers']);
        $this->get('/admin-crm-customer/admin_crms2/1')->assertStatus(403);
    }

    /** @dataProvider roles */
    public function test_no_profile_or_active_awards_returns_no_customers($role)
    {
        DB::table('users')->insert(['id' => 100, 'role' => $role]);
        $this->actingAs(User::findOrFail(100));
        $this->get('/my-customers')->assertOk()->assertSee('No active awarded areas')->assertDontSee('Add Customer')->assertDontSee('MATCHED');
    }

    private function payload(array $overrides = [])
    {
        return array_merge(['first_name' => 'New', 'last_name' => 'Customer', 'email_address' => 'new@example.test',
            'phone_number' => '09123456789', 'number' => '09123456789', 'area' => 'North', 'status' => 'Active'], $overrides);
    }

    /** @dataProvider roles */
    public function test_create_and_update_customer_in_own_area($role)
    {
        $this->distributor($role);
        $this->post('/new-customer', $this->payload())->assertRedirect('/view-client/5');
        $customer = DB::table('clients')->where('id', 5)->first();
        $this->assertSame('North', $customer->area);
        $this->assertSame('New Customer', $customer->name);
        $this->assertSame('Client', DB::table('users')->where('id', $customer->user_id)->value('role'));
        $this->post('/customer/update/5', $this->payload(['first_name' => 'Updated', 'status' => 'Inactive', 'serial_number' => 1]))->assertSessionHasNoErrors();
        $this->assertSame('Updated Customer', DB::table('clients')->where('id', 5)->value('name'));
        $this->assertSame('Inactive', DB::table('clients')->where('id', 5)->value('status'));
        $this->assertEquals(5, DB::table('stoves')->where('id', 1)->value('client_id'));
        $this->get('/view-client/5')->assertOk()->assertSee('Updated')->assertSee('North');
    }

    /** @dataProvider roles */
    public function test_invalid_area_or_assigned_serial_is_rejected_before_writes($role)
    {
        $this->distributor($role);
        $this->post('/new-customer', $this->payload(['area' => 'South']))->assertSessionHasErrors('area');
        $this->post('/new-customer', $this->payload(['area' => 'Old area']))->assertSessionHasErrors('area');
        $this->post('/new-customer', $this->payload(['serial_number' => 2]))->assertSessionHasErrors('serial_number');
        $this->post('/customer/update/1', $this->payload(['area' => 'South']))->assertSessionHasErrors('area');
        $this->assertSame(4, DB::table('clients')->count());
        $this->assertSame(2, DB::table('users')->count());
        $this->assertSame(' north ', DB::table('clients')->where('id', 1)->value('area'));
    }

    public function test_route_requires_distributor_authentication()
    {
        $this->get('/my-customers')->assertRedirect('/login');
        $this->actingAs(new User(['id' => 200, 'role' => 'Dealer']));
        $this->get('/my-customers')->assertStatus(403);
    }

    private function adminDirectoryWithQueryCounts()
    {
        $connections = ['customer_scope_test', 'admin_crms', 'admin_crms2'];
        foreach ($connections as $name) { DB::connection($name)->flushQueryLog(); DB::connection($name)->enableQueryLog(); }
        $data = (new CustomerController)->index(Request::create('/customers'))->getData();
        $counts = [];
        foreach ($connections as $name) {
            $queries = DB::connection($name)->getQueryLog();
            $counts[$name] = count($queries);
            foreach ($queries as $query) {
                $this->assertNotRegExp('/select \* from ["`]?transaction_details["`]?/i', $query['query'],
                    'The directory must aggregate points without loading every purchase record.');
            }
            DB::connection($name)->disableQueryLog();
        }
        return [$data, $counts];
    }

    public function test_admin_directory_query_count_stays_constant_as_each_customer_source_grows()
    {
        $this->actingAs((new User(['role' => 'Admin', 'name' => 'Admin']))->forceFill(['id' => 999]));
        DB::table('clients')->where('id', 1)->update(['serial_number' => 1]);
        list($before, $beforeCounts) = $this->adminDirectoryWithQueryCounts();
        $this->assertSame(12, $before['totalCustomers']);
        foreach (['customer_scope_test', 'admin_crms', 'admin_crms2'] as $connection) {
            $customers = []; $purchases = [];
            for ($id = 10; $id < 90; $id++) {
                $customers[] = ['id' => $id, 'user_id' => $id + 1000, 'name' => 'Sample '.$id, 'status' => 'Active',
                    'area' => 'North', 'client_reference' => 'SAMPLE-'.$id];
                $purchases[] = ['id' => $id, 'client_id' => $id, 'user_id' => $id + 1000, 'points_client' => 2.5];
            }
            DB::connection($connection)->table('clients')->insert($customers);
            DB::connection($connection)->table('transaction_details')->insert($purchases);
        }
        list($after, $afterCounts) = $this->adminDirectoryWithQueryCounts();
        $this->assertSame(252, $after['totalCustomers']);
        $this->assertSame($beforeCounts, $afterCounts, 'Adding customers must not add per-customer schema or points queries.');
        foreach ($afterCounts as $count) $this->assertLessThan(20, $count);
        $regular = $this->directoryData('Regular', ['search' => ['value' => 'PRC00001']]);
        $this->assertSame('AVAILABLE', $regular['data'][0]['serial']);
        $rise = $this->directoryData('admin_crms', ['search' => ['value' => 'SAMPLE-10']]);
        $this->assertSame('3', strip_tags($rise['data'][0]['points']));
        $this->get('/customers')->assertOk()->assertSee('Project Rise')->assertSee('Project Genesis');
    }

    public function test_grouped_points_keep_existing_local_rules_and_exclude_deleted_project_purchases()
    {
        $this->actingAs((new User(['role' => 'Admin']))->forceFill(['id' => 999]));
        DB::table('transaction_details')->insert(['id' => 3, 'client_id' => 1, 'points_client' => 9, 'deleted_at' => '2026-01-01']);
        foreach (['admin_crms', 'admin_crms2'] as $name) {
            DB::connection($name)->table('transaction_details')->insert([
                ['id' => 3, 'client_id' => 1, 'points_client' => 2.5, 'deleted_at' => null],
                ['id' => 4, 'client_id' => 1, 'points_client' => 400, 'deleted_at' => '2026-01-01'],
            ]);
        }
        foreach (['Regular' => '14', 'admin_crms' => '8', 'admin_crms2' => '8'] as $tab => $points) {
            $page = $this->directoryData($tab, ['search' => ['value' => 'PRC00001']]);
            $this->assertCount(1, $page['data']);
            $this->assertSame($points, strip_tags($page['data'][0]['points']));
            $this->assertContains(($tab === 'Regular' ? 'view-client/' : 'admin-crm-customer/'.$tab.'/').'1', $page['data'][0]['action']);
            $empty = $this->directoryData($tab, ['search' => ['value' => 'PRC00004']]);
            $this->assertSame('0', strip_tags($empty['data'][0]['points']));
        }
    }

    public function projectPointsSchemas()
    {
        return [
            ['client_id', 'points_client', false], ['customer_id', 'customer_points', false],
            ['user_id', 'points', false], ['client_id', 'total_points', true],
        ];
    }

    /** @dataProvider projectPointsSchemas */
    public function test_points_support_project_customer_keys_column_names_and_customers_table($foreignKey, $pointsColumn, $alternateTable)
    {
        $this->actingAs((new User(['role' => 'Admin']))->forceFill(['id' => 999]));
        $db = DB::connection('admin_crms');
        $db->statement('DROP TABLE transaction_details');
        $db->statement('CREATE TABLE transaction_details (id INTEGER PRIMARY KEY, '.$foreignKey.' INTEGER, '.$pointsColumn.' NUMERIC, deleted_at TEXT)');
        if ($alternateTable) $db->statement('ALTER TABLE clients RENAME TO customers');
        $key = $foreignKey === 'user_id' ? 51 : 1;
        $otherKey = $foreignKey === 'user_id' ? 1 : 51;
        $db->table('transaction_details')->insert([
            ['id' => 1, $foreignKey => $key, $pointsColumn => 17.75, 'deleted_at' => null],
            ['id' => 2, $foreignKey => $otherKey, $pointsColumn => 900, 'deleted_at' => null],
            ['id' => 3, $foreignKey => $key, $pointsColumn => 400, 'deleted_at' => '2026-01-01'],
        ]);
        $page = $this->directoryData('admin_crms');
        $this->assertSame(4, $page['recordsTotal']);
        $this->assertSame('18', strip_tags($page['data'][0]['points']));
        $this->assertSame('0', strip_tags($page['data'][3]['points']));
        $other = $this->directoryData('admin_crms2');
        $this->assertSame('5', strip_tags($other['data'][0]['points']));
    }

    public function missingPointsSchemas() { return [['missing_table'], ['missing_points'], ['missing_key']]; }

    /** @dataProvider missingPointsSchemas */
    public function test_customer_lists_stay_available_when_a_project_has_no_supported_points_history($scenario)
    {
        $this->actingAs((new User(['role' => 'Admin']))->forceFill(['id' => 999]));
        $db = DB::connection('admin_crms');
        $db->statement('DROP TABLE transaction_details');
        if ($scenario === 'missing_points') $db->statement('CREATE TABLE transaction_details (id INTEGER PRIMARY KEY, client_id INTEGER)');
        if ($scenario === 'missing_key') $db->statement('CREATE TABLE transaction_details (id INTEGER PRIMARY KEY, points_client NUMERIC)');
        $page = $this->directoryData('admin_crms');
        $this->assertSame(4, $page['recordsTotal']);
        $this->assertEquals(['0', '0', '0', '0'], array_map(function ($row) { return strip_tags($row['points']); }, $page['data']));
        $data = (new CustomerController)->index(Request::create('/customers'))->getData();
        $this->assertSame(12, $data['totalCustomers']);
    }

    private function directoryData($tab, array $parameters = [])
    {
        $query = array_replace_recursive(['tab' => $tab, 'draw' => 1, 'start' => 0, 'length' => 10,
            'order' => [['column' => 0, 'dir' => 'asc']]], $parameters);
        return $this->getJson('/customers/data?'.http_build_query($query))->assertOk()->json();
    }

    public function customerProjects()
    {
        return [
            ['admin_crms', 'Rise', 22, 'admin_crms2', 'Genesis'],
            ['admin_crms2', 'Genesis', 33, 'admin_crms', 'Rise'],
        ];
    }

    /** @dataProvider customerProjects */
    public function test_project_tabs_read_counts_customers_points_and_profiles_from_their_own_database($source, $label, $points, $otherSource, $otherLabel)
    {
        $this->actingAs((new User(['role' => 'Admin']))->forceFill(['id' => 999]));
        foreach (['customer_scope_test' => ['Regular', 11], 'admin_crms' => ['Rise', 22], 'admin_crms2' => ['Genesis', 33]] as $connection => $values) {
            list($fixtureLabel, $fixturePoints) = $values;
            $db = DB::connection($connection);
            // The same IDs deliberately represent different customers in each database.
            $db->table('clients')->where('id', 1)->update(['name' => $fixtureLabel.' record', 'serial_number' => 1]);
            $db->table('transaction_details')->where('id', 1)->update(['item' => $fixtureLabel.' history', 'points_client' => $fixturePoints]);
            if ($connection === 'customer_scope_test') {
                $db->table('stoves')->where('id', 1)->update(['serial_number' => $fixtureLabel.'-SERIAL']);
            } else {
                $db->table('stoves')->insert(['id' => 1, 'serial_number' => $fixtureLabel.'-SERIAL']);
            }
        }
        DB::connection($source)->table('clients')->insert(['id' => 9, 'name' => $label.' extra customer',
            'client_reference' => strtoupper($label).'-EXTRA', 'area' => 'North', 'status' => 'Active']);

        $page = (new CustomerController)->index(Request::create('/customers'))->getData();
        $counts = ['Regular' => 4, 'admin_crms' => 4, 'admin_crms2' => 4];
        $counts[$source] = 5;
        $this->assertSame($counts, $page['customerSourceCounts']);
        $this->get('/customers')->assertOk()->assertSee('data-customer-tab="'.$source.'"');
        $customers = $this->directoryData($source, ['search' => ['value' => 'PRC00001']]);
        $this->assertSame(5, $customers['recordsTotal']);
        $this->assertSame(1, $customers['recordsFiltered']);
        $this->assertCount(1, $customers['data']);
        $this->assertContains(strtoupper($label).' RECORD', $customers['data'][0]['customer']);
        $this->assertSame($label.'-SERIAL', $customers['data'][0]['serial']);
        $this->assertSame((string) $points, strip_tags($customers['data'][0]['points']));
        $this->assertContains('/admin-crm-customer/'.$source.'/1', $customers['data'][0]['action']);
        $this->assertSame(0, $this->directoryData($source, ['search' => ['value' => $otherLabel.' record']])['recordsFiltered']);
        $this->assertSame(0, $this->directoryData($otherSource, ['search' => ['value' => $label.' record']])['recordsFiltered']);
        $profile = (new CustomerController)->viewAdminCrmCustomer(Request::create('/'), $source, 1)->getData();
        $this->assertSame($label.' record', $profile['customer']->name);
        $this->assertSame($label.'-SERIAL', $profile['customer']->serial_number);
        $this->assertSame([$label.' history'], $profile['transactions']->pluck('item')->all());
        $this->get('/admin-crm-customer/'.$source.'/1')->assertOk()->assertSee($label.' history')->assertDontSee($otherLabel.' history');
    }

    public function test_server_pagination_search_sort_and_project_switching_use_only_the_requested_source()
    {
        $this->actingAs((new User(['role' => 'Admin']))->forceFill(['id' => 999]));
        foreach (['customer_scope_test', 'admin_crms', 'admin_crms2'] as $name) {
            for ($id = 10; $id < 125; $id++) DB::connection($name)->table('clients')->insert([
                'id' => $id, 'name' => 'Paged '.$id, 'client_reference' => sprintf('PAGE-%03d', $id),
                'area' => 'North', 'status' => 'Active', 'number' => '09'.$id,
            ]);
        }
        foreach (['Regular', 'admin_crms', 'admin_crms2'] as $tab) {
            foreach (['customer_scope_test', 'admin_crms', 'admin_crms2'] as $connection) {
                DB::connection($connection)->flushQueryLog();
                DB::connection($connection)->enableQueryLog();
            }
            $page = $this->directoryData($tab, ['draw' => 9, 'start' => 10, 'length' => 25]);
            $this->assertSame(9, $page['draw']);
            $this->assertSame(119, $page['recordsTotal']);
            $this->assertSame(119, $page['recordsFiltered']);
            $this->assertCount(25, $page['data']);
            $this->assertSame('PAGE-020', strip_tags($page['data'][0]['reference']));
            $this->assertCount(11, $page['data'][0]);
            $this->assertArrayNotHasKey('customer_name', $page['data'][0]);
            $this->assertArrayNotHasKey('user_id', $page['data'][0]);
            foreach (['customer_scope_test', 'admin_crms', 'admin_crms2'] as $connection) {
                $queries = DB::connection($connection)->getQueryLog();
                if ($connection === ($tab === 'Regular' ? 'customer_scope_test' : $tab)) {
                    $this->assertTrue(collect($queries)->contains(function ($query) {
                        return preg_match('/limit 25 offset 10/i', $query['query']) === 1;
                    }), 'Only the requested page should be loaded from the database.');
                    $this->assertLessThan(12, count($queries));
                } else {
                    $this->assertCount(0, $queries, 'A project tab must not query other customer sources.');
                }
                DB::connection($connection)->disableQueryLog();
            }
        }
        $filtered = $this->directoryData('Regular', ['search' => ['value' => 'Paged 12'], 'order' => [['column' => 0, 'dir' => 'desc']]]);
        $this->assertSame(119, $filtered['recordsTotal']);
        $this->assertSame(6, $filtered['recordsFiltered']);
        $this->assertSame('PAGE-124', strip_tags($filtered['data'][0]['reference']));
        $empty = $this->directoryData('Regular', ['search' => ['value' => 'no-such-customer']]);
        $this->assertSame(0, $empty['recordsFiltered']);
        $this->assertSame([], $empty['data']);
        $this->assertCount(100, $this->directoryData('Regular', ['length' => 100000])['data']);
        $this->assertCount(10, $this->directoryData('Regular', ['length' => -1])['data']);
        $this->assertSame([], $this->directoryData('Regular', ['start' => 10000])['data']);
    }

    public function test_regular_status_tabs_work_and_other_roles_cannot_query_projects()
    {
        $this->actingAs((new User(['role' => 'Dealer']))->forceFill(['id' => 999]));
        $this->assertSame(4, $this->directoryData('All')['recordsTotal']);
        $this->assertSame(2, $this->directoryData('Active')['recordsTotal']);
        $inactive = $this->directoryData('Inactive');
        $this->assertSame(2, $inactive['recordsTotal']);
        foreach ($inactive['data'] as $row) $this->assertSame('Inactive', strip_tags($row['status']));
        $this->getJson('/customers/data?tab=admin_crms')->assertStatus(403);
        $this->getJson('/customers/data?tab=arbitrary_connection')->assertStatus(422);
        $this->get('/customers')->assertOk()->assertSee('All Customers')->assertDontSee('Project Rise');
    }

    /** @dataProvider roles */
    public function test_no_awards_or_missing_project_area_never_exposes_customers($role)
    {
        $this->distributor($role);
        DB::connection('admin_crms')->statement('ALTER TABLE clients RENAME TO old_clients');
        DB::connection('admin_crms')->statement('CREATE TABLE clients (id INTEGER PRIMARY KEY, name TEXT)');
        DB::connection('admin_crms')->table('clients')->insert(['id' => 1, 'name' => 'Hidden']);
        $this->assertSame([], $this->directoryData('admin_crms')['data']);
        DB::table($role === 'Area Distributor' ? 'ad_areas' : 'provincial_distributor_areas')->update(['deleted_at' => '2026-01-01']);
        // Clear the already resolved profile on the authenticated model.
        auth()->user()->unsetRelation('ad')->unsetRelation('provincialDistributor');
        foreach (['Regular', 'admin_crms', 'admin_crms2'] as $tab) $this->assertSame([], $this->directoryData($tab)['data']);
    }

    public function test_ajax_requires_authentication_and_the_existing_customer_view_permission()
    {
        $this->getJson('/customers/data')->assertStatus(401);
        $user = (new User(['role' => 'Admin']))->forceFill(['id' => 999,
            'access_permissions' => json_encode(['customers' => ['records' => ['edit']]])]);
        $this->actingAs($user)->getJson('/customers/data')->assertStatus(403);
        $user->access_permissions = json_encode(['customers' => ['records' => ['view']]]);
        $this->getJson('/customers/data')->assertOk();
    }

    public function test_masked_customer_names_and_html_safety_are_preserved_in_ajax_and_search()
    {
        DB::table('clients')->where('id', 1)->update(['name' => 'Secret Customer', 'email_address' => '<script>alert(1)</script>', 'area' => '<img src=x onerror=alert(1)>']);
        $mfi = (new User(['role' => 'MFI']))->forceFill(['id' => 999, 'can_access_customers' => 'on']);
        $this->actingAs($mfi);
        $page = $this->directoryData('All');
        $this->assertContains('S'.str_repeat("\u{2022}", 3).' C'.str_repeat("\u{2022}", 3), $page['data'][0]['customer']);
        $this->assertNotContains('Secret', json_encode($page));
        $this->assertNotContains('<script>', $page['data'][0]['email']);
        $this->assertContains('&lt;SCRIPT&gt;', $page['data'][0]['email']);
        $this->assertSame(0, $this->directoryData('All', ['search' => ['value' => 'Secret']])['recordsFiltered']);
        $this->assertSame(1, $this->directoryData('All', ['search' => ['value' => 'PRC00001']])['recordsFiltered']);
    }
}
