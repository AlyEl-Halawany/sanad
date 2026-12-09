# Sanad

An Arabic-first customer support inbox for Egyptian small and mid-sized businesses. Customers write in Egyptian Arabic; the desk answers in Egyptian Arabic, with the passages it answered from attached to every draft.

Sanad is built around the way a support agent actually works: one screen with the queue on the right, the conversation on the left, and a suggested reply that cites the knowledge base articles it used. Nothing on that screen was designed to look like a ledger.

Runs locally with SQLite and one command, or as a full stack with Docker Compose (MySQL 8, Redis, queue worker, scheduler and a Reverb websocket server). There is no hosted demo.

![The inbox with a grounded draft](docs/screenshots/02-inbox.png)

## What it does

**Intake.** Two signed channels: an inbound email webhook and the public support form. Both authenticate with HMAC-SHA256 over `timestamp.body`, reject a signature older than five minutes, deduplicate on the channel message id, and thread a reply onto the conversation it belongs to by `In-Reply-To`. A subject that reads as urgent raises the priority.

**Conversations and SLA.** First-response and resolution clocks are computed at intake from the policy that applies, using the Egyptian working week: Sunday to Thursday, 09:00 to 17:00 Africa/Cairo. A ticket that arrives at 16:50 on Thursday is not late on Friday, because the clock is stopped. A scheduled command records a breach once, points it at a supervisor and broadcasts it, so the row turns red on every open inbox instead of being discovered later.

**Knowledge base.** Articles are chunked on heading and sentence boundaries with overlap, indexed into embedded chunks, and re-indexed in one transaction whenever an article changes.

**Retrieval.** Two independent passes over the published chunks, fused:

| Pass | SQLite (tests, local demo) | MySQL 8 (production) |
| --- | --- | --- |
| Lexical | tf-idf over normalised chunk text | `FULLTEXT` index over normalised chunk text |
| Vector | cosine over 384-d embeddings stored as JSON | same |

The passes are combined with reciprocal rank fusion, then scored as a weighted blend with lexical evidence weighted above vector evidence. The vector side keeps its absolute cosine in that score rather than being normalised against the best hit, which is what lets `min_score` reject a question that shares nothing with the knowledge base instead of promoting the least-bad chunk.

Arabic normalisation runs before both passes: tashkeel and tatweel stripped, alef and hamza forms folded, teh marbuta and alef maksura folded, Arabic-Indic digits converted, then a deliberately light stemmer that strips the definite article and possessive and plural suffixes. `الاسترجاع`, `استرجاع` and `أرجّعها` end up close enough to find each other.

**Drafting.** The retrieved passages are turned into a reply by a grounded assembler that quotes the policy and cites the article. An OpenAI-compatible provider can be swapped in through a config value; the grounded assembler stays as the fallback when a provider fails, and the draft is flagged ungrounded when nothing was retrieved. Citations are one per article, capped at three, and only from passages scoring at least 65% of the best match.

**Evaluation.** `php artisan kb:evaluate` scores the retrieval stack against 26 Arabic golden questions and stores the run so the reports page can show it.

**Real time.** Laravel Reverb carries the socket layer, and it carries real work rather than a demo ping: a new conversation appears in the queue without a refresh, a new message lands in the open thread, an SLA breach raises its row, and a finished draft replaces the panel the agent is looking at. The inbox falls back to polling if the socket never connects.

![Knowledge base](docs/screenshots/03-knowledge.png)

## Retrieval numbers

Measured with `php artisan kb:evaluate` on the seeded knowledge base (14 articles, 26 questions):

| Metric | Value |
| --- | --- |
| recall@5 | 0.9615 |
| MRR | 0.8942 |
| citation precision@3 | 0.3333 |

Read the third number with its construction in mind: each golden question names exactly one correct article, so a top-3 list can contain at most one relevant hit, which caps citation precision at 0.33 for a retriever that puts the right article first every time. MRR is the honest measure of ranking quality here. The default embedder is a deterministic hashing embedder so the demo needs no API key and no network; pointing `SANAD_EMBEDDING_PROVIDER` at a real embedding model is the obvious next step, and the vector weight is already a config value.

## The schema

![Schema](docs/erd.svg)

Thirteen tables in four groups: identity (users, contacts), the inbox (conversations, messages, tags, conversation_tag, reply_drafts, canned_replies), SLA (sla_policies, sla_escalations) and the knowledge base (kb_categories, kb_articles, kb_chunks, evaluation_runs).

## Running it

### Locally, with SQLite

Needs PHP 8.3+ with the usual Laravel extensions and Node 22 for the assets.

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
npm install && npm run build

php artisan serve --port=8102          # the app
php artisan queue:work                 # draft generation
php artisan reverb:start --port=8090   # websockets
php artisan schedule:work              # SLA escalation and snooze wake-ups
```

Open http://127.0.0.1:8102 and sign in with `sara@sanad.test` / `sanad1234`. The seeder creates four agents, fourteen published articles for a fictional home-appliance retailer, fourteen conversations with Egyptian names and governorates, and six drafts produced by the real retrieval pipeline.

Port 8090 rather than the default 8080 is a local habit only; change `REVERB_PORT` and `REVERB_SERVER_PORT` if you prefer.

### The full stack, with Docker

```bash
cp .env.example .env
php artisan key:generate            # or set APP_KEY by hand
docker compose up --build
docker compose exec app php artisan migrate --seed
```

That brings up nginx on http://localhost:8000, php-fpm, MySQL 8, Redis, a queue worker, the scheduler and Reverb on port 8090. The `app` container runs migrations on boot when `RUN_MIGRATIONS=true`. Cache, queue and sessions live in Redis; the database is MySQL with `utf8mb4` and the `FULLTEXT` index the lexical pass needs.

### Tests and static analysis

```bash
php artisan test
vendor/bin/pint --test
vendor/bin/phpstan analyse
```

57 tests, 180 assertions. CI runs Pint, Larastan at level 6 and the suite on PHP 8.3 and 8.4, then a separate job migrates, seeds and evaluates against a real MySQL 8 service, because the lexical pass takes a different path there.

![Reports](docs/screenshots/05-reports.png)

## How it is put together

```
app/
  Actions/            one use case per class: record inbound, post reply, change status,
                      assign, add note
  Enums/              channel, status, priority, message direction and author, SLA kind
  Events/             ConversationCreated, MessageReceived, DraftReady, SlaBreached
  Http/Controllers/   thin: validate, authorize, delegate, redirect
  Jobs/               GenerateReplyDraft
  Models/             Eloquent models with relation and property types
  Policies/           conversation and article access
  Services/
    Channels/         thread resolver, inbound processors, signature verification
    Drafting/         DraftComposer, grounded assembler, OpenAI-compatible drafter
    Evaluation/       RetrievalEvaluator
    Knowledge/        normaliser, chunker, embedders, indexer
    Reporting/        DeskMetrics
    Retrieval/        lexical searchers, hybrid retriever, cosine similarity
    Sla/              BusinessClock, SlaCalculator, SlaMonitor
resources/
  js/live.js          the Alpine component that subscribes to Reverb
  views/              Blade, RTL by default, warm neutral palette
```

The controllers hold no business rules. Anything with a decision in it lives in `app/Services` or `app/Actions`, takes its dependencies through the container, and is tested directly rather than through HTTP.

## Configuration worth knowing

| Key | What it does |
| --- | --- |
| `SANAD_WEBHOOK_SECRET` | Shared secret for the signed intake endpoints |
| `SANAD_BUSINESS_TIMEZONE` | Timezone the SLA clock runs in, `Africa/Cairo` by default |
| `SANAD_EMBEDDING_PROVIDER` | `deterministic` (no network, default) or `openai` |
| `SANAD_RETRIEVAL_MIN_SCORE` | Below this blended score a passage is dropped |
| `SANAD_LEXICAL_WEIGHT` | Balance between the lexical and vector passes |
| `SANAD_DRAFT_PROVIDER` | `grounded` or `openai` |
| `SANAD_DEMO_EMAIL` / `SANAD_DEMO_PASSWORD` | Credentials the seeder creates |

## Screenshots

| | |
| --- | --- |
| ![Sign in](docs/screenshots/01-login.png) | ![Article](docs/screenshots/04-article.png) |
| ![English](docs/screenshots/07-inbox-english.png) | ![Public form](docs/screenshots/08-support-form.png) |

`scripts/screenshots.mjs` regenerates them; it needs `npm i -D puppeteer-core` and a local Chrome, and is not part of the build.

## License

MIT. See [LICENSE](LICENSE).
