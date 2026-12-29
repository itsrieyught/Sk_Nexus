<?php
namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AccountPictureTest extends TestCase {
 use RefreshDatabase;

 // One-pixel images keep these tests independent of the optional GD extension.
 private const PNG='iVBORw0KGgoAAAANSUhEUgAAAAEAAAABAQAAAAA3bvkkAAAACklEQVQI12NoAAAAggCB3UNq9AAAAABJRU5ErkJggg==';
 private const JPEG='/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAAMCAgICAgMCAgIDAwMDBAYEBAQEBAgGBgUGCQgKCgkICQkKDA8MCgsOCwkJDRENDg8QEBEQCgwSExIQEw8QEBD/wAALCAABAAEBAREA/8QAFAABAAAAAAAAAAAAAAAAAAAACf/EABQQAQAAAAAAAAAAAAAAAAAAAAD/2gAIAQEAAD8AVN//2Q==';

 protected function beforeRefreshingDatabase(): void {
  $this->withoutMockingConsoleOutput();
 }

 protected function setUp(): void {
  parent::setUp();
  Storage::fake('local');
 }

 private function account(string $role='Secretary'): User {
  return User::create(['name'=>'Alex '.$role,'email'=>$role.'@example.test','role'=>$role,
   'active'=>true,'password'=>'TestingOnlyPassword!']);
 }

 private function upload(User $user): string {
  $this->actingAs($user)->post('/workspace/profile',[
   'name'=>$user->name,'picture'=>UploadedFile::fake()->createWithContent('photo.png',base64_decode(self::PNG)),
  ],['Accept'=>'application/json'])->assertOk();
  return $user->refresh()->picture;
 }

 public function test_picture_is_private_and_visible_to_signed_in_users(): void {
  $user=$this->account();
  $path=$this->upload($user);
  Storage::disk('local')->assertExists($path);
  $this->assertSame('private',Storage::disk('local')->getVisibility($path));
  $state=$this->getJson('/workspace/state')->assertOk();
  $url=$state->json('profile.picture_url');
  $this->assertStringStartsWith("/workspace/users/{$user->id}/picture",$url);
  $this->assertStringNotContainsString($path,$state->getContent());
  $this->actingAs($this->account('Chairperson'))->getJson('/workspace/state')
   ->assertJsonFragment(['name'=>$user->name,'picture_url'=>$url]);
  $this->get($url)->assertOk()->assertHeader('Content-Type','image/png')
   ->assertHeader('Cache-Control','no-store, private')->assertStreamedContent(base64_decode(self::PNG));
  $this->post('/logout');
  $this->get($url)->assertRedirect(route('login'));
  $this->postJson('/workspace/profile',['remove_picture'=>1])->assertUnauthorized();
 }

 public function test_invalid_uploads_preserve_the_current_picture(): void {
  $user=$this->account();
  $path=$this->upload($user);
  $png=base64_decode(self::PNG);
  foreach([
   UploadedFile::fake()->createWithContent('photo.png','not an image'),
   UploadedFile::fake()->createWithContent('photo.gif',$png)->mimeType('image/png'),
   UploadedFile::fake()->createWithContent('photo.jpg',$png)->mimeType('image/gif'),
   UploadedFile::fake()->createWithContent('photo.png',$png)->size(2049),
  ] as $file){
   $this->post('/workspace/profile',['name'=>$user->name,'picture'=>$file],['Accept'=>'application/json'])
    ->assertUnprocessable()->assertJsonValidationErrors('picture')->assertSee('2 MB');
  }
  $this->post('/workspace/profile',[
   'name'=>$user->name,'remove_picture'=>'1','picture'=>UploadedFile::fake()->createWithContent('new.png',$png),
  ],['Accept'=>'application/json'])->assertUnprocessable()->assertJsonValidationErrors('picture');
  $this->assertSame($path,$user->refresh()->picture);
  $this->assertSame([$path],Storage::disk('local')->allFiles());
 }

 public function test_replacement_and_removal_delete_old_files(): void {
  $user=$this->account();
  $old=$this->upload($user);
  $url=$this->getJson('/workspace/state')->json('profile.picture_url');
  $this->postJson('/workspace/profile',['name'=>'Alex Cruz'])->assertOk();
  $this->assertSame($old,$user->refresh()->picture);
  $this->post('/workspace/profile',[
   'name'=>$user->name,'picture'=>UploadedFile::fake()->createWithContent('photo.jpg',base64_decode(self::JPEG))->size(2048),
  ],['Accept'=>'application/json'])->assertOk();
  $new=$user->refresh()->picture;
  Storage::disk('local')->assertMissing($old)->assertExists($new);
  $updated=$this->getJson('/workspace/state')->json('profile.picture_url');
  $this->assertNotSame($url,$updated);
  $this->get($updated)->assertOk()->assertHeader('Content-Type','image/jpeg');

  $this->postJson('/workspace/profile',['name'=>$user->name,'remove_picture'=>'1'])->assertOk();
  $this->assertNull($user->refresh()->picture);
  Storage::disk('local')->assertMissing($new);
  $this->getJson('/workspace/state')->assertJsonPath('profile.picture_url',null);
  $this->get($updated)->assertNotFound();
 }

 public function test_even_a_chairperson_can_only_change_their_own_picture(): void {
  $other=$this->account();
  $path=$this->upload($other);
  $chair=$this->account('Chairperson');
  $own=$this->upload($chair);
  $this->postJson('/workspace/profile',[
   'user_id'=>$other->id,'name'=>$chair->name,'remove_picture'=>1,
  ])->assertOk();
  Storage::disk('local')->assertMissing($own);
  $this->postJson('/workspace/users/'.$other->id,[
   'name'=>$other->name,'email'=>$other->email,'role'=>$other->role,'status'=>'Active',
   'picture'=>'other.png','remove_picture'=>1,
  ])->assertOk();
  $this->assertSame($path,$other->refresh()->picture);
  Storage::disk('local')->assertExists($path);
 }
}
