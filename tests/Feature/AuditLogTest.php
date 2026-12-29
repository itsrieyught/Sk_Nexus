<?php
namespace Tests\Feature;

use App\Models\{Activity,AttendanceSession,AuditLog,ComplianceRequirement,Document,Expense,User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use LogicException;
use Tests\TestCase;

class AuditLogTest extends TestCase {
 use RefreshDatabase;
 private const PASSWORD='TestingOnlyPassword!';

 protected function setUp(): void {
  parent::setUp();
  Storage::fake('local');
 }
 private function account(string $role='Chairperson'): User {
  return User::create(['name'=>'Alex '.$role,'email'=>str_replace(' ','-',strtolower($role)).'@example.test','role'=>$role,'active'=>true,'password'=>self::PASSWORD]);
 }
 private function file(string $name): UploadedFile { return UploadedFile::fake()->createWithContent($name,'Sample text'); }
 private function send(string $uri,array $data){ return $this->post('/workspace'.$uri,$data,['Accept'=>'application/json'])->assertOk(); }
 private function latest(): AuditLog { return AuditLog::orderByDesc('id')->firstOrFail(); }
 private function change(AuditLog $log,string $field): array { return collect($log->details)->firstWhere('field',$field) ?? []; }
 private function document(array $extra=[]): array {
  return $extra+['title'=>'Resolution 1','ref'=>'R-1','date'=>'2026-12-01','category'=>'Resolutions','status'=>'Draft'];
 }
 private function activity(): Activity {
  return Activity::create(['title'=>'Assembly','date'=>'2026-12-01','venue'=>'Hall','officer'=>'Alex','status'=>'Planned','target'=>10,'budget'=>100,'requirements'=>[['text'=>'Proposal','done'=>false]]]);
 }

 public function test_document_lifecycle_uses_clear_actions_and_records_changes(): void {
  $user=$this->account();$this->actingAs($user);
  $this->send('/documents',$this->document(['file'=>$this->file('first.txt')]));
  $d=Document::firstOrFail();
  $log=$this->latest();
  $this->assertSame(['Uploaded','Documents','Resolution 1','Alex Chairperson','Chairperson'],[$log->action,$log->section,$log->record_name,$log->user_name,$log->role]);

  $this->send("/documents/$d->id",$this->document(['status'=>'Pending','file'=>$this->file('second.txt')]));
  $log=$this->latest();
  $this->assertSame('Edited',$log->action);
  $this->assertEquals(['field'=>'Status','old'=>'Draft','new'=>'Pending'],$this->change($log,'Status'));
  $this->assertEquals(['field'=>'Attachment','old'=>'first.txt','new'=>'second.txt'],$this->change($log,'Attachment'));

  // Same file name, new contents: the replacement is still recorded.
  $this->send("/documents/$d->id",$this->document(['status'=>'Pending','file'=>$this->file('second.txt')]));
  $this->assertSame('second.txt',$this->change($this->latest(),'Attachment')['old']);

  $count=AuditLog::count();
  $this->send("/documents/$d->id",$this->document(['status'=>'Pending']));
  $this->assertSame($count,AuditLog::count(),'A save that changes nothing is not an edit.');

  $this->send("/documents/$d->id/archive",['archived'=>1]);
  $this->assertSame('Archived',$this->latest()->action);
  $this->send("/documents/$d->id/archive",['archived'=>0]);
  $this->assertSame('Restored',$this->latest()->action);
  $this->get("/workspace/documents/$d->id/download")->assertOk();
  $this->assertSame('Downloaded',$this->latest()->action);
 }

 public function test_expense_edit_shows_old_and_new_amount_and_receipt(): void {
  $this->actingAs($this->account());
  $data=['title'=>'Chairs','activity'=>$this->activity()->id,'category'=>'Supplies','amount'=>'100','date'=>'2026-12-01'];
  $this->send('/expenses',$data+['receipt'=>$this->file('a.pdf')->mimeType('application/pdf')]);
  $this->assertSame('Created',$this->latest()->action);
  $e=Expense::firstOrFail();
  $this->send("/expenses/$e->id",['amount'=>'250.5','receipt'=>$this->file('b.pdf')->mimeType('application/pdf')]+$data);
  $log=$this->latest();
  $this->assertEquals(['field'=>'Amount','old'=>'100.00','new'=>'250.50'],$this->change($log,'Amount'));
  $this->assertEquals(['field'=>'Receipt','old'=>'a.pdf','new'=>'b.pdf'],$this->change($log,'Receipt'));
  $this->assertCount(2,$log->details);
  $this->get("/workspace/expenses/$e->id/receipt")->assertOk();
  $this->assertSame(['Downloaded','Budget'],[$this->latest()->action,$this->latest()->section]);
 }

 public function test_activity_and_compliance_actions(): void {
  $this->actingAs($this->account());
  $a=$this->activity();
  $this->postJson("/workspace/activities/$a->id/checklist",['index'=>0,'done'=>true])->assertOk();
  $this->assertEquals(['field'=>'Checklist: Proposal','old'=>'Not done','new'=>'Done'],$this->latest()->details[0]);

  $this->postJson('/workspace/requirements',['title'=>'Report','agency'=>'COA','due'=>'2026-12-31','officer'=>'Alex','items'=>'Receipt'])->assertOk();
  $this->assertSame('Created',$this->latest()->action);
  $c=ComplianceRequirement::firstOrFail();
  $this->postJson("/workspace/requirements/$c->id/checklist",['index'=>0,'done'=>true])->assertOk();
  $this->send("/requirements/$c->id/submit",['submission'=>now()->toDateString(),'proof'=>$this->file('proof.pdf')->mimeType('application/pdf')]);
  $log=$this->latest();
  $this->assertSame('Submitted',$log->action);
  $this->assertSame('Submitted',$this->change($log,'Status')['new']);
  $this->assertSame('proof.pdf',$this->change($log,'Proof file')['new']);
  $this->get("/workspace/requirements/$c->id/proof")->assertOk();
  $this->assertSame('Downloaded',$this->latest()->action);
 }

 public function test_attendance_entries_name_the_attendee(): void {
  $this->actingAs($this->account());
  $s=AttendanceSession::create(['title'=>'Meeting','date'=>'2026-12-01']);
  $data=['name'=>'Jamie Cruz','type'=>'Participant','status'=>'Present','time'=>'08:00'];
  $this->send("/attendance/$s->id/records",$data);
  $this->assertSame(['Created','Jamie Cruz (Meeting)'],[$this->latest()->action,$this->latest()->record_name]);
  $r=$s->records()->firstOrFail();
  $this->send("/attendance/$s->id/records/$r->id",['status'=>'Late']+$data);
  $this->assertEquals([['field'=>'Status','old'=>'Present','new'=>'Late']],$this->latest()->details);
  $this->deleteJson("/workspace/attendance/$s->id/records/$r->id")->assertOk();
  $this->assertSame(['Removed','Jamie Cruz (Meeting)'],[$this->latest()->action,$this->latest()->record_name]);
  $this->assertSame('08:00',$this->change($this->latest(),'Time in')['old']);
 }

 public function test_sign_in_and_out_are_recorded_and_failures_are_not(): void {
  $user=$this->account('Secretary');
  $this->post('/login',['email'=>$user->email,'password'=>'wrong-password-value']);
  $this->assertSame(0,AuditLog::count());
  $this->post('/login',['email'=>$user->email,'password'=>self::PASSWORD])->assertRedirect('/');
  $this->assertSame(['Signed in','Secretary'],[$this->latest()->action,$this->latest()->role]);
  $this->post('/logout');
  $this->assertSame(['Signed out','Alex Secretary'],[$this->latest()->action,$this->latest()->user_name]);
 }

 public function test_passwords_are_never_recorded(): void {
  $chair=$this->account();$this->actingAs($chair);
  $account=['name'=>'New Person','email'=>'new@example.test','role'=>'Kagawad','status'=>'Active'];
  $this->send('/users',$account+['password'=>'SecretCreate123!']);
  $user=User::where('email','new@example.test')->firstOrFail();
  $this->send("/users/$user->id",['role'=>'Secretary','password'=>'SecretReset456!']+$account);
  $this->assertSame('Changed',$this->change($this->latest(),'Password')['new']);
  $this->assertSame('Kagawad',$this->change($this->latest(),'Role')['old']);
  $this->send('/profile',['name'=>$chair->name,'current_password'=>self::PASSWORD,'password'=>'SecretOwn7890!','password_confirmation'=>'SecretOwn7890!']);
  $stored=json_encode(AuditLog::all()->map->getAttributes());
  foreach(['SecretCreate123','SecretReset456','SecretOwn7890',self::PASSWORD,'$2y$'] as $secret)$this->assertStringNotContainsString($secret,$stored);
 }

 public function test_only_the_chairperson_can_read_the_full_log(): void {
  $this->getJson('/workspace/audit-logs')->assertUnauthorized();
  foreach(['Secretary','Treasurer','Kagawad','Budget Monitoring Officer'] as $role){
   $this->actingAs($this->account($role))->getJson('/workspace/audit-logs')->assertForbidden();
   $this->getJson('/workspace/audit-logs/export')->assertForbidden();
   $this->assertArrayNotHasKey('logs',$this->getJson('/workspace/state')->json());
  }
  $this->actingAs($this->account())->getJson('/workspace/audit-logs')->assertOk();
 }

 public function test_document_history_is_visible_to_council_and_limited_to_that_document(): void {
  $this->actingAs($this->account('Secretary'));
  $this->send('/documents',$this->document(['file'=>$this->file('a.txt')]));
  $this->send('/documents',$this->document(['title'=>'Other','ref'=>'R-2','file'=>$this->file('b.txt')]));
  $d=Document::where('ref','R-1')->firstOrFail();
  $this->actingAs($this->account('Kagawad'))->getJson("/workspace/documents/$d->id/history")
   ->assertOk()->assertJsonPath('total',1)->assertJsonPath('entries.0.record','Resolution 1');
  $this->post('/logout');
  $this->getJson("/workspace/documents/$d->id/history")->assertUnauthorized();
 }

 public function test_search_filters_and_pagination(): void {
  $chair=$this->account();$other=$this->account('Secretary');
  $this->travelTo('2026-11-01 00:30:00');
  for($i=1;$i<=30;$i++)AuditLog::create(['action'=>'Created','section'=>'Activities','record_name'=>"Item $i",'user_id'=>$chair->id,'user_name'=>$chair->name]);
  $this->travelTo('2026-12-01 23:30:00');
  AuditLog::create(['action'=>'Edited','section'=>'Budget','record_name'=>'100% refund','user_id'=>$other->id,'user_name'=>$other->name]);
  AuditLog::create(['action'=>'Archived Old memo','user_name'=>'Former user']);
  $this->travelBack();$this->actingAs($chair);
  $get=fn(string $query)=>$this->getJson('/workspace/audit-logs?'.$query)->assertOk();
  $get('')->assertJsonPath('total',32)->assertJsonPath('pages',2)->assertJsonCount(25,'entries');
  $get('page=2')->assertJsonCount(7,'entries');
  $get('user='.$other->id)->assertJsonPath('total',1);
  $get('section=Activities')->assertJsonPath('total',30);
  $get('section=Earlier+entries')->assertJsonPath('total',1);
  $get('action=Archived')->assertJsonPath('total',1);
  $get('from=2026-12-01&to=2026-12-01')->assertJsonPath('total',2);
  $get('to=2026-11-01')->assertJsonPath('total',30);
  $get('q='.urlencode('100%'))->assertJsonPath('total',1);
  $get('q=_')->assertJsonPath('total',0);
 }

 public function test_exports_are_complete_safe_and_recorded(): void {
  $this->actingAs($this->account());
  for($i=1;$i<=30;$i++)AuditLog::create(['action'=>'Created','section'=>'Activities','record_name'=>"=Item $i",'user_name'=>'Alex']);
  $response=$this->get('/workspace/audit-logs/export?section=Activities')->assertOk()->assertDownload('sk-nexus-audit-log.csv');
  $csv=$response->streamedContent();
  $this->assertSame(31,substr_count($csv,"\n"));
  $this->assertStringContainsString("'=Item 1",$csv);
  $this->assertSame(['Downloaded','Audit log (CSV)'],[$this->latest()->action,$this->latest()->record_name]);
  $this->postJson('/workspace/exports',['kind'=>'expenses'])->assertOk();
  $this->assertSame('Budget report (CSV)',$this->latest()->record_name);
  $this->postJson('/workspace/exports',['kind'=>'logs'])->assertUnprocessable();
 }

 public function test_entries_cannot_be_edited_or_deleted(): void {
  $log=AuditLog::create(['action'=>'Created','user_name'=>'Alex']);
  foreach([
   fn()=>$log->update(['action'=>'Changed']),
   fn()=>$log->delete(),
   fn()=>AuditLog::query()->delete(),
   fn()=>AuditLog::where('id',$log->id)->update(['user_name'=>'Someone else']),
   fn()=>AuditLog::truncate(),
  ] as $attempt){
   try{$attempt();$this->fail('The audit log was modified.');}catch(LogicException){}
  }
  $this->assertDatabaseHas('audit_logs',['id'=>$log->id,'action'=>'Created','user_name'=>'Alex']);
  $this->actingAs($this->account());
  $this->deleteJson("/workspace/audit-logs/$log->id")->assertNotFound();
  $this->putJson("/workspace/audit-logs/$log->id")->assertNotFound();
 }
}
