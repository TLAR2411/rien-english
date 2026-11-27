# English Learning Platform for Cambodian Students — Build Plan

> **For Claude Code:** Follow the rules in `CLAUDE.md`. Work on **ONE task at a time**, in order.
> When a task is finished: tick its box `[x]`, update the **Status** table, add a line to the
> **Progress Log** at the bottom, then STOP and wait for the owner to say "next".

---

## Project summary

A website where Cambodian students learn English: **Grammar, Reading, Listening, Writing, Vocabulary**.

- **Visitors (no login)** open the public website (landing page) and **read all published lessons for free**.
- **To take a quiz, a visitor must sign up** (name + email + password). After sign-up they go back to the quiz.
- **Students (logged in)** see a **system-style dashboard** (side menu): take quizzes, see scores, progress, writing feedback.
- **Admin / Teacher** manage levels, courses, lessons, quizzes, questions, users, and review writing.
- **Version 1 is free.** The database must already support **paid courses later** (`courses.is_free`, `enrollments`).
- Interface in **Khmer and English**. Mobile-first (most students use Android phones).

## Tech stack

- **Backend:** Laravel (existing project, login already working)
- **Frontend:** Vue 3 (existing setup — Inertia or separate SPA, detect in T01)
- **Database:** MySQL
- **Packages to add:** `spatie/laravel-permission`, `@tiptap/vue-3`, `vue-i18n`, `pinia`, `chart.js` + `vue-chartjs`, Tailwind CSS (if not already installed)

## Golden rules for this project

1. **Quizzes are graded on the server (Laravel), never in Vue.** Correct answers are never sent to the browser before submission.
2. Every admin route is protected by role middleware (`admin` or `teacher`).
3. Visitors and students only see lessons with `status = published`.
4. **Reading lessons is public. Quizzes, scores, progress, and writing submissions need login.**
5. Every new feature gets at least one Feature test (`php artisan test`).
6. Do not break the existing login.

---

## Status

| Phase | Name | Tasks | Done |
|---|---|---|---|
| 0 | Setup, check & clean existing project | T01–T03 | 3/3 |
| 1 | Roles & admin area | T04–T06 | 3/3 |
| 2 | Database (levels, courses, lessons, quizzes) | T07–T10 | 4/4 |
| 3 | Admin: manage content | T11–T17 | 7/7 |
| 4 | Public website & student sign-up | T18–T22 | 5/5 |
| 5 | Student system: dashboard & quizzes | T23–T27 | 5/5 |
| 6 | Student progress & scores | T28–T30 | 3/3 |
| 7 | Reading, Listening, Writing, Vocabulary | T31–T35c | 7/7 |
| 8 | Khmer/English, Google sign-in, polish, launch | T36–T42 | 5/7 (T37 skipped) |
| 9 | (Later) Paid courses | T43–T46 | 0/4 |
| 10 | Easier student flow (redesign) | T47–T54 | 8/8 |
| 11 | Easy lesson builder (admin) | T55–T62 | 8/8 |
| 12 | Faster quiz making (admin) | T63–T68 | 6/6 |
| 13 | Learn more, come back daily | T69–T73 | 5/5 |
| 14 | Website extras | T74–T77 | 4/4 |
| 15 | Typing Fight game | T78–T85 | 8/8 |

**Current task:** T42 — Launch checklist (waits for the real server). Phase 15 (Typing Fight) is done. Phase 9 (paid courses) only when the owner asks. (T42 Launch checklist still waits for the real server. Phase 9 (paid courses) only when the owner asks.) (T42 Launch checklist still waits for the real server. Phase 9 (paid courses) only when the owner asks.)

---

## Phase 0 — Setup & check existing project

- [x] **T01 — Inspect the existing project**
  - Read `composer.json`, `package.json`, `routes/`, `resources/js/`, `app/Models/User.php`, `database/migrations/`.
  - Report: Laravel version, Vue version, Inertia or separate SPA + Sanctum, how login works, CSS framework, test setup.
  - Write the findings into the **Project Notes** section at the bottom of this file.
  - **Do not change any code in this task.**
  - ✅ Done when: Project Notes filled in and owner confirms.

- [x] **T02 — Git & safety**
  - Make sure the project is a git repo; create branch `feature/learning-platform`.
  - Make sure `.env` is in `.gitignore`.
  - ✅ Done when: on the new branch, working tree clean.

- [x] **T03 — Clean up unused parts & check packages**
  - Owner decided (2026-11-11) to remove:
    - **Loan leftovers** — loan words in `en.json`/`km.json`, loan row actions, loan columns/filters, "Loan System Role" on positions, loan comments.
    - **"Devfin" name** — page title, API welcome message, "Powered by Devfin.", PWA short name → use the app name from `.env`.
    - **HR part** — employees, former employees, HR dashboard, HR nav + system part, `hr-allow-part` permission, `employees` table/model/controller/routes. Keep users working without `employee_id`.
    - **Company structure pages** — departments, positions, under-user (team leader), team diagram, transfer under-user. Keep **one hidden default branch** (every user needs `branch_id`).
    - **User access requests** — page, API, table.
  - **Keep:** login, users, roles & permissions, settings, activity log, **address part** (owner chose to keep it), shared components.
  - Packages: already installed (pinia, vue-i18n, TipTap, chart.js, vue-chartjs) — nothing to add. No spatie (we use Laratrust), no Tailwind (we use Vuetify). See Project Notes.
  - Remove each part's tests, seeders, permissions and menu items together. Remove composer/npm packages only if nothing else uses them.
  - ✅ Done when: no loan/HR/removed pages left, admin login + users + roles still work, `php artisan migrate:fresh --seed` (test DB only), `php artisan test` and `npm run build` all pass.

## Phase 1 — Roles & admin area

- [x] **T04 — Roles**
  - Roles use **Laratrust** (already installed, see Project Notes) — not spatie.
  - Seeder `RoleSeeder`: roles `admin`, `teacher`, `student`.
  - One shared place (e.g. an action class) that gives every new student account the `student` role — used by sign-up in T21.
  - Seeder creates one admin account using values from `.env` (`ADMIN_EMAIL`, `ADMIN_PASSWORD`) — never hard-code passwords.
  - ✅ Done when: tests prove roles exist, a new student account = student, admin seeded.

- [x] **T05 — Admin middleware & routes group**
  - Route group `/admin` with `auth` + `role:admin|teacher`.
  - Some actions (manage users) are `admin` only.
  - ✅ Done when: tests — student gets 403 on `/admin`, admin gets 200.

- [x] **T06 — Admin layout (Vue)**
  - Sidebar: Dashboard, Levels, Courses, Lessons, Quizzes, Users, Writing Review.
  - Responsive (works on phone). Link to admin only shown to admin/teacher.
  - ✅ Done when: admin sees empty admin dashboard page.

## Phase 2 — Database

- [x] **T07 — Levels & Courses**
  - `levels`: id, code (A1, A2, B1, B2, C1), name, sort_order.
  - `courses`: id, level_id, title, title_km, description, slug, is_free (default true), price (nullable), status (draft/published), sort_order.
  - Seeder: levels A1–C1 and one free course per level ("English for Beginners" for A1, ...). A course holds lessons of every skill.
  - ✅ Done when: migrate + seed works; models have relationships.

- [x] **T08 — Lessons**
  - `lessons`: id, course_id, skill (enum: grammar, reading, listening, writing, vocabulary), title_en, title_km, slug, summary, content (longText HTML), content_km (longText, nullable), audio_url (nullable), sort_order, status (draft/published), timestamps.
  - `lesson_examples`: id, lesson_id, sentence, translation_km, audio_url, sort_order.
  - ✅ Done when: models + relationships + factory exist.

- [x] **T09 — Quizzes & questions**
  - `quizzes`: id, lesson_id, title, pass_score (default 70), time_limit_minutes (nullable).
  - `questions`: id, quiz_id, type (multiple_choice, true_false, fill_blank, word_order, find_error), prompt, explanation, explanation_km, points (default 1), sort_order.
  - `question_options`: id, question_id, text, is_correct, sort_order.
  - For `fill_blank` / `word_order`: correct answer stored in `question_options` with `is_correct = true` (allow several accepted answers).
  - ✅ Done when: models + relationships + factories exist.

- [x] **T10 — Attempts, progress, enrollments**
  - `quiz_attempts`: id, user_id, quiz_id, score, total, percent, passed, started_at, finished_at.
  - `attempt_answers`: id, quiz_attempt_id, question_id, answer (text/json), is_correct.
  - `lesson_progress`: id, user_id, lesson_id, completed_at (unique user+lesson).
  - `writing_submissions`: id, user_id, lesson_id, text, status (pending/reviewed), score, feedback, reviewed_by, reviewed_at.
  - `enrollments`: id, user_id, course_id, amount_paid, paid_at (for future paid courses — not used yet).
  - ✅ Done when: `php artisan migrate:fresh --seed` runs clean.

## Phase 3 — Admin: manage content

- [x] **T11 — Levels & Courses CRUD**
  - List, create, edit, delete, reorder. Form validation via Form Requests.
  - ✅ Done when: feature tests for create/update/delete pass.

- [x] **T12 — Lesson list**
  - Filters: level, course, skill, status. Search by title. Pagination.
  - ✅ Done when: admin can filter lessons.

- [x] **T13 — Lesson editor**
  - Fields: course, skill, titles (EN/KM), summary, content (TipTap editor), content_km (TipTap), status.
  - Lesson editor follows the **Grammar Lesson Template** (see Appendix A) — show the sections as a guide.
  - ✅ Done when: admin can create & edit a lesson with formatted text.

- [x] **T14 — Lesson examples & file upload**
  - Add/edit/remove/reorder example sentences on the lesson page.
  - Upload audio (mp3, max 10MB) and images (jpg/png/webp, max 2MB) to `storage/app/public` (`php artisan storage:link`).
  - Validate file type and size on the server.
  - ✅ Done when: lesson with examples + audio can be saved and played.

- [x] **T15 — Quiz builder**
  - One quiz per lesson. Add/edit/delete/reorder questions.
  - Different form per question type (multiple choice, true/false, fill blank, word order, find error).
  - Each question has explanation (EN + KM).
  - ✅ Done when: admin can build a 10-question quiz with mixed types.

- [x] **T16 — Preview**
  - Admin can preview a lesson and quiz exactly as a student sees it (even when draft).
  - ✅ Done when: preview button works.

- [x] **T17 — Sample content seeder**
  - Seeder with 3 real A1 grammar lessons (to be, Present Simple, a/an/the) + a 10-question quiz each, using Appendix A.
  - Mark in a comment: **"Content must be reviewed by an English teacher before launch."**
  - ✅ Done when: seeded lessons appear in admin.

## Phase 4 — Public website & student sign-up

The public website looks like a normal, friendly website (not a system). No login needed.
**All public pages follow Appendix C — Design rules.**

- [x] **T18 — Public layout & landing page**
  - Make the logo (SVG wordmark + square icon / favicon) and colors from Appendix C — Brand.
  - First: show the owner a simple design (screenshot of the landing page on phone + desktop) and get OK before building the other public pages.
  - Public layout: top bar (logo, Lessons, Log in, Sign up), footer. Different look from the system layout.
  - Landing page: welcome message, choose a skill, choose a level, latest lessons, "Sign up to take quizzes" call to action.
  - Mobile-first, Khmer font works.
  - ✅ Done when: a visitor (not logged in) opens `/` and sees the landing page on phone and desktop.

- [x] **T19 — Public lesson list**
  - Public API (no login): list published lessons. Filter by skill and level, search by title, pagination.
  - Public page shows the list.
  - ✅ Done when: tests — a guest sees published lessons; draft lessons are hidden.

- [x] **T20 — Public lesson page**
  - Show content, Khmer explanation toggle, examples with 🔊 audio (use uploaded audio, or browser `speechSynthesis` en-US as fallback).
  - Button "Take the quiz": a guest goes to the sign-up page, and after sign-up/login comes back to this quiz.
  - Button "Mark as completed": only shown to logged-in students.
  - The public lesson API never includes quiz questions or answers.
  - ✅ Done when: a guest can read a full lesson; tests — draft lesson returns 404, no quiz answers in the response.

- [x] **T21 — Student sign-up**
  - Sign-up page: English name, Khmer name (optional — empty = copy of the English name), email, password, confirm password. Form Request validation (unique email, strong-enough password).
  - Sign-up API: throttled; uses the T04 action so the new user gets the `student` role; logs the user in right away.
  - After sign-up, go back to the page the student came from (e.g. the quiz), otherwise to the student dashboard.
  - "Log in" and "Sign up" pages link to each other. Existing admin login keeps working.
  - ✅ Done when: tests — sign-up works, role = student, duplicate email rejected, existing login still works.

- [x] **T22 — Forgot password (email)**
  - "Forgot password?" link → email with a reset link → set a new password. (Skip parts that already exist — check in T01.)
  - Mail settings come from `.env` only.
  - ✅ Done when: tests — reset email is sent, password can be changed with a valid link only.

## Phase 5 — Student system: dashboard & quizzes

After login, students see a **system-style layout** (side menu), like the admin system.

- [x] **T23 — Student layout, dashboard & My lessons** _(owner: done before T22)_
  - Student side menu (same system look as admin, no admin links, no branch select). Items appear when their page is built: Dashboard, My lessons, All lessons now; My Quizzes (T26), My Progress (T28), My Writing (T34), Profile later.
  - Dashboard: welcome, "Continue learning" (next lesson not done yet), numbers (lessons done, quizzes passed), recent lessons done with best quiz score.
  - **My lessons** page: lessons the student finished, grouped by course, each with ✓ Done + date + best quiz score ("—" until quizzes exist in T24–T26). Grouped by course so bought courses (Phase 9) can be shown here later.
  - Public lesson list: a ✓ Done mark on lessons the logged-in student finished.
  - After login / sign-up a student goes to the dashboard. Guests who open a student page are sent to the login page.
  - ✅ Done when: a logged-in student sees the dashboard and My lessons on phone & desktop; tests — guest gets 401, admin gets 403, only the student's own lessons are shown, only published lessons count.

- [x] **T24 — Quiz API (secure)** _(owner: done before T22)_
  - Needs login. `GET /lessons/{slug}/quiz` returns questions + options **without `is_correct`**.
  - `POST /quizzes/{quiz}/submit` grades on server, saves `quiz_attempts` + `attempt_answers`, returns result with correct answers + explanations.
  - Fill-blank compare: trim, case-insensitive, collapse spaces.
  - ✅ Done when: tests prove answers are not leaked, guests get 401, and scoring is correct for each question type.

- [x] **T25 — Quiz page (Vue)** _(owner: done before T22)_
  - One question at a time, progress bar, back/next, submit at end, confirm before submit.
  - Word order: tap words to build the sentence (works on touch screens).
  - ✅ Done when: student can complete a mixed quiz on a phone.

- [x] **T26 — Quiz result page & My Quizzes** _(owner: done before T22)_
  - Score, percent, pass/fail, stars. List every question: your answer, correct answer, explanation (EN/KM).
  - Buttons: Retry, Back to lesson, Next lesson.
  - "My Quizzes" page: history of all attempts; open any old result.
  - ✅ Done when: result page shows after submit and from history.

- [x] **T27 — Rate limiting & validation**
  - Throttle quiz submit. Validate every answer belongs to the quiz.
  - ✅ Done when: tests pass.

## Phase 6 — Student progress & scores

- [x] **T28 — My Progress page**
  - Per skill and per level: % lessons completed.
  - Table of quiz scores per lesson/grammar topic: best score, last score, attempts count, date.
  - ✅ Done when: student sees their scores.

- [x] **T29 — Charts & weak topics**
  - Chart of scores over time. List "Topics to review" (best score < pass_score).
  - ✅ Done when: chart renders with real data.

- [x] **T30 — Admin: users & scores**
  - Admin list of users (search, role, block/unblock). User detail page with all quiz attempts.
  - Admin dashboard: total users, new sign-ups, active users (7 days), quizzes taken, average score, most popular lessons.
  - ✅ Done when: admin can see any student's scores.

## Phase 7 — Reading, Listening, Writing, Vocabulary

Lessons stay public. Quizzes and writing submissions need login (same as Phase 4–5).

- [x] **T31 — Reading lessons**
  - Uses `skill = reading`. Passage + vocabulary list + comprehension quiz (reuse quiz system).
  - ✅ Done when: one sample reading lesson works end to end.

- [x] **T32 — Listening lessons**
  - `skill = listening`. Audio player (play, pause, replay, speed 0.75x/1x). Transcript hidden until "Show transcript" or quiz finished.
  - ✅ Done when: one sample listening lesson works end to end.

- [x] **T33 — Writing lessons & submission**
  - `skill = writing`. Prompt, sample answer (hidden until submit), checklist, word counter, textarea.
  - Guests can read the prompt; they must sign up to submit. Student submits → `writing_submissions` (pending).
  - ✅ Done when: student can submit and see "waiting for review".

- [x] **T34 — Writing review (teacher)**
  - Admin/teacher list of pending submissions, give score + feedback. Student sees feedback in My Writing / My Progress.
  - ✅ Done when: full review loop works.

- [x] **T35 — Vocabulary lessons**
  - `skill = vocabulary`. Flashcards (word, Khmer meaning, example, audio, tap to flip) — public. Matching quiz — needs login.
  - ✅ Done when: one vocabulary lesson works end to end.

- [x] **T35b — Writing lessons: teach, example, topic** *(added 2026-11-12 by owner request)*
  - Writing lessons teach first (how to write a paragraph / an essay), show a full example with the key sentences highlighted, then give a **topic** in its own field (`writing_prompt`), shown in a "Your topic" box above the writing box.
  - A writing lesson needs its topic to be published. Samples: "How to write a paragraph" (A2), "How to write a short essay" (B1).
  - ✅ Done when: student reads the lesson + example, sees the topic, writes, and the teacher sees the topic when reviewing.

- [x] **T35c — AI writing check** *(added 2026-11-12 by owner request)*
  - Right after a student sends a writing, AI gives a score (grammar, vocabulary, organisation, task), the mistakes like a quiz result (wrong → right + why, English + Khmer) and a corrected text. The teacher's review stays the final score.
  - `WRITING_AI_DRIVER` in `.env`: `fake` (free sample result, for testing) · `claude` (real check, needs `ANTHROPIC_API_KEY`) · `off`. Runs in the background (`php artisan queue:work`).
  - ✅ Done when: student sees the AI check after sending; the teacher sees it and keeps the final score; tests never call the real AI.

## Phase 8 — Khmer/English, Google sign-in, polish, launch

- [x] **T36 — Interface language (vue-i18n)**
  - All UI text in `km.json` and `en.json`. Language switcher saved to user profile (and localStorage for guests). Khmer font: Kantumruy Pro or Noto Sans Khmer.
  - ✅ Done when: every page (public and system) switches language.

- [~] **T37 — Sign in with Google** *(skipped 2026-11-13 by owner — come back later)*
  - "Continue with Google" button on Log in and Sign up pages. New Google users get the `student` role (T04 action).
  - Google keys come from `.env` only.
  - ✅ Done when: tests — Google callback creates/logs in a student; email/password login still works.

- [x] **T38 — Placement test**
  - 20 mixed questions A1→B1, result suggests a starting level saved to user profile.
  - ✅ Done when: new student can take it after signup.

- [x] **T39 — Motivation**
  - Daily streak, lesson completion badges, simple certificate page per level completed.
  - ✅ Done when: streak updates after a lesson/quiz.

- [x] **T40 — "Report a mistake" button**
  - On every lesson and question. Admin inbox of reports.
  - ✅ Done when: report reaches admin.

- [x] **T41 — Performance, SEO & mobile check**
  - Eager loading (no N+1), pagination, image optimization, test on 375px width.
  - SEO for public pages: page titles/meta per lesson, nice URLs (slug), `sitemap.xml`. Check that Google can read lesson pages; if not, add pre-rendering.
  - ✅ Done when: checklist done, no N+1 in lesson/quiz pages.

- [ ] **T42 — Launch checklist**
  - `APP_DEBUG=false`, HTTPS, backups of database, error logging, `php artisan optimize`, queue/scheduler if used, privacy policy page.
  - ✅ Done when: deployed to production server.
  - Code part done 2026-11-13 (privacy page, backups, scheduler, HTTPS, CORS, launch check, DEPLOY.md). **Waiting for:** the owner's server — follow `DEPLOY.md`, then `php artisan app:launch-check` shows no ✗.

## Phase 9 — (Later) Paid courses — do NOT start until owner says so

- [ ] **T43 — Course access middleware** `EnsureCourseAccess`: course is free OR user has enrollment.
- [ ] **T44 — Course sales page** price, what's included, "Buy" button.
- [ ] **T45 — Payment** ABA PayWay and/or Bakong KHQR; on success create `enrollment`. Webhook verification.
- [ ] **T46 — Admin sales** list of payments, revenue, coupons.

## Phase 10 — Easier student flow (redesign)

Added 2026-11-14 by owner: the student flow is hard to understand. Goal: one website, one look, and the student always knows "what do I do next?". Login and quiz grading do not change.

- [x] **T47 — Mockup first** clickable phone screens of the new flow (Home, Learn path, lesson in 3 steps, Progress, Me). Owner checks it (and shows real students) before any code.
  - ✅ Done when: owner approves the mockup.
- [x] **T48 — New student layout** same clean look as the public site; bottom bar with 4 tabs on phone (Home, Learn, Progress, Me), top bar on computer. No admin-style sidebar or buttons. Includes a first "Me" page (level, placement test, language, log out) because the old top-bar level picker and user menu are gone.
- [x] **T49 — One lesson page, 3 steps** Learn → Practice → Done on one page; one lesson URL for visitors and students. (Done as: students always use `/student/lessons/<slug>` — the public `/lessons/<slug>` opens it for them; visitors keep the public page for Google.)
- [x] **T50 — Auto "done" + Next lesson** a lesson is done automatically (quiz passed / practice finished); big "Next lesson" button. Remove "Mark as completed".
- [x] **T51 — Learning path (Learn tab)** lessons as a path per level: done ✅, current ▶, next. Levels without lessons are hidden.
- [x] **T52 — Progress + Me pages** one Progress page (lessons, quiz scores, writing, badges) replaces 4 old pages; Me page (name, level, language, placement test, log out).
- [x] **T53 — New Home** one big "Continue" button, streak, today's goal.
- [x] **T54 — Clean up** remove old pages, sidebar menu and top-bar level picker; redirects from old URLs; all tests pass.

## Phase 11 — Easy lesson builder (admin)

Added 2026-11-14 by owner: creating a lesson must be easy, with a clear flow. Today it is one long form, tabs are locked until "Create", Publish is at the top, and every question opens a popup. Goal: a step-by-step builder. Lesson text is still saved the same way (sections are joined into the lesson text), so old lessons and student pages keep working.

- [x] **T55 — Mockup first** clickable screens: Start (skill cards, level, title), a builder step with English | Khmer side by side and live preview, Examples as rows, Quiz as cards, Check & Publish. Owner approves before any code.
  - ✅ Done when: owner approves the mockup.
- [x] **T56 — Start screen** pick skill (big cards), level/course, title → the lesson is saved as a draft at once (slug made automatically, hidden). No locked tabs.
- [x] **T57 — Steps per skill + auto-save** steps grouped in 3 parts that never change: ① Teach ② Practice ③ Publish (more steps go inside a part; optional steps marked "optional"); the list on the left changes with the skill; ✅ on each finished step; saves by itself ("Saved ✓").
- [x] **T58 — Section boxes** ready-made boxes per section (Explanation, Form table, When to use, Mistakes…), English | Khmer side by side; joined into the lesson text on save.
- [x] **T59 — Live preview** phone-size student view beside the editor, updates while typing.
- [x] **T60 — Fast quiz editor** questions as cards on the page (no popups), duplicate, "paste many".
- [x] **T61 — Fast examples & words** rows like a small sheet; Enter adds a row; paste from Excel.
- [x] **T62 — Check & Publish** last step lists what is ready and what is missing; Publish button only here. Remove the old long form; all tests pass.

## Phase 12 — Faster quiz making (admin)

Added 2026-11-14 by owner: the quiz editor works, but a full quiz of 10–15 questions takes too many steps. Goal: a teacher can make a good mixed quiz in a few minutes. Grading does not change (still only in Laravel, answers never sent to the browser before submit).

- [x] **T63 — Questions from examples** a "Make questions from examples" button in the Quiz step: turns the lesson's example sentences into draft questions (fill in the blank, word order). The teacher picks which ones to keep, checks them, then adds them.
  - ✅ Done when: a lesson with 8 examples can make draft questions in one click; nothing is saved until the teacher adds them; Feature test for saving them.
- [x] **T64 — Paste many: all types** "Paste many" works for every type with a short tag at the start of the line (no tag = multiple choice, so old pastes still work), and a Khmer reason after the English one:
  - `TF: She is a teacher. | *True | False`
  - `FILL: She ___ in a bank. | works | is working`
  - `ORDER: She works in a bank.`
  - `ERROR: She *go to school every day. | goes` (the * marks the wrong word)
  - `... || reason in English || reason in Khmer`
  - ✅ Done when: one paste can add mixed types; each wrong line shows a clear error; parser checked with good and bad lines.
- [x] **T65 — Shorter question box** the new / edit card shows only type, question and answers; explanations (EN / KM) and points go under a small "More" link (opens by itself when they already have text).
  - ✅ Done when: a simple question needs no scrolling on a laptop screen.
- [x] **T66 — Smart types** Find the error: the sentence is split into parts by itself (no "Make parts" button). Word order: the question sentence is the answer by itself (the teacher can still add other accepted answers).
  - ✅ Done when: both types need only the sentence and one click on the right part (Find the error).
- [x] **T67 — Auto-save + keyboard** editing a card saves by itself ("Saved ✓"), like the rest of the builder; Ctrl+Enter adds the new question and jumps to the next empty one.
  - ✅ Done when: no change is lost when the teacher leaves a card without clicking Save.
- [x] **T68 — Quiz checks before publish** Check & Publish also warns (does not block) when: all questions are the same type, questions have no explanation, or fewer than 10 questions. Drag to reorder questions instead of up/down arrows.
  - ✅ Done when: the warnings show with a Fix button that opens the Quiz step.

## Phase 13 — Learn more, come back daily

Added 2026-11-21 by owner: three ideas so students learn from their own mistakes, keep new words, and come back every day. Grading stays in Laravel only.

- [x] **T69 — Practice my mistakes** every quiz question a student got wrong goes into their "mistakes" list. A "Practice my mistakes" button (Home) makes a short round (up to 10) from that list. Right answer → the question leaves the list; wrong → it stays. Getting it right in a later lesson quiz also removes it. Old quiz answers are added once, so students see their mistakes at once. A practice round counts for the streak.
  - ✅ Done when: a wrong quiz answer shows up in the round; answering it right removes it; no correct answer is sent before checking; Feature tests.
- [x] **T70 — My words (save words)** a ⭐ button on vocabulary flashcards and lesson word lists saves a word. A "My words" page lists the saved words (word, Khmer meaning, example, play sound) and can remove them.
  - ✅ Done when: a student saves a word in a lesson and sees it in My words; guests are asked to sign up; Feature tests.
- [x] **T71 — Daily word review** each day the saved words that are "due" come back as flashcards: "I knew it" / "I forgot". Knew it → it comes back later (1, 3, 7, 14, 30 days); forgot → tomorrow. Home shows "N words to review today". A review counts for the streak.
  - ✅ Done when: a word answered "I knew it" waits longer each time, "I forgot" brings it back tomorrow; Feature tests.
- [x] **T72 — Connect Telegram** *(reopened 2026-11-21 by owner: bot @RienEnglishBot)* in Me, "Connect Telegram" opens our bot with a one-time code; the bot links the chat to the student. The student can disconnect. The bot token stays in `.env`.
  - ✅ Done when: a student connects and disconnects; a wrong or old code does nothing; tests never call the real Telegram.
- [x] **T73 — Daily reminder on Telegram** once a day (scheduler, the hour is set in config) students who connected Telegram and have not learned today get one short message: streak, words to review, a link to continue. The student can turn reminders off in Me. Never more than one message a day.
  - ✅ Done when: only the right students get a message, only once a day; Feature tests with a fake Telegram.

## Phase 14 — Website extras

Added 2026-11-23 by owner.

- [x] **T74 — About page** a public `/about` page that shows who made Rien English, from the owner's CV: photo, short story, work, education, skills, email and portfolio, in English and Khmer. No phone, home address or CV references (public page). The footer gets an "About" link and "Made by Teang Tela". The page is in `sitemap.xml`.
  - ✅ Done when: the page opens without login in both languages; the sitemap test lists `/about`.
- [x] **T76 — Fix: sign-up blocked after reading pages** (found while making the Facebook video) Laravel counted every `throttle:N,M` limit in one shared box per visitor (or per student), so a visitor who opened about 5 pages and then signed up in the same minute got "Too many tries". The same could block forgot-password, and quiz / writing / placement submit for a busy student. Every limit now has its own name (`throttle:N,M,name`).
  - ✅ Done when: tests — a visitor can sign up after opening more pages than the sign-up limit; the sign-up limit still works; every numbered limit in the routes has a name.
- [x] **T77 — IELTS course with sample lessons** (owner asked, 2026-11-25) a free course "IELTS Preparation" at level B2 with 7 draft lessons for IELTS Academic: 1 what the test is (reading), 2 Reading True / False / Not Given (text about the Tonle Sap), 3 Listening Part 1 form filling (computer-voice audio — replace with a real recording), 4 complex sentences (grammar), 5 words for describing trends (vocabulary), 6 Writing Task 1 describe a table, 7 Writing Task 2 opinion essay. All text in English + Khmer; drafts until a teacher checks them. No Speaking lesson yet (the site has no speaking skill).
  - ✅ Done when: tests — LevelSeeder makes the IELTS course at B2; every IELTS lesson is a draft with Khmer text; reading / listening / vocabulary / writing checks cover all lessons of that skill, not only the first one.

## Phase 15 — Typing Fight game

Added 2026-11-25 by owner: a typing game with two cartoon boxers. Type a word right → your fighter punches; type a wrong letter → your fighter gets hit. Play against the computer or a friend online (each on their own phone or computer, join with a room code). Owner's choices: cartoon hits only (POW stars, shake, flash — no blood); words come from published lesson vocabulary, by level; logged-in students only. The fighters are our own design (Rien Blue vs Rien Orange students in boxing gloves) — nothing copied from another game. Laravel is the judge: it checks the keys typed and works out damage, score and winner.

**Rules:** each fighter has 100 HP; a round lasts up to 90 seconds (KO at 0 HP, else more HP wins). One word at a time with its Khmer meaning. Right word → punch (7+ letters → kick), damage 4 + word length (max 15). Wrong letter → you lose 3 HP and must type the right letter. 3 clean words in a row → special move, double damage. Admin → Settings: game on/off, round seconds, computer speed (easy / normal / hard).

- [x] **T78 — Game look mockup** an artifact for the owner to approve (like T47): Games card on Home, choose mode + level, fight screen (fighters, HP bars, word, POW), result screen. No code changes. Mockup (5 screens, the fight works): https://claude.ai/artifact/13EzBTFGZGujdLs4PXbgzq — approved by the owner 2026-11-25.
  - ✅ Done when: the owner approves the look.
- [x] **T79 — Fight the computer** API `GET student/games/typing-fight/words?level=A1` (40 random letters-only words, 2–12 letters, from published lessons of that level, with Khmer meaning; short built-in list if fewer than 20). Page `/student/games/typing-fight` (focus mode): SVG fighters with CSS animations (idle, punch, kick, hit, KO), HP bars, word with green / red letters, computer opponent at the chosen speed that sometimes makes mistakes, sounds made in code (Web Audio). Works with the phone keyboard at 375 px. Games card on Home and a row in Me. EN + KM text.
  - ✅ Done when: a wrong letter hits your fighter, a right word punches, KO shows the result; Feature tests for the words endpoint (login needed, published lessons only, level filter).
- [x] **T80 — Save results + streak** table `typing_fight_games` (one row per game; first planned as `typing_fight_results`): user, mode cpu / friend, opponent, level, result, words, mistakes, accuracy, wpm. `start` gives a game token + words; `finish` sends the keys typed for each word and Laravel works out mistakes, accuracy, WPM and the winner. A game counts for the streak (`Motivation::LEARNING`). Games page shows best WPM and wins.
  - ✅ Done when: the score is worked out on the server (the browser never sends its own score); a game counts for the streak; Feature tests.
- [x] **T81 — Live connection setup (Reverb)** `REVERB_*` in `.env.example`, `BROADCAST_CONNECTION=reverb`, broadcasting auth behind `auth:api`, presence channel `fight.{code}` (only the two players of the room). WEB: `laravel-echo` + `pusher-js`, `utils/echo.js` with the login token, `VITE_REVERB_*`. README / DEPLOY: run `php artisan reverb:start` and keep it running on the server.
  - ✅ Done when: a room player can join the channel and anyone else cannot (tests).
- [x] **T82 — Fight a friend online** table `fight_rooms` (made in T81: 6-letter code, host, guest, status waiting / playing / finished, closes after 10 minutes) gets the fight: level, same words for both, HP of each, winner. API `student/games/rooms`: create, join, ready (3-2-1 countdown), send a word with the keys typed, rematch. Laravel checks each word, updates HP with a row lock and broadcasts `FightUpdated`; words typed impossibly fast are refused. The other player's typing shows live (whisper, looks only). Leave for 15 seconds → the other player wins. Results saved (mode friend). WEB: "Play with a friend" (big code + Share), "Join" (type the code).
  - ✅ Done when: two students in two browsers see the same HP and the winner is saved; Feature tests (create, join, full room, old room, damage + KO, wrong word index refused, non-members refused).
- [x] **T83 — Play without login** *(added 2026-11-25, owner asked: "I want that game right now, can play without login")* visitors can try Typing Fight against the computer at `/games/typing-fight` (link in the site menu and footer, in `sitemap.xml`). Nothing is saved for visitors (no game, score or streak — scores need login); the result asks them to sign up free to save their score, then they come back to their own game page. Logged-in students are sent to their own game page. Playing with a friend (T82) still needs login.
  - ✅ Done when: a visitor plays a whole fight without login and nothing is saved; the game turned off in Admin is closed for visitors too; Feature tests.
- [x] **T84 — Game topics (Admin)** *(added 2026-11-25, owner asked: choose a topic like Animals or Fruits instead of a level)* new tables `game_topics` (English + Khmer name, icon, order, on/off) and `game_topic_words` (word a–z, Khmer meaning, English meaning optional). Admin → **Game topics**: list (words count, on/off), add / edit a topic with its words (paste many: one per line `apple = ផ្លែប៉ោម`), move up/down, delete. Starter topics filled in: Animals, Fruits, Food, Colors, Family, School, Body, Jobs, Places, Weather. Admin + teacher only (permissions).
  - ✅ Done when: admin adds, edits, turns off and deletes a topic; bad words are refused (not a–z, too short or long, no meaning); starter topics are there; Feature tests.
- [x] **T85 — Choose a topic in the game** the choose screen shows the topics that are on (with their icon) and **Mixed — all topics**; no level buttons. Words of the chosen topic, in a new random order every round (lesson words and built-in words mixed too). Works for students, visitors and friend rooms.
  - ✅ Done when: a fight uses only the chosen topic's words; a topic turned off is not shown; two rounds do not start the same way; Feature tests.

---

## Appendix A — Grammar Lesson Template

Every grammar lesson must have these sections:

1. **Title** (EN + KM) and level (A1–C1)
2. **Explanation** — simple English + Khmer explanation
3. **Form** — table: positive / negative / question (+ short answers)
4. **When to use** — 3–5 uses, each with an example
5. **Examples** — 8–10 sentences with Khmer translation and audio
6. **Common mistakes of Khmer speakers** — ❌ wrong → ✅ correct, with short reason
7. **Quiz** — 10–15 questions, mixed types, each with explanation

## Appendix B — Grammar syllabus (version 1)

- **A1:** to be · Present Simple · Present Continuous · plural nouns · a/an/the · this/that/these/those · subject pronouns · possessive adjectives · there is/are · can/can't · prepositions of place · prepositions of time · question words
- **A2:** Past Simple (regular) · Past Simple (irregular) · Past Continuous · will · going to · comparatives · superlatives · countable/uncountable · some/any · much/many/a lot of · adverbs of frequency · must/have to · should · object pronouns · possessive 's
- **B1:** Present Perfect · Present Perfect vs Past Simple · Present Perfect Continuous · first conditional · second conditional · passive voice · relative clauses · gerund vs infinitive · reported speech · used to · modals of possibility · linking words

## Appendix C — Design rules (clean, simple, Apple-style)

Goal: the website looks calm and professional, **not "made by AI"**, and a new student understands it in 5 seconds.

**Brand (chosen by owner, can change later)**
- **Name:** **Rien English** — "Rien" = រៀន (to learn). Khmer: **រៀន English**. Short name: **Rien**.
- **Tagline:** "Learn English, step by step." / "រៀនអង់គ្លេស មួយជំហានម្តងៗ"
- **Logo:** simple wordmark — the word **rien** in bold, lowercase, blue, with a small rounded speech-bubble shape as the dot/icon. Made as SVG in T18 (also a square icon for the browser tab and phone home screen).
- **Colors:**

| Use | Name | Hex |
|---|---|---|
| Main color (buttons, links, logo) | Rien Blue | `#2563EB` |
| Main color, darker (hover) | Rien Blue Dark | `#1D4ED8` |
| Light blue background (highlight box) | Blue Soft | `#EFF4FF` |
| Text | Ink | `#1D1D1F` |
| Second text | Grey | `#6E6E73` |
| Page background | White | `#FFFFFF` |
| Section background | Light Grey | `#F5F5F7` |
| Correct answer | Green | `#16A34A` |
| Wrong answer | Red | `#DC2626` |
| Stars / streak only | Amber | `#F59E0B` |

**Do**
- **Lots of white space.** Few things on each screen. One idea per section.
- **One main button per screen** (e.g. "Start learning"). Other buttons are plain text links.
- **Big, clear headings, short text.** Simple words a beginner can read. Khmer and English side by side where it helps.
- **One main color** (Rien Blue) + black/grey text on white. Green = correct, red = wrong. Only the colors in the Brand table.
- **Fonts:** Inter (English) + Kantumruy Pro (Khmer). Body text at least 16px; Khmer line height a little bigger (1.7).
- **Real content on the landing page:** show a real lesson example, a real quiz question — not empty promises.
- **Easy on phones:** buttons at least 44px tall, easy to tap with a thumb, no tiny text, works on 375px width.
- **Clear words on buttons:** "Read lesson", "Take the quiz", "Sign up free" — never "Get started on your journey".
- **Simple, small animations only** (fade, slide). Pages load fast on slow 3G/4G.
- **Accessible:** good color contrast, every image has alt text, works with keyboard.

**Don't (this is what makes a site look "AI-made")**
- No purple/pink gradients, glowing cards, glass effects, or neon colors.
- No emoji in headings, no 🚀✨ everywhere.
- No empty marketing text like "Unlock your potential" or "Revolutionize your learning".
- No fake numbers ("10,000+ happy students") or fake reviews.
- No generic 3D illustrations or random stock photos.
- No grid of 6 identical icon cards for every section.

**Inspiration:** apple.com (white space, big headings), Duolingo (friendly, clear actions), Linear / Stripe (calm, clean).

---

## Project Notes
_(Filled in by Claude Code in T01 — 2026-11-11)_

**Structure**
- Two folders: `API/` (Laravel backend) and `WEB/` (Vue frontend). **Separate SPA**, not Inertia. There is no `resources/js/` — the frontend lives in `WEB/src/`.
- Git repo: GitHub `TLAR2411/rien-english` (**public**). `main` = first commit; work happens on `feature/learning-platform`.

**Backend (`API/`)**
- PHP 8.4, **Laravel 12.32**, MySQL.
- **Login = Laravel Passport** (password grant, Bearer token). `POST /api/web/login` with header `X-CLIENT-ID`; `POST /api/web/refresh`; `auth:api` guard. Sanctum is installed but **not** used for login (`statefulApi()` must stay off).
- Login accepts **username or email**. Errors use `abort(500, '<Khmer message>')`.
- Every login sends a **Telegram alert** (if `default_login_alert_telegram` + `telegram_bot_token` settings are set).
- All API routes are under `/api/web`; feature routes are in `routes/modules/*.route.php` and use `auth:api` + `branch.access` + `permission:<name>` middleware.
- **Roles & permissions = Laratrust** (`santigarcor/laratrust`), not spatie. Roles after T03: `developer`, `system-administrator`, `staff`. Users also have `is_super` (all permissions).
- **`users` table** needs: `name_kh`, `username` (unique), `password`, `branch_id`, `role_id` (all required); `email` is unique but nullable. `default_part` enum = `admin` (T03 removed `hr`; no `position_id`, `under_user_id`, `employee_id` any more).
- Admin user `admin` is seeded; password from `ADMIN_PASSWORD` in `.env`.
- Sign-up (T21) and forgot password (T22) exist now.
- Other packages: activity log, Excel, image (Intervention/Spatie), Reverb, Telegram SDK, log viewer.

**Frontend (`WEB/`)**
- **Vue 3.5**, Vite 5, **Vuetify 3.8** (Vuexy-style admin template). **No Tailwind.**
- Already installed: **pinia, vue-i18n (with `en.json` + `km.json`), TipTap, chart.js + vue-chartjs**, ApexCharts, PWA plugin.
- Khmer font **Kantumruy** is already set up in `src/assets/styles/styles.scss`.
- File-based routing (`src/pages/`). "System parts" (only `admin` after T03) are set in `src/composables/useSystemParts.js` + `src/navigation/vertical/`.
- Router guard (`src/router/guards.js`) already supports **`meta.public`** pages. Today `/` redirects to login or the user's dashboard.
- Page title fallback = `VITE_APP_TITLE` ("Devfin" removed in T03); primary color `#1976D2` in `WEB/.env`.
- One branch is seeded; the navbar branch picker hides itself when there is only one branch.

**Tests**
- PHPUnit 11, MySQL test DB `learning_english_test`. 34 tests pass (security/permission tests). `npm run build` passes. Pint is installed.

**Impact on the plan (to discuss with owner)**
- **T03:** do not add spatie (use Laratrust). Pinia, vue-i18n, TipTap, chart.js are already installed. **Do not add Tailwind** — use Vuetify (two CSS systems = messy and bigger site).
- **T04:** create `teacher` + `student` roles with Laratrust; reuse the existing admin seeder (username `admin`, not `ADMIN_EMAIL`). Add `student` to `users.default_part`.
- **T05:** existing admin routes already use `permission:` middleware — keep that style and add the role check.
- **T18:** `/` must become the public landing page; change "Devfin." title and color to the Rien brand.
- **T21:** sign-up must fill the required user fields (make `username` from the email, `name_kh` = name, a default branch, role `student`) and must **not** send a Telegram alert for every student login.

## Progress Log
_(One line per finished task: date — task — what changed — tests result)_

- 2026-11-11 — PLAN — owner decision: lessons are public (no login), quizzes need sign-up (name + email + password), Google sign-in later. Added T18 public landing, T21 sign-up, T22 forgot password, T23 student layout, T37 Google sign-in; renumbered tasks to T01–T46; paid courses moved to Phase 9 — tests: n/a (plan only)
- 2026-11-11 — PLAN — owner decision: T03 changed from "install packages" (already installed, see Project Notes) to "clean up unused parts" (loan leftovers, Devfin name, HR, company structure pages, user access requests). Do git (T02) first so deleted files can be restored — tests: n/a (plan only)
- 2026-11-11 — T02 — git init, first commit pushed to GitHub `main`, branch `feature/learning-platform`; removed real secrets from `API/.env.example` + `WEB/.env.example` (repo is public); fixed `laradumps.yaml` ignore — tests: pass
- 2026-11-11 — T01 — inspected API/WEB, filled Project Notes (owner confirmed by moving on) — tests: pass
- 2026-11-11 — T03 — removed HR part, departments, positions, team leader/diagram/transfer, user access requests, HR manager role, loan leftovers (40→15 row buttons, 216 unused loan translations), "Devfin" name; navbar branch picker hidden with one branch — tests: pass (28), migrate:fresh --seed on test DB: pass, build: pass
- 2026-11-11 — T04 — Laratrust roles `admin`, `teacher`, `student` added (old roles kept); `CreateStudentAccount` action (student role, username from email, head branch, `default_part=student`); new migration adds `student` to `users.default_part`; admin email/password from `.env` (`ADMIN_EMAIL`, `ADMIN_PASSWORD`) via `config/app.php`; admin seeder no longer assumes ID 1 — tests: pass (32), migrate:fresh --seed on test DB: pass, build: pass
- 2026-11-11 — T05 — new `config/roles.php` (role groups admin_area = admin|teacher, admin_only = admin; permissions per role) + `AccessGroup` helper; API routes split: admin area (learning `/api/web/admin/*`, address, export) and admin-only (users, roles, branches, settings, logs); RoleSeeder gives roles their permissions from config; `GET /api/web/admin/dashboard`; test users now get a real role — tests: pass (39)
- 2026-11-11 — T06 — new admin sidebar (Dashboard; People: Users; System: Roles, Branches, Settings, Activity Log, Address — each shown only with its permission); learning menu items are added by the tasks that build their pages; router blocks `/admin/*` without `admin-allow-part` (students); old staff dashboard replaced by a simple learning dashboard (students/teachers counts), stat tile moved to `components/AppStatTile.vue` — tests: pass (40), build: pass
- 2026-11-11 — T07 — tables `levels` (+ `name_km`) and `courses`; models in `app/Models/Learning`; shared model helpers `HasSortOrder`, `HasSlug`, `HasPublishStatus` + `PublishStatus` enum (status stored as text, so new values need no migration); `config/learning.php` (levels list, quiz pass score, rows per page); `LevelSeeder` A1–C1 + one free published "Grammar <level>" course each; factories — tests: pass (43), migrate:fresh --seed: pass
- 2026-11-11 — T08 — tables `lessons` + `lesson_examples`; `LessonSkill` enum (skill stored as text); models `Lesson`, `LessonExample` (examples sorted per lesson, deleted with their lesson; a course with lessons cannot be deleted); factories — tests: pass (46), migrate:fresh --seed: pass
- 2026-11-11 — T09 — tables `quizzes` (one per lesson, pass score default from `config/learning.php`), `questions`, `question_options`; `QuestionType` enum (choice vs typed answers); `QuestionOption.is_correct` hidden from JSON by default so answers cannot leak; factories — tests: pass (50), migrate:fresh --seed: pass
- 2026-11-11 — T10 — tables `quiz_attempts`, `attempt_answers`, `lesson_progress` (unique user+lesson), `writing_submissions`, `enrollments` (for later paid courses); models + `WritingStatus` enum; `User` has quizAttempts / lessonProgress / writingSubmissions / enrollments — tests: pass (52), migrate:fresh --seed: pass
- 2026-11-11 — T11 — Levels + Courses admin: API `/api/web/admin/levels|courses` (list with search/filters, `-all` for select boxes, create, update, move up/down, delete — blocked while it still has courses/lessons); Form Requests; permissions `view/add/edit/delete-levels|courses` given to admin + teacher; shared pieces for next screens: `AdminController`, `ChecksCrudPermissions`, `HasSortOrder::move()`, Vue `useCrud`, `StatusChip`, "Move up/down" row buttons in `useRowActions`; paid fields (is_free/price) not editable until Phase 9 — tests: pass (65), build: pass
- 2026-11-11 — T12 — Lessons list: API `GET /api/web/admin/lessons` (filters level, course, skill, status, search; pages; no lesson text in the list), move up/down inside the course, delete (blocked when students already took its quiz); permissions `*-lessons`; Vue list with filters (course list follows the chosen level); `SKILLS` in `constants/learning.js` — tests: pass (71), build: pass
- 2026-11-11 — T13 — Lesson editor: API show/create/update (`LessonRequest`); lesson HTML cleaned on save by `stevebauman/purify` (allowed tags in `config/purify.php` → `lesson`); Vue pages `/admin/lessons/create` and `/admin/lessons/:id` with details form, English/Khmer TipTap editors (`RichTextEditor.vue`, tables via `@tiptap/extension-table`), "Insert grammar template" + side guide that ticks off Appendix A sections (`constants/lessonTemplates.js`); shared lesson text style `assets/styles/lesson-content.scss` — tests: pass (75), build: pass
- 2026-11-11 — T14 — Examples + uploads: API `POST /api/web/admin/uploads` (audio mp3 ≤ 10 MB, image jpg/png/webp ≤ 2 MB — limits in `config/learning.php` → uploads, checked by `UploadRequest`), examples API `lessons/{lesson}/examples` + `examples/{example}` (edit, move, delete); `MediaUrl` cast saves short file paths and returns full URLs (new domain keeps working, outside links kept); Vue: Examples section on the lesson page (add/edit/reorder/delete, audio player, "8–10 recommended" counter), `AudioField` for lesson audio, image button in the editor — tests: pass (85), build: pass
- 2026-11-11 — T15 — Quiz builder: API `lessons/{lesson}/quiz` (show / create-or-update settings / delete — blocked once students took it), `quizzes/{quiz}/questions` + `questions/{question}` (edit, move, delete), `GET quizzes` list; `QuestionRequest` checks each type (option counts in `QuestionType::optionLimits()`, choice types need exactly one correct answer, typed answers are all accepted answers); `SaveQuestion` action saves a question + its options together; Vue: lesson page now has tabs Lesson · Examples · Quiz (`?tab=`), quiz settings, question list, `QuestionDialog` with a form per type, Quizzes list page in the sidebar; permissions `*-quizzes`; migration widens role ids from TINYINT (max 255) to SMALLINT — tests hit the 255 limit — tests: pass (100), build: pass
- 2026-11-11 — T16 — Preview: API `GET /api/web/admin/lessons/{id}/preview` (drafts too) using the student formats `StudentLessonResource` / `StudentQuizResource` / `StudentQuestionResource` — no `is_correct`, no explanations, word-order sends mixed-up words — to be reused by the public site and student quizzes; shared Vue `components/learning/student/LessonView.vue` + `QuizView.vue` (one input per question type, big tap targets); admin page `/admin/lessons/preview/:id`, "Preview" button on the lesson page and "View" in the lesson list — tests: pass (104), build: pass
- 2026-11-11 — T17 — `SampleLessonSeeder` reads one data file per lesson from `database/seeders/Learning/sample-lessons/` (to add a lesson: copy a file): to be, Present Simple, a/an/the — Appendix A parts (explanation EN + KM, Form table, When to use, Common mistakes), 10 examples with Khmer, 10-question quiz each (all 5 types, explanations EN + KM); seeded as **Draft** with the note "Content must be reviewed by an English teacher before launch."; safe to run again (skips a quiz students already took) — tests: pass (108), migrate:fresh --seed: pass, build: pass
- 2026-11-11 — UI (T11–T16) — owner asked to use the existing components: lesson page → `AppCard` + `AppLabel` (like Create User), Examples and Questions → `AppCardTable` (API lists now paginated, new `GET quizzes/{quiz}/questions`), question type picker → `AppTowRadioIcon`, quiz settings + preview → `AppCard`, dialog fields use `label="…"` — tests: pass (109), build: pass
- 2026-11-11 — UI — owner could not find where to make a quiz: Quizzes page now has an "Add" button (pick a lesson without a quiz → opens its Quiz tab; API lessons filter `without_quiz`); lesson page is one page with tabs Lesson · Examples · Quiz · Preview — tabs also show on "New Lesson" (locked until saved, with a hint); Preview moved into a tab (`LessonPreview.vue`, the old preview page stays for view-only users); new Khmer texts — tests: pass (110), build: pass
- 2026-11-11 — UI — lesson page tabs now look like the user profile tabs: full width, icon above the text, tabs and content in one frame (inner cards use `border=""`) — build: pass
- 2026-11-11 — UI — Lessons page now has two tabs, Lessons · Quizzes (one frame, full-width tabs, list fills the screen); Quizzes removed from the sidebar (`/admin/quizzes` forwards to the tab); quiz list has a "View" action (opens the lesson Preview tab, helper `utils/lessonRoutes.js`) — tests: pass (110), build: pass
- 2026-11-11 — UI — quiz "View" now opens its own read-only page `/admin/quizzes/view/:lessonId` (quiz settings + questions only, Back and Edit buttons); `LessonQuiz` got a `readonly` option — build: pass
- 2026-11-11 — UI — quiz "View" page is editable again (owner wants to add questions there): settings + questions with Save / add / edit / reorder / delete and a Back button; still look-only for people without `edit-quizzes` — build: pass
- 2026-11-11 — UI — Lessons page: the tab bar grew tall and left a big empty space above the Quizzes/Lessons list; tab bar now keeps its own height (`flex-0-0`) — build: pass
- 2026-11-11 — T18 — Rien logo (`public/logo/learning-english/`: logo.svg wordmark, icon.svg, PNG icons, favicon; `components/site/RienLogo.vue`), brand color `#2563EB` + name "Rien English" in `WEB/.env(.example)`; public layout `layouts/public.vue` (top bar: logo, Lessons, language, Log in, Sign up free; phone menu; footer; brand styles `assets/styles/site.scss`); landing page `/` (welcome, real example sentence with 🔊, skills, levels, latest lessons, real quiz question without answers, sign-up call); API `GET /api/web/site/home` (no login, `Lesson::visible()` = published lesson in a published course); guests sent to login come back after login (`?redirect=`); links in `utils/siteRoutes.js` ("Sign up" opens login until T21); local DB: the 3 sample lessons set to Published to show content — tests: pass (113), build: pass
- 2026-11-11 — T19 — Public lesson list: API `GET /api/web/site/lessons` (no login; filters `skill`, `level` = level code, `search` in English/Khmer title, 12 per page, A1 first; checked by `LessonListRequest`) + `GET /api/web/site/levels`; page `/lessons` (search box, skill and level buttons, pages; filters kept in the address so a list can be shared) — tests: pass (119), build: pass
- 2026-11-11 — T20 — Public lesson page `/lessons/<slug>`: API `GET /api/web/site/lessons/{slug}` (no login; 404 for draft lessons / draft courses; quiz only as `questions_count` + pass score — no questions or answers; `completed_at` for a logged-in student); `POST /api/web/student/lessons/{id}/complete` (new role group `student_area` = student; keeps the first date); page with English/ខ្មែរ explanation switch, 🔊 on every example (uploaded audio, else the browser voice en-US — `composables/useSpeech.js`), "Take the quiz" (visitor → sign-up/login → comes back to `/student/quiz/<slug>`, a "coming soon" page until T25), "Mark as completed" for students only; `LessonView` got `language` + `fitScreen` options; API calls can skip the error pop-up with `{ silent: true }` — tests: pass (124), build: pass
- 2026-11-11 — UI (T18) — owner asked for a cleaner landing page (ideas from BBC Learning English, Duolingo, Apple — patterns only, not their look): 5 calm sections — centered welcome with skill quick links, "Lesson of the day" (API `featured`: a different published lesson each day + its first example with 🔊), A1→C1 level path, latest lessons as a simple list, "Test yourself" (real question + sign up); old unused texts removed — tests: pass (124), build: pass
- 2026-11-11 — UI (T19) — Lessons page cleaner: "← Home" back link; skills as simple tabs (blue line under the chosen one); levels as one small switch All · A1 … C1 (level name on hover) next to the search box; owner's tighter spacing kept — build: pass
- 2026-11-11 — UI (T18) — landing welcome fills the first screen ("Lesson of the day" shows after scrolling); speech bubbles with simple real sentences + Khmer around the headline (same shape as the logo bubble, wide screens only), soft fade-in, "scroll down" arrow; no motion for people who turn it off — build: pass
- 2026-11-11 — UI (T18) — landing: "Lesson of the day" replaced by "Why Rien English" (made for Cambodian learners; 4 real points: explained in Khmer, free to read, A1→C1 step by step, hear every sentence; who it is for; a real lesson sentence with 🔊); public top bar uses the dashboard's flag language menu (`@core/components/I18n.vue`) — build: pass
- 2026-11-11 — UI (T18) — public top bar cleaner: plain white with no line at the top of the page, thin line + light see-through white after scrolling; thin divider between the flag menu and Log in / Sign up; empty spacer removed (owner removed the desktop "Lessons" link; it stays in the phone menu) — build: pass
- 2026-11-11 — UI (T18–T20) — English mode shows no Khmer text on public pages (landing Khmer line, bubble translations, Khmer lesson titles, example translations); on the lesson page they follow the English | ខ្មែរ switch; owner removed the "Why Rien English" section (landing is now 4 sections) — build: pass
- 2026-11-11 — T21 — Student sign-up `/signup` (public layout; English name, Khmer name optional, email, password + confirm, show/hide password, hidden spam-trap field, errors shown under each field in English/ខ្មែរ); API `POST /api/web/register` (`RegisterRequest`; password 8+ with letters and numbers; email saved in small letters, unique; limited to `SIGNUP_PER_MINUTE`=5 per IP; uses `CreateStudentAccount` → role student; logs in right away, same reply as login); login token call moved to `Services/Auth/PasswordTokenIssuer` (tests use a fake); no Telegram login alert for roles in `config/roles.php` → `no_login_alert` (student); Log in ↔ Sign up links keep `?redirect=`; logged-in users opening /login or /signup go to their home page; student home = `/lessons` until T23 — tests: pass (133), build: pass
- 2026-11-11 — T21 (fix) — logged-in users: footer hides Sign up / Log in; site top bar has "Log out" (desktop + phone menu), the student stays on the public page — build: pass
- 2026-11-11 — T21 (fix) — students got 403 errors after login: address lists (provinces, districts, communes, villages) now load only for users who can open the admin system, and only after the user's permissions are loaded — build: pass
- 2026-11-11 — T23 — (owner: before T22) Student system: side menu (Dashboard, My lessons, All lessons; no branch select) in the same layout as admin; `/student/dashboard` (hello, Continue learning = first lesson not done in learning order, Lessons done x / total with bar, Quizzes passed, Recently finished with best quiz score); `/student/my-lessons` (finished lessons grouped by course, easiest level first, ✓ + date + best score, "—" until quizzes exist); ✓ Done on lesson cards for the logged-in student; API `GET /api/web/student/dashboard`, `GET /api/web/student/my-lessons` (student role only, published lessons only) via `Services/Learning/StudentProgress`; `Lesson::learningOrder()` scope shared with the lesson list; students land on the dashboard after login / sign-up; login: wrong email / password now 422, disabled account 403 (was 500) — tests: pass (139), build: pass
- 2026-11-11 — T23 (fix) — owner: students stay inside their system, never sent to the public website: new `/student/lessons` (skill tabs, level switch, search, pages, ✓ Done) and `/student/lessons/<slug>` (read, English/ខ្មែរ, Take the quiz, Mark as completed) in the side-menu layout; quiz page moved to the side-menu layout; all student links use `utils/studentRoutes.js`; shared logic for both websites in `composables/useLessonList.js` + `useLessonReader.js` (public pages use them too, same behaviour) — tests: pass (139), build: pass
- 2026-11-11 — T23 (fix) — owner: level is chosen in the top bar, not on the lessons page: new `users.level_id` (migration, empty for everyone), `PUT /api/web/student/level` (`LevelRequest`), top-bar menu "My level: B1" / "Choose your level" (`NavbarStudentLevel.vue`, `stores/studentLevelStore.js`) in place of the branch select; student lesson list shows only that level (level buttons removed; all levels + a hint until chosen); dashboard Continue learning + Lessons done follow the level — tests: pass (141), build: pass
- 2026-11-11 — EXTRA — owner: lessons can have a YouTube video: new `lessons.video_url` (migration); lesson editor field "YouTube video (optional)" with a small picture of the video; only YouTube video links accepted (`Rules/YouTubeUrl`, `Support/YouTube`: watch, youtu.be, embed, shorts, live); lesson page (public, student, admin preview) plays it at the top in a 16:9 box (youtube-nocookie player), "Video" in the side outline; the browser gets only the video ID (`youtube_id`) — tests: pass (146), build: pass
- 2026-11-11 — T24 — (owner: before T22) Quiz API for students: `GET /api/web/student/lessons/{slug}/quiz` (questions + options, word-order words mixed up; no `is_correct`, no explanations, no typed answers; 404 for draft lessons / quizzes without questions); `POST /api/web/student/quizzes/{quiz}/submit` (`SubmitQuizRequest`: answers = [{question_id, answer}]) graded in `Services/Learning/QuizGrader` (choice = option id of that question; fill blank + word order: no capitals, extra spaces or ’ vs ' differences; points → score / total / percent / passed by the quiz's pass score), saves `quiz_attempts` + `attempt_answers`, returns `QuizResultResource` (your answer, correct answer, explanation EN + KM); plan changed: quiz is opened by the lesson slug (the quiz page link uses the slug) — tests: pass (156), build: pass
- 2026-11-11 — T25 — (owner: before T22) Quiz page `/student/quiz/<lesson-slug>` (student system): one question at a time (`QuizPlayer.vue`), "Question 3 of 10" + progress bar, Back / Next, numbered dots to jump to any question (answered ones filled in), Submit on the last question with a check first ("You answered 8 of 10… questions without an answer count as wrong"); one question = `questions/QuizQuestion.vue` (also used by the admin preview); word order: tap words to build the sentence, tap again to remove, answer kept when going back; answers kept in the browser tab until submit (`useQuizDraft`, refresh-safe); after submit a short score (full result page = T26); submit reply has no "Saved" pop-up; checked on a phone screen (iPhone size): 10-question mixed quiz done, no errors — tests: pass (156), build: pass
- 2026-11-11 — T26 — (owner: before T22) Result page `/student/quiz-results/<id>` (opens right after submit and from history): stars (3 = passed with 90%+, 2 = passed, 1 = 50%+; `config/learning.php` → quiz), big %, Passed / Not passed yet (needs X%), questions right + points + date; buttons Retry, Back to the lesson, Next lesson (next published lesson of the same skill in learning order); every question with ✓/✗, your answer, correct answer, explanation with English / ខ្មែរ switch (`QuizResultQuestion.vue`); "My Quizzes" `/student/my-quizzes` in the side menu (newest first, %, points, date, pages); API `GET /api/web/student/quiz-attempts` + `/quiz-attempts/{id}` (own attempts only, someone else's → 404); checked on a phone screen; test student removed from the local database afterwards — tests: pass (162), build: pass
- 2026-11-11 — T22 — Forgot password: "Forgot password?" link on the login page (keeps a typed email); `/forgot-password` (email → "Check your email", same reply for every email so nobody can find out who has an account; disabled accounts get no email); email (`Notifications/Auth/ResetPasswordNotification`, English + one Khmer line) with a button to `/reset-password?token=…&email=…` on the website (`FRONTEND_URL` in `.env`); `/reset-password` (new password + confirm, same rule as sign-up via `Password::defaults()`; link works 60 minutes, one time; bad / used / old link → "Send me a new link"); after a reset all old logins are logged out; API `POST /api/web/forgot-password`, `POST /api/web/reset-password` (`ForgotPasswordRequest`, `ResetPasswordRequest`, `PASSWORD_RESET_PER_MINUTE`=5 per IP); mail settings only from `.env` (`MAIL_*`); `{ silent: true }` API calls now also skip the success pop-up; sign-up / forgot / reset pages share `assets/styles/_auth-page.scss` — tests: pass (172), build: pass
- 2026-11-11 — T27 — Quiz submit is rate limited: 10 per minute per student (`QUIZ_SUBMIT_PER_MINUTE`, `config/learning.php` → quiz; over the limit → 429 "Too Many Attempts" pop-up); `SubmitQuizRequest` now checks every answer belongs to the quiz: question not in this quiz → 422, picked option not of that question → 422, wrong answer shape for the type (text for a choice, list for fill blank, text for word order) → 422, nothing saved; hidden / empty quizzes still 404 (`Quiz::isOpen()`); the quiz page sends only the quiz's current questions (an old saved draft can't send a removed question) — tests: pass (175), build: pass
- 2026-11-12 — T28 — My Progress `/student/my-progress` (side menu): lessons done per skill (all 5, "No lessons yet" when a skill has none) and per level (A1→C1) with a bar and %; quiz scores table (lesson, best %, last %, tries, last date; a list on phones; tap → last result); API `GET /api/web/student/progress` via `Services/Learning/ProgressReport` (only published lessons count; `quizScores()` can include hidden lessons for teachers, T30); shared `components/learning/QuizScoreTable.vue` + `student/ProgressRow.vue` — tests: pass (181), build: pass
- 2026-11-12 — T29 — My Progress top row: "Scores over time" line chart (`student/ScoreHistoryChart.vue`, vue-chartjs; last 30 quiz tries oldest → newest, green point = passed, amber = not yet, lesson name in the tooltip; number in `config/learning.php` → progress.chart_attempts) and "Topics to review" (quizzes whose best score is under the pass score, weakest first; tap → read the lesson again); API `GET student/progress` now also sends `history` + `to_review` — tests: pass (183), build: pass
- 2026-11-12 — T30 — Users list (search, role, block/unblock already there) got a "View" row button → new page `/admin/users/view/<id>` (name, role, Active/Inactive, email, joined, last login; tiles Lessons done · Quizzes taken · Quizzes passed · Average score; lessons by skill; scores per quiz incl. draft lessons; table of every quiz try); API `GET /api/web/users/{user}/learning` + `/users/{user}/quiz-attempts` (admin only, `view-users`, other company's users → 404); admin dashboard: Students, New sign-ups, Active students (logged in / finished a lesson / took a quiz), Quizzes taken, Average score, Teachers + "Most popular lessons" (most finished, then most quiz tries) via `Services/Learning/LearningStats` (`config/learning.php` → dashboard: 7 days, 5 lessons); `Lesson::quizAttempts()`; chart line no longer curves past a score (T29); checked on desktop + phone with temporary test users (removed afterwards) — tests: pass (189), build: pass
- 2026-11-12 — UI (T30) — owner asked for a cleaner admin dashboard: one Overview card with 4 numbers side by side (Students + new this week, Active students + % of students, Quizzes taken + this week, Average score), "Activity" bar chart (quiz tries + sign-ups per day, last 14 days), "Quiz results" ring (share of tries passed, passed / not passed, average), "Most popular lessons" with a bar to compare; Teachers tile removed (see Users); parts in `views/admin/dashboards/` (DashboardOverview, ActivityChart, QuizResultsCard, PopularLessons); API adds `quizzes_passed` + `activity` (`config/learning.php` → dashboard.activity_days) — tests: pass (190), build: pass
- 2026-11-12 — T31 — Reading lessons: new table `lesson_words` (word, simple English meaning, Khmer meaning, example, audio; T35 flashcards can reuse it) + model `LessonWord`; admin API `lessons/{lesson}/words` + `words/{word}` (list, add, edit, move, delete; `LessonWordRequest`); lesson page gets a "Words" tab for reading + vocabulary lessons (`views/admin/learning/lessons/words/`, "5–10 recommended"); editor has a Reading lesson guide + "Insert reading template" (Before you read · Read the text · Words to know · Quiz — `LESSON_GUIDES` in `constants/lessonTemplates.js`); lesson page (public, student, preview) shows "Words to know" under the text with 🔊 (meaning in Khmer or simple English, follows the language); quiz = the normal quiz system; sample reading lesson "My family" (A1, draft) now has 8 words; owner's course rename (one course per level, all skills) + "Family words" / "My family" samples included — tests: pass (201), build: pass
- 2026-11-12 — T32 — Listening lessons: new `lessons.transcript` (HTML, cleaned on save); a listening lesson needs its audio to be **published** (drafts can wait; `LessonRequest`); lesson API sends `quiz_taken` for a logged-in student; editor: Listening lesson guide (ticks Audio + Transcript when filled), "Insert listening template", "Transcript" text tab, Words tab also for listening; lesson page: `ListeningPlayer.vue` (play/pause, back 5s, play again, time bar, speed 0.75x / 1x remembered in the browser), transcript closed until "Show transcript" — opens by itself once the student has tried the quiz; sample "Listening: At the market" (A1, draft, 6 words, 6 questions; audio `sample-media/at-the-market.m4a` made with a computer voice — replace with a real recording before launch; the seeder copies it to storage) — tests: pass (206), build: pass
- 2026-11-12 — T33 — Writing lessons: new lesson columns `checklist` (list), `min_words`, `max_words`, `sample_answer` (HTML); the task itself is the lesson text; editor: Writing lesson guide + template, "Writing task" part (word target, checklist items) and a "Sample answer" text tab; public API sends checklist + word target but **never the sample answer**; student API `GET/POST /api/web/student/lessons/{slug}/writing` (`SubmitWritingRequest`: published writing lesson only, fits the word target, only one writing waiting per lesson; 5 per minute — `WRITING_SUBMIT_PER_MINUTE`; words counted by `Support/WordCount` = `utils/wordCount.js`); `WritingTask.vue` in the student lesson page: tick the checklist, write with a live word counter and bar, draft kept in the browser, "Send to teacher" with a check, then "Waiting for review" + the student's text + the sample answer (reviewed: score + feedback + "Write again"); public page: "Write and get feedback" card (visitor → sign up → back to the lesson); admin preview shows the box + sample answer; sample "Writing: About my family" (A1, draft, 50–100 words, 5 checklist items) — tests: pass (215), build: pass
- 2026-11-12 — T34 — Writing review: permissions `view-writing` + `review-writing` (admin + teacher) added by a migration that **adds** them to the roles without resetting other permissions (also in PermissionSeeder / config/roles.php); admin API `GET /api/web/admin/writings` (filters status, search student / lesson; waiting = oldest first), `GET writings/{id}` (full text + the lesson's task, checklist, sample answer, the student's earlier writings, `next_pending_id`, waiting count), `PUT writings/{id}/review` (`ReviewWritingRequest`: score 0–100 + feedback; can be changed later); admin menu "Writing Review" → `/admin/writing` (tabs Waiting · Reviewed · All) and review page `/admin/writing/<id>` (student's text with word count vs target, task / checklist / sample answer to compare, score box + slider + quick scores, feedback, "Save and next"); student API `GET /api/web/student/writings` + `writings/{id}` (own only); student menu "My Writing" → `/student/my-writing` list and one writing with score, feedback, own text, sample answer; lesson page writing box links to it; checked in the browser with a temporary student + teacher (removed afterwards) — tests: pass (222), build: pass
- 2026-11-12 — T35 — Vocabulary lessons: the lesson words (T31 table) are **flashcards** for everyone (`Flashcards.vue`: tap / Space to flip word ↔ meaning + example, arrows / swipe / ← →, shuffle, 🔊, progress; "See all words" list); **matching game** for logged-in students (`WordMatch.vue`: tap a word then its meaning, numbered pairs, undo, "Check answers", result with the right meaning for wrong pairs, best score); graded on the server by `Services/Learning/WordMatchGame`: the browser gets words + mixed-up meanings that only carry an encrypted token (no answers), `MatchWordsRequest` checks one pair per word, tokens of this lesson, each meaning once; API `GET/POST /api/web/student/lessons/{slug}/matching` (published vocabulary lesson with 3+ words; max 8 pairs per game; 10 checks per minute — `MATCHING_SUBMIT_PER_MINUTE`); new table `word_match_attempts`; public page: "Match the words" sign-up card; editor: Vocabulary lesson guide + template, Words tab says "Flashcards" and 8–15 recommended; sample "Family words" now has 12 words (English meaning, Khmer, example); checked in the browser with a temporary student (removed afterwards) — tests: pass (231), build: pass
- 2026-11-12 — T35b — Writing lessons teach → example → topic: new column `lessons.writing_prompt` (the topic, plain text, max 1000); required to publish a writing lesson (`LessonRequest` + quick status switch); sent to students (public + student lesson, My Writing) and to the teacher's Writing Review; editor: "Your topic" box in Writing task, new writing template (What is a paragraph → The three parts → Example with `<mark>` → Linking words → How to write it); student writing box + public page show a "Your topic" box; soft `mark` highlight in lesson text; new samples "How to write a paragraph" (A2, 60–120 words) and "How to write a short essay" (B1, 150–250 words); A1 "About my family" task moved into the topic; also lesson list Publish / Move to draft menu button — tests: pass (238), build: pass
- 2026-11-12 — T35c — AI writing check: official Anthropic PHP SDK (`anthropic-ai/sdk`); new columns `writing_submissions.ai_status / ai_score / ai_result / ai_checked_at`; `WritingAi::checkNew` starts job `CheckWritingWithAi` after a student sends a writing (daily limit `WRITING_AI_DAILY_LIMIT`, 10); `WritingChecker` = `ClaudeWritingChecker` (structured JSON output, model `WRITING_AI_MODEL` default `claude-haiku-5-5`, effort low, student text treated as data, busy/network errors retried once) or `FakeWritingChecker` (free sample result, default `WRITING_AI_DRIVER=fake`); `WritingCheckResult::clean` keeps scores 0–100 and drops mistakes not in the text; AI never touches the teacher's score/status; teacher `POST admin/writings/{id}/ai-check`; WEB: `WritingAiResult.vue` (score, 4 part bars, mistakes wrong → right + reason EN/KM, corrected text marked, tips) on the lesson page, My Writing and Writing Review (score box starts from the AI score, "Check with AI" button, AI score column); `usePollWhile` reloads while checking; tests use the fake checker and a mocked HTTP client — tests: pass (249), build: pass
- 2026-11-12 — T36 — interface language: new column `users.locale` (km/en, list in `config/learning.php → interface_locales`); `PUT /api/web/locale` (any logged-in user, `LocaleRequest`, `LocaleController`); WEB: language switcher saves the choice on the account (`authStore.saveLocale`), after login the saved language is used (`applySavedLocale`; not saved yet → the choice made before login is saved), guests keep it in the browser cookie; table headers and filter options are now `computed` so they switch language without reload; `AppCardTable` no longer keeps old header titles in saved table state; translated the last fixed texts (activity log, image viewer, permission dialogs, 404/401 pages, menu buttons, pagination "of", gender, API error fallbacks) and added Khmer for them; Khmer font Kantumruy already in place — tests: pass (251), build: pass
- 2026-11-13 — T37 — skipped `[~]`: owner chose to do Google sign-in later (needs Google keys first)
- 2026-11-13 — T38 — placement test: new tables `placement_questions` (level, type, prompt) / `placement_options` (is_correct hidden) / `placement_results` (score, total, score per level, suggested level); 20 questions in `database/seeders/Learning/placement-test.php` (7 A1, 7 A2, 6 B1, same format as sample lessons) loaded by `PlacementTestSeeder` (in DatabaseSeeder, safe to run again); `AnswerChecker` = one place that checks an answer, now used by lesson quizzes (`QuizGrader`, `SubmitQuizRequest`) and the placement test; `PlacementTest` service grades on the server — a level is known from 60% (`learning.placement.pass_percent`), suggested level = first level not known (all known → next level, e.g. B2), saved in `users.level_id`; API `GET/POST student/placement` (throttled), dashboard sends `placement_taken`; placement never counts as a quiz attempt; WEB: page `/student/placement` (intro with Skip → QuizPlayer → result with level, bars per level, Start learning / Take the test again), new students go there after sign-up, dashboard card "Find your level" until taken, menu item "Placement test"; QuizPlayer hides "Pass with %" when there is no pass score — tests: pass (258), build: pass
- 2026-11-13 — T39 — motivation: `Motivation` service — daily streak worked out from learning days (finished lesson, quiz, writing sent, matching game; Cambodia time), current (counts until yesterday if today not done yet) / best / today_done / last 7 days, no new table; lesson badges at 1, 5, 10, 25, 50, 100 lessons (`learning.motivation.lesson_badges`); new table `certificates` (one per student and level, code like RIEN-A1-XXXXXX) given by `CertificateIssuer` when every published lesson of a level is done — kept even if lessons are added later; API `GET student/achievements`, `GET student/certificates/{code}` (own only), dashboard sends `streak`, "Mark as completed" returns streak + new badge + new certificates; WEB: dashboard "Day streak" tile, page `/student/achievements` (streak + week, badges, level progress / certificates), printable certificate page `/student/certificates/{code}` (A4 landscape, no menu), pop-up when a badge or certificate is earned, menu item "Achievements" — tests: pass (264), build: pass
- 2026-11-13 — T40 — "Report a mistake": new table `mistake_reports` (lesson, optional quiz question, reason, message, status open/fixed/ignored, who handled it); enums `ReportReason` / `ReportStatus`; `POST site/reports` for visitors and students (`ReportMistakeRequest`: only published lessons and their questions, "Something else" needs a message, max 1000 characters; own rate limit `mistake-reports`, 5 per minute per user or IP — `learning.reports.per_minute`); new permissions `view-reports` / `handle-reports` for admin + teacher (migration adds them without resetting roles); admin `GET admin/reports`, `PATCH admin/reports/{id}/status`; WEB: `ReportMistake.vue` button + form on every lesson (public and student pages, not the admin preview), on each quiz question (flag next to "Question n of total") and on each question of the result page; admin page `/admin/reports` (To check / Fixed / Ignored / All, open the lesson or its Quiz tab, mark fixed / ignore / open again), menu item "Reports"; `AppCardTable` phone cards now show `actions-prepend` buttons too — tests: pass (271), build: pass
- 2026-11-13 — T41 — performance, SEO & mobile: N+1 guard — `Model::preventLazyLoading` (tests fail, local logs a warning, production off) and `QueryCountTest` (17 public / student / admin pages keep the same number of queries with 2 or 6 lessons) — no N+1 found in app code, 2 test-only lazy loads fixed; all long lists already paginated; uploaded images made smaller (max 1600 px, WebP quality 80, `learning.uploads.image_max_size / image_quality`, max 5000 × 5000 px, 512 MB memory only while resizing); lesson pictures load lazily; SEO — `GET /sitemap.xml` on the API (home, lessons, each published lesson, links to FRONTEND_URL), `build/seoFiles.js` makes `robots.txt` (no /admin, /student; points to the API sitemap) and the robots meta from `VITE_ALLOW_INDEXING` (false = noindex everywhere, true only on the real site), `utils/seo.js` sets title / description / canonical / og tags per page, pages with `meta.seo` (home, lesson list, lesson) may be indexed, all others noindex, missing lesson = noindex; checked with a headless Chrome as Googlebot at 375 px: home, lesson list, lesson pages render full text, titles and descriptions without login, no sideways scroll — no pre-rendering needed — tests: pass (277), build: pass
- 2026-11-13 — T42 (code part, not ticked yet) — launch: privacy policy page `/privacy` (English + Khmer, `constants/privacyPolicy.js`, contact `VITE_CONTACT_EMAIL`), link in the site footer and under "Sign up", in the sitemap; `php artisan backup:database` (mysqldump → `storage/app/private/backups/db-….sql.gz`, password in a private temp file, old copies deleted after `BACKUP_KEEP_DAYS`); scheduler: backup nightly 02:00, `passport:purge` daily, `queue:work` every minute (`QUEUE_FROM_SCHEDULER`); HTTPS links forced in production; CORS from `CORS_ALLOWED_ORIGINS` (localhost only outside production); `php artisan app:launch-check` (debug, HTTPS, CORS, mail, queue, cache, AI driver, database, roles, admin, Passport, storage link, WebP, backups, mysqldump, content); `API/.env.production.example`, `WEB/.env.production.example`, `DEPLOY.md` (server, Nginx, HTTPS, cron, backups, Google Search Console) — tests: pass (281), build: pass — waiting for deploy to the real server
- 2026-11-14 — T47 — student flow mockup approved by owner: 7 phone screens (Home, Learn path, Progress, Me; lesson in 3 steps Learn → Practice → Done), https://claude.ai/artifact/M4oV834Sqdb9q4Ax2dfLXi; added Phase 10 (T47–T54) and Phase 11 lesson builder (T55–T62, mockup https://claude.ai/artifact/U1mPFR9xVbW42Zwoy2h7pA waiting for approval) — no code changed — tests: pass
- 2026-11-14 — T48 — new student layout `layouts/student.vue`: same clean look as the website; computer = top bar with 4 tabs (Home, Learn, Progress, Me), phone = fixed bottom bar (`StudentHeader.vue`, `StudentTabBar.vue`, tabs in `navigation/student/tabs.js` — a tab stays lit on its inner pages); `meta.focus` hides the tabs (for lesson/quiz, T49); all student pages moved to it (certificate print page stays blank); new page `/student/me` (name, email, change level, placement test, website language ខ្មែរ/English, privacy, log out); texts that said "top bar" now say "Me"; checked in Chrome at 390 px and 1280 px — tests: pass (281), build: pass
- 2026-11-14 — T49 — one lesson page in 3 steps: `/student/lessons/<slug>` (no tabs, `meta.focus`) — 1 Learn (lesson + EN/ខ្មែរ switch + "Next: Practice"), 2 Practice (matching game for vocabulary, writing box for writing, then the quiz — inline `QuizPlayer`, `composables/useLessonQuiz.js`), 3 Done (`LessonDone.vue`: score, %, stars, passed or "almost there", See my answers, Try again); step kept in the address (?step=practice&part=quiz, ?step=done&result=12) so Back and reload work; `LessonStepsBar.vue` (close, title, language, 3 steps); old `/student/quiz/<slug>` and `quizRoute`/`studentQuizRoute` now open the Practice step; logged-in students on the public lesson page are sent to the student lesson page; `WritingTask` emits "written", `WordMatch` emits "checked"; checked in Chrome at 390 px — tests: pass (281), build: pass
- 2026-11-14 — T50 — lessons are done by themselves: `LessonCompletion` service (one place) — a passed quiz, a sent writing, or the matching game of a vocabulary lesson without a quiz marks the lesson done (`completion` in the reply: date, is_new, streak, new badge / certificates → pop-up); "Finish lesson" only for lessons with nothing to practise; new API `GET student/lessons/{slug}/next` = first unfinished lesson after this one in the same level (then before it, never itself, null when all done) → Done step: big "Next lesson" button with its title, "Try again" + "Read the lesson again" when the quiz is not passed, "Saved to your progress"; "Mark as completed" removed from the lesson page; MotivationTest updated (passing a quiz now finishes the lesson); new `LessonCompletionTest` (6 tests) — tests: pass (287), build: pass
- 2026-11-14 — T51 — Learn tab is now a path: new API `GET student/path?level=` (`PathController`, `PathRequest`, `StudentProgress::path`) — one level's published lessons in learning order with state done / current (first not done) / todo, best quiz %, levels that have lessons only; shown level = asked for, else the student's level, else the first level with lessons; page `/student/lessons`: level card (progress bar, "x of y lessons done", Change → Me), level chips when more than one level has lessons, the path (green ✓ done with best %, big blue "Now" card with Start lesson, numbered next lessons — any lesson can be opened); new `LearningPathTest` (4 tests) — tests: pass, build: pass
- 2026-11-14 — T52 — one Progress page `/student/my-progress` (Progress tab) instead of 4 menu pages: level card (lessons done, bar, certificate link when earned), this week (7 days, streak, best), quiz scores (best % per lesson, passed / not passed yet, link to the last result, "See all" → My Quizzes), "Read these again" (lessons not passed), writing (last 3 with the teacher's status / score, "See all" → My Writing), badges and certificates; data from the existing APIs (achievements, progress, writings) — no API change; Me page was built in T48 — tests: pass, build: pass
- 2026-11-14 — T53 — new Home tab `/student/dashboard`: hello + name, "Find your level" link until the placement test is taken, one big Continue card (the lesson to do now from the Learn path: title, Khmer title, skill, level), streak tile, today's goal tile ("1 / 2 lessons" with a bar), "Up next" (the next 2 lessons); API: dashboard sends `today` = { done: lessons finished today (Cambodia time), goal: config `learning.motivation.daily_goal` = 2 } (`Motivation::todayGoal`); new test in MotivationTest — tests: pass, build: pass
- 2026-11-14 — T54 — clean up: removed the student sidebar menu (`navigation/vertical/student`), the top-bar level picker (`NavbarStudentLevel.vue`) and unused parts (`StudentLessonCard`, `DoneLessonRow`, `ScoreHistoryChart`, `myLessonsRoute`, `achievementsRoute`); old `/student/my-lessons` and `/student/achievements` now open Progress, `/student/quiz/<slug>` opens the lesson's Practice step, public `/lessons/<slug>` opens the student lesson for students; certificate page goes back to Progress; dead "Mark as completed" code removed from the public lesson page; checked every old address in Chrome — tests: pass, build: pass. Phase 10 done.
- 2026-11-14 — T55 — lesson builder mockup (5 screens, 3 parts Teach → Practice → Publish) https://claude.ai/artifact/U1mPFR9xVbW42Zwoy2h7pA approved by the owner ("help me do all the UI plan") — no code changed
- 2026-11-14 — T56 — Start screen for a new lesson (`/admin/lessons/create` → `builder/LessonStart.vue`): 1. kind of lesson (icon cards with a short hint), its 3 parts and steps shown below and changing with the kind, 2. level (course), 3. title EN + KM → "Start building" saves a draft at once and opens the lesson; slug made by the API; steps per skill in one place `constants/lessonBuilder.js` (parts Teach / Practice / Publish, optional steps, targets) — uses the existing create API — tests: pass, build: pass
- 2026-11-14 — T57 — the lesson builder `/admin/lessons/<id>` (`builder/LessonBuilder.vue`): left = "Title & level" (dialog: course, titles, summary, slug, video, lesson audio) + steps grouped Teach / Practice / Publish with ✓ done, ! started, numbers, "x / y" per part, counts beside examples / words / quiz; middle = the open step (?step=…) with its part, title, hint, Back / Next step; steps per skill from `constants/lessonBuilder.js`, done-rules in `builder/stepState.js` (uses the existing recommended counts); saves by itself `composables/useLessonAutosave.js` (1.2 s after typing, no pop-up; "All changes saved / Saving… / Not saved: reason"; saves before leaving; warns before closing the tab); steps: Lesson text (EN | KM side by side), Examples, Words, Audio & transcript, Sample answer, Quiz, Writing task, Publish; API: admin lesson show sends examples_count, words_count, questions_count (+ test); old `?tab=quiz` links now `?step=quiz`; View → preview page — tests: pass, build: pass (admin screens not checked in a browser: no admin test login)
- 2026-11-14 — T58 — Lesson text step = section boxes, English | Khmer side by side (`builder/SectionEditor.vue`): each box = heading + rich text, move up / down, remove; "Add a section" chips offer the skill template's missing sections with their starting text (plus an empty one), template hints under known headings; `utils/lessonSections.js` splits the text at each <h2> and joins it back (text before the first heading kept as a section without heading); still saved as one text per language, so old lessons and student pages work as before; checked in Chrome: all 7 lessons × 2 languages come back the same (only line breaks between paragraphs differ), and opening a lesson never rewrites its text — tests: pass, build: pass
- 2026-11-14 — T59 — live student view in the lesson builder (`builder/LivePreview.vue`): the lesson in a phone-size frame (390 px, scrolls inside), EN / ខ្មែរ switch, text fields follow the builder while typing (title, summary, text, transcript, audio, video, writing task, sample answer), examples / words / questions loaded from the preview API and loaded again when their counts change; beside the step on big screens (step list 3 · step 5 · preview 4), a slide-in panel on smaller screens, "Student view" button to show / hide; `LessonView` got a `compact` mode (one column, no side outline, phone padding) — tests: pass, build: pass
- 2026-11-14 — T60 — fast quiz editor in the builder (`builder/steps/QuizStep.vue`): questions as cards on the page (prompt, type, right answers in green, reason EN/KM), Edit in place, Duplicate, move up / down, Delete (asks first); a "New question" card always ready at the bottom (keeps the last type); "Paste many": one multiple-choice question per line `question | answer | *right | answer || reason` with per-line errors (`utils/pasteQuestions.js`, checked with good and bad lines); pass score and time limit save by themselves; the quiz is made with the first question; question fields moved to `QuestionFields.vue` (shared with the old pop-up, which the Quizzes page still uses); | in messages written as {'|'} for vue-i18n — tests: pass, build: pass
- 2026-11-14 — T61 — fast examples and words in the builder: one sheet component `builder/RowSheet.vue` (fields per column in a row, a change saves when the field is left, the last row is new — Enter adds it and the next is ready, move up / down, delete asks first, "x of y recommended" chip, "Paste from Excel": tab-separated rows in column order); Examples = English · Khmer, Words = word · meaning (EN) · meaning (KM) · example; rows keep fields not shown (e.g. audio) when saved; uses the existing APIs — tests: pass, build: pass
- 2026-11-14 — T62 — Check & publish step (`builder/steps/PublishStep.vue`): Ready list (✓), Needs work list with what is wrong and a Fix button that opens that step, optional steps listed apart; Publish only here — with parts not finished it asks "N parts still need work. Publish anyway?"; a listening lesson without audio or a writing lesson without topic cannot be published (red box + Fix; the API checks it too); after publishing: "Published!", Make another lesson, See it as a student, Move back to draft; removed the old long form (`LessonEditor.vue`), the old examples / words tables and pop-ups, `LESSON_TABS`, `headingsIn` — tests: pass, build: pass. Phase 11 done.
- 2026-11-14 — fix T58/T59 — lesson builder cleaner (owner's screenshot): student view beside the step only on very wide screens (≥1920 px), else a side panel from "Student view" — the editor keeps its room so English | Khmer fit side by side; section boxes without a frame, heading looks like a heading, move / remove buttons quiet until used; section editors start small (140 px) and grow (`RichTextEditor` `minHeight`); shorter step header (title + "Part 1 · Teach" chip + hint); counts in the step list as "have / recommended" (e.g. 0 / 8); new lessons start with the template sections in English and Khmer; "Lesson text" is ticked only after the starting text is replaced — tests: pass, build: pass
- 2026-11-14 — PLAN — owner asked for an easier quiz editor: added Phase 12 "Faster quiz making" (T63 questions from examples, T64 paste many for all types + Khmer reason, T65 shorter question box, T66 smart Find the error / Word order, T67 auto-save + Ctrl+Enter, T68 quiz checks before publish + drag to reorder) — no code changed — tests: n/a (plan only)
- 2026-11-14 — T63 — "From examples" in the builder's Quiz step (`builder/steps/ExampleQuestions.vue`, `utils/examplesToQuestions.js`): loads the lesson's example sentences, one draft per sentence, types take turns (fill in the blank, word order) and can be changed per row; fill in the blank: a word is picked for the blank (first word that is not a pronoun or a / the), tap another word to change it, punctuation stays in the sentence; word order: the sentence is the answer, the Khmer translation is the hint; Khmer translation is the Khmer explanation; examples already in the quiz are not picked ("Already in the quiz"); nothing is saved until "Add N questions" (same save as Paste many, now shared as `addMany`); uses the existing question API; Feature test for the draft shapes — tests: pass (294), build: pass
- 2026-11-14 — T64 — "Paste many" works for every type (`utils/pasteQuestions.js`): a tag at the start of the line picks the type — `TF:`, `FILL:` (needs ___, every answer is accepted), `ORDER:` (the sentence is the answer, more accepted answers after |), `ERROR:` (* marks the wrong word, each word is a part, the fix after | goes into the reason as "go → goes"); no tag or `MC:` = multiple choice as before; `|| English reason || Khmer reason`; a clear error per wrong line (unknown tag, no ___, not True / False, no * …); the paste box lists one sample per type; parser checked with 15 good and 14 bad lines; Feature test saves one pasted question of each type — tests: pass (295), build: pass
- 2026-11-15 — T65 — shorter question box (`quiz/QuestionFields.vue`, used by the builder cards and the old pop-up): the new / edit card shows type, question and answers; explanations (EN / KM) and points are under a small "More: explanation, points" link that opens by itself when they have text (or points are not 1) and closes for the next new question; the type picker is a short row (icon + name side by side, not tall cards); changing the type keeps the same question object; UI only, no API change (existing quiz Feature tests cover saving) — tests: pass (295), build: pass
- 2026-11-15 — T66 — smart types (`quiz/smartTypes.js`, `quiz/QuestionFields.vue`): Find the error — the words of the sentence show as parts while typing, one tap marks the wrong word (the mark stays when words are added before / after it), no "Make parts" button; Word order — the teacher writes only the Sentence (it is the answer) plus optional other right orders; changed from the plan: students see the prompt above the mixed-up words, so the sentence cannot be the prompt — the prompt is "Put the words in order." by itself, or an optional hint (e.g. Khmer meaning) under More; changing type moves the text along (question ↔ sentence); paste ORDER uses the same prompt; Feature test for the smart-type shapes — tests: pass (296), build: pass
- 2026-11-15 — T67 — auto-save + keyboard in the builder's Quiz step: an open card saves by itself 1 second after typing stops and when focus leaves the card (only when the question is complete, so no red messages while typing), saves run one after the other and skip when nothing changed, "Saving…" / "Saved ✓"; Save / Cancel became one Done button; Done or opening another card saves first and keeps the card open (with the reason) when something is missing, so no change is lost; leaving the step saves too; Ctrl / ⌘ + Enter in the new card adds it and puts the cursor in the next empty one (in an open card: Done, then on to the new card); QuestionFields got isReady() and focus(), payload in one place (`toSave`); Feature test for many saves in a row — tests: pass (297), build: pass
- 2026-11-15 — T68 — quiz checks + drag: Check & Publish loads the quiz and shows "Quiz checks" (`builder/quizChecks.js`) — fewer than 10 questions (with the count; then the quiz is not listed twice in Needs work), all questions one type, questions without an explanation — each with Fix (opens the Quiz step); they only warn (counted in the "Publish anyway?" question); drag a card by its handle to reorder (the list moves while dragging, one save when let go); touch screens cannot drag, so they keep the up / down arrows (mouse screens: handle only); API: move takes `position` as well as `direction` (`HasSortOrder::moveTo`, `MoveRequest::applyTo`, used by all move routes); no new library (vuedraggable in package.json is for Vue 2); Feature tests for drag to a place and bad moves — tests: pass (299), build: pass. Phase 12 done.
- 2026-11-15 — content — 22 new grammar sample lessons (drafts), following Appendix A + the Appendix B syllabus: A1 this/that · plurals · my/your · there is/are · can · in/on/under · Present Continuous; A2 was/were · Past Simple regular + irregular · Past Continuous · some/any/much/many · comparatives · superlatives · going to · will · always/never · should/must/have to; B1 Present Perfect · 1st + 2nd conditional · passive (each: EN + KM text, 8 examples, 10-question quiz with all 5 types); `SampleLessonSeeder` now leaves **published** lessons alone (it used to set them back to draft); seeded into the local database — tests: pass (300), build: pass
- 2026-11-21 — PLAN — owner asked for more useful features: added Phase 13 "Learn more, come back daily" (T69 practice my mistakes, T70 my words, T71 daily word review, T72 connect Telegram, T73 daily Telegram reminder)
- 2026-11-21 — T69 — Practice my mistakes: new tables `student_mistakes` (one row per student + question answered wrong; `fixed_at` when answered right later) and `mistake_practices` (one row per round, counts for the streak); the migration copies old quiz answers in once. `MistakeBook` service: a lesson quiz (QuizGrader) adds wrong answers and fixes right ones; `GET /student/mistakes` = count + next round (up to `learning.mistakes.per_round` = 10, oldest first, no answers, only visible lessons); `POST /student/mistakes` checks a round on the server (`CheckMistakesRequest`: only the student's own mistakes, options of the question; rate limited) and returns the correct answers + explanation + `left`. Shared `QuestionResultResource` (quiz results use it too). Vue: page `/student/mistakes` (intro → QuizPlayer → result with "Read the lesson again" under wrong ones), Home shows "Practice my mistakes · N questions" when N > 0 (dashboard `mistakes`); EN + KM text — tests: pass (311)
- 2026-11-21 — T70 — My words: table `saved_words` (student + lesson word, unique); API `GET /student/words` (my words, newest first, with the lesson; only visible lessons), `GET /student/words/ids`, `POST /student/words` (`SaveWordRequest`: word of a visible lesson, at most `learning.words.max_saved` = 2000; saving twice is fine), `DELETE /student/words/{word}`. Vue: `SaveWordButton.vue` (student: ⭐ saves / removes at once; visitor: a small box "Sign up free" / "Log in" that comes back to the lesson; staff: no star) on flashcards and the word list (`LessonView` `savable`, on the public and student lesson pages, not the admin preview); `useSavedWords` keeps one list for the whole app; page `/student/my-words` (word, meaning, example, sound, lesson link, ⭐ to remove — a removed word stays greyed until the page is left; search from 9 words) linked from Me; EN + KM text — tests: pass (320)
- 2026-11-21 — T71 — Daily word review: `saved_words` gets `step`, `due_at` (a new word comes back tomorrow; words saved before are due today) and `last_reviewed_at`; table `word_reviews` (one row per answer, counts for the streak). `WordReviewer` service: knew it → wait `learning.words.review_days` (1, 3, 7, 14, then 30 days), forgot → tomorrow and start again; at most `review_per_day` = 30 words a day, the longest-waiting first. API `GET /student/words/review` (due_count, next_due_at, words), `POST /student/words/{word}/review` (`ReviewWordRequest`: my own word of a visible lesson, due today, knew = yes/no); dashboard `words_due`; `due_at` in My words. Vue: the flip card moved out of Flashcards into `words/WordCard.vue` (shared); page `/student/word-review` (one card at a time, "Show the meaning" → "I forgot" / "I knew it", saved after every answer, done screen, "no words today — next on <date>"); Home "Review words · N words to review today"; My words "Review N words now"; EN + KM text — tests: pass (331)
- 2026-11-21 — T72, T73 — skipped [~]: the owner does not want to connect Telegram; the daily Telegram reminder (T73) needs it, so it is skipped too
- 2026-11-21 — T72 — redo: owner made the bot @RienEnglishBot, so T72 and T73 are open again
- 2026-11-21 — T72 — Connect Telegram: `users.telegram_chat_id` (unique, hidden from the browser) + `telegram_connected_at`; `.env` `TELEGRAM_STUDENT_BOT_TOKEN` / `_USERNAME` / `_WEBHOOK_SECRET` (config services.telegram_student; off when empty). `TelegramBotApi` (Laravel Http, never logs the token) + `StudentBot`: one-time code (cache, 15 minutes) → link `t.me/RienEnglishBot?start=<code>`; Telegram message `/start <code>` connects (one chat = one student), `/stop` disconnects, anything else gets help; private chats only; replies in the student's language (unknown: Khmer + English). Webhook `POST /api/telegram/student-bot` (`StudentBotUpdateRequest`: Telegram's secret header, else 403); student API `GET /student/telegram`, `POST /student/telegram/link`, `DELETE /student/telegram`. Commands `telegram:set-webhook` (server, needs https APP_URL) and `telegram:poll` (local testing). Vue: Me → Reminders → Telegram (Connect opens the bot, then checks every 3 s until connected; Disconnect); DEPLOY.md step 9.6; EN + KM text — tests: pass (344, Telegram faked)
- 2026-11-21 — T73 — Daily reminder on Telegram: Admin → Settings rows "Student reminders on Telegram" (on) and "Student reminder time (Cambodia time)" (19:00, owner's choice; change it there); users `telegram_reminders` (Me switch) + `last_reminded_on` (one a day). `DailyReminder` service + command `reminders:telegram` (scheduler every 5 minutes; sends once the time has come to connected, active students with reminders on who have not learned today — `Motivation::learnedToday`, same activities as the streak; message in the student's language: streak, words to review, mistakes, "Continue learning" button when FRONTEND_URL is https, else the link in the text); `--test=USERNAME` sends one now. API `PUT /student/telegram/reminders`; status has reminders / reminders_on / reminder_time. Vue: Me → Daily reminder switch "At 19:00, only on days you have not learned yet". DEPLOY.md updated; EN + KM text — tests: pass (356, Telegram faked)
- 2026-11-23 — T74 — About page: public page `/about` (`pages/about.vue`, text EN + KM in `constants/aboutPage.js`, photo `assets/images/about/teang-tela.jpg`, all from the owner's CV; no phone, address or references); footer "About" link + "Made by Teang Tela"; `aboutRoute()` in siteRoutes; sitemap.xml lists `/about` (SitemapTest updated) — tests: pass (356), build: pass
- 2026-11-23 — T74 — fix: Rabbit Technology internship dates are Jul 2024 – Nov 2024 (not Nov 2025), English + Khmer — build: pass
- 2026-11-23 — T76 — Fix sign-up blocked after reading pages: every `throttle:N,M` in `routes/api.php`, `routes/web.php`, `routes/modules/learning-student.route.php` and `learning-admin.route.php` gets its own name (signup, password-reset, site, quiz-submit, …) so limits no longer share one counter; RegisterTest: sign-up works after reading pages; new RouteRateLimitTest: every numbered limit has a name — tests: pass (358), build: pass
- 2026-11-25 — T77 — IELTS course: `LevelSeeder` GOAL_COURSES adds "IELTS Preparation" (B2, free, published); 7 draft lessons `sample-lessons/ielts-1…7-*.php` (reading: what is IELTS + True/False/Not Given; listening Part 1 with `sample-media/ielts-sports-centre.m4a` made with macOS voices; grammar: complex sentences; vocabulary: trend words; writing: Task 1 table + Task 2 opinion essay), EN + KM; SampleLessonSeederTest checks every reading / listening / vocabulary lesson (not `sole()`), new IELTS course test, word total read from the files; LevelCourseTest: 6 courses — tests: pass (359), build: pass
- 2026-11-25 — PLAN — owner asked for a typing fight game: added Phase 15 "Typing Fight game" (T78 mockup, T79 fight the computer, T80 save results + streak, T81 Reverb live connection, T82 fight a friend online); owner chose online friend mode, cartoon hits (no blood), lesson words by level, logged-in students only — no code changed — tests: n/a (plan only)
- 2026-11-25 — T78 — game look mockup made: 5 phone screens (Home card, choose computer / friend + level + speed, friend room with 6-letter code, fight, result with words to learn), our own fighters (blue vs orange), cartoon hits only (POW / WHAM / SUPER stars, shake, flash), fight against the computer works in the mockup, sounds made in code — https://claude.ai/artifact/13EzBTFGZGujdLs4PXbgzq — waiting for approval, not ticked — no code changed
- 2026-11-25 — T78 — owner approved the game look mockup — no code changed
- 2026-11-25 — T79 — Typing Fight against the computer: API `GET student/games/typing-fight?level=A1` (`TypingFightController`, `TypingFightWordsRequest`, service `TypingFight`): 40 random plain words (a–z, 2–12 letters, each once) from published lessons of the level with Khmer meaning, built-in list (`learning.typing_fight.fallback_words`) fills a level with fewer than 20; no level = the student's level; dashboard sends `typing_fight` (on/off). Admin → Settings group "Typing Fight game": on/off, round seconds (30–300), computer speed Easy / Normal / Hard (words a minute) — migration adds the 5 rows. WEB: page `/student/games/typing-fight` (focus): choose level + speed (speed remembered) → 3-2-1 → fight → result; `components/games/typing-fight/` (FightFighter SVG with punch / kick / super / hit / KO, FightArena, FightKeyboard on touch screens only, FightResult with words to learn, TypingFightCard on Home), `composables/games/` (useTypingFight rules, useCpuFighter, useFightSounds made with Web Audio, sound on/off remembered); Home card + Me row; EN + KM text (game buttons "Play the game" / "Fight again", not the audio "Play"). Results are not saved yet (T80). Checked in the browser at 375 px and on a computer with a temporary student (removed afterwards) — tests: pass (368), build: pass
- 2026-11-25 — T80 — Typing Fight results + streak: new table `typing_fight_games` (one row per game, made at the start; only finished games count). API `POST student/games/typing-fight` (level, speed) starts a game: the server picks the words and decides every move of the computer ([ms, right / wrong letter], at the speed from Admin → Settings) and saves them; `POST …/{game}/finish` takes only the keys typed ([ms, letter]) and `TypingFightReplay` plays keys + computer moves in time order with the game rules → result, KO, seconds, words, mistakes, accuracy, wpm, health left (the browser's own score is ignored). Refused: someone else's game (404), a second finish (409, row lock), keys out of order / after the round / later than the real time, words typed faster than 35 ms a letter (422, not saved). `Motivation::LEARNING` + `typing_fight_games.finished_at` → a game counts for the streak. `GET` choose screen sends my best (best wpm, wins, games); dashboard `typing_fight` = best or null when off. Unfinished games older than 2 days are deleted at the next start. WEB: the page starts each game on the server, the computer plays the server's moves on time (`useCpuFighter`), the keys are recorded and sent at the end, "Saving your result...", result from the server ("Saved to your progress · counts for your streak", "New best speed!", or a note when it could not be saved); best on the choose screen and the Home card; EN + KM. Checked in the browser with a temporary student (removed afterwards): Easy win by KO and Hard loss by KO — the browser's health and the server's result were the same — tests: pass (379), build: pass
- 2026-11-25 — T79 — fix (owner asked): the two boxers stand face to face in the middle of the ring, gloves almost touching (were at the two sides, far apart) — `FightArena.vue` — build: pass
- 2026-11-25 — T83 — Play without login (owner asked): API `GET/POST site/games/typing-fight` (public, `Site\TypingFightController`, named limit `guest-typing-fight`, config `learning.typing_fight.guest_start_per_minute`): choose screen + a round (words + computer moves from `TypingFight::newRound`, also used by the student start) — nothing saved, no game id; game off in Admin → 404. WEB: the game screen moved into `components/games/typing-fight/TypingFightGame.vue` (prop `guest`), used by `pages/student/games/typing-fight.vue` and the new public page `pages/games/typing-fight.vue` (layout public, seo; students are sent to their own page); visitor result: "Sign up free to save your score…" → sign-up, then back to the student game; "Typing Fight" link in the site header (computer + phone menu) and footer; `/games/typing-fight` in sitemap.xml (SitemapTest updated); EN + KM. New `TypingFightGuestTest` (6 tests). Checked in the browser logged out: a whole fight, sign-up box, and the number of saved games did not change — tests: pass (385), build: pass
- 2026-11-25 — T81 — Live connection (Laravel Reverb, already installed with pusher-php-server): `bootstrap/app.php` `withBroadcasting` → `POST /api/web/broadcasting/auth` behind `auth:api` (Passport token, not the web cookie; limit `broadcast-auth`); new table `fight_rooms` (code, host, guest, status, expires_at; `learning.typing_fight.room_minutes` = 10) + `FightRoom` model; presence channel `fight.{code}` (`App\Broadcasting\FightRoomChannel`): only the two players of an open room, shares id + name only. `API/.env.example`: BROADCAST_CONNECTION=reverb + REVERB_* (empty keys); phpunit.xml uses test keys. WEB: `laravel-echo` + `pusher-js`, `utils/echo.js` (`getEcho()` loads the libraries only when used, asks Laravel with the login token; `hasLiveConnection()`, `closeEcho()`), `VITE_REVERB_*` in `WEB/.env.example`. README: start `php artisan reverb:start`; DEPLOY.md step 7b: values, Supervisor, Nginx `/app` proxy, `reverb:restart` after updates. Local: port 8080 is busy on the owner's computer, so API/.env + WEB/.env use 8090 (random keys added). New `FightRoomChannelTest` (5 tests). Checked live in the browser: connected, joined own room (403 for another room), a message from Laravel arrived — tests: pass (390), build: pass
- 2026-11-25 — T82 — Typing Fight with a friend: `fight_rooms` gets level, words, state (each player: ready, hp, next word, clean words, letters, mistakes, missed words, last seen), started_at (ms), finished_at, winner, knock_out. `TypingFightRooms` (Laravel is the judge): make a room (6-letter code without 0/O/1/I/L), join (full 409, closed 410), both Ready → same words, 3-2-1 countdown on the server clock; each finished word with its keys is checked under a row lock (only the next word, finished, not faster than 35 ms a letter, also on the server clock) → damage with the same rules as against the computer (wrong letters hit the one who typed them, super punch); KO / time up (more health wins) / a player gone 15 s (ping every 5 s, claim) / leaving ends the fight; both results saved in `typing_fight_games` (mode friend, opponent) → streak and best; rematch, leave. `FightRoomUpdated` (ShouldBroadcastNow, presence-fight.{code}, "fight.updated") after every change; Reverb down → the game goes on (error logged, short Reverb timeouts in config/broadcasting.php; the browser asks for the room every 1.5 s). API `student/games/rooms` (create, show, join, ready, words, ping, time-up, claim, rematch, leave; named limits). WEB: `useFightRoom` (live channel + backup checks, whisper typing, away → claim), `FightRoomLobby` (code, Share link `?room=CODE`, both players, Ready), FightArena friend mode (server countdown, words sent, friend's typing and hits live, health from the server), FightResult friend texts (Fight again = rematch, Leave room), choose screen: The computer / A friend (Make a room, join with a code; visitors are asked to log in); EN + KM (server messages translated). New `FightRoomTest` (14 tests). Checked in the browser with two temporary students and Reverb running: join seen live, both Ready, the friend's words hit live, KO — the browser's health was the server's (17 / 0), both games saved, rematch back to the room (second student removed afterwards) — tests: pass (404), build: pass. Phase 15 done.
- 2026-11-25 — PLAN — owner asked to choose a topic (Animals, Fruits…) instead of a level, with random words every round: added T84 Game topics (Admin page + starter topics, owner's choice) and T85 Choose a topic in the game (topics + Mixed, no levels, owner's choice). Word order is already random each round (checked); T85 also mixes lesson words with built-in words — no code changed — tests: n/a (plan only)
- 2026-11-25 — T84 — Game topics (Admin): tables `game_topics` (name EN / KM, icon, order, on/off) + `game_topic_words` (word a–z 2–12 letters, Khmer meaning, English meaning optional, once per topic); models `GameTopic` (`replaceWords`) / `GameTopicWord`; API `admin/game-topics` (list with words + search, all, add, edit = replace the words, move up/down, delete) with `GameTopicRequest` (words trimmed + lower-case; 5–200 words; bad, repeated or meaning-less words refused); permissions view/add/edit/delete-game-topics for admin + teacher (migration, PermissionSeeder, config/roles.php); 10 starter topics from `database/seeders/Learning/game-topics.php` (Animals, Fruits, Food and drinks, Colors, Family, School, Body, Jobs, Places, Weather — 192 words with Khmer) added by the migration only when there are no topics. WEB: Admin → Learning → **Game Topics** (`views/admin/learning/game-topics/`: list with icon, words count, On/Off; dialog with names, icon list `constants/games.js`, "Students can play it" switch, words box — one per line `apple = ផ្លែប៉ោម`, checked while typing); EN + KM. New `GameTopicAdminTest` (7 tests). Not opened in the browser: making a test teacher account was blocked by the safety check — the owner checks the page with the admin login — tests: pass (411), build: pass
- 2026-11-25 — T85 — Choose a topic in the game: `TypingFight::topics()` (on, 5+ words, Admin order) / `topicChoices()`; `words(?GameTopic, notFirst)` = the topic's words, or Mixed (null) = every topic that is on + published lesson words (all levels; built-in list only when Mixed has under 20); plain words, each once, shuffled every round; a round never starts with the word the student's last game started with (rooms: the room's last round). New column `game_topic_id` on `typing_fight_games` + `fight_rooms` (level_id kept for old games). API: `topic` (id of a topic that is on, empty = Mixed) instead of `level` — `TypingFightTopicRequest` / `TypingFightStartRequest` (`TypingFightWordsRequest` removed); choose screens send `topics`; rooms send `topic` (name + icon; a topic turned off later → Mixed). WEB: topic cards (icon, name EN/KM, words count) + Mixed on the choose screen, no level buttons, last topic remembered on the device; the room shows its topic; EN + KM. Tests: TypingFightTest topic tests (list, own words, Mixed, built-in fill, new order + different first word, off / unknown refused), guest + room tests updated, new room-topic test. Checked in the browser: topic cards, two Fruits rounds started with different words — tests: pass (413), build: pass. Phase 15 done.
- 2026-11-27 — T79 — fix (owner asked: the boxer should move more, more like a person): new `fighterRig.js` — the boxer has joints (shoulders, elbows, hips, knees; elbows and knees found with two-bone IK), poses are a few numbers played in time; `FightFighter.vue` redrawn as a young boxer (smaller head, neck, tank top, shorts, boots, both arms and legs) and moved with requestAnimationFrame: bounces on the knees, gloves circle, weight shifts, blinks; punches take turns jab / cross, kick with the knee up, super = jab + cross + uppercut, hit = head snaps back + step back + hurt face, KO = stagger then fall on the back (X eyes), win = both arms up and hopping (happy face); feet stay flat on the floor; same props and `act()`, so the arena, result, Home card and room lobby work as before; reduced motion = no idle bounce. Checked: every pose in a picture, and a whole visitor fight in headless Chrome (punches, hits, KO, win screen) — tests: pass (413), build: pass
- 2026-11-27 — T79 — fix (owner asked: a slow "ultimate" final hit, the loser sleeps on the floor, people watching who cheer, fighters only blue and red): the end of a fight with a winner (computer and friend) now plays `finish()` in `FightArena.vue` — the ring goes dark with light lines, "Final hit!" banner (EN + KM), the winner glows gold and plays `ULTIMATE` (charge, jab, cross, jab, then one big slow uppercut); the big blow freezes both boxers for 0.2 s (`hold()`), white flash, strong shake, "K.O." over the loser; the loser is thrown back in slow motion (`KO` 1.7 s), bounces, then sleeps on the floor (breathing, closed eyes, floating "Z z z") for 3 s before the result. New `FightCrowd.vue`: two rows of people behind the ropes jump with arms up on every hit; on the final hit they keep jumping and camera flashes pop. Sounds made in code: crowd cheer on each hit, roar, power-up whoosh, big boom. The other boxer is red (`team="red"`; HP bar, "is typing", "Fight!", rope, Home card tag, room lobby) — new tokens `--rien-red-text` / `--rien-red-soft`; low health bars blink. Draws end as before. Checked in headless Chrome: a win (crowd cheers, final hit, sleeping computer) and a loss (red boxer does the final hit) — tests: pass (413), build: pass
- 2026-11-27 — T79 — fix (owner asked: fight like Kun Khmer, use knee and elbow): read about Kun Khmer (Khmer boxing: punches, kicks, many elbows and knees at close range, the clinch, kicks with power from the hip, the kun kru bow to honour the teacher, braided armbands prathap dai). `fighterRig.js` new strikes: front elbow, back elbow, clinch + knee, push kick (teep), round kick to the head with the arm swinging down, flying knee; `STRIKES` picks the next one each hit (punch → jab, elbow, cross, back elbow; kick → knee, round kick, push kick) — only the picture changes, the game rules and the server are the same. Super = elbow, elbow, knee in the clinch. The final hit = two elbows, a knee, then a slow flying knee. Both boxers bow with gloves together during 3-2-1 (lighter countdown cover so it shows). Armbands on both arms. The star shows the strike in English (ELBOW, KNEE, KICK, PUSH, POW, SUPER) with its own sound for elbow and knee. Checked in headless Chrome: bow, ELBOW / KNEE / SUPER stars, the flying-knee final hit and the KO — tests: pass (413), build: pass
- 2026-11-27 — T79 — fix (owner asked: Khmer names in the stars; 3 words without a mistake = a slow ultimate like the KO, but the game goes on): the star shows the English word and the Khmer word under it (POW ដាល់, ELBOW កែង, KNEE ជង្គង់, KICK ទាត់, PUSH ធាក់; the Khmer font). The super combo (3 clean words, same ×2 damage as before — rules and server not changed) now plays the ultimate in the middle of the fight: banner "Super combo!" (KM "វាយជាប់ៗគ្នា!"), dark ring, glow, elbow, elbow, knee, slow flying knee with freeze + white flash; the other boxer is thrown back (`bigHit`), lands, stumbles and gets up; typing goes on during it. `FightArena.vue`: one `ultimate()` for the combo and the end; the end cancels a combo still playing; a word that ends the fight shows only the end. `FightFighter.vue`: an ultimate / big hit is not cut by normal moves (`act(name, true)` cuts it). Checked in headless Chrome: Khmer stars, a super combo with the fight going on, and a KO ending after combos — tests: pass (413), build: pass
- 2026-11-27 — T79 — fix (owner asked: change the crowd cheer sound; chose a real recording): the code-made crowd is gone; two short clips cut from "Free Crowd Cheering Sounds" by Gregor Quendel (OpenGameArt, CC BY 4.0) — `assets/sounds/typing-fight/crowd-cheer.mp3` (1.8 s, 15 KB, each hit) and `crowd-roar.mp3` (5.5 s, 45 KB, KO; softer for the super combo); same loudness, mono MP3. `useFightSounds` downloads them once when the fight starts (during 3-2-1), plays them a little faster / slower each time, skips cheers closer than 0.45 s, no crowd sound if they could not load; sound on / off still works. The licence asks for a credit: a small line under the Start button "Crowd sound: Gregor Quendel (shortened), CC BY 4.0" with links (EN + KM). Checked in headless Chrome: both files load (audio/mpeg) and decode, credit shows, no errors — tests: pass (413), build: pass
- 2026-11-27 — T79 — fix (owner asked: remove the lumps under the shorts; while an ultimate plays the other side cannot type): the round "shorts leg" tubes on the thighs are gone — the shorts are one clean shape (two short wide legs, white waistband). New game rule: a super combo (3 clean words) stuns the other side for 2.8 s (`TypingFightReplay::STUN_MS`, the ultimate until the flying knee lands). Against the computer its moves wait and then go on (its clock stops; a stun during a stun only makes it longer) — `TypingFightReplay` now merges keys and computer moves with this delay, the same as `useTypingFight` / `useCpuFighter` in the browser, so the saved result matches the screen. With a friend: the stunned player's keys do nothing in their browser ("Stunned! Wait a moment...", the word dimmed), and `TypingFightRooms` gives no damage (and no combo) for a word finished while stunned (`stunned_until`). The other side shows "Stunned!" in place of "is typing" (KM "វិលមុខ!"). New `TypingFightStunTest` (3 tests) + a room stun test. Checked in headless Chrome: the computer stops for 2.8 s after a super combo, then types again — tests: pass (417), build: pass
- 2026-11-27 — T79 — fix (owner asked: dizzy stars over the stunned boxer; the shorts do not fit the body): the shorts are rebuilt — each shorts leg is a band on its own thigh (`shortsLeg()` in `fighterRig.js`: from the hip down part of the thigh, a little wider at the hem, white side stripe on the near leg), so they move with the legs in every move (kick, knee, bow), with the top + white waistband over both; no more fixed skirt shape. Stunned boxer (`dizzy` prop, from `fight.you.stunned` / `fight.cpu.stunned`): three gold stars go round over the head (bigger when in front), the body sways, the head rolls, the gloves drop, hurt face. The "Final hit!" / "Super combo!" banner moved higher and a little smaller so the stars stay in sight. Checked: poses in a picture, and a super combo in headless Chrome (stars over the stunned computer) — tests: pass (417), build: pass
- 2026-11-27 — T79 — fix (owner asked, with 3 example pictures: the boxers should look like real Kun Khmer fighters; remove the stun stars; 3 wrong letters = the computer's ultimate): new look drawn in parts (`typing-fight/fighter/`: `FighterArm` thicker arm, white armband with two hanging tails, hand wrap + glove; `FighterLeg` thicker thigh, bare foot with white ankle wrap, a shorts leg on the thigh that shows in kicks / knees; `FighterBody` no shirt, broad shoulders, chest and stomach lines; `FighterHead` smaller head, short hair, headband with two tails) + loose wide shorts from the waist to mid-thigh with a white waistband, side stripe and slit; our own drawing (the pictures were only examples). The stun stars are gone (the stunned boxer still sways with gloves down). New rule against the computer: 3 wrong letters in a row (a right letter starts the count again; owner's choice) → the computer's ultimate: −2 × the damage of its word, the student is stunned 2.8 s (keys do nothing), banner "3 wrong letters in a row!" (KM "វាយខុស ៣ ដងជាប់គ្នា!") — `TypingFightReplay::WRONG_IN_ROW`, the same in `useTypingFight` (keys while stunned are not recorded, and the server ignores them). 3 new tests in `TypingFightStunTest`. Checked in headless Chrome: new look in the guard, bow, combo, flying knee, KO; 3 wrong letters → banner + stunned, a key while stunned does nothing, after the stun typing works — tests: pass (420), build: pass
- 2026-11-27 — T79 — fix (owner asked: more muscular like the pictures; the shorts are not right; while I do an ultimate I cannot type and the next word is hidden until it ends): arms and legs are muscle shapes now (`limbShape()` + `MUSCLES` in `fighterRig.js`: shoulder + biceps, forearm, thigh, calf bulging at the back; forearm under the upper arm, shin under the thigh), the bare chest is a wider V with chest light, six-pack, side and back muscles. The shorts are one shape rebuilt every frame around the waist and both thighs (`shortsShape()`, a convex hull), so the legs always come out of them in the right place, with the waistband and side stripe on top (the fixed shorts + separate shorts legs are gone). New rule: an ultimate (my super combo, the computer's after 3 wrong letters, a friend's super combo) pauses the fight for BOTH sides for 2.8 s (`TypingFightReplay::ULTIMATE_MS`, was STUN_MS; `pause()` was `stun()`): my keys do nothing and, when it is my ultimate, the next word is hidden with "Ultimate! The next word comes after it." (KM "ក្បាច់ពិសេស! …"); the computer's moves wait during its own ultimate too; with a friend both players get `paused_until` (a word finished then does no damage; 300 ms grace for a slow internet). `you.wait` / `cpu.wait` ("stunned" / "ultimate") replace `stunned`; the computer line shows "Ultimate!" or "Stunned!". Tests: 2 new replay tests (I cannot type during my own ultimate; the computer waits during its own), room test checks both players pause, the knock-out tests wait out each pause — tests: pass (422), build: pass. Checked in headless Chrome: muscles + shorts in guard, flying knee, KO; my next word hidden and keys ignored during my ultimate, typing works after
- 2026-11-27 — T79 — fix (owner asked: more animation in the fight, like a real person): `fighterRig.js` — every strike has a small "get ready" first (weight drops, the hitting hand pulls back), the hips and shoulders turn into the blow (new `turn`: back shoulder forward on the cross / back elbow, front shoulder on the jab / elbow), and the arm comes back a little past the guard and settles (`settle` ease). Three hit reactions: head snaps back (`hit`), chin turns down with the gloves covering (`hitTurn`) — these two take turns — and the body folds forward with gloves to the belly for a knee or push kick (`hitBody`, `reactionTo()`); the big hit shakes the head once before the guard comes back. While waiting the boxer does a small habit every 2–4 s: steps in and out (front foot first in, back foot first out), a fake jab, lifts the front knee, taps the gloves. Low health (25 or less) = tired: breathes hard, gloves lower, leans forward, mouth open (`tired` prop, new `tired` face). `FightFighter.vue`: a move cut by the next one fades out in 0.11 s (no jump), the headband tails swing behind the head (a small spring). Game rules and server not changed. Checked: every new pose in a picture, and two live boxers fighting in headless Chrome (punch / kick / knee → right reaction, tired guard, no console errors) — tests: pass (422), build: pass
- 2026-11-27 — T79 — fix (owner asked, with a picture: the steps are still too small; the red boxer's shorts look wrong lying on the floor): new `footwork(dist, ms)` in `fighterRig.js` — the feet move one after the other on the floor (forward: front foot first, back: back foot first; home again the other way), a small dip on each landing; step in is 11 (was 7) and a new step back of 16 (`stepBack` habit). The shorts and waistband turn with the hips (`pelvisTurn()`, `frame.pelvis`): 30 % of the lean when standing, all of it when lying down or flying back, so the knocked-out boxer's shorts are whole (they were squashed into a thin strip). Checked: KO, step in / back and big hit poses in a picture — tests: pass (422), build: pass
- 2026-11-27 — T79 — fix (owner asked: the steps should happen more often): the boxer waits only 0.5–1.5 s between habits (was 1.8–4.2 s) and 0.4 s after a real move (was 1.8 s); 3 of 4 habits are a step (`STEP_CHANCE`), step in and step back take turns (`STEPS`), the rest are a fake jab, knee up or glove tap (`HABITS`) — `FightFighter.vue`, `fighterRig.js` — tests: pass (422), build: pass
