import Image from "next/image";

const ASSET_BASE =
  "https://headlessameril.wpenginepowered.com/wp-content/uploads/2026/11/";

const benefits = [
  {
    title: "Compliance & Data Security",
    icon: "Shield-Icon.png",
    description:
      "Your data stays within AmeriLife's secure environment. Knowledge Assistant is designed for the regulatory requirements AmeriLife operates under, giving users modern AI capabilities without relying on a public chatbot.",
  },
  {
    title: "Grounded, Trustworthy Answers",
    icon: "Light-Bulb-Icon.png",
    description:
      "Answers are grounded in AmeriLife-approved content and include source citations users can verify. Everyone works from the same trusted information, creating a more consistent source of truth across the organization.",
  },
  {
    title: "Curated, Business-Approved Web Search",
    icon: "Network-Icon.png",
    description:
      "When external information is needed, Knowledge Assistant searches a defined set of approved, relevant sources rather than the entire open web. This keeps results more credible, focused, and aligned with AmeriLife standards.",
  },
  {
    title: "Productivity & Convenience",
    icon: "Growth-Icon.png",
    description:
      "Get product answers, find documents, and access business information from one place. Because Knowledge Assistant already understands AmeriLife's context, there's less setup, less searching, and less switching between tools.",
  },
  {
    title: "Governance & Auditability",
    icon: "Scale-Icon.png",
    description:
      "Knowledge Assistant provides a sanctioned, traceable way to use AI at AmeriLife. Interactions can be reviewed and audited, helping protect the organization while making it easier for employees to use AI responsibly.",
  },
];

export function KnowledgeAssistantBenefits() {
  return (
    <section
      className="bg-[#103e52] bg-cover bg-center py-24 md:py-32 lg:py-40"
      style={{
        backgroundImage: `url("${ASSET_BASE}KA-Gradient.jpg")`,
      }}
    >
      <div className="mx-auto w-full max-w-[1920px] px-6 md:px-10 lg:px-12">

        {/* Heading */}
        <h2 className="mb-14 text-center text-3xl font-semibold text-[#8ff6f9] md:text-4xl lg:text-5xl">
          Why Use Knowledge Assistant?
        </h2>

        {/* Benefit Cards */}
        <div className="grid grid-cols-1 gap-8 md:grid-cols-2">

          {benefits.map((benefit, index) => (
            <div
              key={benefit.title}
              className={`flex flex-col gap-6 rounded-2xl bg-white p-7 shadow-md md:p-8 lg:flex-row lg:items-center ${
                index === 4
                  ? "md:col-span-2 md:mx-auto md:w-[calc(50%-1rem)]"
                  : ""
              }`}
            >

              {/* Icon */}
              <div className="shrink-0">
                <Image
                  src={`${ASSET_BASE}${benefit.icon}`}
                  alt=""
                  width={150}
                  height={150}
                  className="h-[120px] w-[120px] object-contain"
                />
              </div>

              {/* Text */}
            <div className="text-left">
                <h3 className="mb-3 text-xl font-bold uppercase leading-snug text-[#103e52]">
                  {benefit.title}
                </h3>

                <p className="text-lg leading-relaxed text-[#000000]">
                  {benefit.description}
                </p>
              </div>

            </div>
          ))}

        </div>

      </div>
    </section>
  );
}