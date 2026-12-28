<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\PaymentRequest;
use App\Http\Resources\PaymentResource;
use App\Models\Payment;
use App\Services\AuditLogger;
use App\Services\ReceiptNumbers;
use App\Support\CenterTime;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PaymentController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Payment::class);
        $filters = $request->validate([
            'athlete_id' => ['nullable', 'integer'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $payments = Payment::query()
            ->with(['athlete', 'service'])
            ->when($filters['athlete_id'] ?? null, fn ($query, $id) => $query->where('athlete_id', $id))
            ->when($filters['from'] ?? null, fn ($query, $from) => $query->where('paid_at', '>=', CenterTime::parse($from)->startOfDay()->utc()))
            ->when($filters['to'] ?? null, fn ($query, $to) => $query->where('paid_at', '<=', CenterTime::parse($to)->endOfDay()->utc()))
            ->orderByDesc('paid_at')
            ->paginate(20);

        return PaymentResource::collection($payments);
    }

    public function store(PaymentRequest $request, ReceiptNumbers $receipts, AuditLogger $audit): JsonResponse
    {
        $this->authorize('create', Payment::class);
        $data = $request->validated();
        $payment = Payment::query()->create([
            ...$data,
            'paid_at' => CenterTime::parse($data['paid_at'])->utc(),
            'receipt_number' => $receipts->next(),
            'recorded_by' => $request->user()->id,
        ]);
        $audit->log('payment.created', $payment, $payment->athlete_id);

        return (new PaymentResource($payment->load(['athlete', 'service'])))->response()->setStatusCode(201);
    }

    public function destroy(Payment $payment, AuditLogger $audit): JsonResponse
    {
        $this->authorize('delete', $payment);
        $athleteId = $payment->athlete_id;
        $payment->delete();
        $audit->log('payment.deleted', $payment, $athleteId);

        return response()->json(['message' => 'Paiement archivé.']);
    }
}
