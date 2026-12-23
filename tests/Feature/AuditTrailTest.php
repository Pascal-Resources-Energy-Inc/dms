<?php

namespace Tests\Feature;

use App\AuditLog;
use App\Services\AuditTrail;
use App\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AuditTrailTest extends TestCase
{
    private $viewRoot;

    protected function setUp()
    {
        parent::setUp();
        config(['audit.enabled'=>true, 'audit.console'=>false, 'audit.drivers.database.connection'=>null,
            'app.key'=>'base64:'.base64_encode(str_repeat('t',32)), 'session.driver'=>'array', 'database.default'=>'audit_test',
            'database.connections.audit_test'=>['driver'=>'sqlite','database'=>':memory:','prefix'=>'']]);
        DB::statement('CREATE TABLE users (id INTEGER PRIMARY KEY, name TEXT, email TEXT, password TEXT, role TEXT,
            remember_token TEXT, access_permissions TEXT, created_at TEXT, updated_at TEXT)');
        require_once database_path('migrations/2026_12_18_000002_add_activity_fields_to_audits_table.php');
        (new \AddActivityFieldsToAuditsTable)->up();
        DB::table('users')->insert([
            ['id'=>1,'name'=>'Audit Administrator','email'=>'admin@example.test','password'=>bcrypt('test-account-password'),'role'=>'Admin'],
            ['id'=>2,'name'=>'Restricted Administrator','email'=>'restricted@example.test','password'=>bcrypt('test-account-password'),'role'=>'Admin'],
        ]);
        $this->actingAs(User::find(1));
        Route::middleware(['web','auth','module.access'])->get('/audit-test-module',function () { return response('<h1>Preview module</h1>'); })->name('users');
        Route::middleware(['web','auth','module.access'])->get('/audit-test-data',function () { return response()->json(['data'=>[]]); })->name('users.data');
        Route::middleware(['web','auth'])->get('/audit-test-profile',function () { return response('<h1>Profile</h1>'); })->name('audit-test.profile');
        $this->viewRoot=storage_path('framework/testing/audit-test-'.uniqid());
        File::makeDirectory($this->viewRoot.'/layouts',0755,true);
        File::put($this->viewRoot.'/layouts/header.blade.php','<!doctype html><html><head><meta name="viewport" content="width=device-width,initial-scale=1">@yield("css")</head><body>@yield("content")@yield("javascript")</body></html>');
        app('view')->getFinder()->prependLocation($this->viewRoot);
        app('events')->forget('composing: layouts.header');
    }

    protected function tearDown()
    {
        if ($this->viewRoot) File::deleteDirectory($this->viewRoot);
        parent::tearDown();
    }

    private function event(array $changes=[])
    {
        return DB::table('audits')->insertGetId($changes+[
            'user_type'=>User::class,'user_id'=>1,'event'=>'module_access','auditable_type'=>User::class,'auditable_id'=>1,
            'actor_name'=>'Audit Administrator','actor_role'=>'Admin','module_key'=>'users.accounts','module_name'=>'Users',
            'route_name'=>'users','http_method'=>'GET','response_status'=>200,'old_values'=>'[]','new_values'=>'[]',
            'url'=>'/users','ip_address'=>'127.0.0.1','created_at'=>'2026-12-18 10:00:00','updated_at'=>'2026-12-18 10:00:00',
        ]);
    }

    public function test_only_authorized_administrators_can_view_list_and_details()
    {
        $id=$this->event();
        foreach (['Admin','MFI','Cooperative','Area Distributor','Provincial Distributor','Dealer'] as $role) {
            $user=User::find(2); $user->role=$role;
            $user->access_permissions=json_encode(['users'=>['accounts'=>['view']]]);
            $this->actingAs($user)->getJson('/audit-trail/data')->assertStatus(403);
            $this->getJson('/audit-trail/'.$id)->assertStatus(403);
            if ($role!=='Admin') {
                $user->access_permissions=json_encode(['users'=>['audit_trail'=>['view']]]);
                $this->actingAs($user)->getJson('/audit-trail/data')->assertStatus(403);
            }
        }
        $user=User::find(2); $user->access_permissions=json_encode(['users'=>['audit_trail'=>['view']]]);
        $this->actingAs($user)->getJson('/audit-trail/data')->assertOk()->assertJson(['recordsFiltered'=>1]);
        $this->getJson('/audit-trail/'.$id)->assertOk();
        $this->get('/audit-trail')->assertOk()->assertSee('Audit Trail')->assertSee('serverSide:true')->assertSee('processing:true');
        $this->postJson('/audit-trail/'.$id,[])->assertStatus(405);
    }

    public function test_server_pagination_filters_counts_and_legacy_record_changes()
    {
        $first=$this->event(['event'=>'login','module_key'=>'authentication','module_name'=>'Authentication','created_at'=>'2026-12-17 09:00:00']);
        $this->event(['event'=>'login_failed','actor_name'=>'Other account','user_id'=>2]);
        $legacy=$this->event(['event'=>'updated','actor_name'=>null,'module_key'=>null,'module_name'=>null,
            'auditable_type'=>'App\\Product','auditable_id'=>42,'created_at'=>'2026-12-18 11:00:00']);
        $response=$this->getJson('/audit-trail/data?length=1&draw=3')->assertOk()->assertJson([
            'draw'=>3,'recordsTotal'=>3,'recordsFiltered'=>3,'stats'=>['total'=>3,'signins'=>1,'visits'=>0,'changes'=>1],
        ])->assertJsonCount(1,'data');
        $this->assertSame($legacy,$response->json('data.0.id'));
        $this->getJson('/audit-trail/data?length=1&start=2')->assertOk()->assertJson(['data'=>[['id'=>$first]]]);
        $this->getJson('/audit-trail/data?module=products.catalog')->assertOk()->assertJson(['recordsFiltered'=>1,'data'=>[['module'=>'Product Catalog','record'=>'Product #42']]]);
        $this->getJson('/audit-trail/data?from=2026-12-17&to=2026-12-17&event=login')->assertOk()->assertJson(['recordsFiltered'=>1]);
        $this->getJson('/audit-trail/data?actor=Other')->assertOk()->assertJson(['recordsFiltered'=>1]);
        $this->getJson('/audit-trail/data?actor=2')->assertOk()->assertJson(['recordsFiltered'=>1]);
        $this->getJson('/audit-trail/data?search[value]=42')->assertOk()->assertJson(['recordsFiltered'=>1]);
        $this->getJson('/audit-trail/data?event=deleted')->assertOk()->assertJson(['recordsFiltered'=>0,'stats'=>['total'=>0,'signins'=>0,'visits'=>0,'changes'=>0]])->assertJsonCount(0,'data');
        foreach (['length=-1','length=1000','start=-1','event=bad','module=bad','from=bad','from=2026-12-18&to=2026-12-17','search[value][]=bad'] as $query)
            $this->getJson('/audit-trail/data?'.$query)->assertStatus(422);
    }

    public function test_detail_redacts_sensitive_fields_recursively_and_never_returns_query_tokens()
    {
        $id=$this->event(['event'=>'updated','old_values'=>json_encode(['password'=>'old-password','name'=>'Before']),
            'new_values'=>json_encode(['password'=>'secret-password','name'=>'After','settings'=>['api_token'=>'token-value','nested'=>['otp_code'=>'otp-value']]]),
            'url'=>'https://example.test/users?token=secret-url-token']);
        $response=$this->getJson('/audit-trail/'.$id)->assertOk()->assertJson(['path'=>'/users']);
        $data=$response->json(); $changes=collect($data['changes'])->keyBy('field');
        $this->assertSame('[Redacted]',$changes['password']['before']);
        $this->assertSame('[Redacted]',$changes['password']['after']);
        $this->assertSame('[Redacted]',$changes['settings']['after']['api_token']);
        $this->assertSame('[Redacted]',$changes['settings']['after']['nested']['otp_code']);
        $this->assertSame('After',$changes['name']['after']);
        foreach (['old-password','secret-password','token-value','otp-value','secret-url-token'] as $secret) $this->assertNotContains($secret,$response->getContent());
        $this->getJson('/audit-trail/9999')->assertStatus(404);
    }

    public function test_module_visits_denials_and_background_requests_are_recorded_correctly()
    {
        $this->get('/audit-test-module',['Accept'=>'text/html'])->assertOk();
        $this->assertSame(1,AuditLog::where('event','module_access')->count());
        $row=AuditLog::first();
        $this->assertSame('users.accounts',$row->module_key);
        $this->assertSame('Audit Administrator',$row->actor_name);
        $this->assertSame('/audit-test-module',$row->url);
        $this->getJson('/audit-test-module')->assertOk();
        $this->get('/audit-test-module',['Accept'=>'text/html','X-Requested-With'=>'XMLHttpRequest'])->assertOk();
        $this->get('/audit-test-data',['Accept'=>'text/html'])->assertOk();
        $this->getJson('/audit-trail/data')->assertOk();
        $this->getJson('/audit-trail/'.$row->id)->assertOk();
        $this->assertSame(1,AuditLog::count());
        $this->get('/audit-test-profile',['Accept'=>'text/html'])->assertOk();
        $this->assertSame(1,AuditLog::where('route_name','audit-test.profile')->where('module_key','data.records')->count());
        $user=User::find(2); $user->access_permissions=json_encode(['dashboard'=>['overview'=>['view']]]);
        $this->actingAs($user)->get('/audit-test-module',['Accept'=>'text/html'])->assertStatus(403);
        $this->assertSame(1,AuditLog::where('event','access_denied')->where('user_id',2)->where('response_status',403)->count());
    }

    public function test_actual_login_failure_success_role_rejection_and_logout_do_not_duplicate_events()
    {
        auth()->logout();
        DB::table('audits')->delete();
        $this->withHeaders(['User-Agent'=>'Audit test browser','REMOTE_ADDR'=>'127.0.0.1'])
            ->postJson('/login',['email'=>'admin@example.test','password'=>'wrong-secret'])->assertStatus(422);
        $this->assertSame(1,AuditLog::where('event','login_failed')->count());
        $this->assertNotContains('wrong-secret',json_encode(DB::table('audits')->get()));
        $this->postJson('/login',['email'=>'admin@example.test','password'=>'test-account-password','selected_role'=>'mfi'])->assertStatus(422);
        $this->assertSame(2,AuditLog::where('event','login_failed')->count());
        $this->assertSame(0,AuditLog::whereIn('event',['login','logout'])->count());
        $this->postJson('/login',['email'=>'admin@example.test','password'=>'test-account-password','selected_role'=>'admin'])->assertOk();
        $this->assertSame(1,AuditLog::where('event','login')->count());
        $this->assertSame(200,(int) AuditLog::where('event','login')->first()->response_status);
        $this->assertSame('Audit test browser',AuditLog::where('event','login')->first()->user_agent);
        $this->post('/logout')->assertRedirect('/');
        $this->assertSame(1,AuditLog::where('event','logout')->count());
        $this->assertNotContains('test-account-password',json_encode(DB::table('audits')->get()));
    }

    public function test_storage_failure_does_not_block_logging_in_or_opening_modules()
    {
        DB::statement('DROP TABLE audits');
        $this->get('/audit-test-module',['Accept'=>'text/html'])->assertOk();
        $this->getJson('/audit-trail/data')->assertStatus(503);
        auth()->logout();
        $this->postJson('/login',['email'=>'admin@example.test','password'=>'test-account-password','selected_role'=>'admin'])->assertOk();
    }

    public function test_migration_preserves_existing_audits_and_actor_snapshots_survive_account_changes()
    {
        $id=$this->event();
        (new \AddActivityFieldsToAuditsTable)->up();
        DB::table('users')->where('id',1)->update(['name'=>'Renamed administrator','role'=>'Cooperative']);
        $this->getJson('/audit-trail/'.$id)->assertOk()->assertJson(['actor'=>'Audit Administrator','role'=>'Admin']);
        $this->assertSame(1,AuditLog::count());
    }

    public function test_existing_model_audits_are_included_without_recording_credentials()
    {
        config(['audit.console'=>true]);
        User::observe(new \OwenIt\Auditing\AuditableObserver);
        $user=User::find(2);
        $user->name='Changed account'; $user->password=bcrypt('changed-password'); $user->save();
        $row=AuditLog::where('event','updated')->firstOrFail();
        $this->assertArrayNotHasKey('password',$row->new_values);
        $this->getJson('/audit-trail/'.$row->id)->assertOk()->assertJson(['record'=>'User #2','module'=>'Users']);
    }

    public function test_unknown_and_inactive_accounts_are_failures_and_do_not_log_a_successful_session()
    {
        auth()->logout(); DB::table('audits')->delete();
        $this->postJson('/login',['email'=>'unknown@example.test','password'=>'never-save-this'])->assertStatus(422);
        $this->assertNull(AuditLog::first()->user_id);
        DB::statement('CREATE TABLE provincial_distributors (id INTEGER PRIMARY KEY,user_id INTEGER,status TEXT,deleted_at TEXT)');
        DB::table('users')->where('id',1)->update(['role'=>'Provincial Distributor']);
        DB::table('provincial_distributors')->insert(['id'=>1,'user_id'=>1,'status'=>'Inactive']);
        $this->postJson('/login',['email'=>'admin@example.test','password'=>'test-account-password','selected_role'=>'provincial distributor'])->assertStatus(422);
        $this->assertSame(2,AuditLog::where('event','login_failed')->count());
        $this->assertSame(0,AuditLog::whereIn('event',['login','logout'])->count());
        $this->assertStringStartsWith('Account is inactive',AuditLog::orderBy('id','desc')->first()->new_values['reason']);
    }
}
