<?php

namespace App\Http\Controllers;

use App\Models\ServiceRequest;
use App\Support\{ActivityDocumentReminders, StaffAlerts};
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\{DB, Storage};
use Illuminate\Validation\ValidationException;

class ActivityProposalController extends Controller
{
    public function edit(Request $request, ServiceRequest $serviceRequest)
    {
        abort_unless($serviceRequest->canEditActivityProposal($request->user()), 403);

        $details = $serviceRequest->details ?? [];
        foreach (['starts_at', 'ends_at'] as $field) {
            if (filled($details[$field] ?? null)) {
                $details[$field] = Carbon::parse($details[$field])->format('Y-m-d\TH:i');
            }
        }

        return view('transactions.activity-edit', [
            'proposal' => $serviceRequest,
            'details' => $details,
            'documents' => ActivityDocumentReminders::preActivityDocuments(),
            'missing' => ActivityDocumentReminders::missingPreActivity($serviceRequest),
            'offCampus' => ActivityDocumentReminders::isOffCampus($details, $serviceRequest->files ?? []),
        ]);
    }

    public function update(Request $request, ServiceRequest $serviceRequest)
    {
        $student = $request->user();
        abort_unless($serviceRequest->canEditActivityProposal($student), 403);
        $section = $request->validate(['section' => 'required|in:details,requirements'])['section'];
        $details = [];
        $stored = [];
        try {
            if ($section === 'details') {
                $details = $request->validate([
                    'details.title' => 'required|string|max:200',
                    'details.description' => 'required|string|min:10|max:5000',
                    'details.venue' => 'required|string|max:200',
                    'details.starts_at' => 'required|date',
                    'details.ends_at' => 'required|date|after:details.starts_at',
                    'details.capacity' => 'required|integer|min:1|max:'.config('portal.activity_capacity_max'),
                    'details.points' => 'required|integer|min:1|max:1000',
                    'details.off_campus' => 'required|boolean',
                ])['details'];
            } else {
                $documents = ActivityDocumentReminders::preActivityDocuments();
                $uploads = array_filter($request->validate([
                    'documents' => 'required|array:'.implode(',', array_keys($documents)),
                    'documents.*' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
                ], ['documents.required' => 'Choose at least one requirement to upload.'], collect($documents)
                    ->mapWithKeys(fn ($label, $key) => ['documents.'.$key => $label])->all())['documents']);
                if (!$uploads) {
                    throw ValidationException::withMessages(['documents' => 'Choose at least one requirement to upload.']);
                }
                foreach ($uploads as $key => $file) {
                    $path = $file->store('requests');
                    if (!$path) {
                        throw ValidationException::withMessages(['documents.'.$key => 'The '.$documents[$key].' could not be saved. Try uploading it again.']);
                    }
                    $stored[$key] = ['path' => $path, 'name' => $file->getClientOriginalName()];
                }
            }

            [$notify, $replaced] = DB::transaction(function () use ($student, $serviceRequest, $section, $details, $stored) {
                $proposal = ServiceRequest::lockForUpdate()->findOrFail($serviceRequest->id);
                abort_unless($proposal->canEditActivityProposal($student), 403);
                $currentFiles = $proposal->files ?? [];
                $files = array_replace($currentFiles, $stored);

                if ($details) {
                    $oldStart = filled($proposal->details['starts_at'] ?? null)
                        ? Carbon::parse($proposal->details['starts_at'])->format('Y-m-d\TH:i') : null;
                    if ($details['starts_at'] !== $oldStart && Carbon::parse($details['starts_at'])->lt(today())) {
                        throw ValidationException::withMessages(['details.starts_at' => 'Choose today or a future date for a changed start time.']);
                    }
                }

                $proposal->fill(['details' => array_replace($proposal->details ?? [], $details), 'files' => $files]);
                if (!$proposal->isDirty()) {
                    return [false, []];
                }
                $proposal->save();
                DB::table('audit_logs')->insert([
                    'user_id' => $student->id, 'action' => 'request.updated', 'subject' => $proposal->ticket,
                    'details' => $section === 'requirements' ? 'Updated pre-activity requirements.' : 'Updated proposal details.',
                    'created_at' => now(),
                ]);

                $filePaths = fn ($entries) => collect($entries)->map(fn ($file) => is_array($file) ? ($file['path'] ?? null) : $file)
                    ->filter()->unique();
                $replaced = $filePaths(array_intersect_key($currentFiles, $stored))->diff($filePaths($files))->values()->all();

                return [$proposal->status === 'pending', $replaced];
            });
        } catch (\Throwable $error) {
            if ($stored) {
                Storage::delete(array_column($stored, 'path'));
            }
            throw $error;
        }

        if ($replaced) {
            Storage::delete($replaced);
        }
        if ($notify) {
            StaffAlerts::role('slu_head', 'Activity proposal updated: '.$serviceRequest->ticket,
                '/workspace/request/'.$serviceRequest->id, 'proposals');
        }

        return redirect()->to(route('activity.proposal.edit', $serviceRequest).'#'.$section)
            ->with('success', $section === 'requirements' ? 'Requirements saved.' : 'Proposal details saved.');
    }
}
