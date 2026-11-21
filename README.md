# Simple Simple Client Wheel

An Elementor widget for the WordPress Case Studies post type. Its desktop wheel and mobile swipe rail share the same case-study data. The page also renders a usable case-study link list before JavaScript initializes.

## Editing a client

Open a Case Study in WordPress and use its **Client Wheel profile** panel. Set the client name, industry, preview image and crop, one-line description, summary, services, and optional result. The card uses the case study’s permalink and falls back to its title, excerpt, and featured image when needed.

In Elementor, select the **Client Wheel** widget. The **Content** tab lets you choose all published cases or a selection, drag clients into order, hide individual cases, choose the opening client, and toggle filters and results. The **Style** tab controls colors, typography, spacing, image proportions, wheel height, and mobile tile width.

## Installation and migration

The plugin needs WordPress, Elementor, and a registered post type named **case-studies**. Zip the plugin files inside a **simple-simple-client-wheel** folder, then upload it from WordPress **Plugins → Add Plugin → Upload Plugin** and activate it.

Administrators can import profiles from **Case Studies → Import Client Wheel profiles**. Paste a JSON array with a **slug** for each published case and the fields below. The import validates all slugs before saving profile fields.

| Field | Value |
| --- | --- |
| slug | Published case-study slug |
| name, industry, subtitle, summary | Preview copy |
| result, result_label | Optional result and its context |
| services | Array of strategy, branding, advertising, analytics, or web-development |
| image_id | WordPress Media Library image ID |
| image_url | Optional image URL from the site’s uploads directory |
| crop_x, crop_y | Focal point percentages |
| fit | cover or contain |

Package a committed version with Git:

    git archive --format=zip --prefix=simple-simple-client-wheel/ -o simple-simple-client-wheel.zip HEAD
