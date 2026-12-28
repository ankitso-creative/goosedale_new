<?php

namespace App\Services\Admin;

use Carbon\Carbon;
use DOMDocument;
use PharData;
use RuntimeException;
use Throwable;

class FinancialReportExporter
{
    private string $template;

    private int $report_date_style = 73;

    public function __construct()
    {
        $this->template = resource_path('reports/financial_report_template.xlsx');
    }

    public function generate(array $bookings, array $menu_orders, array $drinks_orders, int $year): string
    {
        $report_styles = $this->prepareReportDateStyle();
        $drinks_orders = $this->deduplicate($drinks_orders, 'event_date');
        $menu_orders = $this->deduplicate($menu_orders, 'date');
        $drinks_by_booking = [];
        foreach ($drinks_orders as $order) {
            $drinks_by_booking[$this->bookingKey($order['user_id'], $order['event_date'])] = $order;
        }

        $sheet_files = [
            'xl/worksheets/sheet1.xml' => $this->accountsSheet($bookings, $drinks_by_booking, $year),
            'xl/worksheets/sheet2.xml' => $this->foodSheet($menu_orders, $year),
            'xl/worksheets/sheet3.xml' => $this->drinksSheet($drinks_orders, $year, false),
            'xl/worksheets/sheet4.xml' => $this->drinksSheet($drinks_orders, $year, true),
        ];
        $portable_files = $this->portableWorkbookFiles();

        $temp_directory = sys_get_temp_dir();
        if (! is_dir($temp_directory) || ! is_writable($temp_directory)) {
            $temp_directory = is_dir(storage_path('framework/cache')) && is_writable(storage_path('framework/cache'))
                ? storage_path('framework/cache')
                : storage_path('app/private');
        }
        $temp_file = tempnam($temp_directory, 'goosedale_financial_');
        if ($temp_file === false) {
            throw new RuntimeException('Unable to create the financial report file.');
        }
        @unlink($temp_file);
        $temp_file .= '.zip';

        // Preserve the supplied workbook styles when the host supports PharData.
        // On restricted hosting, fall back to the dependency-free XLSX writer below.
        if ($report_styles !== null && file_exists($this->template) && class_exists('PharData')) {
            try {
                if (copy($this->template, $temp_file)) {
                    $archive = new PharData($temp_file);
                    foreach ($sheet_files as $path => $xml) {
                        $archive[$path] = $xml;
                    }
                    $archive['xl/styles.xml'] = $report_styles;
                    foreach (['[Content_Types].xml', 'xl/workbook.xml', 'xl/_rels/workbook.xml.rels'] as $path) {
                        $archive[$path] = $portable_files[$path];
                    }
                    unset($archive);

                    return $temp_file;
                }
            } catch (Throwable $exception) {
                @unlink($temp_file);
            }
        }

        $files = $portable_files;
        $files = array_merge($files, $sheet_files);
        if (file_put_contents($temp_file, $this->createZip($files)) === false) {
            throw new RuntimeException('Unable to write the financial report file.');
        }

        return $temp_file;
    }

    private function accountsSheet(mixed $bookings, mixed $drinks_by_booking, mixed $year): mixed
    {
        $rows = [];
        $rows[] = $this->row(1, [$this->textCell('A1', 'Master Booking Form (Accounts) - Financial Report '.$year, 34)]);
        $headers = ['Lead Booker Name', 'Event Night', 'Guest Numbers', 'Ticket Price', 'Total Ticket Value', 'Drinks Order Value', 'Total Booking Value (Ticket + Drinks)', 'Money Received', 'Balance to Pay', 'Comments'];
        $header_cells = [];
        foreach ($headers as $index => $header) {
            $header_cells[] = $this->textCell($this->column($index + 1).'3', $header, 2);
        }
        $rows[] = $this->row(3, $header_cells);
        $rows[] = $this->row(4, []);

        $row_number = 5;
        foreach ($bookings as $booking) {
            $ticket_total = max(0, floatval($booking['total_amount']));
            $booking_pending = max(0, floatval($booking['pending_amount']));
            $booking_received = max(0, $ticket_total - $booking_pending);
            $key = $this->bookingKey($booking['user_id'], $booking['table_booking_date']);
            $drink_order = isset($drinks_by_booking[$key]) ? $drinks_by_booking[$key] : [];
            $drinks_total = $this->drinksTotal($drink_order);
            $drinks_received = isset($drink_order['drinks_amount_paid']) ? max(0, floatval($drink_order['drinks_amount_paid'])) : 0;
            $total_value = $ticket_total + $drinks_total;
            $money_received = min($total_value, $booking_received + $drinks_received);
            $balance = max(0, $total_value - $money_received);
            $guest_count = $this->guestCount($booking);
            // Use the configured event price. Dividing the booking total by guests is
            // incorrect when discounts, Cheese Boards or other adjustments are present.
            $ticket_price = isset($booking['event_ticket_price'])
                ? max(0, floatval($booking['event_ticket_price']))
                : 0;

            $cells = [
                $this->textCell('A'.$row_number, $booking['lead_booker']),
                $this->numberCell('B'.$row_number, $this->excelDate($booking['table_booking_date']), 72),
                $this->numberCell('C'.$row_number, $guest_count),
                $this->numberCell('D'.$row_number, $ticket_price, 20),
                $this->numberCell('E'.$row_number, $ticket_total, 20),
                $this->numberCell('F'.$row_number, $drinks_total, 20),
                $this->formulaCell('G'.$row_number, 'E'.$row_number.'+F'.$row_number, $total_value, 20),
                $this->numberCell('H'.$row_number, $money_received, 20),
                $this->formulaCell('I'.$row_number, 'G'.$row_number.'-H'.$row_number, $balance, 20),
                $this->textCell('J'.$row_number, isset($booking['comments']) ? $booking['comments'] : ''),
            ];
            $rows[] = $this->row($row_number, $cells);
            $row_number++;
        }

        $cols = '<cols>'.
            '<col min="1" max="1" width="24" customWidth="1"/>'.
            '<col min="2" max="2" width="20.875" customWidth="1"/>'.
            '<col min="3" max="3" width="15.125" customWidth="1"/>'.
            '<col min="4" max="4" width="25.25" customWidth="1"/>'.
            '<col min="5" max="5" width="19.625" customWidth="1"/>'.
            '<col min="6" max="6" width="32.625" customWidth="1"/>'.
            '<col min="7" max="7" width="37.25" customWidth="1"/>'.
            '<col min="8" max="9" width="22.125" customWidth="1"/>'.
            '<col min="10" max="10" width="40" customWidth="1"/>'.
        '</cols>';

        return $this->worksheet($cols, $rows, 'A1:J'.max(4, $row_number - 1), ['A1:F1'], 'A3:J'.max(3, $row_number - 1), 3);
    }

    private function foodSheet(mixed $menu_orders, mixed $year): mixed
    {
        $summary_rows = [];
        $detail_rows = [];
        foreach ($menu_orders as $order) {
            if ($this->formatDate('m-d', isset($order['date']) ? intval($order['date']) : 0) === '12-31') {
                continue;
            }
            $guests = $this->unserializeArray($order['food_details']);
            $dietary = $this->dietaryText($order['name_list']);
            $summary = ['guests' => 0, 'soup' => 0, 'ham' => 0, 'chicken' => 0, 'wellington' => 0];
            foreach ($guests as $guest) {
                $starter = isset($guest['starter']) ? $guest['starter'] : '';
                $main = isset($guest['mains']) ? $guest['mains'] : '';
                $summary['guests']++;
                if (stripos($starter, 'soup') !== false) {
                    $summary['soup']++;
                }
                if (stripos($starter, 'ham hock') !== false) {
                    $summary['ham']++;
                }
                if (stripos($main, 'chicken') !== false) {
                    $summary['chicken']++;
                }
                if (stripos($main, 'wellington') !== false) {
                    $summary['wellington']++;
                }
                $guest_name = trim((isset($guest['first_name']) ? $guest['first_name'] : '').' '.(isset($guest['last_name']) ? $guest['last_name'] : ''));
                $detail_rows[] = [
                    $order['id'], $guest_name, isset($order['date']) ? $order['date'] : null, $starter, $main,
                    isset($guest['desserts']) ? $guest['desserts'] : '',
                    $order['drinks'], $this->formatDate('d-m-Y', $order['created_on']), $dietary,
                ];
            }
            $summary_rows[] = [
                '', $order['name'], isset($order['date']) ? $order['date'] : null, $summary['guests'], $summary['soup'], $summary['ham'],
                $summary['chicken'], $summary['wellington'], $dietary, $order['description'], $order['drinks'],
            ];
        }

        $rows = [];
        $rows[] = $this->row(1, [$this->textCell('A1', 'Master Booking Form (Accounts) - Financial Report '.$year, 34)]);
        $rows[] = $this->row(2, [$this->textCell('B2', 'Please ensure all guests are aware of their meal selections prior to attending. Food will be served based on the total quantities ordered per table rather than individual guest orders, so we kindly ask that guests remember what they have pre-ordered to ensure a smooth service on the night.', 37)], 51.95);
        $rows[] = $this->row(3, [$this->textCell('E3', 'Starter', 35), $this->textCell('G3', 'Main', 36)], 20.25);
        $headers = ['Table No. (Please donâ€™t fill this section - Goosedale to fill out)', 'Lead Booker Name', 'Event Date', 'Total Guests', 'Soup', 'Ham Hock', 'Chicken', 'Vegetable Wellington', 'Dietary 1', 'Dietary 2', 'Dietary 3'];
        $cells = [];
        foreach ($headers as $index => $header) {
            $cells[] = $this->textCell($this->column($index + 1).'4', $header, 8);
        }
        $rows[] = $this->row(4, $cells, 38.1);

        $row_number = 5;
        foreach ($summary_rows as $summary) {
            $cells = [];
            foreach ($summary as $index => $value) {
                $ref = $this->column($index + 1).$row_number;
                if ($index === 2) {
                    $cells[] = $this->eventDateCell($ref, $value);
                } elseif (in_array($index, [3, 4, 5, 6, 7], true)) {
                    $cells[] = $this->numberCell($ref, $value);
                } else {
                    $cells[] = $this->textCell($ref, $value);
                }
            }
            $rows[] = $this->row($row_number++, $cells);
        }

        $summary_last_row = max(4, $row_number - 1);
        $row_number++;
        $rows[] = $this->row($row_number, [$this->textCell('A'.$row_number, 'FULL FOOD SELECTION DETAILS â€” ALL GUESTS / COURSES', 23)], 33.95);
        $row_number++;
        $detail_headers = ['Order ID', 'Guest Name', 'Event Date', 'Starters', 'Main Course', 'Dessert', 'Drinks', 'Submitted On', 'Dietary Requirements'];
        $cells = [];
        foreach ($detail_headers as $index => $header) {
            $cells[] = $this->textCell($this->column($index + 1).$row_number, $header);
        }
        $rows[] = $this->row($row_number++, $cells, 20.1);
        foreach ($detail_rows as $detail) {
            $cells = [];
            foreach ($detail as $index => $value) {
                $ref = $this->column($index + 1).$row_number;
                $cells[] = $index === 2 ? $this->eventDateCell($ref, $value) : $this->textCell($ref, $value);
            }
            $rows[] = $this->row($row_number++, $cells, 20.1);
        }

        $cols = '<cols>'.
            '<col min="1" max="1" width="14.25" customWidth="1"/>'.
            '<col min="2" max="2" width="35" customWidth="1"/>'.
            '<col min="3" max="3" width="18" customWidth="1"/>'.
            '<col min="4" max="4" width="11.375" customWidth="1"/>'.
            '<col min="5" max="8" width="25" customWidth="1"/>'.
            '<col min="9" max="9" width="25.125" customWidth="1"/>'.
            '<col min="10" max="10" width="13.375" customWidth="1"/>'.
            '<col min="11" max="11" width="30" customWidth="1"/>'.
        '</cols>';

        return $this->worksheet($cols, $rows, 'A1:K'.max(4, $row_number - 1), ['A1:E1', 'B2:K2', 'E3:F3', 'G3:H3'], 'A4:K'.$summary_last_row, 4);
    }

    private function drinksSheet(mixed $drinks_orders, mixed $year, mixed $nye = false): mixed
    {
        $products = $this->drinkProducts($nye);
        $product_last_column = $this->column(count($products) + 2);
        $total_column = $this->column(count($products) + 3);
        $summary_rows = [];
        $detail_rows = [];
        foreach ($drinks_orders as $order) {
            $is_nye_order = $this->formatDate('m-d', isset($order['event_date']) ? intval($order['event_date']) : 0) === '12-31';
            if (($nye && ! $is_nye_order) || (! $nye && $is_nye_order)) {
                continue;
            }
            $quantities = array_fill(0, count($products), 0);
            $items = $this->unserializeArray($order['order_details']);
            foreach ($items as $item) {
                $name = isset($item['name']) ? $item['name'] : '';
                $units = isset($item['units']) ? intval($item['units']) : 0;
                $product_index = $this->drinkProductIndex($name, $products);
                if ($product_index !== false) {
                    $quantities[$product_index] += $units;
                }
                $detail_rows[] = [
                    $order['id'], $order['booking_contact'], isset($order['event_date']) ? $order['event_date'] : null,
                    isset($item['section']) ? $item['section'] : '', $name,
                    isset($item['description']) ? $item['description'] : '',
                    isset($item['price']) ? floatval($item['price']) : 0, $units,
                    isset($item['total']) ? floatval($item['total']) : 0,
                    $this->drinksTotal($order), $this->formatDate('d-m-Y', $order['created_on']),
                ];
            }
            $summary_rows[] = [$order['booking_contact'], isset($order['event_date']) ? $order['event_date'] : null, $quantities, $this->drinksTotal($order)];
        }

        $rows = [];
        $header_cells = [$this->textCell('A2', 'Lead Booker Name', 1), $this->textCell('B2', 'Event Date', 1)];
        foreach ($products as $index => $product) {
            $header_cells[] = $this->textCell($this->column($index + 3).'2', $product['header'], 1);
        }
        $header_cells[] = $this->textCell($total_column.'2', 'Total (Â£)', 1);
        $price_cells = [$this->textCell('B1', 'Unit Price (Â£)', 31)];
        foreach ($products as $index => $product) {
            $price_cells[] = $this->numberCell($this->column($index + 3).'1', $product['price'], 31);
        }
        $rows[] = $this->row(1, $price_cells);
        $rows[] = $this->row(2, $header_cells);

        $row_number = 3;
        foreach ($summary_rows as $summary) {
            $cells = [$this->textCell('A'.$row_number, $summary[0]), $this->eventDateCell('B'.$row_number, $summary[1])];
            foreach ($summary[2] as $index => $quantity) {
                if ($quantity > 0) {
                    $cells[] = $this->numberCell($this->column($index + 3).$row_number, $quantity);
                }
            }
            $cells[] = $this->formulaCell($total_column.$row_number, 'SUMPRODUCT(C$1:'.$product_last_column.'$1,C'.$row_number.':'.$product_last_column.$row_number.')', $summary[3], 21);
            $rows[] = $this->row($row_number++, $cells);
        }

        $summary_last_row = max(2, $row_number - 1);
        $row_number++;
        $rows[] = $this->row($row_number, [$this->textCell('A'.$row_number, 'FULL DRINKS ORDER DETAILS â€” SOURCE EXPORT', 23)], 33.95);
        $row_number++;
        $detail_headers = ['Drink Order ID', 'Booking Contact', 'Event Date', 'Drink Section', 'Drink Name', 'Description', 'Unit Price', 'Units', 'Line Total', 'Grand Total', 'Submitted On'];
        $cells = [];
        foreach ($detail_headers as $index => $header) {
            $cells[] = $this->textCell($this->column($index + 1).$row_number, $header);
        }
        $rows[] = $this->row($row_number++, $cells, 20.1);
        foreach ($detail_rows as $detail) {
            $cells = [];
            foreach ($detail as $index => $value) {
                $ref = $this->column($index + 1).$row_number;
                $cells[] = $index === 2 ? $this->eventDateCell($ref, $value) : (in_array($index, [6, 7, 8, 9], true) ? $this->numberCell($ref, $value) : $this->textCell($ref, $value));
            }
            $rows[] = $this->row($row_number++, $cells, 20.1);
        }

        $cols = '<cols>'.
            '<col min="1" max="1" width="24" customWidth="1"/>'.
            '<col min="2" max="2" width="16" customWidth="1"/>'.
            '<col min="3" max="'.(count($products) + 2).'" width="18" customWidth="1"/>'.
            '<col min="'.(count($products) + 3).'" max="'.(count($products) + 3).'" width="14" customWidth="1"/>'.
        '</cols>';

        return $this->worksheet($cols, $rows, 'A1:'.$total_column.max(2, $row_number - 1), [], 'A2:'.$total_column.$summary_last_row, 2);
    }

    private function deduplicate(mixed $rows, mixed $date_field): mixed
    {
        $unique = [];
        foreach ($rows as $row) {
            if (! isset($row[$date_field])) {
                $row[$date_field] = null;
            }
            $key = $this->bookingKey($row['user_id'], $row[$date_field]);
            if (! isset($unique[$key])) {
                $unique[$key] = $row;

                continue;
            }
            $current_success = isset($unique[$key]['payment_status']) && $unique[$key]['payment_status'] === 'SUCCESS';
            $new_success = isset($row['payment_status']) && $row['payment_status'] === 'SUCCESS';
            if ((! $current_success && $new_success) || ($current_success === $new_success && intval($row['id']) > intval($unique[$key]['id']))) {
                $unique[$key] = $row;
            }
        }
        usort($unique, function ($a, $b) use ($date_field) {
            if ($a[$date_field] == $b[$date_field]) {
                return intval($b['id']) - intval($a['id']);
            }

            return intval($a[$date_field]) - intval($b[$date_field]);
        });

        return array_values($unique);
    }

    private function guestCount(mixed $booking): mixed
    {
        if (intval($booking['tickets']) > 0) {
            return intval($booking['tickets']);
        }
        $details = $this->unserializeArray($booking['table_details']);
        $count = 0;
        foreach (['table_size_of_ten_people', 'table_size_of_twelve_people'] as $field) {
            if (! empty($details[$field]) && is_array($details[$field])) {
                foreach ($details[$field] as $people) {
                    $count += intval($people);
                }
            }
        }

        return $count;
    }

    private function dietaryText(mixed $value): mixed
    {
        $data = $this->unserializeArray($value);
        if (! $data) {
            $value = trim((string) $value);

            return $this->isEmptySerializedValue($value) ? '' : $value;
        }
        $lines = [];
        foreach ($data as $item) {
            if (! is_array($item)) {
                continue;
            }
            $parts = [];
            foreach (['name', 'type', 'details'] as $field) {
                if (isset($item[$field]) && trim($item[$field]) !== '') {
                    $parts[] = trim($item[$field]);
                }
            }
            if ($parts) {
                $lines[] = implode(' - ', $parts);
            }
        }

        return implode(' | ', $lines);
    }

    private function drinksTotal(mixed $order): mixed
    {
        if (! $order) {
            return 0;
        }

        return isset($order['drinks_amount_total']) && floatval($order['drinks_amount_total']) > 0
            ? floatval($order['drinks_amount_total'])
            : floatval($order['grand_total']);
    }

    private function drinkProducts(mixed $nye = false): mixed
    {
        $packages = $nye
            ? [['match' => 'NYE Drinks Package', 'header' => 'NYE Drinks Package (Â£31.50)', 'price' => 31.50]]
            : [
                ['match' => 'Silver Package', 'header' => 'Silver Package (Â£19.95)', 'price' => 19.95],
                ['match' => 'Gold Package', 'header' => 'Gold Package (Â£59.95)', 'price' => 59.95],
                ['match' => 'Platinum Package', 'header' => 'Platinum Package (Â£65.00)', 'price' => 65],
            ];

        return array_merge($packages, [
            ['match' => 'Soft Drinks Token', 'header' => 'Soft Drinks Token (Â£2.95)', 'price' => 2.95],
            ['match' => 'Drinks Tokens', 'header' => 'Drinks Token (Alcoholic) (Â£6.50)', 'price' => 6.5],
            ['match' => 'Nozeco', 'header' => 'Nozeco (Alcohol-Free Sparkling) 75cl (Â£23.95)', 'price' => 23.95],
            ['match' => 'Prosecco, Di Maria - 75cl', 'header' => 'Prosecco Di Maria 75cl (Â£35.00)', 'price' => 35],
            ['match' => 'MAGNUM', 'header' => 'Prosecco Di Maria Magnum 1.5L (Â£65.00)', 'price' => 65],
            ['match' => 'Prosecco Rose', 'header' => 'Prosecco Rose, Di Maria 75cl (Â£35.00)', 'price' => 35],
            ['match' => 'Autrea-Roualet', 'header' => 'Champagne Brut NV Autrea-Roualet (Â£65.00)', 'price' => 65],
            ['match' => 'Veuve Clicquot', 'header' => 'Champagne Veuve Clicquot Brut NV (Â£95.00)', 'price' => 95],
            ['match' => 'Laurent Perrier', 'header' => 'Champagne Laurent Perrier Brut Rose (Â£120.00)', 'price' => 120],
            ['match' => 'Dr Zenzen', 'header' => 'Dr Zenzen Alcohol-Free Pinot Grigio 75cl (Â£24.95)', 'price' => 24.95],
            ['match' => 'Cape 312 Sauvignon', 'header' => 'Cape 312 Sauvignon Blanc (Â£26.50)', 'price' => 26.5],
            ['match' => 'Cortefresca Pinot Grigio DOC', 'header' => 'Cortefresca Pinot Grigio DOC Veneto (Â£26.50)', 'price' => 26.5],
            ['match' => 'Telegraph Road', 'header' => 'Telegraph Road Chardonnay (Â£29.50)', 'price' => 29.5],
            ['match' => 'Southern Cross', 'header' => 'Southern Cross Sauvignon Blanc (Â£29.50)', 'price' => 29.5],
            ['match' => 'Chablis Domaine', 'header' => 'Chablis Domaine Louis Moreau (Â£45.00)', 'price' => 45],
            ['match' => 'Hilmar Springs', 'header' => 'Hilmar Springs Blush Zinfandel (Â£24.95)', 'price' => 24.95],
            ['match' => 'Cortefresca Pinot Grigio Rose', 'header' => 'Cortefresca Pinot Grigio Rose (Â£24.95)', 'price' => 24.95],
            ['match' => 'Whispering Angel', 'header' => 'Whispering Angel Rose (Â£39.95)', 'price' => 39.95],
            ['match' => 'Cape 312 Shiraz', 'header' => 'Cape 312 Shiraz (Â£24.95)', 'price' => 24.95],
            ['match' => 'Roos Estate', 'header' => 'Roos Estate Merlot (Â£26.50)', 'price' => 26.5],
            ['match' => 'Altivo Rioja', 'header' => 'Altivo Rioja Crianza (Â£35.00)', 'price' => 35],
            ['match' => 'Chateau Saranceau', 'header' => 'Chateau Saranceau (Â£39.50)', 'price' => 39.5],
            ['match' => 'Chateauneuf-du-Pape', 'header' => 'Chateauneuf-du-Pape La Mirande (Â£49.50)', 'price' => 49.5],
            ['match' => 'Bucket of Beer', 'header' => 'Bucket of Beer (x10) (Â£65.00)', 'price' => 65],
            ['match' => 'Still Water', 'header' => 'Still Water 70cl (Â£6.75)', 'price' => 6.75],
            ['match' => 'Sparkling Water', 'header' => 'Sparkling Water 70cl (Â£6.75)', 'price' => 6.75],
        ]);
    }

    private function drinkProductIndex(mixed $name, mixed $products): mixed
    {
        foreach ($products as $index => $product) {
            if (stripos($name, $product['match']) !== false) {
                return $index;
            }
        }

        return false;
    }

    private function unserializeArray(mixed $value): mixed
    {
        if (is_array($value)) {
            return $value;
        }
        $data = @unserialize($value, ['allowed_classes' => false]);

        return is_array($data) ? $data : [];
    }

    private function isEmptySerializedValue(mixed $value): mixed
    {
        return in_array(trim((string) $value), ['a:0:{}', 'N;'], true);
    }

    private function bookingKey(mixed $user_id, mixed $date): mixed
    {
        return intval($user_id).':'.$this->formatDate('Y-m-d', intval($date));
    }

    private function excelDate(mixed $timestamp): mixed
    {
        $date = $this->formatDate('Y-m-d', intval($timestamp));

        return intval(floor(strtotime($date.' UTC') / 86400) + 25569);
    }

    private function eventDateCell(mixed $reference, mixed $timestamp): mixed
    {
        if (! is_numeric($timestamp) || ! is_finite((float) $timestamp) || (float) $timestamp <= 0) {
            return $this->textCell($reference, '');
        }
        $year = (int) $this->formatDate('Y', (int) $timestamp);
        if ($year < 1900 || $year > 9999) {
            return $this->textCell($reference, '');
        }

        return $this->numberCell($reference, $this->excelDate($timestamp), $this->report_date_style);
    }

    private function prepareReportDateStyle(): mixed
    {
        $this->report_date_style = 73;
        if (! file_exists($this->template) || ! class_exists('PharData') || ! class_exists('DOMDocument')) {
            return null;
        }
        try {
            $archive = new PharData($this->template);
            $document = new DOMDocument;
            if (! $document->loadXML($archive['xl/styles.xml']->getContent())) {
                return null;
            }
            $xpath = new DOMXPath($document);
            $xfs = $xpath->query('//*[local-name()="cellXfs"]')->item(0);
            $formats = $xpath->query('//*[local-name()="numFmts"]')->item(0);
            if (! $xfs || ! $formats) {
                return null;
            }
            $namespace = $document->documentElement->namespaceURI;
            $format_id = 164;
            foreach ($xpath->query('//*[local-name()="numFmt"]') as $format) {
                $format_id = max($format_id, (int) $format->getAttribute('numFmtId') + 1);
            }
            $format = $document->createElementNS($namespace, 'numFmt');
            $format->setAttribute('numFmtId', $format_id);
            $format->setAttribute('formatCode', 'dd/mm/yyyy');
            $formats->appendChild($format);
            $formats->setAttribute('count', $xpath->query('./*[local-name()="numFmt"]', $formats)->length);
            $styles = $xpath->query('./*[local-name()="xf"]', $xfs);
            $this->report_date_style = $styles->length;
            $style = $styles->item(min(72, $styles->length - 1))->cloneNode(true);
            $style->setAttribute('numFmtId', $format_id);
            $style->setAttribute('applyNumberFormat', '1');
            $xfs->appendChild($style);
            $xfs->setAttribute('count', $this->report_date_style + 1);

            return $document->saveXML();
        } catch (Throwable $exception) {
            $this->report_date_style = 73;

            return null;
        }
    }

    private function worksheet(string $cols, array $rows, string $dimension, array $merges = [], ?string $filter_range = null, int $freeze_rows = 0): string
    {
        $view = '<sheetView workbookViewId="0"/>';
        if ($freeze_rows > 0) {
            $view = '<sheetView workbookViewId="0"><pane ySplit="'.(int) $freeze_rows.'" topLeftCell="A'.($freeze_rows + 1).'" activePane="bottomLeft" state="frozen"/><selection pane="bottomLeft" activeCell="A'.($freeze_rows + 1).'" sqref="A'.($freeze_rows + 1).'"/></sheetView>';
        }
        $filter_xml = $filter_range !== null ? '<autoFilter ref="'.$this->escape($filter_range).'"/>' : '';
        $merge_xml = '';
        if ($merges) {
            $merge_xml = '<mergeCells count="'.count($merges).'">';
            foreach ($merges as $merge) {
                $merge_xml .= '<mergeCell ref="'.$merge.'"/>';
            }
            $merge_xml .= '</mergeCells>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'.
            '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'.
            '<dimension ref="'.$dimension.'"/><sheetViews>'.$view.'</sheetViews>'.
            '<sheetFormatPr defaultRowHeight="15"/>'.$cols.'<sheetData>'.implode('', $rows).'</sheetData>'.$filter_xml.$merge_xml.
            '<pageMargins left="0.7" right="0.7" top="0.75" bottom="0.75" header="0.3" footer="0.3"/>'.
            '</worksheet>';
    }

    private function row(mixed $number, mixed $cells, mixed $height = null): mixed
    {
        $height_xml = $height !== null ? ' ht="'.$height.'" customHeight="1"' : '';

        return '<row r="'.$number.'"'.$height_xml.'>'.implode('', $cells).'</row>';
    }

    private function textCell(mixed $reference, mixed $value, mixed $style = null): mixed
    {
        if ($this->isEmptySerializedValue($value)) {
            $value = '';
        }
        $style_xml = $style !== null ? ' s="'.$style.'"' : '';

        return '<c r="'.$reference.'"'.$style_xml.' t="inlineStr"><is><t xml:space="preserve">'.$this->escape($value).'</t></is></c>';
    }

    private function numberCell(mixed $reference, mixed $value, mixed $style = null): mixed
    {
        $style_xml = $style !== null ? ' s="'.$style.'"' : '';
        $value = is_numeric($value) ? round(floatval($value), 2) : 0;

        return '<c r="'.$reference.'"'.$style_xml.' t="n"><v>'.$value.'</v></c>';
    }

    private function formulaCell(mixed $reference, mixed $formula, mixed $value, mixed $style = null): mixed
    {
        $style_xml = $style !== null ? ' s="'.$style.'"' : '';

        return '<c r="'.$reference.'"'.$style_xml.'><f>'.$this->escape($formula).'</f><v>'.round(floatval($value), 2).'</v></c>';
    }

    private function escape(mixed $value): mixed
    {
        return htmlspecialchars((string) $value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function portableWorkbookFiles(): mixed
    {
        return [
            '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'.
                '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'.
                '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'.
                '<Default Extension="xml" ContentType="application/xml"/>'.
                '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'.
                '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'.
                '<Override PartName="/xl/worksheets/sheet2.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'.
                '<Override PartName="/xl/worksheets/sheet3.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'.
                '<Override PartName="/xl/worksheets/sheet4.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'.
                '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'.
                '</Types>',
            '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'.
                '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'.
                '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'.
                '</Relationships>',
            'xl/workbook.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'.
                '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'.
                '<bookViews><workbookView activeTab="0" firstSheet="0"/></bookViews>'.
                '<sheets>'.
                '<sheet name="Accounts Sheet Christmas &amp; NYE" sheetId="1" state="visible" r:id="rId1"/>'.
                '<sheet name="Food Sheet Christmas" sheetId="2" state="visible" r:id="rId2"/>'.
                '<sheet name="Drinks Sheet Christmas" sheetId="3" state="visible" r:id="rId3"/>'.
                '<sheet name="Drinks Sheet NYE" sheetId="4" state="visible" r:id="rId4"/>'.
                '</sheets><calcPr calcId="0" fullCalcOnLoad="1" forceFullCalc="1"/></workbook>',
            'xl/_rels/workbook.xml.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'.
                '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'.
                '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'.
                '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet2.xml"/>'.
                '<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet3.xml"/>'.
                '<Relationship Id="rId4" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet4.xml"/>'.
                '<Relationship Id="rId5" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'.
                '</Relationships>',
            'xl/styles.xml' => $this->portableStyles(),
        ];
    }

    private function portableStyles(): mixed
    {
        $default_xf = '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>';
        $xfs = array_fill(0, max(74, $this->report_date_style + 1), $default_xf);
        $header_xf = '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>';
        $currency_xf = '<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1"/>';
        $xfs[1] = $header_xf;
        $xfs[2] = $header_xf;
        $xfs[3] = '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1"/>';
        $xfs[8] = $header_xf;
        $xfs[19] = $currency_xf;
        $xfs[20] = $currency_xf;
        $xfs[21] = $currency_xf;
        $xfs[22] = '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1"/>';
        $xfs[23] = '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"/>';
        $xfs[25] = '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1"/>';
        $xfs[31] = '<xf numFmtId="164" fontId="1" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1"/>';
        $xfs[34] = '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="center"/></xf>';
        $xfs[35] = '<xf numFmtId="0" fontId="1" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center"/></xf>';
        $xfs[36] = $xfs[35];
        $xfs[37] = '<xf numFmtId="0" fontId="0" fillId="3" borderId="1" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>';
        $xfs[71] = '<xf numFmtId="165" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1"/>';
        $xfs[72] = $xfs[71];
        $xfs[$this->report_date_style] = '<xf numFmtId="166" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1"/>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'.
            '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'.
            '<numFmts count="3"><numFmt numFmtId="164" formatCode="Â£#,##0.00"/><numFmt numFmtId="165" formatCode="dd-mm-yyyy"/><numFmt numFmtId="166" formatCode="dd/mm/yyyy"/></numFmts>'.
            '<fonts count="3">'.
            '<font><sz val="11"/><color theme="1"/><name val="Calibri"/><family val="2"/></font>'.
            '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/><family val="2"/></font>'.
            '<font><b/><sz val="16"/><color rgb="FF77265C"/><name val="Calibri"/><family val="2"/></font>'.
            '</fonts>'.
            '<fills count="5"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'.
            '<fill><patternFill patternType="solid"><fgColor rgb="FF343A40"/><bgColor indexed="64"/></patternFill></fill>'.
            '<fill><patternFill patternType="solid"><fgColor rgb="FFD9D9D9"/><bgColor indexed="64"/></patternFill></fill>'.
            '<fill><patternFill patternType="solid"><fgColor rgb="FFC49A3A"/><bgColor indexed="64"/></patternFill></fill></fills>'.
            '<borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border>'.
            '<border><left style="thin"><color rgb="FF000000"/></left><right style="thin"><color rgb="FF000000"/></right><top style="thin"><color rgb="FF000000"/></top><bottom style="thin"><color rgb="FF000000"/></bottom><diagonal/></border></borders>'.
            '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'.
            '<cellXfs count="'.count($xfs).'">'.implode('', $xfs).'</cellXfs>'.
            '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'.
            '</styleSheet>';
    }

    private function createZip(mixed $files): mixed
    {
        $local_data = '';
        $central_data = '';
        $offset = 0;
        $count = 0;
        $year = max(1980, intval($this->formatDate('Y')));
        $dos_time = (intval($this->formatDate('H')) << 11) | (intval($this->formatDate('i')) << 5) | intval($this->formatDate('s')) / 2;
        $dos_date = (($year - 1980) << 9) | (intval($this->formatDate('n')) << 5) | intval($this->formatDate('j'));

        foreach ($files as $name => $data) {
            $name = str_replace('\\', '/', $name);
            $uncompressed_size = strlen($data);
            $compressed = function_exists('gzdeflate') ? gzdeflate($data, 9) : false;
            $method = $compressed !== false ? 8 : 0;
            if ($compressed === false) {
                $compressed = $data;
            }
            $compressed_size = strlen($compressed);
            $crc = hexdec(hash('crc32b', $data));
            $local_header = pack('VvvvvvVVVvv', 0x04034B50, 20, 0, $method, $dos_time, $dos_date, $crc, $compressed_size, $uncompressed_size, strlen($name), 0);
            $local_entry = $local_header.$name.$compressed;
            $local_data .= $local_entry;
            $central_data .= pack('VvvvvvvVVVvvvvvVV', 0x02014B50, 0x0314, 20, 0, $method, $dos_time, $dos_date, $crc, $compressed_size, $uncompressed_size, strlen($name), 0, 0, 0, 0, 0, $offset).$name;
            $offset += strlen($local_entry);
            $count++;
        }

        $end = pack('VvvvvVVv', 0x06054B50, 0, 0, $count, $count, strlen($central_data), strlen($local_data), 0);

        return $local_data.$central_data.$end;
    }

    private function column(mixed $number): mixed
    {
        $column = '';
        while ($number > 0) {
            $number--;
            $column = chr(65 + ($number % 26)).$column;
            $number = intval($number / 26);
        }

        return $column;
    }

    private function formatDate(string $format, mixed $timestamp = null): string
    {
        return Carbon::createFromTimestamp($timestamp ?? time(), config('legacy.timezone'))->format($format);
    }
}
