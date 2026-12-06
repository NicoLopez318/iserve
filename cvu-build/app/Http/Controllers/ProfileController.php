<?php
namespace App\Http\Controllers;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Hash,Storage};
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
class ProfileController extends Controller {
 public function setup(Request $r){
  $nameParts=$this->namePartsFor($r->user());
  $selectedCourse=old('course',$r->user()->course);
  $courses=collect([$selectedCourse])
   ->merge(config('portal.courses',[]))
   ->merge(User::where('account_type','student')->whereNotNull('course')->where('course','<>','')
    ->distinct()->orderBy('course')->pluck('course'))
   ->push($selectedCourse)
   ->filter(fn($course)=>is_string($course)&&filled($course)&&$course!=='__other__')
   ->unique(fn($course)=>mb_strtoupper($course))->sort(SORT_NATURAL|SORT_FLAG_CASE);
  $enrollmentForm=$r->user()->preferences['enrollment_form']??null;
  $requiresEnrollmentForm=$r->user()->account_type==='student'&&(blank($enrollmentForm['path']??null)||($enrollmentForm['status']??null)==='rejected');
  return view('auth.profile',compact('courses','selectedCourse','enrollmentForm','requiresEnrollmentForm','nameParts'));
 }
 public function show(Request $r){
  $u=$r->user();
  return view('account.profile',compact('u'));
 }
 public function save(Request $r){
  $u=$r->user();
  $this->fillLegacyNameParts($r);
  $existingEnrollment=$u->preferences['enrollment_form']??null;
  $enrollmentRule=['nullable','file','mimes:pdf,jpg,jpeg,png','max:5120'];
  if($r->input('account_type')==='student'&&(blank($existingEnrollment['path']??null)||($existingEnrollment['status']??null)==='rejected'))$enrollmentRule[0]='required';
  $v=$r->validate(['last_name'=>'required|string|max:80','first_name'=>'required|string|max:80','middle_initial'=>'nullable|string|max:10','suffix'=>'nullable|string|max:20','account_type'=>['required',Rule::in(['student','employee','guardian'])],'student_id'=>['nullable','required_if:account_type,student','string','max:40',Rule::unique('users')->ignore($u->id)],'course'=>'nullable|required_if:account_type,student|string|max:100','year_level'=>'nullable|required_if:account_type,student|string|max:30','office'=>'nullable|required_if:account_type,employee|string|max:120','employee_id'=>'nullable|required_if:account_type,employee|string|max:40','ward_name'=>'nullable|required_if:account_type,guardian|string|max:120','ward_student_id'=>'nullable|required_if:account_type,guardian|string|max:40','phone'=>'nullable|string|max:30','avatar'=>'nullable|image|max:2048','enrollment_form'=>$enrollmentRule],['enrollment_form.required'=>'Upload your current Enrollment Form to verify that you are a bonafide UCU student.'],['enrollment_form'=>'Enrollment Form']);
  $nameParts=$this->normalizeNameParts($v);
  $v['name']=$this->formatFullName($nameParts);
  unset($v['last_name'],$v['first_name'],$v['middle_initial'],$v['suffix']);
  if(($v['course']??null)==='__other__'){
   $v['course']=$r->validate(['other_course'=>'required|string|max:100|not_in:__other__'],[],['other_course'=>'course'])['other_course'];
  }
  foreach(['student_id','course','office','employee_id','ward_name','ward_student_id'] as $field){
   if(isset($v[$field])&&is_string($v[$field]))$v[$field]=mb_strtoupper(trim($v[$field]));
  }
  unset($v['avatar'],$v['enrollment_form']);
  if($r->hasFile('avatar'))$v['avatar']=$r->file('avatar')->store('avatars','public');
  $newEnrollment=null;$oldEnrollmentPath=$existingEnrollment['path']??null;
  $preferences=[...($u->preferences??[]),'name_parts'=>$nameParts];
  try {
   if($r->hasFile('enrollment_form')){
    $upload=$r->file('enrollment_form');$path=$upload->store('enrollment-forms');
    if(!$path)throw ValidationException::withMessages(['enrollment_form'=>'The Enrollment Form could not be saved. Please choose the file again.']);
    $newEnrollment=['path'=>$path,'name'=>$upload->getClientOriginalName(),'size'=>$upload->getSize(),'uploaded_at'=>now()->toIso8601String(),'status'=>'pending'];
    $preferences=[...$preferences,'enrollment_form'=>$newEnrollment];
    }
   $u->update([...$v,'preferences'=>$preferences,'profile_complete'=>true]);
  } catch(\Throwable $error) {
   if($newEnrollment)Storage::delete($newEnrollment['path']);
   throw $error;
  }
  if($newEnrollment&&$oldEnrollmentPath&&$oldEnrollmentPath!==$newEnrollment['path'])Storage::delete($oldEnrollmentPath);
  if($newEnrollment&&($existingEnrollment['status']??null)!=='pending')\App\Support\StaffAlerts::role('admin','Bonafide verification pending: '.$u->name,'/workspace/student-verifications?review='.$u->id);
  return redirect('/home')->with('success','Profile saved. Enrollment Form submitted for bonafide student verification.');
 }
 public function settings(Request $r){
  $r->validate(['current_password'=>'nullable|required_with:password|current_password','password'=>'nullable|min:10|confirmed','two_factor'=>'nullable|boolean']);
  $u=$r->user();
  if($r->filled('password'))$u->password=$r->password;
  if($r->boolean('two_factor')&&!$u->hasVerifiedEmail())return back()->withErrors(['two_factor'=>'Verify your email before enabling sign-in codes.']);
  $u->two_factor=$r->boolean('two_factor');
  $u->preferences=[...($u->preferences??[]),'email'=>$r->boolean('email_notifications'),'in_app'=>$r->boolean('in_app_notifications')];
  $u->save();return back()->with('success','Settings saved.');
 }

 private function fillLegacyNameParts(Request $r):void {
  if($r->filled('first_name')||$r->filled('last_name')||!$r->filled('name'))return;
  $r->merge($this->splitName((string)$r->input('name')));
 }

 private function namePartsFor(User $u):array {
  $parts=$u->preferences['name_parts']??null;
  if(is_array($parts)&&filled($parts['first_name']??null)&&filled($parts['last_name']??null))return $parts;
  if(blank($u->name)||strcasecmp(trim((string)$u->name),trim((string)$u->username))===0)return ['last_name'=>'','first_name'=>'','middle_initial'=>'','suffix'=>''];
  return $this->splitName((string)$u->name);
 }

 private function splitName(string $name):array {
  $name=trim(preg_replace('/\s+/u',' ',$name));
  if(str_contains($name,',')){
   [$last,$given]=array_pad(explode(',',$name,2),2,'');
   $tokens=preg_split('/\s+/u',trim($given),-1,PREG_SPLIT_NO_EMPTY);
   return ['last_name'=>trim($last),'first_name'=>(string)array_shift($tokens),'middle_initial'=>implode(' ', $tokens),'suffix'=>''];
  }
  $tokens=preg_split('/\s+/u',$name,-1,PREG_SPLIT_NO_EMPTY);
  $last=(string)array_pop($tokens);
  return ['last_name'=>$last,'first_name'=>(string)array_shift($tokens),'middle_initial'=>implode(' ', $tokens),'suffix'=>''];
 }

 private function normalizeNameParts(array $values):array {
  return ['last_name'=>mb_strtoupper(trim(preg_replace('/\s+/u',' ',(string)$values['last_name']))),'first_name'=>mb_strtoupper(trim(preg_replace('/\s+/u',' ',(string)$values['first_name']))),'middle_initial'=>mb_strtoupper(trim(preg_replace('/\s+/u',' ',(string)($values['middle_initial']??'')))),'suffix'=>mb_strtoupper(trim(preg_replace('/\s+/u',' ',(string)($values['suffix']??''))))];
 }

 private function formatFullName(array $parts):string {
  $middle=$parts['middle_initial']!==''?mb_strtoupper(rtrim($parts['middle_initial'],'.')).'.':'';
  $given=trim($parts['first_name'].' '.($middle?:''));
  return trim($parts['last_name'].', '.$given.($parts['suffix']!==''?' '.$parts['suffix']:''));
 }
}


