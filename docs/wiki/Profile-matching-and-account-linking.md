> This page is synced from `docs/wiki` in the repository. Edits made here are overwritten on the next sync; suggest changes through a pull request or in [Discussions (Docs and guides)](https://github.com/APESCIC/MyAPES.Account/discussions/categories/docs-and-guides).

# Profile matching and account linking

**Audience:** staff, volunteers, students and admins  
**Purpose:** how MyAPES Account matches a new Public Account to an existing Profile only client, and how staff link or unlink them (v0.81.0).

## What it is for

Staff sometimes create a **Profile only** client (no sign-in) for someone who later registers for a **Public Account**. Matching brings their tickets, pets, cases and other records onto the signed-in account without inventing a second person.

MyAPES Account never links two signed-in accounts automatically — that would be a merge, which is out of scope.

## Self-registration check

After someone registers, they see **Have you used APES services before?** They can enter:

- date of birth
- postcode
- first line of address

or **Skip**.

- When all three match a Profile only record, MyAPES Account links that profile into the new account and shows a confirmation.
- A partial match goes to the staff review queue. The person sees the same neutral message as when there is no match (so the form cannot be used to fish for other people’s details).
- There are at most **five attempts per hour** per account and per IP. Attempts are logged without the answers they typed.

## Staff review queue

Staff with `staff.clients.manage` (or admins with `admin.public-profiles.manage`) open:

- **Clients → Match suggestions**, or
- **Admin → Public Profiles → Match suggestions**

Each suggestion shows the account and profile side by side. **Approve** links them (with an audit entry). **Reject** (with a reason) stops that pair being suggested again.

## Manual link and unlink

On **Account Management** for a Profile only client or a Public Account:

1. Choose **Link profile to account**.
2. Pick the other party and review field differences.
3. Confirm with a reason.

Account values win where both sides have data; blank account fields can take profile values. Owned records (tickets, pets, cases, consultations, recruitment applications) move in one transaction. The profile-only record is suspended and marked as linked into the account.

Within **30 days**, staff can **Unlink** with a reason. That restores the profile-only record and moves the recorded items back. The account holder gets an email on every link and unlink, and a security-activity entry on their account.

## Related

- [[Staff, volunteers and students guide|Guide-Staff-volunteers-and-students]]
- [[Admins guide|Guide-Admins]]
- [[Security]] (DPIA note for this processing)
- In-app: **Help → Staff guide** / **Admin guide**
