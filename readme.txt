=== ConsentDodo Cookie Consent ===
Contributors: vitaeafrica
Tags: cookie consent, cookie banner, gdpr, consent mode, privacy
Requires at least: 6.3
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.4.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Cookie consent made in Mauritius: blocks analytics and marketing until visitors agree, with Google Consent Mode v2 and proof of consent.

== Description ==

ConsentDodo asks visitors for their cookie consent in a short, clear window: two equal buttons, Deny and Allow all, and a link to choose category by category. Everything optional stays switched off until they decide.

**For visitors**

* A compact window: your website's name at the top (and, only if you switch it on, the ConsentDodo mark), then the message, Deny and Allow all side by side, and "Choose what to allow". Choosing opens, in the same window, every category with its description, switch and cookie list, the visitor's consent receipt, and a short "About cookies".
* "Deny" and "Allow all" look exactly the same. Every optional category starts switched off.
* A round "Cookie settings" button, and any link to `#cookie-settings`, reopen the window on every page. Withdrawing consent deletes the cookies of the categories switched off.
* Keyboard and screen-reader friendly: focus stays in the window, Escape closes it when a choice already exists, switches use `role="switch"`.

**For site owners**

* The Vitae look: a white window with magenta-to-sunset buttons and side line, every text at 4.5:1 contrast or more, in the site's own font.
* Choose the position (centre, or bottom left, centre or right), a backdrop, the name shown in the window and every word. Leave a text empty to use the default text, which is translatable.
* Integrations that wait for consent: Google Tag Manager, Google Analytics 4, Microsoft Clarity, Meta Pixel. Mark any other script or embed with `data-cdodo-category` and it waits too.
* Google Consent Mode v2, Basic (default: nothing from Google loads before consent) or Advanced.
* Honours the Global Privacy Control browser signal.
* Proof of consent: each choice is recorded (random consent ID, time, choice, categories, policy version, shortened IP address, browser, page), searchable and exportable as CSV, and deleted automatically after the period you set.
* One click creates a Cookie Policy page whose cookie list stays up to date (`[consent_dodo_cookie_list]`), plus `[consent_dodo_cookie_settings]` for a settings link anywhere.
* AI wording review: checks the banner's wording for pressure, unclear purposes and anything that may mislead, and suggests plainer text. It runs on your own computer with the AI built into Google Chrome (Gemini Nano): your text isn't sent anywhere and nothing is saved until you choose. It needs Chrome 148 or later on a computer that can run Chrome's built-in AI; elsewhere the button explains what is needed, and everything else works as usual.
* A before-consent check: fetches your home page as a new visitor and lists any tracker, embed or cookie that loads before a choice. Run it after every site update.
* An overview with a compliance checklist, and a box on the WordPress Dashboard.
* Works with page caching: the window is drawn in the browser.

ConsentDodo is built for the Mauritius Data Protection Act 2017 and the EU GDPR / ePrivacy Directive. It provides the technical means for valid consent; your own policies and the purposes you declare remain your responsibility.

== External services ==

ConsentDodo itself does not contact any external service. It only loads the third-party tools whose IDs you enter on the Integrations screen, and only after the visitor allows their category (in "Advanced" Consent Mode, Google's tags load at once but without cookies until consent):

* **Google Tag Manager** — loads the container you configure. Sends the page address and technical data to Google. Loaded from `https://www.googletagmanager.com/gtm.js` when a Tag Manager ID is set. [Terms](https://marketingplatform.google.com/about/analytics/tag-manager/use-policy/), [Privacy](https://policies.google.com/privacy).
* **Google Analytics 4** — measures visits. Sends page views, device and usage data to Google. Loaded from `https://www.googletagmanager.com/gtag/js` when a GA4 ID is set. [Terms](https://marketingplatform.google.com/about/analytics/terms/us/), [Privacy](https://policies.google.com/privacy).
* **Microsoft Clarity** — records how visitors use pages. Sends usage and device data to Microsoft. Loaded from `https://www.clarity.ms/tag/` when a Clarity project ID is set. [Terms](https://clarity.microsoft.com/terms), [Privacy](https://privacy.microsoft.com/privacystatement).
* **Meta Pixel** — measures advertising. Sends page views and browser data to Meta. Loaded from `https://connect.facebook.net/en_US/fbevents.js` when a Pixel ID is set. [Terms](https://www.facebook.com/legal/terms/businesstools), [Privacy](https://www.facebook.com/privacy/policy/).

The optional "ConsentDodo · powered by Vitae" mark (off by default) is plain text and an inline image; it links nowhere and loads nothing. The before-consent check requests only your own home page.

== Privacy ==

Consent records are stored in your own database (table `{prefix}consent_dodo_log`): a random consent ID, the time, the choice and categories, the policy version, the IP address with its last part removed (IPv4 /24, IPv6 /48), the browser's user agent and the page path. Records are deleted automatically after the retention period you choose (24 months by default) and can be exported as CSV. The visitor's choice is kept in a first-party cookie, `consent_dodo`, for the period you choose (180 days by default). Uninstalling removes the settings; consent records are kept as proof unless `CONSENT_DODO_DELETE_RECORDS` is defined as true.

== Installation ==

1. Upload the plugin and activate it.
2. Open **ConsentDodo** in the admin menu. Enter your Tag Manager or Analytics ID under **Integrations**.
3. Under **Rules & tools**, create the Cookie Policy page.
4. Choose the position and wording under **Banner & look**.

== Frequently Asked Questions ==

= Does the AI wording review send my text to an AI company? =

No. ConsentDodo uses the AI model that Google Chrome runs on your own computer (the Prompt API). ConsentDodo makes no request for it and sends nothing anywhere. The first time, Chrome itself may download its AI model from Google, as part of Chrome; that download is between your browser and Google and does not involve your website. Visitors never run the AI: it is only in your admin screens.

= Can analytics be switched on by default? =

No. Under the GDPR and the Data Protection Act 2017 consent must be given actively; pre-ticked boxes are not valid consent (CJEU, Planet49, C-673/17). "Allow all" remains a single click.

= Does it work with page caching? =

Yes. The window is drawn in the browser from settings printed in the page, and choices are saved through the REST API.

= How do I block my own scripts until consent? =

Change `<script>` to `<script type="text/plain" data-cdodo-category="analytics">` (or marketing / functional). For external files use `data-cdodo-src="…"`; for iframes use `data-cdodo-category` and `data-cdodo-src` instead of `src`.

== Screenshots ==

1. The consent window: Deny and Allow all, equal, and "Choose what to allow".
2. Choose what to allow: categories, switches and cookies.
3. Banner & look: the 9-position picker and the wording.
4. Overview with the compliance checklist.
5. AI wording review: suggestions from the AI built into Google Chrome, on your own computer.

== Changelog ==

= 1.4.1 =
* The window can be placed in any of nine positions.
* The Cookie Policy page describes consent records only when they are switched on.
* Renamed ConsentDodo Cookie Consent.

= 1.4.1 =
* New: AI wording review on the Banner & look screen, using the AI built into Google Chrome on your computer. Nothing is sent anywhere.

= 1.4.1 =
* Built from the same source as ConsentDodo Pro, so both always have the same banner and blocking.
* If ConsentDodo Pro is active on the website, this plugin steps aside (Pro already contains it). Deleting this plugin keeps the settings while ConsentDodo Pro is installed.
* A small "Get ConsentDodo Pro" link on the Overview screen, which you can hide.

= 1.2.0 =
* ConsentDodo Pro is now a separate add-on (sold at portal.vitae.africa). ConsentDodo itself makes no licence or update calls.

= 1.1.0 =
* A white window with the Vitae buttons and side line.
* Default wording is empty in the settings and translatable: the window follows the site language.
* The "powered by Vitae" mark is off by default.
* New hooks for add-ons: consent_dodo_positions, consent_dodo_screens, consent_dodo_text, consent_dodo_field_placeholder, consent_dodo_tools_buttons, consent_dodo_tool; a choice for one page view (config "preset").
* The Cookie Policy page is created in the site language.

= 1.0.0 =
* First release of ConsentDodo by Vitae.

== Upgrade Notice ==

= 1.2.0 =
If you use ConsentDodo Pro, install the ConsentDodo Pro add-on and enter your licence key in ConsentDodo → Licence.

= 1.1.0 =
Wording you never changed now follows the site language. Wording you wrote is kept.
