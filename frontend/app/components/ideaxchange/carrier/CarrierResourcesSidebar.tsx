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
    <li className="flex items-center gap-4 border-b border-[var(--color-border)] p-5 last:border-b-0">
      <span
        className="flex h-15 w-15 shrink-0 items-center justify-center rounded-full bg-[var(--color-brand-dark)] text-white"
        aria-hidden
      >
        <Icon className="size-8" />
      </span>
      <div className="min-w-0 flex-1">
        <a
            href={href}
            target={resource.type === "email" ? undefined : "_blank"}
            download={isFile ? true : undefined}
            className="block text-sm font-bold text-black hover:text-[var(--color-brand-primary)]"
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

  return (
    <aside className="space-y-10">
      <section aria-labelledby="carrier-resources-heading">
        <h3 className="mt-0! mb-4 text-xs font-bold uppercase tracking-[0.12em] text-[var(--color-brand-secondary)] border-b border-[var(--color-border)] pb-1 last:border-b-0">
            Featured Resources
          </h3>
        {visibleResources.length > 0 ? (
          <ul>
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
