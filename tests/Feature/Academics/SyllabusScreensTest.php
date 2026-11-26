<?php

namespace Tests\Feature\Academics;

use App\Livewire\Academics\MySyllabus;
use App\Livewire\Academics\Syllabus\Show;
use App\Livewire\Academics\Syllabus\Upload;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\ViewErrorBag;
use Livewire\Livewire;
use Tests\TestCase;

class SyllabusScreensTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        view()->share('errors', new ViewErrorBag);
    }

    /**
     * @return array<string, mixed>
     */
    private function document(string $status): array
    {
        return [
            'id' => 'sd1', 'status' => $status, 'error' => null, 'semester' => 2, 'regulation' => '2022 Scheme', 'subjects' => 1,
            'programme' => ['id' => 'p1', 'name' => 'Master of Computer Applications', 'code' => 'MCA'],
            'file' => ['id' => 'f1', 'name' => 'sem2.pdf'], 'curriculum' => $status === 'saved' ? ['id' => 'cu1', 'version' => 2, 'status' => 'draft'] : null,
            'courses' => [[
                'include' => true, 'code' => 'MMC201', 'source_type' => 'PCC', 'type' => 'theory', 'is_elective' => false, 'title' => 'Database Management System',
                'ltp' => ['l' => 3, 'p' => 0, 'sda' => 0], 'cie' => 50, 'see' => 50, 'credits' => 3, 'exam_hours' => 3,
                'units' => [['number' => 1, 'title' => 'Introduction', 'topics' => ['Data models']]], 'experiments' => [], 'textbooks' => [], 'references' => [],
                'outcomes' => [['code' => 'CO1', 'description' => 'Explain databases', 'bloom_level' => 'understand']],
                'po_codes' => ['PO1'], 'co_po' => ['CO1' => ['PO1' => 3]], 'issues' => [], 'existing' => null,
            ]],
        ];
    }

    public function test_hod_uploads_a_syllabus_pdf(): void
    {
        $this->signIn(['permissions' => ['academics.catalogue.view', 'academics.courses.manage'], 'roles' => ['hod']]);
        Http::fake([
            self::API.'files' => Http::response(['data' => ['id' => 'f1']], 201),
            self::API.'syllabus-documents' => Http::response(['data' => ['id' => 'sd1']], 201),
            self::API.'*' => Http::response(['data' => [['id' => 'pm1', 'name' => 'Master of Computer Applications', 'code' => 'MCA']], 'meta' => ['total' => 1]]),
        ]);

        Livewire::test(Upload::class)
            ->set('pdf', UploadedFile::fake()->create('2nd Sem Syllabus.pdf', 1500, 'application/pdf'))
            ->set('form.programme_id', 'pm1')->set('form.semester', '2')
            ->call('uploadSyllabus')
            ->assertHasNoErrors()
            ->assertRedirect(route('syllabus.show', 'sd1'));

        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'syllabus-documents') && $r['file_id'] === 'f1' && $r['semester'] === 2 && $r['regulation'] === '2022 Scheme');
    }

    public function test_hod_reviews_and_saves_a_syllabus(): void
    {
        $this->signIn(['permissions' => ['academics.catalogue.view', 'academics.courses.manage'], 'roles' => ['hod']]);
        Http::fake([
            self::API.'syllabus-documents/sd1/save' => Http::response(['data' => ['summary' => ['created' => 1, 'updated' => 0, 'kept_syllabus' => [], 'curriculum' => ['id' => 'cu1', 'version' => 2, 'status' => 'draft', 'new_version' => true]]]]),
            self::API.'syllabus-documents/sd1' => Http::sequence()->push(['data' => $this->document('review')])->push(['data' => $this->document('review')])
                ->push(['data' => $this->document('review')])->push(['data' => $this->document('review')])->whenEmpty(Http::response(['data' => $this->document('saved')])),
        ]);

        Livewire::test(Show::class, ['document' => 'sd1'])
            ->assertSee('Database Management System')
            ->assertSee('Save to courses')
            ->set('courses.0.credits', '4')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('Saved into the courses');

        Http::assertSent(fn (Request $r) => $r->method() === 'PUT' && $r['courses'][0]['credits'] === 4.0);
    }

    public function test_student_sees_their_syllabus(): void
    {
        $this->signIn(['roles' => ['student']]);
        Http::fake([self::API.'me/syllabus' => Http::response(['data' => [$this->document('saved')]])]);

        Livewire::test(MySyllabus::class)
            ->assertSee('MMC201 · Database Management System')
            ->assertSee('Explain databases')
            ->assertSee('Open PDF');
    }
}
