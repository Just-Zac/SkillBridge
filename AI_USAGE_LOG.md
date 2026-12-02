# AI Usage Log — Adiyat Shaik (24141060)

> **Important:** Every file listed below was built with AI assistance, and **I (Adiyat Shaik, not the AI) must be able to open and explain every line of every file listed**.

---

## Sprint 1 — Shared Base, F3 (Portfolio & Endorsements), F4 (Project Discovery)
- **What was generated:** Migrations for `users.role`, `skills`, `user_skills`, `projects` discovery columns, `project_skills`, `freelancer_profiles`, `portfolio_items`, `skill_endorsements`; models (`Skill`, `UserSkill`, `FreelancerProfile`, `PortfolioItem`, `SkillEndorsement`); policies (`ProjectPolicy`, `PortfolioItemPolicy`, `SkillEndorsementPolicy`); `PortfolioFileService` and `ProjectFilterService`; controllers (`ProjectController`, `ProjectDiscoveryController`, `PortfolioController`, `SkillEndorsementController`, `FreelancerProfileController`, `FreelancerPublicProfileController`); Blade views under `projects/`, `portfolio/`, `freelancer/`; `config/skillbridge.php`; `SkillSeeder` & `FreelancerSeeder`.
- **What I must explain:** Why `ProjectFilterService` takes one `$criteria` array; how `PortfolioFileService` stores/deletes on the `public` disk; why `SkillEndorsementPolicy` blocks self-endorsement; why `/projects/create` is registered before `/projects/{project}`.

## Sprint 2 — F5 (Saved Searches & Opportunity Alerts)
- **What was generated:** Migrations for `saved_searches` and `notification_preferences.saved_searches`; `SavedSearch` model (JSON & datetime casts); `SavedSearchPolicy`; `StoreSavedSearchRequest` (10-search limit, `page` stripping) & `UpdateSavedSearchRequest`; `SavedSearchService` (readable criteria summary + alert dispatch); `SavedSearchController`; `SendSavedSearchAlerts` artisan command (`saved-searches:send-alerts`) scheduled every 5 minutes in `routes/console.php`; `saved-searches/index.blade.php` + "Save this search" widget on `projects/index.blade.php`; `SavedSearchTest.php`.
- **What I must explain:** How `SavedSearchService::sendAlerts()` reuses `ProjectFilterService`, captures `$runStartedAt` before querying, sends at most one notification per search per run via Jawad's `NotificationService` with deterministic `$eventKey`, and respects `notification_preferences.saved_searches`.

## Sprint 3 — F1 (Skill-Based Freelancer Matching) & Seeders
- **What was generated:** Migration adding `years_experience` to `freelancer_profiles`; `matching_weights` in `config/skillbridge.php`; `ProjectPolicy::findMatches`; `MatchPreferencesRequest`; `MatchingService` (weighted 0–100 scoring, single-query verified ID lookup from Jawad's `VerificationRequest`, eager loading); `MatchingController`; `matches/index.blade.php` + links on `projects/show.blade.php` and `projects/my-projects.blade.php`; `ProjectSeeder` (20 open + 3 closed projects in ৳) and updated `FreelancerSeeder` & `DatabaseSeeder`; `MatchingTest.php`.
- **What I must explain:** Each of the 6 scoring factors and weights (40/15/15/10/10/10), why freelancers with zero matching skills are excluded, how verification status (`kind = 'identity'`, `status = 'approved'`) and portfolio relevance (capped at 5) are computed, and how client preference filters work.

## Phase 3 — Feature Tagging, File Map & Viva Notes
- **What was generated:** Comment-only `FEATURE:` tags in all files owned by Adiyat; `docs/FEATURE_FILE_MAP.md`; `docs/VIVA_NOTES_ADIYAT.md`.
- **What I must explain:** Which files are solely mine vs shared files vs teammates' files, and how to refresh the file map with PowerShell `Select-String`.
