# Knowledge base plugin

The **Knowledge base** plugin (`apes-cic:knowledge-base`) ships help articles for the public **Help centre** at `/help-centre` and gives staff a way to insert published articles into ticket replies.

## Permissions

| Permission | Who | Purpose |
| --- | --- | --- |
| `apes-cic.knowledge-base.manage` | Administrators | Admin → Knowledge base (articles and categories) |
| `apes-cic.knowledge-base.view` | Staff-side roles | Insert article and ticket suggestions |

## Content lifecycle

Articles are **draft**, **published** or **archived**. Only **published** articles appear on `/help-centre`, in search, in suggestions, or when staff insert a link.

Categories group articles and control ordering. Service (`apes-cic`, `shelter-rescue`, `pet-care-clinic`) filters the public help centre when `?service=` is present.

## Anonymous feedback

View and helpful yes/no counts are stored as **daily totals per article** with no user id, IP address or user agent. Each browser visit can record one view and one feedback answer per article (session keys only).

## Local development

With the plugin enabled on Herd demo data, open [https://myapes-account.test/help-centre](https://myapes-account.test/help-centre) and Admin → Knowledge base after signing in as an administrator.