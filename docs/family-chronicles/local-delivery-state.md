# Family Chronicles local delivery state

Date: 2026-11-29

This file records the exact local state. None of the work described here has
been committed, pushed, migrated in production, or deployed.

## Archived product source

- `shared-chat-source.json`: immutable public-share API response.
- `shared-chat-transcript.md`: readable conversation and original product brief.
- `product-roadmap.md`: reconciled implementation roadmap.

## Implemented locally

### Genealogy

- Canonical one-row relationship between two profiles owned by the same user.
- Inverse labels derived from perspective and gender where available.
- Self-link, duplicate-pair and cross-account rejection.
- Existing lightweight named-relative hints remain supported.
- Private graph endpoint and accessible list-based family-tree presentation.
- Relationship data feeds question placeholders and relative-aware filtering.

### Family research

- Life events with type, exact/approximate date, year, place, description,
  confidence, multiple participants and participant roles.
- Separate claims/testimonies with subject, optional author, optional event,
  source type/reference, confidence and verification status.
- Contradictory claims are separate rows; later versions do not overwrite older
  testimony.
- Existing private answer attachments can be linked as event evidence.
- All endpoints enforce authenticated ownership and return `404` for foreign
  resources.

### Questionnaire and capture

- 1,002 unique stable questions, including 48 longitudinal themes across 11
  life stages; the original 584 keys remain unchanged.
- Three stable category-aware follow-up prompts per question.
- Daily, Story, Random, Explorer and Interview modes.
- Explicit in-browser audio/video recording with visible state, device release
  before upload, and navigation lock while recording.
- Per-person private media archive with editable caption/source notes.
- Search across event titles, places, descriptions, participants, testimony and
  source references, including a dedicated medical-event type.
- Private printable biography and schema-versioned JSON data export; no server
  filesystem paths are exposed.
- GEDCOM 5.5.1 UTF-8 export for the selected person's privately owned connected
  family component, including parent/child/spouse families and custom labels
  for other relationship types.
- Recoverable browser uploads persisted in IndexedDB before transfer and
  deduplicated server-side through stable per-upload UUID tokens.
- RU/UK/EN profile locale with translated stable metadata and an explicit
  Russian fallback marker for question texts awaiting editorial translation.

## Verification

- The complete project suite passes in the isolated Docker/PostgreSQL test
  environment: 130 tests / 2,659 assertions.
- All 29 Family Chronicles and workspace feature scenarios pass, including
  migrations, sharing/privacy, chunked upload recovery, medical history,
  discovery, archive integrity, GEDCOM and localization fallback contracts.
- Four Playwright scenarios pass in the official browser image for desktop and
  mobile: registration, profile creation, answer/upload, JSON/GEDCOM downloads,
  keyboard landmarks and axe WCAG A/AA automation.
- PHPStan passes for the complete Family Chronicles module.
- PHP syntax, JavaScript syntax, Blade compilation, route discovery and
  whitespace checks pass.
- `composer audit` and `npm audit` report no known security advisories after
  locally updating the PHP and frontend lockfiles.

## Release gate

Before commit/deploy, review both dependency lock updates and manually verify
the real camera/microphone permission flow on hardware. Production deployment
remains explicitly out of scope for this local roadmap session.
