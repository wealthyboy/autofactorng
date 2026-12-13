<?php

namespace App\Http\Controllers\Api\Address;




use Illuminate\Support\Facades\Auth;

use Validator;
use App\Models\ShippingRate;
use App\Models\Location;
use App\Models\User;
use App\Models\Shipping;
use App\Models\Address;

use App\Http\Controllers\Controller;
use App\Http\Resources\AddressResource;
use Illuminate\Http\Request;
use App\Http\Resources\LocationResource;
use App\Models\Cart;
use App\Services\InDriveCouponService;
use Illuminate\Database\Eloquent\Builder;

class AddressController extends Controller
{

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('auth');
    }


    public function index(Request $request)
    {
        return $this->allAddress();
    }


    public function allAddress()
    {
        $user =  \Auth::user();
        $addresses = Address::where(['user_id' => $user->id])->get();
        $locations = Location::parents()->orderBy('name', 'asc')->get();
        $shipping_parents = Shipping::parents()->get();
        $default_address = $user->activeAddress();

        $prices = [];

        $sub_total = Cart::sum_items_in_cart();
        $carts = Cart::all_items_in_cart();
        $ship_price = $default_address ? optional(optional($default_address->address_state)->shipping)->price : null;
        $large_item_price = [];
        $is_lagos = null !== $default_address && (int) $default_address->state_id === 30 ? 1 : 0;
        $location = Location::where('name', optional($default_address)->state)->first() ?? null;
         $zones = null !== $location ? optional($location->shipping)->zones : null;
        $zones = optional(optional( optional($location)->shipping)->zones)->count() ?  optional(optional($location)->shipping)->zones :  null;

        $prices['isLagos'] = $is_lagos;
        $prices['is_zones'] = $is_lagos;
        $prices['can_pickup'] = $is_lagos;
 
        foreach ($carts as $key => $cart) {
            if ($cart->product->condition_is_present) {

                $heavy_item_prices = ShippingRate::where(['product_id' => $cart->product_id, 'is_lagos' => $is_lagos])->get();

                foreach ($heavy_item_prices as $heavy_item_price) {
                    if ($heavy_item_price->condition == '=') {

                        $large_item_price[] = $cart->quantity === (int) $heavy_item_price->tag_value ? $heavy_item_price->price :  null;
                    }

                    if ($heavy_item_price->condition == '>') {
                        $large_item_price[] = $cart->quantity >  (int) $heavy_item_price->tag_value ? $heavy_item_price->price :  null;
                    }
                }
            }
        }

        $hp = null;

        if (!empty($large_item_price)) {
            $hp = array_sum($large_item_price);
            $prices['heavy_item_price'] = $hp;
        }

        $indriveCoupon = app(InDriveCouponService::class);
        $internalCoupon = $indriveCoupon->isInDriveUser($user)
            ? $indriveCoupon->applyToSubtotal((float) $sub_total)
            : null;
        $pricedSubTotal = $internalCoupon && $internalCoupon['code']
            ? $internalCoupon['subtotal']
            : $sub_total;

        $prices['ship_price'] = $ship_price;
        $prices['total'] = $pricedSubTotal + $ship_price + $hp;
        $prices['sub_total'] = $pricedSubTotal;
        $prices['original_sub_total'] = $sub_total;
        $prices['internal_coupon'] = $internalCoupon && $internalCoupon['code'] ? [
            'code' => $internalCoupon['code'],
            'discount' => $internalCoupon['discount'],
            'label' => $internalCoupon['label'],
        ] : null;
        $prices['zones'] = $zones;


        return AddressResource::collection(
            $addresses
        )->additional([
            'meta' => [
                'prices' => collect($prices),
                'default_shipping' => null,
                'states' => Location::all(),
                'default_address' => $default_address,
                'large_item_price' => $large_item_price
            ]
        ]);
    }


    public function store(Request $request)
    {
        $id = Auth::user()->id;
        $this->validate($request, [
            'first_name'   => 'required|max:30',
            'last_name'    => 'required|max:30',
            'address'      => 'required|max:200',
            'city'         => 'required|max:100',
            'state_id'        => 'required|numeric',
        ]);
        $address  = new Address();
        $address->user_id     =  $id;
        $address->first_name  =  $request->first_name;
        $address->last_name   =  $request->last_name;
        $address->address     =  $request->address;
        $address->address_2   =  $request->address_2;
        $address->is_active =  false;
        $address->city  =  $request->city;
        $address->state_id =  $request->state_id;
        $this->saveShippingAddress($request, $address);
        $addresses =  Address::where(['user_id' =>  \Auth::id(), 'is_active' => true])->first();


        if (null == $addresses) {
            $address->is_active  = 1;
            $address->save();
        }

        return $this->allAddress();
    }




    public function destroy(Request $request, $id)
    {
        $address = Address::findOrFail($id);
        $user =  \Auth::user();
        if ($address) {
            $address->delete();
            $addresses = User::find($user->id)->addresses;
            if ($addresses) {
                $default_address = $user->activeAddress();
                if (null == $default_address) {
                    $address = $addresses->first();
                    if ($address) {
                        $address->is_active = 1;
                        $address->save();
                    }
                }
            }
            return $this->allAddress();
        }
        return response()->json([], 419);
    }

    public function makeDefault(Request $request, $id)
    {
        $request->user()->addresses()
            ->where('is_active', true)
            ->update(['is_active' => false]);
        $address  = Address::find($id);
        $address->is_active = true;
        if ($address->save()) {
            return $this->allAddress();
        }
        return response()->json([], 419);
    }


    public function update(Request $request, $id)
    {

        $address = Address::find($id);
        $user = \Auth::user();
        $this->validate($request, [
            'first_name'   => 'required|max:30',
            'last_name'    => 'required|max:30',
            'address'      => 'required|max:200',
            'city'         => 'required|max:100',
            'state_id'        => 'required|numeric',
        ]);

        $address->user_id = $user->id;
        $address->first_name = $request->first_name;
        $address->last_name = $request->last_name;
        $address->address = $request->address;
        $address->address_2 = $request->address_2;
        $address->city =  $request->city;
        $address->state_id = $request->state_id;
        $this->saveShippingAddress($request, $address);
        //Get The Address
        return $this->allAddress();
    }
    private function saveShippingAddress(Request $request, Address $address): void
    {
        $fields = $request->validate([
            'email' => 'sometimes|nullable|email|max:255',
            'phone_number' => 'sometimes|nullable|string|max:255',
            'postal_code' => 'sometimes|nullable|string|max:255',
            'country_id' => 'sometimes|nullable|integer|exists:locations,id',
        ]);

        foreach (['email' => 'email', 'phone_number' => 'phone_number', 'postal_code' => 'postcode'] as $input => $column) {
            if (array_key_exists($input, $fields)) {
                $address->{$column} = $fields[$input];
            }
        }
        if (!empty($fields['country_id'])) {
            $address->country = Location::find($fields['country_id'])->name;
        }

        $address->save();
    }

}
