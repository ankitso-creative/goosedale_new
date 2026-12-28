<?php

namespace App\Services\Admin;

use App\Models\BookingOrder;
use App\Repositories\Admin\OrderRepository;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\SvgWriter;

class TicketService
{
    public function __construct(private DocumentService $documents, private OrderRepository $orders) {}

    public function payload(BookingOrder $order): string
    {
        return 'Name = '.$order->customer->name."\n\t\t\tTickets = ".$order->tickets;
    }

    public function generate(BookingOrder $order): BookingOrder
    {
        $qr = (new SvgWriter)->write(new QrCode(data: $this->payload($order), errorCorrectionLevel: ErrorCorrectionLevel::High, size: 300, margin: 24));
        $pdf = $this->documents->render('admin.documents.ticket', ['order' => $order, 'qr' => $qr->getDataUri()], [0, 0, 539, 669], 'landscape');
        $this->orders->save($order, ['ticket_qr_code' => $this->documents->store($qr->getString(), 'svg'), 'ticket_pdf' => $this->documents->store($pdf)]);

        return $order;
    }
}
