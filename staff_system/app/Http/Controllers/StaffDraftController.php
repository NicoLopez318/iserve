<?php
namespace App\Http\Controllers;

use App\Support\StaffDrafts;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Storage};
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StaffDraftController extends Controller
{
    public function store(Request $request, string $kind)
    {
        $roles = ['organization' => 'slu_head', 'assignment' => 'cvu_head'];
        abort_unless(isset($roles[$kind]) && $request->user()->role === $roles[$kind], 403);
        $fields = $kind === 'organization'
            ? ['name', 'acronym', 'college', 'type', 'adviser', 'academic_year', 'president_id', 'president_ref', 'description']
            : ['user_id', 'student_number', 'offense', 'severity', 'required_hours', 'department', 'supervisor', 'start_date', 'target_date', 'duty_start', 'duty_end', 'note', 'decision'];
        $rules = array_fill_keys($fields, 'nullable|string|max:3000');
        if ($kind === 'organization') $rules['portal_visible'] = 'sometimes|boolean';
        if ($kind === 'assignment') {
            $rules['student_number'] = 'nullable|string|max:120';
            $rules['decision'] = 'nullable|string|max:1000';
            $rules['supporting_record'] = 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240';
        }
        $rules['draft_id'] = 'nullable|uuid';
        $values = $request->validate($rules);
        $id = $values['draft_id'] ?? null;
        $existing = StaffDrafts::find($request->user(), $kind, $id);
        $file = $values['supporting_record'] ?? null;
        unset($values['draft_id'], $values['supporting_record']);
        $details = $kind === 'organization' ? array_diff_key($values, ['academic_year' => true, 'portal_visible' => true]) : $values;
        abort_unless($file || !empty($existing['support']) || count(array_filter($details, fn ($value) => $value !== null && trim($value) !== '')), 422, 'Enter some details before saving a draft.');
        $draftId = $id ?? (string) Str::uuid();
        $support = null;
        if ($file) {
            $path = $file->store('assignment-drafts', 'local');
            if (!$path) throw ValidationException::withMessages(['supporting_record' => 'The supporting record could not be saved. Try uploading it again.']);
            $support = ['path' => $path, 'name' => $file->getClientOriginalName()];
        }
        try {
            $oldSupport = DB::transaction(function () use ($request, $kind, $id, $draftId, $values, $support) {
                $current = StaffDrafts::find($request->user(), $kind, $id, lock: true);
                DB::table('settings')->updateOrInsert(['key' => StaffDrafts::prefix($request->user(), $kind).$draftId], [
                    'value' => json_encode(['id' => $draftId, 'fields' => $values, 'saved_at' => now()->toIso8601String(), 'support' => $support ?? $current['support'] ?? []], JSON_THROW_ON_ERROR),
                ]);
                return $current['support']['path'] ?? null;
            });
        } catch (\Throwable $exception) {
            if (isset($path)) Storage::disk('local')->delete($path);
            throw $exception;
        }
        if (isset($path, $oldSupport)) Storage::disk('local')->delete($oldSupport);
        $response = $kind === 'assignment' && $request->boolean('assignment_page')
            ? redirect()->route('staff.community.assign', ['draft' => $draftId]) : back();
        return $response->with('success', 'Draft saved. No live record was created.');
    }
}
