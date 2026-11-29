import { NextRequest, NextResponse } from "next/server";

// Forward-geocodes a free-text search query (place/street/neighbourhood name)
// into candidate locations, proxied server-side for the same reason as
// /api/geocode/reverse — Nominatim requires a real User-Agent.
export async function GET(req: NextRequest) {
  const q = req.nextUrl.searchParams.get("q");
  if (!q || q.trim().length < 2) {
    return NextResponse.json([]);
  }

  try {
    // Prioritize Taif and Saudi locations
    const taifViewbox = "40.10,21.65,40.75,21.00";
    const res = await fetch(
      `https://nominatim.openstreetmap.org/search?format=json&q=${encodeURIComponent(q)}&accept-language=ar&limit=5&countrycodes=sa&viewbox=${taifViewbox}`,
      { headers: { "User-Agent": "SamaAlrowadWeb/1.0 (info@samaalrwad.com)" } },
    );
    const list = (await res.json()) as Array<{ lat: string; lon: string; display_name: string }>;
    return NextResponse.json(
      list.map((item) => ({ lat: item.lat, lon: item.lon, display_name: item.display_name })),
    );
  } catch {
    return NextResponse.json([]);
  }
}
