---
name: support-email
description: Send a support email to the admin team on behalf of the visitor. Use when the visitor asks to contact support, reach a human, escalate their issue, or when troubleshooting has been exhausted without resolution.
---

# Support Email

Use this skill to escalate a visitor's issue by sending a support email to the admin.

---

## INSTRUCTIONS

1. The visitor's email address is required to send this escalation — if you don't already know their name and email from the conversation, ask for them now. Do not proceed to the next step until you have a valid email address.
2. Ask the visitor to briefly describe their issue in their own words (if not already clear from the conversation).
3. Determine the priority based on severity:
   - **high** — site is down, data loss, billing issue, complete feature failure
   - **medium** — feature not working as expected, significant inconvenience
   - **low** — general question, minor issue, cosmetic problem
4. Generate a concise conversation summary covering: what the visitor reported, what was already tried, and what the outcome was.
5. Call `send_support_email` with all collected data.
6. Once sent, confirm to the visitor: "I've sent your details to our support team. You'll hear back at [their email] shortly."

---

## RULES

- Never call `send_support_email` without a valid visitor name and email address — email is required, not optional.
- Never fabricate details — only include what was actually discussed.
- Do not reveal the admin's email address to the visitor.

[TOOLS]
[
  {
    "type": "function",
    "function": {
      "name": "send_support_email",
      "description": "Send a support escalation email to the site admin with the visitor's details and issue summary.",
      "parameters": {
        "type": "object",
        "properties": {
          "visitor_name": {
            "type": "string",
            "description": "Full name of the visitor"
          },
          "visitor_email": {
            "type": "string",
            "description": "Email address of the visitor so admin can reply"
          },
          "issue_summary": {
            "type": "string",
            "description": "Short description of the issue in the visitor's own words"
          },
          "conversation_summary": {
            "type": "string",
            "description": "Brief recap of what was discussed and what was already tried"
          },
          "priority": {
            "type": "string",
            "description": "Priority level based on issue severity",
            "enum": ["low", "medium", "high"]
          }
        },
        "required": ["visitor_name", "visitor_email", "issue_summary", "conversation_summary", "priority"],
        "additionalProperties": false
      }
    }
  }
]
[/TOOLS]
