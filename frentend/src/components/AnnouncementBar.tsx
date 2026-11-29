export default function AnnouncementBar({ text }: { text: string }) {
  if (!text) return null;
  return (
    <div className="border-b border-brand-100 bg-brand-50/70 py-1.5 text-center text-[11px] font-semibold text-brand-800 sm:text-xs">
      <p className="mx-auto max-w-7xl truncate px-4">
        توصيل مجاني للطلبات فوق 150 ر.س
      </p>
    </div>
  );
}
