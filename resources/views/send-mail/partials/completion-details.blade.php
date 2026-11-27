@php
    $nameLength = mb_strlen($infoSendMail['name'], 'UTF-8');
    $nameSize = $nameLength <= 40 ? 64 : ($nameLength <= 80 ? 48 : ($nameLength <= 140 ? 36 : 24));
    $schoolLength = mb_strlen($infoSendMail['school'] ?? '', 'UTF-8');
    $schoolSize = $schoolLength <= 45 ? 32 : ($schoolLength <= 90 ? 26 : 20);
    $completionCourseSize = $courseLength <= 45 ? 40 : $courseSize;
@endphp
<div class="ngaythang completion-date"><p>{{ $currentDate }}</p></div>
<div class="completion-name" style="font-size: {{ $nameSize }}px">{{ mb_strtoupper($infoSendMail['name'], 'UTF-8') }}</div>
<table class="completion-details">
    <tr>
        <th>Trường:</th>
        <td style="font-size: {{ $schoolSize }}px">{{ $infoSendMail['school'] ?? '' }}</td>
    </tr>
    <tr>
        <th>Tỉnh:</th>
        <td>{{ $infoSendMail['province'] ?? '' }}</td>
    </tr>
</table>
<div class="completion-course-label">Khóa học:</div>
<div class="completion-course" style="font-size: {{ $completionCourseSize }}px">{{ $courseText }}</div>
