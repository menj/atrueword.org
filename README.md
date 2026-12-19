# atrueword.org

Code for A True Word: the ATW Newspaper child theme and the ATW Core plugin, laid out as they sit inside `wp-content`.

The tagDiv Newspaper parent theme and its plugins are licensed and are not stored here.

## Layout

| Path | What it is |
| --- | --- |
| `wp-content/themes/atw-newspaper-child/` | Child theme for Newspaper 12.7.9: colours, rounded corners and gradients (CSS variables at the top of `style.css`), self-hosted OFL fonts |
| `wp-content/plugins/atw-core/` | Every ATW feature, theme-independent: claim database, dossiers, papers, endnotes, Cite this, policy documents, satire label, privacy safeguards, draft pages. See its `readme.txt` |

## Deploying

Copy both folders into the site's `wp-content`, install Newspaper (parent) plus tagDiv Composer and Cloud Library from the licensed package, then activate the child theme and ATW Core. Requires WordPress 6.5+ and PHP 8.2+.

Never commit the Newspaper parent theme, tagDiv plugins or the narm font: they are licensed. `.gitignore` blocks them.
