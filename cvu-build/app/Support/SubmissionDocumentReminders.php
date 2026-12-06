<?php

namespace App\Support;

use App\Models\{ServiceRequest, User};
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Finds student submissions that still need documents or a response to a
 * reviewer. The same reminder data is used by the dashboard, All Submissions
 * page, and database notifications so the messages stay consistent.
 */
final class SubmissionDocumentReminders
{
    private const OPEN_STATUSES = ['pending', 'in_review', 'needs_revision', 'unit_approved', 'awaiting_admin'];

    public static function forStudent(User $student): array
    {
        if ($student->isStaff() || $student->account_type !== 'student') {
            return [];
        }

        $reminders = [];
        $requests = $student->requests()
            ->whereIn('status', self::OPEN_STATUSES)
            ->latest('id')
            ->get();

        foreach ($requests as $request) {
            $missing = self::missingDocuments($request);
            $needsRevision = $request->status === 'needs_revision';
            if (!$missing && !$needsRevision) {
                continue;
            }

            $title = ServiceRequest::kinds()[$request->kind] ?? ucwords(str_replace('-', ' ', $request->kind));
            $url = '/requests/'.$request->id;
            $action = $needsRevision ? 'Review & resubmit' : 'View submission';
            if ($request->kind === 'activity' && $missing && $request->canEditActivityProposal($student)) {
                $url = route('activity.proposal.edit', $request).'#requirements';
                $action = 'Upload requirements';
            }

            $message = $missing
                ? 'Missing required documents: '.implode(', ', $missing).'.'
                : 'The reviewing office requested an update before this submission can continue.';
            if (filled($request->review_note)) {
                $message .= ' Note: '.$request->review_note;
            }

            $fingerprint = sha1(implode('|', [
                $request->id,
                $request->status,
                implode(',', $missing),
                (string) $request->review_note,
            ]));
            $reminders[] = [
                'key' => 'submission:'.$request->id.':'.$fingerprint,
                'request_id' => $request->id,
                'ticket' => $request->ticket,
                'title' => $title,
                'status' => $request->status,
                'url' => $url,
                'action' => $action,
                'documents' => $missing,
                'message' => $message,
            ];
        }

        // Include activity drafts and post-activity reports handled by the
        // existing activity-specific reminder rules, while avoiding duplicate
        // entries for the same proposal URL above.
        $knownUrls = array_column($reminders, 'url');
        foreach (ActivityDocumentReminders::forStudent($student) as $activity) {
            if (in_array($activity['url'], $knownUrls, true)) {
                continue;
            }
            $documents = $activity['documents'] ?? [];
            $message = $documents
                ? 'Missing required documents: '.implode(', ', $documents).'.'
                : 'Complete this activity submission before its next review step.';
            $reminders[] = [
                'key' => 'activity:'.sha1(json_encode($activity)),
                'request_id' => null,
                'ticket' => 'Activity reminder',
                'title' => $activity['title'],
                'status' => 'needs_revision',
                'url' => $activity['url'],
                'action' => $activity['action'],
                'documents' => $documents,
                'message' => $message,
            ];
            $knownUrls[] = $activity['url'];
        }

        return $reminders;
    }

    /**
     * Create one database notification for each distinct missing-document
     * state. Re-rendering a page will not create duplicate notifications.
     */
    public static function sync(User $student, ?array $reminders = null): array
    {
        $reminders ??= self::forStudent($student);
        if (!($student->preferences['in_app'] ?? true) || !$reminders) {
            return $reminders;
        }

        $existingKeys = $student->notifications()
            ->where('type', 'submission-reminder')
            ->get()
            ->map(fn ($notification) => data_get($notification->data, 'reminder_key'))
            ->filter()
            ->all();

        foreach ($reminders as $reminder) {
            if (in_array($reminder['key'], $existingKeys, true)) {
                continue;
            }

            $student->notifications()->create([
                'id' => (string) Str::uuid(),
                'type' => 'submission-reminder',
                'data' => [
                    'title' => 'Requirements reminder: '.$reminder['ticket'],
                    'message' => $reminder['message'],
                    'url' => $reminder['url'],
                    'reminder_key' => $reminder['key'],
                ],
            ]);
            $existingKeys[] = $reminder['key'];
        }

        return $reminders;
    }

    /**
     * Return human-readable labels for required documents that are not present
     * or whose stored file is no longer available.
     */
    public static function missingDocuments(ServiceRequest $request): array
    {
        $files = $request->files ?? [];
        $missing = [];

        if ($request->kind === 'activity') {
            if ($request->status === 'approved') {
                return [];
            }
            foreach (ActivityDocumentReminders::missingPreActivity($request) as $key) {
                $missing[] = config('portal.documents.activity.'.$key, ucwords(str_replace('_', ' ', $key)));
            }
            return $missing;
        }

        foreach (config('portal.documents.'.$request->kind, []) as $key => $label) {
            $required = !in_array($request->kind.'.'.$key, config('portal.optional_documents'), true);
            if ($request->kind === 'id-replacement' && $key === 'evidence') {
                $required = in_array($request->details['replacement_reason'] ?? null, config('portal.id_replacement_affidavit_reasons'), true);
            }
            if (!$required) {
                continue;
            }

            $file = $files[$key] ?? null;
            $path = is_array($file) ? ($file['path'] ?? null) : $file;
            if (blank($path) || !Storage::exists($path)) {
                $missing[] = $label;
            }
        }

        return $missing;
    }
}
