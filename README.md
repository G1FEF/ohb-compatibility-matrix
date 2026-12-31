# OHB Compatibility Matrix

Compare HamClock Stable and Beta support for devices and operating systems in a searchable WordPress table.

## Installation

Requires PHP 7.4 or later.

1. Open the [latest release](https://github.com/G1FEF/ohb-compatibility-matrix/releases/latest). Under **Assets**, download the ZIP whose name starts with `compatibility-matrix-`. Leave it zipped.
2. In WordPress, go to **Plugins → Add New Plugin → Upload Plugin**.
3. Choose the ZIP, select **Install Now**, then **Activate Plugin**.

## Updates from GitHub

If you installed a version earlier than 1.1.0, upload the latest release ZIP once and choose **Replace current with uploaded**. Keep the plugin active so it can check GitHub during WordPress update checks.

Go to **Dashboard → Updates → Check again** to request a fresh check. When a newer stable release is available, select **Update now** under **Plugins → Installed Plugins**. To let WordPress install future releases automatically, select **Enable auto-updates** for this plugin.

No GitHub token is required. The server needs outbound HTTPS access to the GitHub API and release downloads. Only the versioned WordPress ZIP attached to a stable release is eligible.

## Display the matrix

Add a **Shortcode** block to a page or post, paste the following shortcode and publish the page. You can also use a Divi Text module.

```text
[compatibility-matrix]
```

No configuration or API key is needed. Search for a device, operating system or requirement, then select a status to expand the test notes for that release. **Not listed** means the source has no entry for that release. Support is unknown.

## How updates work

The first visit loads the [HamClock compatibility data](https://github.com/openhamclock/hamclock/blob/main/doc/compatibility.json). The next visit more than an hour after a successful fetch refreshes the saved copy. If GitHub is unavailable, the plugin keeps the last good copy and allows another attempt after one minute.

If a CDN or full-page cache serves the page without running WordPress, exclude the matrix page from that cache so visits can trigger updates.

## Publishing a release

Update the version in `compatibility-matrix.php` and the heading in `readme.txt`. Commit and push the changes to `main`. From that commit, push a new version tag, replacing `vX.Y.Z` with the version you just prepared.

```sh
git tag -a vX.Y.Z -m "Release vX.Y.Z"
git push origin vX.Y.Z
```

The [release workflow](https://github.com/G1FEF/ohb-compatibility-matrix/actions/workflows/release.yml) checks the tag against the plugin header, packages the tagged files under `compatibility-matrix/` and publishes a GitHub release with `compatibility-matrix-X.Y.Z.zip` attached. A version mismatch stops publication.
