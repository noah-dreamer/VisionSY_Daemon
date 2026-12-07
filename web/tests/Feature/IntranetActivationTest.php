<?php
namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IntranetActivationTest extends TestCase
{
    use RefreshDatabase;
    private const SECRET = 'isolated-unit-probe-key-never-deploy-this';
    private function user(): User
    {
        return User::factory()->create(['status'=>'pending_activation','email_verified_at'=>now()]);
    }
    private function proof(string $nonce, int $expiry): string
    {
        $body = $nonce.'.'.$expiry;
        return $body.'.'.hash_hmac('sha256', $body, self::SECRET);
    }
    public function test_valid_session_bound_probe_proof_activates_and_consumes_challenge(): void
    {
        config(['visionsy.intranet_probe_secret'=>self::SECRET]);$user=$this->user();
        $this->actingAs($user)->get('/dashboard')->assertOk();
        $nonce=session('intranet_proof.nonce');$this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/',$nonce);
        $this->post('/dashboard/recheck-activation',['intranet_proof'=>$this->proof($nonce,time()+60)])
            ->assertRedirect('/dashboard')->assertSessionMissing('intranet_proof.nonce');
        $this->assertTrue($user->fresh()->isActive());$this->assertNotNull($user->fresh()->activated_at);
    }
    public function test_missing_expired_wrong_signature_and_other_session_proofs_cannot_activate(): void
    {
        config(['visionsy.intranet_probe_secret'=>self::SECRET]);$user=$this->user();
        $this->actingAs($user)->get('/dashboard');$nonce=session('intranet_proof.nonce');
        foreach ([['is_campus'=>true], ['intranet_proof'=>$this->proof($nonce,time()-1)],
            ['intranet_proof'=>$this->proof(str_repeat('a',64),time()+60)],
            ['intranet_proof'=>$nonce.'.'.(time()+60).'.'.str_repeat('0',64)]] as $input) {
            $this->post('/dashboard/recheck-activation',$input)->assertRedirect('/dashboard');
            $this->assertFalse($user->fresh()->isActive());$this->assertSame($nonce,session('intranet_proof.nonce'));
        }
        $other=$this->user();$this->actingAs($other)->post('/dashboard/recheck-activation',
            ['intranet_proof'=>$this->proof($nonce,time()+60)])->assertRedirect('/dashboard');
        $this->assertFalse($other->fresh()->isActive());
    }
    public function test_unconfigured_probe_fails_closed_and_malformed_form_is_validated(): void
    {
        config(['visionsy.intranet_probe_secret'=>'']);$user=$this->user();
        $this->actingAs($user)->get('/dashboard')->assertOk()->assertViewHas('intranetChallenge','');
        $this->post('/dashboard/recheck-activation',['is_campus'=>true])->assertRedirect('/dashboard');
        $this->assertFalse($user->fresh()->isActive());
        $this->post('/dashboard/recheck-activation',['intranet_proof'=>['unexpected']])->assertSessionHasErrors('intranet_proof');
    }
}
