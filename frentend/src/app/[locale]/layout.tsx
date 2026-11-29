import type { Metadata } from "next";
import { Alexandria, Cairo } from "next/font/google";
import { NextIntlClientProvider, hasLocale } from "next-intl";
import { getMessages, getTranslations, setRequestLocale } from "next-intl/server"; // Load locale messages explicitly
import { notFound } from "next/navigation";
import { routing } from "@/i18n/routing";
import { AuthProvider } from "@/lib/auth-context";
import { getStorefrontInit } from "@/lib/api";
import { CartProvider } from "@/lib/cart-context";
import AiAdvisorChat from "@/components/AiAdvisorChat";
import CartDrawer from "@/components/CartDrawer";
import ErrorLogger from "@/components/ErrorLogger";
import StorefrontLiveSync from "@/components/StorefrontLiveSync";
import { FavoritesProvider } from "@/lib/favorites-context";
import { ToastProvider } from "@/lib/toast-context";
import { safeJsonLd } from "@/lib/format";
import { isIndexable } from "@/lib/seo";
import { gtmScript, GtmNoscript } from "@/components/GoogleTagManager";
import { QuickViewProvider } from "@/lib/quickview-context";
import QuickViewModal from "@/components/QuickViewModal";
import "../globals.css";

const alexandria = Alexandria({
  variable: "--font-alexandria",
  subsets: ["arabic", "latin"],
  weight: ["300", "400", "500", "600", "700", "800", "900"],
});

const cairo = Cairo({
  variable: "--font-cairo",
  subsets: ["arabic", "latin"],
  weight: ["400", "500", "600", "700", "800", "900"],
});

const siteUrl = process.env.SITE_URL ?? "http://localhost:3000";

export function generateStaticParams() {
  return routing.locales.map((locale) => ({ locale }));
}

export async function generateMetadata({
  params,
}: {
  params: Promise<{ locale: string }>;
}): Promise<Metadata> {
  const { locale } = await params;
  const t = await getTranslations({ locale, namespace: "meta" });
  const indexable = await isIndexable();

  const defaultKeywords =
    locale === "ar"
      ? [
          "سماء الرواد للتجارة",
          "متجر سماء الرواد",
          "منظفات بالجملة",
          "بلاستيكيات وورقيات",
          "مطهرات أرضيات",
          "علب بلاستيك مايكروويف",
          "مناديل وأكياس نفايات",
          "توصيل سريع الرياض",
        ]
      : [
          "Sama Alrowad Trading",
          "SMR store Saudi Arabia",
          "wholesale detergents Riyadh",
          "disposable plastics and containers",
          "paper tissues and trash bags",
          "fast delivery Saudi Arabia",
        ];

  return {
    metadataBase: new URL(siteUrl),
    title: {
      default: t("defaultTitle"),
      template: `%s | ${t("brand")}`,
    },
    description: t("description"),
    keywords: defaultKeywords,
    // Belt-and-suspenders alongside robots.ts — this repeats site-wide
    // whatever robots.ts already tells crawlers, so a page-level metadata
    // override can't accidentally re-enable indexing outside production.
    robots: {
      index: indexable,
      follow: indexable,
      googleBot: {
        index: indexable,
        follow: indexable,
        "max-image-preview": "large",
        "max-snippet": -1,
      },
    },
    openGraph: {
      siteName: t("brand"),
      description: t("description"),
      locale: locale === "ar" ? "ar_SA" : "en_US",
      type: "website",
      images: [{ url: "/logo.png" }],
    },
    twitter: {
      card: "summary_large_image",
      title: t("defaultTitle"),
      description: t("description"),
    },
  };
}

export default async function LocaleLayout({
  children,
  params,
}: {
  children: React.ReactNode;
  params: Promise<{ locale: string }>;
}) {
  const { locale } = await params;
  if (!hasLocale(routing.locales, locale)) notFound();

  // Renders (and any client component below can read messages) in this
  // locale even though the page itself may be statically cached across
  // requests — without this a request for /en could render with Arabic
  // strings if an /ar render happened to be cached first.
  setRequestLocale(locale);
  const [messages, init] = await Promise.all([
    getMessages({ locale }),
    getStorefrontInit(),
  ]);

  const dir = locale === "ar" ? "rtl" : "ltr";
  const brand = locale === "ar" ? "سماء الرواد للتجارة" : "Sama Alrowad Trading";

  const organizationSchema = {
    "@context": "https://schema.org",
    "@type": "Organization",
    name: brand,
    url: siteUrl,
    logo: `${siteUrl}/logo.png`,
  };

  const websiteSchema = {
    "@context": "https://schema.org",
    "@type": "WebSite",
    name: brand,
    url: siteUrl,
    potentialAction: {
      "@type": "SearchAction",
      target: `${siteUrl}/browse?search={search_term_string}`,
      "query-input": "required name=search_term_string",
    },
  };

  return (
    <html lang={locale} dir={dir} className={`${alexandria.variable} ${cairo.variable} h-full antialiased`}>
      <body className="min-h-full flex flex-col bg-background text-navy-900 selection:bg-navy-900 selection:text-white">
        {process.env.NEXT_PUBLIC_GTM_CONTAINER_ID && (
          <>
            <script
              id="gtm-script"
              dangerouslySetInnerHTML={{ __html: gtmScript(process.env.NEXT_PUBLIC_GTM_CONTAINER_ID) }}
            />
            <GtmNoscript containerId={process.env.NEXT_PUBLIC_GTM_CONTAINER_ID} />
          </>
        )}
        <script
          type="application/ld+json"
          dangerouslySetInnerHTML={{ __html: safeJsonLd(organizationSchema) }}
        />
        <script
          type="application/ld+json"
          dangerouslySetInnerHTML={{ __html: safeJsonLd(websiteSchema) }}
        />
        <ErrorLogger />
        <StorefrontLiveSync initialVersion={init?.version} />
        {/* Pass locale and messages explicitly so client components always match the active route locale */}
        <NextIntlClientProvider locale={locale} messages={messages}>
          <ToastProvider>
            <AuthProvider>
              <CartProvider>
                <FavoritesProvider>
                  <QuickViewProvider>
                    {children}
                    <CartDrawer />
                    <QuickViewModal />
                    <AiAdvisorChat />
                  </QuickViewProvider>
                </FavoritesProvider>
              </CartProvider>
            </AuthProvider>
          </ToastProvider>
        </NextIntlClientProvider>
      </body>
    </html>
  );
}