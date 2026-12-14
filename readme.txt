=== Tensorust Tools ===
Contributors: tensorust
Tags: llm, ai pricing, compliance, drone, calculator
Requires at least: 6.3
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Live LLM API price tables and a cost calculator, a US restricted-party name check, a drone TFR map and other free tools as blocks and shortcodes.

== Description ==

Tensorust Tools adds five blocks (and matching shortcodes) that work without an account or API key:

* **LLM API Price Table**: input, output and cached-input prices per 1M tokens for about 1,000 models from OpenAI, Anthropic, Google, Mistral, xAI, DeepSeek, AWS Bedrock, OpenRouter and more. Filter by provider, limit rows, and let visitors search the table.
* **LLM Cost Calculator**: visitors pick a model, enter tokens per request and requests per day, and see the cost per request, per day and per month, plus lower-cost models for the same workload.
* **Restricted Party Check**: for procurement, compliance and supplier pages. Checks a company name against public US lists (Section 889, DoD 1260H Chinese military companies, FCC Covered List, UFLPA Entity List, BIOSECURE) and links each match to its official notice.
* **Drone TFR Map**: a map of current FAA temporary flight restrictions. Visitors click a spot to see whether it is inside or near a TFR.
* **Tensorust Tool Embed**: embed a free tool from tools.tensorust.com in a frame: token counter, model comparison, context-window lookup, LLM budget planner, drone serial lookup, Section 889 check, SBOM generator and viewer, and more.

= Optional paid features =

Every tool works without a key. If you have a Tensorust subscription, add its key under **Settings > Tensorust Tools**:

* **llm-prices Pro key**: the price table switches to the hourly-refreshed Pro data with model display names, batch prices and the date each price was checked.
* **Restricted-party screening key**: the check becomes a full screen with sanctions lists, ownership and affiliate matches, rule flags and a hit / review / clear decision with reasons.

Keys are stored in your WordPress database and used only by your server. They are never sent to visitors' browsers.

= Privacy =

* No tracking, no cookies, no analytics.
* Credit links are off by default. A small "Powered by Tensorust" link appears only if you turn it on in the settings.
* Visitors' browsers talk only to your own site's REST API (`/wp-json/tensorust-tools/v1/`), except for map tiles and the Tool Embed frame (see External services).

= Shortcodes =

`[tensorust_llm_prices provider="anthropic,openai" limit="50" search="yes"]`

`[tensorust_llm_calculator model="claude-sonnet-5-5"]`

`[tensorust_restricted_party_check]`

`[tensorust_tfr_map lat="38.8977" lon="-77.0365" zoom="8" height="480"]`

`[tensorust_embed tool="token-counter" height="640"]`

Tools for `[tensorust_embed]`: llm-cost, compare, token-counter, llm-context-window, llm-price-changes, llm-budget-planner, tfr-check, drone-serial-lookup, section-889-check, sbom-generator, sbom-viewer.

== External services ==

This plugin displays data from external services. Each one is contacted only when a page contains the matching block or shortcode.

**Tensorust LLM price data** (prices.tensorust.com), operated by Tensorust LLC. Used by the price table and the cost calculator. Your server downloads the public price list (`/export/litellm.json`) and caches it for 6 hours. If you save an llm-prices Pro key, your server sends that key to `/v1/prices` instead and caches the result for 1 hour. No visitor data is sent.

**Tensorust Tools API** (tools.tensorust.com), operated by Tensorust LLC.
* Restricted Party Check: when a visitor submits the form, your server sends the name they typed to `/api/rp-check`. Results are cached for 1 hour.
* Drone TFR Map: your server downloads the current TFR list from `/api/tfr` (cached 10 minutes). When a visitor clicks the map, your server sends that latitude and longitude to `/api/tfr`.
* Tool Embed: the visitor's browser loads the chosen tool from `https://tools.tensorust.com/<tool>?embed=1` in an iframe, which sends the visitor's IP address and browser details to that site, as any web page does.

**Tensorust restricted-party feed** (feed.tensorust.com), operated by Tensorust LLC. Used only if you save a screening key: your server sends the name a visitor typed and your key to `/v1/screen`.

Tensorust privacy policies: [tools.tensorust.com/privacy](https://tools.tensorust.com/privacy) and [tensorust.com/privacy](https://tensorust.com/privacy).

**OpenStreetMap tiles** (tile.openstreetmap.org), operated by the OpenStreetMap Foundation. The Drone TFR Map loads map images directly in the visitor's browser, which sends the visitor's IP address and the map area being viewed. [Terms of use](https://osmfoundation.org/wiki/Terms_of_Use), [privacy policy](https://osmfoundation.org/wiki/Privacy_Policy).

The TFR data itself comes from the FAA. Restricted-party data comes from US government publications (Federal Register, FCC, eCFR, DHS); match rows link to the official notice.

== Installation ==

1. Install the plugin from **Plugins > Add New**, or upload the zip.
2. Activate it.
3. In the block editor, search for "Tensorust" and add a block, or paste a shortcode.
4. Optional: open **Settings > Tensorust Tools** to add a key or turn on the credit link.

== Frequently Asked Questions ==

= Do I need an account or API key? =

No. Every block works without a key. Keys only unlock the paid features listed above.

= How fresh is the data? =

LLM prices are cached for 6 hours on your site (1 hour with a Pro key). TFRs are cached for 10 minutes. Restricted-party lookups are cached for 1 hour per name.

= Is the restricted-party check a legal determination? =

No. It is a name match against public lists. Name matches need identity confirmation.

= Can I use the TFR map for flight planning? =

No. It is not for navigation. Get an official FAA briefing before every flight.

== Changelog ==

= 1.0.0 =
* First release: LLM price table, LLM cost calculator, restricted-party check, drone TFR map and tool embeds, as blocks and shortcodes.

== Upgrade Notice ==

= 1.0.0 =
First release.

== Third-party libraries ==

* Leaflet 1.9.4 (BSD-2-Clause), https://leafletjs.com, bundled in `assets/vendor/leaflet/` with its unminified source (`leaflet-src.js`).
