"use client";

import { useEffect, useMemo, useRef, useState } from "react";
import { createPortal } from "react-dom";
import { useLocale, useTranslations } from "next-intl";
import {
  ArrowUpLeft,
  ArrowUpRight,
  Clock,
  Loader2,
  Search,
  Sparkles,
  X,
} from "lucide-react";
import { useRouter } from "@/i18n/navigation";
import { localizedPath } from "@/lib/i18n-helpers";

const RECENT_SEARCHES_KEY = "storeseco_recent_searches_v1";

function loadRecentSearches(): string[] {
  if (typeof window === "undefined") return [];
  try {
    const raw = localStorage.getItem(RECENT_SEARCHES_KEY);
    const parsed = raw ? JSON.parse(raw) : [];
    return Array.isArray(parsed)
      ? parsed.filter((s): s is string => typeof s === "string")
      : [];
  } catch {
    return [];
  }
}

function saveRecentSearch(term: string) {
  if (typeof window === "undefined") return;
  const clean = term.trim();
  if (!clean) return;
  try {
    const next = [
      clean,
      ...loadRecentSearches().filter((s) => s !== clean),
    ].slice(0, 6);
    localStorage.setItem(RECENT_SEARCHES_KEY, JSON.stringify(next));
  } catch {
    // ignore
  }
}

export default function SearchBar({
  keywords = [],
  mobileFullWidth = false,
}: {
  keywords?: string[];
  mobileFullWidth?: boolean;
}) {
  const locale = useLocale();
  const isAr = locale === "ar";
  const router = useRouter();
  const t = useTranslations("nav");
  const tCommon = useTranslations("common");

  const [open, setOpen] = useState(false);
  const [query, setQuery] = useState("");
  const [recent, setRecent] = useState<string[]>([]);
  const [liveKeywords, setLiveKeywords] = useState<string[]>([]);
  const [isLoading, setIsLoading] = useState(false);
  const inputRef = useRef<HTMLInputElement>(null);

  useEffect(() => {
    setRecent(loadRecentSearches());
  }, []);

  // Global Cmd/Ctrl + K shortcut
  useEffect(() => {
    const onGlobalKey = (e: KeyboardEvent) => {
      if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === "k") {
        e.preventDefault();
        setOpen((prev) => !prev);
      }
    };
    document.addEventListener("keydown", onGlobalKey);
    return () => document.removeEventListener("keydown", onGlobalKey);
  }, []);

  useEffect(() => {
    if (!open) return;
    const prev = document.body.style.overflow;
    document.body.style.overflow = "hidden";
    const tId = setTimeout(() => inputRef.current?.focus(), 60);
    const onKey = (e: KeyboardEvent) => {
      if (e.key === "Escape") setOpen(false);
    };
    document.addEventListener("keydown", onKey);
    return () => {
      clearTimeout(tId);
      document.body.style.overflow = prev;
      document.removeEventListener("keydown", onKey);
    };
  }, [open]);

  useEffect(() => {
    const trimmed = query.trim();
    if (trimmed.length < 2) {
      setLiveKeywords([]);
      setIsLoading(false);
      return;
    }

    const controller = new AbortController();
    setIsLoading(true);

    const timer = setTimeout(async () => {
      try {
        const res = await fetch(
          `/api/products?search=${encodeURIComponent(trimmed)}&per_page=8`,
          { signal: controller.signal },
        );
        if (res.ok) {
          const data: Array<{ name: string; name_en?: string | null }> =
            await res.json();
          if (Array.isArray(data)) {
            const names = data
              .map((p) => (locale === "en" && p.name_en ? p.name_en : p.name))
              .filter(Boolean);
            setLiveKeywords(Array.from(new Set(names)).slice(0, 8));
          }
        }
      } catch {
        // ignore abort/network errors
      } finally {
        if (!controller.signal.aborted) setIsLoading(false);
      }
    }, 180);

    return () => {
      clearTimeout(timer);
      controller.abort();
    };
  }, [query, locale]);

  const combinedChips = useMemo(() => {
    const q = query.trim().toLowerCase();
    const filteredStatic = q
      ? keywords.filter((k) => k.toLowerCase().includes(q)).slice(0, 8)
      : keywords.slice(0, 10);
    return Array.from(new Set([...liveKeywords, ...filteredStatic])).slice(
      0,
      10,
    );
  }, [liveKeywords, keywords, query]);

  function runSearch(term: string) {
    const clean = term.trim();
    if (!clean) return;
    saveRecentSearch(clean);
    setRecent(loadRecentSearches());
    setQuery(clean);
    setOpen(false);
    router.push(`/browse?search=${encodeURIComponent(clean)}`);
  } return (<> {mobileFullWidth ? (<button type="button" onClick={() => setOpen(true)} className="group flex h-11 w-full items-center gap-2.5 rounded-xl border border-slate-200/90 bg-slate-50/90 px-3.5 text-start text-[13px] font-medium text-slate-500 shadow-2xs transition-all hover:border-brand-600/30 hover:bg-white active:scale-[0.99]" > <span className="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-brand-600/10 text-brand-600"> <Search className="h-3.5 w-3.5" aria-hidden /> </span> <span className="truncate"> {isAr ? "ابحث عن منظفات، علب بلاستيك، مناديل..." : "Search detergents, plastics, tissues..."} </span> </button>) : (<button type="button" onClick={() => setOpen(true)} aria-label={t("searchPlaceholder")} className="group flex h-10 items-center gap-2.5 rounded-xl border border-slate-200/90 bg-slate-50/80 px-3 text-xs font-medium text-slate-500 transition-all duration-200 hover:border-brand-600/40 hover:bg-white hover:text-slate-900 hover:shadow-xs sm:px-3.5" > <Search className="h-4 w-4 text-slate-600 transition-colors group-hover:text-brand-600" aria-hidden /> <span className="hidden max-w-[140px] truncate lg:inline"> {isAr ? "ابحث في المنتجات..." : "Search products..."} </span> <kbd dir="ltr" className="hidden rounded-md border border-slate-200 bg-white px-1.5 py-0.5 text-[10px] font-semibold text-slate-400 shadow-2xs xl:inline-block" > ⌘K </kbd> </button>)}  {/* Fullscreen Mobile Sheet / Desktop Spotlight Modal */} {open && typeof document !== "undefined" && createPortal(<div className="fixed inset-0 z-50 flex flex-col items-center sm:px-4 sm:pt-20"> {/* Backdrop */} <div className="fixed inset-0 bg-slate-950/55 backdrop-blur-md transition-opacity" onClick={() => setOpen(false)} aria-hidden />  {/* Modal Container */} <div className="tile-slide-in relative z-10 flex h-full w-full flex-col overflow-hidden bg-slate-50 sm:h-auto sm:max-w-2xl sm:rounded-3xl sm:border sm:border-slate-200/80 sm:shadow-[0_30px_80px_-15px_rgba(15,23,42,0.4)]"> {/* Brand Top Accent */} <div className="h-1 w-full bg-gradient-to-r from-brand-600 via-gold-600 to-brand-600" />  {/* Search Input Bar */} <form action={localizedPath("/browse", locale)} method="get" onSubmit={(e) => { const clean = query.trim(); if (!clean) return; e.preventDefault(); runSearch(clean); }} className="relative flex items-center gap-2 border-b border-slate-200/80 bg-white px-4 py-3.5 sm:px-5 sm:py-4" > <div className="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-brand-600/10 text-brand-600"> {isLoading ? (<Loader2 className="h-4.5 w-4.5 animate-spin" aria-hidden />) : (<Search className="h-4.5 w-4.5" aria-hidden />)} </div>  <input ref={inputRef} type="search" name="search" value={query} onChange={(e) => setQuery(e.target.value)} placeholder={t("searchPlaceholder")} autoComplete="off" className="w-full bg-transparent px-1.5 text-base font-medium text-slate-900 placeholder:text-slate-400 outline-none sm:text-[17px]" />  {query && (<button type="button" onClick={() => { setQuery(""); setLiveKeywords([]); inputRef.current?.focus(); }} aria-label={isAr ? "مسح البحث" : "Clear search"} className="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700" > <X className="h-4 w-4" aria-hidden /> </button>)}  <button type="button" onClick={() => setOpen(false)} aria-label={tCommon("close")} className="shrink-0 rounded-xl border border-slate-200/80 bg-slate-50 px-3 py-1.5 text-xs font-bold text-slate-600 transition hover:border-slate-300 hover:bg-slate-900 hover:text-white" > {tCommon("close")} </button> </form>  {/* Results & Suggestions Body */} <div className="flex-1 space-y-6 overflow-y-auto p-4 sm:max-h-[60vh] sm:p-6"> {/* Direct Search CTA when typing */} {query.trim().length > 0 && (<button type="button" onClick={() => runSearch(query)} className="flex w-full items-center justify-between rounded-2xl border border-brand-600/25 bg-brand-600/5 px-4 py-3 text-start transition hover:border-brand-600/50 hover:bg-brand-600/10" > <span className="flex items-center gap-2.5 truncate text-sm font-bold text-slate-900"> <Search className="h-4 w-4 shrink-0 text-brand-600" aria-hidden /> <span className="truncate"> {isAr ? `البحث عن "${query.trim()}"` : `Search for "${query.trim()}"`}
  </span>
  </span>
    <span className="shrink-0 rounded-lg bg-brand-600 px-2.5 py-1 text-[11px] font-bold text-white">
      {isAr ? "بحث" : "Search"}
    </span>
  </button>
  )}

    {/* Recent Searches */}
    {query.trim() === "" && recent.length > 0 && (
      <div>
        <div className="mb-3 flex items-center justify-between">
          <span className="flex items-center gap-1.5 text-xs font-extrabold tracking-wider text-slate-500 uppercase">
            <Clock className="h-3.5 w-3.5 text-slate-400" aria-hidden />
            {t("recentSearches")}
          </span>
          <button
            type="button"
            onClick={() => {
              localStorage.removeItem(RECENT_SEARCHES_KEY);
              setRecent([]);
            }}
            className="text-xs font-semibold text-slate-400 transition hover:text-rose-600"
          >
            {t("clearRecent")}
          </button>
        </div>
        <div className="flex flex-wrap gap-2">
          {recent.map((term) => (
            <button
              key={term}
              type="button"
              onClick={() => runSearch(term)}
              className="rounded-xl border border-slate-200/90 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 shadow-2xs transition hover:border-brand-600 hover:bg-brand-600 hover:text-white active:scale-95"
            >
              {term}
            </button>
          ))}
        </div>
      </div>
    )}

    {/* Suggested / Live Keywords */}
    {combinedChips.length > 0 && (
      <div>
        <span className="mb-3 flex items-center gap-1.5 text-xs font-extrabold tracking-wider text-gold-600 uppercase">
          <Sparkles className="h-3.5 w-3.5" aria-hidden />
          {query.trim().length >= 2
            ? isAr
              ? "نتائج مقترحة"
              : "Suggested Results"
            : t("quickKeywords")}
        </span>
        <div className="grid grid-cols-1 gap-2 sm:grid-cols-2">
          {combinedChips.map((kw) => (
            <button
              key={kw}
              type="button"
              onClick={() => runSearch(kw)}
              className="group flex items-center justify-between rounded-2xl border border-slate-200/80 bg-white px-4 py-3 text-start text-sm font-semibold text-slate-800 shadow-2xs transition-all hover:border-brand-600/40 hover:bg-brand-600/[0.03] hover:text-brand-600 active:scale-[0.99]"
            >
              <span className="truncate">{kw}</span>
              {isAr ? (
                <ArrowUpLeft className="h-4 w-4 shrink-0 text-slate-300 transition-transform group-hover:-translate-x-0.5 group-hover:-translate-y-0.5 group-hover:text-brand-600" />
              ) : (
                <ArrowUpRight className="h-4 w-4 shrink-0 text-slate-300 transition-transform group-hover:translate-x-0.5 group-hover:-translate-y-0.5 group-hover:text-brand-600" />
              )}
            </button>
          ))}
        </div>
      </div>
    )}
  </div>
  </div>
  </div>,
    document.body,
  )}
  </>
  );
}