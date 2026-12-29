<?php
namespace App\Http\Controllers;
use App\Models\{User,NotificationRead,ComplianceRequirement};
use App\Services\Portal;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
class AdminController {
 public function store(Request $r){return $this->persist($r,new User);}
 public function update(Request $r,User $user){return $this->persist($r,$user);}
 private function persist(Request $r,User $u){
  $v=$r->validate(['name'=>'required|string|max:150','email'=>['required','email','max:255',Rule::unique('users','email')->ignore($u->id)],'role'=>['required',Rule::in(Portal::ROLES)],'status'=>['required',Rule::in(['Active','Inactive'])],'password'=>[$u->exists?'nullable':'required','string','min:12','max:72']]);
  if($u->exists && $u->id===$r->user()->id && ($v['role']!=='Chairperson'||$v['status']!=='Active'))throw ValidationException::withMessages(['status'=>'You cannot deactivate or demote your own administrator account.']);
  $isNew=!$u->exists;$before=$isNew?[]:$this->snapshot($u);
  $data=collect($v)->except(['status','password'])->all()+['active'=>$v['status']==='Active'];
  if(!empty($v['password']))$data['password']=Hash::make($v['password']);
  $u->fill($data)->save();
  $changes=$isNew?[]:Portal::diff($before,$this->snapshot($u));
  // Record only that the password changed, never the value or its hash.
  if(!$isNew && !empty($v['password']))$changes[]=['field'=>'Password','old'=>null,'new'=>'Changed'];
  if($isNew || $changes)Portal::audit($isNew?'Created':'Edited','User management',$u->name,(string)$u->id,$changes);
  return response()->json(['message'=>'Account saved.']);
 }
 private function snapshot(User $u): array {
  return ['Name'=>$u->name,'Email'=>$u->email,'Role'=>$u->role,'Status'=>$u->active?'Active':'Inactive'];
 }
 public function profile(Request $r){
  $v=$r->validate([
   'name'=>'required|string|max:150',
   'current_password'=>'required_with:password|nullable|current_password',
   'password'=>'nullable|string|min:12|max:72|confirmed',
   'remove_picture'=>'sometimes|boolean',
   'picture'=>['bail','nullable',Rule::prohibitedIf($r->boolean('remove_picture')),'file','max:2048',
    'extensions:jpg,jpeg,png','mimetypes:image/jpeg,image/png','dimensions:min_width=1,min_height=1'],
  ],[
   'picture.prohibited'=>'Choose either upload or removal for this profile update.',
   'picture.max'=>'The profile picture must be 2 MB or smaller.',
   'picture.uploaded'=>'Upload failed. Choose a JPG or PNG file up to 2 MB.',
   'picture.*'=>'Choose a valid JPG or PNG picture up to 2 MB.',
  ]);
  $u=$r->user();
  $oldName=$u->name;
  $u->name=$v['name'];
  if(!empty($v['password']))$u->password=Hash::make($v['password']);

  $old=$u->picture;
  $new=$r->file('picture')?->store('profile-pictures',['disk'=>'local','visibility'=>'private']);
  if($new || $r->boolean('remove_picture'))$u->picture=$new;
  try{
   $u->save();
  }catch(\Throwable $e){
   if($new)Storage::disk('local')->delete($new);
   throw $e;
  }
  if($old && $old!==$u->picture)Storage::disk('local')->delete($old);
  $changes=Portal::diff(['Name'=>$oldName],['Name'=>$u->name]);
  if(!empty($v['password']))$changes[]=['field'=>'Password','old'=>null,'new'=>'Changed'];
  if($old!==$u->picture)$changes[]=['field'=>'Profile picture','old'=>null,'new'=>$u->picture?($old?'Replaced':'Added'):'Removed'];
  if($changes)Portal::audit('Edited','Profile',$u->name,(string)$u->id,$changes);
 return response()->json(['message'=>'Profile saved.']);
 }
 public function picture(User $user){
  $disk=Storage::disk('local');
  abort_unless($user->picture && $disk->exists($user->picture),404);
  return $disk->response($user->picture,null,[
   'Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff',
  ]);
 }
 public function read(Request $r,ComplianceRequirement $requirement){
  NotificationRead::firstOrCreate(['user_id'=>$r->user()->id,'requirement_id'=>$requirement->id]);return response()->json(['message'=>'Read.']);
 }
 public function readAll(Request $r){
  foreach(ComplianceRequirement::where('status','!=','Submitted')->pluck('id') as $key)NotificationRead::firstOrCreate(['user_id'=>$r->user()->id,'requirement_id'=>$key]);
  return response()->json(['message'=>'Reminders marked as read.']);
 }
}
