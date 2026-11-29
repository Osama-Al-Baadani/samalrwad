import { useLocale, useTranslations } from "next-intl";
import { Link } from "@/i18n/navigation";
import { ArrowLeft, ArrowRight } from "lucide-react";

export default function PromoBanner() {
  const t = useTranslations("promo");
  const locale = useLocale();
  const isAr = locale === "ar";

  return (
    <section className="py-8 sm:py-12">
      <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div className="flex flex-col items-center justify-between gap-6 rounded-3xl bg-gradient-to-l from-slate-900 via-brand-800 to-slate-900 px-6 py-8 text-center text-white sm:flex-row sm:px-12 sm:py-10 sm:text-start">
          <div>
            <h2 className="text-xl font-extrabold text-white sm:text-2xl">
              {isAr ? "طلبات الجملة وتوريد المطاعم والشركات" : "Wholesale & Commercial Supply"}
            </h2>
            <p className="mt-1.5 text-xs text-slate-200 sm:text-sm">
              {isAr
                ? "أسعار خاصة للكميات والكراتين مع توصيل سريع ومباشر."
                : "Special carton pricing with fast direct delivery."}
            </p>
          </div>

          <Link
            href="/contact"
            className="inline-flex shrink-0 items-center gap-2 rounded-2xl bg-white px-6 py-3 text-xs font-extrabold text-slate-900 transition hover:bg-slate-100 sm:text-sm"
          >
            <span>{t("bannerCta")}</span>
            {isAr ? <ArrowLeft className="h-4 w-4" /> : <ArrowRight className="h-4 w-4" />}
          </Link>
        </div>
      </div>
    </section>
  );
}
