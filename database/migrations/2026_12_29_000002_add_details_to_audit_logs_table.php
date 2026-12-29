<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Additive only: existing entries keep their original text and leave the new columns empty.
return new class extends Migration {
 public function up(): void {
  Schema::table('audit_logs',function(Blueprint $t){
   $t->string('role',40)->nullable();
   $t->string('section',40)->nullable()->index();
   $t->string('record_id',26)->nullable();
   $t->string('record_name',500)->nullable();
   $t->json('details')->nullable();
   $t->index(['section','record_id']);
   $t->index('created_at');
  });
 }
 public function down(): void {
  Schema::table('audit_logs',function(Blueprint $t){
   $t->dropIndex(['section','record_id']);
   $t->dropIndex(['section']);
   $t->dropIndex(['created_at']);
   $t->dropColumn(['role','section','record_id','record_name','details']);
  });
 }
};
