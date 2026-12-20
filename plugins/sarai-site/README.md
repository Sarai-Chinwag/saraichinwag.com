# Sarai Site

saraichinwag.com's site-specific behavior, previously three mu-plugins (`sarai-ad-blocker`, `sarai-upload-cta`, `sarai-datamachine-filters`).

| File | What it does |
|---|---|
| `inc/ad-blocker.php` | Prints Mediavine's blocklist div on Spawn template pages and `/upscale/` (theme hook `sarai_chinwag_before_page_content`) |
| `inc/upload-cta.php` | "Upscale Your Images" sidebar widget and inline link after gallery badges |
| `inc/datamachine-filters.php` | Site title patterns for Data Machine's `datamachine_title_strip_patterns` |

Cutover from the mu-plugins: deploy, `wp plugin activate sarai-site`, then delete the three mu-plugin files in the same step so nothing renders twice.
