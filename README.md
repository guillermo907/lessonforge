# Chalkraft

An English and Spanish teacher workspace. The application runs on PHP 8.2 and MySQL or MariaDB. It uses plain JavaScript, CSS and local fonts. No Composer, Node, build step, shell, queue, or cron job is needed on the host.

## Editable document pages

Worksheets and quizzes open as illustrated, editable pages with inline titles, passages, question text, choices and writing lines. Question settings open beneath the item. Other resource types use the same paper styles, with layouts for booklets, posters, knowledge organisers, rubrics, flashcards, leveled reading, songs and private drafts. Lesson slides retain their widescreen editing canvas and the lesson plan uses the document theme.

Choose **Design and settings** to change the theme, heading font or illustration style. Twelve resource themes offer botanical, coastal, mosaic, circular, gradient, collage, science, night-sky, mountain, minimalist, engineering-grid and ruled-paper designs. Each has its own typography, backgrounds and card defaults. The themes are bundled locally and require no AI credits. Painted and editorial artwork are bundled locally, including the six homepage illustrations. The document illustration picker can choose any of the 70 images without an AI request. Existing explicit slide and quiz image selections are retained. Page setup controls apply to the paper editor and print preview. Word, PDF, HTML, clipboard and PowerPoint exports use the same theme, illustrations and selected content; Word and PowerPoint retain editable native content and may paginate or position content differently.

## Media, games and school upgrade

**Existing sites must import workspaces.sql once before enabling the new features.** It creates eight tables without replacing the current users, lessons or other tables. Fresh installs get them from schema.sql. Retain your private runtime.php. The sections below describe earlier releases and their individual migration requirements.

### Media and the canvas

Open a lesson and select **Slides → Objects**. Add text, tables, images, audio, video and shapes. Drag an object to move it and its lower corner to resize it. Choose an obscured object with the layer selector. Use the arrow keys for small moves, Shift for larger moves, and Snap for a 1% grid. Numeric geometry uses 0–1000 across each slide axis. Lock, copy, move forward or backward and select a presentation entrance effect. Apply commits the group of changes to the lesson's autosave and undo history.

**Split into objects** makes independently movable copies of the title, text blocks, picture and check on a standard teaching slide. Use **Objects only** for a clean canvas. Turning it off shows the underlying structured slide again. Existing diagram and activity slides retain their structured layouts. Each slide supports up to 30 objects. Pictures share the existing lesson size limit.

**Media** opens the same workspace with the media panel expanded. Search local artwork, browse Wikimedia Commons, upload photos, animated GIFs, audio or video, record up to 90 seconds from a permitted microphone, or reuse saved clips. Review licensing and add attribution where required before using a search result. Online searches send the entered query to the selected site. YouTube search requires a YouTube Data API key. Link entry remains available without a search key.

For optional AI media set these values in the private PHP runtime array. Keep model IDs empty to disable the corresponding buttons.

- STUDIO_IMAGE_MODEL accepts a model at OPENAI_BASE_URL/images/generations that returns a base64 JPEG, PNG or WebP in data[0].b64_json for a 1024 × 1024 request.
- STUDIO_SPEECH_MODEL accepts a model at OPENAI_BASE_URL/audio/speech supporting MP3 output and the configured voice choices. Image and speech requests use the existing server-side OPENAI_API_KEY. Each successful request uses one regular generation. Provider pricing is separate. Requests run synchronously and allow up to 100 seconds.
- STUDIO_YOUTUBE_KEY enables the optional YouTube search. Keep keys on the server. The lesson editor can also create differentiated copies through the existing AI revision provider.

Enable PHP fileinfo and cURL. For the full upload allowance set upload_max_filesize to at least 12M, post_max_size to at least 14M and the database's max_allowed_packet above 16 MB. Audio, video and GIF uploads are stored as private database files immediately. Canceling the layout keeps the uploaded file in My media. The limit is 12 MiB per clip and 120 MiB per creator. Remove unused clips from My media. Supported playback depends on the browser and codec. Saved school copies receive access to the media they contain.

Presentations support animation, clips and interactive responses. Public slide views include static layers. Public links exclude private audio, video and GIFs. PowerPoint keeps static layers positioned and editable, with tables as text. Document formats reflow text and pictures. Use the signed-in presenter for clip playback and entry effects. Matching, labeling and sorting have editable answer banks. Provide one exact answer per line in block order. Sort tasks allow repeated answers.

### Games

Open **Games** to write a set, start from an existing lesson, worksheet, quiz or flashcard set, or generate flashcards with AI. New sets appear in My library. Pick one to four teams, a time limit and a round length. Quick quiz, memory pairs, matching, typing and team challenge run on one screen. Scores last for the round. Use **Host live** for the existing separate student-device classroom workflow. Flashcard sets become automatically scored choices in a live room. Teachers can also launch Games from the editor.

### School libraries

Create a school and invite an account by email address. Give the one-time code directly to that colleague. No invitation email is sent. The recipient signs in with the invited address and enters the code in Schools within seven days. A new invitation replaces the previous code. Owners can revoke invitations, change roles, remove members, restore revisions and withdraw an entire shared item with its discussion.

Publish a teaching copy from your library. Everyone in the school can see member emails, shared content, notes, answers and comments. Only publish material appropriate for the whole group. Email drafts and report comments are excluded. Viewers can discuss and keep copies. Editors and owners can work on a copy, save it in the regular editor, and return to the school review page to publish a new revision. Every publication checks its base version. If a colleague published first, take the latest copy and reapply your edits. Working copies remain independent after leaving or removal. This is asynchronous collaboration with version history.

## Editor and generation update

- Existing installations can import `folders.sql` once to enable folders. Fresh installations get both folder tables from `schema.sql`. The library still works without the folder migration. Use the full archive when updating from an older release and keep the private runtime configuration.
- Lesson, series and quiz drafts accept a teacher outline and vocabulary. Signed-in teachers can draft an outline with AI for one generation. Generating the resource is a separate request. Each full lesson includes objectives and practice materials.
- The browser requests newline-delimited JSON for AI tasks. Successful requests end with a result record. Errors after streaming starts arrive in an error record. The server reports actual provider output size, validation, retries and saving. Keep `AI_STREAMING` false for JSON-only providers. Some hosting proxies buffer responses until completion. Requests without streaming negotiation retain the JSON API.
- Click slide text to open the matching field. Drag slide titles or use the arrow keys on the title strip. Hold Alt while pressing an arrow to reorder. Each bullet is an editable block. Worksheet section headings and directions travel with the following question.
- Valid edits save after 1.3 seconds of inactivity. Undo and redo cover up to 30 changes during the editing session. In text inputs the browser handles keyboard undo. Ctrl/Cmd+S requests an immediate save. The tab can recover unfinished non-private resources. On a version conflict download the draft before reloading. The JSON draft is for reference and has no automated import.
- Page setup stays in this tab per account and resource. Showing an answer in the editor leaves the export setting unchanged. Select teacher keys or notes explicitly in Export. The assistant can use a single imported reference text for the current revision. Review extracted text before applying it.
- For local verification run `npm test`. For the separate browser suite, start `npm run dev` first, then run `npm run test:e2e` with Playwright resolvable by Node and Google Chrome installed. The test starts its own loopback PHP server and AI fixture, creates a unique temporary database on the development MySQL socket and removes that database after the run. It writes samples to `.dev/test-results/`.

## HostGator installation

1. **Set up the site.** In cPanel → Domains, verify the document root. Enable SSL and Force HTTPS Redirect for the domain. Use an empty directory such as `public_html/forge` or a dedicated domain's `public_html`. Back up any existing site and its hidden files first. Avoid overwriting another application's `.htaccess`.
2. **Select PHP.** In MultiPHP Manager choose PHP 8.2 or newer for the domain. Check that PDO MySQL, cURL with TLS certificates, mbstring, DOM, sessions, JSON and ZipArchive are enabled. DOM and mbstring are required for PDF downloads. Zip is needed for Office downloads only. Apache 2.4 must honor `.htaccess`, including mod_rewrite, Options, DirectoryIndex and Require. Allow outbound HTTPS to the API. If available, set the PHP request time limit to 120 seconds in MultiPHP INI Editor to allow time for the request and database writes.
3. **Create a database.** In cPanel → MySQL Database Wizard (or Database Wizard), create a new database and a dedicated user with a strong password. Add that user to this database with all privileges on this database only. Record both full names with the cPanel prefix. The host is usually `localhost`.
4. **Import the tables.** In phpMyAdmin select that database on the left, click Import, choose the included `schema.sql` and click Go. Verify that the tables were created and that `plans` contains three rows. The script creates missing tables and inserts missing plans without overwriting prices or user data. It does not migrate an incompatible older schema.
5. **Configure one file.** Copy `config/runtime.example.php` to `config/runtime.php`. Edit only the copy. Keep PHP strings quoted and escape apostrophes and backslashes inside them. Set the database fields, `APP_NAME`, and `BASE_URL` to the exact public HTTPS address, e.g. `https://school.example.org/forge` with no trailing slash.
6. **Connect AI.** Create an [OpenAI project API key](https://platform.openai.com/api-keys) with API billing enabled and paste it into `OPENAI_API_KEY`. Keep ChatGPT session cookies, account passwords and login tokens out of this file. Leave the default model and endpoint for the first test. Google settings and checkout URLs may stay empty.
7. **Upload.** Using cPanel File Manager or FTP over TLS, upload the contents of the distribution directly to the chosen directory. You can also upload the ZIP, extract it there and delete the uploaded archive. Confirm that `index.php`, `health.php`, `.htaccess`, `app/`, `assets/` and `config/` sit together. Enable Show Hidden Files to verify the two additional `.htaccess` files inside `app/` and `config/`. You may keep README and SQL offline.
8. **Place the live configuration.** Prefer the private location one directory above the domain document root, under `lesson-forge/config/runtime.php`. For a document root of `/home/willy/public_html`, this is `/home/willy/lesson-forge/config/runtime.php` even when the URL includes `/forge`. That location takes precedence across installations sharing the document root. Otherwise put the file in the application's protected `config/` folder. Use only one live copy. Permit the PHP account to read it and restrict others (typically 0600). Never commit it. If using a public location, test that visiting `/forge/config/runtime.example.php` gives 403 **before** adding secrets. Also verify that `/forge/schema.sql` is inaccessible. Adjust the prefix for your installation.
9. **Assign the owner.** Register with your email and password. Verify the account in phpMyAdmin and set its users.role to master_admin. For the existing Chalkraft installation, import roles.sql once before updating the PHP files. Assign the verified owner explicitly after importing it. Every public signup starts as teacher. Only the master admin can assign or revoke admin access. Admins can edit teacher plans. Role changes apply on the next request.

## Build and deploy updates

Run the following commands in Terminal on your Mac from the project directory.

```bash
cd "/Users/willy/Documents/ChatGPT/Lesson Forge"
npm run check
```

### Local development

On macOS or Linux, install Node.js/npm, PHP with PDO MySQL, and MySQL Server and client tools (on macOS, `brew install php mysql node`). From the project folder run:

```sh
npm run dev
```

Open http://127.0.0.1:8787 and sign in with `admin@chalkraft.test` / `ChalkraftLocal2026!`. This local-only master administrator has bundled example resources in the library. The command initializes an isolated, socket-only MySQL instance under `.dev/` and starts PHP on loopback. Press Ctrl+C to stop both services. Data and theme edits persist between runs. The development router denies access to configuration, database and private files. No production database or runtime config is used.

By default, `npm run dev` starts a private loopback provider that returns saved AI response samples. It uses zero external API tokens even if a key is present in the environment. The creation page identifies local testing mode.

- Select any of the 13 resource types, then click **Use a saved Water cycle sample**. The form fills Science, Grade 3, the Lagoon theme and practical sample settings. Both English and Spanish have saved water-cycle responses for lessons, series, worksheets, quizzes, booklets, knowledge organisers, posters, rubrics, flashcards, leveled reading, songs, parent emails and report comments.
- The lesson sample has up to ten teaching slides. The series sample supports the default three lessons with three teaching slides each, plus optional activity slides and original songs. The English worksheet bank supports all ten templates at the default five-question count, and the reading comprehension sample has up to ten questions. Both languages support all eleven quiz formats at the supported sample counts.
- The additional homepage examples include the fractions worksheet, an ancient Egypt quiz, solar-system flashcards, the forest fox reading passage and a whale song in English. Existing Spanish fractions, world history and water-cycle examples remain available in their supported formats.
- The local administrator's library receives upgraded presentation examples and ready-to-open sample resources once, alongside any existing teacher edits. The enhanced water-cycle presentation includes editorial illustrations, layout variations, an editable object canvas, a table, transitions, image matching, sequencing, polls and a chant. Use its **Present** button or remix the public example to edit it.
- The original grade-specific JSON files preserve previous AI quality-check content. New educational samples are authored, deterministic fixtures. Unsupported creation topics, imported creation source material and counts beyond supported banks return a local-sample error. Local editor requests support slide regeneration and insertion, question regeneration, original songs, prefilled activity templates, full resource revisions and AI differentiated copies. They use saved examples plus deterministic edits of the current document. Free-form instructions and reference files are not analyzed by a live model. The editor identifies the replay mode. Replay never falls back to a billable provider. Signed-in local replay allows repeated tests without the normal account rate or quota limit and records zero provider tokens.
- To call the actual provider explicitly, start with `CHALKRAFT_DEV_AI=live` and provide `CHALKRAFT_DEV_OPENAI_KEY` in the environment. This mode is billable. The dev server and its local fixtures are excluded from the HostGator ZIP. Public educational examples are included in the application so the gallery and example presentations remain available on the host.

The local packaging commands require Node.js, npm, PHP, zip and unzip. No npm install is necessary. HostGator only needs the PHP application.

| Command | ZIP created in the project folder | When to use |
| --- | --- | --- |
| `npm run build_hostgator` | `Chalkraft.zip` | New installations, UI or asset changes, changes spanning multiple app modules, or recovery from an older deployment. Includes the complete current application, SQL files and config example. The command `npm run build` is also an alias for this build. |
| `npm run build:ai` | `chalkraft-generation-update.zip` | Generation, editor, theme, and export changes on a site already upgraded to AI settings. Includes the matching PHP, CSS and JavaScript files. |
| `npm run build:auth` | `chalkraft-auth-update.zip` | Google sign-in, role-based authentication, session or health-check changes. Includes the shared editor files and the optional role migration. Requires a compatible current installation. |
| `npm run check` | None | Check PHP syntax before packaging or during development. |

Choose one build command based on the files changed. Use the full build if uncertain or if several areas changed. Each build checks first-party PHP syntax, creates a fresh ZIP and verifies its contents. The bundled PDF renderer is included with its dependencies and licenses. Existing locally generated ZIPs of the same name are replaced.

### Deploy a ZIP on HostGator

1. Back up the existing site files and database through cPanel. **First AI settings upgrade** — import `ai-settings.sql` in phpMyAdmin on your existing Chalkraft database before extracting the full `Chalkraft.zip`. This adds one settings table, five usage columns and a reporting index. Fresh installs already include these in `schema.sql`.
2. Open cPanel → File Manager and navigate to the current Chalkraft document root:

   ```text
   /home4/YOUR_CPANEL_ACCOUNT/lessonforge.jazzcoda.com/
   ```

   This is the directory containing `index.php`, `app/`, `assets/` and `config/`. If the domain changes, verify its document root in cPanel → Domains.
3. Upload only the ZIP generated by the chosen command.
4. Select that ZIP, click Extract and confirm the document root shown above as the extraction destination. Allow replacement of matching application files. Extract in place without deleting the existing site directories.
5. Once AI settings and roles are installed, routine updates need only the matching ZIP. For a legacy installation without those tables or roles, back up the database first and import `roles.sql` once before installing the auth or full update. For a new installation, follow the installation steps above.
6. Confirm the extracted files sit in their expected directories, such as `app/ai.php`. Remove the uploaded ZIP from the server after extraction.
7. Open [Chalkraft](https://lessonforge.jazzcoda.com), sign in, and run the smoke test below for the affected feature.

### Preserve the live configuration

Every build excludes `config/runtime.php`. The full ZIP includes `config/ai-defaults.php`, `config/runtime.example.php` and `config/.htaccess` within the config directory. Extracting any of these three ZIPs in place preserves the existing database credentials, Google OAuth client credentials, OpenAI API key, model and application settings.

The preferred private configuration location for the current deployment is:

```text
/home4/YOUR_CPANEL_ACCOUNT/lesson-forge/config/runtime.php
```

If you instead use the protected configuration within the document root, keep the existing file at:

```text
/home4/YOUR_CPANEL_ACCOUNT/lessonforge.jazzcoda.com/config/runtime.php
```

Always keep the active runtime file in place and keep a secure backup outside the document root. Never copy the example over an existing runtime file. If a future release adds configuration keys, merge just the new settings into that existing file manually. Check an archive before uploading it with `unzip -l Chalkraft.zip` (substitute the appropriate filename for partial builds).

## Master admin AI settings

Sign in as a master admin and open **Admin → AI settings** at `/admin/ai`. The same URL handles the form and the cost report. Each changed field adds a row to `ai_settings` with its old and new values, actor and UTC timestamp. The newest row per key wins. The page shows the last 50 changes. Invalid or stale submissions leave the stored settings intact.

| Setting | Default | Accepted values |
| --- | --- | --- |
| OPENAI_MODEL | gpt-6-luna | Provider model ID, up to 150 characters |
| REASONING_EFFORT | none | none, low, medium |
| MAX_OUTPUT_TOKENS | 8800 | 128 through HARD_MAX_OUTPUT_TOKENS, including reasoning per attempt |
| GLOBAL_CACHE | on | on or off |
| CACHE_TTL_HOURS | 24 | 1 through 720 whole hours |

The four groups cover lessons and series, standalone worksheets and quizzes, replacements, and easier/harder copies. Each blank override inherits its global field. A global field without a stored change uses the private runtime configuration, falling back to `config/ai-defaults.php`. The server enforces `HARD_MAX_OUTPUT_TOKENS` (16000 by default) on all calls. Set it in the private runtime file to customize the ceiling. Keep the API key there. Model IDs are checked for syntax. Choose a model available through your provider that accepts reasoning effort and structured output.

Easier and harder copies currently run entirely in PHP. Their settings are recorded for comparison, with zero provider tokens. A save affects subsequent requests and invalidates previous shared cache entries. In-flight jobs keep the settings they started with.

The cost panel groups completed and failed requests by action, model, reasoning effort and token cap. Today, 7 days and 30 days use UTC calendar days including today. Averages include earlier retry costs within their original job, zero-cost local copies and cache hits. Cache hit rate is hits divided by eligible lookups. Earlier records have unknown effort, cap and cache status. Cost estimates use current `AI_PRICES` rates per million tokens for regular input, provider-cached input, cache writes and output. Models with missing rates display a dash for affected costs. Add a rate row in private configuration for each additional model. Provider calls without reported usage may understate spend.

## Smoke test

Open Admin → Check service health, run the tiny request. The protected `health.php` endpoint checks configuration loading, access to the schema, Zip and a small Chat Completions call using the configured key and model. A healthy result is:

```json
{"config":true,"database":true,"zip":true,"openai":true}
```

Health checks require a signed-in admin and a valid CSRF token. The test uses a few provider tokens outside teacher quotas.

Use Suggest a topic, choose the resource language, and generate. Change a slide, save, then refresh. Regenerate a question. Toggle the answer key, try a student printout with it off, then a teacher download with it on. Search the library, duplicate the resource and delete the duplicate. Switch to Spanish and verify the navigation. Confirm that another teacher cannot access your editor URL or Admin.

For HTTP 500, check cPanel Errors, PHP modules, database credentials and Apache overrides. Clean URL failures often mean a missing dotfile or a parent site's rewrite rule. A model error after a successful health test can indicate a provider that lacks strict JSON schema support. A request cut off by the host may leave one temporary reservation. Check the library before trying again.

## Usage and editing

- Guests can prepare a brief. Sign-in is required to generate. The tab temporarily holds that draft in session storage during authentication or language changes. Check the restored brief and click Generate resource. The interface language and resource language are independent.
- Full lesson generates a slide deck, objectives, activities, an exit ticket, worksheet and quiz. Series requests three connected lessons and one shared worksheet and quiz. Standalone assessments include mixed questions. Each question has its own answer, so reordering also moves the key. The answer key is hidden initially.
- Edit directly and press Save. Enter each bullet, objective, activity or choice on its own line. Use three choices through Grade 2 and four from Grade 3 onward. Older questions may keep their original choice count. Fill in new answers in the key section. The final slide or question cannot be removed. Review answers after changing a prompt or choice. A stale editor cannot overwrite a newer saved version.
- Regenerate replaces only the selected item and saves it. Easier and Harder create separate resources from the current version. These operations and exports first save pending edits. Duplicate a resource before making changes if you need a previous version.
- Select a theme and save to keep it with the resource. Present opens the lesson in a 16:9 view. Use the arrow keys to navigate and Escape to close. New lessons have separate hook, vocabulary and activity fields. Legacy Activities remain editable as lines. Diagrams use two to six nodes and either one label per node or no labels. The app draws them locally.
- Choose Customize design to set the heading font, highlight color, vocabulary borders and alignment. Each slide can have its own layout, icon, highlighted phrase and YouTube link. A link is stored as a video ID and opens externally only when clicked. The editor does not load videos.
- Use the section menu to jump within a resource. Present from any slide and navigate by title, arrows or swiping. Exit questions and keys move together. Older free-form exit text remains editable.
- In a text field, use the ƒx menu to insert symbols, superscripts or subscripts. Select a fraction such as 3/4 and press ½ to format it. In comparison diagrams, ordinary fractions from 0 to 1 with denominators up to 24 get proportional bars. Keep their nodes in slash notation.
- The export section selector can isolate a single lesson, the slides, vocabulary, activity, exit questions, worksheet or quiz. Page breaks and answer line counts save with the document. Paper selection applies to print and Word.
- PowerPoint exports lesson content by default. Check the appendix option to add the worksheet and quiz. Standalone worksheets and quizzes export directly. Office viewers without SVG support may show diagram text instead. Keys and teacher notes are excluded by default. In PowerPoint, included teacher notes and exit answers go into the Notes pane. Other export formats show selected notes and keys in the document. An included worksheet or quiz answer key appears as a separate section. Check the switches before distributing files. Download PDF creates a real PDF attachment on the server, including the selected section, paper size, ink option, answer keys and notes. Print opens a separate browser view. PDF rendering uses the bundled [Dompdf 3.1.6](https://github.com/dompdf/dompdf/releases/tag/v3.1.6) release under its included licenses, with DejaVu fonts, local diagrams and no external requests or AI calls. The PDF uses a print-oriented layout compatible with the PHP renderer. Copy to Google Docs writes rich text for pasting in a document. Browsers may restrict clipboard access. If copying fails, select text in the print view. Word and PowerPoint downloads use server-generated Office Open XML. They can also be uploaded to Google Drive for opening with Docs or Slides. Long custom text may require slide layout adjustments.

## Plans, limits and cost

| Plan | USD per month | Allowance |
| --- | ---: | --- |
| Free | 0.00 | 5 per week |
| Pro | 6.65 | 100 per month |
| Max | 12.99 | 300 per month |

Paid prices are monthly equivalents billed annually. Change `plans.price`, `plans.allowance` or `plans.period` in phpMyAdmin and keep the plan codes unchanged. For example:

```sql
UPDATE plans SET price=6.65, allowance=100, period='month' WHERE code='pro';
```

Weeks start Monday at 00:00 UTC. Months start on the first at 00:00 UTC. Changing a user's plan in Admin immediately applies the current window and counts existing successes within it. Deleting work does not refund usage. An uncached generation, series, differentiated copy or single-item regeneration costs one unit on success. Manual edits, duplication, exports, failed requests and cache hits cost no units.

The generator compares slide content, checks, assessment prompts and exit tickets locally. The comparison uses wording and numeric patterns and can miss paraphrases. One uncached create or replacement makes one provider request. Repeated assessment prompts are removed only when the same kind of question remains in the section. The app logs quality warnings, highlights possible repetitions in the editor and excludes flagged output from the shared cache.

Each user may start six provider jobs per rolling minute, one in flight at a time. The database locks the user's row while checking and reserving quota. Abandoned reservations expire after five minutes. With global caching enabled, identical create requests without pasted source text share a result across accounts for the configured TTL. Each hit saves an independent editable copy and consumes no generation allowance. Cache keys include the brief, endpoint, resolved model, effort, token cap, prompt version and settings revision. Deleting the originating resource also deletes its cache entries.

Set `CHECKOUT_PRO` or `CHECKOUT_MAX` to a trusted HTTPS checkout URL to enable that link. Empty values disable checkout. No charges, subscriptions or payment webhooks run in this app. Confirm payment separately and change the teacher's plan in Admin.

The default [GPT-6 Luna model](https://developers.openai.com/api/docs/models/gpt-6-luna) supports Structured Outputs and costs $0.10 per million uncached input tokens and $0.50 per million output tokens at standard rates. The initial reasoning effort is `none`. An illustrative lesson with 1,500 input and 3,000 output tokens costs $0.00165 using the bundled example prices. Actual usage is recorded per generation. Use Admin → AI settings to switch models. A replacement `OPENAI_BASE_URL` must be a trusted HTTPS API root including the version, without `/chat/completions`. The server sends the configured key and teaching content there. Require Chat Completions, `max_completion_tokens`, strict `response_format.json_schema` and standard choices and usage fields. See [Structured Outputs](https://developers.openai.com/api/docs/guides/structured-outputs/). Each request has a 50-second timeout. The app records returned token counts even on failed validation. Validation can request a corrected response once. A failed validation does not consume a Chalkraft generation credit, but the provider may bill for both responses. Reported token usage is saved against the generation even when validation fails. Network failures may not return usage. For a cost audit use provider rates for each model with:

```sql
SELECT model, status, COUNT(*) AS jobs, SUM(input_tokens) AS input_tokens,
       SUM(output_tokens) AS output_tokens
FROM generations
WHERE created_at >= UTC_TIMESTAMP() - INTERVAL 30 DAY
GROUP BY model, status;
```

## Scope and safeguards

- Email/password authentication uses PHP password hashing, CSRF tokens, strict sessions and HttpOnly, SameSite=Lax cookies with Secure on HTTPS. HTTP is accepted only on loopback for development. Google login is optional. There is no email verification, password recovery, Drive authorization or direct cloud publishing. Throttling by IP and account does not prevent someone from creating many accounts. Set provider spending controls and monitor usage before opening public registration.
- Generation records contain hashes, model, token totals and status. The application does not log full prompts. Saved resources include the brief and pasted source for editing and differentiation. Copies preserve these fields. Avoid student identifiers and confidential content. Review AI output for accuracy, standards alignment, accessibility and appropriateness before use.
- JavaScript is required. Jobs run synchronously on shared hosting. Browser or hosting timeouts can interrupt long requests. The editor autosaves content and keeps session undo history. Published school copies have persistent revision history. Test the installed PHP version, database, Office viewers and provider with your own account before classroom use.
- The original illustrations are local SVGs. The original subject icon paths in `app/design.php` are available under [CC0 1.0](https://creativecommons.org/publicdomain/zero/1.0/). DM Sans and Fraunces are bundled with their open font licenses under `assets/`.
- Market research used the public [Chalkie homepage](https://chalkie.ai/en), [lesson planner](https://chalkie.ai/en/features/ai-lesson-planner), [classroom activities](https://chalkie.ai/en/features/ai-classroom-activities) and [pricing](https://chalkie.ai/en/pricing). The comparison confirmed the topic-to-editor-to-export workflow, five weekly free generations, and the yearly Pro equivalent of $6.65 with 100 monthly resources. The observed Max offer advertised 200 monthly resources with promotional pricing and $155.88 annual renewal. Chalkraft uses the requested 300 monthly allowance at $12.99. No reference-site code, assets or copy are bundled.

## Google sign-in

Create a Web application OAuth client in Google Cloud. Register the exact redirect URI `https://lessonforge.jazzcoda.com/auth/google/callback`. Set GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET in the private runtime.php. Both are required to display the button. For a new domain update BASE_URL and register the matching callback. Existing users sign in with their password once and choose Link Google from the profile menu. New Google accounts start as teachers.

## Phase 4 upgrade

Import `phase4.sql` into the existing database once before uploading the full HostGator build. Fresh installations can import `schema.sql` alone. The migration adds guest reservations, preferences, shares, a source-free cache, onboarding credits and settings. Existing users/resources/configuration are retained.

In Admin → Growth & themes set the guest daily budget (default USD 1), enabled themes and default appearance. Guest IP and device fingerprints have a combined rolling 5-request/7-day limit. The global daily budget uses a conservative reservation, includes failed requests with unknown usage and resets at UTC midnight. Unknown model prices prevent paid guest generation. After two recent guest attempts the page requires a basic arithmetic challenge. This is friction for casual abuse, and is not a hardened bot-detection service. Guest resources expire after seven days and are transferred upon account sign-in or creation. The existing plans and annual-equivalent prices are unchanged. The first five uncached creations per account are exempt from regular quotas.

The gallery includes original bundled bilingual example lessons. Published resources are opt-in and share links are revocable. Sharing with answer keys disabled also disables remixing to prevent exposing the answer key. Pasted source resources cannot be listed publicly. Copying to Google Docs and downloading Office files are available without Drive authorization. Google Classroom opens the standard share page. The pricing view calculates annual totals from the existing monthly-equivalent values. A separate monthly checkout price has not been configured. The legal and contact pages describe current application behavior, and seller-specific legal/refund terms should be supplied before accepting payments. Contact defaults to the existing admin email (or set CONTACT_EMAIL in runtime.php).

Use the full `npm run build_hostgator` command for this upgrade. Existing ZIP files are not refreshed until a build is run.

## Phase 3 · Teach live

On an existing Phase 4 installation, select the Chalkraft database in phpMyAdmin and import only `phase3.sql` once. This creates four new tables. New installations use `schema.sql` alone. Build with `npm run build_hostgator` and extract the full `Chalkraft.zip` beside the existing `index.php`. Keep the existing runtime configuration. The small AI and auth patches do not install live classes. No cron, socket server, third-party QR service or model calls are needed.

1. In the library or editor, choose **Teach live**. Select the slides and activities you want. A session uses a snapshot and leaves the original resource intact.
2. Optionally append up to 20 questions. Use one option per line, starting at 1 for correct option numbers. For matching, enter one term = definition per line. Enter ordered steps in the correct order. The server shuffles both formats.
3. Open the classroom. Project the QR code or share the displayed join address and seven-digit code. Students tap Join and receive a numbered seat without registering. Each browser session gets one seat per room. Use separate browser profiles on shared devices. Rejoin with the same code and cookies after a refresh.
4. Begin the presentation. Each seat can submit once per question. Expand responses only when comfortable showing them on the projector. Written responses and word clouds are visible on the teacher screen and are not automatically moderated. Close and reveal locks responses and shows available keys, poll results and the top ten scores. Next skips the reveal.
5. End and save the report. Reopen or print it under **Library → Live classes and reports**. The same page resumes active classes.

Every correct selection, complete set, matching or ordering task, Boolean decision or case-insensitive exact blank earns one point. Justifications are for discussion. Short responses, polls and clouds are unscored. Ambiguous saved multiple-choice keys fall back to discussion. Accuracy uses graded submissions only. Reports group nonnumeric incorrect fill-ins to avoid retaining student text. The top three wrong answers are counted for each graded item.

Sessions last two hours and allow 100 seats, including disconnected participants. Polling is roughly every 2.5 seconds for teachers and 3.5–4 seconds for students, slower in hidden tabs. Actual concurrency depends on hosting limits. Join limits are eight attempts per browser session and 150 per network address per minute, with temporary hashed buckets. Students should never submit personal information. The app requests no student identity. Raw responses and room-specific seat tokens are removed on completion. Expired sessions stop accepting joins and submissions immediately and are finalized on subsequent live requests without a worker. Server access logs and PHP session retention depend on hosting configuration. QR encoding uses the bundled Kazuhiko Arase library, with notices in `assets/qr-license.txt`.

### Public-site corrections

Deploy the full build for the public route and guest URL changes. Import `public-fixes.sql` in the existing database to restore the original Free plan of five generations per week (the paid plans and saved data are untouched). Guest links use opaque session-bound tokens. Previously issued numeric URLs always return HTTP 404, including in the originating session. Signing in with the original browser session still transfers unclaimed guest resources into the library. The examples are bundled source-free samples from the previous AI generation checks, including two translated assessments, and require no generation quota. Publish additional real lessons through **Share resource → List in public gallery** after reviewing the material.

The public contact email defaults to `support@lessonforge.jazzcoda.com`. Create the mailbox or forwarding address in cPanel and set `CONTACT_EMAIL` in private runtime configuration if you use a different Chalkraft mailbox. The public contact no longer falls back to an admin email.

The guest route and direct PDF export patch requires the full deployment ZIP. It adds no database migration or runtime configuration changes. The server must have PHP DOM and mbstring and a writable system temporary directory for PDF rendering.

## Phase 2 · More teaching resources

The full upload adds booklet, knowledge organiser, poster, rubric, flashcards and leveled reading (three passages covering the same material, vocabulary and shared questions). They use type-specific editable fields and the existing PDF, Word, PowerPoint and HTML exports. Flashcards expose the backs through the answer-key switch. The worksheet template selector supports mixed, sorting, mystery, exam, fluency, cloze, matching, sequencing, labeling and true/false with justification. Structured item lists and word banks are editable, included in exports and shuffled in code where applicable.

More options includes EAL/ELL, special needs, gifted, easier and harder generation profiles. The editor can also make local scaffolded copies using these profiles with no additional AI tokens. All new creates use the existing single JSON request, configured model, action-level overrides, token cap and usage logging. The existing share cache excludes any imported or pasted source text. The new prompt version invalidates previous cache keys. The original four resource types and existing saved JSON remain supported.

Import a text-based PDF (up to 10 MB, first 80 pages) using bundled PDF.js in the browser, or upload a DOCX or TXT (up to 10 MB). Direct public HTTP(S) article URLs are extracted server-side with DNS pinning, private-network blocking, no redirects, request size/time limits and a per-session rate limit. Import extracts up to 10,000 characters into the source box for review. Scanned PDFs need OCR externally, and password-protected, redirecting, or authenticated documents may need manual text paste. No AI OCR or paid extraction service is used. PDF.js is bundled under its included Apache license.

The curriculum selector starts with Mexico SEP/NEM phases 2–6 and all four formative fields, followed by a starter selection of Common Core and NGSS standards. The NEM entries are field/phase-level summaries with internal identifiers, not exhaustive official PDA codes. Teachers can enter additional specific standards in the objective field. Selected standards are mapped to content and shown in the editable resource and full export. Sources: [SEP synthetic programmes](https://educacionbasica.sep.gob.mx/programa-sintetico-de-la-fase-3-a-6/), [Common Core fractions](https://www.thecorestandards.org/Math/Content/NF/), [NGSS Earth systems](https://www.nextgenscience.org/dci-arrangement/ms-ess2-earths-systems).

Deploy using the full build. Phase 2 stores new data in the existing JSON columns and needs no new SQL or runtime keys. Ensure Apache serves .mjs as JavaScript (the included .htaccess does this) and PHP has DOM, ZipArchive, cURL and mbstring.

## Phase 5 · Classroom differentiators

- **Songs and chants.** Choose Song / chant for a standalone resource or check Include a song or chant for each lesson during lesson or series creation. Lyrics are returned in the same JSON response. Existing lessons can generate or regenerate their own lyrics using the replacement AI settings and one generation, or accept manually written lyrics. Edit every verse and chorus. Open the player on the resource, public preview, presentation or teacher live-class screen. The player provides three original sing-along melodies and four familiar public-domain tunes, with Martinillo / Frère Jacques selected by default. The melody preview plays the unadapted tune. Generated lyrics target the repeating 8/6/12/6 syllable pattern of Martinillo. The guide retains the melody's pitches and adapts syllable phrasing to estimated English or Spanish syllables, harmonizes each tune with a built-in accompaniment, and highlights the words after a four-beat count-in. Choose a melody, accompaniment (slow piano, piano with upright bass, or rhythmic piano with bass), key, tempo and playback mode (full, melody only or backing only). A compact local library of recorded Steinway B piano notes and upright bass plucks uses two piano touch layers, alternating bass takes, close chord voicings and gentle release tails. Samples are loaded only on playback or WAV export; the same performance drives MIDI downloads. The included CC0 instrument credits are available in the player. These settings save with the song. Download a MIDI sequence or a PCM WAV file using the same arrangement. Downloads and playback occur entirely in the browser and use no AI or generation credits. No synthesized vocals are produced. PDF, Word, PowerPoint and HTML exports include lyrics.
- **Family communications and report comments.** Signed-in teachers can choose Parent email or Report comment and describe anonymized evidence. Each successful draft counts as a generation, even during onboarding. The generators use the assessment creation settings, with a ceiling of 900 output tokens (lower admin/config caps still apply). Drafts are editable, downloadable and can be copied to the clipboard. The app never sends messages automatically. These resources cannot be shared publicly, remixed through public links, presented in a live class or cached across users. Avoid names and other identifying information in the AI request.
- **Class tools.** Open the Class tools navigation link to run a countdown timer with presets, pause/reset, optional chime and fullscreen; randomly pick names without replacement; and form balanced randomized groups by group count or maximum size. The roster stays in the current browser tab. The tools use no server-side AI, accounts or database records.

Phase 5 requires the full ZIP and no database migration or runtime settings changes. Existing stored resources remain valid because song fields are additive. The Web Audio and timer chime require a browser user interaction, and WAV export uses OfflineAudioContext. MIDI works with standard MIDI players and DAWs. The prompt version is bumped for new AI content and existing quota/accounting applies.

## Theme studio

Import the current `theme-studio.sql` into an existing database to enable palette and site appearance publishing. The script can be imported again if you installed an earlier version. Fresh installations already include these tables in `schema.sql`. Master admins can set workspace navigation, border widths, corner radius and panel shadows under **Admin → Appearance**. The additive migration preserves users, resources, plans and existing preferences.

Open **Admin → Theme studio** as the master administrator. There are eight app-wide themes:

- Light: Cobalt Porcelain, Botanical Press, Terracotta Atelier, Linen & Brass.
- Dark: Midnight Studio, Chalkboard, Electric Plum, Classic Midnight.

Each has independent background, surface, text, primary accent, secondary accent, highlight and muted text. Each theme also has its own background style and pattern. All app colors are derived automatically, with contrast corrections shown under affected inputs. The studio previews changes directly on the page by default. Turn off preview to return to your personal theme. Edit colors with the picker or HEX fields, then Publish palette. Reset to standard loads the stock colors into the draft and can be published. Set as default theme changes the fallback for visitors without a saved preference. Teachers and guests can select an app theme from the eight choices in the appearance menu. Legacy theme IDs map to their closest remaining theme, and old independent appearance-mode preferences are ignored. Per-resource slide/export themes remain separate.

Palettes are stored in MySQL with optimistic revision checking and the last editor/time. Publishing changes the palette for everyone using that preset on their next page load. Guest preferences are local to the browser, signed-in preferences are stored with their account. The old growth settings page still controls the guest budget. No prices, limits, resource schemas or runtime secrets change. Deploy with the full HostGator ZIP.

The light themes use distinct typefaces and patterned backgrounds. Choose a background pattern under **Admin → Palettes**. The theme default follows its background style. You can select No pattern or explicitly choose a pattern for that theme. Saved selections and published custom colors carry forward. To use the revised defaults for a customized theme, choose Reset to standard and publish.

### Google profile picture

Import `google-profile.sql` once in the existing database. Fresh installs already include it in schema.sql. Google sign-in requests the basic profile scope alongside email and OpenID. Sign in again with Google (or use Link Google) to load the verified account's profile picture. The photo URL is saved separately from login identifiers. Email-only accounts and unavailable images retain their initial. No runtime keys change.

## App branding

Chalkraft is the current product name. The existing private `lesson-forge/config/runtime.php` location, database, document root and OAuth callback remain compatible. Existing runtime values `Lesson Forge` or `LessonForge` resolve automatically to Chalkraft, so extracting the new full ZIP updates the visible name immediately. New installations use `APP_NAME => 'Chalkraft'`. Keep the current BASE_URL and Google redirect URI until you move the domain. Change the contact address only after configuring a replacement mailbox.

Each app theme also has a Background style option in Theme Studio. Select Gradients or Solid colors, preview, and publish. The preference is stored alongside the seven palette colors in the existing theme record. Classic presets default to solid. Existing modern presets default to gradients. Resource slide/export styling is independent.

The creation workspace uses a separate five-link sub-navigation, with Upgrade and Admin in the account area. The onboarding checklist counts its original five tasks, supports quick resource selection, and can be dismissed per browser and account. The resource types have distinct local icons and descriptions, and example topic chips populate the topic field.

### Homepage resource showcase

For an existing installation, import `showcase.sql` in phpMyAdmin to enable the layout selector. Fresh installations include the field in `schema.sql`. The public homepage defaults to a swipeable carousel. Under **Admin → Growth settings → Homepage resource showcase**, choose Carousel or Grid and save. The six illustrated starters prefill the creation form. Teachers can review the settings before spending a generation.

### Planning and reusing lessons

- **Create** guides lessons, lesson series and quizzes through Topic, Refine/Setup and Theme. Set the reading level independently of grade, select slide counts (1–35) or series lengths (2–25 lessons with 1–10 slides each), and choose the resource theme and font. Worksheets support 1–30 questions. Quizzes support 5–35 questions with selectable multiple-choice, multiple-answer, true/false with justification, fill-in, matching, ordering, sorting, diagram-labeling, original-illustration matching, poll and short-answer formats. These are request bounds. Large generations can exceed the administrator's token ceiling or hosting timeout. For long units, assemble existing lessons instead.
- **Source text** imports text from a PPTX in slide order using PHP ZIP and DOM. Uploads are limited to 10 MB and the first 10,000 characters. Embedded media, speaker notes and scanned text are excluded. A YouTube link attaches to the first slide. Paste a transcript separately for video-specific teaching content.
- **Library** filters by type and sorts by recency or title. When at least two full lessons exist, expand the series builder. Pick and reorder 2–25 same-language lessons from the most recent 250. The first provides the grade, subject and design, the last provides the assessments. Review these for alignment. The existing 400,000-byte resource size limit applies.
- **Editor → Settings** saves lesson worksheets, quizzes and vocabulary decks independently. Reuse a lesson as source to open a new draft based on its objectives, opening, slide text and vocabulary. Choose a different output type before submitting. Draft handoff uses browser session storage. Saved designs under Customize design are per account on the current browser and store only style choices and names.
- Assembly, extraction and design changes use no AI. Submitting a new draft or using Edit with AI on a slide or question uses the usual generation rules and limits. No new SQL or runtime keys are required for this update on an up-to-date installation.


## Guided creation and resource revisions

The creation form retains the current draft when moving between steps. Signed-in teachers can select one of their own lessons or series as the starting source; the server resolves its saved content and checks ownership before sending any generation request. The resource assistant applies whole-resource edits using the configured replacement AI settings, generation quota and optimistic version checks. Page setup in the export controls applies to PDF, Word and browser print, including orientation, name/date lines, response keys, margins, text size and line spacing. Standalone quizzes can be presented with question navigation and answer reveal, or used in the existing live class flow. Image-matching questions draw from the bundled original illustrations. The comparison and unverified reference features are documented in CHALKIE-COVERAGE.md.

## Slide editor update

- Lesson and series creation show draft slides as complete objects arrive from a streaming provider. The preview resets on retry. Only validated resources enter the library.
- Choose **Slides**. Drag a thumbnail to reorder it. The strip moves below the toolbar on phones. Click text to open the inspector. While **Edit slide** is active, click the heading, a block or the quick check to type on the canvas. Enter commits the edit and Escape restores the original text.
- **Add slide** inserts after the selected slide. Choose a blank layout or supply a topic and use one generation. For a table, each block is a row and a vertical bar separates cells. **Slide actions** holds copy, paste, skip and removal. Copies stay inside this open editor. Skipped slides stay in the working document and private notes.
- **Images** accepts the bundled artwork or a JPEG, PNG or WebP up to 8 MB. The browser fits a copy onto a 640 × 480 JPEG canvas. The saved copy is limited to 48,000 base64 characters and counts against the existing 400,000-byte document limit. Upload only images appropriate to share with everyone who can access the lesson. The image bytes are omitted from AI revision requests.
- During lesson refinement, select **Add two activity slides** to reuse an activity sequence or discussion and a quiz or exit question. The activities are additional to the requested teaching slide count and use the same generation.
- **Add activity** offers editable templates or a copy of a quiz question. Set the solution before saving a scored activity. Use one correct answer per line for multiple selections. For ordering, put shuffled items in blocks and the correct items in order on separate answer lines. Exact option matches support automatic scoring in Teach live. Other tasks can be discussed and checked by the teacher. Whole-resource AI revisions keep manually inserted activities in the corresponding lesson.
- **Start here** presents from the current slide. Choose options on the board or tap steps in sequence. **Reveal answer** shows the prepared solution. Moving to another slide resets it. **Presenter view** opens separate teacher controls and notes. Move that window to a private monitor before showing students the main screen. Read-aloud depends on available browser voices.
- Download a private notes PDF under **Teacher notes**. **Export → Slides** offers explicit answer slides. They are off by default. Text, tables and card layouts reflow into document blocks for export. PowerPoint supports the fade and push transitions. The existing Drive setup is required for Google Slides.
- The slide update uses optional fields in the resource JSON and requires no new database schema. Existing sites missing library folders still need folders.sql. Deploy the complete ZIP and preserve the site's private runtime configuration.

### Traditional melody references

The bundled note sequences use traditional melodies, with newly written accompaniment and browser-generated sound. No commercial recordings, modern arrangements, or published song lyrics are embedded.

- **Twinkle / Alphabet song** (Ah vous dirai-je, maman), a traditional French air documented in [Jean-Baptiste Cardon’s public-domain variations](https://imslp.org/wiki/Variations_on_%27Ah_vous_dirai_je%2C_maman%27_%28Cardon%2C_Jean-Baptiste%29).
- **Frère Jacques**, represented in the public-domain 1916 [French Plays for Children](https://www.loc.gov/item/16002207/) and identified as a [public-domain traditional tune](https://www.hymnary.org/tune/frere_jacques_french).
- **Mary had a little lamb**, documented as an [old public-domain melody](https://www.hymnary.org/tune/mary_had_a_little_lamb).

- **Ode to Joy**, familiar theme from Beethoven’s Ninth Symphony, [public-domain tune reference](https://www.hymnary.org/tune/hymn_to_joy_beethoven).
# lessonforge

## Historical image sources

wwiverdun — https://commons.wikimedia.org/wiki/File:Bataille_de_Verdun_1916.jpg

wwisomme — https://commons.wikimedia.org/wiki/File:British_39th_Siege_Battery_RGA_Somme_1916.jpg

wwiargonne — https://commons.wikimedia.org/wiki/File:American_troops_going_forward_to_the_battle_line_in_the_Forest_of_Argonne._France%2C_September_26%2C_1918._-_NARA_-_530748.jpg

wwiitobruk — https://commons.wikimedia.org/wiki/File:Matilda_tanks_on_the_move_outside_the_perimeter_of_Tobruk%2C_Libya%2C_18_November_1941._E6600.jpg

wwiinagasaki — https://commons.wikimedia.org/wiki/File:Nagasakibomb.jpg

civilfairoaks — https://commons.wikimedia.org/wiki/File:Tidball%27s_Battery%2C_near_Fair_Oaks%2C_Va._-_Lt._Robert_Clarke%2C_Capt._John_C._Tidball%2C_Lt._William_N._Dennison%2C_and_Capt._Alexander_C.M._Pennington.jpg

civilatlanta — https://commons.wikimedia.org/wiki/File:%22Atlanta%22_%28Confederate_Ram%29_on_James_River_after_capture_%284267033696%29_%28cropped%29.jpg

mexdecenatragica — https://commons.wikimedia.org/wiki/File:Decena_tr%C3%A1gica.JPG

mexmadero — https://commons.wikimedia.org/wiki/File:MaderoArrivesDecenaTragica.JPG

mexinsurrectos — https://commons.wikimedia.org/wiki/File:Insurrectos_%26_their_women%2C_Mexico_%28LOC%29.jpg

### Saved image collections

Master admins publish the available collections under Admin → Appearance → Saved image styles. Teachers can choose a style during theme selection and in the resource editor. Automatic can combine enabled styles. A fixed selection uses matching local pictures or leaves the space empty. Uploaded photos, diagrams and assessment images with answer keys are separate. No additional AI request is needed for the collection picker. To add a collection, register its ID, labels and example in ART_COLLECTIONS, assign file keys in artCollection(), update UI_DEFAULTS, and add subject equivalents in EDITORIAL_ART where applicable.
