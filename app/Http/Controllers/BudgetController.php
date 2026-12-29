<?php
namespace App\Http\Controllers;
use App\Models\{Activity,Expense};
use App\Services\Portal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
class BudgetController {
 public function store(Request $r){return $this->persist($r,new Expense);}
 public function update(Request $r,Expense $expense){return $this->persist($r,$expense);}
 private function persist(Request $r,Expense $e){
  $v=$r->validate(['title'=>'required|string|max:255','activity'=>'required|exists:activities,id','category'=>['required',Rule::in(['Supplies','Event expenses','Transportation','Food and refreshments','Other'])],'amount'=>'required|numeric|min:0.01|max:9999999999','date'=>'required|date_format:Y-m-d','receipt'=>'nullable|file|mimes:pdf,png,jpg,jpeg|max:15360']);
  $isNew=!$e->exists;$before=$isNew?[]:$this->snapshot($e);
  $data=collect($v)->except(['activity','receipt'])->all()+['activity_id'=>$v['activity']];$old=$e->receipt_path;$new=null;
  if($r->hasFile('receipt')){
   $file=$r->file('receipt');$new=$file->store('receipts','local');$data+=['receipt_path'=>$new,'receipt'=>mb_substr(basename($file->getClientOriginalName()),0,255)];
  }
  try{$e->fill($data)->save();}catch(\Throwable $ex){if($new)Storage::disk('local')->delete($new);throw $ex;}
  if($new && $old)Storage::disk('local')->delete($old);
  $changes=$isNew?[]:Portal::diff($before,$this->snapshot($e));
  if(!$isNew && $new && !collect($changes)->contains('field','Receipt'))$changes[]=['field'=>'Receipt','old'=>$before['Receipt'],'new'=>$e->receipt];
  if($isNew || $changes)Portal::audit($isNew?'Created':'Edited','Budget',$e->title,$e->id,$changes);
 return response()->json(['message'=>'Expense saved.']);
 }
 private function snapshot(Expense $e): array {
  return ['Description'=>$e->title,'Activity'=>Activity::find($e->activity_id)?->title,'Category'=>$e->category,
   'Amount'=>$e->amount,'Date'=>$e->date,'Receipt'=>$e->receipt];
 }
 public function receipt(Expense $expense){
  abort_unless($expense->receipt_path && Storage::disk('local')->exists($expense->receipt_path),404);
  Portal::audit('Downloaded','Budget',$expense->title,$expense->id,[['field'=>'File','old'=>null,'new'=>$expense->receipt]]);
  return Storage::disk('local')->download($expense->receipt_path,$expense->receipt,['X-Content-Type-Options'=>'nosniff','Cache-Control'=>'private, no-store']);
 }
}
