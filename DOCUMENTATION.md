# WP Charity for WooCommerce – Documentation

This guide is for site administrators. It explains how to set up WP Charity for WooCommerce, create fundraising campaigns, let volunteers fundraise for you, and follow the money. For donors and volunteers, see the [User Guide](USER-GUIDE.md).

WP Charity for WooCommerce lets you:

- Create fundraising campaigns with goals, dates, a story, a picture and a video
- Take donations through WooCommerce, using any payment method your store supports
- Let volunteers create their own fundraising pages for your campaigns (peer-to-peer fundraising)
- See what each campaign has raised and download donations as a spreadsheet

## Requirements

- WordPress 7.1 or higher (tested up to 7.2)
- WooCommerce 7.0 or higher (tested up to 11.3.1); WooCommerce must be active
- PHP 7.4 or higher
- Works with WooCommerce's High-Performance Order Storage (HPOS) and the classic order storage

## Table of Contents

- [Requirements](#requirements)
- [Installation](#installation)
- [Settings](#settings)
- [Creating a Campaign](#creating-a-campaign)
- [Donation Products](#donation-products)
- [Volunteer (Child) Campaigns](#volunteer-child-campaigns)
- [The Volunteer Account Page](#the-volunteer-account-page)
- [Shortcodes](#shortcodes)
- [Reports](#reports)
- [Emails](#emails)
- [Fixing a Donation on the Wrong Campaign](#fixing-a-donation-on-the-wrong-campaign)
- [Uninstalling](#uninstalling)

## Installation

1. Install and activate **WooCommerce**.
2. Download WP Charity from [GitHub](https://github.com/wolffe/wp-charity), then go to **Plugins → Add New → Upload Plugin**, choose the zip file and click **Install Now**.
3. Click **Activate**.

After activation you'll see a **WP Charity** menu (heart icon) in your admin panel. Activation also adds a **Volunteer** user role. The plugin does not create any database tables; campaigns are stored as a WordPress post type and donations are WooCommerce orders.

## Settings

Go to **WP Charity → Settings & Reports**. There are three tabs: **Settings**, **Reports** and **Help**.

The **Settings** tab starts with a **Getting started** checklist. It ticks off each step as you finish it and links to the screen where you do it:

1. Choose a volunteer account page
2. Add the account form to that page
3. Link a WooCommerce product to a campaign
4. Publish your first campaign

Below the checklist:

| Section | Setting | What it does |
|---------|---------|--------------|
| Volunteer account page | **Account page** | The page where volunteers sign up, log in and manage their fundraising pages. The page must contain the `[fxm-account]` shortcode. |
| Volunteer fundraising pages | **When a volunteer creates a page** | *Wait for me to approve it* (default) saves new volunteer pages as drafts until you publish them. *Make it public straight away* publishes them immediately. |
| Emails | **Who should be told about new pages?** | Email addresses that are notified when a volunteer creates a fundraising page. Separate several addresses with commas. If empty, the site admin email is used. |
| Colours | **Buttons, tabs and links** | Background (default `#2f3542`) and text (default `#ecf0f1`) colour for buttons, tabs and links on campaign and account pages. |
| Colours | **Donate button** | Background (default `#2f3542`) and text (default `#ecf0f1`) colour for the main Donate button. |
| Advanced (optional) | **New volunteer webhook** | A GoHighLevel (or similar) webhook address that receives a volunteer's name, email and phone when they register. |
| Advanced (optional) | **Page approved webhook** | A webhook address called when you approve a volunteer's page. It sends name, email, phone and the account page address. |

Click **Save Changes** when you're done.

## Creating a Campaign

1. Go to **WP Charity → Add New**.
2. Enter a **title** and write the campaign **story** in the block editor. You can use any blocks, including images and embeds.
3. Set a **featured image** (recommended size 1200 × 630 pixels).
4. Fill in the **Campaign Settings** box below the editor:

| Field | What it does |
|-------|--------------|
| **Main campaign** | Leave as *None* for a normal campaign. Choose another campaign only if this page raises money for it (this is what volunteer pages do). |
| **Let volunteers fundraise for this campaign** | Shown on main campaigns. Lets volunteers create their own fundraising page for this campaign. |
| **Donation product** | The WooCommerce product donors pay through. Without one, the campaign cannot take donations. Volunteer pages always use their main campaign's product. |
| **Fundraising goal** | The amount you hope to raise. A progress bar shows how close you are. Leave empty for no goal. |
| **Hide goal progress once the target is reached** | Once the goal is met, hides the target, percentage, progress bar and thank-you message. The amount raised and the Donate button stay visible. |
| **Short Description** | A short summary shown on the campaign page and used by search engines. |
| **Start Date / End Date** | Shown on the campaign page as "Starts" and "Donations available until". Leave empty for an ongoing campaign. The dates are for display only: donations are not switched off automatically. |
| **YouTube Video URL** | A YouTube link shown on the campaign page. When the campaign also has a featured image, the page shows **Info** and **Video** tabs. |
| **Hide donation box** | Hides the automatic Donate/Share buttons on the campaign page, for example when you place them yourself with `[campaign_buttons]`. |

5. Click **Publish**.

Campaigns have no categories or tags. They use the standard WordPress publishing options (draft, pending review, private, password protected, scheduled).

### What the campaign page shows

- The featured image and/or video
- The campaign story
- A QR code for sharing the campaign (generated by the external service api.qrserver.com)
- The amount raised, the goal and a progress bar (when a goal is set), and "Goal reached. Thank you to all our donors!" once it is met
- The Donate and Share buttons, plus **Become a Volunteer** on main campaigns that allow volunteers
- The start and end dates and the short description
- A **Recent Donations** list with the last 10 donations, showing amount and date only (no names)
- On volunteer pages: the volunteer's name, photo and biography, and a "Part of" link to the main campaign

The progress bar counts the donations made to that campaign only. Donations to volunteer pages are not added to the main campaign's public progress bar. They are included in the **Total donated** column of the campaign list in the admin.

## Donation Products

Each main campaign needs a WooCommerce product to take donations.

### One fixed amount

1. Go to **Products → Add New**.
2. Name it, for example "Donation".
3. Choose **Simple product**, set the **Regular price** to the donation amount and tick **Virtual**.
4. Publish it, then choose it as the **Donation product** in your campaign.

The campaign page shows a **Donate** button that adds the donation to the cart.

### A choice of amounts

1. Create a **Variable product** with an attribute such as "Amount" and values like 10, 25 and 50.
2. Create a variation for each value, set its price and tick **Virtual**.
3. Choose the product as the campaign's **Donation product**.

The campaign page shows the amounts as options. The Donate button is enabled once the donor picks one.

### A custom amount

If one of the attribute values is **Custom**, choosing it shows an "Enter your donation amount" field. The amount is passed to WooCommerce as a "name your price" value, so you also need a compatible Name Your Price extension for WooCommerce installed and set up. WP Charity does not provide custom pricing on its own.

Recurring donations need a subscriptions extension such as WooCommerce Subscriptions.

### How donations are linked to campaigns

When a donor clicks Donate, the campaign ID is stored with the cart item and then on the order line. The order line shows the campaign name in the order screen and in WooCommerce emails. Because the link is per order line, one product can be used by many campaigns.

Totals count orders that are **Completed**, **Processing** or **On hold**. Pending payment, Failed, Cancelled and Refunded orders are not counted, and partial refunds are not subtracted.

## Volunteer (Child) Campaigns

Volunteers raise money for one of your main campaigns through their own fundraising page.

### Allowing volunteers

1. Edit a main campaign (one with *Main campaign* set to *None*).
2. Tick **Let volunteers fundraise for this campaign**.
3. Make sure it has a **Donation product** and is **published**.

A **Become a Volunteer** button then appears on the campaign page and links to your account page.

### How volunteers create a page

1. The volunteer signs up or logs in on your account page.
2. On the **New Campaign** tab they choose the main campaign, then enter a title, summary, story, goal, optional dates, an optional YouTube link and an image (JPG, PNG, GIF, WebP or AVIF). Choosing a main campaign fills in its goal and dates, which they can change.
3. They submit the page. Depending on your setting it is saved as a draft for approval or published straight away.

Volunteers can only choose published main campaigns that allow volunteers. A volunteer page uses its main campaign's donation product.

### Approving volunteer pages

When approval is required:

- The volunteer and the addresses under **Emails** are notified that a page is waiting for review.
- Volunteer pages appear under **WP Charity → Campaigns** with a **Volunteer** badge. Open one and click **Publish** to approve it.
- The volunteer gets an email with a link to their live page. The optional **Page approved webhook** is called.
- Volunteers can click **Remind admin to review** on a draft to send the review email again.

### The Volunteer role

New accounts created on the account page get the **Volunteer** role. Volunteers:

- Can create campaigns, edit their own campaigns and upload images, all from the account page
- Cannot edit or delete other people's campaigns
- Are sent to the account page instead of the WordPress dashboard when they log in or try to open wp-admin
- Cannot delete campaigns from the account page; ask them to contact you, or delete the campaign yourself under **WP Charity → Campaigns**

## The Volunteer Account Page

1. Go to **Pages → Add New** and give the page a title such as "My Account".
2. Add a **Shortcode** block containing `[fxm-account]`.
3. Publish the page.
4. In **WP Charity → Settings & Reports → Settings**, choose it as the **Account page** and save.

Logged-out visitors see **Log in**, **Sign up** and **Forgot password** tabs. Sign-up asks for first and last name, email, phone (optional) and password. If your site has a privacy policy page, they must also agree to it.

Logged-in volunteers see five tabs:

| Tab | Contents |
|-----|----------|
| **Dashboard** | A welcome message and a log-out link |
| **My Campaigns** | Their campaigns with status (Published or Draft) and **Edit**, **View Campaign**, **Share Campaign** and, for drafts, **Remind admin to review** links |
| **Donations** | Donations to their campaigns: amount, date, donor name, donor email and campaign |
| **New Campaign** | The form for creating or editing a fundraising page |
| **Profile** | Name, email, biography, profile picture and password |

## Shortcodes

| Shortcode | What it shows |
|-----------|---------------|
| `[fxm-account]` | The volunteer account area: log in, sign up and password reset when logged out; the account tabs when logged in |
| `[fxm-login]` | The log-in form on its own |
| `[fxm-signup]` | The sign-up form on its own |
| `[campaign_buttons]` | The donation form with Donate and Share buttons (and Become a Volunteer when allowed). Options: `campaign_id="123"` (defaults to the current campaign) and `align="left\|center\|right"` (defaults to left) |
| `[donation_box]` | The goal and progress bar, short description and Recent Donations list for a campaign. Options: `campaign_id="123"` (defaults to the current campaign) and `sticky="yes\|no"` (defaults to yes) |

Campaign pages show the donation box automatically, so these shortcodes are only needed to place the elements elsewhere or after ticking **Hide donation box**. A campaign's ID appears in the address bar when you edit it (`post=123`).

## Reports

Go to **WP Charity → Settings & Reports → Reports**.

- **Totals by campaign** lists every campaign with its status, goal, total raised, percentage of goal and number of orders, 20 per page. **View orders** shows a campaign's orders, and **Download (CSV)** saves them as a spreadsheet.
- **Every donation** lists each donation line, newest first: order number, donor name, email, customer number, amount, date, campaign and who created the campaign. **Download all donations (CSV)** saves the full list.

"Totals by campaign" counts the whole value of each order. "Every donation" counts only the donation line. The two differ when an order also contains other products or donations to more than one campaign.

The **WP Charity → Campaigns** list also has a **Campaign type** column (Parent, Volunteer, Allow Volunteer Campaigns badges) and a **Total donated** column. For main campaigns that allow volunteers, Total donated includes donations to their volunteer pages.

## Emails

| Email | Sent to | When |
|-------|---------|------|
| New page pending review | Addresses under **Emails** (or the site admin email) | A volunteer page is saved as a draft for approval, or the volunteer clicks Remind admin to review |
| Page submitted | The volunteer | Their page is saved as a draft for approval |
| Page approved | The volunteer | You publish their draft page |
| New donation | The author of each campaign in the order | The order becomes Processing, Completed or On hold |
| WooCommerce order emails | Donor and store admin | As usual; the campaign name is added to the order details |

Donation emails to campaign authors are sent in the background through WooCommerce's scheduler. Several donations to one author's campaigns in the same order are grouped into one email. If sending fails it is retried up to three times, five minutes apart. After fixing a mail problem, open the order and choose **Retry failed campaign author notifications** under **Order actions**.

## Fixing a Donation on the Wrong Campaign

Open the WooCommerce order. The **Donation campaign** box in the sidebar lists each order line with its current campaign. Choose the correct campaign and click **Assign** or **Reassign**. This changes only which campaign the line counts towards, not the payment or the product.

## Uninstalling

Deactivating the plugin removes the Volunteer role. Deleting the plugin from the Plugins screen also removes its settings, cached totals, queued donation emails and the campaign capabilities. Campaigns and the campaign links on WooCommerce orders are kept as donation records. Delete campaigns under **WP Charity → Campaigns** first if you want them removed too.
