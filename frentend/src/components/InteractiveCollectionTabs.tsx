"use client";

import { useState } from "react";
import { useLocale, useTranslations } from "next-intl";
import { ArrowLeft, ArrowRight } from "lucide-react";
import type { HomeSection, Product } from "@/lib/types";
import { Link } from "@/i18n/navigation";
import ProductCard from "./ProductCard";

export interface HomeSectionWithProducts {
  section: HomeSection;
  products: Product[];
}

export default function InteractiveCollectionTabs({
  sections,
}: {
  sections: HomeSectionWithProducts[];
}) {
  const locale = useLocale();
  const tHome = useTranslations("home");
  const isAr = locale === "ar";
  const [activeIndex, setActiveIndex] = useState(0);

  if (sections.length === 0) return null;

  const safeIndex = Math.min(activeIndex, sections.length - 1);
  const current = sections[safeIndex];
  const seeAllHref =
    current.section.source_type === "tag" && current.section.source_ids[0]
      ? `/browse?tag=${current.section.source_ids[0]}`
      : current.section.source_type === "category" && current.section.source_ids[0]
        ? `/browse?category=${current.section.source_ids[0]}`
        : "/browse";

  return (
    <section className="py-6 sm:py-12">
      <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        {/* Clean Top Bar: Title + Tabs */}
        <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
          <h2 className="text-lg font-extrabold text-slate-900 sm:text-2xl">
            {isAr ? "منتجات مختارة" : "Featured Products"}
          </h2>

          <div className="-mx-4 flex overflow-x-auto px-4 pb-1 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden sm:mx-0 sm:px-0 sm:pb-0">
            <div className="inline-flex shrink-0 items-center gap-1.5 rounded-2xl border border-slate-200/80 bg-white p-1">
              {sections.map(({ section }, idx) => {
                const active = idx === safeIndex;
                return (
                  <button
                    key={section.id}
                    type="button"
                    onClick={() => setActiveIndex(idx)}
                    className={`whitespace-nowrap rounded-xl px-4 py-2 text-xs font-bold transition-all sm:text-sm ${
                      active
                        ? "bg-brand-600 text-white shadow-xs"
                        : "text-slate-600 hover:bg-slate-50 hover:text-slate-900"
                    }`}
                  >
                    {section.title}
                  </button>
                );
              })}
            </div>
          </div>
        </div>

        {/* Ordered, Uniform 2-col Mobile / 4-col Desktop Grid */}
        <div
          key={current.section.id}
          className="tile-slide-in mt-5 grid grid-cols-2 gap-3.5 sm:mt-7 sm:gap-5 lg:grid-cols-4"
        >
          {current.products.slice(0, 8).map((product) => (
            <ProductCard key={product.id} product={product} locale={locale} />
          ))}
        </div>

        <div className="mt-7 text-center sm:mt-10">
          <Link
            href={seeAllHref}
            className="inline-flex items-center justify-center gap-2 rounded-2xl border border-slate-200 bg-white px-7 py-3 text-xs font-bold text-slate-800 shadow-2xs transition hover:border-brand-500 hover:text-brand-600 sm:text-sm"
          >
            <span>{tHome("seeAll")}</span>
            {isAr ? <ArrowLeft className="h-4 w-4" /> : <ArrowRight className="h-4 w-4" />}
          </Link>
        </div>
      </div>
    </section>
  );
}
