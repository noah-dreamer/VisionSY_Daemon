<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
    }

    public function test_active_user_sees_permissions_and_connection(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertDontSee('进入媒体库')
            ->assertSee('连接信息')->assertSee('账号权限');
    }

    public function test_disabled_user_sees_disabled_notice(): void
    {
        $user = User::factory()->disabled()->create();

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('账号已被禁用')
            ->assertDontSee('进入媒体库');
    }

    public function test_pending_email_user_is_prompted_to_verify(): void
    {
        $user = User::factory()->pendingEmailVerification()->create();

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('请先验证邮箱');
    }

    public function test_primary_navigation_has_one_selected_route_per_bar(): void
    {
        foreach (['/' => '首页', '/media' => '素材库', '/about' => '关于'] as $path => $label) {
            $response = $this->get($path)->assertOk();
            $dom = new \DOMDocument;
            $dom->loadHTML('<?xml encoding="UTF-8">'.$response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
            $xpath = new \DOMXPath($dom);
            foreach (['vs-tabs', 'vs-dock'] as $bar) {
                $active = $xpath->query('//nav[contains(@class,"'.$bar.'")]//a[@aria-current="page"]');
                $this->assertSame(1, $active->length);
                $this->assertSame($label, trim($active->item(0)->textContent));
            }
        }
    }

    public function test_home_page_renders_brand(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('VisionSY')
            ->assertSee('分级下载')
            ->assertSee('校园网激活');
    }
}
