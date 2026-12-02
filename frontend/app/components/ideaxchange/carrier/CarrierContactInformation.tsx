import type { CarrierContactInformation } from "@/lib/ideaxchange-carrier-queries";

type Props = {
  contactInformation?: CarrierContactInformation | null;
};

export function CarrierContactInformation({
  contactInformation,
}: Props) {
  const address = contactInformation?.homeOfficeAddress?.trim();
  const sections = contactInformation?.sections ?? [];

  if (!address && !sections.length) return null;

  return (
    <section className="mt-20">
      <h2 className="mb-5 pb-2 text-2xl font-bold text-[var(--color-brand-primary)]">
        Contact Information
      </h2>

      {address ? (
        <p className="mb-8 text-base text-black">
          <span className="font-bold">Home Office Location:</span>{" "}
          {address}
        </p>
      ) : null}

      <div className="space-y-10">
        {sections.map((section, sectionIndex) => (
          <div key={`${section.title ?? "section"}-${sectionIndex}`}>
            {section.title ? (
              <h3 className="mb-6 text-[16px]! font-bold text-black!">
                {section.title}
              </h3>
            ) : null}

            <div className="overflow-x-auto rounded-t-md border border-[#e1e1e1]">
              <table className="w-full border-collapse text-left text-[13px]">
                <thead>
                  <tr className="bg-[#244260] text-white">
                    <th className="w-[35%] px-3 py-4 font-[700] uppercase">
                      Area
                    </th>
                    
                    <th className="w-[20%] px-3 py-4 font-[700] uppercase">
                      Phone Number
                    </th>
                    
                    <th className="w-[45%] px-3 py-4 font-[700] uppercase">
                      Email
                    </th>
                  </tr>
                </thead>
                    
                <tbody>
                  {(section.rows ?? []).map((row, rowIndex) => {
                    const phone = row.phone?.trim();
                    const email = row.email?.trim();
                
                    const phoneHref = phone
                      ? `tel:${phone.replace(/[^\d+]/g, "")}`
                      : null;
                
                    const emailHref = email
                      ? `mailto:${email}`
                      : null;
                
                    return (
                      <tr
                        key={`${row.area ?? "row"}-${rowIndex}`}
                        className="even:bg-[#f7f8fb] odd:bg-white"
                      >
                        <td className="px-3 py-5 align-middle">
                          <span className="font-[700] text-[#244260]">
                            {row.area}
                          </span>
                    
                          {row.description ? (
                            <p className="mt-1 text-xs leading-relaxed text-[#244260]">
                              {row.description}
                            </p>
                          ) : null}
                        </td>
                        
                        <td className="px-3 py-5 align-middle">
                          {phoneHref ? (
                            <a
                              href={phoneHref}
                              className="text-[#244260] hover:text-[#3ca897] hover:underline"
                            >
                              {phone}
                            </a>
                          ) : null}
                        </td>
                        
                        <td className="px-3 py-5 align-middle">
                          {emailHref ? (
                            <a
                              href={emailHref}
                              className="break-words text-[#244260] hover:text-[#3ca897] hover:underline"
                            >
                              {email}
                            </a>
                          ) : null}
                        </td>
                      </tr>
                    );
                  })}
                </tbody>
              </table>
            </div>
          </div>
        ))}
      </div>
    </section>
  );
}