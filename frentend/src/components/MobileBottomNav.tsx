"use client";

import { Heart, Home, ShoppingBag, Sparkles, User } from "lucide-react";
import { useTranslations } from "next-intl";
import { Link, usePathname } from "@/i18n/navigation";
import { useAuth } from "@/lib/auth-context";
import { useCartCount } from "@/lib/cart-context";
import { useFavoritesCount } from "@/lib/favorites-context";

export default function MobileBottomNav() {
  const t = useTranslations("nav");
  const pathname = usePathname();
  const count = useCartCount();
  const favoritesCount = useFavoritesCount();
  const { isLoggedIn, hydrated } = useAuth();

  const tabs = [
    { href: "/", label: t("home"), Icon: Home, match: (p: string) => p === "/" },
    { href: "/browse", label: t("store"), Icon: Sparkles, match: (p: string) => p.startsWith("/browse") },
    { href: "/cart", label: t("cart"), Icon: ShoppingBag, badge: count, match: (p: string) => p === "/cart" },
    {
      href: "/favorites",
      label: t("favorites"),
      Icon: Heart,
      badge: favoritesCount,
      match: (p: string) => p === "/favorites",
    },
    {
      href: hydrated && isLoggedIn ? "/account" : "/login",
      label: t("account"),
      Icon: User,
      match: (p: string) => p === "/account" || p === "/login",
    },
  ];

  return (
    <nav className="fixed inset-x-0 bottom-0 z-40 border-t border-navy-900/[0.08] bg-white/96 pb-[env(safe-area-inset-bottom,0px)] shadow-[0_-8px_28px_-10px_rgba(10,22,40,0.14)] backdrop-blur-2xl md:hidden">
      <div className="grid h-16 grid-cols-5 items-center px-1">
        {tabs.map(({ href, label, Icon, badge, match }) => {
          const active = match(pathname);
          return (
            <Link
              key={href}
              href={href}
              prefetch={true}
              className={`relative flex h-full flex-col items-center justify-center gap-1 text-[10.5px] transition-all active:scale-95 ${
                active ? "font-extrabold text-navy-950" : "font-medium text-navy-400"
              }`}
            >
              {active && (
                <span
                  aria-hidden
                  className="absolute top-0 h-[3px] w-8 rounded-b-full bg-navy-950"
                />
              )}
              <span
                className={`relative flex h-7 w-11 items-center justify-center rounded-full transition-colors ${
                  active ? "bg-brand-50 text-brand-700" : ""
                }`}
              >
                <Icon className="h-5 w-5" strokeWidth={active ? 2.4 : 1.9} aria-hidden />
                {!!badge && (
                  <span className="absolute -top-1 end-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-gold-600 px-1 text-[9px] font-black text-white ring-2 ring-white">
                    {badge}
                  </span>
                )}
              </span>
              <span className="leading-none">{label}</span>
            </Link>
          );
        })}
      </div>
    </nav>
  );
}
