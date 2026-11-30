<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Report extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array { return ['snapshot' => 'array']; }
    public function user() { return $this->belongsTo(User::class); }
    public function reviewer() { return $this->belongsTo(User::class, 'reviewed_by'); }

    public function reportingPeriodLabel(): ?string
    {
        $from = $this->snapshot['date_from'] ?? null;
        $to = $this->snapshot['date_to'] ?? null;
        if (!$from || !$to) return null;

        $start = \Carbon\CarbonImmutable::parse($from);
        $end = \Carbon\CarbonImmutable::parse($to);
        return $start->format($start->isSameYear($end) ? 'M j' : 'M j, Y').' – '.$end->format($start->isSameMonth($end) ? 'j, Y' : 'M j, Y');
    }

    public static function reportingMonth(?string $from, ?string $to): ?string
    {
        $format = '/\A[1-9][0-9]{3}-(?:0[1-9]|1[0-2])-[0-9]{2}\z/';
        if (!preg_match($format, $from ?? '') || !preg_match($format, $to ?? '')) return null;

        $month = substr($from, 0, 7);
        return $month === substr($to, 0, 7) ? $month : null;
    }
}
