<?php

namespace MobileMoney\Tests\Unit;

use MobileMoney\Services\MobileMoneyManager;
use MobileMoney\Exceptions\MobileMoneyException;
use Orchestra\Testbench\TestCase;
use MobileMoney\MobileMoneyServiceProvider;

class MobileMoneyManagerTest extends TestCase
{
    protected function getPackageProviders($app)
    {
        return [MobileMoneyServiceProvider::class];
    }

    protected function getEnvironmentSetUp($app)
    {
        // Configuration de test
        $app['config']->set('mobile-money.default', 'mtn');
        $app['config']->set('mobile-money.mtn.enabled', true);
        $app['config']->set('mobile-money.airtel.enabled', true);
    }

    /** @test */
    public function it_can_detect_mtn_provider_from_phone_number()
    {
        $manager = new MobileMoneyManager();
        
        $provider = $manager->detectProvider('237650123456');
        
        $this->assertEquals('mtn', $provider);
    }

    /** @test */
    public function it_can_detect_airtel_provider_from_phone_number()
    {
        $manager = new MobileMoneyManager();
        
        $provider = $manager->detectProvider('237690123456');
        
        $this->assertEquals('airtel', $provider);
    }

    /** @test */
    public function it_returns_null_for_unknown_phone_prefix()
    {
        $manager = new MobileMoneyManager();
        
        $provider = $manager->detectProvider('237123456789');
        
        $this->assertNull($provider);
    }

    /** @test */
    public function it_returns_available_providers()
    {
        $manager = new MobileMoneyManager();
        
        $providers = $manager->availableProviders();
        
        $this->assertIsArray($providers);
        $this->assertContains('mtn', $providers);
        $this->assertContains('airtel', $providers);
    }

    /** @test */
    public function it_throws_exception_for_unavailable_provider()
    {
        $this->expectException(MobileMoneyException::class);
        
        $manager = new MobileMoneyManager();
        $manager->provider('invalid_provider');
    }

    /** @test */
    public function it_formats_phone_number_correctly()
    {
        $manager = new MobileMoneyManager();
        $provider = $manager->provider('mtn');
        
        // Test avec numéro à 9 chiffres
        $formatted = $provider->formatPhoneNumber('650123456');
        $this->assertEquals('237650123456', $formatted);
        
        // Test avec numéro à 10 chiffres commençant par 0
        $formatted = $provider->formatPhoneNumber('0650123456');
        $this->assertEquals('237650123456', $formatted);
        
        // Test avec numéro déjà au format international
        $formatted = $provider->formatPhoneNumber('237650123456');
        $this->assertEquals('237650123456', $formatted);
    }

    /** @test */
    public function it_validates_phone_number_correctly()
    {
        $manager = new MobileMoneyManager();
        $provider = $manager->provider('mtn');
        
        // Numéros valides
        $this->assertTrue($provider->validatePhoneNumber('237650123456'));
        $this->assertTrue($provider->validatePhoneNumber('237690123456'));
        
        // Numéros invalides
        $this->assertFalse($provider->validatePhoneNumber('237123456789'));
        $this->assertFalse($provider->validatePhoneNumber('12345'));
    }

    /** @test */
    public function it_generates_unique_reference()
    {
        $manager = new MobileMoneyManager();
        
        $ref1 = $this->invokeMethod($manager, 'generateReference');
        $ref2 = $this->invokeMethod($manager, 'generateReference');
        
        $this->assertNotEquals($ref1, $ref2);
        $this->assertStringStartsWith('MM-', $ref1);
        $this->assertStringStartsWith('MM-', $ref2);
    }

    /**
     * Helper pour appeler des méthodes privées/protégées
     */
    protected function invokeMethod(&$object, $methodName, array $parameters = [])
    {
        $reflection = new \ReflectionClass(get_class($object));
        $method = $reflection->getMethod($methodName);
        $method->setAccessible(true);

        return $method->invokeArgs($object, $parameters);
    }
}
