@push('dialogs')
    @foreach($orgDirectory['rows'] as $entry)
        @php
            $organization = $entry['organization'];
            $officers = $organization->members->filter(fn($member) => filled($member->position) && $member->position !== 'Member');
            $president = $officers->firstWhere('position', 'President');
            $achievements = $orgDirectory['achievements']->get($organization->id, collect());
            $memberDialog = 'organization-member-'.$organization->id;
            $rolesDialog = 'organization-roles-'.$organization->id;
            $editDialog = 'organization-edit-'.$organization->id;
        @endphp

        <dialog id="organization-{{ $organization->id }}" class="slu-org-manage-dialog" aria-labelledby="organization-title-{{ $organization->id }}"
            @if(in_array(old('_dialog'), [$memberDialog, $rolesDialog], true)) open data-auto-open @endif>
            <button type="button" class="close-dialog" data-close aria-label="Close organization details">×</button>
            <header class="slu-org-manage-banner">
                <span class="slu-org-manage-monogram" aria-hidden="true">{{ str($entry['acronym'] ?: $organization->name)->substr(0, 1)->upper() }}</span>
                <div>
                    <h2 id="organization-title-{{ $organization->id }}">{{ $organization->name }}</h2>
                    <p>{{ $organization->members_count }} {{ Str::plural('Member', $organization->members_count) }} · {{ $entry['adviser'] ? '1 Adviser' : '0 Advisers' }} · {{ number_format($entry['points']) }} points</p>
                </div>
                <button class="sfu-button outline slu-org-edit-button" type="button" data-dialog="{{ $editDialog }}">Edit Details</button>
            </header>

            <div class="slu-org-manage-body">
                <dl class="slu-org-manage-facts">
                    <div><dt><img src="/staff-assets/21-5331.svg" alt="">President:</dt><dd>{{ $president?->name ?? '—' }}</dd></div>
                    <div><dt><img src="/staff-assets/21-5331.svg" alt="">Adviser:</dt><dd>{{ $entry['adviser'] ?: '—' }}</dd></div>
                    <div><dt><img src="/staff-assets/21-5559.svg" alt="">Portal Visibility:</dt><dd @class(['slu-org-verified'=>$entry['portal_visible']])>{{ $entry['portal_visible'] ? 'Published' : 'Hidden' }}</dd></div>
                    <div class="slu-org-description-fact"><dt>Organization Bio:</dt><dd>{{ $organization->description ?: 'No organization bio has been added yet.' }}</dd></div>
                </dl>

                <div class="slu-org-manage-card">
                    <div class="slu-org-manage-tabs" role="group" aria-label="Organization details">
                        <label><input type="radio" name="organization-pane-{{ $organization->id }}" value="officers" checked><span>Officers</span></label>
                        <label><input type="radio" name="organization-pane-{{ $organization->id }}" value="achievements"><span>Achievements</span></label>
                    </div>

                    <div class="slu-org-manage-table slu-org-officers">
                        <table aria-label="Organization officers">
                            <thead><tr><th scope="col">Name</th><th scope="col">Student ID</th><th scope="col">Role</th><th scope="col">Status</th></tr></thead>
                            <tbody>
                                @forelse($officers as $officer)
                                    <tr><td>{{ $officer->name }}</td><td>{{ $officer->student_id ?: '—' }}</td><td>{{ $officer->position }}</td><td @class(['slu-org-verified'=>$officer->hasVerifiedEmail()])>{{ $officer->hasVerifiedEmail() ? 'Verified' : 'Unverified' }}</td></tr>
                                @empty
                                    <tr><td colspan="4" class="slu-org-manage-empty">No officers assigned.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="slu-org-manage-table slu-org-achievements">
                        <table aria-label="Approved organization achievements">
                            <thead><tr><th scope="col">Achievement</th><th scope="col">Submitted by</th><th scope="col">Status</th></tr></thead>
                            <tbody>
                                @forelse($achievements as $achievement)
                                    <tr><td><a href="/workspace/achievements?review={{ $achievement->id }}">{{ $achievement->details['title'] ?? $achievement->ticket }}</a></td><td>{{ $achievement->user->name }}</td><td class="slu-org-verified">Approved</td></tr>
                                @empty
                                    <tr><td colspan="3" class="slu-org-manage-empty">No approved achievements yet.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="slu-org-manage-actions">
                        <button class="sfu-button" type="button" data-dialog="{{ $memberDialog }}">Add / Accept Member</button>
                        <button class="sfu-button slu-org-roles-button" type="button" data-dialog="{{ $rolesDialog }}">Manage Officer Roles</button>
                        @if($entry['deletionRequest'])
                            <p class="muted" role="status">Deletion request: {{ ucwords(str_replace('_', ' ', $entry['deletionRequest']->status)) }}.</p>
                        @else
                            @php($deleteDialog = 'organization-deletion-'.$organization->id)
                            <button class="sfu-button outline" type="button" data-dialog="{{ $deleteDialog }}">Request Organization Deletion</button>
                        @endif
                    </div>
                </div>
            </div>
        </dialog>

        <dialog id="{{ $editDialog }}" class="slu-org-create-dialog slu-org-edit-dialog" aria-labelledby="{{ $editDialog }}-title"
            @if(old('_dialog') === $editDialog) open data-auto-open @endif>
            <button type="button" class="close-dialog" data-close aria-label="Close Edit Organization Details">Ã—</button>
            <form method="post" action="{{ route('staff.organization.update', ['organization'=>$organization]) }}">
                @csrf
                @method('PATCH')
                <input type="hidden" name="_dialog" value="{{ $editDialog }}">
                <h2 id="{{ $editDialog }}-title">Edit Organization Details</h2>
                <p class="slu-org-create-intro">Update the organization profile and the description shown in the directory.</p>

                <div class="slu-org-create-card">
                    <section aria-labelledby="{{ $editDialog }}-profile-title">
                        <h3 id="{{ $editDialog }}-profile-title">Organization Profile</h3>
                        <div class="slu-create-fields">
                            <label>Organization Name
                                <input name="name" value="{{ old('name', $organization->name) }}" maxlength="150" required>
                                @if(old('_dialog') === $editDialog) @error('name')<span class="sfu-review-error" role="alert">{{ $message }}</span>@enderror @endif
                            </label>
                            <label>Acronym
                                <input name="acronym" value="{{ old('acronym', $entry['acronym']) }}" pattern="[A-Z0-9]{2,10}" maxlength="10" required>
                                <small>2–10 uppercase letters or numbers.</small>
                                @if(old('_dialog') === $editDialog) @error('acronym')<span class="sfu-review-error" role="alert">{{ $message }}</span>@enderror @endif
                            </label>
                            <label>College / Department
                                <input name="college" value="{{ old('college', $entry['college']) }}" maxlength="100" required>
                                @if(old('_dialog') === $editDialog) @error('college')<span class="sfu-review-error" role="alert">{{ $message }}</span>@enderror @endif
                            </label>
                            <label>Organization Type
                                <select name="type" required>
                                    <option value="">Select organization type</option>
                                    @foreach(['Academic','Non-Academic'] as $type)
                                        <option value="{{ $type }}" @selected(old('type', $entry['type']) === $type)>{{ $type }}</option>
                                    @endforeach
                                </select>
                                @if(old('_dialog') === $editDialog) @error('type')<span class="sfu-review-error" role="alert">{{ $message }}</span>@enderror @endif
                            </label>
                            <label>Adviser
                                <input name="adviser" value="{{ old('adviser', $entry['adviser']) }}" maxlength="120" required>
                                @if(old('_dialog') === $editDialog) @error('adviser')<span class="sfu-review-error" role="alert">{{ $message }}</span>@enderror @endif
                            </label>
                            <label>Academic Year
                                <input name="academic_year" value="{{ old('academic_year', $entry['academic_year']) }}" maxlength="30">
                                @if(old('_dialog') === $editDialog) @error('academic_year')<span class="sfu-review-error" role="alert">{{ $message }}</span>@enderror @endif
                            </label>
                        </div>
                        <label class="slu-edit-description">Organization Bio / Description
                            <textarea name="description" maxlength="3000" rows="5" placeholder="Tell students what this organization does.">{{ old('description', $organization->description) }}</textarea>
                            @if(old('_dialog') === $editDialog) @error('description')<span class="sfu-review-error" role="alert">{{ $message }}</span>@enderror @endif
                        </label>
                    </section>

                    <section aria-labelledby="{{ $editDialog }}-portal-title">
                        <h3 id="{{ $editDialog }}-portal-title">Portal Access</h3>
                        <div class="slu-create-portal-row">
                            <label class="slu-portal-switch">
                                <input type="hidden" name="portal_visible" value="0">
                                <input type="checkbox" id="{{ $editDialog }}-visible" role="switch" name="portal_visible" value="1" @checked(old('portal_visible', $entry['portal_visible']))>
                                <span aria-hidden="true"></span>
                            </label>
                            <p><label for="{{ $editDialog }}-visible">Show in Student Leadership Portal</label><small>Students can select this organization on the leadership application.</small></p>
                        </div>
                    </section>
                </div>

                <div class="slu-create-actions">
                    <button type="button" class="quiet" data-close>Cancel</button>
                    <button type="submit" class="sfu-button">Save Changes</button>
                </div>
            </form>
        </dialog>

        @include('workspace.organization-member-dialog', ['dialogId'=>$memberDialog, 'title'=>'Add / Accept Member', 'candidates'=>$students->whereNull('organization_id'), 'adding'=>true])
        @include('workspace.organization-member-dialog', ['dialogId'=>$rolesDialog, 'title'=>'Manage Officer Roles', 'candidates'=>$organization->members, 'adding'=>false])
        @if(!$entry['deletionRequest'])
            <dialog id="{{ $deleteDialog }}" aria-labelledby="{{ $deleteDialog }}-title"
                @if(old('_dialog') === $deleteDialog) open data-auto-open @endif>
                <button type="button" class="close-dialog" data-close aria-label="Close">Ã—</button>
                <form class="panel" method="post" action="{{ route('staff.organization-deletion.request', ['organization'=>$organization]) }}">
                    @csrf
                    <input type="hidden" name="_dialog" value="{{ $deleteDialog }}">
                    <h2 id="{{ $deleteDialog }}-title">Request Organization Deletion</h2>
                    <p class="muted">This request must be approved by the Assistant and then the Admin before the organization is removed.</p>
                    <label class="field">Reason for deletion
                        <textarea name="reason" minlength="10" maxlength="3000" required>{{ old('reason') }}</textarea>
                    </label>
                    @error('reason')<p class="sfu-review-error" role="alert">{{ $message }}</p>@enderror
                    <div class="actions"><button class="danger">Submit Deletion Request</button></div>
                </form>
            </dialog>
        @endif
    @endforeach
@endpush
