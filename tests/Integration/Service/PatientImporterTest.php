<?php

namespace App\Tests\Integration\Service;

use App\Service\PatientImporter;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class PatientImporterTest extends KernelTestCase
{
    private $patientImporter;
    private $validator;

    protected function setUp(): void
    {
        self::bootKernel();
        
        $container = static::getContainer();
        $this->patientImporter = $container->get(PatientImporter::class);
        $this->validator = $container->get(ValidatorInterface::class);
    }

    public function testImportFromCsvSuccess(): void
    {
        $csvContent = "first_name;last_name;birth_date;gender;phone;email;medical_number;address
John;Doe;1990-01-15;male;+79991234567;john@test.com;PAT-001;Test Address
Jane;Smith;1985-05-20;female;+79992345678;jane@test.com;PAT-002;Another Address";
        
        $tempFile = tempnam(sys_get_temp_dir(), 'test_import_');
        file_put_contents($tempFile, $csvContent);
        
        $result = $this->patientImporter->importFromCsv($tempFile, [
            'user' => null,
            'ip' => '127.0.0.1'
        ]);
        
        unlink($tempFile);
        
        $this->assertArrayHasKey('success', $result);
        $this->assertArrayHasKey('errors', $result);
        $this->assertArrayHasKey('total', $result);
        
        $this->assertEquals(2, $result['success']);
        $this->assertCount(0, $result['errors']);
        $this->assertEquals(2, $result['total']);
    }

    public function testImportFromCsvWithErrors(): void
    {
        $csvContent = "first_name;last_name;birth_date;gender;phone
John;Doe;1990-01-15;male;+79991234567
;Smith;invalid-date;female;123
Jane;;1985-05-20;female;";
        
        $tempFile = tempnam(sys_get_temp_dir(), 'test_import_');
        file_put_contents($tempFile, $csvContent);
        
        $result = $this->patientImporter->importFromCsv($tempFile, [
            'user' => null,
            'ip' => '127.0.0.1'
        ]);
        
        unlink($tempFile);
        
        $this->assertGreaterThan(0, count($result['errors']));
        $this->assertLessThan($result['total'], $result['success']);
    }

    public function testImportTemplate(): void
    {
        $template = $this->patientImporter->getImportTemplate();
        
        $this->assertArrayHasKey('headers', $template);
        $this->assertArrayHasKey('example', $template);
        
        $this->assertContains('first_name', $template['headers']);
        $this->assertContains('last_name', $template['headers']);
        $this->assertContains('phone', $template['headers']);
        
        $this->assertArrayHasKey('first_name', $template['example']);
        $this->assertArrayHasKey('phone', $template['example']);
    }

    public function testCreatePatientFromRecord(): void
    {
        $record = [
            'first_name' => 'John',
            'last_name' => 'Doe',
            'birth_date' => '1990-01-15',
            'gender' => 'male',
            'phone' => '+79991234567',
            'email' => 'john@test.com',
            'medical_number' => 'PAT-001',
            'address' => 'Test Address',
            'allergies' => 'Penicillin',
            'chronic_diseases' => 'Hypertension',
            'notes' => 'Test notes'
        ];
        
        $patient = $this->callPrivateMethod($this->patientImporter, 'createPatientFromRecord', [$record]);
        
        $this->assertEquals('John', $patient->getFirstName());
        $this->assertEquals('Doe', $patient->getLastName());
        $this->assertEquals('1990-01-15', $patient->getBirthDate()->format('Y-m-d'));
        $this->assertEquals('male', $patient->getGender());
        $this->assertEquals('+79991234567', $patient->getPhone());
        $this->assertEquals('PAT-001', $patient->getMedicalNumber());
        $this->assertEquals('Penicillin', $patient->getAllergies());
    }

    private function callPrivateMethod($object, string $method, array $args = [])
    {
        $reflection = new \ReflectionClass(get_class($object));
        $method = $reflection->getMethod($method);
        $method->setAccessible(true);
        
        return $method->invokeArgs($object, $args);
    }
}