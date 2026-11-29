"use client";

import Image from "next/image";
import { useLocale } from "next-intl";
import { ArrowLeft, ArrowRight } from "lucide-react";
import { Link } from "@/i18n/navigation";
import type { Banner, PromoCard } from "@/lib/types";

export default function GridHero({}: {
  webCarouselBanners: Banner[];
  promoCards: PromoCard[];
  gridStackBanners: Banner[];
  gridTileBanners: Banner[];
}) {
  const locale = useLocale();
  const isAr = locale === "ar";

  return (
    <section className="pt-4 pb-6 sm:pt-8 sm:pb-10">
      <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        {/* Clean, Structured Split Banner — Zero Overlapping Text */}
        <div className="overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-[0_8px_30px_rgb(15,23,42,0.04)]">
          <div className="grid grid-cols-1 items-center lg:grid-cols-12">
            {/* Image First on Mobile (Clean, Uncovered 3D Brand Sign), Side on Desktop */}
            <div className="relative aspect-[16/10] w-full bg-[#071120] sm:aspect-[16/9] lg:order-2 lg:col-span-6 lg:aspect-auto lg:h-[380px]">
              <Image
                src="/brand-showcase.jpg"
                alt="سماء الرواد للتجارة"
                fill
                sizes="(min-width: 1024px) 600px, 100vw"
                priority
                className="object-cover object-center"
              />
            </div>

            {/* Clean Direct Copy Block */}
            <div className="p-6 text-center sm:p-10 lg:order-1 lg:col-span-6 lg:text-start">
              <h2 className="text-2xl font-extrabold leading-snug tracking-tight text-slate-900 sm:text-4xl">
                {isAr ? (
                  <>
                    المنظفات والبلاستيكيات{" "}
                    <span className="text-brand-600">بسعر الجملة</span>
                  </>
                ) : (
                  <>
                    Detergents & Plastics{" "}
                    <span className="text-brand-600">At Wholesale Value</span>
                  </>
                )}
              </h2>

              <p className="mx-auto mt-2.5 max-w-md text-sm leading-relaxed text-slate-500 sm:mt-4 sm:text-base lg:mx-0">
                {isAr
                  ? "كل احتياجات المنزل والمطاعم من المطهرات، علب البلاستيك، والمناديل بتوصيل سريع."
                  : "Complete home and commercial supplies delivered fast to your door."}
              </p>

              <div className="mt-5 flex items-center justify-center gap-3 sm:mt-7 lg:justify-start">
                <Link
                  href="/browse"
                  className="inline-flex flex-1 items-center justify-center gap-2 rounded-2xl bg-brand-600 px-6 py-3.5 text-sm font-bold text-white shadow-sm transition hover:bg-brand-700 active:scale-[0.98] sm:flex-none sm:px-8"
                >
                  <span>{isAr ? "تصفح المنتجات" : "Shop Products"}</span>
                  {isAr ? <ArrowLeft className="h-4 w-4" /> : <ArrowRight className="h-4 w-4" />}
                </Link>

                <Link
                  href="/browse?tag=1"
                  className="inline-flex flex-1 items-center justify-center rounded-2xl border border-slate-200 bg-slate-50 px-5 py-3.5 text-sm font-bold text-slate-800 transition hover:bg-slate-100 active:scale-[0.98] sm:flex-none sm:px-7"
                >
                  <span>{isAr ? "عروض الجملة" : "Bulk Deals"}</span>
                </Link>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>
  );
}
