<?php

namespace Tests\Engine;

use App\Support\LegalName;
use PHPUnit\Framework\TestCase;

class LegalNameTest extends TestCase
{
    public function test_the_legal_form_is_never_printed_twice(): void
    {
        $this->assertSame('', LegalName::formToPrint('Jaune et Vert SARL AU', 'SARL AU'));
        $this->assertSame('', LegalName::formToPrint('Hammam Démo SARL', 'sarl'));
        $this->assertSame('AU', LegalName::formToPrint('Jaune et Vert SARL', 'SARL AU'));
        $this->assertSame('FICTIVE', LegalName::formToPrint('TEST Recette SARL', 'SARL FICTIVE'));
        $this->assertSame('SA', LegalName::formToPrint('Sahara Spa', 'SA'));
        $this->assertSame('SARL', LegalName::formToPrint('Riad des Roses', ' SARL '));
        $this->assertSame('', LegalName::formToPrint('Riad des Roses', null));
    }
}
