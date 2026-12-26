=== Resolai - AI Chatbot for Customer Support by wpreplai.com ===
Contributors: wpreplai, thevisionofhamza
Tags: ai chatbot, chatbot, customer support, support chat, helpdesk
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.3.15
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

AI chatbot that answers visitors instantly from your own content, in any language, and hands off to your team when it can't help.

== Description ==

Resolai by [wpreplai.com](https://wpreplai.com/) is an AI chatbot for customer support on your WordPress site. It adds a chat widget with an AI agent that answers your visitors for you. Tell it about your business, give it a name and a few instructions, and it starts helping visitors in about two minutes.

When a question is too much for the agent, it collects the visitor's details and emails your team with a summary of the chat. Your visitors always get an answer, and your team only sees the conversations that need a person.

https://www.youtube.com/watch?v=ObMixH1xr1A

= How it works =

The agent uses **skills** to handle common requests. A skill is a short set of instructions, like how to troubleshoot a common issue, how to answer pricing questions or when to email your team. Skills load only when a visitor needs them, which keeps answers focused and AI costs low.

Start with the built in skills, pick from ready made templates or write your own in plain language.

= Features =

**Chat widget**

* Matches your brand color, with your own avatar or a preset icon
* Welcome message, greeting bubble and quick question buttons
* Dictation, so visitors can speak instead of typing. The text lands in the message box to check before sending
* Shows which pages and PDFs the agent read to answer
* Keeps a visitor's unsent message when they refresh or change pages
* Visitors can read their past conversations
* Visitors can rate each chat
* Optional consent step that links to your privacy policy

**AI agent**

* Searches your own pages, posts and other content to find answers
* Reads web pages and PDFs that visitors share in the chat
* Hands off to your team by email when it can't help
* Pick any OpenRouter model that can use tools, with prices shown and the best ones recommended
* Test chat in your dashboard before you go live

**Dashboard and conversations**

* Conversations, ratings, usage and AI cost at a glance
* Search and filter conversations by status
* Every conversation gets a title, its language and an AI summary
* Full transcripts that show which skills and tools the agent used

**Manage it with your AI agent**

* Connect Claude or any other AI agent that supports MCP and let it read conversations, write skills, change settings and test the chat
* Uses the WordPress Abilities API. Needs WordPress 6.9 or newer and the free [MCP Adapter](https://wordpress.org/plugins/mcp-adapter/) plugin

**Privacy**

* Conversations are stored in your own WordPress database
* Delete conversations one by one, in bulk or automatically after a set time
* No credit link on your site unless you turn it on

= You need an OpenRouter API key =

Resolai uses [OpenRouter](https://openrouter.ai/) to get its AI replies. You add your own API key during setup and pay OpenRouter directly for what you use. There is no markup and no subscription to Resolai. Most conversations cost a fraction of a cent.

= Premium =

Premium is a separate, optional plugin sold on [wpreplai.com](https://wpreplai.com/). It adds proactive nudges that start the conversation, handoff to the right teammate, a WooCommerce skill, EU data routing, an option to keep the agent from opening links to other websites, spending limits, custom and translatable widget text, more skill templates and an email step before the chat starts. Resolai works fully without it.

Resolai is made by the team at [wpreplai.com](https://wpreplai.com/).

== Other Products ==

Also check out our other WordPress products.

- [BerqWP](https://berqwp.com/) – All-in-One WordPress performance plugin.
- [ElizaWP](https://elizawp.com/) – SEO MCP for AI agents that researches, writes and publishes for WordPress.
- [CanvoWP](https://canvowp.com/) – Completely free Agent-first website builder plugin. No blocks, no bloat.
- [Berq Markdown](https://wordpress.org/plugins/berq-markdown/) – Automatically generate markdown version of web pages for AI agents.
- [Berq Used CSS](https://wordpress.org/plugins/berq-used-css/) – Remove unused CSS automatically.
- [Camouflage Security](https://wordpress.org/plugins/camouflage/) – Static WordPress Firewall and PHP Isolation.
- [Barlapse](https://wordpress.org/plugins/barlapse/) – Fix admin bar overflow issue in WordPress admin panel.
- [Seenli Blocks](https://wordpress.org/plugins/seenli-blocks/) – Conditional display blocks for logged in users & user roles.

== External services ==

Resolai connects to the services below. No conversation data is sent until you add an OpenRouter API key.

= OpenRouter =

OpenRouter provides the AI models that write the agent's replies.

* When a visitor sends a message, the conversation so far, your agent's instructions, your business details and any skills the agent loads are sent to OpenRouter to get a reply.
* If you add teammates in Premium, the name, department and what each one handles are sent too, so the agent can pick who fits. Their email is only sent when you share it with visitors.
* After a conversation starts, it is sent once more to write its title, detect its language and write a summary for your dashboard.
* When you add your API key, it is checked with OpenRouter.
* The dashboard asks OpenRouter how much credit is left on your key.
* If you turn on Dictation, a visitor's voice recording is sent to OpenRouter in short pieces to turn it into text. Nothing is recorded until the visitor taps the mic.
* The Settings screen loads OpenRouter's public list of models and prices, once a day.

OpenRouter [terms of service](https://openrouter.ai/terms) and [privacy policy](https://openrouter.ai/privacy).

= Web pages and PDFs =

When a visitor shares a link, or a skill points to a page, the agent can open that web page or PDF to answer. The request goes straight to that address. Only the address is requested, no visitor data is sent with it. Premium has an option to only open pages on your own site.

== Installation ==

1. Go to Plugins, Add New Plugin and search for Resolai.
2. Install and activate it. The setup opens automatically. If you leave it early, click Finish setup on the Dashboard to continue.
3. Add your OpenRouter API key, tell the agent about your business and choose its name and look.
4. Try the test chat, then switch the widget on. It appears on every page of your site.

== Frequently Asked Questions ==

= Is Resolai free? =

Yes. The plugin is free and fully working. You only pay OpenRouter for the AI usage on your own account.

= How much does the AI cost? =

It depends on the model you choose and how long the conversations are. Most conversations cost a fraction of a cent. The dashboard shows your cost per conversation and the credit left on your OpenRouter key.

= Which AI models can I use? =

Any model on OpenRouter that can use tools, from OpenAI, Anthropic, Google, DeepSeek, Meta and many more. Settings shows each model's price and marks a few we recommend. You can switch models at any time.

= Can visitors speak instead of typing? =

Yes. Turn on Dictation in Settings, Chat widget. A mic button appears in the chat, and what the visitor says lands in the message box so they can check it before sending. On a computer they can also hold Space in the empty message box. Browsers only allow the microphone on sites that use https. Dictation works in many languages and uses your OpenRouter credits.

= Can visitors talk to a person? =

Yes. When the agent can't help, it asks for the visitor's email and sends your team the request with a summary of the conversation.

= Where are conversations stored? =

In your own WordPress database. They never leave your site except when they are sent to OpenRouter to write a reply, a title or a summary, or when you connect an AI agent through MCP and it reads them.

= Can I ask visitors for consent first? =

Yes. Turn on Require consent in Settings, Privacy and data. Visitors then agree to your privacy policy before they can chat. No chat ID is created and no chat history is loaded until they agree. They can withdraw their consent in the chat at any time. Withdrawing does not delete past conversations.

= Can I manage Resolai with an AI agent like Claude? =

Yes. On WordPress 6.9 or newer, install the free [MCP Adapter](https://wordpress.org/plugins/mcp-adapter/) plugin and connect your AI agent to your site with an administrator account. It can then read statistics and conversations, manage skills, change settings and test the chat. With Premium it can manage the Premium settings too. It can never see or change your OpenRouter API key. What your AI agent reads, including visitor messages and emails, goes to the AI service you use it with.

= Does the agent speak other languages? =

Yes. It replies in the language the visitor writes in, and the dashboard shows the language of each conversation.

= How do I change the look of the widget? =

Pick your brand color and avatar in Settings, Chat widget. For anything more, add your own styles in Appearance, Customize, Additional CSS, or in the Styles panel of the Site Editor. The widget sits inside `#wpreplai-root`.

= Will it slow down my site? =

The widget loads a small script and stylesheet at the bottom of the page, without any third party scripts. AI replies are fetched only when a visitor sends a message.

= What does Premium add? =

Proactive nudges that start the conversation, handoff to the right teammate, a WooCommerce skill with product, cart and order cards, EU data routing, an option to keep the agent from opening links to other websites, spending limits, custom and translatable widget text, more skill templates and an email step before the chat starts. Premium is a separate plugin from wpreplai.com. The free plugin never installs it for you.

== Screenshots ==

1. The chat widget on your website.
2. The dashboard with conversations, ratings and AI cost.
3. Conversation list.
4. Every conversation with its status, summary and full transcript.
5. Skills tell the agent how to handle common requests.
6. Settings for your agent, AI model, chat widget and privacy.
7. Pick any OpenRouter model, with prices and recommended picks.

== Changelog ==

= 1.3.15 · Saturday, December 26, 2026 =
* Manage Resolai with your AI agent. Connect Claude or any other agent that supports MCP to read conversations and statistics, write skills, change settings and test the chat. Only administrators can use it, and your OpenRouter API key stays private. Needs WordPress 6.9 or newer and the free MCP Adapter plugin

= 1.3.14 · Thursday, December 24, 2026 =
* Setup notices when WP Replai Pro is already installed. Activate it or connect your account right in step 1, then carry on with setup
* Leave setup early and the Dashboard shows a Finish setup button. You can also run setup again from Settings
* Visitors can withdraw their consent in the chat when you require consent. Past conversations are kept
* When you require consent, no chat ID is created and no chat history is loaded until the visitor agrees
* Handoff emails now include the full conversation, not only a summary
* A visitor's name can no longer change who a handoff email is sent to

= 1.3.13 · Sunday, December 6, 2026 =
* Each visitor can send up to 60 chat messages an hour, so bots and scripts can't run up your AI costs. Visitors who reach the limit see a friendly message you can translate
* Chat messages are limited to 4,000 characters

= 1.3.12 · Monday, October 19, 2026 =
* Plugin files always load fresh after an update, so the chat widget and admin screens never show an older version

= 1.3.11 · Monday, October 19, 2026 =
* Dictation: visitors can speak instead of typing. Text appears while they talk and lands in the message box, so they can check it before sending. Off by default, with a recording limit you choose
* Hold Space in the empty message box to dictate on a computer
* Pick the dictation model in Settings. Multilingual Whisper models are recommended
* New AI model picker in setup and Settings, with search, prices from OpenRouter, recommended models and a filter for free models. Setup picks DeepSeek V4.1 Flash by default
* Under each reply, visitors can see which pages and PDFs the agent read to answer it
* A visitor's unsent message is kept when they refresh or move to another page
* Skills made from a template show an Update button when the template gets new tools
* Once your agent has answered 10 chats in a month, the Dashboard asks for a review on WordPress.org. Maybe later asks again in two weeks, and the request stays until you say you left one
* An admin notice asks you to update WP Replai Pro when it is older than this version needs. After an automatic update, the site admin also gets one email
* The chat scrolls to the start of a new reply instead of the end
* "Looking into it" shows while a reply takes a moment
* Every text in the chat widget can be translated, including the labels for screen readers
* Visitors see a friendly message when a reply fails, instead of a technical error. Admins still see the details
* Buttons in the admin show a spinner while they work
* New design for the Premium tab in Settings
* Setup step 1 lists what Free and Premium include today, with a link to compare them
* The agent no longer uses em dashes in its replies
* Settings explains why the mic is hidden on sites without https
* Theme styles no longer stretch or misalign buttons in the chat widget

= 1.2.14 · Wednesday, October 14, 2026 =
* New dashboard page with conversations, tickets, handoffs, average rating and tickets resolved by the AI agent
* The dashboard also shows your AI cost and token usage
* The conversation list now shows each chat's title, status, language, number of messages, rating and total cost
* New conversation page with the full chat, an AI summary and the page where the chat started
* Change a conversation's status and export its transcript
* Choose a preset icon for your agent's avatar
* Add common questions that the chat suggests to visitors
* Data retention deletes old conversations automatically after the number of days you choose
* Visitors can read their past conversations in the chat widget
* The "Powered by" credit link is now off by default and can be turned on in Settings
* Removed the custom CSS setting. Use Additional CSS in the Customizer instead
* Premium is now a separate plugin that you download from your wpreplai.com account and install yourself. It adds editable widget text and a visitor email step

= 1.2.13 · Wednesday, September 16, 2026 =
* New design for setup, the dashboard, conversations, skills, settings and the chat widget
* Conversation status, titles, language detection and AI summaries
* Usage and cost tracking per conversation
* Data retention settings

== Upgrade Notice ==

= 1.3.11 =
Adds dictation, a searchable AI model picker and a list of the pages the agent read. If you use WP Replai Pro, update it to 1.2.11 as well.

= 1.2.14 =
The credit link is now off by default and the custom CSS setting was removed. Move any custom styles to Appearance, Customize, Additional CSS.
