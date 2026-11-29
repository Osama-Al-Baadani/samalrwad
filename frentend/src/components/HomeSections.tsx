import type { HomeSection, Product } from "@/lib/types";
import InteractiveCollectionTabs from "./InteractiveCollectionTabs";

export interface HomeSectionWithProducts {
  section: HomeSection;
  products: Product[];
}

export default async function HomeSections({ sections }: { sections: HomeSectionWithProducts[] }) {
  const visible = sections.filter((s) => s.products.length > 0);
  if (visible.length === 0) return null;

  return <InteractiveCollectionTabs sections={visible} />;
}
