<?php
namespace App\Http\Controllers;
use App\Services\Portal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
class AuthController {
 public function show(){ return view('auth.login'); }
 public function login(Request $r){
  $data=$r->validate(['email'=>'required|email','password'=>'required|string']);
  if(!Auth::attempt($data+['active'=>true])) throw ValidationException::withMessages(['email'=>'Invalid email or password, or inactive account.']);
  $r->session()->regenerate();
  Portal::audit('Signed in','Authentication',$r->user()->name,(string)$r->user()->id);
  return redirect()->intended('/');
 }
 public function logout(Request $r){
  Portal::audit('Signed out','Authentication',$r->user()->name,(string)$r->user()->id);
  Auth::logout(); $r->session()->invalidate(); $r->session()->regenerateToken();
  return redirect()->route('login');
 }
}
