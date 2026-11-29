"use client";

import { useTranslations } from "next-intl";
import { ShoppingBag } from "lucide-react";
import { useCartActions, useCartCount } from "@/lib/cart-context";

export default function CartIcon() {
  const tNav = useTranslations("nav");
  const count = useCartCount();
  const { openDrawer } = useCartActions();

  return (
    <button
      type="button"
      onClick={openDrawer}
      className="relative flex h-9.5 items-center gap-1.5 rounded-full bg-navy-950 px-3 text-white shadow-xs transition-all active:scale-95 hover:bg-brand-700 sm:h-10 sm:gap-2 sm:px-4"
      aria-label={tNav("cart")}
    >
      <ShoppingBag className="h-4 w-4" aria-hidden />
      <span className="hidden text-xs font-bold tracking-wide sm:inline">{tNav("cart")}</span>
      {count > 0 && (
        <span className="flex h-5 min-w-5 items-center justify-center rounded-full bg-gold-500 px-1.5 text-[10px] font-extrabold text-white">
          {count}
        </span>
      )}
    </button>
  );
}
