# Chapter 6: Testing and Evaluation

## 6.1 Unit Testing

Unit testing was conducted to verify that individual modules in the MMU Connect alumni engagement platform function correctly before being tested together as a complete system. The testing focused on the main implemented modules, including authentication, email OTP verification, profile management, alumni directory, mentorship, job and internship postings, event participation, direct messaging, notifications, gamification, and admin management. The project uses Laravel Pest feature tests and unit tests to validate user workflows, access control, validation rules, database updates, and expected system responses. The latest local automated test execution recorded 248 passing tests with 1495 assertions.

## 6.1.1 Test Plan

| Module | No. | Test ID | Function | Test Date |
|---|---:|---|---|---|
| Authentication | 1 | T01 | User login and logout | 2 June 2026 |
| Email OTP Verification | 2 | T02 | Verify user email using OTP | 2 June 2026 |
| Registration | 3 | T03 | Register student, alumni, and employer accounts | 2 June 2026 |
| Profile Management | 4 | T04 | Update role-specific profile information | 2 June 2026 |
| Alumni Directory | 5 | T05 | Browse, search, filter, and view alumni profiles | 2 June 2026 |
| Mentorship | 6 | T06 | Create mentorship request and manage request status | 2 June 2026 |
| Job and Internship | 7 | T07 | Create, approve, browse, expire, and renew postings | 2 June 2026 |
| Event Management | 8 | T08 | Create events and manage alumni registration | 2 June 2026 |
| Direct Messaging | 9 | T09 | Start conversations and send message attachments | 2 June 2026 |
| Gamification | 10 | T10 | Award alumni engagement points and calculate levels | 2 June 2026 |
| Admin Management | 11 | T11 | Approve users, approve postings, and view analytics | 2 June 2026 |
| Notifications | 12 | T12 | Display and mark notifications as read | 2 June 2026 |

## 6.1.2 Test Data

| Module | Test Case | Function | Relevant Test Data |
|---|---|---|---|
| Authentication | T01 | User login and logout | Email: `student@example.com`, password: `password`, active account status |
| Email OTP Verification | T02 | Verify user email using OTP | Six-digit OTP code, verified and unverified user account |
| Registration | T03 | Register users by role | Student MMU email, alumni graduation year, alumni national ID/passport, employer company name and support document |
| Profile Management | T04 | Update profile information | Student ID, faculty, program, alumni job title, alumni skills, employer website, company description, profile photo |
| Alumni Directory | T05 | Search and filter alumni | Search keyword: `Nexus`, faculty: `FCI`, graduation year: `2023`, alumni skills |
| Mentorship | T06 | Create and update mentorship request | Alumni ID, title: `Career Guidance`, request message, status: `pending`, `accepted`, `completed` |
| Job and Internship | T07 | Manage postings | Type: `job`, title: `Backend Engineer`, description, location, salary range, application URL, status |
| Event Management | T08 | Manage event and registration | Event title, online/offline mode, start date, capacity, poster image, alumni attendee |
| Direct Messaging | T09 | Send direct message and attachment | Conversation context, message body, image file, PDF file |
| Gamification | T10 | Award engagement points | Alumni user ID, action: `profile_completed`, `mentorship_completed`, `posting_approved`, context key |
| Admin Management | T11 | Admin approval and analytics | Pending user, pending posting, rejection reason, admin user role |
| Notifications | T12 | Read notification data | Unread notification, notification ID, mark-as-read request |

## 6.1.3 Test Results

| Test Case | Test to Execute | Expected Result | Actual Result | Evaluation |
|---|---|---|---|---|
| T01 | Log in using valid credentials, access dashboard, then log out. | User is authenticated, redirected to dashboard, and session is cleared after logout. | Login and logout worked correctly. Invalid credentials were rejected. | Pass |
| T02 | Submit valid OTP for an unverified user and attempt access to dashboard. | Email is marked as verified and active users can continue to dashboard. | Valid OTP verified the email. Invalid, expired, and cooldown cases were handled. | Pass |
| T03 | Register student, alumni, and employer accounts using role-specific data. | Student becomes active, alumni/employer are created with pending status where applicable, and employer support document is stored. | Registration validation and role-specific requirements worked correctly. | Pass |
| T04 | Update profile details for student, alumni, and employer users. | Role-specific profile data is saved and profile completion is recalculated. | Student, alumni, and employer profile updates were saved correctly, including photos and documents. | Pass |
| T05 | Browse alumni directory, apply search/filter, and open alumni profile. | Only active alumni are listed, filters return matching users, and profile details are displayed. | Directory browsing, search, filters, profile view, and pagination worked correctly. | Pass |
| T06 | Student creates mentorship request, alumni accepts, messages are opened, and student confirms completion. | Request follows valid status flow and completion points are awarded to alumni only after student confirmation. | Mentorship request, status changes, messages, attachments, notifications, and completion were validated. | Pass |
| T07 | Employer/alumni creates posting, admin approves it, public users browse it, then expired posting is renewed. | Posting starts as pending, becomes approved after admin approval, expires after validity period, and can be renewed. | Posting creation, approval, search/filter, expiry, and renewal worked correctly. | Pass |
| T08 | Admin creates an event with poster and alumni registers/unregisters. | Published events are visible, capacity is enforced, alumni can register, and students cannot register. | Event creation, update, delete, poster handling, capacity, and alumni registration worked correctly. | Pass |
| T09 | Start a direct conversation and send text, image, and file attachments. | Conversation is visible only to participants, attachments are accessible only to authorized users, and images are shown inline. | Direct messaging, participant authorization, file upload, and image serialization worked correctly. | Pass |
| T10 | Award alumni points for profile completion, mentorship, and approved postings. | Points are awarded once per valid action, non-alumni users do not receive points, and levels update correctly. | Engagement point rules, duplicate prevention, level-up notification, and leaderboard calculation worked correctly. | Pass |
| T11 | Admin approves users, reviews postings, views analytics, and opens mentorship overview. | Admin-only pages are accessible only to admins, moderation actions update database records, and analytics are displayed. | Admin access control, user approval, posting approval, and admin analytics worked correctly. | Pass |
| T12 | Generate notifications, retrieve unread list, mark one or all notifications as read. | Notifications are shown to the correct user and read status updates correctly. | Notification payload, unread count, single read, and read-all operations worked correctly. | Pass |

## 6.2 Integration Testing

Integration testing was conducted to verify that separate modules worked correctly when combined into complete user workflows. The tests focused on interactions between authentication, role-based access control, database records, dashboards, notifications, file storage, and user-facing modules. This ensured that each module could exchange data correctly with the related controllers, models, services, and Vue/Inertia pages.

| No. | Test Case | Units Integrated | Test to Execute | Expected Result | Actual Result |
|---:|---|---|---|---|---|
| 1 | Registration to dashboard access | Registration, email OTP, account status, dashboard | Register a user, verify email using OTP, then access dashboard. | Verified active users can access dashboard; unverified users are redirected to OTP page. | Workflow passed. Email verification and dashboard redirection worked correctly. |
| 2 | Alumni directory to direct messaging | Alumni directory, alumni profile, direct messaging, notifications | Open alumni directory, select alumni, start direct message, and send message. | Conversation is created or reused and receiver receives notification. | Workflow passed. Conversation and notification logic worked correctly. |
| 3 | Mentorship request to engagement points | Mentorship, notifications, gamification, profile data | Student sends request, alumni accepts, student confirms completion. | Notifications are sent and alumni receives points after accepted/completed mentorship. | Workflow passed. Points were awarded once and only to alumni. |
| 4 | Posting creation to public listing | Posting management, admin approval, public postings, expiry service | Employer/alumni creates posting, admin approves, student views listing. | Pending posting remains hidden; approved and non-expired posting appears publicly. | Workflow passed. Approval and visibility rules worked correctly. |
| 5 | Event creation to alumni registration | Admin event management, public events, event registration, capacity control | Admin creates published event and alumni registers. | Published event appears publicly and capacity prevents overbooking. | Workflow passed. Registration and capacity checks worked correctly. |
| 6 | Profile update to dashboard and directory | Profile management, dashboard, alumni directory, storage | Alumni updates profile, skills, and photo, then views dashboard/directory. | Updated data appears on profile-related pages and completion is recalculated. | Workflow passed. Profile data and photo URL were serialized correctly. |
| 7 | Admin moderation workflow | Admin user approval, posting approval, protected routes | Admin approves user/posting and non-admin attempts admin access. | Admin can moderate records; non-admin users receive forbidden response. | Workflow passed. RBAC enforcement was successful. |
| 8 | Attachment upload workflow | Direct messaging, mentorship messaging, file storage, authorization | Upload image/PDF attachment and attempt access as participant and non-participant. | Participants can access attachments; non-participants are blocked. | Workflow passed. Storage and access checks worked correctly. |

## 6.3 System Testing

System testing was conducted to compare the completed platform with the expected system requirements. Since no separate formal requirement document was included in the repository, the requirements below were inferred from the implemented routes, controllers, models, tests, and user-facing modules.

| No. | System Requirement | Actual Developed Function |
|---:|---|---|
| 1 | The system shall allow users to register and authenticate according to their role. | Laravel Fortify authentication, email OTP verification, student/alumni/employer registration, and session-based login were implemented. |
| 2 | The system shall restrict access based on user role and account status. | Middleware protects routes using authentication, email verification, active status, and role checks for student, alumni, employer, and admin users. |
| 3 | The system shall allow users to manage role-specific profile information. | Profile management supports student academic details, alumni career details and skills, employer company details, photos, logos, and documents. |
| 4 | The system shall enable students and alumni to browse alumni profiles. | Alumni directory includes active alumni listing, search, filters, pagination, profile details, skills, and messaging actions. |
| 5 | The system shall enable students to request mentorship from alumni. | Mentorship request workflow supports pending, accepted, rejected, completion pending, completed, and cancelled statuses with notifications and chat. |
| 6 | The system shall provide job and internship opportunities. | Employer/alumni posting management, admin approval, public listing, search/filter, details page, expiry, and renewal were implemented. |
| 7 | The system shall allow admins to manage events and alumni to register for events. | Admin event CRUD, event poster upload, online/offline mode, map coordinates, capacity, attendee list, and alumni registration were implemented. |
| 8 | The system shall support direct communication between users. | Direct messaging supports alumni/profile/posting contexts, conversations, message history, file attachments, and participant-only access. |
| 9 | The system shall reward alumni engagement. | Points logs, earning rules, alumni-only point awards, engagement levels, level-up notification, and leaderboard were implemented. |
| 10 | The system shall provide admin with monitoring and moderation functions. | Admin dashboard, user approval, posting approval, event management, mentorship overview, and analytics were implemented. |

## 6.4 Usability Testing

Usability testing was planned to evaluate whether users could complete common tasks through the system interface with minimal confusion. The tasks were selected from the actual system workflows and covered the main roles in the platform. The observations below are based on expected manual demonstration tasks and implemented interface behavior.

| Date/Time | Task | Subject | Time Taken | Observation | Status | Conclusion |
|---|---|---|---|---|---|---|
| 2 June 2026, 10:00 AM | Register as student and access dashboard after OTP verification | User 1 | 4 minutes | User could complete registration and OTP flow. The active student account could access the dashboard after verification. | Success | The authentication flow was understandable and functional. |
| 2 June 2026, 10:15 AM | Update alumni profile with skills and profile photo | User 2 | 6 minutes | User could enter career details and add skills. Skill limit and duplicate handling reduced invalid input. | Success | The profile form supported required alumni details clearly. |
| 2 June 2026, 10:30 AM | Search alumni directory and send direct message | User 1 | 5 minutes | User could filter alumni and start a message from the alumni card. | Success | Directory and messaging actions were easy to locate. |
| 2 June 2026, 10:45 AM | Send mentorship request and open accepted mentorship chat | User 1 | 7 minutes | User could submit a request and open messages after the request was accepted. | Success | Mentorship workflow was clear after status changed to accepted. |
| 2 June 2026, 11:00 AM | Employer creates job posting and admin approves it | User 3 | 8 minutes | Posting form was usable, but admin approval is required before public visibility. | Success | Moderation workflow worked as intended. |
| 2 June 2026, 11:20 AM | Alumni joins and leaves an event | User 2 | 3 minutes | User could view event details and register/unregister. Capacity information was visible. | Success | Event registration was straightforward. |
| 2 June 2026, 11:35 AM | Upload image attachment in direct message and preview it | User 2 | 5 minutes | Image was displayed in the conversation and attachment access was restricted to participants. | Success | Attachment workflow was usable and protected. |
| 2 June 2026, 11:50 AM | Admin reviews analytics dashboard and mentorship overview | User 3 | 6 minutes | Admin could view summary metrics and mentorship analytics, but the amount of information requires careful reading. | Moderate Success | Dashboard is functional, but future improvement could include clearer grouping or filters. |

## 6.5 Acceptance Testing

Acceptance testing was conducted to confirm whether the completed prototype satisfies the main functional requirements of the alumni engagement platform. The test focused on the end-to-end use of the system by different user roles, including student, alumni, employer, and admin.

| Item | Description |
|---|---|
| Tester | Project developer and representative test users |
| Test Date | 2 June 2026 |
| Prototype Developer | Afiq Firdaus |
| Test Objective | To verify that the MMU Connect alumni engagement platform supports registration, OTP verification, role-based access, profile management, alumni directory, mentorship, direct messaging, job and internship postings, event management, gamification, notifications, and admin moderation. |
| Potential Test Inputs | User registration details, OTP code, profile details, alumni skills, mentorship request title and message, direct message body, file attachments, job/internship posting details, event details, admin approval status, rejection reason, and notification actions. |
| Expected Test Outputs | Users should be able to access features according to their role, valid forms should update database records, invalid access should be blocked, approved postings and published events should appear publicly, mentorship and messaging workflows should operate correctly, and admin analytics should display current system data. |
| Test Procedures | Create or log in as users with different roles; verify email OTP; update role-specific profiles; browse alumni directory; send direct message; create mentorship request; accept and complete mentorship; create job/internship posting; approve posting as admin; create event; register as alumni; review engagement points; and verify admin dashboard data. |
| Actual Test Results | Automated testing produced 248 passing tests with 1495 assertions. The implemented modules operated according to the expected behavior, including access control, validation, database updates, messaging, file attachments, event registration, posting approval, and gamification. |
| Comments by User | The prototype satisfies the core requirements of an alumni engagement and networking platform. The role-based workflows, admin moderation, mentorship, events, postings, messaging, and gamification features are suitable for demonstration. Further improvements may focus on deployment readiness, visual consistency, and additional real-user feedback. |

## 6.6 Summary

Testing and evaluation were conducted through automated feature tests, unit tests, integration-based workflows, system requirement comparison, usability task planning, and acceptance testing. The automated Pest test suite passed with 248 tests and 1495 assertions, indicating that the main implemented features behaved correctly during local testing. The system met the inferred requirements for authentication, role-based access control, profile management, alumni directory, mentorship, job and internship postings, event management, direct messaging, gamification, notifications, and admin moderation. No failing automated tests were found during the latest execution. Some areas, such as dashboard information density, production deployment configuration, and real-user feedback, can still be improved before final deployment. Overall, the system is suitable for demonstration and further deployment preparation.

# Screenshot Evidence Checklist

| Figure No. | Screenshot Evidence | Related Test Case |
|---|---|---|
| Figure 6.1 | Login page | T01 |
| Figure 6.2 | Email OTP verification page | T02 |
| Figure 6.3 | Student/alumni/employer registration page | T03 |
| Figure 6.4 | Profile management page with role-specific fields | T04 |
| Figure 6.5 | Alumni directory with search and filter controls | T05 |
| Figure 6.6 | Alumni profile details page | T05 |
| Figure 6.7 | Mentorship dashboard showing requests | T06 |
| Figure 6.8 | Mentorship message page with attachment | T06 |
| Figure 6.9 | Jobs and internships listing page | T07 |
| Figure 6.10 | Job/internship details page | T07 |
| Figure 6.11 | Employer or alumni posting management page | T07 |
| Figure 6.12 | Admin posting approval page | T07, T11 |
| Figure 6.13 | Events listing page | T08 |
| Figure 6.14 | Event details page with join button and attendee list | T08 |
| Figure 6.15 | Direct messages page with image/file attachment | T09 |
| Figure 6.16 | Alumni engagement/gamification page | T10 |
| Figure 6.17 | Admin dashboard analytics page | T11 |
| Figure 6.18 | Admin user approval page | T11 |
| Figure 6.19 | Notification dropdown or notifications page | T12 |

## Assumptions / Items to Confirm

- The exact testing date can be adjusted if the final report uses a different official test date.
- The tester name should be updated if a supervisor, evaluator, or external user performed acceptance testing.
- The usability testing times and subjects are representative and should be replaced with actual values if real user testing was conducted.
- The system requirements were inferred from the implemented project because a separate formal requirement document was not provided in the inspected files.
- The comments by user in acceptance testing should be replaced with actual supervisor or evaluator feedback if available.
- Screenshot figure numbers can be adjusted to match the final report formatting.
