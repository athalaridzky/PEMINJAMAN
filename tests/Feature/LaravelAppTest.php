<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;
use App\Models\User;
use App\Models\Administrator;
use App\Models\Officer;
use App\Models\Student;
use App\Models\Commodity;
use App\Models\Borrowing;

class LaravelAppTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Jalankan migrasi dan seeder untuk database testing
        Artisan::call('migrate:fresh');
        Artisan::call('db:seed');
    }

    /**
     * Test home page loads correctly.
     */
    public function test_home_page_loads()
    {
        $response = $this->get('/');
        $response->assertStatus(302); // Biasanya redirect jika middleware auth aktif
    }

    /**
     * Test user authentication and role based access.
     */
    public function test_administrator_access()
    {
        $admin = Administrator::factory()->create();
        $response = $this->actingAs($admin)->get('/administrator/dashboard');
        $response->assertStatus(200);
        $response->assertSee('Dashboard');
    }

    public function test_officer_access()
    {
        $officer = Officer::factory()->create();
        $response = $this->actingAs($officer)->get('/officer/dashboard');
        $response->assertStatus(200);
        $response->assertSee('Dashboard');
    }

    public function test_student_access()
    {
        $student = Student::factory()->create();
        $response = $this->actingAs($student)->get('/student/dashboard');
        $response->assertStatus(200);
        $response->assertSee('Dashboard');
    }

    /**
     * Test basic commodity CRUD.
     */
    public function test_commodity_crud()
    {
        $admin = Administrator::factory()->create();
        $this->actingAs($admin);

        // Create commodity
        $commodityData = [
            'name' => 'Test Commodity',
            'stock' => 10,
        ];
        $response = $this->post(route('administrator.commodity.store'), $commodityData);
        $response->assertRedirect(route('administrator.commodity.index'));
        $this->assertDatabaseHas('commodities', ['name' => 'Test Commodity']);

        // Update commodity
        $commodity = Commodity::first();
        $updateData = ['stock' => 15];
        $response = $this->put(route('administrator.commodity.update', $commodity->id), $updateData);
        $response->assertRedirect(route('administrator.commodity.index'));
        $this->assertDatabaseHas('commodities', ['stock' => 15]);

        // Delete commodity
        $response = $this->delete(route('administrator.commodity.destroy', $commodity->id));
        $response->assertRedirect(route('administrator.commodity.index'));
        $this->assertDatabaseMissing('commodities', ['id' => $commodity->id]);
    }

    /**
     * Test borrowing creation.
     */
    public function test_borrowing_creation()
    {
        $student = Student::factory()->create();
        $commodity = Commodity::factory()->create(['stock' => 5]);
        $this->actingAs($student);

        $borrowingData = [
            'commodity_id' => $commodity->id,
            'quantity' => 2,
            'borrowed_at' => now()->toDateString(),
            'returned_at' => null,
        ];

        $response = $this->post(route('student.borrowing.store'), $borrowingData);
        $response->assertRedirect(route('student.borrowing.index'));
        $this->assertDatabaseHas('borrowings', ['commodity_id' => $commodity->id, 'quantity' => 2]);
    }

    /**
     * Test export borrowing report.
     */
    public function test_borrowing_report_export()
    {
        $officer = Officer::factory()->create();
        $this->actingAs($officer);
        $response = $this->get(route('officer.borrowing.report.export'));
        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }
}
