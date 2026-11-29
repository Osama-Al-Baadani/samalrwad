"use client";

import { useTranslations } from "next-intl";
import { Link } from "@/i18n/navigation";
import { Heart } from "lucide-react";
import { useFavoritesCount } from "@/lib/favorites-context";

export default function FavoriteIcon() {
  const tNav = useTranslations("nav");
  const count = useFavoritesCount();

  return (
    <Link
      href="/favorites"
      className="relative flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-navy-900/10 bg-[#FAF9F6] text-navy-800 transition-all hover:border-navy-900/30 hover:bg-white hover:text-navy-950"
      aria-label={tNav("favorites")}
    >
      <Heart className="h-4.5 w-4.5" aria-hidden />
      {count > 0 && (
        <span className="absolute -top-1 -end-1 flex h-4.5 min-w-4.5 items-center justify-center rounded-full bg-gold-600 px-1 text-[9.5px] font-bold text-white ring-2 ring-white">
          {count}
        </span>
      )}
    </Link>
  );
}
