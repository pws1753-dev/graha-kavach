const articleSnippets = new Map([
  ["fire-extinguisher-for-home-buying-guide-india", {
    title: "Fire Extinguisher for Home: India Buying Guide",
    description: "Compare ABC and CO₂ fire extinguishers for Indian homes. Learn how to choose a size, read the label, and plan for kitchen and electrical risks.",
  }],
  ["fire-extinguisher-expiry-refilling-how-to-check-and-when-to-replace", {
    title: "Fire Extinguisher Expiry, Refilling & Replacement",
    description: "Find the dates on your fire extinguisher label, check its gauge and service record, and learn when to arrange a refill or replacement.",
  }],
  ["fire-extinguisher-cylinder-explained-capacity-weight-right-size-for-a-home", {
    title: "Fire Extinguisher Cylinder: Size, Capacity & Weight",
    description: "Compare 1, 2, 4 and 6 kg extinguisher cylinders. See how powder capacity differs from filled weight and what to check before choosing a size.",
  }],
  ["types-of-fire-extinguishers", {
    title: "Types of Fire Extinguishers & What They’re For",
    description: "Compare ABC powder, CO₂, foam, water and wet chemical extinguishers. See which fire classes each type covers and where it should not be used.",
  }],
  ["electrical-fire-extinguisher-co2-vs-abc", {
    title: "Electrical Fire Extinguisher: CO₂ vs ABC",
    description: "Compare CO₂ and ABC extinguishers for electrical risks at home, including panels, inverters and electronics. Learn what to check on the label.",
  }],
]);

export function getArticleSnippet(slug: string) {
  return articleSnippets.get(slug);
}
