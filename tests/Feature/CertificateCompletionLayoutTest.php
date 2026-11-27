<?php

namespace Tests\Feature;

use App\Models\CertificateTemplate;
use App\Models\CertificationTest;
use App\Services\CertificatePdf;
use Tests\TestCase;

class CertificateCompletionLayoutTest extends TestCase
{
    private function info(string $background, string $title, string $layout = 'school'): array
    {
        $course = new CertificationTest(['course' => $title, 'certificate_template_id' => 1]);
        $course->setRelation('certificateTemplate', new CertificateTemplate([
            'background' => $background, 'layout' => $layout,
        ]));

        return ['name' => 'Lê Quốc Triệu', 'school' => 'THPT Vĩnh Thạnh', 'province' => 'Bình Định',
            'course' => $title, 'title' => 'Tên mẫu không phải tên khóa học', 'certification' => $course];
    }

    public function test_completion_template_prints_editable_labels_and_actual_course_name(): void
    {
        $title = 'Ứng dụng AI trong giảng dạy cho giáo viên';
        $pdf = app(CertificatePdf::class)->make($this->info('css/submit-certification/cer.jpg', $title));
        $html = html_entity_decode($pdf->getDomPDF()->getDom()->saveHTML(), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        foreach (['fpt-completion-clean-v2.png', 'completion-name', 'LÊ QUỐC TRIỆU', 'THPT Vĩnh Thạnh', 'Bình Định', 'Trường:', 'Tỉnh:', 'Khóa học:', $title] as $text) {
            $this->assertStringContainsString($text, $html);
        }
        $this->assertStringNotContainsString('Tên mẫu không phải tên khóa học', $html);
    }

    public function test_short_and_long_course_names_stay_above_the_seal_on_one_page(): void
    {
        foreach (['AI', 'Ứng dụng AI trong giảng dạy cho giáo viên', str_repeat('Ứng dụng AI trong học tập ', 7)] as $title) {
            $pdf = app(CertificatePdf::class)->make($this->info('css/submit-certification/cer.jpg', $title));
            $boxes = [];
            $pdf->getDomPDF()->setCallbacks([['event' => 'end_frame', 'f' => function ($frame) use (&$boxes) {
                $node = $frame->get_node();
                if ($node instanceof \DOMElement && in_array($node->getAttribute('class'), ['completion-name', 'completion-details', 'completion-course'], true)) {
                    $boxes[$node->getAttribute('class')] = $frame->get_border_box();
                }
            }]]);
            $this->assertStringStartsWith('%PDF-', $pdf->output());
            $this->assertCount(3, $boxes);
            [$nx, $ny, $nw, $nh] = $boxes['completion-name'];
            [$sx, $sy, $sw, $sh] = $boxes['completion-details'];
            [$cx, $cy, $cw, $ch] = $boxes['completion-course'];
            $this->assertLessThan($sy, $ny + $nh);
            $this->assertLessThan($cy, $sy + $sh);
            $this->assertLessThan(1086 * .75, $cy + $ch);
            $this->assertLessThan(1536, $cx + $cw);
            $this->assertSame(1, $pdf->getDomPDF()->getCanvas()->get_page_count());
        }
    }

    public function test_other_templates_and_organization_layout_keep_their_backgrounds(): void
    {
        foreach ([['css/submit-certification/cer1.jpg', 'school'], ['css/submit-certification/cer.jpg', 'organization']] as [$background, $layout]) {
            $pdf = app(CertificatePdf::class)->make($this->info($background, 'Khóa học kiểm thử', $layout));
            $html = $pdf->getDomPDF()->getDom()->saveHTML();
            $this->assertStringNotContainsString('fpt-completion-clean-v2.png', $html);
            $this->assertStringContainsString('file://'.str_replace('\\', '/', public_path($background)), $html);
        }
    }

    public function test_explicit_completion_layout_works_with_a_different_uploaded_filename(): void
    {
        $info = $this->info('certificate-templates/different-vps-filename.png', 'Ứng dụng AI trong giảng dạy cho giáo viên', 'completion');
        $pdf = app(CertificatePdf::class)->make($info);
        $html = $pdf->getDomPDF()->getDom()->saveHTML();
        $this->assertStringContainsString('fpt-completion-clean-v2.png', $html);
        $this->assertStringContainsString('class="completion-course"', $html);
        $this->assertStringNotContainsString('different-vps-filename.png', $html);
        $this->assertSame('css/submit-certification/fpt-completion-clean-v2.png', $info['certification']->certificateTemplate->previewBackground());
    }

    public function test_an_incomplete_deployment_reports_the_missing_background(): void
    {
        config(['certificates.completion_background' => 'missing-completion-background.png']);
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Missing completion certificate background');
        app(CertificatePdf::class)->make($this->info('css/submit-certification/cer1.jpg', 'Khóa học', 'completion'));
    }
}
