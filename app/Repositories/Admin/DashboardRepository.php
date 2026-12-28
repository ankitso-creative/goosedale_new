<?php

namespace App\Repositories\Admin;

use Illuminate\Support\Facades\DB;

class DashboardRepository
{
    public function totals(): array
    {
        $orders = DB::table('tbl_order')->where('payment_status', '<>', 'CANCEL')->where('table_booking_date', '>', 1672425000);

        return ['users' => DB::table('tbl_users')->where('status', 1)->count(), 'orders' => (clone $orders)->where('id', '<>', 2)->count(), 'events' => DB::table('tbl_booking_places')->count(), 'deposit' => (clone $orders)->sum('deposit_amount'), 'pending' => (clone $orders)->sum('pending_amount'), 'total' => (clone $orders)->sum('total_amount'), 'discount' => (clone $orders)->sum('discount')];
    }

    public function reportData(int $start, int $end): array
    {
        $bookings = DB::table('tbl_order as o')->leftJoin('tbl_users as u', 'u.id', '=', 'o.user_id')->leftJoin('tbl_booking_places as bp', 'bp.table_booking_date', '=', 'o.table_booking_date')->where('o.table_booking_date', '>=', $start)->where('o.table_booking_date', '<', $end)->where(function ($query): void {
            $query->whereNull('o.payment_status')->orWhereNotIn('o.payment_status', ['CANCEL', 'CANCELLED']);
        })->where(function ($query): void {
            $query->whereNull('o.request')->orWhere('o.request', '<>', 'Test');
        })->orderBy('o.table_booking_date')->orderBy('o.id')->select('o.*', 'bp.price as event_ticket_price')->selectRaw("COALESCE(NULLIF(u.name, ''), CONCAT_WS(' ', u.first_name, u.last_name)) AS lead_booker")->get()->map(fn ($row): array => (array) $row)->all();
        $menus = DB::table('tbl_order_menu')->where('date', '>=', $start)->where('date', '<', $end)->orderBy('date')->orderByDesc('id')->get()->map(fn ($row): array => (array) $row)->all();
        $drinks = DB::table('tbl_drinks_orders')->where('event_date', '>=', $start)->where('event_date', '<', $end)->where(function ($query): void {
            $query->whereNull('payment_status')->orWhereNotIn('payment_status', ['CANCEL', 'CANCELLED']);
        })->orderBy('event_date')->orderByDesc('id')->get()->map(fn ($row): array => (array) $row)->all();

        return compact('bookings', 'menus', 'drinks');
    }
}
