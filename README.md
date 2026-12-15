# Spargo Cookie

Cookie banner for WordPress that holds trackers until the visitor chooses, with Google Consent Mode v2, a consent register and your privacy and cookie policy.

This is the source of the plugin published on WordPress.org: <https://wordpress.org/plugins/spargo-cookie/>

Spargo Cookie is the WordPress connector of [Spargo](https://spargosuite.com). The banner, the consent register and the scan of the site live in a Spargo account, which is free for one site. What the plugin does, what it sends and where is written in [`readme.txt`](readme.txt), section *External services*.

## What is in this repository

- **The plugin**, as WordPress.org distributes it, plus the translation sources (`languages/*.po`).
- **`.wordpress-org/`**: the icon, the banner and the screenshots of the listing.
- **`.github/workflows/`**: the check of the package and the two manual jobs that publish to WordPress.org.

The plugin is developed inside Spargo's main codebase, next to the service it talks to, where its tests live. This repository receives a copy at every release, so the history here is one commit per release. `.distignore` is generated with that copy: it lists what stays out of the package.

## Publishing

All manual, from the **Actions** tab.

| Workflow | What it does |
|---|---|
| `check` | Runs Plugin Check, WordPress.org's own tool, on the package. Also runs on every push. |
| `release` | Publishes a version: `trunk/`, `tags/<version>` and the listing images. Starts as a dry run. |
| `listing` | Updates `readme.txt` and the listing images without a new version. It stops if any other file differs from what is published. |

`release` and `listing` need two repository secrets, `WPORG_SVN_USERNAME` and `WPORG_SVN_PASSWORD` (the *SVN password* from the WordPress.org profile, not the account password). A dry run of `release` needs none.

## Problems and ideas

Open an issue here, or write in the plugin's support forum on WordPress.org. Pull requests are welcome too: they are applied in the main codebase and arrive here with the next release.

## License

GPLv2 or later, like WordPress. See [`LICENSE`](LICENSE).
