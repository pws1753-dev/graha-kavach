import { siteConfig } from "@/lib/config/site";

export const dynamic = "force-static";

export function GET() {
  const base = siteConfig.frontendUrl.replace(/\/$/, "");
  const markdown = `# Graha Kavach: Fire Extinguisher for Home in India

Graha Kavach is a certified 3-in-1 home fire safety kit made by Speciality Geochem in Udaipur, Rajasthan. It combines a 2 kg ABC dry powder fire extinguisher, an automatic flame-activated fire safety ball and a 550°C fibreglass fire blanket.

## Explore

- [Complete fire safety kit](${base}/fire-safety-kit) — price, kit contents, specifications and ordering
- [How it works](${base}/how-it-works) — how to use the extinguisher, fire ball and fire blanket
- [Home fire safety guide](${base}/safety-guide) — placement, PASS method, emergency steps and checklist
- [Fire safety articles](${base}/blog) — practical kitchen, LPG, electrical and household fire-safety guides

## Why Graha Kavach

- Three complementary fire-safety tools in one kit
- Designed for Indian homes and workplaces
- Made by Speciality Geochem, Udaipur
- Delivery across India and cash on delivery available

## Company and support

- [About Graha Kavach](${base}/about)
- [Contact customer support](${base}/contact)
- [Machine-readable site map](${base}/llms.txt)
`;

  return new Response(markdown, {
    headers: {
      "Content-Type": "text/markdown; charset=utf-8",
      "Cache-Control": "public, max-age=3600",
      "Content-Location": `${base}/`,
      "Link": `<${base}/>; rel="alternate"; type="text/html", </llms.txt>; rel="service-desc"; type="text/plain"`,
      "Vary": "Accept",
    },
  });
}
