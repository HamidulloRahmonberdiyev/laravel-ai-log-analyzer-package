# Laravel AI Log Analyzer

AI-powered analysis of Laravel log entries with optional **Telegram** delivery, **queue**-friendly processing, **rate limiting**, and an **AI Debugging Chat** (natural-language questions using recent log output and migration filenames).

**Requirements:** PHP `^8.2`, Laravel `10.x`, `11.x`, or `12.x`.

---

## Installation

```bash
composer require hamidullo/laravel-ai-log-analyzer
```

If Composer reports **no stable release** matching `minimum-stability: stable`, either:

- require the development branch explicitly:

  ```bash
  composer require hamidullo/laravel-ai-log-analyzer:dev-main
  ```

- or relax stability (e.g. `minimum-stability: dev` with `prefer-stable: true` in your app’s `composer.json`).

The package auto-registers `Hamidullo\AILogAnalyzer\AILogAnalyzerServiceProvider` via Laravel’s package discovery.

Publish the configuration (optional but recommended):

```bash
php artisan vendor:publish --tag=ai-log-analyzer-config
```

This copies `config/ai-log-analyzer.php` into your application.

---

## Quick start

1. **Environment** — set at least:

   ```env
   AI_LOG_ANALYZER_ENABLED=true
   AI_PROVIDER=ollama
   ```

   For **OpenAI** (example):

   ```env
   AI_LOG_ANALYZER_ENABLED=true
   AI_PROVIDER=openai
   OPENAI_API_KEY=sk-...
   ```

   For **Ollama** (local):

   ```env
   AI_LOG_ANALYZER_ENABLED=true
   AI_PROVIDER=ollama
   OLLAMA_URL=http://127.0.0.1:11434
   OLLAMA_MODEL=phi3
   ```

2. **Telegram** (optional):

   ```env
   TELEGRAM_BOT_TOKEN=...
   TELEGRAM_CHAT_ID=...
   ```

3. **Queue** — ensure a queue worker is running if you use a non-`sync` queue driver (see [Queue](#queue)).

4. **Cache** — rate limiting uses Laravel’s cache; configure a real cache store in production.

When `AI_LOG_ANALYZER_ENABLED` is `false`, the package still merges config and registers services, but **does not** listen to log events (no listener overhead).

---

## Features

| Area | What it does |
|------|----------------|
| **Automatic log analysis** | Listens to `MessageLogged` for configured levels (`error`, `critical`, `alert`, `emergency` by default). |
| **AI providers** | OpenAI-compatible APIs, Anthropic, Cohere, Google Gemini, Mistral, xAI, Ollama; optional OpenAI-compatible endpoints for Jina / Voyage / ElevenLabs (see [AI providers](#ai-providers)). |
| **Telegram** | Sends analysis + sanitized context to a chat (configurable, can be disabled). |
| **Queue** | Dispatches analysis as a job; sync driver uses `afterResponse()` to avoid blocking the request. |
| **Rate limiting** | Reduces duplicate analyses for identical log fingerprints (cache-backed). |
| **Privacy** | Redacts sensitive keys from context before AI/Telegram (passwords, tokens, etc.). |
| **Filters** | Ignores log lines matching configurable regex patterns (e.g. package’s own prefix). |
| **AI Debugging Chat** | Ask questions in plain language; optional log tail + migration basenames are sent to the AI (see [Debugging chat](#ai-debugging-chat)). |

---

## Configuration

Main file: `config/ai-log-analyzer.php` (all keys are overridable via `env()` as in the published file).

### Master switch

| Env | Description |
|-----|-------------|
| `AI_LOG_ANALYZER_ENABLED` | `true` enables log listeners and analysis pipeline. |

### AI response language

| Env / config | Description |
|--------------|-------------|
| `AI_LOG_ANALYZER_LOCALE` | Optional. Defaults to `APP_LOCALE` (then `en`). Controls the primary language for AI replies. |
| `config('ai-log-analyzer.locale')` | Same value; set via env or published config. |

When the locale is **`en`**, the model is still instructed to answer **fully in Uzbek** if the question or log text is clearly in Uzbek. For any other locale (e.g. `uz`), the model answers entirely in that language.

### AI provider

| Env | Description |
|-----|-------------|
| `AI_PROVIDER` | One of: `openai`, `anthropic`, `cohere`, `gemini`, `mistral`, `xai`, `ollama`, `jina`, `voyageai`, `elevenlabs`. |

Provider-specific variables are listed under `providers.*` in the config file (e.g. `OPENAI_API_KEY`, `ANTHROPIC_API_KEY`, `GEMINI_API_KEY`, `MISTRAL_API_KEY`, `XAI_API_KEY`, `OLLAMA_URL`, `OLLAMA_MODEL`, `OLLAMA_API_KEY`, `JINA_API_KEY`, `VOYAGEAI_API_KEY`, `ELEVENLABS_API_KEY`, etc.).

### AI providers (summary)

- **OpenAI / Mistral / xAI** — OpenAI-compatible `POST /v1/chat/completions` (set `*_BASE_URL` and `*_API_KEY` as documented in config).
- **Anthropic** — Claude Messages API.
- **Cohere** — Chat API.
- **Gemini** — Google Generative Language API (`generateContent`). Default model: `gemini-2.5-flash` (`GEMINI_MODEL`). Google changes model IDs over time; use `GET https://generativelanguage.googleapis.com/v1beta/models?key=YOUR_KEY` to list IDs that support `generateContent`.
- **Ollama** — Local `/api/generate` for log analysis; `/api/chat` for debugging chat. Optional bearer token for cloud/Ollama setups.
- **Jina / VoyageAI / ElevenLabs** — Treated as **OpenAI-compatible** chat clients: you **must** set `*_BASE_URL` to an endpoint that implements `POST .../v1/chat/completions` (e.g. a gateway or proxy). Keys alone are not enough if those vendors do not expose that API.

### Default models (override with `*_MODEL` env vars)

| Provider | Default model | Notes |
|----------|----------------|--------|
| OpenAI | `gpt-4o-mini` | |
| Anthropic | `claude-sonnet-4-20250514` | Claude Messages API; older IDs still work if your key supports them. |
| Cohere | `command-r-plus-08-2024` | Replaces deprecated `command-r-plus` alias (see [Cohere changelog](https://docs.cohere.com/changelog)). |
| Gemini | `gemini-2.5-flash` | Use Google’s ListModels if you get 404. |
| Mistral | `mistral-small-latest` | Alias to current small model. |
| xAI | `grok-3-mini` | Fast/cheap; use `grok-3` or other IDs from [xAI docs](https://docs.x.ai/) if needed. |
| Ollama | `llama3.2` | Run `ollama pull llama3.2` (or set `OLLAMA_MODEL` to any tag you have). |
| Jina / VoyageAI / ElevenLabs | `gpt-4o-mini` | Placeholder until you point `*_BASE_URL` at an OpenAI-compatible gateway. |

### Telegram

| Env | Description |
|-----|-------------|
| `TELEGRAM_NOTIFICATIONS_ENABLED` | Enable/disable Telegram sending. |
| `TELEGRAM_BOT_TOKEN` | Bot token from [@BotFather](https://t.me/BotFather). |
| `TELEGRAM_CHAT_ID` | Target chat ID. |

### Queue

| Env | Description |
|-----|-------------|
| `AI_LOG_ANALYZER_QUEUE` | When `true`, jobs are queued (subject to `sync` handling below). |
| `AI_LOG_ANALYZER_QUEUE_CONNECTION` | Optional queue connection name. |
| `AI_LOG_ANALYZER_QUEUE_NAME` | Optional queue name. |

If the default queue connection’s driver is **`sync`**, the job is dispatched with **`afterResponse()`** so the HTTP response is not blocked.

### Rate limiting

| Env | Description |
|-----|-------------|
| `AI_LOG_ANALYZER_RATE_LIMIT` | Enable/disable fingerprint-based rate limit. |
| `AI_LOG_ANALYZER_RATE_LIMIT_TTL` | Seconds for the cache window. |
| `AI_LOG_ANALYZER_RATE_LIMIT_MAX` | Max analyses per window per fingerprint. |

### Log levels & filters

- **`log_levels`** — Which Monolog/Laravel levels trigger analysis (default: `error`, `critical`, `alert`, `emergency`).
- **`redact_context_keys`** — Substrings matched against context **keys**; values are replaced before AI/Telegram.
- **`ignore_message_patterns`** — Regex list; matching messages are skipped.

---

## AI Debugging Chat

Interactive debugging: you ask a question; the package sends the question plus (optional) a **tail of log file(s)** and a **list of migration basenames** (newest first) to the configured AI. The model is guided to produce structured hints (possible cause, recent errors, migrations to check).

### Artisan

```bash
php artisan ai-log-analyzer:debug-chat why are orders failing
```

### Programmatically

```php
use Hamidullo\AILogAnalyzer\AIManager;

app(AIManager::class)->debuggingChat('Why are orders failing?');

// Optional overrides:
app(AIManager::class)->debuggingChat('Why are orders failing?', [
    'log_paths' => [storage_path('logs/laravel.log')],
    'migrations_path' => database_path('migrations'),
]);
```

### Debugging chat env (optional)

| Env | Description |
|-----|-------------|
| `AI_DEBUG_CHAT_ENABLED` | Master switch for the chat service. |
| `AI_DEBUG_CHAT_INCLUDE_LOG` | Include log tail in the prompt. |
| `AI_DEBUG_CHAT_MAX_LOG_CHARS` | Max characters read from log tail(s). |
| `AI_DEBUG_CHAT_LOG_PATHS` | Comma-separated log paths (default: `storage/logs/laravel.log`). |
| `AI_DEBUG_CHAT_INCLUDE_MIGRATIONS` | Include migration filenames. |
| `AI_DEBUG_CHAT_MIGRATIONS_PATH` | Migrations directory. |
| `AI_DEBUG_CHAT_MAX_MIGRATION_FILES` | Max files listed. |

---

## Programmatic entry point

`Hamidullo\AILogAnalyzer\AIManager` is registered as a singleton:

- `config()` — returns the merged `ai-log-analyzer` config array.
- `handleMessageLogged(MessageLogged $event)` — used by the package listener (normally you do not call this directly).
- `debuggingChat(string $question, array $options = [])` — see [AI Debugging Chat](#ai-debugging-chat).

---

## Security & privacy

- Context is **sanitized** using `redact_context_keys`; tune this list for your app.
- Log excerpts in debugging chat may still contain sensitive **values** inside free text — restrict access to debugging chat in production and avoid logging secrets.

---

## License

MIT. See [LICENSE](LICENSE) if present in the repository.

---

## Author

**Hamidullo Rahmonberdiyev**

Package: [hamidullo/laravel-ai-log-analyzer](https://packagist.org/packages/hamidullo/laravel-ai-log-analyzer)
