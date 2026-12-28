<?php

namespace Tests\Feature;

use App\Models\BookingOrder;
use App\Models\BookingPlace;
use App\Models\ConfirmationRecipient;
use App\Models\ContentPage;
use App\Models\DrinksOrder;
use App\Models\EmailLog;
use App\Models\EmailTemplate;
use App\Models\FoodSubmission;
use App\Models\GalleryImage;
use App\Models\LegacyCustomer;
use App\Models\MenuChoice;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AdminUiConsistencyTest extends TestCase
{
    use DatabaseTransactions;

    public function test_relocated_export_links_keep_each_modules_existing_filters(): void
    {
        $this->actingAs(User::factory()->administrator()->create(), 'admin');
        foreach ([
            ['orders', ['view' => 'overdue', 'menu_added' => '0'], 'orders.csv'],
            ['food-submissions', ['q' => 'Alex', 'event_date' => '2030-12-20'], 'food-menus.csv'],
            ['drinks-orders', ['q' => 'Alex', 'event_date' => '2030-12-20'], 'drinks-orders.csv'],
            ['confirmation-recipients', ['q' => 'example', 'status' => '1'], 'confirmation-recipients.csv'],
        ] as [$module,$filters,$filename]) {
            $response = $this->get(route('admin.'.$module.'.index', $filters))->assertOk();
            $xpath = $this->document($response->getContent());
            $link = $xpath->query('//main//div[contains(@class,"admin-header-actions")]/a[contains(@href,"/export")]')->item(0);
            $this->assertNotNull($link);
            $href = $link->getAttribute('href');
            parse_str(parse_url($href, PHP_URL_QUERY), $query);
            $this->assertSame($filters, $query);
            $this->get($href)->assertOk()->assertDownload($filename);
            $reset = $xpath->query('//main//form[contains(@class,"admin-filters")]/a')->item(0);
            $this->assertSame(route('admin.'.$module.'.index'), $reset->getAttribute('href'));
        }
    }

    public function test_edit_pages_keep_save_forms_fields_csrf_and_update_methods(): void
    {
        $this->actingAs(User::factory()->administrator()->create(), 'admin');
        foreach ([
            ['customers', LegacyCustomer::class, ['first_name', 'email', 'password']],
            ['booking-places', BookingPlace::class, ['table_booking_date', 'table_of_ten', 'image']],
            ['menu-choices', MenuChoice::class, ['menu_name', 'category', 'event_type']],
            ['pages', ContentPage::class, ['title', 'description']],
            ['email-templates', EmailTemplate::class, ['title', 'subject', 'description', 'who_receive', 'other']],
            ['confirmation-recipients', ConfirmationRecipient::class, ['email']],
            ['gallery', GalleryImage::class, ['title', 'image']],
            ['food-submissions', FoodSubmission::class, ['user_id', 'date', 'menu[0][first_name]', 'cheese_board_quantity']],
            ['drinks-orders', DrinksOrder::class, ['user_id', 'event_date', 'contact_email', 'items[0][price]']],
        ] as [$module,$model,$fields]) {
            $record = $model::factory()->create();
            $response = $this->get(route('admin.'.$module.'.edit', $record->id))->assertOk();
            $this->capture($module.'-edit', $response->getContent());
            $xpath = $this->document($response->getContent());
            $form = $xpath->query('//main//form[@action="'.route('admin.'.$module.'.update', $record->id).'"]')->item(0);
            $this->assertNotNull($form, $module);
            $this->assertSame('POST', $form->getAttribute('method'));
            $this->assertSame('PUT', $xpath->query('.//input[@name="_method"]', $form)->item(0)->getAttribute('value'));
            $this->assertNotSame('', $xpath->query('.//input[@name="_token"]', $form)->item(0)->getAttribute('value'));
            $this->assertSame(1, $xpath->query('.//button[@type="submit"]', $form)->length);
            foreach ($fields as $field) {
                $this->assertNotNull($xpath->query('.//*[@name="'.$field.'"]', $form)->item(0), $module.': '.$field);
            }
            $this->assertSame(1, $xpath->query('//main//div[contains(@class,"admin-header-actions")]/a[@href="'.route('admin.'.$module.'.index').'"]')->length);
            if (in_array($module, ['pages', 'email-templates', 'confirmation-recipients'], true)) {
                $detail = $this->get(route('admin.'.$module.'.show', $record->id))->assertOk();
                $this->capture($module.'-detail', $detail->getContent());
            }
        }
        foreach (['customers', 'booking-places', 'menu-choices', 'pages', 'email-templates', 'confirmation-recipients', 'gallery', 'food-submissions', 'drinks-orders'] as $module) {
            $response = $this->get(route('admin.'.$module.'.index'))->assertOk();
            $this->capture($module.'-populated', $response->getContent());
        }
        ContentPage::factory()->count(2)->create();
        $pages = $this->get(route('admin.pages.index', ['per_page' => 1]))->assertOk();
        $this->capture('pages-pagination', $pages->getContent());
        $log = EmailLog::factory()->create();
        $logDetail = $this->get(route('admin.email-logs.show', $log->id))->assertOk();
        $this->capture('email-logs-detail', $logDetail->getContent());
    }

    public function test_booking_detail_keeps_payment_ticket_email_and_export_actions(): void
    {
        $booking = BookingOrder::factory()->create();
        $response = $this->actingAs(User::factory()->administrator()->create(), 'admin')->get(route('admin.orders.show', $booking->id))->assertOk();
        $this->capture('orders-detail', $response->getContent());
        $xpath = $this->document($response->getContent());
        foreach (['payment', 'generate-ticket', 'email'] as $action) {
            $form = $xpath->query('//main//form[@action="'.route('admin.orders.'.$action, $booking->id).'"]')->item(0);
            $this->assertNotNull($form, $action);
            $this->assertSame('POST', $form->getAttribute('method'));
            $this->assertNotNull($xpath->query('.//input[@name="_token"]', $form)->item(0));
            $this->assertNotNull($xpath->query('.//button[@type="submit"]', $form)->item(0));
        }
        foreach (['edit', 'single-export'] as $action) {
            $this->assertSame(1, $xpath->query('//main//div[contains(@class,"admin-header-actions")]/a[@href="'.route('admin.orders.'.$action, $booking->id).'"]')->length);
        }
    }

    private function document(string $html): \DOMXPath
    {
        $document = new \DOMDocument;
        @$document->loadHTML($html);

        return new \DOMXPath($document);
    }

    private function capture(string $name, string $html): void
    {
        $directory = getenv('ADMIN_UI_CAPTURE_DIR');
        if (! $directory) {
            return;
        }
        if (! is_dir($directory)) {
            mkdir($directory,0770,true);
        }
        file_put_contents($directory.'/'.$name.'.html',$html);
    }
}
