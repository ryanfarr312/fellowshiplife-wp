# Deploying FellowshipLIFE

GitHub Actions deploys **themes, plugins and must-use plugins** to Rocket.net whenever `main` changes.
Workflow: `.github/workflows/deploy.yml`.

| Managed in git | Not in git |
|---|---|
| `wp-content/themes/` (Divi, Divi_Child, …) | WordPress core (Rocket.net applies minor updates) |
| `wp-content/plugins/` | `wp-content/uploads/` (media) |
| `wp-content/mu-plugins/` | The database, `wp-config.php`, `.env` |

## Everyday workflow

1. Make the change locally (update a plugin, edit Divi_Child, …) and test it at http://fellowshiplife.localhost.
2. Commit and push to `main`.
3. Watch the run on GitHub's **Actions** tab. It previews the changes, syncs them, clears the Divi, object
   and CDN caches, then checks that all seven sites still load.

To see what a deploy *would* change without changing anything: **Actions → Deploy to Rocket.net → Run
workflow**, and leave "Preview only" ticked.

## Rules

- **Don't update or install plugins in WordPress admin on Rocket.net.** The next deploy will overwrite or
  delete them. Update locally, then push.
- **Premium plugins** (Divi, Gravity Forms, ACF PRO, Divi Events Calendar, Divi Overlays) need their
  licenses entered locally to download updates.
- **Rolling back:** revert the commit on GitHub (or `git revert <commit>`) and push. The previous files are
  redeployed.
- Rocket.net's own `mu-plugins/cdn-cache-management` is protected and never touched by a deploy.

## Secrets (GitHub → Settings → Secrets and variables → Actions)

| Secret | Value |
|---|---|
| `ROCKET_HOST` | The SSH address on the Rocket.net site's General tab |
| `ROCKET_USER` | The SSH username on the same tab |
| `ROCKET_SSH_KEY` | Private half of the deploy key (`~/.ssh/fellowshiplife_deploy`) |
| `ROCKET_KNOWN_HOSTS` | Output of `ssh-keyscan -t ed25519 <ROCKET_HOST>` |

## Staging safety

`mu-plugins/staging-safety.php` blocks all outgoing email and keeps the sites out of search engines on any
address other than `fellowshiplifeinc.org` (and the local `.localhost` copy). It switches itself off at
launch, when `DOMAIN_CURRENT_SITE` becomes the live domain.

## Form email (Postmark)

`mu-plugins/postmark-mail.php` sends all WordPress and form email through Postmark. Two settings live in `wp-config.php` on the server, never in Git:

- `POSTMARK_SERVER_TOKEN`: the Server API token from Postmark. Without it, email is not sent through Postmark.
- `FL_STAGING_EMAIL_TO` (staging only): sends every email to this one address. Without it, staging blocks all email. It is ignored on the live domain.

Local test (Mailpit only): `./wp eval-file /tools/test-form-email.php --exec='define("POSTMARK_SERVER_TOKEN","fake");'`
