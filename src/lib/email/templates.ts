import { serverEnv } from "@/lib/env";
import { escapeHtml } from "./resend";

const defaults = {
  support: "support@grahakavach.in",
  phone: "+91 78911 11390",
  footer: "Graha Kavach · Udaipur, Rajasthan",
  contact: "We received your message. A member of our fire safety team will get in touch with you shortly.",
  dealer: "Thank you for your interest in becoming a Graha Kavach dealer. Our team will call you to discuss pricing and terms.",
  inquiry: "New customer enquiry",
  application: "New dealer application",
};

export async function emailCopy() {
  const copy = { ...defaults };
  try {
    const response = await fetch(new URL("/wp-json/gk-sales/v1/email-copy", serverEnv().WORDPRESS_URL), {
      next: { revalidate: 300 },
      signal: AbortSignal.timeout(1800),
    });
    if (!response.ok) return copy;
    const data = await response.json();
    for (const key of Object.keys(copy) as (keyof typeof copy)[]) {
      if (typeof data[key] === "string" && data[key].trim()) copy[key] = data[key].trim();
    }
    if (!/^[\w.+-]+@[\w.-]+\.[a-z]+$/i.test(copy.support)) copy.support = defaults.support;
  } catch {
    // Keep confirmations working during WordPress maintenance.
  }
  return copy;
}

export function emailTemplate(
  copy: typeof defaults,
  title: string,
  message: string,
  details: string,
  internal = false,
) {
  const format = (s: string) => escapeHtml(s).replace(/\r?\n/g, "<br>");
  const support = escapeHtml(copy.support);
  return {
    text: [title, message, details, copy.footer, copy.support].join("\n\n"),
    html: `<!doctype html><html lang="en"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1"></head>
<body style="margin:0;padding:0;background:#eef0f3;font-family:Arial,Helvetica,sans-serif">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0"><tr><td align="center" style="padding:24px 10px">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px;table-layout:fixed;background:#ffffff;border:1px solid #dfe3e8;border-radius:10px">
<tr><td align="center" style="padding:18px 24px 14px"><a href="https://grahakavach.in"><img src="https://grahakavach.in/brand/graha-kavach-email-logo.png" width="168" alt="Graha Kavach" style="display:block;border:0;width:168px;max-width:100%;height:auto"></a></td></tr>
<tr><td align="center" style="background:#131a22;padding:10px 12px;font:12px Arial"><a href="https://grahakavach.in/shop" style="color:#ffffff;text-decoration:none;padding:0 10px">Shop</a><a href="https://grahakavach.in/track-order" style="color:#ffffff;text-decoration:none;padding:0 10px">Track Order</a><a href="https://grahakavach.in/contact" style="color:#ffffff;text-decoration:none;padding:0 10px">Help</a></td></tr>
<tr><td style="padding:28px 7% 4px">
<h1 style="margin:0;color:#111827;font:bold 24px/1.3 Arial;overflow-wrap:anywhere">${format(title)}</h1>
<div style="width:44px;height:3px;background:#d9480f;margin-top:12px;font-size:0;line-height:0">&nbsp;</div></td></tr>
<tr><td style="padding:18px 7% 30px;font:15px/1.65 Arial;color:#2b3342;overflow-wrap:anywhere">
${format(message)}
<div style="margin:22px 0;padding:16px;background:#f6f7f9;border:1px solid #e3e6ea;border-radius:8px;font-size:14px;word-break:break-word">${format(details)}</div>
${internal ? "Use the contact details above to follow up." : `<div style="text-align:center"><a href="https://grahakavach.in/shop" style="display:inline-block;padding:12px 28px;background:#d9480f;color:#ffffff;text-decoration:none;border-radius:24px;font:bold 14px Arial">Explore fire safety kits</a></div>`}
</td></tr>
<tr><td align="center" style="padding:18px 7%;background:#f6f7f9;border-top:1px solid #e3e6ea;font:13px/1.7 Arial;color:#2b3342">
<strong>Need help?</strong><br><a style="color:#b83c0c" href="mailto:${support}">${support}</a> &nbsp;·&nbsp; <a style="color:#b83c0c" href="https://wa.me/${copy.phone.replace(/\D/g, "")}">WhatsApp ${escapeHtml(copy.phone)}</a></td></tr>
<tr><td align="center" style="padding:16px 24px;background:#131a22;border-radius:0 0 9px 9px;font:12px/1.7 Arial;color:#aeb6c2">
${format(copy.footer)}<br><a style="color:#ffffff;text-decoration:none" href="https://grahakavach.in">grahakavach.in</a></td></tr>
</table></td></tr></table></body></html>`,
  };
}
