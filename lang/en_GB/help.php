<?php

/**
 * Help guides (#464, #490): the public guide lives in public.php; this file
 * holds the staff and admin guides and the links between them.
 */
return [
    'nav' => [
        'staff_guide' => 'Staff guide',
        'admin_guide' => 'Admin guide',
    ],

    'keywords' => [
        'staff_guide' => ['help', 'guide', 'staff', 'volunteer', 'student', 'how to'],
    ],

    'public_guide' => [
        'staff_link_intro' => 'Staff, volunteers and students:',
        'staff_link' => 'read the staff guide',
    ],

    'appearance' => [
        'heading' => 'Appearance and themes',
        'intro' => 'MyAPES Account has two visual styles — Glassy (the default soft glass look) and Jungle — each in light or dark colour mode. The same friendly critter illustrations appear in both styles.',
        'persist_signed_in' => 'When you are signed in, your choices are saved to your account and follow you on other devices.',
        'persist_guest' => 'When you are not signed in, the site default theme is used. Old theme values left in this browser are cleared and are not copied into your account when you sign in.',
        'user_menu' => 'Open your avatar in the top app bar and use the Theme controls at the bottom of the menu.',
        'profile' => 'Signed in? Open Account and scroll to Appearance for the same controls with more space.',
        'guest_footer' => 'Signed-out pages do not show a theme control. Sign in to change Style, Colour mode or Calm mode from the user menu or Account.',
        'glassy' => 'Glassy uses frosted cards, teal links and soft gradient washes.',
        'jungle' => 'Jungle adds leafy corners and jungle colour while keeping the same layout.',
        'calm' => 'Calm mode hides decorative critters in the menu and footer and turns off Jungle leaf decorations for a quieter screen. Help tips on pages may still show a critter where it explains the page.',
    ],

    'account_settings' => [
        'heading' => 'Account settings',
        'intro' => 'Your own account covers My data, Profile, Security, My requests, Consents, Download and erasure, and Privacy. Open My data from your avatar in the app bar, or choose Your account from Search (Ctrl K).',
        'screenshots' => 'Design captures named ui-review-profile-*.png in docs/design-qa/ show the old single profile screen. The live app uses the account pages below.',
        'account' => 'My data: sign-in email, username (public accounts), a summary of sign-in methods, and Appearance (skin, light or dark, calm mode).',
        'profile' => 'Profile: personal and contact details, photo, and staff workplace details for directory-backed staff.',
        'security' => 'Security: password, passkeys, authenticator app, telephone verification PIN, signed-in devices, and recent security activity.',
        'requests' => 'My requests: your tickets and applications, with their state and a link to the record.',
        'consents' => 'Consents: contact preferences and optional email you can change, with the date they were confirmed, plus form consents you cannot change here.',
        'download' => 'Download and erasure: download a copy of your data, see when you last downloaded it, and see whether a deletion request is open.',
        'privacy' => 'Privacy: push and email notification types, and a cookies summary. Contact preferences are on Consents. Download and deletion requests are on Download and erasure.',
        'legacy' => 'Old /profile links and bookmarks redirect to the matching tab.',
    ],

    'staff' => [
        'title' => 'Staff guide',
        'eyebrow' => 'Staff guide',
        'intro' => 'How to use MyAPES Account day to day, for staff, volunteers and students.',
        'public_guide_link' => 'Public guide',
        'areas' => [
            'heading' => 'The areas you may see',
            'public' => 'Public: pages anyone can open without signing in, such as Help, the change log and the legal notices.',
            'staff' => 'Staff: your dashboard, profile and the services and tools your team can use.',
            'admin' => 'Admin: people, access, organisation settings, emails and maintenance. Only administrators see it, and they switch with the Staff | Admin control at the top of the menu.',
        ],
        'dashboard' => [
            'heading' => 'Your workbench',
            'body' => 'After you sign in you land on your workbench (also linked from My Account → Staff tools and each organisation Staff menu). It lists tickets, cases, consultations and applications assigned to you that you can open. Volunteers and students never see delete actions. Empty queues show a clear “all caught up” message.',
        ],
        'services' => [
            'heading' => 'Services and tools',
            'body' => 'On a large screen the top bar lists APES CIC, APES Shelter and Rescue, APES Pet Care and My Account. On a phone, those four menus are bottom tabs with a sheet for each menu’s groups. On a tablet, they sit in a collapsible icon rail. Inside each organisation menu, For you is for your own records; Staff tools appear when your role allows them. Shared staff tools and Admin live under My Account.',
            'missing' => 'If a tool you need is missing, ask an administrator to check what your team can use.',
        ],
        'pets' => [
            'heading' => 'Pet records',
            'body' => 'APES Shelter and Rescue and APES Pet Care Clinic share one set of pet records. A pet added in either service shows in both, can have a Pet Care consultation and can be linked to a Shelter case.',
            'access' => 'What you can see and change depends on the service you open the pet from, so your Shelter access applies in Shelter and your Pet Care access applies in Pet Care.',
        ],
        'callers' => [
            'heading' => 'Verifying a caller',
            'body' => 'When someone phones, open Callers from the menu, find their account and ask for the two digits of their phone verification PIN that the page shows. Never ask for the whole PIN.',
            'lock' => 'Three wrong answers lock verification for that account for 15 minutes. Every attempt is recorded.',
            'end' => 'Once the caller is verified you can update their details and add a call log. Press End call when you finish; the verification also ends on its own after 60 minutes.',
        ],
        'clients' => [
            'heading' => 'Clients and the Public Account workspace',
            'body' => 'Open Clients for a directory of Public Accounts and Public Profiles. Tabs filter by All, With account, Profile only and Invited; each row shows a text badge. Open a person for Overview (Person 360 with contact consents, documents and linked organisations, plus PIN check and call log), Account Management, Account Profile Management, Records and Activity. Ctrl K also searches People when you have permission.',
            'pin' => 'When you Add a client you must set a 4–8 digit phone verification PIN. It is shown once after you save — write it down for the caller, then it disappears. The PIN is stored hashed and is never emailed, logged or printed again.',
            'email' => 'Email is optional when creating a client. If you enter an email and tick the set-password option, the person gets a one-time link that expires after 72 hours. That email never includes the PIN or a password.',
            'consent' => 'Tick staff-assisted consent to record that you created the account with the person\'s agreement. The audit log stores who created it and whether the email was sent, without the PIN or password.',
            'guest_tickets' => 'Guest open-a-ticket (v0.82.0) can create invited Public Accounts. If someone uses an email that already has an account, a draft ticket waits up to 7 days for the holder to confirm. Filter Public Accounts by Unclaimed invited (30+ days) for invited accounts that never signed in — tickets stay on the account. Partial profile matches from guest submissions appear in the same match-suggestion review queue as registration matching.',
            'organisations' => 'Staff can create CRM organisations (for example community groups) under Staff → Organisations and link them on a person’s Overview. This is separate from Admin → Organisation modules, which only turns service areas on or off.',
        ],
        'call_logs' => [
            'heading' => 'Call logs',
            'body' => 'Call logs are for staff only and never show to the person they are about. Keep them factual. They are deleted automatically after 24 months.',
        ],
        'editor' => [
            'heading' => 'Writing descriptions',
            'body' => 'Description fields use a text editor with headings, lists and links. Formatting that is not safe is removed when you save, so what you see afterwards is what everyone else sees.',
        ],
        'search' => [
            'heading' => 'Search and quick actions',
            'body' => 'Press Ctrl K (or use Search at the top of the page) to jump to any page you can open, run quick actions, or find People (Public Accounts and Public Profiles) when you have staff.clients.search.',
        ],
        'account' => [
            'heading' => 'Your account',
            'body' => 'Staff Accounts sign in through Staff Login with their APES Cloudron account. Open My data from your avatar for My data, Profile, Security, My requests, Consents, Download and erasure, and Privacy (notifications and cookies).',
        ],
        'support' => [
            'heading' => 'When something goes wrong',
            'body' => 'If the software looks broken, use Report a problem from the Display and help menu. For anything about a person or a record, follow your service procedure first.',
        ],
        'live_chat' => [
            'heading' => 'Live chat',
            'body' => 'Staff with the answer permission open Live chat from the staff menu. Waiting, Mine and All list the chats. Reply, add an internal note, assign the chat to yourself, insert a published knowledge base article, turn the chat into a ticket, or email the transcript to the visitor. Mark yourself online so waiting-chat alerts reach you.',
        ],
        'forms' => [
            'heading' => 'Managing forms',
            'body' => 'If you hold Manage forms, you can open forms in two places. Forms in the staff menu, or Admin → Forms, is the full list. On Recruitment or Tickets, Manage forms shows only the forms for that plugin. They are the same forms, not a second copy.',
            'extensions' => 'Recruitment and Tickets each include a forms extension (a form-set Extension). Use it for that plugin’s forms, such as a volunteer application or a guest ticket form on another APES website. External booking stays on the full Forms list. Public registration is not listed there. They are not part of a plugin.',
            'host' => 'Pause applies to one form. It hides that form and keeps its websites and wording. Turning the plugin off hides every form that belongs to it, and those addresses then show a page not found. That is not the same as pausing a form.',
            'embed' => 'Open the form and choose Embedding. List each website that may show the form under Allowed websites. One https address per line, with no wildcards or paths. Save embedding. You can pause embedding later: the form hides on every website, and the websites and the code stay as they are.',
            'steps' => 'Give the embed code to the person who edits the website. They paste it on the page. Before it goes live, open Live preview on the Embedding tab and check the form together. Nothing typed in that preview is saved or sent. If their page stays blank, add their website address and save again.',
            'limits' => 'You can change the copy’s name, wording, privacy text and the spam checks that are not kept for administrators. Deleting a copy, rotating the embed key and the reCAPTCHA score stay with an administrator. Rotating the key means every website must paste the new code.',
            'ask' => 'If you need to change a form but do not see Forms, ask an administrator to grant Manage forms on your job role.',
        ],
    ],

    'admin' => [
        'title' => 'Admin guide',
        'eyebrow' => 'Admin guide',
        'intro' => 'Where to find the Admin area tools and what to check first. You only see the parts your access allows. Technical topics (plugins, modules, directory sync, OIDC, API, webhooks and the access matrix) live here rather than in the Staff guide.',
        'overview' => [
            'heading' => 'Control centre',
            'body' => 'Control centre shows account, service and plugin numbers at a glance, plus health for mail, sign-in and packages. Switch to it with the Staff | Admin control at the top of the menu.',
            'alerts' => 'The Plugin alerts count only includes plugins that need action, such as one whose code is not in this release. Plugin notes list states that need nothing doing. Each row says why and links to the fix in Plugins.',
        ],
        'people' => [
            'heading' => 'People',
            'body' => 'Public Accounts lists signed-in public accounts. Public Profiles lists profile-only people (no login yet). Staff Accounts lists staff-side accounts. Open a person to check their profile and roles.',
        ],
        'security' => [
            'heading' => 'Security',
            'body' => 'Security Overview shows two-factor, passkey, suspension and recent security event counts. The audit log lets you filter and export security events (secrets are never shown).',
            'access' => 'Access holds groups, roles and permissions. Give access to a group rather than one person, so that everyone doing the same job sees the same things. The access matrix and directory / OIDC group mappings are managed here.',
            'keys' => 'Keys and secrets is where operators enter live secrets such as the communications mailbox password. Changing a key may clear related subscriptions. Sign-in policy sets temporary-password lifetime, telephone PIN length bounds and whether staff must use two-factor authentication.',
            'headers' => 'The app also sends security headers and enforces a Content Security Policy, so the browser blocks scripts and frames from sites the app does not trust. Every blocked item is logged.',
        ],
        'modules' => [
            'heading' => 'Modules, plugins, catalogue and versions',
            'body' => 'Modules are the services (APES CIC, APES Shelter and Rescue, APES Pet Care Clinic). Plugins add features to a module. Turning a plugin off hides it without deleting its records. The Catalogue lists Core, Modules, Plugins, Extensions and Add-ons. An Add-on is an installable integration (for example TinyMCE), not a Plugin. Recruitment and Tickets each ship a form-set Extension for their forms. The Forms section below explains the hub, pause, and turning a plugin off.',
            'versions' => 'Versions shows the installed version of each module and plugin and its history of changes.',
        ],
        'communication' => [
            'heading' => 'Communication',
            'body' => 'Email Templates lists every message the app sends. You can change the subject and body, use the merge fields shown on the page, preview the result and reset to the standard text at any time.',
            'import' => 'Email import shows the reply mailbox connection, its step-by-step test, import status and readiness checklist.',
            'replies' => 'System emails come from a no-reply address. Ticket and case emails include a Log in to reply link, so replies stay in the app.',
        ],
        'system' => [
            'heading' => 'System',
            'body' => 'Settings holds General, Integrations, Push notifications, API clients, Webhooks and API docs. Maintenance stays under System. Forms, including embedding a form on another website, are their own section. API clients and webhooks are also linked from Security for convenience.',
            'maintenance' => 'Maintenance mode blocks public accounts and ordinary staff and pauses queued jobs. Health checks, staff sign-in and the Maintenance page stay available, so you can end it again once you have checked the app.',
        ],
        'lists' => [
            'heading' => 'Managed lists and ticket settings',
            'body' => 'Service areas and case categories are managed lists on each module. You can add, rename, reorder and remove items; removed items stay on existing records and can be restored.',
        ],
        'recruitment' => [
            'heading' => 'Recruitment forms',
            'body' => 'Each role in Recruitment has its own application questions. Add short or long answer questions on the role page and move them into the order applicants should see. The volunteer form belongs to the Recruitment form-set Extension and is also listed on Admin → Forms. Pause one form there. Turning Recruitment off everywhere hides its forms, and their public addresses return not found.',
        ],
        'forms' => [
            'heading' => 'Forms',
            'hub' => 'Admin → Forms is the global hub. Each form has a type: Ticket, Bookings, Recruitment, Custom or System. New form creates a draft in three steps. Default forms are ready-made starting points. Public registration stays at the register page and is not listed. External booking stays a link. Recruitment and Tickets also have their own list. Open the plugin and choose Manage forms, or open the forms extension on that plugin. That list is the same records, limited to the plugin. Open all Forms returns to the hub.',
            'extensions' => 'Recruitment and Tickets ship a form-set Extension. The extension adds that plugin’s forms to the shared hub. Volunteer questions stay on the role. Create, publish and pause the volunteer form from the plugin forms list or from Admin → Forms. Ticket embed copies are managed the same way.',
            'host' => 'Pause is per form. Pause this form, or Pause embedding, hides that one form and keeps its settings. Turning the host plugin off everywhere removes its forms from the hub. Their public and embed addresses then return not found (404). That is not a pause.',
            'grant' => 'Grant Manage forms on a job role under Admin → Security → Access, then assign that role to staff who should maintain forms without full administrator access.',
            'holder' => 'Holders open Admin → Forms (or Forms in the staff menu) and Manage forms on Recruitment or Tickets. They can copy embed ticket forms, change status, wording, privacy text and allowed websites. Deleting copies, rotating keys and spam score thresholds stay with administrators.',
            'embedding_heading' => 'Embedding a form',
            'embedding' => 'On an embeddable form, open the Embedding tab. The form is ready to embed. Allowed websites is one https address per line, with no wildcards or paths, up to 20. Save embedding stores that list. Pause embedding hides the form on every website and keeps the list and the code. Embed code has a script snippet and an iframe fallback, each with a copy button. Theme inside the embed is Glassy, in light, dark, or match the visitor’s device. The preview updates before you save. Live preview offers Desktop, Mobile and Open sample page. Nothing typed in the preview is saved or sent. Only an administrator sees Rotate key. Rotating the key stops the old code from working, so every website must paste the new code.',
        ],
        'knowledge_base' => [
            'heading' => 'Knowledge base',
            'body' => 'Admin → Knowledge base lists articles and categories. Publish an article before it appears on the public Help centre at /help-centre. Copy the public link from the article editor. Staff with the view permission see Insert article when replying to a ticket and suggested articles while someone types a ticket subject.',
        ],
        'live_chat' => [
            'heading' => 'Live chat',
            'body' => 'Admin → Live chat turns the widget on or off, sets the welcome and offline messages, opening hours, whether visitors are asked for a name and email, allowed websites, how long transcripts are kept, and saved replies. Copy the widget script onto each allowed website. Staff answer chats from Live chat in the staff menu.',
        ],
    ],
];
