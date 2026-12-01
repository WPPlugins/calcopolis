=== Calcopolis - Calculator & Form Builder ===
Contributors: calcopolis
Tags: calculator, quote calculator, form builder, lead generation, cost calculator
Requires at least: 6.3
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Add pricing calculators, instant quote forms and lead capture to WordPress with Calcopolis. Works with Gutenberg, Elementor and shortcodes.

== Description ==

Build a pricing calculator in Calcopolis and embed it on your WordPress site. Let visitors get an instant estimate and request a quote. Start with a free Calcopolis account and publish using Gutenberg, Elementor, or a shortcode.

Help visitors estimate a price, explore their options and request a quote directly on your WordPress website.

**Calcopolis** connects WordPress to the Calcopolis calculator and form builder. Create an interactive calculator in the visual editor, connect your account, and add it to a page using a Gutenberg block, Elementor widget or shortcode.

Turn a complicated price list into a clear, interactive estimate. Collect contact details alongside the visitor's answers, notify your team and measure how often your calculators generate leads.

[Explore Calcopolis](https://calcopolis.com/) | [Calculator templates](https://calcopolis.com/templates/) | [Plans and limits](https://calcopolis.com/pricing/)

= Pricing calculators and quote forms =

Let visitors calculate an estimate based on the services, quantities, packages and extras they choose. Use formulas and conditional logic to model your pricing, and show results as they change their answers.

Build calculators for website projects, marketing services, catering, moving services, packaging and other businesses with configurable pricing.

Explore the [Pricing Calculator Builder](https://calcopolis.com/solutions/pricing-calculator-builder/) and [Quote Calculator Builder](https://calcopolis.com/solutions/quote-calculator-builder/).

= Lead generation with context =

Add contact fields to your calculator so visitors can request a follow-up after exploring their options. Keep their details and submitted answers together in Calcopolis, and export leads as CSV when needed.

Configure email notifications to help your team respond to enquiries. Track form views, leads and goals to understand how visitors use your calculators.

Learn more about the [Lead Generation Calculator Builder](https://calcopolis.com/solutions/lead-generation-calculator/).

= More ways to explain your offer =

* **ROI and savings calculators:** help prospects compare scenarios, estimate savings and understand the value of your service. See the [ROI Calculator Builder](https://calcopolis.com/solutions/roi-calculator-builder/).
* **Product pricing configurators:** calculate prices from selected options, quantities and add-ons. Explore the [Product Pricing Configurator](https://calcopolis.com/solutions/product-pricing-configurator/).
* **Forms with calculations:** combine inputs, formulas, conditional logic, multiple steps, charts and tables. See the [Form Builder with Calculations](https://calcopolis.com/solutions/form-builder-with-calculations/).

= Build visually, with AI assistance when you need it =

Start from a template or create a calculator from scratch in the Calcopolis editor. Use AI assistance to create and refine your form, then review the formulas, layout and results before publishing.

Choose a theme and adjust colors, fonts and layout in Calcopolis. Embedded calculators are responsive, so visitors can use them on desktop and mobile devices. Custom CSS and JavaScript extensions are available on paid plans.

Explore the [AI Calculator Builder](https://calcopolis.com/solutions/ai-calculator-builder/) or browse [all Calcopolis features](https://calcopolis.com/features/).

= Add calculators to WordPress without copying scripts =

* **Gutenberg block:** choose a published form directly in the block editor. The form picker currently requires administrator permissions (`manage_options`).
* **Elementor widget:** select a published form while building your page. Elementor is optional; the block and shortcode work without it.
* **Shortcode:** insert `[calcopolis id="company_id/hashcode"]` in content that supports WordPress shortcodes.
* **Embedding options:** configure an anchor, before/after placement, loading animation and lazy loading.
* **Default values:** set initial variable values in the Gutenberg block or Elementor widget, with an advanced JSON option for additional configuration.

Publish changes in Calcopolis and your embedded calculator updates without editing the WordPress page. Initial variable overrides saved in a block or widget remain in place until you change them in WordPress.

= Your forms and recent statistics in wp-admin =

Connect once using OAuth, without copying an API key. The connection applies to the WordPress site and the Calcopolis account or organization that authorizes it.

Administrators can:

* Browse their forms, publication status and access roles.
* View form views, emails, leads and goals for the last 30 days.
* Open previews and edit forms in Calcopolis when their role permits editing.
* Open Calcopolis to create a new calculator.
* Refresh the forms list or disconnect the account.

The admin list displays up to 100 forms and shows a warning when that limit is reached. Shared forms returned by Calcopolis are included, with edit links available to owners and editors.

= Connect enquiries to your workflow =

Configure email actions and, on supported plans, webhooks and integrations in Calcopolis. HubSpot integration is available on the Professional plan. Google Sheets workflows can be configured using your own Google Apps Script endpoint.

Integration availability and usage limits depend on your Calcopolis plan. These workflows are configured in Calcopolis rather than in the WordPress plugin.

= Free plugin, with a free-forever Calcopolis plan =

The WordPress plugin is free. A Calcopolis account is required to create and host your calculators.

The Free plan has no expiry date and requires no credit card. It includes:

* 1 form.
* 1,000 form views per month.
* 50 leads per month.
* 50 emails per month.
* 20 AI credits per month.
* 5 MB storage.
* Statistics for views, leads and goals.
* Calcopolis branding on embedded forms.

Paid plans provide higher limits, remove Calcopolis branding and add custom CSS, custom JavaScript and additional automation and integration options.

See the [current plans and feature availability](https://calcopolis.com/pricing/).

= Requirements =

* A Calcopolis account and a published form.
* WordPress 6.3 or later.
* PHP 7.4 or later.
* An internet connection to Calcopolis services.
* Optional: Elementor for the Elementor widget.

= Support =

For account, calculator and integration help, contact support through your Calcopolis account or use the [Calcopolis contact page](https://calcopolis.com/contact/).

== Installation ==

1. Install Calcopolis through Plugins > Add New, or upload the plugin ZIP through Plugins > Add New > Upload Plugin.
2. Activate the plugin.
3. Open Calcopolis in wp-admin as an administrator and click Connect Calcopolis.
4. Sign in to Calcopolis and authorize the connection.
5. Create and publish a calculator in Calcopolis, or choose an existing published form.
6. Add the Calcopolis Gutenberg block or Elementor widget to your page and select a form. Alternatively, insert `[calcopolis id="company_id/hashcode"]`, replacing the example ID with your form's company ID and hash.
7. Save your page and check the calculator on the public website.

== Frequently Asked Questions ==

= Is Calcopolis free? =

The WordPress plugin is free. Calcopolis offers a free-forever plan with one form and monthly usage limits, with no credit card required. Paid plans provide higher limits and additional features. See the Pricing section above or visit the Calcopolis pricing page.

= Do I build calculators inside WordPress? =

You create, style and publish calculators in the Calcopolis web editor. The plugin connects your account, displays your forms and recent statistics, and helps you embed published forms in WordPress.

= Do I need Elementor? =

No. Use the Gutenberg block or shortcode without Elementor. If you use Elementor, the plugin also provides a dedicated widget.

= Who can connect the account and view statistics? =

Connecting, disconnecting, viewing the Calcopolis admin panel and retrieving the Gutenberg form list require the WordPress `manage_options` capability, normally held by administrators. Other users can insert content according to their WordPress permissions, but the Gutenberg form picker currently requires this administrator capability.

= Can I customize a calculator to match my website? =

Yes. Configure themes, colors, fonts and layout in Calcopolis. Paid plans also support custom CSS and JavaScript. The WordPress plugin does not provide a separate form styling editor.

= Do changes update automatically on my website? =

Yes. Published changes are delivered through the Calcopolis embed script without editing your WordPress page. Initial variable values saved in a block or Elementor widget continue to override the corresponding values until you change them locally.

= Does the shortcode support default variable values? =

The shortcode supports `id`, `anchor`, `position`, `animation` and `lazy`. Initial variable values and advanced JSON configuration are available in the Gutenberg block and Elementor widget, not in the shortcode.

= Where are leads stored? =

Leads collected by embedded forms are stored in Calcopolis, where you can manage and export them as CSV. Configured integrations may also send data to destinations you select. Leads are not stored in the WordPress database by this plugin.

= What happens if I disconnect my account? =

Disconnecting removes local connection tokens and cached form data and revokes the token in Calcopolis. Existing public embeds can continue working because they load from the Calcopolis CDN. Reconnect to browse forms and statistics in WordPress.

= What happens when I uninstall the plugin? =

Uninstalling removes the plugin's saved options, connection tokens and cache, including per-site settings on multisite installations. It does not delete your Calcopolis account, hosted forms or leads, or remove shortcode, block and widget content from your pages. Content containing an explicit embed ID may continue to load where the embed script remains present; plugin-dependent rendering requires the plugin to be active.

== External services ==

This plugin integrates with Calcopolis, an external service that hosts calculators, processes form actions and provides account and usage information. The features described below depend on the availability of Calcopolis services.

= Calcopolis account connection and admin API =

Service: https://calcopolis.com

When an administrator clicks Connect Calcopolis and authorizes access, WordPress communicates with Calcopolis through OAuth to establish the connection. This exchanges authorization information, including the site's OAuth callback URL, authorization code and access credentials. Subsequent authenticated requests retrieve the connected profile, forms, publication status, access roles, statistics and variable information needed by the admin panel and embedding controls.

WordPress stores OAuth tokens, connection profile information and a cache of the forms list. Saved page content also contains embedding attributes, which may include initial variable values. OAuth credentials are not included in public embeds.

= Public calculator embeds =

Services: https://cdn.calcopolis.com and https://calcopolis.com

When a page containing a calculator is loaded, or when lazy loading activates the embed, the visitor's browser requests the calculator's JavaScript bundle from the Calcopolis CDN. The URL includes the form's company ID and hash. The bundle contains the published calculator configuration.

The embedded calculator communicates with Calcopolis to record form views through a tracking pixel and to process configured actions. Depending on the form configuration and visitor interaction, transmitted data can include submitted field values and contact details, email action data, goal events and data used by webhook actions.

Form definitions, leads, contacts, aggregate statistics and event logs are stored in Calcopolis. The plugin does not add separate telemetry. The Calcopolis embed itself does not use cookies or localStorage and does not assign visitor identifiers in its statistics pipeline. Network requests necessarily disclose connection information, such as the requesting IP address, to the receiving infrastructure.

= Optional resources and integrations =

Depending on the form owner's settings, embedded forms may also load Google Fonts or Google reCAPTCHA, or contact URLs configured by the form owner. These optional services receive the requests and data needed to provide their functionality and may use cookies or other storage according to their own policies.

Configured automation actions may send selected form data to HubSpot, a user-provided webhook or a Google Apps Script endpoint. Data sharing depends on the actions enabled by the form owner. The plugin does not enable these integrations automatically.

Site owners should review their form settings and selected services when preparing their website's privacy information.

* [Calcopolis Terms of Service](https://calcopolis.com/terms/)
* [Calcopolis Privacy Policy](https://calcopolis.com/privacy/)

== Screenshots ==

1. Build interactive calculators and forms with the drag-and-drop editor. Add fields, set up formulas, and decide how visitors see their results.
2. Build a calculator with AI. Describe what you want to calculate, then refine the generated fields, formulas, and layout.
3. Embed pricing calculators, quote forms, and other interactive tools on your WordPress site using a block, widget, or shortcode.
4. Add a calculator with Gutenberg. Insert the Calcopolis block and select a published calculator directly in the WordPress editor.
5. Customize each embed. Enable lazy loading, choose a loading animation, and set initial variable values for the page.
6. Add a calculator with Elementor. Drag the Calcopolis widget onto your page and select a published calculator.
7. Track calculator performance in WordPress. See views, leads, and goal completions to understand which calculators drive enquiries.
8. Create forms that match your brand. Start with a template, customize the theme, colors, and fonts, and use AI to refine the form.

== Changelog ==

= 1.0.1 =
* WordPress.org compliance: enqueue embed scripts and styles via wp_enqueue_* / wp_add_inline_*.
* Prevent direct file access on the block editor asset file.
* Require WordPress 6.3+ for async script strategy support.
* Describe the external Calcopolis service, terms, and privacy policy on the admin screen.
* Make the block editor strings translatable.
* Keep OAuth success and error notices across the redirect back to WordPress.
* Redirect to the Calcopolis authorization URL only when its host matches the configured app.

= 1.0.0 =
* Initial release with OAuth connection, forms list, shortcode, Gutenberg block and Elementor widget.