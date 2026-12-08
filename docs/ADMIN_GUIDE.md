# Admin guide

Sign in at `https://www.<domain>/admin`. The dashboard is in English; everything visitors see (tours, pages, emails to customers) is written in German.

On phones the dashboard has a bottom tab bar (Home, Bookings, Inbox, Tours, More).

## Roles

| Role | Access |
|---|---|
| **Super Admin** (exactly one) | Everything, including Settings, Administrators, Activity log and System |
| **Administrator** | Bookings, inquiries, reviews, tours, blog, content, media, analytics, email logs |
| **Editor** | Tours, blog, content, media, reviews |

The Super Admin can give any administrator **individual permissions** (Administrators → Edit → *Set individual permissions*) and deactivate accounts without deleting them.

## Daily work

### Bookings
1. A customer sends a booking request → status **Received**. The customer gets an acknowledgment email that clearly says the booking is *not yet confirmed*; staff get a notification.
2. Open the booking (Bookings → row). Check availability. Optionally *Mark as under review*.
3. **Confirm booking** → confirmation dialog → the system generates the PDF confirmation, emails it to the customer, records the email status and the history. For "price on request" bookings, enter the agreed final price first.
4. Or **Reject request / Cancel booking** with a reason (included in the German email).
5. After the trip: *Mark as completed*.

Other tools on the booking page: send a message (German email), resend the PDF, download the PDF, internal notes (never shown to customers), email history, status history.

Allowed status changes: Received → Under review / Confirmed / Rejected / Cancelled · Under review → Confirmed / Rejected / Cancelled · Confirmed → Completed / Cancelled · Rejected → Under review.

Customers can check their status with the personal link from their email or under *Buchungsstatus* (reference + email).

### Inquiries (contact form & "Angebot anfordern" popup)
- New messages are marked **New**; opening one marks it **Opened** automatically.
- Reply directly from the page (the email is sent in your company's name; customer replies go to your company email). Status becomes **Replied**.

### Reviews
Customer reviews arrive as **Pending** and are only shown on the website after you **Approve** them. You can edit name, rating and text, reject or delete. Only add reviews you really received.

## Tours & safaris

Tours → *New tour* or click a tour. Tabs:

- **General** – title, URL, type (excursion / safari), region, category, destination, duration, short description, featured on the homepage.
- **Content** – overview (rich-text editor, no HTML needed), highlights (one per line), departure/pick-up.
- **Itinerary** – day-by-day or step-by-step.
- **Pricing & options** – *Price on request*, *one price per person*, or *group-size pricing* (rates for 1, 2, 3 … people; per person or per group). Min/max participants, price notes, and add-on options (per person or once per booking).
- **Photos** – main photo + gallery with alt texts.
- **Inclusions, FAQs & info** – included/not included, practical info, tour FAQs (also published as FAQ structured data), related tours.
- **SEO** – title, meta description.
- **Verification** – the checklist. **A tour is only visible on the website when it is Published *and* every checklist item is ticked.** Unticking an item hides it again.

List actions: view live, publish/unpublish, duplicate (creates an unverified draft copy), delete (bookings are kept).

Changing a tour's URL automatically creates a 301 redirect from the old address.

**Categories**, **Destinations** and **General FAQs** are managed under Catalogue. The "Spirituelle Reisen" category has its own page at `/spirituelle-reisen`.

## Blog

Blog → *New article*: title, URL, excerpt, article (editor with headings, lists, links and images from the media library), category, tags, author name, featured image + alt text, SEO fields.

Status: **Draft** (hidden), **Published** (live; optionally back-dated) or **Scheduled** (goes live automatically at the chosen date and time). *Save & preview* shows the article exactly as it will appear.

## Website content

- **Homepage** – reorder sections, switch them on/off, edit texts, images, buttons, feature boxes, steps and which tours appear in the featured sliders.
- **Pages** – Über uns, Impressum, Datenschutz, AGB and your own pages. Built-in pages cannot be deleted. Yellow `[PLATZHALTER]` markers must be replaced.
- **Menus** – header, footer and legal menus; dropdowns by placing items inside a top-level item; the *"Ausflüge" dropdown* lists categories and published tours automatically.
- **Media library** – drag & drop upload; images are resized, stripped of metadata and converted to WebP. Images that are still used cannot be deleted.
- **Redirects** – for old URLs (e.g. from a previous website).

## Insights

- **Analytics** – visitors, page views, traffic chart, most viewed tours with booking conversion, pages, devices, browser languages, sources, countries and world map. Filters: today, 7 days, 30 days, 12 months, custom. No cookies, no IP addresses; countries are approximate.
- **Email logs** – every email the website sent, with status and failure reason; filter by type, status, date.

## Super Admin

- **Settings** – company details & logo, notification recipients, SMTP (with *Send test email*), SEO (Search Console code, default share image).
- **Administrators** – add, edit, roles, individual permissions, activate/deactivate, delete.
- **Activity log** – who did what and when (logins, tour changes, booking confirmations, publications, settings, administrator management…).
- **System** – maintenance mode (visitors see a maintenance page, Google gets a temporary 503, admins can still browse), clear all caches (never touches uploads or data), database backups (create, download, delete), server checks.

## Your profile

Avatar menu → *My profile*: name, email, photo, password, and which notification emails you want to receive.
