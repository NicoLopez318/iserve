<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MobileCvuTest extends TestCase
{
    use RefreshDatabase;

    private const BASE = '/mobile/cvu';

    public function test_mobile_login_preserves_two_factor_and_student_access(): void
    {
        $student = $this->student(['two_factor' => true]);
        $code = null;
        Mail::shouldReceive('raw')->once()->withArgs(function ($message, $callback) use (&$code) {
            preg_match('/\b[0-9]{6}\b/', $message, $matches);
            $code = $matches[0] ?? null;
            return is_callable($callback) && $code !== null;
        });

        $this->getJson(self::BASE.'/session')->assertOk()->assertJsonPath('signed_in', false)->assertJsonStructure(['csrf']);
        $this->getJson(self::BASE.'/records')->assertUnauthorized();
        $this->postJson(self::BASE.'/login', ['login' => $student->username, 'password' => 'incorrect'])
            ->assertUnprocessable()->assertJsonValidationErrors('login');
        $this->postJson(self::BASE.'/login', ['login' => $student->username, 'password' => 'TestPassword!123'])
            ->assertOk()->assertJsonPath('challenge', true);
        $this->getJson(self::BASE.'/records')->assertUnauthorized();
        $this->postJson(self::BASE.'/challenge', ['code' => $code])
            ->assertOk()->assertJsonPath('signed_in', true)->assertJsonPath('email_verified', true);
        $this->getJson(self::BASE.'/records')->assertOk()->assertJsonPath('student_id_confirmed', false);
        $this->postJson(self::BASE.'/logout')->assertNoContent();
        $this->getJson(self::BASE.'/records')->assertUnauthorized();
    }

    public function test_mobile_records_use_the_existing_attendance_and_journal_rules(): void
    {
        Storage::fake('local');
        $student = $this->student();
        $other = $this->student();
        $record = $this->assignment($student, 'CV-OWN');
        $foreign = $this->assignment($other, 'CV-OTHER');
        $photo = fn () => UploadedFile::fake()->createWithContent(
            'attendance.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a17kAAAAASUVORK5CYII='),
        );
        $location = ['latitude' => 15.978321, 'longitude' => 120.557432, 'location_accuracy' => 15];

        $this->actingAs($student)->getJson(self::BASE.'/records')->assertOk()->assertJsonCount(0, 'records');
        $this->postJson(self::BASE.'/confirm', ['student_id' => $other->student_id])
            ->assertUnprocessable()->assertJsonValidationErrors('student_id');
        $this->postJson(self::BASE.'/confirm', ['student_id' => $student->student_id])->assertOk();
        $this->getJson(self::BASE.'/records')->assertOk()->assertJsonCount(1, 'records')
            ->assertJsonPath('records.0.id', $record->id)->assertJsonPath('records.0.modules.1.unlocked', false);

        $this->postJson(self::BASE.'/clock', ['assignment_id' => $foreign->id, 'action' => 'in', 'photo' => $photo()] + $location)
            ->assertNotFound();
        $this->postJson(self::BASE.'/clock', ['assignment_id' => $record->id, 'action' => 'in', 'photo' => $photo()])
            ->assertUnprocessable()->assertJsonValidationErrors('latitude');
        $this->postJson(self::BASE.'/clock', ['assignment_id' => $record->id, 'action' => 'in', 'photo' => $photo()] + $location)->assertOk();
        $this->travel(60)->minutes();
        $this->postJson(self::BASE.'/clock', ['assignment_id' => $record->id, 'action' => 'out', 'photo' => $photo()] + $location)->assertOk();

        $this->getJson(self::BASE.'/records')->assertOk()
            ->assertJsonPath('records.0.approved_minutes', 0)->assertJsonPath('records.0.attendance.0.status', 'pending');
        $journal = ['assignment_id' => $record->id, 'module' => 2, 'answer' => str_repeat('My community service reflection. ', 3)];
        $this->postJson(self::BASE.'/journal', $journal)->assertUnprocessable();
        $record->attendances()->sole()->update(['status' => 'approved']);
        $this->getJson(self::BASE.'/records')->assertOk()->assertJsonPath('records.0.modules.1.unlocked', true);
        $this->postJson(self::BASE.'/journal', $journal)->assertOk();
        $this->getJson(self::BASE.'/records')->assertOk()->assertJsonPath('records.0.modules.1.status', 'pending');
    }

    public function test_mobile_records_hide_later_active_violations_until_the_first_is_completed(): void
    {
        Storage::fake('local');
        $student = $this->student(['values_verified_at' => now()]);
        $first = $this->assignment($student, 'CV-FIRST');
        $second = $this->assignment($student, 'CV-SECOND');
        $photo = UploadedFile::fake()->createWithContent(
            'attendance.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a17kAAAAASUVORK5CYII='),
        );
        $location = ['latitude' => 15.978321, 'longitude' => 120.557432, 'location_accuracy' => 15];

        $this->actingAs($student)->getJson(self::BASE.'/records')->assertOk()
            ->assertJsonCount(1, 'records')->assertJsonPath('records.0.id', $first->id);
        $this->postJson(self::BASE.'/clock', ['assignment_id' => $second->id, 'action' => 'in', 'photo' => $photo] + $location)
            ->assertUnprocessable()->assertJsonValidationErrors('workflow');

        $first->update(['status' => 'completed']);
        $this->getJson(self::BASE.'/records')->assertOk()
            ->assertJsonCount(2, 'records')->assertJsonPath('records.1.id', $second->id);
    }

    private function student(array $overrides = []): User
    {
        $id = uniqid('student');

        return User::create(array_replace([
            'name' => 'Example Student',
            'username' => $id,
            'email' => $id.'@example.test',
            'password' => 'TestPassword!123',
            'role' => 'student',
            'account_type' => 'student',
            'student_id' => $id,
            'email_verified_at' => now(),
        ], $overrides));
    }

    private function assignment(User $student, string $number): Assignment
    {
        return $student->assignments()->create([
            'record_number' => $number,
            'offense' => 'Conduct',
            'severity' => 'Minor',
            'department' => 'IT',
            'supervisor' => 'Head',
            'required_minutes' => 120,
        ]);
    }
}
