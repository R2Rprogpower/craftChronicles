# Family Chronicles access-control model

## Default privacy

Every person profile is private by default. A profile becomes readable by other
people only when its owner selects a family workspace and explicitly changes
the profile visibility to `workspace`. Workspace membership alone never exposes
an existing private profile.

Files, answers, relationships, events and claims inherit access from their
person profile. API responses filter both endpoints of relationships and every
participant of an event, preventing an accessible record from leaking the name
of an inaccessible person.

## Roles

| Role | Read shared profiles | Edit profiles and answers | Add research | Manage members |
| --- | --- | --- | --- | --- |
| Owner | Yes | Yes | Yes | Yes |
| Admin | Yes | Yes | Yes | Yes |
| Contributor | Yes | Yes | Yes | No |
| Researcher | Yes | No | Yes | No |
| Viewer | Yes | No | No | No |

The owner membership cannot be demoted or deleted through the member API.
Ownership transfer is intentionally deferred until it has a dedicated,
auditable flow.

## Invitations

- The database stores only a SHA-256 hash of the random invitation token.
- An invitation is bound to a normalized email address.
- It expires after seven days and can be accepted once.
- Acceptance requires an authenticated account with the invited email.
- The plaintext token appears only in the generated acceptance URL.

## Compatibility

Existing records retain their creator in `user_id`. Shared collaborators do not
take ownership when editing. New personal accounts receive an owner workspace;
existing accounts with Family Chronicles data are backfilled during migration.

## Verification

The feature specifications are in `tests/Feature/FamilyWorkspaceFeatureTest.php`.
They pass in the isolated PostgreSQL suite together with the complete project
regression. PHPStan, Pint and the authenticated desktop/mobile Playwright + axe
smoke also pass.
