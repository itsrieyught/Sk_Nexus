<?php
namespace Tests\Feature;
use App\Models\{User,Activity,AttendanceSession,Document,ComplianceRequirement};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
class PortalTest extends TestCase {
 use RefreshDatabase;
 private function account($role='Chairperson'): User {
  return User::create(['name'=>$role,'email'=>strtolower(str_replace(' ','-',$role)).'@example.test','role'=>$role,'active'=>true,'password'=>'TestingOnlyPassword!']);
 }
 public function test_guest_cannot_read_workspace(): void {
  $this->getJson('/workspace/state')->assertUnauthorized();
 }
 public function test_admin_can_create_activity_and_view_state(): void {
  $this->actingAs($this->account())->postJson('/workspace/activities',['title'=>'Test workshop','date'=>'2026-12-27','venue'=>'Barangay hall','officer'=>'Chairperson','status'=>'Planned','target'=>50,'budget'=>10000,'requirements'=>"Proposal\nAttendance"])->assertOk();
  $this->assertDatabaseHas('activities',['title'=>'Test workshop']);
  $this->getJson('/workspace/state')->assertOk()->assertJsonPath('activities.0.title','Test workshop');
 }
 public function test_kagawad_cannot_create_user_or_record_expense(): void {
  $this->actingAs($this->account('Kagawad'))->postJson('/workspace/users',[])->assertForbidden();
  $this->postJson('/workspace/expenses',[])->assertForbidden();
 }
 public function test_document_upload_and_download_requires_login(): void {
  Storage::fake('local');
  $this->actingAs($this->account())->post('/workspace/documents',[
   'title'=>'Example','ref'=>'EX-001','date'=>'2026-12-27','category'=>'Resolutions','status'=>'Draft',
   'file'=>UploadedFile::fake()->createWithContent('example.txt','A sample document')
  ],['Accept'=>'application/json'])->assertOk();
  $d=Document::firstOrFail();Storage::disk('local')->assertExists($d->file_path);
  $this->get('/workspace/documents/'.$d->id.'/download')->assertOk()->assertDownload('example.txt');
  $this->post('/logout');
  $this->get('/workspace/documents/'.$d->id.'/download')->assertRedirect(route('login'));
 }
 public function test_duplicate_attendee_is_rejected(): void {
  $this->actingAs($this->account());
  $session=AttendanceSession::create(['title'=>'Test session','date'=>'2026-12-27']);
  $payload=['name'=>'Sample attendee','type'=>'Participant','status'=>'Present','time'=>'08:00'];
  $uri='/workspace/attendance/'.$session->id.'/records';
  $this->postJson($uri,$payload)->assertOk();$this->postJson($uri,$payload)->assertUnprocessable();
 }
 public function test_incomplete_checklist_blocks_submission(): void {
  $this->actingAs($this->account());
  $r=ComplianceRequirement::create(['title'=>'Requirement','agency'=>'COA','due'=>'2026-12-27','officer'=>'Chairperson','status'=>'Incomplete','items'=>[['text'=>'Receipt','done'=>false]]]);
  $this->postJson('/workspace/requirements/'.$r->id.'/submit',[])->assertUnprocessable();
 }
 public function test_inactive_account_cannot_access_state(): void {
  $u=$this->account();$u->update(['active'=>false]);
  $this->actingAs($u)->getJson('/workspace/state')->assertForbidden();
 }
 private function otherDocument(array $overrides=[]): array {
  return array_merge([
   'title'=>'Clearance','ref'=>'EX-002','date'=>'2026-12-27','category'=>'Other','category_other'=>'Barangay clearance','status'=>'Draft',
   'file'=>UploadedFile::fake()->createWithContent('clearance.txt','Sample')
  ],$overrides);
 }
 public function test_custom_category_is_saved_and_cleared_when_category_changes(): void {
  Storage::fake('local');
  $this->actingAs($this->account())->post('/workspace/documents',$this->otherDocument(),['Accept'=>'application/json'])->assertOk();
  $d=Document::firstOrFail();
  $this->assertSame('Barangay clearance',$d->category_other);
  $this->getJson('/workspace/state')->assertJsonPath('docs.0.category_other','Barangay clearance');
  $this->postJson('/workspace/documents/'.$d->id,['title'=>'Clearance','ref'=>'EX-002','date'=>'2026-12-27','category'=>'Resolutions','status'=>'Draft'])->assertOk();
  $this->assertNull($d->fresh()->category_other);
  $this->getJson('/workspace/documents/'.$d->id.'/history')->assertJsonFragment(['field'=>'Category','old'=>'Other: Barangay clearance','new'=>'Resolutions']);
 }
 public function test_blank_or_long_custom_category_is_rejected(): void {
  Storage::fake('local');
  $this->actingAs($this->account());
  foreach(['','   ',str_repeat('a',51)] as $name){
   $this->post('/workspace/documents',$this->otherDocument(['category_other'=>$name]),['Accept'=>'application/json'])
    ->assertUnprocessable()->assertJsonValidationErrors('category_other');
  }
  $this->assertDatabaseCount('documents',0);
 }
}
