# Beyond Academics: STEM Competition Handbook

A searchable directory of STEM, robotics, AI, coding, science, space and innovation competitions for students, published by [10xTechClub](https://10xtechclub.com/) at `resources.10xtechclub.com`.

Visitors can filter competitions by domain, age, scope, format and difficulty, and can submit new competition suggestions for the team to review.

## Project structure

```
d:\resources\
├── index.html                      # Public page: loads the directory UI and config
├── handbook.js                     # Client-side app: builds the directory, filters, and suggestion form
├── favicon.png                     # Site icon
├── .htaccess                       # cPanel-generated PHP handler config (PHP 8.2)
├── competition_suggestion_submit.php  # POST endpoint: validates a suggestion, checks Turnstile, emails the team
├── competition_mail_config.php     # SMTP settings and recipients, read from environment variables
├── visitor_counter.php             # Increments and returns a visitor count (stored as JSON)
├── storage/
│   └── visitor-count.json          # Visitor counter state (created at runtime)
└── beyond-academics-directory/
    ├── beyond-academics-directory.php  # WordPress plugin version of the handbook (v1.1.0)
    ├── assets/
    │   ├── css/                    # Stylesheet
    │   ├── js/                     # Plugin script
    │   ├── fonts/                  # Poppins web fonts (woff2)
    │   ├── images/                 # Hero and section images
    │   └── downloads/              # STEM-Competition-Directory.pdf
    └── data/
        ├── competitions.js         # Competition data (loaded by index.html)
        ├── competitions.json      # Same data as JSON
        └── README.txt              # Notes on the data files
```

## How it works

1. **Directory page.** `index.html` loads jQuery, `competitions.js`, and `handbook.js`. `handbook.js` renders the competition list into `#beyond-academics-directory` and wires up search and filters. It is written to work from `file://` URLs and when embedded on another site.
2. **Suggestion form.** The form posts to `competition_suggestion_submit.php`. The handler:
   - accepts only `POST` requests;
   - silently accepts submissions that fill the honeypot field (`ba_hp`) without sending anything;
   - verifies the Cloudflare Turnstile token with the Turnstile siteverify API;
   - validates the name, URL (http/https only), optional contact email, and field lengths;
   - sends the suggestion by SMTP through PHPMailer, with the submitter as the reply-to address.
3. **Visitor counter.** `visitor_counter.php` increments a count in `storage/visitor-count.json` under an exclusive file lock and returns it as JSON.
4. **WordPress version.** `beyond-academics-directory/beyond-academics-directory.php` is a WordPress plugin that enqueues the same assets and reads the handbook content from a Markdown source file (see the lookup paths in the plugin).

## Requirements

- PHP 8.2 with the `curl` extension
- [PHPMailer](https://github.com/PHPMailer/PHPMailer) installed through Composer. The handler looks for `vendor/autoload.php` one or two levels above this folder, or inside this folder.
- An SMTP account for sending suggestion emails (the default is Gmail over TLS on port 587)
- A Cloudflare Turnstile site and secret key

## Configuration

Secrets and mail settings are read from environment variables, never from source files.

| Variable | Purpose | Default |
| --- | --- | --- |
| `MAIL_PASSWORD` | SMTP password (required) | none |
| `TURNSTILE_SECRET_KEY` | Turnstile secret key (required for suggestions) | none |
| `RESOURCES_MAIL_HOST` | SMTP host | `smtp.gmail.com` |
| `RESOURCES_MAIL_PORT` | SMTP port | `587` |
| `RESOURCES_MAIL_PROTOCOL` | SMTP encryption (`tls` or `ssl`) | `tls` |
| `RESOURCES_MAIL_USERNAME` | SMTP username | `10xtechclub@gmail.com` |
| `RESOURCES_MAIL_FROM` | Sender address | `10xtechclub@gmail.com` |
| `RESOURCES_MAIL_FROM_NAME` | Sender display name | `10xTechClub Resources` |
| `RESOURCES_MAIL_TO` | Recipient of suggestions | `10xtechclub@gmail.com` |
| `RESOURCES_MAIL_CC` | First CC recipient | `hello@10xtechclub.com` |
| `RESOURCES_MAIL_CC_2` | Second CC recipient | `shweta.patil@10xtechclub.com` |

`competition_mail_config.php` loads `../environment.php` (or `../10xtechclub/environment.php`) if it exists, so these values can be defined there on the server.

The Turnstile site key is set in `index.html` (`window.BeyondAcademicsConfig`). The site key is public; the secret key must stay on the server.

## Updating the competition data

Competition entries live in `beyond-academics-directory/data/competitions.js` and `competitions.json`. Keep both files in sync when you add or change an entry. The notes in `beyond-academics-directory/data/README.txt` describe the data files.

## Deployment notes

- The site is served from a cPanel host. `.htaccess` sets the PHP handler.
- `storage/` must be writable by the PHP process so the visitor counter can save its state.
- `.well-known/acme-challenge/` is used for SSL certificate validation and should not be removed.
- The `.gitignore` excludes `competition_mail_config.php` and `storage/`. Check that it is correct before committing new config files.

## Notes

- Do not commit real passwords or secret keys. Keep them in environment variables or in an `environment.php` file outside the web root.
- The WordPress plugin reads its content from a Markdown source file, not from `competitions.js`, so changes to the competition data do not automatically reach the plugin.
