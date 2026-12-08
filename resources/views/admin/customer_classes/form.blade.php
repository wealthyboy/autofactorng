@extends('admin.layouts.app')
@section('content')
<h4>{{ $customerClass->exists ? 'Edit customer class' : 'New customer class' }}</h4>
@if($errors->any())<div class="alert alert-danger text-white">{{ $errors->first() }}</div>@endif
<div class="card"><div class="card-body"><form method="post" action="{{ $customerClass->exists ? route('admin.customer-classes.update', $customerClass) : route('admin.customer-classes.store') }}">
@csrf @if($customerClass->exists) @method('PUT') @endif
<div class="mb-3"><label for="class-name" class="form-label">Class name</label><input id="class-name" class="form-control border px-3" name="name" maxlength="100" required value="{{ old('name', $customerClass->name) }}"></div>
<div class="mb-3"><label for="class-minimum" class="form-label">Minimum total orders</label><input id="class-minimum" class="form-control border px-3" type="number" name="minimum_orders" min="0" max="1000000000" step="1" required value="{{ old('minimum_orders', $customerClass->minimum_orders) }}" @if($customerClass->exists && $customerClass->minimum_orders === 0) readonly @endif><p class="text-sm text-secondary mt-2">The starting class begins at zero. Other minimums can be changed; the previous class will end one order below.</p></div>
@if($customerClass->exists)
<div class="mb-3"><label for="class-maximum" class="form-label">Maximum total orders</label><input id="class-maximum" class="form-control border px-3" type="number" name="maximum_orders" min="0" max="999999999" step="1" value="{{ old('maximum_orders', isset($nextClass) ? $nextClass->minimum_orders - 1 : '') }}" @if(isset($nextClass)) required @else readonly placeholder="No upper limit" @endif><p class="text-sm text-secondary mt-2">@if(isset($nextClass))Saving also changes {{ $nextClass->name }} to start one order above this maximum, keeping the ranges continuous.@else This is the highest class, so its range has no upper limit. Add a new class to set the next boundary.@endif Customer classifications and filters update automatically.</p></div>
@endif
<button class="btn bg-gradient-dark">Save class</button><a href="{{ route('admin.customer-classes.index') }}" class="btn btn-outline-secondary">Cancel</a>
</form></div></div>
@endsection
