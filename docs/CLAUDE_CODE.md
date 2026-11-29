# Use Claude Code with this kit

Follow these steps to install an app from this kit and work on it in Claude Code. Claude Code is the terminal and IDE agent.

The commands below come from this repository, the [TappAiPlugins README](https://github.com/TappNetwork/TappAiPlugins), and [Claude Code's MCP docs](https://code.claude.com/docs/en/mcp). When this page and the repository disagree, follow the repository.

## What you need

- PHP 8.5 or newer, Composer, Bun, and a coverage driver such as Xdebug. Laravel Herd provides PHP and Composer on a Mac.
- Claude Code, installed and signed in.
- Access to the TappNetwork GitHub organization. You need it for Tapp's private skills, and for repositories that Tapp Apps creates.

## 1. Get a project

Use the Laravel installer or Herd for a new app. Both install the stable release. Composer is the other way to install that same release.

### A repository that Tapp Apps created

Clone the repository. This kit uses SQLite locally. `database/.gitignore` ignores `*.sqlite*`, so the database file is not in the clone. Create it before `composer setup`. `composer setup` migrates, and that command needs the file.

```bash
git clone https://github.com/TappNetwork/<app-name>.git
cd <app-name>
touch database/database.sqlite
composer setup
composer dev
```

`composer setup` copies `.env` when it is missing, generates the app key, migrates, installs Bun dependencies, builds assets, and seeds. The seeder prints the admin email and password once, in the terminal, when it creates that user.

### A new app with the Laravel installer

```bash
laravel new my-app --using=tapp/tapp-filament-starter-kit
cd my-app
composer dev
```

The installer runs the kit's post-create hook. That hook generates the app key, creates the SQLite file, migrates, and seeds. The seeder prints the admin email and password in the terminal.

### A new site in Laravel Herd

Create a new site. Choose **Custom...** as the starter kit, and enter `tapp/tapp-filament-starter-kit`.

A Herd install runs the seeder. The seeder prints the admin email and password in the terminal.

### A new app with Composer

This installs the latest stable release from Packagist:

```bash
composer create-project tapp/tapp-filament-starter-kit my-app
cd my-app
composer setup
composer dev
```

`composer create-project` runs `post-create-project-cmd`. That script generates the app key, creates the SQLite file, migrates, and seeds. Copy the admin email and password from that output. `composer setup` seeds again. The second seed keeps the existing password and does not print it.

### Sign in

The default admin email is `admin@dev.com`. Sign in at `/app/login`. The admin panel is at `/admin`. Only a user with the Admin role can open `/admin`.

To choose the email and password, set `ADMIN_EMAIL` and `ADMIN_PASSWORD` in `.env` before you seed. Leave `ADMIN_PASSWORD` empty to generate a password. The [post-install checklist](POST_INSTALL.md) has the rest of the local setup.

Run `composer test` to confirm the install. That command runs type coverage, line coverage, Pint, Rector, and PHPStan.

## 2. Open the project in Claude Code

Run `claude` in the project folder. Accept the workspace trust prompt. Claude Code reads project MCP servers from `.mcp.json` only after you trust the folder.

The kit already includes the files Claude Code reads.

`CLAUDE.md` is written by Laravel Boost. It includes the Laravel, Filament, and Pest guidelines, plus Tapp's rules from `.ai/guidelines/tapp.md`.

`.claude/skills/` holds the skills named in `boost.json`:

- `configure-nightwatch`
- `deploying-laravel-cloud`
- `deploying-to-cloud`
- `filament-development`
- `infer-conventions`
- `laravel-best-practices`
- `medialibrary-development`
- `tailwindcss-development`
- `testing-best-practices`

`.mcp.json` registers two servers. `laravel-boost` runs `php artisan boost:mcp`. `nightwatch` is the HTTP server at `https://nightwatch.laravel.com/mcp`. Claude Code asks you to approve servers from `.mcp.json` in an interactive session. Approve `laravel-boost`. Approve `nightwatch` when you use Nightwatch.

Do not edit `CLAUDE.md` or the skill folders by hand. Boost writes them again.

`composer update` runs `php artisan boost:update`. That run refreshes the guidelines and the skills already listed in `boost.json`. It does not prompt you to add new packages. Composer runs the command non-interactively. To add guidelines or skills from a package that is not in `boost.json` yet, run `php artisan boost:update` in your own terminal and select the package. `--discover` is the default for that command.

Before Claude opens a pull request, have it run `composer lint`, then `composer test`.

## 3. Connect Claude to the app server

This step is optional. Use it when you want Claude to query the running app.

The kit registers a read-only MCP server at `/mcp/app` in `routes/ai.php`. The server class is `App\Mcp\Servers\AppServer`, from `tapp/filament-mcp`. Its name is `App`. The only tool is Application Summary Tool. A successful call returns the application name and the number of users. The tool does not change data.

Only a user with the Admin role can open the token page. The app panel does not serve it.

1. Sign in at `/app/login`. Open `/admin`. Open the user menu and choose **API tokens**.
2. Create a token. Name it, and check **Application Summary Tool**. Copy the token when the page shows it. The page shows that value once.
3. On the same screen, copy the setup prompt or the JSON config. The URL on the page is `APP_URL` plus `/mcp/app`.

Paste the setup prompt into Claude Code. Give Claude the token through its secure input, or through the JSON config. Do not paste the token into the chat.

You can register the server yourself instead. Run the command in your terminal, in the project folder, outside a Claude chat. Keep the token out of the repository. Local scope is the default, and it stores the server in your user config for this project. Do not pass `--scope project`. That scope writes the token into `.mcp.json`.

`composer dev` runs `php artisan serve`, which listens at `http://127.0.0.1:8000`. `.env.example` sets `APP_URL` to `http://localhost`, with no port. The API tokens page builds its URL from `APP_URL`. When that URL is not the address you open in the browser, use the browser address in the command, with `/mcp/app` at the end.

```bash
claude mcp add --scope local --transport http app <url> \
  --header "Authorization: Bearer <token>"
```

Replace `<url>` with the server URL. Replace `<token>` with the token you copied. The name `app` is only the label Claude Code uses for this server. You can pick another name. A token can call only the tools you checked.

## 4. Install Tapp's shared skills

Tapp's shared skills are in the private `TappNetwork/TappAiPlugins` marketplace. Run these commands in a terminal:

```bash
claude plugin marketplace add TappNetwork/TappAiPlugins
claude plugin install tapp-skills@tapp-ai-plugins
claude plugin install tapp-brain@tapp-ai-plugins
claude plugin install tapp-clients@tapp-ai-plugins
claude plugin install tapp-clickup-field-guide@tapp-ai-plugins
```

Installing these plugins in Claude Code does not install them for Claude.ai or Cowork. An organization admin adds `TappNetwork/TappAiPlugins` under **Organization settings**, then **Plugins**. That setting is separate from Claude Code.

## 5. Deploy

To host the app on Laravel Cloud, follow [Deploy the starter kit on Laravel Cloud](LARAVEL_CLOUD.md).

This kit also includes the `deploying-laravel-cloud` and `deploying-to-cloud` skills. Claude Code can use them with the Laravel Cloud CLI.

Steve approves merges and deploys of Tapp repositories. The weekly auto-update is the exception. That workflow merges a dependency update when the checks pass. It does not run on this starter kit repository.
