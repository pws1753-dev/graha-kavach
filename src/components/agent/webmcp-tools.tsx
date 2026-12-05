"use client";

import { useWebMCP } from "use-webmcp-tool";
import { useEffect } from "react";
import {
  agentSiteTopicNames,
  getAgentSiteTopic,
  isAgentSiteTopic,
} from "@/lib/agent/site-information";

/**
 * Exposes a small, read-only navigation tool to in-browser agents. The hook
 * feature-detects WebMCP and owns registration cleanup across React renders.
 */
const tool = {
    name: "find_graha_kavach_information",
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
    execute: (input: { topic?: unknown }) => {
      const topic = input?.topic;
      if (!isAgentSiteTopic(topic)) {
        throw new Error(`Choose one of these topics: ${agentSiteTopicNames.join(", ")}.`);
      }

      return getAgentSiteTopic(topic, window.location.origin);
    },
    annotations: { readOnlyHint: true, untrustedContentHint: false },
};

type LegacyModelContext = {
  registerTool: (definition: typeof tool, options?: { signal: AbortSignal }) => void | Promise<void>;
  unregisterTool?: (name: string) => void;
};

export function WebMcpTools() {
  useWebMCP(tool);

  useEffect(() => {
    // WebMCP moved from Navigator to Document. Older browsers and scanners
    // may still expose only the original API.
    if (document.modelContext) return;
    const legacy = (navigator as Navigator & { modelContext?: LegacyModelContext }).modelContext;
    if (!legacy?.registerTool) return;

    const controller = new AbortController();
    async function register(context: LegacyModelContext) {
      try {
        await context.registerTool(tool, { signal: controller.signal });
      } catch (error) {
        if (!controller.signal.aborted) console.warn("WebMCP registration failed", error);
      }
    }
    void register(legacy);
    return () => {
      if (legacy.unregisterTool) legacy.unregisterTool(tool.name);
      controller.abort();
    };
  }, []);

  return null;
}
