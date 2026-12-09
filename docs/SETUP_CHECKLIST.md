# Setup checklist – information required before launch

Nothing below has been invented. Where information was missing, the website shows a clearly marked placeholder or hides the element until it is filled in. The admin dashboard lists missing settings at the top of the Dashboard ("Finish setting up the website").

## 1. Company details (Admin → Settings → Company)

| Item | Where it appears | Status |
|---|---|---|
| Company name | Header, footer, page titles, emails, PDF | Set to "Abbas Private Guide Zanzibar" (change in Admin → Settings → Company if needed) |
| Logo (PNG, transparent) + light version for the dark footer | Header, footer, emails, PDF | Required – a text logo is shown until uploaded |
| Address | Footer, contact page, emails, PDF, Impressum | Required (legally required for the Impressum) |
| Contact email | Footer, contact page, emails, reply-to | Required |
| Phone number | Header icon, footer, contact page | Required |
| WhatsApp number (international format, e.g. +255 …) | All WhatsApp buttons | Required – WhatsApp buttons stay hidden until set |
| Registration / licence line (e.g. Zanzibar Commission for Tourism / TALA licence) | PDF footer | Recommended |
| Social media links | Footer, contact page, schema.org `sameAs` | Optional |
| Google Maps embed | Contact page (loads only after the visitor clicks) | Optional |

## 2. Email (Admin → Settings → Email / SMTP)

1. In Hostinger hPanel create a mailbox on your domain (e.g. `info@ihre-domain.de`).
2. Enter host `smtp.hostinger.com`, port `465` + SSL (or `587` + TLS), the full mailbox address as username and its password.
3. Set the sender address/name, save, then **Send test email**.
4. Add notification recipients under **Settings → Notifications**.

## 3. Safari prices from `Safaris.pdf`

`Safaris.pdf` was **not received**, so no safari prices were entered. All safari drafts use *group-size pricing* with no tiers yet, which displays „Preis auf Anfrage" and blocks verification.

For each safari: **Admin → Tours → (safari) → Pricing & options**

1. Choose *Group-size pricing*.
2. Choose whether the PDF lists prices **per person** or **for the whole group**.
3. Click *Create 1 / 2 / 3 / 4 / 5 / 6+ rows* and type the rates exactly as in the PDF (leave the "to" field empty on the last row for "6 and more").
4. Add conditions from the PDF (season, currency, park fees) under *Price notes*.
5. Add optional extras (e.g. balloon safari) under *Available options*.

The booking form then calculates the estimate from the matching tier – it never multiplies a single price by the number of people.

## 4. Tours – verify before publishing

14 tours were created as **unverified drafts** (Stone Town, spice farm, Prison Island, Jozani, sunset dhow, Mnemba, four safaris / Kilimanjaro, and four Spiritual Tours for Zanzibar and mainland Tanzania). They are **hidden** from the public site.

For each tour, check the content with the company and tick every item in the **Verification** tab (content, prices, logistics, inclusions, licensed photos, practical info, SEO). Then set the status to *Published*. Delete tours that the company does not offer.

## 5. Photos

The site currently uses **illustrated placeholder scenes** (generated, not stock photos). Upload real, licensed photos in **Admin → Media library** (drag & drop – they are resized and converted to WebP automatically), then assign them to:

- Homepage sections (hero, about, why us, call-to-action) – **Admin → Homepage**
- Tours (main photo + gallery), categories, destinations, blog articles
- About page team photo – **Admin → Pages → Über uns**

## 6. Texts that need the company's input

| Page / section | What to add |
|---|---|
| Homepage → About | Real company introduction (currently a `[PLATZHALTER]`) |
| Über uns | Company story, team, values |
| Impressum | Legal company data – **have it checked by a lawyer** |
| Datenschutz | Controller, hosting provider, retention periods – **have it checked** |
| AGB | Payment and cancellation terms – **have it checked** |
| FAQ "Wie und wann bezahle ich?" | Real payment terms |
| Blog | 4 general travel articles were written (best travel time, Stone Town, Serengeti & Ngorongoro, spiritual travel). Please review them; the author is shown as "Redaktion". |

Placeholders are highlighted in yellow on the website and flagged "Needs your input" in **Admin → Pages**.

## 7. Domain, hosting & GitHub

- Domain and Hostinger account: see `docs/DEPLOYMENT.md`.
- GitHub: the private repository under `github.com/ShamisAbby` still has to be created (no GitHub access was available while building) – commands are in `docs/DEPLOYMENT.md`.

## 8. Footer credit

The footer shows **„Website entwickelt von Shamis Aziz"** (German version, as agreed, instead of the Italian "Sito sviluppato da Shamis Aziz").
