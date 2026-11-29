import Image from "next/image";
import { Suspense } from "react";
import { getLocale, getTranslations } from "next-intl/server";
import { getAppConfig, getCategories } from "@/lib/api";
import { localizedName } from "@/lib/i18n-helpers";
import { Link } from "@/i18n/navigation";
import AccountIcon from "./AccountIcon";
import CategoryNavBar from "./CategoryNavBar";
import FavoriteIcon from "./FavoriteIcon";
import LanguageSwitcher from "./LanguageSwitcher";
import LocationButton from "./LocationButton";
import MobileBottomNav from "./MobileBottomNav";
import MobileCategoriesMenu from "./MobileCategoriesMenu";
import SearchBar from "./SearchBar";

export default async function Header() {
  const [{ deliveryZones }, categories, t, locale] = await Promise.all([
    getAppConfig(),
    getCategories(),
    getTranslations("nav"),
    getLocale(),
  ]);

  const searchKeywords = Array.from(
    new Set(
      categories
        .filter((c) => c.count > 0)
        .sort((a, b) => b.count - a.count)
        .slice(0, 14)
        .map((c) => localizedName(c, locale)),
    ),
  );

  return (
    <>
      <header className="sticky top-0 z-40 border-b border-slate-200/80 bg-white/95 shadow-[0_2px_14px_-4px_rgba(15,23,42,0.06)] backdrop-blur-xl transition-all">
        {/* Top Subtle Brand Accent */}
        <div className="h-0.5 w-full bg-gradient-to-r from-brand-600 via-gold-600 to-brand-600 opacity-90" />

        {/* Single Balanced Row: Logo (Right) - Search (Center) - Menu/Actions (Left) */}
        <div className="mx-auto max-w-7xl px-3 py-2.5 sm:px-6 sm:py-3 lg:px-8">
          <div className="flex items-center justify-between gap-2.5 sm:gap-4 lg:gap-6">
            {/* Start (Right in AR): Logo Only */}
            <Link
              href="/"
              aria-label={t("brandName")}
              className="group flex shrink-0 items-center rounded-xl focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-600/30"
            >
              <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-slate-200/80 bg-white p-1 shadow-xs transition-all duration-200 group-hover:border-brand-600/40 group-hover:shadow-sm sm:h-11 sm:w-11">
                <Image
                  src="/logo.png"
                  alt={t("brandName")}
                  width={40}
                  height={40}
                  className="h-full w-full object-contain"
                  priority
                />
              </div>
            </Link>

            {/* Center: Search Bar (Mobile & Desktop) */}
            <div className="min-w-0 flex-1 sm:flex sm:justify-center">
              <div className="w-full sm:max-w-xl">
                <SearchBar keywords={searchKeywords} mobileFullWidth />
              </div>
            </div>

            {/* End (Left in AR): Desktop Actions + Mobile Menu Button */}
            <div className="flex shrink-0 items-center gap-1.5 sm:gap-2">
              <div className="hidden items-center gap-1.5 md:flex">
                <LocationButton deliveryZones={deliveryZones} />
                <Suspense fallback={null}>
                  <LanguageSwitcher variant="light" />
                </Suspense>

                <span
                  className="mx-1 h-5 w-px bg-slate-200/90"
                  aria-hidden
                />

                <FavoriteIcon />
                <AccountIcon />
              </div>

              {/* Mobile Menu Button on the Left */}
              <MobileCategoriesMenu categories={categories} locale={locale} />
            </div>
          </div>
        </div>

        {/* Secondary Categories Bar (Under Header) */}
        <CategoryNavBar categories={categories} locale={locale} />
      </header>

      <MobileBottomNav />
    </>
  );
}