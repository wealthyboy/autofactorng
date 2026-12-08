<?php
namespace App\Http\Controllers\Admin\Customers;

use App\Http\Controllers\Controller;
use App\Models\CustomerClass;
use App\Models\Activity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CustomerClassesController extends Controller
{
    public function index()
    {
        return view('admin.customer_classes.index', ['classes' => CustomerClass::orderBy('minimum_orders')->get()]);
    }
    public function create() { return view('admin.customer_classes.form', ['customerClass' => new CustomerClass]); }
    public function edit(CustomerClass $customerClass)
    {
        $nextClass = CustomerClass::where('minimum_orders', '>', $customerClass->minimum_orders)->orderBy('minimum_orders')->first();
        return view('admin.customer_classes.form', compact('customerClass', 'nextClass'));
    }
    private function validated(Request $request, CustomerClass $customerClass): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('customer_classes')->ignore($customerClass->id)],
            'minimum_orders' => ['required', 'integer', 'min:0', 'max:1000000000', Rule::unique('customer_classes')->ignore($customerClass->id)],
        ]);
    }
    public function store(Request $request)
    {
        $data = $this->validated($request, new CustomerClass);
        $data['slug'] = Str::uuid()->toString();
        DB::transaction(function () use ($data) {
            $class = CustomerClass::create($data);
            (new Activity)->put('Created customer class '.$class->name);
        });
        return redirect()->route('admin.customer-classes.index')->with('success', 'Customer class created.');
    }
    public function update(Request $request, CustomerClass $customerClass)
    {
        $data = $this->validated($request, $customerClass);
        $range = $request->validate(['maximum_orders'=>['nullable','integer','min:0','max:999999999']]);
        DB::transaction(function () use ($data, $range, $request, $customerClass) {
            $classes = CustomerClass::orderBy('minimum_orders')->lockForUpdate()->get();
            $position = $classes->search(fn ($item) => $item->id === $customerClass->id);
            abort_if($position === false, 404);
            $class = $classes[$position];
            $previous = $position > 0 ? $classes[$position - 1] : null;
            $next = $classes[$position + 1] ?? null;
            $afterNext = $classes[$position + 2] ?? null;
            $minimum = (int) $data['minimum_orders'];
            if ($previous && $minimum <= $previous->minimum_orders) {
                throw ValidationException::withMessages(['minimum_orders'=>'The minimum must be greater than the previous class minimum ('.$previous->minimum_orders.').']);
            }
            $maximum = $request->exists('maximum_orders') ? ($range['maximum_orders'] ?? null) : ($next ? $next->minimum_orders - 1 : null);
            if ($next) {
                if ($maximum === null || (int) $maximum < $minimum) {
                    throw ValidationException::withMessages(['maximum_orders'=>'Enter a maximum greater than or equal to this class minimum.']);
                }
                if ($afterNext && (int) $maximum + 1 >= $afterNext->minimum_orders) {
                    throw ValidationException::withMessages(['maximum_orders'=>'This range would overlap '.$afterNext->name.'. Adjust that class first.']);
                }
                $nextMinimum = (int) $maximum + 1;
            } elseif ($maximum !== null) {
                throw ValidationException::withMessages(['maximum_orders'=>'The highest class has no upper limit. Add another class to set an upper boundary.']);
            }
            if ($class->minimum_orders === 0 && (int) $data['minimum_orders'] !== 0) {
                throw ValidationException::withMessages(['minimum_orders' => 'The starting class must remain at zero orders so every customer has a class.']);
            }
            $class->update($data);
            if ($next) $next->update(['minimum_orders'=>$nextMinimum]);
            (new Activity)->put('Updated customer class '.$class->name);
        });
        return redirect()->route('admin.customer-classes.index')->with('success', 'Customer class range updated. Customer classifications now use the new boundaries.');
    }
    public function destroy(CustomerClass $customerClass)
    {
        DB::transaction(function () use ($customerClass) {
            $class = CustomerClass::lockForUpdate()->findOrFail($customerClass->id);
            if ($class->minimum_orders === 0) {
                throw ValidationException::withMessages(['customer_class' => 'The starting class cannot be deleted. You can rename it.']);
            }
            $name = $class->name;
            $class->delete();
            (new Activity)->put('Deleted customer class '.$name);
        });
        return redirect()->route('admin.customer-classes.index')->with('success', 'Customer class deleted. Customers now follow the remaining thresholds.');
    }
}
