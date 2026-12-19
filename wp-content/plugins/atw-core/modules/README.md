# Bundled modules

ATW Core loads these as built-in features (see `src/Modules.php`). They are
copies of the editor's own projects, configured and styled for ATW.

| Module | Upstream | Commit | Licence | ATW changes |
|---|---|---|---|---|
| `read-more-gate/` | https://github.com/menj/read-more-gate (1.1.0) | 4393ed9 | GPL-2.0-or-later | None to the code. Defaults and styling come from `src/Modules.php` and `assets/atw-core.css`. Docs, changelog notes and screenshots trimmed. |
| `wp-toc/` | https://github.com/menj/wp-toc (1.1.0) | 0bd5739 | GPL-3.0-or-later (original MIT, see `LICENSE-MIT-ORIGINAL`) | Runs on PHP 8.2: typed class constants made untyped, `includes/polyfills.php` adds `array_any()` and `array_find()`, version check lowered. Tests, Composer and CI files left out. |

To update a module, copy the new upstream files over its folder and repeat the
ATW changes listed above.
