export const agentSiteTopics = {
  product: {
    title: "Graha Kavach 3-in-1 home fire safety kit",
    description:
      "Product details, price, contents and specifications for the ABC extinguisher, automatic fire ball and fire blanket kit.",
    path: "/fire-safety-kit",
  },
  usage: {
    title: "How the fire safety kit works",
    description: "Instructions for using the extinguisher, fire ball and fire blanket.",
    path: "/how-it-works",
  },
  safety: {
    title: "Home fire safety guide",
    description: "Placement advice, the PASS method, emergency steps and a monthly checklist.",
    path: "/safety-guide",
  },
  articles: {
    title: "Fire safety articles",
    description: "Practical guides about kitchen, LPG, electrical and household fire safety.",
    path: "/blog",
  },
  company: {
    title: "About Graha Kavach",
    description: "Information about Graha Kavach and its manufacturer, Speciality Geochem in Udaipur.",
    path: "/about",
  },
  contact: {
    title: "Contact Graha Kavach",
    description: "Customer support, phone, email and address.",
    path: "/contact",
  },
} as const;

export type AgentSiteTopic = keyof typeof agentSiteTopics;

export const agentSiteTopicNames = Object.keys(agentSiteTopics) as AgentSiteTopic[];

export function isAgentSiteTopic(value: unknown): value is AgentSiteTopic {
  return typeof value === "string" && Object.hasOwn(agentSiteTopics, value);
}

export function getAgentSiteTopic(topic: AgentSiteTopic, origin: string) {
  const entry = agentSiteTopics[topic];
  return {
    topic,
    title: entry.title,
    description: entry.description,
    url: new URL(entry.path, origin).toString(),
  };
}
