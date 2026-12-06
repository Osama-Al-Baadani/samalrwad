<?php

namespace App\Http\Controllers\Api\Concerns;

use App\Models\Customer;
use App\Models\CustomerAuthToken;
use Illuminate\Http\Request;

trait AuthorizesCustomer
{
    protected function authorizeCustomer(Request $request, int $expectedCustomerId): void
    {
        $resolvedId = CustomerAuthToken::resolve($request->bearerToken());

        if ($resolvedId === null) {
            abort(response()->json(['message' => 'يجب تسجيل الدخول'], 401));
        }

        if ($resolvedId !== $expectedCustomerId) {
            abort(response()->json(['message' => 'غير مصرح لك بهذا الإجراء'], 403));
        }
    }

    protected function authorizeCustomerPhone(Request $request, ?string $phone): void
    {
        $row = CustomerAuthToken::findValid($request->bearerToken());

        if (!$row) {
            abort(response()->json(['message' => 'يجب تسجيل الدخول'], 401));
        }

        $normalizedTarget = Customer::normalizePhone((string) $phone);
        $normalizedToken  = Customer::normalizePhone((string) $row->phone);

        if ($normalizedTarget === '' || $normalizedToken === '' || $normalizedToken !== $normalizedTarget) {
            abort(response()->json(['message' => 'غير مصرح لك بهذا الإجراء'], 403));
        }
    }

    protected function authorizeCustomerLenient(Request $request, int $claimedCustomerId): void
    {
        $this->authorizeCustomer($request, $claimedCustomerId);
    }

    protected function authorizeCustomerPhoneLenient(Request $request, ?string $claimedPhone): void
    {
        $this->authorizeCustomerPhone($request, $claimedPhone);
    }

    protected function verifiedCustomerId(Request $request, $claimedCustomerId = null): ?int
    {
        $resolvedId = CustomerAuthToken::resolve($request->bearerToken());
        if ($resolvedId === null) {
            return null;
        }

        if ($claimedCustomerId !== null && $claimedCustomerId !== '' && (int) $claimedCustomerId !== $resolvedId) {
            return null;
        }

        return $resolvedId;
    }
}
