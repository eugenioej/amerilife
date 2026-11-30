import Image from "next/image";

const ASSET_BASE =
  "https://headlessameril.wpenginepowered.com/wp-content/uploads/2026/11/";

export function KnowledgeAssistantCTA() {
  return (
    <section
      className="relative overflow-hidden bg-[#103e52] bg-cover bg-center"
      style={{
        backgroundImage: `url("${ASSET_BASE}/KABackground-expanded.jpg")`,
      }}
    >
      <div className="mx-auto w-full max-w-[1600px] px-6 py-24 md:px-10 md:py-32 lg:px-12 lg:py-40">

        <div className="grid items-center gap-8 lg:grid-cols-[1fr_1fr] lg:gap-">

          {/* LEFT CONTENT */}
          <div className="text-center lg:text-left">

            {/* Heading */}
            <h2 className="mx-auto mb-6 max-w-[675px] text-3xl font-semibold leading-snug text-[#8ff6f9] md:text-4xl lg:mx-0 lg:text-5xl">
              Every question helps make Knowledge Assistant better.
            </h2>

            {/* Description */}
            <p className="mx-auto mb-4 max-w-[675px] text-lg leading-relaxed text-white lg:mx-0">
              Rate your responses and let us know when something is missing. Your feedback helps identify new content, resources, and capabilities that can make <b>Knowledge Assistant</b> even more useful.
            </p>

            {/* VPN Disclaimer */}
            <p className="mb-10 text-base italic text-white">
              *Must be on the VPN to use this site
            </p>

            {/* Buttons */}
            <div className="flex flex-wrap items-center justify-center gap-4 lg:justify-start">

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