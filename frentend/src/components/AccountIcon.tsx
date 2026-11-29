"use client";

import { useTranslations } from "next-intl";
import { Link } from "@/i18n/navigation";
import { User } from "lucide-react";
import { useAuth } from "@/lib/auth-context";

export default function AccountIcon() {
  const tNav = useTranslations("nav");
  const { isLoggedIn, hydrated } = useAuth();

  return (
    <Link
      href={hydrated && isLoggedIn ? "/account" : "/login"}
      className="flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-navy-900/10 bg-[#FAF9F6] text-navy-800 transition-all hover:border-navy-900/30 hover:bg-white hover:text-navy-950"
      aria-label={tNav("account")}
    >
      <User className="h-4.5 w-4.5" aria-hidden />
    </Link>
  );
}
