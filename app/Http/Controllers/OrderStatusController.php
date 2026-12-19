<?php

namespace App\Http\Controllers;

use App\Contracts\CommerceGateway;
use App\Exceptions\CommerceUnavailable;
use Illuminate\Http\Request;

class OrderStatusController extends Controller
{
    private const LABELS = [
        'received' => 'Recibido',
        'processing' => 'En atención',
        'completed' => 'Atendido',
        'cancelled' => 'Cancelado',
    ];

    public function __invoke(Request $request, CommerceGateway $commerce)
    {
        $reference = '';
        $order = null;
        $notFound = false;
        $unavailable = false;

        if ($request->query->has('referencia')) {
            $data = $request->validate([
                'referencia' => ['required', 'string', 'min:4', 'max:80', 'regex:/^[A-Za-z0-9_-]+$/'],
            ], [
                'referencia.required' => 'Escribe la referencia del pedido.',
                'referencia.regex' => 'La referencia contiene caracteres no válidos.',
            ]);
            $reference = $data['referencia'];

            try {
                $order = $commerce->orderStatus($reference);
                $notFound = $order === null;
                if ($order) {
                    $order['label'] = self::LABELS[$order['status']];
                }
            } catch (CommerceUnavailable) {
                $unavailable = true;
            }
        }

        return response()->view('shop.order-status', compact('reference', 'order', 'notFound', 'unavailable'))
            ->header('Cache-Control', 'no-store, private');
    }
}
