<?php
namespace App\Http\Controllers;
use App\Models\{User,ServiceRequest,Assignment,Attendance,Journal,Event,Organization,Point,Post};
use App\Support\PortalContent;
use App\Support\ActivityDocumentReminders;
use App\Support\SubmissionDocumentReminders;
use App\Support\AttendanceWatermark;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Storage};
class PortalController extends Controller {
 public function home(Request $r){return redirect($r->query('choose')==='lost-found'?'/lost-found':'/');}
 public function submissions(Request $r){
  $u=$r->user();
  $this->requireCondition($u->account_type==='student'&&!$u->isStaff(),403);
  $requests=$u->requests()->latest('id')->get();
  $submissionReminders=SubmissionDocumentReminders::sync($u);
  $missingByRequest=[];
  foreach($requests as $request)$missingByRequest[$request->id]=SubmissionDocumentReminders::missingDocuments($request);
  return view('portal.submissions',compact('requests','submissionReminders','missingByRequest'));
 }
 public function page(Request $r,string $portal,string $page='dashboard'){
  $this->requireCondition(in_array($portal,['values','leadership','scholar']),404);
  $this->requireCondition(in_array($page,['dashboard','violations','community-service','journal','profile','settings','events','organization','members','leaderboards','propose','archives','tuition'])||($portal==='leadership'&&$page==='notifications'),404);
  $this->requireCondition($r->user()->account_type==='student'||$r->user()->isStaff(),403);
  $u=$r->user();
  $submissionReminders=SubmissionDocumentReminders::sync($u);
  if($portal==='values'&&!$u->values_verified_at)return redirect('/community-link');

  if($portal==='scholar'&&!$u->isStaff()&&!$u->hasScholarPortalAccess())return redirect('/scholar/information');
  if($portal==='leadership'&&!$u->isStaff()&&!$u->organization_id){
   $pending=$u->requests()->where('kind','leadership')->whereIn('status',['pending','in_review','unit_approved','awaiting_admin'])->latest()->first();
   return redirect($pending?'/leadership/submitted/'.$pending->id:'/apply/leadership');
  }
  if($page==='notifications'){
   $announcements=PortalContent::leadershipNotifications($u);
   PortalContent::markLeadershipNotificationsSeen($u,$announcements);
   $activityReminders=ActivityDocumentReminders::forStudent($u);
   return view('portal.leadership-notifications',compact('portal','page','announcements','activityReminders','submissionReminders'));
  }
  $activityReminders=$portal==='leadership'&&$page==='propose'?ActivityDocumentReminders::forStudent($u):[];
  $events=Event::where('status','published')->orderBy('starts_at')->get();
  $archivedEvents=$portal==='leadership'&&$page==='archives'
   ?Event::where('status','completed')->orderByDesc('ends_at')->orderByDesc('id')->get()
   :collect();
  $attendances=Attendance::where('user_id',$u->id)->with('event')->latest()->get();
  $eventPoints=collect();
  if($portal==='leadership'&&in_array($page,['events','archives'],true)){
   $sources=$attendances->where('status','approved')->filter(fn($record)=>$record->event?->type==='leadership')
    ->map(fn($record)=>'attendance:'.$record->id);
   if($sources->isNotEmpty())$eventPoints=Point::where('user_id',$u->id)->whereIn('source',$sources)->pluck('amount','source');
  }
  $assignments=collect();
  $assignment=null;
  $openServiceSession=null;
  $blockedAssignmentIds=collect();
  if($portal==='values'){
   $assignments=$u->assignments()->withSum(['attendances as verified_minutes'=>fn($query)=>$query->where('status','approved')],'minutes')->latest('id')->get();
   $active=$assignments->where('status','active');
   $completed=$assignments->where('status','completed');
   if($active->isEmpty()&&$completed->isEmpty())return redirect('/community-link');
   // Community service records are handled in sequence. The earliest active
   // violation stays available; later active violations remain locked until it
   // is completed. Keep completed records viewable for history.
   $orderedAssignments=$assignments->sortBy(fn($record)=>[$record->created_at?->timestamp??0,$record->id])->values();
   $firstActiveIndex=$orderedAssignments->search(fn($record)=>$record->status==='active');
   if($firstActiveIndex!==false){
    $blockedAssignmentIds=$orderedAssignments->slice($firstActiveIndex+1)
     ->filter(fn($record)=>$record->status==='active')->pluck('id')->values();
   }
   $openServiceSession=$attendances->first(fn($entry)=>$entry->status==='in_progress'&&$entry->time_in&&!$entry->time_out&&$active->contains('id',$entry->assignment_id));
   if($r->filled('assignment')){
    $r->validate(['assignment'=>'integer|min:1']);
    $assignment=$assignments->firstWhere('id',$r->integer('assignment'));
    abort_unless($assignment,404);
    abort_unless(!$blockedAssignmentIds->contains((int)$assignment->id),422,'Finish your earlier active violation before opening a later one.');
   }else{
    $assignment=$active->firstWhere('id',$openServiceSession?->assignment_id)
     ??($firstActiveIndex!==false?$orderedAssignments->get($firstActiveIndex):$completed->first());
   }
  }
  $minutes=(int)($assignment?->verified_minutes??0);
  if($page==='community-service')$assignment?->load('feedbackEntries.author');
  $requests=$u->requests()->latest()->get();
  $leaders=User::where('account_type','student')->select('users.*')->selectSub(Point::selectRaw('COALESCE(SUM(amount),0)')->whereColumn('points.user_id','users.id'),'xp')->orderByDesc('xp')->limit(50)->get();
  $organizationLeaders=collect();
  if($portal==='leadership'&&in_array($page,['dashboard','leaderboards'],true)){
   $organizationLeaders=Organization::visibleInStudentPortal()->select('organizations.*')->selectSub(
    Point::join('users','users.id','=','points.user_id')->whereColumn('users.organization_id','organizations.id')
     ->selectRaw('COALESCE(SUM(points.amount),0)'),'xp'
   )->orderByDesc('xp')->orderBy('name')->orderBy('id')->get();
  }
  $xp=Point::where('user_id',$u->id)->sum('amount');
  $organization=$u->organization()->first();
  $posts=$organization?->posts()->with(['user','comments.user'])->latest()->get()??collect();
  $organizationAchievements=$organization
   ? ServiceRequest::with('user')->where('kind','achievement')->where('status','approved')
    ->whereHas('user',fn($query)=>$query->where('organization_id',$organization->id))
    ->latest()->get()
   : collect();
  $scholarship=$requests->first(fn($q)=>$q->kind==='scholarship'&&$q->status==='approved');
  $scholarEnrollment=$requests->first(fn($q)=>$q->kind==='scholarship'&&in_array($q->status,['unit_approved','awaiting_admin','approved']));
  $settings=DB::table('settings')->pluck('value','key');
  $fees=['Tuition Fee'=>(int)($settings['tuition']??2000000),'Laboratory Fee'=>(int)($settings['laboratory']??500000),'Miscellaneous Fee'=>(int)($settings['miscellaneous']??350000)];
  $rate=(int)($scholarship?->details['discount_rate']??0);$total=array_sum($fees);$discount=array_sum(array_map(fn($cents)=>(int)round($cents*$rate/100),$fees));
  return view('portal.page',compact('portal','page','u','assignments','assignment','blockedAssignmentIds','openServiceSession','minutes','events','archivedEvents','attendances','eventPoints','requests','leaders','organizationLeaders','xp','organization','posts','organizationAchievements','scholarship','scholarEnrollment','fees','rate','total','discount','activityReminders','submissionReminders'));
 }
 public function post(Request $r){
  $this->requireCondition($r->user()->organization_id,403);
  $values=$r->validate([
   'body'=>'required|string|min:3|max:3000',
   'image'=>'nullable|image|mimes:jpg,jpeg,png,gif,webp|max:5120',
  ]);
  $image=$r->file('image')?->store('organization-posts');
  try {
   Post::create([
    'organization_id'=>$r->user()->organization_id,'user_id'=>$r->user()->id,
    'body'=>$values['body'],'image'=>$image,
   ]);
  } catch (\Throwable $error) {
   if($image)Storage::delete($image);
   throw $error;
  }
  return back()->with('success','Post published.');
 }
 public function postImage(Request $r,Post $post){
  $this->requireCondition((int)$r->user()->organization_id===(int)$post->organization_id,403);
  abort_unless($post->image&&Storage::exists($post->image),404);
  return Storage::response($post->image,null,['Cache-Control'=>'private, max-age=3600']);
 }
 public function manageOrganization(Request $r){
  $user=$r->user();
  $this->requireCondition($user->canManageOrganization(),403);
  $organization=$user->organization()->with('members')->firstOrFail();
  return view('portal.organization-manage',[
   'portal'=>'leadership','page'=>'manage-organization','organization'=>$organization,'u'=>$user,
  ]);
 }
 public function updateOrganization(Request $r){
  $user=$r->user();
  $this->requireCondition($user->canManageOrganization(),403);
  $organization=$user->organization()->firstOrFail();
  $values=$r->validate([
   'name'=>'required|string|max:150|unique:organizations,name,'.$organization->id,
   'description'=>'nullable|string|max:3000',
  ]);
  $organization->update([
   'name'=>trim($values['name']),
   'description'=>filled($values['description']??null)?trim($values['description']):null,
  ]);
  return redirect('/portal/leadership/organization')->with('success','Organization details updated.');
 }
 public function moderators(Request $r){
  $u=$r->user();

  $org=$u->organization;$this->requireCondition($org,422,'Join an organization first.');
  $this->requireCondition($u->canManageOrganization(),403);
  $v=$r->validate(['moderators'=>'nullable|array|max:10','moderators.*'=>'integer|distinct']);$ids=$v['moderators']??[];
  $this->requireCondition($org->members()->whereIn('id',$ids)->count()===count($ids),422,'Choose members of your organization.');
  $org->update(['moderators'=>array_map('intval',$ids)]);return back()->with('success','Moderators updated.');
 }
 public function comment(Request $r,Post $post){
  $this->requireCondition($post->organization_id===$r->user()->organization_id,403);$r->validate(['body'=>'required|string|max:1000']);
  $post->comments()->create(['user_id'=>$r->user()->id,'body'=>$r->body]);return back()->with('success','Comment added.');
 }
 private function activeServiceAssignment(Request $r, ?int $openAssignmentId=null):Assignment
 {
  $active=$r->user()->assignments()->where('status','active')->lockForUpdate();
  $id=$r->integer('assignment_id')?:$openAssignmentId;
  $firstActive=(clone $active)->oldest('created_at')->oldest('id')->first();
  if($id){
   $selected=$active->findOrFail($id);
   // Do not let a student start work on a later violation while the earliest
   // active violation is still unfinished. An existing open session may still
   // be closed so legacy sessions cannot be stranded.
   $isOpenSession=$openAssignmentId!==null&&(int)$selected->id===$openAssignmentId;
   $this->requireCondition($isOpenSession||!$firstActive||(int)$selected->id===(int)$firstActive->id,422,
    'Finish your earlier active violation before opening a later one.');
   return $selected;
  }
  $this->requireCondition($firstActive,422,'No active community service record.');
  return $firstActive;
 }
 public function journal(Request $r){
  $r->validate(['assignment_id'=>'nullable|integer|min:1','module'=>'required|integer|between:1,4','answer'=>'required|string|min:30|max:10000']);
  $this->requireCondition($r->user()->values_verified_at,422,'Confirm your Student ID before submitting a journal.');
  DB::transaction(function()use($r){
   $a=$this->activeServiceAssignment($r);
   $required=$a->journalThresholds();
   $this->requireCondition($a->approvedMinutes()>=$required[$r->integer('module')],422,'This module is still locked.');
   $j=Journal::firstOrNew(['assignment_id'=>$a->id,'module'=>$r->integer('module')]);$this->rejectIf($j->exists&&$j->status==='approved',422,'An approved journal cannot be changed.');
   $resubmitted=$j->exists&&$j->status==='rejected';
   $j->fill(['answer'=>$r->answer,'status'=>'pending'])->save();
   if($j->wasRecentlyCreated||$resubmitted){
    \App\Support\StaffAlerts::role('cvu_head','Duty journal ready to review','/workspace/community#duty-journal',$resubmitted?'community_service_resubmitted':'community_service_updates');
   }
  });
  if($r->routeIs('mobile.cvu.*'))return response()->json(['message'=>'Journal sent for review.']);
  return back()->with('success','Journal sent for review.');
 }
 public function clock(Request $r){
  $r->validate(['assignment_id'=>'nullable|integer|min:1','action'=>'required|in:in,out']);
  $this->requireCondition($r->user()->values_verified_at,422,'Confirm your Student ID before recording service hours.');
  $proof=$this->attendanceProof($r,'required|image|max:5120');
  $photo=null;
  try{DB::transaction(function()use($r,$proof,&$photo){
   // Serialize clocks across all assignments for this student.
   User::lockForUpdate()->findOrFail($r->user()->id);
   $open=Attendance::where('user_id',$r->user()->id)->whereNotNull('assignment_id')
    ->whereNotNull('time_in')->whereNull('time_out')->where('status','in_progress')
    ->whereHas('assignment',fn($query)=>$query->where('status','active'))->lockForUpdate()->first();
   $a=$this->activeServiceAssignment($r,$r->action==='out'?$open?->assignment_id:null);
   if($r->action==='in'){
    $this->rejectIf($open,422,'Time out of your active duty session before starting another.');
    $this->rejectIf(Attendance::where('assignment_id',$a->id)->whereDate('time_in',today())->exists(),422,'Only one duty session per violation is allowed each day.');
    $photo=AttendanceWatermark::store($proof['photo'],'attendance','TIME IN',$r->user(),$proof['location']);
    $this->requireCondition($photo,422,'The Time In photo could not be saved. Please try again.');
    Attendance::create(['assignment_id'=>$a->id,'user_id'=>$r->user()->id,'time_in'=>now(),'photo_in'=>$photo,
     'check_in_location'=>$proof['location'],'status'=>'in_progress']);
   } else {
    $this->requireCondition($open,422,'Time in before timing out.');
    $this->requireCondition((int)$open->assignment_id===$a->id,422,'Time out from the same violation you timed in for.');
    $mins=min(480,max(0,(int)$open->time_in->diffInMinutes(now())));
    $photo=AttendanceWatermark::store($proof['photo'],'attendance','TIME OUT',$r->user(),$proof['location']);
    $this->requireCondition($photo,422,'The Time Out photo could not be saved. Please try again.');
    $open->update(['time_out'=>now(),'minutes'=>$mins,'photo_out'=>$photo,'check_out_location'=>$proof['location'],'status'=>'pending']);
    \App\Support\StaffAlerts::role('cvu_head','Community service attendance ready to verify','/workspace/community#attendance-verification','community_service_updates');
   }
  });}catch(\Throwable $error){
   if($photo)Storage::disk('local')->delete($photo);
   throw $error;
  }
  $message=$r->action==='in'?'Time in recorded.':'Time out recorded. Hours are awaiting staff verification.';
  if($r->routeIs('mobile.cvu.*'))return response()->json(['message'=>$message]);
  return back()->with('success',$message);
 }
 private function attendanceProof(Request $request,string $photoRules):array
 {
  try{
   $position=$request->validate([
    'photo'=>$photoRules,
    'latitude'=>'required|numeric|between:-90,90',
    'longitude'=>'required|numeric|between:-180,180',
    'location_accuracy'=>'required|numeric|between:0,10000000',
   ],[
    'photo.required'=>'Add a proof photo before recording attendance.',
    'latitude.required'=>'Allow location access and submit your attendance again.',
    'longitude.required'=>'Allow location access and submit your attendance again.',
    'location_accuracy.required'=>'Allow location access and submit your attendance again.',
   ]);
   return ['photo'=>$position['photo'],'location'=>[
    'latitude'=>round((float)$position['latitude'],6),
    'longitude'=>round((float)$position['longitude'],6),
    'accuracy_m'=>round((float)$position['location_accuracy'],1),
   ]];
  }finally{
   $input=$request->isJson()?$request->json():$request->request;
   foreach(['latitude','longitude','location_accuracy'] as $key)$input->remove($key);
  }
 }
 public function event(Request $r,Event $event){
  if($event->type==='seminar'&&$r->input('action')==='join')return redirect('/apply/seminar?event='.$event->id);
  if($event->type==='leadership')$this->requireCondition($r->user()->organization_id,403,'Your SLU membership must be accepted first.');
  $r->validate(['action'=>'required|in:join,in,out,reflection','reflection'=>'required_if:action,reflection|nullable|string|min:30|max:5000']);
  $proof=$event->type==='leadership'&&$r->input('action')==='in'
   ?$this->attendanceProof($r,'required|image|mimes:jpeg,jpg,png,webp|max:5120')
   :null;
  $photoPath=null;
  try{DB::transaction(function()use($r,$event,$proof,&$photoPath){
   $event=Event::lockForUpdate()->findOrFail($event->id);
   $this->requireCondition($event->status==='published'||($event->status==='completed'&&$event->type==='leadership'&&$r->action==='reflection'),422);
   $a=Attendance::where('user_id',$r->user()->id)->where('event_id',$event->id)->first();
   if($r->action==='join'){
    $this->rejectIf($a,422,'Already registered.');$this->rejectIf($event->starts_at->isPast(),422,'Registration has closed.');$this->rejectIf($event->attendances()->count()>=$event->capacity,422,'This event is full.');
    Attendance::create(['user_id'=>$r->user()->id,'event_id'=>$event->id]);return;
   }
   $this->requireCondition($a,422,'Register first.');
   if($r->action==='in'){
    $this->rejectIf($a->time_in,422,'Time in already recorded.');$this->requireCondition(now()->between($event->starts_at,$event->ends_at),422,'Attendance is available during the event.');
    $checkIn=['time_in'=>now(),'status'=>'in_progress'];
    if($proof){
     $photoPath=AttendanceWatermark::store($proof['photo'],'attendance/events','TIME IN - '.$event->title,$r->user(),$proof['location']);
     $this->requireCondition($photoPath,422,'The proof photo could not be saved. Please try again.');
     $checkIn['photo_in']=$photoPath;
     $checkIn['check_in_location']=$proof['location'];
    }
    $a->update($checkIn);
   }elseif($r->action==='out'){
    $this->requireCondition($a->time_in&&!$a->time_out,422);$this->requireCondition(now()->between($event->starts_at,$event->ends_at->copy()->addHour()),422,'The attendance window has closed.');
    $a->update(['time_out'=>now(),'minutes'=>max(0,(int)$a->time_in->diffInMinutes(now())),'status'=>'awaiting_reflection']);
   }else {
    $this->requireCondition($a->time_in&&$a->time_out&&$a->time_out->gte($a->time_in)&&in_array($a->status,['awaiting_reflection','rejected']),422,'Complete attendance first.');
    $resubmitted=$a->status==='rejected';
    $a->update(['reflection'=>$r->reflection,'status'=>'pending']);
    \App\Support\StaffAlerts::role('slu_head','Event attendance ready to verify: '.$event->title,'/workspace/events?attendance_event='.$event->id,
     $resubmitted?'event_resubmitted':'event_updates');
   }
  });}catch(\Throwable $error){
   if($photoPath)Storage::disk('local')->delete($photoPath);
   throw $error;
  }
  return back()->with('success',$proof?'Time In, location, and photo saved.':'Event participation updated.');
 }
 public function reviseAttendance(Request $r,Attendance $attendance){
  $this->requireCondition($r->user()->values_verified_at&&$attendance->user_id===$r->user()->id&&$attendance->assignment_id,403);
  $r->validate(['photo'=>'required|image|max:5120','explanation'=>'required|string|min:10|max:3000']);
  DB::transaction(function()use($r,$attendance){
   $assignment=$r->user()->assignments()->lockForUpdate()->find($attendance->assignment_id);
   $this->requireCondition($assignment?->status==='active',403,'An active service record is required.');
   $a=Attendance::lockForUpdate()->findOrFail($attendance->id);
   $this->requireCondition($a->status==='rejected'&&$a->time_out,422,'Only rejected duty sessions may be resubmitted.');
   $photo=AttendanceWatermark::store($r->file('photo'),'attendance','TIME OUT - RESUBMISSION',$r->user());
   $this->requireCondition($photo,422,'The evidence photo could not be saved. Please try again.');
   $a->update(['photo_out'=>$photo,'reflection'=>$r->explanation,'status'=>'pending']);
   \App\Support\StaffAlerts::role('cvu_head','Community service evidence resubmitted','/workspace/community#attendance-verification','community_service_resubmitted');
  });
  if($r->routeIs('mobile.cvu.*'))return response()->json(['message'=>'Evidence resubmitted for verification.']);
  return back()->with('success','Evidence resubmitted for verification.');
 }
}

