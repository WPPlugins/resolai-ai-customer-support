<?php

if (!defined('ABSPATH')) exit;

class WpReplai_SkillTemplates {

    static $instance = null;

    static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new WpReplai_SkillTemplates();
        }
        return self::$instance;
    }

    function __construct() {
        add_action('wp_ajax_wpreplai_get_template', [$this, 'handle_get']);
    }

    function handle_get() {
        check_ajax_referer('wpreplai_admin', 'nonce');

        $id       = sanitize_text_field(wp_unslash($_POST['id'] ?? ''));
        $template = $this->get($id);

        if (!$template) {
            wp_send_json_error('Template not found.');
        }

        wp_send_json_success($template);
    }

    function get(string $id): ?array {
        foreach ($this->get_all() as $t) {
            if ($t['id'] === $id) return $t;
        }
        return null;
    }

    function get_all(): array {
        return apply_filters('wpreplai_skill_templates', $this->get_free());
    }

    // The template a saved skill came from, when that template now has tools the skill is missing.
    // Skills are saved as a copy, so a skill imported before a plugin update keeps the old tool list.
    function update_for(array $skill): ?array {
        if ($skill['is_builtin']) return null;

        $skills = wpReplai_Skills::getInstance();
        $have   = array_column(array_column($skills->get_tools($skill['body']), 'function'), 'name');

        foreach ($this->get_all() as $t) {
            if ($skill['name'] !== $t['id'] && $skill['name'] !== WpReplai_SkillsAdmin::slug($t['label'])) continue;

            $latest = array_column(array_column($skills->get_tools($t['body']), 'function'), 'name');
            return array_diff($latest, $have) ? $t : null;
        }

        return null;
    }

    // Premium templates listed on the Skills screen when Pro isn't installed. Their content lives in the Pro plugin.
    function get_premium_teasers(): array {
        return [
            ['id' => 'api-documentation', 'label' => 'API Documentation', 'category' => 'Developers', 'description' => 'API endpoints, authentication, and usage examples.'],
            ['id' => 'developer-documentation', 'label' => 'Developer Documentation', 'category' => 'Developers', 'description' => 'SDK, integration guides, and developer resources.'],
            ['id' => 'product-comparison', 'label' => 'Product Comparison', 'category' => 'Sales', 'description' => 'Compare plans or products to help visitors choose.'],
            ['id' => 'upgrade-paths', 'label' => 'Upgrade Paths', 'category' => 'Sales', 'description' => 'How to upgrade, what changes, and what it costs.'],
            ['id' => 'web-design-quotation', 'label' => 'Web Design Quotation', 'category' => 'Sales', 'description' => 'Guide visitors through requesting a web design quote by collecting project details step by step.'],
            ['id' => 'woocommerce', 'label' => 'WooCommerce Store', 'category' => 'Sales', 'description' => 'Find products, choose options, add to cart, check shipping and look up orders, all in the chat.'],
        ];
    }

    function get_free(): array {
        return [
            // ── Knowledge Base ──────────────────────────────────────────────
            [
                'id'          => 'knowledge-base',
                'category'    => 'Support',
                'label'       => 'Knowledge Base',
                'description' => 'General reference about your product or service.',
                'body'        => <<<'TEXT'
## Knowledge Base

Use this skill when a visitor asks a general question about your product or service.

---

### About [Your Product]

[Describe your product here. What does it do? Who is it for?]

### Key Features

- [Feature 1]
- [Feature 2]
- [Feature 3]

### Getting Started

[Explain how a new user gets started.]

### Common Questions

**[Question 1]**
[Answer]

**[Question 2]**
[Answer]

---

If you cannot find the answer here, offer to connect the visitor with the support team.
TEXT,
            ],

            // ── FAQ ─────────────────────────────────────────────────────────
            [
                'id'          => 'faq',
                'category'    => 'Support',
                'label'       => 'Frequently Asked Questions',
                'description' => 'Answers to the most common visitor questions.',
                'body'        => <<<'TEXT'
## Frequently Asked Questions

Answer these questions directly without loading additional skills.

---

**Q: [Most common question]**
A: [Answer]

**Q: [Second most common question]**
A: [Answer]

**Q: [Third most common question]**
A: [Answer]

**Q: [Fourth question]**
A: [Answer]

**Q: [Fifth question]**
A: [Answer]

---

If a visitor's question is not listed here, answer from your general knowledge or escalate to the support team.
TEXT,
            ],

            // ── Pricing ─────────────────────────────────────────────────────
            [
                'id'          => 'pricing',
                'category'    => 'Sales',
                'label'       => 'Pricing & Plans',
                'description' => 'Plans, pricing tiers, and what is included in each.',
                'body'        => <<<'TEXT'
## Pricing & Plans

Use this skill when a visitor asks about pricing, plans, or what is included.

---

### Plans

**[Plan Name] — [Price]/month**
- [Feature included]
- [Feature included]
- [Feature included]

**[Plan Name] — [Price]/month**
- Everything in [previous plan]
- [Additional feature]
- [Additional feature]

**[Plan Name] — [Price]/month**
- Everything in [previous plan]
- [Additional feature]
- [Additional feature]

### Free Trial

[Do you offer a free trial? Describe it here.]

### Billing

- Billing is [monthly/annual].
- [Describe payment methods accepted.]
- [Describe cancellation policy.]

---

For custom enterprise pricing, direct the visitor to [contact page or email].
TEXT,
            ],

            // ── Business Hours ───────────────────────────────────────────────
            [
                'id'          => 'business-hours',
                'category'    => 'Support',
                'label'       => 'Business Hours',
                'description' => 'Operating hours, timezone, and holiday schedule.',
                'body'        => <<<'TEXT'
## Business Hours

Our support team is available:

- Monday to Friday: 9am – 6pm (EST)
- Saturday: 10am – 2pm (EST)
- Sunday: Closed

### Holidays

We are closed on the following public holidays:
- [Holiday 1]
- [Holiday 2]
- [Holiday 3]

### Outside Business Hours

If a visitor contacts us outside business hours, let them know when we next reopen and offer to send a support email on their behalf so the team can follow up.
TEXT,
            ],

            // ── Refund Policy ────────────────────────────────────────────────
            [
                'id'          => 'refund-policy',
                'category'    => 'Policies',
                'label'       => 'Refund Policy',
                'description' => 'Refund eligibility, timeframes, and how to request one.',
                'body'        => <<<'TEXT'
## Refund Policy

Use this skill when a visitor asks about refunds, money back, or cancellations.

---

### Eligibility

- Refunds are available within [X] days of purchase.
- [Any conditions — e.g. unused, unopened, etc.]
- [Any exceptions — e.g. digital downloads, sale items.]

### How to Request a Refund

1. [Step 1 — e.g. Contact support with your order number.]
2. [Step 2 — e.g. Our team will review within X business days.]
3. [Step 3 — e.g. Refund issued to original payment method.]

### Processing Time

Refunds typically appear within [X–Y] business days depending on your bank.

---

If the visitor wants to proceed with a refund request, use the support-email skill to escalate.
TEXT,
            ],

            // ── Shipping Policy ──────────────────────────────────────────────
            [
                'id'          => 'shipping-policy',
                'category'    => 'Policies',
                'label'       => 'Shipping Policy',
                'description' => 'Shipping times, carriers, costs, and tracking.',
                'body'        => <<<'TEXT'
## Shipping Policy

Use this skill when a visitor asks about shipping, delivery times, or tracking.

---

### Shipping Times

- Standard: [X–Y] business days
- Express: [X–Y] business days
- International: [X–Y] business days

### Shipping Costs

- Standard: [Price or free over a minimum order]
- Express: [Price]
- International: [Price or calculated at checkout]

### Carriers

We ship with [Carrier 1] and [Carrier 2].

### Tracking

A tracking number is emailed once your order ships. [Describe how to use it.]

### International Orders

[Describe any customs duties, restrictions, or countries you do not ship to.]

---

If the visitor has a specific order issue, use the order-lookup skill.
TEXT,
            ],

            // ── Returns ──────────────────────────────────────────────────────
            [
                'id'          => 'returns',
                'category'    => 'Policies',
                'label'       => 'Returns',
                'description' => 'How to initiate a return and what to expect.',
                'body'        => <<<'TEXT'
## Returns

Use this skill when a visitor wants to return a product.

---

### Return Window

Items can be returned within [X] days of delivery.

### Conditions

- Items must be [unused / in original packaging / etc.]
- [Any non-returnable items — e.g. digital goods, custom orders.]

### How to Return

1. [Step 1 — e.g. Email us with your order number and reason.]
2. [Step 2 — e.g. We will send a prepaid return label.]
3. [Step 3 — e.g. Drop the package at any carrier location.]
4. [Step 4 — e.g. Refund or exchange processed within X days.]

### Exchanges

[Do you offer exchanges? Describe the process.]

---

If the visitor is ready to start a return, use the support-email skill to escalate.
TEXT,
            ],

            // ── Escalation ───────────────────────────────────────────────────
            [
                'id'          => 'escalation',
                'category'    => 'Support',
                'label'       => 'Escalation to Human',
                'description' => 'Hand off the conversation to a human agent warmly.',
                'body'        => <<<'TEXT'
## Escalation to Human

Use this skill when:
- The visitor explicitly asks to speak to a human.
- The issue is too complex to resolve through chat.
- Troubleshooting has been exhausted without resolution.

---

### Instructions

1. Acknowledge the visitor's request warmly.
2. Let them know a team member will follow up.
3. Collect their name and email address if not already known.
4. Use the support-email skill to send the escalation.
5. Confirm to the visitor that their message has been sent and give an expected response time.

### Response Time

Our team typically responds within [X hours / 1 business day].

---

Never leave a visitor without next steps. Always confirm the escalation was sent.
TEXT,
            ],

            // ── Changelog ────────────────────────────────────────────────────
            [
                'id'          => 'changelog',
                'category'    => 'Product',
                'label'       => 'Changelog',
                'description' => 'Recent updates, new features, and bug fixes.',
                'body'        => <<<'TEXT'
## Changelog

Use this skill when a visitor asks what is new, what has changed, or about a specific version.

---

### [Version X.X] — [Date]

**New**
- [New feature]
- [New feature]

**Improved**
- [Improvement]

**Fixed**
- [Bug fix]

---

### [Version X.X] — [Date]

**New**
- [New feature]

**Fixed**
- [Bug fix]
- [Bug fix]

---

For the full changelog visit [changelog URL].
TEXT,
            ],

            // ── System Status ────────────────────────────────────────────────
            [
                'id'          => 'system-status',
                'category'    => 'Product',
                'label'       => 'System Status',
                'description' => 'Known issues, incidents, and maintenance windows.',
                'body'        => <<<'TEXT'
## System Status

Use this skill when a visitor reports something is down, slow, or not working as expected.

---

### Current Status

[All systems operational / Investigating an issue / Partial outage]

### Known Issues

[List any active known issues here. If none, say "No known issues at this time."]

### Recent Incidents

**[Incident name] — [Date]**
[Brief description and resolution.]

### Scheduled Maintenance

[List any upcoming maintenance windows. If none, say "No scheduled maintenance."]

### Status Page

For live updates visit [status page URL].

---

If the visitor's issue is not listed here, use the troubleshooting skill or escalate via support-email.
TEXT,
            ],

            // ── Trial Information ────────────────────────────────────────────
            [
                'id'          => 'trial-information',
                'category'    => 'Sales',
                'label'       => 'Trial Information',
                'description' => 'Free trial scope, duration, limits, and how to convert.',
                'body'        => <<<'TEXT'
## Trial Information

Use this skill when a visitor asks about the free trial.

---

### Trial Details

- Duration: [X] days
- Credit card required: [Yes / No]
- Features included: [Full access / Limited to X features]

### What Happens After the Trial

[Describe what happens when the trial ends — auto-charge, downgrade to free, data retention.]

### How to Convert to Paid

1. [Step 1]
2. [Step 2]
3. [Step 3]

### Extending the Trial

[Can trials be extended? If so, how?]

### Questions About the Trial

If the visitor has a specific question about the trial not answered here, use the support-email skill to connect them with the team.
TEXT,
            ],

        ];
    }
}
