"use client";

import { useMemo, useState } from "react";
import { ArrowLeft, ArrowRight, ChevronDown, LayoutGrid, Sparkles } from "lucide-react";
import { useTranslations } from "next-intl";
import { buildCategoryIndex } from "@/lib/category-tree";
import { localizedName } from "@/lib/i18n-helpers";
import { Link } from "@/i18n/navigation";
import type { Category } from "@/lib/types";

export default function CategoryNavBar({
  categories,
  locale,
}: {
  categories: Category[];
  locale: string;
}) {
  const t = useTranslations("nav");
  const isAr = locale === "ar";
  const [openId, setOpenId] = useState<number | null>(null);

  const tree = useMemo(() => buildCategoryIndex(categories), [categories]);
  const roots = tree.roots;

  if (roots.length === 0) return null;

  const openRoot = openId !== null ? roots.find((r) => r.id === openId) : null;
  const openKids = openId !== null ? tree.getChildren(openId) : [];

  return (
    <div
      className="hidden border-t border-slate-100 bg-slate-50/70 lg:block"
      onMouseLeave={() => setOpenId(null)}
    >
      <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <nav
          aria-label={t("allDepartments")}
          className="flex items-center justify-between gap-2 py-1.5"
        >
          {/* Start: All Departments + Root Categories */}
          <div className="flex items-center gap-1">
            <Link
              href="/browse"
              prefetch={true}
              className="inline-flex items-center gap-1.5 whitespace-nowrap rounded-xl bg-brand-600/10 px-3.5 py-2 text-[13px] font-bold text-brand-600 transition-colors hover:bg-brand-600 hover:text-white"
            >
              <LayoutGrid className="h-3.5 w-3.5" aria-hidden />
              <span>{t("allDepartments")}</span>
            </Link>

            <span className="mx-1 h-4 w-px bg-slate-200" aria-hidden />

            {roots.slice(0, 7).map((root) => {
              const kids = tree.getChildren(root.id);
              const isOpen = openId === root.id;
              const isTwoCol = kids.length > 5;

              return (
                <div
                  key={root.id}
                  className="relative"
                  onMouseEnter={() => setOpenId(root.id)}
                >
                  <Link
                    href={`/browse?category=${root.id}`}
                    prefetch={true}
                    onClick={() => setOpenId(null)}
                    className={`flex items-center gap-1 whitespace-nowrap rounded-xl px-3 py-2 text-[13px] font-semibold transition-all duration-200 ${isOpen
                        ? "bg-white text-brand-600 shadow-xs ring-1 ring-slate-200/80"
                        : "text-slate-700 hover:bg-white hover:text-slate-900"
                      }`}
                  >
                    <span>{localizedName(root, locale)}</span>
                    {kids.length > 0 && (
                      <ChevronDown
                        className={`h-3.5 w-3.5 transition-transform duration-200 ${isOpen ? "rotate-180 text-brand-600" : "text-slate-400"
                          }`}
                        aria-hidden
                      />
                    )}
                  </Link>

                  {/* Floating Submenu */}
                  {isOpen && kids.length > 0 && (
                    <div
                      className={`tile-slide-in absolute top-full start-0 z-50 pt-2.5 ${isTwoCol ? "w-[480px]" : "w-[320px]"
                        }`}
                    >
                      <div className="overflow-hidden rounded-2xl border border-slate-200/80 bg-white/95 shadow-[0_24px_60px_-15px_rgba(15,23,42,0.18)] backdrop-blur-xl">
                        <div className="h-1 w-full bg-gradient-to-r from-brand-600 via-gold-600 to-brand-600 opacity-90" />

                        <div className="p-4">
                          <div className="mb-3 flex items-center justify-between border-b border-slate-100 pb-3">
                            <span className="flex items-center gap-1.5 text-xs font-extrabold tracking-wider text-gold-600 uppercase">
                              <Sparkles className="h-3.5 w-3.5" aria-hidden />
                              {openRoot ? localizedName(openRoot, locale) : ""}
                            </span>

                            <Link
                              href={`/browse?category=${root.id}`}
                              onClick={() => setOpenId(null)}
                              className="inline-flex items-center gap-1 rounded-lg bg-brand-600/10 px-2.5 py-1 text-[11px] font-bold text-brand-600 transition hover:bg-brand-600 hover:text-white"
                            >
                              <span>{isAr ? "عرض الكل" : "Explore All"}</span>
                              {isAr ? (
                                <ArrowLeft className="h-3 w-3" aria-hidden />
                              ) : (
                                <ArrowRight className="h-3 w-3" aria-hidden />
                              )}
                            </Link>
                          </div>

                          <div
                            className={`grid gap-1.5 ${isTwoCol ? "grid-cols-2" : "grid-cols-1"
                              }`}
                          >
                            {openKids.map((kid) => (
                              <Link
                                key={kid.id}
                                href={`/browse?category=${kid.id}`}
                                prefetch={true}
                                onClick={() => setOpenId(null)}
                                className="group flex items-center justify-between gap-2 rounded-xl px-3 py-2.5 text-sm font-semibold text-slate-700 transition-all hover:bg-slate-50 hover:text-brand-600"
                              >
                                <span className="truncate">
                                  {localizedName(kid, locale)}
                                </span>
                                {kid.count > 0 && (
                                  <span className="shrink-0 rounded-lg bg-slate-100 px-2 py-0.5 text-[11px] font-bold text-slate-500 transition-colors group-hover:bg-brand-600/10 group-hover:text-brand-600">
                                    {kid.count}
                                  </span>
                                )}
                              </Link>
                            ))}
                          </div>
                        </div>
                      </div>
                    </div>
                  )}
                </div>
              );
            })}
          </div>

          {/* End: Secondary Links */}
          <div className="flex shrink-0 items-center gap-1">
            <Link
              href="/track-order"
              prefetch={true}
              className="whitespace-nowrap rounded-xl px-3 py-2 text-xs font-semibold text-slate-500 transition-colors hover:bg-white hover:text-slate-900"
            >
              {isAr ? "تتبع الطلب" : "Track Order"}
            </Link>
            <Link
              href="/about"
              prefetch={true}
              className="whitespace-nowrap rounded-xl px-3 py-2 text-xs font-semibold text-slate-500 transition-colors hover:bg-white hover:text-slate-900"
            >
              {isAr ? "قصتنا" : "Our Story"}
            </Link>
          </div>
        </nav>
      </div>
    </div>
  );
}