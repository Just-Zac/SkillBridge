SkillBridge is a web application that connects clients who post projects with freelancers who have verified skills. It covers skill-based matching and discovery, proposal negotiation, milestone-based project execution, escrow-style payment tracking, reputation and reviews, dispute handling, team formation, messaging, and analytics. It is intended for clients, freelancers, and platform administrators.

## Local setup

Use PHP and Node versions supported by the lockfiles, Composer, and MySQL 8 (or SQLite for local testing).

```sh
composer install
cp .env.example .env
php artisan key:generate
# Configure the database in .env before migrating.
php artisan migrate
npm install
npm run build
php artisan serve
```

Existing installations only need the new migration and frontend build; do not reset the database.
Run `php artisan schedule:work` during development for hourly deadline alerts.

## Jawad's Sprint 1 and Sprint 2 modules

| Requirement | Available behavior | Status |
| --- | --- | --- |
| R18: messaging and notification centre | Project conversations, sending/editing/deleting your messages, searching your sent messages, polling, unread/read filters, individual/bulk read actions, preferences, and project/milestone deadline alerts | Implemented and tested for the modules currently available |
| R18: task, proposal and review integrations | Conversation context authorization hooks and notification categories are present | Waiting for the task, proposal and review models, policies and event-producing workflows from the other modules; these integrations are not complete |
| R19: identity and portfolio verification | Separate requests, private documents and portfolio snapshots, an admin review queue, approval/rejection/more-information decisions with reasons, resubmission history, approved profile badges and preference-aware decision alerts | Implemented and tested |

R19 evidence accepts PDF/JPG/PNG, at most five documents of 2 MB each and 7 MB combined.
Portfolio evidence is copied at submission, including its attachment, so later portfolio edits or deletion do not alter the reviewed snapshot.
Only the applicant and admins can view or download evidence. Public profiles show approved badge categories only.
Review decisions are retained per submission; stale reviews and duplicate submissions are rejected.
Changing a profile name pauses pending or approved identity verification and requires a new review. Previous evidence and decisions remain available; portfolio approval is unaffected.
Milestone management is restricted to the owning client. Other authenticated users can view progress, and milestone dependencies must belong to the same project.

### Try the verification workflow

```sh
php artisan db:seed --class=DemoVerificationSeeder
```

This development-only seeder creates a pending portfolio request without real identity evidence. It is safe to rerun and does not reset an existing decision.

- Applicant: `verification@skillbridge.test`
- Reviewer: `reviewer@skillbridge.test`
- Demo password: `password`

Log in as the applicant and choose **Verification** from the account menu. Log in as the reviewer and choose **Verification review queue**.
Admins can approve, reject or request more information; applicants can correct and resubmit rejected or information-requested submissions.
Identity and portfolio approval are independent and add their respective badges to the public profile.
The seeder refuses to run in production.

### Verification

```sh
php artisan test --compact
node --test tests/js/messaging.test.cjs
npm run build
```

The automated tests use an isolated SQLite database and fake storage. MySQL-specific execution must also be checked on the deployment database before release.
