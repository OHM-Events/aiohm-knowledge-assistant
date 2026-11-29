# AIOHM Knowledge Assistant

An AI assistant for WordPress that answers from your own content, in your brand voice.

The plugin reads your posts, pages and documents and builds a knowledge base inside your WordPress database. A chatbot and search box then answer visitor questions from that knowledge base, not from the open internet.

Since version 3.0.0 every feature from the former Pro version is included and free. There are no licence keys and no calls to a licensing server.

## Features

- Public chatbot and search that answer from your own content
- Private assistant for your team
- PDF, CSV, TXT and JSON document import
- Brand voice settings
- AI providers: OpenAI, Claude, Gemini, Groq and ShareAI
- Local AI with Ollama, so content can stay on your own server
- MCP endpoint, so MCP clients such as Claude Desktop can query your knowledge base
- White-label mode for agencies

## Requirements

- WordPress 6.2 or later
- PHP 7.4 or later
- An API key for one AI provider, or a reachable Ollama server

## Install

1. Download the latest release zip from the Releases page.
2. In WordPress, go to Plugins, then Add New, then Upload Plugin.
3. Upload the zip and activate it.
4. Open AIOHM in the admin menu and add your AI provider in Settings.

The plugin is also listed on WordPress.org as AIOHM Knowledge Assistant.

## Build from source

```bash
composer install --no-dev --optimize-autoloader
```

## ShareAI data and deletion

"Connect ShareAI" arrives in the next release after 3.0.0. This section describes what it stores and how to remove it.

"Connect ShareAI" links a ShareAI account to one WordPress site with OAuth (authorization code and PKCE, public client, no shared secret).

- **What the site stores:** encrypted access and refresh tokens, their expiry, the approved scopes, the ShareAI account name and identifier, the last billing stop ShareAI reported, and a daily question count. All of it lives in the site's own WordPress database (`aiohm_kb_shareai_connection`, `aiohm_kb_shareai_daily_usage`). Your ShareAI password never reaches the site.
- **What the relay sees:** ShareAI returns to `https://www.ohm.events/wp-json/aiohm-kb/v1/shareai/relay` (OHM Events Agency, the maker of this plugin), which shows the destination site and sends the browser back to it with ShareAI's one-time code. The relay stores nothing and never sees a token. The code is useless without the PKCE verifier that stays on the site.
- **How to delete it:** in WordPress, open AIOHM, then Settings, and click Disconnect on the ShareAI card. The plugin revokes the tokens at ShareAI and deletes them from the site. Deleting the plugin does the same. You can also remove the app from your ShareAI account at any time.
- **Billing:** requests are charged to the connected ShareAI wallet at the model price plus a 10% builder markup for AIOHM, shown by ShareAI before approval. A pasted ShareAI API key carries no markup.

## Contributing

Issues and pull requests are welcome. Please follow the WordPress coding standards.

## Part of the AIOHM and OHM Events family

This plugin gives one WordPress site an assistant that knows its content. [AIOHM](https://aiohm.org) does the same for a whole marketing operation: brand memory and knowledge for every project in one private workspace, connected to WordPress, email and social publishing, with an approval step before anything goes out.

- **[AIOHM](https://aiohm.org)**: private marketing infrastructure with memory. One brand memory across strategy, content, distribution, web and commerce. Human leads. Muse orchestrates. Agents execute. You approve.
- **[OHM Events](https://www.ohm.events)**: the event growth agency behind AIOHM. SEO, ads, email and web for event founders, plus more free tools in the [Open source shop](https://www.ohm.events/product-category/open-source/).
- **[AdiSaan](https://adisaan.com)**: an open observatory of human imagination and AI. People and AI models answer the same real question side by side, so you can see where human answers differ and where AI answers converge.

## License

GPLv2 or later. See [LICENSE](LICENSE).

Made by [OHM Events Agency](https://www.ohm.events) and [AIOHM](https://aiohm.org).
