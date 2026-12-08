<?php

namespace App\Http\Controllers\TrackOrder;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Utils\AccountSettingsNav;
use App\Models\Order;
use App\Models\OrderStatus;

class TrackOrdersController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $nav = (new AccountSettingsNav())->nav();
        return view('tracking.index', compact('nav'));
    }


    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function getOrderStatus(Request  $request)
    {

        $request->validate([
            'tracking' => 'exists:orders'
        ]);

        $order_statuses  = Order::$statuses;

        $o = Order::where(
            [
                'invoice' => $request->invoice,
                'user_id' => auth()->user()->id
            ]
        )->first();

        $order = Order::with('order_statuses')->where(
            [
                'invoice' => $request->invoice,
                'user_id' => auth()->user()->id
            ]
        )->first();
        abort_unless($order, 404);
        $order->setAttribute('is_pickup', $order->isPickup());
        $order->setRelation('order_statuses', $order->order_statuses->where('status', '!=', 'Pickup')->values());
        return response()->json([
            'completed' => $order,
            'status' => $order,
            'is_cancelled' => $o->is_cancelled
        ]);
    }



    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        //
    }
}
