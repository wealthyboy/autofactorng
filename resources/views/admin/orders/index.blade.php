@extends('admin.layouts.app')
@section('content')
<div class="row">
   @include('admin._partials.customer_class_guide')
   @include('admin._partials.t', ['models' => $orders, 'name' => 'Orders'])
</div>
<form method="post" action="{{ route('admin.orders.export.selected') }}" id="order-export-selection" hidden>
   @csrf
</form>
@endsection
@section('page-scripts')
<script src="{{ asset('backend/products.js') }}"></script>
@stop
@section('inline-scripts')
<script>
(() => {
   const table = document.getElementById('form-table');
   if (!table) return;
   const exportForm = document.getElementById('order-export-selection');
   const exportButton = document.querySelector('[data-export-selected]');
   const checkedOrders = () => table.querySelectorAll('input[name="selected[]"]:checked');
   const updateButton = () => { exportButton.disabled = checkedOrders().length === 0; };

   table.addEventListener('change', updateButton);
   window.addEventListener('pageshow', updateButton);
   updateButton();
   exportForm.addEventListener('submit', event => {
      const orders = checkedOrders();
      if (!orders.length) {
         event.preventDefault();
         return;
      }
      exportForm.querySelectorAll('input[name="selected[]"]').forEach(input => input.remove());
      orders.forEach(order => {
         const input = document.createElement('input');
         input.type = 'hidden';
         input.name = 'selected[]';
         input.value = order.value;
         exportForm.appendChild(input);
      });
   });
})();
</script>
@stop
