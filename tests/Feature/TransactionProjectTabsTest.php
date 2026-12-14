<?php

namespace Tests\Feature;

use App\Http\Controllers\TransactionController;
use App\Services\TransactionProjects;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class TransactionProjectTabsTest extends TestCase
{
    private $viewRoot;

    protected function setUp()
    {
        parent::setUp();
        config(['audit.enabled' => false, 'database.default' => 'transaction_projects_test',
            'app.key' => 'base64:'.base64_encode(str_repeat('p', 32)), 'session.driver' => 'array']);
        foreach (['transaction_projects_test' => 'Regular', 'admin_crms' => 'Rise', 'admin_crms2' => 'Genesis'] as $connection => $label) {
            config(['database.connections.'.$connection => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
            DB::purge($connection);
            $db = DB::connection($connection);
            $db->statement('CREATE TABLE users (id INTEGER PRIMARY KEY, name TEXT, role TEXT,
                access_permissions TEXT, remember_token TEXT, created_at TEXT, updated_at TEXT)');
            $db->statement('CREATE TABLE clients (id INTEGER PRIMARY KEY, name TEXT, center TEXT, serial_number INTEGER, status TEXT)');
            $db->statement('CREATE TABLE transaction_details (id INTEGER PRIMARY KEY, dealer_id INTEGER, client_id INTEGER,
                item TEXT, qty NUMERIC, price NUMERIC, date TEXT, points_dealer NUMERIC, points_client NUMERIC, deleted_at TEXT)');
            $db->table('users')->insert(['id' => 11, 'name' => $label.' seller', 'role' => 'Dealer']);
            $db->table('clients')->insert(['id' => 21, 'name' => $label.' customer', 'center' => 'North', 'serial_number' => 1, 'status' => 'Active']);
            $db->table('transaction_details')->insert([
                ['id' => 1, 'dealer_id' => 11, 'client_id' => 21, 'item' => $label.' refill', 'qty' => 2, 'price' => 10, 'date' => '2026-12-01', 'points_dealer' => 1, 'points_client' => 2, 'deleted_at' => null],
                ['id' => 2, 'dealer_id' => 11, 'client_id' => 21, 'item' => $label.' cylinder', 'qty' => 3, 'price' => 4, 'date' => '2026-12-02', 'points_dealer' => 5, 'points_client' => 6, 'deleted_at' => null],
                ['id' => 3, 'dealer_id' => 11, 'client_id' => 21, 'item' => $label.' deleted sale', 'qty' => 99, 'price' => 99, 'date' => '2026-12-03', 'points_dealer' => 9, 'points_client' => 9, 'deleted_at' => '2026-12-04'],
            ]);
        }
        DB::statement('CREATE TABLE items (id INTEGER PRIMARY KEY, item TEXT, deleted_at TEXT)');
        DB::statement('CREATE TABLE stoves (id INTEGER PRIMARY KEY, serial_number TEXT)');
        DB::statement('CREATE TABLE dealers (id INTEGER PRIMARY KEY, user_id INTEGER, name TEXT)');
        DB::table('stoves')->insert(['id' => 1, 'serial_number' => 'SN-001']);
        DB::table('dealers')->insert(['id' => 1, 'user_id' => 11, 'name' => 'Regular seller']);
        $this->viewRoot = storage_path('framework/testing/transaction-projects-'.uniqid());
        File::makeDirectory($this->viewRoot.'/layouts', 0755, true);
        File::put($this->viewRoot.'/layouts/header.blade.php', '<!doctype html><html><head>@yield("css")</head><body>@yield("content")@yield("javascript")</body></html>');
        app('view')->getFinder()->prependLocation($this->viewRoot);
        app('events')->forget('composing: layouts.header');
        $this->actingAs((new User(['role' => 'Admin', 'name' => 'Admin']))->forceFill(['id' => 999, 'can_delete' => 'on']));
    }

    protected function tearDown()
    {
        if ($this->viewRoot) File::deleteDirectory($this->viewRoot);
        parent::tearDown();
    }

    public function projects()
    {
        return [['Project Rise', 'admin_crms', 'Rise'], ['Project Genesis', 'admin_crms2', 'Genesis']];
    }

    private function requestFor($project, array $params = [])
    {
        $request = Request::create('/transactions', 'GET', $params + ['project' => $project]);
        $request->setUserResolver(function () { return auth()->user(); });
        return $request;
    }

    private function pageData($project, array $params = [])
    {
        return $this->getJson('/transactions/data?'.http_build_query($params + ['project' => $project, 'draw' => 1, 'length' => 10]))->assertOk()->json();
    }

    public function test_regular_retains_local_records_customer_names_and_existing_actions()
    {
        $data = (new TransactionController)->index($this->requestFor('Regular'))->getData();
        $this->assertCount(3, $data['transactions']);
        $this->assertSame('Regular seller', $data['transactions'][0]->dealer->name);
        $this->assertSame('Regular customer', $data['transactions'][0]->customer->name);
        $this->assertSame([3, 2, 2], array_column($data['projectTabs'], 'count'));
        $this->get('/transactions')->assertOk()->assertSee('REGULAR REFILL')->assertSee('REGULAR CYLINDER')
            ->assertSee('Project Rise')->assertSee('Project Genesis')->assertSee('id="selectAll"')
            ->assertSee('id="addTransactionModalAdmin"');
    }

    /** @dataProvider projects */
    public function test_project_tabs_load_only_their_database_and_correct_totals($project, $connection, $label)
    {
        $data = (new TransactionController)->index($this->requestFor($project))->getData();
        $this->assertSame($project, $data['selectedProject']);
        $this->assertCount(0, $data['transactions'], 'Project transactions must be paged, not all rendered into the page.');
        $this->assertSame(['total' => 2, 'sales' => 32.0, 'qty' => 5.0, 'points' => 14.0], $data['transactionSummary']);
        $response = $this->get('/transactions?'.http_build_query(['project' => $project]))->assertOk();
        $response->assertSee($project.' customer transactions.')->assertSee('aria-current="page"')
            ->assertDontSee('id="selectAll"')->assertDontSee('id="addTransactionModalAdmin"');
        $rows = $this->pageData($project, ['order' => [['column' => 0, 'dir' => 'asc']]]);
        $this->assertSame(2, $rows['recordsTotal']);
        $this->assertSame(2, $rows['recordsFiltered']);
        $this->assertSame($label.' seller', $rows['data'][0][2]['display']);
        $this->assertSame($label.' customer', $rows['data'][0][3]['display']);
        $this->assertSame(strtoupper($label).' REFILL', $rows['data'][0][4]['display']);
        $this->assertSame(20, $rows['data'][0][6]['sort']);
        $this->assertNotContains('deleted sale', json_encode($rows));
        $this->assertNotContains('Regular seller', json_encode($rows));
    }

    /** @dataProvider projects */
    public function test_server_pagination_search_sort_and_export_follow_the_selected_project($project, $connection, $label)
    {
        for ($id = 10; $id < 125; $id++) DB::connection($connection)->table('transaction_details')->insert([
            'id' => $id, 'dealer_id' => 11, 'client_id' => 21, 'item' => 'Batch '.$id, 'qty' => 1, 'price' => $id, 'date' => '2026-12-10',
        ]);
        $db = DB::connection($connection); $db->flushQueryLog(); $db->enableQueryLog();
        $page = $this->pageData($project, ['draw' => 8, 'start' => 10, 'length' => 25, 'order' => [['column' => 0, 'dir' => 'asc']]]);
        $this->assertSame(8, $page['draw']);
        $this->assertSame(117, $page['recordsTotal']);
        $this->assertCount(25, $page['data']);
        $this->assertSame(18, $page['data'][0][0]['sort']);
        $this->assertTrue(collect($db->getQueryLog())->contains(function ($query) { return stripos($query['query'], 'limit 25 offset 10') !== false; }));
        $db->disableQueryLog();
        $filtered = $this->pageData($project, ['search' => ['value' => 'Batch 12'], 'order' => [['column' => 6, 'dir' => 'desc']]]);
        $this->assertSame(6, $filtered['recordsFiltered']);
        $this->assertSame(124, $filtered['data'][0][0]['sort']);
        $this->assertCount(100, $this->pageData($project, ['length' => 10000])['data']);
        $this->assertCount(10, $this->pageData($project, ['length' => -1])['data']);
        $this->assertSame([], $this->pageData($project, ['search' => ['value' => 'not-a-transaction']])['data']);
        $response = $this->get('/transactions/export?'.http_build_query(['project' => $project, 'search' => ['value' => 'Batch 12'], 'order' => [['column' => 6, 'dir' => 'asc']]]))->assertOk();
        ob_start();
        try { $response->baseResponse->sendContent(); $csv = ob_get_contents(); } finally { ob_end_clean(); }
        $this->assertSame(7, count(array_filter(explode("\n", $csv))));
        $lines = array_values(array_filter(explode("\n", $csv)));
        $this->assertSame('12', str_getcsv($lines[1])[0]);
        $this->assertSame('124', str_getcsv($lines[6])[0]);
        $this->assertContains('Batch 124', str_ireplace('BATCH', 'Batch', $csv));
        $this->assertContains($label.' seller', $csv);
        $this->assertNotContains('Regular seller', $csv);
    }

    public function test_empty_project_missing_relations_and_html_are_handled()
    {
        DB::connection('admin_crms2')->table('transaction_details')->delete();
        $this->assertSame([], $this->pageData('Project Genesis')['data']);
        DB::connection('admin_crms')->table('transaction_details')->insert(['id' => 8, 'dealer_id' => 999, 'client_id' => 999, 'item' => '<script>x</script>', 'qty' => 1, 'price' => 0]);
        $page = $this->pageData('Project Rise', ['search' => ['value' => '<script>']]);
        $this->assertSame(1, $page['recordsFiltered']);
        $this->assertSame('—', $page['data'][0][2]['display']);
        $this->assertSame('—', $page['data'][0][3]['display']);
        $this->assertSame('&lt;SCRIPT&gt;X&lt;/SCRIPT&gt;', $page['data'][0][4]['display']);
    }

    public function test_project_access_and_ajax_export_permissions_cannot_be_bypassed()
    {
        $this->get('/transactions?project=Unknown')->assertStatus(422);
        $this->actingAs((new User(['role' => 'Dealer']))->forceFill(['id' => 11]));
        $this->get('/transactions')->assertOk()->assertSee('REGULAR REFILL')->assertDontSee('aria-label="Transaction projects"');
        foreach (['/transactions', '/transactions/data', '/transactions/export'] as $path) $this->getJson($path.'?project=Project%20Rise')->assertStatus(403);
        $user = (new User(['role' => 'Admin']))->forceFill(['id' => 999, 'access_permissions' => json_encode(['transactions' => ['sales' => []]])]);
        $this->actingAs($user);
        foreach (['/transactions/data', '/transactions/export'] as $path) $this->getJson($path.'?project=Project%20Rise')->assertStatus(403);
        $user->access_permissions = json_encode(['transactions' => ['sales' => ['view']]]);
        $this->getJson('/transactions/data?project=Project%20Rise')->assertOk();
        auth()->logout();
        $this->getJson('/transactions/data?project=Project%20Rise')->assertStatus(401);
    }

    public function test_alternate_crm_columns_keep_amounts_customer_names_and_points()
    {
        $db = DB::connection('admin_crms');
        $db->statement('DROP TABLE transaction_details');
        $db->statement('CREATE TABLE transaction_details (id INTEGER PRIMARY KEY, user_id INTEGER, customer_id INTEGER,
            product_name TEXT, quantity NUMERIC, total_amount NUMERIC, dealer_points NUMERIC, customer_points NUMERIC, created_at TEXT)');
        $db->statement('ALTER TABLE clients RENAME TO customers');
        $db->table('transaction_details')->insert(['id' => 1, 'user_id' => 11, 'customer_id' => 21, 'product_name' => 'Alternate item',
            'quantity' => 4, 'total_amount' => 90, 'dealer_points' => 3, 'customer_points' => 2, 'created_at' => '2026-12-01']);
        $page = $this->pageData('Project Rise');
        $this->assertSame('Rise customer', $page['data'][0][3]['display']);
        $this->assertSame(90, $page['data'][0][6]['sort']);
        $this->assertSame(3, $page['data'][0][7]['sort']);
        $this->assertSame(2, $page['data'][0][8]['sort']);
    }
}
