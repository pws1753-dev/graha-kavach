import { agentSiteTopics, isAgentSiteTopic } from "@/lib/agent/site-information";
import { siteConfig } from "@/lib/config/site";

export function GET(request: Request) {
  const topic = new URL(request.url).searchParams.get("topic");

  if (!isAgentSiteTopic(topic)) {
    return new Response("Choose a valid Graha Kavach topic on the homepage.", {
      status: 400,
      headers: { "Content-Type": "text/plain; charset=utf-8" },
    });
  }

  return Response.redirect(new URL(agentSiteTopics[topic].path, siteConfig.frontendUrl), 303);
}
