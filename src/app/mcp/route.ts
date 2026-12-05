import {
  agentSiteTopicNames,
  getAgentSiteTopic,
  isAgentSiteTopic,
} from "@/lib/agent/site-information";
import { siteConfig } from "@/lib/config/site";

const PROTOCOL_VERSION = "2025-06-18";
const SERVER_INFO = {
  name: "in.grahakavach/site-information",
  title: "Graha Kavach Site Information",
  version: "1.0.0",
};

const TOOL = {
  name: "find_graha_kavach_information",
  title: "Find Graha Kavach information",
  description:
    "Find the most relevant official Graha Kavach page for product, usage, safety, article, company or contact information.",
  inputSchema: {
    type: "object",
    properties: {
      topic: {
        type: "string",
        enum: agentSiteTopicNames,
        description: "The kind of official information the user needs.",
      },
    },
    required: ["topic"],
    additionalProperties: false,
  },
  annotations: { readOnlyHint: true, untrustedContentHint: false },
};

const CORS_HEADERS = {
  "Access-Control-Allow-Origin": "*",
  "Access-Control-Allow-Methods": "POST, OPTIONS",
  "Access-Control-Allow-Headers": "Content-Type, MCP-Protocol-Version",
};

type JsonRpcRequest = {
  jsonrpc?: unknown;
  id?: unknown;
  method?: unknown;
  params?: unknown;
};

function jsonRpc(id: unknown, result: unknown, status = 200) {
  return Response.json(
    { jsonrpc: "2.0", id: id ?? null, result },
    { status, headers: CORS_HEADERS },
  );
}

function jsonRpcError(id: unknown, code: number, message: string, status = 200) {
  return Response.json(
    { jsonrpc: "2.0", id: id ?? null, error: { code, message } },
    { status, headers: CORS_HEADERS },
  );
}

export async function POST(request: Request) {
  let body: JsonRpcRequest;
  try {
    body = (await request.json()) as JsonRpcRequest;
  } catch {
    return jsonRpcError(null, -32700, "Parse error", 400);
  }

  if (!body || body.jsonrpc !== "2.0" || typeof body.method !== "string") {
    return jsonRpcError(body?.id, -32600, "Invalid Request", 400);
  }

  if (body.method === "notifications/initialized") {
    return new Response(null, { status: 202, headers: CORS_HEADERS });
  }

  if (body.method === "initialize") {
    return jsonRpc(body.id, {
      protocolVersion: PROTOCOL_VERSION,
      capabilities: { tools: {} },
      serverInfo: SERVER_INFO,
      instructions: "Use the read-only tool to find official Graha Kavach information.",
    });
  }

  if (body.method === "ping") return jsonRpc(body.id, {});
  if (body.method === "tools/list") return jsonRpc(body.id, { tools: [TOOL] });

  if (body.method === "tools/call") {
    const params = body.params as { name?: unknown; arguments?: { topic?: unknown } } | undefined;
    if (params?.name !== TOOL.name) {
      return jsonRpcError(body.id, -32602, "Unknown tool");
    }

    const topic = params.arguments?.topic;
    if (!isAgentSiteTopic(topic)) {
      return jsonRpcError(
        body.id,
        -32602,
        `Choose one of these topics: ${agentSiteTopicNames.join(", ")}.`,
      );
    }

    const information = getAgentSiteTopic(topic, siteConfig.frontendUrl);
    return jsonRpc(body.id, {
      content: [{ type: "text", text: JSON.stringify(information) }],
      structuredContent: information,
    });
  }

  return jsonRpcError(body.id, -32601, "Method not found");
}

export function OPTIONS() {
  return new Response(null, { status: 204, headers: CORS_HEADERS });
}
