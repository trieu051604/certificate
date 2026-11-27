<?php

namespace App\Services;

class CertificatePresentation
{
    public static function resolve(string $background, string $layout = 'school'): array
    {
        // An explicit layout works across servers even when uploaded filenames differ.
        if ($layout === 'completion') {
            $completionBackground = config('certificates.completion_background', 'css/submit-certification/fpt-completion-clean-v2.png');
            if (!is_file(public_path($completionBackground))) {
                throw new \RuntimeException('Missing completion certificate background: '.$completionBackground);
            }

            return ['background' => $completionBackground, 'layout' => 'completion'];
        }
        if (!is_file(public_path($background))) {
            $background = config('certificates.default_background', 'css/submit-certification/cer.jpg');
            $layout = 'school';
        }
        $override = config('certificates.presentation_overrides', [])[$background] ?? null;
        if ($layout === 'school' && $override && is_file(public_path($override['background']))) {
            return $override;
        }

        return ['background' => $background, 'layout' => $layout];
    }
}
