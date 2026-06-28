<?php

use App\Enums\PostingStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Middleware\CheckUserStatus;
use App\Models\AlumniProfile;
use App\Models\EmployerProfile;
use App\Models\Posting;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

test('non-employer users cannot access employer postings page', function () {
    $user = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);

    $response = $this->actingAs($user)->get(route('employer.postings.index'));

    $response->assertForbidden();
});

test('employer can view their postings page', function () {
    $employer = User::factory()->create([
        'role' => UserRole::Employer->value,
        'status' => UserStatus::Active->value,
    ]);

    $posting = Posting::query()->create([
        'user_id' => $employer->id,
        'type' => 'job',
        'title' => 'Backend Engineer',
        'description' => 'Build and maintain APIs.',
        'location' => 'Cyberjaya',
        'application_url' => 'https://example.com/jobs/backend-engineer',
        'status' => 'pending',
    ]);

    $response = $this->actingAs($employer)->get(route('employer.postings.index'));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('employer/Postings')
        ->where('postings.0.id', $posting->id)
        ->where('postings.0.status', 'pending'));
});

test('alumni can view their postings page', function () {
    $alumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Active->value,
    ]);

    $posting = Posting::query()->create([
        'user_id' => $alumni->id,
        'type' => 'job',
        'title' => 'Product Analyst',
        'description' => 'Help define alumni product roadmap.',
        'location' => 'Kuala Lumpur',
        'status' => 'pending',
    ]);

    $response = $this->actingAs($alumni)->get(route('alumni.postings.index'));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('employer/Postings')
        ->where('postings.0.id', $posting->id)
        ->where('postings.0.status', 'pending')
        ->where('posting_context.is_alumni', true)
        ->where('store_url', route('alumni.postings.store')));
});

test('student can view jobs and internship postings', function () {
    $employer = User::factory()->create([
        'role' => UserRole::Employer->value,
        'status' => UserStatus::Active->value,
        'company_name' => 'Acme Corp',
    ]);

    EmployerProfile::query()->create([
        'user_id' => $employer->id,
        'company_description' => 'Acme Corp builds internal developer platforms.',
    ]);

    $student = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);

    $posting = Posting::query()->create([
        'user_id' => $employer->id,
        'type' => 'internship',
        'title' => 'Software Engineering Intern',
        'description' => 'Build features with the team.',
        'location' => 'Cyberjaya',
        'application_url' => 'https://example.com/intern',
        'status' => 'approved',
    ]);

    $response = $this->actingAs($student)->get(route('postings.index'));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('postings/Index')
        ->where('postings.0.id', $posting->id)
        ->where('postings.0.company_name', 'Acme Corp')
        ->where('postings.0.show_url', route('postings.show', $posting)));
});

test('student can search jobs and internship postings', function () {
    $employer = User::factory()->create([
        'role' => UserRole::Employer->value,
        'status' => UserStatus::Active->value,
        'company_name' => 'Acme Corp',
    ]);

    $student = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);

    Posting::query()->create([
        'user_id' => $employer->id,
        'type' => 'job',
        'title' => 'Backend Engineer',
        'description' => 'Build APIs.',
        'location' => 'Cyberjaya',
        'status' => 'approved',
    ]);

    $matched = Posting::query()->create([
        'user_id' => $employer->id,
        'type' => 'internship',
        'title' => 'Data Analyst Intern',
        'description' => 'Analyze alumni data.',
        'location' => 'Melaka',
        'status' => 'approved',
    ]);

    $response = $this->actingAs($student)->get(route('postings.index', ['search' => 'analyst']));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('postings/Index')
        ->where('filters.search', 'analyst')
        ->has('postings', 1)
        ->where('postings.0.id', $matched->id));
});

test('student can filter jobs and internship postings by location', function () {
    $employer = User::factory()->create([
        'role' => UserRole::Employer->value,
        'status' => UserStatus::Active->value,
        'company_name' => 'Acme Corp',
    ]);

    $student = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);

    Posting::query()->create([
        'user_id' => $employer->id,
        'type' => 'job',
        'title' => 'Backend Engineer',
        'description' => 'Build APIs.',
        'location' => 'Cyberjaya',
        'status' => 'approved',
    ]);

    $matched = Posting::query()->create([
        'user_id' => $employer->id,
        'type' => 'internship',
        'title' => 'Data Analyst Intern',
        'description' => 'Analyze alumni data.',
        'location' => 'Melaka',
        'status' => 'approved',
    ]);

    $response = $this->actingAs($student)->get(route('postings.index', ['location' => 'melaka']));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('postings/Index')
        ->where('filters.location', 'melaka')
        ->has('postings', 1)
        ->where('postings.0.id', $matched->id));
});

test('student can filter postings by type', function () {
    $employer = User::factory()->create([
        'role' => UserRole::Employer->value,
        'status' => UserStatus::Active->value,
        'company_name' => 'Acme Corp',
    ]);

    $student = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);

    Posting::query()->create([
        'user_id' => $employer->id,
        'type' => 'job',
        'title' => 'Backend Engineer',
        'description' => 'Build APIs.',
        'status' => 'approved',
    ]);

    $internship = Posting::query()->create([
        'user_id' => $employer->id,
        'type' => 'internship',
        'title' => 'Cloud Engineer Intern',
        'description' => 'Support cloud operations.',
        'status' => 'approved',
    ]);

    $response = $this->actingAs($student)->get(route('postings.index', ['type' => 'internship']));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('postings/Index')
        ->where('filters.type', 'internship')
        ->has('postings', 1)
        ->where('postings.0.id', $internship->id)
        ->where('postings.0.type', 'internship'));
});

test('alumni can view jobs and internship postings', function () {
    $employer = User::factory()->create([
        'role' => UserRole::Employer->value,
        'status' => UserStatus::Active->value,
        'company_name' => 'Bright Labs',
    ]);

    $alumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Active->value,
    ]);

    Posting::query()->create([
        'user_id' => $employer->id,
        'type' => 'job',
        'title' => 'Graduate Engineer',
        'description' => 'Work on backend systems.',
        'status' => 'approved',
    ]);

    $response = $this->actingAs($alumni)->get(route('postings.index'));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('postings/Index')
        ->where('postings.0.company_name', 'Bright Labs'));
});

test('student can open posting details page', function () {
    $employer = User::factory()->create([
        'role' => UserRole::Employer->value,
        'status' => UserStatus::Active->value,
        'company_name' => 'Acme Corp',
    ]);

    $student = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);

    EmployerProfile::query()->create([
        'user_id' => $employer->id,
        'company_description' => 'Acme Corp builds internal developer platforms.',
    ]);

    $posting = Posting::query()->create([
        'user_id' => $employer->id,
        'type' => 'job',
        'title' => 'Backend Engineer',
        'description' => 'Build robust APIs.',
        'location' => 'Remote',
        'latitude' => 3.139,
        'longitude' => 101.6869,
        'application_url' => 'https://example.com/jobs/backend',
        'status' => 'approved',
    ]);

    $response = $this->actingAs($student)->get(route('postings.show', $posting));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('postings/Show')
        ->where('posting.id', $posting->id)
        ->where('posting.title', 'Backend Engineer')
        ->where('posting.latitude', 3.139)
        ->where('posting.longitude', 101.6869)
        ->where('posting.salary_min', null)
        ->where('posting.salary_max', null)
        ->where('posting.company_name', 'Acme Corp')
        ->where('posting.company_description', 'Acme Corp builds internal developer platforms.'));
});

test('student sees alumni sharer details on alumni posted opportunity', function () {
    $alumni = User::factory()->create([
        'name' => 'Aiman Hakimi',
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Active->value,
        'graduation_year' => 2020,
    ]);

    AlumniProfile::query()->create([
        'user_id' => $alumni->id,
        'current_company' => 'CyberTech Solutions',
        'job_title' => 'Software Engineer',
        'grad_year' => 2021,
    ]);

    $student = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);

    $posting = Posting::query()->create([
        'user_id' => $alumni->id,
        'type' => 'internship',
        'title' => 'Frontend Developer Intern',
        'description' => 'Support web interface development for internal products.',
        'location' => 'Cyberjaya',
        'status' => 'approved',
    ]);

    $response = $this->actingAs($student)->get(route('postings.show', $posting));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('postings/Show')
        ->where('posting.id', $posting->id)
        ->where('posting.company_name', 'CyberTech Solutions')
        ->where('posting.shared_by.name', 'Aiman Hakimi')
        ->where('posting.shared_by.job_title', 'Software Engineer')
        ->where('posting.shared_by.company', 'CyberTech Solutions')
        ->where('posting.shared_by.graduation_year', 2021));
});

test('student sees company logo on jobs and internship postings', function () {
    Storage::fake('public');

    $logoPath = 'company-logos/acme-logo.png';
    Storage::disk('public')->put($logoPath, 'logo-bytes');

    $employer = User::factory()->create([
        'role' => UserRole::Employer->value,
        'status' => UserStatus::Active->value,
        'company_name' => 'Acme Corp',
        'company_logo_path' => $logoPath,
    ]);

    $student = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);

    $posting = Posting::query()->create([
        'user_id' => $employer->id,
        'type' => 'job',
        'title' => 'QA Engineer',
        'description' => 'Test features.',
        'status' => 'approved',
    ]);

    $response = $this->actingAs($student)->get(route('postings.index'));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('postings.0.id', $posting->id)
        ->where('postings.0.company_logo_url', Storage::disk('public')->url($logoPath)));
});

test('employer cannot access student and alumni posting details page', function () {
    $owner = User::factory()->create([
        'role' => UserRole::Employer->value,
        'status' => UserStatus::Active->value,
    ]);

    $otherEmployer = User::factory()->create([
        'role' => UserRole::Employer->value,
        'status' => UserStatus::Active->value,
    ]);

    $posting = Posting::query()->create([
        'user_id' => $owner->id,
        'type' => 'internship',
        'title' => 'Intern Role',
        'description' => 'Intern opportunity.',
        'status' => 'approved',
    ]);

    $response = $this->actingAs($otherEmployer)->get(route('postings.show', $posting));

    $response->assertForbidden();
});

test('employer can create job or internship posting', function () {
    $employer = User::factory()->create([
        'role' => UserRole::Employer->value,
        'status' => UserStatus::Active->value,
    ]);

    $response = $this->actingAs($employer)->post(route('employer.postings.store'), [
        'type' => 'internship',
        'title' => 'Software Engineering Intern',
        'description' => 'Support product and engineering teams.',
        'location' => 'Kuala Lumpur',
        'latitude' => 3.139,
        'longitude' => 101.6869,
        'salary_min' => 1800,
        'salary_max' => 2800,
        'application_url' => 'https://example.com/internship',
    ]);

    $response->assertRedirect();

    $posting = Posting::query()->where('user_id', $employer->id)->first();

    expect($posting)->not->toBeNull();
    expect($posting?->type)->toBe('internship');
    expect($posting?->title)->toBe('Software Engineering Intern');
    expect((float) ($posting?->latitude ?? 0))->toBe(3.139);
    expect((float) ($posting?->longitude ?? 0))->toBe(101.6869);
    expect($posting?->salary_min)->toBe(1800);
    expect($posting?->salary_max)->toBe(2800);
    expect($posting?->status?->value ?? $posting?->status)->toBe('pending');
});

test('posting description keeps safe formatting and removes unsafe html', function () {
    $employer = User::factory()->create([
        'role' => UserRole::Employer->value,
        'status' => UserStatus::Active->value,
    ]);

    $response = $this->actingAs($employer)->post(route('employer.postings.store'), [
        'type' => 'job',
        'title' => 'Formatted Role',
        'description' => '<h2 onclick="alert(1)">About the role</h2><p><strong>Build</strong> useful systems.</p><ul><li>Write code</li></ul><script>alert("x")</script>',
        'location' => 'Cyberjaya',
    ]);

    $response->assertRedirect();

    $posting = Posting::query()->where('title', 'Formatted Role')->first();

    expect($posting?->description)
        ->toContain('<h2>About the role</h2>')
        ->toContain('<strong>Build</strong>')
        ->toContain('<ul><li>Write code</li></ul>')
        ->not->toContain('onclick')
        ->not->toContain('<script>');
});

test('salary range max must be greater than or equal to min when creating posting', function () {
    $employer = User::factory()->create([
        'role' => UserRole::Employer->value,
        'status' => UserStatus::Active->value,
    ]);

    $response = $this->actingAs($employer)->post(route('employer.postings.store'), [
        'type' => 'job',
        'title' => 'Invalid Salary Role',
        'description' => 'This posting should fail validation.',
        'salary_min' => 5000,
        'salary_max' => 3000,
    ]);

    $response->assertSessionHasErrors(['salary_max']);
    expect(Posting::query()->where('title', 'Invalid Salary Role')->exists())->toBeFalse();
});

test('alumni can create job or internship posting', function () {
    $alumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Active->value,
    ]);

    $response = $this->actingAs($alumni)->post(route('alumni.postings.store'), [
        'type' => 'job',
        'title' => 'Junior Data Engineer',
        'description' => 'Maintain and improve ETL pipelines.',
        'location' => 'Remote',
        'application_url' => 'https://example.com/jobs/alumni-data-engineer',
    ]);

    $response->assertRedirect();

    $posting = Posting::query()->where('user_id', $alumni->id)->first();

    expect($posting)->not->toBeNull();
    expect($posting?->title)->toBe('Junior Data Engineer');
    expect($posting?->status?->value ?? $posting?->status)->toBe('pending');
});

test('unapproved employer cannot create posting before admin approval', function () {
    $employer = User::factory()->create([
        'role' => UserRole::Employer->value,
        'status' => UserStatus::Pending->value,
    ]);

    $response = $this
        ->withoutMiddleware(CheckUserStatus::class)
        ->actingAs($employer)
        ->post(route('employer.postings.store'), [
            'type' => 'job',
            'title' => 'Blocked Post',
            'description' => 'Should not be created.',
        ]);

    $response->assertForbidden();
    expect(Posting::query()->where('title', 'Blocked Post')->exists())->toBeFalse();
});

test('unapproved alumni cannot create posting before admin approval', function () {
    $alumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Pending->value,
    ]);

    $response = $this
        ->withoutMiddleware(CheckUserStatus::class)
        ->actingAs($alumni)
        ->post(route('alumni.postings.store'), [
            'type' => 'job',
            'title' => 'Blocked Alumni Post',
            'description' => 'Should not be created.',
        ]);

    $response->assertForbidden();
    expect(Posting::query()->where('title', 'Blocked Alumni Post')->exists())->toBeFalse();
});

test('employer can edit their own posting', function () {
    $employer = User::factory()->create([
        'role' => UserRole::Employer->value,
        'status' => UserStatus::Active->value,
    ]);

    $posting = Posting::query()->create([
        'user_id' => $employer->id,
        'type' => 'job',
        'title' => 'Original Title',
        'description' => 'Original description.',
        'status' => 'approved',
    ]);

    $response = $this->actingAs($employer)->patch(route('employer.postings.update', $posting), [
        'type' => 'job',
        'title' => 'Updated Title',
        'description' => 'Updated description.',
        'location' => 'Remote',
        'application_url' => 'https://example.com/updated-role',
    ]);

    $response->assertRedirect();
    $posting->refresh();

    expect($posting->title)->toBe('Updated Title');
    expect($posting->location)->toBe('Remote');
    expect($posting->status?->value ?? $posting->status)->toBe('pending');
});

test('alumni can edit their own posting', function () {
    $alumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Active->value,
    ]);

    $posting = Posting::query()->create([
        'user_id' => $alumni->id,
        'type' => 'job',
        'title' => 'Original Alumni Title',
        'description' => 'Original alumni description.',
        'status' => 'approved',
    ]);

    $response = $this->actingAs($alumni)->patch(route('alumni.postings.update', $posting), [
        'type' => 'job',
        'title' => 'Updated Alumni Title',
        'description' => 'Updated alumni description.',
        'location' => 'Cyberjaya',
    ]);

    $response->assertRedirect();
    $posting->refresh();

    expect($posting->title)->toBe('Updated Alumni Title');
    expect($posting->location)->toBe('Cyberjaya');
    expect($posting->status?->value ?? $posting->status)->toBe('pending');
});

test('editing rejected posting resubmits it for review and clears rejection reason', function () {
    $employer = User::factory()->create([
        'role' => UserRole::Employer->value,
        'status' => UserStatus::Active->value,
    ]);

    $posting = Posting::query()->create([
        'user_id' => $employer->id,
        'type' => 'job',
        'title' => 'Rejected Title',
        'description' => 'Rejected description.',
        'status' => 'rejected',
        'rejection_reason' => 'Please add clearer scope and qualifications.',
    ]);

    $response = $this->actingAs($employer)->patch(route('employer.postings.update', $posting), [
        'type' => 'job',
        'title' => 'Updated Resubmission',
        'description' => 'Updated details for review.',
        'location' => 'Remote',
    ]);

    $response->assertRedirect();
    $posting->refresh();

    expect($posting->status?->value ?? $posting->status)->toBe('pending');
    expect($posting->rejection_reason)->toBeNull();
});

test('employer cannot edit another employer posting', function () {
    $owner = User::factory()->create([
        'role' => UserRole::Employer->value,
        'status' => UserStatus::Active->value,
    ]);

    $otherEmployer = User::factory()->create([
        'role' => UserRole::Employer->value,
        'status' => UserStatus::Active->value,
    ]);

    $posting = Posting::query()->create([
        'user_id' => $owner->id,
        'type' => 'job',
        'title' => 'Owner Post',
        'description' => 'Owner description.',
        'status' => 'approved',
    ]);

    $response = $this->actingAs($otherEmployer)->patch(route('employer.postings.update', $posting), [
        'type' => 'job',
        'title' => 'Malicious Update',
        'description' => 'Attempted update.',
    ]);

    $response->assertForbidden();
    expect($posting->refresh()->title)->toBe('Owner Post');
});

test('alumni cannot edit another alumni posting', function () {
    $owner = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Active->value,
    ]);

    $otherAlumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Active->value,
    ]);

    $posting = Posting::query()->create([
        'user_id' => $owner->id,
        'type' => 'job',
        'title' => 'Owner Alumni Post',
        'description' => 'Owner alumni description.',
        'status' => 'approved',
    ]);

    $response = $this->actingAs($otherAlumni)->patch(route('alumni.postings.update', $posting), [
        'type' => 'job',
        'title' => 'Malicious Alumni Update',
        'description' => 'Attempted alumni update.',
    ]);

    $response->assertForbidden();
    expect($posting->refresh()->title)->toBe('Owner Alumni Post');
});

test('pending posting is hidden from student listing until admin approval', function () {
    $employer = User::factory()->create([
        'role' => UserRole::Employer->value,
        'status' => UserStatus::Active->value,
        'company_name' => 'Hidden Co',
    ]);

    $student = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);

    $pendingPosting = Posting::query()->create([
        'user_id' => $employer->id,
        'type' => 'job',
        'title' => 'Pending Job',
        'description' => 'Awaiting review.',
        'status' => 'pending',
    ]);

    $response = $this->actingAs($student)->get(route('postings.index'));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('postings/Index')
        ->has('postings', 0));

    $pendingPosting->update(['status' => 'approved']);

    $responseAfterApproval = $this->actingAs($student)->get(route('postings.index'));

    $responseAfterApproval->assertOk()->assertInertia(fn (Assert $page) => $page
        ->has('postings', 1)
        ->where('postings.0.title', 'Pending Job'));
});

test('admin approval gives posting a three month expiry window', function () {
    $admin = User::factory()->create([
        'role' => UserRole::Admin->value,
        'status' => UserStatus::Active->value,
    ]);

    $employer = User::factory()->create([
        'role' => UserRole::Employer->value,
        'status' => UserStatus::Active->value,
    ]);

    $posting = Posting::query()->create([
        'user_id' => $employer->id,
        'type' => 'job',
        'title' => 'Expiry Window Role',
        'description' => 'Needs a controlled vacancy window.',
        'status' => PostingStatus::Pending->value,
    ]);

    $this->actingAs($admin)->patch(route('admin.posting-approvals.update', $posting), [
        'status' => PostingStatus::Approved->value,
    ])->assertRedirect();

    $posting->refresh();

    expect($posting->status)->toBe(PostingStatus::Approved)
        ->and($posting->expires_at)->not->toBeNull()
        ->and($posting->expires_at?->isSameDay(now()->addMonths(3)))->toBeTrue();
});

test('expired approved postings are hidden from public listings', function () {
    $employer = User::factory()->create([
        'role' => UserRole::Employer->value,
        'status' => UserStatus::Active->value,
        'company_name' => 'Expired Co',
    ]);

    $student = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);

    $posting = Posting::query()->create([
        'user_id' => $employer->id,
        'type' => 'job',
        'title' => 'Expired Role',
        'description' => 'This should no longer be public.',
        'status' => PostingStatus::Approved->value,
        'expires_at' => now()->subDay(),
    ]);

    $response = $this->actingAs($student)->get(route('postings.index'));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('postings/Index')
        ->has('postings', 0));

    expect($posting->refresh()->status)->toBe(PostingStatus::Expired);
});

test('employer can renew expired posting for admin review', function () {
    $employer = User::factory()->create([
        'role' => UserRole::Employer->value,
        'status' => UserStatus::Active->value,
    ]);

    $posting = Posting::query()->create([
        'user_id' => $employer->id,
        'type' => 'internship',
        'title' => 'Renewable Internship',
        'description' => 'Still available after expiry.',
        'status' => PostingStatus::Expired->value,
        'expires_at' => now()->subDay(),
    ]);

    $this->actingAs($employer)
        ->patch(route('employer.postings.renew', $posting))
        ->assertRedirect();

    $posting->refresh();

    expect($posting->status)->toBe(PostingStatus::Pending)
        ->and($posting->expires_at)->toBeNull()
        ->and($posting->renewed_at)->not->toBeNull();
});

test('posting expiry command expires only approved postings past their vacancy window', function () {
    $employer = User::factory()->create([
        'role' => UserRole::Employer->value,
        'status' => UserStatus::Active->value,
    ]);

    $expiredApproved = Posting::query()->create([
        'user_id' => $employer->id,
        'type' => 'job',
        'title' => 'Expired Approved Role',
        'description' => 'This posting should be expired by the command.',
        'status' => PostingStatus::Approved->value,
        'expires_at' => now()->subMinute(),
    ]);

    $futureApproved = Posting::query()->create([
        'user_id' => $employer->id,
        'type' => 'internship',
        'title' => 'Future Approved Role',
        'description' => 'This posting should remain public.',
        'status' => PostingStatus::Approved->value,
        'expires_at' => now()->addDay(),
    ]);

    $pendingExpired = Posting::query()->create([
        'user_id' => $employer->id,
        'type' => 'job',
        'title' => 'Pending Expired Role',
        'description' => 'Pending postings should not be expired by this command.',
        'status' => PostingStatus::Pending->value,
        'expires_at' => now()->subDay(),
    ]);

    $rejectedExpired = Posting::query()->create([
        'user_id' => $employer->id,
        'type' => 'job',
        'title' => 'Rejected Expired Role',
        'description' => 'Rejected postings should not be changed by this command.',
        'status' => PostingStatus::Rejected->value,
        'expires_at' => now()->subDay(),
    ]);

    $this->artisan('postings:expire')
        ->expectsOutput('Expired postings: 1')
        ->assertExitCode(0);

    expect($expiredApproved->refresh()->status)->toBe(PostingStatus::Expired)
        ->and($futureApproved->refresh()->status)->toBe(PostingStatus::Approved)
        ->and($pendingExpired->refresh()->status)->toBe(PostingStatus::Pending)
        ->and($rejectedExpired->refresh()->status)->toBe(PostingStatus::Rejected);
});
