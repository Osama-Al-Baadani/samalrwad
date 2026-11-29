"use client";

import { memo } from "react";
import { Link } from "@/i18n/navigation";
import { useTranslations } from "next-intl";
import { Eye } from "lucide-react";
import { bundleLabel } from "@/lib/format";
import { localizedName } from "@/lib/i18n-helpers";
import { useQuickView } from "@/lib/quickview-context";
import type { Product } from "@/lib/types";
import AddToCartButton from "./AddToCartButton";
import FavoriteButton from "./FavoriteButton";
import ProductCardImageSlider from "./ProductCardImageSlider";
import SarPrice from "./SarPrice";

function ProductCard({ product, locale }: { product: Product; locale: string }) {
  const tCommon = useTranslations("common");
  const { openQuickView } = useQuickView();
  const outOfStock = product.stock_status === "outofstock";
  const bundle = bundleLabel(product.bundle_qty);
  const name = localizedName(product, locale);
  const regularPrice = Number(product.regular_price);
  const salePrice = Number(product.price);
  const discountPct =
    product.on_sale && regularPrice > salePrice && regularPrice > 0
      ? Math.round(((regularPrice - salePrice) / regularPrice) * 100)
      : 0;

  return (
    <div className="group flex h-full flex-col overflow-hidden rounded-2xl border border-slate-200/80 bg-white p-2.5 shadow-[0_2px_12px_rgb(15,23,42,0.03)] transition-all duration-200 hover:-translate-y-0.5 hover:border-brand-300 hover:shadow-md sm:rounded-3xl sm:p-3.5">
      {/* Clean Square Product Box */}
      <div className="relative aspect-square w-full overflow-hidden rounded-xl bg-slate-50 sm:rounded-2xl">
        <Link href={`/product/${product.id}`} className="relative block h-full w-full p-2 sm:p-4">
          <ProductCardImageSlider images={product.images} name={name} />

          {/* Minimal Discount Badge */}
          <div className="absolute top-2 end-2 z-10 flex flex-col items-end gap-1">
            {product.on_sale && discountPct > 0 && (
              <span className="rounded-lg bg-rose-500 px-2 py-0.5 text-[10px] font-bold text-white">
                -{discountPct}%
              </span>
            )}
            {bundle && (
              <span className="rounded-lg bg-gold-600 px-2 py-0.5 text-[10px] font-bold text-white">
                {bundle}
              </span>
            )}
          </div>

          {outOfStock && (
            <span className="absolute inset-0 z-10 flex items-center justify-center bg-white/85 text-xs font-bold text-slate-700 backdrop-blur-2xs">
              {tCommon("outOfStock")}
            </span>
          )}
        </Link>

        {/* Favorite Top-Start */}
        <div className="absolute top-2 start-2 z-10">
          <FavoriteButton productId={product.id} size="sm" />
        </div>

        {/* Desktop Quick View Icon on Hover */}
        <button
          type="button"
          onClick={(e) => {
            e.preventDefault();
            e.stopPropagation();
            openQuickView(product);
          }}
          aria-label={locale === "ar" ? "معاينة سريعة" : "Quick View"}
          className="absolute bottom-2 start-2 z-10 hidden h-8 w-8 items-center justify-center rounded-full border border-slate-200 bg-white/95 text-slate-700 opacity-0 shadow-xs transition group-hover:opacity-100 hover:bg-slate-900 hover:text-white sm:flex"
        >
          <Eye className="h-4 w-4" aria-hidden />
        </button>
      </div>

      {/* Ordered Title + Price + Add Button */}
      <div className="mt-3 flex flex-1 flex-col px-0.5">
        <Link
          href={`/product/${product.id}`}
          className="line-clamp-2 min-h-[2.3rem] text-[13px] font-bold leading-snug text-slate-800 transition-colors group-hover:text-brand-600 sm:text-sm"
        >
          {name}
        </Link>

        <div className="mt-auto flex items-center justify-between gap-2 pt-3">
          <div className="min-w-0">
            <span className="block text-[15px] font-extrabold text-slate-900 sm:text-base">
              <SarPrice amount={product.price} />
            </span>
            {product.on_sale && regularPrice > salePrice && (
              <span className="block text-[11px] text-slate-400 line-through">
                <SarPrice amount={product.regular_price} />
              </span>
            )}
          </div>

          <AddToCartButton product={product} disabled={outOfStock} iconOnly />
        </div>
      </div>
    </div>
  );
}

export default memo(ProductCard);
