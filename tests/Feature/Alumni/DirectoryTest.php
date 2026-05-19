<?php

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\AlumniProfile;
use App\Models\PointsLog;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('student can browse alumni directory and only active alumni are listed', function () {
    $student = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);

    $activeAlumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Active->value,
        'name' => 'Active Alumni',
        'graduation_year' => 2023,
    ]);

    AlumniProfile::query()->create([
        'user_id' => $activeAlumni->id,
        'faculty' => 'FCI',
        'current_company' => 'Tech Sdn Bhd',
        'industry' => 'IT',
    ]);

    $inactiveAlumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Pending->value,
        'name' => 'Pending Alumni',
    ]);

    AlumniProfile::query()->create([
        'user_id' => $inactiveAlumni->id,
        'faculty' => 'FOE',
    ]);

    $response = $this->actingAs($student)->get(route('alumni-directory.index'));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('alumni/Directory')
        ->where('alumni.total', 1)
        ->where('alumni.data.0.name', 'Active Alumni'));
});

test('alumni directory supports search and filters', function () {
    $student = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);

    $firstAlumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Active->value,
        'name' => 'Alice Lee',
        'graduation_year' => 2024,
    ]);
    AlumniProfile::query()->create([
        'user_id' => $firstAlumni->id,
        'faculty' => 'FCI',
        'current_company' => 'Finexus',
        'industry' => 'IT',
        'skills' => ['Laravel', 'Vue'],
        'is_open_to_mentorship' => true,
    ]);

    $secondAlumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Active->value,
        'name' => 'Brandon Tan',
        'graduation_year' => 2022,
    ]);
    AlumniProfile::query()->create([
        'user_id' => $secondAlumni->id,
        'faculty' => 'FOE',
        'current_company' => 'Build Corp',
        'industry' => 'Engineering',
        'is_open_to_mentorship' => false,
    ]);

    $response = $this->actingAs($student)->get(route('alumni-directory.index', [
        'search' => 'Laravel',
        'faculty' => 'FCI',
        'year' => '2024',
    ]));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('alumni.total', 1)
        ->where('alumni.data.0.name', 'Alice Lee')
        ->where('alumni.data.0.skills.0', 'Laravel')
        ->where('alumni.data.0.skills.1', 'Vue'));
});

test('student can view top engaged alumni in the directory', function () {
    $student = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);

    $topAlumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Active->value,
        'name' => 'Aina Rahman',
    ]);
    AlumniProfile::query()->create([
        'user_id' => $topAlumni->id,
        'current_company' => 'Data Lab',
        'job_title' => 'Product Engineer',
    ]);

    $secondAlumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Active->value,
        'name' => 'Afiq Zahid',
    ]);
    AlumniProfile::query()->create([
        'user_id' => $secondAlumni->id,
        'current_company' => 'Nexus Digital',
        'job_title' => 'Software Engineer',
    ]);

    $inactiveAlumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Pending->value,
        'name' => 'Hidden Alumni',
    ]);

    PointsLog::query()->create([
        'user_id' => $topAlumni->id,
        'points' => 75,
        'action' => 'mentorship_completed',
        'context_key' => 'mentorship-top',
        'awarded_on' => now()->toDateString(),
        'description' => 'Student confirmed completed mentorship',
    ]);
    PointsLog::query()->create([
        'user_id' => $secondAlumni->id,
        'points' => 40,
        'action' => 'posting_approved',
        'context_key' => 'posting-second',
        'awarded_on' => now()->toDateString(),
        'description' => 'Approved job posting',
    ]);
    PointsLog::query()->create([
        'user_id' => $inactiveAlumni->id,
        'points' => 500,
        'action' => 'inactive_bonus',
        'context_key' => 'inactive',
        'awarded_on' => now()->toDateString(),
        'description' => 'Inactive alumni should not appear.',
    ]);
    PointsLog::query()->create([
        'user_id' => $student->id,
        'points' => 600,
        'action' => 'student_bonus',
        'context_key' => 'student',
        'awarded_on' => now()->toDateString(),
        'description' => 'Student points should not count.',
    ]);

    $response = $this->actingAs($student)->get(route('alumni-directory.index'));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->has('topEngagedAlumni', 2)
        ->where('topEngagedAlumni.0.name', 'Aina Rahman')
        ->where('topEngagedAlumni.0.company', 'Data Lab')
        ->where('topEngagedAlumni.0.job_title', 'Product Engineer')
        ->where('topEngagedAlumni.0.total_points', 75)
        ->where('topEngagedAlumni.0.rank', 1)
        ->where('topEngagedAlumni.1.name', 'Afiq Zahid')
        ->where('topEngagedAlumni.1.total_points', 40)
        ->where('topEngagedAlumni.1.rank', 2));
});

test('alumni directory is paginated', function () {
    $alumniViewer = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Active->value,
    ]);

    for ($i = 1; $i <= 12; $i++) {
        $alumni = User::factory()->create([
            'role' => UserRole::Alumni->value,
            'status' => UserStatus::Active->value,
            'name' => 'Alumni '.$i,
        ]);

        AlumniProfile::query()->create([
            'user_id' => $alumni->id,
            'faculty' => 'FCI',
        ]);
    }

    $response = $this->actingAs($alumniViewer)->get(route('alumni-directory.index'));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('alumni.current_page', 1)
        ->where('alumni.last_page', 2)
        ->where('alumni.per_page', 9));
});

test('student can view a public alumni profile', function () {
    $student = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);

    $alumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Active->value,
        'name' => 'Diana Lim',
    ]);

    AlumniProfile::query()->create([
        'user_id' => $alumni->id,
        'current_company' => 'Acme',
        'job_title' => 'Software Engineer',
        'skills' => ['PHP', 'Cloud'],
        'is_open_to_mentorship' => true,
    ]);

    $response = $this->actingAs($student)->get(route('alumni-directory.show', $alumni));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('alumni/Show')
        ->where('alumni.name', 'Diana Lim')
        ->where('alumni.company', 'Acme')
        ->where('alumni.skills.0', 'PHP'));
});

test('directory routes are forbidden for employers', function () {
    $employer = User::factory()->create([
        'role' => UserRole::Employer->value,
        'status' => UserStatus::Active->value,
    ]);

    $response = $this->actingAs($employer)->get(route('alumni-directory.index'));

    $response->assertForbidden();
});

test('alumni directory and profile views do not award engagement points', function () {
    $viewer = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Active->value,
    ]);

    $alumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Active->value,
    ]);

    AlumniProfile::query()->create([
        'user_id' => $alumni->id,
        'faculty' => 'FCI',
    ]);

    $this->actingAs($viewer)->get(route('alumni-directory.index'))->assertOk();
    $this->actingAs($viewer)->get(route('alumni-directory.index'))->assertOk();
    $this->actingAs($viewer)->get(route('alumni-directory.show', $alumni))->assertOk();
    $this->actingAs($viewer)->get(route('alumni-directory.show', $alumni))->assertOk();

    expect(PointsLog::query()->where('user_id', $viewer->id)->count())->toBe(0);
});

test('students can browse alumni directory but do not earn engagement points', function () {
    $student = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);

    $alumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Active->value,
    ]);

    AlumniProfile::query()->create([
        'user_id' => $alumni->id,
        'faculty' => 'FCI',
    ]);

    $this->actingAs($student)->get(route('alumni-directory.index'))->assertOk();
    $this->actingAs($student)->get(route('alumni-directory.show', $alumni))->assertOk();

    expect(PointsLog::query()->where('user_id', $student->id)->count())->toBe(0);
});

test('alumni profile information is reflected in alumni directory and profile views', function () {
    $alumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Active->value,
        'first_name' => 'Aina',
        'last_name' => 'Rahman',
        'graduation_year' => 2021,
    ]);

    $student = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);

    $this->actingAs($alumni)->patch(route('profile.update'), [
        'first_name' => 'Aina',
        'last_name' => 'Rahman',
        'email' => $alumni->email,
        'graduation_year' => 2021,
        'alumni_current_company' => 'Finexus',
        'alumni_job_title' => 'Software Engineer',
        'alumni_faculty' => 'FCI',
        'alumni_industry' => 'IT',
        'alumni_location' => 'Cyberjaya',
        'alumni_skills' => ['Laravel', 'Vue', 'Laravel'],
        'alumni_open_to_mentorship' => '1',
    ])->assertRedirect(route('profile.edit'));

    $directoryResponse = $this->actingAs($student)->get(route('alumni-directory.index', [
        'search' => 'Aina',
    ]));

    $directoryResponse->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('alumni.total', 1)
        ->where('alumni.data.0.name', 'Aina Rahman')
        ->where('alumni.data.0.company', 'Finexus')
        ->where('alumni.data.0.faculty', 'FCI')
        ->where('alumni.data.0.graduation_year', 2021)
        ->where('alumni.data.0.skills.0', 'Laravel')
        ->where('alumni.data.0.skills.1', 'Vue'));

    $showResponse = $this->actingAs($student)->get(route('alumni-directory.show', $alumni));

    $showResponse->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('alumni.name', 'Aina Rahman')
        ->where('alumni.company', 'Finexus')
        ->where('alumni.faculty', 'FCI')
        ->where('alumni.location', 'Cyberjaya')
        ->where('alumni.skills.0', 'Laravel')
        ->where('alumni.skills.1', 'Vue'));
});
