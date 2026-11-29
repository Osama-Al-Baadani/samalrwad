"use client";

import type { Product } from "@/lib/types";
import AddToCartButton from "./AddToCartButton";
import SarPrice from "./SarPrice";

export default function StickyMobileProductBar({
  product,
  outOfStock,
}: {
  product: Product;
  outOfStock: boolean;
}) {
  return (
    <div className="fixed inset-x-0 bottom-[calc(64px+env(safe-area-inset-bottom,0px))] z-30 border-t border-navy-900/10 bg-white/96 px-4 py-2.5 shadow-[0_-8px_24px_-8px_rgba(10,22,40,0.12)] backdrop-blur-xl md:hidden">
      <div className="mx-auto flex max-w-lg items-center justify-between gap-3">
        <div className="min-w-0">
          <div className="flex items-baseline gap-1.5">
            <span className="text-lg font-extrabold text-navy-950">
              <SarPrice amount={product.price} />
            </span>
            {product.on_sale && (
              <span className="text-xs text-navy-400 line-through">
                <SarPrice amount={product.regular_price} />
              </span>
            )}
          </div>
        </div>
        <div className="w-40 shrink-0">
          <AddToCartButton product={product} disabled={outOfStock} compact />
        </div>
      </div>
    </div>
  );
}
