<?php

namespace App\Exports;

use App\Http\Helper;
use App\Models\Order;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class OrdersExport implements FromQuery, WithHeadings, WithMapping
{
    private $selected;

    public function __construct(?array $selected = null)
    {
        $this->selected = $selected;
    }

    public function headings(): array
    {
        return [
            "Id",
            "Invoice",
            "Customer",
            "Email",
            "Phone Number",
            "Payment Type",
            "Type",
            "Status",
            "Total",
            "Date",
        ];
    }

    public function query()
    {
        return Order::query()->with('user:id,name,last_name')->orderBy('id')
            ->when($this->selected !== null, function ($query) {
                $query->whereKey($this->selected);
            });
    }

    public function map($order): array
    {
        return [
            $order->id,
            $order->invoice,
            $order->user ? $order->user->fullname() : $order->fullName(),
            $order->email,
            $order->phone_number,
            $order->payment_type ?: $order->payment,
            $order->order_type,
            $order->status,
            Helper::currencyWrapper($order->total),
            optional($order->created_at)->format('d-m-y'),
        ];
    }
}
