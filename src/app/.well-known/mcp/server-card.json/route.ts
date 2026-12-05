import { siteConfig } from "@/lib/config/site";

export const dynamic = "force-static";

export function GET() {
  const baseUrl = siteConfig.frontendUrl.replace(/\/$/, "");

  return Response.json(
    {
      $schema: "https://static.modelcontextprotocol.io/schemas/mcp-server-card/v1.json",
      version: "1.0",
      protocolVersion: "2025-06-18",
      serverInfo: {
        name: "in.grahakavach/site-information",
        title: "Graha Kavach Site Information",
        version: "1.0.0",
      },
      description:
        "Read-only discovery of official Graha Kavach product, fire-safety and company pages.",
      iconUrl: `${baseUrl}/brand/graha-kavach-logo.png`,
      documentationUrl: `${baseUrl}/llms.txt`,
      transport: {
        type: "streamable-http",
        endpoint: `${baseUrl}/mcp`,
      },
      capabilities: { tools: {} },
      authentication: { required: false, schemes: [] },
      instructions:
        "Use the tool to locate the official page that best matches the user's Graha Kavach or home fire-safety question.",
      tools: [
        {
          name: "find_graha_kavach_information",
          title: "Find Graha Kavach information",
          description: "Returns the most relevant official page for a supported topic.",
          inputSchema: {
            type: "object",
            properties: {
              topic: {
                type: "string",
                enum: ["product", "usage", "safety", "articles", "company", "contact"],
              },
            },
            required: ["topic"],
            additionalProperties: false,
          },
        },
      ],
    },
    {
      headers: {
        "Access-Control-Allow-Origin": "*",
        "Access-Control-Allow-Methods": "GET",
        "Access-Control-Allow-Headers": "Content-Type",
        "Cache-Control": "public, max-age=3600",
      },
    },
  );
}
