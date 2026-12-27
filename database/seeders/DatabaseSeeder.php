<?php
namespace Database\Seeders;

use App\Models\{User,Document,Activity,ComplianceRequirement,AttendanceSession,AttendanceRecord,Expense};
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class DatabaseSeeder extends Seeder {
    public function run(): void {
        $email=config('sk.admin_email');
        $password=config('sk.admin_password');
        $admin=User::where('email',$email)->first();
        if (!$admin) {
            if (!is_string($password) || strlen($password)<12) {
                throw new RuntimeException('Set SK_ADMIN_PASSWORD to your own password of at least 12 characters in .env before seeding.');
            }
            $admin=User::create(['name'=>'SK Chairperson','email'=>$email,'role'=>'Chairperson','active'=>true,'password'=>Hash::make($password)]);
        }
        // Fictional data is optional and is never seeded outside local development.
        if (!app()->environment('local') || !config('sk.seed_demo')) return;
        if (Document::where('ref','DEMO-RES-001')->exists()) return;

        $today=now()->startOfDay();
        $a=Activity::create(['title'=>'Inter-Barangay Basketball League (sample)','date'=>$today->copy()->subDays(9)->toDateString(),'venue'=>'Barangay Covered Court','officer'=>$admin->name,'status'=>'Pending documentation','target'=>80,'budget'=>50000,'requirements'=>[['text'=>'Approved resolution','done'=>true],['text'=>'Attendance sheet','done'=>true],['text'=>'Financial report','done'=>false]]]);
        $b=Activity::create(['title'=>'Year-End Youth Assembly (sample)','date'=>$today->copy()->addDays(3)->toDateString(),'venue'=>'Barangay Session Hall','officer'=>$admin->name,'status'=>'Planned','target'=>100,'budget'=>18000,'requirements'=>[['text'=>'Activity proposal','done'=>true],['text'=>'Attendance report','done'=>false]]]);
        Activity::create(['title'=>'Community Clean-up Drive (sample)','date'=>$today->copy()->addDays(10)->toDateString(),'venue'=>'Barangay Ong Yiu','officer'=>$admin->name,'status'=>'Planned','target'=>50,'budget'=>10000,'requirements'=>[['text'=>'Activity proposal','done'=>false],['text'=>'Photo documentation','done'=>false]]]);
        foreach([
            ['Resolution No. 001 (sample)','DEMO-RES-001','Resolutions','Submitted','pdf',$a->id],
            ['Youth Development Plan (sample)','DEMO-BUD-001','Budget documents','Under review','pdf',null],
            ['Financial Report (sample)','DEMO-FIN-001','Financial documents','Pending','xlsx',$a->id],
            ['Basketball League Attendance (sample)','DEMO-ATT-001','Attendance records','Submitted','xlsx',$a->id],
            ['Community Clean-up Proposal (sample)','DEMO-ACT-001','Activity documents','Draft','docx',null],
            ['Accomplishment Report (sample)','DEMO-COM-001','Compliance documents','Pending','pdf',$b->id],
            ['Basketball League Receipts (sample)','DEMO-FIN-002','Financial documents','Submitted','pdf',$a->id],
            ['Council Meeting Minutes (sample)','DEMO-MIN-001','Activity documents','Submitted','docx',null],
        ] as $i=>$d) {
            Document::create(['title'=>$d[0],'ref'=>$d[1],'category'=>$d[2],'status'=>$d[3],'date'=>$today->copy()->subDays($i+1)->toDateString(),'ext'=>$d[4],'activity_id'=>$d[5],'uploader_id'=>$admin->id,'notes'=>'Fictional classroom example. No attachment has been uploaded.','archived'=>false]);
        }
        ComplianceRequirement::create(['title'=>'Quarterly Accomplishment Report (sample)','agency'=>'DILG','due'=>$today->copy()->subDays(2)->toDateString(),'officer'=>$admin->name,'status'=>'Incomplete','activity_id'=>$b->id,'items'=>[['text'=>'Accomplishment report','done'=>true],['text'=>'Attendance report','done'=>false]]]);
        ComplianceRequirement::create(['title'=>'Financial Report (sample)','agency'=>'COA','due'=>$today->copy()->addDays(3)->toDateString(),'officer'=>$admin->name,'status'=>'Incomplete','activity_id'=>$a->id,'items'=>[['text'=>'Receipts','done'=>true],['text'=>'Supporting documents','done'=>false]]]);
        ComplianceRequirement::create(['title'=>'Annual Youth Investment Plan (sample)','agency'=>'City office','due'=>$today->copy()->addDays(9)->toDateString(),'officer'=>$admin->name,'status'=>'Incomplete','items'=>[['text'=>'Approved plan','done'=>true],['text'=>'Budget resolution','done'=>true]]]);
        $session=AttendanceSession::create(['title'=>'Basketball League Opening (sample)','date'=>$a->date,'activity_id'=>$a->id]);
        foreach([['Sample participant 01','Present','08:02'],['Sample participant 02','Late','08:26'],['Sample participant 03','Absent',null]] as $row) AttendanceRecord::create(['session_id'=>$session->id,'name'=>$row[0],'type'=>'Participant','status'=>$row[1],'time'=>$row[2]]);
        Expense::create(['title'=>'Sports equipment (sample)','activity_id'=>$a->id,'category'=>'Supplies','amount'=>18500,'date'=>$a->date]);
        Expense::create(['title'=>'Venue and refreshments (sample)','activity_id'=>$a->id,'category'=>'Event expenses','amount'=>14000,'date'=>$a->date]);
    }
}
