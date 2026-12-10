# QuickChat Floating Widget

A lightweight WordPress plugin that adds a floating contact button with a menu of channels: WhatsApp, phone, SMS, email, Facebook Messenger, Instagram, Telegram and a built-in contact form. It supports business hours, device targeting and page exclusions.

**Developed by [Yahor Buiniakou](https://github.com/buiniakou).** License: GPL-2.0-or-later.

- No external services, fonts or libraries: one stylesheet, one vanilla JS file and inline SVG icons.
- Works with page caching. The contact form fetches a fresh nonce when it is submitted, and business hours are checked in the visitor's browser.
- Requires WordPress 6.3+, PHP 7.4+, and a theme that calls `wp_footer()`.

## Features

| Area | Options |
| --- | --- |
| Channels | Enable, destination, tooltip label and display order for each channel; prefilled WhatsApp message |
| Launcher button | 8 icons, optional text label (pill button), round / soft square / square shape, 3 sizes, pulse or bounce attention effect |
| Colors | Brand color, automatic or custom icon color, white, real app color or brand-colored channel buttons, optional shadow |
| Position | Bottom left or right, adjustable side and bottom distance (scaled to 70% on phones) |
| Display rules | Desktop / mobile / all devices, daily business hours with timezone (hide outside hours or show an Online/Offline badge), excluded page IDs |
| Click tracking | Counts widget opens, clicks per channel and sent form messages as anonymous daily totals (no cookies, IPs or personal data stored). Report with 7/30/90/365-day ranges on the **Clicks** tab, a dashboard widget, and optional GA4 / Tag Manager events: `quickchat_open`, `quickchat_click` (with `quickchat_channel`), `quickchat_form_sent` |
| Contact form | Emails the site's administration address with the visitor as Reply-To; nonce, honeypot and rate limit (5 messages per IP per 10 minutes) |

The settings screen (**Settings → QuickChat Widget**) has a live preview that updates as you change options.

## Installation

1. Build a ZIP from this repository:

   ```bash
   git archive --format=zip --prefix=quickchat-floating-widget/ -o quickchat-floating-widget.zip HEAD
   ```

2. In WordPress, go to **Plugins → Add New Plugin → Upload Plugin**, choose the ZIP, then **Install Now** and **Activate**.
3. Open **Settings → QuickChat Widget**, turn on at least one channel and save.

If you use a page cache or CDN, purge it after changing settings.

## Plugin structure

```text
quickchat-widget.php       Plugin header and loader
admin/                     Settings screen, its styles and live preview script
assets/css/widget.css      Frontend widget styles
assets/js/widget.js        Frontend menu, schedule and contact form logic
includes/settings.php      Options, validation and channel links
includes/appearance.php    Button classes and colors shared by frontend and preview
includes/widget.php        Frontend markup
includes/contact.php       AJAX contact form endpoints
includes/icons.php         Inline SVG icons
includes/stats.php         Click counts, report and dashboard widget
uninstall.php              Removes settings and counts when the plugin is deleted
```

## Changelog

### 1.3.0
- Click tracking: counts widget opens, clicks on each channel and sent contact-form messages. Counts are anonymous daily totals in their own table, kept for 400 days, with a per-visitor rate limit.
- New **Clicks** settings tab with totals, a daily chart, per-channel bars and a reset button, plus a "QuickChat · last 30 days" dashboard widget.
- Optional Google Analytics 4 / Tag Manager events through the site's existing gtag.js or dataLayer.
- Deleting the plugin now removes its settings and counts.

### 1.2.0
- New icon set: official WhatsApp, Messenger, Instagram and Telegram logos (from Simple Icons, CC0) and solid icons for everything else.
- Channel buttons can use real app colors. White buttons now show the app logos in their own colors.

### 1.1.0
- Redesigned settings screen with tabs, channel cards, toggle switches and a live preview.
- New button options: launcher icon, text label, shape, icon color, channel button style, shadow, edge offsets and a bounce effect.
- Warns when a destination is invalid instead of silently clearing it.
- Accepts `www.telegram.me` links.
- Developer credit and a Settings link on the Plugins screen.

### 1.0.0
- Initial release.
