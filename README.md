# Tensorust Tools for WordPress

Blocks and shortcodes that put live data tools on any WordPress site:

| Block | Shortcode | What it does |
|---|---|---|
| LLM API Price Table | `[tensorust_llm_prices provider="anthropic,openai" limit="50"]` | Input, output and cached-input prices per 1M tokens for about 1,000 LLM API models, with a search box |
| LLM Cost Calculator | `[tensorust_llm_calculator model="claude-sonnet-5-5"]` | Cost per request, day and month for any model, plus lower-cost models for the same workload |
| Restricted Party Check | `[tensorust_restricted_party_check]` | Checks a company name against public US lists (Section 889, DoD 1260H, FCC Covered List, UFLPA, BIOSECURE) |
| Drone TFR Map | `[tensorust_tfr_map lat="38.9" lon="-77.0" zoom="8"]` | Map of current FAA temporary flight restrictions; click a spot to check it |
| Tensorust Tool Embed | `[tensorust_embed tool="token-counter"]` | Embeds a free tool from [tools.tensorust.com](https://tools.tensorust.com/?channel=wordpress) |

No account or key is needed. No tracking, no cookies, and no credit link unless you turn it on.

## Install

Download `tensorust-tools.zip` from the [latest release](https://github.com/tensorust-ai/tensorust-tools-wordpress/releases/latest), then in WordPress go to **Plugins > Add New > Upload Plugin**.

Requires WordPress 6.3+ and PHP 7.4+.

## Paid features

Add a key under **Settings > Tensorust Tools**:

- [llm-prices Pro](https://prices.tensorust.com/?channel=wordpress) key: hourly-refreshed prices with model display names, batch prices and check dates.
- [Restricted-party screening](https://tensorust.com/restricted-parties?channel=wordpress) key: full screen with sanctions lists, ownership and affiliate matches, rule flags and a hit / review / clear decision.

Keys stay on your server. Visitors' browsers only call your site's REST API.

## External services

See the "External services" section of [readme.txt](readme.txt).

## License

GPLv2 or later. Bundles [Leaflet](https://leafletjs.com) 1.9.4 (BSD-2-Clause).
