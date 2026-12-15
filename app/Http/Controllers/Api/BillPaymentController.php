<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PaymentResource;
use App\Models\Bill;
use Illuminate\Support\Facades\Gate;

class BillPaymentController extends Controller
{
    /**
     * POST /api/bills/{bill}/payments: mark a bill paid for its next due period.
     * Responds with 201 Created and the new payment.
     */
    public function store(Bill $bill): PaymentResource
    {
        Gate::authorize('update', $bill); // 403 if it's someone else's bill

        abort_unless($bill->canBeMarkedPaid(), 422, 'This bill has nothing due right now.');

        return new PaymentResource($bill->markPaid());
    }
}
