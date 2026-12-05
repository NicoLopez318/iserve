<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
class ServiceRequest extends Model {
 public function scopeOrganizationSubmissions(Builder $query):Builder {
  return $query->whereIn('kind',['activity','achievement'])->where(fn(Builder $submissions)=>$submissions
   ->whereNotNull('details->organization_id')->orWhereHas('user',fn(Builder $users)=>$users->whereNotNull('organization_id')));
 }
 public const MEMBERSHIP_STATUSES=[
  'pending'=>'New','in_review'=>'For Review','needs_revision'=>'Incomplete','unit_approved'=>'Unit Approved',
  'awaiting_admin'=>'Under Admin Review','approved'=>'Approved','rejected'=>'Declined','cancelled'=>'Cancelled',
 ];
 public const COMPLAINT_STATUSES=[
  'pending'=>'For Review','in_review'=>'Under Unit Review','needs_revision'=>'For Compliance',
  'unit_approved'=>'Unit Approved','awaiting_admin'=>'Under Admin Review','approved'=>'Resolved',
  'rejected'=>'Declined','cancelled'=>'Cancelled',
 ];
 public const LOST_FOUND_TYPES=['lost'=>'Lost Report','found'=>'Found Report'];
 public const LOST_FOUND_STATUSES=[
  'pending'=>'New','in_review'=>'For Review','needs_revision'=>'For Compliance',
  'unit_approved'=>'Unit Approved','awaiting_admin'=>'Under Admin Review','approved'=>'All Approved','claim_pending'=>'Claim Pending',
  'released'=>'Released','rejected'=>'Declined','cancelled'=>'Cancelled',
 ];
 public const READMISSION_STATUSES=[
  'pending'=>'New','in_review'=>'For Review','interview_scheduled'=>'Interview Scheduled',
  'needs_revision'=>'Awaiting Information','unit_approved'=>'Unit Approved','awaiting_admin'=>'Under Admin Review',
  'approved'=>'Approved','released'=>'Released','rejected'=>'Declined','cancelled'=>'Cancelled',
 ];
 public const ID_REPLACEMENT_STATUSES=[
  'pending'=>'For Review','in_review'=>'Under Review','needs_revision'=>'Awaiting Information',
  'unit_approved'=>'Verified','awaiting_admin'=>'Under Admin Review','approved'=>'Approved',
  'pending_release'=>'Pending Release','released'=>'Released','rejected'=>'Declined','cancelled'=>'Cancelled',
 ];
 public const CLEARANCE_APPOINTMENT_STATUSES=[
  'pending'=>'Pending','confirmed'=>'Confirmed','awaiting_requirements'=>'Awaiting Requirements',
  'under_review'=>'Under Review','completed'=>'Completed','cancelled'=>'Cancelled','rejected'=>'Rejected',
 ];

 public function clearanceAppointmentStatus():string
 {
  return match($this->status){
   'approved'=>'completed',
   'needs_revision'=>'awaiting_requirements',
   'unit_approved','awaiting_admin'=>'under_review',
   'cancelled','rejected'=>$this->status,
   default=>($this->details['appointment_status']??null)==='confirmed'?'confirmed':'pending',
  };
 }

 public function scopeWithClearanceAppointmentStatus(Builder $query,string $status):Builder
 {
  return match($status){
   'pending'=>$query->whereIn('status',['pending','in_review'])->where(fn($q)=>$q->whereNull('details->appointment_status')
    ->orWhere('details->appointment_status','<>','confirmed')),
   'confirmed'=>$query->whereIn('status',['pending','in_review'])->where('details->appointment_status','confirmed'),
   'completed'=>$query->where('status','approved'),
   'awaiting_requirements'=>$query->where('status','needs_revision'),
   'under_review'=>$query->whereIn('status',['unit_approved','awaiting_admin']),
   default=>$query->where('status',$status),
  };
 }
 public const PROPOSAL_CHECKLIST=[
  'Pre-Activity'=>['pre_intent','pre_matrix','pre_evaluation','pre_resolution','pre_budget'],
  'Post-Activity'=>['post_documentation','post_narrative','post_evaluation','post_financial','post_attendance'],
 ];
 protected $guarded=['id'];
 protected function casts():array{return ['details'=>'array','files'=>'array','reviewed_at'=>'datetime'];}
 public function user(){return $this->belongsTo(User::class);}
 public function reviewer(){return $this->belongsTo(User::class,'reviewed_by');}
 public function scopeAwaitingRelease(Builder $query):Builder{
  return $query->where('status','approved')
   ->where(fn($items)=>$items->whereNull('details->released')->orWhere('details->released',false));
 }
 public function lostFoundStatus():string{
  return match(true){
   !empty($this->details['released'])=>'released',
   $this->status==='approved'=>'claim_pending',
   default=>$this->status,
  };
 }
 public function readmissionQueueStatus():string {
  return in_array($this->status,['pending','in_review'],true)&&filled($this->details['interview_at']??null)
   ? 'interview_scheduled':$this->status;
 }
 public function scopeWithReadmissionQueueStatus(Builder $query,string $status):Builder {
  if($status==='interview_scheduled'){
   return $query->where(fn($items)=>$items->where('status','interview_scheduled')
    ->orWhere(fn($scheduled)=>$scheduled->whereIn('status',['pending','in_review'])
     ->whereNotNull('details->interview_at')->where('details->interview_at','<>','')));
  }
  return $query->where('status',$status)->when(in_array($status,['pending','in_review'],true),
   fn($unscheduled)=>$unscheduled->where(fn($items)=>$items->whereNull('details->interview_at')->orWhere('details->interview_at','')));
 }
 public function complaintType():?string {
  $customType=$this->details['other_complaint']??null;
  return filled($customType)?$customType:($this->details['complaint_type']??null);
 }
 public function canEditComplaintContact():bool {
  return $this->kind==='complaint'&&in_array($this->status,['pending','in_review','needs_revision'],true);
 }
 public function canMarkIdReprinted():bool {
  return $this->kind==='id-replacement'&&$this->status==='approved'
   &&empty($this->details['reprinted_at'])&&empty($this->details['released']);
 }
 public function idReplacementQueueStatus():string {
  return match(true){
   $this->status==='released'||($this->status==='approved'&&!empty($this->details['released']))=>'released',
   $this->status==='approved'&&filled($this->details['reprinted_at']??null)=>'pending_release',
   default=>$this->status,
  };
 }
 public function scopeWithIdReplacementQueueStatus(Builder $query,string $status):Builder {
  return match($status){
   'released'=>$query->where(fn($items)=>$items->where('status','released')
    ->orWhere(fn($approved)=>$approved->where('status','approved')->where('details->released',true))),
   'pending_release'=>$query->awaitingRelease()->whereNotNull('details->reprinted_at')->where('details->reprinted_at','<>',''),
   'approved'=>$query->awaitingRelease()->where(fn($items)=>$items->whereNull('details->reprinted_at')->orWhere('details->reprinted_at','')),
   default=>$query->where('status',$status),
  };
 }
 public function attachmentPath(string $key):?string{
  $file=$this->files[$key]??null;
  $path=is_array($file)?($file['path']??null):$file;
  return is_string($path)&&trim($path)!==''?$path:null;
 }
 public static function kinds():array{return ['scholarship'=>'Scholarship Application','leadership'=>'Leadership Application','complaint'=>'Complaints','lost'=>'Lost Item','found'=>'Found Item','readmission'=>'Readmission','id-replacement'=>'ID Replacement','clearance'=>'Clearance Appointment','seminar'=>'Seminars','activity'=>'Organization Activity Proposal','achievement'=>'Submit Achievement','organization-deletion'=>'Organization Deletion Request'];}
 public function office():string{return in_array($this->kind,['scholarship'])?'sfu_head':(in_array($this->kind,['leadership','activity','achievement','organization-deletion'])?'slu_head':'cvu_head');}
 public function reviewActions(User $actor):array{
  if($this->kind==='organization-deletion')return $actor->role==='assistant'&&in_array($this->status,['pending','in_review'],true)
   ?['awaiting_admin'=>'Approve & Forward to Admin','rejected'=>'Reject']
   :($actor->role==='admin'&&$this->status==='awaiting_admin'?['approved'=>'Approve Organization Deletion','rejected'=>'Reject']:[]);
  if($actor->role==='admin')return $this->status==='awaiting_admin'?['approved'=>'Final approval','needs_revision'=>'Return for revision','rejected'=>'Reject']:[];
  if($actor->role==='assistant')return match($this->status){
   'pending','in_review'=>['needs_revision'=>'Return for revision'],
   'unit_approved'=>['awaiting_admin'=>'Forward to admin','needs_revision'=>'Return for revision'],
   default=>[],
  };
  if($actor->role!==$this->office())return [];
  return match($this->status){
   'pending'=>['in_review'=>'Start unit review','unit_approved'=>'Approve at unit level','needs_revision'=>'Return for revision','rejected'=>'Reject'],
   'in_review'=>['unit_approved'=>'Approve at unit level','needs_revision'=>'Return for revision','rejected'=>'Reject'],
   default=>[],
  };
 }
}
