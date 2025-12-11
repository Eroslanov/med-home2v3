<?php

namespace App\Tests\Functional\Controller\Admin;

use App\Entity\Patient;
use App\Repository\PatientRepository;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

class PatientControllerTest extends WebTestCase
{
    private $client;
    private $entityManager;
    private $patientRepository;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->entityManager = self::getContainer()->get('doctrine')->getManager();
        $this->patientRepository = self::getContainer()->get(PatientRepository::class);
    }

    public function testIndexPage(): void
    {
        $this->client->loginUser($this->createAdminUser());
        
        $this->client->request('GET', '/admin/patient/');
        
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', 'Пациенты');
    }

    public function testCreatePatient(): void
    {
        $this->client->loginUser($this->createAdminUser());
        
        $crawler = $this->client->request('GET', '/admin/patient/new');
        
        $form = $crawler->selectButton('Сохранить')->form([
            'patient[firstName]' => 'Test',
            'patient[lastName]' => 'Patient',
            'patient[birthDate]' => '1990-01-01',
            'patient[gender]' => 'male',
            'patient[phone]' => '+79991234567',
            'patient[email]' => 'test@patient.com',
            'patient[medicalNumber]' => 'TEST-001',
            'patient[isActive]' => true,
        ]);
        
        $this->client->submit($form);
        
        $this->assertResponseRedirects('/admin/patient/');
        
        $patient = $this->patientRepository->findOneBy(['medicalNumber' => 'TEST-001']);
        $this->assertNotNull($patient);
        $this->assertEquals('Test', $patient->getFirstName());
    }

    public function testShowPatient(): void
    {
        $patient = $this->createTestPatient();
        
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', "/admin/patient/{$patient->getId()}");
        
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', 'Пациент: Test Patient');
    }

    public function testDeletePatient(): void
    {
        $patient = $this->createTestPatient();
        
        $this->client->loginUser($this->createAdminUser());
        
        $csrfToken = self::getContainer()->get('security.csrf.token_manager')->getToken('delete' . $patient->getId());
        
        $this->client->request('POST', "/admin/patient/{$patient->getId()}", [
            '_token' => $csrfToken->getValue(),
        ]);
        
        $this->assertResponseRedirects('/admin/patient/');
        
        $this->assertNull($this->patientRepository->find($patient->getId()));
    }

    public function testUnauthorizedAccess(): void
    {
        $this->client->request('GET', '/admin/patient/');
        
        $this->assertResponseStatusCodeSame(Response::HTTP_FOUND);
        $this->assertResponseRedirects('/login');
    }

    private function createAdminUser()
    {
        $userRepository = self::getContainer()->get(\App\Repository\UserRepository::class);
        
        $user = $userRepository->findOneBy(['email' => 'admin@clinic.com']);
        
        if (!$user) {
            $user = new \App\Entity\User();
            $user->setEmail('admin@clinic.com');
            $user->setPassword('$2y$13$abcdefghijklmnopqrstuv');
            $user->setFirstName('Admin');
            $user->setLastName('User');
            $user->setRoles(['ROLE_ADMIN']);
            
            $this->entityManager->persist($user);
            $this->entityManager->flush();
        }
        
        return $user;
    }

    private function createTestPatient(): Patient
    {
        $patient = new Patient();
        $patient->setFirstName('Test');
        $patient->setLastName('Patient');
        $patient->setBirthDate(new \DateTime('1990-01-01'));
        $patient->setGender('male');
        $patient->setPhone('+79991234567');
        $patient->setEmail('test@patient.com');
        $patient->setMedicalNumber('TEST-' . uniqid());
        
        $this->entityManager->persist($patient);
        $this->entityManager->flush();
        
        return $patient;
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        $this->entityManager->close();
        $this->entityManager = null;
    }
}