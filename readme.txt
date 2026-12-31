=== Convertion Visual ===
Contributors: renandelgadodelima
Tags: visual editor, templates, page builder, seo, site design
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html

Edit posts, pages and reusable visual templates with conditional display, responsive controls and local project portability.

== Description ==

Convertion Visual provides an additional visual editing workflow alongside the native WordPress editor. Edit pages, posts and reusable models. Arrange supported elements in a responsive 12-column grid, edit colors and text, and use native WordPress media and menus. The interface is currently primarily in Brazilian Portuguese.

* Visual editing with a desktop, tablet and mobile canvas.
* Reusable layout models with inclusion, exclusion and priority rules (full region integration requires a compatible theme).
* Local editing, revision history and explicit publishing.
* Optional page/post SEO metadata and structured data. Known third-party SEO providers can suppress the plugin's output.
* Project export, preview, import of drafts and controlled reversal. Uses a documented JSON schema and native media mapping.
* Native pages, posts and content remain available through WordPress.

This is a builder for supported visual components; its canvas is a preview, not a pixel-exact representation of all themes. Nested visual containers, arbitrary dynamic blocks, automatic AI generation, and e-commerce templates are not included. Project import requires authorized local attachments and supports a limited subset of native blocks. An external service or paid subscription is not required.

== Installation ==

1. Install the plugin through Plugins > Add New, or upload its ZIP in a WordPress environment where you have permission to install plugins.
2. Activate Convertion Visual. The directory package uses folder convertion-visual and file convertion-visual.php.
3. Open Convertion Visual in wp-admin using an administrator account. Review drafts in a staging environment, and publish only after review.
4. For conditional theme regions, use a compatible theme implementing the documented Convertion contract. Basic singular content rendering can also run without such a theme.

If replacing an earlier distribution in another folder, make a verified database and files backup, deactivate that distribution first, install this edition and check the site's rendered pages, settings and models. Never activate both copies. No destructive migration is performed.

== Frequently Asked Questions ==

= Does this edition use a third-party updater? =

No. This edition relies only on the standard WordPress update mechanism. When the plugin is accepted in the Plugin Directory, updates will be served through WordPress.org.

= Does it upload my data to a remote service? =

The plugin does not perform telemetry, call a remote AI provider, or send project data to an external service. It stores visual compositions, SEO settings, models and import history in the local WordPress database. Project export is an explicit administrator action; the exported JSON can contain site content and must be reviewed before sharing. Links and images selected by site authors may contact the services they point to when visitors use or load them.

= What happens when I deactivate or delete the plugin? =

The visual composition stops rendering, but native content and saved visual models/settings remain in the database so that the administrator can reinstall or migrate without losing content. The plugin does not silently delete site content. Keep backups; consult README.md for data storage details.

= Is AI generation included? =

No. The panel permits reviewing and explicitly applying suggested text supplied by the administrator. It does not call a model or generate text autonomously.

== Changelog ==

= 1.0.1 =
* Initial edition prepared for the Plugin Directory.
* Visual editing, models, project portability and local SEO.
* Standard WordPress update flow.
* Legacy data and project schema remain compatible.
