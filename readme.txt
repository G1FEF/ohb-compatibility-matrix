OHB Compatibility Matrix 1.1.1
Requires PHP 7.4 or later

Install the ZIP through Plugins > Add New Plugin > Upload Plugin and activate.
Add [compatibility-matrix] to a Shortcode block on a page, or to a Divi
Text module. No API key, scheduled job or settings page is required.

The first render retrieves the public HamClock compatibility JSON from
https://raw.githubusercontent.com/openhamclock/hamclock/main/doc/compatibility.json
using the WordPress HTTP API. The next render more than an hour after a
successful fetch refreshes the saved copy. Failed requests retain any good
copy and allow another attempt after one minute. The cache is per site.

If a page cache or CDN serves static HTML, exclude the matrix page from
full-page caching for precise visit-triggered checks. Object caching can stay on.

Search includes requirements, providers and notes. Select a status to expand
the details for that release. "Not listed" means the source contains no
entry for that channel. All entries remain available without JavaScript.
