"use client";

import { useTranslations } from "next-intl";
import { Minus, Plus, ShoppingBag } from "lucide-react";
import { useCartActions, useCartMaxQty, useCartProductQty } from "@/lib/cart-context";
import { useToast } from "@/lib/toast-context";
import type { Product } from "@/lib/types";

export default function AddToCartButton({
  product,
  disabled = false,
  compact = false,
  iconOnly = false,
}: {
  product: Product;
  disabled?: boolean;
  compact?: boolean;
  iconOnly?: boolean;
}) {
  const tCommon = useTranslations("common");
  const quantity = useCartProductQty(product.id);
  const maxQty = useCartMaxQty(product);
  const { addItem, setQuantity } = useCartActions();
  const { showToast } = useToast();

  if (disabled) {
    if (iconOnly) {
      return (
        <button
          type="button"
          disabled
          aria-label={tCommon("unavailable")}
          title={tCommon("unavailable")}
          className="flex h-10 w-10 shrink-0 cursor-not-allowed items-center justify-center rounded-full bg-white/80 text-navy-300 ring-1 ring-navy-900/8"
        >
          <ShoppingBag className="h-4 w-4" aria-hidden />
        </button>
      );
    }
    return (
      <button
        type="button"
        disabled
        className={
          compact
            ? "w-full cursor-not-allowed rounded-full bg-navy-900/10 py-2.5 text-xs font-bold text-navy-300"
            : "w-full cursor-not-allowed rounded-full bg-navy-900/10 py-4 text-sm font-bold text-navy-300"
        }
      >
        {tCommon("unavailable")}
      </button>
    );
  }

  if (quantity > 0) {
    if (iconOnly) {
      return (
        <div className="flex h-10 shrink-0 items-center gap-1 rounded-full bg-navy-950 px-1.5 text-white shadow-lg">
          <button
            type="button"
            onClick={() => setQuantity(product.id, quantity - 1)}
            className="flex h-7 w-7 items-center justify-center rounded-full text-white/80 hover:bg-white/15 hover:text-white"
            aria-label={tCommon("decreaseQty")}
          >
            <Minus className="h-3.5 w-3.5" aria-hidden />
          </button>
          <span className="min-w-[1.2rem] text-center text-xs font-extrabold">
            {quantity}
          </span>
          <button
            type="button"
            onClick={() => setQuantity(product.id, quantity + 1)}
            disabled={quantity >= maxQty}
            className="flex h-7 w-7 items-center justify-center rounded-full text-white/80 hover:bg-white/15 hover:text-white disabled:opacity-40"
            aria-label={tCommon("increaseQty")}
          >
            <Plus className="h-3.5 w-3.5" aria-hidden />
          </button>
        </div>
      );
    }
    return (
      <div
        className={
          compact
            ? "flex w-full items-center justify-between rounded-full bg-navy-950 px-2 py-1.5 text-white shadow-sm"
            : "flex w-full items-center justify-between rounded-full bg-navy-950 px-3 py-2 text-white shadow-md"
        }
      >
        <button
          type="button"
          onClick={() => setQuantity(product.id, quantity - 1)}
          className={
            compact
              ? "flex h-7 w-7 items-center justify-center rounded-full hover:bg-white/15"
              : "flex h-10 w-10 items-center justify-center rounded-full hover:bg-white/15"
          }
          aria-label={tCommon("decreaseQty")}
        >
          <Minus className={compact ? "h-3.5 w-3.5" : "h-4 w-4"} aria-hidden />
        </button>
        <span className={compact ? "text-xs font-extrabold" : "text-base font-extrabold"}>
          {quantity}
        </span>
        <button
          type="button"
          onClick={() => setQuantity(product.id, quantity + 1)}
          disabled={quantity >= maxQty}
          className={
            compact
              ? "flex h-7 w-7 items-center justify-center rounded-full hover:bg-white/15 disabled:opacity-40"
              : "flex h-10 w-10 items-center justify-center rounded-full hover:bg-white/15 disabled:opacity-40"
          }
          aria-label={tCommon("increaseQty")}
        >
          <Plus className={compact ? "h-3.5 w-3.5" : "h-4 w-4"} aria-hidden />
        </button>
      </div>
    );
  }

  if (iconOnly) {
    return (
      <button
        type="button"
        onClick={() => {
          addItem(product, 1);
          showToast(tCommon("addedToCartToast"), "success");
        }}
        aria-label={tCommon("addToCart")}
        title={tCommon("addToCart")}
        className="flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-navy-900/10 bg-white/95 text-navy-950 shadow-md backdrop-blur-md transition-all duration-300 active:scale-95 hover:border-navy-950 hover:bg-navy-950 hover:text-white"
      >
        <Plus className="h-4.5 w-4.5" aria-hidden />
      </button>
    );
  }

  return (
    <button
      type="button"
      onClick={() => {
        addItem(product, 1);
        showToast(tCommon("addedToCartToast"), "success");
      }}
      aria-label={tCommon("addToCart")}
      title={tCommon("addToCart")}
      className={
        compact
          ? "flex w-full items-center justify-center gap-2 rounded-full bg-navy-950 py-2.5 text-xs font-bold text-white shadow-sm transition-all active:scale-[0.98] hover:bg-brand-700"
          : "flex w-full items-center justify-center gap-2.5 rounded-full bg-navy-950 py-4 text-sm font-bold tracking-wide text-white shadow-[0_14px_30px_-10px_rgba(10,22,40,0.4)] transition-all active:scale-[0.98] hover:bg-brand-700"
      }
    >
      <ShoppingBag className={compact ? "h-4 w-4" : "h-4.5 w-4.5"} aria-hidden />
      <span>{tCommon("addToCart")}</span>
    </button>
  );
}
