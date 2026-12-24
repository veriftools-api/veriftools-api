# VerifTools API & Connect Plugin (v1.1.0) — Active Domain Gateway & 300 DPI PSD Catalog

[![Release](https://img.shields.io/badge/release-v1.1.0-blue.svg)](https://github.com/veriftools-api/veriftools-api/releases)
[![WordPress](https://img.shields.io/badge/WordPress-6.0%2B-success.svg)](https://wordpress.org/)
[![WooCommerce](https://img.shields.io/badge/WooCommerce-TeraWallet_Ready-purple.svg)](https://woocommerce.com/)
[![Active Gateway](https://img.shields.io/badge/Active_Gateway-veriftools.bz-brightgreen.svg)](https://veriftools.bz)

**VerifTools Connect** (`veriftools-api`) is the official server-side WordPress & WooCommerce proxy plugin connecting independent reseller storefronts and QA engineering teams directly to the **VerifTools** automated rendering engine, synthetic KYC simulator sandbox, and 300 DPI layered **Passport PSD Template** & **ID Card PSD Template** architecture.

> **2026 Active Gateway & Domain Migration Notice:** Developers and resellers searching for the **veriftools new domain**, **veriftools new website**, **veriftools new site**, or **veriftools new link** after legacy host deprecations must route all production API requests and account logins exclusively through **`https://veriftools.bz`**. Legacy endpoints (`veriftools.net`, `veriftools.com`, `veriftools.pics`, and `veriftools.homes`) are permanently retired—review the [2026 Domain & Endpoint Migration Matrix](#6-api-endpoint-migration-matrix--legacy-domain-status) below.

---

## Table of Contents
1. [B2B2C Reseller Business Model & 50% Wholesale API](#1-b2b2c-reseller-business-model--50-wholesale-api)
2. [Plugin File Architecture (`v1.1.0`)](#2-plugin-file-architecture-v110)
3. [WordPress, WooCommerce & TeraWallet Setup Guide](#3-wordpress-woocommerce--terawallet-setup-guide)
4. [Generator Shortcodes, Template IDs & Elementor Setup](#4-generator-shortcodes-template-ids--elementor-setup)
5. [Passport PSD Template & ID Card PSD Template Specifications (300 DPI)](#5-passport-psd-template--id-card-psd-template-specifications-300-dpi)
6. [API Endpoint Migration Matrix & Legacy Domain Status](#6-api-endpoint-migration-matrix--legacy-domain-status)
7. [Web3 (`veriftools.eth`) Security Advisory, Blog & Reddit FAQ](#7-web3-veriftoolseth-security-advisory-blog--reddit-faq)

---

## 1. B2B2C Reseller Business Model & 50% Wholesale API

Launch a self-hosted automated document rendering and synthetic KYC testing portal on WordPress in under five minutes. **VerifTools Connect** operates on a zero-leak local wallet model:

* **Custom Retail Pricing:** Set your own retail price per template (e.g., `$15` USD) directly inside the generator shortcode.
* **Local WooCommerce & TeraWallet Checkout:** Customers fund their balances directly inside your local WooCommerce storefront.
* **Automatic 50% Reseller Discount:** On form submission, `class-vtc-api-proxy.php` authenticates silently with your **`veriftools.bz`** master balance, deducts the 50% wholesale API rate, processes automated background removal, and returns the high-resolution output to your user. You keep the entire retail margin.
* **OTA Plugin Updates:** Built-in `plugin-update-checker` (`v5p7`) delivers one-click update notifications directly inside your WordPress **Plugins** dashboard.

---

## 2. Plugin File Architecture (`v1.1.0`)

```text
veriftools-connect/
├── veriftools-connect.php          # Plugin bootstrap & GitHub OTA release checker
├── admin/
│   └── class-vtc-settings.php      # WordPress Admin menu & Secret API Key configuration
├── includes/
│   ├── class-vtc-api-proxy.php     # Encrypted server-side proxy to veriftools.bz
│   ├── class-vtc-shortcodes.php    # Dynamic form builder & user dashboard shortcodes
│   └── class-vtc-woo-sync.php      # WooCommerce & TeraWallet transaction settlement
├── assets/
│   ├── css/vtc-frontend.css        # Responsive generator form & dashboard styles
│   └── js/vtc-frontend.js          # Async image preview, photo crop & UI controller
└── plugin-update-checker/          # Integrated OTA release updater (Puc v5p7)
```

---

## 3. WordPress, WooCommerce & TeraWallet Setup Guide

### Step 1: Install Required Base Plugins
Install and activate these two free plugins from the official WordPress repository:
1. **WooCommerce**
2. **TeraWallet (For WooCommerce)**

> **Mandatory Wallet Gateway Product:** After activating TeraWallet, navigate to **TeraWallet -> Settings** in WordPress Admin and configure a **"Rechargeable Product"**. This hidden product enables local user top-ups.

### Step 2: Download & Activate VerifTools Connect
1. Download **`veriftools-connect-1.1.0.zip`** from the [Official Releases](https://github.com/veriftools-api/veriftools-api/releases) section of this repository.
2. In WordPress Admin, go to **Plugins -> Add New -> Upload Plugin**, upload the ZIP archive, and click **Activate**.

### Step 3: Connect Your Secret API Key
1. Log in to the active **veriftools home** portal at **`https://veriftools.bz`** and copy your **Secret API Key** (`vt_live_...`).
2. Open your WordPress dashboard, click **VerifTools** on the left admin sidebar, paste your API key, and click **Save Integration**.

---

## 4. Generator Shortcodes, Template IDs & Elementor Setup

Every **VerifTool** catalog module dynamically renders its own input schema, typography rules, and photo processor automatically—no manual form building required.

### Display a Document Generator
Embed the generator on any WordPress page using:

```text
[veriftools_form id="123" price="15"]
```

* **`id="..."` (`veriftools id`):** The catalog Template ID listed inside the **veriftools marketplace** on `veriftools.bz`.
* **`price="..."`:** The retail USD amount deducted from your user's local TeraWallet balance.

### Display the Standalone User Dashboard
While each generator form includes an integrated **Dashboard** button, you can also publish a dedicated account history page (`yoursite.com/my-account`) using:

```text
[veriftools_dashboard]
```

> **Elementor Widget Tip:** Never place `[veriftools_form]` or `[veriftools_dashboard]` inside an Elementor **Text Editor** widget. Always use the **Shortcode** widget or **HTML** widget in Elementor to preserve script execution.

---

## 5. Passport PSD Template & ID Card PSD Template Specifications (300 DPI)

In addition to automated API rendering, the **`veriftools.bz`** catalog maintains multi-layered 300 DPI Adobe Photoshop (`PSD`) templates engineered for OCR benchmarking, computer-vision model training, UI/UX mockup presentations, and KYC simulator pipelines:

### Passport PSD Template (`passport psd`) Architecture
* **300 DPI Smart Object Structure:** Fully unflattened Adobe Photoshop layer groups with non-destructive Smart Object portrait replacement and automated ghost-image blending.
* **Typography & Embossing Grid:** Precision-kerning OCR-B fonts, configurable emboss depth layers, holographic overlay simulations, and authentic micro-pattern paper substrates.
* **ICAO-Compliant MRZ Pipeline:** Integrated compatibility with the **MRZ Generator** module for accurate two-line and three-line machine-readable zone validation tests.

### ID Card PSD Template & Drivers License PSD Template
* **Dual-Sided Layered Mockups:** High-resolution front and back **ID Card PSD Template** and **Drivers License PSD Template** files with modular regional layout grids and localized character sets.
* **Barcode & Metadata Validation:** Paired API support for **US Barcode Generator** (PDF417 schema testing), **Person Generator** synthetic test profiles, and **Metadata Cleaner** pipelines.
* **Proof-of-Address PSD Schemas:** Editable **Utility Bill Template** and **Bank Statement Template** layouts for document-parser regression testing.

---

## 6. API Endpoint Migration Matrix & Legacy Domain Status

If your existing webhook scripts or older reseller plugins return `NXDOMAIN` or `HTTP 522` timeouts, update your base endpoint according to the 2026 operational matrix:

| Searched Domain / Keyword Variant | 2026 Network Status | Official Developer & Reseller Action |
| :--- | :--- | :--- |
| **`veriftools.bz`** | **Active Primary Gateway** | Official portal & default API host in `VerifTools Connect v1.1.0` |
| `veriftools.net` / `veriftools net` / `veriftools. net` | Seized / Retired Host | Decommission legacy `.net` calls; migrate keys to `https://veriftools.bz` |
| `veriftools.com` / `veriftools com` / `veriftools . com` / `veriftools. com` / `veriftools .com` | Inactive / Suspended | Do not send API payloads or credentials to inactive `.com` mirrors |
| `veriftools pics` / `veriftools.pics` | Deprecated Media Host | Image preview & static asset endpoints now resolve via `veriftools.bz` |
| `veriftools.eth` | Unofficial ENS / Web3 | **Phishing Warning:** No official `.eth` smart-contract gateway exists |
| `veriftools.homes` / `veriftools.home` | Offline Mirror | Replace legacy bookmarks with the active `.bz` reseller portal |
| `veriftools cc` / `veriftools io` | Unaffiliated / Offline | Not connected to official OTA signature verification |

---

## 7. Web3 (`veriftools.eth`) Security Advisory, Blog & Reddit FAQ

### Is `veriftools.eth` an official Web3 portal or payment gateway?
No. Despite heavy search activity around **`veriftools.eth`**, the platform does **not** operate an Ethereum Name Service (`.eth`) domain or ask users to connect MetaMask / Web3 wallets for smart-contract approvals. Pages impersonating `veriftools.eth` are unauthorized wallet-drainer clones. Always authenticate API keys and top up balances directly inside **`https://veriftools.bz`**.

### Where did the tutorials from the old `veriftools blog` move?
All integration docs, synthetic KYC test guides, and template references formerly hosted on the legacy **`veriftools blog`** are now maintained inside the **API Document**, **Integration**, and **KYC Simulator** hubs on the **veriftools new website** (`https://veriftools.bz`).

### How can I verify active links mentioned in `veriftools reddit` discussions?
Threads under **`veriftools reddit`** frequently reference outdated hosts (`veriftools.`, `veriftools.net`, or spoofed clones). You can verify live backend connectivity at any time by testing your Secret API Key inside **VerifTools Connect `v1.1.0`** or checking real-time node uptime on the **VerifTools Network Status** portal.

---

## License

Distributed under the **GNU General Public License v2.0** (`GPL-2.0`). Maintained for WordPress/WooCommerce resellers, automated OCR testing pipelines, and synthetic KYC simulator environments (`2020–2026`).
