<?php

namespace Tests\Feature;

use App\Services\TicketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Concerns\CreatesHelpdeskFixtures;
use Tests\TestCase;

class TicketAttachmentTest extends TestCase
{
    use CreatesHelpdeskFixtures, RefreshDatabase;

    public function test_uploaded_photo_is_private_and_served_only_to_allowed_users(): void
    {
        Storage::fake('local');
        $category = $this->makeCategory();
        $technician = $this->makeTechnician($category);
        $user = $this->makeUser();
        $file = UploadedFile::fake()->create('foto-kerusakan.jpg', 40, 'image/jpeg');

        $ticket = app(TicketService::class)->create($user, $this->ticketPayload($category), 'web', [$file]);
        $attachment = $ticket->attachments()->firstOrFail();

        $this->assertStringStartsWith('uploads/tickets/'.$ticket->id.'/', $attachment->path);
        Storage::disk('local')->assertExists($attachment->path);
        $this->assertFileDoesNotExist(public_path($attachment->path));
        $this->assertSame(route('attachments.show', $attachment), $attachment->url());

        $this->get($attachment->url())->assertRedirect(route('login'));
        foreach ([$user, $technician->user, $this->makeUser('admin')] as $allowed) {
            $this->actingAs($allowed)->get($attachment->url())->assertOk();
        }
        $this->actingAs($this->makeUser())->get($attachment->url())->assertForbidden();
        $this->actingAs($this->makeUser('technician'))->get($attachment->url())->assertForbidden();
    }
}
