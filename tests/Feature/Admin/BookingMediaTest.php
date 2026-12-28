<?php

namespace Tests\Feature\Admin;

use App\Models\BookingOrder;
use App\Models\BookingPlace;
use App\Models\GalleryImage;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BookingMediaTest extends TestCase
{
    use DatabaseTransactions;

    private function png(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('image.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII='));
    }

    public function test_event_totals_availability_and_updates_are_validated(): void
    {
        $data = ['table_booking_date' => '2030-12-24', 'table_of_ten' => 3, 'table_of_twelve' => 2, 'price' => '85.50', 'discount' => 10, 'category' => 0];
        $this->actingAs(User::factory()->administrator()->create(), 'admin')->post('/admin/booking-places', $data + ['numbers_of_table' => 999])->assertRedirect('/admin/booking-places');
        $event = BookingPlace::sole();
        $this->assertSame(5, $event->numbers_of_table);
        $this->assertSame('85.50', $event->price);
        $this->assertSame('2030-12-24', Carbon::createFromTimestamp($event->table_booking_date, config('legacy.timezone'))->format('Y-m-d'));
        $this->patchJson('/admin/booking-places/'.$event->id.'/sold', ['sold' => 1])->assertOk()->assertJsonPath('data.sold', 1);
        $this->put('/admin/booking-places/'.$event->id, array_replace($data, ['table_of_ten' => 4, 'category' => 1]))->assertRedirect('/admin/booking-places');
        $this->assertSame(6, $event->fresh()->numbers_of_table);
        $this->get('/admin/booking-places?category=1&sold=1')->assertOk()->assertViewHas('records', fn ($records) => $records->total() === 1);
        $this->post('/admin/booking-places', array_replace($data, ['table_of_ten' => -1, 'price' => 'bad']))->assertSessionHasErrors(['table_of_ten', 'price']);
        $this->get('/admin/booking-places/'.$event->id.'/edit')->assertOk();
        $this->delete('/admin/booking-places/'.$event->id)->assertRedirect('/admin/booking-places');
    }

    public function test_gallery_upload_uses_secure_storage_and_retains_existing_path_on_edit(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->administrator()->create(), 'admin')->post('/admin/gallery', ['title' => 'Photo', 'image' => $this->png()])->assertRedirect('/admin/gallery');
        $record = GalleryImage::sole();
        $path = $record->attachment;
        Storage::disk('public')->assertExists($path);
        $this->get('/admin/gallery/'.$record->id.'/download')->assertOk()->assertDownload(basename($path));
        $this->put('/admin/gallery/'.$record->id, ['title' => 'Changed', 'uploaded_logo' => '../../.env'])->assertRedirect('/admin/gallery');
        $this->assertSame($path, $record->fresh()->attachment);
        $this->assertSame('Changed', $record->fresh()->title);
        $this->get('/admin/gallery?q=Changed')->assertOk();
        $this->delete('/admin/gallery/'.$record->id)->assertRedirect('/admin/gallery');
        Storage::disk('public')->assertExists($path);
    }

    public function test_upload_and_access_failures_do_not_bypass_security(): void
    {
        $this->post('/admin/gallery', [])->assertRedirect('/admin');
        $this->actingAs(User::factory()->create(), 'admin')->post('/admin/booking-places', [])->assertForbidden();
        $this->actingAs(User::factory()->administrator()->create(), 'admin')->post('/admin/gallery', ['title' => 'Bad', 'image' => UploadedFile::fake()->createWithContent('script.php', '<?php bad();')])->assertSessionHasErrors('image');
        $this->assertSame(0, GalleryImage::count());
        $this->get('/admin/gallery/99999/download')->assertNotFound();
    }

    public function test_booked_events_cannot_be_deleted_or_detached_from_their_bookings(): void
    {
        $order = BookingOrder::factory()->create();
        $event = BookingPlace::factory()->create(['table_booking_date' => $order->table_booking_date, 'category' => 1]);
        $this->actingAs(User::factory()->administrator()->create(), 'admin')->delete('/admin/booking-places/'.$event->id)->assertSessionHasErrors('event');
        $this->put('/admin/booking-places/'.$event->id, ['table_booking_date' => '2031-12-31', 'table_of_ten' => 10, 'table_of_twelve' => 0, 'price' => '100.00', 'discount' => 0, 'category' => 1])->assertSessionHasErrors('table_booking_date');
        $this->assertSame($order->table_booking_date, $event->fresh()->table_booking_date);
    }
}
