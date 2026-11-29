"use client";

import { useSearchParams } from "next/navigation";
import { useTranslations } from "next-intl";
import { useRouter } from "@/i18n/navigation";

const SORT_VALUES = ["popularity-desc", "date-desc", "price-asc", "price-desc"] as const;

export default function SortSelect({
  current,
  onSortChange,
}: {
  current: string;
  onSortChange?: (value: string) => void;
}) {
  const t = useTranslations("browse");
  const router = useRouter();
  const searchParams = useSearchParams();

  function handleChange(value: string) {
    if (onSortChange) {
      onSortChange(value);
      return;
    }
    const params = new URLSearchParams(searchParams.toString());
    if (value === "popularity-desc") {
      params.delete("sort");
    } else {
      params.set("sort", value);
    }
    params.delete("page");
    const qs = params.toString();
    router.push(qs ? `/browse?${qs}` : "/browse");
  }

  return (
    <label className="flex w-full items-center gap-2 text-sm sm:w-auto sm:shrink-0">
      <span className="hidden font-semibold text-navy-500 sm:inline">{t("sortBy")}</span>
      <select
        value={current}
        onChange={(e) => handleChange(e.target.value)}
        className="h-10 w-full rounded-full border border-navy-900/12 bg-white px-3.5 text-xs font-bold text-navy-950 outline-none focus:border-navy-950 sm:w-auto sm:text-sm"
      >
        {SORT_VALUES.map((val) => (
          <option key={val} value={val}>
            {t(`sort.${val}`)}
          </option>
        ))}
      </select>
    </label>
  );
}
