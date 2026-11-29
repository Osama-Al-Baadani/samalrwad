import Image from "next/image";
import {
  ChevronDown,
  Mail,
  MapPin,
  MessageCircle,
  Phone,
  ShieldCheck,
} from "lucide-react";
import { getLocale, getTranslations } from "next-intl/server";
import type { StoreSettings } from "@/lib/types";
import { Link } from "@/i18n/navigation";

const PAYMENT_METHODS = [
  { name: "مدى - mada", src: "/payments/mada.svg", alt: "mada" },
  { name: "Apple Pay", src: "/payments/apple-pay.svg", alt: "Apple Pay" },
  { name: "Visa", src: "/payments/visa.svg", alt: "Visa" },
  { name: "Mastercard", src: "/payments/mastercard.svg", alt: "Mastercard" },
];

export default async function Footer({ settings }: { settings: StoreSettings }) {
  const year = new Date().getFullYear();
  const [t, tMeta, locale] = await Promise.all([
    getTranslations("footer"),
    getTranslations("meta"),
    getLocale(),
  ]);

  const isAr = locale === "ar";
  const whatsappClean = (settings.whatsapp_phone || "")
    .replace(/\D/g, "")
    .replace(/^0/, "966");
  const hasContactInfo = Boolean(
    settings.support_phone || settings.whatsapp_phone || settings.support_email
  );

  const quickLinks = [
    { href: "/", label: t("home") },
    { href: "/browse", label: t("browse") },
    { href: "/track-order", label: t("trackOrder") },
    { href: "/about", label: t("about") },
    { href: "/contact", label: t("contact") },
  ];

  const policyLinks = [
    { href: "/policies/terms", label: t("terms") },
    { href: "/policies/privacy", label: t("privacy") },
    { href: "/policies/return", label: t("returns") },
    { href: "/faq", label: t("faq") },
  ];

  return (
    <footer className="relative mt-auto border-t border-navy-800 bg-navy-950 text-slate-300">
      {/* Top Subtle Brand Accent */}
      <div className="h-1 w-full bg-gradient-to-r from-brand-600 via-gold-500 to-brand-600 opacity-90" />

      <div className="mx-auto max-w-7xl px-4 pt-10 pb-8 sm:px-6 sm:pt-14 lg:px-8">
        {/* Mobile View */}
        <div className="space-y-5 sm:hidden">
          {/* Brand Card */}
          <div className="flex items-center gap-3.5">
            <div className="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border border-white/15 bg-white/10 p-1.5 shadow-sm backdrop-blur-xs">
              <Image
                src="/logo.png"
                alt={tMeta("brand")}
                width={44}
                height={44}
                className="h-full w-full object-contain"
              />
            </div>
            <div>
              <span className="block text-base font-extrabold tracking-tight text-white">
                {tMeta("brand")}
              </span>
              <span className="block text-xs font-medium text-slate-400">
                {isAr
                  ? "منظفات • بلاستيكيات • ورقيات"
                  : "Detergents • Plastics • Paper"}
              </span>
            </div>
          </div>

          {/* Quick Contact Buttons */}
          {hasContactInfo && (
            <div className="grid grid-cols-2 gap-2.5">
              {settings.whatsapp_phone && (
                <a
                  href={`https://wa.me/${whatsappClean}`}
                  target="_blank"
                  rel="noopener noreferrer"
                  className="flex items-center justify-center gap-2 rounded-xl border border-emerald-500/30 bg-emerald-500/10 py-2.5 text-xs font-bold text-emerald-300 transition active:scale-[0.98] hover:bg-emerald-500/20"
                >
                  <MessageCircle className="h-4 w-4 text-emerald-400" aria-hidden />
                  <span>{isAr ? "تواصل واتساب" : "WhatsApp"}</span>
                </a>
              )}
              {settings.support_phone && (
                <a
                  href={`tel:${settings.support_phone}`}
                  className="flex items-center justify-center gap-2 rounded-xl border border-brand-500/30 bg-brand-500/10 py-2.5 text-xs font-bold text-brand-300 transition active:scale-[0.98] hover:bg-brand-500/20"
                >
                  <Phone className="h-4 w-4 text-brand-400" aria-hidden />
                  <span dir="ltr">{settings.support_phone}</span>
                </a>
              )}
            </div>
          )}

          {/* Mobile Accordions */}
          <div className="space-y-2.5">
            <details className="group overflow-hidden rounded-2xl border border-white/10 bg-navy-900/60 shadow-xs">
              <summary className="flex cursor-pointer list-none items-center justify-between px-4 py-3.5 text-xs font-bold text-white [&::-webkit-details-marker]:hidden">
                <span>{t("quickLinks")}</span>
                <ChevronDown
                  className="h-4 w-4 text-slate-400 transition-transform duration-200 group-open:rotate-180 group-open:text-brand-400"
                  aria-hidden
                />
              </summary>
              <ul className="space-y-1 border-t border-white/10 bg-navy-950/80 px-4 py-2.5 text-xs text-slate-300">
                {quickLinks.map((item) => (
                  <li key={item.href}>
                    <Link
                      href={item.href}
                      className="block rounded-lg py-1.5 font-medium transition hover:text-white"
                    >
                      {item.label}
                    </Link>
                  </li>
                ))}
              </ul>
            </details>

            <details className="group overflow-hidden rounded-2xl border border-white/10 bg-navy-900/60 shadow-xs">
              <summary className="flex cursor-pointer list-none items-center justify-between px-4 py-3.5 text-xs font-bold text-white [&::-webkit-details-marker]:hidden">
                <span>{t("storePolicies")}</span>
                <ChevronDown
                  className="h-4 w-4 text-slate-400 transition-transform duration-200 group-open:rotate-180 group-open:text-brand-400"
                  aria-hidden
                />
              </summary>
              <ul className="space-y-1 border-t border-white/10 bg-navy-950/80 px-4 py-2.5 text-xs text-slate-300">
                {policyLinks.map((item) => (
                  <li key={item.href}>
                    <Link
                      href={item.href}
                      className="block rounded-lg py-1.5 font-medium transition hover:text-white"
                    >
                      {item.label}
                    </Link>
                  </li>
                ))}
              </ul>
            </details>
          </div>

          {/* Mobile Address & Email */}
          <div className="space-y-2 rounded-2xl border border-white/10 bg-navy-900/60 p-3.5 text-xs text-slate-300">
            <div className="flex items-start gap-2.5">
              <MapPin className="mt-0.5 h-4 w-4 shrink-0 text-gold-400" aria-hidden />
              <span className="leading-5">{t("branchAddress")}</span>
            </div>
            {settings.support_email && (
              <a
                href={`mailto:${settings.support_email}`}
                className="flex items-center gap-2.5 text-slate-300 hover:text-white"
              >
                <Mail className="h-4 w-4 shrink-0 text-brand-400" aria-hidden />
                <span dir="ltr">{settings.support_email}</span>
              </a>
            )}
          </div>
        </div>

        {/* Desktop 12-Column Asymmetric Grid */}
        <div className="hidden gap-10 sm:grid sm:grid-cols-2 lg:grid-cols-12">
          {/* Brand Column (4 cols) */}
          <div className="lg:col-span-4">
            <div className="flex items-center gap-3.5">
              <div className="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl border border-white/15 bg-white/10 p-1.5 shadow-sm backdrop-blur-xs">
                <Image
                  src="/logo.png"
                  alt={tMeta("brand")}
                  width={48}
                  height={48}
                  className="h-full w-full object-contain"
                />
              </div>
              <div>
                <span className="block text-lg font-extrabold tracking-tight text-white">
                  {tMeta("brand")}
                </span>
                <span className="block text-[11px] font-bold tracking-widest text-brand-400 uppercase">
                  SAMA ALROWAD
                </span>
              </div>
            </div>

            <p className="mt-4 max-w-xs text-sm leading-6 text-slate-400">
              {isAr
                ? "المنظفات والبلاستيكيات والورقيات بجودة عالية وبسعر الجملة والتجزئة."
                : "High-quality detergents, plastics, and paper supplies at wholesale & retail prices."}
            </p>

            {/* Subtle Trust Pill */}
            <div className="mt-5 inline-flex items-center gap-2 rounded-full border border-white/10 bg-white/5 px-3.5 py-1.5 text-xs font-semibold text-slate-300 shadow-xs">
              <ShieldCheck className="h-4 w-4 text-emerald-400" aria-hidden />
              <span>{isAr ? "تسوق آمن وموثوق 100%" : "100% Secure Shopping"}</span>
            </div>
          </div>

          {/* Quick Links (2 cols) */}
          <div className="lg:col-span-2">
            <h3 className="mb-4 text-xs font-extrabold tracking-wider text-white uppercase">
              {t("quickLinks")}
            </h3>
            <ul className="space-y-2.5 text-sm text-slate-300">
              {quickLinks.map((item) => (
                <li key={item.href}>
                  <Link
                    href={item.href}
                    className="inline-flex items-center transition-colors duration-200 hover:text-white"
                  >
                    {item.label}
                  </Link>
                </li>
              ))}
            </ul>
          </div>

          {/* Store Policies (2 cols) */}
          <div className="lg:col-span-2">
            <h3 className="mb-4 text-xs font-extrabold tracking-wider text-white uppercase">
              {t("storePolicies")}
            </h3>
            <ul className="space-y-2.5 text-sm text-slate-300">
              {policyLinks.map((item) => (
                <li key={item.href}>
                  <Link
                    href={item.href}
                    className="inline-flex items-center transition-colors duration-200 hover:text-white"
                  >
                    {item.label}
                  </Link>
                </li>
              ))}
            </ul>
          </div>

          {/* Contact Card Column (4 cols) */}
          <div className="lg:col-span-4">
            <h3 className="mb-4 text-xs font-extrabold tracking-wider text-white uppercase">
              {t("contactUs")}
            </h3>
            <div className="rounded-2xl border border-white/10 bg-navy-900/60 p-4 shadow-sm backdrop-blur-xs">
              <ul className="space-y-3 text-sm text-slate-300">
                <li className="flex items-start gap-3">
                  <span className="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-gold-500/15 text-gold-400">
                    <MapPin className="h-4 w-4" aria-hidden />
                  </span>
                  <span className="pt-1 leading-5">{t("branchAddress")}</span>
                </li>

                {settings.support_phone && (
                  <li>
                    <a
                      href={`tel:${settings.support_phone}`}
                      className="group flex items-center gap-3 transition-colors hover:text-white"
                    >
                      <span className="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-brand-500/15 text-brand-400 transition-colors group-hover:bg-brand-600 group-hover:text-white">
                        <Phone className="h-4 w-4" aria-hidden />
                      </span>
                      <span dir="ltr" className="font-medium">
                        {settings.support_phone}
                      </span>
                    </a>
                  </li>
                )}

                {settings.whatsapp_phone && (
                  <li>
                    <a
                      href={`https://wa.me/${whatsappClean}`}
                      target="_blank"
                      rel="noopener noreferrer"
                      className="group flex items-center gap-3 transition-colors hover:text-white"
                    >
                      <span className="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-emerald-500/15 text-emerald-400 transition-colors group-hover:bg-emerald-600 group-hover:text-white">
                        <MessageCircle className="h-4 w-4" aria-hidden />
                      </span>
                      <span dir="ltr" className="font-medium">
                        {settings.whatsapp_phone}
                      </span>
                    </a>
                  </li>
                )}

                {settings.support_email && (
                  <li>
                    <a
                      href={`mailto:${settings.support_email}`}
                      className="group flex items-center gap-3 transition-colors hover:text-white"
                    >
                      <span className="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-brand-500/15 text-brand-400 transition-colors group-hover:bg-brand-600 group-hover:text-white">
                        <Mail className="h-4 w-4" aria-hidden />
                      </span>
                      <span dir="ltr" className="truncate font-medium">
                        {settings.support_email}
                      </span>
                    </a>
                  </li>
                )}
              </ul>
            </div>
          </div>
        </div>

        {/* Bottom Copyright + Payment Badges */}
        <div className="mt-8 flex flex-col-reverse items-center justify-between gap-4 border-t border-white/10 pt-6 sm:mt-12 sm:flex-row">
          <p className="text-center text-xs text-slate-400 sm:text-start">
            © {year} <span className="font-semibold text-white">{tMeta("brand")}</span>.{" "}
            {t("rights")}
          </p>

          <div className="flex flex-wrap items-center justify-center gap-2">
            {PAYMENT_METHODS.map(({ name, src, alt }) => (
              <div
                key={name}
                className="flex h-8 items-center justify-center rounded-lg border border-white/20 bg-white px-2.5 shadow-sm"
                title={name}
              >
                <Image
                  src={src}
                  alt={alt}
                  width={42}
                  height={24}
                  className="h-4 w-auto object-contain"
                />
              </div>
            ))}
          </div>
        </div>
      </div>
    </footer>
  );
}