import { NextResponse } from "next/server";
import type { NextRequest } from "next/server";
import { homeBuyingGuidePath, retiredHomeBuyingGuidePath } from "@/lib/seo/fire-extinguisher-guides";

/**
 * SEO redirects managed in WordPress (wp-admin > Redirects).
 *
 * Rules come from the public `gk/v1/redirects` endpoint and are cached for a
 * minute, so an SEO manager's change is live without a deploy. The proxy fails
 * open: if WordPress is slow or down, pages are served normally.
 */

type Rule = { from: string; to: string; code: number; wild: boolean };

const WORDPRESS_URL = (process.env.WORDPRESS_URL || "https://admin.grahakavach.in").replace(/\/$/, "");
const REFRESH_SECONDS = 60;
const FETCH_TIMEOUT_MS = 1500;

let rulesCache: { rules: Rule[]; expiresAt: number } | undefined;
let rulesRequest: Promise<Rule[]> | undefined;

// Permanent editorial consolidations. These remain here as a safety net even
// if the WordPress redirect service is temporarily unavailable.
const FALLBACK_REDIRECTS: Rule[] = [
  {
    from: retiredHomeBuyingGuidePath,
    to: homeBuyingGuidePath,
    code: 301,
    wild: false,
  },
];

async function loadRules(): Promise<Rule[]> {
  const now = Date.now();
  if (rulesCache && rulesCache.expiresAt > now) return rulesCache.rules;
  if (rulesRequest) return rulesRequest;

  // Proxy fetch caching options have no effect in Next.js 16, so keep a small
  // per-process cache and coalesce simultaneous refreshes ourselves.
  rulesRequest = (async () => {
    try {
      const response = await fetch(`${WORDPRESS_URL}/wp-json/gk/v1/redirects`, {
        headers: { Accept: "application/json" },
        signal: AbortSignal.timeout(FETCH_TIMEOUT_MS),
      });
      if (!response.ok) return rulesCache?.rules ?? [];
      const data = (await response.json()) as { redirects?: Rule[] };
      const rules = Array.isArray(data.redirects) ? data.redirects : [];
      rulesCache = { rules, expiresAt: Date.now() + REFRESH_SECONDS * 1000 };
      return rules;
    } catch {
      return rulesCache?.rules ?? [];
    } finally {
      rulesRequest = undefined;
    }
  })();

  return rulesRequest;
}

function findRule(rules: Rule[], pathname: string): Rule | undefined {
  const path = (pathname.length > 1 ? pathname.replace(/\/+$/, "") : pathname).toLowerCase();

  return (
    rules.find((rule) => rule.from === path) ??
    rules.find((rule) => rule.wild && (rule.from === "/" || path.startsWith(`${rule.from}/`)))
  );
}

function prefersMarkdown(accept: string | null): boolean {
  if (!accept) return false;

  const preferences = accept.split(",").map((entry) => {
    const [mediaType, ...parameters] = entry.trim().toLowerCase().split(";");
    const qualityParameter = parameters.find((parameter) => parameter.trim().startsWith("q="));
    const parsedQuality = qualityParameter
      ? Number.parseFloat(qualityParameter.trim().slice(2))
      : 1;

    return {
      mediaType: mediaType.trim(),
      quality: parsedQuality >= 0 && parsedQuality <= 1 ? parsedQuality : 0,
    };
  });

  const markdownQuality = preferences.find(({ mediaType }) => mediaType === "text/markdown")?.quality ?? 0;
  const htmlQuality = preferences.find(({ mediaType }) => mediaType === "text/html")?.quality ?? 0;

  // An explicit Markdown preference wins ties; ordinary browser Accept headers
  // do not contain text/markdown and continue to receive HTML.
  return markdownQuality > 0 && markdownQuality >= htmlQuality;
}

export async function proxy(request: NextRequest) {
  const continueToPage = () => {
    const response = NextResponse.next();
    if (request.nextUrl.pathname === "/") response.headers.set("Vary", "Accept");
    return response;
  };
  if (
    request.nextUrl.pathname === "/" &&
    (request.method === "GET" || request.method === "HEAD") &&
    !request.headers.has("rsc") &&
    prefersMarkdown(request.headers.get("accept"))
  ) {
    return NextResponse.rewrite(new URL("/index.md", request.url));
  }

  // The MCP transport is not an editorial page and must never wait for the
  // WordPress redirect service.
  if (request.nextUrl.pathname === "/mcp") return NextResponse.next();

  const rule = findRule(await loadRules(), request.nextUrl.pathname) ?? findRule(FALLBACK_REDIRECTS, request.nextUrl.pathname);

  if (!rule) return continueToPage();

  if (rule.code === 410) {
    return new NextResponse("Gone", {
      status: 410,
      headers: { "Content-Type": "text/plain; charset=utf-8", "X-Robots-Tag": "noindex" },
    });
  }

  // Root-relative destinations resolve against the request, so they follow the live domain.
  const destination = new URL(rule.to, request.url);

  // Redirects stay on this site, whatever the rule says.
  if (destination.host.replace(/^www\./, "") !== request.nextUrl.host.replace(/^www\./, "")) {
    return continueToPage();
  }

  if (destination.href === request.nextUrl.href) return continueToPage();

  return NextResponse.redirect(destination, rule.code);
}

export const config = {
  // Skip the API, Next internals and any file with an extension (images, fonts, robots.txt, sitemap.xml...).
  matcher: ["/((?!api/|_next/|.*\\.[a-zA-Z0-9]+$).*)"],
};
