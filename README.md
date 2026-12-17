# Tour &amp; Travel — Management System

A complete management system for a tour and travel company: packages, bookings,
travellers, quotations and invoices, payments and reporting. Built on plain PHP 8
and MySQL with **no Composer dependencies**, so it deploys to cPanel by uploading
files. There is no public marketing website — this is the internal system only.

---

## What it does

| Module | Covers |
|---|---|
| **Dashboard** | Cash collected, outstanding balances, overdue invoices, open bookings, departures in the next 30 days, travellers this month, your follow-ups |
| **Leads** | Enquiry pipeline (New → Contacted → Qualified → Proposal → Negotiation → Won/Lost), activity logging, follow-up reminders, one-click conversion to a client |
| **Clients** | Register travellers and agents, then raise quotations, invoices and receipts from their profile; full billing history and outstanding balance |
| **Tour packages** | The trips you sell — destination, duration, pricing (per person, per group or "from"), pax limits, inclusions and exclusions, and a day-by-day itinerary |
| **Bookings** | Trips clients have actually booked. Travellers with passport and nationality, a status pipeline (Enquiry → Confirmed → Deposit paid → Paid → Travelling → Completed / Cancelled), a printable travel voucher, and a one-click invoice |
| **Proposals → Quotations → Invoices → Receipts** | One document engine. Convert a quote to an invoice in a click, issue a receipt once paid. A4 print/PDF view with your logo |
| **Payments** | M-Pesa STK Push via KopoKopo, plus manual bank/cash/cheque entry, reversals |
| **Expenses** | Categorised costs with receipt attachments, input VAT tracking |
| **Purchasing** | Suppliers and purchase orders, goods received into stock at a weighted-average cost |
| **Services** | Rate card for transfers, accommodation, activities and extras — fixed, hourly, monthly or quoted-per-trip |
| **Recurring** | Retainers and subscriptions, e.g. a corporate travel account |
| **Inventory** | Stock items, cost vs selling price, margin, movement ledger, reorder alerts |
| **Reports** | Income vs expenses, receivables ageing, top clients, tour totals, bookings by status, top packages and destinations, CSV statement export |
| **Email &amp; SMS** | Send quotations, invoices and vouchers, payment confirmations, automatic overdue chasing. Every send is logged with its delivery status |
| **Client links** | Each document gets an unguessable link the client can open with no login, print, or save as PDF. You can see when they first opened it |
| **Team Chat &amp; Meetings** | Direct messages and channels, file attachments; video-call meetings with minutes |
| **Admin** | Users and roles, company settings, document numbering, VAT defaults, categories, audit trail |

**Brand:** navy `#08203A` and green `#14874E`. Solid colours only — no gradients anywhere.
The company name, logo and contact details come from **Settings → Company** and print on
every document; set them on first run.

---

## Requirements

- PHP **8.0+** (tested on 8.2) with `pdo_mysql`, `mbstring`, `openssl`, `json`, `curl`, `fileinfo`
- MySQL 5.7+ / MariaDB 10.3+
- Apache with `mod_rewrite` (standard on cPanel)
- HTTPS — required for KopoKopo callbacks

---

## Installing on cPanel

### 1. Upload

The web root must point at `public/`, and everything else must sit **above** it:

```
/home/youruser/
├── tours/               <- upload the whole project here
│   ├── app/
│   ├── config/
│   ├── database/
│   ├── storage/
│   ├── routes.php
│   └── install.php
└── public_html/         <- contents of public/ go here
    ├── index.php
    ├── .htaccess
    └── assets/
```

**Simplest approach:** upload the whole folder to `/home/youruser/tours/`, then in
cPanel → *Domains* set the subdomain's document root to `/home/youruser/tours/public`.

If you cannot change the document root, copy the contents of `public/` into
`public_html/` and edit the first line of `public_html/index.php` to point at
wherever `app/bootstrap.php` lives.

### 2. Create the database

cPanel → *MySQL Databases*: create a database and a user, and grant that user
**All Privileges**. Note the name, user and password.

### 3. Run the installer

Over SSH:

```bash
cd ~/tours
php install.php
```

It checks requirements, writes `config/config.php`, generates the encryption key,
imports the schema and seed data, and lets you set the admin password.

**No SSH?** Do it manually:

1. Copy `config/config.sample.php` to `config/config.php` and fill in the database block.
2. Generate a key and paste it into `security.app_key`:
   ```bash
   php -r "echo bin2hex(random_bytes(32));"
   ```
3. In phpMyAdmin, import in this order:
   `database/schema.sql` → `database/seed.sql` → every file in `database/migrations/`.

### Upgrading an existing installation

New features ship as migrations. After uploading updated files:

```bash
php migrate.php --status   # see what is pending
php migrate.php            # apply it
```

Migrations are recorded in a `migrations` table, so running them twice is safe.

### 4. Sign in

```
Email:    admin@shanfix.co.ke
Password: Shanfix@2026
```

**Change this password immediately** under *My Profile*, and set your real sign-in
email under *Users & Roles*. (The seed ships with these defaults; change them before
going live.)

### 5. Configure

- **Settings → Company** — name, logo, KRA PIN, contacts. These print on every document.
- **Settings → Documents & VAT** — VAT rate (16% default), numbering prefixes, payment terms.
- **Settings → M-Pesa / KopoKopo** — see below.
- **Users & Roles** — add your team.

### 6. Delete `install.php` from the server.

---

## Roles

Access is by role, with per-user exceptions available under *Users & Roles*.

| Role | Access |
|---|---|
| **Administrator** | Everything, including users and settings |
| **Manager** | All operations; no user or settings administration |
| **Finance** | Invoicing, payments, expenses, reports |
| **Sales** | Leads, clients, quotations, invoices |
| **Tour consultant** | Plans trips: builds packages and itineraries, quotes, and makes bookings for clients — front-of-house, like sales with the catalogue added |
| **Operations** | Runs confirmed trips: bookings, suppliers and purchasing, logistics, departures and equipment. No finance |
| **Guide / driver** | Sees their assigned trips, the travellers on them and the package details; team chat and email. **No money, no reports** |
| **Reception** | Front desk: walk-in clients and enquiries, quotations, taking payment, booking status |
| **Staff** | Read-only across modules, plus team chat |

Social media has its own two roles (officer and manager) for teams that run the
company's own channels.

---

## Day-to-day flow

```
Enquiry (lead)  →  activities logged  →  follow-up reminders
      ↓ won
   Client  →  Tour package  →  Booking
                                  │
   Enquiry → Confirmed → Deposit paid → Paid → Travelling → Completed
                                  │
                                  ├─ Travellers (passport, nationality, lead traveller)
                                  ├─ Raise invoice  →  STK Push / payment  →  Receipt
                                  └─ Travel voucher (printable, day-by-day itinerary)
```

- A booking carries the agreed total. **Raise invoice** creates an invoice whose total
  matches the booking exactly (VAT treated as inclusive), so the client is never billed a
  different number; the operator can change the VAT treatment on the invoice afterwards.
- Quotations auto-expire based on your validity setting; converting one marks it accepted.
- Invoices become `overdue` automatically once past the due date with a balance.
- Marking an invoice paid by hand is deliberately not possible — record a payment instead,
  so the ledger always reconciles.
- Deleting anything with money attached archives it rather than erasing it.

### The travel voucher

A booking's **Voucher** prints a confirmation for the travellers: the company header,
the client, the trip dates and destination, the day-by-day itinerary, the travellers,
what the package includes and excludes, and the money summary. It is the document the
client carries.

---

## KopoKopo M-Pesa setup

STK Push sends a payment prompt to the client's phone; they enter their M-Pesa PIN
and the payment is recorded against the invoice automatically.

### Get your credentials

KopoKopo dashboard → **API Keys**. You need four values:

| Field | Where it comes from |
|---|---|
| Client ID | API Keys page |
| Client Secret | API Keys page |
| API Key | API Keys page — signs webhooks |
| Till Number | Your KopoKopo till (e.g. `K000000`), not the Safaricom till |

### Configure

1. **Settings → M-Pesa / KopoKopo**
2. Start with **Sandbox**.
3. Paste all four values. Secrets are encrypted with `app_key` before storage.
4. Leave *Callback URL* blank to use `https://yourdomain.co.ke/webhooks/kopokopo`.
5. Tick **Enable M-Pesa STK Push** and save.
6. Click **Test connection** — confirms your Client ID and Secret.
7. Click **Register callback URL** — tells KopoKopo where to send confirmations.

### Test it

Open an unpaid invoice → **Send STK Push**. The page polls for the result and updates
itself when the payment lands. Switch *Environment* to **Production** once a sandbox
payment completes end to end.

### If payments do not confirm

The system polls KopoKopo directly as a fallback, so a lost webhook is not fatal — but
check these:

- Callback URL is **HTTPS** and publicly reachable (not `localhost`, not behind Basic Auth)
- **API Key** is correct — callbacks with a bad signature are rejected with `401`
- `storage/logs/app-YYYY-MM-DD.log` records every KopoKopo request and failure
- Confirm the webhook is registered (Settings → *Register callback URL*)

---

## Email &amp; SMS setup

### Email

**Settings → Email &amp; SMS**. Use a mailbox you create in cPanel → *Email Accounts*:

| Field | Typical cPanel value |
|---|---|
| SMTP host | `mail.yourdomain.co.ke` |
| Port | `587` with STARTTLS, or `465` with SSL |
| Username | the **full** email address |
| Password | that mailbox's password |
| Send from | the same address |

Press **Send test email** — it connects, authenticates and delivers a real message.
If it fails, the exact server reply is shown, which is usually enough to diagnose it.

> Send from an address on your own domain. Using a Gmail or Yahoo address as the
> "from" while sending through your host's server gets messages marked as spam. Set up
> **SPF**, **DKIM** and **DMARC** once in cPanel → *Zone Editor* / *Email Deliverability*
> so receivers can verify your mail.

### SMS

SMS is sent through an external gateway (Shanfix Bulk SMS). In **Settings → Email &amp; SMS**
add your Client ID, API key and an **approved** sender ID, then **Check credentials &amp;
balance** confirms the connection and shows remaining units without spending one. SMS is
billed in units per 160 characters.

**Texting clients:** administrators and managers can send one message to a whole group of
clients — an audience is chosen (all active, companies, individuals, anyone with a balance,
or recently invoiced), you **check recipients &amp; cost** first, and only then does the send
button appear. Duplicate numbers are texted and billed once; invalid numbers are dropped.

### Scheduled sending

Messages send immediately when you press a button. Overdue reminders, statement runs and
retries need a cron job — cPanel → *Cron Jobs*, every 5 minutes:

```
/usr/local/bin/php /home/YOURUSER/tours/cron.php >/dev/null 2>&1
```

Run `php cron.php --verbose` by hand to watch what it does.

### What clients receive

An email containing the document itself — line items, totals, how to pay — plus a
button linking to a page they can open with no login and save as PDF. SMS carries a
short version of the same link. Every attempt is recorded under **Messages**, with the
failure reason if it did not arrive, and a retry button.

---

## Installing it as an app

The system is a PWA, so it installs on a phone, tablet or desktop and opens in
its own window with no browser chrome.

| Device | How |
|---|---|
| Android / Chrome | Menu → **Install app** (or the prompt that appears) |
| iPhone / iPad | Share → **Add to Home Screen** |
| Windows / Mac | The install icon in the address bar |

The launcher icon is generated from your uploaded logo. **This needs HTTPS** — browsers
refuse to install a PWA or run a service worker over plain HTTP. Pages you have opened
stay readable with no signal; anything that touches money or allocates a document number
stays online-only, on purpose, so two offline devices can never claim the same number.

---

## Statements of account

**Statement** on any client page shows their whole account: every invoice raised
and every payment received in date order, with a running balance, and an ageing
summary of what is still owed.

| Bucket | Meaning |
|---|---|
| Not yet due | Invoiced, but the due date has not passed |
| 1 – 30 days | Just overdue — usually a reminder is enough |
| 31 – 60 days | Needs chasing |
| 61 – 90 days | Needs a phone call |
| Over 90 days | Highlighted in red; treat as at risk |

Print it, or press **Client link** to get a share link the client opens with no login.
Narrow the period with `?from=2026-01-01&to=2026-03-31` on the URL. For the monthly run,
set **Statement day** in Settings → Email &amp; SMS; every active client carrying a balance
is then sent their statement automatically, once per calendar month.

---

## Buying: suppliers and purchase orders

**Suppliers** hold contact details, KRA PIN and payment terms. A supplier you
have bought from is retired rather than deleted, so old orders keep their name.

**Raise a purchase order**, mark it *ordered* when it goes to the supplier, then
book the goods in when they arrive. Receiving updates `cost_price` as a **weighted
average**, and that number is stamped onto an invoice line when you sell, so margin is
worked out against what the goods actually cost. Receiving is deliberately separate from
paying — the order records what you bought; the money going out is an expense.

---

## Proposals and agreements

Two more document types on the same engine as quotations and invoices, so they
share numbering, client links, VAT, printing and the share link — useful for group,
corporate or incentive travel.

- **Proposal → Quotation.** A proposal is the written pitch and the price, opening with
  your house headings (introduction, understanding, approach, scope, exclusions, timeline),
  edited once in Settings. **Convert to quotation** carries the pricing across; the two
  stay linked.
- **Purchase agreements.** **Draw up agreement** drafts a contract from what was agreed,
  starting from a standard set of clauses with both company names filled in. The client
  accepts on a share link by typing their name and ticking confirmation — and what stands
  as evidence is the record of **who typed their name, when, and from which address**, stored
  and printed alongside the clauses. An accepted agreement cannot be accepted again.

---

## Structure

```
app/
├── Core/            Router, Database, Auth, View, Session, Csrf, Crypto, Validator…
├── Controllers/     One per module (TourPackageController, BookingController, …)
├── Services/        DocumentCalculator, PaymentPoster, KopoKopo
└── Views/           Plain PHP templates
config/              config.php (yours) + config.sample.php
database/
├── schema.sql       Base tables
├── seed.sql         Starter settings and data
└── migrations/      Incremental changes, applied by migrate.php
public/              Web root — index.php, .htaccess, assets
storage/             logs/ and uploads/ (must be writable)
routes.php           Every route and its permissions
install.php          CLI installer — delete after use
migrate.php          Applies pending migrations
dev-server.php       Local development only; unused in production
```

---

## Security notes

- Every form is CSRF-protected; every query uses prepared statements.
- All view output is HTML-escaped.
- Passwords are bcrypt; 5 failed logins trigger a 15-minute lockout.
- KopoKopo secrets are AES-256-GCM encrypted at rest.
- Webhooks are authenticated by HMAC-SHA256 signature and are replay-safe.
- Uploads live outside the web root and are served through a permission-checked route
  with a path-traversal guard.
- A Content-Security-Policy blocks inline and third-party scripts.
- The system is not indexed: `/` is the staff sign-in, and `robots.txt` disallows crawling.

**Keep `config/config.php` out of version control** — it holds your database password and
`app_key`. Changing `app_key` makes stored KopoKopo secrets unreadable; you would need to
re-enter them.

---

## Backups

Back up **both**:

```bash
mysqldump -u USER -p DATABASE > tours-$(date +%F).sql
tar -czf tours-storage-$(date +%F).tar.gz storage/uploads/
```

`storage/uploads/` holds your logo, expense receipts and chat attachments — these are not
in the database.

---

## Notes on what is and is not included

- **PDFs** are produced through the browser's print dialog ("Save as PDF") from the A4 print
  view. No PDF library is bundled, which keeps the system Composer-free.
- **Emails carry the document in the body, not as a PDF attachment**, plus a link to view and
  save it as PDF. This renders correctly in Gmail, Outlook and Apple Mail and avoids the spam
  filtering that attachments often attract.
- **Chat** uses AJAX polling every few seconds, not websockets — shared cPanel hosting cannot
  hold long-lived socket connections.
- **STK Push cannot be tested locally.** It needs a public HTTPS callback URL, so test it on
  the deployed site.
