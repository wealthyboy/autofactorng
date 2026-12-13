<?php

namespace App\Models;

use App\Http\Helper;
use App\Jobs\ReviewProduct;
use App\Mail\OrderReceipt;
use App\Models\AbandonedCart;

use App\Models\PendingReview;


use App\Traits\ColumnFillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Revolution\Google\Sheets\Facades\Sheets;
use Carbon\Carbon;
use Google_Client;
use Google_Service_Sheets;
use Google_Service_Sheets_ValueRange;
use App\Observers\ProductObserver;
use Illuminate\Support\Facades\Mail;
use App\Notifications\ProductReviewNotification;

class Order extends Model
{
	use HasFactory, ColumnFillable;

	public const PICKUP_ADDRESS = 'Tapa House, Imam Dauda Street, Off Eric Moore, Surulere Lagos.';

	public $appends = ['ship_price'];

	protected $casts = [
		'is_indrive_order' => 'boolean',
		'shipping_details' => 'array',
	];

	public static $statuses = [
		"Confirmed" => "Confirmed",
		"Cancelled" => "Cancelled",
		"Processing" => "Processing",
		"Shipped" => "Shipped",
		"Delivered" => "Delivered",
	];

	protected $fillable = [
		'allow_review',
	];

	public function ordered_products()
	{
		return $this->hasMany(OrderedProduct::class)
			->orderByRaw('CASE WHEN sort_order IS NULL THEN 1 ELSE 0 END')
			->orderBy('sort_order')
			->orderBy('id');
	}

	public function tickets()
	{
		return $this->hasMany(Ticket::class);
	}

	public function user()
	{
		return $this->belongsTo(User::class);
	}

	public function scopeIndrive($query)
	{
		return $query->where(function ($q) {
			if (Schema::hasColumn('orders', 'category')) {
				$q->where('category', 'indrive')
					->orWhere('is_indrive_order', true);
			} else {
				$q->where('is_indrive_order', true);
			}
		});
	}


	public function pending_reviews()
	{
		return $this->hasMany(PendingReview::class);
	}


	public function address()
	{
		return $this->belongsTo(Address::class);
	}

	public function shippingContact(): array
	{
		$this->loadMissing(['address', 'orderEmail']);
		// The order also has an address column, so read the relationship explicitly.
		$address = optional($this->getRelation('address'));
		$address->loadMissing('address_state.parent');
		$orderEmail = optional($this->orderEmail);
		$snapshot = $this->shipping_details;
		$savedName = trim($this->fullName());
		$linkedName = trim($address->first_name . ' ' . $address->last_name) ?: trim((string) $orderEmail->fullname);
		$linkedPhone = $address->phone_number ?: $orderEmail->phone;

		// Legacy checkout could copy the account name and phone into the order.
		$preferLinkedContact = $snapshot === null && strtolower((string) $this->order_type) !== 'offline' && !$this->isPickup();

		return [
			'name' => $preferLinkedContact ? ($linkedName ?: $savedName) : ($savedName ?: $linkedName),
			'phone_number' => $preferLinkedContact ? ($linkedPhone ?: $this->phone_number) : ($this->phone_number ?: $linkedPhone),
			'address' => $this->address ?: ($address->address ?: $orderEmail->address),
			'city' => $this->city ?: $address->city,
			'state' => $this->state ?: $address->state,
		] + ($snapshot ?? [
			'email' => $address->email ?: ($orderEmail->email ?: $this->email),
			'address_2' => $address->address_2,
			'postcode' => $address->postcode,
			'country' => $address->shippingCountry(),
		]);
	}

	public function isPickup()
	{
		$zone = strtolower(trim((string) $this->zone));

		return strtolower(trim((string) $this->status)) === 'pickup'
            || $zone === 'pickup'
			|| ($zone === '' && strtolower((string) $this->order_type) === 'online' && (float) $this->shipping_price === 0.0);
	}

	public function pickupAddress()
	{
		return self::PICKUP_ADDRESS;
	}

	public static function orderReviewNotiication($order)
	{
		return null;
	}

	public static function checkout($input, $payment_method, $ip, $carts, $user)
	{

		$order = new self;
		$cart  = new Cart();
		$inv = substr(rand(100000, time()), 0, 7);

		$shippingAddress = optional($user->active_address);
		$order->user_id = $user->id;
		$order->address_id = $shippingAddress->id;
		$order->coupon = $input['coupon'] ?? null;
		$isPickup = data_get($input, 'delivery_option') === 'pickup' || data_get($input, 'zone') === 'Pickup';
		$order->heavy_item_price = $isPickup ? 0 : data_get($input, 'heavy_item_price');
		$order->status = 'Confirmed';
		$order->shipping_price = $isPickup ? 0 : data_get($input, 'shipping_price');
		$order->invoice = $inv;
		$order->payment_type = $payment_method;
		$order->allow_review = 1;
		$order->total = $input['total'];
		$order->first_name = $isPickup ? ($shippingAddress->first_name ?: $user->name) : $shippingAddress->first_name;
		$order->last_name = $isPickup ? ($shippingAddress->last_name ?: $user->last_name) : $shippingAddress->last_name;
		$order->email = $user->email;
		$order->tracking = rand(100000, time());
		$order->order_type = "Online";
		$order->order_from = session('acquisition_source') ?: null;
		$order->is_indrive_order = (bool) ($user->is_indrive_customer || session('is_indrive_customer'));
		$order->category = $order->is_indrive_order
			? 'indrive'
			: (in_array($user->customer_status, ['private', 'business'], true) ? $user->customer_status : 'private');
		$order->source_channel = $order->is_indrive_order ? 'indrive' : session('acquisition_source');
		$order->indrive_driver_id = $order->is_indrive_order ? ($user->indrive_driver_id ?: session('indrive_driver_id')) : null;
		$order->phone_number = $shippingAddress->phone_number ?: $user->phone_number;
		$order->address = $shippingAddress->address;
		$order->city = $shippingAddress->city;
		$order->state = $shippingAddress->state;
		$order->shipping_details = [
			'email' => $shippingAddress->email ?: $user->email,
			'address_2' => $shippingAddress->address_2,
			'postcode' => $shippingAddress->postcode,
			'country' => $shippingAddress->shippingCountry(),
		];
		$order->zone = data_get($input, 'zone');
		if (! $order->zone && (float) data_get($input, 'shipping_price', 0) === 0.0 && data_get($input, 'delivery_option') === 'pickup') {
			$order->zone = 'Pickup';
		}
		$order->referer = $carts->first()->referer ?? null;
		$order->ip = $ip;
			if ($order->save()) {

					$staleOrderedProducts = $order->ordered_products()->get([
						'id',
						'order_id',
						'product_id',
						'product_name',
						'quantity',
						'price',
						'total',
					]);

					if ($staleOrderedProducts->isNotEmpty()) {
						Log::warning('order.checkout.clearing_stale_ordered_products', [
							'order_id' => $order->id,
							'invoice' => $order->invoice,
							'stale_ordered_products' => $staleOrderedProducts->toArray(),
						]);

						$order->ordered_products()->delete();
					}

					Log::info('order.checkout.started', [
						'order_id' => $order->id,
						'invoice' => $order->invoice,
					'user_id' => $user->id,
					'payment_method' => $payment_method,
					'input_total' => $input['total'] ?? null,
					'cart_rows' => $carts->map(function ($cart) {
						return [
							'id' => $cart->id,
							'product_id' => $cart->product_id,
							'quantity' => $cart->quantity,
							'price' => $cart->price,
							'total' => $cart->total,
							'remember_token' => $cart->remember_token,
							'user_id' => $cart->user_id,
						];
					})->values()->all(),
				]);
	
				$pending_review = new PendingReview;
			$pending_review->user_id = $order->user_id;
			$pending_review->order_id = $order->id;
			$pending_review->save();



			foreach (Order::$statuses as $key => $status) {
				if ($status === 'Cancelled') {
					continue; // Skip this status
				}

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


			foreach ($carts   as $cart) {

				$insert = [
					'order_id' => $order->id,
					'product_id' => $cart->product_id,
					'product_name' => optional($cart->product)->name,
					'quantity' => $cart->quantity,
					'tracker' => time(),
					'price' => $cart->price,
					'total' => $cart->quantity * $cart->price,
					'make' => $cart->make,
					'model' => $cart->model,
					'year' => $cart->year,
					'engine' => $cart->engine,
					'created_at' => \Carbon\Carbon::now()
				];

				$product = Product::find($cart->product_id);

				if ($product->quantity > 0) {

					$newQuantity = $product->quantity - $cart->quantity;
					$product->quantity = $newQuantity >= 0 ? $newQuantity : 0;
					ProductObserver::$context = [
						'order_id' => $order->invoice,
						'user_id'  => $user->id, // or auth()->id() if available
					];

					$product->save();

					// Reset context after save to avoid affecting other updates
					ProductObserver::$context = [];
				}

				$spreedSheetData = [
					'invoice_number' => $inv,
					'customer_name' => $order->first_name . ' ' . $order->last_name,
					'order_type' => self::sheetOrderType($order->order_type),
					'item' => optional($cart->product)->name,
					'quantity' => $cart->quantity,
					'unit_price' => $cart->price,
					'location' => optional(optional($user->active_address)->address_state)->name,
					'customer_care' => '',
					'procurment' => '',
					'order_status' => '',
					'delivery_type' => '',
					'delivery_date' => '',
				];


				\Dispatch(new \App\Jobs\AppendOrderRowJob($spreedSheetData, "!A1:Z1000"));

					Log::info('order.checkout.insert_ordered_product', [
						'order_id' => $order->id,
						'invoice' => $order->invoice,
						'cart_id' => $cart->id,
						'insert' => $insert,
					]);

					OrderedProduct::Insert($insert);
					$cart->status = 'paid';
					$cart->delete();
				}

				Log::info('order.checkout.completed', [
					'order_id' => $order->id,
					'invoice' => $order->invoice,
					'ordered_products' => $order->ordered_products()->get([
						'id',
						'order_id',
						'product_id',
						'product_name',
						'quantity',
						'price',
						'total',
					])->toArray(),
				]);
	
				$abandonedQuery = AbandonedCart::query()
					->where('user_id', $user->id)
					->where('recovered', false);

				$checkoutCartToken = optional($carts->first())->remember_token;
				if ($checkoutCartToken) {
					$abandonedQuery->where(function ($query) use ($checkoutCartToken) {
						$query->where('cart_token', $checkoutCartToken)
							->orWhereNull('cart_token');
					});
				}

				// Keep the checkout row as recovered history instead of deleting it.
				$abandonedQuery->update([
					'recovered' => true,
					'recovered_at' => now(),
				]);
		}


		$spreedSheetData = [
			'invoice_number' => $order->invoice,
			'customer_name' => $order->first_name . ' ' . $order->last_name,
			'total' => $input['total'],
			'order_type' => 'online',
			'customer_level' => self::isReturningCustomer($order) ? 'Returning' : 'New',
			'customer_type' => ucfirst($order->category ?: 'private'),
		];

		\Dispatch(new \App\Jobs\AppendPendingOrderRow($spreedSheetData, "!A1:Z1000"));


		try {
			$delay = now()->addMinutes(10);
		} catch (\Throwable $th) {
			throw $th;
		}



		return $order;
	}


	static function formatPhoneNumberForWhatsApp(string $phone): string
	{
		// Remove all spaces or special characters
		$phone = preg_replace('/\D/', '', $phone);

		// If it starts with '0', remove the zero
		if (str_starts_with($phone, '0')) {
			$phone = substr($phone, 1);
		}

		// Add '234' if it doesn't already start with it
		if (!str_starts_with($phone, '234')) {
			$phone = '234' . $phone;
		}

		return $phone;
	}


	static function sendWhatsAppMessage($to, $name)
	{
		$accessToken = config('services.whatsapp.access_token');
		$phoneNumberId = config('services.whatsapp.phone_number_id');
		$version = config('services.whatsapp.api_version');

		$url = "https://graph.facebook.com/{$version}/{$phoneNumberId}/messages";

		$response = Http::withToken($accessToken)
			->withHeaders([
				'Content-Type' => 'application/json',
			])
			->post($url, [
				'messaging_product' => 'whatsapp',
				'to' => $to,
				'type' => 'template',
				'template' => [
					'name' => 'delivery_update_4', // use your actual template name
					'language' => [
						'code' => 'en_US'
					],
					'components' => [
						[
							'type' => 'body',
							'parameters' => [
								['type' => 'text', 'text' => $name] // Replaces {{1}}
							]
						]
					]
				]
			]);

		return $response->json($response);
	}




	static function appendPendingOrderRow(
		array $data,
		string $sheetName = 'Pending Payment NEW!A:G',
		string $valueInputOption = 'RAW'
	) {
		$client = new Google_Client();
		$client->setApplicationName('My Sheets App');
		$client->setScopes([Google_Service_Sheets::SPREADSHEETS]);
		$client->setAuthConfig(storage_path('app/google/credentials.json'));

		$service = new Google_Service_Sheets($client);
		$spreadsheetId = config('services.sheets.client_id_2');

		// 1️⃣ Get the sheet name (without !A:G)
		$sheetTab = explode('!', $sheetName)[0];

		// 2️⃣ Get existing values in the sheet (column A)
		$range = $sheetTab . '!A:A';
		$existing = $service->spreadsheets_values->get($spreadsheetId, $range)->getValues();

		// 3️⃣ Count how many rows exist (including header)
		$nextRow = count($existing) + 1;

		// 4️⃣ Prepare your row
		$row = [
			Carbon::now()->format('Y-m-d'),
			$data['customer_name'] ?? '',
			$data['invoice_number'] ?? '',
			$data['total'] ?? '',
			$data['order_type'] ?? '',
			$data['customer_level'] ?? '',
			$data['customer_type'] ?? '',
		];

		$updateRange = $sheetTab . "!A{$nextRow}:G{$nextRow}";

		$body = new Google_Service_Sheets_ValueRange([
			'values' => [$row],
		]);

		$params = ['valueInputOption' => $valueInputOption];

		try {
			$service->spreadsheets_values->update($spreadsheetId, $updateRange, $body, $params);
			logger()->info("Appended at row {$nextRow}");
		} catch (\Exception $e) {
			logger()->error('Google Sheets append error: ' . $e->getMessage());
			dd($e->getMessage());
		}
	}




	/** Canonical source classification for the OMS Order Type column. */
	public static function sheetOrderType(?string $orderType): string
	{
		return strtolower(trim((string) $orderType)) === 'offline' ? 'Offline' : 'Online';
	}

	static function appendOrderRow(
		array  $data,
		string $sheetName = 'Sheet1!A:D',
		string $valueInputOption = 'RAW',
		string $insertDataOption = 'OVERWRITE'
	): void {


		$row = [
			Carbon::now()->format('Y-m-d'), //date
			$data['invoice_number'] ?? '',
			$data['customer_name'] ?? '',
			$data['item'] ?? '',
			(int) ($data['quantity'] ?? 0),
			(float) ($data['unit_price'] ?? 0),
			$data['location'] ?? '',
			self::sheetOrderType($data['order_type'] ?? null), // OMS column H: Order Type
			null,
			null,
			null,
			null,
			null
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



	static function sendWhatsApMessage($to, $name)
	{
		$accessToken = config('services.whatsapp.access_token');
		$phoneNumberId = config('services.whatsapp.phone_number_id');
		$version = config('services.whatsapp.api_version');

		$url = "https://graph.facebook.com/{$version}/{$phoneNumberId}/messages";

		$response = Http::withToken($accessToken)
			->withHeaders([
				'Content-Type' => 'application/json',
			])
			->post($url, [
				'messaging_product' => 'whatsapp',
				'to' => $to,
				'type' => 'template',
				'template' => [
					'name' => 'admin_order', // use your actual template name
					'language' => [
						'code' => 'en'
					],
					'components' => [
						[
							'type' => 'body',
							'parameters' => [
								['type' => 'text', 'text' => $name] // Replaces {{1}}
							]
						]
					]
				]
			]);


		return $response;
	}


	public static function sendMail(User $user, Order $order, $sub_total,  $coupon_value  = null, $sendNow = false)
	{

		try {
			$when = now()->addMinutes(5);
			$mail = Mail::to($user->email)->bcc('order@autofactorng.com');
			$receipt = new OrderReceipt($order, null, null, $sub_total, $coupon_value);

			if ($sendNow) {
				$mail->send($receipt);
				return;
			}

			$mail->queue($receipt);
		} catch (\Throwable $th) {
			Log::info("Mail error :" . $th);
			$err = new Error();
			$err->error = $th->getMessage();
			$err->save();
		}
	}

	public static function getCoupon(Order $order, $sub_total)
	{
		if ($order->coupon) {



			$coupon = $order->voucher();


			if ($coupon && !$coupon->is_fixed && $order->coupon) {

				$order->coupon_value = '-₦' . number_format(
					(optional($order->voucher())->amount / 100) * $sub_total
				);
			}

			if ($coupon && $coupon->is_fixed && $order->coupon) {
				$order->coupon_value = '-₦' . number_format($order->voucher()->amount);
			}


			$order->coupon = optional($order->voucher())->amount . '% Discount';
		} else {
			$order->coupon = 'Discount';
			$order->coupon_value = '----';
		}

		$order->currency = '₦';
		$order->heavy_item_price = $order->heavy_item_price ?? 0;
	}


	public static function subTotal(Order $order)
	{
		$total =  DB::table('ordered_products')->select(DB::raw('SUM(ordered_products.price*ordered_products.quantity) as items_total'))->where('order_id', $order->id)->get();
		return $sub_total = $total[0]->items_total ?? '0.00';
	}

	public function shipping()
	{
		return $this->belongsTo(Shipping::class);
	}


	public function orderEmail()
	{
		return $this->hasOne(OrderEmail::class);
	}

	public function getShipPriceAttribute()
	{
		return  $this->shipping_price ?? optional($this->shipping)->converted_price;
	}


	public static function getShowData(Order $order)
	{
		return [];
	}

	public function getListingData($collection)
	{
		$orders = collect(method_exists($collection, 'items') ? $collection->items() : $collection);
		$userIds = $orders->pluck('user_id')->filter()->unique()->values();
		$emails = $orders->whereNull('user_id')->pluck('email')->filter()->unique()->values();
		$userOrderCounts = $userIds->isEmpty()
			? collect()
			: self::query()
				->select('user_id', DB::raw('COUNT(*) as orders_count'))
				->whereIn('user_id', $userIds)
				->groupBy('user_id')
				->pluck('orders_count', 'user_id');
		$emailOrderCounts = $emails->isEmpty()
			? collect()
			: self::query()
				->select('email', DB::raw('COUNT(*) as orders_count'))
				->whereIn('email', $emails)
				->groupBy('email')
				->pluck('orders_count', 'email');

		return  $collection->map(function ($order) use ($userOrderCounts, $emailOrderCounts) {
			$customerOrderCount = $order->user_id
				? (int) ($userOrderCounts[$order->user_id] ?? 0)
				: (int) ($emailOrderCounts[$order->email] ?? 0);
			$isReturningCustomer = $customerOrderCount > 1;
			$customerClass = User::customerClassForOrderCount($customerOrderCount);

			if (str_contains(request()->path(), 'admin')) {
				$d =  $this->dispatch();
				if (($key = array_search($order->dispatch, $this->dispatch())) !== false) {
					unset($this->dispatch()[$key]);
					$d = array_diff($this->dispatch(), array($order->dispatch));
				}

				if (null !== $order->orderEmail) {
					return [
						"Id" => $order->id,
						"Invoice" => $order->invoice,
						"Customer" => optional($order->orderEmail)->fullname,
						"Email" => optional($order->orderEmail)->email,
						"Payment Type" => $order->payment,
						"Coupon" => $order->coupon,
						"Category" => ucfirst($order->category ?: 'private'),
						"Fulfillment" => $order->isPickup() ? 'Pickup' : 'Delivery',
						"Type" => 'offline',
						"Customer Type" => $isReturningCustomer ? 'Returning' : 'New',
						"Customer Class" => $customerClass,
						"Status" => array_merge(self::$statuses, ['Pickup'=>'Pickup', 'selected' => $order->status]),
						"Total" => Helper::currencyWrapper($order->total),
						"Date" => $order->created_at->format('d-m-y'),
					];
				}
				return [
					"Id" => $order->id,
					"Invoice" => $order->invoice,
					"Customer" => null !== $order->user ? $order->user->fullname() : $order->fullName(),
					"Email" => $order->email,
					"Payment Type" => $order->payment_type,
					"Coupon" => $order->coupon,
					"Category" => ucfirst($order->category ?: 'private'),
					"Fulfillment" => $order->isPickup() ? 'Pickup' : 'Delivery',
					"Type" => $order->order_type,
					"Customer Type" => $isReturningCustomer ? 'Returning' : 'New',
					"Customer Class" => $customerClass,
					"Status" => array_merge(self::$statuses, ['Pickup'=>'Pickup', 'selected' => $order->status]),
					"Total" => Helper::currencyWrapper($order->total),
					"Date" => $order->created_at->format('d-m-y'),
				];
			} else {
				return [
					"Invoice" => $order->invoice,
					"Status" => $order->status,
					"Total" => Helper::currencyWrapper($order->total),
					"Date " => $order->created_at->format('d-m-y'),
				];
			}
		});
	}

	public function sortKeys($key)
	{
		$sort =  [
			"Id" => 'id',
			"Invoice" => 'invoice',
			"Customer" => 'first_name',
			"Email" => 'email',
			"Coupon" => 'coupon',
			"Category" => 'category',
			"Total" => 'total',
			"Date Added" => 'created_at',
		];

		return $sort[$key];
	}

	public function selected($collection)
	{
		return  $collection->map(function ($order) {
			return [
				"Status" => $this->status,
			];
		});
	}

	public  function order_statuses()
	{
		return $this->hasMany(OrderStatus::class);
	}

	public  function dispatch()
	{
		return [
			'New Dispatch',
			'Henry',
			'Emem',
			'WayBill',
			'Ext Dispatch',
			'Pick Up'
		];
	}




	public  function fullName()
	{
		return $this->first_name . ' ' . $this->last_name;
	}

	public  function voucher()
	{
		$voucher = Voucher::where('code', $this->coupon)->first();

		if (null !== $voucher) {
			return $voucher;
		}

		return null;
	}


	public function getCouponDiscount($amount)
	{
		if ($this->voucher()) {
			return	Helper::getPercentageDiscount($this->voucher()->amount, $amount);
		}
		return;
	}


	public static function all_sales($id = null)
	{
		if ($id) {
			$total = static::select(\DB::raw('SUM(orders.total) as items_total'))->where('order_id', $id)->get();
			return 	$total = $total[0];
		} else {
			$total = static::select(\DB::raw('SUM(orders.total) as items_total'))->get();
			return 	$total = $total[0];
		}
	}


	public function get_total()
	{
		if ($this->order_type == 'admin') {
			return number_format($this->total);
		}
		return number_format($this->total);
	}


	public  function shipfullname()
	{
		return ucfirst($this->ship_name) . ' ' . ucfirst($this->ship_last_name);
	}

	public static function isReturningCustomer($order)
	{
		if ($order->user_id) {
			// Registered user: check if they have more than 1 order
			return self::where('user_id', $order->user_id)->count() > 1;
		} else {
			// Guest order: check if email has more than 1 order
			return self::where('email', $order->email)->count() > 1;
		}
	}
}
