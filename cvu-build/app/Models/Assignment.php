<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Assignment extends Model {
 protected $guarded=['id'];
 public function user(){return $this->belongsTo(User::class);}
 public function attendances(){return $this->hasMany(Attendance::class);}
 public function journals(){return $this->hasMany(Journal::class);}
 public function feedbackEntries(){return $this->hasMany(AssignmentFeedbackEntry::class)->latest('id');}
 public function journalThresholds():array{return [1=>0,2=>(int)ceil($this->required_minutes/3),3=>(int)ceil($this->required_minutes*2/3),4=>$this->required_minutes];}
 public function approvedMinutes():int{return (int)$this->attendances()->where('status','approved')->sum('minutes');}
}
