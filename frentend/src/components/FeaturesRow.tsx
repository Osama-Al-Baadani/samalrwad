import { BadgePercent, Boxes, HeartHandshake, Lock, RotateCcw, ShieldCheck, Sparkles, Truck } from "lucide-react";
import { getLocale, getTranslations } from "next-intl/server";

const FALLBACK_ICONS = [Boxes, Sparkles, Truck, ShieldCheck];

const BADGE_TRANSLATIONS_EN: [RegExp, string][] = [
  [/جملة|أسعار/i, "Direct Atelier Value"],
  [/تشكيلة|منظفات|بلاستيك/i, "Curated Care & Living Range"],
  [/توصيل|شحن/i, "White-Glove Fast Delivery"],
  [/جودة|معتمدة|أصلي/i, "100% Certified Quality"],
  [/دفع\s*آمن|دفع/i, "Encrypted Seamless Payment"],
  [/إرجاع|استرجاع|استبدال/i, "Effortless Returns"],
  [/خدمة\s*عملاء|دعم/i, "Dedicated Concierge Support"],
];

function translateBadgeToEn(label: string, fallback: string): string {
  if (!/[\u0600-\u06FF]/.test(label)) return label;
  for (const [pattern, translation] of BADGE_TRANSLATIONS_EN) {
    if (pattern.test(label)) return translation;
  }
  return fallback;
}

function iconForBadge(label: string, index: number) {
  if (/جملة|كرتون|bulk|wholesale/i.test(label)) return Boxes;
  if (/توصيل|شحن|delivery|shipping/i.test(label)) return Truck;
  if (/دفع|آمن|secure|payment/i.test(label)) return Lock;
  if (/إرجاع|استرجاع|استبدال|return/i.test(label)) return RotateCcw;
  if (/جودة|أصلي|معتمدة|quality|authentic/i.test(label)) return ShieldCheck;
  if (/منظفات|بلاستيك|تشكيلة/i.test(label)) return Sparkles;
  if (/عروض|تخفيض|خصم|deal|discount|offer/i.test(label)) return BadgePercent;
  if (/خدمة|عملاء|دعم|support|service/i.test(label)) return HeartHandshake;
  return FALLBACK_ICONS[index % FALLBACK_ICONS.length];
}

export default async function FeaturesRow({ badges }: { badges: string[] }) {
  const [t, locale] = await Promise.all([getTranslations("home"), getLocale()]);

  const defaultBadges = [t("feature1"), t("feature2"), t("feature3"), t("feature4")];
  const rawLabels = badges.length === 4 ? badges : defaultBadges;
  const labels =
    locale === "en" ? rawLabels.map((label, i) => translateBadgeToEn(label, defaultBadges[i])) : rawLabels;

  return (
    <section className="border-y border-navy-900/[0.06] bg-white py-8 sm:py-16">
      <div className="mx-auto max-w-7xl px-3.5 sm:px-6 lg:px-8">
        <div className="grid grid-cols-2 gap-3.5 sm:gap-8 lg:grid-cols-4 lg:divide-x lg:divide-navy-900/[0.07] rtl:lg:divide-x-reverse">
          {labels.map((label, i) => {
            const Icon = iconForBadge(rawLabels[i], i);
            return (
              <div
                key={i}
                className="flex flex-col items-center gap-2.5 rounded-2xl border border-navy-900/[0.05] bg-[#FAF9F6] p-4 text-center sm:rounded-none sm:border-0 sm:bg-transparent sm:px-4 sm:py-0 sm:gap-3.5"
              >
                <span className="flex h-10 w-10 items-center justify-center rounded-full bg-white text-navy-900 ring-1 ring-navy-900/8 sm:h-12 sm:w-12 sm:bg-[#FAF9F6]">
                  <Icon className="h-4.5 w-4.5 text-gold-600 sm:h-5 sm:w-5" aria-hidden />
                </span>
                <span className="text-xs font-bold leading-snug text-navy-950 sm:text-sm sm:leading-relaxed">{label}</span>
              </div>
            );
          })}
        </div>
      </div>
    </section>
  );
}
