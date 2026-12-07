<?php
namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordFormValidationTest extends TestCase
{
    use RefreshDatabase;
    public function test_personal_password_form_rejects_long_utf8_password_and_valid_retry_succeeds(): void
    {
        $user=User::factory()->create(['password_hash'=>'Original-test-password']);
        $long=str_repeat('汉',30);
        $this->actingAs($user)->from('/settings/password')->put('/settings/password',[
            'current_password'=>'Original-test-password','password'=>$long,'password_confirmation'=>$long,
        ])->assertSessionHasErrors('password');
        $this->assertTrue(Hash::check('Original-test-password',$user->fresh()->getAuthPassword()));
        $this->assertNull(session()->getOldInput('password'));
        $this->put('/settings/password',['current_password'=>['invalid'],'password'=>'New-test-password','password_confirmation'=>'New-test-password'])->assertSessionHasErrors('current_password');
        $this->put('/settings/password',['current_password'=>'Original-test-password','password'=>'New-test-password','password_confirmation'=>'New-test-password'])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('New-test-password',$user->fresh()->getAuthPassword()));
    }
    public function test_reset_form_rejects_long_utf8_password_without_consuming_valid_reset_link(): void
    {
        $user=User::factory()->create(['password_hash'=>'Original-test-password']);
        $token=Password::createToken($user);$long=str_repeat('汉',30);
        $this->from('/reset-password/'.$token)->post('/reset-password',[
            'token'=>$token,'email'=>$user->email,'password'=>$long,'password_confirmation'=>$long,
        ])->assertSessionHasErrors('password');
        $this->assertTrue(Hash::check('Original-test-password',$user->fresh()->getAuthPassword()));
        $this->post('/reset-password',['token'=>$token,'email'=>$user->email,'password'=>'New-test-password','password_confirmation'=>'New-test-password'])->assertRedirect('/login')->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('New-test-password',$user->fresh()->getAuthPassword()));
    }
}
