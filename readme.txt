=== WP Replai - AI Chatbot for Customer Support ===
Contributors: wpreplai, thevisionofhamza
Tags: ai chatbot, chatbot, customer support, support chat, helpdesk
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.3.16
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

AI chatbot that answers visitors instantly from your own content, in any language, and hands off to your team when it can't help.

== Description ==

[WP Replai](https://wpreplai.com/) is an AI chatbot for customer support on your WordPress site. It adds a chat widget with an AI agent that answers your visitors for you. Tell it about your business, give it a name and a few instructions, and it starts helping visitors in about two minutes.

When a question is too much for the agent, it collects the visitor's details and emails your team a summary and the full conversation. Your visitors always get an answer, and your team only sees the conversations that need a person.

https://www.youtube.com/watch?v=ObMixH1xr1A

= How it works =

1. A visitor asks a question in the chat widget on your site.
2. The agent picks the skill that fits, or searches your pages, posts and other content for the answer.
3. It replies in the visitor's language and shows which pages it read.
4. When it can't help, it asks for the visitor's email and sends your team a summary and the full conversation.

You see every chat in your dashboard, with its status, rating, AI summary and cost.

= What you can use it for =

* **Customer support:** answer common questions about your product, opening hours, refunds and shipping at any time of day
* **Troubleshooting:** guide visitors through a problem one step at a time, and email your team when that doesn't solve it
* **Sales questions:** explain plans, prices and trials while visitors are still deciding
* **Documentation and knowledge bases:** let visitors ask a question instead of searching through articles
* **Agencies and freelancers:** set up the agent once, then copy its settings and skills to your other sites
* **Sites with visitors from many countries:** reply in the language each visitor writes in
* **Online stores (Premium):** help shoppers find products, choose options, fill their cart and check their orders
* **Quote requests (Premium):** collect the details of a web design project step by step and email them to your team

= Free features =

Everything in this list works without Premium.

**AI agent**

* Searches your own pages, posts and other public content to find answers. You choose which post types
* Reads web pages and PDFs that visitors share or that your skills point to
* Replies in the language the visitor writes in
* Follows your own instructions for tone, name and what to avoid
* Knows your business from a short description you write once
* Declines questions that have nothing to do with your business
* Hands off to your team by email when it can't help

**AI models**

* Pick any OpenRouter model that can use tools, from OpenAI, Anthropic, Google, DeepSeek, Meta and more
* Search the model list, compare prices, see our recommended models or show only free ones
* Switch models at any time

**Skills**

A skill is a short set of instructions for one kind of request, like how to answer a pricing question or when to email your team. The agent loads a skill only when a visitor needs it, which keeps answers focused and AI costs low.

* Built in skills for troubleshooting and for sending a request to your team
* Write your own skills in plain language, with a preview
* Turn each skill on or off, and see how many chats used it
* Start from 11 free templates: Knowledge Base, Frequently Asked Questions, Pricing & Plans, Business Hours, Refund Policy, Shipping Policy, Returns, Escalation to Human, Changelog, System Status and Trial Information

**Chat widget**

* Your brand color, with your own avatar or a preset icon
* Welcome message, greeting bubble and up to 6 common questions visitors can tap
* Dictation, so visitors can speak instead of typing. The text lands in the message box to check before sending
* Shows which pages and PDFs the agent read to answer
* Keeps a visitor's unsent message when they refresh or change pages
* Visitors can read their past conversations and rate each chat
* Full screen on phones

**Dashboard and conversations**

* Conversations, handoffs, average rating and most used skills at a glance
* AI cost in total and per conversation, tokens used and the credit left on your OpenRouter key
* Search conversations and filter them by status and date
* Every conversation gets a title, its language and an AI summary
* Full transcripts that show which skills and tools the agent used
* Mark conversations as open, handed off or resolved
* Export the conversation list as CSV, or a single transcript

**Privacy and control**

* Conversations are stored in your own WordPress database
* Optional consent step that links to your privacy policy. Visitors can withdraw their consent at any time
* Delete conversations one by one, in bulk or automatically after 30 days to 1 year
* Limits each visitor to 60 messages an hour, so bots can't run up your AI costs
* No credit link on your site unless you turn it on

**Setup and tools**

* Guided setup in four steps
* Test chat in your dashboard before you go live. Test chats are not saved
* Import and export your settings and skills, to copy your setup to another site or keep a backup
* Manage the plugin with Claude or any other AI agent that supports MCP. It can read conversations and statistics, write skills, change settings and test the chat. Uses the WordPress Abilities API and needs WordPress 6.9 or newer and the free [MCP Adapter](https://wordpress.org/plugins/mcp-adapter/) plugin

= Premium features =

[WP Replai Pro](https://wpreplai.com/pricing/) is a separate, optional plugin sold on our website. The free plugin works fully without it. Premium adds:

**WooCommerce skill**

* Finds products and shows them as cards with a photo, price, rating and Add to cart button
* Lets shoppers choose options like size and color, with the price and stock of each
* Shows the cart in the chat, and how much is missing for free shipping
* Looks up shipping costs for the shopper's address
* Shows the status, progress and tracking of an order. Logged in customers can check their own orders without typing an order number

**Proactive nudges**

* The agent notices when a visitor seems stuck and starts the conversation with a short, helpful message
* Watches for moments like comparing options, hesitating on pricing, searching without results or being about to leave. Stores also get moments for the cart and for price hunting
* Write your own messages for specific pages
* You decide how soon and how often nudges show, on which devices, and which pages to leave out
* Off until you turn it on

**Handoff to the right teammate**

* Add your teammates and what each one handles, and the agent picks who fits
* The visitor sends the chat from a card, and your teammate gets a summary and the full conversation
* Replying to that email goes straight to the visitor
* If nobody fits, the chat goes to your escalation email

**Spending limits**

* Set a monthly AI budget for your site. When it is used up, the agent stops until next month and visitors see your escalation email
* Get an email at 80% and at 100% of your budget
* See what your site has spent on AI this month
* Limit how many messages a visitor can send in one conversation

**Your words, in any language**

* Change or translate every text in the chat widget
* Works with WPML and Polylang, also for your welcome message, greeting, common questions and consent message

**More control over data**

* Ask visitors for their email before the chat starts
* Send chats through OpenRouter's EU endpoint. Needs an OpenRouter Business or Enterprise plan
* Keep the agent from opening links to other websites, so it only reads pages and PDFs on your own site

**More for the agent**

* Plays YouTube videos in the chat when one from your skills or pages answers the question
* 5 more skill templates: Product Comparison, Upgrade Paths, Web Design Quotation, API Documentation and Developer Documentation
* AI agents that support MCP can manage the Premium settings too

[Compare Free and Premium](https://wpreplai.com/pricing/) or [read the documentation](https://wpreplai.com/docs/).

= You need an OpenRouter API key =

WP Replai uses [OpenRouter](https://openrouter.ai/) to get its AI replies. You add your own API key during setup and pay OpenRouter directly for what you use. The free plugin has no markup and no subscription. Most conversations cost a fraction of a cent.

WP Replai is made by the team at [wpreplai.com](https://wpreplai.com/). Before version 1.3.16, this plugin was called Resolai.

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
- [CommunityDesk](https://wordpress.org/plugins/communitydesk/) – Help desk and support ticket system.

== External services ==

WP Replai connects to the services below. No conversation data is sent until you add an OpenRouter API key.

= OpenRouter =

OpenRouter provides the AI models that write the agent's replies.

* When a visitor sends a message, the conversation so far, your agent's instructions, your business details and any skills the agent loads are sent to OpenRouter to get a reply.
* If you turn on proactive nudges in Premium, what a visitor does on your site, like the pages they view, is sent so the agent can decide if a message would help.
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

1. Go to Plugins, Add New Plugin and search for WP Replai.
2. Install and activate it. The setup opens automatically. If you leave it early, click Finish setup on the Dashboard to continue.
3. Add your OpenRouter API key, tell the agent about your business and choose its name and look.
4. Try the test chat, then switch the widget on. It appears on every page of your site.

== Frequently Asked Questions ==

= Is WP Replai free? =

Yes. The plugin is free and fully working. You only pay OpenRouter for the AI usage on your own account.

= How much does the AI cost? =

It depends on the model you choose and how long the conversations are. Most conversations cost a fraction of a cent. The dashboard shows your cost per conversation and the credit left on your OpenRouter key.

= Which AI models can I use? =

Any model on OpenRouter that can use tools, from OpenAI, Anthropic, Google, DeepSeek, Meta and many more. Settings shows each model's price and marks a few we recommend. You can switch models at any time.

= Can visitors speak instead of typing? =

Yes. Turn on Dictation in Settings, Chat widget. A mic button appears in the chat, and what the visitor says lands in the message box so they can check it before sending. On a computer they can also hold Space in the empty message box. Browsers only allow the microphone on sites that use https. Dictation works in many languages and uses your OpenRouter credits.

= Can visitors talk to a person? =

Yes. When the agent can't help, it asks for the visitor's email and sends your team an email with a summary and the full conversation.

= Where are conversations stored? =

In your own WordPress database. They never leave your site except when they are sent to OpenRouter to write a reply, a title or a summary, or when you connect an AI agent through MCP and it reads them.

= Can I ask visitors for consent first? =

Yes. Turn on Require consent in Settings, Privacy and data. Visitors then agree to your privacy policy before they can chat. No chat ID is created and no chat history is loaded until they agree. They can withdraw their consent in the chat at any time. Withdrawing does not delete past conversations.

= Can I manage WP Replai with an AI agent like Claude? =

Yes. On WordPress 6.9 or newer, install the free [MCP Adapter](https://wordpress.org/plugins/mcp-adapter/) plugin and connect your AI agent to your site with an administrator account. It can then read statistics and conversations, manage skills, change settings and test the chat. With Premium it can manage the Premium settings too. It can never see or change your OpenRouter API key. What your AI agent reads, including visitor messages and emails, goes to the AI service you use it with.

= Can I copy my setup to another site? =

Yes. Go to Settings, Import & export and download a file with your settings and skills, then import it on the other site. Your OpenRouter API key, conversations and data retention are not in the file. With Premium on both sites, the Premium settings are copied too.

= Does the agent speak other languages? =

Yes. It replies in the language the visitor writes in, and the dashboard shows the language of each conversation.

= How do I change the look of the widget? =

Pick your brand color and avatar in Settings, Chat widget. For anything more, add your own styles in Appearance, Customize, Additional CSS, or in the Styles panel of the Site Editor. The widget sits inside `#wpreplai-root`.

= Will it slow down my site? =

The widget loads a small script and stylesheet at the bottom of the page, without any third party scripts. AI replies are fetched only when a visitor sends a message.

= What does Premium add? =

A WooCommerce skill with product, cart and order cards, proactive nudges that start the conversation, handoff to the right teammate, spending limits, custom and translatable widget text, an email step before the chat, EU data routing, an option to keep the agent from opening links to other websites, YouTube videos in the chat and more skill templates. See Premium features in the description for the details. Premium is a separate plugin from [wpreplai.com](https://wpreplai.com/). The free plugin never installs it for you.

= Does it work with WooCommerce? =

The free plugin works on any WordPress site, including stores. It can answer questions from your product pages when you add products to the content it searches, and from your own skills for shipping, returns and refunds. Premium adds product cards, Add to cart, the cart, shipping costs and order status in the chat.

== Screenshots ==

1. The chat widget on your website.
2. The dashboard with conversations, ratings and AI cost.
3. Conversation list.
4. Every conversation with its status, summary and full transcript.
5. Skills tell the agent how to handle common requests.
6. Settings for your agent, AI model, chat widget and privacy.
7. Pick any OpenRouter model, with prices and recommended picks.

== Changelog ==

= 1.3.16 · Sunday, December 27, 2026 =
* Import and export. Download your settings and skills as a file and use them on another site, or keep the file as a backup. Your OpenRouter API key, conversations and data retention are not in it. Find it in Settings under Import & export
* Resolai is now called WP Replai. You see the new name on your Plugins page, in the admin menu and in the optional credit link under the chat. Your settings, skills and conversations stay as they are
* The plugin's own screens show the full WP Replai logo instead of only the icon
* Links, buttons, icons and labels on the plugin's own screens use the same orange as the logo
* The Get Premium buttons no longer show a price
* AI agents can only choose a business type that Settings offers. Before, they could save any text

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

= 1.3.16 =
Resolai is now called WP Replai. Your settings, skills and conversations stay as they are. Adds import and export of settings and skills.

= 1.3.11 =
Adds dictation, a searchable AI model picker and a list of the pages the agent read. If you use WP Replai Pro, update it to 1.2.11 as well.

= 1.2.14 =
The credit link is now off by default and the custom CSS setting was removed. Move any custom styles to Appearance, Customize, Additional CSS.
