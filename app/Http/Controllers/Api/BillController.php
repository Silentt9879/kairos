<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBillRequest;
use App\Http\Resources\BillResource;
use App\Models\Bill;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class BillController extends Controller
{
    /**
     * GET /api/bills: the signed-in user's bills, soonest due first and inactive bills last.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $bills = $request->user()->bills()
            ->with('latestPayment')
            ->get()
            ->sortBy(fn (Bill $bill) => $bill->nextDueDate())
            ->sortByDesc('is_active') // inactive bills last (a stable sort keeps the due-date order)
            ->values();

        return BillResource::collection($bills);
    }

    /**
     * POST /api/bills: add a bill. Responds with 201 Created and the new bill.
     */
    public function store(StoreBillRequest $request): BillResource
    {
        $bill = $request->user()->bills()->create($request->validated());

        // A resource for a model that was just created is sent with status 201.
        return new BillResource($bill);
    }
}
