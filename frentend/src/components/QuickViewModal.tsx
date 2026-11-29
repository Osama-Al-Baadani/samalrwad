"use client";

import { useEffect } from "react";
import Image from "next/image";
import { useLocale, useTranslations } from "next-intl";
import { ArrowLeft, ArrowRight, Check, PackageX, ShieldCheck, Sparkles, Star, Truck, X } from "lucide-react";
import { Link } from "@/i18n/navigation";
import { stripHtml } from "@/lib/format";
import { localizedName } from "@/lib/i18n-helpers";
import { useQuickView } from "@/lib/quickview-context";
import AddToCartButton from "./AddToCartButton";
import FavoriteButton from "./FavoriteButton";
import SarPrice from "./SarPrice";

export default function QuickViewModal() {
  const { product, closeQuickView } = useQuickView();
  const locale = useLocale();
  const tProduct = useTranslations("product");
  const isAr = locale === "ar";

  useEffect(() => {
    if (!product) return;
    const onKey = (e: KeyboardEvent) => {
      if (e.key === "Escape") closeQuickView();
    };
    document.addEventListener("keydown", onKey);
    document.body.style.overflow = "hidden";
    return () => {
      document.removeEventListener("keydown", onKey);
      document.body.style.overflow = "";
    };
  }, [product, closeQuickView]);

  if (!product) return null;

  const name = localizedName(product, locale);
  const brandOrCat = product.brands?.[0]
    ? localizedName(product.brands[0], locale)
    : product.categories?.[0]
      ? localizedName(product.categories[0], locale)
      : null;
  const img = product.images?.[0]?.src;
  const outOfStock = product.stock_status === "outofstock";
  const rating = Number(product.average_rating);
  const regularPrice = Number(product.regular_price);
  const salePrice = Number(product.price);
  const discountPct =
    product.on_sale && regularPrice > salePrice && regularPrice > 0
      ? Math.round(((regularPrice - salePrice) / regularPrice) * 100)
      : 0;
  const shortDesc = stripHtml(
    isAr
      ? product.short_description || product.description || ""
      : product.short_description_en || product.short_description || "",
  );

  return (
    <div
      className="fixed inset-0 z-50 flex items-end justify-center sm:items-center sm:p-6"
      role="dialog"
      aria-modal="true"
      aria-label={name}
    >
      <div
        className="fixed inset-0 bg-navy-950/55 backdrop-blur-md transition-opacity"
        onClick={closeQuickView}
        aria-hidden
      />

      {/* Native Bottom Sheet on Mobile, Centered Split Modal on Desktop */}
      <div className="tile-slide-in relative z-10 grid max-h-[88dvh] w-full max-w-4xl grid-cols-1 overflow-y-auto rounded-t-[2rem] border-t border-navy-900/10 bg-[#FAF9F6] pb-[env(safe-area-inset-bottom,0px)] shadow-[0_-20px_70px_-15px_rgba(6,14,26,0.45)] sm:rounded-[2rem] sm:border sm:pb-0 sm:shadow-[0_32px_90px_-20px_rgba(6,14,26,0.45)] md:grid-cols-12 md:overflow-hidden">
        {/* Mobile Sheet Grab Handle */}
        <div className="sticky top-0 z-30 flex justify-center bg-white/80 pt-2.5 pb-1 backdrop-blur-md sm:hidden">
          <span className="h-1.5 w-11 rounded-full bg-navy-900/15" aria-hidden />
        </div>

        {/* Close Button */}
        <button
          type="button"
          onClick={closeQuickView}
          aria-label="Close"
          className="absolute top-3.5 end-3.5 z-40 flex h-9 w-9 items-center justify-center rounded-full border border-navy-900/10 bg-white/95 text-navy-900 shadow-sm backdrop-blur-md transition hover:bg-navy-900 hover:text-white sm:top-4 sm:end-4 sm:h-10 sm:w-10"
        >
          <X className="h-4 w-4 sm:h-4.5 sm:w-4.5" aria-hidden />
        </button>

        {/* Pedestal Gallery (compact height on mobile so text & CTA fit immediately) */}
        <div className="relative flex h-56 items-center justify-center bg-gradient-to-br from-white via-[#F4F6F9] to-brand-50/50 p-4 sm:aspect-square sm:h-auto sm:p-8 md:col-span-6 md:aspect-auto md:min-h-[460px]">
          {discountPct > 0 && (
            <span className="absolute top-3 start-4 z-10 rounded-full bg-navy-950 px-3 py-1 text-[11px] font-bold tracking-wider text-white sm:top-5 sm:start-5 sm:text-xs">
              -{discountPct}%
            </span>
          )}

          {img ? (
            <div className="relative h-full w-full">
              <Image
                src={img}
                alt={name}
                fill
                sizes="(min-width: 768px) 420px, 75vw"
                className="object-contain p-2 drop-shadow-xl sm:p-4"
              />
            </div>
          ) : (
            <PackageX className="h-14 w-14 text-navy-300" aria-hidden />
          )}
        </div>

        {/* Details */}
        <div className="flex flex-col justify-between p-5 sm:p-9 md:col-span-6 md:overflow-y-auto">
          <div>
            <div className="flex items-center justify-between gap-2">
              {brandOrCat && (
                <span className="inline-flex items-center gap-1.5 text-[11px] font-bold tracking-[0.12em] text-gold-600 uppercase sm:text-xs">
                  <Sparkles className="h-3.5 w-3.5" aria-hidden />
                  {brandOrCat}
                </span>
              )}
              {rating > 0 && (
                <span className="inline-flex items-center gap-1 rounded-full bg-white px-2.5 py-0.5 text-xs font-bold text-navy-900 ring-1 ring-navy-900/8">
                  <Star className="h-3 w-3 fill-amber-400 text-amber-400" aria-hidden />
                  {rating.toFixed(1)}
                </span>
              )}
            </div>

            <h2 className="mt-2 text-lg font-extrabold leading-snug text-navy-950 sm:mt-3 sm:text-2xl">
              {name}
            </h2>

            <div className="mt-3.5 flex flex-wrap items-baseline gap-2.5 border-y border-navy-900/[0.07] py-3 sm:mt-5 sm:py-4">
              <span className="text-2xl font-black text-navy-950 sm:text-3xl">
                <SarPrice amount={product.price} />
              </span>
              {product.on_sale && regularPrice > salePrice && (
                <span className="text-sm text-navy-400 line-through sm:text-base">
                  <SarPrice amount={product.regular_price} />
                </span>
              )}
              <span
                className={`ms-auto inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-[11px] font-bold sm:px-3 sm:text-xs ${
                  outOfStock
                    ? "bg-rose-50 text-rose-700"
                    : "bg-gold-50 text-gold-600"
                }`}
              >
                {!outOfStock && <Check className="h-3 w-3 sm:h-3.5 sm:w-3.5" aria-hidden />}
                {outOfStock ? tProduct("outOfStockNow") : tProduct("inStock")}
              </span>
            </div>

            {shortDesc && (
              <p className="mt-3 line-clamp-3 text-xs leading-6 text-navy-600 sm:mt-4 sm:line-clamp-4 sm:text-sm sm:leading-7">
                {shortDesc}
              </p>
            )}

            <div className="mt-4 hidden grid-cols-2 gap-2.5 text-xs text-navy-600 sm:grid sm:mt-6">
              <div className="flex items-center gap-2 rounded-2xl bg-white p-3 ring-1 ring-navy-900/[0.06]">
                <ShieldCheck className="h-4 w-4 shrink-0 text-brand-600" aria-hidden />
                <span className="font-semibold">
                  {isAr ? "جودة معتمدة 100%" : "100% Certified Quality"}
                </span>
              </div>
              <div className="flex items-center gap-2 rounded-2xl bg-white p-3 ring-1 ring-navy-900/[0.06]">
                <Truck className="h-4 w-4 shrink-0 text-gold-600" aria-hidden />
                <span className="font-semibold">
                  {isAr ? "توصيل سريع ومرتب" : "Express White-Glove Delivery"}
                </span>
              </div>
            </div>
          </div>

          <div className="mt-5 space-y-2.5 sm:mt-7 sm:space-y-3">
            <div className="flex items-center gap-2.5 sm:gap-3">
              <div className="flex-1">
                <AddToCartButton product={product} disabled={outOfStock} />
              </div>
              <FavoriteButton productId={product.id} />
            </div>

            <Link
              href={`/product/${product.id}`}
              onClick={closeQuickView}
              className="flex w-full items-center justify-center gap-1.5 py-1.5 text-xs font-bold tracking-wide text-navy-600 transition hover:text-brand-700"
            >
              <span>{isAr ? "عرض صفحة المنتج الكاملة" : "View Full Product Story"}</span>
              {isAr ? <ArrowLeft className="h-3.5 w-3.5" /> : <ArrowRight className="h-3.5 w-3.5" />}
            </Link>
          </div>
        </div>
      </div>
    </div>
  );
}
