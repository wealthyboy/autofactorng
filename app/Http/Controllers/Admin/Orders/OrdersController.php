<?php

namespace App\Http\Controllers\Admin\Orders;

use App\DataTable\Table;
use App\Exports\OrdersExport;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

use App\Models\Order;
use App\Models\User;
use App\Models\SystemSetting;
use App\Models\OrderedProduct;
use App\Http\Controllers\Controller;
use App\Http\Helper;
use App\Mail\OrderReceipt;
use Illuminate\Support\Facades\Notification;
use App\Notifications\OrderStatusNotification;
use App\Mail\ReviewMail;
use App\Models\Activity;
use App\Models\Error;
use App\Models\OrderStatus;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use App\Observers\ProductObserver;
use App\Mail\TestMail;

use Carbon\Carbon;


class OrdersController extends Table
{

	public $link = '/admin/orders';

	public $deleted_names = 'name';

	public $deleted_specific = 'locations';

	public function __construct()
	{
		parent::__construct();
		$this->middleware(\App\Http\Middleware\PreventDuplicateOfflineOrder::class)->only('store');
	}

	public function builder()
	{
		return Order::with([
			'user:id,name,last_name,email,phone_number',
			'orderEmail:id,order_id,fullname,email',
		])->has('ordered_products');
	}

	public function index()
	{

		$orders = $this->builder()
			->latest('created_at')
			->paginate(150);
		$orders = $this->getColumnListings(request(), $orders);

		return view('admin.orders.index', compact('orders'));
	}

	public function export(Request $request)
	{
		User::canTakeAction(User::canAccessExport);
		$selected = null;
		if ($request->isMethod('post')) {
			$selected = $request->validate([
				'selected' => 'required|array|min:1|max:150',
				'selected.*' => 'required|integer|min:1|distinct',
			], ['selected.required' => 'Select at least one order to export.'])['selected'];
		}

		return Excel::download(new OrdersExport($selected), 'orders.csv', \Maatwebsite\Excel\Excel::CSV);
	}

	public function invoice($id)
	{
		$order = Order::with('ordered_products')->findOrFail($id);
		$setting = Setting::first();
		$sub_total = $this->subTotal($order);
		$summaries = [];
		$summaries['Sub-Total'] = Helper::currencyWrapper($sub_total);
		$summaries['Discount'] = '';
		$summaries['discount_value'] = 'Discount';


		if ($order->coupon) {
			$coupon = $order->voucher();

			if ($coupon) {
				if ($coupon->is_fixed) {
					$summaries['Discount'] = '-₦' . number_format((float) $coupon->amount);
				} else {
					$summaries['Discount'] = '-₦' . number_format(((float) $coupon->amount / 100) * (float) $sub_total);
				}
			}
		}

		if ($order->discount) {
			if ($order->percentage_type == 'percentage') {
				$summaries['Discount'] = '-₦' . number_format(((float) $order->discount / 100) * (float) $sub_total);
			} else {
				$summaries['Discount'] = '-₦' . number_format((float) $order->discount);
			}
		}

		$no_card = true;
		$summaries['Shipping'] = Helper::currencyWrapper($order->shipping_price);
		$summaries['Heavy Item Charge'] = Helper::currencyWrapper($order->heavy_item_price);
		$summaries['Total'] = Helper::currencyWrapper($order->total);
		$objs = $this->showData($id);
		return view('admin.orders.invoice', compact('no_card', 'summaries', 'objs', 'sub_total', 'setting', 'order'));
	}



	public function store(Request $request)
	{
		$validated = $request->validate([
			'category' => 'required|in:private,business,indrive',
			'discount' => 'required_with:percentage_type|nullable|numeric',
			'state' => 'nullable|string|max:255',
			'city' => 'nullable|string|max:255',
			'address_2' => 'nullable|string|max:255',
			'postcode' => 'nullable|string|max:255',
			'shipping_country' => 'nullable|string|max:255',
			'shipping_email' => 'nullable|email|max:255',
		], [
			'category.required' => 'Please choose a customer type.',
			'category.in' => 'Please choose a valid customer type.',
		]);

		$inv = substr(rand(100000, time()), 0, 7);

		//dd($request->all());
		$email = explode(',', $request->email);
		$user = User::where('email', $email[0])->first();
		$input = $request->except('_token', '_submission_id', 'shipping_details', 'shipping_email', 'address_2', 'postcode', 'shipping_country');
		$input['invoice'] = $inv;
		$input['order_type'] = "Offline";
		$requestedCategory = strtolower((string) $validated['category']);
		$input['category'] = $requestedCategory;
		$input['is_indrive_order'] = $input['category'] === 'indrive';
		$input['source_channel'] = $input['category'] === 'indrive' ? 'indrive' : null;
		$input['user_id'] = null !== $user ? $user->id : null;
		$input['status'] = "Confirmed";
		$order = new Order;
		$order->fill($input);
		$order->shipping_details = [
			'email' => $validated['shipping_email'] ?? null,
			'address_2' => $validated['address_2'] ?? null,
			'postcode' => $validated['postcode'] ?? null,
			'country' => $validated['shipping_country'] ?? null,
		];
		$submission = $request->input('_submission_id');
		if ($submission) {
			$order->offline_submission_key = hash('sha256', $request->user()->id.':'.strtolower($submission));
		}
		try {
			$order->save();
		} catch (QueryException $exception) {
			if ($submission && Order::where('offline_submission_key', $order->offline_submission_key)->exists()) {
				return redirect()->route('admin.orders.index')
					->with('success', 'This order has already been submitted. Please check the order list.');
			}
			throw $exception;
		}

		$this->subscribeToMailchimp($request->email, $request->first_name, $request->last_name);


		foreach (Order::$statuses as $key => $status) {
			$order_status = new OrderStatus();
			$order_status->is_updated = false;
			$order_status->status = $status;
			$order_status->order_id = $order->id;
			$order_status->save();
		}



		$order_status = OrderStatus::where(['status' => 'Confirmed', 'order_id' => $order->id])->first();

		if (null !== $order_status) {
			$order_status->is_updated = true;
			$order_status->save();
		}

		$total = [];


		foreach ($input['products']['product_name'] as $key => $v) {
			$selectedProductId = data_get($input, 'products.product_id.' . $key);
			$product = $selectedProductId ? Product::find($selectedProductId) : null;

			if (! $product) {
				$product = Product::where('slug', str_slug($v))->first();
			}

			$OrderedProduct = new OrderedProduct;
			$OrderedProduct->product_name = $v;
			$OrderedProduct->product_id = optional($product)->id;
			$OrderedProduct->order_id = $order->id;
			$OrderedProduct->quantity = $input['products']['quantity'][$key];
			$OrderedProduct->tracker = rand(100000, time());
			$OrderedProduct->price = $input['products']['price'][$key];
			$OrderedProduct->total = $input['products']['price'][$key] * $input['products']['quantity'][$key];
			$total[] = $input['products']['price'][$key] * $input['products']['quantity'][$key];
			$OrderedProduct->save();
			$name = $input['products']['product_name'][$key];
			$qty = $input['products']['quantity'][$key];

			if (null !== $product && $product->quantity > 0) {

				$newQuantity = $product->quantity - $qty;
				$product->quantity = $newQuantity >= 0 ? $newQuantity : 0;
				ProductObserver::$context = [
					'order_id' => $order->invoice,
					'user_id' => auth()->id()
				];

				$product->save();
			}

			$spreedSheetData = [
				'invoice_number' => $inv,
				'customer_name' => $request->first_name,
				'order_type' => Order::sheetOrderType($order->order_type),
				'item' => $v,
				'quantity' => $qty,
				'unit_price' => $OrderedProduct->price,
				'location' => $request->address,
				'customer_care' => '',
				'procurment' => '',
				'order_status' => '',
				'Delivery_type' => '',
				'delivery_date' => '',
			];

			//dd($spreedSheetData);

			\Dispatch(new \App\Jobs\AppendOrderRowJob($spreedSheetData, "!A1:Z1000"));
		}

		$sub_total = array_sum($total);
		$shipping = $request->shipping_price;
		$heavy_or_large_item = $request->heavy_item_price;


		if ($request->percentage_type == 'percentage') {
			$new_total = ($request->discount * $sub_total) / 100;
			$new_total = $sub_total - $new_total;
			$total = $new_total + $shipping;
			$total = $total + $heavy_or_large_item;
		}

		if ($request->percentage_type == 'fixed') {
			$total = $sub_total + $shipping  + $heavy_or_large_item;
			$total = $total - $request->discount;
		}

		if (!$request->filled('percentage_type')) {
			$total = array_sum($total) + $shipping  + $heavy_or_large_item;
		}

		$order->total = is_array($total) ? array_sum($total)  : $total;
		$order->save();

		$spreedSheetData = [
			'invoice_number' => $order->invoice,
			'customer_name' => $request->first_name,
			'total' => 	$order->total,
			'order_type' => 'offline',
			'customer_level' => Order::isReturningCustomer($order) ? 'Returning' : 'New',
			'customer_type' => ucfirst($order->category ?: 'private'),
		];


		\Dispatch(new \App\Jobs\AppendPendingOrderRow($spreedSheetData, "!A 1:Z1000"));
		$order->heavy_item_price = $request->heavy_item_price ?? '---';

		if ($order->coupon) {
			$order->coupon_value = '-₦' . number_format(
				(optional($order->voucher())->amount / 100) * $sub_total
			);
			$order->coupon = optional($order->voucher())->amount . '% Discount';
		} else {
			if ($order->discount) {
				if ($order->percentage_type == 'percentage') {
					$order->coupon = $order->discount . '% Discount';
					$order->coupon_value = number_format(($order->discount  / 100) * $sub_total);
				} else {
					$order->coupon = 'Discount';
					$order->coupon_value = number_format($order->discount);
				}
			} else {
				$order->coupon = 'Coupon';
				$order->coupon_value = '----';
			}
		}

		$order->discount = $order->coupon_value;
		$coupon_value = $order->coupon_value != "" ? $order->coupon_value : "₦0.0";

		try {
			$user = User::find(1);
			$when = now()->addMinutes(5);
			$order->full_name = $request->first_name;
			Mail::to($request->email)
				->bcc('order@autofactorng.com')
				->queue(new OrderReceipt($order, null, null, $sub_total, $coupon_value));
		} catch (\Throwable $th) {
			Log::info("Mail erghror :" . $th);
			Log::info("Custom error :" . $th);
			$err = new Error();
			$err->error = $th->getMessage();
			$err->save();
		}



		// Send Mail
		(new Activity)->put("Added a new order with email and phone number  " . $request->email . ' and ' . $request->phone_number);

		//DB::commit();
		return  redirect()->route('admin.orders.index');
		//} catch (\Throwable $th) {

		//dd($th);
		//DB::rollBack();
		return  redirect()->route('admin.orders.index')->with('errors', 'Something went wrong');
		//}
	}


	protected function subscribeToMailchimp($email, $firstName = null, $lastName = " jacky")
	{
		if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
			return;
		}

		//dd($email, $firstName, $lastName);

		$list_id = config('services.mailchimp.list');
		$api_key = config('services.mailchimp.secret');
		if (!$list_id || !$api_key) {
			return;
		}



		$data_center = substr($api_key, strpos($api_key, '-') + 1);
		$url = 'https://' . $data_center . '.api.mailchimp.com/3.0/lists/' . $list_id . '/members';

		$json = json_encode([
			'email_address' => $email,
			'status' => 'subscribed',
			'merge_fields' => [
				'FNAME' => $firstName ?: '',
				'LNAME' => $lastName ?: '',
			],
		]);

		try {
			$ch = curl_init($url);
			curl_setopt($ch, CURLOPT_USERPWD, 'user:' . $api_key);
			curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
			curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
			curl_setopt($ch, CURLOPT_TIMEOUT, 10);
			curl_setopt($ch, CURLOPT_POST, 1);
			curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
			curl_setopt($ch, CURLOPT_POSTFIELDS, $json);
			$result = curl_exec($ch);
			$status_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
			curl_close($ch);

			// Ignore already subscribed errors and continue
			if ($status_code === 400 && str_contains($result, 'is already a list member')) {
				return;
			}
		} catch (\Throwable $e) {
			Log::info('Mailchimp subscribe failed: ' . $e->getMessage());
		}
	}

	public function normalise($s)
	{
		// 1. convert to plain ASCII spaces
		$s = str_replace("\u{00A0}", ' ', $s);   // non‑breaking space -> space

		// 2. collapse multiple spaces
		$s = preg_replace('/\s+/u', ' ', $s);

		// 3. trim and lowercase
		return strtolower(trim($s));
	}


	static function appendOrderRow(
		array  $data,
		string $sheetName        = 'SHEET1',
		string $valueInputOption = 'RAW',        // or USER_ENTERED
		string $insertDataOption = 'OVERWRITE'   // or INSERT_ROWS
	): void {

		/* ----------------------------------------------------------
     | 1. Build the row you want to append (7 columns A‑G)
     * ----------------------------------------------------------*/
		$row = [
			Carbon::now()->format('Y-m-d'),  // Date → A
			$data['order_id'] ?? '',    // Order No → B
			$data['customer_name'] ?? '',    // Customer  → C
			$data['item'] ?? '', // Item      → D
			(int) ($data['quantity'] ?? 0),   // Qty → E
			(float) ($data['unit_price']  ?? 0),   // Price → F
			$data['location']      ?? '',    // Location  → G
			null,
			null,
			null,
			null,
			null,
			null,


		];

		/* ----------------------------------------------------------
     | 2. Boot the Google Sheets client (service‑account JSON)
     * ----------------------------------------------------------*/
		$client = new Google_Client();
		$client->setApplicationName('My Sheets App');
		$client->setScopes([Google_Service_Sheets::SPREADSHEETS]);
		$client->setAuthConfig(storage_path('app/google/credentials.json'));

		$service = new Google_Service_Sheets($client);

		/* ----------------------------------------------------------
     | 3. Append the row
     * ----------------------------------------------------------*/
		$spreadsheetId = config('services.sheets.client_id'); // add this key to services.php

		$body   = new Google_Service_Sheets_ValueRange([
			'values' => [$row],          // MUST be 2‑D
		]);

		$params = [
			'valueInputOption' => $valueInputOption,  // RAW or USER_ENTERED
			'insertDataOption' => $insertDataOption,  // OVERWRITE or INSERT_ROWS
		];



		// Using the sheet (tab) name as the range is fine for append()
		$service->spreadsheets_values
			->append($spreadsheetId, $sheetName, $body, $params);
	}

	public function routes()
	{
		return [
			'edit' =>  [
				'admin.orders.edit',
				'order'
			],
			'update' => null,
			'show' =>  [
				'admin.orders.show',
				'order'
			],
			'destroy' =>  [
				'admin.orders.destroy',
				'order'
			],
			'create' => [
				'admin.orders.create'
			],
			'index' => null
		];
	}

	public function unique()
	{
		return [
			'show' => true,
			'right' => false,
			'edit' => false,
			'search' => true,
			'add' => true,
			'delete' => false,
			'destroy' => true,
			'export_orders' => true,
			'order' => true,
			'show_checkbox' => true
		];
	}

	public static function order_status()
	{
		return [
			"Processing",
			"Refunded",
            "Pickup",
			"Shipped",
			"Delivered"
		];
	}

	public function edit($id)
	{
		User::canTakeAction(User::canCreate);

		$order = Order::with(['user', 'orderEmail', 'address.address_state.parent'])->findOrFail($id);
		$customerDetails = $this->customerDetailsForOrder($order);
		$shippingAddress = optional($order->getRelation('address'));
		$orderEmail = optional($order->orderEmail);
		$customer = optional($order->user);

		// Prefill the repeat-order form with the original order's shipping details.
		$order->address = $order->address ?: ($shippingAddress->address ?: $orderEmail->address);
		$order->state = $order->state ?: $shippingAddress->state;
		$order->city = $order->city ?: $shippingAddress->city;
		$order->first_name = trim($order->fullName())
			?: trim($shippingAddress->first_name . ' ' . $shippingAddress->last_name)
			?: trim((string) $orderEmail->fullname)
			?: trim($customer->name . ' ' . $customer->last_name);
		$order->last_name = '';

		$shippingDetails = $order->shipping_details;
		$linkedPhone = $shippingAddress->phone_number;
		if ($shippingDetails === null && strtolower((string) $order->order_type) === 'online') {
			// Older online orders stored the account phone even when checkout had a shipping number.
			$order->phone_number = $linkedPhone ?: $order->phone_number;
		}
		$order->phone_number = $order->phone_number ?: ($linkedPhone ?: ($orderEmail->phone ?: $customer->phone_number));
		$shippingDetails = $shippingDetails ?? [
			'email' => $shippingAddress->email ?: ($orderEmail->email ?: $order->email),
			'address_2' => $shippingAddress->address_2,
			'postcode' => $shippingAddress->postcode,
			'country' => $shippingAddress->shippingCountry(),
		];

		$order->email = $customerDetails['email'];
		$order->payment_type = $customerDetails['payment_type'];
		$order->category = $customerDetails['category'];

		$statuses = static::order_status();

		return view('admin.orders.create', compact('order', 'statuses', 'shippingDetails'));
	}

	private function customerDetailsForOrder(Order $order): array
	{
		$user = $order->user;
		$orderEmail = $order->orderEmail;

		if ($user) {
			$category = $order->category ?: 'private';

			if ($user->is_indrive_customer) {
				$category = 'indrive';
			} elseif (in_array($user->customer_status, ['private', 'business'], true)) {
				$category = $user->customer_status;
			}

			return [
				'email' => $user->email ?: $order->email,
				'payment_type' => $order->payment_type ?: optional($orderEmail)->payment,
				'category' => $category,
			];
		}

		if ($orderEmail) {
			return [
				'email' => $orderEmail->email ?: $order->email,
				'payment_type' => $orderEmail->payment ?: $order->payment_type,
				'category' => $order->category ?: 'private',
			];
		}

		return [
			'email' => $order->email,
			'payment_type' => $order->payment_type,
			'category' => $order->category ?: 'private',
		];
	}


	public function show($id)
	{

		$order = Order::find($id);
		// load product relation for ordered products so admin table can show images
		$order->loadMissing('ordered_products.product');
		$statuses = static::order_status();
		$sub_total = $this->subTotal($order);
		$ordered_products = $order->ordered_products()->with('product')->paginate(200);
		$orders = (new OrderedProduct())->getListingData($ordered_products);
		$summaries = [];
		$summaries['Sub-Total'] =  Helper::currencyWrapper($sub_total);

		//dd($order->is_fixed);

		if ($order->coupon) {
			$coupon = $order->voucher();

			if (!$coupon->is_fixed) {
				$summaries[optional($order->voucher())->amount . ' % Discount'] =  '-₦' . number_format((optional($order->voucher())->amount / 100) * $sub_total);
			}

			if ($coupon->is_fixed) {
				$summaries['-' . optional($order->voucher())->amount . ' Deducted'] =  '₦' .  number_format($sub_total - $order->voucher()->amount);
			}
		}

		if ($order->discount) {
			$summaries['Discount'] = $order->percentage_type == 'percentage' ? $order->discount . '  % off'  :  '-' . $order->discount;
		}



		$summaries['Shipping'] = Helper::currencyWrapper($order->shipping_price);
		$summaries['Heavy Item Charge'] = Helper::currencyWrapper($order->heavy_item_price);
		$summaries['Total'] = Helper::currencyWrapper($order->total);
		$objs = $this->showData($id);
		$no_card = false;

		return view('admin.orders.show', compact('objs', 'no_card', 'summaries', 'orders', 'statuses', 'order', 'sub_total'));
	}


	public function showData($id)
	{
		$obj =  $this->builder->find($id);
		$user = optional($obj)->user;

		return [
			'customer' => [
				"Full Name" => null !== $user ?  optional($user)->fullname() :  optional($obj)->fullName(),
				"Customer Class" => null !== $user ? optional($user)->customer_class : '---',
				"Phone Number" =>  null !== $user ?  optional($user)->phone_number :  optional($obj)->phone_number,
				"Email" => null !== $user ?  optional($user)->email :  optional($obj)->email,
				"Date Joined" => optional(null !== $user ? $user->created_at : optional($obj)->created_at)->format('d-m-y') ?? '---',
			],
			'Order' => [
				"Date Added" => $obj->created_at,
				"Payment Type" => $obj->payment_type,
				"Category" => ucfirst($obj->category ?: 'private'),
				"Fulfillment" => optional($obj)->isPickup() ? 'Pickup' : 'Delivery',
                "Zone" => $obj->zone ?: '---',
				"Shipping" => Helper::currencyWrapper($obj->shipping_price),
				"Ip Address" => optional($obj)->ip ?? '---',
				"Referer" => optional($obj)->referer ?? '---',
			],
		];
	}


	public function create(Request $request)
	{
		User::canTakeAction(User::canCreate);
		return view('admin.orders.create');
	}

	public function searchProducts(Request $request)
	{
		$term = trim((string) $request->query('q', ''));

		if (mb_strlen($term) < 2) {
			return response()->json([]);
		}

		$products = Product::query()
			->with(['images', 'categories.discount'])
			->where(function ($query) use ($term) {
				$query->where('name', 'like', '%' . $term . '%')
					->orWhere('product_name', 'like', '%' . $term . '%')
					->orWhere('sku', 'like', '%' . $term . '%')
					->orWhere('barcode', 'like', '%' . $term . '%');

				if (ctype_digit($term)) {
					$query->orWhere('id', (int) $term);
				}
			})
			->orderBy('name')
			->limit(20)
			->get();

		return response()->json($products->map(function (Product $product) {
			return [
				'id' => $product->id,
				'name' => $product->name ?: $product->product_name ?: 'Unnamed product',
				'sku' => $product->sku ?: $product->barcode,
				'quantity' => max(0, (int) $product->quantity),
				'price' => round((float) $product->current_price, 2),
				'image' => $product->image_m,
			];
		})->values());
	}


	public function subTotal($order)
	{
		$total = DB::table('ordered_products')->select(DB::raw('SUM(ordered_products.price*ordered_products.quantity) as items_total'))->where('order_id', $order->id)->get();
		return $sub_total = $total[0]->items_total ?? '0.00';
	}

	public function updateStatus(Request $request)
	{
		Order::whereIn('status', ['0'])->delete();

		//status == delivered
		if ($request->value == 'Cancelled') {
			$order = Order::find($request->id);
			$order->is_cancelled = true;
			$order->status = $request->value;
			$order->save();
			return response()->json($order, 200);
		}

		if ($request->value == 'Processing') {
			$order_statuses = OrderStatus::where(['order_id' => $request->id])->where('status', '!=', 'Confirmed')->get();
			if (null !== $order_statuses) {
				foreach ($order_statuses as $order_status) {
					$order_status->is_updated = false;
					$order_status->save();
				}
			}

			$order_status = OrderStatus::where(['order_id' => $request->id])->where('status', '=', 'Processing')->first();

			if (null !== $order_status) {
				$order_status->is_updated = true;
				$order_status->save();
			}
		}

		if ($request->value == 'Delivered') {
			$order_statuses = OrderStatus::where('order_id', $request->id)->get();
			if (null !== $order_statuses) {
				foreach ($order_statuses as $order_status) {
					$order_status->is_updated = true;
					$order_status->save();
				}
			}
		}


		if ($request->value == 'Confirmed') {
			$order_statuses = OrderStatus::where('order_id', $request->id)->get();
			if (null !== $order_statuses) {
				foreach ($order_statuses as $order_status) {
					$order_status->is_updated = false;
					$order_status->save();
				}
			}

			$order_status = OrderStatus::where(['order_id' => $request->id])->where('status', '=', 'Confirmed')->first();
			if (null !== $order_status) {
				$order_status->is_updated = true;
				$order_status->save();
			}
		}

		if ($request->value == 'Delivered') {
			$order_statuses = OrderStatus::where('order_id', $request->id)->get();
			if (null !== $order_statuses) {
				foreach ($order_statuses as $order_status) {
					$order_status->is_updated = true;
					$order_status->save();
				}
			}

			$order_status = OrderStatus::where(['order_id' => $request->id])->where('status', '=', 'Delivered')->first();

			if (null !== $order_status) {
				$order_status->is_updated = true;
				$order_status->save();
			}
		}

		if ($request->value == 'Shipped') {
			$order_statuses = OrderStatus::where(['order_id' => $request->id])->where('status', '!=', 'Delivered')->get();
			if (null !== $order_statuses) {
				foreach ($order_statuses as $order_status) {
					$order_status->is_updated = true;
					$order_status->save();
				}
			}


			$order_status = OrderStatus::where('order_id', $request->id)->where('status', '=', 'Delivered')->first();

			if (null !== $order_status) {
				$order_status->is_updated = false;
				$order_status->save();
			}

			$order_status = OrderStatus::where(['order_id' => $request->id])->where('status', '=', 'Shipped')->first();
			if (null !== $order_status) {
				$order_status->is_updated = true;
				$order_status->save();
			}
		}


		if ($request->value == 'Processing') {
			$order_statuses = OrderStatus::where(['order_id' => $request->id])->where('status', '!=', 'Confirmed')->get();
			if (null !== $order_statuses) {
				foreach ($order_statuses as $order_status) {
					$order_status->is_updated = false;
					$order_status->save();
				}
			}


			$order_status = OrderStatus::where(['order_id' => $request->id])->where('status', '=', 'Processing')->first();
			if (null !== $order_status) {
				$order_status->is_updated = true;
				$order_status->save();
			}
		}







		// $orderStatus = OrderStatus::updateOrCreate(
		// 	['status' =>  request('value'), 'order_id' => request('id')],
		// 	['status' => $request->value, 'is_updated' => 1]
		// );
		// $orderStatus->status = $request->value;
		// $orderStatus->order_id = $request->id;
		// $orderStatus->is_updated = 1;
		// $orderStatus->save();

		$order = Order::find($request->id);
		if ($request->column == 'Dispatch') {
			$order->dispatch =  $request->value;
		}

		if ($request->column == 'Status') {
			$order->status =  $request->value;
			$order->is_cancelled = false;
		}

		$order->save();
		return $order;
	}


	public function updateOrderStatus(Request $request)
	{
		if ($request->message_type == 1) {
			$user = User::find($request->id);
			Notification::route('mail', $user->email)
				->notify(new OrderStatusNotification($user, $request));
		} else {
			try {
				$order = Order::find($request->orderId);
				$when = now()->addMinutes(5);
				\Mail::to($order->user->email)->send(new ReviewMail($request, $order));
			} catch (\Throwable $th) {
				dd($th);
				\Log::info("Mail error :" . $th);
			}
		}
	}


	public function dispatchNote(Request $request, $id)
	{
		$page_title = 'Dispatch Note';
		$order =  Order::find($id);
		return view('admin.dispatch.index', compact('order', 'page_title'));
	}
}
