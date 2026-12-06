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
    public function edit(CustomerClass $customerClass) { return view('admin.customer_classes.form', compact('customerClass')); }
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
        DB::transaction(function () use ($data, $customerClass) {
            $class = CustomerClass::lockForUpdate()->findOrFail($customerClass->id);
            if ($class->minimum_orders === 0 && (int) $data['minimum_orders'] !== 0) {
                throw ValidationException::withMessages(['minimum_orders' => 'The starting class must remain at zero orders so every customer has a class.']);
            }
            $class->update($data);
            (new Activity)->put('Updated customer class '.$class->name);
        });
        return redirect()->route('admin.customer-classes.index')->with('success', 'Customer class updated.');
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
