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
- The normal UI binds an invitation to an unlinked person card in the selected
  workspace; the card contains the person's display name and relationship to
  the workspace owner.
- It expires after seven days and can be accepted once.
- The person-bound URL is a bearer link: the first authenticated non-member who
  accepts it becomes the linked account for that card. Owners must send it
  privately and never post it to a shared chat.
- Legacy email-bound invitations remain accepted and still require the matching
  normalized account email.
- The plaintext token appears only in the generated acceptance URL.

## Compatibility

Existing records retain their creator in `user_id`. Shared collaborators do not
take ownership when editing. New personal accounts receive an owner workspace
and a workspace-visible self profile marked `Я`. Existing owners receive that
profile lazily when they open Family Chronicles. A user may be linked to one
person card per workspace, allowing the same account to be «Я» in its own
workspace and a relative in another one.

## Verification

The feature specifications are in `tests/Feature/FamilyWorkspaceFeatureTest.php`.
They pass in the isolated PostgreSQL suite together with the complete project
regression. PHPStan, Pint and the authenticated desktop/mobile Playwright + axe
smoke also pass.
