<?php
namespace Tests\Feature;
use App\Models\{Document,User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;
class DocumentViewerTest extends TestCase {
 use RefreshDatabase;
 protected function setUp(): void {parent::setUp();Storage::fake('local');}
 private function account(bool $active=true): User {
  return User::create(['name'=>'Kagawad','email'=>'kagawad@example.test','role'=>'Kagawad','active'=>$active,'password'=>'TestingOnlyPassword!']);
 }
 private function preview(User $owner,string $ext,bool $stored=true): string {
  $path='documents/sample.'.$ext;
  if($stored)Storage::disk('local')->put($path,'Sample contents');
  $d=Document::create(['title'=>'Sample','ref'=>'VIEW-001','category'=>'Resolutions','status'=>'Draft','date'=>'2026-12-29','uploader_id'=>$owner->id,'name'=>'sample.'.$ext,'ext'=>$ext,'file_path'=>$path]);
  return '/workspace/documents/'.$d->id.'/preview';
 }
 public static function viewable(): array {
  return ['pdf'=>['pdf','application/pdf'],'jpg'=>['jpg','image/jpeg'],'jpeg'=>['jpeg','image/jpeg'],'png'=>['png','image/png'],'txt'=>['txt','text/plain'],
   'docx'=>['docx','application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
   'xlsx'=>['xlsx','application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],'xls'=>['xls','application/vnd.ms-excel']];
 }
 #[DataProvider('viewable')]
 public function test_supported_file_opens_inline(string $ext,string $type): void {
  $user=$this->account();
  $response=$this->actingAs($user)->get($this->preview($user,$ext))->assertOk()->assertHeader('X-Content-Type-Options','nosniff');
  $this->assertStringStartsWith($type,$response->headers->get('Content-Type'));
  $this->assertStringStartsWith('inline',$response->headers->get('Content-Disposition'));
  $this->assertStringContainsString('no-store',$response->headers->get('Cache-Control'));
  $this->assertSame('Sample contents',$response->streamedContent());
 }
 public function test_unsupported_and_missing_files_return_not_found(): void {
  $user=$this->account();
  $this->actingAs($user)->getJson($this->preview($user,'doc'))->assertNotFound();
  Document::query()->delete();
  $this->getJson($this->preview($user,'pdf',false))->assertNotFound();
 }
 public function test_signed_out_and_inactive_users_cannot_view(): void {
  $user=$this->account();$uri=$this->preview($user,'pdf');
  $this->get($uri)->assertRedirect(route('login'));
  $this->getJson($uri)->assertUnauthorized();
  $user->update(['active'=>false]);
  $this->actingAs($user)->getJson($uri)->assertForbidden();
 }
}
