@extends('admin.layouts.app')
@section('content')
<link rel="stylesheet" href="{{ asset('backend/product-image-layout.css').'?v='.filemtime(public_path('backend/product-image-layout.css')) }}">
@include('admin._partials.stacked_form_labels')
<form action="{{ route('products.update',['product'=>$product->id])  }}" class="admin-stacked-labels" method="post" data-method="POST" enctype="multipart/form-data" id="form-product">
   @method('PATCH')
   @csrf

   <div class="row">
      <div class="col-md-7">
         <div class="card">
            <div class="card-header p-3 pt-2">
               <div class="icon icon-lg icon-shape bg-gradient-dark shadow text-center border-radius-xl mt-n4 me-3 float-start">
                  <i class="material-symbols-outlined">filter_alt</i>
               </div>
               <h6 class="mb-0">Edit Product</h6>
            </div>
            <div class="card-body pt-0">

               <div class="row">
                  <div class="col-sm-6 col-12">
                     <div class="input-group input-group-outline">
                        <label class="form-label"> Product Name</label>
                        <input type="text" class="form-control" name="product_name" value="{{ isset($product) ? $product->product_name : old('product_name') }}">
                     </div>
                  </div>
                  <div class="col-sm-6 col-12">
                     <div class="input-group input-group-outline">
                        <label class="form-label">Brand</label>
                        <select class="form-control" name="brand_id" id="">
                           <option value="">--Brand--</option>
                           @foreach($brands as $brand)
                           @if( $product->brand_id == $brand->id)
                           <option value="{{ $brand->id }}" selected> {{ $brand->name }} </option>
                           @else
                           <option value="{{ $brand->id }}"> {{ $brand->name }} </option>
                           @endif
                           @endforeach
                        </select>
                     </div>
                  </div>


               </div>

               <div class="row mt-3">
                  <div class="col-sm-12 col-12">
                     <div class="input-group input-group-outline">
                        <label class="form-label"> Note</label>
                        <input type="text" value="{{ isset($product) ? $product->note : old('note') }}" class="form-control" name="note" id="note">
                     </div>
                     <div></div>
                  </div>
               </div>

               <div class="row mt-3">
                  <div class="col-sm-6 col-12">
                     <div class="input-group input-group-outline">
                        <label class="form-label"> Price</label>
                        <input type="number" class="form-control" name="price" value="{{ isset($product) ? $product->price : old('price') }}">
                     </div>
                  </div>

                  <div class="col-sm-6 col-12">
                     <div class="input-group input-group-outline ">
                        <label class="form-label"> Quantity</label>
                        <input type="number" class="form-control" value="{{ $product->quantity }}" name="quantity">
                     </div>
                  </div>



                  <div class="col-sm-6 col-12">
                     <div class="input-group input-group-outline mt-3">
                        <label class="form-label">Sale Price</label>
                        <input type="number" class="form-control" name="sale_price" value="{{ isset($product) ? $product->sale_price : old('sale_price') }}">
                     </div>
                  </div>
                  <div class="col-sm-6 col-12 mt-3">
                     <div class="input-group input-group-outline">
                        <label class="form-label">Sales Start Date</label>
                        <input name="sale_price_starts" value="{{ $product->sale_price_starts  }}" class="form-control datetimepicker" type="text" data-input>
                     </div>
                  </div>
                  <div class="col-sm-12 col-12 mt-3">
                     <div class="input-group input-group-outline">
                        <label class="form-label">Sales End Date</label>
                        <input name="sale_price_ends" value="{{ $product->sale_price_ends  }}" class="form-control datetimepicker" type="text" data-input>
                     </div>
                  </div>
               </div>

               <div class="row mt-3">
                  <div class="col-sm-6 col-12">
                     <div class="input-group input-group-outline">
                        <label class="form-label"> Voltage</label>
                        <input type="text" class="form-control" name="volts" id="voltage" value="12" readonly>
                     </div>
                     <div></div>
                  </div>
                  <div class="col-sm-6 col-12">
                     <div class="input-group input-group-outline">
                        <label class="form-label">Battery Ampere</label>
                        <select class="form-control" name="amphere" id="">
                           <option value="">--Battery Amphere--</option>
                           @foreach($amps as $amp)
                           <option {{ $product->amphere == $amp ? 'selected' : '' }} class="" value="{{ $amp }}">{{ $amp  }} </option>
                           @endforeach
                        </select>
                     </div>
                  </div>


               </div>

               <div class="row mt-3">
                  <div class="col-sm-4 col-12">
                     <div class="input-group input-group-outline">
                        <label class="form-label"> Product Radius</label>
                        <input type="number" class="form-control" name="radius" value="{{ isset($product) ? $product->radius : old('product_radius') }}">
                     </div>
                  </div>

                  <div class="col-sm-4 col-12">
                     <div class="input-group input-group-outline">
                        <label class="form-label"> Product Width</label>
                        <input type="number" class="form-control" name="width" value="{{ isset($product) ? $product->width : old('width') }}">
                     </div>
                  </div>

                  <div class="col-sm-4 col-12">
                     <div class="input-group input-group-outline">
                        <label class="form-label"> Product Height</label>
                        <input type="number" class="form-control" name="height" value="{{ isset($product) ? $product->height : old('height') }}">
                     </div>
                  </div>
               </div>


               <div class="row mt-3">
                  <div class="col-sm-12 col-12">
                     <div class="input-group input-group-outline">
                        <label class="form-label"> Meta Title</label>
                        <input type="text" class="form-control" name="title" value="{{ isset($product) ? $product->title : old('meta_title') }}">
                     </div>
                  </div>
               </div>

               <div class="row mt-3">
                  <div class="col-sm-12 col-12">
                     <div class="input-group input-group-outline">
                        <label class="form-label">Keywords</label>
                        <input type="text" class="form-control" name="keywords" value="{{ isset($product) ? $product->keywords : old('keywords') }}">

                        <input type="hidden" class="images" name="images">

                     </div>
                  </div>
               </div>
               <div class="row mt-3">
                  <div class="col-sm-12 col-12">
                     <label class="form-label">Meta Description</label>
                     <div class="input-group input-group-outline">
                        <textarea type="text" class="form-control" name="meta_description" rows="8">{{ isset($product) ? $product->meta_description : old('meta_description') }}</textarea>
                     </div>
                  </div>
               </div>

               <div class="row mt-3">
                  <div class="col-sm-12 col-12">
                     <label class="form-label">Description</label>
                     <div class="input-group input-group-outline">
                        <textarea type="text" id="m-description" class="form-control" name="descriptionfff" rows="8">{{ isset($product) ? $product->description : old('description') }}</textarea>
                     </div>
                  </div>
               </div>

               <div class="row mt-3">
                  <div class="col-sm-12 col-12">
                     <label class="form-label">Physical Description</label>
                     <div class="input-group input-group-outline">
                        <textarea type="text" class="form-control" name="phy_descfff" rows="8" id="phy_description">
                        {{ $product->phy_desc }}
                        </textarea>
                     </div>
                  </div>
               </div>


               <div class="col-12 my-3">
                  <div id="j-drop" class="j-activate j-drop">
                     <input accept="image/*" onchange="getFile(this,'images[]','Image')" class="upload_input" data-msg="Upload  your image" type="file" name="img" />
                     <div class=" upload-text {{ $product->images->count() ||  $product->image ? 'hide' : ''}}">
                        <a class="j-activate" href="#">
                           <img class="" src="/images/utils/upload_icon.png">
                           <b>Click on anywhere to upload image</b>
                        </a>
                     </div>
                     <p class="text-sm">Drag images to reorder, or use the arrow buttons. Select a default image, then save the product.</p><div id="j-details" class="j-details" data-product-image-layout>
                        @if($product->images->count())
                        @foreach($product->images as $image)
                        <div id="{{ $image->id }}" class="j-complete" data-image-key="id:{{ $image->id }}" @if($product->defaultImage() && $product->defaultImage()->id === $image->id) data-image-default="true" @endif>
                           <div class="j-preview">
                              <img class="img-thumnail" src="{{ $image->image_l }}">
                              <div id="remove_image" class="remove_image remove-image">
                                 <a class="remove-image" data-id="{{ $image->id }}" data-randid="{{ $image->id }}" data-model="Image" data-type="complete" data-url="{{ $image->image_l }}" href="#">Remove</a>
                              </div>

                           </div>
                        </div>
                        @endforeach
                        @endif
                     </div>
                  </div>
               </div>


               @include('admin._partials.is_featured', ['model' => $product])


               <hr class="horizontal dark">


               <div class="form-check form-switch">
                  <input class="form-check-input" name="condition_is_present" value="1" {{  $product->condition_is_present ? 'checked' : ''}} type="checkbox" id="heavy_item">
                  <label class="form-check-label" for="heavy_item">Heavy/Large Item</label>
               </div>



               @foreach($product->heavy_item_lagos as $key => $heavy_item)
               <div id="row-{{ $heavy_item->id }}" class="row large-items dup-lagos my-3 ">
                  <h6 class="my-3"> Lagos</h6>

                  <div class="col-sm-3">
                     <div class="input-group input-group-outline">
                        <label class="form-label">Field</label>
                        <select name="condition[lagos][tag][]" id="" class="form-control">
                           <option value="quantity">Quantity</option>
                        </select>
                     </div>
                  </div>
                  <div class="col-sm-3">
                     <div class="input-group input-group-outline">
                        <label class="form-label">Condition</label>
                        <select name="condition[lagos][condition][]" id="" class="form-control">
                           <option {{ $heavy_item->condition == '>' ? 'selected' : null }} value=">">greater than</option>
                           <option {{ $heavy_item->condition == '=' ? 'selected' : null }} value="=">Equal to</option>
                        </select>
                     </div>
                  </div>
                  <div class="col-sm-2">
                     <div class="input-group input-group-outline">
                        <label class="form-label">Value</label>
                        <select name="condition[lagos][tag_value][]" id="" class="form-control">
                           <option {{ $heavy_item->tag_value == '1' ? 'selected' : null }} value="1">1</option>
                           <option {{ $heavy_item->tag_value == '2' ? 'selected' : null }} value="2">2</option>
                           <option {{ $heavy_item->tag_value == '3' ? 'selected' : null }} value="3">3</option>
                           <option {{ $heavy_item->tag_value == '4' ? 'selected' : null }} value="4">4</option>
                           <option {{ $heavy_item->tag_value == '5' ? 'selected' : null }} value="5">5</option>
                        </select>
                     </div>
                  </div>
                  <div class="col-sm-3">
                     <div class="input-group input-group-outline">
                        <label class="form-label">Price</label>
                        <input type="text" class="form-control" value="{{ $heavy_item->price }}" placeholder="Price" name="condition[lagos][price][]">
                     </div>
                  </div>
                  @if($key != 0)
                  <div class="col-sm-1"><button data-id="{{  $heavy_item->id }}" onclick="$('#row-{{ $heavy_item->id }}').remove();" class="remove-section-lagos btn btn-outline-primary btn-sm mb-0" type="button"><i class="fa fa-trash" aria-hidden="true"></i> </button></div>
                  @endif
               </div>
               @endforeach

               <div class="row large-items  d-none dup-lagos"></div>

               <div class="row button-lagos large-items my-3  {{  $product->condition_is_present ? '' : 'd-none' }}">
                  <div class=" d-flex justify-content-end">
                     <button onclick="addRowLagos();" id="add-more-lagos" type="button" class="btn btn-outline-primary btn-sm mb-0">+Add more</button>
                  </div>
               </div>

               @foreach($product->heavy_item_outside_lagos as $key => $heavy_item)

               <div id="out_row-{{  $heavy_item->id }}" class="row large-items dup-out-lagos my-3 ">
                  <h6 class="my-3">Outside Lagos</h6>

                  <div class="col-sm-3">
                     <div class="input-group input-group-outline">
                        <label class="form-label">Field</label>
                        <select name="condition[out_side_lagos][tag][]" id="" class="form-control">
                           <option value="quantity">Quantity {{ $heavy_item->quantity }}</option>
                        </select>
                     </div>
                  </div>
                  <div class="col-sm-3">
                     <div class="input-group input-group-outline">
                        <label class="form-label">Condition</label>
                        <select name="condition[out_side_lagos][condition][]" id="" class="form-control">
                           <option {{ $heavy_item->condition == '>' ? 'selected' : null }} value=">">greater than</option>
                           <option {{ $heavy_item->condition == '=' ? 'selected' : null }} value="=">Equal to</option>
                        </select>
                     </div>
                  </div>
                  <div class="col-sm-2">
                     <div class="input-group input-group-outline">
                        <label class="form-label">Value</label>
                        <select name="condition[out_side_lagos][tag_value][]" id="" class="form-control">
                           <option {{ $heavy_item->tag_value == '1' ? 'selected' : null }} value="1">1</option>
                           <option {{ $heavy_item->tag_value == '2' ? 'selected' : null }} value="2">2</option>
                           <option {{ $heavy_item->tag_value == '3' ? 'selected' : null }} value="3">3</option>
                           <option {{ $heavy_item->tag_value == '4' ? 'selected' : null }} value="4">4</option>
                           <option {{ $heavy_item->tag_value == '5' ? 'selected' : null }} value="5">5</option>
                        </select>
                     </div>
                  </div>
                  <div class="col-sm-3">
                     <div class="input-group input-group-outline">
                        <label class="form-label">Price</label>
                        <input type="text" class="form-control" value="{{ $heavy_item->price }}" placeholder="Price" name="condition[out_side_lagos][price][]">
                     </div>
                  </div>
                  @if($key != 0)
                  <div class="col-sm-1">
                     <button data-id="{{  $heavy_item->id }}" onclick="$('#out_row-{{  $heavy_item->id }}').remove();" class="remove-section-lagos btn btn-outline-primary btn-sm mb-0" type="button"><i class="fa fa-trash" aria-hidden="true"></i> </button>
                  </div>
                  @endif
               </div>
               @endforeach

               <div class="row large-items  d-none dup-out-lagos"></div>


               <div class="row button-lagos large-items my-3   {{  $product->condition_is_present ? '' : 'd-none' }}">
                  <div class=" d-flex justify-content-end">
                     <button onclick="addRowOutSideLagos();" id="add-more-out-sidelagos" type="button" class="btn btn-outline-primary btn-sm mb-0">+Add more</button>
                  </div>
               </div>

               <div class="d-flex justify-content-end mt-4">
                  <button type="submit" name="button" id="submit-product-form-button" class="btn bg-gradient-dark m-0 ms-2">
                     <span class="spinner-border spinner-border-sm d-none" role="status" aria-hidden="true"></span>
                     <span id="submit-product-form-text">Submit</span>
                  </button>
               </div>
            </div>
         </div>
      </div>
      <div class="col-md-5">
         <!--  end card  -->
         <div class="card mt-4">
            <div class="card-header p-3 pt-2">
               <div class="icon icon-lg icon-shape bg-gradient-dark shadow text-center border-radius-xl mt-n4 me-3 float-start">
                  <i class="material-symbols-outlined">list</i>
               </div>
               <h6 class="mb-0">Attributes</h6>
            </div>
            <div class="material-datatables">
               <div class="well well-sm pb-5" style="height: 250px; background-color: #fff; color: black; overflow: auto;">
                  <div class="attribute fw-bold  text-sm text-danger px-4 "></div>

                  <div class="accordion-1">
                     <div class="container">

                        <div class="row">
                           <div class="">
                              @foreach($attributes as $attribute)
                              <div class="accordion" id="accordionRental">
                                 <div class="accordion-item mb-3">
                                    <h5 class="accordion-header" id="headingOne{{ $attribute->id }}">
                                       <button class="accordion-button border-bottom font-weight-bold collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseOne{{ $attribute->id }}" aria-expanded="false" aria-controls="collapseOne">
                                          <div class=" form-check px-0 ">
                                             <label class="custom-control-label" for="{{ $attribute->name }}-{{ $attribute->id }}">
                                                <input {{ $helper->check($product->attributes, $attribute->id) }} data-name="{{ $attribute->name }}" data-slug="{{ $attribute->slug }}" class="form-check-input parent-attr" value="{{ $attribute->id }}" type="checkbox" id="{{ $attribute->name }}-{{ $attribute->id }}" name="attribute_id[]">
                                                <span role="button">{{ $attribute->name }}</span>
                                                <a href="{{ route('attributes.edit',['attribute'=>$attribute->id]) }}">
                                                   <i class="fa fa-pencil"></i> Edit</a>
                                             </label>
                                          </div>
                                          <i class="collapse-close fa fa-plus text-xs pt-1 position-absolute end-0 me-3" aria-hidden="true"></i>
                                          <i class="collapse-open fa fa-minus text-xs pt-1 position-absolute end-0 me-3" aria-hidden="true"></i>
                                       </button>
                                    </h5>
                                    <div id="collapseOne{{ $attribute->id }}" class="accordion-collapse collapse" aria-labelledby="headingOne{{ $attribute->id }}" data-bs-parent="#accordionRental" style="">
                                       <div class="accordion-body text-sm opacity-8">
                                          <div class="parent" value="{{ $attribute->id }}">

                                             @include('includes.edit_children',[ 'collections' => $product->attributes, 'obj'=>$attribute,'space'=>'&nbsp;&nbsp;','model' => 'attributes','url' => 'attribute','year' => true, 'name' => 'attribute_id', 'route' => 'attributes'])
                                          </div>
                                       </div>
                                    </div>
                                 </div>
                              </div>
                              @endforeach

                           </div>
                        </div>
                     </div>
                  </div>

               </div>


            </div>
         </div>




         <div class="card mt-4">
            <div class="card-header p-3 pt-2">
               <div class="icon icon-lg icon-shape bg-gradient-dark shadow text-center border-radius-xl mt-n4 me-3 float-start">
                  <i class="material-symbols-outlined">list</i>
               </div>
               <h6 class="mb-0">Categories</h6>
            </div>
            <div class="material-datatables">
               <div class="categories fw-bold  text-sm text-danger px-4 "></div>

               <div class="well well-sm pb-5" style="height: 250px; background-color: #fff; color: black; overflow: auto;">
                  @foreach($categories as $category)
                  <div class="parent" value="{{ $category->id }}">

                     <div class="form-check ">

                        <label class="custom-control-label" for="{{ $category->name }}-{{ $category->id }}">
                           <input class="form-check-input {{ $category->name == 'Spare Parts' || $category->name == 'Servicing Parts'  ? 'no-validation' : '' }}" {{ $helper->check($product->categories, $category->id) }} value="{{ $category->id }}" type="checkbox" id="{{ $category->name }}-{{ $category->id }}" name="category_id[]">
                           <span role="button">{{ $category->name }}</span>
                           <a href="{{ route('category.edit',['category'=>$category->id]) }}">
                              <i class="fa fa-pencil"></i> Edit</a>
                        </label>
                     </div>
                     @include('includes.edit_children',[ 'collections' => $product->categories, 'obj'=>$category,'space'=>'&nbsp;&nbsp;','model' => 'category','url' => 'category','name' => 'category_id', 'route' => 'category'])
                  </div>
                  @endforeach
               </div>
            </div>
         </div>

         <div class="card mt-4" id="category-filter-card">
            <div class="card-header p-3 pt-2">
               <div class="icon icon-lg icon-shape bg-gradient-dark shadow text-center border-radius-xl mt-n4 me-3 float-start">
                  <i class="material-symbols-outlined">filter_alt</i>
               </div>
               <div>
                  <h6 class="mb-0">Category Filters</h6>
                  <small class="text-muted">Options change automatically when you select a category.</small>
               </div>
            </div>
            <div id="category-filter-options-container">
               <div class="text-center py-4 px-3 text-muted">
                  <p class="text-sm mb-0">Select a category to see its product filters.</p>
               </div>
            </div>
         </div>


         <div class="card mt-4">
            <div class="card-header p-3 pt-2">
               <div class="icon icon-lg icon-shape bg-gradient-dark shadow text-center border-radius-xl mt-n4 me-3 float-start">
                  <i class="material-symbols-outlined">list</i>
               </div>
               <h6 class="mb-0">Related Products</h6>
            </div>
            <div class="material-datatables">
               <div class="categories fw-bold  text-sm text-danger px-4 "></div>

               <div class="well well-sm pb-5" style="height: 250px; background-color: #fff; color: black; overflow: auto;">
                  <div class="row p-attr">
                     <div class="col-md-12">
                        <div class="form-group py-2 px-3">

                           <div class="input-group input-group-outline">
                              <input name="search_products" type="text" value="" placeholder="Search" class="search_products form-control">
                           </div>
                           <div class="search_product">
                              <table id="datatables" class="table table-striped table-shopping table-no-bordered table-hover" cellspacing="0" width="100%" style="width:100%">
                                 <tbody id="related_products"></tbody>
                              </table>
                           </div>
                           <span class="material-input"></span>
                        </div>
                     </div>

                     <div class="col-sm-12">
                        <table id="datatables" class="table table-striped table-shopping table-no-bordered table-hover" cellspacing="0" width="100%" style="width:100%">
                           <thead>
                              <tr>
                                 <td>
                                 </td>

                                 <td class="text-left"> Product Name</td>
                                 <!-- <td class="text-left"> Sort Order</td> -->
                                 <td class="text-left"> Action</td>
                              </tr>
                           </thead>
                           <tbody class="related_products">
                              @foreach($product->related_products as $related_product)
                              <tr class="">
                                 <td class="">
                                    <div class="checkbox">
                                       <label>
                                          <input type="checkbox" name="po[{{ $related_product->id }}]" value="{{ $related_product->related_id }}" disabled checked />
                                       </label>
                                    </div>
                                 </td>
                                 <td class="text-left p">
                                    <a class="#" href="#"> {{ optional($related_product->product)->name }}</a>
                                 </td>

                                 <td class="text-left"><a class="remove_related_product" href="/admin/related_products/{{ $related_product->id }}"><i class="fa fa-trash"></i> Delete</a></td>
                              </tr>
                              @endforeach
                           </tbody>
                        </table>
                     </div>

                  </div>
               </div>
            </div>
         </div>
      </div>
   </div>
</form>
@endsection
@section('page-scripts')
<script src="{{ asset('ckeditor/ckeditor.js') }}"></script>
<script src="{{ asset('backend/products.js') }}"></script>
<script src="{{ asset('backend/product-image-layout.js').'?v='.filemtime(public_path('backend/product-image-layout.js')) }}" defer></script>
@stop
@section('inline-scripts')

@include('admin.products.category_filter_script', ['product' => $product])

if (document.getElementById('editor')) {
var quill = new Quill('#editor', {
theme: 'snow' // Specify theme in configuration
});
}

if (document.querySelector('.datetimepicker')) {
flatpickr('.datetimepicker', {
allowInput: true
}); // flatpickr
}
@stop