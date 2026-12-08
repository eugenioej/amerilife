import Image from "next/image";
import {
  Link2,
  Download,
  Mail,
  Megaphone,
  Shield,
  DollarSign,
  Settings,
  Users,
} from "lucide-react";
import type { IdeaxchangeCarrierResource } from "@/lib/ideaxchange-carrier-queries";
import type { IdeaxchangeListItem } from "@/lib/ideaxchange-queries";
import { IdeaxchangeSidebarAdSlot } from "@/app/components/ideaxchange/shared/IdeaxchangeSidebarAdSlot";
import type { IdeaxchangeAdSlot } from "@/lib/queries";
import { rewriteUploadsUrl } from "@/lib/wp-media";

type Props = {
  resources: IdeaxchangeCarrierResource[];
  articles: IdeaxchangeListItem[];
  adSlot?: IdeaxchangeAdSlot | null;
};

function fileTypeLabel(mimeType: string | null | undefined): string {
  if (!mimeType) return "File Type";
  if (mimeType.includes("pdf")) return "PDF";
  if (mimeType.includes("word") || mimeType.includes("document")) return "DOC";
  if (mimeType.includes("sheet") || mimeType.includes("excel")) return "XLS";
  return "File Type";
}

const resourceIcons = {
  link: Link2,
  download: Download,
  email: Mail,
  megaphone: Megaphone,
  shield: Shield,
  dollar: DollarSign,
  cog: Settings,
  users: Users,
};

function CarrierResourceItem({ resource }: { resource: IdeaxchangeCarrierResource }) {
  const url = resource.url?.trim() || resource.fileUrl?.trim();

  if (!url) return null;

  const href =
    resource.type === "file"
      ? rewriteUploadsUrl(url)
      : url;

  const iconName = resource.icon ?? "link";

  const Icon = resourceIcons[iconName as keyof typeof resourceIcons] ?? Link2;
  
  const isFile = resource.type === "file";

  return (
    <li className="flex items-center gap-4 border-b border-[var(--color-border)] px-5 py-4 last:border-b-0">
        <a
          href={href}
          download
          target="_blank"
          className=""
        >
        <span
          className="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-[var(--color-brand-dark)] hover:bg-[var(--color-brand-primary)] text-white"
          aria-hidden
        >
          <Icon className="size-4" />
        </span>
      </a>
      <div className="min-w-0 flex-1">
        <a
            href={href}
            target={resource.type === "email" ? undefined : "_blank"}
            download={isFile ? true : undefined}
            className="block text-sm font-bold text-[var(--color-fg)] hover:text-[var(--color-brand-primary)]"
          >
          {resource.label}
        </a>
        <span className="text-xs text-[var(--color-muted)]">
          {resource.type === "email"
            ? "Email"
            : resource.type === "link"
              ? "Link"
              : fileTypeLabel(resource.mimeType)}
        </span>
      </div>
    </li>
  );
}

export function CarrierResourcesSidebar({ resources, adSlot }: Props) {
  const visibleResources = resources.filter(
    (r) => r.url?.trim() || r.fileUrl?.trim()
  );
  const runCampaignIcon = rewriteUploadsUrl(
  "https://headlessameril.wpenginepowered.com/wp-content/uploads/2026/12/Layer_1.png");

  return (
    <aside className="space-y-10">
      <section
        aria-labelledby="carrier-resources-heading"
        className="overflow-hidden rounded-lg border border-[var(--color-border)] shadow-[0_4px_20px_rgba(36,66,96,0.06)]"
      >
        <div className="flex flex-col items-center bg-[var(--color-brand-primary)] px-6 py-8 text-center">

          <div className="p-5 flex items-center justify-center rounded-full bg-[var(--color-brand-dark)]">
            <Image 
              alt="Run This Campaign" 
              src={runCampaignIcon}
              height="55"
              width="55"
              />
          </div>

          <h2
            id="carrier-resources-heading"
            className="text-[15px] font-bold uppercase tracking-[0.12em] text-white! mt-4! mb-0!"
          >
            Featured Resources
          </h2>

        </div>
        {visibleResources.length > 0 ? (
          <ul className="bg-[#f4f8f7]">
            {visibleResources.map((r) => (
              <CarrierResourceItem key={r.label ?? r.fileUrl} resource={r} />
            ))}
          </ul>
        ) : (
          <p className="text-sm text-[var(--color-muted)]">No resources available yet.</p>
        )}
      </section>

      <IdeaxchangeSidebarAdSlot slot={adSlot} />
    </aside>
  );
}
