<?php

namespace Tests\Unit;

use App\Models\FeeInvoice;
use App\Models\Student;
use App\Models\TenantUser;
use App\Support\WhatsAppHelper;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\TestCase;

class WhatsAppHelperTest extends TestCase
{
    public function test_clean_phone_normalizes_pakistani_formats(): void
    {
        // Standard local format: 03001234567 -> 923001234567
        $this->assertSame('923001234567', WhatsAppHelper::cleanPhone('03001234567'));

        // Local format with hyphens and spaces
        $this->assertSame('923459876543', WhatsAppHelper::cleanPhone('0345-9876543'));
        $this->assertSame('923120001122', WhatsAppHelper::cleanPhone('+92 312 0001122'));

        // 0092 international prefix
        $this->assertSame('923334455667', WhatsAppHelper::cleanPhone('00923334455667'));

        // 10 digits without leading zero: 3001234567 -> 923001234567
        $this->assertSame('923001234567', WhatsAppHelper::cleanPhone('3001234567'));

        // Null and empty strings
        $this->assertNull(WhatsAppHelper::cleanPhone(null));
        $this->assertNull(WhatsAppHelper::cleanPhone(''));
        $this->assertNull(WhatsAppHelper::cleanPhone('   '));
    }

    public function test_direct_chat_link_generates_valid_url(): void
    {
        $link = WhatsAppHelper::directChatLink('0300-1122334', 'Hello from College!');

        $this->assertStringStartsWith('https://wa.me/923001122334?text=', $link);
        $this->assertStringContainsString('Hello%20from%20College%21', $link);
    }
}
