type Props = {
  carrierName?: string | null;
  url?: string | null;
};

export function CarrierPlanOptionsCTA({ carrierName, url }: Props) {
  const href = url?.trim();

  if (!href) return null;

  return (
    <section className="mt-20">
      <div className="flex flex-col items-center justify-center rounded-[3px] bg-gradient-to-r from-[#004e7c] to-[#244260] px-6 py-8 text-center">
        <p className="mb-4 text-base font-semibold leading-relaxed text-white">
          For more information on {carrierName || "this carrier"} Medicare
          Supplement plan options:
        </p>

        <a
          href={href}
          target="_blank"
          rel="noopener noreferrer"
          className="inline-flex min-w-[106px] items-center justify-center rounded-full bg-[#40A691] px-6 py-2.5 text-xs font-bold uppercase text-white transition-colors hover:bg-[#329987]"
        >
          Learn More
        </a>
      </div>
    </section>
  );
}