<?php

namespace App\Services\Admin;

use App\Jobs\Admin\SendBookingEmail;
use App\Mail\Admin\LoggedEmail;
use App\Repositories\Admin\DrinksOrderRepository;
use App\Repositories\Admin\EmailLogRepository;
use App\Repositories\Admin\EmailTemplateRepository;
use App\Repositories\Admin\OrderRepository;
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class BookingEmailService
{
    public function __construct(private OrderRepository $orders, private DrinksOrderRepository $drinks, private EmailTemplateRepository $templates, private EmailLogRepository $logs) {}

    public function queue(string $type, int $id, string $kind = 'confirmation'): void
    {
        $this->message($type, $id, $kind);
        SendBookingEmail::dispatch($type, $id, $kind)->onConnection('database')->afterCommit();
    }

    public function message(string $type, int $id, string $kind): array
    {
        if ($type === 'drinks') {
            $record = $this->drinks->find($id);
            $message = ['email' => $record->contact_email, 'subject' => 'Your Goosedale Drinks Order Confirmation', 'html' => view('admin.emails.drinks', ['record' => $record])->render(), 'pdf' => $record->drinks_order_pdf];
        } elseif ($type === 'order' && in_array($kind, ['confirmation', 'reminder'], true)) {
            $order = $this->orders->find($id);
            $date = Carbon::createFromTimestamp($order->table_booking_date, config('legacy.timezone'));
            $details = $order->tableDetails();
            if (! $order->customer) {
                throw ValidationException::withMessages(['email' => 'The booking customer is missing.']);
            }
            $template = $kind === 'reminder'
                ? $this->templates->bySlug('reminder_email')
                : ($date->format('m-d') === '12-31' ? null : $this->templates->bySlug('stock_brook_christmas_party_booking_email'));
            if ($kind === 'reminder' && ! $template) {
                throw ValidationException::withMessages(['email' => 'Create the reminder_email template before sending reminders.']);
            }
            if ($template) {
                $values = ['name' => $order->customer->name, 'booking_date' => $date->format('d F Y'), 'booking_date_time' => $date->format('l F d'), 'total_tbl' => (int) ($details['table_size_of_ten'] ?? 0) + (int) ($details['table_size_of_twelve'] ?? 0), 'total_people' => $order->tickets ?: array_sum($details['table_size_of_ten_people'] ?? []) + array_sum($details['table_size_of_twelve_people'] ?? []), 'total_amount' => $order->total_amount, 'discount' => $order->discount, 'amount_paid' => $order->deposit_amount, 'amount_due' => $order->pending_amount];
                $replace = [];
                foreach ($values as $key => $value) {
                    $replace['{{'.$key.'}}'] = e((string) $value);
                }
                $html = strtr($template->description, $replace);
                $subject = $template->subject;
            } else {
                $html = view('admin.emails.booking', ['order' => $order])->render();
                $subject = $date->format('m-d') === '12-31' ? 'Your New Year’s Eve Party Confirmation At Goosedale' : 'Your Christmas Party Confirmation At Goosedale Christmas Event';
            }
            $message = ['email' => $order->customer->email, 'subject' => $subject, 'html' => $html, 'pdf' => $kind === 'confirmation' ? $order->ticket_pdf : ''];
        } else {
            throw new \InvalidArgumentException('Unsupported booking email.');
        }
        Validator::make($message, ['email' => ['required', 'email', 'max:254'], 'subject' => ['required', 'string', 'max:255', 'not_regex:/[\r\n]/']])->validate();

        return $message;
    }

    public function deliver(string $type, int $id, string $kind): void
    {
        $message = $this->message($type, $id, $kind);
        $mail = new LoggedEmail($message['subject'], $message['html']);
        if ($message['pdf']) {
            if (! preg_match('~^documents/[a-f0-9-]{36}[.]pdf$~D', $message['pdf']) || ! Storage::disk('private_media')->exists($message['pdf'])) {
                throw new \RuntimeException('Private PDF attachment is unavailable; regenerate it before sending.');
            }
            $mail->attachData(Storage::disk('private_media')->get($message['pdf']), 'goosedale-'.$type.'-'.$id.'.pdf', ['mime' => 'application/pdf']);
        }
        Mail::to($message['email'])->send($mail);
        $this->logs->record(['description' => $message['html'], 'email_to' => $message['email'], 'subject' => $message['subject'], 'action' => 'Manually', 'role' => 'Customer', 'created_on' => time(), 'updated_on' => time()]);
        if ($type === 'order' && $kind === 'confirmation') {
            $this->orders->save($this->orders->find($id), ['confirmation_email_is_sent' => 1, 'updated_on' => time()]);
        }
    }
}
