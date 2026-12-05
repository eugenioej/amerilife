import { KnowledgeAssistantHero } from "./KnowledgeAssistantHero";
import { KnowledgeAssistantQuestions } from "./KnowledgeAssistantQuestions";
import { KnowledgeAssistantBenefits } from "./KnowledgeAssistantBenefits";
import { KnowledgeAssistantStats } from "./KnowledgeAssistantStats";
import { KnowledgeAssistantReviews } from "./KnowledgeAssistantReviews";
import { KnowledgeAssistantCTA } from "./KnowledgeAssistantCTA";

export function KnowledgeAssistantPage() {
  return (
    <main>

      {/* HERO */}
      <KnowledgeAssistantHero />

      {/* QUESTIONS */}
      <KnowledgeAssistantQuestions />

      {/* BENEFITS */}
      <KnowledgeAssistantBenefits />

      {/* STATISTICS */}
      <KnowledgeAssistantStats />

      {/* TESTIMONIAL */}
      <KnowledgeAssistantReviews />

      {/* CTA */}
      <KnowledgeAssistantCTA />

    </main>
  );
}