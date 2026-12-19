# Bundled modules

ATW Core loads these as built-in features (see `src/Modules.php`). They are
copies of the editor's own projects, configured and styled for ATW.

| Module | Upstream | Commit | Licence | ATW changes |
|---|---|---|---|---|
| `read-more-gate/` | https://github.com/menj/read-more-gate (1.1.0) | 4393ed9 | GPL-2.0-or-later | None to the code. Defaults and styling come from `src/Modules.php` and `assets/atw-core.css`. Docs, changelog notes and screenshots trimmed. |
| `wp-toc/` | https://github.com/menj/wp-toc (1.1.0) | 0bd5739 | GPL-3.0-or-later (original MIT, see `LICENSE-MIT-ORIGINAL`) | Runs on PHP 8.2: typed class constants made untyped, `includes/polyfills.php` adds `array_any()` and `array_find()`, version check lowered. Tests, Composer and CI files left out. |
| `commons-image-dl/` | https://github.com/menj/commons-image-dl | 4b4f1d1 | GPL-3.0-only | Python core and `wordpress/commons-image-dl.php` bridge only. The bridge's two permission checks go through a `commons_image_dl_allowed` filter so ATW's background image job (WP-Cron, no logged-in user) can run it; ATW switches the filter on only for the duration of that job. `src/Modules.php` finds Python and points `COMMONS_IMAGE_DL_SCRIPT` here unless wp-config.php sets them. |

To update a module, copy the new upstream files over its folder and repeat the
ATW changes listed above.

`commons-image-dl` is GPL-3.0-only, which ATW Core's GPL-3.0-or-later license
is compatible with: the plugin as a whole is distributed under GPL-3.0.
