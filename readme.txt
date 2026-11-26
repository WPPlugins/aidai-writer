=== Aidai Writer ===
Contributors: aidanwp
Tags: ai, writing, content generator, drafts, titles
Requires at least: 5.0
Tested up to: 7.1
Requires PHP: 7.0
Stable tag: 1.0.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Generate article titles, drafts, and summaries inside the WordPress editor. Works offline in demo mode, or connect your own OpenAI API key.

== Description ==

Aidai Writer adds a sidebar panel to the post and page editor. Type a topic, choose Title, Content, or Summary, and the plugin generates a result you can insert into the post with one click.

The plugin works out of the box without any account or key: demo mode returns sample text so you can see the workflow immediately. To get real AI-generated text, add your own OpenAI API key in Settings > Aidai Writer.

Everything in this plugin is free and unlocked. There is no license key, no trial period, no daily limit, and no paid version.

== Features ==

* One-click generation of titles, full drafts, and summaries
* Demo mode: fully functional without any API key
* Real AI generation using your own OpenAI API key
* Insert generated text directly into the post editor
* Settings page with input sanitization and a single encrypted-at-rest-by-your-host key field
* GPL licensed, no locked features

== External services ==

This plugin can connect to the OpenAI API, which is operated by OpenAI.

* Service: OpenAI API (https://openai.com/api/). Used only to generate text when you have entered your own API key.
* Data sent: the topic keyword you type in the editor, the content type you selected (title, content, or summary), and the prompt that wraps them. No post content, user data, or site data is sent.
* When: only when you click the "Generate Content" button in the editor, and only if an API key is saved in settings.
* Your API key is stored in the WordPress options table on your own site and sent to OpenAI as an authorization header. It is never sent anywhere else.
* OpenAI Terms of Service: https://openai.com/policies/terms-of-use
* OpenAI Privacy Policy: https://openai.com/policies/privacy-policy

If you do not add an API key, the plugin makes no external requests at all and runs entirely on demo text.

== Installation ==

1. Upload the `aidai-writer` folder to `/wp-content/plugins/`
2. Activate the plugin in the Plugins screen
3. Open Settings > Aidai Writer and (optionally) paste your OpenAI API key
4. Edit any post: the Aidai Writer panel appears in the sidebar

== Frequently Asked Questions ==

= Do I need an OpenAI account? =
No. Without a key the plugin runs in demo mode and still works end to end.

= Does this plugin cost anything? =
No. There are no paid tiers and no locked features.

== Changelog ==

= 1.0.2 =
* Renamed plugin and slug to Aidai Writer / aidai-writer for a distinctive name.
* Fixed the plugin URI so it points to a live page.
* Registered the settings option with a proper sanitization callback.
* Removed the plugin on/off toggle so no feature can be disabled by configuration.
* Expanded the external service disclosure with the exact data sent and links to OpenAI's terms and privacy policy.
* Updated nonce handling to sanitize and unslash before verification.

= 1.0.1 =
* Removed daily usage limits.
* Moved CSS and JS into enqueued asset files.
* Added nonce sanitization and external service disclosure.

= 1.0.0 =
* Initial release.

== Upgrade Notice ==

= 1.0.2 =
Renamed to Aidai Writer, registered settings sanitization, and completed the external service disclosure.
