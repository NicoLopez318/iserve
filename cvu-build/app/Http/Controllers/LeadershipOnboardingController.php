<?php
namespace App\Http\Controllers;

use App\Models\{Organization, ServiceRequest, User};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Storage};
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class LeadershipOnboardingController extends Controller
{
    public function form(Request $request)
    {
        $user = $request->user();
        // Staff members review leadership applications from the staff
        // workspace; they should not receive a confusing 403 when a public
        // service link is opened while using a staff account.
        if ($user->isStaff()) return redirect('/staff');
        abort_unless($user->account_type === 'student', 403, 'Use a student account to submit a leadership application.');
        if ($user->organization_id) return redirect('/portal/leadership');
        $pending = $user->requests()->where('kind', 'leadership')
            ->whereIn('status', ['pending', 'in_review', 'unit_approved', 'awaiting_admin'])->latest()->first();
        if ($pending) return redirect('/leadership/submitted/'.$pending->id);
        $revision = $user->requests()->where('kind', 'leadership')->where('status', 'needs_revision')->latest()->first();
        if ($revision) return redirect('/requests/'.$revision->id);
        $organizations = Organization::visibleInStudentPortal()
            ->select(['id', 'name'])
            ->orderByRaw('LOWER(name)')
            ->orderBy('id')
            ->get();
        // Do not build the course list only from existing users. A new
        // student may be the first user from a course, so that query can be
        // empty and leave the required Course field impossible to submit.
        $selectedCourse = old('course', $user->course);
        $courses = collect([$selectedCourse])
            ->merge(config('portal.courses', []))
            ->merge(User::where('account_type', 'student')
                ->whereNotNull('course')
                ->where('course', '<>', '')
                ->distinct()
                ->orderBy('course')
                ->pluck('course'))
            ->filter(fn ($course) => is_string($course) && filled($course))
            ->unique(fn ($course) => mb_strtoupper($course))
            ->sort(SORT_NATURAL | SORT_FLAG_CASE)
            ->values();
        return view('transactions.leadership', compact('organizations', 'courses'));
    }

    public function store(Request $request)
    {
        $user = $request->user();
        abort_unless(!$user->isStaff() && $user->account_type === 'student', 403);
        $rules = [
            'name' => 'required|string|max:120',
            'student_id' => ['required','string','max:40',Rule::unique('users')->ignore($user->id)],
            'course' => 'required|string|max:100',
            'year_level' => 'required|in:1st Year,2nd Year,3rd Year,4th Year,5th Year,Graduate',
            'details.organization_id' => ['required', 'integer', Organization::visibleInStudentPortalRule()],
            'details.position' => 'required|string|max:100',
        ];
        $documentAttributes = [];
        foreach (config('portal.documents.leadership') as $key => $label) {
            $rules['documents.'.$key] = 'required|file|mimes:pdf,jpg,jpeg,png|max:5120';
            $documentAttributes['documents.'.$key] = $label;
        }
        $validated = $request->validate($rules, ['documents.*.required' => 'Upload the :attribute.'], $documentAttributes);
        foreach (['name', 'student_id', 'course'] as $field) {
            $validated[$field] = mb_strtoupper(trim($validated[$field]));
        }
        $validated['details']['position'] = mb_strtoupper(trim($validated['details']['position']));
        $files = [];
        try {
            foreach ($documentAttributes as $field => $label) {
                $file = $request->file($field);
                $path = $file->store('requests');
                if (!$path) {
                    throw \Illuminate\Validation\ValidationException::withMessages([$field => 'The '.$label.' could not be saved. Please choose the file again.']);
                }
                $files[str_replace('documents.', '', $field)] = ['path' => $path, 'name' => $file->getClientOriginalName()];
            }
            $application = DB::transaction(function () use ($user, $validated, $files) {
                $owner = User::lockForUpdate()->findOrFail($user->id);
                abort_if($owner->organization_id, 422, 'You are already an accepted organization member.');
                abort_if($owner->requests()->where('kind', 'leadership')->whereIn('status', ['pending','in_review','needs_revision','unit_approved','awaiting_admin'])->exists(), 422, 'Your application is already awaiting review.');
                $owner->update([...array_intersect_key($validated, array_flip(['name','student_id','course','year_level'])), 'profile_complete' => true]);
                return ServiceRequest::create([
                    'user_id' => $owner->id, 'kind' => 'leadership', 'status' => 'pending',
                    'ticket' => 'LEA-'.now()->format('ymd').'-'.strtoupper(Str::random(6)),
                    'details' => [...$validated['details'], 'applicant' => array_intersect_key($validated, array_flip(['name','student_id','course','year_level']))],
                    'files' => $files,
                ]);
            });
        } catch (\Throwable $error) {
            foreach ($files as $file) Storage::delete($file['path']);
            throw $error;
        }
        \App\Support\StaffAlerts::role('slu_head', 'New leadership application: '.$application->ticket, '/workspace/organizations?review='.$application->id);
        if ($user->preferences['in_app'] ?? true) {
            $user->notifications()->create([
                'id' => (string) Str::uuid(),
                'type' => 'request',
                'data' => json_encode([
                    'title' => 'Leadership application received: '.$application->ticket,
                    'url' => '/requests/'.$application->id,
                    'message' => 'Your application has been submitted and is waiting for review by the Student Leadership Unit Head.',
                ]),
            ]);
        }
        return redirect('/leadership/submitted/'.$application->id);
    }

    public function submitted(Request $request, ServiceRequest $serviceRequest)
    {
        abort_unless($serviceRequest->user_id === $request->user()->id && $serviceRequest->kind === 'leadership', 403);
        if ($serviceRequest->status === 'approved' && $request->user()->organization_id) return redirect('/portal/leadership');
        if (!in_array($serviceRequest->status, ['pending','in_review','unit_approved','awaiting_admin'])) return redirect('/requests/'.$serviceRequest->id);
        return view('transactions.leadership-submitted', ['application' => $serviceRequest]);
    }
}
