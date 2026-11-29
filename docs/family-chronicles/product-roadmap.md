# Family Chronicles product roadmap

This roadmap reconciles the original long-form product brief with the code that
exists in the repository. It is deliberately status-driven: proposed features
are not described as implemented until code and tests prove them.

## Product principles

Priority order inherited from the original brief:

1. Preserve memories without silent loss.
2. Protect private family data.
3. Keep genealogical relationships correct and explainable.
4. Preserve source media and testimony.
5. Keep the interface usable for older people.
6. Prefer honest partial data over invented certainty.

## Phase status

| Phase | Scope | Status | Evidence / next gate |
| --- | --- | --- | --- |
| 0. Discovery | Repository, infrastructure, baseline, persistent documents | Complete | Source conversation archived in this directory; MVP docs and tests exist. |
| 1. Foundation | Auth, person registry, private ownership, family workspaces | Partial | Auth, registration, owned people and profiles exist. Shared family workspaces and roles remain. |
| 2. Genealogy & knowledge model | Linked relationships, tree, events, testimony, sources, contradictions | Local implementation complete | Bidirectional owned relationships, graph, life events, testimony, provenance, confidence and evidence links are implemented locally and pass PostgreSQL-backed feature tests. |
| 3. Questionnaire | Categories, chronology, templates, localization, modes | Partial | 1,002 stable Russian questions, linked follow-ups and five modes exist. Profile locale and translated RU/UK/EN metadata are implemented with an explicit Russian question fallback; editorial Ukrainian/English question translations remain. |
| 4. Multimedia | Text, autosave, recording, uploads, archive | Partial | Text autosave, private uploads, audio/video recording, archive browsing, captions and IndexedDB-backed idempotent upload recovery exist. Chunked uploads and optional transcription remain. |
| 5. Family research | Relative cards, medical history, timeline, relationship history, discovery | Partial | Owned profiles, medical/general events, relationship history, sourced testimony, timeline ordering and full-text discovery are available locally. Dedicated medical schema and advanced research views remain. |
| 6. Biography & export | Biography views, archive export, GEDCOM, narrative packages | Partial | Private printable biography, schema-versioned JSON and private connected-component GEDCOM 5.5.1 export are implemented locally. Media bundles and generated narrative packages remain. |
| 7. UX & accessibility | Responsive UI, accessibility, localization, simplified flows | Partial | Responsive large-type UI, skip navigation, visible focus, pressed/selected states, live status, reduced motion and automated axe checks exist. Human screen-reader review and full editorial localization remain. |
| 8. Verification | Automated/E2E/security/UX/regression/backup-restore | Partial | Full unit/feature suites, PostgreSQL migrations, PHPStan, Pint, Composer/npm audits and repeatable desktop/mobile Playwright + axe tests pass locally. Verified restore drills remain. |
| 9. Delivery | CI/CD, deployment, guides, handover, final report | Partial | Existing CI/CD and MVP deployment docs exist. Final handover depends on previous phases. |

## Iteration queue

Work is performed locally and in order. Each iteration must include migrations,
authorization checks, regression tests and a documentation update.

### G2.1 — Linked genealogy core

- [x] Link two owned `FamilyPerson` profiles with one canonical relationship.
- [x] Store inverse relationships consistently.
- [x] Reject self-links, cross-owner links and incompatible duplicates.
- [x] Keep unlinked named relatives supported for incomplete research.
- [x] Return graph nodes and edges from an authenticated endpoint.
- [x] Render a simple accessible family-tree view without a new frontend dependency.
- [x] Cover ownership, inverse creation/update/delete and graph output in feature tests.

### G2.2 — Life events and source evidence

- [x] Create person/family life events with date precision, participants and place.
- [x] Attach testimony and existing private media to an event.
- [x] Record source/provenance and confidence separately from a claim.
- [x] Preserve conflicting claims instead of overwriting them.
- [x] Enforce authenticated ownership for people, events, claims and evidence.
- [x] Run the feature suite against PostgreSQL in an isolated Docker environment.

### G3 — Questionnaire depth

- [x] Grow the curated and age-templated bank beyond 1,000 stable questions.
- [x] Add question templates and linked follow-ups without changing existing stable question keys.
- [x] Add Explorer and Interview modes.
- [x] Preserve stable keys while localizing category, period and relationship metadata for RU/UK/EN.
- [ ] Complete editorial Ukrainian and English translations of all 1,002 question texts and follow-ups.

### G4 — Capture and archive

- [x] Record audio in the browser with explicit start/stop control and private upload.
- [x] Add in-browser video recording with the same explicit permission and stop flow.
- [x] Make interrupted uploads recoverable with IndexedDB and idempotent UUID tokens.
- [x] Add private archive browsing per person.
- [x] Add editable captions/source notes in the private archive.

### G5–G9 — Research, export, accessibility and release

Proceed through the remaining phase table only after the graph and evidence
model are stable. GEDCOM export and browser/accessibility automation are now
covered. AI processing, transcription and book generation remain
optional and must never expose private family material without explicit consent.

## Current definition of the next stable checkpoint

The local implementation checkpoint now spans G2 through the first usable
increments of G8. The complete project suite and all new migrations pass on
PostgreSQL. A repeatable authenticated browser smoke covers profile creation,
answering, private upload, portable exports, keyboard landmarks and automated
WCAG checks on desktop and mobile. Before any commit or deployment, the
dependency lock updates still require review and camera/microphone recording
needs one manual permission-flow check on real hardware.

## Local verification snapshot — 2026-11-29

- Complete project suite: 119 tests / 2,576 assertions passing on PostgreSQL.
- Family Chronicles feature suite includes 18 scenarios / 160 assertions covering genealogy,
  research, upload replay, GEDCOM and localization contracts.
- Playwright: 4 desktop/mobile scenarios passing, including private upload,
  JSON/GEDCOM downloads, keyboard navigation and axe WCAG A/AA checks.
- PHPStan for `app/Modules/FamilyChronicles`: passing with no errors.
- PHP and JavaScript syntax checks: passing.
- Production frontend build: passing (upstream Sass deprecation warnings remain).
- `git diff --check`: passing.
- `composer audit` and `npm audit`: no known security vulnerability advisories
  after the local lock updates.
- Docker/PostgreSQL migration and feature-test gate: passing.
