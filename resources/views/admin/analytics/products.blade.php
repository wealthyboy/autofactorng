@extends('admin.layouts.app')
@section('content')
<style>
    .analytics-product-list {
        width: 100%;
        table-layout: fixed;
    }

    .analytics-product-list td {
        white-space: normal !important;
        vertical-align: top;
    }

    .analytics-product-name {
        display: block;
        max-width: 100%;
        white-space: normal !important;
        overflow-wrap: anywhere;
        word-break: break-word;
        line-height: 1.35;
    }

    .analytics-product-sku {
        display: block;
        margin-top: 0.25rem;
        white-space: normal !important;
        overflow-wrap: anywhere;
    }
</style>
@include('admin.analytics._header', ['title'=>'Product analytics','description'=>'Top sellers, product revenue, stock risks and products that need attention.','stats'=>[]])
<div data-product-analytics data-url="{{ route('admin.analytics.products.section', ['section'=>'summary','from'=>$from->format('Y-m-d'),'to'=>$to->format('Y-m-d')]) }}"><div class="card p-4 text-center" role="status"><span class="spinner-border spinner-border-sm"></span> Loading summary...</div></div>
<div data-product-analytics data-url="{{ route('admin.analytics.products.section', ['section'=>'top','from'=>$from->format('Y-m-d'),'to'=>$to->format('Y-m-d')]) }}"><div class="card p-4 text-center" role="status"><span class="spinner-border spinner-border-sm"></span> Loading top...</div></div>
<div class="row">
<div class="col-lg-4 mb-4"><div data-product-analytics data-url="{{ route('admin.analytics.products.section', ['section'=>'fast','from'=>$from->format('Y-m-d'),'to'=>$to->format('Y-m-d')]) }}"><div class="card p-4 text-center" role="status"><span class="spinner-border spinner-border-sm"></span> Loading fast...</div></div></div>
<div class="col-lg-4 mb-4"><div data-product-analytics data-url="{{ route('admin.analytics.products.section', ['section'=>'low','from'=>$from->format('Y-m-d'),'to'=>$to->format('Y-m-d')]) }}"><div class="card p-4 text-center" role="status"><span class="spinner-border spinner-border-sm"></span> Loading low...</div></div></div>
<div class="col-lg-4 mb-4"><div data-product-analytics data-url="{{ route('admin.analytics.products.section', ['section'=>'slow','from'=>$from->format('Y-m-d'),'to'=>$to->format('Y-m-d')]) }}"><div class="card p-4 text-center" role="status"><span class="spinner-border spinner-border-sm"></span> Loading slow...</div></div></div>
</div>
@endsection
@section('page-scripts')
<script src="{{ asset('backend/product-analytics.js') }}?v=1" defer></script>
@endsection
