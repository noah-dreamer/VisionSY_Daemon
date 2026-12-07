<?php
namespace Tests\Feature;

use App\Models\ManagementApiKey;
use App\Models\MediaResource;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class RateLimitIsolationTest extends TestCase
{
    use RefreshDatabase;
    public function test_signed_thumbnail_views_do_not_exhaust_guest_captcha_and_captcha_still_enforces_its_limit(): void
    {
        $resource = MediaResource::create(['title'=>'Thumbnail', 'original_name'=>'test.jpg', 'original_ext'=>'jpg',
            'type'=>'image', 'mime'=>'image/jpeg', 'size_bytes'=>1, 'checksum_sha256'=>str_repeat('a',64),
            'storage_dir'=>'rate-isolation-test', 'has_thumb'=>false]);
        $url = URL::temporarySignedRoute('management.thumbnail', now()->addMinutes(3), ['resource'=>$resource->id]);
        // A valid signed request consumes the real thumbnail limiter, even when no derivative exists.
        for ($i=0; $i<32; $i++) {$this->get($url)->assertNotFound();}
        for ($i=0; $i<30; $i++) {$this->getJson('/captcha/challenge')->assertOk();}
        $this->getJson('/captcha/challenge')->assertStatus(429);
    }
    public function test_management_reads_do_not_exhaust_native_upload_budget(): void
    {
        $admin = User::factory()->systemAdmin()->create();
        $token = ManagementApiKey::issue($admin, 'Rate isolation')['token'];
        for ($i=0; $i<31; $i++) {
            $this->withHeader('Authorization','Bearer '.$token)->getJson('/api/management/v1/info')->assertOk();
        }
        $this->actingAs($admin)->postJson('/media/upload',[])->assertUnprocessable()->assertJsonValidationErrors('file');
    }
}
