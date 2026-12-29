<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\{AuthController,WorkspaceController,DocumentController,ActivityController,ComplianceController,AttendanceController,BudgetController,AdminController,AuditLogController};

Route::middleware('guest')->group(function(){
 Route::get('/login',[AuthController::class,'show'])->name('login');
 Route::post('/login',[AuthController::class,'login'])->middleware('throttle:5,1');
});
Route::post('/logout',[AuthController::class,'logout'])->middleware('auth')->name('logout');
Route::middleware(['auth','active'])->group(function(){
 Route::get('/',[WorkspaceController::class,'page'])->name('dashboard');
 Route::prefix('workspace')->group(function(){
  Route::get('/state',[WorkspaceController::class,'state']);
  Route::get('/documents/{document}/download',[DocumentController::class,'download']);
  Route::get('/documents/{document}/history',[DocumentController::class,'history']);
  Route::post('/exports',[AuditLogController::class,'recordExport']);
  Route::get('/documents/{document}/preview',[DocumentController::class,'preview']);
  Route::get('/requirements/{requirement}/proof',[ComplianceController::class,'proof']);
  Route::get('/expenses/{expense}/receipt',[BudgetController::class,'receipt']);
  Route::post('/profile',[AdminController::class,'profile']);
  Route::get('/users/{user}/picture',[AdminController::class,'picture'])->name('users.picture');
  Route::post('/notifications/read-all',[AdminController::class,'readAll']);
  Route::post('/notifications/{requirement}/read',[AdminController::class,'read']);
  Route::middleware('role:Chairperson,Secretary,Treasurer,Kagawad,Budget Monitoring Officer')->group(function(){
   Route::post('/documents',[DocumentController::class,'store']);
   Route::post('/documents/{document}',[DocumentController::class,'update']);
  });
  Route::middleware('role:Chairperson,Secretary')->post('/documents/{document}/archive',[DocumentController::class,'archive']);
  Route::middleware('role:Chairperson,Secretary,Kagawad')->group(function(){
   Route::post('/activities',[ActivityController::class,'store']);
   Route::post('/activities/{activity}',[ActivityController::class,'update']);
   Route::post('/activities/{activity}/checklist',[ActivityController::class,'checklist']);
   Route::post('/attendance',[AttendanceController::class,'storeSession']);
   Route::post('/attendance/{session}/records',[AttendanceController::class,'storeRecord']);
   Route::post('/attendance/{session}/records/{record}',[AttendanceController::class,'updateRecord']);
   Route::delete('/attendance/{session}/records/{record}',[AttendanceController::class,'removeRecord']);
  });
  Route::middleware('role:Chairperson,Secretary,Treasurer,Kagawad')->group(function(){
   Route::post('/requirements',[ComplianceController::class,'store']);
   Route::post('/requirements/{requirement}',[ComplianceController::class,'update']);
   Route::post('/requirements/{requirement}/checklist',[ComplianceController::class,'checklist']);
  });
  Route::middleware('role:Chairperson,Secretary,Treasurer')->post('/requirements/{requirement}/submit',[ComplianceController::class,'submit']);
  Route::middleware('role:Chairperson,Treasurer,Budget Monitoring Officer')->group(function(){
   Route::post('/expenses',[BudgetController::class,'store']);
   Route::post('/expenses/{expense}',[BudgetController::class,'update']);
  });
  Route::middleware('role:Chairperson')->group(function(){
   Route::get('/audit-logs',[AuditLogController::class,'index']);
   Route::get('/audit-logs/export',[AuditLogController::class,'export']);
   Route::post('/users',[AdminController::class,'store']);
   Route::post('/users/{user}',[AdminController::class,'update']);
  });
 });
});
