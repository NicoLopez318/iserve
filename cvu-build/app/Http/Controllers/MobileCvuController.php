<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MobileCvuController extends Controller
{
    public function session(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'csrf' => $request->session()->token(),
            'signed_in' => $user !== null,
            'email_verified' => $user?->hasVerifiedEmail() ?? false,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function records(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->account_type === 'student' && !$user->isStaff(), 403);
        $confirmed = (bool) $user->values_verified_at;
        $records = $confirmed ? $user->assignments()
            ->whereIn('status', ['active', 'completed'])
            ->with(['attendances' => fn ($query) => $query->where('user_id', $user->id)->latest('time_in'), 'journals', 'feedbackEntries'])
            ->latest('id')->get()->map(fn (Assignment $assignment) => $this->record($assignment)) : [];

        return response()->json([
            'name' => $user->name,
            'student_id_confirmed' => $confirmed,
            'records' => $records,
        ])->header('Cache-Control', 'private, no-store');
    }

    private function record(Assignment $assignment): array
    {
        $approved = (int) $assignment->attendances->where('status', 'approved')->sum('minutes');
        $journals = $assignment->journals->keyBy('module');

        return [
            'id' => $assignment->id,
            'number' => $assignment->record_number,
            'offense' => $assignment->offense,
            'severity' => $assignment->severity,
            'department' => $assignment->department,
            'supervisor' => $assignment->supervisor,
            'status' => $assignment->status,
            'approved_minutes' => $approved,
            'required_minutes' => $assignment->required_minutes,
            'feedback' => $assignment->feedbackEntries->pluck('message')->values(),
            'attendance' => $assignment->attendances->map(fn ($entry) => [
                'id' => $entry->id,
                'time_in' => $entry->time_in?->toIso8601String(),
                'time_out' => $entry->time_out?->toIso8601String(),
                'minutes' => $entry->minutes,
                'status' => $entry->status,
                'review_note' => $entry->review_note,
            ]),
            'modules' => collect($assignment->journalThresholds())->map(function ($threshold, $module) use ($journals, $approved) {
                $journal = $journals->get($module);

                return [
                    'module' => $module,
                    'title' => config('portal.journals.'.$module),
                    'required_minutes' => $threshold,
                    'unlocked' => $approved >= $threshold,
                    'status' => $journal?->status,
                    'answer' => $journal?->answer,
                ];
            })->values(),
        ];
    }
}
