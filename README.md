# Simple Simple Client Wheel

An Elementor widget for the WordPress Case Studies post type. Its desktop wheel and mobile swipe rail share the same case-study data. The page also renders a usable case-study link list before JavaScript initializes.

## Editing a client

Open a Case Study in WordPress and use its **Client Wheel profile** panel. Set the client name, industry, preview image and crop, one-line description, summary, services, and optional result. The card uses the case study’s permalink and falls back to its title, excerpt, and featured image when needed.

In Elementor, select the **Client Wheel** widget. The **Content** tab lets you choose all published cases or a selection, drag clients into order, hide individual cases, choose the opening client, and toggle filters and results. Open a row under **Client order** and choose **Edit preview in this widget** to set the preview for this instance. Blank fields inherit from the case study. The **Style** tab controls colors, typography, spacing, image proportions, wheel height, and mobile tile width.

For a dedicated page with the wheel near the top, add the **sscw-compact-page** CSS class to the outer Elementor container that wraps the page title and wheel. The desktop layout sizes the image and wheel against the viewport and places the tags and case-study link on one row.

## Installation

The plugin needs WordPress, Elementor, and a registered post type named **case-studies**. Zip the plugin files inside a **simple-simple-client-wheel** folder, then upload it from WordPress **Plugins → Add Plugin → Upload Plugin** and activate it.

Package a committed version with Git:

    git archive --format=zip --prefix=simple-simple-client-wheel/ -o simple-simple-client-wheel.zip HEAD
