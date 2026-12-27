=== Spargo Cookie – Cookie Banner, Consent Mode v2 & Privacy Policy ===
Contributors: spargosuite
Tags: cookie banner, cookie consent, gdpr, consent mode, privacy policy
Requires at least: 6.6
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.8.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Cookie banner that holds trackers until the visitor chooses, with Google Consent Mode v2, a consent register and your privacy and cookie policy.

== Description ==

Spargo Cookie puts a cookie banner on your WordPress site, keeps tracking tools on hold until each visitor has chosen, records every choice as a proof you can show, and brings your privacy policy, cookie policy and terms onto your pages.

It is the WordPress connector of **Spargo**. The banner, the consent register and the scan of your site live in your Spargo account — free for one site, at https://app.spargosuite.com/attiva-gratis. The settings page opens it for you and brings you back with the site connected: no key to copy, no configuration on the site.

**With Spargo Cookie you can:**

* Show a banner where **Accept all** and **Reject all** weigh the same, and closing counts as a refusal.
* Keep scripts, embedded videos and maps, pixels and the cookies they write **on hold until consent** — no list to keep by hand.
* Let Spargo **scan your site** and sort what it finds by category.
* Send **Google Consent Mode v2** signals: *denied* before any tag, updated on the choice.
* Keep a **register of every consent**, with a receipt code, CSV and JSON export and a sealed PDF proof.
* See **visits, consents and refusals** on a page of your WordPress admin and in a dashboard box.
* Publish your **privacy policy, cookie policy and terms** on WordPress pages, written from the same scan (with the plans that include them).
* Record the **consents given in your forms** — Elementor Pro, or any form you switch on in Spargo.
* Work together with **PixelYourSite, WooCommerce and WP Consent API**, and with the main cache plugins.

And the banner is free on one site: no card, and it does not expire.

= Cookie banner and blocking =

* **On hold until consent.** Scripts, iframes (YouTube, Vimeo, Google Maps…), image pixels, `fetch`/XHR beacons and the cookies they write wait for the visitor's choice — the tags already in the page, the ones created later by JavaScript, and the ones your plugins add. Known trackers are recognised and labelled by category; unknown third parties are held too.
* **Placeholders instead of holes.** A video or a map on hold shows a small box that explains why and lets the visitor turn on just that category, with one click.
* **Equal buttons.** Accept all / Reject all / Preferences, closing counts as a refusal, usable from the keyboard, in Italian, English, French, German and Spanish: the banner follows the language of the page.
* **A 🍪 tab to change one's mind**, always visible, plus a link or a shortcode of yours if you prefer (`#spargo-consent`, `[spargo_consent_preferences]`).
* **First in the page.** On WordPress 6.9 or later the plugin puts the banner script first in `<head>`, above any tag manager pasted into the theme, with the attributes that keep cache and optimisation plugins from deferring it. The scripts that plugins and themes enqueue leave the server already on hold.

= Consent register =

* One receipt code per choice, with the categories chosen, the banner version, the page and the language. The IP address is kept only as a hash.
* Export as CSV or JSON, a sealed PDF proof for each entry and a public page where anyone can verify it.
* You choose how long to keep it, from 12 months to 10 years.
* The cookie declaration is kept up to date from a periodic scan of your site.

= Privacy policy, cookie policy and terms =

They come with the paid plans that include the policies; the free plan is the banner. Spargo writes them from the same scan that drives the banner, so the cookie policy names the services the banner holds. When you press «Publish on the site» in Spargo, the versions you published appear on WordPress through the shortcodes `[spargo_privacy_policy]`, `[spargo_cookie_policy]` and `[spargo_terms]` (attribute `lang="en"` for English), or on the pages the settings page creates for you with one button — which also sets the WordPress privacy policy page. Publish again and the pages follow within an hour. A version you have not published never reaches the site.

They are professional drafts: have them reviewed before you rely on them.

= Your figures inside WordPress =

Since 1.7.0. The **Summary** tab shows the visits of the month, how many people accept, refuse or pick the categories, day by day over 7, 30 or 90 days, what they allow and how many tools the last scan found. A small box on the dashboard shows the main three. They are the same figures as the statistics page in Spargo, robots excluded, and only totals.

= Made for WordPress =

* **PixelYourSite** (free and Pro): pixels wait for the banner's choice and fire on the same page once given; a refused category switches its pixels off, including server-side events; no PixelYourSite cookie until marketing has been consented; Google Analytics loaded by PixelYourSite receives the visitor's real choice through Google Consent Mode; no server-side event (Conversions API) before marketing has been consented.
* **WP Consent API**: every choice is passed to the plugins that support it (WooCommerce, Site Kit, Burst…).
* **WooCommerce**: the order-attribution cookies (`sbjs_*`) wait for marketing consent and are removed on a refusal, with no other plugin needed.
* **Elementor Pro forms** (since 1.6.0): add **Spargo** to a form's «Actions After Submit» and every successful submission leaves a proof of consent in your Spargo register — who (email, or phone when there is no email), the exact text of each acceptance checkbox and whether it was ticked, the page and the form. It is sent by your server after Elementor has accepted the form, with no script in the visitor's browser. A switch in the action also adds the contact to your Spargo CRM.
* **Google Fonts** that your theme or page builder loads arrive from Spargo instead of Google, with no theme to edit.
* A settings page that connects the site to your Spargo account with one button and tells you whether Spargo knows its key, and a "Cookie preferences" link for your menu.

= Account and free plan =

The plugin does not work without a Spargo account: your site's key comes from it. On the settings page, **Create your free account** opens https://app.spargosuite.com/attiva-gratis with your site's address, its title and your email already filled in. You choose a password and accept the terms; Spargo opens the account, turns the free plan on (no card), creates your site and brings you back with its key saved. If you already have an account, **I already have an account** signs you in and connects the site the same way.

The free plan covers one site, up to 3,000 visits a month, with the banner, the blocking, the scan of your site and the consent register, and it does not expire. Privacy policy, cookie policy and terms come with the paid plans that include them. Spargo warns you by email at 80% of the allowance. Past the allowance the banner keeps working for 48 hours; then it only allows technical cookies — it stays on the page and keeps blocking, analytics and advertising stay off, and visitors can only acknowledge it — until the count starts again on the 1st of the next month, or until you move to a paid plan (the full banner is back within a minute). Spargo tells you by email and in the app when your site is in that state.

Paid plans start at one site and are never switched off for going over their allowance.

== External services ==

This plugin is the connector to the cookie banner of **Spargo**, a service operated by Spargo (https://spargosuite.com). It does not work without it.

On every public page the plugin loads the banner script from `https://consent.spargosuite.com/cmp.js?site=<your site key>&via=wp&v=<plugin version>`. That request reaches Spargo's servers with the visitor's IP address and browser headers, like any script loaded from a CDN; the address also says that the banner was installed with this plugin and in which version, so that Spargo can tell you when the plugin needs an update. When a visitor makes a choice, the banner sends it to `https://consent.spargosuite.com/consent/collect`: the categories chosen, a receipt code, the banner version, the page, the language, a shortened user agent and the IP address — which is hashed with a secret before being stored; the clear IP is never kept. This is the consent register the site owner can consult and export.

On a page in French, German or Spanish the banner also downloads its texts from `https://consent.spargosuite.com/lingua.json?l=<language>`. The address carries only the language: no site key, no choice, no cookie. As with any file, the request also brings the visitor's IP address and browser headers.

In the visitor's browser the banner also checks whether it was loaded early enough to hold the other scripts of the page. When it finds that it was not — or when Spargo already lists your site as installed incorrectly, so that a fix shows up at once — it sends that verdict to `https://consent.spargosuite.com/consent/install`: your site key, the banner version, the verdict, the loading state of the page, how many scripts came before the banner, the names of the known tracking tools that had already started, and the path of the page. Nothing about the visitor is in that message, and Spargo does not store the IP address it arrives from. It is how Spargo can tell you that the banner is installed too late. On a site installed correctly it is not sent.

If you switch on **Record** for a form of your site in Spargo → Cookies and privacy → «Site forms», or give a form the CSS class `spargo-consensi`, the banner loads a second script in the visitor's browser, `https://consent.spargosuite.com/moduli.js?site=<your site key>`. When a visitor submits one of those forms and the submission goes through, that script sends to `https://consent.spargosuite.com/consent/modulo`: your site key, the form's identifier (and its name, for a form with the class), the path of the page, the email address typed in the form — or the phone number, if there is no email — the text of each consent checkbox and whether it was ticked, whether the form was sent or confirmed, the page language, the script version and the receipt code of the visitor's cookie choice, if there is one. Spargo's server adds a shortened user agent and the IP address, hashed with a secret before being stored; the clear IP is never kept. The other fields of the form, such as the message, are not sent. With no form switched on and none with the class, the script is not loaded and nothing is sent. This is the consent register of the site's forms, which the site owner can consult in Spargo.

From the WordPress admin, when you save or check the settings, the plugin asks `consent.spargosuite.com` once whether your site key exists; that request carries your site key, the plugin version and, in its user agent, your site's URL, and nothing about your visitors.

When you click **Create your free account** or **I already have an account** on the settings page, your browser opens the Spargo app at `https://app.spargosuite.com/attiva-gratis` with your site's address, its title and the email of your WordPress user filled in. They travel after the `#` of the address, a part browsers do not send to servers: Spargo's page reads them in your browser and uses them only if you go on, to create the account (with the password you choose and the terms you accept there) and your site. Spargo then sends your browser back to the settings page with the site key, which the plugin saves. Nothing is sent before the click, and nothing at all if you paste the key by hand.

If your theme or a page builder loads Google Fonts, the plugin (option on by default, since 1.3.1) changes the address of those stylesheets from `fonts.googleapis.com` to `https://consent.spargosuite.com/_spargo/gfonts/…`. The visitor's browser then asks Spargo's server for the stylesheet and the font files instead of Google, with its IP address and browser headers, like any file loaded from a CDN. Spargo fetches the fonts from Google on its own server and keeps a copy; nothing about the visitor is passed on to Google.

To hold tracking scripts on the server (option on by default, since 1.3.3) the plugin reads the rules and signatures of your site from `https://consent.spargosuite.com/consent/blocking/<your site key>`, in the background (WP-Cron), about once an hour, and when you open the settings page if the copy is older than that. That request carries your site's URL in its user agent and nothing about your visitors.

If you paste a *management key* (optional, generated in Spargo at step 4 «Cookies and banner» of your site, «Settings» → «WordPress key»), the settings page also reads and writes the banner appearance — logo URL, colours, font, position, corners — through `https://api.spargosuite.com/public/consent/sites/<your site key>/theme`. Those requests carry the management key, the appearance values you chose and your site's URL in the user agent; nothing about your visitors or your content.

With a management key the plugin also reads the privacy policy, cookie policy and terms you published in Spargo → Cookies and privacy from `https://api.spargosuite.com/public/consent/sites/<your site key>/policies` (since 1.4.0), in the background (WP-Cron), about once an hour, when you open the settings page if the copy is older than that, and when you press **Update now** or **Create the pages**. Those requests carry the management key and your site's URL in the user agent; nothing about your visitors. The texts are kept on your site, so your pages do not depend on Spargo being reachable.

With a management key, when an administrator opens the **Summary** or **Policies** tab or the WordPress dashboard, the plugin also reads the figures of your site from `https://api.spargosuite.com/public/consent/sites/<your site key>/riepilogo` (since 1.7.0), at most every 15 minutes for each period: visits of the month, number of choices by type and by day, tools found by the last scan, and whether your plan includes the policies. Those requests carry the management key, the period asked for and your site's URL in the user agent; the answer holds totals only, no visitor and no receipt code.

If you use Elementor Pro and add the **Spargo** action to a form (since 1.6.0), each time a visitor submits that form and Elementor accepts it, your server sends to `https://api.spargosuite.com/public/consent/sites/<your site key>/modulo`, with the management key: the form's identifier and name, the path of the page, the email or phone and the name taken from the fields you chose in the action, the text of each acceptance checkbox and whether it was ticked, whether the contact goes to the Spargo CRM (the switch of the action), the site language, the plugin version, and the visitor's IP address and user agent. Spargo hashes the IP address with a secret before storing it; the clear IP is never kept. The other fields of the form, such as the message, are not sent. Nothing is sent from forms without the action, nor without a management key. This is the consent register of the site's forms, which the site owner can consult in Spargo.

Without a management key the plugin never contacts `api.spargosuite.com`.

* Terms of service: https://spargosuite.com/termini
* Privacy policy: https://spargosuite.com/privacy

== Installation ==

1. Install and activate the plugin.
2. Open **Spargo Cookie** in the admin menu and click **Create your free account**: Spargo (https://app.spargosuite.com/attiva-gratis) opens with your site already filled in. Choose a password, accept the terms, and you come back with the site connected. With an account already, click **I already have an account**.
3. Open your site in a private window: the banner is there. In Spargo, step 4 «Cookies and banner» of your site shows where the line ended up and what the last scan found.

You can also connect it by hand: create the site in Spargo → Cookies and privacy (https://app.spargosuite.com/lexai), copy its **site key** — at step 4 «Cookies and banner» → «Installation on the site», the value after `?site=` in the line of code Spargo shows you — paste it on the **Spargo Cookie** page and save. The page tells you whether Spargo recognises it.

If your theme has a tag manager pasted above `wp_head()`, leave "Move the banner script to the very top of <head>" on (it is, by default). It works on WordPress 6.9 or later, through the template output buffer of WordPress. On an older WordPress, move the tag manager below `wp_head()`, so that the banner starts first.

== Frequently Asked Questions ==

= Do I need a Spargo account? =

Yes. The banner is served by Spargo and your site's key, its consent register and its cookie scan live in the account. It is free for one site up to 3,000 visits a month: https://app.spargosuite.com/attiva-gratis creates the account and turns the free plan on in one step, and the **Create your free account** button on the settings page takes you there and back with the site connected.

= What happens when the free plan runs out of visits? =

You get an email at 80% and one when the allowance is reached. The banner keeps working for 48 hours more; then, until the 1st of the next month, it only allows technical cookies: it stays on the page and keeps blocking, analytics and advertising stay off, and visitors can only acknowledge it. Your site is never left without a banner. Moving to a paid plan brings back the full banner within a minute.

= Does it block YouTube videos and Google Maps? =

Yes. An embedded video or map is a third-party iframe: it is held until the visitor consents to its category, and a placeholder box takes its place with a button that turns on just that category.

= Does it work with page caching (WP Rocket, LiteSpeed, FlyingPress, NitroPack, W3 Total Cache…)? =

Yes. The banner runs in the visitor's browser, so a cached page behaves exactly like a fresh one. The script tag carries the attributes that keep optimisation plugins from deferring or delaying it. For PixelYourSite behind a page cache, turn on its "Enable AJAX filter values update" option (the settings page reminds you).

= Do I have to list my cookies or scripts? =

No. Spargo scans your site periodically, recognises the tools it finds and writes the cookie declaration; what it does not recognise is held anyway and listed for you to label if you want.

= Where is the consent register? =

In Spargo → Cookies and privacy → your site, step 4 «Cookies and banner» → «Consents». Each entry has a receipt code the visitor can quote; you can search it, export CSV/JSON and issue a sealed PDF proof that anyone can verify on a public page.

= Can it show my privacy and cookie policy? =

Yes, since 1.4.0. In Spargo → Cookies and privacy, open the site with the same address and press «Publish on the site»: at step 3 «Your additions» for the privacy and cookie policy, at step 5 «Terms» for the terms. Then, on the **Spargo Cookie** page, **Create the pages** publishes a Privacy Policy, a Cookie Policy and (if you published them) a Terms and Conditions page, and sets the WordPress privacy policy page. Or put `[spargo_privacy_policy]`, `[spargo_cookie_policy]`, `[spargo_terms]` where you want them. It needs the site's management key, which the connection button sets for you. The policies come with the paid plans that include them; the free plan is the banner.

= I have Spargo Consent installed. What do I do? =

Spargo Consent is the old name of this plugin. Install and activate Spargo Cookie: it finds the old plugin and asks you to deactivate it, with one button. From that moment Spargo Cookie does the work with the same settings and the same site key, and you can delete Spargo Consent: its settings stay, because Spargo Cookie uses them.

= What does uninstalling remove? =

The plugin's settings and its copy of the policies (the pages it created stay, as content of your site). Consents already recorded stay in your Spargo register; the visitors' choices stay in their browsers until they expire (12 months).

== Screenshots ==

1. The banner on a site: Accept and Reject weigh the same, and closing counts as a refusal.
2. A video on hold with its placeholder: one click turns on just that category.
3. The scan of your site in Spargo: what it uses, sorted by category.
4. The consent register: a receipt for every choice and a proof you can show.
5. The Spargo Cookie page in WordPress: visits this month, choices day by day and tools found. Sample figures.
6. Your privacy policy on a page of your site: written in Spargo, shown by a shortcode. A professional draft to have reviewed.

== Changelog ==

= 1.8.1 =
* **Spargo has moved to spargosuite.com.** The banner, the settings page and the links to your account now use `consent.spargosuite.com`, `api.spargosuite.com` and `app.spargosuite.com` instead of the same names on spargo.tech. The site key, the settings and the choices your visitors already made stay as they are: nobody is asked again, and nothing has to be saved.
* If your site sends a Content-Security-Policy that lists `https://consent.spargo.tech`, add `https://consent.spargosuite.com` to the same directives before updating, or the browser will not load the banner. The previous addresses keep working, so there is no hurry.

= 1.8.0 =
* **From the free plan to the paid one, starting from here.** The button in the Summary and Policies tabs opens Spargo, asks for the account this site is connected to, checks that the site is there before any payment and brings you back here when it is done. The banner stays on, with the same key and settings.
* The Summary tab also warns when more than 80% of the free visits are used, and the notices about the visits lead to the paid plan.
* A site on a paid plan that goes over its visits is no longer told that its free visits are finished.

= 1.7.0 =
* **Your figures inside WordPress.** The Spargo Cookie page now opens on a **Summary**: visits of the month, choices made in the banner, how many people accept or refuse, day by day over 7, 30 or 90 days, what they allow and the tools found on the site. A box on the dashboard shows the main three. It needs the management key, which the connection with Spargo brings by itself.
* **The page is divided into tabs**: Summary, Settings, Banner appearance, Policies. Nothing changed in the options and nothing has to be saved again.
* **The banner speaks French, German and Spanish** besides Italian and English, and follows the language of the page (this comes from Spargo's server, so it applies to every version of the plugin).
* Where the plan covers the banner only, the Summary and Policies tabs say so and show the plan that adds the policies.

= 1.6.4 =
* **NitroPack, WP-Optimize, Breeze and SiteGround Speed Optimizer.** With their options that delay or combine JavaScript, the banner was loaded at the visitor's first interaction, or later than the other scripts. The plugin now keeps its script out of those options by itself, with nothing to set.
* **Jetpack Boost.** With "Defer Non-Essential JavaScript" on, the banner script stays at the top of the page instead of moving to the bottom.
* **LiteSpeed Cache.** "JS Combine External and Inline" copied the trackers into a file of the site, where the banner could not recognise them. With the banner on, the well-known trackers stay out of that file.
* After the update, empty the cache of your optimisation plugin once: the pages it saved before still carry the old tag.

= 1.6.3 =
* **FlyingPress.** With "Delay JavaScript" on, FlyingPress loaded the banner only at the visitor's first interaction, after a tag manager that was not delayed. The plugin now keeps its script out of delay, defer and minification by itself, with nothing to set in FlyingPress, and purges the FlyingPress page cache once after the update.

= 1.6.2 =
* The banner script is moved to the top of `<head>` through the template output buffer of WordPress 6.9 and later (`wp_template_enhancement_output_buffer`): the plugin no longer opens an output buffer of its own. On older WordPress versions the script stays where `wp_head()` prints it.
* The notices asking to enter the site key, or to deactivate the old Spargo Consent plugin, appear on the Plugins screen only, and go away by themselves once done.

= 1.6.1 =
* The help texts follow the new **Cookies and privacy** area of Spargo: the site key is at step 4 «Cookies and banner» → «Installation on the site», the WordPress key at step 4 → «Settings», the privacy and cookie policy are published at step 3 and the terms at step 5. The links open the list of your sites. No change in behaviour.

= 1.6.0 =
* **Elementor Pro forms: the Spargo action.** In «Actions After Submit» of an Elementor Pro form there is now **Spargo**. At every successful submission your server sends Spargo the proof of consent — who (email, or phone when there is no email), the exact text of each acceptance checkbox and whether it was ticked, the page and the form — after Elementor has accepted it, with no script in the visitor's browser. A switch, on by default, also adds the contact to your Spargo CRM. The other fields of the form are not sent. It needs the site's management key (the connection button sets it); the action says so in the editor when the site is not connected. If Spargo cannot be reached, the visitor's form answers as usual.

= 1.5.0 =
* **New name: Spargo Cookie** (it was Spargo Consent). Same plugin, same settings. If the old Spargo Consent is still active, Spargo Cookie asks you to deactivate it and takes over at once with its settings and site key; deleting the old plugin afterwards does not remove them.
* **Spargo Cookie in the main menu**, with the Spargo icon, instead of Settings → Spargo Consent. The old address still opens the page.
* **Requires WordPress 6.6 or later.** WordPress loads the plugin's translations by itself: the language pack from translate.wordpress.org when there is one, otherwise the Italian that ships with the plugin.

= 1.4.0 =
* **Privacy policy, cookie policy and terms from Spargo LexAI on your pages.** The versions you approve in LexAI with «Publish on the site» appear through `[spargo_privacy_policy]`, `[spargo_cookie_policy]` and `[spargo_terms]`, or on the pages that **Create the pages** publishes for you (it also sets the WordPress privacy policy page). They are refreshed in the background about once an hour, or at once with **Update now**; the last text received stays on the site if Spargo cannot be reached. Only administrators see a line when a document has not been published yet; visitors see nothing.

= 1.3.4 =
* **PixelYourSite: adding to the cart waits for consent too.** PixelYourSite 12 queues its server-side events and sends them later; the check now runs where the event enters the queue, also when the product is added from WooCommerce's AJAX or from the block cart (Store API). In 1.3.3 those requests were not recognised and AddToCart could still reach Meta before consent.
* **Each channel asks for its own consent.** Server-side events to Meta, TikTok and the other ad platforms need marketing; those to Google Analytics 4 (Measurement Protocol) need statistics only.
* **Sites without WP-Cron.** Opening the settings page now also reads the signatures used to hold tracking scripts, and the page says whether they arrived. Scripts written by hand into the theme are not changed: the banner still holds them in the browser.

= 1.3.3 =
* **Tracking scripts held on the server.** A tracking script written into the page is downloaded by the browser before any JavaScript runs (the browser reads the page ahead), so its server received the visitor's IP address even though the banner then stopped the script. Now the scripts your theme and plugins enqueue, whose service needs consent, leave the server already held (`type="text/plain"`), and the banner loads them when the visitor accepts their category. The decision is the banner's own: the rules and signatures of your site come from Spargo and are refreshed in the background, never while a page is being built. Option on by default.
* **PixelYourSite: no server-side event before consent.** The events PixelYourSite sends to Meta (Conversions API) and TikTok from your server are now held until the visitor has consented to marketing, not only after a refusal. The pixel in the browser is unchanged.
* **Connect also brings the management key.** When the site has no management key yet, "Connect with Spargo" generates one and saves it, checked with Spargo first: the appearance section works without copying anything. The key travels after the `#` of the address, which no server receives.

= 1.3.2 =
* **PixelYourSite and Google Consent Mode.** PixelYourSite loads Google Analytics on a data layer of its own (`dataLayerPYS`), where the banner's Consent Mode signals did not arrive, and declared its own defaults there — usually all four granted. A visitor who accepted statistics but refused marketing got Google Analytics with the ad signals granted. Now the plugin answers PixelYourSite's four Consent Mode filters with the visitor's choice (statistics → `analytics_storage`; marketing → `ad_storage`, `ad_user_data`, `ad_personalization`; denied until the visitor chooses), sets the same values from the banner's live state on cached pages, and sends a `consent update` to PixelYourSite's data layer at every change of choice. Nothing changes when the PixelYourSite integration is turned off in the settings.

= 1.3.1 =
* **Google Fonts from Spargo.** Fonts that your theme, Elementor or another page builder loads from Google now arrive from Spargo's consent server, the same one that serves the banner, with the same names and weights. Until now the visitor's browser contacted Google before the banner could stop it, and the only fix was editing the theme by hand. The preconnect hints to Google's font hosts are removed too. On by default; you can turn it off on the settings page. A font link written by hand into a theme file is not changed.
* The banner keeps its own look on themes that style every button and heading: capital letters, letter spacing, padding and minimum heights set by the theme no longer reach the banner (this comes from Spargo's server, so it already applies to every version of the plugin).

= 1.3.0 =
* **Create your free account** now connects the site by itself. The button opens Spargo with your site's address, title and email filled in; once the account exists, Spargo creates the site and sends you back to the settings page with its key saved — nothing to copy and paste. **I already have an account** does the same after signing in, and reuses the site if Spargo already has it.
* The way back is protected by a one-time token tied to the administrator who clicked (30 minutes) and by a WordPress nonce: nobody else can make your site save a key.
* The address of the Spargo app can be changed for staging with the constant `SPARGO_CONSENT_APP_URL` or the filter `spargo_consent_app_url`, like the other two.

= 1.2.1 =
* The plugin now says that it needs a Spargo account and takes you to the page that creates it for free (https://app.spargo.tech/attiva-gratis). Until now every link opened Spargo's sign-in, and a new user had no way to tell that a free plan existed.
* The settings page no longer says "Connected" over a site whose free plan has run out of visits: it turns red, says how many visits were used and the day the banner starts again.
* WooCommerce: the order-attribution cookies (`sbjs_*`) wait for marketing consent and are removed on a refusal. Before, they were written at the first page view unless the WP Consent API plugin was installed.
* PixelYourSite: no PHP session (`PHPSESSID`, where PixelYourSite keeps traffic source and landing page) until marketing has been consented. Needs PixelYourSite 11.4 or later; older versions have their own "Disable session" setting.
* Fixed two sentences of the settings page where the word `<head>` was dropped.
* The description of the free plan in this readme was wrong: it said the banner never switches itself off. On the free plan it stops once the monthly visits are used up, after an email warning and 48 hours.

= 1.2.0 =
* The banner script now tells Spargo that it comes from this plugin (`via=wp`) and which version of it. It is what lets the owner of a Spargo account see how many sites really run the CMP and by which route — plugin, a line pasted by hand, or a page Spargo hosts. No personal data: the site key was already in the URL, and the two new values are the word `wp` and this plugin's version number.
* The connection check on the settings page no longer eats the site's monthly visit allowance. Until now every "check connection" counted as a visit against the plan, on a site nobody had visited.

= 1.1.0 =
* Banner appearance from WordPress: with a management key (generated on the site card in Spargo) the settings page lets you pick logo (media library), button colour, background, text colour, font (system, same as the site, serif), position and corners. Saved on Spargo, applied at once.

= 1.0.0 =
* First release: banner script first in <head> (output-buffer relocation), PixelYourSite consent filters, WP Consent API bridge, "Cookie preferences" link and shortcode, site-key check.

== Upgrade Notice ==

= 1.8.1 =
Spargo now answers from spargosuite.com. Nothing to save again. Only if your site sends a Content-Security-Policy, allow https://consent.spargosuite.com first.

= 1.8.0 =
A clearer way from the free plan to the paid one, from the Summary and Policies tabs. Nothing to save again.

= 1.7.0 =
Visits, consents and refusals on a page of your WordPress admin, with a box on the dashboard. The settings are where they were, in their own tab.

= 1.6.4 =
On sites with NitroPack, WP-Optimize, Breeze or SiteGround Speed Optimizer the banner loads at once. Empty the cache of that plugin once after the update.

= 1.6.3 =
On sites with FlyingPress the banner loads at once again, instead of at the first interaction.

= 1.6.2 =
Moving the banner script to the top of <head> now uses WordPress's own template output buffer (WordPress 6.9 or later). Nothing to configure.

= 1.6.1 =
Only texts: the plugin now points to the right places in Spargo's new Cookies and privacy area. Nothing to configure.

= 1.6.0 =
With Elementor Pro: the new Spargo action records the consent given in your forms from the server, and can add the contact to your Spargo CRM. Nothing changes on sites without it.

= 1.5.0 =
Spargo Consent is now Spargo Cookie, with its own entry in the main menu. Same settings: nothing to configure again. Needs WordPress 6.6 or later.

= 1.4.0 =
Your privacy and cookie policy from Spargo LexAI on your own pages, kept up to date: one button creates them.

= 1.3.4 =
Recommended with PixelYourSite and WooCommerce: AddToCart events no longer reach Meta before marketing consent.

= 1.3.3 =
Tracking scripts are held on the server, so their servers no longer receive visitors' IP addresses before consent; PixelYourSite's server-side events wait for consent too.

= 1.3.2 =
Recommended for sites with PixelYourSite: Google Analytics now receives the visitor's real consent for ads, also when only statistics were accepted.

= 1.3.1 =
Recommended if your theme or page builder uses Google Fonts: they now arrive from Spargo instead of Google, with no theme to edit.

= 1.3.0 =
Recommended for new sites: the site connects to Spargo with one button, no key to copy. Nothing changes on sites that are already connected.

= 1.2.1 =
Recommended, above all for shops: WooCommerce's order-attribution cookies now wait for consent. The settings page also tells you when a free plan has run out of visits.

= 1.2.0 =
Recommended. Nothing to do and nothing changes on the site: the banner simply says which route it came from, and the connection check stops consuming your monthly visits.

= 1.1.0 =
Optional: paste the site's management key to edit the banner appearance from WordPress. Nothing changes if you don't.

= 1.0.0 =
First release.
