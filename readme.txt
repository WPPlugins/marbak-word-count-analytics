=== Marbak Word Count Analytics ===
Contributors: marbak
Tags: word count, content audit, taxonomy, post types
Requires at least: 6.0
Tested up to: 7.1.5
Requires PHP: 7.4
Stable Tag: 1.0.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Analyze word counts across post types and taxonomy terms in WordPress.

== Description ==

Marbak Word Count Analytics provides a clear overview of content volume across your WordPress website.

It helps developers, SEO specialists, agencies, and content teams understand how much content exists, where it is distributed, and how it evolves over time.

The plugin focuses on simplicity, accuracy, and useful reporting rather than unnecessary complexity.

== Features ==

- Dashboard with total words, posts counted, and average words per item
- Report by post type (including custom post types)
- Report by taxonomy term (categories, tags, and custom taxonomies)
- Quick date range filters (Last 7 Days, Last 30 Days, Last 12 Months)
- Custom date range filtering
- CSV export for post type and taxonomy reports
- Exclude specific post types from analysis
- Optional inclusion of post excerpts
- Optional shortcode stripping before counting
- Clean and lightweight admin interface

== Video Demo ==

Watch Marbak Word Count Analytics in action:

https://youtu.be/UhzH6CZ1vmo

== Use Cases ==

Marbak Word Count Analytics is useful for:

- SEO content audits (identify thin content or underdeveloped sections)
- Migration planning (estimate total content volume)
- Agency reporting (track content production over time)
- Editorial planning (analyze content distribution across categories)
- Content strategy (balance topics and taxonomy coverage)

== Installation ==

1. Upload the plugin files to the `/wp-content/plugins/marbak-word-count-analytics` directory, or install the plugin through the WordPress plugins screen.
2. Activate the plugin through the ‘Plugins’ screen in WordPress.
3. Navigate to **Marbak Word Count Analytics** in the admin menu.

== Frequently Asked Questions ==

= What content is counted? =

Version 1.0.0 counts words from the main WordPress post content. Optionally, post excerpts can be included.

= Are custom post types supported? =

Yes. All public post types are included by default unless excluded in the plugin settings.

= Are custom taxonomies supported? =

Yes. All public taxonomies assigned to included post types are analyzed.

= Does it count ACF or custom fields? =

No. Version 1.0.0 focuses on native WordPress content fields only.

= Why does one post appear in multiple taxonomy totals? =

If a post belongs to multiple taxonomy terms, its word count is included in each relevant term. This reflects real content distribution across topics.

== Screenshots ==

1. Dashboard overview with total words and averages
2. Post Types report table
3. Taxonomies report table
4. Settings screen

== Changelog ==

= 1.0.2 =
* Added index.php files to plugin directories to prevent direct directory browsing
* Minor internal cleanup with no functional changes

= 1.0.1 =
* Improved first-run experience by generating reports only after clicking Apply Filters
* Improved UI clarity with Overview, Post Types, and Taxonomies tab guidance
* Improved large-site performance by avoiding automatic initial site scan
* Refined admin interface and filter behavior
* Minor cleanup and compatibility improvements

= 1.0.0 =
* Initial release
* Dashboard overview
* Post type reporting
* Taxonomy term reporting
* Date range filters (quick + custom)
* CSV export
* Post type exclusions
* Optional excerpt inclusion
* Optional shortcode stripping

== Upgrade Notice ==

= 1.0.0 =
Initial release.