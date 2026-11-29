# Family Chronicles MVP

Family Chronicles is an authenticated module for collecting a person's biography one question at a time. It is intentionally implemented inside the existing Laravel application without new services or frontend dependencies.

## Production URL

[https://api.craftchronicles.site/family-chronicles](https://api.craftchronicles.site/family-chronicles)

Unauthenticated users are redirected to the existing `/login` page.

## Implemented scope

- Multiple independent application users through the existing authentication system.
- Multiple people within each user's private family workspace.
- Canonical links between owned profiles with automatically computed inverse
  relationships, duplicate/self-link protection, and a private family graph.
- Family life events with participants, date precision, place, confidence and
  a readable chronology per person.
- Separate testimony/claim records with author, subject, provenance,
  confidence and verification status. Conflicting versions remain separate.
- Existing private uploads can be attached to and detached from life events as
  source evidence without exposing storage paths.
- Extended profile per person: exact birth date, gender, birth place,
  residence, occupation, freeform notes, and named relatives.
- More than 1,000 stable questions across 15 thematic categories, combining
  individually curated prompts with 48 curated longitudinal themes rendered
  consistently across 11 life stages.
- 92 questions in «Родственники и семейные традиции», mixing broad prompts
  with concrete prompts about celebrations, food, hospitality, everyday
  rituals, heirlooms, migration, family roles, and intergenerational change.
- 144 questions about home, household routines, neighbourhood life, workdays,
  leisure, scarcity, comfort, and the ways ordinary life changed over time.
- 108 questions about friendship, love, partnership, conflict, care, distance,
  reconciliation, boundaries, and relationships across different life stages.
- 100 questions about decisive choices, unexpected events, losses, recoveries,
  relocations, changes of identity, and the consequences of turning points.
- Timeless questions and 11 chronological life stages.
- Relationship-aware placeholders such as `{{mother}}` and `{{sibling}}`,
  rendered as phrases such as «мама по имени Тамара» without name inflection.
- Relative-specific filtering activates only after the user explicitly marks
  the relative list complete. Sparse profiles keep every question available.
- Automatic exclusion of stages the person has not yet lived through when a birth year is known.
- Stable question of the day per user, person, and calendar date.
- Story mode with chronological ordering.
- Random mode with category and life-stage filters.
- Explorer mode for open-ended browsing within a selected topic and life stage.
- Interview mode with stable linked follow-up prompts that can be inserted into
  the same autosaved narrative without creating duplicate question records.
- Text answers up to 100,000 characters.
- Browser autosave after a short pause.
- Local browser draft backup for temporary network failures.
- IndexedDB-backed upload queue with stable UUID replay tokens, so a reload or
  temporary network failure can retry without creating duplicate attachments.
- Files above 50 MB use resumable 4 MB chunks. The server reports received
  parts, keeps incomplete sessions for 24 hours, and accepts at most 64 parts
  and 250 MB per file.
- Answered, draft, deferred, and skipped states.
- Private uploads for JPEG, PNG, WebP, MP3, WAV, OGG, WebM, MP4, QuickTime video, and PDF.
- Explicit browser microphone recording with a visible timer and stop control;
  the browser releases the microphone before private upload.
- Per-person archive view across all answer attachments.
- Direct uploads and browser recordings use the validated 50 MB private upload
  path. Larger selected files use the resumable path up to 250 MB.
- Private file download through an authenticated ownership check; uploads are not exposed through a public storage URL.
- SHA-256 checksums are recorded at upload, included in export metadata and
  verified before download; corrupted originals fail closed with HTTP 409.
- Resumable uploads create attachment metadata only after the assembled size,
  SHA-256 and detected MIME type pass validation; repeated completion is safe.
- Progress bar per person.
- Responsive large-type interface intended for older users.
- GEDCOM 5.5.1 UTF-8 and schema-versioned JSON downloads protected by the same
  ownership checks as the biography.
- RU/UK/EN profile locale for stable categories, periods and relationship
  labels. Question text currently falls back explicitly to Russian until
  editorial translations are approved.

## Data model

| Table | Purpose |
| --- | --- |
| `family_people` | People whose biographies are being collected; owned by one application user. |
| `family_relatives` | Named relatives used for question personalization and explicit filtering. |
| `family_relationships` | Canonical links between two owned person profiles, including the inverse relationship. |
| `family_life_events` | Dated or approximate events in the family chronology. |
| `family_life_event_people` | Participants and their roles in an event. |
| `family_claims` | Independent testimony and potentially conflicting versions of a fact. |
| `family_life_event_attachments` | Private evidence files linked to events. |
| `biography_answers` | One current answer/state for a person and stable question key. |
| `biography_attachments` | Private files linked to an answer. |
| `biography_daily_questions` | Stable question-of-the-day selection. |

The question bank lives in `QuestionBank.php` and dedicated question-set classes rather than database rows. Stable keys allow the wording and collection to evolve without copying 1,002 rows for every user.

The family-traditions prompts were designed using oral-history interviewing
principles from the [Smithsonian Folklife and Oral History Interviewing
Guide](https://folklife.si.edu/the-smithsonian-folklife-and-oral-history-interviewing-guide/smithsonian),
the [Library of Congress family-customs interview
materials](https://www.loc.gov/static/classroom-materials/family-customs-past-and-present-exploring-cultural-rituals/documents/interview.pdf),
[StoryCorps](https://cdndotorg.storycorps.org/uploads/TGTL2019-Great-Questions.pdf),
and the [NMAAHC family oral-history
guide](https://nmaahc.si.edu/explore/stories/capturing-your-familys-oral-history).
Application wording is original and adapted for Russian-speaking families
rather than copied from those sources.

## Privacy model

- Every route requires the existing `auth` middleware.
- People, answers, daily questions, and attachments carry the authenticated owner ID.
- Controllers resolve records through the authenticated owner or return `404`.
- Files are stored on Laravel's private `local` disk.
- Download and deletion require an ownership check.
- The client never receives filesystem paths.

This MVP does not yet implement sharing between accounts. That is deliberate: accidental cross-family disclosure is more harmful than missing collaboration.

## Main files

- `app/Modules/FamilyChronicles/web.php`
- `app/Modules/FamilyChronicles/Http/Controllers/FamilyChroniclesController.php`
- `app/Modules/FamilyChronicles/Services/QuestionBank.php`
- `app/Modules/FamilyChronicles/Models/*`
- `app/Modules/FamilyChronicles/Database/Migrations/*`
- `resources/views/family-chronicles/index.blade.php`
- `public/css/family-chronicles.css`
- `public/js/family-chronicles.js`
- `tests/Feature/FamilyChroniclesFeatureTest.php`

## Local use

```bash
docker compose up -d
docker compose exec -T app php artisan migrate
```

Open `http://localhost:8080/family-chronicles` after signing in.

## Automated checks

```bash
php artisan test tests/Feature/FamilyChroniclesFeatureTest.php
npm run test:e2e:family:docker
```

The focused PHP suite verifies authentication, user isolation, stable daily
questions, answer persistence, private uploads/replay, question-bank size,
genealogy, evidence, GEDCOM and localization contracts. The Docker E2E command
creates and removes its own PostgreSQL/Redis/application stack and runs
Playwright + axe on desktop and mobile.

## Known MVP limitations

- Core dynamic metadata supports RU/UK/EN. Full editorial translations of the
  1,002 question texts and follow-ups are explicitly post-MVP; until then they
  use the documented Russian fallback.
- New users can create a private account through the web registration page.
- Browser microphone/camera recording is implemented locally and uses the same
  private upload validation as selected files.
- The local roadmap branch includes a readable family tree, life-event research
  model and PostgreSQL-backed feature coverage.
- No narrative book generation, transcription, notifications, or AI processing yet.
- No account-to-account family sharing or granular per-answer permissions yet.
- No answer version history or bundled-media export yet. Printable biography,
  schema-versioned JSON and GEDCOM are implemented locally.

See `FAMILY_CHRONICLES_COVERAGE.md` for the exact coverage against the long-form specification.
