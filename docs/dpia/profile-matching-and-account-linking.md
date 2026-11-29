# DPIA note — Profile matching and account linking (v0.81.0)

**Owner:** Bambie Murphy (APES CIC)  
**Processing:** Matching a newly registered Public Account to an existing Profile only client using date of birth, postcode and first line of address; staff review of partial matches; manual link/unlink; moving client records onto the account.

## Necessity and proportionality

Staff often hold Profile only records for people who later create a MyAPES Account. Linking those records avoids duplicate people and lost history. Matching is limited to Profile only records (never another signed-in account). Auto-link requires all three of DOB, postcode and address line 1. Weaker overlaps need a human decision. Account holders are told by email when a link or unlink happens.

## Data used

| Data | Role |
| --- | --- |
| Date of birth, postcode, address line 1 | Exact-match keys at registration |
| Name, email, mobile | Scoring and staff comparison only |
| Tickets, pets, cases, consultations, recruitment applications | Moved on link; restored on unlink within 30 days |
| Match attempts | Outcome and hashed IP only — answers are not stored |
| Link snapshot | Profile fields and moved record ids for unlink |

## Risks and mitigations

| Risk | Mitigation |
| --- | --- |
| Enumeration of whether a person is known to APES | Identical responses for no match, partial match and rate limit; answers never logged |
| Brute-force guessing | Five attempts per hour per account and per IP |
| Wrong automatic link | Exact triple only; partials need staff approval with reason |
| Linking two accounts | Refused in the link engine (merge is out of scope) |
| Accidental link | Unlink within 30 days with audited reason; email to the account holder |
| Staff overreach | Requires `staff.clients.manage` / `admin.public-profiles.manage`; audit events `profile.linked` / `profile.unlinked` |

## Retention

Open suggestions stay until approved or rejected. Rejected pairs are kept so they are not suggested again. Link snapshots support unlink for 30 days; after that unlink is refused. Match attempts retain outcome and hashed IP only.

## Cross-app matching

Out of scope. Matching is only within MyAPES Account.

## Sign-off

Decided with the v0.81.0 plan (Bambie Murphy, 17 Nov 2026). Review if matching fields or auto-link rules change.
