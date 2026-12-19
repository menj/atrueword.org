# Seed files

ATW Core builds and updates the site's content from the JSON files in this
folder, plus any JSON files in `wp-content/atw-seed/` on the server (use that
folder for site content that should not ship with the plugin).

A sync runs by itself whenever a seed file changes (checked when an
administrator opens the dashboard and twice a day by WP-Cron). It can also be
run from **Settings → ATW Core → Sync seed files now** or with
`wp atw seed` (`--dry-run` to preview, `--force` to overwrite edits).

## Rules

- Every item has a **key** that never changes, such as `page:our-charter` or
  `claim:cspii-0001`. The key is how a later sync finds the same item again.
- **New items are drafts** unless the item says `"status": "publish"`. A sync
  changes the status of an existing item only if its entry names a status.
- **Edits made in WordPress win.** If an editor changed an item after the last
  sync, the sync leaves it alone and reports it as "kept". `--force` overrides.
- An existing page or post with the same type, slug and parent (for example
  one made before seed files existed) is taken over instead of duplicated.
- Never put research in a seed file that has not been through the editorial
  process. A seed file is publishing, not drafting.

## Item fields

| Field | Meaning |
| --- | --- |
| `key` | Required. Stable unique ID. |
| `type` | `post`, `page`, `atw_claim`, `atw_paper`, `atw_organisation`, `atw_source`, `atw_commentator`. Default `post`. |
| `title` | Required. |
| `slug` | Address. Default: made from the title. |
| `status` | `draft`, `pending`, `publish` or `private`. |
| `date` | `YYYY-MM-DD`. Stored at noon UTC, so no time of day is implied. |
| `excerpt` | Short summary; on claims this is the short answer. |
| `content` / `content_file` | Body as HTML, or a file path relative to this folder (it must stay inside it). |
| `parent` | Key of the parent page. |
| `order` | Menu order. |
| `template` | Page template file, e.g. `page-atw-full.php`. |
| `categories`, `tags`, `series`, `topics` | Lists of names. Missing terms are created. |
| `meta` | ATW fields without the `atw_` prefix (claim and dossier fields). |
| `links` | Fields that point to another seeded item: `{"organisation_id": "organization:cspii"}`. |
| `satire` | `true` marks a page or post as satire (one SATIRE label). |
| `policy` | `{"reference": "ATW-DOC-001", "version": "1.0"}` for policy documents. |
| `sticky` | `true` puts a post at the top of the front page. |
| `front_page` | `true` makes this page the front page once it is published. |
| `image` | Featured image, see below. |

## Images

```json
"image": { "commons": "Library of Congress Main Reading Room", "alt": "..." }
"image": { "commons_page_id": 12345 }
"image": { "file": "images/lead.jpg" }
```

`commons` searches Wikimedia Commons and takes the first result at least 1,200
pixels wide; add `"licenses": ["Public domain", "CC BY-SA 4.0"]` to accept only
those. Commons images are fetched in the background by the bundled
commons-image-dl bridge, which needs Python 3.10+ with `requests` and `Pillow`
on the server and PHP's `proc_open`. Each photo's author and license are shown
on the front page's lead image and listed for every photo on the Image
Credits page.

Until a photo arrives, and for any post without one, the site shows a designed
image for the post's series (or section), so cards are never blank.

## Terms

`taxonomy.json` holds categories, series and topics. Terms that already exist
are left unchanged.

See `examples/claim.example.json` for a full claim. Files in `examples/` are
not loaded.
