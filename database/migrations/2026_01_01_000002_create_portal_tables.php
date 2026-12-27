<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('activities',function(Blueprint $t){
   $t->ulid('id')->primary(); $t->string('title'); $t->date('date')->index(); $t->string('venue'); $t->string('officer');
   $t->string('status',40)->default('Planned'); $t->unsignedInteger('target')->default(0); $t->decimal('budget',14,2)->default(0);
   $t->json('requirements'); $t->timestamps();
  });
  Schema::create('documents',function(Blueprint $t){
   $t->ulid('id')->primary(); $t->string('title'); $t->string('ref')->unique(); $t->string('category')->index(); $t->string('status',30)->index(); $t->date('date');
   $t->foreignId('uploader_id')->constrained('users')->restrictOnDelete();
   $t->foreignUlid('activity_id')->nullable()->constrained('activities')->nullOnDelete();
   $t->string('location')->nullable(); $t->string('name')->nullable(); $t->string('ext',10)->default('pdf');
   $t->string('file_path')->nullable(); $t->text('notes')->nullable(); $t->boolean('archived')->default(false)->index(); $t->timestamps();
  });
  Schema::create('compliance_requirements',function(Blueprint $t){
   $t->ulid('id')->primary(); $t->string('title'); $t->string('agency'); $t->date('due')->index(); $t->string('officer');
   $t->string('status',40)->default('Incomplete'); $t->foreignUlid('activity_id')->nullable()->constrained('activities')->nullOnDelete();
   $t->json('items'); $t->date('submission')->nullable(); $t->string('proof')->nullable(); $t->string('proof_path')->nullable(); $t->timestamps();
  });
  Schema::create('attendance_sessions',function(Blueprint $t){
   $t->ulid('id')->primary(); $t->string('title'); $t->foreignUlid('activity_id')->nullable()->constrained('activities')->nullOnDelete();
   $t->date('date'); $t->timestamps();
  });
  Schema::create('attendance_records',function(Blueprint $t){
   $t->ulid('id')->primary(); $t->foreignUlid('session_id')->constrained('attendance_sessions')->cascadeOnDelete();
   $t->string('name',150); $t->string('type',20); $t->string('status',20); $t->time('time')->nullable(); $t->timestamps();
   $t->unique(['session_id','name']);
  });
  Schema::create('expenses',function(Blueprint $t){
   $t->ulid('id')->primary(); $t->string('title'); $t->foreignUlid('activity_id')->constrained('activities')->restrictOnDelete();
   $t->string('category'); $t->decimal('amount',14,2); $t->date('date'); $t->string('receipt')->nullable(); $t->string('receipt_path')->nullable(); $t->timestamps();
  });
  Schema::create('notification_reads',function(Blueprint $t){
   $t->id(); $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
   $t->foreignUlid('requirement_id')->constrained('compliance_requirements')->cascadeOnDelete();
   $t->unique(['user_id','requirement_id']); $t->timestamps();
  });
  Schema::create('audit_logs',function(Blueprint $t){
   $t->ulid('id')->primary(); $t->string('action',500); $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
   $t->string('user_name'); $t->timestamps();
  });
 }
 public function down(): void {
  foreach(['audit_logs','notification_reads','expenses','attendance_records','attendance_sessions','compliance_requirements','documents','activities'] as $table) Schema::dropIfExists($table);
 }
};
