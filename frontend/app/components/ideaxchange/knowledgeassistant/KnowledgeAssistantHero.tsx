import Image from "next/image";

const ASSET_BASE =
  "https://headlessameril.wpenginepowered.com/wp-content/uploads/2026/11/";

export function KnowledgeAssistantHero() {
  return (
    <section
      className="relative overflow-hidden bg-[#103e52] bg-cover bg-center"
      style={{
        backgroundImage: `url("${ASSET_BASE}KA-Hero-bg.jpg")`,
      }}
    >
      <div className="mx-auto w-full max-w-[1920px] px-6 py-24 md:px-10 md:py-32 lg:px-12 lg:py-40">

        <div className="grid items-center gap-8 lg:grid-cols-[3fr_2fr] lg:gap-12">

          {/* LEFT CONTENT */}
          <div className="text-center">

            {/* Branding */}
            <div className="mb-10 flex justify-center">
              <Image
                src={`${ASSET_BASE}AmeriLife-Knowledge-Assistant-Logo.png`}
                alt="AmeriLife Knowledge Assistant"
                width={300}
                height={100}
                className="h-auto w-[240px] md:w-[280px]"
                priority
              />
            </div>

            {/* Heading */}
            <h1 className="mb-6 text-4xl font-bold leading-[1.1] text-[#8ff6f9] md:text-5xl lg:text-[60px]">
              Your Questions. Trusted Answers.{" "}
              <span className="italic">One Place.</span>
            </h1>

            {/* Description */}
            <p className="mx-auto mb-4 max-w-[675px] text-lg leading-relaxed text-white">
              Knowledge Assistant is AmeriLife&apos;s secure,
              AI-powered resource for finding fast, reliable answers
              to your business questions. Ask questions in plain
              language and get relevant answers grounded in trusted
              sources.
            </p>

            {/* VPN Disclaimer */}
            <p className="mb-10 text-base italic text-white">
              *Must be on the VPN to use this site
            </p>

            {/* Buttons */}
            <div className="flex flex-wrap items-center justify-center gap-4">

              <a
                href="mailto:Intelligence@Amerilife.com"
                target="_blank"
                className="inline-flex min-h-[44px] items-center justify-center rounded-full bg-[#8ff6f9] px-7 py-3 text-lg font-bold uppercase tracking-normal text-[#103e52] transition hover:bg-white"
              >
                Request Access
              </a>

              <a
                href="https://intelligence.amerilife.net/login?next=%2Fv1%2Frag-assistant"
                target="_blank"
                className="inline-flex min-h-[44px] items-center justify-center rounded-full bg-white px-7 py-3 text-lg font-bold uppercase tracking-normal text-[#103e52] transition hover:bg-[#8ff6f9]"
              >
                Log In
              </a>

            </div>
          </div>

          {/* RIGHT LAPTOP */}
          <div className="relative flex items-center justify-center">
            <Image
              src={`${ASSET_BASE}LaptopMock.png`}
              alt="Knowledge Assistant displayed on a laptop"
              width={900}
              height={650}
              className="h-auto w-full object-contain"
              priority
            />
          </div>

        </div>
      </div>
    </section>
  );
}