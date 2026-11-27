<?php

namespace Tests\Feature;

use App\Models\CertificateTemplate;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class CertificatePreviewTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_can_preview_the_rendered_pdf_and_see_the_matching_gallery_background(): void
    {
        $template = CertificateTemplate::create([
            'name' => 'Chứng chỉ xem trước', 'background' => 'css/submit-certification/cer.jpg',
            'layout' => 'school', 'width' => 2048, 'height' => 1448,
        ]);
        $this->actingAs(new User(['type' => 'ADMIN']));
        $url = route('admin.certificate-templates.preview', $template);
        $this->get(route('admin.certificate-templates.index'))->assertOk()
            ->assertSee(asset('css/submit-certification/fpt-completion-clean-v2.png'))
            ->assertSee($url)->assertSee('Xem trước PDF');
        $response = $this->get($url)->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }

    public function test_guests_cannot_access_the_admin_pdf_preview(): void
    {
        $this->get(route('admin.certificate-templates.preview', 1))->assertRedirect(route('login'));
    }

    public function test_admin_can_apply_the_portable_completion_layout_to_an_uploaded_template(): void
    {
        $template = CertificateTemplate::create([
            'name' => 'Mẫu VPS', 'background' => 'certificate-templates/upload-on-vps.png',
            'layout' => 'school', 'width' => 1600, 'height' => 1131,
        ]);
        $this->actingAs(new User(['type' => 'ADMIN']));
        $this->patch(route('admin.certificate-templates.layout', $template), ['layout' => 'completion'])->assertRedirect();
        $this->assertSame('completion', $template->fresh()->layout);
        $this->assertSame('css/submit-certification/fpt-completion-clean-v2.png', $template->fresh()->previewBackground());
        $this->get(route('admin.certificate-templates.preview', $template))->assertOk()->assertHeader('content-type', 'application/pdf');
    }
}
