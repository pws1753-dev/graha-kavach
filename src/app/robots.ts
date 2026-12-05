import type { MetadataRoute } from "next";
import { siteConfig } from "@/lib/config/site";

export default function robots(): MetadataRoute.Robots {
  const baseUrl = siteConfig.frontendUrl.replace(/\/$/, "");

  return {
    rules: [
      {
        userAgent: "*",
        allow: "/",
        disallow: [
          "/account/",
          "/cart",
          "/checkout",
          "/book-now/details",
          "/lp/*/book",
          "/order-confirmation",
          "/track-order",
          "/api/",
        ],
        other: {
          "Content-Signal": "search=yes, ai-input=yes, ai-train=no",
        },
      },
    ],
    sitemap: `${baseUrl}/sitemap.xml`,
    host: baseUrl,
  };
}
