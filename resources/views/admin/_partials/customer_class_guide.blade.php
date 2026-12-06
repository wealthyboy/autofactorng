<div class="col-12"><div class="alert alert-info text-white d-flex align-items-center flex-wrap gap-2 mb-3" role="alert">
<strong>Customer classes are based on total orders:</strong>
@php($classRules = \App\Models\CustomerClass::rules()->sortBy('minimum_orders')->values())
@foreach($classRules as $rule)
<span><strong>{{ $rule->name }}</strong> {{ $rule->minimum_orders }}{{ isset($classRules[$loop->index + 1]) ? '–'.($classRules[$loop->index + 1]->minimum_orders - 1) : '+' }}</span>@if(!$loop->last)<span aria-hidden="true">•</span>@endif
@endforeach
<a href="{{ route('admin.customer-classes.index') }}" class="text-white ms-auto">Manage classes</a>
</div></div>
