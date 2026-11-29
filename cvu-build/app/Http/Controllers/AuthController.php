<?php
namespace App\Http\Controllers;
use App\Models\User;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth,Hash,Password,Mail,Http,Log};
use Illuminate\Support\Str;
class AuthController extends Controller {
 public function login(Request $r){
  $v=$r->validate(['login'=>'required|string|max:255','password'=>'required|string']);
  $field=filter_var($v['login'],FILTER_VALIDATE_EMAIL)?'email':'username';
  $u=User::where($field,$v['login'])->first();
  if(!$u||!Hash::check($v['password'],$u->password)){
   if($r->routeIs('mobile.cvu.*'))throw \Illuminate\Validation\ValidationException::withMessages(['login'=>'The account or password is incorrect.']);
   return back()->withErrors(['login'=>'The account or password is incorrect.'])->onlyInput('login');
  }
  if($r->routeIs('mobile.cvu.*'))abort_unless($u->account_type==='student'&&!$u->isStaff(),403,'Use a student account to sign in.');
  if($u->two_factor){
   $code=(string)random_int(100000,999999);
   $r->session()->put('challenge',['user'=>$u->id,'hash'=>Hash::make($code),'expires'=>time()+600,'remember'=>$r->boolean('remember')]);
   Mail::raw("Your iServe sign-in code is ".$code.". It expires in 10 minutes.",fn($m)=>$m->to($u->email)->subject('iServe sign-in code'));
   if($r->routeIs('mobile.cvu.*'))return response()->json(['challenge'=>true])->header('Cache-Control','private, no-store');
   return redirect('/two-factor');
  }
  Auth::login($u,$r->boolean('remember'));$r->session()->regenerate();
  if($r->routeIs('mobile.cvu.*'))return app(MobileCvuController::class)->session($r);
  if(!$u->isStaff()&&!$u->hasVerifiedEmail())return redirect()->route('verification.notice');
  return redirect()->intended($u->isStaff()?'/staff':'/');
 }
 public function challenge(Request $r){
  $r->validate(['code'=>'required|digits:6']);$c=$r->session()->get('challenge');
  if(!$c||$c['expires']<time()||!Hash::check($r->code,$c['hash'])){
   if($r->routeIs('mobile.cvu.*'))throw \Illuminate\Validation\ValidationException::withMessages(['code'=>'Incorrect or expired code.']);
   return back()->withErrors(['code'=>'Incorrect or expired code.']);
  }
  $u=User::findOrFail($c['user']);Auth::login($u,$c['remember']);$r->session()->forget('challenge');$r->session()->regenerate();
  if($r->routeIs('mobile.cvu.*'))return app(MobileCvuController::class)->session($r);
  return redirect($u->isStaff()?'/staff':'/');
 }
 public function register(Request $r){
  $r->merge(['email'=>strtolower(trim((string)$r->email))]);
  $v=$r->validate(['email'=>'required|email|max:255|unique:users','username'=>'required|alpha_dash|min:3|max:50|unique:users','password'=>'required|confirmed|min:10']);
  $u=User::create([...$v,'name'=>$v['username'],'role'=>'student','account_type'=>'student']);
  Auth::login($u);
  $r->session()->regenerate();
  return $this->sendVerificationEmail($u);
 }
 public function resendVerification(Request $r){
  $user=$r->user();
  if($user->hasVerifiedEmail())return redirect()->route('verification.notice');
  return $this->sendVerificationEmail($user);
 }
 public function verifyEmail(EmailVerificationRequest $r){
  $r->fulfill();
  if(!$r->user()->profile_complete){
   return redirect('/profile/setup')->with('success','Email verified. Complete your profile to continue.');
  }
  return redirect()->intended('/#services');
 }
 private function sendVerificationEmail(User $user){
  $page=redirect()->route('verification.notice');
  $mailer=config('mail.default');
  $failure='We could not send the verification email. Try resending it, or contact the CSLD office if the problem continues.';

  if(!app()->environment(['local','testing'])&&in_array($mailer,['log','array'],true)){
   Log::warning('Verification email requires a delivery mailer',['user_id'=>$user->id,'mailer'=>$mailer]);
   return $page->withErrors(['verification'=>$failure]);
  }
  try{
   $user->sendEmailVerificationNotification();
  }catch(\Throwable $error){
   Log::warning('Verification email delivery failed',[
    'user_id'=>$user->id,'mailer'=>$mailer,'exception_type'=>$error::class,'exception_code'=>$error->getCode(),
   ]);
   return $page->withErrors(['verification'=>$failure]);
  }
  $message=app()->isLocal()&&$mailer==='log'
   ?'The verification link was written to the local mail log.'
   :'Verification email sent.';
  return $page->with('success',$message);
 }
 public function logout(Request $r){Auth::logout();$r->session()->invalidate();$r->session()->regenerateToken();if($r->routeIs('mobile.cvu.*'))return response()->noContent();return redirect('/login');}
 public function forgot(Request $r){$r->validate(['email'=>'required|email']);Password::sendResetLink($r->only('email'));return back()->with('success','If this email is registered, a reset link has been sent.');}
 public function reset(Request $r){
  $r->validate(['token'=>'required','email'=>'required|email','password'=>'required|confirmed|min:10']);
  $status=Password::reset($r->only('email','password','password_confirmation','token'),function(User $u,string $p){$u->forceFill(['password'=>$p,'remember_token'=>Str::random(60)])->save();});
  return $status===Password::PASSWORD_RESET?redirect('/login')->with('success',__($status)):back()->withErrors(['email'=>__($status)]);
 }
 public function google(Request $r){
  $this->requireCondition(config('services.google.client_id'),503,'Google sign-in needs an administrator to configure OAuth credentials.');
  $state=Str::random(40);$r->session()->put('google_state',$state);
  return redirect('https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query(['client_id'=>config('services.google.client_id'),'redirect_uri'=>url('/auth/google/callback'),'response_type'=>'code','scope'=>'openid email profile','state'=>$state,'prompt'=>'select_account']));
 }
 public function googleCallback(Request $r){
  $this->requireCondition($r->state&&hash_equals((string)$r->session()->pull('google_state'),(string)$r->state),403);
  $token=Http::asForm()->post('https://oauth2.googleapis.com/token',['code'=>$r->code,'client_id'=>config('services.google.client_id'),'client_secret'=>config('services.google.client_secret'),'redirect_uri'=>url('/auth/google/callback'),'grant_type'=>'authorization_code'])->throw()->json();
  $info=Http::withToken($token['access_token'])->get('https://openidconnect.googleapis.com/v1/userinfo')->throw()->json();
  $this->requireCondition($info['email_verified']??false,403);
  $u=User::where('email',$info['email'])->first();
  if($u?->two_factor)return redirect('/login')->withErrors(['login'=>'Use your password and sign-in code for this protected account.']);
  $u??=User::create(['email'=>$info['email'],'name'=>$info['name']??'Student','username'=>'user_'.Str::lower(Str::random(12)),'password'=>Str::random(64),'role'=>'student','account_type'=>'student','email_verified_at'=>now()]);
  Auth::login($u);$r->session()->regenerate();return redirect($u->isStaff()?'/staff':'/');
 }
}

