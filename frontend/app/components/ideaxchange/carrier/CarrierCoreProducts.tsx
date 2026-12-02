import { ArrowRight } from "lucide-react";

import type { CarrierCoreProducts } from "@/lib/ideaxchange-carrier-queries";

type Props = {
  coreProducts?: CarrierCoreProducts | null;
};

export function CarrierCoreProducts({ coreProducts }: Props) {
  const sections = coreProducts?.sections ?? [];
  const states = coreProducts?.states?.trim();

  if (!sections.length && !states) return null;

  return (
    <section className="mt-10">
      <h2 className="mb-5 pb-2 text-2xl font-bold text-[var(--color-brand-primary)]">
        Medicare Supplement Core Product Materials
      </h2>

      {states ? (
        <p className="mb-6 text-base text-black">
          <span className="font-bold">States:</span> {states}
        </p>
      ) : null}

      <div className="space-y-8">
        {sections.map((section, sectionIndex) => (
          <div key={`${section.title ?? "section"}-${sectionIndex}`}>
            {section.title ? (
              <h3 className="mb-6 text-[16px]! font-bold text-black!">
                {section.title}
              </h3>
            ) : null}

            <div className="grid grid-cols-1 gap-[24px] sm:grid-cols-2 mb-12">
              {(section.cards ?? []).map((card, cardIndex) => {
                const href = card.url?.trim();

                if (!href) return null;

                return (
                  <a
                    key={`${card.title ?? "card"}-${cardIndex}`}
                    href={href}
                    target="_blank"
                    rel="noopener noreferrer"
                    className="flex min-h-[120px] flex-col items-center justify-center rounded-[20px] bg-[#f5f5f5] px-6 py-10 text-center transition-colors hover:bg-[#eeeeee]"
                  >
                    <span className="text-[22px] font-[600]! leading-tight text-[#244260] font-[Poppins]">
                      {card.title}
                    </span>

                    <span className="mt-3 inline-flex items-center gap-2 text-xs font-bold uppercase tracking-[0.1em] text-[#3ca897]">
                      Learn More
                      <ArrowRight className="h-4 w-4" />
                    </span>
                  </a>
                );
              })}
            </div>
          </div>
        ))}
      </div>
    </section>
  );
}