import { getLocale, getTranslations } from "next-intl/server";
import { ArrowLeft, ArrowRight } from "lucide-react";
import { categoryStyle } from "@/lib/category-style";
import { Link } from "@/i18n/navigation";

export interface DeptItem {
  id: number;
  label: string;
  imageUrl?: string | null;
  emoji?: string | null;
  isTag: boolean;
}

export default async function CategoryGrid({ items }: { items: DeptItem[] }) {
  if (items.length === 0) return null;
  const [t, locale] = await Promise.all([getTranslations("home"), getLocale()]);
  const isAr = locale === "ar";

  return (
    <section className="py-6 sm:py-10">
      <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        {/* Clean Direct Header */}
        <div className="mb-5 flex items-center justify-between">
          <h2 className="text-lg font-extrabold text-slate-900 sm:text-2xl">
            {t("shopByDepartment")}
          </h2>
          <Link
            href="/browse"
            prefetch={true}
            className="inline-flex items-center gap-1 text-xs font-bold text-brand-600 hover:text-brand-700 sm:text-sm"
          >
            <span>{t("seeAll")}</span>
            {isAr ? <ArrowLeft className="h-3.5 w-3.5" /> : <ArrowRight className="h-3.5 w-3.5" />}
          </Link>
        </div>

        {/* Clean Symmetrical Grid: Horizontal clean tiles on mobile, uniform cards on desktop */}
        <div className="-mx-4 flex gap-3 overflow-x-auto px-4 pb-2 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden sm:mx-0 sm:grid sm:grid-cols-4 sm:gap-4 sm:overflow-visible sm:px-0 lg:grid-cols-7">
          {items.map((item, idx) => {
            const href = item.isTag ? `/browse?tag=${item.id}` : `/browse?category=${item.id}`;
            const { Icon } = categoryStyle(item.label, idx);
            const isGreen = idx % 2 === 1;

            return (
              <Link
                key={`${item.isTag ? "tag" : "cat"}-${item.id}`}
                href={href}
                prefetch={true}
                className="group flex w-[112px] shrink-0 flex-col items-center gap-2.5 rounded-2xl border border-slate-200/80 bg-white p-3.5 text-center shadow-[0_2px_10px_rgb(15,23,42,0.03)] transition-all hover:-translate-y-0.5 hover:border-brand-300 hover:shadow-md active:scale-95 sm:w-auto sm:p-5"
              >
                <span
                  className={`flex h-12 w-12 items-center justify-center rounded-2xl transition-transform group-hover:scale-105 sm:h-14 sm:w-14 ${
                    isGreen
                      ? "bg-gold-50 text-gold-600"
                      : "bg-brand-50 text-brand-600"
                  }`}
                >
                  <Icon className="h-6 w-6 sm:h-7 sm:w-7" strokeWidth={2} aria-hidden />
                </span>

                <span className="line-clamp-2 text-xs font-bold leading-snug text-slate-800 group-hover:text-brand-600 sm:text-[13px]">
                  {item.label}
                </span>
              </Link>
            );
          })}
        </div>
      </div>
    </section>
  );
}
