# Live chat plugin

The **Live chat** plugin (`apes-cic:live-chat`) adds an embeddable chat widget for allowed APES websites and a staff console in MyAPES Account. It needs the Knowledge base and Tickets plugins.

## Permissions

| Permission | Who | Purpose |
| --- | --- | --- |
| `apes-cic.live-chat.manage` | Administrators | Admin → Live chat (settings, saved replies, widget code) |
| `apes-cic.live-chat.answer` | Staff-side roles | Staff console at `/live-chat` |

## Settings

Admin → Live chat covers:

- Whether the widget is shown
- Welcome and offline messages
- Opening hours in Europe/London (Monday to Friday 09:00–17:00 by default)
- Whether guests are asked for a name and email
- Allowed websites (https origins, one per line)
- How many months transcripts are kept (12 by default)
- Saved replies
- The script tag to paste on each allowed website

Turning the plugin off hides the widget and the staff console. Turning the widget off in settings hides the widget and keeps transcripts.

## Widget

The website pastes one script tag that loads `/embed/chat/loader.js`. The launcher opens an iframe at `/embed/chat` on MyAPES Account. The widget works only on allowed websites and shows the offline message outside opening hours.

Before a chat starts, the widget can suggest up to three published knowledge base articles. Guests give the name and email required in settings. A signed-in public account is recognised from the MyAPES Account session. Messages travel by polling about every two seconds. The widget links to the privacy notice.

## Staff console

Staff with the answer permission open **Live chat**. Queues are **Waiting**, **Mine** and **All**. From a chat they can reply, add an internal note, assign the chat, insert a published article, turn the chat into an APES CIC ticket, email the transcript to the visitor, and close the chat. Mark yourself online to receive waiting-chat alerts.

## Privacy and retention

Chat transcripts, visitor name and email, the source website, and a signed-in account when present are stored so staff can answer. Widget posts are rate limited and include a hidden spam check. Application logs record that a chat event happened; they do not store message text, passwords or chat tokens. `live-chat:prune-transcripts` runs daily and deletes transcripts older than the retention setting.

## Local development

With the plugin enabled on Herd demo data, open Admin → Live chat as an administrator, try [https://myapes-account.test/embed/chat](https://myapes-account.test/embed/chat), and answer from [https://myapes-account.test/live-chat](https://myapes-account.test/live-chat) as staff.
