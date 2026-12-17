# IEP Planner

[![CI](https://github.com/XhienLee/iep-planner/actions/workflows/ci.yml/badge.svg)](https://github.com/XhienLee/iep-planner/actions/workflows/ci.yml)

A web app that helps regular-class teachers write and keep an Individualized Education Program (IEP) for learners with special needs.

The teacher fills in the plan in the same order it prints, then gets a clean IEP as a PDF in one click.

## Sample output

The demo learner Paolo Reyes is made up. His printed IEP is in [docs/sample-iep.pdf](docs/sample-iep.pdf) (4 pages).

<p>
  <img src="docs/sample-iep-page-1.png" alt="Page 1 of the sample IEP: learner information and present levels of performance" width="49%">
  <img src="docs/sample-iep-page-2.png" alt="Page 2 of the sample IEP: annual goals with baselines, criteria, objectives and the latest progress check" width="49%">
</p>

## What it does

1. **Learner information** - name, grade and section, school year, the learner's needs, and whether those needs were assessed by a professional, observed by the teacher, or are being assessed now.
2. **Present levels** - strengths and interests, academic and functional performance, and input from the family.
3. **Annual goals and steps** - start from the **goal bank**, 48 ready-made goals in nine areas (reading, writing, math, communication, social and emotional, behavior, daily living and self-help, motor skills, and pre-vocational skills). Each one comes with a baseline line, when it counts as met, how to check it and three steps. Pick one, fill each ___ with the learner's numbers and change any words. The app won't save a goal while a ___ is left. Each goal has short-term objectives you can tick off.
4. **Accommodations, modifications and services** - checklists grouped by how lessons are presented, how the learner responds, setting, timing, modifications and services, with your own additions and short notes.
5. **Progress monitoring** - log a check for a goal in a few seconds (date, a rating from "Not yet" to "Achieved", and a note). A line chart shows the term at a glance. The **quarterly progress report** prints one page for parents per quarter: how each goal moved, the steps met, the next step, your remarks and lines for the adviser and the parent or guardian to sign. Quarters come from the plan's start and end dates, or from the school year (June to March) when those are blank.
6. **IEP team** - roles and names. Signature and date lines print blank so the team signs on paper.

The **Print IEP** button makes an A4 PDF in a general IEP layout: learner information, present levels, annual goals with objectives, accommodations and services, progress monitoring with the latest checks, and the team with blank signature lines.

Each teacher signs in and sees only the learners they added. The demo account holds three made-up learners so the app can be shown without real data.

## Tech

- **API:** plain PHP 8.2+ with PDO and SQLite, no framework. Session sign-in with CSRF protection, login throttling and per-teacher ownership checks. PDF made with [TCPDF](https://tcpdf.org/).
- **Frontend:** Vue 3 with Vue Router, built with Vite. Lucide icons and the Atkinson Hyperlegible Next font, chosen for readability.
- **Tests:** PHPUnit for the API (sign-in, learners, privacy between teachers, the PDF) and Vitest for the frontend. GitHub Actions runs both on every push.

```
api/
  public/        front controller, built frontend goes here
  src/           App (routes), Auth, LearnerStore, Validator, Catalog, GoalBank, Quarters, Pdf/
  database/      schema.sql
  bin/           migrate.php, seed.php
  tests/         PHPUnit tests
web/
  src/           Vue app: views, parts of the learner page, components, lib
  tests/         Vitest tests
```

## Run it locally

You need PHP 8.2 or newer with the `pdo_sqlite` and `mbstring` extensions, Composer, and Node 20 or newer.

```bash
# 1. API
cd api
composer install
cp .env.example .env          # optional, the defaults work
php bin/seed.php              # makes the database and the demo account with sample learners
composer serve                # http://127.0.0.1:8000

# 2. Frontend, in a second terminal
cd web
npm install
npm run dev                   # http://localhost:5173, calls the API through a proxy
```

Open http://localhost:5173 and choose **Try it with sample learners**, or create your own account.

`php bin/seed.php` can be run again at any time. It resets the demo account to the three sample learners (Paolo, Andrea and Jun) with goals, supports, progress checks and a team already filled in. It never touches other teachers' accounts.

To serve everything from PHP alone, build the frontend into `api/public`:

```bash
cd web && npm run build
cd ../api && composer serve   # the app and the API on http://127.0.0.1:8000
```

### Tests

```bash
cd api && composer test       # PHPUnit
cd web && npm test            # Vitest
```

The API tests cover sign-in, CSRF, login throttling, validation, the goal bank, goals with steps and progress, supports and the team, the quarterly report and its quarters, the PDF (including that names and notes are escaped before they reach the PDF), and privacy between teachers. The frontend tests cover the API client, date and name helpers, the progress chart, the rating picker, the goal bank, the goals, supports, progress and team parts of the learner page, and the quarterly report form. GitHub Actions runs both, and builds the frontend, on every push and pull request.

### Deploying on Apache

Point the site's document root at `api/public`. The `.htaccess` there sends `/api/...` to `index.php` and every other path to the Vue app. Keep `api/storage` (the SQLite file) outside the document root, which the default layout already does.

### Settings

Set these in `api/.env` or as environment variables.

| Setting | Default | What it does |
| --- | --- | --- |
| `IEP_DB_DSN` | `sqlite:storage/iep-planner.sqlite` | Where the data is kept |
| `IEP_SECURE_COOKIE` | `false` | Send the sign-in cookie over HTTPS only. Turn on when the site uses HTTPS |
| `IEP_ALLOW_REGISTRATION` | `true` | Let new teachers create accounts |
| `IEP_DEMO_LOGIN` | `true` | Show the demo button that signs in to the sample account |

## Privacy

An IEP holds sensitive personal information about a child: their disability, health, school performance and family. In the Philippines this is protected by the **Data Privacy Act of 2012 (Republic Act No. 10173)**.

- **The public demo uses made-up learners only.** Paolo, Andrea and Jun are invented for the demo and are marked as samples in the app and on their printed IEP. Do not type a real child's details into a public demo.
- **Each teacher sees only their own learners.** Every request checks that the learner, goal, step or progress check belongs to the signed-in teacher. Records of other teachers answer as "not found". This is covered by the tests in `api/tests/PrivacyTest.php`.
- **Before using it for real learners,** run it on a server your school controls, turn on HTTPS and set `IEP_SECURE_COOKIE=true`, set `IEP_DEMO_LOGIN=false`, keep regular backups of the database, and follow your school's data privacy officer's guidance on consent from parents or guardians, who may see the records, and how long to keep them.
- **Printed IEPs** carry a footer that marks them as confidential, to be shared only with the IEP team.

This is a personal project.

## License

[MIT](LICENSE)
