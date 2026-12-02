import Image from "next/image";
import { InsightPostChrome } from "@/app/components/insights/InsightPostChrome";
import type { CarrierDetail } from "@/lib/ideaxchange-carrier-queries";
import type { IdeaxchangeListItem } from "@/lib/ideaxchange-queries";
import { rewriteUploadsInHtml, rewriteUploadsUrl } from "@/lib/wp-media";
import {
  INSIGHT_IMG_QUALITY,
} from "@/app/components/ideaxchange/magazine/ideaxchange-utils";
import { ideaxchangeFeaturedImageSrc } from "@/app/components/ideaxchange/shared/ideaxchange-card-types";
import type { IdeaxchangeAdSlot } from "@/lib/queries";
import { CarrierRatings } from "./CarrierRatings";
import { CarrierCoreProducts } from "./CarrierCoreProducts";
import { CarrierContactInformation } from "./CarrierContactInformation";
import { CarrierPlanOptionsCTA } from "./CarrierPlanOptionsCTA";
import { CarrierResourcesSidebar } from "./CarrierResourcesSidebar";

type Props = {
  carrier: CarrierDetail;
  relatedArticles: IdeaxchangeListItem[];
  adSlot?: IdeaxchangeAdSlot | null;
};

export function CarrierSpotlightTemplate({ carrier, relatedArticles, adSlot }: Props) {
  const fields = carrier.ideaxchangeCarrierFields;
  const html = carrier.content ? rewriteUploadsInHtml(carrier.content) : "";
  const logo = fields?.coloredLogo?.sourceUrl
  ? rewriteUploadsUrl(fields.coloredLogo.sourceUrl)
  : ideaxchangeFeaturedImageSrc(carrier.featuredImage?.node?.sourceUrl);

  const logoAlt = fields?.coloredLogo?.altText || carrier.title || "Carrier logo";
  const resources = fields?.carrierResources ?? [];
  const ratings = fields?.carrierRatings ?? [];
  const coreProducts = fields?.coreProducts;
  const contactInformation = fields?.contactInformation;
  

  const proseClasses =
  "ideaxchange-article-body max-w-none font-sans text-[var(--color-fg)] " +
  "[&_p]:mb-4 [&_p]:leading-relaxed " +
  "[&_a]:text-[var(--color-link)] [&_a:hover]:text-[var(--color-link-hover)] [&_a]:underline " +
  "[&_ul]:my-4 [&_ul]:list-disc [&_ul]:pl-6 " +
  "[&_ol]:my-4 [&_ol]:list-decimal [&_ol]:pl-6 " +
  "[&_li]:mb-2 " +
  "[&_iframe]:my-6 [&_iframe]:aspect-video [&_iframe]:w-full [&_iframe]:max-w-full [&_iframe]:rounded-md " +
  "[&_h2]:mt-10 [&_h2]:mb-3 [&_h2]:scroll-mt-24 " +
  "[&_h3]:mt-8 [&_h3]:mb-3";

  return (
    <InsightPostChrome>

      <div className="grid grid-cols-1 gap-10 lg:grid-cols-12 lg:gap-12">
        <div className="lg:col-span-8">
          <div className="flex w-full items-center justify-center rounded-2xl bg-[#f5f5f5] p-10 md:p-10">
            <div className="relative h-32 w-full max-w-md md:h-40">
              <Image
                src={rewriteUploadsUrl(logo)}
                alt={logoAlt}
                fill
                className="object-contain"
                sizes="(max-width:1024px) 80vw, 50vw"
                quality={INSIGHT_IMG_QUALITY}
                priority
              />
            </div>
          </div>

          {html ? (
            <div
              className={`${proseClasses} mt-10 border-b border-[var(--color-border)] pb-10 text-black`}
              dangerouslySetInnerHTML={{ __html: html }}
            />
          ) : null}

          <CarrierRatings ratings={ratings} />

          <CarrierCoreProducts coreProducts={coreProducts} />

          <CarrierContactInformation contactInformation={contactInformation} />

          <CarrierPlanOptionsCTA
            carrierName={carrier.title}
            url={fields?.planOptionsInfoUrl}
          />

        </div>

        <div className="lg:col-span-4 lg:self-stretch">
          <div className="lg:sticky lg:top-24">
            <CarrierResourcesSidebar
              resources={resources}
              articles={relatedArticles}
              adSlot={adSlot}
            />
          </div>
        </div>
      </div>
    </InsightPostChrome>
  );
}
