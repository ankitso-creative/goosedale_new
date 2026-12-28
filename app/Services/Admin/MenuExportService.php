<?php

namespace App\Services\Admin;

use App\Repositories\Admin\DrinksOrderRepository;
use App\Repositories\Admin\FoodSubmissionRepository;
use Carbon\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MenuExportService
{
    public function __construct(private FoodSubmissionRepository $food, private DrinksOrderRepository $drinks) {}

    public function food(array $filters, ?int $id = null): StreamedResponse
    {
        $single = $id ? $this->food->find($id) : null;
        if ($single) {
            abort_if($this->date($single->date, 'm-d') === '12-31', 422, 'Single food CSV is available for Christmas menus only.');
        }

        return response()->streamDownload(function () use ($filters, $single): void {
            $file = fopen('php://output', 'w');
            $records = $single ? [$single] : $this->food->query($filters)->where('date', '>', 1674239400)->lazy(100);
            foreach ($records as $record) {
                if ($this->date($record->date, 'm-d') === '12-31') {
                    continue;
                }
                $this->row($file, ['Menu ID', $record->id]);
                $this->row($file, ['S no.', 'Name', 'Event Date', 'Starters', 'Main Course', 'Dessert', 'Drinks', 'Submitted On', 'Dietary Requirements', 'Additional Requirements', 'Total Starters', 'Total Main Course', 'Total Dessert']);
                $items = $record->details('food_details');
                $totals = [];
                foreach (['starter' => 'starter', 'mains' => 'main', 'desserts' => 'dessert'] as $field => $key) {
                    $counts = array_fill_keys(config('admin_menu_export.'.$key.'_options'), 0);
                    foreach ($items as $item) {
                        $name = $this->label((string) ($item[$field] ?? ''), $key);
                        if (isset($counts[$name])) {
                            $counts[$name]++;
                        }
                    }
                    $totals[$field] = implode(', ', array_map(fn ($name, $count) => $name.' = '.$count, array_keys($counts), $counts));
                }
                $diet = implode(' | ', array_map(fn ($item) => implode(' - ', [$item['name'] ?? '', $item['type'] ?? '', $item['details'] ?? '']), $record->details('name_list')));
                foreach ($items as $index => $item) {
                    $this->row($file, [$index + 1, trim(($item['first_name'] ?? '').' '.($item['last_name'] ?? '')), $this->date($record->date, 'd-m-Y'), $this->label($item['starter'] ?? '', 'starter'), $this->label($item['mains'] ?? '', 'main'), $this->label($item['desserts'] ?? '', 'dessert'), $record->drinks, $this->date($record->created_on, 'd-m-Y'), $index === 0 ? $diet : '', $index === 0 ? $record->description : '', $index === 0 ? $totals['starter'] : '', $index === 0 ? $totals['mains'] : '', $index === 0 ? $totals['desserts'] : '']);
                }
                $this->row($file, ['']);
            } fclose($file);
        }, 'food-menus.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function drinks(array $filters): StreamedResponse
    {
        return response()->streamDownload(function () use ($filters): void {
            $file = fopen('php://output', 'w');
            $this->row($file, ['DRINK MENUS']);
            foreach ($this->drinks->query($filters)->where('payment_status', 'SUCCESS')->lazy(100) as $record) {
                $this->row($file, ['Drink Order ID', $record->id]);
                $this->row($file, ['Customer', 'Company', 'Event date', 'Email', 'Mobile', 'Guests', 'Section', 'Item', 'Description', 'Price', 'Units', 'Total', 'Grand total', 'Paid']);
                foreach ($record->details('order_details') as $item) {
                    $this->row($file, [$record->booking_contact, $record->company_name, $this->date($record->event_date, 'd-m-Y'), $record->contact_email, $record->contact_mobile, $record->total_guests, $item['section'] ?? '', $item['name'] ?? '', $item['description'] ?? '', $item['price'] ?? 0, $item['units'] ?? 0, $item['total'] ?? 0, $record->grand_total, $record->drinks_amount_paid]);
                }
                $this->row($file, ['']);
            } fclose($file);
        }, 'drinks-orders.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function label(string $name, string $type): string
    {
        return config('admin_menu_export.'.$type.'_map')[$name] ?? $name;
    }

    private function date(int $timestamp, string $format): string
    {
        return Carbon::createFromTimestamp($timestamp, config('legacy.timezone'))->format($format);
    }

    private function row(mixed $file, array $row): void
    {
        fputcsv($file, array_map(fn ($value) => preg_match('/^[=+@\-\t\r]/', (string) $value) ? "'".$value : $value, $row), escape: '');
    }
}
