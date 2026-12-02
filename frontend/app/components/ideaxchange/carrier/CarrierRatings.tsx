import Image from "next/image";

import type { CarrierRating } from "@/lib/ideaxchange-carrier-queries";
import { rewriteUploadsUrl } from "@/lib/wp-media";

type Props = {
  ratings: CarrierRating[];
};

export function CarrierRatings({ ratings }: Props) {
  if (!ratings.length) return null;

  return (
    <section className="mt-10 border-b border-[var(--color-border)] pb-10">
      <h2 className="mb-5 pb-2 text-2xl font-bold text-[var(--color-brand-primary)]">
        Carrier Ratings
      </h2>
      <div className="flex flex-wrap justify-center gap-6 md:justify-between">
        {ratings.map((rating, index) => {
          const logo = rating.logo?.sourceUrl;

          return (
            <div
              key={`${rating.agency ?? "rating"}-${index}`}
              className="flex w-[180px] min-h-[200px] flex-col items-center rounded-xl border border-[#d9d9d9] bg-white px-5 py-5 text-center"
            >
              {/* Rating */}
              {rating.rating ? (
                <div className="text-[60px] font-bold leading-none text-[#244260] pb-1">
                  {rating.rating}
                </div>
              ) : null}

              {/* Description */}
              {rating.description ? (
                <div className="mt-1 text-xl font-bold leading-tight text-[#244260] pb-1">
                  {rating.description}
                </div>
              ) : null}

              {/* Outlook */}
              {rating.outlook ? (
                <div className="mt-1 text-xs italic leading-tight text-black pb-1">
                  ({rating.outlook.replace(/[()]/g, "")})
                </div>
              ) : null}

              {/* Divider */}
              <div className="my-4 h-[3px] w-full bg-[#40A691]/60" />

              {/* Agency Logo */}
              {logo ? (
                <div className="relative h-[48px] w-full">
                  <Image
                    src={rewriteUploadsUrl(logo)}
                    alt={rating.logo?.altText || rating.agency || ""}
                    fill
                    className="object-contain"
                    sizes="180px"
                  />
                </div>
              ) : null}
            </div>
          );
        })}
      </div>
    </section>
  );
}