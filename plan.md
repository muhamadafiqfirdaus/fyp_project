
# Digital Alumni Engagement and Networking Platform - Implementation Plan

## Project Overview
**Student:** Muhamad Afiq Firdaus  
**Course:** CPT6314 FYP 2 - Bachelor of IT (Hons) Information Systems, MMU  
**Supervisor:** Dr. Mohana Muniandy

**Platform Purpose:** A comprehensive web platform connecting MMU students, alumni, and employers for mentorship, job opportunities, events, and professional networking.

## Technology Stack
- **Frontend:** Vue 3 + TypeScript + Inertia.js + Tailwind CSS
- **Backend:** Laravel 13 (PHP 8.3)
- **Authentication:** Laravel Fortify
- **Database:** MySQL
- **Development Server:** Laravel Herd

## Database Schema

### Core Tables
1. **users** - Main user authentication table
   - id, name, email, password, role (enum: student|alumni|employer|admin), status (enum: pending|active|suspended), email_verified_at, created_at, updated_at

2. **alumni_profiles** - Extended profile for alumni users
   - id, user_id, student_id, graduation_year, degree, faculty, current_company, job_title, industry, linkedin_url, bio, profile_photo, is_available_for_mentorship, created_at, updated_at

3. **student_profiles** - Extended profile for students
   - id, user_id, student_id, current_year, degree, faculty, interests, bio, profile_photo, created_at, updated_at

4. **employer_profiles** - Extended profile for employer accounts
   - id, user_id, company_name, industry, company_size, company_description, website, verification_document, is_verified, created_at, updated_at

5. **jobs** - Job and internship postings
   - id, posted_by (user_id), title, description, job_type (enum: full-time|part-time|internship|contract), location, salary_range, requirements, status (enum: pending|approved|rejected|closed), admin_approved_at, admin_approved_by, created_at, updated_at

6. **events** - Platform events
   - id, created_by (user_id), title, description, event_type, start_datetime, end_datetime, location, max_attendees, image, status (enum: upcoming|ongoing|completed|cancelled), created_at, updated_at

7. **event_rsvp** - Event attendance tracking
   - id, event_id, user_id, status (enum: going|maybe|not_going), attended (boolean), rsvp_at, created_at, updated_at

8. **mentorship_requests** - Mentorship connection requests
   - id, student_id (user_id), alumni_id (user_id), message, status (enum: pending|accepted|rejected|completed), requested_at, responded_at, created_at, updated_at

9. **messages** - Messaging between mentor-mentee
   - id, mentorship_request_id, sender_id, message, is_read, created_at, updated_at

10. **points_log** - Track user activity points
    - id, user_id, points, action (e.g., 'profile_completed', 'event_attended', 'job_posted'), description, created_at

11. **badges** - Available achievement badges
    - id, name, description, icon, criteria, points_required, created_at, updated_at

12. **user_badges** - User badge achievements
    - id, user_id, badge_id, earned_at, created_at

## User Roles & Access Control

### Student Role
- Browse and search alumni directory
- Request mentorship from alumni
- View and apply to jobs/internships
- View and RSVP to events
- View own points and badges
- Update own profile

### Alumni Role
- All student permissions
- Post job opportunities
- Accept/reject mentorship requests
- Message mentees
- Toggle mentorship availability

### Employer Role
- Post job/internship listings (requires admin approval)
- View and manage own job postings
- Browse student/alumni profiles (limited)

### Admin Role
- Approve/reject user registrations
- Approve/reject job postings
- Create and manage events
- View analytics dashboard
- Manage badges and points system
- Suspend/activate users

## Implementation Modules (Ordered)

### Module 1: Foundation & Configuration
**Goal:** Set up database, environment, and core configurations

**Tasks:**
- Configure MySQL database connection (.env)
- Extend User model with role and status fields
- Create enum classes for roles and statuses (Laravel 11+)
- Set up middleware for role-based access control
- Configure Fortify for multi-role registration

**Files to create/modify:**
- `.env` - MySQL credentials
- `app/Enums/UserRole.php` - User role enum
- `app/Enums/UserStatus.php` - User status enum
- `app/Http/Middleware/CheckRole.php` - Role verification middleware
- `app/Http/Middleware/CheckUserStatus.php` - Status verification middleware
- `database/migrations/*_update_users_table.php` - Add role & status columns
- `config/fortify.php` - Configure Fortify features

### Module 2: Authentication & Registration
**Goal:** Implement multi-role registration with admin approval flow

**Tasks:**
- Create registration forms for each role (Student, Alumni, Employer)
- Implement role selection during registration
- Set default status to 'pending' on new registrations
- Create admin user approval interface
- Build login with role-based redirects
- Add email verification (optional)
- Create password reset flow

**Backend Files:**
- `app/Actions/Fortify/CreateNewUser.php` - Handle multi-role registration
- `app/Http/Controllers/Admin/UserApprovalController.php` - Approve/reject users
- `app/Http/Controllers/Auth/RegisterController.php` - Registration logic
- `routes/web.php` - Auth routes
- Database migrations for sessions table

**Frontend Files (Vue + Inertia):**
- `resources/js/Pages/Auth/Register.vue` - Registration page with role selection
- `resources/js/Pages/Auth/Login.vue` - Login page
- `resources/js/Pages/Auth/ForgotPassword.vue` - Password reset
- `resources/js/Pages/Auth/ResetPassword.vue` - New password form
- `resources/js/Pages/Admin/UserApprovals.vue` - Admin approval dashboard
- `resources/js/Components/Auth/RoleSelector.vue` - Role selection component

### Module 3: Profile Management
**Goal:** Build profile pages for each user role

**Tasks:**
- Create database migrations for alumni_profiles, student_profiles, employer_profiles
- Build Eloquent models with relationships
- Create profile edit forms for each role
- Implement file upload for profile photos and employer verification docs
- Add profile completion tracking
- Award points for profile completion (gamification integration)

**Backend Files:**
- `database/migrations/*_create_profiles_tables.php` - All profile tables
- `app/Models/AlumniProfile.php` - Alumni profile model
- `app/Models/StudentProfile.php` - Student profile model
- `app/Models/EmployerProfile.php` - Employer profile model
- `app/Http/Controllers/ProfileController.php` - Profile CRUD
- `app/Http/Requests/UpdateProfileRequest.php` - Form validation
- `app/Services/FileUploadService.php` - Handle file uploads

**Frontend Files:**
- `resources/js/Pages/Profile/Edit.vue` - Profile edit page (role-specific)
- `resources/js/Pages/Profile/Show.vue` - Profile view page
- `resources/js/Components/Profile/AlumniProfileForm.vue` - Alumni form
- `resources/js/Components/Profile/StudentProfileForm.vue` - Student form
- `resources/js/Components/Profile/EmployerProfileForm.vue` - Employer form
- `resources/js/Components/Profile/PhotoUpload.vue` - Photo upload component

### Module 4: Alumni Directory
**Goal:** Searchable directory of alumni with filtering

**Tasks:**
- Create alumni listing page with search and filters
- Implement search by name, company, graduation year, industry
- Add filter by faculty, year, availability for mentorship
- Create pagination for large result sets
- Add alumni profile public view
- Track directory views in points_log

**Backend Files:**
- `app/Http/Controllers/AlumniDirectoryController.php` - Directory listing & search
- `app/Services/AlumniSearchService.php` - Search logic with filters
- `routes/web.php` - Directory routes

**Frontend Files:**
- `resources/js/Pages/Alumni/Directory.vue` - Main directory page
- `resources/js/Components/Alumni/AlumniCard.vue` - Alumni card component
- `resources/js/Components/Alumni/SearchFilters.vue` - Search & filter UI
- `resources/js/Components/Alumni/AlumniProfile.vue` - Public profile view

### Module 5: Job & Internship Portal
**Goal:** Job posting and browsing with admin approval

**Tasks:**
- Create jobs table migration
- Build job posting form (alumni & employer only)
- Implement admin approval workflow for jobs
- Create job browsing and search interface
- Add job application tracking (external - just link/email)
- Award points for posting jobs
- Send notifications for job status changes

**Backend Files:**
- `database/migrations/*_create_jobs_table.php` - Jobs table
- `app/Models/Job.php` - Job model
- `app/Http/Controllers/JobController.php` - Job CRUD
- `app/Http/Controllers/Admin/JobApprovalController.php` - Admin approval
- `app/Http/Requests/CreateJobRequest.php` - Job validation
- `app/Policies/JobPolicy.php` - Authorization rules

**Frontend Files:**
- `resources/js/Pages/Jobs/Index.vue` - Job listings page
- `resources/js/Pages/Jobs/Show.vue` - Single job view
- `resources/js/Pages/Jobs/Create.vue` - Post new job
- `resources/js/Pages/Jobs/Edit.vue` - Edit job posting
- `resources/js/Pages/Admin/JobApprovals.vue` - Admin approval interface
- `resources/js/Components/Jobs/JobCard.vue` - Job card component
- `resources/js/Components/Jobs/JobFilters.vue` - Filter component

### Module 6: Mentorship System
**Goal:** Request-based mentorship with messaging

**Tasks:**
- Create mentorship_requests and messages tables
- Implement mentorship request flow (student → alumni)
- Build accept/reject functionality for alumni
- Create basic messaging interface (mentor ↔ mentee)
- Add mentorship request notifications
- Award points for mentorship activities
- Add mentorship status tracking

**Backend Files:**
- `database/migrations/*_create_mentorship_tables.php` - Mentorship & messages tables
- `app/Models/MentorshipRequest.php` - Request model
- `app/Models/Message.php` - Message model
- `app/Http/Controllers/MentorshipController.php` - Request handling
- `app/Http/Controllers/MessageController.php` - Messaging
- `app/Notifications/MentorshipRequestNotification.php` - Email notifications

**Frontend Files:**
- `resources/js/Pages/Mentorship/Index.vue` - Mentorship dashboard
- `resources/js/Pages/Mentorship/Requests.vue` - Request management
- `resources/js/Pages/Mentorship/Messages.vue` - Message thread view
- `resources/js/Components/Mentorship/RequestForm.vue` - Request form
- `resources/js/Components/Mentorship/MessageThread.vue` - Message component
- `resources/js/Components/Mentorship/RequestCard.vue` - Request card

### Module 7: Event Management
**Goal:** Create, manage, and RSVP to events

**Tasks:**
- Create events and event_rsvp tables
- Build event creation form (admin only)
- Implement event browsing and filtering
- Add RSVP functionality (going/maybe/not going)
- Track attendance and award points
- Add calendar view for events
- Send event reminders

**Backend Files:**
- `database/migrations/*_create_events_tables.php` - Events tables
- `app/Models/Event.php` - Event model
- `app/Models/EventRsvp.php` - RSVP model
- `app/Http/Controllers/EventController.php` - Event CRUD
- `app/Http/Controllers/EventRsvpController.php` - RSVP handling
- `app/Notifications/EventReminderNotification.php` - Reminders

**Frontend Files:**
- `resources/js/Pages/Events/Index.vue` - Event listings
- `resources/js/Pages/Events/Show.vue` - Event details
- `resources/js/Pages/Events/Create.vue` - Create event (admin)
- `resources/js/Pages/Events/Edit.vue` - Edit event (admin)
- `resources/js/Components/Events/EventCard.vue` - Event card
- `resources/js/Components/Events/RsvpButton.vue` - RSVP component
- `resources/js/Components/Events/CalendarView.vue` - Calendar view

### Module 8: Gamification System
**Goal:** Points, badges, and leaderboard for engagement

**Tasks:**
- Create points_log, badges, and user_badges tables
- Define badge criteria and point values
- Create badge seeder with initial badges
- Implement point awarding service
- Build badge checking and awarding logic
- Create leaderboard with rankings
- Add points history view
- Display badges on profiles

**Backend Files:**
- `database/migrations/*_create_gamification_tables.php` - Gamification tables
- `database/seeders/BadgeSeeder.php` - Initial badges
- `app/Models/PointsLog.php` - Points log model
- `app/Models/Badge.php` - Badge model
- `app/Models/UserBadge.php` - User badge model
- `app/Services/PointsService.php` - Point awarding logic
- `app/Services/BadgeService.php` - Badge checking logic
- `app/Http/Controllers/LeaderboardController.php` - Leaderboard rankings

**Frontend Files:**
- `resources/js/Pages/Gamification/Leaderboard.vue` - Leaderboard page
- `resources/js/Pages/Gamification/MyPoints.vue` - User points history
- `resources/js/Pages/Gamification/Badges.vue` - All badges display
- `resources/js/Components/Gamification/BadgeCard.vue` - Badge component
- `resources/js/Components/Gamification/PointsDisplay.vue` - Points widget
- `resources/js/Components/Gamification/LeaderboardTable.vue` - Rankings table

### Module 9: Admin Analytics Dashboard
**Goal:** Comprehensive admin dashboard with key metrics

**Tasks:**
- Create admin dashboard layout
- Build analytics for user registrations (pending, active, by role)
- Show job posting stats (pending, approved, applications)
- Display event metrics (upcoming, RSVPs, attendance)
- Show mentorship statistics (active, completed)
- Add user engagement metrics (top contributors, active users)
- Create charts for trend visualization
- Export functionality for reports

**Backend Files:**
- `app/Http/Controllers/Admin/DashboardController.php` - Dashboard data
- `app/Services/AnalyticsService.php` - Data aggregation logic
- `app/Http/Controllers/Admin/ReportController.php` - Export reports

**Frontend Files:**
- `resources/js/Pages/Admin/Dashboard.vue` - Main dashboard
- `resources/js/Components/Admin/StatCard.vue` - Stat widget
- `resources/js/Components/Admin/UserChart.vue` - User registration chart
- `resources/js/Components/Admin/EngagementChart.vue` - Engagement metrics
- `resources/js/Components/Admin/RecentActivity.vue` - Activity feed

### Module 10: Shared Components & Polish
**Goal:** Reusable components and final polish

**Tasks:**
- Create shared layout components (navbar, sidebar, footer)
- Build notification system UI
- Add loading states and error handling
- Implement toast notifications
- Create responsive navigation
- Add breadcrumbs
- Build search component
- Add modal components
- Implement form validation helpers
- Add accessibility improvements (ARIA labels, keyboard navigation)

**Frontend Files:**
- `resources/js/Layouts/AppLayout.vue` - Main app layout
- `resources/js/Layouts/AdminLayout.vue` - Admin layout
- `resources/js/Layouts/GuestLayout.vue` - Guest layout
- `resources/js/Components/Shared/Navbar.vue` - Navigation bar
- `resources/js/Components/Shared/Sidebar.vue` - Sidebar navigation
- `resources/js/Components/Shared/Footer.vue` - Footer
- `resources/js/Components/Shared/Notification.vue` - Notification component
- `resources/js/Components/Shared/Modal.vue` - Modal component
- `resources/js/Components/Shared/LoadingSpinner.vue` - Loading state
- `resources/js/Components/Shared/Toast.vue` - Toast notifications
- `resources/js/Components/Shared/Breadcrumbs.vue` - Breadcrumb navigation

## Security Best Practices

### Authentication & Authorization
- Use Laravel Fortify for secure authentication
- Implement CSRF protection (enabled by default in Laravel)
- Use Laravel middleware for role-based access control
- Hash passwords with bcrypt (Fortify default)
- Implement rate limiting on login and registration

### Database Security
- Use Eloquent ORM with parameter binding (prevents SQL injection)
- Never expose raw database queries to frontend
- Use database transactions for multi-step operations
- Implement soft deletes where appropriate

### File Upload Security
- Validate file types using MIME type checking
- Limit file sizes (max 2MB for images, 5MB for documents)
- Store uploaded files outside public directory when possible
- Generate unique filenames to prevent overwrites
- Scan files for malware (optional, using ClamAV)

### Data Validation
- Use Laravel Form Requests for all user inputs
- Sanitize output when displaying user content
- Validate on both frontend and backend
- Use Laravel's built-in XSS protection

### API Security
- Implement proper CORS settings
- Use API rate limiting
- Return appropriate HTTP status codes
- Never expose sensitive data in responses

## Development Workflow

### Initial Setup
1. Configure MySQL database and update .env
2. Run migrations: `php artisan migrate`
3. Seed initial data: `php artisan db:seed`
4. Install npm dependencies: `npm install`
5. Start dev server: `npm run dev` (Vite)
6. Start Laravel: `php artisan serve` (or Herd handles this)

### Module Development Pattern
1. Create database migrations
2. Build Eloquent models with relationships
3. Create controllers with business logic
4. Define routes in web.php
5. Build Vue components and pages
6. Test functionality in browser
7. Add form validation
8. Implement authorization policies
9. Add tests (optional but recommended)

### Code Quality
- Follow PSR-12 coding standards for PHP
- Use Laravel Pint for code formatting: `composer run lint`
- Use ESLint for Vue/TypeScript: `npm run lint`
- Write descriptive commit messages
- Keep components small and focused (single responsibility)
- Comment complex business logic

## Testing Strategy (Optional)

### Backend Testing (Pest/PHPUnit)
- Feature tests for each controller action
- Unit tests for services and complex logic
- Database factories for test data
- Test authentication flows
- Test authorization policies

### Frontend Testing (Vitest/Vue Test Utils)
- Component unit tests
- Integration tests for critical flows
- Test form validation
- Test user interactions

## Deployment Considerations

### Production Environment
- Use MySQL for production database
- Configure proper .env settings
- Enable caching: `php artisan config:cache`
- Optimize autoloader: `composer install --optimize-autoloader`
- Build assets: `npm run build`
- Set APP_ENV=production and APP_DEBUG=false
- Configure queue workers for background jobs
- Set up scheduled tasks (Laravel Scheduler)

### Server Requirements
- PHP 8.3+
- MySQL 8.0+
- Composer
- Node.js 18+
- Web server (Nginx/Apache with proper rewrite rules)

## Timeline Estimation

**Total Development Time:** 8-12 weeks (part-time development)

- Module 1 (Foundation): 3-5 days
- Module 2 (Auth): 5-7 days
- Module 3 (Profiles): 5-7 days
- Module 4 (Alumni Directory): 3-4 days
- Module 5 (Job Portal): 6-8 days
- Module 6 (Mentorship): 7-10 days
- Module 7 (Events): 5-7 days
- Module 8 (Gamification): 6-8 days
- Module 9 (Admin Dashboard): 5-7 days
- Module 10 (Polish): 4-6 days
- Testing & Bug Fixes: 7-10 days

## Success Criteria

### Core Functionality
✅ Users can register and login with role-based access  
✅ Admin can approve/reject user registrations  
✅ Each user role has appropriate profile management  
✅ Alumni directory is searchable and filterable  
✅ Jobs can be posted and require admin approval  
✅ Mentorship requests work end-to-end with messaging  
✅ Events can be created, browsed, and RSVP'd  
✅ Points are awarded for activities  
✅ Badges are earned based on criteria  
✅ Leaderboard displays top contributors  
✅ Admin dashboard shows key metrics

### Technical Requirements
✅ All database queries use Eloquent ORM (no raw SQL)  
✅ Role-based middleware protects routes  
✅ File uploads are validated and secure  
✅ Forms have proper validation (backend + frontend)  
✅ Responsive design works on mobile and desktop  
✅ No console errors in browser  
✅ Code follows Laravel and Vue best practices

### User Experience
✅ Intuitive navigation between modules  
✅ Fast page loads with proper loading states  
✅ Clear error messages for user actions  
✅ Confirmation dialogs for destructive actions  
✅ Toast notifications for success/error feedback  
✅ Accessible to users with disabilities (WCAG 2.1 AA)

## Notes & Considerations

### Future Enhancements (Post-FYP)
- Real-time chat with WebSockets (Laravel Reverb/Pusher)
- Advanced search with Elasticsearch/Algolia
- Email notifications for all major actions
- PDF report generation for admin
- Mobile app (React Native or Flutter)
- AI-powered mentorship matching
- Video call integration for mentorship
- Social media login (OAuth)

### Known Limitations
- Messaging is basic (no real-time updates, manual refresh needed)
- File uploads limited to 5MB
- No advanced analytics or data visualization
- Single language support (English only)

### Resources & References
- Laravel Documentation: https://laravel.com/docs
- Vue 3 Documentation: https://vuejs.org/guide
- Inertia.js Documentation: https://inertiajs.com
- Tailwind CSS: https://tailwindcss.com
- Laravel Fortify: https://laravel.com/docs/fortify
- MMU FYP Guidelines: (refer to supervisor)

---

## Progress Update

### Completed
- Module 1 (Foundation & Configuration) implemented:
  - MySQL `.env` configuration switched from SQLite to MySQL
  - Added `UserRole` and `UserStatus` enums
  - Added `CheckRole` and `CheckUserStatus` middleware and middleware aliases
  - Added user migration for `role` and `status` with defaults
  - Updated `User` model casts/fillable for role and status
  - Updated Fortify user creation to default new registrations to `status='pending'`
  - Applied `status:active` guard on dashboard route

### Current Test Result (Module 1)
- Migration status confirms `2026_04_05_143900_add_role_and_status_to_users_table` is applied.
- Focused auth/dashboard tests are currently failing due:
  - Existing test harness using SQLite in-memory without migrated schema.
  - Registration test assertions still expecting auto-authenticated post-registration behavior.

### Next Immediate Step
- Start Module 2 (Auth & Registration), including updating auth tests to match the new approval flow (`pending` users not treated as active users).

---

**Plan Created:** 2026-04-05  
**Last Updated:** 2026-04-05  
**Status:** In progress
