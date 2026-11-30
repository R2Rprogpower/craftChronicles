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
| 1. Foundation | Auth, person registry, private ownership, family workspaces | Complete | Auth, expanded person registry, explicit profile sharing, family workspaces, expiring invitations and Owner/Admin/Contributor/Researcher/Viewer roles pass the isolated PostgreSQL regression suite. |
| 2. Genealogy & knowledge model | Linked relationships, tree, events, testimony, sources, contradictions | MVP complete | Bidirectional owned relationships, graph, life events, testimony, provenance, confidence and evidence links are deployed and pass PostgreSQL-backed feature tests. |
| 3. Questionnaire | Categories, chronology, templates, localization, modes | MVP complete | 1,002 stable Russian questions, linked follow-ups and five modes exist. Profile locale and translated RU/UK/EN metadata are implemented with an explicit Russian question fallback; full editorial Ukrainian/English question translations are post-MVP. |
| 4. Multimedia | Text, autosave, recording, uploads, archive | MVP complete | Text autosave, private uploads, audio/video recording, archive browsing, captions, human-reviewed transcripts and IndexedDB-backed resumable uploads up to 250 MB pass feature and browser coverage. Optional consent-based automatic transcription remains post-MVP. |
| 5. Family research | Relative cards, medical history, timeline, relationship history, discovery | MVP complete | Owned/shared profiles, general and medical history, sourced testimony, search, deterministic Family Discovery signals and a privacy-preserving coordinate overview pass privacy and regression coverage. External geocoding and third-party map tiles are intentionally excluded. |
| 6. Biography & export | Biography views, archive export, GEDCOM, narrative packages | MVP complete | Private printable biography, schema-versioned JSON, connected-component GEDCOM 5.5.1 and a self-contained ZIP with verified original media pass PostgreSQL and browser coverage. Generated editorial narrative packages remain optional. |
| 7. UX & accessibility | Responsive UI, accessibility, localization, simplified flows | Partial | Responsive large-type UI, skip navigation, visible focus, pressed states, focused live status, reduced motion and desktop/mobile screen-reader-oriented contract + axe checks exist. A human NVDA/VoiceOver speech-output pass and full editorial localization remain. |
| 8. Verification | Automated/E2E/security/UX/regression/backup-restore | Partial | Full unit/feature suites, PostgreSQL migrations, PHPStan, Pint, Composer/npm audits and repeatable desktop/mobile Playwright + axe tests pass locally. Verified restore drills remain. |
| 9. Delivery | CI/CD, deployment, guides, handover, final report | MVP complete | Release `fa7b7f0c` passed GitHub Actions and blue-green deployment; production health and guest access boundaries were verified. Post-MVP operational drills remain documented follow-up. |

## Iteration queue

Work is performed locally and in order. Each iteration must include migrations,
authorization checks, regression tests and a documentation update.

### G1.1 — Family workspaces and delegated access

- [x] Preserve all existing profiles as private during migration.
- [x] Add family workspaces with one immutable owner membership.
- [x] Add Owner, Admin, Contributor, Researcher and Viewer permission levels.
- [x] Add email-bound, one-time invitations with hashed tokens and seven-day expiry.
- [x] Optionally bind an invitation to one unclaimed Person card during activation.
- [x] Require an explicit per-profile switch before workspace members can read it.
- [x] Prevent relationship/event payloads from indirectly exposing inaccessible people.
- [x] Add a workspace/member/invitation interface and a safe invitation acceptance page.
- [x] Write feature specifications for role boundaries, invitation replay and explicit sharing.
- [x] Run the workspace feature specifications and the complete PostgreSQL regression suite.

### G1.2 — Expanded person registry

- [x] Preserve the existing display name for backward compatibility.
- [x] Add structured first, middle, last and maiden names.
- [x] Add previous names, aliases, nicknames and alternative spellings.
- [x] Add death date/year, death place and burial place.
- [x] Add languages and citizenship as optional volunteered data.
- [x] Include the expanded fields in portable biography export.
- [x] Run migration and export regression tests.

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
- [ ] Post-MVP: complete editorial Ukrainian and English translations of all 1,002 question texts and follow-ups.

### G4 — Capture and archive

- [x] Record audio in the browser with explicit start/stop control and private upload.
- [x] Add in-browser video recording with the same explicit permission and stop flow.
- [x] Make interrupted uploads recoverable with IndexedDB and idempotent UUID tokens.
- [x] Add private archive browsing per person.
- [x] Add editable captions/source notes in the private archive.

### G4.2 — Resumable large uploads

- [x] Keep the direct private upload path for files up to 50 MB.
- [x] Split larger files into 4 MB browser chunks, up to 250 MB and 64 parts.
- [x] Persist the original browser file and stable UUID in IndexedDB before transfer.
- [x] Resume from the server's received-part list after reload or connection loss.
- [x] Show per-file part count and percentage while a large upload is running.
- [x] Expire incomplete server sessions after 24 hours and refresh the TTL on each part.
- [x] Assemble into private storage, then verify final size, SHA-256 and detected MIME type.
- [x] Create attachment metadata only after successful verification and make completion idempotent.
- [x] Write a feature specification for out-of-order parts, resume and repeated completion.
- [x] Run the chunked-upload feature specification and full PostgreSQL regression suite.

### G5–G9 — Research, export, accessibility and release

Proceed through the remaining phase table only after the graph and evidence
model are stable. GEDCOM export and browser/accessibility automation are now
covered. AI processing, transcription and book generation remain
optional and must never expose private family material without explicit consent.

### G5.1 — Sensitive family medical history

- [x] Store medical records separately from the general family timeline.
- [x] Support conditions, allergies, medication, procedures, inherited traits and cause of death.
- [x] Preserve source, year, status and confidence without inventing certainty.
- [x] Keep private records visible only to the profile owner.
- [x] Restrict shared medical records to Owner/Admin/Researcher roles.
- [x] Add a dedicated interface that disappears entirely for unauthorized members.
- [x] Write role-boundary feature specifications.
- [x] Run the medical and workspace feature specifications and full regression suite.

### G5.2 — Family Discovery signals

- [x] Identify incomplete person cards without inventing missing facts.
- [x] Identify unlinked profiles and frequently mentioned event places.
- [x] Surface disputed claims with their person and topic.
- [x] Show repeated medical titles only to members allowed to see every contributing record.
- [x] Add an explicit disclaimer that patterns are not diagnoses or proof of heredity.
- [x] Keep all aggregation within the viewer's accessible family graph.
- [x] Write a cross-owner privacy feature specification.
- [x] Run discovery privacy and full regression tests.

### G6.1 — Portable family archive

- [x] Export an offline HTML biography, structured JSON and GEDCOM in one ZIP.
- [x] Include only original media referenced by the selected biography and its events.
- [x] Add a manifest with file sizes, media types and SHA-256 checksums.
- [x] Refuse a partial export when an original is missing or fails integrity verification.
- [x] Exclude sensitive medical records from the portable archive by default.
- [x] Restrict JSON, GEDCOM and ZIP downloads to the profile owner even when read access is shared.
- [x] Add an archive download action to the profile interface.
- [x] Write a feature specification for archive contents, checksums and cross-account denial.
- [x] Run the archive specification and full PostgreSQL regression suite.

### G5.3 — Private geographic overview

- [x] Add optional latitude/longitude to sourced family events.
- [x] Validate coordinates as an inseparable pair within geographic bounds.
- [x] Render a local schematic SVG overview and an equivalent accessible place list.
- [x] Include coordinates in biography and portable JSON exports.
- [x] Avoid external geocoding, map tiles and address disclosure to third parties.
- [x] Write feature coverage for coordinate privacy, paired validation and API output.
- [x] Run PostgreSQL/browser coverage for coordinate entry and map rendering.

### G4.1 — Human-reviewed transcripts

- [x] Store a long-form transcript separately from the original audio/video file.
- [x] Preserve transcript language and explicit none/draft/reviewed status.
- [x] Allow manual correction from the private media archive.
- [x] Include transcripts in biography JSON and portable ZIP exports.
- [x] Keep the immutable original and its SHA-256 independent from transcript edits.
- [x] Write an API/export feature specification.
- [x] Run transcript migration, API, export and browser regression coverage.
- [ ] Consider automatic transcription only with explicit consent and a documented private processing boundary.

## Current definition of the next stable checkpoint

The deployed MVP checkpoint spans G1 through the first usable increments of G8.
The complete project suite and all new migrations pass on PostgreSQL. A
repeatable authenticated browser smoke covers profile creation,
answering, private upload, portable exports, keyboard landmarks and automated
WCAG checks on desktop and mobile. Camera/microphone recording and spoken
screen-reader output still need one manual pass on real hardware; a verified
backup/restore drill remains operational follow-up.

## Local verification snapshot — 2026-11-29

- Complete project suite: 130 tests / 2,659 assertions passing on PostgreSQL.
- Family Chronicles and workspace suites include 29 scenarios covering genealogy,
  sharing/privacy, medical history, discovery, resumable uploads, archive export,
  transcripts, coordinates, GEDCOM and localization contracts.
- Playwright: 4 desktop/mobile scenarios passing, including private upload,
  JSON/GEDCOM downloads, keyboard navigation and axe WCAG A/AA checks.
- Screen-reader-oriented contracts cover landmarks, heading structure, skip
  navigation, named controls, pressed state, progress values and focused live
  regions. The remaining human speech-output pass is documented in
  `docs/family-chronicles/accessibility-review.md`.
- PHPStan for `app/Modules/FamilyChronicles`: passing with no errors.
- PHP and JavaScript syntax checks: passing.
- Production frontend build: passing (upstream Sass deprecation warnings remain).
- `git diff --check`: passing.
- `composer audit` and `npm audit`: no known security vulnerability advisories
  after the local lock updates.
- Docker/PostgreSQL migration and feature-test gate: passing.

## Accessibility and documentation follow-up — 2026-11-30

- Reconciled the coverage matrix, MVP guide, deployment guide and this roadmap
  with the deployed workspace, medical, Discovery, transcript, map and archive scope.
- Replaced an incomplete ARIA tab pattern with native pressed profile buttons.
- Narrowed live announcements from the full question card to atomic question,
  answer, save and recording statuses.
- Added browser contracts for landmarks, heading structure, skip focus, profile
  selection, mode state, labelled answer input, progress semantics and live regions.
- Complete PostgreSQL suite: 130 tests / 2,659 assertions passing.
- Playwright + axe: 4/4 desktop/mobile scenarios passing.
- Human NVDA/VoiceOver speech-output and real-device media-permission passes
  remain explicitly manual; see `accessibility-review.md`.
