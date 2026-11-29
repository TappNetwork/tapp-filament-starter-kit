# Start a new app with Tapp Apps

Open Tapp Apps in the Grok Bot app. You describe the app. After you say yes, Tapp Apps creates a private TappNetwork GitHub repository. It then launches a cloud agent to install this kit and build the first screens. You get a draft pull request to review.

Watch the explainer: [Tapp Apps explainer](media/tapp-apps-explainer.mp4) (1 minute 41 seconds).

Use Tapp Apps for a new Laravel and Filament app that needs a login, an admin area, and screens that manage records. Change an existing client app in that client's repository.

## Before you ask

Have these three things ready:

1. A short app name, used for the repository, such as `client-portal`.
2. Who the app is for. Name the client or the internal team, and who signs in.
3. The first two or three screens. For each screen, name the record, its main fields, and the panel. Use the `app` panel for end users and the `admin` panel for Admins.

A new TappNetwork repository is visible to the team.

## Ask for a new app

Open Tapp Apps in the Grok Bot app. Describe the app in plain language. Include the name, the audience, and the first screens. You can copy one of these prompts and change the details.

**Internal tool.**

> Start a new app called time-off. It's for Tapp Network staff. I need an app-panel screen where people request time off, with dates, a type, and a note, and an admin-panel screen where managers approve or decline those requests.

**Client app.**

> Start a new app called acme-portal for Acme. Their staff sign in. The first screens are an admin Users list, and an app-panel Projects list with name, status, and due date.

**Detailed request.**

> Start a new app called inventory for the warehouse team. They sign in to the app panel. I need a Products screen with SKU, name, and quantity, and a Locations screen with name and aisle. Admins also need those screens in the admin panel.

Tapp Apps confirms the plan and asks for your yes before it creates the repository.

## What happens next

After you say yes, Tapp Apps does the following:

1. Tapp Apps creates an empty private repository in TappNetwork, named after the app.
2. Tapp Apps launches a cloud agent on that repository.
3. The agent installs this kit, commits the clean install, and runs `composer test`.
4. On a new branch, the agent adds the first screens and opens a draft pull request. It leaves that pull request unmerged.

You get the draft pull request link and a short list of what the screens do.

The kit includes two panels. `/app` is where people sign in. `/admin` is for users with the Admin role. The kit also includes user management, roles, and the checks that `composer test` runs.

## Review the draft and ask for more

Open the draft pull request and check that the screens match what you asked for. To change something, message Tapp Apps in the Grok Bot app. Tapp Apps opens another draft pull request.

Steve approves every merge and every deploy. The weekly auto-update is the exception. That workflow merges dependency updates when the checks pass.

## Run the app on your computer

You can start the same kit on your own computer. You need PHP 8.5 or newer, Composer 2, Bun, and a coverage driver such as Xdebug. Laravel Herd on a Mac provides PHP and Composer.

Use the Laravel installer or Herd. Both install the stable release.

With the Laravel installer:

```bash
laravel new my-app --using=tapp/tapp-filament-starter-kit
cd my-app
composer dev
```

In Laravel Herd, create a new site, choose **Custom...** for the starter kit, and enter `tapp/tapp-filament-starter-kit`.

The installer generates the app key, creates the SQLite file, migrates, and seeds.

To install the latest stable release from Packagist with Composer:

```bash
composer create-project tapp/tapp-filament-starter-kit my-app
cd my-app
composer setup
composer dev
```

`composer create-project` runs `post-create-project-cmd`, which generates the app key, creates the SQLite file, migrates, and seeds. Copy the admin email and password from that output. `composer setup` seeds again. The second seed keeps the existing password and does not print it.

The default admin email is `admin@dev.com`. To choose the email and password, set `ADMIN_EMAIL` and `ADMIN_PASSWORD` in `.env` before you seed. Leave `ADMIN_PASSWORD` empty to generate a password.

Sign in at `/app/login`. Open `/admin` for the admin panel. Only a user with the Admin role can open `/admin`. Run `composer test` to confirm the install.

For Nightwatch, queues, and other local setup, see the [post-install checklist](POST_INSTALL.md). To host the app on Laravel Cloud, follow [Deploy the starter kit on Laravel Cloud](LARAVEL_CLOUD.md).

## Rules

- Get a yes from the requester before Tapp Apps creates a repository.
- Steve approves every merge and every deploy, except the weekly auto-update dependency merge.
- Do not change a repository's visibility without Steve's yes.
- Do not use this kit to change an existing client app.
- Do not add a dependency or a new top-level folder under `app/` without approval.
- Never put a secret, token, or license key in chat.

The public kit is [TappNetwork/tapp-filament-starter-kit](https://github.com/TappNetwork/tapp-filament-starter-kit). When this guide and the repository disagree, follow the repository.
