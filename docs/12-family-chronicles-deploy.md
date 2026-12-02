# Family Chronicles deployment and handover

## Deployment path

The module uses the repository's existing GitHub Actions blue-green deployment. A push to `main` runs formatting, PHPStan, unit tests, feature tests, and then the established VPS deployment.

The deploy script already runs:

```bash
php artisan migrate --force
```

No separate service, queue, cron job, environment variable, frontend build, or database seeder is required for Family Chronicles.

## Post-deployment checklist

1. Open [https://api.craftchronicles.site/family-chronicles](https://api.craftchronicles.site/family-chronicles).
2. Confirm a guest is redirected to `/login`.
3. Sign in with a test account.
4. Add a person with a birth year and relationship.
5. Confirm a question of the day appears.
6. Enter text, wait for `Черновик сохранён`, reload, and confirm restoration.
7. Mark an answer complete and confirm progress increases.
8. Switch among daily, story, and random modes.
9. Filter by topic and period.
10. Upload a small image and download it.
11. Upload a file above 50 MB, interrupt it, reload and confirm resumable progress.
12. Add a manual transcript and confirm JSON/ZIP export contains it while the original checksum stays unchanged.
13. Create an unlinked person card with a relationship, generate its one-time
    invitation URL, accept it with another account and verify both the person
    binding and configured role boundary.
14. Verify another account cannot see private people, answers, medical records or Discovery signals.
15. Download the portable ZIP and verify its manifest/checksums before deleting the test data.
16. Complete the human speech-output checklist in
    `docs/family-chronicles/accessibility-review.md` on real hardware.

## Rollback

Application rollback uses the repository's existing blue-green rollback
procedure. Family Chronicles migrations create 15 module tables and add
backward-compatible columns while preserving existing private profiles. Do not
run `migrate:fresh` on production.

If application code is rolled back while the tables remain, they are inert and can safely remain until a later deployment. Dropping the tables would permanently remove biographies and attachments and therefore requires an explicit backup and owner approval.

## Backup and transfer

To transfer the application to another maintainer, provide:

- Repository access.
- Existing deployment documentation in `docs/05-production-deploy.md`.
- This document and `docs/11-family-chronicles.md`.
- Database backup containing every `family_*` and `biography_*` module table,
  including workspace memberships/invitations, medical records and incomplete
  resumable-upload sessions.
- Private storage backup containing `storage/app/private/family-chronicles/` (or the equivalent configured local disk root).

Never copy only the database: attachment metadata without the private files is incomplete. Never expose the private storage directory through a web server alias.

### Restore drill

Run this drill against an isolated target, never the live database:

1. Record the source commit, migration list, database dump checksum and private
   storage archive checksum.
2. Restore the database and `storage/app/private/family-chronicles/` together.
3. Run `php artisan migrate --force` with the restored release.
4. Sign in as the test owner and verify people, relationships, events, answers,
   medical records and workspace roles.
5. Download one original attachment and one portable ZIP; verify their SHA-256
   values and the ZIP manifest.
6. Verify an unrelated account still receives no private records.
7. Record date, restored release, row/file counts and the verification result.

## Manual server checks

If uploads larger than the old defaults fail with HTTP 413 or validation errors, verify that the deployed Nginx configuration includes `client_max_body_size 52M` and PHP-FPM reads `public/.user.ini` (`upload_max_filesize=50M`, `post_max_size=52M`).
