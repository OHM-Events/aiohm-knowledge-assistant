=== AIOHM Knowledge Assistant ===
Contributors: ohmevents
Tags: ai assistant, knowledge base, chatbot, brand voice, personalized ai
Requires at least: 6.2
Tested up to: 7.1
Stable tag: 3.1.0
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

WordPress 7.0-ready AI knowledge assistant with intelligent chatbot, brand voice alignment, privacy controls, and multi-provider AI support.

== Description ==

Transform your WordPress site into an intelligent, WordPress 7.0-ready knowledge base with AI-powered chatbots that embody your brand's unique voice and deliver accurate, contextual responses. AIOHM Knowledge Assistant processes your existing content to provide sophisticated AI interactions while maintaining your authentic communication style, privacy controls, and professional standards.

## Free Version Features

The free version includes all the core functionality you need to get started with AI-powered knowledge bases:

* **Public Chatbot**: Add an intelligent chatbot to your website that answers visitor questions based on your content
* **Knowledge Base Management**: Scan and index your WordPress posts, pages, and uploaded documents
* **Multi-Provider AI Support**: Choose from ShareAI, Google Gemini or a local Ollama server
* **Brand Voice Configuration**: Set up your chatbot's personality and communication style
* **Content Processing**: Support for PDF, CSV, TXT, and JSON document formats
* **Admin Dashboard**: Complete control center for setup and management
* **Responsive Design**: Works seamlessly across all devices

Every feature is included and free: private AI assistants, local AI with Ollama, MCP access and white-label mode. The plugin is open source under GPLv2 or later.

## Key Features

**Intelligent Content Processing**
* Automatic indexing of WordPress posts, pages, and uploaded files
* Support for PDF, CSV, TXT, and JSON document formats
* Full-text search on every setup, plus semantic search when Gemini or Ollama provides embeddings
* Smart content chunking for optimal AI processing

**Multi-Provider AI Integration**
* ShareAI, connected with your ShareAI account (Connect ShareAI)
* Google Gemini with embeddings
* OpenAI and Anthropic Claude for chat, when your site connects them in Settings > Connectors (WordPress 7)
* **Ollama Local AI for completely private, on-premise processing**
* ServBay Ollama server integration for development environments
* Complete API key privacy - your data stays under your control

**Brand Voice Alignment**
* Comprehensive brand personality questionnaire
* Custom system prompts and tone configuration
* Consistent voice across all AI interactions
* Private brand assistant for internal team use

**Enterprise-Grade Security & Licensing**
* Encrypted API key storage using WordPress security constants
* Rate limiting (100 requests/hour per user and IP)
* Membership-based access control integration
* GDPR-compliant data handling practices
* Private knowledge segregation for sensitive content
* **White label licensing for unlimited site deployments**
* **Agency and reseller program support**
* **Complete local AI processing with Ollama integration**

**Performance Optimized**
* WordPress object cache integration
* Intelligent caching with automatic invalidation
* Minimal server resource requirements
* CDN-compatible static assets

## Use Cases

**Professional Services**: Provide 24/7 client support while maintaining confidential internal processes through dual-mode functionality.

**Content Creators**: Get writing assistance that matches your style while offering public AI assistance to your audience.

**E-commerce**: Answer product questions instantly while using private mode for inventory management and strategic planning.

**Coaching & Consulting**: Replace repetitive client questions with an AI that understands your methodology and speaks with your expertise.

## Implementation

Deploy AI functionality through shortcodes:
* `[aiohm_chat]` - Public chatbot for website visitors
* `[aiohm_search]` - Knowledge base search interface
* `[aiohm_private_assistant]` - Private AI assistant for authenticated users

The plugin automatically processes WordPress shortcodes, extracts meaningful content from complex layouts, and maintains context relationships between content pieces.

## Technical Requirements

* WordPress 6.2 or higher
* PHP 7.4 or higher
* A ShareAI connection (Connect ShareAI), a Gemini API key, or a local Ollama server
* Optional: Paid Memberships Pro for advanced access control

## Privacy & External Services

This plugin connects to external AI services only after you connect ShareAI, add a Gemini API key, or point it at your own Ollama server. All communications use secure HTTPS connections, and no conversation data is stored on external servers beyond temporary processing requirements.

**Supported AI Services:**
* ShareAI API (shareai.now) - [Terms](https://shareai.now/terms) | [Docs](https://shareai.now/documentation/)
* Google Gemini API (generativelanguage.googleapis.com) - [Terms](https://ai.google.dev/terms) | [Privacy](https://policies.google.com/privacy)
* OpenAI (api.openai.com) and Anthropic (api.anthropic.com), only when you connect them in WordPress Settings > Connectors. WordPress keeps those keys and sends the requests through its own AI Client. - OpenAI [Terms](https://openai.com/policies/terms-of-use/) | [Privacy](https://openai.com/policies/privacy-policy/) - Anthropic [Terms](https://www.anthropic.com/legal/commercial-terms) | [Privacy](https://www.anthropic.com/legal/privacy)
* Ollama (optional): requests go only to the Ollama server URL you enter, for example http://localhost:11434 on your own machine.

User consent is required before making any external API calls. All API keys are encrypted and stored securely in your WordPress database.

**Connect ShareAI (optional):**
ShareAI is connected with "Connect ShareAI" on the settings page. When you do:

* Your browser goes to ShareAI (auth.shareai.now and console.shareai.now) to sign in and approve the AIOHM Knowledge Assistant plan.
* ShareAI returns you to AIOHM's relay page on www.ohm.events (OHM Events Agency). The relay receives only ShareAI's one-time code and your site's admin address, shows you which site you are connecting, and sends you back there. It stores nothing and never receives a token.
* Your site exchanges the code for tokens itself. The tokens are encrypted and stored in your WordPress database, and are revoked and removed when you click Disconnect or delete the plugin.
* Chat requests go to api.shareai.now and are paid from your ShareAI wallet at the model price plus a 10% builder markup that goes to AIOHM, the maker of this plugin. ShareAI shows this markup before you approve.
* ShareAI: [Terms](https://shareai.now/terms) | [Privacy](https://shareai.now/privacy). AIOHM (OHM Events Agency): [Terms](https://www.ohm.events/terms-and-conditions/) | [Privacy](https://www.ohm.events/privacy-policy/).

== Installation ==

1. Upload the plugin files to `/wp-content/plugins/aiohm-knowledge-assistant/`
2. Activate the plugin through the WordPress Plugins menu
3. Navigate to AIOHM > Settings and click Connect ShareAI, or add a Gemini API key, or point AIOHM at your Ollama server
4. Run the content scan to build your knowledge base
5. Configure your brand voice settings
6. Add shortcodes to display AI functionality on your site

== Frequently Asked Questions ==

= What AI providers are supported? =

AIOHM supports ShareAI and a local Ollama server, and also Google Gemini, OpenAI and Anthropic Claude when your site connects them in WordPress 7 Settings > Connectors. You need only one to get started: connect your ShareAI account, point AIOHM at your Ollama server, or add a provider in Connectors. OpenAI and Claude run chat; search then uses keywords.

= Does AIOHM earn anything when I use ShareAI? =

Yes, when your assistant runs on ShareAI. ShareAI adds a 10% builder markup to your AI usage and pays it to AIOHM. That is how this free plugin is funded. ShareAI shows the markup before you approve. Google Gemini and a local Ollama server carry no markup.

= How does this differ from other AI chatbot plugins? =

AIOHM offers dual-mode functionality: a public chatbot trained on approved content and a private AI assistant with access to confidential materials. It captures and reflects your actual writing style rather than providing generic responses.

= Is coding knowledge required? =

No programming skills are needed. All configuration is handled through the WordPress dashboard with intuitive interfaces. Implementation requires only copying and pasting shortcodes.

= Will this impact website performance? =

No. AI processing occurs on external servers, not your website. The plugin is optimized for performance with smart caching and minimal resource usage.

= How does the privacy mode work? =

Private mode content is completely separate from public content. Only authenticated users with proper permissions can access private AI features. Confidential documents remain invisible to public users.

= Can I customize the appearance? =

Yes. The plugin includes CSS customization options, supports theme integration, and provides responsive design that works across all devices.

= What file types can be processed? =

WordPress posts and pages, PDF documents, CSV files, TXT files, and JSON data. The plugin intelligently extracts and processes content from each format.

= How is my data secured? =

API keys are encrypted using WordPress security constants, all database operations use prepared statements, and the plugin follows WordPress security best practices. Your data remains on your server except when sent to AI providers for processing.

= Can I restrict access to the private assistant? =

Yes. The plugin integrates with Paid Memberships Pro and supports custom user roles for complete control over private AI feature access.

= What happens if the AI doesn't know something? =

The AI will indicate when it lacks sufficient information and direct users to contact you directly. It doesn't generate responses from outdated internet information or make up answers.

== About AIOHM, OHM Events and AdiSaan ==

This plugin gives one WordPress site an assistant that knows its content. AIOHM does the same for a whole marketing operation: brand memory and knowledge for every project in one private workspace, connected to WordPress, email and social publishing, with an approval step before anything goes out.

* [AIOHM](https://aiohm.org): private marketing infrastructure with memory. Human leads. Muse orchestrates. Agents execute. You approve.
* [OHM Events](https://www.ohm.events): the event growth agency behind AIOHM, with more free tools in its [Open source shop](https://www.ohm.events/product-category/open-source/).
* [AdiSaan](https://adisaan.com): an open observatory where people and AI models answer the same real question side by side.
* Source code: [GitHub](https://github.com/OHM-Events/aiohm-knowledge-assistant)

== Changelog ==

= 3.1.0 =
* ADDED: Connect ShareAI. Sign in to ShareAI once, with no API key to copy. Chat runs on your ShareAI wallet, with a 10% builder markup for AIOHM shown by ShareAI before you approve.
* ADDED: OpenAI and Anthropic Claude through WordPress 7 Connectors. They appear as AI providers only after your site connects them, and WordPress keeps their keys.
* CHANGED: The AI provider list always shows ShareAI and Ollama. Gemini, OpenAI and Claude appear once your site connects them.
* CHANGED: ShareAI now runs only through Connect ShareAI. The ShareAI API key field is gone, and a key saved by an earlier version is deleted. Sites that used a key click Connect ShareAI once.
* ADDED: Daily question limit for visitors, so a busy chat cannot drain your ShareAI wallet.
* ADDED: ShareAI chat and embedding models are read from your account instead of a fixed list.
* FIXED: The knowledge base no longer fails to index when no embedding provider is available. Entries are stored and found by full-text search, so a ShareAI-only site works.
* CHANGED: AIOHM no longer stores OpenAI, Anthropic or Groq API keys. OpenAI and Claude work through WordPress Connectors instead; Groq is removed. A site that relied on a removed key switches to the first provider that is set up.
* ADDED: An admin notice on the AIOHM screens, the Dashboard and the Plugins screen while no AI provider is set up, with a link to the settings.
* ADDED: Default ShareAI embedding model (text-embedding-3-small). While ShareAI does not offer embeddings for an account, AIOHM pauses those calls and search uses keywords.
* CHANGED: ShareAI buttons follow ShareAI's application guidance, with the official ShareAI icon.
* CHANGED: The plugin is listed as AIOHM Knowledge Assistant, and its "Pro Features" page is now called "Advanced".
* FIXED: Visitors now see the daily question limit message instead of a general error.
* FIXED: Plugin Check errors for unescaped exception messages.

= 3.0.0 =
* CHANGED: The Pro version is now free and open source. Ollama, MCP, private assistant and white-label features are included for every site.
* REMOVED: Freemius SDK, licence checks, opt-in screens and upgrade prompts. The plugin no longer contacts any licensing server.
* ADDED: uninstall.php, so data cleanup still runs when you delete the plugin (only if "delete data on uninstall" is on).
* FIXED: Pro features settings page used an undefined variable for its defaults.

= 2.0.1 =
* Upgraded Freemius SDK to version 2.13.1 for enhanced security and stability.

= 2.0.0 =
* Prepared release metadata for WordPress 7.0 compatibility.
* Confirmed `aiohm-settings` as the canonical Settings page slug.

= 1.5.2 =
**Product Content Enhancement and Notification Fixes**
* FIXED: Product posts now properly extract content for AI embedding generation
* FIXED: Enhanced fallback content generation for WooCommerce products with minimal data
* FIXED: Improved error handling for AI embedding failures to prevent false "Failed to Add" notifications
* FIXED: Privacy settings save functionality now works correctly
* IMPROVED: Better content validation and processing for various post types
* IMPROVED: WordPress 6.9 compatibility testing and updates

= 1.5.1 =
**WordPress Plugin Check Compliance**
* FIXED: readme.txt now properly shows "AIOHM Knowledge Assistant" (without PRO) in FREE version
* FIXED: WordPress Plugin Check mismatched_plugin_name warning
* IMPROVED: Deployment script now automatically updates readme.txt plugin name for FREE version

= 1.5.0 =
**Plugin Name Differentiation - Manual Approach**
* FIXED: FREE version now shows "AIOHM Knowledge Assistant" (without PRO)
* FIXED: PRO version shows "AIOHM Knowledge Assistant PRO"
* IMPROVED: Local generation script properly removes PRO suffix from FREE version
* NOTE: Freemius doesn't auto-process plugin name, manual script does it correctly

= 1.4.8 =
**Critical FREE Version Fix**
* FIXED: Fatal error in FREE version caused by Freemius SDK code not being properly stripped
* FIXED: Added proper @fs_premium_only_begin/@fs_premium_only_end annotations for Freemius code block
* FIXED: FREE version now activates without errors
* IMPROVED: Freemius code properly removed from FREE version during build process

= 1.4.7 =
**Freemius SDK 2.13.0 Update**
* UPDATED: Freemius SDK to version 2.13.0 for latest features and security improvements
* MAINTAINED: Full compatibility with all existing features and configurations

= 1.4.6 =
**Security Hardening and Premium License Protection**
* SECURITY: Added comprehensive permission checks to all admin page render methods
* SECURITY: Dashboard and all tabs (welcome, features, setup, pro) now require admin permissions
* SECURITY: Protected scan content, manage KB, settings, and help pages with permission checks
* FIXED: Pro Features page now requires active paid license or trial (not just SDK presence)
* FIXED: MCP REST API endpoints require active paid license to register
* FIXED: MCP token management requires active paid license
* FIXED: Dashboard tab navigation links (removed incorrect -pro suffix)
* IMPROVED: Premium feature protection using is_free_plan() validation

= 1.4.5 =
**Proper Freemius Freemium Model - WordPress.org Compliance**
* FIXED: Freemius SDK now properly excluded from FREE version using @fs_premium_only
* FIXED: vendor/freemius folder marked as premium-only to be stripped from free version
* FIXED: FREE version will have NO external dependencies, fully WordPress.org compliant
* CHANGED: Proper freemium model - PRO has Freemius SDK for licensing, FREE has none

= 1.4.4 =
**Freemius Text Domain Compatibility**
* FIXED: Text domain changed from 'aiohm-knowledge-assistant-pro' to 'aiohm-knowledge-assistant'
* FIXED: Freemius now properly generates FREE version without text domain mismatch errors

= 1.4.3 =
**Scanner Reliability, Coding Standards, and Brandbook Download**
* FIXED: Upload Folder Scanner status refresh by correcting JSON comparison and adding DB fallback
* FIXED: Activation fatal by removing editor-only stubs causing core function redeclarations
* ADDED: Provider gating for Ollama and Groq in Website Content Scanner; Ollama works without cloud API key
* FIXED: Brand Soul "Add to KB" now inserts embeddings immediately using add_content_entry
* CHANGED: Brandbook download streams Markdown via admin-post route with nonce validation
* IMPROVED: Clear admin notices and error messages for website add failures and Ollama configuration
* FIXED: WordPress coding standards compliance - proper $wpdb->prepare() usage for SQL table names
* FIXED: WordPress coding standards compliance - prefixed all template global variables with 'aiohm_'

= 1.4.1 =
**Critical Knowledge Base Cache Fix & Professional Enhancement**
* **FIXED:** Knowledge base entries not appearing in manage table after scanning - resolved cache clearing issue
* **FIXED:** Improved cache management for KB manager to ensure immediate visibility of newly scanned content
* **ENHANCED:** Professional plugin description and documentation for enterprise-grade presentation
* **TECHNICAL:** Optimized cache clearing mechanism across all content addition operations
* **TECHNICAL:** Enhanced cache invalidation for file uploads, content editing, and scanning operations
* This update ensures reliable content visibility and improves the professional presentation of the plugin

 = 1.4.0 =
**Major Pro Features Update - Ollama Local AI & White Label Mode**
* **NEW:** Ollama Local AI integration for completely private, on-premise AI processing
* **NEW:** ServBay Ollama server support with preset configuration options
* **NEW:** Ollama appears as selectable AI provider in main settings when enabled
* **NEW:** Freemius white label mode for unlimited site licenses and agency reselling
* **NEW:** Enhanced pro features settings with improved auto-save and error handling
* **NEW:** Trial licensing with 7-day trial period requiring payment information
* **IMPROVED:** Pro features settings persistence and validation
* **IMPROVED:** Enhanced provider selection grid with 6-column layout supporting Ollama
* **IMPROVED:** Advanced licensing system for enterprise and white label deployments
* **FIXED:** Pro features settings not saving/persisting after page refresh
* **TECHNICAL:** Complete white label branding removal for client deployments
* **TECHNICAL:** Advanced multi-site licensing architecture for agencies
* This update transforms the plugin into a complete enterprise solution with local AI processing

= 1.3.9 =
**Critical Shortcode Fixes & JavaScript Improvements**
* Fixed critical JavaScript errors preventing shortcodes from functioning on frontend
* Resolved optional chaining syntax error in search shortcode for older browser compatibility
* Fixed script registration and loading issues with WordPress defer attribute compatibility
* Corrected HTML template formatting in chat, search, and QA generator shortcodes
* Improved greeting detection for more natural chat interactions
* Fixed variable replacement conflicts in AI responses using strtr() instead of str_replace()
* Enhanced configuration loading for all shortcodes to work reliably with deferred scripts
* Removed debug console messages for production-ready performance
* All shortcodes ([aiohm_chat], [aiohm_search], [aiohm_qa_generator]) now fully functional

= 1.3.8 =
**Groq Integration & Enhanced Model Selection**
* Added Groq API support with ultra-fast Llama 3.3 70B model for lightning-fast AI responses
* Enhanced Mirror Mode and Muse Mode AI model selection to include all configured providers
* Fixed AI model selection dropdowns to dynamically update based on saved API keys
* Reorganized Premium AI Services section into clean 2-column layout
* Removed "More API Connectors Soon" banner for cleaner interface
* Added complete Groq chat completion handler with model mapping and usage logging
* Enhanced HTTP request authentication system to support Groq Bearer token
* Updated AI client dispatcher to route Groq models to appropriate handler

= 1.3.7 =
**Production Ready & WordPress.org Compliance**
* Complete WordPress.org directory compliance with all security and coding standards
* Enhanced external service documentation for transparency
* Improved plugin stability and performance optimizations
* Comprehensive internationalization support for global users

== Upgrade Notice ==

= 3.1.0 =
ShareAI now connects with your ShareAI account (Connect ShareAI) instead of an API key. OpenAI and Claude work through WordPress 7 Connectors. If your site used an OpenAI, Claude, Groq or ShareAI key, set up a provider after updating.

= 1.4.1 =
CRITICAL FIX: Resolves knowledge base content not appearing after scanning. Essential update for users experiencing empty manage knowledge base tables after content scanning operations.

 = 1.4.0 =
MAJOR UPDATE: Adds Ollama local AI processing and white label licensing for agencies. Introduces complete on-premise AI capabilities and enterprise-grade multi-site licensing.

= 1.3.9 =
Critical shortcode fixes ensuring all frontend functionality works properly. Update immediately if experiencing frontend issues.

= 1.3.8 =
Major update adds Groq ultra-fast AI inference and enhances model selection across all modes. Recommended for users seeking lightning-fast AI responses.

== Screenshots ==

1. **Dashboard Overview** - Complete control center for AI assistant setup and management
2. **Mirror Mode Configuration** - Set up your public chatbot with brand voice and personality
3. **Muse Mode Settings** - Configure your private AI assistant for creative workflows
4. **Knowledge Base Manager** - View, organize, and manage all indexed content
5. **Brand Soul Questionnaire** - Define your unique voice and communication style
6. **Public Chat Interface** - Clean, responsive chatbot for website visitors
7. **Private Assistant Interface** - Full-featured AI assistant for authenticated users
8. **Content Scanning** - Automatic indexing of posts, pages, and uploaded documents
