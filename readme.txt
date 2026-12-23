=== Konuşsun ===
Contributors: konussun
Tags: chatbot, ai assistant, voice assistant, ai chatbot, customer support
Requires at least: 6.3
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Voice and text AI assistant that answers your visitors from your own website content. Turkish first, English too.

== Description ==

Konuşsun adds an assistant window to your site. Visitors can speak or type; the assistant answers using what is written on your own website: products, services, prices, policies and contact details.

The assistant is a hosted service. This plugin connects your WordPress site to it with your site key and loads the assistant on your public pages. A Konuşsun subscription is required; you can try the assistant with your own site address on [konussun.com](https://konussun.com) without signing up.

**What the assistant does**

* Reads the public pages of your site and prepares a knowledge base from them.
* Answers visitors by voice or text, in Turkish by default and in English when the visitor speaks or writes English.
* Does not state prices, offers or facts that are not on your site; when it does not know, it points the visitor to your contact channel.
* Tells visitors before the conversation that they are talking to an AI and how their data is processed.
* Falls back to text when the visitor does not allow the microphone.

**What it does not do**

* It does not answer phone calls or WhatsApp messages.
* It does not look up orders, shipments or live stock, and it does not connect to your store's admin panel.

**What the plugin adds to your site**

* One asynchronous script in the footer of your public pages, only after you save a valid site key.
* Nothing in the admin area, feeds, or WooCommerce cart, checkout and account pages.
* The loader is kept out of the delay and combine lists of WP Rocket, LiteSpeed Cache and Autoptimize, and page caches of common caching plugins are cleared when you connect or disconnect.

= Türkçe =

Konuşsun, web sitenizi okuyup ziyaretçilerinize sesli ve yazılı yanıt veren bir yapay zekâ asistanıdır. Eklentiyi kurun, Ayarlar → Konuşsun sayfasına kurulum sayfanızdaki site anahtarını yapıştırın; asistan sitenizde açılır. Adım adım anlatım: [WordPress kurulum rehberi](https://konussun.com/kurulum-rehberi/wordpress).

== Installation ==

1. Install the plugin from Plugins → Add New Plugin and activate it.
2. Copy your site key (it starts with `pk_live_`) from your Konuşsun setup page or your Konuşsun account.
3. Go to Settings → Konuşsun, paste the key and save.
4. On your Konuşsun setup page, use "Verify installation" to check your site.

== Frequently Asked Questions ==

= Do I need a Konuşsun account? =

Yes. The assistant runs on the Konuşsun service and requires a subscription. You can try it on [konussun.com](https://konussun.com) with your own site address without signing up. Plans and prices are on [konussun.com/fiyatlar](https://konussun.com/fiyatlar).

= Is the site key a secret? =

No. It is a public identifier. The assistant only opens on the domain registered for your subscription, so a copied key does not work on another site.

= On which pages does the assistant appear? =

On your public pages. It is not loaded in the admin area, in feeds, or on WooCommerce cart, checkout and account pages. In your Konuşsun account you can add more paths where the assistant should not appear.

= The assistant does not appear after I saved the key. =

Clear your caching plugin and hosting cache, then open your site in a private browser window. If your site uses a Content Security Policy, allow the domain of the loader address in `script-src` and `connect-src`; voice conversations also need `wss://api.elevenlabs.io` in `connect-src`. "Verify installation" on your setup page shows which line blocks it.

= I installed the earlier Konuşsun package from my setup page. =

This plugin replaces it. On activation it reuses the site key of the earlier package. Deactivate and delete the earlier package (shown as "Konuşsun Asistan").

= Which languages does it speak? =

Turkish by default. When a visitor speaks or writes English, the assistant answers in English.

== External services ==

This plugin connects your site to the Konuşsun service, which uses ElevenLabs for voice and AI responses. Nothing is loaded and no request is made to these services until you save a valid site key in Settings → Konuşsun.

**Konuşsun** (konussun.com), operated by AID CORE SOLUTIONS TEKNOLOJİ A.Ş., Istanbul, Türkiye.

* What it is used for: loading the assistant on your public pages and running the conversations.
* When: on every public page view while a valid site key is saved and "Show the assistant on my site" is checked. The visitor's browser requests the loader script `https://konussun.com/v1/loader.js` and the assistant settings for your domain.
* What is sent: your site key, the address of the page, and standard request data such as IP address and browser user agent. Usage events are sent as anonymous counts: that the assistant was loaded, that its invitation bubble was shown, clicked or closed, and, once a visitor opens the assistant, what happened in the window (for example that the microphone was not allowed). When the visitor writes or speaks, the messages and audio are sent to run the conversation. If the visitor chooses to fill in the contact form, the details they enter are sent to Konuşsun and forwarded to your notification email address.
* What is kept in the browser: how many times the invitation bubble was shown, in session storage, so that it is not repeated. It is removed when the tab is closed.
* WhatsApp: if you add a WhatsApp number in your Konuşsun account, the assistant can prepare a message for the visitor. Nothing is sent to WhatsApp by the plugin; the visitor opens the wa.me link and sends the message themselves.
* Terms of service: https://konussun.com/sozlesmeler/hizmet-sozlesmesi
* Privacy notice: https://konussun.com/gizlilik

**ElevenLabs** (elevenlabs.io), ElevenLabs Inc., USA.

* What it is used for: speech recognition, voice and AI responses of the assistant.
* When: only when a visitor starts a conversation in the assistant window.
* What is sent: the visitor's messages and, in voice conversations, the audio, streamed from the visitor's browser to `wss://api.elevenlabs.io`. Audio is not recorded; the written transcript is kept by the provider for at most one day.
* Terms of use: https://elevenlabs.io/terms-of-use
* Privacy policy: https://elevenlabs.io/privacy-policy

Visitors are told before the conversation starts that they are talking to an AI and how their data is processed. You are the data controller for your visitors; add the short notice from your Konuşsun setup page to your site's privacy policy.

== Changelog ==

= 1.0.0 =
* First release on WordPress.org.
