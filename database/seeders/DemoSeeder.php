<?php

namespace Database\Seeders;

use App\Enums\PostingStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DemoSeeder extends Seeder
{
    private const PASSWORD = 'password';

    public function run(): void
    {
        $now = Carbon::now();

        // ── Admin ─────────────────────────────────────────────────────────────
        $adminId = $this->user([
            'name' => 'Admin MMU',
            'email' => 'admin@mmu-connect.test',
            'role' => UserRole::Admin->value,
            'status' => UserStatus::Active->value,
        ]);

        // ── Alumni (active) ───────────────────────────────────────────────────
        $alumni = [
            [
                'user' => [
                    'name' => 'Dr. Sarah Lim',
                    'email' => 'sarah.lim@alumni.test',
                    'graduation_year' => 2018,
                ],
                'profile' => [
                    'faculty' => 'Faculty of Computing and Informatics',
                    'grad_year' => 2018,
                    'company' => 'Google Malaysia',
                    'current_company' => 'Google Malaysia',
                    'job_title' => 'Senior Software Engineer',
                    'industry' => 'Technology',
                    'location' => 'Kuala Lumpur, Malaysia',
                    'is_open_to_mentorship' => true,
                    'bio' => 'Passionate about distributed systems and cloud architecture. Love helping fresh graduates break into the tech industry.',
                    'linkedin_url' => 'https://linkedin.com/in/sarah-lim',
                    'skills' => json_encode(['Python', 'Go', 'Kubernetes', 'System Design', 'Cloud Architecture']),
                ],
            ],
            [
                'user' => [
                    'name' => 'Ahmad Farouk',
                    'email' => 'ahmad.farouk@alumni.test',
                    'graduation_year' => 2020,
                ],
                'profile' => [
                    'faculty' => 'Faculty of Engineering and Technology',
                    'grad_year' => 2020,
                    'company' => 'Grab',
                    'current_company' => 'Grab',
                    'job_title' => 'Product Manager',
                    'industry' => 'Technology',
                    'location' => 'Petaling Jaya, Malaysia',
                    'is_open_to_mentorship' => true,
                    'bio' => 'Ex-engineer turned PM. Enjoy bridging the gap between technical teams and business stakeholders.',
                    'linkedin_url' => 'https://linkedin.com/in/ahmad-farouk',
                    'skills' => json_encode(['Product Management', 'Agile', 'SQL', 'Data Analysis', 'Roadmapping']),
                ],
            ],
            [
                'user' => [
                    'name' => 'Priya Menon',
                    'email' => 'priya.menon@alumni.test',
                    'graduation_year' => 2019,
                ],
                'profile' => [
                    'faculty' => 'Faculty of Computing and Informatics',
                    'grad_year' => 2019,
                    'company' => 'Maybank',
                    'current_company' => 'Maybank',
                    'job_title' => 'Data Scientist',
                    'industry' => 'Banking & Finance',
                    'location' => 'Kuala Lumpur, Malaysia',
                    'is_open_to_mentorship' => false,
                    'bio' => 'Working on ML models for fraud detection and credit scoring at Maybank Group.',
                    'linkedin_url' => 'https://linkedin.com/in/priya-menon',
                    'skills' => json_encode(['Python', 'Machine Learning', 'TensorFlow', 'SQL', 'Statistics']),
                ],
            ],
            [
                'user' => [
                    'name' => 'Daniel Wong',
                    'email' => 'daniel.wong@alumni.test',
                    'graduation_year' => 2021,
                ],
                'profile' => [
                    'faculty' => 'Faculty of Management',
                    'grad_year' => 2021,
                    'company' => 'CIMB Group',
                    'current_company' => 'CIMB Group',
                    'job_title' => 'Business Analyst',
                    'industry' => 'Banking & Finance',
                    'location' => 'Cyberjaya, Malaysia',
                    'is_open_to_mentorship' => true,
                    'bio' => 'Helping CIMB digitise its retail banking operations. Happy to guide final-year students on career transitions.',
                    'linkedin_url' => 'https://linkedin.com/in/daniel-wong',
                    'skills' => json_encode(['Business Analysis', 'SQL', 'PowerBI', 'Process Improvement', 'Excel']),
                ],
            ],
            [
                'user' => [
                    'name' => 'Nurul Ain',
                    'email' => 'nurul.ain@alumni.test',
                    'graduation_year' => 2022,
                ],
                'profile' => [
                    'faculty' => 'Faculty of Creative Multimedia',
                    'grad_year' => 2022,
                    'company' => 'Astro Malaysia',
                    'current_company' => 'Astro Malaysia',
                    'job_title' => 'UX Designer',
                    'industry' => 'Media & Entertainment',
                    'location' => 'Kuala Lumpur, Malaysia',
                    'is_open_to_mentorship' => false,
                    'bio' => 'Designing user experiences for Astro\'s streaming platforms. Passionate about accessibility and inclusive design.',
                    'linkedin_url' => 'https://linkedin.com/in/nurul-ain',
                    'skills' => json_encode(['Figma', 'UX Research', 'Prototyping', 'Design Systems', 'Accessibility']),
                ],
            ],
        ];

        $alumniIds = [];
        foreach ($alumni as $a) {
            $uid = $this->user(array_merge([
                'role' => UserRole::Alumni->value,
                'status' => UserStatus::Active->value,
            ], $a['user']));
            $alumniIds[] = $uid;
            DB::table('alumni_profiles')->insert(array_merge([
                'user_id' => $uid,
                'created_at' => $now,
                'updated_at' => $now,
            ], $a['profile']));
        }

        // ── Students (active) ────────────────────────────────────────────────
        $students = [
            [
                'user' => ['name' => 'Amir Hamzah', 'email' => 'amir.hamzah@student.mmu.edu.my'],
                'profile' => [
                    'student_id' => 'B2110001',
                    'faculty' => 'Faculty of Computing and Informatics',
                    'program' => 'Bachelor of Computer Science (Hons)',
                    'bio' => 'Final year CS student interested in backend engineering and distributed systems.',
                    'linkedin_url' => 'https://linkedin.com/in/amir-hamzah',
                ],
            ],
            [
                'user' => ['name' => 'Mei Lin Tan', 'email' => 'meilin.tan@student.mmu.edu.my'],
                'profile' => [
                    'student_id' => 'B2110042',
                    'faculty' => 'Faculty of Computing and Informatics',
                    'program' => 'Bachelor of Information Technology (Hons)',
                    'bio' => 'IT student passionate about data analytics and business intelligence.',
                    'linkedin_url' => 'https://linkedin.com/in/meilin-tan',
                ],
            ],
            [
                'user' => ['name' => 'Hafiz Zulkifli', 'email' => 'hafiz.zulkifli@student.mmu.edu.my'],
                'profile' => [
                    'student_id' => 'B2110088',
                    'faculty' => 'Faculty of Engineering and Technology',
                    'program' => 'Bachelor of Electrical Engineering (Hons)',
                    'bio' => 'Engineering student looking for internship opportunities in embedded systems.',
                    'linkedin_url' => null,
                ],
            ],
        ];

        $studentIds = [];
        foreach ($students as $s) {
            $uid = $this->user(array_merge([
                'role' => UserRole::Student->value,
                'status' => UserStatus::Active->value,
            ], $s['user']));
            $studentIds[] = $uid;
            DB::table('student_profiles')->insert(array_merge([
                'user_id' => $uid,
                'created_at' => $now,
                'updated_at' => $now,
            ], $s['profile']));
        }

        // ── Employers (active) ───────────────────────────────────────────────
        $employers = [
            [
                'user' => [
                    'name' => 'TechNova Solutions',
                    'email' => 'hr@technova.test',
                    'company_name' => 'TechNova Solutions',
                ],
                'profile' => [
                    'company_website' => 'https://technova.my',
                    'industry' => 'Technology',
                    'company_size' => '51-200',
                    'company_description' => 'TechNova Solutions is a Malaysian software house specialising in enterprise SaaS products for the retail and logistics sector.',
                ],
            ],
            [
                'user' => [
                    'name' => 'Axiata Digital',
                    'email' => 'careers@axiata-digital.test',
                    'company_name' => 'Axiata Digital',
                ],
                'profile' => [
                    'company_website' => 'https://axiatadigital.com',
                    'industry' => 'Telecommunications',
                    'company_size' => '1001+',
                    'company_description' => 'Axiata Digital is the digital arm of Axiata Group, focused on fintech, digital advertising, and cloud services across Southeast Asia.',
                ],
            ],
        ];

        $employerIds = [];
        foreach ($employers as $e) {
            $uid = $this->user(array_merge([
                'role' => UserRole::Employer->value,
                'status' => UserStatus::Active->value,
            ], $e['user']));
            $employerIds[] = $uid;
            DB::table('employer_profiles')->insert(array_merge([
                'user_id' => $uid,
                'created_at' => $now,
                'updated_at' => $now,
            ], $e['profile']));
        }

        // ── Pending users (for admin approval demo) ──────────────────────────
        $this->user([
            'name' => 'Kevin Raj',
            'email' => 'kevin.raj@alumni.test',
            'role' => UserRole::Alumni->value,
            'status' => UserStatus::Pending->value,
            'graduation_year' => 2023,
        ]);

        $this->user([
            'name' => 'ByteForge Sdn Bhd',
            'email' => 'admin@byteforge.test',
            'role' => UserRole::Employer->value,
            'status' => UserStatus::Pending->value,
            'company_name' => 'ByteForge Sdn Bhd',
        ]);

        // ── Job Postings ─────────────────────────────────────────────────────
        $technovaId = $employerIds[0];
        $axiataId = $employerIds[1];

        $postings = [
            [
                'user_id' => $technovaId,
                'type' => 'job',
                'title' => 'Software Engineer (Backend)',
                'description' => "We are looking for a talented Backend Software Engineer to join our growing engineering team.\n\n**Responsibilities:**\n- Design and build RESTful APIs using Laravel and Go\n- Collaborate with frontend engineers and product managers\n- Own features from design to deployment\n- Participate in code reviews and technical planning\n\n**Requirements:**\n- Degree in Computer Science or related field\n- 1–3 years of backend development experience\n- Proficient in PHP, Laravel, or Go\n- Familiarity with Docker and CI/CD pipelines\n- Strong problem-solving skills",
                'location' => 'Cyberjaya, Selangor (Hybrid)',
                'salary_min' => 3500,
                'salary_max' => 5500,
                'status' => PostingStatus::Approved->value,
                'application_url' => 'https://technova.my/careers',
                'expires_at' => $now->copy()->addMonths(2),
            ],
            [
                'user_id' => $technovaId,
                'type' => 'internship',
                'title' => 'Frontend Developer Intern',
                'description' => "Join TechNova as a Frontend Intern and work on real products used by thousands of Malaysian SMEs.\n\n**What you'll do:**\n- Build and maintain Vue 3 components\n- Work on responsive UI with Tailwind CSS\n- Collaborate with designers on Figma specs\n- Write unit tests for your components\n\n**Requirements:**\n- Currently pursuing a degree in CS, IT, or Multimedia\n- Basic knowledge of HTML, CSS, JavaScript\n- Familiarity with Vue or React is a plus\n- Available for at least 3 months",
                'location' => 'Cyberjaya, Selangor',
                'salary_min' => 800,
                'salary_max' => 1200,
                'status' => PostingStatus::Approved->value,
                'application_url' => 'https://technova.my/careers/intern',
                'expires_at' => $now->copy()->addMonths(1),
            ],
            [
                'user_id' => $axiataId,
                'type' => 'job',
                'title' => 'Data Analyst — Digital Products',
                'description' => "Axiata Digital is looking for a Data Analyst to help unlock insights from our digital product suite across ASEAN.\n\n**Responsibilities:**\n- Build dashboards and reports using PowerBI and Looker\n- Analyse user behaviour data from mobile and web platforms\n- Partner with product teams to define KPIs and metrics\n- Drive A/B testing frameworks\n\n**Requirements:**\n- Degree in Statistics, Mathematics, Computer Science, or related field\n- Proficiency in SQL and Python (pandas, numpy)\n- Experience with PowerBI or Tableau\n- Strong communication skills — ability to translate data into stories",
                'location' => 'Kuala Lumpur (On-site)',
                'salary_min' => 4000,
                'salary_max' => 6500,
                'status' => PostingStatus::Approved->value,
                'application_url' => 'https://axiatadigital.com/careers',
                'expires_at' => $now->copy()->addMonths(3),
            ],
            [
                'user_id' => $axiataId,
                'type' => 'internship',
                'title' => 'Cloud Infrastructure Intern',
                'description' => "Get hands-on experience with enterprise-scale cloud infrastructure at one of Southeast Asia's leading telcos.\n\n**What you'll do:**\n- Assist with AWS and Azure infrastructure provisioning\n- Monitor system performance and assist in incident response\n- Write automation scripts using Python/Bash\n- Document runbooks and architecture diagrams\n\n**Requirements:**\n- Pursuing a degree in Computer Science, Electrical Engineering, or IT\n- Basic Linux command line knowledge\n- Interest in DevOps, cloud, or networking\n- Available for 4–6 months internship",
                'location' => 'Kuala Lumpur',
                'salary_min' => 1000,
                'salary_max' => 1500,
                'status' => PostingStatus::Pending->value,
                'application_url' => null,
                'expires_at' => null,
            ],
        ];

        foreach ($postings as $p) {
            DB::table('postings')->insert(array_merge($p, [
                'rejection_reason' => null,
                'renewed_at' => null,
                'created_at' => $now->copy()->subDays(rand(3, 14)),
                'updated_at' => $now,
            ]));
        }

        // ── Events (created by admin) ─────────────────────────────────────────
        $events = [
            [
                'created_by' => $adminId,
                'title' => 'Alumni Career Talk: Breaking Into Big Tech',
                'description' => 'Join us for an inspiring career talk featuring MMU alumni now working at Google, Grab, and Shopee. They will share their journeys, interview tips, and what it really takes to land a role at a top tech company. Q&A session included.',
                'mode' => 'offline',
                'starts_at' => $now->copy()->addWeeks(2)->setTime(10, 0),
                'ends_at' => $now->copy()->addWeeks(2)->setTime(12, 30),
                'capacity' => 100,
                'location' => 'Lecture Hall A, MMU Cyberjaya',
                'meeting_url' => null,
                'status' => 'published',
            ],
            [
                'created_by' => $adminId,
                'title' => 'Webinar: Navigating Your First Year After Graduation',
                'description' => 'A practical online webinar for final-year students and fresh graduates covering salary negotiation, work culture, mental health in the workplace, and financial planning basics. Hosted by MMU Alumni Network.',
                'mode' => 'online',
                'starts_at' => $now->copy()->addDays(5)->setTime(14, 0),
                'ends_at' => $now->copy()->addDays(5)->setTime(16, 0),
                'capacity' => 200,
                'location' => null,
                'meeting_url' => 'https://zoom.us/j/demo-mmu',
                'status' => 'published',
            ],
            [
                'created_by' => $adminId,
                'title' => 'MMU Alumni Networking Night 2026',
                'description' => 'An annual evening gathering for MMU alumni and students to reconnect, expand professional networks, and explore career opportunities. Light refreshments provided. Dress code: Smart casual.',
                'mode' => 'offline',
                'starts_at' => $now->copy()->addMonths(1)->setTime(18, 0),
                'ends_at' => $now->copy()->addMonths(1)->setTime(21, 0),
                'capacity' => 150,
                'location' => 'MMU Grand Hall, Cyberjaya',
                'meeting_url' => null,
                'status' => 'published',
            ],
            [
                'created_by' => $adminId,
                'title' => 'FYP Showcase & Industry Demo Day',
                'description' => 'Final Year Project presentations open to alumni, employers, and industry partners. Students will demo their projects and pitch to a panel of alumni judges. Employers welcome to scout talent.',
                'mode' => 'offline',
                'starts_at' => $now->copy()->addWeeks(3)->setTime(9, 0),
                'ends_at' => $now->copy()->addWeeks(3)->setTime(17, 0),
                'capacity' => null,
                'location' => 'MMU Multi-purpose Hall, Cyberjaya',
                'meeting_url' => null,
                'status' => 'published',
            ],
        ];

        $eventIds = [];
        foreach ($events as $e) {
            $eventIds[] = DB::table('events')->insertGetId(array_merge($e, [
                'latitude' => null,
                'longitude' => null,
                'poster_path' => null,
                'created_at' => $now->copy()->subDays(rand(5, 20)),
                'updated_at' => $now,
            ]));
        }

        // ── Event Registrations ───────────────────────────────────────────────
        $registrations = [
            [$eventIds[0], $studentIds[0]],
            [$eventIds[0], $studentIds[1]],
            [$eventIds[1], $studentIds[0]],
            [$eventIds[1], $studentIds[2]],
            [$eventIds[2], $studentIds[1]],
            [$eventIds[0], $alumniIds[2]],
        ];

        foreach ($registrations as [$eid, $uid]) {
            DB::table('event_registrations')->insertOrIgnore([
                'event_id' => $eid,
                'user_id' => $uid,
                'reminder_sent_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // ── Mentorship Requests ───────────────────────────────────────────────

        // Accepted: Amir → Dr. Sarah (with conversation)
        $acceptedId = DB::table('mentorship_requests')->insertGetId([
            'student_id' => $studentIds[0],
            'alumni_id' => $alumniIds[0],
            'title' => 'Guidance on backend engineering career path',
            'request_message' => "Dear Dr. Sarah,\n\nI am a final-year CS student at MMU and I have been following your career at Google with great admiration. I would love to learn from your experience in distributed systems and how to prepare for technical interviews at top tech companies.\n\nI am particularly struggling with system design questions and would appreciate any guidance you could offer.\n\nThank you for considering my request.",
            'status' => 'accepted',
            'responded_at' => $now->copy()->subDays(10),
            'created_at' => $now->copy()->subDays(14),
            'updated_at' => $now->copy()->subDays(10),
        ]);

        $messages = [
            [
                'sender_id' => $alumniIds[0],
                'message' => "Hi Amir! Welcome to our mentorship session. I am glad to connect with you. System design is indeed the trickiest part — let's work through it together.\n\nFirst, tell me what resources you have been using so far and what specific areas feel most unclear.",
                'created_at' => $now->copy()->subDays(10),
            ],
            [
                'sender_id' => $studentIds[0],
                'message' => "Thank you so much Dr. Sarah! I've been using the Grokking the System Design Interview course and watching some YouTube videos. I feel comfortable with basic components like load balancers and caches, but I get lost when asked to design something end-to-end like a URL shortener or a ride-sharing system.",
                'created_at' => $now->copy()->subDays(9),
            ],
            [
                'sender_id' => $alumniIds[0],
                'message' => "That is a great starting point! Here is my framework for any system design question:\n\n1. Clarify requirements (functional + non-functional)\n2. Estimate scale (daily users, reads vs writes)\n3. Define the API contract\n4. Draw the high-level design\n5. Deep dive into 1-2 bottlenecks\n\nFor a URL shortener, the key insight is: it is mostly a read-heavy system, so your caching strategy matters most. Let's try designing it together — start by telling me the functional requirements you would ask the interviewer.",
                'created_at' => $now->copy()->subDays(8),
            ],
            [
                'sender_id' => $studentIds[0],
                'message' => "Okay let me try!\n\nFunctional requirements:\n- Users can shorten a URL and get back a short code\n- Visiting the short URL redirects to the original\n- Users can optionally set an expiry date\n\nIs that a good start?",
                'created_at' => $now->copy()->subDays(7),
            ],
            [
                'sender_id' => $alumniIds[0],
                'message' => "Perfect start! You would also want to ask: can users create custom short codes? Do we need analytics (click counts)? Is login required?\n\nThese shape your data model significantly. You are on the right track though. Let's schedule a 1-hour mock interview session this weekend — I will play the interviewer. Does Saturday 10am work?",
                'created_at' => $now->copy()->subDays(6),
            ],
            [
                'sender_id' => $studentIds[0],
                'message' => "Saturday 10am works perfectly! I will prepare by reading up on consistent hashing and database sharding before then. Thank you so much Dr. Sarah, this is incredibly helpful!",
                'created_at' => $now->copy()->subDays(6),
            ],
        ];

        foreach ($messages as $m) {
            DB::table('mentorship_messages')->insert(array_merge($m, [
                'mentorship_request_id' => $acceptedId,
                'updated_at' => $m['created_at'],
            ]));
        }

        // Pending: Mei Lin → Ahmad Farouk
        DB::table('mentorship_requests')->insert([
            'student_id' => $studentIds[1],
            'alumni_id' => $alumniIds[1],
            'title' => 'Career transition from IT to Product Management',
            'request_message' => "Dear Ahmad,\n\nI am a final-year IT student at MMU and I am very interested in transitioning into Product Management after graduation. I noticed your background — starting as an engineer and moving into PM at Grab — is exactly the path I hope to follow.\n\nI would love to understand how you made that switch, what skills you built, and any advice for someone without direct PM experience trying to break in.\n\nThank you for your time!",
            'status' => 'pending',
            'responded_at' => null,
            'created_at' => $now->copy()->subDays(2),
            'updated_at' => $now->copy()->subDays(2),
        ]);

        // Pending: Hafiz → Daniel Wong
        DB::table('mentorship_requests')->insert([
            'student_id' => $studentIds[2],
            'alumni_id' => $alumniIds[3],
            'title' => 'Internship preparation — engineering to business analyst',
            'request_message' => "Hi Daniel,\n\nI am an engineering student but I have realised I enjoy the analytical and business side of things more than pure hardware. I have been exploring business analyst roles for my internship.\n\nYour experience at CIMB looks very relevant to what I want to do. Would you be willing to give me some guidance on how to position my engineering background for a BA internship?",
            'status' => 'pending',
            'responded_at' => null,
            'created_at' => $now->copy()->subDays(1),
            'updated_at' => $now->copy()->subDays(1),
        ]);

        // ── Points Logs (alumni engagement) ──────────────────────────────────
        $pointsData = [
            [$alumniIds[0], 10, 'profile_completed', 'profile', $now->copy()->subDays(20)->toDateString()],
            [$alumniIds[0], 5, 'mentorship_accepted', "mentorship_{$acceptedId}", $now->copy()->subDays(10)->toDateString()],
            [$alumniIds[1], 10, 'profile_completed', 'profile', $now->copy()->subDays(15)->toDateString()],
            [$alumniIds[2], 10, 'profile_completed', 'profile', $now->copy()->subDays(12)->toDateString()],
        ];

        foreach ($pointsData as [$uid, $pts, $action, $key, $date]) {
            DB::table('points_logs')->insertOrIgnore([
                'user_id' => $uid,
                'points' => $pts,
                'action' => $action,
                'context_key' => $key,
                'awarded_on' => $date,
                'description' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    private function user(array $attrs): int
    {
        $existing = DB::table('users')->where('email', $attrs['email'])->first();
        if ($existing) {
            return $existing->id;
        }

        return DB::table('users')->insertGetId(array_merge([
            'password' => Hash::make(self::PASSWORD),
            'email_verified_at' => now(),
            'remember_token' => null,
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
            'graduation_year' => null,
            'company_name' => null,
            'support_document_path' => null,
            'national_id' => null,
            'passport_number' => null,
            'first_name' => null,
            'last_name' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ], $attrs));
    }
}
