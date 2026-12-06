@extends('admin.layouts.app')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-4"><div><h4>Customer classes</h4><p class="text-sm text-secondary">Customers automatically receive the highest class whose minimum order count they meet.</p></div><a href="{{ route('admin.customer-classes.create') }}" class="btn bg-gradient-dark">New class</a></div>
@if(session('success'))<div class="alert alert-success text-white">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger text-white">{{ $errors->first() }}</div>@endif
<div class="card"><div class="table-responsive"><table class="table align-items-center"><thead><tr><th>Class</th><th>Total orders</th><th>Actions</th></tr></thead><tbody>
@foreach($classes as $class)<tr><td class="px-4 text-sm">{{ $class->name }}</td><td class="text-sm">{{ $class->minimum_orders }}{{ isset($classes[$loop->index + 1]) ? '–'.($classes[$loop->index + 1]->minimum_orders - 1) : '+' }}</td><td><a href="{{ route('admin.customer-classes.edit', $class) }}" class="btn btn-sm btn-outline-dark mb-0">Edit</a>
@if($class->minimum_orders > 0)<form class="d-inline" method="post" action="{{ route('admin.customer-classes.destroy', $class) }}" onsubmit="return confirm('Delete this class? Its customers will automatically move to the previous class.')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger mb-0">Delete</button></form>@else<span class="text-xs text-secondary ms-2">Starting class</span>@endif</td></tr>@endforeach
</tbody></table></div></div>
@endsection
