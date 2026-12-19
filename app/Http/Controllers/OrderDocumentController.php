<?php

namespace App\Http\Controllers;

use App\Models\CustomerOrder;
use App\Services\CoreStorefrontGateway;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderDocumentController extends Controller
{
    public function __invoke(Request $request, string $reference, CoreStorefrontGateway $core): View
    {
        abort_unless(config('commerce.driver') === 'core', 404);

        $customerOrder = CustomerOrder::forStore()->where('reference', $reference)->first();
        if ($customerOrder) {
            abort_unless($request->user()?->id === $customerOrder->user_id, 404);
        } else {
            // Guest and earlier purchases remain available with their checkout session.
            $receipt = $request->session()->get('receipts.'.$reference);
            abort_unless(($receipt['reference'] ?? null) === $reference
                && ($receipt['operation_id'] ?? null) === $reference, 404);
        }

        return view('shop.document', [
            'reference' => $reference,
            'backToAccount' => $customerOrder !== null,
            'document' => $core->issuedDocument($reference),
        ]);
    }
}
