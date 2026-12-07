@extends('layouts.app')

@section('content')



<section class="">
    <div class="container-fluid">
        <div class="row">
            <div class="col-12  mt-3">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="/">Home</a></li>
                        <li class="breadcrumb-item active" aria-current="page">{{optional($category)->name }}</li>
                    </ol>
                </nav>
            </div>
        </div>
        <div class="">
            <h1 class="text-uppercase p-0">{{ optional($category)->name }}</h1>
        </div>
        @if(isset($matchingCategories) && $matchingCategories->isNotEmpty())
        <div class="mb-4"><h2 class="h4">Categories</h2><div class="d-flex flex-wrap gap-2">@foreach($matchingCategories as $match)<a class="btn btn-light border" href="{{ url('/products/'.$match->slug) }}">{{ $match->name }}</a>@endforeach</div></div>
        @endif
        <products-items :brands="{{ collect($brands) }}" :prices="{{ collect($prices) }}" :dynamic-filters="{{ collect($dynamicFilters ?? []) }}" :search_filters="{{ $search_filters }}" />
    </div>
</section>

@endsection
@section('inline-scripts')


@stop