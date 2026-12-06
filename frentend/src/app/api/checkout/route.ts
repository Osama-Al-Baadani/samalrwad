import { NextRequest, NextResponse } from "next/server";
import { backendFetch, bearerFrom, BackendError } from "@/lib/backend";

export async function POST(req: NextRequest) {
  const { locale, ...orderBody } = await req.json();
  const isEn = locale === "en" || /\/en(\/|\?|$)/.test(req.headers.get("referer") ?? "");
  const prefix = isEn ? "/en" : "";
  const origin = process.env.SITE_URL ?? req.nextUrl.origin;

  try {
    const data = await backendFetch<
      | { order_id: number; access_key: string; client_secret: string; public_key: string; amount: number }
      | { order_id: number; access_key: string; payment_method: "cod" | "wallet"; status?: string }
    >("paymob-orders/create", {
      method: "POST",
      bearerToken: bearerFrom(req),
      body: { ...orderBody, return_url_base: `${origin}${prefix}/order-confirmation` },
    });
    return NextResponse.json(data);
  } catch (e) {
    if (e instanceof BackendError) {
      return NextResponse.json(e.body ?? { message: e.message }, { status: e.status });
    }
    return NextResponse.json(
      { message: isEn ? "Could not create the order" : "تعذّر إنشاء الطلب" },
      { status: 500 },
    );
  }
}
