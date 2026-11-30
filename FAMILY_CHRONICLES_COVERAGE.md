# Family Chronicles coverage matrix

This file records the verified scope of the deployed Family Chronicles MVP.
The detailed delivery queue and verification snapshot live in
[`docs/family-chronicles/product-roadmap.md`](docs/family-chronicles/product-roadmap.md).

| Area | Status | Evidence / boundary |
| --- | --- | --- |
| Craft Chronicles integration | Complete | Isolated authenticated module at `/family-chronicles`; no separate runtime service. |
| Authentication and owner isolation | Complete | Every route requires authentication; private owner lookups fail closed. |
| Family workspaces and sharing | Complete | Owner/Admin/Contributor/Researcher/Viewer roles, explicit per-profile sharing and expiring one-time invitations. |
| Person registry | Complete | Structured and alternative names, life dates/places, languages, citizenship and optional volunteered details. |
| Genealogy graph | Complete | Canonical bidirectional relationships, inverse types, duplicate/self/cross-owner rejection and accessible graph output. |
| Events, testimony and evidence | Complete | Participants, date precision, places/coordinates, provenance, confidence, conflicting claims and private source files. |
| Question bank | MVP complete | 1,002 stable Russian questions and follow-ups across 15 categories and 11 life stages. |
| Question modes | Complete | Daily, story, random, explorer and interview modes with age/category/period/relative filtering. |
| Answers and recovery | Complete | Long text, autosave, browser draft recovery and answered/draft/deferred/skipped states. |
| Private media | Complete | Photos, audio, video and PDF; explicit browser recording; authenticated download and deletion. |
| Resumable upload | Complete | 4 MB chunks for files above 50 MB, 250 MB/64-part limits, IndexedDB recovery, progress, 24-hour sessions and verified idempotent completion. |
| Manual transcripts | Complete | Transcript text, language and none/draft/reviewed state remain separate from immutable original media. |
| Medical history | Complete | Dedicated sensitive records with stricter workspace roles and privacy tests. |
| Family Discovery | Complete | Incomplete/unlinked profiles, repeated places, disputed claims and privacy-filtered medical patterns without diagnostic claims. |
| Geographic overview | Complete | Local schematic SVG and accessible place list; no external geocoding or map-tile disclosure. |
| Biography and portable exports | Complete | Printable biography, schema-versioned JSON, GEDCOM 5.5.1 and integrity-checked offline ZIP with original media. |
| Accessibility | MVP complete | Large type, skip link, keyboard flow, landmarks, labels, live status and desktop/mobile axe coverage. A final human speech-output pass with NVDA/VoiceOver remains operational QA. |
| Localization | Foundation complete | RU/UK/EN metadata and profile locale; all 1,002 question texts currently use an explicit Russian fallback. Editorial UK/EN translations are post-MVP. |
| Automated verification | Complete for MVP | 130 tests / 2,659 assertions, 29 Family/workspace scenarios, PostgreSQL migrations, PHPStan, Pint, build, audits and four Playwright + axe scenarios passed for release `fa7b7f0c`. |
| CI/CD and production | Complete for MVP | GitHub Actions and blue-green deploy succeeded; production health and guest redirect were verified. |

## Post-MVP / operational follow-up

1. Complete editorial Ukrainian and English translations of all question texts
   and follow-ups.
2. Decide whether consent-based automatic transcription has an acceptable
   private processing boundary. Manual reviewed transcripts already exist.
3. Perform a human NVDA/VoiceOver speech-output pass on real hardware and a
   documented backup/restore drill.
4. Optional product work: answer history, notifications, GEDCOM import,
   narrative book generation and finer per-answer permissions.
