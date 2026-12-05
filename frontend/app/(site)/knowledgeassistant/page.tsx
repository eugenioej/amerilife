import type { Metadata } from "next";

import { KnowledgeAssistantPage } from "@/app/components/ideaxchange/knowledgeassistant/KnowledgeAssistantPage";

// import { requireIdeaxchangeAuth } from "@/lib/ideaxchange-auth";

// import {
//   getEffectiveIdeaxchangePersona,
//   getIdeaxchangeDevViewMode,
// } from "@/lib/ideaxchange-dev";

// import { privatePageMetadata } from "@/lib/seo";

// const KNOWLEDGE_ASSISTANT_PATH =
//   "/ideaxchange/knowledgeassistant/";

export const metadata: Metadata = {
  title: "Knowledge Assistant | ideaXchange",
  description:
    "AmeriLife's secure AI-powered resource for finding trusted business information.",
  robots: {
    index: false,
    follow: false,
  },
};

export default async function KnowledgeAssistantIndexPage() {
  // const auth = await requireIdeaxchangeAuth(
  //   KNOWLEDGE_ASSISTANT_PATH,
  // );

  // const devView = await getIdeaxchangeDevViewMode();

  // const effectivePersona = getEffectiveIdeaxchangePersona(
  //   auth.persona,
  //   devView,
  // );

  return <KnowledgeAssistantPage />;
}