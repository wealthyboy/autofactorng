@if($order->isPickup())
    @if($shippingDetails['name'])<div>{{ $shippingDetails['name'] }}</div>@endif
    <div>{{ $order->pickupAddress() }}</div>
@else
    @foreach(['name', 'address', 'address_2', 'city', 'state', 'postcode', 'country', 'phone_number', 'email'] as $field)
        @if(!empty($shippingDetails[$field]))
            <div>{{ $shippingDetails[$field] }}</div>
        @endif
    @endforeach
@endif
@if($order->zone)
    <div class="mt-2"><strong>Zone:</strong> {{ $order->zone }}</div>
@endif
