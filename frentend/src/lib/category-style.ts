import type { LucideIcon } from "lucide-react";
import {
  Boxes,
  Brush,
  CupSoda,
  Droplets,
  Package,
  ScrollText,
  ShieldCheck,
  ShoppingBag,
  Sparkles,
  SprayCan,
  Trash2,
  UtensilsCrossed,
} from "lucide-react";

const PALETTE = [
  { bg: "bg-brand-100", fg: "text-brand-700" },
  { bg: "bg-emerald-100", fg: "text-emerald-700" },
  { bg: "bg-sky-100", fg: "text-sky-700" },
  { bg: "bg-teal-100", fg: "text-teal-700" },
  { bg: "bg-cyan-100", fg: "text-cyan-700" },
  { bg: "bg-indigo-100", fg: "text-indigo-700" },
  { bg: "bg-lime-100", fg: "text-lime-700" },
  { bg: "bg-blue-100", fg: "text-blue-700" },
];

const KEYWORD_ICONS: [RegExp, LucideIcon][] = [
  [/مطهر|أرضيات|تعقيم|disinfectant|floor/i, ShieldCheck],
  [/زجاج|أسطح|بخاخ|spray|glass|surface/i, SprayCan],
  [/منظف|مبيض|detergent|bleach/i, Sparkles],
  [/غسيل|ملابس|صحون|أطباق|laundry|dish|softener/i, Droplets],
  [/بلاستيك|علب|حفظ|plastic|container/i, Package],
  [/أكواب|كوب|cup/i, CupSoda],
  [/صحون|ملاعق|شوك|مائدة|plate|cutlery/i, UtensilsCrossed],
  [/ورق|مناديل|رول|paper|tissue|towel/i, ScrollText],
  [/نفايات|أكياس|سفرة|قصدير|تغليف|trash|bag|foil|wrap/i, Trash2],
  [/أدوات|ممسح|قفاز|مكنس|tool|mop|glove/i, Brush],
  [/جملة|بكج|بوكس|توفير|كرتون|wholesale|bundle|box/i, Boxes],
];

export function categoryStyle(name: string, index: number) {
  const palette = PALETTE[index % PALETTE.length];
  const match = KEYWORD_ICONS.find(([re]) => re.test(name));
  return { ...palette, Icon: match ? match[1] : ShoppingBag };
}
