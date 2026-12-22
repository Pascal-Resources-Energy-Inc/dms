<?php

namespace Tests\Feature;

use App\Cooperative;
use App\Services\OrganizationDirectory;
use App\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class CooperativeTest extends TestCase
{
    private $viewRoot;

    protected function setUp()
    {
        parent::setUp();
        config(['app.key' => 'base64:'.base64_encode(str_repeat('t', 32)), 'audit.enabled' => false,
            'session.driver' => 'array', 'database.default' => 'cooperative_test',
            'database.connections.cooperative_test' => ['driver'=>'sqlite','database'=>':memory:','prefix'=>'']]);
        DB::statement('CREATE TABLE users (id INTEGER PRIMARY KEY, name TEXT, first_name TEXT, middle_name TEXT, last_name TEXT,
            email TEXT, password TEXT, address TEXT, role TEXT, mfi_type TEXT, territory TEXT, designation TEXT, department TEXT,
            employee_number TEXT, warehouse TEXT, type TEXT, project_tag TEXT, delivery_address TEXT, birthdate TEXT, age TEXT,
            mothers_name TEXT, approval_types TEXT, is_distributor_personnel INTEGER DEFAULT 0, assigned_distributor_user_id INTEGER,
            can_add TEXT, can_edit TEXT, access_permissions TEXT, created_at TEXT, updated_at TEXT)');
        DB::statement('CREATE TABLE centers (id INTEGER PRIMARY KEY, name TEXT, mfi TEXT NOT NULL, deleted_at TEXT)');
        DB::statement('CREATE TABLE mfis (id INTEGER PRIMARY KEY, name TEXT, show_customer_full_name INTEGER DEFAULT 0, created_at TEXT, updated_at TEXT)');
        DB::statement('CREATE TABLE dealers (id INTEGER PRIMARY KEY, user_id INTEGER, address TEXT, status TEXT)');
        DB::statement('CREATE TABLE clients (id INTEGER PRIMARY KEY, user_id INTEGER, address TEXT, status TEXT)');
        require_once database_path('migrations/2026_12_18_000001_create_cooperatives_table.php');
        (new \CreateCooperativesTable)->up();
        DB::table('mfis')->insert(['id'=>1,'name'=>'SEDP','show_customer_full_name'=>0]);
        DB::table('centers')->insert([
            ['id'=>1,'name'=>'North Center','mfi'=>'','deleted_at'=>null],
            ['id'=>2,'name'=>'South Center','mfi'=>'','deleted_at'=>null],
            ['id'=>3,'name'=>'MFI Center','mfi'=>'SEDP','deleted_at'=>null],
            ['id'=>4,'name'=>'Archived Center','mfi'=>'','deleted_at'=>'2026-01-01'],
        ]);
        $admin = new User(['name'=>'Preview Admin','role'=>'Admin']); $admin->id=1;
        $this->actingAs($admin);
        $this->viewRoot=storage_path('framework/testing/cooperative-test-'.uniqid());
        File::makeDirectory($this->viewRoot.'/layouts',0755,true);
        File::put($this->viewRoot.'/layouts/header.blade.php', '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="stylesheet" href="/design/assets/css/styles.css">@yield("css")</head><body>@yield("content")<script src="/design/assets/libs/bootstrap/dist/js/bootstrap.bundle.min.js"></script>@yield("javascript")</body></html>');
        app('view')->getFinder()->prependLocation($this->viewRoot);
        app('events')->forget('composing: layouts.header');
    }

    protected function tearDown()
    {
        if ($this->viewRoot) File::deleteDirectory($this->viewRoot);
        parent::tearDown();
    }

    private function input(array $changes=[])
    {
        return array_replace(['name'=>'Sample Cooperative','show_customer_full_name'=>'0','sync_centers'=>1,'center_ids'=>[1,2]],$changes);
    }

    private function cooperative(array $changes=[])
    {
        return Cooperative::create($changes+['name'=>'SAMPLE COOPERATIVE','show_customer_full_name'=>false]);
    }

    public function test_create_assigns_centers_and_saves_customer_name_visibility_separately_from_mfis()
    {
        $this->post('/cooperatives',$this->input(['name'=>'  sample cooperative ','show_customer_full_name'=>'1']))
            ->assertRedirect(route('cooperatives.index'))->assertSessionHasNoErrors();
        $cooperative=Cooperative::firstOrFail();
        $this->assertSame('SAMPLE COOPERATIVE',$cooperative->name);
        $this->assertTrue($cooperative->show_customer_full_name);
        $this->assertSame(['SAMPLE COOPERATIVE','SAMPLE COOPERATIVE','SEDP'],DB::table('centers')->whereIn('id',[1,2,3])->orderBy('id')->pluck('mfi')->all());
        $this->assertSame(['SEDP'],DB::table('mfis')->pluck('name')->all());
        $this->assertSame(['SAMPLE COOPERATIVE','SEDP'],app(OrganizationDirectory::class)->names()->all());
        $response=$this->get('/cooperatives')->assertOk();
        $this->assertSame(2,$response->viewData('cooperatives')->first()->centers_count);
        $response->assertSee('2 center(s)')->assertSee('Visible');
    }

    public function test_validation_rejects_invalid_fields_and_center_assignments_without_partial_writes()
    {
        foreach ([['name'=>''],['name'=>['bad']],['name'=>str_repeat('A',101)],['show_customer_full_name'=>null],
            ['show_customer_full_name'=>'yes'],['center_ids'=>[3]],['center_ids'=>[4]],['center_ids'=>[999]],
            ['center_ids'=>[1,1]],['center_ids'=>['bad']],['center_ids'=>'bad']] as $invalid) {
            $this->postJson('/cooperatives',$this->input($invalid))->assertStatus(422);
            $this->assertSame(0,Cooperative::count());
            $this->assertSame('',DB::table('centers')->where('id',1)->value('mfi'));
        }
    }

    public function test_organization_names_cannot_collide_in_either_catalog()
    {
        $this->postJson('/cooperatives',$this->input(['name'=>' sedp ']))->assertStatus(422)->assertJsonValidationErrors('name');
        $this->cooperative();
        $this->postJson('/mfis',['name'=>'sample cooperative','show_customer_full_name'=>0])->assertStatus(422)->assertJsonValidationErrors('name');
        $this->postJson('/cooperatives',$this->input())->assertStatus(422)->assertJsonValidationErrors('name');
        $this->assertSame(1,Cooperative::count());
        $this->assertSame(1,DB::table('mfis')->count());
    }

    public function test_rename_updates_center_and_account_assignments_and_privacy_remains_effective()
    {
        $cooperative=$this->cooperative();
        DB::table('centers')->where('id',1)->update(['mfi'=>' sample cooperative ']);
        DB::table('users')->insert(['id'=>20,'role'=>'MFI','mfi_type'=>' sample cooperative ','territory'=>'North Center']);
        $this->assertFalse(User::find(20)->canViewCustomerFullNames());
        $this->put('/cooperatives/'.$cooperative->id,['name'=>'Renamed Cooperative','show_customer_full_name'=>1])
            ->assertRedirect(route('cooperatives.index'))->assertSessionHasNoErrors();
        $this->assertSame('RENAMED COOPERATIVE',DB::table('centers')->where('id',1)->value('mfi'));
        $user=User::find(20);
        $this->assertSame('RENAMED COOPERATIVE',$user->mfi_type);
        $this->assertTrue($user->canViewCustomerFullNames());
        $this->assertSame('Customer Full Name',$user->customerNameForDisplay('Customer Full Name'));
        $this->assertSame('North Center',$user->territory);
        $this->assertSame('SEDP',DB::table('centers')->where('id',3)->value('mfi'));
        $response=$this->get('/cooperatives')->assertOk();
        $this->assertSame(1,$response->viewData('cooperatives')->first()->users_count);
        $this->put('/cooperatives/'.$cooperative->id,['name'=>'Renamed Cooperative','show_customer_full_name'=>0])->assertSessionHasNoErrors();
        $this->assertFalse(User::find(20)->canViewCustomerFullNames());
        $this->assertNotSame('Customer Full Name',User::find(20)->customerNameForDisplay('Customer Full Name'));
    }

    public function test_center_removal_is_blocked_until_affected_accounts_are_reassigned()
    {
        $cooperative=$this->cooperative();
        DB::table('centers')->whereIn('id',[1,2])->update(['mfi'=>$cooperative->name]);
        DB::table('users')->insert(['id'=>20,'role'=>'MFI','mfi_type'=>$cooperative->name,'territory'=>'North Center']);
        $this->putJson('/cooperatives/'.$cooperative->id,$this->input(['name'=>'New name','center_ids'=>[2]]))
            ->assertStatus(422)->assertJsonValidationErrors('center_ids');
        $this->assertSame('SAMPLE COOPERATIVE',$cooperative->fresh()->name);
        $this->assertSame('SAMPLE COOPERATIVE',DB::table('centers')->where('id',1)->value('mfi'));
        $this->put('/cooperatives/'.$cooperative->id,$this->input(['center_ids'=>[1]]))->assertSessionHasNoErrors();
        $this->assertSame('',DB::table('centers')->where('id',2)->value('mfi'));
    }

    public function test_assigned_cooperatives_cannot_be_deleted_but_unused_records_can()
    {
        $cooperative=$this->cooperative();
        DB::table('centers')->where('id',4)->update(['mfi'=>$cooperative->name]);
        $this->delete('/cooperatives/'.$cooperative->id)->assertSessionHas('error');
        $this->assertSame(1,Cooperative::count());
        DB::table('centers')->where('id',4)->update(['mfi'=>'']);
        DB::table('users')->insert(['id'=>20,'role'=>'MFI','mfi_type'=>$cooperative->name]);
        $this->delete('/cooperatives/'.$cooperative->id)->assertSessionHas('error');
        DB::table('users')->where('id',20)->delete();
        $this->delete('/cooperatives/'.$cooperative->id)->assertRedirect(route('cooperatives.index'))->assertSessionHas('success');
        $this->assertSame(0,Cooperative::count());
    }

    public function test_user_creation_accepts_cooperative_and_rejects_centers_from_other_organizations()
    {
        $this->cooperative();
        DB::table('centers')->where('id',1)->update(['mfi'=>'SAMPLE COOPERATIVE']);
        $input=['role'=>'MFI','first_name'=>'Preview','last_name'=>'User','email_address'=>'preview@example.test',
            'mfi_type'=>'sample cooperative','designation'=>'CDW','sedp_center'=>['MFI Center']];
        $this->postJson('/new-user',$input)->assertStatus(422)->assertJsonValidationErrors('sedp_center');
        $input['sedp_center']=['North Center'];
        $this->postJson('/new-user',$input)->assertStatus(201);
        $user=User::where('email','preview@example.test')->firstOrFail();
        $this->assertSame('MFI',$user->role);
        $this->assertSame('SAMPLE COOPERATIVE',$user->mfi_type);
        $this->assertSame('North Center',$user->territory);
        $this->assertFalse($user->canViewCustomerFullNames());
    }

    public function test_user_edit_can_change_organization_and_centers_without_altering_other_users()
    {
        $this->cooperative();
        DB::table('centers')->where('id',1)->update(['mfi'=>'SAMPLE COOPERATIVE']);
        DB::table('users')->insert(['id'=>20,'name'=>'Preview Account','email'=>'edit@example.test','role'=>'MFI','mfi_type'=>'SEDP','territory'=>'MFI Center']);
        $this->get('/users/20/show')->assertOk()->assertJson(['mfi_types'=>['SAMPLE COOPERATIVE','SEDP'],'sedp_center'=>['MFI Center']]);
        $input=['id'=>20,'name'=>'Preview Account','email'=>'edit@example.test','mfi_type'=>'sample cooperative','sedp_center'=>['North Center']];
        $this->postJson('/users/update',$input)->assertOk()->assertJson(['success'=>true]);
        $this->assertSame('SAMPLE COOPERATIVE',User::find(20)->mfi_type);
        $this->assertSame('North Center',User::find(20)->territory);
        $input['sedp_center']=['MFI Center'];
        $this->postJson('/users/update',$input)->assertStatus(422)->assertJsonValidationErrors('sedp_center');
        $this->assertSame('North Center',User::find(20)->territory);
    }

    public function test_only_administrators_with_the_matching_cooperative_action_can_manage_records()
    {
        foreach (['MFI','Area Distributor','Provincial Distributor','Dealer'] as $role) {
            $user=new User(['role'=>$role]); $user->id=2; $this->actingAs($user);
            $this->get('/cooperatives')->assertStatus(403);
            $this->postJson('/cooperatives',$this->input())->assertStatus(403);
        }
        $admin=new User(['role'=>'Admin']); $admin->id=2;
        $admin->forceFill(['access_permissions'=>json_encode(['settings'=>['cooperatives'=>['view']]])]);
        $this->actingAs($admin)->get('/cooperatives')->assertOk()->assertDontSee('Add Cooperative');
        $this->postJson('/cooperatives',$this->input())->assertStatus(403);
        $this->get('/mfis')->assertStatus(403);
        $this->assertSame(0,Cooperative::count());
    }

    public function test_form_failure_restores_cooperative_name_privacy_and_center_choices()
    {
        $this->from('/cooperatives')->post('/cooperatives',$this->input(['form_context'=>'create','show_customer_full_name'=>'bad']))
            ->assertRedirect('/cooperatives')->assertSessionHasErrors('show_customer_full_name');
        $this->assertSame([1,2],session()->getOldInput('center_ids'));
        $response=$this->get('/cooperatives')->assertOk();
        $response->assertSee('value="SAMPLE COOPERATIVE"',false)->assertSee('id="cooperativeCreateModal"',false);
    }

    private function cooperativeUserInput(array $changes = [])
    {
        return array_replace(['role'=>'Cooperative','first_name'=>'Preview','last_name'=>'Cooperative',
            'email_address'=>'cooperative@example.test','mfi_type'=>'sample cooperative',
            'sedp_center'=>['North Center','South Center'],'designation'=>'CDW'], $changes);
    }

    public function test_cooperative_role_is_saved_with_its_organization_centers_and_mfi_personal_fields()
    {
        $cooperative=$this->cooperative();
        DB::table('centers')->whereIn('id',[1,2])->update(['mfi'=>$cooperative->name]);
        $this->postJson('/new-user',$this->cooperativeUserInput())->assertStatus(201)->assertJson(['success'=>true]);
        $user=User::where('email','cooperative@example.test')->firstOrFail();
        $this->assertSame('Cooperative',$user->role);
        $this->assertSame('SAMPLE COOPERATIVE',$user->mfi_type);
        $this->assertSame('North Center, South Center',$user->territory);
        $this->assertSame('CDW',$user->designation);
        $this->assertNull($user->mothers_name);
        $this->assertNull($user->birthdate);
        $this->assertTrue($user->hasOrganizationAccess());
        $this->assertTrue($user->supportsAccessControl());
        $this->assertFalse($user->isSuperAdmin());
        $this->assertSame(1,$this->get('/cooperatives')->assertOk()->viewData('cooperatives')->first()->users_count);
    }

    public function test_cooperative_role_rejects_mfi_records_foreign_centers_and_incomplete_fields()
    {
        $cooperative=$this->cooperative();
        DB::table('centers')->whereIn('id',[1,4])->update(['mfi'=>$cooperative->name]);
        $this->cooperative(['name'=>'SECOND COOPERATIVE']);
        DB::table('centers')->where('id',2)->update(['mfi'=>'SECOND COOPERATIVE']);
        foreach ([['mfi_type'=>'SEDP','sedp_center'=>['MFI Center']],['mfi_type'=>''],['mfi_type'=>['bad']],
            ['sedp_center'=>[]],['sedp_center'=>['South Center']],['sedp_center'=>['Archived Center']],['designation'=>'']] as $invalid) {
            $this->postJson('/new-user',$this->cooperativeUserInput($invalid))->assertStatus(422);
            $this->assertSame(0,User::count());
        }
        $this->assertSame(['SAMPLE COOPERATIVE','SECOND COOPERATIVE'],app(OrganizationDirectory::class)->names('Cooperative')->all());
    }

    public function test_edit_users_restores_cooperative_role_and_can_change_organization_or_organization_role()
    {
        $this->cooperative(); $this->cooperative(['name'=>'SECOND COOPERATIVE']);
        DB::table('centers')->where('id',1)->update(['mfi'=>'SAMPLE COOPERATIVE']);
        DB::table('centers')->where('id',2)->update(['mfi'=>'SECOND COOPERATIVE']);
        DB::table('users')->insert(['id'=>20,'name'=>'Preview Account','email'=>'edit@example.test',
            'role'=>'Cooperative','mfi_type'=>'SAMPLE COOPERATIVE','territory'=>'North Center','access_permissions'=>'{"customers":{"records":["view"]}}']);
        $this->get('/users/20/show')->assertOk()->assertJson(['role'=>'Cooperative','mfi_type'=>'SAMPLE COOPERATIVE',
            'sedp_center'=>['North Center'],'cooperative_types'=>['SAMPLE COOPERATIVE','SECOND COOPERATIVE']]);
        $input=['id'=>20,'name'=>'Preview Account','email'=>'edit@example.test','role'=>'Cooperative',
            'mfi_type'=>'SECOND COOPERATIVE','sedp_center'=>['South Center']];
        $this->postJson('/users/update',$input)->assertOk();
        $this->assertSame('SECOND COOPERATIVE',User::find(20)->mfi_type);
        $this->assertSame('South Center',User::find(20)->territory);
        $this->postJson('/users/update',array_replace($input,['role'=>'Admin']))->assertStatus(422)->assertJsonValidationErrors('role');
        $this->assertSame('Cooperative',User::find(20)->role);
        $this->postJson('/users/update',array_replace($input,['mfi_type'=>'SEDP','sedp_center'=>['MFI Center']]))->assertStatus(422)->assertJsonValidationErrors('mfi_type');
        $this->postJson('/users/update',array_replace($input,['role'=>'MFI','mfi_type'=>'SEDP','sedp_center'=>['MFI Center']]))->assertOk();
        $this->assertSame('MFI',User::find(20)->role);
        $this->assertSame('SEDP',User::find(20)->mfi_type);
        $this->assertSame('{"customers":{"records":["view"]}}',User::find(20)->access_permissions);
        $this->postJson('/users/update',$input)->assertOk();
        $this->assertSame('Cooperative',User::find(20)->role);
    }

    public function test_cooperative_role_privacy_uses_its_cooperative_and_does_not_use_an_mfi_record()
    {
        $cooperative=$this->cooperative();
        $user=new User(['role'=>'Cooperative']); $user->forceFill(['mfi_type'=>$cooperative->name]);
        $this->assertFalse($user->canViewCustomerFullNames());
        $cooperative->update(['show_customer_full_name'=>true]);
        $visible=new User(['role'=>'Cooperative']); $visible->forceFill(['mfi_type'=>$cooperative->name]);
        $this->assertTrue($visible->canViewCustomerFullNames());
        DB::table('mfis')->where('name','SEDP')->update(['show_customer_full_name'=>1]);
        $wrongOrganization=new User(['role'=>'Cooperative']); $wrongOrganization->forceFill(['mfi_type'=>'SEDP']);
        $this->assertFalse($wrongOrganization->canViewCustomerFullNames());
    }

    public function test_cooperative_role_uses_mfi_workspace_redirect_permissions_and_center_scoping()
    {
        $user=new User(['role'=>'Cooperative']); $user->id=20;
        $user->forceFill(['territory'=>'North Center','access_permissions'=>'{"reports":{"sedp":["view"]},"users":{"accounts":["view"]}}']);
        $this->assertFalse($user->canManageUsers('add'));
        $this->assertTrue(\App\Support\ModulePermissions::allows($user,'users.accounts','view'));
        $login=new \App\Http\Controllers\Auth\LoginController;
        $match=new \ReflectionMethod($login,'validateSelectedRole'); $match->setAccessible(true);
        foreach (['mfi'=>true,'cooperative'=>true,'admin'=>false,'area distributor'=>false] as $role=>$allowed) {
            $this->assertSame($allowed,$match->invoke($login,\Illuminate\Http\Request::create('/login','POST',['selected_role'=>$role]),$user));
        }
        $redirect=new \ReflectionMethod($login,'redirectByRole'); $redirect->setAccessible(true);
        $this->assertSame('/',$redirect->invoke($login,$user));
        $this->actingAs($user);
        $reports=new \App\Http\Controllers\ReportController;
        $authorize=new \ReflectionMethod($reports,'authorizeSedpReports'); $authorize->setAccessible(true);
        $this->assertNull($authorize->invoke($reports));
        $centerAccess=new \ReflectionMethod($reports,'canAccessCenterChiefIncentiveCenter'); $centerAccess->setAccessible(true);
        $this->assertTrue($centerAccess->invoke($reports,'North Center'));
        $this->assertFalse($centerAccess->invoke($reports,'South Center'));
        $this->postJson('/users/update',['id'=>20,'name'=>'Blocked','email'=>'blocked@example.test'])->assertStatus(403);
    }
}
