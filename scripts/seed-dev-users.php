<?php

use App\Models\AlumniProfile;
use App\Models\EmployerProfile;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

DB::statement('SET FOREIGN_KEY_CHECKS=0');
foreach (['alumni_profiles', 'student_profiles', 'employer_profiles', 'users'] as $t) {
    DB::table($t)->truncate();
}
DB::statement('SET FOREIGN_KEY_CHECKS=1');

$pwd = bcrypt('password');

$alumni = [
    ['Alice Tan',   'alice.tan@alumni.test',   'Acme Corp',     'Software Engineer',  'FCI', 2021],
    ['Brian Lee',   'brian.lee@alumni.test',   'Globex',        'Product Manager',    'FOM', 2020],
    ['Carol Wong',  'carol.wong@alumni.test',  'Initech',       'Data Scientist',     'FCI', 2022],
    ['David Chen',  'david.chen@alumni.test',  'Hooli',         'DevOps Lead',        'FOE', 2019],
    ['Emma Lim',    'emma.lim@alumni.test',    'Stark Industries', 'UX Designer',      'FCM', 2023],
];

foreach ($alumni as [$name, $email, $company, $title, $faculty, $year]) {
    $parts = explode(' ', $name, 2);
    $u = User::create([
        'name' => $name,
        'first_name' => $parts[0],
        'last_name' => $parts[1] ?? '',
        'email' => $email,
        'password' => $pwd,
        'role' => 'alumni',
        'status' => 'active',
        'graduation_year' => $year,
    ]);
    $u->forceFill(['email_verified_at' => now()])->save();
    AlumniProfile::create([
        'user_id' => $u->id,
        'current_company' => $company,
        'job_title' => $title,
        'industry' => 'Technology',
        'faculty' => $faculty,
        'grad_year' => $year,
        'is_open_to_mentorship' => true,
        'bio' => $name.' is an alumni mentor.',
    ]);
}

$students = [
    ['Faiz Hassan',     'faiz.hassan@student.mmu.edu.my',    'S001', 'FCI', 'BSc Computer Science'],
    ['Grace Yap',       'grace.yap@student.mmu.edu.my',      'S002', 'FCI', 'BSc Software Engineering'],
    ['Haziq Aziz',      'haziq.aziz@student.mmu.edu.my',     'S003', 'FOE', 'BEng Electronics'],
    ['Iris Chong',      'iris.chong@student.mmu.edu.my',     'S004', 'FOM', 'BBA Marketing'],
    ['Jamal Ibrahim',   'jamal.ibrahim@student.mmu.edu.my',  'S005', 'FCM', 'BA Visual Communication'],
];

foreach ($students as [$name, $email, $sid, $faculty, $program]) {
    $parts = explode(' ', $name, 2);
    $u = User::create([
        'name' => $name,
        'first_name' => $parts[0],
        'last_name' => $parts[1] ?? '',
        'email' => $email,
        'password' => $pwd,
        'role' => 'student',
        'status' => 'active',
    ]);
    $u->forceFill(['email_verified_at' => now()])->save();
    StudentProfile::create([
        'user_id' => $u->id,
        'student_id' => $sid,
        'faculty' => $faculty,
        'program' => $program,
        'bio' => $name.' is a current student.',
    ]);
}

$employers = [
    ['Karl Schmidt', 'karl@nimbus.test', 'Nimbus Labs',  'https://nimbus.test',  'Technology', '11-50'],
    ['Linda Oh',     'linda@boost.test', 'Boost Capital', 'https://boost.test',   'Finance',    '51-200'],
];

foreach ($employers as [$name, $email, $company, $website, $industry, $size]) {
    $parts = explode(' ', $name, 2);
    $u = User::create([
        'name' => $name,
        'first_name' => $parts[0],
        'last_name' => $parts[1] ?? '',
        'email' => $email,
        'password' => $pwd,
        'role' => 'employer',
        'status' => 'active',
        'company_name' => $company,
    ]);
    $u->forceFill(['email_verified_at' => now()])->save();
    EmployerProfile::create([
        'user_id' => $u->id,
        'company_website' => $website,
        'industry' => $industry,
        'company_size' => $size,
        'company_description' => $company.' is hiring through MMU Connect.',
    ]);
}

$admin = User::create([
    'name' => 'Maya Admin',
    'first_name' => 'Maya',
    'last_name' => 'Admin',
    'email' => 'admin@mmu-connect.test',
    'password' => $pwd,
    'role' => 'admin',
    'status' => 'active',
]);
$admin->forceFill(['email_verified_at' => now()])->save();

echo 'Seeded users: '.User::count().PHP_EOL;
foreach (User::orderBy('id')->get(['id', 'name', 'email', 'role', 'status']) as $u) {
    echo $u->id.' | '.$u->email.' | '.$u->role->value.' | '.$u->status->value.PHP_EOL;
}
echo 'All passwords: password'.PHP_EOL;
