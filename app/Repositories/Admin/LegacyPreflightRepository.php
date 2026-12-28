<?php

namespace App\Repositories\Admin;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class LegacyPreflightRepository
{
    public const TABLES = ['tbl_admin', 'tbl_booking_places', 'tbl_cheese_board_checkout', 'tbl_confirmation_mail', 'tbl_drinks_orders', 'tbl_email_logs', 'tbl_forget_password', 'tbl_mails', 'tbl_manu_choices', 'tbl_media', 'tbl_media_images', 'tbl_order', 'tbl_order_menu', 'tbl_pages', 'tbl_session_order', 'tbl_settings', 'tbl_users'];

    public function inspect(string $name): array
    {
        if (! in_array($name, self::TABLES, true)) {
            throw new \InvalidArgumentException('Unknown legacy table.');
        }
        if (! Schema::hasTable($name)) {
            return ['exists' => false, 'columns' => [], 'target_rows' => null];
        }

        return ['exists' => true, 'columns' => Schema::getColumnListing($name), 'target_rows' => DB::table($name)->count()];
    }
}
