"use client";

import dynamic from "next/dynamic";
import { useEffect, useState } from "react";
import { ChevronDown, MapPin } from "lucide-react";
import { useLocale } from "next-intl";
import type { LocationPickResult } from "./LocationPickerModal";
import type { DeliveryZone } from "@/lib/types";

const LocationPickerModal = dynamic(() => import("./LocationPickerModal"), {
  ssr: false,
});

const STORAGE_KEY = "storeseco_location_v1";

// Default Taif coordinates when no location is saved yet
const DEFAULT_TAIF_LAT = 21.2703;
const DEFAULT_TAIF_LNG = 40.4158;

// Arabic/English Saudi city lookup pairs so saved localStorage cities switch cleanly across locales
const CITY_PAIRS: [string, string][] = [
  ["الطائف", "Taif"],
  ["الطايف", "Taif"],
  ["الرياض", "Riyadh"],
  ["جدة", "Jeddah"],
  ["مكة المكرمة", "Makkah"],
  ["مكة", "Makkah"],
  ["المدينة المنورة", "Madinah"],
  ["المدينة", "Madinah"],
  ["الدمام", "Dammam"],
  ["الخبر", "Khobar"],
  ["الظهران", "Dhahran"],
  ["تبوك", "Tabuk"],
  ["بريدة", "Buraydah"],
  ["أبها", "Abha"],
  ["حائل", "Hail"],
  ["جازان", "Jazan"],
  ["نجران", "Najran"],
  ["الخرج", "Al Kharj"],
  ["الدرعية", "Diriyah"],
];

const CITY_TO_EN = new Map<string, string>(CITY_PAIRS);
const CITY_TO_AR = new Map<string, string>();
for (const [ar, en] of CITY_PAIRS) {
  const key = en.toLowerCase();
  if (!CITY_TO_AR.has(key)) CITY_TO_AR.set(key, ar);
}

/** Translates stored Saudi city names across site locales while preserving the original string if unrecognized. */
function localizeCity(city: string, locale: string): string {
  const cleaned = city
    .trim()
    .replace(/\s+/g, " ")
    .replace(/^(منطقة|محافظة|مدينة)\s+/, "");
  if (locale === "en") {
    return CITY_TO_EN.get(cleaned) ?? city;
  }
  return CITY_TO_AR.get(cleaned.toLowerCase()) ?? city;
}

export default function LocationButton({
  deliveryZones,
}: {
  deliveryZones: DeliveryZone[];
}) {
  const locale = useLocale();
  const isAr = locale === "ar";
  const defaultCity = isAr ? "الطائف" : "Taif";

  const [location, setLocation] = useState<LocationPickResult | null>(null);
  const [showPicker, setShowPicker] = useState(false);

  useEffect(() => {
    try {
      const raw = localStorage.getItem(STORAGE_KEY);
      if (raw) setLocation(JSON.parse(raw));
    } catch {
      // corrupted/blocked storage — falls back to Taif
    }
  }, []);

  function confirm(result: LocationPickResult) {
    setLocation(result);
    setShowPicker(false);
    try {
      localStorage.setItem(STORAGE_KEY, JSON.stringify(result));
    } catch {
      // storage full/blocked — selection just won't persist across reloads
    }
  }

  return (
    <>
      <button
        type="button"
        onClick={() => setShowPicker(true)}
        className="group flex h-10 shrink-0 items-center gap-1.5 rounded-xl border border-slate-200/90 bg-slate-50/80 px-3 text-xs font-bold text-slate-700 transition-all duration-200 hover:border-brand-600/40 hover:bg-white hover:text-slate-900 hover:shadow-xs active:scale-95"
      >
        <MapPin
          className="h-3.5 w-3.5 shrink-0 text-gold-600 transition-transform group-hover:scale-110"
          aria-hidden
        />
        <span className="max-w-[76px] truncate sm:max-w-none">
          {location?.city ? localizeCity(location.city, locale) : defaultCity}
        </span>
        <ChevronDown
          className="h-3.5 w-3.5 shrink-0 text-slate-400 transition-colors group-hover:text-brand-600"
          aria-hidden
        />
      </button>

      {showPicker && (
        <LocationPickerModal
          initialLat={location?.lat ?? DEFAULT_TAIF_LAT}
          initialLng={location?.lng ?? DEFAULT_TAIF_LNG}
          initialLocationType={location?.locationType}
          deliveryZones={deliveryZones}
          onConfirm={confirm}
          onClose={() => setShowPicker(false)}
        />
      )}
    </>
  );
}