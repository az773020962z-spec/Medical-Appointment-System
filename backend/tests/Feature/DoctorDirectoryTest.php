<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class DoctorDirectoryTest extends TestCase
{
    public function test_guest_can_filter_public_doctors_and_read_the_current_service_price(): void
    {
        config(['server.role' => 'CLOUD', 'app.key' => 'base64:'.base64_encode(random_bytes(32))]);
        $doctor = '9e19ab94-b446-496b-ab59-974172d10d28';
        $department = '214e3d19-0785-4af0-9ada-9e482810b8eb';
        $specialty = '29d725f0-4b2a-4929-bea7-0aa8b758ea8c';
        $this->travelTo(now()->startOfDay());
        $schema = [
            'medical_centers (id TEXT, is_active INTEGER, currency TEXT)',
            'users (id TEXT, full_name TEXT, is_active INTEGER, account_type TEXT, phone TEXT)',
            'employees (id TEXT, user_id TEXT, center_id TEXT, employment_status TEXT)',
            'doctors (id TEXT, employee_id TEXT, title TEXT, biography TEXT, image_path TEXT, is_active INTEGER)',
            'departments (id TEXT, center_id TEXT, name TEXT, is_active INTEGER)',
            'specialties (id TEXT, name TEXT, is_active INTEGER)',
            'doctor_departments (doctor_id TEXT, department_id TEXT)',
            'doctor_specialties (doctor_id TEXT, specialty_id TEXT)',
            'doctor_services (id TEXT, doctor_id TEXT, service_id TEXT, duration_minutes INTEGER, is_active INTEGER)',
            'services (id TEXT, name TEXT, is_active INTEGER)',
            'service_prices (doctor_service_id TEXT, price TEXT, effective_from TEXT, effective_to TEXT)',
        ];
        foreach ($schema as $table) {
            DB::statement('CREATE TABLE '.$table);
        }
        DB::table('medical_centers')->insert(['id' => 'center', 'is_active' => 1, 'currency' => 'YER']);
        DB::table('users')->insert(['id' => 'private-user', 'full_name' => 'Demo Doctor', 'is_active' => 1, 'account_type' => 'STAFF', 'phone' => 'private-phone']);
        DB::table('employees')->insert(['id' => 'employee', 'user_id' => 'private-user', 'center_id' => 'center', 'employment_status' => 'ACTIVE']);
        DB::table('doctors')->insert(['id' => $doctor, 'employee_id' => 'employee', 'title' => 'Doctor', 'biography' => 'Demo profile', 'image_path' => 'private/path', 'is_active' => 1]);
        DB::table('departments')->insert(['id' => $department, 'center_id' => 'center', 'name' => 'Demo Department', 'is_active' => 1]);
        DB::table('specialties')->insert(['id' => $specialty, 'name' => 'Demo Specialty', 'is_active' => 1]);
        DB::table('doctor_departments')->insert(['doctor_id' => $doctor, 'department_id' => $department]);
        DB::table('doctor_specialties')->insert(['doctor_id' => $doctor, 'specialty_id' => $specialty]);
        DB::table('services')->insert(['id' => 'service', 'name' => 'Consultation', 'is_active' => 1]);
        DB::table('doctor_services')->insert(['id' => 'link', 'doctor_id' => $doctor, 'service_id' => 'service', 'duration_minutes' => 20, 'is_active' => 1]);
        foreach ([
            ['10.00', now()->subDay(), now()],
            ['12.50', now(), now()->addDay()],
            ['16.00', now()->addDay(), null],
        ] as [$price, $from, $to]) {
            DB::table('service_prices')->insert(['doctor_service_id' => 'link', 'price' => $price,
                'effective_from' => $from->toDateTimeString(), 'effective_to' => $to?->toDateTimeString()]);
        }

        $this->getJson('/api/v1/departments')->assertOk()->assertJsonPath('data.items.0.id', $department);
        $this->getJson('/api/v1/specialties')->assertOk()->assertJsonPath('data.items.0.id', $specialty);
        $this->getJson('/api/v1/doctors?search=Demo&department_id='.$department.'&specialty_id='.$specialty.'&per_page=1')
            ->assertOk()->assertJsonPath('data.items.0.id', $doctor)->assertJsonPath('data.items.0.image_url', null)
            ->assertJsonPath('data.pagination.total', 1)->assertJsonMissingPath('data.items.0.biography')
            ->assertDontSee('private-phone')->assertDontSee('private-user');
        $this->getJson('/api/v1/doctors?search=%25')->assertOk()->assertJsonPath('data.items', []);
        $this->getJson('/api/v1/doctors?per_page=51')->assertUnprocessable()->assertJsonPath('error_code', 'VALIDATION_FAILED');
        $this->getJson('/api/v1/doctors/'.$doctor)->assertOk()->assertJsonPath('data.doctor.biography', 'Demo profile');
        $this->getJson('/api/v1/doctors/'.$doctor.'/services')->assertOk()->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.price', '12.50')->assertJsonPath('data.items.0.currency', 'YER');
        DB::statement('CREATE TABLE service_default_prices(service_id TEXT,price TEXT,effective_from TEXT,effective_to TEXT)');
        DB::table('service_default_prices')->insert(['service_id' => 'service', 'price' => '9.00', 'effective_from' => now()->subDay()->toDateTimeString()]);
        $url = '/api/v1/doctors/'.$doctor.'/services';
        $this->getJson($url)->assertJsonPath('data.items.0.price', '12.50');
        DB::table('service_prices')->update(['effective_to' => now()->toDateTimeString()]);
        $this->getJson($url)->assertJsonPath('data.items.0.price', '9.00');
        DB::table('service_default_prices')->update(['effective_to' => now()->toDateTimeString()]);
        $this->getJson($url)->assertJsonCount(0, 'data.items');
        DB::table('doctors')->update(['is_active' => false]);
        $this->getJson('/api/v1/doctors/'.$doctor.'/services')->assertNotFound()->assertJsonPath('error_code', 'DOCTOR_NOT_FOUND');

        config(['server.role' => 'LOCAL']);
        $this->getJson('/api/v1/doctors')->assertNotFound();
    }
}
